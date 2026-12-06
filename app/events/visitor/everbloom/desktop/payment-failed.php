<?php

$meta_robots = 'noindex, nofollow';
$meta_title = 'Payment Declined | ' . (defined('SITE_NAME') ? SITE_NAME : 'EverBloom');
require_once 'header.php';

$retryId = isset($_GET['id']) ? htmlspecialchars((string) $_GET['id'], ENT_QUOTES, 'UTF-8') : '';
?>

<main id="main-content" class="eb-main">
    <div class="eb-status-wrap">
        <div class="eb-status-card">
            <div class="eb-status-icon is-error"><?php echo eb_icon('close', 'eb-icon-lg'); ?></div>
            <h1 style="font-size:2.4rem;margin-bottom:0.5rem;">Payment Declined</h1>
            <p class="eb-lead" style="margin-bottom:1.75rem;">
                We couldn't complete your payment. Please try again or reach out to our team for assistance.
            </p>
            <div style="display:flex;flex-wrap:wrap;justify-content:center;gap:0.75rem;">
                <?php if ($retryId !== '') : ?>
                    <a href="/shipping/?id=<?php echo $retryId; ?>" class="eb-btn eb-btn-primary">Retry Payment</a>
                <?php else : ?>
                    <a href="/checkout/" class="eb-btn eb-btn-primary">Return to Checkout</a>
                <?php endif; ?>
                <a href="/" class="eb-btn eb-btn-outline">Back to Homepage</a>
            </div>
            <p style="margin-top:1.5rem;font-size:0.84rem;color:var(--eb-muted);">
                Need help? <a href="/contact-us/" style="text-decoration:underline;color:var(--eb-deep-sage);">Contact Support</a>
            </p>
        </div>
    </div>
</main>

<?php require_once 'footer.php'; ?>
