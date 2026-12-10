<?php

// Load manifest.json

if (ADMIN_BASE_URL == '/manifest.json') {
	$manifestVer = is_dir(ROOT . '/app/dashboard/v' . $site_dashboard_version . '/default/') ? $site_dashboard_version : 3;
	$manifestFile = ROOT . '/app/dashboard/v' . $manifestVer . '/default/desktop/manifest/' . strtolower(SITE_APP) . '.php';
	if (file_exists($manifestFile)) {
		require_once $manifestFile;
	} elseif (file_exists(ROOT . '/app/dashboard/v' . $manifestVer . '/default/desktop/manifest/default.php')) {
		require_once ROOT . '/app/dashboard/v' . $manifestVer . '/default/desktop/manifest/default.php';
	} else {
		require_once ROOT . '/app/dashboard/v3/default/desktop/manifest/default.php';
	}
	exit();
}

if (ADMIN_BASE_URL == '/sw.js') {
	require_once DASHBOARD_SERVICE_WORKER;
	exit();
}

// SPECIAL OVERRIDE: Visual Page Builder — fullscreen editor
// Serves edit.php as a standalone HTML document,
// bypassing the normal header/footer dashboard wrapping.
// ==========================================================
if (preg_match('#^/editor(?:/|$)#', rtrim(ADMIN_BASE_URL, '/'))) {
	if (defined('DEVELOPMENT_MODE') && DEVELOPMENT_MODE === true && (!isset($_COOKIE['user_type']) || base64_decode($_COOKIE['user_type']) !== 'administrator')) {
		setcookie('user_type', base64_encode('administrator'), time() + 3600, '/');
		header("Location: " . ACTIVE_URL);
		exit();
	}

	$noCodeEditorFile = ROOT . '/app/default/' . USER_TYPE . '/' . SITE_VERSION . '/templates/editor/no_code_editor.php';
	if (file_exists($noCodeEditorFile)) {
		require_once $noCodeEditorFile;
	} else {
		require_once ERROR_404;
		http_response_code(404);
	}
	exit();
}

/* Check user is logged in or not */

require_once LOGIN_CHECK;

/* Checking dashboard user type directory is exits or not */

if ($site_dashboard_version == 1) {

	// Verion 1 theme type it's use in beggining of the project

	$dashboardDirectory = ADMIN_PATH;

	if (!is_dir($dashboardDirectory)) {

		$dashboardDirectory = str_replace('/' . SITE_VERSION . '/', '/desktop/', $dashboardDirectory);
	}
} else {

	// Latest dashboard directory 

	$dashboardDirectory = strtolower(str_replace('/default/', '/' . SITE_APP . '/' . USER_TYPE . '/', ADMIN_PATH));
	$userDashboardDirectory = $dashboardDirectory;
	if (!is_dir($dashboardDirectory)) {
		if (USER_TYPE != 'customer' && USER_TYPE != 'subscriber') {
			$dashboardDirectory = str_replace('/default/', '/default/', ADMIN_PATH);
			$userDashboardDirectory = '';
		}
	}
}

// v2 Request url file path 

$dashboardFilePath = ((isset($type)) ? 'templates' . ADMIN_BASE_URL . $type : ((ADMIN_BASE_URL != '/') ? ltrim(rtrim(ADMIN_BASE_URL, '/'), '/') : 'dashboard')) . '.php';

$dashboardFile = $dashboardDirectory . $dashboardFilePath;

// ==========================================================


if (!file_exists($dashboardFile)) {

	// When dashboard theme need to call file from the default theme directory ( v1 )

	$dashboardFile = ROOT . '/app/default/' . USER_TYPE . '/' . SITE_VERSION . '/' . $dashboardFilePath;

	if (!file_exists($dashboardFile)) {
		$dashboardFile = ROOT . '/app/default/' . USER_TYPE . '/desktop/' . $dashboardFilePath;
	}

	if (!file_exists($dashboardFile)) {
		$dashboardFile = file_exists($dashboardDirectory . '404.php') ? ($dashboardDirectory . '404.php') : ADMIN_ERROR_404;
		http_response_code(404);
	}
}

// User for detect while type of page is load

$postType = explode('/', mysqli_real_escape_string($connection, rtrim(ltrim(ADMIN_BASE_URL, '/'), '/')));
$postType = end($postType);

// html title tag value

$dashboardPageTitle = ucwords(str_replace('/', ' &#8702; ', mysqli_real_escape_string($connection, ((rtrim(ltrim(ADMIN_BASE_URL, '/'), '/') != '') ? rtrim(ltrim(ADMIN_BASE_URL, '/'), '/') : 'Dashboard'))) . ((isset($type)) ? ' &#8702; ' . $type : ''));

// Route-level redirection before loading dashboard header to prevent "headers already sent"
if ($dashboardFilePath === 'billing.php') {
	$params = [];
	if (!empty($_SERVER['QUERY_STRING'])) {
		parse_str($_SERVER['QUERY_STRING'], $params);
	}
	if (!isset($params['status'])) {
		$params['status'] = 'verified';
	}
	$targetUrl = '/dashboard/accounts/?' . http_build_query($params);
	if (!headers_sent()) {
		header("Location: " . $targetUrl, true, 301);
		exit();
	}
}

// Call dashboard theme file header, footer and main required file as per uri

if (is_dir($dashboardDirectory) && file_exists($dashboardDirectory . '/header.php')) {
	require_once $dashboardDirectory . '/header.php';

	// December-only Year Recap Web Story for V1 & V2 dashboards (V3 renders it in its own header/dashboard/footer)
	if ((int) date('n') === 12 && $dashboardFilePath === 'dashboard.php' && !defined('ISW_YEAR_RECAP_RENDERED') && strpos($dashboardDirectory, '/app/dashboard/v3/') === false) {
		$yrSharedBase = ROOT . '/app/dashboard/v3/default/desktop/';
		$yrCssFile    = $yrSharedBase . 'assets/css/year-recap.css';
		$yrJsFile     = $yrSharedBase . 'assets/js/year-recap.js';
		$yrStripFile  = $yrSharedBase . 'dashboard/widgets/year-recap-strip.php';
		$yrDialogFile = $yrSharedBase . 'dashboard/widgets/year-recap-dialog.php';
		if (file_exists($yrCssFile) && file_exists($yrJsFile) && file_exists($yrStripFile) && file_exists($yrDialogFile)) {
			define('ISW_YEAR_RECAP_RENDERED', true);
			$yrCssVer = @filemtime($yrCssFile) ?: time();
			$yrJsVer  = @filemtime($yrJsFile) ?: time();
			echo '<link rel="stylesheet" type="text/css" href="/app/dashboard/v3/default/desktop/assets/css/year-recap.css?v=' . $yrCssVer . '">';
			require_once $yrStripFile;
			require_once $yrDialogFile;
			echo '<script src="/app/dashboard/v3/default/desktop/assets/js/year-recap.js?v=' . $yrJsVer . '" defer></script>';
		}
	}

	require_once $dashboardFile;

	require_once $dashboardDirectory . '/footer.php';
} elseif (defined('ADMIN_ERROR_USER_TYPE_NOT_FOUND') && file_exists(ADMIN_ERROR_USER_TYPE_NOT_FOUND)) {
	require_once ADMIN_ERROR_USER_TYPE_NOT_FOUND;
} elseif (file_exists(ROOT . '/app/dashboard/v3/default/desktop/user_type_not_found.php')) {
	require_once ROOT . '/app/dashboard/v3/default/desktop/user_type_not_found.php';
} else {
	http_response_code(403);
	require_once ERROR_403;
}

exit();
