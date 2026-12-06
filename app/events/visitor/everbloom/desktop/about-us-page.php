<?php

require_once __DIR__ . '/partials/seo-schema.php';

$pageTitleDisplay = !empty($page_title) ? (string) $page_title : 'About Us';
$ebExtraSchemas = [
    eb_breadcrumb_schema([
        ['name' => 'Home', 'url' => '/'],
        ['name' => $pageTitleDisplay, 'url' => ACTIVE_URL],
    ]),
    [
        '@context' => 'https://schema.org',
        '@type' => 'AboutPage',
        'name' => $pageTitleDisplay,
        'url' => eb_abs_url(ACTIVE_URL),
    ],
];

include_once 'header.php';
?>

<main id="main-content" class="eb-main">
    <section class="eb-section eb-section--paper">
        <div class="eb-container-narrow">
            <nav class="eb-breadcrumb" aria-label="Breadcrumb">
                <ol>
                    <li><a href="/">Home</a></li>
                    <li class="eb-breadcrumb-sep" aria-hidden="true">/</li>
                    <li aria-current="page"><?php echo htmlspecialchars($pageTitleDisplay, ENT_QUOTES, 'UTF-8'); ?></li>
                </ol>
            </nav>

            <p class="eb-eyebrow">Our Studio Story</p>
            <h1 class="eb-hero-title" style="max-width:44rem;margin-top:0.75rem;">
                Crafting meaningful <em>floral experiences.</em>
            </h1>
            <p class="eb-lead" style="margin-top:1.25rem;max-width:42rem;">
                <?php echo !empty($page_description) ? $page_description : 'We bring together hands-on floral craftsmanship, thoughtful design principles, and an inspiring studio community for learners and creators at every stage.'; ?>
            </p>
        </div>
    </section>

    <section class="eb-section">
        <div class="eb-container">
            <div class="eb-grid-3">
                <div class="eb-card">
                    <span style="color:var(--eb-sage);"><?php echo eb_icon('flower', 'eb-icon-lg'); ?></span>
                    <h2 style="font-size:1.75rem;margin-top:1rem;">Hands-on Craft</h2>
                    <p class="eb-lead" style="font-size:0.9rem;margin-top:0.5rem;">
                        Every workshop focuses on learning by making—conditioning fresh blooms, mastering mechanics, and building tactile arrangements.
                    </p>
                </div>
                <div class="eb-card">
                    <span style="color:var(--eb-sage);"><?php echo eb_icon('sparkles', 'eb-icon-lg'); ?></span>
                    <h2 style="font-size:1.75rem;margin-top:1rem;">Intentional Design</h2>
                    <p class="eb-lead" style="font-size:0.9rem;margin-top:0.5rem;">
                        We balance seasonal textures, natural movement, and colour harmony across intimate sessions and grand installations.
                    </p>
                </div>
                <div class="eb-card">
                    <span style="color:var(--eb-sage);"><?php echo eb_icon('award', 'eb-icon-lg'); ?></span>
                    <h2 style="font-size:1.75rem;margin-top:1rem;">Creative Community</h2>
                    <p class="eb-lead" style="font-size:0.9rem;margin-top:0.5rem;">
                        Whether joining for mindful weekend joy or launching a floral business, our mentors guide every step.
                    </p>
                </div>
            </div>
            <div style="text-align:center;margin-top:2.5rem;">
                <a href="/events/" class="eb-btn eb-btn-primary">Explore Upcoming Workshops</a>
            </div>
        </div>
    </section>
</main>

<?php include_once 'footer.php'; ?>
