<?php

/**
 * WhatsApp Device & Outbound Messaging Helper
 * Path: api/v3/whatsapp/device_helper.php
 * Handles device resolution priority (assigned user device > default device > single connected device)
 * and direct WhatsApp outbound messaging across Itinerary, Quotation, and Chat features.
 */

date_default_timezone_set('Asia/Kolkata');

if (!defined('TABLE_PREFIX')) {
    define('TABLE_PREFIX', 'isw_');
}

require_once __DIR__ . '/phone_helper.php';

/**
 * Resolves the appropriate WhatsApp device for an outbound message or action.
 * Priority rules:
 * 1. User Assigned Device: If a WhatsApp device is assigned to the sender user and is connected,
 *    USE THIS DEVICE (do NOT use default device).
 * 2. Default Device: If sender user has no assigned device, use the site's default device (device_is_default = 1).
 * 3. Site Configuration Default: whatsapp_default_device_id in isw_site_configuration.
 * 4. Single Connected Device: If only 1 device is connected on the site, use this device.
 * 5. Any Connected Device: Earliest connected device on the site.
 *
 * @param mysqli $connection
 * @param int $siteId
 * @param int $senderUserId
 * @return array|null Device associative array or null if no connected device exists
 */
function resolveSenderWhatsAppDevice($connection, $siteId, $senderUserId = 0, array $options = [])
{
    if (!$connection || $siteId <= 0) {
        return null;
    }

    $siteId = (int)$siteId;
    $senderUserId = (int)$senderUserId;
    $prefix = defined('TABLE_PREFIX') ? TABLE_PREFIX : 'isw_';

    // 1. Check if explicit sender user has an assigned connected device
    if ($senderUserId > 0) {
        $agQ = mysqli_query($connection, "SELECT * FROM {$prefix}whatsapp_device 
            WHERE device_site_id = {$siteId} 
              AND device_assigned_user_id = {$senderUserId} 
              AND device_status = 'connected' 
            LIMIT 1");
        if ($agQ && mysqli_num_rows($agQ) > 0) {
            $dev = mysqli_fetch_assoc($agQ);
            $dev['resolved_reason'] = 'user_assigned';
            return $dev;
        }
    }

    // 2. Check if a Lead is associated and has an assigned agent with a connected WhatsApp device
    $leadId = isset($options['lead_id']) ? (int)$options['lead_id'] : (isset($options['enquiry_id']) ? (int)$options['enquiry_id'] : 0);
    $recipientPhone = trim($options['recipient_phone'] ?? ($options['phone'] ?? ''));

    if ($leadId <= 0 && !empty($recipientPhone)) {
        $rDigits = preg_replace('/[^0-9]/', '', $recipientPhone);
        $last10 = substr($rDigits, -10);
        if (strlen($last10) >= 8) {
            $esc10 = mysqli_real_escape_string($connection, $last10);
            $lFindQ = mysqli_query($connection, "SELECT enquiry_id, enquiry_agent FROM {$prefix}enquiry 
                WHERE enquiry_site_id = {$siteId} AND enquiry_mobile LIKE '%{$esc10}' 
                ORDER BY enquiry_id DESC LIMIT 1");
            if ($lFindQ && $lRow = mysqli_fetch_assoc($lFindQ)) {
                $leadId = (int)$lRow['enquiry_id'];
                $foundAgent = (int)($lRow['enquiry_agent'] ?? 0);
            }
        }
    }

    if ($leadId > 0) {
        if (!isset($foundAgent)) {
            $leadAgQ = mysqli_query($connection, "SELECT enquiry_agent FROM {$prefix}enquiry 
                WHERE enquiry_id = {$leadId} AND enquiry_site_id = {$siteId} LIMIT 1");
            $foundAgent = ($leadAgQ && $lr = mysqli_fetch_assoc($leadAgQ)) ? (int)$lr['enquiry_agent'] : 0;
        }

        if ($foundAgent > 0) {
            $leadDevQ = mysqli_query($connection, "SELECT * FROM {$prefix}whatsapp_device 
                WHERE device_site_id = {$siteId} 
                  AND device_assigned_user_id = {$foundAgent} 
                  AND device_status = 'connected' 
                LIMIT 1");
            if ($leadDevQ && mysqli_num_rows($leadDevQ) > 0) {
                $dev = mysqli_fetch_assoc($leadDevQ);
                $dev['resolved_reason'] = 'lead_assigned_agent';
                return $dev;
            }
        }
    }

    // 3. Check if recipient has an ongoing conversation with an established connected device
    if (!empty($recipientPhone)) {
        $normP = normalizeWhatsAppPhone($recipientPhone);
        $cleanP = preg_replace('/[^0-9]/', '', $normP);
        $last10P = substr($cleanP, -10);
        if (strlen($last10P) >= 8) {
            $esc10P = mysqli_real_escape_string($connection, $last10P);
            $chatDevQ = mysqli_query($connection, "SELECT chat_device_phone FROM {$prefix}whatsapp_chat 
                WHERE chat_site_id = {$siteId} AND chat_phone LIKE '%{$esc10P}' AND chat_device_phone IS NOT NULL AND chat_device_phone != '' AND chat_device_phone != 'CRM'
                ORDER BY chat_id DESC LIMIT 1");
            if ($chatDevQ && $cdRow = mysqli_fetch_assoc($chatDevQ)) {
                $cDevPhone = preg_replace('/[^0-9]/', '', $cdRow['chat_device_phone']);
                $cDevLast10 = substr($cDevPhone, -10);
                if (strlen($cDevLast10) >= 8) {
                    $escCD = mysqli_real_escape_string($connection, $cDevLast10);
                    $estDevQ = mysqli_query($connection, "SELECT * FROM {$prefix}whatsapp_device 
                        WHERE device_site_id = {$siteId} AND device_phone LIKE '%{$escCD}' AND device_status = 'connected' LIMIT 1");
                    if ($estDevQ && mysqli_num_rows($estDevQ) > 0) {
                        $estDev = mysqli_fetch_assoc($estDevQ);
                        $estDevUserId = (int)($estDev['device_assigned_user_id'] ?? 0);
                        // Strict Isolation Rule:
                        // If lead is assigned to Agent A, NEVER use Agent B's personal device!
                        if (!empty($foundAgent) && $foundAgent > 0 && $estDevUserId > 0 && $estDevUserId !== $foundAgent) {
                            // Mismatch: Established chat was with another agent, do not hijack for this lead
                        } else {
                            $estDev['resolved_reason'] = 'established_chat_device';
                            return $estDev;
                        }
                    }
                }
            }
        }
    }

    // 4. Check site's explicit default device
    $defQ = mysqli_query($connection, "SELECT * FROM {$prefix}whatsapp_device 
        WHERE device_site_id = {$siteId} 
          AND device_is_default = 1 
          AND device_status = 'connected' 
        LIMIT 1");
    if ($defQ && mysqli_num_rows($defQ) > 0) {
        $dev = mysqli_fetch_assoc($defQ);
        $dev['resolved_reason'] = 'site_default';
        return $dev;
    }

    // 5. Check site_configuration whatsapp_default_device_id
    $cfgDefQ = mysqli_query($connection, "SELECT site_configuration_value FROM {$prefix}site_configuration 
        WHERE site_configuration_site_id = {$siteId} 
          AND site_configuration_key = 'whatsapp_default_device_id' 
        LIMIT 1");
    if ($cfgDefQ && mysqli_num_rows($cfgDefQ) > 0) {
        $cfgRow = mysqli_fetch_assoc($cfgDefQ);
        $cfgDevId = (int)($cfgRow['site_configuration_value'] ?? 0);
        if ($cfgDevId > 0) {
            $chkQ = mysqli_query($connection, "SELECT * FROM {$prefix}whatsapp_device 
                WHERE device_site_id = {$siteId} 
                  AND device_id = {$cfgDevId} 
                  AND device_status = 'connected' 
                LIMIT 1");
            if ($chkQ && mysqli_num_rows($chkQ) > 0) {
                $dev = mysqli_fetch_assoc($chkQ);
                $dev['resolved_reason'] = 'site_configuration';
                return $dev;
            }
        }
    }

    // 6. If only 1 device is connected on the site, use this device
    $cntQ = mysqli_query($connection, "SELECT COUNT(*) as cnt FROM {$prefix}whatsapp_device 
        WHERE device_site_id = {$siteId} AND device_status = 'connected'");
    $connectedCount = ($cntQ && $cr = mysqli_fetch_assoc($cntQ)) ? (int)$cr['cnt'] : 0;

    if ($connectedCount === 1) {
        $singleQ = mysqli_query($connection, "SELECT * FROM {$prefix}whatsapp_device 
            WHERE device_site_id = {$siteId} AND device_status = 'connected' 
            LIMIT 1");
        if ($singleQ && mysqli_num_rows($singleQ) > 0) {
            $dev = mysqli_fetch_assoc($singleQ);
            $dev['resolved_reason'] = 'single_connected_device';
            return $dev;
        }
    }

    // Note: Do NOT blindly fall back to arbitrary other sales agents' private connected devices.
    // In multi-agent environments, sending from another agent's phone causes severe cross-agent message leakage.

    return null;
}

/**
 * Ensures that if the site has only 1 device, or no default device is configured yet,
 * the newly added/connected device is automatically marked as default.
 *
 * @param mysqli $connection
 * @param int $siteId
 * @param string|int|null $sessionIdOrDevId
 */
function ensureFirstDeviceIsDefault($connection, $siteId, $sessionIdOrDevId = null)
{
    if (!$connection || $siteId <= 0) {
        return;
    }

    $siteId = (int)$siteId;
    $prefix = defined('TABLE_PREFIX') ? TABLE_PREFIX : 'isw_';

    // Check if any device is currently marked as default
    $hasDefQ = mysqli_query($connection, "SELECT device_id FROM {$prefix}whatsapp_device 
        WHERE device_site_id = {$siteId} AND device_is_default = 1 LIMIT 1");
    $hasDefault = ($hasDefQ && mysqli_num_rows($hasDefQ) > 0);

    // Total device count
    $totQ = mysqli_query($connection, "SELECT COUNT(*) as cnt FROM {$prefix}whatsapp_device 
        WHERE device_site_id = {$siteId}");
    $totalCount = ($totQ && $tr = mysqli_fetch_assoc($totQ)) ? (int)$tr['cnt'] : 0;

    // If no default exists, or only 1 device is on site, mark this device as default!
    if (!$hasDefault || $totalCount <= 1) {
        $targetDevId = 0;
        if (!empty($sessionIdOrDevId)) {
            if (is_numeric($sessionIdOrDevId) && (int)$sessionIdOrDevId > 0) {
                $targetDevId = (int)$sessionIdOrDevId;
            } else {
                $escSess = mysqli_real_escape_string($connection, (string)$sessionIdOrDevId);
                $devQ = mysqli_query($connection, "SELECT device_id FROM {$prefix}whatsapp_device 
                    WHERE device_site_id = {$siteId} AND device_session_id = '{$escSess}' LIMIT 1");
                if ($devQ && $dr = mysqli_fetch_assoc($devQ)) {
                    $targetDevId = (int)$dr['device_id'];
                }
            }
        }

        if ($targetDevId <= 0) {
            $firstDevQ = mysqli_query($connection, "SELECT device_id FROM {$prefix}whatsapp_device 
                WHERE device_site_id = {$siteId} ORDER BY device_id ASC LIMIT 1");
            if ($firstDevQ && $fr = mysqli_fetch_assoc($firstDevQ)) {
                $targetDevId = (int)$fr['device_id'];
            }
        }

        if ($targetDevId > 0) {
            mysqli_query($connection, "UPDATE {$prefix}whatsapp_device 
                SET device_is_default = 0 
                WHERE device_site_id = {$siteId}");
            mysqli_query($connection, "UPDATE {$prefix}whatsapp_device 
                SET device_is_default = 1 
                WHERE device_site_id = {$siteId} AND device_id = {$targetDevId}");

            // Persist to site_configuration
            $escKey = mysqli_real_escape_string($connection, 'whatsapp_default_device_id');
            $escVal = mysqli_real_escape_string($connection, (string)$targetDevId);
            mysqli_query($connection, "INSERT INTO {$prefix}site_configuration 
                (site_configuration_site_id, site_configuration_key, site_configuration_value, site_configuration_status)
                VALUES ({$siteId}, '{$escKey}', '{$escVal}', 1)
                ON DUPLICATE KEY UPDATE site_configuration_value = '{$escVal}'");
        }
    }
}

/**
 * Dispatches an outbound WhatsApp message directly via the appropriate WhatsApp device.
 * Enforces sender assigned device > default device > single connected device.
 * Updates chat history and timeline in isw_whatsapp_chat and isw_whatsapp_message.
 *
 * @param mysqli $connection
 * @param int $siteId
 * @param int $senderUserId
 * @param string $recipientPhone
 * @param string $messageText
 * @param array $options [lead_id, type, media_url, file_name, device_id]
 * @return array ['status' => 'success'|'error', 'msg' => '...', 'device' => array]
 */
function sendWhatsAppDirectMessage($connection, $siteId, $senderUserId, $recipientPhone, $messageText, array $options = [])
{
    if (!$connection || $siteId <= 0) {
        return ['status' => 'error', 'msg' => 'Invalid database connection or site identifier.'];
    }

    $siteId = (int)$siteId;
    $senderUserId = (int)$senderUserId;
    $prefix = defined('TABLE_PREFIX') ? TABLE_PREFIX : 'isw_';

    // 1. Resolve Device
    // Rule: If user has an assigned device, use it. Else use default (or single connected device).
    $device = null;
    $forcedDeviceId = isset($options['device_id']) && (int)$options['device_id'] > 0 ? (int)$options['device_id'] : 0;

    // Check if user has an assigned device first
    if ($senderUserId > 0) {
        $agQ = mysqli_query($connection, "SELECT * FROM {$prefix}whatsapp_device 
            WHERE device_site_id = {$siteId} 
              AND device_assigned_user_id = {$senderUserId} 
              AND device_status = 'connected' 
            LIMIT 1");
        if ($agQ && mysqli_num_rows($agQ) > 0) {
            $device = mysqli_fetch_assoc($agQ);
        }
    }

    // If no assigned device, use forcedDeviceId (if valid) or standard resolution
    if (!$device && $forcedDeviceId > 0) {
        $fdQ = mysqli_query($connection, "SELECT * FROM {$prefix}whatsapp_device 
            WHERE device_site_id = {$siteId} AND device_id = {$forcedDeviceId} AND device_status = 'connected' LIMIT 1");
        if ($fdQ && mysqli_num_rows($fdQ) > 0) {
            $device = mysqli_fetch_assoc($fdQ);
        }
    }

    if (empty($options['recipient_phone']) && !empty($recipientPhone)) {
        $options['recipient_phone'] = $recipientPhone;
    }

    if (!$device) {
        $device = resolveSenderWhatsAppDevice($connection, $siteId, $senderUserId, $options);
    }

    if (!$device || empty($device['device_session_id'])) {
        return [
            'status' => 'error',
            'msg'    => 'No active or connected WhatsApp device found. Please connect or assign a device first.'
        ];
    }

    $targetSessionId = $device['device_session_id'];
    $senderPhone = !empty($device['device_phone']) ? $device['device_phone'] : '';
    if (empty($senderPhone) || $senderPhone === 'CRM') {
        $devPCheck = mysqli_query($connection, "SELECT device_phone FROM {$prefix}whatsapp_device 
            WHERE device_site_id = {$siteId} AND device_phone IS NOT NULL AND device_phone != '' 
            ORDER BY (device_status = 'connected') DESC, device_id DESC LIMIT 1");
        if ($devPCheck && mysqli_num_rows($devPCheck) > 0) {
            $dpRow = mysqli_fetch_assoc($devPCheck);
            $senderPhone = $dpRow['device_phone'];
        }
    }
    if (empty($senderPhone)) {
        $senderPhone = 'CRM';
    }

    // 2. Clean and format recipient phone
    $rDigits = preg_replace('/[^0-9]/', '', (string)$recipientPhone);
    if (str_starts_with($rDigits, '0')) {
        $rDigits = ltrim($rDigits, '0');
    }
    if (strlen($rDigits) === 10) {
        $rDigits = '91' . $rDigits;
    }
    if (strlen($rDigits) < 8) {
        return [
            'status' => 'error',
            'msg'    => 'Recipient phone number is invalid (' . $recipientPhone . ').'
        ];
    }
    $cleanRecipientPhone = '+' . $rDigits;
    $escRecipientPhone = mysqli_real_escape_string($connection, $cleanRecipientPhone);

    // 3. Resolve or create chat conversation (strictly scoped by sender device to honor uq_site_dev_phone)
    @set_time_limit(90);
    $leadId = isset($options['lead_id']) ? (int)$options['lead_id'] : (isset($options['enquiry_id']) ? (int)$options['enquiry_id'] : 0);
    $chatId = isset($options['chat_id']) ? (int)$options['chat_id'] : 0;
    $escSenderPhone = mysqli_real_escape_string($connection, $senderPhone);
    $normRecipientPhone = normalizeWhatsAppPhone($cleanRecipientPhone);
    $strictRecipientCond = buildStrictPhoneCondition($connection, 'chat_phone', $normRecipientPhone);
    $matchedChatDevPhone = null;

    if ($chatId <= 0) {
        try {
            $chatQ = mysqli_query($connection, "SELECT chat_id, chat_device_phone, chat_lead_id FROM {$prefix}whatsapp_chat 
                WHERE chat_site_id = {$siteId} 
                  AND {$strictRecipientCond}
                  AND (chat_device_phone = '{$escSenderPhone}' OR chat_device_phone IS NULL OR chat_device_phone = '' OR chat_device_phone = 'CRM')
                ORDER BY (chat_device_phone = '{$escSenderPhone}') DESC, (chat_phone = '{$escRecipientPhone}') DESC, chat_id DESC 
                LIMIT 1");
            if ($chatQ && mysqli_num_rows($chatQ) > 0) {
                $cRow = mysqli_fetch_assoc($chatQ);
                $chatId = (int)$cRow['chat_id'];
                $matchedChatDevPhone = $cRow['chat_device_phone'] ?? null;
            }
        } catch (\Throwable $e) {
            error_log("[Aleya V3 WhatsApp] Chat lookup warning: " . $e->getMessage());
        }

        if ($chatId <= 0) {
            $leadSql = $leadId > 0 ? $leadId : "NULL";
            try {
                mysqli_query($connection, "INSERT INTO {$prefix}whatsapp_chat 
                    (chat_site_id, chat_phone, chat_name, chat_device_phone, chat_lead_id) 
                    VALUES ({$siteId}, '{$escRecipientPhone}', '{$escRecipientPhone}', '{$escSenderPhone}', {$leadSql})
                    ON DUPLICATE KEY UPDATE chat_id = LAST_INSERT_ID(chat_id), chat_updated_at = NOW()");
                $chatId = (int)mysqli_insert_id($connection);
                $matchedChatDevPhone = $senderPhone;
            } catch (\Throwable $e) {
                // Fallback lookup if duplicate key or concurrent insert occurred
                try {
                    $fallbackChatQ = mysqli_query($connection, "SELECT chat_id, chat_device_phone FROM {$prefix}whatsapp_chat 
                        WHERE chat_site_id = {$siteId} AND {$strictRecipientCond} AND chat_device_phone = '{$escSenderPhone}' 
                        ORDER BY chat_id DESC LIMIT 1");
                    if ($fallbackChatQ && $fRow = mysqli_fetch_assoc($fallbackChatQ)) {
                        $chatId = (int)$fRow['chat_id'];
                        $matchedChatDevPhone = $fRow['chat_device_phone'] ?? $senderPhone;
                    }
                } catch (\Throwable $e2) {
                    error_log("[Aleya V3 WhatsApp] Chat create fallback error: " . $e2->getMessage());
                }
            }
        }
    }

    // Associate lead and heal chat_device_phone safely (never colliding with uq_site_dev_phone)
    if ($chatId > 0) {
        $isLegacyDev = ($matchedChatDevPhone === null || $matchedChatDevPhone === '' || $matchedChatDevPhone === 'CRM');
        if ($isLegacyDev) {
            try {
                $dupDevQ = mysqli_query($connection, "SELECT chat_id FROM {$prefix}whatsapp_chat 
                    WHERE chat_site_id = {$siteId} AND {$strictRecipientCond} AND chat_device_phone = '{$escSenderPhone}' AND chat_id != {$chatId} 
                    LIMIT 1");
                if ($dupDevQ && $dupRow = mysqli_fetch_assoc($dupDevQ)) {
                    $chatId = (int)$dupRow['chat_id'];
                    $isLegacyDev = false;
                }
            } catch (\Throwable $e) {
                // Safe to continue without switching
            }
        }

        try {
            $updateParts = [];
            if ($leadId > 0) {
                $updateParts[] = "chat_lead_id = IF(chat_lead_id IS NULL OR chat_lead_id = 0, {$leadId}, chat_lead_id)";
            }
            if ($isLegacyDev) {
                $updateParts[] = "chat_device_phone = IF(chat_device_phone IS NULL OR chat_device_phone = '' OR chat_device_phone = 'CRM', '{$escSenderPhone}', chat_device_phone)";
            }
            if (!empty($updateParts)) {
                mysqli_query($connection, "UPDATE {$prefix}whatsapp_chat SET " . implode(', ', $updateParts) . " WHERE chat_id = {$chatId}");
            }
        } catch (\Throwable $e) {
            if ($leadId > 0) {
                try {
                    mysqli_query($connection, "UPDATE {$prefix}whatsapp_chat 
                        SET chat_lead_id = IF(chat_lead_id IS NULL OR chat_lead_id = 0, {$leadId}, chat_lead_id) 
                        WHERE chat_id = {$chatId}");
                } catch (\Throwable $e2) {
                }
            }
        }
    }

    $type = trim($options['type'] ?? 'text');
    $mediaUrl = trim($options['media_url'] ?? ($options['media'] ?? ''));
    $diskPath = trim($options['disk_path'] ?? ($options['file_path'] ?? ''));
    $fileName = trim($options['file_name'] ?? ($options['fileName'] ?? 'Document.pdf'));
    $now = date('Y-m-d H:i:s');
    $waMsgId = 'crm_out_' . uniqid('', true);

    $escText = mysqli_real_escape_string($connection, $messageText);
    $escMedia = mysqli_real_escape_string($connection, $mediaUrl);
    $escSender = mysqli_real_escape_string($connection, $senderPhone);
    $escReceiver = mysqli_real_escape_string($connection, $cleanRecipientPhone);
    $escType = mysqli_real_escape_string($connection, $type);

    // 4. Record outgoing message in database
    $msgId = 0;
    try {
        $msgSql = "INSERT INTO {$prefix}whatsapp_message 
                   (message_site_id, message_chat_id, message_wa_id, message_direction, message_sender, message_receiver, message_type, message_text, message_media_url, message_status, message_created_at)
                   VALUES ({$siteId}, {$chatId}, '{$waMsgId}', 'outgoing', '{$escSender}', '{$escReceiver}', '{$escType}', '{$escText}', '{$escMedia}', 'sent', '{$now}')";
        mysqli_query($connection, $msgSql);
        $msgId = (int)mysqli_insert_id($connection);
    } catch (\Throwable $e) {
        error_log("[Aleya V3 WhatsApp] Message log insert failed: " . $e->getMessage());
    }

    // 5. Update chat thread summary (do not overwrite another device's chat_device_phone)
    if ($chatId > 0) {
        $previewText = !empty($messageText) ? $messageText : (!empty($mediaUrl) ? ($type === 'document' ? '📄 Document' : '📷 Photo') : '[Attachment]');
        $escPreview = mysqli_real_escape_string($connection, $previewText);
        try {
            mysqli_query($connection, "UPDATE {$prefix}whatsapp_chat 
                SET chat_last_message = '{$escPreview}', 
                    chat_last_message_time = '{$now}',
                    chat_updated_at = '{$now}'
                WHERE chat_id = {$chatId} AND chat_site_id = {$siteId}");
        } catch (\Throwable $e) {
            error_log("[Aleya V3 WhatsApp] Chat summary update warning: " . $e->getMessage());
        }
    }

    // 6. Forward payload to WhatsApp Gateway daemon
    $gwUrl = 'http://127.0.0.1:3001';
    try {
        $gwQ = mysqli_query($connection, "SELECT site_configuration_value FROM {$prefix}site_configuration 
            WHERE site_configuration_site_id = {$siteId} AND site_configuration_key = 'whatsapp_web_gateway_url' LIMIT 1");
        if ($gwQ && mysqli_num_rows($gwQ) > 0) {
            $gwRow = mysqli_fetch_assoc($gwQ);
            if (!empty($gwRow['site_configuration_value'])) {
                $gwUrl = trim($gwRow['site_configuration_value']);
            }
        }
    } catch (\Throwable $e) {
    }

    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
        || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);
    $scheme = $isHttps ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'] ?? '127.0.0.1';
    $dynamicWebhookUrl = $scheme . $host . '/api/v3/whatsapp/webhook/';

    $gwPayload = json_encode([
        'site_id'     => $siteId,
        'session_id'  => $targetSessionId,
        'webhook_url' => $dynamicWebhookUrl,
        'to'          => $cleanRecipientPhone,
        'message'     => $messageText,
        'media'       => ($type === 'text' ? '' : (!empty($mediaUrl) ? $mediaUrl : $diskPath)),
        'disk_path'   => $diskPath,
        'file_path'   => $diskPath,
        'type'        => $type,
        'file_name'   => $fileName,
        'fileName'    => $fileName,
        'msg_id'      => $waMsgId
    ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    if ($gwPayload === false) {
        $gwPayload = '{}';
    }

    $gwEndpoint = rtrim($gwUrl, '/') . '/send-message';
    $gwRawRes = false;
    $curlErrno = 0;
    $curlError = '';
    $curlHttpCode = 0;

    if (function_exists('curl_init')) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $gwEndpoint);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $gwPayload);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 65);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Content-Length: ' . strlen($gwPayload)
        ]);
        $gwRawRes = curl_exec($ch);
        $curlErrno = curl_errno($ch);
        $curlError = curl_error($ch);
        $curlHttpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
    } elseif (ini_get('allow_url_fopen')) {
        $opts = [
            'http' => [
                'method'        => 'POST',
                'header'        => "Content-Type: application/json\r\n",
                'content'       => $gwPayload,
                'timeout'       => 65,
                'ignore_errors' => true
            ]
        ];
        $ctx = stream_context_create($opts);
        $gwRawRes = @file_get_contents($gwEndpoint, false, $ctx);
    }

    $gwSuccess = false;
    $gwErrorMsg = '';

    if ($gwRawRes !== false) {
        $gwResData = json_decode($gwRawRes, true);
        if (isset($gwResData['status']) && $gwResData['status'] === 'success') {
            $gwSuccess = true;
            if (!empty($gwResData['msg_id']) && $msgId > 0) {
                $realWaId = mysqli_real_escape_string($connection, $gwResData['msg_id']);
                try {
                    mysqli_query($connection, "UPDATE {$prefix}whatsapp_message 
                        SET message_wa_id = '{$realWaId}', message_status = 'sent' 
                        WHERE message_id = {$msgId}");
                } catch (\Throwable $e) {
                }
            }
        } else {
            $gwErrorMsg = $gwResData['message'] ?? ('WhatsApp device was unable to deliver message' . ($curlHttpCode > 0 ? " (HTTP {$curlHttpCode})." : '.'));
        }
    } else {
        if ($curlErrno === 28) {
            // Connection succeeded and payload was sent, but gateway took longer than the HTTP timeout to finish media upload
            error_log("[Aleya V3 WhatsApp] Gateway response timeout (cURL 28: {$curlError}) for {$gwEndpoint}; checking webhook delivery status.");
            if ($msgId > 0) {
                try {
                    $chkSentQ = mysqli_query($connection, "SELECT message_wa_id, message_status FROM {$prefix}whatsapp_message WHERE message_id = {$msgId} LIMIT 1");
                    if ($chkSentQ && $chkRow = mysqli_fetch_assoc($chkSentQ)) {
                        $waIdNow = (string)($chkRow['message_wa_id'] ?? '');
                        $stNow = (string)($chkRow['message_status'] ?? '');
                        if (($waIdNow !== '' && strpos($waIdNow, 'crm_out_') !== 0) || in_array($stNow, ['delivered', 'read'], true)) {
                            $gwSuccess = true;
                        }
                    }
                } catch (\Throwable $e) {
                }
            }
            if (!$gwSuccess) {
                $gwErrorMsg = 'WhatsApp gateway is still processing the media attachment (request timed out waiting for confirmation). Please verify delivery in WhatsApp Inbox before resending.';
            }
        } else {
            error_log("[Aleya V3 WhatsApp] Gateway communication failure (cURL {$curlErrno}: {$curlError}) -> {$gwEndpoint}");
            $gwErrorMsg = 'Could not communicate with WhatsApp gateway daemon on port 3001.';
        }
    }

    if (!$gwSuccess) {
        if ($msgId > 0 && $curlErrno !== 28) {
            try {
                mysqli_query($connection, "UPDATE {$prefix}whatsapp_message 
                    SET message_status = 'failed' 
                    WHERE message_id = {$msgId}");
            } catch (\Throwable $e) {
            }
        }
        return [
            'status'  => 'error',
            'msg'     => $gwErrorMsg ?: 'Failed to send WhatsApp message.',
            'device'  => $device,
            'chat_id' => $chatId
        ];
    }

    return [
        'status'     => 'success',
        'msg'        => 'Message sent successfully via WhatsApp.',
        'device'     => [
            'device_id'   => (int)$device['device_id'],
            'phone'       => $senderPhone,
            'name'        => $device['device_name'] ?? 'WhatsApp Line',
            'session_id'  => $targetSessionId
        ],
        'chat_id'    => $chatId,
        'message_id' => $msgId
    ];
}

/**
 * Applies the configured site timezone (defaults to Asia/Kolkata).
 *
 * @param mysqli $connection
 * @param int $siteId
 * @return string Active timezone identifier
 */
function applyWhatsAppSiteTimezone($connection, int $siteId): string
{
    $siteTimezone = 'Asia/Kolkata';
    if ($connection && $siteId > 0) {
        $prefix = defined('TABLE_PREFIX') ? TABLE_PREFIX : 'isw_';
        $tzQ = mysqli_query($connection, "SELECT site_configuration_value FROM {$prefix}site_configuration WHERE site_configuration_site_id = {$siteId} AND site_configuration_key = 'site_timezone' LIMIT 1");
        if ($tzQ && $tzRow = mysqli_fetch_assoc($tzQ)) {
            if (!empty($tzRow['site_configuration_value'])) {
                $siteTimezone = trim($tzRow['site_configuration_value']);
            }
        }
    }
    @date_default_timezone_set($siteTimezone);
    return $siteTimezone;
}

/**
 * Resolves device metadata (phone, WhatsApp profile name, assigned agent name) for a site/session.
 *
 * @param mysqli $connection
 * @param int $siteId
 * @param string $sessionId
 * @param string $phone
 * @return array|null
 */
function lookupWhatsAppDeviceMeta($connection, int $siteId, string $sessionId, string $phone = ''): ?array
{
    if (!$connection || $siteId <= 0) {
        return null;
    }

    $prefix = defined('TABLE_PREFIX') ? TABLE_PREFIX : 'isw_';
    $trimmedSession = trim($sessionId);
    $cleanPhone = preg_replace('/[^0-9]/', '', $phone);
    $last10 = strlen($cleanPhone) >= 8 ? substr($cleanPhone, -10) : '';

    $baseSql = "SELECT d.device_id, d.device_session_id, d.device_phone, d.device_name, d.device_status, d.device_assigned_user_id,
                   TRIM(CONCAT(COALESCE(p.profile_first_name, ''), ' ', COALESCE(p.profile_last_name, ''))) AS assigned_user_name,
                   u.user_username
            FROM {$prefix}whatsapp_device d
            LEFT JOIN {$prefix}user u ON u.user_id = d.device_assigned_user_id
            LEFT JOIN {$prefix}profile p ON p.profile_user_id = u.user_id
            WHERE d.device_site_id = {$siteId}";

    if ($trimmedSession !== '') {
        $rawSuffix = preg_replace('/^site_\d+_/', '', $trimmedSession);
        $candidates = array_values(array_unique(array_filter([
            $trimmedSession,
            $rawSuffix,
            'site_' . $siteId . '_' . $rawSuffix
        ])));
        $escList = implode("','", array_map(static function ($s) use ($connection) {
            return mysqli_real_escape_string($connection, $s);
        }, $candidates));
        $res = mysqli_query($connection, "{$baseSql} AND d.device_session_id IN ('{$escList}') ORDER BY d.device_id DESC LIMIT 1");
        if ($res && mysqli_num_rows($res) > 0) {
            return mysqli_fetch_assoc($res);
        }
    }

    if ($last10 !== '') {
        $escLast10 = mysqli_real_escape_string($connection, $last10);
        $res = mysqli_query($connection, "{$baseSql} AND REPLACE(REPLACE(REPLACE(COALESCE(d.device_phone, ''), '+', ''), ' ', ''), '-', '') LIKE '%{$escLast10}' ORDER BY d.device_id DESC LIMIT 1");
        if ($res && mysqli_num_rows($res) > 0) {
            return mysqli_fetch_assoc($res);
        }
    }

    return null;
}

/**
 * Handles device disconnection notification from WhatsApp gateway daemon.
 * Updates device status, records dashboard alert in isw_site_configuration,
 * and sends a throttled email alert to the site administrator.
 *
 * @param mysqli $connection
 * @param int $siteId
 * @param string $sessionId
 * @param string $phone
 * @param string $reason
 * @param int $statusCode
 * @param string $deviceName
 * @param bool $skipDashboardAlert
 * @return bool
 */
function handleWhatsAppDeviceDisconnection($connection, $siteId, $sessionId, $phone = '', $reason = '', $statusCode = 0, $deviceName = '', $skipDashboardAlert = false)
{
    if (!$connection || (int)$siteId <= 0) {
        return false;
    }

    $siteId = (int)$siteId;
    $prefix = defined('TABLE_PREFIX') ? TABLE_PREFIX : 'isw_';
    applyWhatsAppSiteTimezone($connection, $siteId);

    $devRow = lookupWhatsAppDeviceMeta($connection, $siteId, (string)$sessionId, (string)$phone);
    $resolvedPhone = trim((string)$phone);
    if (empty($resolvedPhone) && $devRow && !empty($devRow['device_phone'])) {
        $resolvedPhone = trim((string)$devRow['device_phone']);
    }

    $resolvedName = trim((string)$deviceName);
    if (empty($resolvedName) && $devRow && !empty($devRow['device_name'])) {
        $resolvedName = trim((string)$devRow['device_name']);
    }
    $assignedAgentName = '';
    if ($devRow) {
        $assignedAgentName = trim((string)($devRow['assigned_user_name'] ?? ''));
        if (empty($assignedAgentName) && !empty($devRow['user_username'])) {
            $assignedAgentName = trim((string)$devRow['user_username']);
        }
    }
    if (!empty($assignedAgentName) && empty($resolvedName)) {
        $resolvedName = $assignedAgentName;
    } elseif (!empty($assignedAgentName) && !empty($resolvedName) && strcasecmp($assignedAgentName, $resolvedName) !== 0) {
        $resolvedName = "{$resolvedName} ({$assignedAgentName})";
    }

    // Ignore unscanned QR timeouts for temporary sessions that never linked a WhatsApp number
    if (empty($resolvedPhone) && (!$devRow || ($devRow['device_status'] ?? '') !== 'connected')) {
        return false;
    }

    $escSession = mysqli_real_escape_string($connection, trim((string)$sessionId));
    $escReason = mysqli_real_escape_string($connection, trim(substr($reason ?: 'Connection dropped', 0, 250)));
    $now = date('Y-m-d H:i:s');

    // 1. Mark device as disconnected in isw_whatsapp_device
    if ($devRow && !empty($devRow['device_id'])) {
        mysqli_query($connection, "UPDATE {$prefix}whatsapp_device 
            SET device_status = 'disconnected',
                device_error_reason = '{$escReason}',
                device_disconnected_at = '{$now}'
            WHERE device_site_id = {$siteId} AND device_id = " . (int)$devRow['device_id']);
    } elseif (!empty($escSession)) {
        mysqli_query($connection, "UPDATE {$prefix}whatsapp_device 
            SET device_status = 'disconnected',
                device_error_reason = '{$escReason}',
                device_disconnected_at = '{$now}'
            WHERE device_site_id = {$siteId} AND (device_session_id = '{$escSession}' OR device_session_id LIKE '%{$escSession}')");
    }

    // 2. Count active connected devices remaining on this site
    $remQ = mysqli_query($connection, "SELECT COUNT(*) as cnt FROM {$prefix}whatsapp_device 
        WHERE device_site_id = {$siteId} AND device_status = 'connected'");
    $remCount = ($remQ && $r = mysqli_fetch_assoc($remQ)) ? (int)$r['cnt'] : 0;

    // If no active devices remain connected, update site configuration status
    if ($remCount === 0) {
        mysqli_query($connection, "INSERT INTO {$prefix}site_configuration 
            (site_configuration_site_id, site_configuration_key, site_configuration_value, site_configuration_status)
            VALUES ({$siteId}, 'whatsapp_web_status', 'disconnected', 1)
            ON DUPLICATE KEY UPDATE site_configuration_value = 'disconnected'");
    }

    // 3. Save In-App Dashboard Alert flag in isw_site_configuration (unless manual CRM disconnect)
    if (!$skipDashboardAlert) {
        $alertData = [
            'status'                   => 'disconnected',
            'session_id'               => $sessionId,
            'name'                     => $resolvedName,
            'phone'                    => $resolvedPhone,
            'reason'                   => $reason ?: 'Connection dropped',
            'status_code'              => (int)$statusCode,
            'disconnected_at'          => $now,
            'active_devices_remaining' => $remCount,
            'dismissed'                => 0
        ];
        $escAlertJson = mysqli_real_escape_string($connection, json_encode($alertData));
        mysqli_query($connection, "INSERT INTO {$prefix}site_configuration 
            (site_configuration_site_id, site_configuration_key, site_configuration_value, site_configuration_status)
            VALUES ({$siteId}, 'whatsapp_disconnect_alert', '{$escAlertJson}', 1)
            ON DUPLICATE KEY UPDATE site_configuration_value = '{$escAlertJson}'");
    }

    // 4. Send email alert to Site Administrator (throttled per device to at most 1 email per 30 minutes)
    sendWhatsAppDisconnectionEmail($connection, $siteId, $sessionId, $resolvedPhone, $reason, $statusCode, $remCount, $resolvedName, $now);

    return true;
}

/**
 * Resolves the site administrator email address for alerts.
 *
 * @param mysqli $connection
 * @param int $siteId
 * @param array $siteCfg
 * @return string
 */
function resolveSiteAdminAlertEmail($connection, int $siteId, array $siteCfg): string
{
    $prefix = defined('TABLE_PREFIX') ? TABLE_PREFIX : 'isw_';
    $candidateKeys = [
        'notification_admin_email',
        'admin_email',
        'notification_site_email_alert',
        'site_email_alert',
        'notification_enquiry_email',
        'enquiry_email',
        'site_email',
        'company_email',
        'email'
    ];

    foreach ($candidateKeys as $cKey) {
        if (!empty($siteCfg[$cKey])) {
            foreach (explode(',', $siteCfg[$cKey]) as $cand) {
                $cand = trim($cand);
                if (filter_var($cand, FILTER_VALIDATE_EMAIL)) {
                    return strtolower($cand);
                }
            }
        }
    }

    // Fallback 1: active administrator from site_access & user table
    $admQ = mysqli_query($connection, "SELECT u.user_email 
        FROM {$prefix}site_access sa
        JOIN {$prefix}user u ON u.user_id = sa.site_access_user_id
        WHERE sa.site_access_site_id = {$siteId}
          AND sa.site_access_type IN ('administrator', 'admin', 'owner')
          AND sa.site_access_status = 1
          AND u.user_email IS NOT NULL
          AND u.user_email != ''
        ORDER BY sa.site_access_id ASC LIMIT 1");
    if ($admQ && $ar = mysqli_fetch_assoc($admQ)) {
        $cand = trim((string)$ar['user_email']);
        if (filter_var($cand, FILTER_VALIDATE_EMAIL)) {
            return strtolower($cand);
        }
    }

    // Fallback 2: site owner from site & user table
    $ownQ = mysqli_query($connection, "SELECT u.user_email 
        FROM {$prefix}site s
        JOIN {$prefix}user u ON u.user_id = s.site_owner_id
        WHERE s.site_id = {$siteId}
          AND u.user_email IS NOT NULL
          AND u.user_email != ''
        LIMIT 1");
    if ($ownQ && $or = mysqli_fetch_assoc($ownQ)) {
        $cand = trim((string)$or['user_email']);
        if (filter_var($cand, FILTER_VALIDATE_EMAIL)) {
            return strtolower($cand);
        }
    }

    return '';
}

/**
 * Dispatches an email using site-configured SMTP (falling back to platform SMTP / ZeptoMail API).
 *
 * @param mysqli $connection
 * @param int $siteId
 * @param string $toEmail
 * @param string $toName
 * @param string $subject
 * @param string $htmlContent
 * @param string $altBody
 * @param string $siteName
 * @return bool
 */
function dispatchWhatsAppAlertEmail($connection, int $siteId, string $toEmail, string $toName, string $subject, string $htmlContent, string $altBody, string $siteName): bool
{
    $prefix = defined('TABLE_PREFIX') ? TABLE_PREFIX : 'isw_';
    $smtpCfg = [];

    // 1. Load site's own SMTP configuration
    $smtpQ = mysqli_query($connection, "SELECT site_configuration_key, site_configuration_value 
        FROM {$prefix}site_configuration 
        WHERE site_configuration_site_id = {$siteId}
          AND site_configuration_status = 1
          AND site_configuration_key LIKE 'email_smtp_%'");
    if ($smtpQ) {
        while ($row = mysqli_fetch_assoc($smtpQ)) {
            $smtpCfg[$row['site_configuration_key']] = $row['site_configuration_value'];
        }
    }

    // Use platform SMTP if site uses default SMTP or has no password configured
    $useDefaultSmtp = (($smtpCfg['email_smtp_default'] ?? '1') === '1') || empty($smtpCfg['email_smtp_password']);
    if ($useDefaultSmtp) {
        $platQ = mysqli_query($connection, "SELECT site_configuration_key, site_configuration_value 
            FROM {$prefix}site_configuration 
            WHERE site_configuration_site_id IN (1, 29)
              AND site_configuration_status = 1
              AND site_configuration_key LIKE 'email_smtp_%'
            ORDER BY (site_configuration_site_id = 1) DESC");
        $platCfg = [];
        if ($platQ) {
            while ($pRow = mysqli_fetch_assoc($platQ)) {
                if (!isset($platCfg[$pRow['site_configuration_key']])) {
                    $platCfg[$pRow['site_configuration_key']] = $pRow['site_configuration_value'];
                }
            }
        }
        if (!empty($platCfg['email_smtp_password'])) {
            $smtpCfg = array_merge($smtpCfg, $platCfg);
        }
    }

    $smtpHost      = !empty($smtpCfg['email_smtp_host']) ? trim($smtpCfg['email_smtp_host']) : 'smtp.zeptomail.in';
    $smtpPort      = !empty($smtpCfg['email_smtp_port']) ? (int)$smtpCfg['email_smtp_port'] : 587;
    $smtpSsl       = strtolower(trim((string)($smtpCfg['email_smtp_ssl'] ?? 'tls')));
    $smtpUser      = !empty($smtpCfg['email_smtp_username']) ? trim($smtpCfg['email_smtp_username']) : 'emailapikey';
    $smtpPass      = !empty($smtpCfg['email_smtp_password'])
        ? trim($smtpCfg['email_smtp_password'])
        : 'PHtE6r1eEensjTJ+9xNV7aW4Fs/2NY14r+xvKQIU4YhCW6MAGk1Ro9kumje3/kgtB/kRQPKTy9k7sumUsuiNdmjvPD4dXWqyqK3sx/VYSPOZsbq6x00Zs1gSdkzaV4PrctNu3SDfv9+X';
    $fromEmail     = !empty($smtpCfg['email_smtp_email']) && filter_var($smtpCfg['email_smtp_email'], FILTER_VALIDATE_EMAIL)
        ? trim($smtpCfg['email_smtp_email'])
        : 'alerts@blumox.com';
    $fromName      = !empty($smtpCfg['email_smtp_name']) ? trim($smtpCfg['email_smtp_name']) : $siteName;
    $replyEmail    = !empty($smtpCfg['email_smtp_reply_email']) && filter_var($smtpCfg['email_smtp_reply_email'], FILTER_VALIDATE_EMAIL)
        ? trim($smtpCfg['email_smtp_reply_email'])
        : $fromEmail;
    $replyName     = !empty($smtpCfg['email_smtp_reply_name']) ? trim($smtpCfg['email_smtp_reply_name']) : $fromName;

    $mailDispatched = false;
    $mailDir = (defined('CONFIG') ? CONFIG . 'mail/' : dirname(__DIR__, 3) . '/lib/configuration/mail/');

    // Method 1: PHPMailer via SMTP
    if (file_exists($mailDir . 'php_mailer.php')) {
        require_once $mailDir . 'exception.php';
        require_once $mailDir . 'php_mailer.php';
        require_once $mailDir . 'smtp.php';

        try {
            $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
            $mail->isSMTP();
            $mail->Host = $smtpHost;
            $mail->SMTPAuth = true;
            $mail->Username = $smtpUser;
            $mail->Password = $smtpPass;
            $mail->Port = $smtpPort;

            if ($smtpPort === 465 || $smtpSsl === 'ssl') {
                $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
            } elseif ($smtpPort === 25 || in_array($smtpSsl, ['false', '0', 'none'], true)) {
                $mail->SMTPSecure = false;
                $mail->SMTPAutoTLS = false;
            } else {
                $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            }

            $mail->setFrom($fromEmail, $fromName);
            $mail->addAddress($toEmail, $toName);
            if (!empty($replyEmail) && filter_var($replyEmail, FILTER_VALIDATE_EMAIL)) {
                $mail->addReplyTo($replyEmail, $replyName);
            }

            $mail->isHTML(true);
            $mail->CharSet = 'UTF-8';
            $mail->Subject = $subject;
            $mail->Body    = $htmlContent;
            $mail->AltBody = $altBody;
            $mail->Timeout = 8;

            if ($mail->send()) {
                $mailDispatched = true;
            }
        } catch (\Throwable $e) {
            error_log("[WhatsApp Disconnect Email] PHPMailer error for site {$siteId}: " . $e->getMessage());
        }
    }

    // Method 2: ZeptoMail HTTP REST API fallback
    if (!$mailDispatched && stripos($smtpHost, 'zeptomail') !== false && !empty($smtpPass) && function_exists('curl_init')) {
        $zeptoKey = (stripos($smtpPass, 'Zoho-enczapikey') === 0) ? $smtpPass : ('Zoho-enczapikey ' . $smtpPass);
        $emailPayload = [
            'from' => [
                'address' => $fromEmail,
                'name'    => $fromName
            ],
            'to' => [[
                'email_address' => [
                    'address' => $toEmail,
                    'name'    => $toName
                ]
            ]],
            'subject'  => $subject,
            'htmlbody' => $htmlContent
        ];

        $ch = curl_init('https://api.zeptomail.in/v1.1/email');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($emailPayload, JSON_UNESCAPED_SLASHES));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'accept: application/json',
            'content-type: application/json',
            'authorization: ' . $zeptoKey,
            'cache-control: no-cache'
        ]);
        curl_setopt($ch, CURLOPT_TIMEOUT, 6);
        @curl_exec($ch);
        $zCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        @curl_close($ch);

        if ($zCode >= 200 && $zCode < 300) {
            $mailDispatched = true;
        }
    }

    return $mailDispatched;
}

/**
 * Builds the WhatsApp disconnection email payload if an admin email exists and throttling allows.
 *
 * @param mysqli $connection
 * @param int $siteId
 * @param string $sessionId
 * @param string $phone
 * @param string $reason
 * @param int $statusCode
 * @param int $remCount
 * @param string $deviceName
 * @param string $disconnectedAt
 * @return array|null
 */
/**
 * Builds normalized deduplication keys for a WhatsApp session/phone so mismatches in session_id
 * prefixes (e.g. `device_1` vs `site_53_device_1`) or deleted DB rows still map to the same alert state.
 *
 * @param string $canonicalSession
 * @param string $rawSession
 * @param string $phone
 * @return array<int, string>
 */
function getWhatsAppDisconnectThrottleKeys(string $canonicalSession, string $rawSession = '', string $phone = ''): array
{
    $keys = [];
    foreach ([$canonicalSession, $rawSession] as $sessCandidate) {
        $sessCandidate = trim($sessCandidate);
        if ($sessCandidate === '') {
            continue;
        }
        $keys[] = $sessCandidate;
        $keys[] = 'sess:' . $sessCandidate;
        $rawSuffix = preg_replace('/^site_\d+_/', '', $sessCandidate);
        if ($rawSuffix !== '') {
            $keys[] = 'sess_raw:' . $rawSuffix;
        }
    }

    $cleanPhone = preg_replace('/[^0-9]/', '', trim($phone));
    if (strlen($cleanPhone) >= 8) {
        $keys[] = 'phone:' . $cleanPhone;
        if (strlen($cleanPhone) >= 10) {
            $keys[] = 'phone10:' . substr($cleanPhone, -10);
        }
    }

    $keys = array_values(array_unique(array_filter($keys, static function ($k) {
        return $k !== '';
    })));

    return !empty($keys) ? $keys : ['default'];
}

/**
 * Reads the persisted per-device disconnect alert state map for a site.
 *
 * @param mysqli $connection
 * @param int $siteId
 * @return array<string, int>
 */
function readWhatsAppDisconnectThrottleMap($connection, int $siteId): array
{
    if (!$connection || $siteId <= 0) {
        return [];
    }
    $prefix = defined('TABLE_PREFIX') ? TABLE_PREFIX : 'isw_';
    $throttleMap = [];
    $throtQ = mysqli_query($connection, "SELECT site_configuration_value FROM {$prefix}site_configuration 
        WHERE site_configuration_site_id = {$siteId} AND site_configuration_key = 'whatsapp_disconnect_last_email_time' LIMIT 1");
    if ($throtQ && $tr = mysqli_fetch_assoc($throtQ)) {
        $rawVal = trim((string)($tr['site_configuration_value'] ?? ''));
        $decoded = json_decode($rawVal, true);
        if (is_array($decoded)) {
            $throttleMap = $decoded;
        } elseif (is_numeric($rawVal) && (int)$rawVal > 0) {
            $throttleMap['default'] = (int)$rawVal;
        }
    }
    return $throttleMap;
}

/**
 * Writes the per-device disconnect alert state map back to isw_site_configuration.
 *
 * @param mysqli $connection
 * @param int $siteId
 * @param array<string, mixed> $throttleMap
 * @return void
 */
function writeWhatsAppDisconnectThrottleMap($connection, int $siteId, array $throttleMap): void
{
    if (!$connection || $siteId <= 0) {
        return;
    }
    $prefix = defined('TABLE_PREFIX') ? TABLE_PREFIX : 'isw_';
    $currentTime = time();
    // Prune corrupted or very stale entries older than 30 days
    foreach ($throttleMap as $k => $ts) {
        if (!is_numeric($ts) || ($currentTime - (int)$ts) > 2592000) {
            unset($throttleMap[$k]);
        }
    }
    $escThrottleJson = mysqli_real_escape_string($connection, json_encode($throttleMap));
    mysqli_query($connection, "INSERT INTO {$prefix}site_configuration 
        (site_configuration_site_id, site_configuration_key, site_configuration_value, site_configuration_status)
        VALUES ({$siteId}, 'whatsapp_disconnect_last_email_time', '{$escThrottleJson}', 1)
        ON DUPLICATE KEY UPDATE site_configuration_value = '{$escThrottleJson}', site_configuration_status = 1");
}

/**
 * Acquires the short-lived per-site MySQL mutex used around disconnect alert state reads/writes.
 *
 * @param mysqli $connection
 * @param int $siteId
 * @return string|null Lock name if acquired, null otherwise
 */
function acquireWhatsAppDisconnectAlertLock($connection, int $siteId): ?string
{
    if (!$connection || $siteId <= 0) {
        return null;
    }
    $lockName = "wa_disc_alert_{$siteId}";
    $escLock = mysqli_real_escape_string($connection, $lockName);
    $res = @mysqli_query($connection, "SELECT GET_LOCK('{$escLock}', 5) AS acquired");
    if ($res && ($row = mysqli_fetch_assoc($res)) && (int)($row['acquired'] ?? 0) === 1) {
        return $lockName;
    }
    return null;
}

/**
 * Releases a previously acquired per-site disconnect alert MySQL mutex.
 *
 * @param mysqli $connection
 * @param string|null $lockName
 * @return void
 */
function releaseWhatsAppDisconnectAlertLock($connection, ?string $lockName): void
{
    if (!$connection || empty($lockName)) {
        return;
    }
    $escLock = mysqli_real_escape_string($connection, $lockName);
    @mysqli_query($connection, "DO RELEASE_LOCK('{$escLock}')");
}

/**
 * Clears the disconnect email suppression marker for a WhatsApp device when it connects/reconnects,
 * allowing a fresh single email alert if the device disconnects again later.
 *
 * @param mysqli $connection
 * @param int $siteId
 * @param string $sessionId
 * @param string $phone
 * @return void
 */
function clearWhatsAppDisconnectionAlertState($connection, int $siteId, string $sessionId, string $phone = ''): void
{
    if (!$connection || $siteId <= 0) {
        return;
    }
    $devRow = lookupWhatsAppDeviceMeta($connection, $siteId, $sessionId, $phone);
    $canonicalSession = ($devRow && !empty($devRow['device_session_id'])) ? trim((string)$devRow['device_session_id']) : trim($sessionId);
    $resolvedPhone = trim($phone);
    if ($resolvedPhone === '' && $devRow && !empty($devRow['device_phone'])) {
        $resolvedPhone = trim((string)$devRow['device_phone']);
    }

    $keysToClear = getWhatsAppDisconnectThrottleKeys($canonicalSession, $sessionId, $resolvedPhone);
    $lockName = acquireWhatsAppDisconnectAlertLock($connection, $siteId);
    try {
        $throttleMap = readWhatsAppDisconnectThrottleMap($connection, $siteId);
        if (empty($throttleMap)) {
            return;
        }
        $changed = false;
        foreach ($keysToClear as $k) {
            if (array_key_exists($k, $throttleMap)) {
                unset($throttleMap[$k]);
                $changed = true;
            }
        }
        if ($changed) {
            writeWhatsAppDisconnectThrottleMap($connection, $siteId, $throttleMap);
        }
    } finally {
        releaseWhatsAppDisconnectAlertLock($connection, $lockName);
    }
}

function buildWhatsAppDisconnectionEmailPayload($connection, int $siteId, string $sessionId, string $phone = '', string $reason = '', int $statusCode = 0, int $remCount = 0, string $deviceName = '', string $disconnectedAt = ''): ?array
{
    if (!$connection || $siteId <= 0) {
        return null;
    }

    $prefix = defined('TABLE_PREFIX') ? TABLE_PREFIX : 'isw_';
    applyWhatsAppSiteTimezone($connection, $siteId);

    // Resolve device metadata & phone early so canonical session/phone keys are checked consistently
    $devRow = lookupWhatsAppDeviceMeta($connection, $siteId, $sessionId, $phone);
    $canonicalSession = ($devRow && !empty($devRow['device_session_id'])) ? trim((string)$devRow['device_session_id']) : trim($sessionId);
    $earlyPhone = trim($phone);
    if ($earlyPhone === '' && $devRow && !empty($devRow['device_phone'])) {
        $earlyPhone = trim((string)$devRow['device_phone']);
    }

    // 1. Fetch site configurations for candidate emails and fallback WhatsApp metadata
    $cfgQ = mysqli_query($connection, "SELECT site_configuration_key, site_configuration_value 
        FROM {$prefix}site_configuration 
        WHERE site_configuration_site_id = {$siteId} 
          AND site_configuration_key IN (
              'notification_admin_email', 'admin_email',
              'notification_site_email_alert', 'site_email_alert',
              'notification_enquiry_email', 'enquiry_email',
              'site_email', 'company_email', 'email',
              'site_name', 'whatsapp_web_phone', 'whatsapp_web_pushname'
          )");
    $siteCfg = [];
    if ($cfgQ) {
        while ($r = mysqli_fetch_assoc($cfgQ)) {
            $siteCfg[$r['site_configuration_key']] = $r['site_configuration_value'];
        }
    }

    $resolvedPhone = $earlyPhone;
    if (empty($resolvedPhone) && !empty($siteCfg['whatsapp_web_phone'])) {
        $resolvedPhone = trim((string)$siteCfg['whatsapp_web_phone']);
    }

    // 2. Single-alert-per-disconnect check: once alerted for this disconnect episode, do not re-alert until reconnected
    $throttleKey = $canonicalSession !== '' ? $canonicalSession : ($resolvedPhone !== '' ? $resolvedPhone : 'default');
    $throttleKeys = getWhatsAppDisconnectThrottleKeys($canonicalSession, $sessionId, $resolvedPhone);
    $throttleMap = readWhatsAppDisconnectThrottleMap($connection, $siteId);
    foreach ($throttleKeys as $k) {
        $lastSent = (int)($throttleMap[$k] ?? 0);
        if ($lastSent > 0) {
            return null;
        }
    }

    $primaryAdminEmail = resolveSiteAdminAlertEmail($connection, $siteId, $siteCfg);
    if (empty($primaryAdminEmail)) {
        return null;
    }

    // 3. Resolve WhatsApp Name, Number, and Disconnect Time
    $resolvedName = trim($deviceName);
    if (empty($resolvedName) && $devRow) {
        $waProfileName = trim((string)($devRow['device_name'] ?? ''));
        $agentName = trim((string)($devRow['assigned_user_name'] ?? ''));
        if (empty($agentName) && !empty($devRow['user_username'])) {
            $agentName = trim((string)$devRow['user_username']);
        }
        if (!empty($waProfileName) && !empty($agentName) && strcasecmp($waProfileName, $agentName) !== 0) {
            $resolvedName = "{$waProfileName} ({$agentName})";
        } else {
            $resolvedName = $waProfileName ?: $agentName;
        }
    }
    if (empty($resolvedName) && !empty($siteCfg['whatsapp_web_pushname'])) {
        $resolvedName = trim((string)$siteCfg['whatsapp_web_pushname']);
    }
    if (empty($resolvedName)) {
        $resolvedName = 'WhatsApp Device';
    }

    $discTs = !empty($disconnectedAt) ? strtotime($disconnectedAt) : time();
    if ($discTs === false || $discTs <= 0) {
        $discTs = time();
    }
    $formattedDisconnectTime = date('d M Y, h:i:s A T', $discTs);

    // 4. Resolve site domain and name
    $siteName = $siteCfg['site_name'] ?? '';
    $siteDomain = '';
    $siteQ = mysqli_query($connection, "SELECT site_name, site_domain, site_url FROM {$prefix}site WHERE site_id = {$siteId} LIMIT 1");
    if ($siteQ && $sr = mysqli_fetch_assoc($siteQ)) {
        if (empty($siteName) && !empty($sr['site_name'])) {
            $siteName = $sr['site_name'];
        }
        $siteDomain = $sr['site_domain'] ?? '';
    }
    if (empty($siteName)) {
        $siteName = !empty($siteDomain) ? $siteDomain : 'CRM Portal';
    }
    $loginUrl = !empty($siteDomain) ? "https://{$siteDomain}/dashboard/integration/whatsapp_web/" : "https://crm.musafirindiatrip.com/dashboard/integration/whatsapp_web/";

    // 5. Build HTML & Plain-Text Email Body
    $displayPhone = $resolvedPhone !== '' ? $resolvedPhone : 'Linked WhatsApp Line';
    $safeName = htmlspecialchars($resolvedName, ENT_QUOTES, 'UTF-8');
    $safePhone = htmlspecialchars($displayPhone, ENT_QUOTES, 'UTF-8');
    $safeTime = htmlspecialchars($formattedDisconnectTime, ENT_QUOTES, 'UTF-8');
    $safeReason = htmlspecialchars($reason ?: 'Connection was terminated by WhatsApp or companion session conflict.', ENT_QUOTES, 'UTF-8');
    $safeSiteName = htmlspecialchars($siteName, ENT_QUOTES, 'UTF-8');
    $safeSiteDomain = htmlspecialchars($siteDomain, ENT_QUOTES, 'UTF-8');
    $safeLoginUrl = htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8');
    $statusText = ($statusCode > 0) ? " (Code: " . (int)$statusCode . ")" : "";

    $emailSubject = "WhatsApp Disconnected";
    $htmlContent = "
    <div style='font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif; max-width: 600px; margin: 0 auto; background-color: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden;'>
        <div style='background-color: #dc2626; color: #ffffff; padding: 20px 24px; text-align: left;'>
            <h2 style='margin: 0; font-size: 20px; font-weight: 700; letter-spacing: -0.02em;'>WhatsApp Disconnected Alert</h2>
            <p style='margin: 6px 0 0 0; font-size: 14px; opacity: 0.9;'>Action required: A WhatsApp number has disconnected on {$safeSiteName}.</p>
        </div>
        <div style='padding: 24px; color: #1e293b; font-size: 14px; line-height: 1.6;'>
            <p style='margin-top: 0;'>Hello Administrator,</p>
            <p>A linked WhatsApp number has lost connection to the CRM gateway. Automated WhatsApp messages and chat synchronization for this number will remain paused until it is reconnected.</p>
            
            <table style='width: 100%; border-collapse: collapse; margin: 20px 0; background-color: #f8fafc; border-radius: 6px; overflow: hidden; border: 1px solid #e2e8f0;'>
                <tr>
                    <td style='padding: 10px 14px; font-weight: 600; color: #64748b; width: 35%; border-bottom: 1px solid #e2e8f0;'>Site</td>
                    <td style='padding: 10px 14px; color: #0f172a; border-bottom: 1px solid #e2e8f0;'>{$safeSiteName}" . (!empty($safeSiteDomain) ? " ({$safeSiteDomain})" : "") . "</td>
                </tr>
                <tr>
                    <td style='padding: 10px 14px; font-weight: 600; color: #64748b; border-bottom: 1px solid #e2e8f0;'>Name</td>
                    <td style='padding: 10px 14px; color: #0f172a; border-bottom: 1px solid #e2e8f0; font-weight: 600;'>{$safeName}</td>
                </tr>
                <tr>
                    <td style='padding: 10px 14px; font-weight: 600; color: #64748b; border-bottom: 1px solid #e2e8f0;'>WhatsApp Number</td>
                    <td style='padding: 10px 14px; color: #0f172a; border-bottom: 1px solid #e2e8f0; font-weight: 600;'>{$safePhone}</td>
                </tr>
                <tr>
                    <td style='padding: 10px 14px; font-weight: 600; color: #64748b; border-bottom: 1px solid #e2e8f0;'>Time of Disconnect</td>
                    <td style='padding: 10px 14px; color: #0f172a; border-bottom: 1px solid #e2e8f0; font-weight: 600;'>{$safeTime}</td>
                </tr>
                <tr>
                    <td style='padding: 10px 14px; font-weight: 600; color: #64748b; border-bottom: 1px solid #e2e8f0;'>Reason</td>
                    <td style='padding: 10px 14px; color: #b91c1c; border-bottom: 1px solid #e2e8f0;'>{$safeReason}{$statusText}</td>
                </tr>
                <tr>
                    <td style='padding: 10px 14px; font-weight: 600; color: #64748b;'>Active Devices Left</td>
                    <td style='padding: 10px 14px; color: #0f172a;'>" . (int)$remCount . " connected</td>
                </tr>
            </table>

            <div style='text-align: center; margin: 30px 0;'>
                <a href='{$safeLoginUrl}' style='background-color: #2563eb; color: #ffffff; padding: 12px 28px; border-radius: 6px; text-decoration: none; font-weight: 600; display: inline-block; font-size: 15px;'>Reconnect WhatsApp on Dashboard</a>
            </div>

            <p style='color: #64748b; font-size: 12px; margin-bottom: 0;'>
                Note: Only a single alert email is sent when this WhatsApp number disconnects. Please log in to your CRM dashboard to scan the QR code and re-establish the connection.
            </p>
        </div>
        <div style='background-color: #f1f5f9; padding: 14px 24px; text-align: center; font-size: 12px; color: #94a3b8; border-top: 1px solid #e2e8f0;'>
            CRM Automated Gateway Notification System &copy; " . date('Y') . "
        </div>
    </div>";

    $altBody = "WhatsApp Disconnected Alert - {$siteName}\n"
        . "Name: {$resolvedName}\n"
        . "WhatsApp Number: {$displayPhone}\n"
        . "Time of Disconnect: {$formattedDisconnectTime}\n"
        . "Reason: " . ($reason ?: 'Connection dropped') . "{$statusText}\n"
        . "Active Devices Left: " . (int)$remCount . " connected\n"
        . "Reconnect: {$loginUrl}";

    return [
        'to_email'        => $primaryAdminEmail,
        'to_name'         => $siteName . ' Administrator',
        'site_name'       => $siteName,
        'name'            => $resolvedName,
        'phone'           => $displayPhone,
        'disconnected_at' => $formattedDisconnectTime,
        'subject'         => $emailSubject,
        'html'            => $htmlContent,
        'alt_body'        => $altBody,
        'throttle_key'    => $throttleKey,
        'throttle_keys'   => $throttleKeys,
        'throttle_map'    => $throttleMap
    ];
}

/**
 * Sends a single email notification to the site administrator when a WhatsApp connection drops.
 * Uses a short-lived MySQL mutex and optimistic claim across session + phone keys so concurrent
 * triggers (e.g. manual logout + async gateway webhook, or multiple close retries) send at most
 * 1 email per disconnect episode until the device reconnects.
 *
 * @param mysqli $connection
 * @param int $siteId
 * @param string $sessionId
 * @param string $phone
 * @param string $reason
 * @param int $statusCode
 * @param int $remCount
 * @param string $deviceName
 * @param string $disconnectedAt
 * @return bool
 */
function sendWhatsAppDisconnectionEmail($connection, $siteId, $sessionId, $phone = '', $reason = '', $statusCode = 0, $remCount = 0, $deviceName = '', $disconnectedAt = '')
{
    $siteId = (int)$siteId;
    if (!$connection || $siteId <= 0) {
        return false;
    }

    $payload = null;
    $claimTime = time();
    $lockName = acquireWhatsAppDisconnectAlertLock($connection, $siteId);
    try {
        $payload = buildWhatsAppDisconnectionEmailPayload(
            $connection,
            $siteId,
            (string)$sessionId,
            (string)$phone,
            (string)$reason,
            (int)$statusCode,
            (int)$remCount,
            (string)$deviceName,
            (string)$disconnectedAt
        );
        if (!$payload) {
            return false;
        }

        // Optimistically claim all normalized session & phone keys before slow SMTP I/O
        // so any concurrent trigger sees the claim immediately.
        $throttleMap = $payload['throttle_map'];
        $throttleKeys = $payload['throttle_keys'] ?? [$payload['throttle_key']];
        foreach ($throttleKeys as $k) {
            $throttleMap[$k] = $claimTime;
        }
        writeWhatsAppDisconnectThrottleMap($connection, $siteId, $throttleMap);
    } finally {
        releaseWhatsAppDisconnectAlertLock($connection, $lockName);
    }

    $mailDispatched = dispatchWhatsAppAlertEmail(
        $connection,
        $siteId,
        $payload['to_email'],
        $payload['to_name'],
        $payload['subject'],
        $payload['html'],
        $payload['alt_body'],
        $payload['site_name']
    );

    if (!$mailDispatched) {
        // Release our optimistic claim on transient SMTP failure so a later legitimate attempt can retry
        $rollbackLock = acquireWhatsAppDisconnectAlertLock($connection, $siteId);
        try {
            $currentMap = readWhatsAppDisconnectThrottleMap($connection, $siteId);
            $changed = false;
            foreach ($payload['throttle_keys'] ?? [$payload['throttle_key']] as $k) {
                if (isset($currentMap[$k]) && (int)$currentMap[$k] === $claimTime) {
                    unset($currentMap[$k]);
                    $changed = true;
                }
            }
            if ($changed) {
                writeWhatsAppDisconnectThrottleMap($connection, $siteId, $currentMap);
            }
        } finally {
            releaseWhatsAppDisconnectAlertLock($connection, $rollbackLock);
        }
    }

    return $mailDispatched;
}

/**
 * Headless Chrome / Chromium PDF Generator Helper
 * Renders an internal/public web page into a pixel-perfect, multi-page PDF on disk.
 *
 * @param string $targetUrl The URL to render (e.g. http://localhost/view-itinerary/MTc1MQ==/)
 * @param string $outputPdfPath Absolute disk path where PDF should be saved
 * @return bool True if PDF was created successfully with valid size
 */
if (!function_exists('generateHeadlessPdf')) {
    function generateHeadlessPdf(string $targetUrl, string $outputPdfPath): bool
    {
        $candidates = [
            // Standard Linux server binary paths
            '/usr/bin/google-chrome',
            '/usr/bin/google-chrome-stable',
            '/usr/bin/google-chrome-beta',
            '/usr/bin/chromium',
            '/usr/bin/chromium-browser',
            '/snap/bin/chromium',
            '/snap/bin/google-chrome',
            '/usr/local/bin/chrome',
            '/usr/local/bin/chromium',
            '/opt/google/chrome/google-chrome',
            '/opt/google/chrome/chrome',
            '/opt/chromium/chromium',
            '/usr/lib/chromium/chromium',
            '/usr/lib/chromium-browser/chromium-browser',
            '/home/linuxbrew/.linuxbrew/bin/chromium',
            '/home/linuxbrew/.linuxbrew/bin/google-chrome',
            // macOS paths
            '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
            '/Applications/Chromium.app/Contents/MacOS/Chromium',
            '/Applications/Brave Browser.app/Contents/MacOS/Brave Browser'
        ];

        $chromeBin = null;
        foreach ($candidates as $cand) {
            if (file_exists($cand) && is_executable($cand)) {
                $chromeBin = $cand;
                break;
            }
        }
        if (!$chromeBin) {
            $which = trim((string)@shell_exec('PATH="$PATH:/usr/local/bin:/usr/bin:/bin:/snap/bin:/opt/google/chrome:/opt/chromium" which google-chrome google-chrome-stable chromium chromium-browser chrome 2>/dev/null | head -n 1'));
            if (!empty($which) && file_exists($which) && is_executable($which)) {
                $chromeBin = $which;
            }
        }

        $outDir = dirname($outputPdfPath);
        if (!is_dir($outDir)) {
            @mkdir($outDir, 0777, true);
        }
        if (file_exists($outputPdfPath) && filesize($outputPdfPath) <= 500) {
            @unlink($outputPdfPath);
        }

        // Dedicated writable user-data-dir (Mandatory for Linux www-data / nginx web servers without writable HOME)
        $userTmpDir = sys_get_temp_dir() . '/chrome_prof_' . substr(md5($outputPdfPath), 0, 8);
        if (!is_dir($userTmpDir)) {
            @mkdir($userTmpDir, 0777, true);
        }

        $commonFlags = "--disable-gpu --no-sandbox --disable-setuid-sandbox --disable-dev-shm-usage "
            . "--disable-software-rasterizer "
            . "--ignore-certificate-errors --no-pdf-header-footer "
            . "--run-all-compositor-stages-before-draw --allow-file-access-from-files --enable-local-file-access "
            . "--disable-extensions --disable-default-apps --no-first-run "
            . "--user-data-dir=" . escapeshellarg($userTmpDir) . " "
            . "--crash-dumps-dir=" . escapeshellarg(sys_get_temp_dir());

        if ($chromeBin) {
            // Attempt 1: Modern headless (--headless=new)
            $cmd = escapeshellarg($chromeBin) . " --headless=new " . $commonFlags . " --print-to-pdf=" . escapeshellarg($outputPdfPath) . " " . escapeshellarg($targetUrl) . " 2>&1";
            @exec($cmd, $output, $returnCode);

            // Attempt 2: Classic headless (--headless) for older Chromium distributions on Linux
            if (!file_exists($outputPdfPath) || filesize($outputPdfPath) <= 500) {
                $output = [];
                $cmdLegacy = escapeshellarg($chromeBin) . " --headless " . $commonFlags . " --print-to-pdf=" . escapeshellarg($outputPdfPath) . " " . escapeshellarg($targetUrl) . " 2>&1";
                @exec($cmdLegacy, $output, $returnCode);
            }
        }

        // Clean up temporary chrome profile directory
        if (is_dir($userTmpDir)) {
            @exec('rm -rf ' . escapeshellarg($userTmpDir));
        }

        // Attempt 3: wkhtmltopdf fallback if Chrome is missing or failed to produce PDF
        if (!file_exists($outputPdfPath) || filesize($outputPdfPath) <= 500) {
            $wkCandidates = ['/usr/bin/wkhtmltopdf', '/usr/local/bin/wkhtmltopdf', '/snap/bin/wkhtmltopdf'];
            $wkBin = null;
            foreach ($wkCandidates as $cand) {
                if (file_exists($cand) && is_executable($cand)) {
                    $wkBin = $cand;
                    break;
                }
            }
            if (!$wkBin) {
                $wkWhich = trim((string)@shell_exec('PATH="$PATH:/usr/local/bin:/usr/bin:/bin:/snap/bin" which wkhtmltopdf 2>/dev/null | head -n 1'));
                if (!empty($wkWhich) && file_exists($wkWhich) && is_executable($wkWhich)) {
                    $wkBin = $wkWhich;
                }
            }
            if ($wkBin) {
                $wkCmd = escapeshellarg($wkBin) . " --enable-local-file-access --page-size A4 --margin-top 0 --margin-bottom 0 --margin-left 0 --margin-right 0 " . escapeshellarg($targetUrl) . " " . escapeshellarg($outputPdfPath) . " 2>&1";
                @exec($wkCmd, $wkOutput, $wkCode);
            }
        }

        // Validate final PDF binary output
        if (file_exists($outputPdfPath) && filesize($outputPdfPath) > 500) {
            $fp = @fopen($outputPdfPath, 'rb');
            $head = $fp ? fread($fp, 5) : '';
            if ($fp) fclose($fp);
            if (strpos($head, '%PDF') === 0) {
                return true;
            }
        }

        error_log("[Aleya V3 generateHeadlessPdf] Failed to render PDF for URL: {$targetUrl} to {$outputPdfPath}");
        return false;
    }
}

if (!function_exists('resolveWhatsAppLeadAction')) {
    /**
     * Resolves the WhatsApp action data for a contact/lead according to user role and device assignment:
     * - If user is NOT admin and does NOT have an assigned WhatsApp device:
     *   -> returns wa.me URL with predefined personalized intro message (is_wame = true)
     * - If user IS admin OR HAS an assigned WhatsApp device:
     *   -> if an existing chat conversation exists, returns /dashboard/whatsapp/?phone={phone}&chat_id={chat_id}
     *   -> else returns /dashboard/whatsapp/?phone={phone}&name={name}&lead_id={lead_id}&new_chat=1
     *
     * @param mysqli $connection
     * @param int $siteId
     * @param int $userId
     * @param string $userRole
     * @param string $leadPhone
     * @param string $customerName
     * @param int|string $leadId
     * @param string $destination
     * @param int|null $existingChatId
     * @return array
     */
    function resolveWhatsAppLeadAction($connection, $siteId, $userId, $userRole, $leadPhone, $customerName = '', $leadId = 0, $destination = '', $existingChatId = null)
    {
        $siteId = (int)$siteId;
        $userId = (int)$userId;
        $prefix = defined('TABLE_PREFIX') ? TABLE_PREFIX : 'isw_';

        $normRole = strtolower(trim((string)$userRole));
        $isAdmin = in_array($normRole, ['administrator', 'admin', 'superadmin', 'super_admin', 'owner'], true);

        // Check if user is admin in site_access if not already confirmed
        if (!$isAdmin && $userId > 0 && $siteId > 0 && $connection) {
            $saQ = @mysqli_query($connection, "SELECT site_access_type FROM {$prefix}site_access WHERE site_access_site_id = {$siteId} AND site_access_user_id = {$userId} AND site_access_status = 1 LIMIT 1");
            if ($saQ && mysqli_num_rows($saQ) > 0) {
                $saR = mysqli_fetch_assoc($saQ);
                if (in_array(strtolower($saR['site_access_type'] ?? ''), ['administrator', 'admin', 'owner', 'superadmin', 'super_admin'], true)) {
                    $isAdmin = true;
                }
            }
        }

        // Check user device assignment
        $hasAssignedDevice = false;
        $userAssignedDevice = null;
        if ($userId > 0 && $siteId > 0 && $connection) {
            $uadQ = @mysqli_query($connection, "SELECT device_id, device_phone, device_name, device_status FROM {$prefix}whatsapp_device WHERE device_site_id = {$siteId} AND device_assigned_user_id = {$userId} LIMIT 1");
            if ($uadQ && mysqli_num_rows($uadQ) > 0) {
                $userAssignedDevice = mysqli_fetch_assoc($uadQ);
                $hasAssignedDevice = true;
            }
        }

        $canUseCrmWhatsapp = ($isAdmin || $hasAssignedDevice);

        // Format clean phone for WhatsApp
        $cleanWaDigits = preg_replace('/[^0-9]/', '', (string)$leadPhone);
        if (strlen($cleanWaDigits) === 10) {
            $cleanWaDigits = '91' . $cleanWaDigits;
        }

        // Check existing chat if not provided
        $hasExistingChat = false;
        $resolvedChatId = 0;
        if ($existingChatId !== null) {
            $resolvedChatId = (int)$existingChatId;
            $hasExistingChat = ($resolvedChatId > 0);
        } elseif (!empty($cleanWaDigits) && $siteId > 0 && $connection) {
            $chatLast10 = strlen($cleanWaDigits) >= 10 ? substr($cleanWaDigits, -10) : $cleanWaDigits;
            $chatConds = [];
            if ($leadId > 0) {
                $chatConds[] = "chat_lead_id = " . (int)$leadId;
            }
            $chatConds[] = "chat_phone = '{$cleanWaDigits}'";
            $chatConds[] = "chat_phone = '+{$cleanWaDigits}'";
            if (strlen($chatLast10) >= 8) {
                $esc10 = mysqli_real_escape_string($connection, $chatLast10);
                $chatConds[] = "RIGHT(REPLACE(REPLACE(chat_phone, '+', ''), ' ', ''), 10) = '{$esc10}'";
            }
            $chatWhere = implode(' OR ', $chatConds);
            $cQ = @mysqli_query($connection, "SELECT chat_id FROM {$prefix}whatsapp_chat WHERE (chat_site_id = {$siteId} OR chat_site_id = 0) AND ({$chatWhere}) LIMIT 1");
            if ($cQ && $cRow = mysqli_fetch_assoc($cQ)) {
                $resolvedChatId = (int)$cRow['chat_id'];
                $hasExistingChat = true;
            }
        }

        // Current user name
        static $cachedUserNames = [];
        $currentUserName = 'Our Team';
        if ($userId > 0 && isset($cachedUserNames[$userId])) {
            $currentUserName = $cachedUserNames[$userId];
        } elseif ($userId > 0 && $connection) {
            $uQ = @mysqli_query($connection, "SELECT p.profile_display_name, p.profile_first_name, p.profile_last_name, u.user_username FROM {$prefix}user u LEFT JOIN {$prefix}profile p ON p.profile_user_id = u.user_id WHERE u.user_id = {$userId} LIMIT 1");
            if ($uQ && $uRow = mysqli_fetch_assoc($uQ)) {
                $currentUserName = !empty($uRow['profile_display_name']) ? trim($uRow['profile_display_name']) : (!empty($uRow['profile_first_name']) ? trim($uRow['profile_first_name'] . ' ' . ($uRow['profile_last_name'] ?? '')) : trim($uRow['user_username'] ?? 'Our Team'));
            }
            $cachedUserNames[$userId] = $currentUserName;
        }

        // Site configs
        static $cachedSiteConfigs = [];
        if (!isset($cachedSiteConfigs[$siteId]) && $siteId > 0 && $connection) {
            $cfgs = [];
            $scQ = @mysqli_query($connection, "SELECT site_configuration_key, site_configuration_value FROM {$prefix}site_configuration WHERE site_configuration_site_id = {$siteId} AND site_configuration_status = 1");
            if ($scQ) {
                while ($cr = mysqli_fetch_assoc($scQ)) {
                    $cfgs[$cr['site_configuration_key']] = $cr['site_configuration_value'];
                }
            }
            $cachedSiteConfigs[$siteId] = $cfgs;
        }
        $siteCfgs = $cachedSiteConfigs[$siteId] ?? [];

        $companyNature = !empty($siteCfgs['company_nature']) ? strtolower($siteCfgs['company_nature']) : (defined('COMPANY_NATURE') ? strtolower(COMPANY_NATURE) : 'travel_agency');
        $effectiveCompanyName = defined('SITE_NAME') ? SITE_NAME : '';
        if (empty($effectiveCompanyName) && !empty($siteCfgs['company_name'])) {
            $effectiveCompanyName = trim($siteCfgs['company_name']);
        }
        if (empty($effectiveCompanyName)) {
            $effectiveCompanyName = 'Our Team';
        }

        // Retrieve or construct predefined intro message
        $introTpl = null;
        if (!empty($siteCfgs['whatsapp_intro_message'])) {
            $introTpl = trim($siteCfgs['whatsapp_intro_message']);
        } elseif (!empty($siteCfgs['company_whatsapp_intro_message'])) {
            $introTpl = trim($siteCfgs['company_whatsapp_intro_message']);
        } else {
            static $cachedTpls = [];
            if (!isset($cachedTpls[$siteId]) && $connection) {
                $tplQ = @mysqli_query($connection, "SELECT template_content FROM {$prefix}whatsapp_template WHERE template_site_id IN ({$siteId}, 0) AND template_category IN ('manual_quick_reply', 'lead_welcome') AND template_status = 1 ORDER BY (template_site_id = {$siteId}) DESC, template_id ASC LIMIT 1");
                $cachedTpls[$siteId] = ($tplQ && $tplRow = mysqli_fetch_assoc($tplQ)) ? trim($tplRow['template_content']) : '';
            }
            $introTpl = $cachedTpls[$siteId] ?? '';
        }

        if (empty($introTpl)) {
            if ($companyNature === 'transporter') {
                $introTpl = "Hello {customer_name}! Welcome to *{company_name}*.\n\nI am *{agent_name}*. I am reaching out regarding your vehicle rental and travel requirement for *{destination}*.\n\nHow can I assist you today? Please feel free to share your travel dates, route, or preferred vehicle.";
            } else {
                $introTpl = "Hello {customer_name}! Welcome to *{company_name}*.\n\nI am *{agent_name}*, your dedicated Travel Specialist. I am reaching out regarding your trip inquiry for *{destination}*.\n\nHow can I assist you today? Feel free to share your travel dates, group size, or preferred holiday style.";
            }
        }

        $customerFirstName = trim(explode(' ', trim((string)$customerName))[0] ?? '');
        $customerSalutation = !empty($customerFirstName) ? $customerFirstName : (!empty($customerName) ? trim((string)$customerName) : 'there');
        $destPlaceholder = !empty($destination) ? trim((string)$destination) : 'your upcoming trip';

        $replacements = [
            '{customer_name}' => $customerSalutation,
            '{name}'          => $customerSalutation,
            '{company_name}'  => $effectiveCompanyName,
            '{company}'       => $effectiveCompanyName,
            '{agent_name}'    => $currentUserName,
            '{destination}'   => $destPlaceholder,
            '{lead_id}'       => (string)$leadId,
        ];
        $introMessage = str_replace(array_keys($replacements), array_values($replacements), $introTpl);
        // Ensure no emojis are included in greeting message
        $introMessage = preg_replace('/[\x{1F600}-\x{1F64F}\x{1F300}-\x{1F5FF}\x{1F680}-\x{1F6FF}\x{1F700}-\x{1F77F}\x{1F780}-\x{1F7FF}\x{1F800}-\x{1F8FF}\x{1F900}-\x{1F9FF}\x{1FA00}-\x{1FA6F}\x{1FA70}-\x{1FAFF}\x{2600}-\x{26FF}\x{2700}-\x{27BF}\x{2300}-\x{23FF}\x{2B50}\x{200D}\x{FE0F}]/u', '', $introMessage);
        $introMessage = preg_replace('/[ \t]{2,}/', ' ', $introMessage);
        $introMessage = trim($introMessage);

        $waMeUrl = !empty($cleanWaDigits) ? ('https://wa.me/' . $cleanWaDigits . '?text=' . rawurlencode($introMessage)) : '';
        $crmChatUrl = '';
        if (!empty($cleanWaDigits)) {
            if ($hasExistingChat) {
                $crmChatUrl = '/dashboard/whatsapp/?phone=' . $cleanWaDigits . '&chat_id=' . $resolvedChatId;
            } else {
                $crmChatUrl = '/dashboard/whatsapp/?phone=' . $cleanWaDigits . (!empty($customerName) ? '&name=' . rawurlencode(trim((string)$customerName)) : '') . ($leadId ? '&lead_id=' . rawurlencode((string)$leadId) : '') . '&new_chat=1';
            }
        }

        return [
            'can_use_crm_whatsapp' => $canUseCrmWhatsapp,
            'is_assigned'          => $hasAssignedDevice,
            'is_admin'             => $isAdmin,
            'has_existing_chat'    => $hasExistingChat,
            'existing_chat_id'     => $resolvedChatId,
            'intro_message'        => $introMessage,
            'wa_me_url'            => $waMeUrl,
            'crm_chat_url'         => $crmChatUrl,
            'target_url'           => $canUseCrmWhatsapp ? $crmChatUrl : $waMeUrl,
            'is_wame'              => !$canUseCrmWhatsapp,
            'user_name'            => $currentUserName,
            'site_name'            => $effectiveCompanyName,
            'company_nature'       => $companyNature,
        ];
    }
}
