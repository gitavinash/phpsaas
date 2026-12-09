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

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

if ($method === 'GET') {
    $limit = isset($_GET['limit']) ? max(1, min(60, (int) $_GET['limit'])) : 12;
    $items = [];
    $sql = "SELECT media_id, media_url, media_title, media_type, media_ext, media_status
            FROM `{$mediaTable}`
            WHERE media_site_id = {$siteId} AND media_status = 1
            ORDER BY media_id DESC
            LIMIT {$limit}";
    $res = @mysqli_query($connection, $sql);
    if ($res) {
        while ($r = mysqli_fetch_assoc($res)) {
            $url = (string) ($r['media_url'] ?? '');
            $type = (string) ($r['media_type'] ?? '');
            $isImg = (bool) (preg_match('/^image\//i', $type) || preg_match('/\.(jpg|jpeg|png|gif|webp|svg)$/i', $url));
            $items[] = [
                'id'       => (int) ($r['media_id'] ?? 0),
                'title'    => (string) ($r['media_title'] ?? 'Untitled'),
                'url'      => $url,
                'type'     => $type,
                'ext'      => (string) ($r['media_ext'] ?? ''),
                'is_image' => $isImg,
            ];
        }
    }

    mdApiRespond(200, ['status' => 200, 'data' => ['items' => $items]]);
}

if ($method === 'POST') {
    if (!$isPrivilegedUser) {
        mdApiRespond(403, ['status' => 'error', 'msg' => 'You do not have permission to upload media.']);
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
