<!-- Dedicated Workspace: UPI Payment QR Generator (/tools/upi-payment-qr-generator/) -->
<div class="qr-studio-grid" id="upiQrWorkspace">
    <div class="qr-config-column">
        <div class="panel-card qr-section-card">
            <div class="qr-card-head">
                <span class="qr-step-num">1</span>
                <div>
                    <h2>Merchant UPI Details &amp; Amount</h2>
                    <p>Works natively with Google Pay, PhonePe, Paytm, BHIM, and all Indian UPI apps.</p>
                </div>
            </div>

            <div class="qr-two-col">
                <div>
                    <label class="qr-field-label" for="upiBusinessInput">Business / Payee Name *</label>
                    <input type="text" id="upiBusinessInput" class="qr-input" value="Aleya Travel Desk"
                        placeholder="Registered Business Name" />
                </div>
                <div>
                    <label class="qr-field-label" for="upiIdInput">UPI ID (VPA) *</label>
                    <input type="text" id="upiIdInput" class="qr-input" value="aleya@okaxis"
                        placeholder="yourname@okaxis or 9990026008@ybl" />
                </div>
            </div>

            <div class="qr-two-col qr-field-block">
                <div>
                    <label class="qr-field-label" for="upiAmountInput">Fixed Amount in ₹ (Optional)</label>
                    <input type="number" id="upiAmountInput" class="qr-input" min="0" step="1"
                        placeholder="Leave blank for open amount" />
                    <p class="qr-field-hint">Leave empty so customers can enter any amount at the counter.</p>
                </div>
                <div>
                    <label class="qr-field-label" for="upiNoteInput">Payment Note / Reference (Optional)</label>
                    <input type="text" id="upiNoteInput" class="qr-input" maxlength="50"
                        value="Booking Payment" placeholder="Invoice # or Package Name" />
                </div>
            </div>
        </div>

        <div class="panel-card qr-section-card">
            <div class="qr-card-head">
                <span class="qr-step-num">2</span>
                <div>
                    <h2>Brand Logo, Theme &amp; Print Format</h2>
                    <p>Customize your payment counter standee for reception desks or delivery bills.</p>
                </div>
            </div>

            <div class="qr-logo-uploader-block">
                <div class="qr-logo-head">
                    <span class="qr-field-label">Business Logo (Optional)</span>
                    <button type="button" class="qr-text-btn" id="upiClearLogoBtn">Remove Logo</button>
                </div>
                <label class="qr-dropzone" for="upiLogoInput" id="upiLogoDropzone">
                    <input type="file" id="upiLogoInput" class="qr-file-hidden"
                        aria-label="Upload business logo for UPI QR card"
                        accept="image/png,image/jpeg,image/webp,image/svg+xml" />
                    <div class="qr-dropzone-empty">
                        <i class="fas fa-cloud-arrow-up" aria-hidden="true"></i>
                        <div>
                            <strong>Upload Business Logo</strong>
                            <span>Placed on the UPI standee header &amp; QR center</span>
                        </div>
                    </div>
                    <div class="qr-dropzone-preview">
                        <img id="upiLogoThumbImg" src="" alt="UPI card logo preview" />
                        <div>
                            <strong id="upiLogoFileName">logo.png</strong>
                            <span>Click or drop another file to replace</span>
                        </div>
                    </div>
                </label>
            </div>

            <div class="qr-style-group">
                <span class="qr-field-label">Counter Card Theme</span>
                <div class="qr-palette-row">
                    <button type="button" class="qr-swatch active" data-upi-theme="teal">
                        <span class="swatch-dot swatch-teal"></span> Aleya Teal
                    </button>
                    <button type="button" class="qr-swatch" data-upi-theme="google">
                        <span class="swatch-dot swatch-blue"></span> BHIM Navy
                    </button>
                    <button type="button" class="qr-swatch" data-upi-theme="dark">
                        <span class="swatch-dot swatch-dark"></span> Dark Slate
                    </button>
                    <button type="button" class="qr-swatch" data-upi-theme="crimson">
                        <span class="swatch-dot swatch-crimson"></span> Crimson
                    </button>
                </div>
            </div>

            <div class="qr-style-group">
                <label class="qr-field-label" for="upiPdfFormatSelect">Print PDF Paper Size</label>
                <select id="upiPdfFormatSelect" class="qr-select">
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
                    UPI Payment Card Preview
                </span>
                <span class="qr-ec-badge" id="upiAmountBadge">Any Amount</span>
            </div>

            <div class="qr-stage-backdrop">
                <div class="rc-card-preview theme-teal" id="upiCardPreview">
                    <div class="rc-card-header-band">
                        <img id="upiPreviewLogo" class="rc-preview-logo hidden" src="" alt="Business Logo" />
                        <h3 id="upiPreviewBusiness">Aleya Travel Desk</h3>
                        <div class="upi-vpa-chip" id="upiPreviewVpa">aleya@okaxis</div>
                    </div>

                    <div class="rc-card-body">
                        <p class="rc-headline" id="upiPreviewPrompt">Scan &amp; Pay via any UPI App</p>
                        <div class="rc-qr-box" id="upiQrMount"></div>
                        <div class="upi-apps-strip" aria-label="Supported UPI apps">
                            <span>GPay</span>
                            <span>PhonePe</span>
                            <span>Paytm</span>
                            <span>BHIM</span>
                        </div>
                    </div>

                    <div class="qr-aleya-credit rc-credit-footer">
                        <img src="<?php echo USER_IMAGES ?>aleya-icon.png" alt="Aleya" />
                        <span>Powered by <strong>Aleya</strong> · aleya.in</span>
                    </div>
                </div>
            </div>

            <div class="qr-download-grid">
                <button type="button" id="upiDownloadPngBtn" class="qr-dl-btn primary">
                    <i class="fas fa-download" aria-hidden="true"></i>
                    <span>Download High-Res Card (PNG)</span>
                </button>
                <button type="button" id="upiDownloadPdfBtn" class="qr-dl-btn secondary utm-span-2">
                    <i class="fas fa-file-pdf" aria-hidden="true"></i>
                    <span>Download Print-Ready PDF</span>
                </button>
            </div>

            <div class="qr-toast" id="upiToast" role="status" aria-live="polite"></div>
        </div>
    </aside>
</div>
