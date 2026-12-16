<!-- Dedicated Workspace: Free Invoice & Quotation PDF Generator (/tools/invoice-generator/) -->
<div class="qr-studio-grid" id="invoiceGeneratorWorkspace">
    <div class="qr-config-column">
        <div class="panel-card qr-section-card">
            <div class="qr-card-head">
                <span class="qr-step-num">1</span>
                <div>
                    <h2>Document Type, Logo &amp; Dates</h2>
                    <p>Switch between Tax Invoice, Proforma Invoice, or Client Quotation.</p>
                </div>
            </div>

            <span class="qr-field-label">Document Type</span>
            <div class="qr-submode-row">
                <button type="button" class="qr-sub-pill active" data-inv-type="TAX INVOICE">Tax Invoice</button>
                <button type="button" class="qr-sub-pill" data-inv-type="PROFORMA INVOICE">Proforma Invoice</button>
                <button type="button" class="qr-sub-pill" data-inv-type="QUOTATION">Quotation / Estimate</button>
            </div>

            <div class="qr-three-col">
                <div>
                    <label class="qr-field-label" for="invNumberInput">Document #</label>
                    <input type="text" id="invNumberInput" class="qr-input" value="INV-2026-001" />
                </div>
                <div>
                    <label class="qr-field-label" for="invDateInput">Issue Date</label>
                    <input type="date" id="invDateInput" class="qr-input" />
                </div>
                <div>
                    <label class="qr-field-label" for="invCurrencySelect">Currency</label>
                    <select id="invCurrencySelect" class="qr-select">
                        <option value="INR" selected>INR (₹)</option>
                        <option value="USD">USD ($)</option>
                        <option value="EUR">EUR (€)</option>
                        <option value="GBP">GBP (£)</option>
                        <option value="AED">AED</option>
                    </select>
                </div>
            </div>

            <div class="qr-field-block">
                <div class="qr-logo-head">
                    <span class="qr-field-label">Company Logo (Optional)</span>
                    <button type="button" class="qr-text-btn" id="invClearLogoBtn">Remove Logo</button>
                </div>
                <label class="qr-dropzone" for="invLogoInput" id="invLogoDropzone">
                    <input type="file" id="invLogoInput" class="qr-file-hidden"
                        aria-label="Upload company logo for invoice"
                        accept="image/png,image/jpeg,image/webp" />
                    <div class="qr-dropzone-empty">
                        <i class="fas fa-cloud-arrow-up" aria-hidden="true"></i>
                        <div>
                            <strong>Upload Company Logo</strong>
                            <span>PNG or JPG rendered cleanly in top-left of PDF</span>
                        </div>
                    </div>
                    <div class="qr-dropzone-preview">
                        <img id="invLogoThumbImg" src="" alt="Invoice logo preview" />
                        <div>
                            <strong id="invLogoFileName">logo.png</strong>
                            <span>Click or drop another file to replace</span>
                        </div>
                    </div>
                </label>
            </div>
        </div>

        <div class="panel-card qr-section-card">
            <div class="qr-card-head">
                <span class="qr-step-num">2</span>
                <div>
                    <h2>From &amp; Bill To Details</h2>
                    <p>Add sender business details, optional GSTIN, and client billing info.</p>
                </div>
            </div>

            <div class="qr-two-col">
                <div>
                    <label class="qr-field-label" for="invFromNameInput">Your Business Name *</label>
                    <input type="text" id="invFromNameInput" class="qr-input" value="Aleya Travel Solutions" />
                </div>
                <div>
                    <label class="qr-field-label" for="invFromTaxInput">Your GSTIN / Tax ID (Optional)</label>
                    <input type="text" id="invFromTaxInput" class="qr-input" placeholder="07AAACA1234A1Z5" />
                </div>
            </div>
            <div class="qr-field-block">
                <label class="qr-field-label" for="invFromAddressInput">Your Address &amp; Contact</label>
                <input type="text" id="invFromAddressInput" class="qr-input"
                    value="Kirti Nagar, New Delhi · +91-9990026008 · billing@aleya.in" />
            </div>

            <div class="qr-two-col qr-field-block">
                <div>
                    <label class="qr-field-label" for="invToNameInput">Bill To (Client / Company) *</label>
                    <input type="text" id="invToNameInput" class="qr-input" value="Priya Verma" />
                </div>
                <div>
                    <label class="qr-field-label" for="invToTaxInput">Client GSTIN (Optional)</label>
                    <input type="text" id="invToTaxInput" class="qr-input" placeholder="Client Tax ID" />
                </div>
            </div>
            <div class="qr-field-block">
                <label class="qr-field-label" for="invToAddressInput">Client Address / Email</label>
                <input type="text" id="invToAddressInput" class="qr-input"
                    value="Bengaluru, Karnataka · priya@example.com" />
            </div>
        </div>

        <div class="panel-card qr-section-card">
            <div class="qr-card-head">
                <span class="qr-step-num">3</span>
                <div>
                    <h2>Line Items, Tax &amp; UPI Payment QR</h2>
                    <p>Add itemized services, configure tax split, and optionally embed a UPI Pay QR.</p>
                </div>
            </div>

            <div class="inv-items-list" id="invItemsList"></div>
            <button type="button" id="invAddItemBtn" class="qr-mini-btn inv-add-btn">
                <i class="fas fa-plus" aria-hidden="true"></i> Add Line Item
            </button>

            <div class="qr-two-col qr-field-block">
                <div>
                    <label class="qr-field-label" for="invDiscountInput">Overall Discount (%)</label>
                    <input type="number" id="invDiscountInput" class="qr-input" min="0" max="99" step="0.5"
                        value="0" />
                </div>
                <div>
                    <label class="qr-field-label" for="invTaxModeSelect">Tax Display Mode</label>
                    <select id="invTaxModeSelect" class="qr-select">
                        <option value="single" selected>Single Tax Line (GST / VAT)</option>
                        <option value="cgst_sgst">Split CGST + SGST (50/50)</option>
                        <option value="igst">IGST (Inter-State)</option>
                    </select>
                </div>
            </div>

            <div class="qr-two-col qr-field-block">
                <div class="qr-check-align">
                    <label class="qr-check-label">
                        <input type="checkbox" id="invShowUpiToggle" checked />
                        <span>Embed UPI Payment QR on Invoice</span>
                    </label>
                </div>
                <div>
                    <label class="qr-field-label" for="invUpiIdInput">Business UPI ID</label>
                    <input type="text" id="invUpiIdInput" class="qr-input" value="aleya@okaxis"
                        placeholder="yourname@okaxis" />
                </div>
            </div>

            <div class="qr-field-block">
                <label class="qr-field-label" for="invNotesInput">Payment Notes / Terms</label>
                <textarea id="invNotesInput" class="qr-textarea"
                    rows="2">Thank you for your business! Please complete payment within 7 days.</textarea>
            </div>
        </div>
    </div>

    <aside class="qr-preview-column">
        <div class="panel-card qr-preview-sticky">
            <div class="qr-preview-top">
                <span class="qr-live-pill">
                    <span class="qr-live-dot"></span>
                    Live A4 Document Preview
                </span>
                <span class="qr-ec-badge" id="invGrandTotalBadge">₹21,240</span>
            </div>

            <div class="inv-paper-shell" id="invPaperPreview">
                <div class="inv-paper-head">
                    <div>
                        <img id="invPaperLogo" class="inv-paper-logo hidden" src="" alt="Company Logo" />
                        <strong id="invPaperFromName">Aleya Travel Solutions</strong>
                        <span id="invPaperFromTax" class="inv-muted-line"></span>
                        <span id="invPaperFromAddr" class="inv-muted-line"></span>
                    </div>
                    <div class="inv-paper-title-col">
                        <span class="inv-doc-type" id="invPaperType">TAX INVOICE</span>
                        <strong id="invPaperNum">INV-2026-001</strong>
                        <span id="invPaperDate" class="inv-muted-line"></span>
                    </div>
                </div>

                <div class="inv-paper-billto">
                    <span class="inv-section-micro">Bill To</span>
                    <strong id="invPaperToName">Priya Verma</strong>
                    <span id="invPaperToTax" class="inv-muted-line"></span>
                    <span id="invPaperToAddr" class="inv-muted-line"></span>
                </div>

                <div class="inv-paper-table-wrap">
                    <table class="inv-paper-table">
                        <thead>
                            <tr>
                                <th>Description</th>
                                <th>Qty</th>
                                <th>Rate</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody id="invPaperItemsBody"></tbody>
                    </table>
                </div>

                <div class="inv-paper-bottom">
                    <div class="inv-paper-upi-box" id="invPaperUpiBox">
                        <div class="inv-qr-mini" id="invQrMount"></div>
                        <span>Scan to Pay via UPI</span>
                    </div>
                    <div class="inv-paper-totals" id="invPaperTotals"></div>
                </div>

                <div class="inv-paper-notes" id="invPaperNotes"></div>
            </div>

            <div class="qr-download-grid">
                <button type="button" id="invDownloadPdfBtn" class="qr-dl-btn primary">
                    <i class="fas fa-file-pdf" aria-hidden="true"></i>
                    <span>Download Print-Ready PDF</span>
                </button>
            </div>

            <div class="qr-toast" id="invToast" role="status" aria-live="polite"></div>
        </div>
    </aside>
</div>
