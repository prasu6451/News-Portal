<?php
/**
 * File: news-editor.php
 * Location: backend/admin/news-editor.php
 * Purpose: Content editor workstation featuring media library modals, categories selections, and taxonomy attachments.
 */

require_once __DIR__ . '/layout/header.php';

// Verify permissions
require_permission('create_news');

$articleId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$article = null;

try {
    global $pdo;

    // 1. If edit mode, fetch article values
    if ($articleId > 0) {
        $stmt = $pdo->prepare("SELECT * FROM news WHERE id = ? LIMIT 1");
        $stmt->execute([$articleId]);
        $article = $stmt->fetch();

        if (!$article) {
            set_flash_message('error', 'Article not found.');
            redirect('backend/admin/news-manage.php');
        }

        // Check edit ownership restrictions
        if ($article['user_id'] !== $_SESSION['user_id'] && !has_permission('edit_all_news')) {
            set_flash_message('error', 'Access Denied: You can only edit your own articles.');
            redirect('backend/admin/news-manage.php');
        }
    }

    // 2. Fetch categories catalog
    $categories = $pdo->query("SELECT * FROM categories WHERE parent_id IS NULL ORDER BY name ASC")->fetchAll();
    
    // Fetch subcategories
    $subCategories = $pdo->query("SELECT * FROM sub_categories ORDER BY name ASC")->fetchAll();

    // 3. Fetch tags list
    $tags = $pdo->query("SELECT * FROM tags ORDER BY name ASC")->fetchAll();

    // 4. Fetch currently linked tag IDs if edit mode
    $linkedTagIds = [];
    if ($articleId > 0) {
        $ltStmt = $pdo->prepare("SELECT tag_id FROM news_tags WHERE news_id = ?");
        $ltStmt->execute([$articleId]);
        $linkedTagIds = $ltStmt->fetchAll(PDO::FETCH_COLUMN);
    }

} catch (PDOException $e) {
    error_log("Failed to load editor assets: " . $e->getMessage());
    set_flash_message('error', 'Database error loading article editor.');
    redirect('backend/admin/news-manage.php');
}
?>

<!-- Title Header -->
<div class="mb-6 flex items-center justify-between">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white"><?php echo $article ? 'Edit Article' : 'Write New Article'; ?></h1>
        <p class="text-xs text-slate-550 dark:text-slate-400">Compose post contents, associate taxonomy tags, and manage publication targets.</p>
    </div>
    <a href="news-manage.php" class="px-3 py-1.5 border border-slate-200 dark:border-slate-800 text-xs font-semibold rounded-lg hover:bg-slate-50 dark:hover:bg-slate-900 transition-colors">
        <i class="fa-solid fa-arrow-left mr-1.5"></i> Back to Catalog
    </a>
</div>

<!-- Editor Main Form -->
<form id="newsEditorForm" class="grid grid-cols-1 lg:grid-cols-3 gap-8 mb-12">
    <!-- Action Hidden details -->
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="news_id" value="<?php echo $article ? $article['id'] : 0; ?>">
    <?php echo csrf_field(); ?>

    <!-- Left Columns: Content Details (span 2) -->
    <div class="lg:col-span-2 space-y-6">
        <div class="bg-white border border-slate-200 dark:border-slate-800 dark:bg-slate-950 p-6 rounded-xl shadow-sm space-y-4">
            <!-- Article Title -->
            <div>
                <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Article Title *</label>
                <input type="text" name="title" value="<?php echo $article ? esc($article['title']) : ''; ?>" placeholder="Enter clear descriptive title" required 
                    class="w-full px-3 py-2.5 text-xs font-semibold border border-slate-300 dark:border-slate-800 rounded-lg bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-1 focus:ring-brand-500">
            </div>

            <!-- Summary -->
            <div>
                <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Brief Summary / Lead Paragraph *</label>
                <textarea name="summary" rows="3" placeholder="Enter brief summary of the report to display on index pages" required 
                    class="w-full px-3 py-2 text-xs border border-slate-300 dark:border-slate-800 rounded-lg bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-1 focus:ring-brand-500"><?php echo $article ? esc($article['summary']) : ''; ?></textarea>
            </div>

            <!-- Content Area -->
            <div>
                <label class="block text-xs font-semibold text-slate-550 dark:text-slate-400 mb-2">Full Article Content *</label>
                <!-- CKEditor light stylesheet content wrapper override (forces dark text inside editor) -->
                <div class="text-slate-900">
                    <textarea name="content" id="articleBodyContent" rows="16" placeholder="Write full content here..." required 
                        class="w-full p-4 font-mono text-xs border border-slate-300 dark:border-slate-800 rounded-lg bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-1 focus:ring-brand-500"><?php echo $article ? esc($article['content']) : ''; ?></textarea>
                </div>
            </div>
        </div>

        <!-- SEO Accordion Grid -->
        <div class="bg-white border border-slate-200 dark:border-slate-800 dark:bg-slate-950 p-6 rounded-xl shadow-sm space-y-4">
            <h3 class="font-bold text-xs uppercase tracking-wider text-slate-400 border-b pb-2 dark:border-slate-850">SEO Configurations</h3>
            
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs text-slate-555 dark:text-slate-400 mb-1">Meta Title</label>
                    <input type="text" name="meta_title" value="<?php echo $article ? esc($article['meta_title']) : ''; ?>" placeholder="If left blank, title is used"
                        class="w-full px-3 py-1.5 text-xs border border-slate-300 dark:border-slate-800 rounded bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-1">
                </div>
                <div>
                    <label class="block text-xs text-slate-555 dark:text-slate-400 mb-1">Keywords</label>
                    <input type="text" name="keywords" value="<?php echo $article ? esc($article['keywords']) : ''; ?>" placeholder="assam, politics, news"
                        class="w-full px-3 py-1.5 text-xs border border-slate-300 dark:border-slate-800 rounded bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-1">
                </div>
            </div>

            <div>
                <label class="block text-xs text-slate-555 dark:text-slate-400 mb-1">Meta Description</label>
                <textarea name="meta_description" rows="2" placeholder="Summary snippet for search engine previews"
                    class="w-full px-3 py-1.5 text-xs border border-slate-300 dark:border-slate-800 rounded bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-1"><?php echo $article ? esc($article['meta_description']) : ''; ?></textarea>
            </div>
        </div>
    </div>

    <!-- Right Columns: Meta Options & Toggles (span 1) -->
    <div class="space-y-6">
        
        <!-- Category & Subcategory Card -->
        <div class="bg-white border border-slate-200 dark:border-slate-800 dark:bg-slate-950 p-6 rounded-xl shadow-sm space-y-4">
            <h3 class="font-bold text-xs uppercase tracking-wider text-slate-450 dark:text-slate-400 border-b pb-2 dark:border-slate-850">Taxonomy Classifications</h3>
            
            <!-- Category -->
            <div>
                <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Category *</label>
                <select name="category_id" id="categorySelect" required 
                    class="w-full px-3 py-2 text-xs border border-slate-300 dark:border-slate-800 rounded-lg bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-1">
                    <option value="">Select Category</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>" <?php echo ($article && (int)$article['category_id'] === (int)$cat['id']) ? 'selected' : ''; ?>><?php echo esc($cat['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Subcategory (Conditional dropdown filtered via JS) -->
            <div>
                <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Subcategory</label>
                <select name="sub_category_id" id="subCategorySelect" 
                    class="w-full px-3 py-2 text-xs border border-slate-300 dark:border-slate-800 rounded-lg bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-1">
                    <option value="0">None</option>
                    <?php foreach ($subCategories as $sub): ?>
                        <option value="<?php echo $sub['id']; ?>" data-parent="<?php echo $sub['category_id']; ?>" <?php echo ($article && (int)$article['sub_category_id'] === (int)$sub['id']) ? 'selected' : ''; ?>>
                            <?php echo esc($sub['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Tags selector (checkbox grid) -->
            <div>
                <label class="block text-xs font-semibold text-slate-550 dark:text-slate-400 mb-2">Hashtags</label>
                <div class="grid grid-cols-2 gap-2 max-h-36 overflow-y-auto border border-slate-200 dark:border-slate-850 p-3 rounded-lg">
                    <?php foreach ($tags as $tag): ?>
                        <label class="inline-flex items-center text-xs select-none">
                            <input type="checkbox" name="tag_ids[]" value="<?php echo $tag['id']; ?>" <?php echo in_array($tag['id'], $linkedTagIds) ? 'checked' : ''; ?>
                                class="h-3.5 w-3.5 text-indigo-650 focus:ring-brand-500 border-slate-300 dark:border-slate-800 rounded bg-white dark:bg-slate-900">
                            <span class="ml-2 text-slate-700 dark:text-slate-300">#<?php echo esc($tag['name']); ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Featured Media (Image Gallery picker) -->
        <div class="bg-white border border-slate-200 dark:border-slate-800 dark:bg-slate-950 p-6 rounded-xl shadow-sm space-y-4">
            <h3 class="font-bold text-xs uppercase tracking-wider text-slate-450 dark:text-slate-400 border-b pb-2 dark:border-slate-850">Cover Image</h3>
            
            <!-- Target Image input -->
            <div>
                <label class="block text-[10px] text-slate-500 mb-1">Image Filename</label>
                <input type="text" id="featured_image_input" name="featured_image" value="<?php echo $article ? esc($article['featured_image']) : 'default-news.png'; ?>" required readonly
                    class="w-full px-3 py-1.5 text-xs border border-slate-300 dark:border-slate-850 rounded bg-slate-50 dark:bg-slate-900 text-slate-500 dark:text-slate-400 focus:outline-none">
            </div>

            <!-- Select button -->
            <button type="button" onclick="openMediaModal()" class="w-full py-2 bg-slate-100 hover:bg-slate-200 dark:bg-slate-900 dark:hover:bg-slate-850 text-slate-800 dark:text-slate-200 text-xs font-semibold rounded-lg transition-colors cursor-pointer">
                <i class="fa-regular fa-image mr-1.5 text-indigo-500"></i> Select from Media Library
            </button>

            <!-- Image visual preview container -->
            <div id="imagePreviewContainer" class="aspect-video w-full border border-dashed rounded-lg flex items-center justify-center text-slate-400 relative overflow-hidden bg-slate-50 dark:bg-slate-950 dark:border-slate-850">
                <?php if ($article && $article['featured_image'] !== 'default-news.png'): ?>
                    <img src="<?php echo UPLOAD_URL_NEWS . esc($article['featured_image']); ?>" class="absolute inset-0 w-full h-full object-cover">
                <?php else: ?>
                    <div class="text-center p-4">
                        <i class="fa-regular fa-image text-3xl mb-1 text-slate-300"></i>
                        <p class="text-[9px] text-slate-400">Selected image will preview here</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Publishing configurations card -->
        <div class="bg-white border border-slate-200 dark:border-slate-800 dark:bg-slate-950 p-6 rounded-xl shadow-sm space-y-4">
            <h3 class="font-bold text-xs uppercase tracking-wider text-slate-450 dark:text-slate-400 border-b pb-2 dark:border-slate-850">Target Controls</h3>
            
            <!-- Status selector -->
            <div>
                <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Status</label>
                <select name="status" id="statusSelect" class="w-full px-3 py-2 text-xs border border-slate-300 dark:border-slate-800 rounded-lg bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none">
                    <option value="draft" <?php echo ($article && $article['status'] === 'draft') ? 'selected' : ''; ?>>Draft</option>
                    <?php if (has_permission('publish_news')): ?>
                        <option value="published" <?php echo ($article && $article['status'] === 'published') ? 'selected' : 'selected'; // Default publish if creating and admin ?>>Published</option>
                        <option value="scheduled" <?php echo ($article && $article['status'] === 'scheduled') ? 'selected' : ''; ?>>Scheduled</option>
                    <?php endif; ?>
                </select>
            </div>

            <!-- Schedule DateTime (Visible if Scheduled selected) -->
            <div id="schedulingWrapper" class="<?php echo ($article && $article['status'] === 'scheduled') ? '' : 'hidden'; ?>">
                <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Schedule Publish Date</label>
                <input type="datetime-local" name="publish_date" id="publishDateInput" value="<?php echo $article && $article['publish_date'] ? date('Y-m-d\TH:i', strtotime($article['publish_date'])) : ''; ?>"
                    class="w-full px-3 py-1.5 text-xs border border-slate-300 dark:border-slate-800 rounded bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none">
            </div>

            <!-- Layout Switches -->
            <div class="space-y-3 pt-2">
                <!-- Featured -->
                <label class="flex items-center text-xs select-none">
                    <input type="checkbox" name="is_featured" value="1" <?php echo ($article && $article['is_featured']) ? 'checked' : ''; ?>
                        class="h-4 w-4 text-indigo-600 focus:ring-brand-500 border-slate-300 dark:border-slate-800 rounded bg-white dark:bg-slate-900">
                    <span class="ml-2 text-slate-700 dark:text-slate-300 font-medium">Showcase as Featured Hero</span>
                </label>

                <!-- Breaking -->
                <label class="flex items-center text-xs select-none">
                    <input type="checkbox" name="is_breaking" value="1" <?php echo ($article && $article['is_breaking']) ? 'checked' : ''; ?>
                        class="h-4 w-4 text-indigo-600 focus:ring-brand-500 border-slate-300 dark:border-slate-800 rounded bg-white dark:bg-slate-900">
                    <span class="ml-2 text-slate-700 dark:text-slate-300 font-medium">Tick as Breaking News Ticker</span>
                </label>

                <!-- Sticky -->
                <label class="flex items-center text-xs select-none">
                    <input type="checkbox" name="is_sticky" value="1" <?php echo ($article && $article['is_sticky']) ? 'checked' : ''; ?>
                        class="h-4 w-4 text-indigo-600 focus:ring-brand-500 border-slate-300 dark:border-slate-800 rounded bg-white dark:bg-slate-900">
                    <span class="ml-2 text-slate-700 dark:text-slate-300 font-medium">Sticky News</span>
                </label>
            </div>

            <!-- Other details -->
            <div class="border-t border-slate-200 dark:border-slate-850 pt-4 space-y-3">
                <div>
                    <label class="block text-[10px] text-slate-500 mb-1">YouTube Video URL</label>
                    <input type="text" name="video_url" value="<?php echo $article ? esc($article['video_url']) : ''; ?>" placeholder="https://youtube.com/watch?v=..."
                        class="w-full px-3 py-1.5 text-xs border border-slate-300 dark:border-slate-850 rounded bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none">
                </div>
                <div>
                    <label class="block text-[10px] text-slate-500 mb-1">Attachments Filename</label>
                    <input type="text" name="attachments" value="<?php echo $article ? esc($article['attachments']) : ''; ?>" placeholder="press-release.pdf"
                        class="w-full px-3 py-1.5 text-xs border border-slate-300 dark:border-slate-850 rounded bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none">
                </div>
            </div>
            
            <!-- Submit Button -->
            <button type="submit" class="w-full py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-lg shadow-sm transition-colors cursor-pointer">
                <i class="fa-solid fa-cloud-arrow-up mr-1.5"></i> Publish Article
            </button>
        </div>

    </div>
</form>

<!-- Visual Media Picker Modal (Overlay UI component) -->
<div id="mediaLibraryModal" class="hidden fixed inset-0 bg-slate-950/60 flex items-center justify-center z-50 p-4">
    <div class="bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-2xl w-full max-w-3xl flex flex-col h-[80vh] shadow-xl overflow-hidden">
        <!-- Modal Title -->
        <div class="px-6 py-4 border-b dark:border-slate-850 flex justify-between items-center bg-slate-50/50 dark:bg-slate-950/20">
            <h4 class="font-bold text-sm text-slate-900 dark:text-white flex items-center gap-2"><i class="fa-regular fa-images text-indigo-500"></i> Media Library Asset Catalog</h4>
            <button type="button" onclick="closeMediaModal()" class="text-slate-400 hover:text-slate-655 dark:hover:text-slate-200 focus:outline-none"><i class="fa-solid fa-xmark"></i></button>
        </div>

        <!-- Assets grid list scroll -->
        <div class="flex-1 p-6 overflow-y-auto">
            <div id="modalAssetsGrid" class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                <!-- Javascript will render item icons/thumbs here -->
            </div>
        </div>
        
        <!-- Modal Footer Info -->
        <div class="px-6 py-4 border-t dark:border-slate-850 flex justify-between items-center text-xs bg-slate-50/50 dark:bg-slate-950/20">
            <span class="text-slate-400">Click asset block to select as featured image cover.</span>
            <button type="button" onclick="closeMediaModal()" class="px-3 py-1.5 border dark:border-slate-800 text-slate-700 dark:text-slate-300 rounded-lg hover:bg-slate-50 dark:hover:bg-slate-900">Close</button>
        </div>
    </div>
</div>

<script src="https://cdn.ckeditor.com/ckeditor5/36.0.1/classic/ckeditor.js"></script>
<script>
    let myEditor;
    document.addEventListener("DOMContentLoaded", function() {
        // Initialize Classic WYSIWYG CKEditor
        ClassicEditor
            .create(document.querySelector('#articleBodyContent'), {
                toolbar: [ 'heading', '|', 'bold', 'italic', 'link', 'bulletedList', 'numberedList', 'blockQuote', 'undo', 'redo' ]
            })
            .then(editor => {
                myEditor = editor;
            })
            .catch(error => {
                console.error('Rich Editor load failure:', error);
            });
        // Dynamic breadcrumb
        document.getElementById('breadcrumbCurrentPage').innerText = '<?php echo $articleId > 0 ? "Edit Article" : "Create Article"; ?>';

        const catSelect = document.getElementById('categorySelect');
        const subSelect = document.getElementById('subCategorySelect');
        const statusSelect = document.getElementById('statusSelect');
        const schedWrapper = document.getElementById('schedulingWrapper');

        // 1. Nested subcategories filter JS logic
        function filterSubcategories() {
            const selectedParentId = catSelect.value;
            let optionsCount = 0;

            Array.from(subSelect.options).forEach(opt => {
                const parent = opt.getAttribute('data-parent');
                if (!parent) return; // Skip "None" option

                if (parent === selectedParentId) {
                    opt.classList.remove('hidden');
                    optionsCount++;
                } else {
                    opt.classList.add('hidden');
                    if (opt.selected) {
                        subSelect.value = "0"; // reset if hidden option selected
                    }
                }
            });
        }
        catSelect.addEventListener('change', filterSubcategories);
        filterSubcategories(); // execute onload

        // 2. Scheduled posting date-time toggle logic
        statusSelect.addEventListener('change', function() {
            if (statusSelect.value === 'scheduled') {
                schedWrapper.classList.remove('hidden');
                document.getElementById('publishDateInput').required = true;
            } else {
                schedWrapper.classList.add('hidden');
                document.getElementById('publishDateInput').required = false;
            }
        });

        // 3. Main Form AJAX submit handler
        const editorForm = document.getElementById('newsEditorForm');
        editorForm.addEventListener('submit', function(e) {
            e.preventDefault();

            // Synchronize WYSIWYG editor state into underlying textarea element
            if (myEditor) {
                document.getElementById('articleBodyContent').value = myEditor.getData();
            }

            // Fetch checkbox arrays
            const formData = new FormData(editorForm);
            
            // Gather tag checkboxes manually to format as CSV
            const tagCheckboxes = document.querySelectorAll('input[name="tag_ids[]"]:checked');
            const tagIds = Array.from(tagCheckboxes).map(cb => cb.value).join(',');
            formData.append('tags', tagIds);

            // Fetch parameters
            const params = new URLSearchParams(formData);

            fetch('<?php echo BASE_URL; ?>/backend/api/news_actions.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: params.toString()
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    // Redirect back to catalog with success banner
                    window.location.href = 'news-manage.php';
                } else {
                    alert(data.message || 'Operation failed.');
                }
            })
            .catch(() => alert('Failed saving article details. Connection issue.'));
        });
    });

    // 4. Custom Media Picker Overlay logic
    function openMediaModal() {
        const modal = document.getElementById('mediaLibraryModal');
        const grid = document.getElementById('modalAssetsGrid');

        // Reset grid
        grid.innerHTML = '<div class="col-span-4 text-center py-6 text-slate-400 text-xs">Retrieving asset lists...</div>';
        modal.classList.remove('hidden');

        // Fetch assets from api list
        fetch('<?php echo BASE_URL; ?>/backend/api/media.php?action=list')
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                grid.innerHTML = '';
                if (data.assets.length === 0) {
                    grid.innerHTML = '<div class="col-span-4 text-center py-6 text-slate-400 text-xs">No media library uploads found. Please upload assets in the Media Manager tab first.</div>';
                    return;
                }

                data.assets.forEach(asset => {
                    const cell = document.createElement('div');
                    cell.className = 'border border-slate-200 dark:border-slate-800 rounded-lg p-2 hover:bg-slate-50 dark:hover:bg-slate-900 cursor-pointer flex flex-col justify-between items-center text-center transition-colors';
                    
                    let thumb = '<i class="fa-solid fa-file-pdf text-3xl text-indigo-500"></i>';
                    if (asset.filetype.startsWith('image/')) {
                        thumb = `<img src="${asset.file_url}" class="h-16 w-full object-cover rounded mb-1 bg-slate-100">`;
                    }

                    cell.innerHTML = `
                        ${thumb}
                        <span class="text-[9px] font-bold text-slate-600 dark:text-slate-350 truncate w-full block mt-1">${asset.filename}</span>
                    `;

                    // Select handler
                    cell.onclick = () => {
                        document.getElementById('featured_image_input').value = asset.filepath;
                        const preview = document.getElementById('imagePreviewContainer');
                        preview.innerHTML = `<img src="${asset.file_url}" class="absolute inset-0 w-full h-full object-cover">`;
                        closeMediaModal();
                    };

                    grid.appendChild(cell);
                });
            } else {
                grid.innerHTML = '<div class="col-span-4 text-center py-6 text-rose-500 text-xs">Failed to load media files.</div>';
            }
        })
        .catch(() => {
            grid.innerHTML = '<div class="col-span-4 text-center py-6 text-rose-500 text-xs">Connection timed out.</div>';
        });
    }

    function closeMediaModal() {
        document.getElementById('mediaLibraryModal').classList.add('hidden');
    }
</script>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
