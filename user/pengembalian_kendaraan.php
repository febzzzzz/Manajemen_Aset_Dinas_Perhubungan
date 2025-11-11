<?php
require_once '../config/database.php';
require_once '../config/auth.php';
requireLogin();

// Get current user data
$stmt_user = $pdo->prepare("SELECT pegawai_id FROM users WHERE id = ?");
$stmt_user->execute([$_SESSION['user_id']]);
$user_data = $stmt_user->fetch();

if (!$user_data || !$user_data['pegawai_id']) {
    die("Error: Data pegawai tidak ditemukan untuk user ini.");
}

// Handle pengembalian
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'return') {
    $peminjaman_id = $_POST['peminjaman_id'];
    $kondisi_kembali = $_POST['kondisi_kembali'];
    $keterangan_kembali = $_POST['keterangan_kembali'];
    $km_akhir = isset($_POST['km_akhir']) && $_POST['km_akhir'] !== '' ? intval($_POST['km_akhir']) : null;
    
    try {
        $pdo->beginTransaction();
        
        // Get kendaraan_id dan km terakhir sebelumnya
        $stmt_check = $pdo->prepare("
            SELECT p.kendaraan_id,
                   (SELECT p2.km_akhir 
                    FROM peminjaman p2 
                    WHERE p2.kendaraan_id = p.kendaraan_id 
                    AND p2.km_akhir IS NOT NULL 
                    AND p2.km_akhir > 0
                    AND p2.id < p.id
                    ORDER BY p2.tanggal_kembali DESC, p2.id DESC 
                    LIMIT 1) as km_terakhir_sebelumnya
            FROM peminjaman p 
            WHERE p.id = ? AND p.pegawai_id = ?
        ");
        $stmt_check->execute([$peminjaman_id, $user_data['pegawai_id']]);
        $peminjaman_data = $stmt_check->fetch();
        
        if (!$peminjaman_data) {
            throw new Exception("Data peminjaman tidak ditemukan.");
        }
        
        // Validasi KM: KM akhir tidak boleh lebih rendah dari KM sebelumnya
        if ($km_akhir !== null && $peminjaman_data['km_terakhir_sebelumnya'] !== null) {
            if ($km_akhir < $peminjaman_data['km_terakhir_sebelumnya']) {
                throw new Exception("KM akhir ($km_akhir) tidak boleh lebih rendah dari KM sebelumnya (" . $peminjaman_data['km_terakhir_sebelumnya'] . ")");
            }
        }
        
        // Update peminjaman
        $stmt = $pdo->prepare("UPDATE peminjaman SET status = 'dikembalikan', tanggal_kembali = NOW(), kondisi_kembali = ?, keterangan_kembali = ?, km_akhir = ? WHERE id = ? AND pegawai_id = ?");
        $result = $stmt->execute([$kondisi_kembali, $keterangan_kembali, $km_akhir, $peminjaman_id, $user_data['pegawai_id']]);
        
        if ($result) {
            // Get kendaraan_id
            $stmt_get = $pdo->prepare("SELECT kendaraan_id FROM peminjaman WHERE id = ?");
            $stmt_get->execute([$peminjaman_id]);
            $peminjaman = $stmt_get->fetch();
            
            if ($peminjaman) {
                // Update status kendaraan
                $stmt_update = $pdo->prepare("UPDATE aset_kendaraan SET status_pemakaian = 'tersedia' WHERE id = ?");
                $stmt_update->execute([$peminjaman['kendaraan_id']]);
            }
            
            $pdo->commit();
            $success = "Kendaraan berhasil dikembalikan!";
        } else {
            $pdo->rollback();
            $error = "Gagal mengembalikan kendaraan!";
        }
    } catch (Exception $e) {
        $pdo->rollback();
        $error = "Error: " . $e->getMessage();
    }
}

// Get user's active loans
$stmt = $pdo->prepare("
    SELECT p.*, ak.kode_aset, ak.merk, ak.model, ak.plat_nomor, ak.jenis, ak.tahun,
           (SELECT p2.km_akhir 
            FROM peminjaman p2 
            WHERE p2.kendaraan_id = ak.id 
            AND p2.km_akhir IS NOT NULL 
            AND p2.km_akhir > 0
            AND p2.id < p.id
            ORDER BY p2.tanggal_kembali DESC, p2.id DESC 
            LIMIT 1) as km_terakhir
    FROM peminjaman p 
    JOIN aset_kendaraan ak ON p.kendaraan_id = ak.id 
    WHERE p.pegawai_id = ? AND p.status = 'dipinjam'
    ORDER BY p.tanggal_pinjam DESC
");
$stmt->execute([$user_data['pegawai_id']]);
$active_loans = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengembalian Kendaraan - Manajemen Aset Dishub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>
    <?php include '../includes/user_navbar.php'; ?>
    
    <div class="container-fluid mt-4">
        <div class="row">
            <div class="col-12">
                <h1 class="mb-4">Pengembalian Kendaraan</h1>
                
                <?php if(isset($success)): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-2"></i>
                    <?= $success ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>
                
                <?php if(isset($error)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <?= $error ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>
                
                <?php if(count($active_loans) > 0): ?>
                <div class="row">
                    <?php foreach($active_loans as $loan): ?>
                        <?php 
                        $duration = time() - strtotime($loan['tanggal_pinjam']);
                        $hours = floor($duration / 3600);
                        $days = floor($hours / 24);
                        ?>
                        <div class="col-md-6 col-lg-4 mb-4">
                            <div class="card <?= $days > 3 ? 'border-danger' : ($days > 1 ? 'border-warning' : 'border-success') ?>">
                                <div class="card-header d-flex justify-content-between align-items-center">
                                    <h6 class="mb-0">
                                        <i class="fas fa-<?= $loan['jenis'] == 'mobil' ? 'car' : 'motorcycle' ?> me-2"></i>
                                        <?= htmlspecialchars($loan['plat_nomor']) ?>
                                    </h6>
                                    <span class="badge bg-<?= $days > 3 ? 'danger' : ($days > 1 ? 'warning' : 'success') ?>">
                                        <?= $days ?> hari
                                    </span>
                                </div>
                                <div class="card-body">
                                    <h5 class="card-title"><?= htmlspecialchars($loan['merk']) ?> <?= htmlspecialchars($loan['model']) ?></h5>
                                    <div class="mb-3">
                                        <small class="text-muted">
                                            <strong>Kode Aset:</strong> <?= htmlspecialchars($loan['kode_aset']) ?><br>
                                            <strong>Tahun:</strong> <?= htmlspecialchars($loan['tahun']) ?><br>
                                            <strong>Tujuan:</strong> <?= htmlspecialchars($loan['tujuan']) ?><br>
                                            <strong>Mulai Pinjam:</strong> <?= date('d/m/Y H:i', strtotime($loan['tanggal_pinjam'])) ?><br>
                                            <strong>Durasi:</strong> <?= $days ?> hari <?= $hours % 24 ?> jam
                                        </small>
                                    </div>
                                    
                                    <button class="btn btn-primary w-100" onclick="showReturnModal(<?= htmlspecialchars(json_encode($loan)) ?>)">
                                        <i class="fas fa-undo me-2"></i>
                                        Kembalikan Kendaraan
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="text-center py-5">
                    <i class="fas fa-check-circle fa-5x text-success mb-3"></i>
                    <h3>Tidak Ada Kendaraan yang Dipinjam</h3>
                    <p class="text-muted">Anda tidak memiliki kendaraan yang sedang dipinjam saat ini.</p>
                    <a href="peminjaman_kendaraan.php" class="btn btn-primary">
                        <i class="fas fa-car me-2"></i>
                        Ajukan Peminjaman Baru
                    </a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Modal Pengembalian -->
    <div class="modal fade" id="returnModal" tabindex="-1" aria-labelledby="returnModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST" id="returnForm">
                    <div class="modal-header">
                        <h5 class="modal-title" id="returnModalLabel">
                            <i class="fas fa-undo me-2"></i>
                            Pengembalian Kendaraan
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="return">
                        <input type="hidden" name="peminjaman_id" id="return_peminjaman_id">
                        
                        <!-- Info Kendaraan -->
                        <div class="card bg-light mb-4">
                            <div class="card-body">
                                <h6 class="card-title">Informasi Kendaraan</h6>
                                <div class="row">
                                    <div class="col-md-6">
                                        <strong>Kendaraan:</strong> <span id="info_kendaraan"></span><br>
                                        <strong>Plat Nomor:</strong> <span id="info_plat"></span><br>
                                        <strong>Kode Aset:</strong> <span id="info_kode"></span>
                                    </div>
                                    <div class="col-md-6">
                                        <strong>Tujuan:</strong> <span id="info_tujuan"></span><br>
                                        <strong>Mulai Pinjam:</strong> <span id="info_mulai"></span><br>
                                        <strong>Durasi:</strong> <span id="info_durasi"></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Form Pengembalian -->
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="kondisi_kembali" class="form-label">
                                    <i class="fas fa-tools me-2"></i>
                                    Kondisi Kendaraan Saat Dikembalikan <span class="text-danger">*</span>
                                </label>
                                <select class="form-select" name="kondisi_kembali" id="kondisi_kembali" required>
                                    <option value="">Pilih Kondisi</option>
                                    <option value="baik">Baik (Tidak ada masalah)</option>
                                    <option value="rusak ringan">Rusak Ringan (Goresan, lecet kecil)</option>
                                    <option value="rusak berat">Rusak Berat (Kerusakan mesin/body)</option>
                                </select>
                            </div>
                            
                            <div class="col-md-6 mb-3" id="km_field" style="display: none;">
                                <label for="km_akhir" class="form-label">
                                    <i class="fas fa-tachometer-alt me-2"></i>
                                    Kilometer Akhir <span class="text-danger">*</span>
                                </label>
                                <input type="number" class="form-control" name="km_akhir" id="km_akhir" placeholder="Masukkan KM akhir" min="0" step="1">
                                <small class="text-muted" id="km_info">Khusus untuk kendaraan bermotor</small>
                                <input type="hidden" id="km_terakhir" value="0">
                            </div>
                            
                            <div class="col-12 mb-3">
                                <label for="keterangan_kembali" class="form-label">
                                    <i class="fas fa-comment me-2"></i>
                                    Keterangan Pengembalian
                                </label>
                                <textarea class="form-control" name="keterangan_kembali" id="keterangan_kembali" rows="4" placeholder="Jelaskan kondisi kendaraan, masalah yang ditemukan (jika ada), atau catatan lainnya..."></textarea>
                            </div>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Perhatian:</strong> Pastikan kendaraan dalam kondisi bersih dan bahan bakar terisi. Laporkan jika ada kerusakan atau masalah yang terjadi selama peminjaman.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="fas fa-times me-2"></i>
                            Batal
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-check me-2"></i>
                            Konfirmasi Pengembalian
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        function showReturnModal(loan) {
            // Set data
            document.getElementById('return_peminjaman_id').value = loan.id;
            document.getElementById('info_kendaraan').textContent = loan.merk + ' ' + loan.model;
            document.getElementById('info_plat').textContent = loan.plat_nomor;
            document.getElementById('info_kode').textContent = loan.kode_aset;
            document.getElementById('info_tujuan').textContent = loan.tujuan;
            document.getElementById('info_mulai').textContent = new Date(loan.tanggal_pinjam).toLocaleString('id-ID');
            
            // Calculate duration
            const duration = Date.now() - new Date(loan.tanggal_pinjam).getTime();
            const days = Math.floor(duration / (1000 * 60 * 60 * 24));
            const hours = Math.floor((duration % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
            document.getElementById('info_durasi').textContent = days + ' hari ' + hours + ' jam';
            
            // Show/hide KM field for motor vehicles
            const kmField = document.getElementById('km_field');
            const kmInput = document.getElementById('km_akhir');
            const kmInfo = document.getElementById('km_info');
            const kmTerakhirInput = document.getElementById('km_terakhir');
            
            if (loan.jenis === 'mobil' || loan.jenis === 'motor') {
                kmField.style.display = 'block';
                
                // Set km_terakhir dan tampilkan info
                const kmTerakhir = loan.km_terakhir || 0;
                kmTerakhirInput.value = kmTerakhir;
                
                if (kmTerakhir > 0) {
                    kmInput.setAttribute('min', kmTerakhir);
                    kmInfo.innerHTML = `KM sebelumnya: <strong>${kmTerakhir.toLocaleString('id-ID')}</strong> km. Masukkan KM akhir (minimal ${kmTerakhir.toLocaleString('id-ID')} km)`;
                    kmInfo.classList.add('text-info');
                } else {
                    kmInput.setAttribute('min', '0');
                    kmInfo.innerHTML = 'Khusus untuk kendaraan bermotor. Masukkan KM akhir.';
                    kmInfo.classList.remove('text-info');
                }
            } else {
                kmField.style.display = 'none';
            }
            
            // Reset form
            document.getElementById('returnForm').reset();
            document.getElementById('return_peminjaman_id').value = loan.id;
            
            // Show modal
            const modal = new bootstrap.Modal(document.getElementById('returnModal'));
            modal.show();
        }
        
        // Auto-fill keterangan based on kondisi
        document.getElementById('kondisi_kembali').addEventListener('change', function() {
            const keterangan = document.getElementById('keterangan_kembali');
            const kondisi = this.value;
            
            if (kondisi === 'baik') {
                keterangan.value = 'Kendaraan dikembalikan dalam kondisi baik, tidak ada masalah yang ditemukan.';
            } else if (kondisi === 'rusak ringan') {
                keterangan.value = 'Kendaraan mengalami kerusakan ringan: ';
            } else if (kondisi === 'rusak berat') {
                keterangan.value = 'Kendaraan mengalami kerusakan berat: ';
            }
        });
        
        // Real-time validation for KM input
        document.getElementById('km_akhir').addEventListener('input', function() {
            const kmAkhir = parseInt(this.value) || 0;
            const kmTerakhir = parseInt(document.getElementById('km_terakhir').value) || 0;
            const kmInfo = document.getElementById('km_info');
            
            if (kmTerakhir > 0 && kmAkhir > 0) {
                if (kmAkhir < kmTerakhir) {
                    this.classList.add('is-invalid');
                    this.classList.remove('is-valid');
                    kmInfo.innerHTML = `<span class="text-danger"><i class="fas fa-exclamation-triangle"></i> KM akhir (${kmAkhir.toLocaleString('id-ID')}) tidak boleh lebih rendah dari KM sebelumnya (${kmTerakhir.toLocaleString('id-ID')}) km</span>`;
                } else {
                    this.classList.remove('is-invalid');
                    this.classList.add('is-valid');
                    const selisih = kmAkhir - kmTerakhir;
                    kmInfo.innerHTML = `<span class="text-success"><i class="fas fa-check-circle"></i> Valid! Jarak tempuh: ${selisih.toLocaleString('id-ID')} km</span>`;
                }
            }
        });
        
        // Form validation
        document.getElementById('returnForm').addEventListener('submit', function(e) {
            const kondisi = document.getElementById('kondisi_kembali').value;
            const keterangan = document.getElementById('keterangan_kembali').value.trim();
            const kmField = document.getElementById('km_field');
            const kmAkhir = document.getElementById('km_akhir').value;
            const kmTerakhir = parseInt(document.getElementById('km_terakhir').value) || 0;
            
            if (!kondisi) {
                e.preventDefault();
                alert('Silakan pilih kondisi kendaraan saat dikembalikan.');
                return;
            }
            
            if (!keterangan) {
                e.preventDefault();
                alert('Silakan isi keterangan pengembalian.');
                return;
            }
            
            if ((kondisi === 'rusak ringan' || kondisi === 'rusak berat') && keterangan.length < 20) {
                e.preventDefault();
                alert('Untuk kondisi rusak, mohon jelaskan lebih detail kerusakan yang terjadi.');
                return;
            }
            
            // Validasi KM jika field ditampilkan
            if (kmField.style.display !== 'none' && kmAkhir) {
                const kmAkhirInt = parseInt(kmAkhir);
                
                if (kmTerakhir > 0 && kmAkhirInt < kmTerakhir) {
                    e.preventDefault();
                    alert(`KM akhir (${kmAkhirInt.toLocaleString('id-ID')} km) tidak boleh lebih rendah dari KM sebelumnya (${kmTerakhir.toLocaleString('id-ID')} km).\n\nHarap masukkan KM yang benar.`);
                    document.getElementById('km_akhir').focus();
                    return false;
                }
                
                if (kmAkhirInt < 0) {
                    e.preventDefault();
                    alert('KM akhir tidak boleh bernilai negatif.');
                    document.getElementById('km_akhir').focus();
                    return false;
                }
            }
            
            // Confirm before submit
            if (!confirm('Apakah Anda yakin ingin mengembalikan kendaraan ini?')) {
                e.preventDefault();
                return false;
            }
            
            return true;
        });
    </script>
</body>
</html>
