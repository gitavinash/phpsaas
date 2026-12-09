<?php

/**
 * V3 Website Sliders & Banners Management API Endpoint
 * Path: /api/v3/appearance/sliders.php
 * Route: /api/v3/appearance/sliders/
 */

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$docRoot = !empty($_SERVER['DOCUMENT_ROOT']) ? rtrim((string) $_SERVER['DOCUMENT_ROOT'], '/') : dirname(__DIR__, 3);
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

$isPrivilegedUser = in_array($accessType, ['administrator', 'admin', 'superadmin', 'operations', 'owner', 'author'], true);

function slApiRespond(int $httpCode, array $payload): void
{
    http_response_code($httpCode);
    echo json_encode($payload);
    exit;
}

if ($siteId <= 0) {
    slApiRespond(400, ['status' => 'error', 'msg' => 'Invalid website context.']);
}

$slideTable = $tblPrefix . 'slide';

// Ensure cta1_style column exists (matches legacy auto-migration)
$colRes = @mysqli_query($connection, "SHOW COLUMNS FROM `{$slideTable}` LIKE 'cta1_style'");
if ($colRes && mysqli_num_rows($colRes) === 0) {
    @mysqli_query($connection, "ALTER TABLE `{$slideTable}` ADD `cta1_style` VARCHAR(50) DEFAULT 'solid' AFTER `cta1_text_color`");
}

function slNormalizeSlideRow(array $row): array
{
    $id = (int) ($row['slide_id'] ?? 0);
    return [
        'slide_id'          => $id,
        'encoded_id'        => base64_encode((string) $id),
        'feature_image'     => (string) ($row['slide_image'] ?? ''),
        'slider_device'     => strtolower((string) ($row['slider_device'] ?? 'desktop')) === 'mobile' ? 'mobile' : 'desktop',
        'title'             => (string) ($row['slide_title'] ?? ''),
        'slide_subtitle'    => (string) ($row['slide_subtitle'] ?? ''),
        'description'       => (string) ($row['slide_description'] ?? ''),
        'link'              => (string) ($row['slide_link'] ?? ''),
        'link2'             => (string) ($row['slide_link2'] ?? ''),
        'cta'               => (string) ($row['slider_cta'] ?? ''),
        'cta2'              => (string) ($row['slider_cta2'] ?? ''),
        'slide_alignment'   => in_array(($row['slide_alignment'] ?? ''), ['left', 'center', 'right'], true) ? $row['slide_alignment'] : 'center',
        'slide_overlay'     => ((int) ($row['slide_overlay'] ?? 0) === 1) ? 1 : 0,
        'cta1_bg_color'     => (string) ($row['cta1_bg_color'] ?: '#F5D154'),
        'cta1_text_color'   => (string) ($row['cta1_text_color'] ?: '#1E293B'),
        'cta1_style'        => ($row['cta1_style'] ?? '') === 'outline' ? 'outline' : 'solid',
        'cta2_bg_color'     => (string) ($row['cta2_bg_color'] ?: '#ffffff'),
        'cta2_text_color'   => (string) ($row['cta2_text_color'] ?: '#1e293b'),
        'cta2_style'        => ($row['cta2_style'] ?? '') === 'solid' ? 'solid' : 'outline',
    ];
}

function slDecodeId($raw): int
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

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

if ($method === 'GET') {
    $slides = [];
    $sqlList = "SELECT slide_id, slide_image, slider_device, slide_title, slide_subtitle, slide_description, slide_link, slide_link2, slider_cta, slider_cta2, slide_alignment, slide_overlay, cta1_bg_color, cta1_text_color, cta1_style, cta2_style, cta2_bg_color, cta2_text_color
                FROM `{$slideTable}`
                WHERE slide_status = 1 AND slide_site_id = {$siteId}
                ORDER BY slide_id DESC";
    $res = @mysqli_query($connection, $sqlList);
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $slides[] = slNormalizeSlideRow($row);
        }
    }

    $activeSlide = null;
    if (!empty($_GET['sliderId'])) {
        $reqId = slDecodeId($_GET['sliderId']);
        if ($reqId > 0) {
            foreach ($slides as $item) {
                if ((int) $item['slide_id'] === $reqId) {
                    $activeSlide = $item;
                    break;
                }
            }
            if ($activeSlide === null) {
                slApiRespond(404, ['status' => 'error', 'msg' => 'Slide not found.', 'data' => ['slides' => $slides]]);
            }
        }
    }

    slApiRespond(200, [
        'status' => 200,
        'data'   => [
            'slides' => $slides,
            'slide'  => $activeSlide,
        ],
    ]);
}

if ($method === 'POST') {
    if (!$isPrivilegedUser) {
        slApiRespond(403, ['status' => 'error', 'msg' => 'You do not have permission to manage sliders.']);
    }

    $action = strtolower(trim((string) ($_POST['action'] ?? 'save')));

    if ($action === 'delete') {
        $targetId = slDecodeId($_POST['id'] ?? ($_POST['sliderId'] ?? ''));
        if ($targetId <= 0) {
            slApiRespond(400, ['status' => 'error', 'msg' => 'Invalid slide ID.']);
        }

        $chk = @mysqli_query($connection, "SELECT slide_id FROM `{$slideTable}` WHERE slide_site_id = {$siteId} AND slide_id = {$targetId} LIMIT 1");
        if (!$chk || mysqli_num_rows($chk) === 0) {
            slApiRespond(404, ['status' => 'error', 'msg' => 'Slide not found or access denied.']);
        }

        @mysqli_query($connection, 'START TRANSACTION');
        $delOk = @mysqli_query($connection, "DELETE FROM `{$slideTable}` WHERE slide_id = {$targetId} AND slide_site_id = {$siteId}");
        if ($delOk) {
            @mysqli_query($connection, 'COMMIT');
            slApiRespond(200, ['status' => 200, 'msg' => 'Slide deleted successfully.']);
        }

        @mysqli_query($connection, 'ROLLBACK');
        slApiRespond(500, ['status' => 'error', 'msg' => 'Unable to delete slide.']);
    }

    // Save / Update slide
    $sliderId      = slDecodeId($_POST['sliderId'] ?? '');
    $existingImage = trim((string) ($_POST['existingFeatureImage'] ?? ''));
    $featureImage  = $existingImage;

    $hasUploadedFile = (isset($_FILES['featureImage']) && isset($_FILES['featureImage']['error']) && (int) $_FILES['featureImage']['error'] === UPLOAD_ERR_OK);
    if ($hasUploadedFile) {
        $ext = strtolower(pathinfo((string) $_FILES['featureImage']['name'], PATHINFO_EXTENSION));
        $mime = strtolower((string) ($_FILES['featureImage']['type'] ?? ''));
        $allowedExt = ['png', 'gif', 'jpg', 'jpeg'];
        $allowedMime = ['image/png', 'image/gif', 'image/jpg', 'image/jpeg', 'image/pjpeg', 'image/x-png'];

        if (!in_array($ext, $allowedExt, true) || (!empty($mime) && !in_array($mime, $allowedMime, true))) {
            slApiRespond(400, ['status' => 400, 'msg' => 'Unsupported image format. Please upload PNG, JPG, JPEG, or GIF.']);
        }

        // Normalize browser image/x-png or image/pjpeg before invoking IMAGE_UPLOADER
        if ($mime === 'image/x-png') {
            $_FILES['featureImage']['type'] = 'image/png';
        } elseif ($mime === 'image/pjpeg') {
            $_FILES['featureImage']['type'] = 'image/jpeg';
        }

        require_once IMAGE_UPLOADER;
    }

    if ($featureImage === '') {
        slApiRespond(400, ['status' => 400, 'msg' => 'Please select a slide background image.']);
    }

    $title          = trim((string) ($_POST['title'] ?? ''));
    $subtitle       = trim((string) ($_POST['slide_subtitle'] ?? ''));
    $description    = trim((string) ($_POST['description'] ?? ''));
    $cta1           = trim((string) ($_POST['cta'] ?? ''));
    $link1          = trim((string) ($_POST['link'] ?? ''));
    $cta1Bg         = trim((string) ($_POST['cta1_bg_color'] ?? '#F5D154'));
    $cta1Text       = trim((string) ($_POST['cta1_text_color'] ?? '#1E293B'));
    $cta1Style      = (trim((string) ($_POST['cta1_style'] ?? 'solid')) === 'outline') ? 'outline' : 'solid';
    $cta2           = trim((string) ($_POST['cta2'] ?? ''));
    $link2          = trim((string) ($_POST['link2'] ?? ''));
    $cta2Bg         = trim((string) ($_POST['cta2_bg_color'] ?? '#ffffff'));
    $cta2Text       = trim((string) ($_POST['cta2_text_color'] ?? '#1e293b'));
    $cta2Style      = (trim((string) ($_POST['cta2_style'] ?? 'outline')) === 'solid') ? 'solid' : 'outline';
    $device         = (strtolower(trim((string) ($_POST['device'] ?? 'desktop'))) === 'mobile') ? 'mobile' : 'desktop';
    $alignmentRaw   = strtolower(trim((string) ($_POST['slide_alignment'] ?? 'center')));
    $alignment      = in_array($alignmentRaw, ['left', 'center', 'right'], true) ? $alignmentRaw : 'center';
    $overlay        = ((int) ($_POST['slide_overlay'] ?? 1) === 1) ? 1 : 0;

    $eImg       = mysqli_real_escape_string($connection, $featureImage);
    $eTitle     = mysqli_real_escape_string($connection, $title);
    $eSub       = mysqli_real_escape_string($connection, $subtitle);
    $eDesc      = mysqli_real_escape_string($connection, $description);
    $eLink1     = mysqli_real_escape_string($connection, $link1);
    $eLink2     = mysqli_real_escape_string($connection, $link2);
    $eCta1      = mysqli_real_escape_string($connection, $cta1);
    $eCta2      = mysqli_real_escape_string($connection, $cta2);
    $eDevice    = mysqli_real_escape_string($connection, $device);
    $eAlign     = mysqli_real_escape_string($connection, $alignment);
    $eCta1Bg    = mysqli_real_escape_string($connection, $cta1Bg);
    $eCta1Text  = mysqli_real_escape_string($connection, $cta1Text);
    $eCta1Style = mysqli_real_escape_string($connection, $cta1Style);
    $eCta2Bg    = mysqli_real_escape_string($connection, $cta2Bg);
    $eCta2Text  = mysqli_real_escape_string($connection, $cta2Text);
    $eCta2Style = mysqli_real_escape_string($connection, $cta2Style);

    if ($sliderId > 0) {
        $chk = @mysqli_query($connection, "SELECT slide_id FROM `{$slideTable}` WHERE slide_id = {$sliderId} AND slide_site_id = {$siteId} LIMIT 1");
        if (!$chk || mysqli_num_rows($chk) === 0) {
            slApiRespond(404, ['status' => 404, 'msg' => 'Slide not found or access denied.']);
        }
        $sql = "UPDATE `{$slideTable}` SET
                    slide_image = '{$eImg}',
                    slide_title = '{$eTitle}',
                    slide_subtitle = '{$eSub}',
                    slide_description = '{$eDesc}',
                    slide_link = '{$eLink1}',
                    slide_link2 = '{$eLink2}',
                    slider_device = '{$eDevice}',
                    slider_cta = '{$eCta1}',
                    slider_cta2 = '{$eCta2}',
                    slide_alignment = '{$eAlign}',
                    slide_overlay = {$overlay},
                    cta1_bg_color = '{$eCta1Bg}',
                    cta1_text_color = '{$eCta1Text}',
                    cta1_style = '{$eCta1Style}',
                    cta2_style = '{$eCta2Style}',
                    cta2_bg_color = '{$eCta2Bg}',
                    cta2_text_color = '{$eCta2Text}'
                WHERE slide_id = {$sliderId} AND slide_site_id = {$siteId}";
        $ok = @mysqli_query($connection, $sql);
        if (!$ok) {
            slApiRespond(500, ['status' => 500, 'msg' => 'Unable to update slide.']);
        }
        slApiRespond(200, [
            'status' => 200,
            'msg'    => 'Slide updated successfully.',
            'data'   => ['slide_id' => $sliderId, 'encoded_id' => base64_encode((string) $sliderId)],
        ]);
    }

    $sql = "INSERT INTO `{$slideTable}` (
                slide_site_id, slider_device, slide_image, slide_title, slide_subtitle, slide_description,
                slide_link, slide_link2, slider_cta, slider_cta2, slide_status, slide_alignment, slide_overlay,
                cta1_bg_color, cta1_text_color, cta1_style, cta2_style, cta2_bg_color, cta2_text_color
            ) VALUES (
                {$siteId}, '{$eDevice}', '{$eImg}', '{$eTitle}', '{$eSub}', '{$eDesc}',
                '{$eLink1}', '{$eLink2}', '{$eCta1}', '{$eCta2}', 1, '{$eAlign}', {$overlay},
                '{$eCta1Bg}', '{$eCta1Text}', '{$eCta1Style}', '{$eCta2Style}', '{$eCta2Bg}', '{$eCta2Text}'
            )";
    $ok = @mysqli_query($connection, $sql);
    if (!$ok) {
        slApiRespond(500, ['status' => 500, 'msg' => 'Unable to publish slide.']);
    }

    $newId = (int) mysqli_insert_id($connection);
    slApiRespond(200, [
        'status' => 200,
        'msg'    => 'Slide published successfully.',
        'data'   => ['slide_id' => $newId, 'encoded_id' => base64_encode((string) $newId)],
    ]);
}

slApiRespond(405, ['status' => 'error', 'msg' => 'Method not allowed.']);
