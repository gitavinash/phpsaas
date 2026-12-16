<!-- Dedicated Workspace: High-Quality QR Code Studio (/tools/qr-code-generator/) -->
<div class="qr-studio-grid" id="qrStudioWorkspace">
    <!-- Left Column: Controls -->
    <div class="qr-config-column">
        <!-- 1. Category Tabs -->
        <div class="panel-card qr-section-card">
            <div class="qr-card-head">
                <span class="qr-step-num">1</span>
                <div>
                    <h2>Choose QR Purpose</h2>
                    <p>Select what happens when someone scans your QR code.</p>
                </div>
            </div>

            <div class="qr-category-tabs" role="tablist" aria-label="QR Code Categories">
                <button type="button" class="qr-cat-btn active" data-category="gmb" role="tab" aria-selected="true">
                    <i class="fas fa-store" aria-hidden="true"></i>
                    <span>Google My Business</span>
                </button>
                <button type="button" class="qr-cat-btn" data-category="website" role="tab" aria-selected="false">
                    <i class="fas fa-globe" aria-hidden="true"></i>
                    <span>Website</span>
                </button>
                <button type="button" class="qr-cat-btn" data-category="social" role="tab" aria-selected="false">
                    <i class="fas fa-share-nodes" aria-hidden="true"></i>
                    <span>Social Media</span>
                </button>
                <button type="button" class="qr-cat-btn" data-category="whatsapp" role="tab" aria-selected="false">
                    <i class="fab fa-whatsapp" aria-hidden="true"></i>
                    <span>WhatsApp</span>
                </button>
                <button type="button" class="qr-cat-btn" data-category="more" role="tab" aria-selected="false">
                    <i class="fas fa-layer-group" aria-hidden="true"></i>
                    <span>Contact &amp; More</span>
                </button>
            </div>
        </div>

        <!-- 2. Content & Smart Short Link -->
        <div class="panel-card qr-section-card">
            <div class="qr-card-head">
                <span class="qr-step-num">2</span>
                <div>
                    <h2>Destination &amp; Content</h2>
                    <p>Enter your link or details to encode into the QR code.</p>
                </div>
            </div>

            <!-- GMB Panel -->
            <div class="qr-input-pane active" data-pane="gmb">
                <div class="qr-submode-row">
                    <button type="button" class="qr-sub-pill active" data-gmb-mode="url">
                        GMB Profile / Maps URL
                    </button>
                    <button type="button" class="qr-sub-pill" data-gmb-mode="review">
                        Direct Google Review Builder
                    </button>
                </div>

                <div class="qr-gmb-subpane active" data-gmb-pane="url">
                    <label class="qr-field-label" for="gmbUrlInput">Google Business Profile or Maps Link</label>
                    <input type="url" id="gmbUrlInput" class="qr-input"
                        placeholder="https://g.page/r/your-business/review or Google Maps link"
                        value="https://maps.app.goo.gl/JoFYSsRLWAwjAg5q8" />
                    <p class="qr-field-hint">
                        Paste your Google Maps share link or Google Review link.
                    </p>
                </div>

                <div class="qr-gmb-subpane" data-gmb-pane="review">
                    <label class="qr-field-label" for="gmbPlaceIdInput">Google Place ID</label>
                    <input type="text" id="gmbPlaceIdInput" class="qr-input"
                        placeholder="e.g. ChIJN1t_tDeuEmsRUsoyG83frY4" />
                    <p class="qr-field-hint">
                        Automatically builds
                        <code>https://search.google.com/local/writereview?placeid=...</code> so customers land
                        directly on your 5-star review popup.
                    </p>
                </div>
            </div>

            <!-- Website Panel -->
            <div class="qr-input-pane" data-pane="website">
                <label class="qr-field-label" for="websiteUrlInput">Website URL</label>
                <input type="url" id="websiteUrlInput" class="qr-input" placeholder="https://yourwebsite.com" />
                <p class="qr-field-hint">
                    Works for landing pages, booking portals, menus, or digital brochures.
                </p>
            </div>

            <!-- Social Media Panel -->
            <div class="qr-input-pane" data-pane="social">
                <span class="qr-field-label">Select Social Platform</span>
                <div class="qr-social-platforms">
                    <button type="button" class="qr-social-pill active" data-social="instagram">
                        <i class="fab fa-instagram" aria-hidden="true"></i> Instagram
                    </button>
                    <button type="button" class="qr-social-pill" data-social="facebook">
                        <i class="fab fa-facebook-f" aria-hidden="true"></i> Facebook
                    </button>
                    <button type="button" class="qr-social-pill" data-social="youtube">
                        <i class="fab fa-youtube" aria-hidden="true"></i> YouTube
                    </button>
                    <button type="button" class="qr-social-pill" data-social="linkedin">
                        <i class="fab fa-linkedin-in" aria-hidden="true"></i> LinkedIn
                    </button>
                    <button type="button" class="qr-social-pill" data-social="x">
                        <i class="fab fa-x-twitter" aria-hidden="true"></i> X
                    </button>
                </div>

                <label class="qr-field-label" for="socialInput">Profile URL or @Username</label>
                <input type="text" id="socialInput" class="qr-input"
                    placeholder="@aleyaerp or https://www.instagram.com/aleyaerp" />
                <p class="qr-field-hint">
                    Enter a full social URL or simply type a <code>@handle</code> to auto-build the profile link.
                </p>
            </div>

            <!-- WhatsApp Panel -->
            <div class="qr-input-pane" data-pane="whatsapp">
                <div class="qr-two-col">
                    <div>
                        <label class="qr-field-label" for="waCodeInput">Country Code</label>
                        <input type="text" id="waCodeInput" class="qr-input" value="91" placeholder="91" />
                    </div>
                    <div>
                        <label class="qr-field-label" for="waPhoneInput">WhatsApp Number</label>
                        <input type="tel" id="waPhoneInput" class="qr-input" placeholder="9990026008" />
                    </div>
                </div>
                <div class="qr-field-block">
                    <label class="qr-field-label" for="waMessageInput">Pre-filled Message (Optional)</label>
                    <textarea id="waMessageInput" class="qr-textarea" rows="2"
                        placeholder="Hi! I scanned your QR code and would like to know more."></textarea>
                </div>
            </div>

            <!-- Contact & More Panel -->
            <div class="qr-input-pane" data-pane="more">
                <div class="qr-submode-row">
                    <button type="button" class="qr-sub-pill active" data-more-mode="phone">
                        <i class="fas fa-phone" aria-hidden="true"></i> Phone
                    </button>
                    <button type="button" class="qr-sub-pill" data-more-mode="email">
                        <i class="fas fa-envelope" aria-hidden="true"></i> Email
                    </button>
                    <button type="button" class="qr-sub-pill" data-more-mode="wifi">
                        <i class="fas fa-wifi" aria-hidden="true"></i> Wi-Fi
                    </button>
                    <button type="button" class="qr-sub-pill" data-more-mode="vcard">
                        <i class="fas fa-address-card" aria-hidden="true"></i> vCard
                    </button>
                    <button type="button" class="qr-sub-pill" data-more-mode="text">
                        <i class="fas fa-align-left" aria-hidden="true"></i> Text
                    </button>
                </div>

                <div class="qr-more-subpane active" data-more-pane="phone">
                    <label class="qr-field-label" for="phoneInput">Phone Number (with country code)</label>
                    <input type="tel" id="phoneInput" class="qr-input" placeholder="+919990026008" />
                </div>

                <div class="qr-more-subpane" data-more-pane="email">
                    <label class="qr-field-label" for="emailToInput">Email Address</label>
                    <input type="email" id="emailToInput" class="qr-input" placeholder="support@aleya.in" />
                    <div class="qr-field-block">
                        <label class="qr-field-label" for="emailSubjectInput">Subject (Optional)</label>
                        <input type="text" id="emailSubjectInput" class="qr-input" placeholder="Inquiry from QR Code" />
                    </div>
                    <div class="qr-field-block">
                        <label class="qr-field-label" for="emailBodyInput">Message (Optional)</label>
                        <textarea id="emailBodyInput" class="qr-textarea" rows="2"
                            placeholder="Hello team,"></textarea>
                    </div>
                </div>

                <div class="qr-more-subpane" data-more-pane="wifi">
                    <div class="qr-two-col">
                        <div>
                            <label class="qr-field-label" for="wifiSsidInput">Network Name (SSID)</label>
                            <input type="text" id="wifiSsidInput" class="qr-input" placeholder="Aleya_Guest_WiFi" />
                        </div>
                        <div>
                            <label class="qr-field-label" for="wifiSecurityInput">Security</label>
                            <select id="wifiSecurityInput" class="qr-select">
                                <option value="WPA">WPA / WPA2 / WPA3</option>
                                <option value="WEP">WEP</option>
                                <option value="nopass">No Password (Open)</option>
                            </select>
                        </div>
                    </div>
                    <div class="qr-field-block">
                        <label class="qr-field-label" for="wifiPasswordInput">Wi-Fi Password</label>
                        <input type="text" id="wifiPasswordInput" class="qr-input" placeholder="Enter Wi-Fi password" />
                    </div>
                    <label class="qr-check-label">
                        <input type="checkbox" id="wifiHiddenInput" />
                        <span>Hidden network</span>
                    </label>
                </div>

                <div class="qr-more-subpane" data-more-pane="vcard">
                    <div class="qr-two-col">
                        <div>
                            <label class="qr-field-label" for="vcardNameInput">Full Name</label>
                            <input type="text" id="vcardNameInput" class="qr-input" placeholder="Aarav Sharma" />
                        </div>
                        <div>
                            <label class="qr-field-label" for="vcardOrgInput">Business / Company</label>
                            <input type="text" id="vcardOrgInput" class="qr-input" placeholder="Skyline Travels" />
                        </div>
                    </div>
                    <div class="qr-two-col qr-field-block">
                        <div>
                            <label class="qr-field-label" for="vcardTitleInput">Role / Title</label>
                            <input type="text" id="vcardTitleInput" class="qr-input" placeholder="Founder &amp; Director" />
                        </div>
                        <div>
                            <label class="qr-field-label" for="vcardPhoneInput">Phone</label>
                            <input type="tel" id="vcardPhoneInput" class="qr-input" placeholder="+919990026008" />
                        </div>
                    </div>
                    <div class="qr-two-col qr-field-block">
                        <div>
                            <label class="qr-field-label" for="vcardEmailInput">Email</label>
                            <input type="email" id="vcardEmailInput" class="qr-input" placeholder="hello@company.com" />
                        </div>
                        <div>
                            <label class="qr-field-label" for="vcardWebsiteInput">Website</label>
                            <input type="url" id="vcardWebsiteInput" class="qr-input" placeholder="https://aleya.in" />
                        </div>
                    </div>
                    <div class="qr-field-block">
                        <label class="qr-field-label" for="vcardAddressInput">Address / City</label>
                        <input type="text" id="vcardAddressInput" class="qr-input"
                            placeholder="Kirti Nagar, New Delhi" />
                    </div>
                </div>

                <div class="qr-more-subpane" data-more-pane="text">
                    <label class="qr-field-label" for="plainTextInput">Plain Text or Coupon Code</label>
                    <textarea id="plainTextInput" class="qr-textarea" rows="3"
                        placeholder="Enter text, Wi-Fi note, offer code, or instructions..."></textarea>
                </div>
            </div>

            <!-- Smart Short Link Box -->
            <div class="oxt-shortener-box" id="oxtShortenerBox">
                <div class="oxt-header-row">
                    <div class="oxt-brand-title">
                        <div class="oxt-badge" aria-hidden="true"><i class="fas fa-link"></i></div>
                        <div>
                            <strong>Smart Short Link</strong>
                            <span>Cleaner QR matrix &amp; faster scanning</span>
                        </div>
                    </div>
                </div>

                <div class="oxt-controls" id="oxtControls">
                    <div class="oxt-slug-wrap">
                        <input type="text" id="oxtAliasInput" class="oxt-slug-input"
                            aria-label="Custom short link slug" placeholder="Custom slug (optional)" />
                    </div>
                    <button type="button" id="generateQrBtn" class="qr-generate-btn">
                        <i class="fas fa-bolt" aria-hidden="true"></i>
                        <span>Generate Short Link</span>
                    </button>
                </div>

                <div class="oxt-result-bar" id="oxtResultBar">
                    <div class="oxt-result-url">
                        <i class="fas fa-link" aria-hidden="true"></i>
                        <span id="oxtShortUrlText"></span>
                    </div>
                    <div class="oxt-result-actions">
                        <button type="button" class="qr-mini-btn" id="copyShortUrlBtn" title="Copy short URL">
                            <i class="far fa-copy" aria-hidden="true"></i> Copy
                        </button>
                        <a href="#" target="_blank" rel="noopener noreferrer" class="qr-mini-btn" id="openShortUrlBtn"
                            title="Test short URL" aria-label="Open short URL in new tab">
                            <i class="fas fa-arrow-up-right-from-square" aria-hidden="true"></i>
                        </a>
                    </div>
                </div>
                <div class="oxt-error-banner" id="oxtErrorBanner" role="alert"></div>
            </div>
        </div>

        <!-- 3. Brand Logo, Design & Frame -->
        <div class="panel-card qr-section-card">
            <div class="qr-card-head">
                <span class="qr-step-num">3</span>
                <div>
                    <h2>Brand Logo, Colors &amp; Frame</h2>
                    <p>Customize your QR studio look. Uploading a logo automatically sets High error correction.</p>
                </div>
            </div>

            <div class="qr-logo-uploader-block">
                <div class="qr-logo-head">
                    <span class="qr-field-label">Center Brand Logo</span>
                    <button type="button" class="qr-text-btn" id="clearLogoBtn">Remove Logo</button>
                </div>

                <label class="qr-dropzone" for="brandLogoInput" id="brandLogoDropzone">
                    <input type="file" id="brandLogoInput" class="qr-file-hidden" aria-label="Upload brand logo image"
                        accept="image/png,image/jpeg,image/webp,image/svg+xml" />
                    <div class="qr-dropzone-empty" id="logoDropzoneEmpty">
                        <i class="fas fa-cloud-arrow-up" aria-hidden="true"></i>
                        <div>
                            <strong>Upload Your Brand Logo</strong>
                            <span>PNG, SVG, JPG or WebP — placed cleanly in the QR center</span>
                        </div>
                    </div>
                    <div class="qr-dropzone-preview" id="logoDropzonePreview">
                        <img id="logoThumbImg" src="" alt="Uploaded brand logo preview" />
                        <div>
                            <strong id="logoFileName">brand-logo.png</strong>
                            <span>Click or drop another file to replace</span>
                        </div>
                    </div>
                </label>

                <div class="qr-logo-presets">
                    <span class="qr-preset-label">Quick icons:</span>
                    <button type="button" class="qr-icon-preset active" data-logo-preset="none" title="No center logo"
                        aria-label="No center logo">
                        <i class="fas fa-ban" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="qr-icon-preset" data-logo-preset="gmb" title="Google Review Star icon"
                        aria-label="Google center icon">
                        <i class="fab fa-google" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="qr-icon-preset" data-logo-preset="website" title="Website Globe icon"
                        aria-label="Website center icon">
                        <i class="fas fa-globe" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="qr-icon-preset" data-logo-preset="instagram" title="Instagram icon"
                        aria-label="Instagram center icon">
                        <i class="fab fa-instagram" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="qr-icon-preset" data-logo-preset="facebook" title="Facebook icon"
                        aria-label="Facebook center icon">
                        <i class="fab fa-facebook-f" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="qr-icon-preset" data-logo-preset="youtube" title="YouTube icon"
                        aria-label="YouTube center icon">
                        <i class="fab fa-youtube" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="qr-icon-preset" data-logo-preset="whatsapp" title="WhatsApp icon"
                        aria-label="WhatsApp center icon">
                        <i class="fab fa-whatsapp" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="qr-icon-preset" data-logo-preset="aleya" title="Aleya brand mark"
                        aria-label="Aleya brand mark">
                        <img src="<?php echo USER_IMAGES ?>aleya-icon.png" alt="Aleya" />
                    </button>
                </div>

                <div class="qr-two-col qr-field-block">
                    <div>
                        <label class="qr-field-label" for="logoSizeRange">Logo Size (<span
                                id="logoSizeVal">26%</span>)</label>
                        <input type="range" id="logoSizeRange" class="qr-range" min="15" max="38" value="26" />
                    </div>
                    <div class="qr-check-align">
                        <label class="qr-check-label">
                            <input type="checkbox" id="logoHaloToggle" checked />
                            <span>Clear white padding around logo</span>
                        </label>
                    </div>
                </div>
            </div>

            <div class="qr-style-group">
                <span class="qr-field-label">Color Theme &amp; Palette</span>
                <div class="qr-palette-row">
                    <button type="button" class="qr-swatch active" data-fg="#00647a" data-bg="#ffffff"
                        title="Aleya Teal">
                        <span class="swatch-dot swatch-teal"></span> Aleya Teal
                    </button>
                    <button type="button" class="qr-swatch" data-fg="#0f172a" data-bg="#ffffff"
                        title="Classic Midnight">
                        <span class="swatch-dot swatch-dark"></span> Classic Ink
                    </button>
                    <button type="button" class="qr-swatch" data-fg="#1a73e8" data-bg="#ffffff" title="Google Blue">
                        <span class="swatch-dot swatch-blue"></span> Google Blue
                    </button>
                    <button type="button" class="qr-swatch" data-fg="#ba3034" data-bg="#ffffff" title="Crimson">
                        <span class="swatch-dot swatch-crimson"></span> Crimson
                    </button>
                    <button type="button" class="qr-swatch" data-fg="#059669" data-bg="#ffffff" title="Emerald">
                        <span class="swatch-dot swatch-emerald"></span> Emerald
                    </button>
                </div>

                <div class="qr-three-col qr-field-block">
                    <div>
                        <label class="qr-field-label" for="fgColorInput">QR Color</label>
                        <div class="qr-color-wrap">
                            <input type="color" id="fgColorInput" value="#00647a" />
                            <span id="fgColorHex">#00647a</span>
                        </div>
                    </div>
                    <div>
                        <label class="qr-field-label" for="bgColorInput">Background</label>
                        <div class="qr-color-wrap">
                            <input type="color" id="bgColorInput" value="#ffffff" />
                            <span id="bgColorHex">#ffffff</span>
                        </div>
                    </div>
                    <div>
                        <label class="qr-field-label" for="gradColorInput">Gradient Accent</label>
                        <div class="qr-color-wrap">
                            <input type="color" id="gradColorInput" value="#0388a6" />
                            <label class="qr-inline-check">
                                <input type="checkbox" id="useGradientToggle" />
                                <span>On</span>
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <div class="qr-style-group">
                <div class="qr-three-col">
                    <div>
                        <label class="qr-field-label" for="dotStyleSelect">Dot Pattern</label>
                        <select id="dotStyleSelect" class="qr-select">
                            <option value="rounded" selected>Rounded</option>
                            <option value="square">Classic Square</option>
                            <option value="dots">Dots</option>
                            <option value="classy">Classy</option>
                            <option value="classy-rounded">Classy Rounded</option>
                            <option value="extra-rounded">Extra Rounded</option>
                        </select>
                    </div>
                    <div>
                        <label class="qr-field-label" for="cornerStyleSelect">Corner Eye Style</label>
                        <select id="cornerStyleSelect" class="qr-select">
                            <option value="extra-rounded" selected>Soft Rounded</option>
                            <option value="square">Sharp Square</option>
                            <option value="dot">Circle Dot</option>
                        </select>
                    </div>
                    <div>
                        <label class="qr-field-label" for="ecLevelSelect">Error Correction</label>
                        <select id="ecLevelSelect" class="qr-select">
                            <option value="H" selected>H (30% - Best for Logo)</option>
                            <option value="Q">Q (25% - High)</option>
                            <option value="M">M (15% - Standard)</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="qr-style-group">
                <div class="qr-three-col">
                    <div>
                        <label class="qr-field-label" for="frameStyleSelect">CTA Frame</label>
                        <select id="frameStyleSelect" class="qr-select">
                            <option value="card-frame" selected>Branded Card</option>
                            <option value="bottom-pill">Bottom CTA Badge</option>
                            <option value="none">Minimal (No Frame)</option>
                        </select>
                    </div>
                    <div>
                        <label class="qr-field-label" for="frameLabelInput">CTA Label Text</label>
                        <input type="text" id="frameLabelInput" class="qr-input" maxlength="36"
                            value="Scan to Review Us" placeholder="Scan Me" />
                    </div>
                    <div>
                        <label class="qr-field-label" for="frameColorInput">Frame Accent</label>
                        <div class="qr-color-wrap">
                            <input type="color" id="frameColorInput" value="#00647a" />
                            <span id="frameColorHex">#00647a</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Column: Sticky Live Preview & Export -->
    <aside class="qr-preview-column">
        <div class="panel-card qr-preview-sticky">
            <div class="qr-preview-top">
                <span class="qr-live-pill">
                    <span class="qr-live-dot"></span>
                    High-Res Studio Preview
                </span>
                <span class="qr-ec-badge" id="qrEcBadge">EC: H (30%)</span>
            </div>

            <div class="qr-stage-backdrop">
                <div class="qr-card-stage frame-card-frame" id="qrCardStage">
                    <div class="qr-canvas-mount" id="qrCanvasMount"></div>

                    <div class="qr-cta-banner" id="qrCtaBanner">
                        <span id="qrCtaText">Scan to Review Us</span>
                    </div>

                    <div class="qr-aleya-credit" id="qrAleyaCredit">
                        <img src="<?php echo USER_IMAGES ?>aleya-icon.png" alt="Aleya" />
                        <span>Powered by <strong>Aleya</strong> · aleya.in</span>
                    </div>
                </div>
            </div>

            <div class="qr-encoded-summary">
                <span class="qr-summary-label">Encoded Payload</span>
                <div class="qr-summary-value" id="qrPayloadPreview">
                    https://maps.app.goo.gl/JoFYSsRLWAwjAg5q8
                </div>
            </div>

            <div class="qr-export-controls">
                <div class="qr-resolution-row">
                    <label class="qr-field-label" for="exportSizeSelect">PNG Export Resolution</label>
                    <select id="exportSizeSelect" class="qr-select">
                        <option value="1024">1024 × 1024 px (Web &amp; Social)</option>
                        <option value="2048" selected>2048 × 2048 px (High-Res Print)</option>
                        <option value="4096">4096 × 4096 px (Ultra-HD Signage)</option>
                    </select>
                </div>

                <div class="qr-download-grid">
                    <button type="button" id="downloadPngBtn" class="qr-dl-btn primary">
                        <i class="fas fa-download" aria-hidden="true"></i>
                        <span>Download PNG</span>
                    </button>
                    <button type="button" id="downloadSvgBtn" class="qr-dl-btn secondary">
                        <i class="fas fa-bezier-curve" aria-hidden="true"></i>
                        <span>Vector SVG</span>
                    </button>
                    <button type="button" id="downloadPdfBtn" class="qr-dl-btn secondary">
                        <i class="fas fa-file-pdf" aria-hidden="true"></i>
                        <span>Print PDF</span>
                    </button>
                    <button type="button" id="copyQrImgBtn" class="qr-dl-btn ghost">
                        <i class="far fa-copy" aria-hidden="true"></i>
                        <span>Copy Image</span>
                    </button>
                </div>
            </div>

            <div class="qr-toast" id="qrToast" role="status" aria-live="polite"></div>
        </div>
    </aside>
</div>
