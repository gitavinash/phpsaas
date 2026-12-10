<?php
/**
 * V3 Universal Dashboard Year Recap ("Web Story") Strip
 * Component: app/dashboard/v3/default/desktop/dashboard/widgets/year-recap-strip.php
 */
$yrCurrentYear = (int) date('Y');
$yrSiteIconUrl = (defined('SITE_ICON') && trim((string) SITE_ICON) !== '') ? trim((string) SITE_ICON) : '';
?>
<section class="yr-strip-card is-collapsed" id="yrDashboardStrip" data-yr-year="<?php echo $yrCurrentYear; ?>" aria-label="<?php echo $yrCurrentYear; ?> business recap">
    <div class="yr-strip-top">
        <div class="yr-strip-brand">
            <button type="button" class="yr-story-avatar-ring" data-yr-open data-yr-slide="0" aria-label="Open <?php echo $yrCurrentYear; ?> business recap story">
                <span class="yr-story-avatar-inner" aria-hidden="true">
                    <?php if ($yrSiteIconUrl !== '') { ?>
                    <img class="yr-site-icon-img is-circle" id="yrStripAvatarImg" src="<?php echo htmlspecialchars($yrSiteIconUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="">
                    <?php } else { ?>
                    <img class="yr-site-icon-img is-circle yr-is-hidden" id="yrStripAvatarImg" src="" alt="">
                    <?php } ?>
                    <span class="yr-icon-fallback<?php echo $yrSiteIconUrl !== '' ? ' yr-is-hidden' : ''; ?>" id="yrStripAvatarFallback">
                        <svg class="yr-svg-icon" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path d="M12 2l2.1 5.9L20 10l-5.9 2.1L12 18l-2.1-5.9L4 10l5.9-2.1L12 2zm7 12l1.1 2.9L23 18l-2.9 1.1L19 22l-1.1-2.9L15 18l2.9-1.1L19 14z"/>
                        </svg>
                    </span>
                </span>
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
                <span>Watch Story</span>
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
                <span class="yr-ring-circle"><span class="yr-ring-core" aria-hidden="true"><svg class="yr-svg-icon" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2l2.1 5.9L20 10l-5.9 2.1L12 18l-2.1-5.9L4 10l5.9-2.1L12 2z"/></svg></span></span>
                <span class="yr-ring-label">Overview</span>
            </button>
            <button type="button" class="yr-ring-item" data-yr-open data-yr-slide="1" aria-label="Jump to Saved">
                <span class="yr-ring-circle"><span class="yr-ring-core" aria-hidden="true"><svg class="yr-svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><polyline points="12 7 12 12 15 14"/></svg></span></span>
                <span class="yr-ring-label">Saved</span>
            </button>
            <button type="button" class="yr-ring-item" data-yr-open data-yr-slide="2" aria-label="Jump to Growth">
                <span class="yr-ring-circle"><span class="yr-ring-core" aria-hidden="true"><svg class="yr-svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/></svg></span></span>
                <span class="yr-ring-label">Growth</span>
            </button>
            <button type="button" class="yr-ring-item" data-yr-open data-yr-slide="3" aria-label="Jump to Peak Month">
                <span class="yr-ring-circle"><span class="yr-ring-core" aria-hidden="true"><svg class="yr-svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg></span></span>
                <span class="yr-ring-label">Peak Month</span>
            </button>
        </div>
    </div>
</section>
