<?php
/**
 * File: search.php
 * Location: frontend/pages/search.php
 * Purpose: Advanced search page with filters for keyword, category selection, and publication date range.
 */

require_once dirname(dirname(dirname(__FILE__))) . '/backend/includes/functions.php';

$q = isset($_GET['q']) ? sanitize($_GET['q']) : '';
$catFilter = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$startDate = isset($_GET['start_date']) ? sanitize($_GET['start_date']) : '';
$endDate = isset($_GET['end_date']) ? sanitize($_GET['end_date']) : '';

$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit = (int)get_setting('items_per_page') ?: 10;
$offset = ($page - 1) * $limit;

try {
    // Fetch all categories for the dropdown selector
    $catsList = $pdo->query("SELECT id, name FROM categories ORDER BY name ASC")->fetchAll();

    // 1. Build dynamic search query logic
    $whereClauses = ["n.status = 'published'"];
    $queryParams = [];

    if (!empty($q)) {
        $whereClauses[] = "(n.title LIKE :query OR n.summary LIKE :query OR n.content LIKE :query)";
        $queryParams[':query'] = "%$q%";
    }

    if ($catFilter > 0) {
        $whereClauses[] = "n.category_id = :category";
        $queryParams[':category'] = $catFilter;
    }

    if (!empty($startDate)) {
        $whereClauses[] = "n.publish_date >= :start_date";
        $queryParams[':start_date'] = $startDate . ' 00:00:00';
    }

    if (!empty($endDate)) {
        $whereClauses[] = "n.publish_date <= :end_date";
        $queryParams[':end_date'] = $endDate . ' 23:59:59';
    }

    $whereSql = implode(' AND ', $whereClauses);

    // 2. Count total matches
    $countStmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM news n 
        WHERE $whereSql
    ");
    foreach ($queryParams as $key => $val) {
        $countStmt->bindValue($key, $val);
    }
    $countStmt->execute();
    $totalArticles = $countStmt->fetchColumn() ?: 0;
    $totalPages = ceil($totalArticles / $limit);

    // 3. Fetch matched articles
    $searchSql = "
        SELECT n.*, c.name as cat_name, c.slug as cat_slug, u.username as author_name 
        FROM news n 
        JOIN categories c ON n.category_id = c.id 
        JOIN users u ON n.user_id = u.id 
        WHERE $whereSql 
        ORDER BY n.publish_date DESC 
        LIMIT :limit OFFSET :offset
    ";
    
    $newsStmt = $pdo->prepare($searchSql);
    foreach ($queryParams as $key => $val) {
        $newsStmt->bindValue($key, $val);
    }
    $newsStmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $newsStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $newsStmt->execute();
    $results = $newsStmt->fetchAll();

} catch (PDOException $e) {
    error_log("Search execution failure: " . $e->getMessage());
    $catsList = $results = [];
    $totalArticles = $totalPages = 0;
}

// Header params
$pageTitle = 'Search News Articles';
require_once dirname(dirname(__FILE__)) . '/includes/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    
    <!-- Title and stats -->
    <div class="mb-8">
        <h1 class="text-3xl font-extrabold tracking-tight text-slate-900 dark:text-white">Search Archive</h1>
        <p class="text-xs text-slate-400 mt-1">Filter, discover and search our complete historical news repository.</p>
    </div>

    <!-- Advanced Filter Controls Form -->
    <div class="bg-slate-50 dark:bg-slate-950 p-6 border border-slate-200 dark:border-slate-800 rounded-2xl mb-8 shadow-sm">
        <form action="<?php echo BASE_URL; ?>/search" method="GET" class="space-y-4">
            
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <!-- Search term input -->
                <div class="md:col-span-2">
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Keywords</label>
                    <input type="text" name="q" value="<?php echo esc($q); ?>" placeholder="Search keyword..." 
                        class="w-full px-3 py-2 text-xs border border-slate-350 dark:border-slate-800 rounded-lg bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-1 focus:ring-indigo-500">
                </div>

                <!-- Category filter selector -->
                <div>
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Category</label>
                    <select name="category" class="w-full px-3 py-2 text-xs border border-slate-350 dark:border-slate-800 rounded-lg bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-1 focus:ring-indigo-500">
                        <option value="0">All Categories</option>
                        <?php foreach ($catsList as $c): ?>
                            <option value="<?php echo $c['id']; ?>" <?php echo $catFilter === (int)$c['id'] ? 'selected' : ''; ?>>
                                <?php echo esc($c['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Submit Button -->
                <div class="flex items-end">
                    <button type="submit" class="w-full py-2 bg-indigo-650 hover:bg-indigo-700 bg-indigo-600 text-white hover:bg-indigo-700 text-xs font-semibold rounded-lg transition-colors cursor-pointer">
                        Apply Filters
                    </button>
                </div>
            </div>

            <!-- Expandable date range option -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 border-t border-slate-200 dark:border-slate-850 pt-4">
                <div>
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Publish Date Start</label>
                    <input type="date" name="start_date" value="<?php echo esc($startDate); ?>" 
                        class="w-full px-3 py-2 text-xs border border-slate-350 dark:border-slate-800 rounded-lg bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-1 focus:ring-indigo-500">
                </div>
                <div>
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Publish Date End</label>
                    <input type="date" name="end_date" value="<?php echo esc($endDate); ?>" 
                        class="w-full px-3 py-2 text-xs border border-slate-350 dark:border-slate-800 rounded-lg bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-1 focus:ring-indigo-500">
                </div>
            </div>
        </form>
    </div>

    <!-- Search Results List -->
    <div class="space-y-6 mb-8">
        <div class="flex justify-between items-center text-xs text-slate-450 dark:text-slate-400 border-b dark:border-slate-800 pb-3">
            <span>Query Results: <strong><?php echo number_format($totalArticles); ?></strong> matches</span>
        </div>

        <?php if (empty($results)): ?>
            <div class="text-center py-16 border border-slate-200 dark:border-slate-800 rounded-2xl bg-white dark:bg-slate-950/20">
                <i class="fa-solid fa-magnifying-glass text-4xl text-slate-300 dark:text-slate-700 mb-3"></i>
                <p class="text-xs text-slate-450">No search results found. Try adjusting keywords or options.</p>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <?php foreach ($results as $post): ?>
                    <article class="bg-white border border-slate-200 dark:border-slate-800 dark:bg-slate-950/20 rounded-xl overflow-hidden shadow-sm flex flex-col justify-between group">
                        <div class="p-5 space-y-4 flex-1 flex flex-col justify-between">
                            <div class="space-y-2">
                                <div class="flex items-center gap-2">
                                    <span class="inline-block px-2 py-0.5 text-[9px] font-extrabold uppercase bg-indigo-50 text-indigo-700 dark:bg-indigo-950/40 dark:text-indigo-400 rounded">
                                        <?php echo esc($post['cat_name']); ?>
                                    </span>
                                    <span class="text-[10px] text-slate-450 dark:text-slate-500"><?php echo date('d M Y', strtotime($post['publish_date'])); ?></span>
                                </div>
                                <h3 class="text-base font-bold leading-snug text-slate-900 dark:text-white group-hover:text-indigo-600 dark:group-hover:text-indigo-400 transition-colors">
                                    <a href="<?php echo BASE_URL . '/news/' . esc($post['slug']); ?>"><?php echo esc($post['title']); ?></a>
                                </h3>
                                <p class="text-xs text-slate-550 dark:text-slate-400 line-clamp-2 leading-relaxed">
                                    <?php echo esc($post['summary']); ?>
                                </p>
                            </div>
                            
                            <div class="flex items-center justify-between text-[10px] text-slate-400 pt-3 border-t border-slate-50 dark:border-slate-850">
                                <span>By <?php echo esc($post['author_name']); ?></span>
                                <div class="flex items-center gap-2">
                                    <span><i class="fa-regular fa-clock mr-1"></i><?php echo esc($post['reading_time']); ?> min</span>
                                    <span>•</span>
                                    <span><i class="fa-solid fa-eye mr-1"></i><?php echo number_format($post['views']); ?></span>
                                </div>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
        <nav class="flex items-center justify-center gap-1.5 pt-4">
            <?php 
                $queryParams = $_GET; 
                unset($queryParams['page']);
                $queryString = http_build_query($queryParams);
                $queryPrefix = !empty($queryString) ? '&' . $queryString : '';
            ?>
            <?php if ($page > 1): ?>
                <a href="?page=<?php echo $page - 1; ?><?php echo $queryPrefix; ?>" class="px-3 py-1.5 border border-slate-200 dark:border-slate-800 text-xs font-semibold rounded hover:bg-slate-50 dark:hover:bg-slate-900">&larr; Prev</a>
            <?php endif; ?>
            
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <a href="?page=<?php echo $i; ?><?php echo $queryPrefix; ?>" class="px-3 py-1.5 border rounded text-xs font-semibold <?php echo ($i === $page) ? 'bg-indigo-600 border-indigo-600 text-white' : 'border-slate-200 dark:border-slate-800 hover:bg-slate-50 dark:hover:bg-slate-900'; ?>">
                    <?php echo $i; ?>
                </a>
            <?php endfor; ?>

            <?php if ($page < $totalPages): ?>
                <a href="?page=<?php echo $page + 1; ?><?php echo $queryPrefix; ?>" class="px-3 py-1.5 border border-slate-200 dark:border-slate-800 text-xs font-semibold rounded hover:bg-slate-50 dark:hover:bg-slate-900">Next &rarr;</a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
</div>

<?php require_once dirname(dirname(__FILE__)) . '/includes/footer.php'; ?>
