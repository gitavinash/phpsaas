<?php

require_once __DIR__ . '/partials/seo-schema.php';
require_once __DIR__ . '/partials/event-card.php';

$eventId = isset($event_id) ? (int) $event_id : 0;
$eventTitle = isset($event_title) ? ucwords((string) $event_title) : 'Workshop Details';
$categoryTitle = isset($category_title) ? ucwords((string) $category_title) : 'Workshop';
$currencySymbol = !empty($inventory_currency_symbol) ? (string) $inventory_currency_symbol : '₹';
$invPrice = isset($inventory_price) ? (float) $inventory_price : 0.0;
$invMrp = isset($inventory_mrp) ? (float) $inventory_mrp : 0.0;
$effectivePrice = ($invPrice > 0) ? $invPrice : $invMrp;
$stockCount = isset($inventory_current_stock) ? (int) $inventory_current_stock : 0;
$inStockFlag = isset($inventory_in_stock) ? ((int) $inventory_in_stock) : 1;
$today = date('Y-m-d');

$ebSiteWhatsapp = defined('SITE_MOBILE') && SITE_MOBILE !== '' ? preg_replace('/\D/', '', (string) SITE_MOBILE) : '919910744119';
$whatsappUrl = 'https://wa.me/' . $ebSiteWhatsapp . '?text=' . urlencode('Hello, I would like to know more about ' . $eventTitle . ' (' . SITE_URL . ACTIVE_URL . ')');

// Fetch related events by tag or category
$relatedEvents = [];
if ($eventId > 0) {
    $tagTitle = '';
    if ($tagRes = mysqli_query($connection, "SELECT tag_title FROM " . TABLE_PREFIX . "tag WHERE tag_relation_id = {$eventId} AND tag_site_id = " . SITE_ID . " AND tag_type = 'event' LIMIT 1")) {
        if ($tr = mysqli_fetch_assoc($tagRes)) {
            $tagTitle = (string) ($tr['tag_title'] ?? '');
        }
    }

    $catIdInt = isset($event_category) ? (int) $event_category : 0;
    $relSql = "SELECT e.*, l.link_url, c.category_title,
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
                 AND e.event_id != {$eventId}
               ORDER BY (e.event_category = {$catIdInt}) DESC, e.event_start_date ASC
               LIMIT 3";
    if ($relRes = mysqli_query($connection, $relSql)) {
        while ($relRow = mysqli_fetch_assoc($relRes)) {
            $relatedEvents[] = $relRow;
        }
    }
}

$eventDate = (!empty($event_start_date) && $event_start_date !== '0000-00-00')
    ? date('D, d M Y', strtotime($event_start_date))
    : 'Date TBA';
$isPastEvent = (!empty($event_start_date) && $event_start_date !== '0000-00-00' && $event_start_date < $today);

$eventTime = (!empty($event_start_time) && $event_start_time !== '00:00:00')
    ? date('h:i A', strtotime($event_start_time))
    : '';
$eventEndTime = (!empty($event_end_time) && $event_end_time !== '00:00:00')
    ? date('h:i A', strtotime($event_end_time))
    : '';

// Build gallery thumbnails
$thumbnails = [];
if (!empty($event_image)) {
    $thumbnails[] = ['path' => (string) $event_image, 'title' => $eventTitle];
}
if (!empty($event_gallery)) {
    $galleryImages = json_decode((string) $event_gallery, true);
    if (is_array($galleryImages)) {
        foreach ($galleryImages as $gallery) {
            if (!empty($gallery['path']) && $gallery['path'] !== $event_image) {
                $thumbnails[] = ['path' => (string) $gallery['path'], 'title' => $eventTitle];
            }
        }
    }
}

// Technical SEO schemas (Event + BreadcrumbList)
$ebLoadEventsCss = true;
$canonicalTarget = !empty($meta_canonical) ? (string) $meta_canonical : ACTIVE_URL;
$eventSchemaRow = [
    'event_title' => $eventTitle,
    'event_description' => $event_description ?? '',
    'event_highlight' => $event_highlight ?? '',
    'event_image' => $event_image ?? '',
    'event_gallery' => $event_gallery ?? '',
    'event_start_date' => $event_start_date ?? '',
    'event_start_time' => $event_start_time ?? '',
    'event_end_time' => $event_end_time ?? '',
    'event_location' => $event_location ?? '',
    'inventory_price' => $invPrice,
    'inventory_mrp' => $invMrp,
    'inventory_currency' => $inventory_currency ?? 'INR',
    'inventory_current_stock' => $stockCount,
    'inventory_in_stock' => $inStockFlag,
];

$ebExtraSchemas = [
    eb_breadcrumb_schema([
        ['name' => 'Home', 'url' => '/'],
        ['name' => 'Events', 'url' => '/events/'],
        ['name' => $categoryTitle, 'url' => '/events/'],
        ['name' => $eventTitle, 'url' => $canonicalTarget],
    ]),
    eb_event_schema($eventSchemaRow, $canonicalTarget),
];

require_once 'header.php';
?>

<main id="main-content" class="eb-main">
    <div class="eb-container" style="padding-block:2.25rem 4rem;">
        <nav class="eb-breadcrumb" aria-label="Breadcrumb">
            <ol>
                <li><a href="/">Home</a></li>
                <li class="eb-breadcrumb-sep" aria-hidden="true">/</li>
                <!-- <li><a href="/events/"><?php echo htmlspecialchars($categoryTitle, ENT_QUOTES, 'UTF-8'); ?></a></li>
                <li class="eb-breadcrumb-sep" aria-hidden="true">/</li> -->
                <li aria-current="page"><?php echo htmlspecialchars($eventTitle, ENT_QUOTES, 'UTF-8'); ?></li>
            </ol>
        </nav>

        <div class="eb-detail-grid">
            <!-- Media Gallery -->
            <div class="eb-media-sticky">
                <div id="productMainContainer" class="eb-gallery-main" role="button" tabindex="0" aria-label="Open enlarged workshop photo">
                    <img src="<?php echo htmlspecialchars((string) ($event_image ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
                        id="mainProductImage"
                        alt="<?php echo htmlspecialchars($eventTitle, ENT_QUOTES, 'UTF-8'); ?>"
                        width="800" height="600" loading="eager" fetchpriority="high">
                    <?php if (count($thumbnails) > 1) : ?>
                        <span id="galleryCounter" class="eb-gallery-counter">1 / <?php echo count($thumbnails); ?></span>
                    <?php endif; ?>
                </div>

                <?php if (count($thumbnails) > 1) : ?>
                    <div class="eb-thumb-strip" role="list" aria-label="Workshop gallery thumbnails">
                        <?php foreach ($thumbnails as $index => $thumb) : ?>
                            <button type="button"
                                class="thumbnail-item<?php echo $index === 0 ? ' is-active' : ''; ?>"
                                data-src="<?php echo htmlspecialchars($thumb['path'], ENT_QUOTES, 'UTF-8'); ?>"
                                data-title="<?php echo htmlspecialchars($thumb['title'] . ' photo ' . ($index + 1), ENT_QUOTES, 'UTF-8'); ?>"
                                aria-label="View photo <?php echo $index + 1; ?>">
                                <img src="<?php echo htmlspecialchars($thumb['path'], ENT_QUOTES, 'UTF-8'); ?>"
                                    alt="<?php echo htmlspecialchars($thumb['title'] . ' thumbnail ' . ($index + 1), ENT_QUOTES, 'UTF-8'); ?>"
                                    width="140" height="140" loading="lazy">
                            </button>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Event Details & Booking -->
            <div>
                <div class="eb-category-pill">
                    <?php echo eb_icon('award', 'eb-icon-sm'); ?>
                    <span><?php echo htmlspecialchars($categoryTitle, ENT_QUOTES, 'UTF-8'); ?></span>
                </div>

                <h1 class="eb-detail-title"><?php echo htmlspecialchars($eventTitle, ENT_QUOTES, 'UTF-8'); ?></h1>

                <div class="eb-meta-tiles">
                    <div class="eb-meta-tile">
                        <span style="color:var(--eb-sage);"><?php echo eb_icon('calendar', 'eb-icon-md'); ?></span>
                        <div class="eb-meta-tile-label">Date</div>
                        <div class="eb-meta-tile-value">
                            <time<?php echo (!empty($event_start_date) && $event_start_date !== '0000-00-00') ? ' datetime="' . htmlspecialchars($event_start_date, ENT_QUOTES, 'UTF-8') . '"' : ''; ?>>
                                <?php echo htmlspecialchars($eventDate, ENT_QUOTES, 'UTF-8'); ?>
                                </time>
                        </div>
                    </div>

                    <?php if ($eventTime !== '') : ?>
                        <div class="eb-meta-tile">
                            <span style="color:var(--eb-sage);"><?php echo eb_icon('clock', 'eb-icon-md'); ?></span>
                            <div class="eb-meta-tile-label">Time</div>
                            <div class="eb-meta-tile-value">
                                <?php echo htmlspecialchars($eventTime . ($eventEndTime !== '' ? ' - ' . $eventEndTime : ''), ENT_QUOTES, 'UTF-8'); ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($event_location)) : ?>
                        <div class="eb-meta-tile">
                            <span style="color:var(--eb-sage);"><?php echo eb_icon('map-pin', 'eb-icon-md'); ?></span>
                            <div class="eb-meta-tile-label">Venue</div>
                            <div class="eb-meta-tile-value"><?php echo htmlspecialchars((string) $event_location, ENT_QUOTES, 'UTF-8'); ?></div>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if ($isPastEvent) : ?>
                    <div class="eb-stock-pill is-out">Concluded Event</div>
                <?php elseif ($stockCount > 0) : ?>
                    <div class="eb-stock-pill is-in"><?php echo $stockCount; ?> Seats Available</div>
                <?php endif; ?>

                <div class="eb-price-block">
                    <?php if ($effectivePrice > 0) : ?>
                        <span class="eb-price-main"><?php echo htmlspecialchars($currencySymbol, ENT_QUOTES, 'UTF-8') . number_format($effectivePrice); ?></span>
                        <?php if ($invMrp > $effectivePrice && $invMrp > 0) :
                            $savePct = (int) round((1 - ($effectivePrice / $invMrp)) * 100);
                        ?>
                            <span class="eb-price-strike"><?php echo htmlspecialchars($currencySymbol, ENT_QUOTES, 'UTF-8') . number_format($invMrp); ?></span>
                            <span class="eb-discount-pill">Save <?php echo $savePct; ?>%</span>
                        <?php endif; ?>
                    <?php else : ?>
                        <span class="eb-price-main" style="color:var(--eb-success);">Free Registration</span>
                    <?php endif; ?>
                </div>

                <?php if (!empty($event_highlight)) : ?>
                    <div class="eb-highlights-box">
                        <h2>Workshop Highlights</h2>
                        <div class="eb-prose">
                            <?php echo $event_highlight; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (!$isPastEvent) : ?>
                    <div class="eb-cta-group">
                        <span id="productInfo" class="eb-hidden" data-item-type="event"
                            value="<?php echo $eventId . '_' . $effectivePrice . '_1'; ?>"></span>

                        <?php if ($stockCount > 1) : ?>
                            <div class="eb-qty-control" aria-label="Number of seats">
                                <button type="button" id="decrease-quantity" aria-label="Decrease seats"><?php echo eb_icon('minus', 'eb-icon-sm'); ?></button>
                                <input type="number" id="quantity" value="1" min="1" max="<?php echo $stockCount; ?>" aria-label="Seat quantity">
                                <button type="button" id="increase-quantity" aria-label="Increase seats"><?php echo eb_icon('plus', 'eb-icon-sm'); ?></button>
                            </div>
                        <?php endif; ?>

                        <button type="button" id="addToCart" class="eb-btn eb-btn-primary">
                            <?php echo eb_icon('ticket', 'eb-icon-sm'); ?>
                            <span>Book Your Seat</span>
                        </button>

                        <a href="<?php echo htmlspecialchars($whatsappUrl, ENT_QUOTES, 'UTF-8'); ?>"
                            target="_blank" rel="noopener noreferrer"
                            class="eb-btn eb-btn-whatsapp">
                            <?php echo eb_icon('whatsapp', 'eb-icon-sm'); ?>
                            <span>WhatsApp</span>
                        </a>
                    </div>
                <?php else : ?>
                    <div class="eb-cta-group">
                        <a href="/events/" class="eb-btn eb-btn-primary">Browse Upcoming Workshops</a>
                        <a href="<?php echo htmlspecialchars($whatsappUrl, ENT_QUOTES, 'UTF-8'); ?>"
                            target="_blank" rel="noopener noreferrer"
                            class="eb-btn eb-btn-whatsapp">
                            <?php echo eb_icon('whatsapp', 'eb-icon-sm'); ?>
                            <span>Request Next Batch</span>
                        </a>
                    </div>
                <?php endif; ?>

                <div class="eb-info-card">
                    <h2 style="font-size:1.5rem;">Event Information</h2>
                    <div class="eb-info-list">
                        <div class="eb-info-row">
                            <span>Category</span>
                            <span><?php echo htmlspecialchars($categoryTitle, ENT_QUOTES, 'UTF-8'); ?></span>
                        </div>
                        <?php if (!empty($event_location)) : ?>
                            <div class="eb-info-row">
                                <span>Venue</span>
                                <span><?php echo htmlspecialchars(ucwords((string) $event_location), ENT_QUOTES, 'UTF-8'); ?></span>
                            </div>
                        <?php endif; ?>
                        <?php if ($stockCount > 0) : ?>
                            <div class="eb-info-row">
                                <span>Available Seats</span>
                                <span><?php echo $stockCount; ?></span>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <?php if (!empty($event_description)) : ?>
            <?php
            $decodedEventDesc = html_entity_decode((string) $event_description, ENT_QUOTES, 'UTF-8');
            $hasEventHtml = preg_match('/<\s*(?:p|div|h[1-6]|ul|ol|li|blockquote|pre|table|iframe|img|video|section|br)\b/i', $decodedEventDesc) === 1;
            ?>
            <section class="eb-section" style="padding-bottom:2rem;">
                <div class="eb-card">
                    <h2 style="font-size:2rem;margin-bottom:1rem;">About This Workshop</h2>
                    <div class="eb-prose">
                        <?php echo $hasEventHtml ? $decodedEventDesc : nl2br(htmlspecialchars($decodedEventDesc, ENT_QUOTES, 'UTF-8')); ?>
                    </div>
                </div>
            </section>
        <?php endif; ?>

        <?php if (!empty($event_map)) : ?>
            <section style="margin-top:2rem;">
                <h2 style="font-size:2rem;margin-bottom:1rem;">Event Location</h2>
                <div class="eb-map-card">
                    <div style="padding:1rem 1.25rem;border-bottom:1px solid var(--eb-border);font-weight:600;">
                        <?php echo htmlspecialchars((string) ($event_location ?? ''), ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                    <div>
                        <?php echo $event_map; ?>
                    </div>
                </div>
            </section>
        <?php endif; ?>

        <?php if (!empty($relatedEvents)) : ?>
            <section style="margin-top:3.5rem;">
                <div class="eb-section-head">
                    <div>
                        <p class="eb-eyebrow">Continue exploring</p>
                        <h2 class="eb-section-title" style="font-size:2.35rem;">More Workshops &amp; Events</h2>
                    </div>
                    <a href="/events/" class="eb-btn eb-btn-outline">View All Events</a>
                </div>
                <div class="eb-grid-3">
                    <?php foreach ($relatedEvents as $rIdx => $relEv) {
                        eb_render_event_card($relEv, $today, $rIdx + 3);
                    } ?>
                </div>
            </section>
        <?php endif; ?>
    </div>
</main>

<!-- Image Lightbox Modal -->
<div id="productLightboxModal" class="eb-lightbox" role="dialog" aria-modal="true" aria-label="Workshop gallery lightbox" hidden>
    <div class="eb-lightbox-bar">
        <span id="lightboxCounter" style="font-size:0.875rem;font-weight:600;">1 / <?php echo max(1, count($thumbnails)); ?></span>
        <div style="display:flex;gap:0.5rem;">
            <button type="button" id="lightboxZoomOut" class="eb-lightbox-btn" aria-label="Zoom out"><?php echo eb_icon('zoom-out', 'eb-icon-sm'); ?></button>
            <button type="button" id="lightboxZoomIn" class="eb-lightbox-btn" aria-label="Zoom in"><?php echo eb_icon('zoom-in', 'eb-icon-sm'); ?></button>
            <button type="button" id="lightboxCloseBtn" class="eb-lightbox-btn" aria-label="Close gallery"><?php echo eb_icon('close', 'eb-icon-sm'); ?></button>
        </div>
    </div>
    <div class="eb-lightbox-stage">
        <button type="button" id="lightboxPrevBtn" class="eb-lightbox-btn" aria-label="Previous image" style="position:absolute;left:1rem;">
            <?php echo eb_icon('chevron-left', 'eb-icon'); ?>
        </button>
        <img id="lightboxImage" src="" alt="<?php echo htmlspecialchars($eventTitle, ENT_QUOTES, 'UTF-8'); ?>">
        <button type="button" id="lightboxNextBtn" class="eb-lightbox-btn" aria-label="Next image" style="position:absolute;right:1rem;">
            <?php echo eb_icon('chevron-right', 'eb-icon'); ?>
        </button>
    </div>
</div>

<?php require_once 'footer.php'; ?>