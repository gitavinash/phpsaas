<?php
/**
 * Tools Overview Page (/tools/)
 * Showcases toolkit benefits, all 7 live dedicated SEO tool pages, and connected workflow.
 */
?>
<!-- Overview Highlights Strip -->
<!-- <div class="tools-overview-pillars" aria-label="Toolkit highlights">
    <div class="pillar-chip">
        <i class="fas fa-bolt" aria-hidden="true"></i>
        <span>11 Free Tools · Instant Use</span>
    </div>
    <div class="pillar-chip">
        <i class="fas fa-user-check" aria-hidden="true"></i>
        <span>No Sign-Up Required</span>
    </div>
    <div class="pillar-chip">
        <i class="fas fa-print" aria-hidden="true"></i>
        <span>Print-Ready PNG, SVG &amp; PDF</span>
    </div>
    <div class="pillar-chip">
        <i class="fas fa-link" aria-hidden="true"></i>
        <span>Built-In Smart Short Links</span>
    </div>
</div> -->

<!-- Tools Overview Directory -->
<section class="tools-directory-section" aria-label="Free Business Tools Overview">
    <div class="tools-directory-grid">
        <?php foreach ($toolsCatalog as $toolItem): ?>
            <article class="panel-card tool-directory-card">
                <div class="tool-dir-head">
                    <div class="tool-dir-icon" aria-hidden="true">
                        <i class="<?php echo htmlspecialchars($toolItem['icon'], ENT_QUOTES, 'UTF-8'); ?>"></i>
                    </div>
                    <span class="tool-hub-badge subtle"><?php echo htmlspecialchars($toolItem['badge'], ENT_QUOTES, 'UTF-8'); ?></span>
                </div>

                <h2><?php echo htmlspecialchars($toolItem['name'], ENT_QUOTES, 'UTF-8'); ?></h2>
                <p class="tool-dir-desc"><?php echo htmlspecialchars($toolItem['description'], ENT_QUOTES, 'UTF-8'); ?></p>

                <ul class="tool-dir-features">
                    <?php foreach ($toolItem['features'] as $feat): ?>
                        <li>
                            <i class="fas fa-circle-check" aria-hidden="true"></i>
                            <span><?php echo htmlspecialchars($feat, ENT_QUOTES, 'UTF-8'); ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <a href="<?php echo htmlspecialchars($toolItem['path'], ENT_QUOTES, 'UTF-8'); ?>"
                    class="nav-btn primary tool-dir-cta">
                    <span><?php echo htmlspecialchars($toolItem['cta_label'], ENT_QUOTES, 'UTF-8'); ?></span>
                    <span class="btn-arrow">→</span>
                </a>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<!-- Connected Growth Workflow Overview -->
<section class="tools-seo-section" aria-label="How Aleya Tools Work Together">
    <div class="tools-seo-header">
        <h2>How These Free Tools Power Your Growth Funnel</h2>
        <p>Use them individually or connect them together to capture leads, measure ad spend, and convert happy customers into 5-star reviews.</p>
    </div>
    <div class="tools-workflow-grid">
        <article class="panel-card tools-howto-card">
            <span class="qr-step-num">1</span>
            <h3>Launch &amp; Track Campaigns</h3>
            <p>Tag links in the <a href="/tools/utm-builder/">UTM Builder</a>, format broadcasts in the <a href="/tools/whatsapp-template-formatter/">WhatsApp Formatter</a>, and forecast ROI in the <a href="/tools/roas-cpl-calculator/">ROAS Calculator</a>.</p>
        </article>
        <article class="panel-card tools-howto-card">
            <span class="qr-step-num">2</span>
            <h3>Connect Every Touchpoint</h3>
            <p>Turn URLs into branded QRs in the <a href="/tools/qr-code-generator/">QR Code Generator</a>, create compact links in the <a href="/tools/url-shortener/">URL Shortener</a>, share <a href="/tools/whatsapp-link-generator/">WhatsApp Links</a>, and brand emails with <a href="/tools/email-signature-generator/">HTML Signatures</a>.</p>
        </article>
        <article class="panel-card tools-howto-card">
            <span class="qr-step-num">3</span>
            <h3>Close Sales &amp; Collect Payments</h3>
            <p>Price quotes with the <a href="/tools/gst-margin-calculator/">GST &amp; Margin Calculator</a>, send <a href="/tools/invoice-generator/">PDF Invoices</a>, accept <a href="/tools/upi-payment-qr-generator/">UPI Payments</a>, and collect <a href="/tools/google-review-card/">5-Star Reviews</a>.</p>
        </article>
    </div>
</section>
