<?php

require_once __DIR__ . '/partials/seo-schema.php';
require_once __DIR__ . '/partials/event-card.php';

$today = date('Y-m-d');
$rawKeyword = isset($searchKeyword) ? trim((string) $searchKeyword) : trim((string) ($_GET['q'] ?? ''));
$escapedKeyword = mysqli_real_escape_string($connection, $rawKeyword);
$displayKeyword = ucwords(str_replace('-', ' ', $rawKeyword));

// Search matching active events for this site
$matchedEvents = [];
if ($rawKeyword !== '') {
    $sortSql = 'e.event_start_date ASC, e.event_id DESC';
    if (($_GET['sort'] ?? '') === 'price_low') $sortSql = 'inv.inventory_price ASC';
    elseif (($_GET['sort'] ?? '') === 'price_high') $sortSql = 'inv.inventory_price DESC';

    $eventSearchSql = "SELECT DISTINCT e.*, l.link_url, c.category_title,
                              inv.inventory_price, inv.inventory_mrp, inv.inventory_currency_symbol, inv.inventory_in_stock, inv.inventory_current_stock
                       FROM " . TABLE_PREFIX . "event e
                       LEFT JOIN " . TABLE_PREFIX . "link l
                           ON l.link_relation_id = e.event_id AND l.link_type = 'event' AND l.link_status = 200 AND l.link_site_id = " . SITE_ID . "
                       LEFT JOIN " . TABLE_PREFIX . "category c
                           ON c.category_id = e.event_category AND c.category_site_id = " . SITE_ID . "
                       LEFT JOIN " . TABLE_PREFIX . "inventory inv
                           ON inv.inventory_relation_id = e.event_id AND inv.inventory_type = 'event' AND inv.inventory_site_id = " . SITE_ID . "
                       WHERE e.event_status = 1
                         AND e.event_site_id = " . SITE_ID . "
                         AND (e.event_title LIKE '%{$escapedKeyword}%'
                              OR e.event_description LIKE '%{$escapedKeyword}%'
                              OR e.event_highlight LIKE '%{$escapedKeyword}%'
                              OR e.event_location LIKE '%{$escapedKeyword}%'
                              OR c.category_title LIKE '%{$escapedKeyword}%')
                       ORDER BY {$sortSql}
                       LIMIT 48";
    if ($res = mysqli_query($connection, $eventSearchSql)) {
        while ($row = mysqli_fetch_assoc($res)) {
            $matchedEvents[] = $row;
        }
    }
}

$meta_robots = 'noindex, follow';
$meta_title = ($displayKeyword !== '' ? 'Search: ' . $displayKeyword : 'Search Workshops') . ' | ' . (defined('SITE_NAME') ? SITE_NAME : 'EverBloom');
$ebLoadEventsCss = true;
$ebExtraSchemas = [
    eb_breadcrumb_schema([
        ['name' => 'Home', 'url' => '/'],
        ['name' => 'Search', 'url' => ACTIVE_URL],
    ]),
];

include_once 'header.php';
?>

<main id="main-content" class="eb-main events-page">
    <section class="events-hero" style="min-height:16rem;">
        <div class="events-hero-scrim"></div>
        <div class="events-hero-inner">
            <nav class="events-hero-crumb" aria-label="Breadcrumb">
                <a href="/">Home</a>
                <span aria-hidden="true">/</span>
                <span aria-current="page">Search</span>
            </nav>
            <h1><?php echo $displayKeyword !== '' ? 'Results for "' . htmlspecialchars($displayKeyword, ENT_QUOTES, 'UTF-8') . '"' : 'Search Workshops &amp; Events'; ?></h1>
            <p><?php echo count($matchedEvents); ?> matching session<?php echo count($matchedEvents) === 1 ? '' : 's'; ?> found.</p>
        </div>
    </section>

    <div class="events-shell">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:1rem;margin-bottom:1.5rem;">
            <form action="/search/" method="get" role="search" style="display:flex;gap:0.5rem;flex:1 1 18rem;max-width:28rem;">
                <label for="pageSearchInput" class="sr-only">Search workshops</label>
                <input id="pageSearchInput" type="search" name="q" value="<?php echo htmlspecialchars($rawKeyword, ENT_QUOTES, 'UTF-8'); ?>"
                       placeholder="Search workshops, venues, skills..." class="eb-input" required>
                <button type="submit" class="eb-btn eb-btn-primary">Search</button>
            </form>

            <?php if (!empty($matchedEvents)) : ?>
                <form method="GET">
                    <input type="hidden" name="q" value="<?php echo htmlspecialchars($rawKeyword, ENT_QUOTES, 'UTF-8'); ?>">
                    <label for="searchSortSelect" class="sr-only">Sort results</label>
                    <select id="searchSortSelect" name="sort" class="events-sort-select" data-auto-submit="true">
                        <option value="newest" <?php echo ($_GET['sort'] ?? '') === 'newest' ? 'selected' : ''; ?>>Soonest Date</option>
                        <option value="price_low" <?php echo ($_GET['sort'] ?? '') === 'price_low' ? 'selected' : ''; ?>>Price: Low to High</option>
                        <option value="price_high" <?php echo ($_GET['sort'] ?? '') === 'price_high' ? 'selected' : ''; ?>>Price: High to Low</option>
                    </select>
                </form>
            <?php endif; ?>
        </div>

        <?php if (!empty($matchedEvents)) : ?>
            <div class="events-grid events-view-grid">
                <?php foreach ($matchedEvents as $idx => $ev) {
                    eb_render_event_card($ev, $today, $idx);
                } ?>
            </div>
        <?php else : ?>
            <div class="events-empty-card">
                <div class="events-empty-icon"><?php echo eb_icon('search', 'eb-icon-lg'); ?></div>
                <h3>No Matching Workshops Found</h3>
                <p>Try a broader keyword or explore all upcoming workshops and events.</p>
                <a href="/events/" class="events-empty-btn">Explore All Workshops</a>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php include_once 'footer.php'; ?>
