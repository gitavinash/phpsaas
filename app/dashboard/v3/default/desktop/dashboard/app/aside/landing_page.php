<?php

/**
 * Dedicated V3 Aside Menu for Standalone AI Landing Page Builder App
 * Path: /app/dashboard/v3/default/desktop/dashboard/app/aside/landing_page.php
 */

$lpRole = strtolower(trim((string) ($site_access_type ?? (defined('USER_TYPE') ? USER_TYPE : 'visitor'))));
$canAccessStudio = in_array($lpRole, ['administrator', 'admin', 'superadmin', 'operator', 'operations', 'digital_marketing'], true)
    || (defined('USER_TYPE') && strtolower((string) USER_TYPE) === 'administrator');

if ($canAccessStudio) {
    $lpCurrentPath = '/' . trim((string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH), '/');
    $lpTab = isset($_GET['tab']) ? strtolower(trim((string) $_GET['tab'])) : 'studio';
    $isStudioRoute = (strpos($lpCurrentPath, '/integration/landing_page_builder') !== false);
?>
<li class="header-section-name">
    <p>Landing Studio<span>AI Page &amp; Theme Builder</span></p>
</li>

<li class="<?php echo ($isStudioRoute && $lpTab === 'studio') ? 'active' : ''; ?>">
    <a href="/dashboard/integration/landing_page_builder/?tab=studio"><i class="fi fi-rr-magic-wand"></i> AI Page Studio</a>
</li>

<li class="<?php echo ($isStudioRoute && $lpTab === 'pages') ? 'active' : ''; ?>">
    <a href="/dashboard/integration/landing_page_builder/?tab=pages"><i class="fi fi-rr-folder"></i> Saved Pages</a>
</li>

<li class="<?php echo ($isStudioRoute && $lpTab === 'themes') ? 'active' : ''; ?>">
    <a href="/dashboard/integration/landing_page_builder/?tab=themes"><i class="fi fi-rr-palette"></i> Theme Library</a>
</li>

<li class="<?php echo (strpos($lpCurrentPath, '/integration/web_forms') !== false) ? 'active' : ''; ?>">
    <a href="/dashboard/integration/web_forms/"><i class="fi fi-rr-browser"></i> Lead Web Forms</a>
</li>

<li class="<?php echo (strpos($lpCurrentPath, '/integration/chatgpt') !== false) ? 'active' : ''; ?>">
    <a href="/dashboard/integration/chatgpt/"><i class="fi fi-rr-sparkles"></i> AI API Settings</a>
</li>
<?php
}

if (!defined('ISW_LP_ASIDE_LOADED')) {
    define('ISW_LP_ASIDE_LOADED', true);
}
require_once __DIR__ . '/system_section.php';
