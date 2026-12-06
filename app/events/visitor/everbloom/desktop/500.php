<?php

http_response_code(500);
$meta_robots = 'noindex, nofollow';
$meta_title = 'Something Went Wrong (500) | ' . (defined('SITE_NAME') ? SITE_NAME : 'EverBloom');
$meta_description = 'An unexpected server error occurred.';

include_once 'header.php';
?>

<main id="main-content" class="eb-main">
    <div class="eb-status-wrap">
        <div class="eb-status-card">
            <div class="eb-status-icon is-error"><?php echo eb_icon('alert', 'eb-icon-lg'); ?></div>
            <p class="eb-eyebrow">Error 500</p>
            <h1 style="font-size:clamp(2.4rem,5vw,3.4rem);margin:0.5rem 0;">Something Went Wrong</h1>
            <p class="eb-lead" style="margin:0 auto 1.75rem;max-width:28rem;">
                We encountered a temporary issue loading this page. Please try again in a moment or return to the homepage.
            </p>
            <div style="display:flex;flex-wrap:wrap;justify-content:center;gap:0.75rem;">
                <a href="/" class="eb-btn eb-btn-primary">Return to Homepage</a>
                <a href="/contact-us/" class="eb-btn eb-btn-outline">Contact Support</a>
            </div>
        </div>
    </div>
</main>

<?php include_once 'footer.php'; ?>
