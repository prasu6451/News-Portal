<?php
/**
 * File: media.php
 * Location: backend/api/media.php
 * Purpose: Secure Media Manager API endpoint to upload, delete, and list catalog assets.
 */

require_once dirname(dirname(__FILE__)) . '/includes/functions.php';

header('Content-Type: application/json');

init_secure_session();

// Lock down API access to authenticated users with media permissions
if (!has_permission('manage_media')) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized: Access is restricted.']);
    exit();
}

$action = sanitize($_POST['action'] ?? $_GET['action'] ?? '');

try {
    global $pdo;

    // 1. Upload Action Handler
    if ($action === 'upload') {
        // Verify CSRF
        $csrfToken = $_POST[CSRF_KEY] ?? '';
        if (!verify_csrf_token($csrfToken)) {
            echo json_encode(['status' => 'error', 'message' => 'CSRF verification failed.']);
            exit();
        }

        if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
            echo json_encode(['status' => 'error', 'message' => 'No file uploaded or upload error occurred.']);
            exit();
        }

        $file = $_FILES['file'];
        $maxSize = 10 * 1024 * 1024; // 10MB limit
        $allowedExts = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf'];

        // File size check
        if ($file['size'] > $maxSize) {
            echo json_encode(['status' => 'error', 'message' => 'File size exceeds maximum limit of 10MB.']);
            exit();
        }

        // File extension check
        $origName = sanitize($file['name']);
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));

        if (!in_array($ext, $allowedExts)) {
            echo json_encode(['status' => 'error', 'message' => 'Unsupported file format. Allowed formats: JPG, PNG, WEBP, GIF, PDF.']);
            exit();
        }

        // Validate MIME type against extension
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);
        } else {
            $mime = $file['type'];
        }

        $allowedMimes = [
            'image/jpeg', 'image/png', 'image/gif', 'image/webp', 'application/pdf'
        ];
        if (!in_array($mime, $allowedMimes)) {
            echo json_encode(['status' => 'error', 'message' => 'File MIME validation failed. File content does not match extension.']);
            exit();
        }

        // Create uploads folder if missing
        $targetFolder = 'news'; // default
        $uploadPath = UPLOAD_DIR_ABS . $targetFolder . '/';
        if (!is_dir($uploadPath)) {
            mkdir($uploadPath, 0755, true);
        }

        // Generate clean unique filename
        $newFilename = bin2hex(random_bytes(16)) . '.' . $ext;
        $destination = $uploadPath . $newFilename;

        if (move_uploaded_file($file['tmp_name'], $destination)) {
            // Save info into database
            $relativeUrl = $newFilename;
            $userId = $_SESSION['user_id'];
            $folderName = sanitize($_POST['folder'] ?? 'General');

            $stmt = $pdo->prepare("
                INSERT INTO media_library (filename, filepath, filetype, filesize, user_id, folder_name) 
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$origName, $relativeUrl, $mime, $file['size'], $userId, $folderName]);

            log_activity('media_uploaded', "Uploaded media file: " . $origName);

            echo json_encode([
                'status' => 'success',
                'message' => 'File uploaded successfully!',
                'filename' => $newFilename,
                'url' => UPLOAD_URL_NEWS . $newFilename
            ]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to save file to disk. Check directory permissions.']);
        }
        exit();
    }

    // 2. Delete Action Handler
    elseif ($action === 'delete') {
        $csrfToken = $_POST[CSRF_KEY] ?? '';
        if (!verify_csrf_token($csrfToken)) {
            echo json_encode(['status' => 'error', 'message' => 'CSRF verification failed.']);
            exit();
        }

        $mediaId = (int)($_POST['media_id'] ?? 0);
        if ($mediaId <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid Media record ID.']);
            exit();
        }

        // Retrieve filepath from DB
        $stmt = $pdo->prepare("SELECT filepath, filename FROM media_library WHERE id = ? LIMIT 1");
        $stmt->execute([$mediaId]);
        $media = $stmt->fetch();

        if (!$media) {
            echo json_encode(['status' => 'error', 'message' => 'Media record not found in library database.']);
            exit();
        }

        $physicalFile = UPLOAD_DIR_ABS . 'news/' . $media['filepath'];

        // Physically delete file
        if (file_exists($physicalFile)) {
            unlink($physicalFile);
        }

        // Delete DB record
        $delStmt = $pdo->prepare("DELETE FROM media_library WHERE id = ?");
        $delStmt->execute([$mediaId]);

        log_activity('media_deleted', "Deleted media file: " . $media['filename']);

        echo json_encode(['status' => 'success', 'message' => 'Asset deleted from library and server memory successfully.']);
        exit();
    }

    // 3. List Action Handler
    elseif ($action === 'list') {
        $search = sanitize($_GET['search'] ?? '');
        $folder = sanitize($_GET['folder'] ?? '');

        $sql = "
            SELECT m.*, u.username as creator 
            FROM media_library m 
            JOIN users u ON m.user_id = u.id 
            WHERE 1=1
        ";
        $params = [];

        if (!empty($search)) {
            $sql .= " AND m.filename LIKE ?";
            $params[] = "%$search%";
        }

        if (!empty($folder) && $folder !== 'All') {
            $sql .= " AND m.folder_name = ?";
            $params[] = $folder;
        }

        $sql .= " ORDER BY m.created_at DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $assets = $stmt->fetchAll();

        // Standardize URLs before outputting JSON
        $formattedAssets = [];
        foreach ($assets as $asset) {
            $asset['file_url'] = UPLOAD_URL_NEWS . $asset['filepath'];
            $asset['formatted_size'] = round($asset['filesize'] / 1024, 1) . ' KB';
            $formattedAssets[] = $asset;
        }

        echo json_encode(['status' => 'success', 'assets' => $formattedAssets]);
        exit();
    }

    // 4. Fallback for invalid commands
    else {
        echo json_encode(['status' => 'error', 'message' => 'Invalid action command path.']);
        exit();
    }

} catch (PDOException $e) {
    error_log("Media API Database Exception: " . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Database error occurred.']);
}
?>
