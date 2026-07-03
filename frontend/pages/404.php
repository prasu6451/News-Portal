<?php
/**
 * File: 404.php
 * Location: frontend/pages/404.php
 * Purpose: Custom 404 Not Found error template.
 */

require_once dirname(dirname(dirname(__FILE__))) . '/backend/includes/functions.php';

$pageTitle = 'Page Not Found';
require_once dirname(dirname(__FILE__)) . '/includes/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-20 flex flex-col items-center justify-center text-center">
    <div class="p-4 rounded-full bg-indigo-50 dark:bg-indigo-950/40 text-indigo-500 mb-6">
        <i class="fa-solid fa-triangle-exclamation text-5xl"></i>
    </div>
    
    <h1 class="text-4xl font-extrabold tracking-tight text-slate-900 dark:text-white mb-2">404 - Report Not Found</h1>
    <p class="text-sm text-slate-500 dark:text-slate-400 max-w-md mb-8 leading-relaxed">
        The news article, category listing, or dynamic content page you are trying to access has been archived, moved, or does not exist.
    </p>

    <div class="flex flex-wrap items-center justify-center gap-4">
        <a href="<?php echo BASE_URL; ?>" class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-lg shadow-sm transition-colors">
            Return to Homepage
        </a>
        <a href="<?php echo BASE_URL; ?>/search" class="px-5 py-2.5 border border-slate-200 dark:border-slate-800 text-xs font-semibold rounded-lg hover:bg-slate-50 dark:hover:bg-slate-900 text-slate-700 dark:text-slate-350 transition-colors">
            Search Archives
        </a>
    </div>
</div>

<?php require_once dirname(dirname(__FILE__)) . '/includes/footer.php'; ?>
