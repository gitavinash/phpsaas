<?php

/**
 * V3 Blog Categories Manager View
 * Path: /app/dashboard/v3/default/desktop/blog/category.php
 * Route: /dashboard/blog/category/
 */

$editCatId = isset($_GET['id']) ? htmlspecialchars(trim((string) $_GET['id']), ENT_QUOTES, 'UTF-8') : '';
?>

<div class="ev-dash-wrapper" id="v3BlogCategoriesApp" data-edit-cat-id="<?php echo $editCatId; ?>">

    <div class="ev-header-bar">
        <div class="ev-header-left">
            <div class="ev-header-icon">
                <i class="fi fi-rr-tags"></i>
            </div>
            <div class="ev-header-titles">
                <h1>Blog Categories</h1>
                <p>Organize your editorial posts by topics and hierarchical category archives</p>
            </div>
        </div>
        <div class="ev-header-actions">
            <a href="/dashboard/blog/list/" class="ev-btn ev-btn-ghost">
                <i class="fi fi-rr-arrow-left"></i>
                <span>Back to Blogs</span>
            </a>
            <a href="/dashboard/blog/add/" class="ev-btn ev-btn-primary">
                <i class="fi fi-rr-add"></i>
                <span>Add New Blog</span>
            </a>
        </div>
    </div>

    <!-- Two-Column Manager -->
    <div class="ev-two-col-split">
        <!-- Left Create / Edit Category Form -->
        <div class="ev-card">
            <div class="ev-card-head">
                <div>
                    <h3><i class="fi fi-rr-apps-add"></i> <span id="blogCatFormTitle">Add Category</span></h3>
                    <p>Create or update a blog category archive</p>
                </div>
            </div>
            <form id="v3BlogCatForm" class="ev-cat-form" autocomplete="off">
                <input type="hidden" name="id" id="blogCatId" value="">

                <div class="ev-field">
                    <label for="blogCatTitle">Category Name <span class="ev-req">*</span></label>
                    <input type="text" name="title" id="blogCatTitle" class="ev-input" placeholder="e.g. Workshop Guides" required>
                </div>

                <div class="ev-field">
                    <label for="blogCatSlug">URL Slug</label>
                    <input type="text" name="slug" id="blogCatSlug" class="ev-input" placeholder="auto-generated-from-name">
                </div>

                <div class="ev-field">
                    <label for="blogCatParent">Parent Category</label>
                    <select name="parent_id" id="blogCatParent" class="ev-input">
                        <option value="0">None (Top Level)</option>
                    </select>
                </div>

                <div class="ev-field">
                    <label for="blogCatDesc">Description</label>
                    <textarea name="description" id="blogCatDesc" class="ev-input ev-textarea-sm" rows="3" placeholder="Short summary of this editorial category..."></textarea>
                </div>

                <div class="ev-form-footer ev-form-footer-compact">
                    <button type="button" id="blogCatCancelBtn" class="ev-btn ev-btn-ghost ev-hidden">Cancel Edit</button>
                    <button type="submit" id="blogCatSubmitBtn" class="ev-btn ev-btn-primary">
                        <i class="fi fi-rr-disk"></i>
                        <span id="blogCatSubmitLabel">Save Category</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- Right Categories List Table -->
        <div class="ev-card">
            <div class="ev-card-head">
                <div>
                    <h3><i class="fi fi-rr-list"></i> All Blog Categories</h3>
                    <p>Articles assigned to each editorial topic</p>
                </div>
                <div class="ev-search-wrap">
                    <i class="fi fi-rr-search"></i>
                    <input type="text" id="blogCatSearchInput" class="ev-search-input" placeholder="Search categories...">
                </div>
            </div>
            <div class="ev-table-responsive">
                <table class="ev-table">
                    <thead>
                        <tr>
                            <th>Category</th>
                            <th>Parent</th>
                            <th>Posts</th>
                            <th class="ev-text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="blogCatTableBody">
                        <tr>
                            <td colspan="4" class="ev-empty-cell">Loading blog categories...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
