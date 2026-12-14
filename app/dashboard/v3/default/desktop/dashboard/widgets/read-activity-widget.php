<?php
/**
 * Dashboard V3 Widget: Live Customer Read Activity (Email & WhatsApp)
 * Path: /app/dashboard/v3/default/desktop/dashboard/widgets/read-activity-widget.php
 */
?>
<div class="v3-read-widget-card" id="v3ReadActivityWidget">
    <div class="v3-read-widget-header">
        <div class="v3-read-widget-title-wrap">
            <div class="v3-read-widget-title-icon">
                <i class="fi fi-rr-eye"></i>
            </div>
            <div>
                <h3 class="v3-read-widget-title">Customer Read Activity</h3>
                <p class="v3-read-widget-subtitle">Real-time notifications when leads read your emails or WhatsApp messages</p>
            </div>
        </div>

        <div class="v3-read-widget-controls">
            <button type="button" class="v3-read-notif-tab is-active" data-channel="all">
                All <span class="v3-read-notif-tab-count" id="v3WidgetCountAll">0</span>
            </button>
            <button type="button" class="v3-read-notif-tab" data-channel="email">
                Email <span class="v3-read-notif-tab-count" id="v3WidgetCountEmail">0</span>
            </button>
            <button type="button" class="v3-read-notif-tab" data-channel="whatsapp">
                WhatsApp <span class="v3-read-notif-tab-count" id="v3WidgetCountWhatsapp">0</span>
            </button>

            <select id="v3ReadWidgetAgentFilter" class="v3-read-widget-agent-select is-hidden" aria-label="Filter read notifications by agent">
                <option value="all">All Agents</option>
            </select>

            <button type="button" class="v3-read-widget-btn" id="v3ReadWidgetMarkAllBtn" title="Mark all read alerts as seen">
                <i class="fi fi-rr-check-double"></i> <span>Mark Read</span>
            </button>
            <button type="button" class="v3-read-widget-btn" id="v3ReadWidgetRefreshBtn" title="Refresh read activity">
                <i class="fi fi-rr-refresh"></i>
            </button>
        </div>
    </div>

    <div class="v3-read-widget-body">
        <div class="v3-read-widget-grid" id="v3ReadWidgetGrid">
            <div class="v3-read-notif-empty">
                <i class="fi fi-rr-spinner"></i>
                <div>Loading recent read receipts...</div>
            </div>
        </div>
    </div>
</div>
