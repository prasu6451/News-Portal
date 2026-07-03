<?php
/**
 * File: comments.php
 * Location: backend/admin/comments.php
 * Purpose: Readers commentary moderator screen. Moderates approvals, spam, rejects, and deletions.
 */

require_once __DIR__ . '/layout/header.php';

// Verify comment permissions
require_permission('moderate_comments');

$statusFilter = isset($_GET['status']) ? sanitize($_GET['status']) : 'pending';

try {
    global $pdo;

    // Retrieve comments by filtered status
    $stmt = $pdo->prepare("
        SELECT c.*, n.title as news_title, n.slug as news_slug, n.publish_date as news_publish_date, n.created_at as news_created_at 
        FROM comments c 
        JOIN news n ON c.news_id = n.id 
        WHERE c.status = ? 
        ORDER BY c.created_at DESC
    ");
    $stmt->execute([$statusFilter]);
    $comments = $stmt->fetchAll();

} catch (PDOException $e) {
    error_log("Failed to load comments list: " . $e->getMessage());
    $comments = [];
}
?>

<!-- Title Header -->
<div class="mb-6">
    <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">Comment Moderation</h1>
    <p class="text-xs text-slate-550 dark:text-slate-400">Review feedback submissions, filter spam contents, or approve readers discourse.</p>
</div>

<!-- Moderation Status filters -->
<div class="bg-white border border-slate-200 dark:border-slate-800 dark:bg-slate-950 p-4 rounded-xl shadow-sm mb-6 flex flex-wrap gap-2">
    <a href="comments.php?status=pending" class="px-3.5 py-1.5 text-xs font-bold rounded-lg transition-all <?php echo $statusFilter === 'pending' ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/40 dark:text-indigo-400' : 'text-slate-500 hover:bg-slate-50 dark:text-slate-400 dark:hover:bg-slate-900'; ?>">
        Pending Queue
    </a>
    <a href="comments.php?status=approved" class="px-3.5 py-1.5 text-xs font-bold rounded-lg transition-all <?php echo $statusFilter === 'approved' ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/40 dark:text-indigo-400' : 'text-slate-500 hover:bg-slate-50 dark:text-slate-400 dark:hover:bg-slate-900'; ?>">
        Approved Logs
    </a>
    <a href="comments.php?status=spam" class="px-3.5 py-1.5 text-xs font-bold rounded-lg transition-all <?php echo $statusFilter === 'spam' ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/40 dark:text-indigo-400' : 'text-slate-500 hover:bg-slate-50 dark:text-slate-400 dark:hover:bg-slate-900'; ?>">
        Spam folder
    </a>
    <a href="comments.php?status=rejected" class="px-3.5 py-1.5 text-xs font-bold rounded-lg transition-all <?php echo $statusFilter === 'rejected' ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/40 dark:text-indigo-400' : 'text-slate-500 hover:bg-slate-50 dark:text-slate-400 dark:hover:bg-slate-900'; ?>">
        Rejected
    </a>
</div>

<!-- Comments List Table -->
<div class="bg-white border border-slate-200 dark:border-slate-800 dark:bg-slate-950 rounded-xl overflow-hidden shadow-sm">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs text-slate-500 dark:text-slate-400">
            <thead>
                <tr class="text-[10px] font-bold uppercase text-slate-400 border-b border-slate-150 dark:border-slate-900 bg-slate-50/50 dark:bg-slate-950/40">
                    <th class="px-6 py-3">User</th>
                    <th class="px-6 py-3">Article Source</th>
                    <th class="px-6 py-3">Comment Content</th>
                    <th class="px-6 py-3">IP / System details</th>
                    <th class="px-6 py-3">Date</th>
                    <th class="px-6 py-3 text-right font-semibold">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-900">
                <?php if (empty($comments)): ?>
                    <tr>
                        <td colspan="6" class="px-6 py-8 text-center text-slate-400">No commentary records found in this queue.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($comments as $com): ?>
                        <tr class="hover:bg-slate-50/30 dark:hover:bg-slate-900/10 transition-colors">
                            <!-- User Details -->
                            <td class="px-6 py-4">
                                <p class="font-bold text-slate-800 dark:text-slate-200"><?php echo esc($com['name']); ?></p>
                                <p class="text-[10px] text-slate-400 truncate max-w-[120px]"><?php echo esc($com['email']); ?></p>
                            </td>

                            <!-- Article title -->
                            <td class="px-6 py-4 max-w-[150px] truncate">
                                <a href="<?php echo get_news_url([
                                    'news_id' => $com['news_id'],
                                    'publish_date' => $com['news_publish_date'],
                                    'created_at' => $com['news_created_at']
                                ]); ?>" target="_blank" class="hover:underline text-indigo-600 dark:text-indigo-400 font-medium"><?php echo esc($com['news_title']); ?></a>
                            </td>

                            <!-- Content -->
                            <td class="px-6 py-4 max-w-xs whitespace-pre-wrap leading-relaxed text-slate-700 dark:text-slate-300"><?php echo esc($com['content']); ?></td>

                            <!-- IP -->
                            <td class="px-6 py-4 text-[10px] text-slate-400">
                                <p>IP: <?php echo esc($com['ip_address']); ?></p>
                                <p class="truncate max-w-[140px]"><?php echo esc($com['user_agent']); ?></p>
                            </td>

                            <!-- Date -->
                            <td class="px-6 py-4 whitespace-nowrap"><?php echo date('d M Y, H:i', strtotime($com['created_at'])); ?></td>

                            <!-- Action buttons -->
                            <td class="px-6 py-4 text-right whitespace-nowrap">
                                <div class="flex items-center justify-end gap-2">
                                    
                                    <!-- Approve button -->
                                    <?php if ($statusFilter !== 'approved'): ?>
                                        <button onclick="moderateComment(<?php echo $com['id']; ?>, 'approved', this)" class="p-1 rounded text-emerald-600 hover:bg-emerald-50 dark:hover:bg-emerald-950/20 hover:text-emerald-700 cursor-pointer" title="Approve">
                                            <i class="fa-solid fa-circle-check text-sm"></i>
                                        </button>
                                    <?php endif; ?>

                                    <!-- Reject button -->
                                    <?php if ($statusFilter !== 'rejected' && $statusFilter !== 'spam'): ?>
                                        <button onclick="moderateComment(<?php echo $com['id']; ?>, 'rejected', this)" class="p-1 rounded text-amber-600 hover:bg-amber-50 dark:hover:bg-amber-950/20 hover:text-amber-700 cursor-pointer" title="Reject">
                                            <i class="fa-solid fa-circle-minus text-sm"></i>
                                        </button>
                                    <?php endif; ?>

                                    <!-- Spam button -->
                                    <?php if ($statusFilter !== 'spam'): ?>
                                        <button onclick="moderateComment(<?php echo $com['id']; ?>, 'spam', this)" class="p-1 rounded text-rose-500 hover:bg-rose-50 dark:hover:bg-rose-950/20 hover:text-rose-700 cursor-pointer" title="Spam Filter">
                                            <i class="fa-solid fa-triangle-exclamation text-sm"></i>
                                        </button>
                                    <?php endif; ?>

                                    <!-- Permanent Delete Button -->
                                    <button onclick="moderateComment(<?php echo $com['id']; ?>, 'delete', this)" class="p-1 rounded text-slate-400 hover:text-rose-600 cursor-pointer" title="Delete Comment">
                                        <i class="fa-solid fa-trash-can text-sm"></i>
                                    </button>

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
        document.getElementById('breadcrumbCurrentPage').innerText = 'Comment Moderation';
    });

    // AJAX Moderation trigger
    function moderateComment(commentId, action, buttonEl) {
        let msg = `Are you sure you want to change this comment status to: ${action}?`;
        if (action === 'delete') {
            msg = 'Are you sure you want to permanently delete this comment record?';
        }

        if (!confirm(msg)) return;

        fetch('<?php echo BASE_URL; ?>/backend/api/comments_actions.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `comment_id=${commentId}&action=${action}&csrf_token=<?php echo generate_csrf_token(); ?>`
        })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                // Animate row removal since status has changed or is deleted
                const tr = buttonEl.closest('tr');
                tr.classList.add('transition-all', 'duration-300', 'bg-slate-50', 'opacity-0');
                setTimeout(() => {
                    tr.remove();
                    // If table becomes empty, refresh page
                    const remainingRows = document.querySelectorAll('tbody tr').length;
                    if (remainingRows === 0) {
                        window.location.reload();
                    }
                }, 300);
            } else {
                alert(data.message || 'Operation failed.');
            }
        })
        .catch(() => alert('System connection error.'));
    }
</script>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
