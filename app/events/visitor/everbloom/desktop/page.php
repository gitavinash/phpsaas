<?php

require_once __DIR__ . '/partials/seo-schema.php';

$titleText = isset($page_title) ? (string) $page_title : (defined('SITE_NAME') ? SITE_NAME : 'Page');
$ebExtraSchemas = [
    eb_breadcrumb_schema([
        ['name' => 'Home', 'url' => '/'],
        ['name' => $titleText, 'url' => ACTIVE_URL],
    ]),
    [
        '@context' => 'https://schema.org',
        '@type' => 'WebPage',
        'name' => $titleText,
        'url' => eb_abs_url(ACTIVE_URL),
    ],
];

include_once 'header.php';
?>

<main id="main-content" class="eb-main">
    <div class="eb-container-narrow" style="padding-block:2.5rem 4.5rem;">
        <nav class="eb-breadcrumb" aria-label="Breadcrumb">
            <ol>
                <li><a href="/">Home</a></li>
                <li class="eb-breadcrumb-sep" aria-hidden="true">/</li>
                <li aria-current="page"><?php echo htmlspecialchars($titleText, ENT_QUOTES, 'UTF-8'); ?></li>
            </ol>
        </nav>

        <article class="eb-card">
            <h1 style="font-size:clamp(2.1rem,4vw,3.1rem);margin-bottom:1.25rem;">
                <?php echo htmlspecialchars($titleText, ENT_QUOTES, 'UTF-8'); ?>
            </h1>
            <div class="eb-prose">
                <?php echo $page_description ?? ''; ?>
            </div>
        </article>
    </div>
</main>

<?php include_once 'footer.php'; ?>
