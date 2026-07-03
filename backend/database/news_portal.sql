-- Database: news_portal
-- Created for XAMPP News Portal CMS project
-- PHP Version: 8+

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `login_logs`;
DROP TABLE IF EXISTS `visitor_statistics`;
DROP TABLE IF EXISTS `featured_news`;
DROP TABLE IF EXISTS `breaking_news`;
DROP TABLE IF EXISTS `contact_messages`;
DROP TABLE IF EXISTS `activity_logs`;
DROP TABLE IF EXISTS `media_library`;
DROP TABLE IF EXISTS `newsletter`;
DROP TABLE IF EXISTS `social_links`;
DROP TABLE IF EXISTS `pages`;
DROP TABLE IF EXISTS `menus`;
DROP TABLE IF EXISTS `advertisements`;
DROP TABLE IF EXISTS `settings`;
DROP TABLE IF EXISTS `comment_replies`;
DROP TABLE IF EXISTS `comments`;
DROP TABLE IF EXISTS `news_tags`;
DROP TABLE IF EXISTS `tags`;
DROP TABLE IF EXISTS `news`;
DROP TABLE IF EXISTS `sub_categories`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `role_permissions`;
DROP TABLE IF EXISTS `permissions`;
DROP TABLE IF EXISTS `roles`;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. roles table
CREATE TABLE `roles` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(50) NOT NULL UNIQUE,
  `description` VARCHAR(255) NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. permissions table
CREATE TABLE `permissions` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL UNIQUE,
  `description` VARCHAR(255) NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. role_permissions pivot table
CREATE TABLE `role_permissions` (
  `role_id` INT NOT NULL,
  `permission_id` INT NOT NULL,
  PRIMARY KEY (`role_id`, `permission_id`),
  FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. users table
CREATE TABLE `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `role_id` INT NOT NULL,
  `status` ENUM('active', 'inactive') DEFAULT 'active',
  `avatar` VARCHAR(255) DEFAULT 'default-avatar.png',
  `remember_token` VARCHAR(255) NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE RESTRICT,
  INDEX `idx_users_role` (`role_id`),
  INDEX `idx_users_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. login_logs table
CREATE TABLE `login_logs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `email` VARCHAR(100) NOT NULL,
  `status` ENUM('success', 'failed') NOT NULL,
  `ip_address` VARCHAR(45) NOT NULL,
  `user_agent` VARCHAR(255) NULL,
  `attempted_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_login_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. categories table
CREATE TABLE `categories` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL UNIQUE,
  `slug` VARCHAR(100) NOT NULL UNIQUE,
  `description` TEXT NULL,
  `image` VARCHAR(255) NULL,
  `parent_id` INT DEFAULT NULL,
  `meta_title` VARCHAR(150) NULL,
  `meta_description` TEXT NULL,
  `keywords` VARCHAR(255) NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`parent_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL,
  INDEX `idx_categories_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. sub_categories table
CREATE TABLE `sub_categories` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `slug` VARCHAR(100) NOT NULL UNIQUE,
  `description` TEXT NULL,
  `category_id` INT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE,
  INDEX `idx_subcategories_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. tags table
CREATE TABLE `tags` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(50) NOT NULL UNIQUE,
  `slug` VARCHAR(50) NOT NULL UNIQUE,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_tags_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. news table
CREATE TABLE `news` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(255) NOT NULL UNIQUE,
  `summary` TEXT NOT NULL,
  `content` LONGTEXT NOT NULL,
  `category_id` INT NOT NULL,
  `sub_category_id` INT DEFAULT NULL,
  `user_id` INT NOT NULL,
  `status` ENUM('draft', 'published', 'scheduled') DEFAULT 'draft',
  `is_featured` TINYINT(1) DEFAULT 0,
  `is_breaking` TINYINT(1) DEFAULT 0,
  `is_sticky` TINYINT(1) DEFAULT 0,
  `featured_image` VARCHAR(255) NOT NULL,
  `meta_title` VARCHAR(150) NULL,
  `meta_description` TEXT NULL,
  `keywords` VARCHAR(255) NULL,
  `publish_date` DATETIME NULL,
  `reading_time` INT DEFAULT 0, -- in minutes
  `views` INT DEFAULT 0,
  `video_url` VARCHAR(255) NULL,
  `attachments` VARCHAR(255) NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE RESTRICT,
  FOREIGN KEY (`sub_category_id`) REFERENCES `sub_categories` (`id`) ON DELETE SET NULL,
  FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  INDEX `idx_news_slug` (`slug`),
  INDEX `idx_news_status` (`status`),
  INDEX `idx_news_publish` (`publish_date`),
  INDEX `idx_news_featured` (`is_featured`),
  INDEX `idx_news_breaking` (`is_breaking`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. news_tags table
CREATE TABLE `news_tags` (
  `news_id` INT NOT NULL,
  `tag_id` INT NOT NULL,
  PRIMARY KEY (`news_id`, `tag_id`),
  FOREIGN KEY (`news_id`) REFERENCES `news` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`tag_id`) REFERENCES `tags` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. comments table
CREATE TABLE `comments` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `news_id` INT NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `content` TEXT NOT NULL,
  `status` ENUM('pending', 'approved', 'rejected', 'spam') DEFAULT 'pending',
  `ip_address` VARCHAR(45) NOT NULL,
  `user_agent` VARCHAR(255) NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`news_id`) REFERENCES `news` (`id`) ON DELETE CASCADE,
  INDEX `idx_comments_news` (`news_id`),
  INDEX `idx_comments_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. comment_replies table
CREATE TABLE `comment_replies` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `comment_id` INT NOT NULL,
  `user_id` INT DEFAULT NULL,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `content` TEXT NOT NULL,
  `status` ENUM('pending', 'approved', 'rejected', 'spam') DEFAULT 'pending',
  `ip_address` VARCHAR(45) NOT NULL,
  `user_agent` VARCHAR(255) NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`comment_id`) REFERENCES `comments` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  INDEX `idx_replies_comment` (`comment_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 13. settings table
CREATE TABLE `settings` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `key_name` VARCHAR(100) NOT NULL UNIQUE,
  `value` LONGTEXT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 14. advertisements table
CREATE TABLE `advertisements` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(100) NOT NULL,
  `position` ENUM('header', 'sidebar', 'footer', 'inline', 'popup') NOT NULL,
  `type` ENUM('image', 'code') DEFAULT 'image',
  `image_url` VARCHAR(255) NULL,
  `link_url` VARCHAR(255) NULL,
  `code` TEXT NULL,
  `status` ENUM('active', 'inactive') DEFAULT 'active',
  `views` INT DEFAULT 0,
  `clicks` INT DEFAULT 0,
  `start_date` DATE NULL,
  `end_date` DATE NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_ads_position` (`position`),
  INDEX `idx_ads_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 15. menus table
CREATE TABLE `menus` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(100) NOT NULL,
  `link` VARCHAR(255) NOT NULL,
  `parent_id` INT DEFAULT NULL,
  `sort_order` INT DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`parent_id`) REFERENCES `menus` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 16. pages table
CREATE TABLE `pages` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(150) NOT NULL,
  `slug` VARCHAR(150) NOT NULL UNIQUE,
  `content` LONGTEXT NOT NULL,
  `meta_title` VARCHAR(150) NULL,
  `meta_description` TEXT NULL,
  `keywords` VARCHAR(255) NULL,
  `status` ENUM('draft', 'published') DEFAULT 'draft',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_pages_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 17. social_links table
CREATE TABLE `social_links` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(50) NOT NULL,
  `url` VARCHAR(255) NOT NULL,
  `icon` VARCHAR(50) NULL,
  `status` ENUM('active', 'inactive') DEFAULT 'active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 18. newsletter table
CREATE TABLE `newsletter` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `status` ENUM('subscribed', 'unsubscribed') DEFAULT 'subscribed',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_newsletter_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 19. media_library table
CREATE TABLE `media_library` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `filename` VARCHAR(255) NOT NULL,
  `filepath` VARCHAR(255) NOT NULL,
  `filetype` VARCHAR(50) NOT NULL,
  `filesize` INT NOT NULL,
  `user_id` INT NOT NULL,
  `folder_name` VARCHAR(100) DEFAULT 'General',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  INDEX `idx_media_folder` (`folder_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 20. activity_logs table
CREATE TABLE `activity_logs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT DEFAULT NULL,
  `action` VARCHAR(100) NOT NULL,
  `details` TEXT NULL,
  `ip_address` VARCHAR(45) NOT NULL,
  `user_agent` VARCHAR(255) NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 21. contact_messages table
CREATE TABLE `contact_messages` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `subject` VARCHAR(150) NOT NULL,
  `message` TEXT NOT NULL,
  `status` ENUM('unread', 'read', 'replied') DEFAULT 'unread',
  `ip_address` VARCHAR(45) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 22. breaking_news table
CREATE TABLE `breaking_news` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `news_id` INT DEFAULT NULL,
  `title` VARCHAR(255) NOT NULL,
  `start_time` DATETIME NOT NULL,
  `end_time` DATETIME NOT NULL,
  `status` ENUM('active', 'inactive') DEFAULT 'active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`news_id`) REFERENCES `news` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 23. featured_news table
CREATE TABLE `featured_news` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `news_id` INT NOT NULL,
  `sort_order` INT DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`news_id`) REFERENCES `news` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 24. visitor_statistics table
CREATE TABLE `visitor_statistics` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `ip_address` VARCHAR(45) NOT NULL,
  `page_url` VARCHAR(255) NOT NULL,
  `referrer` VARCHAR(255) NULL,
  `user_agent` VARCHAR(255) NULL,
  `visit_date` DATE NOT NULL,
  `visit_time` TIME NOT NULL,
  `country` VARCHAR(100) DEFAULT 'Unknown',
  INDEX `idx_stats_date` (`visit_date`),
  INDEX `idx_stats_ip` (`ip_address`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================
-- SEED DATA
-- ==========================================

-- Seed Roles
INSERT INTO `roles` (`id`, `name`, `description`) VALUES
(1, 'Super Admin', 'Full access to all settings, system modules, and user roles.'),
(2, 'Admin', 'Administrative operations access, user management, and configuration.'),
(3, 'Editor', 'Moderation of articles, comments, categories, and tags.'),
(4, 'Reporter', 'Content creation, draft submissions, media library access.'),
(5, 'Author', 'Write and publish articles under their own profile.'),
(6, 'Subscriber', 'Frontend comment privilege and profile management.');

-- Seed Permissions
INSERT INTO `permissions` (`id`, `name`, `description`) VALUES
(1, 'manage_settings', 'Modify system settings, configurations, layouts, and menus.'),
(2, 'manage_users', 'Add, modify, activate, and suspend users and modify roles.'),
(3, 'delete_users', 'Permanently remove user logs and subscriber profiles.'),
(4, 'manage_categories', 'Create, update, and remove categories and subcategories.'),
(5, 'publish_news', 'Directly publish news articles, schedules, breaking, and featured.'),
(6, 'create_news', 'Draft and submit articles for review.'),
(7, 'edit_all_news', 'Edit any news article by any author.'),
(8, 'delete_news', 'Remove news posts permanently.'),
(9, 'moderate_comments', 'Approve, reject, reply, or spam mark frontend comments.'),
(10, 'manage_media', 'Upload, view, and delete items in the media library.'),
(11, 'manage_newsletter', 'Export, add, or delete subscriptions.'),
(12, 'manage_advertisements', 'Manage advertisement placements and track metrics.');

-- Seed Role Permissions mappings
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES
(1,1),(1,2),(1,3),(1,4),(1,5),(1,6),(1,7),(1,8),(1,9),(1,10),(1,11),(1,12),
(2,2),(2,4),(2,5),(2,6),(2,7),(2,8),(2,9),(2,10),(2,11),(2,12),
(3,4),(3,5),(3,6),(3,7),(3,8),(3,9),(3,10),
(4,6),(4,10),
(5,5),(5,6),(5,10);

-- Seed Default Users
-- Default Super Admin: Username `admin`, Password `Admin@123`
INSERT INTO `users` (`id`, `username`, `email`, `password`, `role_id`, `status`, `avatar`) VALUES
(1, 'admin', 'admin@newsportal.com', '$2y$12$f4NH2AIsg57RkWItjInG5.0ITqjic7YqH/cgUDPCH5RuJd2Zsqdn.', 1, 'active', 'default-avatar.png');

-- Seed System Settings
INSERT INTO `settings` (`key_name`, `value`) VALUES
('site_name', 'Assam Reports Live'),
('site_tagline', 'Your reliable news and media resource'),
('site_description', 'Latest breaking news, politics, entertainment, technology, and sports reports live.'),
('site_email', 'contact@assamreportslive.com'),
('site_phone', '+91 98765 43210'),
('site_address', 'Guwahati, Assam, India'),
('timezone', 'Asia/Kolkata'),
('maintenance_mode', '0'),
('allow_comments', '1'),
('auto_approve_comments', '0'),
('session_timeout', '1800'),
('items_per_page', '10'),
('logo_light', 'logo-light.png'),
('logo_dark', 'logo-dark.png'),
('favicon', 'favicon.ico'),
('facebook_url', 'https://facebook.com/assamreportslive'),
('twitter_url', 'https://twitter.com/assamreportslive'),
('instagram_url', 'https://instagram.com/assamreportslive'),
('youtube_url', 'https://youtube.com/assamreportslive');

-- Seed Categories
INSERT INTO `categories` (`id`, `name`, `slug`, `description`, `parent_id`, `meta_title`, `meta_description`) VALUES
(1, 'Politics', 'politics', 'Regional and national political reports.', NULL, 'Political News | Assam Reports Live', 'Get political updates from regional & national stages.'),
(2, 'Sports', 'sports', 'Cricket, Football, and other athletic updates.', NULL, 'Sports Reports', 'Get latest sports, tournament fixtures, and rankings.'),
(3, 'Technology', 'technology', 'Tech reviews, gadgets, and software releases.', NULL, 'Technology updates', 'Keep track of the fast-paced tech space.'),
(4, 'Entertainment', 'entertainment', 'Cinema, music, celebrity gossip, and local festivals.', NULL, 'Entertainment Hub', 'Showbiz reports, movies, updates, and more.');

-- Seed Sub categories
INSERT INTO `sub_categories` (`id`, `name`, `slug`, `description`, `category_id`) VALUES
(1, 'Regional Assembly', 'regional-assembly', 'Assam state legislative assembly updates.', 1),
(2, 'Cricket', 'cricket', 'IPL and international matches.', 2),
(3, 'Smartphones', 'smartphones', 'Mobile launches and reviews.', 3);

-- Seed Dynamic Pages
INSERT INTO `pages` (`title`, `slug`, `content`, `meta_title`, `meta_description`, `status`) VALUES
('About Us', 'about-us', '<p>Welcome to Assam Reports Live. We deliver accurate, factual, and prompt news from the heart of Northeast India.</p>', 'About Assam Reports Live', 'Learn about our agency, history and reporters.', 'published'),
('Privacy Policy', 'privacy-policy', '<p>Your privacy is important to us. Read how we protect and handle your personal metadata.</p>', 'Privacy Policy - Assam Reports Live', 'Privacy policy constraints.', 'published'),
('Terms & Conditions', 'terms-conditions', '<p>Please read our terms carefully before using our digital portals.</p>', 'Terms of Service', 'Terms of Service details.', 'published');

-- Seed Menu Links
INSERT INTO `menus` (`id`, `title`, `link`, `parent_id`, `sort_order`) VALUES
(1, 'Home', 'index.php', NULL, 1),
(2, 'Politics', 'category.php?slug=politics', NULL, 2),
(3, 'Sports', 'category.php?slug=sports', NULL, 3),
(4, 'Technology', 'category.php?slug=technology', NULL, 4),
(5, 'About', 'page.php?slug=about-us', NULL, 5),
(6, 'Contact', 'contact.php', NULL, 6);

-- Seed Advertisements placeholders
INSERT INTO `advertisements` (`title`, `position`, `type`, `image_url`, `link_url`, `code`, `status`) VALUES
('Header Leaderboard', 'header', 'image', 'placeholder-header-ad.png', 'https://google.com', NULL, 'active'),
('Sidebar Square Ad', 'sidebar', 'image', 'placeholder-sidebar-ad.png', 'https://google.com', NULL, 'active'),
('Inline Article Ad', 'inline', 'code', NULL, NULL, '<div class=\"p-4 bg-slate-100 text-center text-xs dark:bg-slate-800 text-slate-400 border border-dashed border-slate-300 rounded\">Sponsor Content - Advertisements Banner</div>', 'active');
