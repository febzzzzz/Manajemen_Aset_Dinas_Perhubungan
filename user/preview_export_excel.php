<?php
// Test Export Excel - Preview Data
require_once '../config/database.php';
require_once '../config/auth.php';

// Require user login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

// Get current user's pegawai_id
$stmt_user = $pdo->prepare("SELECT pegawai_id FROM users WHERE id = ?");
$stmt_user->execute([$_SESSION['user_id']]);
$user_data = $stmt_user->fetch();

if (!$user_data || !$user_data['pegawai_id']) {
    die('Error: Data pegawai tidak ditemukan');
}

$pegawai_id = $user_data['pegawai_id'];

// Get user profile
$stmt_profile = $pdo->prepare("SELECT nama, nip, jabatan, unit_kerja FROM pegawai WHERE id = ?");
$stmt_profile->execute([$pegawai_id]);
$user_profile = $stmt_profile->fetch();

if (!$user_profile) {
    die('Error: Profil pegawai tidak ditemukan');
}

// Get riwayat peminjaman - same query as export
$query = "
    SELECT p.id, p.kendaraan_id, p.pegawai_id, p.tanggal_pinjam, p.tanggal_kembali, 
           p.status, p.tujuan, p.keperluan, p.km_akhir, p.kondisi_kembali, p.keterangan_kembali,
           p.created_at as tanggal_pengajuan,
           ak.merk_type, ak.no_polisi, ak.jenis_kendaraan, ak.tahun,
           CASE 
               WHEN p.status = 'selesai' THEN DATEDIFF(p.tanggal_kembali, p.tanggal_pinjam)
               WHEN p.status = 'dipinjam' THEN DATEDIFF(CURDATE(), p.tanggal_pinjam)
               ELSE NULL
           END as lama_peminjaman_hari
    FROM peminjaman p 
    JOIN aset_kendaraan ak ON p.kendaraan_id = ak.id 
    WHERE p.pegawai_id = ? 
    ORDER BY p.tanggal_pinjam DESC
";

$stmt = $pdo->prepare($query);
$stmt->execute([$pegawai_id]);
$riwayat = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Count statistics
$status_counts = [];
foreach ($riwayat as $item) {
    $status = ucfirst(str_replace('_', ' ', $item['status']));
    $status_counts[$status] = ($status_counts[$status] ?? 0) + 1;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Export Excel - Preview Data</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container py-4">
        <div class="row justify-content-center">
            <div class="col-lg-10">
                
                <!-- Header -->
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0">
                            <i class="fas fa-file-excel me-2"></i>
                            Preview Data Export Excel
                        </h4>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <strong>Nama Pegawai:</strong> <?= htmlspecialchars($user_profile['nama']) ?><br>
                                <strong>NIP:</strong> <?= htmlspecialchars($user_profile['nip']) ?><br>
                                <strong>Jabatan:</strong> <?= htmlspecialchars($user_profile['jabatan']) ?>
                            </div>
                            <div class="col-md-6">
                                <strong>Unit Kerja:</strong> <?= htmlspecialchars($user_profile['unit_kerja']) ?><br>
                                <strong>Total Peminjaman:</strong> <?= count($riwayat) ?> kali<br>
                                <strong>Tanggal Export:</strong> <?= date('d/m/Y H:i:s') ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Statistik -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">Statistik Peminjaman</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <?php foreach ($status_counts as $status => $count): ?>
                                <div class="col-md-3 mb-2">
                                    <span class="badge bg-secondary"><?= $status ?>: <?= $count ?> kali</span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Data Preview -->
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Preview Data (<?= count($riwayat) ?> record)</h5>
                        <div>
                            <a href="export_riwayat_excel.php" class="btn btn-success btn-sm">
                                <i class="fas fa-download me-2"></i>
                                Download Excel Sekarang
                            </a>
                            <a href="riwayat_peminjaman.php" class="btn btn-secondary btn-sm">
                                <i class="fas fa-arrow-left me-2"></i>
                                Kembali
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if (count($riwayat) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-striped table-sm">
                                    <thead class="table-dark">
                                        <tr>
                                            <th>No</th>
                                            <th>Tanggal</th>
                                            <th>Kendaraan</th>
                                            <th>Tujuan</th>
                                            <th>Status</th>
                                            <th>Lama</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($riwayat as $index => $item): ?>
                                            <tr>
                                                <td><?= $index + 1 ?></td>
                                                <td><?= date('d/m/Y', strtotime($item['tanggal_pengajuan'])) ?></td>
                                                <td><?= htmlspecialchars($item['merk_type']) ?></td>
                                                <td><?= htmlspecialchars($item['tujuan']) ?></td>
                                                <td>
                                                    <?php 
                                                    $badge_class = 'secondary';
                                                    switch($item['status']) {
                                                        case 'selesai': $badge_class = 'success'; break;
                                                        case 'dipinjam': $badge_class = 'warning'; break;
                                                        case 'menunggu_persetujuan': $badge_class = 'info'; break;
                                                        case 'ditolak': $badge_class = 'danger'; break;
                                                    }
                                                    ?>
                                                    <span class="badge bg-<?= $badge_class ?>">
                                                        <?= ucfirst(str_replace('_', ' ', $item['status'])) ?>
                                                    </span>
                                                </td>
                                                <td><?= $item['lama_peminjaman_hari'] ? $item['lama_peminjaman_hari'] . ' hari' : '-' ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="text-center text-muted py-5">
                                <i class="fas fa-inbox fa-3x mb-3"></i>
                                <h5>Belum ada data peminjaman</h5>
                                <p>Tidak ada data untuk di-export</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>