<?php
/**
 * File: index.php
 * Location: index.php (Project Root)
 * Purpose: Front controller and routing engine for all clean visitor URLs.
 */

// Load database connection and global utilities
require_once __DIR__ . '/backend/includes/functions.php';

// Retrieve route query parameter
$route = isset($_GET['route']) ? trim($_GET['route'], '/') : '';

// 1. Maintenance Mode Check
// If site is in maintenance, redirect visitors but allow administrators to log in and use backend
if (get_setting('maintenance_mode') === '1') {
    $isAdminRequest = (strpos($route, 'backend/') === 0 || strpos($route, 'api/') === 0);
    if (!$isAdminRequest && !has_permission('manage_settings')) {
        http_response_code(503);
        // Load maintenance page if exists, otherwise display message
        $maintenanceFile = __DIR__ . '/frontend/pages/maintenance.php';
        if (file_exists($maintenanceFile)) {
            include $maintenanceFile;
        } else {
            echo '<div style="font-family:sans-serif; text-align:center; padding:100px 20px;">';
            echo '<h1>Under Maintenance</h1>';
            echo '<p>We are currently updating our website. Please check back shortly.</p>';
            echo '</div>';
        }
        exit();
    }
}

// 2. Track Visitor Metrics
track_visitor();

// 3. Routing Engine (Front Controller Pattern)
if ($route === '') {
    // Homepage
    include __DIR__ . '/frontend/pages/home.php';
} 
elseif (preg_match('/^news\/([0-9]{4}-[0-9]{2}-[0-9]{2})\/([0-9]+)$/', $route, $matches)) {
    // Article Detail View by Date and ID
    $_GET['id'] = (int)$matches[2];
    include __DIR__ . '/frontend/pages/article.php';
} 
elseif (preg_match('/^category\/([a-zA-Z0-9\-]+)$/', $route, $matches)) {
    // Category news listing
    $_GET['slug'] = sanitize($matches[1]);
    include __DIR__ . '/frontend/pages/category.php';
} 
elseif (preg_match('/^tag\/([a-zA-Z0-9\-]+)$/', $route, $matches)) {
    // Tag filter listing
    $_GET['slug'] = sanitize($matches[1]);
    include __DIR__ . '/frontend/pages/tag.php';
} 
elseif ($route === 'search') {
    // Search page
    include __DIR__ . '/frontend/pages/search.php';
} 
elseif ($route === 'contact') {
    // Contact page
    include __DIR__ . '/frontend/pages/contact.php';
} 
elseif ($route === 'about') {
    // Short redirect to about pages
    $_GET['slug'] = 'about-us';
    include __DIR__ . '/frontend/pages/pages-dynamic.php';
} 
elseif ($route === 'privacy') {
    $_GET['slug'] = 'privacy-policy';
    include __DIR__ . '/frontend/pages/pages-dynamic.php';
} 
elseif ($route === 'terms') {
    $_GET['slug'] = 'terms-conditions';
    include __DIR__ . '/frontend/pages/pages-dynamic.php';
} 
else {
    // Check if the route is a dynamic page slug saved in the database
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT id FROM pages WHERE slug = ? AND status = 'published' LIMIT 1");
        $stmt->execute([$route]);
        $pageExists = $stmt->fetchColumn();

        if ($pageExists) {
            $_GET['slug'] = $route;
            include __DIR__ . '/frontend/pages/pages-dynamic.php';
            exit();
        }
    } catch (PDOException $e) {
        error_log("Route checking failure: " . $e->getMessage());
    }

    // Default: Route not resolved, invoke 404 handler
    http_response_code(404);
    $error404File = __DIR__ . '/frontend/pages/404.php';
    if (file_exists($error404File)) {
        include $error404File;
    } else {
        echo '<div style="font-family:sans-serif; text-align:center; padding:100px 20px;">';
        echo '<h1>404 Not Found</h1>';
        echo '<p>The page you are looking for does not exist.</p>';
        echo '<p><a href="' . BASE_URL . '">Return Home</a></p>';
        echo '</div>';
    }
}
?>
