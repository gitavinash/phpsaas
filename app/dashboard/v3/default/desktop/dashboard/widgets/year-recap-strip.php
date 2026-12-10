<?php
/**
 * V3 Universal Dashboard Year Recap ("Web Story") Strip
 * Component: app/dashboard/v3/default/desktop/dashboard/widgets/year-recap-strip.php
 */
$yrCurrentYear = (int) date('Y');
?>
<section class="yr-strip-card is-collapsed" id="yrDashboardStrip" data-yr-year="<?php echo $yrCurrentYear; ?>" aria-label="<?php echo $yrCurrentYear; ?> business recap">
    <div class="yr-strip-top">
        <div class="yr-strip-brand">
            <button type="button" class="yr-story-avatar-ring" data-yr-open data-yr-slide="0" aria-label="Open <?php echo $yrCurrentYear; ?> business recap story">
                <span class="yr-story-avatar-inner" aria-hidden="true">✨</span>
            </button>
            <div class="yr-strip-titles">
                <h3 class="yr-strip-title" id="yrStripTitle"><?php echo $yrCurrentYear; ?> Business Recap</h3>
                <p class="yr-strip-sub" id="yrStripSubtitle">Loading your <?php echo $yrCurrentYear; ?> performance recap...</p>
            </div>
        </div>

        <div class="yr-strip-actions">
            <div class="yr-strip-highlights" id="yrStripHighlights">
                <div class="yr-highlight-chip">
                    <span class="yr-highlight-chip-label">Activity</span>
                    <strong class="yr-highlight-chip-val">--</strong>
                </div>
            </div>

            <button type="button" class="yr-play-story-btn" data-yr-open data-yr-slide="0">
                <svg class="yr-svg-icon" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M8 5.14v14l11-7-11-7z"/>
                </svg>
                <span>Watch <?php echo $yrCurrentYear; ?> Story</span>
            </button>

            <button type="button" class="yr-strip-toggle-btn" data-yr-toggle-strip aria-label="Expand year recap banner">
                <svg class="yr-svg-icon yr-toggle-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <polyline points="18 15 12 9 6 15"/>
                </svg>
            </button>
        </div>
    </div>

    <div class="yr-strip-chapters">
        <div class="yr-chapter-rings" id="yrChapterRings" aria-label="Story chapters">
            <button type="button" class="yr-ring-item" data-yr-open data-yr-slide="0" aria-label="Jump to Overview">
                <span class="yr-ring-circle"><span class="yr-ring-core" aria-hidden="true">✨</span></span>
                <span class="yr-ring-label">Overview</span>
            </button>
            <button type="button" class="yr-ring-item" data-yr-open data-yr-slide="1" aria-label="Jump to Saved">
                <span class="yr-ring-circle"><span class="yr-ring-core" aria-hidden="true">💰</span></span>
                <span class="yr-ring-label">Saved</span>
            </button>
            <button type="button" class="yr-ring-item" data-yr-open data-yr-slide="2" aria-label="Jump to Growth">
                <span class="yr-ring-circle"><span class="yr-ring-core" aria-hidden="true">🚀</span></span>
                <span class="yr-ring-label">Growth</span>
            </button>
            <button type="button" class="yr-ring-item" data-yr-open data-yr-slide="3" aria-label="Jump to Peak Month">
                <span class="yr-ring-circle"><span class="yr-ring-core" aria-hidden="true">🔥</span></span>
                <span class="yr-ring-label">Peak Month</span>
            </button>
        </div>
    </div>
</section>
