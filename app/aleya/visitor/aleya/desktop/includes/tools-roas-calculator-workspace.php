<!-- Dedicated Workspace: Campaign ROAS & CPL Calculator (/tools/roas-cpl-calculator/) -->
<div class="qr-studio-grid" id="roasCalculatorWorkspace">
    <div class="qr-config-column">
        <div class="panel-card qr-section-card">
            <div class="qr-card-head">
                <span class="qr-step-num">1</span>
                <div>
                    <h2>Currency &amp; Campaign Benchmarks</h2>
                    <p>Select your reporting currency or load a realistic paid-ad funnel benchmark.</p>
                </div>
            </div>

            <div class="qr-two-col">
                <div>
                    <label class="qr-field-label" for="roasCurrencySelect">Currency</label>
                    <select id="roasCurrencySelect" class="qr-select">
                        <option value="INR" selected>INR (₹) — Indian Rupee</option>
                        <option value="USD">USD ($) — US Dollar</option>
                        <option value="EUR">EUR (€) — Euro</option>
                        <option value="GBP">GBP (£) — British Pound</option>
                        <option value="AED">AED (د.إ) — UAE Dirham</option>
                    </select>
                </div>
                <div>
                    <span class="qr-field-label">Load Benchmark Preset</span>
                    <div class="qr-submode-row">
                        <button type="button" class="qr-sub-pill" data-roas-preset="meta">Meta Lead Ads</button>
                        <button type="button" class="qr-sub-pill" data-roas-preset="google">Google Search</button>
                        <button type="button" class="qr-sub-pill" data-roas-preset="travel">Travel Funnel</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="panel-card qr-section-card">
            <div class="qr-card-head">
                <span class="qr-step-num">2</span>
                <div>
                    <h2>Ad Spend, Leads &amp; Revenue Inputs</h2>
                    <p>Enter your campaign numbers to compute full-funnel efficiency and break-even targets.</p>
                </div>
            </div>

            <div class="qr-two-col">
                <div>
                    <label class="qr-field-label" for="roasSpendInput">Total Ad Spend</label>
                    <input type="number" id="roasSpendInput" class="qr-input" min="0" step="100" value="50000" />
                </div>
                <div>
                    <label class="qr-field-label" for="roasImpressionsInput">Impressions</label>
                    <input type="number" id="roasImpressionsInput" class="qr-input" min="0" step="100"
                        value="120000" />
                </div>
            </div>

            <div class="qr-two-col qr-field-block">
                <div>
                    <label class="qr-field-label" for="roasClicksInput">Link Clicks</label>
                    <input type="number" id="roasClicksInput" class="qr-input" min="0" step="10" value="2400" />
                </div>
                <div>
                    <label class="qr-field-label" for="roasLeadsInput">Leads Generated</label>
                    <input type="number" id="roasLeadsInput" class="qr-input" min="0" step="1" value="280" />
                </div>
            </div>

            <div class="qr-three-col qr-field-block">
                <div>
                    <label class="qr-field-label" for="roasDealsInput">Closed Bookings / Sales</label>
                    <input type="number" id="roasDealsInput" class="qr-input" min="0" step="1" value="18" />
                </div>
                <div>
                    <label class="qr-field-label" for="roasDealValueInput">Avg. Deal Value</label>
                    <input type="number" id="roasDealValueInput" class="qr-input" min="0" step="100" value="18500" />
                </div>
                <div>
                    <label class="qr-field-label" for="roasMarginInput">Gross Margin (%)</label>
                    <input type="number" id="roasMarginInput" class="qr-input" min="1" max="100" step="1" value="30" />
                </div>
            </div>
        </div>
    </div>

    <aside class="qr-preview-column">
        <div class="panel-card qr-preview-sticky">
            <div class="qr-preview-top">
                <span class="qr-live-pill">
                    <span class="qr-live-dot"></span>
                    Live Funnel &amp; ROI Breakdown
                </span>
                <span class="roas-health-pill profitable" id="roasHealthPill">Profitable</span>
            </div>

            <div class="roas-kpi-grid">
                <div class="roas-kpi-card highlight">
                    <span>Return on Ad Spend (ROAS)</span>
                    <strong id="roasValueOut">6.66x</strong>
                    <small id="roasPctOut">666% Gross Return</small>
                </div>
                <div class="roas-kpi-card">
                    <span>Cost Per Lead (CPL)</span>
                    <strong id="cplValueOut">₹179</strong>
                    <small id="maxCplOut">Max Break-Even CPL: ₹357</small>
                </div>
                <div class="roas-kpi-card">
                    <span>Customer Acquisition (CAC)</span>
                    <strong id="cacValueOut">₹2,778</strong>
                    <small id="closeRateOut">Close Rate: 6.4%</small>
                </div>
                <div class="roas-kpi-card">
                    <span>Net Profit (After Margin)</span>
                    <strong id="netProfitOut">₹49,900</strong>
                    <small id="netRoiOut">Net ROI: +99.8%</small>
                </div>
            </div>

            <div class="roas-funnel-rows">
                <div class="roas-metric-row">
                    <span>Gross Revenue</span>
                    <strong id="grossRevOut">₹3,33,000</strong>
                </div>
                <div class="roas-metric-row">
                    <span>CTR / Cost Per Click (CPC)</span>
                    <strong id="ctrCpcOut">2.00% · ₹20.83</strong>
                </div>
                <div class="roas-metric-row">
                    <span>Click-to-Lead Rate</span>
                    <strong id="cvrOut">11.67%</strong>
                </div>
                <div class="roas-metric-row">
                    <span>Break-Even ROAS Target</span>
                    <strong id="breakEvenRoasOut">3.33x</strong>
                </div>
            </div>

            <div class="qr-download-grid">
                <button type="button" id="roasCopyReportBtn" class="qr-dl-btn primary">
                    <i class="far fa-copy" aria-hidden="true"></i>
                    <span>Copy Summary Report</span>
                </button>
            </div>

            <div class="qr-toast" id="roasToast" role="status" aria-live="polite"></div>
        </div>
    </aside>
</div>
