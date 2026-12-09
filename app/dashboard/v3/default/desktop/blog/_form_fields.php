<?php

/**
 * Shared Blog Form Body (Matches Current Add New Event UI Architecture)
 * Path: /app/dashboard/v3/default/desktop/blog/_form_fields.php
 */

$domainOrigin = defined('SITE_DOMAIN')
    ? SITE_DOMAIN
    : ($_SERVER['HTTP_HOST'] ?? 'localhost');
?>

<input type="hidden" name="id" id="blogFieldId" value="">
<input type="hidden" name="existing_image" id="blogFieldExistingImg" value="">
<input type="hidden" name="remove_feature_img" id="blogFieldRemoveImg" value="0">
<input type="hidden" name="remove_fb_img" id="blogFieldRemoveFbImg" value="0">
<input type="hidden" name="remove_tw_img" id="blogFieldRemoveTwImg" value="0">
<input type="hidden" name="tags" id="blogFieldTags" value="">
<input type="hidden" name="status" id="blogFieldStatus" value="1">

<div class="ev-cms-layout">
    <!-- LEFT MAIN COLUMN: TITLE, PERMALINK, EDITOR & DIGITAL MARKETING -->
    <div class="ev-cms-left">

        <!-- Title & Permalink Card -->
        <div class="ev-cms-card">
            <div class="ev-field">
                <label for="blogFieldTitle">Blog Title <span class="ev-req">*</span></label>
                <input type="text" id="blogFieldTitle" name="title" class="ev-input ev-input-lg" placeholder="Enter blog post title..." required autocomplete="off">
            </div>

            <div class="ev-permalink-bar" id="blogPermalinkBar">
                <span class="ev-permalink-label"><strong>Permalink:</strong></span>
                <span class="ev-permalink-prefix" id="blogPermalinkPrefix"><?php echo htmlspecialchars($domainOrigin, ENT_QUOTES, 'UTF-8'); ?>/</span>
                <input type="text" id="blogFieldSlug" name="slug" class="ev-permalink-input" placeholder="auto-generated-slug" autocomplete="off">
                <span class="ev-permalink-slash">/</span>
                <a href="#" target="_blank" rel="noopener" class="ev-act-btn ev-hidden" id="blogPermalinkLiveBtn" title="Preview live article">
                    <i class="fi fi-rr-arrow-up-right-from-square"></i>
                </a>
            </div>
        </div>

        <!-- Full Description (Rich Text Editor via v3-editor.js) -->
        <div class="ev-cms-card">
            <div class="ev-cms-card-header">
                <h3><i class="fi fi-rr-edit"></i> Full Description</h3>
                <span class="ev-cms-hint">Write article body, headings, quotes, images, and embeds</span>
            </div>
            <div class="ev-field ev-rte-host">
                <textarea id="blogFieldDesc" name="description" class="ev-input" rows="8" placeholder="Write the full blog article content..."></textarea>
            </div>
        </div>

        <!-- Advance Options for Digital Marketing (SEO + Facebook + Twitter + Common Share) -->
        <div class="ev-cms-card">
            <div class="ev-cms-card-header">
                <h3><i class="fi fi-rr-megaphone"></i> Advance Options for Digital Marketing</h3>
                <span class="ev-cms-hint">Search engine snippet, Open Graph cards &amp; one-click sharing</span>
            </div>

            <ul class="ev-cms-tabs" id="blogMarketingTabs" role="tablist">
                <li class="active" data-tab-target="blogTabSeo"><button type="button"><i class="fi fi-rr-search"></i> Search Engine Optimization</button></li>
                <li data-tab-target="blogTabFb"><button type="button"><i class="fi fi-brands-facebook"></i> Facebook</button></li>
                <li data-tab-target="blogTabTw"><button type="button"><i class="fi fi-brands-twitter-alt"></i> Twitter</button></li>
                <li data-tab-target="blogTabShare"><button type="button"><i class="fi fi-rr-share"></i> Common Share</button></li>
            </ul>

            <!-- Tab 1: SEO -->
            <div class="ev-tab-panel" id="blogTabSeo">
                <div class="ev-field-row">
                    <div class="ev-field">
                        <label for="blogFieldMetaTitle">Meta Title <span class="ev-cms-hint">(Defaults to Title)</span></label>
                        <input type="text" id="blogFieldMetaTitle" name="meta_title" class="ev-input" placeholder="Defaults to blog title">
                    </div>
                    <div class="ev-field">
                        <label for="blogFieldMetaCanonical">Canonical URL</label>
                        <input type="text" id="blogFieldMetaCanonical" name="meta_canonical" class="ev-input" placeholder="https://example.com/blog-slug/">
                    </div>
                </div>
                <div class="ev-field-row">
                    <div class="ev-field">
                        <label for="blogFieldMetaKey">Meta Keywords</label>
                        <input type="text" id="blogFieldMetaKey" name="meta_key" class="ev-input" placeholder="keyword1, keyword2">
                    </div>
                    <div class="ev-field">
                        <label for="blogFieldMetaRobots">Robots Tag</label>
                        <select id="blogFieldMetaRobots" name="meta_robots" class="ev-input">
                            <option value="index, follow">index, follow</option>
                            <option value="noindex, follow">noindex, follow</option>
                            <option value="index, nofollow">index, nofollow</option>
                            <option value="noindex, nofollow">noindex, nofollow</option>
                        </select>
                    </div>
                </div>
                <div class="ev-field">
                    <label for="blogFieldMetaDesc">Meta Description</label>
                    <textarea id="blogFieldMetaDesc" name="meta_desc" class="ev-input ev-textarea-sm" rows="3" placeholder="Concise summary for search engines (150-160 chars)"></textarea>
                </div>
            </div>

            <!-- Tab 2: Facebook -->
            <div class="ev-tab-panel ev-hidden" id="blogTabFb">
                <div class="ev-media-box">
                    <div class="ev-media-preview ev-hidden" id="blogFbPreviewWrap">
                        <img src="" alt="Facebook share preview" id="blogFbPreviewImg">
                        <button type="button" class="ev-btn ev-btn-danger-sm" id="blogFbRemoveBtn">Remove Facebook Feature Image</button>
                    </div>
                    <label class="ev-upload-box" id="blogFbUploadBox" for="blogFieldFbImage">
                        <i class="fi fi-rr-cloud-upload"></i>
                        <span>Set Facebook Feature Image</span>
                        <small>Recommended: 1200x630px (.png, .jpg, .webp)</small>
                        <input type="file" id="blogFieldFbImage" name="fb_image" class="ev-file-hidden" accept="image/png,image/jpeg,image/webp,image/gif">
                    </label>
                </div>
                <div class="ev-field">
                    <label for="blogFieldFbTitle">Facebook Title <span class="ev-cms-hint">(Defaults to Title)</span></label>
                    <input type="text" id="blogFieldFbTitle" name="fb_title" class="ev-input" placeholder="Defaults to blog title">
                </div>
                <div class="ev-field">
                    <label for="blogFieldFbDesc">Facebook Description</label>
                    <textarea id="blogFieldFbDesc" name="fb_desc" class="ev-input ev-textarea-sm" rows="2" placeholder="Engaging Facebook post description..."></textarea>
                </div>
            </div>

            <!-- Tab 3: Twitter -->
            <div class="ev-tab-panel ev-hidden" id="blogTabTw">
                <div class="ev-media-box">
                    <div class="ev-media-preview ev-hidden" id="blogTwPreviewWrap">
                        <img src="" alt="Twitter share preview" id="blogTwPreviewImg">
                        <button type="button" class="ev-btn ev-btn-danger-sm" id="blogTwRemoveBtn">Remove Twitter Feature Image</button>
                    </div>
                    <label class="ev-upload-box" id="blogTwUploadBox" for="blogFieldTwImage">
                        <i class="fi fi-rr-cloud-upload"></i>
                        <span>Set Twitter Feature Image</span>
                        <small>Recommended: 1200x600px (.png, .jpg, .webp)</small>
                        <input type="file" id="blogFieldTwImage" name="tw_image" class="ev-file-hidden" accept="image/png,image/jpeg,image/webp,image/gif">
                    </label>
                </div>
                <div class="ev-field">
                    <label for="blogFieldTwTitle">Twitter Title <span class="ev-cms-hint">(Defaults to Title)</span></label>
                    <input type="text" id="blogFieldTwTitle" name="tw_title" class="ev-input" placeholder="Defaults to blog title">
                </div>
                <div class="ev-field">
                    <label for="blogFieldTwDesc">Twitter Description</label>
                    <textarea id="blogFieldTwDesc" name="tw_desc" class="ev-input ev-textarea-sm" rows="2" placeholder="Short summary for X / Twitter cards..."></textarea>
                </div>
            </div>

            <!-- Tab 4: Common Share -->
            <div class="ev-tab-panel ev-hidden" id="blogTabShare" data-site-origin="<?php echo htmlspecialchars((defined('SITE_URL') ? rtrim(SITE_URL, '/') : ('http://' . $domainOrigin)), ENT_QUOTES, 'UTF-8'); ?>">
                <div class="ev-share-preview-card">
                    <div class="ev-share-preview-media">
                        <img src="" alt="Blog Share Preview" id="blogSharePreviewThumb" class="ev-hidden">
                        <div class="ev-share-preview-fallback" id="blogSharePreviewThumbFallback">
                            <i class="fi fi-rr-edit"></i>
                        </div>
                    </div>
                    <div class="ev-share-preview-body">
                        <div class="ev-share-preview-top">
                            <span class="ev-share-domain"><?php echo htmlspecialchars(strtoupper($domainOrigin), ENT_QUOTES, 'UTF-8'); ?></span>
                            <span class="ev-share-preview-when" id="blogSharePreviewCat">General</span>
                        </div>
                        <h4 id="blogSharePreviewTitle">Your Blog Title Preview</h4>
                        <p id="blogSharePreviewDesc">Read the full story and highlights on our blog.</p>
                        <div class="ev-share-preview-meta">
                            <span class="ev-share-cta-tag" id="blogShareCtaBadge">Read Full Story <i class="fi fi-rr-arrow-small-right"></i></span>
                        </div>
                    </div>
                </div>

                <div class="ev-field">
                    <label for="blogShareUrlInput">Article Share Link</label>
                    <div class="ev-share-url-row">
                        <input type="text" id="blogShareUrlInput" class="ev-input" readonly value="">
                        <button type="button" class="ev-btn ev-btn-ghost" id="blogShareCopyLinkBtn">
                            <i class="fi fi-rr-copy"></i>
                            <span>Copy Link</span>
                        </button>
                        <a href="#" target="_blank" rel="noopener" class="ev-btn ev-btn-ghost ev-btn-icon-sq ev-hidden" id="blogShareOpenUrlBtn" title="Open Article Link">
                            <i class="ri-external-link-line"></i>
                        </a>
                    </div>
                </div>

                <div class="ev-field">
                    <label>Call-to-Action (CTA)</label>
                    <div class="ev-cta-pills" id="blogShareCtaChips">
                        <button type="button" class="ev-cta-pill active" data-cta="Read Full Story">Read Full Story</button>
                        <button type="button" class="ev-cta-pill" data-cta="Discover More Highlights">Discover More Highlights</button>
                        <button type="button" class="ev-cta-pill" data-cta="Explore This Guide">Explore This Guide</button>
                        <button type="button" class="ev-cta-pill" data-cta="Share Your Thoughts">Share Your Thoughts</button>
                        <button type="button" class="ev-cta-pill ev-cta-pill-custom" id="blogShareCustomCtaToggle" data-cta="__custom__">+ Custom CTA</button>
                    </div>
                    <div class="ev-custom-cta-row ev-hidden" id="blogShareCustomCtaWrap">
                        <input type="text" id="blogShareCustomCtaInput" class="ev-input" maxlength="80" placeholder="Enter your custom CTA text...">
                        <button type="button" class="ev-btn ev-btn-primary" id="blogShareAddCustomCtaBtn">Apply CTA</button>
                    </div>
                </div>

                <div class="ev-field">
                    <div class="ev-field-label-bar">
                        <label for="blogShareMessageText">Share Post Copy</label>
                        <button type="button" class="ev-link-btn" id="blogShareResetCopyBtn">Reset to Auto Copy</button>
                    </div>
                    <textarea id="blogShareMessageText" class="ev-input ev-textarea-sm" rows="3" placeholder="Customize your share post copy..."></textarea>
                </div>

                <div class="ev-share-cta-grid">
                    <a href="#" target="_blank" rel="noopener" class="ev-share-cta-btn is-whatsapp" id="blogShareWaBtn">
                        <i class="fi fi-brands-whatsapp"></i>
                        <span>Share via WhatsApp</span>
                    </a>
                    <a href="#" target="_blank" rel="noopener" class="ev-share-cta-btn is-facebook" id="blogShareFbBtn">
                        <i class="fi fi-brands-facebook"></i>
                        <span>Post on Facebook</span>
                    </a>
                    <a href="#" target="_blank" rel="noopener" class="ev-share-cta-btn is-twitter" id="blogShareTwBtn">
                        <i class="fi fi-brands-twitter-alt"></i>
                        <span>Post on X (Twitter)</span>
                    </a>
                    <a href="#" target="_blank" rel="noopener" class="ev-share-cta-btn is-linkedin" id="blogShareLiBtn">
                        <i class="fi fi-brands-linkedin"></i>
                        <span>Share on LinkedIn</span>
                    </a>
                    <a href="#" class="ev-share-cta-btn is-email" id="blogShareEmailBtn">
                        <i class="fi fi-rr-envelope"></i>
                        <span>Send Email Link</span>
                    </a>
                    <button type="button" class="ev-share-cta-btn is-primary" id="blogShareCopyAllBtn">
                        <i class="fi fi-rr-megaphone"></i>
                        <span>Copy Complete Post</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- RIGHT SIDEBAR: PUBLISH CTA, FEATURED, CATEGORIES, TAGS & FEATURE IMAGE -->
    <div class="ev-cms-right">
        <!-- Publish Action Box (CTA only, matching Events UI) -->
        <div class="ev-cms-card ev-publish-card">
            <div class="ev-publish-actions">
                <button type="submit" class="ev-btn ev-btn-primary ev-btn-block" id="blogPublishSubmitBtn">
                    <i class="fi fi-rr-check"></i>
                    <span id="blogPublishBtnLabel">Publish Post</span>
                </button>
                <button type="button" class="ev-btn ev-btn-ghost ev-btn-block" id="blogSaveDraftBtn">
                    <i class="fi fi-rr-disk"></i>
                    <span>Save as Draft</span>
                </button>
                <a href="#" target="_blank" rel="noopener" class="ev-btn ev-btn-ghost ev-btn-block ev-hidden" id="blogViewLiveLink">
                    <i class="fi fi-rr-eye"></i>
                    <span>View Live Post</span>
                </a>
            </div>
        </div>

        <!-- Featured Card -->
        <div class="ev-cms-card">
            <div class="ev-cms-card-header">
                <h3><i class="fi fi-rr-star"></i> Featured</h3>
            </div>
            <label class="ev-checkbox-label">
                <input type="checkbox" name="is_featured" id="blogFieldFeatured" value="1">
                <span>Mark as featured article</span>
            </label>
        </div>

        <!-- Categories Card -->
        <div class="ev-cms-card">
            <div class="ev-cms-card-header">
                <h3><i class="fi fi-rr-apps"></i> Categories</h3>
                <a href="/dashboard/blog/category/" class="ev-link-more">+ Manage</a>
            </div>
            <div class="ev-cat-radio-box" id="blogCatRadioList">
                <span class="ev-cat-empty">Loading categories...</span>
            </div>
        </div>

        <!-- Tags Card -->
        <div class="ev-cms-card">
            <div class="ev-cms-card-header">
                <h3><i class="fi fi-rr-tags"></i> Tags</h3>
            </div>
            <div class="ev-tags-box" id="blogTagsBox">
                <div class="ev-tag-chips" id="blogTagChipsWrap"></div>
                <input type="text" id="blogTagInput" class="ev-input" placeholder="Type tag and press Enter...">
            </div>
        </div>

        <!-- Feature Image Card -->
        <div class="ev-cms-card">
            <div class="ev-cms-card-header">
                <h3><i class="fi fi-rr-picture"></i> Feature Image</h3>
            </div>
            <div class="ev-media-box">
                <div class="ev-media-preview ev-hidden" id="blogCoverPreviewWrap">
                    <img src="" alt="Blog Feature Image Preview" id="blogCoverPreviewImg">
                    <button type="button" class="ev-btn ev-btn-danger-sm" id="blogFeatureRemoveBtn">Remove feature image</button>
                </div>
                <label class="ev-upload-box" id="blogCoverUploadBox" for="blogFieldImage">
                    <i class="fi fi-rr-picture"></i>
                    <span>Set Feature Image</span>
                    <small>Supported formats: .png, .jpg, .jpeg, .webp, .gif</small>
                    <input type="file" id="blogFieldImage" name="image" class="ev-file-hidden" accept="image/png,image/jpeg,image/webp,image/gif">
                </label>
            </div>
        </div>
    </div>
</div>
