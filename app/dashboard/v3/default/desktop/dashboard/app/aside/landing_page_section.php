<?php

/**
 * Universal AI Landing Pages Aside Menu Section
 * Path: /app/dashboard/v3/default/desktop/dashboard/app/aside/landing_page_section.php
 *
 * Rendered above System & Settings (outside the System & Settings group)
 * as a standalone top-level parent menu with its own submenu.
 */

if (defined('ISW_LP_ASIDE_LOADED')) {
    return;
}
define('ISW_LP_ASIDE_LOADED', true);

$lpRoleRaw = isset($site_access_type)
    ? (string) $site_access_type
    : (defined('USER_TYPE') ? (string) USER_TYPE : 'visitor');
$lpRole = strtolower(trim($lpRoleRaw));

$canUseLandingPages = in_array($lpRole, ['administrator', 'admin', 'superadmin', 'operator', 'operations', 'digital_marketing'], true)
    || (defined('USER_TYPE') && strtolower((string) USER_TYPE) === 'administrator');

if (!$canUseLandingPages) {
    return;
}

$isLpbActive = (!defined('ENABLE_LANDING_PAGE_BUILDER') || ENABLE_LANDING_PAGE_BUILDER == '1' || ENABLE_LANDING_PAGE_BUILDER === 1 || ENABLE_LANDING_PAGE_BUILDER === 'true');

$lpReqPath   = (string) ($_SERVER['REQUEST_URI'] ?? '');
$lpAdminBase = defined('ADMIN_BASE_URL') ? (string) ADMIN_BASE_URL : '';
$lpActiveUrl = defined('ACTIVE_URL') ? (string) ACTIVE_URL : '';
$lpCurUrl    = $lpAdminBase !== '' ? $lpAdminBase : ($lpActiveUrl !== '' ? $lpActiveUrl : $lpReqPath);
$lpNormPath  = '/' . trim((string) parse_url($lpCurUrl, PHP_URL_PATH), '/');
$lpNormPath  = preg_replace('#^/dashboard(?=/|$)#', '', $lpNormPath);
if ($lpNormPath === '/' || $lpNormPath === null) {
    $lpNormPath = '';
}

$isLpbParentRoute = (strpos($lpNormPath, '/integration/landing_page_builder') !== false);
$lpTabParam       = isset($_GET['tab']) ? strtolower(trim((string) $_GET['tab'])) : 'studio';
if (!in_array($lpTabParam, ['studio', 'pages', 'themes'], true)) {
    $lpTabParam = 'studio';
}

$lpMenuItems = [
    [
        'href'   => '/dashboard/integration/landing_page_builder/?tab=studio',
        'icon'   => 'fi fi-rr-sparkles',
        'label'  => 'AI Page Studio',
        'active' => ($isLpbParentRoute && $lpTabParam === 'studio'),
    ],
    [
        'href'   => '/dashboard/integration/landing_page_builder/?tab=pages',
        'icon'   => 'fi fi-rr-folder',
        'label'  => 'Saved Pages',
        'active' => ($isLpbParentRoute && $lpTabParam === 'pages'),
    ],
    [
        'href'   => '/dashboard/integration/landing_page_builder/?tab=themes',
        'icon'   => 'fi fi-rr-palette',
        'label'  => 'Theme Library',
        'active' => ($isLpbParentRoute && $lpTabParam === 'themes'),
    ],
    [
        'href'   => '/dashboard/integration/web_forms/',
        'icon'   => 'fi fi-rr-browser',
        'label'  => 'Lead Web Forms',
        'active' => (strpos($lpNormPath, '/integration/web_forms') !== false),
    ],
];

$lpSubmenuHtml = '';
foreach ($lpMenuItems as $item) {
    $aCls  = !empty($item['active']) ? ' class="active"' : '';
    $liCls = !empty($item['active']) ? ' class="active"' : '';
    $lpSubmenuHtml .= '<li' . $liCls . '><a href="' . htmlspecialchars($item['href'], ENT_QUOTES, 'UTF-8') . '"' . $aCls . '><i class="' . htmlspecialchars($item['icon'], ENT_QUOTES, 'UTF-8') . '"></i> ' . htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') . '</a></li>';
}
$lpVisCls = $isLpbActive ? '' : ' is-hidden';
?>

<li class="header-section-name<?php echo $lpVisCls; ?>" data-aside-plugin="landing_page_builder">
    <p>Landing Pages<span>AI Studio &amp; Themes</span></p>
</li>

<li class="<?php echo ($isLpbParentRoute ? 'active' : '') . $lpVisCls; ?>" data-aside-plugin="landing_page_builder" data-aside-nav="landing_page_builder">
    <a href="/dashboard/integration/landing_page_builder/"><i class="fi fi-rr-magic-wand"></i> Landing Pages</a>
    <div class="side-menu">
        <ul><?php echo $lpSubmenuHtml; ?></ul>
    </div>
    <div class="bottom-menu">
        <ul><?php echo $lpSubmenuHtml; ?></ul>
    </div>
</li>
