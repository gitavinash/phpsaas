<?php

/**
 * V3 Read Notifications Feed Endpoint (Email Opens & WhatsApp Read Receipts)
 * Path: /api/v3/notifications/reads.php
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
$isDigMkt    = ($userRole === 'digital_marketing');

if (!$isAdminRole && !$isAgentRole && !$isDigMkt) {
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

$channel    = strtolower(trim((string)($reqData['channel'] ?? 'all')));
$unreadOnly = !empty($reqData['unread_only']) && $reqData['unread_only'] !== '0' && $reqData['unread_only'] !== 'false';
$sinceId    = isset($reqData['since_id']) && is_numeric($reqData['since_id']) ? (int)$reqData['since_id'] : 0;
$page       = max(1, (int)($reqData['page'] ?? 1));
$limit      = min(50, max(1, (int)($reqData['limit'] ?? 20)));
$offset     = ($page - 1) * $limit;

$whereClauses = ["n.notif_site_id = {$siteId}"];

if ($isAgentRole || $isDigMkt) {
    $whereClauses[] = "n.notif_target_user_id = {$userId}";
} elseif ($isAdminRole && isset($reqData['agent_id']) && $reqData['agent_id'] !== '' && $reqData['agent_id'] !== 'all') {
    $rawAgent = trim((string)$reqData['agent_id']);
    if ($rawAgent === 'unassigned' || $rawAgent === '0') {
        $whereClauses[] = "n.notif_target_user_id = 0";
    } elseif (is_numeric($rawAgent) && (int)$rawAgent > 0) {
        $filterAgentId = (int)$rawAgent;
        $whereClauses[] = "n.notif_target_user_id = {$filterAgentId}";
    }
}

$baseScopeSql = implode(' AND ', $whereClauses);

// Unread counts per channel (scoped to user/admin filter, ignoring channel/unread_only filters)
$unreadCounts = [
    'all'      => 0,
    'email'    => 0,
    'whatsapp' => 0,
];
$cntSql = "SELECT n.notif_channel, COUNT(*) AS cnt
           FROM `{$tblPrefix}agent_read_notification` n
           WHERE {$baseScopeSql} AND n.notif_is_read = 0
           GROUP BY n.notif_channel";
if ($cntRes = @mysqli_query($connection, $cntSql)) {
    while ($cRow = mysqli_fetch_assoc($cntRes)) {
        $ch = $cRow['notif_channel'];
        $cnt = (int)$cRow['cnt'];
        if (isset($unreadCounts[$ch])) {
            $unreadCounts[$ch] = $cnt;
        }
        $unreadCounts['all'] += $cnt;
    }
}

$listClauses = $whereClauses;
if (in_array($channel, ['email', 'whatsapp'], true)) {
    $escChannel = mysqli_real_escape_string($connection, $channel);
    $listClauses[] = "n.notif_channel = '{$escChannel}'";
}
if ($unreadOnly) {
    $listClauses[] = "n.notif_is_read = 0";
}
if ($sinceId > 0) {
    $listClauses[] = "n.notif_id > {$sinceId}";
}

$listWhereSql = implode(' AND ', $listClauses);

$totalCount = 0;
$totQ = @mysqli_query($connection, "SELECT COUNT(*) AS total FROM `{$tblPrefix}agent_read_notification` n WHERE {$listWhereSql}");
if ($totQ && $totRow = mysqli_fetch_assoc($totQ)) {
    $totalCount = (int)$totRow['total'];
}

$sql = "SELECT n.*,
               p.profile_display_name AS agent_name
        FROM `{$tblPrefix}agent_read_notification` n
        LEFT JOIN `{$tblPrefix}profile` p ON p.profile_user_id = n.notif_target_user_id
        WHERE {$listWhereSql}
        ORDER BY n.notif_last_event_at DESC, n.notif_id DESC
        LIMIT {$offset}, {$limit}";

$notifications = [];
if ($res = @mysqli_query($connection, $sql)) {
    while ($row = mysqli_fetch_assoc($res)) {
        $notifId = (int)$row['notif_id'];
        $leadId  = (int)$row['notif_lead_id'];
        $chatId  = (int)$row['notif_chat_id'];
        $lastTs  = strtotime($row['notif_last_event_at'] ?? '');
        $contact = trim((string)($row['notif_customer_contact'] ?? ''));
        if ($isDigMkt && $contact !== '') {
            $contact = '[REDACTED]';
        }

        $notifications[] = [
            'id'               => $notifId,
            'encoded_id'       => base64_encode((string)$notifId),
            'channel'          => $row['notif_channel'],
            'lead_id'          => $leadId,
            'encoded_lead_id'  => $leadId > 0 ? base64_encode((string)$leadId) : '',
            'chat_id'          => $chatId,
            'agent_id'         => (int)$row['notif_target_user_id'],
            'agent_name'       => !empty($row['agent_name']) ? trim((string)$row['agent_name']) : 'Unassigned',
            'customer_name'    => (string)$row['notif_customer_name'],
            'customer_contact' => $contact,
            'title'            => (string)$row['notif_title'],
            'preview_text'     => (string)$row['notif_preview_text'],
            'event_count'      => (int)$row['notif_event_count'],
            'target_url'       => (string)$row['notif_target_url'],
            'is_read'          => ((int)$row['notif_is_read'] === 1),
            'read_at'          => $row['notif_read_at'],
            'last_event_at'    => $row['notif_last_event_at'],
            'formatted_time'   => $lastTs ? date('d M, h:i A', $lastTs) : '',
            'created_at'       => $row['notif_created_at'],
        ];
    }
}

$agentsList = [];
if ($isAdminRole) {
    $agentsSql = "SELECT u.user_id, COALESCE(NULLIF(TRIM(p.profile_display_name), ''), u.user_email) AS display_name, s.site_access_type
                  FROM `{$tblPrefix}site_access` s
                  INNER JOIN `{$tblPrefix}user` u ON u.user_id = s.site_access_user_id
                  LEFT JOIN `{$tblPrefix}profile` p ON p.profile_user_id = u.user_id
                  WHERE s.site_access_site_id = {$siteId}
                    AND s.site_access_status = 1
                    AND LOWER(s.site_access_type) IN ('agent', 'calling_agent', 'sales_executive', 'administrator', 'admin', 'operations')
                  ORDER BY display_name ASC";
    if ($aRes = @mysqli_query($connection, $agentsSql)) {
        while ($aRow = mysqli_fetch_assoc($aRes)) {
            $agentsList[] = [
                'id'   => (int)$aRow['user_id'],
                'name' => trim((string)$aRow['display_name']),
                'role' => ucwords(str_replace('_', ' ', (string)($aRow['site_access_type'] ?? 'agent')))
            ];
        }
    }
}

echo json_encode([
    'status'  => 'success',
    'message' => 'Read notifications fetched successfully.',
    'data'    => [
        'notifications'  => $notifications,
        'unread_count'   => $unreadCounts['all'],
        'channel_counts' => $unreadCounts,
        'agents'         => $agentsList,
        'is_admin'       => $isAdminRole,
        'user_id'        => $userId,
    ],
    'pagination' => [
        'total' => $totalCount,
        'page'  => $page,
        'limit' => $limit,
    ]
]);
exit;
