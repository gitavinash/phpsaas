<?php

$meta_robots = 'noindex, nofollow';
$meta_title = 'Reset Password | ' . (defined('SITE_NAME') ? SITE_NAME : 'EverBloom');
$ebLoadAuthJs = true;

require_once 'header.php';
?>

<main id="main-content" class="eb-main">
    <div class="eb-auth-wrap">
        <div class="eb-auth-card">
            <div class="eb-auth-title">
                <h1>Reset Password</h1>
                <p>Enter and confirm your new password below.</p>
            </div>

            <form id="updatePasswordForm" autocomplete="off">
                <div class="beforeClick eb-form-grid">
                    <div class="eb-field">
                        <label for="password">New Password</label>
                        <div class="eb-password-wrap">
                            <input type="password" id="password" name="pass" class="eb-input" placeholder="New password" required autofocus>
                            <button type="button" class="password-toggle-btn eb-password-toggle" aria-label="Show password">
                                <span class="icon-eye"><?php echo eb_icon('eye', 'eb-icon-sm'); ?></span>
                                <span class="icon-eye-off eb-hidden"><?php echo eb_icon('eye-off', 'eb-icon-sm'); ?></span>
                            </button>
                        </div>
                    </div>

                    <div class="eb-field">
                        <label for="confirmPassword">Confirm New Password</label>
                        <div class="eb-password-wrap">
                            <input type="password" id="confirmPassword" name="cnf_pass" class="eb-input" placeholder="Confirm new password" required>
                            <button type="button" class="password-toggle-btn eb-password-toggle" aria-label="Show password">
                                <span class="icon-eye"><?php echo eb_icon('eye', 'eb-icon-sm'); ?></span>
                                <span class="icon-eye-off eb-hidden"><?php echo eb_icon('eye-off', 'eb-icon-sm'); ?></span>
                            </button>
                        </div>
                    </div>

                    <input type="hidden" id="recaptcha_token" name="recaptcha_token">
                    <input type="hidden" name="type" value="auth">
                    <input type="hidden" name="action" value="updatePassword">
                    <input type="hidden" name="transaction" value="<?php echo htmlspecialchars((string) ($_GET['transaction'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="email" value="<?php echo htmlspecialchars((string) ($_GET['email'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">

                    <button type="submit" id="updatePassword" class="eb-btn eb-btn-primary eb-btn-full">Update Password</button>
                    <p style="text-align:center;margin:0.5rem 0 0;font-size:0.86rem;">
                        <a href="/login/" style="color:var(--eb-deep-sage);font-weight:600;">Back to Log in</a>
                    </p>
                </div>

                <div class="afterClick eb-hidden" style="text-align:center;">
                    <div class="eb-status-icon is-success"><?php echo eb_icon('check', 'eb-icon-lg'); ?></div>
                    <h2 style="font-size:1.75rem;margin-bottom:0.5rem;">Password Updated</h2>
                    <p id="statusMsg" class="eb-lead" style="font-size:0.9rem;margin-bottom:1.5rem;">
                        Your password has been updated. Redirecting to login...
                    </p>
                    <a href="/login/" class="eb-btn eb-btn-primary eb-btn-full">Proceed to Log in</a>
                </div>
            </form>
        </div>
    </div>
</main>

<?php require_once 'footer.php'; ?>
