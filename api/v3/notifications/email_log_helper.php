<?php

/**
 * Outbound CRM Email Logging Helper
 * Path: /api/v3/notifications/email_log_helper.php
 */

if (isset($_SERVER['SCRIPT_FILENAME']) && realpath(__FILE__) === realpath($_SERVER['SCRIPT_FILENAME'])) {
    http_response_code(403);
    exit;
}

require_once __DIR__ . '/schema.php';

/**
 * Generate a globally unique correlation reference for ZeptoMail tracking.
 */
function generateCrmEmailClientRef($siteId, $leadId = 0)
{
    $siteId = (int)$siteId;
    $leadId = (int)$leadId;
    try {
        $rand = bin2hex(random_bytes(8));
    } catch (\Throwable $e) {
        $rand = substr(md5(uniqid((string)$siteId, true)), 0, 16);
    }
    return "crm_{$siteId}_{$leadId}_{$rand}";
}

/**
 * Persist an outbound CRM email into crm_email_log for ZeptoMail open webhook matching.
 */
function logCrmOutboundEmail(
    $connection,
    $siteId,
    $leadId,
    $agentId,
    $recipient,
    $subject,
    $category = 'crm',
    $clientRef = '',
    $zeptoRequestId = null
) {
    if (!$connection || (int)$siteId <= 0) {
        return false;
    }

    initReadNotificationsSchema($connection);

    $prefix = defined('TABLE_PREFIX') ? TABLE_PREFIX : 'isw_';
    $siteId = (int)$siteId;
    $leadId = (int)$leadId;
    $agentId = (int)$agentId;

    $recipientClean = strtolower(trim((string)$recipient));
    if ($recipientClean === '') {
        return false;
    }

    if ($clientRef === '') {
        $clientRef = generateCrmEmailClientRef($siteId, $leadId);
    }

    // Resolve agent from lead if not explicitly provided
    if ($agentId <= 0 && $leadId > 0) {
        try {
            $aq = @mysqli_query(
                $connection,
                "SELECT enquiry_agent FROM `{$prefix}enquiry` WHERE enquiry_site_id = {$siteId} AND enquiry_id = {$leadId} LIMIT 1"
            );
            if ($aq && $ar = mysqli_fetch_assoc($aq)) {
                $agentId = (int)($ar['enquiry_agent'] ?? 0);
            }
        } catch (\Throwable $e) {
        }
    }

    $escRecip = mysqli_real_escape_string($connection, substr($recipientClean, 0, 255));
    $escSubj = mysqli_real_escape_string($connection, substr(trim((string)$subject), 0, 500));
    $escCat = mysqli_real_escape_string($connection, substr(trim((string)$category), 0, 50));
    $escRef = mysqli_real_escape_string($connection, substr($clientRef, 0, 100));
    $reqIdSql = !empty($zeptoRequestId)
        ? ("'" . mysqli_real_escape_string($connection, substr(trim((string)$zeptoRequestId), 0, 160)) . "'")
        : "NULL";

    $sql = "INSERT INTO `{$prefix}crm_email_log`
        (email_site_id, email_lead_id, email_agent_id, email_recipient, email_subject, email_category, email_client_ref, email_zepto_request_id, email_status, email_sent_at)
        VALUES
        ({$siteId}, {$leadId}, {$agentId}, '{$escRecip}', '{$escSubj}', '{$escCat}', '{$escRef}', {$reqIdSql}, 'sent', NOW())
        ON DUPLICATE KEY UPDATE
            email_zepto_request_id = COALESCE(VALUES(email_zepto_request_id), email_zepto_request_id)";

    try {
        return (bool)@mysqli_query($connection, $sql);
    } catch (\Throwable $e) {
        error_log('[logCrmOutboundEmail] Error: ' . $e->getMessage());
        return false;
    }
}
