<?php
/**
 * File: pages-dynamic.php
 * Location: frontend/pages/pages-dynamic.php
 * Purpose: Render custom pages (About, Privacy, Terms, FAQ) dynamically from the database.
 */

require_once dirname(dirname(dirname(__FILE__))) . '/backend/includes/functions.php';

$slug = isset($_GET['slug']) ? sanitize($_GET['slug']) : '';

if (empty($slug)) {
    http_response_code(404);
    include dirname(__FILE__) . '/404.php';
    exit();
}

try {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM pages WHERE slug = ? AND status = 'published' LIMIT 1");
    $stmt->execute([$slug]);
    $pageRecord = $stmt->fetch();

    if (!$pageRecord) {
        http_response_code(404);
        include dirname(__FILE__) . '/404.php';
        exit();
    }

    // Set SEO variables
    $pageTitle = $pageRecord['meta_title'] ?: $pageRecord['title'];
    $pageDescription = $pageRecord['meta_description'] ?: strip_tags(substr($pageRecord['content'], 0, 150));

} catch (PDOException $e) {
    error_log("Dynamic page query failure: " . $e->getMessage());
    die("Database access failure. Please verify database integrity.");
}

// Include Header
require_once dirname(dirname(__FILE__)) . '/includes/header.php';
?>

<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <!-- Breadcrumbs -->
    <nav class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400 mb-6 font-medium">
        <a href="<?php echo BASE_URL; ?>" class="hover:text-indigo-600">Home</a>
        <i class="fa-solid fa-chevron-right text-[8px]"></i>
        <span class="text-slate-800 dark:text-slate-200"><?php echo esc($pageRecord['title']); ?></span>
    </nav>

    <!-- Page Content Article -->
    <article class="bg-white dark:bg-slate-900 border border-transparent space-y-6">
        <header class="border-b border-slate-100 dark:border-slate-850 pb-6">
            <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight text-slate-900 dark:text-white leading-tight">
                <?php echo esc($pageRecord['title']); ?>
            </h1>
            <p class="text-[10px] text-slate-400 mt-2">Last updated: <?php echo date('d M Y', strtotime($pageRecord['updated_at'] ?: $pageRecord['created_at'])); ?></p>
        </header>

        <!-- Main Body -->
        <div class="prose dark:prose-invert max-w-none text-slate-800 dark:text-slate-200 text-sm leading-relaxed space-y-4">
            <?php echo $pageRecord['content']; // Standard HTML page content compiled inside CMS editor ?>
        </div>
    </article>
</div>

<?php require_once dirname(dirname(__FILE__)) . '/includes/footer.php'; ?>
