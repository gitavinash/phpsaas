<?php
$isSocialVideoHubActive = (defined('ENABLE_SOCIAL_VIDEO_HUB') && (ENABLE_SOCIAL_VIDEO_HUB == '1' || ENABLE_SOCIAL_VIDEO_HUB === 1 || ENABLE_SOCIAL_VIDEO_HUB === 'true'));
?>
<!-- Full-screen "More" panel for Event Management Software -->
<div id="morePanel" class="more-panel" aria-hidden="true" role="dialog" aria-modal="true">
    <div class="more-header">
        <button id="moreClose" class="more-close" aria-label="Close">✕</button>
        <h3>Event Hub Menu</h3>
    </div>

    <div class="more-scroller">
        <!-- EVENTS & WORKSHOPS -->
        <div class="more-section is-inventory">
            <h4>Event Hub <small>Workshops, Bookings &amp; Coupons</small></h4>
            <div class="more-row">
                <div class="more-grid">
                    <a href="/dashboard/" class="more-item">
                        <i class="fi fi-rr-apps"></i><span>Overview</span>
                    </a>
                    <a href="/dashboard/events/" class="more-item">
                        <i class="fi fi-rr-calendar"></i><span>All Events</span>
                    </a>
                    <a href="/dashboard/events/add/" class="more-item">
                        <i class="fi fi-rr-add"></i><span>Create Event</span>
                    </a>
                    <a href="/dashboard/coupon/?type=list&amp;status=all" class="more-item">
                        <i class="fi fi-rr-badge-percent"></i><span>Coupons</span>
                    </a>
                </div>
            </div>
        </div>

        <!-- BOOKINGS & ATTENDEES -->
        <div class="more-section is-operations">
            <h4>Bookings &amp; Seats <small>Registrations &amp; Check-In</small></h4>
            <div class="more-row">
                <div class="more-grid">
                    <a href="/dashboard/events/bookings/" class="more-item">
                        <i class="fi fi-rr-ticket"></i><span>All Bookings</span>
                    </a>
                    <a href="/dashboard/events/bookings/?status=confirmed" class="more-item">
                        <i class="fi fi-rr-check-circle"></i><span>Confirmed</span>
                    </a>
                    <a href="/dashboard/events/bookings/?status=pending" class="more-item">
                        <i class="fi fi-rr-hourglass-end"></i><span>Pending</span>
                    </a>
                    <a href="/dashboard/events/bookings/?status=completed" class="more-item">
                        <i class="fi fi-rr-badge-check"></i><span>Checked-In</span>
                    </a>
                </div>
            </div>
        </div>

        <!-- AUDIENCE & CRM -->
        <div class="more-section is-business">
            <h4>Audience &amp; CRM <small>Enquiries &amp; Subscribers</small></h4>
            <div class="more-row">
                <div class="more-grid">
                    <a href="/dashboard/leads/list/" class="more-item">
                        <i class="fi fi-rr-users-alt"></i><span>Enquiries</span>
                    </a>
                    <a href="/dashboard/subscribers/list/" class="more-item">
                        <i class="fi fi-rr-envelope"></i><span>Newsletter</span>
                    </a>
                </div>
            </div>
        </div>

        <!-- CMS & STOREFRONT -->
        <div class="more-section is-business">
            <h4>CMS &amp; Storefront <small>Pages, Media &amp; Appearance</small></h4>
            <div class="more-row">
                <div class="more-grid">
                    <a href="/dashboard/page/?type=list" class="more-item">
                        <i class="fi fi-rr-document"></i><span>Pages</span>
                    </a>
                    <a href="/dashboard/media/?type=list" class="more-item">
                        <i class="fi fi-rr-picture"></i><span>Media</span>
                    </a>
                    <a href="/dashboard/blog/" class="more-item">
                        <i class="fi fi-rr-edit"></i><span>Blog</span>
                    </a>
                    <a href="/dashboard/appearance/?type=themes" class="more-item">
                        <i class="fi fi-rr-palette"></i><span>Appearance</span>
                    </a>
                    <a href="/dashboard/policy/" class="more-item">
                        <i class="fi fi-rr-shield-check"></i><span>Policies</span>
                    </a>
                    <a href="/dashboard/integration/social_video_hub/" class="more-item <?php echo ($isSocialVideoHubActive ? '' : 'is-hidden'); ?>" data-aside-plugin="social_video_hub">
                        <i class="fi fi-rr-play-alt"></i><span>Video Hub</span>
                    </a>
                </div>
            </div>
        </div>

        <!-- SYSTEM & INTEGRATIONS -->
        <?php if (isset($site_access_type) && $site_access_type === 'administrator') { ?>
        <div class="more-section is-account">
            <h4>Settings &amp; Integrations <small>Workspace configuration</small></h4>
            <div class="more-row">
                <div class="more-grid">
                    <a href="/dashboard/users/" class="more-item">
                        <i class="fi fi-rr-user"></i><span>Team</span>
                    </a>
                    <a href="/dashboard/integration/" class="more-item">
                        <i class="fi fi-rr-plug-alt"></i><span>Integrations</span>
                    </a>
                    <a href="/dashboard/setting/" class="more-item">
                        <i class="fi fi-rr-settings"></i><span>Settings</span>
                    </a>
                    <a href="/dashboard/setting/payments/" class="more-item">
                        <i class="fi fi-rr-credit-card"></i><span>Payments</span>
                    </a>
                </div>
            </div>
        </div>
        <?php } ?>
    </div>

    <div class="more-footer">
        <a href="/logout/?redirect_url=<?php echo ACTIVE_URL . ((isset($site_access_type) && $site_access_type == 'customer') ? '&authby=mobile' : '') ?>"
            class="logout-btn" aria-label="Log out">
            <i class="fi-rr-power"></i>
            <span>Log out</span>
        </a>
    </div>
</div>

<!-- Bottom Navigation (mobile only) -->
<nav class="bottom-nav" role="navigation" aria-label="Primary">
    <a href="/dashboard/" class="bn-item <?php echo (ADMIN_BASE_URL == '/') ? 'active' : ''; ?>">
        <i class="fi-rr-home"></i><span>Home</span>
    </a>
    <a href="/dashboard/events/" class="bn-item <?php echo (strpos(ADMIN_BASE_URL, '/events/') !== false && strpos(ADMIN_BASE_URL, '/bookings') === false) ? 'active' : ''; ?>">
        <i class="fi fi-rr-calendar"></i><span>Events</span>
    </a>
    <a href="/dashboard/events/bookings/" class="bn-item <?php echo (strpos(ADMIN_BASE_URL, '/bookings') !== false) ? 'active' : ''; ?>">
        <i class="fi fi-rr-ticket"></i><span>Bookings</span>
    </a>
    <button type="button" class="bn-item bn-more" id="moreOpen" aria-haspopup="dialog" aria-controls="morePanel">
        <i class="fi-rr-apps"></i><span>More</span>
    </button>
</nav>
