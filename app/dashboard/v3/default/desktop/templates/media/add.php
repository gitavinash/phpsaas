<?php

/**
 * V3 Upload Media Page
 * Path: /app/dashboard/v3/default/desktop/templates/media/add.php
 * Route: /dashboard/media/?type=add
 */

?>

<div class="v3-md-wrapper" id="v3MediaUploadApp">

    <!-- Header -->
    <div class="ev-header-bar">
        <div class="ev-header-left">
            <div class="ev-header-icon">
                <i class="fi fi-rr-cloud-upload"></i>
            </div>
            <div class="ev-header-titles">
                <h1>Upload Media</h1>
                <p>Upload images, brochures, and downloadable files to your website library</p>
            </div>
        </div>
        <div class="ev-header-actions">
            <a href="/dashboard/media/?type=list" class="ev-btn ev-btn-ghost">
                <i class="fi fi-rr-picture"></i>
                <span>Media Library</span>
            </a>
        </div>
    </div>

    <!-- Main 2-Column Layout -->
    <div class="v3-md-layout">
        <!-- Upload Card -->
        <div class="ev-cms-card">
            <div class="ev-cms-card-header">
                <h3><i class="fi fi-rr-cloud-upload"></i> Upload File</h3>
                <span class="ev-cms-hint">Max file size: 300 MB</span>
            </div>

            <form id="v3MediaUploadForm" enctype="multipart/form-data" class="v3-md-form" autocomplete="off">
                <div class="v3-md-field">
                    <label for="v3MdTitleInput">Media Title <span class="v3-md-opt">(Optional &mdash; auto-filled from filename)</span></label>
                    <input type="text" id="v3MdTitleInput" name="title" class="ev-input" placeholder="e.g. Summer Workshop Banner">
                </div>

                <label for="v3MdFileInput" class="v3-md-dropzone" id="v3MdDropzone">
                    <div class="v3-md-drop-ico">
                        <i class="fi fi-rr-cloud-upload"></i>
                    </div>
                    <strong>Drag &amp; drop a file here, or click to browse</strong>
                    <span class="v3-md-drop-sub">Images, PDFs, Documents, Spreadsheets &amp; ZIP archives</span>
                    <input type="file" id="v3MdFileInput" name="upload" class="ev-file-hidden" accept=".png,.jpg,.jpeg,.gif,.webp,.doc,.docx,.xls,.xlsx,.pdf,.txt,.csv,.zip">
                </label>

                <!-- Selected File Preview Card -->
                <div class="v3-md-selected-card v3-md-hidden" id="v3MdSelectedCard">
                    <div class="v3-md-selected-thumb" id="v3MdSelectedThumb">
                        <i class="fi fi-rr-document"></i>
                    </div>
                    <div class="v3-md-selected-meta">
                        <strong id="v3MdSelectedName">file.png</strong>
                        <span id="v3MdSelectedSize">0 KB</span>
                    </div>
                    <button type="button" id="v3MdClearFileBtn" class="ev-btn ev-btn-danger-sm">
                        <i class="fi fi-rr-cross-small"></i>
                        <span>Clear</span>
                    </button>
                </div>

                <!-- Supported Formats Pill Strip -->
                <div class="v3-md-formats-box">
                    <span class="v3-md-formats-title">Supported formats:</span>
                    <div class="v3-md-format-chips">
                        <span>.png</span><span>.jpg</span><span>.jpeg</span><span>.gif</span><span>.webp</span>
                        <span>.pdf</span><span>.doc</span><span>.docx</span><span>.xls</span><span>.xlsx</span>
                        <span>.txt</span><span>.csv</span><span>.zip</span>
                    </div>
                </div>

                <div class="v3-md-submit-row">
                    <button type="submit" id="v3MdSubmitBtn" class="ev-btn ev-btn-primary">
                        <i class="fi fi-rr-upload"></i>
                        <span id="v3MdSubmitLabel">Upload to Media Library</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- Recent Uploads Panel -->
        <div class="ev-cms-card">
            <div class="ev-cms-card-header">
                <h3><i class="fi fi-rr-images"></i> Recent Uploads</h3>
                <a href="/dashboard/media/?type=list" class="ev-link-more">View All</a>
            </div>
            <div class="v3-md-recent-grid" id="v3MdRecentGrid">
                <div class="v3-md-recent-empty">Loading recent uploads...</div>
            </div>
        </div>
    </div>
</div>
