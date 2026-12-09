<?php

/**
 * V3 Save Page (Create / Update) API
 * Path: /api/v3/pages/save.php
 * Route: /api/v3/pages/save/
 */

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

require_once __DIR__ . '/../events/_common.php';
require_once LOGIN_CHECK;

if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    evJsonResponse(['status' => 'error', 'msg' => 'Method not allowed.'], 405);
}

$ctx       = evGetContext($connection);
$tblPrefix = $ctx['tblPrefix'];
$siteId    = $ctx['siteId'];
$userId    = $ctx['userId'];

if ($siteId <= 0) {
    evJsonResponse(['status' => 'error', 'msg' => 'Invalid site context.'], 403);
}

$in          = evGetRequestInput();
$pageId      = evDecodeId($in['id'] ?? ($in['page_id'] ?? 0));
$title       = trim((string) ($in['title'] ?? ''));
$slugInput   = trim((string) ($in['slug'] ?? ($in['url'] ?? '')));
$description = trim((string) ($in['description'] ?? ''));
$pageStatus  = (isset($in['status']) && (string) $in['status'] === '0') ? 0 : 1;

$metaTitle     = trim((string) ($in['meta_title'] ?? ''));
$metaDesc      = trim((string) ($in['meta_desc'] ?? ($in['meta_description'] ?? '')));
$metaKey       = trim((string) ($in['meta_key'] ?? ($in['meta_keywords'] ?? '')));
$metaCanonical = trim((string) ($in['meta_canonical'] ?? ''));
$metaRobots    = trim((string) ($in['meta_robots'] ?? 'index, follow'));

$fbTitle = trim((string) ($in['fb_title'] ?? ''));
$fbDesc  = trim((string) ($in['fb_desc'] ?? ''));
$twTitle = trim((string) ($in['tw_title'] ?? ''));
$twDesc  = trim((string) ($in['tw_desc'] ?? ''));

if ($title === '') {
    evJsonResponse(['status' => 'error', 'msg' => 'Please enter a page title.'], 422);
}

if ($metaTitle === '') {
    $metaTitle = $title;
}
if ($fbTitle === '') {
    $fbTitle = $title;
}
if ($twTitle === '') {
    $twTitle = $title;
}
if ($metaRobots === '') {
    $metaRobots = 'index, follow';
}

if (defined('EDITOR_CONTENT_FILTER') && file_exists(EDITOR_CONTENT_FILTER)) {
    require_once EDITOR_CONTENT_FILTER;
}

$pageTable = $tblPrefix . 'page';
$linkTable = $tblPrefix . 'link';
$metaTable = $tblPrefix . 'meta';

$cleanSlug = evSlugify($slugInput !== '' ? $slugInput : $title);
if ($cleanSlug === '') {
    $cleanSlug = 'page-' . time();
}
$targetUrl = '/' . trim($cleanSlug, '/') . '/';

$existing = null;
if ($pageId > 0) {
    $resEx = @mysqli_query(
        $connection,
        "SELECT p.page_id, p.page_image, p.page_thumbnail, l.link_id, l.link_url, m.meta_id, m.fb_img, m.tw_img
         FROM `{$pageTable}` p
         LEFT JOIN `{$linkTable}` l ON l.link_relation_id = p.page_id AND l.link_type = 'page' AND l.link_status = 200 AND l.link_site_id = {$siteId}
         LEFT JOIN `{$metaTable}` m ON m.meta_relation_id = l.link_id AND m.meta_type = 'page' AND m.meta_site_id = {$siteId}
         WHERE p.page_id = {$pageId} AND p.page_site_id = {$siteId} AND (p.page_type = 'page' OR p.page_type = '')
         LIMIT 1"
    );
    if (!$resEx || mysqli_num_rows($resEx) === 0) {
        evJsonResponse(['status' => 'error', 'msg' => 'Page not found or access denied.'], 404);
    }
    $existing = mysqli_fetch_assoc($resEx);
}

$escTargetUrl = mysqli_real_escape_string($connection, $targetUrl);
$urlChkSql    = "SELECT link_relation_id FROM `{$linkTable}` WHERE link_url = '{$escTargetUrl}' AND link_site_id = {$siteId} AND link_status = 200";
if ($pageId > 0) {
    $urlChkSql .= " AND NOT (link_type = 'page' AND link_relation_id = {$pageId})";
}
$urlChk = @mysqli_query($connection, $urlChkSql . ' LIMIT 1');
if ($urlChk && mysqli_num_rows($urlChk) > 0) {
    $targetUrl    = '/' . trim($cleanSlug, '/') . '-' . rand(100, 999) . '/';
    $escTargetUrl = mysqli_real_escape_string($connection, $targetUrl);
}

$featureImg = ($existing && empty($in['remove_feature_img'])) ? (string) ($existing['page_image'] ?? '') : '';
$upFeature  = evUploadEventImage('featureImage', $siteId);
if ($upFeature === '' && !empty($_FILES['image'])) {
    $upFeature = evUploadEventImage('image', $siteId);
}
if ($upFeature !== '') {
    $featureImg = $upFeature;
}

$fbImg = ($existing && empty($in['remove_fb_img'])) ? (string) ($existing['fb_img'] ?? '') : '';
$upFb  = evUploadEventImage('fb_image', $siteId);
if ($upFb !== '') {
    $fbImg = $upFb;
}
if ($fbImg === '') {
    $fbImg = $featureImg;
}

$twImg = ($existing && empty($in['remove_tw_img'])) ? (string) ($existing['tw_img'] ?? '') : '';
$upTw  = evUploadEventImage('tw_image', $siteId);
if ($upTw !== '') {
    $twImg = $upTw;
}
if ($twImg === '') {
    $twImg = $featureImg;
}

$eTitle = mysqli_real_escape_string($connection, $title);
$eDesc  = mysqli_real_escape_string($connection, $description);
$eImg   = mysqli_real_escape_string($connection, $featureImg);
$eMetaT = mysqli_real_escape_string($connection, $metaTitle);
$eMetaD = mysqli_real_escape_string($connection, $metaDesc);
$eMetaK = mysqli_real_escape_string($connection, $metaKey);
$eMetaC = mysqli_real_escape_string($connection, $metaCanonical);
$eMetaR = mysqli_real_escape_string($connection, $metaRobots);
$eFbImg = mysqli_real_escape_string($connection, $fbImg);
$eFbT   = mysqli_real_escape_string($connection, $fbTitle);
$eFbD   = mysqli_real_escape_string($connection, $fbDesc);
$eTwImg = mysqli_real_escape_string($connection, $twImg);
$eTwT   = mysqli_real_escape_string($connection, $twTitle);
$eTwD   = mysqli_real_escape_string($connection, $twDesc);

@mysqli_query($connection, 'START TRANSACTION');

try {
    if ($pageId > 0) {
        $okPage = @mysqli_query(
            $connection,
            "UPDATE `{$pageTable}` SET
                page_image = '{$eImg}',
                page_thumbnail = '{$eImg}',
                page_title = '{$eTitle}',
                page_description = '{$eDesc}',
                page_status = {$pageStatus}
             WHERE page_id = {$pageId} AND page_site_id = {$siteId}"
        );
        if (!$okPage) {
            throw new Exception('Unable to update page.');
        }

        $linkId = (int) ($existing['link_id'] ?? 0);
        $oldUrl = (string) ($existing['link_url'] ?? '');
        if ($linkId > 0 && $oldUrl !== $targetUrl) {
            @mysqli_query($connection, "UPDATE `{$linkTable}` SET link_status = 301 WHERE link_id = {$linkId} AND link_site_id = {$siteId}");
            $okL = @mysqli_query(
                $connection,
                "INSERT INTO `{$linkTable}` (link_url, link_relation_id, link_status, link_type, link_owner_id, link_site_id, link_creation, link_published)
                 VALUES ('{$escTargetUrl}', {$pageId}, 200, 'page', {$userId}, {$siteId}, NOW(), NOW())"
            );
            $newLinkId = $okL ? (int) mysqli_insert_id($connection) : $linkId;
        } elseif ($linkId > 0) {
            @mysqli_query(
                $connection,
                "UPDATE `{$linkTable}` SET link_status = 200, link_modified = NOW() WHERE link_id = {$linkId} AND link_site_id = {$siteId}"
            );
            $newLinkId = $linkId;
        } else {
            @mysqli_query(
                $connection,
                "INSERT INTO `{$linkTable}` (link_url, link_relation_id, link_status, link_type, link_owner_id, link_site_id, link_creation, link_published)
                 VALUES ('{$escTargetUrl}', {$pageId}, 200, 'page', {$userId}, {$siteId}, NOW(), NOW())"
            );
            $newLinkId = (int) mysqli_insert_id($connection);
        }

        $metaId = (int) ($existing['meta_id'] ?? 0);
        if ($metaId > 0) {
            @mysqli_query(
                $connection,
                "UPDATE `{$metaTable}` SET
                    meta_relation_id = {$newLinkId},
                    meta_title = '{$eMetaT}',
                    meta_description = '{$eMetaD}',
                    meta_keyword = '{$eMetaK}',
                    meta_canonical = '{$eMetaC}',
                    meta_robots = '{$eMetaR}',
                    fb_img = '{$eFbImg}',
                    fb_title = '{$eFbT}',
                    fb_desc = '{$eFbD}',
                    tw_img = '{$eTwImg}',
                    tw_title = '{$eTwT}',
                    tw_desc = '{$eTwD}'
                 WHERE meta_id = {$metaId} AND meta_site_id = {$siteId}"
            );
        } else {
            @mysqli_query(
                $connection,
                "INSERT INTO `{$metaTable}` (meta_relation_id, meta_site_id, meta_title, meta_type, meta_description, meta_keyword, meta_canonical, meta_robots, fb_img, fb_title, fb_desc, tw_img, tw_title, tw_desc)
                 VALUES ({$newLinkId}, {$siteId}, '{$eMetaT}', 'page', '{$eMetaD}', '{$eMetaK}', '{$eMetaC}', '{$eMetaR}', '{$eFbImg}', '{$eFbT}', '{$eFbD}', '{$eTwImg}', '{$eTwT}', '{$eTwD}')"
            );
        }
    } else {
        $okPage = @mysqli_query(
            $connection,
            "INSERT INTO `{$pageTable}` (page_site_id, page_image, page_thumbnail, page_title, page_description, page_owner_id, page_status, page_type)
             VALUES ({$siteId}, '{$eImg}', '{$eImg}', '{$eTitle}', '{$eDesc}', {$userId}, {$pageStatus}, 'page')"
        );
        if (!$okPage) {
            throw new Exception('Unable to create page.');
        }
        $pageId = (int) mysqli_insert_id($connection);

        $okLink = @mysqli_query(
            $connection,
            "INSERT INTO `{$linkTable}` (link_url, link_relation_id, link_status, link_type, link_owner_id, link_site_id, link_creation, link_published)
             VALUES ('{$escTargetUrl}', {$pageId}, 200, 'page', {$userId}, {$siteId}, NOW(), NOW())"
        );
        if (!$okLink) {
            throw new Exception('Unable to create page URL.');
        }
        $linkId = (int) mysqli_insert_id($connection);

        @mysqli_query(
            $connection,
            "INSERT INTO `{$metaTable}` (meta_relation_id, meta_site_id, meta_title, meta_type, meta_description, meta_keyword, meta_canonical, meta_robots, fb_img, fb_title, fb_desc, tw_img, tw_title, tw_desc)
             VALUES ({$linkId}, {$siteId}, '{$eMetaT}', 'page', '{$eMetaD}', '{$eMetaK}', '{$eMetaC}', '{$eMetaR}', '{$eFbImg}', '{$eFbT}', '{$eFbD}', '{$eTwImg}', '{$eTwT}', '{$eTwD}')"
        );
    }

    @mysqli_query($connection, 'COMMIT');
    evJsonResponse([
        'status'     => 200,
        'msg'        => $pageStatus === 1 ? 'Page saved and published successfully!' : 'Page saved as draft!',
        'id'         => $pageId,
        'encoded_id' => base64_encode((string) $pageId),
        'url'        => $targetUrl,
    ]);
} catch (Exception $e) {
    @mysqli_query($connection, 'ROLLBACK');
    evJsonResponse(['status' => 'error', 'msg' => $e->getMessage()], 500);
}
