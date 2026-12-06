<?php

/**
 * EverBloom Reusable Event / Workshop Card Component
 * Expects $event associative array (from isw_event + isw_link + isw_category + isw_inventory).
 */
if (!function_exists('eb_render_event_card')) {
    function eb_render_event_card(array $event, string $today, int $cardIndex = 0): void
    {
        $eventId = (int) ($event['event_id'] ?? 0);
        $eventTitle = ucwords(trim((string) ($event['event_title'] ?? 'Floral Workshop')));
        $categoryName = !empty($event['category_title']) ? ucwords((string) $event['category_title']) : 'Workshop';
        $eventImg = !empty($event['event_image'])
            ? (string) $event['event_image']
            : (!empty($event['event_thumbnail']) ? (string) $event['event_thumbnail'] : '');
        $eventLink = !empty($event['link_url']) ? (string) $event['link_url'] : ('/events/?id=' . $eventId);

        $startDate = (string) ($event['event_start_date'] ?? '');
        $hasDate = ($startDate !== '' && $startDate !== '0000-00-00');
        $dateDay = $hasDate ? date('d', strtotime($startDate)) : '--';
        $dateMonth = $hasDate ? date('M', strtotime($startDate)) : 'TBA';
        $fullDateStr = $hasDate ? date('D, d M Y', strtotime($startDate)) : 'Date TBA';

        $isPast = ($hasDate && $startDate < $today);

        $startTime = (string) ($event['event_start_time'] ?? '');
        $endTime = (string) ($event['event_end_time'] ?? '');
        $hasTime = ($startTime !== '' && $startTime !== '00:00:00');
        $timeStart = $hasTime ? date('h:i A', strtotime($startTime)) : '';
        $hasEndTime = ($endTime !== '' && $endTime !== '00:00:00');
        $timeEnd = $hasEndTime ? date('h:i A', strtotime($endTime)) : '';
        $timeStr = $hasTime ? ($timeStart . ($hasEndTime ? ' - ' . $timeEnd : '')) : '';

        $invPrice = (float) ($event['inventory_price'] ?? 0);
        $invMrp = (float) ($event['inventory_mrp'] ?? 0);
        $price = ($invPrice > 0 ? $invPrice : $invMrp);
        $mrp = $invMrp;
        $currencySymbol = !empty($event['inventory_currency_symbol']) ? (string) $event['inventory_currency_symbol'] : '₹';
        $discount = ($invPrice > 0 && $invMrp > 0 && $invPrice < $invMrp)
            ? (int) round((($invMrp - $invPrice) / $invMrp) * 100)
            : 0;

        $locationRaw = !empty($event['event_location']) ? (string) $event['event_location'] : 'Venue TBA';
        $locationStr = htmlspecialchars($locationRaw, ENT_QUOTES, 'UTF-8');
        $seatsAvailable = isset($event['inventory_current_stock']) ? (int) $event['inventory_current_stock'] : 0;

        $excerpt = '';
        if (!empty($event['event_highlight'])) {
            $excerpt = eb_plain_text((string) $event['event_highlight'], 115);
        } elseif (!empty($event['event_description'])) {
            $excerpt = eb_plain_text((string) $event['event_description'], 115);
        }

        $searchIndex = function_exists('mb_strtolower')
            ? mb_strtolower($eventTitle . ' ' . $categoryName . ' ' . $locationRaw . ' ' . $fullDateStr, 'UTF-8')
            : strtolower($eventTitle . ' ' . $categoryName . ' ' . $locationRaw . ' ' . $fullDateStr);
        ?>
        <article class="event-card<?= $isPast ? ' is-past' : '' ?>"
                 data-search="<?= htmlspecialchars($searchIndex, ENT_QUOTES, 'UTF-8') ?>">
            <div class="event-card-media-wrap">
                <?php if ($eventImg !== ''): ?>
                    <img src="<?= htmlspecialchars($eventImg, ENT_QUOTES, 'UTF-8') ?>"
                         alt="<?= htmlspecialchars($eventTitle, ENT_QUOTES, 'UTF-8') ?>"
                         class="event-card-media"
                         width="640"
                         height="440"
                         loading="<?= $cardIndex < 3 ? 'eager' : 'lazy' ?>"
                         decoding="async">
                <?php else: ?>
                    <div class="event-card-media-fallback" aria-hidden="true">
                        <?= eb_icon('flower', 'eb-icon-xl') ?>
                    </div>
                <?php endif; ?>
                <span class="event-level-badge"><?= htmlspecialchars($categoryName, ENT_QUOTES, 'UTF-8') ?></span>
                <?php if ($isPast): ?>
                    <span class="event-status-badge is-past">Concluded</span>
                <?php elseif ($discount > 0): ?>
                    <span class="event-status-badge is-discount"><?= $discount ?>% OFF</span>
                <?php elseif ($seatsAvailable > 0): ?>
                    <span class="event-status-badge is-seats"><?= $seatsAvailable ?> seats left</span>
                <?php endif; ?>
            </div>

            <div class="event-card-body">
                <header class="event-card-header">
                    <div class="event-card-badges">
                        <time class="event-date-pill"<?= $hasDate ? ' datetime="' . htmlspecialchars($startDate, ENT_QUOTES, 'UTF-8') . '"' : '' ?>>
                            <span><?= htmlspecialchars($dateDay, ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="event-date-month"><?= htmlspecialchars($dateMonth, ENT_QUOTES, 'UTF-8') ?></span>
                        </time>
                        <div class="event-card-title-wrap">
                            <h3 class="event-card-title">
                                <a href="<?= htmlspecialchars($eventLink, ENT_QUOTES, 'UTF-8') ?>" class="event-card-link">
                                    <?= htmlspecialchars($eventTitle, ENT_QUOTES, 'UTF-8') ?>
                                </a>
                            </h3>
                        </div>
                    </div>
                </header>

                <?php if ($excerpt !== ''): ?>
                    <p class="event-card-excerpt"><?= htmlspecialchars($excerpt, ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>

                <dl class="event-card-meta">
                    <div class="event-meta-row">
                        <dt class="sr-only">Date &amp; Time</dt>
                        <dd>
                            <?= eb_icon('calendar', 'eb-icon-sm') ?>
                            <span><?= htmlspecialchars($fullDateStr . ($timeStr !== '' ? ' · ' . $timeStr : ''), ENT_QUOTES, 'UTF-8') ?></span>
                        </dd>
                    </div>
                    <div class="event-meta-row">
                        <dt class="sr-only">Location</dt>
                        <dd>
                            <?= eb_icon('map-pin', 'eb-icon-sm') ?>
                            <span><?= $locationStr ?></span>
                        </dd>
                    </div>
                </dl>

                <footer class="event-card-footer">
                    <div class="event-price">
                        <?php if ($price > 0): ?>
                            <span class="event-price-current"><?= htmlspecialchars($currencySymbol, ENT_QUOTES, 'UTF-8') . number_format($price) ?></span>
                            <?php if ($discount > 0 && !$isPast): ?>
                                <span class="event-price-mrp"><?= htmlspecialchars($currencySymbol, ENT_QUOTES, 'UTF-8') . number_format($mrp) ?></span>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="event-price-free">Free Entry</span>
                        <?php endif; ?>
                    </div>
                    <span class="event-card-cta" aria-hidden="true">
                        <span><?= $isPast ? 'View details' : 'Book seat' ?></span>
                        <?= eb_icon('arrow-up-right', 'eb-icon-sm') ?>
                    </span>
                </footer>
            </div>
        </article>
        <?php
    }
}
