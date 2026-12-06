<?php
$meta_robots = 'noindex, nofollow';
require_once 'header.php';
?>

<main id="main-content" class="eb-main">
    <div class="eb-status-wrap">
        <div class="eb-status-card">
            <div class="eb-status-icon is-warning">
                <?php echo eb_icon('bag', 'eb-icon-lg'); ?>
            </div>
            <h1 style="font-size:2.4rem;margin-bottom:0.5rem;">Your Booking Cart is Empty</h1>
            <p class="eb-lead" style="margin:0 auto 2rem;max-width:26rem;">
                Explore our upcoming floral workshops, creative ateliers, and live studio sessions to reserve your seat.
            </p>
            <div style="display:flex;flex-wrap:wrap;justify-content:center;gap:0.75rem;">
                <a href="/events/" class="eb-btn eb-btn-primary">Explore Workshops &amp; Events</a>
                <a href="/" class="eb-btn eb-btn-outline">Back to Homepage</a>
            </div>
        </div>
    </div>
</main>

<?php require_once 'footer.php'; ?>
