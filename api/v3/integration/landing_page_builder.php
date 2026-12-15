<?php

/**
 * V3 AI Landing Page Builder API Endpoint
 * Path: /api/v3/integration/landing_page_builder.php
 * Route: /api/v3/integration/landing_page_builder/
 */

if (!isset($connection)) {
    $docRoot = !empty($_SERVER['DOCUMENT_ROOT']) ? rtrim((string) $_SERVER['DOCUMENT_ROOT'], '/') : dirname(__DIR__, 3);
    if (file_exists($docRoot . '/config.php')) {
        require_once $docRoot . '/config.php';
    }
    if (file_exists($docRoot . '/lib/modules/connection.php')) {
        require_once $docRoot . '/lib/modules/connection.php';
    }
}

$rootDir   = defined('ROOT') ? rtrim((string) ROOT, '/') : (!empty($_SERVER['DOCUMENT_ROOT']) ? rtrim((string) $_SERVER['DOCUMENT_ROOT'], '/') : dirname(__DIR__, 3));
$tblPrefix = defined('TABLE_PREFIX') ? (string) TABLE_PREFIX : 'isw_';
$siteId    = defined('SITE_ID') ? (int) SITE_ID : 0;
$userId    = defined('USER_ID') ? (int) USER_ID : 0;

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

if (!defined('SITE_ID') && $siteId > 0) {
    define('SITE_ID', $siteId);
}

if (!defined('LOGIN_CHECK')) {
    $loginCheckPath = $rootDir . '/lib/modules/isLogin.php';
    if (file_exists($loginCheckPath)) {
        define('LOGIN_CHECK', $loginCheckPath);
    }
}
if (defined('LOGIN_CHECK') && file_exists(LOGIN_CHECK)) {
    require_once LOGIN_CHECK;
}

if ($siteId <= 0 && defined('SITE_ID')) {
    $siteId = (int) SITE_ID;
}
if ($userId <= 0 && defined('USER_ID')) {
    $userId = (int) USER_ID;
}

$accessType = strtolower(trim((string) ($site_access_type ?? (defined('USER_TYPE') ? USER_TYPE : 'customer'))));
$isAuthorized = in_array($accessType, ['administrator', 'admin', 'superadmin', 'operator', 'operations', 'digital_marketing'], true)
    || (defined('USER_TYPE') && strtolower((string) USER_TYPE) === 'administrator');

function lpbJson(array $payload, int $statusCode = 200): void
{
    if (!headers_sent()) {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    }
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

if ($siteId <= 0) {
    lpbJson(['status' => 'error', 'message' => 'Active site identifier could not be resolved.'], 400);
}

if (!$isAuthorized) {
    lpbJson(['status' => 'error', 'message' => 'Access denied for current user role.'], 403);
}

require_once $rootDir . '/lib/modules/landing_page_builder.php';
iswEnsureLandingPageTables($connection);

$pageTable  = $tblPrefix . 'landing_page';
$themeTable = $tblPrefix . 'landing_page_theme';

function lpbDecodeId($raw): int
{
    $s = trim((string) $raw);
    if ($s === '') {
        return 0;
    }
    if (ctype_digit($s)) {
        return (int) $s;
    }
    $d = base64_decode($s, true);
    if ($d !== false && base64_encode($d) === $s && ctype_digit($d)) {
        return (int) $d;
    }
    return 0;
}

function lpbUniqueSlug($connection, string $pageTable, int $siteId, string $desiredSlug, int $excludeId = 0): string
{
    $base = iswLandingPageSlugify($desiredSlug);
    $candidate = $base;
    $suffix = 1;
    while (true) {
        $esc = mysqli_real_escape_string($connection, $candidate);
        $sql = "SELECT lp_id FROM `{$pageTable}` WHERE lp_site_id = {$siteId} AND lp_slug = '{$esc}'";
        if ($excludeId > 0) {
            $sql .= " AND lp_id != {$excludeId}";
        }
        $chk = @mysqli_query($connection, $sql . ' LIMIT 1');
        if (!$chk || mysqli_num_rows($chk) === 0) {
            return $candidate;
        }
        $suffix++;
        $candidate = $base . '-' . $suffix;
        if ($suffix > 50) {
            return $base . '-' . time();
        }
    }
}

function lpbFormatPageRow(array $row, string $origin, bool $includeCode = true): array
{
    $slug = (string) ($row['lp_slug'] ?? '');
    $tokens = iswLandingPageParseTokens($row['lp_theme_snapshot_json'] ?? '');
    $history = [];
    if (!empty($row['lp_refine_history_json'])) {
        $decodedHist = json_decode((string) $row['lp_refine_history_json'], true);
        if (is_array($decodedHist)) {
            $history = $decodedHist;
        }
    }

    $item = [
        'id'               => (int) $row['lp_id'],
        'site_id'          => (int) $row['lp_site_id'],
        'theme_id'         => (int) ($row['lp_theme_id'] ?? 0),
        'theme_name'       => (string) ($row['theme_name'] ?? 'Custom Theme'),
        'title'            => (string) ($row['lp_title'] ?? ''),
        'slug'             => $slug,
        'prompt'           => (string) ($row['lp_prompt'] ?? ''),
        'meta_title'       => (string) ($row['lp_meta_title'] ?? ''),
        'meta_description' => (string) ($row['lp_meta_description'] ?? ''),
        'web_form_uid'     => (string) ($row['lp_web_form_uid'] ?? ''),
        'ai_model'         => (string) ($row['lp_ai_model'] ?? 'gpt-4o-mini'),
        'status'           => (string) ($row['lp_status'] ?? 'draft'),
        'views'            => (int) ($row['lp_views'] ?? 0),
        'public_url'       => rtrim($origin, '/') . '/lp/' . rawurlencode($slug) . '/',
        'public_path'      => '/lp/' . rawurlencode($slug) . '/',
        'theme_tokens'     => $tokens,
        'refine_history'   => $history,
        'created_at'       => (string) ($row['lp_created_at'] ?? ''),
        'updated_at'       => (string) ($row['lp_updated_at'] ?? ''),
    ];

    if ($includeCode) {
        $item['html'] = (string) ($row['lp_html'] ?? '');
        $item['css']  = (string) ($row['lp_css'] ?? '');
        $item['js']   = (string) ($row['lp_js'] ?? '');
        $item['preview_html'] = iswCompileStandaloneHtml($row, $origin, false);
    }

    return $item;
}

function lpbFetchPageById($connection, string $pageTable, string $themeTable, int $siteId, int $pageId): ?array
{
    $sql = "SELECT p.*, COALESCE(t.lpt_name, IF(p.lp_theme_id = 0, 'Site Brand Theme', 'Custom Style')) AS theme_name
            FROM `{$pageTable}` p
            LEFT JOIN `{$themeTable}` t ON t.lpt_id = p.lp_theme_id
            WHERE p.lp_id = {$pageId} AND p.lp_site_id = {$siteId}
            LIMIT 1";
    $res = @mysqli_query($connection, $sql);
    if ($res && ($row = mysqli_fetch_assoc($res))) {
        return $row;
    }
    return null;
}

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$origin = iswLandingPageOrigin();

if ($method === 'GET') {
    $action = strtolower(trim((string) ($_GET['action'] ?? 'bootstrap')));

    // 1. Download single self-contained HTML
    if ($action === 'export_html') {
        $pageId = lpbDecodeId($_GET['id'] ?? 0);
        if ($pageId <= 0) {
            lpbJson(['status' => 'error', 'message' => 'Invalid landing page ID.'], 422);
        }
        $row = lpbFetchPageById($connection, $pageTable, $themeTable, $siteId, $pageId);
        if (!$row) {
            lpbJson(['status' => 'error', 'message' => 'Landing page not found.'], 404);
        }
        $compiled = iswCompileStandaloneHtml($row, $origin, false);
        $filename = iswLandingPageSlugify((string) ($row['lp_slug'] ?: $row['lp_title'])) . '.html';
        header('Content-Type: text/html; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($compiled));
        header('Cache-Control: no-store');
        echo $compiled;
        exit;
    }

    // 2. Download ZIP bundle (index.html + styles.css + script.js)
    if ($action === 'export_zip') {
        $pageId = lpbDecodeId($_GET['id'] ?? 0);
        if ($pageId <= 0) {
            lpbJson(['status' => 'error', 'message' => 'Invalid landing page ID.'], 422);
        }
        $row = lpbFetchPageById($connection, $pageTable, $themeTable, $siteId, $pageId);
        if (!$row) {
            lpbJson(['status' => 'error', 'message' => 'Landing page not found.'], 404);
        }
        $zipPath = iswBuildLandingPageZip($row, $origin);
        if ($zipPath === '' || !file_exists($zipPath)) {
            lpbJson(['status' => 'error', 'message' => 'ZIP export is unavailable on this server.'], 500);
        }
        $filename = iswLandingPageSlugify((string) ($row['lp_slug'] ?: $row['lp_title'])) . '.zip';
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . filesize($zipPath));
        header('Cache-Control: no-store');
        readfile($zipPath);
        @unlink($zipPath);
        exit;
    }

    // 3. Get single landing page
    if ($action === 'get') {
        $pageId = lpbDecodeId($_GET['id'] ?? 0);
        if ($pageId <= 0) {
            lpbJson(['status' => 'error', 'message' => 'Invalid landing page ID.'], 422);
        }
        $row = lpbFetchPageById($connection, $pageTable, $themeTable, $siteId, $pageId);
        if (!$row) {
            lpbJson(['status' => 'error', 'message' => 'Landing page not found.'], 404);
        }
        lpbJson([
            'status' => 'success',
            'data'   => lpbFormatPageRow($row, $origin, true)
        ]);
    }

    // 4. Bootstrap studio state (pages, themes, AI config status, CRM web forms)
    $themes = iswLandingPageListThemes($connection, $siteId);

    $pages = [];
    $sqlPages = "SELECT p.*, COALESCE(t.lpt_name, IF(p.lp_theme_id = 0, 'Site Brand Theme', 'Custom Style')) AS theme_name
                 FROM `{$pageTable}` p
                 LEFT JOIN `{$themeTable}` t ON t.lpt_id = p.lp_theme_id
                 WHERE p.lp_site_id = {$siteId}
                 ORDER BY p.lp_updated_at DESC, p.lp_id DESC";
    $resPages = @mysqli_query($connection, $sqlPages);
    $publishedCount = 0;
    $totalViews     = 0;
    if ($resPages) {
        while ($pRow = mysqli_fetch_assoc($resPages)) {
            if (($pRow['lp_status'] ?? '') === 'published') {
                $publishedCount++;
            }
            $totalViews += (int) ($pRow['lp_views'] ?? 0);
            $pages[] = lpbFormatPageRow($pRow, $origin, false);
        }
    }

    // Active CRM Web Forms for 1-click lead capture embed
    $webForms = [];
    $wfTable = $tblPrefix . 'web_form';
    $chkWf = @mysqli_query($connection, "SHOW TABLES LIKE '{$wfTable}'");
    if ($chkWf && mysqli_num_rows($chkWf) > 0) {
        $wfQ = @mysqli_query($connection, "SELECT form_uid, form_title, form_slug FROM `{$wfTable}` WHERE form_site_id = {$siteId} AND form_status = 1 ORDER BY form_id DESC");
        if ($wfQ) {
            while ($wf = mysqli_fetch_assoc($wfQ)) {
                $webForms[] = [
                    'uid'   => (string) $wf['form_uid'],
                    'title' => (string) $wf['form_title'],
                    'slug'  => (string) $wf['form_slug'],
                ];
            }
        }
    }

    $cfgRows = iswFetchSiteConfigRows($connection, $siteId, ['enable_landing_page_builder']);
    $isPluginActive = (($cfgRows['enable_landing_page_builder'] ?? '1') === '1');
    $aiCfg = iswResolveChatGptConfig($connection, $siteId);

    lpbJson([
        'status' => 'success',
        'data' => [
            'is_active'      => $isPluginActive,
            'origin'         => $origin,
            'ai' => [
                'has_key' => (trim((string) ($aiCfg['api_key'] ?? '')) !== ''),
                'source'  => (string) ($aiCfg['source'] ?? 'none'),
                'model'   => (string) ($aiCfg['model'] ?? 'gpt-4o-mini'),
            ],
            'stats' => [
                'total_pages'     => count($pages),
                'published_pages' => $publishedCount,
                'total_views'     => $totalViews,
                'total_themes'    => count($themes),
                'custom_themes'   => count(array_filter($themes, static function ($t) {
                    return empty($t['is_system']);
                })),
            ],
            'themes'    => $themes,
            'pages'     => $pages,
            'web_forms' => $webForms,
        ]
    ]);
}

if ($method === 'POST' || $method === 'PUT') {
    $rawInput = file_get_contents('php://input');
    $payload = $_POST;
    if (is_string($rawInput) && trim($rawInput) !== '') {
        $decoded = json_decode($rawInput, true);
        if (is_array($decoded)) {
            $payload = array_merge($payload, $decoded);
        }
    }

    $action = strtolower(trim((string) ($payload['action'] ?? 'save')));

    // ------------------------------------------------------------------
    // A. Generate New Landing Page with AI & Auto-Save
    // ------------------------------------------------------------------
    if ($action === 'generate') {
        $title      = trim((string) ($payload['title'] ?? ''));
        $prompt     = trim((string) ($payload['prompt'] ?? ''));
        $audience   = trim((string) ($payload['audience'] ?? ''));
        $ctaText    = trim((string) ($payload['cta_text'] ?? 'Get Started'));
        $brandName  = trim((string) ($payload['brand_name'] ?? (defined('SITE_NAME') ? SITE_NAME : 'Our Brand')));
        $themeId    = lpbDecodeId($payload['theme_id'] ?? 0);
        $webFormUid = trim((string) ($payload['web_form_uid'] ?? ''));
        $sections   = is_array($payload['sections'] ?? null) ? $payload['sections'] : [];

        if ($title === '' && $prompt === '') {
            lpbJson(['status' => 'error', 'message' => 'Please enter a page title or describe the landing page you want to generate.'], 422);
        }
        if ($title === '') {
            $title = mb_substr($prompt, 0, 60);
        }
        if ($prompt === '') {
            $prompt = "Create a high-converting landing page for {$title}.";
        }

        $themeTokens = iswLandingPageParseTokens($payload['tokens'] ?? []);
        $themeStylePrompt = 'Use the active primary brand color (' . $themeTokens['primary_color'] . ') for all CTA buttons, links, and primary highlights.';
        if ($themeId > 0) {
            $tRes = @mysqli_query($connection, "SELECT * FROM `{$themeTable}` WHERE lpt_id = {$themeId} AND (lpt_site_id = {$siteId} OR lpt_is_system = 1) LIMIT 1");
            if ($tRes && ($tRow = mysqli_fetch_assoc($tRes))) {
                $themeStylePrompt = (string) ($tRow['lpt_style_prompt'] ?? '');
                $baseTokens = iswLandingPageParseTokens($tRow['lpt_tokens_json'] ?? '');
                if (!empty($payload['tokens']) && is_array($payload['tokens'])) {
                    $themeTokens = array_merge($baseTokens, $payload['tokens']);
                } else {
                    $themeTokens = $baseTokens;
                }
            }
        }

        $gen = iswGenerateLandingPageWithAI($connection, $siteId, [
            'mode'         => 'generate',
            'title'        => $title,
            'prompt'       => $prompt,
            'audience'     => $audience,
            'cta_text'     => $ctaText,
            'brand_name'   => $brandName,
            'sections'     => $sections,
            'tokens'       => $themeTokens,
            'style_prompt' => $themeStylePrompt,
            'web_form_uid' => $webFormUid,
        ]);

        if (empty($gen['ok'])) {
            lpbJson([
                'status'       => 'error',
                'message'      => $gen['error'] ?? 'Unable to generate your landing page right now.',
                'show_key_cta' => !empty($gen['show_key_cta']),
                'key_source'   => (string) ($gen['source'] ?? 'default'),
            ], 502);
        }

        $d = $gen['data'];
        $slug = lpbUniqueSlug($connection, $pageTable, $siteId, (string) ($payload['slug'] ?? ($d['suggested_slug'] ?? $title)));
        $history = [[
            'role'       => 'generate',
            'prompt'     => $prompt,
            'model'      => $gen['model'],
            'created_at' => date('Y-m-d H:i:s'),
        ]];

        $escTitle   = mysqli_real_escape_string($connection, $title);
        $escSlug    = mysqli_real_escape_string($connection, $slug);
        $escPrompt  = mysqli_real_escape_string($connection, $prompt);
        $escHist    = mysqli_real_escape_string($connection, json_encode($history, JSON_UNESCAPED_UNICODE));
        $escMetaT   = mysqli_real_escape_string($connection, $d['meta_title']);
        $escMetaD   = mysqli_real_escape_string($connection, $d['meta_description']);
        $escHtml    = mysqli_real_escape_string($connection, $d['html']);
        $escCss     = mysqli_real_escape_string($connection, $d['css']);
        $escJs      = mysqli_real_escape_string($connection, $d['js']);
        $escTokens  = mysqli_real_escape_string($connection, json_encode($d['theme_tokens'], JSON_UNESCAPED_UNICODE));
        $escFormUid = mysqli_real_escape_string($connection, $webFormUid);
        $escModel   = mysqli_real_escape_string($connection, (string) $gen['model']);

        $insSql = "INSERT INTO `{$pageTable}`
            (lp_site_id, lp_user_id, lp_theme_id, lp_title, lp_slug, lp_prompt, lp_refine_history_json,
             lp_meta_title, lp_meta_description, lp_html, lp_css, lp_js, lp_theme_snapshot_json,
             lp_web_form_uid, lp_ai_model, lp_status)
            VALUES
            ({$siteId}, {$userId}, {$themeId}, '{$escTitle}', '{$escSlug}', '{$escPrompt}', '{$escHist}',
             '{$escMetaT}', '{$escMetaD}', '{$escHtml}', '{$escCss}', '{$escJs}', '{$escTokens}',
             '{$escFormUid}', '{$escModel}', 'draft')";

        if (!@mysqli_query($connection, $insSql)) {
            lpbJson(['status' => 'error', 'message' => 'Generated page could not be saved to database.'], 500);
        }

        $newId = (int) mysqli_insert_id($connection);
        $savedRow = lpbFetchPageById($connection, $pageTable, $themeTable, $siteId, $newId);

        lpbJson([
            'status'  => 'success',
            'message' => 'Landing page generated and saved successfully.',
            'data'    => lpbFormatPageRow($savedRow, $origin, true),
        ]);
    }

    // ------------------------------------------------------------------
    // B. Refine Existing Landing Page with AI Follow-Up Instruction
    // ------------------------------------------------------------------
    if ($action === 'refine') {
        $pageId       = lpbDecodeId($payload['id'] ?? 0);
        $refinePrompt = trim((string) ($payload['refine_prompt'] ?? ''));

        if ($pageId <= 0 || $refinePrompt === '') {
            lpbJson(['status' => 'error', 'message' => 'Page ID and refinement instruction are required.'], 422);
        }

        $existing = lpbFetchPageById($connection, $pageTable, $themeTable, $siteId, $pageId);
        if (!$existing) {
            lpbJson(['status' => 'error', 'message' => 'Landing page not found.'], 404);
        }

        $currentTokens = iswLandingPageParseTokens($payload['tokens'] ?? ($existing['lp_theme_snapshot_json'] ?? ''));
        $stylePrompt = '';
        if ((int) $existing['lp_theme_id'] > 0) {
            $tRes = @mysqli_query($connection, "SELECT lpt_style_prompt FROM `{$themeTable}` WHERE lpt_id = " . (int) $existing['lp_theme_id'] . " LIMIT 1");
            if ($tRes && ($tr = mysqli_fetch_assoc($tRes))) {
                $stylePrompt = (string) ($tr['lpt_style_prompt'] ?? '');
            }
        }

        $gen = iswGenerateLandingPageWithAI($connection, $siteId, [
            'mode'          => 'refine',
            'title'         => (string) $existing['lp_title'],
            'brand_name'    => (defined('SITE_NAME') ? SITE_NAME : 'Our Brand'),
            'tokens'        => $currentTokens,
            'style_prompt'  => $stylePrompt,
            'web_form_uid'  => (string) $existing['lp_web_form_uid'],
            'existing_html' => (string) $existing['lp_html'],
            'existing_css'  => (string) $existing['lp_css'],
            'existing_js'   => (string) $existing['lp_js'],
            'refine_prompt' => $refinePrompt,
        ]);

        if (empty($gen['ok'])) {
            lpbJson([
                'status'       => 'error',
                'message'      => $gen['error'] ?? 'Unable to refine your landing page right now.',
                'show_key_cta' => !empty($gen['show_key_cta']),
                'key_source'   => (string) ($gen['source'] ?? 'default'),
            ], 502);
        }

        $d = $gen['data'];
        $history = json_decode((string) ($existing['lp_refine_history_json'] ?? '[]'), true);
        if (!is_array($history)) {
            $history = [];
        }
        $history[] = [
            'role'       => 'refine',
            'prompt'     => $refinePrompt,
            'model'      => $gen['model'],
            'created_at' => date('Y-m-d H:i:s'),
        ];

        $escHtml   = mysqli_real_escape_string($connection, $d['html']);
        $escCss    = mysqli_real_escape_string($connection, $d['css']);
        $escJs     = mysqli_real_escape_string($connection, $d['js']);
        $escMetaT  = mysqli_real_escape_string($connection, $d['meta_title'] ?: $existing['lp_meta_title']);
        $escMetaD  = mysqli_real_escape_string($connection, $d['meta_description'] ?: $existing['lp_meta_description']);
        $escTokens = mysqli_real_escape_string($connection, json_encode($d['theme_tokens'], JSON_UNESCAPED_UNICODE));
        $escHist   = mysqli_real_escape_string($connection, json_encode($history, JSON_UNESCAPED_UNICODE));
        $escModel  = mysqli_real_escape_string($connection, (string) $gen['model']);

        $updSql = "UPDATE `{$pageTable}` SET
            lp_html = '{$escHtml}',
            lp_css = '{$escCss}',
            lp_js = '{$escJs}',
            lp_meta_title = '{$escMetaT}',
            lp_meta_description = '{$escMetaD}',
            lp_theme_snapshot_json = '{$escTokens}',
            lp_refine_history_json = '{$escHist}',
            lp_ai_model = '{$escModel}'
            WHERE lp_id = {$pageId} AND lp_site_id = {$siteId}";

        if (!@mysqli_query($connection, $updSql)) {
            lpbJson(['status' => 'error', 'message' => 'Unable to save refined landing page.'], 500);
        }

        $savedRow = lpbFetchPageById($connection, $pageTable, $themeTable, $siteId, $pageId);
        lpbJson([
            'status'  => 'success',
            'message' => 'Landing page updated with AI refinement.',
            'data'    => lpbFormatPageRow($savedRow, $origin, true),
        ]);
    }

    // ------------------------------------------------------------------
    // C. Save Manual Edits / Publish Toggle
    // ------------------------------------------------------------------
    if ($action === 'save') {
        $pageId     = lpbDecodeId($payload['id'] ?? 0);
        $title      = trim((string) ($payload['title'] ?? ''));
        $slugInput  = trim((string) ($payload['slug'] ?? ''));
        $metaTitle  = trim((string) ($payload['meta_title'] ?? ''));
        $metaDesc   = trim((string) ($payload['meta_description'] ?? ''));
        $html       = (string) ($payload['html'] ?? '');
        $css        = (string) ($payload['css'] ?? '');
        $js         = (string) ($payload['js'] ?? '');
        $themeId    = lpbDecodeId($payload['theme_id'] ?? 0);
        $webFormUid = trim((string) ($payload['web_form_uid'] ?? ''));
        $status     = (strtolower(trim((string) ($payload['status'] ?? 'draft'))) === 'published') ? 'published' : 'draft';
        $tokens     = iswLandingPageParseTokens($payload['theme_tokens'] ?? ($payload['tokens'] ?? []));

        if ($title === '') {
            lpbJson(['status' => 'error', 'message' => 'Page title is required.'], 422);
        }

        $slug = lpbUniqueSlug($connection, $pageTable, $siteId, $slugInput !== '' ? $slugInput : $title, $pageId);
        if ($metaTitle === '') {
            $metaTitle = $title;
        }

        $escTitle   = mysqli_real_escape_string($connection, $title);
        $escSlug    = mysqli_real_escape_string($connection, $slug);
        $escMetaT   = mysqli_real_escape_string($connection, $metaTitle);
        $escMetaD   = mysqli_real_escape_string($connection, $metaDesc);
        $escHtml    = mysqli_real_escape_string($connection, $html);
        $escCss     = mysqli_real_escape_string($connection, $css);
        $escJs      = mysqli_real_escape_string($connection, $js);
        $escTokens  = mysqli_real_escape_string($connection, json_encode($tokens, JSON_UNESCAPED_UNICODE));
        $escFormUid = mysqli_real_escape_string($connection, $webFormUid);
        $escStatus  = mysqli_real_escape_string($connection, $status);

        if ($pageId > 0) {
            $existing = lpbFetchPageById($connection, $pageTable, $themeTable, $siteId, $pageId);
            if (!$existing) {
                lpbJson(['status' => 'error', 'message' => 'Landing page not found.'], 404);
            }
            $sql = "UPDATE `{$pageTable}` SET
                lp_theme_id = {$themeId},
                lp_title = '{$escTitle}',
                lp_slug = '{$escSlug}',
                lp_meta_title = '{$escMetaT}',
                lp_meta_description = '{$escMetaD}',
                lp_html = '{$escHtml}',
                lp_css = '{$escCss}',
                lp_js = '{$escJs}',
                lp_theme_snapshot_json = '{$escTokens}',
                lp_web_form_uid = '{$escFormUid}',
                lp_status = '{$escStatus}'
                WHERE lp_id = {$pageId} AND lp_site_id = {$siteId}";
            if (!@mysqli_query($connection, $sql)) {
                lpbJson(['status' => 'error', 'message' => 'Database error saving landing page.'], 500);
            }
        } else {
            $sql = "INSERT INTO `{$pageTable}`
                (lp_site_id, lp_user_id, lp_theme_id, lp_title, lp_slug, lp_meta_title, lp_meta_description,
                 lp_html, lp_css, lp_js, lp_theme_snapshot_json, lp_web_form_uid, lp_status)
                VALUES
                ({$siteId}, {$userId}, {$themeId}, '{$escTitle}', '{$escSlug}', '{$escMetaT}', '{$escMetaD}',
                 '{$escHtml}', '{$escCss}', '{$escJs}', '{$escTokens}', '{$escFormUid}', '{$escStatus}')";
            if (!@mysqli_query($connection, $sql)) {
                lpbJson(['status' => 'error', 'message' => 'Database error creating landing page.'], 500);
            }
            $pageId = (int) mysqli_insert_id($connection);
        }

        $savedRow = lpbFetchPageById($connection, $pageTable, $themeTable, $siteId, $pageId);
        lpbJson([
            'status'  => 'success',
            'message' => $status === 'published' ? 'Landing page saved and published.' : 'Landing page saved as draft.',
            'data'    => lpbFormatPageRow($savedRow, $origin, true),
        ]);
    }

    // ------------------------------------------------------------------
    // D. Publish / Unpublish Quick Toggle
    // ------------------------------------------------------------------
    if ($action === 'set_status') {
        $pageId = lpbDecodeId($payload['id'] ?? 0);
        $status = (strtolower(trim((string) ($payload['status'] ?? 'draft'))) === 'published') ? 'published' : 'draft';
        if ($pageId <= 0) {
            lpbJson(['status' => 'error', 'message' => 'Invalid landing page ID.'], 422);
        }
        $escStatus = mysqli_real_escape_string($connection, $status);
        $ok = @mysqli_query($connection, "UPDATE `{$pageTable}` SET lp_status = '{$escStatus}' WHERE lp_id = {$pageId} AND lp_site_id = {$siteId}");
        if (!$ok || mysqli_affected_rows($connection) < 0) {
            lpbJson(['status' => 'error', 'message' => 'Failed to update page status.'], 500);
        }
        $savedRow = lpbFetchPageById($connection, $pageTable, $themeTable, $siteId, $pageId);
        if (!$savedRow) {
            lpbJson(['status' => 'error', 'message' => 'Landing page not found.'], 404);
        }
        lpbJson([
            'status'  => 'success',
            'message' => $status === 'published' ? 'Landing page is now live!' : 'Landing page moved to draft.',
            'data'    => lpbFormatPageRow($savedRow, $origin, true),
        ]);
    }

    // ------------------------------------------------------------------
    // E. Duplicate Landing Page
    // ------------------------------------------------------------------
    if ($action === 'duplicate') {
        $pageId = lpbDecodeId($payload['id'] ?? 0);
        if ($pageId <= 0) {
            lpbJson(['status' => 'error', 'message' => 'Invalid landing page ID.'], 422);
        }
        $existing = lpbFetchPageById($connection, $pageTable, $themeTable, $siteId, $pageId);
        if (!$existing) {
            lpbJson(['status' => 'error', 'message' => 'Landing page not found.'], 404);
        }
        $newTitle = $existing['lp_title'] . ' (Copy)';
        $newSlug  = lpbUniqueSlug($connection, $pageTable, $siteId, $existing['lp_slug'] . '-copy');
        $escTitle  = mysqli_real_escape_string($connection, $newTitle);
        $escSlug   = mysqli_real_escape_string($connection, $newSlug);
        $escPrompt = mysqli_real_escape_string($connection, (string) $existing['lp_prompt']);
        $escMetaT  = mysqli_real_escape_string($connection, (string) $existing['lp_meta_title']);
        $escMetaD  = mysqli_real_escape_string($connection, (string) $existing['lp_meta_description']);
        $escHtml   = mysqli_real_escape_string($connection, (string) $existing['lp_html']);
        $escCss    = mysqli_real_escape_string($connection, (string) $existing['lp_css']);
        $escJs     = mysqli_real_escape_string($connection, (string) $existing['lp_js']);
        $escTokens = mysqli_real_escape_string($connection, (string) $existing['lp_theme_snapshot_json']);
        $escForm   = mysqli_real_escape_string($connection, (string) $existing['lp_web_form_uid']);
        $escModel  = mysqli_real_escape_string($connection, (string) $existing['lp_ai_model']);
        $tId       = (int) $existing['lp_theme_id'];

        $insSql = "INSERT INTO `{$pageTable}`
            (lp_site_id, lp_user_id, lp_theme_id, lp_title, lp_slug, lp_prompt, lp_meta_title, lp_meta_description,
             lp_html, lp_css, lp_js, lp_theme_snapshot_json, lp_web_form_uid, lp_ai_model, lp_status)
            VALUES
            ({$siteId}, {$userId}, {$tId}, '{$escTitle}', '{$escSlug}', '{$escPrompt}', '{$escMetaT}', '{$escMetaD}',
             '{$escHtml}', '{$escCss}', '{$escJs}', '{$escTokens}', '{$escForm}', '{$escModel}', 'draft')";

        if (!@mysqli_query($connection, $insSql)) {
            lpbJson(['status' => 'error', 'message' => 'Failed to duplicate landing page.'], 500);
        }
        $newId = (int) mysqli_insert_id($connection);
        $savedRow = lpbFetchPageById($connection, $pageTable, $themeTable, $siteId, $newId);
        lpbJson([
            'status'  => 'success',
            'message' => 'Landing page duplicated as draft.',
            'data'    => lpbFormatPageRow($savedRow, $origin, true),
        ]);
    }

    // ------------------------------------------------------------------
    // F. Delete Landing Page
    // ------------------------------------------------------------------
    if ($action === 'delete') {
        $pageId = lpbDecodeId($payload['id'] ?? 0);
        if ($pageId <= 0) {
            lpbJson(['status' => 'error', 'message' => 'Invalid landing page ID.'], 422);
        }
        $ok = @mysqli_query($connection, "DELETE FROM `{$pageTable}` WHERE lp_id = {$pageId} AND lp_site_id = {$siteId}");
        if (!$ok || mysqli_affected_rows($connection) === 0) {
            lpbJson(['status' => 'error', 'message' => 'Landing page not found or could not be deleted.'], 404);
        }
        lpbJson(['status' => 'success', 'message' => 'Landing page deleted.']);
    }

    // ------------------------------------------------------------------
    // G. Save Reusable Custom Theme (Create / Update)
    // ------------------------------------------------------------------
    if ($action === 'save_theme') {
        $themeId     = lpbDecodeId($payload['id'] ?? ($payload['theme_id'] ?? 0));
        $name        = trim((string) ($payload['name'] ?? ''));
        $category    = trim((string) ($payload['category'] ?? 'custom'));
        $description = trim((string) ($payload['description'] ?? ''));
        $stylePrompt = trim((string) ($payload['style_prompt'] ?? ''));
        $tokens      = iswLandingPageParseTokens($payload['tokens'] ?? []);

        if ($name === '') {
            lpbJson(['status' => 'error', 'message' => 'Theme name is required.'], 422);
        }

        $slug = iswLandingPageSlugify($name, 'theme');
        $escName = mysqli_real_escape_string($connection, $name);
        $escSlug = mysqli_real_escape_string($connection, $slug);
        $escCat  = mysqli_real_escape_string($connection, $category !== '' ? $category : 'custom');
        $escDesc = mysqli_real_escape_string($connection, $description);
        $escTok  = mysqli_real_escape_string($connection, json_encode($tokens, JSON_UNESCAPED_UNICODE));
        $escSp   = mysqli_real_escape_string($connection, $stylePrompt);

        if ($themeId > 0) {
            // Only tenant custom themes may be overwritten directly
            $chk = @mysqli_query($connection, "SELECT lpt_id FROM `{$themeTable}` WHERE lpt_id = {$themeId} AND lpt_site_id = {$siteId} AND lpt_is_system = 0 LIMIT 1");
            if ($chk && mysqli_num_rows($chk) > 0) {
                $sql = "UPDATE `{$themeTable}` SET
                    lpt_name = '{$escName}',
                    lpt_slug = '{$escSlug}',
                    lpt_category = '{$escCat}',
                    lpt_description = '{$escDesc}',
                    lpt_tokens_json = '{$escTok}',
                    lpt_style_prompt = '{$escSp}'
                    WHERE lpt_id = {$themeId} AND lpt_site_id = {$siteId} AND lpt_is_system = 0";
                if (!@mysqli_query($connection, $sql)) {
                    lpbJson(['status' => 'error', 'message' => 'Unable to update custom theme.'], 500);
                }
                lpbJson([
                    'status'  => 'success',
                    'message' => 'Custom theme updated.',
                    'data'    => ['id' => $themeId, 'themes' => iswLandingPageListThemes($connection, $siteId)],
                ]);
            }
        }

        $ins = "INSERT INTO `{$themeTable}`
            (lpt_site_id, lpt_name, lpt_slug, lpt_category, lpt_description, lpt_tokens_json, lpt_style_prompt, lpt_is_system, lpt_status)
            VALUES
            ({$siteId}, '{$escName}', '{$escSlug}', '{$escCat}', '{$escDesc}', '{$escTok}', '{$escSp}', 0, 1)";
        if (!@mysqli_query($connection, $ins)) {
            lpbJson(['status' => 'error', 'message' => 'Unable to save custom theme.'], 500);
        }
        $newThemeId = (int) mysqli_insert_id($connection);
        lpbJson([
            'status'  => 'success',
            'message' => 'Custom theme saved to your library.',
            'data'    => ['id' => $newThemeId, 'themes' => iswLandingPageListThemes($connection, $siteId)],
        ]);
    }

    // ------------------------------------------------------------------
    // H. Delete Custom Theme
    // ------------------------------------------------------------------
    if ($action === 'delete_theme') {
        $themeId = lpbDecodeId($payload['id'] ?? ($payload['theme_id'] ?? 0));
        if ($themeId <= 0) {
            lpbJson(['status' => 'error', 'message' => 'Invalid theme ID.'], 422);
        }
        $ok = @mysqli_query($connection, "DELETE FROM `{$themeTable}` WHERE lpt_id = {$themeId} AND lpt_site_id = {$siteId} AND lpt_is_system = 0");
        if (!$ok || mysqli_affected_rows($connection) === 0) {
            lpbJson(['status' => 'error', 'message' => 'Custom theme not found or cannot delete system themes.'], 404);
        }
        lpbJson([
            'status'  => 'success',
            'message' => 'Custom theme deleted.',
            'data'    => ['themes' => iswLandingPageListThemes($connection, $siteId)],
        ]);
    }

    lpbJson(['status' => 'error', 'message' => 'Unsupported action.'], 400);
}

lpbJson(['status' => 'error', 'message' => 'Method not allowed.'], 405);
