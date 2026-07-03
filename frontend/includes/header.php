<?php
/**
 * File: header.php
 * Location: frontend/includes/header.php
 * Purpose: Frontend main header with navigation menus, breaking news tickers, search inputs, and dark/light modes.
 */

require_once dirname(dirname(dirname(__FILE__))) . '/backend/includes/functions.php';

// Initiate secure session
init_secure_session();

// Fetch general configuration settings
$siteName = get_setting('site_name') ?: 'Assam Reports Live';
$siteTagline = get_setting('site_tagline') ?: 'Factual and Prompt Reports Live';
$siteDescription = get_setting('site_description') ?: 'Get the latest breaking regional and national updates.';
$fbUrl = get_setting('facebook_url');
$twUrl = get_setting('twitter_url');
$igUrl = get_setting('instagram_url');
$ytUrl = get_setting('youtube_url');

// Query dynamic header menus
try {
    $menuStmt = $pdo->query("SELECT * FROM menus ORDER BY sort_order ASC");
    $headerMenus = $menuStmt->fetchAll();
} catch (PDOException $e) {
    error_log("Failed to fetch menus: " . $e->getMessage());
    $headerMenus = [];
}

// Query active breaking news ticker
$activeTicker = null;
try {
    $tickerStmt = $pdo->query("
        SELECT b.title, n.id, n.slug, n.publish_date, n.created_at 
        FROM breaking_news b 
        LEFT JOIN news n ON b.news_id = n.id 
        WHERE b.status = 'active' AND (NOW() BETWEEN b.start_time AND b.end_time) 
        ORDER BY b.created_at DESC LIMIT 1
    ");
    $activeTicker = $tickerStmt->fetch();
} catch (PDOException $e) {
    error_log("Failed to fetch breaking news: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Dynamic SEO Meta Tags -->
    <title><?php echo isset($pageTitle) ? esc($pageTitle) . ' | ' . esc($siteName) : esc($siteName) . ' - ' . esc($siteTagline); ?></title>
    <meta name="description" content="<?php echo isset($pageDescription) ? esc($pageDescription) : esc($siteDescription); ?>">
    
    <!-- OpenGraph (Facebook / WhatsApp) -->
    <meta property="og:title" content="<?php echo isset($pageTitle) ? esc($pageTitle) : esc($siteName); ?>">
    <meta property="og:description" content="<?php echo isset($pageDescription) ? esc($pageDescription) : esc($siteDescription); ?>">
    <meta property="og:type" content="<?php echo isset($pageType) ? esc($pageType) : 'website'; ?>">
    <meta property="og:url" content="<?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://" . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']; ?>">
    <meta property="og:image" content="<?php echo isset($pageImage) ? esc($pageImage) : BASE_URL . '/frontend/assets/images/og-default.png'; ?>">
    
    <!-- Twitter Cards -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?php echo isset($pageTitle) ? esc($pageTitle) : esc($siteName); ?>">
    <meta name="twitter:description" content="<?php echo isset($pageDescription) ? esc($pageDescription) : esc($siteDescription); ?>">
    <meta name="twitter:image" content="<?php echo isset($pageImage) ? esc($pageImage) : BASE_URL . '/frontend/assets/images/og-default.png'; ?>">

    <!-- Schema.org Article Meta tags if relevant -->
    <?php if (isset($schemaMarkup)): ?>
        <?php echo $schemaMarkup; ?>
    <?php endif; ?>

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        brand: {
                            50: '#f5f3ff',
                            100: '#ede9fe',
                            500: '#6366f1', // Indigo Accent
                            600: '#4f46e5',
                            700: '#4338ca',
                        }
                    }
                }
            }
        }
        // Early execution to prevent layout shifts
        if (localStorage.getItem('theme') === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    </script>

    <!-- Custom Fonts & FontAwesome -->
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Playfair+Display:ital,wght@0,400;0,600;0,700;1,400&display=swap');
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        h1, h2, h3, .serif-font { font-family: 'Playfair Display', serif; }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-white text-slate-900 dark:bg-slate-900 dark:text-slate-100 transition-colors duration-200 min-h-screen flex flex-col">

    <!-- 1. Breaking News Ticker -->
    <?php if ($activeTicker): ?>
        <div class="bg-indigo-600 text-white text-xs py-2 px-4 shadow-sm border-b border-indigo-700 select-none">
            <div class="max-w-7xl mx-auto flex items-center gap-3">
                <span class="bg-red-500 text-[10px] font-extrabold uppercase px-2 py-0.5 rounded tracking-wider shrink-0 animate-pulse">Breaking News</span>
                <p class="truncate flex-1">
                    <?php if (isset($activeTicker['id']) && $activeTicker['id'] > 0): ?>
                        <a href="<?php echo get_news_url($activeTicker); ?>" class="hover:underline"><?php echo esc($activeTicker['title']); ?></a>
                    <?php else: ?>
                        <?php echo esc($activeTicker['title']); ?>
                    <?php endif; ?>
                </p>
            </div>
        </div>
    <?php endif; ?>

    <!-- 2. Utility Top Navigation -->
    <div class="bg-slate-50 dark:bg-slate-950 border-b border-slate-200 dark:border-slate-800 text-slate-500 dark:text-slate-400 text-xs py-2 px-4 hidden sm:block">
        <div class="max-w-7xl mx-auto flex justify-between items-center">
            <div class="flex items-center gap-2">
                <i class="fa-regular fa-calendar-days text-indigo-500"></i>
                <span><?php echo date('l, d F Y'); ?></span>
            </div>
            
            <div class="flex items-center gap-4">
                <!-- Social Profiles Links -->
                <div class="flex items-center gap-3 border-r border-slate-200 dark:border-slate-800 pr-4">
                    <?php if ($fbUrl): ?><a href="<?php echo esc($fbUrl); ?>" target="_blank" class="hover:text-indigo-500 transition-colors"><i class="fa-brands fa-facebook"></i></a><?php endif; ?>
                    <?php if ($twUrl): ?><a href="<?php echo esc($twUrl); ?>" target="_blank" class="hover:text-indigo-500 transition-colors"><i class="fa-brands fa-twitter"></i></a><?php endif; ?>
                    <?php if ($igUrl): ?><a href="<?php echo esc($igUrl); ?>" target="_blank" class="hover:text-indigo-500 transition-colors"><i class="fa-brands fa-instagram"></i></a><?php endif; ?>
                    <?php if ($ytUrl): ?><a href="<?php echo esc($ytUrl); ?>" target="_blank" class="hover:text-indigo-500 transition-colors"><i class="fa-brands fa-youtube"></i></a><?php endif; ?>
                </div>

                <!-- Admin Link -->
                <?php if (is_logged_in()): ?>
                    <a href="<?php echo BASE_URL; ?>/backend/admin/dashboard.php" class="font-semibold text-indigo-600 dark:text-indigo-400 hover:underline">
                        <i class="fa-solid fa-gauge mr-1"></i> Dashboard
                    </a>
                <?php else: ?>
                    <a href="<?php echo BASE_URL; ?>/backend/auth/login.php" class="hover:text-indigo-500 transition-colors">
                        <i class="fa-solid fa-lock mr-1"></i> Staff Login
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- 3. Primary Header Bar -->
    <header class="bg-white dark:bg-slate-900 border-b border-slate-200 dark:border-slate-800 sticky top-0 z-40 shadow-sm shrink-0">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 sm:h-20 flex items-center justify-between gap-4">
            
            <!-- Site Brand Logo -->
            <a href="<?php echo BASE_URL; ?>" class="flex items-center gap-2">
                <span class="text-xl sm:text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">
                    <span class="text-indigo-600 dark:text-indigo-400">Assam</span> Reports Live
                </span>
            </a>

            <!-- Desktop Primary Menus Navigation Links -->
            <nav class="hidden lg:flex items-center gap-6">
                <?php foreach ($headerMenus as $menu): ?>
                    <!-- Dynamically build internal or external URL paths -->
                    <?php 
                        $menuLink = $menu['link'];
                        if (strpos($menuLink, 'index.php') === 0) {
                            $menuLink = BASE_URL;
                        } elseif (strpos($menuLink, 'category.php?slug=') === 0) {
                            $catSlug = str_replace('category.php?slug=', '', $menuLink);
                            $menuLink = BASE_URL . '/category/' . $catSlug;
                        } elseif (strpos($menuLink, 'page.php?slug=') === 0) {
                            $pageSlug = str_replace('page.php?slug=', '', $menuLink);
                            $menuLink = BASE_URL . '/' . $pageSlug;
                        } elseif (strpos($menuLink, 'contact.php') === 0) {
                            $menuLink = BASE_URL . '/contact';
                        }
                    ?>
                    <a href="<?php echo esc($menuLink); ?>" class="text-sm font-semibold text-slate-600 dark:text-slate-300 hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors">
                        <?php echo esc($menu['title']); ?>
                    </a>
                <?php endforeach; ?>
            </nav>

            <!-- Right Controls -->
            <div class="flex items-center gap-2 sm:gap-4">
                
                <!-- Search Icon trigger (Redirects to search page) -->
                <form action="<?php echo BASE_URL; ?>/search" method="GET" class="hidden md:block relative">
                    <input type="text" name="q" placeholder="Live search..." 
                        class="pl-3 pr-8 py-1.5 w-40 lg:w-48 bg-slate-100 hover:bg-slate-200/60 dark:bg-slate-800 dark:hover:bg-slate-700/60 text-slate-800 dark:text-slate-200 text-xs rounded-full border border-transparent focus:outline-none focus:w-60 focus:bg-white focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition-all duration-300">
                    <button type="submit" class="absolute right-2.5 top-2 text-slate-400 dark:text-slate-500">
                        <i class="fa-solid fa-magnifying-glass text-xs"></i>
                    </button>
                </form>

                <!-- Light/Dark Mode Switch Button -->
                <button id="frontendThemeToggle" class="p-2.5 rounded-full border border-slate-200 bg-white hover:bg-slate-50 text-slate-500 dark:border-slate-800 dark:bg-slate-950 dark:hover:bg-slate-900 dark:text-slate-400 focus:outline-none transition-colors">
                    <i id="feSunIcon" class="fa-solid fa-sun hidden"></i>
                    <i id="feMoonIcon" class="fa-solid fa-moon hidden"></i>
                </button>

                <!-- Mobile Menu sandwich Trigger Button -->
                <button id="mobileMenuBtn" class="lg:hidden p-2 rounded-lg text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 focus:outline-none transition-colors">
                    <i class="fa-solid fa-bars text-lg"></i>
                </button>
            </div>
        </div>

        <!-- Mobile Dynamic Drawer Menu (Hidden by default) -->
        <div id="mobileMenuDrawer" class="hidden lg:hidden border-t border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-950 px-4 py-3 space-y-2 max-h-[80vh] overflow-y-auto">
            <form action="<?php echo BASE_URL; ?>/search" method="GET" class="relative py-2">
                <input type="text" name="q" placeholder="Type and hit search..." 
                    class="w-full pl-3 pr-8 py-2 bg-slate-100 dark:bg-slate-800 text-slate-800 dark:text-slate-200 text-xs rounded-lg border border-transparent focus:outline-none focus:bg-white focus:border-indigo-500">
                <button type="submit" class="absolute right-2.5 top-4 text-slate-400">
                    <i class="fa-solid fa-magnifying-glass text-xs"></i>
                </button>
            </form>
            
            <?php foreach ($headerMenus as $menu): ?>
                <?php 
                    $menuLink = $menu['link'];
                    if (strpos($menuLink, 'index.php') === 0) {
                        $menuLink = BASE_URL;
                    } elseif (strpos($menuLink, 'category.php?slug=') === 0) {
                        $catSlug = str_replace('category.php?slug=', '', $menuLink);
                        $menuLink = BASE_URL . '/category/' . $catSlug;
                    } elseif (strpos($menuLink, 'page.php?slug=') === 0) {
                        $pageSlug = str_replace('page.php?slug=', '', $menuLink);
                        $menuLink = BASE_URL . '/' . $pageSlug;
                    } elseif (strpos($menuLink, 'contact.php') === 0) {
                        $menuLink = BASE_URL . '/contact';
                    }
                ?>
                <a href="<?php echo esc($menuLink); ?>" class="block py-2 text-sm font-semibold text-slate-600 hover:text-indigo-600 dark:text-slate-300 dark:hover:text-indigo-400">
                    <?php echo esc($menu['title']); ?>
                </a>
            <?php endforeach; ?>
            
            <div class="border-t border-slate-200 dark:border-slate-800 pt-2 flex items-center justify-between">
                <span class="text-xs text-slate-400">Visitor tools</span>
                <?php if (is_logged_in()): ?>
                    <a href="<?php echo BASE_URL; ?>/backend/admin/dashboard.php" class="text-xs font-bold text-indigo-600 dark:text-indigo-400">Dashboard <i class="fa-solid fa-arrow-right"></i></a>
                <?php else: ?>
                    <a href="<?php echo BASE_URL; ?>/backend/auth/login.php" class="text-xs text-slate-500 hover:text-indigo-500">Staff Portal</a>
                <?php endif; ?>
            </div>
        </div>
    </header>
    
    <!-- Spacer/Container for main view -->
    <main class="flex-grow">
