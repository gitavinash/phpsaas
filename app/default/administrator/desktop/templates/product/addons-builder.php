<?php
/**
 * Add-ons builder (shared by product add/edit).
 *
 * Posts:
 *   addOnProducts[]     "id&&title&&thumb&&url" (stored in inventory_addons, unchanged format)
 *   addonScope          this | all | category (required, default this)
 *   addonScopeCategory  product category id (scope = category)
 *   addonSetDefault     1 = also save this list as the default for new products (optional)
 * Applied server-side by lib/functions/productAddon.php.
 *
 * Expects from the including template:
 *   $addonCurrentProductId int, 0 when adding
 *   $addonSavedRaw         inventory_addons value to pre-fill rows with ('' for none)
 *   $addonPrefillIsDefault bool, rows came from the site default list
 * and iswEscHtml() from lib/functions/duplicate.php.
 */

require_once FUNCTIONS . 'productAddon.php';

$addonCurrentProductId = (int)($addonCurrentProductId ?? 0);
$addonPrefillIsDefault = !empty($addonPrefillIsDefault);
$addonSiteId = (int)SITE_ID;
$addonSavedIds = array_keys(iswAddonDecodeEntries((string)($addonSavedRaw ?? '')));
$addonDefaultCount = count(iswAddonDecodeEntries(iswGetDefaultAddonsRaw($connection)));

// Products that can be picked as add-ons (live products on this site, except the current one).
$addonProducts = array();
$addonResult = mysqli_query($connection, "SELECT product_id, product_title, product_thumbnail, link_url, inventory_price, inventory_mrp FROM " . TABLE_PREFIX . "product INNER JOIN " . TABLE_PREFIX . "link ON link_relation_id = product_id INNER JOIN " . TABLE_PREFIX . "inventory ON inventory_relation_id = product_id WHERE link_status = 200 AND link_type = 'product' AND product_status = 1 AND link_site_id = {$addonSiteId} AND product_site_id = {$addonSiteId} AND product_id != {$addonCurrentProductId} ORDER BY product_title ASC, inventory_id DESC");
if ($addonResult) {
    $addonSeen = array();
    while ($addonRow = mysqli_fetch_assoc($addonResult)) {
        if (isset($addonSeen[(int)$addonRow['product_id']])) {
            continue;
        }
        $addonSeen[(int)$addonRow['product_id']] = true;
        $addonPrice = (float)$addonRow['inventory_price'] > 0 ? $addonRow['inventory_price'] : $addonRow['inventory_mrp'];
        $addonProducts[] = array(
            'id' => (int)$addonRow['product_id'],
            'title' => (string)$addonRow['product_title'],
            'thumb' => (string)$addonRow['product_thumbnail'],
            'price' => (string)$addonPrice,
            'value' => (int)$addonRow['product_id'] . '&&' . (string)$addonRow['product_title'] . '&&' . (string)$addonRow['product_thumbnail'] . '&&' . (string)$addonRow['link_url'],
        );
    }
} else {
    error_log('product addons builder: product list query failed');
}

// How many products each bulk option would touch (same targets as iswApplyAddonsToProducts).
$addonTotalCount = 0;
$addonCategoryCounts = array();
$addonCountResult = mysqli_query($connection, "SELECT product_category, COUNT(DISTINCT product_id) AS total FROM " . TABLE_PREFIX . "product INNER JOIN " . TABLE_PREFIX . "inventory ON inventory_relation_id = product_id WHERE product_site_id = {$addonSiteId} AND product_type = 'product' AND product_id != {$addonCurrentProductId} GROUP BY product_category");
while ($addonCountResult && ($addonCountRow = mysqli_fetch_assoc($addonCountResult))) {
    $addonCategoryCounts[(int)$addonCountRow['product_category']] = (int)$addonCountRow['total'];
    $addonTotalCount += (int)$addonCountRow['total'];
}

$addonCategories = array();
$addonCatResult = mysqli_query($connection, "SELECT DISTINCT category_id, category_title FROM " . TABLE_PREFIX . "category INNER JOIN " . TABLE_PREFIX . "link ON link_relation_id = category_id WHERE category_site_id = {$addonSiteId} AND category_type = 'product' AND link_type = 'category' AND link_status = 200 AND link_site_id = {$addonSiteId} ORDER BY category_title ASC");
while ($addonCatResult && ($addonCatRow = mysqli_fetch_assoc($addonCatResult))) {
    $addonCategories[] = array('id' => (int)$addonCatRow['category_id'], 'title' => (string)$addonCatRow['category_title']);
}

$addonJsonFlags = JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT;
?>
<style>
    .addon-builder { color: #334155; }
    .addon-builder .ab-intro { font-size: 14px; line-height: 1.5; color: #475569; margin: 0 0 16px; }
    .addon-builder .ab-intro strong { color: #0f766e; }
    .addon-builder .ab-step { border: 1px solid #e2e8f0; border-radius: 12px; padding: 16px; margin-bottom: 14px; background: #fff; }
    .addon-builder .ab-step-head { display: flex; gap: 10px; align-items: flex-start; margin-bottom: 12px; }
    .addon-builder .ab-num { flex: 0 0 24px; width: 24px; height: 24px; border-radius: 50%; background: #0f766e; color: #fff; font-size: 13px; font-weight: 700; display: inline-flex; align-items: center; justify-content: center; }
    .addon-builder .ab-step-head strong { display: block; font-size: 15px; color: #0f172a; }
    .addon-builder .ab-step-head p { margin: 2px 0 0; font-size: 13px; color: #64748b; }
    .addon-builder .ab-note { margin: 0 0 12px; padding: 10px 12px; border-radius: 10px; background: #f0fdfa; font-size: 13px; color: #115e59; }
    .addon-builder .ab-row { display: flex; align-items: center; gap: 12px; padding: 10px; border: 1px solid #f1f5f9; border-radius: 10px; margin-bottom: 8px; background: #f8fafc; }
    .addon-builder .ab-thumb { flex: 0 0 44px; width: 44px; height: 44px; border-radius: 8px; object-fit: cover; background: #e2e8f0; display: flex; align-items: center; justify-content: center; font-size: 13px; font-weight: 700; color: #475569; overflow: hidden; }
    .addon-builder .ab-col-product { flex: 1 1 auto; min-width: 0; }
    .addon-builder .ab-row .form-control { margin: 0; width: 100%; }
    .addon-builder .ab-price { flex: 0 0 90px; text-align: right; font-size: 14px; font-weight: 600; color: #0f172a; }
    .addon-builder .ab-remove { flex: 0 0 32px; width: 32px; height: 32px; border: 0; border-radius: 8px; background: transparent; color: #94a3b8; font-size: 20px; line-height: 1; cursor: pointer; }
    .addon-builder .ab-remove:hover { background: #fee2e2; color: #b91c1c; }
    .addon-builder .ab-add { display: inline-flex; align-items: center; gap: 6px; margin-top: 4px; border: 1px dashed #0f766e; background: #fff; color: #0f766e; border-radius: 10px; padding: 10px 16px; font-size: 14px; font-weight: 600; cursor: pointer; }
    .addon-builder .ab-add:hover { background: #f0fdfa; }
    .addon-builder .ab-add[disabled] { opacity: .5; cursor: not-allowed; }
    .addon-builder .ab-empty { padding: 12px; margin-bottom: 8px; text-align: center; font-size: 13px; color: #94a3b8; border: 1px dashed #cbd5e1; border-radius: 10px; }
    .addon-builder .ab-scopes { display: grid; gap: 8px; }
    .addon-builder .ab-scope { padding: 12px; border: 1px solid #e2e8f0; border-radius: 10px; transition: border-color .15s, background .15s; }
    .addon-builder .ab-scope > label { display: flex; gap: 10px; align-items: flex-start; margin: 0; cursor: pointer; }
    .addon-builder .ab-scope:hover { border-color: #99f6e4; }
    .addon-builder .ab-scope.is-active { border-color: #0f766e; background: #f0fdfa; }
    .addon-builder .ab-scope input[type="radio"], .addon-builder .ab-default input[type="checkbox"] { flex: 0 0 16px; width: 16px; height: 16px; margin: 2px 0 0; accent-color: #0f766e; cursor: pointer; }
    .addon-builder .ab-scope-text strong { display: block; font-size: 14px; color: #0f172a; }
    .addon-builder .ab-scope-text small { display: block; font-size: 12px; color: #64748b; }
    .addon-builder .ab-scope-extra { margin: 10px 0 0 26px; max-width: 380px; display: none; }
    .addon-builder .ab-scope.is-active .ab-scope-extra { display: block; }
    .addon-builder .ab-default { display: flex; gap: 10px; align-items: flex-start; margin: 14px 0 0; padding: 12px; border: 1px dashed #cbd5e1; border-radius: 10px; cursor: pointer; }
    .addon-builder .ab-default.is-active { border-style: solid; border-color: #0f766e; background: #f0fdfa; }
    .addon-builder .ab-default strong { display: block; font-size: 14px; color: #0f172a; }
    .addon-builder .ab-default small { display: block; font-size: 12px; color: #64748b; }
    .addon-builder .ab-optional { font-weight: 400; font-size: 12px; color: #94a3b8; }
    .addon-builder .ab-summary { margin: 12px 0 0; padding: 10px 12px; border-radius: 10px; font-size: 13px; background: #f8fafc; color: #475569; }
    .addon-builder .ab-summary.is-bulk { background: #fffbeb; color: #92400e; border: 1px solid #fcd34d; }
    @media (max-width: 900px) {
        .addon-builder .ab-row { flex-wrap: wrap; }
        .addon-builder .ab-col-product { flex: 1 1 calc(100% - 100px); }
    }
</style>

<div class="addon-builder" id="addonBuilder"
    data-site-domain="<?php echo iswEscHtml(defined('SITE_DOMAIN') ? SITE_DOMAIN : ''); ?>"
    data-total-count="<?php echo (int)$addonTotalCount; ?>"
    data-default-count="<?php echo (int)$addonDefaultCount; ?>">

    <p class="ab-intro">
        <strong>Add-ons</strong> are extra products customers can add to their order from this product's page,
        for example chocolates or a greeting card with a bouquet.
    </p>

    <div class="ab-step">
        <div class="ab-step-head">
            <span class="ab-num">1</span>
            <div>
                <strong>Choose add-ons</strong>
                <p>Pick the products to offer alongside this one.</p>
            </div>
        </div>
        <?php if ($addonPrefillIsDefault && !empty($addonSavedIds)) { ?>
            <p class="ab-note">Pre-filled with your default add-ons for new products. Remove any you don't want.</p>
        <?php } ?>
        <div id="addonRows"></div>
        <div class="ab-empty" id="abEmpty">No add-ons yet. Customers can add these to their order from the product page.</div>
        <button type="button" class="ab-add" id="abAddRow"><span aria-hidden="true">+</span> Add add-on</button>
    </div>

    <div class="ab-step">
        <div class="ab-step-head">
            <span class="ab-num">2</span>
            <div>
                <strong>Apply to</strong>
                <p>Where should these add-ons be used when you save?</p>
            </div>
        </div>
        <div class="ab-scopes" role="radiogroup" aria-label="Apply add-ons to">
            <div class="ab-scope is-active">
                <label>
                    <input type="radio" name="addonScope" value="this" checked required>
                    <span class="ab-scope-text">
                        <strong>Only this product</strong>
                        <small>Other products are not changed.</small>
                    </span>
                </label>
            </div>
            <div class="ab-scope">
                <label>
                    <input type="radio" name="addonScope" value="all">
                    <span class="ab-scope-text">
                        <strong>All existing products (<?php echo (int)$addonTotalCount; ?>)</strong>
                        <small>Adds these add-ons to every product. Add-ons they already have are kept.</small>
                    </span>
                </label>
            </div>
            <div class="ab-scope">
                <label>
                    <input type="radio" name="addonScope" value="category">
                    <span class="ab-scope-text">
                        <strong>Products in a category</strong>
                        <small>Adds these add-ons to every product in the chosen category. Add-ons they already have are kept.</small>
                    </span>
                </label>
                <div class="ab-scope-extra">
                    <select name="addonScopeCategory" class="form-control inside-shadow ab-scope-category">
                        <option value="">Select a category…</option>
                        <?php foreach ($addonCategories as $addonCategory) {
                            $addonCatCount = (int)($addonCategoryCounts[$addonCategory['id']] ?? 0); ?>
                            <option value="<?php echo (int)$addonCategory['id']; ?>" data-count="<?php echo $addonCatCount; ?>"><?php echo iswEscHtml(ucwords($addonCategory['title'])) . ' (' . $addonCatCount . ')'; ?></option>
                        <?php } ?>
                    </select>
                </div>
            </div>
        </div>

        <label class="ab-default">
            <input type="checkbox" name="addonSetDefault" value="1">
            <span>
                <strong>Also add automatically to all new products <span class="ab-optional">(optional)</span></strong>
                <small>
                    Saves this list as the default, so new products start with these add-ons pre-filled.
                    <?php echo $addonDefaultCount > 0 ? 'New products currently get ' . (int)$addonDefaultCount . ' add-on' . ($addonDefaultCount === 1 ? '' : 's') . '.' : 'No default is set yet.'; ?>
                </small>
            </span>
        </label>
        <p class="ab-summary" id="abSummary"></p>
    </div>

    <script>
        var addonBuilderProducts = <?php echo json_encode($addonProducts, $addonJsonFlags); ?>;
        var addonBuilderSavedIds = <?php echo json_encode($addonSavedIds, $addonJsonFlags); ?>;
    </script>
</div>

<script type="text/javascript">
(function () {
    function initAddonBuilder() {
        var $ = window.jQuery;
        if (!$) return;
        var $builder = $('#addonBuilder');
        if (!$builder.length || $builder.data('abReady')) return;
        $builder.data('abReady', true);

        var $rows = $('#addonRows');
        var siteDomain = String($builder.attr('data-site-domain') || '');
        var totalCount = parseInt($builder.attr('data-total-count'), 10) || 0;
        var products = Array.isArray(window.addonBuilderProducts) ? window.addonBuilderProducts : [];
        var productsById = {};
        for (var i = 0; i < products.length; i++) {
            productsById[String(products[i].id)] = products[i];
        }

        function thumbUrl(path) {
            path = $.trim(path || '');
            if (!path) return '';
            if (/^(https?:)?\/\//i.test(path)) return path;
            return siteDomain ? '//' + siteDomain + '/' + path.replace(/^\/+/, '') : path;
        }

        function formatPrice(value) {
            var n = parseFloat(value);
            if (!n) return '';
            return '\u20B9' + (n % 1 === 0 ? n.toFixed(0) : n.toFixed(2));
        }

        function productFor($select) {
            return productsById[String($select.val() || '').split('&&')[0]] || null;
        }

        function paintRow($row) {
            var $select = $row.find('.ab-product');
            var product = productFor($select);
            var src = product ? thumbUrl(product.thumb) : '';
            var $thumb = src
                ? $('<img class="ab-thumb" alt="">').attr('src', src)
                : $('<div class="ab-thumb">').text(product ? String(product.title).charAt(0).toUpperCase() : '+');
            $row.find('.ab-thumb').replaceWith($thumb);
            $row.find('.ab-price').text(product ? formatPrice(product.price) : '');
            if (product) {
                $select.attr('name', 'addOnProducts[]');
            } else {
                $select.removeAttr('name');
            }
        }

        function chosenCount() {
            return $rows.find('.ab-product').filter(function () { return !!$(this).val(); }).length;
        }

        function refresh() {
            var taken = {};
            $rows.find('.ab-product').each(function () {
                var v = $(this).val();
                if (v) taken[v] = true;
            });
            $rows.find('.ab-product').each(function () {
                var own = $(this).val();
                $(this).find('option').each(function () {
                    if (this.value) this.disabled = !!taken[this.value] && this.value !== own;
                });
            });
            var hasBlank = $rows.find('.ab-product').filter(function () { return !$(this).val(); }).length > 0;
            $('#abAddRow').prop('disabled', hasBlank || Object.keys(taken).length >= products.length);
            $('#abEmpty').toggle($rows.find('.ab-row').length === 0);
            renderSummary();
        }

        function renderSummary() {
            var scope = $builder.find('input[name="addonScope"]:checked').val() || 'this';
            var setDefault = $builder.find('input[name="addonSetDefault"]').is(':checked');
            var n = chosenCount();
            var addons = n + (n === 1 ? ' add-on' : ' add-ons');
            var text = '';
            var bulk = false;

            $builder.find('.ab-scope').each(function () {
                $(this).toggleClass('is-active', $(this).find('input[type="radio"]').is(':checked'));
            });
            $builder.find('.ab-default').toggleClass('is-active', setDefault);

            if (scope === 'this') {
                text = n ? 'Saving gives this product ' + addons + '.' : 'Saving removes all add-ons from this product.';
            } else if (scope === 'all') {
                bulk = true;
                text = n ? 'Saving adds these ' + addons + ' to ' + totalCount + ' products. Their existing add-ons are kept.' : 'Pick at least one add-on to apply it to all products.';
            } else if (scope === 'category') {
                var $opt = $builder.find('select[name="addonScopeCategory"] option:selected');
                bulk = true;
                if (!$opt.val()) {
                    text = 'Choose a category above.';
                } else {
                    var count = parseInt($opt.attr('data-count'), 10) || 0;
                    text = n ? 'Saving adds these ' + addons + ' to ' + count + ' products in this category. Their existing add-ons are kept.' : 'Pick at least one add-on to apply it to this category.';
                }
            }

            if (setDefault) {
                text += n ? ' New products will also start with these ' + addons + '.' : ' The default add-ons for new products will be cleared.';
            }

            $('#abSummary').toggleClass('is-bulk', bulk).text(text);
        }

        function initCategorySelect() {
            var $category = $builder.find('select[name="addonScopeCategory"]');
            if ($category.length && $.fn && typeof $.fn.select2 === 'function' && !$category.data('select2')) {
                $category.select2({ width: '100%', placeholder: 'Search a category…', allowClear: true });
            }
        }

        function addRow(productId, focus) {
            var product = productId ? productsById[String(productId)] : null;
            var $row = $('<div class="ab-row">');
            $row.append($('<div class="ab-thumb">').text('+'));

            var $select = $('<select class="form-control inside-shadow ab-product">');
            $select.append($('<option value="">').text('Select a product…'));
            for (var k = 0; k < products.length; k++) {
                var label = products[k].title + (formatPrice(products[k].price) ? ' \u2014 ' + formatPrice(products[k].price) : '');
                $select.append($('<option>').val(products[k].value).text(label));
            }
            if (product) $select.val(product.value);
            $row.append($('<div class="ab-col-product">').append($select));
            $row.append($('<div class="ab-price">'));
            $row.append($('<button type="button" class="ab-remove" title="Remove add-on" aria-label="Remove add-on">&times;</button>'));

            $rows.append($row);
            paintRow($row);

            if ($.fn && typeof $.fn.select2 === 'function') {
                $select.select2({ width: '100%', placeholder: 'Select a product…' });
                if (focus) $select.select2('open');
            } else if (focus) {
                $select.trigger('focus');
            }
        }

        $builder.on('click', '#abAddRow', function (e) {
            e.preventDefault();
            addRow(null, true);
            refresh();
        });

        $builder.on('change', '.ab-product', function () {
            paintRow($(this).closest('.ab-row'));
            refresh();
        });

        $builder.on('click', '.ab-remove', function (e) {
            e.preventDefault();
            var $row = $(this).closest('.ab-row');
            var $select = $row.find('.ab-product');
            if ($.fn && typeof $.fn.select2 === 'function' && $select.data('select2')) {
                $select.select2('destroy');
            }
            $row.remove();
            refresh();
        });

        $builder.on('change', 'input[name="addonScope"], input[name="addonSetDefault"]', renderSummary);
        $builder.on('change', 'select[name="addonScopeCategory"]', function () {
            if ($(this).val()) {
                $builder.find('input[name="addonScope"][value="category"]').prop('checked', true);
            }
            renderSummary();
        });

        var savedIds = Array.isArray(window.addonBuilderSavedIds) ? window.addonBuilderSavedIds : [];
        for (var s = 0; s < savedIds.length; s++) {
            if (productsById[String(savedIds[s])]) addRow(savedIds[s], false);
        }
        initCategorySelect();
        refresh();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAddonBuilder);
    } else if (window.jQuery) {
        initAddonBuilder();
    } else {
        window.addEventListener('load', initAddonBuilder);
    }
})();
</script>
