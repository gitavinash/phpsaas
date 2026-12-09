<?php

/**
 * Shared Page Form Body (Matches Current Add New Event UI Architecture)
 * Path: /app/dashboard/v3/default/desktop/templates/page/_form_fields.php
 */

$domainOrigin = defined('SITE_DOMAIN')
    ? SITE_DOMAIN
    : ($_SERVER['HTTP_HOST'] ?? 'localhost');
?>

<input type="hidden" name="id" id="pgFieldId" value="">
<input type="hidden" name="remove_feature_img" id="pgFieldRemoveImg" value="0">
<input type="hidden" name="remove_fb_img" id="pgFieldRemoveFbImg" value="0">
<input type="hidden" name="remove_tw_img" id="pgFieldRemoveTwImg" value="0">
<input type="hidden" name="status" id="pgFieldStatus" value="1">

<div class="ev-cms-layout">
    <!-- LEFT MAIN COLUMN: TITLE, PERMALINK, EDITOR & DIGITAL MARKETING -->
    <div class="ev-cms-left">

        <!-- Title & Permalink Card -->
        <div class="ev-cms-card">
            <div class="ev-field">
                <label for="pgFieldTitle">Page Title <span class="ev-req">*</span></label>
                <input type="text" id="pgFieldTitle" name="title" class="ev-input ev-input-lg" placeholder="Enter page title (e.g. About Us, Contact Us, Our Story)..." required autocomplete="off">
            </div>

            <div class="ev-permalink-bar" id="pgPermalinkBar">
                <span class="ev-permalink-label"><strong>Permalink:</strong></span>
                <span class="ev-permalink-prefix" id="pgPermalinkPrefix"><?php echo htmlspecialchars($domainOrigin, ENT_QUOTES, 'UTF-8'); ?>/</span>
                <input type="text" id="pgFieldSlug" name="slug" class="ev-permalink-input" placeholder="auto-generated-slug" autocomplete="off">
                <span class="ev-permalink-slash">/</span>
                <a href="#" target="_blank" rel="noopener" class="ev-act-btn ev-hidden" id="pgPermalinkLiveBtn" title="Preview live page">
                    <i class="fi fi-rr-arrow-up-right-from-square"></i>
                </a>
            </div>
        </div>

        <!-- Full Description (Rich Text Editor via v3-editor.js) -->
        <div class="ev-cms-card">
            <div class="ev-cms-card-header">
                <h3><i class="fi fi-rr-edit"></i> Full Description</h3>
                <span class="ev-cms-hint">Write page copy, sections, headings, images, and embeds</span>
            </div>
            <div class="ev-field ev-rte-host">
                <textarea id="pgFieldDesc" name="description" class="ev-input" rows="8" placeholder="Write the full page content..."></textarea>
            </div>
        </div>

        <!-- Advance Options for Digital Marketing (SEO + Facebook + Twitter + Common Share) -->
        <div class="ev-cms-card">
            <div class="ev-cms-card-header">
                <h3><i class="fi fi-rr-megaphone"></i> Advance Options for Digital Marketing</h3>
                <span class="ev-cms-hint">Search engine snippet, Open Graph cards &amp; one-click sharing</span>
            </div>

            <ul class="ev-cms-tabs" id="pgMarketingTabs" role="tablist">
                <li class="active" data-tab-target="pgTabSeo"><button type="button"><i class="fi fi-rr-search"></i> Search Engine Optimization</button></li>
                <li data-tab-target="pgTabFb"><button type="button"><i class="fi fi-brands-facebook"></i> Facebook</button></li>
                <li data-tab-target="pgTabTw"><button type="button"><i class="fi fi-brands-twitter-alt"></i> Twitter</button></li>
                <li data-tab-target="pgTabShare"><button type="button"><i class="fi fi-rr-share"></i> Common Share</button></li>
            </ul>

            <!-- Tab 1: SEO -->
            <div class="ev-tab-panel" id="pgTabSeo">
                <div class="ev-field-row">
                    <div class="ev-field">
                        <label for="pgFieldMetaTitle">Meta Title <span class="ev-cms-hint">(Defaults to Title)</span></label>
                        <input type="text" id="pgFieldMetaTitle" name="meta_title" class="ev-input" placeholder="Defaults to page title">
                    </div>
                    <div class="ev-field">
                        <label for="pgFieldMetaCanonical">Canonical URL</label>
                        <input type="text" id="pgFieldMetaCanonical" name="meta_canonical" class="ev-input" placeholder="https://example.com/about-us/">
                    </div>
                </div>
                <div class="ev-field-row">
                    <div class="ev-field">
                        <label for="pgFieldMetaKey">Meta Keywords</label>
                        <input type="text" id="pgFieldMetaKey" name="meta_key" class="ev-input" placeholder="keyword1, keyword2">
                    </div>
                    <div class="ev-field">
                        <label for="pgFieldMetaRobots">Robots Tag</label>
                        <select id="pgFieldMetaRobots" name="meta_robots" class="ev-input">
                            <option value="index, follow">index, follow</option>
                            <option value="noindex, follow">noindex, follow</option>
                            <option value="index, nofollow">index, nofollow</option>
                            <option value="noindex, nofollow">noindex, nofollow</option>
                        </select>
                    </div>
                </div>
                <div class="ev-field">
                    <label for="pgFieldMetaDesc">Meta Description</label>
                    <textarea id="pgFieldMetaDesc" name="meta_desc" class="ev-input ev-textarea-sm" rows="3" placeholder="Concise page summary for search engines (150-160 chars)"></textarea>
                </div>
            </div>

            <!-- Tab 2: Facebook -->
            <div class="ev-tab-panel ev-hidden" id="pgTabFb">
                <div class="ev-media-box">
                    <div class="ev-media-preview ev-hidden" id="pgFbPreviewWrap">
                        <img src="" alt="Facebook share preview" id="pgFbPreviewImg">
                        <button type="button" class="ev-btn ev-btn-danger-sm" id="pgFbRemoveBtn">Remove Facebook Feature Image</button>
                    </div>
                    <label class="ev-upload-box" id="pgFbUploadBox" for="pgFieldFbImage">
                        <i class="fi fi-rr-cloud-upload"></i>
                        <span>Set Facebook Feature Image</span>
                        <small>Recommended: 1200x630px (.png, .jpg, .webp)</small>
                        <input type="file" id="pgFieldFbImage" name="fb_image" class="ev-file-hidden" accept="image/png,image/jpeg,image/webp,image/gif">
                    </label>
                </div>
                <div class="ev-field">
                    <label for="pgFieldFbTitle">Facebook Title <span class="ev-cms-hint">(Defaults to Title)</span></label>
                    <input type="text" id="pgFieldFbTitle" name="fb_title" class="ev-input" placeholder="Defaults to page title">
                </div>
                <div class="ev-field">
                    <label for="pgFieldFbDesc">Facebook Description</label>
                    <textarea id="pgFieldFbDesc" name="fb_desc" class="ev-input ev-textarea-sm" rows="2" placeholder="Summary shown when shared on Facebook..."></textarea>
                </div>
            </div>

            <!-- Tab 3: Twitter -->
            <div class="ev-tab-panel ev-hidden" id="pgTabTw">
                <div class="ev-media-box">
                    <div class="ev-media-preview ev-hidden" id="pgTwPreviewWrap">
                        <img src="" alt="Twitter share preview" id="pgTwPreviewImg">
                        <button type="button" class="ev-btn ev-btn-danger-sm" id="pgTwRemoveBtn">Remove Twitter Feature Image</button>
                    </div>
                    <label class="ev-upload-box" id="pgTwUploadBox" for="pgFieldTwImage">
                        <i class="fi fi-rr-cloud-upload"></i>
                        <span>Set Twitter Feature Image</span>
                        <small>Recommended: 1200x600px (.png, .jpg, .webp)</small>
                        <input type="file" id="pgFieldTwImage" name="tw_image" class="ev-file-hidden" accept="image/png,image/jpeg,image/webp,image/gif">
                    </label>
                </div>
                <div class="ev-field">
                    <label for="pgFieldTwTitle">Twitter Title <span class="ev-cms-hint">(Defaults to Title)</span></label>
                    <input type="text" id="pgFieldTwTitle" name="tw_title" class="ev-input" placeholder="Defaults to page title">
                </div>
                <div class="ev-field">
                    <label for="pgFieldTwDesc">Twitter Description</label>
                    <textarea id="pgFieldTwDesc" name="tw_desc" class="ev-input ev-textarea-sm" rows="2" placeholder="Short summary for X / Twitter cards..."></textarea>
                </div>
            </div>

            <!-- Tab 4: Common Share -->
            <div class="ev-tab-panel ev-hidden" id="pgTabShare" data-site-origin="<?php echo htmlspecialchars((defined('SITE_URL') ? rtrim(SITE_URL, '/') : ('http://' . $domainOrigin)), ENT_QUOTES, 'UTF-8'); ?>">
                <div class="ev-share-preview-card">
                    <div class="ev-share-preview-media">
                        <img src="" alt="Page Share Preview" id="pgSharePreviewThumb" class="ev-hidden">
                        <div class="ev-share-preview-fallback" id="pgSharePreviewThumbFallback">
                            <i class="fi fi-rr-document"></i>
                        </div>
                    </div>
                    <div class="ev-share-preview-body">
                        <div class="ev-share-preview-top">
                            <span class="ev-share-domain"><?php echo htmlspecialchars(strtoupper($domainOrigin), ENT_QUOTES, 'UTF-8'); ?></span>
                            <span class="ev-share-preview-when" id="pgSharePreviewStatus">Website Page</span>
                        </div>
                        <h4 id="pgSharePreviewTitle">Your Page Title Preview</h4>
                        <p id="pgSharePreviewDesc">Explore this page on our website for complete information.</p>
                        <div class="ev-share-preview-meta">
                            <span class="ev-share-cta-tag" id="pgShareCtaBadge">Explore Page <i class="fi fi-rr-arrow-small-right"></i></span>
                        </div>
                    </div>
                </div>

                <div class="ev-field">
                    <label for="pgShareUrlInput">Page Public Link</label>
                    <div class="ev-share-url-row">
                        <input type="text" id="pgShareUrlInput" class="ev-input" readonly value="">
                        <button type="button" class="ev-btn ev-btn-ghost" id="pgShareCopyLinkBtn">
                            <i class="fi fi-rr-copy"></i>
                            <span>Copy Link</span>
                        </button>
                        <a href="#" target="_blank" rel="noopener" class="ev-btn ev-btn-ghost ev-btn-icon-sq ev-hidden" id="pgShareOpenUrlBtn" title="Open Page Link">
                            <i class="ri-external-link-line"></i>
                        </a>
                    </div>
                </div>

                <div class="ev-field">
                    <label>Call-to-Action (CTA)</label>
                    <div class="ev-cta-pills" id="pgShareCtaChips">
                        <button type="button" class="ev-cta-pill active" data-cta="Explore Page">Explore Page</button>
                        <button type="button" class="ev-cta-pill" data-cta="Learn More">Learn More</button>
                        <button type="button" class="ev-cta-pill" data-cta="Visit Official Page">Visit Official Page</button>
                        <button type="button" class="ev-cta-pill" data-cta="View Details">View Details</button>
                        <button type="button" class="ev-cta-pill ev-cta-pill-custom" id="pgShareCustomCtaToggle" data-cta="__custom__">+ Custom CTA</button>
                    </div>
                    <div class="ev-custom-cta-row ev-hidden" id="pgShareCustomCtaWrap">
                        <input type="text" id="pgShareCustomCtaInput" class="ev-input" maxlength="80" placeholder="Enter your custom CTA text...">
                        <button type="button" class="ev-btn ev-btn-primary" id="pgShareAddCustomCtaBtn">Apply CTA</button>
                    </div>
                </div>

                <div class="ev-field">
                    <div class="ev-field-label-bar">
                        <label for="pgShareMessageText">Share Page Copy</label>
                        <button type="button" class="ev-link-btn" id="pgShareResetCopyBtn">Reset to Auto Copy</button>
                    </div>
                    <textarea id="pgShareMessageText" class="ev-input ev-textarea-sm" rows="3" placeholder="Customize your share message..."></textarea>
                </div>

                <div class="ev-share-cta-grid">
                    <a href="#" target="_blank" rel="noopener" class="ev-share-cta-btn is-whatsapp" id="pgShareWaBtn">
                        <i class="fi fi-brands-whatsapp"></i>
                        <span>Share via WhatsApp</span>
                    </a>
                    <a href="#" target="_blank" rel="noopener" class="ev-share-cta-btn is-facebook" id="pgShareFbBtn">
                        <i class="fi fi-brands-facebook"></i>
                        <span>Post on Facebook</span>
                    </a>
                    <a href="#" target="_blank" rel="noopener" class="ev-share-cta-btn is-twitter" id="pgShareTwBtn">
                        <i class="fi fi-brands-twitter-alt"></i>
                        <span>Post on X (Twitter)</span>
                    </a>
                    <a href="#" target="_blank" rel="noopener" class="ev-share-cta-btn is-linkedin" id="pgShareLiBtn">
                        <i class="fi fi-brands-linkedin"></i>
                        <span>Share on LinkedIn</span>
                    </a>
                    <a href="#" class="ev-share-cta-btn is-email" id="pgShareEmailBtn">
                        <i class="fi fi-rr-envelope"></i>
                        <span>Send Email Link</span>
                    </a>
                    <button type="button" class="ev-share-cta-btn is-primary" id="pgShareCopyAllBtn">
                        <i class="fi fi-rr-megaphone"></i>
                        <span>Copy Complete Page Note</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- RIGHT SIDEBAR: PUBLISH CTA, VISIBILITY & FEATURE IMAGE -->
    <div class="ev-cms-right">
        <!-- Publish Action Box (CTA only, matching Events UI) -->
        <div class="ev-cms-card ev-publish-card">
            <div class="ev-publish-actions">
                <button type="submit" class="ev-btn ev-btn-primary ev-btn-block" id="pgPublishSubmitBtn">
                    <i class="fi fi-rr-check"></i>
                    <span id="pgPublishBtnLabel">Publish Page</span>
                </button>
                <button type="button" class="ev-btn ev-btn-ghost ev-btn-block" id="pgSaveDraftBtn">
                    <i class="fi fi-rr-disk"></i>
                    <span>Save as Draft</span>
                </button>
                <a href="#" target="_blank" rel="noopener" class="ev-btn ev-btn-ghost ev-btn-block ev-hidden" id="pgViewLiveLink">
                    <i class="fi fi-rr-eye"></i>
                    <span>View Live Page</span>
                </a>
            </div>
        </div>

        <!-- Visibility Card -->
        <div class="ev-cms-card">
            <div class="ev-cms-card-header">
                <h3><i class="fi fi-rr-eye"></i> Visibility</h3>
            </div>
            <div class="ev-cat-radio-box" id="pgVisibilityList">
                <label class="ev-cat-radio-item">
                    <input type="radio" name="pg_visibility_choice" value="1" checked>
                    <span>Active &amp; Published</span>
                </label>
                <label class="ev-cat-radio-item">
                    <input type="radio" name="pg_visibility_choice" value="0">
                    <span>Draft / Hidden</span>
                </label>
            </div>
        </div>

        <!-- Feature Image Card -->
        <div class="ev-cms-card">
            <div class="ev-cms-card-header">
                <h3><i class="fi fi-rr-picture"></i> Feature Image</h3>
            </div>
            <div class="ev-media-box">
                <div class="ev-media-preview ev-hidden" id="pgCoverPreviewWrap">
                    <img src="" alt="Page Feature Image Preview" id="pgCoverPreviewImg">
                    <button type="button" class="ev-btn ev-btn-danger-sm" id="pgFeatureRemoveBtn">Remove feature image</button>
                </div>
                <label class="ev-upload-box" id="pgCoverUploadBox" for="pgFieldImage">
                    <i class="fi fi-rr-picture"></i>
                    <span>Set Feature Image</span>
                    <small>Supported formats: .png, .jpg, .jpeg, .webp, .gif</small>
                    <input type="file" id="pgFieldImage" name="featureImage" class="ev-file-hidden" accept="image/png,image/jpeg,image/webp,image/gif">
                </label>
            </div>
        </div>
    </div>
</div>
