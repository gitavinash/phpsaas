<?php

/**
 * V3 Event Status Toggle & Delete API
 * Endpoint: POST /api/v3/events/delete/
 */

header("Content-Type: application/json; charset=utf-8");

require_once __DIR__ . '/_common.php';
require_once LOGIN_CHECK;

$ctx = evGetContext($connection);
$tblPrefix = $ctx['tblPrefix'];
$siteId    = $ctx['siteId'];

if ($siteId <= 0) {
    evJsonResponse(['status' => 'error', 'message' => 'Invalid site context.', 'data' => null], 403);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    evJsonResponse(['status' => 'error', 'message' => 'Method Not Allowed. Use POST.', 'data' => null], 405);
}

$input   = evGetRequestInput();
$eventId = evDecodeId($input['id'] ?? 0);
$action  = strtolower(trim((string)($input['action'] ?? 'delete')));

if ($eventId <= 0) {
    evJsonResponse(['status' => 'error', 'message' => 'Valid event ID is required.', 'data' => null], 422);
}

$resCheck = mysqli_query($connection, "
    SELECT e.event_id, l.link_id
    FROM {$tblPrefix}event e
    LEFT JOIN {$tblPrefix}link l ON l.link_relation_id = e.event_id AND l.link_type = 'event' AND l.link_site_id = {$siteId}
    WHERE e.event_id = {$eventId} AND e.event_site_id = {$siteId}
    LIMIT 1
");
if (!$resCheck || mysqli_num_rows($resCheck) === 0) {
    evJsonResponse(['status' => 'error', 'message' => 'Event not found in this workspace.', 'data' => null], 404);
}
$row = mysqli_fetch_assoc($resCheck);
$linkId = (int)($row['link_id'] ?? 0);

if ($action === 'status') {
    $newStatus  = isset($input['status']) ? ((int)$input['status'] === 1 ? 1 : 0) : 1;
    $linkStatus = ($newStatus === 1) ? 200 : 0;

    mysqli_begin_transaction($connection);
    $ok1 = mysqli_query($connection, "UPDATE {$tblPrefix}event SET event_status = {$newStatus} WHERE event_id = {$eventId} AND event_site_id = {$siteId}");
    $ok2 = mysqli_query($connection, "UPDATE {$tblPrefix}link SET link_status = {$linkStatus} WHERE link_relation_id = {$eventId} AND link_type = 'event' AND link_site_id = {$siteId}");

    if ($ok1 && $ok2) {
        mysqli_commit($connection);
        evJsonResponse(['status' => 200, 'message' => ($newStatus === 1 ? 'Event published.' : 'Event moved to draft.'), 'data' => ['id' => $eventId, 'status' => $newStatus]]);
    } else {
        mysqli_rollback($connection);
        evJsonResponse(['status' => 'error', 'message' => 'Failed to update event status.', 'data' => null], 500);
    }
}

if ($action === 'featured') {
    $isFeatured = !empty($input['is_featured']) ? 1 : 0;
    $ok = mysqli_query($connection, "UPDATE {$tblPrefix}link SET link_is_featured = {$isFeatured} WHERE link_relation_id = {$eventId} AND link_type = 'event' AND link_site_id = {$siteId}");
    if ($ok) {
        evJsonResponse(['status' => 200, 'message' => 'Featured state updated.', 'data' => ['id' => $eventId, 'is_featured' => $isFeatured]]);
    }
    evJsonResponse(['status' => 'error', 'message' => 'Failed to update featured flag.', 'data' => null], 500);
}

// Permanent Delete inside transaction
mysqli_begin_transaction($connection);
try {
    mysqli_query($connection, "DELETE FROM {$tblPrefix}tag WHERE tag_relation_id = {$eventId} AND tag_type = 'event' AND tag_site_id = {$siteId}");
    if ($linkId > 0) {
        mysqli_query($connection, "DELETE FROM {$tblPrefix}meta WHERE meta_relation_id = {$linkId} AND meta_site_id = {$siteId}");
    }
    mysqli_query($connection, "DELETE FROM {$tblPrefix}link WHERE link_relation_id = {$eventId} AND link_type = 'event' AND link_site_id = {$siteId}");
    mysqli_query($connection, "DELETE FROM {$tblPrefix}inventory WHERE inventory_relation_id = {$eventId} AND inventory_type = 'event' AND inventory_site_id = {$siteId}");
    $delEvent = mysqli_query($connection, "DELETE FROM {$tblPrefix}event WHERE event_id = {$eventId} AND event_site_id = {$siteId}");

    if (!$delEvent) {
        throw new Exception('Delete failed');
    }

    mysqli_commit($connection);
    evJsonResponse(['status' => 200, 'message' => 'Event deleted successfully.', 'data' => ['id' => $eventId]]);
} catch (Throwable $e) {
    mysqli_rollback($connection);
    evJsonResponse(['status' => 'error', 'message' => 'Unable to delete event.', 'data' => null], 500);
}
