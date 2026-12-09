<?php

/**
 * V3 Add New Blog Page (Uses Current Add New Event UI)
 * Path: /app/dashboard/v3/default/desktop/blog/add.php
 * Route: /dashboard/blog/add/
 */
?>

<div class="ev-dash-wrapper" id="v3BlogFormApp" data-mode="create">
    <div class="ev-header-bar">
        <div class="ev-header-left">
            <div class="ev-header-icon">
                <i class="fi fi-rr-add-document"></i>
            </div>
            <div class="ev-header-titles">
                <h1>Add New Blog</h1>
                <p>Write a new article, set SEO/social tags, and publish to your editorial feed</p>
            </div>
        </div>
        <div class="ev-header-actions">
            <a href="/dashboard/blog/list/" class="ev-btn ev-btn-ghost">
                <i class="fi fi-rr-arrow-left"></i>
                <span>Back to Blogs</span>
            </a>
        </div>
    </div>

    <form id="v3BlogForm" enctype="multipart/form-data" autocomplete="off">
        <?php require __DIR__ . '/_form_fields.php'; ?>
    </form>
</div>
