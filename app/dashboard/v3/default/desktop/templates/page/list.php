<?php

/**
 * V3 Pages Directory View
 * Path: /app/dashboard/v3/default/desktop/templates/page/list.php
 * Route: /dashboard/page/?type=list
 */

$initStatus = isset($_GET['status']) ? htmlspecialchars(strtolower(trim((string) $_GET['status'])), ENT_QUOTES, 'UTF-8') : 'all';
?>

<div class="ev-dash-wrapper" id="v3PagesListApp" data-status="<?php echo $initStatus; ?>">

    <!-- Header -->
    <div class="ev-header-bar">
        <div class="ev-header-left">
            <div class="ev-header-icon">
                <i class="fi fi-rr-document"></i>
            </div>
            <div class="ev-header-titles">
                <h1>Website Pages</h1>
                <p>Create, edit, duplicate, and manage static landing pages for your storefront</p>
            </div>
        </div>
        <div class="ev-header-actions">
            <a href="/dashboard/page/?type=add&editor=true" class="ev-btn ev-btn-primary">
                <i class="fi fi-rr-add"></i>
                <span>Add New Page</span>
            </a>
        </div>
    </div>

    <!-- KPI Row -->
    <div class="ev-kpi-grid ev-kpi-grid-3">
        <div class="ev-kpi-card is-indigo">
            <div class="ev-kpi-icon"><i class="fi fi-rr-document"></i></div>
            <div class="ev-kpi-body">
                <span class="ev-kpi-label">Total Pages</span>
                <strong class="ev-kpi-value" id="pgKpiTotal">--</strong>
                <span class="ev-kpi-sub">All static &amp; CMS pages</span>
            </div>
        </div>
        <div class="ev-kpi-card is-emerald">
            <div class="ev-kpi-icon"><i class="fi fi-rr-check-circle"></i></div>
            <div class="ev-kpi-body">
                <span class="ev-kpi-label">Published</span>
                <strong class="ev-kpi-value" id="pgKpiPublished">--</strong>
                <span class="ev-kpi-sub">Live on your website</span>
            </div>
        </div>
        <div class="ev-kpi-card is-amber">
            <div class="ev-kpi-icon"><i class="fi fi-rr-edit"></i></div>
            <div class="ev-kpi-body">
                <span class="ev-kpi-label">Drafts</span>
                <strong class="ev-kpi-value" id="pgKpiDrafts">--</strong>
                <span class="ev-kpi-sub">Hidden / unpublished pages</span>
            </div>
        </div>
    </div>

    <!-- Toolbar -->
    <div class="ev-toolbar-card">
        <div class="ev-status-tabs" id="pgStatusTabs">
            <button type="button" class="ev-tab-btn <?php echo ($initStatus === 'all' || $initStatus === '') ? 'active' : ''; ?>" data-status="all">All Pages <span class="ev-tab-count" id="pgTabCountAll">0</span></button>
            <button type="button" class="ev-tab-btn <?php echo ($initStatus === 'published' || $initStatus === '1') ? 'active' : ''; ?>" data-status="published">Published <span class="ev-tab-count" id="pgTabCountPublished">0</span></button>
            <button type="button" class="ev-tab-btn <?php echo ($initStatus === 'draft' || $initStatus === '0') ? 'active' : ''; ?>" data-status="draft">Drafts <span class="ev-tab-count" id="pgTabCountDraft">0</span></button>
        </div>

        <div class="ev-filter-controls">
            <div class="ev-search-wrap">
                <i class="fi fi-rr-search"></i>
                <input type="search" id="pgSearchInput" class="ev-search-input" placeholder="Search page title or URL...">
            </div>
            <button type="button" id="pgRefreshBtn" class="ev-btn ev-btn-icon" title="Refresh pages">
                <i class="fi fi-rr-refresh"></i>
            </button>
        </div>
    </div>

    <!-- Table Card -->
    <div class="ev-card">
        <div class="ev-table-responsive">
            <table class="ev-table">
                <thead>
                    <tr>
                        <th>Page Title &amp; URL</th>
                        <th>Author</th>
                        <th>Updated On</th>
                        <th>Status</th>
                        <th class="ev-text-right">Actions</th>
                    </tr>
                </thead>
                <tbody id="pgCatalogBody">
                    <tr>
                        <td colspan="5" class="ev-empty-cell">Loading pages...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
