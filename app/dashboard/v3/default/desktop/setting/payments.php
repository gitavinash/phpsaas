<?php

/**
 * V3 Payment Gateways & Collections Configuration Hub
 * Route: /dashboard/setting/payments/
 * File: app/dashboard/v3/default/desktop/setting/payments.php
 */
?>
<div class="ev-dash-wrapper" id="evPaymentsApp">
    <div class="ev-header-bar">
        <div class="ev-header-left">
            <div class="ev-header-icon">
                <i class="fi fi-rr-credit-card"></i>
            </div>
            <div class="ev-header-titles">
                <h1>Payment Gateway Configuration</h1>
                <p>Activate and configure online payment gateways, UPI QR collections, and checkout keys.</p>
            </div>
        </div>

        <div class="ev-header-actions">
            <a href="/dashboard/setting/" class="ev-btn ev-btn-ghost">
                <i class="fi fi-rr-arrow-small-left"></i>
                <span>Back to Settings</span>
            </a>
            <a href="/dashboard/setting/banking/" class="ev-btn ev-btn-primary">
                <i class="fi fi-rr-bank"></i>
                <span>Bank Accounts &amp; UPI</span>
            </a>
        </div>
    </div>

    <div class="ev-card ev-pg-notice">
        <i class="fi fi-rr-info"></i>
        <span>Only one online payment gateway can be active at checkout at a time (UPI QR can remain active alongside any gateway). Activating a gateway automatically switches checkout routing.</span>
    </div>

    <div class="ev-pg-grid" id="evPaymentsGrid">
        <div class="ev-card ev-empty-cell">Loading payment gateways...</div>
    </div>
</div>
