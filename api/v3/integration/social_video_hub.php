<?php

/**
 * V3 Social Video Hub Plugin REST API (Reference: templates/social_proof)
 * Endpoint: GET / POST /api/v3/integration/social_video_hub/
 */

header("Content-Type: application/json; charset=utf-8");

if (!isset($connection)) {
    $docRoot = !empty($_SERVER['DOCUMENT_ROOT']) ? $_SERVER['DOCUMENT_ROOT'] : dirname(__DIR__, 3);
    if (file_exists($docRoot . '/lib/configuration/index.php')) {
        require_once $docRoot . '/lib/configuration/index.php';
    }
}

if (!defined('LOGIN_CHECK')) {
    $docRoot = !empty($_SERVER['DOCUMENT_ROOT']) ? $_SERVER['DOCUMENT_ROOT'] : dirname(__DIR__, 3);
    define('LOGIN_CHECK', $docRoot . '/lib/session/index.php');
}
if (file_exists(LOGIN_CHECK)) {
    require_once LOGIN_CHECK;
}

$tblPrefix = defined('TABLE_PREFIX') ? TABLE_PREFIX : 'isw_';
$siteId    = defined('SITE_ID') ? (int)SITE_ID : (int)($_SESSION['site_id'] ?? 0);
$userId    = defined('USER_ID') ? (int)USER_ID : (int)($_SESSION['user_id'] ?? 0);

if ($siteId <= 0 && !empty($_SERVER['HTTP_HOST']) && isset($connection)) {
    $hostEsc = mysqli_real_escape_string($connection, strtolower(trim((string)$_SERVER['HTTP_HOST'])));
    $sQ = mysqli_query($connection, "SELECT site_id FROM {$tblPrefix}site WHERE LOWER(site_domain) = '{$hostEsc}' OR LOWER(site_url) = '{$hostEsc}' LIMIT 1");
    if ($sQ && ($sR = mysqli_fetch_assoc($sQ))) {
        $siteId = (int)$sR['site_id'];
    }
}

if ($siteId <= 0) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Invalid site context.', 'data' => null]);
    exit;
}

function svhJson($payload, $code = 200)
{
    http_response_code($code);
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function svhDecodeId($raw)
{
    $s = trim((string)$raw);
    if ($s === '') return 0;
    if (ctype_digit($s)) return (int)$s;
    $d = base64_decode($s, true);
    return ($d !== false && ctype_digit(trim($d))) ? (int)trim($d) : 0;
}

function svhSlugify($txt)
{
    $slug = strtolower(trim((string)$txt));
    $slug = preg_replace('/[^a-z0-9]+/i', '-', $slug);
    $slug = trim((string)$slug, '-');
    return $slug !== '' ? $slug : ('video-' . time());
}

function svhUploadThumb($fieldName, $siteId)
{
    if (empty($_FILES[$fieldName]) || ($_FILES[$fieldName]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return '';
    }
    $tmp = $_FILES[$fieldName]['tmp_name'];
    $orig = $_FILES[$fieldName]['name'] ?? '';
    $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    if (!in_array($ext, $allowed, true) || @getimagesize($tmp) === false) {
        return '';
    }
    $rootDir = defined('ROOT') ? ROOT : dirname(__DIR__, 3);
    $relDir = '/upload/' . (int)$siteId . '/social_videos/' . date('Y/m');
    $absDir = $rootDir . $relDir;
    if (!is_dir($absDir)) {
        @mkdir($absDir, 0755, true);
    }
    $name = 'svh_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    if (@move_uploaded_file($tmp, $absDir . '/' . $name)) {
        return $relDir . '/' . $name;
    }
    return '';
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'POST') {
    $input = $_POST;
    $raw = file_get_contents('php://input');
    if ($raw !== false && trim($raw) !== '') {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            $input = array_merge($decoded, $input);
        }
    }

    $action = strtolower(trim((string)($input['action'] ?? 'save')));

    if ($action === 'status') {
        $spId = svhDecodeId($input['id'] ?? 0);
        $newStatus = isset($input['status']) && (int)$input['status'] === 1 ? 1 : 0;
        $linkStatus = ($newStatus === 1) ? 200 : 0;
        if ($spId <= 0) {
            svhJson(['status' => 'error', 'message' => 'Invalid video ID.'], 422);
        }
        mysqli_begin_transaction($connection);
        $ok1 = mysqli_query($connection, "UPDATE {$tblPrefix}social_proof SET sp_status = {$newStatus} WHERE sp_id = {$spId} AND sp_site_id = {$siteId}");
        $ok2 = mysqli_query($connection, "UPDATE {$tblPrefix}link SET link_status = {$linkStatus} WHERE link_relation_id = {$spId} AND link_type = 'social_proof' AND link_site_id = {$siteId}");
        if ($ok1 && $ok2) {
            mysqli_commit($connection);
            svhJson(['status' => 200, 'message' => ($newStatus === 1 ? 'Video reel published.' : 'Moved to draft.')]);
        }
        mysqli_rollback($connection);
        svhJson(['status' => 'error', 'message' => 'Unable to update status.'], 500);
    }

    if ($action === 'delete') {
        $spId = svhDecodeId($input['id'] ?? 0);
        if ($spId <= 0) {
            svhJson(['status' => 'error', 'message' => 'Invalid video ID.'], 422);
        }
        mysqli_begin_transaction($connection);
        try {
            $lnkQ = mysqli_query($connection, "SELECT link_id FROM {$tblPrefix}link WHERE link_relation_id = {$spId} AND link_type = 'social_proof' AND link_site_id = {$siteId}");
            if ($lnkQ) {
                while ($lR = mysqli_fetch_assoc($lnkQ)) {
                    $lId = (int)$lR['link_id'];
                    mysqli_query($connection, "DELETE FROM {$tblPrefix}meta WHERE meta_relation_id = {$lId} AND meta_site_id = {$siteId}");
                }
            }
            mysqli_query($connection, "DELETE FROM {$tblPrefix}link WHERE link_relation_id = {$spId} AND link_type = 'social_proof' AND link_site_id = {$siteId}");
            mysqli_query($connection, "DELETE FROM {$tblPrefix}social_proof WHERE sp_id = {$spId} AND sp_site_id = {$siteId}");
            mysqli_commit($connection);
            svhJson(['status' => 200, 'message' => 'Video reel deleted.']);
        } catch (Throwable $e) {
            mysqli_rollback($connection);
            svhJson(['status' => 'error', 'message' => 'Unable to delete video reel.'], 500);
        }
    }

    // Save / Update Social Video Reel
    $spId       = svhDecodeId($input['id'] ?? 0);
    $title      = trim((string)($input['title'] ?? ''));
    $videoUrl   = trim((string)($input['video_url'] ?? ''));
    $desc       = trim((string)($input['description'] ?? ''));
    $categoryId = isset($input['category_id']) ? max(0, (int)$input['category_id']) : 0;
    $refId      = isset($input['ref_id']) ? max(0, (int)$input['ref_id']) : 0;
    $refType    = trim((string)($input['ref_type'] ?? 'event')) ?: 'event';
    $status     = isset($input['status']) ? ((int)$input['status'] === 1 ? 1 : 0) : 1;
    $removeThumb = !empty($input['remove_image']);
    $uploadedThumb = svhUploadThumb('image', $siteId);
    $existingThumb = $removeThumb ? '' : trim((string)($input['existing_image'] ?? ''));
    $finalImg   = $uploadedThumb !== '' ? $uploadedThumb : $existingThumb;

    if ($title === '' || $videoUrl === '') {
        svhJson(['status' => 'error', 'message' => 'Title and Video URL are required.'], 422);
    }

    $titleEsc    = mysqli_real_escape_string($connection, $title);
    $videoEsc    = mysqli_real_escape_string($connection, $videoUrl);
    $descEsc     = mysqli_real_escape_string($connection, $desc);
    $imgEsc      = mysqli_real_escape_string($connection, $finalImg);
    $refTypeEsc  = mysqli_real_escape_string($connection, $refType);
    $linkStatus  = ($status === 1) ? 200 : 0;
    $slugPath    = '/social-video/' . svhSlugify($title) . '/';
    $slugEsc     = mysqli_real_escape_string($connection, $slugPath);

    mysqli_begin_transaction($connection);
    try {
        if ($spId > 0) {
            $chk = mysqli_query($connection, "SELECT sp_id, sp_image FROM {$tblPrefix}social_proof WHERE sp_id = {$spId} AND sp_site_id = {$siteId} LIMIT 1");
            if (!$chk || mysqli_num_rows($chk) === 0) {
                mysqli_rollback($connection);
                svhJson(['status' => 'error', 'message' => 'Video reel not found.'], 404);
            }
            $prev = mysqli_fetch_assoc($chk);
            if (!$removeThumb && $imgEsc === '') {
                $imgEsc = mysqli_real_escape_string($connection, (string)$prev['sp_image']);
            }
            mysqli_query($connection, "
                UPDATE {$tblPrefix}social_proof SET
                    sp_title = '{$titleEsc}',
                    sp_description = '{$descEsc}',
                    sp_video_url = '{$videoEsc}',
                    sp_image = '{$imgEsc}',
                    sp_thumbnail = '{$imgEsc}',
                    sp_category = {$categoryId},
                    sp_ref_id = {$refId},
                    sp_ref_type = '{$refTypeEsc}',
                    sp_status = {$status}
                WHERE sp_id = {$spId} AND sp_site_id = {$siteId}
            ");
            mysqli_query($connection, "UPDATE {$tblPrefix}link SET link_status = {$linkStatus}, link_modified = NOW() WHERE link_relation_id = {$spId} AND link_type = 'social_proof' AND link_site_id = {$siteId}");
        } else {
            $okIns = mysqli_query($connection, "
                INSERT INTO {$tblPrefix}social_proof
                (sp_parent_id, sp_site_id, sp_owner_id, sp_image, sp_thumbnail, sp_title, sp_description, sp_video_url, sp_ref_id, sp_ref_type, sp_category, sp_type, sp_status)
                VALUES (0, {$siteId}, {$userId}, '{$imgEsc}', '{$imgEsc}', '{$titleEsc}', '{$descEsc}', '{$videoEsc}', {$refId}, '{$refTypeEsc}', {$categoryId}, 'social_proof', {$status})
            ");
            if (!$okIns) {
                throw new Exception('Insert failed');
            }
            $spId = (int)mysqli_insert_id($connection);
            $slugCheck = mysqli_query($connection, "SELECT link_id FROM {$tblPrefix}link WHERE link_url = '{$slugEsc}' AND link_site_id = {$siteId} LIMIT 1");
            if ($slugCheck && mysqli_num_rows($slugCheck) > 0) {
                $slugPath = '/social-video/' . svhSlugify($title) . '-' . $spId . '/';
                $slugEsc = mysqli_real_escape_string($connection, $slugPath);
            }
            mysqli_query($connection, "
                INSERT INTO {$tblPrefix}link (link_url, link_relation_id, link_status, link_type, link_owner_id, link_site_id, link_creation, link_published)
                VALUES ('{$slugEsc}', {$spId}, {$linkStatus}, 'social_proof', {$userId}, {$siteId}, NOW(), NOW())
            ");
            $linkId = (int)mysqli_insert_id($connection);
            if ($linkId > 0) {
                mysqli_query($connection, "
                    INSERT INTO {$tblPrefix}meta (meta_relation_id, meta_site_id, meta_title, meta_type, meta_description, meta_robots)
                    VALUES ({$linkId}, {$siteId}, '{$titleEsc}', 'social_proof', '{$descEsc}', 'index, follow')
                ");
            }
        }
        mysqli_commit($connection);
        svhJson(['status' => 200, 'message' => 'Social Video Reel saved.', 'data' => ['id' => base64_encode((string)$spId)]]);
    } catch (Throwable $e) {
        mysqli_rollback($connection);
        svhJson(['status' => 'error', 'message' => 'Unable to save video reel.'], 500);
    }
}

// GET: Plugin status + videos list + categories + linkable events
$isActive = false;
$cfgQ = mysqli_query($connection, "SELECT site_configuration_value FROM {$tblPrefix}site_configuration WHERE site_configuration_site_id = {$siteId} AND site_configuration_key = 'enable_social_video_hub' AND site_configuration_status = 1 LIMIT 1");
if ($cfgQ && ($cfgR = mysqli_fetch_assoc($cfgQ))) {
    $isActive = ($cfgR['site_configuration_value'] === '1');
}

$statusFilter = strtolower(trim((string)($_GET['status'] ?? 'all')));
$search       = trim((string)($_GET['search'] ?? ''));

$where = ["sp.sp_site_id = {$siteId}"];
if ($statusFilter === 'published' || $statusFilter === '1') {
    $where[] = "sp.sp_status = 1";
} elseif ($statusFilter === 'draft' || $statusFilter === '0') {
    $where[] = "sp.sp_status = 0";
}
if ($search !== '') {
    $sEsc = mysqli_real_escape_string($connection, $search);
    $where[] = "(sp.sp_title LIKE '%{$sEsc}%' OR sp.sp_video_url LIKE '%{$sEsc}%' OR sp.sp_description LIKE '%{$sEsc}%')";
}
$whereSql = implode(' AND ', $where);

$stats = ['total' => 0, 'published' => 0, 'draft' => 0, 'linked' => 0];
$statQ = mysqli_query($connection, "SELECT COUNT(*) AS tot, SUM(CASE WHEN sp_status = 1 THEN 1 ELSE 0 END) AS pub, SUM(CASE WHEN sp_status = 0 THEN 1 ELSE 0 END) AS drf, SUM(CASE WHEN sp_ref_id > 0 THEN 1 ELSE 0 END) AS lnk FROM {$tblPrefix}social_proof WHERE sp_site_id = {$siteId}");
if ($statQ && ($sRow = mysqli_fetch_assoc($statQ))) {
    $stats = [
        'total'     => (int)($sRow['tot'] ?? 0),
        'published' => (int)($sRow['pub'] ?? 0),
        'draft'     => (int)($sRow['drf'] ?? 0),
        'linked'    => (int)($sRow['lnk'] ?? 0),
    ];
}

$videos = [];
$sql = "
    SELECT
        sp.*,
        COALESCE(cat.category_title, 'General') AS category_title,
        COALESCE(ev.event_title, '') AS linked_event_title,
        COALESCE(l.link_url, '') AS link_url
    FROM {$tblPrefix}social_proof sp
    LEFT JOIN {$tblPrefix}category cat ON cat.category_id = sp.sp_category AND cat.category_site_id = {$siteId}
    LEFT JOIN {$tblPrefix}event ev ON ev.event_id = sp.sp_ref_id AND ev.event_site_id = {$siteId}
    LEFT JOIN {$tblPrefix}link l ON l.link_relation_id = sp.sp_id AND l.link_type = 'social_proof' AND l.link_site_id = {$siteId}
    WHERE {$whereSql}
    ORDER BY sp.sp_id DESC
";
if ($res = mysqli_query($connection, $sql)) {
    while ($row = mysqli_fetch_assoc($res)) {
        $videos[] = [
            'id'                 => base64_encode((string)$row['sp_id']),
            'numeric_id'         => (int)$row['sp_id'],
            'title'              => $row['sp_title'],
            'description'        => (string)$row['sp_description'],
            'video_url'          => (string)$row['sp_video_url'],
            'image'              => (string)($row['sp_thumbnail'] ?: $row['sp_image']),
            'category_id'        => (int)$row['sp_category'],
            'category'           => $row['category_title'],
            'ref_id'             => (int)$row['sp_ref_id'],
            'linked_event_title' => $row['linked_event_title'],
            'status'             => (int)$row['sp_status'],
            'link_url'           => $row['link_url'],
            'created_at'         => $row['sp_time'] ? date('d M Y', strtotime($row['sp_time'])) : '',
        ];
    }
}

$categories = [];
$catRes = mysqli_query($connection, "SELECT category_id, category_title FROM {$tblPrefix}category WHERE category_site_id = {$siteId} AND category_type = 'social_proof' AND category_status = 1 ORDER BY category_title ASC");
if ($catRes) {
    while ($c = mysqli_fetch_assoc($catRes)) {
        $categories[] = ['id' => (int)$c['category_id'], 'title' => $c['category_title']];
    }
}

$events = [];
$evRes = mysqli_query($connection, "SELECT event_id, event_title FROM {$tblPrefix}event WHERE event_site_id = {$siteId} ORDER BY event_id DESC LIMIT 100");
if ($evRes) {
    while ($e = mysqli_fetch_assoc($evRes)) {
        $events[] = ['id' => (int)$e['event_id'], 'title' => $e['event_title']];
    }
}

svhJson([
    'status'  => 200,
    'message' => 'Social Video Hub data loaded.',
    'data'    => [
        'is_active'  => $isActive,
        'stats'      => $stats,
        'videos'     => $videos,
        'categories' => $categories,
        'events'     => $events,
    ],
]);
