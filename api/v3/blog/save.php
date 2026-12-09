<?php

/**
 * V3 Blog Save (Create / Update) API
 * Path: /api/v3/blog/save.php
 * Route: /api/v3/blog/save/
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

$in = evGetRequestInput();

$postId      = evDecodeId($in['id'] ?? ($in['post_id'] ?? 0));
$title       = trim((string) ($in['title'] ?? ''));
$slugInput   = trim((string) ($in['slug'] ?? ($in['url'] ?? '')));
$description = trim((string) ($in['description'] ?? ''));
$categoryId  = isset($in['category_id']) ? (int) $in['category_id'] : (isset($in['category']) ? (int) $in['category'] : 0);
$isFeatured  = (!empty($in['is_featured']) && (string) $in['is_featured'] === '1') ? 1 : 0;
$postStatus  = (isset($in['status']) && (string) $in['status'] === '0') ? 0 : 1;
$tagsRaw     = trim((string) ($in['tags'] ?? ''));

$metaTitle     = trim((string) ($in['meta_title'] ?? ''));
$metaDesc      = trim((string) ($in['meta_desc'] ?? ''));
$metaKey       = trim((string) ($in['meta_key'] ?? ''));
$metaCanonical = trim((string) ($in['meta_canonical'] ?? ''));
$metaRobots    = trim((string) ($in['meta_robots'] ?? 'index, follow'));

$fbTitle = trim((string) ($in['fb_title'] ?? ''));
$fbDesc  = trim((string) ($in['fb_desc'] ?? ''));
$twTitle = trim((string) ($in['tw_title'] ?? ''));
$twDesc  = trim((string) ($in['tw_desc'] ?? ''));

if ($title === '') {
    evJsonResponse(['status' => 'error', 'msg' => 'Please enter a blog title.'], 422);
}

// Default SEO / Social titles from Post Title when empty
if ($metaTitle === '') {
    $metaTitle = $title;
}
if ($fbTitle === '') {
    $fbTitle = $title;
}
if ($twTitle === '') {
    $twTitle = $title;
}

if (defined('EDITOR_CONTENT_FILTER') && file_exists(EDITOR_CONTENT_FILTER)) {
    require_once EDITOR_CONTENT_FILTER;
}

$postTable = $tblPrefix . 'post';
$linkTable = $tblPrefix . 'link';
$catTable  = $tblPrefix . 'category';
$metaTable = $tblPrefix . 'meta';
$tagTable  = $tblPrefix . 'tag';

// Resolve category prefix if category selected
$catPrefix = '';
if ($categoryId > 0) {
    $catRes = @mysqli_query(
        $connection,
        "SELECT l.link_url FROM `{$catTable}` c
         JOIN `{$linkTable}` l ON l.link_relation_id = c.category_id AND l.link_type = 'category' AND l.link_status = 200 AND l.link_site_id = {$siteId}
         WHERE c.category_id = {$categoryId} AND c.category_site_id = {$siteId}
         LIMIT 1"
    );
    if ($catRes && ($cr = mysqli_fetch_assoc($catRes))) {
        $cleanedCat = str_replace('/category', '', (string) $cr['link_url']);
        $cleanedCat = trim($cleanedCat, '/');
        if ($cleanedCat !== '') {
            $catPrefix = '/' . $cleanedCat;
        }
    }
}

$cleanSlug = evSlugify($slugInput !== '' ? $slugInput : $title);
if ($cleanSlug === '') {
    $cleanSlug = 'post-' . time();
}
$targetUrl = rtrim($catPrefix, '/') . '/' . $cleanSlug . '/';
$targetUrl = '/' . ltrim($targetUrl, '/');

// Existing record lookup when updating
$existing = null;
if ($postId > 0) {
    $resEx = @mysqli_query(
        $connection,
        "SELECT p.post_id, p.post_image, p.post_thumbnail, l.link_id, l.link_url, m.meta_id, m.fb_img, m.tw_img
         FROM `{$postTable}` p
         LEFT JOIN `{$linkTable}` l ON l.link_relation_id = p.post_id AND l.link_type = 'post' AND l.link_status = 200 AND l.link_site_id = {$siteId}
         LEFT JOIN `{$metaTable}` m ON m.meta_relation_id = l.link_id AND m.meta_type = 'post' AND m.meta_site_id = {$siteId}
         WHERE p.post_id = {$postId} AND p.post_site_id = {$siteId} AND p.post_type IN ('blog', 'post')
         LIMIT 1"
    );
    if (!$resEx || mysqli_num_rows($resEx) === 0) {
        evJsonResponse(['status' => 'error', 'msg' => 'Blog post not found or access denied.'], 404);
    }
    $existing = mysqli_fetch_assoc($resEx);
}

// Check URL collision
$escTargetUrl = mysqli_real_escape_string($connection, $targetUrl);
$urlChkSql    = "SELECT link_relation_id FROM `{$linkTable}` WHERE link_url = '{$escTargetUrl}' AND link_site_id = {$siteId} AND link_status = 200";
if ($postId > 0) {
    $urlChkSql .= " AND NOT (link_type = 'post' AND link_relation_id = {$postId})";
}
$urlChk = @mysqli_query($connection, $urlChkSql . ' LIMIT 1');
if ($urlChk && mysqli_num_rows($urlChk) > 0) {
    $targetUrl    = rtrim($catPrefix, '/') . '/' . $cleanSlug . '-' . rand(100, 999) . '/';
    $targetUrl    = '/' . ltrim($targetUrl, '/');
    $escTargetUrl = mysqli_real_escape_string($connection, $targetUrl);
}

// Handle image uploads
$featureImg = ($existing && empty($in['remove_feature_img'])) ? (string) ($existing['post_image'] ?? '') : '';
$upFeature  = evUploadEventImage('image', $siteId);
if ($upFeature === '' && !empty($_FILES['featureImage'])) {
    $upFeature = evUploadEventImage('featureImage', $siteId);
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

$eTitle    = mysqli_real_escape_string($connection, $title);
$eDesc     = mysqli_real_escape_string($connection, $description);
$eImg      = mysqli_real_escape_string($connection, $featureImg);
$eMetaT    = mysqli_real_escape_string($connection, $metaTitle);
$eMetaD    = mysqli_real_escape_string($connection, $metaDesc);
$eMetaK    = mysqli_real_escape_string($connection, $metaKey);
$eMetaC    = mysqli_real_escape_string($connection, $metaCanonical);
$eMetaR    = mysqli_real_escape_string($connection, $metaRobots);
$eFbImg    = mysqli_real_escape_string($connection, $fbImg);
$eFbT      = mysqli_real_escape_string($connection, $fbTitle);
$eFbD      = mysqli_real_escape_string($connection, $fbDesc);
$eTwImg    = mysqli_real_escape_string($connection, $twImg);
$eTwT      = mysqli_real_escape_string($connection, $twTitle);
$eTwD      = mysqli_real_escape_string($connection, $twDesc);

@mysqli_query($connection, 'START TRANSACTION');

try {
    if ($postId > 0) {
        $okPost = @mysqli_query(
            $connection,
            "UPDATE `{$postTable}` SET
                post_image = '{$eImg}',
                post_thumbnail = '{$eImg}',
                post_title = '{$eTitle}',
                post_description = '{$eDesc}',
                post_category = {$categoryId},
                post_status = {$postStatus}
             WHERE post_id = {$postId} AND post_site_id = {$siteId}"
        );
        if (!$okPost) {
            throw new Exception('Unable to update blog post.');
        }

        $linkId = (int) ($existing['link_id'] ?? 0);
        $oldUrl = (string) ($existing['link_url'] ?? '');
        if ($linkId > 0 && $oldUrl !== $targetUrl) {
            @mysqli_query($connection, "UPDATE `{$linkTable}` SET link_status = 301 WHERE link_id = {$linkId} AND link_site_id = {$siteId}");
            $okL = @mysqli_query(
                $connection,
                "INSERT INTO `{$linkTable}` (link_url, link_relation_id, link_status, link_type, link_is_featured, link_owner_id, link_site_id, link_creation, link_published)
                 VALUES ('{$escTargetUrl}', {$postId}, 200, 'post', {$isFeatured}, {$userId}, {$siteId}, NOW(), NOW())"
            );
            $newLinkId = $okL ? (int) mysqli_insert_id($connection) : $linkId;
        } elseif ($linkId > 0) {
            @mysqli_query(
                $connection,
                "UPDATE `{$linkTable}` SET link_status = 200, link_is_featured = {$isFeatured}, link_modified = NOW()
                 WHERE link_id = {$linkId} AND link_site_id = {$siteId}"
            );
            $newLinkId = $linkId;
        } else {
            @mysqli_query(
                $connection,
                "INSERT INTO `{$linkTable}` (link_url, link_relation_id, link_status, link_type, link_is_featured, link_owner_id, link_site_id, link_creation, link_published)
                 VALUES ('{$escTargetUrl}', {$postId}, 200, 'post', {$isFeatured}, {$userId}, {$siteId}, NOW(), NOW())"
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
                 VALUES ({$newLinkId}, {$siteId}, '{$eMetaT}', 'post', '{$eMetaD}', '{$eMetaK}', '{$eMetaC}', '{$eMetaR}', '{$eFbImg}', '{$eFbT}', '{$eFbD}', '{$eTwImg}', '{$eTwT}', '{$eTwD}')"
            );
        }
    } else {
        $okPost = @mysqli_query(
            $connection,
            "INSERT INTO `{$postTable}` (post_site_id, post_image, post_thumbnail, post_title, post_description, post_category, post_owner_id, post_status, post_type)
             VALUES ({$siteId}, '{$eImg}', '{$eImg}', '{$eTitle}', '{$eDesc}', {$categoryId}, {$userId}, {$postStatus}, 'blog')"
        );
        if (!$okPost) {
            throw new Exception('Unable to create blog post.');
        }
        $postId = (int) mysqli_insert_id($connection);

        $okLink = @mysqli_query(
            $connection,
            "INSERT INTO `{$linkTable}` (link_url, link_relation_id, link_status, link_type, link_is_featured, link_owner_id, link_site_id, link_creation, link_published)
             VALUES ('{$escTargetUrl}', {$postId}, 200, 'post', {$isFeatured}, {$userId}, {$siteId}, NOW(), NOW())"
        );
        if (!$okLink) {
            throw new Exception('Unable to create blog URL.');
        }
        $linkId = (int) mysqli_insert_id($connection);

        @mysqli_query(
            $connection,
            "INSERT INTO `{$metaTable}` (meta_relation_id, meta_site_id, meta_title, meta_type, meta_description, meta_keyword, meta_canonical, meta_robots, fb_img, fb_title, fb_desc, tw_img, tw_title, tw_desc)
             VALUES ({$linkId}, {$siteId}, '{$eMetaT}', 'post', '{$eMetaD}', '{$eMetaK}', '{$eMetaC}', '{$eMetaR}', '{$eFbImg}', '{$eFbT}', '{$eFbD}', '{$eTwImg}', '{$eTwT}', '{$eTwD}')"
        );
    }

    // Sync Tags
    @mysqli_query($connection, "DELETE FROM `{$tagTable}` WHERE tag_relation_id = {$postId} AND tag_site_id = {$siteId} AND tag_type = 'post'");
    if ($tagsRaw !== '') {
        $tagsArr = array_unique(array_filter(array_map('trim', explode(',', $tagsRaw))));
        foreach ($tagsArr as $t) {
            $eTag = mysqli_real_escape_string($connection, strtolower($t));
            if ($eTag !== '') {
                @mysqli_query(
                    $connection,
                    "INSERT INTO `{$tagTable}` (tag_title, tag_relation_id, tag_owner_id, tag_site_id, tag_type)
                     VALUES ('{$eTag}', {$postId}, {$userId}, {$siteId}, 'post')"
                );
            }
        }
    }

    @mysqli_query($connection, 'COMMIT');
    $encId = base64_encode((string) $postId);
    evJsonResponse([
        'status' => 200,
        'msg'    => $postStatus === 1 ? 'Blog post published successfully.' : 'Blog post saved as draft.',
        'data'   => [
            'id'         => $postId,
            'encoded_id' => $encId,
            'link_url'   => $targetUrl,
            'edit_url'   => '/dashboard/blog/update/?id=' . $encId,
        ],
    ]);
} catch (Exception $ex) {
    @mysqli_query($connection, 'ROLLBACK');
    evJsonResponse(['status' => 'error', 'msg' => $ex->getMessage()], 500);
}
