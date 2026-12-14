<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\SMTP;

require_once __DIR__ . '/exception.php';
require_once __DIR__ . '/php_mailer.php';
require_once __DIR__ . '/smtp.php';

if (!defined('EMAIL_ENABLE')) {
    define('EMAIL_ENABLE', 1);
}

if (EMAIL_ENABLE == 1) {

    require_once __DIR__ . '/smtp-configuration.php';

    $mail = new PHPMailer(true);

    try {
        // $mail->SMTPDebug = 0; // or use 3 for even more verbose output
        // $mail->Debugoutput = 'html';

        $portNum = defined('SMTP_PORT') ? (int)SMTP_PORT : 587;
        $sslSetting = defined('SMTP_SSL') ? strtolower((string)SMTP_SSL) : 'tls';

        $mail->isSMTP();
        $mail->Timeout = 20;
        $mail->Host = SMTP_HOST;
        $mail->SMTPAuth = true;

        if ($portNum === 465 || $sslSetting === 'ssl') {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        } elseif ($portNum === 25 || $sslSetting === 'false' || $sslSetting === '0' || $sslSetting === 'none') {
            $mail->SMTPSecure = false;
            $mail->SMTPAutoTLS = false;
        } else {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        }

        $mail->Port = $portNum;
        $mail->Username = SMTP_USERNAME;
        $mail->Password = SMTP_PASSWORD;
        $mail->setFrom(SMTP_EMAIL, SMTP_NAME);
        if (filter_var(REPLY_EMAIL, FILTER_VALIDATE_EMAIL)) {
            $mail->addReplyTo(REPLY_EMAIL, REPLY_EMAIL_NAME);
        }
        if (empty($toAddress)) {
            throw new Exception('Recipient email address is missing.');
        }
        $toAddresses = is_array($toAddress) ? $toAddress : explode(',', $toAddress);
        $hasValidTo = false;
        foreach ($toAddresses as $to) {
            $to = trim($to);
            if (!empty($to) && filter_var($to, FILTER_VALIDATE_EMAIL)) {
                $mail->addAddress($to);
                $hasValidTo = true;
            }
        }
        if (!$hasValidTo) {
            $mail->addAddress(trim(is_array($toAddress) ? ($toAddress[0] ?? '') : $toAddress));
        }

        if (isset($ccAddress)) {
            $ccAddresses = is_array($ccAddress) ? $ccAddress : explode(',', $ccAddress);
            foreach ($ccAddresses as $cc) {
                $cc = trim($cc);
                if (!empty($cc) && filter_var($cc, FILTER_VALIDATE_EMAIL)) {
                    $mail->addCC($cc);
                }
            }
        }

        if (isset($bccAddress)) {
            $bccAddresses = is_array($bccAddress) ? $bccAddress : explode(',', $bccAddress);
            foreach ($bccAddresses as $bcc) {
                $bcc = trim($bcc);
                if (!empty($bcc) && filter_var($bcc, FILTER_VALIDATE_EMAIL)) {
                    $mail->addBCC($bcc);
                }
            }
        }

        $mail->isHTML(true);
        $mail->CharSet = 'UTF-8';
        $mail->Subject = $subject;
        $mail->Body    = $email_body;
        $mail->AltBody = strip_tags($email_body);

        $crmClientRef = '';
        if (!isset($connection) && isset($GLOBALS['connection'])) {
            $connection = $GLOBALS['connection'];
        }
        $hasCrmTracking = isset($crmTrackingContext) && is_array($crmTrackingContext) && isset($connection) && $connection;
        $ctxSiteId = $hasCrmTracking
            ? (int)($crmTrackingContext['site_id'] ?? (defined('SITE_ID') ? SITE_ID : 0))
            : (defined('SITE_ID') ? (int)SITE_ID : 0);
        $ctxLeadId = $hasCrmTracking ? (int)($crmTrackingContext['lead_id'] ?? 0) : 0;
        $ctxAgentId = $hasCrmTracking ? (int)($crmTrackingContext['agent_id'] ?? 0) : 0;
        $ctxCategory = $hasCrmTracking ? trim((string)($crmTrackingContext['category'] ?? 'crm')) : 'crm';

        // Auto-detect CRM lead email if caller did not pass $crmTrackingContext
        if (!$hasCrmTracking && $ctxSiteId > 0 && isset($connection) && $connection) {
            try {
                $helperPathAuto = dirname(__DIR__, 3) . '/api/v3/notifications/read_notification_helper.php';
                if (file_exists($helperPathAuto)) {
                    require_once $helperPathAuto;
                    $primaryTo = '';
                    foreach ($mail->getToAddresses() as $addrPair) {
                        $primaryTo = trim((string)($addrPair[0] ?? ''));
                        if ($primaryTo !== '') break;
                    }
                    if ($primaryTo !== '') {
                        $autoLead = resolveLeadAndAgentForContact($connection, $ctxSiteId, 0, $primaryTo, '');
                        if (!empty($autoLead['lead_id'])) {
                            $hasCrmTracking = true;
                            $ctxLeadId = (int)$autoLead['lead_id'];
                            $ctxAgentId = (int)$autoLead['agent_id'];
                        }
                    }
                }
            } catch (\Throwable $trackErr) {
                error_log('CRM auto-detect tracking warning: ' . $trackErr->getMessage());
            }
        }

        if ($hasCrmTracking && $ctxSiteId > 0) {
            try {
                $emailLogHelperPath = dirname(__DIR__, 3) . '/api/v3/notifications/email_log_helper.php';
                if (file_exists($emailLogHelperPath)) {
                    require_once $emailLogHelperPath;
                    $crmClientRef = !empty($crmTrackingContext['client_ref'])
                        ? trim((string)$crmTrackingContext['client_ref'])
                        : generateCrmEmailClientRef($ctxSiteId, $ctxLeadId);
                    $mail->addCustomHeader('X-Zepto-Client-Reference', $crmClientRef);
                }
            } catch (\Throwable $trackErr) {
                error_log('CRM email tracking setup warning: ' . $trackErr->getMessage());
            }
        }

        if (!$mail->send()) {
            $emailIsNotDelivered = 'Mailer Error: ' . $mail->ErrorInfo;
            error_log('Mailer Error: ' . $mail->ErrorInfo);
            if (isset($crmTrackingContext)) {
                unset($crmTrackingContext);
            }
        } elseif ($hasCrmTracking && $crmClientRef !== '' && function_exists('logCrmOutboundEmail')) {
            try {
                foreach ($mail->getToAddresses() as $addrPair) {
                    $recipAddr = trim((string)($addrPair[0] ?? ''));
                    if ($recipAddr !== '') {
                        logCrmOutboundEmail($connection, $ctxSiteId, $ctxLeadId, $ctxAgentId, $recipAddr, $subject, $ctxCategory, $crmClientRef);
                    }
                }
            } catch (\Throwable $trackErr) {
                error_log('CRM email tracking log warning: ' . $trackErr->getMessage());
            }
            unset($crmTrackingContext);
        } elseif ($hasCrmTracking) {
            unset($crmTrackingContext);
        }
    } catch (Exception $e) {
        if (SITE_ID == 17) {
            echo SMTP_PASSWORD . ' -> ' . SMTP_USERNAME . ' -> ' . SMTP_HOST . ' -> ' . SMTP_PORT . ' -> ' . $mail->SMTPSecure;
            exit();
        }
        $emailIsNotDelivered = "Message could not be sent: " . $e->getMessage();
        error_log("Message could not be sent. Exception: {$e->getMessage()} | Mailer Error: {$mail->ErrorInfo}");
    }
}
