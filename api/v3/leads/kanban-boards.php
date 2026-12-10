<?php

/**
 * V3 Site-Scoped Kanban Board Visibility Preferences API
 * Path: /api/v3/leads/kanban-boards.php
 * Route: /api/v3/leads/kanban-boards/
 */

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

require_once __DIR__ . '/../events/_common.php';
require_once LOGIN_CHECK;
require_once __DIR__ . '/status-config.php';

$ctx       = evGetContext($connection);
$tblPrefix = $ctx['tblPrefix'];
$siteId    = (int) $ctx['siteId'];
$role      = strtolower(trim((string) ($ctx['role'] ?? 'administrator')));

if ($siteId <= 0) {
    evJsonResponse(['status' => 'error', 'msg' => 'Invalid website context.'], 403);
}

$isCallingAgent = in_array($role, ['agent', 'calling_agent', 'sales_executive'], true);
$catalog        = getKanbanBoardCatalog($isCallingAgent);
$validIds       = array_map(static function ($b) { return (int) $b['id']; }, $catalog);
$defaultIds     = array_values(array_map(
    static function ($b) { return (int) $b['id']; },
    array_filter($catalog, static function ($b) { return !empty($b['default_visible']); })
));

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$table  = $tblPrefix . 'site_configuration';

if ($method === 'GET') {
    $visible = getSiteKanbanVisibleStatuses($connection, $tblPrefix, $siteId, $isCallingAgent);
    evJsonResponse([
        'status'           => 200,
        'visible_statuses' => $visible,
        'default_statuses' => $defaultIds,
        'catalog'          => $catalog,
    ]);
}

if ($method === 'POST') {
    $in     = evGetRequestInput();
    $action = trim((string) ($in['action'] ?? 'save'));

    if ($action === 'reset') {
        $ok = @mysqli_query(
            $connection,
            "DELETE FROM `{$table}` WHERE site_configuration_site_id = {$siteId} AND site_configuration_key = 'kanban_visible_statuses'"
        );
        if (!$ok) {
            evJsonResponse(['status' => 'error', 'msg' => 'Unable to reset board preferences.'], 500);
        }
        evJsonResponse([
            'status'           => 200,
            'msg'              => 'Kanban boards reset to default.',
            'visible_statuses' => $defaultIds,
            'default_statuses' => $defaultIds,
        ]);
    }

    $rawList = $in['visible_statuses'] ?? [];
    if (is_string($rawList)) {
        $decoded = json_decode($rawList, true);
        if (is_array($decoded)) {
            $rawList = $decoded;
        } else {
            $rawList = array_filter(array_map('trim', explode(',', $rawList)), static function ($v) { return $v !== ''; });
        }
    }

    if (!is_array($rawList)) {
        evJsonResponse(['status' => 'error', 'msg' => 'Invalid boards payload.'], 400);
    }

    // Preserve catalog display order while deduplicating & validating IDs
    $picked = [];
    foreach ($rawList as $val) {
        $idInt = (int) $val;
        if (in_array($idInt, $validIds, true) && !in_array($idInt, $picked, true)) {
            $picked[] = $idInt;
        }
    }
    $cleanOrdered = array_values(array_filter($validIds, static function ($id) use ($picked) {
        return in_array($id, $picked, true);
    }));

    if (empty($cleanOrdered)) {
        evJsonResponse(['status' => 'error', 'msg' => 'Please keep at least one status board visible.'], 422);
    }

    $jsonVal = mysqli_real_escape_string($connection, json_encode($cleanOrdered));
    $chk     = @mysqli_query(
        $connection,
        "SELECT site_configuration_id FROM `{$table}` WHERE site_configuration_site_id = {$siteId} AND site_configuration_key = 'kanban_visible_statuses' LIMIT 1"
    );

    if ($chk && mysqli_num_rows($chk) > 0) {
        $ok = @mysqli_query(
            $connection,
            "UPDATE `{$table}` SET site_configuration_value = '{$jsonVal}', site_configuration_status = 1
             WHERE site_configuration_site_id = {$siteId} AND site_configuration_key = 'kanban_visible_statuses'"
        );
    } else {
        $ok = @mysqli_query(
            $connection,
            "INSERT INTO `{$table}` (site_configuration_site_id, site_configuration_key, site_configuration_value, site_configuration_status)
             VALUES ({$siteId}, 'kanban_visible_statuses', '{$jsonVal}', 1)"
        );
    }

    if (!$ok) {
        evJsonResponse(['status' => 'error', 'msg' => 'Failed to save board customization.'], 500);
    }

    evJsonResponse([
        'status'           => 200,
        'msg'              => 'Kanban board visibility saved.',
        'visible_statuses' => $cleanOrdered,
        'default_statuses' => $defaultIds,
    ]);
}

evJsonResponse(['status' => 'error', 'msg' => 'Method not allowed.'], 405);
