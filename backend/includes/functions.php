<?php
/**
 * File: functions.php
 * Location: backend/includes/functions.php
 * Purpose: Secure session initialization, output escaping, CSRF management, logging, settings fetching, visitor tracking, and permission checks.
 */

// Prevent direct file access
if (count(get_included_files()) === 1) {
    http_response_code(403);
    exit("Direct access is forbidden.");
}

require_once dirname(__DIR__) . '/config/database.php';

/**
 * Initializes a secure session with standard hardening.
 */
function init_secure_session() {
    if (session_status() === PHP_SESSION_NONE) {
        // Hardening session cookie policies
        $cookieParams = session_get_cookie_params();
        $isSecure = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') || 
                    (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443);

        session_set_cookie_params([
            'lifetime' => SESSION_EXPIRY,
            'path' => BASE_PATH ?: '/',
            'domain' => $_SERVER['HTTP_HOST'],
            'secure' => $isSecure,
            'httponly' => true,
            'samesite' => 'Lax'
        ]);

        session_start();
    }

    // Check for session hijacking by matching IP and User Agent
    if (isset($_SESSION['CREATED'])) {
        if (time() - $_SESSION['CREATED'] > SESSION_EXPIRY) {
            session_unset();
            session_destroy();
            session_start();
        }
    } else {
        $_SESSION['CREATED'] = time();
    }

    if (isset($_SESSION['USER_AGENT'])) {
        if ($_SESSION['USER_AGENT'] !== $_SERVER['HTTP_USER_AGENT']) {
            session_unset();
            session_destroy();
            session_start();
        }
    } else {
        $_SESSION['USER_AGENT'] = $_SERVER['HTTP_USER_AGENT'];
    }

    if (isset($_SESSION['IP_ADDRESS'])) {
        if ($_SESSION['IP_ADDRESS'] !== get_client_ip()) {
            session_unset();
            session_destroy();
            session_start();
        }
    } else {
        $_SESSION['IP_ADDRESS'] = get_client_ip();
    }
}

/**
 * Gets client IP address safely handling proxies.
 */
function get_client_ip() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        return $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $parts = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        return trim($parts[0]);
    }
    return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
}

/**
 * Escapes HTML output against XSS.
 */
function esc($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Sanitizes input text data.
 */
function sanitize($data) {
    if (is_array($data)) {
        return array_map('sanitize', $data);
    }
    return trim(strip_tags($data ?? ''));
}

/**
 * Generates and returns CSRF token.
 */
function generate_csrf_token() {
    init_secure_session();
    if (empty($_SESSION[CSRF_KEY])) {
        $_SESSION[CSRF_KEY] = bin2hex(random_bytes(32));
    }
    return $_SESSION[CSRF_KEY];
}

/**
 * Verifies if the provided CSRF token matches session token.
 */
function verify_csrf_token($token) {
    init_secure_session();
    if (!isset($_SESSION[CSRF_KEY]) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION[CSRF_KEY], $token);
}

/**
 * Outputs a hidden input field for CSRF in forms.
 */
function csrf_field() {
    return '<input type="hidden" name="' . CSRF_KEY . '" value="' . esc(generate_csrf_token()) . '">';
}

/**
 * Checks if user is authenticated.
 */
function is_logged_in() {
    init_secure_session();
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Checks if user matches a certain role name.
 */
function has_role($role_name) {
    init_secure_session();
    return isset($_SESSION['role_name']) && $_SESSION['role_name'] === $role_name;
}

/**
 * Checks if the current logged-in user possesses a permission.
 */
function has_permission($permission) {
    init_secure_session();
    if (!is_logged_in() || !isset($_SESSION['permissions'])) {
        return false;
    }
    // Super Admin gets access to all permissions immediately
    if (isset($_SESSION['role_name']) && $_SESSION['role_name'] === 'Super Admin') {
        return true;
    }
    return in_array($permission, $_SESSION['permissions']);
}

/**
 * Log activity records for audit trail.
 */
function log_activity($action, $details = null) {
    global $pdo;
    init_secure_session();

    $userId = $_SESSION['user_id'] ?? null;
    $ip = get_client_ip();
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;

    try {
        $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, details, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$userId, $action, $details, $ip, $userAgent]);
    } catch (PDOException $e) {
        error_log("Failed to write activity log: " . $e->getMessage());
    }
}

/**
 * Get setting value from settings database table.
 * Caches settings statically for efficiency during a single script run.
 */
function get_setting($key) {
    global $pdo;
    static $settings_cache = [];

    if (empty($settings_cache)) {
        try {
            $stmt = $pdo->query("SELECT key_name, value FROM settings");
            while ($row = $stmt->fetch()) {
                $settings_cache[$row['key_name']] = $row['value'];
            }
        } catch (PDOException $e) {
            error_log("Settings cache fail: " . $e->getMessage());
        }
    }

    return $settings_cache[$key] ?? null;
}

/**
 * Updates a system setting.
 */
function update_setting($key, $value) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("INSERT INTO settings (key_name, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = ?, updated_at = CURRENT_TIMESTAMP");
        return $stmt->execute([$key, $value, $value]);
    } catch (PDOException $e) {
        error_log("Update setting fail: " . $e->getMessage());
        return false;
    }
}

/**
 * Estimates reading time of an article content.
 */
function calculate_reading_time($content) {
    $wordCount = str_word_count(strip_tags($content));
    $wordsPerMinute = 200;
    $minutes = ceil($wordCount / $wordsPerMinute);
    return max(1, (int)$minutes);
}

/**
 * Tracking visitors statistics securely.
 */
function track_visitor() {
    global $pdo;
    
    // Skip static content requests or AJAX requests if desired, or skip when in admin panel
    if (strpos($_SERVER['REQUEST_URI'], '/backend/') !== false || strpos($_SERVER['REQUEST_URI'], '/api/') !== false) {
        return;
    }

    // Set simple cookie to prevent logging identical user multiple times in a session
    if (isset($_COOKIE['v_tracked'])) {
        return;
    }

    $ip = get_client_ip();
    $pageUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://" . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
    $referrer = $_SERVER['HTTP_REFERER'] ?? null;
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;
    $visitDate = date('Y-m-d');
    $visitTime = date('H:i:s');

    try {
        $stmt = $pdo->prepare("INSERT INTO visitor_statistics (ip_address, page_url, referrer, user_agent, visit_date, visit_time) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$ip, $pageUrl, $referrer, $userAgent, $visitDate, $visitTime]);
        
        // Expiry of track cookie set to 1 hour
        setcookie('v_tracked', '1', time() + 3600, BASE_PATH ?: '/', $_SERVER['HTTP_HOST'], false, true);
    } catch (PDOException $e) {
        error_log("Visitor tracking failed: " . $e->getMessage());
    }
}

/**
 * Redirect utility helper.
 */
function redirect($path) {
    $url = (strpos($path, 'http://') === 0 || strpos($path, 'https://') === 0) ? $path : BASE_URL . '/' . ltrim($path, '/');
    header("Location: " . $url);
    exit();
}

/**
 * Toast flash message setter and getter.
 */
function set_flash_message($type, $message) {
    init_secure_session();
    $_SESSION['flash'] = [
        'type' => $type, // 'success', 'error', 'warning', 'info'
        'message' => $message
    ];
}

function get_flash_message() {
    init_secure_session();
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Generate a safe, language-independent URL for a news article.
 * Uses the date and post ID instead of language-specific slug fields.
 */
function get_news_url($article) {
    if (empty($article)) return BASE_URL;
    $date = !empty($article['publish_date']) ? date('Y-m-d', strtotime($article['publish_date'])) : date('Y-m-d', strtotime($article['created_at']));
    $id = isset($article['id']) ? (int)$article['id'] : (isset($article['news_id']) ? (int)$article['news_id'] : 0);
    return BASE_URL . '/news/' . $date . '/' . $id;
}
?>
