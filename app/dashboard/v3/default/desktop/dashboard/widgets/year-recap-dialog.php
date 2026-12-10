<?php
/**
 * V3 Universal Web Story Modal Dialog
 * Component: app/dashboard/v3/default/desktop/dashboard/widgets/year-recap-dialog.php
 */
$yrCurrentYear = (int) date('Y');
$yrSiteIconUrl = (defined('SITE_ICON') && trim((string) SITE_ICON) !== '') ? trim((string) SITE_ICON) : '';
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
                        <span class="yr-head-icon" id="yrHeadIconWrap" aria-hidden="true">
                            <?php if ($yrSiteIconUrl !== '') { ?>
                            <img class="yr-site-icon-img" id="yrHeadIconImg" src="<?php echo htmlspecialchars($yrSiteIconUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="">
                            <?php } else { ?>
                            <img class="yr-site-icon-img yr-is-hidden" id="yrHeadIconImg" src="" alt="">
                            <?php } ?>
                            <span class="yr-icon-fallback<?php echo $yrSiteIconUrl !== '' ? ' yr-is-hidden' : ''; ?>" id="yrHeadIconFallback">
                                <svg class="yr-svg-icon" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                    <path d="M12 2l2.1 5.9L20 10l-5.9 2.1L12 18l-2.1-5.9L4 10l5.9-2.1L12 2z"/>
                                </svg>
                            </span>
                        </span>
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
                        <button type="button" class="yr-ctrl-btn" data-yr-open-share aria-label="Share story" title="Share this card or full story">
                            <svg class="yr-svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="18" cy="5" r="3"/>
                                <circle cx="6" cy="12" r="3"/>
                                <circle cx="18" cy="19" r="3"/>
                                <line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/>
                                <line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/>
                            </svg>
                        </button>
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
                <div class="yr-footer-right">
                    <button type="button" class="yr-footer-share-btn" data-yr-open-share aria-label="Share current card">
                        <svg class="yr-svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="18" cy="5" r="3"/>
                            <circle cx="6" cy="12" r="3"/>
                            <circle cx="18" cy="19" r="3"/>
                            <line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/>
                            <line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/>
                        </svg>
                        <span>Share</span>
                    </button>
                    <span class="yr-slide-counter" id="yrSlideCounter">1 / 1</span>
                </div>
            </div>

            <div class="yr-story-toast" id="yrStoryToast" role="status" aria-live="polite" hidden></div>

            <section class="yr-share-sheet" id="yrShareSheet" aria-label="Share story and card" aria-hidden="true">
                <div class="yr-share-backdrop" data-yr-close-share></div>
                <div class="yr-share-panel">
                    <div class="yr-share-head">
                        <div>
                            <h3 class="yr-share-title" id="yrShareTitle">Share</h3>
                            <p class="yr-share-sub" id="yrShareSub">Share on social media or save image</p>
                        </div>
                        <button type="button" class="yr-ctrl-btn" data-yr-close-share aria-label="Close share sheet">
                            <svg class="yr-svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <line x1="18" y1="6" x2="6" y2="18"/>
                                <line x1="6" y1="6" x2="18" y2="18"/>
                            </svg>
                        </button>
                    </div>

                    <div class="yr-public-link-row yr-is-hidden" id="yrPublicLinkRow">
                        <a id="yrPublicLinkOpen" class="yr-public-link-anchor" href="#" target="_blank" rel="noopener noreferrer">
                            <svg class="yr-svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/>
                                <path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>
                            </svg>
                            <span id="yrPublicLinkText">Open Public Web Story</span>
                        </a>
                        <button type="button" class="yr-public-copy-btn" data-yr-share-target="copy_link">Copy Link</button>
                    </div>

                    <div class="yr-share-icons-row">
                        <button type="button" class="yr-share-circle-btn is-whatsapp" data-yr-share-target="whatsapp_chat" aria-label="Share on WhatsApp Chat">
                            <span class="yr-share-circle-badge">
                                <svg class="yr-svg-icon" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                    <path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38c1.45.79 3.08 1.21 4.74 1.21 5.46 0 9.91-4.45 9.91-9.91C21.95 6.45 17.5 2 12.04 2zm5.79 14.07c-.24.68-1.41 1.3-1.95 1.38-.52.08-1.18.11-1.91-.12-.44-.14-1.01-.33-1.74-.64-3.06-1.32-5.06-4.42-5.21-4.62-.15-.2-1.24-1.65-1.24-3.15s.79-2.24 1.07-2.55c.28-.3.61-.38.82-.38.2 0 .41 0 .59.01.19.01.44-.07.69.53.26.62.88 2.15.96 2.31.08.16.13.34.03.54-.1.2-.15.33-.31.51-.15.18-.32.4-.46.54-.15.15-.31.31-.13.62.18.3.8 1.32 1.72 2.14 1.18 1.05 2.18 1.38 2.49 1.53.31.15.49.13.67-.08.18-.2.78-.91.99-1.22.21-.31.42-.26.7-.15.29.11 1.82.86 2.13 1.01.31.15.52.23.6.36.08.13.08.75-.16 1.43z"/>
                                </svg>
                            </span>
                            <span class="yr-share-circle-lbl">WhatsApp</span>
                        </button>
                        <button type="button" class="yr-share-circle-btn is-wa-status" data-yr-share-target="whatsapp_status" aria-label="Share on WhatsApp Status">
                            <span class="yr-share-circle-badge">
                                <svg class="yr-svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <circle cx="12" cy="12" r="9" stroke-dasharray="4 3"/>
                                    <path d="M9 12l2 2 4-4"/>
                                </svg>
                            </span>
                            <span class="yr-share-circle-lbl">WA Status</span>
                        </button>
                        <button type="button" class="yr-share-circle-btn is-instagram" data-yr-share-target="instagram" aria-label="Share on Instagram">
                            <span class="yr-share-circle-badge">
                                <svg class="yr-svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <rect x="2" y="2" width="20" height="20" rx="5" ry="5"/>
                                    <path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/>
                                    <line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/>
                                </svg>
                            </span>
                            <span class="yr-share-circle-lbl">Instagram</span>
                        </button>
                        <button type="button" class="yr-share-circle-btn is-linkedin" data-yr-share-target="linkedin" aria-label="Share on LinkedIn">
                            <span class="yr-share-circle-badge">
                                <svg class="yr-svg-icon" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                    <path d="M19 3a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h14m-.5 15.5v-5.3a3.26 3.26 0 0 0-3.26-3.26c-.85 0-1.84.52-2.28 1.3v-1.11h-2.79v8.37h2.79v-4.93c0-.77.62-1.4 1.39-1.4a1.4 1.4 0 0 1 1.4 1.4v4.93h2.75M6.88 8.56a1.68 1.68 0 0 0 1.68-1.68c0-.93-.75-1.69-1.68-1.69a1.69 1.69 0 0 0-1.69 1.69c0 .93.76 1.68 1.69 1.68m1.39 9.94v-8.37H5.5v8.37h2.77z"/>
                                </svg>
                            </span>
                            <span class="yr-share-circle-lbl">LinkedIn</span>
                        </button>
                        <button type="button" class="yr-share-circle-btn is-facebook" data-yr-share-target="facebook" aria-label="Share on Facebook">
                            <span class="yr-share-circle-badge">
                                <svg class="yr-svg-icon" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                    <path d="M12 2.04c-5.5 0-10 4.49-10 10.02 0 5 3.66 9.15 8.44 9.9v-7H7.9v-2.9h2.54V9.85c0-2.51 1.49-3.89 3.78-3.89 1.09 0 2.23.19 2.23.19v2.47h-1.26c-1.24 0-1.63.77-1.63 1.56v1.88h2.78l-.45 2.9h-2.33v7a10 10 0 0 0 8.44-9.9c0-5.53-4.5-10.02-10-10.02z"/>
                                </svg>
                            </span>
                            <span class="yr-share-circle-lbl">Facebook</span>
                        </button>
                        <button type="button" class="yr-share-circle-btn is-x" data-yr-share-target="x" aria-label="Share on X">
                            <span class="yr-share-circle-badge">
                                <svg class="yr-svg-icon" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                    <path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/>
                                </svg>
                            </span>
                            <span class="yr-share-circle-lbl">X</span>
                        </button>
                        <button type="button" class="yr-share-circle-btn is-link" data-yr-share-target="copy_link" aria-label="Copy story link">
                            <span class="yr-share-circle-badge">
                                <svg class="yr-svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/>
                                    <path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>
                                </svg>
                            </span>
                            <span class="yr-share-circle-lbl">Copy Link</span>
                        </button>
                    </div>

                    <div class="yr-share-utility-row">
                        <button type="button" class="yr-action-primary" data-yr-share-target="download">
                            <svg class="yr-svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                                <polyline points="7 10 12 15 17 10"/>
                                <line x1="12" y1="15" x2="12" y2="3"/>
                            </svg>
                            <span>Save Image</span>
                        </button>
                        <button type="button" class="yr-action-secondary" data-yr-share-target="download_entire">
                            <svg class="yr-svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="3" y="3" width="7" height="7" rx="1"/>
                                <rect x="14" y="3" width="7" height="7" rx="1"/>
                                <rect x="3" y="14" width="7" height="7" rx="1"/>
                                <rect x="14" y="14" width="7" height="7" rx="1"/>
                            </svg>
                            <span>Download Entire View</span>
                        </button>
                    </div>
                </div>
            </section>
        </div>

        <button type="button" class="yr-desktop-nav-btn" id="yrDesktopNextBtn" data-yr-next aria-label="Next story slide">
            <svg class="yr-svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <polyline points="9 18 15 12 9 6"/>
            </svg>
        </button>
    </div>
</dialog>
