<?php
header("Content-type: text/css");

$rawThemeColor = isset($site_theme_color) && trim((string)$site_theme_color) !== ''
    ? trim((string)$site_theme_color)
    : (defined('SITE_THEME_COLOUR') ? trim((string)SITE_THEME_COLOUR) : '#4f46e5');

if (!preg_match('/^#[0-9a-fA-F]{3,8}$/', $rawThemeColor)) {
    $rawThemeColor = '#4f46e5';
}

$rawFgColor = isset($site_foreground_color) && trim((string)$site_foreground_color) !== ''
    ? trim((string)$site_foreground_color)
    : '#F1F0F1';
?>
:root {
--theme-color : <?php echo $rawThemeColor; ?>;
--brand-700 : <?php echo $rawThemeColor; ?>;
--foreground-color : <?php echo $rawFgColor; ?>;
}
<?php
exit();
