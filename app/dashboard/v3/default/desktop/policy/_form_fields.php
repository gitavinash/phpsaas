<?php

/**
 * Shared Policy Form Body (Matches Current Add New Event UI Architecture)
 * Path: /app/dashboard/v3/default/desktop/policy/_form_fields.php
 */

$domainOrigin = defined('SITE_DOMAIN')
    ? SITE_DOMAIN
    : ($_SERVER['HTTP_HOST'] ?? 'localhost');
?>

<input type="hidden" name="id" id="policyFieldId" value="">
<input type="hidden" name="remove_feature_img" id="policyFieldRemoveImg" value="0">
<input type="hidden" name="remove_fb_img" id="policyFieldRemoveFbImg" value="0">
<input type="hidden" name="remove_tw_img" id="policyFieldRemoveTwImg" value="0">
<input type="hidden" name="status" id="policyFieldStatus" value="1">

<div class="ev-cms-layout">
    <!-- LEFT MAIN COLUMN: TITLE, PERMALINK, EDITOR & DIGITAL MARKETING -->
    <div class="ev-cms-left">

        <!-- Title & Permalink Card -->
        <div class="ev-cms-card">
            <div class="ev-field">
                <label for="policyFieldTitle">Policy Title <span class="ev-req">*</span></label>
                <input type="text" id="policyFieldTitle" name="title" class="ev-input ev-input-lg" placeholder="Enter policy title here (e.g. Privacy Policy, Terms of Service)" required autocomplete="off">
            </div>

            <div class="ev-permalink-bar" id="policyPermalinkBar">
                <span class="ev-permalink-label"><strong>Permalink:</strong></span>
                <span class="ev-permalink-prefix" id="policyPermalinkPrefix"><?php echo htmlspecialchars($domainOrigin, ENT_QUOTES, 'UTF-8'); ?>/</span>
                <input type="text" id="policyFieldSlug" name="slug" class="ev-permalink-input" placeholder="auto-generated-slug" autocomplete="off">
                <span class="ev-permalink-slash">/</span>
                <a href="#" target="_blank" rel="noopener" class="ev-act-btn ev-hidden" id="policyPermalinkLiveBtn" title="Preview live policy page">
                    <i class="fi fi-rr-arrow-up-right-from-square"></i>
                </a>
            </div>
        </div>

        <!-- Full Description (Rich Text Editor via v3-editor.js) -->
        <div class="ev-cms-card">
            <div class="ev-cms-card-header">
                <h3><i class="fi fi-rr-edit"></i> Full Description</h3>
                <span class="ev-cms-hint">Write legal clauses, compliance notices, tables, and policy sections</span>
            </div>
            <div class="ev-field ev-rte-host">
                <textarea id="policyFieldDesc" name="description" class="ev-input" rows="8" placeholder="Write the full legal policy or terms content..."></textarea>
            </div>
        </div>

        <!-- Advance Options for Digital Marketing (SEO + Facebook + Twitter + Common Share) -->
        <div class="ev-cms-card">
            <div class="ev-cms-card-header">
                <h3><i class="fi fi-rr-megaphone"></i> Advance Options for Digital Marketing</h3>
                <span class="ev-cms-hint">Search engine snippet, Open Graph cards &amp; one-click sharing</span>
            </div>

            <ul class="ev-cms-tabs" id="policyMarketingTabs" role="tablist">
                <li class="active" data-tab-target="policyTabSeo"><button type="button"><i class="fi fi-rr-search"></i> Search Engine Optimization</button></li>
                <li data-tab-target="policyTabFb"><button type="button"><i class="fi fi-brands-facebook"></i> Facebook</button></li>
                <li data-tab-target="policyTabTw"><button type="button"><i class="fi fi-brands-twitter-alt"></i> Twitter</button></li>
                <li data-tab-target="policyTabShare"><button type="button"><i class="fi fi-rr-share"></i> Common Share</button></li>
            </ul>

            <!-- Tab 1: SEO -->
            <div class="ev-tab-panel" id="policyTabSeo">
                <div class="ev-field-row">
                    <div class="ev-field">
                        <label for="policyFieldMetaTitle">Meta Title <span class="ev-cms-hint">(Defaults to Title)</span></label>
                        <input type="text" id="policyFieldMetaTitle" name="meta_title" class="ev-input" placeholder="Defaults to policy title">
                    </div>
                    <div class="ev-field">
                        <label for="policyFieldMetaCanonical">Canonical URL</label>
                        <input type="text" id="policyFieldMetaCanonical" name="meta_canonical" class="ev-input" placeholder="https://example.com/privacy-policy/">
                    </div>
                </div>
                <div class="ev-field-row">
                    <div class="ev-field">
                        <label for="policyFieldMetaKey">Meta Keywords</label>
                        <input type="text" id="policyFieldMetaKey" name="meta_keywords" class="ev-input" placeholder="privacy policy, terms, compliance">
                    </div>
                    <div class="ev-field">
                        <label for="policyFieldMetaRobots">Robots Tag</label>
                        <select id="policyFieldMetaRobots" name="meta_robots" class="ev-input">
                            <option value="index, follow">index, follow</option>
                            <option value="noindex, follow">noindex, follow</option>
                            <option value="index, nofollow">index, nofollow</option>
                            <option value="noindex, nofollow">noindex, nofollow</option>
                        </select>
                    </div>
                </div>
                <div class="ev-field">
                    <label for="policyFieldMetaDesc">Meta Description</label>
                    <textarea id="policyFieldMetaDesc" name="meta_description" class="ev-input ev-textarea-sm" rows="3" placeholder="Concise legal policy summary for search engines (150-160 chars)"></textarea>
                </div>
            </div>

            <!-- Tab 2: Facebook -->
            <div class="ev-tab-panel ev-hidden" id="policyTabFb">
                <div class="ev-media-box">
                    <div class="ev-media-preview ev-hidden" id="policyFbPreviewWrap">
                        <img src="" alt="Facebook share preview" id="policyFbPreviewImg">
                        <button type="button" class="ev-btn ev-btn-danger-sm" id="policyFbRemoveBtn">Remove Facebook Feature Image</button>
                    </div>
                    <label class="ev-upload-box" id="policyFbUploadBox" for="policyFieldFbImage">
                        <i class="fi fi-rr-cloud-upload"></i>
                        <span>Set Facebook Feature Image</span>
                        <small>Recommended: 1200x630px (.png, .jpg, .webp)</small>
                        <input type="file" id="policyFieldFbImage" name="fb_image" class="ev-file-hidden" accept="image/png,image/jpeg,image/webp,image/gif">
                    </label>
                </div>
                <div class="ev-field">
                    <label for="policyFieldFbTitle">Facebook Title <span class="ev-cms-hint">(Defaults to Title)</span></label>
                    <input type="text" id="policyFieldFbTitle" name="fb_title" class="ev-input" placeholder="Defaults to policy title">
                </div>
                <div class="ev-field">
                    <label for="policyFieldFbDesc">Facebook Description</label>
                    <textarea id="policyFieldFbDesc" name="fb_desc" class="ev-input ev-textarea-sm" rows="2" placeholder="Summary shown when this policy page is shared on Facebook..."></textarea>
                </div>
            </div>

            <!-- Tab 3: Twitter -->
            <div class="ev-tab-panel ev-hidden" id="policyTabTw">
                <div class="ev-media-box">
                    <div class="ev-media-preview ev-hidden" id="policyTwPreviewWrap">
                        <img src="" alt="Twitter share preview" id="policyTwPreviewImg">
                        <button type="button" class="ev-btn ev-btn-danger-sm" id="policyTwRemoveBtn">Remove Twitter Feature Image</button>
                    </div>
                    <label class="ev-upload-box" id="policyTwUploadBox" for="policyFieldTwImage">
                        <i class="fi fi-rr-cloud-upload"></i>
                        <span>Set Twitter Feature Image</span>
                        <small>Recommended: 1200x600px (.png, .jpg, .webp)</small>
                        <input type="file" id="policyFieldTwImage" name="tw_image" class="ev-file-hidden" accept="image/png,image/jpeg,image/webp,image/gif">
                    </label>
                </div>
                <div class="ev-field">
                    <label for="policyFieldTwTitle">Twitter Title <span class="ev-cms-hint">(Defaults to Title)</span></label>
                    <input type="text" id="policyFieldTwTitle" name="tw_title" class="ev-input" placeholder="Defaults to policy title">
                </div>
                <div class="ev-field">
                    <label for="policyFieldTwDesc">Twitter Description</label>
                    <textarea id="policyFieldTwDesc" name="tw_desc" class="ev-input ev-textarea-sm" rows="2" placeholder="Short summary for X / Twitter cards..."></textarea>
                </div>
            </div>

            <!-- Tab 4: Common Share -->
            <div class="ev-tab-panel ev-hidden" id="policyTabShare" data-site-origin="<?php echo htmlspecialchars((defined('SITE_URL') ? rtrim(SITE_URL, '/') : ('http://' . $domainOrigin)), ENT_QUOTES, 'UTF-8'); ?>">
                <div class="ev-share-preview-card">
                    <div class="ev-share-preview-media">
                        <img src="" alt="Policy Share Preview" id="policySharePreviewThumb" class="ev-hidden">
                        <div class="ev-share-preview-fallback" id="policySharePreviewThumbFallback">
                            <i class="fi fi-rr-shield-check"></i>
                        </div>
                    </div>
                    <div class="ev-share-preview-body">
                        <div class="ev-share-preview-top">
                            <span class="ev-share-domain"><?php echo htmlspecialchars(strtoupper($domainOrigin), ENT_QUOTES, 'UTF-8'); ?></span>
                            <span class="ev-share-preview-when" id="policySharePreviewStatus">Legal Policy</span>
                        </div>
                        <h4 id="policySharePreviewTitle">Your Policy Title Preview</h4>
                        <p id="policySharePreviewDesc">Review our official terms, guidelines, and policy compliance statement.</p>
                        <div class="ev-share-preview-meta">
                            <span class="ev-share-cta-tag" id="policyShareCtaBadge">Read Policy <i class="fi fi-rr-arrow-small-right"></i></span>
                        </div>
                    </div>
                </div>

                <div class="ev-field">
                    <label for="policyShareUrlInput">Policy Public Link</label>
                    <div class="ev-share-url-row">
                        <input type="text" id="policyShareUrlInput" class="ev-input" readonly value="">
                        <button type="button" class="ev-btn ev-btn-ghost" id="policyShareCopyLinkBtn">
                            <i class="fi fi-rr-copy"></i>
                            <span>Copy Link</span>
                        </button>
                        <a href="#" target="_blank" rel="noopener" class="ev-btn ev-btn-ghost ev-btn-icon-sq ev-hidden" id="policyShareOpenUrlBtn" title="Open Policy Link">
                            <i class="ri-external-link-line"></i>
                        </a>
                    </div>
                </div>

                <div class="ev-field">
                    <label>Call-to-Action (CTA)</label>
                    <div class="ev-cta-pills" id="policyShareCtaChips">
                        <button type="button" class="ev-cta-pill active" data-cta="Read Policy">Read Policy</button>
                        <button type="button" class="ev-cta-pill" data-cta="Review Terms & Guidelines">Review Terms &amp; Guidelines</button>
                        <button type="button" class="ev-cta-pill" data-cta="View Legal Statement">View Legal Statement</button>
                        <button type="button" class="ev-cta-pill" data-cta="Check Compliance Info">Check Compliance Info</button>
                        <button type="button" class="ev-cta-pill ev-cta-pill-custom" id="policyShareCustomCtaToggle" data-cta="__custom__">+ Custom CTA</button>
                    </div>
                    <div class="ev-custom-cta-row ev-hidden" id="policyShareCustomCtaWrap">
                        <input type="text" id="policyShareCustomCtaInput" class="ev-input" maxlength="80" placeholder="Enter your custom CTA text...">
                        <button type="button" class="ev-btn ev-btn-primary" id="policyShareAddCustomCtaBtn">Apply CTA</button>
                    </div>
                </div>

                <div class="ev-field">
                    <div class="ev-field-label-bar">
                        <label for="policyShareMessageText">Share Policy Copy</label>
                        <button type="button" class="ev-link-btn" id="policyShareResetCopyBtn">Reset to Auto Copy</button>
                    </div>
                    <textarea id="policyShareMessageText" class="ev-input ev-textarea-sm" rows="3" placeholder="Customize your share message..."></textarea>
                </div>

                <div class="ev-share-cta-grid">
                    <a href="#" target="_blank" rel="noopener" class="ev-share-cta-btn is-whatsapp" id="policyShareWaBtn">
                        <i class="fi fi-brands-whatsapp"></i>
                        <span>Share via WhatsApp</span>
                    </a>
                    <a href="#" target="_blank" rel="noopener" class="ev-share-cta-btn is-facebook" id="policyShareFbBtn">
                        <i class="fi fi-brands-facebook"></i>
                        <span>Post on Facebook</span>
                    </a>
                    <a href="#" target="_blank" rel="noopener" class="ev-share-cta-btn is-twitter" id="policyShareTwBtn">
                        <i class="fi fi-brands-twitter-alt"></i>
                        <span>Post on X (Twitter)</span>
                    </a>
                    <a href="#" target="_blank" rel="noopener" class="ev-share-cta-btn is-linkedin" id="policyShareLiBtn">
                        <i class="fi fi-brands-linkedin"></i>
                        <span>Share on LinkedIn</span>
                    </a>
                    <a href="#" class="ev-share-cta-btn is-email" id="policyShareEmailBtn">
                        <i class="fi fi-rr-envelope"></i>
                        <span>Send Email Link</span>
                    </a>
                    <button type="button" class="ev-share-cta-btn is-primary" id="policyShareCopyAllBtn">
                        <i class="fi fi-rr-megaphone"></i>
                        <span>Copy Complete Link Note</span>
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
                <button type="submit" class="ev-btn ev-btn-primary ev-btn-block" id="policyPublishSubmitBtn">
                    <i class="fi fi-rr-check"></i>
                    <span id="policyPublishBtnLabel">Publish Policy</span>
                </button>
                <button type="button" class="ev-btn ev-btn-ghost ev-btn-block" id="policySaveDraftBtn">
                    <i class="fi fi-rr-disk"></i>
                    <span>Save as Draft</span>
                </button>
                <a href="#" target="_blank" rel="noopener" class="ev-btn ev-btn-ghost ev-btn-block ev-hidden" id="policyViewLiveLink">
                    <i class="fi fi-rr-eye"></i>
                    <span>View Live Policy</span>
                </a>
            </div>
        </div>

        <!-- Visibility Card -->
        <div class="ev-cms-card">
            <div class="ev-cms-card-header">
                <h3><i class="fi fi-rr-eye"></i> Visibility</h3>
            </div>
            <div class="ev-cat-radio-box" id="policyVisibilityList">
                <label class="ev-cat-radio-item">
                    <input type="radio" name="policy_visibility_choice" value="1" checked>
                    <span>Active &amp; Published</span>
                </label>
                <label class="ev-cat-radio-item">
                    <input type="radio" name="policy_visibility_choice" value="0">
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
                <div class="ev-media-preview ev-hidden" id="policyCoverPreviewWrap">
                    <img src="" alt="Policy Banner Image Preview" id="policyCoverPreviewImg">
                    <button type="button" class="ev-btn ev-btn-danger-sm" id="policyFeatureRemoveBtn">Remove banner image</button>
                </div>
                <label class="ev-upload-box" id="policyCoverUploadBox" for="policyFieldImage">
                    <i class="fi fi-rr-picture"></i>
                    <span>Set Policy Banner</span>
                    <small>Supported formats: .png, .jpg, .jpeg, .webp, .gif</small>
                    <input type="file" id="policyFieldImage" name="featureImage" class="ev-file-hidden" accept="image/png,image/jpeg,image/webp,image/gif">
                </label>
            </div>
        </div>
    </div>
</div>
