<?php

/**
 * V3 Event Categories CRUD API
 * Endpoint: GET / POST /api/v3/events/categories/
 */

header("Content-Type: application/json; charset=utf-8");

require_once __DIR__ . '/_common.php';
require_once LOGIN_CHECK;

$ctx = evGetContext($connection);
$tblPrefix = $ctx['tblPrefix'];
$siteId    = $ctx['siteId'];
$userId    = $ctx['userId'];

if ($siteId <= 0) {
    evJsonResponse(['status' => 'error', 'message' => 'Invalid site context.', 'data' => []], 403);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input  = evGetRequestInput();
    $action = strtolower(trim((string)($input['action'] ?? 'save')));

    if ($action === 'delete') {
        $catId = evDecodeId($input['id'] ?? 0);
        if ($catId <= 0) {
            evJsonResponse(['status' => 'error', 'message' => 'Invalid category ID.', 'data' => null], 422);
        }

        $chk = mysqli_query($connection, "SELECT category_id, category_deletable FROM {$tblPrefix}category WHERE category_id = {$catId} AND category_site_id = {$siteId} AND category_type = 'event' LIMIT 1");
        if (!$chk || mysqli_num_rows($chk) === 0) {
            evJsonResponse(['status' => 'error', 'message' => 'Category not found.', 'data' => null], 404);
        }
        $catRow = mysqli_fetch_assoc($chk);
        if ((int)$catRow['category_deletable'] === 0) {
            evJsonResponse(['status' => 'error', 'message' => 'Default system category cannot be deleted.', 'data' => null], 409);
        }

        mysqli_begin_transaction($connection);
        try {
            mysqli_query($connection, "UPDATE {$tblPrefix}event SET event_category = 0 WHERE event_category = {$catId} AND event_site_id = {$siteId}");
            $lnkRes = mysqli_query($connection, "SELECT link_id FROM {$tblPrefix}link WHERE link_relation_id = {$catId} AND link_type = 'category' AND link_site_id = {$siteId}");
            if ($lnkRes) {
                while ($lRow = mysqli_fetch_assoc($lnkRes)) {
                    $lId = (int)$lRow['link_id'];
                    mysqli_query($connection, "DELETE FROM {$tblPrefix}meta WHERE meta_relation_id = {$lId} AND meta_site_id = {$siteId}");
                }
            }
            mysqli_query($connection, "DELETE FROM {$tblPrefix}link WHERE link_relation_id = {$catId} AND link_type = 'category' AND link_site_id = {$siteId}");
            mysqli_query($connection, "DELETE FROM {$tblPrefix}category WHERE category_id = {$catId} AND category_site_id = {$siteId} AND category_type = 'event'");
            mysqli_commit($connection);
            evJsonResponse(['status' => 200, 'message' => 'Category deleted.', 'data' => ['id' => $catId]]);
        } catch (Throwable $e) {
            mysqli_rollback($connection);
            evJsonResponse(['status' => 'error', 'message' => 'Failed to delete category.', 'data' => null], 500);
        }
    }

    // Create / Update Category
    $catId    = evDecodeId($input['id'] ?? 0);
    $title    = trim((string)($input['title'] ?? ''));
    $desc     = trim((string)($input['description'] ?? ''));
    $parentId = isset($input['parent_id']) ? max(0, (int)$input['parent_id']) : 0;
    $status   = isset($input['status']) ? ((int)$input['status'] === 1 ? 1 : 0) : 1;
    $slugTail = evSlugify(trim((string)($input['slug'] ?? '')) !== '' ? (string)$input['slug'] : $title);

    if ($title === '') {
        evJsonResponse(['status' => 'error', 'message' => 'Category title is required.', 'data' => null], 422);
    }

    $titleEsc = mysqli_real_escape_string($connection, $title);
    $descEsc  = mysqli_real_escape_string($connection, $desc);
    $linkUrl  = '/category/' . $slugTail . '/';
    $linkEsc  = mysqli_real_escape_string($connection, $linkUrl);
    $linkStatus = ($status === 1) ? 200 : 0;

    mysqli_begin_transaction($connection);
    try {
        if ($catId > 0) {
            $chk = mysqli_query($connection, "SELECT category_id FROM {$tblPrefix}category WHERE category_id = {$catId} AND category_site_id = {$siteId} AND category_type = 'event' LIMIT 1");
            if (!$chk || mysqli_num_rows($chk) === 0) {
                mysqli_rollback($connection);
                evJsonResponse(['status' => 'error', 'message' => 'Category not found.', 'data' => null], 404);
            }

            mysqli_query($connection, "
                UPDATE {$tblPrefix}category SET
                    category_parent_id = {$parentId},
                    category_title = '{$titleEsc}',
                    category_description = '{$descEsc}',
                    category_status = {$status}
                WHERE category_id = {$catId} AND category_site_id = {$siteId} AND category_type = 'event'
            ");

            $lnkCheck = mysqli_query($connection, "SELECT link_id FROM {$tblPrefix}link WHERE link_relation_id = {$catId} AND link_type = 'category' AND link_site_id = {$siteId} LIMIT 1");
            if ($lnkCheck && ($lRow = mysqli_fetch_assoc($lnkCheck))) {
                $lId = (int)$lRow['link_id'];
                mysqli_query($connection, "UPDATE {$tblPrefix}link SET link_url = '{$linkEsc}', link_status = {$linkStatus}, link_modified = NOW() WHERE link_id = {$lId} AND link_site_id = {$siteId}");
            } else {
                mysqli_query($connection, "INSERT INTO {$tblPrefix}link (link_url, link_relation_id, link_status, link_type, link_owner_id, link_site_id, link_creation, link_published) VALUES ('{$linkEsc}', {$catId}, {$linkStatus}, 'category', {$userId}, {$siteId}, NOW(), NOW())");
            }
        } else {
            mysqli_query($connection, "
                INSERT INTO {$tblPrefix}category (category_parent_id, category_title, category_description, category_site_id, category_owner_id, category_type, category_deletable, category_status)
                VALUES ({$parentId}, '{$titleEsc}', '{$descEsc}', {$siteId}, {$userId}, 'event', 1, {$status})
            ");
            $catId = (int)mysqli_insert_id($connection);

            $slugConflict = mysqli_query($connection, "SELECT link_id FROM {$tblPrefix}link WHERE link_url = '{$linkEsc}' AND link_site_id = {$siteId} LIMIT 1");
            if ($slugConflict && mysqli_num_rows($slugConflict) > 0) {
                $linkUrl = '/category/' . $slugTail . '-' . $catId . '/';
                $linkEsc = mysqli_real_escape_string($connection, $linkUrl);
            }

            mysqli_query($connection, "INSERT INTO {$tblPrefix}link (link_url, link_relation_id, link_status, link_type, link_owner_id, link_site_id, link_creation, link_published) VALUES ('{$linkEsc}', {$catId}, {$linkStatus}, 'category', {$userId}, {$siteId}, NOW(), NOW())");
            $lId = (int)mysqli_insert_id($connection);
            if ($lId > 0) {
                mysqli_query($connection, "INSERT INTO {$tblPrefix}meta (meta_relation_id, meta_site_id, meta_title, meta_type, meta_description, meta_robots) VALUES ({$lId}, {$siteId}, '{$titleEsc}', 'category', '{$descEsc}', 'index, follow')");
            }
        }

        mysqli_commit($connection);
        evJsonResponse(['status' => 200, 'message' => 'Category saved successfully.', 'data' => ['id' => $catId, 'link_url' => $linkUrl]]);
    } catch (Throwable $e) {
        mysqli_rollback($connection);
        evJsonResponse(['status' => 'error', 'message' => 'Failed to save category.', 'data' => null], 500);
    }
}

// GET Categories List
$search = isset($_GET['search']) ? trim((string)$_GET['search']) : '';
$where = [
    "c.category_site_id = {$siteId}",
    "c.category_type = 'event'",
    "LOWER(TRIM(c.category_title)) != 'uncategorized'",
];
if ($search !== '') {
    $sEsc = mysqli_real_escape_string($connection, $search);
    $where[] = "(c.category_title LIKE '%{$sEsc}%' OR c.category_description LIKE '%{$sEsc}%')";
}
$whereSql = implode(' AND ', $where);

$sql = "
    SELECT
        c.category_id,
        c.category_parent_id,
        c.category_title,
        c.category_description,
        c.category_deletable,
        c.category_status,
        c.category_time,
        COALESCE(l.link_url, '') AS link_url,
        (
            SELECT COUNT(*) FROM {$tblPrefix}event e
            WHERE e.event_category = c.category_id AND e.event_site_id = {$siteId}
        ) AS event_count
    FROM {$tblPrefix}category c
    LEFT JOIN {$tblPrefix}link l
        ON l.link_relation_id = c.category_id AND l.link_type = 'category' AND l.link_site_id = {$siteId}
    WHERE {$whereSql}
    ORDER BY c.category_id DESC
";

$items = [];
if ($res = mysqli_query($connection, $sql)) {
    while ($row = mysqli_fetch_assoc($res)) {
        $slugParts = array_values(array_filter(explode('/', trim((string)$row['link_url'], '/'))));
        $items[] = [
            'id'          => base64_encode((string)$row['category_id']),
            'numeric_id'  => (int)$row['category_id'],
            'parent_id'   => (int)$row['category_parent_id'],
            'title'       => $row['category_title'],
            'description' => (string)$row['category_description'],
            'slug'        => !empty($slugParts) ? end($slugParts) : '',
            'link_url'    => $row['link_url'],
            'deletable'   => (int)$row['category_deletable'],
            'status'      => (int)$row['category_status'],
            'event_count' => (int)$row['event_count'],
            'created_at'  => $row['category_time'],
        ];
    }
}

evJsonResponse([
    'status'  => 200,
    'message' => 'Event categories fetched.',
    'data'    => ['categories' => $items],
]);
