<?php

/**
 * V3 Media Library Upload & Recent Listing API
 * Path: /api/v3/media.php
 * Route: /api/v3/media/
 */

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$docRoot = !empty($_SERVER['DOCUMENT_ROOT']) ? rtrim((string) $_SERVER['DOCUMENT_ROOT'], '/') : dirname(__DIR__, 2);
if (!isset($connection)) {
    if (file_exists($docRoot . '/lib/modules/siteStatus.php')) {
        require_once $docRoot . '/lib/modules/siteStatus.php';
    } elseif (file_exists($docRoot . '/config.php')) {
        require_once $docRoot . '/config.php';
        if (file_exists($docRoot . '/lib/modules/connection.php')) {
            require_once $docRoot . '/lib/modules/connection.php';
        }
    }
}
if (!defined('LOGIN_CHECK') && file_exists($docRoot . '/lib/configuration/index.php')) {
    require_once $docRoot . '/lib/configuration/index.php';
}

require_once LOGIN_CHECK;

$tblPrefix  = defined('TABLE_PREFIX') ? (string) TABLE_PREFIX : 'isw_';
$siteId     = defined('SITE_ID') ? (int) SITE_ID : 0;
$userId     = defined('USER_ID') ? (int) USER_ID : 0;
$siteDomain = defined('SITE_DOMAIN') && SITE_DOMAIN !== '' ? (string) SITE_DOMAIN : preg_replace('/:\d+$/', '', (string) ($_SERVER['HTTP_HOST'] ?? 'default'));
$accessType = isset($site_access_type) ? strtolower(trim((string) $site_access_type)) : 'visitor';

$isPrivilegedUser = in_array($accessType, ['administrator', 'admin', 'superadmin', 'operations', 'owner', 'author', 'digital_marketing', 'manager'], true);

function mdApiRespond(int $httpCode, array $payload): void
{
    http_response_code($httpCode);
    echo json_encode($payload, JSON_UNESCAPED_SLASHES);
    exit;
}

if ($siteId <= 0) {
    mdApiRespond(400, ['status' => 'error', 'msg' => 'Invalid website context.']);
}

$mediaTable = $tblPrefix . 'media';
$linkTable  = $tblPrefix . 'link';
$metaTable  = $tblPrefix . 'meta';

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

if ($method === 'GET') {
    $limit  = isset($_GET['limit']) ? max(1, min(500, (int) $_GET['limit'])) : 120;
    $offset = isset($_GET['offset']) ? max(0, (int) $_GET['offset']) : 0;
    $filter = strtolower(trim((string) ($_GET['filter'] ?? 'all')));
    $search = trim((string) ($_GET['search'] ?? ''));

    $imgCond = "(LOWER(COALESCE(media_type, '')) LIKE 'image/%' OR LOWER(COALESCE(media_ext, '')) IN ('png','jpg','jpeg','gif','webp','bmp','svg') OR LOWER(COALESCE(media_url, '')) REGEXP '\\\\.(png|jpe?g|gif|webp|bmp|svg)$')";

    $kpis = ['total' => 0, 'images' => 0, 'documents' => 0];
    $kpiSql = "SELECT COUNT(*) AS total_cnt, COALESCE(SUM(CASE WHEN {$imgCond} THEN 1 ELSE 0 END), 0) AS img_cnt
               FROM `{$mediaTable}`
               WHERE media_site_id = {$siteId} AND media_status = 1";
    $kpiRes = @mysqli_query($connection, $kpiSql);
    if ($kpiRes && ($kr = mysqli_fetch_assoc($kpiRes))) {
        $kpis['total']     = (int) ($kr['total_cnt'] ?? 0);
        $kpis['images']    = (int) ($kr['img_cnt'] ?? 0);
        $kpis['documents'] = max(0, $kpis['total'] - $kpis['images']);
    }

    $where = ["m.media_site_id = {$siteId}", "m.media_status = 1"];
    if ($filter === 'images') {
        $where[] = str_replace(['media_type', 'media_ext', 'media_url'], ['m.media_type', 'm.media_ext', 'm.media_url'], $imgCond);
    } elseif ($filter === 'documents') {
        $where[] = "NOT " . str_replace(['media_type', 'media_ext', 'media_url'], ['m.media_type', 'm.media_ext', 'm.media_url'], $imgCond);
    }

    if ($search !== '') {
        $eSearch = mysqli_real_escape_string($connection, $search);
        $where[] = "(m.media_title LIKE '%{$eSearch}%' OR m.media_type LIKE '%{$eSearch}%' OR m.media_ext LIKE '%{$eSearch}%' OR m.media_url LIKE '%{$eSearch}%')";
    }

    $whereSql = implode(' AND ', $where);

    $totalFiltered = 0;
    $cntRes = @mysqli_query($connection, "SELECT COUNT(*) AS cnt FROM `{$mediaTable}` m WHERE {$whereSql}");
    if ($cntRes && ($cr = mysqli_fetch_assoc($cntRes))) {
        $totalFiltered = (int) ($cr['cnt'] ?? 0);
    }

    $items = [];
    $sql = "SELECT m.media_id, m.media_url, m.media_title, m.media_type, m.media_ext, m.media_status,
                   (SELECT l.link_published FROM `{$linkTable}` l WHERE l.link_relation_id = m.media_id AND l.link_type = 'media' AND l.link_site_id = {$siteId} ORDER BY l.link_published DESC LIMIT 1) AS uploaded_at,
                   (SELECT mt.meta_keyword FROM `{$metaTable}` mt WHERE mt.meta_relation_id = m.media_id AND mt.meta_type = 'media' AND mt.meta_site_id = {$siteId} ORDER BY mt.meta_id DESC LIMIT 1) AS media_alt,
                   (SELECT mt.meta_description FROM `{$metaTable}` mt WHERE mt.meta_relation_id = m.media_id AND mt.meta_type = 'media' AND mt.meta_site_id = {$siteId} ORDER BY mt.meta_id DESC LIMIT 1) AS media_description
            FROM `{$mediaTable}` m
            WHERE {$whereSql}
            ORDER BY m.media_id DESC
            LIMIT {$limit} OFFSET {$offset}";
    $res = @mysqli_query($connection, $sql);
    if ($res) {
        while ($r = mysqli_fetch_assoc($res)) {
            $url    = (string) ($r['media_url'] ?? '');
            $type   = (string) ($r['media_type'] ?? '');
            $ext    = (string) ($r['media_ext'] ?? '');
            $isImg  = (bool) (preg_match('/^image\//i', $type) || preg_match('/\.(jpg|jpeg|png|gif|webp|bmp|svg)$/i', $url));
            $rawTs  = trim((string) ($r['uploaded_at'] ?? ''));
            $niceTs = ($rawTs !== '' && $rawTs !== '0000-00-00 00:00:00' && strtotime($rawTs) !== false)
                ? date('d M Y, h:i A', strtotime($rawTs))
                : '';

            if ($ext === '' && $url !== '') {
                $ext = strtolower((string) pathinfo($url, PATHINFO_EXTENSION));
            }

            $items[] = [
                'id'          => (int) ($r['media_id'] ?? 0),
                'title'       => trim((string) ($r['media_title'] ?? '')) !== '' ? (string) $r['media_title'] : 'Untitled',
                'url'         => $url,
                'type'        => $type !== '' ? $type : ($isImg ? 'image' : 'document'),
                'ext'         => $ext,
                'is_image'    => $isImg,
                'alt'         => (string) ($r['media_alt'] ?? ''),
                'description' => (string) ($r['media_description'] ?? ''),
                'uploaded_at' => $niceTs,
            ];
        }
    }

    mdApiRespond(200, [
        'status' => 200,
        'data'   => [
            'items'          => $items,
            'kpis'           => $kpis,
            'total_filtered' => $totalFiltered,
        ],
    ]);
}

if ($method === 'POST') {
    if (!$isPrivilegedUser) {
        mdApiRespond(403, ['status' => 'error', 'msg' => 'You do not have permission to manage media.']);
    }

    $postPayload = $_POST;
    if (empty($postPayload) && empty($_FILES)) {
        $rawBody = @file_get_contents('php://input');
        if ($rawBody) {
            $decoded = json_decode($rawBody, true);
            if (is_array($decoded)) {
                $postPayload = $decoded;
            }
        }
    }

    $action = strtolower(trim((string) ($postPayload['action'] ?? '')));

    if ($action === 'update') {
        $mediaId     = isset($postPayload['id']) ? (int) $postPayload['id'] : 0;
        $title       = trim((string) ($postPayload['title'] ?? ''));
        $alt         = trim((string) ($postPayload['alt'] ?? ''));
        $description = trim((string) ($postPayload['description'] ?? ''));

        if ($mediaId <= 0) {
            mdApiRespond(400, ['status' => 'error', 'msg' => 'Invalid media ID.']);
        }
        if ($title === '') {
            mdApiRespond(400, ['status' => 'error', 'msg' => 'Title is required.']);
        }

        $existsRes = @mysqli_query($connection, "SELECT media_id FROM `{$mediaTable}` WHERE media_id = {$mediaId} AND media_site_id = {$siteId} LIMIT 1");
        if (!$existsRes || mysqli_num_rows($existsRes) === 0) {
            mdApiRespond(404, ['status' => 'error', 'msg' => 'Media item not found.']);
        }

        $eTitle = mysqli_real_escape_string($connection, $title);
        $eAlt   = mysqli_real_escape_string($connection, $alt);
        $eDesc  = mysqli_real_escape_string($connection, $description);

        if (!@mysqli_query($connection, "UPDATE `{$mediaTable}` SET media_title = '{$eTitle}' WHERE media_id = {$mediaId} AND media_site_id = {$siteId}")) {
            mdApiRespond(500, ['status' => 'error', 'msg' => 'Unable to update media title.']);
        }

        $metaRes = @mysqli_query($connection, "SELECT meta_id FROM `{$metaTable}` WHERE meta_relation_id = {$mediaId} AND meta_site_id = {$siteId} AND meta_type = 'media' ORDER BY meta_id DESC LIMIT 1");
        if ($metaRes && mysqli_num_rows($metaRes) > 0) {
            $mr = mysqli_fetch_assoc($metaRes);
            $metaId = (int) ($mr['meta_id'] ?? 0);
            $okMeta = @mysqli_query(
                $connection,
                "UPDATE `{$metaTable}` SET meta_title = '{$eTitle}', meta_description = '{$eDesc}', meta_keyword = '{$eAlt}' WHERE meta_id = {$metaId} AND meta_site_id = {$siteId}"
            );
        } else {
            $okMeta = @mysqli_query(
                $connection,
                "INSERT INTO `{$metaTable}` (meta_relation_id, meta_site_id, meta_type, meta_title, meta_description, meta_canonical, meta_keyword, meta_robots, meta_geo_position, meta_geo_place_name, meta_geo_region, fb_img, fb_title, fb_desc, tw_img, tw_title, tw_desc)
                 VALUES ({$mediaId}, {$siteId}, 'media', '{$eTitle}', '{$eDesc}', '', '{$eAlt}', '', '', '', '', '', '', '', '', '', '')"
            );
        }

        if (!$okMeta) {
            mdApiRespond(500, ['status' => 'error', 'msg' => 'Unable to save media metadata.']);
        }

        mdApiRespond(200, [
            'status' => 200,
            'msg'    => 'Media details updated successfully.',
            'data'   => [
                'id'          => $mediaId,
                'title'       => $title,
                'alt'         => $alt,
                'description' => $description,
            ],
        ]);
    }

    if ($action === 'delete') {
        $mediaId = isset($postPayload['id']) ? (int) $postPayload['id'] : 0;
        if ($mediaId <= 0) {
            mdApiRespond(400, ['status' => 'error', 'msg' => 'Invalid media ID.']);
        }

        $existsRes = @mysqli_query($connection, "SELECT media_id FROM `{$mediaTable}` WHERE media_id = {$mediaId} AND media_site_id = {$siteId} LIMIT 1");
        if (!$existsRes || mysqli_num_rows($existsRes) === 0) {
            mdApiRespond(404, ['status' => 'error', 'msg' => 'Media item not found.']);
        }

        @mysqli_query($connection, 'START TRANSACTION');
        $okDel = (bool) @mysqli_query($connection, "DELETE FROM `{$mediaTable}` WHERE media_id = {$mediaId} AND media_site_id = {$siteId}");
        @mysqli_query($connection, "DELETE FROM `{$metaTable}` WHERE meta_relation_id = {$mediaId} AND meta_site_id = {$siteId} AND meta_type = 'media'");
        @mysqli_query($connection, "UPDATE `{$linkTable}` SET link_status = 404 WHERE link_relation_id = {$mediaId} AND link_site_id = {$siteId} AND link_type = 'media'");

        if ($okDel) {
            @mysqli_query($connection, 'COMMIT');
            mdApiRespond(200, [
                'status' => 200,
                'msg'    => 'Media deleted successfully.',
                'data'   => ['id' => $mediaId],
            ]);
        }

        @mysqli_query($connection, 'ROLLBACK');
        mdApiRespond(500, ['status' => 'error', 'msg' => 'Unable to delete media item.']);
    }

    if (empty($_FILES['upload']) || (int) ($_FILES['upload']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        mdApiRespond(400, ['status' => 'error', 'msg' => 'Please choose a valid file to upload.']);
    }

    $file = $_FILES['upload'];
    $rawName = (string) ($file['name'] ?? 'upload');
    $ext = strtolower(pathinfo($rawName, PATHINFO_EXTENSION));
    $allowedExt = ['png', 'gif', 'jpg', 'jpeg', 'webp', 'zip', 'doc', 'docx', 'xls', 'xlsx', 'pdf', 'txt', 'csv'];

    if (!in_array($ext, $allowedExt, true)) {
        mdApiRespond(400, ['status' => 'error', 'msg' => 'Unsupported file format. Allowed: PNG, JPG, JPEG, GIF, WEBP, PDF, DOC/X, XLS/X, TXT, CSV, ZIP.']);
    }

    $maxBytes = 300 * 1024 * 1024;
    if ((int) ($file['size'] ?? 0) > $maxBytes) {
        mdApiRespond(400, ['status' => 'error', 'msg' => 'File exceeds maximum 300 MB upload limit.']);
    }

    $rootDir    = defined('ROOT') ? rtrim((string) ROOT, '/') : $docRoot;
    $subDir     = '/upload/' . $siteDomain . '/' . date('Y/m/');
    $uploadDir  = $rootDir . $subDir;
    $origDir    = $uploadDir . 'original/';

    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
        mdApiRespond(500, ['status' => 'error', 'msg' => 'Unable to prepare upload directory.']);
    }
    if (!is_dir($origDir) && !mkdir($origDir, 0755, true) && !is_dir($origDir)) {
        mdApiRespond(500, ['status' => 'error', 'msg' => 'Unable to prepare backup upload directory.']);
    }

    $baseSlug    = strtolower(preg_replace('/[^a-zA-Z0-9_-]+/', '_', pathinfo($rawName, PATHINFO_FILENAME)));
    $baseSlug    = trim($baseSlug, '_') ?: 'file';
    $uniqueStamp = time() . '_' . bin2hex(random_bytes(4));
    $destName    = $uniqueStamp . '_' . $baseSlug . '.' . $ext;
    $destPath    = $uploadDir . $destName;
    $origPath    = $origDir . $destName;
    $relUrl      = $subDir . $destName;

    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        mdApiRespond(500, ['status' => 'error', 'msg' => 'Failed to store uploaded file.']);
    }

    @copy($destPath, $origPath);

    $mime = strtolower((string) ($file['type'] ?? ''));
    if (function_exists('finfo_open')) {
        $fi = @finfo_open(FILEINFO_MIME_TYPE);
        if ($fi) {
            $detected = @finfo_file($fi, $destPath);
            if ($detected) {
                $mime = strtolower($detected);
            }
            @finfo_close($fi);
        }
    }

    $mediaType = 'document';
    $isImage   = in_array($ext, ['png', 'jpg', 'jpeg', 'gif', 'webp'], true);
    if ($isImage) {
        $mediaType = $mime !== '' ? $mime : 'image/' . ($ext === 'jpg' ? 'jpeg' : $ext);
    } elseif ($ext === 'pdf') {
        $mediaType = 'pdf';
    }

    $displayTitle = trim((string) ($_POST['title'] ?? ''));
    if ($displayTitle === '') {
        $displayTitle = ucwords(str_replace('_', ' ', $baseSlug));
    }
    $linkSlug = '/attachment/' . $uniqueStamp . '_' . $baseSlug . '/';

    $eUrl   = mysqli_real_escape_string($connection, $relUrl);
    $eTitle = mysqli_real_escape_string($connection, $displayTitle);
    $eType  = mysqli_real_escape_string($connection, $mediaType);
    $eExt   = mysqli_real_escape_string($connection, $ext);
    $eLink  = mysqli_real_escape_string($connection, $linkSlug);

    @mysqli_query($connection, 'START TRANSACTION');
    $okMedia = @mysqli_query(
        $connection,
        "INSERT INTO `{$mediaTable}` (media_url, media_title, media_type, media_ext, media_owner_id, media_status, media_site_id)
         VALUES ('{$eUrl}', '{$eTitle}', '{$eType}', '{$eExt}', {$userId}, 1, {$siteId})"
    );
    $mediaId = $okMedia ? (int) mysqli_insert_id($connection) : 0;

    $okLink = false;
    if ($mediaId > 0) {
        $okLink = (bool) @mysqli_query(
            $connection,
            "INSERT INTO `{$linkTable}` (link_url, link_relation_id, link_status, link_type, link_owner_id, link_site_id, link_creation, link_published, link_modified)
             VALUES ('{$eLink}', {$mediaId}, 200, 'media', {$userId}, {$siteId}, NOW(), NOW(), NOW())"
        );
    }

    if ($okMedia && $okLink) {
        @mysqli_query($connection, 'COMMIT');
        mdApiRespond(200, [
            'status' => 200,
            'msg'    => 'File uploaded to Media Library.',
            'data'   => [
                'id'       => $mediaId,
                'title'    => $displayTitle,
                'url'      => $relUrl,
                'link_url' => $linkSlug,
                'type'     => $mediaType,
                'ext'      => $ext,
                'is_image' => $isImage,
            ],
        ]);
    }

    @mysqli_query($connection, 'ROLLBACK');
    mdApiRespond(500, ['status' => 'error', 'msg' => 'Unable to save media record in database.']);
}

mdApiRespond(405, ['status' => 'error', 'msg' => 'Method not allowed.']);
