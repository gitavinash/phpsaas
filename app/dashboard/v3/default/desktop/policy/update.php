<?php
/**
 * V3 Edit Policy Page (Uses Current Add New Event UI)
 * Path: /app/dashboard/v3/default/desktop/policy/update.php
 * Route: /dashboard/policy/update/?id=...
 */

$encodedPolicyId = htmlspecialchars(trim((string) ($_GET['id'] ?? ($id ?? ''))), ENT_QUOTES, 'UTF-8');
?>

<div class="ev-dash-wrapper" id="v3PolicyFormApp" data-mode="edit" data-policy-id="<?php echo $encodedPolicyId; ?>">
    <div class="ev-header-bar">
        <div class="ev-header-left">
            <div class="ev-header-icon">
                <i class="fi fi-rr-document-signed"></i>
            </div>
            <div class="ev-header-titles">
                <h1 id="v3PolicyFormHeading">Edit Policy Page</h1>
                <p>Modify legal clauses, update permalink settings, and revise sharing metadata</p>
            </div>
        </div>
        <div class="ev-header-actions">
            <a href="/dashboard/policy/list/" class="ev-btn ev-btn-ghost">
                <i class="fi fi-rr-arrow-left"></i>
                <span>Back to Policies</span>
            </a>
            <a href="/dashboard/policy/add/" class="ev-btn ev-btn-primary">
                <i class="fi fi-rr-add"></i>
                <span>Add New Policy</span>
            </a>
        </div>
    </div>

    <form id="v3PolicyForm" enctype="multipart/form-data" autocomplete="off">
        <?php require __DIR__ . '/_form_fields.php'; ?>
    </form>
</div>
