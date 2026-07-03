<?php
/**
 * File: settings.php
 * Location: backend/admin/settings.php
 * Purpose: Manage system configurations, site settings, social linkages, and advertisement codes.
 */

require_once __DIR__ . '/layout/header.php';

// Verify settings management permissions
require_permission('manage_settings');

$success = '';
$error = '';

// Handle Settings Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF
    $csrfToken = $_POST[CSRF_KEY] ?? '';
    if (!verify_csrf_token($csrfToken)) {
        $error = 'Security token verification failed.';
    } else {
        $formType = sanitize($_POST['form_type'] ?? '');

        // 1. General & System Settings Save
        if ($formType === 'general') {
            $settingsToSave = [
                'site_name', 'site_tagline', 'site_description',
                'site_email', 'site_phone', 'site_address',
                'timezone', 'session_timeout', 'items_per_page',
                'facebook_url', 'twitter_url', 'instagram_url', 'youtube_url',
                'maintenance_mode', 'allow_comments', 'auto_approve_comments'
            ];

            try {
                $pdo->beginTransaction();
                foreach ($settingsToSave as $key) {
                    $val = sanitize($_POST[$key] ?? '');
                    // Handle default fallback value for switches
                    if (in_array($key, ['maintenance_mode', 'allow_comments', 'auto_approve_comments']) && empty($val)) {
                        $val = '0';
                    }
                    update_setting($key, $val);
                }
                $pdo->commit();
                log_activity('settings_updated', 'System general settings updated.');
                $success = 'System configurations updated successfully!';
            } catch (Exception $e) {
                $pdo->rollBack();
                error_log("Failed to update general settings: " . $e->getMessage());
                $error = 'Database error updating settings.';
            }
        }

        // 2. Advertisements Save
        elseif ($formType === 'ads') {
            $positions = ['header', 'sidebar', 'footer', 'inline'];
            try {
                $pdo->beginTransaction();
                $updateAd = $pdo->prepare("
                    UPDATE advertisements 
                    SET type = ?, image_url = ?, link_url = ?, code = ?, status = ? 
                    WHERE position = ?
                ");

                foreach ($positions as $pos) {
                    $type = sanitize($_POST["ad_{$pos}_type"] ?? 'image');
                    $imageUrl = sanitize($_POST["ad_{$pos}_image_url"] ?? '');
                    $linkUrl = sanitize($_POST["ad_{$pos}_link_url"] ?? '');
                    $code = $_POST["ad_{$pos}_code"] ?? ''; // raw code/js allowed for scripts
                    $status = isset($_POST["ad_{$pos}_status"]) ? 'active' : 'inactive';

                    $updateAd->execute([$type, $imageUrl, $linkUrl, $code, $status, $pos]);
                }

                $pdo->commit();
                log_activity('advertisements_updated', 'Sponsorship advertising settings updated.');
                $success = 'Advertisement placements updated successfully!';
            } catch (Exception $e) {
                $pdo->rollBack();
                error_log("Failed to update advertisements settings: " . $e->getMessage());
                $error = 'Database error updating advertisements settings.';
            }
        }
    }
}

// Query all ads currently set
try {
    $adsStmt = $pdo->query("SELECT * FROM advertisements");
    $rawAds = $adsStmt->fetchAll();
    $ads = [];
    foreach ($rawAds as $ad) {
        $ads[$ad['position']] = $ad;
    }
} catch (PDOException $e) {
    error_log("Failed to fetch advertisements: " . $e->getMessage());
    $ads = [];
}
?>

<!-- Title Header -->
<div class="mb-6">
    <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">CMS Configurations</h1>
    <p class="text-xs text-slate-500 dark:text-slate-400">Manage site settings, metadata values, API endpoints, and advertising slots.</p>
</div>

<!-- Output messages -->
<?php if (!empty($error)): ?>
    <div class="mb-4 p-4 rounded-lg bg-rose-50 border border-rose-250 text-rose-800 text-xs dark:bg-rose-950/20 dark:text-rose-400 dark:border-rose-900/30">
        <p class="font-medium"><?php echo esc($error); ?></p>
    </div>
<?php endif; ?>

<?php if (!empty($success)): ?>
    <div class="mb-4 p-4 rounded-lg bg-emerald-50 border border-emerald-250 text-emerald-800 text-xs dark:bg-emerald-950/20 dark:text-emerald-400 dark:border-emerald-900/30">
        <p class="font-medium"><?php echo esc($success); ?></p>
    </div>
<?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
    
    <!-- Left Form: General Settings (span 2) -->
    <div class="lg:col-span-2 space-y-6">
        <div class="bg-white border border-slate-200 dark:border-slate-800 dark:bg-slate-950 p-6 rounded-xl shadow-sm">
            <h3 class="font-semibold text-sm border-b dark:border-slate-850 pb-3 mb-4 text-slate-750 dark:text-slate-350">General System Configurations</h3>
            
            <form action="settings.php" method="POST" class="space-y-6">
                <input type="hidden" name="form_type" value="general">
                <?php echo csrf_field(); ?>

                <!-- Row 1: Site Name & Tagline -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Website Title *</label>
                        <input type="text" name="site_name" value="<?php echo esc(get_setting('site_name')); ?>" required 
                            class="w-full px-3 py-2 text-xs border border-slate-300 dark:border-slate-800 rounded-lg bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Tagline / Pitch *</label>
                        <input type="text" name="site_tagline" value="<?php echo esc(get_setting('site_tagline')); ?>" required 
                            class="w-full px-3 py-2 text-xs border border-slate-300 dark:border-slate-800 rounded-lg bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none">
                    </div>
                </div>

                <!-- Description -->
                <div>
                    <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Default Site Description *</label>
                    <textarea name="site_description" rows="3" required 
                        class="w-full px-3 py-2 text-xs border border-slate-300 dark:border-slate-800 rounded-lg bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none"><?php echo esc(get_setting('site_description')); ?></textarea>
                </div>

                <!-- Contact Coordinates -->
                <div class="border-t dark:border-slate-850 pt-4 space-y-4">
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Office Coordinates</p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Desk Email *</label>
                            <input type="email" name="site_email" value="<?php echo esc(get_setting('site_email')); ?>" required 
                                class="w-full px-3 py-2 text-xs border border-slate-300 dark:border-slate-800 rounded-lg bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Desk Telephone *</label>
                            <input type="text" name="site_phone" value="<?php echo esc(get_setting('site_phone')); ?>" required 
                                class="w-full px-3 py-2 text-xs border border-slate-300 dark:border-slate-800 rounded-lg bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Address *</label>
                        <input type="text" name="site_address" value="<?php echo esc(get_setting('site_address')); ?>" required 
                            class="w-full px-3 py-2 text-xs border border-slate-300 dark:border-slate-800 rounded-lg bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none">
                    </div>
                </div>

                <!-- Limits & Session Configs -->
                <div class="border-t dark:border-slate-850 pt-4 space-y-4">
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">System parameters</p>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Timezone *</label>
                            <input type="text" name="timezone" value="<?php echo esc(get_setting('timezone')); ?>" required 
                                class="w-full px-3 py-2 text-xs border border-slate-300 dark:border-slate-800 rounded-lg bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Session timeout (s) *</label>
                            <input type="number" name="session_timeout" value="<?php echo esc(get_setting('session_timeout')); ?>" required 
                                class="w-full px-3 py-2 text-xs border border-slate-300 dark:border-slate-800 rounded-lg bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Items Per Page *</label>
                            <input type="number" name="items_per_page" value="<?php echo esc(get_setting('items_per_page')); ?>" required 
                                class="w-full px-3 py-2 text-xs border border-slate-300 dark:border-slate-800 rounded-lg bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none">
                        </div>
                    </div>
                </div>

                <!-- Social Links -->
                <div class="border-t dark:border-slate-850 pt-4 space-y-4">
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Social networks</p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-[10px] text-slate-500 mb-1">Facebook URL</label>
                            <input type="text" name="facebook_url" value="<?php echo esc(get_setting('facebook_url')); ?>" 
                                class="w-full px-3 py-1.5 text-xs border border-slate-350 dark:border-slate-800 rounded bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-[10px] text-slate-500 mb-1">Twitter URL</label>
                            <input type="text" name="twitter_url" value="<?php echo esc(get_setting('twitter_url')); ?>" 
                                class="w-full px-3 py-1.5 text-xs border border-slate-350 dark:border-slate-800 rounded bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-[10px] text-slate-500 mb-1">Instagram URL</label>
                            <input type="text" name="instagram_url" value="<?php echo esc(get_setting('instagram_url')); ?>" 
                                class="w-full px-3 py-1.5 text-xs border border-slate-350 dark:border-slate-800 rounded bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-[10px] text-slate-500 mb-1">YouTube Channel URL</label>
                            <input type="text" name="youtube_url" value="<?php echo esc(get_setting('youtube_url')); ?>" 
                                class="w-full px-3 py-1.5 text-xs border border-slate-350 dark:border-slate-800 rounded bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none">
                        </div>
                    </div>
                </div>

                <!-- Toggle Switch Checkboxes -->
                <div class="border-t dark:border-slate-850 pt-6 space-y-4">
                    <label class="flex items-center text-xs select-none">
                        <input type="checkbox" name="maintenance_mode" value="1" <?php echo get_setting('maintenance_mode') === '1' ? 'checked' : ''; ?>
                            class="h-4 w-4 text-indigo-650 focus:ring-brand-500 border-slate-300 dark:border-slate-800 rounded bg-white dark:bg-slate-900">
                        <span class="ml-2 text-slate-700 dark:text-slate-350 font-semibold">Enable Site Maintenance Mode (Blocks public logins)</span>
                    </label>

                    <label class="flex items-center text-xs select-none">
                        <input type="checkbox" name="allow_comments" value="1" <?php echo get_setting('allow_comments') === '1' ? 'checked' : ''; ?>
                            class="h-4 w-4 text-indigo-650 focus:ring-brand-500 border-slate-300 dark:border-slate-800 rounded bg-white dark:bg-slate-900">
                        <span class="ml-2 text-slate-700 dark:text-slate-350 font-semibold">Allow Commentary submissions from visitors</span>
                    </label>

                    <label class="flex items-center text-xs select-none">
                        <input type="checkbox" name="auto_approve_comments" value="1" <?php echo get_setting('auto_approve_comments') === '1' ? 'checked' : ''; ?>
                            class="h-4 w-4 text-indigo-650 focus:ring-brand-500 border-slate-300 dark:border-slate-800 rounded bg-white dark:bg-slate-900">
                        <span class="ml-2 text-slate-700 dark:text-slate-350 font-semibold">Auto-Approve Comments (Bypasses moderation queue)</span>
                    </label>
                </div>

                <!-- Submit Button -->
                <button type="submit" class="w-full py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-lg shadow-sm cursor-pointer transition-colors">
                    Save General Configurations
                </button>
            </form>
        </div>
    </div>

    <!-- Right Form: Advertisements (span 1) -->
    <div class="space-y-6">
        <div class="bg-white border border-slate-200 dark:border-slate-800 dark:bg-slate-950 p-6 rounded-xl shadow-sm">
            <h3 class="font-semibold text-sm border-b dark:border-slate-850 pb-3 mb-4 text-slate-750 dark:text-slate-355 flex items-center gap-2">
                <i class="fa-regular fa-rectangle-ad text-indigo-500 text-base"></i> Ad Placement Slots
            </h3>
            
            <form action="settings.php" method="POST" class="space-y-6">
                <input type="hidden" name="form_type" value="ads">
                <?php echo csrf_field(); ?>

                <!-- Loop through ad slots -->
                <?php 
                    $adPlacements = [
                        'header' => 'Header Banner Ad (728x90)',
                        'sidebar' => 'Sidebar Box Ad (300x250)',
                        'footer' => 'Footer Banner Ad (728x90)',
                        'inline' => 'Inline Article Ad (Custom)'
                    ];

                    foreach ($adPlacements as $pos => $label):
                        $ad = $ads[$pos] ?? [
                            'type' => 'image', 'image_url' => '', 'link_url' => '', 'code' => '', 'status' => 'inactive'
                        ];
                ?>
                    <div class="border border-slate-200 dark:border-slate-850 rounded-lg p-4 space-y-3">
                        <div class="flex justify-between items-center pb-2 border-b dark:border-slate-850">
                            <span class="font-bold text-xs text-slate-800 dark:text-slate-250"><?php echo $label; ?></span>
                            <label class="relative inline-flex items-center cursor-pointer select-none">
                                <input type="checkbox" name="ad_<?php echo $pos; ?>_status" value="active" <?php echo $ad['status'] === 'active' ? 'checked' : ''; ?>
                                    class="h-3.5 w-3.5 text-indigo-650 focus:ring-brand-500 border-slate-300 dark:border-slate-800 rounded bg-white dark:bg-slate-900">
                                <span class="ml-1 text-[10px] font-semibold text-slate-400">Active</span>
                            </label>
                        </div>

                        <div>
                            <label class="block text-[9px] text-slate-500 mb-1">Ad Format Type</label>
                            <select name="ad_<?php echo $pos; ?>_type" onchange="toggleAdInput(this, '<?php echo $pos; ?>')" 
                                class="w-full px-2 py-1 text-xs border border-slate-300 dark:border-slate-800 rounded bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100">
                                <option value="image" <?php echo $ad['type'] === 'image' ? 'selected' : ''; ?>>Cover Image Link</option>
                                <option value="code" <?php echo $ad['type'] === 'code' ? 'selected' : ''; ?>>Custom AdSense / Scripts</option>
                            </select>
                        </div>

                        <!-- Image Inputs Group -->
                        <div id="ad_<?php echo $pos; ?>_image_group" class="<?php echo $ad['type'] === 'code' ? 'hidden' : ''; ?> space-y-2">
                            <div>
                                <label class="block text-[9px] text-slate-500 mb-1">Image Filename</label>
                                <input type="text" name="ad_<?php echo $pos; ?>_image_url" value="<?php echo esc($ad['image_url']); ?>" placeholder="ad-image.png"
                                    class="w-full px-2 py-1 text-xs border border-slate-300 dark:border-slate-850 rounded bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100">
                            </div>
                            <div>
                                <label class="block text-[9px] text-slate-500 mb-1">Target Click URL</label>
                                <input type="text" name="ad_<?php echo $pos; ?>_link_url" value="<?php echo esc($ad['link_url']); ?>" placeholder="https://..."
                                    class="w-full px-2 py-1 text-xs border border-slate-300 dark:border-slate-850 rounded bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100">
                            </div>
                        </div>

                        <!-- Custom script Input Group -->
                        <div id="ad_<?php echo $pos; ?>_code_group" class="<?php echo $ad['type'] === 'image' ? 'hidden' : ''; ?>">
                            <label class="block text-[9px] text-slate-500 mb-1">HTML Code Snippet</label>
                            <textarea name="ad_<?php echo $pos; ?>_code" rows="3" placeholder="Paste custom JS / Google AdSense frame code here"
                                class="w-full p-2 font-mono text-[10px] border border-slate-300 dark:border-slate-850 rounded bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100"><?php echo esc($ad['code']); ?></textarea>
                        </div>
                    </div>
                <?php endforeach; ?>

                <button type="submit" class="w-full py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-lg shadow-sm cursor-pointer transition-colors">
                    Save Ad Configurations
                </button>
            </form>
        </div>
    </div>

</div>

<script>
    document.addEventListener("DOMContentLoaded", function() {
        document.getElementById('breadcrumbCurrentPage').innerText = 'Configurations';
    });

    // Helper toggle image vs script elements dynamically
    function toggleAdInput(selectEl, position) {
        const val = selectEl.value;
        const imgGrp = document.getElementById(`ad_${position}_image_group`);
        const codeGrp = document.getElementById(`ad_${position}_code_group`);

        if (val === 'image') {
            imgGrp.classList.remove('hidden');
            codeGrp.classList.add('hidden');
        } else {
            codeGrp.classList.remove('hidden');
            imgGrp.classList.add('hidden');
        }
    }
</script>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
