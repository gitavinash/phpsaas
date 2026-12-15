<?php

$orderEmailHelper = (defined('MODULES') ? MODULES : dirname(__DIR__, 4) . '/modules/') . 'orderEmail.php';
if (isset($connection) && !empty($order_id) && file_exists($orderEmailHelper)) {
    require_once $orderEmailHelper;
    sendNewOrderAdminAlertEmail($connection, (int)$order_id, [
        'email'         => $profile_email ?? '',
        'customer_name' => $profile_display_name ?? trim(((string)($profile_first_name ?? '')) . ' ' . ((string)($profile_last_name ?? ''))),
        'mobile'        => $mobile ?? '',
        'order_total'   => $order_total_price ?? '',
        'order_currency' => $transaction_currency ?? '',
        'payment_mode'  => $transaction_payment_mode ?? ($transaction_method ?? ''),
    ]);
} else {
    $sharedTemplate = (defined('EMAIL_TEMPLATE') ? EMAIL_TEMPLATE : dirname(__DIR__, 3) . '/') . 'new-order-admin-alert.php';
    if (file_exists($sharedTemplate)) {
        include $sharedTemplate;
    }
}
