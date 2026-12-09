<?php

/**
 * V3 Delete Page API
 * Path: /api/v3/pages/delete.php
 * Route: /api/v3/pages/delete/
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

if ($siteId <= 0) {
    evJsonResponse(['status' => 'error', 'msg' => 'Invalid site context.'], 403);
}

$in     = evGetRequestInput();
$pageId = evDecodeId($in['id'] ?? 0);

if ($pageId <= 0) {
    evJsonResponse(['status' => 'error', 'msg' => 'Invalid page ID.'], 400);
}

$pageTable = $tblPrefix . 'page';
$linkTable = $tblPrefix . 'link';

$chk = @mysqli_query(
    $connection,
    "SELECT page_id FROM `{$pageTable}` WHERE page_id = {$pageId} AND page_site_id = {$siteId} AND (page_type = 'page' OR page_type = '') LIMIT 1"
);
if (!$chk || mysqli_num_rows($chk) === 0) {
    evJsonResponse(['status' => 'error', 'msg' => 'Page not found.'], 404);
}

@mysqli_query($connection, 'START TRANSACTION');
$ok1 = @mysqli_query($connection, "DELETE FROM `{$pageTable}` WHERE page_id = {$pageId} AND page_site_id = {$siteId}");
$ok2 = @mysqli_query($connection, "UPDATE `{$linkTable}` SET link_status = 404 WHERE link_relation_id = {$pageId} AND link_type = 'page' AND link_site_id = {$siteId}");

if ($ok1 && $ok2) {
    @mysqli_query($connection, 'COMMIT');
    evJsonResponse(['status' => 200, 'msg' => 'Page deleted successfully.']);
}

@mysqli_query($connection, 'ROLLBACK');
evJsonResponse(['status' => 'error', 'msg' => 'Unable to delete page.'], 500);
