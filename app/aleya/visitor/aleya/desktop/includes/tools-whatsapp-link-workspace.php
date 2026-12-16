<!-- Dedicated Workspace: WhatsApp Click-to-Chat Link Generator (/tools/whatsapp-link-generator/) -->
<div class="qr-studio-grid" id="waLinkWorkspace">
    <div class="qr-config-column">
        <div class="panel-card qr-section-card">
            <div class="qr-card-head">
                <span class="qr-step-num">1</span>
                <div>
                    <h2>WhatsApp Number &amp; Pre-Filled Greeting</h2>
                    <p>Let visitors start a WhatsApp chat with your team in a single click.</p>
                </div>
            </div>

            <div class="qr-two-col">
                <div>
                    <label class="qr-field-label" for="wlCountryCodeInput">Country Code</label>
                    <input type="text" id="wlCountryCodeInput" class="qr-input" value="91" placeholder="91" />
                </div>
                <div>
                    <label class="qr-field-label" for="wlPhoneInput">WhatsApp Phone Number *</label>
                    <input type="tel" id="wlPhoneInput" class="qr-input" value="9990026008"
                        placeholder="9876543210" />
                </div>
            </div>

            <div class="qr-field-block">
                <span class="qr-field-label">Quick Message Starters</span>
                <div class="qr-submode-row">
                    <button type="button" class="qr-sub-pill active"
                        data-wl-preset="Hi! I would like to inquire about your packages and pricing.">
                        Package Inquiry
                    </button>
                    <button type="button" class="qr-sub-pill"
                        data-wl-preset="Hello! I would like to book a free product demo.">
                        Demo Booking
                    </button>
                    <button type="button" class="qr-sub-pill"
                        data-wl-preset="Hi team, I need quick support with my booking.">
                        Customer Support
                    </button>
                </div>

                <label class="qr-field-label" for="wlMessageInput">Pre-Filled Message</label>
                <textarea id="wlMessageInput" class="qr-textarea" rows="3"
                    placeholder="Hi! I'd like to know more about your services.">Hi! I would like to inquire about your packages and pricing.</textarea>
            </div>

            <div class="oxt-shortener-box">
                <div class="oxt-header-row">
                    <div class="oxt-brand-title">
                        <div class="oxt-badge" aria-hidden="true"><i class="fas fa-link"></i></div>
                        <div>
                            <strong>Smart Short Chat Link</strong>
                            <span>Clean, trustworthy URL for Instagram bios, ads &amp; brochures</span>
                        </div>
                    </div>
                </div>
                <div class="oxt-controls">
                    <div class="oxt-slug-wrap">
                        <input type="text" id="wlAliasInput" class="oxt-slug-input"
                            aria-label="Custom WhatsApp short link slug" placeholder="Custom slug (optional)" />
                    </div>
                    <button type="button" id="wlGenerateBtn" class="qr-generate-btn">
                        <i class="fas fa-bolt" aria-hidden="true"></i>
                        <span>Generate Short Link</span>
                    </button>
                </div>
                <div class="oxt-result-bar" id="wlShortResultBar">
                    <div class="oxt-result-url">
                        <i class="fas fa-link" aria-hidden="true"></i>
                        <span id="wlShortUrlText"></span>
                    </div>
                    <div class="oxt-result-actions">
                        <button type="button" class="qr-mini-btn" id="wlCopyShortBtn" title="Copy short URL">
                            <i class="far fa-copy" aria-hidden="true"></i> Copy
                        </button>
                        <a href="#" target="_blank" rel="noopener noreferrer" class="qr-mini-btn" id="wlOpenChatBtn"
                            title="Test in WhatsApp" aria-label="Test WhatsApp chat link">
                            <i class="fas fa-arrow-up-right-from-square" aria-hidden="true"></i>
                        </a>
                    </div>
                </div>
                <div class="oxt-error-banner" id="wlErrorBanner" role="alert"></div>
            </div>
        </div>
    </div>

    <aside class="qr-preview-column">
        <div class="panel-card qr-preview-sticky">
            <div class="qr-preview-top">
                <span class="qr-live-pill">
                    <span class="qr-live-dot"></span>
                    Live Chat Link &amp; Preview
                </span>
            </div>

            <div class="wa-phone-backdrop">
                <div class="wa-bubble-card outgoing">
                    <div class="wa-bubble-body" id="wlPreviewMessage">
                        Hi! I would like to inquire about your packages and pricing.
                    </div>
                    <div class="wa-bubble-time">Pre-filled user message ✓✓</div>
                </div>
            </div>

            <div class="qr-encoded-summary">
                <span class="qr-summary-label">Direct WhatsApp URL</span>
                <div class="qr-summary-value" id="wlRawUrlPreview"></div>
            </div>

            <div class="qr-download-grid">
                <button type="button" id="wlCopyRawBtn" class="qr-dl-btn primary">
                    <i class="far fa-copy" aria-hidden="true"></i>
                    <span>Copy WhatsApp Link</span>
                </button>
                <button type="button" id="wlCopyHtmlBtn" class="qr-dl-btn secondary">
                    <i class="fas fa-code" aria-hidden="true"></i>
                    <span>Copy HTML Button</span>
                </button>
                <a href="/tools/qr-code-generator/" id="wlSendToQrBtn" class="qr-dl-btn secondary">
                    <i class="fas fa-qrcode" aria-hidden="true"></i>
                    <span>Create QR Code</span>
                </a>
            </div>

            <div class="qr-toast" id="wlToast" role="status" aria-live="polite"></div>
        </div>
    </aside>
</div>
