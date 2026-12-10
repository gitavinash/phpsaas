<?php

/**
 * V3 Import Parent Sites Events API
 * Endpoint:
 *   GET  /api/v3/events/import/  -> List linked parent sites & preview their events
 *   POST /api/v3/events/import/  -> Import all or selected parent site events (with categories, pricing, SEO/meta, tags)
 */

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

require_once __DIR__ . '/_common.php';
require_once LOGIN_CHECK;

$ctx       = evGetContext($connection);
$tblPrefix = $ctx['tblPrefix'];
$siteId    = (int) $ctx['siteId'];
$userId    = max(1, (int) $ctx['userId']);
$role      = $ctx['role'];

if ($siteId <= 0) {
    evJsonResponse(['status' => 'error', 'message' => 'Invalid site context.', 'data' => null], 403);
}

$canImport = in_array($role, ['administrator', 'admin', 'superadmin', 'manager', 'digital_marketing', 'operator'], true)
    || (defined('USER_TYPE') && strtolower((string) USER_TYPE) === 'administrator');
if (!$canImport) {
    evJsonResponse(['status' => 'error', 'message' => 'You do not have permission to import events.', 'data' => null], 403);
}

/**
 * Resolve all parent sites in the ancestor hierarchy for $targetSiteId via site_installation.
 *
 * @return array<int, array<string, mixed>>
 */
function evResolveParentSites(mysqli $connection, string $tblPrefix, int $targetSiteId): array
{
    $parents = [];
    $visited = [$targetSiteId => true];
    $frontier = [$targetSiteId];
    $depth = 0;

    while (!empty($frontier) && $depth < 5) {
        $nextFrontier = [];
        $idList = implode(',', array_map('intval', $frontier));
        $sqlInst = "SELECT site_installation_site_id, site_installation_parent_site_id
                    FROM {$tblPrefix}site_installation
                    WHERE site_installation_site_id IN ({$idList})
                      AND site_installation_parent_site_id > 0
                    ORDER BY (site_installation_status = 1) DESC, site_installation_id DESC";
        $resInst = @mysqli_query($connection, $sqlInst);
        if ($resInst) {
            while ($row = mysqli_fetch_assoc($resInst)) {
                $parentId = (int) ($row['site_installation_parent_site_id'] ?? 0);
                if ($parentId > 0 && !isset($visited[$parentId])) {
                    $visited[$parentId] = true;
                    $nextFrontier[] = $parentId;
                    $parents[$parentId] = $depth === 0 ? 'Direct Parent Site' : 'Ancestor Parent Site';
                }
            }
        }
        $frontier = $nextFrontier;
        $depth++;
    }

    if (empty($parents)) {
        return [];
    }

    $parentIdsSql = implode(',', array_map('intval', array_keys($parents)));
    $out = [];
    $sqlSites = "SELECT
                    s.site_id,
                    s.site_name,
                    s.site_domain,
                    s.site_url,
                    (SELECT COUNT(*) FROM {$tblPrefix}event e WHERE e.event_site_id = s.site_id AND e.event_type = 'event') AS event_count
                 FROM {$tblPrefix}site s
                 WHERE s.site_id IN ({$parentIdsSql})
                 ORDER BY FIELD(s.site_id, {$parentIdsSql})";
    $resSites = @mysqli_query($connection, $sqlSites);
    if ($resSites) {
        while ($sRow = mysqli_fetch_assoc($resSites)) {
            $pId = (int) $sRow['site_id'];
            $out[] = [
                'site_id'     => $pId,
                'site_name'   => trim((string) ($sRow['site_name'] ?? '')) !== '' ? (string) $sRow['site_name'] : ('Site #' . $pId),
                'site_domain' => (string) ($sRow['site_domain'] ?? ''),
                'site_url'    => (string) ($sRow['site_url'] ?? ''),
                'relation'    => $parents[$pId] ?? 'Parent Site',
                'event_count' => (int) ($sRow['event_count'] ?? 0),
            ];
        }
    }

    return $out;
}

/**
 * Build signature map of existing local events for duplicate matching.
 *
 * @return array{by_sig: array<string, int>, by_slug: array<string, int>}
 */
function evGetLocalEventIndex(mysqli $connection, string $tblPrefix, int $siteId): array
{
    $bySig = [];
    $bySlug = [];
    $sql = "SELECT e.event_id, e.event_title, e.event_start_date, COALESCE(l.link_url, '') AS link_url
            FROM {$tblPrefix}event e
            LEFT JOIN {$tblPrefix}link l
              ON l.link_relation_id = e.event_id AND l.link_type = 'event' AND l.link_site_id = {$siteId}
            WHERE e.event_site_id = {$siteId} AND e.event_type = 'event'";
    $res = @mysqli_query($connection, $sql);
    if ($res) {
        while ($r = mysqli_fetch_assoc($res)) {
            $eId = (int) $r['event_id'];
            $sig = strtolower(trim((string) ($r['event_title'] ?? ''))) . '|' . trim((string) ($r['event_start_date'] ?? ''));
            $bySig[$sig] = $eId;
            $slug = strtolower(trim((string) ($r['link_url'] ?? ''), '/'));
            if ($slug !== '') {
                $bySlug[$slug] = $eId;
            }
        }
    }
    return ['by_sig' => $bySig, 'by_slug' => $bySlug];
}

/**
 * Find or clone event category from source site into target site.
 */
function evResolveOrCloneCategory(mysqli $connection, string $tblPrefix, int $srcSiteId, int $srcCatId, int $targetSiteId, int $userId, array &$catCache, int &$createdCount): int
{
    if ($srcCatId <= 0) {
        return 0;
    }
    $cacheKey = $srcSiteId . ':' . $srcCatId;
    if (isset($catCache[$cacheKey])) {
        return (int) $catCache[$cacheKey];
    }

    $qSrc = @mysqli_query($connection, "
        SELECT c.category_title, c.category_description, COALESCE(l.link_url, '') AS link_url
        FROM {$tblPrefix}category c
        LEFT JOIN {$tblPrefix}link l ON l.link_relation_id = c.category_id AND l.link_type = 'category' AND l.link_site_id = {$srcSiteId}
        WHERE c.category_id = {$srcCatId} AND c.category_site_id = {$srcSiteId}
        LIMIT 1
    ");
    if (!$qSrc || mysqli_num_rows($qSrc) === 0) {
        $catCache[$cacheKey] = 0;
        return 0;
    }
    $srcCat = mysqli_fetch_assoc($qSrc);
    $catTitle = trim((string) ($srcCat['category_title'] ?? ''));
    if ($catTitle === '' || strtolower($catTitle) === 'uncategorized') {
        $catCache[$cacheKey] = 0;
        return 0;
    }

    $catTitleEsc = mysqli_real_escape_string($connection, $catTitle);
    $catLinkEsc  = mysqli_real_escape_string($connection, trim((string) ($srcCat['link_url'] ?? '')));

    $condSlug = $catLinkEsc !== '' ? "OR l.link_url = '{$catLinkEsc}'" : '';
    $qExisting = @mysqli_query($connection, "
        SELECT c.category_id
        FROM {$tblPrefix}category c
        LEFT JOIN {$tblPrefix}link l ON l.link_relation_id = c.category_id AND l.link_type = 'category' AND l.link_site_id = {$targetSiteId}
        WHERE c.category_site_id = {$targetSiteId}
          AND c.category_type = 'event'
          AND (LOWER(TRIM(c.category_title)) = LOWER('{$catTitleEsc}') {$condSlug})
        LIMIT 1
    ");
    if ($qExisting && ($exRow = mysqli_fetch_assoc($qExisting))) {
        $catCache[$cacheKey] = (int) $exRow['category_id'];
        return (int) $exRow['category_id'];
    }

    $descEsc = mysqli_real_escape_string($connection, (string) ($srcCat['category_description'] ?? ''));
    mysqli_query($connection, "
        INSERT INTO {$tblPrefix}category
        (category_parent_id, category_thumbnail, category_image, category_title, category_description, category_site_id, category_owner_id, category_type, category_deletable, category_status)
        VALUES (0, '', '', '{$catTitleEsc}', '{$descEsc}', {$targetSiteId}, {$userId}, 'event', 1, 1)
    ");
    $newCatId = (int) mysqli_insert_id($connection);
    if ($newCatId > 0) {
        $createdCount++;
        $catSlug = trim((string) ($srcCat['link_url'] ?? ''));
        if ($catSlug === '') {
            $catSlug = '/category/' . evSlugify($catTitle) . '/';
        }
        $catSlugEsc = mysqli_real_escape_string($connection, $catSlug);
        $chkLnk = mysqli_query($connection, "SELECT link_id FROM {$tblPrefix}link WHERE link_url = '{$catSlugEsc}' AND link_site_id = {$targetSiteId} LIMIT 1");
        if ($chkLnk && mysqli_num_rows($chkLnk) > 0) {
            $catSlug = rtrim($catSlug, '/') . '-' . $newCatId . '/';
            $catSlugEsc = mysqli_real_escape_string($connection, $catSlug);
        }
        mysqli_query($connection, "
            INSERT INTO {$tblPrefix}link (link_url, link_relation_id, link_status, link_type, link_is_featured, link_index, link_owner_id, link_site_id, link_creation, link_published)
            VALUES ('{$catSlugEsc}', {$newCatId}, 200, 'category', 0, '', {$userId}, {$targetSiteId}, NOW(), NOW())
        ");
        $newLnkId = (int) mysqli_insert_id($connection);
        if ($newLnkId > 0) {
            mysqli_query($connection, "
                INSERT INTO {$tblPrefix}meta
                (meta_relation_id, meta_site_id, meta_relation_tag, meta_title, meta_type, meta_description, meta_canonical, meta_keyword, meta_robots, meta_geo_position, meta_geo_place_name, meta_geo_region, fb_img, fb_title, fb_desc, tw_img, tw_title, tw_desc)
                VALUES ({$newLnkId}, {$targetSiteId}, '', '{$catTitleEsc}', 'category', '{$descEsc}', '', '', 'index, follow', '', '', '', '', '', '', '', '', '')
            ");
        }
    }

    $catCache[$cacheKey] = $newCatId;
    return $newCatId;
}

function evInsertEventInventory(mysqli $connection, string $tblPrefix, int $eventId, int $siteId, array $inv): void
{
    mysqli_query($connection, "
        INSERT INTO {$tblPrefix}inventory
        (inventory_relation_id, inventory_site_id, inventory_qr, inventory_sku, inventory_currency, inventory_currency_symbol, inventory_price, inventory_mrp, inventory_tax_status, inventory_tax_rate, inventory_in_stock, inventory_current_stock, inventory_stock, inventory_backorder, inventory_stock_notice, inventory_weight, inventory_lenght, inventory_width, inventory_height, inventory_status, inventory_variation, inventory_addons, inventory_update, inventory_type)
        VALUES ({$eventId}, {$siteId}, '', '{$inv['sku']}', '{$inv['currency']}', '{$inv['symbol']}', '{$inv['price']}', '{$inv['mrp']}', {$inv['tax_status']}, {$inv['tax_rate']}, {$inv['in_stock']}, '{$inv['seats_left']}', {$inv['capacity']}, {$inv['backorder']}, 0, '', '', '', '', 1, '', '', NOW(), 'event')
    ");
}

function evInsertEventMeta(mysqli $connection, string $tblPrefix, int $linkId, int $siteId, array $meta): void
{
    mysqli_query($connection, "
        INSERT INTO {$tblPrefix}meta
        (meta_relation_id, meta_site_id, meta_relation_tag, meta_title, meta_type, meta_description, meta_canonical, meta_keyword, meta_robots, meta_geo_position, meta_geo_place_name, meta_geo_region, fb_img, fb_title, fb_desc, tw_img, tw_title, tw_desc)
        VALUES ({$linkId}, {$siteId}, '{$meta['rec_tag']}', '{$meta['title']}', 'event', '{$meta['desc']}', '{$meta['canon']}', '{$meta['keyword']}', '{$meta['robots']}', '', '', '', '{$meta['fb_img']}', '{$meta['fb_title']}', '{$meta['fb_desc']}', '{$meta['tw_img']}', '{$meta['tw_title']}', '{$meta['tw_desc']}')
    ");
}

function evSyncEventTags(mysqli $connection, string $tblPrefix, int $srcEventId, int $srcSiteId, int $targetEventId, int $targetSiteId, int $userId): void
{
    mysqli_query($connection, "DELETE FROM {$tblPrefix}tag WHERE tag_relation_id = {$targetEventId} AND tag_type = 'event' AND tag_site_id = {$targetSiteId}");
    $tRes = @mysqli_query($connection, "SELECT tag_title, tag_image, tag_description FROM {$tblPrefix}tag WHERE tag_relation_id = {$srcEventId} AND tag_type = 'event' AND tag_site_id = {$srcSiteId}");
    if ($tRes) {
        while ($tRow = mysqli_fetch_assoc($tRes)) {
            $tTitle = mysqli_real_escape_string($connection, (string) $tRow['tag_title']);
            $tImg   = mysqli_real_escape_string($connection, (string) ($tRow['tag_image'] ?? ''));
            $tDesc  = mysqli_real_escape_string($connection, (string) ($tRow['tag_description'] ?? ''));
            mysqli_query($connection, "INSERT INTO {$tblPrefix}tag (tag_title, tag_image, tag_description, tag_relation_id, tag_owner_id, tag_site_id, tag_type) VALUES ('{$tTitle}', '{$tImg}', '{$tDesc}', {$targetEventId}, {$userId}, {$targetSiteId}, 'event')");
        }
    }
}

$parentSites = evResolveParentSites($connection, $tblPrefix, $siteId);
$allowedParentMap = [];
foreach ($parentSites as $ps) {
    $allowedParentMap[(int) $ps['site_id']] = $ps;
}

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

if ($method === 'GET') {
    $sourceFilterRaw = trim((string) ($_GET['source_site_id'] ?? 'all'));
    $search          = trim((string) ($_GET['search'] ?? ''));
    $statusFilter    = strtolower(trim((string) ($_GET['status'] ?? 'all')));

    $targetSiteIds = [];
    if ($sourceFilterRaw !== '' && $sourceFilterRaw !== 'all' && ctype_digit($sourceFilterRaw)) {
        $reqParentId = (int) $sourceFilterRaw;
        if (isset($allowedParentMap[$reqParentId])) {
            $targetSiteIds = [$reqParentId];
        } else {
            evJsonResponse(['status' => 'error', 'message' => 'Requested source site is not a linked parent site.', 'data' => null], 403);
        }
    } else {
        $targetSiteIds = array_keys($allowedParentMap);
    }

    if (empty($targetSiteIds)) {
        evJsonResponse([
            'status'  => 200,
            'message' => 'No parent site linked to this workspace.',
            'data'    => [
                'parent_sites' => [],
                'events'       => [],
                'summary'      => [
                    'parent_site_count'   => 0,
                    'total_parent_events' => 0,
                    'new_count'           => 0,
                    'existing_count'      => 0,
                ],
            ],
        ]);
    }

    $localIdx = evGetLocalEventIndex($connection, $tblPrefix, $siteId);
    $idsSql = implode(',', array_map('intval', $targetSiteIds));

    $where = ["e.event_site_id IN ({$idsSql})", "e.event_type = 'event'"];
    if ($statusFilter === 'published' || $statusFilter === '1') {
        $where[] = 'e.event_status = 1';
    } elseif ($statusFilter === 'draft' || $statusFilter === '0') {
        $where[] = 'e.event_status = 0';
    }
    if ($search !== '') {
        $sEsc = mysqli_real_escape_string($connection, $search);
        $where[] = "(e.event_title LIKE '%{$sEsc}%' OR e.event_location LIKE '%{$sEsc}%' OR c.category_title LIKE '%{$sEsc}%')";
    }
    $whereSql = implode(' AND ', $where);

    $sqlEvents = "
        SELECT
            e.event_id,
            e.event_parent_id,
            e.event_site_id,
            e.event_title,
            e.event_start_date,
            e.event_start_time,
            e.event_end_time,
            e.event_location,
            e.event_image,
            e.event_thumbnail,
            e.event_status,
            COALESCE(NULLIF(TRIM(c.category_title), ''), 'General Event') AS category_title,
            COALESCE(inv.inventory_price, 0) AS price,
            COALESCE(inv.inventory_stock, 0) AS capacity,
            COALESCE(l.link_url, '') AS link_url,
            COALESCE(m.meta_relation_tag, '') AS recurrence_json
        FROM {$tblPrefix}event e
        LEFT JOIN {$tblPrefix}category c ON c.category_id = e.event_category AND c.category_site_id = e.event_site_id
        LEFT JOIN {$tblPrefix}inventory inv ON inv.inventory_relation_id = e.event_id AND inv.inventory_type = 'event' AND inv.inventory_site_id = e.event_site_id
        LEFT JOIN {$tblPrefix}link l ON l.link_relation_id = e.event_id AND l.link_type = 'event' AND l.link_site_id = e.event_site_id
        LEFT JOIN {$tblPrefix}meta m ON m.meta_relation_id = l.link_id AND m.meta_site_id = e.event_site_id
        WHERE {$whereSql}
        ORDER BY FIELD(e.event_site_id, {$idsSql}), (e.event_parent_id = 0) DESC, e.event_start_date DESC, e.event_id DESC
    ";

    $events = [];
    $newCount = 0;
    $existingCount = 0;

    $resEv = @mysqli_query($connection, $sqlEvents);
    if ($resEv) {
        while ($row = mysqli_fetch_assoc($resEv)) {
            $srcSid = (int) $row['event_site_id'];
            $srcMeta = $allowedParentMap[$srcSid] ?? [];
            $title = (string) ($row['event_title'] ?? '');
            $sDate = (string) ($row['event_start_date'] ?? '');
            $slug  = strtolower(trim((string) ($row['link_url'] ?? ''), '/'));
            $sig   = strtolower(trim($title)) . '|' . trim($sDate);

            $localId = $localIdx['by_sig'][$sig] ?? ($slug !== '' && isset($localIdx['by_slug'][$slug]) ? $localIdx['by_slug'][$slug] : 0);
            $alreadyImported = ($localId > 0);
            if ($alreadyImported) {
                $existingCount++;
            } else {
                $newCount++;
            }

            $recData = json_decode((string) ($row['recurrence_json'] ?? ''), true);
            $isRepeatable = (is_array($recData) && !empty($recData['is_repeatable'])) ? 1 : 0;

            $events[] = [
                'item_key'           => $srcSid . ':' . (int) $row['event_id'],
                'event_id'           => (int) $row['event_id'],
                'parent_event_id'    => (int) ($row['event_parent_id'] ?? 0),
                'source_site_id'     => $srcSid,
                'source_site_name'   => (string) ($srcMeta['site_name'] ?? ('Site #' . $srcSid)),
                'source_site_domain' => (string) ($srcMeta['site_domain'] ?? ''),
                'title'              => $title,
                'category'           => (string) ($row['category_title'] ?? 'General Event'),
                'start_date'         => ($sDate && $sDate !== '0000-00-00') ? $sDate : '',
                'start_time'         => substr((string) ($row['event_start_time'] ?? ''), 0, 5),
                'location'           => (string) ($row['event_location'] ?? ''),
                'image'              => (string) ($row['event_thumbnail'] ?: ($row['event_image'] ?? '')),
                'price'              => (float) ($row['price'] ?? 0),
                'capacity'           => (int) ($row['capacity'] ?? 0),
                'status'             => (int) ($row['event_status'] ?? 1),
                'is_repeatable'      => $isRepeatable,
                'already_imported'   => $alreadyImported,
                'local_event_id'     => $localId,
            ];
        }
    }

    evJsonResponse([
        'status'  => 200,
        'message' => 'Parent site events loaded.',
        'data'    => [
            'parent_sites' => $parentSites,
            'events'       => $events,
            'summary'      => [
                'parent_site_count'   => count($parentSites),
                'total_parent_events' => count($events),
                'new_count'           => $newCount,
                'existing_count'      => $existingCount,
            ],
        ],
    ]);
}

if ($method === 'POST') {
    $input = evGetRequestInput();
    $sourceFilterRaw = trim((string) ($input['source_site_id'] ?? 'all'));
    $mode            = strtolower(trim((string) ($input['mode'] ?? 'skip')));
    $importStatus    = strtolower(trim((string) ($input['import_status'] ?? 'keep')));
    $rawItems        = $input['items'] ?? ($input['event_keys'] ?? 'all');

    if (!in_array($mode, ['skip', 'overwrite'], true)) {
        $mode = 'skip';
    }
    if (!in_array($importStatus, ['keep', 'draft', 'published'], true)) {
        $importStatus = 'keep';
    }

    if (empty($allowedParentMap)) {
        evJsonResponse(['status' => 'error', 'message' => 'No parent site is linked to import events from.', 'data' => null], 404);
    }

    $targetSiteIds = [];
    if ($sourceFilterRaw !== '' && $sourceFilterRaw !== 'all' && ctype_digit((string) $sourceFilterRaw)) {
        $reqParentId = (int) $sourceFilterRaw;
        if (!isset($allowedParentMap[$reqParentId])) {
            evJsonResponse(['status' => 'error', 'message' => 'Invalid parent site specified.', 'data' => null], 403);
        }
        $targetSiteIds = [$reqParentId];
    } else {
        $targetSiteIds = array_keys($allowedParentMap);
    }

    $selectedPairs = null; // null => import all from targetSiteIds
    if (is_array($rawItems)) {
        $selectedPairs = [];
        foreach ($rawItems as $rawItem) {
            if (is_string($rawItem) && strpos($rawItem, ':') !== false) {
                list($sSid, $sEid) = explode(':', $rawItem, 2);
                $sidInt = (int) $sSid;
                $eidInt = (int) $sEid;
                if (isset($allowedParentMap[$sidInt]) && $eidInt > 0) {
                    $selectedPairs[$sidInt . ':' . $eidInt] = true;
                }
            }
        }
        if (empty($selectedPairs)) {
            evJsonResponse(['status' => 'error', 'message' => 'Please select at least one valid parent event to import.', 'data' => null], 422);
        }
    }

    $idsSql = implode(',', array_map('intval', $targetSiteIds));
    $sqlFetchAll = "
        SELECT
            e.*,
            inv.inventory_sku, inv.inventory_currency, inv.inventory_currency_symbol,
            inv.inventory_price, inv.inventory_mrp, inv.inventory_tax_status,
            inv.inventory_tax_rate, inv.inventory_in_stock, inv.inventory_backorder,
            inv.inventory_stock, inv.inventory_current_stock,
            l.link_url AS src_link_url, l.link_status AS src_link_status, l.link_is_featured AS src_link_featured,
            m.meta_title, m.meta_description, m.meta_keyword, m.meta_canonical, m.meta_robots,
            m.meta_relation_tag, m.fb_img, m.fb_title, m.fb_desc, m.tw_img, m.tw_title, m.tw_desc
        FROM {$tblPrefix}event e
        LEFT JOIN {$tblPrefix}inventory inv ON inv.inventory_relation_id = e.event_id AND inv.inventory_type = 'event' AND inv.inventory_site_id = e.event_site_id
        LEFT JOIN {$tblPrefix}link l ON l.link_relation_id = e.event_id AND l.link_type = 'event' AND l.link_site_id = e.event_site_id
        LEFT JOIN {$tblPrefix}meta m ON m.meta_relation_id = l.link_id AND m.meta_site_id = e.event_site_id
        WHERE e.event_site_id IN ({$idsSql})
          AND e.event_type = 'event'
        ORDER BY FIELD(e.event_site_id, {$idsSql}), (e.event_parent_id = 0) DESC, e.event_id ASC
    ";

    $srcRows = [];
    $resSrc = @mysqli_query($connection, $sqlFetchAll);
    if ($resSrc) {
        while ($r = mysqli_fetch_assoc($resSrc)) {
            $pairKey = (int) $r['event_site_id'] . ':' . (int) $r['event_id'];
            if ($selectedPairs !== null && !isset($selectedPairs[$pairKey])) {
                continue;
            }
            $srcRows[] = $r;
        }
    }

    if (empty($srcRows)) {
        evJsonResponse(['status' => 'error', 'message' => 'No matching parent site events found to import.', 'data' => null], 404);
    }

    $localIdx = evGetLocalEventIndex($connection, $tblPrefix, $siteId);
    $catCache = [];
    $eventIdMap = [];
    $importedCount = 0;
    $updatedCount = 0;
    $skippedCount = 0;
    $categoriesCreated = 0;

    mysqli_begin_transaction($connection);
    try {
        foreach ($srcRows as $src) {
            $srcSiteId  = (int) $src['event_site_id'];
            $srcEventId = (int) $src['event_id'];
            $srcParent  = (int) ($src['event_parent_id'] ?? 0);
            $title      = trim((string) ($src['event_title'] ?? ''));
            $startDate  = trim((string) ($src['event_start_date'] ?? '0000-00-00'));
            $srcSlug    = trim((string) ($src['src_link_url'] ?? ''));

            if ($title === '') {
                $skippedCount++;
                continue;
            }

            $sig = strtolower($title) . '|' . $startDate;
            $slugNorm = strtolower(trim($srcSlug, '/'));
            $existingTargetId = $localIdx['by_sig'][$sig] ?? ($slugNorm !== '' && isset($localIdx['by_slug'][$slugNorm]) ? $localIdx['by_slug'][$slugNorm] : 0);

            if ($existingTargetId > 0 && $mode === 'skip') {
                $eventIdMap[$srcSiteId . ':' . $srcEventId] = $existingTargetId;
                $skippedCount++;
                continue;
            }

            $targetCatId = evResolveOrCloneCategory(
                $connection,
                $tblPrefix,
                $srcSiteId,
                (int) ($src['event_category'] ?? 0),
                $siteId,
                $userId,
                $catCache,
                $categoriesCreated
            );

            $finalStatus = (int) ($src['event_status'] ?? 1);
            if ($importStatus === 'draft') {
                $finalStatus = 0;
            } elseif ($importStatus === 'published') {
                $finalStatus = 1;
            }
            $linkStatus = ($finalStatus === 1) ? 200 : 0;

            $targetParentEventId = ($srcParent > 0 && isset($eventIdMap[$srcSiteId . ':' . $srcParent]))
                ? (int) $eventIdMap[$srcSiteId . ':' . $srcParent]
                : 0;

            $imgEsc       = mysqli_real_escape_string($connection, (string) ($src['event_image'] ?? ''));
            $thumbEsc     = mysqli_real_escape_string($connection, (string) ($src['event_thumbnail'] ?: ($src['event_image'] ?? '')));
            $titleEsc     = mysqli_real_escape_string($connection, $title);
            $descEsc      = mysqli_real_escape_string($connection, (string) ($src['event_description'] ?? ''));
            $highlightEsc = mysqli_real_escape_string($connection, (string) ($src['event_highlight'] ?? ''));
            $imgListEsc   = mysqli_real_escape_string($connection, (string) ($src['event_image_list'] ?? ''));
            $dateEsc      = mysqli_real_escape_string($connection, $startDate ?: '0000-00-00');
            $stTimeEsc    = mysqli_real_escape_string($connection, (string) ($src['event_start_time'] ?? '00:00:00'));
            $endTimeEsc   = mysqli_real_escape_string($connection, (string) ($src['event_end_time'] ?? '00:00:00'));
            $locEsc       = mysqli_real_escape_string($connection, (string) ($src['event_location'] ?? ''));
            $mapEsc       = mysqli_real_escape_string($connection, (string) ($src['event_map'] ?? ''));
            $galVal       = trim((string) ($src['event_gallery'] ?? ''));
            $galEsc       = mysqli_real_escape_string($connection, $galVal !== '' ? $galVal : '[]');

            $skuEsc       = mysqli_real_escape_string($connection, (string) ($src['inventory_sku'] ?? ''));
            $currEsc      = mysqli_real_escape_string($connection, (string) ($src['inventory_currency'] ?: 'INR'));
            $currSymEsc   = mysqli_real_escape_string($connection, (string) ($src['inventory_currency_symbol'] ?: '₹'));
            $price        = (float) ($src['inventory_price'] ?? 0);
            $mrp          = (float) ($src['inventory_mrp'] ?? $price);
            $taxStatus    = (int) ($src['inventory_tax_status'] ?? 0);
            $taxRate      = (int) ($src['inventory_tax_rate'] ?? 0);
            $inStock      = isset($src['inventory_in_stock']) ? (int) $src['inventory_in_stock'] : 1;
            $backorder    = (int) ($src['inventory_backorder'] ?? 0);
            $capacity     = (int) ($src['inventory_stock'] ?? 0);
            $seatsLeft    = mysqli_real_escape_string($connection, (string) ($src['inventory_current_stock'] ?? $capacity));
            $isFeatured   = (int) ($src['src_link_featured'] ?? 0);

            $metaTitleEsc = mysqli_real_escape_string($connection, (string) ($src['meta_title'] ?: $title));
            $metaDescEsc  = mysqli_real_escape_string($connection, (string) ($src['meta_description'] ?? ''));
            $metaKeyEsc   = mysqli_real_escape_string($connection, (string) ($src['meta_keyword'] ?? ''));
            $canonEsc     = mysqli_real_escape_string($connection, (string) ($src['meta_canonical'] ?? ''));
            $robotsEsc    = mysqli_real_escape_string($connection, (string) ($src['meta_robots'] ?: 'index, follow'));
            $recTagEsc    = mysqli_real_escape_string($connection, (string) ($src['meta_relation_tag'] ?: '{"is_repeatable":0}'));
            $fbImgEsc     = mysqli_real_escape_string($connection, (string) ($src['fb_img'] ?? ''));
            $fbTitleEsc   = mysqli_real_escape_string($connection, (string) ($src['fb_title'] ?: ($src['meta_title'] ?: $title)));
            $fbDescEsc    = mysqli_real_escape_string($connection, (string) ($src['fb_desc'] ?? ''));
            $twImgEsc     = mysqli_real_escape_string($connection, (string) ($src['tw_img'] ?? ''));
            $twTitleEsc   = mysqli_real_escape_string($connection, (string) ($src['tw_title'] ?: ($src['meta_title'] ?: $title)));
            $twDescEsc    = mysqli_real_escape_string($connection, (string) ($src['tw_desc'] ?? ''));

            $invPayload = [
                'sku'        => $skuEsc,
                'currency'   => $currEsc,
                'symbol'     => $currSymEsc,
                'price'      => $price,
                'mrp'        => $mrp,
                'tax_status' => $taxStatus,
                'tax_rate'   => $taxRate,
                'in_stock'   => $inStock,
                'backorder'  => $backorder,
                'capacity'   => $capacity,
                'seats_left' => $seatsLeft,
            ];

            $metaPayload = [
                'title'    => $metaTitleEsc,
                'desc'     => $metaDescEsc,
                'keyword'  => $metaKeyEsc,
                'canon'    => $canonEsc,
                'robots'   => $robotsEsc,
                'rec_tag'  => $recTagEsc,
                'fb_img'   => $fbImgEsc,
                'fb_title' => $fbTitleEsc,
                'fb_desc'  => $fbDescEsc,
                'tw_img'   => $twImgEsc,
                'tw_title' => $twTitleEsc,
                'tw_desc'  => $twDescEsc,
            ];

            if ($existingTargetId > 0 && $mode === 'overwrite') {
                mysqli_query($connection, "
                    UPDATE {$tblPrefix}event SET
                        event_image = '{$imgEsc}',
                        event_thumbnail = '{$thumbEsc}',
                        event_title = '{$titleEsc}',
                        event_description = '{$descEsc}',
                        event_highlight = '{$highlightEsc}',
                        event_image_list = '{$imgListEsc}',
                        event_category = {$targetCatId},
                        event_start_date = '{$dateEsc}',
                        event_start_time = '{$stTimeEsc}',
                        event_end_time = '{$endTimeEsc}',
                        event_location = '{$locEsc}',
                        event_map = '{$mapEsc}',
                        event_gallery = '{$galEsc}',
                        event_status = {$finalStatus}
                    WHERE event_id = {$existingTargetId} AND event_site_id = {$siteId}
                ");

                $invChk = mysqli_query($connection, "SELECT inventory_id FROM {$tblPrefix}inventory WHERE inventory_relation_id = {$existingTargetId} AND inventory_type = 'event' AND inventory_site_id = {$siteId} LIMIT 1");
                if ($invChk && mysqli_num_rows($invChk) > 0) {
                    mysqli_query($connection, "
                        UPDATE {$tblPrefix}inventory SET
                            inventory_sku = '{$skuEsc}',
                            inventory_price = '{$price}',
                            inventory_mrp = '{$mrp}',
                            inventory_tax_status = {$taxStatus},
                            inventory_tax_rate = {$taxRate},
                            inventory_in_stock = {$inStock},
                            inventory_backorder = {$backorder},
                            inventory_stock = {$capacity},
                            inventory_current_stock = '{$seatsLeft}',
                            inventory_status = 1,
                            inventory_update = NOW()
                        WHERE inventory_relation_id = {$existingTargetId} AND inventory_type = 'event' AND inventory_site_id = {$siteId}
                    ");
                } else {
                    evInsertEventInventory($connection, $tblPrefix, $existingTargetId, $siteId, $invPayload);
                }

                $linkId = 0;
                $lnkChk = mysqli_query($connection, "SELECT link_id FROM {$tblPrefix}link WHERE link_relation_id = {$existingTargetId} AND link_type = 'event' AND link_site_id = {$siteId} LIMIT 1");
                if ($lnkChk && ($lRow = mysqli_fetch_assoc($lnkChk))) {
                    $linkId = (int) $lRow['link_id'];
                    mysqli_query($connection, "UPDATE {$tblPrefix}link SET link_status = {$linkStatus}, link_is_featured = {$isFeatured}, link_modified = NOW() WHERE link_id = {$linkId} AND link_site_id = {$siteId}");
                }
                if ($linkId > 0) {
                    $mChk = mysqli_query($connection, "SELECT meta_id FROM {$tblPrefix}meta WHERE meta_relation_id = {$linkId} AND meta_site_id = {$siteId} LIMIT 1");
                    if ($mChk && mysqli_num_rows($mChk) > 0) {
                        mysqli_query($connection, "
                            UPDATE {$tblPrefix}meta SET
                                meta_title = '{$metaTitleEsc}', meta_description = '{$metaDescEsc}', meta_keyword = '{$metaKeyEsc}',
                                meta_canonical = '{$canonEsc}', meta_robots = '{$robotsEsc}', meta_relation_tag = '{$recTagEsc}',
                                fb_img = '{$fbImgEsc}', fb_title = '{$fbTitleEsc}', fb_desc = '{$fbDescEsc}',
                                tw_img = '{$twImgEsc}', tw_title = '{$twTitleEsc}', tw_desc = '{$twDescEsc}'
                            WHERE meta_relation_id = {$linkId} AND meta_site_id = {$siteId}
                        ");
                    } else {
                        evInsertEventMeta($connection, $tblPrefix, $linkId, $siteId, $metaPayload);
                    }
                }

                evSyncEventTags($connection, $tblPrefix, $srcEventId, $srcSiteId, $existingTargetId, $siteId, $userId);

                $eventIdMap[$srcSiteId . ':' . $srcEventId] = $existingTargetId;
                $updatedCount++;
            } else {
                $okIns = mysqli_query($connection, "
                    INSERT INTO {$tblPrefix}event
                    (event_parent_id, event_site_id, event_image, event_thumbnail, event_title, event_description, event_highlight, event_image_list, event_start_date, event_start_time, event_end_time, event_location, event_map, event_category, event_owner_id, event_status, event_type, event_gallery)
                    VALUES ({$targetParentEventId}, {$siteId}, '{$imgEsc}', '{$thumbEsc}', '{$titleEsc}', '{$descEsc}', '{$highlightEsc}', '{$imgListEsc}', '{$dateEsc}', '{$stTimeEsc}', '{$endTimeEsc}', '{$locEsc}', '{$mapEsc}', {$targetCatId}, {$userId}, {$finalStatus}, 'event', '{$galEsc}')
                ");
                if (!$okIns) {
                    throw new Exception('Unable to insert event "' . $title . '".');
                }
                $newEventId = (int) mysqli_insert_id($connection);

                evInsertEventInventory($connection, $tblPrefix, $newEventId, $siteId, $invPayload);

                $slugUrl = $srcSlug !== '' ? ('/' . ltrim($srcSlug, '/')) : ('/events/' . evSlugify($title) . '/');
                $slugEsc = mysqli_real_escape_string($connection, $slugUrl);
                $chkSlug = mysqli_query($connection, "SELECT link_id FROM {$tblPrefix}link WHERE link_url = '{$slugEsc}' AND link_site_id = {$siteId} LIMIT 1");
                if ($chkSlug && mysqli_num_rows($chkSlug) > 0) {
                    $slugUrl = rtrim($slugUrl, '/') . '-' . $newEventId . '/';
                    $slugEsc = mysqli_real_escape_string($connection, $slugUrl);
                }

                mysqli_query($connection, "
                    INSERT INTO {$tblPrefix}link (link_url, link_relation_id, link_status, link_type, link_is_featured, link_index, link_owner_id, link_site_id, link_creation, link_published)
                    VALUES ('{$slugEsc}', {$newEventId}, {$linkStatus}, 'event', {$isFeatured}, '', {$userId}, {$siteId}, NOW(), NOW())
                ");
                $newLinkId = (int) mysqli_insert_id($connection);
                if ($newLinkId > 0) {
                    evInsertEventMeta($connection, $tblPrefix, $newLinkId, $siteId, $metaPayload);
                }

                evSyncEventTags($connection, $tblPrefix, $srcEventId, $srcSiteId, $newEventId, $siteId, $userId);

                $eventIdMap[$srcSiteId . ':' . $srcEventId] = $newEventId;
                $localIdx['by_sig'][$sig] = $newEventId;
                $localIdx['by_slug'][strtolower(trim($slugUrl, '/'))] = $newEventId;
                $importedCount++;
            }
        }

        mysqli_commit($connection);

        $parts = [];
        if ($importedCount > 0) {
            $parts[] = "{$importedCount} imported";
        }
        if ($updatedCount > 0) {
            $parts[] = "{$updatedCount} updated";
        }
        if ($skippedCount > 0) {
            $parts[] = "{$skippedCount} skipped";
        }
        $summaryMsg = !empty($parts)
            ? 'Parent events sync complete: ' . implode(', ', $parts) . '.'
            : 'No changes needed; matching events already exist.';

        evJsonResponse([
            'status'  => 200,
            'message' => $summaryMsg,
            'data'    => [
                'imported_count'     => $importedCount,
                'updated_count'      => $updatedCount,
                'skipped_count'      => $skippedCount,
                'categories_created' => $categoriesCreated,
            ],
        ]);
    } catch (Throwable $e) {
        mysqli_rollback($connection);
        evJsonResponse(['status' => 'error', 'message' => 'Unable to complete parent events import.', 'data' => null], 500);
    }
}

evJsonResponse(['status' => 'error', 'message' => 'Method Not Allowed.', 'data' => null], 405);
