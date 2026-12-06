<?php

require_once __DIR__ . '/partials/seo-schema.php';
require_once __DIR__ . '/partials/event-card.php';

$today = date('Y-m-d');
$tagTitleDisplay = isset($tag_title) ? ucwords((string) $tag_title) : 'Topic';
$tagDescDisplay = isset($tag_description) ? (string) $tag_description : '';
$items = [];

if (is_array($tagPost) && !empty($tagPost)) {
    $tagIds = array_values(array_unique(array_filter(array_map(fn($t) => (int) ($t['tag_relation_id'] ?? 0), $tagPost))));
    if (!empty($tagIds)) {
        $idList = implode(',', $tagIds);
        $sortBy = 'e.event_start_date ASC';
        if (isset($_GET['sort'])) {
            if ($_GET['sort'] === 'price_low') $sortBy = 'inv.inventory_price ASC';
            elseif ($_GET['sort'] === 'price_high') $sortBy = 'inv.inventory_price DESC';
        }
        $q = "SELECT e.*, l.link_url, c.category_title,
                     inv.inventory_price, inv.inventory_mrp, inv.inventory_currency_symbol, inv.inventory_in_stock, inv.inventory_current_stock
              FROM " . TABLE_PREFIX . "event e
              INNER JOIN " . TABLE_PREFIX . "link l ON l.link_relation_id = e.event_id AND l.link_type = 'event' AND l.link_status = 200 AND l.link_site_id = " . SITE_ID . "
              LEFT JOIN " . TABLE_PREFIX . "category c ON c.category_id = e.event_category AND c.category_site_id = " . SITE_ID . "
              LEFT JOIN " . TABLE_PREFIX . "inventory inv ON inv.inventory_relation_id = e.event_id AND inv.inventory_type = 'event' AND inv.inventory_site_id = " . SITE_ID . "
              WHERE e.event_id IN ({$idList}) AND e.event_status = 1 AND e.event_site_id = " . SITE_ID . "
              ORDER BY {$sortBy}";
        if ($res = mysqli_query($connection, $q)) {
            while ($r = mysqli_fetch_assoc($res)) {
                $items[] = $r;
            }
        }
    }
}

$ebLoadEventsCss = true;
$ebExtraSchemas = [
    eb_breadcrumb_schema([
        ['name' => 'Home', 'url' => '/'],
        ['name' => 'Events', 'url' => '/events/'],
        ['name' => $tagTitleDisplay, 'url' => ACTIVE_URL],
    ]),
];
if (!empty($items)) {
    $ebExtraSchemas[] = eb_item_list_schema($items, $tagTitleDisplay);
}

include_once 'header.php';
?>

<main id="main-content" class="eb-main events-page">
    <section class="events-hero">
        <?php if (!empty($tag_image)) : ?>
            <img src="<?php echo htmlspecialchars((string) $tag_image, ENT_QUOTES, 'UTF-8'); ?>"
                 alt="" aria-hidden="true" loading="eager" class="events-hero-bg is-blurred">
        <?php endif; ?>
        <div class="events-hero-scrim"></div>
        <div class="events-hero-inner">
            <nav class="events-hero-crumb" aria-label="Breadcrumb">
                <a href="/">Home</a>
                <span aria-hidden="true">/</span>
                <span aria-current="page"><?php echo htmlspecialchars($tagTitleDisplay, ENT_QUOTES, 'UTF-8'); ?></span>
            </nav>
            <h1><?php echo htmlspecialchars($tagTitleDisplay, ENT_QUOTES, 'UTF-8'); ?></h1>
            <?php if ($tagDescDisplay !== '') : ?>
                <p><?php echo htmlspecialchars(eb_plain_text($tagDescDisplay, 220), ENT_QUOTES, 'UTF-8'); ?></p>
            <?php endif; ?>
        </div>
    </section>

    <div class="events-shell">
        <?php if (!empty($items)) : ?>
            <div class="events-grid events-view-grid">
                <?php foreach ($items as $idx => $event) {
                    eb_render_event_card($event, $today, $idx);
                } ?>
            </div>
        <?php else : ?>
            <div class="events-empty-card">
                <div class="events-empty-icon"><?php echo eb_icon('calendar', 'eb-icon-lg'); ?></div>
                <h3>No Workshops Found for "<?php echo htmlspecialchars($tagTitleDisplay, ENT_QUOTES, 'UTF-8'); ?>"</h3>
                <p>Explore our full calendar of upcoming workshops and events.</p>
                <a href="/events/" class="events-empty-btn">Browse All Events</a>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php include_once 'footer.php'; ?>
