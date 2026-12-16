<!-- Dedicated Workspace: Free URL Shortener (/tools/url-shortener/) -->
<div class="qr-studio-grid" id="urlShortenerWorkspace">
    <div class="qr-config-column">
        <div class="panel-card qr-section-card">
            <div class="qr-card-head">
                <span class="qr-step-num">1</span>
                <div>
                    <h2>Destination URL &amp; Optional Slug</h2>
                    <p>Paste any long link to turn it into a clean, permanent 301 short URL.</p>
                </div>
            </div>

            <div class="qr-field-block">
                <label class="qr-field-label" for="usLongUrlInput">Destination URL *</label>
                <div class="us-input-row">
                    <input type="url" id="usLongUrlInput" class="qr-input"
                        value="https://aleya.in/onboarding/?utm_source=tools&amp;utm_medium=referral"
                        placeholder="https://yourbusiness.com/very-long-page-link" />
                    <button type="button" id="usPasteBtn" class="qr-mini-btn us-paste-btn" title="Paste URL">
                        <i class="far fa-clipboard" aria-hidden="true"></i> Paste
                    </button>
                </div>
            </div>

            <div class="qr-two-col qr-field-block us-action-row">
                <div>
                    <label class="qr-field-label" for="usAliasInput">Custom Slug (Optional)</label>
                    <input type="text" id="usAliasInput" class="qr-input"
                        placeholder="e.g. kashmir-deal (letters, numbers, - or _)" />
                </div>
                <div class="us-btn-align">
                    <button type="button" id="usShortenBtn" class="qr-generate-btn us-submit-btn">
                        <i class="fas fa-bolt" aria-hidden="true"></i>
                        <span>Shorten URL</span>
                    </button>
                </div>
            </div>

            <div class="oxt-error-banner" id="usErrorBanner" role="alert"></div>
        </div>

        <div class="panel-card qr-section-card">
            <div class="qr-card-head">
                <span class="qr-step-num">2</span>
                <div>
                    <h2>Recent Short Links (This Browser)</h2>
                    <p>Quickly re-copy or open links you shortened in this session.</p>
                </div>
            </div>

            <div class="us-history-list" id="usHistoryList">
                <p class="qr-field-hint">Your recently shortened links will appear here.</p>
            </div>
        </div>
    </div>

    <aside class="qr-preview-column">
        <div class="panel-card qr-preview-sticky">
            <div class="qr-preview-top">
                <span class="qr-live-pill">
                    <span class="qr-live-dot"></span>
                    Shortened Link Result
                </span>
                <span class="qr-ec-badge" id="usSavingsBadge">301 Redirect</span>
            </div>

            <div class="us-result-card">
                <span class="qr-summary-label">Final Short URL</span>
                <div class="us-short-display" id="usShortUrlDisplay">Generating short link…</div>
                <div class="us-long-preview" id="usLongPreview"></div>
            </div>

            <div class="qr-download-grid">
                <button type="button" id="usCopyBtn" class="qr-dl-btn primary">
                    <i class="far fa-copy" aria-hidden="true"></i>
                    <span>Copy Short Link</span>
                </button>
                <a href="#" target="_blank" rel="noopener noreferrer" id="usOpenBtn" class="qr-dl-btn secondary">
                    <i class="fas fa-arrow-up-right-from-square" aria-hidden="true"></i>
                    <span>Test Link</span>
                </a>
                <a href="/tools/qr-code-generator/" id="usSendToQrBtn" class="qr-dl-btn secondary">
                    <i class="fas fa-qrcode" aria-hidden="true"></i>
                    <span>Create QR Code</span>
                </a>
            </div>

            <div class="qr-toast" id="usToast" role="status" aria-live="polite"></div>
        </div>
    </aside>
</div>
