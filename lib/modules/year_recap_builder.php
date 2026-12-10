<?php

/**
 * Shared Year Recap ("Web Story") Data Builder & HMAC Token Helpers
 * Module: lib/modules/year_recap_builder.php
 */

if (!function_exists('yrTableExists')) {
    function yrTableExists($conn, string $tableName): bool
    {
        static $cache = [];
        if (isset($cache[$tableName])) {
            return $cache[$tableName];
        }
        $safe = mysqli_real_escape_string($conn, $tableName);
        $res = @mysqli_query($conn, "SHOW TABLES LIKE '{$safe}'");
        $exists = ($res && mysqli_num_rows($res) > 0);
        $cache[$tableName] = $exists;
        return $exists;
    }
}

if (!function_exists('yrFormatIndianNumber')) {
    function yrFormatIndianNumber(float $num): string
    {
        $rounded = round($num);
        $neg = $rounded < 0;
        $str = (string) abs($rounded);
        if (strlen($str) <= 3) {
            return ($neg ? '-' : '') . $str;
        }
        $lastThree = substr($str, -3);
        $rest = substr($str, 0, -3);
        $formatted = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest) . ',' . $lastThree;
        return ($neg ? '-' : '') . $formatted;
    }
}

if (!function_exists('yrFormatCompactCurrency')) {
    function yrFormatCompactCurrency(float $num): string
    {
        $abs = abs($num);
        $prefix = $num < 0 ? '-₹' : '₹';
        if ($abs >= 10000000) {
            return $prefix . rtrim(rtrim(number_format($abs / 10000000, 2), '0'), '.') . 'Cr';
        }
        if ($abs >= 100000) {
            return $prefix . rtrim(rtrim(number_format($abs / 100000, 2), '0'), '.') . 'L';
        }
        if ($abs >= 1000) {
            return $prefix . rtrim(rtrim(number_format($abs / 1000, 1), '0'), '.') . 'K';
        }
        return $prefix . yrFormatIndianNumber($abs);
    }
}

if (!function_exists('yrFormatDuration')) {
    function yrFormatDuration(int $minutes): string
    {
        if ($minutes <= 0) {
            return 'N/A';
        }
        if ($minutes < 60) {
            return $minutes . 'm';
        }
        $hours = intdiv($minutes, 60);
        $remMins = $minutes % 60;
        if ($hours < 24) {
            return $remMins > 0 ? "{$hours}h {$remMins}m" : "{$hours}h";
        }
        $days = intdiv($hours, 24);
        $remHours = $hours % 24;
        return $remHours > 0 ? "{$days}d {$remHours}h" : "{$days}d";
    }
}

if (!function_exists('yrCalcGrowth')) {
    function yrCalcGrowth(float $curr, float $prev): ?float
    {
        if ($prev <= 0) {
            return null;
        }
        return round((($curr - $prev) / $prev) * 100, 1);
    }
}

if (!function_exists('yrCleanSource')) {
    function yrCleanSource(?string $src): string
    {
        if ($src === null || trim($src) === '') {
            return 'Direct';
        }
        $cleaned = trim($src);
        $cleaned = preg_replace('#^https?://#i', '', $cleaned);
        $cleaned = preg_replace('#^www\.#i', '', $cleaned);
        $cleaned = explode('/', $cleaned)[0];
        $cleaned = rtrim($cleaned, '/');
        if ($cleaned === '') {
            return 'Direct';
        }
        $low = strtolower($cleaned);
        if (strpos($low, 'facebook') !== false || $low === 'fb' || strpos($low, 'meta') !== false) {
            return 'Facebook / Meta';
        }
        if (strpos($low, 'instagram') !== false || $low === 'ig') {
            return 'Instagram';
        }
        if (strpos($low, 'google') !== false) {
            return 'Google';
        }
        if (strpos($low, 'whatsapp') !== false || $low === 'wa') {
            return 'WhatsApp';
        }
        return ucfirst($cleaned);
    }
}

if (!function_exists('yrComputePeakAndWeekday')) {
    function yrComputePeakAndWeekday(array $monthly, array $weekdayMap, array $monthFull): array
    {
        $maxVal = 0;
        $maxIdx = 0;
        $sum = array_sum($monthly);
        foreach ($monthly as $idx => $val) {
            if ($val > $maxVal) {
                $maxVal = $val;
                $maxIdx = $idx;
            }
        }
        $bestDay = 'N/A';
        $bestDayCount = 0;
        foreach ($weekdayMap as $day => $cnt) {
            if ($cnt > $bestDayCount) {
                $bestDayCount = $cnt;
                $bestDay = $day;
            }
        }
        return [
            'peak_month_index' => $maxVal > 0 ? $maxIdx : null,
            'peak_month_name'  => $maxVal > 0 ? $monthFull[$maxIdx] : 'N/A',
            'peak_month_count' => $maxVal,
            'peak_month_share' => ($sum > 0 && $maxVal > 0) ? round(($maxVal / $sum) * 100, 1) : 0,
            'best_weekday'     => $bestDay,
            'best_weekday_cnt' => $bestDayCount,
        ];
    }
}



if (!function_exists('yrStorySigningSecret')) {
    function yrStorySigningSecret(): string
    {
        $parts = [];
        if (defined('EMAIL_VERIFY_SECRET') && EMAIL_VERIFY_SECRET !== '') {
            $parts[] = (string) EMAIL_VERIFY_SECRET;
        }
        if (defined('ENCRYPTION_AUTH_KEY') && ENCRYPTION_AUTH_KEY !== '') {
            $parts[] = (string) ENCRYPTION_AUTH_KEY;
        }
        if (empty($parts)) {
            $parts[] = 'isw_yr_recap_fallback_key_' . (defined('SITE_ID') ? (string) SITE_ID : '0');
        }
        return hash('sha256', implode('|', $parts) . '|yr_story_v1');
    }
}

if (!function_exists('yrBase64UrlEncode')) {
    function yrBase64UrlEncode(string $raw): string
    {
        return rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
    }
}

if (!function_exists('yrBase64UrlDecode')) {
    function yrBase64UrlDecode(string $encoded): ?string
    {
        $b64 = strtr($encoded, '-_', '+/');
        $pad = strlen($b64) % 4;
        if ($pad > 0) {
            $b64 .= str_repeat('=', 4 - $pad);
        }
        $decoded = base64_decode($b64, true);
        return $decoded === false ? null : $decoded;
    }
}

if (!function_exists('yrSignStoryToken')) {
    function yrSignStoryToken(int $siteId, int $year, int $userId = 0, string $role = 'administrator'): string
    {
        $payload = json_encode([
            'sid'  => $siteId,
            'yr'   => $year,
            'uid'  => $userId,
            'role' => $role,
        ], JSON_UNESCAPED_SLASHES);
        $payloadB64 = yrBase64UrlEncode((string) $payload);
        $sigRaw = hash_hmac('sha256', $payloadB64, yrStorySigningSecret(), true);
        $sigB64 = yrBase64UrlEncode(substr($sigRaw, 0, 16));
        return $payloadB64 . '.' . $sigB64;
    }
}

if (!function_exists('yrVerifyStoryToken')) {
    function yrVerifyStoryToken(string $token): ?array
    {
        $token = trim($token);
        if ($token === '' || strpos($token, '.') === false) {
            return null;
        }
        $parts = explode('.', $token, 2);
        if (count($parts) !== 2 || $parts[0] === '' || $parts[1] === '') {
            return null;
        }
        $expectedRaw = hash_hmac('sha256', $parts[0], yrStorySigningSecret(), true);
        $expectedB64 = yrBase64UrlEncode(substr($expectedRaw, 0, 16));
        if (!hash_equals($expectedB64, $parts[1])) {
            return null;
        }
        $json = yrBase64UrlDecode($parts[0]);
        if ($json === null) {
            return null;
        }
        $data = json_decode($json, true);
        if (!is_array($data) || empty($data['sid']) || empty($data['yr'])) {
            return null;
        }
        return [
            'site_id' => (int) $data['sid'],
            'year'    => (int) $data['yr'],
            'user_id' => isset($data['uid']) ? (int) $data['uid'] : 0,
            'role'    => isset($data['role']) ? strtolower(trim((string) $data['role'])) : 'customer',
        ];
    }
}


if (!function_exists('yrBuildRecapPayload')) {
    function yrBuildRecapPayload(
        $connection,
        string $tblPrefix,
        int $siteId,
        int $userId,
        string $accessType,
        int $requestedYear,
        bool $isPublicView = false,
        string $originOverride = ''
    ): array {
        $currentYear = (int) date('Y');
        if ($requestedYear < 2020 || $requestedYear > $currentYear) {
            $requestedYear = $currentYear;
        }
        $prevYear      = $requestedYear - 1;
        $yearStart     = sprintf('%04d-01-01 00:00:00', $requestedYear);
        $yearEnd       = sprintf('%04d-12-31 23:59:59', $requestedYear);
        $prevYearStart = sprintf('%04d-01-01 00:00:00', $prevYear);
        $prevYearEnd   = sprintf('%04d-12-31 23:59:59', $prevYear);

    // Role flags & permissions
    $isAdmin              = !$isPublicView && in_array($accessType, ['administrator', 'admin', 'superadmin'], true);
    $isOperations         = !$isPublicView && in_array($accessType, ['operations', 'operator'], true);
    $canViewMoney         = !$isPublicView && ($isAdmin || $isOperations);
    $isDigitalMarketing   = ($accessType === 'digital_marketing');
    $isEmployeeRecap      = !$canViewMoney;
    $isPersonalAgentScope = $isEmployeeRecap && !$isDigitalMarketing && ($userId > 0);
    $isAgent              = $isPersonalAgentScope;
    $canViewRevenue       = $canViewMoney;

    $employeeName = '';
    $employeeJoinedRaw = null;
    if ($isPersonalAgentScope) {
        $empSql = "SELECT COALESCE(
                              NULLIF(TRIM(p.profile_display_name), ''),
                              NULLIF(TRIM(CONCAT(COALESCE(p.profile_first_name, ''), ' ', COALESCE(p.profile_last_name, ''))), ''),
                              NULLIF(TRIM(u.user_username), '')
                          ) AS emp_name,
                          u.user_reg_time AS emp_joined
                   FROM `{$tblPrefix}user` u
                   LEFT JOIN `{$tblPrefix}profile` p ON p.profile_user_id = u.user_id
                   WHERE u.user_id = {$userId}
                   LIMIT 1";
        if ($resEmp = @mysqli_query($connection, $empSql)) {
            if ($rowEmp = mysqli_fetch_assoc($resEmp)) {
                if (!empty($rowEmp['emp_name'])) {
                    $employeeName = html_entity_decode((string) $rowEmp['emp_name'], ENT_QUOTES, 'UTF-8');
                }
                if (!empty($rowEmp['emp_joined']) && substr((string) $rowEmp['emp_joined'], 0, 4) !== '0000') {
                    $employeeJoinedRaw = (string) $rowEmp['emp_joined'];
                }
            }
        }
        if ($employeeName === '' && defined('PROFILE_DISPLAY_NAME') && trim((string) PROFILE_DISPLAY_NAME) !== '') {
            $employeeName = html_entity_decode(trim((string) PROFILE_DISPLAY_NAME), ENT_QUOTES, 'UTF-8');
        }
    }

    // Resolve site & app metadata cleanly
    $siteName      = defined('SITE_NAME') ? (string) SITE_NAME : 'Workspace';
    $appPath       = defined('SITE_APP') ? strtolower(trim((string) SITE_APP)) : 'aleya';
    $appTitle      = defined('SITE_APP_NAME') ? (string) SITE_APP_NAME : ucwords(str_replace('_', ' ', $appPath));
    $sitePublicUrl = defined('SITE_URL') ? trim((string) SITE_URL) : '';
    $siteIconPath  = '';
    $siteLogoPath  = '';
    $appIntroDb    = '';

    $siteMetaSql = "SELECT s.site_name, s.site_url, s.site_domain, s.site_icon, s.site_logo, a.app_path, a.app_title, a.app_description,
                           u.user_reg_time,
                           MIN(CASE WHEN si.site_installation_status = 1 THEN si.site_installation_activation_time ELSE NULL END) AS installed_at
                    FROM `{$tblPrefix}site` s
                    LEFT JOIN `{$tblPrefix}app` a ON s.site_app_id = a.app_id
                    LEFT JOIN `{$tblPrefix}user` u ON s.site_owner_id = u.user_id
                    LEFT JOIN `{$tblPrefix}site_installation` si ON si.site_installation_site_id = s.site_id
                    WHERE s.site_id = {$siteId}
                    GROUP BY s.site_id, s.site_name, s.site_url, s.site_domain, s.site_icon, s.site_logo, a.app_path, a.app_title, a.app_description, u.user_reg_time
                    LIMIT 1";
    $joinedRaw = null;
    if ($resMeta = @mysqli_query($connection, $siteMetaSql)) {
        if ($rowMeta = mysqli_fetch_assoc($resMeta)) {
            if (!empty($rowMeta['site_name'])) {
                $siteName = html_entity_decode((string) $rowMeta['site_name'], ENT_QUOTES, 'UTF-8');
            }
            if (!empty($rowMeta['site_url'])) {
                $sitePublicUrl = trim((string) $rowMeta['site_url']);
            } elseif (!empty($rowMeta['site_domain'])) {
                $sitePublicUrl = 'https://' . ltrim(trim((string) $rowMeta['site_domain']), '/');
            }
            if (!empty($rowMeta['site_icon'])) {
                $siteIconPath = trim((string) $rowMeta['site_icon']);
            }
            if (!empty($rowMeta['site_logo'])) {
                $siteLogoPath = trim((string) $rowMeta['site_logo']);
            }
            if (!empty($rowMeta['app_path'])) {
                $appPath = strtolower(trim((string) $rowMeta['app_path']));
            }
            if (!empty($rowMeta['app_title'])) {
                $appTitle = html_entity_decode((string) $rowMeta['app_title'], ENT_QUOTES, 'UTF-8');
            }
            if (!empty($rowMeta['app_description'])) {
                $appIntroDb = trim(strip_tags(html_entity_decode((string) $rowMeta['app_description'], ENT_QUOTES, 'UTF-8')));
            }
            if (!empty($rowMeta['installed_at']) && substr((string) $rowMeta['installed_at'], 0, 4) !== '0000') {
                $joinedRaw = (string) $rowMeta['installed_at'];
            } elseif (!empty($rowMeta['user_reg_time']) && substr((string) $rowMeta['user_reg_time'], 0, 4) !== '0000') {
                $joinedRaw = (string) $rowMeta['user_reg_time'];
            }
        }
    }

    $rawSiteIcon = $siteIconPath !== '' ? $siteIconPath : $siteLogoPath;
    $siteIconUrl = '';
    if ($rawSiteIcon !== '') {
        $siteIconUrl = preg_match('#^https?://#i', $rawSiteIcon)
            ? $rawSiteIcon
            : ('/' . ltrim($rawSiteIcon, '/'));
    } elseif (defined('SITE_ICON') && trim((string) SITE_ICON) !== '') {
        $siteIconUrl = trim((string) SITE_ICON);
    } elseif (defined('SITE_APP_IMAGE') && trim((string) SITE_APP_IMAGE) !== '') {
        $siteIconUrl = trim((string) SITE_APP_IMAGE);
    }

    if ($sitePublicUrl !== '' && !preg_match('#^https?://#i', $sitePublicUrl)) {
        $sitePublicUrl = 'https://' . ltrim($sitePublicUrl, '/');
    }
    if ($sitePublicUrl !== '' && !filter_var($sitePublicUrl, FILTER_VALIDATE_URL)) {
        $sitePublicUrl = '';
    }

    if ($isPersonalAgentScope && $employeeJoinedRaw !== null) {
        $joinedRaw = $employeeJoinedRaw;
    }

    $clientInfo = [
        'joined_at'     => null,
        'joined_label'  => 'N/A',
        'joined_short'  => 'N/A',
        'tenure_days'   => 0,
        'tenure_label'  => '',
        'tenure_badge'  => '',
    ];
    if ($joinedRaw !== null) {
        $joinTs = strtotime($joinedRaw);
        if ($joinTs && $joinTs > 0) {
            $daysSince = max(1, (int) floor((time() - $joinTs) / 86400));
            if ($daysSince >= 365) {
                $yrs = round($daysSince / 365, 1);
                $tenureLabel = $yrs . ' ' . ($yrs == 1.0 ? 'yr' : 'yrs');
            } elseif ($daysSince >= 45) {
                $mos = (int) round($daysSince / 30);
                $tenureLabel = $mos . ' ' . ($mos === 1 ? 'mo' : 'mos');
            } else {
                $tenureLabel = $daysSince . ' ' . ($daysSince === 1 ? 'day' : 'days');
            }
            $joinedShort = date('M Y', $joinTs);
            $clientInfo = [
                'joined_at'    => date('Y-m-d', $joinTs),
                'joined_label' => date('M j, Y', $joinTs),
                'joined_short' => $joinedShort,
                'tenure_days'  => $daysSince,
                'tenure_label' => $tenureLabel,
                'tenure_badge' => ($isPersonalAgentScope ? '🎂 With Team since ' : '🎂 Joined ') . "{$joinedShort} • {$tenureLabel}",
            ];
        }
    }

    $monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    $monthFull  = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];


    // -------------------------------------------------------------------------
    // 1. ENQUIRIES & CRM PIPELINE (Scoped by site_id, plus agent filter if agent)
    // -------------------------------------------------------------------------
    $enqMetrics = [
        'total'             => 0,
        'prev_total'        => 0,
        'yoy_pct'           => null,
        'confirmed'         => 0,
        'active_pipeline'   => 0,
        'cancelled_lost'    => 0,
        'conversion_rate'   => 0.0,
        'monthly'           => array_fill(0, 12, 0),
        'peak_month_name'   => 'N/A',
        'peak_month_count'  => 0,
        'peak_month_share'  => 0,
        'best_weekday'      => 'N/A',
        'best_weekday_cnt'  => 0,
        'sources'           => [],
        'avg_response_mins' => 0,
        'fast_response_pct' => 0.0,
        'contacted_count'   => 0,
        'notes_count'       => 0,
        'tasks_total'       => 0,
        'tasks_completed'   => 0,
        'task_rate_pct'     => 0.0,
        'avg_touches'       => 0.0,
        'quotes_count'      => 0,
        'quotes_leads'      => 0,
        'quotes_value'      => 0.0,
        'quotes_avg'        => 0.0,
        'quotes_max'        => 0.0,
    ];

    $enqAgentFilter = ($isAgent && $userId > 0) ? " AND enquiry_agent = {$userId}" : "";

    if (yrTableExists($connection, $tblPrefix . 'enquiry')) {
        $sqlEnqSummary = "SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN enquiry_status IN (1, 8, 10, 11, 12, 13, 14, 15) THEN 1 ELSE 0 END) AS confirmed,
                SUM(CASE WHEN enquiry_status IN (0, 2, 3, 6, 7, 9) THEN 1 ELSE 0 END) AS active_pipeline,
                SUM(CASE WHEN enquiry_status IN (4, 16, 17, 18) THEN 1 ELSE 0 END) AS cancelled_lost
            FROM `{$tblPrefix}enquiry`
            WHERE enquiry_site_id = {$siteId}{$enqAgentFilter}
              AND enquiry_time BETWEEN '{$yearStart}' AND '{$yearEnd}'";
        if ($res = @mysqli_query($connection, $sqlEnqSummary)) {
            if ($row = mysqli_fetch_assoc($res)) {
                $enqMetrics['total']           = (int) ($row['total'] ?? 0);
                $enqMetrics['confirmed']       = (int) ($row['confirmed'] ?? 0);
                $enqMetrics['active_pipeline'] = (int) ($row['active_pipeline'] ?? 0);
                $enqMetrics['cancelled_lost']  = (int) ($row['cancelled_lost'] ?? 0);
                if ($enqMetrics['total'] > 0) {
                    $enqMetrics['conversion_rate'] = round(($enqMetrics['confirmed'] / $enqMetrics['total']) * 100, 1);
                }
            }
        }

        $sqlEnqPrev = "SELECT COUNT(*) AS cnt FROM `{$tblPrefix}enquiry`
                       WHERE enquiry_site_id = {$siteId}{$enqAgentFilter}
                         AND enquiry_time BETWEEN '{$prevYearStart}' AND '{$prevYearEnd}'";
        if ($resPrev = @mysqli_query($connection, $sqlEnqPrev)) {
            if ($rowPrev = mysqli_fetch_assoc($resPrev)) {
                $enqMetrics['prev_total'] = (int) ($rowPrev['cnt'] ?? 0);
                $enqMetrics['yoy_pct']    = yrCalcGrowth($enqMetrics['total'], $enqMetrics['prev_total']);
            }
        }

        // Monthly series
        $sqlEnqMonthly = "SELECT MONTH(enquiry_time) AS m, COUNT(*) AS cnt
                          FROM `{$tblPrefix}enquiry`
                          WHERE enquiry_site_id = {$siteId}{$enqAgentFilter}
                            AND enquiry_time BETWEEN '{$yearStart}' AND '{$yearEnd}'
                          GROUP BY MONTH(enquiry_time)";
        if ($resM = @mysqli_query($connection, $sqlEnqMonthly)) {
            while ($rowM = mysqli_fetch_assoc($resM)) {
                $mIdx = (int) $rowM['m'] - 1;
                if ($mIdx >= 0 && $mIdx < 12) {
                    $enqMetrics['monthly'][$mIdx] = (int) $rowM['cnt'];
                }
            }
        }

        // Weekday distribution
        $weekdayMap = [];
        $sqlEnqDay = "SELECT DAYNAME(enquiry_time) AS dname, COUNT(*) AS cnt
                      FROM `{$tblPrefix}enquiry`
                      WHERE enquiry_site_id = {$siteId}{$enqAgentFilter}
                        AND enquiry_time BETWEEN '{$yearStart}' AND '{$yearEnd}'
                      GROUP BY DAYNAME(enquiry_time)";
        if ($resD = @mysqli_query($connection, $sqlEnqDay)) {
            while ($rowD = mysqli_fetch_assoc($resD)) {
                if (!empty($rowD['dname'])) {
                    $weekdayMap[$rowD['dname']] = (int) $rowD['cnt'];
                }
            }
        }
        $peakEnq = yrComputePeakAndWeekday($enqMetrics['monthly'], $weekdayMap, $monthFull);
        $enqMetrics['peak_month_name']  = $peakEnq['peak_month_name'];
        $enqMetrics['peak_month_count'] = $peakEnq['peak_month_count'];
        $enqMetrics['peak_month_share'] = $peakEnq['peak_month_share'];
        $enqMetrics['best_weekday']     = $peakEnq['best_weekday'];
        $enqMetrics['best_weekday_cnt'] = $peakEnq['best_weekday_cnt'];

        // Top acquisition sources
        $sourceTotals = [];
        $sqlSrc = "SELECT enquiry_source, COUNT(*) AS cnt
                   FROM `{$tblPrefix}enquiry`
                   WHERE enquiry_site_id = {$siteId}{$enqAgentFilter}
                     AND enquiry_time BETWEEN '{$yearStart}' AND '{$yearEnd}'
                   GROUP BY enquiry_source";
        if ($resSrc = @mysqli_query($connection, $sqlSrc)) {
            while ($rowSrc = mysqli_fetch_assoc($resSrc)) {
                $label = yrCleanSource($rowSrc['enquiry_source'] ?? '');
                $sourceTotals[$label] = ($sourceTotals[$label] ?? 0) + (int) $rowSrc['cnt'];
            }
        }
        arsort($sourceTotals);
        $srcSum = array_sum($sourceTotals);
        foreach (array_slice($sourceTotals, 0, 5, true) as $sName => $sCnt) {
            $enqMetrics['sources'][] = [
                'name'  => $sName,
                'count' => $sCnt,
                'pct'   => $srcSum > 0 ? round(($sCnt / $srcSum) * 100, 1) : 0.0,
            ];
        }

        // NEW Metric: Speed-to-Lead response velocity (1 min to 30 days valid window)
        $sqlResp = "SELECT
                COUNT(*) AS contacted_cnt,
                AVG(TIMESTAMPDIFF(MINUTE, enquiry_time, enquiry_last_contacted_at)) AS avg_mins,
                SUM(CASE WHEN TIMESTAMPDIFF(MINUTE, enquiry_time, enquiry_last_contacted_at) <= 1440 THEN 1 ELSE 0 END) AS within_24h
            FROM `{$tblPrefix}enquiry`
            WHERE enquiry_site_id = {$siteId}{$enqAgentFilter}
              AND enquiry_time BETWEEN '{$yearStart}' AND '{$yearEnd}'
              AND enquiry_last_contacted_at IS NOT NULL
              AND TIMESTAMPDIFF(MINUTE, enquiry_time, enquiry_last_contacted_at) BETWEEN 1 AND 43200";
        if ($resResp = @mysqli_query($connection, $sqlResp)) {
            if ($rowResp = mysqli_fetch_assoc($resResp)) {
                $cCnt = (int) ($rowResp['contacted_cnt'] ?? 0);
                $enqMetrics['contacted_count']   = $cCnt;
                $enqMetrics['avg_response_mins'] = $cCnt > 0 ? (int) round((float) $rowResp['avg_mins']) : 0;
                $enqMetrics['fast_response_pct'] = $cCnt > 0 ? round(((int) $rowResp['within_24h'] / $cCnt) * 100, 1) : 0.0;
            }
        }
    }

    // NEW Metric: CRM Notes & Tasks Engagement Depth
    if (yrTableExists($connection, $tblPrefix . 'enquiry_notes') && yrTableExists($connection, $tblPrefix . 'enquiry')) {
        $notesAgentFilter = ($isAgent && $userId > 0) ? " AND e.enquiry_agent = {$userId}" : "";
        $sqlNotes = "SELECT COUNT(*) AS cnt
                     FROM `{$tblPrefix}enquiry_notes` n
                     INNER JOIN `{$tblPrefix}enquiry` e ON n.enquiry_notes_ref_id = e.enquiry_id
                     WHERE e.enquiry_site_id = {$siteId}{$notesAgentFilter}
                       AND n.enquiry_notes_update BETWEEN '{$yearStart}' AND '{$yearEnd}'";
        if ($resN = @mysqli_query($connection, $sqlNotes)) {
            if ($rowN = mysqli_fetch_assoc($resN)) {
                $enqMetrics['notes_count'] = (int) ($rowN['cnt'] ?? 0);
            }
        }
    }

    if (yrTableExists($connection, $tblPrefix . 'enquiry_task')) {
        $taskAgentFilter = ($isAgent && $userId > 0) ? " AND task_agent_id = {$userId}" : "";
        $sqlTasks = "SELECT COUNT(*) AS total,
                            SUM(CASE WHEN task_status = 'completed' THEN 1 ELSE 0 END) AS done
                     FROM `{$tblPrefix}enquiry_task`
                     WHERE task_site_id = {$siteId}{$taskAgentFilter}
                       AND task_created_at BETWEEN '{$yearStart}' AND '{$yearEnd}'";
        if ($resT = @mysqli_query($connection, $sqlTasks)) {
            if ($rowT = mysqli_fetch_assoc($resT)) {
                $enqMetrics['tasks_total']     = (int) ($rowT['total'] ?? 0);
                $enqMetrics['tasks_completed'] = (int) ($rowT['done'] ?? 0);
                if ($enqMetrics['tasks_total'] > 0) {
                    $enqMetrics['task_rate_pct'] = round(($enqMetrics['tasks_completed'] / $enqMetrics['tasks_total']) * 100, 1);
                }
            }
        }
    }
    if ($enqMetrics['total'] > 0) {
        $enqMetrics['avg_touches'] = round(($enqMetrics['notes_count'] + $enqMetrics['tasks_total']) / $enqMetrics['total'], 1);
    }

    // Pipeline Quotations (counts for everyone; currency values strictly for Admin & Operations)
    if (yrTableExists($connection, $tblPrefix . 'quotation')) {
        if ($isPersonalAgentScope && yrTableExists($connection, $tblPrefix . 'enquiry')) {
            $sqlQuo = "SELECT COUNT(*) AS cnt,
                              COUNT(DISTINCT q.quotation_ref_id) AS leads_cnt
                       FROM `{$tblPrefix}quotation` q
                       INNER JOIN `{$tblPrefix}enquiry` e ON e.enquiry_id = q.quotation_ref_id
                       WHERE q.quotation_site_id = {$siteId}
                         AND q.quotation_status = 0
                         AND q.quotation_time BETWEEN '{$yearStart}' AND '{$yearEnd}'
                         AND e.enquiry_site_id = {$siteId}
                         AND e.enquiry_agent = {$userId}";
            if ($resQ = @mysqli_query($connection, $sqlQuo)) {
                if ($rowQ = mysqli_fetch_assoc($resQ)) {
                    $enqMetrics['quotes_count'] = (int) ($rowQ['cnt'] ?? 0);
                    $enqMetrics['quotes_leads'] = (int) ($rowQ['leads_cnt'] ?? 0);
                }
            }
        } else {
            $sqlQuo = "SELECT COUNT(*) AS cnt,
                              COUNT(DISTINCT quotation_ref_id) AS leads_cnt"
                . ($canViewMoney ? ",
                              COALESCE(SUM(CAST(NULLIF(quotation_price, '') AS DECIMAL(15,2))), 0) AS total_val,
                              COALESCE(MAX(CAST(NULLIF(quotation_price, '') AS DECIMAL(15,2))), 0) AS max_val" : "") . "
                       FROM `{$tblPrefix}quotation`
                       WHERE quotation_site_id = {$siteId}
                         AND quotation_status = 0
                         AND quotation_time BETWEEN '{$yearStart}' AND '{$yearEnd}'";
            if ($resQ = @mysqli_query($connection, $sqlQuo)) {
                if ($rowQ = mysqli_fetch_assoc($resQ)) {
                    $enqMetrics['quotes_count'] = (int) ($rowQ['cnt'] ?? 0);
                    $enqMetrics['quotes_leads'] = (int) ($rowQ['leads_cnt'] ?? 0);
                    if ($canViewMoney) {
                        $enqMetrics['quotes_value'] = (float) ($rowQ['total_val'] ?? 0);
                        $enqMetrics['quotes_max']   = (float) ($rowQ['max_val'] ?? 0);
                        if ($enqMetrics['quotes_count'] > 0) {
                            $enqMetrics['quotes_avg'] = round($enqMetrics['quotes_value'] / $enqMetrics['quotes_count'], 2);
                        }
                    }
                }
            }
        }
    }

    // -------------------------------------------------------------------------
    // 2. VERIFIED REVENUE & TRANSACTIONS (isw_transaction)
    // -------------------------------------------------------------------------
    $revMetrics = [
        'total'           => 0.0,
        'prev_total'      => 0.0,
        'yoy_pct'         => null,
        'tx_count'        => 0,
        'avg_ticket'      => 0.0,
        'top_mode'        => 'Online',
        'monthly'         => array_fill(0, 12, 0.0),
        'peak_month_name' => 'N/A',
        'peak_month_amt'  => 0.0,
    ];

    if ($canViewRevenue && yrTableExists($connection, $tblPrefix . 'transaction')) {
        $sqlRev = "SELECT COUNT(*) AS cnt,
                          COALESCE(SUM(CAST(NULLIF(transaction_amount, '') AS DECIMAL(15,2))), 0) AS total_rev
                   FROM `{$tblPrefix}transaction`
                   WHERE transaction_site_id = {$siteId}
                     AND transaction_status = 1
                     AND transaction_time BETWEEN '{$yearStart}' AND '{$yearEnd}'";
        if ($resR = @mysqli_query($connection, $sqlRev)) {
            if ($rowR = mysqli_fetch_assoc($resR)) {
                $revMetrics['tx_count'] = (int) ($rowR['cnt'] ?? 0);
                $revMetrics['total']    = (float) ($rowR['total_rev'] ?? 0);
                if ($revMetrics['tx_count'] > 0) {
                    $revMetrics['avg_ticket'] = round($revMetrics['total'] / $revMetrics['tx_count'], 2);
                }
            }
        }

        $sqlRevPrev = "SELECT COALESCE(SUM(CAST(NULLIF(transaction_amount, '') AS DECIMAL(15,2))), 0) AS total_rev
                       FROM `{$tblPrefix}transaction`
                       WHERE transaction_site_id = {$siteId}
                         AND transaction_status = 1
                         AND transaction_time BETWEEN '{$prevYearStart}' AND '{$prevYearEnd}'";
        if ($resRP = @mysqli_query($connection, $sqlRevPrev)) {
            if ($rowRP = mysqli_fetch_assoc($resRP)) {
                $revMetrics['prev_total'] = (float) ($rowRP['total_rev'] ?? 0);
                $revMetrics['yoy_pct']    = yrCalcGrowth($revMetrics['total'], $revMetrics['prev_total']);
            }
        }

        $sqlRevM = "SELECT MONTH(transaction_time) AS m,
                           COALESCE(SUM(CAST(NULLIF(transaction_amount, '') AS DECIMAL(15,2))), 0) AS total_rev
                    FROM `{$tblPrefix}transaction`
                    WHERE transaction_site_id = {$siteId}
                      AND transaction_status = 1
                      AND transaction_time BETWEEN '{$yearStart}' AND '{$yearEnd}'
                    GROUP BY MONTH(transaction_time)";
        if ($resRM = @mysqli_query($connection, $sqlRevM)) {
            while ($rowRM = mysqli_fetch_assoc($resRM)) {
                $mIdx = (int) $rowRM['m'] - 1;
                if ($mIdx >= 0 && $mIdx < 12) {
                    $revMetrics['monthly'][$mIdx] = round((float) $rowRM['total_rev'], 2);
                }
            }
        }
        $maxRev = 0.0;
        $maxRevIdx = 0;
        foreach ($revMetrics['monthly'] as $idx => $amt) {
            if ($amt > $maxRev) {
                $maxRev = $amt;
                $maxRevIdx = $idx;
            }
        }
        if ($maxRev > 0) {
            $revMetrics['peak_month_name'] = $monthFull[$maxRevIdx];
            $revMetrics['peak_month_amt']  = $maxRev;
        }

        $sqlMode = "SELECT COALESCE(NULLIF(TRIM(transaction_payment_mode), ''), NULLIF(TRIM(transaction_gateway), ''), 'Online') AS pmode,
                           COUNT(*) AS cnt
                    FROM `{$tblPrefix}transaction`
                    WHERE transaction_site_id = {$siteId}
                      AND transaction_status = 1
                      AND transaction_time BETWEEN '{$yearStart}' AND '{$yearEnd}'
                    GROUP BY pmode
                    ORDER BY cnt DESC
                    LIMIT 1";
        if ($resMode = @mysqli_query($connection, $sqlMode)) {
            if ($rowMode = mysqli_fetch_assoc($resMode)) {
                $revMetrics['top_mode'] = ucwords(str_replace(['_', '-'], ' ', (string) $rowMode['pmode']));
            }
        }
    }

    // -------------------------------------------------------------------------
    // 3. ORDERS & LOGISTICS (isw_order)
    // -------------------------------------------------------------------------
    $orderMetrics = [
        'total'            => 0,
        'prev_total'       => 0,
        'yoy_pct'          => null,
        'fulfilled'        => 0,
        'delivered'        => 0,
        'cancelled'        => 0,
        'fulfillment_rate' => 0.0,
        'confirmed_gmv'    => 0.0,
        'avg_order_value'  => 0.0,
        'top_mode'         => 'Online',
        'monthly'          => array_fill(0, 12, 0),
        'peak_month_name'  => 'N/A',
        'peak_month_count' => 0,
        'peak_month_share' => 0,
        'best_weekday'     => 'N/A',
        'best_weekday_cnt' => 0,
    ];

    if (yrTableExists($connection, $tblPrefix . 'order')) {
        $sqlOrd = "SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN order_status IN (1, 2, 3, 4, 5, 6) THEN 1 ELSE 0 END) AS fulfilled,
                SUM(CASE WHEN order_status = 6 THEN 1 ELSE 0 END) AS delivered,
                SUM(CASE WHEN order_status IN (7, 8, 10) THEN 1 ELSE 0 END) AS cancelled,
                COALESCE(SUM(CASE WHEN order_status IN (1, 2, 3, 4, 5, 6) AND CAST(NULLIF(order_total_price, '') AS DECIMAL(15,2)) < 50000000
                                  THEN CAST(NULLIF(order_total_price, '') AS DECIMAL(15,2)) ELSE 0 END), 0) AS gmv
            FROM `{$tblPrefix}order`
            WHERE order_site_id = {$siteId}
              AND order_generate BETWEEN '{$yearStart}' AND '{$yearEnd}'";
        if ($resO = @mysqli_query($connection, $sqlOrd)) {
            if ($rowO = mysqli_fetch_assoc($resO)) {
                $orderMetrics['total']     = (int) ($rowO['total'] ?? 0);
                $orderMetrics['fulfilled'] = (int) ($rowO['fulfilled'] ?? 0);
                $orderMetrics['delivered'] = (int) ($rowO['delivered'] ?? 0);
                $orderMetrics['cancelled'] = (int) ($rowO['cancelled'] ?? 0);
                if ($canViewRevenue) {
                    $orderMetrics['confirmed_gmv'] = (float) ($rowO['gmv'] ?? 0);
                    if ($orderMetrics['fulfilled'] > 0) {
                        $orderMetrics['avg_order_value'] = round($orderMetrics['confirmed_gmv'] / $orderMetrics['fulfilled'], 2);
                    }
                }
                if ($orderMetrics['total'] > 0) {
                    $orderMetrics['fulfillment_rate'] = round(($orderMetrics['fulfilled'] / $orderMetrics['total']) * 100, 1);
                }
            }
        }

        $sqlOrdPrev = "SELECT COUNT(*) AS cnt FROM `{$tblPrefix}order`
                       WHERE order_site_id = {$siteId}
                         AND order_generate BETWEEN '{$prevYearStart}' AND '{$prevYearEnd}'";
        if ($resOP = @mysqli_query($connection, $sqlOrdPrev)) {
            if ($rowOP = mysqli_fetch_assoc($resOP)) {
                $orderMetrics['prev_total'] = (int) ($rowOP['cnt'] ?? 0);
                $orderMetrics['yoy_pct']    = yrCalcGrowth($orderMetrics['total'], $orderMetrics['prev_total']);
            }
        }

        $sqlOrdM = "SELECT MONTH(order_generate) AS m, COUNT(*) AS cnt
                    FROM `{$tblPrefix}order`
                    WHERE order_site_id = {$siteId}
                      AND order_generate BETWEEN '{$yearStart}' AND '{$yearEnd}'
                    GROUP BY MONTH(order_generate)";
        if ($resOM = @mysqli_query($connection, $sqlOrdM)) {
            while ($rowOM = mysqli_fetch_assoc($resOM)) {
                $mIdx = (int) $rowOM['m'] - 1;
                if ($mIdx >= 0 && $mIdx < 12) {
                    $orderMetrics['monthly'][$mIdx] = (int) $rowOM['cnt'];
                }
            }
        }

        $ordWeekMap = [];
        $sqlOrdD = "SELECT DAYNAME(order_generate) AS dname, COUNT(*) AS cnt
                    FROM `{$tblPrefix}order`
                    WHERE order_site_id = {$siteId}
                      AND order_generate BETWEEN '{$yearStart}' AND '{$yearEnd}'
                    GROUP BY DAYNAME(order_generate)";
        if ($resOD = @mysqli_query($connection, $sqlOrdD)) {
            while ($rowOD = mysqli_fetch_assoc($resOD)) {
                if (!empty($rowOD['dname'])) {
                    $ordWeekMap[$rowOD['dname']] = (int) $rowOD['cnt'];
                }
            }
        }
        $peakOrd = yrComputePeakAndWeekday($orderMetrics['monthly'], $ordWeekMap, $monthFull);
        $orderMetrics['peak_month_name']  = $peakOrd['peak_month_name'];
        $orderMetrics['peak_month_count'] = $peakOrd['peak_month_count'];
        $orderMetrics['peak_month_share'] = $peakOrd['peak_month_share'];
        $orderMetrics['best_weekday']     = $peakOrd['best_weekday'];
        $orderMetrics['best_weekday_cnt'] = $peakOrd['best_weekday_cnt'];

        $sqlOrdMode = "SELECT COALESCE(NULLIF(TRIM(order_payment_mode), ''), 'Online') AS pmode, COUNT(*) AS cnt
                       FROM `{$tblPrefix}order`
                       WHERE order_site_id = {$siteId}
                         AND order_generate BETWEEN '{$yearStart}' AND '{$yearEnd}'
                       GROUP BY pmode ORDER BY cnt DESC LIMIT 1";
        if ($resOMd = @mysqli_query($connection, $sqlOrdMode)) {
            if ($rowOMd = mysqli_fetch_assoc($resOMd)) {
                $orderMetrics['top_mode'] = ucwords(str_replace(['_', '-'], ' ', (string) $rowOMd['pmode']));
            }
        }
    }

    // -------------------------------------------------------------------------
    // 4. SPA & WELLNESS MEMBERSHIPS / VISITS (isw_membership + isw_membership_visits)
    // -------------------------------------------------------------------------
    $spaMetrics = [
        'memberships_new'  => 0,
        'prev_memberships' => 0,
        'yoy_pct'          => null,
        'membership_rev'   => 0.0,
        'visits_total'     => 0,
        'prev_visits'      => 0,
        'visits_yoy_pct'   => null,
        'wellness_hours'   => 0,
        'avg_session_mins' => 0,
        'repeat_ratio'     => 0.0,
        'monthly_visits'   => array_fill(0, 12, 0),
        'peak_month_name'  => 'N/A',
        'peak_month_count' => 0,
        'peak_month_share' => 0,
        'best_weekday'     => 'N/A',
        'best_weekday_cnt' => 0,
    ];

    if (yrTableExists($connection, $tblPrefix . 'membership')) {
        $sqlMem = "SELECT COUNT(*) AS cnt,
                          COALESCE(SUM(CAST(NULLIF(membership_price, '') AS DECIMAL(15,2))), 0) AS rev
                   FROM `{$tblPrefix}membership`
                   WHERE membership_site_id = {$siteId}
                     AND membership_created BETWEEN '{$yearStart}' AND '{$yearEnd}'";
        if ($resMem = @mysqli_query($connection, $sqlMem)) {
            if ($rowMem = mysqli_fetch_assoc($resMem)) {
                $spaMetrics['memberships_new'] = (int) ($rowMem['cnt'] ?? 0);
                if ($canViewRevenue) {
                    $spaMetrics['membership_rev'] = (float) ($rowMem['rev'] ?? 0);
                }
            }
        }

        $sqlMemP = "SELECT COUNT(*) AS cnt FROM `{$tblPrefix}membership`
                    WHERE membership_site_id = {$siteId}
                      AND membership_created BETWEEN '{$prevYearStart}' AND '{$prevYearEnd}'";
        if ($resMP = @mysqli_query($connection, $sqlMemP)) {
            if ($rowMP = mysqli_fetch_assoc($resMP)) {
                $spaMetrics['prev_memberships'] = (int) ($rowMP['cnt'] ?? 0);
                $spaMetrics['yoy_pct']          = yrCalcGrowth($spaMetrics['memberships_new'], $spaMetrics['prev_memberships']);
            }
        }
    }

    if (yrTableExists($connection, $tblPrefix . 'membership_visits')) {
        $sqlVis = "SELECT COUNT(*) AS cnt,
                          COUNT(DISTINCT visit_membership_id) AS unique_members,
                          COALESCE(SUM(CASE WHEN visit_duration BETWEEN 15 AND 480 THEN visit_duration ELSE 0 END), 0) AS valid_mins,
                          COALESCE(AVG(CASE WHEN visit_duration BETWEEN 15 AND 480 THEN visit_duration ELSE NULL END), 0) AS avg_mins
                   FROM `{$tblPrefix}membership_visits`
                   WHERE visit_site_id = {$siteId}
                     AND visit_time BETWEEN '{$yearStart}' AND '{$yearEnd}'";
        if ($resV = @mysqli_query($connection, $sqlVis)) {
            if ($rowV = mysqli_fetch_assoc($resV)) {
                $spaMetrics['visits_total']     = (int) ($rowV['cnt'] ?? 0);
                $uniqMem                        = (int) ($rowV['unique_members'] ?? 0);
                $spaMetrics['wellness_hours']   = (int) round(((float) ($rowV['valid_mins'] ?? 0)) / 60);
                $spaMetrics['avg_session_mins'] = (int) round((float) ($rowV['avg_mins'] ?? 0));
                if ($uniqMem > 0) {
                    $spaMetrics['repeat_ratio'] = round($spaMetrics['visits_total'] / $uniqMem, 1);
                }
            }
        }

        $sqlVisP = "SELECT COUNT(*) AS cnt FROM `{$tblPrefix}membership_visits`
                    WHERE visit_site_id = {$siteId}
                      AND visit_time BETWEEN '{$prevYearStart}' AND '{$prevYearEnd}'";
        if ($resVP = @mysqli_query($connection, $sqlVisP)) {
            if ($rowVP = mysqli_fetch_assoc($resVP)) {
                $spaMetrics['prev_visits']    = (int) ($rowVP['cnt'] ?? 0);
                $spaMetrics['visits_yoy_pct'] = yrCalcGrowth($spaMetrics['visits_total'], $spaMetrics['prev_visits']);
            }
        }

        $sqlVisM = "SELECT MONTH(visit_time) AS m, COUNT(*) AS cnt
                    FROM `{$tblPrefix}membership_visits`
                    WHERE visit_site_id = {$siteId}
                      AND visit_time BETWEEN '{$yearStart}' AND '{$yearEnd}'
                    GROUP BY MONTH(visit_time)";
        if ($resVM = @mysqli_query($connection, $sqlVisM)) {
            while ($rowVM = mysqli_fetch_assoc($resVM)) {
                $mIdx = (int) $rowVM['m'] - 1;
                if ($mIdx >= 0 && $mIdx < 12) {
                    $spaMetrics['monthly_visits'][$mIdx] = (int) $rowVM['cnt'];
                }
            }
        }

        $visWeekMap = [];
        $sqlVisD = "SELECT DAYNAME(visit_time) AS dname, COUNT(*) AS cnt
                    FROM `{$tblPrefix}membership_visits`
                    WHERE visit_site_id = {$siteId}
                      AND visit_time BETWEEN '{$yearStart}' AND '{$yearEnd}'
                    GROUP BY DAYNAME(visit_time)";
        if ($resVD = @mysqli_query($connection, $sqlVisD)) {
            while ($rowVD = mysqli_fetch_assoc($resVD)) {
                if (!empty($rowVD['dname'])) {
                    $visWeekMap[$rowVD['dname']] = (int) $rowVD['cnt'];
                }
            }
        }
        $peakVis = yrComputePeakAndWeekday($spaMetrics['monthly_visits'], $visWeekMap, $monthFull);
        $spaMetrics['peak_month_name']  = $peakVis['peak_month_name'];
        $spaMetrics['peak_month_count'] = $peakVis['peak_month_count'];
        $spaMetrics['peak_month_share'] = $peakVis['peak_month_share'];
        $spaMetrics['best_weekday']     = $peakVis['best_weekday'];
        $spaMetrics['best_weekday_cnt'] = $peakVis['best_weekday_cnt'];
    }

    // -------------------------------------------------------------------------
    // 5. EVENTS & WORKSHOPS (isw_event + isw_order event bookings)
    // -------------------------------------------------------------------------
    $eventMetrics = [
        'events_total'     => 0,
        'events_published' => 0,
        'total_capacity'   => 0,
        'seats_booked'     => 0,
        'utilization_pct'  => 0.0,
        'event_bookings'   => 0,
        'event_revenue'    => 0.0,
    ];

    if (yrTableExists($connection, $tblPrefix . 'event')) {
        $sqlEv = "SELECT COUNT(*) AS total,
                         SUM(CASE WHEN e.event_status = 1 THEN 1 ELSE 0 END) AS pub,
                         COALESCE(SUM(CAST(NULLIF(inv.inventory_stock, '') AS UNSIGNED)), 0) AS cap,
                         COALESCE(SUM(CAST(NULLIF(inv.inventory_current_stock, '') AS UNSIGNED)), 0) AS avail
                  FROM `{$tblPrefix}event` e
                  LEFT JOIN `{$tblPrefix}inventory` inv
                    ON inv.inventory_relation_id = e.event_id
                   AND inv.inventory_type = 'event'
                   AND inv.inventory_site_id = {$siteId}
                  WHERE e.event_site_id = {$siteId}
                    AND e.event_time BETWEEN '{$yearStart}' AND '{$yearEnd}'";
        if ($resEv = @mysqli_query($connection, $sqlEv)) {
            if ($rowEv = mysqli_fetch_assoc($resEv)) {
                $eventMetrics['events_total']     = (int) ($rowEv['total'] ?? 0);
                $eventMetrics['events_published'] = (int) ($rowEv['pub'] ?? 0);
                $cap = (int) ($rowEv['cap'] ?? 0);
                $avail = (int) ($rowEv['avail'] ?? 0);
                $eventMetrics['total_capacity']   = $cap;
                if ($cap > 0 && $avail <= $cap) {
                    $eventMetrics['utilization_pct'] = round((($cap - $avail) / $cap) * 100, 1);
                }
            }
        }

        if (yrTableExists($connection, $tblPrefix . 'order') && yrTableExists($connection, $tblPrefix . 'cart')) {
            $sqlEvB = "SELECT COUNT(DISTINCT o.order_id) AS bookings,
                              COALESCE(SUM(CAST(NULLIF(o.order_total_price, '') AS DECIMAL(15,2))), 0) AS rev,
                              COALESCE(SUM(COALESCE(c.cart_qty, CAST(NULLIF(o.order_product_qty, '') AS UNSIGNED), 1)), 0) AS seats
                       FROM `{$tblPrefix}order` o
                       LEFT JOIN `{$tblPrefix}cart` c
                         ON c.cart_session_id = o.order_cart_session_id
                        AND c.cart_site_id = {$siteId}
                        AND c.cart_relation_type = 'event'
                       WHERE o.order_site_id = {$siteId}
                         AND (c.cart_relation_type = 'event' OR o.order_product_type = 'event')
                         AND o.order_status IN (1, 4)
                         AND o.order_generate BETWEEN '{$yearStart}' AND '{$yearEnd}'";
            if ($resEvB = @mysqli_query($connection, $sqlEvB)) {
                if ($rowEvB = mysqli_fetch_assoc($resEvB)) {
                    $eventMetrics['event_bookings'] = (int) ($rowEvB['bookings'] ?? 0);
                    $eventMetrics['seats_booked']   = (int) ($rowEvB['seats'] ?? 0);
                    if ($canViewRevenue) {
                        $eventMetrics['event_revenue'] = (float) ($rowEvB['rev'] ?? 0);
                    }
                }
            }
        }
    }

    // -------------------------------------------------------------------------
    // 6. WHATSAPP PULSE (NEW METRIC: isw_whatsapp_message + isw_whatsapp_chat)
    // -------------------------------------------------------------------------
    $waMetrics = [
        'total_messages' => 0,
        'incoming'       => 0,
        'outgoing'       => 0,
        'read_count'     => 0,
        'read_rate_pct'  => 0.0,
        'active_chats'   => 0,
        'monthly'        => array_fill(0, 12, 0),
    ];

    if (yrTableExists($connection, $tblPrefix . 'whatsapp_message')) {
        $sqlWa = "SELECT COUNT(*) AS total,
                         SUM(CASE WHEN message_direction = 'incoming' THEN 1 ELSE 0 END) AS inc,
                         SUM(CASE WHEN message_direction = 'outgoing' THEN 1 ELSE 0 END) AS outg,
                         SUM(CASE WHEN message_direction = 'outgoing' AND message_status = 'read' THEN 1 ELSE 0 END) AS read_cnt
                  FROM `{$tblPrefix}whatsapp_message`
                  WHERE message_site_id = {$siteId}
                    AND message_created_at BETWEEN '{$yearStart}' AND '{$yearEnd}'";
        if ($resWa = @mysqli_query($connection, $sqlWa)) {
            if ($rowWa = mysqli_fetch_assoc($resWa)) {
                $waMetrics['total_messages'] = (int) ($rowWa['total'] ?? 0);
                $waMetrics['incoming']       = (int) ($rowWa['inc'] ?? 0);
                $waMetrics['outgoing']       = (int) ($rowWa['outg'] ?? 0);
                $waMetrics['read_count']     = (int) ($rowWa['read_cnt'] ?? 0);
                if ($waMetrics['outgoing'] > 0) {
                    $waMetrics['read_rate_pct'] = round(($waMetrics['read_count'] / $waMetrics['outgoing']) * 100, 1);
                }
            }
        }

        $sqlWaM = "SELECT MONTH(message_created_at) AS m, COUNT(*) AS cnt
                   FROM `{$tblPrefix}whatsapp_message`
                   WHERE message_site_id = {$siteId}
                     AND message_created_at BETWEEN '{$yearStart}' AND '{$yearEnd}'
                   GROUP BY MONTH(message_created_at)";
        if ($resWaM = @mysqli_query($connection, $sqlWaM)) {
            while ($rowWaM = mysqli_fetch_assoc($resWaM)) {
                $mIdx = (int) $rowWaM['m'] - 1;
                if ($mIdx >= 0 && $mIdx < 12) {
                    $waMetrics['monthly'][$mIdx] = (int) $rowWaM['cnt'];
                }
            }
        }
    }

    if (yrTableExists($connection, $tblPrefix . 'whatsapp_chat')) {
        $sqlChat = "SELECT COUNT(*) AS cnt FROM `{$tblPrefix}whatsapp_chat`
                    WHERE chat_site_id = {$siteId}
                      AND chat_last_message_time BETWEEN '{$yearStart}' AND '{$yearEnd}'";
        if ($resCh = @mysqli_query($connection, $sqlChat)) {
            if ($rowCh = mysqli_fetch_assoc($resCh)) {
                $waMetrics['active_chats'] = (int) ($rowCh['cnt'] ?? 0);
            }
        }
    }

    // -------------------------------------------------------------------------
    // 7. CATALOG, INVENTORY, MARBLE, CONTENT & ANALYTICS FOOTPRINT
    // -------------------------------------------------------------------------
    $catalogMetrics = [
        'tour_packages_added' => 0,
        'products_added'      => 0,
        'posts_published'     => 0,
        'marble_blocks_added' => 0,
        'marble_sales_count'  => 0,
        'visa_applications'   => 0,
        'analytics_hits'      => 0,
    ];

    if (yrTableExists($connection, $tblPrefix . 'tour_package')) {
        $sqlTp = "SELECT COUNT(*) AS cnt FROM `{$tblPrefix}tour_package`
                  WHERE tour_package_site_id = {$siteId}
                    AND tour_package_created_at BETWEEN '{$yearStart}' AND '{$yearEnd}'";
        if ($resTp = @mysqli_query($connection, $sqlTp)) {
            if ($rowTp = mysqli_fetch_assoc($resTp)) {
                $catalogMetrics['tour_packages_added'] = (int) ($rowTp['cnt'] ?? 0);
            }
        }
    }

    if (yrTableExists($connection, $tblPrefix . 'product')) {
        $sqlPr = "SELECT COUNT(*) AS cnt FROM `{$tblPrefix}product`
                  WHERE product_site_id = {$siteId}
                    AND product_time BETWEEN '{$yearStart}' AND '{$yearEnd}'";
        if ($resPr = @mysqli_query($connection, $sqlPr)) {
            if ($rowPr = mysqli_fetch_assoc($resPr)) {
                $catalogMetrics['products_added'] = (int) ($rowPr['cnt'] ?? 0);
            }
        }
    }

    if (yrTableExists($connection, $tblPrefix . 'post')) {
        $sqlPo = "SELECT COUNT(*) AS cnt FROM `{$tblPrefix}post`
                  WHERE post_site_id = {$siteId}
                    AND post_status = 1
                    AND post_time BETWEEN '{$yearStart}' AND '{$yearEnd}'";
        if ($resPo = @mysqli_query($connection, $sqlPo)) {
            if ($rowPo = mysqli_fetch_assoc($resPo)) {
                $catalogMetrics['posts_published'] = (int) ($rowPo['cnt'] ?? 0);
            }
        }
    }

    if (yrTableExists($connection, $tblPrefix . 'ims_marble_block')) {
        $sqlMb = "SELECT COUNT(*) AS cnt FROM `{$tblPrefix}ims_marble_block`
                  WHERE block_site_id = {$siteId}
                    AND block_created BETWEEN '{$yearStart}' AND '{$yearEnd}'";
        if ($resMb = @mysqli_query($connection, $sqlMb)) {
            if ($rowMb = mysqli_fetch_assoc($resMb)) {
                $catalogMetrics['marble_blocks_added'] = (int) ($rowMb['cnt'] ?? 0);
            }
        }
    }

    if (yrTableExists($connection, $tblPrefix . 'ims_marble_sales')) {
        $sqlMs = "SELECT COUNT(*) AS cnt FROM `{$tblPrefix}ims_marble_sales`
                  WHERE sales_site_id = {$siteId}
                    AND sales_created BETWEEN '{$yearStart}' AND '{$yearEnd}'";
        if ($resMs = @mysqli_query($connection, $sqlMs)) {
            if ($rowMs = mysqli_fetch_assoc($resMs)) {
                $catalogMetrics['marble_sales_count'] = (int) ($rowMs['cnt'] ?? 0);
            }
        }
    }

    if (yrTableExists($connection, $tblPrefix . 'visa_application')) {
        $sqlVa = "SELECT COUNT(*) AS cnt FROM `{$tblPrefix}visa_application`
                  WHERE visa_application_site_id = {$siteId}
                    AND visa_application_time BETWEEN '{$yearStart}' AND '{$yearEnd}'";
        if ($resVa = @mysqli_query($connection, $sqlVa)) {
            if ($rowVa = mysqli_fetch_assoc($resVa)) {
                $catalogMetrics['visa_applications'] = (int) ($rowVa['cnt'] ?? 0);
            }
        }
    }

    if (yrTableExists($connection, $tblPrefix . 'analytics')) {
        $sqlAn = "SELECT COUNT(*) AS cnt FROM `{$tblPrefix}analytics`
                  WHERE analytics_site_id = {$siteId}
                    AND analytics_time BETWEEN '{$yearStart}' AND '{$yearEnd}'";
        if ($resAn = @mysqli_query($connection, $sqlAn)) {
            if ($rowAn = mysqli_fetch_assoc($resAn)) {
                $catalogMetrics['analytics_hits'] = (int) ($rowAn['cnt'] ?? 0);
            }
        }
    }

    // -------------------------------------------------------------------------
    // 8. CONTROL PANEL ECOSYSTEM METRICS (only for control_panel app + admin)
    // -------------------------------------------------------------------------
    $cpMetrics = null;
    if ($appPath === 'control_panel' && $isAdmin) {
        $cpMetrics = [
            'total_sites'       => 0,
            'active_sites'      => 0,
            'active_apps'       => 0,
            'active_themes'     => 0,
            'active_users'      => 0,
            'invoices_paid'     => 0,
            'invoices_billed'   => 0.0,
            'commissions_total' => 0.0,
        ];
        if ($r = @mysqli_query($connection, "SELECT COUNT(*) AS t, SUM(CASE WHEN site_status = 1 THEN 1 ELSE 0 END) AS a FROM `{$tblPrefix}site`")) {
            if ($row = mysqli_fetch_assoc($r)) {
                $cpMetrics['total_sites']  = (int) ($row['t'] ?? 0);
                $cpMetrics['active_sites'] = (int) ($row['a'] ?? 0);
            }
        }
        if ($r = @mysqli_query($connection, "SELECT COUNT(*) AS a FROM `{$tblPrefix}app` WHERE app_status = 1")) {
            if ($row = mysqli_fetch_assoc($r)) {
                $cpMetrics['active_apps'] = (int) ($row['a'] ?? 0);
            }
        }
        if ($r = @mysqli_query($connection, "SELECT COUNT(*) AS a FROM `{$tblPrefix}theme` WHERE theme_status = 1")) {
            if ($row = mysqli_fetch_assoc($r)) {
                $cpMetrics['active_themes'] = (int) ($row['a'] ?? 0);
            }
        }
        if ($r = @mysqli_query($connection, "SELECT COUNT(*) AS a FROM `{$tblPrefix}user` WHERE user_status = 1")) {
            if ($row = mysqli_fetch_assoc($r)) {
                $cpMetrics['active_users'] = (int) ($row['a'] ?? 0);
            }
        }
        if (yrTableExists($connection, $tblPrefix . 'control_panel_invoice')) {
            if ($r = @mysqli_query($connection, "SELECT COALESCE(SUM(invoice_total), 0) AS billed, COUNT(CASE WHEN invoice_status = 'paid' THEN 1 END) AS paid FROM `{$tblPrefix}control_panel_invoice` WHERE invoice_created_at BETWEEN '{$yearStart}' AND '{$yearEnd}'")) {
                if ($row = mysqli_fetch_assoc($r)) {
                    $cpMetrics['invoices_billed'] = (float) ($row['billed'] ?? 0);
                    $cpMetrics['invoices_paid']   = (int) ($row['paid'] ?? 0);
                }
            }
        }
        if (yrTableExists($connection, $tblPrefix . 'control_panel_commission')) {
            if ($r = @mysqli_query($connection, "SELECT COALESCE(SUM(commission_amount), 0) AS comm FROM `{$tblPrefix}control_panel_commission` WHERE commission_created_at BETWEEN '{$yearStart}' AND '{$yearEnd}'")) {
                if ($row = mysqli_fetch_assoc($r)) {
                    $cpMetrics['commissions_total'] = (float) ($row['comm'] ?? 0);
                }
            }
        }
    }

    // -------------------------------------------------------------------------
    // 8b. ALEYA TRAVEL CRM DEEP METRICS (aleya app)
    // -------------------------------------------------------------------------
    $aleyaMetrics = null;
    if ($appPath === 'aleya') {
        $aleyaMetrics = [
            'assigned_count'         => 0,
            'assignment_rate_pct'    => 0.0,
            'active_agents'          => 0,
            'itineraries_generated'  => 0,
            'itinerary_sent_status'  => 0,
            'interested_leads'       => 0,
            'followup_logs'          => 0,
            'call_attempts'          => 0,
            'tasks_calls'            => 0,
            'tasks_whatsapp'         => 0,
            'tasks_meetings'         => 0,
            'avg_trip_duration'      => 0.0,
            'domestic_packages'      => 0,
            'international_packages' => 0,
            'top_subjects'           => [],
            'top_destinations'       => [],
            'wa_linked_chats'        => 0,
            'wa_link_rate_pct'       => 0.0,
            'workflow_runs'          => 0,
            'top_agent'              => null,
        ];

        if (yrTableExists($connection, $tblPrefix . 'enquiry')) {
            $sqlAleyaEnq = "SELECT
                    SUM(CASE WHEN enquiry_agent > 0 THEN 1 ELSE 0 END) AS assigned_cnt,
                    COUNT(DISTINCT CASE WHEN enquiry_agent > 0 THEN enquiry_agent ELSE NULL END) AS agent_cnt,
                    SUM(CASE WHEN enquiry_status = 9 THEN 1 ELSE 0 END) AS itin_sent
                FROM `{$tblPrefix}enquiry`
                WHERE enquiry_site_id = {$siteId}{$enqAgentFilter}
                  AND enquiry_time BETWEEN '{$yearStart}' AND '{$yearEnd}'";
            if ($resAE = @mysqli_query($connection, $sqlAleyaEnq)) {
                if ($rowAE = mysqli_fetch_assoc($resAE)) {
                    $aleyaMetrics['assigned_count']        = (int) ($rowAE['assigned_cnt'] ?? 0);
                    $aleyaMetrics['active_agents']         = (int) ($rowAE['agent_cnt'] ?? 0);
                    $aleyaMetrics['itinerary_sent_status'] = (int) ($rowAE['itin_sent'] ?? 0);
                    if ($enqMetrics['total'] > 0) {
                        $aleyaMetrics['assignment_rate_pct'] = round(($aleyaMetrics['assigned_count'] / $enqMetrics['total']) * 100, 1);
                    }
                }
            }

            // Top trending inquiry subjects / packages
            $sqlSubj = "SELECT TRIM(enquiry_subject) AS subj, COUNT(*) AS cnt
                        FROM `{$tblPrefix}enquiry`
                        WHERE enquiry_site_id = {$siteId}{$enqAgentFilter}
                          AND enquiry_time BETWEEN '{$yearStart}' AND '{$yearEnd}'
                          AND enquiry_subject IS NOT NULL
                          AND TRIM(enquiry_subject) != ''
                          AND LOWER(TRIM(enquiry_subject)) NOT IN ('enquiry', 'na', 'n/a', 'test')
                        GROUP BY TRIM(enquiry_subject)
                        ORDER BY cnt DESC
                        LIMIT 4";
            if ($resSubj = @mysqli_query($connection, $sqlSubj)) {
                $subjTotal = max(1, $enqMetrics['total']);
                while ($rowS = mysqli_fetch_assoc($resSubj)) {
                    $cnt = (int) ($rowS['cnt'] ?? 0);
                    $aleyaMetrics['top_subjects'][] = [
                        'name'  => html_entity_decode((string) $rowS['subj'], ENT_QUOTES, 'UTF-8'),
                        'count' => $cnt,
                        'pct'   => round(($cnt / $subjTotal) * 100, 1),
                    ];
                }
            }

            // Top agent highlight (Administrator only, non-digital-marketing)
            if ($isAdmin && !$isDigitalMarketing && !$isAgent && yrTableExists($connection, $tblPrefix . 'profile')) {
                $sqlTopAgent = "SELECT e.enquiry_agent AS agent_id,
                                       COUNT(*) AS leads_cnt,
                                       SUM(CASE WHEN e.enquiry_status IN (1, 8, 10, 11, 12, 13, 14, 15) THEN 1 ELSE 0 END) AS won_cnt,
                                       COALESCE(NULLIF(TRIM(p.profile_display_name), ''), TRIM(CONCAT(COALESCE(p.profile_first_name, ''), ' ', COALESCE(p.profile_last_name, ''))), CONCAT('Agent #', e.enquiry_agent)) AS agent_name
                                FROM `{$tblPrefix}enquiry` e
                                LEFT JOIN `{$tblPrefix}profile` p ON p.profile_user_id = e.enquiry_agent
                                WHERE e.enquiry_site_id = {$siteId}
                                  AND e.enquiry_agent > 0
                                  AND e.enquiry_time BETWEEN '{$yearStart}' AND '{$yearEnd}'
                                GROUP BY e.enquiry_agent, agent_name
                                ORDER BY won_cnt DESC, leads_cnt DESC
                                LIMIT 1";
                if ($resTA = @mysqli_query($connection, $sqlTopAgent)) {
                    if ($rowTA = mysqli_fetch_assoc($resTA)) {
                        $aleyaMetrics['top_agent'] = [
                            'name'  => trim((string) ($rowTA['agent_name'] ?? 'Top Agent')),
                            'leads' => (int) ($rowTA['leads_cnt'] ?? 0),
                            'won'   => (int) ($rowTA['won_cnt'] ?? 0),
                        ];
                    }
                }
            }
        }

        // CRM Note Categories (Itineraries generated, Interested, Follow-ups, Call attempts)
        if (yrTableExists($connection, $tblPrefix . 'enquiry_notes') && yrTableExists($connection, $tblPrefix . 'enquiry')) {
            $notesAgentFilter = ($isAgent && $userId > 0) ? " AND e.enquiry_agent = {$userId}" : "";
            $sqlNoteTypes = "SELECT
                    SUM(CASE WHEN LOWER(n.enquiry_notes_meta_type) IN ('itinerary', 'generate') THEN 1 ELSE 0 END) AS itin_gen,
                    SUM(CASE WHEN LOWER(n.enquiry_notes_meta_type) = 'interested' THEN 1 ELSE 0 END) AS interested_cnt,
                    SUM(CASE WHEN LOWER(n.enquiry_notes_meta_type) = 'followup' THEN 1 ELSE 0 END) AS followup_cnt,
                    SUM(CASE WHEN LOWER(n.enquiry_notes_meta_type) LIKE '%not picking%' OR LOWER(n.enquiry_notes_meta_type) LIKE '%call%' THEN 1 ELSE 0 END) AS call_cnt
                FROM `{$tblPrefix}enquiry_notes` n
                INNER JOIN `{$tblPrefix}enquiry` e ON n.enquiry_notes_ref_id = e.enquiry_id
                WHERE e.enquiry_site_id = {$siteId}{$notesAgentFilter}
                  AND n.enquiry_notes_update BETWEEN '{$yearStart}' AND '{$yearEnd}'";
            if ($resNT = @mysqli_query($connection, $sqlNoteTypes)) {
                if ($rowNT = mysqli_fetch_assoc($resNT)) {
                    $aleyaMetrics['itineraries_generated'] = (int) ($rowNT['itin_gen'] ?? 0);
                    $aleyaMetrics['interested_leads']      = (int) ($rowNT['interested_cnt'] ?? 0);
                    $aleyaMetrics['followup_logs']         = (int) ($rowNT['followup_cnt'] ?? 0);
                    $aleyaMetrics['call_attempts']         = (int) ($rowNT['call_cnt'] ?? 0);
                }
            }
        }

        // Task Breakdown by Type
        if (yrTableExists($connection, $tblPrefix . 'enquiry_task')) {
            $taskAgentFilter = ($isAgent && $userId > 0) ? " AND task_agent_id = {$userId}" : "";
            $sqlTaskTypes = "SELECT
                    SUM(CASE WHEN task_type = 'Call' THEN 1 ELSE 0 END) AS calls,
                    SUM(CASE WHEN task_type = 'WhatsApp' THEN 1 ELSE 0 END) AS wa,
                    SUM(CASE WHEN task_type = 'Meeting' THEN 1 ELSE 0 END) AS meetings
                FROM `{$tblPrefix}enquiry_task`
                WHERE task_site_id = {$siteId}{$taskAgentFilter}
                  AND task_created_at BETWEEN '{$yearStart}' AND '{$yearEnd}'";
            if ($resTT = @mysqli_query($connection, $sqlTaskTypes)) {
                if ($rowTT = mysqli_fetch_assoc($resTT)) {
                    $aleyaMetrics['tasks_calls']    = (int) ($rowTT['calls'] ?? 0);
                    $aleyaMetrics['tasks_whatsapp'] = (int) ($rowTT['wa'] ?? 0);
                    $aleyaMetrics['tasks_meetings'] = (int) ($rowTT['meetings'] ?? 0);
                }
            }
        }

        // Tour Package Craftsmanship & Top Destinations
        if (yrTableExists($connection, $tblPrefix . 'tour_package')) {
            $sqlPkgMeta = "SELECT
                    COALESCE(AVG(NULLIF(tour_package_duration, 0)), 0) AS avg_dur,
                    SUM(CASE WHEN LOWER(tour_package_type) = 'domestic' THEN 1 ELSE 0 END) AS dom_cnt,
                    SUM(CASE WHEN LOWER(tour_package_type) = 'international' THEN 1 ELSE 0 END) AS intl_cnt
                FROM `{$tblPrefix}tour_package`
                WHERE tour_package_site_id = {$siteId}
                  AND tour_package_created_at BETWEEN '{$yearStart}' AND '{$yearEnd}'";
            if ($resPM = @mysqli_query($connection, $sqlPkgMeta)) {
                if ($rowPM = mysqli_fetch_assoc($resPM)) {
                    $aleyaMetrics['avg_trip_duration']      = round((float) ($rowPM['avg_dur'] ?? 0), 1);
                    $aleyaMetrics['domestic_packages']      = (int) ($rowPM['dom_cnt'] ?? 0);
                    $aleyaMetrics['international_packages'] = (int) ($rowPM['intl_cnt'] ?? 0);
                }
            }

            $sqlDest = "SELECT TRIM(tour_package_end_to) AS dest, COUNT(*) AS cnt
                        FROM `{$tblPrefix}tour_package`
                        WHERE tour_package_site_id = {$siteId}
                          AND tour_package_created_at BETWEEN '{$yearStart}' AND '{$yearEnd}'
                          AND tour_package_end_to IS NOT NULL
                          AND TRIM(tour_package_end_to) != ''
                        GROUP BY TRIM(tour_package_end_to)
                        ORDER BY cnt DESC
                        LIMIT 4";
            if ($resDest = @mysqli_query($connection, $sqlDest)) {
                while ($rowDest = mysqli_fetch_assoc($resDest)) {
                    $aleyaMetrics['top_destinations'][] = [
                        'name'  => html_entity_decode((string) $rowDest['dest'], ENT_QUOTES, 'UTF-8'),
                        'count' => (int) ($rowDest['cnt'] ?? 0),
                    ];
                }
            }
        }

        // WhatsApp CRM Lead-Link Rate
        if (yrTableExists($connection, $tblPrefix . 'whatsapp_chat')) {
            $sqlWaLink = "SELECT COUNT(*) AS total, SUM(CASE WHEN chat_lead_id > 0 THEN 1 ELSE 0 END) AS linked
                          FROM `{$tblPrefix}whatsapp_chat`
                          WHERE chat_site_id = {$siteId}
                            AND chat_last_message_time BETWEEN '{$yearStart}' AND '{$yearEnd}'";
            if ($resWL = @mysqli_query($connection, $sqlWaLink)) {
                if ($rowWL = mysqli_fetch_assoc($resWL)) {
                    $totChats = (int) ($rowWL['total'] ?? 0);
                    $linkedChats = (int) ($rowWL['linked'] ?? 0);
                    $aleyaMetrics['wa_linked_chats']  = $linkedChats;
                    $aleyaMetrics['wa_link_rate_pct'] = $totChats > 0 ? round(($linkedChats / $totChats) * 100, 1) : 0.0;
                }
            }
        }

        // Workflow Automation Runs
        $wfCount = 0;
        if (yrTableExists($connection, $tblPrefix . 'lead_workflow_log')) {
            if ($resWf = @mysqli_query($connection, "SELECT COUNT(*) AS cnt FROM `{$tblPrefix}lead_workflow_log` WHERE log_site_id = {$siteId} AND log_created_at BETWEEN '{$yearStart}' AND '{$yearEnd}'")) {
                if ($rowWf = mysqli_fetch_assoc($resWf)) {
                    $wfCount += (int) ($rowWf['cnt'] ?? 0);
                }
            }
        }
        if (yrTableExists($connection, $tblPrefix . 'automation_workflow_log')) {
            if ($resAwf = @mysqli_query($connection, "SELECT COUNT(*) AS cnt FROM `{$tblPrefix}automation_workflow_log` WHERE log_site_id = {$siteId} AND log_created_at BETWEEN '{$yearStart}' AND '{$yearEnd}'")) {
                if ($rowAwf = mysqli_fetch_assoc($resAwf)) {
                    $wfCount += (int) ($rowAwf['cnt'] ?? 0);
                }
            }
        }
        $aleyaMetrics['workflow_runs'] = $wfCount;
    }

    // -------------------------------------------------------------------------
    // 8c. ESTIMATED TIME & MONEY SAVED (Money strictly hidden for non-Admin/Ops)
    // -------------------------------------------------------------------------
    $itinOrQuotesCount = max(
        (int) ($aleyaMetrics['itineraries_generated'] ?? 0),
        (int) $enqMetrics['quotes_count']
    );
    $minutesLeads   = (int) round($enqMetrics['total'] * 4);
    $minutesQuotes  = (int) round($itinOrQuotesCount * 18);
    if ($isPersonalAgentScope) {
        $minutesWa  = 0;
        $minutesOps = (int) round(($enqMetrics['notes_count'] * 2) + ($enqMetrics['tasks_completed'] * 5));
    } else {
        $minutesWa  = (int) round($waMetrics['outgoing'] * 1.5);
        $minutesOps = (int) round(
            ($orderMetrics['total'] * 6)
            + ($spaMetrics['memberships_new'] * 6)
            + ($spaMetrics['visits_total'] * 3)
            + ($eventMetrics['event_bookings'] * 5)
            + ($catalogMetrics['marble_sales_count'] * 10)
            + ($revMetrics['tx_count'] * 2)
            + (($aleyaMetrics['workflow_runs'] ?? 0) * 10)
        );
    }
    $totalMinutesSaved = $minutesLeads + $minutesQuotes + $minutesWa + $minutesOps;
    $hoursSaved        = $totalMinutesSaved > 0 ? max(1, (int) round($totalMinutesSaved / 60)) : 0;
    $workdaysSaved     = $hoursSaved > 0 ? round($hoursSaved / 8, 1) : 0.0;

    // Active months count across primary streams (1..12)
    $activeMonths = 0;
    for ($mIdx = 0; $mIdx < 12; $mIdx++) {
        $mSum = ($enqMetrics['monthly'][$mIdx] ?? 0)
            + ($isPersonalAgentScope ? 0 : (($orderMetrics['monthly'][$mIdx] ?? 0) + ($spaMetrics['monthly_visits'][$mIdx] ?? 0) + ($waMetrics['monthly'][$mIdx] ?? 0)));
        if ($mSum > 0) {
            $activeMonths++;
        }
    }
    $toolSavings   = ($canViewMoney && $hoursSaved > 0 && $activeMonths > 0) ? ($activeMonths * 1500) : 0;
    $laborSavings  = $canViewMoney ? ($hoursSaved * 300) : 0;
    $moneySaved    = $canViewMoney ? ($laborSavings + $toolSavings) : 0;

    $savingsBreakdown = [];
    if ($minutesQuotes > 0) {
        $savingsBreakdown[] = ['label' => 'Quotes & Itineraries', 'value' => yrFormatIndianNumber(max(1, round($minutesQuotes / 60))) . ' hrs'];
    }
    if ($minutesLeads > 0) {
        $savingsBreakdown[] = ['label' => $isPersonalAgentScope ? 'Pipeline Automation' : 'Auto Lead Capture', 'value' => yrFormatIndianNumber(max(1, round($minutesLeads / 60))) . ' hrs'];
    }
    if ($minutesWa > 0) {
        $savingsBreakdown[] = ['label' => 'WhatsApp CRM', 'value' => yrFormatIndianNumber(max(1, round($minutesWa / 60))) . ' hrs'];
    }
    if ($minutesOps > 0 && count($savingsBreakdown) < 3) {
        $savingsBreakdown[] = ['label' => $isPersonalAgentScope ? 'CRM Follow-ups' : 'Orders & Check-ins', 'value' => yrFormatIndianNumber(max(1, round($minutesOps / 60))) . ' hrs'];
    }

    $savingsMetrics = [
        'hours_saved'      => $hoursSaved,
        'hours_saved_fmt'  => yrFormatIndianNumber($hoursSaved) . ' hrs',
        'workdays_saved'   => $workdaysSaved,
        'money_saved'      => $moneySaved,
        'money_saved_fmt'  => $canViewMoney && $moneySaved > 0 ? yrFormatCompactCurrency($moneySaved) : '',
        'active_months'    => $activeMonths,
        'breakdown'        => array_slice($savingsBreakdown, 0, 3),
    ];

    // -------------------------------------------------------------------------
    // 9. DETERMINE PRIMARY BUSINESS STREAM & BUILD WEB STORY SLIDES
    // -------------------------------------------------------------------------
    // Choose which activity stream best represents this app/workspace's primary volume
    $primaryMode = 'enquiry';
    if ($cpMetrics !== null) {
        $primaryMode = 'control_panel';
    } elseif ($isPersonalAgentScope && ($enqMetrics['total'] > 0 || $enqMetrics['notes_count'] > 0 || $enqMetrics['tasks_total'] > 0)) {
        $primaryMode = 'enquiry';
    } elseif ($appPath === 'spa' || ($spaMetrics['visits_total'] > 0 && $enqMetrics['total'] === 0)) {
        $primaryMode = 'spa';
    } elseif ($appPath === 'events' || ($eventMetrics['events_total'] > 0 && $orderMetrics['total'] === 0 && $enqMetrics['total'] === 0)) {
        $primaryMode = 'events';
    } elseif (
        in_array($appPath, ['ecommerce', 'ecom_gift', 'logistics', 'cartt', 'grocery', 'payment_gateway', 'nms'], true)
        || ($orderMetrics['total'] > $enqMetrics['total'] && $orderMetrics['total'] > 0)
    ) {
        $primaryMode = 'orders';
    } elseif ($appPath === 'ims_marble' && $catalogMetrics['marble_sales_count'] > $enqMetrics['total']) {
        $primaryMode = 'marble';
    }

    // Build slides dynamically from real stored metrics
    $slides = [];

    // Slide 1: Cover Slide
    $coverHeroVal = '';
    $coverHeroUnit = '';
    $coverSubtitle = '';
    $coverDelta = null;

    if ($primaryMode === 'control_panel' && $cpMetrics !== null) {
        $coverHeroVal  = yrFormatIndianNumber($cpMetrics['active_sites']);
        $coverHeroUnit = 'Active Client Sites';
        $coverSubtitle = "{$cpMetrics['active_apps']} apps & {$cpMetrics['active_users']} active ecosystem users running in {$requestedYear}";
    } elseif ($primaryMode === 'spa') {
        $coverHeroVal  = yrFormatIndianNumber($spaMetrics['visits_total']);
        $coverHeroUnit = 'Wellness Visits Delivered';
        $coverSubtitle = "Across {$spaMetrics['memberships_new']} new memberships in {$requestedYear}";
        $coverDelta    = $spaMetrics['visits_yoy_pct'];
    } elseif ($primaryMode === 'events') {
        $coverHeroVal  = yrFormatIndianNumber($eventMetrics['seats_booked'] > 0 ? $eventMetrics['seats_booked'] : $eventMetrics['events_total']);
        $coverHeroUnit = $eventMetrics['seats_booked'] > 0 ? 'Event Seats Booked' : 'Events Hosted';
        $coverSubtitle = "{$eventMetrics['events_published']} live events & workshops curated in {$requestedYear}";
    } elseif ($primaryMode === 'orders') {
        $coverHeroVal  = yrFormatIndianNumber($orderMetrics['total']);
        $coverHeroUnit = 'Orders Processed';
        $coverSubtitle = "{$orderMetrics['fulfillment_rate']}% fulfillment rate across {$requestedYear}";
        $coverDelta    = $orderMetrics['yoy_pct'];
    } elseif ($primaryMode === 'enquiry' && $isPersonalAgentScope) {
        if ($enqMetrics['confirmed'] > 0) {
            $coverHeroVal  = yrFormatIndianNumber($enqMetrics['confirmed']);
            $coverHeroUnit = 'Your Confirmed Wins';
            $coverSubtitle = yrFormatIndianNumber($enqMetrics['total']) . " leads handled • {$enqMetrics['conversion_rate']}% win rate";
        } else {
            $coverHeroVal  = yrFormatIndianNumber($enqMetrics['total']);
            $coverHeroUnit = 'Your Leads Handled';
            $coverSubtitle = "Your {$requestedYear} personal performance snapshot";
        }
        $coverDelta = $enqMetrics['yoy_pct'];
    } else {
        $coverHeroVal  = yrFormatIndianNumber($enqMetrics['total']);
        $coverHeroUnit = $isEmployeeRecap ? 'Your Leads Handled' : 'Total Enquiries Captured';
        $coverSubtitle = $enqMetrics['confirmed'] > 0
            ? yrFormatIndianNumber($enqMetrics['confirmed']) . " confirmed deals ({$enqMetrics['conversion_rate']}% conversion)"
            : "Your {$requestedYear} business activity snapshot";
        $coverDelta    = $enqMetrics['yoy_pct'];
    }

    $coverStats = [];
    if ($isPersonalAgentScope && $primaryMode === 'enquiry') {
        $coverStats[] = ['label' => 'Leads Handled', 'value' => yrFormatIndianNumber($enqMetrics['total'])];
        if ($enqMetrics['conversion_rate'] > 0) {
            $coverStats[] = ['label' => 'Win Rate', 'value' => $enqMetrics['conversion_rate'] . '%'];
        } elseif ($aleyaMetrics !== null && $aleyaMetrics['itineraries_generated'] > 0) {
            $coverStats[] = ['label' => 'Itineraries', 'value' => yrFormatIndianNumber($aleyaMetrics['itineraries_generated'])];
        }
        if ($enqMetrics['notes_count'] + $enqMetrics['tasks_completed'] > 0) {
            $coverStats[] = ['label' => 'Follow-ups', 'value' => yrFormatIndianNumber($enqMetrics['notes_count'] + $enqMetrics['tasks_completed'])];
        } elseif ($enqMetrics['quotes_count'] > 0) {
            $coverStats[] = ['label' => 'Quotes Sent', 'value' => yrFormatIndianNumber($enqMetrics['quotes_count'])];
        }
    }
    if (!$isPersonalAgentScope && $enqMetrics['total'] > 0 && $primaryMode !== 'enquiry') {
        $coverStats[] = ['label' => 'Enquiries', 'value' => yrFormatIndianNumber($enqMetrics['total'])];
    }
    if (count($coverStats) < 3 && $aleyaMetrics !== null && $aleyaMetrics['itineraries_generated'] > 0) {
        $coverStats[] = ['label' => 'Itineraries', 'value' => yrFormatIndianNumber($aleyaMetrics['itineraries_generated'])];
    }
    if ($canViewMoney && $revMetrics['total'] > 0 && count($coverStats) < 3) {
        $coverStats[] = ['label' => 'Verified Revenue', 'value' => yrFormatCompactCurrency($revMetrics['total'])];
    } elseif ($canViewMoney && $enqMetrics['quotes_value'] > 0 && count($coverStats) < 3) {
        $coverStats[] = ['label' => 'Pipeline Quoted', 'value' => yrFormatCompactCurrency($enqMetrics['quotes_value'])];
    } elseif ($canViewMoney && $orderMetrics['confirmed_gmv'] > 0 && count($coverStats) < 3) {
        $coverStats[] = ['label' => 'Order GMV', 'value' => yrFormatCompactCurrency($orderMetrics['confirmed_gmv'])];
    } elseif (!$canViewMoney && $enqMetrics['quotes_count'] > 0 && count($coverStats) < 3) {
        $coverStats[] = ['label' => 'Quotes Sent', 'value' => yrFormatIndianNumber($enqMetrics['quotes_count'])];
    }
    if ($waMetrics['total_messages'] > 0 && count($coverStats) < 3) {
        $coverStats[] = ['label' => 'WhatsApp Msgs', 'value' => yrFormatIndianNumber($waMetrics['total_messages'])];
    }
    if ($catalogMetrics['analytics_hits'] > 0 && count($coverStats) < 3) {
        $coverStats[] = ['label' => 'Tracked Visits', 'value' => yrFormatIndianNumber($catalogMetrics['analytics_hits'])];
    }
    if (empty($coverStats)) {
        $coverStats[] = ['label' => 'App', 'value' => $appTitle];
        $coverStats[] = ['label' => 'Year', 'value' => (string) $requestedYear];
    }

    $slides[] = [
        'id'          => 'cover',
        'chapter'     => 'Overview',
        'emoji'       => '✨',
        'icon'        => 'fi fi-rr-sparkles',
        'theme'       => 'cosmic',
        'eyebrow'     => $isPersonalAgentScope ? "{$appTitle} • Your {$requestedYear} Recap" : "{$appTitle} • {$requestedYear} Wrapped",
        'title'       => $isPersonalAgentScope && $employeeName !== '' ? $employeeName : $siteName,
        'heroValue'   => $coverHeroVal,
        'heroUnit'    => $coverHeroUnit,
        'subtitle'    => $coverSubtitle,
        'delta'       => $clientInfo['tenure_badge'] !== '' ? $clientInfo['tenure_badge'] : ($coverDelta !== null ? (($coverDelta >= 0 ? '+' : '') . $coverDelta . '% vs ' . $prevYear) : null),
        'deltaType'   => $clientInfo['tenure_badge'] !== '' ? 'info' : ($coverDelta !== null ? ($coverDelta >= 0 ? 'up' : 'down') : null),
        'stats'       => array_slice($coverStats, 0, 3),
        'chart'       => null,
    ];

    // Slide 1b: Client Journey & ROI (Money & Time for Admin/Ops; Time & Focus Reclaimed for Employees — ZERO money)
    if ($canViewMoney && ($savingsMetrics['hours_saved'] > 0 || $clientInfo['joined_at'] !== null)) {
        $impactSub = $savingsMetrics['hours_saved'] > 0
            ? "Reclaimed ~{$savingsMetrics['hours_saved_fmt']} ({$savingsMetrics['workdays_saved']} workdays) via automation & smart workflows"
            : "Building momentum on {$appTitle} since {$clientInfo['joined_label']}";
        $impactStats = !empty($savingsMetrics['breakdown'])
            ? $savingsMetrics['breakdown']
            : [
                ['label' => 'Joined', 'value' => $clientInfo['joined_short']],
                ['label' => 'Tenure', 'value' => $clientInfo['tenure_label'] ?: 'Active'],
                ['label' => 'Time Saved', 'value' => $savingsMetrics['hours_saved_fmt']],
            ];
        if ($clientInfo['joined_short'] !== 'N/A' && count($impactStats) < 3) {
            $impactStats[] = ['label' => 'Joined', 'value' => $clientInfo['joined_short']];
        }

        $slides[] = [
            'id'        => 'impact',
            'chapter'   => 'Saved',
            'emoji'     => '💰',
            'icon'      => 'fi fi-rr-piggy-bank',
            'theme'     => 'emerald',
            'eyebrow'   => $clientInfo['joined_label'] !== 'N/A' ? "Joined {$clientInfo['joined_label']} ({$clientInfo['tenure_label']})" : 'Estimated Savings',
            'title'     => 'Est. Money & Time Saved',
            'heroValue' => $savingsMetrics['money_saved'] > 0 ? $savingsMetrics['money_saved_fmt'] : $savingsMetrics['hours_saved_fmt'],
            'heroUnit'  => $savingsMetrics['money_saved'] > 0
                ? "Est. saved in {$requestedYear} • ⏱️ {$savingsMetrics['hours_saved_fmt']}"
                : "Time reclaimed in {$requestedYear}",
            'subtitle'  => $impactSub,
            'delta'     => $savingsMetrics['workdays_saved'] > 0 ? "⏱️ ~{$savingsMetrics['workdays_saved']} Workdays Saved" : null,
            'deltaType' => 'up',
            'stats'     => array_slice($impactStats, 0, 3),
            'chart'     => null,
        ];
    } elseif (!$canViewMoney && ($savingsMetrics['hours_saved'] > 0 || $clientInfo['joined_at'] !== null)) {
        $focusSub = $savingsMetrics['hours_saved'] > 0
            ? "Automation reclaimed ~{$savingsMetrics['hours_saved_fmt']} so you could focus on helping customers & closing wins"
            : "Contributing to {$siteName} on {$appTitle} since {$clientInfo['joined_label']}";
        $focusStats = !empty($savingsMetrics['breakdown'])
            ? $savingsMetrics['breakdown']
            : [
                ['label' => 'Joined Team', 'value' => $clientInfo['joined_short']],
                ['label' => 'Tenure', 'value' => $clientInfo['tenure_label'] ?: 'Active'],
                ['label' => 'Active Months', 'value' => (string) max(1, $savingsMetrics['active_months'])],
            ];
        if ($clientInfo['joined_short'] !== 'N/A' && count($focusStats) < 3) {
            $focusStats[] = ['label' => 'Joined Team', 'value' => $clientInfo['joined_short']];
        }

        $slides[] = [
            'id'        => 'impact',
            'chapter'   => 'Focus',
            'emoji'     => '⏱️',
            'icon'      => 'fi fi-rr-time-fast',
            'theme'     => 'emerald',
            'eyebrow'   => $clientInfo['joined_label'] !== 'N/A' ? "Team Member Since {$clientInfo['joined_label']}" : 'Productivity Boost',
            'title'     => 'Your Time Reclaimed',
            'heroValue' => $savingsMetrics['hours_saved'] > 0 ? $savingsMetrics['hours_saved_fmt'] : ($clientInfo['tenure_label'] ?: (string) $requestedYear),
            'heroUnit'  => $savingsMetrics['hours_saved'] > 0
                ? ($savingsMetrics['workdays_saved'] > 0 ? "~{$savingsMetrics['workdays_saved']} Workdays Reclaimed in {$requestedYear}" : "Time Saved via Smart Workflows")
                : "Active Tenure with {$siteName}",
            'subtitle'  => $focusSub,
            'delta'     => $savingsMetrics['workdays_saved'] > 0 ? "⚡ Less Manual Busywork" : ($clientInfo['tenure_badge'] ?: null),
            'deltaType' => 'up',
            'stats'     => array_slice($focusStats, 0, 3),
            'chart'     => null,
        ];
    }

    // Slide 2: Core Business Performance & YoY Momentum
    $growthMonthly = $enqMetrics['monthly'];
    $growthTitle = 'Lead & Pipeline Momentum';
    $growthVal = yrFormatIndianNumber($enqMetrics['total']);
    $growthUnit = 'Total Enquiries';
    $growthSub = "Compared against " . yrFormatIndianNumber($enqMetrics['prev_total']) . " enquiries in {$prevYear}";
    $growthDelta = $enqMetrics['yoy_pct'];
    $growthStats = [
        ['label' => 'Confirmed', 'value' => yrFormatIndianNumber($enqMetrics['confirmed'])],
        ['label' => 'Active Pipeline', 'value' => yrFormatIndianNumber($enqMetrics['active_pipeline'])],
        ['label' => 'Win Rate', 'value' => $enqMetrics['conversion_rate'] . '%'],
    ];

    if ($primaryMode === 'spa') {
        $growthMonthly = $spaMetrics['monthly_visits'];
        $growthTitle = 'Membership & Visit Growth';
        $growthVal = yrFormatIndianNumber($spaMetrics['memberships_new']);
        $growthUnit = 'New Memberships';
        $growthSub = yrFormatIndianNumber($spaMetrics['visits_total']) . " total sessions logged in {$requestedYear}";
        $growthDelta = $spaMetrics['yoy_pct'];
        $growthStats = [
            ['label' => 'Sessions', 'value' => yrFormatIndianNumber($spaMetrics['visits_total'])],
            ['label' => 'Repeat Rate', 'value' => $spaMetrics['repeat_ratio'] . 'x'],
            ['label' => 'Prev Year', 'value' => yrFormatIndianNumber($spaMetrics['prev_memberships'])],
        ];
    } elseif ($primaryMode === 'orders') {
        $growthMonthly = $orderMetrics['monthly'];
        $growthTitle = 'Order & Fulfillment Velocity';
        $growthVal = yrFormatIndianNumber($orderMetrics['fulfilled']);
        $growthUnit = 'Confirmed & Delivered Orders';
        $growthSub = "Out of " . yrFormatIndianNumber($orderMetrics['total']) . " total orders in {$requestedYear}";
        $growthDelta = $orderMetrics['yoy_pct'];
        $growthStats = [
            ['label' => 'Delivered', 'value' => yrFormatIndianNumber($orderMetrics['delivered'])],
            ['label' => 'Fulfillment', 'value' => $orderMetrics['fulfillment_rate'] . '%'],
            ['label' => 'Prev Year', 'value' => yrFormatIndianNumber($orderMetrics['prev_total'])],
        ];
    } elseif ($primaryMode === 'control_panel' && $cpMetrics !== null) {
        $growthMonthly = $waMetrics['monthly'];
        $growthTitle = 'Platform Infrastructure Scale';
        $growthVal = yrFormatIndianNumber($cpMetrics['total_sites']);
        $growthUnit = 'Provisioned Client Sites';
        $growthSub = "{$cpMetrics['active_sites']} live workspaces powered by {$cpMetrics['active_themes']} themes";
        $growthDelta = null;
        $growthStats = [
            ['label' => 'Active Apps', 'value' => yrFormatIndianNumber($cpMetrics['active_apps'])],
            ['label' => 'Themes', 'value' => yrFormatIndianNumber($cpMetrics['active_themes'])],
            ['label' => 'Users', 'value' => yrFormatIndianNumber($cpMetrics['active_users'])],
        ];
    }

    if ($aleyaMetrics !== null && $primaryMode === 'enquiry') {
        if ($isPersonalAgentScope) {
            $growthTitle = 'Your Lead & Win Momentum';
            $growthVal   = yrFormatIndianNumber($enqMetrics['total']);
            $growthUnit  = 'Your Leads Handled';
            $growthStats = [
                ['label' => 'Confirmed', 'value' => yrFormatIndianNumber($enqMetrics['confirmed'])],
                ['label' => 'Itineraries', 'value' => yrFormatIndianNumber($aleyaMetrics['itineraries_generated'])],
                ['label' => 'Win Rate', 'value' => $enqMetrics['conversion_rate'] . '%'],
            ];
        } else {
            $growthStats = [
                ['label' => 'Confirmed', 'value' => yrFormatIndianNumber($enqMetrics['confirmed'])],
                ['label' => 'Assigned', 'value' => $aleyaMetrics['assignment_rate_pct'] . '%'],
                ['label' => 'Win Rate', 'value' => $enqMetrics['conversion_rate'] . '%'],
            ];
        }
    } elseif ($isPersonalAgentScope && $primaryMode === 'enquiry') {
        $growthTitle = 'Your Lead & Win Momentum';
        $growthVal   = yrFormatIndianNumber($enqMetrics['total']);
        $growthUnit  = 'Your Leads Handled';
    }

    $slides[] = [
        'id'        => 'performance',
        'chapter'   => 'Growth',
        'emoji'     => '🚀',
        'icon'      => 'fi fi-rr-chart-line-up',
        'theme'     => 'cosmic',
        'eyebrow'   => $isPersonalAgentScope ? 'Your Performance' : 'Business Performance',
        'title'     => $growthTitle,
        'heroValue' => $growthVal,
        'heroUnit'  => $growthUnit,
        'subtitle'  => $growthSub,
        'delta'     => $growthDelta !== null ? (($growthDelta >= 0 ? '+' : '') . $growthDelta . '% YoY') : null,
        'deltaType' => $growthDelta !== null ? ($growthDelta >= 0 ? 'up' : 'down') : null,
        'stats'     => array_slice($growthStats, 0, 3),
        'chart'     => [
            'type'   => 'bars',
            'labels' => $monthNames,
            'values' => $growthMonthly,
        ],
    ];

    // Slide 3: Revenue / Pipeline Value Velocity (for revenue-eligible roles)
    if ($canViewRevenue && ($revMetrics['total'] > 0 || $enqMetrics['quotes_value'] > 0 || $orderMetrics['confirmed_gmv'] > 0 || $spaMetrics['membership_rev'] > 0)) {
        $revPrimary = $revMetrics['total'];
        $revLabel = 'Verified Revenue Collected';
        $revSub = $revMetrics['tx_count'] > 0
            ? yrFormatIndianNumber($revMetrics['tx_count']) . " verified transactions • Top mode: {$revMetrics['top_mode']}"
            : 'Verified collections recorded in ' . $requestedYear;
        $revDelta = $revMetrics['yoy_pct'];
        $revChart = array_map(function ($v) {
            return (int) round($v);
        }, $revMetrics['monthly']);
        $revStats = [
            ['label' => 'Avg Ticket', 'value' => yrFormatCompactCurrency($revMetrics['avg_ticket'])],
            ['label' => 'Best Month', 'value' => $revMetrics['peak_month_name']],
        ];
        if ($enqMetrics['quotes_value'] > 0) {
            $revStats[] = ['label' => 'Quotes Sent', 'value' => yrFormatCompactCurrency($enqMetrics['quotes_value'])];
        } elseif ($spaMetrics['membership_rev'] > 0) {
            $revStats[] = ['label' => 'Plan Sales', 'value' => yrFormatCompactCurrency($spaMetrics['membership_rev'])];
        } else {
            $revStats[] = ['label' => 'Prev Year', 'value' => yrFormatCompactCurrency($revMetrics['prev_total'])];
        }

        if ($revPrimary <= 0 && $enqMetrics['quotes_value'] > 0) {
            $revPrimary = $enqMetrics['quotes_value'];
            $revLabel = 'Smart Quotation Velocity';
            $revSub = yrFormatIndianNumber($enqMetrics['quotes_count']) . " quotations dispatched to " . yrFormatIndianNumber($enqMetrics['quotes_leads']) . " unique leads in {$requestedYear}";
            $revDelta = $enqMetrics['quotes_max'] > 0 ? ('Peak Quote: ' . yrFormatCompactCurrency($enqMetrics['quotes_max'])) : null;
            $revChart = $enqMetrics['monthly'];
            $revStats = [
                ['label' => 'Quotes Sent', 'value' => yrFormatIndianNumber($enqMetrics['quotes_count'])],
                ['label' => 'Avg Quote', 'value' => yrFormatCompactCurrency($enqMetrics['quotes_avg'])],
                ['label' => 'Max Quote', 'value' => yrFormatCompactCurrency($enqMetrics['quotes_max'])],
                ['label' => 'Leads Quoted', 'value' => yrFormatIndianNumber($enqMetrics['quotes_leads'])],
            ];
        } elseif ($revPrimary <= 0 && $orderMetrics['confirmed_gmv'] > 0) {
            $revPrimary = $orderMetrics['confirmed_gmv'];
            $revLabel = 'Confirmed Order Value (GMV)';
            $revSub = yrFormatIndianNumber($orderMetrics['fulfilled']) . " fulfilled orders • Preferred: {$orderMetrics['top_mode']}";
            $revDelta = null;
            $revChart = $orderMetrics['monthly'];
            $revStats = [
                ['label' => 'Avg Order', 'value' => yrFormatCompactCurrency($orderMetrics['avg_order_value'])],
                ['label' => 'Delivered', 'value' => yrFormatIndianNumber($orderMetrics['delivered'])],
                ['label' => 'Payment', 'value' => $orderMetrics['top_mode']],
            ];
        } elseif ($revPrimary <= 0 && $spaMetrics['membership_rev'] > 0) {
            $revPrimary = $spaMetrics['membership_rev'];
            $revLabel = 'Membership Plan Value';
            $revSub = yrFormatIndianNumber($spaMetrics['memberships_new']) . " memberships issued in {$requestedYear}";
            $revDelta = null;
            $revChart = $spaMetrics['monthly_visits'];
        }

        $slides[] = [
            'id'        => 'revenue',
            'chapter'   => ($revLabel === 'Smart Quotation Velocity') ? 'Quotations' : 'Revenue',
            'emoji'     => '💸',
            'icon'      => 'fi fi-rr-indian-rupee-sign',
            'theme'     => 'amber',
            'eyebrow'   => 'Financial Velocity',
            'title'     => $revLabel,
            'heroValue' => yrFormatCompactCurrency($revPrimary),
            'heroUnit'  => 'Total Value in ' . $requestedYear,
            'subtitle'  => $revSub,
            'delta'     => $revDelta !== null ? (strpos((string) $revDelta, 'Peak Quote') === 0 ? $revDelta : (($revDelta >= 0 ? '+' : '') . $revDelta . '% vs ' . $prevYear)) : null,
            'deltaType' => $revDelta !== null ? (strpos((string) $revDelta, 'Peak Quote') === 0 ? 'info' : ($revDelta >= 0 ? 'up' : 'down')) : null,
            'stats'     => array_slice($revStats, 0, 3),
            'chart'     => [
                'type'   => 'bars',
                'labels' => $monthNames,
                'values' => $revChart,
            ],
        ];
    }

    // Aleya Dedicated Slide A: Smart Itinerary & Travel CRM Funnel
    if ($aleyaMetrics !== null && ($aleyaMetrics['itineraries_generated'] > 0 || $aleyaMetrics['assigned_count'] > 0)) {
        $funnelBase = max(1, $enqMetrics['total']);
        if ($isPersonalAgentScope) {
            $funnelStages = [
                ['label' => 'Your Leads',        'count' => $enqMetrics['total'],                 'pct' => 100],
                ['label' => 'Itineraries Built', 'count' => $aleyaMetrics['itineraries_generated'], 'pct' => min(100, round(($aleyaMetrics['itineraries_generated'] / $funnelBase) * 100, 1))],
                ['label' => 'Marked Interested', 'count' => $aleyaMetrics['interested_leads'],    'pct' => min(100, round(($aleyaMetrics['interested_leads'] / $funnelBase) * 100, 1))],
                ['label' => 'Confirmed Trips',   'count' => $enqMetrics['confirmed'],             'pct' => round(($enqMetrics['confirmed'] / $funnelBase) * 100, 1)],
            ];
            $funnelSub = $enqMetrics['conversion_rate'] > 0
                ? "Converting {$enqMetrics['conversion_rate']}% of your assigned leads into confirmed trips"
                : "Your personal itinerary & conversion flow in {$requestedYear}";
            $funnelStats = [
                $enqMetrics['quotes_count'] > 0
                    ? ['label' => 'Quotes Sent', 'value' => yrFormatIndianNumber($enqMetrics['quotes_count'])]
                    : ['label' => 'Win Rate', 'value' => $enqMetrics['conversion_rate'] . '%'],
                ['label' => 'Interested', 'value' => yrFormatIndianNumber($aleyaMetrics['interested_leads'])],
                ['label' => 'Follow-ups', 'value' => yrFormatIndianNumber($aleyaMetrics['followup_logs'])],
            ];
        } else {
            $funnelStages = [
                ['label' => 'Leads Captured',    'count' => $enqMetrics['total'],                 'pct' => 100],
                ['label' => 'Assigned to Team',  'count' => $aleyaMetrics['assigned_count'],      'pct' => round(($aleyaMetrics['assigned_count'] / $funnelBase) * 100, 1)],
                ['label' => 'Itineraries Built', 'count' => $aleyaMetrics['itineraries_generated'], 'pct' => min(100, round(($aleyaMetrics['itineraries_generated'] / $funnelBase) * 100, 1))],
                ['label' => 'Marked Interested', 'count' => $aleyaMetrics['interested_leads'],    'pct' => min(100, round(($aleyaMetrics['interested_leads'] / $funnelBase) * 100, 1))],
                ['label' => 'Confirmed Trips',   'count' => $enqMetrics['confirmed'],             'pct' => round(($enqMetrics['confirmed'] / $funnelBase) * 100, 1)],
            ];
            $funnelSub = "{$aleyaMetrics['assignment_rate_pct']}% assigned across {$aleyaMetrics['active_agents']} active consultants";
            $funnelStats = [
                ['label' => 'Assigned', 'value' => $aleyaMetrics['assignment_rate_pct'] . '%'],
                ['label' => 'Interested', 'value' => yrFormatIndianNumber($aleyaMetrics['interested_leads'])],
                ['label' => 'Follow-ups', 'value' => yrFormatIndianNumber($aleyaMetrics['followup_logs'])],
            ];
        }
        $slides[] = [
            'id'        => 'aleya-funnel',
            'chapter'   => 'Funnel',
            'emoji'     => '🧭',
            'icon'      => 'fi fi-rr-route',
            'theme'     => 'violet',
            'eyebrow'   => $isPersonalAgentScope ? 'Your Conversion Journey' : 'Aleya Funnel Velocity',
            'title'     => 'Itineraries & Stage Flow',
            'heroValue' => yrFormatIndianNumber($aleyaMetrics['itineraries_generated']),
            'heroUnit'  => 'Smart Itineraries Built',
            'subtitle'  => $funnelSub,
            'delta'     => $aleyaMetrics['interested_leads'] > 0 ? ('❤️ ' . yrFormatIndianNumber($aleyaMetrics['interested_leads']) . ' Interested') : null,
            'deltaType' => 'info',
            'stats'     => $funnelStats,
            'chart'     => [
                'type'  => 'funnel',
                'items' => $funnelStages,
            ],
        ];
    }

    // Aleya Dedicated Slide B: Trending Trips & Package Craftsmanship
    if ($aleyaMetrics !== null && (!empty($aleyaMetrics['top_subjects']) || $catalogMetrics['tour_packages_added'] > 0)) {
        $topTrip = $aleyaMetrics['top_subjects'][0] ?? null;
        $tripHero = $topTrip ? $topTrip['name'] : ($aleyaMetrics['top_destinations'][0]['name'] ?? 'Custom Itineraries');
        if (function_exists('mb_strlen') && mb_strlen($tripHero) > 26) {
            $tripHero = mb_substr($tripHero, 0, 24) . '…';
        } elseif (strlen($tripHero) > 26) {
            $tripHero = substr($tripHero, 0, 24) . '…';
        }
        $tripUnit = $topTrip
            ? yrFormatIndianNumber($topTrip['count']) . " inquiries ({$topTrip['pct']}%)"
            : yrFormatIndianNumber($catalogMetrics['tour_packages_added']) . " packages crafted";

        $tripStats = [];
        if ($catalogMetrics['tour_packages_added'] > 0) {
            $tripStats[] = ['label' => 'Packages Built', 'value' => yrFormatIndianNumber($catalogMetrics['tour_packages_added'])];
        }
        if ($aleyaMetrics['avg_trip_duration'] > 0) {
            $tripStats[] = ['label' => 'Avg Duration', 'value' => $aleyaMetrics['avg_trip_duration'] . ' Days'];
        }
        if ($aleyaMetrics['domestic_packages'] > 0 || $aleyaMetrics['international_packages'] > 0) {
            $tripStats[] = ['label' => 'Dom / Intl', 'value' => $aleyaMetrics['domestic_packages'] . ' / ' . $aleyaMetrics['international_packages']];
        }
        if (empty($tripStats) && !empty($aleyaMetrics['top_subjects'])) {
            foreach (array_slice($aleyaMetrics['top_subjects'], 0, 3) as $ts) {
                $tripStats[] = ['label' => $ts['pct'] . '% Share', 'value' => yrFormatIndianNumber($ts['count'])];
            }
        }

        $tripProgressItems = !empty($aleyaMetrics['top_subjects'])
            ? $aleyaMetrics['top_subjects']
            : array_map(function ($d) use ($catalogMetrics) {
                $base = max(1, $catalogMetrics['tour_packages_added']);
                return ['name' => $d['name'], 'count' => $d['count'], 'pct' => round(($d['count'] / $base) * 100, 1)];
            }, $aleyaMetrics['top_destinations']);

        $slides[] = [
            'id'        => 'aleya-trips',
            'chapter'   => 'Top Trips',
            'emoji'     => '✈️',
            'icon'      => 'fi fi-rr-plane-alt',
            'theme'     => 'rose',
            'eyebrow'   => 'Top Travel Demand',
            'title'     => '#1 Requested Trip',
            'heroValue' => $tripHero,
            'heroUnit'  => $tripUnit,
            'subtitle'  => !empty($aleyaMetrics['top_destinations'])
                ? 'Top destinations: ' . implode(', ', array_slice(array_column($aleyaMetrics['top_destinations'], 'name'), 0, 3))
                : "Most in-demand travel campaigns in {$requestedYear}",
            'delta'     => $aleyaMetrics['avg_trip_duration'] > 0 ? ("🗓️ Avg Trip: {$aleyaMetrics['avg_trip_duration']} Days") : null,
            'deltaType' => 'info',
            'stats'     => array_slice($tripStats, 0, 3),
            'chart'     => !empty($tripProgressItems) ? [
                'type'  => 'progress',
                'items' => array_slice($tripProgressItems, 0, 4),
            ] : null,
        ];
    }

    // Slide 4: NEW METRIC — Peak Rhythm & Golden Month
    $peakInfo = $enqMetrics;
    $peakSubject = 'Enquiries';
    if ($primaryMode === 'spa') {
        $peakInfo = $spaMetrics;
        $peakSubject = 'Spa Visits';
    } elseif ($primaryMode === 'orders') {
        $peakInfo = $orderMetrics;
        $peakSubject = 'Orders';
    }
    $peakMonthDisp = $peakInfo['peak_month_name'] !== 'N/A' ? $peakInfo['peak_month_name'] : 'Building Up';
    $peakValDisp   = $peakInfo['peak_month_count'] > 0 ? yrFormatIndianNumber($peakInfo['peak_month_count']) . " {$peakSubject}" : 'Steady Activity';

    $slides[] = [
        'id'        => 'rhythm',
        'chapter'   => 'Peak Month',
        'emoji'     => '🔥',
        'icon'      => 'fi fi-rr-flame',
        'theme'     => 'violet',
        'eyebrow'   => 'Business Rhythm',
        'title'     => 'Your Golden Month',
        'heroValue' => $peakMonthDisp,
        'heroUnit'  => $peakInfo['peak_month_share'] > 0 ? "{$peakInfo['peak_month_share']}% of the year" : $peakValDisp,
        'subtitle'  => $peakInfo['best_weekday'] !== 'N/A'
            ? "Peak hit {$peakValDisp} • Power day: {$peakInfo['best_weekday']}s"
            : "Monthly rhythm across {$requestedYear}",
        'delta'     => $peakInfo['best_weekday'] !== 'N/A' ? "⚡ Power Day: {$peakInfo['best_weekday']}" : null,
        'deltaType' => 'info',
        'stats'     => [
            ['label' => 'Peak Count', 'value' => yrFormatIndianNumber($peakInfo['peak_month_count'])],
            ['label' => 'Year Share', 'value' => $peakInfo['peak_month_share'] . '%'],
            ['label' => 'Best Day', 'value' => $peakInfo['best_weekday']],
        ],
        'chart'     => [
            'type'   => 'bars',
            'labels' => $monthNames,
            'values' => $primaryMode === 'spa' ? $spaMetrics['monthly_visits'] : ($primaryMode === 'orders' ? $orderMetrics['monthly'] : $enqMetrics['monthly']),
        ],
    ];

    // Slide 5: NEW METRIC — Engagement Depth, Speed-to-Lead, Wellness Hours, or WhatsApp Pulse
    if ($primaryMode === 'spa' && $spaMetrics['visits_total'] > 0) {
        $slides[] = [
            'id'        => 'engagement',
            'chapter'   => 'Wellness',
            'emoji'     => '🧘',
            'icon'      => 'fi fi-rr-heart',
            'theme'     => 'cyan',
            'eyebrow'   => 'Client Care Depth',
            'title'     => 'Wellness Hours Delivered',
            'heroValue' => yrFormatIndianNumber($spaMetrics['wellness_hours']) . ' hrs',
            'heroUnit'  => "Avg session {$spaMetrics['avg_session_mins']} mins",
            'subtitle'  => "Members returned {$spaMetrics['repeat_ratio']}x across {$spaMetrics['visits_total']} visits",
            'delta'     => $spaMetrics['visits_yoy_pct'] !== null ? (($spaMetrics['visits_yoy_pct'] >= 0 ? '+' : '') . $spaMetrics['visits_yoy_pct'] . '% Visits YoY') : null,
            'deltaType' => $spaMetrics['visits_yoy_pct'] !== null ? ($spaMetrics['visits_yoy_pct'] >= 0 ? 'up' : 'down') : null,
            'stats'     => [
                ['label' => 'Total Visits', 'value' => yrFormatIndianNumber($spaMetrics['visits_total'])],
                ['label' => 'Avg Session', 'value' => $spaMetrics['avg_session_mins'] . 'm'],
                ['label' => 'Repeat Ratio', 'value' => $spaMetrics['repeat_ratio'] . 'x'],
            ],
            'chart'     => null,
        ];
    } elseif ($enqMetrics['notes_count'] > 0 || $enqMetrics['avg_response_mins'] > 0 || $waMetrics['total_messages'] > 0) {
        $hasNotes = ($enqMetrics['notes_count'] > 0 || $enqMetrics['tasks_total'] > 0);
        $hasWa    = ($waMetrics['total_messages'] > 0);

        if ($hasNotes && $enqMetrics['total'] > 0) {
            $heroEng = yrFormatIndianNumber($enqMetrics['notes_count'] + $enqMetrics['tasks_total']);
            $unitEng = 'Team Touchpoints Logged';
            $subEng  = $enqMetrics['avg_response_mins'] > 0
                ? "Speed-to-Lead: " . yrFormatDuration($enqMetrics['avg_response_mins']) . " • {$enqMetrics['fast_response_pct']}% under 24h"
                : "{$enqMetrics['avg_touches']} follow-up touches per lead";
            $engStats = [
                ['label' => 'Notes', 'value' => yrFormatIndianNumber($enqMetrics['notes_count'])],
                ['label' => 'Touches / Lead', 'value' => $enqMetrics['avg_touches'] . 'x'],
                ['label' => $enqMetrics['avg_response_mins'] > 0 ? 'Avg Response' : 'Call Tasks', 'value' => $enqMetrics['avg_response_mins'] > 0 ? yrFormatDuration($enqMetrics['avg_response_mins']) : yrFormatIndianNumber($aleyaMetrics['tasks_calls'] ?? $enqMetrics['tasks_total'])],
            ];
        } else {
            $heroEng = yrFormatIndianNumber($waMetrics['total_messages']);
            $unitEng = 'WhatsApp Messages';
            $subEng  = "{$waMetrics['read_rate_pct']}% read rate across " . yrFormatIndianNumber($waMetrics['active_chats']) . " chats";
            $engStats = [
                ['label' => 'Incoming', 'value' => yrFormatIndianNumber($waMetrics['incoming'])],
                ['label' => 'Outgoing', 'value' => yrFormatIndianNumber($waMetrics['outgoing'])],
                ['label' => 'Read Rate', 'value' => $waMetrics['read_rate_pct'] . '%'],
            ];
        }

        $slides[] = [
            'id'        => 'engagement',
            'chapter'   => 'Velocity',
            'emoji'     => '⚡',
            'icon'      => 'fi fi-rr-bolt',
            'theme'     => 'cyan',
            'eyebrow'   => $isPersonalAgentScope ? 'Your Effort & Speed' : 'Response & Engagement',
            'title'     => $isPersonalAgentScope
                ? ($hasNotes ? 'Your Follow-Up Hustle' : 'Your Messaging Pulse')
                : ($hasNotes ? 'Team Follow-up Velocity' : 'WhatsApp Engagement'),
            'heroValue' => $heroEng,
            'heroUnit'  => $isPersonalAgentScope && $hasNotes ? 'Personal Touchpoints Logged' : $unitEng,
            'subtitle'  => $subEng,
            'delta'     => ($aleyaMetrics !== null && $aleyaMetrics['top_agent'] !== null)
                ? ('🏆 Top Closer: ' . $aleyaMetrics['top_agent']['name'])
                : ($isPersonalAgentScope && $enqMetrics['task_rate_pct'] > 0
                    ? ('✅ ' . $enqMetrics['task_rate_pct'] . '% Tasks Completed')
                    : ($hasWa && $hasNotes ? ('💬 ' . yrFormatIndianNumber($waMetrics['total_messages']) . ' WA Msgs') : ($waMetrics['read_rate_pct'] > 0 ? $waMetrics['read_rate_pct'] . '% Read Rate' : null))),
            'deltaType' => 'info',
            'stats'     => array_slice($engStats, 0, 3),
            'chart'     => null,
        ];
    }

    // Dedicated WhatsApp Pulse Slide if both CRM Engagement AND WhatsApp have substantial activity
    if ($waMetrics['total_messages'] >= 100 && ($enqMetrics['notes_count'] > 0 || $primaryMode === 'control_panel')) {
        $replyRatio = $waMetrics['incoming'] > 0 ? round($waMetrics['outgoing'] / $waMetrics['incoming'], 1) : 0;
        $waStats = [
            ['label' => 'Inbound', 'value' => yrFormatIndianNumber($waMetrics['incoming'])],
            ['label' => 'Outbound', 'value' => yrFormatIndianNumber($waMetrics['outgoing'])],
            ['label' => ($aleyaMetrics !== null && $aleyaMetrics['wa_link_rate_pct'] > 0) ? 'CRM Linked' : 'Read Rate', 'value' => ($aleyaMetrics !== null && $aleyaMetrics['wa_link_rate_pct'] > 0) ? ($aleyaMetrics['wa_link_rate_pct'] . '%') : ($waMetrics['read_rate_pct'] . '%')],
        ];

        $slides[] = [
            'id'        => 'whatsapp',
            'chapter'   => 'WhatsApp',
            'emoji'     => '💬',
            'icon'      => 'ri-whatsapp-line',
            'theme'     => 'emerald',
            'eyebrow'   => 'Messaging Pulse',
            'title'     => 'WhatsApp Conversations',
            'heroValue' => yrFormatIndianNumber($waMetrics['total_messages']),
            'heroUnit'  => 'Messages Exchanged',
            'subtitle'  => ($aleyaMetrics !== null && $aleyaMetrics['wa_link_rate_pct'] > 0)
                ? yrFormatIndianNumber($waMetrics['active_chats']) . " chats • {$aleyaMetrics['wa_link_rate_pct']}% synced to CRM leads"
                : yrFormatIndianNumber($waMetrics['active_chats']) . " active chats • {$waMetrics['read_rate_pct']}% read rate",
            'delta'     => $replyRatio > 0 ? "⚡ {$replyRatio}x Outbound/Inbound" : null,
            'deltaType' => 'info',
            'stats'     => $waStats,
            'chart'     => [
                'type'   => 'bars',
                'labels' => $monthNames,
                'values' => $waMetrics['monthly'],
            ],
        ];
    }

    // Slide 6: Acquisition Channels & Catalog Footprint
    if (!empty($enqMetrics['sources']) || $catalogMetrics['tour_packages_added'] > 0 || $catalogMetrics['products_added'] > 0 || $catalogMetrics['posts_published'] > 0 || $catalogMetrics['marble_blocks_added'] > 0 || $eventMetrics['events_total'] > 0) {
        $topSrc = $enqMetrics['sources'][0] ?? null;
        $chanHero = $topSrc ? $topSrc['name'] : 'Catalog & Content';
        $chanUnit = $topSrc ? "{$topSrc['pct']}% of {$requestedYear} leads" : "Assets shipped in {$requestedYear}";

        $catalogStats = [];
        if ($catalogMetrics['tour_packages_added'] > 0) {
            $catalogStats[] = ['label' => 'New Packages', 'value' => yrFormatIndianNumber($catalogMetrics['tour_packages_added'])];
        }
        if ($catalogMetrics['products_added'] > 0) {
            $catalogStats[] = ['label' => 'New Products', 'value' => yrFormatIndianNumber($catalogMetrics['products_added'])];
        }
        if ($catalogMetrics['posts_published'] > 0) {
            $catalogStats[] = ['label' => 'Posts', 'value' => yrFormatIndianNumber($catalogMetrics['posts_published'])];
        }
        if ($catalogMetrics['marble_blocks_added'] > 0) {
            $catalogStats[] = ['label' => 'Marble Blocks', 'value' => yrFormatIndianNumber($catalogMetrics['marble_blocks_added'])];
        }
        if ($eventMetrics['events_total'] > 0) {
            $catalogStats[] = ['label' => 'Events', 'value' => yrFormatIndianNumber($eventMetrics['events_total'])];
        }
        if ($catalogMetrics['analytics_hits'] > 0 && count($catalogStats) < 3) {
            $catalogStats[] = ['label' => 'Link Hits', 'value' => yrFormatIndianNumber($catalogMetrics['analytics_hits'])];
        }
        if (empty($catalogStats) && !empty($enqMetrics['sources'])) {
            foreach (array_slice($enqMetrics['sources'], 0, 3) as $sItem) {
                $catalogStats[] = ['label' => $sItem['name'], 'value' => $sItem['pct'] . '%'];
            }
        }

        $slides[] = [
            'id'        => 'channels',
            'chapter'   => 'Channels',
            'emoji'     => '🎯',
            'icon'      => 'fi fi-rr-bullseye-arrow',
            'theme'     => 'rose',
            'eyebrow'   => 'Growth Sources',
            'title'     => $topSrc ? '#1 Growth Channel' : 'Catalog Footprint',
            'heroValue' => $chanHero,
            'heroUnit'  => $chanUnit,
            'subtitle'  => !empty($enqMetrics['sources']) ? 'Your strongest lead acquisition channels' : "Published & tracked in {$requestedYear}",
            'delta'     => count($enqMetrics['sources']) > 1 ? ('📡 ' . count($enqMetrics['sources']) . ' Active Channels') : null,
            'deltaType' => 'info',
            'stats'     => array_slice($catalogStats, 0, 3),
            'chart'     => !empty($enqMetrics['sources']) ? [
                'type'  => 'progress',
                'items' => array_slice($enqMetrics['sources'], 0, 4),
            ] : null,
        ];
    }

    // Slide 7: Persona & Finale Scorecard (Employee-focused motivation when !$canViewMoney)
    if ($isEmployeeRecap) {
        if ($isPersonalAgentScope && ($enqMetrics['confirmed'] >= 25 || ($enqMetrics['conversion_rate'] >= 18 && $enqMetrics['total'] >= 15))) {
            $personaTitle = 'Elite Deal Closer';
            $personaSub   = "You converted {$enqMetrics['conversion_rate']}% of your pipeline into {$enqMetrics['confirmed']} wins";
        } elseif ($isPersonalAgentScope && ($enqMetrics['fast_response_pct'] >= 65 || ($enqMetrics['avg_response_mins'] > 0 && $enqMetrics['avg_response_mins'] <= 90))) {
            $personaTitle = 'Lightning Responder';
            $personaSub   = "Reached {$enqMetrics['fast_response_pct']}% of clients within 24h all year";
        } elseif ($isPersonalAgentScope && $enqMetrics['task_rate_pct'] >= 75 && $enqMetrics['tasks_completed'] >= 10) {
            $personaTitle = 'Execution Champion';
            $personaSub   = "Completed {$enqMetrics['tasks_completed']} tasks with a {$enqMetrics['task_rate_pct']}% follow-through rate";
        } elseif ($isPersonalAgentScope && ($enqMetrics['notes_count'] + $enqMetrics['tasks_total']) >= 100) {
            $personaTitle = 'Relentless Hustler';
            $personaSub   = yrFormatIndianNumber($enqMetrics['notes_count'] + $enqMetrics['tasks_total']) . " follow-up touchpoints logged across {$requestedYear}";
        } elseif ($waMetrics['total_messages'] >= 500) {
            $personaTitle = 'Customer Connector';
            $personaSub   = 'Built strong client relationships across active conversations';
        } elseif ($primaryMode === 'orders') {
            $personaTitle = $orderMetrics['fulfillment_rate'] >= 75 ? 'Fulfillment Pro' : 'Operations Driver';
            $personaSub   = "{$orderMetrics['fulfillment_rate']}% order fulfillment across {$requestedYear}";
        } else {
            $personaTitle = 'Rising Star';
            $personaSub   = "Making consistent impact across {$requestedYear} — keep pushing forward!";
        }
    } else {
        $personaTitle = 'Digital Trailblazer';
        $personaSub   = "Consistent multi-channel momentum throughout {$requestedYear}";
        if ($primaryMode === 'control_panel') {
            $personaTitle = 'Ecosystem Architect';
            $personaSub   = 'Orchestrating apps, client sites & platform scale';
        } elseif ($primaryMode === 'spa') {
            $personaTitle = 'Wellness Sanctuary';
            $personaSub   = 'High repeat member loyalty & curated care hours';
        } elseif ($primaryMode === 'orders') {
            $personaTitle = $orderMetrics['fulfillment_rate'] >= 75 ? 'Fulfillment Machine' : 'Commerce Powerhouse';
            $personaSub   = "{$orderMetrics['fulfillment_rate']}% order fulfillment across {$requestedYear}";
        } elseif ($enqMetrics['conversion_rate'] >= 15) {
            $personaTitle = 'High-Velocity Closer';
            $personaSub   = "{$enqMetrics['conversion_rate']}% enquiry-to-confirmed conversion rate";
        } elseif ($waMetrics['total_messages'] >= 1000) {
            $personaTitle = 'Conversational Powerhouse';
            $personaSub   = 'Driving customer relationships via real-time messaging';
        } elseif ($enqMetrics['total'] >= 1000) {
            $personaTitle = 'Omnichannel Magnet';
            $personaSub   = 'High-volume lead generation across digital touchpoints';
        }
    }

    $finaleStats = [
        ['label' => $coverHeroUnit, 'value' => $coverHeroVal],
    ];
    if ($canViewMoney && $savingsMetrics['money_saved'] > 0) {
        $finaleStats[] = ['label' => 'Est. Saved', 'value' => $savingsMetrics['money_saved_fmt']];
    } elseif (!$canViewMoney && $isPersonalAgentScope && $enqMetrics['conversion_rate'] > 0) {
        $finaleStats[] = ['label' => 'Win Rate', 'value' => $enqMetrics['conversion_rate'] . '%'];
    } else {
        $finaleStats[] = ['label' => 'Golden Month', 'value' => $peakMonthDisp];
    }
    if ($savingsMetrics['hours_saved'] > 0) {
        $finaleStats[] = ['label' => 'Time Saved', 'value' => $savingsMetrics['hours_saved_fmt']];
    } elseif ($canViewMoney && $revMetrics['total'] > 0) {
        $finaleStats[] = ['label' => 'Revenue', 'value' => yrFormatCompactCurrency($revMetrics['total'])];
    } elseif ($canViewMoney && $enqMetrics['quotes_value'] > 0) {
        $finaleStats[] = ['label' => 'Quotes Sent', 'value' => yrFormatCompactCurrency($enqMetrics['quotes_value'])];
    } elseif (!$canViewMoney && ($enqMetrics['notes_count'] + $enqMetrics['tasks_completed']) > 0) {
        $finaleStats[] = ['label' => 'Follow-ups', 'value' => yrFormatIndianNumber($enqMetrics['notes_count'] + $enqMetrics['tasks_completed'])];
    } else {
        $finaleStats[] = ['label' => 'App', 'value' => $appTitle];
    }

    $summaryHeaderLabel = ($isPersonalAgentScope && $employeeName !== '')
        ? "✨ {$employeeName} ({$siteName}) — {$requestedYear} Performance Recap"
        : "✨ {$siteName} — {$requestedYear} " . ($isEmployeeRecap ? 'Performance Recap' : 'Business Recap') . " ({$appTitle})";
    $summaryLines = [$summaryHeaderLabel];
    if ($clientInfo['joined_label'] !== 'N/A') {
        $summaryLines[] = $isPersonalAgentScope
            ? "🎂 Team Member since {$clientInfo['joined_label']} ({$clientInfo['tenure_label']})"
            : "🎂 Joined: {$clientInfo['joined_label']} ({$clientInfo['tenure_label']} together)";
    }
    $summaryLines[] = "🚀 {$coverHeroUnit}: {$coverHeroVal}" . ($coverDelta !== null ? " (" . ($coverDelta >= 0 ? '+' : '') . "{$coverDelta}% vs {$prevYear})" : "");
    if ($canViewMoney && $savingsMetrics['hours_saved'] > 0) {
        $summaryLines[] = "💰 Est. Saved: {$savingsMetrics['money_saved_fmt']} & ~{$savingsMetrics['hours_saved_fmt']} ({$savingsMetrics['workdays_saved']} workdays)";
    } elseif ($savingsMetrics['hours_saved'] > 0) {
        $summaryLines[] = "⏱️ Time Reclaimed: ~{$savingsMetrics['hours_saved_fmt']} ({$savingsMetrics['workdays_saved']} workdays)";
    }
    $summaryLines[] = "🔥 Golden Month: {$peakMonthDisp}" . ($peakInfo['best_weekday'] !== 'N/A' ? " | Best Day: {$peakInfo['best_weekday']}" : "");
    if ($canViewMoney && $revMetrics['total'] > 0) {
        $summaryLines[] = "💸 Verified Revenue: " . yrFormatCompactCurrency($revMetrics['total']);
    } elseif ($canViewMoney && $enqMetrics['quotes_value'] > 0) {
        $summaryLines[] = "💸 Quotes Dispatched: " . yrFormatCompactCurrency($enqMetrics['quotes_value']) . " ({$enqMetrics['quotes_count']} quotes)";
    } elseif (!$canViewMoney && $enqMetrics['quotes_count'] > 0) {
        $summaryLines[] = "📄 Quotes Dispatched: " . yrFormatIndianNumber($enqMetrics['quotes_count']);
    }
    if ($aleyaMetrics !== null && $aleyaMetrics['itineraries_generated'] > 0) {
        $summaryLines[] = "🧭 Itineraries Built: " . yrFormatIndianNumber($aleyaMetrics['itineraries_generated']);
    }
    if ($aleyaMetrics !== null && !empty($aleyaMetrics['top_subjects'][0]['name'])) {
        $summaryLines[] = "✈️ #1 Requested Trip: " . $aleyaMetrics['top_subjects'][0]['name'];
    }
    if ($waMetrics['total_messages'] > 0) {
        $summaryLines[] = "💬 WhatsApp Pulse: " . yrFormatIndianNumber($waMetrics['total_messages']) . " msgs ({$waMetrics['read_rate_pct']}% read rate)";
    }
    $summaryLines[] = "🏆 {$requestedYear} Badge: {$personaTitle}";

    // Build proud product intro + ecosystem website links for card & full-story sharing
    $appIntroMap = [
        'aleya'      => 'Aleya is an AI-ready Travel CRM & Smart Itinerary ERP built to help travel businesses capture leads, craft itineraries, and close trips faster.',
        'ecommerce'  => 'Blumox Commerce powers modern online storefronts, order workflows, and automated customer engagement.',
        'ecom_gift'  => 'Blumox Gifting Commerce streamlines curated catalogs, seamless gifting orders, and fulfillment workflows.',
        'spa'        => 'Blumox Wellness Suite simplifies client memberships, visit tracking, and personalized care.',
        'events'     => 'Blumox Events Platform automates ticketing, attendee seating, and live workshop operations.',
        'logistics'  => 'Blumox Logistics streamlines shipments, dispatch tracking, and end-to-end order fulfillment.',
        'ims_marble' => 'Blumox Inventory & Marble ERP manages stone blocks, showroom inquiries, and billing at scale.',
    ];
    $resolvedAppIntro = $appIntroDb !== ''
        ? $appIntroDb
        : ($appIntroMap[$appPath] ?? "{$appTitle} is an all-in-one cloud business automation platform by Blumox Technologies.");

    $storyBaseOrigin = '';
    if ($originOverride !== '') {
        $storyBaseOrigin = rtrim($originOverride, '/');
    } elseif (!empty($_SERVER['HTTP_HOST'])) {
        $isHttpsReq = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
            || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https');
        $storyBaseOrigin = ($isHttpsReq ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'];
    } elseif ($sitePublicUrl !== '') {
        $storyBaseOrigin = rtrim($sitePublicUrl, '/');
    }

    $creditName   = (defined('CREDIT') && trim((string) CREDIT) !== '') ? trim((string) CREDIT) : 'Blumox Technologies';
    $creditUrlRaw = (defined('CREDIT_URL') && trim((string) CREDIT_URL) !== '') ? trim((string) CREDIT_URL) : 'https://blumox.com';
    $creditHost   = parse_url($creditUrlRaw, PHP_URL_HOST);
    $creditDomain = $creditHost ? preg_replace('/^www\./i', '', $creditHost) : 'blumox.com';
    $creditUrl    = 'https://' . $creditDomain;

    $ecosystemLinks = [
        [
            'label' => $creditName,
            'url'   => $creditUrl,
            'tag'   => 'Credit',
        ],
    ];

    $shareIntroBlock = "✨ Powered by {$appTitle} ({$creditName}) — {$resolvedAppIntro}";
    $shareLinkLines  = ["🌐 {$creditName}: {$creditUrl}"];

    $storyToken = yrSignStoryToken($siteId, $requestedYear, $isPersonalAgentScope ? $userId : 0, $accessType);
    $publicStoryUrl = ($storyBaseOrigin !== '' ? $storyBaseOrigin : '') . '/story/' . $storyToken . '/';

    $shareFooterText = $shareIntroBlock . "\n\n" . implode("\n", $shareLinkLines);
    $fullStoryShareFooter = "🔗 Open Interactive Web Story: {$publicStoryUrl}\n\n" . $shareFooterText;

    $shareMeta = [
        'product_intro'      => $resolvedAppIntro,
        'platform_intro'     => "Built with {$creditName}.",
        'credit_name'        => $creditName,
        'credit_domain'      => $creditDomain,
        'credit_url'         => $creditUrl,
        'site_url'           => $sitePublicUrl,
        'primary_url'        => $publicStoryUrl,
        'public_story_url'   => $publicStoryUrl,
        'public_story_token' => $storyToken,
        'links'              => $ecosystemLinks,
        'footer_caption'     => $shareFooterText,
    ];

    $slides[] = [
        'id'          => 'finale',
        'chapter'     => 'Persona',
        'emoji'       => '🏆',
        'icon'        => 'fi fi-rr-trophy',
        'theme'       => 'midnight',
        'eyebrow'     => $isPersonalAgentScope ? "{$requestedYear} Performance Badge" : "{$requestedYear} Business Persona",
        'title'       => $personaTitle,
        'heroValue'   => (string) $requestedYear,
        'heroUnit'    => $clientInfo['tenure_badge'] !== '' ? $clientInfo['tenure_badge'] : 'Year in Review Complete',
        'subtitle'    => $personaSub,
        'delta'       => '🎉 Keep Crushing ' . ($requestedYear + 1),
        'deltaType'   => 'up',
        'stats'       => array_slice($finaleStats, 0, 3),
        'chart'       => null,
        'isFinale'    => true,
        'shareText'   => implode("\n", $summaryLines) . "\n\n" . $fullStoryShareFooter,
    ];

    // Attach per-card ready-to-share caption (with product intro + all website links) to every slide
    foreach ($slides as $sIdx => $sItem) {
        if (!empty($sItem['shareText'])) {
            continue;
        }
        $sEmoji = $sItem['emoji'] ?? '✨';
        $sHead  = ($isPersonalAgentScope && $employeeName !== '')
            ? "{$sEmoji} {$employeeName} ({$siteName}) — {$requestedYear} {$sItem['chapter']} Recap"
            : "{$sEmoji} {$siteName} — {$requestedYear} {$sItem['chapter']} Recap ({$appTitle})";
        $cardLines = [
            $sHead,
            "📌 {$sItem['title']}: {$sItem['heroValue']}" . (!empty($sItem['heroUnit']) ? " {$sItem['heroUnit']}" : ''),
        ];
        if (!empty($sItem['subtitle'])) {
            $cardLines[] = $sItem['subtitle'];
        }
        if (!empty($sItem['stats']) && is_array($sItem['stats'])) {
            $statParts = [];
            foreach (array_slice($sItem['stats'], 0, 3) as $stItem) {
                $statParts[] = "{$stItem['label']}: {$stItem['value']}";
            }
            if (!empty($statParts)) {
                $cardLines[] = '📊 ' . implode(' | ', $statParts);
            }
        }
        $cardLink = $sIdx === 0 ? $publicStoryUrl : ($publicStoryUrl . '?slide=' . $sIdx);
        $slides[$sIdx]['shareText'] = implode("\n", $cardLines) . "\n\n🔗 View Story Card: {$cardLink}\n\n" . $shareFooterText;
    }

    $stripChips = [
        ['label' => $coverHeroUnit, 'value' => $coverHeroVal],
    ];
    if ($canViewMoney && $savingsMetrics['hours_saved'] > 0) {
        $stripChips[] = ['label' => 'Est. Saved', 'value' => $savingsMetrics['money_saved_fmt'] . ' • ' . $savingsMetrics['hours_saved_fmt']];
    } elseif (!$canViewMoney && $isPersonalAgentScope && $enqMetrics['conversion_rate'] > 0) {
        $stripChips[] = ['label' => 'Win Rate', 'value' => $enqMetrics['conversion_rate'] . '%'];
    } elseif (!$canViewMoney && $savingsMetrics['hours_saved'] > 0) {
        $stripChips[] = ['label' => 'Time Reclaimed', 'value' => $savingsMetrics['hours_saved_fmt']];
    } elseif ($canViewMoney && $revMetrics['total'] > 0) {
        $stripChips[] = ['label' => 'Revenue', 'value' => yrFormatCompactCurrency($revMetrics['total'])];
    } elseif ($waMetrics['total_messages'] > 0) {
        $stripChips[] = ['label' => 'WhatsApp', 'value' => yrFormatIndianNumber($waMetrics['total_messages'])];
    }
    if ($aleyaMetrics !== null && $aleyaMetrics['itineraries_generated'] > 0) {
        $stripChips[] = ['label' => 'Itineraries', 'value' => yrFormatIndianNumber($aleyaMetrics['itineraries_generated'])];
    } elseif (!$canViewMoney && ($enqMetrics['notes_count'] + $enqMetrics['tasks_completed']) > 0) {
        $stripChips[] = ['label' => 'Follow-ups', 'value' => yrFormatIndianNumber($enqMetrics['notes_count'] + $enqMetrics['tasks_completed'])];
    } elseif ($peakMonthDisp !== 'Building Up') {
        $stripChips[] = ['label' => 'Golden Month', 'value' => $peakMonthDisp];
    } elseif ($enqMetrics['confirmed'] > 0 || $orderMetrics['fulfilled'] > 0) {
        $stripChips[] = ['label' => 'Confirmed', 'value' => yrFormatIndianNumber($enqMetrics['confirmed'] ?: $orderMetrics['fulfilled'])];
    }
    $stripChips = array_slice($stripChips, 0, 3);



    return [
        'year'            => $requestedYear,
        'prev_year'       => $prevYear,
        'available_years' => $isPublicView ? [$requestedYear] : [$currentYear, $currentYear - 1],
        'site_id'         => $siteId,
        'site_name'       => $siteName,
        'site_icon'       => $siteIconUrl,
        'app_path'        => $appPath,
        'app_title'       => $appTitle,
        'primary_mode'    => $primaryMode,
        'user_role'       => $accessType,
        'can_view_money'  => $canViewMoney,
        'employee_mode'   => $isEmployeeRecap,
        'employee_name'   => $employeeName,
        'public_view'     => $isPublicView,
        'client'          => $clientInfo,
        'share_meta'      => $shareMeta,
        'savings'         => $savingsMetrics,
        'persona'         => [
            'title'    => $personaTitle,
            'subtitle' => $personaSub,
        ],
        'highlights'      => [
            'primary_label' => $coverHeroUnit,
            'primary_value' => $coverHeroVal,
            'primary_delta' => $coverDelta,
            'peak_month'    => $peakMonthDisp,
            'best_weekday'  => $peakInfo['best_weekday'],
            'chips'         => $stripChips,
        ],
        'metrics'         => [
            'enquiries'     => $enqMetrics,
            'revenue'       => $canViewRevenue ? $revMetrics : null,
            'orders'        => $orderMetrics,
            'spa'           => $spaMetrics,
            'events'        => $eventMetrics,
            'whatsapp'      => $waMetrics,
            'catalog'       => $catalogMetrics,
            'control_panel' => $cpMetrics,
            'aleya'         => $aleyaMetrics,
        ],
        'slides'          => $slides,
    ];

    }
}
