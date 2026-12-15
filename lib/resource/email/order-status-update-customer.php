<?php

/**
 * Order Status Update Email Template (Sent to Customer)
 * Path: /lib/resource/email/order-status-update-customer.php
 */

if (!defined('SITE_ID')) {
    define('SITE_ID', isset($orderSiteId) ? (int)$orderSiteId : 0);
}

$resolvedOrderId = isset($order_id) ? trim((string)$order_id) : (isset($orderId) ? trim((string)$orderId) : '');
if ($resolvedOrderId !== '' && stripos($resolvedOrderId, 'OD') !== 0) {
    $orderNumberText = 'OD' . $resolvedOrderId;
} else {
    $orderNumberText = $resolvedOrderId !== '' ? $resolvedOrderId : 'N/A';
}

$resolvedCustomerName = '';
if (!empty($customerName)) {
    $resolvedCustomerName = trim((string)$customerName);
} elseif (!empty($profile_display_name)) {
    $resolvedCustomerName = trim((string)$profile_display_name);
} elseif (!empty($profile_first_name) || !empty($profile_last_name)) {
    $resolvedCustomerName = trim(((string)($profile_first_name ?? '')) . ' ' . ((string)($profile_last_name ?? '')));
}
$resolvedCustomerName = $resolvedCustomerName !== '' ? ucwords(strtolower($resolvedCustomerName)) : 'Customer';

$resolvedSiteName = !empty($siteName)
    ? trim((string)$siteName)
    : ((defined('SITE_NAME') && trim((string)SITE_NAME) !== '') ? trim((string)SITE_NAME) : 'Store');

$rawDomain = !empty($siteDomain)
    ? trim((string)$siteDomain)
    : ((defined('SITE_DOMAIN') && trim((string)SITE_DOMAIN) !== '')
        ? trim((string)SITE_DOMAIN)
        : (defined('SITE_URL') ? trim((string)SITE_URL) : ($_SERVER['HTTP_HOST'] ?? '')));
$resolvedSiteDomain = preg_replace('#^https?://#i', '', rtrim($rawDomain, '/'));
$resolvedSiteUrl = $resolvedSiteDomain !== '' ? ('https://' . $resolvedSiteDomain) : '#';

if (!isset($companyWhatsapp) || trim((string)$companyWhatsapp) === '') {
    $companyWhatsapp = '';
}
$waDigits = preg_replace('/\D/', '', (string)$companyWhatsapp);
if (strlen($waDigits) > 10 && strpos($waDigits, '0091') === 0) {
    $waDigits = substr($waDigits, 4);
} elseif (strlen($waDigits) > 10 && strpos($waDigits, '91') === 0) {
    $waDigits = substr($waDigits, 2);
}
$waDigits = ltrim($waDigits, '0');
$resolvedWhatsapp = $waDigits !== '' ? $waDigits : trim((string)preg_replace('/^\+?91[\s\-]?/', '', (string)$companyWhatsapp));

$resolvedStatusLabel   = !empty($statusLabel) ? trim((string)$statusLabel) : 'Order Updated';
$resolvedStatusMessage = !empty($statusMessage) ? trim((string)$statusMessage) : 'There is a new update on your order.';
$badgeBg               = !empty($statusBadgeBg) ? (string)$statusBadgeBg : '#eff6ff';
$badgeColor            = !empty($statusBadgeColor) ? (string)$statusBadgeColor : '#1d4ed8';
$badgeBorder           = !empty($statusBadgeBorder) ? (string)$statusBadgeBorder : '#bfdbfe';

$customerNameHtml  = htmlspecialchars($resolvedCustomerName, ENT_QUOTES, 'UTF-8');
$orderNumberHtml   = htmlspecialchars($orderNumberText, ENT_QUOTES, 'UTF-8');
$statusLabelHtml   = htmlspecialchars($resolvedStatusLabel, ENT_QUOTES, 'UTF-8');
$statusMsgHtml     = htmlspecialchars($resolvedStatusMessage, ENT_QUOTES, 'UTF-8');
$siteNameHtml      = htmlspecialchars($resolvedSiteName, ENT_QUOTES, 'UTF-8');
$siteDomainHtml    = htmlspecialchars($resolvedSiteDomain, ENT_QUOTES, 'UTF-8');
$siteUrlHtml       = htmlspecialchars($resolvedSiteUrl, ENT_QUOTES, 'UTF-8');
$whatsappHtml      = htmlspecialchars($resolvedWhatsapp, ENT_QUOTES, 'UTF-8');
$waLinkHtml        = htmlspecialchars('https://wa.me/91' . preg_replace('/\D/', '', $resolvedWhatsapp), ENT_QUOTES, 'UTF-8');

$detailRows = "
    <tr>
        <td style='padding: 8px 0; font-size: 13px; color: #64748b; width: 38%; font-weight: 600;'>Order ID</td>
        <td style='padding: 8px 0; font-size: 14px; color: #0f172a; font-weight: 700;'>{$orderNumberHtml}</td>
    </tr>
    <tr>
        <td style='padding: 8px 0; font-size: 13px; color: #64748b; font-weight: 600;'>Order Status</td>
        <td style='padding: 8px 0; font-size: 13.5px; color: {$badgeColor}; font-weight: 700;'>{$statusLabelHtml}</td>
    </tr>";

if (!empty($deliveryDate)) {
    $dateTs = strtotime((string)$deliveryDate);
    $formattedDate = ($dateTs !== false) ? date('l, jS F Y', $dateTs) : (string)$deliveryDate;
    $detailRows .= "
    <tr>
        <td style='padding: 8px 0; font-size: 13px; color: #64748b; font-weight: 600;'>Delivery Date</td>
        <td style='padding: 8px 0; font-size: 13.5px; color: #0f172a; font-weight: 600;'>" . htmlspecialchars($formattedDate, ENT_QUOTES, 'UTF-8') . "</td>
    </tr>";
}

if (!empty($deliverySlot)) {
    $detailRows .= "
    <tr>
        <td style='padding: 8px 0; font-size: 13px; color: #64748b; font-weight: 600;'>Time Slot</td>
        <td style='padding: 8px 0; font-size: 13.5px; color: #0f172a; font-weight: 600;'>" . htmlspecialchars((string)$deliverySlot, ENT_QUOTES, 'UTF-8') . "</td>
    </tr>";
}

if (!empty($deliveryPhotoUrl)) {
    $photoRaw = trim((string)$deliveryPhotoUrl);
    $photoFullUrl = (stripos($photoRaw, 'http') === 0)
        ? $photoRaw
        : (($resolvedSiteDomain !== '' ? 'https://' . $resolvedSiteDomain : '') . '/' . ltrim($photoRaw, '/'));
    $photoHrefHtml = htmlspecialchars($photoFullUrl, ENT_QUOTES, 'UTF-8');
    $detailRows .= "
    <tr>
        <td style='padding: 8px 0; font-size: 13px; color: #64748b; font-weight: 600;'>Delivery Photo</td>
        <td style='padding: 8px 0; font-size: 13.5px;'>
            <a href='{$photoHrefHtml}' target='_blank' style='color: #2563eb; font-weight: 600; text-decoration: underline;'>View Delivery Photo</a>
        </td>
    </tr>";
}

$subject = "Order Update ({$resolvedStatusLabel}) - {$orderNumberText} | {$resolvedSiteName}";

include __DIR__ . '/header.php';

$whatsappParagraph = '';
if ($resolvedWhatsapp !== '') {
    $whatsappParagraph = "
        <p style='margin: 0 0 20px 0; font-size: 14.5px; color: #334155; line-height: 1.7;'>
            For any assistance regarding your order, please WhatsApp us at
            <a href='{$waLinkHtml}' target='_blank' style='color: #0f172a; font-weight: 700; text-decoration: none;'>+91 {$whatsappHtml}</a>.
        </p>";
}

$domainLine = '';
if ($resolvedSiteDomain !== '') {
    $domainLine = "<br/>\n<a href='{$siteUrlHtml}' target='_blank' style='color: #475569; text-decoration: none; font-size: 13.5px;'>{$siteDomainHtml}</a>";
}

$email_body = "
<table role='presentation' width='100%' cellpadding='0' cellspacing='0' style='border-collapse: collapse; font-family: -apple-system, BlinkMacSystemFont, \"Segoe UI\", Roboto, Helvetica, Arial, sans-serif;'>
    <tr>
        <td style='padding: 8px 0 4px 0; text-align: left;'>
            <div style='display: inline-block; background-color: {$badgeBg}; color: {$badgeColor}; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em; padding: 5px 14px; border-radius: 20px; margin-bottom: 14px; border: 1px solid {$badgeBorder};'>
                {$statusLabelHtml}
            </div>

            <p style='margin: 0 0 14px 0; font-size: 15px; color: #0f172a; line-height: 1.6;'>
                Dear <strong>{$customerNameHtml}</strong>,
            </p>

            <p style='margin: 0 0 18px 0; font-size: 14.5px; color: #334155; line-height: 1.7;'>
                {$statusMsgHtml}
            </p>

            <table role='presentation' width='100%' cellpadding='0' cellspacing='0' style='margin: 0 0 20px 0; background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 14px 18px;'>
                {$detailRows}
            </table>

            {$whatsappParagraph}

            <p style='margin: 0 0 20px 0; font-size: 14.5px; color: #0f172a; line-height: 1.7;'>
                With love,<br/>
                <strong>Team {$siteNameHtml}</strong>{$domainLine}
            </p>

            <p style='margin: 18px 0 0 0; padding-top: 14px; border-top: 1px solid #e2e8f0; font-size: 12px; color: #64748b; line-height: 1.5;'>
                This is an auto-generated email. Kindly do not reply to this email.
            </p>
        </td>
    </tr>
</table>
";

$recipientEmail = '';
if (!empty($email)) {
    $recipientEmail = trim((string)$email);
} elseif (!empty($profile_email)) {
    $recipientEmail = trim((string)$profile_email);
}

if ($recipientEmail !== '') {
    $toAddress = $recipientEmail;
}

include __DIR__ . '/footer.php';
