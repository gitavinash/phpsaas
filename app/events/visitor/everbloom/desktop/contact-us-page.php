<?php

require_once __DIR__ . '/partials/seo-schema.php';

$pageTitleDisplay = !empty($page_title) ? (string) $page_title : 'Contact Us';
$ebContactEmail = defined('SITE_EMAIL') && SITE_EMAIL !== '' ? (string) SITE_EMAIL : '';
$ebContactMobile = defined('SITE_MOBILE') && SITE_MOBILE !== '' ? (string) SITE_MOBILE : '+91-9910744119';

$ebExtraSchemas = [
    eb_breadcrumb_schema([
        ['name' => 'Home', 'url' => '/'],
        ['name' => $pageTitleDisplay, 'url' => ACTIVE_URL],
    ]),
    [
        '@context' => 'https://schema.org',
        '@type' => 'ContactPage',
        'name' => $pageTitleDisplay,
        'url' => eb_abs_url(ACTIVE_URL),
    ],
];

include_once 'header.php';
?>

<main id="main-content" class="eb-main">
    <div class="eb-container" style="padding-block:2.5rem 4.5rem;">
        <nav class="eb-breadcrumb" aria-label="Breadcrumb">
            <ol>
                <li><a href="/">Home</a></li>
                <li class="eb-breadcrumb-sep" aria-hidden="true">/</li>
                <li aria-current="page"><?php echo htmlspecialchars($pageTitleDisplay, ENT_QUOTES, 'UTF-8'); ?></li>
            </ol>
        </nav>

        <div style="max-width:42rem;margin-bottom:2.5rem;">
            <p class="eb-eyebrow">Get in touch</p>
            <h1 class="eb-detail-title" style="margin-top:0.6rem;"><?php echo htmlspecialchars($pageTitleDisplay, ENT_QUOTES, 'UTF-8'); ?></h1>
            <p class="eb-lead">Have a question about workshop schedules, private group bookings, or corporate events? We'd love to hear from you.</p>
        </div>

        <div class="eb-checkout-layout">
            <section class="eb-card">
                <h2 style="font-size:1.9rem;margin-bottom:1.25rem;">Send Us a Message</h2>
                <form id="contactForm" class="eb-form-grid">
                    <div class="eb-form-grid eb-form-grid-2">
                        <div class="eb-field">
                            <label for="contactName">Full Name *</label>
                            <input type="text" id="contactName" name="name" class="eb-input" placeholder="Your full name" required>
                        </div>
                        <div class="eb-field">
                            <label for="contactEmail">Email Address *</label>
                            <input type="email" id="contactEmail" name="email" class="eb-input" placeholder="you@example.com" required>
                        </div>
                    </div>
                    <div class="eb-form-grid eb-form-grid-2">
                        <div class="eb-field">
                            <label for="contactPhone">Phone Number *</label>
                            <input type="tel" id="contactPhone" name="phone" class="eb-input" placeholder="10-digit phone number" required>
                        </div>
                        <div class="eb-field">
                            <label for="contactSubject">Subject *</label>
                            <select id="contactSubject" name="subject" class="eb-select" required>
                                <option value="">Select a topic</option>
                                <option value="Workshop Enquiry">Workshop Enquiry</option>
                                <option value="Private Group Session">Private Group Session</option>
                                <option value="Corporate Event">Corporate Event</option>
                                <option value="Booking Support">Booking Support</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                    </div>
                    <div class="eb-field">
                        <label for="contactMessage">Message *</label>
                        <textarea id="contactMessage" name="message" class="eb-textarea" placeholder="Tell us how we can help..." required></textarea>
                    </div>
                    <input type="hidden" name="type" value="enquiry">
                    <input type="hidden" name="action" value="contact">
                    <input type="hidden" name="recaptcha_token" class="recaptcha_token">
                    <button type="submit" id="contactSubmitBtn" class="eb-btn eb-btn-primary">Send Message</button>
                </form>
            </section>

            <aside style="display:flex;flex-direction:column;gap:1.25rem;">
                <div class="eb-card">
                    <span style="color:var(--eb-sage);"><?php echo eb_icon('whatsapp', 'eb-icon-lg'); ?></span>
                    <h2 style="font-size:1.5rem;margin-top:0.75rem;">WhatsApp Concierge</h2>
                    <p class="eb-lead" style="font-size:0.88rem;margin:0.4rem 0 1rem;">Chat directly with our studio team for quick availability checks and custom bookings.</p>
                    <a data-wa data-message="Hello, I would like to enquire about upcoming workshops." href="/contact-us/" class="eb-btn eb-btn-whatsapp eb-btn-full">
                        Message on WhatsApp
                    </a>
                </div>

                <div class="eb-card">
                    <span style="color:var(--eb-sage);"><?php echo eb_icon('phone', 'eb-icon-lg'); ?></span>
                    <h2 style="font-size:1.5rem;margin-top:0.75rem;">Direct Contact</h2>
                    <div style="display:flex;flex-direction:column;gap:0.5rem;margin-top:0.75rem;font-size:0.9rem;">
                        <a href="tel:<?php echo htmlspecialchars($ebContactMobile, ENT_QUOTES, 'UTF-8'); ?>" style="color:var(--eb-deep-sage);font-weight:600;">
                            <?php echo htmlspecialchars($ebContactMobile, ENT_QUOTES, 'UTF-8'); ?>
                        </a>
                        <?php if ($ebContactEmail !== '') : ?>
                            <a href="mailto:<?php echo htmlspecialchars($ebContactEmail, ENT_QUOTES, 'UTF-8'); ?>" style="color:var(--eb-deep-sage);font-weight:600;">
                                <?php echo htmlspecialchars($ebContactEmail, ENT_QUOTES, 'UTF-8'); ?>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </aside>
        </div>
    </div>
</main>

<?php include_once 'footer.php'; ?>
