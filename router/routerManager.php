<?php

/** Check physical file is available or not */

$checkPhysicalFile = USER_PATH . str_replace('/', '', ACTIVE_URL);

if (file_exists($checkPhysicalFile)) {

	require_once $checkPhysicalFile;
} else {

	$checkPhysicalPageTemplate = USER_PATH . str_replace('/', '', ACTIVE_URL) . '.php';

	if (file_exists($checkPhysicalPageTemplate)) {

		require_once $checkPhysicalPageTemplate;
	} else {

		/* Search url in link table  */

		if ($checkUrl = mysqli_query($connection, "SELECT link_id, link_url, link_relation_id, link_status, link_type, link_is_featured, link_index, link_creation, link_published, link_modified FROM " . TABLE_PREFIX . "link WHERE link_url='{$url}' AND link_site_id='" . SITE_ID . "' ORDER BY link_modified DESC")) {

			if (mysqli_num_rows($checkUrl) != 0) {

				extract(mysqli_fetch_assoc($checkUrl));

				if ($link_status == 200) {

					if (file_exists(ROUTER . $link_type . '.php')) {

						require_once ROUTER . $link_type . '.php';
					} else {

						echo "{$link_type} router not found";
					}
				} else {
					require_once $link_status . '.php';
				}
			} else {
				if (defined('SITE_APP') && strtolower((string) SITE_APP) === 'landing_page' && !empty($urlStructure[0])) {
					$tblPrefix = defined('TABLE_PREFIX') ? (string) TABLE_PREFIX : 'isw_';
					$escLpSlug = mysqli_real_escape_string($connection, trim((string) $urlStructure[0]));
					$chkLp = @mysqli_query($connection, "SELECT lp_id FROM `{$tblPrefix}landing_page` WHERE lp_site_id = " . (int) SITE_ID . " AND lp_slug = '{$escLpSlug}' AND lp_status = 'published' LIMIT 1");
					if ($chkLp && mysqli_num_rows($chkLp) > 0) {
						require_once ROUTER . 'landing-page.php';
						exit();
					}
				}
				require_once 'pagination.php';
			}
		}
	}
}