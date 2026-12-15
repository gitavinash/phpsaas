<?php

/**
 * New Order Confirmation Email Template (Sent to Customer)
 * Path: /lib/resource/email/new-order-customer.php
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
if ($resolvedCustomerName === '') {
    $resolvedCustomerName = 'Customer';
} else {
    $resolvedCustomerName = ucwords(strtolower($resolvedCustomerName));
}

$resolvedSiteName = !empty($siteName)
    ? trim((string)$siteName)
    : ((defined('SITE_NAME') && trim((string)SITE_NAME) !== '') ? trim((string)SITE_NAME) : '&Blooms');

$rawDomain = !empty($siteDomain)
    ? trim((string)$siteDomain)
    : ((defined('SITE_DOMAIN') && trim((string)SITE_DOMAIN) !== '')
        ? trim((string)SITE_DOMAIN)
        : (defined('SITE_URL') ? trim((string)SITE_URL) : ($_SERVER['HTTP_HOST'] ?? '')));
$resolvedSiteDomain = preg_replace('#^https?://#i', '', rtrim($rawDomain, '/'));
$resolvedSiteUrl = $resolvedSiteDomain !== '' ? ('https://' . $resolvedSiteDomain) : '#';

// Resolve company_whatsapp if not already passed by caller
if (!isset($companyWhatsapp) || trim((string)$companyWhatsapp) === '') {
    $rawWa = '';
    if (defined('COMPANY_WHATSAPP') && trim((string)COMPANY_WHATSAPP) !== '') {
        $rawWa = (string)COMPANY_WHATSAPP;
    } elseif (defined('COMPANY_WHATSAPP_NUMBER') && trim((string)COMPANY_WHATSAPP_NUMBER) !== '') {
        $rawWa = (string)COMPANY_WHATSAPP_NUMBER;
    } elseif (defined('NOTIFICATION_COMPANY_WHATSAPP_NUMBER') && trim((string)NOTIFICATION_COMPANY_WHATSAPP_NUMBER) !== '') {
        $rawWa = (string)NOTIFICATION_COMPANY_WHATSAPP_NUMBER;
    } elseif (defined('NOTIFICATION_COMPANY_WHATSAPP') && trim((string)NOTIFICATION_COMPANY_WHATSAPP) !== '') {
        $rawWa = (string)NOTIFICATION_COMPANY_WHATSAPP;
    } elseif (defined('SETTING_COMPANY_PROFILE') && trim((string)SETTING_COMPANY_PROFILE) !== '') {
        $cpData = json_decode((string)SETTING_COMPANY_PROFILE, true);
        if (is_array($cpData)) {
            $rawWa = (string)($cpData['companyWhatsapp'] ?? ($cpData['companyWhatsappNotify'] ?? ($cpData['companyMobile'] ?? '')));
        }
    }
    if ($rawWa === '' && defined('SITE_MOBILE') && trim((string)SITE_MOBILE) !== '') {
        $rawWa = (string)SITE_MOBILE;
    } elseif ($rawWa === '' && defined('COMPANY_MOBILE') && trim((string)COMPANY_MOBILE) !== '') {
        $rawWa = (string)COMPANY_MOBILE;
    }
    $companyWhatsapp = $rawWa;
}

$waDigits = preg_replace('/\D/', '', (string)$companyWhatsapp);
if (strlen($waDigits) > 10 && strpos($waDigits, '0091') === 0) {
    $waDigits = substr($waDigits, 4);
} elseif (strlen($waDigits) > 10 && strpos($waDigits, '91') === 0) {
    $waDigits = substr($waDigits, 2);
}
$waDigits = ltrim($waDigits, '0');
$resolvedWhatsapp = $waDigits !== '' ? $waDigits : trim(preg_replace('/^\+?91[\s\-]?/', '', (string)$companyWhatsapp));

$customerNameHtml = htmlspecialchars($resolvedCustomerName, ENT_QUOTES, 'UTF-8');
$orderNumberHtml  = htmlspecialchars($orderNumberText, ENT_QUOTES, 'UTF-8');
$whatsappHtml     = htmlspecialchars($resolvedWhatsapp, ENT_QUOTES, 'UTF-8');
$siteNameHtml     = htmlspecialchars($resolvedSiteName, ENT_QUOTES, 'UTF-8');
$siteDomainHtml   = htmlspecialchars($resolvedSiteDomain, ENT_QUOTES, 'UTF-8');
$siteUrlHtml      = htmlspecialchars($resolvedSiteUrl, ENT_QUOTES, 'UTF-8');
$waLinkHtml       = htmlspecialchars('https://wa.me/91' . preg_replace('/\D/', '', $resolvedWhatsapp), ENT_QUOTES, 'UTF-8');

$subject = "Order Placed Successfully - {$orderNumberText} | {$resolvedSiteName}";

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
            <p style='margin: 0 0 16px 0; font-size: 15px; color: #0f172a; line-height: 1.6;'>
                Dear <strong>{$customerNameHtml}</strong>,
            </p>

            <p style='margin: 0 0 16px 0; font-size: 16px; font-weight: 700; color: #166534; line-height: 1.5;'>
                Your order has been placed successfully!
            </p>

            <p style='margin: 0 0 20px 0; font-size: 14.5px; color: #334155; line-height: 1.7;'>
                Thank you for choosing &amp;Blooms to be a part of your special moments. Our floral designers look forward to creating something beautiful for you, with love, care and attention to every little detail.
            </p>

            <table role='presentation' width='100%' cellpadding='0' cellspacing='0' style='margin: 0 0 20px 0; background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px;'>
                <tr>
                    <td style='padding: 14px 18px; font-size: 14.5px; color: #0f172a; line-height: 1.5;'>
                        <strong>Order ID:</strong> <span style='font-weight: 700; color: {$themeColor};'>{$orderNumberHtml}</span>
                    </td>
                </tr>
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
