<?php

require_once MENU_FUNCTIONS;
require_once DATA_FUNCTIONS;
require_once __DIR__ . '/partials/icons.php';
require_once __DIR__ . '/partials/seo-schema.php';

if (!function_exists('safe_html')) {
    function safe_html(?string $str): string
    {
        return htmlspecialchars((string) $str, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('everbloom_menu_branch_has_active')) {
    function everbloom_menu_branch_has_active(array $items): bool
    {
        foreach ($items as $item) {
            if (!is_array($item) || empty($item['label'])) {
                continue;
            }
            $url = (string) ($item['url'] ?? '');
            if ($url !== '' && $url !== '#' && is_menu_active($url)) {
                return true;
            }
            if (!empty($item['children']) && is_array($item['children']) && everbloom_menu_branch_has_active($item['children'])) {
                return true;
            }
        }
        return false;
    }
}

if (!function_exists('render_everbloom_nav_tree')) {
    function render_everbloom_nav_tree(array $items, int $depth = 0, string $idPrefix = 'site-nav'): void
    {
        static $uidCounter = 0;

        foreach ($items as $item) {
            if (!is_array($item) || empty($item['label'])) {
                continue;
            }

            $rawLabel = (string) $item['label'];
            $rawUrl = (string) ($item['url'] ?? '#');
            $label = safe_html($rawLabel);
            $url = safe_html($rawUrl !== '' ? $rawUrl : '#');

            $children = (isset($item['children']) && is_array($item['children'])) ? $item['children'] : [];
            $children = array_values(array_filter($children, function ($child) {
                return is_array($child) && !empty($child['label']);
            }));

            if (!empty($children)) {
                if ($rawUrl !== '' && $rawUrl !== '#') {
                    $normalizedParent = trim((string) parse_url($rawUrl, PHP_URL_PATH), '/');
                    $hasParentTarget = false;
                    foreach ($children as $child) {
                        $childUrl = (string) ($child['url'] ?? '');
                        if ($childUrl === $rawUrl || ($normalizedParent !== '' && trim((string) parse_url($childUrl, PHP_URL_PATH), '/') === $normalizedParent)) {
                            $hasParentTarget = true;
                            break;
                        }
                    }
                    if (!$hasParentTarget) {
                        array_unshift($children, [
                            'label' => 'All ' . $rawLabel,
                            'url' => $rawUrl,
                            'children' => [],
                        ]);
                    }
                }

                $uidCounter++;
                $subId = $idPrefix . '-sub-' . $uidCounter;
                $isBranchActive = ($rawUrl !== '' && $rawUrl !== '#' && is_menu_active($rawUrl))
                    || everbloom_menu_branch_has_active($children);

                if ($depth === 0) {
                    $colsClass = count($children) > 7 ? ' site-dropdown-list--columns' : '';
                    echo '<li class="site-nav-dropdown">';
                    echo '<button type="button" class="site-nav-link site-dropdown-trigger" aria-expanded="false" aria-controls="' . $subId . '" popovertarget="' . $subId . '"' . ($isBranchActive ? ' data-active-branch="true"' : '') . '>';
                    echo '<span>' . $label . '</span>';
                    echo eb_icon('chevron-down', 'eb-icon-sm');
                    echo '</button>';
                    echo '<ul id="' . $subId . '" class="site-dropdown-list' . $colsClass . '">';
                    render_everbloom_nav_tree($children, $depth + 1, $subId);
                    echo '</ul>';
                    echo '</li>';
                } else {
                    echo '<li class="site-subdropdown">';
                    echo '<button type="button" class="site-dropdown-link site-subdropdown-trigger" aria-expanded="false" aria-controls="' . $subId . '"' . ($isBranchActive ? ' data-active-branch="true"' : '') . '>';
                    echo '<span>' . $label . '</span>';
                    echo eb_icon('chevron-down', 'eb-icon-sm');
                    echo '</button>';
                    echo '<ul id="' . $subId . '" class="site-subdropdown-list" hidden>';
                    render_everbloom_nav_tree($children, $depth + 1, $subId);
                    echo '</ul>';
                    echo '</li>';
                }
            } else {
                $isActive = ($rawUrl !== '' && $rawUrl !== '#' && is_menu_active($rawUrl));
                $linkClass = ($depth === 0) ? 'site-nav-link' : 'site-dropdown-link';

                echo '<li>';
                echo '<a href="' . $url . '" class="' . $linkClass . '"' . ($isActive ? ' aria-current="page"' : '') . '>';
                echo $label;
                echo '</a>';
                echo '</li>';
            }
        }
    }
}

$ebLang = defined('SITE_LANG') && SITE_LANG !== '' ? substr((string) SITE_LANG, 0, 2) : 'en';
$ebSiteName = defined('SITE_NAME') && SITE_NAME !== '' ? html_entity_decode((string) SITE_NAME, ENT_QUOTES, 'UTF-8') : 'EverBloom';
$ebWhatsapp = defined('SITE_MOBILE') && SITE_MOBILE !== '' ? preg_replace('/\D/', '', (string) SITE_MOBILE) : '919910744119';

// Check active user login status safely
$ebIsLoggedIn = false;
if (isset($connection) && $connection instanceof mysqli && defined('SITE_ID')) {
    $ssoFile = defined('MODULES') ? MODULES . 'sso.php' : '';
    if ($ssoFile !== '' && file_exists($ssoFile)) {
        require_once $ssoFile;
        if (function_exists('iswValidateCurrentSiteSession')) {
            $ebSess = iswValidateCurrentSiteSession($connection, (int) SITE_ID);
            $ebIsLoggedIn = !empty($ebSess['ok']);
        }
    }
}

// Cart item counter (supports both events and products)
$cartItems = 0;
if (isset($connection) && $connection instanceof mysqli && defined('SESSION_ID') && defined('SITE_ID')) {
    $cartCountQuery = "SELECT COALESCE(SUM(GREATEST(c.cart_qty, 1)), 0) AS total_items
        FROM " . TABLE_PREFIX . "cart c
        LEFT JOIN " . TABLE_PREFIX . "product p
            ON (c.cart_relation_id = p.product_id AND (c.cart_relation_type = 'product' OR c.cart_relation_type = '' OR c.cart_relation_type IS NULL))
        LEFT JOIN " . TABLE_PREFIX . "event e
            ON (c.cart_relation_id = e.event_id AND c.cart_relation_type = 'event')
        WHERE c.cart_session_id = '" . SESSION_ID . "'
          AND c.cart_site_id = " . SITE_ID . "
          AND (c.cart_status = 0 OR c.cart_status = 2)
          AND (
              ((c.cart_relation_type = 'product' OR c.cart_relation_type = '' OR c.cart_relation_type IS NULL) AND (p.product_status = 1 OR p.product_status IS NULL))
              OR (c.cart_relation_type = 'event' AND (e.event_status = 1 OR e.event_status IS NULL))
              OR (c.cart_relation_type NOT IN ('product', 'event') AND c.cart_relation_type != '')
          )";
    if ($cartNumber = mysqli_query($connection, $cartCountQuery)) {
        $cartCountRow = mysqli_fetch_assoc($cartNumber);
        $cartItems = (int) ($cartCountRow['total_items'] ?? 0);
    }
}
if (isset($totalBagUnits) && (int) $totalBagUnits > 0) {
    $cartItems = max($cartItems, (int) $totalBagUnits);
}
?>
<!DOCTYPE html>
<html lang="<?php echo safe_html($ebLang); ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <link rel="icon" type="image/x-icon" href="<?php echo safe_html(SITE_ICON); ?>">
    <?php require_once DEFAULT_META; ?>
    <?php
    if (!empty($ebPrevUrl)) {
        echo '<link rel="prev" href="' . safe_html($ebPrevUrl) . '">' . "\n";
    }
    if (!empty($ebNextUrl)) {
        echo '<link rel="next" href="' . safe_html($ebNextUrl) . '">' . "\n";
    }
    ?>
    <link rel="stylesheet" href="<?php echo PLUGIN_LIBRARY; ?>sweetalert/sweetalert.min.css">
    <link rel="stylesheet" href="<?php echo PLUGIN_LIBRARY; ?>select2/css/select2.min.css">
    <link rel="stylesheet" href="<?php echo PLUGIN_LIBRARY; ?>datepicker/datepicker.min.css">
    <link rel="stylesheet" href="<?php echo USER_STYLESHEET; ?>style.css?v=<?php echo assetVersion('css/style.css'); ?>">
    <link rel="stylesheet" href="<?php echo USER_STYLESHEET; ?>header-nav.css?v=<?php echo assetVersion('css/header-nav.css'); ?>">
    <?php if (!empty($ebLoadEventsCss)) : ?>
        <link rel="stylesheet" href="<?php echo USER_STYLESHEET; ?>events.css?v=<?php echo assetVersion('css/events.css'); ?>">
    <?php endif; ?>
    <?php
    if (!empty($ebExtraSchemas) && is_array($ebExtraSchemas)) {
        foreach ($ebExtraSchemas as $schemaBlock) {
            if (is_array($schemaBlock)) {
                eb_render_json_ld($schemaBlock);
            }
        }
    }
    require_once GOOGLE_RECAPTCHA_GENERATOR;
    ?>
</head>

<body class="<?php echo !empty($ebBodyClass) ? safe_html($ebBodyClass) : ''; ?>">
    <a href="#main-content" class="eb-skip-link">Skip to content</a>

    <header id="site-header" class="site-header">
        <div id="site-header-inner" class="site-header-inner">
            <a href="/" class="site-logo" aria-label="<?php echo safe_html($ebSiteName); ?> home">
                <?php if (defined('SITE_LOGO') && SITE_LOGO !== '' && strpos((string) SITE_LOGO, 'assets/images/logo.png') === false) : ?>
                    <img src="<?php echo safe_html(SITE_LOGO); ?>" alt="<?php echo safe_html($ebSiteName); ?>" width="160" height="36">
                <?php else : ?>
                    <span><?php echo safe_html($ebSiteName); ?><span class="site-logo-dot">.</span></span>
                <?php endif; ?>
            </a>

            <nav class="site-nav" aria-label="Primary">
                <ul id="site-menu" class="site-menu" popover="auto">
                    <?php
                    $menuItems = get_object_from_constant('SITE_NAV_MAIN_HEADER');
                    if (!empty($menuItems)) {
                        render_everbloom_nav_tree($menuItems);
                    } else {
                        $isHomeActive = is_menu_active('/');
                        $isEventsActive = is_menu_active('/events/');
                        echo '<li><a href="/" class="site-nav-link"' . ($isHomeActive ? ' aria-current="page"' : '') . '>Home</a></li>';
                        echo '<li><a href="/events/" class="site-nav-link"' . ($isEventsActive ? ' aria-current="page"' : '') . '>Workshops &amp; Events</a></li>';
                        echo '<li><a href="/about-us/" class="site-nav-link"' . (is_menu_active('/about-us/') ? ' aria-current="page"' : '') . '>About</a></li>';
                        echo '<li><a href="/contact-us/" class="site-nav-link"' . (is_menu_active('/contact-us/') ? ' aria-current="page"' : '') . '>Contact</a></li>';
                    }
                    ?>
                </ul>
            </nav>

            <div class="site-actions">
                <div class="site-search-desktop">
                    <form action="/search/" method="get" role="search" class="site-search-form">
                        <button type="submit" class="site-search-icon-btn" aria-label="Search">
                            <?php echo eb_icon('search', 'eb-icon-sm'); ?>
                        </button>
                        <input type="search" name="q" placeholder="Search workshops..." aria-label="Search events and workshops" class="site-search-input">
                    </form>
                </div>

                <button type="button" id="header-search-button" class="site-action-btn header-search-button"
                    popovertarget="header-search-popover" popovertargetaction="toggle"
                    aria-controls="header-search-popover" aria-expanded="false" aria-label="Search">
                    <?php echo eb_icon('search', 'eb-icon'); ?>
                </button>

                <a href="<?php echo $ebIsLoggedIn ? '/dashboard/' : '/login/'; ?>" class="site-action-btn"
                    aria-label="<?php echo $ebIsLoggedIn ? 'My Account' : 'Log in'; ?>"
                    title="<?php echo $ebIsLoggedIn ? 'My Account' : 'Log in'; ?>">
                    <?php echo eb_icon('user', 'eb-icon'); ?>
                    <span class="sr-only"><?php echo $ebIsLoggedIn ? 'My Account' : 'Log in'; ?></span>
                </a>

                <div class="site-cart-wrap">
                    <a href="/checkout/" aria-label="Booking cart" class="site-action-btn">
                        <?php echo eb_icon('bag', 'eb-icon'); ?>
                    </a>
                    <span id="cartItems" class="site-cart-badge<?php echo $cartItems > 0 ? '' : ' is-empty'; ?>"><?php echo $cartItems; ?></span>

                    <?php if ($cartItems > 0) : ?>
                        <div class="site-cart-popover" role="region" aria-label="Cart summary">
                            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.65rem;">
                                <strong style="font-size:0.9rem;">Your Bookings</strong>
                                <span style="font-size:0.75rem;color:var(--eb-sage);font-weight:700;"><?php echo $cartItems; ?> item<?php echo $cartItems > 1 ? 's' : ''; ?></span>
                            </div>
                            <p style="margin:0 0 0.9rem;font-size:0.82rem;color:var(--eb-muted);">
                                Ready to reserve your seat and complete payment.
                            </p>
                            <a href="/checkout/" class="eb-btn eb-btn-primary eb-btn-full">View Cart &amp; Checkout</a>
                        </div>
                    <?php endif; ?>
                </div>

                <button type="button" id="mobile-menu-button" class="site-action-btn menu-button"
                    popovertarget="site-menu" popovertargetaction="toggle"
                    aria-controls="site-menu" aria-expanded="false" aria-label="Toggle navigation menu">
                    <?php echo eb_icon('menu', 'eb-icon'); ?>
                </button>
            </div>
        </div>

        <div id="header-search-popover" class="header-search-popover" popover="auto">
            <form action="/search/" method="get" role="search" class="site-search-form">
                <button type="submit" class="site-search-icon-btn" aria-label="Search">
                    <?php echo eb_icon('search', 'eb-icon-sm'); ?>
                </button>
                <input type="search" name="q" id="header-search-popover-input" placeholder="Search workshops &amp; events..." aria-label="Search workshops and events" class="site-search-input">
                <button type="submit" class="site-search-submit">Search</button>
            </form>
        </div>
    </header>
