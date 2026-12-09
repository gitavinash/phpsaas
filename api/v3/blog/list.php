<?php

/**
 * V3 Blog Posts List & Detail API
 * Path: /api/v3/blog/list.php
 * Route: /api/v3/blog/list/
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

$postTable = $tblPrefix . 'post';
$linkTable = $tblPrefix . 'link';
$catTable  = $tblPrefix . 'category';
$metaTable = $tblPrefix . 'meta';
$tagTable  = $tblPrefix . 'tag';

// Single blog post lookup for Edit screen
if (!empty($_GET['id'])) {
    $postId = evDecodeId($_GET['id']);
    if ($postId <= 0) {
        evJsonResponse(['status' => 'error', 'msg' => 'Invalid blog post ID.'], 400);
    }

    $sqlOne = "SELECT p.post_id, p.post_title, p.post_description, p.post_image, p.post_thumbnail, p.post_category, p.post_status, p.post_type,
                      l.link_id, l.link_url, l.link_is_featured, l.link_published,
                      c.category_title,
                      m.meta_title, m.meta_description, m.meta_keyword, m.meta_canonical, m.meta_robots,
                      m.fb_img, m.fb_title, m.fb_desc, m.tw_img, m.tw_title, m.tw_desc,
                      (SELECT GROUP_CONCAT(t.tag_title SEPARATOR ', ') FROM `{$tagTable}` t WHERE t.tag_relation_id = p.post_id AND t.tag_type = 'post' AND t.tag_site_id = {$siteId}) AS tags_csv
               FROM `{$postTable}` p
               LEFT JOIN `{$linkTable}` l ON l.link_relation_id = p.post_id AND l.link_type = 'post' AND l.link_status = 200 AND l.link_site_id = {$siteId}
               LEFT JOIN `{$catTable}` c ON c.category_id = p.post_category AND c.category_site_id = {$siteId}
               LEFT JOIN `{$metaTable}` m ON m.meta_relation_id = l.link_id AND m.meta_type = 'post' AND m.meta_site_id = {$siteId}
               WHERE p.post_id = {$postId} AND p.post_site_id = {$siteId} AND p.post_type IN ('blog', 'post')
               LIMIT 1";
    $resOne = @mysqli_query($connection, $sqlOne);
    if (!$resOne || mysqli_num_rows($resOne) === 0) {
        evJsonResponse(['status' => 'error', 'msg' => 'Blog post not found.'], 404);
    }

    $row = mysqli_fetch_assoc($resOne);
    $rawLink = (string) ($row['link_url'] ?? '');
    $cleanUrl = trim($rawLink, '/');
    // Derive leaf slug after category prefix if applicable
    $slugParts = $cleanUrl !== '' ? explode('/', $cleanUrl) : [];
    $leafSlug  = !empty($slugParts) ? end($slugParts) : evSlugify($row['post_title'] ?? '');

    evJsonResponse([
        'status' => 200,
        'data'   => [
            'post' => [
                'id'             => (int) $row['post_id'],
                'encoded_id'     => base64_encode((string) $row['post_id']),
                'title'          => html_entity_decode((string) ($row['post_title'] ?? ''), ENT_QUOTES, 'UTF-8'),
                'slug'           => $leafSlug,
                'full_url'       => $rawLink,
                'description'    => html_entity_decode((string) ($row['post_description'] ?? ''), ENT_QUOTES, 'UTF-8'),
                'category_id'    => (int) ($row['post_category'] ?? 0),
                'category_title' => (string) ($row['category_title'] ?? ''),
                'is_featured'    => (int) ($row['link_is_featured'] ?? 0),
                'status'         => (int) ($row['post_status'] ?? 1),
                'image'          => (string) ($row['post_image'] ?? ''),
                'tags'           => (string) ($row['tags_csv'] ?? ''),
                'meta_title'     => html_entity_decode((string) ($row['meta_title'] ?? ''), ENT_QUOTES, 'UTF-8'),
                'meta_desc'      => html_entity_decode((string) ($row['meta_description'] ?? ''), ENT_QUOTES, 'UTF-8'),
                'meta_key'       => html_entity_decode((string) ($row['meta_keyword'] ?? ''), ENT_QUOTES, 'UTF-8'),
                'meta_canonical' => (string) ($row['meta_canonical'] ?? ''),
                'meta_robots'    => (string) ($row['meta_robots'] ?? 'index, follow'),
                'fb_img'         => (string) ($row['fb_img'] ?? ''),
                'fb_title'       => html_entity_decode((string) ($row['fb_title'] ?? ''), ENT_QUOTES, 'UTF-8'),
                'fb_desc'        => html_entity_decode((string) ($row['fb_desc'] ?? ''), ENT_QUOTES, 'UTF-8'),
                'tw_img'         => (string) ($row['tw_img'] ?? ''),
                'tw_title'       => html_entity_decode((string) ($row['tw_title'] ?? ''), ENT_QUOTES, 'UTF-8'),
                'tw_desc'        => html_entity_decode((string) ($row['tw_desc'] ?? ''), ENT_QUOTES, 'UTF-8'),
            ],
        ],
    ]);
}

$statusFilter = strtolower(trim((string) ($_GET['status'] ?? 'all')));
$catFilter    = isset($_GET['category_id']) ? (int) $_GET['category_id'] : 0;
$search       = strtolower(trim((string) ($_GET['search'] ?? '')));

$sqlList = "SELECT p.post_id, p.post_title, p.post_image, p.post_thumbnail, p.post_category, p.post_status,
                   l.link_url, l.link_is_featured, l.link_published,
                   c.category_title
            FROM `{$postTable}` p
            LEFT JOIN `{$linkTable}` l ON l.link_relation_id = p.post_id AND l.link_type = 'post' AND l.link_status = 200 AND l.link_site_id = {$siteId}
            LEFT JOIN `{$catTable}` c ON c.category_id = p.post_category AND c.category_site_id = {$siteId}
            WHERE p.post_site_id = {$siteId} AND p.post_type IN ('blog', 'post') AND p.post_status != 3
            ORDER BY p.post_id DESC";
$resList = @mysqli_query($connection, $sqlList);

$allPosts = [];
$kpis = ['total' => 0, 'published' => 0, 'drafts' => 0, 'featured' => 0];

if ($resList) {
    while ($r = mysqli_fetch_assoc($resList)) {
        $st = (int) ($r['post_status'] ?? 1);
        $ft = (int) ($r['link_is_featured'] ?? 0);
        $kpis['total']++;
        if ($st === 1) {
            $kpis['published']++;
        } else {
            $kpis['drafts']++;
        }
        if ($ft === 1) {
            $kpis['featured']++;
        }

        $catName = trim((string) ($r['category_title'] ?? ''));
        if (strtolower($catName) === 'uncategorized') {
            $catName = '';
        }

        $pubRaw = (string) ($r['link_published'] ?? '');
        $pubTs  = ($pubRaw !== '' && $pubRaw !== '0000-00-00 00:00:00') ? strtotime($pubRaw) : false;

        $allPosts[] = [
            'id'              => (int) $r['post_id'],
            'encoded_id'      => base64_encode((string) $r['post_id']),
            'title'           => html_entity_decode((string) ($r['post_title'] ?? 'Untitled'), ENT_QUOTES, 'UTF-8'),
            'image'           => (string) ($r['post_image'] ?: $r['post_thumbnail'] ?: ''),
            'category_id'     => (int) ($r['post_category'] ?? 0),
            'category_title'  => $catName !== '' ? $catName : 'General',
            'link_url'        => (string) ($r['link_url'] ?? ''),
            'is_featured'     => $ft,
            'status'          => $st,
            'published_label' => $pubTs ? date('d M Y', $pubTs) : '—',
        ];
    }
}

$filtered = array_values(array_filter($allPosts, function ($p) use ($statusFilter, $catFilter, $search) {
    if ($statusFilter === 'published' || $statusFilter === '1') {
        if ((int) $p['status'] !== 1) return false;
    } elseif ($statusFilter === 'draft' || $statusFilter === '0') {
        if ((int) $p['status'] !== 0) return false;
    }
    if ($catFilter > 0 && (int) $p['category_id'] !== $catFilter) {
        return false;
    }
    if ($search !== '') {
        $hay = strtolower($p['title'] . ' ' . $p['category_title']);
        if (strpos($hay, $search) === false) return false;
    }
    return true;
}));

evJsonResponse([
    'status' => 200,
    'data'   => [
        'kpis'  => $kpis,
        'posts' => $filtered,
    ],
]);
