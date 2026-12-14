<?php

/**
 * Universal ZeptoMail Open Webhook Receiver (Multi-Tenant Across All Sites)
 * Path: /api/v3/notifications/zeptomail-webhook.php (or /api/v3/notifications/zeptomail-webhook/)
 *
 * Single universal endpoint configured once in ZeptoMail for all client sites sharing credentials.
 * Resolves tenant site_id, lead_id, and assigned agent from crm_email_log.
 */

header('Content-Type: application/json; charset=utf-8');

if (!isset($connection)) {
    $docRoot = !empty($_SERVER['DOCUMENT_ROOT']) ? $_SERVER['DOCUMENT_ROOT'] : dirname(__DIR__, 3);
    if (file_exists($docRoot . '/config.php')) {
        require_once $docRoot . '/config.php';
    }
    if (file_exists($docRoot . '/lib/modules/connection.php')) {
        require_once $docRoot . '/lib/modules/connection.php';
    }
}

require_once __DIR__ . '/read_notification_helper.php';

if (!isset($connection) || !$connection) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Database connection unavailable.']);
    exit;
}

initReadNotificationsSchema($connection);

// Verify universal webhook token (shared across all sites)
$expectedSecret = getUniversalZeptoWebhookSecret($connection);
$providedToken = trim((string)(
    $_GET['token']
    ?? ($_SERVER['HTTP_X_ZEPTO_WEBHOOK_SECRET']
    ?? ($_SERVER['HTTP_X_WEBHOOK_SECRET'] ?? ''))
));

if ($expectedSecret !== '' && ($providedToken === '' || !hash_equals($expectedSecret, $providedToken))) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Invalid or missing webhook token.']);
    exit;
}

$rawInput = file_get_contents('php://input');
$payload = json_decode($rawInput, true);
if (!is_array($payload) || empty($payload)) {
    // Allow ZeptoMail webhook verification ping (GET or empty test POST)
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
        echo json_encode(['status' => 'success', 'message' => 'Universal ZeptoMail webhook endpoint ready.']);
        exit;
    }
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Empty or invalid JSON payload.']);
    exit;
}

// Check event type (ZeptoMail sends string "email_open" or array ["open"] / ["email_open"])
$rawEventName = $payload['event_name'] ?? '';
$isOpenEvent = false;
if (is_array($rawEventName)) {
    foreach ($rawEventName as $ev) {
        $evLower = strtolower(trim((string)$ev));
        if ($evLower === 'open' || $evLower === 'email_open') {
            $isOpenEvent = true;
            break;
        }
    }
} else {
    $evLower = strtolower(trim((string)$rawEventName));
    $isOpenEvent = ($evLower === 'open' || $evLower === 'email_open');
}

if (!$isOpenEvent) {
    echo json_encode(['status' => 'success', 'message' => 'Non-open event ignored.', 'processed' => 0]);
    exit;
}

$eventMessages = $payload['event_message'] ?? [];
if (!is_array($eventMessages)) {
    $eventMessages = [];
}

$prefix = defined('TABLE_PREFIX') ? TABLE_PREFIX : 'isw_';
$processed = 0;
$matchedLogs = 0;

foreach ($eventMessages as $msg) {
    if (!is_array($msg)) {
        continue;
    }

    $emailInfo = $msg['email_info'] ?? [];
    if (!is_array($emailInfo)) {
        $emailInfo = [];
    }

    $eventData = $msg['event_data'] ?? [];
    if (!is_array($eventData)) {
        $eventData = [];
    }

    $clientRef = trim((string)($emailInfo['client_reference'] ?? ($msg['client_reference'] ?? '')));
    $requestId = trim((string)($emailInfo['request_id'] ?? ($msg['request_id'] ?? '')));
    $subject = trim((string)($emailInfo['subject'] ?? ''));
    $eventTime = trim((string)($eventData['processed_time'] ?? ($eventData['time'] ?? ($emailInfo['processed_time'] ?? ''))));

    $recipients = [];
    if (!empty($emailInfo['to']) && is_array($emailInfo['to'])) {
        foreach ($emailInfo['to'] as $toEntry) {
            $addr = '';
            if (is_array($toEntry)) {
                $addr = trim((string)($toEntry['email_address']['address'] ?? ($toEntry['address'] ?? '')));
            } elseif (is_string($toEntry)) {
                $addr = trim($toEntry);
            }
            if ($addr !== '') {
                $recipients[] = strtolower($addr);
            }
        }
    }

    if ($clientRef === '' && $requestId === '' && empty($recipients)) {
        continue;
    }

    $logRow = null;

    // 1. Exact match by client_reference
    if ($clientRef !== '') {
        $escRef = mysqli_real_escape_string($connection, $clientRef);
        $q = @mysqli_query(
            $connection,
            "SELECT * FROM `{$prefix}crm_email_log` WHERE email_client_ref = '{$escRef}' LIMIT 1"
        );
        if ($q && mysqli_num_rows($q) > 0) {
            $logRow = mysqli_fetch_assoc($q);
        }
    }

    // 2. Exact match by ZeptoMail request_id
    if (!$logRow && $requestId !== '') {
        $escReqId = mysqli_real_escape_string($connection, $requestId);
        $q = @mysqli_query(
            $connection,
            "SELECT * FROM `{$prefix}crm_email_log` WHERE email_zepto_request_id = '{$escReqId}' LIMIT 1"
        );
        if ($q && mysqli_num_rows($q) > 0) {
            $logRow = mysqli_fetch_assoc($q);
        }
    }

    // 3. Fallback match by recipient + subject across all sites (for SMTP relays without echoed client_reference)
    if (!$logRow && !empty($recipients)) {
        $primaryRecip = mysqli_real_escape_string($connection, $recipients[0]);
        if ($subject !== '') {
            $escSubj = mysqli_real_escape_string($connection, $subject);
            $q = @mysqli_query(
                $connection,
                "SELECT * FROM `{$prefix}crm_email_log`
                 WHERE LOWER(email_recipient) = '{$primaryRecip}'
                   AND email_subject = '{$escSubj}'
                   AND email_sent_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                 ORDER BY (email_first_opened_at IS NULL) DESC, email_sent_at DESC
                 LIMIT 1"
            );
            if ($q && mysqli_num_rows($q) > 0) {
                $logRow = mysqli_fetch_assoc($q);
            }
        }

        if (!$logRow) {
            $q = @mysqli_query(
                $connection,
                "SELECT * FROM `{$prefix}crm_email_log`
                 WHERE LOWER(email_recipient) = '{$primaryRecip}'
                   AND email_sent_at >= DATE_SUB(NOW(), INTERVAL 14 DAY)
                 ORDER BY (email_first_opened_at IS NULL) DESC, email_sent_at DESC
                 LIMIT 1"
            );
            if ($q && mysqli_num_rows($q) > 0) {
                $logRow = mysqli_fetch_assoc($q);
            }
        }
    }

    if (!$logRow) {
        continue;
    }

    $matchedLogs++;
    $logId = (int)$logRow['email_log_id'];
    $siteId = (int)$logRow['email_site_id'];
    $leadId = (int)$logRow['email_lead_id'];
    $agentId = (int)$logRow['email_agent_id'];
    $recipEmail = trim((string)$logRow['email_recipient']);
    $emailSubject = trim((string)($logRow['email_subject'] ?: $subject));
    $isFirstOpen = empty($logRow['email_first_opened_at']);

    $escReqSave = $requestId !== ''
        ? ("'" . mysqli_real_escape_string($connection, substr($requestId, 0, 160)) . "'")
        : "email_zepto_request_id";

    $eventAtSql = ($eventTime !== '' && strtotime($eventTime) !== false)
        ? ("'" . date('Y-m-d H:i:s', strtotime($eventTime)) . "'")
        : "NOW()";

    @mysqli_query(
        $connection,
        "UPDATE `{$prefix}crm_email_log`
         SET email_status = 'opened',
             email_zepto_request_id = COALESCE(email_zepto_request_id, {$escReqSave}),
             email_first_opened_at = COALESCE(email_first_opened_at, {$eventAtSql}),
             email_last_opened_at = {$eventAtSql},
             email_open_count = email_open_count + 1
         WHERE email_log_id = {$logId} AND email_site_id = {$siteId}"
    );

    // Notify only on FIRST open per outbound email
    if ($isFirstOpen) {
        $resolved = resolveLeadAndAgentForContact($connection, $siteId, $leadId, $recipEmail, '');
        if ($leadId <= 0 && $resolved['lead_id'] > 0) {
            $leadId = $resolved['lead_id'];
        }
        if ($agentId <= 0 && $resolved['agent_id'] > 0) {
            $agentId = $resolved['agent_id'];
        }
        $customerName = $resolved['customer_name'] !== '' ? $resolved['customer_name'] : $recipEmail;
        $targetUrl = $leadId > 0
            ? ('/dashboard/leads/view/?id=' . urlencode(base64_encode((string)$leadId)))
            : '/dashboard/leads/list/';

        $created = recordAgentReadNotification($connection, [
            'site_id'          => $siteId,
            'target_user_id'   => $agentId,
            'lead_id'          => $leadId,
            'chat_id'          => 0,
            'channel'          => 'email',
            'source_ref'       => $logRow['email_client_ref'],
            'customer_name'    => $customerName,
            'customer_contact' => $recipEmail,
            'title'            => "{$customerName} read your email",
            'preview_text'     => $emailSubject !== '' ? $emailSubject : 'Email opened',
            'target_url'       => $targetUrl,
            'event_time'       => $eventTime,
        ]);

        if ($created) {
            $processed++;
        }
    }
}

echo json_encode([
    'status'       => 'success',
    'matched_logs' => $matchedLogs,
    'processed'    => $processed
]);
exit;
