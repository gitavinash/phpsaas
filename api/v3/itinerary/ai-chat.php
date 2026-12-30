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
 * Normalize local/relative/remote image URLs cleanly.
 */
function v3ItinAiResolveImageUrl(?string $url): string
{
    $clean = trim((string) $url);
    if ($clean === '' || strtolower($clean) === 'null' || strtolower($clean) === 'undefined') {
        return '';
    }
    if (preg_match('#^https?://#i', $clean) || strpos($clean, '//') === 0 || strpos($clean, 'data:image/') === 0) {
        return $clean;
    }
    return '/' . ltrim($clean, '/');
}

/**
 * Fetch landscape travel photography from Pexels (cached per-request, fast timeout).
 */
function v3ItinAiFetchPexelsPhotos(string $searchTerm, int $perPage = 6, int $page = 1): array
{
    static $cache = [];
    $term = trim($searchTerm);
    if ($term === '') {
        return [];
    }
    $cacheKey = strtolower($term) . '|' . $perPage . '|' . $page;
    if (isset($cache[$cacheKey])) {
        return $cache[$cacheKey];
    }

    $apiKey = defined('PEXELS_API_KEY') ? PEXELS_API_KEY : 's8pSS2kcCDM4A59jeh6fNx1XL5eHLBdBcOU0gFgZPpiYOnwthaTI1bat';
    $url = 'https://api.pexels.com/v1/search?query=' . urlencode($term) . '&orientation=landscape&page=' . max(1, $page) . '&per_page=' . max(1, min(20, $perPage));

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 4);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (compatible; AleyaTravelCRM/3.0)');
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Authorization: {$apiKey}",
    ]);
    $response = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $photos = [];
    if ($httpCode === 200 && !empty($response)) {
        $data = json_decode($response, true);
        if (isset($data['photos']) && is_array($data['photos'])) {
            foreach ($data['photos'] as $p) {
                $full = $p['src']['large2x'] ?? ($p['src']['large'] ?? ($p['src']['original'] ?? ''));
                $thumb = $p['src']['medium'] ?? ($p['src']['large'] ?? $full);
                if ($full !== '') {
                    $photos[] = [
                        'url'          => $full,
                        'thumb'        => $thumb ?: $full,
                        'alt'          => trim((string) ($p['alt'] ?? $term)),
                        'photographer' => trim((string) ($p['photographer'] ?? 'Pexels')),
                    ];
                }
            }
        }
    }

    $cache[$cacheKey] = $photos;
    return $photos;
}

/**
 * Default category thumbnail fallback for hotel cards when no site property image exists.
 */
function v3ItinAiDefaultHotelThumb(string $stars, string $hotelName = ''): string
{
    $combined = strtolower($stars . ' ' . $hotelName);
    if (strpos($combined, 'houseboat') !== false) {
        return 'https://images.unsplash.com/photo-1626621341517-bbf3d9990a23?w=400&auto=format&fit=crop&q=80';
    }
    if (strpos($combined, 'tent') !== false || strpos($combined, 'camp') !== false) {
        return 'https://images.unsplash.com/photo-1504280390367-361c6d9f38f4?w=400&auto=format&fit=crop&q=80';
    }
    if (strpos($combined, '5_star') !== false || strpos($combined, 'luxury') !== false) {
        return 'https://images.unsplash.com/photo-1582719478250-c89cae4dc85b?w=400&auto=format&fit=crop&q=80';
    }
    if (strpos($combined, 'resort') !== false) {
        return 'https://images.unsplash.com/photo-1542314831-068cd1dbfeeb?w=400&auto=format&fit=crop&q=80';
    }
    if (strpos($combined, '4_star') !== false || strpos($combined, 'heritage') !== false) {
        return 'https://images.unsplash.com/photo-1566073771259-6a8506099945?w=400&auto=format&fit=crop&q=80';
    }
    return 'https://images.unsplash.com/photo-1520250497591-112f2f40a3f4?w=400&auto=format&fit=crop&q=80';
}

/**
 * Smart pax-based vehicle fallback when site fleet has no matching entry.
 */
function v3ItinAiDefaultVehicle(int $totalPax): string
{
    if ($totalPax >= 8) {
        return 'Tempo Traveller (12-Seater)';
    }
    if ($totalPax >= 5) {
        return 'SUV (Innova / Ertiga)';
    }
    return 'Private Sedan (Dzire / Etios)';
}

/**
 * International transfer vehicle fallback (avoids mapping Indian domestic fleet cars like Alto to Thailand/Dubai).
 */
function v3ItinAiDefaultInternationalVehicle(int $totalPax): string
{
    if ($totalPax >= 8) {
        return 'Private AC Coach / Mini Bus & Transfers';
    }
    if ($totalPax >= 5) {
        return 'Private AC Minivan / SUV & Transfers';
    }
    return 'Private AC Sedan / Airport & Intercity Transfers';
}

/**
 * Detect whether a destination or route is international (outside India).
 */
function v3ItinAiIsInternationalDestination(string $dest, array $days = []): bool
{
    $haystack = strtolower($dest);
    foreach ($days as $d) {
        if (is_array($d)) {
            $haystack .= ' ' . strtolower((string) ($d['city'] ?? ($d['stay'] ?? '')));
        } elseif (is_string($d)) {
            $haystack .= ' ' . strtolower($d);
        }
    }
    $intlKeywords = [
        'thailand', 'phuket', 'krabi', 'bangkok', 'pattaya', 'phi phi', 'chiang mai', 'koh samui',
        'dubai', 'abu dhabi', 'uae', 'singapore', 'bali', 'indonesia', 'maldives', 'male',
        'malaysia', 'kuala lumpur', 'langkawi', 'vietnam', 'hanoi', 'da nang', 'phu quoc', 'ho chi minh',
        'sri lanka', 'colombo', 'kandy', 'bentota', 'nepal', 'kathmandu', 'pokhara', 'bhutan', 'thimphu', 'paro',
        'mauritius', 'baku', 'azerbaijan', 'almaty', 'kazakhstan', 'tbilisi', 'georgia',
        'europe', 'paris', 'france', 'switzerland', 'zurich', 'london', 'uk', 'italy', 'rome', 'turkey', 'istanbul'
    ];
    foreach ($intlKeywords as $kw) {
        if (strpos($haystack, $kw) !== false) {
            return true;
        }
    }
    return false;
}

/**
 * Human-readable star/stay category label for default hotel placeholders.
 */
function v3ItinAiStarLabel(string $stars): string
{
    $map = [
        '5_star_hotel'   => '5-Star Luxury Hotel',
        '4_star_hotel'   => '4-Star Comfort Hotel',
        '3_star_hotel'   => '3-Star Deluxe Hotel',
        '2_star_hotel'   => 'Standard 2-Star Hotel',
        'heritage_hotel' => 'Heritage Property',
        'resorts'        => 'Resort & Spa',
        'home_stay'      => 'Boutique Homestay',
        'tent'           => 'Luxury Camp / Tent',
    ];
    $k = strtolower(trim($stars));
    return $map[$k] ?? '3-Star Deluxe Hotel';
}

/**
 * Strip generic enquiry labels / transit placeholders and return a clean destination name or empty string.
 */
function v3ItinAiCleanDestination(?string $raw): string
{
    $val = trim((string) $raw);
    if ($val === '') {
        return '';
    }
    $lower = strtolower(preg_replace('/\s+/', ' ', $val));
    $genericExact = [
        '-', 'na', 'n/a', 'flexible', 'custom', 'custom destination', 'custom tour',
        'tour destination', 'destination', 'website', 'website enquiry', 'website inquiry',
        'web enquiry', 'web inquiry', 'whatsapp', 'whatsapp enquiry', 'whatsapp inquiry',
        'whatsapp web inquiry', 'general enquiry', 'general inquiry', 'tour enquiry',
        'tour inquiry', 'tour package enquiry', 'tour package inquiry', 'facebook lead',
        'google ads', 'instagram lead', 'self arranged', 'no stay', 'no hotel',
    ];
    if (in_array($lower, $genericExact, true)) {
        return '';
    }
    if (preg_match('/\b(website\s*enquir|website\s*inquir|web\s*inquir|whatsapp\s*(web\s*)?inquir|general\s*enquir|tour\s*package\s*enquir|overnight\s*journey|in\s*transit|tour\s*end|trip\s*end|no\s*stay|no\s*hotel|self\s*arranged)\b/i', $lower)) {
        return '';
    }
    return $val;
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
                $rawDestCandidate = trim((string) ($extra['destination'] ?? ($extra['city'] ?? ($lRow['drop_location'] ?? ($lRow['enquiry_query'] ?? '')))));
                $dest = v3ItinAiCleanDestination($rawDestCandidate);
                if ($dest === '' && !empty($lRow['enquiry_subject'])) {
                    $rawSubj = trim((string) $lRow['enquiry_subject']);
                    if (!preg_match('/\b(whatsapp|web\s*inquiry|general\s*enquiry|tour\s*package\s*enquiry|website)\b/i', $rawSubj)) {
                        $cleanSubj = trim((string) preg_replace('/\b(\d+N\/?\d*D|\d+\s*(nights?|days?)|tour|package|holiday|trip|custom|itinerary|enquiry|inquiry|booking)\b/i', '', $rawSubj));
                        $cleanSubj = trim((string) preg_replace('/\s+/', ' ', $cleanSubj));
                        $dest = v3ItinAiCleanDestination($cleanSubj !== '' ? $cleanSubj : $rawSubj);
                    }
                }
                $travelDate = trim((string) ($lRow['date_of_travel'] ?? ($extra['date_of_travel'] ?? ($extra['travel_date'] ?? ''))));
                if ($travelDate === '0000-00-00' || $travelDate === '1970-01-01') {
                    $travelDate = '';
                }
                $cleanPickup = v3ItinAiCleanDestination((string) ($lRow['pickup_location'] ?? ($extra['pickup_location'] ?? ($lRow['current_location'] ?? ''))));
                $cleanDrop = v3ItinAiCleanDestination((string) ($lRow['drop_location'] ?? ($extra['drop_location'] ?? $dest)));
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
                    'pickup'       => $cleanPickup,
                    'drop'         => $cleanDrop !== '' ? $cleanDrop : $dest,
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
                       TRIM(COALESCE(p.property_address, '')) AS property_address,
                       p.property_type, p.property_thumbnail, p.property_gallery,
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
            $thumbUrl = v3ItinAiResolveImageUrl($row['property_thumbnail'] ?? '');
            if ($thumbUrl === '' && !empty($row['property_gallery'])) {
                $pGal = json_decode((string) $row['property_gallery'], true);
                if (is_array($pGal) && !empty($pGal[0])) {
                    $firstImg = is_array($pGal[0]) ? ($pGal[0]['path'] ?? ($pGal[0]['url'] ?? '')) : $pGal[0];
                    $thumbUrl = v3ItinAiResolveImageUrl((string) $firstImg);
                }
            }
            $cityVal = ucwords(strtolower(trim((string) ($row['property_city'] ?? ''))));
            $stateVal = ucwords(strtolower(trim((string) ($row['property_state'] ?? ''))));
            if ($cityVal !== '') {
                $cityMap[$cityVal] = true;
            }
            $ctx['hotels'][] = [
                'id'        => (int) $row['property_id'],
                'title'     => trim((string) $row['property_title']),
                'city'      => $cityVal,
                'state'     => $stateVal,
                'country'   => trim((string) ($row['property_country'] ?? '')),
                'address'   => trim((string) ($row['property_address'] ?? '')),
                'type'      => trim((string) ($row['property_type'] ?? '3_star_hotel')),
                'thumbnail' => $thumbUrl,
                'rooms'     => array_slice($rooms, 0, 5),
            ];
        }
        $ctx['cities'] = array_keys($cityMap);
    }

    // 4. Site Vehicles / Fleet (strictly scoped by vehicle_site_id)
    $vehCountSql = "SELECT COUNT(*) AS cnt FROM {$tblPrefix}vehicles WHERE vehicle_site_id = {$siteId}";
    if ($vcRes = v3ItinAiSafeQuery($connection, $vehCountSql)) {
        $ctx['counts']['vehicles'] = (int) (mysqli_fetch_assoc($vcRes)['cnt'] ?? 0);
    }

    $vehSql = "SELECT vehicle_id, vehicle_title, vehicle_type, vehicle_seating, vehicle_per_km_rate_with_tax, vehicle_thumbnail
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
                'thumbnail'   => v3ItinAiResolveImageUrl($row['vehicle_thumbnail'] ?? ''),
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
                      tp.tour_package_inclusions, tp.tour_package_exclusions, tp.tour_package_image,
                      MAX(g.gallery_image) AS gallery_image,
                      MAX(g.gallery_image_list) AS gallery_image_list,
                      COALESCE(MAX(tpp.tour_package_price_selling_adult), MAX(tpp.tour_package_price_mrp_adult), 0) AS adult_rate,
                      COALESCE(MAX(tpp.tour_package_price_selling_child), MAX(tpp.tour_package_price_mrp_child), 0) AS child_rate
               FROM {$tblPrefix}tour_package tp
               LEFT JOIN {$tblPrefix}tour_package_price tpp
                 ON tpp.tour_package_price_parent_id = tp.tour_package_id
                AND tpp.tour_package_price_site_id = {$siteId}
               LEFT JOIN {$tblPrefix}gallery g
                 ON g.gallery_category = tp.tour_package_id
                AND g.gallery_site_id = {$siteId}
                AND g.gallery_type = 'tour_package'
                AND g.gallery_status = 1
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
            $dayImages = [];
            $rawGalList = json_decode((string) ($row['gallery_image_list'] ?? '[]'), true);
            if (is_array($rawGalList)) {
                foreach ($rawGalList as $gIdx => $gItem) {
                    if (!is_array($gItem)) continue;
                    $gPath = v3ItinAiResolveImageUrl($gItem['path'] ?? ($gItem['url'] ?? ''));
                    if ($gPath !== '') {
                        $dKey = !empty($gItem['day']) ? (int) $gItem['day'] : ($gIdx + 1);
                        $dayImages[$dKey] = $gPath;
                    }
                }
            }
            $coverImg = v3ItinAiResolveImageUrl($row['gallery_image'] ?? '');
            if ($coverImg === '') {
                $coverImg = v3ItinAiResolveImageUrl($row['tour_package_image'] ?? '');
            }
            if ($coverImg === '' && !empty($dayImages)) {
                $coverImg = (string) reset($dayImages);
            }
            $ctx['packages'][] = [
                'id'                 => (int) $row['tour_package_id'],
                'title'              => trim((string) $row['tour_package_title']),
                'theme'              => trim((string) ($row['tour_package_theme'] ?? 'standard')),
                'template'           => $tpl ?: 'mit',
                'duration_nights'    => max(1, (int) ($row['tour_package_duration'] ?? 3)),
                'city'               => trim((string) ($row['tour_package_city'] ?? '')),
                'state'              => trim((string) ($row['tour_package_state'] ?? '')),
                'country'            => trim((string) ($row['tour_package_country'] ?? '')),
                'outstation_vehicle' => trim((string) ($row['tour_package_outstation_vehicle'] ?? '')),
                'local_vehicle'      => trim((string) ($row['tour_package_localsightseen_vehicle'] ?? '')),
                'adult_rate'         => (float) ($row['adult_rate'] ?? 0),
                'child_rate'         => (float) ($row['child_rate'] ?? 0),
                'cover_image'        => $coverImg,
                'day_images'         => $dayImages,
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
 * Apply compact follow-up patch payload onto an existing itinerary draft.
 */
function v3ItinAiApplyPatch(array $baseItin, array $patch): array
{
    $merged = $baseItin;
    $scalarKeys = [
        'title', 'destination_city', 'pickup_location', 'drop_location',
        'travel_theme', 'theme', 'travel_date', 'template',
        'adults', 'children', 'infants',
        'adult_per_person', 'child_per_person', 'infant_per_person', 'total_price',
        'overview', 'inclusions', 'exclusions'
    ];
    foreach ($scalarKeys as $k) {
        if (array_key_exists($k, $patch)) {
            $merged[$k] = $patch[$k];
        }
    }
    if (isset($patch['days']) && is_array($patch['days'])) {
        $merged['days'] = $patch['days'];
    } elseif (isset($patch['days_patch']) && is_array($patch['days_patch']) && !empty($merged['days'])) {
        foreach ($patch['days_patch'] as $dp) {
            if (!is_array($dp)) continue;
            $idx = isset($dp['index']) ? (int) $dp['index'] : (isset($dp['day_num']) ? ((int) $dp['day_num'] - 1) : -1);
            if ($idx >= 0 && isset($merged['days'][$idx])) {
                $merged['days'][$idx] = array_merge($merged['days'][$idx], $dp);
            }
        }
    }
    if (isset($patch['remove_last_day']) && !empty($patch['remove_last_day']) && count($merged['days'] ?? []) > 2) {
        $days = $merged['days'];
        $last = array_pop($days);
        $lastIdx = count($days) - 1;
        if ($lastIdx >= 0) {
            $days[$lastIdx]['city'] = $last['city'] ?? 'Tour End / Departure (No Stay)';
            $days[$lastIdx]['show_hotel'] = 0;
            $days[$lastIdx]['hotel_id'] = 0;
            $days[$lastIdx]['hotel_title'] = '';
            $days[$lastIdx]['hotel'] = '';
            $days[$lastIdx]['day'] = preg_replace('/^Day\s+\d+\s*-?\s*/i', 'Day ' . ($lastIdx + 1) . ' - ', (string) ($last['day'] ?? 'Departure'));
        }
        $merged['days'] = $days;
    }
    return $merged;
}

/**
 * Resolve & normalize generated itinerary JSON strictly against current site inventory,
 * populating editable smart defaults when site data is absent for a destination.
 */
function v3ItinAiGroundItineraryWithSiteData(array $rawItin, array $siteCtx, ?array $prevItin = null): array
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
    $totalPax = $adults + $children;

    $adultRate = (float) ($rawItin['adult_per_person'] ?? ($rawItin['adult_price'] ?? 0));
    $childRate = (float) ($rawItin['child_per_person'] ?? ($rawItin['child_price'] ?? 0));
    $infantRate = (float) ($rawItin['infant_per_person'] ?? ($rawItin['infant_price'] ?? 0));
    $totalPrice = (float) ($rawItin['total_price'] ?? 0);

    $daysInput = is_array($rawItin['days'] ?? null) ? $rawItin['days'] : [];
    $destCity = v3ItinAiCleanDestination((string) ($rawItin['destination_city'] ?? ''));
    if ($destCity === '') {
        $destCity = v3ItinAiCleanDestination((string) ($lead['destination'] ?? ''));
    }
    if ($destCity === '' && !empty($daysInput[0]['city'])) {
        $destCity = v3ItinAiCleanDestination((string) $daysInput[0]['city']);
    }

    // Match site package benchmark ONLY when it matches the trip's destination/cities
    $matchedPkg = null;
    $destNeedles = [];
    if ($destCity !== '') {
        $destNeedles[] = strtolower($destCity);
    }
    foreach ($daysInput as $dItem) {
        $cClean = v3ItinAiCleanDestination((string) ($dItem['city'] ?? ($dItem['stay'] ?? '')));
        if ($cClean !== '') {
            $destNeedles[] = strtolower($cClean);
        }
    }
    $destNeedles = array_values(array_unique(array_filter($destNeedles)));

    if (!empty($siteCtx['packages']) && !empty($destNeedles)) {
        foreach ($siteCtx['packages'] as $pkg) {
            $haystack = strtolower($pkg['title'] . ' ' . $pkg['city'] . ' ' . $pkg['state'] . ' ' . ($pkg['country'] ?? ''));
            foreach ($destNeedles as $needle) {
                if (strpos($haystack, $needle) !== false) {
                    $matchedPkg = $pkg;
                    break 2;
                }
            }
        }
    }

    $isInternational = v3ItinAiIsInternationalDestination($destCity, $daysInput);

    $pricingSource = ($adultRate > 0 || $totalPrice > 0) ? 'ai' : 'default';
    if ($adultRate <= 0 && $totalPrice <= 0 && $matchedPkg && (float) $matchedPkg['adult_rate'] > 0) {
        $adultRate = (float) $matchedPkg['adult_rate'];
        if ($childRate <= 0 && (float) $matchedPkg['child_rate'] > 0) {
            $childRate = (float) $matchedPkg['child_rate'];
        }
        $pricingSource = 'site';
    } elseif ($matchedPkg && (float) $matchedPkg['adult_rate'] > 0 && $adultRate > 0) {
        $pricingSource = 'site';
    }

    if ($adultRate <= 0 && $totalPrice <= 0) {
        $estNights = max(1, count($daysInput) - 1);
        $firstStars = strtolower((string) ($daysInput[0]['hotel_stars'] ?? '3_star_hotel'));
        $firstMeal = strtoupper((string) ($daysInput[0]['meal_plan'] ?? 'CP'));
        if ($isInternational) {
            $perNight = strpos($firstStars, '5_star') !== false ? 16500 : (strpos($firstStars, '4_star') !== false || strpos($firstStars, 'resort') !== false ? 11500 : (strpos($firstStars, '2_star') !== false ? 6500 : 8000));
        } else {
            $perNight = strpos($firstStars, '5_star') !== false ? 9500 : (strpos($firstStars, '4_star') !== false || strpos($firstStars, 'heritage') !== false ? 6200 : (strpos($firstStars, '2_star') !== false ? 3200 : 4200));
        }
        if ($firstMeal === 'MAP') {
            $perNight += 900;
        } elseif ($firstMeal === 'AP') {
            $perNight += 1600;
        }
        $adultRate = round(($estNights * $perNight) / 500) * 500;
        $pricingSource = 'default';
    }

    if ($totalPrice <= 0 && $adultRate > 0) {
        $totalPrice = round(($adultRate * $adults) + ($childRate * $children) + ($infantRate * $infants));
    } elseif ($adultRate <= 0 && $totalPrice > 0) {
        $rem = max(0, $totalPrice - ($childRate * $children) - ($infantRate * $infants));
        $adultRate = round($rem / $adults);
    }

    $groundedDays = [];
    $matchedHotelsUsed = [];
    $matchedVehiclesUsed = [];
    $defaultHotelsUsed = 0;

    foreach ($daysInput as $idx => $d) {
        if (!is_array($d)) continue;
        $dayNum = $idx + 1;
        $dayCity = trim((string) ($d['city'] ?? ($d['stay'] ?? $destCity)));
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
        $hotelSource = 'none';
        $hotelThumb = '';
        $matchedHotel = null;

        if ($showHotel === 1) {
            if ($hotelId > 0 && isset($hotelsById[$hotelId])) {
                $matchedHotel = $hotelsById[$hotelId];
            } elseif ($hotelTitle !== '' && stripos($hotelTitle, 'Recommended ') !== 0) {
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
                // First try city + star tier match, then city-only, then state
                foreach ($hotelsList as $h) {
                    $hCityLower = strtolower($h['city'] ?? '');
                    if ($hCityLower !== '' && ($hCityLower === $cityLower || strpos($hCityLower, $cityLower) !== false || strpos($cityLower, $hCityLower) !== false)) {
                        if (!empty($hotelStars) && strtolower((string) ($h['type'] ?? '')) === strtolower($hotelStars)) {
                            $matchedHotel = $h;
                            break;
                        }
                        if (!$matchedHotel) {
                            $matchedHotel = $h;
                        }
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
                $hotelSource = 'site';
                $hotelThumb = !empty($matchedHotel['thumbnail'])
                    ? $matchedHotel['thumbnail']
                    : v3ItinAiDefaultHotelThumb($matchedHotel['type'] ?? $hotelStars, $hotelTitle);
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
                // Smart editable default when current site has no hotel in this city
                $hotelId = 0;
                $hotelSource = 'default';
                $defaultHotelsUsed++;
                if ($hotelTitle === '' || stripos($hotelTitle, 'undefined') !== false) {
                    $starLabel = v3ItinAiStarLabel($hotelStars);
                    $hotelTitle = $dayCity !== '' ? "Recommended {$starLabel} ({$dayCity})" : "Recommended {$starLabel}";
                }
                if ($roomType === '') {
                    $roomType = 'Deluxe Room';
                }
                $hotelThumb = v3ItinAiDefaultHotelThumb($hotelStars, $hotelTitle);
            }
        } else {
            $hotelId = 0;
            $hotelTitle = '';
            $roomType = '';
            $hotelSource = 'none';
            $hotelThumb = '';
        }

        // Match vehicle from current site fleet (skip domestic Indian fleet defaults on international trips unless explicitly matched)
        $vehicleTitle = trim((string) ($d['vehicle'] ?? ''));
        $vehicleSource = 'default';
        $vehicleThumb = '';
        if (!empty($vehiclesList) && (!$isInternational || $vehicleTitle !== '')) {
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
            if (!$vMatched && !$isInternational) {
                // Pick seating-appropriate vehicle from site fleet for domestic trips
                foreach ($vehiclesList as $v) {
                    if ((int) ($v['seating'] ?? 0) >= $totalPax) {
                        $vMatched = $v;
                        break;
                    }
                }
                if (!$vMatched) {
                    $vMatched = $vehiclesList[0];
                }
            }
            if ($vMatched) {
                $vehicleTitle = $vMatched['title'];
                $vehicleSource = 'site';
                $vehicleThumb = $vMatched['thumbnail'] ?? '';
                if (!in_array($vehicleTitle, $matchedVehiclesUsed, true)) {
                    $matchedVehiclesUsed[] = $vehicleTitle;
                }
            }
        }
        if ($vehicleTitle === '' || $vehicleSource === 'default') {
            if ($vehicleTitle === '') {
                $vehicleTitle = $isInternational
                    ? v3ItinAiDefaultInternationalVehicle($totalPax)
                    : v3ItinAiDefaultVehicle($totalPax);
            }
            $vehicleSource = 'default';
        }

        $mealPlan = strtoupper(trim((string) ($d['meal_plan'] ?? 'CP')));
        if (!in_array($mealPlan, ['EP', 'CP', 'MAP', 'AP'], true)) {
            $mealPlan = 'CP';
        }

        $dayTitle = trim((string) ($d['day'] ?? "Day {$dayNum} - Sightseeing & Exploration"));
        if (!preg_match('/^day\s+\d+/i', $dayTitle)) {
            $dayTitle = "Day {$dayNum} - {$dayTitle}";
        }

        $prevDayImg = '';
        $prevDayImgSrc = '';
        if (is_array($prevItin['days'][$idx] ?? null)) {
            $prevDay = $prevItin['days'][$idx];
            if (strcasecmp(trim((string) ($prevDay['city'] ?? '')), $dayCity) === 0) {
                $prevDayImg = v3ItinAiResolveImageUrl($prevDay['image'] ?? ($prevDay['day_image'] ?? ''));
                $prevDayImgSrc = (string) ($prevDay['image_source'] ?? '');
            }
        }
        $dayImg = v3ItinAiResolveImageUrl($d['image'] ?? ($d['day_image'] ?? ($d['feature_image'] ?? $prevDayImg)));

        $groundedDays[] = [
            'day'               => $dayTitle,
            'city'              => $dayCity,
            'stay'              => $dayCity,
            'overview'          => trim((string) ($d['overview'] ?? ($d['details'] ?? ''))),
            'hotel_id'          => $hotelId,
            'hotel_title'       => $hotelTitle,
            'hotel'             => $hotelTitle,
            'hotel_stars'       => $hotelStars ?: '3_star_hotel',
            'hotel_source'      => $hotelSource,
            'hotel_thumbnail'   => $hotelThumb,
            'room_type'         => $roomType,
            'meal_plan'         => $showHotel ? $mealPlan : '',
            'vehicle'           => $vehicleTitle,
            'vehicle_source'    => $vehicleSource,
            'vehicle_thumbnail' => $vehicleThumb,
            'transfer_notes'    => trim((string) ($d['transfer_notes'] ?? '')),
            'show_hotel'        => $showHotel,
            'image'             => $dayImg,
            'day_image'         => $dayImg,
            'feature_image'     => $dayImg,
            'image_source'      => $dayImg !== '' ? ($prevDayImgSrc ?: 'site') : '',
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
    if (empty($inclusions) && $matchedPkg && !empty($matchedPkg['inclusions'])) {
        $inclusions = array_values(array_filter(array_map('trim', preg_split('/\r?\n|•/', $matchedPkg['inclusions']))));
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
    if (empty($exclusions) && $matchedPkg && !empty($matchedPkg['exclusions'])) {
        $exclusions = array_values(array_filter(array_map('trim', preg_split('/\r?\n|•/', $matchedPkg['exclusions']))));
    }
    if (empty($exclusions)) {
        $exclusions = [
            'Airfare / Train tickets unless mentioned',
            'Monument entry tickets, camera fees, and optional activities',
            'Personal expenses, tips, laundry, and travel insurance',
            'Applicable GST (5%)',
        ];
    }

    $travelDate = trim((string) ($rawItin['travel_date'] ?? ($lead['travel_date'] ?? '')));
    if ($travelDate === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $travelDate)) {
        $travelDate = date('Y-m-d', strtotime('+7 days'));
    }

    $templateChoice = trim((string) ($rawItin['template'] ?? ($prevItin['template'] ?? ($siteCtx['default_template'] ?? 'mit'))));
    if (!in_array(strtolower($templateChoice), ['mit', 'standard', 'modern', 'aleya'], true)) {
        $templateChoice = 'mit';
    }

    $prevCover = $prevItin ? v3ItinAiResolveImageUrl($prevItin['cover_image'] ?? '') : '';
    $coverImg = v3ItinAiResolveImageUrl($rawItin['cover_image'] ?? $prevCover);

    return [
        'title'              => trim((string) ($rawItin['title'] ?? ($destCity !== '' ? "{$destCity} Custom Tour Itinerary" : 'Custom Tour Itinerary'))),
        'destination_city'   => $destCity,
        'pickup_location'    => trim((string) ($rawItin['pickup_location'] ?? ($lead['pickup'] ?? ''))),
        'drop_location'      => trim((string) ($rawItin['drop_location'] ?? ($lead['drop'] ?? $destCity))),
        'travel_theme'       => $theme,
        'travel_date'        => $travelDate,
        'template'           => strtolower($templateChoice),
        'cover_image'        => $coverImg,
        'cover_image_source' => $coverImg !== '' ? (string) ($prevItin['cover_image_source'] ?? 'site') : '',
        'matched_package_id' => $matchedPkg ? (int) $matchedPkg['id'] : 0,
        'adults'             => $adults,
        'children'           => $children,
        'infants'            => $infants,
        'adult_per_person'   => round($adultRate),
        'child_per_person'   => round($childRate),
        'infant_per_person'  => round($infantRate),
        'total_price'        => round($totalPrice),
        'pricing_source'     => $pricingSource,
        'overview'           => trim((string) ($rawItin['overview'] ?? '')),
        'inclusions'         => array_values($inclusions),
        'exclusions'         => array_values($exclusions),
        'days'               => $groundedDays,
        'site_grounding'     => [
            'site_name'         => $siteCtx['site_name'],
            'currency_symbol'   => $siteCtx['currency_symbol'],
            'matched_hotels'    => $matchedHotelsUsed,
            'default_hotels'    => $defaultHotelsUsed,
            'matched_vehicles'  => $matchedVehiclesUsed,
            'matched_pkg_title' => $matchedPkg ? $matchedPkg['title'] : '',
            'total_site_hotels' => $siteCtx['counts']['hotels'],
            'total_site_fleet'  => $siteCtx['counts']['vehicles'],
            'total_site_pkgs'   => $siteCtx['counts']['packages'],
        ],
    ];
}

/**
 * Attach hybrid site-first + Pexels photography:
 * - Feature / Cover image is based on the overall package destination & content theme.
 * - Each day's image is based on that day's destination city name.
 */
function v3ItinAiAttachImages(array $itin, array $siteCtx): array
{
    $overallDest = v3ItinAiCleanDestination($itin['destination_city'] ?? '');

    // Collect clean day cities as fallback if overall destination_city is empty
    $cleanCities = [];
    foreach (($itin['days'] ?? []) as $dItem) {
        $c = v3ItinAiCleanDestination($dItem['city'] ?? '');
        if ($c !== '' && !in_array(strtolower($c), array_map('strtolower', $cleanCities), true)) {
            $cleanCities[] = $c;
        }
    }
    if ($overallDest === '' && !empty($cleanCities)) {
        $overallDest = implode(' ', array_slice($cleanCities, 0, 2));
    }
    if ($overallDest === '') {
        $titleClean = preg_replace('/\b(\d+\s*N|\d+\s*D|\d+|nights?|days?|custom|tour|package|itinerary|holiday|trip|website|enquiry|inquiry|for|with)\b/i', '', (string) ($itin['title'] ?? ''));
        $overallDest = v3ItinAiCleanDestination(trim(preg_replace('/\s+/', ' ', (string) $titleClean)));
    }
    if ($overallDest === '') {
        $overallDest = 'India travel destination';
    }

    $matchedPkg = null;
    $matchedPkgId = (int) ($itin['matched_package_id'] ?? 0);
    if ($matchedPkgId > 0 && !empty($siteCtx['packages'])) {
        foreach ($siteCtx['packages'] as $pkg) {
            if ((int) $pkg['id'] === $matchedPkgId) {
                $matchedPkg = $pkg;
                break;
            }
        }
    }

    // 1. Apply site package day images if matched
    foreach ($itin['days'] as $idx => &$d) {
        if (empty($d['image']) && $matchedPkg && !empty($matchedPkg['day_images'][$idx + 1])) {
            $img = $matchedPkg['day_images'][$idx + 1];
            $d['image'] = $img;
            $d['day_image'] = $img;
            $d['feature_image'] = $img;
            $d['image_source'] = 'site';
        }
    }
    unset($d);

    // 2. Feature / Cover image based on overall package destination or overall content
    if (empty($itin['cover_image'])) {
        if ($matchedPkg && !empty($matchedPkg['cover_image']) && stripos($matchedPkg['title'] . ' ' . $matchedPkg['city'] . ' ' . $matchedPkg['state'], $overallDest) !== false) {
            $itin['cover_image'] = $matchedPkg['cover_image'];
            $itin['cover_image_source'] = 'site';
        }
    }

    $themeCueMap = [
        'honeymoon' => 'romantic travel landscape',
        'luxury'    => 'luxury palace resort travel',
        'beach'     => 'beach coastline sunset',
        'adventure' => 'mountain adventure landscape',
        'spiritual' => 'temple heritage travel',
        'wildlife'  => 'wildlife nature safari',
        'cultural'  => 'heritage architecture landmark',
        'heritage'  => 'heritage palace architecture',
    ];
    $themeKey = strtolower(trim((string) ($itin['travel_theme'] ?? 'standard')));
    $coverCue = $themeCueMap[$themeKey] ?? 'travel landscape landmark';

    $usedUrls = [];
    if (empty($itin['cover_image'])) {
        $coverPool = v3ItinAiFetchPexelsPhotos($overallDest . ' ' . $coverCue, 4, 1);
        if (empty($coverPool)) {
            $coverPool = v3ItinAiFetchPexelsPhotos($overallDest . ' tourism', 4, 1);
        }
        if (empty($coverPool)) {
            $coverPool = v3ItinAiFetchPexelsPhotos($overallDest, 4, 1);
        }
        if (!empty($coverPool[0]['url'])) {
            $itin['cover_image'] = $coverPool[0]['url'];
            $itin['cover_image_source'] = 'pexels';
            $usedUrls[$coverPool[0]['url']] = true;
        } elseif (!empty($itin['days'][0]['hotel_thumbnail']) && ($itin['days'][0]['hotel_source'] ?? '') === 'site') {
            $itin['cover_image'] = $itin['days'][0]['hotel_thumbnail'];
            $itin['cover_image_source'] = 'site';
        } else {
            $itin['cover_image'] = 'https://images.unsplash.com/photo-1469854523086-cc02fe5d8800?w=1200&auto=format&fit=crop&q=80';
            $itin['cover_image_source'] = 'default';
        }
    } else {
        $usedUrls[$itin['cover_image']] = true;
    }

    // 3. Per-day images based on the current day's destination city name
    $cityPools = [];
    $cityPoolCursor = [];
    $lastCleanDayCity = $cleanCities[0] ?? $overallDest;

    foreach ($itin['days'] as &$d) {
        $rawCity = v3ItinAiCleanDestination($d['city'] ?? '');
        if ($rawCity !== '') {
            $lastCleanDayCity = $rawCity;
        }
        $targetDayCity = $rawCity !== '' ? $rawCity : $lastCleanDayCity;

        if (!empty($d['image'])) {
            $usedUrls[$d['image']] = true;
            continue;
        }

        $cityKey = strtolower($targetDayCity);
        if (!isset($cityPools[$cityKey])) {
            $pool = v3ItinAiFetchPexelsPhotos($targetDayCity . ' landmark tourism', 6, 1);
            if (empty($pool)) {
                $pool = v3ItinAiFetchPexelsPhotos($targetDayCity . ' travel', 6, 1);
            }
            if (empty($pool)) {
                $pool = v3ItinAiFetchPexelsPhotos($targetDayCity, 6, 1);
            }
            $cityPools[$cityKey] = $pool;
            $cityPoolCursor[$cityKey] = 0;
        }

        $pickedUrl = '';
        $pool = $cityPools[$cityKey];
        $poolCount = count($pool);
        while ($cityPoolCursor[$cityKey] < $poolCount) {
            $candidate = $pool[$cityPoolCursor[$cityKey]]['url'] ?? '';
            $cityPoolCursor[$cityKey]++;
            if ($candidate !== '' && !isset($usedUrls[$candidate])) {
                $pickedUrl = $candidate;
                $usedUrls[$candidate] = true;
                break;
            }
        }
        if ($pickedUrl === '' && $poolCount > 0) {
            $pickedUrl = $pool[0]['url'] ?? '';
        }

        if ($pickedUrl !== '') {
            $d['image'] = $pickedUrl;
            $d['day_image'] = $pickedUrl;
            $d['feature_image'] = $pickedUrl;
            $d['image_source'] = 'pexels';
        } else {
            $fallbackImg = !empty($d['hotel_thumbnail']) ? $d['hotel_thumbnail'] : $itin['cover_image'];
            $d['image'] = $fallbackImg;
            $d['day_image'] = $fallbackImg;
            $d['feature_image'] = $fallbackImg;
            $d['image_source'] = 'default';
        }
    }
    unset($d);

    return $itin;
}

/**
 * Fallback site-grounded & context-aware Smart Engine when OpenAI key is missing or unreachable.
 */
function v3ItinAiFallbackGenerate(string $prompt, array $siteCtx, array $hints = [], ?array $currentItin = null, array $history = []): array
{
    $lead = $siteCtx['lead'] ?? [];
    $knownCities = [
        'Jaipur', 'Udaipur', 'Jodhpur', 'Jaisalmer', 'Manali', 'Shimla', 'Dharamshala', 'Dalhousie',
        'Kasol', 'Kullu', 'Srinagar', 'Gulmarg', 'Pahalgam', 'Leh', 'Ladakh', 'Agra', 'Delhi',
        'Amritsar', 'Varanasi', 'Rishikesh', 'Haridwar', 'Nainital', 'Mussoorie', 'Goa', 'Munnar',
        'Alleppey', 'Thekkady', 'Ooty', 'Coorg', 'Darjeeling', 'Gangtok', 'Andaman', 'Dubai', 'Abu Dhabi',
        'Singapore', 'Bali', 'Bangkok', 'Phuket', 'Krabi', 'Phi Phi', 'Pattaya', 'Chiang Mai', 'Koh Samui',
        'Kuala Lumpur', 'Langkawi', 'Malaysia', 'Maldives', 'Vietnam', 'Hanoi', 'Da Nang', 'Phu Quoc',
        'Sri Lanka', 'Colombo', 'Kandy', 'Bentota', 'Nepal', 'Kathmandu', 'Pokhara', 'Bhutan', 'Thimphu',
        'Mauritius', 'Baku', 'Almaty', 'Tbilisi', 'Paris', 'Switzerland', 'London',
        'Thailand', 'Rajasthan', 'Kashmir', 'Kerala', 'Himachal', 'Uttarakhand', 'Europe'
    ];

    $regionNames = ['rajasthan', 'kashmir', 'kerala', 'himachal', 'uttarakhand', 'thailand', 'vietnam', 'malaysia', 'sri lanka', 'europe', 'bhutan', 'nepal', 'bali', 'maldives'];
    $allCityCandidates = array_values(array_unique(array_merge($siteCtx['cities'] ?? [], $knownCities)));

    // Helper to extract ordered cities from a text snippet
    $extractRouteFromText = static function (string $text) use ($allCityCandidates, $regionNames): array {
        $foundWithPos = [];
        foreach ($allCityCandidates as $cityCandidate) {
            $cityTrim = trim((string) $cityCandidate);
            if ($cityTrim === '') continue;
            if (preg_match('/\b' . preg_quote($cityTrim, '/') . '\b/i', $text, $m, PREG_OFFSET_CAPTURE)) {
                $norm = strtolower($cityTrim);
                if (!isset($foundWithPos[$norm])) {
                    $foundWithPos[$norm] = ['pos' => (int) $m[0][1], 'name' => ucwords($norm)];
                }
            }
        }
        uasort($foundWithPos, static function ($a, $b) {
            return $a['pos'] <=> $b['pos'];
        });
        $specific = [];
        $regions = [];
        foreach ($foundWithPos as $norm => $item) {
            if (in_array($norm, $regionNames, true)) {
                $regions[$norm] = $item['name'];
            } else {
                $specific[$norm] = $item['name'];
            }
        }
        return ['specific' => $specific, 'regions' => $regions];
    };

    $parsedCurrent = $extractRouteFromText($prompt);
    $specificCities = $parsedCurrent['specific'];
    $regionFallback = $parsedCurrent['regions'];

    // Parse per-city night segments e.g. "3 night phuket and 2 night in krabi" / "3N Phuket 2N Krabi"
    $cityNightPlan = [];
    if (preg_match_all('/(\d+)\s*(?:nights?|n)\s*(?:in|at|for|@)?\s*([a-zA-Z][a-zA-Z\s]{1,22}?)(?=\s*(?:and|,|&|\+|\d+\s*(?:nights?|n)|with|for|from|to|arrival|depart|$))/i', $prompt, $segMatches, PREG_SET_ORDER)) {
        foreach ($segMatches as $seg) {
            $segNights = max(1, min(12, (int) $seg[1]));
            $segText = trim($seg[2]);
            $segMatched = $extractRouteFromText($segText);
            $segCity = '';
            if (!empty($segMatched['specific'])) {
                $segCity = (string) reset($segMatched['specific']);
            } elseif (!empty($segMatched['regions'])) {
                $segCity = (string) reset($segMatched['regions']);
            } else {
                $cleanedSeg = v3ItinAiCleanDestination($segText);
                if ($cleanedSeg !== '' && !preg_match('/^(tour|package|trip|holiday|stay|hotel|itinerary)$/i', $cleanedSeg)) {
                    $segCity = ucwords(strtolower($cleanedSeg));
                }
            }
            if ($segCity !== '') {
                $cityNightPlan[] = ['city' => $segCity, 'nights' => $segNights];
                $normSeg = strtolower($segCity);
                if (!isset($specificCities[$normSeg]) && !in_array($normSeg, $regionNames, true)) {
                    $specificCities[$normSeg] = $segCity;
                }
            }
        }
    }

    // Parse explicit arrival / pickup and departure / drop locations from prompt
    $promptPickup = '';
    if (preg_match('/\b(?:arrival|arrive|landing|land|pickup|pick\s*up)\s+(?:in|inn|at|from)\s+([a-zA-Z][a-zA-Z\s]{1,22}?)(?=\s*(?:and|,|&|departure|depart|drop|with|for|\d|$))/i', $prompt, $pm)) {
        $pMatch = $extractRouteFromText($pm[1]);
        $promptPickup = !empty($pMatch['specific']) ? (string) reset($pMatch['specific']) : v3ItinAiCleanDestination(ucwords(strtolower(trim($pm[1]))));
        if ($promptPickup !== '' && !isset($specificCities[strtolower($promptPickup)])) {
            $specificCities[strtolower($promptPickup)] = $promptPickup;
        }
    }
    $promptDrop = '';
    if (preg_match('/\b(?:departure|depart|drop|fly\s*out)\s+(?:from|at)\s+([a-zA-Z][a-zA-Z\s]{1,22}?)(?=\s*(?:and|,|&|with|for|\d|$))/i', $prompt, $dm2)) {
        $dMatch = $extractRouteFromText($dm2[1]);
        $promptDrop = !empty($dMatch['specific']) ? (string) reset($dMatch['specific']) : v3ItinAiCleanDestination(ucwords(strtolower(trim($dm2[1]))));
        if ($promptDrop !== '' && !isset($specificCities[strtolower($promptDrop)])) {
            $specificCities[strtolower($promptDrop)] = $promptDrop;
        }
    }

    // Carry forward prior context from current_itinerary (and recent user turns) for follow-up refinements
    $prevDest = $currentItin ? v3ItinAiCleanDestination((string) ($currentItin['destination_city'] ?? '')) : '';
    if ($prevDest === '' && !empty($history)) {
        for ($hi = count($history) - 1; $hi >= 0; $hi--) {
            if (($history[$hi]['role'] ?? '') === 'user') {
                $hRoute = $extractRouteFromText((string) ($history[$hi]['content'] ?? ''));
                if (!empty($hRoute['regions'])) {
                    $prevDest = (string) reset($hRoute['regions']);
                    break;
                } elseif (!empty($hRoute['specific'])) {
                    $prevDest = implode(' & ', array_slice(array_values($hRoute['specific']), 0, 3));
                    break;
                }
            }
        }
    }

    $matchedCities = !empty($specificCities) ? $specificCities : $regionFallback;
    $cityRoute = array_values($matchedCities);

    // If current prompt didn't name cities (e.g. "upgrade hotels", "1 day shorter"), carry previous route
    if (empty($cityRoute) && $currentItin && !empty($currentItin['days'])) {
        foreach ($currentItin['days'] as $prevDay) {
            $pc = v3ItinAiCleanDestination((string) ($prevDay['city'] ?? ''));
            if ($pc !== '' && !in_array($pc, $cityRoute, true)) {
                $cityRoute[] = $pc;
            }
        }
    }

    $regionDest = !empty($regionFallback) ? (string) reset($regionFallback) : '';
    $hintDest = v3ItinAiCleanDestination((string) ($hints['destination'] ?? ''));
    $leadDest = v3ItinAiCleanDestination((string) ($lead['destination'] ?? ''));

    $dest = '';
    if ($regionDest !== '') {
        $dest = $regionDest;
    } elseif (!empty($cityRoute)) {
        if ($prevDest !== '' && in_array(strtolower($prevDest), $regionNames, true)) {
            $dest = $prevDest;
        } else {
            $dest = implode(' & ', array_slice($cityRoute, 0, 3));
        }
    } elseif ($prevDest !== '') {
        $dest = $prevDest;
    } elseif ($hintDest !== '') {
        $dest = $hintDest;
    } elseif ($leadDest !== '') {
        $dest = $leadDest;
    }
    if ($dest === '') {
        $dest = !empty($siteCtx['cities']) ? $siteCtx['cities'][0] : 'Rajasthan';
    }
    if (empty($cityRoute)) {
        $cityRoute = [$dest];
    }

    // Reorder cityRoute so pickup is first and drop is last when both are specified
    if ($promptPickup !== '' && in_array($promptPickup, $cityRoute, true)) {
        $cityRoute = array_values(array_merge([$promptPickup], array_diff($cityRoute, [$promptPickup])));
    }
    if ($promptDrop !== '' && in_array($promptDrop, $cityRoute, true) && count($cityRoute) > 1) {
        $cityRoute = array_values(array_merge(array_diff($cityRoute, [$promptDrop]), [$promptDrop]));
    }

    // Resolve total nights & days (supporting multi-city night sums + "1 day shorter/longer" follow-ups)
    $totalDays = 0;
    if (!empty($cityNightPlan)) {
        $sumNights = 0;
        foreach ($cityNightPlan as $seg) {
            $sumNights += (int) $seg['nights'];
        }
        $totalDays = max(2, min(15, $sumNights + 1));
    } elseif (preg_match('/(\d+)\s*nights?\s*[\/,&+\s]*(\d+)\s*days?/i', $prompt, $dm)) {
        $totalDays = max(2, min(15, (int) $dm[2]));
    } elseif (preg_match('/(\d+)\s*N\s*[\/]?\s*(\d+)\s*D/i', $prompt, $dm)) {
        $totalDays = max(2, min(15, (int) $dm[2]));
    } elseif (preg_match('/1\s*day\s*shorter/i', $prompt) && $currentItin && !empty($currentItin['days'])) {
        $totalDays = max(1, count($currentItin['days']) - 1);
    } elseif (preg_match('/1\s*day\s*longer/i', $prompt) && $currentItin && !empty($currentItin['days'])) {
        $totalDays = min(15, count($currentItin['days']) + 1);
    } elseif (preg_match('/(\d+)\s*days?/i', $prompt, $dm)) {
        $totalDays = max(1, min(15, (int) $dm[1]));
    } elseif (preg_match('/(\d+)\s*nights?/i', $prompt, $dm)) {
        $totalDays = max(1, min(15, ((int) $dm[1]) + 1));
    } elseif ($currentItin && !empty($currentItin['days'])) {
        $totalDays = count($currentItin['days']);
    } elseif (!empty($lead['duration_days']) && (int) $lead['duration_days'] >= 1) {
        $totalDays = min(15, ((int) $lead['duration_days']) + 1);
    } else {
        $totalDays = 5;
    }

    $adults = !empty($currentItin['adults']) ? (int) $currentItin['adults'] : (!empty($lead['adults']) ? (int) $lead['adults'] : 2);
    if (preg_match('/(\d+)\s*adults?/i', $prompt, $am)) {
        $adults = max(1, (int) $am[1]);
    }
    $children = isset($currentItin['children']) ? (int) $currentItin['children'] : (!empty($lead['children']) ? (int) $lead['children'] : 0);
    if (preg_match('/(\d+)\s*child(?:ren)?/i', $prompt, $cm)) {
        $children = max(0, (int) $cm[1]);
    }

    $theme = strtolower(trim((string) ($currentItin['travel_theme'] ?? ($hints['theme'] ?? 'standard'))));
    foreach (['honeymoon', 'luxury', 'family', 'adventure', 'cultural', 'spiritual', 'wildlife', 'beach', 'budget'] as $tKey) {
        if (stripos($prompt, $tKey) !== false) {
            $theme = $tKey;
            break;
        }
    }

    $preferredStars = (string) ($currentItin['days'][0]['hotel_stars'] ?? '3_star_hotel');
    if (preg_match('/\b5\s*[-\s]?star\b/i', $prompt) || $theme === 'luxury') {
        $preferredStars = '5_star_hotel';
    } elseif (preg_match('/\b4\s*[-\s]?star\b/i', $prompt) || preg_match('/upgrade\s+hotels?/i', $prompt)) {
        $preferredStars = '4_star_hotel';
    } elseif (preg_match('/\bheritage\b/i', $prompt)) {
        $preferredStars = 'heritage_hotel';
    } elseif (preg_match('/\b3\s*[-\s]?star\b/i', $prompt) || $theme === 'budget') {
        $preferredStars = '3_star_hotel';
    }

    $mealPlan = (string) ($currentItin['days'][0]['meal_plan'] ?? 'CP');
    if (preg_match('/\bMAP\b/i', $prompt) || stripos($prompt, 'breakfast & dinner') !== false) {
        $mealPlan = 'MAP';
    } elseif (preg_match('/\bAP\b/i', $prompt) || stripos($prompt, 'all meals') !== false) {
        $mealPlan = 'AP';
    } elseif (preg_match('/\bEP\b/i', $prompt) || stripos($prompt, 'room only') !== false) {
        $mealPlan = 'EP';
    } elseif (preg_match('/\bCP\b/i', $prompt)) {
        $mealPlan = 'CP';
    }
    if (!in_array(strtoupper($mealPlan), ['EP', 'CP', 'MAP', 'AP'], true)) {
        $mealPlan = 'CP';
    }

    $pickup = $promptPickup !== ''
        ? $promptPickup
        : (($currentItin && !empty($currentItin['pickup_location'])) ? v3ItinAiCleanDestination((string) $currentItin['pickup_location']) : (v3ItinAiCleanDestination((string) ($lead['pickup'] ?? '')) ?: $cityRoute[0]));
    $drop = $promptDrop !== ''
        ? $promptDrop
        : (($currentItin && !empty($currentItin['drop_location'])) ? v3ItinAiCleanDestination((string) $currentItin['drop_location']) : (v3ItinAiCleanDestination((string) ($lead['drop'] ?? '')) ?: end($cityRoute)));

    $isInternational = v3ItinAiIsInternationalDestination($dest, $cityRoute);
    $vehicle = ($isInternational || empty($siteCtx['vehicles']))
        ? ($isInternational ? v3ItinAiDefaultInternationalVehicle($adults + $children) : v3ItinAiDefaultVehicle($adults + $children))
        : '';

    // Expand exact per-night city schedule
    $nights = $totalDays - 1;
    $nightCities = [];
    if (!empty($cityNightPlan)) {
        foreach ($cityNightPlan as $seg) {
            for ($k = 0; $k < $seg['nights']; $k++) {
                $nightCities[] = $seg['city'];
            }
        }
    } else {
        $stayDaysCount = max(1, $nights);
        for ($d = 1; $d <= $nights; $d++) {
            $cityIdx = min(count($cityRoute) - 1, (int) floor((($d - 1) * count($cityRoute)) / $stayDaysCount));
            $nightCities[] = $cityRoute[$cityIdx] ?? $dest;
        }
    }

    $days = [];
    $tracker = [];
    $cityDayCounters = [];
    $hasHoneymoonAddon = stripos($prompt, 'candlelight') !== false || stripos($prompt, 'honeymoon') !== false;

    for ($d = 1; $d <= $totalDays; $d++) {
        $isLast = ($d === $totalDays);
        $lastNightCity = !empty($nightCities) ? (string) end($nightCities) : $dest;
        $dayDest = $isLast ? ($drop !== '' ? $drop : $lastNightCity) : ($nightCities[$d - 1] ?? $lastNightCity);
        if ($dayDest === '') {
            $dayDest = $dest;
        }
        $cityDayCounters[$dayDest] = ($cityDayCounters[$dayDest] ?? 0) + 1;
        $localDayIdx = $cityDayCounters[$dayDest];

        // Map day index inside destination blueprint (arrival=1, exploration=2..4, departure=5)
        $catalogDayIdx = $isLast ? 5 : ($localDayIdx === 1 && ($d === 1 || ($nightCities[$d - 2] ?? '') !== $dayDest) ? 1 : min(4, $localDayIdx));
        $stayCity = $isLast ? "Tour End / Departure ({$dayDest})" : $dayDest;

        // If switching cities mid-trip (e.g. Phuket -> Krabi on Day 4), make transfer explicit
        $prevStayCity = $d > 1 ? ($nightCities[$d - 2] ?? '') : '';
        $isCityTransfer = (!$isLast && $d > 1 && $prevStayCity !== '' && strcasecmp($prevStayCity, $dayDest) !== 0);

        $built = v3_build_smart_itinerary_day($catalogDayIdx, 5, $isLast ? 'Transit' : $dayDest, $dayDest, '', '', $vehicle, $mealPlan, $d - 1, $tracker);
        $dayTitleClean = preg_replace('/^Day\s+\d+\s*-\s*/i', '', $built['day']);
        if ($isCityTransfer) {
            $dayTitleClean = "Transfer from {$prevStayCity} to {$dayDest} & Check-in";
        } elseif ($d === 1 && $pickup !== '' && strcasecmp($pickup, $dayDest) !== 0) {
            $dayTitleClean = "Arrival at {$pickup}, Transfer to {$dayDest}";
        }
        $dayTitle = "Day {$d} - {$dayTitleClean}";

        $dayOverview = $built['details'];
        if ($isCityTransfer) {
            $dayOverview = "After breakfast in {$prevStayCity}, check out and enjoy a scenic private transfer to {$dayDest}. Upon arrival, check into your hotel and spend the afternoon relaxing along the local promenade or beach before dinner.";
        }
        if ($hasHoneymoonAddon && $d === 2) {
            $dayOverview .= " In the evening, enjoy a romantic candlelight dinner setup arranged for the couple.";
        }

        $transferNote = $d === 1
            ? ($pickup !== '' ? "Airport arrival in {$pickup} & hotel transfer" : "Arrival pickup & hotel check-in")
            : ($isLast
                ? ($drop !== '' ? "Check-out & departure transfer to {$drop} Airport" : "Hotel check-out & departure transfer")
                : ($isCityTransfer ? "Intercity transfer: {$prevStayCity} to {$dayDest}" : "Local sightseeing in {$dayDest}"));

        $days[] = [
            'day'            => $dayTitle,
            'city'           => $stayCity,
            'overview'       => $dayOverview,
            'hotel_id'       => 0,
            'hotel_title'    => '',
            'hotel_stars'    => $preferredStars,
            'room_type'      => 'Deluxe Room',
            'meal_plan'      => $isLast ? '' : $mealPlan,
            'vehicle'        => $vehicle,
            'transfer_notes' => $transferNote,
            'show_hotel'     => $isLast ? 0 : 1,
        ];
    }

    $inclusions = [];
    $exclusions = [];
    if ($hasHoneymoonAddon) {
        $inclusions = [
            'Accommodation in selected romantic properties with daily breakfast',
            'Special honeymoon room decoration and romantic candlelight dinner',
            'Private AC transfers & all sightseeing as per itinerary',
            'All toll taxes, parking charges, and local driver allowance',
        ];
    }

    // Match site package ONLY if destination matches
    $adultRate = 0;
    $childRate = 0;
    foreach ($siteCtx['packages'] as $pkg) {
        $haystack = strtolower($pkg['title'] . ' ' . $pkg['city'] . ' ' . $pkg['state'] . ' ' . ($pkg['country'] ?? ''));
        if (strpos($haystack, strtolower($dest)) !== false || (!empty($cityRoute[0]) && strpos($haystack, strtolower($cityRoute[0])) !== false)) {
            $adultRate = (float) $pkg['adult_rate'];
            $childRate = (float) $pkg['child_rate'];
            break;
        }
    }

    $titleRouteLabel = !empty($cityNightPlan)
        ? implode(' & ', array_map(static function ($s) { return "{$s['nights']}N {$s['city']}"; }, $cityNightPlan))
        : $dest;

    $durTitleLabel = $nights > 0
        ? "{$nights} " . ($nights === 1 ? 'Night' : 'Nights') . " {$totalDays} Days"
        : "{$totalDays} " . ($totalDays === 1 ? 'Day' : 'Days');
    $durSlashLabel = $nights > 0
        ? "{$nights} " . ($nights === 1 ? 'Night' : 'Nights') . " / {$totalDays} Days"
        : "{$totalDays} " . ($totalDays === 1 ? 'Day' : 'Days');
    $routeOverviewCities = !empty($nightCities) ? implode(' → ', array_unique(array_filter($nightCities))) : $dest;

    $rawItin = [
        'title'             => "{$durTitleLabel} {$dest} ({$titleRouteLabel}) Tour Package",
        'destination_city'  => $dest,
        'pickup_location'   => $pickup,
        'drop_location'     => $drop,
        'travel_theme'      => $theme,
        'travel_date'       => ($currentItin['travel_date'] ?? '') ?: ($lead['travel_date'] ?? ''),
        'adults'            => $adults,
        'children'          => $children,
        'infants'           => (int) ($lead['infants'] ?? 0),
        'adult_per_person'  => $adultRate,
        'child_per_person'  => $childRate,
        'infant_per_person' => 0,
        'total_price'       => ($adultRate > 0) ? (($adultRate * $adults) + ($childRate * $children)) : 0,
        'overview'          => "A tailored {$durSlashLabel} {$dest} itinerary covering {$routeOverviewCities}, arrival in {$pickup} and departure from {$drop}.",
        'inclusions'        => $inclusions,
        'exclusions'        => $exclusions,
        'days'              => $days,
    ];
    if ($titleRouteLabel === $dest) {
        $rawItin['title'] = "{$durTitleLabel} {$dest} Tour Package";
    }

    $grounded = v3ItinAiAttachImages(v3ItinAiGroundItineraryWithSiteData($rawItin, $siteCtx, $currentItin), $siteCtx);
    $curr = $siteCtx['currency_symbol'];
    $matchedHCount = count($grounded['site_grounding']['matched_hotels'] ?? []);
    $defaultHCount = (int) ($grounded['site_grounding']['default_hotels'] ?? 0);

    $shortDurLabel = $nights > 0 ? "{$nights}N / {$totalDays}D" : "{$totalDays}D";
    $splitSummary = !empty($cityNightPlan)
        ? implode(' + ', array_map(static function ($s) { return "{$s['nights']}N {$s['city']}"; }, $cityNightPlan))
        : "{$shortDurLabel} " . implode(' & ', array_slice($cityRoute, 0, 3));

    $routeFlow = ($pickup !== '' && $drop !== '' && strcasecmp($pickup, $drop) !== 0)
        ? " (arrival **{$pickup}** → departure **{$drop}**)"
        : "";

    $invNote = $matchedHCount > 0
        ? "Matched **{$matchedHCount} site hotel(s)**" . ($defaultHCount > 0 ? " and **{$defaultHCount} editable default(s)**" : "")
        : "No {$dest} hotels/fleet in site inventory yet — applied **editable " . v3ItinAiStarLabel($preferredStars) . " defaults** & **{$grounded['days'][0]['vehicle']}**";

    $summary = "Crafted **{$splitSummary}**{$routeFlow} — **{$curr}" . number_format($grounded['adult_per_person']) . "/adult** (**{$curr}" . number_format($grounded['total_price']) . "** total). {$invNote}. Want to upgrade to 4-star stays, switch to MAP meals, or edit any day on the right?";

    return [
        'markdown'  => $summary,
        'itinerary' => $grounded,
    ];
}

// -----------------------------------------------------------------------------
// GET ?action=images : Search site gallery/property photos & Pexels stock photos
// -----------------------------------------------------------------------------
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && (($reqData['action'] ?? '') === 'images')) {
    header("Content-Type: application/json; charset=utf-8");
    $query = trim((string) ($reqData['query'] ?? ''));
    $page = max(1, (int) ($reqData['page'] ?? 1));
    $siteImages = [];

    if ($connection && ($connection instanceof mysqli)) {
        $kwFilter = '';
        if ($query !== '') {
            $escQ = mysqli_real_escape_string($connection, strtolower($query));
            $kwFilter = " AND (LOWER(p.property_title) LIKE '%{$escQ}%' OR LOWER(p.property_city) LIKE '%{$escQ}%' OR LOWER(p.property_state) LIKE '%{$escQ}%')";
        }
        $pImgSql = "SELECT p.property_title, p.property_city, p.property_thumbnail
                    FROM {$tblPrefix}property p
                    WHERE p.property_site_id = {$siteId} AND p.property_status = 1 AND COALESCE(p.property_thumbnail, '') != '' {$kwFilter}
                    ORDER BY p.property_id DESC LIMIT 12";
        if ($r = v3ItinAiSafeQuery($connection, $pImgSql)) {
            while ($row = mysqli_fetch_assoc($r)) {
                $url = v3ItinAiResolveImageUrl($row['property_thumbnail']);
                if ($url !== '') {
                    $siteImages[] = [
                        'url'   => $url,
                        'thumb' => $url,
                        'label' => trim((string) $row['property_title']) . ($row['property_city'] ? ' (' . trim((string) $row['property_city']) . ')' : ''),
                        'source'=> 'site',
                    ];
                }
            }
        }
    }

    $stockImages = $query !== '' ? v3ItinAiFetchPexelsPhotos($query . ' travel', 12, $page) : [];
    if (empty($stockImages) && $query !== '') {
        $stockImages = v3ItinAiFetchPexelsPhotos($query, 12, $page);
    }

    echo json_encode([
        'status' => 'success',
        'data'   => [
            'site_images'  => $siteImages,
            'stock_images' => $stockImages,
        ],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit();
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
            'default_template'=> $siteCtx['default_template'],
            'counts'          => $siteCtx['counts'],
            'sample_cities'   => array_slice($siteCtx['cities'], 0, 14),
            'sample_vehicles' => array_slice(array_column($siteCtx['vehicles'], 'title'), 0, 6),
            'hotels'          => array_map(static function ($h) {
                return [
                    'id'        => $h['id'],
                    'title'     => $h['title'],
                    'city'      => $h['city'],
                    'state'     => $h['state'],
                    'type'      => $h['type'],
                    'thumbnail' => $h['thumbnail'],
                    'rooms'     => array_slice($h['rooms'], 0, 4),
                ];
            }, array_slice($siteCtx['hotels'], 0, 60)),
            'vehicles'        => array_slice($siteCtx['vehicles'], 0, 30),
            'packages'        => array_map(static function ($p) {
                return [
                    'id'              => $p['id'],
                    'title'           => $p['title'],
                    'theme'           => $p['theme'],
                    'template'        => $p['template'],
                    'duration_nights' => $p['duration_nights'],
                    'city'            => $p['city'],
                    'state'           => $p['state'],
                    'adult_rate'      => $p['adult_rate'],
                    'child_rate'      => $p['child_rate'],
                    'cover_image'     => $p['cover_image'],
                ];
            }, array_slice($siteCtx['packages'], 0, 20)),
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
    $compactHotels = array_map(static function ($h) {
        $r0 = $h['rooms'][0] ?? [];
        return [
            'id'   => $h['id'],
            't'    => $h['title'],
            'c'    => $h['city'],
            'type' => $h['type'],
            'rm'   => $r0['name'] ?? 'Deluxe Room',
            'cp'   => (int) ($r0['cp_rate'] ?? 0),
        ];
    }, array_slice($siteCtx['hotels'], 0, 15));

    $compactVehicles = array_map(static function ($v) {
        return [
            't'    => $v['title'],
            'type' => $v['type'],
            'seat' => $v['seating'],
        ];
    }, array_slice($siteCtx['vehicles'], 0, 8));

    $compactPackages = array_map(static function ($p) {
        return [
            'id'      => $p['id'],
            't'       => $p['title'],
            'n'       => $p['duration_nights'],
            'c'       => $p['city'],
            'rate'    => (int) $p['adult_rate'],
            'ch_rate' => (int) $p['child_rate'],
        ];
    }, array_slice($siteCtx['packages'], 0, 5));

    $siteContextCompact = [
        'site'     => $siteCtx['site_name'],
        'curr'     => $siteCtx['currency_symbol'],
        'lead'     => $siteCtx['lead'],
        'dest'     => $destHint,
        'theme'    => $themeHint,
        'hotels'   => $compactHotels,
        'fleet'    => $compactVehicles,
        'packages' => $compactPackages,
    ];
    if ($currentItin && !empty($currentItin['days'])) {
        $siteContextCompact['draft'] = [
            'title'            => $currentItin['title'] ?? '',
            'destination_city' => $currentItin['destination_city'] ?? '',
            'travel_theme'     => $currentItin['travel_theme'] ?? 'standard',
            'adults'           => $currentItin['adults'] ?? 2,
            'children'         => $currentItin['children'] ?? 0,
            'adult_per_person' => $currentItin['adult_per_person'] ?? 0,
            'total_price'      => $currentItin['total_price'] ?? 0,
            'days'             => array_map(static function ($d, $idx) {
                return [
                    'i'     => $idx,
                    'day'   => $d['day'] ?? '',
                    'city'  => $d['city'] ?? '',
                    'h_id'  => $d['hotel_id'] ?? 0,
                    'h'     => $d['hotel_title'] ?? '',
                    'veh'   => $d['vehicle'] ?? '',
                    'meal'  => $d['meal_plan'] ?? 'CP',
                ];
            }, $currentItin['days'], array_keys($currentItin['days'])),
        ];
    }

    $systemPrompt = <<<PROMPT
You are Aleya AI, a fast, token-efficient travel itinerary architect for "{$siteCtx['site_name']}".

GROUNDING RULES:
- Use matching hotels (`id`, `t`) and `rm` from `hotels` when a stay city matches; if none exists, set `hotel_id:0` and `hotel_title:""` (backend supplies editable defaults).
- Use `t` from `fleet` for `vehicle` if fleet is non-empty (else omit `vehicle` for pax default).
- Calibrate pricing in {$siteCtx['currency_symbol']} using `packages` rates & room rates. Respect `lead` unless overridden.

LOW-TOKEN OUTPUT FORMAT (STRICT):
1. Stream ONLY a concise 2-sentence summary (<=35 words) describing the plan and which site hotels/fleet were matched. Do NOT repeat day-by-day lists or pricing tables in prose.
2. Immediately output `<<<ITINERARY_JSON>>>` followed by ONE **minified single-line JSON** object (no spaces/newlines) and `<<<END_ITINERARY_JSON>>>`.
3. Keep `overview` to 1-2 sentences and each day's `overview` to **45-75 words**. Omit `inclusions`/`exclusions` unless user requests special inclusions; omit `infants`/`infant_per_person` if 0, `show_hotel` if 1, `meal_plan` if "CP".
4. If `draft` is present and user only wants targeted edits (e.g. upgrade hotels, change vehicle, shorten 1 day, add inclusion), you may return `{"patch":{"adult_per_person":...,"total_price":...,"days_patch":[{"index":0,"hotel_id":...,"hotel_title":"..."}]}}` with ONLY changed fields!

FULL JSON SCHEMA:
{"title":"str","destination_city":"str","pickup_location":"str","drop_location":"str","travel_theme":"standard|family|honeymoon|adventure|cultural|luxury|spiritual|wildlife|beach|budget","travel_date":"YYYY-MM-DD","adults":2,"children":0,"adult_per_person":15000,"child_per_person":0,"total_price":30000,"overview":"1-2 sentences","days":[{"day":"Day 1 - Title","city":"City or Tour End / Departure (No Stay)","overview":"45-75 words","hotel_id":0,"hotel_title":"str","hotel_stars":"3_star_hotel|4_star_hotel|5_star_hotel|heritage_hotel|resorts","room_type":"str","meal_plan":"CP","vehicle":"str","transfer_notes":"short note","show_hotel":1}]}
PROMPT;

    $messagesPayload = [
        ['role' => 'system', 'content' => $systemPrompt],
        ['role' => 'system', 'content' => 'DATA:' . json_encode($siteContextCompact, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)],
    ];

    foreach (array_slice($history, -4) as $turn) {
        if (!is_array($turn)) continue;
        $role = ($turn['role'] ?? '') === 'assistant' ? 'assistant' : 'user';
        $content = trim((string) ($turn['content'] ?? ''));
        if ($content !== '') {
            $messagesPayload[] = ['role' => $role, 'content' => mb_substr($content, 0, 500)];
        }
    }
    $messagesPayload[] = ['role' => 'user', 'content' => $prompt];

    $openAiBody = [
        'model'       => $chatGPTModel,
        'stream'      => true,
        'temperature' => 0.55,
        'max_tokens'  => 1800,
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
        if (is_array($parsedJson)) {
            if (isset($parsedJson['patch']) && is_array($parsedJson['patch']) && $currentItin) {
                $mergedRaw = v3ItinAiApplyPatch($currentItin, $parsedJson['patch']);
                $groundedItinerary = v3ItinAiGroundItineraryWithSiteData($mergedRaw, $siteCtx, $currentItin);
            } elseif (!empty($parsedJson['days'])) {
                $groundedItinerary = v3ItinAiGroundItineraryWithSiteData($parsedJson, $siteCtx, $currentItin);
            }
        }
    } else {
        // Check for fenced json fallback
        if (preg_match('/```json\s*(\{.*?\})\s*```/s', $fullAssistantRaw, $jm)) {
            $parsedJson = json_decode($jm[1], true);
            if (is_array($parsedJson)) {
                $assistantMarkdown = trim(str_replace($jm[0], '', $fullAssistantRaw));
                if (isset($parsedJson['patch']) && is_array($parsedJson['patch']) && $currentItin) {
                    $mergedRaw = v3ItinAiApplyPatch($currentItin, $parsedJson['patch']);
                    $groundedItinerary = v3ItinAiGroundItineraryWithSiteData($mergedRaw, $siteCtx, $currentItin);
                } elseif (!empty($parsedJson['days'])) {
                    $groundedItinerary = v3ItinAiGroundItineraryWithSiteData($parsedJson, $siteCtx, $currentItin);
                }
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
    ], $currentItin, $history);
    if ($assistantMarkdown === '') {
        $assistantMarkdown = $fallback['markdown'];
        if ($useStream) {
            $chunks = str_split($assistantMarkdown, 48);
            foreach ($chunks as $chunk) {
                $emitSse('delta', ['text' => $chunk]);
                usleep(10000);
            }
        }
    }
    $groundedItinerary = $fallback['itinerary'];
} else {
    $emitSse('status', [
        'stage'   => 'images',
        'message' => 'Attaching site & destination photography...',
    ]);
    $groundedItinerary = v3ItinAiAttachImages($groundedItinerary, $siteCtx);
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
