<?php
ob_start(); // Start output buffering
require_once 'config/database.php';
require_once 'config/auth.php';
require_once 'includes/logo_functions.php';

// Prevent caching
securePageHeaders();

// If already logged in, redirect to appropriate dashboard
if (isLoggedIn()) {
    redirectBasedOnRole();
}

// Initialize variables
$error = '';
$message = '';
$error_msg = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nip = trim($_POST['nip']);
    
    if (!empty($nip)) {
        $user_found = false;
        $user_data = null;
        
        // Cari user berdasarkan NIP
        // Gabungkan query untuk mencari di tabel users dan pegawai sekaligus
        $stmt = $pdo->prepare("
            SELECT u.*, p.nama as nama_pegawai, p.jabatan, p.unit_kerja 
            FROM users u 
            LEFT JOIN pegawai p ON u.pegawai_id = p.id 
            WHERE u.nip = ? OR p.nip = ?
        ");
        $stmt->execute([$nip, $nip]);
        $user = $stmt->fetch();
        
        // Jika tidak ditemukan di users tapi ada di pegawai, buat user otomatis
        if (!$user) {
            $stmt_pegawai = $pdo->prepare("SELECT * FROM pegawai WHERE nip = ?");
            $stmt_pegawai->execute([$nip]);
            $pegawai = $stmt_pegawai->fetch();
            
            if ($pegawai) {
                // Buat user otomatis untuk pegawai yang belum punya akun
                try {
                    $stmt_create = $pdo->prepare("
                        INSERT INTO users (pegawai_id, nip, password, nama, role, created_at, updated_at) 
                        VALUES (?, ?, 'nip_login', ?, 'pegawai', NOW(), NOW())
                    ");
                    $stmt_create->execute([
                        $pegawai['id'],
                        $nip,
                        $pegawai['nama']
                    ]);
                    
                    // Ambil user yang baru dibuat
                    $stmt = $pdo->prepare("
                        SELECT u.*, p.nama as nama_pegawai, p.jabatan, p.unit_kerja 
                        FROM users u 
                        LEFT JOIN pegawai p ON u.pegawai_id = p.id 
                        WHERE u.nip = ?
                    ");
                    $stmt->execute([$nip]);
                    $user = $stmt->fetch();
                } catch (PDOException $e) {
                    $error = "Gagal membuat akun otomatis. Hubungi administrator.";
                }
            }
        }
        
        if ($user) {
            $user_found = true;
            $user_data = [
                'id' => $user['id'],
                'nip' => $user['nip'],
                'nama' => $user['nama_pegawai'] ?? $user['nama'],
                'role' => $user['role'],
                'pegawai_id' => $user['pegawai_id'],
                'jabatan' => $user['jabatan'] ?? '',
                'unit_kerja' => $user['unit_kerja'] ?? '',
                'table_source' => 'users'
            ];
        }
        
        if ($user_found && $user_data) {
            // Set secure session dengan table source
            setLoginSession(
                $user_data['id'], 
                $user_data['role'], 
                $user_data['nama'], 
                $user_data['nip'], 
                $user_data['table_source']
            );
            
            // Set NIP dalam session juga
            $_SESSION['nip'] = $user_data['nip'];
            
            // Debug log
            error_log("LOGIN DEBUG: user_id=" . $user_data['id'] . ", role=" . $user_data['role'] . ", nip=" . $nip);
            
            // Redirect berdasarkan role
            if ($user_data['role'] === 'admin') {
                error_log("REDIRECT DEBUG: Admin role -> admin/dashboard.php");
                header('Location: admin/dashboard.php');
            } else {
                error_log("REDIRECT DEBUG: User role (" . $user_data['role'] . ") -> user/dashboard.php");
                header('Location: user/dashboard.php');
            }
            exit();
        } else {
            $error = "NIP tidak ditemukan atau tidak terdaftar sebagai pegawai!";
        }
    } else {
        $error = "Harap masukkan NIP Anda!";
    }
}

// Handle messages from redirects
if (isset($_GET['message'])) {
    switch ($_GET['message']) {
        case 'logged_out':
            $message = '✅ Anda telah berhasil logout. Terima kasih telah menggunakan sistem!';
            break;
    }
}

if (isset($_GET['error'])) {
    switch ($_GET['error']) {
        case 'session_expired':
            $error = 'Sesi Anda telah berakhir. Silakan login kembali.';
            break;
        case 'access_denied':
            $error = 'Akses ditolak. Silakan login terlebih dahulu.';
            break;
        case 'login_required':
            $error = 'Harap login terlebih dahulu.';
            break;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Manajemen Aset Dishub</title>
    <link rel="icon" type="image/png" href="../assets/images/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <?php includeLogoCss(); ?>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .login-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            width: 100%;
            max-width: 900px;
            min-height: 600px;
            display: flex;
        }

        .login-left {
            flex: 1;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            color: white;
            padding: 3rem;
            text-align: center;
        }

        .login-left h1 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 1rem;
        }

        .login-left p {
            font-size: 1.1rem;
            opacity: 0.9;
            line-height: 1.6;
        }

        .login-icon {
            font-size: 4rem;
            margin-bottom: 2rem;
            opacity: 0.9;
        }

        .login-right {
            flex: 1;
            padding: 3rem;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .login-form h2 {
            color: #333;
            margin-bottom: 0.5rem;
            font-weight: 600;
        }

        .login-form p {
            color: #666;
            margin-bottom: 2rem;
        }

        .form-floating {
            margin-bottom: 1.5rem;
        }

        .form-floating input {
            border: 2px solid #e9ecef;
            border-radius: 12px;
            padding: 1rem 0.75rem;
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .form-floating input:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }

        .form-floating label {
            padding: 1rem 0.75rem;
            color: #6c757d;
        }

        .btn-login {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 12px;
            padding: 1rem;
            font-size: 1.1rem;
            font-weight: 600;
            color: white;
            width: 100%;
            transition: all 0.3s ease;
            margin-bottom: 1rem;
        }

        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }

        .alert {
            border-radius: 12px;
            border: none;
            margin-bottom: 1.5rem;
        }

        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .login-info {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 1.5rem;
            margin-top: 2rem;
        }

        .login-info h6 {
            color: #495057;
            margin-bottom: 1rem;
            font-weight: 600;
        }

        .login-info div {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
        }

        .login-info strong {
            color: #495057;
        }

        .login-info span {
            color: #6c757d;
        }

        @media (max-width: 768px) {
            .login-container {
                flex-direction: column;
                margin: 1rem;
                min-height: auto;
            }

            .login-left {
                padding: 2rem;
                min-height: 200px;
            }

            .login-left h1 {
                font-size: 2rem;
            }

            .login-icon {
                font-size: 3rem;
                margin-bottom: 1rem;
            }

            .login-right {
                padding: 2rem;
            }
        }

        .floating-shapes {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
            overflow: hidden;
        }

        .shape {
            position: absolute;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            animation: float 6s ease-in-out infinite;
        }

        .shape:nth-child(1) {
            width: 80px;
            height: 80px;
            top: 20%;
            left: 10%;
            animation-delay: 0s;
        }

        .shape:nth-child(2) {
            width: 120px;
            height: 120px;
            top: 60%;
            right: 10%;
            animation-delay: 2s;
        }

        .shape:nth-child(3) {
            width: 60px;
            height: 60px;
            top: 80%;
            left: 20%;
            animation-delay: 4s;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-20px); }
        }
    </style>
</head>
<body>
    <div class="floating-shapes">
        <div class="shape"></div>
        <div class="shape"></div>
        <div class="shape"></div>
    </div>

    <div class="login-container">
        <div class="login-left">
            <?php 
            // Display logo with large size for left panel
            echo getLogoHTML('logo-dishub-large', 'margin-bottom: 2rem;'); 
            ?>
            <h1>DISHUB</h1>
            <p>Sistem Manajemen Aset<br>Dinas Perhubungan</p>
        </div>
        
        <div class="login-right">
            <div class="login-form">
                <?php 
                // Display logo at the top of login form
                displayLoginLogo(); 
                ?>
                <h2>Selamat Datang</h2>
                <p>Masukkan NIP untuk mengakses sistem</p>

                <?php if (!empty($message)): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle me-2"></i>
                        <?= htmlspecialchars($message) ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" id="loginForm" action="process_login.php">
                    <!-- Mode selector: large buttons for mobile friendliness -->
                    <div class="mb-3">
                        <input type="hidden" name="admin" id="adminInput" value="0">
                        <div class="d-flex gap-2" role="group" aria-label="Login mode">
                            <button type="button" id="modeUser" class="btn btn-outline-primary flex-fill btn-lg">Pegawai (NIP)</button>
                            <button type="button" id="modeAdmin" class="btn btn-outline-secondary flex-fill btn-lg">Admin</button>
                        </div>
                    </div>

                    <div id="nipBlock">
                        <div class="form-floating">
                            <input type="text" class="form-control form-control-lg" id="nip" name="nip" placeholder="Masukkan NIP Anda" pattern="[0-9]{9,}" title="NIP harus berupa angka minimal 9 digit" required>
                            <label for="nip">
                                <i class="fas fa-id-card me-2"></i>Nomor Induk Pegawai (NIP)
                            </label>
                        </div>

                        <div class="alert alert-info mb-3">
                            <i class="fas fa-info-circle me-2"></i>
                            <small>Masukkan NIP Anda untuk login. Tidak perlu password.</small>
                        </div>
                    </div>

                    <div id="adminBlock" style="display:none;">
                        <div class="form-floating mb-3">
                            <input type="text" class="form-control form-control-lg" id="username" name="username" placeholder="Username admin">
                            <label for="username"><i class="fas fa-user-shield me-2"></i>Username Admin</label>
                        </div>
                        <div class="form-floating mb-3">
                            <input type="password" class="form-control form-control-lg" id="password" name="password" placeholder="Password admin">
                            <label for="password"><i class="fas fa-key me-2"></i>Password</label>
                        </div>
                        <div class="alert alert-warning mb-3">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <small>Untuk akun admin masukkan username dan password.</small>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-login btn-lg" id="submitBtn">
                        <i class="fas fa-sign-in-alt me-2"></i>
                        Masuk
                    </button>
                </form>
            </div>
        </div>
    </div>
    
    <script>
        // Clear browser history to prevent back button access
        if (window.history.replaceState) {
            window.history.replaceState(null, null, window.location.href);
        }
        
        // Prevent caching
        window.addEventListener('beforeunload', function() {
            if (typeof(Storage) !== "undefined") {
                sessionStorage.clear();
                localStorage.clear();
            }
        });

        // Auto-hide alerts after 5 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                alert.style.transition = 'opacity 0.5s';
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 500);
            });
        }, 5000);
    </script>
    <script>
        // Mode buttons for mobile-friendly selection
        const modeUserBtn = document.getElementById('modeUser');
        const modeAdminBtn = document.getElementById('modeAdmin');
        const nipBlock = document.getElementById('nipBlock');
        const adminBlock = document.getElementById('adminBlock');
        const adminInput = document.getElementById('adminInput');

        function setModeAdmin(isAdmin) {
            if (isAdmin) {
                adminInput.value = '1';
                nipBlock.style.display = 'none';
                adminBlock.style.display = 'block';
                modeAdminBtn.classList.remove('btn-outline-secondary');
                modeAdminBtn.classList.add('btn-primary');
                modeUserBtn.classList.remove('btn-primary');
                modeUserBtn.classList.add('btn-outline-primary');
                document.getElementById('nip').removeAttribute('required');
            } else {
                adminInput.value = '0';
                nipBlock.style.display = 'block';
                adminBlock.style.display = 'none';
                modeUserBtn.classList.remove('btn-outline-primary');
                modeUserBtn.classList.add('btn-primary');
                modeAdminBtn.classList.remove('btn-primary');
                modeAdminBtn.classList.add('btn-outline-secondary');
                document.getElementById('nip').setAttribute('required','required');
            }
        }

        if (modeUserBtn && modeAdminBtn) {
            modeUserBtn.addEventListener('click', function(){ setModeAdmin(false); });
            modeAdminBtn.addEventListener('click', function(){ setModeAdmin(true); });
            // initialize default to user (NIP)
            setModeAdmin(false);
        }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>