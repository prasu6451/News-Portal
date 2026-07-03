<?php
/**
 * File: article.php
 * Location: frontend/pages/article.php
 * Purpose: News article detail view displaying content, gallery, social shares, inline ads, and moderation-controlled comments list.
 */

require_once dirname(dirname(dirname(__FILE__))) . '/backend/includes/functions.php';

$slug = isset($_GET['slug']) ? sanitize($_GET['slug']) : '';

if (empty($slug)) {
    http_response_code(404);
    include dirname(__FILE__) . '/404.php';
    exit();
}

try {
    // 1. Fetch main article details
    $articleStmt = $pdo->prepare("
        SELECT n.*, c.name as cat_name, c.slug as cat_slug, u.username as author_name, u.avatar as author_avatar 
        FROM news n 
        JOIN categories c ON n.category_id = c.id 
        JOIN users u ON n.user_id = u.id 
        WHERE n.slug = ? AND (n.status = 'published' OR (n.status = 'scheduled' AND n.publish_date <= NOW()))
        LIMIT 1
    ");
    $articleStmt->execute([$slug]);
    $article = $articleStmt->fetch();

    if (!$article) {
        http_response_code(404);
        include dirname(__FILE__) . '/404.php';
        exit();
    }

    // 2. Increment Views counter (hardened against page reloads could use cookies, but standard update is fine)
    $updateViews = $pdo->prepare("UPDATE news SET views = views + 1 WHERE id = ?");
    $updateViews->execute([$article['id']]);

    // 3. Fetch Related News (same category)
    $relatedStmt = $pdo->prepare("
        SELECT title, slug, publish_date, views 
        FROM news 
        WHERE category_id = ? AND id != ? AND status = 'published' 
        ORDER BY publish_date DESC LIMIT 3
    ");
    $relatedStmt->execute([$article['category_id'], $article['id']]);
    $relatedNews = $relatedStmt->fetchAll();

    // 4. Fetch Approved Comments
    $commentsStmt = $pdo->prepare("
        SELECT * FROM comments 
        WHERE news_id = ? AND status = 'approved' 
        ORDER BY created_at ASC
    ");
    $commentsStmt->execute([$article['id']]);
    $comments = $commentsStmt->fetchAll();

    // 5. Fetch Inline Ad if active
    $inlineAdStmt = $pdo->query("SELECT * FROM advertisements WHERE position = 'inline' AND status = 'active' LIMIT 1");
    $inlineAd = $sidebarAd = $inlineAdStmt->fetch();

    // Setup SEO parameters for header
    $pageTitle = $article['meta_title'] ?: $article['title'];
    $pageDescription = $article['meta_description'] ?: $article['summary'];
    $pageImage = UPLOAD_URL . 'news/' . $article['featured_image'];
    $pageType = 'article';

    // Structured Schema.org Markup
    $schemaMarkup = '
    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@type": "NewsArticle",
      "headline": "' . esc($article['title']) . '",
      "description": "' . esc($article['summary']) . '",
      "image": ["' . esc($pageImage) . '"],
      "datePublished": "' . date('c', strtotime($article['publish_date'] ?: $article['created_at'])) . '",
      "dateModified": "' . date('c', strtotime($article['updated_at'])) . '",
      "author": {
        "@type": "Person",
        "name": "' . esc($article['author_name']) . '"
      },
      "publisher": {
        "@type": "Organization",
        "name": "' . esc(get_setting('site_name') ?: 'Assam Reports Live') . '"
      }
    }
    </script>';

} catch (PDOException $e) {
    error_log("Article rendering failed: " . $e->getMessage());
    die("Database access failure. Please verify database integrity.");
}

// Include Header
require_once dirname(dirname(__FILE__)) . '/includes/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Breadcrumbs -->
    <nav class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400 mb-6 font-medium">
        <a href="<?php echo BASE_URL; ?>" class="hover:text-indigo-600">Home</a>
        <i class="fa-solid fa-chevron-right text-[8px]"></i>
        <a href="<?php echo BASE_URL . '/category/' . esc($article['cat_slug']); ?>" class="hover:text-indigo-600"><?php echo esc($article['cat_name']); ?></a>
        <i class="fa-solid fa-chevron-right text-[8px]"></i>
        <span class="truncate text-slate-800 dark:text-slate-200"><?php echo esc($article['title']); ?></span>
    </nav>

    <!-- Main Content layout Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        
        <!-- Article Body Column (span 2) -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Article Header -->
            <div class="space-y-4">
                <span class="inline-block px-2.5 py-0.5 text-xs font-bold uppercase bg-indigo-100 text-indigo-700 dark:bg-indigo-950/40 dark:text-indigo-400 rounded">
                    <?php echo esc($article['cat_name']); ?>
                </span>
                
                <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight leading-tight text-slate-900 dark:text-white">
                    <?php echo esc($article['title']); ?>
                </h1>

                <!-- Summary Panel -->
                <p class="text-slate-650 dark:text-slate-400 text-sm leading-relaxed border-l-4 border-indigo-500 pl-4 py-1.5 italic bg-slate-50/50 dark:bg-slate-950/10">
                    <?php echo esc($article['summary']); ?>
                </p>

                <!-- Metadata Row -->
                <div class="flex flex-wrap items-center justify-between gap-4 border-t border-b border-slate-100 dark:border-slate-850 py-3 text-xs text-slate-500 dark:text-slate-400 font-medium">
                    <div class="flex items-center gap-3">
                        <img src="<?php echo UPLOAD_URL_USERS . esc($article['author_avatar'] ?: 'default-avatar.png'); ?>" class="h-9 w-9 rounded-full object-cover">
                        <div>
                            <p class="text-slate-800 dark:text-slate-200 font-bold"><?php echo esc($article['author_name']); ?></p>
                            <p class="text-[10px] text-slate-400">Reporter / Editorial Desk</p>
                        </div>
                    </div>
                    
                    <div class="flex items-center gap-4">
                        <span><i class="fa-regular fa-calendar mr-1.5 text-indigo-500"></i><?php echo date('d M Y, H:i', strtotime($article['publish_date'] ?: $article['created_at'])); ?></span>
                        <span><i class="fa-regular fa-clock mr-1.5 text-indigo-500"></i><?php echo esc($article['reading_time']); ?> min read</span>
                        <span><i class="fa-solid fa-eye mr-1.5 text-indigo-500"></i><?php echo number_format($article['views']); ?> views</span>
                    </div>
                </div>
            </div>

            <!-- Featured Image Cover -->
            <div class="aspect-video rounded-xl bg-slate-900 overflow-hidden flex items-center justify-center text-white relative shadow-sm border border-slate-200 dark:border-slate-800">
                <?php if (!empty($article['featured_image']) && file_exists(UPLOAD_DIR_ABS . 'news/' . $article['featured_image'])): ?>
                    <img src="<?php echo UPLOAD_URL_NEWS . esc($article['featured_image']); ?>" alt="<?php echo esc($article['title']); ?>" class="absolute inset-0 w-full h-full object-cover">
                <?php else: ?>
                    <i class="fa-solid fa-feather-pointed text-6xl text-indigo-500/20 absolute"></i>
                <?php endif; ?>
                <div class="absolute inset-0 bg-indigo-950/10 mix-blend-multiply"></div>
            </div>

            <!-- News Full Content -->
            <div class="prose dark:prose-invert max-w-none text-slate-800 dark:text-slate-200 text-sm leading-relaxed space-y-4">
                <?php echo $article['content']; // Outputting HTML editor values directly ?>
            </div>

            <!-- Responsive Video URL (Embeds if present) -->
            <?php if (!empty($article['video_url'])): ?>
                <?php 
                    // Parse YouTube URL to embed format
                    $embedUrl = '';
                    if (preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/ ]{11})/i', $article['video_url'], $videoMatches)) {
                        $embedUrl = "https://www.youtube.com/embed/" . $videoMatches[1];
                    }
                ?>
                <?php if ($embedUrl): ?>
                    <div class="space-y-3">
                        <h4 class="font-bold text-xs uppercase tracking-wider text-slate-400">Video Report</h4>
                        <div class="aspect-video w-full rounded-xl overflow-hidden shadow-sm border dark:border-slate-800">
                            <iframe src="<?php echo $embedUrl; ?>" class="w-full h-full" frameborder="0" allowfullscreen></iframe>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endif; ?>

            <!-- Attachments downloads -->
            <?php if (!empty($article['attachments'])): ?>
                <div class="p-4 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl space-y-2">
                    <h5 class="text-xs font-bold text-slate-700 dark:text-slate-350">Downloadable Press Releases / Attachments</h5>
                    <a href="<?php echo UPLOAD_URL . 'news/' . esc($article['attachments']); ?>" download class="inline-flex items-center gap-2 text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:underline">
                        <i class="fa-solid fa-file-arrow-down"></i> <?php echo esc($article['attachments']); ?>
                    </a>
                </div>
            <?php endif; ?>

            <!-- Dynamic Inline Ad -->
            <?php if ($inlineAd): ?>
                <div class="my-6">
                    <?php if ($inlineAd['type'] === 'image'): ?>
                        <a href="<?php echo esc($inlineAd['link_url']); ?>" target="_blank" onclick="trackAdClick(<?php echo $inlineAd['id']; ?>)">
                            <img src="<?php echo UPLOAD_URL . 'news/' . esc($inlineAd['image_url']); ?>" class="w-full rounded-lg shadow-sm border border-slate-200 dark:border-slate-800">
                        </a>
                    <?php else: ?>
                        <?php echo $inlineAd['code']; ?>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <!-- Social sharing widgets -->
            <div class="flex items-center gap-3 border-t border-b border-slate-100 dark:border-slate-850 py-4">
                <span class="text-xs font-bold text-slate-400">Share Report:</span>
                <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo urlencode(BASE_URL . '/news/' . $article['slug']); ?>" target="_blank" class="p-2 rounded-lg bg-indigo-50 text-indigo-600 hover:bg-indigo-600 hover:text-white transition-colors text-xs" title="Share on Facebook">
                    <i class="fa-brands fa-facebook-f w-4 text-center"></i>
                </a>
                <a href="https://twitter.com/intent/tweet?url=<?php echo urlencode(BASE_URL . '/news/' . $article['slug']); ?>&text=<?php echo urlencode($article['title']); ?>" target="_blank" class="p-2 rounded-lg bg-indigo-50 text-indigo-600 hover:bg-indigo-600 hover:text-white transition-colors text-xs" title="Share on Twitter">
                    <i class="fa-brands fa-twitter w-4 text-center"></i>
                </a>
                <button onclick="navigator.clipboard.writeText('<?php echo BASE_URL . '/news/' . $article['slug']; ?>'); showToast('Article link copied to clipboard!', 'success')" class="p-2 rounded-lg bg-indigo-50 text-indigo-600 hover:bg-indigo-600 hover:text-white transition-colors text-xs cursor-pointer" title="Copy Link">
                    <i class="fa-solid fa-link w-4 text-center"></i>
                </button>
            </div>

            <!-- Comments Moderator Feed -->
            <div class="space-y-6 pt-6">
                <h3 class="text-lg font-bold flex items-center gap-2">
                    <i class="fa-regular fa-comment text-indigo-500"></i> Readers Discourse (<?php echo count($comments); ?>)
                </h3>
                
                <!-- Comments list -->
                <div class="space-y-4" id="articleCommentsList">
                    <?php if (empty($comments)): ?>
                        <p class="text-xs text-slate-400 py-6" id="noCommentsText">No comments posted yet. Be the first to start the discussion.</p>
                    <?php else: ?>
                        <?php foreach ($comments as $com): ?>
                            <div class="p-4 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl space-y-2">
                                <div class="flex justify-between items-center text-xs">
                                    <span class="font-bold text-slate-800 dark:text-slate-200"><?php echo esc($com['name']); ?></span>
                                    <span class="text-slate-450 text-[10px] text-slate-400"><?php echo date('d M Y, H:i', strtotime($com['created_at'])); ?></span>
                                </div>
                                <p class="text-xs text-slate-650 dark:text-slate-355 leading-relaxed"><?php echo esc($com['content']); ?></p>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <!-- Submit comment Form -->
                <div class="bg-white border border-slate-200 dark:border-slate-800 dark:bg-slate-950/20 p-5 rounded-2xl space-y-4">
                    <h4 class="font-bold text-sm">Post a Comment</h4>
                    <form id="articleCommentForm" class="space-y-4">
                        <input type="hidden" name="news_id" value="<?php echo $article['id']; ?>">
                        
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Your Name</label>
                                <input type="text" name="name" required 
                                    class="w-full px-3 py-2 text-xs border border-slate-300 dark:border-slate-800 rounded-lg bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-1 focus:ring-indigo-500">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Email Address</label>
                                <input type="email" name="email" required 
                                    class="w-full px-3 py-2 text-xs border border-slate-300 dark:border-slate-800 rounded-lg bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-1 focus:ring-indigo-500">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Commentary</label>
                            <textarea name="content" rows="4" required 
                                class="w-full px-3 py-2 text-xs border border-slate-300 dark:border-slate-800 rounded-lg bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-1 focus:ring-indigo-500"></textarea>
                        </div>

                        <button type="submit" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-lg transition-colors cursor-pointer flex items-center gap-2">
                            <span>Submit Comment</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Right Related Columns (span 1) -->
        <div class="space-y-8">
            <!-- Related News list -->
            <div class="bg-white border border-slate-200 dark:border-slate-800 dark:bg-slate-950 p-6 rounded-2xl space-y-4">
                <h3 class="font-bold text-sm border-b border-slate-100 dark:border-slate-900 pb-3 text-slate-800 dark:text-slate-200 flex items-center gap-2">
                    <i class="fa-solid fa-list-ul text-indigo-500"></i> Related Reports
                </h3>
                <div class="space-y-4">
                    <?php if (empty($relatedNews)): ?>
                        <p class="text-xs text-slate-400">No related reports found in this category.</p>
                    <?php else: ?>
                        <?php foreach ($relatedNews as $rel): ?>
                            <div class="space-y-1">
                                <h4 class="text-xs font-bold leading-snug hover:text-indigo-600 dark:hover:text-indigo-400">
                                    <a href="<?php echo BASE_URL . '/news/' . esc($rel['slug']); ?>"><?php echo esc($rel['title']); ?></a>
                                </h4>
                                <span class="text-[9px] text-slate-400"><?php echo date('d M Y', strtotime($rel['publish_date'])); ?></span>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- AJAX Comment Submission JavaScript Logic -->
<script>
    document.addEventListener("DOMContentLoaded", function() {
        const comForm = document.getElementById('articleCommentForm');
        if (comForm) {
            comForm.addEventListener('submit', function(e) {
                e.preventDefault();
                const formData = new FormData(comForm);

                // Add action parameters
                formData.append('action', 'submit');

                // Build query params
                const params = new URLSearchParams(formData);

                fetch('<?php echo BASE_URL; ?>/backend/api/comments_actions.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: params.toString()
                })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success') {
                        showToast(data.message || 'Comment submitted for moderation review!', 'success');
                        comForm.reset();
                    } else {
                        showToast(data.message || 'Moderation failure. Please review input fields.', 'error');
                    }
                })
                .catch(err => {
                    console.error(err);
                    showToast('Network error, failed to submit comment.', 'error');
                });
            });
        }
    });
</script>

<?php require_once dirname(dirname(__FILE__)) . '/includes/footer.php'; ?>
