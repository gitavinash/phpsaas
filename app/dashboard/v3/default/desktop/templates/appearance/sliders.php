<?php

/**
 * V3 Appearance: Sliders & Banners Builder
 * Path: /app/dashboard/v3/default/desktop/templates/appearance/sliders.php
 * Route: /dashboard/appearance/?type=sliders
 */

$reqSliderId = isset($_GET['sliderId']) ? htmlspecialchars(trim((string) $_GET['sliderId']), ENT_QUOTES, 'UTF-8') : '';
$siteDomain  = defined('SITE_DOMAIN') ? htmlspecialchars((string) SITE_DOMAIN, ENT_QUOTES, 'UTF-8') : '';
?>

<div class="v3-sl-wrapper" id="v3SlidersApp" data-slider-id="<?php echo $reqSliderId; ?>" data-site-domain="<?php echo $siteDomain; ?>">

    <!-- Header -->
    <div class="v3-sl-header-bar">
        <div class="v3-sl-header-left">
            <div class="v3-sl-header-icon">
                <i class="fi fi-rr-images"></i>
            </div>
            <div>
                <h1 id="v3SlPageTitle"><?php echo ($reqSliderId !== '' ? 'Update Slide' : 'Sliders &amp; Banners'); ?></h1>
                <p>Design hero slides, configure CTAs, and preview desktop &amp; mobile layouts live</p>
            </div>
        </div>
        <div class="v3-sl-header-actions">
            <button type="button" id="v3SlNewSlideBtn" class="ev-btn ev-btn-ghost <?php echo ($reqSliderId !== '' ? '' : 'v3-sl-hidden'); ?>">
                <i class="fi fi-rr-add"></i>
                <span>Add New Slide</span>
            </button>
        </div>
    </div>

    <!-- Main 2-Column Builder -->
    <form method="POST" id="v3SliderForm" enctype="multipart/form-data" class="v3-sl-builder-layout" autocomplete="off" novalidate>
        <input type="hidden" name="sliderId" id="v3SlFieldId" value="<?php echo $reqSliderId; ?>">
        <input type="hidden" name="existingFeatureImage" id="v3SlFieldExistingImg" value="">

        <!-- LEFT COLUMN: ACCORDIONS -->
        <div class="v3-sl-form-panel">

            <!-- 1. Slide Content Details (Open by default) -->
            <div class="v3-sl-card is-open" data-sl-accordion>
                <button type="button" class="v3-sl-card-header" aria-expanded="true">
                    <span class="v3-sl-card-title">
                        <i class="fi fi-rr-document-signed v3-sl-card-icon"></i>
                        <span>1. Slide Content Details</span>
                    </span>
                    <i class="fi fi-rr-angle-small-down v3-sl-toggle-icon"></i>
                </button>
                <div class="v3-sl-card-body">
                    <div class="v3-sl-grid-2">
                        <div class="v3-sl-field">
                            <label for="slide_subtitle">Subtitle (Kicker Text)</label>
                            <input type="text" id="slide_subtitle" name="slide_subtitle" class="v3-sl-input" placeholder="e.g. Special Offer">
                        </div>
                        <div class="v3-sl-field">
                            <label for="title">Slide Title</label>
                            <input type="text" id="title" name="title" class="v3-sl-input" placeholder="e.g. Summer Collection">
                        </div>
                    </div>
                    <div class="v3-sl-field">
                        <label for="slide_description">Slide Description</label>
                        <textarea name="description" id="slide_description" rows="4" class="v3-sl-input v3-sl-textarea" placeholder="Introduce the slider feature, products or main campaign themes..."></textarea>
                    </div>
                </div>
            </div>

            <!-- 2. Primary Action Button (CTA 1) -->
            <div class="v3-sl-card" data-sl-accordion>
                <button type="button" class="v3-sl-card-header" aria-expanded="false">
                    <span class="v3-sl-card-title">
                        <i class="fi fi-rr-link v3-sl-card-icon"></i>
                        <span>2. Primary Action Button (CTA 1)</span>
                    </span>
                    <i class="fi fi-rr-angle-small-down v3-sl-toggle-icon"></i>
                </button>
                <div class="v3-sl-card-body">
                    <div class="v3-sl-grid-2">
                        <div class="v3-sl-field">
                            <label for="cta">Button Text</label>
                            <input type="text" id="cta" name="cta" class="v3-sl-input" placeholder="e.g. Book Now">
                        </div>
                        <div class="v3-sl-field">
                            <label for="link">Link URL</label>
                            <input type="text" id="link" name="link" class="v3-sl-input" placeholder="e.g. https://domain.com/events">
                        </div>
                    </div>
                    <div class="v3-sl-grid-3">
                        <div class="v3-sl-field">
                            <label for="cta1_bg_color">Background Color</label>
                            <div class="v3-sl-color-wrap">
                                <input type="color" id="cta1_bg_color" name="cta1_bg_color" value="#F5D154" class="v3-sl-color-input">
                                <span class="v3-sl-color-text">#F5D154</span>
                            </div>
                        </div>
                        <div class="v3-sl-field">
                            <label for="cta1_text_color">Text Color</label>
                            <div class="v3-sl-color-wrap">
                                <input type="color" id="cta1_text_color" name="cta1_text_color" value="#1E293B" class="v3-sl-color-input">
                                <span class="v3-sl-color-text">#1E293B</span>
                            </div>
                        </div>
                        <div class="v3-sl-field">
                            <label for="cta1_style">Button Style</label>
                            <select name="cta1_style" id="cta1_style" class="v3-sl-input v3-sl-select">
                                <option value="solid">Solid Fill</option>
                                <option value="outline">Outline (Border Only)</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 3. Secondary Action Button (CTA 2) -->
            <div class="v3-sl-card" data-sl-accordion>
                <button type="button" class="v3-sl-card-header" aria-expanded="false">
                    <span class="v3-sl-card-title">
                        <i class="fi fi-rr-redo v3-sl-card-icon"></i>
                        <span>3. Secondary Action Button (CTA 2)</span>
                    </span>
                    <i class="fi fi-rr-angle-small-down v3-sl-toggle-icon"></i>
                </button>
                <div class="v3-sl-card-body">
                    <div class="v3-sl-grid-2">
                        <div class="v3-sl-field">
                            <label for="cta2">Button Text</label>
                            <input type="text" id="cta2" name="cta2" class="v3-sl-input" placeholder="e.g. Learn More">
                        </div>
                        <div class="v3-sl-field">
                            <label for="link2">Link URL</label>
                            <input type="text" id="link2" name="link2" class="v3-sl-input" placeholder="e.g. https://...">
                        </div>
                    </div>
                    <div class="v3-sl-grid-3">
                        <div class="v3-sl-field">
                            <label for="cta2_bg_color">Background Color</label>
                            <div class="v3-sl-color-wrap">
                                <input type="color" id="cta2_bg_color" name="cta2_bg_color" value="#ffffff" class="v3-sl-color-input">
                                <span class="v3-sl-color-text">#FFFFFF</span>
                            </div>
                        </div>
                        <div class="v3-sl-field">
                            <label for="cta2_text_color">Text Color</label>
                            <div class="v3-sl-color-wrap">
                                <input type="color" id="cta2_text_color" name="cta2_text_color" value="#1e293b" class="v3-sl-color-input">
                                <span class="v3-sl-color-text">#1E293B</span>
                            </div>
                        </div>
                        <div class="v3-sl-field">
                            <label for="cta2_style">Button Style</label>
                            <select name="cta2_style" id="cta2_style" class="v3-sl-input v3-sl-select">
                                <option value="outline">Outline (Border Only)</option>
                                <option value="solid">Solid Fill</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 4. Layout & Overlay Config -->
            <div class="v3-sl-card" data-sl-accordion>
                <button type="button" class="v3-sl-card-header" aria-expanded="false">
                    <span class="v3-sl-card-title">
                        <i class="fi fi-rr-settings-sliders v3-sl-card-icon"></i>
                        <span>4. Layout &amp; Overlay Config</span>
                    </span>
                    <i class="fi fi-rr-angle-small-down v3-sl-toggle-icon"></i>
                </button>
                <div class="v3-sl-card-body">
                    <div class="v3-sl-field v3-sl-field-spaced">
                        <span class="v3-sl-field-label">Target Screen Device</span>
                        <div class="v3-sl-device-group">
                            <label class="v3-sl-device-label">
                                <input type="radio" name="device" value="desktop" checked>
                                <span class="v3-sl-device-content">
                                    <i class="fi fi-rr-computer"></i>
                                    <span>Desktop Visibility</span>
                                </span>
                            </label>
                            <label class="v3-sl-device-label">
                                <input type="radio" name="device" value="mobile">
                                <span class="v3-sl-device-content">
                                    <i class="fi fi-rr-mobile-notch"></i>
                                    <span>Mobile Visibility</span>
                                </span>
                            </label>
                        </div>
                    </div>

                    <div class="v3-sl-grid-2">
                        <div class="v3-sl-field">
                            <span class="v3-sl-field-label">Text Alignment</span>
                            <div class="v3-sl-segmented">
                                <label class="v3-sl-seg-btn">
                                    <input type="radio" name="slide_alignment" value="left">
                                    <span class="v3-sl-seg-content"><i class="fi fi-rr-align-left"></i> Left</span>
                                </label>
                                <label class="v3-sl-seg-btn">
                                    <input type="radio" name="slide_alignment" value="center" checked>
                                    <span class="v3-sl-seg-content"><i class="fi fi-rr-align-center"></i> Center</span>
                                </label>
                                <label class="v3-sl-seg-btn">
                                    <input type="radio" name="slide_alignment" value="right">
                                    <span class="v3-sl-seg-content"><i class="fi fi-rr-align-right"></i> Right</span>
                                </label>
                            </div>
                        </div>

                        <div class="v3-sl-field">
                            <span class="v3-sl-field-label">Dark Overlay Mask</span>
                            <div class="v3-sl-segmented">
                                <label class="v3-sl-seg-btn">
                                    <input type="radio" name="slide_overlay" value="1" checked>
                                    <span class="v3-sl-seg-content">On</span>
                                </label>
                                <label class="v3-sl-seg-btn">
                                    <input type="radio" name="slide_overlay" value="0">
                                    <span class="v3-sl-seg-content">Off</span>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Submit Bar -->
            <div class="v3-sl-submit-wrap">
                <button type="submit" id="v3SlSubmitBtn" class="ev-btn ev-btn-primary ev-btn-block v3-sl-submit-btn">
                    <i class="fi fi-rr-check"></i>
                    <span id="v3SlSubmitLabel"><?php echo ($reqSliderId !== '' ? 'Update Slide Settings' : 'Publish New Slide'); ?></span>
                </button>
            </div>
        </div>

        <!-- RIGHT COLUMN: LIVE BUILDER PREVIEW & IMAGE UPLOADER -->
        <div class="v3-sl-preview-panel">
            <div class="v3-sl-preview-head">
                <span class="v3-sl-preview-title">
                    <i class="fi fi-rr-eye"></i> Live Builder Preview
                </span>
                <div class="v3-sl-viewport-toggle" role="group" aria-label="Preview Device">
                    <button type="button" class="v3-sl-view-btn active" data-viewport="desktop">
                        <i class="fi fi-rr-computer"></i>
                        <span>Desktop</span>
                    </button>
                    <button type="button" class="v3-sl-view-btn" data-viewport="mobile">
                        <i class="fi fi-rr-mobile-notch"></i>
                        <span>Mobile</span>
                    </button>
                </div>
            </div>

            <div class="v3-sl-stage">
                <div class="v3-sl-device desktop-mode" id="v3SlSimulatedDevice">
                    <div class="v3-sl-mobile-notch"></div>
                    <div id="liveSliderPreview" class="v3-sl-canvas">
                        <div class="v3-sl-overlay is-active" id="v3SlPreviewOverlay"></div>
                        <div class="v3-sl-preview-content" id="v3SlPreviewContent">
                            <span class="v3-sl-preview-subtitle" id="v3SlPreviewSubtitle"></span>
                            <h2 class="v3-sl-preview-heading" id="v3SlPreviewTitle">Slide Main Title</h2>
                            <p class="v3-sl-preview-desc" id="v3SlPreviewDesc">A beautiful descriptive kicker summary explaining what this slide contains.</p>
                            <div class="v3-sl-preview-actions">
                                <a href="#cta1" class="v3-sl-preview-cta is-hidden" id="v3SlPreviewCta1"></a>
                                <a href="#cta2" class="v3-sl-preview-cta is-hidden" id="v3SlPreviewCta2"></a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Slide Background Image Uploader -->
            <div class="v3-sl-upload-section">
                <h3 class="v3-sl-upload-title">Slide Background Image</h3>

                <label for="featureImage" class="v3-sl-upload-box featureImageUploadBox" id="slUploadBox">
                    <i class="fi fi-rr-cloud-upload"></i>
                    <span class="v3-sl-upload-cta">Upload Background Image</span>
                    <small>Supported: PNG, JPG, JPEG, GIF (Max 500kb)</small>
                    <input type="file" id="featureImage" name="featureImage" accept="image/png,image/jpeg,image/gif" class="v3-sl-file-hidden">
                </label>

                <div class="v3-sl-img-preview featureImagePreviewBox v3-sl-hidden" id="slPreviewBox">
                    <img src="" id="featureImagePath" alt="Slide background preview">
                    <button type="button" id="featureChangeImage" class="ev-btn ev-btn-danger-sm">
                        <i class="fi fi-rr-trash"></i>
                        <span>Remove Image</span>
                    </button>
                </div>
            </div>
        </div>
    </form>

    <!-- Active Slides Library -->
    <div class="v3-sl-library-section">
        <div class="v3-sl-library-head">
            <h2><i class="fi fi-rr-apps-sort"></i> All Slides List</h2>
            <span class="v3-sl-count-badge" id="v3SlCountBadge">Loading...</span>
        </div>
        <div class="v3-sl-cards-grid" id="v3SlCardsGrid">
            <div class="v3-sl-empty-box">
                <i class="fi fi-rr-spinner-alt v3-spin"></i>
                <p>Loading slides...</p>
            </div>
        </div>
    </div>
</div>
