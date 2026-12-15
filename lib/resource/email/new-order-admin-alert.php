<?php

/**
 * New Order Received Alert Email Template (Sent to Site Email / Admin Email)
 * Path: /lib/resource/email/new-order-admin-alert.php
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

$rawNumericOrderId = preg_replace('/^OD/i', '', $resolvedOrderId);

$resolvedSiteName = !empty($siteName)
    ? trim((string)$siteName)
    : ((defined('SITE_NAME') && trim((string)SITE_NAME) !== '') ? trim((string)SITE_NAME) : 'Store');

$rawDomain = !empty($siteDomain)
    ? trim((string)$siteDomain)
    : ((defined('SITE_DOMAIN') && trim((string)SITE_DOMAIN) !== '')
        ? trim((string)SITE_DOMAIN)
        : (defined('SITE_URL') ? trim((string)SITE_URL) : ($_SERVER['HTTP_HOST'] ?? '')));
$resolvedSiteDomain = preg_replace('#^https?://#i', '', rtrim($rawDomain, '/'));
$baseSiteUrl = $resolvedSiteDomain !== '' ? ('https://' . $resolvedSiteDomain) : (defined('SITE_URL') ? rtrim((string)SITE_URL, '/') : '');
$viewOrderUrl = ($baseSiteUrl !== '' ? $baseSiteUrl : '') . '/dashboard/order/?type=view&id=' . base64_encode($rawNumericOrderId);

$resolvedCustomerName = '';
if (!empty($customerName)) {
    $resolvedCustomerName = trim((string)$customerName);
} elseif (!empty($profile_display_name)) {
    $resolvedCustomerName = trim((string)$profile_display_name);
} elseif (!empty($profile_first_name) || !empty($profile_last_name)) {
    $resolvedCustomerName = trim(((string)($profile_first_name ?? '')) . ' ' . ((string)($profile_last_name ?? '')));
}
if ($resolvedCustomerName !== '') {
    $resolvedCustomerName = ucwords(strtolower($resolvedCustomerName));
}

$resolvedCustomerEmail  = trim((string)($customerEmail ?? ($profile_email ?? '')));
$resolvedCustomerMobile = trim((string)($customerMobile ?? ($mobile ?? '')));
$resolvedOrderTotal     = trim((string)($orderTotal ?? ''));
$resolvedOrderCurrency  = trim((string)($orderCurrency ?? 'INR'));
$resolvedPaymentMode    = trim((string)($paymentModeText ?? ''));

$siteNameHtml       = htmlspecialchars($resolvedSiteName, ENT_QUOTES, 'UTF-8');
$orderNumberHtml    = htmlspecialchars($orderNumberText, ENT_QUOTES, 'UTF-8');
$customerNameHtml   = htmlspecialchars($resolvedCustomerName, ENT_QUOTES, 'UTF-8');
$customerEmailHtml  = htmlspecialchars($resolvedCustomerEmail, ENT_QUOTES, 'UTF-8');
$customerMobileHtml = htmlspecialchars($resolvedCustomerMobile, ENT_QUOTES, 'UTF-8');
$viewOrderUrlHtml   = htmlspecialchars($viewOrderUrl, ENT_QUOTES, 'UTF-8');

$detailRows = "
    <tr>
        <td style='padding: 8px 0; font-size: 13px; color: #64748b; width: 38%; font-weight: 600;'>Order ID</td>
        <td style='padding: 8px 0; font-size: 14px; color: #0f172a; font-weight: 700;'>{$orderNumberHtml}</td>
    </tr>";

if ($customerNameHtml !== '') {
    $detailRows .= "
    <tr>
        <td style='padding: 8px 0; font-size: 13px; color: #64748b; font-weight: 600;'>Customer Name</td>
        <td style='padding: 8px 0; font-size: 13.5px; color: #0f172a; font-weight: 600;'>{$customerNameHtml}</td>
    </tr>";
}
if ($customerEmailHtml !== '') {
    $detailRows .= "
    <tr>
        <td style='padding: 8px 0; font-size: 13px; color: #64748b; font-weight: 600;'>Customer Email</td>
        <td style='padding: 8px 0; font-size: 13.5px; color: #0f172a; font-weight: 600;'>{$customerEmailHtml}</td>
    </tr>";
}
if ($customerMobileHtml !== '') {
    $detailRows .= "
    <tr>
        <td style='padding: 8px 0; font-size: 13px; color: #64748b; font-weight: 600;'>Mobile Number</td>
        <td style='padding: 8px 0; font-size: 13.5px; color: #0f172a; font-weight: 600;'>{$customerMobileHtml}</td>
    </tr>";
}
if ($resolvedOrderTotal !== '' && (float)$resolvedOrderTotal > 0) {
    $formattedAmount = htmlspecialchars(trim($resolvedOrderCurrency . ' ' . number_format((float)$resolvedOrderTotal, 2)), ENT_QUOTES, 'UTF-8');
    $detailRows .= "
    <tr>
        <td style='padding: 8px 0; font-size: 13px; color: #64748b; font-weight: 600;'>Order Total</td>
        <td style='padding: 8px 0; font-size: 13.5px; color: #059669; font-weight: 700;'>{$formattedAmount}</td>
    </tr>";
}
if ($resolvedPaymentMode !== '') {
    $paymentModeHtml = htmlspecialchars(ucwords(str_replace('_', ' ', $resolvedPaymentMode)), ENT_QUOTES, 'UTF-8');
    $detailRows .= "
    <tr>
        <td style='padding: 8px 0; font-size: 13px; color: #64748b; font-weight: 600;'>Payment Mode</td>
        <td style='padding: 8px 0; font-size: 13.5px; color: #0f172a; font-weight: 600;'>{$paymentModeHtml}</td>
    </tr>";
}

$subject = "New Order Received: {$orderNumberText} | {$resolvedSiteName}";

include __DIR__ . '/header.php';

$email_body = "
<table role='presentation' width='100%' cellpadding='0' cellspacing='0' style='border-collapse: collapse; font-family: -apple-system, BlinkMacSystemFont, \"Segoe UI\", Roboto, Helvetica, Arial, sans-serif;'>
    <tr>
        <td style='padding: 8px 0 14px 0; text-align: left;'>
            <div style='display: inline-block; background-color: #ecfdf5; color: #047857; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em; padding: 5px 14px; border-radius: 20px; margin-bottom: 12px; border: 1px solid #a7f3d0;'>
                New Order Alert
            </div>
            <p style='margin: 0 0 12px 0; font-size: 15px; color: #0f172a; line-height: 1.6;'>
                Hi <strong>{$siteNameHtml}</strong> team,
            </p>
            <p style='margin: 0 0 16px 0; font-size: 14.5px; color: #334155; line-height: 1.6;'>
                A new order (Order ID: <strong>{$orderNumberHtml}</strong>) has been placed on your website.
            </p>
        </td>
    </tr>

    <tr>
        <td style='padding: 0 0 22px 0;'>
            <table role='presentation' width='100%' cellpadding='0' cellspacing='0' style='background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 14px 18px;'>
                {$detailRows}
            </table>
        </td>
    </tr>

    <tr>
        <td style='padding: 0 0 22px 0; text-align: center;'>
            <table role='presentation' align='center' cellpadding='0' cellspacing='0' style='margin: 0 auto;'>
                <tr>
                    <td style='border-radius: 8px; background: {$themeColor};'>
                        <a href='{$viewOrderUrlHtml}' target='_blank' style='display: inline-block; padding: 12px 26px; font-size: 14px; font-weight: 700; color: #ffffff; text-decoration: none; border-radius: 8px;'>
                            View Order in Dashboard &rarr;
                        </a>
                    </td>
                </tr>
            </table>
        </td>
    </tr>

    <tr>
        <td style='padding: 0;'>
            <p style='margin: 0; padding-top: 14px; border-top: 1px solid #e2e8f0; font-size: 12px; color: #64748b; line-height: 1.5;'>
                Please log in to your dashboard to process this order. This is an auto-generated notification email.
            </p>
        </td>
    </tr>
</table>
";

$recipientEmail = '';
if (!empty($alertRecipientEmail)) {
    $recipientEmail = trim((string)$alertRecipientEmail);
} elseif (!empty($email)) {
    $recipientEmail = trim((string)$email);
} elseif (defined('SITE_EMAIL') && filter_var(SITE_EMAIL, FILTER_VALIDATE_EMAIL)) {
    $recipientEmail = trim((string)SITE_EMAIL);
}

if ($recipientEmail !== '') {
    $toAddress = $recipientEmail;
}

include __DIR__ . '/footer.php';
