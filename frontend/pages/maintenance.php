<?php
/**
 * File: maintenance.php
 * Location: frontend/pages/maintenance.php
 * Purpose: Site-wide maintenance suspension screen.
 */

// Simple self-contained HTML layout preventing header loops
$siteName = get_setting('site_name') ?: 'Assam Reports Live';
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Maintenance - <?php echo esc($siteName); ?></title>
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
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="h-full transition-colors duration-300 bg-slate-50 text-slate-900 dark:bg-slate-900 dark:text-slate-100 flex flex-col justify-center py-12 px-6 sm:px-8">
    
    <div class="max-w-md mx-auto text-center space-y-6">
        <div class="p-5 inline-block rounded-full bg-amber-50 dark:bg-amber-950/20 text-amber-500 ring-4 ring-amber-100 dark:ring-amber-900/10">
            <i class="fa-solid fa-screwdriver-wrench text-5xl"></i>
        </div>
        
        <h1 class="text-3xl font-extrabold tracking-tight text-slate-900 dark:text-white"><?php echo esc($siteName); ?></h1>
        
        <div class="space-y-2">
            <h2 class="text-lg font-bold text-slate-700 dark:text-slate-350">Site Under Scheduled Updates</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                We are currently upgrading our database resources and deploying features. Our editorial desk will resume publishing shortly.
            </p>
        </div>

        <div class="border-t border-slate-200 dark:border-slate-800 pt-6 flex items-center justify-between text-xs text-slate-450 dark:text-slate-500">
            <span>Estimated downtime: &lt; 30 mins</span>
            <a href="<?php echo BASE_URL; ?>/backend/auth/login.php" class="hover:underline font-semibold text-indigo-600 dark:text-indigo-400">
                Staff Console <i class="fa-solid fa-chevron-right text-[8px]"></i>
            </a>
        </div>
    </div>
</body>
</html>
