<?php

/**
 * V3 Event Management Executive Overview Dashboard
 * Component: app/dashboard/v3/default/desktop/dashboard/app/page/events.php
 */

?>
<div class="ev-dash-wrapper" id="evOverviewApp">
    <!-- Top Executive Header -->
    <div class="ev-header-bar">
        <div class="ev-header-left">
            <div class="ev-header-icon">
                <i class="fi fi-rr-calendar-star"></i>
            </div>
            <div class="ev-header-titles">
                <h1>Event Management Overview</h1>
                <p>Monitor workshops, ticket bookings, seat capacity, and revenue performance in real time.</p>
            </div>
        </div>

        <div class="ev-header-actions">
            <div class="ev-preset-group" id="evOverviewPeriodGroup">
                <button type="button" class="ev-preset-btn" data-period="7d">7D</button>
                <button type="button" class="ev-preset-btn active" data-period="30d">30D</button>
                <button type="button" class="ev-preset-btn" data-period="90d">90D</button>
                <button type="button" class="ev-preset-btn" data-period="all">All</button>
            </div>

            <div class="ev-date-box">
                <i class="fi fi-rr-calendar"></i>
                <input type="text" id="evOverviewDateRange" class="ev-date-input" placeholder="Custom Date Range" readonly autocomplete="off">
            </div>

            <button type="button" id="evOverviewRefreshBtn" class="ev-btn ev-btn-ghost" title="Refresh overview">
                <i class="fi fi-rr-refresh"></i>
                <span>Refresh</span>
            </button>

            <a href="/dashboard/events/add/" class="ev-btn ev-btn-primary">
                <i class="fi fi-rr-add"></i>
                <span>Create Event</span>
            </a>
        </div>
    </div>

    <!-- 6 High-Density KPI Cards -->
    <div class="ev-kpi-grid">
        <a href="/dashboard/events/" class="ev-kpi-card is-indigo">
            <div class="ev-kpi-icon"><i class="fi fi-rr-calendar"></i></div>
            <div class="ev-kpi-body">
                <span class="ev-kpi-label">Total Events</span>
                <strong class="ev-kpi-value" id="evKpiTotalEvents">--</strong>
                <span class="ev-kpi-sub"><span id="evKpiDraftEvents">0</span> drafts / <span id="evKpiCategories">0</span> categories</span>
            </div>
        </a>

        <a href="/dashboard/events/?status=upcoming" class="ev-kpi-card is-blue">
            <div class="ev-kpi-icon"><i class="fi fi-rr-calendar-clock"></i></div>
            <div class="ev-kpi-body">
                <span class="ev-kpi-label">Upcoming Workshops</span>
                <strong class="ev-kpi-value" id="evKpiUpcomingEvents">--</strong>
                <span class="ev-kpi-sub"><span id="evKpiPublishedEvents">0</span> live on storefront</span>
            </div>
        </a>

        <a href="/dashboard/events/bookings/" class="ev-kpi-card is-purple">
            <div class="ev-kpi-icon"><i class="fi fi-rr-ticket"></i></div>
            <div class="ev-kpi-body">
                <span class="ev-kpi-label">Total Registrations</span>
                <strong class="ev-kpi-value" id="evKpiTotalBookings">--</strong>
                <span class="ev-kpi-sub"><span id="evKpiConfirmedBookings">0</span> confirmed / <span id="evKpiPendingBookings">0</span> pending</span>
            </div>
        </a>

        <a href="/dashboard/events/bookings/?status=confirmed" class="ev-kpi-card is-amber">
            <div class="ev-kpi-icon"><i class="fi fi-rr-users-alt"></i></div>
            <div class="ev-kpi-body">
                <span class="ev-kpi-label">Seats Booked</span>
                <strong class="ev-kpi-value" id="evKpiAttendees">--</strong>
                <span class="ev-kpi-sub"><span id="evKpiAvailSeats">0</span> seats remaining</span>
            </div>
        </a>

        <a href="/dashboard/events/bookings/?status=confirmed" class="ev-kpi-card is-emerald">
            <div class="ev-kpi-icon"><i class="fi fi-rr-indian-rupee-sign"></i></div>
            <div class="ev-kpi-body">
                <span class="ev-kpi-label">Event Revenue</span>
                <strong class="ev-kpi-value" id="evKpiRevenue">--</strong>
                <span class="ev-kpi-sub">Verified ticket &amp; order collections</span>
            </div>
        </a>

        <a href="/dashboard/leads/list/" class="ev-kpi-card is-rose">
            <div class="ev-kpi-icon"><i class="fi fi-rr-comment-alt"></i></div>
            <div class="ev-kpi-body">
                <span class="ev-kpi-label">Event Enquiries</span>
                <strong class="ev-kpi-value" id="evKpiEnquiries">--</strong>
                <span class="ev-kpi-sub">Group &amp; private booking requests</span>
            </div>
        </a>
    </div>

    <!-- Quick Action Navigation Strip -->
    <div class="ev-quick-strip">
        <a href="/dashboard/events/" class="ev-quick-pill"><i class="fi fi-rr-apps-sort"></i> Manage Events Catalog</a>
        <a href="/dashboard/events/categories/" class="ev-quick-pill"><i class="fi fi-rr-tags"></i> Event Categories</a>
        <a href="/dashboard/events/bookings/" class="ev-quick-pill"><i class="fi fi-rr-list-check"></i> Attendee Check-In &amp; Bookings</a>
        <a href="/dashboard/appearance/?type=themes" class="ev-quick-pill"><i class="fi fi-rr-browser"></i> Storefront Appearance</a>
        <a href="/dashboard/setting/payments/" class="ev-quick-pill"><i class="fi fi-rr-credit-card"></i> Payment Gateways</a>
    </div>

    <!-- Analytics Charts Row -->
    <div class="ev-charts-row">
        <div class="ev-card ev-chart-wide">
            <div class="ev-card-head">
                <div>
                    <h3><i class="fi fi-rr-chart-histogram"></i> Registrations &amp; Revenue Trend</h3>
                    <p>Ticket volume and confirmed collections over the selected timeframe</p>
                </div>
            </div>
            <div class="ev-chart-canvas-wrap">
                <canvas id="evTrendChart"></canvas>
            </div>
        </div>

        <div class="ev-card ev-chart-side">
            <div class="ev-card-head">
                <div>
                    <h3><i class="fi fi-rr-chart-pie-alt"></i> Events by Category</h3>
                    <p>Distribution across scheduled &amp; published tracks</p>
                </div>
            </div>
            <div class="ev-chart-canvas-wrap">
                <canvas id="evCategoryChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Operational Tables Row -->
    <div class="ev-tables-row">
        <!-- Upcoming Workshops Table -->
        <div class="ev-card">
            <div class="ev-card-head">
                <div>
                    <h3><i class="fi fi-rr-calendar-star"></i> Upcoming &amp; Featured Events</h3>
                    <p>Next scheduled gatherings and live seat inventory</p>
                </div>
                <a href="/dashboard/events/" class="ev-link-more">View All <i class="fi fi-rr-angle-small-right"></i></a>
            </div>
            <div class="ev-table-responsive">
                <table class="ev-table">
                    <thead>
                        <tr>
                            <th>Event</th>
                            <th>Date &amp; Venue</th>
                            <th>Fee</th>
                            <th>Seats Left</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody id="evOverviewUpcomingBody">
                        <tr>
                            <td colspan="5" class="ev-empty-cell">Loading upcoming events...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Recent Ticket Bookings Table -->
        <div class="ev-card">
            <div class="ev-card-head">
                <div>
                    <h3><i class="fi fi-rr-ticket"></i> Recent Ticket Bookings</h3>
                    <p>Latest registrations and payment states</p>
                </div>
                <a href="/dashboard/events/bookings/" class="ev-link-more">View All <i class="fi fi-rr-angle-small-right"></i></a>
            </div>
            <div class="ev-table-responsive">
                <table class="ev-table">
                    <thead>
                        <tr>
                            <th>Order</th>
                            <th>Attendee</th>
                            <th>Event</th>
                            <th>Amount</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody id="evOverviewBookingsBody">
                        <tr>
                            <td colspan="5" class="ev-empty-cell">Loading recent bookings...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
