<?php
require_once '../config/auth.php';
require_once '../config/database.php';
require_once '../config/permissions.php';

// Hanya Kepala Dinas yang bisa akses halaman ini
requireKepalaDinas();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'update_role':
                $user_id = $_POST['user_id'];
                $new_role = $_POST['role'];
                $new_jabatan_level = $_POST['jabatan_level'];
                
                // Update role dan jabatan level
                $stmt = $pdo->prepare("UPDATE users SET role = ?, jabatan_level = ? WHERE id = ?");
                if ($stmt->execute([$new_role, $new_jabatan_level, $user_id])) {
                    // Update permissions berdasarkan role baru
                    $pm = new PermissionManager($pdo);
                    $new_permissions = $pm->getDefaultPermissions($new_role);
                    $pm->updateUserPermissions($user_id, $new_permissions);
                    
                    $success_message = "Role berhasil diupdate!";
                } else {
                    $error_message = "Gagal mengupdate role!";
                }
                break;
                
            case 'toggle_permission':
                $user_id = $_POST['user_id'];
                $permission_key = $_POST['permission_key'];
                $permission_value = $_POST['permission_value'] == '1' ? true : false;
                
                // Ambil permission saat ini
                $stmt = $pdo->prepare("SELECT permissions FROM users WHERE id = ?");
                $stmt->execute([$user_id]);
                $user = $stmt->fetch();
                
                $permissions = $user['permissions'] ? json_decode($user['permissions'], true) : [];
                $permissions[$permission_key] = $permission_value;
                
                // Update permission
                $stmt = $pdo->prepare("UPDATE users SET permissions = ? WHERE id = ?");
                if ($stmt->execute([json_encode($permissions), $user_id])) {
                    echo json_encode(['success' => true]);
                } else {
                    echo json_encode(['success' => false]);
                }
                exit();
                break;
        }
    }
}

// Ambil semua user
$stmt = $pdo->query("
    SELECT u.*, p.nip, p.jabatan, p.unit_kerja 
    FROM users u 
    LEFT JOIN pegawai p ON u.pegawai_id = p.id 
    ORDER BY u.created_at DESC
");
$users = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola User & Role - Manajemen Aset Dishub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/dashboard.css" rel="stylesheet">
</head>
<body class="bg-light">
    <?php include '../includes/admin_navbar.php'; ?>
    
    <div class="container-fluid mt-5 pt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="text-dark mb-1">
                    <i class="fas fa-users-cog me-2 text-primary"></i>
                    Kelola User & Role
                </h2>
                <p class="text-muted">Kelola role dan permission pengguna sistem</p>
            </div>
        </div>

        <?php if (isset($success_message)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i>
                <?= $success_message ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($error_message)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i>
                <?= $error_message ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row">
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-primary text-white">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-users me-2"></i>
                            Daftar User Sistem
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-primary">
                                    <tr>
                                        <th>No</th>
                                        <th>Username</th>
                                        <th>Nama</th>
                                        <th>Role Saat Ini</th>
                                        <th>Jabatan Level</th>
                                        <th>NIP</th>
                                        <th>Unit Kerja</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($users as $index => $user): ?>
                                    <tr>
                                        <td><?= $index + 1 ?></td>
                                        <td><?= htmlspecialchars($user['username']) ?></td>
                                        <td><?= htmlspecialchars($user['nama']) ?></td>
                                        <td>
                                            <?php
                                            $role_badge = '';
                                            switch ($user['role']) {
                                                case 'kepala_dinas':
                                                    $role_badge = '<span class="badge bg-danger">Kepala Dinas</span>';
                                                    break;
                                                case 'sekretaris_dinas':
                                                    $role_badge = '<span class="badge bg-warning">Sekretaris Dinas</span>';
                                                    break;
                                                case 'pegawai':
                                                    $role_badge = '<span class="badge bg-info">Pegawai</span>';
                                                    break;
                                                case 'admin':
                                                    $role_badge = '<span class="badge bg-dark">Admin (Legacy)</span>';
                                                    break;
                                                case 'user':
                                                    $role_badge = '<span class="badge bg-secondary">User (Legacy)</span>';
                                                    break;
                                            }
                                            echo $role_badge;
                                            ?>
                                        </td>
                                        <td><?= ucfirst(str_replace('_', ' ', $user['jabatan_level'] ?? '-')) ?></td>
                                        <td><?= htmlspecialchars($user['nip'] ?? '-') ?></td>
                                        <td><?= htmlspecialchars($user['unit_kerja'] ?? '-') ?></td>
                                        <td>
                                            <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#editRoleModal<?= $user['id'] ?>">
                                                <i class="fas fa-edit"></i> Edit Role
                                            </button>
                                            <button class="btn btn-sm btn-info" data-bs-toggle="modal" data-bs-target="#permissionModal<?= $user['id'] ?>">
                                                <i class="fas fa-key"></i> Permission
                                            </button>
                                        </td>
                                    </tr>

                                    <!-- Modal Edit Role -->
                                    <div class="modal fade" id="editRoleModal<?= $user['id'] ?>" tabindex="-1">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Edit Role - <?= htmlspecialchars($user['nama']) ?></h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <form method="POST">
                                                    <div class="modal-body">
                                                        <input type="hidden" name="action" value="update_role">
                                                        <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                                        
                                                        <div class="mb-3">
                                                            <label class="form-label">Role</label>
                                                            <select name="role" class="form-select" required>
                                                                <option value="kepala_dinas" <?= $user['role'] == 'kepala_dinas' ? 'selected' : '' ?>>Kepala Dinas</option>
                                                                <option value="sekretaris_dinas" <?= $user['role'] == 'sekretaris_dinas' ? 'selected' : '' ?>>Sekretaris Dinas</option>
                                                                <option value="pegawai" <?= $user['role'] == 'pegawai' ? 'selected' : '' ?>>Pegawai</option>
                                                            </select>
                                                        </div>
                                                        
                                                        <div class="mb-3">
                                                            <label class="form-label">Jabatan Level</label>
                                                            <select name="jabatan_level" class="form-select" required>
                                                                <option value="kepala_dinas" <?= $user['jabatan_level'] == 'kepala_dinas' ? 'selected' : '' ?>>Kepala Dinas</option>
                                                                <option value="sekretaris_dinas" <?= $user['jabatan_level'] == 'sekretaris_dinas' ? 'selected' : '' ?>>Sekretaris Dinas</option>
                                                                <option value="kepala_sub_bagian" <?= $user['jabatan_level'] == 'kepala_sub_bagian' ? 'selected' : '' ?>>Kepala Sub Bagian</option>
                                                                <option value="pengurus_barang" <?= $user['jabatan_level'] == 'pengurus_barang' ? 'selected' : '' ?>>Pengurus Barang</option>
                                                                <option value="pegawai_biasa" <?= $user['jabatan_level'] == 'pegawai_biasa' ? 'selected' : '' ?>>Pegawai Biasa</option>
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                                        <button type="submit" class="btn btn-primary">Simpan</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Modal Permission -->
                                    <div class="modal fade" id="permissionModal<?= $user['id'] ?>" tabindex="-1">
                                        <div class="modal-dialog modal-lg">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Permission - <?= htmlspecialchars($user['nama']) ?></h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <?php
                                                    $user_permissions = getUserPermissions($user['id']);
                                                    $permission_labels = [
                                                        'peminjaman_kendaraan' => 'Dapat melakukan peminjaman kendaraan',
                                                        'monitoring_aktivitas' => 'Dapat memantau aktivitas peminjaman',
                                                        'monitoring_sistem' => 'Dapat memantau keseluruhan sistem',
                                                        'kelola_aset' => 'Dapat mengelola daftar aset',
                                                        'approve_peminjaman' => 'Dapat menyetujui/menolak peminjaman',
                                                        'kelola_pemeliharaan' => 'Dapat mengelola pemeliharaan kendaraan',
                                                        'laporan_lengkap' => 'Dapat mengakses laporan lengkap',
                                                        'kelola_users' => 'Dapat mengelola data users',
                                                        'export_data' => 'Dapat export data',
                                                        'lihat_aset' => 'Dapat melihat daftar aset'
                                                    ];
                                                    ?>
                                                    
                                                    <div class="row">
                                                        <?php foreach ($permission_labels as $key => $label): ?>
                                                        <div class="col-md-6 mb-3">
                                                            <div class="form-check form-switch">
                                                                <input class="form-check-input permission-toggle" 
                                                                       type="checkbox" 
                                                                       id="permission_<?= $user['id'] ?>_<?= $key ?>"
                                                                       data-user-id="<?= $user['id'] ?>"
                                                                       data-permission="<?= $key ?>"
                                                                       <?= ($user_permissions[$key] ?? false) ? 'checked' : '' ?>>
                                                                <label class="form-check-label" for="permission_<?= $user['id'] ?>_<?= $key ?>">
                                                                    <?= $label ?>
                                                                </label>
                                                            </div>
                                                        </div>
                                                        <?php endforeach; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/theme.js"></script>
    <script>
        // Handle permission toggle
        document.querySelectorAll('.permission-toggle').forEach(function(checkbox) {
            checkbox.addEventListener('change', function() {
                const userId = this.dataset.userId;
                const permission = this.dataset.permission;
                const value = this.checked ? 1 : 0;
                
                fetch('kelola_users.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `action=toggle_permission&user_id=${userId}&permission_key=${permission}&permission_value=${value}`
                })
                .then(response => response.json())
                .then(data => {
                    if (!data.success) {
                        // Revert checkbox state if failed
                        this.checked = !this.checked;
                        alert('Gagal mengupdate permission!');
                    }
                })
                .catch(error => {
                    // Revert checkbox state if error
                    this.checked = !this.checked;
                    alert('Terjadi kesalahan!');
                });
            });
        });
    </script>
</body>
</html>