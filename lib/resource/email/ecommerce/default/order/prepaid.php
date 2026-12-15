<?php

$orderEmailHelper = (defined('MODULES') ? MODULES : dirname(__DIR__, 4) . '/modules/') . 'orderEmail.php';
if (isset($connection) && !empty($order_id) && file_exists($orderEmailHelper)) {
    require_once $orderEmailHelper;
    sendNewOrderCustomerEmail($connection, (int)$order_id, [
        'email'         => $email ?? ($profile_email ?? ''),
        'customer_name' => $profile_display_name ?? trim(((string)($profile_first_name ?? '')) . ' ' . ((string)($profile_last_name ?? ''))),
    ]);
} else {
    $sharedTemplate = (defined('EMAIL_TEMPLATE') ? EMAIL_TEMPLATE : dirname(__DIR__, 3) . '/') . 'new-order-customer.php';
    if (file_exists($sharedTemplate)) {
        include $sharedTemplate;
    }
}
