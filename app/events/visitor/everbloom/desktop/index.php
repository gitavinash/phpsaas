<?php

require_once __DIR__ . '/partials/seo-schema.php';
require_once __DIR__ . '/partials/event-card.php';

$today = date('Y-m-d');
$ebLoadEventsCss = true;
$ebShowMobileCta = true;

// Fetch active workshops / events from database for this site
$homeEvents = [];
$eventsSql = "SELECT e.*, l.link_url, c.category_title,
                     inv.inventory_price, inv.inventory_mrp, inv.inventory_currency_symbol, inv.inventory_currency,
                     inv.inventory_in_stock, inv.inventory_current_stock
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
              ORDER BY (e.event_start_date >= '{$today}') DESC, e.event_start_date ASC, e.event_id DESC
              LIMIT 6";

if ($eventsRes = mysqli_query($connection, $eventsSql)) {
    $seenIds = [];
    while ($row = mysqli_fetch_assoc($eventsRes)) {
        $eid = (int) ($row['event_id'] ?? 0);
        if ($eid > 0 && isset($seenIds[$eid])) {
            continue;
        }
        if ($eid > 0) {
            $seenIds[$eid] = true;
        }
        $homeEvents[] = $row;
    }
}

// Fetch latest active slider if configured in CMS
$heroSlide = null;
$siteVersionEsc = mysqli_real_escape_string($connection, (string) SITE_VERSION);
$sliderQuery = "SELECT *
                FROM " . TABLE_PREFIX . "slide
                WHERE slide_status = 1
                  AND slider_device IN ('{$siteVersionEsc}', 'desktop')
                  AND slide_site_id = " . (int) SITE_ID . "
                ORDER BY (slider_device = '{$siteVersionEsc}') DESC, slide_update DESC, slide_id DESC
                LIMIT 1";
if ($checkSlider = mysqli_query($connection, $sliderQuery)) {
    $heroSlide = mysqli_fetch_assoc($checkSlider) ?: null;
    mysqli_free_result($checkSlider);
}

$heroEyebrow = trim((string) ($heroSlide['slide_subtitle'] ?? ''));
if ($heroEyebrow === '') {
    $heroEyebrow = 'A world of flowers, thoughtfully taught';
}

$heroTitleRaw = trim((string) ($heroSlide['slide_title'] ?? ''));
if ($heroTitleRaw !== '') {
    $heroTitleEscaped = htmlspecialchars($heroTitleRaw, ENT_QUOTES, 'UTF-8');
    $heroTitleHtml = nl2br(str_ireplace(
        ['&lt;em&gt;', '&lt;/em&gt;', '&lt;br&gt;', '&lt;br/&gt;', '&lt;br /&gt;'],
        ['<em>', '</em>', '<br>', '<br>', '<br>'],
        $heroTitleEscaped
    ));
} else {
    $heroTitleHtml = 'Turn your love for flowers <em>into an art.</em>';
}

$heroCopy = trim((string) ($heroSlide['slide_description'] ?? ''));
if ($heroCopy === '') {
    $heroCopy = 'Learn to see, style, and create with seasonal blooms. From your first hands-on arrangement to building a professional floral practice, reserve a workshop that meets you where you are.';
}

$heroCtaText = trim((string) ($heroSlide['slider_cta'] ?? ''));
if ($heroCtaText === '') {
    $heroCtaText = 'Explore Workshops';
}

$heroCtaLink = trim((string) ($heroSlide['slide_link'] ?? ''));
if ($heroCtaLink === '' || preg_match('/^\s*(javascript|data|vbscript):/i', $heroCtaLink)) {
    $heroCtaLink = '/events/';
}

$heroCta2Text = trim((string) ($heroSlide['slider_cta2'] ?? ''));
if ($heroCta2Text === '') {
    $heroCta2Text = 'Upcoming Schedule';
}

$heroCta2Link = trim((string) ($heroSlide['slide_link2'] ?? ''));
if ($heroCta2Link === '' || preg_match('/^\s*(javascript|data|vbscript):/i', $heroCta2Link)) {
    $heroCta2Link = '#programmes';
}

$heroImg = trim((string) ($heroSlide['slide_image'] ?? ''));
if ($heroImg === '') {
    $heroImg = !empty($homeEvents[0]['event_image'])
        ? (string) $homeEvents[0]['event_image']
        : '/lib/resource/ui/img/logo.png';
}

$homeFaqs = [
    [
        'q' => 'Who can join the workshops and events?',
        'a' => 'Our programmes welcome first-time enthusiasts, hobbyists, intermediate designers, and aspiring event professionals. Choose a session aligned with your current goals.'
    ],
    [
        'q' => 'Do I need prior experience?',
        'a' => 'No prior experience is required for beginner-level workshops. Intermediate and professional certificate programmes note any recommended foundation on their event page.'
    ],
    [
        'q' => 'Are blooms, tools, and materials included?',
        'a' => 'All training flowers, conditioning vessels, and studio tools needed during each hands-on session are provided unless stated otherwise on the event details page.'
    ],
    [
        'q' => 'How do I book my seat online?',
        'a' => 'Select any workshop, review the schedule and seat availability, and click Book Your Seat to reserve your spot through our secure online checkout.'
    ],
    [
        'q' => 'Will I receive a certificate?',
        'a' => 'Selected masterclasses and multi-day professional programmes include a certificate of participation or completion after the practical session.'
    ],
    [
        'q' => 'Are private group or 1-to-1 sessions available?',
        'a' => 'Yes, private studio workshops and custom corporate floral events can be arranged on request via our contact page or WhatsApp.'
    ],
];

// Technical SEO schemas
$ebExtraSchemas = [];
if (!empty($homeEvents)) {
    $ebExtraSchemas[] = eb_item_list_schema($homeEvents, 'Featured Workshops & Events');
}
$ebExtraSchemas[] = eb_faq_schema($homeFaqs);

require_once 'header.php';
?>

<main id="main-content" class="eb-main">
    <section id="home" class="eb-hero">
        <div class="eb-container">
            <div class="eb-hero-grid">
                <div class="reveal">
                    <p class="eb-eyebrow"><?php echo htmlspecialchars($heroEyebrow, ENT_QUOTES, 'UTF-8'); ?></p>
                    <h1 class="eb-hero-title"><?php echo $heroTitleHtml; ?></h1>
                    <p class="eb-hero-copy">
                        <?php echo nl2br(htmlspecialchars($heroCopy, ENT_QUOTES, 'UTF-8')); ?>
                    </p>
                    <div class="eb-hero-actions">
                        <a href="<?php echo htmlspecialchars($heroCtaLink, ENT_QUOTES, 'UTF-8'); ?>" class="eb-btn eb-btn-primary">
                            <span><?php echo htmlspecialchars($heroCtaText, ENT_QUOTES, 'UTF-8'); ?></span>
                            <?php echo eb_icon('arrow-right', 'eb-icon-sm'); ?>
                        </a>
                        <a href="<?php echo htmlspecialchars($heroCta2Link, ENT_QUOTES, 'UTF-8'); ?>" class="eb-btn eb-btn-outline"><?php echo htmlspecialchars($heroCta2Text, ENT_QUOTES, 'UTF-8'); ?></a>
                    </div>
                    <div class="eb-hero-pillars">
                        <div class="eb-pillar">
                            <span class="eb-pillar-icon"><?php echo eb_icon('flower', 'eb-icon-md'); ?></span>
                            <span class="eb-pillar-label">Hands-on<br>learning</span>
                        </div>
                        <div class="eb-pillar">
                            <span class="eb-pillar-icon"><?php echo eb_icon('sparkles', 'eb-icon-md'); ?></span>
                            <span class="eb-pillar-label">Practical<br>guidance</span>
                        </div>
                        <div class="eb-pillar">
                            <span class="eb-pillar-icon"><?php echo eb_icon('award', 'eb-icon-md'); ?></span>
                            <span class="eb-pillar-label">Certificates on<br>select courses</span>
                        </div>
                    </div>
                </div>

                <div class="eb-hero-media reveal">
                    <div class="eb-hero-ring" aria-hidden="true"></div>
                    <div class="eb-hero-arch">
                        <?php
                        $heroImgAlt = $heroTitleRaw !== ''
                            ? trim(strip_tags($heroTitleRaw))
                            : ($ebSiteName . ' floral workshop arrangement');
                        ?>
                        <img src="<?php echo htmlspecialchars($heroImg, ENT_QUOTES, 'UTF-8'); ?>"
                            alt="<?php echo htmlspecialchars($heroImgAlt, ENT_QUOTES, 'UTF-8'); ?>"
                            width="720"
                            height="560"
                            loading="eager"
                            fetchpriority="high">
                        <div class="eb-image-wash"></div>
                        <div class="eb-hero-arch-caption">
                            <div>
                                <p class="eb-eyebrow eb-eyebrow--light">Create with intention</p>
                                <p class="serif-display" style="color:#fff;font-size:1.85rem;margin:0.2rem 0 0;">The art of arranging</p>
                            </div>
                            <a href="#programmes" class="eb-hero-arch-circle" aria-label="Jump to workshops">
                                <?php echo eb_icon('arrow-down-right', 'eb-icon'); ?>
                            </a>
                        </div>
                    </div>
                    <div class="eb-hero-float-card">
                        <div class="serif-display">Learn. Make. Bloom.</div>
                        <p>A creative studio for curious hands and floral minds.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- UPCOMING WORKSHOPS & EVENTS (DYNAMIC FROM DATABASE) -->
    <section id="programmes" class="eb-section eb-section--paper">
        <div class="eb-container">
            <div class="eb-section-head reveal">
                <div>
                    <p class="eb-eyebrow">Find your starting point</p>
                    <h2 class="eb-section-title">Workshops &amp; Programmes</h2>
                </div>
                <p class="eb-section-sub">
                    Explore live upcoming sessions, masterclasses, and curated floral workshops. Book your seat directly online.
                </p>
            </div>

            <?php if (!empty($homeEvents)) : ?>
                <div class="eb-grid-3">
                    <?php foreach ($homeEvents as $idx => $ev) {
                        eb_render_event_card($ev, $today, $idx);
                    } ?>
                </div>
                <!-- <div style="margin-top:2.5rem;text-align:center;">
                    <a href="/events/" class="eb-btn eb-btn-outline">
                        <span>View All Events &amp; Workshops</span>
                        <?php echo eb_icon('arrow-right', 'eb-icon-sm'); ?>
                    </a>
                </div> -->
            <?php else : ?>
                <div class="events-empty-card">
                    <div class="events-empty-icon"><?php echo eb_icon('calendar', 'eb-icon-lg'); ?></div>
                    <h3>New Workshops Coming Soon</h3>
                    <p>Our upcoming floral workshops and seasonal masterclasses are being scheduled. Reach out to reserve private or upcoming group seats.</p>
                    <a data-wa data-message="Hello, please share upcoming workshop dates." href="/contact-us/" class="eb-btn eb-btn-primary">
                        <span>Enquire on WhatsApp</span>
                        <?php echo eb_icon('whatsapp', 'eb-icon-sm'); ?>
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- WHAT YOU'LL DISCOVER -->
    <section class="eb-section eb-section--oat">
        <div class="eb-container">
            <div class="eb-section-head-center reveal">
                <p class="eb-eyebrow">A world of techniques</p>
                <h2 class="eb-section-title">What you'll discover</h2>
                <p class="eb-lead" style="margin-top:0.75rem;">
                    Explore the creative and practical foundations of floristry across our curated workshops and certificate programmes.
                </p>
            </div>
            <div class="eb-discover-grid">
                <?php
                $pillars = [
                    'Arrangements & bouquets',
                    'Flower care & conditioning',
                    'Colour & design principles',
                    'Floral styling & installations',
                    'Gifting & presentation',
                    'The business of floristry',
                ];
                foreach ($pillars as $i => $pillarTitle) :
                    $tileImg = !empty($homeEvents[$i]['event_image']) ? (string) $homeEvents[$i]['event_image'] : (!empty($homeEvents[0]['event_image']) ? (string) $homeEvents[0]['event_image'] : '');
                ?>
                    <div class="eb-discover-tile reveal">
                        <?php if ($tileImg !== '') : ?>
                            <img src="<?php echo htmlspecialchars($tileImg, ENT_QUOTES, 'UTF-8'); ?>"
                                alt="<?php echo htmlspecialchars($pillarTitle, ENT_QUOTES, 'UTF-8'); ?>"
                                width="420" height="320" loading="lazy" decoding="async">
                        <?php endif; ?>
                        <div class="eb-image-wash"></div>
                        <p class="eb-discover-label"><?php echo htmlspecialchars($pillarTitle, ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- FLAGSHIP FEATURE -->
    <section id="professional" class="eb-section eb-section--sage">
        <div class="eb-container">
            <div class="eb-grid-2">
                <div class="eb-arch-photo reveal">
                    <?php
                    $flagshipImg = !empty($homeEvents[0]['event_image']) ? (string) $homeEvents[0]['event_image'] : '';
                    if ($flagshipImg !== '') :
                    ?>
                        <img src="<?php echo htmlspecialchars($flagshipImg, ENT_QUOTES, 'UTF-8'); ?>"
                            alt="Flagship Professional Florist Workshop"
                            width="600" height="540" loading="lazy" decoding="async">
                    <?php endif; ?>
                    <div class="eb-badge-card">
                        <p class="eb-eyebrow">Flagship programme</p>
                        <div class="serif-display">Create with confidence</div>
                    </div>
                </div>

                <div class="reveal">
                    <p class="eb-eyebrow eb-eyebrow--light">Professional Certificate Course</p>
                    <h2 class="eb-section-title" style="margin-top:0.75rem;">
                        The Professional <em style="color:#e0d4c2;font-style:italic;">Florist Programme.</em>
                    </h2>
                    <p style="margin-top:1.25rem;color:rgba(252,250,246,0.82);font-size:0.95rem;line-height:1.7;">
                        Designed for creatives launching a floral studio, collaborating with event houses, or stepping into full-time floral design—covering foundational mechanics to large-scale installations.
                    </p>
                    <div class="eb-day-grid">
                        <div class="eb-day-card">
                            <span>Day 01</span>
                            <h3>Floral Foundations</h3>
                            <p>Flower identification, conditioning, mechanics, bouquets, and colour theory.</p>
                        </div>
                        <div class="eb-day-card">
                            <span>Day 02</span>
                            <h3>Contemporary Design</h3>
                            <p>Tabletop styling, framing, free-style design, height, and luxury vase work.</p>
                        </div>
                        <div class="eb-day-card">
                            <span>Day 03</span>
                            <h3>Gifting &amp; Business</h3>
                            <p>Luxury hampers, costing, wastage planning, vendor sourcing, and portfolio prep.</p>
                        </div>
                        <div class="eb-day-card">
                            <span>Day 04</span>
                            <h3>Grand Installation</h3>
                            <p>Plan, budget, and construct a statement floral installation with assessment.</p>
                        </div>
                    </div>
                    <div class="eb-price-cta-row">
                        <a href="/#programmes" class="eb-btn eb-btn-paper">
                            <span>Browse Upcoming Batches</span>
                            <?php echo eb_icon('arrow-up-right', 'eb-icon-sm'); ?>
                        </a>
                        <a data-wa data-message="Hello, I would like to enquire about the Professional Florist Programme." href="/contact-us/" class="eb-btn eb-btn-outline" style="color:#fff;border-color:rgba(255,255,255,0.4);">
                            <span>Enquire via WhatsApp</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- HOW IT WORKS -->
    <section class="eb-section">
        <div class="eb-container">
            <div class="eb-section-head-center reveal">
                <p class="eb-eyebrow">Your next creative chapter</p>
                <h2 class="eb-section-title">Three steps to bloom</h2>
            </div>
            <div class="eb-steps-grid">
                <div class="eb-step-card reveal">
                    <div class="eb-step-num">01</div>
                    <h3>Choose your workshop</h3>
                    <p>Explore upcoming dates and find the creative level and format that matches your goals.</p>
                </div>
                <div class="eb-step-card reveal">
                    <div class="eb-step-num">02</div>
                    <h3>Reserve your seat</h3>
                    <p>Add your workshop pass to your cart and complete instant booking through secure checkout.</p>
                </div>
                <div class="eb-step-card reveal">
                    <div class="eb-step-num">03</div>
                    <h3>Learn, create &amp; take away</h3>
                    <p>Immerse yourself in the studio and take home your finished floral designs and workbook.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- FAQ -->
    <section id="faq" class="eb-section eb-section--paper">
        <div class="eb-container">
            <div class="eb-faq-layout">
                <div class="reveal">
                    <p class="eb-eyebrow">A few helpful details</p>
                    <h2 class="eb-section-title">Good to<br>know.</h2>
                    <p class="eb-lead" style="margin-top:1rem;max-width:20rem;">
                        Have another question? Message our team and we'll help you choose the right session.
                    </p>
                    <a data-wa data-message="Hello, I have a question about upcoming workshops." href="/contact-us/" class="eb-btn eb-btn-outline" style="margin-top:1.25rem;">
                        <span>Ask us on WhatsApp</span>
                        <?php echo eb_icon('arrow-up-right', 'eb-icon-sm'); ?>
                    </a>
                </div>
                <div class="reveal">
                    <?php foreach ($homeFaqs as $faq) : ?>
                        <div class="faq-item" aria-expanded="false">
                            <button type="button" class="faq-trigger" aria-expanded="false">
                                <span><?php echo htmlspecialchars($faq['q'], ENT_QUOTES, 'UTF-8'); ?></span>
                                <span class="faq-icon"><?php echo eb_icon('plus', 'eb-icon'); ?></span>
                            </button>
                            <div class="faq-answer">
                                <p><?php echo htmlspecialchars($faq['a'], ENT_QUOTES, 'UTF-8'); ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- FINAL CTA -->
    <section class="eb-section eb-section--sand eb-cta-band">
        <div class="eb-container-narrow reveal">
            <p class="eb-eyebrow" style="color:var(--eb-deep-sage);">Make room for something beautiful</p>
            <h2>Your floral journey<br><em>starts here.</em></h2>
            <p class="eb-lead" style="margin:1.25rem auto 2rem;max-width:34rem;color:var(--eb-ink);">
                Discover the art of flowers, build lasting creative confidence, and reserve your place at our next studio session.
            </p>
            <a href="/#programmes" class="eb-btn eb-btn-primary">
                <span>Book Your Workshop</span>
                <?php echo eb_icon('arrow-up-right', 'eb-icon-sm'); ?>
            </a>
        </div>
    </section>
</main>

<?php require_once 'footer.php'; ?>