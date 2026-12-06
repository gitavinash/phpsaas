<?php

http_response_code(404);
$meta_robots = 'noindex, nofollow';
$meta_title = 'Page Not Found (404) | ' . (defined('SITE_NAME') ? SITE_NAME : 'EverBloom');
$meta_description = 'The requested page could not be found.';

include_once 'header.php';
?>

<main id="main-content" class="eb-main">
    <div class="eb-status-wrap">
        <div class="eb-status-card">
            <div class="eb-status-icon is-warning"><?php echo eb_icon('flower', 'eb-icon-lg'); ?></div>
            <p class="eb-eyebrow">Error 404</p>
            <h1 style="font-size:clamp(2.5rem,5vw,3.6rem);margin:0.5rem 0;">Page Not Found</h1>
            <p class="eb-lead" style="margin:0 auto 1.75rem;max-width:28rem;">
                We couldn't find the page you were looking for. Search for a workshop or browse our upcoming calendar below.
            </p>

            <form action="/search/" method="GET" role="search" style="display:flex;gap:0.5rem;max-width:26rem;margin:0 auto 1.75rem;">
                <label for="error404Search" class="sr-only">Search workshops</label>
                <input id="error404Search" type="search" name="q" placeholder="Search workshops &amp; events..." class="eb-input" required>
                <button type="submit" class="eb-btn eb-btn-primary">Search</button>
            </form>

            <div style="display:flex;flex-wrap:wrap;justify-content:center;gap:0.75rem;">
                <a href="/events/" class="eb-btn eb-btn-outline">Explore Workshops</a>
                <a href="/" class="eb-btn eb-btn-outline">Back to Homepage</a>
            </div>
        </div>
    </div>
</main>

<?php include_once 'footer.php'; ?>
