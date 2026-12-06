<?php

require_once __DIR__ . '/partials/seo-schema.php';
require_once __DIR__ . '/partials/event-card.php';

$page_title = !empty($page_title) ? $page_title : 'Events & Workshops';
$page_description = !empty($page_description) ? $page_description : 'Discover and book hands-on floral workshops, masterclasses, and live events.';
$bannerImage = $page_image ?? '';
$bannerFromProduct = false;

$sort = $_GET['sort'] ?? 'newest';
$allowedSorts = ['newest', 'oldest', 'price_low', 'price_high', 'title_asc'];
if (!in_array($sort, $allowedSorts, true)) {
    $sort = 'newest';
}

$searchQuery = trim((string) ($_GET['q'] ?? ''));

$sortQuery = "ORDER BY e.event_start_date ASC, e.event_id DESC";
if ($sort === 'price_low') {
    $sortQuery = "ORDER BY inv.inventory_price ASC, e.event_id DESC";
} elseif ($sort === 'price_high') {
    $sortQuery = "ORDER BY inv.inventory_price DESC, e.event_id DESC";
} elseif ($sort === 'oldest') {
    $sortQuery = "ORDER BY e.event_start_date ASC, e.event_id ASC";
} elseif ($sort === 'title_asc') {
    $sortQuery = "ORDER BY e.event_title ASC";
}

$siteEvents = [];
$eventsQuery = "SELECT e.*, l.link_url, c.category_title,
                       inv.inventory_price, inv.inventory_mrp, inv.inventory_currency_symbol, inv.inventory_in_stock, inv.inventory_current_stock
                FROM " . TABLE_PREFIX . "event e
                LEFT JOIN " . TABLE_PREFIX . "link l
                    ON l.link_relation_id = e.event_id
                   AND l.link_type = 'event'
                   AND l.link_status = 200
                   AND l.link_site_id = " . SITE_ID . "
                LEFT JOIN " . TABLE_PREFIX . "category c
                    ON c.category_id = e.event_category
                   AND c.category_site_id = " . SITE_ID . "
                LEFT JOIN " . TABLE_PREFIX . "inventory inv
                    ON inv.inventory_relation_id = e.event_id
                   AND inv.inventory_type = 'event'
                   AND inv.inventory_site_id = " . SITE_ID . "
                WHERE e.event_status = 1
                  AND e.event_site_id = " . SITE_ID . "
                {$sortQuery}";

$eventsResult = mysqli_query($connection, $eventsQuery);
$seenEventIds = [];
if ($eventsResult && mysqli_num_rows($eventsResult) > 0) {
    while ($row = mysqli_fetch_assoc($eventsResult)) {
        $eventId = (int) ($row['event_id'] ?? 0);
        if ($eventId > 0) {
            if (isset($seenEventIds[$eventId])) {
                continue;
            }
            $seenEventIds[$eventId] = true;
        }
        $siteEvents[] = $row;
    }
}

$perPage = defined('PER_PAGE_LIMIT') ? (int) PER_PAGE_LIMIT : 12;
$currentPage = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;
$totalEventsCount = count($siteEvents);
$totalPages = max(1, (int) ceil($totalEventsCount / $perPage));

if (!defined('PAGE_NO')) define('PAGE_NO', $currentPage);
if (!defined('TOTAL_PAGE')) define('TOTAL_PAGE', $totalPages);
if (!defined('NEXT_PAGE')) define('NEXT_PAGE', min($totalPages, $currentPage + 1));
if (!defined('PREVIOUS_PAGE')) define('PREVIOUS_PAGE', max(1, $currentPage - 1));

$today = date('Y-m-d');
$upcomingEvents = [];
$previousEvents = [];

foreach ($siteEvents as $ev) {
    $startDate = $ev['event_start_date'] ?? '';
    $hasDate = (!empty($startDate) && $startDate !== '0000-00-00');
    if (!$hasDate || $startDate >= $today) {
        $upcomingEvents[] = $ev;
    } else {
        $previousEvents[] = $ev;
    }
}

if ($sort === 'newest') {
    usort($upcomingEvents, function ($a, $b) {
        $dateA = $a['event_start_date'] ?? '';
        $dateB = $b['event_start_date'] ?? '';
        $hasA = (!empty($dateA) && $dateA !== '0000-00-00');
        $hasB = (!empty($dateB) && $dateB !== '0000-00-00');
        if ($hasA !== $hasB) return $hasA ? -1 : 1;
        return strcmp((string) $dateA, (string) $dateB);
    });
    usort($previousEvents, function ($a, $b) {
        $dateCmp = strcmp((string) ($b['event_start_date'] ?? ''), (string) ($a['event_start_date'] ?? ''));
        if ($dateCmp !== 0) return $dateCmp;
        return ((int) ($b['event_id'] ?? 0)) <=> ((int) ($a['event_id'] ?? 0));
    });
}

$activeTab = $_GET['tab'] ?? '';
if (!in_array($activeTab, ['upcoming', 'previous', 'all'], true)) {
    $activeTab = (!empty($upcomingEvents) || empty($previousEvents)) ? 'upcoming' : 'previous';
}

if (empty($bannerImage)) {
    $firstEvent = !empty($upcomingEvents) ? reset($upcomingEvents) : (!empty($siteEvents) ? reset($siteEvents) : null);
    if (is_array($firstEvent) && !empty($firstEvent['event_image'])) {
        $bannerImage = $firstEvent['event_image'];
        $bannerFromProduct = true;
    }
}

// Technical SEO metadata & JSON-LD
$ebLoadEventsCss = true;
$ebLoadEventsJs = true;
$ebExtraSchemas = [
    eb_breadcrumb_schema([
        ['name' => 'Home', 'url' => '/'],
        ['name' => $page_title, 'url' => ACTIVE_URL],
    ]),
];
if (!empty($siteEvents)) {
    $ebExtraSchemas[] = eb_item_list_schema($siteEvents, $page_title);
}

include_once 'header.php';
?>

<main id="main-content" class="eb-main events-page">
    <section class="events-hero">
        <?php if (!empty($bannerImage)) : ?>
            <img src="<?php echo htmlspecialchars((string) $bannerImage, ENT_QUOTES, 'UTF-8'); ?>"
                 alt="" aria-hidden="true" loading="eager" fetchpriority="high" decoding="async"
                 class="events-hero-bg<?php echo $bannerFromProduct ? ' is-blurred' : ''; ?>">
        <?php endif; ?>
        <div class="events-hero-scrim"></div>
        <div class="events-hero-inner">
            <nav class="events-hero-crumb" aria-label="Breadcrumb">
                <a href="/">Home</a>
                <span aria-hidden="true">/</span>
                <span aria-current="page"><?php echo htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8'); ?></span>
            </nav>
            <h1><?php echo htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8'); ?></h1>
            <p><?php echo htmlspecialchars(eb_plain_text($page_description, 220), ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
    </section>

    <div class="events-shell">
        <div class="events-toolbar">
            <div class="events-tabs" aria-label="Event schedule filter">
                <a href="?tab=upcoming<?php echo $sort !== 'newest' ? '&amp;sort=' . urlencode($sort) : ''; ?><?php echo $searchQuery !== '' ? '&amp;q=' . urlencode($searchQuery) : ''; ?>"
                   data-tab="upcoming"
                   class="event-tab-btn<?php echo $activeTab === 'upcoming' ? ' is-active' : ''; ?>"<?php echo $activeTab === 'upcoming' ? ' aria-current="page"' : ''; ?>>
                    <?php echo eb_icon('calendar', 'eb-icon-sm'); ?>
                    <span>Upcoming</span>
                    <span class="tab-count-badge"><?php echo count($upcomingEvents); ?></span>
                </a>

                <a href="?tab=previous<?php echo $sort !== 'newest' ? '&amp;sort=' . urlencode($sort) : ''; ?><?php echo $searchQuery !== '' ? '&amp;q=' . urlencode($searchQuery) : ''; ?>"
                   data-tab="previous"
                   class="event-tab-btn<?php echo $activeTab === 'previous' ? ' is-active' : ''; ?>"<?php echo $activeTab === 'previous' ? ' aria-current="page"' : ''; ?>>
                    <?php echo eb_icon('history', 'eb-icon-sm'); ?>
                    <span>Previous</span>
                    <span class="tab-count-badge"><?php echo count($previousEvents); ?></span>
                </a>

                <a href="?tab=all<?php echo $sort !== 'newest' ? '&amp;sort=' . urlencode($sort) : ''; ?><?php echo $searchQuery !== '' ? '&amp;q=' . urlencode($searchQuery) : ''; ?>"
                   data-tab="all"
                   class="event-tab-btn<?php echo $activeTab === 'all' ? ' is-active' : ''; ?>"<?php echo $activeTab === 'all' ? ' aria-current="page"' : ''; ?>>
                    <?php echo eb_icon('apps', 'eb-icon-sm'); ?>
                    <span>All</span>
                    <span class="tab-count-badge"><?php echo $totalEventsCount; ?></span>
                </a>
            </div>

            <div class="events-controls">
                <div class="events-search-box">
                    <span class="events-search-icon"><?php echo eb_icon('search', 'eb-icon-sm'); ?></span>
                    <input type="search" id="eventSearchInput" class="events-search-input"
                           value="<?php echo htmlspecialchars($searchQuery, ENT_QUOTES, 'UTF-8'); ?>"
                           placeholder="Filter workshops..." aria-label="Filter events by title, category, or venue">
                    <button type="button" id="eventSearchClear" class="events-search-clear" aria-label="Clear filter"<?php echo $searchQuery === '' ? ' hidden' : ''; ?>>
                        <?php echo eb_icon('close', 'eb-icon-sm'); ?>
                    </button>
                </div>

                <form method="GET" class="events-sort-form" id="eventSortForm">
                    <input type="hidden" name="tab" id="eventSortTabInput" value="<?php echo htmlspecialchars($activeTab, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="q" id="eventSortSearchInput" value="<?php echo htmlspecialchars($searchQuery, ENT_QUOTES, 'UTF-8'); ?>">
                    <label for="eventSortSelect" class="sr-only">Sort events by</label>
                    <select id="eventSortSelect" name="sort" class="events-sort-select" aria-label="Sort events by">
                        <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>Sort: Latest / Soonest</option>
                        <option value="oldest" <?php echo $sort === 'oldest' ? 'selected' : ''; ?>>Sort: Oldest First</option>
                        <option value="price_low" <?php echo $sort === 'price_low' ? 'selected' : ''; ?>>Price: Low to High</option>
                        <option value="price_high" <?php echo $sort === 'price_high' ? 'selected' : ''; ?>>Price: High to Low</option>
                        <option value="title_asc" <?php echo $sort === 'title_asc' ? 'selected' : ''; ?>>Title: A to Z</option>
                    </select>
                </form>

                <div class="events-view-switch" role="group" aria-label="Layout view">
                    <button type="button" class="events-view-btn" data-events-view="grid" aria-pressed="true" aria-label="Grid view" title="Grid view">
                        <?php echo eb_icon('grid', 'eb-icon-sm'); ?>
                    </button>
                    <button type="button" class="events-view-btn" data-events-view="list" aria-pressed="false" aria-label="List view" title="List view">
                        <?php echo eb_icon('list', 'eb-icon-sm'); ?>
                    </button>
                </div>
            </div>
        </div>

        <div id="eventsFilterStatus" class="events-filter-status" aria-live="polite" hidden>
            <span id="eventsFilterStatusText"></span>
            <button type="button" id="eventsResetSearch" class="events-reset-btn">
                <?php echo eb_icon('close', 'eb-icon-sm'); ?> Clear filter
            </button>
        </div>

        <div id="tab-panel-upcoming"<?php echo $activeTab !== 'upcoming' ? ' hidden' : ''; ?>>
            <?php if (!empty($upcomingEvents)) : ?>
                <div class="events-grid events-view-grid">
                    <?php foreach ($upcomingEvents as $idx => $event) {
                        eb_render_event_card($event, $today, $idx);
                    } ?>
                </div>
            <?php else : ?>
                <div class="events-empty-card">
                    <div class="events-empty-icon"><?php echo eb_icon('calendar', 'eb-icon-lg'); ?></div>
                    <h3>No Upcoming Events Right Now</h3>
                    <p>We are curating new floral workshops and masterclasses. Explore our past sessions in the meantime.</p>
                    <?php if (!empty($previousEvents)) : ?>
                        <button type="button" data-switch-tab="previous" class="event-switch-tab-btn events-empty-btn">
                            View Previous Events (<?php echo count($previousEvents); ?>)
                        </button>
                    <?php else : ?>
                        <a href="/" class="events-empty-btn">Back to Homepage</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

        <div id="tab-panel-previous"<?php echo $activeTab !== 'previous' ? ' hidden' : ''; ?>>
            <?php if (!empty($previousEvents)) : ?>
                <div class="events-grid events-view-grid">
                    <?php foreach ($previousEvents as $idx => $event) {
                        eb_render_event_card($event, $today, $idx);
                    } ?>
                </div>
            <?php else : ?>
                <div class="events-empty-card">
                    <div class="events-empty-icon"><?php echo eb_icon('history', 'eb-icon-lg'); ?></div>
                    <h3>No Previous Events</h3>
                    <p>Completed workshop highlights and past event archives will appear here.</p>
                    <?php if (!empty($upcomingEvents)) : ?>
                        <button type="button" data-switch-tab="upcoming" class="event-switch-tab-btn events-empty-btn">
                            View Upcoming Events (<?php echo count($upcomingEvents); ?>)
                        </button>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

        <div id="tab-panel-all"<?php echo $activeTab !== 'all' ? ' hidden' : ''; ?>>
            <?php if (!empty($siteEvents)) : ?>
                <?php if (!empty($upcomingEvents)) : ?>
                    <section class="events-group" aria-label="Upcoming events">
                        <div class="events-group-header">
                            <span class="events-group-dot" aria-hidden="true"></span>
                            <h2 class="events-group-title">Upcoming Events</h2>
                            <span class="events-group-count"><?php echo count($upcomingEvents); ?></span>
                        </div>
                        <div class="events-grid events-view-grid">
                            <?php foreach ($upcomingEvents as $idx => $event) {
                                eb_render_event_card($event, $today, $idx);
                            } ?>
                        </div>
                    </section>
                <?php endif; ?>

                <?php if (!empty($previousEvents)) : ?>
                    <section class="events-group" aria-label="Previous events">
                        <div class="events-group-header">
                            <span class="events-group-dot is-past" aria-hidden="true"></span>
                            <h2 class="events-group-title">Previous Events</h2>
                            <span class="events-group-count"><?php echo count($previousEvents); ?></span>
                        </div>
                        <div class="events-grid events-view-grid">
                            <?php foreach ($previousEvents as $idx => $event) {
                                eb_render_event_card($event, $today, $idx);
                            } ?>
                        </div>
                    </section>
                <?php endif; ?>
            <?php else : ?>
                <div class="events-empty-card">
                    <div class="events-empty-icon"><?php echo eb_icon('calendar', 'eb-icon-lg'); ?></div>
                    <h3>No Active Events Found</h3>
                    <p>There are currently no active workshops or events listed. Please check back soon.</p>
                    <a href="/" class="events-empty-btn">Back to Homepage</a>
                </div>
            <?php endif; ?>
        </div>

        <div id="eventsNoFilterMatch" class="events-empty-card" hidden>
            <div class="events-empty-icon"><?php echo eb_icon('search', 'eb-icon-lg'); ?></div>
            <h3>No Matching Events</h3>
            <p>Try a different keyword, clear your search filter, or browse all scheduled workshops.</p>
            <div class="events-empty-actions">
                <button type="button" id="eventsNoMatchClearBtn" class="events-empty-btn">Clear Filter</button>
                <button type="button" id="eventsNoMatchAllBtn" data-switch-tab="all" class="event-switch-tab-btn events-empty-btn is-secondary">
                    Show All Events (<?php echo $totalEventsCount; ?>)
                </button>
            </div>
        </div>
    </div>
</main>

<?php include_once 'footer.php'; ?>
