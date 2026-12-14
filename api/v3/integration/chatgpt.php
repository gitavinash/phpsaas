<?php

/**
 * V3 Connect with ChatGPT API Integration Endpoint
 * Path: /api/v3/integration/chatgpt.php
 */

header('Content-Type: application/json; charset=utf-8');

if (!isset($connection)) {
    $docRoot = !empty($_SERVER['DOCUMENT_ROOT']) ? $_SERVER['DOCUMENT_ROOT'] : dirname(__DIR__, 3);
    if (file_exists($docRoot . '/config.php')) {
        require_once $docRoot . '/config.php';
    }
    if (file_exists($docRoot . '/lib/modules/connection.php')) {
        require_once $docRoot . '/lib/modules/connection.php';
    }
}

$rootDir = defined('ROOT') ? ROOT : (!empty($_SERVER['DOCUMENT_ROOT']) ? $_SERVER['DOCUMENT_ROOT'] : dirname(__DIR__, 3));
$siteId = defined('SITE_ID') ? (int)SITE_ID : 0;

if ($siteId <= 0 && isset($connection)) {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $host = preg_replace('/:\d+$/', '', $host);
    $escapedHost = mysqli_real_escape_string($connection, $host);
    $siteQuery = mysqli_query($connection, "SELECT site_id FROM " . TABLE_PREFIX . "site WHERE site_domain = '{$escapedHost}' OR site_url LIKE '%{$escapedHost}%' LIMIT 1");
    if ($siteQuery && mysqli_num_rows($siteQuery) > 0) {
        $row = mysqli_fetch_assoc($siteQuery);
        $siteId = (int)$row['site_id'];
    }
}

if ($siteId <= 0) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'msg' => 'Active site identifier could not be resolved.']);
    exit;
}

if (!defined('SITE_ID')) {
    define('SITE_ID', $siteId);
}

if (!defined('LOGIN_CHECK')) {
    $loginCheckPath = $rootDir . '/lib/modules/isLogin.php';
    if (file_exists($loginCheckPath)) {
        define('LOGIN_CHECK', $loginCheckPath);
    }
}

if (defined('LOGIN_CHECK') && file_exists(LOGIN_CHECK)) {
    require_once LOGIN_CHECK;
}

$accessType = strtolower((string)($site_access_type ?? (defined('USER_TYPE') ? USER_TYPE : 'customer')));
$isAuthorized = in_array($accessType, ['administrator', 'admin', 'superadmin', 'operator', 'operations', 'digital_marketing'], true)
    || (defined('USER_TYPE') && strtolower((string)USER_TYPE) === 'administrator');

if (!$isAuthorized) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'msg' => 'Access denied for current user role.']);
    exit;
}

require_once $rootDir . '/lib/modules/chatgpt.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$allowedModels = iswChatGptAllowedModels();

/**
 * Build safe ChatGPT settings payload for API responses (never leaks default key).
 */
function chatgptBuildStatePayload($connection, int $siteId): array
{
    $allowedModels = iswChatGptAllowedModels();
    $cfg = iswFetchSiteConfigRows($connection, $siteId, [
        'enable_chatgpt_api',
        'chatgpt_custom_api_key',
        'chatgpt_model',
        'chatgpt_default_api_backup',
        'chat_gpt_api',
    ]);

    $isEnabled = (($cfg['enable_chatgpt_api'] ?? '0') === '1');
    $customKey = trim((string)($cfg['chatgpt_custom_api_key'] ?? ''));
    $model = trim((string)($cfg['chatgpt_model'] ?? 'gpt-4o-mini'));
    if (!in_array($model, $allowedModels, true)) {
        $model = 'gpt-4o-mini';
    }

    $backupKey = trim((string)($cfg['chatgpt_default_api_backup'] ?? ''));
    $siteKey = trim((string)($cfg['chat_gpt_api'] ?? ''));
    $ownerDefault = iswFetchDefaultOwnerChatGptKey($connection, $siteId);
    $hasDefaultFallback = ($backupKey !== '') || ($siteKey !== '' && $siteKey !== $customKey) || ($ownerDefault !== '');

    $activeSource = ($isEnabled && $customKey !== '')
        ? 'custom'
        : ($hasDefaultFallback ? 'default' : 'none');

    return [
        'enable_chatgpt_api'     => $isEnabled ? '1' : '0',
        'chatgpt_custom_api_key' => $customKey,
        'masked_api_key'         => iswMaskChatGptKey($customKey),
        'chatgpt_model'          => $model,
        'has_custom_key'         => ($customKey !== ''),
        'has_default_fallback'   => $hasDefaultFallback,
        'active_source'          => $activeSource,
        'allowed_models'         => $allowedModels,
    ];
}

if ($method === 'GET') {
    echo json_encode([
        'status' => 'success',
        'data'   => chatgptBuildStatePayload($connection, $siteId),
    ]);
    exit;
}

if ($method === 'POST' || $method === 'PUT') {
    $rawInput = file_get_contents('php://input');
    $payload = json_decode($rawInput, true);
    if (!is_array($payload)) {
        $payload = $_POST;
    }

    $action = trim((string)($payload['action'] ?? 'save'));

    // 1. Verify OpenAI API Key live via /v1/models
    if ($action === 'test_connection') {
        $testKey = trim((string)($payload['chatgpt_custom_api_key'] ?? ''));
        $testModel = trim((string)($payload['chatgpt_model'] ?? 'gpt-4o-mini'));

        if ($testKey === '') {
            echo json_encode([
                'status' => 'error',
                'msg'    => 'Please paste your ChatGPT (OpenAI) API key to verify the connection.',
            ]);
            exit;
        }

        if (strpos($testKey, 'sk-') !== 0 || strlen($testKey) < 20 || preg_match('/\s/', $testKey)) {
            echo json_encode([
                'status' => 'error',
                'msg'    => 'Invalid OpenAI API key format. Keys must start with "sk-" and contain no spaces.',
            ]);
            exit;
        }

        $ch = curl_init('https://api.openai.com/v1/models');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $testKey,
            'Content-Type: application/json',
        ]);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);

        $response = curl_exec($ch);
        $curlErr = curl_error($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($curlErr || $response === false) {
            echo json_encode([
                'status' => 'error',
                'msg'    => 'Unable to reach OpenAI API servers. Please check network connectivity and try again.',
            ]);
            exit;
        }

        $decoded = json_decode($response, true);
        if ($httpCode === 200 && is_array($decoded) && isset($decoded['data']) && is_array($decoded['data'])) {
            $modelIds = [];
            foreach ($decoded['data'] as $mItem) {
                if (!empty($mItem['id'])) {
                    $modelIds[] = (string)$mItem['id'];
                }
            }
            $modelCount = count($modelIds);
            $modelAvailable = ($testModel === '' || in_array($testModel, $modelIds, true));
            $modelNote = $modelAvailable
                ? "Model '{$testModel}' is accessible."
                : "Note: Model '{$testModel}' was not returned in your account's model list.";

            echo json_encode([
                'status' => 'success',
                'msg'    => "OpenAI API key verified! Authorized across {$modelCount} models. {$modelNote}",
                'data'   => [
                    'models_count'    => $modelCount,
                    'model_available' => $modelAvailable,
                ],
            ]);
            exit;
        }

        $apiErrMsg = '';
        if (is_array($decoded) && !empty($decoded['error']['message'])) {
            $apiErrMsg = trim((string)$decoded['error']['message']);
        }
        if ($apiErrMsg === '') {
            $apiErrMsg = "OpenAI returned HTTP {$httpCode}. Please verify that your API key is active and has billing enabled.";
        }

        echo json_encode([
            'status' => 'error',
            'msg'    => "Verification failed: {$apiErrMsg}",
        ]);
        exit;
    }

    // 2. Restore Default ChatGPT API Key
    if ($action === 'restore_default') {
        iswUpsertSiteConfig($connection, $siteId, 'enable_chatgpt_api', '0', 1);
        iswUpsertSiteConfig($connection, $siteId, 'chatgpt_custom_api_key', '', 1);
        iswSyncChatGptConfigState($connection, $siteId, false);

        echo json_encode([
            'status' => 'success',
            'msg'    => 'Custom ChatGPT API key removed. Workspace restored to default ChatGPT API.',
            'data'   => chatgptBuildStatePayload($connection, $siteId),
        ]);
        exit;
    }

    // 3. Save Custom ChatGPT API Configuration
    $isActive = isset($payload['enable_chatgpt_api']) && ((string)$payload['enable_chatgpt_api'] === '1' || $payload['enable_chatgpt_api'] === true);
    $customKey = trim((string)($payload['chatgpt_custom_api_key'] ?? ''));
    $model = trim((string)($payload['chatgpt_model'] ?? 'gpt-4o-mini'));

    if (!in_array($model, $allowedModels, true)) {
        $model = 'gpt-4o-mini';
    }

    if ($customKey !== '' && (strpos($customKey, 'sk-') !== 0 || strlen($customKey) < 20 || preg_match('/\s/', $customKey))) {
        http_response_code(400);
        echo json_encode([
            'status' => 'error',
            'msg'    => 'Invalid OpenAI API key format. Keys must start with "sk-" and contain no spaces.',
        ]);
        exit;
    }

    if ($isActive && $customKey === '') {
        http_response_code(400);
        echo json_encode([
            'status' => 'error',
            'msg'    => 'Please paste your ChatGPT (OpenAI) API key before activating custom API mode.',
        ]);
        exit;
    }

    $ok1 = iswUpsertSiteConfig($connection, $siteId, 'enable_chatgpt_api', $isActive ? '1' : '0', 1);
    $ok2 = iswUpsertSiteConfig($connection, $siteId, 'chatgpt_custom_api_key', $customKey, 1);
    $ok3 = iswUpsertSiteConfig($connection, $siteId, 'chatgpt_model', $model, 1);

    if (!$ok1 || !$ok2 || !$ok3) {
        http_response_code(500);
        echo json_encode([
            'status' => 'error',
            'msg'    => 'Database error saving ChatGPT API configuration.',
        ]);
        exit;
    }

    iswSyncChatGptConfigState($connection, $siteId, $isActive && $customKey !== '');

    $msg = ($isActive && $customKey !== '')
        ? 'ChatGPT API key saved and activated. Your custom key now replaces the default ChatGPT API.'
        : 'ChatGPT integration settings saved. Using default ChatGPT API while custom mode is paused.';

    echo json_encode([
        'status' => 'success',
        'msg'    => $msg,
        'data'   => chatgptBuildStatePayload($connection, $siteId),
    ]);
    exit;
}

http_response_code(405);
echo json_encode(['status' => 'error', 'msg' => 'Method not allowed.']);
