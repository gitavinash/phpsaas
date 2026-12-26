<?php

/**
 * V3 Create / Update Event API
 * Endpoint: POST /api/v3/events/save/
 */

header("Content-Type: application/json; charset=utf-8");

require_once __DIR__ . '/_common.php';
require_once LOGIN_CHECK;

$ctx = evGetContext($connection);
$tblPrefix = $ctx['tblPrefix'];
$siteId    = $ctx['siteId'];
$userId    = $ctx['userId'];

if ($siteId <= 0) {
    evJsonResponse(['status' => 'error', 'message' => 'Invalid site context.', 'data' => null], 403);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    evJsonResponse(['status' => 'error', 'message' => 'Method Not Allowed. Use POST.', 'data' => null], 405);
}

$input = evGetRequestInput();

$eventId     = evDecodeId($input['id'] ?? 0);
$title       = trim((string)($input['title'] ?? ''));
$categoryId  = evDecodeId($input['category_id'] ?? 0);
$slugInput   = trim((string)($input['slug'] ?? ''));
$highlight   = trim((string)($input['highlight'] ?? ''));
$description = trim((string)($input['description'] ?? ''));
$startDate   = trim((string)($input['start_date'] ?? ''));
$startTime   = trim((string)($input['start_time'] ?? ''));
$endTime     = trim((string)($input['end_time'] ?? ''));
$location    = trim((string)($input['location'] ?? ''));
$mapEmbed    = trim((string)($input['map_embed'] ?? ''));
$status      = isset($input['status']) ? (int)$input['status'] : 1;
$isFeatured  = !empty($input['is_featured']) ? 1 : 0;
$price       = is_numeric($input['price'] ?? null) ? (float)$input['price'] : 0.0;
$mrp         = is_numeric($input['mrp'] ?? null) ? (float)$input['mrp'] : $price;
$capacity    = isset($input['capacity']) && is_numeric($input['capacity']) ? max(0, (int)$input['capacity']) : 0;
$seatsLeft   = isset($input['seats_left']) && is_numeric($input['seats_left']) ? max(0, (int)$input['seats_left']) : $capacity;
$sku         = trim((string)($input['sku'] ?? ''));
$inStock     = isset($input['in_stock']) ? ((int)$input['in_stock'] ? 1 : 0) : 1;
$backorder   = isset($input['backorder']) ? ((int)$input['backorder'] ? 1 : 0) : 0;
$taxStatus   = isset($input['tax_status']) ? ((int)$input['tax_status'] ? 1 : 0) : 0;
$taxRate     = isset($input['tax_rate']) ? max(0, (int)$input['tax_rate']) : 0;
$tagsCsv     = trim((string)($input['tags'] ?? ''));

$rawMetaTitle = trim((string)($input['meta_title'] ?? ''));
$rawMetaDesc  = trim((string)($input['meta_desc'] ?? ''));
$metaTitle    = ($rawMetaTitle !== '') ? $rawMetaTitle : $title;
$metaDesc     = ($rawMetaDesc !== '') ? $rawMetaDesc : $highlight;
$metaKey      = trim((string)($input['meta_key'] ?? ''));
$canonical    = trim((string)($input['canonical'] ?? ''));
$robots       = trim((string)($input['robots'] ?? 'index, follow'));

$rawFbTitle   = trim((string)($input['fb_title'] ?? ''));
$rawFbDesc    = trim((string)($input['fb_desc'] ?? ''));
$fbTitle      = ($rawFbTitle !== '') ? $rawFbTitle : $metaTitle;
$fbDesc       = ($rawFbDesc !== '') ? $rawFbDesc : $metaDesc;

$rawTwTitle   = trim((string)($input['tw_title'] ?? ''));
$rawTwDesc    = trim((string)($input['tw_desc'] ?? ''));
$twTitle      = ($rawTwTitle !== '') ? $rawTwTitle : $metaTitle;
$twDesc       = ($rawTwDesc !== '') ? $rawTwDesc : $metaDesc;

$isRepeatable  = !empty($input['is_repeatable']) ? 1 : 0;
$repeatFreq    = strtolower(trim((string)($input['repeat_frequency'] ?? 'weekly')));
if (!in_array($repeatFreq, ['daily', 'weekly', 'biweekly', 'monthly', 'yearly'], true)) {
    $repeatFreq = 'weekly';
}
$repeatCount   = isset($input['repeat_count']) && is_numeric($input['repeat_count']) ? min(52, max(1, (int)$input['repeat_count'])) : 4;
$repeatUntilRaw = trim((string)($input['repeat_until'] ?? ''));
$repeatUntilSql = '';
if ($repeatUntilRaw !== '') {
    $tsU = strtotime(str_replace('/', '-', $repeatUntilRaw));
    if ($tsU !== false) {
        $repeatUntilSql = date('Y-m-d', $tsU);
    }
}
$repeatDaysRaw = $input['repeat_days'] ?? [];
$repeatDays = [];
if (is_array($repeatDaysRaw)) {
    foreach ($repeatDaysRaw as $dVal) {
        $dInt = (int)$dVal;
        if ($dInt >= 0 && $dInt <= 6 && !in_array($dInt, $repeatDays, true)) {
            $repeatDays[] = $dInt;
        }
    }
    sort($repeatDays);
}
$genOccurrences = !empty($input['generate_occurrences']) ? 1 : 0;

$recurrencePayload = $isRepeatable ? [
    'is_repeatable' => 1,
    'frequency'     => $repeatFreq,
    'count'         => $repeatCount,
    'until'         => $repeatUntilSql,
    'days'          => $repeatDays,
] : ['is_repeatable' => 0];
$recurrenceJsonEsc = mysqli_real_escape_string($connection, json_encode($recurrencePayload));

function evComputeOccurrenceDates($startDateSql, $freq, $totalCount, $untilSql, $weekdays)
{
    if ($startDateSql === '0000-00-00' || !$startDateSql) {
        return [];
    }
    $needed = max(0, min(51, $totalCount - 1));
    $startTs = strtotime($startDateSql);
    if ($startTs === false) {
        return [];
    }
    $untilTs = ($untilSql !== '') ? strtotime($untilSql) : false;
    if ($untilTs !== false && $untilTs <= $startTs) {
        return [];
    }
    // If until date provided without high count, allow up to 51 dates bounded by until
    $maxGen = ($untilTs !== false) ? 51 : $needed;
    if ($maxGen <= 0) {
        return [];
    }

    $dates = [];
    if ($freq === 'weekly' && !empty($weekdays)) {
        $cursor = strtotime('+1 day', $startTs);
        $guard = 0;
        while (count($dates) < $maxGen && $guard < 730) {
            if ($untilTs !== false && $cursor > $untilTs) {
                break;
            }
            if (in_array((int)date('w', $cursor), $weekdays, true)) {
                $dates[] = date('Y-m-d', $cursor);
            }
            $cursor = strtotime('+1 day', $cursor);
            $guard++;
        }
        return $dates;
    }

    $stepExpr = '+7 days';
    switch ($freq) {
        case 'daily':    $stepExpr = '+1 day'; break;
        case 'weekly':   $stepExpr = '+7 days'; break;
        case 'biweekly': $stepExpr = '+14 days'; break;
        case 'monthly':  $stepExpr = '+1 month'; break;
        case 'yearly':   $stepExpr = '+1 year'; break;
    }

    $cursor = $startTs;
    for ($i = 0; $i < $maxGen; $i++) {
        $cursor = strtotime($stepExpr, $cursor);
        if ($cursor === false) {
            break;
        }
        if ($untilTs !== false && $cursor > $untilTs) {
            break;
        }
        $dates[] = date('Y-m-d', $cursor);
    }
    return $dates;
}

if ($title === '') {
    evJsonResponse(['status' => 'error', 'message' => 'Event title is required.', 'data' => null], 422);
}

$dateSql = '0000-00-00';
if ($startDate !== '') {
    $ts = strtotime(str_replace('/', '-', $startDate));
    if ($ts !== false) {
        $dateSql = date('Y-m-d', $ts);
    }
}

$startTimeSql = ($startTime !== '') ? date('H:i:s', strtotime($startTime)) : '00:00:00';
$endTimeSql   = ($endTime !== '') ? date('H:i:s', strtotime($endTime)) : '00:00:00';

// File uploads only (Feature Image, FB/TW Images, Multi Gallery)
$removeImage = !empty($input['remove_image']);
$uploadedImg = evUploadEventImage('image', $siteId);
$existingImg = $removeImage ? '' : trim((string)($input['existing_image'] ?? ''));
$finalImage  = $uploadedImg !== '' ? $uploadedImg : $existingImg;

$removeFbImg = !empty($input['remove_fb_image']);
$uploadedFb  = evUploadEventImage('fb_image', $siteId);
$existingFb  = $removeFbImg ? '' : trim((string)($input['existing_fb_image'] ?? ''));
$finalFbImg  = $uploadedFb !== '' ? $uploadedFb : $existingFb;

$removeTwImg = !empty($input['remove_tw_image']);
$uploadedTw  = evUploadEventImage('tw_image', $siteId);
$existingTw  = $removeTwImg ? '' : trim((string)($input['existing_tw_image'] ?? ''));
$finalTwImg  = $uploadedTw !== '' ? $uploadedTw : $existingTw;

$keptGalleryRaw = json_decode((string)($input['kept_gallery'] ?? '[]'), true);
$keptGallery = is_array($keptGalleryRaw) ? array_values(array_filter(array_map('strval', $keptGalleryRaw))) : [];
$newGalleryUploads = evUploadMultipleImages('gallery', $siteId);
$finalGalleryJson = json_encode(array_values(array_merge($keptGallery, $newGalleryUploads)), JSON_UNESCAPED_SLASHES);

// Build slug & category prefix URL
$catPrefixUrl = '';
if ($categoryId > 0) {
    $resCat = mysqli_query($connection, "
        SELECT l.link_url
        FROM {$tblPrefix}category c
        LEFT JOIN {$tblPrefix}link l ON l.link_relation_id = c.category_id AND l.link_type = 'category' AND l.link_site_id = {$siteId}
        WHERE c.category_id = {$categoryId} AND c.category_site_id = {$siteId}
        LIMIT 1
    ");
    if ($resCat && ($cRow = mysqli_fetch_assoc($resCat)) && !empty($cRow['link_url'])) {
        $catPrefixUrl = str_replace('/category/', '/', trim((string)$cRow['link_url']));
        $catPrefixUrl = rtrim($catPrefixUrl, '/') . '/';
    }
}

$slugTail = evSlugify($slugInput !== '' ? $slugInput : $title);
$fullSlug = ($catPrefixUrl !== '' ? $catPrefixUrl : '/events/') . $slugTail . '/';
$fullSlug = '/' . ltrim($fullSlug, '/');

$titleEsc       = mysqli_real_escape_string($connection, $title);
$descEsc        = mysqli_real_escape_string($connection, htmlspecialchars($description, ENT_QUOTES, 'UTF-8'));
$highlightEsc   = mysqli_real_escape_string($connection, $highlight);
$locationEsc    = mysqli_real_escape_string($connection, $location);
$mapEsc         = mysqli_real_escape_string($connection, $mapEmbed);
$imageEsc       = mysqli_real_escape_string($connection, $finalImage);
$skuEsc         = mysqli_real_escape_string($connection, $sku);
$slugEsc        = mysqli_real_escape_string($connection, $fullSlug);
$metaTitleEsc   = mysqli_real_escape_string($connection, $metaTitle);
$metaDescEsc    = mysqli_real_escape_string($connection, $metaDesc);
$metaKeyEsc     = mysqli_real_escape_string($connection, $metaKey);
$canonicalEsc   = mysqli_real_escape_string($connection, $canonical);
$robotsEsc      = mysqli_real_escape_string($connection, $robots ?: 'index, follow');
$fbImgEsc       = mysqli_real_escape_string($connection, $finalFbImg);
$fbTitleEsc     = mysqli_real_escape_string($connection, $fbTitle);
$fbDescEsc      = mysqli_real_escape_string($connection, $fbDesc);
$twImgEsc       = mysqli_real_escape_string($connection, $finalTwImg);
$twTitleEsc     = mysqli_real_escape_string($connection, $twTitle);
$twDescEsc      = mysqli_real_escape_string($connection, $twDesc);
$galleryEsc     = mysqli_real_escape_string($connection, $finalGalleryJson);

$linkStatus = ($status === 1) ? 200 : 0;

mysqli_begin_transaction($connection);

try {
    if ($eventId > 0) {
        // Verify ownership within site_id
        $check = mysqli_query($connection, "SELECT event_id, event_image FROM {$tblPrefix}event WHERE event_id = {$eventId} AND event_site_id = {$siteId} LIMIT 1");
        if (!$check || mysqli_num_rows($check) === 0) {
            mysqli_rollback($connection);
            evJsonResponse(['status' => 'error', 'message' => 'Event not found in this workspace.', 'data' => null], 404);
        }
        $existing = mysqli_fetch_assoc($check);
        if (!$removeImage && $imageEsc === '') {
            $imageEsc = mysqli_real_escape_string($connection, (string)$existing['event_image']);
        }

        // Keep the live URL when the slug is unchanged, so assigning a category does not break existing links
        $curLink = mysqli_query($connection, "SELECT link_url FROM {$tblPrefix}link WHERE link_relation_id = {$eventId} AND link_type = 'event' AND link_site_id = {$siteId} LIMIT 1");
        if ($curLink && ($curRow = mysqli_fetch_assoc($curLink))) {
            $curTail = basename(trim((string)$curRow['link_url'], '/'));
            if ($curTail !== '' && evSlugify($curTail) === $slugTail) {
                $fullSlug = (string)$curRow['link_url'];
                $slugEsc = mysqli_real_escape_string($connection, $fullSlug);
            }
        }

        // Check slug conflict excluding self
        $slugConflict = mysqli_query($connection, "SELECT link_id FROM {$tblPrefix}link WHERE link_url = '{$slugEsc}' AND link_site_id = {$siteId} AND NOT (link_relation_id = {$eventId} AND link_type = 'event') LIMIT 1");
        if ($slugConflict && mysqli_num_rows($slugConflict) > 0) {
            $fullSlug = rtrim($fullSlug, '/') . '-' . $eventId . '/';
            $slugEsc = mysqli_real_escape_string($connection, $fullSlug);
        }

        $sqlUpdEvent = "
            UPDATE {$tblPrefix}event SET
                event_title = '{$titleEsc}',
                event_description = '{$descEsc}',
                event_highlight = '{$highlightEsc}',
                event_category = {$categoryId},
                event_start_date = '{$dateSql}',
                event_start_time = '{$startTimeSql}',
                event_end_time = '{$endTimeSql}',
                event_location = '{$locationEsc}',
                event_map = '{$mapEsc}',
                event_image = '{$imageEsc}',
                event_thumbnail = '{$imageEsc}',
                event_gallery = '{$galleryEsc}',
                event_status = {$status}
            WHERE event_id = {$eventId} AND event_site_id = {$siteId}
        ";
        if (!mysqli_query($connection, $sqlUpdEvent)) {
            throw new Exception('Failed to update event record.');
        }

        // Upsert Inventory
        $invCheck = mysqli_query($connection, "SELECT inventory_id FROM {$tblPrefix}inventory WHERE inventory_relation_id = {$eventId} AND inventory_type = 'event' AND inventory_site_id = {$siteId} LIMIT 1");
        if ($invCheck && mysqli_num_rows($invCheck) > 0) {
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
                WHERE inventory_relation_id = {$eventId} AND inventory_type = 'event' AND inventory_site_id = {$siteId}
            ");
        } else {
            mysqli_query($connection, "
                INSERT INTO {$tblPrefix}inventory
                (inventory_relation_id, inventory_site_id, inventory_sku, inventory_currency, inventory_currency_symbol, inventory_price, inventory_mrp, inventory_tax_status, inventory_tax_rate, inventory_in_stock, inventory_backorder, inventory_stock, inventory_current_stock, inventory_status, inventory_update, inventory_type)
                VALUES ({$eventId}, {$siteId}, '{$skuEsc}', 'INR', '₹', '{$price}', '{$mrp}', {$taxStatus}, {$taxRate}, {$inStock}, {$backorder}, {$capacity}, '{$seatsLeft}', 1, NOW(), 'event')
            ");
        }

        // Upsert Link
        $linkId = 0;
        $lnkCheck = mysqli_query($connection, "SELECT link_id FROM {$tblPrefix}link WHERE link_relation_id = {$eventId} AND link_type = 'event' AND link_site_id = {$siteId} LIMIT 1");
        if ($lnkCheck && ($lnkRow = mysqli_fetch_assoc($lnkCheck))) {
            $linkId = (int)$lnkRow['link_id'];
            mysqli_query($connection, "
                UPDATE {$tblPrefix}link SET
                    link_url = '{$slugEsc}',
                    link_status = {$linkStatus},
                    link_is_featured = {$isFeatured},
                    link_modified = NOW()
                WHERE link_id = {$linkId} AND link_site_id = {$siteId}
            ");
        } else {
            mysqli_query($connection, "
                INSERT INTO {$tblPrefix}link (link_url, link_relation_id, link_status, link_type, link_is_featured, link_owner_id, link_site_id, link_creation, link_published)
                VALUES ('{$slugEsc}', {$eventId}, {$linkStatus}, 'event', {$isFeatured}, {$userId}, {$siteId}, NOW(), NOW())
            ");
            $linkId = (int)mysqli_insert_id($connection);
        }

        // Upsert Meta
        if ($linkId > 0) {
            $metaCheck = mysqli_query($connection, "SELECT meta_id FROM {$tblPrefix}meta WHERE meta_relation_id = {$linkId} AND meta_site_id = {$siteId} LIMIT 1");
            if ($metaCheck && mysqli_num_rows($metaCheck) > 0) {
                mysqli_query($connection, "
                    UPDATE {$tblPrefix}meta SET
                        meta_title = '{$metaTitleEsc}',
                        meta_description = '{$metaDescEsc}',
                        meta_keyword = '{$metaKeyEsc}',
                        meta_canonical = '{$canonicalEsc}',
                        meta_robots = '{$robotsEsc}',
                        meta_relation_tag = '{$recurrenceJsonEsc}',
                        fb_img = '{$fbImgEsc}',
                        fb_title = '{$fbTitleEsc}',
                        fb_desc = '{$fbDescEsc}',
                        tw_img = '{$twImgEsc}',
                        tw_title = '{$twTitleEsc}',
                        tw_desc = '{$twDescEsc}'
                    WHERE meta_relation_id = {$linkId} AND meta_site_id = {$siteId}
                ");
            } else {
                mysqli_query($connection, "
                    INSERT INTO {$tblPrefix}meta (meta_relation_id, meta_site_id, meta_relation_tag, meta_title, meta_type, meta_description, meta_keyword, meta_canonical, meta_robots, fb_img, fb_title, fb_desc, tw_img, tw_title, tw_desc)
                    VALUES ({$linkId}, {$siteId}, '{$recurrenceJsonEsc}', '{$metaTitleEsc}', 'event', '{$metaDescEsc}', '{$metaKeyEsc}', '{$canonicalEsc}', '{$robotsEsc}', '{$fbImgEsc}', '{$fbTitleEsc}', '{$fbDescEsc}', '{$twImgEsc}', '{$twTitleEsc}', '{$twDescEsc}')
                ");
            }
        }
    } else {
        // Ensure unique slug on create
        $slugConflict = mysqli_query($connection, "SELECT link_id FROM {$tblPrefix}link WHERE link_url = '{$slugEsc}' AND link_site_id = {$siteId} LIMIT 1");
        if ($slugConflict && mysqli_num_rows($slugConflict) > 0) {
            $fullSlug = rtrim($fullSlug, '/') . '-' . time() . '/';
            $slugEsc = mysqli_real_escape_string($connection, $fullSlug);
        }

        $sqlInsEvent = "
            INSERT INTO {$tblPrefix}event
            (event_site_id, event_image, event_thumbnail, event_title, event_description, event_highlight, event_start_date, event_start_time, event_end_time, event_location, event_map, event_category, event_owner_id, event_status, event_type, event_gallery)
            VALUES ({$siteId}, '{$imageEsc}', '{$imageEsc}', '{$titleEsc}', '{$descEsc}', '{$highlightEsc}', '{$dateSql}', '{$startTimeSql}', '{$endTimeSql}', '{$locationEsc}', '{$mapEsc}', {$categoryId}, {$userId}, {$status}, 'event', '{$galleryEsc}')
        ";
        if (!mysqli_query($connection, $sqlInsEvent)) {
            throw new Exception('Failed to create event record.');
        }
        $eventId = (int)mysqli_insert_id($connection);

        mysqli_query($connection, "
            INSERT INTO {$tblPrefix}inventory
            (inventory_relation_id, inventory_site_id, inventory_sku, inventory_currency, inventory_currency_symbol, inventory_price, inventory_mrp, inventory_tax_status, inventory_tax_rate, inventory_in_stock, inventory_backorder, inventory_stock, inventory_current_stock, inventory_status, inventory_update, inventory_type)
            VALUES ({$eventId}, {$siteId}, '{$skuEsc}', 'INR', '₹', '{$price}', '{$mrp}', {$taxStatus}, {$taxRate}, {$inStock}, {$backorder}, {$capacity}, '{$seatsLeft}', 1, NOW(), 'event')
        ");

        mysqli_query($connection, "
            INSERT INTO {$tblPrefix}link (link_url, link_relation_id, link_status, link_type, link_is_featured, link_owner_id, link_site_id, link_creation, link_published)
            VALUES ('{$slugEsc}', {$eventId}, {$linkStatus}, 'event', {$isFeatured}, {$userId}, {$siteId}, NOW(), NOW())
        ");
        $linkId = (int)mysqli_insert_id($connection);

        if ($linkId > 0) {
            mysqli_query($connection, "
                INSERT INTO {$tblPrefix}meta (meta_relation_id, meta_site_id, meta_relation_tag, meta_title, meta_type, meta_description, meta_keyword, meta_canonical, meta_robots, fb_img, fb_title, fb_desc, tw_img, tw_title, tw_desc)
                VALUES ({$linkId}, {$siteId}, '{$recurrenceJsonEsc}', '{$metaTitleEsc}', 'event', '{$metaDescEsc}', '{$metaKeyEsc}', '{$canonicalEsc}', '{$robotsEsc}', '{$fbImgEsc}', '{$fbTitleEsc}', '{$fbDescEsc}', '{$twImgEsc}', '{$twTitleEsc}', '{$twDescEsc}')
            ");
        }
    }

    // Sync Tags for primary event
    $tagParts = $tagsCsv !== '' ? array_unique(array_filter(array_map('trim', explode(',', $tagsCsv)))) : [];
    mysqli_query($connection, "DELETE FROM {$tblPrefix}tag WHERE tag_relation_id = {$eventId} AND tag_type = 'event' AND tag_site_id = {$siteId}");
    foreach ($tagParts as $tagTitle) {
        $tagEsc = mysqli_real_escape_string($connection, strtolower($tagTitle));
        mysqli_query($connection, "INSERT INTO {$tblPrefix}tag (tag_title, tag_relation_id, tag_owner_id, tag_site_id, tag_type) VALUES ('{$tagEsc}', {$eventId}, {$userId}, {$siteId}, 'event')");
    }

    // Generate Repeatable Child Occurrences when requested
    $createdOccurrences = 0;
    if ($isRepeatable === 1 && $genOccurrences === 1 && $dateSql !== '0000-00-00') {
        $occDates = evComputeOccurrenceDates($dateSql, $repeatFreq, $repeatCount, $repeatUntilSql, $repeatDays);
        foreach ($occDates as $occDate) {
            $childSlug = rtrim($fullSlug, '/') . '-' . $occDate . '/';
            $chkChildSlug = mysqli_query($connection, "SELECT link_id FROM {$tblPrefix}link WHERE link_url = '" . mysqli_real_escape_string($connection, $childSlug) . "' AND link_site_id = {$siteId} LIMIT 1");
            if ($chkChildSlug && mysqli_num_rows($chkChildSlug) > 0) {
                $childSlug = rtrim($fullSlug, '/') . '-' . $occDate . '-' . mt_rand(100, 999) . '/';
            }
            $childSlugEsc = mysqli_real_escape_string($connection, $childSlug);

            $okChild = mysqli_query($connection, "
                INSERT INTO {$tblPrefix}event
                (event_parent_id, event_site_id, event_image, event_thumbnail, event_title, event_description, event_highlight, event_start_date, event_start_time, event_end_time, event_location, event_map, event_category, event_owner_id, event_status, event_type, event_gallery)
                VALUES ({$eventId}, {$siteId}, '{$imageEsc}', '{$imageEsc}', '{$titleEsc}', '{$descEsc}', '{$highlightEsc}', '{$occDate}', '{$startTimeSql}', '{$endTimeSql}', '{$locationEsc}', '{$mapEsc}', {$categoryId}, {$userId}, {$status}, 'event', '{$galleryEsc}')
            ");
            if (!$okChild) {
                continue;
            }
            $childId = (int)mysqli_insert_id($connection);
            $createdOccurrences++;

            mysqli_query($connection, "
                INSERT INTO {$tblPrefix}inventory
                (inventory_relation_id, inventory_site_id, inventory_sku, inventory_currency, inventory_currency_symbol, inventory_price, inventory_mrp, inventory_tax_status, inventory_tax_rate, inventory_in_stock, inventory_backorder, inventory_stock, inventory_current_stock, inventory_status, inventory_update, inventory_type)
                VALUES ({$childId}, {$siteId}, '{$skuEsc}', 'INR', '₹', '{$price}', '{$mrp}', {$taxStatus}, {$taxRate}, {$inStock}, {$backorder}, {$capacity}, '{$seatsLeft}', 1, NOW(), 'event')
            ");

            mysqli_query($connection, "
                INSERT INTO {$tblPrefix}link (link_url, link_relation_id, link_status, link_type, link_is_featured, link_owner_id, link_site_id, link_creation, link_published)
                VALUES ('{$childSlugEsc}', {$childId}, {$linkStatus}, 'event', {$isFeatured}, {$userId}, {$siteId}, NOW(), NOW())
            ");
            $childLinkId = (int)mysqli_insert_id($connection);
            if ($childLinkId > 0) {
                mysqli_query($connection, "
                    INSERT INTO {$tblPrefix}meta (meta_relation_id, meta_site_id, meta_relation_tag, meta_title, meta_type, meta_description, meta_keyword, meta_canonical, meta_robots, fb_img, fb_title, fb_desc, tw_img, tw_title, tw_desc)
                    VALUES ({$childLinkId}, {$siteId}, '{$recurrenceJsonEsc}', '{$metaTitleEsc}', 'event', '{$metaDescEsc}', '{$metaKeyEsc}', '{$canonicalEsc}', '{$robotsEsc}', '{$fbImgEsc}', '{$fbTitleEsc}', '{$fbDescEsc}', '{$twImgEsc}', '{$twTitleEsc}', '{$twDescEsc}')
                ");
            }
            foreach ($tagParts as $tagTitle) {
                $tagEsc = mysqli_real_escape_string($connection, strtolower($tagTitle));
                mysqli_query($connection, "INSERT INTO {$tblPrefix}tag (tag_title, tag_relation_id, tag_owner_id, tag_site_id, tag_type) VALUES ('{$tagEsc}', {$childId}, {$userId}, {$siteId}, 'event')");
            }
        }
    }

    mysqli_commit($connection);

    $msg = $createdOccurrences > 0
        ? "Event saved along with {$createdOccurrences} repeated occurrence(s)."
        : 'Event saved successfully.';

    evJsonResponse([
        'status'  => 200,
        'message' => $msg,
        'data'    => [
            'id'                  => base64_encode((string)$eventId),
            'numeric_id'          => $eventId,
            'link_url'            => $fullSlug,
            'created_occurrences' => $createdOccurrences,
        ],
    ]);
} catch (Throwable $e) {
    mysqli_rollback($connection);
    evJsonResponse(['status' => 'error', 'message' => 'Unable to save event. Please verify fields and retry.', 'data' => null], 500);
}
