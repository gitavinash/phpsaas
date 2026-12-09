<?php

/**
 * V3 Appearance: Navigation & Menu Management API Endpoint
 * Path: /api/v3/appearance/menu.php
 * Route: /api/v3/appearance/menu/
 */

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$docRoot = !empty($_SERVER['DOCUMENT_ROOT']) ? rtrim((string) $_SERVER['DOCUMENT_ROOT'], '/') : dirname(__DIR__, 3);
if (!isset($connection)) {
    if (file_exists($docRoot . '/lib/modules/siteStatus.php')) {
        require_once $docRoot . '/lib/modules/siteStatus.php';
    } elseif (file_exists($docRoot . '/config.php')) {
        require_once $docRoot . '/config.php';
        if (file_exists($docRoot . '/lib/modules/connection.php')) {
            require_once $docRoot . '/lib/modules/connection.php';
        }
    }
}
if (!defined('LOGIN_CHECK') && file_exists($docRoot . '/lib/configuration/index.php')) {
    require_once $docRoot . '/lib/configuration/index.php';
}

require_once LOGIN_CHECK;

$tblPrefix  = defined('TABLE_PREFIX') ? (string) TABLE_PREFIX : 'isw_';
$siteId     = defined('SITE_ID') ? (int) SITE_ID : 0;
$accessType = isset($site_access_type) ? strtolower(trim((string) $site_access_type)) : 'visitor';

$isPrivilegedUser = in_array($accessType, ['administrator', 'admin', 'superadmin', 'operations', 'owner', 'author'], true);

function mnApiRespond(int $httpCode, array $payload): void
{
    http_response_code($httpCode);
    echo json_encode($payload, JSON_UNESCAPED_SLASHES);
    exit;
}

if ($siteId <= 0) {
    mnApiRespond(400, ['status' => 'error', 'msg' => 'Invalid website context.']);
}

function mnSlugifyKey(string $name): string
{
    $slug = strtolower(trim($name));
    $slug = preg_replace('/[^a-z0-9_\s-]+/', '', $slug);
    $slug = preg_replace('/[\s-]+/', '_', $slug);
    $slug = trim($slug, '_');
    return $slug;
}

function mnLabelFromKey(string $key): string
{
    $defaults = [
        'main_header'     => 'Main Header',
        'header_menu_cta' => 'Header Menu CTA',
        'footer_1'        => 'Footer 1',
        'footer_2'        => 'Footer 2',
        'footer_3'        => 'Footer 3',
        'footer_4'        => 'Footer 4',
    ];
    if (isset($defaults[$key])) {
        return $defaults[$key];
    }
    return ucwords(str_replace('_', ' ', $key));
}

function mnSanitizeItems($items, int $depth = 1): array
{
    if (!is_array($items) || $depth > 3) {
        return [];
    }
    $clean = [];
    foreach ($items as $item) {
        if (!is_array($item)) {
            continue;
        }
        $label = trim((string) ($item['label'] ?? 'Untitled'));
        $url   = trim((string) ($item['url'] ?? ''));
        $node  = [
            'label'    => $label !== '' ? $label : 'Untitled',
            'url'      => $url,
            'children' => mnSanitizeItems($item['children'] ?? [], $depth + 1),
        ];
        $clean[] = $node;
    }
    return $clean;
}

function mnBuildPositions(mysqli $connection, string $tblPrefix, int $siteId): array
{
    $defaultOrder = ['main_header', 'header_menu_cta', 'footer_1', 'footer_2', 'footer_3', 'footer_4'];
    $positions = [];
    foreach ($defaultOrder as $k) {
        $positions[$k] = [
            'key'        => $k,
            'label'      => mnLabelFromKey($k),
            'is_default' => true,
        ];
    }

    $cfgTable = $tblPrefix . 'site_configuration';
    $sql = "SELECT site_configuration_key
            FROM `{$cfgTable}`
            WHERE site_configuration_key LIKE 'site_nav_%'
              AND site_configuration_status = 1
              AND site_configuration_site_id = {$siteId}
            ORDER BY site_configuration_id ASC";
    $res = @mysqli_query($connection, $sql);
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $rawKey = (string) ($row['site_configuration_key'] ?? '');
            $key = substr($rawKey, strlen('site_nav_'));
            if ($key !== '' && !isset($positions[$key])) {
                $positions[$key] = [
                    'key'        => $key,
                    'label'      => mnLabelFromKey($key),
                    'is_default' => false,
                ];
            }
        }
    }

    return array_values($positions);
}

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$cfgTable = $tblPrefix . 'site_configuration';

if ($method === 'GET') {
    $rawName = trim((string) ($_GET['name'] ?? 'main_header'));
    $posKey  = mnSlugifyKey($rawName);
    if ($posKey === '') {
        $posKey = 'main_header';
    }
    $configKey = 'site_nav_' . $posKey;

    // Fetch menu items for selected position
    $items = [];
    $stmt = $connection->prepare(
        "SELECT site_configuration_value
         FROM `{$cfgTable}`
         WHERE site_configuration_key = ?
           AND site_configuration_status = 1
           AND site_configuration_site_id = ?
         LIMIT 1"
    );
    if ($stmt) {
        $stmt->bind_param('si', $configKey, $siteId);
        $stmt->execute();
        $stmt->bind_result($valJson);
        if ($stmt->fetch() && is_string($valJson) && $valJson !== '') {
            $decoded = json_decode($valJson, true);
            if (is_array($decoded)) {
                $items = mnSanitizeItems($decoded);
            }
        }
        $stmt->close();
    }

    // Include sources if not strictly requesting items only
    $includeSources = !isset($_GET['items_only']) || $_GET['items_only'] !== '1';
    $sources = null;
    if ($includeSources) {
        $catTable  = $tblPrefix . 'category';
        $linkTable = $tblPrefix . 'link';
        $pageTable = $tblPrefix . 'page';
        $tagTable  = $tblPrefix . 'tag';

        $categories = [];
        $sqlCat = "SELECT c.category_id, c.category_title, l.link_url
                   FROM `{$catTable}` c
                   JOIN `{$linkTable}` l
                     ON c.category_id = l.link_relation_id
                    AND l.link_type = 'category'
                    AND l.link_status = 200
                    AND l.link_site_id = {$siteId}
                   WHERE c.category_site_id = {$siteId}
                   GROUP BY c.category_id, c.category_title, l.link_url
                   ORDER BY c.category_id DESC";
        $resCat = @mysqli_query($connection, $sqlCat);
        if ($resCat) {
            while ($r = mysqli_fetch_assoc($resCat)) {
                $title = trim((string) ($r['category_title'] ?? ''));
                if ($title === '' || strtolower($title) === 'uncategorized') {
                    continue;
                }
                $categories[] = [
                    'id'    => (int) $r['category_id'],
                    'label' => $title,
                    'url'   => (string) ($r['link_url'] ?? ''),
                ];
            }
        }

        $pages = [];
        $sqlPage = "SELECT p.page_id, p.page_title, l.link_url
                    FROM `{$pageTable}` p
                    JOIN `{$linkTable}` l
                      ON p.page_id = l.link_relation_id
                     AND l.link_type = 'page'
                     AND l.link_status = 200
                     AND l.link_site_id = {$siteId}
                    WHERE p.page_site_id = {$siteId}
                    GROUP BY p.page_id, p.page_title, l.link_url
                    ORDER BY p.page_id DESC";
        $resPage = @mysqli_query($connection, $sqlPage);
        if ($resPage) {
            while ($r = mysqli_fetch_assoc($resPage)) {
                $title = trim((string) ($r['page_title'] ?? ''));
                if ($title === '') {
                    continue;
                }
                $pages[] = [
                    'id'    => (int) $r['page_id'],
                    'label' => $title,
                    'url'   => (string) ($r['link_url'] ?? ''),
                ];
            }
        }

        $tags = [];
        $sqlTag = "SELECT tag_title, COUNT(*) AS tag_count
                   FROM `{$tagTable}`
                   WHERE tag_site_id = {$siteId}
                   GROUP BY tag_title
                   ORDER BY tag_count DESC";
        $resTag = @mysqli_query($connection, $sqlTag);
        if ($resTag) {
            while ($r = mysqli_fetch_assoc($resTag)) {
                $rawTitle = trim((string) ($r['tag_title'] ?? ''));
                if ($rawTitle === '') {
                    continue;
                }
                $slug = strtolower(preg_replace('/\s+/', '-', $rawTitle));
                $tags[] = [
                    'label' => ucwords($rawTitle),
                    'url'   => '/tag/' . $slug . '/',
                    'count' => (int) ($r['tag_count'] ?? 0),
                ];
            }
        }

        $sources = [
            'categories' => $categories,
            'pages'      => $pages,
            'tags'       => $tags,
        ];
    }

    mnApiRespond(200, [
        'status' => 200,
        'data'   => [
            'position_key' => $posKey,
            'positions'    => mnBuildPositions($connection, $tblPrefix, $siteId),
            'items'        => $items,
            'sources'      => $sources,
        ],
    ]);
}

if (in_array($method, ['POST', 'PUT', 'DELETE'], true)) {
    if (!$isPrivilegedUser) {
        mnApiRespond(403, ['status' => 'error', 'msg' => 'You do not have permission to manage menus.']);
    }

    $rawBody = file_get_contents('php://input');
    $payload = json_decode((string) $rawBody, true);
    if (!is_array($payload)) {
        $payload = $_POST;
    }

    $action = strtolower(trim((string) ($payload['action'] ?? '')));
    if ($action === '') {
        if ($method === 'PUT') {
            $action = 'rename';
        } elseif ($method === 'DELETE') {
            $action = 'delete';
        } else {
            $action = 'save';
        }
    }

    $defaultKeys = ['main_header', 'header_menu_cta', 'footer_1', 'footer_2', 'footer_3', 'footer_4'];

    if ($action === 'rename') {
        $oldName = (string) ($payload['old_position'] ?? '');
        $newName = (string) ($payload['new_position'] ?? '');
        $oldKey  = mnSlugifyKey($oldName);
        $newKey  = mnSlugifyKey($newName);

        if ($oldKey === '' || $newKey === '') {
            mnApiRespond(400, ['status' => 'error', 'msg' => 'Please enter a valid menu name.']);
        }
        if (in_array($oldKey, $defaultKeys, true)) {
            mnApiRespond(400, ['status' => 'error', 'msg' => 'Default theme positions cannot be renamed.']);
        }

        $oldCfgKey = 'site_nav_' . $oldKey;
        $newCfgKey = 'site_nav_' . $newKey;

        $stmt = $connection->prepare(
            "UPDATE `{$cfgTable}`
             SET site_configuration_key = ?, site_configuration_update = NOW()
             WHERE site_configuration_key = ? AND site_configuration_site_id = ?"
        );
        if (!$stmt) {
            mnApiRespond(500, ['status' => 'error', 'msg' => 'Unable to rename menu position.']);
        }
        $stmt->bind_param('ssi', $newCfgKey, $oldCfgKey, $siteId);
        $ok = $stmt->execute();
        $stmt->close();

        if (!$ok) {
            mnApiRespond(500, ['status' => 'error', 'msg' => 'Failed to rename menu position.']);
        }

        mnApiRespond(200, [
            'status' => 200,
            'msg'    => 'Menu position renamed successfully.',
            'data'   => [
                'position_key' => $newKey,
                'positions'    => mnBuildPositions($connection, $tblPrefix, $siteId),
            ],
        ]);
    }

    if ($action === 'delete') {
        $posName = (string) ($payload['position'] ?? '');
        $posKey  = mnSlugifyKey($posName);

        if ($posKey === '') {
            mnApiRespond(400, ['status' => 'error', 'msg' => 'Invalid menu position.']);
        }
        if (in_array($posKey, $defaultKeys, true)) {
            mnApiRespond(400, ['status' => 'error', 'msg' => 'Default theme positions cannot be deleted.']);
        }

        $cfgKey = 'site_nav_' . $posKey;
        $stmt = $connection->prepare(
            "DELETE FROM `{$cfgTable}` WHERE site_configuration_key = ? AND site_configuration_site_id = ?"
        );
        if (!$stmt) {
            mnApiRespond(500, ['status' => 'error', 'msg' => 'Unable to delete menu position.']);
        }
        $stmt->bind_param('si', $cfgKey, $siteId);
        $ok = $stmt->execute();
        $stmt->close();

        if (!$ok) {
            mnApiRespond(500, ['status' => 'error', 'msg' => 'Failed to delete menu position.']);
        }

        mnApiRespond(200, [
            'status' => 200,
            'msg'    => 'Menu position deleted successfully.',
            'data'   => [
                'positions' => mnBuildPositions($connection, $tblPrefix, $siteId),
            ],
        ]);
    }

    // Save / Update menu items for position
    $positionName = trim((string) ($payload['position'] ?? ''));
    $posKey       = mnSlugifyKey($positionName);
    if ($posKey === '') {
        mnApiRespond(400, ['status' => 'error', 'msg' => 'Please select a valid menu position.']);
    }

    $items    = mnSanitizeItems($payload['items'] ?? []);
    $menuJson = json_encode($items, JSON_UNESCAPED_SLASHES);
    if ($menuJson === false) {
        mnApiRespond(400, ['status' => 'error', 'msg' => 'Failed to encode menu structure.']);
    }

    $cfgKey = 'site_nav_' . $posKey;
    $existingId = 0;
    $stmtChk = $connection->prepare(
        "SELECT site_configuration_id
         FROM `{$cfgTable}`
         WHERE site_configuration_key = ? AND site_configuration_site_id = ? AND site_configuration_status = 1
         LIMIT 1"
    );
    if ($stmtChk) {
        $stmtChk->bind_param('si', $cfgKey, $siteId);
        $stmtChk->execute();
        $stmtChk->bind_result($existingId);
        $hasRow = $stmtChk->fetch();
        $stmtChk->close();
    } else {
        $hasRow = false;
    }

    if ($hasRow && $existingId > 0) {
        $stmtUpd = $connection->prepare(
            "UPDATE `{$cfgTable}`
             SET site_configuration_value = ?, site_configuration_status = 1, site_configuration_update = NOW()
             WHERE site_configuration_id = ? AND site_configuration_site_id = ?"
        );
        if (!$stmtUpd) {
            mnApiRespond(500, ['status' => 'error', 'msg' => 'Database error while updating menu.']);
        }
        $stmtUpd->bind_param('sii', $menuJson, $existingId, $siteId);
        $ok = $stmtUpd->execute();
        $stmtUpd->close();
        $msg = mnLabelFromKey($posKey) . ' updated successfully.';
    } else {
        $stmtIns = $connection->prepare(
            "INSERT INTO `{$cfgTable}` (site_configuration_site_id, site_configuration_key, site_configuration_value, site_configuration_status, site_configuration_global)
             VALUES (?, ?, ?, 1, 0)"
        );
        if (!$stmtIns) {
            mnApiRespond(500, ['status' => 'error', 'msg' => 'Database error while creating menu.']);
        }
        $stmtIns->bind_param('iss', $siteId, $cfgKey, $menuJson);
        $ok = $stmtIns->execute();
        $stmtIns->close();
        $msg = mnLabelFromKey($posKey) . ' created successfully.';
    }

    if (!$ok) {
        mnApiRespond(500, ['status' => 'error', 'msg' => 'Failed to save menu items.']);
    }

    mnApiRespond(200, [
        'status' => 200,
        'msg'    => $msg,
        'data'   => [
            'position_key' => $posKey,
            'positions'    => mnBuildPositions($connection, $tblPrefix, $siteId),
            'items'        => $items,
        ],
    ]);
}

mnApiRespond(405, ['status' => 'error', 'msg' => 'Method not allowed.']);
