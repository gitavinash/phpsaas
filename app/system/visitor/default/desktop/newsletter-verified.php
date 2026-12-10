<?php

include_once 'header.php';

$isVerified = !empty($verifyOk);
$headingText = !empty($verifyTitle) ? (string) $verifyTitle : ($isVerified ? 'Subscription Verified' : 'Verification Notice');
$bodyMessage = !empty($verifyMessage) ? (string) $verifyMessage : ($isVerified ? 'Thank you! Your newsletter subscription is now confirmed.' : 'We could not verify this newsletter link.');
$verifiedEmail = isset($verifyEmail) ? (string) $verifyEmail : '';
?>
<div class="col form-bg">
    <div class="form">
        <div class="logo"><img src="<?php echo SITE_LOGO; ?>" alt="<?php echo SITE_NAME; ?>"></div>
        <div class="card-body">
            <div class="status-card">
                <div class="status-icon-badge" aria-hidden="true">
                    <?php if ($isVerified): ?>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="20 6 9 17 4 12"></polyline>
                        </svg>
                    <?php else: ?>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="9"></circle>
                            <line x1="12" y1="8" x2="12" y2="12"></line>
                            <line x1="12" y1="16" x2="12.01" y2="16"></line>
                        </svg>
                    <?php endif; ?>
                </div>
                <div class="status-card-title"><?php echo htmlspecialchars($headingText, ENT_QUOTES, 'UTF-8'); ?></div>
                <?php if ($verifiedEmail !== ''): ?>
                    <p class="status-card-desc" style="font-weight: 600; margin-bottom: 6px;"><?php echo htmlspecialchars($verifiedEmail, ENT_QUOTES, 'UTF-8'); ?></p>
                <?php endif; ?>
                <p class="status-card-desc"><?php echo htmlspecialchars($bodyMessage, ENT_QUOTES, 'UTF-8'); ?></p>
                <a href="/" class="button theme-button">Return to Homepage</a>
            </div>
        </div>
    </div>
</div>
<?php include_once 'footer.php'; ?>
