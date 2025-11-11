<?php
require_once 'config/auth.php';

// Enhanced logout with path detection
function smartLogout() {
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
    
    // Always redirect to root login.php since this logout.php is in root
    header('Location: login.php?message=logged_out');
    exit();
}

// Call the logout function
smartLogout();
?>
