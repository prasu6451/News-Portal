<?php
/**
 * File: categories.php
 * Location: backend/admin/categories.php
 * Purpose: Manage website categories (Add, Edit, Delete, Nested Structures) and associate SEO tags.
 */

require_once __DIR__ . '/layout/header.php';

// Verify category permission
require_permission('manage_categories');

$error = '';
$success = '';
$editCategory = null;

// Determine if we are in Edit Mode
$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
if ($editId > 0) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ? LIMIT 1");
        $stmt->execute([$editId]);
        $editCategory = $stmt->fetch();
    } catch (PDOException $e) {
        error_log("Failed to fetch edit category: " . $e->getMessage());
    }
}

// 1. Handle POST Actions (Create, Update, Delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF
    $csrfToken = $_POST[CSRF_KEY] ?? '';
    if (!verify_csrf_token($csrfToken)) {
        $error = 'Security check failed. Invalid token.';
    } else {
        $action = sanitize($_POST['action'] ?? '');

        // Create or Update Category
        if ($action === 'save') {
            $catId = (int)($_POST['id'] ?? 0);
            $name = sanitize($_POST['name'] ?? '');
            $slugSource = sanitize($_POST['slug'] ?? '');
            $description = sanitize($_POST['description'] ?? '');
            $parentId = (int)($_POST['parent_id'] ?? 0) ?: null;
            
            // SEO fields
            $metaTitle = sanitize($_POST['meta_title'] ?? '');
            $metaDescription = sanitize($_POST['meta_description'] ?? '');
            $keywords = sanitize($_POST['keywords'] ?? '');

            if (empty($name)) {
                $error = 'Category name cannot be empty.';
            } else {
                // Compile clean slug
                $slugSource = $slugSource ?: $name;
                // UTF-8 friendly slug builder supporting Assamese characters
                $slug = mb_strtolower(trim(preg_replace('/[^\p{L}\p{N}]+/u', '-', $slugSource)), 'UTF-8');
                $slug = trim($slug, '-');
                if (empty($slug)) {
                    $slug = 'category-' . time();
                }

                // Check slug uniqueness
                try {
                    $chkSlug = $pdo->prepare("SELECT id FROM categories WHERE slug = ? AND id != ? LIMIT 1");
                    $chkSlug->execute([$slug, $catId]);
                    if ($chkSlug->fetch()) {
                        $slug .= '-' . time();
                    }

                    if ($catId === 0) {
                        // Create
                        $stmt = $pdo->prepare("
                            INSERT INTO categories (name, slug, description, parent_id, meta_title, meta_description, keywords) 
                            VALUES (?, ?, ?, ?, ?, ?, ?)
                        ");
                        $stmt->execute([$name, $slug, $description, $parentId, $metaTitle, $metaDescription, $keywords]);
                        log_activity('category_created', "Created category: " . $name);
                        $success = 'Category created successfully!';
                    } else {
                        // Edit
                        // Avoid parenting to self
                        if ($parentId === $catId) {
                            $parentId = null;
                        }

                        $stmt = $pdo->prepare("
                            UPDATE categories SET 
                                name = ?, slug = ?, description = ?, parent_id = ?, 
                                meta_title = ?, meta_description = ?, keywords = ? 
                            WHERE id = ?
                        ");
                        $stmt->execute([$name, $slug, $description, $parentId, $metaTitle, $metaDescription, $keywords, $catId]);
                        log_activity('category_updated', "Updated category ID $catId: " . $name);
                        $success = 'Category updated successfully!';
                        
                        // Exit edit mode
                        $editCategory = null;
                        $editId = 0;
                    }
                } catch (PDOException $e) {
                    error_log("Failed to save category: " . $e->getMessage());
                    $error = 'Failed to save category details. Duplicate entry?';
                }
            }
        }
        
        // Delete Category
        elseif ($action === 'delete') {
            $catId = (int)($_POST['id'] ?? 0);
            if ($catId > 0) {
                try {
                    // Check if news exist in this category
                    $chkNews = $pdo->prepare("SELECT COUNT(*) FROM news WHERE category_id = ?");
                    $chkNews->execute([$catId]);
                    $newsCount = $chkNews->fetchColumn();

                    if ($newsCount > 0) {
                        $error = 'Failed to delete: Category is linked to ' . $newsCount . ' active news articles.';
                    } else {
                        // Remove references
                        $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
                        $stmt->execute([$catId]);
                        log_activity('category_deleted', "Deleted category ID: " . $catId);
                        $success = 'Category deleted successfully.';
                    }
                } catch (PDOException $e) {
                    error_log("Failed to delete category: " . $e->getMessage());
                    $error = 'Database constraint error: Check child subcategories association.';
                }
            }
        }
    }
}

// 2. Query all categories list (Including parent name mappings)
try {
    $listStmt = $pdo->query("
        SELECT c.*, p.name as parent_name, (SELECT COUNT(*) FROM news n WHERE n.category_id = c.id) as news_count
        FROM categories c 
        LEFT JOIN categories p ON c.parent_id = p.id 
        ORDER BY c.name ASC
    ");
    $categories = $listStmt->fetchAll();
} catch (PDOException $e) {
    error_log("Failed to list categories: " . $e->getMessage());
    $categories = [];
}
?>

<!-- Title Header -->
<div class="mb-6">
    <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">Category Management</h1>
    <p class="text-xs text-slate-500 dark:text-slate-400">Add, edit, structure parent groups, and manage SEO paths.</p>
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
    
    <!-- Left Column: Form (Add or Edit) -->
    <div class="bg-white border border-slate-200 dark:border-slate-800 dark:bg-slate-950 p-6 rounded-xl shadow-sm h-fit">
        <h3 class="font-semibold text-sm mb-4 text-slate-700 dark:text-slate-300">
            <?php echo $editCategory ? 'Modify Category' : 'Create New Category'; ?>
        </h3>
        
        <form action="categories.php" method="POST" class="space-y-4">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?php echo $editCategory ? $editCategory['id'] : 0; ?>">
            <?php echo csrf_field(); ?>

            <div>
                <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Category Name *</label>
                <input type="text" name="name" value="<?php echo $editCategory ? esc($editCategory['name']) : ''; ?>" required 
                    class="w-full px-3 py-2 text-xs border border-slate-300 dark:border-slate-800 rounded-lg bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-1 focus:ring-brand-500">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Custom Slug (Optional)</label>
                <input type="text" name="slug" value="<?php echo $editCategory ? esc($editCategory['slug']) : ''; ?>" placeholder="auto-generated-if-blank"
                    class="w-full px-3 py-2 text-xs border border-slate-300 dark:border-slate-800 rounded-lg bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-1 focus:ring-brand-500">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Parent Category (Nesting)</label>
                <select name="parent_id" class="w-full px-3 py-2 text-xs border border-slate-300 dark:border-slate-800 rounded-lg bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-1 focus:ring-brand-500">
                    <option value="0">None (Top Level Category)</option>
                    <?php foreach ($categories as $cat): ?>
                        <?php 
                            // Skip current category to prevent self-looping recursion
                            if ($editCategory && (int)$cat['id'] === (int)$editCategory['id']) continue; 
                        ?>
                        <option value="<?php echo $cat['id']; ?>" <?php echo ($editCategory && (int)$editCategory['parent_id'] === (int)$cat['id']) ? 'selected' : ''; ?>>
                            <?php echo esc($cat['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Description</label>
                <textarea name="description" rows="3" 
                    class="w-full px-3 py-2 text-xs border border-slate-300 dark:border-slate-800 rounded-lg bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-1 focus:ring-brand-500"><?php echo $editCategory ? esc($editCategory['description']) : ''; ?></textarea>
            </div>

            <!-- SEO Accordion -->
            <div class="border border-slate-200 dark:border-slate-800 rounded-lg p-3">
                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-3">SEO Parameters</p>
                <div class="space-y-3">
                    <div>
                        <label class="block text-[10px] text-slate-500 mb-1">Meta Title</label>
                        <input type="text" name="meta_title" value="<?php echo $editCategory ? esc($editCategory['meta_title']) : ''; ?>" 
                            class="w-full px-3 py-1.5 text-xs border border-slate-300 dark:border-slate-850 rounded bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-1">
                    </div>
                    <div>
                        <label class="block text-[10px] text-slate-500 mb-1">Meta Description</label>
                        <textarea name="meta_description" rows="2" 
                            class="w-full px-3 py-1.5 text-xs border border-slate-300 dark:border-slate-850 rounded bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-1"><?php echo $editCategory ? esc($editCategory['meta_description']) : ''; ?></textarea>
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <button type="submit" class="flex-1 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-lg shadow-sm cursor-pointer">
                    <?php echo $editCategory ? 'Save Modifications' : 'Create Category'; ?>
                </button>
                <?php if ($editCategory): ?>
                    <a href="categories.php" class="px-3 py-2 border border-slate-200 dark:border-slate-800 text-xs font-semibold rounded-lg hover:bg-slate-50 dark:hover:bg-slate-900">
                        Cancel
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Right Column: Table Listing -->
    <div class="bg-white border border-slate-200 dark:border-slate-800 dark:bg-slate-950 p-6 rounded-xl shadow-sm lg:col-span-2">
        <h3 class="font-semibold text-sm mb-4 text-slate-700 dark:text-slate-300">Category Catalog</h3>
        
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-500 dark:text-slate-400">
                <thead>
                    <tr class="text-[10px] font-bold uppercase text-slate-400 border-b border-slate-150 dark:border-slate-900 pb-2">
                        <th class="py-2">Name</th>
                        <th class="py-2">Slug</th>
                        <th class="py-2">Parent Group</th>
                        <th class="py-2 text-center">News</th>
                        <th class="py-2 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-900">
                    <?php if (empty($categories)): ?>
                        <tr>
                            <td colspan="5" class="py-6 text-center text-slate-400">No categories found. Build one using the form.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($categories as $cat): ?>
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-900/20 transition-colors">
                                <td class="py-3 font-semibold text-slate-850 dark:text-slate-200"><?php echo esc($cat['name']); ?></td>
                                <td class="py-3 text-slate-400">/category/<?php echo esc($cat['slug']); ?></td>
                                <td class="py-3">
                                    <?php if ($cat['parent_name']): ?>
                                        <span class="inline-flex px-1.5 py-0.5 rounded text-[10px] bg-slate-100 text-slate-650 dark:bg-slate-900 dark:text-slate-350">
                                            <?php echo esc($cat['parent_name']); ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-slate-350 text-[10px] dark:text-slate-600">None</span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3 text-center font-bold text-slate-700 dark:text-slate-300"><?php echo number_format($cat['news_count']); ?></td>
                                <td class="py-3 text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <!-- Edit trigger link -->
                                        <a href="categories.php?edit=<?php echo $cat['id']; ?>" class="p-1 rounded text-slate-400 hover:text-indigo-600 dark:hover:text-indigo-400" title="Edit Category">
                                            <i class="fa-solid fa-pen text-xs"></i>
                                        </a>

                                        <!-- Delete action form -->
                                        <form action="categories.php" method="POST" onsubmit="return confirm('Are you sure you want to delete this category?');" class="inline">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo $cat['id']; ?>">
                                            <?php echo csrf_field(); ?>
                                            <button type="submit" class="p-1 rounded text-slate-400 hover:text-rose-600 cursor-pointer" title="Delete Category">
                                                <i class="fa-solid fa-trash text-xs"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    document.addEventListener("DOMContentLoaded", function() {
        document.getElementById('breadcrumbCurrentPage').innerText = 'Category Management';
    });
</script>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
