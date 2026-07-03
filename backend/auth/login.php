<?php
/**
 * File: login.php
 * Location: backend/auth/login.php
 * Purpose: Secure login form interface supporting dark/light mode, remember me, and CSRF protection.
 */

require_once dirname(__DIR__) . '/includes/functions.php';

// If already logged in, redirect straight to dashboard
if (is_logged_in()) {
    redirect('backend/admin/dashboard.php');
}

$flash = get_flash_message();
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Assam Reports Live CMS</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        // Apply theme early to prevent flash of light screen
        if (localStorage.getItem('theme') === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    </script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
        body {
            font-family: 'Inter', sans-serif;
        }
    </style>
</head>
<body class="h-full transition-colors duration-300 bg-slate-50 text-slate-900 dark:bg-slate-900 dark:text-slate-100 flex flex-col justify-center py-12 sm:px-6 lg:px-8">
    
    <!-- Top Right Theme Toggle -->
    <div class="absolute top-4 right-4">
        <button id="themeToggle" class="p-2.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-500 dark:border-slate-800 dark:bg-slate-950 dark:hover:bg-slate-900 dark:text-slate-400 focus:outline-none transition-all">
            <!-- Light icon -->
            <svg id="themeToggleLightIcon" class="hidden w-5 h-5" fill="currentColor" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg"><path d="M10 2a1 1 0 011 1v1a1 1 0 11-2 0V3a1 1 0 011-1zm4 8a4 4 0 11-8 0 4 4 0 018 0zm-.464 4.95l.707.707a1 1 0 001.414-1.414l-.707-.707a1 1 0 00-1.414 1.414zm2.12-10.607a1 1 0 010 1.414l-.706.707a1 1 0 11-1.414-1.414l.707-.707a1 1 0 011.414 0zM17 11a1 1 0 100-2h-1a1 1 0 100 2h1zm-7 4a1 1 0 011 1v1a1 1 0 11-2 0v-1a1 1 0 011-1zM5.05 6.464A1 1 0 106.46 5.05l-.707-.707a1 1 0 00-1.414 1.414l.707.707zm1.414 8.486l-.707.707a1 1 0 01-1.414-1.414l.707-.707a1 1 0 011.414 1.414zM4 11a1 1 0 100-2H3a1 1 0 100 2h1z" fill-rule="evenodd" clip-rule="evenodd"></path></svg>
            <!-- Dark icon -->
            <svg id="themeToggleDarkIcon" class="hidden w-5 h-5" fill="currentColor" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg"><path d="M17.293 13.293A8 8 0 016.707 2.707a8.001 8.001 0 1010.586 10.586z"></path></svg>
        </button>
    </div>

    <div class="sm:mx-auto sm:w-full sm:max-w-md">
        <!-- Site Logo placeholder / text -->
        <h2 class="text-center text-3xl font-extrabold tracking-tight text-indigo-600 dark:text-indigo-400">
            Assam Reports Live
        </h2>
        <p class="mt-2 text-center text-sm text-slate-600 dark:text-slate-400">
            Sign in to access your CMS Dashboard
        </p>
    </div>

    <div class="mt-8 sm:mx-auto sm:w-full sm:max-w-md">
        <div class="bg-white py-8 px-4 border border-slate-200 dark:border-slate-800 dark:bg-slate-950 sm:rounded-xl sm:px-10 shadow-sm">
            
            <!-- System Notifications -->
            <?php if ($flash): ?>
                <div class="mb-4 p-4 rounded-lg text-sm border <?php 
                    echo $flash['type'] === 'success' 
                        ? 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/20 dark:text-emerald-400 dark:border-emerald-900/30' 
                        : ($flash['type'] === 'warning' 
                            ? 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/20 dark:text-amber-400 dark:border-amber-900/30'
                            : 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/20 dark:text-rose-400 dark:border-rose-900/30'); 
                    ?>">
                    <p class="font-medium"><?php echo esc($flash['message']); ?></p>
                </div>
            <?php endif; ?>

            <!-- Login Form -->
            <form class="space-y-6" action="login_action.php" method="POST">
                <!-- CSRF Token -->
                <?php echo csrf_field(); ?>

                <div>
                    <label for="identity" class="block text-sm font-medium text-slate-700 dark:text-slate-300">
                        Username or Email address
                    </label>
                    <div class="mt-1">
                        <input id="identity" name="identity" type="text" autocomplete="username" required 
                            class="appearance-none block w-full px-3 py-2 border border-slate-300 dark:border-slate-800 rounded-lg shadow-sm placeholder-slate-400 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm transition-all">
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between">
                        <label for="password" class="block text-sm font-medium text-slate-700 dark:text-slate-300">
                            Password
                        </label>
                        <div class="text-sm">
                            <a href="forgot-password.php" class="font-medium text-indigo-600 hover:text-indigo-500 dark:text-indigo-400 dark:hover:text-indigo-300 transition-colors">
                                Forgot password?
                            </a>
                        </div>
                    </div>
                    <div class="mt-1">
                        <input id="password" name="password" type="password" autocomplete="current-password" required 
                            class="appearance-none block w-full px-3 py-2 border border-slate-300 dark:border-slate-800 rounded-lg shadow-sm placeholder-slate-400 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm transition-all">
                    </div>
                </div>

                <div class="flex items-center justify-between">
                    <div class="flex items-center">
                        <input id="remember_me" name="remember_me" type="checkbox" 
                            class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-slate-300 dark:border-slate-800 rounded bg-white dark:bg-slate-900">
                        <label for="remember_me" class="ml-2 block text-sm text-slate-900 dark:text-slate-300 select-none">
                            Remember me
                        </label>
                    </div>
                </div>

                <div>
                    <button type="submit" 
                        class="w-full flex justify-center py-2.5 px-4 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 dark:focus:ring-offset-slate-950 transition-colors cursor-pointer">
                        Sign in
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Theme management logic -->
    <script>
        const themeToggleDarkIcon = document.getElementById('themeToggleDarkIcon');
        const themeToggleLightIcon = document.getElementById('themeToggleLightIcon');

        // Toggle state icon setup
        if (document.documentElement.classList.contains('dark')) {
            themeToggleLightIcon.classList.remove('hidden');
        } else {
            themeToggleDarkIcon.classList.remove('hidden');
        }

        const themeToggleBtn = document.getElementById('themeToggle');

        themeToggleBtn.addEventListener('click', function() {
            // toggle icons
            themeToggleDarkIcon.classList.toggle('hidden');
            themeToggleLightIcon.classList.toggle('hidden');

            // toggle dark class
            if (document.documentElement.classList.contains('dark')) {
                document.documentElement.classList.remove('dark');
                localStorage.setItem('theme', 'light');
            } else {
                document.documentElement.classList.add('dark');
                localStorage.setItem('theme', 'dark');
            }
        });
    </script>
</body>
</html>
