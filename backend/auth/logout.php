<?php
/**
 * File: logout.php
 * Location: backend/auth/logout.php
 * Purpose: Securely log out users, revoke sessions, and destroy client tokens.
 */

require_once dirname(__DIR__) . '/includes/functions.php';

init_secure_session();

// If user is currently logged in, perform cleanup
if (is_logged_in()) {
    $userId = $_SESSION['user_id'];
    
    // Log the logout activity
    log_activity('logout', 'User logged out voluntarily.');

    // 1. Clear database remember me token
    try {
        $stmt = $pdo->prepare("UPDATE users SET remember_token = NULL WHERE id = ?");
        $stmt->execute([$userId]);
    } catch (PDOException $e) {
        error_log("Failed to clear remember token during logout: " . $e->getMessage());
    }

    // 2. Clear remember token cookie on client
    if (isset($_COOKIE[REMEMBER_COOKIE])) {
        setcookie(
            REMEMBER_COOKIE,
            '',
            time() - 3600,
            BASE_PATH ?: '/',
            $_SERVER['HTTP_HOST'],
            (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on'),
            true
        );
    }

    // 3. Unset and destroy session variables
    $_SESSION = [];

    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params["path"],
            $params["domain"],
            $params["secure"],
            $params["httponly"]
        );
    }

    session_destroy();
}

// 4. Start a fresh session to pass a success flash message
session_start();
set_flash_message('success', 'You have been successfully logged out.');
redirect('backend/auth/login.php');
?>
