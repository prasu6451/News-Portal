<?php
/**
 * File: newsletter.php
 * Location: backend/api/newsletter.php
 * Purpose: API endpoint managing newsletter subscribers subscription registrations.
 */

require_once dirname(dirname(__FILE__)) . '/includes/functions.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method Not Allowed']);
    exit();
}

$action = sanitize($_POST['action'] ?? '');
$email = sanitize($_POST['email'] ?? '');

if ($action === 'subscribe') {
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['status' => 'error', 'message' => 'Please provide a valid email address.']);
        exit();
    }

    try {
        global $pdo;

        // Check if subscriber exists
        $stmt = $pdo->prepare("SELECT id, status FROM newsletter WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $existing = $stmt->fetch();

        if ($existing) {
            if ($existing['status'] === 'subscribed') {
                echo json_encode(['status' => 'success', 'message' => 'You are already subscribed to our newsletter!']);
                exit();
            } else {
                // Reactivate subscription
                $upStmt = $pdo->prepare("UPDATE newsletter SET status = 'subscribed', updated_at = CURRENT_TIMESTAMP WHERE id = ?");
                $upStmt->execute([$existing['id']]);
                echo json_encode(['status' => 'success', 'message' => 'Thank you! Your newsletter subscription has been reactivated.']);
                exit();
            }
        }

        // Insert new subscriber record
        $insStmt = $pdo->prepare("INSERT INTO newsletter (email, status) VALUES (?, 'subscribed')");
        $success = $insStmt->execute([$email]);

        if ($success) {
            echo json_encode(['status' => 'success', 'message' => 'Thank you! You have successfully subscribed to our newsletter updates.']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to register subscription. Please retry.']);
        }

    } catch (PDOException $e) {
        error_log("Newsletter subscription failed: " . $e->getMessage());
        echo json_encode(['status' => 'error', 'message' => 'Database error registering subscription.']);
    }
} 
else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid action command.']);
}
?>
