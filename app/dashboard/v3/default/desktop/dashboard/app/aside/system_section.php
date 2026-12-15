<?php

/**
 * Universal System, Integrations & Settings Aside Menu Section
 * Path: /app/dashboard/v3/default/desktop/dashboard/app/aside/system_section.php
 *
 * Shared across all V3 app dashboards with identical hover (.side-menu)
 * and active-expanded (.bottom-menu) submenus.
 */

if (defined('ISW_SYSTEM_ASIDE_LOADED')) {
    return;
}
define('ISW_SYSTEM_ASIDE_LOADED', true);

// Render WhatsApp CRM section directly above System & Settings if active and not yet loaded
$waAsideSectionFile = __DIR__ . '/whatsapp_section.php';
if (file_exists($waAsideSectionFile) && !defined('ISW_WA_ASIDE_LOADED')) {
    require_once $waAsideSectionFile;
}

// Render Landing Pages standalone parent section above System & Settings if not yet loaded
$lpAsideSectionFile = __DIR__ . '/landing_page_section.php';
if (file_exists($lpAsideSectionFile) && !defined('ISW_LP_ASIDE_LOADED')) {
    require_once $lpAsideSectionFile;
}

$sysRoleRaw = isset($site_access_type)
    ? (string) $site_access_type
    : (defined('USER_TYPE') ? (string) USER_TYPE : 'visitor');
$sysRole = strtolower(trim($sysRoleRaw));

$canManageSettings = in_array($sysRole, ['administrator', 'admin', 'superadmin'], true)
    || (defined('USER_TYPE') && strtolower((string) USER_TYPE) === 'administrator');
$canManageIntegrations = $canManageSettings || ($sysRole === 'digital_marketing');

if (!$canManageIntegrations && !$canManageSettings) {
    return;
}

$sysReqPath   = (string) ($_SERVER['REQUEST_URI'] ?? '');
$sysAdminBase = defined('ADMIN_BASE_URL') ? (string) ADMIN_BASE_URL : '';
$sysActiveUrl = defined('ACTIVE_URL') ? (string) ACTIVE_URL : '';
$sysCurUrl    = $sysAdminBase !== '' ? $sysAdminBase : ($sysActiveUrl !== '' ? $sysActiveUrl : $sysReqPath);
$sysNormPath  = '/' . trim((string) parse_url($sysCurUrl, PHP_URL_PATH), '/');
$sysNormPath  = preg_replace('#^/dashboard(?=/|$)#', '', $sysNormPath);
if ($sysNormPath === '/' || $sysNormPath === null) {
    $sysNormPath = '';
}
$sysTypeParam = isset($_GET['type']) ? strtolower(trim((string) $_GET['type'])) : '';

if (!function_exists('v3RenderAsideListItems')) {
    /**
     * Render <li> items HTML for an aside submenu.
     */
    function v3RenderAsideListItems(array $items): string
    {
        $liHtml = '';
        foreach ($items as $item) {
            if (!empty($item['divider'])) {
                $divAttrs = !empty($item['attrs']) ? ' ' . trim((string) $item['attrs']) : '';
                $divCls   = !empty($item['hidden']) ? ' is-hidden' : '';
                $liHtml .= '<li class="aside-submenu-divider' . $divCls . '"' . $divAttrs . '><span>' . htmlspecialchars((string) ($item['label'] ?? 'Active Plugins'), ENT_QUOTES, 'UTF-8') . '</span></li>';
                continue;
            }

            $href     = (string) ($item['href'] ?? '#');
            $icon     = (string) ($item['icon'] ?? 'fi fi-rr-apps-sort');
            $label    = (string) ($item['label'] ?? '');
            $isActive = !empty($item['active']);
            $liClass  = trim((string) ($item['li_class'] ?? ''));
            $attrs    = !empty($item['attrs']) ? ' ' . trim((string) $item['attrs']) : '';

            if ($isActive) {
                $liClass = trim($liClass . ' active');
            }
            $liAttr = $liClass !== '' ? ' class="' . htmlspecialchars($liClass, ENT_QUOTES, 'UTF-8') . '"' : '';
            $aClass = $isActive ? ' class="active"' : '';

            $liHtml .= '<li' . $liAttr . $attrs . '><a href="' . htmlspecialchars($href, ENT_QUOTES, 'UTF-8') . '"' . $aClass . '><i class="' . htmlspecialchars($icon, ENT_QUOTES, 'UTF-8') . '"></i> ' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</a></li>';
        }

        return $liHtml;
    }
}

if (!function_exists('v3RenderDualAsideSubmenu')) {
    /**
     * Emit submenu markup for hover (.side-menu) and expanded (.bottom-menu).
     */
    function v3RenderDualAsideSubmenu(array $hoverItems, ?array $bottomItems = null): string
    {
        $hoverHtml  = v3RenderAsideListItems($hoverItems);
        $bottomHtml = ($bottomItems === null) ? $hoverHtml : v3RenderAsideListItems($bottomItems);

        return '<div class="side-menu"><ul>' . $hoverHtml . '</ul></div>'
             . '<div class="bottom-menu"><ul>' . $bottomHtml . '</ul></div>';
    }
}

$isDigitalMarketingOnly = ($sysRole === 'digital_marketing')
    || (!empty($isDigitalMarketingPackage) && !$canManageSettings);

// Determine active single payment gateway
$activeAsidePg = 'razorpay';
if (defined('PG_NAME') && !empty(PG_NAME)) {
    $activeAsidePg = strtolower((string) PG_NAME);
} elseif (defined('ENABLE_INSTAMOJO') && ENABLE_INSTAMOJO == '1') {
    $activeAsidePg = 'instamojo';
} elseif (defined('ENABLE_SABPAISA') && ENABLE_SABPAISA == '1') {
    $activeAsidePg = 'sabpaisa';
} elseif (defined('ENABLE_PHONEPE') && ENABLE_PHONEPE == '1') {
    $activeAsidePg = 'phonepe';
} elseif (defined('ENABLE_WORLDLINE') && ENABLE_WORLDLINE == '1') {
    $activeAsidePg = 'worldline';
} elseif (defined('ENABLE_PAYU') && ENABLE_PAYU == '1') {
    $activeAsidePg = 'payu';
} elseif (defined('ENABLE_PHI_COMMERCE') && ENABLE_PHI_COMMERCE == '1') {
    $activeAsidePg = 'phi_commerce';
} elseif (defined('ENABLE_CASHFREE') && ENABLE_CASHFREE == '1') {
    $activeAsidePg = 'cashfree';
} elseif (defined('ENABLE_RAZORPAY') && ENABLE_RAZORPAY == '1') {
    $activeAsidePg = 'razorpay';
}

$isFbActive        = (!defined('ENABLE_FACEBOOK_LEAD_ADS') || ENABLE_FACEBOOK_LEAD_ADS == '1' || ENABLE_FACEBOOK_LEAD_ADS === 1);
$isGAdsActive      = (defined('ENABLE_GOOGLE_ADS') && (ENABLE_GOOGLE_ADS == '1' || ENABLE_GOOGLE_ADS === 1));
$isWfActive        = (!defined('ENABLE_WEB_FORMS') || ENABLE_WEB_FORMS == '1' || ENABLE_WEB_FORMS === 1);
$isSvhActive       = (defined('ENABLE_SOCIAL_VIDEO_HUB') && (ENABLE_SOCIAL_VIDEO_HUB == '1' || ENABLE_SOCIAL_VIDEO_HUB === 1 || ENABLE_SOCIAL_VIDEO_HUB === 'true'));
$isWaWebActive     = (defined('ENABLE_WHATSAPP_WEB_API') && (ENABLE_WHATSAPP_WEB_API == '1' || ENABLE_WHATSAPP_WEB_API === 1));
$isSmtpActive      = (!defined('ENABLE_SMTP_EMAIL') || ENABLE_SMTP_EMAIL == '1' || ENABLE_SMTP_EMAIL === 1);
$isUpiActive       = (!defined('ENABLE_UPI') || ENABLE_UPI == '1' || ENABLE_UPI === 1);
$isWhActive        = (!defined('ENABLE_WEBHOOKS') || ENABLE_WEBHOOKS == '1' || ENABLE_WEBHOOKS === 1);
$isWorkflowsActive = (!defined('ENABLE_WORKFLOWS') || ENABLE_WORKFLOWS == '1' || ENABLE_WORKFLOWS === 1);
$isChatgptActive   = (defined('ENABLE_CHATGPT_API') && (ENABLE_CHATGPT_API == '1' || ENABLE_CHATGPT_API === 1));

$activePluginDefs = [
    ['slug' => 'facebook',         'label' => 'Facebook Ads',    'href' => '/dashboard/integration/facebook/',         'icon' => 'fi fi-rr-bullseye-arrow',      'active' => $isFbActive],
    ['slug' => 'google_ads',       'label' => 'Google Ads',      'href' => '/dashboard/integration/google_ads/',       'icon' => 'fi fi-rr-search-alt',          'active' => $isGAdsActive],
    ['slug' => 'web_forms',        'label' => 'Web Forms',       'href' => '/dashboard/integration/web_forms/',        'icon' => 'fi fi-rr-browser',             'active' => $isWfActive],
    ['slug' => 'social_video_hub', 'label' => 'Social Video Hub', 'href' => '/dashboard/integration/social_video_hub/', 'icon' => 'fi fi-rr-play-alt',            'active' => $isSvhActive],
    ['slug' => 'whatsapp_web',     'label' => 'WhatsApp Web',     'href' => '/dashboard/integration/whatsapp_web/',     'icon' => 'fi fi-rr-comment-alt-middle',  'active' => $isWaWebActive],
    ['slug' => 'smtp',             'label' => 'SMTP Email',      'href' => '/dashboard/integration/smtp/',             'icon' => 'fi fi-rr-envelope',            'active' => $isSmtpActive],
    ['slug' => 'workflows',        'label' => 'Workflows',       'href' => '/dashboard/integration/workflows/',        'icon' => 'fi fi-rr-code-branch',         'active' => $isWorkflowsActive],
    ['slug' => 'webhooks',         'label' => 'Webhooks',        'href' => '/dashboard/integration/webhooks/',         'icon' => 'fi fi-rr-plug-connection',     'active' => $isWhActive],
    ['slug' => 'chatgpt',          'label' => 'ChatGPT API',     'href' => '/dashboard/integration/chatgpt/',          'icon' => 'fi fi-rr-sparkles',            'active' => $isChatgptActive],
];

if (!$isDigitalMarketingOnly) {
    $pgLabels = [
        'razorpay'     => 'Razorpay',
        'phonepe'      => 'PhonePe',
        'cashfree'     => 'Cashfree',
        'payu'         => 'PayU',
        'instamojo'    => 'Instamojo',
        'sabpaisa'     => 'SabPaisa',
        'worldline'    => 'Worldline',
        'phi_commerce' => 'Phi Commerce',
    ];
    foreach ($pgLabels as $pgSlug => $pgTitle) {
        $activePluginDefs[] = [
            'slug'   => $pgSlug,
            'label'  => $pgTitle,
            'href'   => '/dashboard/integration/' . $pgSlug . '/',
            'icon'   => 'fi fi-rr-credit-card',
            'active' => ($activeAsidePg === $pgSlug),
        ];
    }
    $activePluginDefs[] = [
        'slug'   => 'upi',
        'label'  => 'UPI & Dynamic QR',
        'href'   => '/dashboard/integration/upi/',
        'icon'   => 'fi fi-rr-qr-scan',
        'active' => $isUpiActive,
    ];
}

// Active path evaluation
$isIntMarketplace = ($sysNormPath === '/integration/add' || strpos($sysNormPath, '/integration/add/') !== false || $sysTypeParam === 'marketplace' || $sysTypeParam === 'add');
$isIntRoot        = ($sysNormPath === '/integration');
$isAnyPluginSub   = false;
$matchedPluginSlug = '';
foreach ($activePluginDefs as $pDef) {
    if (
        strpos($sysNormPath, '/integration/' . $pDef['slug']) !== false
        || ($pDef['slug'] === 'workflows' && strpos($sysNormPath, '/workflows') !== false)
        || ($pDef['slug'] === 'social_video_hub' && strpos($sysNormPath, '/social_proof') !== false)
    ) {
        $isAnyPluginSub = true;
        $matchedPluginSlug = $pDef['slug'];
        break;
    }
}
$isIntParentActive = $isIntMarketplace || $isIntRoot || (!$canManageSettings && $isAnyPluginSub);

$isSettingBasePath   = (strpos($sysNormPath, '/setting') !== false || strpos($sysNormPath, '/domains') !== false);
$isSettingConfig     = (strpos($sysNormPath, '/setting/configuration') !== false || strpos($sysNormPath, '/domains') !== false);
$isSettingNotif      = (strpos($sysNormPath, '/setting/notifications') !== false);
$isSettingPayments   = (strpos($sysNormPath, '/setting/payments') !== false || strpos($sysNormPath, '/setting/banking') !== false);
$isSettingSeo        = (strpos($sysNormPath, '/setting/seo') !== false || strpos($sysNormPath, '/setting/app') !== false);
$isSettingOverview   = ($isSettingBasePath && !$isSettingConfig && !$isSettingNotif && !$isSettingPayments && !$isSettingSeo && strpos($sysNormPath, '/setting/profile') === false && strpos($sysNormPath, '/setting/contact') === false && strpos($sysNormPath, '/setting/migration') === false);
$isSettingParentActive = $canManageSettings && ($isSettingBasePath || $isAnyPluginSub);

$showSystemHeader = empty($v3SystemSkipHeader);
if ($showSystemHeader) {
?>
    <li class="header-section-name">
        <p>System &amp; Settings<span>Plugins &amp; Configuration</span></p>
    </li>
<?php
}
?>

<?php if ($canManageIntegrations) { ?>
    <li <?php echo ($isIntParentActive ? 'class="active"' : ''); ?> data-aside-nav="integration">
        <a href="/dashboard/integration/"><i class="fi fi-rr-plug-connection"></i> Integrations</a>
        <?php
        echo v3RenderDualAsideSubmenu([
            [
                'href'   => '/dashboard/integration/',
                'icon'   => 'fi fi-rr-apps-sort',
                'label'  => 'Installed Plugins',
                'active' => $isIntRoot && !$isIntMarketplace,
            ],
            [
                'href'   => '/dashboard/integration/add/',
                'icon'   => 'fi fi-rr-add',
                'label'  => 'Add New',
                'active' => $isIntMarketplace,
            ],
        ]);
        ?>
    </li>
<?php } ?>

<?php if ($canManageSettings) {
    $hasAnyActivePlugin = false;
    foreach ($activePluginDefs as $pDef) {
        if ($pDef['active']) {
            $hasAnyActivePlugin = true;
            break;
        }
    }

    $settingCoreItems = [
        [
            'href'   => '/dashboard/setting/',
            'icon'   => 'fi fi-rr-apps-sort',
            'label'  => 'All Settings',
            'active' => $isSettingOverview,
        ],
        [
            'href'   => '/dashboard/setting/configuration/',
            'icon'   => 'fi fi-rr-settings-sliders',
            'label'  => 'General & Brand',
            'active' => $isSettingConfig,
        ],
        [
            'href'   => '/dashboard/setting/notifications/',
            'icon'   => 'fi fi-rr-bell',
            'label'  => 'Notifications & Alerts',
            'active' => $isSettingNotif,
        ],
        [
            'href'   => '/dashboard/setting/payments/',
            'icon'   => 'fi fi-rr-bank',
            'label'  => 'Payments & Banking',
            'active' => $isSettingPayments,
        ],
        [
            'href'   => '/dashboard/setting/seo/',
            'icon'   => 'fi fi-rr-search-alt',
            'label'  => 'SEO & App Features',
            'active' => $isSettingSeo,
        ],
    ];

    $settingBottomItems = $settingCoreItems;
    $settingBottomItems[] = [
        'divider' => true,
        'label'   => 'Active Plugins',
        'attrs'   => 'data-aside-plugins-divider="1"',
        'hidden'  => !$hasAnyActivePlugin,
    ];

    foreach ($activePluginDefs as $pDef) {
        $settingBottomItems[] = [
            'href'     => $pDef['href'],
            'icon'     => $pDef['icon'],
            'label'    => $pDef['label'],
            'active'   => ($matchedPluginSlug === $pDef['slug']),
            'li_class' => 'aside-setting-plugin ' . ($pDef['active'] ? 'plugin-item-active' : 'plugin-item-disabled is-hidden'),
            'attrs'    => 'data-aside-plugin="' . htmlspecialchars($pDef['slug'], ENT_QUOTES, 'UTF-8') . '"',
        ];
    }
?>
    <li <?php echo ($isSettingParentActive ? 'class="active"' : ''); ?> data-aside-nav="setting">
        <a href="/dashboard/setting/"><i class="fi fi-rr-settings"></i> Settings</a>
        <?php echo v3RenderDualAsideSubmenu($settingCoreItems, $settingBottomItems); ?>
    </li>
<?php } ?>
