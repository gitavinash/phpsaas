<?php

$meta_robots = 'noindex, nofollow';
$meta_title = 'Booking Cart & Checkout | ' . (defined('SITE_NAME') ? SITE_NAME : 'EverBloom');
$meta_description = 'Review your workshop bookings and complete your registration.';
$ebLoadCheckoutJs = true;

$checkCartQuery = "SELECT
    c.cart_id,
    c.cart_relation_id,
    c.cart_relation_type,
    c.cart_qty,
    c.cart_price,
    l.link_url,
    COALESCE(p.product_title, e.event_title) AS product_title,
    COALESCE(p.product_image, e.event_image, e.event_thumbnail) AS product_image,
    COALESCE(NULLIF(inv.inventory_price, 0), NULLIF(CAST(c.cart_price AS DECIMAL(12,2)), 0), 0) AS inventory_price,
    COALESCE(NULLIF(inv.inventory_mrp, 0), NULLIF(inv.inventory_price, 0), NULLIF(CAST(c.cart_price AS DECIMAL(12,2)), 0), 0) AS inventory_mrp,
    e.event_start_date,
    e.event_location
FROM " . TABLE_PREFIX . "cart c
LEFT JOIN " . TABLE_PREFIX . "product p
    ON (c.cart_relation_id = p.product_id AND (c.cart_relation_type = 'product' OR c.cart_relation_type = '' OR c.cart_relation_type IS NULL))
LEFT JOIN " . TABLE_PREFIX . "event e
    ON (c.cart_relation_id = e.event_id AND c.cart_relation_type = 'event')
LEFT JOIN " . TABLE_PREFIX . "link l
    ON (l.link_relation_id = c.cart_relation_id
        AND ((c.cart_relation_type = 'event' AND l.link_type = 'event') OR ((c.cart_relation_type = 'product' OR c.cart_relation_type = '' OR c.cart_relation_type IS NULL) AND l.link_type = 'product'))
        AND l.link_site_id = " . SITE_ID . "
        AND l.link_status = 200)
LEFT JOIN " . TABLE_PREFIX . "inventory inv
    ON (inv.inventory_relation_id = c.cart_relation_id
        AND inv.inventory_site_id = " . SITE_ID . "
        AND ((c.cart_relation_type = 'event' AND inv.inventory_type = 'event') OR ((c.cart_relation_type = 'product' OR c.cart_relation_type = '' OR c.cart_relation_type IS NULL) AND inv.inventory_type = 'product')))
WHERE c.cart_session_id = '" . SESSION_ID . "'
  AND c.cart_site_id = " . SITE_ID . "
  AND (c.cart_status = 0 OR c.cart_status = 2)";

if ($checkCart = mysqli_query($connection, $checkCartQuery)) {
    if (mysqli_num_rows($checkCart) != 0) {
        include_once 'cart-items.php';
    } else {
        include_once 'continue-shopping.php';
    }
} else {
    include_once 'continue-shopping.php';
}
