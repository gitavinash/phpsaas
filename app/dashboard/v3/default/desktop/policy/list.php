<?php
/**
 * V3 Policies & Legal Terms Directory View
 * Path: /app/dashboard/v3/default/desktop/policy/list.php
 * Route: /dashboard/policy/list/
 */

$initStatus = isset($_GET['status']) ? htmlspecialchars(strtolower(trim((string) $_GET['status'])), ENT_QUOTES, 'UTF-8') : '';
?>

<div class="ev-dash-wrapper" id="policyListApp" data-status="<?php echo $initStatus; ?>">
    <!-- Header -->
    <div class="ev-header-bar">
        <div class="ev-header-left">
            <div class="ev-header-icon">
                <i class="fi fi-rr-shield-check"></i>
            </div>
            <div class="ev-header-titles">
                <h1>Policies &amp; Legal Terms</h1>
                <p>Manage customer terms of service, privacy statements, cancellation rules, and compliance pages</p>
            </div>
        </div>
        <div class="ev-header-actions">
            <a href="/dashboard/policy/add/" class="ev-btn ev-btn-primary">
                <i class="fi fi-rr-add"></i>
                <span>Add Policy</span>
            </a>
        </div>
    </div>

    <!-- KPI Row -->
    <div class="ev-kpi-grid ev-kpi-grid-4">
        <div class="ev-kpi-card is-indigo">
            <div class="ev-kpi-icon"><i class="fi fi-rr-document-signed"></i></div>
            <div class="ev-kpi-body">
                <span class="ev-kpi-label">Total Policies</span>
                <strong class="ev-kpi-value" id="statTotalPolicies">--</strong>
                <span class="ev-kpi-sub">All legal &amp; compliance pages</span>
            </div>
        </div>
        <div class="ev-kpi-card is-emerald">
            <div class="ev-kpi-icon"><i class="fi fi-rr-shield-check"></i></div>
            <div class="ev-kpi-body">
                <span class="ev-kpi-label">Active Policies</span>
                <strong class="ev-kpi-value" id="statActivePolicies">--</strong>
                <span class="ev-kpi-sub">Enabled &amp; visible to visitors</span>
            </div>
        </div>
        <div class="ev-kpi-card is-blue">
            <div class="ev-kpi-icon"><i class="fi fi-rr-globe"></i></div>
            <div class="ev-kpi-body">
                <span class="ev-kpi-label">Published on Web</span>
                <strong class="ev-kpi-value" id="statPublishedPolicies">--</strong>
                <span class="ev-kpi-sub">Indexed with live storefront URLs</span>
            </div>
        </div>
        <div class="ev-kpi-card is-amber">
            <div class="ev-kpi-icon"><i class="fi fi-rr-edit"></i></div>
            <div class="ev-kpi-body">
                <span class="ev-kpi-label">Draft / Inactive</span>
                <strong class="ev-kpi-value" id="statDraftPolicies">--</strong>
                <span class="ev-kpi-sub">Unpublished policy drafts</span>
            </div>
        </div>
    </div>

    <!-- Toolbar -->
    <div class="ev-toolbar-card">
        <div class="ev-status-tabs" id="policyStatusTabs">
            <button type="button" class="ev-tab-btn <?php echo ($initStatus === '' || $initStatus === 'all') ? 'active' : ''; ?>" data-status="">All Policies <span class="ev-tab-count" id="policyTabCountAll">0</span></button>
            <button type="button" class="ev-tab-btn <?php echo $initStatus === '1' ? 'active' : ''; ?>" data-status="1">Active <span class="ev-tab-count" id="policyTabCountActive">0</span></button>
            <button type="button" class="ev-tab-btn <?php echo $initStatus === '0' ? 'active' : ''; ?>" data-status="0">Drafts <span class="ev-tab-count" id="policyTabCountDraft">0</span></button>
        </div>

        <div class="ev-filter-controls">
            <select id="policyPerPage" class="ev-select-sm" aria-label="Rows per page">
                <option value="10">10 / page</option>
                <option value="25" selected>25 / page</option>
                <option value="50">50 / page</option>
            </select>
            <div class="ev-search-wrap">
                <i class="fi fi-rr-search"></i>
                <input type="search" id="policySearchInput" class="ev-search-input" placeholder="Search policy title, URL slug..." autocomplete="off">
            </div>
            <button type="button" id="btnResetPolicyFilters" class="ev-btn ev-btn-icon" title="Reset filters &amp; refresh">
                <i class="fi fi-rr-refresh"></i>
            </button>
        </div>
    </div>

    <!-- Table Card -->
    <div class="ev-card">
        <div class="ev-table-responsive">
            <table class="ev-table" id="policyDataTable">
                <thead>
                    <tr>
                        <th>Policy &amp; URL</th>
                        <th>Published On</th>
                        <th>Status</th>
                        <th class="ev-text-right">Actions</th>
                    </tr>
                </thead>
                <tbody id="policyTableBody">
                    <tr>
                        <td colspan="4" class="ev-empty-cell">Loading policies...</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="ev-pagination-bar ev-hidden" id="policyPaginationBar">
            <span class="ev-page-info" id="policyPaginationInfo">Showing 0 policies</span>
            <div class="ev-page-btns" id="policyPaginationPages"></div>
        </div>
    </div>
</div>
