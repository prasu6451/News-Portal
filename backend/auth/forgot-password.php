<?php
/**
 * File: forgot-password.php
 * Location: backend/auth/forgot-password.php
 * Purpose: Request password recovery and generate secure verification tokens.
 */

require_once dirname(__DIR__) . '/includes/functions.php';

// If already logged in, redirect straight to dashboard
if (is_logged_in()) {
    redirect('backend/admin/dashboard.php');
}

$flash = get_flash_message();

// Handle recovery request submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    init_secure_session();

    // 1. Verify CSRF Token
    $csrfToken = $_POST[CSRF_KEY] ?? '';
    if (!verify_csrf_token($csrfToken)) {
        set_flash_message('error', 'Security Violation: Invalid validation token.');
        redirect('backend/auth/forgot-password.php');
    }

    $email = sanitize($_POST['email'] ?? '');

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        set_flash_message('error', 'Please enter a valid email address.');
        redirect('backend/auth/forgot-password.php');
    }

    try {
        // 2. Check if email exists
        $stmt = $pdo->prepare("SELECT id, username FROM users WHERE email = ? AND status = 'active' LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user) {
            // 3. Generate secure token
            $token = bin2hex(random_bytes(32));
            $expiry = time() + 3600; // 1 hour validity

            // Save reset data to settings table using key formatting: pwd_reset_md5(email)
            $tokenKey = 'pwd_reset_' . md5($email);
            $tokenVal = json_encode([
                'token' => $token,
                'expiry' => $expiry,
                'user_id' => $user['id']
            ]);

            update_setting($tokenKey, $tokenVal);

            // 4. Construct Reset Link
            $resetLink = BASE_URL . '/backend/auth/reset-password.php?email=' . urlencode($email) . '&token=' . $token;

            // Log action in audit trail
            log_activity('password_reset_request', 'Password reset requested for: ' . $email);

            // 5. Simulate sending mail (Log to file and show in local UI for developer ease)
            $logDir = BACKEND_PATH . '/logs';
            if (!is_dir($logDir)) {
                mkdir($logDir, 0755, true);
            }
            $mailLogFile = $logDir . '/mail.log';
            $logContent = "[" . date('Y-m-d H:i:s') . "] Password Reset for " . $email . " (" . $user['username'] . "). Link: " . $resetLink . "\n";
            file_put_contents($mailLogFile, $logContent, FILE_APPEND);

            // Developer Friendly Flash Notice
            set_flash_message('success', 'Simulated Link Generated! Recovery link written to logs. For testing, click here: <a href="' . esc($resetLink) . '" class="underline font-bold text-indigo-600 dark:text-indigo-400">Reset Password Link</a>');

        } else {
            // Avoid revealing if email exists or not (standard security practice)
            // But for ease of development/testing, we can present a general message
            set_flash_message('success', 'If the email matches an active account, password recovery details have been logged.');
        }

        redirect('backend/auth/forgot-password.php');

    } catch (PDOException $e) {
        error_log("Password reset query failed: " . $e->getMessage());
        set_flash_message('error', 'System database error during recovery. Please retry.');
        redirect('backend/auth/forgot-password.php');
    }
}
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recover Password - Assam Reports Live CMS</title>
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
            Forgot Password
        </h2>
        <p class="mt-2 text-center text-sm text-slate-600 dark:text-slate-400">
            Provide your email to generate a password recovery link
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
                    <p class="font-medium"><?php echo $flash['message']; // Permitted unescaped to allow link tag execution ?></p>
                </div>
            <?php endif; ?>

            <form class="space-y-6" action="forgot-password.php" method="POST">
                <?php echo csrf_field(); ?>

                <div>
                    <label for="email" class="block text-sm font-medium text-slate-700 dark:text-slate-300">
                        Email address
                    </label>
                    <div class="mt-1">
                        <input id="email" name="email" type="email" autocomplete="email" required 
                            class="appearance-none block w-full px-3 py-2 border border-slate-300 dark:border-slate-800 rounded-lg shadow-sm placeholder-slate-400 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm transition-all">
                    </div>
                </div>

                <div>
                    <button type="submit" 
                        class="w-full flex justify-center py-2.5 px-4 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 dark:focus:ring-offset-slate-950 transition-colors cursor-pointer">
                        Send Recovery Link
                    </button>
                </div>
            </form>

            <div class="mt-6 flex items-center justify-center">
                <a href="login.php" class="text-sm font-medium text-indigo-600 hover:text-indigo-500 dark:text-indigo-400 dark:hover:text-indigo-300 transition-colors">
                    Back to Sign In
                </a>
            </div>
        </div>
    </div>
</body>
</html>
