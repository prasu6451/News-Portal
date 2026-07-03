<?php
/**
 * File: auth_middleware.php
 * Location: backend/middleware/auth_middleware.php
 * Purpose: Session timeout verification, Remember Me cookie resolution, and role/permission verification layers.
 */

// Prevent direct file access
if (count(get_included_files()) === 1) {
    http_response_code(403);
    exit("Direct access is forbidden.");
}

require_once dirname(__DIR__) . '/includes/functions.php';

// Ensure the security filters are active
init_secure_session();

// 1. Remember Me Auto-Login Handler
if (!isset($_SESSION['user_id']) && isset($_COOKIE[REMEMBER_COOKIE])) {
    $token = sanitize($_COOKIE[REMEMBER_COOKIE]);
    
    try {
        // Query user with matching remember_token
        $stmt = $pdo->prepare("
            SELECT u.*, r.name as role_name 
            FROM users u 
            JOIN roles r ON u.role_id = r.id 
            WHERE u.remember_token = ? AND u.status = 'active' 
            LIMIT 1
        ");
        $stmt->execute([$token]);
        $user = $stmt->fetch();

        if ($user) {
            // Re-establish session values
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role_name'] = $user['role_name'];
            
            // Load associated permissions
            $p_stmt = $pdo->prepare("
                SELECT p.name 
                FROM permissions p 
                JOIN role_permissions rp ON p.id = rp.permission_id 
                WHERE rp.role_id = ?
            ");
            $p_stmt->execute([$user['role_id']]);
            $_SESSION['permissions'] = $p_stmt->fetchAll(PDO::FETCH_COLUMN);
            
            $_SESSION['LAST_ACTIVITY'] = time();
            
            // Log successful auto-login
            log_activity('auto_login', 'User logged in automatically via remember token.');
        } else {
            // Token is invalid/expired; destroy cookie
            setcookie(REMEMBER_COOKIE, '', time() - 3600, BASE_PATH ?: '/', $_SERVER['HTTP_HOST'], false, true);
        }
    } catch (PDOException $e) {
        error_log("Remember me validation failed: " . $e->getMessage());
    }
}

/**
 * Middleware: Requires the user to be logged in and validates session timeout.
 */
function require_auth() {
    global $pdo;

    if (!is_logged_in()) {
        set_flash_message('error', 'Please log in to access this page.');
        redirect('backend/auth/login.php');
    }

    // Check Session Expiration (Inactivity)
    if (isset($_SESSION['LAST_ACTIVITY'])) {
        $inactiveTime = time() - $_SESSION['LAST_ACTIVITY'];
        $timeoutLimit = (int)get_setting('session_timeout');

        // Fallback to defaults if setting is empty
        if ($timeoutLimit <= 0) {
            $timeoutLimit = SESSION_EXPIRY;
        }

        if ($inactiveTime > $timeoutLimit) {
            // Log the automatic logout before destroying session
            log_activity('session_timeout', 'User session timed out due to inactivity.');
            
            // Clear and destroy session
            session_unset();
            session_destroy();
            
            // Start fresh session to supply timeout notice
            session_start();
            set_flash_message('warning', 'Your session has expired due to inactivity. Please log in again.');
            redirect('backend/auth/login.php');
        }
    }
    // Update active timestamp
    $_SESSION['LAST_ACTIVITY'] = time();

    // Verify user account status is still active in database
    try {
        $stmt = $pdo->prepare("SELECT status FROM users WHERE id = ? LIMIT 1");
        $stmt->execute([$_SESSION['user_id']]);
        $status = $stmt->fetchColumn();

        if ($status !== 'active') {
            session_unset();
            session_destroy();
            session_start();
            set_flash_message('error', 'Your account has been deactivated or suspended. Please contact admin.');
            redirect('backend/auth/login.php');
        }
    } catch (PDOException $e) {
        error_log("User validation check fail: " . $e->getMessage());
    }
}

/**
 * Middleware: Requires a logged in user to have a specific permission token.
 */
function require_permission($permission) {
    // Perform authentication checks first
    require_auth();

    if (!has_permission($permission)) {
        set_flash_message('error', 'Permission Denied: You do not have permissions to access this feature.');
        redirect('backend/admin/dashboard.php');
    }
}
?>
