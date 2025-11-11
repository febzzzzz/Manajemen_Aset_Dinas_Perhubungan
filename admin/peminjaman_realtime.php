<?php
require_once '../config/database.php';
require_once '../config/auth.php';
requireAdmin();

// Handle Pengembalian Kendaraan
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'kembalikan') {
    $id = $_POST['peminjaman_id'];
    $kondisi_kembali = $_POST['kondisi_kembali'];
    $keterangan_kembali = $_POST['keterangan_kembali'];
    $km_akhir = isset($_POST['km_akhir']) && $_POST['km_akhir'] !== '' ? intval($_POST['km_akhir']) : null;
    
    try {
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
            WHERE p.id = ?
        ");
        $stmt_check->execute([$id]);
        $peminjaman_data = $stmt_check->fetch();
        
        if (!$peminjaman_data) {
            throw new Exception("Data peminjaman tidak ditemukan.");
        }
        
        // Validasi KM: KM akhir tidak boleh lebih rendah dari KM sebelumnya
        if ($km_akhir !== null && $peminjaman_data['km_terakhir_sebelumnya'] !== null) {
            if ($km_akhir < $peminjaman_data['km_terakhir_sebelumnya']) {
                throw new Exception("KM akhir (" . number_format($km_akhir, 0, ',', '.') . " km) tidak boleh lebih rendah dari KM sebelumnya (" . number_format($peminjaman_data['km_terakhir_sebelumnya'], 0, ',', '.') . " km)");
            }
        }
        
        // Update peminjaman
        $stmt = $pdo->prepare("UPDATE peminjaman SET status = 'dikembalikan', tanggal_kembali = NOW(), kondisi_kembali = ?, keterangan_kembali = ?, km_akhir = ? WHERE id = ?");
        $stmt->execute([$kondisi_kembali, $keterangan_kembali, $km_akhir, $id]);
        
        // Update status kendaraan
        $stmt2 = $pdo->prepare("UPDATE aset_kendaraan SET status_pemakaian = 'tersedia', kondisi = ? WHERE id = (SELECT kendaraan_id FROM peminjaman WHERE id = ?)");
        $stmt2->execute([$kondisi_kembali == 'baik' ? 'baik' : ($kondisi_kembali == 'rusak ringan' ? 'rusak_ringan' : 'rusak_berat'), $id]);
        
        $_SESSION['success'] = 'Kendaraan berhasil dikembalikan!';
    } catch (Exception $e) {
        $_SESSION['error'] = 'Gagal memproses pengembalian: ' . $e->getMessage();
    }
    
    header('Location: peminjaman_realtime.php');
    exit();
}

// Get data peminjaman yang sedang berlangsung
try {
    $query = "
        SELECT p.*, 
               peg.nama as nama_peminjam, 
               peg.nip, 
               peg.jabatan,
               peg.telepon,
               k.jenis_kendaraan, 
               k.merk_type, 
               k.no_polisi,
               k.tahun,
               k.bahan,
               (SELECT p2.km_akhir 
                FROM peminjaman p2 
                WHERE p2.kendaraan_id = k.id 
                AND p2.km_akhir IS NOT NULL 
                AND p2.km_akhir > 0
                AND p2.id < p.id
                ORDER BY p2.tanggal_kembali DESC, p2.id DESC 
                LIMIT 1) as km_terakhir
        FROM peminjaman p
        JOIN pegawai peg ON p.pegawai_id = peg.id
        JOIN aset_kendaraan k ON p.kendaraan_id = k.id
        WHERE p.status = 'dipinjam'
        ORDER BY p.tanggal_pinjam ASC
    ";
    $stmt = $pdo->query($query);
    $peminjaman_aktif = $stmt->fetchAll();

    // Get statistik cepat
    $stmt_total = $pdo->query("SELECT COUNT(*) as total FROM peminjaman WHERE status = 'dipinjam'");
    $total_dipinjam = $stmt_total->fetch()['total'];

    $stmt_mobil = $pdo->query("SELECT COUNT(*) as total FROM peminjaman p JOIN aset_kendaraan k ON p.kendaraan_id = k.id WHERE p.status = 'dipinjam' AND k.jenis_kendaraan LIKE '%mobil%'");
    $mobil_dipinjam = $stmt_mobil->fetch()['total'];

    $stmt_motor = $pdo->query("SELECT COUNT(*) as total FROM peminjaman p JOIN aset_kendaraan k ON p.kendaraan_id = k.id WHERE p.status = 'dipinjam' AND k.jenis_kendaraan LIKE '%motor%'");
    $motor_dipinjam = $stmt_motor->fetch()['total'];
    
} catch (Exception $e) {
    // Fallback data jika ada error database
    $peminjaman_aktif = [];
    $total_dipinjam = 0;
    $mobil_dipinjam = 0;
    $motor_dipinjam = 0;
    $error_db = "Error database: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Peminjaman Real Time - Manajemen Aset Dishub</title>
    <link rel="stylesheet" href="../assets/css/peminjaman_realtime.css">
    <link rel="icon" type="image/png" href="../assets/images/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
</head>
<body>
    <!-- Sidebar Overlay for Mobile -->
    <div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

    <!-- Sidebar - Disesuaikan dengan Dashboard -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <div class="brand-text">
                <h5 class="text-white mb-0">
                    <i class="fas fa-building"></i>
                    <span>Dishub Admin</span>
                </h5>
            </div>
        </div>
        
        <ul class="sidebar-menu">
            <li>
                <a href="dashboard.php">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li>
                <a href="data_pegawai.php">
                    <i class="fas fa-users"></i>
                    <span>Data Pegawai</span>
                </a>
            </li>
            <li class="has-submenu">
                <a href="#" onclick="toggleSubmenu(this)">
                    <i class="fas fa-boxes"></i>
                    <span>Data Aset</span>
                </a>
                <ul class="submenu">
                    <li>
                        <a href="aset_kendaraan.php">
                            <i class="fas fa-car"></i>
                            <span>Kendaraan</span>
                        </a>
                    </li>
                    <li>
                        <a href="aset_kib_a.php">
                            <i class="fas fa-map"></i>
                            <span>Tanah (KIB A)</span>
                        </a>
                    </li>    
                    <li>
                        <a href="aset_kib_c.php">
                            <i class="fas fa-map"></i>
                            <span>Gedung (KIB C)</span>
                        </a>
                    </li>
                    <li>
                        <a href="aset_kib_d.php">
                            <i class="fas fa-building"></i>
                            <span>Infrastruktur (KIB D)</span>
                        </a>
                    </li>
                </ul>
            </li>
            <li>
                <a href="riwayat_peminjaman.php">
                    <i class="fas fa-history"></i>
                    <span>Riwayat Peminjaman</span>
                </a>
            </li>
            <li>
                <a href="pemeliharaan_kendaraan.php">
                    <i class="fas fa-tools"></i>
                    <span>Pemeliharaan</span>
                </a>
            </li>
            <li>
                <a href="peminjaman_realtime.php" class="active">
                    <i class="fas fa-clipboard-list"></i>
                    <span>Peminjaman</span>
                </a>
            </li>
            <li>
                <a href="pengaturan.php">
                    <i class="fas fa-cogs"></i>
                    <span>Pengaturan</span>
                </a>
            </li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <!-- Top Navbar - Disesuaikan dengan Dashboard -->
        <div class="top-navbar">
            <div class="d-flex align-items-center">
                <!-- Mobile Toggle Button -->
                <button class="sidebar-toggle me-3" id="sidebarToggle" onclick="toggleSidebar()">
                    <i class="fas fa-bars"></i>
                </button>
                <div>
                    <span class="h5 mb-0 d-none d-sm-inline">Peminjaman Real Time</span>
                    <span class="h6 mb-0 d-sm-none">Peminjaman RT</span>
                    <span class="badge bg-warning ms-2"><?= $total_dipinjam ?> Aktif</span>
                </div>
            </div>
            <div class="user-info">
                <button class="btn btn-sm btn-outline-primary me-2" onclick="refreshData()" title="Refresh Data">
                    <i class="fas fa-sync-alt"></i>
                    <span class="d-none d-sm-inline ms-1">Refresh</span>
                </button>
                <div class="dropdown">
                    <button class="btn btn-link dropdown-toggle text-decoration-none p-0" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="fas fa-user-circle me-2"></i>
                        <span class="d-none d-md-inline"><?= $_SESSION['nama'] ?></span>
                        <span class="d-md-none">Menu</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="pengaturan.php">
                            <i class="fas fa-cogs me-2"></i>Pengaturan
                        </a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="../logout.php">
                            <i class="fas fa-sign-out-alt me-2"></i>Logout
                        </a></li>
                    </ul>
                </div>
                <div class="last-update d-none d-md-flex">
                    Terakhir diupdate: <span id="lastUpdate"><?= date('H:i:s') ?></span>
                </div>
            </div>
        </div>

        <!-- Content -->
        <div class="content-wrapper">
            <!-- Alert Messages -->
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <i class="fas fa-check-circle me-2"></i><?= $_SESSION['success'] ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php unset($_SESSION['success']); ?>
            <?php endif; ?>

            <?php if (isset($_SESSION['error']) || isset($error_db)): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <i class="fas fa-exclamation-triangle me-2"></i><?= $_SESSION['error'] ?? $error_db ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php unset($_SESSION['error']); ?>
            <?php endif; ?>

            <!-- Page Header -->
            <div class="page-header">
                <div class="d-flex justify-content-between align-items-start flex-wrap">
                    <div class="mb-3 mb-md-0">
                        <h2 class="page-title mb-1">Monitor Peminjaman Real Time</h2>
                        <p class="page-subtitle">Pantau kendaraan yang sedang dipinjam secara real time</p>
                    </div>
                    <div class="last-update d-md-none">
                        Terakhir diupdate: <span id="lastUpdateMobile"><?= date('H:i:s') ?></span>
                    </div>
                </div>
            </div>

            <!-- Statistics Cards -->
            <div class="row mb-4">
                <div class="col-12 col-md-4 mb-3">
                    <div class="card stat-card bg-warning text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="card-subtitle mb-2">Total Dipinjam</h6>
                                    <h3 class="mb-0"><?= $total_dipinjam ?></h3>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-clock fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-4 mb-3">
                    <div class="card stat-card bg-primary text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="card-subtitle mb-2">Mobil Dipinjam</h6>
                                    <h3 class="mb-0"><?= $mobil_dipinjam ?></h3>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-car fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-4 mb-3">
                    <div class="card stat-card bg-info text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="card-subtitle mb-2">Motor Dipinjam</h6>
                                    <h3 class="mb-0"><?= $motor_dipinjam ?></h3>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-motorcycle fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <?php if (empty($peminjaman_aktif)): ?>
            <!-- No Active Loans -->
            <div class="card shadow-sm">
                <div class="card-body text-center py-5">
                    <i class="fas fa-clipboard-check fa-4x text-muted mb-3"></i>
                    <h4 class="text-muted">Tidak Ada Peminjaman Aktif</h4>
                    <p class="text-muted mb-4">Semua kendaraan telah dikembalikan</p>
                    <button class="btn btn-primary" onclick="refreshData()">
                        <i class="fas fa-sync-alt me-2"></i>Refresh Data
                    </button>
                </div>
            </div>
            <?php else: ?>
            <!-- Active Loans -->
            <div class="row">
                <?php foreach ($peminjaman_aktif as $row): 
                    $tanggal_pinjam = new DateTime($row['tanggal_pinjam']);
                    $sekarang = new DateTime();
                    $durasi = $sekarang->diff($tanggal_pinjam);
                    
                    $jam_total = ($durasi->days * 24) + $durasi->h;
                    $class_card = '';
                    if ($jam_total > 24) {
                        $class_card = 'overdue';
                    } elseif ($jam_total > 8) {
                        $class_card = 'warning';
                    }
                ?>
                <div class="col-12 col-md-6 col-xl-4 mb-4">
                    <div class="card activity-card <?= $class_card ?> h-100">
                        <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                            <span class="badge bg-<?= strpos(strtolower($row['jenis_kendaraan']), 'motor') !== false ? 'info' : 'primary' ?> mb-2 mb-sm-0">
                                <i class="fas fa-<?= strpos(strtolower($row['jenis_kendaraan']), 'motor') !== false ? 'motorcycle' : 'car' ?>"></i>
                                <?= htmlspecialchars($row['jenis_kendaraan']) ?>
                            </span>
                            <span class="duration-badge badge bg-secondary">
                                <span class="d-none d-sm-inline"><?= $durasi->format('%d hari %h jam %i menit') ?></span>
                                <span class="d-sm-none"><?= $durasi->format('%dh %hj %im') ?></span>
                            </span>
                        </div>
                        <div class="card-body">
                            <h6 class="card-title"><?= htmlspecialchars($row['merk_type']) ?></h6>
                            <p class="card-text small">
                                <strong>Plat:</strong> <?= htmlspecialchars($row['no_polisi']) ?><br>
                                <strong>Tahun:</strong> <?= htmlspecialchars($row['tahun']) ?>
                            </p>
                            
                            <hr class="my-2">
                            
                            <div class="mb-2">
                                <strong><i class="fas fa-user text-primary me-1"></i> Peminjam:</strong><br>
                                <span class="fw-bold"><?= htmlspecialchars($row['nama_peminjam']) ?></span><br>
                                <small class="text-muted"><?= htmlspecialchars($row['jabatan']) ?></small>
                            </div>
                            
                            <div class="mb-2">
                                <strong><i class="fas fa-map-marker-alt text-danger me-1"></i> Tujuan:</strong><br>
                                <small><?= htmlspecialchars($row['tujuan']) ?></small>
                            </div>
                            
                            <div class="mb-3">
                                <strong><i class="fas fa-calendar text-success me-1"></i> Dipinjam:</strong><br>
                                <small>
                                    <span class="d-none d-sm-inline"><?= date('d/m/Y H:i', strtotime($row['tanggal_pinjam'])) ?></span>
                                    <span class="d-sm-none"><?= date('d/m H:i', strtotime($row['tanggal_pinjam'])) ?></span>
                                </small>
                            </div>
                            
                            <div class="mb-2">
                                <small class="text-muted">
                                    <i class="fas fa-phone me-1"></i> <?= htmlspecialchars($row['telepon']) ?>
                                </small>
                            </div>
                        </div>
                        <div class="card-footer">
                            <div class="d-grid gap-2">
                                <button class="btn btn-success btn-sm" onclick="prosesPengembalian(<?= htmlspecialchars(json_encode($row)) ?>)">
                                    <i class="fas fa-undo me-1"></i> 
                                    <span class="d-none d-sm-inline">Proses Pengembalian</span>
                                    <span class="d-sm-none">Kembalikan</span>
                                </button>
                                <button class="btn btn-outline-info btn-sm" onclick="hubungiPeminjam('<?= htmlspecialchars($row['telepon']) ?>', '<?= htmlspecialchars($row['nama_peminjam']) ?>')">
                                    <i class="fas fa-phone me-1"></i> 
                                    <span class="d-none d-sm-inline">Hubungi Peminjam</span>
                                    <span class="d-sm-none">Hubungi</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal Pengembalian -->
    <div class="modal fade" id="pengembalianModal" tabindex="-1" aria-labelledby="pengembalianModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="pengembalianModalLabel">Proses Pengembalian Kendaraan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" id="pengembalianForm">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="kembalikan">
                        <input type="hidden" id="peminjaman_id" name="peminjaman_id">
                        
                        <div id="kendaraanInfo" class="mb-3">
                            <!-- Info kendaraan akan ditampilkan di sini -->
                        </div>
                        
                        <div class="mb-3">
                            <label for="kondisi_kembali" class="form-label">Kondisi Kendaraan *</label>
                            <select class="form-select" id="kondisi_kembali" name="kondisi_kembali" required>
                                <option value="">Pilih Kondisi</option>
                                <option value="baik">Baik</option>
                                <option value="rusak ringan">Rusak Ringan</option>
                                <option value="rusak berat">Rusak Berat</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="km_akhir" class="form-label">KM Akhir (Opsional)</label>
                            <input type="number" class="form-control" id="km_akhir" name="km_akhir" 
                                   placeholder="Masukkan angka KM" min="0">
                            <small class="text-muted" id="km_info">Masukkan kilometer akhir kendaraan</small>
                            <input type="hidden" id="km_terakhir" value="0">
                        </div>
                        
                        <div class="mb-3">
                            <label for="keterangan_kembali" class="form-label">Keterangan</label>
                            <textarea class="form-control" id="keterangan_kembali" name="keterangan_kembali" 
                                      rows="3" placeholder="Catatan kondisi kendaraan atau kejadian selama peminjaman"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-check me-1"></i> Konfirmasi Pengembalian
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <script>
        // Mobile sidebar toggle function - Dari Dashboard
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarOverlay');
            
            sidebar.classList.toggle('show');
            overlay.classList.toggle('show');
        }

        // Close sidebar when clicking outside on mobile - Dari Dashboard
        document.addEventListener('click', function(e) {
            const sidebar = document.getElementById('sidebar');
            const toggle = document.getElementById('sidebarToggle');
            
            if (window.innerWidth <= 768) {
                if (!sidebar.contains(e.target) && !toggle.contains(e.target) && sidebar.classList.contains('show')) {
                    toggleSidebar();
                }
            }
        });

        // Handle window resize - Dari Dashboard
        window.addEventListener('resize', function() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarOverlay');
            
            if (window.innerWidth > 768) {
                sidebar.classList.remove('show');
                overlay.classList.remove('show');
            }
        });

        // Submenu toggle function - Dari Dashboard
        function toggleSubmenu(element) {
            const parentLi = element.parentElement;
            parentLi.classList.toggle('open');
        }

        // Modal and form functions
        function prosesPengembalian(data) {
            document.getElementById('peminjaman_id').value = data.id;
            
            const info = `
                <div class="alert alert-info">
                    <h6><i class="fas fa-car"></i> ${data.merk_type}</h6>
                    <div class="row">
                        <div class="col-md-6">
                            <p class="mb-1"><strong>Plat Nomor:</strong> ${data.no_polisi}</p>
                            <p class="mb-1"><strong>Tahun:</strong> ${data.tahun}</p>
                        </div>
                        <div class="col-md-6">
                            <p class="mb-1"><strong>Peminjam:</strong> ${data.nama_peminjam}</p>
                            <p class="mb-0"><strong>Dipinjam:</strong> ${new Date(data.tanggal_pinjam).toLocaleString('id-ID')}</p>
                        </div>
                    </div>
                </div>
            `;
            
            document.getElementById('kendaraanInfo').innerHTML = info;
            
            // Set km_terakhir dan update info
            const kmTerakhir = data.km_terakhir || 0;
            const kmInput = document.getElementById('km_akhir');
            const kmInfo = document.getElementById('km_info');
            const kmTerakhirInput = document.getElementById('km_terakhir');
            
            kmTerakhirInput.value = kmTerakhir;
            
            if (kmTerakhir > 0) {
                kmInput.setAttribute('min', kmTerakhir);
                kmInfo.innerHTML = `KM sebelumnya: <strong>${kmTerakhir.toLocaleString('id-ID')}</strong> km. Masukkan KM akhir (minimal ${kmTerakhir.toLocaleString('id-ID')} km)`;
                kmInfo.classList.add('text-info');
            } else {
                kmInput.setAttribute('min', '0');
                kmInfo.innerHTML = 'Masukkan kilometer akhir kendaraan';
                kmInfo.classList.remove('text-info');
            }
            
            // Reset form
            document.getElementById('pengembalianForm').reset();
            document.getElementById('peminjaman_id').value = data.id;
            kmTerakhirInput.value = kmTerakhir;
            
            var modal = new bootstrap.Modal(document.getElementById('pengembalianModal'));
            modal.show();
        }
        
        function hubungiPeminjam(telepon, nama) {
            if (confirm(`Hubungi ${nama} di nomor ${telepon}?`)) {
                // Try to open phone app
                if (/Mobi|Android/i.test(navigator.userAgent)) {
                    window.open(`tel:${telepon}`, '_self');
                } else {
                    // For desktop, copy to clipboard
                    navigator.clipboard.writeText(telepon).then(() => {
                        alert(`Nomor ${telepon} telah disalin ke clipboard`);
                    }).catch(() => {
                        alert(`Nomor telepon: ${telepon}`);
                    });
                }
            }
        }
        
        function refreshData() {
            // Show loading state
            const refreshBtn = document.querySelector('[onclick="refreshData()"]');
            const originalContent = refreshBtn.innerHTML;
            refreshBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> <span class="d-none d-sm-inline">Loading...</span>';
            refreshBtn.disabled = true;
            
            // Simulate loading delay for better UX
            setTimeout(() => {
                location.reload();
            }, 500);
        }
        
        // Auto refresh and time update
        let autoRefreshInterval;
        
        function updateTime() {
            const now = new Date().toLocaleTimeString('id-ID');
            document.getElementById('lastUpdate').textContent = now;
            const mobileUpdate = document.getElementById('lastUpdateMobile');
            if (mobileUpdate) {
                mobileUpdate.textContent = now;
            }
        }

        function startAutoRefresh() {
            // Update time every 30 seconds
            setInterval(updateTime, 30000);
            
            // Full refresh every 5 minutes (300000ms)
            autoRefreshInterval = setInterval(() => {
                if (!document.hidden) { // Only refresh if page is visible
                    refreshData();
                }
            }, 300000);
        }

        // Initialize on DOM load
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize auto refresh
            startAutoRefresh();
            
            // Auto-dismiss alerts after 5 seconds
            setTimeout(() => {
                const alerts = document.querySelectorAll('.alert');
                alerts.forEach(alert => {
                    if (alert.querySelector('.btn-close')) {
                        alert.style.transition = 'opacity 0.5s';
                        alert.style.opacity = '0';
                        setTimeout(() => alert.remove(), 500);
                    }
                });
            }, 5000);
        });

        // Page visibility API to pause/resume auto-refresh
        document.addEventListener('visibilitychange', function() {
            if (document.hidden) {
                clearInterval(autoRefreshInterval);
            } else {
                startAutoRefresh();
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
        document.getElementById('pengembalianForm').addEventListener('submit', function(e) {
            const kmAkhir = document.getElementById('km_akhir').value;
            const kmTerakhir = parseInt(document.getElementById('km_terakhir').value) || 0;
            
            // Validasi KM jika diisi
            if (kmAkhir) {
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
            
            return true;
        });

        console.log('✅ Peminjaman Realtime system loaded successfully');
        console.log('📱 Mobile responsive features enabled');
        console.log('🔄 Auto-refresh activated');
        console.log('✅ KM validation enabled');
    </script>
</body>
</html>