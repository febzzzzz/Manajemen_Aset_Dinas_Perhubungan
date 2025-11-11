<?php
require_once '../config/database.php';
require_once '../config/auth.php';
requireAdmin();

// Handle Delete
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM aset_kib_d WHERE id = ?");
    $stmt->execute([$id]);
    header('Location: aset_kib_d_dermaga.php');
    exit();
}

// Handle Add/Edit
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Informasi Organisasi
    $provinsi = $_POST['provinsi'] ?? 'PROVINSI KALIMANTAN TENGAH';
    $kabupaten_kota = $_POST['kabupaten_kota'] ?? 'PEMERINTAH PROVINSI KALIMANTAN TENGAH';
    $bidang = $_POST['bidang'] ?? 'Bidang Perhubungan';
    $unit_organisasi = $_POST['unit_organisasi'] ?? 'Dinas Perhubungan';
    $sub_unit_organisasi = $_POST['sub_unit_organisasi'] ?? 'Dinas Perhubungan';
    $no_kode_lokasi = $_POST['no_kode_lokasi'] ?? null;
    
    // Informasi Dasar
    $kode_barang = $_POST['kode_barang'];
    $register = $_POST['register'];
    $nama_barang = $_POST['nama_barang'];
    $lokasi = $_POST['lokasi'];
    $is_dermaga = $_POST['is_dermaga'] ?? 'Ya';
    
    // Spesifikasi Teknis
    $jenis_konstruksi = $_POST['jenis_konstruksi'];
    $panjang = $_POST['panjang'] ?? null;
    $lebar = $_POST['lebar'] ?? null;
    $luas = $_POST['luas'];
    
    // Dokumen & Tanah
    $tgl_dokumen = $_POST['tgl_dokumen'] ?? null;
    $no_dokumen = $_POST['no_dokumen'];
    $status_tanah = $_POST['status_tanah'];
    $no_kode_tanah = $_POST['no_kode_tanah'];
    $asal_usul = $_POST['asal_usul'];
    
    // Harga & Kondisi
    $harga = $_POST['harga'];
    $total_harga = $_POST['total_harga'];
    $kondisi = $_POST['kondisi'] ?? null;
    $keterangan = $_POST['keterangan'] ?? null;
    
    if (isset($_POST['id']) && !empty($_POST['id'])) {
        // Update
        $id = $_POST['id'];
        $stmt = $pdo->prepare("UPDATE aset_kib_d SET 
            provinsi=?, kabupaten_kota=?, bidang=?, unit_organisasi=?, sub_unit_organisasi=?, no_kode_lokasi=?,
            kode_barang=?, register=?, nama_barang=?, lokasi=?, is_dermaga=?,
            jenis_konstruksi=?, panjang=?, lebar=?, luas=?,
            tgl_dokumen=?, no_dokumen=?, status_tanah=?, no_kode_tanah=?, asal_usul=?,
            harga=?, total_harga=?, kondisi=?, keterangan=?
            WHERE id=?");
        $stmt->execute([
            $provinsi, $kabupaten_kota, $bidang, $unit_organisasi, $sub_unit_organisasi, $no_kode_lokasi,
            $kode_barang, $register, $nama_barang, $lokasi, $is_dermaga,
            $jenis_konstruksi, $panjang, $lebar, $luas,
            $tgl_dokumen, $no_dokumen, $status_tanah, $no_kode_tanah, $asal_usul,
            $harga, $total_harga, $kondisi, $keterangan,
            $id
        ]);
    } else {
        // Insert
        $stmt = $pdo->prepare("INSERT INTO aset_kib_d 
            (provinsi, kabupaten_kota, bidang, unit_organisasi, sub_unit_organisasi, no_kode_lokasi,
             kode_barang, register, nama_barang, lokasi, is_dermaga,
             jenis_konstruksi, panjang, lebar, luas,
             tgl_dokumen, no_dokumen, status_tanah, no_kode_tanah, asal_usul,
             harga, total_harga, kondisi, keterangan) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $provinsi, $kabupaten_kota, $bidang, $unit_organisasi, $sub_unit_organisasi, $no_kode_lokasi,
            $kode_barang, $register, $nama_barang, $lokasi, $is_dermaga,
            $jenis_konstruksi, $panjang, $lebar, $luas,
            $tgl_dokumen, $no_dokumen, $status_tanah, $no_kode_tanah, $asal_usul,
            $harga, $total_harga, $kondisi, $keterangan
        ]);
    }
    header('Location: aset_kib_d_dermaga.php');
    exit();
}

// Get data with error handling
try {
    $stmt = $pdo->query("SELECT * FROM aset_kib_d WHERE is_dermaga = 'Ya' ORDER BY id DESC");
    $kib_d = $stmt->fetchAll();
} catch (PDOException $e) {
    // If column doesn't exist, try without filter
    $stmt = $pdo->query("SELECT * FROM aset_kib_d ORDER BY id DESC");
    $kib_d = $stmt->fetchAll();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KIB D - Dermaga - Manajemen Aset Dishub</title>
    <!-- <link rel="stylesheet" href="../assets/css/admin.css"> -->
    <link rel="icon" type="image/png" href="../assets/images/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <style>
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            width: 250px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 20px 0;
            transition: all 0.3s;
            z-index: 1000;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            overflow-y: auto;
        }
        
        .main-content {
            margin-left: 250px;
            transition: all 0.3s;
            min-height: 100vh;
            background: #f8f9fa;
        }
        
        .top-navbar {
            background: white;
            padding: 15px 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: relative;
        }
        
        .content-wrapper {
            padding: 30px;
        }
        
        /* Mobile Toggle Button */
        .sidebar-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 1.2rem;
            color: #333;
            padding: 5px 10px;
            border-radius: 5px;
            transition: all 0.3s;
        }

        .sidebar-toggle:hover {
            background: #f8f9fa;
            color: #667eea;
        }

        /* Sidebar Overlay for Mobile */
        .sidebar-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            background: rgba(0,0,0,0.5);
            z-index: 999;
            transition: all 0.3s;
        }
        
        .sidebar-header {
            padding: 0 20px 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            margin-bottom: 20px;
        }
        
        .sidebar-menu {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .sidebar-menu li {
            margin: 5px 0;
        }
        
        .sidebar-menu a {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: white;
            text-decoration: none;
            transition: all 0.3s;
            border-radius: 0 25px 25px 0;
            margin-right: 15px;
        }
        
        .sidebar-menu a:hover {
            background: rgba(255,255,255,0.1);
            transform: translateX(5px);
            color: white;
        }
        
        .sidebar-menu a.active {
            background: rgba(255,255,255,0.2);
            border-left: 4px solid #fff;
        }
        
        .sidebar-menu i {
            width: 20px;
            margin-right: 15px;
            text-align: center;
        }

        .has-submenu > a {
            position: relative;
        }

        .has-submenu > a::after {
            content: '\f078';
            font-family: 'Font Awesome 6 Free';
            font-weight: 900;
            position: absolute;
            right: 20px;
            transition: transform 0.3s;
        }

        .has-submenu.open > a::after {
            transform: rotate(180deg);
        }

        .submenu {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease;
            background: rgba(0,0,0,0.1);
            margin-right: 15px;
            border-radius: 0 15px 15px 0;
        }

        .has-submenu.open .submenu {
            max-height: 300px;
        }

        .submenu li {
            margin: 0;
        }

        .submenu a {
            padding: 10px 15px 10px 45px;
            font-size: 0.9rem;
            margin-right: 0;
            border-radius: 0;
        }

        .submenu a:hover {
            background: rgba(255,255,255,0.1);
            transform: translateX(0);
        }

        .submenu a.active {
            background: rgba(255,255,255,0.15);
            border-left: none;
        }

        .infra-card {
            transition: all 0.3s ease;
            border: none;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            margin-bottom: 15px;
        }

        .infra-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }

        .construction-badge {
            font-size: 0.75rem;
            padding: 0.25rem 0.5rem;
        }

        .condition-badge {
            font-size: 0.75rem;
            padding: 0.25rem 0.5rem;
        }

        /* Asset code styling */
        .asset-code {
            font-family: 'Courier New', monospace;
            font-weight: bold;
            background: #f8f9fa;
            padding: 2px 8px;
            border-radius: 4px;
            border: 1px solid #dee2e6;
            font-size: 0.8rem;
            display: inline-block;
        }

        /* Infrastructure info for mobile */
        .infra-info {
            display: flex;
            flex-direction: column;
        }

        .infra-main {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 5px;
        }

        .infra-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            align-items: center;
            font-size: 0.85rem;
        }

        .infra-actions {
            display: flex;
            gap: 5px;
            flex-wrap: wrap;
            justify-content: flex-start;
        }

        .infra-actions .btn {
            min-width: 35px;
            padding: 4px 8px;
        }

        /* Dimension display */
        .dimension-info {
            display: flex;
            flex-direction: column;
            font-size: 0.85rem;
        }

        .dimension-info small {
            display: flex;
            align-items: center;
            gap: 5px;
            margin-bottom: 2px;
        }

        /* Modal improvements */
        .modal-dialog {
            margin: 10px;
            max-width: calc(100% - 20px);
        }

        /* Mobile Responsive Styles */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                z-index: 1001;
            }
            
            .sidebar.show {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .sidebar-toggle {
                display: block;
            }
            
            .sidebar-overlay.show {
                display: block;
            }
            
            .top-navbar {
                padding: 10px 20px;
                flex-wrap: wrap;
            }
            
            .content-wrapper {
                padding: 20px 15px;
            }

            /* Header for mobile */
            .page-header {
                text-align: center;
                margin-bottom: 20px;
            }

            .page-header h2 {
                font-size: 1.5rem;
                margin-bottom: 5px;
            }

            .page-header p {
                font-size: 0.9rem;
            }

            /* Statistics cards mobile layout */
            .infra-card .card-body {
                padding: 1rem;
                text-align: center;
            }

            .infra-card h3 {
                font-size: 1.5rem;
                margin-bottom: 5px;
            }

            .infra-card p {
                font-size: 0.85rem;
                margin-bottom: 0;
            }

            .infra-card i {
                font-size: 1.5rem !important;
            }

            /* Table improvements for mobile */
            .table-responsive {
                border: none;
                font-size: 0.8rem;
            }

            .table td, .table th {
                padding: 8px 4px;
                white-space: nowrap;
            }

            /* Asset code mobile */
            .asset-code {
                font-size: 0.7rem;
                padding: 1px 4px;
            }

            /* Badge sizing for mobile */
            .badge {
                font-size: 0.7rem;
                padding: 4px 6px;
            }

            .construction-badge, .condition-badge {
                font-size: 0.65rem;
                padding: 3px 5px;
            }

            /* Infrastructure info mobile layout */
            .infra-info {
                font-size: 0.8rem;
            }

            .infra-main strong {
                font-size: 0.85rem;
            }

            .infra-meta {
                font-size: 0.75rem;
                gap: 5px;
            }

            .infra-actions {
                justify-content: center;
                gap: 3px;
                margin-top: 5px;
            }

            .infra-actions .btn {
                padding: 3px 6px;
                font-size: 0.75rem;
                min-width: 28px;
            }

            .dimension-info {
                font-size: 0.75rem;
            }

            .dimension-info small {
                font-size: 0.7rem;
            }

            /* DataTable mobile controls */
            .dataTables_length,
            .dataTables_filter {
                margin-bottom: 10px;
            }

            .dataTables_length label,
            .dataTables_filter label {
                font-size: 0.85rem;
            }

            .dataTables_length select,
            .dataTables_filter input {
                font-size: 0.85rem;
                padding: 4px 8px;
            }

            .dataTables_info,
            .dataTables_paginate {
                font-size: 0.8rem;
            }

            /* Modal adjustments */
            .modal-header {
                padding: 15px;
            }

            .modal-body {
                padding: 15px;
            }

            .modal-footer {
                padding: 10px 15px;
                flex-wrap: wrap;
                gap: 10px;
            }

            .modal-footer .btn {
                flex: 1;
                min-width: 120px;
            }

            /* Form inputs in modal */
            .form-label {
                font-size: 0.9rem;
                font-weight: 600;
            }

            .form-control,
            .form-select {
                font-size: 0.9rem;
                padding: 8px 12px;
            }
        }

        @media (max-width: 576px) {
            .top-navbar {
                padding: 8px 15px;
            }
            
            .content-wrapper {
                padding: 15px 10px;
            }

            /* Very small screens adjustments */
            .d-flex.justify-content-between {
                flex-direction: column;
                gap: 15px;
            }

            .page-header {
                text-align: center;
            }

            .page-header .btn {
                width: 100%;
                margin-top: 10px;
            }

            /* Table even more compact */
            .table {
                font-size: 0.75rem;
            }

            .table td, .table th {
                padding: 6px 2px;
            }

            /* Hide some columns on very small screens */
            .table .d-none-xs {
                display: none !important;
            }

            /* Modal full width on very small screens */
            .modal-dialog {
                margin: 5px;
                max-width: calc(100% - 10px);
            }

            /* Form rows stack on very small screens */
            .modal .row > [class*="col-"] {
                margin-bottom: 10px;
            }

            /* Infrastructure actions stack vertically on very small screens */
            .infra-actions {
                flex-direction: column;
                align-items: center;
            }

            .infra-actions .btn {
                width: 100%;
                max-width: 120px;
            }
        }

        /* Landscape phone adjustments */
        @media (max-width: 896px) and (orientation: landscape) {
            .content-wrapper {
                padding: 15px;
            }
            
            .infra-card {
                margin-bottom: 10px;
            }
        }

        /* Print styles */
        @media print {
            .sidebar,
            .top-navbar,
            .infra-actions,
            .btn {
                display: none !important;
            }

            .main-content {
                margin-left: 0 !important;
            }

            .content-wrapper {
                padding: 0 !important;
            }

            .table {
                font-size: 10px !important;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar Overlay for Mobile -->
    <div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>
    
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <div class="brand-text">
                <h5 class="text-white mb-0">
                    <i class="fas fa-building"></i>
                    <span class="d-none d-sm-inline">Dishub Admin</span>
                    <span class="d-sm-none">Admin</span>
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
            <li class="has-submenu open">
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
                    <span>Riwayat</span>
                </a>
            </li>
            <li>
                <a href="pemeliharaan_kendaraan.php">
                    <i class="fas fa-tools"></i>
                    <span>Pemeliharaan</span>
                </a>
            </li>
            <li>
                <a href="peminjaman_realtime.php">
                    <i class="fas fa-clipboard-list"></i>
                    <span class="d-none d-xl-inline">Peminjaman</span>
                    <span class="d-xl-none">Pinjam</span>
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
        <!-- Top Navbar -->
        <div class="top-navbar">
            <div class="d-flex align-items-center">
                <!-- Mobile Toggle Button -->
                <button class="sidebar-toggle me-3" id="sidebarToggle" onclick="toggleSidebar()">
                    <i class="fas fa-bars"></i>
                </button>
                <div>
                    <span class="h5 mb-0 d-none d-sm-inline">KIB D - Dermaga</span>
                    <span class="h6 mb-0 d-sm-none">Dermaga</span>
                    <small class="text-muted d-block d-none d-sm-block">Kelola data aset dermaga Dinas Perhubungan</small>
                </div>
            </div>
            <div class="user-info">
                <div class="dropdown">
                    <button class="btn btn-link dropdown-toggle text-decoration-none p-0" type="button" data-bs-toggle="dropdown">
                        <i class="fas fa-user-circle me-2"></i>
                        <span class="d-none d-md-inline"><?= $_SESSION['nama'] ?></span>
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
            </div>
        </div>

        <!-- Content -->
        <div class="content-wrapper">
            <!-- Statistics Cards -->
            <div class="row mb-4">
                <div class="col-6 col-md-3">
                    <div class="card infra-card bg-primary text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h3 class="mb-1"><?= count($kib_d) ?></h3>
                                    <p class="mb-0">
                                        <span class="d-none d-sm-inline">Total Dermaga</span>
                                        <span class="d-sm-none">Total</span>
                                    </p>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-ship fa-2x opacity-75"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card infra-card bg-success text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h3 class="mb-1"><?= count(array_filter($kib_d, function($item) { return $item['kondisi'] == 'baik'; })) ?></h3>
                                    <p class="mb-0">
                                        <span class="d-none d-sm-inline">Kondisi Baik</span>
                                        <span class="d-sm-none">Baik</span>
                                    </p>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-check-circle fa-2x opacity-75"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card infra-card bg-warning text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h3 class="mb-1"><?= count(array_filter($kib_d, function($item) { return in_array($item['kondisi'], ['rusak ringan', 'rusak berat']); })) ?></h3>
                                    <p class="mb-0">
                                        <span class="d-none d-sm-inline">Perlu Perbaikan</span>
                                        <span class="d-sm-none">Rusak</span>
                                    </p>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-exclamation-triangle fa-2x opacity-75"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card infra-card bg-info text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <?php 
                                    $total_nilai = array_sum(array_column($kib_d, 'total_harga'));
                                    ?>
                                    <h3 class="mb-1">
                                        <span class="d-none d-sm-inline">Rp <?= number_format($total_nilai, 0, ',', '.') ?></span>
                                        <span class="d-sm-none">Rp <?= number_format($total_nilai / 1000000, 1, ',', '.') ?>M</span>
                                    </h3>
                                    <p class="mb-0">
                                        <span class="d-none d-sm-inline">Total Nilai</span>
                                        <span class="d-sm-none">Nilai</span>
                                    </p>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-money-bill-wave fa-2x opacity-75"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Page Header -->
            <div class="d-flex justify-content-between align-items-center mb-4 page-header">
                <div>
                    <h2 class="mb-1">
                        <span class="d-none d-sm-inline">
                            <div class="btn-group">
                                <button type="button" class="btn btn-outline-primary" onclick="window.location.href='aset_kib_d.php'">
                                    <i class="fas fa-road me-2"></i>Jalan & Infrastruktur
                                </button>
                                <button type="button" class="btn btn-outline-primary active">
                                    <i class="fas fa-ship me-2"></i>Dermaga
                                </button>
                            </div>
                            <small class="d-block mt-2 text-muted">KIB D - Kartu Inventaris Barang</small>
                        </span>
                        <span class="d-sm-none">
                            <select class="form-select form-select-sm" onchange="if(this.value) window.location.href=this.value">
                                <option value="aset_kib_d.php">Jalan & Infrastruktur</option>
                                <option value="" selected>Dermaga</option>
                            </select>
                        </span>
                    </h2>
                    <p class="text-muted mb-0">
                        <span class="d-none d-sm-inline">Kelola data aset dermaga milik Dinas Perhubungan</span>
                        <span class="d-sm-none">Kelola dermaga Dishub</span>
                    </p>
                </div>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#kibdModal">
                    <i class="fas fa-plus me-2"></i>
                    <span class="d-none d-sm-inline">Tambah Aset Dermaga</span>
                    <span class="d-sm-none">Tambah</span>
                </button>
            </div>

            <!-- Data Table -->
            <div class="card shadow-sm">
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="kibdTable" class="table table-striped">
                            <thead>
                                <tr>
                                    <th class="d-none d-md-table-cell">No</th>
                                    <th>Kode</th>
                                    <th>Informasi Infrastruktur</th>
                                    <th class="d-none d-lg-table-cell">Konstruksi</th>
                                    <th class="d-none d-xl-table-cell">Dimensi</th>
                                    <th class="d-none d-lg-table-cell">Kondisi</th>
                                    <th class="d-none d-xl-table-cell">Nilai</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $no = 1; foreach ($kib_d as $row): ?>
                                <tr>
                                    <td class="d-none d-md-table-cell"><?= $no++ ?></td>
                                    <td>
                                        <span class="asset-code"><?= htmlspecialchars($row['kode_barang'] ?? 'N/A') ?></span>
                                    </td>
                                    <td>
                                        <div class="infra-info">
                                            <div class="infra-main">
                                                <i class="fas fa-ship me-2 text-info"></i>
                                                <strong><?= htmlspecialchars($row['nama_barang'] ?? '') ?></strong>
                                            </div>
                                            <div class="infra-meta">
                                                <span class="text-muted">
                                                    <i class="fas fa-map-marker-alt"></i> 
                                                    <?= htmlspecialchars($row['lokasi'] ?? '') ?>
                                                </span>
                                                <span class="d-lg-none badge construction-badge bg-<?= 
                                                    strpos($row['jenis_konstruksi'] ?? '', 'Aspal') !== false ? 'dark' : 
                                                    (strpos($row['jenis_konstruksi'] ?? '', 'Beton') !== false ? 'info' : 'secondary') 
                                                ?>">
                                                    <?= htmlspecialchars($row['jenis_konstruksi'] ?? 'N/A') ?>
                                                </span>
                                                <?php if ($row['panjang'] && $row['lebar']): ?>
                                                    <span class="d-xl-none text-info">
                                                        <i class="fas fa-ruler-combined"></i> 
                                                        <?= number_format($row['panjang'], 1) ?>m × <?= number_format($row['lebar'], 1) ?>m
                                                    </span>
                                                <?php endif; ?>
                                                <span class="d-lg-none badge condition-badge bg-<?= 
                                                    ($row['kondisi'] ?? '') == 'baik' ? 'success' : 
                                                    (($row['kondisi'] ?? '') == 'rusak ringan' ? 'warning' : 'danger') 
                                                ?>">
                                                    <?= ucfirst($row['kondisi'] ?? 'N/A') ?>
                                                </span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="d-none d-lg-table-cell">
                                        <span class="badge construction-badge bg-<?= 
                                            strpos($row['jenis_konstruksi'] ?? '', 'Aspal') !== false ? 'dark' : 
                                            (strpos($row['jenis_konstruksi'] ?? '', 'Beton') !== false ? 'info' : 'secondary') 
                                        ?>">
                                            <?= htmlspecialchars($row['jenis_konstruksi'] ?? 'Tidak diketahui') ?>
                                        </span>
                                    </td>
                                    <td class="d-none d-xl-table-cell">
                                        <?php if ($row['panjang'] && $row['lebar']): ?>
                                            <div class="dimension-info">
                                                <small>
                                                    <i class="fas fa-arrows-alt-h text-primary"></i> 
                                                    <?= number_format($row['panjang'], 2) ?>m
                                                </small>
                                                <small>
                                                    <i class="fas fa-arrows-alt-v text-success"></i> 
                                                    <?= number_format($row['lebar'], 2) ?>m
                                                </small>
                                            </div>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="d-none d-lg-table-cell">
                                        <span class="badge condition-badge bg-<?= 
                                            ($row['kondisi'] ?? '') == 'baik' ? 'success' : 
                                            (($row['kondisi'] ?? '') == 'rusak ringan' ? 'warning' : 'danger') 
                                        ?>">
                                            <?= ucfirst($row['kondisi'] ?? 'Tidak diketahui') ?>
                                        </span>
                                    </td>
                                    <td class="d-none d-xl-table-cell">
                                        <span class="d-none d-xl-inline">Rp </span><?= number_format($row['total_harga'] ?? 0, 0, ',', '.') ?>
                                    </td>
                                    <td>
                                        <div class="infra-actions">
                                            <button class="btn btn-sm btn-info" 
                                                    onclick="viewDetail(<?= htmlspecialchars(json_encode($row)) ?>)"
                                                    title="Lihat Detail">
                                                <i class="fas fa-eye"></i>
                                                <span class="d-none d-lg-inline ms-1">Detail</span>
                                            </button>
                                            <button class="btn btn-sm btn-warning" 
                                                    onclick="editKibD(<?= htmlspecialchars(json_encode($row)) ?>)"
                                                    title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <div class="d-none d-md-inline-block">
                                                <a href="?delete=<?= $row['id'] ?>" 
                                                   class="btn btn-sm btn-danger"
                                                   onclick="return confirm('Yakin ingin menghapus aset infrastruktur ini?')"
                                                   title="Hapus">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal -->
    <div class="modal fade" id="kibdModal" tabindex="-1">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle">
                        <span class="d-none d-sm-inline">Tambah Aset Dermaga</span>
                        <span class="d-sm-none">Tambah</span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" id="kibdId" name="id">
                        
                        <!-- Informasi Organisasi -->
                        <div class="card mb-3">
                            <div class="card-header bg-primary text-white">
                                <h6 class="mb-0"><i class="fas fa-building me-2"></i>Informasi Organisasi</h6>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="provinsi" class="form-label">Provinsi</label>
                                            <input type="text" class="form-control" id="provinsi" name="provinsi" 
                                                   value="PROVINSI KALIMANTAN TENGAH">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="kabupaten_kota" class="form-label">Kabupaten/Kota</label>
                                            <input type="text" class="form-control" id="kabupaten_kota" name="kabupaten_kota" 
                                                   value="PEMERINTAH PROVINSI KALIMANTAN TENGAH">
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label for="bidang" class="form-label">Bidang</label>
                                            <input type="text" class="form-control" id="bidang" name="bidang" 
                                                   value="Bidang Perhubungan">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label for="unit_organisasi" class="form-label">Unit Organisasi</label>
                                            <input type="text" class="form-control" id="unit_organisasi" name="unit_organisasi" 
                                                   value="Dinas Perhubungan">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label for="sub_unit_organisasi" class="form-label">Sub Unit Organisasi</label>
                                            <input type="text" class="form-control" id="sub_unit_organisasi" name="sub_unit_organisasi" 
                                                   value="Dinas Perhubungan">
                                        </div>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label for="no_kode_lokasi" class="form-label">No. Kode Lokasi</label>
                                    <input type="text" class="form-control" id="no_kode_lokasi" name="no_kode_lokasi" 
                                           placeholder="Contoh: 12.05.01">
                                </div>
                            </div>
                        </div>

                        <!-- Informasi Dasar -->
                        <div class="card mb-3">
                            <div class="card-header bg-info text-white">
                                <h6 class="mb-0"><i class="fas fa-info-circle me-2"></i>Informasi Dasar</h6>
                            </div>
                            <div class="card-body">
                                <!-- Hidden field untuk is_dermaga -->
                                <input type="hidden" name="is_dermaga" value="Ya">
                                
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label for="kode_barang" class="form-label">Kode Barang *</label>
                                            <input type="text" class="form-control" id="kode_barang" name="kode_barang" 
                                                   placeholder="Contoh: 3.01.01.05" required>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label for="register" class="form-label">Register *</label>
                                            <input type="number" class="form-control" id="register" name="register" 
                                                   placeholder="Nomor urut pendaftaran" required>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label for="nama_barang" class="form-label">Nama Barang *</label>
                                            <input type="text" class="form-control" id="nama_barang" name="nama_barang" 
                                                   placeholder="Contoh: Jalan Akses Terminal" required>
                                        </div>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label for="lokasi" class="form-label">Lokasi *</label>
                                    <input type="text" class="form-control" id="lokasi" name="lokasi" 
                                           placeholder="Lokasi infrastruktur" required>
                                </div>
                            </div>
                        </div>

                        <!-- Spesifikasi Teknis -->
                        <div class="card mb-3">
                            <div class="card-header bg-success text-white">
                                <h6 class="mb-0"><i class="fas fa-ruler-combined me-2"></i>Spesifikasi Teknis</h6>
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <label for="jenis_konstruksi" class="form-label">Jenis Konstruksi *</label>
                                    <select class="form-control" id="jenis_konstruksi" name="jenis_konstruksi" required>
                                        <option value="">Pilih Jenis Konstruksi</option>
                                        <option value="Jalan Aspal">Jalan Aspal</option>
                                        <option value="Jalan Beton">Jalan Beton</option>
                                        <option value="Jalan Paving">Jalan Paving</option>
                                        <option value="Jalan Tanah">Jalan Tanah</option>
                                        <option value="Drainase Beton">Drainase Beton</option>
                                        <option value="Drainase Tanah">Drainase Tanah</option>
                                        <option value="Jembatan Beton">Jembatan Beton</option>
                                        <option value="Jembatan Baja">Jembatan Baja</option>
                                        <option value="Rambu Lalu Lintas">Rambu Lalu Lintas</option>
                                        <option value="Marka Jalan">Marka Jalan</option>
                                        <option value="Lampu Jalan">Lampu Jalan</option>
                                        <option value="Lainnya">Lainnya</option>
                                    </select>
                                </div>
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label for="panjang" class="form-label">Panjang (meter)</label>
                                            <input type="number" step="0.01" class="form-control" id="panjang" name="panjang" 
                                                   placeholder="0.00">
                                            <small class="text-muted">Opsional</small>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label for="lebar" class="form-label">Lebar (meter)</label>
                                            <input type="number" step="0.01" class="form-control" id="lebar" name="lebar" 
                                                   placeholder="0.00">
                                            <small class="text-muted">Opsional</small>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label for="luas" class="form-label">Luas (m²) *</label>
                                            <input type="number" step="0.01" class="form-control" id="luas" name="luas" 
                                                   placeholder="0.00" required>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Dokumen & Tanah -->
                        <div class="card mb-3">
                            <div class="card-header bg-warning text-dark">
                                <h6 class="mb-0"><i class="fas fa-file-alt me-2"></i>Dokumen & Status Tanah</h6>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="tgl_dokumen" class="form-label">Tanggal Dokumen</label>
                                            <input type="date" class="form-control" id="tgl_dokumen" name="tgl_dokumen">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="no_dokumen" class="form-label">No. Dokumen *</label>
                                            <input type="text" class="form-control" id="no_dokumen" name="no_dokumen" 
                                                   placeholder="Nomor surat/dokumen kepemilikan" required>
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="status_tanah" class="form-label">Status Tanah *</label>
                                            <select class="form-control" id="status_tanah" name="status_tanah" required>
                                                <option value="">Pilih Status Tanah</option>
                                                <option value="Hak Milik">Hak Milik</option>
                                                <option value="Hak Guna Bangunan">Hak Guna Bangunan</option>
                                                <option value="Hak Pakai">Hak Pakai</option>
                                                <option value="Hak Pengelolaan">Hak Pengelolaan</option>
                                                <option value="Tanah Negara">Tanah Negara</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="no_kode_tanah" class="form-label">No. Kode Tanah *</label>
                                            <input type="text" class="form-control" id="no_kode_tanah" name="no_kode_tanah" 
                                                   placeholder="Kode identifikasi tanah" maxlength="20" required>
                                        </div>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label for="asal_usul" class="form-label">Asal Usul *</label>
                                    <textarea class="form-control" id="asal_usul" name="asal_usul" rows="2" 
                                              placeholder="Contoh: Pembelian, Hibah, Pembangunan Sendiri, dll" required></textarea>
                                </div>
                            </div>
                        </div>

                        <!-- Harga & Kondisi -->
                        <div class="card mb-3">
                            <div class="card-header bg-danger text-white">
                                <h6 class="mb-0"><i class="fas fa-money-bill-wave me-2"></i>Harga & Kondisi</h6>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="harga" class="form-label">Harga (Rp) *</label>
                                            <input type="number" step="0.01" class="form-control" id="harga" name="harga" 
                                                   placeholder="0" required>
                                            <small class="text-muted">Harga satuan atau per meter</small>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="total_harga" class="form-label">Total Harga (Rp) *</label>
                                            <input type="number" step="0.01" class="form-control" id="total_harga" name="total_harga" 
                                                   placeholder="0" required>
                                            <small class="text-muted">Total nilai aset</small>
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="kondisi" class="form-label">Kondisi *</label>
                                            <select class="form-control" id="kondisi" name="kondisi" required>
                                                <option value="">Pilih Kondisi</option>
                                                <option value="baik">Baik</option>
                                                <option value="kurang baik">Kurang Baik</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="keterangan" class="form-label">Keterangan</label>
                                            <textarea class="form-control" id="keterangan" name="keterangan" rows="3"
                                                      placeholder="Keterangan tambahan (opsional)"></textarea>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Detail Modal -->
    <div class="modal fade" id="detailModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Detail Aset Dermaga</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="detailContent">
                    <!-- Detail content will be loaded here -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
    
    <script>
        $(document).ready(function() {
            $('#kibdTable').DataTable({
                language: {
                    url: "//cdn.datatables.net/plug-ins/1.11.5/i18n/id.json"
                },
                order: [[1, 'asc']], // Sort by kode aset
                responsive: true,
                pageLength: window.innerWidth <= 768 ? 10 : 25, // Fewer items on mobile
                columnDefs: [
                    {
                        targets: [0], // No column
                        visible: window.innerWidth > 768
                    },
                    {
                        targets: [3, 5], // Konstruksi & Kondisi columns
                        visible: window.innerWidth > 992
                    },
                    {
                        targets: [4, 6], // Dimensi & Nilai columns
                        visible: window.innerWidth > 1200
                    },
                    {
                        targets: [7], // Action column
                        orderable: false
                    }
                ]
            });
        });

        // Mobile sidebar toggle function
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarOverlay');
            
            sidebar.classList.toggle('show');
            overlay.classList.toggle('show');
        }

        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(e) {
            const sidebar = document.getElementById('sidebar');
            const toggle = document.getElementById('sidebarToggle');
            
            if (window.innerWidth <= 768) {
                if (!sidebar.contains(e.target) && !toggle.contains(e.target) && sidebar.classList.contains('show')) {
                    toggleSidebar();
                }
            }
        });

        // Handle window resize
        window.addEventListener('resize', function() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarOverlay');
            
            if (window.innerWidth > 768) {
                sidebar.classList.remove('show');
                overlay.classList.remove('show');
            }
        });

        function toggleSubmenu(element) {
            const parentLi = element.parentElement;
            parentLi.classList.toggle('open');
        }
        
        function editKibD(data) {
            document.getElementById('modalTitle').innerHTML = window.innerWidth <= 576 ? 'Edit' : 'Edit Aset Dermaga';
            document.getElementById('kibdId').value = data.id;
            
            // Informasi Organisasi
            document.getElementById('provinsi').value = data.provinsi || 'PROVINSI KALIMANTAN TENGAH';
            document.getElementById('kabupaten_kota').value = data.kabupaten_kota || 'PEMERINTAH PROVINSI KALIMANTAN TENGAH';
            document.getElementById('bidang').value = data.bidang || 'Bidang Perhubungan';
            document.getElementById('unit_organisasi').value = data.unit_organisasi || 'Dinas Perhubungan';
            document.getElementById('sub_unit_organisasi').value = data.sub_unit_organisasi || 'Dinas Perhubungan';
            document.getElementById('no_kode_lokasi').value = data.no_kode_lokasi || '';
            
            // Informasi Dasar
            document.getElementById('kode_barang').value = data.kode_barang || '';
            document.getElementById('register').value = data.register || '';
            document.getElementById('nama_barang').value = data.nama_barang || '';
            document.getElementById('lokasi').value = data.lokasi || '';
            
            // Spesifikasi Teknis
            document.getElementById('jenis_konstruksi').value = data.jenis_konstruksi || '';
            document.getElementById('panjang').value = data.panjang || '';
            document.getElementById('lebar').value = data.lebar || '';
            document.getElementById('luas').value = data.luas || '';
            
            // Dokumen & Tanah
            document.getElementById('tgl_dokumen').value = data.tgl_dokumen || '';
            document.getElementById('no_dokumen').value = data.no_dokumen || '';
            document.getElementById('status_tanah').value = data.status_tanah || '';
            document.getElementById('no_kode_tanah').value = data.no_kode_tanah || '';
            document.getElementById('asal_usul').value = data.asal_usul || '';
            
            // Harga & Kondisi
            document.getElementById('harga').value = data.harga || '';
            document.getElementById('total_harga').value = data.total_harga || '';
            document.getElementById('kondisi').value = data.kondisi || '';
            document.getElementById('keterangan').value = data.keterangan || '';
            
            var modal = new bootstrap.Modal(document.getElementById('kibdModal'));
            modal.show();
        }

        function viewDetail(data) {
            const detailContent = `
                <div class="container-fluid">
                    <div class="row g-3">
                        <!-- Informasi Organisasi -->
                        <div class="col-12">
                            <div class="card shadow-sm mb-3">
                                <div class="card-header bg-primary text-white py-2">
                                    <span class="badge bg-light text-primary me-2">
                                        <i class="fas fa-building"></i>
                                    </span>
                                    <strong>Informasi Organisasi</strong>
                                </div>
                                <div class="card-body p-0">
                                    <table class="table table-sm table-borderless mb-0">
                                        <tr>
                                            <td width="40%" class="ps-3">Provinsi:</td>
                                            <td>${data.provinsi || 'PROVINSI KALIMANTAN TENGAH'}</td>
                                        </tr>
                                        <tr>
                                            <td width="40%" class="ps-3">Kabupaten/Kota:</td>
                                            <td>${data.kabupaten_kota || 'PEMERINTAH PROVINSI KALIMANTAN TENGAH'}</td>
                                        </tr>
                                        <tr>
                                            <td width="40%" class="ps-3">Bidang:</td>
                                            <td>${data.bidang || 'Bidang Perhubungan'}</td>
                                        </tr>
                                        <tr>
                                            <td width="40%" class="ps-3">Unit Organisasi:</td>
                                            <td>${data.unit_organisasi || 'Dinas Perhubungan'}</td>
                                        </tr>
                                        <tr>
                                            <td width="40%" class="ps-3">Sub Unit Organisasi:</td>
                                            <td>${data.sub_unit_organisasi || 'Dinas Perhubungan'}</td>
                                        </tr>
                                        <tr>
                                            <td width="40%" class="ps-3">No. Kode Lokasi:</td>
                                            <td><span class="badge bg-dark">${data.no_kode_lokasi || '-'}</span></td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Informasi Dasar -->
                        <div class="col-12">
                            <div class="card shadow-sm mb-3">
                                <div class="card-header bg-info text-white py-2">
                                    <span class="badge bg-light text-info me-2">
                                        <i class="fas fa-info-circle"></i>
                                    </span>
                                    <strong>Informasi Dasar</strong>
                                </div>
                                <div class="card-body p-0">
                                    <table class="table table-sm table-borderless mb-0">
                                        <tr>
                                            <td width="40%" class="ps-3">Kode Barang:</td>
                                            <td><span class="badge bg-dark">${data.kode_barang || 'N/A'}</span></td>
                                        </tr>
                                        <tr>
                                            <td width="40%" class="ps-3">Register:</td>
                                            <td>${data.register || '-'}</td>
                                        </tr>
                                        <tr>
                                            <td width="40%" class="ps-3">Nama Dermaga:</td>
                                            <td><strong>${data.nama_barang || ''}</strong></td>
                                        </tr>
                                        <tr>
                                            <td width="40%" class="ps-3">Lokasi:</td>
                                            <td>${data.lokasi || ''}</td>
                                        </tr>
                                        <tr>
                                            <td width="40%" class="ps-3">Luas Lantai:</td>
                                            <td><span class="badge bg-info">${data.luas ? new Intl.NumberFormat('id-ID').format(data.luas) + ' m²' : '-'}</span></td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Spesifikasi Teknis -->
                        <div class="col-12">
                            <div class="card shadow-sm mb-3">
                                <div class="card-header bg-success text-white py-2">
                                    <span class="badge bg-light text-success me-2">
                                        <i class="fas fa-ship"></i>
                                    </span>
                                    <strong>Spesifikasi Dermaga</strong>
                                </div>
                                <div class="card-body p-0">
                                    <table class="table table-sm table-borderless mb-0">
                                        <tr>
                                            <td width="40%" class="ps-3">Jenis Konstruksi:</td>
                                            <td><span class="badge bg-secondary">${data.jenis_konstruksi || 'Tidak diketahui'}</span></td>
                                        </tr>
                                        <tr>
                                            <td width="40%" class="ps-3">Jumlah Tingkat:</td>
                                            <td><span class="badge bg-info text-white">${data.panjang ? data.panjang + ' Tingkat' : '-'}</span></td>
                                        </tr>
                                        <tr>
                                            <td width="40%" class="ps-3">Tahun Dibangun:</td>
                                            <td><strong>${data.lebar || '-'}</strong></td>
                                        </tr>
                                        <tr>
                                            <td width="40%" class="ps-3">Kondisi:</td>
                                            <td><span class="badge bg-${data.kondisi === 'baik' ? 'success' : data.kondisi === 'rusak ringan' ? 'warning' : 'danger'}">${(data.kondisi || 'Tidak diketahui').toUpperCase()}</span></td>
                                        </tr>
                                        <tr>
                                            <td width="40%" class="ps-3">Asal Usul:</td>
                                            <td>${data.asal_usul || '-'}</td>
                                        </tr>
                                        <tr>
                                            <td width="40%" class="ps-3">Harga Perolehan:</td>
                                            <td><strong class="text-success">Rp ${new Intl.NumberFormat('id-ID').format(data.total_harga || 0)}</strong></td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Informasi Tanah & Dokumen -->
                        <div class="col-12">
                            <div class="card shadow-sm mb-3">
                                <div class="card-header bg-secondary text-white py-2">
                                    <span class="badge bg-light text-secondary me-2">
                                        <i class="fas fa-file-alt"></i>
                                    </span>
                                    <strong>Informasi Tanah & Dokumen</strong>
                                </div>
                                <div class="card-body p-0">
                                    <table class="table table-sm table-borderless mb-0">
                                        <tr>
                                            <td width="40%" class="ps-3">Status Tanah:</td>
                                            <td>${data.status_tanah || '-'}</td>
                                        </tr>
                                        <tr>
                                            <td width="40%" class="ps-3">No. Kode Tanah:</td>
                                            <td><span class="badge bg-secondary">${data.no_kode_tanah || '-'}</span></td>
                                        </tr>
                                        <tr>
                                            <td width="40%" class="ps-3">No. Dokumen Gedung:</td>
                                            <td>${data.no_dokumen || '-'}</td>
                                        </tr>
                                        <tr>
                                            <td width="40%" class="ps-3">Tgl. Dokumen Gedung:</td>
                                            <td>${data.tgl_dokumen ? new Date(data.tgl_dokumen).toLocaleDateString('id-ID', {day: 'numeric', month: 'long', year: 'numeric'}) : '-'}</td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                        </div>
                        
                        ${data.keterangan ? `
                            <div class="col-12">
                                <div class="card shadow-sm mb-3">
                                    <div class="card-header bg-warning text-dark py-2">
                                        <span class="badge bg-light text-warning me-2">
                                            <i class="fas fa-sticky-note"></i>
                                        </span>
                                        <strong>Keterangan</strong>
                                    </div>
                                    <div class="card-body">
                                        <p class="mb-0">${data.keterangan}</p>
                                    </div>
                                </div>
                            </div>
                        ` : ''}
                    </div>
                </div>
            `;
            
            document.getElementById('detailContent').innerHTML = detailContent;
            var modal = new bootstrap.Modal(document.getElementById('detailModal'));
            modal.show();
        }
        
        // Reset form when modal is closed
        document.getElementById('kibdModal').addEventListener('hidden.bs.modal', function() {
            document.getElementById('modalTitle').innerHTML = window.innerWidth <= 576 ? 'Tambah' : 'Tambah Aset Dermaga';
            document.querySelector('form').reset();
        });

        // Format number input
        document.getElementById('nilai_perolehan').addEventListener('input', function() {
            this.value = this.value.replace(/\D/g, ''); // Only allow numbers
        });
    </script>
</body>
</html>