<?php
/**
 * V3 Policy Details API
 * Endpoint: /api/v3/policy/details.php
 * Method: GET
 * Params: id (encoded or numeric page_id)
 */

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

require_once __DIR__ . '/../events/_common.php';
require_once LOGIN_CHECK;

$ctx       = evGetContext($connection);
$tblPrefix = $ctx['tblPrefix'];
$siteId    = $ctx['siteId'];

if ($siteId <= 0) {
    evJsonResponse(['status' => 'error', 'msg' => 'Invalid site context.'], 403);
}

$rawId  = $_GET['id'] ?? ($_GET['page_id'] ?? '');
$pageId = evDecodeId($rawId);

if ($pageId <= 0) {
    evJsonResponse(['status' => 'error', 'msg' => 'A valid policy ID is required.'], 400);
}

$query = "
    SELECT
        p.page_id,
        p.page_title,
        p.page_description,
        p.page_image,
        p.page_thumbnail,
        p.page_status,
        p.page_owner_id,
        l.link_id,
        l.link_url,
        l.link_status,
        l.link_published,
        l.link_creation,
        m.meta_title,
        m.meta_description,
        m.meta_keyword,
        m.meta_canonical,
        m.meta_robots,
        m.fb_img,
        m.fb_title,
        m.fb_desc,
        m.tw_img,
        m.tw_title,
        m.tw_desc
    FROM `{$tblPrefix}page` p
    INNER JOIN `{$tblPrefix}link` l ON l.link_relation_id = p.page_id AND l.link_type = 'page' AND l.link_status = 200 AND l.link_site_id = {$siteId}
    LEFT JOIN `{$tblPrefix}meta` m ON m.meta_relation_id = l.link_id AND m.meta_type = 'page' AND m.meta_site_id = {$siteId}
    WHERE p.page_id = {$pageId} AND p.page_type = 'policy' AND p.page_site_id = {$siteId}
    LIMIT 1
";

$res = @mysqli_query($connection, $query);

if (!$res || mysqli_num_rows($res) === 0) {
    evJsonResponse(['status' => 'error', 'msg' => 'Policy record not found.'], 404);
}

$row = mysqli_fetch_assoc($res);

$normalizeMedia = static function ($path) {
    $path = trim((string) $path);
    if ($path === '') {
        return '';
    }
    if (filter_var($path, FILTER_VALIDATE_URL) || strpos($path, '/') === 0) {
        return $path;
    }
    return '/' . $path;
};

$imageUrl  = $normalizeMedia($row['page_image'] ?? '');
$fbImgUrl  = $normalizeMedia($row['fb_img'] ?? '');
$twImgUrl  = $normalizeMedia($row['tw_img'] ?? '');
$cleanSlug = trim((string) ($row['link_url'] ?? ''), '/');

evJsonResponse([
    'status' => 'success',
    'policy' => [
        'id'               => (int) $row['page_id'],
        'encoded_id'       => base64_encode((string) $row['page_id']),
        'title'            => stripslashes((string) ($row['page_title'] ?? '')),
        'slug'             => $cleanSlug,
        'full_slug'        => $cleanSlug !== '' ? '/' . $cleanSlug . '/' : '/',
        'description'      => stripslashes((string) ($row['page_description'] ?? '')),
        'status'           => (string) ($row['page_status'] ?? '1'),
        'image'            => (string) ($row['page_image'] ?? ''),
        'image_url'        => $imageUrl,
        'thumbnail'        => (string) ($row['page_thumbnail'] ?? ''),
        'meta_title'       => stripslashes((string) ($row['meta_title'] ?? '')),
        'meta_description' => stripslashes((string) ($row['meta_description'] ?? '')),
        'meta_keywords'    => stripslashes((string) ($row['meta_keyword'] ?? '')),
        'meta_canonical'   => stripslashes((string) ($row['meta_canonical'] ?? '')),
        'meta_robots'      => (string) ($row['meta_robots'] ?? 'index, follow'),
        'fb_img'           => $fbImgUrl,
        'fb_title'         => stripslashes((string) ($row['fb_title'] ?? '')),
        'fb_desc'          => stripslashes((string) ($row['fb_desc'] ?? '')),
        'tw_img'           => $twImgUrl,
        'tw_title'         => stripslashes((string) ($row['tw_title'] ?? '')),
        'tw_desc'          => stripslashes((string) ($row['tw_desc'] ?? '')),
        'published_at'     => (string) ($row['link_published'] ?? ''),
        'created_at'       => (string) ($row['link_creation'] ?? ''),
    ],
]);
