<?php
/**
 * File: reset-password.php
 * Location: backend/auth/reset-password.php
 * Purpose: Verify recovery tokens and set a new password.
 */

require_once dirname(__DIR__) . '/includes/functions.php';

// If already logged in, redirect to dashboard
if (is_logged_in()) {
    redirect('backend/admin/dashboard.php');
}

$email = sanitize($_GET['email'] ?? $_POST['email'] ?? '');
$token = sanitize($_GET['token'] ?? $_POST['token'] ?? '');
$flash = get_flash_message();

// 1. Initial URL params validation
if (empty($email) || empty($token)) {
    session_start();
    set_flash_message('error', 'Invalid password reset request: Missing token or email identifier.');
    redirect('backend/auth/login.php');
}

$tokenKey = 'pwd_reset_' . md5($email);
$resetDataRaw = get_setting($tokenKey);

if (!$resetDataRaw) {
    session_start();
    set_flash_message('error', 'Invalid or expired password reset request.');
    redirect('backend/auth/login.php');
}

$resetData = json_decode($resetDataRaw, true);

// Verify token values and expiry (1 hour)
if ($resetData['token'] !== $token || time() > $resetData['expiry']) {
    session_start();
    set_flash_message('error', 'Reset token has expired or is invalid.');
    // Cleanup expired token
    global $pdo;
    $pdo->prepare("DELETE FROM settings WHERE key_name = ?")->execute([$tokenKey]);
    
    redirect('backend/auth/login.php');
}

// 2. Handle POST Request (Form Submission)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    init_secure_session();

    // Verify CSRF Token
    $csrfToken = $_POST[CSRF_KEY] ?? '';
    if (!verify_csrf_token($csrfToken)) {
        set_flash_message('error', 'Security Violation: Invalid validation token.');
        redirect('backend/auth/reset-password.php?email=' . urlencode($email) . '&token=' . $token);
    }

    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    // Passwords validation
    if (strlen($password) < 8) {
        set_flash_message('error', 'Password must be at least 8 characters long.');
        redirect('backend/auth/reset-password.php?email=' . urlencode($email) . '&token=' . $token);
    }

    if ($password !== $confirmPassword) {
        set_flash_message('error', 'Passwords do not match.');
        redirect('backend/auth/reset-password.php?email=' . urlencode($email) . '&token=' . $token);
    }

    try {
        // Hashing the new password securely
        $newPasswordHash = password_hash($password, PASSWORD_DEFAULT);

        // Update password in database
        global $pdo;
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->execute([$newPasswordHash, $resetData['user_id']]);

        // Cleanup token setting to prevent reuse
        $delStmt = $pdo->prepare("DELETE FROM settings WHERE key_name = ?");
        $delStmt->execute([$tokenKey]);

        // Log successful password reset
        log_activity('password_reset_success', 'Password successfully reset for user id: ' . $resetData['user_id']);

        set_flash_message('success', 'Your password has been reset successfully. You can now log in.');
        redirect('backend/auth/login.php');

    } catch (PDOException $e) {
        error_log("Failed updating password: " . $e->getMessage());
        set_flash_message('error', 'System database error during reset. Please retry.');
        redirect('backend/auth/reset-password.php?email=' . urlencode($email) . '&token=' . $token);
    }
}
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - Assam Reports Live CMS</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        if (localStorage.getItem('theme') === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    </script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="h-full transition-colors duration-300 bg-slate-50 text-slate-900 dark:bg-slate-900 dark:text-slate-100 flex flex-col justify-center py-12 sm:px-6 lg:px-8">
    
    <div class="sm:mx-auto sm:w-full sm:max-w-md">
        <h2 class="text-center text-3xl font-extrabold tracking-tight text-indigo-600 dark:text-indigo-400">
            Reset Password
        </h2>
        <p class="mt-2 text-center text-sm text-slate-600 dark:text-slate-400">
            Set your new credentials below
        </p>
    </div>

    <div class="mt-8 sm:mx-auto sm:w-full sm:max-w-md">
        <div class="bg-white py-8 px-4 border border-slate-200 dark:border-slate-800 dark:bg-slate-950 sm:rounded-xl sm:px-10 shadow-sm">
            
            <?php if ($flash): ?>
                <div class="mb-4 p-4 rounded-lg text-sm border <?php 
                    echo $flash['type'] === 'success' 
                        ? 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/20 dark:text-emerald-400 dark:border-emerald-900/30' 
                        : 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/20 dark:text-rose-400 dark:border-rose-900/30'; 
                    ?>">
                    <p class="font-medium"><?php echo esc($flash['message']); ?></p>
                </div>
            <?php endif; ?>

            <form class="space-y-6" action="reset-password.php" method="POST">
                <?php echo csrf_field(); ?>
                <!-- Pass along context params -->
                <input type="hidden" name="email" value="<?php echo esc($email); ?>">
                <input type="hidden" name="token" value="<?php echo esc($token); ?>">

                <div>
                    <label for="password" class="block text-sm font-medium text-slate-700 dark:text-slate-300">
                        New Password (min 8 chars)
                    </label>
                    <div class="mt-1">
                        <input id="password" name="password" type="password" required 
                            class="appearance-none block w-full px-3 py-2 border border-slate-300 dark:border-slate-800 rounded-lg shadow-sm bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm transition-all">
                    </div>
                </div>

                <div>
                    <label for="confirm_password" class="block text-sm font-medium text-slate-700 dark:text-slate-300">
                        Confirm New Password
                    </label>
                    <div class="mt-1">
                        <input id="confirm_password" name="confirm_password" type="password" required 
                            class="appearance-none block w-full px-3 py-2 border border-slate-300 dark:border-slate-800 rounded-lg shadow-sm bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm transition-all">
                    </div>
                </div>

                <div>
                    <button type="submit" 
                        class="w-full flex justify-center py-2.5 px-4 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 dark:focus:ring-offset-slate-950 transition-colors cursor-pointer">
                        Reset Password
                    </button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
