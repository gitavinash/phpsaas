<?php

/**
 * Shared New Order Email Dispatcher (Customer Confirmation + Site/Admin Alert)
 * Path: /lib/modules/orderEmail.php
 */

if (!function_exists('iswNormalizeIndianWhatsapp')) {
    function iswNormalizeIndianWhatsapp(string $raw): string
    {
        $raw = trim($raw);
        if ($raw === '') {
            return '';
        }

        $digits = preg_replace('/\D/', '', $raw);
        if (strlen($digits) > 10 && strpos($digits, '0091') === 0) {
            $digits = substr($digits, 4);
        } elseif (strlen($digits) > 10 && strpos($digits, '91') === 0) {
            $digits = substr($digits, 2);
        }
        $digits = ltrim($digits, '0');

        return $digits !== '' ? $digits : trim((string)preg_replace('/^\+?91[\s\-]?/', '', $raw));
    }
}

if (!function_exists('iswExtractFirstValidEmail')) {
    function iswExtractFirstValidEmail(string $raw): string
    {
        foreach (explode(',', $raw) as $part) {
            $cand = trim($part);
            if ($cand !== '' && filter_var($cand, FILTER_VALIDATE_EMAIL)) {
                return strtolower($cand);
            }
        }
        return '';
    }
}

if (!function_exists('iswLoadSiteConfigMap')) {
    function iswLoadSiteConfigMap($connection, int $siteId, int $ownerId, array $keys): array
    {
        $configMap = [];
        $tblPrefix = defined('TABLE_PREFIX') ? TABLE_PREFIX : 'isw_';
        $siteIds = array_values(array_unique(array_filter([$siteId, $ownerId], static function ($id) {
            return (int)$id > 0;
        })));

        if (!$connection || empty($siteIds) || empty($keys)) {
            return $configMap;
        }

        $siteIdList = implode(',', array_map('intval', $siteIds));
        $escKeys = "'" . implode("','", array_map(static function ($k) use ($connection) {
            return mysqli_real_escape_string($connection, (string)$k);
        }, $keys)) . "'";
        $orderExpr = $siteId > 0 ? "(site_configuration_site_id = {$siteId}) DESC," : '';
        $sql = "SELECT site_configuration_key, site_configuration_value
                FROM {$tblPrefix}site_configuration
                WHERE site_configuration_status = 1
                  AND site_configuration_site_id IN ({$siteIdList})
                  AND site_configuration_key IN ({$escKeys})
                ORDER BY {$orderExpr} site_configuration_id ASC";

        if ($res = @mysqli_query($connection, $sql)) {
            while ($row = mysqli_fetch_assoc($res)) {
                $k = (string)($row['site_configuration_key'] ?? '');
                $v = trim((string)($row['site_configuration_value'] ?? ''));
                if ($k !== '' && $v !== '' && !isset($configMap[$k])) {
                    $configMap[$k] = $v;
                }
            }
        }

        return $configMap;
    }
}

if (!function_exists('iswResolveOrderSiteMeta')) {
    function iswResolveOrderSiteMeta($connection, int $siteId, int $ownerId = 0): array
    {
        $siteName = defined('SITE_NAME') ? trim((string)SITE_NAME) : '';
        $siteDomain = defined('SITE_DOMAIN') ? trim((string)SITE_DOMAIN) : '';
        $companyWhatsapp = '';

        $configMap = iswLoadSiteConfigMap($connection, $siteId, $ownerId, [
            'company_whatsapp',
            'company_whatsapp_number',
            'notification_company_whatsapp_number',
            'notification_company_whatsapp',
            'setting_company_profile',
            'site_mobile',
            'company_mobile',
            'company_name',
            'company_site_domain',
            'site_domain',
        ]);

        $waCandidates = [
            $configMap['company_whatsapp'] ?? '',
            $configMap['company_whatsapp_number'] ?? '',
            $configMap['notification_company_whatsapp_number'] ?? '',
            $configMap['notification_company_whatsapp'] ?? '',
        ];

        if (!empty($configMap['setting_company_profile'])) {
            $cp = json_decode($configMap['setting_company_profile'], true);
            if (is_array($cp)) {
                $waCandidates[] = (string)($cp['companyWhatsapp'] ?? '');
                $waCandidates[] = (string)($cp['companyWhatsappNotify'] ?? '');
                $waCandidates[] = (string)($cp['companyMobile'] ?? '');
            }
        }

        $waCandidates[] = $configMap['site_mobile'] ?? '';
        $waCandidates[] = $configMap['company_mobile'] ?? '';

        $waCandidates[] = defined('COMPANY_WHATSAPP') ? (string)COMPANY_WHATSAPP : '';
        $waCandidates[] = defined('COMPANY_WHATSAPP_NUMBER') ? (string)COMPANY_WHATSAPP_NUMBER : '';
        $waCandidates[] = defined('NOTIFICATION_COMPANY_WHATSAPP_NUMBER') ? (string)NOTIFICATION_COMPANY_WHATSAPP_NUMBER : '';
        $waCandidates[] = defined('NOTIFICATION_COMPANY_WHATSAPP') ? (string)NOTIFICATION_COMPANY_WHATSAPP : '';
        if (defined('SETTING_COMPANY_PROFILE')) {
            $cpConst = json_decode((string)SETTING_COMPANY_PROFILE, true);
            if (is_array($cpConst)) {
                $waCandidates[] = (string)($cpConst['companyWhatsapp'] ?? '');
                $waCandidates[] = (string)($cpConst['companyWhatsappNotify'] ?? '');
                $waCandidates[] = (string)($cpConst['companyMobile'] ?? '');
            }
        }
        $waCandidates[] = defined('SITE_MOBILE') ? (string)SITE_MOBILE : '';
        $waCandidates[] = defined('COMPANY_MOBILE') ? (string)COMPANY_MOBILE : '';

        foreach ($waCandidates as $cand) {
            $norm = iswNormalizeIndianWhatsapp((string)$cand);
            if ($norm !== '') {
                $companyWhatsapp = $norm;
                break;
            }
        }

        if (!empty($configMap['company_name']) && $siteName === '') {
            $siteName = $configMap['company_name'];
        }
        if (!empty($configMap['company_site_domain']) && $siteDomain === '') {
            $siteDomain = $configMap['company_site_domain'];
        } elseif (!empty($configMap['site_domain']) && $siteDomain === '') {
            $siteDomain = $configMap['site_domain'];
        }

        return [
            'company_whatsapp' => $companyWhatsapp,
            'site_name'        => $siteName,
            'site_domain'      => $siteDomain,
        ];
    }
}

if (!function_exists('iswResolveSiteOrAdminAlertEmail')) {
    /**
     * Resolve recipient email for order alerts:
     * 1. Site email (site_email / company_email / site_email_alert / SITE_EMAIL)
     * 2. Fallback to Site Admin email (notification_admin_email / admin_email / site_access administrator / site owner)
     */
    function iswResolveSiteOrAdminAlertEmail($connection, int $siteId, int $ownerId = 0): string
    {
        $tblPrefix = defined('TABLE_PREFIX') ? TABLE_PREFIX : 'isw_';
        $configMap = iswLoadSiteConfigMap($connection, $siteId, $ownerId, [
            'site_email',
            'company_email',
            'notification_site_email_alert',
            'site_email_alert',
            'setting_company_profile',
            'notification_admin_email',
            'admin_email',
            'notification_enquiry_email',
            'enquiry_email',
            'email',
        ]);

        // 1. Site email priority
        $siteEmailCandidates = [
            $configMap['site_email'] ?? '',
            $configMap['company_email'] ?? '',
            $configMap['notification_site_email_alert'] ?? '',
            $configMap['site_email_alert'] ?? '',
        ];

        if (!empty($configMap['setting_company_profile'])) {
            $cp = json_decode($configMap['setting_company_profile'], true);
            if (is_array($cp)) {
                $siteEmailCandidates[] = (string)($cp['companyEmailNotify'] ?? '');
                $siteEmailCandidates[] = (string)($cp['companyEmail'] ?? '');
            }
        }

        if (defined('SITE_EMAIL')) {
            $siteEmailCandidates[] = (string)SITE_EMAIL;
        }
        if (defined('COMPANY_EMAIL')) {
            $siteEmailCandidates[] = (string)COMPANY_EMAIL;
        }
        if (defined('SITE_EMAIL_ALERT')) {
            $siteEmailCandidates[] = (string)SITE_EMAIL_ALERT;
        }
        if (defined('SETTING_COMPANY_PROFILE')) {
            $cpConst = json_decode((string)SETTING_COMPANY_PROFILE, true);
            if (is_array($cpConst)) {
                $siteEmailCandidates[] = (string)($cpConst['companyEmailNotify'] ?? '');
                $siteEmailCandidates[] = (string)($cpConst['companyEmail'] ?? '');
            }
        }

        foreach ($siteEmailCandidates as $cand) {
            $valid = iswExtractFirstValidEmail((string)$cand);
            if ($valid !== '') {
                return $valid;
            }
        }

        // 2. Fallback to Site Admin email in configuration
        $adminConfigCandidates = [
            $configMap['notification_admin_email'] ?? '',
            $configMap['admin_email'] ?? '',
            $configMap['notification_enquiry_email'] ?? '',
            $configMap['enquiry_email'] ?? '',
            $configMap['email'] ?? '',
        ];
        if (defined('ADMIN_EMAIL')) {
            $adminConfigCandidates[] = (string)ADMIN_EMAIL;
        }
        if (defined('NOTIFICATION_ADMIN_EMAIL')) {
            $adminConfigCandidates[] = (string)NOTIFICATION_ADMIN_EMAIL;
        }

        foreach ($adminConfigCandidates as $cand) {
            $valid = iswExtractFirstValidEmail((string)$cand);
            if ($valid !== '') {
                return $valid;
            }
        }

        // 3. Fallback to active site administrator user in site_access
        if ($connection && $siteId > 0) {
            $admSql = "SELECT u.user_email
                       FROM {$tblPrefix}site_access sa
                       INNER JOIN {$tblPrefix}user u ON u.user_id = sa.site_access_user_id
                       WHERE sa.site_access_site_id = {$siteId}
                         AND sa.site_access_type IN ('administrator', 'admin', 'owner')
                         AND sa.site_access_status = 1
                         AND u.user_email IS NOT NULL
                         AND u.user_email != ''
                       ORDER BY FIELD(sa.site_access_type, 'administrator', 'admin', 'owner'), sa.site_access_id ASC
                       LIMIT 1";
            if ($admRes = @mysqli_query($connection, $admSql)) {
                if ($admRow = mysqli_fetch_assoc($admRes)) {
                    $valid = iswExtractFirstValidEmail((string)($admRow['user_email'] ?? ''));
                    if ($valid !== '') {
                        return $valid;
                    }
                }
            }

            // 4. Fallback to site owner user email
            $ownSql = "SELECT u.user_email
                       FROM {$tblPrefix}site s
                       INNER JOIN {$tblPrefix}user u ON u.user_id = s.site_owner_id
                       WHERE s.site_id = {$siteId}
                         AND u.user_email IS NOT NULL
                         AND u.user_email != ''
                       LIMIT 1";
            if ($ownRes = @mysqli_query($connection, $ownSql)) {
                if ($ownRow = mysqli_fetch_assoc($ownRes)) {
                    $valid = iswExtractFirstValidEmail((string)($ownRow['user_email'] ?? ''));
                    if ($valid !== '') {
                        return $valid;
                    }
                }
            }
        }

        return '';
    }
}

if (!function_exists('iswHasOrderEmailBeenSent')) {
    function iswHasOrderEmailBeenSent($connection, int $orderId, string $metaKey): bool
    {
        $tblPrefix = defined('TABLE_PREFIX') ? TABLE_PREFIX : 'isw_';
        $keyEsc = mysqli_real_escape_string($connection, $metaKey);
        $dupSql = "SELECT order_meta_id
                   FROM {$tblPrefix}order_meta
                   WHERE order_relation_id = {$orderId}
                     AND order_meta_key = '{$keyEsc}'
                     AND order_meta_value = '1'
                   LIMIT 1";
        if ($dupRes = @mysqli_query($connection, $dupSql)) {
            return mysqli_num_rows($dupRes) > 0;
        }
        return false;
    }
}

if (!function_exists('iswMarkOrderEmailSent')) {
    function iswMarkOrderEmailSent($connection, int $orderId, int $siteId, string $metaKey): void
    {
        $tblPrefix = defined('TABLE_PREFIX') ? TABLE_PREFIX : 'isw_';
        $keyEsc = mysqli_real_escape_string($connection, $metaKey);
        $siteIdForMeta = $siteId > 0 ? $siteId : (defined('SITE_ID') ? (int)SITE_ID : 0);

        $insertSql = "INSERT INTO {$tblPrefix}order_meta (order_relation_id, order_site_id, order_meta_key, order_meta_value, order_meta_status)
                      VALUES ({$orderId}, {$siteIdForMeta}, '{$keyEsc}', '1', 1)";
        if (!@mysqli_query($connection, $insertSql)) {
            @mysqli_query(
                $connection,
                "INSERT INTO {$tblPrefix}order_meta (order_relation_id, order_meta_key, order_meta_value, order_meta_status)
                 VALUES ({$orderId}, '{$keyEsc}', '1', 1)"
            );
        }
    }
}

if (!function_exists('iswFetchOrderEmailRow')) {
    function iswFetchOrderEmailRow($connection, int $orderId): array
    {
        $tblPrefix = defined('TABLE_PREFIX') ? TABLE_PREFIX : 'isw_';
        $orderSql = "SELECT
                        o.order_id,
                        o.order_site_id,
                        o.order_user_id,
                        o.order_total_price,
                        o.order_currency,
                        o.order_payment_mode,
                        p.profile_first_name,
                        p.profile_last_name,
                        p.profile_display_name,
                        p.profile_email,
                        p.profile_mobile,
                        u.user_email,
                        u.user_mobile,
                        s.site_name,
                        s.site_domain,
                        s.site_url,
                        s.site_owner_id
                     FROM {$tblPrefix}order o
                     LEFT JOIN {$tblPrefix}profile p ON p.profile_user_id = o.order_user_id
                     LEFT JOIN {$tblPrefix}user u ON u.user_id = o.order_user_id
                     LEFT JOIN {$tblPrefix}site s ON s.site_id = o.order_site_id
                     WHERE o.order_id = {$orderId}
                     LIMIT 1";
        $orderRes = @mysqli_query($connection, $orderSql);
        return ($orderRes && mysqli_num_rows($orderRes) > 0) ? mysqli_fetch_assoc($orderRes) : [];
    }
}

if (!function_exists('sendNewOrderCustomerEmail')) {
    function sendNewOrderCustomerEmail($connection, $orderId, array $overrides = []): bool
    {
        $orderIdInt = (int)$orderId;
        if (!$connection || $orderIdInt <= 0) {
            return false;
        }

        $forceSend = !empty($overrides['force']);
        if (!$forceSend && iswHasOrderEmailBeenSent($connection, $orderIdInt, 'new_order_customer_email_sent')) {
            return true;
        }

        $orderRow = iswFetchOrderEmailRow($connection, $orderIdInt);

        $recipientEmail = '';
        foreach ([$overrides['email'] ?? '', $orderRow['profile_email'] ?? '', $orderRow['user_email'] ?? ''] as $candEmail) {
            $valid = iswExtractFirstValidEmail((string)$candEmail);
            if ($valid !== '') {
                $recipientEmail = $valid;
                break;
            }
        }
        if ($recipientEmail === '') {
            return false;
        }

        $orderSiteId = !empty($orderRow['order_site_id'])
            ? (int)$orderRow['order_site_id']
            : (defined('SITE_ID') ? (int)SITE_ID : 0);
        $ownerId = !empty($orderRow['site_owner_id']) ? (int)$orderRow['site_owner_id'] : 0;

        $siteMeta = iswResolveOrderSiteMeta($connection, $orderSiteId, $ownerId);

        $customerName = trim((string)($overrides['customer_name'] ?? ''));
        if ($customerName === '') {
            $customerName = trim((string)($orderRow['profile_display_name'] ?? ''));
        }
        if ($customerName === '') {
            $customerName = trim(((string)($orderRow['profile_first_name'] ?? '')) . ' ' . ((string)($orderRow['profile_last_name'] ?? '')));
        }

        $siteName = trim((string)($overrides['site_name'] ?? ''));
        if ($siteName === '' && !empty($orderRow['site_name'])) {
            $siteName = trim((string)$orderRow['site_name']);
        }
        if ($siteName === '') {
            $siteName = $siteMeta['site_name'];
        }

        $siteDomain = trim((string)($overrides['site_domain'] ?? ''));
        if ($siteDomain === '' && !empty($orderRow['site_domain'])) {
            $siteDomain = trim((string)$orderRow['site_domain']);
        }
        if ($siteDomain === '' && !empty($orderRow['site_url'])) {
            $siteDomain = trim((string)$orderRow['site_url']);
        }
        if ($siteDomain === '') {
            $siteDomain = $siteMeta['site_domain'];
        }

        $companyWhatsapp = trim((string)($overrides['company_whatsapp'] ?? ''));
        if ($companyWhatsapp === '') {
            $companyWhatsapp = $siteMeta['company_whatsapp'];
        }

        $templateFile = defined('EMAIL_TEMPLATE')
            ? (EMAIL_TEMPLATE . 'new-order-customer.php')
            : (dirname(__DIR__) . '/resource/email/new-order-customer.php');

        if (!file_exists($templateFile)) {
            error_log('New order customer email template missing: ' . $templateFile);
            return false;
        }

        $order_id             = $orderIdInt;
        $email                = $recipientEmail;
        $profile_email        = $recipientEmail;
        $profile_first_name   = (string)($orderRow['profile_first_name'] ?? '');
        $profile_last_name    = (string)($orderRow['profile_last_name'] ?? '');
        $profile_display_name = $customerName;
        $suppressAutoSend     = false;
        $emailIsNotDelivered  = null;

        ob_start();
        include $templateFile;
        $capturedOutput = ob_get_clean();
        if (!empty($capturedOutput)) {
            error_log('Unexpected output during new-order customer email send: ' . trim($capturedOutput));
        }

        if (!empty($emailIsNotDelivered)) {
            error_log("New order customer email delivery failed for order #{$orderIdInt}: {$emailIsNotDelivered}");
            return false;
        }

        iswMarkOrderEmailSent($connection, $orderIdInt, $orderSiteId, 'new_order_customer_email_sent');
        return true;
    }
}

if (!function_exists('sendNewOrderAdminAlertEmail')) {
    function sendNewOrderAdminAlertEmail($connection, $orderId, array $overrides = []): bool
    {
        $orderIdInt = (int)$orderId;
        if (!$connection || $orderIdInt <= 0) {
            return false;
        }

        $forceSend = !empty($overrides['force']);
        if (!$forceSend && iswHasOrderEmailBeenSent($connection, $orderIdInt, 'new_order_admin_alert_email_sent')) {
            return true;
        }

        $orderRow = iswFetchOrderEmailRow($connection, $orderIdInt);
        $orderSiteId = !empty($orderRow['order_site_id'])
            ? (int)$orderRow['order_site_id']
            : (defined('SITE_ID') ? (int)SITE_ID : 0);
        $ownerId = !empty($orderRow['site_owner_id']) ? (int)$orderRow['site_owner_id'] : 0;

        $alertRecipientEmail = iswExtractFirstValidEmail((string)($overrides['alert_email'] ?? ''));
        if ($alertRecipientEmail === '') {
            $alertRecipientEmail = iswResolveSiteOrAdminAlertEmail($connection, $orderSiteId, $ownerId);
        }
        if ($alertRecipientEmail === '') {
            return false;
        }

        $siteMeta = iswResolveOrderSiteMeta($connection, $orderSiteId, $ownerId);

        $siteName = trim((string)($overrides['site_name'] ?? ''));
        if ($siteName === '' && !empty($orderRow['site_name'])) {
            $siteName = trim((string)$orderRow['site_name']);
        }
        if ($siteName === '') {
            $siteName = $siteMeta['site_name'];
        }

        $siteDomain = trim((string)($overrides['site_domain'] ?? ''));
        if ($siteDomain === '' && !empty($orderRow['site_domain'])) {
            $siteDomain = trim((string)$orderRow['site_domain']);
        }
        if ($siteDomain === '' && !empty($orderRow['site_url'])) {
            $siteDomain = trim((string)$orderRow['site_url']);
        }
        if ($siteDomain === '') {
            $siteDomain = $siteMeta['site_domain'];
        }

        $customerName = trim((string)($overrides['customer_name'] ?? ''));
        if ($customerName === '') {
            $customerName = trim((string)($orderRow['profile_display_name'] ?? ''));
        }
        if ($customerName === '') {
            $customerName = trim(((string)($orderRow['profile_first_name'] ?? '')) . ' ' . ((string)($orderRow['profile_last_name'] ?? '')));
        }

        $customerEmail = '';
        foreach ([$overrides['email'] ?? '', $orderRow['profile_email'] ?? '', $orderRow['user_email'] ?? ''] as $candEmail) {
            $valid = iswExtractFirstValidEmail((string)$candEmail);
            if ($valid !== '') {
                $customerEmail = $valid;
                break;
            }
        }

        $customerMobile = trim((string)($overrides['mobile'] ?? ($orderRow['profile_mobile'] ?? ($orderRow['user_mobile'] ?? ''))));
        $orderTotal = trim((string)($overrides['order_total'] ?? ($orderRow['order_total_price'] ?? '')));
        $orderCurrency = trim((string)($overrides['order_currency'] ?? ($orderRow['order_currency'] ?? 'INR')));
        $paymentModeText = trim((string)($overrides['payment_mode'] ?? ($orderRow['order_payment_mode'] ?? '')));

        $templateFile = defined('EMAIL_TEMPLATE')
            ? (EMAIL_TEMPLATE . 'new-order-admin-alert.php')
            : (dirname(__DIR__) . '/resource/email/new-order-admin-alert.php');

        if (!file_exists($templateFile)) {
            error_log('New order admin alert template missing: ' . $templateFile);
            return false;
        }

        $order_id             = $orderIdInt;
        $email                = $alertRecipientEmail;
        $profile_first_name   = (string)($orderRow['profile_first_name'] ?? '');
        $profile_last_name    = (string)($orderRow['profile_last_name'] ?? '');
        $profile_display_name = $customerName;
        $suppressAutoSend     = false;
        $emailIsNotDelivered  = null;

        ob_start();
        include $templateFile;
        $capturedOutput = ob_get_clean();
        if (!empty($capturedOutput)) {
            error_log('Unexpected output during new-order admin alert send: ' . trim($capturedOutput));
        }

        if (!empty($emailIsNotDelivered)) {
            error_log("New order admin alert email failed for order #{$orderIdInt}: {$emailIsNotDelivered}");
            return false;
        }

        iswMarkOrderEmailSent($connection, $orderIdInt, $orderSiteId, 'new_order_admin_alert_email_sent');
        return true;
    }
}

if (!function_exists('sendNewOrderEmails')) {
    function sendNewOrderEmails($connection, $orderId, array $overrides = []): array
    {
        return [
            'customer' => sendNewOrderCustomerEmail($connection, $orderId, $overrides),
            'admin'    => sendNewOrderAdminAlertEmail($connection, $orderId, $overrides),
        ];
    }
}

if (!function_exists('iswResolveOrderStatusMeta')) {
    function iswResolveOrderStatusMeta($statusCode, array $context = []): array
    {
        $key = strtolower(trim((string)($context['status_key'] ?? '')));
        $codeStr = trim((string)$statusCode);

        // Internal-only operational statuses must never be exposed to customers
        $internalOnlyKeys = ['assigned_vendor', 'waiting', 'rto'];
        if (in_array($key, $internalOnlyKeys, true)) {
            return ['send_customer' => false, 'key' => $key];
        }

        // Only customer-facing milestones are included here
        $catalogByKey = [
            'confirmed' => [
                'label'   => 'Order Confirmed',
                'message' => 'Great news! Your order has been confirmed and is now being prepared by our team.',
                'bg'      => '#ecfdf5',
                'color'   => '#047857',
                'border'  => '#a7f3d0',
            ],
            'out_for_delivery' => [
                'label'   => 'Out for Delivery',
                'message' => 'Your order is out for delivery and will reach you soon!',
                'bg'      => '#eff6ff',
                'color'   => '#1d4ed8',
                'border'  => '#bfdbfe',
            ],
            'checked_in' => [
                'label'   => 'Checked In',
                'message' => 'You have been checked in for your booking. We hope you enjoy the experience!',
                'bg'      => '#ecfdf5',
                'color'   => '#047857',
                'border'  => '#a7f3d0',
            ],
            'delivered' => [
                'label'   => 'Order Delivered',
                'message' => 'Your order has been delivered! Thank you for letting us be a part of your special moments.',
                'bg'      => '#ecfdf5',
                'color'   => '#166534',
                'border'  => '#bbf7d0',
            ],
            'cancelled' => [
                'label'   => 'Order Cancelled',
                'message' => 'Your order has been cancelled. If you have any questions or need assistance, please reach out to us on WhatsApp.',
                'bg'      => '#fef2f2',
                'color'   => '#b91c1c',
                'border'  => '#fecaca',
            ],
            'rejected' => [
                'label'   => 'Order Cancelled',
                'message' => 'Your order could not be fulfilled and has been cancelled. Please reach out to us on WhatsApp for any assistance.',
                'bg'      => '#fef2f2',
                'color'   => '#b91c1c',
                'border'  => '#fecaca',
            ],
            'rescheduled' => [
                'label'   => 'Delivery Rescheduled',
                'message' => 'Your order delivery has been rescheduled. Please review the updated delivery date and slot below.',
                'bg'      => '#fffbeb',
                'color'   => '#b45309',
                'border'  => '#fde68a',
            ],
            'delivery_failed' => [
                'label'   => 'Delivery Update',
                'message' => 'We attempted to deliver your order, but could not complete the delivery. Please WhatsApp us so we can assist you right away.',
                'bg'      => '#fef2f2',
                'color'   => '#b91c1c',
                'border'  => '#fecaca',
            ],
            'returned' => [
                'label'   => 'Order Returned',
                'message' => 'Your order has been marked as returned. Please reach out to us on WhatsApp if you need any help.',
                'bg'      => '#fef2f2',
                'color'   => '#b91c1c',
                'border'  => '#fecaca',
            ],
            'pending' => [
                'label'   => 'Order Pending',
                'message' => 'Your order status is currently pending. Our team will update you shortly.',
                'bg'      => '#fffbeb',
                'color'   => '#b45309',
                'border'  => '#fde68a',
            ],
        ];

        $codeToKey = [
            '0'  => 'pending',
            '1'  => 'confirmed',
            '3'  => 'cancelled',
            '4'  => 'out_for_delivery',
            '6'  => 'delivered',
            '7'  => 'cancelled',
            '8'  => 'returned',
            '9'  => 'rescheduled',
            '11' => 'delivery_failed',
        ];

        if ($key === '' && isset($codeToKey[$codeStr])) {
            $key = $codeToKey[$codeStr];
        }

        if (!isset($catalogByKey[$key])) {
            return ['send_customer' => false, 'key' => $key !== '' ? $key : $codeStr];
        }

        $meta = $catalogByKey[$key];
        $meta['send_customer'] = true;
        $meta['key'] = $key;

        return $meta;
    }
}

if (!function_exists('sendOrderStatusUpdateCustomerEmail')) {
    function sendOrderStatusUpdateCustomerEmail($connection, $orderId, $statusCode, array $context = []): bool
    {
        $orderIdInt = (int)$orderId;
        if (!$connection || $orderIdInt <= 0) {
            return false;
        }

        $tblPrefix = defined('TABLE_PREFIX') ? TABLE_PREFIX : 'isw_';
        $statusMeta = iswResolveOrderStatusMeta($statusCode, $context);
        if (empty($statusMeta['send_customer'])) {
            return false;
        }

        $deliveryDate     = trim((string)($context['delivery_date'] ?? ''));
        $deliverySlot     = trim((string)($context['delivery_slot'] ?? ''));
        $deliveryPhotoUrl = trim((string)($context['delivery_photo'] ?? ''));

        $fingerprint = md5(implode('|', [
            (string)$statusMeta['key'],
            $statusMeta['label'],
            $deliveryDate,
            $deliverySlot,
            $deliveryPhotoUrl,
        ]));

        // Prevent identical consecutive status email (e.g. double click or legacy confirm.php fallthrough)
        if (empty($context['force'])) {
            $lastRes = @mysqli_query(
                $connection,
                "SELECT order_meta_id, order_meta_value
                 FROM {$tblPrefix}order_meta
                 WHERE order_relation_id = {$orderIdInt}
                   AND order_meta_key = 'last_customer_status_email'
                 LIMIT 1"
            );
            if ($lastRes && mysqli_num_rows($lastRes) > 0) {
                $lastRow = mysqli_fetch_assoc($lastRes);
                if (trim((string)($lastRow['order_meta_value'] ?? '')) === $fingerprint) {
                    return true;
                }
            }
        }

        $orderRow = iswFetchOrderEmailRow($connection, $orderIdInt);

        $recipientEmail = '';
        foreach ([$context['email'] ?? '', $orderRow['profile_email'] ?? '', $orderRow['user_email'] ?? ''] as $candEmail) {
            $valid = iswExtractFirstValidEmail((string)$candEmail);
            if ($valid !== '') {
                $recipientEmail = $valid;
                break;
            }
        }
        if ($recipientEmail === '') {
            return false;
        }

        $orderSiteId = !empty($orderRow['order_site_id'])
            ? (int)$orderRow['order_site_id']
            : (defined('SITE_ID') ? (int)SITE_ID : 0);
        $ownerId = !empty($orderRow['site_owner_id']) ? (int)$orderRow['site_owner_id'] : 0;

        $siteMeta = iswResolveOrderSiteMeta($connection, $orderSiteId, $ownerId);

        $customerName = trim((string)($context['customer_name'] ?? ''));
        if ($customerName === '') {
            $customerName = trim((string)($orderRow['profile_display_name'] ?? ''));
        }
        if ($customerName === '') {
            $customerName = trim(((string)($orderRow['profile_first_name'] ?? '')) . ' ' . ((string)($orderRow['profile_last_name'] ?? '')));
        }

        $siteName = trim((string)($context['site_name'] ?? ''));
        if ($siteName === '' && !empty($orderRow['site_name'])) {
            $siteName = trim((string)$orderRow['site_name']);
        }
        if ($siteName === '') {
            $siteName = $siteMeta['site_name'];
        }

        $siteDomain = trim((string)($context['site_domain'] ?? ''));
        if ($siteDomain === '' && !empty($orderRow['site_domain'])) {
            $siteDomain = trim((string)$orderRow['site_domain']);
        }
        if ($siteDomain === '' && !empty($orderRow['site_url'])) {
            $siteDomain = trim((string)$orderRow['site_url']);
        }
        if ($siteDomain === '') {
            $siteDomain = $siteMeta['site_domain'];
        }

        $companyWhatsapp = trim((string)($context['company_whatsapp'] ?? ''));
        if ($companyWhatsapp === '') {
            $companyWhatsapp = $siteMeta['company_whatsapp'];
        }

        $templateFile = defined('EMAIL_TEMPLATE')
            ? (EMAIL_TEMPLATE . 'order-status-update-customer.php')
            : (dirname(__DIR__) . '/resource/email/order-status-update-customer.php');

        if (!file_exists($templateFile)) {
            error_log('Order status update email template missing: ' . $templateFile);
            return false;
        }

        $order_id             = $orderIdInt;
        $email                = $recipientEmail;
        $profile_email        = $recipientEmail;
        $profile_first_name   = (string)($orderRow['profile_first_name'] ?? '');
        $profile_last_name    = (string)($orderRow['profile_last_name'] ?? '');
        $profile_display_name = $customerName;
        $statusLabel          = $statusMeta['label'];
        $statusMessage        = $statusMeta['message'];
        $statusBadgeBg        = $statusMeta['bg'];
        $statusBadgeColor     = $statusMeta['color'];
        $statusBadgeBorder    = $statusMeta['border'];
        $suppressAutoSend     = false;
        $emailIsNotDelivered  = null;

        ob_start();
        include $templateFile;
        $capturedOutput = ob_get_clean();
        if (!empty($capturedOutput)) {
            error_log('Unexpected output during order status update email send: ' . trim($capturedOutput));
        }

        if (!empty($emailIsNotDelivered)) {
            error_log("Order status update email failed for order #{$orderIdInt} ({$statusLabel}): {$emailIsNotDelivered}");
            return false;
        }

        $fpEsc = mysqli_real_escape_string($connection, $fingerprint);
        $siteIdForMeta = $orderSiteId > 0 ? $orderSiteId : (defined('SITE_ID') ? (int)SITE_ID : 0);
        $existingMeta = @mysqli_query(
            $connection,
            "SELECT order_meta_id FROM {$tblPrefix}order_meta WHERE order_relation_id = {$orderIdInt} AND order_meta_key = 'last_customer_status_email' LIMIT 1"
        );
        if ($existingMeta && mysqli_num_rows($existingMeta) > 0) {
            @mysqli_query(
                $connection,
                "UPDATE {$tblPrefix}order_meta SET order_meta_value = '{$fpEsc}' WHERE order_relation_id = {$orderIdInt} AND order_meta_key = 'last_customer_status_email'"
            );
        } else {
            $ins = "INSERT INTO {$tblPrefix}order_meta (order_relation_id, order_site_id, order_meta_key, order_meta_value, order_meta_status)
                    VALUES ({$orderIdInt}, {$siteIdForMeta}, 'last_customer_status_email', '{$fpEsc}', 1)";
            if (!@mysqli_query($connection, $ins)) {
                @mysqli_query(
                    $connection,
                    "INSERT INTO {$tblPrefix}order_meta (order_relation_id, order_meta_key, order_meta_value, order_meta_status)
                     VALUES ({$orderIdInt}, 'last_customer_status_email', '{$fpEsc}', 1)"
                );
            }
        }

        return true;
    }
}
