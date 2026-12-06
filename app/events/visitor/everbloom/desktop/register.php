<?php

$meta_robots = 'noindex, nofollow';
$meta_title = 'Create Account | ' . (defined('SITE_NAME') ? SITE_NAME : 'EverBloom');
$meta_description = 'Register an account to manage your floral workshop bookings.';
$ebLoadAuthJs = true;

require_once 'header.php';
?>

<main id="main-content" class="eb-main">
    <div class="eb-auth-wrap">
        <div class="eb-auth-card" style="max-width:32rem;">
            <div class="eb-auth-logo">
                <a href="/" class="serif-display" style="font-size:2rem;font-weight:600;">
                    <?php echo htmlspecialchars((defined('SITE_NAME') ? SITE_NAME : 'EverBloom'), ENT_QUOTES, 'UTF-8'); ?><span class="site-logo-dot">.</span>
                </a>
            </div>
            <div class="eb-auth-title">
                <h1>Create Account</h1>
                <p>Fill in your details to register for workshops and bookings.</p>
            </div>

            <form id="register" autocomplete="off" class="eb-form-grid">
                <div class="eb-form-grid eb-form-grid-2">
                    <div class="eb-field">
                        <label for="first_name">First Name *</label>
                        <input type="text" id="first_name" name="first_name" class="eb-input" placeholder="First name" required autofocus>
                    </div>
                    <div class="eb-field">
                        <label for="last_name">Last Name *</label>
                        <input type="text" id="last_name" name="last_name" class="eb-input" placeholder="Last name" required>
                    </div>
                </div>

                <div class="eb-field">
                    <label for="mobile">Mobile Number *</label>
                    <input type="tel" id="mobile" name="mobile" class="eb-input" placeholder="10-digit mobile number" required>
                </div>

                <div class="eb-field">
                    <label for="email">Email Address *</label>
                    <input type="email" id="email" name="email" class="eb-input" placeholder="you@example.com" required>
                </div>

                <div class="eb-field">
                    <label for="password">Password *</label>
                    <div class="eb-password-wrap">
                        <input type="password" id="password" name="password" class="eb-input" placeholder="Create password" required>
                        <button type="button" class="password-toggle-btn eb-password-toggle" aria-label="Show password">
                            <span class="icon-eye"><?php echo eb_icon('eye', 'eb-icon-sm'); ?></span>
                            <span class="icon-eye-off eb-hidden"><?php echo eb_icon('eye-off', 'eb-icon-sm'); ?></span>
                        </button>
                    </div>
                </div>

                <div class="eb-field">
                    <label for="confirmPassword">Confirm Password *</label>
                    <div class="eb-password-wrap">
                        <input type="password" id="confirmPassword" name="confirm_password" class="eb-input" placeholder="Confirm password" required>
                        <button type="button" class="password-toggle-btn eb-password-toggle" aria-label="Show password">
                            <span class="icon-eye"><?php echo eb_icon('eye', 'eb-icon-sm'); ?></span>
                            <span class="icon-eye-off eb-hidden"><?php echo eb_icon('eye-off', 'eb-icon-sm'); ?></span>
                        </button>
                    </div>
                </div>

                <input type="hidden" id="recaptcha_token" name="recaptcha_token">
                <input type="hidden" name="type" value="auth">
                <input type="hidden" name="action" value="register">
                <input type="hidden" name="userType" value="<?php echo isset($registration_type) ? htmlspecialchars((string) $registration_type, ENT_QUOTES, 'UTF-8') : 'subscriber'; ?>">

                <button type="submit" id="registerBtn" class="eb-btn eb-btn-primary eb-btn-full">Create Account</button>

                <p style="text-align:center;margin:0.5rem 0 0;font-size:0.86rem;color:var(--eb-muted);">
                    Already have an account? <a href="/login/" style="color:var(--eb-deep-sage);font-weight:700;">Log in</a>
                </p>
            </form>
        </div>
    </div>
</main>

<?php require_once 'footer.php'; ?>
