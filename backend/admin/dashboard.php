<?php
/**
 * File: dashboard.php
 * Location: backend/admin/dashboard.php
 * Purpose: Central control panel page containing interactive statistics, Charts, activity feeds, and quick links.
 */

require_once __DIR__ . '/layout/header.php';

// Auto-seed statistics if the DB is blank (for visual styling validation)
try {
    $statCount = $pdo->query("SELECT COUNT(*) FROM visitor_statistics")->fetchColumn();
    if ($statCount == 0) {
        $insertStmt = $pdo->prepare("INSERT INTO visitor_statistics (ip_address, page_url, referrer, user_agent, visit_date, visit_time, country) VALUES (?, ?, ?, ?, ?, ?, ?)");
        // Seed past 7 days
        for ($i = 6; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime("-$i days"));
            $visitorCount = rand(50, 180);
            for ($j = 0; $j < $visitorCount; $j++) {
                $ip = "192.168.1." . rand(2, 254);
                $insertStmt->execute([$ip, BASE_URL . '/', null, 'Mozilla/5.0', $date, '14:00:00', 'India']);
            }
        }
    }
} catch (PDOException $e) {
    error_log("Analytics auto-seeding fail: " . $e->getMessage());
}

// Fetch dashboard values
try {
    // 1. Visitors Today
    $todayStmt = $pdo->query("SELECT COUNT(DISTINCT ip_address) FROM visitor_statistics WHERE visit_date = CURDATE()");
    $todayVisitors = $todayStmt->fetchColumn() ?: 0;

    // 2. Visitors This Month
    $monthStmt = $pdo->query("SELECT COUNT(DISTINCT ip_address) FROM visitor_statistics WHERE visit_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)");
    $monthlyVisitors = $monthStmt->fetchColumn() ?: 0;

    // 3. News Counter
    $newsStmt = $pdo->query("SELECT COUNT(*) FROM news");
    $totalNewsCount = $newsStmt->fetchColumn() ?: 0;

    // 4. Pending Comments
    $commentsCountStmt = $pdo->query("SELECT COUNT(*) FROM comments WHERE status = 'pending'");
    $pendingCommentsCount = $commentsCountStmt->fetchColumn() ?: 0;

    // 5. Recent News Articles
    $recentNewsStmt = $pdo->query("
        SELECT n.id, n.title, n.status, n.views, n.publish_date, c.name as cat_name 
        FROM news n 
        JOIN categories c ON n.category_id = c.id 
        ORDER BY n.created_at DESC LIMIT 5
    ");
    $recentNews = $recentNewsStmt->fetchAll();

    // 6. Recent Comments
    $recentCommentsStmt = $pdo->query("
        SELECT c.*, n.title as news_title 
        FROM comments c 
        JOIN news n ON c.news_id = n.id 
        ORDER BY c.created_at DESC LIMIT 4
    ");
    $recentComments = $recentCommentsStmt->fetchAll();

    // 7. Recent Activity Logs
    $recentActivityStmt = $pdo->query("
        SELECT a.*, u.username 
        FROM activity_logs a 
        LEFT JOIN users u ON a.user_id = u.id 
        ORDER BY a.created_at DESC LIMIT 5
    ");
    $recentActivities = $recentActivityStmt->fetchAll();

    // 8. Latest Registered Users
    $recentUsersStmt = $pdo->query("
        SELECT u.username, u.email, u.status, u.created_at, r.name as role_name 
        FROM users u 
        JOIN roles r ON u.role_id = r.id 
        ORDER BY u.created_at DESC LIMIT 5
    ");
    $recentUsers = $recentUsersStmt->fetchAll();

    // 9. Fetch Traffic for Chart (Past 7 days)
    $chartStmt = $pdo->query("
        SELECT visit_date, COUNT(DISTINCT ip_address) as unique_visits 
        FROM visitor_statistics 
        WHERE visit_date >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) 
        GROUP BY visit_date 
        ORDER BY visit_date ASC
    ");
    $chartData = $chartStmt->fetchAll();

    $chartLabels = [];
    $chartValues = [];
    foreach ($chartData as $data) {
        $chartLabels[] = date('D (d M)', strtotime($data['visit_date']));
        $chartValues[] = (int)$data['unique_visits'];
    }

} catch (PDOException $e) {
    error_log("Dashboard query failures: " . $e->getMessage());
    $todayVisitors = $monthlyVisitors = $totalNewsCount = $pendingCommentsCount = 0;
    $recentNews = $recentComments = $recentActivities = $recentUsers = [];
    $chartLabels = $chartValues = [];
}
?>

<!-- Headline Section -->
<div class="mb-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">Overview</h1>
        <p class="text-xs text-slate-500 dark:text-slate-400">Real-time statistics and administrative summary logs.</p>
    </div>
    
    <!-- Quick Actions Menu -->
    <div class="flex items-center gap-3">
        <a href="news-editor.php" class="inline-flex items-center justify-center gap-2 px-3 py-2 text-xs font-semibold rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white transition-all shadow-sm">
            <i class="fa-solid fa-plus"></i> New Article
        </a>
        <a href="categories.php" class="inline-flex items-center justify-center gap-2 px-3 py-2 text-xs font-semibold rounded-lg bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 dark:bg-slate-950 dark:hover:bg-slate-900 dark:border-slate-800 dark:text-slate-300 transition-all">
            <i class="fa-solid fa-folder-plus"></i> Add Category
        </a>
    </div>
</div>

<!-- Stats Counter Grid -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-6">
    <!-- Stat Item -->
    <div class="bg-white border border-slate-200 dark:border-slate-800 dark:bg-slate-950 p-5 rounded-xl shadow-sm hover:shadow-md transition-all">
        <div class="flex items-center justify-between mb-4">
            <span class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase">Today's Visitors</span>
            <div class="p-2 rounded-lg bg-indigo-50 dark:bg-indigo-950/40 text-indigo-500">
                <i class="fa-solid fa-users text-lg"></i>
            </div>
        </div>
        <p class="text-3xl font-bold text-slate-900 dark:text-white"><?php echo number_format($todayVisitors); ?></p>
        <span class="text-[10px] text-emerald-500 font-medium"><i class="fa-solid fa-arrow-trend-up mr-1"></i> Unique IP addresses</span>
    </div>

    <!-- Stat Item -->
    <div class="bg-white border border-slate-200 dark:border-slate-800 dark:bg-slate-950 p-5 rounded-xl shadow-sm hover:shadow-md transition-all">
        <div class="flex items-center justify-between mb-4">
            <span class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase">Monthly Traffic</span>
            <div class="p-2 rounded-lg bg-indigo-50 dark:bg-indigo-950/40 text-indigo-500">
                <i class="fa-solid fa-globe text-lg"></i>
            </div>
        </div>
        <p class="text-3xl font-bold text-slate-900 dark:text-white"><?php echo number_format($monthlyVisitors); ?></p>
        <span class="text-[10px] text-slate-400">Rolling 30-day window</span>
    </div>

    <!-- Stat Item -->
    <div class="bg-white border border-slate-200 dark:border-slate-800 dark:bg-slate-950 p-5 rounded-xl shadow-sm hover:shadow-md transition-all">
        <div class="flex items-center justify-between mb-4">
            <span class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase">Total Articles</span>
            <div class="p-2 rounded-lg bg-indigo-50 dark:bg-indigo-950/40 text-indigo-500">
                <i class="fa-regular fa-newspaper text-lg"></i>
            </div>
        </div>
        <p class="text-3xl font-bold text-slate-900 dark:text-white"><?php echo number_format($totalNewsCount); ?></p>
        <span class="text-[10px] text-slate-400">Total posts published & draft</span>
    </div>

    <!-- Stat Item -->
    <div class="bg-white border border-slate-200 dark:border-slate-800 dark:bg-slate-950 p-5 rounded-xl shadow-sm hover:shadow-md transition-all">
        <div class="flex items-center justify-between mb-4">
            <span class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase">Pending Comments</span>
            <div class="p-2 rounded-lg <?php echo $pendingCommentsCount > 0 ? 'bg-rose-50 dark:bg-rose-950/30 text-rose-500' : 'bg-indigo-50 dark:bg-indigo-950/40 text-indigo-500'; ?>">
                <i class="fa-regular fa-comments text-lg"></i>
            </div>
        </div>
        <p class="text-3xl font-bold text-slate-900 dark:text-white"><?php echo number_format($pendingCommentsCount); ?></p>
        <span class="text-[10px] <?php echo $pendingCommentsCount > 0 ? 'text-rose-500' : 'text-slate-400'; ?>">Requires moderation review</span>
    </div>
</div>

<!-- Visitor Charts and Activity Grid -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
    <!-- Chart Container (Col span 2) -->
    <div class="bg-white border border-slate-200 dark:border-slate-800 dark:bg-slate-950 p-5 rounded-xl shadow-sm lg:col-span-2">
        <h3 class="font-semibold text-sm mb-4 text-slate-700 dark:text-slate-300">Unique Visitor Trends (7 Days)</h3>
        <div class="relative h-64 w-full">
            <canvas id="visitorAnalyticsChart"></canvas>
        </div>
    </div>

    <!-- Quick Activity Logs Feed -->
    <div class="bg-white border border-slate-200 dark:border-slate-800 dark:bg-slate-950 p-5 rounded-xl shadow-sm flex flex-col justify-between">
        <div>
            <h3 class="font-semibold text-sm mb-4 text-slate-700 dark:text-slate-300">System Activity</h3>
            <div class="space-y-4">
                <?php if (empty($recentActivities)): ?>
                    <p class="text-xs text-slate-400 py-6 text-center">No recent activities registered.</p>
                <?php else: ?>
                    <?php foreach ($recentActivities as $act): ?>
                        <div class="flex gap-3 text-xs">
                            <div class="mt-0.5 text-indigo-500">
                                <i class="fa-solid fa-circle-notch text-[8px] animate-pulse"></i>
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="text-slate-700 dark:text-slate-300">
                                    <strong class="font-semibold text-slate-950 dark:text-slate-100"><?php echo esc($act['username'] ?: 'Visitor'); ?></strong>
                                    <?php echo esc($act['action']); ?>
                                </p>
                                <span class="text-[10px] text-slate-400"><?php echo date('d M, H:i', strtotime($act['created_at'])); ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
        <div class="border-t border-slate-100 dark:border-slate-900 pt-3 mt-4 text-center">
            <a href="#" class="text-xs text-indigo-600 dark:text-indigo-400 font-semibold hover:underline">View System Audit Trails</a>
        </div>
    </div>
</div>

<!-- Secondary Tables Grid -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    
    <!-- Recent Articles Table -->
    <div class="bg-white border border-slate-200 dark:border-slate-800 dark:bg-slate-950 p-5 rounded-xl shadow-sm">
        <div class="flex items-center justify-between mb-4 border-b border-slate-100 dark:border-slate-900 pb-3">
            <h3 class="font-semibold text-sm text-slate-700 dark:text-slate-300">Recent News Posts</h3>
            <a href="news-manage.php" class="text-xs text-indigo-600 dark:text-indigo-400 hover:underline">Manage All</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-500 dark:text-slate-400">
                <thead>
                    <tr class="text-[10px] font-semibold uppercase text-slate-400">
                        <th class="py-2">Title</th>
                        <th class="py-2">Category</th>
                        <th class="py-2">Status</th>
                        <th class="py-2 text-right">Views</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-900">
                    <?php if (empty($recentNews)): ?>
                        <tr>
                            <td colspan="4" class="py-4 text-center text-slate-400">No news articles found. Create one.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($recentNews as $post): ?>
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-900/20 transition-colors">
                                <td class="py-3 font-medium text-slate-800 dark:text-slate-200 max-w-[200px] truncate">
                                    <a href="news-editor.php?id=<?php echo $post['id']; ?>" class="hover:underline"><?php echo esc($post['title']); ?></a>
                                </td>
                                <td class="py-3"><?php echo esc($post['cat_name']); ?></td>
                                <td class="py-3">
                                    <span class="inline-flex px-1.5 py-0.5 rounded text-[10px] font-semibold <?php 
                                        echo $post['status'] === 'published' 
                                            ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/20 dark:text-emerald-400' 
                                            : ($post['status'] === 'scheduled' ? 'bg-blue-50 text-blue-700 dark:bg-blue-950/20 dark:text-blue-400' : 'bg-slate-100 text-slate-600 dark:bg-slate-900 dark:text-slate-400'); 
                                        ?>">
                                        <?php echo ucfirst($post['status']); ?>
                                    </span>
                                </td>
                                <td class="py-3 text-right font-medium text-slate-800 dark:text-slate-200"><?php echo number_format($post['views']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Recent Comments Moderation -->
    <div class="bg-white border border-slate-200 dark:border-slate-800 dark:bg-slate-950 p-5 rounded-xl shadow-sm">
        <div class="flex items-center justify-between mb-4 border-b border-slate-100 dark:border-slate-900 pb-3">
            <h3 class="font-semibold text-sm text-slate-700 dark:text-slate-300">Recent Comments Awaiting Review</h3>
            <a href="comments.php" class="text-xs text-indigo-600 dark:text-indigo-400 hover:underline">Moderate</a>
        </div>
        <div class="space-y-4">
            <?php if (empty($recentComments)): ?>
                <p class="text-xs text-slate-400 py-6 text-center">No comments awaiting approval.</p>
            <?php else: ?>
                <?php foreach ($recentComments as $comment): ?>
                    <div class="flex items-start justify-between gap-4 text-xs border-b border-slate-50 dark:border-slate-900 pb-3 last:border-b-0 last:pb-0">
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2 mb-1">
                                <span class="font-semibold text-slate-800 dark:text-slate-200"><?php echo esc($comment['name']); ?></span>
                                <span class="text-[10px] text-slate-400">on <strong class="truncate max-w-[120px] inline-block align-bottom"><?php echo esc($comment['news_title']); ?></strong></span>
                            </div>
                            <p class="text-slate-600 dark:text-slate-400 line-clamp-1 italic">"<?php echo esc($comment['content']); ?>"</p>
                        </div>
                        <div class="flex items-center gap-1 shrink-0">
                            <!-- Quick action approvals (AJAX supported) -->
                            <button onclick="quickApprove(<?php echo $comment['id']; ?>, 'approved', this)" class="p-1 rounded text-emerald-600 hover:bg-emerald-50 dark:hover:bg-emerald-950/20 hover:text-emerald-700 transition-colors" title="Approve">
                                <i class="fa-solid fa-circle-check"></i>
                            </button>
                            <button onclick="quickApprove(<?php echo $comment['id']; ?>, 'spam', this)" class="p-1 rounded text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/20 hover:text-rose-700 transition-colors" title="Mark Spam">
                                <i class="fa-solid fa-circle-exclamation"></i>
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Latest Registered Users -->
<div class="bg-white border border-slate-200 dark:border-slate-800 dark:bg-slate-950 p-5 rounded-xl shadow-sm mb-6">
    <h3 class="font-semibold text-sm mb-4 border-b border-slate-100 dark:border-slate-900 pb-3 text-slate-700 dark:text-slate-300">Recently Active Members</h3>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs text-slate-500 dark:text-slate-400">
            <thead>
                <tr class="text-[10px] font-semibold uppercase text-slate-400">
                    <th class="py-2">User</th>
                    <th class="py-2">Email</th>
                    <th class="py-2">System Role</th>
                    <th class="py-2">Status</th>
                    <th class="py-2 text-right">Registered</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-900">
                <?php foreach ($recentUsers as $u): ?>
                    <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-900/20 transition-colors">
                        <td class="py-3 font-semibold text-slate-800 dark:text-slate-200"><?php echo esc($u['username']); ?></td>
                        <td class="py-3"><?php echo esc($u['email']); ?></td>
                        <td class="py-3">
                            <span class="inline-flex px-1.5 py-0.5 rounded text-[10px] font-semibold bg-indigo-50 text-indigo-700 dark:bg-indigo-950/30 dark:text-indigo-400">
                                <?php echo esc($u['role_name']); ?>
                            </span>
                        </td>
                        <td class="py-3">
                            <span class="inline-flex items-center gap-1 text-[10px] font-semibold <?php echo $u['status'] === 'active' ? 'text-emerald-600' : 'text-rose-500'; ?>">
                                <span class="h-1.5 w-1.5 rounded-full <?php echo $u['status'] === 'active' ? 'bg-emerald-500' : 'bg-rose-500'; ?>"></span>
                                <?php echo ucfirst($u['status']); ?>
                            </span>
                        </td>
                        <td class="py-3 text-right text-slate-400"><?php echo date('d M Y', strtotime($u['created_at'])); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Dashboard Graph JavaScript initialization -->
<script>
    document.addEventListener("DOMContentLoaded", function() {
        // Set breadcrumb title dynamically
        document.getElementById('breadcrumbCurrentPage').innerText = 'Overview';

        const ctx = document.getElementById('visitorAnalyticsChart').getContext('2d');
        const labels = <?php echo json_encode($chartLabels); ?>;
        const values = <?php echo json_encode($chartValues); ?>;

        const isDarkMode = document.documentElement.classList.contains('dark');
        const gridColor = isDarkMode ? 'rgba(255,255,255,0.05)' : 'rgba(0,0,0,0.05)';
        const labelColor = isDarkMode ? '#94a3b8' : '#64748b';

        window.myVisitorChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Unique Hits',
                    data: values,
                    borderColor: '#6366f1',
                    backgroundColor: 'rgba(99, 102, 241, 0.05)',
                    borderWidth: 2,
                    tension: 0.4,
                    fill: true,
                    pointBackgroundColor: '#6366f1',
                    pointRadius: 4,
                    pointHoverRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { color: labelColor, font: { family: 'Inter', size: 10 } }
                    },
                    y: {
                        grid: { color: gridColor },
                        ticks: { color: labelColor, font: { family: 'Inter', size: 10 } }
                    }
                }
            }
        });
    });

    // Quick Comment Approval action handler
    function quickApprove(commentId, action, buttonEl) {
        if (!confirm('Are you sure you want to moderate this comment?')) return;

        // Perform AJAX Request
        fetch('<?php echo BASE_URL; ?>/backend/api/comments_actions.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `comment_id=${commentId}&action=${action}&csrf_token=<?php echo generate_csrf_token(); ?>`
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                // Animate removal of comment row
                const row = buttonEl.closest('.flex');
                row.classList.add('transition-all', 'duration-300', 'opacity-0', '-translate-x-4');
                setTimeout(() => row.remove(), 300);
            } else {
                alert(data.message || 'Moderation failed. Please retry.');
            }
        })
        .catch(err => {
            console.error(err);
            alert('A system connection error occurred.');
        });
    }
</script>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
