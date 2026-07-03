<?php
/**
 * File: media.php
 * Location: backend/admin/media.php
 * Purpose: Media manager console page for catalog uploads, listing, and direct deletions.
 */

require_once __DIR__ . '/layout/header.php';

// Verify media permissions
require_permission('manage_media');
?>

<!-- Title Header -->
<div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">Media Manager</h1>
        <p class="text-xs text-slate-500 dark:text-slate-400">Upload news attachments, category cover screens, or avatar pictures.</p>
    </div>
    
    <!-- Upload Button -->
    <button onclick="toggleUploadForm()" class="inline-flex items-center justify-center gap-2 px-3 py-2 text-xs font-semibold rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white transition-all shadow-sm cursor-pointer shrink-0">
        <i class="fa-solid fa-cloud-arrow-up"></i> Upload New File
    </button>
</div>

<!-- Upload form slider drawer (Hidden by default) -->
<div id="mediaUploadDrawer" class="hidden bg-white border border-slate-200 dark:border-slate-800 dark:bg-slate-950 p-6 rounded-xl shadow-sm mb-6 max-w-xl">
    <h3 class="font-semibold text-sm mb-3 text-slate-700 dark:text-slate-300">File Upload Workspace</h3>
    
    <form id="mediaUploadForm" class="space-y-4">
        <!-- CSRF Token -->
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="upload">

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Target Folder Group</label>
                <select name="folder" class="w-full px-3 py-2 text-xs border border-slate-300 dark:border-slate-800 rounded-lg bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none">
                    <option value="General">General Uploads</option>
                    <option value="News">News Attachments</option>
                    <option value="Category">Category Covers</option>
                    <option value="Users">Users Avatars</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">File Source (Max 10MB)</label>
                <input type="file" name="file" required 
                    class="w-full text-xs text-slate-500 file:mr-4 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 dark:file:bg-indigo-950/20 dark:file:text-indigo-400 file:cursor-pointer hover:file:bg-indigo-100">
            </div>
        </div>

        <div class="flex gap-2">
            <button type="submit" class="px-4 py-2 bg-indigo-650 hover:bg-indigo-700 bg-indigo-600 text-white hover:bg-indigo-700 text-xs font-semibold rounded-lg shadow-sm cursor-pointer">
                Process Upload
            </button>
            <button type="button" onclick="toggleUploadForm()" class="px-3 py-2 border dark:border-slate-800 text-slate-700 dark:text-slate-300 text-xs font-semibold rounded-lg hover:bg-slate-50 dark:hover:bg-slate-900">
                Dismiss
            </button>
        </div>
    </form>
</div>

<!-- Category/Folder Tab selector -->
<div class="bg-white border border-slate-200 dark:border-slate-800 dark:bg-slate-950 p-4 rounded-xl shadow-sm mb-6 flex flex-wrap gap-2 justify-between items-center">
    <!-- Folder Filters -->
    <div class="flex items-center gap-2" id="folderFilterTabs">
        <button onclick="filterFolder('All', this)" class="px-3 py-1 text-xs font-bold rounded-lg bg-indigo-50 text-indigo-700 dark:bg-indigo-950/40 dark:text-indigo-400">All Files</button>
        <button onclick="filterFolder('General', this)" class="px-3 py-1 text-xs font-semibold rounded-lg text-slate-550 hover:bg-slate-50 dark:text-slate-400 dark:hover:bg-slate-900">General</button>
        <button onclick="filterFolder('News', this)" class="px-3 py-1 text-xs font-semibold rounded-lg text-slate-555 hover:bg-slate-50 dark:text-slate-400 dark:hover:bg-slate-900">News</button>
        <button onclick="filterFolder('Category', this)" class="px-3 py-1 text-xs font-semibold rounded-lg text-slate-555 hover:bg-slate-50 dark:text-slate-400 dark:hover:bg-slate-900">Category</button>
        <button onclick="filterFolder('Users', this)" class="px-3 py-1 text-xs font-semibold rounded-lg text-slate-555 hover:bg-slate-50 dark:text-slate-400 dark:hover:bg-slate-900">Users</button>
    </div>

    <!-- Search keyword -->
    <div class="relative">
        <input type="text" id="mediaSearchInput" oninput="loadAssets()" placeholder="Search filename..." 
            class="pl-3 pr-8 py-1.5 w-48 text-xs border border-slate-300 dark:border-slate-800 rounded-lg bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none">
        <i class="fa-solid fa-magnifying-glass absolute right-2.5 top-2 text-slate-400 text-[10px]"></i>
    </div>
</div>

<!-- Assets Media Grid -->
<div id="mediaCatalogGrid" class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-6 gap-6">
    <!-- Ajax results render in this grid -->
</div>

<script>
    let activeFolder = 'All';

    document.addEventListener("DOMContentLoaded", function() {
        document.getElementById('breadcrumbCurrentPage').innerText = 'Media Manager';
        loadAssets();

        // 1. Submit Upload form via AJAX
        const upForm = document.getElementById('mediaUploadForm');
        upForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(upForm);

            fetch('<?php echo BASE_URL; ?>/backend/api/media.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    upForm.reset();
                    toggleUploadForm();
                    loadAssets(); // reload catalog grid
                } else {
                    alert(data.message || 'Upload failed.');
                }
            })
            .catch(() => alert('Network error processing upload file.'));
        });
    });

    // Toggle drawer upload form
    function toggleUploadForm() {
        const drawer = document.getElementById('mediaUploadDrawer');
        drawer.classList.toggle('hidden');
    }

    // Toggle filter folder state
    function filterFolder(folder, btnEl) {
        activeFolder = folder;
        
        // Reset active tabs highlight
        const tabs = document.querySelectorAll('#folderFilterTabs button');
        tabs.forEach(tab => {
            tab.className = 'px-3 py-1 text-xs font-semibold rounded-lg text-slate-555 hover:bg-slate-50 dark:text-slate-400 dark:hover:bg-slate-900';
        });

        btnEl.className = 'px-3 py-1 text-xs font-bold rounded-lg bg-indigo-50 text-indigo-700 dark:bg-indigo-950/40 dark:text-indigo-400';
        loadAssets();
    }

    // 2. Fetch asset listing via AJAX
    function loadAssets() {
        const grid = document.getElementById('mediaCatalogGrid');
        const searchVal = document.getElementById('mediaSearchInput').value;

        grid.innerHTML = '<div class="col-span-6 text-center py-12 text-slate-400 text-xs">Fetching asset catalog...</div>';

        fetch(`<?php echo BASE_URL; ?>/backend/api/media.php?action=list&search=${encodeURIComponent(searchVal)}&folder=${encodeURIComponent(activeFolder)}`)
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                grid.innerHTML = '';
                if (data.assets.length === 0) {
                    grid.innerHTML = '<div class="col-span-6 text-center py-12 border border-dashed rounded-xl dark:border-slate-800 text-slate-450 text-xs">No media assets found in library.</div>';
                    return;
                }

                data.assets.forEach(asset => {
                    const block = document.createElement('div');
                    block.className = 'bg-white border border-slate-200 dark:border-slate-800 dark:bg-slate-950 rounded-xl overflow-hidden shadow-sm flex flex-col justify-between group hover:shadow-md transition-all';
                    
                    let preview = '<div class="h-28 w-full flex items-center justify-center bg-slate-50 dark:bg-slate-900"><i class="fa-solid fa-file-lines text-3xl text-slate-400"></i></div>';
                    if (asset.filetype.startsWith('image/')) {
                        preview = `<img src="${asset.file_url}" class="h-28 w-full object-cover bg-slate-50 border-b border-slate-100 dark:border-slate-900">`;
                    }

                    block.innerHTML = `
                        <div class="relative">
                            ${preview}
                            <span class="absolute top-1 left-1 px-1.5 py-0.5 text-[8px] font-extrabold uppercase bg-slate-900/60 text-slate-350 rounded">
                                ${asset.folder_name}
                            </span>
                        </div>
                        <div class="p-3 flex-1 flex flex-col justify-between gap-2">
                            <div class="min-w-0">
                                <p class="text-[10px] font-bold text-slate-800 dark:text-slate-250 truncate" title="${asset.filename}">${asset.filename}</p>
                                <p class="text-[8px] text-slate-400 mt-0.5">${asset.formatted_size} • by ${asset.creator}</p>
                            </div>
                            <div class="flex items-center justify-between border-t dark:border-slate-900 pt-2 text-[10px]">
                                <a href="${asset.file_url}" target="_blank" class="text-indigo-600 dark:text-indigo-400 hover:underline">Link</a>
                                <button onclick="deleteAsset(${asset.id}, this)" class="text-rose-500 hover:text-rose-700 cursor-pointer" title="Delete Asset">
                                    <i class="fa-solid fa-trash-can text-xs"></i>
                                </button>
                            </div>
                        </div>
                    `;
                    grid.appendChild(block);
                });
            } else {
                grid.innerHTML = '<div class="col-span-6 text-center py-12 text-rose-500 text-xs">Failed loading media assets.</div>';
            }
        })
        .catch(() => {
            grid.innerHTML = '<div class="col-span-6 text-center py-12 text-rose-500 text-xs">Connection timeout.</div>';
        });
    }

    // 3. Delete asset via AJAX
    function deleteAsset(mediaId, btnEl) {
        if (!confirm('Are you sure you want to permanently delete this file? It will break any news cover page references using this filename.')) return;

        fetch('<?php echo BASE_URL; ?>/backend/api/media.php?action=delete', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `media_id=${mediaId}&csrf_token=<?php echo generate_csrf_token(); ?>`
        })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                // Animate block deletion
                const block = btnEl.closest('.bg-white');
                block.classList.add('scale-75', 'opacity-0');
                setTimeout(() => block.remove(), 250);
            } else {
                alert(data.message || 'Failed deleting file.');
            }
        })
        .catch(() => alert('Network error dismissing file.'));
    }
</script>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
