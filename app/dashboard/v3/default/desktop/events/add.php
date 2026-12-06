<?php

/**
 * V3 Dedicated Create / Edit Event SPA Page
 * Route: /dashboard/events/add/
 * File: app/dashboard/v3/default/desktop/events/add.php
 */
?>
<div class="ev-dash-wrapper" id="evEventAddApp">
    <div class="ev-header-bar">
        <div class="ev-header-left">
            <div class="ev-header-icon">
                <i class="fi fi-rr-calendar-plus"></i>
            </div>
            <div class="ev-header-titles">
                <h1 id="evAddPageHeading">Add New Event</h1>
                <p>Configure event details, rich content, ticket inventory, schedule, and SEO metadata.</p>
            </div>
        </div>
        <div class="ev-header-actions">
            <a href="/dashboard/events/" class="ev-btn ev-btn-ghost">
                <i class="fi fi-rr-arrow-small-left"></i>
                <span>Back to Events</span>
            </a>
        </div>
    </div>

    <form id="evEventStandaloneForm" enctype="multipart/form-data" autocomplete="off">
        <?php include __DIR__ . '/_form_fields.php'; ?>
    </form>
</div>
