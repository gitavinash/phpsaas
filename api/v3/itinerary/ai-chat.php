<?php
/**
 * V3 Live Aleya AI Custom Itinerary Builder API
 * Endpoint: /api/v3/itinerary/ai-chat.php (clean route: /api/v3/itinerary/ai-chat/)
 * Method: GET (?action=context) | POST (SSE live stream or JSON)
 * Purpose: Streams Aleya AI itinerary creation grounded strictly in current site data
 *          (properties/hotels, rooms, vehicles/fleet, existing tour packages & pricing, policies, and lead details).
 */

@set_time_limit(180);
@ini_set('display_errors', '0');

if (empty($_SERVER['DOCUMENT_ROOT'])) {
    $_SERVER['DOCUMENT_ROOT'] = dirname(__DIR__, 3);
}

if (!isset($connection)) {
    if (file_exists($_SERVER['DOCUMENT_ROOT'] . '/config.php')) {
        require_once $_SERVER['DOCUMENT_ROOT'] . '/config.php';
    }
    if (file_exists($_SERVER['DOCUMENT_ROOT'] . '/lib/modules/connection.php')) {
        require_once $_SERVER['DOCUMENT_ROOT'] . '/lib/modules/connection.php';
    }
    if (file_exists($_SERVER['DOCUMENT_ROOT'] . '/lib/modules/siteStatus.php')) {
        @require_once $_SERVER['DOCUMENT_ROOT'] . '/lib/modules/siteStatus.php';
    }
    if (file_exists($_SERVER['DOCUMENT_ROOT'] . '/lib/configuration/index.php')) {
        @require_once $_SERVER['DOCUMENT_ROOT'] . '/lib/configuration/index.php';
    }
}

if (!defined('LOGIN_CHECK')) {
    define('LOGIN_CHECK', $_SERVER['DOCUMENT_ROOT'] . '/lib/modules/isLogin.php');
}
if (file_exists(LOGIN_CHECK)) {
    require_once LOGIN_CHECK;
}

$tblPrefix  = (defined('TABLE_PREFIX') && TABLE_PREFIX !== '') ? TABLE_PREFIX : 'isw_';
$siteId     = defined('SITE_ID') ? (int) SITE_ID : (int) ($_SESSION['site_id'] ?? 0);
$userId     = defined('USER_ID') ? (int) USER_ID : (int) ($_SESSION['user_id'] ?? 0);
$accessType = isset($site_access_type) ? strtolower(trim((string) $site_access_type)) : 'administrator';

if ($siteId <= 0 && !empty($_SERVER['HTTP_HOST']) && isset($connection) && ($connection instanceof mysqli)) {
    $host = preg_replace('/:\d+$/', '', strtolower(trim((string) $_SERVER['HTTP_HOST'])));
    if ($host !== '') {
        $escHost = mysqli_real_escape_string($connection, $host);
        $sRes = @mysqli_query($connection, "SELECT site_id FROM {$tblPrefix}site WHERE LOWER(site_domain) = '{$escHost}' OR LOWER(site_url) LIKE '%{$escHost}%' LIMIT 1");
        if ($sRes && ($sRow = mysqli_fetch_assoc($sRes))) {
            $siteId = (int) $sRow['site_id'];
        }
    }
}

if ($accessType === 'digital_marketing') {
    header("Content-Type: application/json; charset=utf-8");
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Access denied for current user role.']);
    exit();
}

// Release PHP session lock before long-running DB / streaming work
if (session_status() === PHP_SESSION_ACTIVE) {
    @session_write_close();
}

require_once __DIR__ . '/itinerary_engine.php';

$chatGptHelperPath = $_SERVER['DOCUMENT_ROOT'] . '/lib/modules/chatgpt.php';
if (file_exists($chatGptHelperPath)) {
    require_once $chatGptHelperPath;
}

// Parse request body + query params
$rawInput = file_get_contents('php://input');
$jsonBody = !empty($rawInput) ? json_decode($rawInput, true) : null;
$reqData = array_merge($_GET, $_POST);
if (is_array($jsonBody)) {
    $reqData = array_merge($reqData, $jsonBody);
}

/**
 * Execute mysqli_query safely without throwing uncaught PHP 8+ mysqli_sql_exception.
 */
function v3ItinAiSafeQuery($connection, string $sql)
{
    if (!$connection || !($connection instanceof mysqli)) {
        return false;
    }
    try {
        return @mysqli_query($connection, $sql);
    } catch (\Throwable $e) {
        return false;
    }
}

/**
 * Decode numeric or base64-encoded entity ID.
 */
function v3ItinAiDecodeId($rawVal): int
{
    if (is_numeric($rawVal) && (int) $rawVal > 0) {
        return (int) $rawVal;
    }
    $str = trim((string) $rawVal);
    if ($str === '') {
        return 0;
    }
    $decoded = base64_decode($str, true);
    if ($decoded !== false && is_numeric($decoded) && (int) $decoded > 0) {
        return (int) $decoded;
    }
    return 0;
}

/**
 * Extract destination/search keywords from text to prioritize relevant site inventory.
 */
function v3ItinAiExtractKeywords(string $text): array
{
    $clean = strtolower(preg_replace('/[^a-z0-9\s]/', ' ', $text));
    $stopWords = [
        'create', 'make', 'build', 'generate', 'plan', 'send', 'custom', 'itinerary', 'tour', 'package',
        'trip', 'holiday', 'vacation', 'travel', 'for', 'with', 'from', 'to', 'in', 'on', 'at', 'of', 'and',
        'the', 'a', 'an', 'days', 'day', 'nights', 'night', 'adults', 'adult', 'children', 'child', 'infants',
        'infant', 'starting', 'pickup', 'drop', 'hotel', 'hotels', 'stay', 'vehicle', 'cab', 'car', 'budget',
        'star', 'please', 'need', 'want', 'quote', 'quotation', 'proposal', 'details', 'lead', 'customer'
    ];
    $parts = preg_split('/\s+/', trim($clean));
    $keywords = [];
    foreach ($parts as $p) {
        if (strlen($p) >= 3 && !in_array($p, $stopWords, true) && !is_numeric($p)) {
            $keywords[] = $p;
        }
    }
    return array_values(array_unique($keywords));
}

/**
 * Fetch current tenant site context: company settings, lead profile, active hotels/rooms, fleet vehicles, and packages.
 */
function v3ItinAiLoadSiteContext($connection, string $tblPrefix, int $siteId, int $leadId, string $searchText = ''): array
{
    $ctx = [
        'site_id'         => $siteId,
        'site_name'       => defined('SITE_NAME') && SITE_NAME !== '' ? SITE_NAME : 'Travel Agency',
        'currency_symbol' => defined('CURRENCY_SYMBOL') && CURRENCY_SYMBOL !== '' ? CURRENCY_SYMBOL : '₹',
        'currency_code'   => defined('CURRENCY_DEFAULT') && CURRENCY_DEFAULT !== '' ? CURRENCY_DEFAULT : 'INR',
        'company_nature'  => defined('COMPANY_NATURE') ? strtolower((string) COMPANY_NATURE) : 'travel_agency',
        'default_template'=> 'mit',
        'lead'            => null,
        'hotels'          => [],
        'vehicles'        => [],
        'packages'        => [],
        'cities'          => [],
        'counts'          => [
            'hotels'   => 0,
            'vehicles' => 0,
            'packages' => 0,
        ],
    ];

    if (!$connection || !($connection instanceof mysqli)) {
        return $ctx;
    }

    $siteCondPrefix = $siteId > 0 ? "site_configuration_site_id = {$siteId}" : "1=1";

    // 1. Site configuration & branding
    $cfgKeys = "'company_name','company_nature','currency_symbol','currency_default','company_address'";
    $cfgSql = "SELECT site_configuration_key, site_configuration_value
               FROM {$tblPrefix}site_configuration
               WHERE {$siteCondPrefix}
                 AND site_configuration_key IN ({$cfgKeys})
                 AND site_configuration_status = 1";
    if ($cfgRes = v3ItinAiSafeQuery($connection, $cfgSql)) {
        while ($row = mysqli_fetch_assoc($cfgRes)) {
            $k = $row['site_configuration_key'];
            $v = trim((string) $row['site_configuration_value']);
            if ($v === '') continue;
            if ($k === 'company_name') $ctx['site_name'] = $v;
            if ($k === 'company_nature') $ctx['company_nature'] = strtolower($v);
            if ($k === 'currency_symbol') $ctx['currency_symbol'] = $v;
            if ($k === 'currency_default') $ctx['currency_code'] = $v;
        }
    }

    // 2. Lead details (tenant-isolated across enquiry + enquiry_profile, no sensitive PII sent to LLM)
    if ($leadId > 0) {
        $leadSql = "SELECT e.enquiry_id, e.enquiry_first_name, e.enquiry_middle_name, e.enquiry_last_name,
                           e.enquiry_subject, e.enquiry_message, e.enquiry_query,
                           ep.date_of_travel, ep.number_of_days, ep.number_of_adults,
                           ep.number_of_childrens, ep.number_of_infants, ep.current_location,
                           ep.pickup_location, ep.drop_location, ep.requirements
                    FROM {$tblPrefix}enquiry e
                    LEFT JOIN {$tblPrefix}enquiry_profile ep
                      ON ep.enquiry_profile_ref_id = e.enquiry_id
                    WHERE e.enquiry_id = {$leadId}
                      AND e.enquiry_site_id = {$siteId}
                    ORDER BY ep.status DESC, ep.enquiry_profile_id DESC
                    LIMIT 1";
        if ($lRes = v3ItinAiSafeQuery($connection, $leadSql)) {
            if ($lRow = mysqli_fetch_assoc($lRes)) {
                $extra = [];
                if (!empty($lRow['enquiry_message'])) {
                    $dec = json_decode((string) $lRow['enquiry_message'], true);
                    if (is_array($dec)) {
                        $extra = $dec;
                    }
                }
                $firstName = trim((string) ($lRow['enquiry_first_name'] ?? ''));
                $middleName = trim((string) ($lRow['enquiry_middle_name'] ?? ''));
                $lastName  = trim((string) ($lRow['enquiry_last_name'] ?? ''));
                $name      = trim(preg_replace('/\s+/', ' ', "{$firstName} {$middleName} {$lastName}"));
                if ($name === '') {
                    $name = trim((string) ($extra['name'] ?? ($extra['full_name'] ?? 'Valued Guest')));
                }
                $dest = trim((string) ($extra['destination'] ?? ($extra['city'] ?? ($lRow['drop_location'] ?? ($lRow['enquiry_query'] ?? '')))));
                if ($dest === '' && !empty($lRow['enquiry_subject'])) {
                    $rawSubj = trim((string) $lRow['enquiry_subject']);
                    if (!preg_match('/\b(whatsapp|web\s*inquiry|general\s*enquiry|tour\s*package\s*enquiry|website)\b/i', $rawSubj)) {
                        $cleanSubj = trim((string) preg_replace('/\b(\d+N\/?\d*D|\d+\s*(nights?|days?)|tour|package|holiday|trip|custom|itinerary|enquiry|booking)\b/i', '', $rawSubj));
                        $cleanSubj = trim((string) preg_replace('/\s+/', ' ', $cleanSubj));
                        $dest = $cleanSubj !== '' ? $cleanSubj : $rawSubj;
                    }
                }
                $travelDate = trim((string) ($lRow['date_of_travel'] ?? ($extra['date_of_travel'] ?? ($extra['travel_date'] ?? ''))));
                if ($travelDate === '0000-00-00' || $travelDate === '1970-01-01') {
                    $travelDate = '';
                }
                $ctx['lead'] = [
                    'id'           => (int) $lRow['enquiry_id'],
                    'name'         => $name,
                    'subject'      => trim((string) ($lRow['enquiry_subject'] ?? '')),
                    'destination'  => $dest,
                    'travel_date'  => $travelDate,
                    'duration_days'=> max(0, (int) ($lRow['number_of_days'] ?? ($extra['number_of_days'] ?? ($extra['duration'] ?? 0)))),
                    'adults'       => max(1, (int) ($lRow['number_of_adults'] ?? ($extra['number_of_adults'] ?? ($extra['adults'] ?? 2)))),
                    'children'     => max(0, (int) ($lRow['number_of_childrens'] ?? ($extra['number_of_childrens'] ?? ($extra['children'] ?? 0)))),
                    'infants'      => max(0, (int) ($lRow['number_of_infants'] ?? ($extra['number_of_infants'] ?? ($extra['infants'] ?? 0)))),
                    'pickup'       => trim((string) ($lRow['pickup_location'] ?? ($extra['pickup_location'] ?? ($lRow['current_location'] ?? '')))),
                    'drop'         => trim((string) ($lRow['drop_location'] ?? ($extra['drop_location'] ?? $dest))),
                    'requirements' => trim((string) ($lRow['requirements'] ?? ($extra['requirements'] ?? ($extra['msg'] ?? ($extra['message'] ?? ''))))),
                ];
            }
        }
    }

    $keywordSource = $searchText;
    if (!empty($ctx['lead'])) {
        $keywordSource .= ' ' . ($ctx['lead']['destination'] ?? '') . ' ' . ($ctx['lead']['subject'] ?? '');
    }
    $keywords = v3ItinAiExtractKeywords($keywordSource);

    // 3. Site Properties (Hotels) & Rooms (strictly scoped by property_site_id)
    $propCountSql = "SELECT COUNT(*) AS cnt FROM {$tblPrefix}property WHERE property_site_id = {$siteId} AND property_status = 1";
    if ($cRes = v3ItinAiSafeQuery($connection, $propCountSql)) {
        $ctx['counts']['hotels'] = (int) (mysqli_fetch_assoc($cRes)['cnt'] ?? 0);
    }

    $propOrderExpr = "0";
    if (!empty($keywords)) {
        $whenParts = [];
        foreach (array_slice($keywords, 0, 6) as $kw) {
            $escKw = mysqli_real_escape_string($connection, $kw);
            $whenParts[] = "LOWER(p.property_city) LIKE '%{$escKw}%' OR LOWER(COALESCE(p.property_state, '')) LIKE '%{$escKw}%' OR LOWER(COALESCE(p.property_country, '')) LIKE '%{$escKw}%' OR LOWER(p.property_title) LIKE '%{$escKw}%'";
        }
        if (!empty($whenParts)) {
            $propOrderExpr = "CASE WHEN (" . implode(' OR ', $whenParts) . ") THEN 0 ELSE 1 END";
        }
    }

    $propSql = "SELECT p.property_id, p.property_title, TRIM(p.property_city) AS property_city,
                       TRIM(COALESCE(p.property_state, '')) AS property_state,
                       TRIM(COALESCE(p.property_country, '')) AS property_country,
                       p.property_type,
                       GROUP_CONCAT(
                           DISTINCT CONCAT(
                               r.room_id, '|', COALESCE(r.room_type, 'Standard Room'), '|',
                               COALESCE(r.room_cp_b2c, 0), '|', COALESCE(r.room_map_b2c, 0)
                           ) ORDER BY r.room_id ASC SEPARATOR ';;'
                       ) AS rooms_info
                FROM {$tblPrefix}property p
                LEFT JOIN {$tblPrefix}room r
                  ON r.room_property_id = p.property_id
                 AND r.room_site_id = {$siteId}
                WHERE p.property_site_id = {$siteId}
                  AND p.property_status = 1
                GROUP BY p.property_id
                ORDER BY {$propOrderExpr} ASC, p.property_title ASC
                LIMIT 60";
    if ($pRes = v3ItinAiSafeQuery($connection, $propSql)) {
        $cityMap = [];
        while ($row = mysqli_fetch_assoc($pRes)) {
            $rooms = [];
            $rawRooms = trim((string) ($row['rooms_info'] ?? ''));
            if ($rawRooms !== '') {
                foreach (explode(';;', $rawRooms) as $ri) {
                    $rParts = explode('|', $ri);
                    $rType = trim((string) ($rParts[1] ?? ''));
                    if ($rType !== '') {
                        $rooms[] = [
                            'id'       => (int) ($rParts[0] ?? 0),
                            'name'     => ucwords(str_replace('_', ' ', $rType)),
                            'cp_rate'  => (int) ($rParts[2] ?? 0),
                            'map_rate' => (int) ($rParts[3] ?? 0),
                        ];
                    }
                }
            }
            if (empty($rooms)) {
                $rooms[] = ['id' => 0, 'name' => 'Deluxe Room', 'cp_rate' => 0, 'map_rate' => 0];
            }
            $cityVal = ucwords(strtolower(trim((string) ($row['property_city'] ?? ''))));
            $stateVal = ucwords(strtolower(trim((string) ($row['property_state'] ?? ''))));
            if ($cityVal !== '') {
                $cityMap[$cityVal] = true;
            }
            $ctx['hotels'][] = [
                'id'      => (int) $row['property_id'],
                'title'   => trim((string) $row['property_title']),
                'city'    => $cityVal,
                'state'   => $stateVal,
                'country' => trim((string) ($row['property_country'] ?? '')),
                'type'    => trim((string) ($row['property_type'] ?? '3_star_hotel')),
                'rooms'   => array_slice($rooms, 0, 5),
            ];
        }
        $ctx['cities'] = array_keys($cityMap);
    }

    // 4. Site Vehicles / Fleet (strictly scoped by vehicle_site_id)
    $vehCountSql = "SELECT COUNT(*) AS cnt FROM {$tblPrefix}vehicles WHERE vehicle_site_id = {$siteId}";
    if ($vcRes = v3ItinAiSafeQuery($connection, $vehCountSql)) {
        $ctx['counts']['vehicles'] = (int) (mysqli_fetch_assoc($vcRes)['cnt'] ?? 0);
    }

    $vehSql = "SELECT vehicle_id, vehicle_title, vehicle_type, vehicle_seating, vehicle_per_km_rate_with_tax
               FROM {$tblPrefix}vehicles
               WHERE vehicle_site_id = {$siteId}
               ORDER BY vehicle_title ASC
               LIMIT 40";
    if ($vRes = v3ItinAiSafeQuery($connection, $vehSql)) {
        while ($row = mysqli_fetch_assoc($vRes)) {
            $ctx['vehicles'][] = [
                'id'          => (int) $row['vehicle_id'],
                'title'       => trim((string) $row['vehicle_title']),
                'type'        => trim((string) ($row['vehicle_type'] ?? '')),
                'seating'     => (int) ($row['vehicle_seating'] ?? 0),
                'per_km_rate' => (float) ($row['vehicle_per_km_rate_with_tax'] ?? 0),
            ];
        }
    }

    // 5. Site Active Tour Packages & Pricing Benchmarks (strictly scoped by tour_package_site_id)
    $pkgCountSql = "SELECT COUNT(*) AS cnt FROM {$tblPrefix}tour_package WHERE tour_package_site_id = {$siteId} AND tour_package_status = 1";
    if ($pcRes = v3ItinAiSafeQuery($connection, $pkgCountSql)) {
        $ctx['counts']['packages'] = (int) (mysqli_fetch_assoc($pcRes)['cnt'] ?? 0);
    }

    $pkgOrderExpr = "0";
    if (!empty($keywords)) {
        $whenPkg = [];
        foreach (array_slice($keywords, 0, 6) as $kw) {
            $escKw = mysqli_real_escape_string($connection, $kw);
            $whenPkg[] = "LOWER(tp.tour_package_title) LIKE '%{$escKw}%' OR LOWER(tp.tour_package_city) LIKE '%{$escKw}%' OR LOWER(tp.tour_package_state) LIKE '%{$escKw}%' OR LOWER(tp.tour_package_country) LIKE '%{$escKw}%'";
        }
        if (!empty($whenPkg)) {
            $pkgOrderExpr = "CASE WHEN (" . implode(' OR ', $whenPkg) . ") THEN 0 ELSE 1 END";
        }
    }

    $pkgSql = "SELECT tp.tour_package_id, tp.tour_package_title, tp.tour_package_theme,
                      tp.tour_package_template, tp.tour_package_duration,
                      tp.tour_package_city, tp.tour_package_state, tp.tour_package_country,
                      tp.tour_package_outstation_vehicle, tp.tour_package_localsightseen_vehicle,
                      tp.tour_package_inclusions, tp.tour_package_exclusions,
                      COALESCE(MAX(tpp.tour_package_price_selling_adult), MAX(tpp.tour_package_price_mrp_adult), 0) AS adult_rate,
                      COALESCE(MAX(tpp.tour_package_price_selling_child), MAX(tpp.tour_package_price_mrp_child), 0) AS child_rate
               FROM {$tblPrefix}tour_package tp
               LEFT JOIN {$tblPrefix}tour_package_price tpp
                 ON tpp.tour_package_price_parent_id = tp.tour_package_id
                AND tpp.tour_package_price_site_id = {$siteId}
               WHERE tp.tour_package_site_id = {$siteId}
                 AND tp.tour_package_status = 1
               GROUP BY tp.tour_package_id
               ORDER BY {$pkgOrderExpr} ASC, tp.tour_package_id DESC
               LIMIT 20";
    if ($pkRes = v3ItinAiSafeQuery($connection, $pkgSql)) {
        $templateCounts = [];
        while ($row = mysqli_fetch_assoc($pkRes)) {
            $tpl = trim((string) ($row['tour_package_template'] ?? 'mit'));
            if ($tpl !== '') {
                $templateCounts[$tpl] = ($templateCounts[$tpl] ?? 0) + 1;
            }
            $ctx['packages'][] = [
                'id'                 => (int) $row['tour_package_id'],
                'title'              => trim((string) $row['tour_package_title']),
                'theme'              => trim((string) ($row['tour_package_theme'] ?? 'standard')),
                'duration_nights'    => max(1, (int) ($row['tour_package_duration'] ?? 3)),
                'city'               => trim((string) ($row['tour_package_city'] ?? '')),
                'state'              => trim((string) ($row['tour_package_state'] ?? '')),
                'country'            => trim((string) ($row['tour_package_country'] ?? '')),
                'outstation_vehicle' => trim((string) ($row['tour_package_outstation_vehicle'] ?? '')),
                'local_vehicle'      => trim((string) ($row['tour_package_localsightseen_vehicle'] ?? '')),
                'adult_rate'         => (float) ($row['adult_rate'] ?? 0),
                'child_rate'         => (float) ($row['child_rate'] ?? 0),
                'inclusions'         => mb_substr(strip_tags((string) ($row['tour_package_inclusions'] ?? '')), 0, 260),
                'exclusions'         => mb_substr(strip_tags((string) ($row['tour_package_exclusions'] ?? '')), 0, 260),
            ];
        }
        if (!empty($templateCounts)) {
            arsort($templateCounts);
            $ctx['default_template'] = (string) array_key_first($templateCounts);
        }
    }

    return $ctx;
}

/**
 * Resolve & normalize generated itinerary JSON strictly against current site inventory.
 */
function v3ItinAiGroundItineraryWithSiteData(array $rawItin, array $siteCtx): array
{
    $hotelsById = [];
    $hotelsList = $siteCtx['hotels'] ?? [];
    foreach ($hotelsList as $h) {
        $hotelsById[(int) $h['id']] = $h;
    }
    $vehiclesList = $siteCtx['vehicles'] ?? [];
    $lead = $siteCtx['lead'] ?? [];

    $adults = max(1, (int) ($rawItin['adults'] ?? ($lead['adults'] ?? 2)));
    $children = max(0, (int) ($rawItin['children'] ?? ($lead['children'] ?? 0)));
    $infants = max(0, (int) ($rawItin['infants'] ?? ($lead['infants'] ?? 0)));

    $adultRate = (float) ($rawItin['adult_per_person'] ?? ($rawItin['adult_price'] ?? 0));
    $childRate = (float) ($rawItin['child_per_person'] ?? ($rawItin['child_price'] ?? 0));
    $infantRate = (float) ($rawItin['infant_per_person'] ?? ($rawItin['infant_price'] ?? 0));
    $totalPrice = (float) ($rawItin['total_price'] ?? 0);

    // If pricing is missing, derive benchmark from matching site package
    if ($adultRate <= 0 && $totalPrice <= 0 && !empty($siteCtx['packages'])) {
        foreach ($siteCtx['packages'] as $pkg) {
            if ((float) $pkg['adult_rate'] > 0) {
                $adultRate = (float) $pkg['adult_rate'];
                if ($childRate <= 0 && (float) $pkg['child_rate'] > 0) {
                    $childRate = (float) $pkg['child_rate'];
                }
                break;
            }
        }
    }

    if ($totalPrice <= 0 && $adultRate > 0) {
        $totalPrice = round(($adultRate * $adults) + ($childRate * $children) + ($infantRate * $infants));
    } elseif ($adultRate <= 0 && $totalPrice > 0) {
        $rem = max(0, $totalPrice - ($childRate * $children) - ($infantRate * $infants));
        $adultRate = round($rem / $adults);
    }

    $daysInput = is_array($rawItin['days'] ?? null) ? $rawItin['days'] : [];
    $groundedDays = [];
    $matchedHotelsUsed = [];
    $matchedVehiclesUsed = [];

    foreach ($daysInput as $idx => $d) {
        if (!is_array($d)) continue;
        $dayNum = $idx + 1;
        $dayCity = trim((string) ($d['city'] ?? ($d['stay'] ?? ($rawItin['destination_city'] ?? ''))));
        $cityLower = strtolower($dayCity);
        $isNoStay = ($dayCity === '' || strpos($cityLower, 'transit') !== false || strpos($cityLower, 'departure') !== false || strpos($cityLower, 'tour end') !== false || strpos($cityLower, 'no stay') !== false);

        $showHotel = isset($d['show_hotel']) ? (int) ((bool) $d['show_hotel']) : ($isNoStay ? 0 : 1);
        if ($isNoStay) {
            $showHotel = 0;
        }

        // Match hotel from current site inventory
        $hotelId = (int) ($d['hotel_id'] ?? 0);
        $hotelTitle = trim((string) ($d['hotel_title'] ?? ($d['hotel'] ?? '')));
        $hotelStars = trim((string) ($d['hotel_stars'] ?? '3_star_hotel'));
        $roomType = trim((string) ($d['room_type'] ?? 'Deluxe Room'));
        $matchedHotel = null;

        if ($showHotel === 1) {
            if ($hotelId > 0 && isset($hotelsById[$hotelId])) {
                $matchedHotel = $hotelsById[$hotelId];
            } elseif ($hotelTitle !== '') {
                $titleLower = strtolower($hotelTitle);
                foreach ($hotelsList as $h) {
                    $hTitleLower = strtolower($h['title']);
                    if ($hTitleLower === $titleLower || strpos($hTitleLower, $titleLower) !== false || strpos($titleLower, $hTitleLower) !== false) {
                        $matchedHotel = $h;
                        break;
                    }
                }
            }
            if (!$matchedHotel && $dayCity !== '') {
                foreach ($hotelsList as $h) {
                    $hCityLower = strtolower($h['city'] ?? '');
                    if ($hCityLower !== '' && ($hCityLower === $cityLower || strpos($hCityLower, $cityLower) !== false || strpos($cityLower, $hCityLower) !== false)) {
                        $matchedHotel = $h;
                        break;
                    }
                }
                if (!$matchedHotel) {
                    foreach ($hotelsList as $h) {
                        $hStateLower = strtolower($h['state'] ?? '');
                        if ($hStateLower !== '' && ($hStateLower === $cityLower || strpos($hStateLower, $cityLower) !== false || strpos($cityLower, $hStateLower) !== false)) {
                            $matchedHotel = $h;
                            break;
                        }
                    }
                }
            }

            if ($matchedHotel) {
                $hotelId = (int) $matchedHotel['id'];
                $hotelTitle = $matchedHotel['title'];
                if (!empty($matchedHotel['type'])) {
                    $hotelStars = $matchedHotel['type'];
                }
                if (!empty($matchedHotel['rooms'])) {
                    $roomFound = false;
                    foreach ($matchedHotel['rooms'] as $rm) {
                        if (strcasecmp($rm['name'], $roomType) === 0) {
                            $roomType = $rm['name'];
                            $roomFound = true;
                            break;
                        }
                    }
                    if (!$roomFound) {
                        $roomType = $matchedHotel['rooms'][0]['name'];
                    }
                }
                if (!in_array($hotelTitle, $matchedHotelsUsed, true)) {
                    $matchedHotelsUsed[] = $hotelTitle;
                }
            } else {
                $hotelId = 0;
            }
        } else {
            $hotelId = 0;
            $hotelTitle = '';
            $roomType = '';
        }

        // Match vehicle from current site fleet
        $vehicleTitle = trim((string) ($d['vehicle'] ?? ''));
        if (!empty($vehiclesList)) {
            $vMatched = null;
            if ($vehicleTitle !== '') {
                $vLower = strtolower($vehicleTitle);
                foreach ($vehiclesList as $v) {
                    $vtLower = strtolower($v['title']);
                    $vTypeLower = strtolower($v['type']);
                    if ($vtLower === $vLower || strpos($vtLower, $vLower) !== false || strpos($vLower, $vtLower) !== false || ($vTypeLower !== '' && strpos($vLower, $vTypeLower) !== false)) {
                        $vMatched = $v;
                        break;
                    }
                }
            }
            if (!$vMatched) {
                $vMatched = $vehiclesList[0];
            }
            if ($vMatched) {
                $vehicleTitle = $vMatched['title'];
                if (!in_array($vehicleTitle, $matchedVehiclesUsed, true)) {
                    $matchedVehiclesUsed[] = $vehicleTitle;
                }
            }
        }
        if ($vehicleTitle === '') {
            $vehicleTitle = 'Private Sedan (Dzire / Etios)';
        }

        $mealPlan = strtoupper(trim((string) ($d['meal_plan'] ?? 'CP')));
        if (!in_array($mealPlan, ['EP', 'CP', 'MAP', 'AP'], true)) {
            $mealPlan = 'CP';
        }

        $dayTitle = trim((string) ($d['day'] ?? "Day {$dayNum} - Sightseeing & Exploration"));
        if (!preg_match('/^day\s+\d+/i', $dayTitle)) {
            $dayTitle = "Day {$dayNum} - {$dayTitle}";
        }

        $groundedDays[] = [
            'day'            => $dayTitle,
            'city'           => $dayCity,
            'stay'           => $dayCity,
            'overview'       => trim((string) ($d['overview'] ?? ($d['details'] ?? ''))),
            'hotel_id'       => $hotelId,
            'hotel_title'    => $hotelTitle,
            'hotel'          => $hotelTitle,
            'hotel_stars'    => $hotelStars ?: '3_star_hotel',
            'room_type'      => $roomType,
            'meal_plan'      => $showHotel ? $mealPlan : '',
            'vehicle'        => $vehicleTitle,
            'transfer_notes' => trim((string) ($d['transfer_notes'] ?? '')),
            'show_hotel'     => $showHotel,
        ];
    }

    $allowedThemes = ['standard', 'family', 'honeymoon', 'adventure', 'cultural', 'luxury', 'spiritual', 'wildlife', 'beach', 'budget'];
    $theme = strtolower(trim((string) ($rawItin['travel_theme'] ?? ($rawItin['theme'] ?? 'standard'))));
    if (!in_array($theme, $allowedThemes, true)) {
        $theme = 'standard';
    }

    $inclusions = $rawItin['inclusions'] ?? [];
    if (is_string($inclusions)) {
        $inclusions = array_values(array_filter(array_map('trim', explode("\n", $inclusions))));
    }
    if (empty($inclusions)) {
        $inclusions = [
            'Accommodation in selected properties as per itinerary',
            'Daily breakfast at hotels (CP Plan)',
            'Dedicated private vehicle for all transfers and sightseeing',
            'All toll taxes, parking charges, and driver allowance',
        ];
    }

    $exclusions = $rawItin['exclusions'] ?? [];
    if (is_string($exclusions)) {
        $exclusions = array_values(array_filter(array_map('trim', explode("\n", $exclusions))));
    }
    if (empty($exclusions)) {
        $exclusions = [
            'Airfare / Train tickets unless mentioned',
            'Monument entry tickets, camera fees, and optional activities',
            'Personal expenses, tips, laundry, and travel insurance',
            'Applicable GST (5%)',
        ];
    }

    $destCity = trim((string) ($rawItin['destination_city'] ?? ($lead['destination'] ?? '')));
    if ($destCity === '' && !empty($groundedDays)) {
        $destCity = $groundedDays[0]['city'];
    }

    $travelDate = trim((string) ($rawItin['travel_date'] ?? ($lead['travel_date'] ?? '')));
    if ($travelDate === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $travelDate)) {
        $travelDate = date('Y-m-d', strtotime('+7 days'));
    }

    return [
        'title'             => trim((string) ($rawItin['title'] ?? ($destCity !== '' ? "{$destCity} Custom Tour Itinerary" : 'Custom Tour Itinerary'))),
        'destination_city'  => $destCity,
        'pickup_location'   => trim((string) ($rawItin['pickup_location'] ?? ($lead['pickup'] ?? ''))),
        'drop_location'     => trim((string) ($rawItin['drop_location'] ?? ($lead['drop'] ?? $destCity))),
        'travel_theme'      => $theme,
        'travel_date'       => $travelDate,
        'template'          => $siteCtx['default_template'] ?? 'mit',
        'adults'            => $adults,
        'children'          => $children,
        'infants'           => $infants,
        'adult_per_person'  => round($adultRate),
        'child_per_person'  => round($childRate),
        'infant_per_person' => round($infantRate),
        'total_price'       => round($totalPrice),
        'overview'          => trim((string) ($rawItin['overview'] ?? '')),
        'inclusions'        => array_values($inclusions),
        'exclusions'        => array_values($exclusions),
        'days'              => $groundedDays,
        'site_grounding'    => [
            'site_name'         => $siteCtx['site_name'],
            'currency_symbol'   => $siteCtx['currency_symbol'],
            'matched_hotels'    => $matchedHotelsUsed,
            'matched_vehicles'  => $matchedVehiclesUsed,
            'total_site_hotels' => $siteCtx['counts']['hotels'],
            'total_site_fleet'  => $siteCtx['counts']['vehicles'],
            'total_site_pkgs'   => $siteCtx['counts']['packages'],
        ],
    ];
}

/**
 * Fallback site-grounded itinerary generator when OpenAI key is missing or unreachable.
 */
function v3ItinAiFallbackGenerate(string $prompt, array $siteCtx, array $hints = []): array
{
    $lead = $siteCtx['lead'] ?? [];
    $knownCities = [
        'Jaipur', 'Udaipur', 'Jodhpur', 'Jaisalmer', 'Manali', 'Shimla', 'Dharamshala', 'Dalhousie',
        'Kasol', 'Kullu', 'Srinagar', 'Gulmarg', 'Pahalgam', 'Leh', 'Ladakh', 'Agra', 'Delhi',
        'Amritsar', 'Varanasi', 'Rishikesh', 'Haridwar', 'Nainital', 'Mussoorie', 'Goa', 'Munnar',
        'Alleppey', 'Thekkady', 'Ooty', 'Coorg', 'Darjeeling', 'Gangtok', 'Andaman', 'Dubai',
        'Singapore', 'Bali', 'Bangkok', 'Phuket', 'Thailand', 'Rajasthan', 'Kashmir', 'Kerala'
    ];

    $matchedCities = [];
    $allCityCandidates = array_merge($siteCtx['cities'] ?? [], $knownCities);
    $foundWithPos = [];
    foreach ($allCityCandidates as $cityCandidate) {
        $cityTrim = trim((string) $cityCandidate);
        if ($cityTrim === '') continue;
        $pos = stripos($prompt, $cityTrim);
        if ($pos !== false) {
            $norm = strtolower($cityTrim);
            if (!isset($foundWithPos[$norm])) {
                $foundWithPos[$norm] = ['pos' => $pos, 'name' => ucwords($norm)];
            }
        }
    }
    uasort($foundWithPos, static function ($a, $b) {
        return $a['pos'] <=> $b['pos'];
    });
    $regionNames = ['rajasthan', 'kashmir', 'kerala', 'himachal', 'uttarakhand', 'thailand'];
    $specificCities = [];
    $regionFallback = [];
    foreach ($foundWithPos as $norm => $item) {
        if (in_array($norm, $regionNames, true)) {
            $regionFallback[$norm] = $item['name'];
        } else {
            $specificCities[$norm] = $item['name'];
        }
    }
    $matchedCities = !empty($specificCities) ? $specificCities : $regionFallback;
    $cityRoute = array_values($matchedCities);

    $dest = trim((string) ($hints['destination'] ?? ($lead['destination'] ?? '')));
    if ($dest === '' && !empty($cityRoute)) {
        $dest = implode(' & ', array_slice($cityRoute, 0, 3));
    }
    if ($dest === '' && preg_match('/\b(?:for|to|in|visit)\s+([A-Z][a-zA-Z\s]{2,24})/', $prompt, $m)) {
        $dest = trim($m[1]);
    }
    if ($dest === '') {
        $dest = !empty($siteCtx['cities']) ? $siteCtx['cities'][0] : 'Rajasthan';
    }
    if (empty($cityRoute)) {
        $cityRoute = [$dest];
    }

    $totalDays = 0;
    if (preg_match('/(\d+)\s*nights?\s*[\/,&+\s]*(\d+)\s*days?/i', $prompt, $dm)) {
        $totalDays = max(2, min(15, (int) $dm[2]));
    } elseif (preg_match('/(\d+)\s*N\s*[\/]?\s*(\d+)\s*D/i', $prompt, $dm)) {
        $totalDays = max(2, min(15, (int) $dm[2]));
    } elseif (preg_match('/(\d+)\s*days?/i', $prompt, $dm)) {
        $totalDays = max(2, min(15, (int) $dm[1]));
    } elseif (preg_match('/(\d+)\s*nights?/i', $prompt, $dm)) {
        $totalDays = max(2, min(15, ((int) $dm[1]) + 1));
    } elseif (!empty($lead['duration_days']) && (int) $lead['duration_days'] >= 2) {
        $totalDays = min(15, (int) $lead['duration_days']);
    } else {
        $totalDays = 5;
    }

    $adults = !empty($lead['adults']) ? (int) $lead['adults'] : 2;
    if (preg_match('/(\d+)\s*adults?/i', $prompt, $am)) {
        $adults = max(1, (int) $am[1]);
    }
    $children = !empty($lead['children']) ? (int) $lead['children'] : 0;
    if (preg_match('/(\d+)\s*child(?:ren)?/i', $prompt, $cm)) {
        $children = max(0, (int) $cm[1]);
    }

    $theme = strtolower(trim((string) ($hints['theme'] ?? 'standard')));
    foreach (['honeymoon', 'luxury', 'family', 'adventure', 'cultural', 'spiritual', 'wildlife', 'beach', 'budget'] as $tKey) {
        if (stripos($prompt, $tKey) !== false) {
            $theme = $tKey;
            break;
        }
    }

    $preferredStars = '3_star_hotel';
    if (preg_match('/\b5\s*[-\s]?star\b/i', $prompt) || $theme === 'luxury') {
        $preferredStars = '5_star_hotel';
    } elseif (preg_match('/\b4\s*[-\s]?star\b/i', $prompt)) {
        $preferredStars = '4_star_hotel';
    } elseif (preg_match('/\bheritage\b/i', $prompt)) {
        $preferredStars = 'heritage_hotel';
    }

    $pickup = trim((string) ($lead['pickup'] ?? $cityRoute[0]));
    $drop   = trim((string) ($lead['drop'] ?? end($cityRoute)));
    $vehicle = !empty($siteCtx['vehicles']) ? $siteCtx['vehicles'][0]['title'] : 'Private Sedan (Dzire / Etios)';

    $nights = $totalDays - 1;
    $stayDaysCount = max(1, $nights);
    $days = [];
    $tracker = [];
    for ($d = 1; $d <= $totalDays; $d++) {
        $isLast = ($d === $totalDays);
        $cityIdx = min(count($cityRoute) - 1, (int) floor((($d - 1) * count($cityRoute)) / $stayDaysCount));
        $dayDest = $cityRoute[$cityIdx] ?? $dest;
        $stayCity = $isLast ? 'Tour End / Departure (No Stay)' : $dayDest;
        $built = v3_build_smart_itinerary_day($d, $totalDays, $isLast ? 'Transit' : $dayDest, $dayDest, '', '', $vehicle, 'CP', $d - 1, $tracker);
        $days[] = [
            'day'            => $built['day'],
            'city'           => $stayCity,
            'overview'       => $built['details'],
            'hotel_id'       => 0,
            'hotel_title'    => '',
            'hotel_stars'    => $preferredStars,
            'room_type'      => 'Deluxe Room',
            'meal_plan'      => $isLast ? '' : 'CP',
            'vehicle'        => $vehicle,
            'transfer_notes' => $d === 1 ? ($pickup !== '' ? "Pickup from {$pickup} and hotel check-in" : "Arrival pickup and hotel check-in") : ($isLast ? ($drop !== '' ? "Drop at {$drop}" : "Departure transfer") : "Local sightseeing in {$dayDest}"),
            'show_hotel'     => $isLast ? 0 : 1,
        ];
    }

    $adultRate = 0;
    $childRate = 0;
    $inclusions = [];
    $exclusions = [];
    foreach ($siteCtx['packages'] as $pkg) {
        if (stripos($pkg['title'] . ' ' . $pkg['city'] . ' ' . $pkg['state'], $dest) !== false || (float) $pkg['adult_rate'] > 0) {
            $adultRate = (float) $pkg['adult_rate'];
            $childRate = (float) $pkg['child_rate'];
            break;
        }
    }
    if ($adultRate <= 0) {
        $adultRate = $nights * 4500;
    }

    $rawItin = [
        'title'             => "{$nights} Nights {$totalDays} Days {$dest} Custom Tour Package",
        'destination_city'  => $dest,
        'pickup_location'   => $pickup,
        'drop_location'     => $drop,
        'travel_theme'      => $theme,
        'travel_date'       => $lead['travel_date'] ?? '',
        'adults'            => $adults,
        'children'          => $children,
        'infants'           => (int) ($lead['infants'] ?? 0),
        'adult_per_person'  => $adultRate,
        'child_per_person'  => $childRate,
        'infant_per_person' => 0,
        'total_price'       => ($adultRate * $adults) + ($childRate * $children),
        'overview'          => "A thoughtfully curated {$nights} Nights / {$totalDays} Days {$dest} itinerary designed for " . ($lead['name'] ?? 'your travelers') . " by {$siteCtx['site_name']}, combining comfort, authentic sightseeing, and curated site accommodations.",
        'inclusions'        => $inclusions,
        'exclusions'        => $exclusions,
        'days'              => $days,
    ];

    $grounded = v3ItinAiGroundItineraryWithSiteData($rawItin, $siteCtx);
    $curr = $siteCtx['currency_symbol'];
    $summary = "### {$grounded['title']}\n\n";
    $summary .= "Prepared using **{$siteCtx['site_name']}** site inventory for **{$grounded['adults']} Adult(s)**"
        . ($grounded['children'] > 0 ? ", **{$grounded['children']} Child(ren)**" : "")
        . " departing **{$grounded['travel_date']}**.\n\n";
    $summary .= "- **Estimated Total:** {$curr}" . number_format($grounded['total_price']) . " ({$curr}" . number_format($grounded['adult_per_person']) . " / adult)\n";
    if (!empty($grounded['site_grounding']['matched_hotels'])) {
        $summary .= "- **Matched Site Hotels:** " . implode(', ', $grounded['site_grounding']['matched_hotels']) . "\n";
    }
    if (!empty($grounded['site_grounding']['matched_vehicles'])) {
        $summary .= "- **Site Fleet Vehicle:** " . implode(', ', $grounded['site_grounding']['matched_vehicles']) . "\n";
    }
    $summary .= "\n#### Day-by-Day Highlights\n";
    foreach ($grounded['days'] as $dItem) {
        $hotelNote = !empty($dItem['hotel_title']) ? " *(Stay: {$dItem['hotel_title']})*" : "";
        $summary .= "- **{$dItem['day']}**{$hotelNote}\n";
    }

    return [
        'markdown'  => $summary,
        'itinerary' => $grounded,
    ];
}

// -----------------------------------------------------------------------------
// GET ?action=context : Return preloaded site data summary + lead prompt seed
// -----------------------------------------------------------------------------
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && (($reqData['action'] ?? '') === 'context')) {
    header("Content-Type: application/json; charset=utf-8");
    $leadId = v3ItinAiDecodeId($reqData['lead_id'] ?? ($reqData['id'] ?? 0));
    $destHint = trim((string) ($reqData['destination'] ?? ''));
    $siteCtx = v3ItinAiLoadSiteContext($connection ?? null, $tblPrefix, $siteId, $leadId, $destHint);

    $resolvedCfg = function_exists('iswResolveChatGptConfig')
        ? iswResolveChatGptConfig($connection ?? null, $siteId)
        : ['api_key' => '', 'model' => 'gpt-4o-mini', 'source' => 'none'];

    echo json_encode([
        'status' => 'success',
        'data'   => [
            'site_name'       => $siteCtx['site_name'],
            'currency_symbol' => $siteCtx['currency_symbol'],
            'currency_code'   => $siteCtx['currency_code'],
            'counts'          => $siteCtx['counts'],
            'sample_cities'   => array_slice($siteCtx['cities'], 0, 10),
            'sample_vehicles' => array_slice(array_column($siteCtx['vehicles'], 'title'), 0, 5),
            'lead'            => $siteCtx['lead'],
            'ai_ready'        => !empty($resolvedCfg['api_key']),
            'ai_model'        => $resolvedCfg['model'],
            'ai_source'       => $resolvedCfg['source'],
        ],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit();
}

// -----------------------------------------------------------------------------
// POST : Live Streaming Aleya AI Custom Itinerary Creation
// -----------------------------------------------------------------------------
$prompt = trim((string) ($reqData['prompt'] ?? ''));
$leadId = v3ItinAiDecodeId($reqData['lead_id'] ?? ($reqData['id'] ?? 0));
$destHint = trim((string) ($reqData['destination_hint'] ?? ($reqData['destination'] ?? '')));
$themeHint = trim((string) ($reqData['theme_hint'] ?? ($reqData['theme'] ?? '')));
$history = is_array($reqData['messages'] ?? null) ? $reqData['messages'] : [];
$currentItin = is_array($reqData['current_itinerary'] ?? null) ? $reqData['current_itinerary'] : null;
$useStream = !isset($reqData['stream']) || ($reqData['stream'] !== false && $reqData['stream'] !== '0' && $reqData['stream'] !== 'false');

if ($prompt === '') {
    header("Content-Type: application/json; charset=utf-8");
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Please enter a prompt describing the itinerary to create.']);
    exit();
}

$siteCtx = v3ItinAiLoadSiteContext($connection ?? null, $tblPrefix, $siteId, $leadId, $prompt . ' ' . $destHint);

$resolvedCfg = function_exists('iswResolveChatGptConfig')
    ? iswResolveChatGptConfig($connection ?? null, $siteId)
    : ['api_key' => (defined('CHAT_GPT_API') ? CHAT_GPT_API : ''), 'model' => 'gpt-4o-mini', 'source' => 'default'];
$chatGPTKey = trim((string) ($resolvedCfg['api_key'] ?? ''));
$chatGPTModel = trim((string) ($resolvedCfg['model'] ?? 'gpt-4o-mini'));

$emitSse = static function (string $event, array $payload) use ($useStream) {
    if (!$useStream) return;
    echo "event: {$event}\n";
    echo "data: " . json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n\n";
    if (ob_get_level() > 0) {
        @ob_flush();
    }
    @flush();
};

if ($useStream) {
    header("Content-Type: text/event-stream; charset=utf-8");
    header("Cache-Control: no-cache, no-store, must-revalidate");
    header("X-Accel-Buffering: no");
    while (ob_get_level() > 0) {
        @ob_end_clean();
    }
}

$emitSse('status', [
    'stage'   => 'context',
    'message' => "Loaded {$siteCtx['counts']['hotels']} site hotels, {$siteCtx['counts']['vehicles']} fleet vehicles & {$siteCtx['counts']['packages']} packages...",
    'counts'  => $siteCtx['counts'],
]);

$fullAssistantRaw = '';
$aiSucceeded = false;
$aiErrorMsg = '';

if ($chatGPTKey !== '') {
    $siteContextCompact = [
        'site_name'       => $siteCtx['site_name'],
        'currency_symbol' => $siteCtx['currency_symbol'],
        'currency_code'   => $siteCtx['currency_code'],
        'lead_details'    => $siteCtx['lead'],
        'destination_hint'=> $destHint,
        'theme_hint'      => $themeHint,
        'site_hotels_inventory'   => array_slice($siteCtx['hotels'], 0, 35),
        'site_vehicles_fleet'     => array_slice($siteCtx['vehicles'], 0, 25),
        'site_packages_benchmarks'=> array_slice($siteCtx['packages'], 0, 12),
    ];
    if ($currentItin) {
        $siteContextCompact['current_draft_itinerary'] = $currentItin;
    }

    $systemPrompt = <<<PROMPT
You are an expert AI travel itinerary architect for "{$siteCtx['site_name']}".
You are operating inside the CRM Proposal Builder to craft a custom itinerary for a live lead.

CRITICAL GROUNDING RULES (CURRENT SITE DATA):
1. Always ground your itinerary in the provided CURRENT_SITE_DATA JSON:
   - Use ONLY hotel names & `hotel_id`s from `site_hotels_inventory` whenever a matching city hotel exists. Pick an appropriate `room_type` from that hotel's `rooms` array. If no hotel exists in the site inventory for a specific stay city, set `hotel_id: 0` and provide a descriptive category/hotel name, and mention in your notes that no site property is mapped for that city yet.
   - Use ONLY vehicle titles from `site_vehicles_fleet` when fleet vehicles exist (fall back to a standard vehicle only if fleet is empty).
   - Use `currency_symbol` ({$siteCtx['currency_symbol']}) and `currency_code` ({$siteCtx['currency_code']}) and calibrate realistic pricing using `site_packages_benchmarks` and room rates where available.
   - Respect `lead_details` (traveler counts, travel date, pickup/drop, requirements) unless the user's prompt overrides them.
   - Write vivid, realistic, non-repetitive day-by-day narratives.

OUTPUT FORMAT (STRICT):
1. First, stream a clear, concise Markdown overview of the proposed itinerary (Title, Pricing breakdown, Matched Site Hotels & Vehicles used, and crisp Day-by-Day highlights). Do NOT mention internal JSON delimiters.
2. Immediately after the Markdown response, output the exact marker:
<<<ITINERARY_JSON>>>
followed by ONE valid JSON object matching this schema:
{
  "title": "string",
  "destination_city": "string",
  "pickup_location": "string",
  "drop_location": "string",
  "travel_theme": "standard|family|honeymoon|adventure|cultural|luxury|spiritual|wildlife|beach|budget",
  "travel_date": "YYYY-MM-DD",
  "adults": 2,
  "children": 0,
  "infants": 0,
  "adult_per_person": 15000,
  "child_per_person": 0,
  "infant_per_person": 0,
  "total_price": 30000,
  "overview": "2-paragraph overview string",
  "inclusions": ["item 1", "item 2"],
  "exclusions": ["item 1", "item 2"],
  "days": [
    {
      "day": "Day 1 - Title",
      "city": "City Name (or 'Tour End / Departure (No Stay)' on departure day without stay)",
      "overview": "120-200 word rich narrative",
      "hotel_id": 0,
      "hotel_title": "Exact hotel title from site_hotels_inventory or suggested name",
      "hotel_stars": "3_star_hotel|4_star_hotel|5_star_hotel|resorts|heritage_hotel|home_stay|tent|2_star_hotel",
      "room_type": "Exact room name",
      "meal_plan": "EP|CP|MAP|AP",
      "vehicle": "Exact vehicle title from site_vehicles_fleet",
      "transfer_notes": "Short transfer summary",
      "show_hotel": 1
    }
  ]
}
followed by:
<<<END_ITINERARY_JSON>>>
PROMPT;

    $messagesPayload = [
        ['role' => 'system', 'content' => $systemPrompt],
        ['role' => 'system', 'content' => 'CURRENT_SITE_DATA: ' . json_encode($siteContextCompact, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)],
    ];

    foreach (array_slice($history, -8) as $turn) {
        if (!is_array($turn)) continue;
        $role = ($turn['role'] ?? '') === 'assistant' ? 'assistant' : 'user';
        $content = trim((string) ($turn['content'] ?? ''));
        if ($content !== '') {
            $messagesPayload[] = ['role' => $role, 'content' => mb_substr($content, 0, 2500)];
        }
    }
    $messagesPayload[] = ['role' => 'user', 'content' => $prompt];

    $openAiBody = [
        'model'       => $chatGPTModel,
        'stream'      => true,
        'temperature' => 0.65,
        'max_tokens'  => 3800,
        'messages'    => $messagesPayload,
    ];

    $emitSse('status', [
        'stage'   => 'generating',
        'message' => "Aleya AI is generating live using {$siteCtx['site_name']} data...",
    ]);

    $sseBuffer = '';
    $proseHoldback = '';
    $inJsonMarker = false;
    $markerNeedle = '<<<ITINERARY_JSON>>>';
    $markerHoldLen = strlen($markerNeedle);

    $ch = curl_init('https://api.openai.com/v1/chat/completions');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, false);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $chatGPTKey,
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($openAiBody, JSON_UNESCAPED_UNICODE));
    curl_setopt($ch, CURLOPT_TIMEOUT, 110);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 15);
    curl_setopt($ch, CURLOPT_WRITEFUNCTION, function ($curl, $chunk) use (
        &$sseBuffer,
        &$fullAssistantRaw,
        &$proseHoldback,
        &$inJsonMarker,
        $markerNeedle,
        $markerHoldLen,
        $emitSse
    ) {
        $sseBuffer .= $chunk;
        while (($pos = strpos($sseBuffer, "\n")) !== false) {
            $line = trim(substr($sseBuffer, 0, $pos));
            $sseBuffer = substr($sseBuffer, $pos + 1);

            if ($line === '' || strpos($line, 'data:') !== 0) {
                continue;
            }
            $dataStr = trim(substr($line, 5));
            if ($dataStr === '[DONE]') {
                continue;
            }
            $decoded = json_decode($dataStr, true);
            $delta = $decoded['choices'][0]['delta']['content'] ?? '';
            if ($delta === '') {
                continue;
            }
            $fullAssistantRaw .= $delta;

            if (!$inJsonMarker) {
                $proseHoldback .= $delta;
                $markerPos = strpos($proseHoldback, $markerNeedle);
                if ($markerPos !== false) {
                    $beforeMarker = substr($proseHoldback, 0, $markerPos);
                    if ($beforeMarker !== '') {
                        $emitSse('delta', ['text' => $beforeMarker]);
                    }
                    $inJsonMarker = true;
                    $proseHoldback = '';
                    $emitSse('status', [
                        'stage'   => 'structuring',
                        'message' => 'Mapping hotels, room types, vehicles & pricing to builder...',
                    ]);
                } elseif (strlen($proseHoldback) > $markerHoldLen) {
                    $safeLen = strlen($proseHoldback) - $markerHoldLen;
                    $safeOut = substr($proseHoldback, 0, $safeLen);
                    $proseHoldback = substr($proseHoldback, $safeLen);
                    if ($safeOut !== '') {
                        $emitSse('delta', ['text' => $safeOut]);
                    }
                }
            }
        }
        return strlen($chunk);
    });

    curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr  = curl_error($ch);
    curl_close($ch);

    if (!$inJsonMarker && $proseHoldback !== '') {
        $emitSse('delta', ['text' => $proseHoldback]);
        $proseHoldback = '';
    }

    if ($curlErr === '' && $httpCode >= 200 && $httpCode < 300 && $fullAssistantRaw !== '') {
        $aiSucceeded = true;
    } else {
        $aiErrorMsg = $curlErr ?: "OpenAI HTTP {$httpCode}";
    }
}

$assistantMarkdown = '';
$groundedItinerary = null;

if ($aiSucceeded) {
    $markerStart = strpos($fullAssistantRaw, '<<<ITINERARY_JSON>>>');
    if ($markerStart !== false) {
        $assistantMarkdown = trim(substr($fullAssistantRaw, 0, $markerStart));
        $jsonBlock = substr($fullAssistantRaw, $markerStart + strlen('<<<ITINERARY_JSON>>>'));
        $markerEnd = strpos($jsonBlock, '<<<END_ITINERARY_JSON>>>');
        if ($markerEnd !== false) {
            $jsonBlock = substr($jsonBlock, 0, $markerEnd);
        }
        $jsonBlock = trim(preg_replace('/^```(?:json)?|```$/m', '', trim($jsonBlock)));
        $parsedJson = json_decode($jsonBlock, true);
        if (is_array($parsedJson) && !empty($parsedJson['days'])) {
            $groundedItinerary = v3ItinAiGroundItineraryWithSiteData($parsedJson, $siteCtx);
        }
    } else {
        // Check for fenced json fallback
        if (preg_match('/```json\s*(\{.*?\})\s*```/s', $fullAssistantRaw, $jm)) {
            $parsedJson = json_decode($jm[1], true);
            if (is_array($parsedJson) && !empty($parsedJson['days'])) {
                $assistantMarkdown = trim(str_replace($jm[0], '', $fullAssistantRaw));
                $groundedItinerary = v3ItinAiGroundItineraryWithSiteData($parsedJson, $siteCtx);
            }
        }
        if (!$groundedItinerary) {
            $assistantMarkdown = trim($fullAssistantRaw);
        }
    }
}

// If OpenAI failed or didn't yield structured days, use Site-Grounded Smart Fallback
if (!$groundedItinerary) {
    $fallback = v3ItinAiFallbackGenerate($prompt, $siteCtx, [
        'destination' => $destHint,
        'theme'       => $themeHint,
    ]);
    if ($assistantMarkdown === '') {
        $assistantMarkdown = $fallback['markdown'];
        if ($useStream) {
            $chunks = str_split($assistantMarkdown, 48);
            foreach ($chunks as $chunk) {
                $emitSse('delta', ['text' => $chunk]);
                usleep(12000);
            }
        }
    }
    $groundedItinerary = $fallback['itinerary'];
}

$completePayload = [
    'status'             => 'success',
    'used_ai'            => $aiSucceeded,
    'model'              => $aiSucceeded ? $chatGPTModel : 'site-smart-engine',
    'fallback_reason'    => $aiSucceeded ? '' : ($aiErrorMsg ?: 'Defaulting to site smart engine'),
    'assistant_markdown' => $assistantMarkdown,
    'itinerary'          => $groundedItinerary,
    'site_context'       => [
        'site_name'       => $siteCtx['site_name'],
        'currency_symbol' => $siteCtx['currency_symbol'],
        'counts'          => $siteCtx['counts'],
    ],
];

if ($useStream) {
    $emitSse('complete', $completePayload);
    exit();
}

header("Content-Type: application/json; charset=utf-8");
echo json_encode($completePayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
exit();
