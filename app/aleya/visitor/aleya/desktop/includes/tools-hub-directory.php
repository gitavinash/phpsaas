<?php
/**
 * Tools Overview Page (/tools/)
 * Showcases toolkit benefits, all dedicated SEO tool pages, and how the tools work together.
 */
?>
<!-- Overview Highlights Strip -->
<div class="tools-overview-pillars" aria-label="Toolkit highlights">
    <div class="pillar-chip">
        <i class="fas fa-bolt" aria-hidden="true"></i>
        <span>100% Free &amp; Instant</span>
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
</div>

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

        <article class="panel-card tool-directory-card upcoming-card">
            <div class="tool-dir-head">
                <div class="tool-dir-icon muted" aria-hidden="true">
                    <i class="fas fa-wand-magic-sparkles"></i>
                </div>
                <span class="tool-hub-badge muted">Coming Soon</span>
            </div>
            <h2>More Growth Tools</h2>
            <p class="tool-dir-desc">
                We are building additional free utilities for travel agencies and local businesses, including a Branded Email Signature Generator and Marketing ROI Calculator.
            </p>
            <ul class="tool-dir-features">
                <li><i class="fas fa-clock" aria-hidden="true"></i><span>HTML Email Signature Builder</span></li>
                <li><i class="fas fa-clock" aria-hidden="true"></i><span>Campaign ROAS &amp; CPL Calculator</span></li>
                <li><i class="fas fa-clock" aria-hidden="true"></i><span>WhatsApp Broadcast Template Formatter</span></li>
            </ul>
            <a href="/onboarding/" class="nav-btn ghost tool-dir-cta">
                <span>Explore Full Aleya CRM</span>
            </a>
        </article>
    </div>
</section>

<!-- Connected Growth Workflow Overview -->
<section class="tools-seo-section" aria-label="How Aleya Tools Work Together">
    <div class="tools-seo-header">
        <h2>How These Free Tools Power Your Growth Funnel</h2>
        <p>Use them individually or connect them together to track offline scans and convert happy customers into 5-star reviews.</p>
    </div>
    <div class="tools-workflow-grid">
        <article class="panel-card tools-howto-card">
            <span class="qr-step-num">1</span>
            <h3>Tag Every Marketing Link</h3>
            <p>Start in the <a href="/tools/utm-builder/">UTM Campaign Builder</a> to attach clean source, medium, and campaign tags for GA4 attribution.</p>
        </article>
        <article class="panel-card tools-howto-card">
            <span class="qr-step-num">2</span>
            <h3>Turn Links into Branded QRs</h3>
            <p>Send your tracked URL straight to the <a href="/tools/qr-code-generator/">QR Code Generator</a> with your logo for flyers, brochures, and packaging.</p>
        </article>
        <article class="panel-card tools-howto-card">
            <span class="qr-step-num">3</span>
            <h3>Collect 5-Star Counter Reviews</h3>
            <p>Print an A5 standee from the <a href="/tools/google-review-card/">Google Review Card Maker</a> so delighted customers leave reviews in seconds.</p>
        </article>
    </div>
</section>
