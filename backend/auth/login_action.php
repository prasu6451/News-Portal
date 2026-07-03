<?php
/**
 * File: login_action.php
 * Location: backend/auth/login_action.php
 * Purpose: Secure form POST submission handler for user logins.
 */

require_once dirname(__DIR__) . '/includes/functions.php';

// Allow only POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit("Method Not Allowed");
}

init_secure_session();

// 1. Verify CSRF Token
$csrfToken = $_POST[CSRF_KEY] ?? '';
if (!verify_csrf_token($csrfToken)) {
    // Audit log potential attack
    error_log("CSRF verification failed from IP: " . get_client_ip());
    set_flash_message('error', 'Security Violation: Invalid transaction token.');
    redirect('backend/auth/login.php');
}

// 2. Capture and Sanitize Inputs
$identity = sanitize($_POST['identity'] ?? '');
$password = $_POST['password'] ?? '';
$rememberMe = isset($_POST['remember_me']);

if (empty($identity) || empty($password)) {
    set_flash_message('error', 'Please fill in all credentials.');
    redirect('backend/auth/login.php');
}

$ipAddress = get_client_ip();
$userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';

try {
    // 3. Retrieve user by username or email
    $stmt = $pdo->prepare("
        SELECT u.*, r.name as role_name 
        FROM users u 
        JOIN roles r ON u.role_id = r.id 
        WHERE u.username = ? OR u.email = ? 
        LIMIT 1
    ");
    $stmt->execute([$identity, $identity]);
    $user = $stmt->fetch();

    if ($user) {
        // 4. Verify password hash
        if (password_verify($password, $user['password'])) {
            
            // Check if user is suspended
            if ($user['status'] !== 'active') {
                // Log failed attempt due to suspension
                $logStmt = $pdo->prepare("INSERT INTO login_logs (email, status, ip_address, user_agent) VALUES (?, 'failed', ?, ?)");
                $logStmt->execute([$user['email'], $ipAddress, $userAgent]);

                set_flash_message('error', 'Access Denied: Your account has been suspended.');
                redirect('backend/auth/login.php');
            }

            // 5. Successful login
            // Rotate session ID to prevent session fixation attacks
            session_regenerate_id(true);

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role_name'] = $user['role_name'];
            $_SESSION['avatar'] = $user['avatar'];
            $_SESSION['LAST_ACTIVITY'] = time();

            // Load role permission names into session
            $p_stmt = $pdo->prepare("
                SELECT p.name 
                FROM permissions p 
                JOIN role_permissions rp ON p.id = rp.permission_id 
                WHERE rp.role_id = ?
            ");
            $p_stmt->execute([$user['role_id']]);
            $_SESSION['permissions'] = $p_stmt->fetchAll(PDO::FETCH_COLUMN);

            // 6. Handle "Remember Me"
            if ($rememberMe) {
                $token = bin2hex(random_bytes(32));
                
                // Save token in the users database record
                $updateStmt = $pdo->prepare("UPDATE users SET remember_token = ? WHERE id = ?");
                $updateStmt->execute([$token, $user['id']]);

                // Create secure long-lived cookie
                $isSecure = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') || 
                            (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443);

                setcookie(
                    REMEMBER_COOKIE,
                    $token,
                    time() + REMEMBER_EXPIRY,
                    BASE_PATH ?: '/',
                    $_SERVER['HTTP_HOST'],
                    $isSecure,
                    true // HTTPOnly
                );
            } else {
                // Clear remember cookie if login succeeded without remember checkbox
                if (isset($_COOKIE[REMEMBER_COOKIE])) {
                    setcookie(REMEMBER_COOKIE, '', time() - 3600, BASE_PATH ?: '/', $_SERVER['HTTP_HOST'], false, true);
                    $updateStmt = $pdo->prepare("UPDATE users SET remember_token = NULL WHERE id = ?");
                    $updateStmt->execute([$user['id']]);
                }
            }

            // Write success login audit logs
            $logStmt = $pdo->prepare("INSERT INTO login_logs (email, status, ip_address, user_agent) VALUES (?, 'success', ?, ?)");
            $logStmt->execute([$user['email'], $ipAddress, $userAgent]);

            log_activity('login', 'User logged in successfully.');

            set_flash_message('success', 'Welcome back, ' . esc($user['username']) . '!');
            redirect('backend/admin/dashboard.php');

        } else {
            // Failed password match
            $logStmt = $pdo->prepare("INSERT INTO login_logs (email, status, ip_address, user_agent) VALUES (?, 'failed', ?, ?)");
            $logStmt->execute([$identity, $ipAddress, $userAgent]);

            set_flash_message('error', 'Invalid login credentials.');
            redirect('backend/auth/login.php');
        }
    } else {
        // User not found
        $logStmt = $pdo->prepare("INSERT INTO login_logs (email, status, ip_address, user_agent) VALUES (?, 'failed', ?, ?)");
        $logStmt->execute([$identity, $ipAddress, $userAgent]);

        set_flash_message('error', 'Invalid login credentials.');
        redirect('backend/auth/login.php');
    }

} catch (PDOException $e) {
    error_log("Login action DB failure: " . $e->getMessage());
    set_flash_message('error', 'System database error during authentication. Please retry.');
    redirect('backend/auth/login.php');
}
?>
