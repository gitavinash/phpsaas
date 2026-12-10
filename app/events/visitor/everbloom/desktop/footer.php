<?php
$ebFooterSiteName = defined('SITE_NAME') && SITE_NAME !== '' ? html_entity_decode((string) SITE_NAME, ENT_QUOTES, 'UTF-8') : 'EverBloom';
$ebWhatsappFooter = defined('SITE_MOBILE') && SITE_MOBILE !== '' ? preg_replace('/\D/', '', (string) SITE_MOBILE) : '919910744119';
$ebContactEmail = defined('SITE_EMAIL') && SITE_EMAIL !== '' ? (string) SITE_EMAIL : '';
?>
    <footer class="eb-footer">
        <div class="eb-container">
            <div class="eb-footer-grid">
                <div>
                    <a href="/" class="serif-display" style="font-size:2.1rem;color:var(--eb-paper);font-weight:600;">
                        <?php echo htmlspecialchars($ebFooterSiteName, ENT_QUOTES, 'UTF-8'); ?><span style="color:var(--eb-blush);">.</span>
                    </a>
                    <p style="margin:0.85rem 0 0;max-width:19rem;font-size:0.85rem;color:rgba(252,250,246,0.7);line-height:1.65;">
                        <?php echo defined('SITE_DESC') && SITE_DESC !== '' ? htmlspecialchars((string) SITE_DESC, ENT_QUOTES, 'UTF-8') : 'Curated floral workshops, hands-on creative sessions, and unforgettable live experiences.'; ?>
                    </p>
                    <div class="eb-footer-socials">
                        <a href="<?php echo defined('SITE_INSTAGRAM') && SITE_INSTAGRAM !== '' ? htmlspecialchars((string) SITE_INSTAGRAM, ENT_QUOTES, 'UTF-8') : '#'; ?>" class="eb-footer-social" aria-label="Instagram" rel="noopener noreferrer">
                            <?php echo eb_icon('instagram', 'eb-icon-sm'); ?>
                        </a>
                        <a href="<?php echo defined('SITE_FACEBOOK') && SITE_FACEBOOK !== '' ? htmlspecialchars((string) SITE_FACEBOOK, ENT_QUOTES, 'UTF-8') : '#'; ?>" class="eb-footer-social" aria-label="Facebook" rel="noopener noreferrer">
                            <?php echo eb_icon('facebook', 'eb-icon-sm'); ?>
                        </a>
                        <a data-wa data-message="Hello <?php echo htmlspecialchars($ebFooterSiteName, ENT_QUOTES, 'UTF-8'); ?>, I would like to know more about upcoming events." href="/contact-us/" class="eb-footer-social" aria-label="WhatsApp">
                            <?php echo eb_icon('whatsapp', 'eb-icon-sm'); ?>
                        </a>
                    </div>
                </div>

                <div>
                    <h3 class="eb-footer-title">Explore</h3>
                    <ul class="eb-footer-links">
                        <?php
                        ob_start();
                        generateMenu('SITE_NAV_FOOTER_1', 'mobile', true, '');
                        $footerMenu1 = trim((string) ob_get_clean());
                        if ($footerMenu1 !== '') {
                            echo $footerMenu1;
                        } else {
                            echo '<li><a href="/">Home</a></li>';
                            echo '<li><a href="/events/">Workshops &amp; Events</a></li>';
                            echo '<li><a href="/about-us/">About Us</a></li>';
                            echo '<li><a href="/contact-us/">Contact Us</a></li>';
                        }
                        ?>
                    </ul>
                </div>

                <div>
                    <h3 class="eb-footer-title">Information</h3>
                    <ul class="eb-footer-links">
                        <?php
                        ob_start();
                        generateMenu('SITE_NAV_FOOTER_2', 'mobile', true, '');
                        $footerMenu2 = trim((string) ob_get_clean());
                        if ($footerMenu2 !== '') {
                            echo $footerMenu2;
                        } else {
                            echo '<li><a href="/login/">Member Login</a></li>';
                            echo '<li><a href="/register/">Create Account</a></li>';
                            echo '<li><a href="/checkout/">Booking Cart</a></li>';
                            echo '<li><a href="/#faq">FAQs</a></li>';
                        }
                        ?>
                    </ul>
                </div>

                <div id="ebNewsletterBox" class="eb-newsletter-box">
                    <h3 id="ebNewsletterHeading" class="eb-footer-title">Stay Updated</h3>
                    <p class="eb-newsletter-desc">
                        Receive announcements on new workshop dates and seasonal masterclasses.
                    </p>
                    <form id="ebNewsletterForm" class="eb-newsletter-form" action="/api/newsletter/add/" method="POST" aria-labelledby="ebNewsletterHeading" novalidate>
                        <label for="ebNewsletterEmail" class="sr-only">Email address</label>
                        <div class="eb-newsletter-field-wrap">
                            <span class="eb-newsletter-input-icon" aria-hidden="true">
                                <?php echo eb_icon('mail', 'eb-icon-sm'); ?>
                            </span>
                            <input
                                id="ebNewsletterEmail"
                                type="email"
                                name="email"
                                placeholder="you@example.com"
                                autocomplete="email"
                                inputmode="email"
                                enterkeyhint="send"
                                autocorrect="off"
                                autocapitalize="none"
                                spellcheck="false"
                                aria-invalid="false"
                                aria-describedby="ebNewsletterMicro"
                                data-error="ebNewsletterError"
                                required
                            >
                            <button type="submit" id="ebNewsletterSubmitBtn" class="eb-newsletter-submit">
                                <span class="eb-newsletter-btn-spinner" aria-hidden="true"></span>
                                <span class="eb-newsletter-btn-text">Join</span>
                                <?php echo eb_icon('arrow-right', 'eb-icon-sm'); ?>
                            </button>
                        </div>
                        <div id="ebNewsletterError" class="eb-newsletter-error" hidden>
                            <span class="eb-newsletter-error-icon" role="img" aria-label="Error">
                                <?php echo eb_icon('alert', 'eb-icon-sm'); ?>
                            </span>
                            <span id="ebNewsletterErrorText">Please enter a valid email address.</span>
                        </div>
                    </form>
                    <p id="ebNewsletterMicro" class="eb-newsletter-micro">
                        No spam, ever — only studio updates &amp; early invites.
                    </p>

                    <div id="ebNewsletterLive" class="sr-only" aria-live="polite"></div>

                    <?php if ($ebContactEmail !== '' || defined('SITE_MOBILE')) : ?>
                        <div style="margin-top:1.1rem;font-size:0.8rem;color:rgba(252,250,246,0.68);display:flex;flex-direction:column;gap:0.25rem;">
                            <?php if ($ebContactEmail !== '') : ?>
                                <a href="mailto:<?php echo htmlspecialchars($ebContactEmail, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($ebContactEmail, ENT_QUOTES, 'UTF-8'); ?></a>
                            <?php endif; ?>
                            <?php if (defined('SITE_MOBILE') && SITE_MOBILE !== '') : ?>
                                <a href="tel:<?php echo htmlspecialchars((string) SITE_MOBILE, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars((string) SITE_MOBILE, ENT_QUOTES, 'UTF-8'); ?></a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="eb-footer-bottom">
                <p style="margin:0;">
                    &copy; <?php echo date('Y') . ' ' . htmlspecialchars($ebFooterSiteName, ENT_QUOTES, 'UTF-8'); ?>. All rights reserved.
                </p>
                <div style="display:flex;flex-wrap:wrap;gap:1.25rem;">
                    <?php generateMenu('SITE_NAV_FOOTER_3', 'non_list', true, ''); ?>
                </div>
            </div>
        </div>
    </footer>

    <dialog id="ebNewsletterDialog" class="eb-nl-dialog" closedby="any" aria-labelledby="ebNewsletterDialogTitle">
        <div class="eb-nl-dialog-surface">
            <form method="dialog" class="eb-nl-dialog-top">
                <button type="submit" class="eb-nl-dialog-close" value="close" aria-label="Close popup">
                    <?php echo eb_icon('close', 'eb-icon-sm'); ?>
                </button>
            </form>

            <div class="eb-nl-dialog-body">
                <div class="eb-nl-dialog-badge" aria-hidden="true">
                    <span class="eb-nl-badge-ico is-ico-success"><?php echo eb_icon('check-circle', 'eb-icon-lg'); ?></span>
                    <span class="eb-nl-badge-ico is-ico-info"><?php echo eb_icon('mail', 'eb-icon-lg'); ?></span>
                    <span class="eb-nl-badge-ico is-ico-error"><?php echo eb_icon('alert', 'eb-icon-lg'); ?></span>
                </div>

                <h1 id="ebNewsletterDialogTitle" class="eb-nl-dialog-title serif-display">Thank you for subscribing!</h1>

                <div id="ebNewsletterDialogPill" class="eb-nl-dialog-pill">
                    <?php echo eb_icon('mail', 'eb-icon-sm'); ?>
                    <span id="ebNewsletterDialogEmail"></span>
                </div>

                <p id="ebNewsletterDialogMsg" class="eb-nl-dialog-msg">
                    We've sent a verification link to your inbox.
                </p>

                <p id="ebNewsletterDialogNote" class="eb-nl-dialog-note">
                    Didn't spot it yet? Check your Promotions or Spam folder within a minute.
                </p>

                <form method="dialog" class="eb-nl-dialog-actions">
                    <button type="submit" id="ebNewsletterDialogDoneBtn" class="eb-btn eb-btn-primary eb-nl-dialog-btn" value="done" autofocus>Done</button>
                </form>
            </div>
        </div>
    </dialog>

    <?php if (!empty($ebShowMobileCta)) : ?>
        <div class="eb-mobile-sticky-cta">
            <a href="/events/" class="eb-btn eb-btn-primary eb-btn-full">
                <span>Explore Workshops &amp; Book</span>
                <?php echo eb_icon('arrow-up-right', 'eb-icon-sm'); ?>
            </a>
        </div>
    <?php endif; ?>

    <script>
        window.EVERBLOOM_CONFIG = {
            whatsappNumber: "<?php echo htmlspecialchars($ebWhatsappFooter, ENT_QUOTES, 'UTF-8'); ?>",
            whatsappDefaultMessage: "Hello <?php echo htmlspecialchars($ebFooterSiteName, ENT_QUOTES, 'UTF-8'); ?>, I would like to know more about your workshops and events."
        };
    </script>
    <script src="<?php echo JS_LIBRARY; ?>jquery.min.js"></script>
    <script src="<?php echo PLUGIN_LIBRARY; ?>sweetalert/sweetalert.min.js"></script>
    <script src="<?php echo PLUGIN_LIBRARY; ?>select2/js/select2.min.js"></script>
    <script src="<?php echo PLUGIN_LIBRARY; ?>datepicker/datepicker.min.js"></script>
    <script src="<?php echo USER_JS; ?>header-nav.js?v=<?php echo assetVersion('js/header-nav.js'); ?>"></script>
    <script src="<?php echo USER_JS; ?>app.js?v=<?php echo assetVersion('js/app.js'); ?>"></script>
    <?php if (!empty($ebLoadEventsJs)) : ?>
        <script src="<?php echo USER_JS; ?>events.js?v=<?php echo assetVersion('js/events.js'); ?>"></script>
    <?php endif; ?>
    <?php if (!empty($ebLoadCheckoutJs) || ACTIVE_URL == '/checkout/' || strpos(ACTIVE_URL, '/checkout') !== false || strpos(ACTIVE_URL, '/shipping') !== false) : ?>
        <script src="<?php echo USER_JS; ?>checkout.js?v=<?php echo assetVersion('js/checkout.js'); ?>"></script>
    <?php endif; ?>
    <?php if (!empty($ebLoadAuthJs)) : ?>
        <script src="<?php echo USER_JS; ?>auth.js?v=<?php echo assetVersion('js/auth.js'); ?>"></script>
    <?php endif; ?>
</body>

</html>
