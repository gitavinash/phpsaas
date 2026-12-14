<?php

/**
 * Read Notification Shared Helpers
 * Path: /api/v3/notifications/read_notification_helper.php
 */

if (isset($_SERVER['SCRIPT_FILENAME']) && realpath(__FILE__) === realpath($_SERVER['SCRIPT_FILENAME'])) {
    http_response_code(403);
    exit;
}

require_once __DIR__ . '/schema.php';

/**
 * Retrieve or initialize the single universal ZeptoMail webhook secret
 * shared across all sites/clients (stored under site_configuration_site_id = 0).
 */
function getUniversalZeptoWebhookSecret($connection)
{
    if (!$connection) {
        return '';
    }

    $prefix = defined('TABLE_PREFIX') ? TABLE_PREFIX : 'isw_';
    $key = 'zepto_universal_webhook_secret';
    $escKey = mysqli_real_escape_string($connection, $key);

    $res = @mysqli_query(
        $connection,
        "SELECT site_configuration_value FROM `{$prefix}site_configuration`
         WHERE site_configuration_site_id = 0 AND site_configuration_key = '{$escKey}'
         LIMIT 1"
    );

    if ($res && $row = mysqli_fetch_assoc($res)) {
        $val = trim((string)($row['site_configuration_value'] ?? ''));
        if ($val !== '') {
            return $val;
        }
    }

    try {
        $secret = 'zwh_' . bin2hex(random_bytes(16));
    } catch (\Throwable $e) {
        $secret = 'zwh_' . md5(uniqid('zepto_', true));
    }

    $escSecret = mysqli_real_escape_string($connection, $secret);
    @mysqli_query(
        $connection,
        "INSERT INTO `{$prefix}site_configuration`
         (site_configuration_site_id, site_configuration_key, site_configuration_value, site_configuration_status)
         VALUES (0, '{$escKey}', '{$escSecret}', 1)
         ON DUPLICATE KEY UPDATE
            site_configuration_value = IF(site_configuration_value = '' OR site_configuration_value IS NULL, VALUES(site_configuration_value), site_configuration_value),
            site_configuration_status = 1"
    );

    // Re-read in case of concurrent creation
    $res2 = @mysqli_query(
        $connection,
        "SELECT site_configuration_value FROM `{$prefix}site_configuration`
         WHERE site_configuration_site_id = 0 AND site_configuration_key = '{$escKey}'
         LIMIT 1"
    );
    if ($res2 && $row2 = mysqli_fetch_assoc($res2)) {
        $val2 = trim((string)($row2['site_configuration_value'] ?? ''));
        if ($val2 !== '') {
            return $val2;
        }
    }

    return $secret;
}

/**
 * Resolve lead ID, assigned agent ID, and display name for a customer contact.
 */
function resolveLeadAndAgentForContact($connection, $siteId, $leadId = 0, $email = '', $phone = '')
{
    $result = [
        'lead_id'       => (int)$leadId,
        'agent_id'      => 0,
        'customer_name' => '',
        'contact'       => ''
    ];

    if (!$connection || $siteId <= 0) {
        return $result;
    }

    $prefix = defined('TABLE_PREFIX') ? TABLE_PREFIX : 'isw_';
    $siteId = (int)$siteId;
    $leadId = (int)$leadId;

    $row = null;
    if ($leadId > 0) {
        $q = @mysqli_query(
            $connection,
            "SELECT enquiry_id, enquiry_agent, enquiry_first_name, enquiry_last_name, enquiry_email, enquiry_mobile
             FROM `{$prefix}enquiry`
             WHERE enquiry_site_id = {$siteId} AND enquiry_id = {$leadId}
             LIMIT 1"
        );
        if ($q && mysqli_num_rows($q) > 0) {
            $row = mysqli_fetch_assoc($q);
        }
    }

    if (!$row && !empty($email)) {
        $escEmail = mysqli_real_escape_string($connection, strtolower(trim($email)));
        $q = @mysqli_query(
            $connection,
            "SELECT enquiry_id, enquiry_agent, enquiry_first_name, enquiry_last_name, enquiry_email, enquiry_mobile
             FROM `{$prefix}enquiry`
             WHERE enquiry_site_id = {$siteId} AND LOWER(TRIM(enquiry_email)) = '{$escEmail}'
             ORDER BY enquiry_id DESC
             LIMIT 1"
        );
        if ($q && mysqli_num_rows($q) > 0) {
            $row = mysqli_fetch_assoc($q);
        }
    }

    if (!$row && !empty($phone)) {
        $digits = preg_replace('/[^0-9]/', '', $phone);
        $last10 = substr($digits, -10);
        if (strlen($last10) >= 8) {
            $escLast10 = mysqli_real_escape_string($connection, $last10);
            $q = @mysqli_query(
                $connection,
                "SELECT enquiry_id, enquiry_agent, enquiry_first_name, enquiry_last_name, enquiry_email, enquiry_mobile
                 FROM `{$prefix}enquiry`
                 WHERE enquiry_site_id = {$siteId}
                   AND RIGHT(REPLACE(REPLACE(REPLACE(REPLACE(COALESCE(enquiry_mobile, ''), '+', ''), '-', ''), ' ', ''), '(', ''), 10) = '{$escLast10}'
                 ORDER BY enquiry_id DESC
                 LIMIT 1"
            );
            if ($q && mysqli_num_rows($q) > 0) {
                $row = mysqli_fetch_assoc($q);
            }
        }
    }

    if ($row) {
        $result['lead_id'] = (int)$row['enquiry_id'];
        $result['agent_id'] = (int)($row['enquiry_agent'] ?? 0);
        $fullName = trim(($row['enquiry_first_name'] ?? '') . ' ' . ($row['enquiry_last_name'] ?? ''));
        $result['customer_name'] = $fullName !== '' ? $fullName : ('Lead #' . $result['lead_id']);
        $result['contact'] = !empty($email) ? $email : (!empty($phone) ? $phone : ($row['enquiry_mobile'] ?? ($row['enquiry_email'] ?? '')));
    }

    return $result;
}

/**
 * Record an agent read notification with channel-appropriate deduplication:
 * - Email: once per unique source_ref (first open only)
 * - WhatsApp: groups read bursts within 5 minutes per (site_id, user_id, chat_id)
 */
function recordAgentReadNotification($connection, array $params)
{
    if (!$connection) {
        return false;
    }

    initReadNotificationsSchema($connection);

    $prefix = defined('TABLE_PREFIX') ? TABLE_PREFIX : 'isw_';
    $siteId = (int)($params['site_id'] ?? 0);
    if ($siteId <= 0) {
        return false;
    }

    $targetUserId = (int)($params['target_user_id'] ?? 0);
    $leadId = (int)($params['lead_id'] ?? 0);
    $chatId = (int)($params['chat_id'] ?? 0);
    $channel = ($params['channel'] ?? '') === 'email' ? 'email' : 'whatsapp';
    $sourceRef = trim((string)($params['source_ref'] ?? ''));
    $customerName = trim((string)($params['customer_name'] ?? ''));
    $customerContact = trim((string)($params['customer_contact'] ?? ''));
    $title = trim((string)($params['title'] ?? ''));
    $previewText = trim((string)($params['preview_text'] ?? ''));
    $targetUrl = trim((string)($params['target_url'] ?? '/dashboard/leads/list/'));
    $eventTime = trim((string)($params['event_time'] ?? ''));

    if ($customerName === '') {
        $customerName = $leadId > 0 ? ('Lead #' . $leadId) : ($customerContact !== '' ? $customerContact : 'Customer');
    }
    if ($title === '') {
        $title = $channel === 'email'
            ? "{$customerName} read your email"
            : "{$customerName} read your WhatsApp message";
    }

    $escSourceRef = mysqli_real_escape_string($connection, substr($sourceRef, 0, 120));
    $escCustName = mysqli_real_escape_string($connection, substr($customerName, 0, 180));
    $escContact = mysqli_real_escape_string($connection, substr($customerContact, 0, 180));
    $escTitle = mysqli_real_escape_string($connection, substr($title, 0, 255));
    $escPreview = mysqli_real_escape_string($connection, substr($previewText, 0, 500));
    $escUrl = mysqli_real_escape_string($connection, substr($targetUrl, 0, 500));
    $eventAtSql = ($eventTime !== '' && strtotime($eventTime) !== false)
        ? ("'" . date('Y-m-d H:i:s', strtotime($eventTime)) . "'")
        : "NOW()";

    if ($channel === 'email') {
        if ($sourceRef !== '') {
            $dupQ = @mysqli_query(
                $connection,
                "SELECT notif_id FROM `{$prefix}agent_read_notification`
                 WHERE notif_site_id = {$siteId} AND notif_channel = 'email' AND notif_source_ref = '{$escSourceRef}'
                 LIMIT 1"
            );
            if ($dupQ && mysqli_num_rows($dupQ) > 0) {
                return true;
            }
        }
    } else {
        // WhatsApp 5-minute burst grouping per (site, agent, chat)
        if ($chatId > 0) {
            $burstQ = @mysqli_query(
                $connection,
                "SELECT notif_id, notif_event_count FROM `{$prefix}agent_read_notification`
                 WHERE notif_site_id = {$siteId}
                   AND notif_channel = 'whatsapp'
                   AND notif_target_user_id = {$targetUserId}
                   AND notif_chat_id = {$chatId}
                   AND notif_last_event_at >= DATE_SUB(NOW(), INTERVAL 5 MINUTE)
                 ORDER BY notif_id DESC
                 LIMIT 1"
            );
            if ($burstQ && $bRow = mysqli_fetch_assoc($burstQ)) {
                $existingId = (int)$bRow['notif_id'];
                $newCount = ((int)$bRow['notif_event_count']) + 1;
                $groupedTitle = "{$customerName} read {$newCount} WhatsApp messages";
                $escGroupedTitle = mysqli_real_escape_string($connection, substr($groupedTitle, 0, 255));

                return (bool)@mysqli_query(
                    $connection,
                    "UPDATE `{$prefix}agent_read_notification`
                     SET notif_event_count = {$newCount},
                         notif_title = '{$escGroupedTitle}',
                         notif_preview_text = IF('{$escPreview}' != '', '{$escPreview}', notif_preview_text),
                         notif_lead_id = IF({$leadId} > 0, {$leadId}, notif_lead_id),
                         notif_target_url = IF('{$escUrl}' != '', '{$escUrl}', notif_target_url),
                         notif_is_read = 0,
                         notif_read_at = NULL,
                         notif_last_event_at = {$eventAtSql}
                     WHERE notif_id = {$existingId} AND notif_site_id = {$siteId}"
                );
            }
        }
    }

    $insertSql = "INSERT INTO `{$prefix}agent_read_notification`
        (notif_site_id, notif_target_user_id, notif_lead_id, notif_chat_id, notif_channel, notif_source_ref,
         notif_customer_name, notif_customer_contact, notif_title, notif_preview_text, notif_event_count,
         notif_target_url, notif_is_read, notif_last_event_at, notif_created_at)
        VALUES
        ({$siteId}, {$targetUserId}, {$leadId}, {$chatId}, '{$channel}', '{$escSourceRef}',
         '{$escCustName}', '{$escContact}', '{$escTitle}', '{$escPreview}', 1,
         '{$escUrl}', 0, {$eventAtSql}, NOW())";

    return (bool)@mysqli_query($connection, $insertSql);
}
