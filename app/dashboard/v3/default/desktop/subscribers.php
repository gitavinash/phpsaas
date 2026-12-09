<?php

/**
 * V3 Newsletter Hub View
 * Path: /app/dashboard/v3/default/desktop/subscribers.php
 * Route: /dashboard/subscribers/
 */

?>

<div class="v3-sb-wrapper" id="v3SubscribersHubApp">
    <div class="v3-sb-header-bar">
        <div class="v3-sb-header-left">
            <div class="v3-sb-header-icon">
                <i class="fi fi-rr-envelope"></i>
            </div>
            <div>
                <h1>Newsletter &amp; Audience</h1>
                <p>Track confirmed email opt-ins, verify pending subscribers, and export mailing lists</p>
            </div>
        </div>
        <div class="v3-sb-header-actions">
            <a href="/dashboard/subscribers/list/" class="ev-btn ev-btn-primary">
                <i class="fi fi-rr-users"></i>
                <span>Open Subscriber List</span>
            </a>
        </div>
    </div>

    <div class="v3-sb-hub-grid">
        <a href="/dashboard/subscribers/list/" class="v3-sb-hub-card">
            <div class="v3-sb-kpi-ico is-brand"><i class="fi fi-rr-users"></i></div>
            <div class="v3-sb-hub-meta">
                <h3>All Subscribers</h3>
                <p>Browse every newsletter sign-up, filter by date, and export CSV lists</p>
            </div>
            <strong class="v3-sb-hub-count" id="sbHubTotal">--</strong>
        </a>

        <a href="/dashboard/subscribers/list/?status=1" class="v3-sb-hub-card">
            <div class="v3-sb-kpi-ico is-emerald"><i class="fi fi-rr-check-circle"></i></div>
            <div class="v3-sb-hub-meta">
                <h3>Confirmed Subscribers</h3>
                <p>Double opt-in verified contacts ready for email campaigns</p>
            </div>
            <strong class="v3-sb-hub-count" id="sbHubConfirmed">--</strong>
        </a>

        <a href="/dashboard/subscribers/list/?status=2" class="v3-sb-hub-card">
            <div class="v3-sb-kpi-ico is-amber"><i class="fi fi-rr-hourglass-end"></i></div>
            <div class="v3-sb-hub-meta">
                <h3>Pending Verification</h3>
                <p>Sign-ups awaiting confirmation link click or manual approval</p>
            </div>
            <strong class="v3-sb-hub-count" id="sbHubPending">--</strong>
        </a>
    </div>
</div>
