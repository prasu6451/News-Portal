<?php
/**
 * File: comments_actions.php
 * Location: backend/api/comments_actions.php
 * Purpose: API endpoint managing comment creation, administrative moderation status transitions, and deletions.
 */

require_once dirname(dirname(__FILE__)) . '/includes/functions.php';

header('Content-Type: application/json');

// Handle AJAX POST requests only
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method Not Allowed']);
    exit();
}

$action = sanitize($_POST['action'] ?? '');

// 1. Visitor Comment Submission Action
if ($action === 'submit') {
    $newsId = (int)($_POST['news_id'] ?? 0);
    $name = sanitize($_POST['name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $content = sanitize($_POST['content'] ?? '');
    $ip = get_client_ip();
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';

    if ($newsId <= 0 || empty($name) || empty($email) || empty($content)) {
        echo json_encode(['status' => 'error', 'message' => 'Please provide all required fields.']);
        exit();
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid email address form.']);
        exit();
    }

    try {
        global $pdo;
        // Verify news article exists and is published
        $chkNews = $pdo->prepare("SELECT id FROM news WHERE id = ? AND status = 'published' LIMIT 1");
        $chkNews->execute([$newsId]);
        if (!$chkNews->fetch()) {
            echo json_encode(['status' => 'error', 'message' => 'Article not found.']);
            exit();
        }

        // Determine initial comment status based on site settings
        $autoApprove = get_setting('auto_approve_comments') === '1';
        $initialStatus = $autoApprove ? 'approved' : 'pending';

        $stmt = $pdo->prepare("
            INSERT INTO comments (news_id, name, email, content, status, ip_address, user_agent) 
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $success = $stmt->execute([$newsId, $name, $email, $content, $initialStatus, $ip, $userAgent]);

        if ($success) {
            $msg = $autoApprove ? 'Your comment has been published.' : 'Your comment has been submitted and is awaiting moderation.';
            echo json_encode(['status' => 'success', 'message' => $msg]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to log comment. Please try again.']);
        }
    } catch (PDOException $e) {
        error_log("Comment creation failed: " . $e->getMessage());
        echo json_encode(['status' => 'error', 'message' => 'Database failure.']);
    }
    exit();
}

// 2. Admin Moderation Actions (Requires Authentication)
init_secure_session();

// Lock down moderation actions to users with 'moderate_comments' permission
if (!has_permission('moderate_comments')) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access.']);
    exit();
}

// Verify CSRF
$csrfToken = $_POST[CSRF_KEY] ?? '';
if (!verify_csrf_token($csrfToken)) {
    echo json_encode(['status' => 'error', 'message' => 'CSRF verification failed.']);
    exit();
}

$commentId = (int)($_POST['comment_id'] ?? 0);

if ($commentId <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid comment ID.']);
    exit();
}

if ($action === 'approved' || $action === 'spam' || $action === 'rejected') {
    try {
        global $pdo;
        $stmt = $pdo->prepare("UPDATE comments SET status = ? WHERE id = ?");
        $success = $stmt->execute([$action, $commentId]);

        if ($success) {
            log_activity('comment_moderated', "Comment ID $commentId status changed to: $action");
            echo json_encode(['status' => 'success', 'message' => 'Comment updated to ' . $action]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed updating comment status.']);
        }
    } catch (PDOException $e) {
        error_log("Comment moderation action failed: " . $e->getMessage());
        echo json_encode(['status' => 'error', 'message' => 'Database failure.']);
    }
    exit();
} 
elseif ($action === 'delete') {
    try {
        global $pdo;
        $stmt = $pdo->prepare("DELETE FROM comments WHERE id = ?");
        $success = $stmt->execute([$commentId]);

        if ($success) {
            log_activity('comment_deleted', "Comment ID $commentId permanently removed.");
            echo json_encode(['status' => 'success', 'message' => 'Comment deleted successfully.']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to delete comment.']);
        }
    } catch (PDOException $e) {
        error_log("Comment deletion failed: " . $e->getMessage());
        echo json_encode(['status' => 'error', 'message' => 'Database failure.']);
    }
    exit();
} 
else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid action command.']);
    exit();
}
?>
