<!-- Dedicated Workspace: UTM Campaign Builder (/tools/utm-builder/) -->
<div class="qr-studio-grid" id="utmBuilderWorkspace">
    <div class="qr-config-column">
        <div class="panel-card qr-section-card">
            <div class="qr-card-head">
                <span class="qr-step-num">1</span>
                <div>
                    <h2>Campaign Destination &amp; Channel Preset</h2>
                    <p>Pick a marketing channel preset or enter your base landing page URL.</p>
                </div>
            </div>

            <span class="qr-field-label">Quick Channel Presets</span>
            <div class="qr-social-platforms">
                <button type="button" class="qr-sub-pill" data-utm-preset="meta">
                    <i class="fab fa-meta" aria-hidden="true"></i> Meta Ads
                </button>
                <button type="button" class="qr-sub-pill" data-utm-preset="google">
                    <i class="fab fa-google" aria-hidden="true"></i> Google Ads
                </button>
                <button type="button" class="qr-sub-pill" data-utm-preset="whatsapp">
                    <i class="fab fa-whatsapp" aria-hidden="true"></i> WhatsApp Blast
                </button>
                <button type="button" class="qr-sub-pill" data-utm-preset="email">
                    <i class="fas fa-envelope" aria-hidden="true"></i> Email Newsletter
                </button>
                <button type="button" class="qr-sub-pill" data-utm-preset="instagram">
                    <i class="fab fa-instagram" aria-hidden="true"></i> Instagram Bio
                </button>
            </div>

            <div class="qr-field-block">
                <label class="qr-field-label" for="utmBaseUrlInput">Website / Landing Page URL *</label>
                <input type="url" id="utmBaseUrlInput" class="qr-input" value="https://aleya.in/onboarding/"
                    placeholder="https://yourbusiness.com/offer" />
            </div>
        </div>

        <div class="panel-card qr-section-card">
            <div class="qr-card-head">
                <span class="qr-step-num">2</span>
                <div>
                    <h2>UTM Tracking Parameters</h2>
                    <p>Tag your traffic for Google Analytics 4, Meta Pixel, and Aleya CRM attribution.</p>
                </div>
            </div>

            <div class="qr-two-col">
                <div>
                    <label class="qr-field-label" for="utmSourceInput">Campaign Source (utm_source) *</label>
                    <input type="text" id="utmSourceInput" class="qr-input" value="instagram"
                        placeholder="e.g. google, facebook, whatsapp" />
                </div>
                <div>
                    <label class="qr-field-label" for="utmMediumInput">Campaign Medium (utm_medium) *</label>
                    <input type="text" id="utmMediumInput" class="qr-input" value="social"
                        placeholder="e.g. cpc, social, email, qr" />
                </div>
            </div>

            <div class="qr-two-col qr-field-block">
                <div>
                    <label class="qr-field-label" for="utmCampaignInput">Campaign Name (utm_campaign)</label>
                    <input type="text" id="utmCampaignInput" class="qr-input" value="summer_launch"
                        placeholder="e.g. diwali_packages_2026" />
                </div>
                <div>
                    <label class="qr-field-label" for="utmContentInput">Ad Content (utm_content)</label>
                    <input type="text" id="utmContentInput" class="qr-input" placeholder="e.g. reel_cta_button" />
                </div>
            </div>

            <div class="qr-field-block">
                <label class="qr-field-label" for="utmTermInput">Campaign Term / Keyword (utm_term)</label>
                <input type="text" id="utmTermInput" class="qr-input" placeholder="e.g. kashmir_tour_package" />
            </div>

            <div class="oxt-shortener-box">
                <div class="oxt-header-row">
                    <div class="oxt-brand-title">
                        <div class="oxt-badge" aria-hidden="true"><i class="fas fa-link"></i></div>
                        <div>
                            <strong>Shorten Campaign URL</strong>
                            <span>Turn long UTM links into clean shareable short URLs</span>
                        </div>
                    </div>
                </div>
                <div class="oxt-controls">
                    <div class="oxt-slug-wrap">
                        <input type="text" id="utmAliasInput" class="oxt-slug-input"
                            aria-label="Custom campaign short slug" placeholder="Custom slug (optional)" />
                    </div>
                    <button type="button" id="utmShortenBtn" class="qr-generate-btn">
                        <i class="fas fa-bolt" aria-hidden="true"></i>
                        <span>Shorten UTM Link</span>
                    </button>
                </div>
                <div class="oxt-result-bar" id="utmShortResultBar">
                    <div class="oxt-result-url">
                        <i class="fas fa-link" aria-hidden="true"></i>
                        <span id="utmShortUrlText"></span>
                    </div>
                    <div class="oxt-result-actions">
                        <button type="button" class="qr-mini-btn" id="utmCopyShortBtn" title="Copy short URL">
                            <i class="far fa-copy" aria-hidden="true"></i> Copy
                        </button>
                        <a href="#" target="_blank" rel="noopener noreferrer" class="qr-mini-btn" id="utmOpenShortBtn"
                            title="Open short URL" aria-label="Open short URL in new tab">
                            <i class="fas fa-arrow-up-right-from-square" aria-hidden="true"></i>
                        </a>
                    </div>
                </div>
                <div class="oxt-error-banner" id="utmShortErrorBanner" role="alert"></div>
            </div>
        </div>
    </div>

    <aside class="qr-preview-column">
        <div class="panel-card qr-preview-sticky">
            <div class="qr-preview-top">
                <span class="qr-live-pill">
                    <span class="qr-live-dot"></span>
                    Live Campaign URL
                </span>
                <button type="button" id="utmResetBtn" class="qr-mini-btn">
                    <i class="fas fa-rotate-left" aria-hidden="true"></i> Reset
                </button>
            </div>

            <div class="utm-output-box">
                <span class="qr-summary-label">Generated Tracking URL</span>
                <div class="utm-url-readout" id="utmFullUrlPreview"></div>
            </div>

            <div class="utm-tags-breakdown" id="utmTagsBreakdown"></div>

            <div class="qr-download-grid">
                <button type="button" id="utmCopyFullBtn" class="qr-dl-btn primary">
                    <i class="far fa-copy" aria-hidden="true"></i>
                    <span>Copy Full UTM URL</span>
                </button>
                <a href="/tools/qr-code-generator/" id="utmSendToQrBtn" class="qr-dl-btn secondary utm-span-2">
                    <i class="fas fa-qrcode" aria-hidden="true"></i>
                    <span>Create QR Code in Studio</span>
                </a>
            </div>

            <div class="qr-toast" id="utmToast" role="status" aria-live="polite"></div>
        </div>
    </aside>
</div>
