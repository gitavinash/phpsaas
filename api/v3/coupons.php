<?php

/**
 * V3 Coupons Management API Endpoint
 * Path: /api/v3/coupons.php
 * Route: /api/v3/coupons/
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
$siteId     = (defined('APP_SITE_ID') && (int) APP_SITE_ID > 0) ? (int) APP_SITE_ID : (defined('SITE_ID') ? (int) SITE_ID : 0);
$userId     = defined('USER_ID') ? (int) USER_ID : 0;
$accessType = isset($site_access_type) ? strtolower(trim((string) $site_access_type)) : 'visitor';

$isPrivilegedUser = in_array($accessType, ['administrator', 'admin', 'superadmin', 'operations', 'owner', 'author'], true);

function cpApiRespond(int $httpCode, array $payload): void
{
    http_response_code($httpCode);
    echo json_encode($payload, JSON_UNESCAPED_SLASHES);
    exit;
}

if ($siteId <= 0) {
    cpApiRespond(400, ['status' => 'error', 'msg' => 'Invalid website context.']);
}

$couponTable = $tblPrefix . 'coupon';

function cpDecodeId($raw): int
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

function cpFormatCouponRow(array $row): array
{
    $id      = (int) ($row['coupon_id'] ?? 0);
    $expire  = (string) ($row['coupon_expire'] ?? '');
    $isLife  = ($expire === '' || $expire === '0000-00-00' || strpos($expire, '2099-') === 0 || strpos($expire, '9999-') === 0);
    $isExpDt = (!$isLife && strtotime($expire) !== false && date('Y-m-d') > date('Y-m-d', strtotime($expire)));
    $status  = (int) ($row['coupon_status'] ?? 1);

    return [
        'coupon_id'      => $id,
        'encoded_id'     => base64_encode((string) $id),
        'title'          => (string) ($row['coupon_title'] ?? ''),
        'description'    => (string) ($row['coupon_description'] ?? ''),
        'code'           => strtoupper((string) ($row['coupon_code'] ?? '')),
        'discount'       => (float) ($row['coupon_discount'] ?? 0),
        'discount_raw'   => (string) ($row['coupon_discount'] ?? '0'),
        'discount_type'  => (string) ($row['coupon_discount_type'] ?: '%'),
        'payment_mode'   => (string) ($row['coupon_payment_mode'] ?: 'all'),
        'min_cart'       => (float) ($row['coupon_min_value'] ?? 0),
        'max_discount'   => (float) ($row['coupon_max_discount'] ?? 0),
        'limit'          => (int) ($row['coupon_limit'] ?? 0),
        'used'           => (int) ($row['coupon_used'] ?? 0),
        'status'         => $status,
        'is_lifetime'    => $isLife,
        'is_expired'     => $isExpDt || ($status === 2),
        'expiry_iso'     => $isLife ? '' : date('Y-m-d', strtotime($expire)),
        'expiry_display' => $isLife ? '' : date('d/m/Y', strtotime($expire)),
        'expiry_label'   => $isLife ? 'Lifetime' : date('d M Y', strtotime($expire)),
    ];
}

function cpParseExpiry(?string $raw, bool $isLifetime): string
{
    if ($isLifetime) {
        return '2099-12-31';
    }
    $val = trim((string) $raw);
    if ($val === '' || $val === '0000-00-00') {
        return '2099-12-31';
    }
    if (preg_match('/^(\d{2})[\/-](\d{2})[\/-](\d{4})$/', $val, $m)) {
        return $m[3] . '-' . $m[2] . '-' . $m[1];
    }
    $ts = strtotime(str_replace('/', '-', $val));
    if ($ts === false || $ts < strtotime('2000-01-01')) {
        return '';
    }
    return date('Y-m-d', $ts);
}

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

if ($method === 'GET') {
    if (!empty($_GET['id'])) {
        $reqId = cpDecodeId($_GET['id']);
        if ($reqId <= 0) {
            cpApiRespond(400, ['status' => 'error', 'msg' => 'Invalid coupon ID.']);
        }
        $res = @mysqli_query(
            $connection,
            "SELECT * FROM `{$couponTable}` WHERE coupon_id = {$reqId} AND coupon_site_id = {$siteId} AND coupon_status != 3 LIMIT 1"
        );
        if (!$res || mysqli_num_rows($res) === 0) {
            cpApiRespond(404, ['status' => 'error', 'msg' => 'Coupon not found.']);
        }
        $row = mysqli_fetch_assoc($res);
        cpApiRespond(200, [
            'status' => 200,
            'data'   => ['coupon' => cpFormatCouponRow($row)],
        ]);
    }

    $statusFilter = trim((string) ($_GET['status'] ?? 'all'));
    $search       = strtolower(trim((string) ($_GET['search'] ?? '')));

    $allRows = [];
    $resList = @mysqli_query(
        $connection,
        "SELECT * FROM `{$couponTable}` WHERE coupon_site_id = {$siteId} AND coupon_status != 3 ORDER BY coupon_id DESC"
    );
    if ($resList) {
        while ($row = mysqli_fetch_assoc($resList)) {
            $allRows[] = cpFormatCouponRow($row);
        }
    }

    $kpis = [
        'total'      => count($allRows),
        'active'     => 0,
        'expired'    => 0,
        'total_used' => 0,
    ];
    foreach ($allRows as $c) {
        $kpis['total_used'] += (int) $c['used'];
        if ((int) $c['status'] === 1 && !$c['is_expired']) {
            $kpis['active']++;
        } else {
            $kpis['expired']++;
        }
    }

    $filtered = array_values(array_filter($allRows, function ($c) use ($statusFilter, $search) {
        if ($statusFilter === '1' && ((int) $c['status'] !== 1 || $c['is_expired'])) {
            return false;
        }
        if (($statusFilter === '2' || $statusFilter === '0' || $statusFilter === 'expired') && ((int) $c['status'] === 1 && !$c['is_expired'])) {
            return false;
        }
        if ($search !== '') {
            $hay = strtolower($c['code'] . ' ' . $c['title'] . ' ' . $c['description']);
            if (strpos($hay, $search) === false) {
                return false;
            }
        }
        return true;
    }));

    cpApiRespond(200, [
        'status' => 200,
        'data'   => [
            'kpis'    => $kpis,
            'coupons' => $filtered,
        ],
    ]);
}

if ($method === 'POST') {
    if (!$isPrivilegedUser) {
        cpApiRespond(403, ['status' => 'error', 'msg' => 'You do not have permission to manage coupons.']);
    }

    $rawBody = file_get_contents('php://input');
    $payload = json_decode((string) $rawBody, true);
    if (!is_array($payload)) {
        $payload = $_POST;
    }

    $action = strtolower(trim((string) ($payload['action'] ?? 'save')));

    if ($action === 'delete') {
        $targetId = cpDecodeId($payload['id'] ?? ($payload['coupon_id'] ?? ''));
        if ($targetId <= 0) {
            cpApiRespond(400, ['status' => 'error', 'msg' => 'Invalid coupon ID.']);
        }
        $chk = @mysqli_query(
            $connection,
            "SELECT coupon_id FROM `{$couponTable}` WHERE coupon_id = {$targetId} AND coupon_site_id = {$siteId} LIMIT 1"
        );
        if (!$chk || mysqli_num_rows($chk) === 0) {
            cpApiRespond(404, ['status' => 'error', 'msg' => 'Coupon not found or access denied.']);
        }
        $ok = @mysqli_query(
            $connection,
            "UPDATE `{$couponTable}` SET coupon_status = 3 WHERE coupon_id = {$targetId} AND coupon_site_id = {$siteId}"
        );
        if (!$ok) {
            cpApiRespond(500, ['status' => 'error', 'msg' => 'Unable to delete coupon.']);
        }
        cpApiRespond(200, ['status' => 200, 'msg' => 'Coupon deleted successfully.']);
    }

    if ($action === 'toggle') {
        $targetId  = cpDecodeId($payload['id'] ?? ($payload['coupon_id'] ?? ''));
        $newStatus = ((int) ($payload['status'] ?? 1) === 1) ? 1 : 2;
        if ($targetId <= 0) {
            cpApiRespond(400, ['status' => 'error', 'msg' => 'Invalid coupon ID.']);
        }
        $ok = @mysqli_query(
            $connection,
            "UPDATE `{$couponTable}` SET coupon_status = {$newStatus} WHERE coupon_id = {$targetId} AND coupon_site_id = {$siteId}"
        );
        if (!$ok) {
            cpApiRespond(500, ['status' => 'error', 'msg' => 'Unable to update coupon status.']);
        }
        cpApiRespond(200, [
            'status' => 200,
            'msg'    => $newStatus === 1 ? 'Coupon activated.' : 'Coupon paused.',
        ]);
    }

    $couponId     = cpDecodeId($payload['coupon_id'] ?? '');
    $title        = trim((string) ($payload['title'] ?? ''));
    $description  = trim((string) ($payload['description'] ?? ''));
    $code         = strtoupper(preg_replace('/\s+/', '', trim((string) ($payload['code'] ?? ''))));
    $discountRaw  = trim((string) ($payload['discount'] ?? ''));
    $discountType = trim((string) ($payload['discountType'] ?? '%'));
    $paymentMode  = strtolower(trim((string) ($payload['paymentMode'] ?? 'all')));
    $minCartRaw   = trim((string) ($payload['minCartAmount'] ?? '0'));
    $maxDiscRaw   = trim((string) ($payload['maxDiscount'] ?? '0'));
    $limitRaw     = trim((string) ($payload['limit'] ?? '0'));
    $isLifetime   = !empty($payload['is_lifetime']) && ($payload['is_lifetime'] === '1' || $payload['is_lifetime'] === true || $payload['is_lifetime'] === 1);
    $expiryRaw    = (string) ($payload['expiryDate'] ?? '');
    $couponStatus = ((int) ($payload['status'] ?? 1) === 2) ? 2 : 1;

    if ($title === '') {
        cpApiRespond(400, ['status' => 'error', 'msg' => 'Please enter a coupon title.']);
    }
    if ($code === '' || strlen($code) > 20) {
        cpApiRespond(400, ['status' => 'error', 'msg' => 'Please enter a coupon code (1-20 characters).']);
    }
    if ($discountRaw === '' || !is_numeric($discountRaw) || (float) $discountRaw <= 0) {
        cpApiRespond(400, ['status' => 'error', 'msg' => 'Discount must be greater than 0.']);
    }
    $discount = (float) $discountRaw;

    if (!in_array($discountType, ['%', '₹', '$'], true)) {
        cpApiRespond(400, ['status' => 'error', 'msg' => 'Please select a valid discount type.']);
    }
    if ($discountType === '%' && $discount > 99) {
        cpApiRespond(400, ['status' => 'error', 'msg' => 'Maximum 99% coupon discount is allowed.']);
    }
    if (!in_array($paymentMode, ['all', 'cash', 'online'], true)) {
        $paymentMode = 'all';
    }

    $minCart = ($minCartRaw === '') ? 0.0 : (float) $minCartRaw;
    $maxDisc = ($maxDiscRaw === '') ? 0.0 : (float) $maxDiscRaw;
    $limit   = ($limitRaw === '') ? 0 : (int) $limitRaw;

    if ($minCart < 0 || $maxDisc < 0 || $limit < 0) {
        cpApiRespond(400, ['status' => 'error', 'msg' => 'Amounts and usage limits cannot be negative.']);
    }

    $couponExpire = cpParseExpiry($expiryRaw, $isLifetime);
    if ($couponExpire === '') {
        cpApiRespond(400, ['status' => 'error', 'msg' => 'Please select a valid expiry date or enable Lifetime validity.']);
    }

    $escCode = mysqli_real_escape_string($connection, $code);
    $dupSql  = "SELECT coupon_id FROM `{$couponTable}`
                WHERE coupon_code = '{$escCode}'
                  AND coupon_site_id = {$siteId}
                  AND coupon_status != 3" . ($couponId > 0 ? " AND coupon_id != {$couponId}" : '') . "
                LIMIT 1";
    $dupRes = @mysqli_query($connection, $dupSql);
    if ($dupRes && mysqli_num_rows($dupRes) > 0) {
        cpApiRespond(409, ['status' => 'error', 'msg' => 'This coupon code already exists. Please use a unique code.']);
    }

    $eTitle   = mysqli_real_escape_string($connection, $title);
    $eDesc    = mysqli_real_escape_string($connection, $description);
    $eDisc    = mysqli_real_escape_string($connection, (string) $discount);
    $eType    = mysqli_real_escape_string($connection, $discountType);
    $ePayMode = mysqli_real_escape_string($connection, $paymentMode);
    $eMinCart = mysqli_real_escape_string($connection, (string) $minCart);
    $eMaxDisc = mysqli_real_escape_string($connection, (string) $maxDisc);
    $eExpire  = mysqli_real_escape_string($connection, $couponExpire);

    if ($couponId > 0) {
        $chk = @mysqli_query(
            $connection,
            "SELECT coupon_id FROM `{$couponTable}` WHERE coupon_id = {$couponId} AND coupon_site_id = {$siteId} AND coupon_status != 3 LIMIT 1"
        );
        if (!$chk || mysqli_num_rows($chk) === 0) {
            cpApiRespond(404, ['status' => 'error', 'msg' => 'Coupon not found or access denied.']);
        }

        $sqlUpd = "UPDATE `{$couponTable}` SET
                        coupon_title = '{$eTitle}',
                        coupon_description = '{$eDesc}',
                        coupon_code = '{$escCode}',
                        coupon_discount = '{$eDisc}',
                        coupon_discount_type = '{$eType}',
                        coupon_payment_mode = '{$ePayMode}',
                        coupon_min_value = '{$eMinCart}',
                        coupon_max_discount = '{$eMaxDisc}',
                        coupon_limit = {$limit},
                        coupon_status = {$couponStatus},
                        coupon_expire = '{$eExpire}'
                   WHERE coupon_id = {$couponId} AND coupon_site_id = {$siteId}";
        if (!@mysqli_query($connection, $sqlUpd)) {
            cpApiRespond(500, ['status' => 'error', 'msg' => 'Unable to update coupon.']);
        }

        $encId = base64_encode((string) $couponId);
        cpApiRespond(200, [
            'status' => 200,
            'msg'    => 'Coupon updated successfully.',
            'data'   => [
                'coupon_id'  => $couponId,
                'encoded_id' => $encId,
                'edit_url'   => '/dashboard/coupon/?type=edit&id=' . $encId,
            ],
        ]);
    }

    $sqlIns = "INSERT INTO `{$couponTable}` (
                    coupon_site_id, coupon_owner_id, coupon_title, coupon_description, coupon_code,
                    coupon_discount, coupon_discount_type, coupon_payment_mode, coupon_min_value,
                    coupon_max_discount, coupon_limit, coupon_used, coupon_status, coupon_expire
               ) VALUES (
                    {$siteId}, {$userId}, '{$eTitle}', '{$eDesc}', '{$escCode}',
                    '{$eDisc}', '{$eType}', '{$ePayMode}', '{$eMinCart}',
                    '{$eMaxDisc}', {$limit}, 0, {$couponStatus}, '{$eExpire}'
               )";
    if (!@mysqli_query($connection, $sqlIns)) {
        cpApiRespond(500, ['status' => 'error', 'msg' => 'Unable to create coupon.']);
    }

    $newId = (int) mysqli_insert_id($connection);
    $encId = base64_encode((string) $newId);
    cpApiRespond(200, [
        'status' => 200,
        'msg'    => 'Coupon created successfully.',
        'data'   => [
            'coupon_id'  => $newId,
            'encoded_id' => $encId,
            'edit_url'   => '/dashboard/coupon/?type=edit&id=' . $encId,
        ],
    ]);
}

cpApiRespond(405, ['status' => 'error', 'msg' => 'Method not allowed.']);
