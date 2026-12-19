<?php

/**
 * Product variant label helpers.
 *
 * Linked variant products stay in isw_inventory.inventory_variation (unchanged format).
 * Labels (attribute + label per linked product) live in isw_product_meta under the
 * key 'variant_labels' as JSON:
 * {"self":{"attribute":"Color","label":"Red"},"items":[{"id":12,"attribute":"Color","label":"Blue"}]}
 */

if (!function_exists('iswVariantCleanText')) {
    function iswVariantCleanText($value)
    {
        $text = trim(preg_replace('/\s+/u', ' ', strip_tags((string)($value ?? ''))) ?? '');
        if (function_exists('mb_substr')) {
            return mb_substr($text, 0, 50, 'UTF-8');
        }
        return substr($text, 0, 50);
    }
}

if (!function_exists('iswVariantSelectedIds')) {
    /**
     * Extract product ids from posted similarProducts[] values ("id&&title&&thumb&&url").
     */
    function iswVariantSelectedIds($similarProducts)
    {
        $ids = array();
        if (!is_array($similarProducts)) {
            return $ids;
        }
        foreach ($similarProducts as $value) {
            $parts = explode('&&', (string)$value);
            $id = (int)($parts[0] ?? 0);
            if ($id > 0) {
                $ids[$id] = $id;
            }
        }
        return array_values($ids);
    }
}

if (!function_exists('iswDecodeVariantLabels')) {
    function iswDecodeVariantLabels($json)
    {
        $result = array(
            'self' => array('attribute' => '', 'label' => ''),
            'items' => array(),
        );

        $decoded = json_decode((string)($json ?? ''), true);
        if (!is_array($decoded)) {
            return $result;
        }

        if (isset($decoded['self']) && is_array($decoded['self'])) {
            $result['self'] = array(
                'attribute' => iswVariantCleanText($decoded['self']['attribute'] ?? ''),
                'label' => iswVariantCleanText($decoded['self']['label'] ?? ''),
            );
        }

        if (isset($decoded['items']) && is_array($decoded['items'])) {
            foreach ($decoded['items'] as $item) {
                if (!is_array($item)) {
                    continue;
                }
                $id = (int)($item['id'] ?? 0);
                $label = iswVariantCleanText($item['label'] ?? '');
                if ($id <= 0 || $label === '') {
                    continue;
                }
                $result['items'][] = array(
                    'id' => $id,
                    'attribute' => iswVariantCleanText($item['attribute'] ?? ''),
                    'label' => $label,
                );
            }
        }

        return $result;
    }
}

if (!function_exists('iswBuildVariantLabelsJson')) {
    /**
     * Build the variant_labels JSON from raw posted variantLabel[...] fields.
     * Returns '' when nothing is labelled.
     */
    function iswBuildVariantLabelsJson($posted, $selectedIds)
    {
        // The dashboard form router only flattens one array level, so the builder
        // posts labels as one JSON string: {"self":{...},"<id>":{"attribute":..,"label":..}}.
        if (is_string($posted)) {
            $posted = json_decode($posted, true);
        }
        $posted = is_array($posted) ? $posted : array();
        $selected = array();
        foreach ((array)$selectedIds as $id) {
            $selected[(int)$id] = true;
        }

        $self = array('attribute' => '', 'label' => '');
        if (isset($posted['self']) && is_array($posted['self'])) {
            $self = array(
                'attribute' => iswVariantCleanText($posted['self']['attribute'] ?? ''),
                'label' => iswVariantCleanText($posted['self']['label'] ?? ''),
            );
        }

        $items = array();
        foreach ($posted as $key => $row) {
            if ($key === 'self' || !is_array($row)) {
                continue;
            }
            $id = (int)$key;
            if ($id <= 0 || !isset($selected[$id])) {
                continue;
            }
            $label = iswVariantCleanText($row['label'] ?? '');
            if ($label === '') {
                continue;
            }
            $items[] = array(
                'id' => $id,
                'attribute' => iswVariantCleanText($row['attribute'] ?? ''),
                'label' => $label,
            );
        }

        if ($self['label'] === '' && empty($items)) {
            return '';
        }

        return (string)json_encode(array('self' => $self, 'items' => $items), JSON_UNESCAPED_UNICODE);
    }
}

if (!function_exists('iswGetVariantLabelMap')) {
    /**
     * Map of linked variant product id => array('attribute' => .., 'label' => ..) for labelled variants.
     */
    function iswGetVariantLabelMap($json)
    {
        $map = array();
        $data = iswDecodeVariantLabels($json);
        foreach ($data['items'] as $item) {
            $map[(int)$item['id']] = array('attribute' => $item['attribute'], 'label' => $item['label']);
        }
        return $map;
    }
}

if (!function_exists('iswVariantDisplayTitle')) {
    /**
     * Button label when one is set for the variant product, otherwise the product title.
     */
    function iswVariantDisplayTitle($labelMap, $productId, $fallbackTitle)
    {
        $productId = (int)$productId;
        if (isset($labelMap[$productId]) && $labelMap[$productId]['label'] !== '') {
            return (string)$labelMap[$productId]['label'];
        }
        return (string)$fallbackTitle;
    }
}

if (!function_exists('iswVariantSectionHeading')) {
    /**
     * Heading for the variants section: the shared attribute (e.g. "Color") when every
     * labelled variant uses the same one, otherwise the theme's default heading.
     */
    function iswVariantSectionHeading($labelMap, $defaultHeading)
    {
        $attribute = '';
        foreach ($labelMap as $entry) {
            if ($entry['attribute'] === '') {
                continue;
            }
            if ($attribute === '') {
                $attribute = $entry['attribute'];
            } elseif (strcasecmp($attribute, $entry['attribute']) !== 0) {
                return (string)$defaultHeading;
            }
        }
        return ($attribute !== '') ? $attribute : (string)$defaultHeading;
    }
}

/* ------------------------------------------------------------------------
 * Variant group sync
 *
 * Variants form one group: saving any member rewrites inventory_variation and
 * variant_labels on every member so they all list each other.
 * --------------------------------------------------------------------- */

if (!defined('ISW_VARIANT_GROUP_MAX')) {
    define('ISW_VARIANT_GROUP_MAX', 50);
}

if (!function_exists('iswVariantDecodeEntries')) {
    /**
     * Decode an inventory_variation value (base64 JSON [[id,title,thumb,url],...]) into its entries.
     */
    function iswVariantDecodeEntries($raw)
    {
        $decoded = json_decode((string)(base64_decode((string)($raw ?? ''), true) ?: ''), true);
        $entries = array();
        if (!is_array($decoded)) {
            return $entries;
        }
        foreach ($decoded as $entry) {
            if (is_array($entry) && (int)($entry[0] ?? 0) > 0) {
                $entries[] = $entry;
            }
        }
        return $entries;
    }
}

if (!function_exists('iswVariantEntryIds')) {
    function iswVariantEntryIds($raw)
    {
        $ids = array();
        foreach (iswVariantDecodeEntries($raw) as $entry) {
            $ids[(int)$entry[0]] = (int)$entry[0];
        }
        return array_values($ids);
    }
}

if (!function_exists('iswVariantEncodeEntries')) {
    function iswVariantEncodeEntries($entries)
    {
        if (empty($entries)) {
            return '';
        }
        return base64_encode((string)json_encode(array_values($entries), JSON_UNESCAPED_UNICODE));
    }
}

if (!function_exists('iswVariantExpandGroup')) {
    /**
     * Work out the group for product $productId.
     * Group = {product} + selected + everything already linked to them (breadth-first),
     * minus products the admin just removed. $fetchLinks(array $ids) returns array(id => array(linked ids)).
     * Returns array('ok' => bool, 'group' => int[], 'removed' => int[], 'message' => string).
     */
    function iswVariantExpandGroup($productId, $selectedIds, $previousIds, $fetchLinks, $maxSize = ISW_VARIANT_GROUP_MAX, $maxLevels = 5)
    {
        $productId = (int)$productId;
        $selected = array();
        foreach ((array)$selectedIds as $id) {
            $id = (int)$id;
            if ($id > 0 && $id !== $productId) {
                $selected[$id] = $id;
            }
        }
        $removed = array();
        foreach ((array)$previousIds as $id) {
            $id = (int)$id;
            if ($id > 0 && $id !== $productId && !isset($selected[$id])) {
                $removed[$id] = $id;
            }
        }

        $group = array($productId => $productId) + $selected;
        $frontier = array_values($selected);
        for ($level = 0; $level < $maxLevels && !empty($frontier); $level++) {
            $links = $fetchLinks($frontier);
            $next = array();
            foreach ($frontier as $memberId) {
                foreach ((array)($links[$memberId] ?? array()) as $linkedId) {
                    $linkedId = (int)$linkedId;
                    if ($linkedId <= 0 || isset($group[$linkedId]) || isset($removed[$linkedId])) {
                        continue;
                    }
                    $group[$linkedId] = $linkedId;
                    $next[] = $linkedId;
                }
            }
            if (count($group) > $maxSize) {
                return array('ok' => false, 'group' => array(), 'removed' => array(), 'message' => 'A variant group can have at most ' . (int)$maxSize . ' products.');
            }
            $frontier = $next;
        }

        return array('ok' => true, 'group' => array_values($group), 'removed' => array_values($removed), 'message' => '');
    }
}

if (!function_exists('iswVariantMergeLabels')) {
    /**
     * Label per product (product 2 is "Pink" everywhere).
     * $existing: array(id => variant_labels JSON) of group members.
     * $payload: iswDecodeVariantLabels() of the submitted form; authoritative for $formIds
     * (the saving product + its selected variants), so clearing a label in the form clears it.
     * Returns array(id => array('attribute' => .., 'label' => ..)).
     */
    function iswVariantMergeLabels($group, $existing, $payload, $productId, $formIds)
    {
        $labels = array();
        foreach ($group as $id) {
            $labels[(int)$id] = array('attribute' => '', 'label' => '');
        }

        // Entries other members hold about a product, then the product's own "self" entry wins.
        foreach ($existing as $ownerId => $json) {
            $data = iswDecodeVariantLabels($json);
            foreach ($data['items'] as $item) {
                if (isset($labels[$item['id']]) && $labels[$item['id']]['label'] === '') {
                    $labels[$item['id']] = array('attribute' => $item['attribute'], 'label' => $item['label']);
                }
            }
        }
        foreach ($existing as $ownerId => $json) {
            $data = iswDecodeVariantLabels($json);
            if (isset($labels[(int)$ownerId]) && $data['self']['label'] !== '') {
                $labels[(int)$ownerId] = $data['self'];
            }
        }

        $fromForm = array();
        foreach ($payload['items'] as $item) {
            $fromForm[(int)$item['id']] = array('attribute' => $item['attribute'], 'label' => $item['label']);
        }
        $fromForm[(int)$productId] = $payload['self'];
        foreach ((array)$formIds as $id) {
            $id = (int)$id;
            if (isset($labels[$id])) {
                $labels[$id] = $fromForm[$id] ?? array('attribute' => '', 'label' => '');
            }
        }

        return $labels;
    }
}

if (!function_exists('iswVariantLabelsJsonFor')) {
    /**
     * variant_labels JSON for one member: its own label + labels of the given other members.
     */
    function iswVariantLabelsJsonFor($memberId, $otherIds, $labels)
    {
        $self = $labels[(int)$memberId] ?? array('attribute' => '', 'label' => '');
        $items = array();
        foreach ($otherIds as $otherId) {
            $otherId = (int)$otherId;
            if (isset($labels[$otherId]) && $labels[$otherId]['label'] !== '') {
                $items[] = array('id' => $otherId, 'attribute' => $labels[$otherId]['attribute'], 'label' => $labels[$otherId]['label']);
            }
        }
        if ($self['label'] === '' && empty($items)) {
            return '';
        }
        return (string)json_encode(array('self' => $self, 'items' => $items), JSON_UNESCAPED_UNICODE);
    }
}

if (!function_exists('iswVariantUpsertLabels')) {
    function iswVariantUpsertLabels($connection, $productId, $json)
    {
        $productId = (int)$productId;
        $siteId = (int)SITE_ID;
        $safe = mysqli_real_escape_string($connection, (string)$json);
        $check = mysqli_query($connection, "SELECT product_meta_id FROM " . TABLE_PREFIX . "product_meta WHERE product_meta_key='variant_labels' AND product_meta_relation_id={$productId} AND product_meta_site_id={$siteId} LIMIT 1");
        if (!$check) {
            return false;
        }
        if (mysqli_num_rows($check) !== 0) {
            return (bool)mysqli_query($connection, "UPDATE " . TABLE_PREFIX . "product_meta SET product_meta_value='{$safe}' WHERE product_meta_key='variant_labels' AND product_meta_relation_id={$productId} AND product_meta_site_id={$siteId}");
        }
        if ((string)$json === '') {
            return true;
        }
        return (bool)mysqli_query($connection, "INSERT INTO " . TABLE_PREFIX . "product_meta(product_meta_relation_id, product_meta_site_id, product_meta_key, product_meta_value, product_meta_status) VALUES({$productId}, {$siteId}, 'variant_labels', '{$safe}', 1)");
    }
}

if (!function_exists('iswVariantWriteVariation')) {
    function iswVariantWriteVariation($connection, $productId, $raw)
    {
        $productId = (int)$productId;
        $safe = mysqli_real_escape_string($connection, (string)$raw);
        return (bool)mysqli_query($connection, "UPDATE " . TABLE_PREFIX . "inventory INNER JOIN " . TABLE_PREFIX . "product ON product_id = inventory_relation_id SET inventory_variation='{$safe}' WHERE inventory_relation_id={$productId} AND product_site_id=" . (int)SITE_ID);
    }
}

if (!function_exists('iswVariantFetchRawVariations')) {
    /**
     * array(id => raw inventory_variation) for products of this site.
     */
    function iswVariantFetchRawVariations($connection, $ids)
    {
        $ids = array_values(array_filter(array_map('intval', (array)$ids)));
        $rows = array();
        if (empty($ids)) {
            return $rows;
        }
        $res = mysqli_query($connection, "SELECT inventory_relation_id, inventory_variation FROM " . TABLE_PREFIX . "inventory INNER JOIN " . TABLE_PREFIX . "product ON product_id = inventory_relation_id WHERE inventory_relation_id IN (" . implode(',', $ids) . ") AND product_site_id=" . (int)SITE_ID);
        while ($res && ($row = mysqli_fetch_assoc($res))) {
            $rows[(int)$row['inventory_relation_id']] = (string)$row['inventory_variation'];
        }
        return $rows;
    }
}

if (!function_exists('iswSyncVariantGroup')) {
    /**
     * Rewrite variants on every member of the saved product's group (and unlink removed products).
     * Call inside the caller's transaction, after the product/link/inventory rows are written.
     * One write per member: groups are capped at ISW_VARIANT_GROUP_MAX products.
     *
     * @param mysqli $connection
     * @param int    $productId    product being saved
     * @param int[]  $selectedIds  variant ids chosen in the form
     * @param string $labelPayload raw posted variantLabels JSON
     * @param int[]  $previousIds  variant ids the product had before this save
     * @return array('ok' => bool, 'message' => string, 'warning' => string)
     */
    function iswSyncVariantGroup($connection, $productId, $selectedIds, $labelPayload, $previousIds)
    {
        $productId = (int)$productId;
        $siteId = (int)SITE_ID;

        $plan = iswVariantExpandGroup($productId, $selectedIds, $previousIds, function ($ids) use ($connection) {
            $links = array();
            foreach (iswVariantFetchRawVariations($connection, $ids) as $id => $raw) {
                $links[$id] = iswVariantEntryIds($raw);
            }
            return $links;
        });
        $warning = '';
        if (!$plan['ok']) {
            // Too many products linked through existing data (e.g. legacy one-way links):
            // don't block the save, just sync this product with the variants picked in the form.
            $plan = iswVariantExpandGroup($productId, $selectedIds, $previousIds, function ($ids) {
                return array();
            }, PHP_INT_MAX, 0);
            $warning = ' Only the selected variants were linked, because the existing variant group has more than ' . (int)ISW_VARIANT_GROUP_MAX . ' products.';
            if (count($plan['group']) > ISW_VARIANT_GROUP_MAX) {
                return array('ok' => false, 'message' => 'A variant group can have at most ' . (int)ISW_VARIANT_GROUP_MAX . ' products.', 'warning' => '');
            }
        }
        $removed = $plan['removed'];

        // Live product details for the group, in the order: this product, its selection, then the rest.
        $details = array();
        $res = mysqli_query($connection, "SELECT product_id, product_title, product_thumbnail, link_url FROM " . TABLE_PREFIX . "product INNER JOIN " . TABLE_PREFIX . "link ON link_relation_id = product_id WHERE product_id IN (" . implode(',', array_map('intval', $plan['group'])) . ") AND product_site_id={$siteId} AND link_site_id={$siteId} AND link_type='product' AND link_status=200");
        if (!$res) {
            error_log('iswSyncVariantGroup: details query failed');
            return array('ok' => false, 'message' => 'Could not load variant products.', 'warning' => '');
        }
        while ($row = mysqli_fetch_assoc($res)) {
            $details[(int)$row['product_id']] = array((string)$row['product_id'], (string)$row['product_title'], (string)$row['product_thumbnail'], (string)$row['link_url']);
        }
        $group = array();
        foreach ($plan['group'] as $id) {
            if (isset($details[$id]) || $id === $productId) {
                $group[] = (int)$id;
            }
        }

        // Existing labels of members and removed products.
        $existing = array();
        $metaIds = array_merge($group, $removed);
        $res = mysqli_query($connection, "SELECT product_meta_relation_id, product_meta_value FROM " . TABLE_PREFIX . "product_meta WHERE product_meta_key='variant_labels' AND product_meta_relation_id IN (" . implode(',', array_map('intval', $metaIds)) . ") AND product_meta_site_id={$siteId}");
        while ($res && ($row = mysqli_fetch_assoc($res))) {
            $existing[(int)$row['product_meta_relation_id']] = (string)$row['product_meta_value'];
        }
        $memberExisting = array_intersect_key($existing, array_flip($group));

        $formIds = array_merge(array($productId), array_map('intval', (array)$selectedIds));
        $payload = iswDecodeVariantLabels(iswBuildVariantLabelsJson($labelPayload, $selectedIds));
        $labels = iswVariantMergeLabels($group, $memberExisting, $payload, $productId, $formIds);

        // Write every member.
        foreach ($group as $memberId) {
            $entries = array();
            $others = array();
            foreach ($group as $otherId) {
                if ($otherId !== $memberId && isset($details[$otherId])) {
                    $entries[] = $details[$otherId];
                    $others[] = $otherId;
                }
            }
            if (!iswVariantWriteVariation($connection, $memberId, iswVariantEncodeEntries($entries))
                || !iswVariantUpsertLabels($connection, $memberId, iswVariantLabelsJsonFor($memberId, $others, $labels))) {
                error_log('iswSyncVariantGroup: write failed for product ' . $memberId);
                return array('ok' => false, 'message' => 'Could not update linked variant products.', 'warning' => '');
            }
        }

        // Unlink removed products from the group; they keep links among themselves.
        if (!empty($removed)) {
            $inGroup = array_flip($group);
            foreach (iswVariantFetchRawVariations($connection, $removed) as $removedId => $raw) {
                $kept = array();
                foreach (iswVariantDecodeEntries($raw) as $entry) {
                    if (!isset($inGroup[(int)$entry[0]])) {
                        $kept[] = $entry;
                    }
                }
                $data = iswDecodeVariantLabels($existing[$removedId] ?? '');
                $keptItems = array();
                foreach ($data['items'] as $item) {
                    if (!isset($inGroup[$item['id']])) {
                        $keptItems[] = $item;
                    }
                }
                $labelsJson = ($data['self']['label'] === '' && empty($keptItems)) ? '' : (string)json_encode(array('self' => $data['self'], 'items' => $keptItems), JSON_UNESCAPED_UNICODE);
                if (!iswVariantWriteVariation($connection, $removedId, iswVariantEncodeEntries($kept))
                    || !iswVariantUpsertLabels($connection, $removedId, $labelsJson)) {
                    error_log('iswSyncVariantGroup: unlink failed for product ' . $removedId);
                    return array('ok' => false, 'message' => 'Could not update removed variant products.', 'warning' => '');
                }
            }
        }

        return array('ok' => true, 'message' => '', 'warning' => $warning);
    }
}
