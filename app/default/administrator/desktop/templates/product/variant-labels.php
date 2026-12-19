<?php
/**
 * Variants builder (shared by product add/edit).
 *
 * Each row = one linked variant product + the label shoppers see on the button.
 * Posts the same fields the product APIs already read:
 *   similarProducts[]          "id&&title&&thumb&&url" (stored in inventory_variation)
 *   variantLabels              JSON {"self":{..},"<id>":{"attribute":..,"label":..}} (stored in product_meta 'variant_labels').
 *                              Saving syncs the whole variant group (iswSyncVariantGroup in lib/functions/productVariant.php).
 *                              One JSON field because router/request/post.php only flattens one array level.
 *
 * Expects from the including template:
 *   $variantLabelData        iswDecodeVariantLabels() result
 *   $variantCurrentProductId int, 0 when adding
 *   $variantSavedVariation   raw inventory_variation value (base64 JSON) or ''
 * and iswEscHtml() from lib/functions/duplicate.php.
 */

$variantSelf = $variantLabelData['self'];
$variantItems = $variantLabelData['items'];
$variantCurrentProductId = (int)($variantCurrentProductId ?? 0);

// Saved variant product ids, in saved order.
$variantSavedIds = array();
$variantDecoded = json_decode((string)(base64_decode((string)($variantSavedVariation ?? ''), true) ?: ''), true);
if (is_array($variantDecoded)) {
    foreach ($variantDecoded as $variantEntry) {
        $variantEntryId = (is_array($variantEntry) && isset($variantEntry[0])) ? (int)$variantEntry[0] : 0;
        if ($variantEntryId > 0 && !in_array($variantEntryId, $variantSavedIds, true)) {
            $variantSavedIds[] = $variantEntryId;
        }
    }
}

// Products that can be picked as variants (live products on this site, except the current one).
$variantProducts = array();
$variantStmt = mysqli_prepare($connection, "SELECT product_id, product_title, product_thumbnail, link_url FROM " . TABLE_PREFIX . "product INNER JOIN " . TABLE_PREFIX . "link ON link_relation_id = product_id WHERE link_status = 200 AND link_type = 'product' AND product_status = 1 AND link_site_id = ? AND product_id != ? ORDER BY product_title ASC");
if ($variantStmt) {
    $variantSiteId = (int)SITE_ID;
    mysqli_stmt_bind_param($variantStmt, 'ii', $variantSiteId, $variantCurrentProductId);
    if (mysqli_stmt_execute($variantStmt)) {
        $variantResult = mysqli_stmt_get_result($variantStmt);
        while ($variantResult && ($variantRow = mysqli_fetch_assoc($variantResult))) {
            $variantProducts[] = array(
                'id' => (int)$variantRow['product_id'],
                'title' => (string)$variantRow['product_title'],
                'thumb' => (string)$variantRow['product_thumbnail'],
                'value' => (int)$variantRow['product_id'] . '&&' . (string)$variantRow['product_title'] . '&&' . (string)$variantRow['product_thumbnail'] . '&&' . (string)$variantRow['link_url'],
            );
        }
    } else {
        error_log('product variant builder: product list query failed');
    }
    mysqli_stmt_close($variantStmt);
}

// Shared attribute + whether rows use different attributes.
$variantSharedAttr = (string)$variantSelf['attribute'];
foreach ($variantItems as $variantItem) {
    if ($variantSharedAttr !== '') {
        break;
    }
    if ($variantItem['attribute'] !== '') {
        $variantSharedAttr = (string)$variantItem['attribute'];
        break;
    }
}
$variantMixed = false;
foreach ($variantItems as $variantItem) {
    if ($variantItem['attribute'] !== '' && strcasecmp($variantItem['attribute'], $variantSharedAttr) !== 0) {
        $variantMixed = true;
        break;
    }
}
$variantPresets = array('Color', 'Size', 'Type', 'Material', 'Weight', 'Pack');
$variantJsonFlags = JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT;
?>
<style>
    .variant-builder { color: #334155; }
    .variant-builder .vb-intro { font-size: 14px; line-height: 1.5; color: #475569; margin: 0 0 16px; }
    .variant-builder .vb-intro strong { color: #0f766e; }
    .variant-builder .vb-step { border: 1px solid #e2e8f0; border-radius: 12px; padding: 16px; margin-bottom: 14px; background: #fff; }
    .variant-builder .vb-step-head { display: flex; gap: 10px; align-items: flex-start; margin-bottom: 12px; }
    .variant-builder .vb-num { flex: 0 0 24px; width: 24px; height: 24px; border-radius: 50%; background: #0f766e; color: #fff; font-size: 13px; font-weight: 700; display: inline-flex; align-items: center; justify-content: center; }
    .variant-builder .vb-step-head strong { display: block; font-size: 15px; color: #0f172a; }
    .variant-builder .vb-step-head p { margin: 2px 0 0; font-size: 13px; color: #64748b; }
    .variant-builder .vb-chips { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
    .variant-builder .vb-chip { border: 1px solid #cbd5e1; background: #fff; color: #334155; border-radius: 999px; padding: 6px 16px; font-size: 14px; cursor: pointer; transition: all .15s; }
    .variant-builder .vb-chip:hover { border-color: #0f766e; color: #0f766e; }
    .variant-builder .vb-chip.is-active { background: #0f766e; border-color: #0f766e; color: #fff; }
    .variant-builder .vb-shared-attr { flex: 0 1 220px; margin: 0; }
    .variant-builder .vb-mixed-toggle { display: inline-flex; align-items: center; gap: 8px; margin-top: 12px; font-size: 13px; color: #64748b; cursor: pointer; user-select: none; }
    .variant-builder .vb-mixed-toggle input { width: 16px; height: 16px; margin: 0; accent-color: #0f766e; cursor: pointer; }
    .variant-builder .vb-cols, .variant-builder .vb-row { display: flex; align-items: center; gap: 12px; }
    .variant-builder .vb-cols { padding: 0 10px 6px; font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; color: #94a3b8; }
    .variant-builder .vb-row { padding: 10px; border: 1px solid #f1f5f9; border-radius: 10px; margin-bottom: 8px; background: #f8fafc; }
    .variant-builder .vb-row-self { background: #f0fdfa; border-color: #ccfbf1; }
    .variant-builder .vb-row-self .vb-thumb { background: #0f766e; color: #fff; }
    .variant-builder .vb-note { display: flex; gap: 8px; align-items: flex-start; margin: 0 0 12px; padding: 10px 12px; border-radius: 10px; background: #f0fdfa; font-size: 13px; color: #115e59; }
    .variant-builder .vb-thumb { flex: 0 0 44px; width: 44px; height: 44px; border-radius: 8px; object-fit: cover; background: #e2e8f0; display: flex; align-items: center; justify-content: center; font-size: 12px; font-weight: 700; color: #475569; overflow: hidden; }
    .variant-builder .vb-col-product { flex: 1 1 auto; min-width: 0; }
    .variant-builder .vb-col-product strong { display: block; font-size: 14px; color: #0f172a; }
    .variant-builder .vb-col-product small { display: block; font-size: 12px; color: #64748b; }
    .variant-builder .vb-row .form-control { margin: 0; width: 100%; }
    .variant-builder .vb-col-attr { flex: 0 0 150px; display: none; }
    .variant-builder.is-mixed .vb-col-attr { display: block; }
    .variant-builder .vb-col-label { flex: 0 0 200px; }
    .variant-builder .vb-col-action { flex: 0 0 32px; text-align: center; }
    .variant-builder .vb-cols .vb-col-thumb { flex: 0 0 44px; }
    .variant-builder .vb-remove { width: 32px; height: 32px; border: 0; border-radius: 8px; background: transparent; color: #94a3b8; font-size: 20px; line-height: 1; cursor: pointer; }
    .variant-builder .vb-remove:hover { background: #fee2e2; color: #b91c1c; }
    .variant-builder .vb-add { display: inline-flex; align-items: center; gap: 6px; margin-top: 4px; border: 1px dashed #0f766e; background: #fff; color: #0f766e; border-radius: 10px; padding: 10px 16px; font-size: 14px; font-weight: 600; cursor: pointer; }
    .variant-builder .vb-add:hover { background: #f0fdfa; }
    .variant-builder .vb-add[disabled] { opacity: .5; cursor: not-allowed; }
    .variant-builder .vb-empty { padding: 12px; margin-bottom: 8px; text-align: center; font-size: 13px; color: #94a3b8; border: 1px dashed #cbd5e1; border-radius: 10px; }
    .variant-builder .vb-preview { border: 1px dashed #cbd5e1; border-radius: 10px; padding: 14px 16px; background: #fcfcfd; }
    .variant-builder .vb-preview-group + .vb-preview-group { margin-top: 12px; }
    .variant-builder .vb-preview-attr { font-size: 12px; text-transform: uppercase; letter-spacing: .05em; font-weight: 600; color: #64748b; margin-bottom: 6px; }
    .variant-builder .vb-preview-pills { display: flex; flex-wrap: wrap; gap: 8px; }
    .variant-builder .vb-pill { border: 1px solid #cbd5e1; border-radius: 999px; padding: 5px 14px; font-size: 13px; background: #fff; color: #334155; }
    .variant-builder .vb-pill.is-fallback { color: #94a3b8; font-style: italic; }
    .variant-builder .vb-preview-empty { font-size: 13px; color: #94a3b8; }
    .variant-builder .vb-warn { display: none; margin: 10px 0 0; font-size: 13px; color: #64748b; }
    .variant-builder .vb-tip { margin: 10px 0 0; font-size: 12px; color: #64748b; }
    @media (max-width: 900px) {
        .variant-builder .vb-cols { display: none; }
        .variant-builder .vb-row { flex-wrap: wrap; }
        .variant-builder .vb-col-product { flex: 1 1 calc(100% - 100px); }
        .variant-builder .vb-col-attr, .variant-builder .vb-col-label { flex: 1 1 100%; }
    }
</style>

<div class="variant-builder<?php echo $variantMixed ? ' is-mixed' : ''; ?>" id="variantBuilder"
    data-site-domain="<?php echo iswEscHtml(defined('SITE_DOMAIN') ? SITE_DOMAIN : ''); ?>">

    <p class="vb-intro">
        <strong>Variants</strong> are other versions of this product, for example the same bouquet in another color.
        Each variant appears on this product's page. When a shopper clicks it, that product's page opens.
        If you give a variant a label, the label is shown instead of its product name.
    </p>

    <div class="vb-step">
        <div class="vb-step-head">
            <span class="vb-num">1</span>
            <div>
                <strong>What makes the variants different?</strong>
                <p>Choose one, or type your own (for example "Flower count").</p>
            </div>
        </div>
        <div class="vb-chips">
            <?php foreach ($variantPresets as $variantPreset) { ?>
                <button type="button" class="vb-chip" data-attr="<?php echo iswEscHtml($variantPreset); ?>"><?php echo iswEscHtml($variantPreset); ?></button>
            <?php } ?>
            <input type="text" class="form-control inside-shadow vb-shared-attr" list="variantAttributeList"
                value="<?php echo iswEscHtml($variantSharedAttr); ?>" placeholder="Or type your own">
        </div>
        <label class="vb-mixed-toggle">
            <input type="checkbox" class="vb-mixed-check" <?php echo $variantMixed ? 'checked' : ''; ?>>
            <span>The variants differ in more than one way (for example some by Color and some by Size)</span>
        </label>
    </div>

    <div class="vb-step">
        <div class="vb-step-head">
            <span class="vb-num">2</span>
            <div>
                <strong>Add variants</strong>
                <p>Pick a product, then type a short label (optional). Without a label, the product name is shown.</p>
            </div>
        </div>

        <div class="vb-cols">
            <span class="vb-col-thumb"></span>
            <span class="vb-col-product">Product</span>
            <span class="vb-col-attr">Attribute</span>
            <span class="vb-col-label">Label (optional)</span>
            <span class="vb-col-action"></span>
        </div>

        <p class="vb-note"><span aria-hidden="true">&#8635;</span><span>Saving also updates the variant list on every linked product, so they all show each other with the same labels.</span></p>

        <div id="variantLabelRows">
            <div class="vb-row vb-row-self" data-self="1">
                <div class="vb-thumb">This</div>
                <div class="vb-col-product">
                    <strong>This product</strong>
                    <small>Its label is shown on the other variants' pages</small>
                </div>
                <div class="vb-col-attr">
                    <input type="text" list="variantAttributeList" class="form-control inside-shadow vb-attr"
                        value="<?php echo iswEscHtml($variantSelf['attribute'] !== '' ? $variantSelf['attribute'] : $variantSharedAttr); ?>" placeholder="Attribute" maxlength="50">
                </div>
                <div class="vb-col-label">
                    <input type="text" class="form-control inside-shadow vb-label"
                        value="<?php echo iswEscHtml($variantSelf['label']); ?>" placeholder="Option name" maxlength="50">
                </div>
                <div class="vb-col-action"></div>
            </div>
        </div>
        <input type="hidden" name="variantLabels" id="vbPayload" value="">
        <div class="vb-empty" id="vbEmpty">No variants yet. Click <strong>Add variant</strong> to link one.</div>

        <button type="button" class="vb-add" id="vbAddRow"><span aria-hidden="true">+</span> Add variant</button>
    </div>

    <div class="vb-step">
        <div class="vb-step-head">
            <span class="vb-num">3</span>
            <div>
                <strong>Preview on your store</strong>
                <p>This is roughly how the variants will be named on this product's page.</p>
            </div>
        </div>
        <div class="vb-preview" id="vbPreview"></div>
        <p class="vb-warn" id="vbWarn"></p>
        <p class="vb-tip">Tip: link the same variants on each of those products too, so shoppers can switch between all of them from any page.</p>
    </div>

    <datalist id="variantAttributeList">
        <?php foreach ($variantPresets as $variantPreset) { ?>
            <option value="<?php echo iswEscHtml($variantPreset); ?>"></option>
        <?php } ?>
    </datalist>
    <script>
        var variantBuilderProducts = <?php echo json_encode($variantProducts, $variantJsonFlags); ?>;
        var variantBuilderSavedIds = <?php echo json_encode($variantSavedIds, $variantJsonFlags); ?>;
        var variantLabelItems = <?php echo json_encode($variantItems, $variantJsonFlags); ?>;
    </script>
</div>

<script type="text/javascript">
(function () {
    var EXAMPLES = { color: 'Red', size: 'M', type: 'Bouquet', material: 'Cotton', weight: '500 g', pack: 'Pack of 2' };

    function initVariantBuilder() {
        var $ = window.jQuery;
        if (!$) return;
        var $builder = $('#variantBuilder');
        if (!$builder.length || $builder.data('vbReady')) return;
        $builder.data('vbReady', true);

        var $rows = $('#variantLabelRows');
        var $shared = $builder.find('.vb-shared-attr');
        var siteDomain = String($builder.attr('data-site-domain') || '');
        var products = Array.isArray(window.variantBuilderProducts) ? window.variantBuilderProducts : [];
        var productsById = {};
        for (var i = 0; i < products.length; i++) {
            productsById[String(products[i].id)] = products[i];
        }
        var savedLabels = {};
        var items = Array.isArray(window.variantLabelItems) ? window.variantLabelItems : [];
        for (var j = 0; j < items.length; j++) {
            savedLabels[String(items[j].id)] = { attribute: items[j].attribute || '', label: items[j].label || '' };
        }

        function isMixed() { return $builder.hasClass('is-mixed'); }
        function sharedAttr() { return $.trim($shared.val() || ''); }

        function examplePlaceholder(attr) {
            var key = String(attr || '').toLowerCase();
            return EXAMPLES[key] ? 'e.g. ' + EXAMPLES[key] : 'Option name';
        }

        function thumbUrl(path) {
            path = $.trim(path || '');
            if (!path) return '';
            if (/^(https?:)?\/\//i.test(path)) return path;
            return siteDomain ? '//' + siteDomain + '/' + path.replace(/^\/+/, '') : path;
        }

        function setThumb($row, product) {
            var $old = $row.find('.vb-thumb');
            var src = product ? thumbUrl(product.thumb) : '';
            var $new = src
                ? $('<img class="vb-thumb" alt="">').attr('src', src)
                : $('<div class="vb-thumb">').text(product ? String(product.title).charAt(0).toUpperCase() : '?');
            $old.replaceWith($new);
        }

        /* Only rows with a chosen product post similarProducts[]. */
        function applyRowNames($row) {
            var id = String($row.find('.vb-product').val() || '').split('&&')[0];
            var $product = $row.find('.vb-product');
            if (id && parseInt(id, 10) > 0) {
                $product.attr('name', 'similarProducts[]');
                $row.attr('data-id', id);
            } else {
                $product.removeAttr('name');
                $row.removeAttr('data-id');
            }
        }

        function refreshDisabledOptions() {
            var taken = {};
            $rows.find('.vb-product').each(function () {
                var v = $(this).val();
                if (v) taken[v] = true;
            });
            $rows.find('.vb-product').each(function () {
                var own = $(this).val();
                $(this).find('option').each(function () {
                    if (this.value) this.disabled = !!taken[this.value] && this.value !== own;
                });
            });
            var used = Object.keys(taken).length;
            $('#vbAddRow').prop('disabled', used >= products.length || $rows.find('.vb-product').filter(function () { return !$(this).val(); }).length > 0);
            $('#vbEmpty').toggle($rows.find('.vb-row[data-new], .vb-row[data-id]').length === 0);
        }

        function refreshPlaceholders() {
            $rows.find('.vb-row').each(function () {
                var $row = $(this);
                var attr = isMixed() ? $row.find('.vb-attr').val() : sharedAttr();
                $row.find('.vb-label').attr('placeholder', examplePlaceholder(attr));
            });
        }

        function applySharedAttr() {
            if (!isMixed()) {
                $rows.find('.vb-attr').val(sharedAttr());
            }
            refreshPlaceholders();
        }

        function addRow(productId, focus) {
            var product = productId ? productsById[String(productId)] : null;
            var saved = product ? (savedLabels[String(product.id)] || { attribute: '', label: '' }) : { attribute: '', label: '' };
            var attr = isMixed() ? (saved.attribute || sharedAttr()) : sharedAttr();

            var $row = $('<div class="vb-row" data-new="1">');
            $row.append($('<div class="vb-thumb">').text('?'));

            var $select = $('<select class="form-control inside-shadow vb-product">');
            $select.append($('<option value="">').text('Select a product…'));
            for (var k = 0; k < products.length; k++) {
                $select.append($('<option>').val(products[k].value).text(products[k].title));
            }
            if (product) $select.val(product.value);
            $row.append($('<div class="vb-col-product">').append($select));

            $row.append($('<div class="vb-col-attr">').append(
                $('<input type="text" class="form-control inside-shadow vb-attr" list="variantAttributeList" placeholder="Attribute" maxlength="50">').val(attr)
            ));
            $row.append($('<div class="vb-col-label">').append(
                $('<input type="text" class="form-control inside-shadow vb-label" maxlength="50">').val(saved.label)
            ));
            $row.append($('<div class="vb-col-action">').append(
                $('<button type="button" class="vb-remove" title="Remove variant" aria-label="Remove variant">&times;</button>')
            ));

            $rows.append($row);
            setThumb($row, product);
            applyRowNames($row);

            if ($.fn && typeof $.fn.select2 === 'function') {
                $select.select2({ width: '100%', placeholder: 'Select a product…' });
                if (focus) $select.select2('open');
            } else if (focus) {
                $select.trigger('focus');
            }
        }

        function writePayload() {
            var $self = $rows.find('.vb-row[data-self]');
            var payload = {
                self: {
                    attribute: $.trim(isMixed() ? ($self.find('.vb-attr').val() || '') : sharedAttr()),
                    label: $.trim($self.find('.vb-label').val() || '')
                }
            };
            $rows.find('.vb-row[data-id]').each(function () {
                var $row = $(this);
                payload[$row.attr('data-id')] = {
                    attribute: $.trim(isMixed() ? ($row.find('.vb-attr').val() || '') : sharedAttr()),
                    label: $.trim($row.find('.vb-label').val() || '')
                };
            });
            $('#vbPayload').val(JSON.stringify(payload));
        }

        function renderPreview() {
            writePayload();
            var groups = {};
            var order = [];
            var unlabelled = 0;

            $rows.find('.vb-row[data-id]').each(function () {
                var $row = $(this);
                var label = $.trim($row.find('.vb-label').val() || '');
                var product = productsById[$row.attr('data-id')];
                var attr = label === '' ? '' : $.trim(isMixed() ? $row.find('.vb-attr').val() : sharedAttr());
                if (label === '') unlabelled++;
                var key = attr || 'Available variations';
                if (!groups[key]) { groups[key] = []; order.push(key); }
                groups[key].push({ text: label || (product ? product.title : ''), fallback: label === '' });
            });

            var $preview = $('#vbPreview').empty();
            for (var g = 0; g < order.length; g++) {
                var pills = groups[order[g]];
                var $pills = $('<div class="vb-preview-pills">');
                for (var p = 0; p < pills.length; p++) {
                    $pills.append($('<span class="vb-pill">').toggleClass('is-fallback', pills[p].fallback).text(pills[p].text));
                }
                $preview.append($('<div class="vb-preview-group">')
                    .append($('<div class="vb-preview-attr">').text(order[g]))
                    .append($pills));
            }
            if (!order.length) {
                $preview.append($('<div class="vb-preview-empty">').text('Nothing to show yet. Click Add variant to link a product.'));
            }

            var $warn = $('#vbWarn');
            if (unlabelled > 0) {
                $warn.text(unlabelled + (unlabelled === 1 ? ' variant has' : ' variants have') + ' no label, so the product name (in grey above) will be shown.').show();
            } else {
                $warn.hide();
            }
        }

        function refreshAll() {
            refreshDisabledOptions();
            refreshPlaceholders();
            renderPreview();
        }

        $builder.on('click', '.vb-chip', function (e) {
            e.preventDefault();
            $shared.val($(this).attr('data-attr')).trigger('change');
        });

        $builder.on('input change', '.vb-shared-attr', function () {
            var current = sharedAttr().toLowerCase();
            $builder.find('.vb-chip').each(function () {
                $(this).toggleClass('is-active', String($(this).attr('data-attr')).toLowerCase() === current);
            });
            applySharedAttr();
            renderPreview();
        });

        $builder.on('change', '.vb-mixed-check', function () {
            $builder.toggleClass('is-mixed', this.checked);
            applySharedAttr();
            renderPreview();
        });

        $builder.on('click', '#vbAddRow', function (e) {
            e.preventDefault();
            addRow(null, true);
            refreshAll();
        });

        $builder.on('change', '.vb-product', function () {
            var $row = $(this).closest('.vb-row');
            var id = String($(this).val() || '').split('&&')[0];
            var product = productsById[id] || null;
            setThumb($row, product);
            applyRowNames($row);
            refreshAll();
            if (product) $row.find('.vb-label').trigger('focus');
        });

        $builder.on('click', '.vb-remove', function (e) {
            e.preventDefault();
            var $row = $(this).closest('.vb-row');
            var $select = $row.find('.vb-product');
            if ($.fn && typeof $.fn.select2 === 'function' && $select.data('select2')) {
                $select.select2('destroy');
            }
            $row.remove();
            refreshAll();
        });

        $builder.on('input change', '.vb-label, .vb-attr', function () {
            if ($(this).hasClass('vb-attr')) refreshPlaceholders();
            renderPreview();
        });

        var savedIds = Array.isArray(window.variantBuilderSavedIds) ? window.variantBuilderSavedIds : [];
        for (var s = 0; s < savedIds.length; s++) {
            if (productsById[String(savedIds[s])]) addRow(savedIds[s], false);
        }
        $shared.trigger('change');
        refreshAll();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initVariantBuilder);
    } else if (window.jQuery) {
        initVariantBuilder();
    } else {
        window.addEventListener('load', initVariantBuilder);
    }
})();
</script>
