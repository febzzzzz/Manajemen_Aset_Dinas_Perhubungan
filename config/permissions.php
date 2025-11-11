<?php
/**
 * Permission Management Helper
 * File ini berisi fungsi-fungsi untuk mengelola permission berdasarkan role
 */

require_once 'database.php';

class PermissionManager {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    /**
     * Mendapatkan semua permission untuk user tertentu
     */
    public function getUserPermissions($user_id) {
        try {
            $stmt = $this->pdo->prepare("SELECT permissions, role FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch();
            
            if ($user && $user['permissions']) {
                return json_decode($user['permissions'], true);
            }
            
            // Jika permissions kosong, ambil default berdasarkan role
            return $this->getDefaultPermissions($user['role']);
        } catch (Exception $e) {
            return [];
        }
    }
    
    /**
     * Mendapatkan default permission berdasarkan role
     */
    public function getDefaultPermissions($role) {
        $permissions = [
            'admin' => [
                'peminjaman_kendaraan' => true,
                'monitoring_aktivitas' => true,
                'monitoring_sistem' => true,
                'kelola_aset' => true,
                'approve_peminjaman' => true,
                'kelola_pemeliharaan' => true,
                'laporan_lengkap' => true,
                'kelola_users' => true,
                'export_data' => true,
                'lihat_aset' => true
            ],
            'kepala_dinas' => [
                'peminjaman_kendaraan' => true,
                'monitoring_aktivitas' => true,
                'monitoring_sistem' => true,
                'kelola_aset' => true,
                'approve_peminjaman' => true,
                'kelola_pemeliharaan' => true,
                'laporan_lengkap' => true,
                'kelola_users' => true,
                'export_data' => true,
                'lihat_aset' => true
            ],
            'staff_dinas' => [
                'peminjaman_kendaraan' => true,
                'monitoring_aktivitas' => true,
                'monitoring_sistem' => false,
                'kelola_aset' => true,
                'approve_peminjaman' => true,
                'kelola_pemeliharaan' => true,
                'laporan_lengkap' => true,
                'kelola_users' => false,
                'export_data' => true,
                'lihat_aset' => true
            ],
            'sekretaris_dinas' => [
                'peminjaman_kendaraan' => true,
                'monitoring_aktivitas' => true,
                'monitoring_sistem' => false,
                'kelola_aset' => true,
                'approve_peminjaman' => true,
                'kelola_pemeliharaan' => true,
                'laporan_lengkap' => true,
                'kelola_users' => false,
                'export_data' => true,
                'lihat_aset' => true
            ],
            'pengurus_barang' => [
                'peminjaman_kendaraan' => true,
                'monitoring_aktivitas' => true,
                'monitoring_sistem' => false,
                'kelola_aset' => true,
                'approve_peminjaman' => true,
                'kelola_pemeliharaan' => true,
                'laporan_lengkap' => false,
                'kelola_users' => false,
                'export_data' => true,
                'lihat_aset' => true
            ],
            'pegawai' => [
                'peminjaman_kendaraan' => true,
                'monitoring_aktivitas' => false,
                'monitoring_sistem' => false,
                'kelola_aset' => false,
                'approve_peminjaman' => false,
                'kelola_pemeliharaan' => false,
                'laporan_lengkap' => false,
                'kelola_users' => false,
                'export_data' => false,
                'lihat_aset' => true
            ]
        ];
        
        return isset($permissions[$role]) ? $permissions[$role] : $permissions['pegawai'];
    }
    
    /**
     * Cek apakah user memiliki permission tertentu
     */
    public function hasPermission($user_id, $permission_key) {
        $permissions = $this->getUserPermissions($user_id);
        return isset($permissions[$permission_key]) && $permissions[$permission_key] === true;
    }
    
    /**
     * Update permission user
     */
    public function updateUserPermissions($user_id, $permissions) {
        try {
            $stmt = $this->pdo->prepare("UPDATE users SET permissions = ? WHERE id = ?");
            return $stmt->execute([json_encode($permissions), $user_id]);
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Mendapatkan menu yang dapat diakses berdasarkan role
     */
    public function getAccessibleMenus($role, $user_id = null) {
        $permissions = $user_id ? $this->getUserPermissions($user_id) : $this->getDefaultPermissions($role);
        
        $menus = [
            'dashboard' => true, // Semua role bisa akses dashboard
            'aset_kendaraan' => $permissions['lihat_aset'] ?? false,
            'aset_kib_a' => $permissions['lihat_aset'] ?? false,
            'aset_kib_c' => $permissions['lihat_aset'] ?? false,
            'aset_kib_d' => $permissions['lihat_aset'] ?? false,
            'peminjaman_kendaraan' => $permissions['peminjaman_kendaraan'] ?? false,
            'pemeliharaan_kendaraan' => $permissions['kelola_pemeliharaan'] ?? false,
            'riwayat_peminjaman' => true, // Semua bisa lihat riwayat sendiri
            'data_pegawai' => $permissions['kelola_users'] ?? false,
            'pengaturan' => $permissions['monitoring_sistem'] ?? false
        ];
        
        return $menus;
    }
    
    /**
     * Mendapatkan deskripsi role
     */
    public function getRoleDescription($role) {
        $descriptions = [
            'kepala_dinas' => 'Kepala Dinas - Akses penuh ke semua fitur sistem',
            'sekretaris_dinas' => 'Sekretaris Dinas/Kepala Sub Bagian/Pengurus Barang - Akses mengelola aset dan peminjaman',
            'pegawai' => 'Pegawai - Dapat melakukan peminjaman dan melihat aset'
        ];
        
        return isset($descriptions[$role]) ? $descriptions[$role] : 'Role tidak dikenal';
    }
    
    /**
     * Mendapatkan level jabatan berdasarkan role
     */
    public function getJabatanLevel($role) {
        $levels = [
            'kepala_dinas' => 1,
            'sekretaris_dinas' => 2,
            'pegawai' => 3
        ];
        
        return isset($levels[$role]) ? $levels[$role] : 3;
    }
}

// Global functions untuk kemudahan penggunaan
function getUserPermissions($user_id) {
    global $pdo;
    $pm = new PermissionManager($pdo);
    return $pm->getUserPermissions($user_id);
}

function hasUserPermission($user_id, $permission_key) {
    global $pdo;
    $pm = new PermissionManager($pdo);
    return $pm->hasPermission($user_id, $permission_key);
}

function canApprove($user_role) {
    return in_array($user_role, ['kepala_dinas', 'staff_dinas']);
}

function canManageAssets($user_role) {
    return in_array($user_role, ['kepala_dinas', 'staff_dinas']);
}

function canMonitorSystem($user_role) {
    return $user_role === 'kepala_dinas';
}

function canManageUsers($user_role) {
    return $user_role === 'kepala_dinas';
}

function getAccessibleMenus($role, $user_id = null) {
    global $pdo;
    $pm = new PermissionManager($pdo);
    return $pm->getAccessibleMenus($role, $user_id);
}

function getRoleDescription($role) {
    global $pdo;
    $pm = new PermissionManager($pdo);
    return $pm->getRoleDescription($role);
}
?>