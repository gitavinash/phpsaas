<?php

/**
 * V3 Blog Delete API
 * Path: /api/v3/blog/delete.php
 * Route: /api/v3/blog/delete/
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
$postId = evDecodeId($in['id'] ?? 0);

if ($postId <= 0) {
    evJsonResponse(['status' => 'error', 'msg' => 'Invalid blog post ID.'], 400);
}

$postTable = $tblPrefix . 'post';
$linkTable = $tblPrefix . 'link';

$chk = @mysqli_query(
    $connection,
    "SELECT post_id FROM `{$postTable}` WHERE post_id = {$postId} AND post_site_id = {$siteId} AND post_type IN ('blog', 'post') LIMIT 1"
);
if (!$chk || mysqli_num_rows($chk) === 0) {
    evJsonResponse(['status' => 'error', 'msg' => 'Blog post not found.'], 404);
}

@mysqli_query($connection, 'START TRANSACTION');
$ok1 = @mysqli_query($connection, "DELETE FROM `{$postTable}` WHERE post_id = {$postId} AND post_site_id = {$siteId}");
$ok2 = @mysqli_query($connection, "UPDATE `{$linkTable}` SET link_status = 404 WHERE link_relation_id = {$postId} AND link_type = 'post' AND link_site_id = {$siteId}");

if ($ok1 && $ok2) {
    @mysqli_query($connection, 'COMMIT');
    evJsonResponse(['status' => 200, 'msg' => 'Blog post deleted successfully.']);
}

@mysqli_query($connection, 'ROLLBACK');
evJsonResponse(['status' => 'error', 'msg' => 'Unable to delete blog post.'], 500);
