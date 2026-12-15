<?php

$packageId = isset($site_package_id) ? (int)$site_package_id : (defined('SITE_PACKAGE_ID') ? (int)SITE_PACKAGE_ID : 7);
if (!defined('SITE_PACKAGE_ID')) {
    define('SITE_PACKAGE_ID', $packageId);
}
$isDigitalMarketingPackage = ($packageId === 6 || (defined('SITE_PACKAGE_ID') && (int)SITE_PACKAGE_ID === 6));

require_once UTIL_FUNCTIONS;

$appDashboardDirectory = ADMIN_PATH . 'dashboard/app/';
$postType = rtrim(ltrim(ADMIN_BASE_URL, '/'), '/');
$tableNamePrefix = TABLE_PREFIX . strtolower(SITE_APP) . '_';
$siteAccessMeta = '';
if (isset($_COOKIE['user_meta'])) {
    if ($_COOKIE['user_meta'] != '') {
        $siteAccessMeta = (json_decode(base64_decode($_COOKIE['user_meta']), true));
    }
}

$loggedInUserMeta = (isset($_COOKIE['user_meta']) ? json_decode(base64_decode($_COOKIE['user_meta']), true) : '');

if (isset($daterange)) {
    $dates = explode(" - ", $daterange);
    $startDate = date('Y-m-d 00:00:00', strtotime($dates[0]));
    $endDate = date('Y-m-d 23:59:59', strtotime($dates[1]));
} else {
    $startDate = date("Y-m-d 00:00:00", strtotime("-29 days"));
    $endDate = date("Y-m-d 23:59:59");
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <base href="/dashboard/">
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <link rel="preconnect" href="https://fonts.gstatic.com">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <link rel="icon" href="<?php echo SITE_ICON ?>">
    <title><?php echo str_replace(['_', '-'], ' ', $dashboardPageTitle . ' | ' . SITE_NAME); ?></title>
    <link rel="stylesheet" type="text/css" href="/config.min.css?c=<?php echo urlencode(ltrim((string)SITE_THEME_COLOUR, '#')); ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/3.0.0/uicons-regular-rounded/css/uicons-regular-rounded.css'>
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/3.0.0/uicons-brands/css/uicons-brands.css'>
    <link rel="stylesheet" type="text/css" href="<?php echo PLUGIN_LIBRARY ?>sweetalert/sweetalert.min.css">
    <link rel="stylesheet" type="text/css" href="<?php echo PLUGIN_LIBRARY ?>ui/jquery-ui.css">
    <link rel="stylesheet" type="text/css" href="<?php echo PLUGIN_LIBRARY ?>daterangepicker/daterangepicker.css">
    <link rel="stylesheet" type="text/css" href="<?php echo PLUGIN_LIBRARY ?>datatable/css/datatables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/fixedheader/3.1.9/css/fixedHeader.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/fixedcolumns/4.0.0/css/fixedColumns.dataTables.min.css">
    <link rel="stylesheet" type="text/css" href="<?php echo PLUGIN_LIBRARY ?>datatable/css/responsive.min.css">
    <link rel="stylesheet" type="text/css" href="<?php echo PLUGIN_LIBRARY ?>select2/css/select2.min.css">
    <link rel="stylesheet" type="text/css" href="<?php echo PLUGIN_LIBRARY ?>image-uploader/css/image-uploader.min.css">
    <link rel="stylesheet" type="text/css" href="<?php echo PLUGIN_LIBRARY ?>drag_and_drop/drag_and_drop.min.css">
    <link href="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.snow.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://code.jquery.com/ui/1.13.2/themes/base/jquery-ui.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/remixicon/4.6.0/remixicon.min.css">
    <link rel="stylesheet" type="text/css" href="<?php echo ADMIN_STYLESHEET ?>admin.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" type="text/css" href="<?php echo ADMIN_STYLESHEET ?>itinerary-ai.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" type="text/css" href="<?php echo ADMIN_STYLESHEET ?>whatsapp.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" type="text/css" href="<?php echo ADMIN_STYLESHEET ?>web_forms.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" type="text/css" href="<?php echo ADMIN_STYLESHEET ?>transporter-quote.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" type="text/css" href="<?php echo ADMIN_STYLESHEET ?>transporter-fleet.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" type="text/css" href="<?php echo ADMIN_STYLESHEET ?>whatsapp_templates.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" type="text/css" href="<?php echo ADMIN_STYLESHEET ?>workflows.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" type="text/css" href="<?php echo ADMIN_STYLESHEET ?>master-data.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" type="text/css" href="<?php echo ADMIN_STYLESHEET ?>control_panel.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" type="text/css" href="<?php echo ADMIN_STYLESHEET ?>configurations.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" type="text/css" href="<?php echo ADMIN_STYLESHEET ?>operations.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" type="text/css" href="<?php echo ADMIN_STYLESHEET ?>events.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" type="text/css" href="<?php echo ADMIN_STYLESHEET ?>sliders.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" type="text/css" href="<?php echo ADMIN_STYLESHEET ?>menu.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" type="text/css" href="<?php echo ADMIN_STYLESHEET ?>coupons.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" type="text/css" href="<?php echo ADMIN_STYLESHEET ?>subscribers.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" type="text/css" href="<?php echo ADMIN_STYLESHEET ?>media-upload.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" type="text/css" href="<?php echo ADMIN_STYLESHEET ?>landing_page_builder.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" type="text/css" href="<?php echo ADMIN_STYLESHEET ?>read-notifications.css?v=<?php echo time(); ?>">
    <?php if ((int) date('n') === 12) { ?>
        <link rel="stylesheet" type="text/css" href="<?php echo ADMIN_STYLESHEET ?>year-recap.css?v=<?php echo time(); ?>">
    <?php } ?>
    <?php
    if (SITE_VERSION == 'mobile') {
        echo "<link rel='stylesheet' type='text/css' href='" . ADMIN_STYLESHEET . "admin_mobile.css'>";
    }
    ?>
    <?php require_once PWA . 'header.php'; ?>
    <?php

    if (DEVELOPMENT_MODE == false) { ?>
        <script type="text/javascript">
            var oldGalleryImages = '';
            (function(c, l, a, r, i, t, y) {
                c[a] = c[a] || function() {
                    (c[a].q = c[a].q || []).push(arguments)
                };
                t = l.createElement(r);
                t.async = 1;
                t.src = "https://www.clarity.ms/tag/" + i;
                y = l.getElementsByTagName(r)[0];
                y.parentNode.insertBefore(t, y);
            })(window, document, "clarity", "script", "lrfkm51aya");
        </script>
    <?php
    }

    $currentUrl = defined('ADMIN_BASE_URL') ? ADMIN_BASE_URL : (defined('ACTIVE_URL') ? ACTIVE_URL : '');
    $isDashboardActive = ($currentUrl === '/dashboard/' || $currentUrl === '/dashboard' || $currentUrl === '' || $currentUrl === '/');
    $userRole = strtolower(isset($site_access_type) ? (string)$site_access_type : (defined('USER_TYPE') ? (string)USER_TYPE : ''));
    $isAgent = ($userRole === 'agent' || (isset($site_access_type) && $site_access_type === 'agent') || (defined('USER_TYPE') && strtolower((string)USER_TYPE) === 'agent'));
    $isAgentAleya = $isAgent;
    ?>
</head>

<body class="<?php echo trim(($isAgent ? 'v3-agent-layout ' : '') . ((defined('SITE_VERSION') && SITE_VERSION === 'mobile') ? 'v3-ua-mobile' : '')); ?>">
    <div id="spa-loader-bar"></div>
    <header>
        <?php if ($isAgent) { ?>
            <div class="v3-agent-header-left">
                <a href="/dashboard/" class="v3-agent-header-logo">
                    <img src="<?php echo $app_image ?>" alt="<?php echo $app_title ?>">
                </a>
                <nav class="v3-agent-top-nav">
                    <a href="/dashboard/" class="v3-top-nav-item v3-nav-dashboard <?php echo ($isDashboardActive ? 'active' : ''); ?>" data-tooltip="Dashboard Overview">
                        <i class="fi fi-rr-apps"></i> <span>Dashboard</span>
                    </a>
                    <a href="/dashboard/leads/list/" class="v3-top-nav-item v3-nav-leads <?php echo (strpos($currentUrl, '/leads/list') !== false && !isset($_GET['leadStatus']) ? 'active' : ''); ?>" data-tooltip="All Leads Pipeline">
                        <i class="fi fi-rr-chart-network"></i> <span>Leads</span>
                    </a>
                    <a href="/dashboard/leads/add/" class="v3-top-nav-item v3-nav-add-lead <?php echo (strpos($currentUrl, '/leads/add') !== false ? 'active' : ''); ?>" data-tooltip="Create New Lead">
                        <i class="fi fi-rr-add"></i> <span>Add Lead</span>
                    </a>
                    <a href="/dashboard/leads/list/?leadStatus=3" class="v3-top-nav-item v3-nav-followups <?php echo (isset($_GET['leadStatus']) && $_GET['leadStatus'] == '3' ? 'active' : ''); ?>" data-tooltip="Scheduled Follow-ups">
                        <i class="fi fi-rr-comment"></i> <span>Follow-ups</span>
                    </a>
                    <a href="/dashboard/leads/list/?leadStatus=1" class="v3-top-nav-item v3-nav-confirmed <?php echo (isset($_GET['leadStatus']) && $_GET['leadStatus'] == '1' ? 'active' : ''); ?>" data-tooltip="Confirmed Deals">
                        <i class="fi fi-rr-check"></i> <span>Confirmed</span>
                    </a>
                    <a href="/dashboard/whatsapp/" class="v3-top-nav-item v3-nav-whatsapp <?php echo (strpos($currentUrl, '/whatsapp') !== false ? 'active' : ''); ?>" id="v3AgentNavWhatsapp" data-tooltip="Live WhatsApp CRM Chat">
                        <i class="ri-whatsapp-line"></i> <span>WhatsApp Inbox</span>
                    </a>
                </nav>
            </div>
        <?php } ?>

        <div class="right-side">
            <?php if (!$isAgent) { ?>
                <?php if (!defined('SITE_VERSION') || SITE_VERSION !== 'mobile') { ?>
                    <button type="button" class="v3-mobile-nav-btn" id="v3MobileNavToggle" aria-label="Toggle Menu"><i class="fi fi-rr-menu-burger"></i></button>
                <?php } ?>
                <div class="mobileLogo"><a href="/dashboard/"><img src="<?php echo $app_image ?>" alt=""></a></div>
            <?php } ?>
            <?php if ((int) date('n') === 12) { ?>
                <button type="button" class="yr-header-pill" id="yrOpenStoryBtn" data-yr-open title="Watch <?php echo date('Y'); ?> Business Recap Web Story" aria-label="Watch <?php echo date('Y'); ?> Business Recap Web Story">
                    <span class="yr-header-ring" aria-hidden="true">
                        <svg class="yr-svg-icon" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path d="M12 2l2.1 5.9L20 10l-5.9 2.1L12 18l-2.1-5.9L4 10l5.9-2.1L12 2zm7 12l1.1 2.9L23 18l-2.9 1.1L19 22l-1.1-2.9L15 18l2.9-1.1L19 14z"/>
                        </svg>
                    </span>
                    <span class="yr-header-text"><?php echo date('Y'); ?> Recap</span>
                    <span class="yr-header-badge">Story</span>
                </button>
            <?php } ?>
            <?php
            $canSeeReadNotifs = in_array($userRole, ['administrator', 'admin', 'operations', 'operation', 'agent', 'calling_agent', 'sales_executive', 'team_lead', 'travel_agent'], true);
            if ($canSeeReadNotifs) { ?>
                <div class="v3-read-notif-wrap" id="v3ReadNotifWrap">
                    <button type="button" class="v3-read-notif-bell-btn" id="v3ReadNotifBellBtn" title="Email &amp; WhatsApp Read Alerts" aria-label="Email and WhatsApp Read Notifications" aria-expanded="false">
                        <i class="fi fi-rr-bell"></i>
                        <span class="v3-read-notif-badge is-hidden" id="v3ReadNotifBadge">0</span>
                    </button>
                    <div class="v3-read-notif-dropdown" id="v3ReadNotifDropdown" role="region" aria-label="Customer Read Notifications">
                        <div class="v3-read-notif-dd-head">
                            <div class="v3-read-notif-dd-title">
                                <span>Read Alerts</span>
                                <span class="v3-read-notif-dd-sub" id="v3ReadNotifUnreadSub">All caught up</span>
                            </div>
                            <button type="button" class="v3-read-notif-mark-all" id="v3ReadNotifMarkAllBtn">Mark all read</button>
                        </div>
                        <div class="v3-read-notif-tabs">
                            <button type="button" class="v3-read-notif-tab is-active" data-channel="all">
                                All <span class="v3-read-notif-tab-count" id="v3BellCountAll">0</span>
                            </button>
                            <button type="button" class="v3-read-notif-tab" data-channel="email">
                                Email <span class="v3-read-notif-tab-count" id="v3BellCountEmail">0</span>
                            </button>
                            <button type="button" class="v3-read-notif-tab" data-channel="whatsapp">
                                WhatsApp <span class="v3-read-notif-tab-count" id="v3BellCountWhatsapp">0</span>
                            </button>
                        </div>
                        <div class="v3-read-notif-list" id="v3ReadNotifList">
                            <div class="v3-read-notif-empty">
                                <i class="fi fi-rr-bell"></i>
                                <div>Loading read alerts...</div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php } ?>
            <ul>
                <li>
                    <a>Welcome, <strong><?php echo PROFILE_DISPLAY_NAME ?></strong>
                        <div class="profile-img"><img
                                src="<?php echo ((PROFILE_IMAGE != '') ? PROFILE_IMAGE : IMG_LIBRARY . 'default-profile.png'); ?>"
                                alt=""></div>
                    </a>
                    <?php
                    if (SITE_VERSION != 'mobile') { ?>
                        <div class="profile-menu">
                            <ul>
                                <li><a href="/dashboard/setting/profile/"><i class="fi-rr-portrait"></i> Profile</a></li>
                                <li><a href="/logout/"><i class="fi-rr-exit"></i> Logout</a></li>
                            </ul>
                        </div>
                    <?php
                    }
                    ?>
                </li>
            </ul>
        </div>
    </header>

    <?php if (!$isAgent) { ?>
        <aside id="sidebar">
            <div class="logo"><a href="/dashboard/"><img src="<?php echo $app_image ?>" alt="<?php echo $app_title ?>"></a>
            </div>
            <nav class="side-nav">
                <ul>
                    <li class="aside-overview-standalone<?php echo ($isDashboardActive ? ' active' : ''); ?>" data-aside-nav="dashboard">
                        <a href="/dashboard/"><i class="fi fi-rr-apps"></i> Dashboard</a>
                    </li>

                    <?php
                    $appAsideFile = $appDashboardDirectory . 'aside/' . strtolower(SITE_APP) . '.php';

                    if (file_exists($appAsideFile)) {
                        require_once $appAsideFile;
                    } else {
                        require_once $appDashboardDirectory . 'aside/default.php';
                    }

                    $waAsideSectionFile = $appDashboardDirectory . 'aside/whatsapp_section.php';
                    if (file_exists($waAsideSectionFile) && !defined('ISW_WA_ASIDE_LOADED')) {
                        require_once $waAsideSectionFile;
                    }
                    ?>

                    <li class="appVersion">
                        <p>App version 3.0</p>
                    </li>
                </ul>
            </nav>

        </aside>
        <div class="v3-sidebar-backdrop" id="v3SidebarBackdrop" aria-hidden="true"></div>
    <?php } ?>

    <?php

    if (SITE_VERSION == 'mobile') {

        $mobileMenuFile = $appDashboardDirectory . 'mobile-menu/' . strtolower(SITE_APP) . '.php';
        $defaultMobileMenuFile = $appDashboardDirectory . 'mobile-menu/default.php';

        if (file_exists($mobileMenuFile)) {
            require_once $mobileMenuFile;
        } else {
            require_once $defaultMobileMenuFile;
        }
    }

    ?>

    <main>

        <div class="container">

            <?php

            if (ADMIN_BASE_URL != '/') { ?>

                <div class="i-m-here-pagination">
                    <ul>
                        <li><a href="/dashboard/"><i class="fi-rr-home"></i></a></li>
                        <?php

                        $paginationURL = '';

                        for ($i = 0; $i < sizeof($urlStructure); $i++) {

                            $paginationURL = $paginationURL . '/' . strtolower($urlStructure[$i]);
                            echo "<li><a href='{$paginationURL}/'>" . ucwords(str_replace(['_', '-'], ' ', $urlStructure[$i])) . "</a></li>";
                        }

                        ?>
                    </ul>
                </div>

            <?php
            }

            ?>