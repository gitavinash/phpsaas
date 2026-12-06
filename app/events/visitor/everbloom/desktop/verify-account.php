<?php

$ssoFile = defined('MODULES') ? MODULES . 'sso.php' : dirname(__DIR__, 4) . '/lib/modules/sso.php';
if (file_exists($ssoFile)) {
    require_once $ssoFile;
}

$meta_robots = 'noindex, nofollow';
$meta_title = 'Verify Account | ' . (defined('SITE_NAME') ? SITE_NAME : 'EverBloom');
$ebLoadAuthJs = true;

$alreadyVerified = false;
$showResend = false;
$msg = '';
$rawDecodedEmail = '';

if (isset($_GET['email'])) {
    $rawDecodedEmail = trim((string) base64_decode((string) $_GET['email']));
    $lookup = ($rawDecodedEmail !== '' && function_exists('iswFindUserAndSiteAccessByIdentifier'))
        ? iswFindUserAndSiteAccessByIdentifier($connection, $rawDecodedEmail, (int) SITE_ID, 'email')
        : ['reason' => 'not_found', 'resolved' => null];

    if (!empty($lookup['resolved']) && !empty($lookup['resolved']['has_access'])) {
        $resolvedUser = $lookup['resolved']['user'] ?? [];
        $userStatus = (int) ($resolvedUser['user_status'] ?? 0);
        if ($userStatus === 1) {
            $alreadyVerified = true;
        } else {
            $showResend = true;
        }
    } elseif (($lookup['reason'] ?? '') === 'disabled') {
        $msg = 'Your workspace access has been deactivated.';
    } elseif (($lookup['reason'] ?? '') === 'no_access') {
        $msg = 'You do not have access to this workspace.';
    } else {
        $msg = 'No user account found with this email.';
    }
}

include_once 'header.php';
?>

<main id="main-content" class="eb-main">
    <div class="eb-auth-wrap">
        <div class="eb-auth-card">
            <?php if ($showResend) : ?>
                <div class="eb-auth-title">
                    <h1>Verify Your Email</h1>
                    <p>Check your inbox for the verification link, or request a new one below.</p>
                </div>
                <form id="verifyEmail" autocomplete="off">
                    <div class="beforeClick eb-form-grid">
                        <input type="hidden" id="recaptcha_token" name="recaptcha_token">
                        <input type="hidden" name="type" value="auth">
                        <input type="hidden" name="action" value="emailVerification">
                        <input type="hidden" name="email" value="<?php echo htmlspecialchars($rawDecodedEmail, ENT_QUOTES, 'UTF-8'); ?>">
                        <button type="submit" id="resendVerificationMail" class="eb-btn eb-btn-primary eb-btn-full">Resend Verification Email</button>
                        <p style="text-align:center;margin:0.5rem 0 0;font-size:0.86rem;">
                            <a href="/login/" style="color:var(--eb-deep-sage);font-weight:600;">Back to Log in</a>
                        </p>
                    </div>
                    <div class="afterClick eb-hidden" style="text-align:center;">
                        <div class="eb-status-icon is-success"><?php echo eb_icon('check', 'eb-icon-lg'); ?></div>
                        <h2 style="font-size:1.75rem;margin-bottom:0.5rem;">Email Sent</h2>
                        <p id="statusMsg" class="eb-lead" style="font-size:0.9rem;margin-bottom:1.5rem;">A new verification link has been sent.</p>
                        <a href="/login/" class="eb-btn eb-btn-primary eb-btn-full">Back to Log in</a>
                    </div>
                </form>
            <?php elseif ($alreadyVerified) : ?>
                <div style="text-align:center;">
                    <div class="eb-status-icon is-success"><?php echo eb_icon('check', 'eb-icon-lg'); ?></div>
                    <h1 style="font-size:2rem;margin-bottom:0.5rem;">Email Verified</h1>
                    <p class="eb-lead" style="font-size:0.9rem;margin-bottom:1.5rem;">Your account is verified and ready to use.</p>
                    <a href="/login/" class="eb-btn eb-btn-primary eb-btn-full">Proceed to Log in</a>
                </div>
            <?php else : ?>
                <div style="text-align:center;">
                    <div class="eb-status-icon is-warning"><?php echo eb_icon('alert', 'eb-icon-lg'); ?></div>
                    <h1 style="font-size:2rem;margin-bottom:0.5rem;">Verification Notice</h1>
                    <p class="eb-lead" style="font-size:0.9rem;margin-bottom:1.5rem;">
                        <?php echo $msg !== '' ? htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') : 'Invalid or expired verification link.'; ?>
                    </p>
                    <a href="/login/" class="eb-btn eb-btn-primary eb-btn-full">Return to Log in</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<?php include_once 'footer.php'; ?>
