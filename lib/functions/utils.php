<?php
function getInitials($string)
{
    // Remove any special characters except letters, numbers and spaces
    $cleanString = preg_replace('/[^A-Za-z0-9\s]/', '', $string);

    // Split into words
    $words = preg_split('/\s+/', trim($cleanString));

    // Take first letter of each word
    $initials = '';
    foreach ($words as $word) {
        if ($word !== '') {
            $initials .= strtoupper($word[0]);
        }
    }

    return $initials;
}

function assetVersion($relativePath, $basePath = null)
{
    if ($basePath === null) {
        $basePath = defined('USER_PATH') ? USER_PATH . 'assets/' : ROOT . '/';
    }

    $filePath = rtrim((string) $basePath, '/') . '/' . ltrim((string) $relativePath, '/');

    if (is_file($filePath)) {
        $contentHash = @md5_file($filePath);
        if (is_string($contentHash) && $contentHash !== '') {
            return substr($contentHash, 0, 12);
        }

        return (string) (@filemtime($filePath) ?: time());
    }

    return '1';
}

function isEmailValid(string $email): bool
{
    $email = trim($email);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    [$local] = explode('@', strtolower($email), 2);

    // Reject plus addressing for login
    if (strpos($local, '+') !== false) {
        return false;
    }

    return true;
}

function getRootDomain($host)
{
    $host = preg_replace('#^https?://#', '', $host); // Remove http/https
    $host = explode(':', $host)[0];                  // Remove port if any
    $host = rtrim($host, '/');                       // Remove trailing slash

    $parts = explode('.', $host);
    $count = count($parts);

    if ($count >= 2) {
        return $parts[$count - 2] . '.' . $parts[$count - 1]; // last two parts
    } else {
        return $host;
    }
}

function getPastDuration($pastTimestamp)
{
    // Convert string datetime to timestamp if necessary
    if (!is_numeric($pastTimestamp)) {
        $pastTimestamp = strtotime($pastTimestamp);
        if ($pastTimestamp === false) {
            return "Invalid date";
        }
    }

    $diff = time() - $pastTimestamp;

    if ($diff < 0) {
        return "In the future";
    } elseif ($diff < 60) {
        return "just now";
    } elseif ($diff < 3600) {
        $minutes = floor($diff / 60);
        return $minutes . " minute" . ($minutes > 1 ? "s" : "") . " ago";
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return $hours . " hour" . ($hours > 1 ? "s" : "") . " ago";
    } else {
        $days = floor($diff / 86400);
        return $days . " day" . ($days > 1 ? "s" : "") . " ago";
    }
}

function truncateText($text, $maxLength = 300)
{
    // Remove any extra whitespace
    $text = trim($text);

    // If text is already short enough, return as is
    if (strlen($text) <= $maxLength) {
        return $text;
    }

    // Truncate text to maxLength
    $truncated = substr($text, 0, $maxLength);

    // Make sure not to cut off in the middle of a word
    // Find the last space within the truncated string
    $lastSpace = strrpos($truncated, ' ');
    if ($lastSpace !== false) {
        $truncated = substr($truncated, 0, $lastSpace);
    }

    // Add ellipsis to indicate truncation
    return $truncated . '...';
}

function clearAllCookies()
{
    $ssoFile = defined('MODULES') ? MODULES . 'sso.php' : dirname(__DIR__) . '/modules/sso.php';
    if (file_exists($ssoFile)) {
        require_once $ssoFile;
    }

    if (function_exists('iswClearAllAuthCookies')) {
        iswClearAllAuthCookies(true);
        return;
    }

    $isSecure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on');

    foreach ($_COOKIE as $name => $value) {
        if ($name === 'PHPSESSID') {
            continue;
        }
        // Clear cookie without specifying domain — applies to current host
        setcookie($name, '', [
            'expires'  => time() - 3600, // past date
            'path'     => '/',
            'secure'   => $isSecure,
            'httponly' => true,
            'samesite' => $isSecure ? 'None' : 'Lax',
        ]);

        // Also try clearing with root domain wildcard
        $serverName = preg_replace('/:\d+$/', '', (string) ($_SERVER['SERVER_NAME'] ?? ''));
        if ($serverName !== '' && $serverName !== 'localhost' && !filter_var($serverName, FILTER_VALIDATE_IP)) {
            setcookie($name, '', [
                'expires'  => time() - 3600,
                'path'     => '/',
                'domain'   => '.' . $serverName, // root + subdomains
                'secure'   => $isSecure,
                'httponly' => true,
                'samesite' => $isSecure ? 'None' : 'Lax',
            ]);
        }
    }
}

function safe_html($string)
{
    return htmlspecialchars((string)$string, ENT_QUOTES, 'UTF-8');
}
function get_object_from_constant(string $menu_name): array
{
    if (!defined($menu_name)) {
        return [];
    }
    $json = constant($menu_name);
    $decoded = json_decode($json, true);
    if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
        return [];
    }
    return $decoded;
}

function normalizeIndianMobile($input)
{
    // Remove everything except digits
    $num = preg_replace('/\D/', '', $input);

    // Remove leading country code patterns like +91, 91, 0091
    if (preg_match('/^(91|0091)/', $num)) {
        $num = preg_replace('/^(91|0091)/', '', $num);
    }

    // Remove leading zero if present (e.g., 09876543210)
    $num = ltrim($num, '0');

    // Now it should be exactly 10 digits starting with 6-9
    if (preg_match('/^[6-9]\d{9}$/', $num)) {
        return $num; // valid normalized Indian number
    }

    return false; // invalid number
}

function getLinkShortenerBaseUrl($connection)
{
    if (defined('SHORT_URL_DOMAIN') && !empty(SHORT_URL_DOMAIN)) {
        return rtrim(SHORT_URL_DOMAIN, '/');
    }

    static $cachedShortenerUrl = null;
    if ($cachedShortenerUrl !== null) {
        return $cachedShortenerUrl;
    }

    $tablePrefix = defined('TABLE_PREFIX') ? TABLE_PREFIX : 'isw_';
    $protocol = (defined('DEVELOPMENT_MODE') && DEVELOPMENT_MODE) ? 'http://' : 'https://';

    $checkQuery = "SELECT site_domain, site_url FROM {$tablePrefix}site 
                   INNER JOIN {$tablePrefix}app ON site_app_id = app_id 
                   WHERE (app_path = 'link_shortener' OR app_id = 12) AND site_status = 1 
                   ORDER BY site_id DESC LIMIT 1";

    if ($connection instanceof mysqli) {
        if ($res = mysqli_query($connection, $checkQuery)) {
            if ($row = mysqli_fetch_assoc($res)) {
                $domain = !empty($row['site_domain']) ? $row['site_domain'] : $row['site_url'];
                if (!preg_match('#^https?://#i', $domain)) {
                    $domain = $protocol . $domain;
                }
                $cachedShortenerUrl = rtrim($domain, '/');
                return $cachedShortenerUrl;
            }
        }
    }

    if (defined('SITE_URL') && !empty(SITE_URL)) {
        return rtrim(SITE_URL, '/');
    }

    return $protocol . 'dc.local';
}

function longToShortUrl($connection, $longUrl, $overrideBaseUrl = '')
{
    if (empty($longUrl) || !($connection instanceof mysqli)) {
        return '';
    }

    $trimmedUrl = trim((string)$longUrl);
    if ($trimmedUrl === '' || strlen($trimmedUrl) > 255) {
        return '';
    }

    $escapedUrl = mysqli_real_escape_string($connection, $trimmedUrl);
    $ownerId = defined('USER_ID') ? (int)USER_ID : 0;
    $siteId = defined('SITE_ID') ? (int)SITE_ID : 0;
    $tablePrefix = defined('TABLE_PREFIX') ? TABLE_PREFIX : 'isw_';

    try {
        // Check if an active short link already exists for this exact destination to reuse clean short links
        $checkSql = "SELECT redirection_id FROM {$tablePrefix}redirection 
                     WHERE redirection_to = '{$escapedUrl}' AND redirection_from = '#' AND redirection_status = 1 
                     ORDER BY redirection_id DESC LIMIT 1";
        $checkRes = mysqli_query($connection, $checkSql);
        if ($checkRes && mysqli_num_rows($checkRes) > 0) {
            $existing = mysqli_fetch_assoc($checkRes);
            $shortId = (int)$existing['redirection_id'];
        } else {
            $insertSql = "INSERT INTO {$tablePrefix}redirection(redirection_parent_id, redirection_from, redirection_to, redirection_http_status, redirection_owner_id, redirection_site_id, redirection_status, redirection_generated, redirection_update) 
                          VALUES(0, '#', '{$escapedUrl}', 301, {$ownerId}, {$siteId}, 1, NOW(), NOW())";
            if (mysqli_query($connection, $insertSql)) {
                $shortId = (int)mysqli_insert_id($connection);
            } else {
                return '';
            }
        }

        $baseUrl = ($overrideBaseUrl !== '') ? rtrim((string)$overrideBaseUrl, '/') : getLinkShortenerBaseUrl($connection);
        return $baseUrl . '/' . base64_encode((string)$shortId) . '/';
    } catch (\Throwable $e) {
        error_log('[longToShortUrl] Error: ' . $e->getMessage());
        return '';
    }
}

function shortToLongUrl($connection, $shortUrl)
{
    if (empty($shortUrl) || !($connection instanceof mysqli)) {
        return [];
    }

    $shortUrl = trim((string)$shortUrl, '/');
    if ($shortUrl === '') {
        return [];
    }

    $tablePrefix = defined('TABLE_PREFIX') ? TABLE_PREFIX : 'isw_';
    $escapedShort = mysqli_real_escape_string($connection, $shortUrl);
    $decodedId = base64_decode($shortUrl, true);
    $idCondition = ($decodedId !== false && is_numeric($decodedId)) ? "redirection_id = '" . (int)$decodedId . "'" : "0=1";

    $checkRedirectQuery = "SELECT redirection_id, redirection_to, redirection_http_status 
                           FROM {$tablePrefix}redirection 
                           WHERE ({$idCondition} OR redirection_from = '{$escapedShort}' OR redirection_from = '/{$escapedShort}') 
                             AND redirection_status = 1 
                           ORDER BY redirection_id DESC LIMIT 1";

    if ($checkUrl = mysqli_query($connection, $checkRedirectQuery)) {
        if (mysqli_num_rows($checkUrl) != 0) {
            return mysqli_fetch_assoc($checkUrl);
        }
    }
    return [];
}

function createLog($connection, $refId, $refType, $logType, $description, $internal = '', $siteId = null, $userId = null)
{
    if (!($connection instanceof mysqli)) {
        return false;
    }

    $siteId = (string) (($siteId !== null) ? $siteId : (defined('SITE_ID') ? SITE_ID : 0));
    $userId = (string) (($userId !== null) ? $userId : (defined('USER_ID') ? USER_ID : 0));
    $refId = (string) $refId;
    $refType = (string) $refType;
    $logType = (string) $logType;
    $description = (string) $description;
    $internal = (string) $internal;

    $insertLogSQL = "INSERT INTO " . TABLE_PREFIX . "log(log_site_id, log_user_id, log_ref_id, log_ref_type, log_type, log_description, log_internal) VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt = mysqli_prepare($connection, $insertLogSQL);

    if (!$stmt) {
        return false;
    }

    mysqli_stmt_bind_param($stmt, 'sssssss', $siteId, $userId, $refId, $refType, $logType, $description, $internal);
    $result = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    return $result;
}

if (!function_exists('generateInlineQrDataUri')) {
    /**
     * Generates a self-contained data URI (PNG via phpqrcode+GD, or SVG fallback)
     * so QR codes render offline and inside html2canvas/headless PDF exports without CORS failures.
     */
    function generateInlineQrDataUri(string $payload, int $size = 6, int $margin = 2): string
    {
        $payload = trim($payload);
        if ($payload === '') {
            return '';
        }

        if (!class_exists('QRcode')) {
            $qrLibPath = defined('QR_CODE') ? (QR_CODE . 'qrlib.php') : (dirname(__DIR__) . '/resource/qrcode/qrlib.php');
            if (file_exists($qrLibPath)) {
                $prevErr = error_reporting();
                error_reporting($prevErr & ~E_DEPRECATED & ~E_NOTICE & ~E_WARNING);
                try {
                    require_once $qrLibPath;
                } finally {
                    error_reporting($prevErr);
                }
            }
        }

        if (!class_exists('QRcode')) {
            return '';
        }

        $prevErr = error_reporting();
        error_reporting($prevErr & ~E_DEPRECATED & ~E_NOTICE & ~E_WARNING);
        try {
            if (function_exists('imagecreate') && function_exists('imagepng')) {
                ob_start();
                QRcode::png($payload, false, defined('QR_ECLEVEL_M') ? QR_ECLEVEL_M : 1, $size, $margin);
                $pngBytes = ob_get_clean();
                if (is_string($pngBytes) && strlen($pngBytes) > 24 && substr($pngBytes, 0, 8) === "\x89PNG\r\n\x1a\n") {
                    return 'data:image/png;base64,' . base64_encode($pngBytes);
                }
            }

            // Pure-PHP SVG fallback when GD is unavailable
            $grid = QRcode::text($payload, false, defined('QR_ECLEVEL_M') ? QR_ECLEVEL_M : 1);
            if (is_array($grid) && !empty($grid)) {
                $rows = count($grid);
                $cols = strlen((string)$grid[0]);
                $dim = $cols + ($margin * 2);
                $paths = '';
                for ($y = 0; $y < $rows; $y++) {
                    $line = (string)$grid[$y];
                    for ($x = 0; $x < $cols; $x++) {
                        if ($line[$x] === '1') {
                            $px = $x + $margin;
                            $py = $y + $margin;
                            $paths .= "M{$px},{$py}h1v1h-1z";
                        }
                    }
                }
                $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $dim . ' ' . $dim . '" shape-rendering="crispEdges">'
                    . '<rect width="' . $dim . '" height="' . $dim . '" fill="#ffffff"/>'
                    . '<path d="' . $paths . '" fill="#000000"/></svg>';
                return 'data:image/svg+xml;base64,' . base64_encode($svg);
            }
        } catch (\Throwable $e) {
            if (ob_get_level() > 0) {
                @ob_end_clean();
            }
            error_log('[generateInlineQrDataUri] Error: ' . $e->getMessage());
        } finally {
            error_reporting($prevErr);
        }

        return '';
    }
}

if (!function_exists('buildItineraryPdfFilename')) {
    /**
     * Builds a sanitized itinerary PDF filename: customer_first_name_destination_duration.pdf
     */
    function buildItineraryPdfFilename(string $firstName = '', string $destination = '', int $nights = 0, int $days = 0): string
    {
        $cleanPart = static function (string $val, string $fallback): string {
            $val = trim((string)preg_replace('/\s+/', ' ', $val));
            $val = (string)preg_replace('/[^a-zA-Z0-9_-]+/', '_', str_replace('&', 'and', $val));
            $val = trim((string)preg_replace('/_+/', '_', $val), '_');
            return $val !== '' ? $val : $fallback;
        };

        $rawFirst = trim((string)preg_replace('/\s+/', ' ', $firstName));
        if ($rawFirst !== '') {
            $rawFirst = explode(' ', $rawFirst)[0];
        }
        $safeFirst = $cleanPart($rawFirst, 'Customer');

        $destPrimary = trim((string)explode(',', $destination)[0]);
        $destLower = strtolower($destPrimary);
        if ($destPrimary === '' || in_array($destLower, ['destination', 'tour destination', 'estate destination'], true)) {
            $destPrimary = 'Tour';
        }
        $safeDest = $cleanPart($destPrimary, 'Tour');

        $days = max(0, $days);
        $nights = max(0, $nights);
        if ($nights <= 0 && $days > 1) {
            $nights = $days - 1;
        }
        if ($days <= 0 && $nights > 0) {
            $days = $nights + 1;
        }
        $durPart = $nights > 0 ? "{$nights}N{$days}D" : ($days > 0 ? "{$days}D" : 'Package');

        return "{$safeFirst}_{$safeDest}_{$durPart}.pdf";
    }
}
