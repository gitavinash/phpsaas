<?php

$draftProductId = (int)$link_relation_id;
$draftLinkId = (int)$link_id;
$draftSiteId = (int)SITE_ID;
$draftAppSiteId = (int)APP_SITE_ID;

if ($productData = mysqli_query($connection, "SELECT * FROM " . TABLE_PREFIX . "product INNER JOIN " . TABLE_PREFIX . "inventory ON inventory_relation_id=product_id AND inventory_site_id={$draftSiteId} INNER JOIN " . TABLE_PREFIX . "meta ON meta_relation_id={$draftLinkId} AND meta_site_id={$draftSiteId} INNER JOIN " . TABLE_PREFIX . "category ON category_id=product_category INNER JOIN " . TABLE_PREFIX . "user ON product_owner_id=user_id INNER JOIN " . TABLE_PREFIX . "profile ON profile_user_id=user_id WHERE product_id={$draftProductId} AND product_site_id={$draftSiteId} AND meta_type='product' AND inventory_type='product' LIMIT 1")) {

    if (mysqli_num_rows($productData) !== 0) {

        extract(mysqli_fetch_assoc($productData));

        $draftCategoryId = (int)$product_category;
        if ($checkBrand = mysqli_query($connection, "SELECT category_title as brandName, link_url as brandURL FROM " . TABLE_PREFIX . "category INNER JOIN " . TABLE_PREFIX . "link ON link_relation_id=category_id WHERE link_status=200 AND link_site_id={$draftAppSiteId} AND link_type='category' AND category_id={$draftCategoryId} AND category_site_id={$draftAppSiteId} LIMIT 1")) {
            if (mysqli_num_rows($checkBrand) !== 0) {
                extract(mysqli_fetch_assoc($checkBrand));
            }
        }

        // Never write draft previews to CACHE_FILE so unauthenticated visitors cannot see them.
        if (!headers_sent()) {
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            header('Pragma: no-cache');
            header('X-Robots-Tag: noindex, nofollow');
        }

        $categoryTemplate = USER_PATH . str_replace(' ', '-', strtolower((string)$category_title)) . '-product.php';

        if (file_exists($categoryTemplate)) {
            require_once $categoryTemplate;
        } else {
            $productTypeTemplate = USER_PATH . $product_type . '-product.php';

            if (file_exists($productTypeTemplate)) {
                require_once $productTypeTemplate;
            } else {
                $defaultProductTemplatePath = USER_PATH . 'product.php';

                if (file_exists($defaultProductTemplatePath)) {
                    require_once $defaultProductTemplatePath;
                } else {
                    http_response_code(404);
                    echo '<h1>Unable to find the template path</h1>';
                }
            }
        }
    } else {
        http_response_code(404);
        include_once ERROR_404;
    }
}
