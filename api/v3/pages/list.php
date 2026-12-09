<?php

/**
 * V3 Pages Directory & Single Page Lookup API
 * Path: /api/v3/pages/list.php
 * Route: /api/v3/pages/list/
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

$pageTable    = $tblPrefix . 'page';
$linkTable    = $tblPrefix . 'link';
$metaTable    = $tblPrefix . 'meta';
$profileTable = $tblPrefix . 'profile';

// Single page lookup for Edit or Duplicate screen
if (!empty($_GET['id'])) {
    $pageId = evDecodeId($_GET['id']);
    if ($pageId <= 0) {
        evJsonResponse(['status' => 'error', 'msg' => 'Invalid page ID.'], 400);
    }

    $sqlOne = "SELECT p.page_id, p.page_title, p.page_description, p.page_image, p.page_thumbnail, p.page_status, p.page_type,
                      l.link_id, l.link_url, l.link_published,
                      m.meta_title, m.meta_description, m.meta_keyword, m.meta_canonical, m.meta_robots,
                      m.fb_img, m.fb_title, m.fb_desc, m.tw_img, m.tw_title, m.tw_desc
               FROM `{$pageTable}` p
               LEFT JOIN `{$linkTable}` l ON l.link_relation_id = p.page_id AND l.link_type = 'page' AND l.link_status = 200 AND l.link_site_id = {$siteId}
               LEFT JOIN `{$metaTable}` m ON m.meta_relation_id = l.link_id AND m.meta_type = 'page' AND m.meta_site_id = {$siteId}
               WHERE p.page_id = {$pageId} AND p.page_site_id = {$siteId} AND (p.page_type = 'page' OR p.page_type = '')
               LIMIT 1";
    $resOne = @mysqli_query($connection, $sqlOne);
    if (!$resOne || mysqli_num_rows($resOne) === 0) {
        evJsonResponse(['status' => 'error', 'msg' => 'Page not found.'], 404);
    }

    $row     = mysqli_fetch_assoc($resOne);
    $rawLink = (string) ($row['link_url'] ?? '');
    $slug    = trim($rawLink, '/');

    $normImg = static function ($val) {
        $v = trim((string) $val);
        if ($v === '') return '';
        if (filter_var($v, FILTER_VALIDATE_URL) || strpos($v, '/') === 0) return $v;
        return '/' . $v;
    };

    evJsonResponse([
        'status' => 200,
        'data'   => [
            'page' => [
                'id'             => (int) $row['page_id'],
                'encoded_id'     => base64_encode((string) $row['page_id']),
                'title'          => html_entity_decode((string) ($row['page_title'] ?? ''), ENT_QUOTES, 'UTF-8'),
                'slug'           => $slug,
                'full_url'       => $rawLink !== '' ? $rawLink : ($slug !== '' ? '/' . $slug . '/' : '/'),
                'description'    => html_entity_decode((string) ($row['page_description'] ?? ''), ENT_QUOTES, 'UTF-8'),
                'status'         => (int) ($row['page_status'] ?? 1),
                'image'          => $normImg($row['page_image'] ?: ($row['page_thumbnail'] ?? '')),
                'meta_title'     => html_entity_decode((string) ($row['meta_title'] ?? ''), ENT_QUOTES, 'UTF-8'),
                'meta_desc'      => html_entity_decode((string) ($row['meta_description'] ?? ''), ENT_QUOTES, 'UTF-8'),
                'meta_key'       => html_entity_decode((string) ($row['meta_keyword'] ?? ''), ENT_QUOTES, 'UTF-8'),
                'meta_canonical' => (string) ($row['meta_canonical'] ?? ''),
                'meta_robots'    => (string) ($row['meta_robots'] ?? 'index, follow'),
                'fb_img'         => $normImg($row['fb_img'] ?? ''),
                'fb_title'       => html_entity_decode((string) ($row['fb_title'] ?? ''), ENT_QUOTES, 'UTF-8'),
                'fb_desc'        => html_entity_decode((string) ($row['fb_desc'] ?? ''), ENT_QUOTES, 'UTF-8'),
                'tw_img'         => $normImg($row['tw_img'] ?? ''),
                'tw_title'       => html_entity_decode((string) ($row['tw_title'] ?? ''), ENT_QUOTES, 'UTF-8'),
                'tw_desc'        => html_entity_decode((string) ($row['tw_desc'] ?? ''), ENT_QUOTES, 'UTF-8'),
            ],
        ],
    ]);
}

$statusFilter = strtolower(trim((string) ($_GET['status'] ?? 'all')));
$search       = strtolower(trim((string) ($_GET['search'] ?? '')));

$sqlList = "SELECT p.page_id, p.page_title, p.page_image, p.page_thumbnail, p.page_status, p.page_time,
                   l.link_url, l.link_published,
                   pr.profile_display_name
            FROM `{$pageTable}` p
            LEFT JOIN `{$linkTable}` l ON l.link_relation_id = p.page_id AND l.link_type = 'page' AND l.link_status = 200 AND l.link_site_id = {$siteId}
            LEFT JOIN `{$profileTable}` pr ON pr.profile_id = p.page_owner_id
            WHERE p.page_site_id = {$siteId} AND (p.page_type = 'page' OR p.page_type = '') AND p.page_status != 3
            ORDER BY p.page_id DESC";
$resList = @mysqli_query($connection, $sqlList);

$allPages = [];
$kpis     = ['total' => 0, 'published' => 0, 'drafts' => 0];

if ($resList) {
    while ($r = mysqli_fetch_assoc($resList)) {
        $st = (int) ($r['page_status'] ?? 1);
        $kpis['total']++;
        if ($st === 1) {
            $kpis['published']++;
        } else {
            $kpis['drafts']++;
        }

        $pubRaw = (string) ($r['link_published'] ?? ($r['page_time'] ?? ''));
        $pubTs  = ($pubRaw !== '' && $pubRaw !== '0000-00-00 00:00:00') ? strtotime($pubRaw) : false;

        $allPages[] = [
            'id'              => (int) $r['page_id'],
            'encoded_id'      => base64_encode((string) $r['page_id']),
            'title'           => html_entity_decode((string) ($r['page_title'] ?? 'Untitled'), ENT_QUOTES, 'UTF-8'),
            'image'           => (string) ($r['page_image'] ?: $r['page_thumbnail'] ?: ''),
            'author'          => trim((string) ($r['profile_display_name'] ?? '')) ?: 'Admin',
            'link_url'        => (string) ($r['link_url'] ?? ''),
            'status'          => $st,
            'published_label' => $pubTs ? date('d M Y', $pubTs) : '—',
        ];
    }
}

$filtered = array_values(array_filter($allPages, function ($p) use ($statusFilter, $search) {
    if ($statusFilter === 'published' || $statusFilter === '1') {
        if ((int) $p['status'] !== 1) return false;
    } elseif ($statusFilter === 'draft' || $statusFilter === '0') {
        if ((int) $p['status'] !== 0) return false;
    }
    if ($search !== '') {
        $hay = strtolower($p['title'] . ' ' . $p['link_url'] . ' ' . $p['author']);
        if (strpos($hay, $search) === false) return false;
    }
    return true;
}));

evJsonResponse([
    'status' => 200,
    'data'   => [
        'kpis'  => $kpis,
        'pages' => $filtered,
    ],
]);
