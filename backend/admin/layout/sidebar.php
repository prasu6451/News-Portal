<?php
/**
 * File: sidebar.php
 * Location: backend/admin/layout/sidebar.php
 * Purpose: Admin panel navigation sidebar supporting responsive toggling, permission-filtered links, and submenu dropdowns.
 */

// Prevent direct access
if (count(get_included_files()) === 1) {
    http_response_code(403);
    exit("Direct access is forbidden.");
}

$currentPage = basename($_SERVER['SCRIPT_NAME']);

// Helper to determine if a menu item is active
function is_active($pages) {
    global $currentPage;
    if (is_array($pages)) {
        return in_array($currentPage, $pages) ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/40 dark:text-indigo-400 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-900 dark:hover:text-slate-200';
    }
    return ($currentPage === $pages) ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/40 dark:text-indigo-400 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-900 dark:hover:text-slate-200';
}
?>
<!-- Sidebar Container -->
<aside id="adminSidebar" class="fixed lg:static inset-y-0 left-0 z-50 w-64 -translate-x-full lg:translate-x-0 bg-white dark:bg-slate-950 border-r border-slate-200 dark:border-slate-800 flex flex-col h-full transition-all duration-300 shrink-0 shadow-lg lg:shadow-none">
    <!-- Brand / Title -->
    <div class="h-16 flex items-center justify-between px-6 border-b border-slate-200 dark:border-slate-800 shrink-0">
        <a href="<?php echo BASE_URL; ?>/backend/admin/dashboard.php" class="flex items-center gap-2 font-bold text-lg text-indigo-600 dark:text-indigo-400">
            <i class="fa-solid fa-square-rss text-xl"></i>
            <span class="truncate sidebar-text">ARL Portal</span>
        </a>
    </div>

    <!-- Navigation Links -->
    <nav class="flex-1 px-4 py-4 space-y-1 overflow-y-auto">
        
        <!-- Dashboard Link -->
        <a href="<?php echo BASE_URL; ?>/backend/admin/dashboard.php" class="flex items-center gap-3 px-3 py-2 text-sm rounded-lg transition-all <?php echo is_active('dashboard.php'); ?>">
            <i class="fa-solid fa-chart-line w-5 text-center text-base"></i>
            <span class="sidebar-text">Dashboard</span>
        </a>

        <!-- Category Link -->
        <?php if (has_permission('manage_categories')): ?>
        <a href="<?php echo BASE_URL; ?>/backend/admin/categories.php" class="flex items-center gap-3 px-3 py-2 text-sm rounded-lg transition-all <?php echo is_active('categories.php'); ?>">
            <i class="fa-solid fa-list w-5 text-center text-base"></i>
            <span class="sidebar-text">Categories</span>
        </a>
        <?php endif; ?>

        <!-- News Submenu (Collapsible Group) -->
        <div class="space-y-1">
            <button onclick="toggleSubmenu('newsSubmenu', 'newsArrow')" class="w-full flex items-center justify-between px-3 py-2 text-sm rounded-lg text-slate-600 hover:bg-slate-50 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-900 dark:hover:text-slate-200 transition-all focus:outline-none">
                <div class="flex items-center gap-3">
                    <i class="fa-solid fa-newspaper w-5 text-center text-base"></i>
                    <span class="sidebar-text">News Articles</span>
                </div>
                <i id="newsArrow" class="fa-solid fa-chevron-right text-[10px] transition-transform duration-200 <?php echo in_array($currentPage, ['news-manage.php', 'news-editor.php']) ? 'rotate-90' : ''; ?>"></i>
            </button>
            
            <div id="newsSubmenu" class="<?php echo in_array($currentPage, ['news-manage.php', 'news-editor.php']) ? '' : 'hidden'; ?> pl-8 space-y-1 transition-all">
                <a href="<?php echo BASE_URL; ?>/backend/admin/news-manage.php" class="flex items-center gap-2 px-3 py-1.5 text-xs rounded-lg transition-all <?php echo is_active('news-manage.php'); ?>">
                    Manage Articles
                </a>
                <a href="<?php echo BASE_URL; ?>/backend/admin/news-editor.php" class="flex items-center gap-2 px-3 py-1.5 text-xs rounded-lg transition-all <?php echo is_active('news-editor.php'); ?>">
                    Create Article
                </a>
            </div>
        </div>

        <!-- Comments Moderator -->
        <?php if (has_permission('moderate_comments')): ?>
        <a href="<?php echo BASE_URL; ?>/backend/admin/comments.php" class="flex items-center gap-3 px-3 py-2 text-sm rounded-lg transition-all <?php echo is_active('comments.php'); ?>">
            <i class="fa-regular fa-comments w-5 text-center text-base"></i>
            <span class="sidebar-text">Comments</span>
        </a>
        <?php endif; ?>

        <!-- Media Library Link -->
        <?php if (has_permission('manage_media')): ?>
        <a href="<?php echo BASE_URL; ?>/backend/admin/media.php" class="flex items-center gap-3 px-3 py-2 text-sm rounded-lg transition-all <?php echo is_active('media.php'); ?>">
            <i class="fa-regular fa-images w-5 text-center text-base"></i>
            <span class="sidebar-text">Media Manager</span>
        </a>
        <?php endif; ?>

        <!-- Settings Submenu -->
        <?php if (has_permission('manage_settings')): ?>
        <div class="space-y-1">
            <button onclick="toggleSubmenu('settingsSubmenu', 'settingsArrow')" class="w-full flex items-center justify-between px-3 py-2 text-sm rounded-lg text-slate-600 hover:bg-slate-50 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-900 dark:hover:text-slate-200 transition-all focus:outline-none">
                <div class="flex items-center gap-3">
                    <i class="fa-solid fa-gears w-5 text-center text-base"></i>
                    <span class="sidebar-text">Configurations</span>
                </div>
                <i id="settingsArrow" class="fa-solid fa-chevron-right text-[10px] transition-transform duration-200 <?php echo in_array($currentPage, ['settings.php']) ? 'rotate-90' : ''; ?>"></i>
            </button>
            
            <div id="settingsSubmenu" class="<?php echo in_array($currentPage, ['settings.php']) ? '' : 'hidden'; ?> pl-8 space-y-1 transition-all">
                <a href="<?php echo BASE_URL; ?>/backend/admin/settings.php" class="flex items-center gap-2 px-3 py-1.5 text-xs rounded-lg transition-all <?php echo is_active('settings.php'); ?>">
                    System Settings
                </a>
            </div>
        </div>
        <?php endif; ?>
        
    </nav>

    <!-- Sidebar footer profile stats -->
    <div class="p-4 border-t border-slate-200 dark:border-slate-800 shrink-0 bg-slate-50/50 dark:bg-slate-950/20">
        <div class="flex items-center gap-3">
            <div class="relative shrink-0">
                <img src="<?php echo UPLOAD_URL_USERS . esc($_SESSION['avatar']); ?>" class="h-9 w-9 rounded-full object-cover bg-slate-100">
                <span class="absolute bottom-0 right-0 block h-2.5 w-2.5 rounded-full bg-emerald-400 ring-2 ring-white dark:ring-slate-950"></span>
            </div>
            <div class="min-w-0 flex-1 sidebar-text">
                <p class="text-sm font-semibold truncate text-slate-800 dark:text-slate-200"><?php echo esc($_SESSION['username']); ?></p>
                <p class="text-xs text-slate-400 truncate"><?php echo esc($_SESSION['role_name']); ?></p>
            </div>
        </div>
    </div>
</aside>

<script>
    // Toggle submenus helper
    function toggleSubmenu(menuId, arrowId) {
        const submenu = document.getElementById(menuId);
        const arrow = document.getElementById(arrowId);
        if (submenu.classList.contains('hidden')) {
            submenu.classList.remove('hidden');
            arrow.classList.add('rotate-90');
        } else {
            submenu.classList.add('hidden');
            arrow.classList.remove('rotate-90');
        }
    }
</script>
