<?php
/**
 * V3 Update Policy API
 * Endpoint: /api/v3/policy/update.php
 * Method: POST (multipart/form-data or json)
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

$in    = evGetRequestInput();
$rawId = $in['id'] ?? ($in['policy_id'] ?? ($_GET['id'] ?? ''));
$pageId = evDecodeId($rawId);

if ($pageId <= 0) {
    evJsonResponse(['status' => 'error', 'msg' => 'A valid policy ID is required.'], 400);
}

$checkQuery = @mysqli_query(
    $connection,
    "SELECT p.*, l.link_id, l.link_url, m.meta_id, m.fb_img, m.tw_img
     FROM `{$tblPrefix}page` p
     INNER JOIN `{$tblPrefix}link` l ON l.link_relation_id = p.page_id AND l.link_type = 'page' AND l.link_status = 200 AND l.link_site_id = {$siteId}
     LEFT JOIN `{$tblPrefix}meta` m ON m.meta_relation_id = l.link_id AND m.meta_type = 'page' AND m.meta_site_id = {$siteId}
     WHERE p.page_id = {$pageId} AND p.page_type = 'policy' AND p.page_site_id = {$siteId}
     LIMIT 1"
);

if (!$checkQuery || mysqli_num_rows($checkQuery) === 0) {
    evJsonResponse(['status' => 'error', 'msg' => 'Policy record not found or access denied.'], 404);
}

$existing = mysqli_fetch_assoc($checkQuery);
$linkId   = (int) ($existing['link_id'] ?? 0);

$title           = trim((string) ($in['title'] ?? ''));
$slug            = trim((string) ($in['slug'] ?? ''));
$description     = trim((string) ($in['description'] ?? ''));
$statusRaw       = trim((string) ($in['status'] ?? ($existing['page_status'] ?? '1')));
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

if ($slug !== '') {
    $cleanSlug = evSlugify($slug);
    $url       = '/' . $cleanSlug . '/';
} else {
    $url = (string) ($existing['link_url'] ?? '/' . evSlugify($title) . '/');
}

$escUrl = mysqli_real_escape_string($connection, $url);
$urlChk = @mysqli_query(
    $connection,
    "SELECT link_relation_id FROM `{$tblPrefix}link`
     WHERE link_url = '{$escUrl}' AND link_site_id = {$siteId} AND link_status = 200
       AND NOT (link_type = 'page' AND link_relation_id = {$pageId})
     LIMIT 1"
);
if ($urlChk && mysqli_num_rows($urlChk) > 0) {
    $url    = '/' . evSlugify($slug !== '' ? $slug : $title) . '-' . rand(100, 999) . '/';
    $escUrl = mysqli_real_escape_string($connection, $url);
}

$featureImage = empty($in['remove_feature_img']) ? (string) ($existing['page_image'] ?? '') : '';
$upFeature = evUploadEventImage('image', $siteId);
if ($upFeature === '' && !empty($_FILES['featureImage'])) {
    $upFeature = evUploadEventImage('featureImage', $siteId);
}
if ($upFeature !== '') {
    $featureImage = $upFeature;
}
$thumbnailImage = empty($in['remove_feature_img']) ? ($upFeature !== '' ? $upFeature : (string) ($existing['page_thumbnail'] ?? $featureImage)) : '';

$fbImg = empty($in['remove_fb_img']) ? (string) ($existing['fb_img'] ?? '') : '';
$upFb  = evUploadEventImage('fb_image', $siteId);
if ($upFb !== '') {
    $fbImg = $upFb;
}
if ($fbImg === '') {
    $fbImg = $featureImage;
}

$twImg = empty($in['remove_tw_img']) ? (string) ($existing['tw_img'] ?? '') : '';
$upTw  = evUploadEventImage('tw_image', $siteId);
if ($upTw !== '') {
    $twImg = $upTw;
}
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
    $updatePage = "
        UPDATE `{$tblPrefix}page` SET
            page_title = '{$escTitle}',
            page_description = '{$escDesc}',
            page_image = '{$escImage}',
            page_thumbnail = '{$escThumb}',
            page_status = '{$escStatus}'
        WHERE page_id = {$pageId} AND page_site_id = {$siteId}
    ";
    if (!mysqli_query($connection, $updatePage)) {
        throw new Exception('Unable to update policy page.');
    }

    $updateLink = "
        UPDATE `{$tblPrefix}link` SET
            link_url = '{$escUrl}',
            link_modified = NOW(),
            link_published = NOW()
        WHERE link_id = {$linkId} AND link_site_id = {$siteId}
    ";
    mysqli_query($connection, $updateLink);

    $metaId = (int) ($existing['meta_id'] ?? 0);
    if ($metaId > 0) {
        $updateMeta = "
            UPDATE `{$tblPrefix}meta` SET
                meta_title = '{$escMetaTitle}',
                meta_description = '{$escMetaDesc}',
                meta_keyword = '{$escMetaKeys}',
                meta_canonical = '{$escMetaCan}',
                meta_robots = '{$escMetaRob}',
                fb_img = '{$escFbImg}',
                fb_title = '{$escFbTitle}',
                fb_desc = '{$escFbDesc}',
                tw_img = '{$escTwImg}',
                tw_title = '{$escTwTitle}',
                tw_desc = '{$escTwDesc}'
            WHERE meta_id = {$metaId} AND meta_site_id = {$siteId}
        ";
        mysqli_query($connection, $updateMeta);
    } else {
        $insertMeta = "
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
        mysqli_query($connection, $insertMeta);
    }

    @mysqli_query($connection, 'COMMIT');

    evJsonResponse([
        'status'     => 'success',
        'msg'        => $status === '1' ? 'Policy updated and published successfully!' : 'Policy updated and saved as draft!',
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
