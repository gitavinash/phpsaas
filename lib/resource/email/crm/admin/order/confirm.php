<?php

$orderEmailHelper = (defined('MODULES') ? MODULES : dirname(__DIR__, 4) . '/modules/') . 'orderEmail.php';
if (isset($connection) && !empty($order_id) && file_exists($orderEmailHelper)) {
    require_once $orderEmailHelper;
    sendOrderStatusUpdateCustomerEmail($connection, (int)$order_id, 1, [
        'status_key'    => 'confirmed',
        'email'         => $profile_email ?? '',
        'customer_name' => trim(((string)($profile_first_name ?? '')) . ' ' . ((string)($profile_last_name ?? ''))),
    ]);
} else {
    $sharedTemplate = (defined('EMAIL_TEMPLATE') ? EMAIL_TEMPLATE : dirname(__DIR__, 3) . '/') . 'order-status-update-customer.php';
    if (file_exists($sharedTemplate)) {
        $statusLabel = 'Order Confirmed';
        include $sharedTemplate;
    }
}
