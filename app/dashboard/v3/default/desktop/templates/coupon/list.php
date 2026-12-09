<?php

/**
 * V3 Coupons Directory Page
 * Path: /app/dashboard/v3/default/desktop/templates/coupon/list.php
 * Route: /dashboard/coupon/?type=list&status=...
 */

$initStatus = isset($_GET['status']) ? htmlspecialchars(trim((string) $_GET['status']), ENT_QUOTES, 'UTF-8') : 'all';
?>

<div class="v3-cp-wrapper" id="v3CouponListApp" data-status="<?php echo $initStatus; ?>">

    <!-- Header -->
    <div class="v3-cp-header-bar">
        <div class="v3-cp-header-left">
            <div class="v3-cp-header-icon">
                <i class="fi fi-rr-badge-percent"></i>
            </div>
            <div>
                <h1>Coupons &amp; Promo Codes</h1>
                <p>Manage promotional discounts, usage caps, and expiration schedules</p>
            </div>
        </div>
        <div class="v3-cp-header-actions">
            <a href="/dashboard/coupon/?type=add" class="ev-btn ev-btn-primary">
                <i class="fi fi-rr-add"></i>
                <span>Add New Coupon</span>
            </a>
        </div>
    </div>

    <!-- KPI Row -->
    <div class="v3-cp-kpi-grid">
        <div class="v3-cp-kpi-card">
            <div class="v3-cp-kpi-ico is-brand"><i class="fi fi-rr-ticket"></i></div>
            <div>
                <span class="v3-cp-kpi-label">Total Coupons</span>
                <strong class="v3-cp-kpi-val" id="cpKpiTotal">--</strong>
            </div>
        </div>
        <div class="v3-cp-kpi-card">
            <div class="v3-cp-kpi-ico is-emerald"><i class="fi fi-rr-check-circle"></i></div>
            <div>
                <span class="v3-cp-kpi-label">Active Now</span>
                <strong class="v3-cp-kpi-val" id="cpKpiActive">--</strong>
            </div>
        </div>
        <div class="v3-cp-kpi-card">
            <div class="v3-cp-kpi-ico is-amber"><i class="fi fi-rr-pause-circle"></i></div>
            <div>
                <span class="v3-cp-kpi-label">Paused / Expired</span>
                <strong class="v3-cp-kpi-val" id="cpKpiExpired">--</strong>
            </div>
        </div>
        <div class="v3-cp-kpi-card">
            <div class="v3-cp-kpi-ico is-blue"><i class="fi fi-rr-users"></i></div>
            <div>
                <span class="v3-cp-kpi-label">Total Redemptions</span>
                <strong class="v3-cp-kpi-val" id="cpKpiUsed">--</strong>
            </div>
        </div>
    </div>

    <!-- Table Card -->
    <div class="v3-cp-card">
        <div class="v3-cp-table-toolbar">
            <div class="v3-cp-filter-tabs" id="cpListStatusTabs">
                <button type="button" class="v3-cp-tab <?php echo ($initStatus === 'all' || $initStatus === '') ? 'is-active' : ''; ?>" data-status="all">All Coupons</button>
                <button type="button" class="v3-cp-tab <?php echo ($initStatus === '1') ? 'is-active' : ''; ?>" data-status="1">Active</button>
                <button type="button" class="v3-cp-tab <?php echo ($initStatus === '2' || $initStatus === '0') ? 'is-active' : ''; ?>" data-status="2">Paused / Expired</button>
            </div>
            <div class="ev-search-wrap">
                <i class="fi fi-rr-search"></i>
                <input type="text" id="cpListSearch" class="ev-search-input" placeholder="Search promo code or title...">
            </div>
        </div>

        <div class="ev-table-responsive">
            <table class="ev-table">
                <thead>
                    <tr>
                        <th>Code &amp; Title</th>
                        <th>Discount</th>
                        <th>Min. Order</th>
                        <th>Payment</th>
                        <th>Usage</th>
                        <th>Expiry</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="cpListTableBody">
                    <tr>
                        <td colspan="8" class="ev-empty-cell">Loading coupons...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
