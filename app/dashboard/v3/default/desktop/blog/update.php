<?php

/**
 * V3 Edit Blog Page (Uses Current Add New Event UI)
 * Path: /app/dashboard/v3/default/desktop/blog/update.php
 * Route: /dashboard/blog/update/?id=...
 */

$editBlogId = isset($_GET['id']) ? htmlspecialchars(trim((string) $_GET['id']), ENT_QUOTES, 'UTF-8') : '';
?>

<div class="ev-dash-wrapper" id="v3BlogFormApp" data-mode="edit" data-blog-id="<?php echo $editBlogId; ?>">
    <div class="ev-header-bar">
        <div class="ev-header-left">
            <div class="ev-header-icon">
                <i class="fi fi-rr-edit"></i>
            </div>
            <div class="ev-header-titles">
                <h1 id="v3BlogFormHeading">Edit Blog Post</h1>
                <p>Update article content, category, featured image, and sharing metadata</p>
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

    <form id="v3BlogForm" enctype="multipart/form-data" autocomplete="off">
        <?php require __DIR__ . '/_form_fields.php'; ?>
    </form>
</div>
