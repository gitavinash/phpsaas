<?php

/**
 * Public Standalone Web Story Viewer
 * Endpoint: /story/{token}/ (via router/story.php)
 *
 * Verifies HMAC-signed share token, enforces site_id tenant match, and renders
 * the standalone V3-compliant interactive Web Story viewer with OpenGraph meta.
 */

header("Content-Type: text/html; charset=utf-8");

if (!isset($connection)) {
    $docRoot = !empty($_SERVER['DOCUMENT_ROOT']) ? $_SERVER['DOCUMENT_ROOT'] : dirname(__DIR__, 3);
    $cfgPath = $docRoot . '/lib/configuration/index.php';
    if (file_exists($cfgPath)) {
        require_once $cfgPath;
    }
    if (!isset($connection) && file_exists($docRoot . '/lib/modules/connection.php')) {
        require_once $docRoot . '/lib/modules/connection.php';
    }
} else {
    $docRoot = !empty($_SERVER['DOCUMENT_ROOT']) ? $_SERVER['DOCUMENT_ROOT'] : (defined('ROOT') ? ROOT : dirname(__DIR__, 3));
}

require_once $docRoot . '/lib/modules/year_recap_builder.php';

$tblPrefix     = defined('TABLE_PREFIX') ? TABLE_PREFIX : 'isw_';
$currentSiteId = defined('SITE_ID') ? (int) SITE_ID : 0;
$rawToken      = isset($_GET['token']) ? trim((string) $_GET['token']) : '';
$tokenData     = yrVerifyStoryToken($rawToken);

$yrCssFile   = $docRoot . '/app/dashboard/v3/default/desktop/assets/css/year-recap.css';
$yrJsFile    = $docRoot . '/app/dashboard/v3/default/desktop/assets/js/year-recap.js';
$yrDialogTpl = $docRoot . '/app/dashboard/v3/default/desktop/dashboard/widgets/year-recap-dialog.php';
$yrCssVer    = file_exists($yrCssFile) ? filemtime($yrCssFile) : time();
$yrJsVer     = file_exists($yrJsFile) ? filemtime($yrJsFile) : time();

if ($tokenData === null || !isset($connection) || !$connection) {
    http_response_code(404);
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Web Story Not Found</title>
    <link rel="stylesheet" type="text/css" href="/app/dashboard/v3/default/desktop/assets/css/year-recap.css?v=<?php echo $yrCssVer; ?>">
</head>
<body class="yr-public-story-body">
    <main class="yr-public-fallback">
        <div class="yr-public-fallback-card">
            <div class="yr-public-fallback-emoji" aria-hidden="true">
                <svg class="yr-svg-icon" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M12 2l2.1 5.9L20 10l-5.9 2.1L12 18l-2.1-5.9L4 10l5.9-2.1L12 2z"/>
                </svg>
            </div>
            <h1>Web Story Link Invalid or Expired</h1>
            <p>Please request an updated Web Story link from your workspace dashboard.</p>
            <a class="yr-public-fallback-btn" href="/">Visit Website</a>
        </div>
    </main>
</body>
</html>
    <?php
    exit;
}

if ($currentSiteId > 0 && (int) $tokenData['site_id'] !== $currentSiteId) {
    http_response_code(403);
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Web Story Unavailable</title>
    <link rel="stylesheet" type="text/css" href="/app/dashboard/v3/default/desktop/assets/css/year-recap.css?v=<?php echo $yrCssVer; ?>">
</head>
<body class="yr-public-story-body">
    <main class="yr-public-fallback">
        <div class="yr-public-fallback-card">
            <div class="yr-public-fallback-emoji" aria-hidden="true">🔒</div>
            <h1>Web Story Unavailable on This Domain</h1>
            <p>Please open this Web Story from its issuing workspace domain.</p>
            <a class="yr-public-fallback-btn" href="/">Visit Website</a>
        </div>
    </main>
</body>
</html>
    <?php
    exit;
}

$targetSiteId = $currentSiteId > 0 ? $currentSiteId : (int) $tokenData['site_id'];
$payloadData  = yrBuildRecapPayload(
    $connection,
    $tblPrefix,
    $targetSiteId,
    (int) $tokenData['user_id'],
    (string) $tokenData['role'],
    (int) $tokenData['year'],
    true,
    ''
);

$slidesCount  = isset($payloadData['slides']) && is_array($payloadData['slides']) ? count($payloadData['slides']) : 0;
$initialSlide = isset($_GET['slide']) && is_numeric($_GET['slide']) ? (int) $_GET['slide'] : 0;
if ($initialSlide < 0 || $initialSlide >= $slidesCount) {
    $initialSlide = 0;
}

$siteLabel   = !empty($payloadData['employee_mode']) && !empty($payloadData['employee_name'])
    ? $payloadData['employee_name'] . ' (' . ($payloadData['site_name'] ?? 'Workspace') . ')'
    : ($payloadData['site_name'] ?? 'Workspace');
$recapYear   = (int) ($payloadData['year'] ?? date('Y'));
$appTitle    = (string) ($payloadData['app_title'] ?? 'Blumox');
$personaInfo = $payloadData['persona'] ?? [];
$shareMeta   = $payloadData['share_meta'] ?? [];
$activeSlide = $payloadData['slides'][$initialSlide] ?? [];

$ogTitle = $initialSlide > 0 && !empty($activeSlide['title'])
    ? "{$siteLabel} • {$activeSlide['title']} ({$recapYear} Web Story)"
    : "{$siteLabel} • {$recapYear} Web Story ({$appTitle})";

$ogDescParts = [];
if ($initialSlide > 0 && !empty($activeSlide['title'])) {
    $ogDescParts[] = trim(($activeSlide['emoji'] ?? '✨') . " {$activeSlide['title']}: " . ($activeSlide['heroValue'] ?? '') . ' ' . ($activeSlide['heroUnit'] ?? ''));
} elseif (!empty($personaInfo['title'])) {
    $ogDescParts[] = "{$personaInfo['title']} — " . ($personaInfo['subtitle'] ?? '');
}
if (!empty($shareMeta['product_intro'])) {
    $ogDescParts[] = $shareMeta['product_intro'];
}
if (!empty($shareMeta['links']) && is_array($shareMeta['links'])) {
    $linkText = [];
    foreach ($shareMeta['links'] as $lk) {
        if (!empty($lk['url'])) {
            $linkText[] = $lk['url'];
        }
    }
    if (!empty($linkText)) {
        $ogDescParts[] = implode(' • ', $linkText);
    }
}
$ogDesc      = implode(' | ', array_filter($ogDescParts));
$canonicalUrl = !empty($shareMeta['public_story_url'])
    ? ($initialSlide > 0 ? $shareMeta['public_story_url'] . '?slide=' . $initialSlide : $shareMeta['public_story_url'])
    : '';
$encodedJson  = json_encode($payloadData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
if ($encodedJson === false) {
    $encodedJson = '{}';
}
$yrCurrentYear = $recapYear;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title><?php echo htmlspecialchars($ogTitle, ENT_QUOTES, 'UTF-8'); ?></title>
    <meta name="description" content="<?php echo htmlspecialchars($ogDesc, ENT_QUOTES, 'UTF-8'); ?>">
    <meta property="og:type" content="website">
    <meta property="og:title" content="<?php echo htmlspecialchars($ogTitle, ENT_QUOTES, 'UTF-8'); ?>">
    <meta property="og:description" content="<?php echo htmlspecialchars($ogDesc, ENT_QUOTES, 'UTF-8'); ?>">
    <?php if ($canonicalUrl !== '') { ?>
    <meta property="og:url" content="<?php echo htmlspecialchars($canonicalUrl, ENT_QUOTES, 'UTF-8'); ?>">
    <?php } ?>
    <meta name="twitter:card" content="summary">
    <meta name="twitter:title" content="<?php echo htmlspecialchars($ogTitle, ENT_QUOTES, 'UTF-8'); ?>">
    <meta name="twitter:description" content="<?php echo htmlspecialchars($ogDesc, ENT_QUOTES, 'UTF-8'); ?>">
    <link rel="stylesheet" type="text/css" href="/app/dashboard/v3/default/desktop/assets/css/year-recap.css?v=<?php echo $yrCssVer; ?>">
</head>
<body class="yr-public-story-body"
      data-yr-public="1"
      data-yr-initial-slide="<?php echo $initialSlide; ?>"
      data-yr-public-payload="<?php echo htmlspecialchars($encodedJson, ENT_QUOTES, 'UTF-8'); ?>">
    <main class="yr-public-fallback" data-yr-public-root>
        <div class="yr-public-fallback-card">
            <?php $yrPubSiteIcon = (string) ($payloadData['site_icon'] ?? ''); ?>
            <div class="yr-public-fallback-emoji" aria-hidden="true">
                <?php if ($yrPubSiteIcon !== '') { ?>
                <img class="yr-site-icon-img" id="yrPublicFallbackImg" src="<?php echo htmlspecialchars($yrPubSiteIcon, ENT_QUOTES, 'UTF-8'); ?>" alt="">
                <?php } else { ?>
                <img class="yr-site-icon-img yr-is-hidden" id="yrPublicFallbackImg" src="" alt="">
                <?php } ?>
                <span class="yr-icon-fallback<?php echo $yrPubSiteIcon !== '' ? ' yr-is-hidden' : ''; ?>" id="yrPublicFallbackFallback">
                    <svg class="yr-svg-icon" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M12 2l2.1 5.9L20 10l-5.9 2.1L12 18l-2.1-5.9L4 10l5.9-2.1L12 2z"/>
                    </svg>
                </span>
            </div>
            <h1><?php echo htmlspecialchars($siteLabel, ENT_QUOTES, 'UTF-8'); ?> — <?php echo $recapYear; ?> Recap</h1>
            <p><?php echo htmlspecialchars((string) ($shareMeta['product_intro'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></p>
            <div class="yr-public-fallback-actions">
                <button type="button" class="yr-play-story-btn" data-yr-open data-yr-slide="<?php echo $initialSlide; ?>">
                    <svg class="yr-svg-icon" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M8 5.14v14l11-7-11-7z"/>
                    </svg>
                    <span>Watch Story</span>
                </button>
                <button type="button" class="yr-public-fallback-btn" data-yr-open-share="story">
                    <svg class="yr-svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="18" cy="5" r="3"/>
                        <circle cx="6" cy="12" r="3"/>
                        <circle cx="18" cy="19" r="3"/>
                        <line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/>
                        <line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/>
                    </svg>
                    <span>Share Story</span>
                </button>
            </div>
            <?php if (!empty($shareMeta['links']) && is_array($shareMeta['links'])) { ?>
            <div class="yr-public-links">
                <?php foreach ($shareMeta['links'] as $lk) {
                    if (empty($lk['url'])) continue;
                    $hostLabel = preg_replace('#^https?://#i', '', rtrim((string) $lk['url'], '/'));
                ?>
                <a class="yr-share-link-pill" href="<?php echo htmlspecialchars((string) $lk['url'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer">
                    <?php echo htmlspecialchars((!empty($lk['label']) ? $lk['label'] . ' • ' : '') . $hostLabel, ENT_QUOTES, 'UTF-8'); ?>
                </a>
                <?php } ?>
            </div>
            <?php } ?>
        </div>
        <?php
        if (file_exists($yrDialogTpl)) {
            require $yrDialogTpl;
        }
        ?>
    </main>
    <script src="/app/dashboard/v3/default/desktop/assets/js/year-recap.js?v=<?php echo $yrJsVer; ?>" defer></script>
</body>
</html>
<?php
exit;
