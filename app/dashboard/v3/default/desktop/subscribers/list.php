<?php

/**
 * V3 Newsletter Subscribers Directory View
 * Path: /app/dashboard/v3/default/desktop/subscribers/list.php
 * Route: /dashboard/subscribers/list/
 */

$rawStatus = isset($_GET['status']) ? strtolower(trim((string) $_GET['status'])) : 'all';
if ($rawStatus === '0') {
    $rawStatus = '2';
}
$initStatus = in_array($rawStatus, ['1', '2'], true) ? $rawStatus : 'all';
?>

<div class="v3-sb-wrapper" id="v3SubscribersListApp" data-status="<?php echo htmlspecialchars($initStatus, ENT_QUOTES, 'UTF-8'); ?>">

    <!-- Header -->
    <div class="v3-sb-header-bar">
        <div class="v3-sb-header-left">
            <div class="v3-sb-header-icon">
                <i class="fi fi-rr-envelope"></i>
            </div>
            <div>
                <h1>Newsletter Subscribers</h1>
                <p>Manage verified newsletter opt-ins, pending verifications, and export your audience list</p>
            </div>
        </div>
        <div class="v3-sb-header-actions">
            <button type="button" id="v3SbExportCsvBtn" class="ev-btn ev-btn-ghost">
                <i class="fi fi-rr-download"></i>
                <span>Export CSV</span>
            </button>
            <button type="button" id="v3SbOpenAddBtn" class="ev-btn ev-btn-primary">
                <i class="fi fi-rr-add"></i>
                <span>Add Subscriber</span>
            </button>
        </div>
    </div>

    <!-- Quick Add Bar (Collapsible) -->
    <div class="v3-sb-add-card v3-sb-hidden" id="v3SbAddCard">
        <form id="v3SbAddForm" class="v3-sb-add-form" autocomplete="off">
            <div class="v3-sb-add-field">
                <label for="v3SbAddEmail">Subscriber Email Address <span class="v3-sb-req">*</span></label>
                <input type="email" id="v3SbAddEmail" name="email" class="v3-sb-input" placeholder="e.g. reader@example.com" required>
            </div>
            <div class="v3-sb-add-status">
                <label for="v3SbAddConfirmed">Status</label>
                <select id="v3SbAddConfirmed" name="confirmed" class="v3-sb-input v3-sb-select">
                    <option value="1" selected>Confirmed</option>
                    <option value="0">Pending Verification</option>
                </select>
            </div>
            <div class="v3-sb-add-btns">
                <button type="submit" id="v3SbAddSubmitBtn" class="ev-btn ev-btn-primary">Save</button>
                <button type="button" id="v3SbAddCancelBtn" class="ev-btn ev-btn-ghost">Cancel</button>
            </div>
        </form>
    </div>

    <!-- KPI Cards -->
    <div class="v3-sb-kpi-grid">
        <div class="v3-sb-kpi-card">
            <div class="v3-sb-kpi-ico is-brand"><i class="fi fi-rr-users"></i></div>
            <div>
                <span class="v3-sb-kpi-label">Total Subscribers</span>
                <strong class="v3-sb-kpi-val" id="sbKpiTotal">--</strong>
            </div>
        </div>
        <div class="v3-sb-kpi-card">
            <div class="v3-sb-kpi-ico is-emerald"><i class="fi fi-rr-check-circle"></i></div>
            <div>
                <span class="v3-sb-kpi-label">Confirmed</span>
                <strong class="v3-sb-kpi-val" id="sbKpiConfirmed">--</strong>
            </div>
        </div>
        <div class="v3-sb-kpi-card">
            <div class="v3-sb-kpi-ico is-amber"><i class="fi fi-rr-hourglass-end"></i></div>
            <div>
                <span class="v3-sb-kpi-label">Pending Verification</span>
                <strong class="v3-sb-kpi-val" id="sbKpiPending">--</strong>
            </div>
        </div>
        <div class="v3-sb-kpi-card">
            <div class="v3-sb-kpi-ico is-blue"><i class="fi fi-rr-calendar-check"></i></div>
            <div>
                <span class="v3-sb-kpi-label">Last 30 Days</span>
                <strong class="v3-sb-kpi-val" id="sbKpiRecent">--</strong>
            </div>
        </div>
    </div>

    <!-- Table Card -->
    <div class="v3-sb-card">
        <div class="v3-sb-toolbar">
            <div class="v3-sb-tabs" id="v3SbStatusTabs">
                <button type="button" class="v3-sb-tab <?php echo ($initStatus === 'all') ? 'is-active' : ''; ?>" data-status="all">All Subscribers</button>
                <button type="button" class="v3-sb-tab <?php echo ($initStatus === '1') ? 'is-active' : ''; ?>" data-status="1">Confirmed</button>
                <button type="button" class="v3-sb-tab <?php echo ($initStatus === '2') ? 'is-active' : ''; ?>" data-status="2">Pending</button>
            </div>

            <div class="v3-sb-filters">
                <div class="ev-search-wrap">
                    <i class="fi fi-rr-search"></i>
                    <input type="text" id="v3SbSearchInput" class="ev-search-input" placeholder="Search email address...">
                </div>
                <div class="v3-sb-date-wrap">
                    <i class="fi fi-rr-calendar"></i>
                    <input type="text" id="v3SbDateRange" class="v3-sb-input v3-sb-date-input" placeholder="Filter by join date" readonly>
                </div>
            </div>
        </div>

        <div class="ev-table-responsive">
            <table class="ev-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Email Address</th>
                        <th>Status</th>
                        <th>Joined On</th>
                        <th>Verified On</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="v3SbTableBody">
                    <tr>
                        <td colspan="6" class="ev-empty-cell">Loading subscribers...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
