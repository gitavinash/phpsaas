<?php

/**
 * V3 Sidebar Navigation Menu - Event Management Software
 * Component: app/dashboard/v3/default/desktop/dashboard/app/aside/events.php
 */

$requestPath  = $_SERVER['REQUEST_URI'] ?? '';
$adminBaseUrl = defined('ADMIN_BASE_URL') ? ADMIN_BASE_URL : '';
$activeUrl    = defined('ACTIVE_URL') ? ACTIVE_URL : '';
$currentUrl   = $adminBaseUrl !== '' ? $adminBaseUrl : ($activeUrl !== '' ? $activeUrl : $requestPath);

$isDashboardActive = ($currentUrl === '/dashboard/' || $currentUrl === '/dashboard' || $currentUrl === '' || $currentUrl === '/' || $requestPath === '/dashboard/' || $requestPath === '/dashboard');

$evStatusParam  = isset($_GET['status']) ? strtolower((string)$_GET['status']) : '';
$typeParam      = isset($_GET['type']) ? strtolower((string)$_GET['type']) : '';
$isEventsRoot   = (strpos($currentUrl, '/events') !== false && strpos($currentUrl, '/bookings') === false && strpos($currentUrl, '/categories') === false && strpos($currentUrl, '/add') === false && strpos($currentUrl, '/edit') === false);
$isEventsAny    = (strpos($currentUrl, '/events') !== false);
$isEventsAdd    = (strpos($currentUrl, '/events/add') !== false || strpos($currentUrl, '/events/edit') !== false);
$isEventsCats   = (strpos($currentUrl, '/events/categories') !== false);
$isBookingsAny  = (strpos($currentUrl, '/events/bookings') !== false || strpos($currentUrl, '/orders') !== false);
$isCouponAny    = (strpos($currentUrl, '/coupon') !== false);
$isLeadsAny     = (strpos($currentUrl, '/leads') !== false);
$isSubsAny      = (strpos($currentUrl, '/subscribers') !== false);
$isPagesAny     = (strpos($currentUrl, '/page') !== false);
$isMediaAny     = (strpos($currentUrl, '/media') !== false);
$isBlogAny      = (strpos($currentUrl, '/blog') !== false);
$isSvhAny       = (strpos($currentUrl, '/social_proof') !== false || strpos($currentUrl, '/integration/social_video_hub') !== false);
$isPolicyAny    = (strpos($currentUrl, '/policy') !== false);
$isAppearAny    = (strpos($currentUrl, '/appearance') !== false || strpos($currentUrl, '/website-setup') !== false);
$isUsersAny     = (strpos($currentUrl, '/users') !== false || strpos($currentUrl, '/team') !== false);
$isIntegrAny    = (strpos($currentUrl, '/integration') !== false || strpos($currentUrl, '/workflows') !== false);
$isSettingAny   = (
    strpos($currentUrl, '/setting') !== false ||
    strpos($currentUrl, '/domains') !== false ||
    strpos($currentUrl, '/integration/razorpay') !== false ||
    strpos($currentUrl, '/integration/cashfree') !== false ||
    strpos($currentUrl, '/integration/phonepe') !== false ||
    strpos($currentUrl, '/integration/payu') !== false ||
    strpos($currentUrl, '/integration/instamojo') !== false ||
    strpos($currentUrl, '/integration/sabpaisa') !== false ||
    strpos($currentUrl, '/integration/phi_commerce') !== false ||
    strpos($currentUrl, '/integration/worldline') !== false ||
    strpos($currentUrl, '/integration/upi') !== false
);

$userRole = strtolower(trim(isset($site_access_type) ? (string)$site_access_type : (defined('USER_TYPE') ? (string)USER_TYPE : 'administrator')));
$isAdmin  = ($userRole === 'administrator');
$canCms   = ($isAdmin || $userRole === 'digital_marketing' || $userRole === 'manager');

$isSocialVideoHubActive = (defined('ENABLE_SOCIAL_VIDEO_HUB') && (ENABLE_SOCIAL_VIDEO_HUB == '1' || ENABLE_SOCIAL_VIDEO_HUB === 1 || ENABLE_SOCIAL_VIDEO_HUB === 'true'));

if (!function_exists('evRenderDualSubmenu')) {
    /**
     * Renders identical submenu items for both hover (.side-menu) and expanded (.bottom-menu).
     */
    function evRenderDualSubmenu(array $items)
    {
        $liHtml = '';
        foreach ($items as $item) {
            $activeAttr = !empty($item['active']) ? ' class="active"' : '';
            $href  = htmlspecialchars((string)$item['href'], ENT_QUOTES, 'UTF-8');
            $icon  = htmlspecialchars((string)$item['icon'], ENT_QUOTES, 'UTF-8');
            $label = htmlspecialchars((string)$item['label'], ENT_QUOTES, 'UTF-8');
            $liHtml .= "<li{$activeAttr}><a href=\"{$href}\"><i class=\"{$icon}\"></i> {$label}</a></li>\n";
        }
        return "<div class=\"side-menu\">\n<ul>\n{$liHtml}</ul>\n</div>\n"
            . "<div class=\"bottom-menu\">\n<ul>\n{$liHtml}</ul>\n</div>\n";
    }
}
?>

<!-- 1. EVENT HUB -->
<li class="header-section-name">
    <p>Event Hub<span>Workshops &amp; Gatherings</span></p>
</li>

<li <?php echo ($isDashboardActive ? 'class="active"' : ''); ?> data-aside-nav="dashboard">
    <a href="/dashboard/"><i class="fi fi-rr-apps"></i> Overview</a>
</li>

<li <?php echo (($isEventsAny && !$isBookingsAny) ? 'class="active"' : ''); ?> data-aside-nav="events">
    <a href="/dashboard/events/"><i class="fi fi-rr-calendar"></i> Events &amp; Workshops</a>
    <?php
    echo evRenderDualSubmenu([
        ['href' => '/dashboard/events/', 'icon' => 'fi fi-rr-apps-sort', 'label' => 'All Events', 'active' => ($isEventsRoot && $evStatusParam === '')],
        ['href' => '/dashboard/events/?status=upcoming', 'icon' => 'fi fi-rr-calendar-clock', 'label' => 'Upcoming Events', 'active' => ($isEventsRoot && $evStatusParam === 'upcoming')],
        ['href' => '/dashboard/events/?status=draft', 'icon' => 'fi fi-rr-edit', 'label' => 'Drafts & Unpublished', 'active' => ($isEventsRoot && $evStatusParam === 'draft')],
        ['href' => '/dashboard/events/add/', 'icon' => 'fi fi-rr-add', 'label' => 'Create Event', 'active' => $isEventsAdd],
        ['href' => '/dashboard/events/categories/', 'icon' => 'fi fi-rr-tags', 'label' => 'Categories', 'active' => $isEventsCats],
    ]);
    ?>
</li>

<li <?php echo ($isBookingsAny ? 'class="active"' : ''); ?> data-aside-nav="bookings">
    <a href="/dashboard/events/bookings/"><i class="fi fi-rr-ticket"></i> Bookings &amp; Seats</a>
    <?php
    echo evRenderDualSubmenu([
        ['href' => '/dashboard/events/bookings/', 'icon' => 'fi fi-rr-list-check', 'label' => 'All Registrations', 'active' => (strpos($currentUrl, '/events/bookings') !== false && $evStatusParam === '')],
        ['href' => '/dashboard/events/bookings/?status=confirmed', 'icon' => 'fi fi-rr-check-circle', 'label' => 'Confirmed Seats', 'active' => ($evStatusParam === 'confirmed')],
        ['href' => '/dashboard/events/bookings/?status=pending', 'icon' => 'fi fi-rr-hourglass-end', 'label' => 'Pending Payment', 'active' => ($evStatusParam === 'pending')],
        ['href' => '/dashboard/events/bookings/?status=completed', 'icon' => 'fi fi-rr-badge-check', 'label' => 'Checked-In Attendees', 'active' => ($evStatusParam === 'completed')],
        ['href' => '/dashboard/events/bookings/?status=cancelled', 'icon' => 'fi fi-rr-cross-circle', 'label' => 'Cancelled Bookings', 'active' => ($evStatusParam === 'cancelled')],
    ]);
    ?>
</li>

<li <?php echo ($isCouponAny ? 'class="active"' : ''); ?> data-aside-nav="coupons">
    <a href="/dashboard/coupon/?type=list&amp;status=all"><i class="fi fi-rr-badge-percent"></i> Coupons</a>
    <?php
    echo evRenderDualSubmenu([
        ['href' => '/dashboard/coupon/?type=list&status=all', 'icon' => 'fi fi-rr-apps-sort', 'label' => 'All Coupons', 'active' => ($isCouponAny && $typeParam === 'list' && $evStatusParam === 'all')],
        ['href' => '/dashboard/coupon/?type=list&status=1', 'icon' => 'fi fi-rr-check-circle', 'label' => 'Active Coupons', 'active' => ($isCouponAny && $typeParam === 'list' && $evStatusParam === '1')],
        ['href' => '/dashboard/coupon/?type=add', 'icon' => 'fi fi-rr-add', 'label' => 'Add New Coupon', 'active' => ($isCouponAny && $typeParam === 'add')],
    ]);
    ?>
</li>

<!-- 2. AUDIENCE & CRM (Forms & Content removed) -->
<li class="header-section-name">
    <p>Audience &amp; CRM<span>Enquiries &amp; Subscribers</span></p>
</li>

<li <?php echo ($isLeadsAny ? 'class="active"' : ''); ?> data-aside-nav="leads">
    <a href="/dashboard/leads/list/"><i class="fi fi-rr-users-alt"></i> Enquiries &amp; Leads</a>
    <?php
    $leadStatusParam = isset($_GET['leadStatus']) ? (string)$_GET['leadStatus'] : '';
    echo evRenderDualSubmenu([
        ['href' => '/dashboard/leads/list/', 'icon' => 'fi fi-rr-apps-sort', 'label' => 'All Enquiries', 'active' => (strpos($currentUrl, '/leads/list') !== false && $leadStatusParam === '')],
        ['href' => '/dashboard/leads/list/?leadStatus=1', 'icon' => 'fi fi-rr-check', 'label' => 'Confirmed', 'active' => ($isLeadsAny && $leadStatusParam === '1')],
        ['href' => '/dashboard/leads/list/?leadStatus=3', 'icon' => 'fi fi-rr-comment', 'label' => 'Follow-ups', 'active' => ($isLeadsAny && $leadStatusParam === '3')],
    ]);
    ?>
</li>

<?php if ($canCms) { ?>
    <li <?php echo ($isSubsAny ? 'class="active"' : ''); ?> data-aside-nav="subscribers">
        <a href="/dashboard/subscribers/"><i class="fi fi-rr-envelope"></i> Newsletter</a>
        <?php
        echo evRenderDualSubmenu([
            ['href' => '/dashboard/subscribers/list/', 'icon' => 'fi fi-rr-users', 'label' => 'All Subscribers', 'active' => (strpos($currentUrl, '/subscribers/list') !== false && $evStatusParam === '')],
            ['href' => '/dashboard/subscribers/list/?status=1', 'icon' => 'fi fi-rr-check-circle', 'label' => 'Confirmed Subscribers', 'active' => ($isSubsAny && $evStatusParam === '1')],
            ['href' => '/dashboard/subscribers/list/?status=2', 'icon' => 'fi fi-rr-hourglass-end', 'label' => 'Pending Subscribers', 'active' => ($isSubsAny && $evStatusParam === '2')],
        ]);
        ?>
    </li>

    <!-- 3. CMS & STOREFRONT -->
    <li class="header-section-name">
        <p>CMS &amp; Storefront<span>Pages, Media &amp; Design</span></p>
    </li>

    <li <?php echo ($isPagesAny ? 'class="active"' : ''); ?> data-aside-nav="pages">
        <a href="/dashboard/page/?type=list"><i class="fi fi-rr-document"></i> Pages</a>
        <?php
        echo evRenderDualSubmenu([
            ['href' => '/dashboard/page/?type=list', 'icon' => 'fi fi-rr-apps-sort', 'label' => 'All Pages', 'active' => ($isPagesAny && ($typeParam === 'list' || $typeParam === ''))],
            ['href' => '/dashboard/page/?type=add&editor=true', 'icon' => 'fi fi-rr-add-document', 'label' => 'Add New Page', 'active' => ($isPagesAny && $typeParam === 'add')],
        ]);
        ?>
    </li>

    <li <?php echo ($isMediaAny ? 'class="active"' : ''); ?> data-aside-nav="media">
        <a href="/dashboard/media/?type=list"><i class="fi fi-rr-picture"></i> Media</a>
        <?php
        echo evRenderDualSubmenu([
            ['href' => '/dashboard/media/?type=list', 'icon' => 'fi fi-rr-apps-sort', 'label' => 'Media Library', 'active' => ($isMediaAny && $typeParam !== 'add')],
            ['href' => '/dashboard/media/?type=add', 'icon' => 'fi fi-rr-cloud-upload', 'label' => 'Upload Media', 'active' => ($isMediaAny && $typeParam === 'add')],
        ]);
        ?>
    </li>

    <li <?php echo ($isBlogAny ? 'class="active"' : ''); ?> data-aside-nav="blog">
        <a href="/dashboard/blog/"><i class="fi fi-rr-edit"></i> Editorial &amp; Blog</a>
        <?php
        echo evRenderDualSubmenu([
            ['href' => '/dashboard/blog/list/', 'icon' => 'fi fi-rr-apps-sort', 'label' => 'All Blogs', 'active' => (strpos($currentUrl, '/blog/list') !== false)],
            ['href' => '/dashboard/blog/add/', 'icon' => 'fi fi-rr-add-document', 'label' => 'Add New Blog', 'active' => (strpos($currentUrl, '/blog/add') !== false)],
            ['href' => '/dashboard/blog/category/', 'icon' => 'fi fi-rr-tags', 'label' => 'Categories', 'active' => (strpos($currentUrl, '/blog/category') !== false)],
        ]);
        ?>
    </li>

    <li class="<?php echo ($isSvhAny ? 'active ' : '') . ($isSocialVideoHubActive ? '' : 'is-hidden'); ?>" data-aside-plugin="social_video_hub" data-aside-nav="social_video_hub">
        <a href="/dashboard/integration/social_video_hub/"><i class="fi fi-rr-play-alt"></i> Social Video Hub</a>
        <?php
        echo evRenderDualSubmenu([
            ['href' => '/dashboard/integration/social_video_hub/', 'icon' => 'fi fi-rr-play-alt', 'label' => 'All Video Reels', 'active' => ($isSvhAny && $typeParam === '')],
            ['href' => '/dashboard/social_proof/?type=add&editor=true', 'icon' => 'fi fi-rr-add', 'label' => 'Add Video Reel', 'active' => ($isSvhAny && $typeParam === 'add')],
            ['href' => '/dashboard/social_proof/?type=category', 'icon' => 'fi fi-rr-tags', 'label' => 'Video Categories', 'active' => ($isSvhAny && $typeParam === 'category')],
        ]);
        ?>
    </li>

    <li <?php echo ($isPolicyAny ? 'class="active"' : ''); ?> data-aside-nav="policy">
        <a href="/dashboard/policy/"><i class="fi fi-rr-shield-check"></i> Terms &amp; Policies</a>
        <?php
        echo evRenderDualSubmenu([
            ['href' => '/dashboard/policy/list/', 'icon' => 'fi fi-rr-apps-sort', 'label' => 'All Policies', 'active' => (strpos($currentUrl, '/policy/list') !== false)],
            ['href' => '/dashboard/policy/add/', 'icon' => 'fi fi-rr-add-document', 'label' => 'Add New Policy', 'active' => (strpos($currentUrl, '/policy/add') !== false)],
        ]);
        ?>
    </li>

    <li <?php echo ($isAppearAny ? 'class="active"' : ''); ?> data-aside-nav="appearance">
        <a href="/dashboard/appearance/?type=themes"><i class="fi fi-rr-palette"></i> Appearance</a>
        <?php
        echo evRenderDualSubmenu([
            ['href' => '/dashboard/appearance/?type=themes', 'icon' => 'fi fi-rr-palette', 'label' => 'Themes', 'active' => ($isAppearAny && ($typeParam === 'themes' || $typeParam === ''))],
            ['href' => '/dashboard/appearance/?type=menu', 'icon' => 'fi fi-rr-list', 'label' => 'Menus', 'active' => ($isAppearAny && $typeParam === 'menu')],
            ['href' => '/dashboard/appearance/?type=sliders', 'icon' => 'fi fi-rr-images', 'label' => 'Sliders & Banners', 'active' => ($isAppearAny && $typeParam === 'sliders')],
        ]);
        ?>
    </li>
<?php } ?>

<?php
// Universal WhatsApp Web CRM Section (when activated)
$waAsideFile = __DIR__ . '/whatsapp_section.php';
if (file_exists($waAsideFile)) {
    require_once $waAsideFile;
}
?>

<?php if ($isAdmin) { ?>
    <!-- 4. SYSTEM & SETTINGS -->
    <li class="header-section-name">
        <p>System &amp; Settings<span>Team, Integrations &amp; Config</span></p>
    </li>

    <li <?php echo ($isUsersAny ? 'class="active"' : ''); ?> data-aside-nav="users">
        <a href="/dashboard/users/"><i class="fi fi-rr-user"></i> Team &amp; Users</a>
        <?php
        echo evRenderDualSubmenu([
            ['href' => '/dashboard/users/', 'icon' => 'fi fi-rr-users', 'label' => 'Staff Directory', 'active' => $isUsersAny],
        ]);
        ?>
    </li>

    <li <?php echo (($isIntegrAny && !$isSvhAny) ? 'class="active"' : ''); ?> data-aside-nav="integrations">
        <a href="/dashboard/integration/"><i class="fi fi-rr-plug-alt"></i> Integrations</a>
        <?php
        echo evRenderDualSubmenu([
            ['href' => '/dashboard/integration/', 'icon' => 'fi fi-rr-apps-add', 'label' => 'All Plugins & Channels', 'active' => (strpos($currentUrl, '/integration') !== false && strpos($currentUrl, '/workflows') === false && !$isSvhAny && !$isSettingAny)],
            ['href' => '/dashboard/integration/social_video_hub/', 'icon' => 'fi fi-rr-play-alt', 'label' => 'Social Video Hub', 'active' => (strpos($currentUrl, '/integration/social_video_hub') !== false)],
            ['href' => '/dashboard/workflows/', 'icon' => 'fi fi-rr-code-branch', 'label' => 'Automation Workflows', 'active' => (strpos($currentUrl, '/workflows') !== false)],
            ['href' => '/dashboard/integration/webhooks/', 'icon' => 'fi fi-rr-plug-connection', 'label' => 'CRM Webhooks', 'active' => (strpos($currentUrl, '/integration/webhooks') !== false)],
        ]);
        ?>
    </li>

    <li <?php echo ($isSettingAny ? 'class="active"' : ''); ?> data-aside-nav="settings">
        <a href="/dashboard/setting/"><i class="fi fi-rr-settings"></i> Settings</a>
        <?php
        echo evRenderDualSubmenu([
            ['href' => '/dashboard/setting/', 'icon' => 'fi fi-rr-settings-sliders', 'label' => 'Brand & General', 'active' => (strpos($currentUrl, '/setting') !== false && strpos($currentUrl, '/payments') === false && strpos($currentUrl, '/banking') === false)],
            ['href' => '/dashboard/setting/payments/', 'icon' => 'fi fi-rr-credit-card', 'label' => 'Payment Gateways', 'active' => (strpos($currentUrl, '/setting/payments') !== false)],
            ['href' => '/dashboard/setting/banking/', 'icon' => 'fi fi-rr-bank', 'label' => 'Bank Accounts & UPI', 'active' => (strpos($currentUrl, '/setting/banking') !== false)],
            ['href' => '/dashboard/integration/razorpay/', 'icon' => 'fi fi-rr-key', 'label' => 'Razorpay Config', 'active' => (strpos($currentUrl, '/integration/razorpay') !== false)],
            ['href' => '/dashboard/integration/cashfree/', 'icon' => 'fi fi-rr-shield-check', 'label' => 'Cashfree Config', 'active' => (strpos($currentUrl, '/integration/cashfree') !== false)],
            ['href' => '/dashboard/integration/phonepe/', 'icon' => 'fi fi-rr-mobile-notch', 'label' => 'PhonePe Config', 'active' => (strpos($currentUrl, '/integration/phonepe') !== false)],
            ['href' => '/dashboard/integration/payu/', 'icon' => 'fi fi-rr-receipt', 'label' => 'PayU / Instamojo / More', 'active' => (strpos($currentUrl, '/integration/payu') !== false)],
            ['href' => '/dashboard/domains/', 'icon' => 'fi fi-rr-globe', 'label' => 'Custom Domains', 'active' => (strpos($currentUrl, '/domains') !== false)],
        ]);
        ?>
    </li>
<?php } ?>