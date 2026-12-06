<?php

/**
 * V3 Event Management Executive Overview API
 * Endpoint: GET /api/v3/events/overview/
 */

header("Content-Type: application/json; charset=utf-8");

require_once __DIR__ . '/_common.php';
require_once LOGIN_CHECK;

$ctx = evGetContext($connection);
$tblPrefix = $ctx['tblPrefix'];
$siteId    = $ctx['siteId'];

if ($siteId <= 0) {
    evJsonResponse(['status' => 'error', 'message' => 'Invalid site context.', 'data' => null], 403);
}

$daterange = $_GET['daterange'] ?? '';
$period    = $_GET['period'] ?? '30d';
$range     = evParseDateRange($daterange, $period);
$fromEsc   = mysqli_real_escape_string($connection, $range['from']);
$toEsc     = mysqli_real_escape_string($connection, $range['to']);
$todaySql  = date('Y-m-d');

// 1. Event Inventory & Status KPIs
$kpis = [
    'totalEvents'        => 0,
    'publishedEvents'    => 0,
    'upcomingEvents'     => 0,
    'pastEvents'         => 0,
    'draftEvents'        => 0,
    'totalCapacity'      => 0,
    'availableSeats'     => 0,
    'totalBookings'      => 0,
    'confirmedBookings'  => 0,
    'pendingBookings'    => 0,
    'cancelledBookings'  => 0,
    'completedBookings'  => 0,
    'totalAttendees'     => 0,
    'totalRevenue'       => 0.0,
    'totalRevenueFmt'    => '₹0',
    'totalEnquiries'     => 0,
    'activeCategories'   => 0,
];

$sqlEventsKpi = "
    SELECT
        COUNT(*) AS total_events,
        SUM(CASE WHEN e.event_status = 1 THEN 1 ELSE 0 END) AS published_events,
        SUM(CASE WHEN e.event_status = 1 AND (e.event_start_date >= '{$todaySql}' OR e.event_start_date = '0000-00-00') THEN 1 ELSE 0 END) AS upcoming_events,
        SUM(CASE WHEN e.event_status = 1 AND e.event_start_date < '{$todaySql}' AND e.event_start_date != '0000-00-00' THEN 1 ELSE 0 END) AS past_events,
        SUM(CASE WHEN e.event_status != 1 THEN 1 ELSE 0 END) AS draft_events,
        COALESCE(SUM(CAST(NULLIF(inv.inventory_stock, '') AS UNSIGNED)), 0) AS total_cap,
        COALESCE(SUM(CAST(NULLIF(inv.inventory_current_stock, '') AS UNSIGNED)), 0) AS avail_seats
    FROM {$tblPrefix}event e
    LEFT JOIN {$tblPrefix}inventory inv
        ON inv.inventory_relation_id = e.event_id
        AND inv.inventory_type = 'event'
        AND inv.inventory_site_id = {$siteId}
    WHERE e.event_site_id = {$siteId}
      AND (e.event_type = 'event' OR e.event_type = '' OR e.event_type IS NULL)
";

if ($res = mysqli_query($connection, $sqlEventsKpi)) {
    if ($row = mysqli_fetch_assoc($res)) {
        $kpis['totalEvents']     = (int)($row['total_events'] ?? 0);
        $kpis['publishedEvents'] = (int)($row['published_events'] ?? 0);
        $kpis['upcomingEvents']  = (int)($row['upcoming_events'] ?? 0);
        $kpis['pastEvents']      = (int)($row['past_events'] ?? 0);
        $kpis['draftEvents']     = (int)($row['draft_events'] ?? 0);
        $kpis['totalCapacity']   = (int)($row['total_cap'] ?? 0);
        $kpis['availableSeats']  = (int)($row['avail_seats'] ?? 0);
    }
}

// 2. Active Event Categories
$sqlCatCnt = "SELECT COUNT(*) AS cnt FROM {$tblPrefix}category WHERE category_site_id = {$siteId} AND category_type = 'event' AND category_status = 1";
if ($resCat = mysqli_query($connection, $sqlCatCnt)) {
    if ($rCat = mysqli_fetch_assoc($resCat)) {
        $kpis['activeCategories'] = (int)($rCat['cnt'] ?? 0);
    }
}

// 3. Bookings & Revenue KPIs (from isw_order + isw_cart for event orders in date window)
$sqlBookingKpi = "
    SELECT
        o.order_id,
        o.order_status,
        CAST(COALESCE(NULLIF(o.order_total_price, ''), '0') AS DECIMAL(15,2)) AS order_amt,
        COALESCE(SUM(c.cart_qty), CAST(COALESCE(NULLIF(o.order_product_qty, ''), '1') AS UNSIGNED)) AS seat_qty
    FROM {$tblPrefix}order o
    LEFT JOIN {$tblPrefix}cart c
        ON c.cart_session_id = o.order_cart_session_id
        AND c.cart_site_id = {$siteId}
        AND c.cart_relation_type = 'event'
    WHERE o.order_site_id = {$siteId}
      AND (c.cart_relation_type = 'event' OR o.order_product_type = 'event')
      AND o.order_generate BETWEEN '{$fromEsc}' AND '{$toEsc}'
    GROUP BY o.order_id, o.order_status, o.order_total_price, o.order_product_qty
";

if ($resB = mysqli_query($connection, $sqlBookingKpi)) {
    while ($rowB = mysqli_fetch_assoc($resB)) {
        $kpis['totalBookings']++;
        $st = (int)$rowB['order_status'];
        $amt = (float)$rowB['order_amt'];
        $qty = max(1, (int)$rowB['seat_qty']);

        if ($st === 1) {
            $kpis['confirmedBookings']++;
            $kpis['totalAttendees'] += $qty;
            $kpis['totalRevenue'] += $amt;
        } elseif ($st === 4) {
            $kpis['completedBookings']++;
            $kpis['confirmedBookings']++;
            $kpis['totalAttendees'] += $qty;
            $kpis['totalRevenue'] += $amt;
        } elseif ($st === 3) {
            $kpis['cancelledBookings']++;
        } else {
            $kpis['pendingBookings']++;
            $kpis['totalAttendees'] += $qty;
        }
    }
}

// Include verified payment transactions if higher/present
$sqlTxRev = "
    SELECT COALESCE(SUM(CAST(NULLIF(transaction_amount, '') AS DECIMAL(15,2))), 0) AS tx_rev
    FROM {$tblPrefix}transaction
    WHERE transaction_site_id = {$siteId}
      AND transaction_status = 1
      AND transaction_time BETWEEN '{$fromEsc}' AND '{$toEsc}'
";
if ($resTx = mysqli_query($connection, $sqlTxRev)) {
    if ($rTx = mysqli_fetch_assoc($resTx)) {
        $txRev = (float)($rTx['tx_rev'] ?? 0);
        if ($txRev > $kpis['totalRevenue']) {
            $kpis['totalRevenue'] = $txRev;
        }
    }
}
$kpis['totalRevenueFmt'] = '₹' . number_format($kpis['totalRevenue'], 0);

// 4. Enquiries count
$sqlEnq = "SELECT COUNT(*) AS cnt FROM {$tblPrefix}enquiry WHERE enquiry_site_id = {$siteId} AND enquiry_time BETWEEN '{$fromEsc}' AND '{$toEsc}'";
if ($resE = mysqli_query($connection, $sqlEnq)) {
    if ($rE = mysqli_fetch_assoc($resE)) {
        $kpis['totalEnquiries'] = (int)($rE['cnt'] ?? 0);
    }
}

// 5. Booking & Revenue Trend Chart Series (by date inside range)
$trendMap = [];
$startDayTs = strtotime(substr($range['from'], 0, 10));
$endDayTs   = strtotime(substr($range['to'], 0, 10));
$dayDiff    = max(1, (int)round(($endDayTs - $startDayTs) / 86400) + 1);

if ($dayDiff <= 45) {
    for ($ts = $startDayTs; $ts <= $endDayTs; $ts += 86400) {
        $key = date('Y-m-d', $ts);
        $trendMap[$key] = ['label' => date('d M', $ts), 'bookings' => 0, 'revenue' => 0.0];
    }
    $groupExpr = "DATE(o.order_generate)";
} else {
    $cursor = strtotime(date('Y-m-01', $startDayTs));
    while ($cursor <= $endDayTs) {
        $key = date('Y-m', $cursor);
        $trendMap[$key] = ['label' => date('M Y', $cursor), 'bookings' => 0, 'revenue' => 0.0];
        $cursor = strtotime('+1 month', $cursor);
    }
    $groupExpr = "DATE_FORMAT(o.order_generate, '%Y-%m')";
}

$sqlTrend = "
    SELECT
        {$groupExpr} AS bucket,
        COUNT(DISTINCT o.order_id) AS bookings_cnt,
        COALESCE(SUM(CASE WHEN o.order_status IN (1, 4) THEN CAST(NULLIF(o.order_total_price, '') AS DECIMAL(15,2)) ELSE 0 END), 0) AS rev_sum
    FROM {$tblPrefix}order o
    LEFT JOIN {$tblPrefix}cart c
        ON c.cart_session_id = o.order_cart_session_id
        AND c.cart_site_id = {$siteId}
        AND c.cart_relation_type = 'event'
    WHERE o.order_site_id = {$siteId}
      AND (c.cart_relation_type = 'event' OR o.order_product_type = 'event')
      AND o.order_generate BETWEEN '{$fromEsc}' AND '{$toEsc}'
    GROUP BY bucket
    ORDER BY bucket ASC
";

if ($resT = mysqli_query($connection, $sqlTrend)) {
    while ($rowT = mysqli_fetch_assoc($resT)) {
        $b = $rowT['bucket'];
        if (isset($trendMap[$b])) {
            $trendMap[$b]['bookings'] = (int)$rowT['bookings_cnt'];
            $trendMap[$b]['revenue']  = (float)$rowT['rev_sum'];
        }
    }
}

$trendLabels = [];
$trendBookings = [];
$trendRevenue = [];
foreach ($trendMap as $item) {
    $trendLabels[]   = $item['label'];
    $trendBookings[] = $item['bookings'];
    $trendRevenue[]  = round($item['revenue'], 2);
}

// 6. Category Breakdown Chart
$categoryBreakdown = [];
$sqlCatBreak = "
    SELECT
        COALESCE(NULLIF(cat.category_title, ''), 'Uncategorized') AS category_title,
        COUNT(DISTINCT e.event_id) AS event_count
    FROM {$tblPrefix}event e
    LEFT JOIN {$tblPrefix}category cat
        ON cat.category_id = e.event_category
        AND cat.category_site_id = {$siteId}
    WHERE e.event_site_id = {$siteId}
      AND (e.event_type = 'event' OR e.event_type = '' OR e.event_type IS NULL)
    GROUP BY category_title
    ORDER BY event_count DESC
    LIMIT 8
";
if ($resCB = mysqli_query($connection, $sqlCatBreak)) {
    while ($rowCB = mysqli_fetch_assoc($resCB)) {
        $categoryBreakdown[] = [
            'title' => $rowCB['category_title'],
            'count' => (int)$rowCB['event_count'],
        ];
    }
}

// 7. Upcoming Events List (Next 8 events)
$upcomingEventsList = [];
$sqlUpcoming = "
    SELECT
        e.event_id,
        e.event_title,
        e.event_thumbnail,
        e.event_image,
        e.event_start_date,
        e.event_start_time,
        e.event_end_time,
        e.event_location,
        e.event_status,
        COALESCE(cat.category_title, 'General') AS category_title,
        COALESCE(CAST(NULLIF(inv.inventory_price, '') AS DECIMAL(10,2)), 0) AS price,
        COALESCE(CAST(NULLIF(inv.inventory_current_stock, '') AS SIGNED), 0) AS seats_left,
        COALESCE(CAST(NULLIF(inv.inventory_stock, '') AS SIGNED), 0) AS total_seats,
        COALESCE(l.link_url, '') AS link_url
    FROM {$tblPrefix}event e
    LEFT JOIN {$tblPrefix}category cat
        ON cat.category_id = e.event_category AND cat.category_site_id = {$siteId}
    LEFT JOIN {$tblPrefix}inventory inv
        ON inv.inventory_relation_id = e.event_id AND inv.inventory_type = 'event' AND inv.inventory_site_id = {$siteId}
    LEFT JOIN {$tblPrefix}link l
        ON l.link_relation_id = e.event_id AND l.link_type = 'event' AND l.link_site_id = {$siteId}
    WHERE e.event_site_id = {$siteId}
      AND (e.event_type = 'event' OR e.event_type = '' OR e.event_type IS NULL)
    ORDER BY
        CASE WHEN e.event_start_date >= '{$todaySql}' THEN 0 ELSE 1 END ASC,
        e.event_start_date ASC,
        e.event_id DESC
    LIMIT 8
";
if ($resUp = mysqli_query($connection, $sqlUpcoming)) {
    while ($rUp = mysqli_fetch_assoc($resUp)) {
        $upcomingEventsList[] = [
            'id'           => base64_encode((string)$rUp['event_id']),
            'numeric_id'   => (int)$rUp['event_id'],
            'title'        => $rUp['event_title'],
            'thumbnail'    => $rUp['event_thumbnail'] ?: $rUp['event_image'],
            'start_date'   => ($rUp['event_start_date'] && $rUp['event_start_date'] !== '0000-00-00') ? date('d M Y', strtotime($rUp['event_start_date'])) : 'TBA',
            'raw_date'     => $rUp['event_start_date'],
            'start_time'   => $rUp['event_start_time'],
            'location'     => $rUp['event_location'] ?: 'Online / Studio',
            'category'     => $rUp['category_title'],
            'price'        => (float)$rUp['price'],
            'price_fmt'    => (float)$rUp['price'] > 0 ? '₹' . number_format((float)$rUp['price']) : 'Free',
            'seats_left'   => (int)$rUp['seats_left'],
            'total_seats'  => (int)$rUp['total_seats'],
            'status'       => (int)$rUp['event_status'],
            'is_upcoming'  => ($rUp['event_start_date'] >= $todaySql),
            'link_url'     => $rUp['link_url'],
        ];
    }
}

// 8. Recent Event Bookings (Latest 8 registrations)
$recentBookings = [];
$sqlRecentB = "
    SELECT
        o.order_id,
        o.order_status,
        o.order_total_price,
        o.order_payment_mode,
        o.order_generate,
        COALESCE(NULLIF(p.profile_display_name, ''), NULLIF(CONCAT(p.profile_first_name, ' ', p.profile_last_name), ' '), 'Guest Attendee') AS attendee_name,
        COALESCE(p.profile_email, '') AS attendee_email,
        COALESCE(p.profile_mobile, '') AS attendee_mobile,
        COALESCE(MAX(e.event_title), 'Event Ticket') AS event_title,
        COALESCE(SUM(c.cart_qty), 1) AS ticket_qty
    FROM {$tblPrefix}order o
    LEFT JOIN {$tblPrefix}profile p
        ON p.profile_user_id = o.order_user_id
    LEFT JOIN {$tblPrefix}cart c
        ON c.cart_session_id = o.order_cart_session_id
        AND c.cart_site_id = {$siteId}
        AND c.cart_relation_type = 'event'
    LEFT JOIN {$tblPrefix}event e
        ON e.event_id = c.cart_relation_id
        AND e.event_site_id = {$siteId}
    WHERE o.order_site_id = {$siteId}
      AND (c.cart_relation_type = 'event' OR o.order_product_type = 'event')
    GROUP BY o.order_id, o.order_status, o.order_total_price, o.order_payment_mode, o.order_generate,
             p.profile_display_name, p.profile_first_name, p.profile_last_name, p.profile_email, p.profile_mobile
    ORDER BY o.order_generate DESC
    LIMIT 8
";
if ($resRB = mysqli_query($connection, $sqlRecentB)) {
    while ($rRB = mysqli_fetch_assoc($resRB)) {
        $emailVal = $ctx['isDm'] ? evMaskEmail($rRB['attendee_email']) : $rRB['attendee_email'];
        $phoneVal = $ctx['isDm'] ? evMaskPhone($rRB['attendee_mobile']) : $rRB['attendee_mobile'];
        $recentBookings[] = [
            'order_id'     => (int)$rRB['order_id'],
            'attendee'     => trim((string)$rRB['attendee_name']) ?: 'Guest Attendee',
            'email'        => $emailVal,
            'mobile'       => $phoneVal,
            'event_title'  => $rRB['event_title'],
            'qty'          => (int)$rRB['ticket_qty'],
            'amount'       => (float)$rRB['order_total_price'],
            'amount_fmt'   => '₹' . number_format((float)$rRB['order_total_price']),
            'payment_mode' => strtoupper((string)($rRB['order_payment_mode'] ?: 'ONLINE')),
            'status'       => (int)$rRB['order_status'],
            'booked_at'    => $rRB['order_generate'] ? date('d M Y, h:i A', strtotime($rRB['order_generate'])) : '',
        ];
    }
}

evJsonResponse([
    'status'  => 200,
    'message' => 'Event overview metrics fetched.',
    'data'    => [
        'kpis'                => $kpis,
        'charts'              => [
            'trend' => [
                'labels'   => $trendLabels,
                'bookings' => $trendBookings,
                'revenue'  => $trendRevenue,
            ],
            'categories' => $categoryBreakdown,
            'bookingStatus' => [
                'confirmed' => $kpis['confirmedBookings'],
                'pending'   => $kpis['pendingBookings'],
                'cancelled' => $kpis['cancelledBookings'],
            ],
        ],
        'upcoming_events'     => $upcomingEventsList,
        'recent_bookings'     => $recentBookings,
        'daterange'           => $range,
    ],
]);
