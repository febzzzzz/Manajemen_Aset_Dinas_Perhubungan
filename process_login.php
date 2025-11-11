<?php
require_once 'config/database.php';
require_once 'config/auth.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nip = trim($_POST['nip']);
    
    if (empty($nip)) {
        header('Location: login.php?error=1&msg=NIP tidak boleh kosong');
        exit();
    }
    
    try {
        // Cari user berdasarkan NIP di tabel users atau pegawai
        $stmt = $pdo->prepare("
            SELECT u.*, p.nama as nama_pegawai, p.jabatan, p.unit_kerja 
            FROM users u 
            LEFT JOIN pegawai p ON u.pegawai_id = p.id 
            WHERE u.nip = ? OR p.nip = ?
        ");
        $stmt->execute([$nip, $nip]);
        $user = $stmt->fetch();
        
        if ($user) {
            // User ditemukan di tabel users
            setLoginSession($user['id'], $user['role'], $user['nama'], $user['nip'], 'users');
            
            // Redirect berdasarkan role
            if ($user['role'] === 'admin') {
                header('Location: admin/dashboard.php');
            } else {
                header('Location: user/dashboard.php');
            }
            exit();
        } else {
            // User belum ada di users table, cek apakah ada di tabel pegawai
            $stmt_pegawai = $pdo->prepare("SELECT * FROM pegawai WHERE nip = ?");
            $stmt_pegawai->execute([$nip]);
            $pegawai = $stmt_pegawai->fetch();
            
            if ($pegawai) {
                // Pegawai ditemukan, buat user baru
                $role = 'pegawai'; // Default role untuk pegawai baru
                
                // Tentukan role berdasarkan jabatan (opsional)
                if (stripos($pegawai['jabatan'], 'kepala') !== false) {
                    $role = 'kepala_dinas';
                } elseif (stripos($pegawai['jabatan'], 'staff') !== false) {
                    $role = 'staff_dinas';
                }
                
                $stmt_insert = $pdo->prepare("
                    INSERT INTO users (nip, nama, role, pegawai_id, created_at) 
                    VALUES (?, ?, ?, ?, NOW())
                ");
                $stmt_insert->execute([$pegawai['nip'], $pegawai['nama'], $role, $pegawai['id']]);
                
                $new_user_id = $pdo->lastInsertId();
                
                // Set session untuk user baru
                setLoginSession($new_user_id, $role, $pegawai['nama'], $pegawai['nip'], 'users');
                
                // Redirect ke dashboard user
                header('Location: user/dashboard.php?first_login=1');
                exit();
            } else {
                // NIP tidak ditemukan di pegawai maupun users
                header('Location: login.php?error=1&msg=NIP tidak terdaftar dalam sistem');
                exit();
            }
        }
        
    } catch (PDOException $e) {
        error_log("Login error: " . $e->getMessage());
        header('Location: login.php?error=1&msg=Terjadi kesalahan sistem');
        exit();
    }
}
?>
