<?php
/**
 * File: tag.php
 * Location: frontend/pages/tag.php
 * Purpose: News listing page filtered by tag identifiers with pagination support.
 */

require_once dirname(dirname(dirname(__FILE__))) . '/backend/includes/functions.php';

$slug = isset($_GET['slug']) ? sanitize($_GET['slug']) : '';

if (empty($slug)) {
    http_response_code(404);
    include dirname(__FILE__) . '/404.php';
    exit();
}

try {
    // 1. Fetch tag metadata
    $tagStmt = $pdo->prepare("SELECT * FROM tags WHERE slug = ? LIMIT 1");
    $tagStmt->execute([$slug]);
    $tag = $tagStmt->fetch();

    if (!$tag) {
        http_response_code(404);
        include dirname(__FILE__) . '/404.php';
        exit();
    }

    // Pagination Parameters
    $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
    $limit = (int)get_setting('items_per_page') ?: 10;
    $offset = ($page - 1) * $limit;

    // 2. Count total articles matching tag
    $countStmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM news n
        JOIN news_tags nt ON n.id = nt.news_id
        WHERE nt.tag_id = ? AND n.status = 'published'
    ");
    $countStmt->execute([$tag['id']]);
    $totalArticles = $countStmt->fetchColumn() ?: 0;
    $totalPages = ceil($totalArticles / $limit);

    // 3. Fetch articles matching tag
    $newsStmt = $pdo->prepare("
        SELECT n.*, c.name as cat_name, c.slug as cat_slug, u.username as author_name 
        FROM news n 
        JOIN news_tags nt ON n.id = nt.news_id 
        JOIN categories c ON n.category_id = c.id 
        JOIN users u ON n.user_id = u.id 
        WHERE nt.tag_id = :tag_id AND n.status = 'published' 
        ORDER BY n.publish_date DESC 
        LIMIT :limit OFFSET :offset
    ");
    $newsStmt->bindValue(':tag_id', $tag['id'], PDO::PARAM_INT);
    $newsStmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $newsStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $newsStmt->execute();
    $articles = $newsStmt->fetchAll();

    // SEO properties
    $pageTitle = 'Articles Tagged with #' . $tag['name'];
    $pageDescription = 'Read news articles and press reports matching keyword tag #' . $tag['name'];

} catch (PDOException $e) {
    error_log("Tag rendering failure: " . $e->getMessage());
    die("Database access failure. Please verify database integrity.");
}

// Include Header
require_once dirname(dirname(__FILE__)) . '/includes/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Breadcrumb path -->
    <nav class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400 mb-6 font-medium">
        <a href="<?php echo BASE_URL; ?>" class="hover:text-indigo-600">Home</a>
        <i class="fa-solid fa-chevron-right text-[8px]"></i>
        <span class="text-slate-400">Tag</span>
        <i class="fa-solid fa-chevron-right text-[8px]"></i>
        <span class="text-slate-800 dark:text-slate-200">#<?php echo esc($tag['name']); ?></span>
    </nav>

    <!-- Header Tag Description Card -->
    <div class="bg-slate-50 dark:bg-slate-950 p-6 sm:p-8 border border-slate-200 dark:border-slate-800 rounded-2xl mb-8 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div>
            <h1 class="text-3xl font-extrabold tracking-tight text-slate-900 dark:text-white">Reports Tagged: #<?php echo esc($tag['name']); ?></h1>
            <p class="text-xs text-slate-500 dark:text-slate-450 mt-1">Showing all articles categorised under the tag keyword #<?php echo esc($tag['name']); ?>.</p>
        </div>
        <span class="px-3 py-1 rounded bg-indigo-50 text-indigo-750 dark:bg-indigo-950/40 dark:text-indigo-400 text-xs font-bold shrink-0">
            <?php echo number_format($totalArticles); ?> Reports found
        </span>
    </div>

    <!-- Article List Stream -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
        <?php if (empty($articles)): ?>
            <div class="md:col-span-2 lg:col-span-3 text-center py-12 border border-slate-200 dark:border-slate-800 rounded-xl">
                <i class="fa-solid fa-hashtag text-3xl text-slate-300 mb-2"></i>
                <p class="text-xs text-slate-450">No articles linked to this tag.</p>
            </div>
        <?php else: ?>
            <?php foreach ($articles as $post): ?>
                <article class="bg-white border border-slate-200 dark:border-slate-800 dark:bg-slate-950/20 rounded-xl overflow-hidden shadow-sm flex flex-col justify-between group">
                    <div class="aspect-video w-full bg-slate-900 flex items-center justify-center text-white relative overflow-hidden">
                        <?php if (!empty($post['featured_image']) && file_exists(UPLOAD_DIR_ABS . 'news/' . $post['featured_image'])): ?>
                            <img src="<?php echo UPLOAD_URL_NEWS . esc($post['featured_image']); ?>" alt="<?php echo esc($post['title']); ?>" class="absolute inset-0 w-full h-full object-cover">
                        <?php else: ?>
                            <i class="fa-regular fa-image text-3xl text-indigo-500/20"></i>
                        <?php endif; ?>
                    </div>
                    <div class="p-5 flex-1 flex flex-col justify-between gap-4">
                        <div class="space-y-2">
                            <div class="flex items-center gap-2">
                                <a href="<?php echo BASE_URL . '/category/' . esc($post['cat_slug']); ?>" class="text-[9px] font-extrabold uppercase text-indigo-650 hover:underline"><?php echo esc($post['cat_name']); ?></a>
                                <span class="text-slate-300 text-[9px]">•</span>
                                <span class="text-[9px] text-slate-400"><?php echo date('M d, Y', strtotime($post['publish_date'])); ?></span>
                            </div>
                            <h3 class="text-base font-bold leading-snug text-slate-900 dark:text-white group-hover:text-indigo-600 dark:group-hover:text-indigo-400 transition-colors">
                                <a href="<?php echo BASE_URL . '/news/' . esc($post['slug']); ?>"><?php echo esc($post['title']); ?></a>
                            </h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400 line-clamp-2 leading-relaxed">
                                <?php echo esc($post['summary']); ?>
                            </p>
                        </div>
                        <div class="flex items-center justify-between text-[10px] text-slate-400 border-t border-slate-50 dark:border-slate-850 pt-3">
                            <span>By <?php echo esc($post['author_name']); ?></span>
                            <div class="flex items-center gap-2">
                                <span><i class="fa-regular fa-clock mr-1"></i><?php echo esc($post['reading_time']); ?> m</span>
                                <span>•</span>
                                <span><i class="fa-solid fa-eye mr-1"></i><?php echo number_format($post['views']); ?></span>
                            </div>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- Pagination Navigation -->
    <?php if ($totalPages > 1): ?>
        <nav class="flex items-center justify-center gap-1.5 pt-4">
            <?php if ($page > 1): ?>
                <a href="?page=<?php echo $page - 1; ?>" class="px-3 py-1.5 border border-slate-200 dark:border-slate-800 text-xs font-semibold rounded hover:bg-slate-50 dark:hover:bg-slate-900">&larr; Prev</a>
            <?php endif; ?>
            
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <a href="?page=<?php echo $i; ?>" class="px-3 py-1.5 border rounded text-xs font-semibold <?php echo ($i === $page) ? 'bg-indigo-600 border-indigo-600 text-white' : 'border-slate-200 dark:border-slate-800 hover:bg-slate-50 dark:hover:bg-slate-900'; ?>">
                    <?php echo $i; ?>
                </a>
            <?php endfor; ?>

            <?php if ($page < $totalPages): ?>
                <a href="?page=<?php echo $page + 1; ?>" class="px-3 py-1.5 border border-slate-200 dark:border-slate-800 text-xs font-semibold rounded hover:bg-slate-50 dark:hover:bg-slate-900">Next &rarr;</a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
</div>

<?php require_once dirname(dirname(__FILE__)) . '/includes/footer.php'; ?>
