<?php

/**
 * V3 Blog Posts Directory
 * Path: /app/dashboard/v3/default/desktop/blog/list.php
 * Route: /dashboard/blog/list/
 */

$initStatus = isset($_GET['status']) ? htmlspecialchars(strtolower(trim((string) $_GET['status'])), ENT_QUOTES, 'UTF-8') : 'all';
?>

<div class="ev-dash-wrapper" id="v3BlogListApp" data-status="<?php echo $initStatus; ?>">

    <!-- Header -->
    <div class="ev-header-bar">
        <div class="ev-header-left">
            <div class="ev-header-icon">
                <i class="fi fi-rr-edit"></i>
            </div>
            <div class="ev-header-titles">
                <h1>Editorial &amp; Blog Posts</h1>
                <p>Write, organize, and publish stories, event recaps, and journal articles</p>
            </div>
        </div>
        <div class="ev-header-actions">
            <a href="/dashboard/blog/category/" class="ev-btn ev-btn-ghost">
                <i class="fi fi-rr-tags"></i>
                <span>Blog Categories</span>
            </a>
            <a href="/dashboard/blog/add/" class="ev-btn ev-btn-primary">
                <i class="fi fi-rr-add"></i>
                <span>Add New Blog</span>
            </a>
        </div>
    </div>

    <!-- KPI Row -->
    <div class="ev-kpi-grid ev-kpi-grid-4">
        <div class="ev-kpi-card is-indigo">
            <div class="ev-kpi-icon"><i class="fi fi-rr-document-signed"></i></div>
            <div class="ev-kpi-body">
                <span class="ev-kpi-label">Total Articles</span>
                <strong class="ev-kpi-value" id="blogKpiTotal">--</strong>
                <span class="ev-kpi-sub">All stories in editorial feed</span>
            </div>
        </div>
        <div class="ev-kpi-card is-emerald">
            <div class="ev-kpi-icon"><i class="fi fi-rr-check-circle"></i></div>
            <div class="ev-kpi-body">
                <span class="ev-kpi-label">Published</span>
                <strong class="ev-kpi-value" id="blogKpiPublished">--</strong>
                <span class="ev-kpi-sub">Live &amp; visible to readers</span>
            </div>
        </div>
        <div class="ev-kpi-card is-amber">
            <div class="ev-kpi-icon"><i class="fi fi-rr-edit"></i></div>
            <div class="ev-kpi-body">
                <span class="ev-kpi-label">Drafts</span>
                <strong class="ev-kpi-value" id="blogKpiDrafts">--</strong>
                <span class="ev-kpi-sub">Saved unpublished articles</span>
            </div>
        </div>
        <div class="ev-kpi-card is-blue">
            <div class="ev-kpi-icon"><i class="fi fi-rr-star"></i></div>
            <div class="ev-kpi-body">
                <span class="ev-kpi-label">Featured</span>
                <strong class="ev-kpi-value" id="blogKpiFeatured">--</strong>
                <span class="ev-kpi-sub">Highlighted on journal home</span>
            </div>
        </div>
    </div>

    <!-- Toolbar -->
    <div class="ev-toolbar-card">
        <div class="ev-status-tabs" id="blogStatusTabs">
            <button type="button" class="ev-tab-btn <?php echo ($initStatus === 'all' || $initStatus === '') ? 'active' : ''; ?>" data-status="all">All Posts <span class="ev-tab-count" id="blogTabCountAll">0</span></button>
            <button type="button" class="ev-tab-btn <?php echo ($initStatus === 'published' || $initStatus === '1') ? 'active' : ''; ?>" data-status="published">Published <span class="ev-tab-count" id="blogTabCountPublished">0</span></button>
            <button type="button" class="ev-tab-btn <?php echo ($initStatus === 'draft' || $initStatus === '0') ? 'active' : ''; ?>" data-status="draft">Drafts <span class="ev-tab-count" id="blogTabCountDraft">0</span></button>
        </div>

        <div class="ev-filter-controls">
            <select id="blogCategoryFilter" class="ev-select-sm" aria-label="Filter by category">
                <option value="0">All Categories</option>
            </select>
            <div class="ev-search-wrap">
                <i class="fi fi-rr-search"></i>
                <input type="search" id="blogSearchInput" class="ev-search-input" placeholder="Search blog title or category...">
            </div>
            <button type="button" id="blogRefreshBtn" class="ev-btn ev-btn-icon" title="Refresh blogs">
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
                        <th>Article</th>
                        <th>Category</th>
                        <th>Published On</th>
                        <th>Status</th>
                        <th class="ev-text-right">Actions</th>
                    </tr>
                </thead>
                <tbody id="blogCatalogBody">
                    <tr>
                        <td colspan="5" class="ev-empty-cell">Loading blog posts...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
