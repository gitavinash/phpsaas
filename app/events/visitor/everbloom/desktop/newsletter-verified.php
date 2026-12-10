<?php

$meta_robots = 'noindex, nofollow';
$isVerified = !empty($verifyOk);
$headingText = !empty($verifyTitle) ? (string) $verifyTitle : ($isVerified ? 'Subscription Verified' : 'Verification Notice');
$bodyMessage = !empty($verifyMessage) ? (string) $verifyMessage : ($isVerified ? 'Thank you! Your newsletter subscription is now confirmed.' : 'We could not verify this newsletter link.');
$verifiedEmail = isset($verifyEmail) ? (string) $verifyEmail : '';
$meta_title = $headingText . ' | ' . (defined('SITE_NAME') ? SITE_NAME : 'EverBloom');

require_once 'header.php';
?>

<main id="main-content" class="eb-main">
    <div class="eb-status-wrap">
        <div class="eb-status-card">
            <div class="eb-status-icon <?php echo $isVerified ? 'is-success' : 'is-error'; ?>">
                <?php echo eb_icon($isVerified ? 'check-circle' : 'alert', 'eb-icon-lg'); ?>
            </div>
            <h1 style="font-size:2.3rem;margin-bottom:0.5rem;">
                <?php echo htmlspecialchars($headingText, ENT_QUOTES, 'UTF-8'); ?>
            </h1>
            <?php if ($verifiedEmail !== '') : ?>
                <div class="eb-nl-dialog-pill" style="margin-bottom:0.9rem;">
                    <?php echo eb_icon('mail', 'eb-icon-sm'); ?>
                    <span><?php echo htmlspecialchars($verifiedEmail, ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
            <?php endif; ?>
            <p class="eb-lead" style="margin-bottom:1.75rem;">
                <?php echo htmlspecialchars($bodyMessage, ENT_QUOTES, 'UTF-8'); ?>
            </p>
            <a href="/" class="eb-btn eb-btn-primary">Return to Homepage</a>
        </div>
    </div>
</main>

<?php require_once 'footer.php'; ?>
