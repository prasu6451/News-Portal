<?php
/**
 * File: news-manage.php
 * Location: backend/admin/news-manage.php
 * Purpose: Catalog administrative page listing news posts with filters, search, and delete triggers.
 */

require_once __DIR__ . '/layout/header.php';

// Verify permissions: requires create_news to manage news
require_permission('create_news');

$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$catFilter = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$statusFilter = isset($_GET['status']) ? sanitize($_GET['status']) : '';

try {
    // 1. Fetch categories for filter dropdown
    $catsList = $pdo->query("SELECT id, name FROM categories ORDER BY name ASC")->fetchAll();

    // 2. Build news query
    $sql = "
        SELECT n.id, n.title, n.slug, n.status, n.views, n.publish_date, c.name as cat_name, u.username as author_name, n.user_id 
        FROM news n 
        JOIN categories c ON n.category_id = c.id 
        JOIN users u ON n.user_id = u.id 
        WHERE 1=1
    ";
    $params = [];

    // Ownership Filter: Non-Editors/Admins can only see their own articles
    if (!has_permission('edit_all_news')) {
        $sql .= " AND n.user_id = ?";
        $params[] = $_SESSION['user_id'];
    }

    if (!empty($search)) {
        $sql .= " AND n.title LIKE ?";
        $params[] = "%$search%";
    }

    if ($catFilter > 0) {
        $sql .= " AND n.category_id = ?";
        $params[] = $catFilter;
    }

    if (!empty($statusFilter)) {
        $sql .= " AND n.status = ?";
        $params[] = $statusFilter;
    }

    $sql .= " ORDER BY n.created_at DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $articles = $stmt->fetchAll();

} catch (PDOException $e) {
    error_log("News management listing fail: " . $e->getMessage());
    $catsList = $articles = [];
}
?>

<!-- Title Header -->
<div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">News Articles</h1>
        <p class="text-xs text-slate-500 dark:text-slate-400">Manage, edit publishing schedules, or create new reports.</p>
    </div>
    <a href="news-editor.php" class="inline-flex items-center justify-center gap-2 px-3 py-2 text-xs font-semibold rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white transition-all shadow-sm shrink-0">
        <i class="fa-solid fa-plus"></i> Write Article
    </a>
</div>

<!-- Search & Filtering Panels -->
<div class="bg-white border border-slate-200 dark:border-slate-800 dark:bg-slate-950 p-4 rounded-xl shadow-sm mb-6">
    <form action="news-manage.php" method="GET" class="grid grid-cols-1 sm:grid-cols-4 gap-4">
        <!-- Search -->
        <div class="sm:col-span-2">
            <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-450 dark:text-slate-400 mb-1">Keywords</label>
            <input type="text" name="search" value="<?php echo esc($search); ?>" placeholder="Search title..." 
                class="w-full px-3 py-1.5 text-xs border border-slate-300 dark:border-slate-850 rounded-lg bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-1">
        </div>

        <!-- Category -->
        <div>
            <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-450 dark:text-slate-400 mb-1">Category</label>
            <select name="category" class="w-full px-3 py-1.5 text-xs border border-slate-300 dark:border-slate-850 rounded-lg bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-1">
                <option value="0">All Categories</option>
                <?php foreach ($catsList as $cat): ?>
                    <option value="<?php echo $cat['id']; ?>" <?php echo $catFilter === (int)$cat['id'] ? 'selected' : ''; ?>><?php echo esc($cat['name']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Status -->
        <div>
            <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-450 dark:text-slate-400 mb-1">Status</label>
            <div class="flex gap-2">
                <select name="status" class="flex-1 px-3 py-1.5 text-xs border border-slate-300 dark:border-slate-850 rounded-lg bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-1">
                    <option value="">All Statuses</option>
                    <option value="published" <?php echo $statusFilter === 'published' ? 'selected' : ''; ?>>Published</option>
                    <option value="draft" <?php echo $statusFilter === 'draft' ? 'selected' : ''; ?>>Draft</option>
                    <option value="scheduled" <?php echo $statusFilter === 'scheduled' ? 'selected' : ''; ?>>Scheduled</option>
                </select>
                <button type="submit" class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 dark:bg-slate-900 dark:hover:bg-slate-850 text-slate-700 dark:text-slate-300 rounded-lg text-xs font-semibold">
                    Go
                </button>
            </div>
        </div>
    </form>
</div>

<!-- News Table Catalog -->
<div class="bg-white border border-slate-200 dark:border-slate-800 dark:bg-slate-950 rounded-xl overflow-hidden shadow-sm">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs text-slate-500 dark:text-slate-400">
            <thead>
                <tr class="text-[10px] font-bold uppercase text-slate-400 border-b border-slate-150 dark:border-slate-900 bg-slate-50/50 dark:bg-slate-950/40">
                    <th class="px-6 py-3">Title</th>
                    <th class="px-6 py-3">Category</th>
                    <th class="px-6 py-3">Author</th>
                    <th class="px-6 py-3">Views</th>
                    <th class="px-6 py-3">Publish Date</th>
                    <th class="px-6 py-3">Status</th>
                    <th class="px-6 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-900">
                <?php if (empty($articles)): ?>
                    <tr>
                        <td colspan="7" class="px-6 py-8 text-center text-slate-400">No articles found matching filters.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($articles as $post): ?>
                        <tr class="hover:bg-slate-50/30 dark:hover:bg-slate-900/10 transition-colors">
                            <!-- Title -->
                            <td class="px-6 py-4 font-semibold text-slate-800 dark:text-slate-200 max-w-sm truncate">
                                <a href="news-editor.php?id=<?php echo $post['id']; ?>" class="hover:underline hover:text-indigo-600 dark:hover:text-indigo-400"><?php echo esc($post['title']); ?></a>
                            </td>
                            
                            <!-- Category -->
                            <td class="px-6 py-4"><?php echo esc($post['cat_name']); ?></td>
                            
                            <!-- Author -->
                            <td class="px-6 py-4 font-medium text-slate-700 dark:text-slate-300"><?php echo esc($post['author_name']); ?></td>
                            
                            <!-- Views -->
                            <td class="px-6 py-4 font-mono"><?php echo number_format($post['views']); ?></td>
                            
                            <!-- Date -->
                            <td class="px-6 py-4"><?php echo date('d M Y, H:i', strtotime($post['publish_date'])); ?></td>
                            
                            <!-- Status -->
                            <td class="px-6 py-4">
                                <span class="inline-flex px-1.5 py-0.5 rounded text-[10px] font-semibold <?php 
                                    echo $post['status'] === 'published' 
                                        ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/20 dark:text-emerald-400' 
                                        : ($post['status'] === 'scheduled' ? 'bg-blue-50 text-blue-700 dark:bg-blue-950/20 dark:text-blue-400' : 'bg-slate-100 text-slate-650 dark:bg-slate-900 dark:text-slate-400'); 
                                    ?>">
                                    <?php echo ucfirst($post['status']); ?>
                                </span>
                            </td>

                            <!-- Actions -->
                            <td class="px-6 py-4 text-right">
                                <div class="flex items-center justify-end gap-3">
                                    <!-- View link -->
                                    <a href="<?php echo BASE_URL . '/news/' . esc($post['slug']); ?>" target="_blank" class="p-1 rounded text-slate-400 hover:text-indigo-600" title="View Article">
                                        <i class="fa-solid fa-eye text-xs"></i>
                                    </a>

                                    <!-- Edit Link -->
                                    <a href="news-editor.php?id=<?php echo $post['id']; ?>" class="p-1 rounded text-slate-400 hover:text-indigo-650" title="Edit Article">
                                        <i class="fa-solid fa-pen text-xs"></i>
                                    </a>

                                    <!-- Delete Button -->
                                    <?php if (has_permission('delete_news')): ?>
                                        <button onclick="deleteArticle(<?php echo $post['id']; ?>, this)" class="p-1 rounded text-slate-400 hover:text-rose-600 cursor-pointer" title="Delete Article">
                                            <i class="fa-solid fa-trash text-xs"></i>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
    document.addEventListener("DOMContentLoaded", function() {
        document.getElementById('breadcrumbCurrentPage').innerText = 'Manage Articles';
    });

    // Delete Article Ajax
    function deleteArticle(newsId, btnEl) {
        if (!confirm('Are you sure you want to permanently delete this article? All tag associations and comments will be removed.')) return;

        fetch('<?php echo BASE_URL; ?>/backend/api/news_actions.php?action=delete', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `news_id=${newsId}&csrf_token=<?php echo generate_csrf_token(); ?>`
        })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                // Animate removal of table row
                const tr = btnEl.closest('tr');
                tr.classList.add('transition-all', 'duration-300', 'bg-rose-50', 'opacity-0');
                setTimeout(() => tr.remove(), 300);
            } else {
                alert(data.message || 'Deletion failed.');
            }
        })
        .catch(() => alert('System connection error.'));
    }
</script>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
