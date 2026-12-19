<?php

  ########################################################################################################################
  ##                                                                                                                    ##
  ##                                       E-Commerce Applications Database Table                                       ##
  ##                                                                                                                    ##
  ########################################################################################################################

  // Cart table

  mysqli_query($connection, "CREATE TABLE IF NOT EXISTS ".TABLE_PREFIX."cart (
    cart_id bigint(20) NOT NULL,
    cart_site_id bigint(20) NOT NULL,
    cart_user_id bigint(20) NOT NULL,
    cart_relation_id bigint(20) NOT NULL,
    cart_qty int(11) NOT NULL,
    cart_status int(1) NOT NULL,
    cart_generated timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
    cart_updated timestamp NOT NULL DEFAULT current_timestamp()
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."cart
    ADD PRIMARY KEY (cart_id),
    ADD KEY cart_relation_id (cart_relation_id),
    ADD KEY cart_user_id (cart_user_id),
    ADD KEY cart_site_id (cart_site_id)");

  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."cart
    MODIFY cart_id bigint(20) NOT NULL AUTO_INCREMENT");

  // Coupon code table

  mysqli_query($connection, "CREATE TABLE IF NOT EXISTS ".TABLE_PREFIX."coupon (
    coupon_id int(11) NOT NULL,
    coupon_relation_id bigint(20) NOT NULL,
    coupon_site_id bigint(20) NOT NULL,
    coupon_code varchar(20) NOT NULL,
    coupon_discount varchar(10) NOT NULL,
    coupon_discount_type varchar(5) NOT NULL,
    coupon_min_value varchar(10) NOT NULL,
    coupon_mix_discount varchar(10) NOT NULL,
    coupon_status int(1) NOT NULL,
    coupon_owner_id bigint(20) NOT NULL,
    coupon_update_on timestamp NOT NULL DEFAULT current_timestamp()
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."coupon
    ADD PRIMARY KEY (coupon_id),
    ADD KEY coupon_relation_id (coupon_relation_id),
    ADD KEY coupon_site_id (coupon_site_id),
    ADD KEY coupon_code (coupon_code),
    ADD KEY coupon_owner_id (coupon_owner_id)");

  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."coupon
    MODIFY coupon_id int(11) NOT NULL AUTO_INCREMENT");

  /** Inventory table */

  mysqli_query($connection, "CREATE TABLE IF NOT EXISTS ".TABLE_PREFIX."inventory (
    inventory_id bigint(20) NOT NULL,
    inventory_relation_id bigint(20) NOT NULL,
    inventory_sku varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
    inventory_currency varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
    inventory_price varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
    inventory_mrp varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
    inventory_tax_status int(1) NOT NULL,
    inventory_tax_rate int(2) NOT NULL,
    inventory_in_stock int(1) NOT NULL,
    inventory_current_stock varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
    inventory_backorder int(1) NOT NULL,
    inventory_stock_notice int(2) NOT NULL,
    inventory_weight varchar(6) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
    inventory_lenght varchar(6) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
    inventory_width varchar(6) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
    inventory_height varchar(6) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
    inventory_status int(1) NOT NULL,
    inventory_update timestamp NOT NULL DEFAULT current_timestamp()
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."inventory
    ADD PRIMARY KEY (inventory_id),
    ADD KEY inventory_relation_id (inventory_relation_id),
    ADD KEY inventory_sku (inventory_sku),
    ADD KEY inventory_currency (inventory_currency),
    ADD KEY inventory_tax_status (inventory_tax_status),
    ADD KEY inventory_in_stock (inventory_in_stock),
    ADD KEY inventory_current_stock (inventory_current_stock),
    ADD KEY inventory_backorder (inventory_backorder),
    ADD KEY inventory_stock_notice (inventory_stock_notice),
    ADD KEY inventory_status (inventory_status)");

  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."inventory
    MODIFY inventory_id bigint(20) NOT NULL AUTO_INCREMENT");

  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."inventory
    CHANGE inventory_price inventory_price VARCHAR(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '0'");

  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."inventory
    CHANGE inventory_mrp inventory_mrp VARCHAR(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '0'");

  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."inventory
    ADD inventory_type VARCHAR(10) NOT NULL DEFAULT 'product' AFTER inventory_height");
    
  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."inventory
    ADD inventory_sell_online INT(1) NOT NULL DEFAULT '1' AFTER inventory_update, ADD INDEX (inventory_sell_online)");

  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."inventory
    ADD inventory_variation VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL AFTER inventory_sell_online");

  /** Variant groups store every linked product: widen to LONGTEXT (guarded, see migrate-inventory-variation-longtext.php) */

  $inventoryVariationColumn = mysqli_query($connection, "SHOW COLUMNS FROM ".TABLE_PREFIX."inventory LIKE 'inventory_variation'");
  $inventoryVariationInfo = $inventoryVariationColumn ? mysqli_fetch_assoc($inventoryVariationColumn) : null;
  if ($inventoryVariationInfo && stripos((string)$inventoryVariationInfo['Type'], 'varchar') === 0) {
    mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."inventory
      MODIFY inventory_variation LONGTEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL");
  }
  
  /** Order Table */

  mysqli_query($connection, "CREATE TABLE IF NOT EXISTS ".TABLE_PREFIX."order (
    order_id bigint(20) NOT NULL,
    order_site_id bigint(20) NOT NULL,
    order_user_id bigint(20) NOT NULL,
    order_cart_id bigint(20) NOT NULL,
    order_address_id bigint(20) NOT NULL,
    order_product_id varchar(255) NOT NULL,
    order_product_qty varchar(255) NOT NULL,
    order_product_price varchar(255) NOT NULL,
    order_currency varchar(4) NOT NULL DEFAULT 'INR',
    order_total_price varchar(10) NOT NULL,
    order_status int(1) NOT NULL,
    order_payment_mode varchar(10) NOT NULL,
    order_generate timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
    order_update timestamp NOT NULL DEFAULT current_timestamp()
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
  
  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."order
    ADD PRIMARY KEY (order_id),
    ADD KEY order_site_id (order_site_id),
    ADD KEY order_user_id (order_user_id),
    ADD KEY order_cart_id (order_cart_id),
    ADD KEY order_address_id (order_address_id)");

  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."order
    MODIFY order_id bigint(20) NOT NULL AUTO_INCREMENT");

  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."order
    ADD order_gift INT(1) NOT NULL DEFAULT '0' AFTER order_coupon");
    
  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."order
    ADD INDEX order_gift (order_gift)");

  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."order
    ADD order_msg longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL AFTER order_gift");

  // Order meta table

  mysqli_query($connection, "CREATE TABLE IF NOT EXISTS ".TABLE_PREFIX."order_meta (
    order_meta_id bigint(20) NOT NULL,
    order_relation_id bigint(20) NOT NULL,
    order_meta_key varchar(255) NOT NULL,
    order_meta_value longtext NOT NULL,
    order_meta_status int(1) NOT NULL,
    order_meta_update timestamp NOT NULL DEFAULT current_timestamp()
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
  
  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."order_meta
    ADD PRIMARY KEY (order_meta_id),
    ADD KEY order_relation_id (order_relation_id)");


  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."order_meta
    MODIFY order_meta_id bigint(20) NOT NULL AUTO_INCREMENT");

  /** Product table */

  mysqli_query($connection, "CREATE TABLE IF NOT EXISTS ".TABLE_PREFIX."product (
    product_id bigint(20) NOT NULL,
    product_parent_id bigint(20) NOT NULL,
    product_image varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
    product_thumbnail varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
    product_gallery longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
    product_title varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
    product_description longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
    product_highlight longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
    product_category bigint(20) NOT NULL,
    product_owner_id bigint(20) NOT NULL,
    product_status int(1) NOT NULL,
    product_type varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'product',
    product_time timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."product
    ADD PRIMARY KEY (product_id),
    ADD KEY product_category (product_category),
    ADD KEY product_type (product_type),
    ADD KEY product_parent_id (product_parent_id),
    ADD KEY product_owner_id (product_owner_id),
    ADD KEY product_time (product_time)");

  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."product
    MODIFY product_id bigint(20) NOT NULL AUTO_INCREMENT");

  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."product
  ADD KEY product_status (product_status)");

  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."product
    ADD product_review INT(1) NOT NULL AFTER product_category");

  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."product
    ADD INDEX(product_title)");

  /** Service table */

  mysqli_query($connection, "CREATE TABLE IF NOT EXISTS ".TABLE_PREFIX."service (
    service_id bigint(20) NOT NULL,
    service_parent_id bigint(20) NOT NULL,
    service_image varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
    service_thumbnail varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
    service_gallery longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
    service_title varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
    service_description longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
    service_highlight longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
    service_category bigint(20) NOT NULL,
    service_review int(1) NOT NULL,
    service_owner_id bigint(20) NOT NULL,
    service_status int(1) NOT NULL,
    service_type varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'service',
    service_time timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."service
    ADD PRIMARY KEY (service_id),
    ADD KEY service_category (service_category),
    ADD KEY service_type (service_type),
    ADD KEY service_parent_id (service_parent_id),
    ADD KEY service_owner_id (service_owner_id),
    ADD KEY service_time (service_time),
    ADD KEY service_status (service_status)");

  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."service
    MODIFY service_id bigint(20) NOT NULL AUTO_INCREMENT");

  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."service
    ADD INDEX(service_title)");

  /** Transaction Table */

  mysqli_query($connection, "CREATE TABLE IF NOT EXISTS ".TABLE_PREFIX."transaction (
    transaction_id bigint(11) NOT NULL,
    transaction_site_id bigint(20) NOT NULL,
    transaction_user_id bigint(20) NOT NULL,
    transaction_order_id varchar(100) NOT NULL,
    transaction_method varchar(10) NOT NULL,
    transaction_gateway varchar(10) NOT NULL,
    transaction_reference_id varchar(100) NOT NULL,
    transaction_payment_id varchar(100) NOT NULL,
    transaction_payment_mode varchar(10) NOT NULL,
    transaction_currency varchar(4) NOT NULL,
    transaction_amount varchar(10) NOT NULL,
    transaction_type varchar(100) NOT NULL,
    transaction_status int(1) NOT NULL
  ) ENGINE=InnoDB DEFAULT CHARSET=latin1");

  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."transaction
    ADD PRIMARY KEY (transaction_id),
    ADD KEY transaction_order_id (transaction_order_id),
    ADD KEY transaction_method (transaction_method),
    ADD KEY transaction_site_id (transaction_site_id),
    ADD KEY transaction_user_id (transaction_user_id),
    ADD KEY transaction_reference_id (transaction_reference_id),
    ADD KEY transaction_payment_id (transaction_payment_id),
    ADD KEY transaction_payment_mode (transaction_payment_mode),
    ADD KEY transaction_type (transaction_type),
    ADD KEY transaction_gateway (transaction_gateway)");

  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."transaction
    MODIFY transaction_id bigint(11) NOT NULL AUTO_INCREMENT");
  
  
  ########################################################################################################################
  ##                                                                                                                    ##
  ##                                    Update E-Commerce Applications Database Table                                    ##
  ##                                                                                                                    ##
  ########################################################################################################################  

  /** Update cart table */

  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."cart
    ADD cart_price VARCHAR(10) NOT NULL AFTER cart_qty");

  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."cart
    ADD cart_currency VARCHAR(5) NOT NULL DEFAULT 'INR' AFTER cart_qty");

  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."cart ADD cart_session_id VARCHAR(255) NOT NULL AFTER cart_id");

  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."cart
    ADD INDEX cart_session_id (cart_session_id)");

  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."cart
    CHANGE cart_product_id cart_relation_id BIGINT(20) NOT NULL");

  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."cart
    ADD INDEX cart_relation_id (cart_relation_id)");

  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."cart
    CHANGE cart_product_qty cart_qty BIGINT(20) NOT NULL");

  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."cart
    ADD cart_relation_type VARCHAR(10) NOT NULL AFTER cart_relation_id");

  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."cart
    ADD INDEX cart_relation_type (cart_relation_type)");

  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."cart
    ADD cart_currency_symbol VARCHAR(1) NOT NULL DEFAULT '₹' AFTER cart_currency");

  // Update coupon table

  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."coupon
    DROP coupon_relation_id");

  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."coupon
    CHANGE coupon_mix_discount coupon_max_discount VARCHAR(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL");

  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."coupon
    ADD coupon_limit BIGINT(10) NOT NULL AFTER coupon_max_discount");

  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."coupon
    ADD coupon_used BIGINT(10) NOT NULL AFTER coupon_limit");

  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."coupon
    ADD coupon_expire DATE NOT NULL AFTER coupon_status");

  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."coupon
    CHANGE coupon_update_on coupon_update_on TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER coupon_expire");

  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."coupon
    ADD coupon_payment_mode VARCHAR(10) NOT NULL AFTER coupon_discount_type");

  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."coupon
    ADD coupon_title DATE NOT NULL AFTER coupon_site_id");

  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."coupon
    ADD coupon_description DATE NOT NULL AFTER coupon_title");

  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."coupon
    CHANGE coupon_title coupon_title VARCHAR(255) NOT NULL");

  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."coupon
    CHANGE coupon_description coupon_description LONGTEXT NOT NULL");

  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."coupon
    CHANGE coupon_discount coupon_discount VARCHAR(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT '0'");

  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."coupon
    CHANGE coupon_min_value coupon_min_value VARCHAR(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT '0'");

  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."coupon
    CHANGE coupon_max_discount coupon_max_discount VARCHAR(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT '0'");

  /** Update inventory table */

  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."inventory
    ADD inventory_site_id BIGINT NOT NULL AFTER inventory_relation_id");

  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."inventory
    ADD INDEX inventory_site_id (inventory_site_id)");

  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."inventory
    ADD inventory_currency_symbol VARCHAR(1) NOT NULL DEFAULT '₹' AFTER inventory_currency");

  /** Update Transaction Table */

  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."transaction
    ADD transaction_time TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER transaction_status");

  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."transaction
    ADD transaction_coupon VARCHAR(20) NOT NULL AFTER transaction_amount");

  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."transaction
    ADD transaction_coupon_amount VARCHAR(20) NOT NULL AFTER transaction_coupon");

  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."transaction
    ADD INDEX transaction_coupon (transaction_coupon)");
  
  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."transaction
    ADD transaction_cart_id VARCHAR(100) NOT NULL AFTER transaction_order_id");
  
  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."transaction
    ADD INDEX transaction_cart_id (transaction_cart_id)");

  /** Update order table */

  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."order
    ADD order_coupon VARCHAR(20) NOT NULL AFTER order_total_price");

  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."order
    CHANGE order_cart_id order_cart_session_id BIGINT(20) NOT NULL");

  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."order
    CHANGE order_cart_session_id order_cart_session_id VARCHAR(255) NOT NULL");

  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."order
    ADD order_delivery_charges VARCHAR(3) NOT NULL AFTER order_currency");

  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."order
    CHANGE order_generate order_generate TIMESTAMP NULL DEFAULT NULL");

  /** Update order meta */

  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."order_meta
    ADD order_site_id BIGINT NOT NULL AFTER order_relation_id");

  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."order_meta
    ADD INDEX order_site_id (order_site_id)");

  /** Update product table */

  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."product
    ADD product_site_id BIGINT NOT NULL AFTER product_parent_id");

  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."product
    ADD INDEX product_site_id (product_site_id)");

  /** Update service table */

  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."service
    ADD service_site_id BIGINT NOT NULL AFTER service_parent_id");

  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."service
    ADD INDEX service_site_id (service_site_id)");

  /** Create product meta table */

  mysqli_query($connection, "CREATE TABLE IF NOT EXISTS ".TABLE_PREFIX."product_meta (
    product_meta_id bigint(20) NOT NULL,
    product_meta_relation_id bigint(20) NOT NULL,
    product_meta_site_id bigint(20) NOT NULL,
    product_meta_name varchar(255) NOT NULL,
    product_meta_value longtext NOT NULL,
    product_meta_status int(1) NOT NULL,
    product_meta_update timestamp NOT NULL DEFAULT current_timestamp()
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."product_meta
    ADD PRIMARY KEY (product_meta_id),
    ADD KEY product_meta_id (product_meta_relation_id),
    ADD KEY product_meta_site_id (product_meta_site_id)");

  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."product_meta
    MODIFY product_meta_id bigint(20) NOT NULL AUTO_INCREMENT");

  /** Update product meta table */

  mysqli_query($connection, "ALTER TABLE ".TABLE_PREFIX."product_meta
    CHANGE product_meta_name product_meta_key VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL");