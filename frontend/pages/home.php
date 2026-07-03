<?php
/**
 * File: home.php
 * Location: frontend/pages/home.php
 * Purpose: News portal homepage presenting featured sliders, trending sidebar, category sections, and latest news streams.
 */

// Include header layout
require_once dirname(dirname(__FILE__)) . '/includes/header.php';

// Auto-seed news articles if database is completely empty
try {
    $newsCount = $pdo->query("SELECT COUNT(*) FROM news")->fetchColumn();
    if ($newsCount == 0) {
        $sampleArticles = [
            [
                'title' => 'Assam Legislative Assembly Session Set to Begin Next Week',
                'slug' => 'assam-assembly-session-begin-next-week',
                'summary' => 'The upcoming legislative assembly session is expected to table multiple key bills regarding development and administration in Assam.',
                'content' => '<p>The Assam Legislative Assembly is scheduled to commence its budget session starting next Monday. Key legislators and assembly speakers have announced that over 12 legislative reform bills will be introduced during the session, aiming at bolstering rural infrastructure and digital governance across the region.</p><p>Security measures around the assembly complex in Guwahati have been tightened. Speaker Biswajit Daimary chaired a high-level review meeting to oversee security arrangements and coordinate seating arrangements complying with updated protocols.</p>',
                'category_id' => 1, // Politics
                'sub_category_id' => 1, // Regional Assembly
                'user_id' => 1,
                'status' => 'published',
                'is_featured' => 1,
                'is_breaking' => 1,
                'is_sticky' => 1,
                'featured_image' => 'sample-politics.jpg',
                'meta_title' => 'Assam Assembly Session Next Week',
                'meta_description' => 'The budget session of Assam Legislative Assembly is set to begin next week with key bills on governance.',
                'keywords' => 'assam, politics, assembly',
                'publish_date' => date('Y-m-d H:i:s'),
                'reading_time' => 2
            ],
            [
                'title' => 'Top Smartphone Launches Expected in India Under ₹20,000',
                'slug' => 'top-smartphone-launches-india-under-20000',
                'summary' => 'A review of the upcoming smartphones set to disrupt the mid-range budget category in India this month.',
                'content' => '<p>The Indian smartphone market is gearing up for a competitive surge in the mid-range segment. Major technology brands including Xiaomi, Realme, and Motorola are preparing to launch devices offering high refresh-rate OLED displays, 5G capabilities, and fast-charging chipsets below the ₹20,000 threshold.</p><p>We review the rumored specifications, launch timelines, and camera performances of these upcoming models to help you make an informed decision.</p>',
                'category_id' => 3, // Technology
                'sub_category_id' => 3, // Smartphones
                'user_id' => 1,
                'status' => 'published',
                'is_featured' => 1,
                'is_breaking' => 0,
                'is_sticky' => 0,
                'featured_image' => 'sample-tech.jpg',
                'meta_title' => 'Mid Range Smartphone Launches India',
                'meta_description' => 'Upcoming smartphones in India under Rs 20,000 this month. Compare Xiaomi, Realme, and Motorola specs.',
                'keywords' => 'smartphones, tech launches, gadgets',
                'publish_date' => date('Y-m-d H:i:s', strtotime('-1 days')),
                'reading_time' => 3
            ],
            [
                'title' => 'Indian Cricket Team Starts Training Camp in Guwahati Ahead of Tour',
                'slug' => 'indian-cricket-team-training-camp-guwahati',
                'summary' => 'The national team has arrived at the ACA Stadium in Guwahati for an intensive training camp prior to their bilateral series.',
                'content' => '<p>The national squad has landed at the Lokpriya Gopinath Bordoloi International Airport and headed straight to the ACA Stadium, Barsapara in Guwahati. Head Coach and captains oversaw the first training session which focused on fitness drills, net practice, and fielding coordination.</p><p>Local cricket enthusiasts gathered outside the stadium gates hoping for a glimpse of their favorite players under tight security conditions.</p>',
                'category_id' => 2, // Sports
                'sub_category_id' => 2, // Cricket
                'user_id' => 1,
                'status' => 'published',
                'is_featured' => 0,
                'is_breaking' => 0,
                'is_sticky' => 0,
                'featured_image' => 'sample-sports.jpg',
                'meta_title' => 'Team India Training Camp Guwahati',
                'meta_description' => 'Indian cricket squad arrives at Barsapara Stadium Guwahati for intensive training drills ahead of international tour.',
                'keywords' => 'cricket, guwahati, team india',
                'publish_date' => date('Y-m-d H:i:s', strtotime('-2 days')),
                'reading_time' => 2
            ],
            [
                'title' => 'Local Film Wins National Award at the 69th Film Festival',
                'slug' => 'local-film-wins-national-award-film-festival',
                'summary' => 'An Assamese director wins accolades at the national stage for their poignant storytelling of local cultural traditions.',
                'content' => '<p>The regional film industry is celebrating a massive milestone as an Assamese directorial venture secured top honors at the National Film Awards. The movie, which depicts the relationship between indigenous farming communities and forest conservation, was praised by the jury for its organic cinematography and performances.</p>',
                'category_id' => 4, // Entertainment
                'sub_category_id' => null,
                'user_id' => 1,
                'status' => 'published',
                'is_featured' => 0,
                'is_breaking' => 0,
                'is_sticky' => 0,
                'featured_image' => 'sample-movie.jpg',
                'meta_title' => 'National Award for Assamese Film',
                'meta_description' => 'Local regional movie wins best cinema accolade at national film awards, drawing global praises.',
                'keywords' => 'assamese movie, film festival, cinema',
                'publish_date' => date('Y-m-d H:i:s', strtotime('-3 days')),
                'reading_time' => 3
            ]
        ];

        $insNews = $pdo->prepare("INSERT INTO news (title, slug, summary, content, category_id, sub_category_id, user_id, status, is_featured, is_breaking, is_sticky, featured_image, meta_title, meta_description, keywords, publish_date, reading_time) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        foreach ($sampleArticles as $art) {
            $insNews->execute([
                $art['title'], $art['slug'], $art['summary'], $art['content'], $art['category_id'], $art['sub_category_id'],
                $art['user_id'], $art['status'], $art['is_featured'], $art['is_breaking'], $art['is_sticky'],
                $art['featured_image'], $art['meta_title'], $art['meta_description'], $art['keywords'], $art['publish_date'], $art['reading_time']
            ]);

            $newId = $pdo->lastInsertId();
            $pdo->query("INSERT IGNORE INTO tags (id, name, slug) VALUES (1, 'Assam', 'assam'), (2, 'Updates', 'updates')");
            $pdo->query("INSERT IGNORE INTO news_tags (news_id, tag_id) VALUES ($newId, 1), ($newId, 2)");

            if ($art['is_featured']) {
                $pdo->query("INSERT IGNORE INTO featured_news (news_id, sort_order) VALUES ($newId, 1)");
            }

            if ($art['is_breaking']) {
                $pdo->query("INSERT IGNORE INTO breaking_news (news_id, title, start_time, end_time, status) VALUES ($newId, '" . addslashes($art['title']) . "', NOW(), DATE_ADD(NOW(), INTERVAL 7 DAY), 'active')");
            }
        }
        
        // Reload to let seeder query flow
        redirect('');
    }
} catch (PDOException $e) {
    error_log("News self-seeder failed: " . $e->getMessage());
}

// Query Homepage data streams
try {
    // 1. Core Featured Hero Article
    $heroStmt = $pdo->query("
        SELECT n.*, c.name as cat_name, c.slug as cat_slug, u.username as author_name 
        FROM news n 
        JOIN categories c ON n.category_id = c.id 
        JOIN users u ON n.user_id = u.id 
        WHERE n.status = 'published' AND n.is_featured = 1 
        ORDER BY n.publish_date DESC LIMIT 1
    ");
    $heroArticle = $heroStmt->fetch();

    // 2. Secondary Featured Articles
    $heroId = $heroArticle ? $heroArticle['id'] : 0;
    $secFeaturedStmt = $pdo->prepare("
        SELECT n.*, c.name as cat_name, c.slug as cat_slug, u.username as author_name 
        FROM news n 
        JOIN categories c ON n.category_id = c.id 
        JOIN users u ON n.user_id = u.id 
        WHERE n.status = 'published' AND n.is_featured = 1 AND n.id != ? 
        ORDER BY n.publish_date DESC LIMIT 3
    ");
    $secFeaturedStmt->execute([$heroId]);
    $featuredArticles = $secFeaturedStmt->fetchAll();

    // 3. Trending Articles (Sorted by views)
    $trendingStmt = $pdo->query("
        SELECT n.title, n.slug, n.publish_date, c.name as cat_name 
        FROM news n 
        JOIN categories c ON n.category_id = c.id 
        WHERE n.status = 'published' 
        ORDER BY n.views DESC, n.publish_date DESC LIMIT 5
    ");
    $trendingArticles = $trendingStmt->fetchAll();

    // 4. Latest News Grid Stream (Paginated)
    $limit = (int)get_setting('items_per_page') ?: 8;
    $latestStmt = $pdo->prepare("
        SELECT n.*, c.name as cat_name, c.slug as cat_slug, u.username as author_name 
        FROM news n 
        JOIN categories c ON n.category_id = c.id 
        JOIN users u ON n.user_id = u.id 
        WHERE n.status = 'published' AND n.id != :hero_id
        ORDER BY n.publish_date DESC LIMIT :limit
    ");
    $latestStmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $latestStmt->bindValue(':hero_id', $heroId, PDO::PARAM_INT);
    $latestStmt->execute();
    $latestArticles = $latestStmt->fetchAll();

    // 5. Sidebar Sponsor Ad
    $sidebarAdStmt = $pdo->query("SELECT * FROM advertisements WHERE position = 'sidebar' AND status = 'active' LIMIT 1");
    $sidebarAd = $sidebarAdStmt->fetch();

} catch (PDOException $e) {
    error_log("Failed loading homepage feeds: " . $e->getMessage());
    $heroArticle = null;
    $featuredArticles = $trendingArticles = $latestArticles = [];
    $sidebarAd = null;
}
?>

<!-- Outer Page Body Container -->
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    
    <!-- 1. Hero Showcase Section -->
    <section class="grid grid-cols-1 lg:grid-cols-3 gap-8 mb-12">
        <!-- Hero Big Cover (Col span 2) -->
        <div class="lg:col-span-2 space-y-4">
            <?php if ($heroArticle): ?>
                <div class="relative group overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm aspect-video bg-slate-100 dark:bg-slate-950">
                    <!-- Image placeholder seeder checks -->
                    <div class="w-full h-full flex items-center justify-center bg-gradient-to-tr from-slate-950 to-slate-900 text-white relative">
                        <?php if (!empty($heroArticle['featured_image']) && file_exists(UPLOAD_DIR_ABS . 'news/' . $heroArticle['featured_image'])): ?>
                            <img src="<?php echo UPLOAD_URL_NEWS . esc($heroArticle['featured_image']); ?>" alt="<?php echo esc($heroArticle['title']); ?>" class="absolute inset-0 w-full h-full object-cover">
                        <?php else: ?>
                            <!-- Simulated article images using dynamic icons/gradients -->
                            <i class="fa-solid fa-feather-pointed text-5xl text-indigo-400/50 absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2"></i>
                        <?php endif; ?>
                        <div class="absolute inset-0 bg-indigo-950/40 mix-blend-multiply transition-opacity group-hover:opacity-30"></div>
                        
                        <!-- Article details overlaid on image -->
                        <div class="absolute bottom-0 left-0 right-0 p-6 sm:p-8 bg-gradient-to-t from-slate-950 via-slate-950/80 to-transparent flex flex-col gap-2">
                            <span class="inline-block self-start px-2 py-0.5 text-[10px] font-extrabold uppercase bg-indigo-600 text-white rounded tracking-wide">
                                <?php echo esc($heroArticle['cat_name']); ?>
                            </span>
                            <h2 class="text-xl sm:text-3xl font-extrabold tracking-tight line-clamp-2">
                                <a href="<?php echo BASE_URL . '/news/' . esc($heroArticle['slug']); ?>" class="hover:text-indigo-400 transition-colors">
                                    <?php echo esc($heroArticle['title']); ?>
                                </a>
                            </h2>
                            <p class="text-xs text-slate-300 line-clamp-2 mt-1 hidden sm:block">
                                <?php echo esc($heroArticle['summary']); ?>
                            </p>
                            <div class="flex items-center gap-3 text-[10px] text-slate-400 mt-2 font-medium">
                                <span><i class="fa-solid fa-user-pen mr-1"></i><?php echo esc($heroArticle['author_name']); ?></span>
                                <span><i class="fa-regular fa-clock mr-1"></i><?php echo esc($heroArticle['reading_time']); ?> min read</span>
                                <span><i class="fa-solid fa-eye mr-1"></i><?php echo number_format($heroArticle['views']); ?> views</span>
                            </div>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="p-12 text-center border rounded-xl">No featured articles available.</div>
            <?php endif; ?>
        </div>

        <!-- Sidebar Trending Feed -->
        <div class="space-y-6">
            <div class="border-b border-slate-200 dark:border-slate-800 pb-3">
                <h3 class="text-sm font-extrabold uppercase tracking-wider text-slate-900 dark:text-white flex items-center gap-2">
                    <i class="fa-solid fa-arrow-trend-up text-indigo-500"></i> Trending Reports
                </h3>
            </div>
            
            <div class="divide-y divide-slate-100 dark:divide-slate-850 space-y-4">
                <?php if (empty($trendingArticles)): ?>
                    <p class="text-xs text-slate-400 py-6">No trending news available.</p>
                <?php else: ?>
                    <?php $idx = 1; foreach ($trendingArticles as $trend): ?>
                        <div class="flex gap-4 pt-4 first:pt-0 items-start">
                            <span class="text-3xl font-black text-indigo-500/30 dark:text-indigo-500/20 font-serif leading-none">
                                <?php echo sprintf("%02d", $idx++); ?>
                            </span>
                            <div class="space-y-1">
                                <span class="text-[10px] font-bold uppercase text-indigo-600 dark:text-indigo-400"><?php echo esc($trend['cat_name']); ?></span>
                                <h4 class="text-xs font-bold leading-tight text-slate-800 dark:text-slate-200 hover:text-indigo-600 dark:hover:text-indigo-400">
                                    <a href="<?php echo BASE_URL . '/news/' . esc($trend['slug']); ?>"><?php echo esc($trend['title']); ?></a>
                                </h4>
                                <span class="text-[10px] text-slate-400 block"><?php echo date('M d, Y', strtotime($trend['publish_date'])); ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- 2. Mid featured sub-grid -->
    <?php if (!empty($featuredArticles)): ?>
        <section class="mb-12 border-t border-b border-slate-200 dark:border-slate-800 py-8">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <?php foreach ($featuredArticles as $sec): ?>
                    <div class="space-y-3 group">
                        <div class="aspect-video rounded-xl bg-slate-900 border border-slate-200 dark:border-slate-800 flex items-center justify-center text-white relative overflow-hidden shadow-sm">
                            <?php if (!empty($sec['featured_image']) && file_exists(UPLOAD_DIR_ABS . 'news/' . $sec['featured_image'])): ?>
                                <img src="<?php echo UPLOAD_URL_NEWS . esc($sec['featured_image']); ?>" alt="<?php echo esc($sec['title']); ?>" class="absolute inset-0 w-full h-full object-cover">
                            <?php else: ?>
                                <i class="fa-solid fa-newspaper text-3xl text-indigo-500/30"></i>
                            <?php endif; ?>
                            <div class="absolute inset-0 bg-indigo-950/20 mix-blend-multiply"></div>
                        </div>
                        <div class="space-y-1.5">
                            <span class="text-[9px] font-extrabold uppercase bg-indigo-100 text-indigo-700 dark:bg-indigo-950/40 dark:text-indigo-400 px-2 py-0.5 rounded"><?php echo esc($sec['cat_name']); ?></span>
                            <h3 class="text-sm font-bold leading-tight text-slate-800 dark:text-slate-200 group-hover:text-indigo-600 dark:group-hover:text-indigo-400 transition-colors">
                                <a href="<?php echo BASE_URL . '/news/' . esc($sec['slug']); ?>"><?php echo esc($sec['title']); ?></a>
                            </h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400 line-clamp-2"><?php echo esc($sec['summary']); ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <!-- 3. Primary News Feed + Sidebar Ad placements -->
    <section class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        
        <!-- Left Stream (Col span 2) -->
        <div class="lg:col-span-2 space-y-6">
            <div class="border-b border-slate-200 dark:border-slate-800 pb-3">
                <h3 class="text-sm font-extrabold uppercase tracking-wider text-slate-900 dark:text-white flex items-center gap-2">
                    <span class="h-2.5 w-2.5 bg-indigo-500 rounded-full animate-pulse"></span> Latest Reports Stream
                </h3>
            </div>
            
            <!-- Stream Cards -->
            <div class="space-y-6" id="latestNewsContainer">
                <?php if (empty($latestArticles)): ?>
                    <p class="text-xs text-slate-400 py-6">No news reports published yet.</p>
                <?php else: ?>
                    <?php foreach ($latestArticles as $post): ?>
                        <article class="flex flex-col sm:flex-row gap-6 p-4 rounded-xl border border-slate-200 dark:border-slate-800 hover:border-slate-350 dark:hover:border-slate-700 transition-all shadow-sm">
                            <div class="sm:w-1/3 aspect-video shrink-0 bg-slate-900 rounded-lg flex items-center justify-center text-white relative overflow-hidden">
                                <?php if (!empty($post['featured_image']) && file_exists(UPLOAD_DIR_ABS . 'news/' . $post['featured_image'])): ?>
                                    <img src="<?php echo UPLOAD_URL_NEWS . esc($post['featured_image']); ?>" alt="<?php echo esc($post['title']); ?>" class="absolute inset-0 w-full h-full object-cover">
                                <?php else: ?>
                                    <i class="fa-regular fa-image text-2xl text-indigo-500/20"></i>
                                <?php endif; ?>
                            </div>
                            <div class="flex-1 flex flex-col justify-between gap-2">
                                <div class="space-y-1">
                                    <div class="flex items-center gap-2">
                                        <a href="<?php echo BASE_URL . '/category/' . esc($post['cat_slug']); ?>" class="text-[10px] font-extrabold uppercase text-indigo-600 dark:text-indigo-400 hover:underline">
                                            <?php echo esc($post['cat_name']); ?>
                                        </a>
                                        <span class="text-slate-300 dark:text-slate-700 text-[10px]">•</span>
                                        <span class="text-[10px] text-slate-400"><?php echo date('M d, Y', strtotime($post['publish_date'])); ?></span>
                                    </div>
                                    <h4 class="text-base font-bold text-slate-900 dark:text-white hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors">
                                        <a href="<?php echo BASE_URL . '/news/' . esc($post['slug']); ?>"><?php echo esc($post['title']); ?></a>
                                    </h4>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 line-clamp-2 leading-relaxed">
                                        <?php echo esc($post['summary']); ?>
                                    </p>
                                </div>
                                <div class="flex items-center justify-between text-[10px] text-slate-400 mt-2">
                                    <span class="font-medium text-slate-600 dark:text-slate-300">By <?php echo esc($post['author_name']); ?></span>
                                    <div class="flex items-center gap-2">
                                        <span><i class="fa-regular fa-clock mr-1"></i><?php echo esc($post['reading_time']); ?> min read</span>
                                        <span>•</span>
                                        <span><i class="fa-solid fa-eye mr-1"></i><?php echo number_format($post['views']); ?></span>
                                    </div>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
            <!-- Dynamic scroll / load more skeleton trigger -->
            <div class="text-center pt-4">
                <a href="<?php echo BASE_URL; ?>/search" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 border border-slate-200 dark:border-slate-800 text-xs font-semibold rounded-lg hover:bg-slate-50 dark:hover:bg-slate-900 transition-all text-slate-700 dark:text-slate-300">
                    Advanced Search & Archives <i class="fa-solid fa-arrow-right text-[10px]"></i>
                </a>
            </div>
        </div>

        <!-- Right Sidebar (Sponsor ads + Categories listing) -->
        <div class="space-y-8">
            <!-- Sidebar Ad Placement -->
            <?php if ($sidebarAd): ?>
                <div class="bg-slate-50 dark:bg-slate-950 p-4 border border-slate-200 dark:border-slate-800 rounded-xl text-center">
                    <span class="text-[9px] font-bold text-slate-400 uppercase tracking-widest block mb-2">Sponsored Content</span>
                    <?php if ($sidebarAd['type'] === 'image'): ?>
                        <a href="<?php echo esc($sidebarAd['link_url']); ?>" target="_blank" onclick="trackAdClick(<?php echo $sidebarAd['id']; ?>)" class="inline-block relative">
                            <img src="<?php echo UPLOAD_URL . 'news/' . esc($sidebarAd['image_url']); ?>" alt="<?php echo esc($sidebarAd['title']); ?>" class="mx-auto rounded-lg shadow-sm">
                        </a>
                    <?php else: ?>
                        <?php echo $sidebarAd['code']; ?>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <!-- Newsletter Box -->
            <div class="bg-indigo-50 dark:bg-indigo-950/20 border border-indigo-100 dark:border-indigo-900/30 p-6 rounded-2xl space-y-4">
                <div class="p-2 rounded-xl bg-indigo-600 text-white inline-block">
                    <i class="fa-regular fa-envelope text-xl"></i>
                </div>
                <div class="space-y-1">
                    <h4 class="font-bold text-slate-900 dark:text-white text-base">Weekly Bulletins</h4>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Get the best regional investigative columns sent straight to your inbox.</p>
                </div>
                <!-- Inline form replicates footer action but localizes visual wrapper -->
                <form onsubmit="subscribeLocal(event)" class="space-y-2">
                    <input type="email" id="localNewsEmail" placeholder="name@address.com" required 
                        class="w-full px-3 py-2 text-xs border border-indigo-200 dark:border-indigo-900 rounded-lg bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-1 focus:ring-indigo-500">
                    <button type="submit" class="w-full py-2 bg-indigo-600 text-white hover:bg-indigo-700 text-xs font-bold rounded-lg transition-colors cursor-pointer">
                        Subscribe
                    </button>
                </form>
            </div>
        </div>
    </section>
</div>

<!-- Localized newsletter subscriber bridge -->
<script>
    function subscribeLocal(e) {
        e.preventDefault();
        const email = document.getElementById('localNewsEmail').value;
        fetch('<?php echo BASE_URL; ?>/backend/api/newsletter.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `email=${encodeURIComponent(email)}&action=subscribe`
        })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                showToast(data.message || 'Subscribed successfully!', 'success');
                document.getElementById('localNewsEmail').value = '';
            } else {
                showToast(data.message || 'Subscription failed.', 'error');
            }
        })
        .catch(() => {
            showToast('Could not complete submission.', 'error');
        });
    }
</script>

<?php 
// Include footer layout
require_once dirname(dirname(__FILE__)) . '/includes/footer.php'; 
?>
