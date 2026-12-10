<?php
/**
 * V3 Universal Web Story Modal Dialog
 * Component: app/dashboard/v3/default/desktop/dashboard/widgets/year-recap-dialog.php
 */
$yrCurrentYear = (int) date('Y');
?>
<dialog id="yrStoryDialog" class="yr-story-dialog" closedby="any" aria-labelledby="yrStoryTitle">
    <div class="yr-story-shell">
        <button type="button" class="yr-desktop-nav-btn" id="yrDesktopPrevBtn" data-yr-prev aria-label="Previous story slide">
            <svg class="yr-svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <polyline points="15 18 9 12 15 6"/>
            </svg>
        </button>

        <div class="yr-story-stage" id="yrStoryStage" data-theme="cosmic">
            <div class="yr-stage-top">
                <div class="yr-progress-track" id="yrProgressTrack" aria-label="Story progress"></div>
                <div class="yr-story-head">
                    <div class="yr-head-meta">
                        <span class="yr-head-icon" aria-hidden="true">✨</span>
                        <div class="yr-head-text">
                            <h1 id="yrStoryTitle" class="yr-story-head-title"><?php echo $yrCurrentYear; ?> Business Recap</h1>
                            <span class="yr-story-head-sub" id="yrStoryHeadSub">Year in Review</span>
                        </div>
                    </div>
                    <div class="yr-head-actions">
                        <select id="yrYearSelect" class="yr-year-select v3-form-select" aria-label="Select recap year">
                            <option value="<?php echo $yrCurrentYear; ?>" selected><?php echo $yrCurrentYear; ?></option>
                            <option value="<?php echo $yrCurrentYear - 1; ?>"><?php echo $yrCurrentYear - 1; ?></option>
                        </select>
                        <button type="button" class="yr-ctrl-btn" data-yr-pause aria-label="Pause story">
                            <svg class="yr-svg-icon" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <rect x="6" y="5" width="4" height="14" rx="1"/>
                                <rect x="14" y="5" width="4" height="14" rx="1"/>
                            </svg>
                        </button>
                        <button type="button" class="yr-ctrl-btn" data-yr-close aria-label="Close year recap story" autofocus>
                            <svg class="yr-svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <line x1="18" y1="6" x2="6" y2="18"/>
                                <line x1="6" y1="6" x2="18" y2="18"/>
                            </svg>
                        </button>
                    </div>
                </div>
            </div>

            <div class="yr-tap-zones">
                <button type="button" class="yr-tap-prev" data-yr-prev aria-label="Previous slide"></button>
                <button type="button" class="yr-tap-next" data-yr-next aria-label="Next slide"></button>
            </div>

            <div class="yr-slide-viewport" id="yrSlideViewport" aria-live="polite">
                <div class="yr-story-loading">
                    <div class="yr-spinner" aria-hidden="true"></div>
                    <p class="yr-slide-subtitle">Preparing your <?php echo $yrCurrentYear; ?> Web Story...</p>
                </div>
            </div>

            <div class="yr-stage-footer">
                <span>Tap sides or use &larr; &rarr; keys</span>
                <span class="yr-slide-counter" id="yrSlideCounter">1 / 1</span>
            </div>
        </div>

        <button type="button" class="yr-desktop-nav-btn" id="yrDesktopNextBtn" data-yr-next aria-label="Next story slide">
            <svg class="yr-svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <polyline points="9 18 15 12 9 6"/>
            </svg>
        </button>
    </div>
</dialog>
