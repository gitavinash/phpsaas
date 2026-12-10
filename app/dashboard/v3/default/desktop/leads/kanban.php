<?php

/**
 * V3 Lead Pipeline Kanban Workspace
 * File: app/dashboard/v3/default/desktop/leads/kanban.php
 * Workspace Compliant: External CSS/JS, site-customizable status boards, pipeline switcher (List/Kanban), Add Lead CTA.
 */

if (isset($site_access_type) && $site_access_type === 'digital_marketing') {
    header("Location: /dashboard/integration/facebook/");
    exit;
}

$userRole       = strtolower(isset($site_access_type) ? $site_access_type : (defined('USER_TYPE') ? USER_TYPE : ''));
$isCallingAgent = ($userRole === 'agent' || $userRole === 'calling_agent' || $userRole === 'sales_executive');

$loggedInUsername = '';
if (!empty($_COOKIE['user_name'])) {
    $loggedInUsername = trim((string)base64_decode($_COOKIE['user_name']));
}
if (empty($loggedInUsername) && !empty($_SESSION['user_name'])) {
    $loggedInUsername = trim((string)$_SESSION['user_name']);
}
if (empty($loggedInUsername) && !empty($_SESSION['user_username'])) {
    $loggedInUsername = trim((string)$_SESSION['user_username']);
}
$siteName = defined('SITE_NAME') ? SITE_NAME : 'Our Team';
$appSlug  = defined('SITE_APP') ? strtolower(trim((string) SITE_APP)) : '';
$isTravelKanban = in_array($appSlug, ['travel', 'aleya', 'holidays', 'hm', 'hms', 'flight_booking'], true);

if ($isTravelKanban) {
    $kanbanBoards = [
        ['id' => 0,  'label' => 'New Leads',            'icon' => 'fi-rr-sparkles',             'col' => 'col-fresh',          'default' => true],
        ['id' => 2,  'label' => 'Assigned',             'icon' => 'fi-rr-user-time',            'col' => 'col-assigned',       'default' => true],
        ['id' => 3,  'label' => 'Follow Up',            'icon' => 'fi-rr-phone-call',           'col' => 'col-followup',       'default' => true],
        ['id' => 9,  'label' => 'Itinerary Sent',       'icon' => 'fi-rr-paper-plane',          'col' => 'col-itinerary',      'default' => true],
        ['id' => 6,  'label' => 'Payment Req.',         'icon' => 'fi-rr-credit-card',          'col' => 'col-payment',        'default' => true],
        ['id' => 1,  'label' => 'Confirmed',            'icon' => 'fi-rr-check-circle',         'col' => 'col-confirmed',      'default' => true],
        ['id' => 19, 'label' => 'Contacted',            'icon' => 'fi-rr-phone-call',           'col' => 'col-contacted',      'default' => false],
        ['id' => 20, 'label' => 'Requirement Collected','icon' => 'fi-rr-clipboard-list-check', 'col' => 'col-requirement',    'default' => false],
        ['id' => 23, 'label' => 'Quotation Sent',       'icon' => 'fi-rr-paper-plane',          'col' => 'col-quote-sent',     'default' => false],
        ['id' => 25, 'label' => 'Negotiation',          'icon' => 'fi-rr-comments',             'col' => 'col-negotiation',    'default' => false],
        ['id' => 10, 'label' => 'Quotation Approved',   'icon' => 'fi-rr-badge-check',          'col' => 'col-quote-approved', 'default' => false],
        ['id' => 26, 'label' => 'On Hold',              'icon' => 'fi-rr-pause-circle',         'col' => 'col-on-hold',        'default' => false],
        ['id' => 27, 'label' => 'Nurture',              'icon' => 'fi-rr-seedling',             'col' => 'col-nurture',        'default' => false],
        ['id' => 28, 'label' => 'Not Interested',       'icon' => 'fi-rr-thumbs-down',          'col' => 'col-not-interested', 'default' => false],
        ['id' => 17, 'label' => 'Lost',                 'icon' => 'fi-rr-cross',                'col' => 'col-lost',           'default' => false],
        ['id' => 16, 'label' => 'Cancelled',            'icon' => 'fi-rr-circle-cross',         'col' => 'col-cancelled',      'default' => false],
    ];
} else {
    $kanbanBoards = [
        ['id' => 0,  'label' => 'New Enquiries',  'icon' => 'fi-rr-sparkles',     'col' => 'col-fresh',          'default' => true],
        ['id' => 2,  'label' => 'Assigned',       'icon' => 'fi-rr-user-time',    'col' => 'col-assigned',       'default' => true],
        ['id' => 19, 'label' => 'Contacted',      'icon' => 'fi-rr-phone-call',   'col' => 'col-contacted',      'default' => true],
        ['id' => 3,  'label' => 'Follow Up',      'icon' => 'fi-rr-comment',      'col' => 'col-followup',       'default' => true],
        ['id' => 1,  'label' => 'Confirmed',      'icon' => 'fi-rr-check-circle', 'col' => 'col-confirmed',      'default' => true],
        ['id' => 26, 'label' => 'On Hold',        'icon' => 'fi-rr-pause-circle', 'col' => 'col-on-hold',        'default' => false],
        ['id' => 28, 'label' => 'Not Interested', 'icon' => 'fi-rr-thumbs-down',  'col' => 'col-not-interested', 'default' => false],
        ['id' => 17, 'label' => 'Lost',           'icon' => 'fi-rr-cross',        'col' => 'col-lost',           'default' => false],
        ['id' => 5,  'label' => 'Duplicate',      'icon' => 'fi-rr-copy',         'col' => 'col-duplicate',      'default' => false],
        ['id' => 16, 'label' => 'Cancelled',      'icon' => 'fi-rr-circle-cross', 'col' => 'col-cancelled',      'default' => false],
    ];
}
?>
<div class="package-page-wrapper leads-page-wrapper leads-kanban-page-wrapper<?php echo $isCallingAgent ? ' kanban-calling-agent' : ''; ?>" id="kanbanApp" data-user-role="<?php echo htmlspecialchars($userRole, ENT_QUOTES); ?>" data-user-name="<?php echo htmlspecialchars($loggedInUsername ?: 'Our Team', ENT_QUOTES); ?>" data-site-name="<?php echo htmlspecialchars($siteName, ENT_QUOTES); ?>" data-site-app="<?php echo htmlspecialchars($appSlug, ENT_QUOTES); ?>">
    <!-- Header Banner -->
    <div class="package-header-bar">
        <div class="package-header-left">
            <div class="package-header-icon sky">
                <i class="fi fi-rr-apps"></i>
            </div>
            <div class="package-header-titles">
                <h2>Lead Pipeline Kanban Workspace</h2>
                <p>Interactive real-time drag &amp; drop enquiry management pipeline</p>
            </div>
        </div>
        <div class="package-header-actions">
            <!-- Real-time Kanban Search Box -->
            <div class="kanban-search-box">
                <span class="kanban-search-icon">
                    <i class="fi fi-rr-search"></i>
                </span>
                <input type="text" class="kanban-search-input" id="kanbanSearchInput" placeholder="Search leads by name, phone, subject...">
                <button type="button" class="kanban-search-clear-btn" id="kanbanSearchClearBtn" title="Clear search">&times;</button>
            </div>

            <!-- Customize Visible Status Boards -->
            <div class="kanban-boards-config-wrap" id="kanbanBoardsConfigWrap">
                <button type="button" class="btn-kanban-boards" id="btnCustomizeKanbanBoards" aria-expanded="false" title="Show or hide status boards for this site">
                    <i class="fi fi-rr-settings-sliders"></i>
                    <span>Boards</span>
                </button>

                <div class="kanban-boards-popover is-hidden" id="kanbanBoardsPopover" role="dialog" aria-label="Customize Kanban Status Boards">
                    <div class="kanban-boards-popover-head">
                        <div>
                            <h4>Customize Status Boards</h4>
                            <p>Show or hide boards for this site</p>
                        </div>
                        <button type="button" class="btn-kanban-boards-reset" id="btnResetKanbanBoards">Reset</button>
                    </div>
                    <div class="kanban-boards-popover-list" id="kanbanBoardsPopoverList">
                        <?php foreach ($kanbanBoards as $kb):
                            if ($isCallingAgent && $kb['id'] === 0) continue;
                            $checkedAttr = $kb['default'] ? 'checked' : '';
                        ?>
                        <label class="kanban-board-toggle-row" data-status="<?php echo (int) $kb['id']; ?>">
                            <span class="kb-board-label-wrap">
                                <span class="kb-dot <?php echo htmlspecialchars($kb['col'], ENT_QUOTES); ?>"></span>
                                <span class="kb-board-name"><?php echo htmlspecialchars($kb['label'], ENT_QUOTES); ?></span>
                            </span>
                            <span class="kb-switch">
                                <input type="checkbox" class="kanban-board-visibility-toggle" value="<?php echo (int) $kb['id']; ?>" <?php echo $checkedAttr; ?>>
                                <span class="kb-switch-slider"></span>
                            </span>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- View Switcher (List vs Kanban) -->
            <div class="leads-pipeline-toggle">
                <a href="/dashboard/leads/list/" class="leads-view-tab" title="Switch to Table List View">
                    <i class="fi fi-rr-list"></i> <span>List</span>
                </a>
                <a href="/dashboard/leads/kanban/" class="leads-view-tab active" title="Kanban Board View">
                    <i class="fi fi-rr-apps"></i> <span>Kanban</span>
                </a>
            </div>

            <?php if (!isset($site_access_type) || $site_access_type !== 'digital_marketing'): ?>
                <!-- Primary Add Lead CTA Button -->
                <a href="/dashboard/leads/add/" class="btn-add-pkg-v3" title="Add New Lead">
                    <i class="fi fi-rr-plus"></i> <span>Add New Lead</span>
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Kanban Workspace Grid -->
    <div class="kanban-widget-wrapper kanban-workspace-page<?php echo $isCallingAgent ? ' kanban-calling-agent' : ''; ?>" id="kanbanWidgetWrapper">
        <div class="kanban-columns-grid">
            <?php foreach ($kanbanBoards as $kb):
                if ($isCallingAgent && $kb['id'] === 0) continue;
                $hiddenClass = $kb['default'] ? '' : ' is-board-hidden';
            ?>
            <div class="kanban-column <?php echo htmlspecialchars($kb['col'], ENT_QUOTES); ?><?php echo $hiddenClass; ?>" data-status="<?php echo (int) $kb['id']; ?>">
                <div class="kanban-column-header">
                    <span class="kanban-column-title"><i class="fi <?php echo htmlspecialchars($kb['icon'], ENT_QUOTES); ?>"></i> <?php echo htmlspecialchars($kb['label'], ENT_QUOTES); ?></span>
                    <span class="kanban-count-pill" id="kanban-count-<?php echo (int) $kb['id']; ?>">0</span>
                </div>
                <div class="kanban-cards-container" id="kanban-container-<?php echo (int) $kb['id']; ?>" data-status="<?php echo (int) $kb['id']; ?>">
                    <div class="kanban-empty-drop-zone"><img src="<?php echo IMG_LIBRARY ?>icons8/dots-loader.gif" alt="Loading..."></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php require_once dirname(__DIR__) . '/templates/whatsapp/device_connect_modal.php'; ?>
