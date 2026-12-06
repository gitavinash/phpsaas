<?php

$ssoFile = defined('MODULES') ? MODULES . 'sso.php' : dirname(__DIR__, 4) . '/lib/modules/sso.php';
if (file_exists($ssoFile)) {
    require_once $ssoFile;
}

$defaultRedirect = '/dashboard/';
$redirect_url = function_exists('iswNormalizeRedirectPath')
    ? iswNormalizeRedirectPath($redirect_url ?? $defaultRedirect, $defaultRedirect)
    : $defaultRedirect;

if (
    isset($connection)
    && $connection instanceof mysqli
    && defined('SITE_ID')
    && function_exists('iswValidateCurrentSiteSession')
) {
    $sessionCheck = iswValidateCurrentSiteSession($connection, (int) SITE_ID);
    if (!empty($sessionCheck['ok'])) {
        header("Location: {$redirect_url}");
        exit();
    }
}

$siteAuthMethod = defined('SITE_AUTH_METHOD') && !empty(SITE_AUTH_METHOD)
    ? strtoupper(trim((string) SITE_AUTH_METHOD))
    : 'OTP';

if (isset($_GET['auth_method']) && in_array(strtoupper(trim((string) $_GET['auth_method'])), ['PASSWORD', 'OTP'], true)) {
    $siteAuthMethod = strtoupper(trim((string) $_GET['auth_method']));
}
if ($siteAuthMethod !== 'PASSWORD') {
    $siteAuthMethod = 'OTP';
}

$noticeMsg = $alertMsg ?? ($_GET['alertMsg'] ?? ($_GET['msg'] ?? ''));

$meta_robots = 'noindex, nofollow';
$meta_title = 'Log In | ' . (defined('SITE_NAME') ? SITE_NAME : 'EverBloom');
$meta_description = 'Sign in to manage your workshop bookings and account.';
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

            <?php if ($noticeMsg !== '') : ?>
                <div class="eb-alert eb-alert-warning" role="alert">
                    <?php echo htmlspecialchars((string) $noticeMsg, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>

            <?php if ($siteAuthMethod === 'PASSWORD') : ?>
                <div class="eb-auth-title">
                    <h1>Welcome Back</h1>
                    <p>Sign in with your email and password to continue.</p>
                </div>
                <form id="login" autocomplete="off" class="eb-form-grid">
                    <div class="eb-field">
                        <label for="email">Email Address</label>
                        <input type="email" id="email" name="email" class="eb-input" placeholder="you@example.com" required autofocus>
                    </div>
                    <div class="eb-field">
                        <label for="pass">Password</label>
                        <div class="eb-password-wrap">
                            <input type="password" id="pass" name="pass" class="eb-input" placeholder="Enter your password" required>
                            <button type="button" class="password-toggle-btn eb-password-toggle" aria-label="Show password">
                                <span class="icon-eye"><?php echo eb_icon('eye', 'eb-icon-sm'); ?></span>
                                <span class="icon-eye-off eb-hidden"><?php echo eb_icon('eye-off', 'eb-icon-sm'); ?></span>
                            </button>
                        </div>
                    </div>
                    <div style="display:flex;justify-content:space-between;align-items:center;font-size:0.84rem;">
                        <a href="/login/?auth_method=OTP" style="color:var(--eb-sage);">Use Email OTP instead</a>
                        <a href="/forgot-password/" style="color:var(--eb-deep-sage);font-weight:600;">Forgot password?</a>
                    </div>
                    <input type="hidden" id="recaptcha_token" name="recaptcha_token">
                    <input type="hidden" name="type" value="auth">
                    <input type="hidden" name="action" value="login">
                    <input type="hidden" name="redirect_url" value="<?php echo htmlspecialchars($redirect_url, ENT_QUOTES, 'UTF-8'); ?>">
                    <button type="submit" id="loginBtn" class="eb-btn eb-btn-primary eb-btn-full">Log in</button>
                    <p style="text-align:center;margin:0.5rem 0 0;font-size:0.86rem;color:var(--eb-muted);">
                        Don't have an account? <a href="/register/" style="color:var(--eb-deep-sage);font-weight:700;">Register Now</a>
                    </p>
                </form>
            <?php else : ?>
                <div id="enterEmail">
                    <div class="eb-auth-title">
                        <h1>Sign In or Join</h1>
                        <p>Enter your email address to receive a 6-digit verification code.</p>
                    </div>
                    <form id="login" autocomplete="off" class="eb-form-grid">
                        <div class="eb-field">
                            <label for="email">Email Address</label>
                            <input type="email" id="email" name="email" class="eb-input"
                                   placeholder="you@example.com"
                                   value="<?php echo isset($email) ? htmlspecialchars((string) $email, ENT_QUOTES, 'UTF-8') : ''; ?>"
                                   required autofocus>
                        </div>
                        <input type="hidden" class="recaptcha_token" name="recaptcha_token">
                        <button type="submit" id="emailLoginContinueBtn" class="eb-btn eb-btn-primary eb-btn-full">Continue</button>
                        <div style="display:flex;justify-content:space-between;align-items:center;font-size:0.84rem;margin-top:0.25rem;">
                            <a href="/login/?auth_method=PASSWORD" style="color:var(--eb-sage);">Sign in with password</a>
                            <a href="/register/" style="color:var(--eb-deep-sage);font-weight:600;">Create account</a>
                        </div>
                    </form>
                </div>

                <div id="verifyEmailOTP" class="eb-hidden">
                    <div class="eb-auth-title">
                        <h1>Verify Code</h1>
                        <p>Enter the 6-digit OTP sent to your email address.</p>
                    </div>
                    <form autocomplete="off" class="eb-form-grid">
                        <div class="eb-field">
                            <label for="otpEmailValue">6-Digit OTP</label>
                            <input type="number" id="otpEmailValue" name="otp" class="eb-input" placeholder="123456" required>
                        </div>
                        <input type="hidden" class="recaptcha_token" name="recaptcha_token">
                        <div style="text-align:right;font-size:0.84rem;">
                            <a href="#" id="resendEmailOTPBtn" style="color:var(--eb-deep-sage);font-weight:600;">Resend OTP in 30s</a>
                        </div>
                        <button type="submit" id="verifyEmailOTPBtn" class="eb-btn eb-btn-primary eb-btn-full">Verify OTP</button>
                    </form>
                </div>

                <div id="registrationForm" class="eb-hidden">
                    <div class="eb-auth-title">
                        <h1>Complete Profile</h1>
                        <p>Tell us your name and mobile number to finish setting up your account.</p>
                    </div>
                    <form id="registration" autocomplete="off" class="eb-form-grid">
                        <div class="eb-field">
                            <label for="fullName">Full Name *</label>
                            <input type="text" id="fullName" name="full_name" class="eb-input" placeholder="Your full name" required>
                        </div>
                        <div class="eb-field">
                            <label for="mobile">Mobile Number *</label>
                            <input type="tel" id="mobile" name="mobile" class="eb-input" placeholder="10-digit mobile number" required>
                        </div>
                        <button type="submit" id="registrationeBtn" class="eb-btn eb-btn-primary eb-btn-full">Complete Registration</button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<?php require_once 'footer.php'; ?>
