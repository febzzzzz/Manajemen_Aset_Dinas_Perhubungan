<?php
require_once '../config/auth.php';
require_once '../config/permissions.php';

// Allow admin dan sekretaris_dinas to access admin panel
if (!isset($_SESSION['user_id']) || 
    !in_array($_SESSION['role'], ['admin', 'sekretaris_dinas'])) {
    session_unset();
    session_destroy();
    header('Location: ../login.php?error=access_denied');
    exit();
}

// Get user permissions
$user_permissions = getUserPermissions($_SESSION['user_id']);
$user_role = $_SESSION['role'];

// Get role display name
$role_display = '';
switch ($user_role) {
    case 'kepala_dinas':
        $role_display = 'Kepala Dinas';
        break;
    case 'sekretaris_dinas':
        $role_display = 'Sekretaris Dinas';
        break;
    case 'staff_dinas':
        $role_display = 'Staff Dinas';
        break;
    case 'pengurus_barang':
        $role_display = 'Pengurus Barang';
        break;
    case 'admin':
        $role_display = 'Administrator';
        break;
    default:
        $role_display = 'Administrator';
}
?>

<!-- Top Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark bg-primary fixed-top glass">
    <div class="container-fluid">
        <button class="btn btn-outline-light me-3 d-lg-none" type="button" data-bs-toggle="collapse" data-bs-target="#adminSidebar" aria-controls="adminSidebar">
            <i class="fas fa-bars"></i>
        </button>
        
        <a class="navbar-brand" href="dashboard.php">
            <i class="fas fa-building me-2"></i> Manajemen Aset Dishub
        </a>
        
        <div class="navbar-nav ms-auto">
            <!-- Theme Toggle Button -->
            <button class="btn btn-outline-light me-3" onclick="toggleTheme()" title="Toggle Dark/Light Mode">
                <i class="fas fa-moon" id="theme-icon"></i>
            </button>
            <div class="nav-item dropdown">
                <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" id="adminDropdown" role="button" onclick="toggleAdminDropdown(event)" style="cursor: pointer;">
                    <i class="fas fa-user-shield fa-lg me-2"></i>
                    <span><?= $_SESSION['nama'] ?></span>
                </a>
                <ul class="dropdown-menu dropdown-menu-end" id="adminDropdownMenu" style="display: none;">
                    <li><h6 class="dropdown-header"><?= $role_display ?></h6></li>
                    <li><hr class="dropdown-divider"></li>
                    <?php if (hasUserPermission($_SESSION['user_id'], 'monitoring_sistem')): ?>
                    <li><a class="dropdown-item" href="pengaturan.php">
                        <i class="fas fa-cog me-2"></i> Pengaturan
                    </a></li>
                    <?php endif; ?>
                    <li><a class="dropdown-item logout-btn" href="../logout.php" onclick="return confirmLogout(event)" style="color: #dc3545; transition: all 0.3s ease;">
                        <i class="fas fa-sign-out-alt me-2"></i> Logout
                    </a></li>
                </ul>
            </div>
        </div>
    </div>
</nav>

<!-- Admin Sidebar - Fixed -->
<div class="sidebar-wrapper">
    <div id="adminSidebar" class="sidebar glass text-white collapse d-lg-block">
        <div class="sidebar-header border-bottom border-secondary p-3">
            <h5 class="sidebar-title mb-0">
                <i class="fas fa-user-shield me-2"></i> <?= $role_display ?>
            </h5>
        </div>
        
        <div class="sidebar-body p-0">
        <nav class="nav nav-pills flex-column">
            <!-- Dashboard -->
            <a class="nav-link text-white d-flex align-items-center py-3 px-4 border-bottom border-secondary" href="dashboard.php">
                <i class="fas fa-tachometer-alt me-3 text-primary"></i>
                <span>Dashboard</span>
            </a>
            
            <!-- Data Pegawai -->
            <?php if (hasUserPermission($_SESSION['user_id'], 'kelola_users')): ?>
            <a class="nav-link text-white d-flex align-items-center py-3 px-4 border-bottom border-secondary" href="data_pegawai.php">
                <i class="fas fa-users me-3 text-info"></i>
                <span>Data Pegawai</span>
            </a>
            <?php endif; ?>
            
            <!-- Data Aset Section -->
            <?php if (hasUserPermission($_SESSION['user_id'], 'lihat_aset')): ?>
            <div class="nav-item">
                <a class="nav-link text-white d-flex align-items-center py-3 px-4 border-bottom border-secondary" 
                   data-bs-toggle="collapse" href="#asetMenu" role="button" aria-expanded="false" aria-controls="asetMenu">
                    <i class="fas fa-archive me-3 text-warning"></i>
                    <span class="flex-grow-1">Data Aset</span>
                    <i class="fas fa-chevron-down"></i>
                </a>
                <div class="collapse" id="asetMenu">
                    <div class="ps-4">
                        <a class="nav-link text-white d-flex align-items-center py-2 px-4" href="aset_kendaraan.php">
                            <i class="fas fa-car me-3 text-success"></i>
                            <span>Kendaraan</span>
                        </a>
                        <a class="nav-link text-white d-flex align-items-center py-2 px-4" href="aset_kib_a.php">
                            <i class="fas fa-map me-3 text-success"></i>
                            <span>KIB A (Tanah)</span>
                        </a>
                        <a class="nav-link text-white d-flex align-items-center py-2 px-4" href="aset_kib_c.php">
                            <i class="fas fa-building me-3 text-success"></i>
                            <span>KIB C (Bangunan)</span>
                        </a>
                        <a class="nav-link text-white d-flex align-items-center py-2 px-4" href="aset_kib_d.php">
                            <i class="fas fa-road me-3 text-success"></i>
                            <span>KIB D (Jalan)</span>
                        </a>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Riwayat Peminjaman -->
            <a class="nav-link text-white d-flex align-items-center py-3 px-4 border-bottom border-secondary" href="riwayat_peminjaman.php">
                <i class="fas fa-history me-3 text-warning"></i>
                <span>Riwayat Peminjaman</span>
            </a>
            
            <!-- Peminjaman Real Time -->
            <?php if (hasUserPermission($_SESSION['user_id'], 'monitoring_aktivitas')): ?>
            <a class="nav-link text-white d-flex align-items-center py-3 px-4 border-bottom border-secondary" href="peminjaman_realtime.php">
                <i class="fas fa-clock me-3 text-danger"></i>
                <span>Peminjaman Real Time</span>
            </a>
            <?php endif; ?>
            
            <!-- Pemeliharaan Kendaraan -->
            <?php if (hasUserPermission($_SESSION['user_id'], 'kelola_pemeliharaan')): ?>
            <a class="nav-link text-white d-flex align-items-center py-3 px-4 border-bottom border-secondary" href="pemeliharaan_kendaraan.php">
                <i class="fas fa-tools me-3 text-info"></i>
                <span>Pemeliharaan Kendaraan</span>
            </a>
            <?php endif; ?>
            
            <!-- Pengaturan -->
            <?php if (hasUserPermission($_SESSION['user_id'], 'monitoring_sistem')): ?>
            <a class="nav-link text-white d-flex align-items-center py-3 px-4 border-bottom border-secondary" href="pengaturan.php">
                <i class="fas fa-cog me-3 text-secondary"></i>
                <span>Pengaturan</span>
            </a>
            <?php endif; ?>
        </nav>
        
        <!-- Footer di Sidebar -->
        <div class="mt-auto p-4 border-top border-secondary">
            <div class="text-center">
                <small class="text-muted">
                    <i class="fas fa-shield-alt me-1"></i>
                    <?= $role_display ?><br>
                    <span class="text-primary">Dinas Perhubungan</span>
                </small>
            </div>
        </div>
    </div>
</div>
</div>

<!-- Main Content Wrapper -->
<div class="main-content">
    <div class="content-wrapper">

<style>
/* Fixed Sidebar Styling */
.sidebar-wrapper {
    position: fixed;
    top: 76px;
    left: 0;
    width: 300px;
    height: calc(100vh - 76px);
    z-index: 1000;
}

.sidebar {
    width: 100%;
    height: 100%;
    overflow-y: auto;
    display: flex;
    flex-direction: column;
}

.sidebar-body {
    flex: 1;
    display: flex;
    flex-direction: column;
}

/* Main content area */
.main-content {
    margin-left: 300px;
    min-height: calc(100vh - 76px);
    padding-top: 0;
}

.content-wrapper {
    padding: 0;
}

/* Navigation styling */
.nav-link:hover {
    background-color: rgba(255, 255, 255, 0.1) !important;
    border-radius: 0;
}

.nav-link.active {
    background-color: #0d6efd !important;
    border-left: 4px solid #fff;
}

/* Navbar top spacing */
body {
    padding-top: 76px;
}

/* Submenu styling */
#asetMenu .nav-link {
    font-size: 0.9rem;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
}

#asetMenu .nav-link:hover {
    background-color: rgba(13, 110, 253, 0.2);
    padding-left: 1.5rem;
    transition: all 0.3s ease;
}

/* Collapse arrow animation */
.nav-link[data-bs-toggle="collapse"] .fa-chevron-down {
    transition: transform 0.3s ease;
}

.nav-link[data-bs-toggle="collapse"][aria-expanded="true"] .fa-chevron-down {
    transform: rotate(180deg);
}

/* Responsive Design */
@media (max-width: 992px) {
    .sidebar-wrapper {
        transform: translateX(-100%);
        transition: transform 0.3s ease;
    }
    
    .sidebar-wrapper.show {
        transform: translateX(0);
    }
    
    .main-content {
        margin-left: 0;
    }
    
    .sidebar {
        box-shadow: 2px 0 5px rgba(0,0,0,0.1);
    }
}

/* Scrollbar styling */
.sidebar::-webkit-scrollbar {
    width: 6px;
}

.sidebar::-webkit-scrollbar-track {
    background: #2d3748;
}

.sidebar::-webkit-scrollbar-thumb {
    background: #4a5568;
    border-radius: 3px;
}

.sidebar::-webkit-scrollbar-thumb:hover {
    background: #718096;
}

/* Approval badge styling */
.approval-badge {
    cursor: pointer;
    transition: all 0.3s ease;
    animation: pulse 2s infinite;
}

.approval-badge:hover {
    transform: scale(1.1);
    box-shadow: 0 0 10px rgba(220, 53, 69, 0.5);
}

@keyframes pulse {
    0% { transform: scale(1); }
    50% { transform: scale(1.05); }
    100% { transform: scale(1); }
}

/* Approval menu link */
.approval-menu-link {
    position: relative;
}

.approval-menu-link:hover .approval-badge {
    animation: none;
    transform: scale(1.15);
}
</style>

<script>
// Auto-highlight active menu berdasarkan URL
document.addEventListener('DOMContentLoaded', function() {
    const currentPath = window.location.pathname;
    const navLinks = document.querySelectorAll('#adminSidebar .nav-link');
    
    navLinks.forEach(link => {
        if (link.href) {
            const linkPath = new URL(link.href).pathname;
            if (currentPath.includes(linkPath.split('/').pop())) {
                link.classList.add('active');
                
                // Auto expand parent menu if submenu is active
                const parentCollapse = link.closest('.collapse');
                if (parentCollapse) {
                    parentCollapse.classList.add('show');
                    const trigger = document.querySelector(`[href="#${parentCollapse.id}"]`);
                    if (trigger) {
                        trigger.setAttribute('aria-expanded', 'true');
                    }
                }
            }
        }
    });
    
    // Mobile sidebar toggle
    const toggleBtn = document.querySelector('[data-bs-target="#adminSidebar"]');
    const sidebarWrapper = document.querySelector('.sidebar-wrapper');
    
    if (toggleBtn && sidebarWrapper) {
        toggleBtn.addEventListener('click', function() {
            sidebarWrapper.classList.toggle('show');
        });
        
        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(e) {
            if (window.innerWidth <= 992) {
                if (!sidebarWrapper.contains(e.target) && !toggleBtn.contains(e.target)) {
                    sidebarWrapper.classList.remove('show');
                }
            }
        });
    }
});
</script>

<!-- Theme Management Script -->
<script src="../assets/js/theme.js"></script>

<!-- Manual Dropdown Script -->
<script>
function toggleAdminDropdown(event) {
    event.preventDefault();
    event.stopPropagation();
    
    const menu = document.getElementById('adminDropdownMenu');
    const isVisible = menu.style.display === 'block';
    
    // Hide all other dropdowns first
    document.querySelectorAll('.dropdown-menu').forEach(function(dropdown) {
        if (dropdown.id !== 'adminDropdownMenu') {
            dropdown.style.display = 'none';
        }
    });
    
    // Toggle current dropdown
    if (isVisible) {
        menu.style.display = 'none';
    } else {
        menu.style.display = 'block';
        menu.classList.add('show');
    }
}

// Close dropdown when clicking outside
document.addEventListener('click', function(event) {
    const dropdown = document.getElementById('adminDropdown');
    const menu = document.getElementById('adminDropdownMenu');
    
    if (dropdown && menu && !dropdown.contains(event.target) && !menu.contains(event.target)) {
        menu.style.display = 'none';
        menu.classList.remove('show');
    }
});

// Close dropdown when pressing ESC
document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        const menu = document.getElementById('adminDropdownMenu');
        if (menu) {
            menu.style.display = 'none';
            menu.classList.remove('show');
        }
    }
});

// Enhanced logout confirmation function (same as user navbar)
function confirmLogout(event) {
    event.preventDefault();
    
    // Check if SweetAlert2 is available
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            title: '🚪 Konfirmasi Logout',
            html: `
                <div style="text-align: center; padding: 20px;">
                    <div style="font-size: 4rem; margin-bottom: 20px;">
                        👋
                    </div>
                    <h5 style="color: #2c3e50; margin-bottom: 15px;">
                        Apakah Anda yakin ingin keluar?
                    </h5>
                    <p style="color: #6c757d; margin-bottom: 20px;">
                        Anda akan diarahkan kembali ke halaman login
                    </p>
                    <div style="background: #f8f9fa; padding: 15px; border-radius: 10px;">
                        <small style="color: #495057;">
                            <i class="fas fa-info-circle me-1"></i>
                            Pastikan semua pekerjaan Anda sudah tersimpan
                        </small>
                    </div>
                </div>
            `,
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: '<i class="fas fa-sign-out-alt me-2"></i>Ya, Logout Sekarang',
            cancelButtonText: '<i class="fas fa-times me-2"></i>Batal',
            reverseButtons: true,
            backdrop: 'rgba(0,0,0,0.4)',
            allowOutsideClick: false,
            width: '450px'
        }).then((result) => {
            if (result.isConfirmed) {
                // Show loading
                Swal.fire({
                    title: 'Logging out...',
                    html: '<div class="d-flex justify-content-center"><div class="spinner-border text-danger" role="status"></div></div>',
                    allowOutsideClick: false,
                    showConfirmButton: false,
                    timer: 1500
                });
                
                // Redirect to logout after delay
                setTimeout(() => {
                    window.location.href = '../logout.php';
                }, 1500);
            }
        });
    } else {
        // Fallback to browser confirm dialog
        if (confirm('Apakah Anda yakin ingin logout?\n\nAnda akan diarahkan kembali ke halaman login.')) {
            window.location.href = '../logout.php';
        }
    }
    
    return false;
}
</script>
