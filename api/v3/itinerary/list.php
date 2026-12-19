<?php

/**
 * V3 Itinerary Search API
 * Endpoint: /api/v3/itinerary/list.php
 * Method: GET / POST
 */

header("Content-type: application/json; charset=utf-8");

if (!isset($connection)) {
    $configPath = $_SERVER['DOCUMENT_ROOT'] . '/lib/configuration/index.php';
    if (file_exists($configPath)) {
        require_once $configPath;
    }
}

require_once LOGIN_CHECK;

$tblPrefix = defined('TABLE_PREFIX') ? TABLE_PREFIX : '';
$siteId    = defined('SITE_ID')      ? (int) SITE_ID : 0;
$userId    = defined('USER_ID')      ? (int) USER_ID : 0;

$reqData = $_GET;
$rawInput = file_get_contents('php://input');
if (!empty($rawInput)) {
    $decoded = json_decode($rawInput, true);
    if (is_array($decoded)) {
        $reqData = array_merge($reqData, $decoded);
    }
}
$reqData = array_merge($_POST, $_REQUEST, $reqData);

$destination = trim((string)($reqData['destination'] ?? ''));
$theme       = trim((string)($reqData['theme'] ?? ''));
$search      = trim((string)($reqData['search'] ?? ''));
$limit       = isset($reqData['limit']) ? max(1, min(100, (int)$reqData['limit'])) : 50;

if (!function_exists('iswItinLikeValue')) {
    function iswItinLikeValue(string $value): string
    {
        return '%' . addcslashes($value, '%_\\') . '%';
    }
}

if (!function_exists('iswItinParseDestination')) {
    /**
     * Split a destination string into place parts and keyword tokens.
     * Handles "City", "State, Country", "City (State, Country)",
     * "Kerala (India)", "(Add New)" tags and free-text lead subjects.
     *
     * @return array{parts: string[], tokens: string[]}
     */
    function iswItinParseDestination(string $destination): array
    {
        $dest = preg_replace('/\(\s*add new\s*\)/i', '', $destination);
        $dest = trim((string)$dest);
        if ($dest === '') {
            return ['parts' => [], 'tokens' => []];
        }

        // "Manali (Himachal Pradesh, India)" -> "Manali, Himachal Pradesh, India"
        $dest = str_replace(['(', ')'], [',', ''], $dest);

        $parts = [];
        foreach (preg_split('/[,|\/]+/', $dest) as $p) {
            $p = strtolower(trim(preg_replace('/\s+/', ' ', $p)));
            if ($p !== '' && !in_array($p, $parts, true)) {
                $parts[] = $p;
            }
        }

        $stopWords = [
            'tour', 'tours', 'package', 'packages', 'trip', 'trips', 'holiday', 'holidays',
            'travel', 'enquiry', 'inquiry', 'days', 'day', 'nights', 'night', 'honeymoon',
            'family', 'with', 'from', 'and', 'the', 'for', 'state'
        ];

        $tokens = [];
        $cleanParts = [];
        foreach ($parts as $p) {
            $words = preg_split('/[\s\-]+/', $p);
            $kept = [];
            foreach ($words as $w) {
                $w = trim($w, " .:;'\"");
                if ($w === '' || ctype_digit($w) || strlen($w) < 3 || in_array($w, $stopWords, true)) {
                    continue;
                }
                $kept[] = $w;
                if (!in_array($w, $tokens, true)) {
                    $tokens[] = $w;
                }
            }
            if (!empty($kept)) {
                $cleanParts[] = implode(' ', $kept);
            }
        }

        if (empty($cleanParts)) {
            $cleanParts = $parts;
        }
        if (empty($tokens)) {
            $tokens = $cleanParts;
        }

        return ['parts' => $cleanParts, 'tokens' => $tokens];
    }
}

if (!function_exists('iswItinRunSearch')) {
    /**
     * Run the package search. Returns rows array, or null on SQL failure.
     */
    function iswItinRunSearch($connection, string $tblPrefix, string $whereSql, string $types, array $params, string $orderSql, int $limit): ?array
    {
        $query = "
            WITH ranked_prices AS (
              SELECT
                tp.tour_package_id,
                tp.tour_package_title,
                tp.tour_package_theme,
                tp.tour_package_template,
                tp.tour_package_duration,
                tp.tour_package_city,
                tp.tour_package_state,
                tp.tour_package_country,
                tp.tour_package_overview,
                tp.tour_package_itinerary,
                tp.tour_package_inclusions,
                tp.tour_package_exclusions,
                tp.tour_package_outstation_vehicle,
                tp.tour_package_localsightseen_vehicle,
                tpp.tour_package_price_id,
                tpp.tour_package_price_type,
                tpp.tour_package_price_mrp_adult,
                tpp.tour_package_price_mrp_child,
                tpp.tour_package_price_selling_adult,
                tpp.tour_package_price_selling_child,
                tpp.tour_package_price_net_adult,
                tpp.tour_package_price_net_child,
                tpp.tour_package_price_agent_adult,
                tpp.tour_package_price_agent_child,
                COALESCE(tpp.tour_package_price_selling_adult, tpp.tour_package_price_mrp_adult, 0) AS tour_package_price_adult,
                COALESCE(tpp.tour_package_price_selling_child, tpp.tour_package_price_mrp_child, 0) AS tour_package_price_child,
                0 AS tour_package_price_infant,
                ROW_NUMBER() OVER (
                  PARTITION BY tp.tour_package_id
                  ORDER BY
                    CASE TRIM(tpp.tour_package_price_type)
                      WHEN 'double' THEN 1
                      WHEN 'single' THEN 2
                      ELSE 3
                    END
                ) AS rn
              FROM {$tblPrefix}tour_package tp
              LEFT JOIN {$tblPrefix}tour_package_price tpp
                ON tpp.tour_package_price_parent_id = tp.tour_package_id
              WHERE {$whereSql}
            )
            SELECT * FROM ranked_prices WHERE rn = 1
            ORDER BY {$orderSql}
            LIMIT {$limit}
        ";

        $stmt = mysqli_prepare($connection, $query);
        if (!$stmt) {
            error_log('[v3/itinerary/list] prepare failed: ' . mysqli_error($connection));
            return null;
        }
        if ($types !== '') {
            mysqli_stmt_bind_param($stmt, $types, ...$params);
        }
        if (!mysqli_stmt_execute($stmt)) {
            error_log('[v3/itinerary/list] execute failed: ' . mysqli_stmt_error($stmt));
            mysqli_stmt_close($stmt);
            return null;
        }
        $res = mysqli_stmt_get_result($stmt);
        $rows = [];
        if ($res) {
            while ($row = mysqli_fetch_assoc($res)) {
                $rows[] = $row;
            }
        }
        mysqli_stmt_close($stmt);
        return $rows;
    }
}

// Base filters: tenant + Live status (+ optional theme / search)
$baseWhere  = ['tp.tour_package_site_id = ?', 'tp.tour_package_status = 1'];
$baseTypes  = 'i';
$baseParams = [$siteId];

$themeLower = strtolower($theme);
if ($theme !== '' && $themeLower !== 'select' && $themeLower !== 'all') {
    $baseWhere[]  = 'LOWER(TRIM(tp.tour_package_theme)) = ?';
    $baseTypes   .= 's';
    $baseParams[] = $themeLower;
}

if ($search !== '') {
    $baseWhere[]  = '(tp.tour_package_title LIKE ? OR tp.tour_package_city LIKE ? OR tp.tour_package_state LIKE ?)';
    $like = iswItinLikeValue($search);
    $baseTypes   .= 'sss';
    array_push($baseParams, $like, $like, $like);
}

$placeMatchSql = '(tp.tour_package_city LIKE ? OR tp.tour_package_state LIKE ? OR tp.tour_package_country LIKE ? OR tp.tour_package_title LIKE ?)';
$parsed = iswItinParseDestination($destination);

$itineraryList = null;

if (empty($parsed['parts'])) {
    $itineraryList = iswItinRunSearch(
        $connection, $tblPrefix, implode(' AND ', $baseWhere), $baseTypes, $baseParams,
        'tour_package_id DESC', $limit
    );
} else {
    // Tier 1: every place part must match city/state/country/title
    $where  = $baseWhere;
    $types  = $baseTypes;
    $params = $baseParams;
    foreach ($parsed['parts'] as $part) {
        $like = iswItinLikeValue($part);
        $where[] = $placeMatchSql;
        $types  .= 'ssss';
        array_push($params, $like, $like, $like, $like);
    }
    $itineraryList = iswItinRunSearch(
        $connection, $tblPrefix, implode(' AND ', $where), $types, $params,
        'tour_package_id DESC', $limit
    );

    // Tier 2: any keyword token matches, ranked by relevance
    if (is_array($itineraryList) && count($itineraryList) === 0 && !empty($parsed['tokens'])) {
        $where   = $baseWhere;
        $types   = $baseTypes;
        $params  = $baseParams;
        $orParts = [];
        $scoreSql = [];
        $scoreTypes = '';
        $scoreParams = [];
        foreach ($parsed['tokens'] as $token) {
            $like = iswItinLikeValue($token);
            $orParts[] = $placeMatchSql;
            $types    .= 'ssss';
            array_push($params, $like, $like, $like, $like);
            $scoreSql[] = '(CASE WHEN tp.tour_package_title LIKE ? OR tp.tour_package_city LIKE ? THEN 2 '
                        . 'WHEN tp.tour_package_state LIKE ? OR tp.tour_package_country LIKE ? THEN 1 ELSE 0 END)';
            $scoreTypes .= 'ssss';
            array_push($scoreParams, $like, $like, $like, $like);
        }
        $where[] = '(' . implode(' OR ', $orParts) . ')';

        // Score in the outer ORDER BY against ranked_prices columns (no tp. alias there).
        $outerScore = str_replace('tp.', '', implode(' + ', $scoreSql));
        $itineraryList = iswItinRunSearch(
            $connection, $tblPrefix, implode(' AND ', $where),
            $types . $scoreTypes, array_merge($params, $scoreParams),
            "({$outerScore}) DESC, tour_package_id DESC", $limit
        );
    }
}

if (is_array($itineraryList)) {
    foreach ($itineraryList as $i => $row) {
        // Decode itinerary JSON if stored as JSON string
        if (!empty($row['tour_package_itinerary'])) {
            $decodedItin = json_decode($row['tour_package_itinerary'], true);
            if (json_last_error() === JSON_ERROR_NONE) {
                $row['parsed_itinerary'] = $decodedItin;
            }
        }
        $row['tour_package_overview'] = stripslashes($row['tour_package_overview'] ?? '');
        $row['overview'] = $row['tour_package_overview'];
        // Ensure template identifier is present
        $row['tour_package_template'] = !empty($row['tour_package_template']) ? $row['tour_package_template'] : 'mit';
        $itineraryList[$i] = $row;
    }

    $count = count($itineraryList);
    if ($count > 0) {
        http_response_code(200);
        echo json_encode([
            'status'        => 'success',
            'httpStatus'    => 200,
            'msg'           => "Found {$count} matching tour packages.",
            'count'         => $count,
            'itineraryList' => $itineraryList
        ]);
    } else {
        http_response_code(200);
        echo json_encode([
            'status'        => 'warning',
            'httpStatus'    => 404,
            'msg'           => "No tour packages found for '{$destination}'.",
            'count'         => 0,
            'itineraryList' => []
        ]);
    }
} else {
    http_response_code(500);
    echo json_encode([
        'status'        => 'error',
        'httpStatus'    => 500,
        'msg'           => 'Failed to search tour packages.',
        'itineraryList' => []
    ]);
}
