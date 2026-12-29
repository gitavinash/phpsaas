<?php

require_once LOGIN_CHECK;
require_once FUNCTIONS . 'productVariant.php';
require_once FUNCTIONS . 'productAddon.php';

function update($connection, $data)
{
    updateProductWorkflow($connection, $data, 'publish');
}

function updateProductWorkflow($connection, $data, $workflow = 'publish')
{
    $workflow = ($workflow === 'draft') ? 'draft' : 'publish';
    $siteId = (int)SITE_ID;
    $userId = defined('USER_ID') ? (int)USER_ID : 0;

    extract($data);

    $productId = isset($id) ? (int)$id : 0;
    $title = isset($title) ? trim((string)$title) : '';

    if ($title != '') {

        if (isset($category) && trim((string)$category) !== '') {

            if ($checkProduct = mysqli_query($connection, "SELECT link_id, meta_relation_id as oldLinkID, product_gallery, product_status as existing_product_status, link_status as existing_link_status FROM " . TABLE_PREFIX . "product INNER JOIN " . TABLE_PREFIX . "link ON link_relation_id=product_id INNER JOIN " . TABLE_PREFIX . "meta ON meta_relation_id=link_id WHERE link_url='{$oldURL}' AND link_type='product' AND link_status!=301 AND meta_type='product' AND product_id={$productId} AND product_site_id={$siteId} AND link_site_id={$siteId} LIMIT 1")) {

                if (mysqli_num_rows($checkProduct) != 0) {

                    extract(mysqli_fetch_assoc($checkProduct));

                    $isDraftProduct = ((int)$existing_product_status === 0 || (string)$existing_link_status === '206');

                    if ($workflow === 'draft' && !$isDraftProduct) {
                        echo json_encode(array(
                            'status' => 'warning',
                            'msg' => 'Published products cannot be reverted to draft',
                            'redirect' => '',
                        ), TRUE);
                        return;
                    }

                    $oldFeatureImage = isset($oldFeatureImage) ? (string)$oldFeatureImage : '';
                    $oldFacebookImage = isset($oldFacebookImage) ? (string)$oldFacebookImage : '';
                    $oldTwitterImage = isset($oldTwitterImage) ? (string)$oldTwitterImage : '';

                    require_once MODULES . 'imageUploader.php';

                    if (isset($image)) {

                        // Extract the single upload image string to variables

                        $featureImage = (isset($featureImage) && $featureImage !== '') ? (string)$featureImage : $oldFeatureImage;
                        $thumbnailImage = (((isset($thumbnailImage)) ? $featureImage : $featureImage));
                        $facebookImage = (((isset($facebookImage)) ? $facebookImage : $oldFacebookImage));
                        $twitterImage = (((isset($twitterImage)) ? $twitterImage : $oldTwitterImage));
                    } else {

                        $featureImage = $oldFeatureImage;
                        $thumbnailImage = (((isset($thumbnailImage)) ? $featureImage : $oldFeatureImage));
                        $facebookImage = (((isset($facebookImage)) ? $facebookImage : $oldFacebookImage));
                        $twitterImage = (((isset($twitterImage)) ? $twitterImage : $oldTwitterImage));
                    }

                    if ($workflow === 'publish' && $isDraftProduct && trim((string)$featureImage) === '') {
                        echo json_encode(array(
                            'status' => 'warning',
                            'msg' => 'Please select product feature image.',
                            'redirect' => '',
                        ), TRUE);
                        return;
                    }

                    $targetProductStatus = ($workflow === 'draft') ? 0 : 1;
                    $targetLinkStatus = ($workflow === 'draft') ? 206 : 200;

                    $in_stock = ((isset($in_stock)) ? 1 : 0);
                    $backorder = ((isset($backorder)) ? 1 : 0);
                    $featurePost = ((isset($featurePost) && (string)$featurePost === '1') ? 1 : 0);
                    $postType = ((isset($postType) && $postType !== '') ? $postType : ($type ?? 'product'));
                    $currentStock = ((isset($currentStock)) ? $currentStock : 0);
                    $sell_online = ((isset($sell_online)) ? $sell_online : 1);
                    $highlight = isset($highlight) ? $highlight : '';
                    $description = isset($description) ? $description : '';
                    $meta_title = isset($meta_title) ? $meta_title : '';
                    $meta_desc = isset($meta_desc) ? $meta_desc : '';
                    $meta_key = isset($meta_key) ? $meta_key : '';
                    $canonical = isset($canonical) ? $canonical : '';
                    $fb_title = isset($fb_title) ? $fb_title : '';
                    $tw_title = isset($tw_title) ? $tw_title : '';
                    $tags = isset($tags) ? (string)$tags : '';

                    if (isset($_FILES['gallery'])) {

                        require_once MODULES . 'galleryUploader.php';

                        if ($gallery != '') {

                            $isGalleryUpdate = TRUE;
                        }
                    }

                    $oldGallery = json_decode($product_gallery, TRUE);

                    // Match old gallery db from from value
                    $newProductGallery = array();

                    if (isset($_POST['oldGallery'])) {

                        for ($i = 0; $i < sizeof($_POST['oldGallery']); $i++) {

                            $j = $_POST['oldGallery'][$i] - 1;

                            $newProductGallery[] = $oldGallery[$j];
                        }
                    }

                    /** Update old gallery */

                    if (isset($isGalleryUpdate)) {

                        $newProductGallery = array_merge($newProductGallery, $images);
                    }

                    $newProductGallery = json_encode($newProductGallery, TRUE);

                    // Product Variation

                    $productVariation = '';

                    if (isset($_POST['similarProducts'])) {

                        for ($i = 0; $i < sizeof($_POST['similarProducts']); $i++) {

                            $splitString[] = explode('&&', $_POST['similarProducts'][$i]);
                        }

                        $productVariation = json_encode($splitString, TRUE);
                    }

                    $productVariation = base64_encode($productVariation);

                    // Product Add-ons

                    $productAddons = '';
                    $splitString = array();

                    if (isset($_POST['addOnProducts'])) {

                        for ($i = 0; $i < sizeof($_POST['addOnProducts']); $i++) {
                            $splitString[] = explode('&&', $_POST['addOnProducts'][$i]);
                        }

                        $productAddons = json_encode($splitString, TRUE);
                    }

                    $productAddons = base64_encode($productAddons);

                    /** Category */

                    $category = explode('_', $category);
                    $categoryURL = $category[1];
                    $category = $category[0];

                    /** product page url */

                    $url = strtolower('/product' . $categoryURL . preg_replace('~[^\p{M}\w-]+~u', '-', $url)) . '/';

                    /* define facebook and twitter meta desciption */

                    $fb_desc = (($fb_desc == '') ? $meta_desc : $fb_desc);
                    $tw_desc = (($tw_desc == '') ? $meta_desc : $tw_desc);

                    $brand = ((isset($brand)) ? $brand : 0);

                    /** Variant ids before this save (to unlink removed variants) */

                    $variantPreviousIds = array();
                    if ($previousVariation = mysqli_query($connection, "SELECT inventory_variation FROM " . TABLE_PREFIX . "inventory INNER JOIN " . TABLE_PREFIX . "product ON product_id = inventory_relation_id WHERE inventory_relation_id=" . (int)$id . " AND product_site_id=" . (int)SITE_ID . " LIMIT 1")) {
                        if ($previousVariationRow = mysqli_fetch_assoc($previousVariation)) {
                            $variantPreviousIds = iswVariantEntryIds($previousVariationRow['inventory_variation']);
                        }
                    }

                    /** Start updating in products */

                    mysqli_query($connection, "START TRANSACTION");

                    if ($oldURL != $url) {

                        if ($checkURL = mysqli_query($connection, "SELECT link_url FROM " . TABLE_PREFIX . "link WHERE link_url='{$url}' AND link_type='product' AND link_site_id={$siteId} AND link_status!=301")) {

                            if (mysqli_num_rows($checkURL) == 0) {

                                /** Add 301 redirect */

                                $addRedirect = mysqli_query($connection, "UPDATE " . TABLE_PREFIX . "link SET link_status=301 WHERE link_url='{$oldURL}' AND link_type='product' AND link_relation_id={$productId} AND link_site_id={$siteId}");

                                /** Add new active url of the post */

                                $updateLink = mysqli_query($connection, "INSERT INTO " . TABLE_PREFIX . "link(link_url, link_relation_id, link_status, link_type, link_owner_id, link_site_id, link_creation, link_published, link_is_featured) VALUES('{$url}', {$productId}, {$targetLinkStatus}, '{$postType}', {$userId}, {$siteId}, NOW(), NOW(), '{$featurePost}')");
                                $link_id = mysqli_insert_id($connection);
                            } else {

                                $addRedirect = FALSE;
                                $updateLink = FALSE;
                                $status = 'warning';
                                $msg = "Please change post url. Because its already in used";
                            }
                        } else {
                            $addRedirect = FALSE;
                            $updateLink = FALSE;
                        }
                    } else {

                        $addRedirect = TRUE;

                        if ($workflow === 'draft') {

                            $updateLink = mysqli_query($connection, "UPDATE " . TABLE_PREFIX . "link SET link_status=206, link_modified=NOW(), link_is_featured='{$featurePost}' WHERE link_relation_id={$productId} AND link_type='{$postType}' AND link_url='{$oldURL}' AND link_site_id={$siteId}");
                        } elseif ($isDraftProduct || (int)($postStatus ?? 0) === 0) {

                            $updateLink = mysqli_query($connection, "UPDATE " . TABLE_PREFIX . "link SET link_status=200, link_published=NOW(), link_modified=NOW(), link_is_featured='{$featurePost}' WHERE link_relation_id={$productId} AND link_type='{$postType}' AND link_url='{$oldURL}' AND link_site_id={$siteId}");
                        } else {

                            $updateLink = mysqli_query($connection, "UPDATE " . TABLE_PREFIX . "link SET link_status=200, link_is_featured='{$featurePost}' WHERE link_relation_id={$productId} AND link_type='{$postType}' AND link_url='{$oldURL}' AND link_site_id={$siteId}");
                        }
                    }

                    $updateProduct = mysqli_query($connection, "UPDATE " . TABLE_PREFIX . "product SET product_brand_id = '{$brand}', product_image='{$featureImage}', product_thumbnail='{$thumbnailImage}', product_gallery='{$newProductGallery}', product_title='{$title}', product_description='{$description}', product_highlight='{$highlight}', product_category='{$category}', product_owner_id={$userId}, product_status={$targetProductStatus}, product_type='{$postType}' WHERE product_id={$productId} AND product_site_id={$siteId}");

                    $updateInventtory = mysqli_query($connection, "UPDATE " . TABLE_PREFIX . "inventory SET inventory_sku='{$sku}', inventory_currency='INR', inventory_price='{$salePrice}', inventory_mrp='{$mrp}', inventory_tax_status='{$taxStatus}', inventory_tax_rate='{$taxRate}', inventory_in_stock='{$in_stock}', inventory_current_stock='{$currentStock}', inventory_backorder='{$backorder}', inventory_stock_notice='{$stock_warning}', inventory_weight='{$weight}', inventory_lenght='{$lenght}', inventory_width='{$width}', inventory_height='{$height}', inventory_status=1, inventory_update=current_timestamp(), inventory_sell_online='{$sell_online}', inventory_variation='{$productVariation}', inventory_addons='{$productAddons}' WHERE inventory_relation_id={$productId} AND inventory_site_id={$siteId}");

                    $updateMeta = mysqli_query($connection, "UPDATE " . TABLE_PREFIX . "meta SET meta_title='{$meta_title}', meta_description='{$meta_desc}', meta_canonical='{$canonical}', meta_keyword='{$meta_key}', meta_relation_id='{$link_id}', fb_img='{$facebookImage}', fb_title='{$fb_title}', fb_desc='{$fb_desc}', tw_img='{$twitterImage}', tw_title='{$tw_title}', tw_desc='{$tw_desc}' WHERE meta_relation_id='{$oldLinkID}' AND meta_site_id={$siteId}");

                    $deleteTags = mysqli_query($connection, "DELETE FROM " . TABLE_PREFIX . "tag WHERE tag_relation_id={$productId} AND tag_site_id={$siteId} AND tag_type='{$postType}'");

                    /* Insert tags into tag table */

                    $updateTags = TRUE;
                    if (trim($tags) != '') {

                        $tags = explode(',', $tags);

                        for ($i = 0; $i < sizeof($tags); $i++) {

                            $tagsName = strtolower(preg_replace('~[^\p{M}\s\w,-]+~u', '', rtrim(ltrim($tags[$i], ' '), ' ')));
                            if ($tagsName !== '') {
                                $tagInserted = mysqli_query($connection, "INSERT INTO " . TABLE_PREFIX . "tag(tag_title, tag_relation_id, tag_owner_id, tag_site_id, tag_type) VALUES('{$tagsName}', {$productId}, {$userId}, {$siteId}, '{$postType}')");
                                if (!$tagInserted) {
                                    $updateTags = FALSE;
                                }
                            }
                        }
                    }

                    // Update product meta

                    $updateProductMeta = TRUE;
                    if (isset($_POST['productMeta']) && is_array($_POST['productMeta'])) {

                        foreach ($_POST['productMeta'] as $product_meta_key => $product_meta_value) {

                            if ((string)$product_meta_key === 'variant_labels') {
                                continue;
                            }

                            $safeMetaKey = mysqli_real_escape_string($connection, (string)$product_meta_key);
                            $safeMetaVal = mysqli_real_escape_string($connection, (string)$product_meta_value);

                            if ($checkMeta = mysqli_query($connection, "SELECT product_meta_id FROM " . TABLE_PREFIX . "product_meta WHERE product_meta_key='{$safeMetaKey}' AND product_meta_relation_id={$productId} AND product_meta_site_id={$siteId}")) {

                                if (mysqli_num_rows($checkMeta) != 0) {

                                    $updateProductMeta = mysqli_query($connection, "UPDATE " . TABLE_PREFIX . "product_meta SET product_meta_value='{$safeMetaVal}' WHERE product_meta_key='{$safeMetaKey}' AND product_meta_relation_id={$productId} AND product_meta_site_id={$siteId}");
                                } else {

                                    $updateProductMeta = mysqli_query($connection, "INSERT INTO " . TABLE_PREFIX . "product_meta(product_meta_relation_id, product_meta_site_id, product_meta_key, product_meta_value, product_meta_status) VALUES({$productId}, {$siteId}, '{$safeMetaKey}', '{$safeMetaVal}', 1)");
                                }
                            }
                        }
                    }

                    $addonApplied = TRUE;
                    $addonError = '';
                    $addonMsg = '';
                    $variantSync = array('ok' => TRUE, 'message' => '', 'warning' => '');

                    if ($workflow === 'draft') {
                        // Keep draft saves self-contained: persist this product's own labels without syncing other products.
                        $draftVariantLabelsJson = iswBuildVariantLabelsJson(
                            $_POST['variantLabels'] ?? '',
                            iswVariantSelectedIds($_POST['similarProducts'] ?? array())
                        );
                        $updateVariantLabels = iswVariantUpsertLabels($connection, $productId, $draftVariantLabelsJson);
                    } else {
                        // Variants: sync the whole variant group (labels + links on every member)

                        $variantSync = iswSyncVariantGroup(
                            $connection,
                            $productId,
                            iswVariantSelectedIds($_POST['similarProducts'] ?? array()),
                            $_POST['variantLabels'] ?? '',
                            $variantPreviousIds
                        );
                        $updateVariantLabels = $variantSync['ok'];

                        /* Add-ons: apply to other products and/or save as default for new products */

                        $addonScope = iswAddonScopeFromPost($_POST['addonScope'] ?? '');
                        $addonScopeCategory = (int)($_POST['addonScopeCategory'] ?? 0);
                        $addonEntries = iswAddonEntriesFromPost($_POST['addOnProducts'] ?? array());
                        if ($addonScope === 'category' && $addonScopeCategory <= 0) {

                            $addonApplied = FALSE;
                            $addonError = 'Please choose a category to apply the add-ons to';
                        } elseif ($addonScope === 'all' || $addonScope === 'category') {

                            $addonApply = iswApplyAddonsToProducts($connection, $addonEntries, $addonScope, $addonScopeCategory, $productId);
                            $addonApplied = $addonApply['ok'];
                            if (!$addonApplied) {
                                $addonError = 'Could not apply add-ons to other products';
                            } elseif ($addonApply['count'] > 0) {
                                $addonMsg = ' Add-ons added to ' . (int)$addonApply['count'] . ' product' . (($addonApply['count'] === 1) ? '' : 's') . '.';
                            }
                        }
                        if ($addonApplied && (string)($_POST['addonSetDefault'] ?? '') === '1') {

                            $addonApplied = iswSaveDefaultAddons($connection, $addonEntries);
                            if ($addonApplied) {
                                $addonMsg .= empty($addonEntries) ? ' Default add-ons for new products cleared.' : ' Saved as default add-ons for new products.';
                            } else {
                                $addonError = 'Could not save the default add-ons for new products';
                            }
                        }
                    }

                    if ($updateProduct && $addRedirect && $updateLink && $updateInventtory && $updateMeta && $updateTags && $updateProductMeta && $updateVariantLabels && $addonApplied) {

                        $status = 200;
                        if ($workflow === 'draft') {
                            $msg = 'Product draft saved successfully.';
                        } elseif ($isDraftProduct) {
                            $msg = 'Product published successfully.' . $addonMsg . $variantSync['warning'];
                        } else {
                            $msg = 'Product update successfully.' . $addonMsg . $variantSync['warning'];
                        }
                        $redirect = "/dashboard/product/?type=edit&editor=true&id=" . base64_encode((string)$productId);
                        mysqli_query($connection, "COMMIT");
                    } else {

                        if (!isset($msg) || $msg === '') {
                            $msg = ($variantSync['ok'] || $variantSync['message'] === '') ? (($addonError === '') ? 'Something is wrong while updateing product' : $addonError) : $variantSync['message'];
                        }
                        mysqli_query($connection, "ROLLBACK");
                    }
                } else {

                    $msg = 'Invalid value received';
                }
            }
        } else {

            $msg = 'Please select category';
        }
    } else {

        $msg = 'Please enter product name';
    }

    $result = array(
        'status' => ((isset($status)) ? $status : 'error'),
        'msg' => ((isset($msg)) ? $msg : 'Invalid response'),
        'redirect' => ((isset($redirect)) ? $redirect : '')
    );

    echo json_encode($result, TRUE);
}
