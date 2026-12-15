<?php

/**
 * Public AI Landing Page Renderer
 * Path: /router/landing-page.php
 * Handles /lp/{slug}/ across all tenants and root /{slug}/ for standalone landing_page app.
 */

if (!isset($connection)) {
    $docRoot = !empty($_SERVER['DOCUMENT_ROOT']) ? rtrim((string) $_SERVER['DOCUMENT_ROOT'], '/') : dirname(__DIR__);
    if (file_exists($docRoot . '/config.php')) {
        require_once $docRoot . '/config.php';
    }
    if (file_exists($docRoot . '/lib/modules/connection.php')) {
        require_once $docRoot . '/lib/modules/connection.php';
    }
}

$rootDir   = defined('ROOT') ? rtrim((string) ROOT, '/') : (!empty($_SERVER['DOCUMENT_ROOT']) ? rtrim((string) $_SERVER['DOCUMENT_ROOT'], '/') : dirname(__DIR__));
$tblPrefix = defined('TABLE_PREFIX') ? (string) TABLE_PREFIX : 'isw_';
$siteId    = defined('SITE_ID') ? (int) SITE_ID : 0;

if ($siteId <= 0 && isset($connection)) {
    $host = preg_replace('/:\d+$/', '', (string) ($_SERVER['HTTP_HOST'] ?? ''));
    if ($host !== '') {
        $escHost = mysqli_real_escape_string($connection, $host);
        $siteQ = @mysqli_query($connection, "SELECT site_id FROM `{$tblPrefix}site` WHERE site_domain = '{$escHost}' OR site_url LIKE '%{$escHost}%' LIMIT 1");
        if ($siteQ && ($sRow = mysqli_fetch_assoc($siteQ))) {
            $siteId = (int) ($sRow['site_id'] ?? 0);
        }
    }
}

require_once $rootDir . '/lib/modules/landing_page_builder.php';
iswEnsureLandingPageTables($connection);

$slug = '';
if (!empty($urlStructure[0]) && $urlStructure[0] === 'lp' && !empty($urlStructure[1])) {
    $slug = trim((string) $urlStructure[1]);
} elseif (!empty($urlStructure[0]) && $urlStructure[0] !== 'lp') {
    $slug = trim((string) $urlStructure[0]);
} elseif (!empty($_GET['slug'])) {
    $slug = trim((string) $_GET['slug']);
}

$pageRow = null;
if ($siteId > 0 && $slug !== '') {
    $escSlug   = mysqli_real_escape_string($connection, $slug);
    $pageTable = $tblPrefix . 'landing_page';
    $sql = "SELECT * FROM `{$pageTable}`
            WHERE lp_site_id = {$siteId} AND lp_slug = '{$escSlug}' AND lp_status = 'published'
            LIMIT 1";
    $res = @mysqli_query($connection, $sql);
    if ($res && mysqli_num_rows($res) > 0) {
        $pageRow = mysqli_fetch_assoc($res);
    }
}

if (!$pageRow) {
    http_response_code(404);
    if (defined('ERROR_404') && file_exists(ERROR_404)) {
        require_once ERROR_404;
    } else {
        echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>404 - Landing Page Not Found</title></head><body style="font-family:Inter,sans-serif;text-align:center;padding:80px 20px;"><h1>404</h1><p>This landing page is not published or could not be found.</p></body></html>';
    }
    exit;
}

@mysqli_query($connection, "UPDATE `{$tblPrefix}landing_page` SET lp_views = lp_views + 1 WHERE lp_id = " . (int) $pageRow['lp_id'] . " AND lp_site_id = {$siteId}");

header('Content-Type: text/html; charset=utf-8');
echo iswCompileStandaloneHtml($pageRow, iswLandingPageOrigin(), false);
exit;
