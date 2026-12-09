<?php

/**
 * V3 Blog Categories Management API
 * Path: /api/v3/blog/categories.php
 * Route: /api/v3/blog/categories/
 */

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

require_once __DIR__ . '/../events/_common.php';
require_once LOGIN_CHECK;

$ctx       = evGetContext($connection);
$tblPrefix = $ctx['tblPrefix'];
$siteId    = $ctx['siteId'];
$userId    = $ctx['userId'];

if ($siteId <= 0) {
    evJsonResponse(['status' => 'error', 'msg' => 'Invalid site context.'], 403);
}

$catTable  = $tblPrefix . 'category';
$linkTable = $tblPrefix . 'link';
$metaTable = $tblPrefix . 'meta';
$postTable = $tblPrefix . 'post';

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

if ($method === 'GET') {
    $sql = "SELECT c.category_id, c.category_parent_id, c.category_title, c.category_description, c.category_status,
                   l.link_url, l.link_published,
                   (SELECT COUNT(*) FROM `{$postTable}` p WHERE p.post_category = c.category_id AND p.post_site_id = {$siteId} AND p.post_type IN ('blog', 'post') AND p.post_status != 3) AS post_count
            FROM `{$catTable}` c
            LEFT JOIN `{$linkTable}` l ON l.link_relation_id = c.category_id AND l.link_type = 'category' AND l.link_status = 200 AND l.link_site_id = {$siteId}
            WHERE c.category_site_id = {$siteId} AND c.category_type = 'post'
            ORDER BY c.category_id DESC";
    $res = @mysqli_query($connection, $sql);
    $cats = [];
    $byId = [];
    if ($res) {
        while ($r = mysqli_fetch_assoc($res)) {
            $title = trim((string) ($r['category_title'] ?? ''));
            if ($title === '' || strtolower($title) === 'uncategorized') {
                continue;
            }
            $id = (int) $r['category_id'];
            $url = (string) ($r['link_url'] ?? '');
            $parts = $url !== '' ? explode('/', trim($url, '/')) : [];
            $leafSlug = !empty($parts) ? end($parts) : evSlugify($title);

            $row = [
                'id'           => $id,
                'encoded_id'   => base64_encode((string) $id),
                'parent_id'    => (int) ($r['category_parent_id'] ?? 0),
                'title'        => html_entity_decode($title, ENT_QUOTES, 'UTF-8'),
                'slug'         => $leafSlug,
                'link_url'     => $url,
                'description'  => html_entity_decode((string) ($r['category_description'] ?? ''), ENT_QUOTES, 'UTF-8'),
                'post_count'   => (int) ($r['post_count'] ?? 0),
            ];
            $cats[] = $row;
            $byId[$id] = $row['title'];
        }
    }

    foreach ($cats as &$c) {
        $c['parent_title'] = ($c['parent_id'] > 0 && isset($byId[$c['parent_id']])) ? $byId[$c['parent_id']] : '—';
    }
    unset($c);

    evJsonResponse(['status' => 200, 'data' => ['categories' => $cats]]);
}

if ($method === 'POST') {
    $in     = evGetRequestInput();
    $action = strtolower(trim((string) ($in['action'] ?? 'save')));

    if ($action === 'delete') {
        $catId = evDecodeId($in['id'] ?? 0);
        if ($catId <= 0) {
            evJsonResponse(['status' => 'error', 'msg' => 'Invalid category ID.'], 400);
        }
        @mysqli_query($connection, 'START TRANSACTION');
        $ok1 = @mysqli_query($connection, "DELETE FROM `{$catTable}` WHERE category_id = {$catId} AND category_site_id = {$siteId} AND category_type = 'post'");
        $ok2 = @mysqli_query($connection, "UPDATE `{$linkTable}` SET link_status = 404 WHERE link_relation_id = {$catId} AND link_type = 'category' AND link_site_id = {$siteId}");
        if ($ok1 && $ok2) {
            @mysqli_query($connection, 'COMMIT');
            evJsonResponse(['status' => 200, 'msg' => 'Blog category deleted successfully.']);
        }
        @mysqli_query($connection, 'ROLLBACK');
        evJsonResponse(['status' => 'error', 'msg' => 'Unable to delete category.'], 500);
    }

    $catId    = evDecodeId($in['id'] ?? 0);
    $title    = trim((string) ($in['title'] ?? ($in['name'] ?? '')));
    $slugRaw  = trim((string) ($in['slug'] ?? ($in['url'] ?? '')));
    $parentId = isset($in['parent_id']) ? (int) $in['parent_id'] : 0;
    $desc     = trim((string) ($in['description'] ?? ''));

    if ($title === '') {
        evJsonResponse(['status' => 'error', 'msg' => 'Please enter a category name.'], 422);
    }

    $parentPrefix = '';
    if ($parentId > 0 && $parentId !== $catId) {
        $pRes = @mysqli_query(
            $connection,
            "SELECT link_url FROM `{$linkTable}` WHERE link_relation_id = {$parentId} AND link_type = 'category' AND link_status = 200 AND link_site_id = {$siteId} LIMIT 1"
        );
        if ($pRes && ($pr = mysqli_fetch_assoc($pRes))) {
            $cleaned = trim(str_replace('/category', '', (string) $pr['link_url']), '/');
            if ($cleaned !== '') {
                $parentPrefix = '/' . $cleaned;
            }
        }
    } else {
        $parentId = 0;
    }

    $cleanSlug = evSlugify($slugRaw !== '' ? $slugRaw : $title);
    if ($cleanSlug === '') {
        $cleanSlug = 'cat-' . time();
    }
    $catUrl = '/category' . $parentPrefix . '/' . $cleanSlug . '/';

    $escCatUrl = mysqli_real_escape_string($connection, $catUrl);
    $dupSql = "SELECT link_relation_id FROM `{$linkTable}` WHERE link_url = '{$escCatUrl}' AND link_site_id = {$siteId} AND link_status = 200";
    if ($catId > 0) {
        $dupSql .= " AND NOT (link_type = 'category' AND link_relation_id = {$catId})";
    }
    $dup = @mysqli_query($connection, $dupSql . ' LIMIT 1');
    if ($dup && mysqli_num_rows($dup) > 0) {
        $catUrl    = '/category' . $parentPrefix . '/' . $cleanSlug . '-' . rand(10, 99) . '/';
        $escCatUrl = mysqli_real_escape_string($connection, $catUrl);
    }

    $eTitle = mysqli_real_escape_string($connection, $title);
    $eDesc  = mysqli_real_escape_string($connection, $desc);

    @mysqli_query($connection, 'START TRANSACTION');
    if ($catId > 0) {
        $okC = @mysqli_query(
            $connection,
            "UPDATE `{$catTable}` SET category_parent_id = {$parentId}, category_title = '{$eTitle}', category_description = '{$eDesc}'
             WHERE category_id = {$catId} AND category_site_id = {$siteId} AND category_type = 'post'"
        );
        $okL = @mysqli_query(
            $connection,
            "UPDATE `{$linkTable}` SET link_url = '{$escCatUrl}', link_modified = NOW()
             WHERE link_relation_id = {$catId} AND link_type = 'category' AND link_status = 200 AND link_site_id = {$siteId}"
        );
        if ($okC && $okL) {
            @mysqli_query($connection, 'COMMIT');
            evJsonResponse(['status' => 200, 'msg' => 'Blog category updated successfully.']);
        }
        @mysqli_query($connection, 'ROLLBACK');
        evJsonResponse(['status' => 'error', 'msg' => 'Unable to update blog category.'], 500);
    }

    $okC = @mysqli_query(
        $connection,
        "INSERT INTO `{$catTable}` (category_parent_id, category_title, category_description, category_image, category_site_id, category_owner_id, category_type, category_status)
         VALUES ({$parentId}, '{$eTitle}', '{$eDesc}', '', {$siteId}, {$userId}, 'post', 1)"
    );
    $newId = $okC ? (int) mysqli_insert_id($connection) : 0;
    $okL = $newId > 0 ? @mysqli_query(
        $connection,
        "INSERT INTO `{$linkTable}` (link_url, link_relation_id, link_status, link_type, link_owner_id, link_site_id, link_creation, link_published)
         VALUES ('{$escCatUrl}', {$newId}, 200, 'category', {$userId}, {$siteId}, NOW(), NOW())"
    ) : false;
    $linkId = $okL ? (int) mysqli_insert_id($connection) : 0;
    $okM = $linkId > 0 ? @mysqli_query(
        $connection,
        "INSERT INTO `{$metaTable}` (meta_relation_id, meta_site_id, meta_title, meta_type)
         VALUES ({$linkId}, {$siteId}, '{$eTitle}', 'category')"
    ) : false;

    if ($okC && $okL && $okM) {
        @mysqli_query($connection, 'COMMIT');
        evJsonResponse(['status' => 200, 'msg' => 'Blog category created successfully.']);
    }

    @mysqli_query($connection, 'ROLLBACK');
    evJsonResponse(['status' => 'error', 'msg' => 'Unable to create blog category.'], 500);
}

evJsonResponse(['status' => 'error', 'msg' => 'Method not allowed.'], 405);
