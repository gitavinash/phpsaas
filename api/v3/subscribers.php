<?php

/**
 * V3 Newsletter Subscribers Management API Endpoint
 * Path: /api/v3/subscribers.php
 * Route: /api/v3/subscribers/
 */

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$docRoot = !empty($_SERVER['DOCUMENT_ROOT']) ? rtrim((string) $_SERVER['DOCUMENT_ROOT'], '/') : dirname(__DIR__, 2);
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

$isPrivilegedUser = in_array($accessType, ['administrator', 'admin', 'superadmin', 'operations', 'owner', 'author', 'digital_marketing', 'manager'], true);

function sbApiRespond(int $httpCode, array $payload): void
{
    http_response_code($httpCode);
    echo json_encode($payload, JSON_UNESCAPED_SLASHES);
    exit;
}

if ($siteId <= 0) {
    sbApiRespond(400, ['status' => 'error', 'msg' => 'Invalid website context.']);
}

$nlTable = $tblPrefix . 'newsletter';

function sbDecodeId($raw): int
{
    $val = trim((string) $raw);
    if ($val === '') {
        return 0;
    }
    if (ctype_digit($val)) {
        return (int) $val;
    }
    $decoded = base64_decode($val, true);
    if ($decoded !== false && ctype_digit(trim($decoded))) {
        return (int) trim($decoded);
    }
    return 0;
}

function sbFormatRow(array $row): array
{
    $id         = (int) ($row['newsletter_id'] ?? 0);
    $status     = (int) ($row['newsletter_status'] ?? 0);
    $joinedRaw  = (string) ($row['newsletter_time'] ?? '');
    $verRaw     = (string) ($row['newsletter_verified_at'] ?? '');
    $joinedTs   = ($joinedRaw !== '' && $joinedRaw !== '0000-00-00 00:00:00') ? strtotime($joinedRaw) : false;
    $verifiedTs = ($verRaw !== '' && $verRaw !== '0000-00-00 00:00:00') ? strtotime($verRaw) : false;

    return [
        'id'             => $id,
        'encoded_id'     => base64_encode((string) $id),
        'email'          => (string) ($row['newsletter_email'] ?? ''),
        'status'         => $status,
        'is_confirmed'   => ($status === 1),
        'joined_iso'     => $joinedTs ? date('Y-m-d', $joinedTs) : '',
        'joined_label'   => $joinedTs ? date('d M Y, h:i A', $joinedTs) : '—',
        'verified_label' => $verifiedTs ? date('d M Y, h:i A', $verifiedTs) : ($status === 1 ? 'Confirmed' : 'Pending'),
        'joined_ts'      => $joinedTs ? (int) $joinedTs : 0,
    ];
}

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

if ($method === 'GET') {
    $statusParam = strtolower(trim((string) ($_GET['status'] ?? 'all')));
    $search      = strtolower(trim((string) ($_GET['search'] ?? '')));
    $daterange   = trim((string) ($_GET['daterange'] ?? ''));

    $startTs = 0;
    $endTs   = 0;
    if ($daterange !== '' && strpos($daterange, ' - ') !== false) {
        $parts = explode(' - ', $daterange, 2);
        $s = strtotime(trim($parts[0]) . ' 00:00:00');
        $e = strtotime(trim($parts[1]) . ' 23:59:59');
        if ($s && $e) {
            $startTs = $s;
            $endTs   = $e;
        }
    }

    $allRows = [];
    $res = @mysqli_query(
        $connection,
        "SELECT newsletter_id, newsletter_email, newsletter_status, newsletter_time, newsletter_verified_at
         FROM `{$nlTable}`
         WHERE newsletter_site_id = {$siteId}
         ORDER BY newsletter_time DESC, newsletter_id DESC"
    );
    if ($res) {
        while ($r = mysqli_fetch_assoc($res)) {
            $allRows[] = sbFormatRow($r);
        }
    }

    $thirtyDaysAgo = strtotime('-30 days');
    $kpis = [
        'total'     => count($allRows),
        'confirmed' => 0,
        'pending'   => 0,
        'recent'    => 0,
    ];
    foreach ($allRows as $item) {
        if ($item['is_confirmed']) {
            $kpis['confirmed']++;
        } else {
            $kpis['pending']++;
        }
        if ($item['joined_ts'] >= $thirtyDaysAgo) {
            $kpis['recent']++;
        }
    }

    $filtered = array_values(array_filter($allRows, function ($item) use ($statusParam, $search, $startTs, $endTs) {
        if ($statusParam === '1' || $statusParam === 'confirmed') {
            if (!$item['is_confirmed']) {
                return false;
            }
        } elseif ($statusParam === '2' || $statusParam === '0' || $statusParam === 'pending') {
            if ($item['is_confirmed']) {
                return false;
            }
        }

        if ($search !== '' && strpos(strtolower($item['email']), $search) === false) {
            return false;
        }

        if ($startTs > 0 && $endTs > 0) {
            if ($item['joined_ts'] < $startTs || $item['joined_ts'] > $endTs) {
                return false;
            }
        }

        return true;
    }));

    sbApiRespond(200, [
        'status' => 200,
        'data'   => [
            'kpis'        => $kpis,
            'subscribers' => $filtered,
        ],
    ]);
}

if ($method === 'POST') {
    if (!$isPrivilegedUser) {
        sbApiRespond(403, ['status' => 'error', 'msg' => 'You do not have permission to manage subscribers.']);
    }

    $rawBody = file_get_contents('php://input');
    $payload = json_decode((string) $rawBody, true);
    if (!is_array($payload)) {
        $payload = $_POST;
    }

    $action = strtolower(trim((string) ($payload['action'] ?? '')));

    if ($action === 'add') {
        $email     = strtolower(trim((string) ($payload['email'] ?? '')));
        $confirmed = ((int) ($payload['confirmed'] ?? 1) === 1) ? 1 : 0;

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            sbApiRespond(400, ['status' => 'error', 'msg' => 'Please enter a valid email address.']);
        }

        $escEmail = mysqli_real_escape_string($connection, $email);
        $chk = @mysqli_query(
            $connection,
            "SELECT newsletter_id FROM `{$nlTable}` WHERE newsletter_email = '{$escEmail}' AND newsletter_site_id = {$siteId} LIMIT 1"
        );
        if ($chk && mysqli_num_rows($chk) > 0) {
            sbApiRespond(409, ['status' => 'error', 'msg' => 'This email address is already in the subscriber list.']);
        }

        $verifiedExpr = $confirmed === 1 ? 'NOW()' : 'NULL';
        $sqlIns = "INSERT INTO `{$nlTable}` (newsletter_email, newsletter_status, newsletter_site_id, newsletter_verified_at)
                   VALUES ('{$escEmail}', {$confirmed}, {$siteId}, {$verifiedExpr})";
        if (!@mysqli_query($connection, $sqlIns)) {
            sbApiRespond(500, ['status' => 'error', 'msg' => 'Unable to add subscriber.']);
        }

        sbApiRespond(200, ['status' => 200, 'msg' => 'Subscriber added successfully.']);
    }

    if ($action === 'confirm' || $action === 'toggle') {
        $targetId  = sbDecodeId($payload['id'] ?? '');
        $newStatus = ($action === 'confirm') ? 1 : (((int) ($payload['status'] ?? 1) === 1) ? 1 : 0);

        if ($targetId <= 0) {
            sbApiRespond(400, ['status' => 'error', 'msg' => 'Invalid subscriber ID.']);
        }

        $verifiedClause = ($newStatus === 1) ? ', newsletter_verified_at = NOW()' : '';
        $ok = @mysqli_query(
            $connection,
            "UPDATE `{$nlTable}` SET newsletter_status = {$newStatus}{$verifiedClause} WHERE newsletter_id = {$targetId} AND newsletter_site_id = {$siteId}"
        );
        if (!$ok) {
            sbApiRespond(500, ['status' => 'error', 'msg' => 'Unable to update subscriber status.']);
        }

        sbApiRespond(200, [
            'status' => 200,
            'msg'    => $newStatus === 1 ? 'Subscriber marked as confirmed.' : 'Subscriber marked as pending.',
        ]);
    }

    if ($action === 'delete') {
        $targetId = sbDecodeId($payload['id'] ?? '');
        if ($targetId <= 0) {
            sbApiRespond(400, ['status' => 'error', 'msg' => 'Invalid subscriber ID.']);
        }

        $chk = @mysqli_query(
            $connection,
            "SELECT newsletter_id FROM `{$nlTable}` WHERE newsletter_id = {$targetId} AND newsletter_site_id = {$siteId} LIMIT 1"
        );
        if (!$chk || mysqli_num_rows($chk) === 0) {
            sbApiRespond(404, ['status' => 'error', 'msg' => 'Subscriber not found or access denied.']);
        }

        $ok = @mysqli_query(
            $connection,
            "DELETE FROM `{$nlTable}` WHERE newsletter_id = {$targetId} AND newsletter_site_id = {$siteId}"
        );
        if (!$ok) {
            sbApiRespond(500, ['status' => 'error', 'msg' => 'Unable to delete subscriber.']);
        }

        sbApiRespond(200, ['status' => 200, 'msg' => 'Subscriber removed successfully.']);
    }

    sbApiRespond(400, ['status' => 'error', 'msg' => 'Unsupported action.']);
}

sbApiRespond(405, ['status' => 'error', 'msg' => 'Method not allowed.']);
