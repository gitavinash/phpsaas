<!-- Dedicated Workspace: Printable Google Review Card Maker (/tools/google-review-card/) -->
<div class="qr-studio-grid" id="reviewCardWorkspace">
    <div class="qr-config-column">
        <div class="panel-card qr-section-card">
            <div class="qr-card-head">
                <span class="qr-step-num">1</span>
                <div>
                    <h2>Business Identity &amp; Review Link</h2>
                    <p>Build a printable 5-star counter standee for your reception desk or bills.</p>
                </div>
            </div>

            <div class="qr-two-col">
                <div>
                    <label class="qr-field-label" for="rcBusinessNameInput">Business / Brand Name</label>
                    <input type="text" id="rcBusinessNameInput" class="qr-input" value="Aleya Travel Desk"
                        placeholder="Your Business Name" />
                </div>
                <div>
                    <label class="qr-field-label" for="rcHeadlineInput">Card Headline</label>
                    <input type="text" id="rcHeadlineInput" class="qr-input" value="Enjoyed your trip with us?"
                        placeholder="Enjoyed our service?" />
                </div>
            </div>

            <div class="qr-field-block">
                <label class="qr-field-label" for="rcSubtitleInput">Call-to-Action Subtitle</label>
                <input type="text" id="rcSubtitleInput" class="qr-input"
                    value="Scan the QR code below to share a quick 5-star Google review!"
                    placeholder="Scan to leave a review on Google" />
            </div>

            <div class="qr-field-block">
                <div class="qr-submode-row">
                    <button type="button" class="qr-sub-pill active" data-rc-link-mode="url">
                        Google Review / Maps URL
                    </button>
                    <button type="button" class="qr-sub-pill" data-rc-link-mode="placeid">
                        Google Place ID
                    </button>
                </div>

                <div class="qr-gmb-subpane active" data-rc-pane="url">
                    <label class="qr-field-label" for="rcUrlInput">Google Review or Maps Link</label>
                    <input type="url" id="rcUrlInput" class="qr-input"
                        value="https://maps.app.goo.gl/JoFYSsRLWAwjAg5q8"
                        placeholder="https://g.page/r/your-business/review" />
                </div>

                <div class="qr-gmb-subpane" data-rc-pane="placeid">
                    <label class="qr-field-label" for="rcPlaceIdInput">Google Place ID</label>
                    <input type="text" id="rcPlaceIdInput" class="qr-input"
                        placeholder="e.g. ChIJN1t_tDeuEmsRUsoyG83frY4" />
                </div>
            </div>

            <div class="oxt-shortener-box">
                <div class="oxt-header-row">
                    <div class="oxt-brand-title">
                        <div class="oxt-badge" aria-hidden="true"><i class="fas fa-link"></i></div>
                        <div>
                            <strong>Smart Review Short Link</strong>
                            <span>Auto-shortened for fast counter scanning</span>
                        </div>
                    </div>
                    <button type="button" id="rcShortenBtn" class="qr-mini-btn">
                        <i class="fas fa-bolt" aria-hidden="true"></i> Refresh Link
                    </button>
                </div>
                <div class="oxt-result-bar" id="rcShortResultBar">
                    <div class="oxt-result-url">
                        <i class="fas fa-link" aria-hidden="true"></i>
                        <span id="rcShortUrlText"></span>
                    </div>
                    <div class="oxt-result-actions">
                        <button type="button" class="qr-mini-btn" id="rcCopyShortBtn" title="Copy review short URL">
                            <i class="far fa-copy" aria-hidden="true"></i> Copy
                        </button>
                    </div>
                </div>
                <div class="oxt-error-banner" id="rcShortErrorBanner" role="alert"></div>
            </div>
        </div>

        <div class="panel-card qr-section-card">
            <div class="qr-card-head">
                <span class="qr-step-num">2</span>
                <div>
                    <h2>Card Theme, Logo &amp; Print Format</h2>
                    <p>Upload your brand logo and pick a card palette for desk standees or posters.</p>
                </div>
            </div>

            <div class="qr-logo-uploader-block">
                <div class="qr-logo-head">
                    <span class="qr-field-label">Card Brand Logo (Optional)</span>
                    <button type="button" class="qr-text-btn" id="rcClearLogoBtn">Remove Logo</button>
                </div>
                <label class="qr-dropzone" for="rcLogoInput" id="rcLogoDropzone">
                    <input type="file" id="rcLogoInput" class="qr-file-hidden"
                        aria-label="Upload business logo for review card"
                        accept="image/png,image/jpeg,image/webp,image/svg+xml" />
                    <div class="qr-dropzone-empty">
                        <i class="fas fa-cloud-arrow-up" aria-hidden="true"></i>
                        <div>
                            <strong>Upload Business Logo</strong>
                            <span>Displayed at the top of your Review Card &amp; QR center</span>
                        </div>
                    </div>
                    <div class="qr-dropzone-preview">
                        <img id="rcLogoThumbImg" src="" alt="Review card logo preview" />
                        <div>
                            <strong id="rcLogoFileName">logo.png</strong>
                            <span>Click or drop another file to replace</span>
                        </div>
                    </div>
                </label>
            </div>

            <div class="qr-style-group">
                <span class="qr-field-label">Card Theme</span>
                <div class="qr-palette-row">
                    <button type="button" class="qr-swatch active" data-rc-theme="teal">
                        <span class="swatch-dot swatch-teal"></span> Aleya Teal
                    </button>
                    <button type="button" class="qr-swatch" data-rc-theme="google">
                        <span class="swatch-dot swatch-blue"></span> Google Classic
                    </button>
                    <button type="button" class="qr-swatch" data-rc-theme="dark">
                        <span class="swatch-dot swatch-dark"></span> Luxury Dark
                    </button>
                    <button type="button" class="qr-swatch" data-rc-theme="crimson">
                        <span class="swatch-dot swatch-crimson"></span> Crimson
                    </button>
                </div>
            </div>

            <div class="qr-style-group">
                <label class="qr-field-label" for="rcPdfFormatSelect">Print PDF Paper Size</label>
                <select id="rcPdfFormatSelect" class="qr-select">
                    <option value="a5" selected>A5 Counter Standee (148 × 210 mm)</option>
                    <option value="a4">A4 Wall Poster (210 × 297 mm)</option>
                </select>
            </div>
        </div>
    </div>

    <aside class="qr-preview-column">
        <div class="panel-card qr-preview-sticky">
            <div class="qr-preview-top">
                <span class="qr-live-pill">
                    <span class="qr-live-dot"></span>
                    Printable Review Card Preview
                </span>
            </div>

            <div class="qr-stage-backdrop">
                <div class="rc-card-preview theme-teal" id="rcCardPreview">
                    <div class="rc-card-header-band" id="rcCardHeaderBand">
                        <img id="rcPreviewLogo" class="rc-preview-logo hidden" src="" alt="Business Logo" />
                        <h3 id="rcPreviewBusiness">Aleya Travel Desk</h3>
                        <div class="rc-stars" aria-label="5 out of 5 stars">
                            <i class="fas fa-star" aria-hidden="true"></i>
                            <i class="fas fa-star" aria-hidden="true"></i>
                            <i class="fas fa-star" aria-hidden="true"></i>
                            <i class="fas fa-star" aria-hidden="true"></i>
                            <i class="fas fa-star" aria-hidden="true"></i>
                        </div>
                    </div>

                    <div class="rc-card-body">
                        <p class="rc-headline" id="rcPreviewHeadline">Enjoyed your trip with us?</p>
                        <p class="rc-subtitle" id="rcPreviewSubtitle">
                            Scan the QR code below to share a quick 5-star Google review!
                        </p>
                        <div class="rc-qr-box" id="rcQrMount"></div>
                        <div class="rc-google-pill">
                            <i class="fab fa-google" aria-hidden="true"></i>
                            <span>Review us on Google</span>
                        </div>
                    </div>

                    <div class="qr-aleya-credit rc-credit-footer">
                        <img src="<?php echo USER_IMAGES ?>aleya-icon.png" alt="Aleya" />
                        <span>Powered by <strong>Aleya</strong> · aleya.in</span>
                    </div>
                </div>
            </div>

            <div class="qr-download-grid">
                <button type="button" id="rcDownloadPngBtn" class="qr-dl-btn primary">
                    <i class="fas fa-download" aria-hidden="true"></i>
                    <span>Download High-Res Card (PNG)</span>
                </button>
                <button type="button" id="rcDownloadPdfBtn" class="qr-dl-btn secondary utm-span-2">
                    <i class="fas fa-file-pdf" aria-hidden="true"></i>
                    <span>Download Print-Ready PDF</span>
                </button>
            </div>

            <div class="qr-toast" id="rcToast" role="status" aria-live="polite"></div>
        </div>
    </aside>
</div>
