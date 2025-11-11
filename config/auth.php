<?php
// Start output buffering to prevent header issues
if (!ob_get_level()) {
    ob_start();
}

// Start session with secure settings
if (session_status() == PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_secure', 0); // Set to 1 if using HTTPS
    session_start();
}

// Function untuk cek role kepala dinas
function requireKepalaDinas() {
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'kepala_dinas') {
        session_unset();
        session_destroy();
        header('Location: ../login.php?error=access_denied');
        exit();
    }
    
    if (!validateSession()) {
        forceLogout();
    }
}

// Function untuk cek role staff dinas, kepala sub bagian, pengurus barang
function requireStaffDinas() {
    if (!isset($_SESSION['user_id']) || 
        ($_SESSION['role'] !== 'staff_dinas' && $_SESSION['role'] !== 'kepala_dinas')) {
        session_unset();
        session_destroy();
        header('Location: ../login.php?error=access_denied');
        exit();
    }
    
    if (!validateSession()) {
        forceLogout();
    }
}

// Function untuk cek role pegawai
function requirePegawai() {
    if (!isset($_SESSION['user_id']) || 
        !in_array($_SESSION['role'], ['pegawai', 'staff_dinas', 'kepala_dinas'])) {
        session_unset();
        session_destroy();
        header('Location: ../login.php?error=access_denied');
        exit();
    }
    
    if (!validateSession()) {
        forceLogout();
    }
}

// Function untuk cek permission khusus
function hasPermission($permission_key) {
    if (!isset($_SESSION['user_id'])) {
        return false;
    }
    
    // Koneksi database untuk cek permission
    global $pdo;
    if (!isset($pdo)) {
        require_once __DIR__ . '/database.php';
    }
    
    try {
        $stmt = $pdo->prepare("SELECT permissions FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();
        
        if ($user && $user['permissions']) {
            $permissions = json_decode($user['permissions'], true);
            return isset($permissions[$permission_key]) && $permissions[$permission_key] === true;
        }
        
        return false;
    } catch (Exception $e) {
        return false;
    }
}

// Function untuk require permission tertentu
function requirePermission($permission_key, $redirect_url = '../login.php?error=access_denied') {
    if (!hasPermission($permission_key)) {
        header("Location: $redirect_url");
        exit();
    }
}

// Admin function - untuk role admin murni
function requireAdmin() {
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
        session_unset();
        session_destroy();
        header('Location: ../login.php?error=admin_access_required');
        exit();
    }
    
    if (!validateSession()) {
        forceLogout();
    }
}

function requireUser() {
    requirePegawai(); // User sekarang adalah Pegawai
}

function requireLogin() {
    if (!isset($_SESSION['user_id'])) {
        // Clear any existing session data
        session_unset();
        session_destroy();
        header('Location: ../login.php?error=login_required');
        exit();
    }
    
    // Check if session is still valid
    if (!validateSession()) {
        forceLogout();
    }
}

function isLoggedIn() {
    return isset($_SESSION['user_id']) && validateSession();
}

function isKepalaDinas() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'kepala_dinas' && validateSession();
}

function isStaffDinas() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'staff_dinas' && validateSession();
}

function isPegawai() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'pegawai' && validateSession();
}

// Admin check function - untuk role admin murni
function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin' && validateSession();
}

function isUser() {
    return isPegawai(); // User sekarang adalah Pegawai
}

function logout() {
    // Clear all session data
    $_SESSION = array();
    
    // Delete session cookie
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    // Destroy session
    session_destroy();
    
    // Determine correct path to login.php based on current location
    $login_path = 'login.php?message=logged_out';
    
    // If called from subdirectory (like user/ or admin/), adjust path
    if (strpos($_SERVER['PHP_SELF'], '/user/') !== false || 
        strpos($_SERVER['PHP_SELF'], '/admin/') !== false) {
        $login_path = '../login.php?message=logged_out';
    }
    
    // Redirect to login with logout message
    header('Location: ' . $login_path);
    exit();
}

function forceLogout() {
    // Clear all session data
    $_SESSION = array();
    
    // Delete session cookie
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    // Destroy session
    session_destroy();
    
    // Determine correct path to login.php based on current location
    $login_path = 'login.php?error=session_expired';
    
    // If called from subdirectory (like user/ or admin/), adjust path
    if (strpos($_SERVER['PHP_SELF'], '/user/') !== false || 
        strpos($_SERVER['PHP_SELF'], '/admin/') !== false) {
        $login_path = '../login.php?error=session_expired';
    }
    
    // Redirect to login with session expired message
    header('Location: ' . $login_path);
    exit();
}

function checkAuth() {
    if (!isset($_SESSION['user_id'])) {
        return false;
    }
    
    // Validate session
    if (!validateSession()) {
        forceLogout();
        return false;
    }
    
    return true;
}

function validateSession() {
    // Check if session has required data
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || !isset($_SESSION['login_time'])) {
        return false;
    }
    
    // Check session timeout (24 hours)
    $timeout = 24 * 60 * 60; // 24 hours in seconds
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > $timeout) {
        return false;
    }
    
    // Update last activity time
    $_SESSION['last_activity'] = time();
    
    return true;
}

function redirectBasedOnRole() {
    if (!checkAuth()) {
        header('Location: login.php');
        exit();
    }
    
    $role = isset($_SESSION['role']) ? $_SESSION['role'] : '';
    
    // Debug log
    error_log("REDIRECT_BASED_ON_ROLE DEBUG: role=" . $role);
    
    // Admin role → admin dashboard
    if ($role === 'admin') {
        error_log("REDIRECT_BASED_ON_ROLE: Admin role -> admin/dashboard.php");
        header('Location: admin/dashboard.php');
        exit();
    }
    
    // Role lainnya → user dashboard
    switch ($role) {
        case 'kepala_dinas':
        case 'staff_dinas':
        case 'pengurus_barang':
        case 'pegawai':
            error_log("REDIRECT_BASED_ON_ROLE: Regular user -> user/dashboard.php");
            header('Location: user/dashboard.php');
            break;
        default:
            // Fallback untuk role tidak dikenal
            error_log("REDIRECT_BASED_ON_ROLE: Unknown role -> user/dashboard.php");
            header('Location: user/dashboard.php');
    }
    exit();
}

// Function to prevent back button after logout
function preventBackAfterLogout() {
    header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
    header("Cache-Control: post-check=0, pre-check=0", false);
    header("Pragma: no-cache");
    header("Expires: Sat, 26 Jul 1997 05:00:00 GMT");
}

// Call this function at the top of protected pages
function securePageHeaders() {
    // Prevent caching
    preventBackAfterLogout();
    
    // Security headers
    header("X-Frame-Options: DENY");
    header("X-Content-Type-Options: nosniff");
    header("X-XSS-Protection: 1; mode=block");
}

// Function to check if user came from a proper login
function checkLoginSource() {
    if (!isset($_SESSION['login_verified']) || $_SESSION['login_verified'] !== true) {
        forceLogout();
    }
}

// Update login time and verification
function setLoginSession($user_id, $role, $nama, $nip = '', $table_source = 'users') {
    $_SESSION['user_id'] = $user_id;
    $_SESSION['role'] = $role;
    $_SESSION['nama'] = $nama;
    $_SESSION['nip'] = $nip;
    $_SESSION['table_source'] = $table_source;
    $_SESSION['login_time'] = time();
    $_SESSION['last_activity'] = time();
    $_SESSION['login_verified'] = true;
}
?>