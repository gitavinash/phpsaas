<?php

/**
 * V3 AI Landing Page Studio SPA View
 * Path: /app/dashboard/v3/default/desktop/integration/landing_page_builder/index.php
 * Route: /dashboard/integration/landing_page_builder/
 * Strict V3 Rule: External CSS and External JS only, zero inline code, zero SQL queries.
 */

$isLpbActive = (defined('ENABLE_LANDING_PAGE_BUILDER') && (ENABLE_LANDING_PAGE_BUILDER == '1' || ENABLE_LANDING_PAGE_BUILDER === 1 || ENABLE_LANDING_PAGE_BUILDER === 'true'));
$initialView = isset($_GET['tab']) ? strtolower(trim((string) $_GET['tab'])) : 'pages';
if (!in_array($initialView, ['studio', 'pages', 'themes'], true)) {
    $initialView = 'pages';
}
$brandDefault = defined('SITE_NAME') ? (string) SITE_NAME : '';
$siteThemeColor = '#4f46e5';
if (defined('SITE_THEME_COLOUR')) {
    $rawThemeHex = trim((string) SITE_THEME_COLOUR);
    if (preg_match('/^#[0-9a-fA-F]{6}$/', $rawThemeHex)) {
        $siteThemeColor = strtolower($rawThemeHex);
    } elseif (preg_match('/^#[0-9a-fA-F]{3}$/', $rawThemeHex)) {
        $siteThemeColor = strtolower('#' . $rawThemeHex[1] . $rawThemeHex[1] . $rawThemeHex[2] . $rawThemeHex[2] . $rawThemeHex[3] . $rawThemeHex[3]);
    }
}
?>

<div class="ev-dash-wrapper lpb-wrapper" id="pluginLandingPageBuilderApp" data-initial-tab="<?php echo htmlspecialchars($initialView, ENT_QUOTES, 'UTF-8'); ?>" data-default-brand="<?php echo htmlspecialchars($brandDefault, ENT_QUOTES, 'UTF-8'); ?>" data-site-theme-color="<?php echo htmlspecialchars($siteThemeColor, ENT_QUOTES, 'UTF-8'); ?>">

    <!-- ================================================================
         1. DASHBOARD HUB VIEW (Saved Pages & Theme Library)
         ================================================================ -->
    <div class="lpb-hub-view" id="lpbHubView">
        <!-- Top Header -->
        <div class="ev-header-bar lpb-header-bar">
            <div class="ev-header-left">
                <div class="ev-header-icon lpb-header-icon">
                    <i class="fi fi-rr-magic-wand"></i>
                </div>
                <div class="ev-header-titles">
                    <h1>AI Landing Pages</h1>
                    <p>Build landing pages with AI chat, save reusable themes, publish live, or export HTML &amp; ZIP.</p>
                </div>
            </div>

            <div class="ev-header-actions">
                <a href="/dashboard/integration/chatgpt/" class="lpb-ai-pill" id="lpbAiStatusPill" title="Manage AI API settings">
                    <i class="fi fi-rr-sparkles"></i>
                    <span id="lpbAiStatusText">Checking AI...</span>
                </a>

                <label for="lpbPluginToggle" class="ev-checkbox-label lpb-sidebar-toggle-pill">
                    <input type="checkbox" id="lpbPluginToggle" <?php echo ($isLpbActive ? 'checked' : ''); ?>>
                    <span>Show in Sidebar</span>
                </label>

                <a href="/dashboard/integration/" class="ev-btn ev-btn-ghost">
                    <i class="fi fi-rr-arrow-small-left"></i>
                    <span>Integrations</span>
                </a>

                <button type="button" id="lpbNewPageBtn" class="ev-btn ev-btn-primary lpb-btn-new-hero">
                    <i class="fi fi-rr-add"></i>
                    <span>New Landing Page</span>
                </button>
            </div>
        </div>

        <!-- Compact KPI Strip -->
        <div class="ev-kpi-grid ev-kpi-grid-4">
            <div class="ev-kpi-card is-indigo">
                <div class="ev-kpi-icon"><i class="fi fi-rr-browser"></i></div>
                <div class="ev-kpi-body">
                    <span class="ev-kpi-label">Saved Pages</span>
                    <strong class="ev-kpi-value" id="lpbStatTotalPages">0</strong>
                </div>
            </div>
            <div class="ev-kpi-card is-emerald">
                <div class="ev-kpi-icon"><i class="fi fi-rr-globe"></i></div>
                <div class="ev-kpi-body">
                    <span class="ev-kpi-label">Published Live</span>
                    <strong class="ev-kpi-value" id="lpbStatPublished">0</strong>
                </div>
            </div>
            <div class="ev-kpi-card is-purple">
                <div class="ev-kpi-icon"><i class="fi fi-rr-palette"></i></div>
                <div class="ev-kpi-body">
                    <span class="ev-kpi-label">Theme Library</span>
                    <strong class="ev-kpi-value" id="lpbStatThemes">0</strong>
                </div>
            </div>
            <div class="ev-kpi-card is-amber">
                <div class="ev-kpi-icon"><i class="fi fi-rr-eye"></i></div>
                <div class="ev-kpi-body">
                    <span class="ev-kpi-label">Total Views</span>
                    <strong class="ev-kpi-value" id="lpbStatViews">0</strong>
                </div>
            </div>
        </div>

        <!-- Hub Tabs -->
        <div class="lpb-tabs-bar">
            <div class="lpb-tabs-group" id="lpbWorkspaceTabs">
                <button type="button" class="lpb-tab-btn active" data-lpb-tab="pages">
                    <i class="fi fi-rr-folder"></i>
                    <span>Saved Pages</span>
                    <span class="lpb-tab-count" id="lpbTabCountPages">0</span>
                </button>
                <button type="button" class="lpb-tab-btn" data-lpb-tab="themes">
                    <i class="fi fi-rr-palette"></i>
                    <span>Theme Library</span>
                    <span class="lpb-tab-count" id="lpbTabCountThemes">0</span>
                </button>
            </div>

            <button type="button" class="ev-btn ev-btn-ghost" id="lpbOpenLastStudioBtn">
                <i class="fi fi-rr-magic-wand"></i>
                <span>Open AI Studio</span>
            </button>
        </div>

        <!-- HUB TAB 1: SAVED PAGES LIBRARY -->
        <section class="lpb-tab-pane active" id="lpbPanePages">
            <div class="lpb-panel-card">
                <div class="lpb-library-toolbar">
                    <div class="ev-search-wrap">
                        <i class="fi fi-rr-search"></i>
                        <input type="search" id="lpbSearchPagesInput" class="ev-search-input" placeholder="Search saved landing pages by title, slug, or prompt...">
                    </div>
                    <div class="lpb-filter-pills" id="lpbPagesStatusFilter">
                        <button type="button" class="lpb-pill active" data-filter="all">All</button>
                        <button type="button" class="lpb-pill" data-filter="published">Published</button>
                        <button type="button" class="lpb-pill" data-filter="draft">Drafts</button>
                    </div>
                </div>
                <div class="lpb-pages-grid" id="lpbSavedPagesGrid">
                    <!-- Rendered dynamically -->
                </div>
            </div>
        </section>

        <!-- HUB TAB 2: THEME LIBRARY -->
        <section class="lpb-tab-pane" id="lpbPaneThemes">
            <div class="lpb-themes-layout">
                <div class="lpb-panel-card">
                    <div class="lpb-panel-head">
                        <h3><i class="fi fi-rr-palette"></i> Saved &amp; Starter Themes</h3>
                        <span class="lpb-panel-sub">Reuse design palettes, fonts, and AI style guidelines across landing pages</span>
                    </div>
                    <div class="lpb-themes-catalog" id="lpbThemeLibraryGrid">
                        <!-- Rendered dynamically -->
                    </div>
                </div>

                <div class="lpb-panel-card">
                    <div class="lpb-panel-head">
                        <h3 id="lpbThemeFormTitle"><i class="fi fi-rr-add"></i> Create Custom Theme</h3>
                        <span class="lpb-panel-sub">Save reusable theme presets for your workspace</span>
                    </div>
                    <form id="lpbThemeEditorForm" class="lpb-form-body" autocomplete="off">
                        <input type="hidden" id="lpbThemeEditId" value="">
                        <div class="lpb-field">
                            <label for="lpbThemeNameInput">Theme Name <span class="required">*</span></label>
                            <input type="text" id="lpbThemeNameInput" class="v3-form-input" placeholder="e.g. Brand Emerald Editorial">
                        </div>
                        <div class="lpb-field">
                            <label for="lpbThemeCategoryInput">Category</label>
                            <select id="lpbThemeCategoryInput" class="v3-form-input v3-form-select">
                                <option value="custom">Custom Brand</option>
                                <option value="saas">SaaS / Tech</option>
                                <option value="travel">Travel &amp; Hospitality</option>
                                <option value="leadgen">Lead Generation</option>
                                <option value="product">Product Launch</option>
                                <option value="event">Event / Webinar</option>
                            </select>
                        </div>
                        <div class="lpb-field">
                            <label for="lpbThemeDescInput">Short Description</label>
                            <input type="text" id="lpbThemeDescInput" class="v3-form-input" placeholder="Describe the look &amp; feel...">
                        </div>
                        <div class="lpb-color-grid">
                            <div class="lpb-color-item">
                                <label for="lpbThemePrimary">Primary</label>
                                <input type="color" id="lpbThemePrimary" value="<?php echo htmlspecialchars($siteThemeColor, ENT_QUOTES, 'UTF-8'); ?>">
                            </div>
                            <div class="lpb-color-item">
                                <label for="lpbThemeSecondary">Dark</label>
                                <input type="color" id="lpbThemeSecondary" value="#0f172a">
                            </div>
                            <div class="lpb-color-item">
                                <label for="lpbThemeAccent">Accent</label>
                                <input type="color" id="lpbThemeAccent" value="#06b6d4">
                            </div>
                            <div class="lpb-color-item">
                                <label for="lpbThemeBg">Surface</label>
                                <input type="color" id="lpbThemeBg" value="#ffffff">
                            </div>
                            <div class="lpb-color-item">
                                <label for="lpbThemeText">Text</label>
                                <input type="color" id="lpbThemeText" value="#0f172a">
                            </div>
                        </div>
                        <div class="lpb-field-row">
                            <div class="lpb-field">
                                <label for="lpbThemeHeadingFont">Heading Font</label>
                                <select id="lpbThemeHeadingFont" class="v3-form-input v3-form-select">
                                    <option value="Plus Jakarta Sans">Plus Jakarta Sans</option>
                                    <option value="Inter">Inter</option>
                                    <option value="Playfair Display">Playfair Display</option>
                                    <option value="Space Grotesk">Space Grotesk</option>
                                    <option value="Outfit">Outfit</option>
                                    <option value="Poppins">Poppins</option>
                                </select>
                            </div>
                            <div class="lpb-field">
                                <label for="lpbThemeBodyFont">Body Font</label>
                                <select id="lpbThemeBodyFont" class="v3-form-input v3-form-select">
                                    <option value="Inter">Inter</option>
                                    <option value="Plus Jakarta Sans">Plus Jakarta Sans</option>
                                    <option value="DM Sans">DM Sans</option>
                                    <option value="Poppins">Poppins</option>
                                    <option value="Lora">Lora</option>
                                </select>
                            </div>
                        </div>
                        <div class="lpb-field">
                            <label for="lpbThemeStylePromptInput">AI Design Guidelines</label>
                            <textarea id="lpbThemeStylePromptInput" class="v3-form-input lpb-textarea" rows="3" placeholder="e.g. Use rounded 14px cards, clean whitespace, and bold contrast hero sections..."></textarea>
                        </div>
                        <div class="lpb-theme-form-actions">
                            <button type="button" id="lpbThemeResetBtn" class="ev-btn ev-btn-ghost">Reset</button>
                            <button type="submit" id="lpbThemeSaveBtn" class="ev-btn ev-btn-primary">
                                <i class="fi fi-rr-disk"></i> Save Theme
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </section>
    </div>

    <!-- ================================================================
         2. FULL-SCREEN TWO-COLUMN STUDIO (26% Chat / 74% Preview & Code)
         ================================================================ -->
    <div class="lpb-fullscreen-studio is-hidden" id="lpbFullscreenStudio">
        <!-- Studio Top Bar -->
        <div class="lpb-fs-topbar">
            <div class="lpb-fs-top-left">
                <button type="button" class="lpb-fs-back-btn" id="lpbExitStudioBtn" title="Back to Saved Pages">
                    <i class="fi fi-rr-arrow-small-left"></i>
                    <span>Pages</span>
                </button>

                <div class="lpb-fs-title-wrap">
                    <input type="text" id="lpbTitleInput" class="lpb-fs-title-input" placeholder="Untitled Landing Page...">
                    <span class="lpb-status-chip" id="lpbEditingStatus">draft</span>
                    <span class="lpb-unsaved-dot is-hidden" id="lpbUnsavedBadge">Unsaved</span>
                </div>
            </div>

            <div class="lpb-fs-top-center">
                <div class="lpb-stage-modes" id="lpbStageViewModes">
                    <button type="button" class="lpb-mode-btn active" data-stage-mode="preview">
                        <i class="fi fi-rr-eye"></i> Preview
                    </button>
                    <button type="button" class="lpb-mode-btn" data-stage-mode="html">
                        <i class="fi fi-rr-code-simple"></i> HTML
                    </button>
                    <button type="button" class="lpb-mode-btn" data-stage-mode="css">
                        <i class="fi fi-rr-palette"></i> CSS
                    </button>
                    <button type="button" class="lpb-mode-btn" data-stage-mode="js">
                        <i class="fi fi-rr-bolt"></i> JS
                    </button>
                </div>

                <div class="lpb-viewport-switcher" id="lpbViewportSwitcher">
                    <button type="button" class="lpb-vp-btn active" data-viewport="desktop" title="Desktop">
                        <i class="fi fi-rr-computer"></i>
                    </button>
                    <button type="button" class="lpb-vp-btn" data-viewport="tablet" title="Tablet">
                        <i class="fi fi-rr-tablet"></i>
                    </button>
                    <button type="button" class="lpb-vp-btn" data-viewport="mobile" title="Mobile">
                        <i class="fi fi-rr-mobile-notch"></i>
                    </button>
                </div>
            </div>

            <div class="lpb-fs-top-right">
                <button type="button" class="ev-btn ev-btn-ghost" id="lpbStudioNewChatBtn" title="Start a fresh landing page">
                    <i class="fi fi-rr-add"></i>
                    <span>New</span>
                </button>
                <button type="button" class="ev-btn ev-btn-ghost" id="lpbSavePageBtn" disabled>
                    <i class="fi fi-rr-disk"></i>
                    <span>Save</span>
                </button>
                <button type="button" class="ev-btn ev-btn-ghost" id="lpbPublishToggleBtn" disabled>
                    <i class="fi fi-rr-globe"></i>
                    <span>Publish</span>
                </button>
                <button type="button" class="ev-btn ev-btn-ghost" id="lpbDownloadHtmlBtn" disabled title="Download single HTML file">
                    <i class="fi fi-rr-download"></i>
                    <span>HTML</span>
                </button>
                <button type="button" class="ev-btn ev-btn-primary" id="lpbDownloadZipBtn" disabled title="Download HTML + CSS + JS ZIP bundle">
                    <i class="fi fi-rr-folder-download"></i>
                    <span>Download ZIP</span>
                </button>
            </div>
        </div>

        <!-- Two-Column Full-Screen Body -->
        <div class="lpb-fs-split">
            <!-- LEFT COLUMN (27%): AI Chat Prompt Sidebar -->
            <div class="lpb-fs-chat-col">
                <!-- Chat Column Header + Compact Theme/Settings Drawer Toggle -->
                <div class="lpb-chat-head">
                    <div class="lpb-chat-head-title">
                        <span class="lpb-chat-bot-icon"><i class="fi fi-rr-sparkles"></i></span>
                        <div>
                            <strong>AI Page Builder</strong>
                            <span id="lpbChatActiveThemeLabel">Theme: SaaS Modern Indigo</span>
                        </div>
                    </div>
                    <button type="button" class="lpb-mini-btn" id="lpbToggleStudioOptionsBtn" title="Theme, Form &amp; SEO Options">
                        <i class="fi fi-rr-settings-sliders"></i>
                        <span>Options</span>
                    </button>
                </div>

                <!-- Collapsible Theme / Form / SEO Drawer inside Left Column -->
                <div class="lpb-chat-options-drawer is-hidden" id="lpbChatOptionsDrawer">
                    <div class="lpb-drawer-head">
                        <strong>Theme, Form &amp; SEO</strong>
                        <button type="button" class="lpb-link-btn" id="lpbOpenSaveThemeFromTokensBtn">
                            <i class="fi fi-rr-bookmark"></i> Save Style
                        </button>
                    </div>

                    <div class="lpb-field">
                        <label>Visual Theme</label>
                        <div class="lpb-theme-picker-grid" id="lpbThemePickerGrid">
                            <!-- Rendered dynamically -->
                        </div>
                    </div>

                    <div class="lpb-color-grid">
                        <div class="lpb-color-item">
                            <label for="lpbTokenPrimary">Primary</label>
                            <input type="color" id="lpbTokenPrimary" value="<?php echo htmlspecialchars($siteThemeColor, ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                        <div class="lpb-color-item">
                            <label for="lpbTokenSecondary">Dark</label>
                            <input type="color" id="lpbTokenSecondary" value="#0f172a">
                        </div>
                        <div class="lpb-color-item">
                            <label for="lpbTokenAccent">Accent</label>
                            <input type="color" id="lpbTokenAccent" value="#06b6d4">
                        </div>
                        <div class="lpb-color-item">
                            <label for="lpbTokenBg">Surface</label>
                            <input type="color" id="lpbTokenBg" value="#ffffff">
                        </div>
                        <div class="lpb-color-item">
                            <label for="lpbTokenText">Text</label>
                            <input type="color" id="lpbTokenText" value="#0f172a">
                        </div>
                    </div>

                    <div class="lpb-field-row">
                        <div class="lpb-field">
                            <label for="lpbTokenHeadingFont">Heading Font</label>
                            <select id="lpbTokenHeadingFont" class="v3-form-input v3-form-select">
                                <option value="Plus Jakarta Sans">Plus Jakarta Sans</option>
                                <option value="Inter">Inter</option>
                                <option value="Playfair Display">Playfair Display</option>
                                <option value="Space Grotesk">Space Grotesk</option>
                                <option value="Outfit">Outfit</option>
                                <option value="Poppins">Poppins</option>
                                <option value="DM Sans">DM Sans</option>
                                <option value="Manrope">Manrope</option>
                            </select>
                        </div>
                        <div class="lpb-field">
                            <label for="lpbTokenBodyFont">Body Font</label>
                            <select id="lpbTokenBodyFont" class="v3-form-input v3-form-select">
                                <option value="Inter">Inter</option>
                                <option value="Plus Jakarta Sans">Plus Jakarta Sans</option>
                                <option value="DM Sans">DM Sans</option>
                                <option value="Poppins">Poppins</option>
                                <option value="Manrope">Manrope</option>
                                <option value="Lora">Lora</option>
                            </select>
                        </div>
                    </div>

                    <div class="lpb-field-row">
                        <div class="lpb-field">
                            <label for="lpbBrandInput">Brand</label>
                            <input type="text" id="lpbBrandInput" class="v3-form-input" value="<?php echo htmlspecialchars($brandDefault, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Brand name">
                        </div>
                        <div class="lpb-field">
                            <label for="lpbCtaInput">Primary CTA</label>
                            <input type="text" id="lpbCtaInput" class="v3-form-input" value="Get Free Quote" placeholder="CTA button">
                        </div>
                    </div>

                    <div class="lpb-field">
                        <label for="lpbWebFormSelect">Attach CRM Web Form</label>
                        <select id="lpbWebFormSelect" class="v3-form-input v3-form-select">
                            <option value="">None (AI-generated CTA only)</option>
                        </select>
                    </div>

                    <div class="lpb-field-row">
                        <div class="lpb-field">
                            <label for="lpbSlugInput">Public Slug</label>
                            <input type="text" id="lpbSlugInput" class="v3-form-input" placeholder="auto-slug">
                        </div>
                        <div class="lpb-field">
                            <label for="lpbMetaTitleInput">SEO Title</label>
                            <input type="text" id="lpbMetaTitleInput" class="v3-form-input" placeholder="Auto SEO title">
                        </div>
                    </div>

                    <div class="lpb-field">
                        <label for="lpbAudienceInput">Target Audience</label>
                        <input type="text" id="lpbAudienceInput" class="v3-form-input" placeholder="e.g. Families &amp; founders">
                    </div>

                    <div class="lpb-field">
                        <label>Sections</label>
                        <div class="lpb-sections-chips" id="lpbSectionChips">
                            <label class="lpb-chip-check"><input type="checkbox" value="Hero" checked><span>Hero</span></label>
                            <label class="lpb-chip-check"><input type="checkbox" value="Trust Bar" checked><span>Trust</span></label>
                            <label class="lpb-chip-check"><input type="checkbox" value="Features" checked><span>Features</span></label>
                            <label class="lpb-chip-check"><input type="checkbox" value="How It Works" checked><span>Steps</span></label>
                            <label class="lpb-chip-check"><input type="checkbox" value="Pricing / Packages"><span>Pricing</span></label>
                            <label class="lpb-chip-check"><input type="checkbox" value="Testimonials" checked><span>Reviews</span></label>
                            <label class="lpb-chip-check"><input type="checkbox" value="FAQ" checked><span>FAQ</span></label>
                            <label class="lpb-chip-check"><input type="checkbox" value="CTA Footer" checked><span>Footer</span></label>
                        </div>
                    </div>
                </div>

                <!-- Scrollable Chat History Feed -->
                <div class="lpb-chat-messages" id="lpbChatMessages">
                    <!-- Rendered dynamically -->
                </div>

                <!-- Bottom Quick Suggestions + Custom Chat Composer -->
                <div class="lpb-chat-composer-wrap">
                    <div class="lpb-chat-suggestions">
                        <div class="lpb-chat-sugg-head">
                            <span id="lpbChatSuggTitle">Quick Prompt Ideas</span>
                            <span class="lpb-hint-inline">Click to use</span>
                        </div>
                        <div class="lpb-chat-sugg-list" id="lpbChatSuggestionsList">
                            <!-- Rendered dynamically based on New vs Refine state -->
                        </div>
                    </div>

                    <form id="lpbChatForm" class="lpb-chat-composer" autocomplete="off">
                        <textarea id="lpbChatPromptInput" class="lpb-chat-textarea" rows="3" placeholder="Describe the landing page you want to build (or ask AI to edit the current page)..."></textarea>
                        <div class="lpb-chat-composer-bar">
                            <span class="lpb-chat-hint">Enter to build · Shift+Enter new line</span>
                            <button type="submit" id="lpbChatSendBtn" class="ev-btn ev-btn-primary lpb-chat-send-btn">
                                <i class="fi fi-rr-paper-plane"></i>
                                <span id="lpbChatSendLabel">Build Page</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- RIGHT COLUMN (73%): Preview, Code Inspector & Download -->
            <div class="lpb-fs-preview-col">
                <!-- Published Live URL Bar -->
                <div class="lpb-live-url-bar is-hidden" id="lpbLiveUrlBar">
                    <span class="lpb-live-badge"><i class="fi fi-rr-bullet"></i> Live</span>
                    <input type="text" id="lpbLiveUrlInput" class="lpb-live-url-input" readonly>
                    <button type="button" class="lpb-mini-btn" id="lpbCopyLiveUrlBtn">
                        <i class="fi fi-rr-copy"></i> Copy
                    </button>
                    <a href="#" target="_blank" rel="noopener" class="lpb-mini-btn" id="lpbOpenLiveUrlLink">
                        <i class="fi fi-rr-arrow-up-right-from-square"></i> Open
                    </a>
                </div>

                <!-- Stage Canvas -->
                <div class="lpb-stage-body">
                    <!-- AI Generating Shimmer Overlay -->
                    <div class="lpb-generating-overlay is-hidden" id="lpbGeneratingOverlay">
                        <div class="lpb-gen-loader-card">
                            <div class="lpb-gen-pulse"><i class="fi fi-rr-sparkles"></i></div>
                            <h4 id="lpbGeneratingHeading">Designing Your Landing Page</h4>
                            <p id="lpbGeneratingSubtext">Crafting layout, responsive CSS, and conversion copy...</p>
                            <div class="lpb-gen-progress-track"><div class="lpb-gen-progress-bar"></div></div>
                        </div>
                    </div>

                    <!-- Guided Empty State (New Page) -->
                    <div class="lpb-empty-stage" id="lpbEmptyStage">
                        <div class="lpb-empty-icon"><i class="fi fi-rr-magic-wand"></i></div>
                        <h3>Start Building Your Landing Page</h3>
                        <p>Write a prompt in the chat on the left or pick a blueprint below—AI will build the responsive HTML, CSS, and interactive preview here.</p>
                        <div class="lpb-empty-starters">
                            <button type="button" class="lpb-empty-starter-card" data-starter="travel">
                                <span class="lpb-es-badge">Travel</span>
                                <strong>Luxury Holiday Offer</strong>
                                <span>Itinerary highlights &amp; quote CTA</span>
                            </button>
                            <button type="button" class="lpb-empty-starter-card" data-starter="saas">
                                <span class="lpb-es-badge">SaaS</span>
                                <strong>Software Product Launch</strong>
                                <span>Hero, features bento &amp; pricing</span>
                            </button>
                            <button type="button" class="lpb-empty-starter-card" data-starter="webinar">
                                <span class="lpb-es-badge">Event</span>
                                <strong>Live Webinar Registration</strong>
                                <span>Speakers, agenda &amp; seat booking</span>
                            </button>
                            <button type="button" class="lpb-empty-starter-card" data-starter="lead">
                                <span class="lpb-es-badge">Lead Gen</span>
                                <strong>Ad Campaign Funnel</strong>
                                <span>Split hero &amp; instant inquiry form</span>
                            </button>
                        </div>
                    </div>

                    <!-- Browser Chrome Preview -->
                    <div class="lpb-preview-wrap is-hidden" id="lpbPreviewWrap">
                        <div class="lpb-browser-frame is-desktop" id="lpbBrowserFrame">
                            <div class="lpb-browser-bar">
                                <div class="lpb-browser-dots">
                                    <span class="is-red"></span>
                                    <span class="is-amber"></span>
                                    <span class="is-green"></span>
                                </div>
                                <div class="lpb-browser-url" id="lpbBrowserUrl">/lp/preview/</div>
                                <button type="button" class="lpb-browser-refresh" id="lpbRefreshPreviewBtn" title="Refresh preview">
                                    <i class="fi fi-rr-refresh"></i>
                                </button>
                            </div>
                            <iframe id="lpbPreviewFrame" class="lpb-preview-iframe" sandbox="allow-scripts allow-forms" title="Landing Page Live Preview"></iframe>
                        </div>
                    </div>

                    <!-- Code Viewers with Copy & Download Bar -->
                    <div class="lpb-code-wrap is-hidden" id="lpbCodeWrapHtml">
                        <div class="lpb-code-header">
                            <span>index.html (Body Markup)</span>
                            <button type="button" class="lpb-code-copy-btn js-lpb-copy-code" data-target="lpbCodeHtml">
                                <i class="fi fi-rr-copy"></i> Copy HTML
                            </button>
                        </div>
                        <textarea id="lpbCodeHtml" class="lpb-code-editor" spellcheck="false" placeholder="HTML body markup..."></textarea>
                    </div>
                    <div class="lpb-code-wrap is-hidden" id="lpbCodeWrapCss">
                        <div class="lpb-code-header">
                            <span>styles.css</span>
                            <button type="button" class="lpb-code-copy-btn js-lpb-copy-code" data-target="lpbCodeCss">
                                <i class="fi fi-rr-copy"></i> Copy CSS
                            </button>
                        </div>
                        <textarea id="lpbCodeCss" class="lpb-code-editor" spellcheck="false" placeholder="CSS styles..."></textarea>
                    </div>
                    <div class="lpb-code-wrap is-hidden" id="lpbCodeWrapJs">
                        <div class="lpb-code-header">
                            <span>script.js</span>
                            <button type="button" class="lpb-code-copy-btn js-lpb-copy-code" data-target="lpbCodeJs">
                                <i class="fi fi-rr-copy"></i> Copy JS
                            </button>
                        </div>
                        <textarea id="lpbCodeJs" class="lpb-code-editor" spellcheck="false" placeholder="Optional JavaScript..."></textarea>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
