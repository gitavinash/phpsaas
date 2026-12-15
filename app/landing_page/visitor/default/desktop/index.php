<?php

/**
 * Standalone AI Landing Page App — Public Portal / Homepage
 * Path: /app/landing_page/visitor/default/desktop/index.php
 */

$rootDir   = defined('ROOT') ? rtrim((string) ROOT, '/') : dirname(__DIR__, 4);
$tblPrefix = defined('TABLE_PREFIX') ? (string) TABLE_PREFIX : 'isw_';
$siteId    = defined('SITE_ID') ? (int) SITE_ID : 0;
$siteName  = defined('SITE_NAME') ? (string) SITE_NAME : 'AI Landing Page Studio';

require_once $rootDir . '/lib/modules/landing_page_builder.php';
iswEnsureLandingPageTables($connection);

$pageTable = $tblPrefix . 'landing_page';

// If tenant has a published landing page with slug 'home', serve it directly at root '/'
if ($siteId > 0) {
    $homeQ = @mysqli_query(
        $connection,
        "SELECT * FROM `{$pageTable}` WHERE lp_site_id = {$siteId} AND lp_slug = 'home' AND lp_status = 'published' LIMIT 1"
    );
    if ($homeQ && ($homeRow = mysqli_fetch_assoc($homeQ))) {
        @mysqli_query($connection, "UPDATE `{$pageTable}` SET lp_views = lp_views + 1 WHERE lp_id = " . (int) $homeRow['lp_id'] . " AND lp_site_id = {$siteId}");
        echo iswCompileStandaloneHtml($homeRow, iswLandingPageOrigin(), false);
        exit;
    }
}

$publishedPages = [];
if ($siteId > 0) {
    $listQ = @mysqli_query(
        $connection,
        "SELECT lp_title, lp_slug, lp_meta_description, lp_updated_at
         FROM `{$pageTable}`
         WHERE lp_site_id = {$siteId} AND lp_status = 'published'
         ORDER BY lp_updated_at DESC
         LIMIT 24"
    );
    if ($listQ) {
        while ($row = mysqli_fetch_assoc($listQ)) {
            $publishedPages[] = $row;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($siteName, ENT_QUOTES, 'UTF-8'); ?> — Landing Pages</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: 'Inter', sans-serif; background: #f8fafc; color: #0f172a; }
        .wrap { max-width: 1080px; margin: 0 auto; padding: 48px 20px; }
        .hero { background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%); color: #fff; padding: 48px 36px; border-radius: 20px; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 20px; }
        .hero h1 { margin: 0 0 8px; font-size: 32px; }
        .hero p { margin: 0; opacity: 0.9; max-width: 560px; line-height: 1.5; }
        .btn { display: inline-block; background: #ffffff; color: #4338ca; font-weight: 700; text-decoration: none; padding: 12px 22px; border-radius: 10px; }
        .grid { margin-top: 32px; display: grid; grid-template-columns: repeat(auto-fill, minmax(290px, 1fr)); gap: 18px; }
        .card { background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 20px; display: flex; flex-direction: column; gap: 10px; }
        .card h2 { margin: 0; font-size: 18px; }
        .card p { margin: 0; font-size: 14px; color: #475569; line-height: 1.5; }
        .card a { margin-top: auto; color: #4f46e5; font-weight: 600; text-decoration: none; }
        .empty { background: #ffffff; border: 1px dashed #cbd5e1; border-radius: 14px; padding: 40px; text-align: center; color: #64748b; margin-top: 28px; }
    </style>
</head>
<body>
    <div class="wrap">
        <div class="hero">
            <div>
                <h1><?php echo htmlspecialchars($siteName, ENT_QUOTES, 'UTF-8'); ?></h1>
                <p>AI-powered landing page studio. Launch conversion-focused pages, customize themes, and export standalone HTML.</p>
            </div>
            <a class="btn" href="/dashboard/integration/landing_page_builder/">Open Studio Dashboard</a>
        </div>

        <?php if (!empty($publishedPages)) { ?>
            <div class="grid">
                <?php foreach ($publishedPages as $p) { ?>
                    <div class="card">
                        <h2><?php echo htmlspecialchars((string) $p['lp_title'], ENT_QUOTES, 'UTF-8'); ?></h2>
                        <p><?php echo htmlspecialchars((string) ($p['lp_meta_description'] ?: 'Published landing page'), ENT_QUOTES, 'UTF-8'); ?></p>
                        <a href="/<?php echo rawurlencode((string) $p['lp_slug']); ?>/">View Landing Page &rarr;</a>
                    </div>
                <?php } ?>
            </div>
        <?php } else { ?>
            <div class="empty">
                No landing pages are published yet. Sign in to the dashboard to generate and publish your first page, or publish a page with slug <strong>home</strong> to use it as this site's homepage.
            </div>
        <?php } ?>
    </div>
</body>
</html>
