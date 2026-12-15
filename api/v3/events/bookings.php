<?php

/**
 * V3 Event Bookings & Registrations API
 * Endpoint: GET / POST /api/v3/events/bookings/
 */

header("Content-Type: application/json; charset=utf-8");

require_once __DIR__ . '/_common.php';
require_once LOGIN_CHECK;

$ctx = evGetContext($connection);
$tblPrefix = $ctx['tblPrefix'];
$siteId    = $ctx['siteId'];

if ($siteId <= 0) {
    evJsonResponse(['status' => 'error', 'message' => 'Invalid site context.', 'data' => []], 403);
}

// POST: Update Booking / Attendee Check-In Status
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input     = evGetRequestInput();
    $orderId   = evDecodeId($input['order_id'] ?? $input['id'] ?? 0);
    $newStatus = isset($input['status']) ? (int)$input['status'] : -1;

    if ($orderId <= 0 || !in_array($newStatus, [1, 2, 3, 4], true)) {
        evJsonResponse(['status' => 'error', 'message' => 'Valid booking ID and status (1=Confirmed, 2=Pending, 3=Cancelled, 4=Checked-In) required.', 'data' => null], 422);
    }

    $chk = mysqli_query($connection, "SELECT order_id FROM {$tblPrefix}order WHERE order_id = {$orderId} AND order_site_id = {$siteId} LIMIT 1");
    if (!$chk || mysqli_num_rows($chk) === 0) {
        evJsonResponse(['status' => 'error', 'message' => 'Booking order not found.', 'data' => null], 404);
    }

    $ok = mysqli_query($connection, "UPDATE {$tblPrefix}order SET order_status = {$newStatus}, order_update = NOW() WHERE order_id = {$orderId} AND order_site_id = {$siteId}");
    if ($ok) {
        $orderEmailHelper = (defined('MODULES') ? MODULES : dirname(__DIR__, 3) . '/lib/modules/') . 'orderEmail.php';
        if (file_exists($orderEmailHelper)) {
            require_once $orderEmailHelper;
            $eventStatusMap = [
                1 => 'confirmed',
                2 => 'pending',
                3 => 'cancelled',
                4 => 'checked_in',
            ];
            sendOrderStatusUpdateCustomerEmail($connection, $orderId, $newStatus, [
                'status_key' => $eventStatusMap[$newStatus] ?? '',
            ]);
        }
        evJsonResponse(['status' => 200, 'message' => 'Booking status updated.', 'data' => ['order_id' => $orderId, 'status' => $newStatus]]);
    }
    evJsonResponse(['status' => 'error', 'message' => 'Failed to update booking status.', 'data' => null], 500);
}

// GET: List & Filter Event Bookings
$page     = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit    = isset($_GET['limit']) ? min(100, max(5, (int)$_GET['limit'])) : 20;
$offset   = ($page - 1) * $limit;
$status   = isset($_GET['status']) ? strtolower(trim((string)$_GET['status'])) : 'all';
$eventId  = isset($_GET['event_id']) ? evDecodeId($_GET['event_id']) : 0;
$search   = isset($_GET['search']) ? trim((string)$_GET['search']) : '';
$daterange = $_GET['daterange'] ?? '';

$where = [
    "o.order_site_id = {$siteId}",
    "(c.cart_relation_type = 'event' OR o.order_product_type = 'event')",
];

if (!empty($daterange) && $daterange !== 'null') {
    $range = evParseDateRange($daterange, 'all');
    $fEsc = mysqli_real_escape_string($connection, $range['from']);
    $tEsc = mysqli_real_escape_string($connection, $range['to']);
    $where[] = "o.order_generate BETWEEN '{$fEsc}' AND '{$tEsc}'";
}

if ($eventId > 0) {
    $where[] = "(c.cart_relation_id = {$eventId} OR FIND_IN_SET('{$eventId}', o.order_product_id) > 0)";
}

switch ($status) {
    case 'confirmed':
    case '1':
        $where[] = "o.order_status = 1";
        break;
    case 'pending':
    case '2':
        $where[] = "o.order_status IN (0, 2)";
        break;
    case 'cancelled':
    case '3':
        $where[] = "o.order_status = 3";
        break;
    case 'completed':
    case 'checked_in':
    case '4':
        $where[] = "o.order_status = 4";
        break;
}

if ($search !== '') {
    $sEsc = mysqli_real_escape_string($connection, $search);
    $where[] = "(
        CAST(o.order_id AS CHAR) LIKE '%{$sEsc}%'
        OR p.profile_display_name LIKE '%{$sEsc}%'
        OR p.profile_first_name LIKE '%{$sEsc}%'
        OR p.profile_email LIKE '%{$sEsc}%'
        OR p.profile_mobile LIKE '%{$sEsc}%'
        OR e.event_title LIKE '%{$sEsc}%'
    )";
}

$whereSql = implode(' AND ', $where);

// KPI Summary across site
$summary = [
    'total'      => 0,
    'confirmed'  => 0,
    'pending'    => 0,
    'cancelled'  => 0,
    'checked_in' => 0,
    'seats'      => 0,
    'revenue'    => 0.0,
];

$sqlSum = "
    SELECT
        o.order_id,
        o.order_status,
        CAST(COALESCE(NULLIF(o.order_total_price, ''), '0') AS DECIMAL(15,2)) AS amt,
        COALESCE(SUM(c.cart_qty), 1) AS qty
    FROM {$tblPrefix}order o
    LEFT JOIN {$tblPrefix}cart c ON c.cart_session_id = o.order_cart_session_id AND c.cart_site_id = {$siteId} AND c.cart_relation_type = 'event'
    WHERE o.order_site_id = {$siteId}
      AND (c.cart_relation_type = 'event' OR o.order_product_type = 'event')
    GROUP BY o.order_id, o.order_status, o.order_total_price
";
if ($resS = mysqli_query($connection, $sqlSum)) {
    while ($rS = mysqli_fetch_assoc($resS)) {
        $summary['total']++;
        $st = (int)$rS['order_status'];
        $qty = max(1, (int)$rS['qty']);
        $amt = (float)$rS['amt'];
        if ($st === 1) {
            $summary['confirmed']++;
            $summary['seats'] += $qty;
            $summary['revenue'] += $amt;
        } elseif ($st === 4) {
            $summary['checked_in']++;
            $summary['seats'] += $qty;
            $summary['revenue'] += $amt;
        } elseif ($st === 3) {
            $summary['cancelled']++;
        } else {
            $summary['pending']++;
            $summary['seats'] += $qty;
        }
    }
}
$summary['revenue_fmt'] = '₹' . number_format($summary['revenue'], 0);

// Total Filtered Count
$sqlCount = "
    SELECT COUNT(DISTINCT o.order_id) AS cnt
    FROM {$tblPrefix}order o
    LEFT JOIN {$tblPrefix}profile p ON p.profile_user_id = o.order_user_id
    LEFT JOIN {$tblPrefix}cart c ON c.cart_session_id = o.order_cart_session_id AND c.cart_site_id = {$siteId} AND c.cart_relation_type = 'event'
    LEFT JOIN {$tblPrefix}event e ON e.event_id = c.cart_relation_id AND e.event_site_id = {$siteId}
    WHERE {$whereSql}
";
$totalFiltered = 0;
if ($resCnt = mysqli_query($connection, $sqlCount)) {
    if ($rCnt = mysqli_fetch_assoc($resCnt)) {
        $totalFiltered = (int)($rCnt['cnt'] ?? 0);
    }
}

// Fetch Paginated Rows
$bookings = [];
$sqlRows = "
    SELECT
        o.order_id,
        o.order_status,
        o.order_total_price,
        o.order_payment_mode,
        o.order_coupon,
        o.order_msg,
        o.order_generate,
        COALESCE(NULLIF(p.profile_display_name, ''), NULLIF(TRIM(CONCAT(COALESCE(p.profile_first_name, ''), ' ', COALESCE(p.profile_last_name, ''))), ''), 'Guest Attendee') AS attendee_name,
        COALESCE(p.profile_email, '') AS attendee_email,
        COALESCE(p.profile_mobile, '') AS attendee_mobile,
        COALESCE(MAX(e.event_title), 'Event Ticket') AS event_title,
        COALESCE(MAX(e.event_start_date), '') AS event_date,
        COALESCE(MAX(e.event_location), '') AS event_location,
        COALESCE(SUM(c.cart_qty), 1) AS ticket_qty,
        COALESCE(MAX(tx.transaction_payment_id), '') AS payment_ref,
        COALESCE(MAX(tx.transaction_status), 0) AS payment_status
    FROM {$tblPrefix}order o
    LEFT JOIN {$tblPrefix}profile p ON p.profile_user_id = o.order_user_id
    LEFT JOIN {$tblPrefix}cart c ON c.cart_session_id = o.order_cart_session_id AND c.cart_site_id = {$siteId} AND c.cart_relation_type = 'event'
    LEFT JOIN {$tblPrefix}event e ON e.event_id = c.cart_relation_id AND e.event_site_id = {$siteId}
    LEFT JOIN {$tblPrefix}transaction tx ON tx.transaction_order_id = CAST(o.order_id AS CHAR) AND tx.transaction_site_id = {$siteId}
    WHERE {$whereSql}
    GROUP BY o.order_id, o.order_status, o.order_total_price, o.order_payment_mode, o.order_coupon, o.order_msg, o.order_generate,
             p.profile_display_name, p.profile_first_name, p.profile_last_name, p.profile_email, p.profile_mobile
    ORDER BY o.order_generate DESC
    LIMIT {$limit} OFFSET {$offset}
";

if ($resRows = mysqli_query($connection, $sqlRows)) {
    while ($row = mysqli_fetch_assoc($resRows)) {
        $bookings[] = [
            'order_id'       => (int)$row['order_id'],
            'attendee_name'  => $row['attendee_name'],
            'email'          => $ctx['isDm'] ? evMaskEmail($row['attendee_email']) : $row['attendee_email'],
            'mobile'         => $ctx['isDm'] ? evMaskPhone($row['attendee_mobile']) : $row['attendee_mobile'],
            'event_title'    => $row['event_title'],
            'event_date'     => ($row['event_date'] && $row['event_date'] !== '0000-00-00') ? date('d M Y', strtotime($row['event_date'])) : 'TBA',
            'event_location' => $row['event_location'],
            'qty'            => (int)$row['ticket_qty'],
            'amount'         => (float)$row['order_total_price'],
            'amount_fmt'     => '₹' . number_format((float)$row['order_total_price']),
            'payment_mode'   => strtoupper((string)($row['order_payment_mode'] ?: 'ONLINE')),
            'payment_ref'    => $row['payment_ref'],
            'payment_status' => (int)$row['payment_status'],
            'coupon'         => $row['order_coupon'],
            'notes'          => $row['order_msg'],
            'status'         => (int)$row['order_status'],
            'booked_at'      => $row['order_generate'] ? date('d M Y, h:i A', strtotime($row['order_generate'])) : '',
        ];
    }
}

// Event filter dropdown options
$eventOptions = [];
$sqlEvOpts = "SELECT event_id, event_title FROM {$tblPrefix}event WHERE event_site_id = {$siteId} ORDER BY event_start_date DESC, event_id DESC LIMIT 100";
if ($resEO = mysqli_query($connection, $sqlEvOpts)) {
    while ($rEO = mysqli_fetch_assoc($resEO)) {
        $eventOptions[] = [
            'id'    => (int)$rEO['event_id'],
            'title' => $rEO['event_title'],
        ];
    }
}

evJsonResponse([
    'status'     => 200,
    'message'    => 'Event bookings fetched.',
    'data'       => [
        'bookings'      => $bookings,
        'summary'       => $summary,
        'event_options' => $eventOptions,
    ],
    'pagination' => [
        'page'        => $page,
        'limit'       => $limit,
        'total'       => $totalFiltered,
        'total_pages' => max(1, (int)ceil($totalFiltered / $limit)),
    ],
]);
