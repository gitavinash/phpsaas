<!-- Dedicated Workspace: WhatsApp Broadcast Template Formatter (/tools/whatsapp-template-formatter/) -->
<div class="qr-studio-grid" id="waFormatterWorkspace">
    <div class="qr-config-column">
        <div class="panel-card qr-section-card">
            <div class="qr-card-head">
                <span class="qr-step-num">1</span>
                <div>
                    <h2>Template Type, Header &amp; Formatted Body</h2>
                    <p>Draft WhatsApp broadcasts or Meta Business API templates with instant formatting.</p>
                </div>
            </div>

            <div class="qr-two-col">
                <div>
                    <label class="qr-field-label" for="waTplCategorySelect">Meta Template Category</label>
                    <select id="waTplCategorySelect" class="qr-select">
                        <option value="MARKETING" selected>Marketing (Promotions &amp; Offers)</option>
                        <option value="UTILITY">Utility (Booking &amp; Payment Updates)</option>
                        <option value="AUTHENTICATION">Authentication (OTP &amp; Alerts)</option>
                    </select>
                </div>
                <div>
                    <label class="qr-field-label" for="waTplHeaderInput">Optional Header Text (max 60 chars)</label>
                    <input type="text" id="waTplHeaderInput" class="qr-input" maxlength="60"
                        value="Exclusive Festive Escape Deals ✈️" placeholder="Optional bold header" />
                </div>
            </div>

            <div class="qr-field-block">
                <div class="wa-toolbar-head">
                    <label class="qr-field-label" for="waTplBodyInput">Message Body (max 1,024 chars)</label>
                    <span class="wa-char-count" id="waCharCount">0 / 1024</span>
                </div>

                <div class="wa-format-toolbar" role="toolbar" aria-label="WhatsApp text formatting">
                    <button type="button" class="wa-tool-btn" data-wa-wrap="*" title="Bold">
                        <i class="fas fa-bold" aria-hidden="true"></i> Bold
                    </button>
                    <button type="button" class="wa-tool-btn" data-wa-wrap="_" title="Italic">
                        <i class="fas fa-italic" aria-hidden="true"></i> Italic
                    </button>
                    <button type="button" class="wa-tool-btn" data-wa-wrap="~" title="Strikethrough">
                        <i class="fas fa-strikethrough" aria-hidden="true"></i> Strike
                    </button>
                    <button type="button" class="wa-tool-btn" data-wa-wrap="```" title="Monospace">
                        <i class="fas fa-code" aria-hidden="true"></i> Mono
                    </button>
                    <button type="button" class="wa-tool-btn" id="waInsertBulletBtn" title="Bullet list">
                        <i class="fas fa-list-ul" aria-hidden="true"></i> List
                    </button>
                    <button type="button" class="wa-tool-btn accent" id="waInsertVarBtn" title="Insert Meta Variable">
                        <i class="fas fa-braces" aria-hidden="true"></i> + Variable
                    </button>
                </div>

                <textarea id="waTplBodyInput" class="qr-textarea" rows="6">Hi {{1}},

Our *Early Bird {{2}} Packages* are now live! Book before Sunday and enjoy:
• _Complimentary airport transfers_
• ~₹4,999~ *FREE* travel insurance upgrade
• Instant confirmation via WhatsApp

Tap below to explore itineraries or reply *INFO* to talk to a specialist.</textarea>
            </div>

            <div class="qr-field-block">
                <span class="qr-field-label">Variable Sample Values (Preview &amp; Meta Testing)</span>
                <div class="wa-var-inputs" id="waVarInputsGrid"></div>
            </div>
        </div>

        <div class="panel-card qr-section-card">
            <div class="qr-card-head">
                <span class="qr-step-num">2</span>
                <div>
                    <h2>Footer, CTA Button &amp; Policy Check</h2>
                    <p>Add an opt-out footer and optional call-to-action button with automatic short link.</p>
                </div>
            </div>

            <div class="qr-field-block">
                <label class="qr-field-label" for="waTplFooterInput">Footer Note (Optional, max 60 chars)</label>
                <input type="text" id="waTplFooterInput" class="qr-input" maxlength="60"
                    value="Reply STOP to opt out · Aleya Travels" placeholder="Reply STOP to unsubscribe" />
            </div>

            <div class="qr-two-col qr-field-block">
                <div>
                    <label class="qr-field-label" for="waTplBtnLabelInput">CTA Button Text (Optional)</label>
                    <input type="text" id="waTplBtnLabelInput" class="qr-input" maxlength="25"
                        value="View Packages" placeholder="Visit Website" />
                </div>
                <div>
                    <label class="qr-field-label" for="waTplBtnUrlInput">CTA Button URL</label>
                    <input type="url" id="waTplBtnUrlInput" class="qr-input"
                        value="https://aleya.in/onboarding/" placeholder="https://yourwebsite.com/offer" />
                </div>
            </div>

            <div class="wa-compliance-list" id="waComplianceList"></div>
        </div>
    </div>

    <aside class="qr-preview-column">
        <div class="panel-card qr-preview-sticky">
            <div class="qr-preview-top">
                <span class="qr-live-pill">
                    <span class="qr-live-dot"></span>
                    WhatsApp Bubble Preview
                </span>
                <span class="qr-ec-badge" id="waCatBadge">MARKETING</span>
            </div>

            <div class="wa-phone-backdrop">
                <div class="wa-bubble-card">
                    <div class="wa-bubble-header" id="waPreviewHeader">Exclusive Festive Escape Deals ✈️</div>
                    <div class="wa-bubble-body" id="waPreviewBody"></div>
                    <div class="wa-bubble-footer" id="waPreviewFooter">Reply STOP to opt out · Aleya Travels</div>
                    <div class="wa-bubble-time">10:15 AM</div>
                    <div class="wa-bubble-cta" id="waPreviewCtaWrap">
                        <i class="fas fa-arrow-up-right-from-square" aria-hidden="true"></i>
                        <span id="waPreviewCtaLabel">View Packages</span>
                    </div>
                </div>
            </div>

            <div class="qr-download-grid">
                <button type="button" id="waCopyFormattedBtn" class="qr-dl-btn primary">
                    <i class="far fa-copy" aria-hidden="true"></i>
                    <span>Copy Formatted Message</span>
                </button>
                <button type="button" id="waCopyMetaJsonBtn" class="qr-dl-btn secondary utm-span-2">
                    <i class="fas fa-code" aria-hidden="true"></i>
                    <span>Copy Meta API JSON</span>
                </button>
            </div>

            <div class="qr-toast" id="waFmtToast" role="status" aria-live="polite"></div>
        </div>
    </aside>
</div>
