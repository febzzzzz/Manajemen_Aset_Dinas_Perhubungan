<?php
// Konfigurasi Database
$host = 'localhost';
$username = 'root';
$password = '';
$database = 'manajemen_aset_dishub_1';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$database", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    // Better error handling with user-friendly message
    $error_code = $e->getCode();
    $error_message = $e->getMessage();
    
    if ($error_code == 2002) {
        // Connection refused - MySQL server not running
        echo '<div style="background: #f8d7da; color: #721c24; padding: 20px; margin: 20px; border: 1px solid #f5c6cb; border-radius: 5px;">';
        echo '<h3>🚨 Database Server Tidak Berjalan</h3>';
        echo '<p><strong>Masalah:</strong> MySQL/MariaDB server belum dijalankan.</p>';
        echo '<p><strong>Solusi:</strong></p>';
        echo '<ol>';
        echo '<li>Buka XAMPP Control Panel</li>';
        echo '<li>Klik tombol "Start" pada MySQL</li>';
        echo '<li>Pastikan status MySQL menjadi "Running" (hijau)</li>';
        echo '<li>Refresh halaman ini</li>';
        echo '</ol>';
        echo '<p><strong>Atau gunakan WAMP/MAMP jika menggunakan software lain.</strong></p>';
        echo '</div>';
    } elseif ($error_code == 1045) {
        // Access denied - wrong credentials
        echo '<div style="background: #f8d7da; color: #721c24; padding: 20px; margin: 20px; border: 1px solid #f5c6cb; border-radius: 5px;">';
        echo '<h3>🔐 Kredensial Database Salah</h3>';
        echo '<p>Username atau password database tidak benar.</p>';
        echo '<p>Periksa konfigurasi di file <code>config/database.php</code></p>';
        echo '</div>';
    } elseif ($error_code == 1049) {
        // Database doesn't exist
        echo '<div style="background: #f8d7da; color: #721c24; padding: 20px; margin: 20px; border: 1px solid #f5c6cb; border-radius: 5px;">';
        echo '<h3>📂 Database Tidak Ditemukan</h3>';
        echo '<p>Database "manajemen_aset_dishub_1" belum dibuat.</p>';
        echo '<p>Silakan import file SQL yang ada di folder <code>database/</code></p>';
        echo '</div>';
    } else {
        // Other database errors
        echo '<div style="background: #f8d7da; color: #721c24; padding: 20px; margin: 20px; border: 1px solid #f5c6cb; border-radius: 5px;">';
        echo '<h3>❌ Error Database</h3>';
        echo '<p><strong>Error Code:</strong> ' . $error_code . '</p>';
        echo '<p><strong>Error Message:</strong> ' . htmlspecialchars($error_message) . '</p>';
        echo '</div>';
    }
    
    // Show retry button
    echo '<div style="text-align: center; margin: 20px;">';
    echo '<button onclick="location.reload()" style="background: #007bff; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer;">🔄 Coba Lagi</button>';
    echo '</div>';
    
    exit();
}
?>
