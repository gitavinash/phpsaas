<?php

require_once __DIR__ . '/partials/seo-schema.php';

$postTitleDisplay = isset($post_title) ? (string) $post_title : 'Article';
$postImg = isset($post_image) ? (string) $post_image : '';
$postDate = isset($post_time) ? date('c', strtotime((string) $post_time)) : date('c');

$articleSchema = [
    '@context' => 'https://schema.org',
    '@type' => 'Article',
    'headline' => $postTitleDisplay,
    'datePublished' => $postDate,
    'author' => [
        '@type' => 'Person',
        'name' => isset($profile_display_name) && $profile_display_name !== '' ? (string) $profile_display_name : SITE_NAME,
    ],
    'publisher' => [
        '@type' => 'Organization',
        'name' => SITE_NAME,
        'logo' => [
            '@type' => 'ImageObject',
            'url' => SITE_LOGO,
        ],
    ],
];
if ($postImg !== '') {
    $articleSchema['image'] = [eb_abs_url($postImg)];
}

$ebExtraSchemas = [
    eb_breadcrumb_schema([
        ['name' => 'Home', 'url' => '/'],
        ['name' => $postTitleDisplay, 'url' => ACTIVE_URL],
    ]),
    $articleSchema,
];

include_once 'header.php';
?>

<main id="main-content" class="eb-main">
    <div class="eb-container-narrow" style="padding-block:2.5rem 4.5rem;">
        <nav class="eb-breadcrumb" aria-label="Breadcrumb">
            <ol>
                <li><a href="/">Home</a></li>
                <li class="eb-breadcrumb-sep" aria-hidden="true">/</li>
                <li aria-current="page"><?php echo htmlspecialchars($postTitleDisplay, ENT_QUOTES, 'UTF-8'); ?></li>
            </ol>
        </nav>

        <article class="eb-card">
            <?php if (!empty($category_title)) : ?>
                <div class="eb-category-pill"><?php echo htmlspecialchars((string) $category_title, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>
            <h1 style="font-size:clamp(2.1rem,4vw,3.1rem);margin-bottom:1rem;">
                <?php echo htmlspecialchars($postTitleDisplay, ENT_QUOTES, 'UTF-8'); ?>
            </h1>
            <?php if ($postImg !== '') : ?>
                <div style="margin:1.25rem 0 1.75rem;border-radius:var(--eb-radius);overflow:hidden;">
                    <img src="<?php echo htmlspecialchars($postImg, ENT_QUOTES, 'UTF-8'); ?>"
                         alt="<?php echo htmlspecialchars($postTitleDisplay, ENT_QUOTES, 'UTF-8'); ?>"
                         style="width:100%;max-height:420px;object-fit:cover;">
                </div>
            <?php endif; ?>
            <div class="eb-prose">
                <?php echo $post_description ?? ''; ?>
            </div>
        </article>
    </div>
</main>

<?php include_once 'footer.php'; ?>
