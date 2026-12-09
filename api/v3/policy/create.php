<?php
/**
 * V3 Create Policy API
 * Endpoint: /api/v3/policy/create.php
 * Method: POST (multipart/form-data or json)
 */

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

require_once __DIR__ . '/../events/_common.php';
require_once LOGIN_CHECK;

$ctx           = evGetContext($connection);
$tblPrefix     = $ctx['tblPrefix'];
$siteId        = $ctx['siteId'];
$currentUserId = $ctx['userId'];

if ($siteId <= 0) {
    evJsonResponse(['status' => 'error', 'msg' => 'Invalid site context.'], 403);
}

$in = evGetRequestInput();

$title           = trim((string) ($in['title'] ?? ''));
$slug            = trim((string) ($in['slug'] ?? ''));
$description     = trim((string) ($in['description'] ?? ''));
$statusRaw       = trim((string) ($in['status'] ?? '1'));
$status          = ($statusRaw === '0' || strtolower($statusRaw) === 'draft') ? '0' : '1';
$metaTitle       = trim((string) ($in['meta_title'] ?? ''));
$metaDescription = trim((string) ($in['meta_description'] ?? ($in['meta_desc'] ?? '')));
$metaKeywords    = trim((string) ($in['meta_keywords'] ?? ($in['meta_key'] ?? '')));
$metaCanonical   = trim((string) ($in['meta_canonical'] ?? ''));
$metaRobots      = trim((string) ($in['meta_robots'] ?? 'index, follow'));
$fbTitle         = trim((string) ($in['fb_title'] ?? ''));
$fbDesc          = trim((string) ($in['fb_desc'] ?? ''));
$twTitle         = trim((string) ($in['tw_title'] ?? ''));
$twDesc          = trim((string) ($in['tw_desc'] ?? ''));

if ($title === '') {
    evJsonResponse(['status' => 'error', 'msg' => 'Policy title is required.', 'field' => 'title'], 422);
}

$plainDesc = trim(strip_tags($description));
if ($description === '' || ($plainDesc === '' && stripos($description, '<img') === false && stripos($description, '<table') === false)) {
    evJsonResponse(['status' => 'error', 'msg' => 'Policy description content is required.', 'field' => 'description'], 422);
}

$cleanSlug = evSlugify($slug !== '' ? $slug : $title);
$url       = '/' . $cleanSlug . '/';

$escUrl = mysqli_real_escape_string($connection, $url);
$checkUrlQuery = @mysqli_query(
    $connection,
    "SELECT link_relation_id FROM `{$tblPrefix}link` WHERE link_url = '{$escUrl}' AND link_site_id = {$siteId} AND link_status = 200 LIMIT 1"
);
if ($checkUrlQuery && mysqli_num_rows($checkUrlQuery) > 0) {
    $url    = '/' . $cleanSlug . '-' . rand(100, 999) . '/';
    $escUrl = mysqli_real_escape_string($connection, $url);
}

$featureImage = evUploadEventImage('image', $siteId);
if ($featureImage === '' && !empty($_FILES['featureImage'])) {
    $featureImage = evUploadEventImage('featureImage', $siteId);
}
$thumbnailImage = $featureImage;

$fbImg = evUploadEventImage('fb_image', $siteId);
if ($fbImg === '') {
    $fbImg = $featureImage;
}

$twImg = evUploadEventImage('tw_image', $siteId);
if ($twImg === '') {
    $twImg = $featureImage;
}

if ($metaTitle === '') {
    $metaTitle = $title;
}
if ($metaDescription === '') {
    $metaDescription = mb_substr($plainDesc !== '' ? $plainDesc : $title, 0, 160);
}
if ($fbTitle === '') {
    $fbTitle = $title;
}
if ($fbDesc === '') {
    $fbDesc = $metaDescription;
}
if ($twTitle === '') {
    $twTitle = $title;
}
if ($twDesc === '') {
    $twDesc = $metaDescription;
}
if ($metaRobots === '') {
    $metaRobots = 'index, follow';
}

$escTitle     = mysqli_real_escape_string($connection, $title);
$escDesc      = mysqli_real_escape_string($connection, $description);
$escStatus    = mysqli_real_escape_string($connection, $status);
$escImage     = mysqli_real_escape_string($connection, $featureImage);
$escThumb     = mysqli_real_escape_string($connection, $thumbnailImage);
$escMetaTitle = mysqli_real_escape_string($connection, $metaTitle);
$escMetaDesc  = mysqli_real_escape_string($connection, $metaDescription);
$escMetaKeys  = mysqli_real_escape_string($connection, $metaKeywords);
$escMetaCan   = mysqli_real_escape_string($connection, $metaCanonical);
$escMetaRob   = mysqli_real_escape_string($connection, $metaRobots);
$escFbImg     = mysqli_real_escape_string($connection, $fbImg);
$escFbTitle   = mysqli_real_escape_string($connection, $fbTitle);
$escFbDesc    = mysqli_real_escape_string($connection, $fbDesc);
$escTwImg     = mysqli_real_escape_string($connection, $twImg);
$escTwTitle   = mysqli_real_escape_string($connection, $twTitle);
$escTwDesc    = mysqli_real_escape_string($connection, $twDesc);

@mysqli_query($connection, 'START TRANSACTION');

try {
    $pageQuery = "
        INSERT INTO `{$tblPrefix}page` (
            page_site_id, page_image, page_thumbnail, page_title,
            page_description, page_owner_id, page_status, page_type
        ) VALUES (
            {$siteId}, '{$escImage}', '{$escThumb}', '{$escTitle}',
            '{$escDesc}', {$currentUserId}, '{$escStatus}', 'policy'
        )
    ";
    if (!mysqli_query($connection, $pageQuery)) {
        throw new Exception('Unable to create policy page.');
    }
    $pageId = (int) mysqli_insert_id($connection);

    $linkQuery = "
        INSERT INTO `{$tblPrefix}link` (
            link_url, link_relation_id, link_status, link_type,
            link_owner_id, link_site_id, link_creation, link_published
        ) VALUES (
            '{$escUrl}', {$pageId}, 200, 'page',
            {$currentUserId}, {$siteId}, NOW(), NOW()
        )
    ";
    if (!mysqli_query($connection, $linkQuery)) {
        throw new Exception('Unable to create policy link.');
    }
    $linkId = (int) mysqli_insert_id($connection);

    $metaQuery = "
        INSERT INTO `{$tblPrefix}meta` (
            meta_relation_id, meta_site_id, meta_title, meta_description,
            meta_keyword, meta_canonical, meta_robots,
            fb_img, fb_title, fb_desc,
            tw_img, tw_title, tw_desc,
            meta_type
        ) VALUES (
            {$linkId}, {$siteId}, '{$escMetaTitle}', '{$escMetaDesc}',
            '{$escMetaKeys}', '{$escMetaCan}', '{$escMetaRob}',
            '{$escFbImg}', '{$escFbTitle}', '{$escFbDesc}',
            '{$escTwImg}', '{$escTwTitle}', '{$escTwDesc}',
            'page'
        )
    ";
    mysqli_query($connection, $metaQuery);

    @mysqli_query($connection, 'COMMIT');

    evJsonResponse([
        'status'     => 'success',
        'msg'        => $status === '1' ? 'Policy created and published successfully!' : 'Policy saved as draft!',
        'policy_id'  => $pageId,
        'encoded_id' => base64_encode((string) $pageId),
        'url'        => $url,
    ]);
} catch (Exception $e) {
    @mysqli_query($connection, 'ROLLBACK');
    evJsonResponse([
        'status' => 'error',
        'msg'    => $e->getMessage(),
    ], 500);
}
