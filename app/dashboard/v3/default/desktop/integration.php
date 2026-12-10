<?php

/**
 * V3 Integration Hub — Minimal Installed Plugins Overview
 * Path: /app/dashboard/v3/default/desktop/integration.php
 * Route: /dashboard/integration/
 */

$isDmRole = (isset($site_access_type) && strtolower((string) $site_access_type) === 'digital_marketing');
?>

<div class="ev-dash-wrapper integration-minimal-wrapper" id="integrationInstalledApp" data-role="<?php echo $isDmRole ? 'digital_marketing' : 'administrator'; ?>">
    <div class="ev-header-bar">
        <div class="ev-header-left">
            <div class="ev-header-icon">
                <i class="fi fi-rr-plug-connection"></i>
            </div>
            <div class="ev-header-titles">
                <h1>Installed Plugins</h1>
                <p>Manage active integrations and open plugin settings.</p>
            </div>
        </div>
        <div class="ev-header-actions">
            <a href="/dashboard/integration/add/" class="ev-btn ev-btn-primary">
                <i class="fi fi-rr-add"></i>
                <span>Add New</span>
            </a>
        </div>
    </div>

    <div class="ev-toolbar-card">
        <div class="ev-status-tabs" id="installedStatusTabs">
            <button type="button" class="ev-tab-btn active" data-status="all">All</button>
            <button type="button" class="ev-tab-btn" data-status="active">Active</button>
            <button type="button" class="ev-tab-btn" data-status="inactive">Inactive</button>
        </div>

        <div class="ev-filter-controls">
            <div class="ev-search-wrap">
                <i class="fi fi-rr-search"></i>
                <input type="search" id="installedSearchInput" class="ev-search-input" placeholder="Search plugins..." autocomplete="off">
            </div>
            <select id="installedCategoryFilter" class="integration-cat-select" aria-label="Filter by category">
                <option value="all">All Categories</option>
                <option value="leadgen">Lead Gen &amp; Ads</option>
                <option value="content">Content &amp; Media</option>
                <option value="messaging">Messaging &amp; Email</option>
                <?php if (!$isDmRole) { ?>
                    <option value="payments">Payments &amp; Banking</option>
                <?php } ?>
                <option value="developer">Developer &amp; Automation</option>
            </select>
        </div>
    </div>

    <div class="integration-installed-card">
        <div class="integration-installed-head">
            <div>Plugin</div>
            <div>Status</div>
            <div class="ev-text-right">Actions</div>
        </div>
        <div class="integration-installed-list" id="installedPluginsList">
            <div class="integration-list-loading">
                <i class="fi fi-rr-spinner"></i>
                <span>Loading installed plugins...</span>
            </div>
        </div>
    </div>
</div>
