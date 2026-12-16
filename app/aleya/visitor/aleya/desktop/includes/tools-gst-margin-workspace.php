<!-- Dedicated Workspace: GST & Profit Margin Calculator (/tools/gst-margin-calculator/) -->
<div class="qr-studio-grid" id="gstMarginWorkspace">
    <div class="qr-config-column">
        <div class="panel-card qr-section-card">
            <div class="qr-card-head">
                <span class="qr-step-num">1</span>
                <div>
                    <h2>Pricing Mode, Cost &amp; Markup</h2>
                    <p>Switch between forward quoting (Cost + Markup) and reverse margin auditing.</p>
                </div>
            </div>

            <span class="qr-field-label">Calculation Direction</span>
            <div class="qr-submode-row">
                <button type="button" class="qr-sub-pill active" data-gst-dir="forward">
                    Forward (Cost + Markup → Price)
                </button>
                <button type="button" class="qr-sub-pill" data-gst-dir="reverse">
                    Reverse (Selling Price → Profit Margin)
                </button>
            </div>

            <div class="qr-two-col">
                <div>
                    <label class="qr-field-label" for="gstCostInput">Base Cost Price (₹)</label>
                    <input type="number" id="gstCostInput" class="qr-input" min="0" step="10" value="12000" />
                </div>
                <div id="gstMarkupGroup">
                    <label class="qr-field-label" for="gstMarkupInput">Markup (%)</label>
                    <input type="number" id="gstMarkupInput" class="qr-input" min="0" step="0.5" value="25" />
                </div>
                <div id="gstSellingGroup" class="hidden">
                    <label class="qr-field-label" for="gstSellingInput">Quoted Selling Price (₹)</label>
                    <input type="number" id="gstSellingInput" class="qr-input" min="0" step="10" value="15000" />
                </div>
            </div>

            <div class="qr-field-block">
                <label class="qr-field-label" for="gstDiscountInput">Customer Discount (%)</label>
                <input type="number" id="gstDiscountInput" class="qr-input" min="0" max="99" step="0.5" value="0" />
            </div>
        </div>

        <div class="panel-card qr-section-card">
            <div class="qr-card-head">
                <span class="qr-step-num">2</span>
                <div>
                    <h2>GST Slab &amp; Tax Type</h2>
                    <p>Select standard Indian GST slabs or enter a custom rate, with CGST+SGST vs IGST.</p>
                </div>
            </div>

            <span class="qr-field-label">GST Rate (%)</span>
            <div class="qr-submode-row">
                <button type="button" class="qr-sub-pill" data-gst-rate="5">5% (Tour / Transport)</button>
                <button type="button" class="qr-sub-pill" data-gst-rate="12">12% (Hotels)</button>
                <button type="button" class="qr-sub-pill active" data-gst-rate="18">18% (Services / SaaS)</button>
                <button type="button" class="qr-sub-pill" data-gst-rate="28">28%</button>
            </div>

            <div class="qr-three-col">
                <div>
                    <label class="qr-field-label" for="gstRateInput">Custom GST (%)</label>
                    <input type="number" id="gstRateInput" class="qr-input" min="0" max="50" step="0.5" value="18" />
                </div>
                <div>
                    <label class="qr-field-label" for="gstModeSelect">GST Calculation</label>
                    <select id="gstModeSelect" class="qr-select">
                        <option value="exclusive" selected>Exclusive (+ GST on top)</option>
                        <option value="inclusive">Inclusive (GST included)</option>
                    </select>
                </div>
                <div>
                    <label class="qr-field-label" for="gstSupplySelect">Supply Type</label>
                    <select id="gstSupplySelect" class="qr-select">
                        <option value="intra" selected>Intra-State (CGST + SGST)</option>
                        <option value="inter">Inter-State (IGST)</option>
                    </select>
                </div>
            </div>
        </div>
    </div>

    <aside class="qr-preview-column">
        <div class="panel-card qr-preview-sticky">
            <div class="qr-preview-top">
                <span class="qr-live-pill">
                    <span class="qr-live-dot"></span>
                    Pricing &amp; GST Breakdown
                </span>
                <span class="roas-health-pill profitable" id="gstMarginBadge">20.0% Margin</span>
            </div>

            <div class="roas-kpi-grid">
                <div class="roas-kpi-card highlight">
                    <span>Final Client Total (Incl. GST)</span>
                    <strong id="gstFinalTotalOut">₹17,700</strong>
                    <small id="gstModeOut">Exclusive GST @ 18%</small>
                </div>
                <div class="roas-kpi-card">
                    <span>Net Profit (Pre-Tax)</span>
                    <strong id="gstNetProfitOut">₹3,000</strong>
                    <small id="gstEffMarkupOut">Effective Markup: 25.0%</small>
                </div>
            </div>

            <div class="roas-funnel-rows">
                <div class="roas-metric-row">
                    <span>Base Cost Price</span>
                    <strong id="gstCostOut">₹12,000</strong>
                </div>
                <div class="roas-metric-row">
                    <span>Taxable Value (Pre-GST)</span>
                    <strong id="gstTaxableOut">₹15,000</strong>
                </div>
                <div class="roas-metric-row" id="gstSplitRow1">
                    <span id="gstSplitLabel1">CGST (9%)</span>
                    <strong id="gstSplitVal1">₹1,350</strong>
                </div>
                <div class="roas-metric-row" id="gstSplitRow2">
                    <span id="gstSplitLabel2">SGST (9%)</span>
                    <strong id="gstSplitVal2">₹1,350</strong>
                </div>
                <div class="roas-metric-row">
                    <span>Total GST Tax</span>
                    <strong id="gstTotalTaxOut">₹2,700</strong>
                </div>
            </div>

            <div class="qr-download-grid">
                <button type="button" id="gstCopyBreakdownBtn" class="qr-dl-btn primary">
                    <i class="far fa-copy" aria-hidden="true"></i>
                    <span>Copy Quote Breakdown</span>
                </button>
            </div>

            <div class="qr-toast" id="gstToast" role="status" aria-live="polite"></div>
        </div>
    </aside>
</div>
