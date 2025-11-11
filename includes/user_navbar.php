<?php
require_once '../config/auth.php';
require_once '../config/permissions.php';

// Ensure user is logged in and is actually a pegawai (not admin trying to access user area)
requireLogin();

// Get user permissions
$user_permissions = getUserPermissions($_SESSION['user_id']);
$user_role = $_SESSION['role'];

// Get role display name
$role_display = '';
switch ($user_role) {
    case 'pegawai':
        $role_display = 'Pegawai';
        break;
    case 'staff_dinas':
        $role_display = 'Staff Dinas';
        break;
    case 'kepala_dinas':
        $role_display = 'Kepala Dinas';
        break;
    case 'sekretaris_dinas':
        $role_display = 'Sekretaris Dinas';
        break;
    case 'pengurus_barang':
        $role_display = 'Pengurus Barang';
        break;
    case 'user':
        $role_display = 'Pegawai';
        break;
    default:
        $role_display = 'Pegawai';
}

// Hitung total kendaraan yang tersedia untuk notifikasi
$total_available = 0;
try {
    global $pdo;
    if (!isset($pdo)) {
        require_once '../config/database.php';
    }
    
    // Gunakan query yang sama dengan dashboard.php
    $available_stmt = $pdo->query("
        SELECT COUNT(*) as total 
        FROM aset_kendaraan 
        WHERE status = 'tersedia'
    ");
    $total_available = $available_stmt->fetch()['total'];
} catch (Exception $e) {
    // Ignore error, keep $total_available = 0
}
?>

<!-- Top Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark bg-success fixed-top glass">
    <div class="container-fluid">
        <button class="btn btn-outline-light me-3" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-controls="sidebar">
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
            <div class="nav-item dropdown d-flex align-items-center">
                <div class="user-avatar me-2">
                    <?= substr($_SESSION['nama'], 0, 1) ?>
                </div>
                <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" onclick="toggleUserDropdown(event)" style="cursor: pointer;">
                    <span><?= $_SESSION['nama'] ?></span>
                </a>
                <ul class="dropdown-menu dropdown-menu-end" id="userDropdownMenu" style="display: none;">
                    <li><h6 class="dropdown-header"><?= $role_display ?></h6></li>
                    <li><small class="text-muted px-3">Halo, <?= $_SESSION['nama'] ?></small></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="profil.php">
                        <i class="fas fa-user me-2"></i> Profil Saya
                    </a></li>
                    <li><a class="dropdown-item logout-btn" href="../logout.php" onclick="return confirmLogout(event)" style="color: #dc3545; transition: all 0.3s ease;">
                        <i class="fas fa-sign-out-alt me-2"></i> Logout
                    </a></li>
                </ul>
            </div>
        </div>
    </div>
</nav>

<!-- Sidebar -->
<div class="offcanvas offcanvas-start bg-dark text-white" tabindex="-1" id="sidebar" aria-labelledby="sidebarLabel">
    <div class="offcanvas-header border-bottom border-secondary">
        <h5 class="offcanvas-title" id="sidebarLabel">
            <i class="fas fa-user-circle me-2"></i> Menu <?= $role_display ?>
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    
    <div class="offcanvas-body p-0">
        <nav class="nav nav-pills flex-column">
            <!-- Dashboard -->
            <a class="nav-link text-white d-flex align-items-center py-3 px-4 border-bottom border-secondary" href="dashboard.php">
                <i class="fas fa-tachometer-alt me-3 text-success"></i>
                <span>Dashboard</span>
            </a>
            
            <!-- Status Peminjaman - Khusus untuk pegawai yang bisa melakukan peminjaman -->
            <?php if (hasUserPermission($_SESSION['user_id'], 'peminjaman_kendaraan')): ?>
            <a class="nav-link text-white d-flex align-items-center py-3 px-4 border-bottom border-secondary" href="status_peminjaman.php">
                <i class="fas fa-clock me-3 text-info"></i>
                <span>Status Peminjaman</span>
                <?php
                // Tampilkan badge jika ada peminjaman pending untuk user ini
                try {
                    global $pdo;
                    if (!isset($pdo)) {
                        require_once '../config/database.php';
                    }
                    $pending_stmt = $pdo->prepare("SELECT COUNT(*) as count FROM peminjaman WHERE pegawai_id = ? AND approval_status = 'pending'");
                    $pending_stmt->execute([$_SESSION['user_id']]);
                    $pending_count = $pending_stmt->fetch()['count'];
                    if ($pending_count > 0) {
                        echo '<span class="badge bg-warning ms-2">' . $pending_count . '</span>';
                    }
                } catch (Exception $e) {
                    // Ignore error
                }
                ?>
            </a>
            <?php endif; ?>
            
            <!-- Lihat Aset (hanya untuk pegawai yang memiliki permission) -->
            <?php if (hasUserPermission($_SESSION['user_id'], 'lihat_aset')): ?>
            <div class="nav-item">
                <a class="nav-link text-white d-flex align-items-center py-3 px-4 border-bottom border-secondary" 
                   data-bs-toggle="collapse" href="#asetMenuUser" role="button" aria-expanded="false" aria-controls="asetMenuUser">
                    <i class="fas fa-archive me-3 text-info"></i>
                    <span class="flex-grow-1">Lihat Aset</span>
                    <i class="fas fa-chevron-down"></i>
                </a>
                <div class="collapse" id="asetMenuUser">
                    <div class="ps-4">
                        <a class="nav-link text-white d-flex align-items-center py-2 px-4" href="lihat_aset_kendaraan.php">
                            <i class="fas fa-car me-3 text-success"></i>
                            <span>Kendaraan</span>
                        </a>
                        <a class="nav-link text-white d-flex align-items-center py-2 px-4" href="lihat_aset_kib.php">
                            <i class="fas fa-archive me-3 text-success"></i>
                            <span>Aset Lainnya</span>
                        </a>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Peminjaman Kendaraan -->
            <?php if (hasUserPermission($_SESSION['user_id'], 'peminjaman_kendaraan')): ?>
            <a class="nav-link text-white d-flex align-items-center py-3 px-4 border-bottom border-secondary" href="peminjaman_kendaraan.php">
                <i class="fas fa-car me-3 text-primary"></i>
                <span>Peminjaman Kendaraan</span>
                <?php if ($total_available > 0): ?>
                    <span class="notification-badge" data-count="<?= $total_available ?>"></span>
                <?php endif; ?>
            </a>
            
            <!-- Pengembalian Kendaraan -->
            <a class="nav-link text-white d-flex align-items-center py-3 px-4 border-bottom border-secondary" href="pengembalian_kendaraan.php">
                <i class="fas fa-undo me-3 text-success"></i>
                <span>Pengembalian Kendaraan</span>
            </a>
            <?php endif; ?>
            
            <!-- APPROVAL PEMINJAMAN - Hanya untuk Kepala Dinas, Staff Dinas, dan Pengurus Barang -->
            <?php if (hasUserPermission($_SESSION['user_id'], 'approve_peminjaman')): ?>
            <a class="nav-link text-white d-flex align-items-center py-3 px-4 border-bottom border-secondary approval-menu-link" href="approval_peminjaman.php">
                <i class="fas fa-check-circle me-3 text-warning"></i>
                <span>Approval Peminjaman</span>
                <?php
                // Tampilkan badge jika ada peminjaman pending
                try {
                    global $pdo;
                    if (!isset($pdo)) {
                        require_once '../config/database.php';
                    }
                    $pending_stmt = $pdo->query("SELECT COUNT(*) as count FROM peminjaman WHERE approval_status = 'pending'");
                    $pending_count = $pending_stmt->fetch()['count'];
                    if ($pending_count > 0) {
                        echo '<span class="badge bg-danger ms-2 approval-badge" data-count="' . $pending_count . '">' . $pending_count . '</span>';
                    }
                } catch (Exception $e) {
                    // Ignore error
                }
                ?>
            </a>
            
            <!-- Monitoring Aktivitas - Untuk Kepala Dinas, Staff Dinas, dan Pengurus Barang -->
            <?php if (hasUserPermission($_SESSION['user_id'], 'monitoring_aktivitas')): ?>
            <a class="nav-link text-white d-flex align-items-center py-3 px-4 border-bottom border-secondary" href="monitoring_peminjaman.php">
                <i class="fas fa-chart-line me-3 text-info"></i>
                <span>Monitoring Peminjaman</span>
            </a>
            <?php endif; ?>
            <?php endif; ?>
            
            <!-- Kelola Aset - Untuk Kepala Dinas dan Sekretaris -->
            <?php if (hasUserPermission($_SESSION['user_id'], 'kelola_aset')): ?>
            <div class="nav-item">
                <a class="nav-link text-white d-flex align-items-center py-3 px-4 border-bottom border-secondary" 
                   data-bs-toggle="collapse" href="#kelolaAsetMenu" role="button" aria-expanded="false" aria-controls="kelolaAsetMenu">
                    <i class="fas fa-cogs me-3 text-warning"></i>
                    <span class="flex-grow-1">Kelola Aset</span>
                    <i class="fas fa-chevron-down"></i>
                </a>
                <div class="collapse" id="kelolaAsetMenu">
                    <div class="ps-4">
                        <a class="nav-link text-white d-flex align-items-center py-2 px-4" href="kelola_aset_kendaraan.php">
                            <i class="fas fa-car me-3 text-success"></i>
                            <span>Kelola Kendaraan</span>
                        </a>
                        <a class="nav-link text-white d-flex align-items-center py-2 px-4" href="kelola_aset_lainnya.php">
                            <i class="fas fa-archive me-3 text-success"></i>
                            <span>Kelola Aset Lainnya</span>
                        </a>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Pemeliharaan - Untuk Kepala Dinas dan Sekretaris -->
            <?php if (hasUserPermission($_SESSION['user_id'], 'kelola_pemeliharaan')): ?>
            <a class="nav-link text-white d-flex align-items-center py-3 px-4 border-bottom border-secondary" href="pemeliharaan_kendaraan.php">
                <i class="fas fa-tools me-3 text-secondary"></i>
                <span>Pemeliharaan Kendaraan</span>
            </a>
            <?php endif; ?>
            
            <!-- Riwayat Peminjaman -->
            <a class="nav-link text-white d-flex align-items-center py-3 px-4 border-bottom border-secondary" href="riwayat_peminjaman.php">
                <i class="fas fa-history me-3 text-warning"></i>
                <span>Riwayat Peminjaman</span>
            </a>
            
            <!-- Profile -->
            <a class="nav-link text-white d-flex align-items-center py-3 px-4 border-bottom border-secondary" href="profil.php">
                <i class="fas fa-user me-3 text-info"></i>
                <span>Profil Saya</span>
            </a>
        </nav>
        
        <!-- Footer di Sidebar -->
        <div class="mt-auto p-4 border-top border-secondary">
            <div class="text-center">
                <small class="text-muted">
                    <i class="fas fa-building me-1"></i>
                    Dinas Perhubungan<br>
                    <span class="text-success">Manajemen Aset</span>
                </small>
            </div>
        </div>
    </div>
</div>

<style>
/* Custom CSS untuk Sidebar User */
.offcanvas {
    width: 280px !important;
}

.nav-link:hover {
    background-color: rgba(255, 255, 255, 0.1) !important;
    border-radius: 0;
}

.nav-link.active {
    background-color: #198754 !important;
    border-left: 4px solid #fff;
}

/* Navbar top spacing */
body {
    padding-top: 76px;
}

/* Mobile responsive */
@media (max-width: 768px) {
    .offcanvas {
        width: 100% !important;
    }
}

/* Auto-highlight active menu */
.nav-link.active {
    background-color: rgba(25, 135, 84, 0.2) !important;
    border-left: 4px solid #198754;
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

/* Modal styling */
#approvalNotificationModal .modal-content {
    border: none;
    border-radius: 15px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
}

#approvalNotificationModal .modal-header {
    border-radius: 15px 15px 0 0;
    background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
}

#approvalNotificationModal .modal-body {
    padding: 2rem;
}

#approvalNotificationModal .alert {
    border: none;
    border-radius: 10px;
}
</style>

<script>
// Auto-highlight active menu berdasarkan URL
document.addEventListener('DOMContentLoaded', function() {
    const currentPath = window.location.pathname;
    const navLinks = document.querySelectorAll('#sidebar .nav-link');
    
    navLinks.forEach(link => {
        const linkPath = new URL(link.href).pathname;
        if (currentPath.includes(linkPath.split('/').pop())) {
            link.classList.add('active');
        }
    });
    
    // Close sidebar on link click (mobile)
    if (window.innerWidth <= 768) {
        navLinks.forEach(link => {
            link.addEventListener('click', function() {
                const sidebar = bootstrap.Offcanvas.getInstance(document.getElementById('sidebar'));
                if (sidebar) {
                    sidebar.hide();
                }
            });
        });
    }
    
    // Popup notification for pending approvals
    const approvalBadge = document.querySelector('.approval-badge');
    const approvalMenuLink = document.querySelector('.approval-menu-link');
    
    if (approvalBadge && approvalMenuLink) {
        const pendingCount = approvalBadge.getAttribute('data-count');
        
        // Show popup when badge is clicked
        approvalBadge.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            showApprovalNotification(pendingCount);
        });
        
        // Show popup when approval menu is clicked
        approvalMenuLink.addEventListener('click', function(e) {
            if (pendingCount > 0) {
                e.preventDefault();
                showApprovalNotification(pendingCount, true);
            }
        });
        
        // Auto-show popup on page load if there are pending approvals
        if (pendingCount > 0 && !sessionStorage.getItem('approval_popup_shown_today')) {
            setTimeout(() => {
                showApprovalNotification(pendingCount);
                sessionStorage.setItem('approval_popup_shown_today', new Date().toDateString());
            }, 2000); // Show after 2 seconds
        }
    }
});

function showApprovalNotification(count, redirectAfter = false) {
    // Create modal if it doesn't exist
    let modal = document.getElementById('approvalNotificationModal');
    if (!modal) {
        modal = createApprovalModal();
        document.body.appendChild(modal);
    }
    
    // Update modal content
    const modalBody = modal.querySelector('.modal-body');
    modalBody.innerHTML = `
        <div class="text-center">
            <div class="mb-3">
                <i class="fas fa-bell fa-3x text-warning"></i>
            </div>
            <h5 class="text-primary">Notifikasi Approval Peminjaman</h5>
            <p class="lead">Ada <strong class="text-danger">${count}</strong> peminjaman kendaraan yang menunggu persetujuan Anda.</p>
            <div class="alert alert-info">
                <i class="fas fa-info-circle me-2"></i>
                Sebagai <strong>${document.querySelector('.offcanvas-title').textContent.replace('Menu ', '')}</strong>, 
                Anda memiliki wewenang untuk menyetujui atau menolak peminjaman kendaraan.
            </div>
            <p class="text-muted">Silakan klik tombol di bawah untuk meninjau dan memproses persetujuan.</p>
        </div>
    `;
    
    // Update modal footer
    const modalFooter = modal.querySelector('.modal-footer');
    modalFooter.innerHTML = `
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
            <i class="fas fa-times me-2"></i>Tutup
        </button>
        <a href="approval_peminjaman.php" class="btn btn-primary">
            <i class="fas fa-check-circle me-2"></i>Lihat Peminjaman (${count})
        </a>
    `;
    
    // Show modal
    const bsModal = new bootstrap.Modal(modal);
    bsModal.show();
    
    // Auto redirect after modal is closed if requested
    if (redirectAfter) {
        modal.addEventListener('hidden.bs.modal', function() {
            window.location.href = 'approval_peminjaman.php';
        });
    }
}

function createApprovalModal() {
    const modal = document.createElement('div');
    modal.className = 'modal fade';
    modal.id = 'approvalNotificationModal';
    modal.tabIndex = -1;
    modal.innerHTML = `
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">
                        <i class="fas fa-bell me-2"></i>Notifikasi Approval
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <!-- Content will be filled by showApprovalNotification -->
                </div>
                <div class="modal-footer">
                    <!-- Footer will be filled by showApprovalNotification -->
                </div>
            </div>
        </div>
    `;
    return modal;
}
</script>

<!-- Theme Management Script -->
<script src="../assets/js/theme.js"></script>

<!-- Manual Dropdown Script -->
<script>
function toggleUserDropdown(event) {
    event.preventDefault();
    event.stopPropagation();
    
    const menu = document.getElementById('userDropdownMenu');
    const isVisible = menu.style.display === 'block';
    
    // Hide all other dropdowns first
    document.querySelectorAll('.dropdown-menu').forEach(function(dropdown) {
        if (dropdown.id !== 'userDropdownMenu') {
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
    const dropdown = document.getElementById('userDropdown');
    const menu = document.getElementById('userDropdownMenu');
    
    if (dropdown && menu && !dropdown.contains(event.target) && !menu.contains(event.target)) {
        menu.style.display = 'none';
        menu.classList.remove('show');
    }
});

// Close dropdown when pressing ESC
document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        const menu = document.getElementById('userDropdownMenu');
        if (menu) {
            menu.style.display = 'none';
            menu.classList.remove('show');
        }
    }
});

// Enhanced logout confirmation with SweetAlert2 or fallback to confirm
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
            width: '450px',
            showClass: {
                popup: 'animate__animated animate__zoomIn animate__faster'
            },
            hideClass: {
                popup: 'animate__animated animate__zoomOut animate__faster'
            }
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

<style>
/* Elegant notification badge styling for consistent design */
.notification-badge {
    position: relative;
    display: inline-block;
    margin-left: auto;
}

.notification-badge::after {
    content: attr(data-count);
    position: absolute;
    top: -6px;
    right: -6px;
    background: linear-gradient(135deg, #667eea, #764ba2);
    color: white;
    border-radius: 50%;
    width: 20px;
    height: 20px;
    font-size: 11px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 600;
    border: 2px solid white;
    box-shadow: 0 2px 8px rgba(102, 126, 234, 0.4);
    animation: subtlePulse 3s ease-in-out infinite;
}

@keyframes subtlePulse {
    0%, 100% { 
        transform: scale(1);
        box-shadow: 0 2px 8px rgba(102, 126, 234, 0.4);
    }
    50% { 
        transform: scale(1.05);
        box-shadow: 0 4px 12px rgba(102, 126, 234, 0.6);
    }
}
</style>
