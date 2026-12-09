<?php

/**
 * V3 Appearance: Navigation & Menu Builder
 * Path: /app/dashboard/v3/default/desktop/templates/appearance/menu.php
 * Route: /dashboard/appearance/?type=menu
 */

?>

<div class="v3-mn-wrapper" id="v3MenuBuilderApp">

    <!-- Header -->
    <div class="v3-mn-header-bar">
        <div class="v3-mn-header-left">
            <div class="v3-mn-header-icon">
                <i class="fi fi-rr-list"></i>
            </div>
            <div>
                <h1>Navigation &amp; Menu Builder</h1>
                <p>Organize header links, nested submenus, and footer navigation per position</p>
            </div>
        </div>
        <div class="v3-mn-header-meta">
            <span class="v3-mn-pos-pill" id="v3MnActivePosBadge">Main Header</span>
        </div>
    </div>

    <!-- Main 2-Column Workspace -->
    <div class="v3-mn-layout">

        <!-- LEFT: ITEM SOURCES ACCORDION -->
        <aside class="v3-mn-sources-card">
            <div class="v3-mn-card-top">
                <h2><i class="fi fi-rr-plus-small"></i> Add Menu Items</h2>
                <p>Click any item below to append it to your menu</p>
            </div>

            <!-- 1. Categories (Open by default) -->
            <div class="v3-mn-acc is-open" data-acc="categories">
                <button type="button" class="v3-mn-acc-head" aria-expanded="true">
                    <span><i class="fi fi-rr-apps"></i> Categories</span>
                    <i class="fi fi-rr-angle-small-down v3-mn-chevron"></i>
                </button>
                <div class="v3-mn-acc-body">
                    <div class="v3-mn-search-box">
                        <i class="fi fi-rr-search"></i>
                        <input type="text" id="v3MnCatSearch" class="v3-mn-input" placeholder="Search categories...">
                        <button type="button" class="v3-mn-search-clear v3-mn-hidden" data-target="#v3MnCatSearch" aria-label="Clear search">
                            <i class="fi fi-rr-cross-small"></i>
                        </button>
                    </div>
                    <ul id="v3MnCatList" class="v3-mn-source-list">
                        <li class="v3-mn-source-empty">Loading categories...</li>
                    </ul>
                </div>
            </div>

            <!-- 2. Pages -->
            <div class="v3-mn-acc" data-acc="pages">
                <button type="button" class="v3-mn-acc-head" aria-expanded="false">
                    <span><i class="fi fi-rr-document"></i> Pages</span>
                    <i class="fi fi-rr-angle-small-down v3-mn-chevron"></i>
                </button>
                <div class="v3-mn-acc-body">
                    <div class="v3-mn-search-box">
                        <i class="fi fi-rr-search"></i>
                        <input type="text" id="v3MnPageSearch" class="v3-mn-input" placeholder="Search pages...">
                        <button type="button" class="v3-mn-search-clear v3-mn-hidden" data-target="#v3MnPageSearch" aria-label="Clear search">
                            <i class="fi fi-rr-cross-small"></i>
                        </button>
                    </div>
                    <ul id="v3MnPageList" class="v3-mn-source-list">
                        <li class="v3-mn-source-empty">Loading pages...</li>
                    </ul>
                </div>
            </div>

            <!-- 3. Tags -->
            <div class="v3-mn-acc" data-acc="tags">
                <button type="button" class="v3-mn-acc-head" aria-expanded="false">
                    <span><i class="fi fi-rr-tags"></i> Tags</span>
                    <i class="fi fi-rr-angle-small-down v3-mn-chevron"></i>
                </button>
                <div class="v3-mn-acc-body">
                    <div class="v3-mn-search-box">
                        <i class="fi fi-rr-search"></i>
                        <input type="text" id="v3MnTagSearch" class="v3-mn-input" placeholder="Search tags...">
                        <button type="button" class="v3-mn-search-clear v3-mn-hidden" data-target="#v3MnTagSearch" aria-label="Clear search">
                            <i class="fi fi-rr-cross-small"></i>
                        </button>
                    </div>
                    <ul id="v3MnTagList" class="v3-mn-source-list">
                        <li class="v3-mn-source-empty">Loading tags...</li>
                    </ul>
                </div>
            </div>

            <!-- 4. Custom Link -->
            <div class="v3-mn-acc is-open" data-acc="custom">
                <button type="button" class="v3-mn-acc-head" aria-expanded="true">
                    <span><i class="fi fi-rr-link"></i> Custom Link</span>
                    <i class="fi fi-rr-angle-small-down v3-mn-chevron"></i>
                </button>
                <div class="v3-mn-acc-body">
                    <div class="v3-mn-field">
                        <label for="v3MnCustomLabel">Link Label</label>
                        <input type="text" id="v3MnCustomLabel" class="v3-mn-input" placeholder="e.g. Upcoming Events">
                    </div>
                    <div class="v3-mn-field">
                        <label for="v3MnCustomUrl">Destination URL</label>
                        <input type="text" id="v3MnCustomUrl" class="v3-mn-input" placeholder="e.g. /events/ or https://...">
                    </div>
                    <button type="button" id="v3MnAddCustomBtn" class="ev-btn ev-btn-primary ev-btn-block">
                        <i class="fi fi-rr-add"></i>
                        <span>Add to Menu</span>
                    </button>
                </div>
            </div>
        </aside>

        <!-- RIGHT: MENU STRUCTURE CANVAS -->
        <section class="v3-mn-canvas-card">

            <!-- Position & Management Bar -->
            <div class="v3-mn-toolbar">
                <div class="v3-mn-pos-group">
                    <label for="v3MnPositionSelect">Menu Position</label>
                    <select id="v3MnPositionSelect" class="v3-mn-input v3-mn-select">
                        <option value="main_header">Main Header</option>
                    </select>
                    <button type="button" id="v3MnRenamePosBtn" class="ev-btn ev-btn-ghost ev-btn-sm v3-mn-hidden" title="Rename Menu Position">
                        <i class="fi fi-rr-edit"></i>
                        <span>Rename</span>
                    </button>
                    <button type="button" id="v3MnDeletePosBtn" class="ev-btn ev-btn-danger-sm v3-mn-hidden" title="Delete Menu Position">
                        <i class="fi fi-rr-trash"></i>
                        <span>Delete</span>
                    </button>
                </div>

                <div class="v3-mn-quick-actions">
                    <button type="button" id="v3MnAddBlankBtn" class="ev-btn ev-btn-ghost ev-btn-sm">
                        <i class="fi fi-rr-add"></i>
                        <span>Add Blank</span>
                    </button>
                    <button type="button" id="v3MnExpandAllBtn" class="ev-btn ev-btn-ghost ev-btn-sm">
                        <i class="fi fi-rr-angle-double-small-down"></i>
                        <span>Expand All</span>
                    </button>
                    <button type="button" id="v3MnCollapseAllBtn" class="ev-btn ev-btn-ghost ev-btn-sm">
                        <i class="fi fi-rr-angle-double-small-up"></i>
                        <span>Collapse All</span>
                    </button>
                    <button type="button" id="v3MnClearAllBtn" class="ev-btn ev-btn-danger-sm">
                        <i class="fi fi-rr-broom"></i>
                        <span>Clear</span>
                    </button>
                </div>
            </div>

            <div class="v3-mn-helper-strip">
                <i class="fi fi-rr-info"></i>
                <span>Drag items by the handle or use the arrow controls to reorder and nest up to 3 levels. Click <strong>Save Menu</strong> to publish changes.</span>
            </div>

            <!-- Interactive Menu Tree -->
            <div class="v3-mn-tree-wrap">
                <ol id="v3MenuRoot" class="v3-mn-list"></ol>
                <div id="v3MnEmptyState" class="v3-mn-empty-state">
                    <i class="fi fi-rr-list"></i>
                    <h3>No Menu Items Yet</h3>
                    <p>Select categories, pages, tags, or add a custom link from the left panel to build this menu.</p>
                </div>
            </div>

            <!-- Save Footer -->
            <div class="v3-mn-footer">
                <button type="button" id="v3MnSaveBtn" class="ev-btn ev-btn-primary v3-mn-save-btn">
                    <i class="fi fi-rr-disk"></i>
                    <span id="v3MnSaveLabel">Save Menu</span>
                </button>
            </div>
        </section>
    </div>
</div>
