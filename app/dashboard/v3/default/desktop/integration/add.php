<?php

/**
 * V3 Plugin Marketplace Page
 * Path: /app/dashboard/v3/default/desktop/integration/add.php
 * Route: /dashboard/integration/add/
 */

$isDmRole = (isset($site_access_type) && strtolower((string) $site_access_type) === 'digital_marketing');
?>

<div class="package-page-wrapper integration-page-wrapper" id="integrationMarketplaceApp" data-role="<?php echo $isDmRole ? 'digital_marketing' : 'administrator'; ?>">
    <div class="integration-sticky-top-bar">
        <div class="package-header-bar integration-header-bar">
            <div class="package-header-left">
                <div class="package-header-icon integration-header-icon">
                    <i class="fi fi-rr-apps-add"></i>
                </div>
                <div class="package-header-titles">
                    <h2>Plugin Marketplace</h2>
                    <p>Discover and activate integrations to extend lead capture, messaging, automation, and payments.</p>
                </div>
            </div>
            <div class="package-header-actions">
                <div class="integration-search-box">
                    <i class="fi fi-rr-search"></i>
                    <input type="search" id="marketplaceSearchInput" placeholder="Search plugins by name, category, feature..." class="integration-search-input" autocomplete="off">
                </div>
                <a href="/dashboard/integration/" class="btn-integration-outline">
                    <i class="fi fi-rr-apps-sort"></i>
                    <span>Installed Plugins</span>
                </a>
            </div>
        </div>

        <div class="integration-toolbar-row">
            <div class="integration-category-tabs" id="marketplaceCategoryTabs">
                <button type="button" class="integration-cat-tab active" data-category="all">
                    <i class="fi fi-rr-apps"></i> All Plugins
                </button>
                <button type="button" class="integration-cat-tab" data-category="leadgen">
                    <i class="fi fi-rr-bullseye-arrow"></i> Lead Gen &amp; Ads
                </button>
                <button type="button" class="integration-cat-tab" data-category="content">
                    <i class="fi fi-rr-play-alt"></i> Content &amp; Media
                </button>
                <button type="button" class="integration-cat-tab" data-category="messaging">
                    <i class="fi fi-rr-messages"></i> Messaging &amp; Email
                </button>
                <?php if (!$isDmRole) { ?>
                    <button type="button" class="integration-cat-tab" data-category="payments">
                        <i class="fi fi-rr-credit-card"></i> Payments &amp; Banking
                    </button>
                <?php } ?>
                <button type="button" class="integration-cat-tab" data-category="developer">
                    <i class="fi fi-rr-plug-connection"></i> Developer &amp; Automation
                </button>
            </div>
        </div>
    </div>

    <div class="integration-cards-grid" id="marketplacePluginsGrid">
        <div class="integration-list-loading integration-grid-loading">
            <i class="fi fi-rr-spinner"></i>
            <span>Loading Plugin Marketplace...</span>
        </div>
    </div>
</div>
