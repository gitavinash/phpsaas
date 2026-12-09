<?php

/**
 * Shared Event CMS Form Fields Partial
 * Reference: app/default/administrator/desktop/templates/event/{add,edit}.php
 * Path: app/dashboard/v3/default/desktop/events/_form_fields.php
 */

$evSiteDomain = defined('SITE_DOMAIN') ? SITE_DOMAIN : ($_SERVER['HTTP_HOST'] ?? 'localhost');
?>
<input type="hidden" name="id" id="evFieldId" value="">
<input type="hidden" name="status" id="evFieldStatus" value="1">
<input type="hidden" name="existing_image" id="evFieldExistingImg" value="">
<input type="hidden" name="remove_image" id="evFieldRemoveImg" value="0">
<input type="hidden" name="existing_fb_image" id="evFieldExistingFbImg" value="">
<input type="hidden" name="remove_fb_image" id="evFieldRemoveFbImg" value="0">
<input type="hidden" name="existing_tw_image" id="evFieldExistingTwImg" value="">
<input type="hidden" name="remove_tw_image" id="evFieldRemoveTwImg" value="0">
<input type="hidden" name="kept_gallery" id="evFieldKeptGallery" value="[]">
<input type="hidden" name="tags" id="evFieldTags" value="">

<div class="ev-cms-layout">
    <!-- LEFT COLUMN: MAIN CONTENT, DETAILS TABS & SEO TABS -->
    <div class="ev-cms-left">
        <!-- Title & Permalink Card -->
        <div class="ev-cms-card">
            <div class="ev-field">
                <label for="evFieldTitle">Event Title <span class="ev-req">*</span></label>
                <input type="text" name="title" id="evFieldTitle" class="ev-input ev-input-lg" placeholder="Enter event or workshop title..." required autocomplete="off">
            </div>

            <div class="ev-permalink-bar">
                <span class="ev-permalink-label"><strong>Permalink:</strong></span>
                <span class="ev-permalink-prefix"><?php echo htmlspecialchars($evSiteDomain, ENT_QUOTES, 'UTF-8'); ?>/events/</span>
                <input type="text" name="slug" id="evFieldSlug" class="ev-permalink-input" placeholder="event-url-slug" autocomplete="off">
                <span class="ev-permalink-slash">/</span>
            </div>
        </div>

        <!-- Full Description (Rich Text Editor via v3-editor.js) -->
        <div class="ev-cms-card">
            <div class="ev-cms-card-header">
                <h3><i class="fi fi-rr-edit"></i> Full Description</h3>
                <span class="ev-cms-hint">Format agenda, highlights, and participant notes</span>
            </div>
            <div class="ev-field ev-rte-host">
                <textarea name="description" id="evFieldDescription" class="ev-input" rows="8"></textarea>
            </div>
        </div>

        <!-- Event Details Section Tabs: General | Inventory | Gallery -->
        <div class="ev-cms-card">
            <div class="ev-cms-card-header">
                <h3><i class="fi fi-rr-info"></i> Event Details</h3>
            </div>
            <ul class="ev-cms-tabs" data-tab-group="details">
                <li class="active" data-tab-target="evTabGeneral"><button type="button"><i class="fi fi-rr-settings-sliders"></i> General</button></li>
                <li data-tab-target="evTabInventory"><button type="button"><i class="fi fi-rr-ticket"></i> Inventory &amp; Tickets</button></li>
                <li data-tab-target="evTabGallery"><button type="button"><i class="fi fi-rr-images"></i> Gallery</button></li>
            </ul>

            <!-- Tab 1: General -->
            <div class="ev-tab-panel" id="evTabGeneral">
                <div class="ev-field">
                    <label for="evFieldHighlight">Event Short Description / Highlights</label>
                    <textarea name="highlight" id="evFieldHighlight" class="ev-input ev-textarea-sm" rows="3" placeholder="Concise highlights displayed on event listing cards..."></textarea>
                </div>
            </div>

            <!-- Tab 2: Inventory -->
            <div class="ev-tab-panel ev-hidden" id="evTabInventory">
                <div class="ev-field-row">
                    <div class="ev-field">
                        <label for="evFieldPrice">Sale Price (₹)</label>
                        <input type="number" step="0.01" min="0" name="price" id="evFieldPrice" class="ev-input" value="0" placeholder="Sale price">
                    </div>
                    <div class="ev-field">
                        <label for="evFieldMrp">Regular Price in ₹ (MRP)</label>
                        <input type="number" step="0.01" min="0" name="mrp" id="evFieldMrp" class="ev-input" value="0" placeholder="Regular price">
                    </div>
                </div>

                <div class="ev-field-row ev-cols-3">
                    <div class="ev-field">
                        <label for="evFieldSku">SKU / Event Code</label>
                        <input type="text" name="sku" id="evFieldSku" class="ev-input" placeholder="SKU">
                    </div>
                    <div class="ev-field">
                        <label for="evFieldCapacity">Total Capacity</label>
                        <input type="number" min="0" name="capacity" id="evFieldCapacity" class="ev-input" value="25" placeholder="Total seats">
                    </div>
                    <div class="ev-field">
                        <label for="evFieldSeatsLeft">Seats Available</label>
                        <input type="number" min="0" name="seats_left" id="evFieldSeatsLeft" class="ev-input" value="25" placeholder="Seats Available">
                    </div>
                </div>

                <div class="ev-field-row">
                    <div class="ev-field">
                        <label for="evFieldTaxStatus">Calculate Tax</label>
                        <select name="tax_status" id="evFieldTaxStatus" class="ev-input">
                            <option value="0">No</option>
                            <option value="1">Yes</option>
                        </select>
                    </div>
                    <div class="ev-field">
                        <label for="evFieldTaxRate">Tax Rate (in %)</label>
                        <input type="number" min="0" max="100" name="tax_rate" id="evFieldTaxRate" class="ev-input" value="0" placeholder="Tax rate (in %)">
                    </div>
                </div>

                <div class="ev-check-stack">
                    <label class="ev-checkbox-label">
                        <input type="checkbox" name="in_stock" id="evFieldInStock" value="1" checked>
                        <span>In Stock (Accept Online Registrations)</span>
                    </label>
                    <label class="ev-checkbox-label">
                        <input type="checkbox" name="backorder" id="evFieldBackorder" value="1">
                        <span>Allow Backorders / Waitlist when seats sell out</span>
                    </label>
                </div>
            </div>

            <!-- Tab 3: Gallery -->
            <div class="ev-tab-panel ev-hidden" id="evTabGallery">
                <div class="ev-upload-zone">
                    <i class="fi fi-rr-images"></i>
                    <div>
                        <strong>Upload Event Gallery Images</strong>
                        <p>Select multiple images (.png, .jpg, .jpeg, .webp) — file upload only</p>
                    </div>
                    <input type="file" name="gallery[]" id="evFieldGalleryInput" class="ev-file-input" accept="image/jpeg,image/png,image/webp,image/gif" multiple>
                </div>
                <div class="ev-gallery-grid" id="evGalleryPreviewGrid"></div>
            </div>
        </div>

        <!-- Advance Options for Digital Marketing: SEO | Facebook | Twitter | Common Share -->
        <div class="ev-cms-card">
            <div class="ev-cms-card-header">
                <h3><i class="fi fi-rr-megaphone"></i> Advance Options for Digital Marketing</h3>
            </div>
            <ul class="ev-cms-tabs" data-tab-group="seo">
                <li class="active" data-tab-target="evTabSeo"><button type="button"><i class="fi fi-rr-search"></i> Search Engine Optimization</button></li>
                <li data-tab-target="evTabFb"><button type="button"><i class="fi fi-brands-facebook"></i> Facebook</button></li>
                <li data-tab-target="evTabTw"><button type="button"><i class="fi fi-brands-twitter-alt"></i> Twitter</button></li>
                <li data-tab-target="evTabShare"><button type="button"><i class="fi fi-rr-share"></i> Common Share</button></li>
            </ul>

            <!-- SEO Tab -->
            <div class="ev-tab-panel" id="evTabSeo">
                <div class="ev-field">
                    <label for="evFieldMetaTitle">Meta Title <span class="ev-cms-hint">(Defaults to Event Title)</span></label>
                    <input type="text" name="meta_title" id="evFieldMetaTitle" class="ev-input" placeholder="Defaults to event title">
                </div>
                <div class="ev-field">
                    <label for="evFieldMetaDesc">Meta Description</label>
                    <textarea name="meta_desc" id="evFieldMetaDesc" class="ev-input ev-textarea-sm" rows="2" placeholder="Meta Description"></textarea>
                </div>
                <div class="ev-field">
                    <label for="evFieldMetaKey">Meta Keywords</label>
                    <textarea name="meta_key" id="evFieldMetaKey" class="ev-input ev-textarea-sm" rows="2" placeholder="Enter keywords separated by comma (,)"></textarea>
                </div>
                <div class="ev-field-row">
                    <div class="ev-field">
                        <label for="evFieldCanonical">Canonical URL</label>
                        <input type="text" name="canonical" id="evFieldCanonical" class="ev-input" placeholder="Canonical URL of the event">
                    </div>
                    <div class="ev-field">
                        <label for="evFieldRobots">Allow Search Engines to Index?</label>
                        <select name="robots" id="evFieldRobots" class="ev-input">
                            <option value="index, follow">Yes (index, follow)</option>
                            <option value="noindex, nofollow">No (noindex, nofollow)</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Facebook Tab -->
            <div class="ev-tab-panel ev-hidden" id="evTabFb">
                <div class="ev-media-box">
                    <div class="ev-media-preview ev-hidden" id="evFbPreviewWrap">
                        <img src="" alt="Facebook Image Preview" id="evFbPreviewImg">
                        <button type="button" class="ev-btn ev-btn-danger-sm" id="evFbRemoveBtn">Remove Facebook Feature Image</button>
                    </div>
                    <label class="ev-upload-box" id="evFbUploadBox" for="evFieldFbImage">
                        <i class="fi fi-rr-cloud-upload"></i>
                        <span>Set Facebook Feature Image</span>
                        <small>Click to browse image file (.png, .jpg, .webp)</small>
                        <input type="file" id="evFieldFbImage" name="fb_image" class="ev-file-hidden" accept="image/jpeg,image/png,image/webp,image/gif">
                    </label>
                </div>
                <div class="ev-field">
                    <label for="evFieldFbTitle">Facebook Title <span class="ev-cms-hint">(Defaults to Event Title)</span></label>
                    <input type="text" name="fb_title" id="evFieldFbTitle" class="ev-input" placeholder="Defaults to event title">
                </div>
                <div class="ev-field">
                    <label for="evFieldFbDesc">Facebook Description</label>
                    <textarea name="fb_desc" id="evFieldFbDesc" class="ev-input ev-textarea-sm" rows="2" placeholder="Facebook OpenGraph description"></textarea>
                </div>
            </div>

            <!-- Twitter Tab -->
            <div class="ev-tab-panel ev-hidden" id="evTabTw">
                <div class="ev-media-box">
                    <div class="ev-media-preview ev-hidden" id="evTwPreviewWrap">
                        <img src="" alt="Twitter Image Preview" id="evTwPreviewImg">
                        <button type="button" class="ev-btn ev-btn-danger-sm" id="evTwRemoveBtn">Remove Twitter Feature Image</button>
                    </div>
                    <label class="ev-upload-box" id="evTwUploadBox" for="evFieldTwImage">
                        <i class="fi fi-rr-cloud-upload"></i>
                        <span>Set Twitter Feature Image</span>
                        <small>Click to browse image file (.png, .jpg, .webp)</small>
                        <input type="file" id="evFieldTwImage" name="tw_image" class="ev-file-hidden" accept="image/jpeg,image/png,image/webp,image/gif">
                    </label>
                </div>
                <div class="ev-field">
                    <label for="evFieldTwTitle">Twitter Title <span class="ev-cms-hint">(Defaults to Event Title)</span></label>
                    <input type="text" name="tw_title" id="evFieldTwTitle" class="ev-input" placeholder="Defaults to event title">
                </div>
                <div class="ev-field">
                    <label for="evFieldTwDesc">Twitter Description</label>
                    <textarea name="tw_desc" id="evFieldTwDesc" class="ev-input ev-textarea-sm" rows="2" placeholder="Twitter Card description"></textarea>
                </div>
            </div>

            <!-- Common Share Tab -->
            <div class="ev-tab-panel ev-hidden" id="evTabShare" data-site-origin="<?php echo htmlspecialchars((defined('SITE_URL') ? rtrim(SITE_URL, '/') : ('http://' . $evSiteDomain)), ENT_QUOTES, 'UTF-8'); ?>">
                <!-- Live Share Card Preview -->
                <div class="ev-share-preview-card">
                    <div class="ev-share-preview-media" id="evSharePreviewMediaBox">
                        <img src="" alt="Event Share Cover" id="evSharePreviewImg" class="ev-hidden">
                        <div class="ev-share-preview-fallback" id="evSharePreviewFallback">
                            <i class="fi fi-rr-calendar"></i>
                        </div>
                    </div>
                    <div class="ev-share-preview-body">
                        <div class="ev-share-preview-top">
                            <span class="ev-share-domain"><?php echo htmlspecialchars($evSiteDomain, ENT_QUOTES, 'UTF-8'); ?></span>
                            <span class="ev-share-preview-when" id="evSharePreviewWhen">Date &amp; Venue TBA</span>
                        </div>
                        <h4 id="evSharePreviewTitle">Your Event Title</h4>
                        <p id="evSharePreviewDesc">Event highlights and invitation summary will appear here when shared.</p>
                        <div class="ev-share-preview-meta">
                            <span class="ev-share-cta-tag" id="evSharePreviewCta">Reserve Your Spot <i class="fi fi-rr-arrow-small-right"></i></span>
                        </div>
                    </div>
                </div>

                <!-- Event Link Copy Bar -->
                <div class="ev-field">
                    <label for="evShareUrlInput">Event Invitation Link</label>
                    <div class="ev-share-url-row">
                        <input type="text" id="evShareUrlInput" class="ev-input" readonly value="">
                        <button type="button" id="evShareCopyLinkBtn" class="ev-btn ev-btn-ghost">
                            <i class="fi fi-rr-copy"></i>
                            <span>Copy Link</span>
                        </button>
                        <a href="#" target="_blank" rel="noopener" id="evShareOpenLinkBtn" class="ev-btn ev-btn-ghost ev-btn-icon-sq" title="Open Invite Link">
                            <i class="ri-external-link-line"></i>
                        </a>
                    </div>
                </div>

                <!-- High-Converting CTA Selector + Custom CTA -->
                <div class="ev-field">
                    <label>Call-to-Action (CTA)</label>
                    <div class="ev-cta-pills" id="evShareCtaPills">
                        <button type="button" class="ev-cta-pill active" data-cta="Reserve Your Spot">Reserve Your Spot</button>
                        <button type="button" class="ev-cta-pill" data-cta="Book Your Seat Now">Book Your Seat Now</button>
                        <button type="button" class="ev-cta-pill" data-cta="Claim Early Bird Pass">Claim Early Bird Pass</button>
                        <button type="button" class="ev-cta-pill" data-cta="Join This Workshop">Join This Workshop</button>
                        <button type="button" class="ev-cta-pill" data-cta="Register — Limited Seats">Register — Limited Seats</button>
                        <button type="button" class="ev-cta-pill ev-cta-pill-custom" id="evShareCustomCtaToggle" data-cta="__custom__">+ Custom CTA</button>
                    </div>
                    <div class="ev-custom-cta-row ev-hidden" id="evShareCustomCtaWrap">
                        <input type="text" id="evShareCustomCtaInput" class="ev-input" maxlength="60" placeholder="Enter your custom CTA (e.g. Grab Free Pass, RSVP Before Friday)...">
                        <button type="button" id="evShareAddCustomCtaBtn" class="ev-btn ev-btn-primary">Apply CTA</button>
                    </div>
                </div>

                <!-- Invitation Message Copy -->
                <div class="ev-field">
                    <div class="ev-field-label-bar">
                        <label for="evShareMessageInput">Share Invitation Copy</label>
                        <button type="button" id="evShareResetCopyBtn" class="ev-link-btn">Reset to Auto Copy</button>
                    </div>
                    <textarea id="evShareMessageInput" class="ev-input ev-textarea-sm" rows="3" placeholder="Customize your invitation message..."></textarea>
                </div>

                <!-- Multi-Channel Share CTA Buttons -->
                <div class="ev-share-cta-grid">
                    <button type="button" id="evShareWhatsappBtn" class="ev-share-cta-btn is-whatsapp">
                        <i class="fi fi-brands-whatsapp"></i>
                        <span>Invite via WhatsApp</span>
                    </button>
                    <button type="button" id="evShareFacebookBtn" class="ev-share-cta-btn is-facebook">
                        <i class="fi fi-brands-facebook"></i>
                        <span>Post on Facebook</span>
                    </button>
                    <button type="button" id="evShareTwitterBtn" class="ev-share-cta-btn is-twitter">
                        <i class="fi fi-brands-twitter-alt"></i>
                        <span>Post on X (Twitter)</span>
                    </button>
                    <button type="button" id="evShareLinkedinBtn" class="ev-share-cta-btn is-linkedin">
                        <i class="fi fi-brands-linkedin"></i>
                        <span>Share on LinkedIn</span>
                    </button>
                    <button type="button" id="evShareEmailBtn" class="ev-share-cta-btn is-email">
                        <i class="fi fi-rr-envelope"></i>
                        <span>Send Email Invite</span>
                    </button>
                    <button type="button" id="evShareCopyInviteBtn" class="ev-share-cta-btn is-primary">
                        <i class="fi fi-rr-megaphone"></i>
                        <span>Copy Complete Invite</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- RIGHT SIDEBAR: PUBLISH, FEATURED, CATEGORIES, TAGS, SCHEDULE & FEATURE IMAGE -->
    <div class="ev-cms-right">
        <!-- Publish Action Box -->
        <div class="ev-cms-card ev-publish-card">
            <div class="ev-publish-actions">
                <button type="submit" class="ev-btn ev-btn-primary ev-btn-block" id="evPublishSubmitBtn">
                    <i class="fi fi-rr-check"></i>
                    <span id="evPublishBtnLabel">Publish Event</span>
                </button>
                <button type="button" class="ev-btn ev-btn-ghost ev-btn-block" id="evSaveDraftBtn">
                    <i class="fi fi-rr-disk"></i>
                    <span>Save as Draft</span>
                </button>
                <a href="#" target="_blank" class="ev-btn ev-btn-ghost ev-btn-block ev-hidden" id="evViewLiveLink">
                    <i class="fi fi-rr-eye"></i>
                    <span>View Live Event</span>
                </a>
            </div>
        </div>

        <!-- Featured Card -->
        <div class="ev-cms-card">
            <div class="ev-cms-card-header">
                <h3><i class="fi fi-rr-star"></i> Featured</h3>
            </div>
            <label class="ev-checkbox-label">
                <input type="checkbox" name="is_featured" id="evFieldFeatured" value="1">
                <span>Mark as feature</span>
            </label>
        </div>

        <!-- Categories Radio List Card -->
        <div class="ev-cms-card">
            <div class="ev-cms-card-header">
                <h3><i class="fi fi-rr-apps"></i> Categories</h3>
                <a href="/dashboard/events/categories/" class="ev-link-more">+ Manage</a>
            </div>
            <div class="ev-cat-radio-box" id="evCategoryRadioList">
                <span class="ev-cat-empty">Loading categories...</span>
            </div>
        </div>

        <!-- Tags Card -->
        <div class="ev-cms-card">
            <div class="ev-cms-card-header">
                <h3><i class="fi fi-rr-tags"></i> Tags</h3>
            </div>
            <div class="ev-tags-box">
                <div class="ev-tag-chips" id="evTagChips"></div>
                <input type="text" id="evTagChipInput" class="ev-input" placeholder="Type tag and press Enter...">
            </div>
        </div>

        <!-- Schedule & Location Card -->
        <div class="ev-cms-card">
            <div class="ev-cms-card-header">
                <h3><i class="fi fi-rr-calendar"></i> Date, Time &amp; Venue</h3>
            </div>
            <div class="ev-side-fields">
                <div class="ev-field">
                    <label for="evFieldDate">Date <span class="ev-req">*</span></label>
                    <div class="ev-picker-wrap">
                        <i class="fi fi-rr-calendar ev-picker-ico" aria-hidden="true"></i>
                        <input type="text" name="start_date" id="evFieldDate" class="ev-input ev-picker-input ev-date-picker-input" placeholder="Select event date" readonly required autocomplete="off">
                    </div>
                </div>
                <div class="ev-field-row">
                    <div class="ev-field">
                        <label for="evFieldStartTime">Start Time</label>
                        <div class="ev-picker-wrap">
                            <i class="fi fi-rr-clock ev-picker-ico" aria-hidden="true"></i>
                            <input type="text" name="start_time" id="evFieldStartTime" class="ev-input ev-picker-input ev-time-picker-input" placeholder="Start time" readonly autocomplete="off">
                            <button type="button" class="ev-picker-clear ev-hidden" data-clear-for="#evFieldStartTime" title="Clear start time">&times;</button>
                        </div>
                    </div>
                    <div class="ev-field">
                        <label for="evFieldEndTime">End Time</label>
                        <div class="ev-picker-wrap">
                            <i class="fi fi-rr-clock ev-picker-ico" aria-hidden="true"></i>
                            <input type="text" name="end_time" id="evFieldEndTime" class="ev-input ev-picker-input ev-time-picker-input" placeholder="End time" readonly autocomplete="off">
                            <button type="button" class="ev-picker-clear ev-hidden" data-clear-for="#evFieldEndTime" title="Clear end time">&times;</button>
                        </div>
                    </div>
                </div>
                <div class="ev-field">
                    <label for="evFieldLocation">Location</label>
                    <input type="text" name="location" id="evFieldLocation" class="ev-input" placeholder="Place name or Studio">
                </div>
                <div class="ev-field">
                    <label for="evFieldMap">Embed Map</label>
                    <textarea name="map_embed" id="evFieldMap" class="ev-input ev-textarea-sm" rows="2" placeholder="Google Maps embed URL or code"></textarea>
                </div>

                <!-- Repeatable / Recurring Schedule -->
                <div class="ev-repeat-box">
                    <label class="ev-checkbox-label">
                        <input type="checkbox" name="is_repeatable" id="evFieldRepeatable" value="1">
                        <span><strong>Repeatable Event</strong> (Daily / Weekly / Monthly)</span>
                    </label>

                    <div class="ev-repeat-options ev-hidden" id="evRepeatOptions">
                        <div class="ev-field">
                            <label for="evFieldRepeatFreq">Repeat Frequency</label>
                            <select name="repeat_frequency" id="evFieldRepeatFreq" class="ev-input">
                                <option value="daily">Daily</option>
                                <option value="weekly" selected>Weekly (Every Week)</option>
                                <option value="biweekly">Bi-Weekly (Every 2 Weeks)</option>
                                <option value="monthly">Monthly (Every Month)</option>
                                <option value="yearly">Yearly (Annually)</option>
                            </select>
                        </div>

                        <div class="ev-field" id="evRepeatWeekdaysWrap">
                            <label>Repeat On Days</label>
                            <div class="ev-weekday-grid">
                                <label class="ev-weekday-pill"><input type="checkbox" name="repeat_days[]" value="0"><span>Sun</span></label>
                                <label class="ev-weekday-pill"><input type="checkbox" name="repeat_days[]" value="1"><span>Mon</span></label>
                                <label class="ev-weekday-pill"><input type="checkbox" name="repeat_days[]" value="2"><span>Tue</span></label>
                                <label class="ev-weekday-pill"><input type="checkbox" name="repeat_days[]" value="3"><span>Wed</span></label>
                                <label class="ev-weekday-pill"><input type="checkbox" name="repeat_days[]" value="4"><span>Thu</span></label>
                                <label class="ev-weekday-pill"><input type="checkbox" name="repeat_days[]" value="5"><span>Fri</span></label>
                                <label class="ev-weekday-pill"><input type="checkbox" name="repeat_days[]" value="6"><span>Sat</span></label>
                            </div>
                        </div>

                        <div class="ev-field-row">
                            <div class="ev-field">
                                <label for="evFieldRepeatCount">Total Occurrences</label>
                                <input type="number" min="2" max="52" name="repeat_count" id="evFieldRepeatCount" class="ev-input" value="4">
                            </div>
                            <div class="ev-field">
                                <label for="evFieldRepeatUntil">Repeat Until</label>
                                <div class="ev-picker-wrap">
                                    <i class="fi fi-rr-calendar ev-picker-ico" aria-hidden="true"></i>
                                    <input type="text" name="repeat_until" id="evFieldRepeatUntil" class="ev-input ev-picker-input ev-date-picker-input" placeholder="Optional end date" readonly autocomplete="off">
                                    <button type="button" class="ev-picker-clear ev-hidden" data-clear-for="#evFieldRepeatUntil" title="Clear end date">&times;</button>
                                </div>
                            </div>
                        </div>

                        <label class="ev-checkbox-label">
                            <input type="checkbox" name="generate_occurrences" id="evFieldGenerateOccurrences" value="1" checked>
                            <span>Auto-generate upcoming sessions on save</span>
                        </label>

                        <div class="ev-repeat-preview" id="evRepeatPreview"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Feature Image Upload Card (File Upload Only - No Image Link Option) -->
        <div class="ev-cms-card">
            <div class="ev-cms-card-header">
                <h3><i class="fi fi-rr-picture"></i> Feature Image</h3>
            </div>
            <div class="ev-media-box">
                <div class="ev-media-preview ev-hidden" id="evCoverPreviewWrap">
                    <img src="" alt="Event Feature Image Preview" id="evCoverPreviewImg">
                    <button type="button" class="ev-btn ev-btn-danger-sm" id="evFeatureRemoveBtn">Remove feature image</button>
                </div>
                <label class="ev-upload-box" id="evCoverUploadBox" for="evFieldImage">
                    <i class="fi fi-rr-picture"></i>
                    <span>Set Feature Image</span>
                    <small>Supported formats: .png, .jpg, .jpeg, .webp, .gif (max 500kb recommended)</small>
                    <input type="file" id="evFieldImage" name="image" class="ev-file-hidden" accept="image/png,image/jpeg,image/webp,image/gif">
                </label>
            </div>
        </div>
    </div>
</div>
