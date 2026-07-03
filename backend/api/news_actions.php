<?php
/**
 * File: news_actions.php
 * Location: backend/api/news_actions.php
 * Purpose: API backend controller to create, modify, or delete news articles.
 */

require_once dirname(dirname(__FILE__)) . '/includes/functions.php';

header('Content-Type: application/json');

init_secure_session();

// Verify user is authenticated
if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Unauthenticated access.']);
    exit();
}

$action = sanitize($_POST['action'] ?? $_GET['action'] ?? '');

try {
    global $pdo;

    // 1. Create or Modify News Article Action
    if ($action === 'save') {
        // Verify CSRF
        $csrfToken = $_POST[CSRF_KEY] ?? '';
        if (!verify_csrf_token($csrfToken)) {
            echo json_encode(['status' => 'error', 'message' => 'CSRF verification failed.']);
            exit();
        }

        $newsId = (int)($_POST['news_id'] ?? 0);
        $title = sanitize($_POST['title'] ?? '');
        $summary = sanitize($_POST['summary'] ?? '');
        $content = $_POST['content'] ?? ''; // Keep HTML content raw but escaped on rendering
        $categoryId = (int)($_POST['category_id'] ?? 0);
        $subCategoryId = (int)($_POST['sub_category_id'] ?? 0) ?: null;
        $status = sanitize($_POST['status'] ?? 'draft');
        $isFeatured = isset($_POST['is_featured']) ? 1 : 0;
        $isBreaking = isset($_POST['is_breaking']) ? 1 : 0;
        $isSticky = isset($_POST['is_sticky']) ? 1 : 0;
        $featuredImage = sanitize($_POST['featured_image'] ?? 'default-news.png');
        $videoUrl = sanitize($_POST['video_url'] ?? '');
        $attachments = sanitize($_POST['attachments'] ?? '');

        // SEO Fields
        $metaTitle = sanitize($_POST['meta_title'] ?? '');
        $metaDescription = sanitize($_POST['meta_description'] ?? '');
        $keywords = sanitize($_POST['keywords'] ?? '');

        // Validation checks
        if (empty($title) || empty($summary) || empty($content) || $categoryId <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Please fill in all required fields (Title, Summary, Content, Category).']);
            exit();
        }

        // Validate permissions for Creation/Editing
        if ($newsId === 0) {
            // Creation
            if (!has_permission('create_news')) {
                echo json_encode(['status' => 'error', 'message' => 'Unauthorized: You do not have permissions to create articles.']);
                exit();
            }
            $userId = $_SESSION['user_id'];
        } else {
            // Editing - Verify ownership if not possessing edit_all_news
            $ownerStmt = $pdo->prepare("SELECT user_id FROM news WHERE id = ? LIMIT 1");
            $ownerStmt->execute([$newsId]);
            $ownerId = $ownerStmt->fetchColumn();

            if (!$ownerId) {
                echo json_encode(['status' => 'error', 'message' => 'Article not found.']);
                exit();
            }

            $isOwner = ((int)$ownerId === (int)$_SESSION['user_id']);
            if (!$isOwner && !has_permission('edit_all_news')) {
                echo json_encode(['status' => 'error', 'message' => 'Unauthorized: You can only edit your own articles.']);
                exit();
            }
            $userId = $ownerId;
        }

        // Restrict publishing permissions
        if ($status === 'published' || $status === 'scheduled') {
            if (!has_permission('publish_news')) {
                // Force to draft status if no publish permission
                $status = 'draft';
            }
        }

        // Handle publish date
        $publishDate = !empty($_POST['publish_date']) ? date('Y-m-d H:i:s', strtotime($_POST['publish_date'])) : date('Y-m-d H:i:s');
        if ($status === 'scheduled' && strtotime($publishDate) <= time()) {
            // Auto force to published if scheduled date is in the past
            $status = 'published';
        }

        // Generate dynamic unique Slug (UTF-8 friendly to support Assamese)
        $slugSource = mb_strtolower(trim(preg_replace('/[^\p{L}\p{N}]+/u', '-', $title)), 'UTF-8');
        $slug = trim($slugSource, '-');
        if (empty($slug)) {
            $slug = 'post-' . time();
        }

        // Verify slug uniqueness
        $slugStmt = $pdo->prepare("SELECT id FROM news WHERE slug = ? AND id != ? LIMIT 1");
        $slugStmt->execute([$slug, $newsId]);
        if ($slugStmt->fetch()) {
            $slug .= '-' . time();
        }

        // Calculate reading time
        $readingTime = calculate_reading_time($content);

        // Insert or Update News Record
        if ($newsId === 0) {
            $stmt = $pdo->prepare("
                INSERT INTO news (title, slug, summary, content, category_id, sub_category_id, user_id, status, is_featured, is_breaking, is_sticky, featured_image, meta_title, meta_description, keywords, publish_date, reading_time, video_url, attachments) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $title, $slug, $summary, $content, $categoryId, $subCategoryId, $userId, $status,
                $isFeatured, $isBreaking, $isSticky, $featuredImage, $metaTitle, $metaDescription,
                $keywords, $publishDate, $readingTime, $videoUrl, $attachments
            ]);
            $newsId = $pdo->lastInsertId();
            log_activity('news_created', "Created article: " . $title);
        } else {
            $stmt = $pdo->prepare("
                UPDATE news SET 
                    title = ?, slug = ?, summary = ?, content = ?, category_id = ?, sub_category_id = ?, status = ?, 
                    is_featured = ?, is_breaking = ?, is_sticky = ?, featured_image = ?, meta_title = ?, meta_description = ?, 
                    keywords = ?, publish_date = ?, reading_time = ?, video_url = ?, attachments = ? 
                WHERE id = ?
            ");
            $stmt->execute([
                $title, $slug, $summary, $content, $categoryId, $subCategoryId, $status,
                $isFeatured, $isBreaking, $isSticky, $featuredImage, $metaTitle, $metaDescription,
                $keywords, $publishDate, $readingTime, $videoUrl, $attachments, $newsId
            ]);
            log_activity('news_edited', "Edited article ID $newsId: " . $title);
        }

        // Handle news_tags mapping
        // Clear existing tags
        $delTags = $pdo->prepare("DELETE FROM news_tags WHERE news_id = ?");
        $delTags->execute([$newsId]);

        // Insert new tags
        if (!empty($_POST['tags'])) {
            $tagsInput = explode(',', sanitize($_POST['tags']));
            $tagInsert = $pdo->prepare("INSERT INTO news_tags (news_id, tag_id) VALUES (?, ?)");
            foreach ($tagsInput as $tId) {
                $tId = (int)$tId;
                if ($tId > 0) {
                    $tagInsert->execute([$newsId, $tId]);
                }
            }
        }

        // Handle featured news table record
        $pdo->prepare("DELETE FROM featured_news WHERE news_id = ?")->execute([$newsId]);
        if ($isFeatured) {
            $pdo->prepare("INSERT IGNORE INTO featured_news (news_id, sort_order) VALUES (?, 1)")->execute([$newsId]);
        }

        // Handle breaking news table record
        $pdo->prepare("DELETE FROM breaking_news WHERE news_id = ?")->execute([$newsId]);
        if ($isBreaking) {
            $endTime = date('Y-m-d H:i:s', strtotime('+7 days')); // Ticker lasts for 7 days
            $pdo->prepare("INSERT IGNORE INTO breaking_news (news_id, title, start_time, end_time, status) VALUES (?, ?, NOW(), ?, 'active')")
                ->execute([$newsId, $title, $endTime]);
        }

        echo json_encode([
            'status' => 'success',
            'message' => 'Article saved successfully!',
            'news_id' => $newsId,
            'slug' => $slug
        ]);
        exit();
    }

    // 2. Delete News Article Action
    elseif ($action === 'delete') {
        if (!has_permission('delete_news')) {
            echo json_encode(['status' => 'error', 'message' => 'Unauthorized: You do not have permissions to delete articles.']);
            exit();
        }

        $csrfToken = $_POST[CSRF_KEY] ?? '';
        if (!verify_csrf_token($csrfToken)) {
            echo json_encode(['status' => 'error', 'message' => 'CSRF verification failed.']);
            exit();
        }

        $newsId = (int)($_POST['news_id'] ?? 0);
        if ($newsId <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid article ID.']);
            exit();
        }

        // Get title for logging
        $title = $pdo->query("SELECT title FROM news WHERE id = $newsId")->fetchColumn();
        
        $stmt = $pdo->prepare("DELETE FROM news WHERE id = ?");
        $success = $stmt->execute([$newsId]);

        if ($success) {
            log_activity('news_deleted', "Deleted article: " . $title);
            echo json_encode(['status' => 'success', 'message' => 'Article deleted successfully.']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to delete article.']);
        }
        exit();
    }

    // 3. Fallback for invalid commands
    else {
        echo json_encode(['status' => 'error', 'message' => 'Invalid action command path.']);
        exit();
    }

} catch (PDOException $e) {
    error_log("News Action API Failure: " . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Database error occurred: ' . $e->getMessage()]);
}
?>
