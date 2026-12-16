<!-- Dedicated Workspace: HTML Email Signature Builder (/tools/email-signature-generator/) -->
<div class="qr-studio-grid" id="emailSignatureWorkspace">
    <div class="qr-config-column">
        <div class="panel-card qr-section-card">
            <div class="qr-card-head">
                <span class="qr-step-num">1</span>
                <div>
                    <h2>Layout Template &amp; Personal Info</h2>
                    <p>Pick an email-safe table layout and enter your sender contact details.</p>
                </div>
            </div>

            <span class="qr-field-label">Signature Layout</span>
            <div class="qr-submode-row">
                <button type="button" class="qr-sub-pill active" data-sig-layout="classic">Modern Classic</button>
                <button type="button" class="qr-sub-pill" data-sig-layout="minimal">Minimalist Horizontal</button>
                <button type="button" class="qr-sub-pill" data-sig-layout="executive">Executive Card</button>
            </div>

            <div class="qr-two-col">
                <div>
                    <label class="qr-field-label" for="sigNameInput">Full Name *</label>
                    <input type="text" id="sigNameInput" class="qr-input" value="Aarav Sharma"
                        placeholder="Your Full Name" />
                </div>
                <div>
                    <label class="qr-field-label" for="sigTitleInput">Job Title / Role</label>
                    <input type="text" id="sigTitleInput" class="qr-input" value="Senior Travel Consultant"
                        placeholder="Founder &amp; CEO" />
                </div>
            </div>

            <div class="qr-two-col qr-field-block">
                <div>
                    <label class="qr-field-label" for="sigCompanyInput">Company / Agency Name</label>
                    <input type="text" id="sigCompanyInput" class="qr-input" value="Aleya Holidays"
                        placeholder="Your Company" />
                </div>
                <div>
                    <label class="qr-field-label" for="sigPhoneInput">Phone / WhatsApp</label>
                    <input type="tel" id="sigPhoneInput" class="qr-input" value="+91 99900 26008"
                        placeholder="+91 98765 43210" />
                </div>
            </div>

            <div class="qr-two-col qr-field-block">
                <div>
                    <label class="qr-field-label" for="sigEmailInput">Email Address</label>
                    <input type="email" id="sigEmailInput" class="qr-input" value="aarav@aleya.in"
                        placeholder="you@company.com" />
                </div>
                <div>
                    <label class="qr-field-label" for="sigWebsiteInput">Website URL</label>
                    <input type="url" id="sigWebsiteInput" class="qr-input" value="https://aleya.in"
                        placeholder="https://yourwebsite.com" />
                </div>
            </div>

            <div class="qr-field-block">
                <label class="qr-field-label" for="sigAddressInput">Office Location (Optional)</label>
                <input type="text" id="sigAddressInput" class="qr-input" value="Kirti Nagar, New Delhi"
                    placeholder="City, Country" />
            </div>
        </div>

        <div class="panel-card qr-section-card">
            <div class="qr-card-head">
                <span class="qr-step-num">2</span>
                <div>
                    <h2>Logo, Brand Color, Socials &amp; CTA</h2>
                    <p>Host your logo on an HTTPS URL for 100% inbox visibility in Gmail and Outlook.</p>
                </div>
            </div>

            <div class="qr-two-col">
                <div>
                    <label class="qr-field-label" for="sigLogoUrlInput">Hosted Logo / Avatar URL</label>
                    <input type="url" id="sigLogoUrlInput" class="qr-input"
                        value="https://aleya.in/app/aleya/visitor/aleya/desktop/assets/images/aleya-icon.png"
                        placeholder="https://yourdomain.com/logo.png" />
                    <p class="qr-field-hint">Public HTTPS URLs render reliably across all email clients.</p>
                </div>
                <div>
                    <label class="qr-field-label" for="sigAccentInput">Brand Accent Color</label>
                    <div class="qr-color-wrap">
                        <input type="color" id="sigAccentInput" value="#00647a" />
                        <span id="sigAccentHex">#00647a</span>
                    </div>
                </div>
            </div>

            <div class="qr-two-col qr-field-block">
                <div>
                    <label class="qr-field-label" for="sigLinkedinInput">LinkedIn URL</label>
                    <input type="url" id="sigLinkedinInput" class="qr-input"
                        value="https://www.linkedin.com/company/aleyaerp/" placeholder="https://linkedin.com/in/..." />
                </div>
                <div>
                    <label class="qr-field-label" for="sigInstagramInput">Instagram URL</label>
                    <input type="url" id="sigInstagramInput" class="qr-input"
                        value="https://www.instagram.com/aleyaerp" placeholder="https://instagram.com/..." />
                </div>
            </div>

            <div class="qr-two-col qr-field-block">
                <div>
                    <label class="qr-field-label" for="sigCtaTextInput">CTA Button Label (Optional)</label>
                    <input type="text" id="sigCtaTextInput" class="qr-input" value="Book a Free Demo"
                        placeholder="Schedule a Call" />
                </div>
                <div>
                    <label class="qr-field-label" for="sigCtaUrlInput">CTA Button Link</label>
                    <input type="url" id="sigCtaUrlInput" class="qr-input"
                        value="https://aleya.in/onboarding/" placeholder="https://calendly.com/..." />
                </div>
            </div>
        </div>
    </div>

    <aside class="qr-preview-column">
        <div class="panel-card qr-preview-sticky">
            <div class="qr-preview-top">
                <span class="qr-live-pill">
                    <span class="qr-live-dot"></span>
                    Inbox Signature Preview
                </span>
                <span class="qr-ec-badge" id="sigLayoutBadge">Modern Classic</span>
            </div>

            <div class="sig-inbox-shell">
                <div class="sig-inbox-topbar">
                    <span class="sig-dot red"></span>
                    <span class="sig-dot yellow"></span>
                    <span class="sig-dot green"></span>
                    <span class="sig-inbox-subject">Re: Custom Package Quotation</span>
                </div>
                <div class="sig-inbox-body">
                    <p class="sig-dummy-greeting">Hi Priya,<br />Looking forward to planning your upcoming trip!</p>
                    <div class="sig-render-mount" id="sigRenderMount"></div>
                </div>
            </div>

            <div class="qr-download-grid">
                <button type="button" id="sigCopyRichBtn" class="qr-dl-btn primary">
                    <i class="far fa-copy" aria-hidden="true"></i>
                    <span>Copy Visual Signature (Gmail / Outlook)</span>
                </button>
                <button type="button" id="sigCopyHtmlBtn" class="qr-dl-btn secondary utm-span-2">
                    <i class="fas fa-code" aria-hidden="true"></i>
                    <span>Copy Inline HTML Source</span>
                </button>
            </div>

            <div class="qr-toast" id="sigToast" role="status" aria-live="polite"></div>
        </div>
    </aside>
</div>
