<?php

/**
 * Default V3 Aside Menu Fallback
 * Path: /app/dashboard/v3/default/desktop/dashboard/app/aside/default.php
 */

$curAsidePath = (string) ($_SERVER['REQUEST_URI'] ?? '');
$isDashRoot = ($curAsidePath === '/dashboard/' || $curAsidePath === '/dashboard');
?>
<li class="header-section-name">
    <p>Workspace<span>Dashboard Overview</span></p>
</li>

<li <?php echo ($isDashRoot ? 'class="active"' : ''); ?> data-aside-nav="overview">
    <a href="/dashboard/"><i class="fi fi-rr-apps"></i> Overview</a>
</li>

<?php require_once __DIR__ . '/system_section.php'; ?>
