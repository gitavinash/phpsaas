<?php

$meta_robots = 'noindex, nofollow';
$meta_title = 'Forgot Password | ' . (defined('SITE_NAME') ? SITE_NAME : 'EverBloom');
$ebLoadAuthJs = true;

require_once 'header.php';
?>

<main id="main-content" class="eb-main">
    <div class="eb-auth-wrap">
        <div class="eb-auth-card">
            <div class="eb-auth-logo">
                <a href="/" class="serif-display" style="font-size:2rem;font-weight:600;">
                    <?php echo htmlspecialchars((defined('SITE_NAME') ? SITE_NAME : 'EverBloom'), ENT_QUOTES, 'UTF-8'); ?><span class="site-logo-dot">.</span>
                </a>
            </div>
            <div class="eb-auth-title">
                <h1>Forgot Password?</h1>
                <p>Enter your registered email and we'll send you reset instructions.</p>
            </div>

            <form id="forgot" autocomplete="off">
                <div class="beforeClick eb-form-grid">
                    <div class="eb-field">
                        <label for="email">Registered Email Address</label>
                        <input type="email" id="email" name="email" class="eb-input" placeholder="you@example.com" required autofocus>
                    </div>
                    <input type="hidden" id="recaptcha_token" name="recaptcha_token">
                    <input type="hidden" name="type" value="auth">
                    <input type="hidden" name="action" value="forgotPassword">
                    <button type="submit" id="forgotPassword" class="eb-btn eb-btn-primary eb-btn-full">Send Reset Link</button>
                    <p style="text-align:center;margin:0.5rem 0 0;font-size:0.86rem;">
                        <a href="/login/" style="color:var(--eb-deep-sage);font-weight:600;">Back to Log in</a>
                    </p>
                </div>

                <div class="afterClick eb-hidden" style="text-align:center;">
                    <div class="eb-status-icon is-success"><?php echo eb_icon('check', 'eb-icon-lg'); ?></div>
                    <h2 style="font-size:1.75rem;margin-bottom:0.5rem;">Check Your Email</h2>
                    <p id="statusMsg" class="eb-lead" style="font-size:0.9rem;margin-bottom:1.5rem;">
                        We've sent password reset instructions to your email.
                    </p>
                    <a href="/login/" class="eb-btn eb-btn-primary eb-btn-full">Back to Log in</a>
                </div>
            </form>
        </div>
    </div>
</main>

<?php require_once 'footer.php'; ?>
