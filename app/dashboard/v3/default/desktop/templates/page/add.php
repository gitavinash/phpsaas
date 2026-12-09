<?php

/**
 * V3 Add New Page View (Matches Current Add New Event UI)
 * Path: /app/dashboard/v3/default/desktop/templates/page/add.php
 * Route: /dashboard/page/?type=add&editor=true
 */

$duplicateId = isset($_GET['duplicate_id']) ? htmlspecialchars(trim((string) $_GET['duplicate_id']), ENT_QUOTES, 'UTF-8') : '';
?>

<div class="ev-dash-wrapper" id="v3PageFormApp" data-mode="create" data-duplicate-id="<?php echo $duplicateId; ?>">
    <div class="ev-header-bar">
        <div class="ev-header-left">
            <div class="ev-header-icon">
                <i class="fi fi-rr-add-document"></i>
            </div>
            <div class="ev-header-titles">
                <h1>Add New Page</h1>
                <p>Create a website page, configure SEO &amp; social sharing tags, and publish live</p>
            </div>
        </div>
        <div class="ev-header-actions">
            <a href="/dashboard/page/?type=list" class="ev-btn ev-btn-ghost">
                <i class="fi fi-rr-arrow-left"></i>
                <span>All Pages</span>
            </a>
        </div>
    </div>

    <form id="v3PageForm" enctype="multipart/form-data" autocomplete="off">
        <?php require __DIR__ . '/_form_fields.php'; ?>
    </form>
</div>
