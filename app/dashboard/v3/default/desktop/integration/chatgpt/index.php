<div class="package-page-wrapper integration-plugin-wrapper" id="pluginChatgptApp">
    <!-- Header Banner -->
    <div class="package-header-bar">
        <div class="package-header-left">
            <div class="package-header-icon brand-chatgpt">
                <i class="fi fi-rr-sparkles"></i>
            </div>
            <div class="package-header-titles">
                <h2>Connect with ChatGPT API</h2>
                <p>Paste your own OpenAI ChatGPT API key to replace the default platform ChatGPT API key for AI itineraries and smart tools.</p>
            </div>
        </div>
        <div class="package-header-actions">
            <a href="/dashboard/integration/" class="btn-v3-action" data-tooltip="Back to All Integrations">
                <i class="fi fi-rr-arrow-left"></i> <span>All Integrations</span>
            </a>
        </div>
    </div>

    <!-- Two-Column Form & Details Layout -->
    <div class="v3-form-split-layout">
        <!-- Left: Configuration Form -->
        <div class="v3-form-main-col">
            <form id="pluginChatgptForm" class="v3-form-container" autocomplete="off" novalidate>
                <!-- Card 1: OpenAI API Key Credentials -->
                <div class="v3-card-section">
                    <div class="v3-card-header">
                        <div class="v3-card-header-icon emerald">
                            <i class="fi fi-rr-key"></i>
                        </div>
                        <div class="v3-card-header-text">
                            <h3>OpenAI / ChatGPT API Key</h3>
                            <p>Enable and paste your secret API key to route AI requests through your own OpenAI account.</p>
                        </div>
                        <div class="ms-auto v3-chatgpt-header-status">
                            <span class="v3-badge v3-badge-amber status-sm" id="chatgptKeySourceBadge">Using Default API</span>
                            <label class="v3-toggle-switch" title="Use Custom ChatGPT API Key">
                                <input type="checkbox" id="chatgptActiveToggle" name="enable_chatgpt_api" value="1">
                                <span class="v3-toggle-slider"></span>
                            </label>
                        </div>
                    </div>

                    <div class="v3-card-body">
                        <div class="v3-tips-box-emerald v3-chatgpt-info-banner">
                            <i class="fi fi-rr-shield-check"></i>
                            <div>
                                <strong>Automatic Key Replacement:</strong> Once enabled with a valid API key, your pasted OpenAI API key automatically replaces the existing default ChatGPT API key across your workspace. Turn the toggle off or click <em>Restore Default</em> anytime to revert.
                            </div>
                        </div>

                        <div class="v3-form-grid">
                            <!-- Custom ChatGPT API Key -->
                            <div class="v3-form-group span-2">
                                <label for="chatgptApiKey" class="v3-form-label">
                                    Your ChatGPT (OpenAI) API Key <span class="required">*</span>
                                </label>
                                <div class="v3-input-icon-wrap">
                                    <i class="fi fi-rr-lock input-icon"></i>
                                    <input type="password" id="chatgptApiKey" name="chatgpt_custom_api_key" class="v3-form-input pr-42 v3-mono-input" placeholder="Paste your OpenAI API key (e.g. sk-proj-...)" autocomplete="new-password">
                                    <button type="button" class="v3-input-action-btn" id="btnToggleChatgptKey" title="Show API key" aria-label="Toggle API key visibility">
                                        <i class="fi fi-rr-eye"></i>
                                    </button>
                                </div>
                                <span class="v3-field-hint" id="chatgptSavedKeyHint">Paste an API key generated from platform.openai.com. Leave disabled to continue using the default key.</span>
                            </div>

                            <!-- Model Selection -->
                            <div class="v3-form-group span-2">
                                <label for="chatgptModel" class="v3-form-label">
                                    Preferred ChatGPT Model
                                </label>
                                <div class="v3-input-icon-wrap">
                                    <i class="fi fi-rr-bolt input-icon"></i>
                                    <select id="chatgptModel" name="chatgpt_model" class="v3-form-input v3-form-select">
                                        <option value="gpt-4o-mini" selected>gpt-4o-mini (Recommended — Fast &amp; Cost-Effective)</option>
                                        <option value="gpt-4o">gpt-4o (High Reasoning &amp; Detail)</option>
                                        <option value="gpt-4.1-mini">gpt-4.1-mini (Balanced Speed &amp; Quality)</option>
                                        <option value="gpt-4.1">gpt-4.1 (Flagship Writing Quality)</option>
                                        <option value="gpt-4.1-nano">gpt-4.1-nano (Ultra-Fast)</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Form Action Footer -->
                <div class="v3-form-actions-bar">
                    <a href="/dashboard/integration/" class="v3-btn-secondary">
                        <i class="fi fi-rr-arrow-left"></i> Cancel
                    </a>
                    <div class="v3-chatgpt-action-group">
                        <button type="button" id="btnRestoreDefaultChatgpt" class="v3-btn-secondary v3-btn-restore-default is-hidden">
                            <i class="fi fi-rr-rotate-left"></i> <span>Restore Default Key</span>
                        </button>
                        <button type="submit" id="btnSaveChatgptPlugin" class="v3-btn-primary">
                            <i class="fi fi-rr-disk"></i> <span>Save ChatGPT Settings</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Right: Verification & Quick Setup Sidebar -->
        <div class="v3-form-sidebar-col">
            <div class="preview-card-sticky">
                <!-- Test Connection Card -->
                <div class="v3-card-section v3-card-p20 mb-16">
                    <div class="v3-sidebar-header-row">
                        <span class="v3-sidebar-header-badge">Connection Diagnostic</span>
                        <span class="v3-badge v3-badge-green status-sm" id="chatgptTestBadge">Ready to Verify</span>
                    </div>
                    <h4 class="v3-sidebar-box-title">Verify OpenAI API Key</h4>
                    <p class="v3-sidebar-desc mb-14">
                        Verify your pasted API key directly against OpenAI servers to confirm authentication and model access before saving.
                    </p>

                    <div class="v3-test-dispatch-wrap">
                        <button type="button" id="btnTestChatgptConnection" class="v3-btn-secondary w-full justify-center">
                            <i class="fi fi-rr-check-circle"></i> <span>Verify API Key</span>
                        </button>
                        <div id="chatgptTestFeedback"></div>
                    </div>
                </div>

                <!-- Quick Setup Guide Card -->
                <div class="v3-card-section v3-card-p20">
                    <h4 class="v3-sidebar-box-title mb-10">How to Connect Your Key</h4>
                    <div class="v3-provider-list">
                        <div class="v3-provider-card">
                            <strong class="v3-provider-name">1. Generate OpenAI Secret Key</strong>
                            <span class="v3-provider-meta">Open platform.openai.com/api-keys and create a new secret key (starts with sk-).</span>
                        </div>
                        <div class="v3-provider-card">
                            <strong class="v3-provider-name">2. Paste &amp; Verify</strong>
                            <span class="v3-provider-meta">Paste your key in the field on the left and click Verify API Key to test access.</span>
                        </div>
                        <div class="v3-provider-card">
                            <strong class="v3-provider-name">3. Save &amp; Replace Default</strong>
                            <span class="v3-provider-meta">Click Save ChatGPT Settings. Your key immediately replaces the default ChatGPT API key.</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
