<?php

$meta_robots = 'noindex, nofollow';
$meta_title = 'Booking Confirmation | ' . (defined('SITE_NAME') ? SITE_NAME : 'EverBloom');
require_once 'header.php';

$resolvedOrderId = null;
$orderRow = null;
$orderError = false;

$lookupTxnId = isset($id) ? base64_decode((string) $id) : (isset($_GET['txn_id']) ? (string) $_GET['txn_id'] : '');
$lookupOrderParam = isset($_GET['order_id']) ? base64_decode((string) $_GET['order_id']) : '';
$targetOrderId = $lookupOrderParam !== '' ? $lookupOrderParam : $lookupTxnId;

if ($targetOrderId !== '') {
    $targetEsc = mysqli_real_escape_string($connection, $targetOrderId);
    $sql = "SELECT t.transaction_order_id AS order_id, t.transaction_method, o.order_product_id, o.order_total_price
            FROM " . TABLE_PREFIX . "transaction t
            INNER JOIN " . TABLE_PREFIX . "order o ON t.transaction_order_id = o.order_id
            WHERE (t.transaction_order_id = '{$targetEsc}' OR t.transaction_id = '{$targetEsc}')
              AND (t.transaction_site_id = " . SITE_ID . " OR t.transaction_site_id = " . APP_SITE_ID . ")
            LIMIT 1";

    if ($checkOrder = mysqli_query($connection, $sql)) {
        if (mysqli_num_rows($checkOrder) > 0) {
            $orderRow = mysqli_fetch_assoc($checkOrder);
            $resolvedOrderId = (int) $orderRow['order_id'];

            mysqli_query($connection, "START TRANSACTION");
            $updTxn = mysqli_query($connection, "UPDATE " . TABLE_PREFIX . "transaction SET transaction_status=1 WHERE transaction_order_id='{$resolvedOrderId}'");
            if ($updTxn) {
                if (($orderRow['transaction_method'] ?? '') === 'online') {
                    mysqli_query($connection, "UPDATE " . TABLE_PREFIX . "order SET order_status=1 WHERE order_id='{$resolvedOrderId}'");
                }
                $updCart = mysqli_query($connection, "UPDATE " . TABLE_PREFIX . "cart SET cart_status=1 WHERE cart_session_id='" . SESSION_ID . "' AND cart_site_id=" . SITE_ID);
                if ($updCart) {
                    mysqli_query($connection, "COMMIT");
                    if (defined('MODULES') && file_exists(MODULES . 'orderEmail.php')) {
                        require_once MODULES . 'orderEmail.php';
                        sendNewOrderEmails($connection, $resolvedOrderId);
                    }
                } else {
                    mysqli_query($connection, "ROLLBACK");
                    $orderError = true;
                }
            } else {
                mysqli_query($connection, "ROLLBACK");
                $orderError = true;
            }
        }
    }
}
?>

<main id="main-content" class="eb-main">
    <div class="eb-status-wrap">
        <?php if (isset($form_type)) : ?>
            <div class="eb-status-card">
                <div class="eb-status-icon is-success"><?php echo eb_icon('mail', 'eb-icon-lg'); ?></div>
                <h1 style="font-size:2.4rem;margin-bottom:0.5rem;">Thank You for Reaching Out</h1>
                <p class="eb-lead" style="margin-bottom:1.75rem;">
                    We have received your message and our studio team will reply shortly.
                </p>
                <a href="/" class="eb-btn eb-btn-primary">Return to Homepage</a>
            </div>
        <?php elseif ($orderError) : ?>
            <div class="eb-status-card">
                <div class="eb-status-icon is-error"><?php echo eb_icon('alert', 'eb-icon-lg'); ?></div>
                <h1 style="font-size:2.4rem;margin-bottom:0.5rem;">Order Confirmation Issue</h1>
                <p class="eb-lead" style="margin-bottom:1.25rem;">
                    We encountered a technical issue updating your booking status. Please contact support with your reference number.
                </p>
                <?php if ($resolvedOrderId) : ?>
                    <div class="eb-alert eb-alert-error">Reference: <strong>OD<?php echo $resolvedOrderId; ?></strong></div>
                <?php endif; ?>
                <div style="display:flex;flex-wrap:wrap;justify-content:center;gap:0.75rem;">
                    <a href="/contact-us/" class="eb-btn eb-btn-primary">Contact Support</a>
                    <a href="/" class="eb-btn eb-btn-outline">Homepage</a>
                </div>
            </div>
        <?php elseif ($orderRow) : ?>
            <div class="eb-status-card">
                <div class="eb-status-icon is-success"><?php echo eb_icon('check', 'eb-icon-lg'); ?></div>
                <h1 style="font-size:2.5rem;margin-bottom:0.5rem;">Your Seat is Reserved</h1>
                <p class="eb-lead" style="margin-bottom:1.5rem;">
                    Thank you for booking with <?php echo htmlspecialchars(SITE_NAME, ENT_QUOTES, 'UTF-8'); ?>. Our team will share your session confirmation shortly.
                </p>
                <div class="eb-alert eb-alert-success">
                    Booking Reference: <strong>OD<?php echo $resolvedOrderId; ?></strong>
                </div>
                <div style="display:flex;flex-wrap:wrap;justify-content:center;gap:0.75rem;margin-top:1.5rem;">
                    <a href="/events/" class="eb-btn eb-btn-primary">Explore More Workshops</a>
                    <a href="/" class="eb-btn eb-btn-outline">Back to Homepage</a>
                </div>
            </div>
        <?php else : ?>
            <div class="eb-status-card">
                <div class="eb-status-icon is-warning"><?php echo eb_icon('clock', 'eb-icon-lg'); ?></div>
                <h1 style="font-size:2.4rem;margin-bottom:0.5rem;">Booking Pending Verification</h1>
                <p class="eb-lead" style="margin-bottom:1.75rem;">
                    Your payment or booking status is currently under review. Check back shortly or contact our support team.
                </p>
                <div style="display:flex;flex-wrap:wrap;justify-content:center;gap:0.75rem;">
                    <a href="/contact-us/" class="eb-btn eb-btn-primary">Contact Support</a>
                    <a href="/" class="eb-btn eb-btn-outline">Homepage</a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php require_once 'footer.php'; ?>
