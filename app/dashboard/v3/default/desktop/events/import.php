<?php

/**
 * V3 Parent Sites Events Import Wizard Page
 * Route: /dashboard/events/import/
 * File: app/dashboard/v3/default/desktop/events/import.php
 */
?>
<div class="ev-dash-wrapper" id="evImportApp">
    <!-- Header -->
    <div class="ev-header-bar">
        <div class="ev-header-left">
            <div class="ev-header-icon">
                <i class="fi fi-rr-cloud-download"></i>
            </div>
            <div class="ev-header-titles">
                <h1>Import Parent Site Events</h1>
                <p>Follow the 4-step sync wizard to detect Fresh vs Already Imported events from linked parent sites.</p>
            </div>
        </div>

        <div class="ev-header-actions">
            <a href="/dashboard/events/" class="ev-btn ev-btn-ghost">
                <i class="fi fi-rr-arrow-small-left"></i>
                <span>All Events</span>
            </a>
            <button type="button" id="evImpRefreshBtn" class="ev-btn ev-btn-icon" title="Rescan parent sites">
                <i class="fi fi-rr-refresh"></i>
            </button>
        </div>
    </div>

    <!-- Wizard Progress Stepper -->
    <div class="v3-stepper-container ev-wiz-stepper" id="evImpStepper">
        <button type="button" class="v3-step-item ev-wiz-step-trigger active" data-step="1">
            <span class="v3-step-number">1</span>
            <span class="v3-step-info">
                <span class="v3-step-subtitle">Step 1</span>
                <span class="v3-step-title">Parent Sources</span>
            </span>
        </button>
        <div class="v3-step-divider"></div>
        <button type="button" class="v3-step-item ev-wiz-step-trigger" data-step="2">
            <span class="v3-step-number">2</span>
            <span class="v3-step-info">
                <span class="v3-step-subtitle">Step 2</span>
                <span class="v3-step-title">Review &amp; Select</span>
            </span>
        </button>
        <div class="v3-step-divider"></div>
        <button type="button" class="v3-step-item ev-wiz-step-trigger" data-step="3">
            <span class="v3-step-number">3</span>
            <span class="v3-step-info">
                <span class="v3-step-subtitle">Step 3</span>
                <span class="v3-step-title">Sync Options</span>
            </span>
        </button>
        <div class="v3-step-divider"></div>
        <button type="button" class="v3-step-item ev-wiz-step-trigger" data-step="4">
            <span class="v3-step-number">4</span>
            <span class="v3-step-info">
                <span class="v3-step-subtitle">Step 4</span>
                <span class="v3-step-title">Confirm &amp; Import</span>
            </span>
        </button>
    </div>

    <!-- =========================================================
         STEP 1: Parent Sources & Discovery Summary
         ========================================================= -->
    <div class="ev-wiz-panel is-active" id="evImpStep1" data-step-panel="1">
        <div class="ev-kpi-grid ev-kpi-grid-4">
            <div class="ev-kpi-card is-indigo">
                <div class="ev-kpi-icon"><i class="fi fi-rr-globe"></i></div>
                <div class="ev-kpi-body">
                    <span class="ev-kpi-label">Parent Sites</span>
                    <strong class="ev-kpi-value" id="evImpKpiSites">--</strong>
                    <span class="ev-kpi-sub">Connected sources</span>
                </div>
            </div>
            <div class="ev-kpi-card is-blue">
                <div class="ev-kpi-icon"><i class="fi fi-rr-calendar"></i></div>
                <div class="ev-kpi-body">
                    <span class="ev-kpi-label">Total Parent Events</span>
                    <strong class="ev-kpi-value" id="evImpKpiTotal">--</strong>
                    <span class="ev-kpi-sub">Available across parents</span>
                </div>
            </div>
            <div class="ev-kpi-card is-emerald">
                <div class="ev-kpi-icon"><i class="fi fi-rr-sparkles"></i></div>
                <div class="ev-kpi-body">
                    <span class="ev-kpi-label">Fresh Data</span>
                    <strong class="ev-kpi-value" id="evImpKpiNew">--</strong>
                    <span class="ev-kpi-sub">New events ready to import</span>
                </div>
            </div>
            <div class="ev-kpi-card is-amber">
                <div class="ev-kpi-icon"><i class="fi fi-rr-duplicate"></i></div>
                <div class="ev-kpi-body">
                    <span class="ev-kpi-label">Already Imported</span>
                    <strong class="ev-kpi-value" id="evImpKpiDup">--</strong>
                    <span class="ev-kpi-sub">Duplicates detected locally</span>
                </div>
            </div>
        </div>

        <div class="ev-card ev-wiz-card">
            <div class="ev-card-head">
                <div>
                    <h2>Choose Parent Source Site</h2>
                    <p>Select all linked parent sites or focus on one specific source workspace.</p>
                </div>
            </div>

            <div class="ev-wiz-sources-grid" id="evImpSourcesGrid">
                <div class="ev-empty-cell">Scanning linked parent sites...</div>
            </div>

            <div class="ev-wiz-footer">
                <span class="ev-wiz-foot-hint" id="evImpStep1Hint">Choose a parent source to review events.</span>
                <button type="button" class="ev-btn ev-btn-primary" id="evWizNext1Btn" disabled>
                    <span>Next: Review &amp; Select Events</span>
                    <i class="fi fi-rr-arrow-small-right"></i>
                </button>
            </div>
        </div>
    </div>

    <!-- =========================================================
         STEP 2: Fresh vs Already Imported Selection
         ========================================================= -->
    <div class="ev-wiz-panel" id="evImpStep2" data-step-panel="2">
        <div class="ev-toolbar-card ev-wiz-toolbar">
            <div class="ev-status-tabs" id="evImpFreshTabs">
                <button type="button" class="ev-tab-btn active" data-fresh-filter="all">All <span class="ev-tab-count" id="evImpTabAll">0</span></button>
                <button type="button" class="ev-tab-btn is-fresh-tab" data-fresh-filter="fresh">Fresh / New <span class="ev-tab-count" id="evImpTabFresh">0</span></button>
                <button type="button" class="ev-tab-btn is-dup-tab" data-fresh-filter="duplicate">Already Imported <span class="ev-tab-count" id="evImpTabDup">0</span></button>
            </div>

            <div class="ev-filter-controls">
                <div class="ev-search-wrap">
                    <i class="fi fi-rr-search"></i>
                    <input type="search" id="evImpSearchInput" class="ev-search-input" placeholder="Search event title, category, venue...">
                </div>
                <button type="button" class="ev-btn ev-btn-ghost ev-btn-sm" id="evImpPickFreshBtn">Select Fresh Only</button>
                <button type="button" class="ev-btn ev-btn-ghost ev-btn-sm" id="evImpPickAllBtn">Select All</button>
                <button type="button" class="ev-btn ev-btn-ghost ev-btn-sm" id="evImpClearSelBtn">Clear</button>
            </div>
        </div>

        <div class="ev-card ev-wiz-card">
            <div class="ev-imp-legend-bar">
                <div class="ev-imp-legend-items">
                    <span class="ev-imp-legend-chip is-fresh"><span class="ev-imp-dot"></span> Fresh Data (Will be added cleanly)</span>
                    <span class="ev-imp-legend-chip is-duplicate"><span class="ev-imp-dot"></span> Duplicate (Already exists in your workspace)</span>
                </div>
                <span class="ev-imp-sel-text" id="evImpSelSummary">0 selected</span>
            </div>

            <div class="ev-table-responsive">
                <table class="ev-table">
                    <thead>
                        <tr>
                            <th class="ev-imp-chk-col">
                                <input type="checkbox" id="evImpSelectAll" aria-label="Select visible events">
                            </th>
                            <th>Event &amp; Category</th>
                            <th>Source Site</th>
                            <th>Schedule &amp; Venue</th>
                            <th>Price</th>
                            <th>Sync Match</th>
                        </tr>
                    </thead>
                    <tbody id="evImpTableBody">
                        <tr>
                            <td colspan="6" class="ev-empty-cell">Loading events...</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="ev-wiz-footer">
                <button type="button" class="ev-btn ev-btn-ghost" data-wiz-prev="1">
                    <i class="fi fi-rr-arrow-small-left"></i>
                    <span>Back</span>
                </button>
                <button type="button" class="ev-btn ev-btn-primary" id="evWizNext2Btn" disabled>
                    <span>Next: Sync Options</span>
                    <i class="fi fi-rr-arrow-small-right"></i>
                </button>
            </div>
        </div>
    </div>

    <!-- =========================================================
         STEP 3: Sync Mode & Publish Status Options
         ========================================================= -->
    <div class="ev-wiz-panel" id="evImpStep3" data-step-panel="3">
        <div class="ev-card ev-wiz-card">
            <div class="ev-card-head">
                <div>
                    <h2>Duplicate Handling &amp; Publish Behavior</h2>
                    <p>Control how already-imported duplicates and newly imported event statuses should be handled.</p>
                </div>
            </div>

            <div class="ev-wiz-options-wrap">
                <div class="ev-wiz-opt-group">
                    <h3><i class="fi fi-rr-duplicate"></i> When an Already Imported (Duplicate) Event is Encountered</h3>
                    <div class="ev-wiz-choice-grid">
                        <label class="ev-wiz-choice-card is-selected">
                            <input type="radio" name="ev_imp_mode" value="skip" checked>
                            <div class="ev-wiz-choice-body">
                                <div class="ev-wiz-choice-top">
                                    <strong>Skip Duplicates</strong>
                                    <span class="ev-badge ev-badge-success">Recommended</span>
                                </div>
                                <p>Only Fresh events are inserted. Existing local events stay untouched so your local customizations are preserved.</p>
                            </div>
                        </label>
                        <label class="ev-wiz-choice-card">
                            <input type="radio" name="ev_imp_mode" value="overwrite">
                            <div class="ev-wiz-choice-body">
                                <div class="ev-wiz-choice-top">
                                    <strong>Update / Overwrite Matching Events</strong>
                                    <span class="ev-badge ev-badge-warning">Overwrites Edits</span>
                                </div>
                                <p>Re-syncs selected Already Imported events with the latest description, price, images, schedule, and SEO from parent site.</p>
                            </div>
                        </label>
                    </div>
                </div>

                <div class="ev-wiz-opt-group">
                    <h3><i class="fi fi-rr-check-circle"></i> Initial Publish Status for Imported Events</h3>
                    <div class="ev-wiz-choice-grid ev-wiz-choice-grid-3">
                        <label class="ev-wiz-choice-card is-selected">
                            <input type="radio" name="ev_imp_status" value="keep" checked>
                            <div class="ev-wiz-choice-body">
                                <strong>Keep Parent Status</strong>
                                <p>Use the same Published or Draft status configured on the parent site.</p>
                            </div>
                        </label>
                        <label class="ev-wiz-choice-card">
                            <input type="radio" name="ev_imp_status" value="published">
                            <div class="ev-wiz-choice-body">
                                <strong>Import as Published</strong>
                                <p>Make all imported events immediately visible on your storefront.</p>
                            </div>
                        </label>
                        <label class="ev-wiz-choice-card">
                            <input type="radio" name="ev_imp_status" value="draft">
                            <div class="ev-wiz-choice-body">
                                <strong>Import as Draft</strong>
                                <p>Save imported events privately so you can review them before publishing.</p>
                            </div>
                        </label>
                    </div>
                </div>
            </div>

            <div class="ev-wiz-footer">
                <button type="button" class="ev-btn ev-btn-ghost" data-wiz-prev="2">
                    <i class="fi fi-rr-arrow-small-left"></i>
                    <span>Back</span>
                </button>
                <button type="button" class="ev-btn ev-btn-primary" id="evWizNext3Btn">
                    <span>Next: Review &amp; Import</span>
                    <i class="fi fi-rr-arrow-small-right"></i>
                </button>
            </div>
        </div>
    </div>

    <!-- =========================================================
         STEP 4: Final Review, Execution & Result Summary
         ========================================================= -->
    <div class="ev-wiz-panel" id="evImpStep4" data-step-panel="4">
        <div class="ev-card ev-wiz-card" id="evImpReviewCard">
            <div class="ev-card-head">
                <div>
                    <h2>Confirm Parent Events Import</h2>
                    <p>Verify the summary below before importing into your workspace.</p>
                </div>
            </div>

            <div class="ev-wiz-review-grid">
                <div class="ev-wiz-review-box is-fresh">
                    <span class="ev-wiz-rev-label">Fresh Events to Import</span>
                    <strong class="ev-wiz-rev-val" id="evImpRevFreshCount">0</strong>
                    <span class="ev-wiz-rev-sub">Will be created cleanly with categories, pricing &amp; SEO</span>
                </div>
                <div class="ev-wiz-review-box is-dup">
                    <span class="ev-wiz-rev-label">Selected Duplicates</span>
                    <strong class="ev-wiz-rev-val" id="evImpRevDupCount">0</strong>
                    <span class="ev-wiz-rev-sub" id="evImpRevDupAction">Will be safely skipped</span>
                </div>
                <div class="ev-wiz-review-box">
                    <span class="ev-wiz-rev-label">Target Status &amp; Source</span>
                    <strong class="ev-wiz-rev-val is-text" id="evImpRevSourceText">All Parent Sites</strong>
                    <span class="ev-wiz-rev-sub" id="evImpRevStatusText">Keep Parent Status</span>
                </div>
            </div>

            <div class="ev-wiz-footer">
                <button type="button" class="ev-btn ev-btn-ghost" data-wiz-prev="3" id="evWizBack4Btn">
                    <i class="fi fi-rr-arrow-small-left"></i>
                    <span>Back</span>
                </button>
                <button type="button" class="ev-btn ev-btn-primary" id="evImpExecuteBtn">
                    <i class="fi fi-rr-cloud-download"></i>
                    <span id="evImpExecuteLabel">Start Import Now</span>
                </button>
            </div>
        </div>

        <!-- Result Panel (Shown after import completes) -->
        <div class="ev-card ev-wiz-card ev-hidden" id="evImpResultCard">
            <div class="ev-wiz-result-hero">
                <div class="ev-wiz-result-ico"><i class="fi fi-rr-check-circle"></i></div>
                <h2 id="evImpResultTitle">Parent Events Import Complete</h2>
                <p id="evImpResultMessage">All selected parent events have been synced.</p>
            </div>

            <div class="ev-wiz-review-grid ev-wiz-result-stats">
                <div class="ev-wiz-review-box is-fresh">
                    <span class="ev-wiz-rev-label">Fresh Imported</span>
                    <strong class="ev-wiz-rev-val" id="evImpResImported">0</strong>
                </div>
                <div class="ev-wiz-review-box is-dup">
                    <span class="ev-wiz-rev-label">Updated (Overwritten)</span>
                    <strong class="ev-wiz-rev-val" id="evImpResUpdated">0</strong>
                </div>
                <div class="ev-wiz-review-box">
                    <span class="ev-wiz-rev-label">Skipped Duplicates</span>
                    <strong class="ev-wiz-rev-val" id="evImpResSkipped">0</strong>
                </div>
                <div class="ev-wiz-review-box">
                    <span class="ev-wiz-rev-label">Categories Created</span>
                    <strong class="ev-wiz-rev-val" id="evImpResCats">0</strong>
                </div>
            </div>

            <div class="ev-wiz-footer">
                <button type="button" class="ev-btn ev-btn-ghost" id="evImpRestartBtn">
                    <i class="fi fi-rr-refresh"></i>
                    <span>Run Another Import</span>
                </button>
                <a href="/dashboard/events/" class="ev-btn ev-btn-primary">
                    <i class="fi fi-rr-calendar"></i>
                    <span>View Events Catalog</span>
                </a>
            </div>
        </div>
    </div>
</div>
