<?php

/**
 * V3 Event Rich Editor Media Library & Image Upload API
 * Endpoint: GET / POST /api/v3/events/media/
 */

header("Content-Type: application/json; charset=utf-8");

require_once __DIR__ . '/_common.php';
require_once LOGIN_CHECK;

$ctx = evGetContext($connection);
$tblPrefix = $ctx['tblPrefix'];
$siteId    = $ctx['siteId'];
$userId    = $ctx['userId'];

if ($siteId <= 0) {
    evJsonResponse(['status' => 'error', 'message' => 'Invalid site context.', 'data' => null], 403);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fileKey = !empty($_FILES['file']['tmp_name']) ? 'file' : (!empty($_FILES['upload']['tmp_name']) ? 'upload' : '');
    if ($fileKey === '') {
        evJsonResponse(['status' => 'error', 'message' => 'Please select a valid image file to upload.', 'data' => null], 422);
    }

    $uploadedUrl = evUploadEventImage($fileKey, $siteId);
    if ($uploadedUrl === '') {
        evJsonResponse(['status' => 'error', 'message' => 'Invalid image format. Allowed: JPG, PNG, WEBP, GIF.', 'data' => null], 422);
    }

    $rawName = trim((string)($_FILES[$fileKey]['name'] ?? 'event-image'));
    $ext = strtolower(pathinfo($rawName, PATHINFO_EXTENSION));
    $cleanTitle = trim((string)preg_replace('/[-_]+/', ' ', pathinfo($rawName, PATHINFO_FILENAME)));
    if ($cleanTitle === '') {
        $cleanTitle = 'Event Image';
    }

    $urlEsc   = mysqli_real_escape_string($connection, $uploadedUrl);
    $titleEsc = mysqli_real_escape_string($connection, $cleanTitle);
    $extEsc   = mysqli_real_escape_string($connection, $ext);
    $linkUrl  = '/attachment/' . time() . '_' . evSlugify($cleanTitle) . '/';
    $linkEsc  = mysqli_real_escape_string($connection, $linkUrl);

    mysqli_begin_transaction($connection);
    try {
        mysqli_query($connection, "
            INSERT INTO {$tblPrefix}media
                (media_url, media_title, media_type, media_ext, media_owner_id, media_status, media_site_id)
            VALUES
                ('{$urlEsc}', '{$titleEsc}', 'image', '{$extEsc}', {$userId}, 1, {$siteId})
        ");
        $mediaId = (int)mysqli_insert_id($connection);
        mysqli_query($connection, "
            INSERT INTO {$tblPrefix}link
                (link_url, link_relation_id, link_status, link_type, link_owner_id, link_site_id, link_creation, link_published, link_modified)
            VALUES
                ('{$linkEsc}', {$mediaId}, 200, 'media', {$userId}, {$siteId}, NOW(), NOW(), NOW())
        ");
        mysqli_commit($connection);
    } catch (Throwable $e) {
        mysqli_rollback($connection);
    }

    evJsonResponse([
        'status'  => 200,
        'message' => 'Image uploaded successfully.',
        'data'    => [
            'url'   => $uploadedUrl,
            'title' => $cleanTitle,
        ],
    ]);
}

// GET Media Library (site-scoped images)
$search = isset($_GET['search']) ? trim((string)$_GET['search']) : '';
$where = [
    "media_status = 1",
    "media_site_id = {$siteId}",
    "(media_type = 'image' OR media_type LIKE 'image/%' OR LOWER(media_ext) IN ('jpg','jpeg','png','webp','gif'))",
];
if ($search !== '') {
    $sEsc = mysqli_real_escape_string($connection, $search);
    $where[] = "(media_title LIKE '%{$sEsc}%' OR media_url LIKE '%{$sEsc}%')";
}
$whereSql = implode(' AND ', $where);

$images = [];
$sql = "SELECT media_id, media_title, media_url FROM {$tblPrefix}media WHERE {$whereSql} ORDER BY media_id DESC LIMIT 80";
if ($res = mysqli_query($connection, $sql)) {
    while ($row = mysqli_fetch_assoc($res)) {
        if (!empty($row['media_url'])) {
            $images[] = [
                'id'    => (int)$row['media_id'],
                'title' => (string)($row['media_title'] ?? ''),
                'url'   => (string)$row['media_url'],
            ];
        }
    }
}

evJsonResponse([
    'status'  => 200,
    'message' => 'Media library fetched.',
    'data'    => ['images' => $images],
]);
