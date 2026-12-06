<?php

/**
 * V3 Event Bookings & Attendee Check-In SPA Page
 * Route: /dashboard/events/bookings/
 * File: app/dashboard/v3/default/desktop/events/bookings.php
 */
?>
<div class="ev-dash-wrapper" id="evBookingsApp">
    <div class="ev-header-bar">
        <div class="ev-header-left">
            <div class="ev-header-icon">
                <i class="fi fi-rr-ticket"></i>
            </div>
            <div class="ev-header-titles">
                <h1>Bookings &amp; Attendee Registrations</h1>
                <p>Verify ticket payments, confirm registrations, and check in guests at your event venue.</p>
            </div>
        </div>

        <div class="ev-header-actions">
            <a href="/dashboard/events/" class="ev-btn ev-btn-ghost">
                <i class="fi fi-rr-calendar"></i>
                <span>Manage Events</span>
            </a>
            <button type="button" id="evBookingsRefreshBtn" class="ev-btn ev-btn-primary">
                <i class="fi fi-rr-refresh"></i>
                <span>Refresh</span>
            </button>
        </div>
    </div>

    <!-- Bookings Summary Strip -->
    <div class="ev-kpi-grid ev-kpi-grid-5">
        <div class="ev-kpi-card is-indigo">
            <div class="ev-kpi-icon"><i class="fi fi-rr-list-check"></i></div>
            <div class="ev-kpi-body">
                <span class="ev-kpi-label">Total Bookings</span>
                <strong class="ev-kpi-value" id="evBkStatTotal">0</strong>
            </div>
        </div>
        <div class="ev-kpi-card is-emerald">
            <div class="ev-kpi-icon"><i class="fi fi-rr-check-circle"></i></div>
            <div class="ev-kpi-body">
                <span class="ev-kpi-label">Confirmed</span>
                <strong class="ev-kpi-value" id="evBkStatConfirmed">0</strong>
            </div>
        </div>
        <div class="ev-kpi-card is-amber">
            <div class="ev-kpi-icon"><i class="fi fi-rr-hourglass-end"></i></div>
            <div class="ev-kpi-body">
                <span class="ev-kpi-label">Pending</span>
                <strong class="ev-kpi-value" id="evBkStatPending">0</strong>
            </div>
        </div>
        <div class="ev-kpi-card is-blue">
            <div class="ev-kpi-icon"><i class="fi fi-rr-badge-check"></i></div>
            <div class="ev-kpi-body">
                <span class="ev-kpi-label">Checked-In</span>
                <strong class="ev-kpi-value" id="evBkStatCheckedIn">0</strong>
            </div>
        </div>
        <div class="ev-kpi-card is-purple">
            <div class="ev-kpi-icon"><i class="fi fi-rr-indian-rupee-sign"></i></div>
            <div class="ev-kpi-body">
                <span class="ev-kpi-label">Ticket Revenue</span>
                <strong class="ev-kpi-value" id="evBkStatRevenue">₹0</strong>
            </div>
        </div>
    </div>

    <!-- Filter Toolbar -->
    <div class="ev-toolbar-card">
        <div class="ev-status-tabs" id="evBookingsStatusTabs">
            <button type="button" class="ev-tab-btn active" data-status="all">All</button>
            <button type="button" class="ev-tab-btn" data-status="confirmed">Confirmed</button>
            <button type="button" class="ev-tab-btn" data-status="pending">Pending</button>
            <button type="button" class="ev-tab-btn" data-status="completed">Checked-In</button>
            <button type="button" class="ev-tab-btn" data-status="cancelled">Cancelled</button>
        </div>

        <div class="ev-filter-controls">
            <select id="evBookingsEventFilter" class="ev-select-sm" aria-label="Filter by Event">
                <option value="0">All Events</option>
            </select>
            <div class="ev-date-box">
                <i class="fi fi-rr-calendar"></i>
                <input type="text" id="evBookingsDateRange" class="ev-date-input" placeholder="Booking Date Range" readonly autocomplete="off">
            </div>
            <div class="ev-search-wrap">
                <i class="fi fi-rr-search"></i>
                <input type="search" id="evBookingsSearchInput" class="ev-search-input" placeholder="Search attendee, order #, event...">
            </div>
        </div>
    </div>

    <!-- Bookings Table -->
    <div class="ev-card">
        <div class="ev-table-responsive">
            <table class="ev-table">
                <thead>
                    <tr>
                        <th>Order #</th>
                        <th>Attendee &amp; Contact</th>
                        <th>Event &amp; Date</th>
                        <th>Seats</th>
                        <th>Amount &amp; Mode</th>
                        <th>Status</th>
                        <th class="ev-text-right">Quick Actions</th>
                    </tr>
                </thead>
                <tbody id="evBookingsTableBody">
                    <tr>
                        <td colspan="7" class="ev-empty-cell">Loading bookings...</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="ev-pagination-bar" id="evBookingsPagination"></div>
    </div>
</div>
