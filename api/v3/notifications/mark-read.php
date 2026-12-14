<?php

/**
 * V3 Mark Read Notification(s) as Read Endpoint
 * Path: /api/v3/notifications/mark-read.php
 */

header("Content-type: application/json; charset=utf-8");

if (!isset($connection)) {
    $docRoot = !empty($_SERVER['DOCUMENT_ROOT']) ? $_SERVER['DOCUMENT_ROOT'] : dirname(__DIR__, 3);
    $configPath = $docRoot . '/lib/configuration/index.php';
    if (file_exists($configPath)) {
        require_once $configPath;
    }
}

require_once LOGIN_CHECK;
require_once __DIR__ . '/read_notification_helper.php';

$tblPrefix  = defined('TABLE_PREFIX') ? TABLE_PREFIX : 'isw_';
$siteId     = defined('SITE_ID')      ? (int) SITE_ID : 0;
$userId     = defined('USER_ID')      ? (int) USER_ID : 0;
$accessType = isset($site_access_type) ? $site_access_type : 'customer';
$userRole   = strtolower(trim((string)$accessType));

if ($siteId <= 0 || $userId <= 0) {
    http_response_code(401);
    echo json_encode([
        'status'  => 'error',
        'message' => 'Authentication and active workspace required.'
    ]);
    exit;
}

$isAdminRole = in_array($userRole, ['administrator', 'admin', 'operations', 'operation'], true);
$isAgentRole = in_array($userRole, ['agent', 'calling_agent', 'sales_executive', 'team_lead', 'travel_agent'], true);

if (!$isAdminRole && !$isAgentRole) {
    http_response_code(403);
    echo json_encode([
        'status'  => 'error',
        'message' => 'Access denied for current user role.'
    ]);
    exit;
}

initReadNotificationsSchema($connection);

$reqData = $_POST;
$rawInput = file_get_contents('php://input');
if (!empty($rawInput)) {
    $decoded = json_decode($rawInput, true);
    if (is_array($decoded)) {
        $reqData = array_merge($reqData, $decoded);
    }
}
$reqData = array_merge($_GET, $_REQUEST, $reqData);

$markAll = !empty($reqData['mark_all']) && $reqData['mark_all'] !== '0' && $reqData['mark_all'] !== 'false';
$channel = strtolower(trim((string)($reqData['channel'] ?? 'all')));

$rawId = $reqData['id'] ?? ($reqData['notif_id'] ?? null);
$notifId = 0;
if (!empty($rawId)) {
    $rawStr = trim((string)$rawId);
    if (!is_numeric($rawStr) && base64_encode((string)base64_decode($rawStr, true)) === $rawStr) {
        $notifId = (int)base64_decode($rawStr);
    } else {
        $notifId = (int)$rawStr;
    }
}

if (!$markAll && $notifId <= 0) {
    http_response_code(400);
    echo json_encode([
        'status'  => 'error',
        'message' => 'Validation error: Missing notification id or mark_all flag.'
    ]);
    exit;
}

$where = ["notif_site_id = {$siteId}"];
if ($isAgentRole) {
    $where[] = "notif_target_user_id = {$userId}";
}

if ($markAll) {
    $where[] = "notif_is_read = 0";
    if (in_array($channel, ['email', 'whatsapp'], true)) {
        $escChannel = mysqli_real_escape_string($connection, $channel);
        $where[] = "notif_channel = '{$escChannel}'";
    }
    if ($isAdminRole && isset($reqData['agent_id']) && is_numeric($reqData['agent_id']) && (int)$reqData['agent_id'] > 0) {
        $agentFilterId = (int)$reqData['agent_id'];
        $where[] = "notif_target_user_id = {$agentFilterId}";
    }
} else {
    $where[] = "notif_id = {$notifId}";
}

$sql = "UPDATE `{$tblPrefix}agent_read_notification`
        SET notif_is_read = 1,
            notif_read_at = COALESCE(notif_read_at, NOW())
        WHERE " . implode(' AND ', $where);

if (!@mysqli_query($connection, $sql)) {
    http_response_code(500);
    echo json_encode([
        'status'  => 'error',
        'message' => 'Failed to update notification state.'
    ]);
    exit;
}

$affected = mysqli_affected_rows($connection);

echo json_encode([
    'status'  => 'success',
    'message' => $markAll ? 'All matching read alerts marked as read.' : 'Notification marked as read.',
    'data'    => [
        'updated' => $affected,
        'notif_id' => $notifId,
        'mark_all' => $markAll
    ]
]);
exit;
