<?php
/**
 * File: ads.php
 * Location: backend/api/ads.php
 * Purpose: API endpoint managing click tracking metrics for advertisements placements.
 */

require_once dirname(dirname(__FILE__)) . '/includes/functions.php';

header('Content-Type: application/json');

$action = isset($_GET['action']) ? sanitize($_GET['action']) : '';
$adId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($adId <= 0) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Invalid Advertisement ID.']);
    exit();
}

if ($action === 'click') {
    try {
        global $pdo;
        // Increment the click counter for this advertisement
        $stmt = $pdo->prepare("UPDATE advertisements SET clicks = clicks + 1 WHERE id = ?");
        $success = $stmt->execute([$adId]);

        if ($success) {
            echo json_encode(['status' => 'success', 'message' => 'Advertisement click logged successfully.']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to record click metric.']);
        }
    } catch (PDOException $e) {
        error_log("Failed tracking ad metrics click: " . $e->getMessage());
        echo json_encode(['status' => 'error', 'message' => 'Database tracking error.']);
    }
} 
else {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Invalid action command.']);
}
?>
