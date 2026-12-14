<?php

/**
 * Shared ChatGPT (OpenAI) API Key Resolver & Configuration Sync Helper
 * Path: /lib/modules/chatgpt.php
 */

if (!function_exists('iswChatGptAllowedModels')) {
    /**
     * Allowed OpenAI chat models supporting structured JSON outputs.
     */
    function iswChatGptAllowedModels(): array
    {
        return [
            'gpt-4o-mini',
            'gpt-4o',
            'gpt-4.1-mini',
            'gpt-4.1',
            'gpt-4.1-nano',
        ];
    }
}

if (!function_exists('iswMaskChatGptKey')) {
    /**
     * Mask an OpenAI API key for safe UI display.
     */
    function iswMaskChatGptKey(string $apiKey): string
    {
        $trimmed = trim($apiKey);
        $len = strlen($trimmed);
        if ($len === 0) {
            return '';
        }
        if ($len <= 12) {
            return str_repeat('*', max(4, $len - 4)) . substr($trimmed, -4);
        }
        return substr($trimmed, 0, 7) . str_repeat('*', 12) . substr($trimmed, -4);
    }
}

if (!function_exists('iswResolveSiteIdForChatGpt')) {
    /**
     * Resolve active tenant site_id from argument, SITE_ID constant, or HTTP host.
     */
    function iswResolveSiteIdForChatGpt($connection = null, int $siteId = 0): int
    {
        if ($siteId > 0) {
            return $siteId;
        }
        if (defined('SITE_ID') && (int)SITE_ID > 0) {
            return (int)SITE_ID;
        }
        if (!$connection || !($connection instanceof mysqli)) {
            return 0;
        }
        $tblPrefix = defined('TABLE_PREFIX') ? TABLE_PREFIX : 'isw_';
        $host = $_SERVER['HTTP_HOST'] ?? '';
        $host = preg_replace('/:\d+$/', '', (string)$host);
        if ($host === '') {
            return 0;
        }
        $escHost = mysqli_real_escape_string($connection, $host);
        $q = @mysqli_query(
            $connection,
            "SELECT site_id FROM {$tblPrefix}site WHERE site_domain = '{$escHost}' OR site_url LIKE '%{$escHost}%' LIMIT 1"
        );
        if ($q && ($row = mysqli_fetch_assoc($q))) {
            return (int)($row['site_id'] ?? 0);
        }
        return 0;
    }
}

if (!function_exists('iswFetchSiteConfigRows')) {
    /**
     * Fetch active site_configuration rows for a given site and key list.
     */
    function iswFetchSiteConfigRows($connection, int $siteId, array $keys): array
    {
        if (!$connection || !($connection instanceof mysqli) || $siteId <= 0 || empty($keys)) {
            return [];
        }
        $tblPrefix = defined('TABLE_PREFIX') ? TABLE_PREFIX : 'isw_';
        $escapedKeys = array_map(static function ($k) use ($connection) {
            return "'" . mysqli_real_escape_string($connection, (string)$k) . "'";
        }, $keys);
        $inClause = implode(',', $escapedKeys);

        $sql = "SELECT site_configuration_key, site_configuration_value
                FROM {$tblPrefix}site_configuration
                WHERE site_configuration_site_id = {$siteId}
                  AND site_configuration_key IN ({$inClause})
                  AND site_configuration_status = 1";
        $res = @mysqli_query($connection, $sql);
        $map = [];
        if ($res) {
            while ($row = mysqli_fetch_assoc($res)) {
                $map[$row['site_configuration_key']] = (string)$row['site_configuration_value'];
            }
        }
        return $map;
    }
}

if (!function_exists('iswUpsertSiteConfig')) {
    /**
     * Insert or update a site_configuration key for a tenant site.
     */
    function iswUpsertSiteConfig($connection, int $siteId, string $key, string $value, int $status = 1): bool
    {
        if (!$connection || !($connection instanceof mysqli) || $siteId <= 0 || $key === '') {
            return false;
        }
        $tblPrefix = defined('TABLE_PREFIX') ? TABLE_PREFIX : 'isw_';
        $escKey = mysqli_real_escape_string($connection, $key);
        $escVal = mysqli_real_escape_string($connection, $value);
        $statusInt = $status === 1 ? 1 : 0;

        $sql = "INSERT INTO {$tblPrefix}site_configuration
                (site_configuration_site_id, site_configuration_key, site_configuration_value, site_configuration_status)
                VALUES ({$siteId}, '{$escKey}', '{$escVal}', {$statusInt})
                ON DUPLICATE KEY UPDATE
                    site_configuration_value = '{$escVal}',
                    site_configuration_status = {$statusInt}";
        return (bool)@mysqli_query($connection, $sql);
    }
}

if (!function_exists('iswFetchDefaultOwnerChatGptKey')) {
    /**
     * Fetch owner/parent site's default chat_gpt_api if current site relies on inheritance.
     */
    function iswFetchDefaultOwnerChatGptKey($connection, int $siteId): string
    {
        if (!$connection || !($connection instanceof mysqli) || $siteId <= 0) {
            return '';
        }
        $tblPrefix = defined('TABLE_PREFIX') ? TABLE_PREFIX : 'isw_';
        $qOwner = @mysqli_query(
            $connection,
            "SELECT site_owner_id FROM {$tblPrefix}site WHERE site_id = {$siteId} LIMIT 1"
        );
        $ownerId = 0;
        if ($qOwner && ($rOwner = mysqli_fetch_assoc($qOwner))) {
            $ownerId = (int)($rOwner['site_owner_id'] ?? 0);
        }
        if ($ownerId <= 0 || $ownerId === $siteId) {
            return '';
        }
        $ownerCfg = iswFetchSiteConfigRows($connection, $ownerId, ['chat_gpt_api']);
        return trim((string)($ownerCfg['chat_gpt_api'] ?? ''));
    }
}

if (!function_exists('iswSyncChatGptConfigState')) {
    /**
     * Keep chat_gpt_api synchronized with the custom ChatGPT integration state.
     * Preserves any pre-existing default key in chatgpt_default_api_backup so
     * disabling or restoring cleanly brings back the platform/site default.
     */
    function iswSyncChatGptConfigState($connection, int $siteId, bool $isActive): array
    {
        if (!$connection || !($connection instanceof mysqli) || $siteId <= 0) {
            return ['mode' => 'default', 'api_key' => ''];
        }
        $tblPrefix = defined('TABLE_PREFIX') ? TABLE_PREFIX : 'isw_';
        $cfg = iswFetchSiteConfigRows($connection, $siteId, [
            'chatgpt_custom_api_key',
            'chatgpt_default_api_backup',
            'chat_gpt_api',
        ]);

        $customKey = trim((string)($cfg['chatgpt_custom_api_key'] ?? ''));
        $currentKey = trim((string)($cfg['chat_gpt_api'] ?? ''));
        $hasBackup = array_key_exists('chatgpt_default_api_backup', $cfg);
        $backupKey = trim((string)($cfg['chatgpt_default_api_backup'] ?? ''));

        if ($isActive && $customKey !== '') {
            if (!$hasBackup && $currentKey !== '' && $currentKey !== $customKey) {
                iswUpsertSiteConfig($connection, $siteId, 'chatgpt_default_api_backup', $currentKey, 1);
            }
            iswUpsertSiteConfig($connection, $siteId, 'chat_gpt_api', $customKey, 1);
            return ['mode' => 'custom', 'api_key' => $customKey];
        }

        if ($hasBackup && $backupKey !== '') {
            iswUpsertSiteConfig($connection, $siteId, 'chat_gpt_api', $backupKey, 1);
            return ['mode' => 'default', 'api_key' => $backupKey];
        }

        if (array_key_exists('chat_gpt_api', $cfg) && $customKey !== '' && $currentKey === $customKey) {
            @mysqli_query(
                $connection,
                "UPDATE {$tblPrefix}site_configuration
                 SET site_configuration_status = 0
                 WHERE site_configuration_site_id = {$siteId}
                   AND site_configuration_key = 'chat_gpt_api'"
            );
        }

        $ownerDefault = iswFetchDefaultOwnerChatGptKey($connection, $siteId);
        return ['mode' => 'default', 'api_key' => $ownerDefault !== '' ? $ownerDefault : $currentKey];
    }
}

if (!function_exists('iswResolveChatGptConfig')) {
    /**
     * Resolve effective ChatGPT API key and model for the active tenant site.
     */
    function iswResolveChatGptConfig($connection = null, int $siteId = 0): array
    {
        $resolvedSiteId = iswResolveSiteIdForChatGpt($connection, $siteId);
        $allowedModels = iswChatGptAllowedModels();
        $defaultModel = 'gpt-4o-mini';

        if ($connection && ($connection instanceof mysqli) && $resolvedSiteId > 0) {
            $cfg = iswFetchSiteConfigRows($connection, $resolvedSiteId, [
                'enable_chatgpt_api',
                'chatgpt_custom_api_key',
                'chatgpt_model',
                'chat_gpt_api',
                'chatgpt_default_api_backup',
            ]);

            $model = trim((string)($cfg['chatgpt_model'] ?? ''));
            if (!in_array($model, $allowedModels, true)) {
                $model = $defaultModel;
            }

            $isCustomEnabled = ($cfg['enable_chatgpt_api'] ?? '0') === '1';
            $customKey = trim((string)($cfg['chatgpt_custom_api_key'] ?? ''));

            if ($isCustomEnabled && $customKey !== '') {
                return [
                    'api_key' => $customKey,
                    'model'   => $model,
                    'source'  => 'custom',
                ];
            }

            $backupKey = trim((string)($cfg['chatgpt_default_api_backup'] ?? ''));
            if ($backupKey !== '') {
                return [
                    'api_key' => $backupKey,
                    'model'   => $defaultModel,
                    'source'  => 'default',
                ];
            }

            $siteKey = trim((string)($cfg['chat_gpt_api'] ?? ''));
            if ($siteKey !== '' && $siteKey !== $customKey) {
                return [
                    'api_key' => $siteKey,
                    'model'   => $defaultModel,
                    'source'  => 'default',
                ];
            }

            $ownerKey = iswFetchDefaultOwnerChatGptKey($connection, $resolvedSiteId);
            if ($ownerKey !== '') {
                return [
                    'api_key' => $ownerKey,
                    'model'   => $defaultModel,
                    'source'  => 'default',
                ];
            }
        }

        $fallbackConst = defined('CHAT_GPT_API') ? trim((string)CHAT_GPT_API) : '';
        return [
            'api_key' => $fallbackConst,
            'model'   => $defaultModel,
            'source'  => $fallbackConst !== '' ? 'default' : 'none',
        ];
    }
}
