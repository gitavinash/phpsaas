<?php
/**
 * V3 Add New Policy Page (Uses Current Add New Event UI)
 * Path: /app/dashboard/v3/default/desktop/policy/add.php
 * Route: /dashboard/policy/add/
 */
?>

<div class="ev-dash-wrapper" id="v3PolicyFormApp" data-mode="create">
    <div class="ev-header-bar">
        <div class="ev-header-left">
            <div class="ev-header-icon">
                <i class="fi fi-rr-shield-check"></i>
            </div>
            <div class="ev-header-titles">
                <h1>Add New Policy</h1>
                <p>Create privacy statements, terms of service, cancellation rules, or legal pages</p>
            </div>
        </div>
        <div class="ev-header-actions">
            <a href="/dashboard/policy/list/" class="ev-btn ev-btn-ghost">
                <i class="fi fi-rr-arrow-left"></i>
                <span>Back to Policies</span>
            </a>
        </div>
    </div>

    <form id="v3PolicyForm" enctype="multipart/form-data" autocomplete="off">
        <?php require __DIR__ . '/_form_fields.php'; ?>
    </form>
</div>
