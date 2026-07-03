<?php
/**
 * File: header.php
 * Location: backend/admin/layout/header.php
 * Purpose: Global administration panel header with security locks, navigation elements, theme toggles, and notification dropdowns.
 */

// Include auth middleware to lock admin panel
require_once dirname(dirname(dirname(__FILE__))) . '/middleware/auth_middleware.php';

// Require minimum permissions for backend access
require_auth();

// Verify role has dashboard privileges (Super Admin, Admin, Editor, Reporter, Author)
$allowedRoles = ['Super Admin', 'Admin', 'Editor', 'Reporter', 'Author'];
if (!in_array($_SESSION['role_name'], $allowedRoles)) {
    set_flash_message('error', 'Access Denied: You do not have permissions to access the management interface.');
    redirect(''); // Redirect to frontend home
}

// Fetch flash message
$adminFlash = get_flash_message();
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CMS Dashboard - Assam Reports Live</title>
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
                            200: '#ddd6fe',
                            300: '#c084fc',
                            400: '#a855f7',
                            500: '#6366f1', // Indigo Accent
                            600: '#4f46e5',
                            700: '#4338ca',
                            800: '#3730a3',
                            900: '#312e81',
                        }
                    }
                }
            }
        }
        // Force initial storage check
        if (localStorage.getItem('theme') === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    </script>
    <!-- Custom styling & Fonts -->
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
        body {
            font-family: 'Inter', sans-serif;
            letter-spacing: -0.011em;
        }
        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        ::-webkit-scrollbar-track {
            background: transparent;
        }
        ::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 4px;
        }
        .dark ::-webkit-scrollbar-thumb {
            background: #334155;
        }
    </style>
    <!-- FontAwesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Chart.js for statistics -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="h-full bg-slate-50 text-slate-800 dark:bg-slate-900 dark:text-slate-100 transition-colors duration-200">
    <div class="flex h-full overflow-hidden">
        
        <!-- Sidebar Navigation Include (Generated in next steps) -->
        <?php include_once __DIR__ . '/sidebar.php'; ?>

        <!-- Main Content Area -->
        <div class="flex-1 flex flex-col min-w-0 overflow-y-auto" id="mainContentContainer">
            
            <!-- Top Navigation Bar -->
            <header class="flex items-center justify-between px-6 py-4 bg-white dark:bg-slate-950 border-b border-slate-200 dark:border-slate-800 shrink-0 sticky top-0 z-40">
                <div class="flex items-center gap-4">
                    <!-- Collapsible Sidebar Toggle -->
                    <button id="sidebarToggle" class="p-1.5 rounded-md text-slate-500 hover:bg-slate-100 hover:text-slate-700 dark:text-slate-400 dark:hover:bg-slate-900 dark:hover:text-slate-300 focus:outline-none transition-colors">
                        <i class="fa-solid fa-bars text-lg"></i>
                    </button>
                    
                    <!-- Quick Breadcrumb -->
                    <div class="hidden sm:flex items-center gap-2 text-sm text-slate-500 dark:text-slate-400">
                        <span class="font-medium text-slate-700 dark:text-slate-300">Admin</span>
                        <i class="fa-solid fa-chevron-right text-[10px]"></i>
                        <span id="breadcrumbCurrentPage">Dashboard</span>
                    </div>
                </div>

                <div class="flex items-center gap-4">
                    <!-- Live theme toggle -->
                    <button id="adminThemeToggle" class="p-2 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-500 dark:border-slate-800 dark:bg-slate-950 dark:hover:bg-slate-900 dark:text-slate-400 focus:outline-none transition-colors">
                        <i id="sunIcon" class="fa-solid fa-sun hidden"></i>
                        <i id="moonIcon" class="fa-solid fa-moon hidden"></i>
                    </button>

                    <!-- Notifications Dropdown -->
                    <div class="relative">
                        <button id="notificationsDropdownBtn" class="p-2 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-500 dark:border-slate-800 dark:bg-slate-950 dark:hover:bg-slate-900 dark:text-slate-400 focus:outline-none transition-colors">
                            <span class="relative inline-block">
                                <i class="fa-regular fa-bell"></i>
                                <span class="absolute top-0 right-0 block h-1.5 w-1.5 rounded-full bg-indigo-500 ring-2 ring-white dark:ring-slate-950"></span>
                            </span>
                        </button>
                        <!-- Notifications Menu (Hidden by default) -->
                        <div id="notificationsMenu" class="hidden absolute right-0 mt-2 w-80 bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-lg shadow-lg py-2 z-50">
                            <div class="px-4 py-2 border-b border-slate-200 dark:border-slate-800 flex justify-between items-center">
                                <span class="font-semibold text-xs text-slate-600 dark:text-slate-400">Notifications</span>
                                <a href="#" class="text-[10px] text-indigo-600 dark:text-indigo-400 hover:underline">Clear All</a>
                            </div>
                            <div class="max-h-60 overflow-y-auto">
                                <div class="px-4 py-3 hover:bg-slate-50 dark:hover:bg-slate-900 border-b border-slate-100 dark:border-slate-900 transition-colors">
                                    <p class="text-xs text-slate-800 dark:text-slate-200 font-medium">New visitor registered from Guwahati.</p>
                                    <span class="text-[10px] text-slate-400">Just now</span>
                                </div>
                                <div class="px-4 py-3 hover:bg-slate-50 dark:hover:bg-slate-900 border-b border-slate-100 dark:border-slate-900 transition-colors">
                                    <p class="text-xs text-slate-800 dark:text-slate-200">Comment submitted on article "Election Updates".</p>
                                    <span class="text-[10px] text-slate-400">10 mins ago</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Divider -->
                    <div class="h-6 w-px bg-slate-200 dark:bg-slate-800"></div>

                    <!-- User Profile Dropdown -->
                    <div class="relative">
                        <button id="userProfileBtn" class="flex items-center gap-2 text-sm focus:outline-none">
                            <img src="<?php echo UPLOAD_URL_USERS . esc($_SESSION['avatar']); ?>" alt="User Avatar" class="h-8 w-8 rounded-full object-cover border border-slate-200 dark:border-slate-800 bg-slate-100">
                            <span class="hidden md:block font-medium text-slate-700 dark:text-slate-300"><?php echo esc($_SESSION['username']); ?></span>
                            <i class="fa-solid fa-chevron-down text-[10px] text-slate-400 hidden md:block"></i>
                        </button>
                        
                        <!-- Dropdown Menu -->
                        <div id="userProfileMenu" class="hidden absolute right-0 mt-2 w-48 bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-lg shadow-lg py-1 z-50">
                            <div class="px-4 py-2 border-b border-slate-200 dark:border-slate-800">
                                <p class="text-xs text-slate-400">Signed in as</p>
                                <p class="text-sm font-semibold truncate text-slate-800 dark:text-slate-200"><?php echo esc($_SESSION['email']); ?></p>
                                <span class="inline-block mt-1 px-1.5 py-0.5 text-[10px] font-medium bg-indigo-50 text-indigo-700 dark:bg-indigo-950/40 dark:text-indigo-400 rounded"><?php echo esc($_SESSION['role_name']); ?></span>
                            </div>
                            
                            <a href="<?php echo BASE_URL; ?>" target="_blank" class="block px-4 py-2 text-xs text-slate-700 hover:bg-slate-50 dark:text-slate-300 dark:hover:bg-slate-900 transition-colors">
                                <i class="fa-solid fa-globe mr-2 text-slate-400"></i> View Website
                            </a>
                            <a href="<?php echo BASE_URL; ?>/backend/admin/settings.php" class="block px-4 py-2 text-xs text-slate-700 hover:bg-slate-50 dark:text-slate-300 dark:hover:bg-slate-900 transition-colors">
                                <i class="fa-solid fa-gear mr-2 text-slate-400"></i> Settings
                            </a>
                            
                            <div class="border-t border-slate-200 dark:border-slate-800 my-1"></div>
                            
                            <a href="<?php echo BASE_URL; ?>/backend/auth/logout.php" class="block px-4 py-2 text-xs text-rose-600 hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-950/20 transition-colors">
                                <i class="fa-solid fa-arrow-right-from-bracket mr-2 text-rose-400"></i> Sign Out
                            </a>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Inner Page Content container -->
            <main class="flex-1 p-6 relative">
                
                <!-- Page Notification banners -->
                <?php if ($adminFlash): ?>
                    <div id="adminFlashBanner" class="mb-6 p-4 rounded-lg text-sm border flex items-center justify-between <?php 
                        echo $adminFlash['type'] === 'success' 
                            ? 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/20 dark:text-emerald-400 dark:border-emerald-900/30' 
                            : 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/20 dark:text-rose-400 dark:border-rose-900/30'; 
                        ?>">
                        <div class="flex items-center gap-2">
                            <i class="fa-solid <?php echo $adminFlash['type'] === 'success' ? 'fa-circle-check text-emerald-500' : 'fa-circle-exclamation text-rose-500'; ?>"></i>
                            <p class="font-medium"><?php echo esc($adminFlash['message']); ?></p>
                        </div>
                        <button onclick="document.getElementById('adminFlashBanner').remove()" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 focus:outline-none">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>
                <?php endif; ?>
