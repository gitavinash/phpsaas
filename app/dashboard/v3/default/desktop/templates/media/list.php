<?php

/**
 * V3 Media Library Overview Page
 * Path: /app/dashboard/v3/default/desktop/templates/media/list.php
 * Route: /dashboard/media/?type=list (also /dashboard/media/)
 */

?>

<div class="ev-dash-wrapper" id="v3MediaLibraryApp">

    <!-- Header -->
    <div class="ev-header-bar">
        <div class="ev-header-left">
            <div class="ev-header-icon">
                <i class="fi fi-rr-picture"></i>
            </div>
            <div class="ev-header-titles">
                <h1>Media Library</h1>
                <p>Browse, search, inspect metadata, and manage uploaded images &amp; files</p>
            </div>
        </div>
        <div class="ev-header-actions">
            <a href="/dashboard/media/?type=add" class="ev-btn ev-btn-primary">
                <i class="fi fi-rr-cloud-upload"></i>
                <span>Upload Media</span>
            </a>
        </div>
    </div>

    <!-- KPI Row -->
    <div class="ev-kpi-grid ev-kpi-grid-3">
        <div class="ev-kpi-card is-indigo">
            <div class="ev-kpi-icon"><i class="fi fi-rr-folder"></i></div>
            <div class="ev-kpi-body">
                <span class="ev-kpi-label">Total Files</span>
                <strong class="ev-kpi-value" id="v3MdKpiTotal">--</strong>
                <span class="ev-kpi-sub">All active media assets</span>
            </div>
        </div>
        <div class="ev-kpi-card is-emerald">
            <div class="ev-kpi-icon"><i class="fi fi-rr-picture"></i></div>
            <div class="ev-kpi-body">
                <span class="ev-kpi-label">Images</span>
                <strong class="ev-kpi-value" id="v3MdKpiImages">--</strong>
                <span class="ev-kpi-sub">Photos, banners &amp; graphics</span>
            </div>
        </div>
        <div class="ev-kpi-card is-amber">
            <div class="ev-kpi-icon"><i class="fi fi-rr-document"></i></div>
            <div class="ev-kpi-body">
                <span class="ev-kpi-label">Documents &amp; Files</span>
                <strong class="ev-kpi-value" id="v3MdKpiDocs">--</strong>
                <span class="ev-kpi-sub">PDFs, docs &amp; archives</span>
            </div>
        </div>
    </div>

    <!-- Filter Toolbar -->
    <div class="ev-toolbar-card">
        <div class="ev-status-tabs" id="v3MdFilterTabs">
            <button type="button" class="ev-tab-btn active" data-filter="all">All Media <span class="ev-tab-count" id="v3MdTabCountAll">0</span></button>
            <button type="button" class="ev-tab-btn" data-filter="images">Images <span class="ev-tab-count" id="v3MdTabCountImages">0</span></button>
            <button type="button" class="ev-tab-btn" data-filter="documents">Documents <span class="ev-tab-count" id="v3MdTabCountDocs">0</span></button>
        </div>

        <div class="ev-filter-controls">
            <div class="ev-search-wrap">
                <i class="fi fi-rr-search"></i>
                <input type="search" id="v3MdSearchInput" class="ev-search-input" placeholder="Search title, format or filename...">
            </div>
            <button type="button" id="v3MdRefreshBtn" class="ev-btn ev-btn-icon" title="Refresh Media Library">
                <i class="fi fi-rr-refresh"></i>
            </button>
        </div>
    </div>

    <!-- Media Cards Grid -->
    <div class="v3-lib-grid" id="v3MdLibraryGrid">
        <div class="v3-lib-empty">
            <i class="fi fi-rr-spinner"></i>
            <p>Loading Media Library...</p>
        </div>
    </div>

    <!-- Pagination / Load More -->
    <div class="v3-lib-loadmore v3-md-hidden" id="v3MdLoadMoreWrap">
        <button type="button" id="v3MdLoadMoreBtn" class="ev-btn ev-btn-ghost">
            <i class="fi fi-rr-angle-small-down"></i>
            <span>Load More Files</span>
        </button>
    </div>

    <!-- Media Detail / Edit Modal -->
    <div class="v3-lib-modal-backdrop v3-md-hidden" id="v3MdDetailModal" role="dialog" aria-modal="true" aria-labelledby="v3MdModalHeading">
        <div class="v3-lib-modal">
            <div class="v3-lib-modal-header">
                <div class="v3-lib-modal-title-group">
                    <i class="fi fi-rr-picture"></i>
                    <h3 id="v3MdModalHeading">Media Details</h3>
                </div>
                <div class="v3-lib-modal-nav">
                    <button type="button" id="v3MdPrevBtn" class="v3-lib-icon-btn" title="Previous media">
                        <i class="fi fi-rr-angle-small-left"></i>
                    </button>
                    <button type="button" id="v3MdNextBtn" class="v3-lib-icon-btn" title="Next media">
                        <i class="fi fi-rr-angle-small-right"></i>
                    </button>
                    <button type="button" id="v3MdModalCloseBtn" class="v3-lib-icon-btn" title="Close modal">
                        <i class="fi fi-rr-cross-small"></i>
                    </button>
                </div>
            </div>

            <div class="v3-lib-modal-body">
                <!-- Left Preview Pane -->
                <div class="v3-lib-modal-preview">
                    <div class="v3-lib-modal-stage">
                        <img id="v3MdModalImg" src="" alt="" class="v3-md-hidden">
                        <div id="v3MdModalFileBox" class="v3-lib-modal-filebox v3-md-hidden">
                            <i class="fi fi-rr-document"></i>
                            <span id="v3MdModalFileExt">FILE</span>
                        </div>
                    </div>

                    <div class="v3-lib-modal-urlrow">
                        <input type="text" id="v3MdModalUrlInput" class="ev-input" readonly>
                        <button type="button" id="v3MdModalCopyUrlBtn" class="ev-btn ev-btn-ghost" title="Copy URL">
                            <i class="fi fi-rr-copy-alt"></i>
                            <span>Copy</span>
                        </button>
                        <a href="#" id="v3MdModalOpenRaw" target="_blank" rel="noopener noreferrer" class="ev-btn ev-btn-icon" title="Open original file">
                            <i class="fi fi-rr-arrow-up-right-from-square"></i>
                        </a>
                    </div>
                </div>

                <!-- Right Details & Edit Form -->
                <div class="v3-lib-modal-details">
                    <div class="v3-lib-meta-pills">
                        <span class="v3-lib-meta-pill" id="v3MdModalTypeBadge">Image</span>
                        <span class="v3-lib-meta-pill" id="v3MdModalDateBadge">Uploaded recently</span>
                    </div>

                    <form id="v3MdEditForm" class="v3-lib-edit-form" autocomplete="off">
                        <input type="hidden" id="v3MdEditId" value="">

                        <div class="v3-md-field">
                            <label for="v3MdEditTitle">Title</label>
                            <input type="text" id="v3MdEditTitle" name="title" class="ev-input" placeholder="Enter media title" required>
                        </div>

                        <div class="v3-md-field">
                            <label for="v3MdEditAlt">Alt Text <span class="v3-md-opt">(SEO &amp; accessibility)</span></label>
                            <input type="text" id="v3MdEditAlt" name="alt" class="ev-input" placeholder="Describe the image or file...">
                        </div>

                        <div class="v3-md-field">
                            <label for="v3MdEditDesc">Description</label>
                            <textarea id="v3MdEditDesc" name="description" class="ev-input v3-lib-textarea" rows="3" placeholder="Optional caption or internal notes..."></textarea>
                        </div>

                        <div class="v3-lib-modal-footer">
                            <button type="button" id="v3MdModalDeleteBtn" class="ev-btn ev-btn-danger-sm">
                                <i class="fi fi-rr-trash"></i>
                                <span>Delete</span>
                            </button>
                            <button type="submit" id="v3MdModalSaveBtn" class="ev-btn ev-btn-primary">
                                <i class="fi fi-rr-disk"></i>
                                <span id="v3MdModalSaveLabel">Save Changes</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

</div>
