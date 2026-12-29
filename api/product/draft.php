<?php

require_once LOGIN_CHECK;
require_once FUNCTIONS . 'duplicate.php';
require_once FUNCTIONS . 'productVariant.php';
require_once FUNCTIONS . 'productAddon.php';

function draft($connection, $data)
{
    extract($data);

    $title = isset($title) ? trim((string)$title) : '';
    if ($title === '') {
        echo json_encode(array(
            'status' => 'warning',
            'msg' => 'Please enter product name',
            'redirect' => '',
        ), TRUE);
        return;
    }

    if (!isset($category) || trim((string)$category) === '') {
        echo json_encode(array(
            'status' => 'warning',
            'msg' => 'Please select product category',
            'redirect' => '',
        ), TRUE);
        return;
    }

    if (isset($id) && trim((string)$id) !== '') {
        require_once API_MODULES . 'product/update.php';
        updateProductWorkflow($connection, $data, 'draft');
        return;
    }

    $siteId = (int)SITE_ID;
    $userId = defined('USER_ID') ? (int)USER_ID : 0;

    $image = array();
    $thumbnailImage = '';
    $images = array();
    $gallery = '';
    require_once MODULES . 'imageUploader.php';

    $resolvedImages = iswResolveDuplicateImages(
        $connection,
        $data,
        (isset($image) && is_array($image)) ? $image : array(),
        isset($thumbnailImage) ? (string)$thumbnailImage : ''
    );
    $featureImage = $resolvedImages['featureImage'];
    $thumbnailImage = $resolvedImages['thumbnailImage'];
    $facebookImage = $resolvedImages['facebookImage'];
    $twitterImage = $resolvedImages['twitterImage'];

    $description = isset($description) ? $description : '';
    $highlight = isset($highlight) ? (string)$highlight : '';
    $postType = (isset($postType) && $postType !== '') ? (string)$postType : (string)($type ?? 'product');
    $currentStock = iswNormalizeInt($currentStock ?? 0);
    $featurePost = iswNormalizeFlag($featurePost ?? 0);
    $in_stock = iswNormalizeFlag($in_stock ?? 0);
    $backorder = iswNormalizeFlag($backorder ?? 0);
    $taxStatus = iswNormalizeInt($taxStatus ?? 0);
    $taxRate = iswNormalizeInt($taxRate ?? 0);
    $sku = isset($sku) ? (string)$sku : '';
    $stock_warning = isset($stock_warning) ? (string)$stock_warning : '';
    $weight = isset($weight) ? (string)$weight : '';
    $lenght = isset($lenght) ? (string)$lenght : '';
    $width = isset($width) ? (string)$width : '';
    $height = isset($height) ? (string)$height : '';

    if (isset($_FILES['gallery'])) {
        require_once MODULES . 'galleryUploader.php';
    }

    $gallery = iswMergeDuplicateGallery(
        $connection,
        'product',
        $_POST,
        (isset($images) && is_array($images)) ? $images : array(),
        SITE_ID,
        false
    );
    $gallery = mysqli_real_escape_string($connection, $gallery);

    // Product Variation (saved locally on this draft only; no sync to other products)
    $productVariation = '';
    $rawSalePrice = iswNormalizeDecimal($salePrice ?? 0);
    $rawMrp = iswNormalizeDecimal($mrp ?? 0);
    $mrp = ((float)$rawMrp == 0.0) ? $rawSalePrice : $rawMrp;
    $salePrice = ((float)$rawSalePrice == 0.0) ? $mrp : $rawSalePrice;

    if (isset($_POST['similarProducts']) && is_array($_POST['similarProducts']) && count($_POST['similarProducts']) > 0) {
        $similarSplit = array();
        for ($i = 0; $i < sizeof($_POST['similarProducts']); $i++) {
            $similarSplit[] = explode('&&', (string)$_POST['similarProducts'][$i]);
        }
        $productVariation = json_encode($similarSplit, TRUE);
    }
    $productVariation = mysqli_real_escape_string($connection, base64_encode((string)$productVariation));

    // Product add-ons (saved locally on this draft only; no bulk apply or default overwrite)
    $productAddons = '';
    if (isset($_POST['addOnProducts']) && is_array($_POST['addOnProducts']) && count($_POST['addOnProducts']) > 0) {
        $addonSplit = array();
        for ($i = 0; $i < sizeof($_POST['addOnProducts']); $i++) {
            $addonSplit[] = explode('&&', (string)$_POST['addOnProducts'][$i]);
        }
        $productAddons = json_encode($addonSplit, TRUE);
    }
    $productAddons = mysqli_real_escape_string($connection, base64_encode((string)$productAddons));

    // Category
    $categoryParts = explode('_', (string)$category);
    $categoryId = (int)($categoryParts[0] ?? 0);
    $categoryURL = (string)($categoryParts[1] ?? '/');
    if ($categoryId <= 0) {
        echo json_encode(array(
            'status' => 'warning',
            'msg' => 'Please select product category',
            'redirect' => '',
        ), TRUE);
        return;
    }

    // Product page URL
    $slugClean = trim((string)preg_replace('~[^\p{M}\w-]+~u', '-', trim((string)($url ?? ''), '/')), '-');
    if ($slugClean === '') {
        $slugClean = trim((string)preg_replace('~[^\p{M}\w-]+~u', '-', $title), '-');
    }
    $url = strtolower('/product' . $categoryURL . $slugClean) . '/';

    // SEO & social meta
    $meta_title = isset($meta_title) ? $meta_title : '';
    $meta_desc = isset($meta_desc) ? $meta_desc : '';
    $meta_key = isset($meta_key) ? $meta_key : '';
    $canonical = isset($canonical) ? $canonical : '';
    $robots = isset($robots) ? $robots : 'index, follow';
    $fb_title = isset($fb_title) ? $fb_title : '';
    $fb_desc = ((!isset($fb_desc) || $fb_desc === '') ? $meta_desc : $fb_desc);
    $tw_title = isset($tw_title) ? $tw_title : '';
    $tw_desc = ((!isset($tw_desc) || $tw_desc === '') ? $meta_desc : $tw_desc);
    $sell_online = (isset($sell_online) && (string)$sell_online === '0') ? 0 : 1;
    $brand = iswNormalizeInt($brand ?? 0);

    $checkURL = mysqli_query($connection, "SELECT link_relation_id FROM " . TABLE_PREFIX . "link WHERE link_url='{$url}' AND link_site_id={$siteId} AND link_status!=301");
    if (!$checkURL) {
        echo json_encode(array(
            'status' => 'error',
            'msg' => 'Technical error',
            'redirect' => '',
        ), TRUE);
        return;
    }

    if (mysqli_num_rows($checkURL) !== 0) {
        echo json_encode(array(
            'status' => 'warning',
            'msg' => 'Permalink value is not unique',
            'redirect' => '',
        ), TRUE);
        return;
    }

    require_once EDITOR_CONTENT_FILTER;

    mysqli_query($connection, "START TRANSACTION");

    $addNewProduct = mysqli_query($connection, "INSERT INTO " . TABLE_PREFIX . "product(product_site_id, product_brand_id, product_image, product_thumbnail, product_gallery, product_title, product_description, product_highlight, product_category, product_owner_id, product_status, product_type) VALUES({$siteId}, '{$brand}', '{$featureImage}', '{$thumbnailImage}', '{$gallery}', '{$title}', '{$description}', '{$highlight}', '{$categoryId}', {$userId}, '0', 'product')");
    $productID = (int)mysqli_insert_id($connection);

    $addNewLink = mysqli_query($connection, "INSERT INTO " . TABLE_PREFIX . "link(link_url, link_relation_id, link_status, link_type, link_is_featured, link_owner_id, link_site_id, link_creation, link_published) VALUES('{$url}', '{$productID}', '206', 'product', '{$featurePost}', {$userId}, {$siteId}, NOW(), NOW())");
    $linkID = (int)mysqli_insert_id($connection);

    $addNewInventory = mysqli_query($connection, "INSERT INTO " . TABLE_PREFIX . "inventory(inventory_relation_id, inventory_site_id, inventory_sku, inventory_currency, inventory_price, inventory_mrp, inventory_tax_status, inventory_tax_rate, inventory_in_stock, inventory_current_stock, inventory_backorder, inventory_stock_notice, inventory_weight, inventory_lenght, inventory_width, inventory_height, inventory_status, inventory_update, inventory_sell_online, inventory_variation, inventory_addons) VALUES ('{$productID}', {$siteId}, '{$sku}', 'INR', '{$salePrice}', '{$mrp}', '{$taxStatus}', '{$taxRate}', '{$in_stock}', '{$currentStock}', '{$backorder}', '{$stock_warning}', '{$weight}', '{$lenght}', '{$width}', '{$height}', '1', current_timestamp(), '{$sell_online}', '{$productVariation}', '{$productAddons}')");

    $addNewMeta = mysqli_query($connection, "INSERT INTO " . TABLE_PREFIX . "meta(meta_relation_id, meta_site_id, meta_title, meta_type, meta_description, meta_keyword, meta_canonical, meta_robots, fb_img, fb_title, fb_desc, tw_img, tw_title, tw_desc) VALUES('{$linkID}', {$siteId}, '{$meta_title}', 'product', '{$meta_desc}', '{$meta_key}', '{$canonical}', '{$robots}', '{$facebookImage}', '{$fb_title}', '{$fb_desc}', '{$twitterImage}', '{$tw_title}', '{$tw_desc}')");

    // Insert tags
    $addNewTags = TRUE;
    $tagsStr = isset($tags) ? trim((string)$tags) : '';
    if ($tagsStr !== '') {
        $tagsArr = explode(',', $tagsStr);
        $safePostType = mysqli_real_escape_string($connection, $postType);
        for ($i = 0; $i < sizeof($tagsArr); $i++) {
            $tagsName = strtolower(preg_replace('~[^\p{M}\s\w,-]+~u', '', trim($tagsArr[$i])));
            if ($tagsName !== '') {
                $safeTagName = mysqli_real_escape_string($connection, $tagsName);
                $tagInserted = mysqli_query($connection, "INSERT INTO " . TABLE_PREFIX . "tag(tag_title, tag_relation_id, tag_owner_id, tag_site_id, tag_type) VALUES('{$safeTagName}', '{$productID}', {$userId}, {$siteId}, '{$safePostType}')");
                if (!$tagInserted) {
                    $addNewTags = FALSE;
                }
            }
        }
    }

    // Insert product meta (skip variant_labels; handled locally below)
    $addProductMeta = TRUE;
    if (isset($_POST['productMeta']) && is_array($_POST['productMeta'])) {
        foreach ($_POST['productMeta'] as $product_meta_key => $product_meta_value) {
            if ((string)$product_meta_key === 'variant_labels') {
                continue;
            }
            $safeMetaKey = mysqli_real_escape_string($connection, (string)$product_meta_key);
            $safeMetaVal = mysqli_real_escape_string($connection, (string)$product_meta_value);
            $metaInserted = mysqli_query($connection, "INSERT INTO " . TABLE_PREFIX . "product_meta(product_meta_relation_id, product_meta_site_id, product_meta_key, product_meta_value, product_meta_status) VALUES('{$productID}', {$siteId}, '{$safeMetaKey}', '{$safeMetaVal}', 1)");
            if (!$metaInserted) {
                $addProductMeta = FALSE;
            }
        }
    }

    // Save draft's own variant labels locally without syncing to other products
    $draftVariantLabelsJson = iswBuildVariantLabelsJson(
        $_POST['variantLabels'] ?? '',
        iswVariantSelectedIds($_POST['similarProducts'] ?? array())
    );
    $addVariantLabels = iswVariantUpsertLabels($connection, $productID, $draftVariantLabelsJson);

    if ($addNewProduct && $addNewLink && $addNewInventory && $addNewMeta && $addNewTags && $addProductMeta && $addVariantLabels) {
        mysqli_query($connection, "COMMIT");
        echo json_encode(array(
            'status' => 200,
            'msg' => 'Product draft saved successfully.',
            'redirect' => '/dashboard/product/?type=edit&editor=true&id=' . base64_encode((string)$productID),
        ), TRUE);
        return;
    }

    mysqli_query($connection, "ROLLBACK");
    echo json_encode(array(
        'status' => 'error',
        'msg' => 'Something went wrong while saving product draft',
        'redirect' => '',
    ), TRUE);
}
