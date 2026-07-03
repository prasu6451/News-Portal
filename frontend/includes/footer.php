<?php
/**
 * File: footer.php
 * Location: frontend/includes/footer.php
 * Purpose: Frontend global footer layout with columns, newsletter subscription, custom alerts/toasts, and theme toggle controls.
 */

// Prevent direct access
if (count(get_included_files()) === 1) {
    http_response_code(403);
    exit("Direct access is forbidden.");
}

$siteName = get_setting('site_name') ?: 'Assam Reports Live';
$siteEmail = get_setting('site_email') ?: 'contact@assamreportslive.com';
$sitePhone = get_setting('site_phone') ?: '+91 98765 43210';
$siteAddress = get_setting('site_address') ?: 'Guwahati, Assam, India';
$fbUrl = get_setting('facebook_url');
$twUrl = get_setting('twitter_url');
$igUrl = get_setting('instagram_url');
$ytUrl = get_setting('youtube_url');

// Query footer ad if active
$footerAd = null;
try {
    $adStmt = $pdo->prepare("SELECT * FROM advertisements WHERE position = 'footer' AND status = 'active' LIMIT 1");
    $adStmt->execute();
    $footerAd = $adStmt->fetch();
} catch (PDOException $e) {
    error_log("Failed to fetch footer ad: " . $e->getMessage());
}
?>
    </main> <!-- Close Main Page Content Wrapper (opened in header.php) -->

    <!-- Dynamic Footer Ad placement -->
    <?php if ($footerAd): ?>
        <div class="bg-slate-100 dark:bg-slate-950 py-6 border-t border-slate-200 dark:border-slate-800 text-center select-none shrink-0">
            <div class="max-w-7xl mx-auto px-4">
                <?php if ($footerAd['type'] === 'image'): ?>
                    <a href="<?php echo esc($footerAd['link_url']); ?>" target="_blank" class="inline-block relative group" onclick="trackAdClick(<?php echo $footerAd['id']; ?>)">
                        <img src="<?php echo UPLOAD_URL . 'news/' . esc($footerAd['image_url']); ?>" alt="<?php echo esc($footerAd['title']); ?>" class="mx-auto rounded-lg shadow-sm border border-slate-200 dark:border-slate-800 max-h-24">
                        <span class="absolute bottom-1 right-1 text-[8px] bg-slate-900/60 text-slate-300 px-1 rounded">Ad</span>
                    </a>
                <?php else: ?>
                    <?php echo $footerAd['code']; // AdSense or raw script code ?>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- 4. Global Site Footer Section -->
    <footer class="bg-slate-550 border-t border-slate-200 dark:border-slate-800 bg-slate-50 text-slate-600 dark:bg-slate-950 dark:text-slate-400 shrink-0">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            
            <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
                <!-- Col 1: About ARL -->
                <div class="space-y-4">
                    <h3 class="font-bold text-slate-900 dark:text-white text-base">Assam Reports Live</h3>
                    <p class="text-xs leading-relaxed">
                        Your trustworthy journalism media portal reporting the latest political updates, sports events, technical reports, and infotainment from Northeast India.
                    </p>
                    <div class="flex items-center gap-3 text-sm">
                        <?php if ($fbUrl): ?><a href="<?php echo esc($fbUrl); ?>" target="_blank" class="hover:text-indigo-600 transition-colors"><i class="fa-brands fa-facebook"></i></a><?php endif; ?>
                        <?php if ($twUrl): ?><a href="<?php echo esc($twUrl); ?>" target="_blank" class="hover:text-indigo-600 transition-colors"><i class="fa-brands fa-twitter"></i></a><?php endif; ?>
                        <?php if ($igUrl): ?><a href="<?php echo esc($igUrl); ?>" target="_blank" class="hover:text-indigo-600 transition-colors"><i class="fa-brands fa-instagram"></i></a><?php endif; ?>
                        <?php if ($ytUrl): ?><a href="<?php echo esc($ytUrl); ?>" target="_blank" class="hover:text-indigo-600 transition-colors"><i class="fa-brands fa-youtube"></i></a><?php endif; ?>
                    </div>
                </div>

                <!-- Col 2: Useful Links -->
                <div class="space-y-4">
                    <h3 class="font-bold text-slate-900 dark:text-white text-sm">Quick Links</h3>
                    <ul class="space-y-2 text-xs">
                        <li><a href="<?php echo BASE_URL; ?>/about" class="hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors">About Us</a></li>
                        <li><a href="<?php echo BASE_URL; ?>/privacy" class="hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors">Privacy Policy</a></li>
                        <li><a href="<?php echo BASE_URL; ?>/terms" class="hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors">Terms of Service</a></li>
                        <li><a href="<?php echo BASE_URL; ?>/contact" class="hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors">Contact Support</a></li>
                    </ul>
                </div>

                <!-- Col 3: Contact Widget -->
                <div class="space-y-4">
                    <h3 class="font-bold text-slate-900 dark:text-white text-sm">Our Desk</h3>
                    <ul class="space-y-2 text-xs">
                        <li class="flex items-start gap-2">
                            <i class="fa-solid fa-location-dot mt-0.5 text-indigo-500"></i>
                            <span><?php echo esc($siteAddress); ?></span>
                        </li>
                        <li class="flex items-center gap-2">
                            <i class="fa-solid fa-phone text-indigo-500"></i>
                            <span><?php echo esc($sitePhone); ?></span>
                        </li>
                        <li class="flex items-center gap-2">
                            <i class="fa-solid fa-envelope text-indigo-500"></i>
                            <span><?php echo esc($siteEmail); ?></span>
                        </li>
                    </ul>
                </div>

                <!-- Col 4: Newsletter Subscriber -->
                <div class="space-y-4">
                    <h3 class="font-bold text-slate-900 dark:text-white text-sm">Stay Updated</h3>
                    <p class="text-xs">Subscribe to our newsletter feed to receive live daily headlines.</p>
                    <form id="newsletterForm" class="space-y-2">
                        <div class="relative">
                            <input type="email" id="newsEmail" placeholder="Enter your email" required 
                                class="w-full px-3 py-2 text-xs border border-slate-300 dark:border-slate-800 rounded-lg bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-1 focus:ring-indigo-500 focus:border-indigo-500">
                            <button type="submit" class="absolute right-1 top-1 px-3 py-1 rounded bg-indigo-600 text-white hover:bg-indigo-700 text-[10px] font-bold transition-colors cursor-pointer">
                                Subscribe
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Footer copyright assertion -->
            <div class="border-t border-slate-200 dark:border-slate-800 mt-12 pt-6 flex flex-col sm:flex-row justify-between items-center gap-4 text-xs">
                <p>&copy; <?php echo date('Y'); ?> <?php echo esc($siteName); ?>. All Rights Reserved.</p>
                <div class="flex items-center gap-2">
                    <span>Designed for XAMPP</span>
                    <span class="h-1 w-1 rounded-full bg-slate-300"></span>
                    <a href="<?php echo BASE_URL; ?>/backend/auth/login.php" class="hover:underline">CMS Console Login</a>
                </div>
            </div>
        </div>
    </footer>

    <!-- Global Toast Notification Element -->
    <div id="toastNotification" class="fixed bottom-5 right-5 z-50 transform translate-y-20 opacity-0 transition-all duration-300 ease-out flex items-center gap-3 p-4 rounded-xl shadow-lg border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-950 text-xs min-w-[280px]">
        <i id="toastIcon" class="fa-solid text-base"></i>
        <div class="flex-1 min-w-0">
            <p id="toastMessage" class="font-semibold"></p>
        </div>
    </div>

    <!-- Frontend Interactive Javascript -->
    <script>
        // 1. Theme Toggle Management
        const feThemeToggle = document.getElementById('frontendThemeToggle');
        const feSunIcon = document.getElementById('feSunIcon');
        const feMoonIcon = document.getElementById('feMoonIcon');

        function updateFrontendThemeIcons() {
            if (document.documentElement.classList.contains('dark')) {
                feSunIcon.classList.remove('hidden');
                feMoonIcon.classList.add('hidden');
            } else {
                feMoonIcon.classList.remove('hidden');
                feSunIcon.classList.add('hidden');
            }
        }
        updateFrontendThemeIcons();

        feThemeToggle.addEventListener('click', () => {
            if (document.documentElement.classList.contains('dark')) {
                document.documentElement.classList.remove('dark');
                localStorage.setItem('theme', 'light');
            } else {
                document.documentElement.classList.add('dark');
                localStorage.setItem('theme', 'dark');
            }
            updateFrontendThemeIcons();
        });

        // 2. Mobile Nav Toggle
        const mobileMenuBtn = document.getElementById('mobileMenuBtn');
        const mobileMenuDrawer = document.getElementById('mobileMenuDrawer');

        mobileMenuBtn.addEventListener('click', () => {
            mobileMenuDrawer.classList.toggle('hidden');
        });

        // 3. Custom Toast Notification Helper
        function showToast(message, type = 'success') {
            const toast = document.getElementById('toastNotification');
            const icon = document.getElementById('toastIcon');
            const msgEl = document.getElementById('toastMessage');

            msgEl.innerText = message;

            // Reset classes
            icon.className = 'fa-solid text-base ';
            toast.className = 'fixed bottom-5 right-5 z-50 transform transition-all duration-300 ease-out flex items-center gap-3 p-4 rounded-xl shadow-lg border ';

            if (type === 'success') {
                icon.classList.add('fa-circle-check', 'text-emerald-500');
                toast.classList.add('bg-emerald-50/90', 'border-emerald-200', 'text-emerald-950', 'dark:bg-emerald-950/20', 'dark:border-emerald-900/30', 'dark:text-emerald-400');
            } else if (type === 'error') {
                icon.classList.add('fa-circle-exclamation', 'text-rose-500');
                toast.classList.add('bg-rose-50/90', 'border-rose-200', 'text-rose-950', 'dark:bg-rose-950/20', 'dark:border-rose-900/30', 'dark:text-rose-400');
            } else {
                icon.classList.add('fa-circle-info', 'text-indigo-500');
                toast.classList.add('bg-indigo-50/90', 'border-indigo-200', 'text-indigo-950', 'dark:bg-indigo-950/20', 'dark:border-indigo-900/30', 'dark:text-indigo-400');
            }

            // Animate In
            toast.classList.remove('translate-y-20', 'opacity-0');

            // Timeout to dismiss
            setTimeout(() => {
                toast.classList.add('translate-y-20', 'opacity-0');
            }, 4000);
        }

        // 4. Newsletter submission handler
        const newsForm = document.getElementById('newsletterForm');
        if (newsForm) {
            newsForm.addEventListener('submit', (e) => {
                e.preventDefault();
                const email = document.getElementById('newsEmail').value;

                fetch('<?php echo BASE_URL; ?>/backend/api/newsletter.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `email=${encodeURIComponent(email)}&action=subscribe`
                })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success') {
                        showToast(data.message || 'Subscribed successfully!', 'success');
                        newsForm.reset();
                    } else {
                        showToast(data.message || 'Subscription failed.', 'error');
                    }
                })
                .catch(err => {
                    showToast('Could not complete submission.', 'error');
                });
            });
        }

        // Ad tracking metric helper
        function trackAdClick(adId) {
            fetch(`<?php echo BASE_URL; ?>/backend/api/ads.php?action=click&id=${adId}`);
        }
    </script>
</body>
</html>
