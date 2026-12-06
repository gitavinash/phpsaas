<?php

/**
 * Shared Bootstrap & Helpers for V3 Events REST APIs
 * Path: /api/v3/events/_common.php
 */

if (!isset($connection)) {
    $docRoot = !empty($_SERVER['DOCUMENT_ROOT']) ? $_SERVER['DOCUMENT_ROOT'] : dirname(__DIR__, 3);
    if (file_exists($docRoot . '/lib/configuration/index.php')) {
        require_once $docRoot . '/lib/configuration/index.php';
    }
}

if (!defined('LOGIN_CHECK')) {
    $docRoot = !empty($_SERVER['DOCUMENT_ROOT']) ? $_SERVER['DOCUMENT_ROOT'] : dirname(__DIR__, 3);
    define('LOGIN_CHECK', $docRoot . '/lib/session/index.php');
}
if (file_exists(LOGIN_CHECK)) {
    require_once LOGIN_CHECK;
}

if (!function_exists('evJsonResponse')) {
    function evJsonResponse($payload, $httpCode = 200)
    {
        http_response_code($httpCode);
        echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit();
    }
}

if (!function_exists('evGetContext')) {
    function evGetContext($connection)
    {
        $tblPrefix = defined('TABLE_PREFIX') ? TABLE_PREFIX : 'isw_';
        $siteId    = defined('SITE_ID') ? (int) SITE_ID : (int) ($_SESSION['site_id'] ?? 0);
        $userId    = defined('USER_ID') ? (int) USER_ID : (int) ($_SESSION['user_id'] ?? 0);

        global $site_access_type;
        $role = strtolower(trim(isset($site_access_type) ? (string)$site_access_type : (defined('USER_TYPE') ? (string)USER_TYPE : 'administrator')));

        if ($siteId <= 0 && !empty($_SERVER['HTTP_HOST']) && $connection) {
            $host = mysqli_real_escape_string($connection, strtolower(trim((string)$_SERVER['HTTP_HOST'])));
            $res = mysqli_query($connection, "SELECT site_id FROM {$tblPrefix}site WHERE LOWER(site_domain) = '{$host}' OR LOWER(site_url) = '{$host}' LIMIT 1");
            if ($res && ($row = mysqli_fetch_assoc($res))) {
                $siteId = (int) $row['site_id'];
            }
        }

        return [
            'tblPrefix'  => $tblPrefix,
            'siteId'     => $siteId,
            'userId'     => $userId,
            'role'       => $role,
            'isDm'       => ($role === 'digital_marketing'),
            'siteDomain' => defined('SITE_URL') ? rtrim(SITE_URL, '/') : ('http://' . ($_SERVER['HTTP_HOST'] ?? 'localhost')),
        ];
    }
}

if (!function_exists('evGetRequestInput')) {
    function evGetRequestInput()
    {
        $input = $_POST;
        $raw = file_get_contents('php://input');
        if ($raw !== false && trim($raw) !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $input = array_merge($decoded, $input);
            }
        }
        return array_merge($_GET, $input);
    }
}

if (!function_exists('evDecodeId')) {
    function evDecodeId($raw)
    {
        if ($raw === null || $raw === '') {
            return 0;
        }
        $rawStr = trim((string)$raw);
        if (ctype_digit($rawStr)) {
            return (int)$rawStr;
        }
        $decoded = base64_decode($rawStr, true);
        if ($decoded !== false && ctype_digit(trim($decoded))) {
            return (int)trim($decoded);
        }
        return 0;
    }
}

if (!function_exists('evSlugify')) {
    function evSlugify($text)
    {
        $slug = strtolower(trim((string)$text));
        $slug = preg_replace('/[^a-z0-9]+/i', '-', $slug);
        $slug = trim((string)$slug, '-');
        return $slug !== '' ? $slug : ('event-' . time());
    }
}

if (!function_exists('evMaskEmail')) {
    function evMaskEmail($email)
    {
        $email = trim((string)$email);
        if ($email === '' || strpos($email, '@') === false) {
            return '***';
        }
        list($local, $domain) = explode('@', $email, 2);
        $prefix = substr($local, 0, min(2, strlen($local)));
        return $prefix . '***@' . $domain;
    }
}

if (!function_exists('evMaskPhone')) {
    function evMaskPhone($phone)
    {
        $phone = preg_replace('/\s+/', '', (string)$phone);
        if (strlen($phone) <= 4) {
            return '****';
        }
        return str_repeat('*', max(4, strlen($phone) - 4)) . substr($phone, -4);
    }
}

if (!function_exists('evParseDateRange')) {
    function evParseDateRange($daterange, $period = '30d')
    {
        $t1 = null;
        $t2 = null;

        if (!empty($daterange) && $daterange !== 'null') {
            $parts = explode(' - ', trim((string)$daterange));
            if (count($parts) === 2) {
                $ts1 = strtotime(trim($parts[0]));
                $ts2 = strtotime(trim($parts[1]));
                if ($ts1 !== false && $ts2 !== false) {
                    $t1 = date('Y-m-d 00:00:00', $ts1);
                    $t2 = date('Y-m-d 23:59:59', $ts2);
                }
            }
        }

        if ($t1 === null || $t2 === null) {
            $period = strtolower(trim((string)$period));
            switch ($period) {
                case 'all':
                    $t1 = '2020-01-01 00:00:00';
                    $t2 = date('Y-m-d 23:59:59', strtotime('+1 year'));
                    break;
                case '7d':
                    $t1 = date('Y-m-d 00:00:00', strtotime('-6 days'));
                    $t2 = date('Y-m-d 23:59:59');
                    break;
                case '90d':
                    $t1 = date('Y-m-d 00:00:00', strtotime('-89 days'));
                    $t2 = date('Y-m-d 23:59:59');
                    break;
                case 'this_month':
                    $t1 = date('Y-m-01 00:00:00');
                    $t2 = date('Y-m-d 23:59:59');
                    break;
                default:
                    $t1 = date('Y-m-d 00:00:00', strtotime('-29 days'));
                    $t2 = date('Y-m-d 23:59:59');
                    break;
            }
        }

        return ['from' => $t1, 'to' => $t2];
    }
}

if (!function_exists('evUploadEventImage')) {
    function evUploadEventImage($fileField, $siteId)
    {
        if (empty($_FILES[$fileField]) || ($_FILES[$fileField]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return '';
        }

        $tmpName = $_FILES[$fileField]['tmp_name'];
        $origName = $_FILES[$fileField]['name'] ?? '';
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
        if (!in_array($ext, $allowed, true)) {
            return '';
        }

        $imgInfo = @getimagesize($tmpName);
        if ($imgInfo === false) {
            return '';
        }

        $rootDir = defined('ROOT') ? ROOT : dirname(__DIR__, 3);
        $relDir = '/upload/' . (int)$siteId . '/events/' . date('Y/m');
        $absDir = $rootDir . $relDir;
        if (!is_dir($absDir)) {
            @mkdir($absDir, 0755, true);
        }

        $fileName = 'evt_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        if (@move_uploaded_file($tmpName, $absDir . '/' . $fileName)) {
            return $relDir . '/' . $fileName;
        }
        return '';
    }
}

if (!function_exists('evUploadMultipleImages')) {
    function evUploadMultipleImages($fileField, $siteId)
    {
        $paths = [];
        if (empty($_FILES[$fileField]) || !is_array($_FILES[$fileField]['name'] ?? null)) {
            return $paths;
        }

        $rootDir = defined('ROOT') ? ROOT : dirname(__DIR__, 3);
        $relDir = '/upload/' . (int)$siteId . '/events/' . date('Y/m');
        $absDir = $rootDir . $relDir;
        if (!is_dir($absDir)) {
            @mkdir($absDir, 0755, true);
        }

        $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
        $count = count($_FILES[$fileField]['name']);
        for ($i = 0; $i < $count; $i++) {
            if (($_FILES[$fileField]['error'][$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                continue;
            }
            $tmpName  = $_FILES[$fileField]['tmp_name'][$i];
            $origName = $_FILES[$fileField]['name'][$i] ?? '';
            $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed, true) || @getimagesize($tmpName) === false) {
                continue;
            }
            $fileName = 'evt_gal_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            if (@move_uploaded_file($tmpName, $absDir . '/' . $fileName)) {
                $paths[] = $relDir . '/' . $fileName;
            }
        }
        return $paths;
    }
}
