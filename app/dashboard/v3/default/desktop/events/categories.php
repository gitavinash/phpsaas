<?php

/**
 * V3 Event Categories SPA Page
 * Route: /dashboard/events/categories/
 * File: app/dashboard/v3/default/desktop/events/categories.php
 */
?>
<div class="ev-dash-wrapper" id="evCategoriesApp">
    <div class="ev-header-bar">
        <div class="ev-header-left">
            <div class="ev-header-icon">
                <i class="fi fi-rr-tags"></i>
            </div>
            <div class="ev-header-titles">
                <h1>Event Categories</h1>
                <p>Organize workshops and gatherings into clear browsing categories and SEO landing archives.</p>
            </div>
        </div>

        <div class="ev-header-actions">
            <a href="/dashboard/events/" class="ev-btn ev-btn-ghost">
                <i class="fi fi-rr-calendar"></i>
                <span>All Events</span>
            </a>
            <button type="button" id="evCatResetBtn" class="ev-btn ev-btn-primary">
                <i class="fi fi-rr-add"></i>
                <span>New Category</span>
            </button>
        </div>
    </div>

    <div class="ev-two-col-split">
        <!-- Left Form Card -->
        <div class="ev-card">
            <div class="ev-card-head">
                <div>
                    <h3><i class="fi fi-rr-apps-add"></i> <span id="evCatFormTitle">Add Category</span></h3>
                    <p>Create or update an event category archive</p>
                </div>
            </div>
            <form id="evCategoryForm" class="ev-cat-form">
                <input type="hidden" id="evCatId" name="id" value="">
                <div class="ev-field">
                    <label for="evCatTitle">Category Title <span class="ev-req">*</span></label>
                    <input type="text" id="evCatTitle" name="title" class="ev-input" placeholder="e.g. Floral Workshops" required>
                </div>
                <div class="ev-field">
                    <label for="evCatSlug">URL Slug</label>
                    <input type="text" id="evCatSlug" name="slug" class="ev-input" placeholder="floral-workshops">
                </div>
                <div class="ev-field">
                    <label for="evCatParent">Parent Category</label>
                    <select id="evCatParent" name="parent_id" class="ev-input">
                        <option value="0">None (Top Level)</option>
                    </select>
                </div>
                <div class="ev-field">
                    <label for="evCatDesc">Description</label>
                    <textarea id="evCatDesc" name="description" class="ev-input ev-textarea-sm" rows="3" placeholder="Brief overview of workshops inside this category..."></textarea>
                </div>
                <div class="ev-field">
                    <label for="evCatStatus">Status</label>
                    <select id="evCatStatus" name="status" class="ev-input">
                        <option value="1">Active (200 Indexable)</option>
                        <option value="0">Hidden</option>
                    </select>
                </div>
                <div class="ev-form-footer ev-form-footer-compact">
                    <button type="button" id="evCatCancelEditBtn" class="ev-btn ev-btn-ghost ev-hidden">Cancel Edit</button>
                    <button type="submit" id="evCatSubmitBtn" class="ev-btn ev-btn-primary">
                        <i class="fi fi-rr-disk"></i>
                        <span>Save Category</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- Right Categories List Card -->
        <div class="ev-card">
            <div class="ev-card-head">
                <div>
                    <h3><i class="fi fi-rr-list"></i> All Event Categories</h3>
                    <p>Events assigned to each track</p>
                </div>
                <div class="ev-search-wrap">
                    <i class="fi fi-rr-search"></i>
                    <input type="search" id="evCatSearchInput" class="ev-search-input" placeholder="Search categories...">
                </div>
            </div>
            <div class="ev-table-responsive">
                <table class="ev-table">
                    <thead>
                        <tr>
                            <th>Category</th>
                            <th>Archive Path</th>
                            <th>Events</th>
                            <th>Status</th>
                            <th class="ev-text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="evCatTableBody">
                        <tr>
                            <td colspan="5" class="ev-empty-cell">Loading categories...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
