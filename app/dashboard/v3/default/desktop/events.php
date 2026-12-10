<?php

/**
 * V3 Events & Workshops Catalog SPA View
 * Route: /dashboard/events/
 * File: app/dashboard/v3/default/desktop/events.php
 */
?>
<div class="ev-dash-wrapper" id="evCatalogApp">
    <!-- Top Header -->
    <div class="ev-header-bar">
        <div class="ev-header-left">
            <div class="ev-header-icon">
                <i class="fi fi-rr-calendar"></i>
            </div>
            <div class="ev-header-titles">
                <h1>Events &amp; Workshops</h1>
                <p>Create, schedule, price, and publish workshops, live gatherings, and masterclasses.</p>
            </div>
        </div>

        <div class="ev-header-actions">
            <a href="/dashboard/events/import/" class="ev-btn ev-btn-ghost">
                <i class="fi fi-rr-cloud-download"></i>
                <span>Import</span>
            </a>
            <a href="/dashboard/events/categories/" class="ev-btn ev-btn-ghost">
                <i class="fi fi-rr-tags"></i>
                <span>Categories</span>
            </a>
            <a href="/dashboard/events/bookings/" class="ev-btn ev-btn-ghost">
                <i class="fi fi-rr-ticket"></i>
                <span>Bookings</span>
            </a>
            <a href="/dashboard/events/add/" class="ev-btn ev-btn-primary">
                <i class="fi fi-rr-add"></i>
                <span>New Event</span>
            </a>
        </div>
    </div>

    <!-- Status Filter Pills & Search Toolbar -->
    <div class="ev-toolbar-card">
        <div class="ev-status-tabs" id="evCatalogTabs">
            <button type="button" class="ev-tab-btn active" data-status="all">All <span class="ev-tab-count" id="evTabCountAll">0</span></button>
            <button type="button" class="ev-tab-btn" data-status="upcoming">Upcoming <span class="ev-tab-count" id="evTabCountUpcoming">0</span></button>
            <button type="button" class="ev-tab-btn" data-status="published">Published <span class="ev-tab-count" id="evTabCountPublished">0</span></button>
            <button type="button" class="ev-tab-btn" data-status="past">Past <span class="ev-tab-count" id="evTabCountPast">0</span></button>
            <button type="button" class="ev-tab-btn" data-status="draft">Drafts <span class="ev-tab-count" id="evTabCountDraft">0</span></button>
        </div>

        <div class="ev-filter-controls">
            <select id="evCatalogCategoryFilter" class="ev-select-sm" aria-label="Filter by Category">
                <option value="0">All Categories</option>
            </select>
            <div class="ev-search-wrap">
                <i class="fi fi-rr-search"></i>
                <input type="search" id="evCatalogSearchInput" class="ev-search-input" placeholder="Search title, venue, category...">
            </div>
            <button type="button" id="evCatalogRefreshBtn" class="ev-btn ev-btn-icon" title="Refresh catalog">
                <i class="fi fi-rr-refresh"></i>
            </button>
        </div>
    </div>

    <!-- Events Table -->
    <div class="ev-card">
        <div class="ev-table-responsive">
            <table class="ev-table">
                <thead>
                    <tr>
                        <th>Event &amp; Category</th>
                        <th>Schedule</th>
                        <th>Venue</th>
                        <th>Ticket Price</th>
                        <th>Capacity</th>
                        <th>Status</th>
                        <th class="ev-text-right">Actions</th>
                    </tr>
                </thead>
                <tbody id="evCatalogTableBody">
                    <tr>
                        <td colspan="7" class="ev-empty-cell">Loading events...</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="ev-pagination-bar" id="evCatalogPagination"></div>
    </div>
</div>
