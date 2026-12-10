<?php

/**
 * V3 Sidebar Navigation Menu
 * Component: app/dashboard/v3/default/desktop/dashboard/app/aside/aleya.php
 * Comprehensive travel management system navigation.
 */

$requestPath = $_SERVER['REQUEST_URI'] ?? '';
$adminBaseUrl = defined('ADMIN_BASE_URL') ? ADMIN_BASE_URL : '';
$activeUrl = defined('ACTIVE_URL') ? ACTIVE_URL : '';
$currentUrl = $adminBaseUrl !== '' ? $adminBaseUrl : ($activeUrl !== '' ? $activeUrl : $requestPath);
$isDashboardActive = ($currentUrl === '/dashboard/' || $currentUrl === '/dashboard' || $currentUrl === '' || $currentUrl === '/' || $requestPath === '/dashboard/' || $requestPath === '/dashboard');

if (!function_exists('isAsideUrlActive')) {
    function isAsideUrlActive($pattern, $currentUrl, $requestUri = '')
    {
        $pattern = trim($pattern);
        if ($pattern === '') return false;
        $clean = trim($pattern, '/');
        if (strpos($currentUrl, $pattern) !== false || strpos($currentUrl, '/' . $clean) !== false || ($clean !== '' && strpos($currentUrl, $clean) !== false)) {
            return true;
        }
        if ($requestUri !== '' && (strpos($requestUri, $pattern) !== false || strpos($requestUri, '/' . $clean) !== false || ($clean !== '' && strpos($requestUri, $clean) !== false))) {
            return true;
        }
        return false;
    }
}

$leadStatus = isset($_GET['leadStatus']) ? (string)$_GET['leadStatus'] : '';
$acctStatus = isset($_GET['status']) ? (string)$_GET['status'] : '';

$isLeadsActive = isAsideUrlActive('/leads', $currentUrl, $requestPath);
$isLeadAllActive = (isAsideUrlActive('/leads/list', $currentUrl, $requestPath) && $leadStatus === '') || ($isLeadsActive && !isAsideUrlActive('/leads/add', $currentUrl, $requestPath) && $leadStatus === '');
$isLeadAddActive = isAsideUrlActive('/leads/add', $currentUrl, $requestPath);
$isLeadConfirmedActive = $isLeadsActive && $leadStatus === '1';
$isLeadPendingActive = $isLeadsActive && $leadStatus === '2';
$isLeadFollowupActive = $isLeadsActive && $leadStatus === '3';
$isLeadCancelledActive = $isLeadsActive && $leadStatus === '16';

// 1. CORE & SALES CRM / DIGITAL MARKETING
?>
<?php if ($site_access_type === 'digital_marketing' || $isDigitalMarketingPackage) { ?>
    <!-- 1. DIGITAL MARKETING SUITE (Package ID 6: Dashboard, Leads) -->
    <li class="header-section-name">
        <p>Digital Marketing<span>Campaigns &amp; Leads</span></p>
    </li>

    <li <?php echo ($isDashboardActive ? 'class="active"' : ''); ?> data-aside-nav="dashboard">
        <a href="/dashboard/"><i class="fi fi-rr-apps"></i> Dashboard</a>
        <div class="side-menu">
            <ul>
                <li><a href="/dashboard/"><i class="fi-rr-apps"></i> Overview</a></li>
            </ul>
        </div>
        <div class="bottom-menu">
            <ul>
                <li><a href="/dashboard/"><i class="fi-rr-apps"></i> Overview</a></li>
            </ul>
        </div>
    </li>

    <li <?php echo ($isLeadsActive ? 'class="active"' : ''); ?> data-aside-nav="leads">
        <a href="/dashboard/leads/"><i class="fi fi-rr-chart-network"></i> Leads &amp; Inquiries</a>
        <div class="side-menu">
            <ul>
                <li <?php echo ($isLeadAllActive ? 'class="active"' : ''); ?>><a href="/dashboard/leads/list/" <?php echo ($isLeadAllActive ? 'class="active"' : ''); ?>><i class="fi-rr-apps-sort"></i> All Leads</a></li>
                <li <?php echo ($isLeadAddActive ? 'class="active"' : ''); ?>><a href="/dashboard/leads/add/" <?php echo ($isLeadAddActive ? 'class="active"' : ''); ?>><i class="fi fi-rr-add"></i> Add New Lead</a></li>
                <li <?php echo ($isLeadConfirmedActive ? 'class="active"' : ''); ?>><a href="/dashboard/leads/list/?leadStatus=1" <?php echo ($isLeadConfirmedActive ? 'class="active"' : ''); ?>><i class="fi-rr-check"></i> Confirmed Leads</a></li>
                <li <?php echo ($isLeadPendingActive ? 'class="active"' : ''); ?>><a href="/dashboard/leads/list/?leadStatus=2" <?php echo ($isLeadPendingActive ? 'class="active"' : ''); ?>><i class="fi-rr-hourglass-end"></i> Pending / Quotations</a></li>
                <li <?php echo ($isLeadFollowupActive ? 'class="active"' : ''); ?>><a href="/dashboard/leads/list/?leadStatus=3" <?php echo ($isLeadFollowupActive ? 'class="active"' : ''); ?>><i class="fi-rr-comment"></i> Follow-ups</a></li>
                <li <?php echo ($isLeadCancelledActive ? 'class="active"' : ''); ?>><a href="/dashboard/leads/list/?leadStatus=16" <?php echo ($isLeadCancelledActive ? 'class="active"' : ''); ?>><i class="fi-rr-cross-circle"></i> Cancelled Leads</a></li>
            </ul>
        </div>
        <div class="bottom-menu">
            <ul>
                <li <?php echo ($isLeadAllActive ? 'class="active"' : ''); ?>><a href="/dashboard/leads/list/" <?php echo ($isLeadAllActive ? 'class="active"' : ''); ?>><i class="fi-rr-apps-sort"></i> All Leads</a></li>
                <li <?php echo ($isLeadAddActive ? 'class="active"' : ''); ?>><a href="/dashboard/leads/add/" <?php echo ($isLeadAddActive ? 'class="active"' : ''); ?>><i class="fi fi-rr-add"></i> Add New Lead</a></li>
                <li <?php echo ($isLeadConfirmedActive ? 'class="active"' : ''); ?>><a href="/dashboard/leads/list/?leadStatus=1" <?php echo ($isLeadConfirmedActive ? 'class="active"' : ''); ?>><i class="fi-rr-check"></i> Confirmed Leads</a></li>
                <li <?php echo ($isLeadPendingActive ? 'class="active"' : ''); ?>><a href="/dashboard/leads/list/?leadStatus=2" <?php echo ($isLeadPendingActive ? 'class="active"' : ''); ?>><i class="fi-rr-hourglass-end"></i> Pending / Quotations</a></li>
                <li <?php echo ($isLeadFollowupActive ? 'class="active"' : ''); ?>><a href="/dashboard/leads/list/?leadStatus=3" <?php echo ($isLeadFollowupActive ? 'class="active"' : ''); ?>><i class="fi-rr-comment"></i> Follow-ups</a></li>
                <li <?php echo ($isLeadCancelledActive ? 'class="active"' : ''); ?>><a href="/dashboard/leads/list/?leadStatus=16" <?php echo ($isLeadCancelledActive ? 'class="active"' : ''); ?>><i class="fi-rr-cross-circle"></i> Cancelled Leads</a></li>
            </ul>
        </div>
    </li>

<?php } else { ?>
    <!-- 1. SALES CRM (Standard ERP Package) -->
    <li class="header-section-name">
        <p>Sales CRM<span>Daily Operations &amp; Leads</span></p>
    </li>

    <li <?php echo ($isDashboardActive ? 'class="active"' : ''); ?> data-aside-nav="dashboard">
        <a href="/dashboard/"><i class="fi fi-rr-apps"></i> Dashboard</a>
    </li>

    <li <?php echo ($isLeadsActive ? 'class="active"' : ''); ?> data-aside-nav="leads">
        <a href="/dashboard/leads/"><i class="fi fi-rr-chart-network"></i> Leads &amp; Inquiries</a>
        <div class="side-menu">
            <ul>
                <li <?php echo ($isLeadAllActive ? 'class="active"' : ''); ?>><a href="/dashboard/leads/list/" <?php echo ($isLeadAllActive ? 'class="active"' : ''); ?>><i class="fi-rr-apps-sort"></i> All Leads</a></li>
                <li <?php echo ($isLeadAddActive ? 'class="active"' : ''); ?>><a href="/dashboard/leads/add/" <?php echo ($isLeadAddActive ? 'class="active"' : ''); ?>><i class="fi fi-rr-add"></i> Add New Lead</a></li>
                <li <?php echo ($isLeadConfirmedActive ? 'class="active"' : ''); ?>><a href="/dashboard/leads/list/?leadStatus=1" <?php echo ($isLeadConfirmedActive ? 'class="active"' : ''); ?>><i class="fi-rr-check"></i> Confirmed Leads</a></li>
                <li <?php echo ($isLeadPendingActive ? 'class="active"' : ''); ?>><a href="/dashboard/leads/list/?leadStatus=2" <?php echo ($isLeadPendingActive ? 'class="active"' : ''); ?>><i class="fi-rr-hourglass-end"></i> Pending / Quotations</a></li>
                <li <?php echo ($isLeadFollowupActive ? 'class="active"' : ''); ?>><a href="/dashboard/leads/list/?leadStatus=3" <?php echo ($isLeadFollowupActive ? 'class="active"' : ''); ?>><i class="fi-rr-comment"></i> Follow-ups</a></li>
                <li <?php echo ($isLeadCancelledActive ? 'class="active"' : ''); ?>><a href="/dashboard/leads/list/?leadStatus=16" <?php echo ($isLeadCancelledActive ? 'class="active"' : ''); ?>><i class="fi-rr-cross-circle"></i> Cancelled Leads</a></li>
            </ul>
        </div>
        <div class="bottom-menu">
            <ul>
                <li <?php echo ($isLeadAllActive ? 'class="active"' : ''); ?>><a href="/dashboard/leads/list/" <?php echo ($isLeadAllActive ? 'class="active"' : ''); ?>><i class="fi-rr-apps-sort"></i> All Leads</a></li>
                <li <?php echo ($isLeadAddActive ? 'class="active"' : ''); ?>><a href="/dashboard/leads/add/" <?php echo ($isLeadAddActive ? 'class="active"' : ''); ?>><i class="fi fi-rr-add"></i> Add New Lead</a></li>
                <li <?php echo ($isLeadConfirmedActive ? 'class="active"' : ''); ?>><a href="/dashboard/leads/list/?leadStatus=1" <?php echo ($isLeadConfirmedActive ? 'class="active"' : ''); ?>><i class="fi-rr-check"></i> Confirmed Leads</a></li>
                <li <?php echo ($isLeadPendingActive ? 'class="active"' : ''); ?>><a href="/dashboard/leads/list/?leadStatus=2" <?php echo ($isLeadPendingActive ? 'class="active"' : ''); ?>><i class="fi-rr-hourglass-end"></i> Pending / Quotations</a></li>
                <li <?php echo ($isLeadFollowupActive ? 'class="active"' : ''); ?>><a href="/dashboard/leads/list/?leadStatus=3" <?php echo ($isLeadFollowupActive ? 'class="active"' : ''); ?>><i class="fi-rr-comment"></i> Follow-ups</a></li>
                <li <?php echo ($isLeadCancelledActive ? 'class="active"' : ''); ?>><a href="/dashboard/leads/list/?leadStatus=16" <?php echo ($isLeadCancelledActive ? 'class="active"' : ''); ?>><i class="fi-rr-cross-circle"></i> Cancelled Leads</a></li>
            </ul>
        </div>
    </li>

    <?php if ($site_access_type == 'administrator' || $site_access_type == 'operations' || $site_access_type == 'admin' || $site_access_type == 'superadmin' || $site_access_type == 'super_administrator') {
        $isOpsActive = !$isDashboardActive && isAsideUrlActive('/operations', $currentUrl, $requestPath);
        $isOpsListActive = $isOpsActive && (isAsideUrlActive('/operations/list', $currentUrl, $requestPath) || ($isOpsActive && !isAsideUrlActive('/operations/trips', $currentUrl, $requestPath) && !isAsideUrlActive('/operations/requests', $currentUrl, $requestPath) && !isAsideUrlActive('/operations/unassigned', $currentUrl, $requestPath) && !isAsideUrlActive('/operations/templates', $currentUrl, $requestPath)));
        $isOpsTripsActive = $isOpsActive && isAsideUrlActive('/operations/trips', $currentUrl, $requestPath);
        $isOpsRequestsActive = $isOpsActive && isAsideUrlActive('/operations/requests', $currentUrl, $requestPath);
        $isOpsUnassignedActive = $isOpsActive && isAsideUrlActive('/operations/unassigned', $currentUrl, $requestPath);
        $isOpsTemplatesActive = $isOpsActive && isAsideUrlActive('/operations/templates', $currentUrl, $requestPath);
    ?>
        <li class="ops-aside-item <?php echo ($isOpsActive ? 'active' : ''); ?>" data-aside-nav="operations">
            <a href="/dashboard/operations/"><i class="fi fi-rr-compass-alt"></i> Operations Hub</a>
            <div class="side-menu">
                <ul>
                    <li <?php echo ($isOpsListActive ? 'class="active"' : ''); ?>><a href="/dashboard/operations/list/" <?php echo ($isOpsListActive ? 'class="active"' : ''); ?>><i class="fi-rr-badge-check"></i> Confirmed Leads</a></li>
                    <li <?php echo ($isOpsTripsActive ? 'class="active"' : ''); ?>><a href="/dashboard/operations/trips/" <?php echo ($isOpsTripsActive ? 'class="active"' : ''); ?>><i class="fi-rr-plane-departure"></i> Trip Planner</a></li>
                    <li <?php echo ($isOpsRequestsActive ? 'class="active"' : ''); ?>><a href="/dashboard/operations/requests/" <?php echo ($isOpsRequestsActive ? 'class="active"' : ''); ?>><i class="fi-rr-paper-plane"></i> Booking Requests</a></li>
                    <li <?php echo ($isOpsUnassignedActive ? 'class="active"' : ''); ?>><a href="/dashboard/operations/unassigned/" <?php echo ($isOpsUnassignedActive ? 'class="active"' : ''); ?>><i class="fi-rr-user-add"></i> Assign Leads</a></li>
                    <li <?php echo ($isOpsTemplatesActive ? 'class="active"' : ''); ?>><a href="/dashboard/operations/templates/" <?php echo ($isOpsTemplatesActive ? 'class="active"' : ''); ?>><i class="fi-rr-file-edit"></i> Request Templates</a></li>
                </ul>
            </div>
            <div class="bottom-menu">
                <ul>
                    <li <?php echo ($isOpsListActive ? 'class="active"' : ''); ?>><a href="/dashboard/operations/list/" <?php echo ($isOpsListActive ? 'class="active"' : ''); ?>><i class="fi-rr-badge-check"></i> Confirmed Leads</a></li>
                    <li <?php echo ($isOpsTripsActive ? 'class="active"' : ''); ?>><a href="/dashboard/operations/trips/" <?php echo ($isOpsTripsActive ? 'class="active"' : ''); ?>><i class="fi-rr-plane-departure"></i> Trip Planner</a></li>
                    <li <?php echo ($isOpsRequestsActive ? 'class="active"' : ''); ?>><a href="/dashboard/operations/requests/" <?php echo ($isOpsRequestsActive ? 'class="active"' : ''); ?>><i class="fi-rr-paper-plane"></i> Booking Requests</a></li>
                    <li <?php echo ($isOpsUnassignedActive ? 'class="active"' : ''); ?>><a href="/dashboard/operations/unassigned/" <?php echo ($isOpsUnassignedActive ? 'class="active"' : ''); ?>><i class="fi-rr-user-add"></i> Assign Leads</a></li>
                    <li <?php echo ($isOpsTemplatesActive ? 'class="active"' : ''); ?>><a href="/dashboard/operations/templates/" <?php echo ($isOpsTemplatesActive ? 'class="active"' : ''); ?>><i class="fi-rr-file-edit"></i> Request Templates</a></li>
                </ul>
            </div>
        </li>
    <?php } ?>
<?php } ?>

<?php
// 1.5 ACCOUNTS & FINANCE (Administrator & Accountant) - Hidden in Digital Marketing Package (ID 6)
if (!$isDigitalMarketingPackage && ($site_access_type == 'administrator' || $site_access_type == 'accountant')) {
    $isAcctActive = isAsideUrlActive('/accounts', $currentUrl, $requestPath);
    $isAcctAllActive = $isAcctActive && $acctStatus === '';
    $isAcctPendingActive = $isAcctActive && $acctStatus === 'pending';
    $isAcctVerifiedActive = $isAcctActive && $acctStatus === 'verified';
?>
    <li <?php echo ($isAcctActive ? 'class="active"' : ''); ?> data-aside-nav="accounts">
        <a href="/dashboard/accounts/"><i class="fi fi-rr-wallet"></i> Accounts &amp; Ledger</a>
        <div class="side-menu">
            <ul>
                <li <?php echo ($isAcctAllActive ? 'class="active"' : ''); ?>><a href="/dashboard/accounts/" <?php echo ($isAcctAllActive ? 'class="active"' : ''); ?>><i class="fi-rr-apps-sort"></i> All Transactions</a></li>
                <li <?php echo ($isAcctPendingActive ? 'class="active"' : ''); ?>><a href="/dashboard/accounts/?status=pending" <?php echo ($isAcctPendingActive ? 'class="active"' : ''); ?>><i class="fi-rr-clock"></i> Pending Verification</a></li>
                <li <?php echo ($isAcctVerifiedActive ? 'class="active"' : ''); ?>><a href="/dashboard/accounts/?status=verified" <?php echo ($isAcctVerifiedActive ? 'class="active"' : ''); ?>><i class="fi-rr-badge-check"></i> Verified Collections</a></li>
            </ul>
        </div>
        <div class="bottom-menu">
            <ul>
                <li <?php echo ($isAcctAllActive ? 'class="active"' : ''); ?>><a href="/dashboard/accounts/" <?php echo ($isAcctAllActive ? 'class="active"' : ''); ?>><i class="fi-rr-apps-sort"></i> All Transactions</a></li>
                <li <?php echo ($isAcctPendingActive ? 'class="active"' : ''); ?>><a href="/dashboard/accounts/?status=pending" <?php echo ($isAcctPendingActive ? 'class="active"' : ''); ?>><i class="fi-rr-clock"></i> Pending Verification</a></li>
                <li <?php echo ($isAcctVerifiedActive ? 'class="active"' : ''); ?>><a href="/dashboard/accounts/?status=verified" <?php echo ($isAcctVerifiedActive ? 'class="active"' : ''); ?>><i class="fi-rr-badge-check"></i> Verified Collections</a></li>
            </ul>
        </div>
    </li>
<?php } ?>

<?php
// 2. PACKAGES, VENDORS & CMS - Hidden in Digital Marketing Package (ID 6)
if (!$isDigitalMarketingPackage && ($site_access_type == 'administrator' || $site_access_type == 'operations')) {
    $asideNatureVal = defined('COMPANY_NATURE') ? strtolower(COMPANY_NATURE) : 'travel_agency';
    $isDefaultNaturePackagesVendors = in_array($asideNatureVal, ['travel_agency', 'dmc']);

    $showTourPackages = defined('ASIDE_MENU_SHOW_PACKAGES')
        ? (ASIDE_MENU_SHOW_PACKAGES == '1' || ASIDE_MENU_SHOW_PACKAGES === 1)
        : $isDefaultNaturePackagesVendors;

    $showSupplyVendors = defined('ASIDE_MENU_SHOW_VENDORS')
        ? (ASIDE_MENU_SHOW_VENDORS == '1' || ASIDE_MENU_SHOW_VENDORS === 1)
        : $isDefaultNaturePackagesVendors;

    $showMarketingCms = defined('ASIDE_MENU_SHOW_CMS')
        ? (ASIDE_MENU_SHOW_CMS == '1' || ASIDE_MENU_SHOW_CMS === 1)
        : false;
?>

    <?php if ($showTourPackages) {
        $isPkgDomActive = isAsideUrlActive('/packages/domestic', $currentUrl, $requestPath);
        $isPkgDomAllActive = isAsideUrlActive('/packages/domestic/list', $currentUrl, $requestPath) || ($isPkgDomActive && !isAsideUrlActive('/packages/domestic/add', $currentUrl, $requestPath) && !isAsideUrlActive('/packages/domestic/location', $currentUrl, $requestPath));
        $isPkgDomAddActive = isAsideUrlActive('/packages/domestic/add', $currentUrl, $requestPath);
        $isPkgDomLocActive = isAsideUrlActive('/packages/domestic/location', $currentUrl, $requestPath);

        $isPkgIntActive = isAsideUrlActive('/packages/international', $currentUrl, $requestPath) || isAsideUrlActive('/international', $currentUrl, $requestPath);
        $isPkgIntAllActive = isAsideUrlActive('/packages/international/list', $currentUrl, $requestPath) || ($isPkgIntActive && !isAsideUrlActive('/packages/international/add', $currentUrl, $requestPath) && !isAsideUrlActive('/packages/international/location', $currentUrl, $requestPath));
        $isPkgIntAddActive = isAsideUrlActive('/packages/international/add', $currentUrl, $requestPath);
        $isPkgIntLocActive = isAsideUrlActive('/packages/international/location', $currentUrl, $requestPath);
    ?>
        <li class="header-section-name" data-aside-group="packages">
            <p>Tour Packages<span>Smart Itineraries &amp; Catalog</span></p>
        </li>

        <li data-aside-group="packages" data-aside-nav="packages-domestic" <?php echo ($isPkgDomActive ? 'class="active"' : ''); ?>>
            <a href="/dashboard/packages/domestic/"><i class="fi fi-rr-suitcase-alt"></i> Domestic Packages</a>
            <div class="side-menu">
                <ul>
                    <li <?php echo ($isPkgDomAllActive ? 'class="active"' : ''); ?>><a href="/dashboard/packages/domestic/list/" <?php echo ($isPkgDomAllActive ? 'class="active"' : ''); ?>><i class="fi-rr-apps-sort"></i> All Packages</a></li>
                    <li <?php echo ($isPkgDomAddActive ? 'class="active"' : ''); ?>><a href="/dashboard/packages/domestic/add/" <?php echo ($isPkgDomAddActive ? 'class="active"' : ''); ?>><i class="fi fi-rr-add"></i> Add New Package</a></li>
                    <li <?php echo ($isPkgDomLocActive ? 'class="active"' : ''); ?>><a href="/dashboard/packages/domestic/location/" <?php echo ($isPkgDomLocActive ? 'class="active"' : ''); ?>><i class="fi fi-rr-marker"></i> Destinations</a></li>
                </ul>
            </div>
            <div class="bottom-menu">
                <ul>
                    <li <?php echo ($isPkgDomAllActive ? 'class="active"' : ''); ?>><a href="/dashboard/packages/domestic/list/" <?php echo ($isPkgDomAllActive ? 'class="active"' : ''); ?>><i class="fi-rr-apps-sort"></i> All Packages</a></li>
                    <li <?php echo ($isPkgDomAddActive ? 'class="active"' : ''); ?>><a href="/dashboard/packages/domestic/add/" <?php echo ($isPkgDomAddActive ? 'class="active"' : ''); ?>><i class="fi fi-rr-add"></i> Add New Package</a></li>
                    <li <?php echo ($isPkgDomLocActive ? 'class="active"' : ''); ?>><a href="/dashboard/packages/domestic/location/" <?php echo ($isPkgDomLocActive ? 'class="active"' : ''); ?>><i class="fi fi-rr-marker"></i> Destinations</a></li>
                </ul>
            </div>
        </li>

        <li data-aside-group="packages" data-aside-nav="packages-international" <?php echo ($isPkgIntActive ? 'class="active"' : ''); ?>>
            <a href="/dashboard/packages/international/"><i class="fi fi-rr-globe"></i> International Packages</a>
            <div class="side-menu">
                <ul>
                    <li <?php echo ($isPkgIntAllActive ? 'class="active"' : ''); ?>><a href="/dashboard/packages/international/list/" <?php echo ($isPkgIntAllActive ? 'class="active"' : ''); ?>><i class="fi-rr-apps-sort"></i> All Packages</a></li>
                    <li <?php echo ($isPkgIntAddActive ? 'class="active"' : ''); ?>><a href="/dashboard/packages/international/add/" <?php echo ($isPkgIntAddActive ? 'class="active"' : ''); ?>><i class="fi fi-rr-add"></i> Add New Package</a></li>
                    <li <?php echo ($isPkgIntLocActive ? 'class="active"' : ''); ?>><a href="/dashboard/packages/international/location/" <?php echo ($isPkgIntLocActive ? 'class="active"' : ''); ?>><i class="fi fi-rr-marker"></i> Destinations</a></li>
                </ul>
            </div>
            <div class="bottom-menu">
                <ul>
                    <li <?php echo ($isPkgIntAllActive ? 'class="active"' : ''); ?>><a href="/dashboard/packages/international/list/" <?php echo ($isPkgIntAllActive ? 'class="active"' : ''); ?>><i class="fi-rr-apps-sort"></i> All Packages</a></li>
                    <li <?php echo ($isPkgIntAddActive ? 'class="active"' : ''); ?>><a href="/dashboard/packages/international/add/" <?php echo ($isPkgIntAddActive ? 'class="active"' : ''); ?>><i class="fi fi-rr-add"></i> Add New Package</a></li>
                    <li <?php echo ($isPkgIntLocActive ? 'class="active"' : ''); ?>><a href="/dashboard/packages/international/location/" <?php echo ($isPkgIntLocActive ? 'class="active"' : ''); ?>><i class="fi fi-rr-marker"></i> Destinations</a></li>
                </ul>
            </div>
        </li>
    <?php } ?>

    <?php if ($showSupplyVendors) {
        $isVendPropActive = isAsideUrlActive('/vendors/property', $currentUrl, $requestPath);
        $isVendPropAllActive = isAsideUrlActive('/vendors/property/list', $currentUrl, $requestPath) || ($isVendPropActive && !isAsideUrlActive('/vendors/property/add', $currentUrl, $requestPath) && !isAsideUrlActive('/vendors/property/room', $currentUrl, $requestPath) && !isAsideUrlActive('/vendors/property/amenities', $currentUrl, $requestPath) && !isAsideUrlActive('/vendors/property/upload', $currentUrl, $requestPath));
        $isVendPropAddActive = isAsideUrlActive('/vendors/property/add', $currentUrl, $requestPath);
        $isVendPropRoomActive = isAsideUrlActive('/vendors/property/room', $currentUrl, $requestPath);
        $isVendPropAmenActive = isAsideUrlActive('/vendors/property/amenities', $currentUrl, $requestPath);
        $isVendPropUploadActive = isAsideUrlActive('/vendors/property/upload', $currentUrl, $requestPath);

        $isVendTransActive = isAsideUrlActive('/vendors/transporter', $currentUrl, $requestPath);
        $isVendTransAllActive = isAsideUrlActive('/vendors/transporter/list', $currentUrl, $requestPath) || ($isVendTransActive && !isAsideUrlActive('/vendors/transporter/add', $currentUrl, $requestPath) && !isAsideUrlActive('/vendors/transporter/vehicle', $currentUrl, $requestPath));
        $isVendTransAddActive = isAsideUrlActive('/vendors/transporter/add', $currentUrl, $requestPath);
        $isVendTransVehActive = isAsideUrlActive('/vendors/transporter/vehicle', $currentUrl, $requestPath);
    ?>
        <!-- 3. SUPPLY & VENDORS -->
        <li class="header-section-name" data-aside-group="vendors">
            <p>Supply &amp; Vendors<span>Inventory, Hotels &amp; Logistics</span></p>
        </li>

        <li data-aside-group="vendors" data-aside-nav="vendors-property" <?php echo ($isVendPropActive ? 'class="active"' : ''); ?>>
            <a href="/dashboard/vendors/property/"><i class="fi fi-rr-city"></i> Properties &amp; Hotels</a>
            <div class="side-menu">
                <ul>
                    <li <?php echo ($isVendPropAllActive ? 'class="active"' : ''); ?>><a href="/dashboard/vendors/property/list/" <?php echo ($isVendPropAllActive ? 'class="active"' : ''); ?>><i class="fi-rr-apps-sort"></i> All Properties</a></li>
                    <li <?php echo ($isVendPropAddActive ? 'class="active"' : ''); ?>><a href="/dashboard/vendors/property/add/" <?php echo ($isVendPropAddActive ? 'class="active"' : ''); ?>><i class="fi fi-rr-add"></i> Add New Property</a></li>
                    <li <?php echo ($isVendPropRoomActive ? 'class="active"' : ''); ?>><a href="/dashboard/vendors/property/room/" <?php echo ($isVendPropRoomActive ? 'class="active"' : ''); ?>><i class="fi fi-rr-door-open"></i> Manage Room Types</a></li>
                    <li <?php echo ($isVendPropAmenActive ? 'class="active"' : ''); ?>><a href="/dashboard/vendors/property/amenities/" <?php echo ($isVendPropAmenActive ? 'class="active"' : ''); ?>><i class="fi fi-rr-star"></i> Manage Amenities</a></li>
                    <li <?php echo ($isVendPropUploadActive ? 'class="active"' : ''); ?>><a href="/dashboard/vendors/property/upload/" <?php echo ($isVendPropUploadActive ? 'class="active"' : ''); ?>><i class="fi fi-rr-file-import"></i> Import Properties CSV</a></li>
                </ul>
            </div>
            <div class="bottom-menu">
                <ul>
                    <li <?php echo ($isVendPropAllActive ? 'class="active"' : ''); ?>><a href="/dashboard/vendors/property/list/" <?php echo ($isVendPropAllActive ? 'class="active"' : ''); ?>><i class="fi-rr-apps-sort"></i> All Properties</a></li>
                    <li <?php echo ($isVendPropAddActive ? 'class="active"' : ''); ?>><a href="/dashboard/vendors/property/add/" <?php echo ($isVendPropAddActive ? 'class="active"' : ''); ?>><i class="fi fi-rr-add"></i> Add New Property</a></li>
                    <li <?php echo ($isVendPropRoomActive ? 'class="active"' : ''); ?>><a href="/dashboard/vendors/property/room/" <?php echo ($isVendPropRoomActive ? 'class="active"' : ''); ?>><i class="fi fi-rr-door-open"></i> Manage Room Types</a></li>
                    <li <?php echo ($isVendPropAmenActive ? 'class="active"' : ''); ?>><a href="/dashboard/vendors/property/amenities/" <?php echo ($isVendPropAmenActive ? 'class="active"' : ''); ?>><i class="fi fi-rr-star"></i> Manage Amenities</a></li>
                    <li <?php echo ($isVendPropUploadActive ? 'class="active"' : ''); ?>><a href="/dashboard/vendors/property/upload/" <?php echo ($isVendPropUploadActive ? 'class="active"' : ''); ?>><i class="fi fi-rr-file-import"></i> Import Properties CSV</a></li>
                </ul>
            </div>
        </li>

        <li data-aside-group="vendors" data-aside-nav="vendors-transporter" <?php echo ($isVendTransActive ? 'class="active"' : ''); ?>>
            <a href="/dashboard/vendors/transporter/"><i class="fi fi-rr-bus"></i> Transporters &amp; Fleet</a>
            <div class="side-menu">
                <ul>
                    <li <?php echo ($isVendTransAllActive ? 'class="active"' : ''); ?>><a href="/dashboard/vendors/transporter/list/" <?php echo ($isVendTransAllActive ? 'class="active"' : ''); ?>><i class="fi-rr-apps-sort"></i> All Transporters</a></li>
                    <li <?php echo ($isVendTransAddActive ? 'class="active"' : ''); ?>><a href="/dashboard/vendors/transporter/add/" <?php echo ($isVendTransAddActive ? 'class="active"' : ''); ?>><i class="fi fi-rr-add"></i> Add New Transporter</a></li>
                    <li <?php echo ($isVendTransVehActive ? 'class="active"' : ''); ?>><a href="/dashboard/vendors/transporter/vehicle/" <?php echo ($isVendTransVehActive ? 'class="active"' : ''); ?>><i class="fi fi-rr-car-bus"></i> Manage Fleet Vehicles</a></li>
                </ul>
            </div>
            <div class="bottom-menu">
                <ul>
                    <li <?php echo ($isVendTransAllActive ? 'class="active"' : ''); ?>><a href="/dashboard/vendors/transporter/list/" <?php echo ($isVendTransAllActive ? 'class="active"' : ''); ?>><i class="fi-rr-apps-sort"></i> All Transporters</a></li>
                    <li <?php echo ($isVendTransAddActive ? 'class="active"' : ''); ?>><a href="/dashboard/vendors/transporter/add/" <?php echo ($isVendTransAddActive ? 'class="active"' : ''); ?>><i class="fi fi-rr-add"></i> Add New Transporter</a></li>
                    <li <?php echo ($isVendTransVehActive ? 'class="active"' : ''); ?>><a href="/dashboard/vendors/transporter/vehicle/" <?php echo ($isVendTransVehActive ? 'class="active"' : ''); ?>><i class="fi fi-rr-car-bus"></i> Manage Fleet Vehicles</a></li>
                </ul>
            </div>
        </li>

        <li data-aside-group="vendors" class="aside-menu-disabled">
            <a href="javascript:void(0)"><i class="fi fi-rr-building"></i> DMC Partners <span class="aside-badge-soon">Soon</span></a>
        </li>
    <?php } ?>

    <?php if ($showMarketingCms) { ?>
        <!-- 4. MARKETING & CONTENT (CMS) -->
        <li class="header-section-name" data-aside-group="cms">
            <p>Marketing &amp; CMS<span>Blogs, Reviews &amp; Website</span></p>
        </li>

        <li data-aside-group="cms" class="aside-menu-disabled">
            <a href="javascript:void(0)"><i class="fi fi-rr-document-signed"></i> Travel Blogs <span class="aside-badge-soon">Soon</span></a>
        </li>

        <li data-aside-group="cms" class="aside-menu-disabled">
            <a href="javascript:void(0)"><i class="fi fi-rr-comment-quote"></i> Client Testimonials <span class="aside-badge-soon">Soon</span></a>
        </li>

        <li data-aside-group="cms" class="aside-menu-disabled">
            <a href="javascript:void(0)"><i class="fi fi-rr-picture"></i> Hero Sliders <span class="aside-badge-soon">Soon</span></a>
        </li>

        <li data-aside-group="cms" class="aside-menu-disabled">
            <a href="javascript:void(0)"><i class="fi fi-rr-interrogation"></i> FAQs <span class="aside-badge-soon">Soon</span></a>
        </li>
    <?php } ?>

<?php
}

// 5. ANALYTICS & REPORTS (Administrator Only)
if ($site_access_type == 'administrator') {
    $isReportActive = isAsideUrlActive('/report', $currentUrl, $requestPath);
    $isReportEmpActive = isAsideUrlActive('/report/employees', $currentUrl, $requestPath) || $isReportActive;
?>

    <li class="header-section-name">
        <p>Analytics<span>Performance &amp; Reports</span></p>
    </li>

    <li <?php echo ($isReportActive ? 'class="active"' : ''); ?> data-aside-nav="report">
        <a href="/dashboard/report/"><i class="fi fi-rr-chart-histogram"></i> Performance Reports</a>
        <div class="side-menu">
            <ul>
                <li <?php echo ($isReportEmpActive ? 'class="active"' : ''); ?>><a href="/dashboard/report/employees/" <?php echo ($isReportEmpActive ? 'class="active"' : ''); ?>><i class="fi-rr-employee-man-alt"></i> Employees Performance</a></li>
            </ul>
        </div>
        <div class="bottom-menu">
            <ul>
                <li <?php echo ($isReportEmpActive ? 'class="active"' : ''); ?>><a href="/dashboard/report/employees/" <?php echo ($isReportEmpActive ? 'class="active"' : ''); ?>><i class="fi-rr-employee-man-alt"></i> Employees Performance</a></li>
            </ul>
        </div>
    </li>
<?php } ?>

<?php
// 7. WHATSAPP CRM (Displayed above System & Settings section)
$waAsideSectionFile = __DIR__ . '/whatsapp_section.php';
if (file_exists($waAsideSectionFile)) {
    require_once $waAsideSectionFile;
}
?>

<!-- 9. SYSTEM & SETTINGS (Always at end of menus) -->
<?php if ($site_access_type == 'administrator' || $site_access_type == 'digital_marketing') { ?>
    <li class="header-section-name">
        <p>System &amp; Settings<span>Team, Policies &amp; Configuration</span></p>
    </li>

    <?php if ($site_access_type == 'administrator') {
        $isUserActive = isAsideUrlActive('/user', $currentUrl, $requestPath);
        $isUserListActive = isAsideUrlActive('/user/list', $currentUrl, $requestPath) || ($isUserActive && !isAsideUrlActive('/user/add', $currentUrl, $requestPath));
        $isUserAddActive = isAsideUrlActive('/user/add', $currentUrl, $requestPath);

        $isCompActive = isAsideUrlActive('/company', $currentUrl, $requestPath);
        $isCompListActive = isAsideUrlActive('/company/list', $currentUrl, $requestPath) || ($isCompActive && !isAsideUrlActive('/company/add', $currentUrl, $requestPath));
        $isCompAddActive = isAsideUrlActive('/company/add', $currentUrl, $requestPath);

        $isPolicyActive = isAsideUrlActive('/policy', $currentUrl, $requestPath);
        $isPolicyListActive = isAsideUrlActive('/policy/list', $currentUrl, $requestPath) || ($isPolicyActive && !isAsideUrlActive('/policy/add', $currentUrl, $requestPath));
        $isPolicyAddActive = isAsideUrlActive('/policy/add', $currentUrl, $requestPath);
    ?>
        <li <?php echo ($isUserActive ? 'class="active"' : ''); ?> data-aside-nav="user">
            <a href="/dashboard/user/list/"><i class="fi fi-rr-users-alt"></i> Team &amp; Users</a>
            <div class="side-menu">
                <ul>
                    <li <?php echo ($isUserListActive ? 'class="active"' : ''); ?>><a href="/dashboard/user/list/" <?php echo ($isUserListActive ? 'class="active"' : ''); ?>><i class="fi-rr-apps-sort"></i> All Team Members</a></li>
                    <li <?php echo ($isUserAddActive ? 'class="active"' : ''); ?>><a href="/dashboard/user/add/" <?php echo ($isUserAddActive ? 'class="active"' : ''); ?>><i class="fi fi-rr-user-add"></i> Add Team Member</a></li>
                </ul>
            </div>
            <div class="bottom-menu">
                <ul>
                    <li <?php echo ($isUserListActive ? 'class="active"' : ''); ?>><a href="/dashboard/user/list/" <?php echo ($isUserListActive ? 'class="active"' : ''); ?>><i class="fi-rr-apps-sort"></i> All Team Members</a></li>
                    <li <?php echo ($isUserAddActive ? 'class="active"' : ''); ?>><a href="/dashboard/user/add/" <?php echo ($isUserAddActive ? 'class="active"' : ''); ?>><i class="fi fi-rr-user-add"></i> Add Team Member</a></li>
                </ul>
            </div>
        </li>

        <li <?php echo ($isCompActive ? 'class="active"' : ''); ?> data-aside-nav="company">
            <a href="/dashboard/company/list/"><i class="fi fi-rr-shop"></i> Companies &amp; Branches</a>
            <div class="side-menu">
                <ul>
                    <li <?php echo ($isCompListActive ? 'class="active"' : ''); ?>><a href="/dashboard/company/list/" <?php echo ($isCompListActive ? 'class="active"' : ''); ?>><i class="fi-rr-apps-sort"></i> All Companies</a></li>
                    <li <?php echo ($isCompAddActive ? 'class="active"' : ''); ?>><a href="/dashboard/company/add/" <?php echo ($isCompAddActive ? 'class="active"' : ''); ?>><i class="fi fi-rr-add"></i> Add New Company</a></li>
                </ul>
            </div>
            <div class="bottom-menu">
                <ul>
                    <li <?php echo ($isCompListActive ? 'class="active"' : ''); ?>><a href="/dashboard/company/list/" <?php echo ($isCompListActive ? 'class="active"' : ''); ?>><i class="fi-rr-apps-sort"></i> All Companies</a></li>
                    <li <?php echo ($isCompAddActive ? 'class="active"' : ''); ?>><a href="/dashboard/company/add/" <?php echo ($isCompAddActive ? 'class="active"' : ''); ?>><i class="fi fi-rr-add"></i> Add New Company</a></li>
                </ul>
            </div>
        </li>

        <li <?php echo ($isPolicyActive ? 'class="active"' : ''); ?> data-aside-nav="policy">
            <a href="/dashboard/policy/"><i class="fi fi-rr-memo"></i> Company Policies</a>
            <div class="side-menu">
                <ul>
                    <li <?php echo ($isPolicyListActive ? 'class="active"' : ''); ?>><a href="/dashboard/policy/list/" <?php echo ($isPolicyListActive ? 'class="active"' : ''); ?>><i class="fi-rr-apps-sort"></i> All Policies</a></li>
                    <li <?php echo ($isPolicyAddActive ? 'class="active"' : ''); ?>><a href="/dashboard/policy/add/" <?php echo ($isPolicyAddActive ? 'class="active"' : ''); ?>><i class="fi fi-rr-add"></i> Add New Policy</a></li>
                </ul>
            </div>
            <div class="bottom-menu">
                <ul>
                    <li <?php echo ($isPolicyListActive ? 'class="active"' : ''); ?>><a href="/dashboard/policy/list/" <?php echo ($isPolicyListActive ? 'class="active"' : ''); ?>><i class="fi-rr-apps-sort"></i> All Policies</a></li>
                    <li <?php echo ($isPolicyAddActive ? 'class="active"' : ''); ?>><a href="/dashboard/policy/add/" <?php echo ($isPolicyAddActive ? 'class="active"' : ''); ?>><i class="fi fi-rr-add"></i> Add New Policy</a></li>
                </ul>
            </div>
        </li>
    <?php } ?>

    <?php
    $v3SystemSkipHeader = true;
    require_once __DIR__ . '/system_section.php';
    ?>
<?php } ?>