<?php

$meta_robots = 'noindex, nofollow';
$meta_title = 'Confirm Booking & Payment | ' . (defined('SITE_NAME') ? SITE_NAME : 'EverBloom');
$meta_description = 'Review your workshop registration summary and proceed to payment.';
$ebLoadCheckoutJs = true;

$decodedOrderId = isset($id) ? base64_decode((string) $id) : '';
$orderEsc = mysqli_real_escape_string($connection, $decodedOrderId);

include_once 'header.php';
?>

<main id="main-content" class="eb-main">
    <div class="eb-container" style="padding-block:2.25rem 4rem;">
        <nav class="eb-breadcrumb" aria-label="Breadcrumb">
            <ol>
                <li><a href="/">Home</a></li>
                <li class="eb-breadcrumb-sep" aria-hidden="true">/</li>
                <li><a href="/checkout/">Checkout</a></li>
                <li class="eb-breadcrumb-sep" aria-hidden="true">/</li>
                <li aria-current="page">Review &amp; Pay</li>
            </ol>
        </nav>

        <?php
        $orderQuery = "SELECT
                o.order_id, o.order_currency, o.order_delivery_charges, o.order_total_price, o.order_coupon, o.order_payment_mode,
                c.cart_id, c.cart_relation_id, c.cart_relation_type,
                GROUP_CONCAT(GREATEST(c.cart_qty, 1)) AS cart_qty,
                c.cart_currency,
                SUM(COALESCE(NULLIF(CAST(c.cart_price AS DECIMAL(12,2)), 0), NULLIF(i.inventory_price, 0), NULLIF(i.inventory_mrp, 0), 0) * GREATEST(c.cart_qty, 1)) AS cart_price,
                GROUP_CONCAT(COALESCE(p.product_image, e.event_image, e.event_thumbnail)) AS product_image,
                GROUP_CONCAT(COALESCE(p.product_title, e.event_title)) AS product_title,
                GROUP_CONCAT(COALESCE(NULLIF(CAST(c.cart_price AS DECIMAL(12,2)), 0), NULLIF(i.inventory_price, 0), NULLIF(i.inventory_mrp, 0), 0)) AS productPrices,
                GROUP_CONCAT(COALESCE(NULLIF(i.inventory_mrp, 0), NULLIF(i.inventory_price, 0), NULLIF(CAST(c.cart_price AS DECIMAL(12,2)), 0), 0)) AS productMRPs,
                pr.profile_display_name, pr.profile_mobile, pr.profile_email,
                a.address_name, a.address_house_no, a.address_landmark, a.address_area,
                ci.city_name, s.state_name, a.address_pin_code, a.address_mobile
            FROM " . TABLE_PREFIX . "order o
            INNER JOIN " . TABLE_PREFIX . "cart c
                ON c.cart_session_id = o.order_cart_session_id AND (c.cart_status = 0 OR c.cart_status = 2)
            LEFT JOIN " . TABLE_PREFIX . "product p
                ON (p.product_id = c.cart_relation_id AND (c.cart_relation_type = 'product' OR c.cart_relation_type = '' OR c.cart_relation_type IS NULL))
            LEFT JOIN " . TABLE_PREFIX . "event e
                ON (e.event_id = c.cart_relation_id AND c.cart_relation_type = 'event')
            LEFT JOIN " . TABLE_PREFIX . "inventory i
                ON (i.inventory_relation_id = c.cart_relation_id
                    AND i.inventory_site_id = " . SITE_ID . "
                    AND ((c.cart_relation_type = 'event' AND i.inventory_type = 'event') OR ((c.cart_relation_type = 'product' OR c.cart_relation_type = '' OR c.cart_relation_type IS NULL) AND i.inventory_type = 'product')))
            INNER JOIN " . TABLE_PREFIX . "user u ON o.order_user_id = u.user_id
            INNER JOIN " . TABLE_PREFIX . "profile pr ON pr.profile_user_id = u.user_id
            INNER JOIN " . TABLE_PREFIX . "address a ON o.order_address_id = a.address_id
            INNER JOIN " . TABLE_PREFIX . "city ci ON ci.city_id = a.address_city_id
            INNER JOIN " . TABLE_PREFIX . "state s ON s.state_id = a.address_state_id
            WHERE o.order_id = '{$orderEsc}'
              AND o.order_cart_session_id = '" . SESSION_ID . "'
              AND o.order_status = 0
              AND c.cart_site_id = " . SITE_ID . "
            GROUP BY o.order_id";

        $orderRow = null;
        if ($orderEsc !== '' && ($checkOrder = mysqli_query($connection, $orderQuery))) {
            if (mysqli_num_rows($checkOrder) > 0) {
                $orderRow = mysqli_fetch_assoc($checkOrder);
            }
        }
        ?>

        <?php if ($orderRow) :
            extract($orderRow);

            $orderMetas = [];
            if ($checkOrderMeta = mysqli_query($connection, "SELECT order_meta_key, order_meta_value FROM " . TABLE_PREFIX . "order_meta WHERE order_relation_id = '{$order_id}' AND order_meta_status = 1")) {
                while ($metaRow = mysqli_fetch_assoc($checkOrderMeta)) {
                    $orderMetas[$metaRow['order_meta_key']] = $metaRow['order_meta_value'];
                }
            }

            $productNames = explode(',', (string) $product_title);
            $productImages = explode(',', (string) $product_image);
            $productQtys = explode(',', (string) $cart_qty);
            $productPrices = explode(',', (string) $productPrices);
            $productMRPs = explode(',', (string) $productMRPs);

            $subtotal = 0.0;
            $totalMRP = 0.0;
            for ($idx = 0; $idx < count($productPrices); $idx++) {
                $q = isset($productQtys[$idx]) ? max(1, (int) $productQtys[$idx]) : 1;
                $p = isset($productPrices[$idx]) ? (float) $productPrices[$idx] : 0.0;
                $m = isset($productMRPs[$idx]) ? (float) $productMRPs[$idx] : $p;
                if ($m <= 0 || $m < $p) $m = $p;
                $subtotal += $p * $q;
                $totalMRP += $m * $q;
            }
            if ($subtotal <= 0 && !empty($cart_price)) $subtotal = (float) $cart_price;
            if ($totalMRP < $subtotal) $totalMRP = $subtotal;

            $deliveryCharges = (float) ($order_delivery_charges ?? 0);
            $grandTotal = $subtotal + $deliveryCharges;
            $discountAmount = max(0.0, $totalMRP - $subtotal);
        ?>
            <div class="eb-checkout-layout">
                <div style="display:flex;flex-direction:column;gap:1.5rem;">
                    <section class="eb-card">
                        <h1 style="font-size:2.1rem;margin-bottom:1.25rem;">Review Your Booking</h1>
                        <div style="display:flex;flex-direction:column;gap:1rem;">
                            <?php for ($i = 0; $i < count($productNames); $i++) :
                                $name = ucwords(trim((string) ($productNames[$i] ?? 'Workshop')));
                                $img = trim((string) ($productImages[$i] ?? '/lib/resource/ui/img/logo.png'));
                                $price = isset($productPrices[$i]) ? (float) $productPrices[$i] : 0.0;
                                $mrp = isset($productMRPs[$i]) ? (float) $productMRPs[$i] : $price;
                                $qty = isset($productQtys[$i]) ? max(1, (int) $productQtys[$i]) : 1;
                            ?>
                                <div class="eb-cart-item">
                                    <img src="<?php echo htmlspecialchars($img, ENT_QUOTES, 'UTF-8'); ?>"
                                         alt="<?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?>"
                                         class="eb-cart-thumb">
                                    <div>
                                        <h2 style="font-size:1.3rem;"><?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?></h2>
                                        <p style="margin:0.25rem 0 0;font-size:0.875rem;color:var(--eb-deep-sage);font-weight:700;">
                                            ₹<?php echo number_format($price, 2); ?>
                                            <?php if ($mrp > $price) : ?>
                                                <span style="color:var(--eb-muted);text-decoration:line-through;font-weight:400;margin-left:0.4rem;">₹<?php echo number_format($mrp, 2); ?></span>
                                            <?php endif; ?>
                                            <span style="color:var(--eb-muted);font-weight:400;margin-left:0.5rem;">× <?php echo $qty; ?></span>
                                        </p>
                                    </div>
                                </div>
                            <?php endfor; ?>
                        </div>
                    </section>

                    <section class="eb-card">
                        <h2 style="font-size:1.65rem;margin-bottom:1rem;">Attendee &amp; Billing Information</h2>
                        <div style="font-size:0.92rem;line-height:1.7;color:var(--eb-ink);">
                            <p style="margin:0;"><strong>Name:</strong> <?php echo htmlspecialchars((string) $profile_display_name, ENT_QUOTES, 'UTF-8'); ?></p>
                            <p style="margin:0;"><strong>Mobile:</strong> <?php echo htmlspecialchars((string) $profile_mobile, ENT_QUOTES, 'UTF-8'); ?></p>
                            <p style="margin:0;"><strong>Email:</strong> <?php echo htmlspecialchars((string) $profile_email, ENT_QUOTES, 'UTF-8'); ?></p>
                            <?php if (!empty($orderMetas['deliveryDate'])) : ?>
                                <p style="margin:0.5rem 0 0;"><strong>Date:</strong> <?php echo date('l, jS F Y', strtotime($orderMetas['deliveryDate'])); ?></p>
                            <?php endif; ?>
                            <p style="margin:0.75rem 0 0;">
                                <strong>Address:</strong><br>
                                <?php echo htmlspecialchars($address_name . ' (' . $address_mobile . '), ' . $address_house_no . ' ' . $address_area . ', ' . $city_name . ', ' . $state_name . ' - ' . $address_pin_code, ENT_QUOTES, 'UTF-8'); ?>
                            </p>
                        </div>
                    </section>
                </div>

                <aside class="eb-summary-sticky eb-card">
                    <h2 style="font-size:1.75rem;margin-bottom:1rem;">Payment Summary</h2>
                    <div>
                        <?php if ($discountAmount > 0) : ?>
                            <div class="eb-summary-row">
                                <span>Original MRP</span>
                                <span style="text-decoration:line-through;color:var(--eb-muted);">₹<?php echo number_format($totalMRP, 2); ?></span>
                            </div>
                            <div class="eb-summary-row">
                                <span>Discount</span>
                                <span style="color:var(--eb-success);font-weight:700;">-₹<?php echo number_format($discountAmount, 2); ?></span>
                            </div>
                        <?php endif; ?>
                        <div class="eb-summary-row">
                            <span>Subtotal</span>
                            <span id="subTotal">₹<?php echo number_format($subtotal, 2); ?></span>
                        </div>
                        <div class="eb-summary-row">
                            <span>Platform / Delivery Fee</span>
                            <span>₹<?php echo number_format($deliveryCharges, 2); ?></span>
                        </div>
                        <div class="eb-summary-row eb-summary-total">
                            <span>Grand Total</span>
                            <span id="grandTotalAmount" style="color:var(--eb-deep-sage);">₹<?php echo number_format($grandTotal, 2); ?></span>
                        </div>
                    </div>

                    <div style="margin-top:1.25rem;">
                        <label for="couponCode" style="display:block;font-size:0.82rem;font-weight:600;margin-bottom:0.4rem;">Apply Coupon</label>
                        <div style="display:flex;gap:0.5rem;">
                            <input type="text" id="couponCode" class="eb-input" placeholder="Enter coupon code">
                            <button type="button" class="checkCoupon eb-btn eb-btn-outline" style="padding-inline:1.1rem;">Apply</button>
                        </div>
                        <span class="couponMsg" style="display:block;font-size:0.8rem;margin-top:0.4rem;"></span>
                    </div>

                    <form class="shipping-box" style="margin-top:1.5rem;">
                        <input type="hidden" name="order" id="orderId" value="<?php echo (int) $order_id; ?>">
                        <input type="hidden" name="paymentMode" value="online">
                        <input type="hidden" name="recaptcha_token" class="recaptcha_token">
                        <a href="#" id="continueToPayment" class="eb-btn eb-btn-primary eb-btn-full">
                            Proceed to Payment
                        </a>
                    </form>
                </aside>
            </div>
        <?php else : ?>
            <div class="eb-status-card" style="margin:2rem auto;">
                <h1 style="font-size:2.1rem;margin-bottom:0.5rem;">Booking Session Expired</h1>
                <p class="eb-lead" style="margin-bottom:1.5rem;">We could not find an active pending order for this session.</p>
                <a href="/checkout/" class="eb-btn eb-btn-primary">Return to Cart</a>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php include_once 'footer.php'; ?>
