<?php

/**
 * Product add-on helpers.
 *
 * Add-ons live in isw_inventory.inventory_addons as base64 JSON [[id,title,thumb,url],...]
 * (storefronts only read the ids). The site-wide default list for new products lives in
 * isw_site_configuration under the key 'product_default_addons' (same format).
 */

if (!function_exists('iswAddonDecodeEntries')) {
    /**
     * Decode an inventory_addons value into entries keyed by product id.
     * Accepts both the full "id&&title&&thumb&&url" split format and legacy bare ids.
     */
    function iswAddonDecodeEntries($raw)
    {
        $entries = array();
        $decoded = json_decode((string)(base64_decode((string)($raw ?? ''), true) ?: ''), true);
        if (!is_array($decoded)) {
            return $entries;
        }
        foreach ($decoded as $entry) {
            $entry = is_array($entry) ? $entry : array($entry);
            $id = (int)($entry[0] ?? 0);
            if ($id > 0 && !isset($entries[$id])) {
                $entries[$id] = array_map('strval', array_values($entry));
            }
        }
        return $entries;
    }
}

if (!function_exists('iswAddonEncodeEntries')) {
    function iswAddonEncodeEntries($entries)
    {
        if (empty($entries)) {
            return '';
        }
        return base64_encode((string)json_encode(array_values($entries), JSON_UNESCAPED_UNICODE));
    }
}

if (!function_exists('iswAddonEntriesFromPost')) {
    /**
     * Parse posted addOnProducts[] values ("id&&title&&thumb&&url") into unique entries keyed by id.
     */
    function iswAddonEntriesFromPost($values)
    {
        $entries = array();
        if (!is_array($values)) {
            return $entries;
        }
        foreach ($values as $value) {
            $parts = explode('&&', (string)$value);
            $id = (int)($parts[0] ?? 0);
            if ($id > 0 && !isset($entries[$id])) {
                $parts[0] = (string)$id;
                $entries[$id] = $parts;
            }
        }
        return $entries;
    }
}

if (!function_exists('iswAddonMergeEntries')) {
    /**
     * Keep existing add-ons (in order), append new ones, never add a product as its own add-on.
     * Returns array('raw' => base64 JSON, 'changed' => bool).
     */
    function iswAddonMergeEntries($existingRaw, $newEntries, $excludeId)
    {
        $excludeId = (int)$excludeId;
        $merged = iswAddonDecodeEntries($existingRaw);
        $changed = false;
        foreach ($newEntries as $id => $entry) {
            $id = (int)$id;
            if ($id <= 0 || $id === $excludeId || isset($merged[$id])) {
                continue;
            }
            $merged[$id] = $entry;
            $changed = true;
        }
        return array('raw' => iswAddonEncodeEntries($merged), 'changed' => $changed);
    }
}

if (!function_exists('iswApplyAddonsToProducts')) {
    /**
     * Merge $entries into the add-ons of every product of this site ('all') or of one
     * product category ('category'), except the current product.
     * Call inside the caller's transaction. Returns array('ok' => bool, 'count' => int).
     */
    function iswApplyAddonsToProducts($connection, $entries, $scope, $categoryId, $currentProductId)
    {
        $result = array('ok' => true, 'count' => 0);
        if (empty($entries) || ($scope !== 'all' && $scope !== 'category')) {
            return $result;
        }
        $siteId = (int)SITE_ID;
        $categoryId = (int)$categoryId;
        $currentProductId = (int)$currentProductId;
        if ($scope === 'category' && $categoryId <= 0) {
            return array('ok' => false, 'count' => 0);
        }

        // Ids are int-cast, so a plain query is safe (avoids mysqli_stmt_get_result, which needs mysqlnd).
        $res = mysqli_query($connection, "SELECT inventory_relation_id, inventory_addons FROM " . TABLE_PREFIX . "inventory INNER JOIN " . TABLE_PREFIX . "product ON product_id = inventory_relation_id"
            . " WHERE product_site_id = {$siteId} AND product_type = 'product' AND product_id != {$currentProductId}"
            . (($scope === 'category') ? " AND product_category = {$categoryId}" : '')
            . " ORDER BY inventory_id ASC");
        if (!$res) {
            error_log('iswApplyAddonsToProducts: select failed');
            return array('ok' => false, 'count' => 0);
        }
        $targets = array();
        while ($row = mysqli_fetch_assoc($res)) {
            $targets[(int)$row['inventory_relation_id']] = (string)$row['inventory_addons'];
        }

        if (empty($targets)) {
            return $result;
        }

        $update = mysqli_prepare($connection, "UPDATE " . TABLE_PREFIX . "inventory INNER JOIN " . TABLE_PREFIX . "product ON product_id = inventory_relation_id SET inventory_addons = ? WHERE inventory_relation_id = ? AND product_site_id = ?");
        if (!$update) {
            error_log('iswApplyAddonsToProducts: prepare update failed');
            return array('ok' => false, 'count' => 0);
        }
        $raw = '';
        $targetId = 0;
        mysqli_stmt_bind_param($update, 'sii', $raw, $targetId, $siteId);
        foreach ($targets as $targetId => $existingRaw) {
            $merge = iswAddonMergeEntries($existingRaw, $entries, $targetId);
            if (!$merge['changed']) {
                continue;
            }
            $raw = $merge['raw'];
            if (!mysqli_stmt_execute($update)) {
                mysqli_stmt_close($update);
                error_log('iswApplyAddonsToProducts: update failed for product ' . (int)$targetId);
                return array('ok' => false, 'count' => 0);
            }
            $result['count']++;
        }
        mysqli_stmt_close($update);

        return $result;
    }
}

if (!function_exists('iswGetDefaultAddonsRaw')) {
    function iswGetDefaultAddonsRaw($connection)
    {
        $res = mysqli_query($connection, "SELECT site_configuration_value FROM " . TABLE_PREFIX . "site_configuration WHERE site_configuration_key='product_default_addons' AND site_configuration_site_id=" . (int)SITE_ID . " AND site_configuration_status=1 ORDER BY site_configuration_id DESC LIMIT 1");
        $row = $res ? mysqli_fetch_assoc($res) : null;
        return $row ? (string)$row['site_configuration_value'] : '';
    }
}

if (!function_exists('iswSaveDefaultAddons')) {
    /**
     * Save the default add-ons for new products (an empty list clears the default).
     */
    function iswSaveDefaultAddons($connection, $entries)
    {
        $siteId = (int)SITE_ID;
        $safe = mysqli_real_escape_string($connection, iswAddonEncodeEntries($entries));
        $check = mysqli_query($connection, "SELECT site_configuration_id FROM " . TABLE_PREFIX . "site_configuration WHERE site_configuration_key='product_default_addons' AND site_configuration_site_id={$siteId} LIMIT 1");
        if (!$check) {
            return false;
        }
        if (mysqli_num_rows($check) !== 0) {
            return (bool)mysqli_query($connection, "UPDATE " . TABLE_PREFIX . "site_configuration SET site_configuration_value='{$safe}', site_configuration_status=1 WHERE site_configuration_key='product_default_addons' AND site_configuration_site_id={$siteId}");
        }
        return (bool)mysqli_query($connection, "INSERT INTO " . TABLE_PREFIX . "site_configuration(site_configuration_site_id, site_configuration_key, site_configuration_value, site_configuration_status) VALUES({$siteId}, 'product_default_addons', '{$safe}', 1)");
    }
}

if (!function_exists('iswAddonScopeFromPost')) {
    /**
     * Allow-listed add-on scope from the form.
     */
    function iswAddonScopeFromPost($value)
    {
        $value = (string)($value ?? '');
        return in_array($value, array('this', 'all', 'category'), true) ? $value : 'this';
    }
}
