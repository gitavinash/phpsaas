<?php

/**
 * V3 Universal Dashboard Year Recap ("Web Story") API
 * Endpoint: GET /api/v3/dashboard/year-recap/
 *
 * Computes current-year business performance, YoY comparisons, and behavioral/
 * operational metrics across all dashboard versions from stored data.
 */

header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

if (!isset($connection)) {
    $configPath = $_SERVER['DOCUMENT_ROOT'] . '/lib/configuration/index.php';
    if (file_exists($configPath)) {
        require_once $configPath;
    }
}

require_once LOGIN_CHECK;
$yrRootDir = defined('ROOT') ? ROOT : dirname(__DIR__, 3);
require_once $yrRootDir . '/lib/modules/year_recap_builder.php';

$tblPrefix  = defined('TABLE_PREFIX') ? TABLE_PREFIX : 'isw_';
$siteId     = defined('SITE_ID') ? (int) SITE_ID : 0;
$userId     = defined('USER_ID') ? (int) USER_ID : 0;
$accessType = strtolower(trim(isset($site_access_type) ? (string) $site_access_type : (defined('USER_TYPE') ? (string) USER_TYPE : 'customer')));

if ($siteId <= 0 || !isset($connection) || !$connection) {
    http_response_code(403);
    echo json_encode([
        'status'  => 'error',
        'message' => 'Invalid workspace or authentication context.'
    ]);
    exit;
}

// Parse request inputs
$reqData = $_POST;
$rawInput = file_get_contents('php://input');
if (!empty($rawInput)) {
    $decoded = json_decode($rawInput, true);
    if (is_array($decoded)) {
        $reqData = array_merge($reqData, $decoded);
    }
}
$reqData = array_merge($_GET, $_REQUEST, $reqData);

$currentYear = (int) date('Y');
$requestedYear = isset($reqData['year']) && is_numeric($reqData['year']) ? (int) $reqData['year'] : $currentYear;
if ($requestedYear < 2020 || $requestedYear > $currentYear) {
    $requestedYear = $currentYear;
}

$data = yrBuildRecapPayload($connection, $tblPrefix, $siteId, $userId, $accessType, $requestedYear, false, '');

echo json_encode([
    'status'  => 'success',
    'message' => 'Year recap loaded successfully.',
    'data'    => $data,
]);
exit;
