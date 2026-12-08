<?php

/**
 * V3 Events List & Single Detail API
 * Endpoint: GET /api/v3/events/list/
 */

header("Content-Type: application/json; charset=utf-8");

require_once __DIR__ . '/_common.php';
require_once LOGIN_CHECK;

$ctx = evGetContext($connection);
$tblPrefix = $ctx['tblPrefix'];
$siteId    = $ctx['siteId'];

if ($siteId <= 0) {
    evJsonResponse(['status' => 'error', 'message' => 'Invalid site context.', 'data' => []], 403);
}

$todaySql = date('Y-m-d');

// Single event detail lookup for Edit Drawer/Modal
if (!empty($_GET['id'])) {
    $eventId = evDecodeId($_GET['id']);
    if ($eventId <= 0) {
        evJsonResponse(['status' => 'error', 'message' => 'Invalid event ID.', 'data' => null], 400);
    }

    $sqlOne = "
        SELECT
            e.*,
            inv.inventory_price,
            inv.inventory_mrp,
            inv.inventory_sku,
            inv.inventory_current_stock,
            inv.inventory_stock,
            inv.inventory_in_stock,
            inv.inventory_backorder,
            inv.inventory_tax_status,
            inv.inventory_tax_rate,
            l.link_id,
            l.link_url,
            l.link_status,
            l.link_is_featured,
            m.meta_title,
            m.meta_description,
            m.meta_keyword,
            m.meta_canonical,
            m.meta_robots,
            m.meta_relation_tag,
            m.fb_img,
            m.fb_title,
            m.fb_desc,
            m.tw_img,
            m.tw_title,
            m.tw_desc
        FROM {$tblPrefix}event e
        LEFT JOIN {$tblPrefix}inventory inv
            ON inv.inventory_relation_id = e.event_id AND inv.inventory_type = 'event' AND inv.inventory_site_id = {$siteId}
        LEFT JOIN {$tblPrefix}link l
            ON l.link_relation_id = e.event_id AND l.link_type = 'event' AND l.link_site_id = {$siteId}
        LEFT JOIN {$tblPrefix}meta m
            ON m.meta_relation_id = l.link_id AND m.meta_site_id = {$siteId}
        WHERE e.event_site_id = {$siteId}
          AND e.event_id = {$eventId}
        LIMIT 1
    ";

    $resOne = mysqli_query($connection, $sqlOne);
    if (!$resOne || mysqli_num_rows($resOne) === 0) {
        evJsonResponse(['status' => 'error', 'message' => 'Event not found.', 'data' => null], 404);
    }

    $row = mysqli_fetch_assoc($resOne);

    // Fetch tags CSV
    $tags = [];
    $resTags = mysqli_query($connection, "SELECT tag_title FROM {$tblPrefix}tag WHERE tag_site_id = {$siteId} AND tag_relation_id = {$eventId} AND tag_type = 'event'");
    if ($resTags) {
        while ($t = mysqli_fetch_assoc($resTags)) {
            $tags[] = $t['tag_title'];
        }
    }

    $slugParts = array_values(array_filter(explode('/', trim((string)($row['link_url'] ?? ''), '/'))));
    $slugTail  = !empty($slugParts) ? end($slugParts) : '';
    $galleryArr = json_decode((string)($row['event_gallery'] ?? '[]'), true);
    if (!is_array($galleryArr)) {
        $galleryArr = [];
    }
    $recArr = json_decode((string)($row['meta_relation_tag'] ?? ''), true);
    if (!is_array($recArr)) {
        $recArr = ['is_repeatable' => 0];
    }

    evJsonResponse([
        'status'  => 200,
        'message' => 'Event loaded.',
        'data'    => [
            'id'             => base64_encode((string)$row['event_id']),
            'numeric_id'     => (int)$row['event_id'],
            'parent_id'      => (int)($row['event_parent_id'] ?? 0),
            'title'          => $row['event_title'],
            'slug'           => $slugTail,
            'link_url'       => $row['link_url'],
            'category_id'    => (int)$row['event_category'],
            'description'    => html_entity_decode((string)($row['event_description'] ?? ''), ENT_QUOTES, 'UTF-8'),
            'highlight'      => (string)($row['event_highlight'] ?? ''),
            'start_date'     => ($row['event_start_date'] && $row['event_start_date'] !== '0000-00-00') ? $row['event_start_date'] : '',
            'start_time'     => substr((string)($row['event_start_time'] ?? ''), 0, 5),
            'end_time'       => substr((string)($row['event_end_time'] ?? ''), 0, 5),
            'location'       => (string)($row['event_location'] ?? ''),
            'map_embed'      => (string)($row['event_map'] ?? ''),
            'image'          => (string)($row['event_image'] ?? ''),
            'thumbnail'      => (string)($row['event_thumbnail'] ?? ''),
            'gallery'        => array_values(array_filter($galleryArr)),
            'status'         => (int)$row['event_status'],
            'is_featured'    => (int)($row['link_is_featured'] ?? 0),
            'price'          => (string)($row['inventory_price'] ?? '0'),
            'mrp'            => (string)($row['inventory_mrp'] ?? '0'),
            'sku'            => (string)($row['inventory_sku'] ?? ''),
            'capacity'       => (int)($row['inventory_stock'] ?? $row['inventory_current_stock'] ?? 0),
            'seats_left'     => (int)($row['inventory_current_stock'] ?? 0),
            'in_stock'       => (int)($row['inventory_in_stock'] ?? 1),
            'backorder'      => (int)($row['inventory_backorder'] ?? 0),
            'tax_status'     => (int)($row['inventory_tax_status'] ?? 0),
            'tax_rate'       => (int)($row['inventory_tax_rate'] ?? 0),
            'meta_title'     => (string)($row['meta_title'] ?? ''),
            'meta_desc'      => (string)($row['meta_description'] ?? ''),
            'meta_key'       => (string)($row['meta_keyword'] ?? ''),
            'canonical'      => (string)($row['meta_canonical'] ?? ''),
            'robots'         => (string)($row['meta_robots'] ?? 'index, follow'),
            'fb_img'         => (string)($row['fb_img'] ?? ''),
            'fb_title'       => (string)($row['fb_title'] ?? ''),
            'fb_desc'        => (string)($row['fb_desc'] ?? ''),
            'tw_img'         => (string)($row['tw_img'] ?? ''),
            'tw_title'       => (string)($row['tw_title'] ?? ''),
            'tw_desc'        => (string)($row['tw_desc'] ?? ''),
            'tags'           => implode(', ', $tags),
            'recurrence'     => $recArr,
        ],
    ]);
}

// List mode with pagination & filters
$page   = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit  = isset($_GET['limit']) ? min(100, max(5, (int)$_GET['limit'])) : 12;
$offset = ($page - 1) * $limit;
$status = isset($_GET['status']) ? strtolower(trim((string)$_GET['status'])) : 'all';
$catId  = isset($_GET['category_id']) ? (int)$_GET['category_id'] : 0;
$search = isset($_GET['search']) ? trim((string)$_GET['search']) : '';

// Status counts for pills
$counts = ['all' => 0, 'upcoming' => 0, 'past' => 0, 'published' => 0, 'draft' => 0];
$sqlCounts = "
    SELECT
        COUNT(*) AS all_cnt,
        SUM(CASE WHEN event_status = 1 THEN 1 ELSE 0 END) AS pub_cnt,
        SUM(CASE WHEN event_status = 1 AND (event_start_date >= '{$todaySql}' OR event_start_date = '0000-00-00') THEN 1 ELSE 0 END) AS up_cnt,
        SUM(CASE WHEN event_status = 1 AND event_start_date < '{$todaySql}' AND event_start_date != '0000-00-00' THEN 1 ELSE 0 END) AS past_cnt,
        SUM(CASE WHEN event_status != 1 THEN 1 ELSE 0 END) AS draft_cnt
    FROM {$tblPrefix}event
    WHERE event_site_id = {$siteId}
      AND (event_type = 'event' OR event_type = '' OR event_type IS NULL)
";
if ($resC = mysqli_query($connection, $sqlCounts)) {
    if ($rC = mysqli_fetch_assoc($resC)) {
        $counts = [
            'all'       => (int)($rC['all_cnt'] ?? 0),
            'upcoming'  => (int)($rC['up_cnt'] ?? 0),
            'past'      => (int)($rC['past_cnt'] ?? 0),
            'published' => (int)($rC['pub_cnt'] ?? 0),
            'draft'     => (int)($rC['draft_cnt'] ?? 0),
        ];
    }
}

$where = [
    "e.event_site_id = {$siteId}",
    "(e.event_type = 'event' OR e.event_type = '' OR e.event_type IS NULL)",
];

switch ($status) {
    case 'upcoming':
        $where[] = "e.event_status = 1 AND (e.event_start_date >= '{$todaySql}' OR e.event_start_date = '0000-00-00')";
        break;
    case 'past':
        $where[] = "e.event_status = 1 AND e.event_start_date < '{$todaySql}' AND e.event_start_date != '0000-00-00'";
        break;
    case 'published':
        $where[] = "e.event_status = 1";
        break;
    case 'draft':
        $where[] = "e.event_status != 1";
        break;
}

if ($catId > 0) {
    $where[] = "e.event_category = {$catId}";
}

if ($search !== '') {
    $sEsc = mysqli_real_escape_string($connection, $search);
    $where[] = "(e.event_title LIKE '%{$sEsc}%' OR e.event_location LIKE '%{$sEsc}%' OR cat.category_title LIKE '%{$sEsc}%')";
}

$whereSql = implode(' AND ', $where);

$totalFiltered = 0;
$sqlTotal = "
    SELECT COUNT(*) AS cnt
    FROM {$tblPrefix}event e
    LEFT JOIN {$tblPrefix}category cat ON cat.category_id = e.event_category AND cat.category_site_id = {$siteId}
    WHERE {$whereSql}
";
if ($resT = mysqli_query($connection, $sqlTotal)) {
    if ($rT = mysqli_fetch_assoc($resT)) {
        $totalFiltered = (int)($rT['cnt'] ?? 0);
    }
}

$events = [];
$sqlList = "
    SELECT
        e.event_id,
        e.event_parent_id,
        e.event_title,
        e.event_highlight,
        e.event_image,
        e.event_thumbnail,
        e.event_category,
        e.event_start_date,
        e.event_start_time,
        e.event_end_time,
        e.event_location,
        e.event_status,
        e.event_time,
        COALESCE(cat.category_title, 'Uncategorized') AS category_title,
        COALESCE(CAST(NULLIF(inv.inventory_price, '') AS DECIMAL(10,2)), 0) AS price,
        COALESCE(CAST(NULLIF(inv.inventory_mrp, '') AS DECIMAL(10,2)), 0) AS mrp,
        COALESCE(CAST(NULLIF(inv.inventory_current_stock, '') AS SIGNED), 0) AS seats_left,
        COALESCE(CAST(NULLIF(inv.inventory_stock, '') AS SIGNED), 0) AS total_seats,
        COALESCE(inv.inventory_sku, '') AS sku,
        COALESCE(l.link_url, '') AS link_url,
        COALESCE(l.link_is_featured, 0) AS is_featured,
        COALESCE(m.meta_relation_tag, '') AS meta_relation_tag,
        (
            SELECT COALESCE(SUM(c.cart_qty), 0)
            FROM {$tblPrefix}cart c
            INNER JOIN {$tblPrefix}order o ON o.order_cart_session_id = c.cart_session_id AND o.order_site_id = {$siteId}
            WHERE c.cart_relation_id = e.event_id
              AND c.cart_relation_type = 'event'
              AND c.cart_site_id = {$siteId}
              AND o.order_status IN (1, 4)
        ) AS booked_seats
    FROM {$tblPrefix}event e
    LEFT JOIN {$tblPrefix}category cat
        ON cat.category_id = e.event_category AND cat.category_site_id = {$siteId}
    LEFT JOIN {$tblPrefix}inventory inv
        ON inv.inventory_relation_id = e.event_id AND inv.inventory_type = 'event' AND inv.inventory_site_id = {$siteId}
    LEFT JOIN {$tblPrefix}link l
        ON l.link_relation_id = e.event_id AND l.link_type = 'event' AND l.link_site_id = {$siteId}
    LEFT JOIN {$tblPrefix}meta m
        ON m.meta_relation_id = l.link_id AND m.meta_site_id = {$siteId}
    WHERE {$whereSql}
    ORDER BY e.event_start_date DESC, e.event_id DESC
    LIMIT {$limit} OFFSET {$offset}
";

if ($resL = mysqli_query($connection, $sqlList)) {
    while ($row = mysqli_fetch_assoc($resL)) {
        $rawDate = $row['event_start_date'];
        $recMeta = json_decode((string)($row['meta_relation_tag'] ?? ''), true);
        $isRep = is_array($recMeta) && !empty($recMeta['is_repeatable']);
        $repFreq = is_array($recMeta) ? (string)($recMeta['frequency'] ?? '') : '';
        $events[] = [
            'id'            => base64_encode((string)$row['event_id']),
            'numeric_id'    => (int)$row['event_id'],
            'parent_id'     => (int)($row['event_parent_id'] ?? 0),
            'is_repeatable' => $isRep ? 1 : 0,
            'repeat_freq'   => $repFreq,
            'title'         => $row['event_title'],
            'highlight'   => $row['event_highlight'],
            'thumbnail'   => $row['event_thumbnail'] ?: $row['event_image'],
            'category_id' => (int)$row['event_category'],
            'category'    => $row['category_title'],
            'start_date'  => ($rawDate && $rawDate !== '0000-00-00') ? date('d M Y', strtotime($rawDate)) : 'TBA',
            'raw_date'    => $rawDate,
            'start_time'  => $row['event_start_time'] ? date('h:i A', strtotime($row['event_start_time'])) : '',
            'end_time'    => $row['event_end_time'] ? date('h:i A', strtotime($row['event_end_time'])) : '',
            'location'    => $row['event_location'] ?: 'Online / Studio',
            'price'       => (float)$row['price'],
            'mrp'         => (float)$row['mrp'],
            'price_fmt'   => (float)$row['price'] > 0 ? '₹' . number_format((float)$row['price']) : 'Free',
            'seats_left'  => (int)$row['seats_left'],
            'total_seats' => (int)$row['total_seats'],
            'booked_seats'=> (int)$row['booked_seats'],
            'sku'         => $row['sku'],
            'status'      => (int)$row['event_status'],
            'is_upcoming' => ($rawDate >= $todaySql || $rawDate === '0000-00-00'),
            'is_featured' => (int)$row['is_featured'],
            'link_url'    => $row['link_url'],
            'created_at'  => $row['event_time'],
        ];
    }
}

// Fetch categories for filter dropdowns
$categories = [];
$sqlCatList = "SELECT category_id, category_title FROM {$tblPrefix}category WHERE category_site_id = {$siteId} AND category_type = 'event' AND category_status = 1 AND LOWER(TRIM(category_title)) != 'uncategorized' ORDER BY category_title ASC";
if ($resCat = mysqli_query($connection, $sqlCatList)) {
    while ($cRow = mysqli_fetch_assoc($resCat)) {
        $categories[] = [
            'id'    => (int)$cRow['category_id'],
            'title' => $cRow['category_title'],
        ];
    }
}

evJsonResponse([
    'status'     => 200,
    'message'    => 'Events list fetched.',
    'data'       => [
        'events'     => $events,
        'counts'     => $counts,
        'categories' => $categories,
    ],
    'pagination' => [
        'page'        => $page,
        'limit'       => $limit,
        'total'       => $totalFiltered,
        'total_pages' => max(1, (int)ceil($totalFiltered / $limit)),
    ],
]);
