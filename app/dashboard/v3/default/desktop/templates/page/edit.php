<?php

/**
 * V3 Edit Page View (Matches Current Add New Event UI)
 * Path: /app/dashboard/v3/default/desktop/templates/page/edit.php
 * Route: /dashboard/page/?type=edit&editor=true&id=...
 */

$editPageId = isset($_GET['id']) ? htmlspecialchars(trim((string) $_GET['id']), ENT_QUOTES, 'UTF-8') : '';
?>

<div class="ev-dash-wrapper" id="v3PageFormApp" data-mode="edit" data-page-id="<?php echo $editPageId; ?>">
    <div class="ev-header-bar">
        <div class="ev-header-left">
            <div class="ev-header-icon">
                <i class="fi fi-rr-edit"></i>
            </div>
            <div class="ev-header-titles">
                <h1 id="v3PageFormHeading">Edit Page</h1>
                <p>Modify page content, permalink URL, featured image, and sharing metadata</p>
            </div>
        </div>
        <div class="ev-header-actions">
            <a href="/dashboard/page/?type=list" class="ev-btn ev-btn-ghost">
                <i class="fi fi-rr-arrow-left"></i>
                <span>All Pages</span>
            </a>
            <a href="/dashboard/page/?type=add&editor=true" class="ev-btn ev-btn-primary">
                <i class="fi fi-rr-add"></i>
                <span>Add New Page</span>
            </a>
        </div>
    </div>

    <form id="v3PageForm" enctype="multipart/form-data" autocomplete="off">
        <?php require __DIR__ . '/_form_fields.php'; ?>
    </form>
</div>
