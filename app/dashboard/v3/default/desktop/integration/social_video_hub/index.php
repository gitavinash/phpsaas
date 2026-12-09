<?php

/**
 * Social Video Hub V3 SPA View (Ref: templates/social_proof)
 * Path: app/dashboard/v3/default/desktop/integration/social_video_hub/index.php
 */

$isSvhActive = (defined('ENABLE_SOCIAL_VIDEO_HUB') && (ENABLE_SOCIAL_VIDEO_HUB == '1' || ENABLE_SOCIAL_VIDEO_HUB === 1 || ENABLE_SOCIAL_VIDEO_HUB === 'true'));
?>
<div class="ev-dash-wrapper" id="svhApp">
    <!-- Top Header -->
    <div class="ev-header-bar">
        <div class="ev-header-left">
            <div class="ev-header-icon">
                <i class="fi fi-rr-play-alt"></i>
            </div>
            <div class="ev-header-titles">
                <h1>Social Video Hub</h1>
                <p>Manage video reels, YouTube shorts, and event highlights embedded on your storefront.</p>
            </div>
        </div>

        <div class="ev-header-actions">
            <label for="svhPluginToggle" class="ev-checkbox-label">
                <input type="checkbox" id="svhPluginToggle" <?php echo ($isSvhActive ? 'checked' : ''); ?>>
                <span>Show in Sidebar Menu</span>
            </label>
            <a href="/dashboard/integration/" class="ev-btn ev-btn-ghost">
                <i class="fi fi-rr-arrow-small-left"></i>
                <span>All Plugins</span>
            </a>
            <button type="button" id="svhResetFormBtn" class="ev-btn ev-btn-primary">
                <i class="fi fi-rr-add"></i>
                <span>Add Video Reel</span>
            </button>
        </div>
    </div>

    <!-- KPI Row -->
    <div class="ev-kpi-grid ev-kpi-grid-5">
        <div class="ev-kpi-card is-indigo">
            <div class="ev-kpi-icon"><i class="fi fi-rr-video-camera-alt"></i></div>
            <div class="ev-kpi-body">
                <span class="ev-kpi-label">Total Videos</span>
                <strong class="ev-kpi-value" id="svhStatTotal">0</strong>
            </div>
        </div>
        <div class="ev-kpi-card is-emerald">
            <div class="ev-kpi-icon"><i class="fi fi-rr-check-circle"></i></div>
            <div class="ev-kpi-body">
                <span class="ev-kpi-label">Published</span>
                <strong class="ev-kpi-value" id="svhStatPublished">0</strong>
            </div>
        </div>
        <div class="ev-kpi-card is-amber">
            <div class="ev-kpi-icon"><i class="fi fi-rr-edit"></i></div>
            <div class="ev-kpi-body">
                <span class="ev-kpi-label">Drafts</span>
                <strong class="ev-kpi-value" id="svhStatDraft">0</strong>
            </div>
        </div>
        <div class="ev-kpi-card is-blue">
            <div class="ev-kpi-icon"><i class="fi fi-rr-link-alt"></i></div>
            <div class="ev-kpi-body">
                <span class="ev-kpi-label">Linked to Events</span>
                <strong class="ev-kpi-value" id="svhStatLinked">0</strong>
            </div>
        </div>
        <div class="ev-kpi-card is-purple">
            <div class="ev-kpi-icon"><i class="fi fi-rr-bolt"></i></div>
            <div class="ev-kpi-body">
                <span class="ev-kpi-label">Plugin Status</span>
                <strong class="ev-kpi-value" id="svhStatState"><?php echo ($isSvhActive ? 'Active' : 'Disabled'); ?></strong>
            </div>
        </div>
    </div>

    <!-- Two-Column Manager -->
    <div class="ev-two-col-split">
        <!-- Left Create / Edit Video Form -->
        <div class="ev-card">
            <div class="ev-card-head">
                <div>
                    <h3><i class="fi fi-rr-video-camera-alt"></i> <span id="svhFormTitle">Add Social Video Reel</span></h3>
                    <p>Tag an event/workshop and attach a vertical video link</p>
                </div>
            </div>
            <form id="svhVideoForm" enctype="multipart/form-data" class="ev-cat-form" autocomplete="off">
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" id="svhFieldId" value="">
                <input type="hidden" name="existing_image" id="svhFieldExistingImg" value="">
                <input type="hidden" name="remove_image" id="svhFieldRemoveImg" value="0">

                <div class="ev-field">
                    <label for="svhFieldTitle">Video Title <span class="ev-req">*</span></label>
                    <input type="text" name="title" id="svhFieldTitle" class="ev-input" placeholder="e.g. Botanical Spring Workshop Highlights" required>
                </div>

                <div class="ev-field">
                    <label for="svhFieldVideoUrl">Video / Reel URL <span class="ev-req">*</span></label>
                    <input type="url" name="video_url" id="svhFieldVideoUrl" class="ev-input" placeholder="https://www.instagram.com/reel/... or MP4/YouTube URL" required>
                </div>

                <div class="ev-field-row">
                    <div class="ev-field">
                        <label for="svhFieldCategory">Category</label>
                        <select name="category_id" id="svhFieldCategory" class="ev-input">
                            <option value="0">General</option>
                        </select>
                    </div>
                    <div class="ev-field">
                        <label for="svhFieldRefId">Link Event / Workshop</label>
                        <select name="ref_id" id="svhFieldRefId" class="ev-input">
                            <option value="0">None</option>
                        </select>
                    </div>
                </div>

                <div class="ev-field">
                    <label for="svhFieldDesc">Caption / Description</label>
                    <textarea name="description" id="svhFieldDesc" class="ev-input ev-textarea-sm" rows="3" placeholder="Short caption shown below the reel..."></textarea>
                </div>

                <div class="ev-field">
                    <span class="ev-label">Cover Thumbnail</span>
                    <div class="ev-media-preview ev-hidden" id="svhThumbPreviewWrap">
                        <img src="" alt="Thumbnail preview" id="svhThumbPreviewImg">
                        <button type="button" class="ev-btn ev-btn-danger-sm" id="svhThumbRemoveBtn">Remove Cover</button>
                    </div>
                    <label class="ev-upload-box" id="svhThumbUploadBox" for="svhFieldThumb">
                        <i class="fi fi-rr-cloud-upload"></i>
                        <span>Upload Cover Image</span>
                        <small>.png, .jpg, .webp</small>
                        <input type="file" name="image" id="svhFieldThumb" class="ev-file-hidden" accept="image/jpeg,image/png,image/webp,image/gif">
                    </label>
                </div>

                <div class="ev-field">
                    <label for="svhFieldStatus">Publish Status</label>
                    <select name="status" id="svhFieldStatus" class="ev-input">
                        <option value="1">Published (Visible)</option>
                        <option value="0">Draft (Hidden)</option>
                    </select>
                </div>

                <div class="ev-form-footer ev-form-footer-compact">
                    <button type="button" id="svhCancelEditBtn" class="ev-btn ev-btn-ghost ev-hidden">Cancel Edit</button>
                    <button type="submit" id="svhSubmitBtn" class="ev-btn ev-btn-primary">
                        <i class="fi fi-rr-disk"></i>
                        <span>Save Video</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- Right Video Reels List -->
        <div class="ev-card">
            <div class="ev-card-head">
                <div>
                    <h3><i class="fi fi-rr-play-alt"></i> Video Reels Library</h3>
                    <p>Published and draft social proof videos</p>
                </div>
                <div class="ev-filter-controls">
                    <select id="svhStatusFilter" class="ev-select-sm" aria-label="Status">
                        <option value="all">All</option>
                        <option value="published">Published</option>
                        <option value="draft">Draft</option>
                    </select>
                    <div class="ev-search-wrap">
                        <i class="fi fi-rr-search"></i>
                        <input type="search" id="svhSearchInput" class="ev-search-input" placeholder="Search reels...">
                    </div>
                </div>
            </div>
            <div class="ev-table-responsive">
                <table class="ev-table">
                    <thead>
                        <tr>
                            <th>Reel</th>
                            <th>Linked Event</th>
                            <th>Status</th>
                            <th class="ev-text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="svhTableBody">
                        <tr>
                            <td colspan="4" class="ev-empty-cell">Loading social videos...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
