<?php
require_once __DIR__ . '/includes/tools-seo-config.php';

if ($isTools404) {
    http_response_code(404);
}
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link rel="icon" href="<?php echo USER_IMAGES ?>aleya_favicon.png" type="image/x-icon" />
    <link rel="shortcut icon" href="<?php echo USER_IMAGES ?>aleya_favicon.png" type="image/x-icon" />

    <!-- Primary SEO Meta Tags -->
    <title><?php echo htmlspecialchars($pageSeo['title'], ENT_QUOTES, 'UTF-8'); ?></title>
    <meta name="title" content="<?php echo htmlspecialchars($pageSeo['title'], ENT_QUOTES, 'UTF-8'); ?>" />
    <meta name="description" content="<?php echo htmlspecialchars($pageSeo['description'], ENT_QUOTES, 'UTF-8'); ?>" />
    <meta name="keywords" content="<?php echo htmlspecialchars($pageSeo['keywords'], ENT_QUOTES, 'UTF-8'); ?>" />
    <meta name="robots"
        content="<?php echo $isTools404 ? 'noindex, nofollow' : 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1'; ?>" />
    <link rel="canonical" href="<?php echo htmlspecialchars($canonicalUrl, ENT_QUOTES, 'UTF-8'); ?>" />

    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="website" />
    <meta property="og:site_name" content="Aleya" />
    <meta property="og:locale" content="en_US" />
    <meta property="og:url" content="<?php echo htmlspecialchars($canonicalUrl, ENT_QUOTES, 'UTF-8'); ?>" />
    <meta property="og:title" content="<?php echo htmlspecialchars($pageSeo['title'], ENT_QUOTES, 'UTF-8'); ?>" />
    <meta property="og:description"
        content="<?php echo htmlspecialchars($pageSeo['description'], ENT_QUOTES, 'UTF-8'); ?>" />
    <meta property="og:image" content="<?php echo htmlspecialchars($defaultOgImage, ENT_QUOTES, 'UTF-8'); ?>" />

    <!-- Twitter Card -->
    <meta name="twitter:card" content="summary_large_image" />
    <meta name="twitter:title" content="<?php echo htmlspecialchars($pageSeo['title'], ENT_QUOTES, 'UTF-8'); ?>" />
    <meta name="twitter:description"
        content="<?php echo htmlspecialchars($pageSeo['description'], ENT_QUOTES, 'UTF-8'); ?>" />
    <meta name="twitter:image" content="<?php echo htmlspecialchars($defaultOgImage, ENT_QUOTES, 'UTF-8'); ?>" />

    <!-- Fonts & Icons -->
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
        href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=Inter:wght@400;500;600;700&display=swap"
        rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />

    <!-- External Stylesheets -->
    <link rel="stylesheet" href="<?php echo USER_STYLESHEET ?>styles.css" />
    <link rel="stylesheet"
        href="<?php echo USER_STYLESHEET ?>tools.css?v=<?php echo filemtime(__DIR__ . '/assets/css/tools.css'); ?>" />

    <!-- Structured Data (JSON-LD Schema) -->
    <script type="application/ld+json"><?php echo $structuredJsonLd; ?></script>
</head>

<body class="tools-page">
    <div class="cursor-glow" id="cursorGlow"></div>

    <header>
        <nav class="nav" id="nav" aria-label="Main navigation">
            <div class="nav-container">
                <a href="/" class="nav-logo">
                    <img src="<?php echo USER_IMAGES ?>aleya_logo.png" alt="Aleya" class="logo" />
                </a>

                <div class="nav-menu" id="navMenu">
                    <a href="/#features" class="nav-link">Features</a>
                    <a href="/#workflow" class="nav-link">How It Works</a>
                    <a href="/#pricing" class="nav-link">Pricing</a>
                    <a href="/tools/" class="nav-link active">Tools</a>
                    <a href="/contact-us/" class="nav-link">Contact</a>

                    <div class="nav-actions">
                        <a href="https://calendar.app.google/wKtLAUxZmsnph5PM6" target="_blank"
                            rel="noopener noreferrer" class="nav-btn ghost">
                            Book Demo
                        </a>
                        <a href="/onboarding/" class="nav-btn primary">
                            Buy Now
                            <span class="btn-arrow">→</span>
                        </a>
                    </div>
                </div>

                <div class="nav-actions">
                    <a href="https://calendar.app.google/wKtLAUxZmsnph5PM6" target="_blank" rel="noopener noreferrer"
                        class="nav-btn ghost">
                        Book Demo
                    </a>
                    <a href="/onboarding/" class="nav-btn primary">
                        Buy Now
                        <span class="btn-arrow">→</span>
                    </a>
                </div>

                <button class="nav-toggle" id="navToggle" aria-label="Menu">
                    <span></span>
                </button>
            </div>
        </nav>
    </header>

    <main id="mainContent">
        <section class="inner-hero tools-hero">
            <div class="container inner-hero-content">
                <nav class="tools-breadcrumb" aria-label="Breadcrumb">
                    <a href="/">Home</a>
                    <span aria-hidden="true">/</span>
                    <?php if ($activeToolKey === 'hub'): ?>
                        <span aria-current="page">Tools</span>
                    <?php else: ?>
                        <a href="/tools/">Tools</a>
                        <span aria-hidden="true">/</span>
                        <span aria-current="page"><?php echo htmlspecialchars($pageSeo['name'], ENT_QUOTES, 'UTF-8'); ?></span>
                    <?php endif; ?>
                </nav>

                <span class="section-tag"><?php echo htmlspecialchars($pageSeo['tag'], ENT_QUOTES, 'UTF-8'); ?></span>
                <h1><?php echo htmlspecialchars($pageSeo['h1'], ENT_QUOTES, 'UTF-8'); ?></h1>
                <p><?php echo htmlspecialchars($pageSeo['hero_lead'], ENT_QUOTES, 'UTF-8'); ?></p>

                <?php if ($activeToolKey !== 'hub' && !$isTools404): ?>
                    <div class="tools-hero-back">
                        <a href="/tools/" class="tools-back-pill">
                            <i class="fas fa-arrow-left" aria-hidden="true"></i>
                            <span>All Business Tools Overview</span>
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <section class="inner-content tools-content">
            <div class="container">
                <?php
                if ($activeToolKey === 'qr-code-generator') {
                    require __DIR__ . '/includes/tools-qr-workspace.php';
                } elseif ($activeToolKey === 'utm-builder') {
                    require __DIR__ . '/includes/tools-utm-workspace.php';
                } elseif ($activeToolKey === 'google-review-card') {
                    require __DIR__ . '/includes/tools-review-workspace.php';
                } elseif ($activeToolKey === 'email-signature-generator') {
                    require __DIR__ . '/includes/tools-email-signature-workspace.php';
                } elseif ($activeToolKey === 'roas-cpl-calculator') {
                    require __DIR__ . '/includes/tools-roas-calculator-workspace.php';
                } elseif ($activeToolKey === 'whatsapp-template-formatter') {
                    require __DIR__ . '/includes/tools-whatsapp-formatter-workspace.php';
                } elseif ($activeToolKey === 'whatsapp-link-generator') {
                    require __DIR__ . '/includes/tools-whatsapp-link-workspace.php';
                } elseif ($activeToolKey === 'url-shortener') {
                    require __DIR__ . '/includes/tools-url-shortener-workspace.php';
                } elseif ($activeToolKey === 'upi-payment-qr-generator') {
                    require __DIR__ . '/includes/tools-upi-qr-workspace.php';
                } elseif ($activeToolKey === 'gst-margin-calculator') {
                    require __DIR__ . '/includes/tools-gst-margin-workspace.php';
                } elseif ($activeToolKey === 'invoice-generator') {
                    require __DIR__ . '/includes/tools-invoice-workspace.php';
                } else {
                    require __DIR__ . '/includes/tools-hub-directory.php';
                }
                ?>

                <?php if (!$isTools404 && !empty($pageSeo['howto'])): ?>
                    <section class="tools-seo-section" aria-label="How to use this tool">
                        <div class="tools-seo-header">
                            <h2>How to Use <?php echo htmlspecialchars($pageSeo['name'], ENT_QUOTES, 'UTF-8'); ?></h2>
                            <p>Follow four simple steps to create, customize, and export your asset.</p>
                        </div>
                        <div class="tools-howto-grid">
                            <?php foreach ($pageSeo['howto'] as $idx => $step): ?>
                                <article class="panel-card tools-howto-card">
                                    <span class="qr-step-num"><?php echo (int) ($idx + 1); ?></span>
                                    <h3><?php echo htmlspecialchars($step['name'], ENT_QUOTES, 'UTF-8'); ?></h3>
                                    <p><?php echo htmlspecialchars($step['text'], ENT_QUOTES, 'UTF-8'); ?></p>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    </section>
                <?php endif; ?>

                <?php if ($activeToolKey !== 'hub' && !$isTools404): ?>
                    <section class="tools-seo-section" aria-label="Explore More Free Tools">
                        <div class="tools-seo-header">
                            <h2>Explore More Free Business Tools</h2>
                            <p>Pair this tool with the rest of Aleya’s free marketing and reputation toolkit.</p>
                        </div>
                        <div class="tools-related-grid">
                            <?php foreach ($toolsCatalog as $toolKey => $toolItem): ?>
                                <?php if ($toolKey === $activeToolKey) continue; ?>
                                <a href="<?php echo htmlspecialchars($toolItem['path'], ENT_QUOTES, 'UTF-8'); ?>"
                                    class="panel-card tools-related-card">
                                    <div class="tool-dir-icon" aria-hidden="true">
                                        <i class="<?php echo htmlspecialchars($toolItem['icon'], ENT_QUOTES, 'UTF-8'); ?>"></i>
                                    </div>
                                    <div class="tools-related-meta">
                                        <h3><?php echo htmlspecialchars($toolItem['name'], ENT_QUOTES, 'UTF-8'); ?></h3>
                                        <p><?php echo htmlspecialchars($toolItem['short_desc'], ENT_QUOTES, 'UTF-8'); ?></p>
                                    </div>
                                    <span class="btn-arrow" aria-hidden="true">→</span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </section>
                <?php endif; ?>

                <?php if (!empty($pageSeo['faqs'])): ?>
                    <section class="tools-seo-section tools-faq-section" aria-label="Frequently Asked Questions">
                        <div class="tools-seo-header">
                            <h2>Frequently Asked Questions</h2>
                            <p>Everything you need to know about <?php echo htmlspecialchars($pageSeo['name'], ENT_QUOTES, 'UTF-8'); ?>.</p>
                        </div>
                        <div class="tools-faq-list">
                            <?php foreach ($pageSeo['faqs'] as $faqIdx => $faqItem): ?>
                                <article class="faq-item <?php echo $faqIdx === 0 ? 'open' : ''; ?>">
                                    <button type="button" class="faq-q">
                                        <span><?php echo htmlspecialchars($faqItem['q'], ENT_QUOTES, 'UTF-8'); ?></span>
                                        <i class="fas fa-plus" aria-hidden="true"></i>
                                    </button>
                                    <div class="faq-a">
                                        <p><?php echo htmlspecialchars($faqItem['a'], ENT_QUOTES, 'UTF-8'); ?></p>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    </section>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <footer class="footer">
        <div class="container">
            <div class="footer-grid">
                <div class="footer-brand">
                    <a href="/" class="footer-logo">
                        <img src="<?php echo USER_IMAGES ?>aleya_logo.png" alt="Aleya" class="logo" />
                    </a>
                    <p>The modern way to grow your business. From lead to conversion, all in one place.</p>
                    <div class="footer-social">
                        <a href="https://www.facebook.com/aleyaerp" target="_blank" rel="noopener noreferrer"
                            aria-label="Aleya on Facebook"><i class="fab fa-facebook-f" aria-hidden="true"></i></a>
                        <a href="https://www.instagram.com/aleyaerp" target="_blank" rel="noopener noreferrer"
                            aria-label="Aleya on Instagram"><i class="fab fa-instagram" aria-hidden="true"></i></a>
                        <a href="https://www.linkedin.com/company/aleyaerp/" target="_blank" rel="noopener noreferrer"
                            aria-label="Aleya on LinkedIn"><i class="fab fa-linkedin-in" aria-hidden="true"></i></a>
                        <a href="https://x.com/aleyaerp" target="_blank" rel="noopener noreferrer"
                            aria-label="Aleya on X"><i class="fab fa-twitter" aria-hidden="true"></i></a>
                    </div>
                </div>

                <div class="footer-links">
                    <h4>Free Tools</h4>
                    <a href="/tools/">All Business Tools</a>
                    <a href="/tools/qr-code-generator/">QR Code Generator</a>
                    <a href="/tools/url-shortener/">URL Shortener</a>
                    <a href="/tools/utm-builder/">UTM Campaign Builder</a>
                    <a href="/tools/google-review-card/">Google Review Card</a>
                    <a href="/tools/email-signature-generator/">Email Signature Builder</a>
                    <a href="/tools/roas-cpl-calculator/">ROAS &amp; CPL Calculator</a>
                    <a href="/tools/whatsapp-template-formatter/">WhatsApp Formatter</a>
                    <a href="/tools/whatsapp-link-generator/">WhatsApp Link Generator</a>
                    <a href="/tools/upi-payment-qr-generator/">UPI Payment QR</a>
                    <a href="/tools/gst-margin-calculator/">GST &amp; Margin Calculator</a>
                    <a href="/tools/invoice-generator/">Invoice PDF Generator</a>
                </div>

                <div class="footer-links">
                    <h4>Company</h4>
                    <a href="/#features">Features</a>
                    <a href="/#pricing">Pricing</a>
                    <a href="/about-us/">About Us</a>
                    <a href="/contact-us/">Contact</a>
                </div>

                <div class="footer-links">
                    <h4>Legal</h4>
                    <a href="https://aleya.in/privacy-policy/">Privacy Policy</a>
                    <a href="https://aleya.in/terms-and-conditions/">Terms of Use</a>
                    <a href="https://aleya.in/refund-policy/">Refund Policy</a>
                </div>

                <div class="footer-contact">
                    <h4>Get in Touch</h4>
                    <a href="tel:+919990026008"><i class="fas fa-phone" aria-hidden="true"></i> +91-9990026008</a>
                    <a href="mailto:support@aleya.in"><i class="fas fa-envelope" aria-hidden="true"></i>
                        support@aleya.in</a>
                    <a href="https://maps.app.goo.gl/JoFYSsRLWAwjAg5q8" target="_blank" rel="noopener noreferrer"><i
                            class="fas fa-map-marker-alt" aria-hidden="true"></i> Kirti Nagar, New Delhi</a>
                </div>
            </div>

            <div class="footer-bottom">
                <p>
                    © 2026 Aleya — A product of
                    <a href="https://blumox.com/products/" title="Products by Blumox">Blumox Technologies</a>
                </p>
            </div>
        </div>
    </footer>

    <a href="https://wa.me/919990026008?text=Hi,%20I'm%20interested%20in%20Aleya" class="whatsapp-float"
        target="_blank" rel="noopener noreferrer">
        <i class="fab fa-whatsapp" aria-hidden="true"></i>
        <span>Chat with us</span>
    </a>

    <?php if (in_array($activeToolKey, ['qr-code-generator', 'google-review-card', 'upi-payment-qr-generator', 'invoice-generator'], true)): ?>
        <script src="https://cdn.jsdelivr.net/npm/qr-code-styling@1.9.2/lib/qr-code-styling.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/jspdf@2.5.2/dist/jspdf.umd.min.js"></script>
    <?php endif; ?>
    <script src="<?php echo USER_JS ?>script.js"></script>
    <?php if ($activeToolKey === 'qr-code-generator'): ?>
        <script
            src="<?php echo USER_JS ?>tools-qr.js?v=<?php echo filemtime(__DIR__ . '/assets/js/tools-qr.js'); ?>"></script>
    <?php elseif ($activeToolKey === 'utm-builder' || $activeToolKey === 'google-review-card'): ?>
        <script
            src="<?php echo USER_JS ?>tools-growth.js?v=<?php echo filemtime(__DIR__ . '/assets/js/tools-growth.js'); ?>"></script>
    <?php elseif (in_array($activeToolKey, ['email-signature-generator', 'roas-cpl-calculator', 'whatsapp-template-formatter', 'whatsapp-link-generator', 'url-shortener'], true)): ?>
        <script
            src="<?php echo USER_JS ?>tools-suite.js?v=<?php echo filemtime(__DIR__ . '/assets/js/tools-suite.js'); ?>"></script>
    <?php elseif (in_array($activeToolKey, ['upi-payment-qr-generator', 'gst-margin-calculator', 'invoice-generator'], true)): ?>
        <script
            src="<?php echo USER_JS ?>tools-billing.js?v=<?php echo filemtime(__DIR__ . '/assets/js/tools-billing.js'); ?>"></script>
    <?php endif; ?>
</body>

</html>
