<?php

require_once __DIR__ . '/partials/seo-schema.php';
require_once __DIR__ . '/partials/event-card.php';

$today = date('Y-m-d');
$catTitle = isset($category_title) ? ucwords((string) $category_title) : 'Category';
$catDesc = isset($category_description) ? (string) $category_description : '';
$catType = isset($category_type) ? strtolower((string) $category_type) : 'event';
$catIdInt = isset($category_id) ? (int) $category_id : 0;

// Fetch rich category items (handles both event and product categories cleanly)
$items = [];
if ($catType === 'event' && $catIdInt > 0) {
    $sortSql = 'l.link_published DESC';
    if (isset($_GET['sort'])) {
        switch ($_GET['sort']) {
            case 'price_low': $sortSql = 'inv.inventory_price ASC'; break;
            case 'price_high': $sortSql = 'inv.inventory_price DESC'; break;
            case 'oldest': $sortSql = 'e.event_start_date ASC'; break;
            default: $sortSql = 'e.event_start_date DESC'; break;
        }
    }
    $perPage = defined('PER_PAGE_LIMIT') ? (int) PER_PAGE_LIMIT : 12;
    $pageNum = isset($currentPage) ? max(1, (int) $currentPage) : 1;
    $offset = ($pageNum - 1) * $perPage;
    $q = "SELECT e.*, l.link_url, c.category_title,
                 inv.inventory_price, inv.inventory_mrp, inv.inventory_currency_symbol, inv.inventory_in_stock, inv.inventory_current_stock
          FROM " . TABLE_PREFIX . "event e
          INNER JOIN " . TABLE_PREFIX . "link l ON l.link_relation_id = e.event_id AND l.link_type = 'event' AND l.link_status = 200 AND l.link_site_id = " . SITE_ID . "
          LEFT JOIN " . TABLE_PREFIX . "category c ON c.category_id = e.event_category AND c.category_site_id = " . SITE_ID . "
          LEFT JOIN " . TABLE_PREFIX . "inventory inv ON inv.inventory_relation_id = e.event_id AND inv.inventory_type = 'event' AND inv.inventory_site_id = " . SITE_ID . "
          WHERE e.event_category = {$catIdInt} AND e.event_status = 1 AND e.event_site_id = " . SITE_ID . "
          ORDER BY {$sortSql} LIMIT {$offset}, {$perPage}";
    if ($res = mysqli_query($connection, $q)) {
        while ($r = mysqli_fetch_assoc($res)) {
            $items[] = $r;
        }
    }
} elseif (!empty($categorySinglePost) && is_array($categorySinglePost)) {
    $items = $categorySinglePost;
}

$bannerImage = $category_image ?? '';
if (empty($bannerImage) && !empty($items[0])) {
    $bannerImage = $items[0]['event_image'] ?? ($items[0]['product_image'] ?? '');
}

$ebLoadEventsCss = true;
$ebExtraSchemas = [
    eb_breadcrumb_schema([
        ['name' => 'Home', 'url' => '/'],
        ['name' => 'Workshops & Events', 'url' => '/events/'],
        ['name' => $catTitle, 'url' => ACTIVE_URL],
    ]),
];
if (!empty($items)) {
    $ebExtraSchemas[] = eb_item_list_schema($items, $catTitle);
}

if (defined('TOTAL_PAGE') && TOTAL_PAGE > 1) {
    $cur = defined('PAGE_NO') ? PAGE_NO : (isset($currentPage) ? (int) $currentPage : 1);
    if ($cur > 1) $ebPrevUrl = eb_abs_url(BASE_URL . '?page=' . ($cur - 1));
    if ($cur < TOTAL_PAGE) $ebNextUrl = eb_abs_url(BASE_URL . '?page=' . ($cur + 1));
}

include_once 'header.php';
?>

<main id="main-content" class="eb-main events-page">
    <section class="events-hero">
        <?php if (!empty($bannerImage)) : ?>
            <img src="<?php echo htmlspecialchars((string) $bannerImage, ENT_QUOTES, 'UTF-8'); ?>"
                 alt="" aria-hidden="true" loading="eager" fetchpriority="high" class="events-hero-bg is-blurred">
        <?php endif; ?>
        <div class="events-hero-scrim"></div>
        <div class="events-hero-inner">
            <nav class="events-hero-crumb" aria-label="Breadcrumb">
                <a href="/">Home</a>
                <span aria-hidden="true">/</span>
                <a href="/events/">Events</a>
                <span aria-hidden="true">/</span>
                <span aria-current="page"><?php echo htmlspecialchars($catTitle, ENT_QUOTES, 'UTF-8'); ?></span>
            </nav>
            <h1><?php echo htmlspecialchars($catTitle, ENT_QUOTES, 'UTF-8'); ?></h1>
            <?php if ($catDesc !== '') : ?>
                <p><?php echo htmlspecialchars(eb_plain_text($catDesc, 220), ENT_QUOTES, 'UTF-8'); ?></p>
            <?php endif; ?>
        </div>
    </section>

    <div class="events-shell">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:1rem;margin-bottom:1.5rem;">
            <p class="eb-lead" style="margin:0;font-size:0.9rem;">
                <?php echo count($items); ?> item<?php echo count($items) === 1 ? '' : 's'; ?> in <?php echo htmlspecialchars($catTitle, ENT_QUOTES, 'UTF-8'); ?>
            </p>
            <form method="GET">
                <label for="catSortSelect" class="sr-only">Sort by</label>
                <select id="catSortSelect" name="sort" class="events-sort-select" data-auto-submit="true">
                    <option value="newest" <?php echo ($_GET['sort'] ?? '') === 'newest' ? 'selected' : ''; ?>>Newest First</option>
                    <option value="oldest" <?php echo ($_GET['sort'] ?? '') === 'oldest' ? 'selected' : ''; ?>>Oldest First</option>
                    <option value="price_low" <?php echo ($_GET['sort'] ?? '') === 'price_low' ? 'selected' : ''; ?>>Price: Low to High</option>
                    <option value="price_high" <?php echo ($_GET['sort'] ?? '') === 'price_high' ? 'selected' : ''; ?>>Price: High to Low</option>
                </select>
            </form>
        </div>

        <?php if (!empty($items)) : ?>
            <div class="events-grid events-view-grid">
                <?php foreach ($items as $idx => $item) :
                    if (isset($item['event_id']) || $catType === 'event') {
                        eb_render_event_card($item, $today, $idx);
                    } else {
                        $pTitle = ucwords((string) ($item['product_title'] ?? ''));
                        $pImg = (string) ($item['product_image'] ?? '');
                        $pUrl = (string) ($item['link_url'] ?? '#');
                        $pCurr = !empty($item['inventory_currency_symbol']) ? (string) $item['inventory_currency_symbol'] : '₹';
                        $pPrice = (float) (($item['inventory_price'] ?? 0) > 0 ? $item['inventory_price'] : ($item['inventory_mrp'] ?? 0));
                        $pMrp = (float) ($item['inventory_mrp'] ?? 0);
                ?>
                    <article class="event-card">
                        <div class="event-card-media-wrap">
                            <?php if ($pImg !== '') : ?>
                                <img src="<?php echo htmlspecialchars($pImg, ENT_QUOTES, 'UTF-8'); ?>"
                                     alt="<?php echo htmlspecialchars($pTitle, ENT_QUOTES, 'UTF-8'); ?>"
                                     class="event-card-media" loading="lazy">
                            <?php endif; ?>
                        </div>
                        <div class="event-card-body">
                            <h3 class="event-card-title">
                                <a href="<?php echo htmlspecialchars($pUrl, ENT_QUOTES, 'UTF-8'); ?>" class="event-card-link">
                                    <?php echo htmlspecialchars($pTitle, ENT_QUOTES, 'UTF-8'); ?>
                                </a>
                            </h3>
                            <footer class="event-card-footer">
                                <div class="event-price">
                                    <span class="event-price-current"><?php echo htmlspecialchars($pCurr, ENT_QUOTES, 'UTF-8') . number_format($pPrice); ?></span>
                                    <?php if ($pMrp > $pPrice) : ?>
                                        <span class="event-price-mrp"><?php echo htmlspecialchars($pCurr, ENT_QUOTES, 'UTF-8') . number_format($pMrp); ?></span>
                                    <?php endif; ?>
                                </div>
                                <span class="event-card-cta">View <?php echo eb_icon('arrow-up-right', 'eb-icon-sm'); ?></span>
                            </footer>
                        </div>
                    </article>
                <?php
                    }
                endforeach; ?>
            </div>
            <?php require_once 'pagination.php'; ?>
        <?php else : ?>
            <div class="events-empty-card">
                <div class="events-empty-icon"><?php echo eb_icon('calendar', 'eb-icon-lg'); ?></div>
                <h3>No Listings Found</h3>
                <p>No active workshops or items are currently available in this category.</p>
                <a href="/events/" class="events-empty-btn">Browse All Events</a>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php include_once 'footer.php'; ?>
