/**
 * V3 Integration Hub & Plugin Controller
 * Path: /app/dashboard/v3/default/desktop/assets/js/integration.js
 */
(function (factory) {
  if (typeof window.jQuery !== "undefined") {
    factory(window.jQuery);
  } else {
    document.addEventListener("DOMContentLoaded", function () {
      if (typeof window.jQuery !== "undefined") {
        factory(window.jQuery);
      }
    });
  }
})(function ($) {
  "use strict";

  window.V3Integration = {
    activeCategory: "all",
    searchQuery: "",
    installedStatus: "all",
    installedCategory: "all",
    installedQuery: "",
    marketplaceCategory: "all",
    marketplaceQuery: "",
    pluginsCatalog: [],
    eventsBound: false,

    esc: function (str) {
      return String(str == null ? "" : str)
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#39;");
    },

    init: function () {
      this.initInstalledHub();
      this.initMarketplaceHub();
      this.initPluginForms();
      this.initFacebookPagesOverview();
      this.initFacebookPageForms();
      this.initFacebookFormLeads();
      this.initSocialVideoHub();

      if (!this.eventsBound) {
        this.bindGlobalEvents();
        this.eventsBound = true;
      }
    },

    getBrandBoxClass: function (slug) {
      const map = {
        facebook: "brand-facebook",
        google_ads: "brand-google",
        web_forms: "brand-web-forms",
        social_video_hub: "brand-web-forms",
        landing_page_builder: "brand-chatgpt",
        whatsapp_web: "brand-whatsapp",
        smtp: "brand-smtp",
        razorpay: "brand-razorpay",
        phonepe: "brand-phonepe",
        cashfree: "brand-cashfree",
        payu: "brand-payu",
        instamojo: "brand-instamojo",
        sabpaisa: "brand-sabpaisa",
        worldline: "brand-worldline",
        phi_commerce: "brand-phicommerce",
        upi: "brand-upi",
        webhooks: "brand-webhooks",
        workflows: "brand-workflows",
        chatgpt: "brand-chatgpt",
      };
      return map[slug] || "brand-web-forms";
    },

    renderBrandInner: function (plugin) {
      const slug = plugin.slug || "";
      const wideSlugs = ["cashfree", "payu", "instamojo", "sabpaisa", "worldline", "phi_commerce"];
      if (plugin.icon_url) {
        const cls = wideSlugs.includes(slug) ? ' class="brand-logo-wide"' : "";
        return '<img src="' + this.esc(plugin.icon_url) + '" alt="' + this.esc(plugin.title) + '"' + cls + ">";
      }
      if (slug === "social_video_hub") {
        return '<i class="fi fi-rr-play-alt"></i>';
      }
      if (slug === "landing_page_builder") {
        return '<i class="fi fi-rr-magic-wand"></i>';
      }
      if (slug === "workflows") {
        return '<i class="fi fi-rr-workflow"></i>';
      }
      return '<i class="fi fi-rr-plug-connection"></i>';
    },

    // -------------------------------------------------------------
    // 1A. Default Overview — Installed Plugins List (/dashboard/integration/)
    // -------------------------------------------------------------
    initInstalledHub: function () {
      const $app = $("#integrationInstalledApp");
      if (!$app.length) return;

      this.installedStatus = "all";
      this.installedCategory = "all";
      this.installedQuery = "";
      $("#installedSearchInput").val("");
      $("#installedCategoryFilter").val("all");
      $("#installedStatusTabs .ev-tab-btn").removeClass("active").filter('[data-status="all"]').addClass("active");

      this.fetchPluginsCatalog();
    },

    // -------------------------------------------------------------
    // 1B. Marketplace — Add New Plugins (/dashboard/integration/add/)
    // -------------------------------------------------------------
    initMarketplaceHub: function () {
      const $app = $("#integrationMarketplaceApp");
      if (!$app.length) return;

      this.marketplaceCategory = "all";
      this.marketplaceQuery = "";
      $("#marketplaceSearchInput").val("");
      $("#marketplaceCategoryTabs .integration-cat-tab").removeClass("active").filter('[data-category="all"]').addClass("active");

      this.fetchPluginsCatalog();
    },

    fetchPluginsCatalog: function () {
      const self = this;
      $.ajax({
        url: "/api/v3/integration/",
        method: "GET",
        dataType: "json",
        success: function (res) {
          if (res && res.status === "success" && Array.isArray(res.plugins)) {
            self.pluginsCatalog = res.plugins;
            self.syncAllAsidePluginStates(res.plugins);
            self.renderInstalledList();
            self.renderMarketplaceGrid();
          }
        },
        error: function () {
          if ($("#installedPluginsList").length) {
            $("#installedPluginsList").html(
              '<div class="integration-list-loading"><i class="fi fi-rr-exclamation"></i><h4>Unable to load plugins</h4><p>Please refresh to try again.</p></div>'
            );
          }
          if ($("#marketplacePluginsGrid").length) {
            $("#marketplacePluginsGrid").html(
              '<div class="integration-list-loading integration-grid-loading"><i class="fi fi-rr-exclamation"></i><h4>Unable to load Marketplace</h4><p>Please refresh to try again.</p></div>'
            );
          }
        },
      });
    },

    renderInstalledList: function () {
      const $list = $("#installedPluginsList");
      if (!$list.length) return;

      const self = this;
      const installed = (this.pluginsCatalog || []).filter(function (p) {
        return !!p.is_installed;
      });

      const filtered = installed.filter(function (p) {
        if (self.installedStatus === "active" && !p.is_active) return false;
        if (self.installedStatus === "inactive" && p.is_active) return false;
        if (self.installedCategory !== "all" && p.category !== self.installedCategory) return false;
        if (self.installedQuery) {
          const hay = [p.title, p.description, p.category_name, (p.features || []).join(" ")].join(" ").toLowerCase();
          if (!hay.includes(self.installedQuery)) return false;
        }
        return true;
      });

      if (!filtered.length) {
        const isFiltered = self.installedStatus !== "all" || self.installedCategory !== "all" || self.installedQuery !== "";
        const msg = isFiltered
          ? "No installed plugins match your current filter or search."
          : "No plugins are currently active or configured on this workspace.";
        $list.html(
          '<div class="integration-list-loading">' +
            '<i class="fi fi-rr-plug-connection"></i>' +
            "<h4>No Matching Installed Plugins</h4>" +
            "<p>" + self.esc(msg) + "</p>" +
            '<a href="/dashboard/integration/add/" class="btn-integration-primary"><i class="fi fi-rr-add"></i><span>Browse Marketplace</span></a>' +
          "</div>"
        );
        return;
      }

      const rowsHtml = filtered
        .map(function (p) {
          const isActive = !!p.is_active;
          const statusCls = isActive ? "is-active" : "is-idle";
          const statusWord = isActive ? "Active" : "Inactive";
          const subStatus = isActive ? (p.status_label || "Connected") : (p.is_configured ? "Configured · Paused" : "Paused");

          const toggleBtn = isActive
            ? '<button type="button" class="btn-int-toggle is-deactivate" data-slug="' + self.esc(p.slug) + '" data-key="' + self.esc(p.toggle_key) + '" data-next="0">Deactivate</button>'
            : '<button type="button" class="btn-int-toggle is-activate" data-slug="' + self.esc(p.slug) + '" data-key="' + self.esc(p.toggle_key) + '" data-next="1">Activate</button>';

          return (
            '<div class="integration-list-row ' + (isActive ? "is-active-row" : "is-disabled") + '" data-slug="' + self.esc(p.slug) + '">' +
              '<div class="integration-list-plugin">' +
                '<div class="integration-brand-logo ' + self.getBrandBoxClass(p.slug) + '">' + self.renderBrandInner(p) + "</div>" +
                '<div class="integration-list-info">' +
                  '<div class="integration-list-title-row">' +
                    '<h3 class="integration-list-title">' + self.esc(p.title) + "</h3>" +
                    '<span class="integration-min-cat">' + self.esc(p.category_name || p.category) + "</span>" +
                  "</div>" +
                  '<p class="integration-list-desc">' + self.esc(p.description) + "</p>" +
                "</div>" +
              "</div>" +
              '<div class="integration-list-status-col">' +
                '<span class="integration-min-status ' + statusCls + '"><span class="integration-min-dot"></span>' + statusWord + "</span>" +
                '<span class="integration-list-substatus">' + self.esc(subStatus) + "</span>" +
              "</div>" +
              '<div class="integration-list-actions">' +
                '<a href="' + self.esc(p.config_url) + '" class="ev-btn ev-btn-ghost btn-int-mini">Configure</a>' +
                toggleBtn +
              "</div>" +
            "</div>"
          );
        })
        .join("");

      $list.html(rowsHtml);
    },

    renderMarketplaceGrid: function () {
      const $grid = $("#marketplacePluginsGrid");
      if (!$grid.length) return;

      const self = this;
      const filtered = (this.pluginsCatalog || []).filter(function (p) {
        if (self.marketplaceCategory !== "all" && p.category !== self.marketplaceCategory) return false;
        if (self.marketplaceQuery) {
          const hay = [p.title, p.description, p.category_name, (p.features || []).join(" ")].join(" ").toLowerCase();
          if (!hay.includes(self.marketplaceQuery)) return false;
        }
        return true;
      });

      if (!filtered.length) {
        $grid.html(
          '<div class="integration-list-loading integration-grid-loading">' +
            '<i class="fi fi-rr-search"></i>' +
            "<h4>No Plugins Found</h4>" +
            "<p>Try another keyword or clear your category filter to explore all plugins.</p>" +
          "</div>"
        );
        return;
      }

      const cardsHtml = filtered
        .map(function (p) {
          const isActive = !!p.is_active;
          const isInstalled = !!p.is_installed;
          const statePillCls = isActive ? "is-active" : (isInstalled ? "is-installed" : "is-available");
          const statePillText = isActive ? "Active" : (isInstalled ? "Installed" : "Available");

          const chips = (p.features || []).slice(0, 3)
            .map(function (f) {
              return '<span class="feature-chip"><i class="fi fi-rr-check"></i> ' + self.esc(f) + "</span>";
            })
            .join("");

          const actionHtml = isActive
            ? '<a href="' + self.esc(p.config_url) + '" class="btn-integration-primary"><span>Configure</span><i class="fi fi-rr-arrow-small-right"></i></a>'
            : '<button type="button" class="btn-int-toggle is-activate" data-slug="' + self.esc(p.slug) + '" data-key="' + self.esc(p.toggle_key) + '" data-next="1">' +
                '<i class="fi fi-rr-add"></i><span>' + (p.is_payment_gateway ? "Switch &amp; Activate" : (isInstalled ? "Activate" : "Install &amp; Activate")) + "</span>" +
              "</button>";

          return (
            '<div class="integration-card ' + (isActive ? "is-active-card" : "is-disabled") + '" data-category="' + self.esc(p.category) + '" data-slug="' + self.esc(p.slug) + '">' +
              '<div class="integration-card-header">' +
                '<div class="integration-brand-logo ' + self.getBrandBoxClass(p.slug) + '">' + self.renderBrandInner(p) + "</div>" +
                '<div class="integration-header-text">' +
                  '<h3 class="integration-title">' + self.esc(p.title) + "</h3>" +
                  '<span class="integration-card-pill">' + self.esc(p.category_name || p.category) + "</span>" +
                "</div>" +
                '<span class="integration-market-state-pill ' + statePillCls + '">' + statePillText + "</span>" +
              "</div>" +
              '<div class="integration-card-body">' +
                '<p class="integration-desc">' + self.esc(p.description) + "</p>" +
                (chips ? '<div class="integration-feature-chips">' + chips + "</div>" : "") +
              "</div>" +
              '<div class="integration-card-footer">' +
                '<div class="integration-status-pill ' + (isActive ? "is-active" : "is-idle") + '">' +
                  '<span class="status-pulse-dot"></span>' +
                  '<span class="status-text">' + self.esc(isActive ? (p.status_label || "Active") : "Not Active") + "</span>" +
                "</div>" +
                '<div class="integration-card-actions">' + actionHtml + "</div>" +
              "</div>" +
            "</div>"
          );
        })
        .join("");

      $grid.html(cardsHtml);
    },

    syncAllAsidePluginStates: function (plugins) {
      const self = this;
      (plugins || []).forEach(function (plugin) {
        self.updateAsidePluginState(plugin.slug, !!plugin.is_active, plugin.has_connected_device);
      });
    },

    updateAsidePluginState: function (slug, isActive, hasConnected) {
      const $asideItems = $('[data-aside-plugin="' + slug + '"]');
      if (isActive) {
        if (slug === "whatsapp_web" && hasConnected === false) {
          $asideItems.filter(".aside-setting-plugin").removeClass("plugin-item-disabled is-hidden").addClass("plugin-item-active");
        } else {
          $asideItems.removeClass("plugin-item-disabled is-hidden").addClass("plugin-item-active");
        }
      } else {
        $asideItems.removeClass("plugin-item-active").addClass("plugin-item-disabled is-hidden");
      }

      const activeSettingCount = $('.aside-setting-plugin.plugin-item-active:not(.is-hidden)').length;
      const $dividers = $('[data-aside-plugins-divider]');
      if ($dividers.length) {
        if (activeSettingCount > 0) {
          $dividers.removeClass("is-hidden");
        } else {
          $dividers.addClass("is-hidden");
        }
      }
    },

    togglePlugin: function (slug, key, isActive, callback) {
      const self = this;
      return $.ajax({
        url: "/api/v3/integration/",
        method: "POST",
        data: JSON.stringify({
          plugin_slug: slug,
          toggle_key: key,
          is_active: isActive ? 1 : 0,
        }),
        contentType: "application/json",
        dataType: "json",
        success: function (res) {
          if (res && res.status === "success") {
            self.updateAsidePluginState(slug, !!res.is_active, res.has_connected_device);
            if (Array.isArray(res.deactivated_slugs)) {
              res.deactivated_slugs.forEach(function (deactSlug) {
                self.updateAsidePluginState(deactSlug, false);
              });
            }
            self.showToast(res.msg || (isActive ? "Integration activated" : "Integration deactivated"), "success");
            if (typeof callback === "function") callback(true, res);
          } else {
            self.showToast(res.msg || "Failed to update integration state", "error");
            if (typeof callback === "function") callback(false, res);
          }
        },
        error: function () {
          self.showToast("Network error communicating with integrations API", "error");
          if (typeof callback === "function") callback(false);
        }
      });
    },

    bindGlobalEvents: function () {
      const self = this;

      // Installed Plugins — Status Tabs
      $(document).on("click", "#installedStatusTabs .ev-tab-btn", function () {
        $("#installedStatusTabs .ev-tab-btn").removeClass("active");
        $(this).addClass("active");
        self.installedStatus = $(this).attr("data-status") || "all";
        self.renderInstalledList();
      });

      // Installed Plugins — Category Select & Live Search
      $(document).on("change", "#installedCategoryFilter", function () {
        self.installedCategory = $(this).val() || "all";
        self.renderInstalledList();
      });

      $(document).on("input keyup", "#installedSearchInput", function () {
        self.installedQuery = ($(this).val() || "").toLowerCase().trim();
        self.renderInstalledList();
      });

      // Marketplace — Category Tabs & Live Search
      $(document).on("click", "#marketplaceCategoryTabs .integration-cat-tab", function () {
        $("#marketplaceCategoryTabs .integration-cat-tab").removeClass("active");
        $(this).addClass("active");
        self.marketplaceCategory = $(this).attr("data-category") || "all";
        self.renderMarketplaceGrid();
      });

      $(document).on("input keyup", "#marketplaceSearchInput", function () {
        self.marketplaceQuery = ($(this).val() || "").toLowerCase().trim();
        self.renderMarketplaceGrid();
      });

      // Activate / Deactivate / Install CTA Button (Installed List & Marketplace)
      $(document).on("click", ".btn-int-toggle", function (e) {
        e.preventDefault();
        const $btn = $(this);
        const slug = $btn.attr("data-slug") || "";
        const key = $btn.attr("data-key") || "";
        const nextActive = $btn.attr("data-next") === "1";
        if (!slug) return;

        $btn.prop("disabled", true);
        self.togglePlugin(slug, key, nextActive, function (ok) {
          $btn.prop("disabled", false);
          if (ok) {
            self.fetchPluginsCatalog();
          }
        });
      });
    },

    // -------------------------------------------------------------
    // 2. Individual Plugin Configuration Pages
    // -------------------------------------------------------------
    initPluginForms: function () {
      this.initWhatsappPlugin();
      this.initWhatsappWebPlugin();
      this.initSmtpPlugin();
      this.initGoogleAdsPlugin();
      this.initWebhooksPlugin();
      this.initChatgptPlugin();
      // Payment Gateways
      this.initRazorpayPlugin();
      this.initInstamojoPlugin();
      this.initSabpaisaPlugin();
      this.initPhonepePlugin();
      this.initWorldlinePlugin();
      this.initPayuPlugin();
      this.initPhiCommercePlugin();
      this.initCashfreePlugin();
      this.initUpiPlugin();
    },

    // WhatsApp
    initWhatsappPlugin: function () {
      const self = this;
      const $form = $("#pluginWhatsappForm");
      if (!$form.length) return;

      $.ajax({
        url: "/api/v3/integration/whatsapp/",
        method: "GET",
        dataType: "json",
        success: function (res) {
          if (res && res.status === "success" && res.data) {
            const d = res.data;
            $("#waActiveToggle").prop("checked", d.enable_whatsapp_business_api === "1");
            $("#waPhoneNumberId").val(d.whatsapp_phone_number_id || "");
            $("#waWabaId").val(d.whatsapp_waba_id || "");
            $("#waAccessToken").val(d.whatsapp_access_token || "");
            $("#waCompanyNumber").val(d.company_whatsapp_number || "");
            $("#waVerifyToken").val(d.whatsapp_webhook_verify_token || "isw_wa_verify");
            $("#waEvtEnquiry").prop("checked", d.company_whatsapp_enquiry_thank_you === "1");
            $("#waEvtPayment").prop("checked", d.company_whatsapp_payment_request === "1");
            $("#waEvtItinerary").prop("checked", d.company_whatsapp_itinerary_sent === "1");
          }
        },
      });

      $form.on("submit", function (e) {
        e.preventDefault();
        const $btn = $("#btnSaveWhatsappPlugin");
        $btn.prop("disabled", true).addClass("is-loading");

        const payload = {
          enable_whatsapp_business_api: $("#waActiveToggle").is(":checked") ? "1" : "0",
          whatsapp_phone_number_id: $("#waPhoneNumberId").val().trim(),
          whatsapp_waba_id: $("#waWabaId").val().trim(),
          whatsapp_access_token: $("#waAccessToken").val().trim(),
          company_whatsapp_number: $("#waCompanyNumber").val().trim(),
          company_whatsapp_enquiry_thank_you: $("#waEvtEnquiry").is(":checked") ? "1" : "0",
          company_whatsapp_payment_request: $("#waEvtPayment").is(":checked") ? "1" : "0",
          company_whatsapp_itinerary_sent: $("#waEvtItinerary").is(":checked") ? "1" : "0",
        };

        $.ajax({
          url: "/api/v3/integration/whatsapp/",
          method: "POST",
          data: JSON.stringify(payload),
          contentType: "application/json",
          dataType: "json",
          success: function (res) {
            $btn.prop("disabled", false).removeClass("is-loading");
            if (res && res.status === "success") {
              self.showToast(res.msg || "WhatsApp configuration saved.", "success");
            } else {
              self.showToast(res.msg || "Failed to save WhatsApp settings.", "error");
            }
          },
          error: function () {
            $btn.prop("disabled", false).removeClass("is-loading");
            self.showToast("Network error saving WhatsApp settings.", "error");
          },
        });
      });
    },

    // WhatsApp Web (QR Multi-Device)
    initWhatsappWebPlugin: function () {
      const self = this;
      const $app = $("#pluginWhatsappWebApp");
      if (!$app.length) return;

      let qrInterval = null;
      let countdown = 60;
      let statusPollInterval = null;
      let modalPollInterval = null;
      let modalCountdownInterval = null;
      let currentModalSessionId = null;
      let currentAgentSessionId = null;
      let stateDevices = [];
      let stateAgents = [];
      let stateDeviceLimit = 1;
      let stateDeviceCount = 0;
      let stateLimitReached = false;
      let isAdmin = false;

      // 1. Load Devices and Initial State
      function loadHubState() {
        $.ajax({
          url: "/api/v3/integration/whatsapp_web/?action=get_devices",
          method: "GET",
          dataType: "json",
          success: function (res) {
            if (res && res.status === "success") {
              isAdmin = !!res.is_admin;
              stateDevices = res.devices || [];
              stateAgents = res.agents || [];
              stateDeviceLimit = res.device_limit || 1;
              stateDeviceCount = res.device_count !== undefined ? res.device_count : stateDevices.length;
              stateLimitReached = res.limit_reached !== undefined ? res.limit_reached : (stateDeviceCount >= stateDeviceLimit);

              const isActive = !!res.is_active;
              $("#waWebActiveToggle").prop("checked", isActive);
              const hasConnectedDev = (res.has_connected_device !== undefined)
                ? !!res.has_connected_device
                : !!(stateDevices && stateDevices.some(function (d) {
                    return (d.status === "connected" || d.device_status === "connected");
                  }));
              self.updateAsidePluginState("whatsapp_web", isActive, hasConnectedDev);
              updateWaWebSectionsVisibility(isActive);

              if (isAdmin) {
                renderAdminView(res);
              } else {
                renderAgentView(res);
              }
            }
          }
        });

        // Also fetch configs for sync settings
        $.ajax({
          url: "/api/v3/integration/whatsapp_web/",
          method: "GET",
          dataType: "json",
          success: function (res) {
            if (res && res.status === "success" && res.data) {
              const d = res.data;
              $("#waWebSyncIncoming").prop("checked", d.whatsapp_web_sync_incoming === "1");
              $("#waWebAutoCreateLead").prop("checked", d.whatsapp_web_auto_create_lead === "1");
              if (d.whatsapp_web_gateway_url && $("#waWebGatewayUrl").length) {
                $("#waWebGatewayUrl").val(d.whatsapp_web_gateway_url);
              }
              if (res.webhook_url) {
                $("#waWebhookUrlDisplay").val(res.webhook_url);
              }
            }
          }
        });
      }

      // 2. Render Admin Multi-Device View
      function renderAdminView(data) {
        $("#waAgentAssignedSection").addClass("d-none");
        $("#waAgentUnassignedSection").addClass("d-none");
        $("#waAdminSection").removeClass("d-none");

        const devices = data.devices || [];
        const deviceLimit = data.device_limit || stateDeviceLimit || 1;
        const deviceCount = data.device_count !== undefined ? data.device_count : devices.length;
        const limitReached = data.limit_reached !== undefined ? data.limit_reached : (deviceCount >= deviceLimit);
        stateDeviceLimit = deviceLimit;
        stateDeviceCount = deviceCount;
        stateLimitReached = limitReached;

        $("#waAdminDeviceCount").text(deviceCount + " / " + deviceLimit);
        if (limitReached) {
          $("#waAdminDeviceCount").addClass("wa-count-limit-reached");
          $("#btnBuyDeviceLicense").removeClass("d-none");
          $("#btnOpenAddDeviceModal").addClass("d-none");
        } else {
          $("#waAdminDeviceCount").removeClass("wa-count-limit-reached");
          $("#btnBuyDeviceLicense").addClass("d-none");
          $("#btnOpenAddDeviceModal").removeClass("d-none");
        }

        const $grid = $("#waAdminDevicesGrid");
        if (devices.length === 0) {
          const actionBtnHtml = limitReached
            ? '<button type="button" class="btn-wa-buy-license btn-contact-aleya btn-upgrade" title="Upgrade WhatsApp device licenses" data-modal-title="WhatsApp Device Limit Reached" data-modal-notice="You have reached your WhatsApp device license limit. Please contact Aleya to connect additional devices."><i class="fi fi-rr-sparkles"></i> <span>Buy More WhatsApp Licenses</span></button>'
            : '<button type="button" class="btn-integration-primary btn-sm btn-empty-add-device"><i class="fi fi-rr-plus"></i> <span>Add WhatsApp Device</span></button>';

          $grid.html(
            '<div class="wa-devices-empty-state">' +
              '<div class="wa-devices-empty-icon">' +
                '<i class="fi fi-rr-smartphone"></i>' +
              '</div>' +
              '<h4 class="wa-devices-empty-title">No WhatsApp Devices Linked Yet</h4>' +
              '<p class="wa-devices-empty-desc">Connect your first WhatsApp number to start chatting with CRM leads, sync messages in real-time, and assign lines to your sales team.</p>' +
              '<div class="wa-devices-empty-action">' +
                actionBtnHtml +
              '</div>' +
            '</div>'
          );
          return;
        }

        let html = "";
        devices.forEach(function (dev) {
          const isConn = dev.status === "connected";
          const statusClass = isConn ? "connected" : (dev.status === "qr_ready" ? "qr_ready" : "disconnected");
          const statusLabel = isConn ? "Connected" : (dev.status === "qr_ready" ? "QR Ready" : "Disconnected");

          let agentOptions = '<option value="0">-- Unassigned (Available) --</option>';
          if (Array.isArray(stateAgents)) {
            stateAgents.forEach(function (ag) {
              const isSelected = (dev.assigned_user_id && Number(dev.assigned_user_id) === Number(ag.user_id));
              // Check if agent is assigned to a different device
              const isOtherAssigned = !isSelected && stateDevices.some(function (od) {
                return od.device_id !== dev.device_id && Number(od.assigned_user_id) === Number(ag.user_id);
              });
              const disabledAttr = isOtherAssigned ? ' disabled="disabled"' : '';
              const extraNote = isOtherAssigned ? ' (Already assigned)' : '';
              const roleNote = ag.role ? ' [' + ag.role + ']' : '';
              agentOptions += '<option value="' + ag.user_id + '"' + (isSelected ? ' selected="selected"' : '') + disabledAttr + '>' + ag.name + roleNote + extraNote + '</option>';
            });
          }

          const defaultBadgeHtml = dev.is_default
            ? '<span class="wa-device-badge default-badge" title="Default device for sending alerts and notifications to customers"><i class="fi fi-rr-star"></i> Default</span>'
            : '';

          const defaultBtnHtml = dev.is_default
            ? '<button type="button" class="btn-device-action btn-device-default is-default" title="Default line for alerts &amp; customer notifications"><i class="fi fi-rr-check-circle"></i> <span>Default Line</span></button>'
            : '<button type="button" class="btn-device-action btn-device-default btn-set-default" data-device-id="' + dev.device_id + '" title="Mark as default to send alerts and notifications to customers"><i class="fi fi-rr-star"></i> <span>Set as Default</span></button>';

          html += '<div class="wa-device-card" data-device-id="' + dev.device_id + '" data-session-id="' + dev.session_id + '">' +
                    '<div class="wa-device-card-header">' +
                      '<div class="wa-device-phone-wrap">' +
                        '<div class="wa-device-icon"><i class="fi fi-rr-smartphone"></i></div>' +
                        '<div>' +
                          '<span class="wa-device-phone-number">' + (dev.phone || 'Device #' + dev.device_id) + '</span>' +
                          '<span class="wa-device-pushname">' + (dev.name || 'WhatsApp Web') + '</span>' +
                        '</div>' +
                      '</div>' +
                      '<div class="wa-device-header-badges">' +
                        defaultBadgeHtml +
                        '<span class="wa-device-badge ' + statusClass + '">' +
                          '<span class="wa-device-badge-dot"></span> ' + statusLabel +
                        '</span>' +
                      '</div>' +
                    '</div>' +
                    '<div class="wa-device-assignment-box">' +
                      '<label class="wa-device-assignment-label"><i class="fi fi-rr-user"></i> Assigned Sales Agent</label>' +
                      '<select class="wa-agent-select" data-device-id="' + dev.device_id + '" title="Assign this WhatsApp number to a sales agent">' +
                        agentOptions +
                      '</select>' +
                    '</div>' +
                    '<div class="wa-device-card-meta">' +
                      '<span>Session: ' + dev.session_id + '</span>' +
                      '<span>Synced: ' + dev.last_sync + '</span>' +
                    '</div>' +
                    '<div class="wa-device-card-actions">' +
                      defaultBtnHtml +
                      '<button type="button" class="btn-device-action btn-device-sync" data-session-id="' + dev.session_id + '" title="Synchronize chats from this device">' +
                        '<i class="fi fi-rr-refresh"></i> <span>Sync</span>' +
                      '</button>' +
                      '<button type="button" class="btn-device-action btn-device-disconnect" data-session-id="' + dev.session_id + '" data-device-id="' + dev.device_id + '" title="Disconnect this WhatsApp device">' +
                        '<i class="fi fi-rr-exit"></i> <span>Disconnect</span>' +
                      '</button>' +
                    '</div>' +
                  '</div>';
        });

        $grid.html(html);
      }

      // 3. Render Sales Agent View (Assigned vs Unassigned)
      function renderAgentView(data) {
        $("#waAdminSection").addClass("d-none");

        if (data.has_assigned_device && data.assigned_device) {
          // Rule: If whatsapp number is already assigned, DON'T show linked device option
          $("#waAgentUnassignedSection").addClass("d-none");
          $("#waAgentAssignedSection").removeClass("d-none");

          const dev = data.assigned_device;
          $("#waAgentDevicePhone").text(dev.phone || "Assigned WhatsApp Number");
          $("#waAgentMetaPhone").text(dev.phone || "-");
          $("#waAgentMetaName").text(dev.name || "Sales Agent WhatsApp");
          $("#waAgentMetaStatus").text(dev.status === "connected" ? "Connected & Active" : "Offline");
          $("#waAgentMetaSync").text(dev.last_sync || "Recent");
          $("#btnAgentDisconnect").attr("data-session-id", dev.session_id || "").attr("data-device-id", dev.device_id || "");

          clearInterval(qrInterval);
          clearInterval(statusPollInterval);
        } else {
          // Rule: If NO whatsapp number is assigned, SHOW linked device option (1 device limit)
          $("#waAgentAssignedSection").addClass("d-none");
          $("#waAgentUnassignedSection").removeClass("d-none");

          loadAgentQrCode();
          startAgentStatusPolling();
        }
      }

      // 4. Load QR Code for Unassigned Agent
      function loadAgentQrCode(force) {
        if (!$("#waAgentQrCodeContainer svg").length || force) {
          $("#waAgentQrCodeContainer").html('<div class="wa-qr-placeholder"><i class="fi fi-rr-spinner wa-spin"></i><span>Generating your QR Code...</span></div>');
        }
        const url = "/api/v3/integration/whatsapp_web/?action=generate_qr" + (force ? "&force=1" : "");
        $.ajax({
          url: url,
          method: "GET",
          dataType: "json",
          success: function (res) {
            if (res && (res.status === "connected" || res.connection_status === "connected" || res.is_device_linked === true || res.is_connected === true)) {
              clearInterval(statusPollInterval);
              clearInterval(qrInterval);
              self.showToast("WhatsApp device linked successfully!", "success");
              loadHubState();
              return;
            }
            if (res && res.status === "success" && res.qr_svg) {
              $("#waAgentQrCodeContainer").html(res.qr_svg);
              resetAgentCountdown(Math.max(60, res.expires_in || 60));
              if (res.session_id) {
                currentAgentSessionId = res.session_id;
                startAgentStatusPolling(res.session_id);
              }
            } else if (res && res.status === "initializing") {
              setTimeout(function () {
                loadAgentQrCode(false);
              }, 1500);
            } else if (res && res.msg) {
              $("#waAgentQrCodeContainer").html('<div class="wa-qr-placeholder"><span>' + res.msg + '</span></div>');
            }
          },
          error: function (xhr) {
            const err = xhr.responseJSON ? xhr.responseJSON.msg : "Unable to generate QR code.";
            $("#waAgentQrCodeContainer").html('<div class="wa-qr-placeholder"><span>' + err + '</span></div>');
          }
        });
      }

      function resetAgentCountdown(duration) {
        clearInterval(qrInterval);
        countdown = Math.max(60, duration || 60);
        $("#waAgentQrTimer").text(countdown);
        qrInterval = setInterval(function () {
          countdown--;
          $("#waAgentQrTimer").text(countdown);
          if (countdown <= 0) {
            clearInterval(qrInterval);
            loadAgentQrCode(false);
          }
        }, 1000);
      }

      function startAgentStatusPolling(sessId) {
        if (sessId) currentAgentSessionId = sessId;
        clearInterval(statusPollInterval);
        statusPollInterval = setInterval(function () {
          if ($("#waAgentAssignedSection").is(":visible")) {
            clearInterval(statusPollInterval);
            return;
          }
          const pollUrl = currentAgentSessionId
            ? "/api/v3/integration/whatsapp_web/?action=check_status&session_id=" + encodeURIComponent(currentAgentSessionId)
            : "/api/v3/integration/whatsapp_web/?action=check_status";
          $.ajax({
            url: pollUrl,
            method: "GET",
            dataType: "json",
            success: function (res) {
              const isConnected = res && (
                res.connection_status === "connected" ||
                res.is_device_linked === true ||
                res.is_connected === true ||
                res.status === "connected"
              );
              if (isConnected) {
                clearInterval(statusPollInterval);
                clearInterval(qrInterval);
                self.showToast("WhatsApp device linked successfully!", "success");
                loadHubState();
              }
            }
          });
        }, 2500);
      }

      // 5. Admin Assign Device to Sales Agent
      $(document).on("change", ".wa-agent-select", function () {
        const $select = $(this);
        const deviceId = $select.data("device-id");
        const userId = Number($select.val());

        $select.prop("disabled", true);
        $.ajax({
          url: "/api/v3/integration/whatsapp_web/?action=assign_device",
          method: "POST",
          contentType: "application/json",
          data: JSON.stringify({
            device_id: deviceId,
            user_id: userId
          }),
          dataType: "json",
          success: function (res) {
            $select.prop("disabled", false);
            if (res && res.status === "success") {
              self.showToast(res.msg || "Device assigned successfully.", "success");
              window.dispatchEvent(new CustomEvent("v3:whatsapp-device-changed"));
              loadHubState();
            } else {
              self.showToast(res.msg || "Failed to assign device.", "error");
              loadHubState();
            }
          },
          error: function (xhr) {
            $select.prop("disabled", false);
            const err = xhr.responseJSON ? xhr.responseJSON.msg : "Failed to assign device.";
            self.showToast(err, "error");
            loadHubState();
          }
        });
      });

      // 6. Admin Add Device Modal
      $("#btnOpenAddDeviceModal").on("click", function () {
        if (stateLimitReached) {
          const limitMsg = "You have reached your WhatsApp device license limit (" + stateDeviceCount + "/" + stateDeviceLimit + "). Please contact Aleya to upgrade your plan and connect additional WhatsApp devices.";
          if (typeof window.showContactAleyaModal === "function") {
            window.showContactAleyaModal("WhatsApp Device Limit Reached", limitMsg);
          } else {
            const swalFn = window.swal || window.Swal;
            if (typeof swalFn === "function") {
              swalFn({
                title: "Device Limit Reached",
                text: limitMsg,
                type: "warning",
                icon: "warning",
                confirmButtonText: "OK",
                confirmButtonColor: "#2563eb"
              });
            } else {
              self.showToast(limitMsg, "warning");
            }
          }
          return;
        }

        currentModalSessionId = "device_" + Date.now();
        $("#waAddDeviceModal").addClass("is-active");
        loadModalQrCode(currentModalSessionId, true);
        startModalStatusPolling(currentModalSessionId);
      });

      $("#btnCloseAddDeviceModal").on("click", function () {
        $("#waAddDeviceModal").removeClass("is-active");
        clearInterval(modalPollInterval);
        if (modalCountdownInterval) clearInterval(modalCountdownInterval);
      });

      // Delegate click on empty state add device button
      $(document).on("click", ".btn-empty-add-device", function () {
        $("#btnOpenAddDeviceModal").trigger("click");
      });

      // Close modal on backdrop click
      $("#waAddDeviceModal").on("click", function (e) {
        if ($(e.target).is("#waAddDeviceModal")) {
          $("#waAddDeviceModal").removeClass("is-active");
          clearInterval(modalPollInterval);
          if (modalCountdownInterval) clearInterval(modalCountdownInterval);
        }
      });

      function loadModalQrCode(sessId, force) {
        if (!$("#waModalQrCodeContainer svg").length || force) {
          $("#waModalQrCodeContainer").html('<div class="wa-qr-placeholder"><i class="fi fi-rr-spinner wa-spin"></i><span>Generating QR code...</span></div>');
        }
        const url = "/api/v3/integration/whatsapp_web/?action=generate_qr&session_id=" + encodeURIComponent(sessId) + "&new_device=1" + (force ? "&force=1" : "");
        $.ajax({
          url: url,
          method: "GET",
          dataType: "json",
          success: function (res) {
            if (res && res.limit_reached) {
              clearInterval(modalPollInterval);
              if (modalCountdownInterval) clearInterval(modalCountdownInterval);
              const limitNotice = res.msg || "You have reached your device license limit. Please contact Aleya to add more devices.";
              $("#waModalQrCodeContainer").html(
                '<div class="wa-qr-placeholder wa-qr-limit-error">' +
                  '<i class="fi fi-rr-shield-exclamation"></i>' +
                  '<h4>Device Limit Reached</h4>' +
                  '<p>' + limitNotice + '</p>' +
                  '<a href="javascript:void(0)" class="btn-wa-buy-license btn-contact-aleya" data-modal-title="WhatsApp Device Limit Reached" data-modal-notice="' + limitNotice + '"><i class="fi fi-rr-headset"></i> <span>Contact Aleya / Buy Licenses</span></a>' +
                '</div>'
              );
              return;
            }
            if (res && (res.status === "connected" || res.connection_status === "connected" || res.is_device_linked === true || res.is_connected === true)) {
              clearInterval(modalPollInterval);
              if (modalCountdownInterval) clearInterval(modalCountdownInterval);
              $("#waAddDeviceModal").removeClass("is-active");
              self.showToast("New WhatsApp device connected successfully!", "success");
              loadHubState();
              return;
            }
            if (res && res.status === "success" && res.qr_svg) {
              if (res.session_id) {
                currentModalSessionId = res.session_id;
                startModalStatusPolling(res.session_id);
              }
              $("#waModalQrCodeContainer").html(res.qr_svg);
              let modalCountdown = Math.max(60, res.expires_in || 60);
              $("#waModalQrTimer").text(modalCountdown);
              clearInterval(modalCountdownInterval);
              modalCountdownInterval = setInterval(function () {
                modalCountdown--;
                $("#waModalQrTimer").text(modalCountdown);
                if (modalCountdown <= 0) {
                  clearInterval(modalCountdownInterval);
                  if ($("#waAddDeviceModal").hasClass("is-active")) {
                    loadModalQrCode(currentModalSessionId || sessId, false);
                  }
                }
              }, 1000);
            } else if (res && res.status === "initializing") {
              setTimeout(function () {
                if ($("#waAddDeviceModal").hasClass("is-active")) {
                  loadModalQrCode(currentModalSessionId || sessId, false);
                }
              }, 1500);
            } else if (res && res.msg) {
              $("#waModalQrCodeContainer").html('<div class="wa-qr-placeholder"><span>' + res.msg + '</span></div>');
            }
          },
          error: function (xhr) {
            const errData = xhr.responseJSON;
            if (errData && errData.limit_reached) {
              clearInterval(modalPollInterval);
              if (modalCountdownInterval) clearInterval(modalCountdownInterval);
              const limitNotice = errData.msg || "You have reached your device license limit. Please contact Aleya to add more devices.";
              $("#waModalQrCodeContainer").html(
                '<div class="wa-qr-placeholder wa-qr-limit-error">' +
                  '<i class="fi fi-rr-shield-exclamation"></i>' +
                  '<h4>Device Limit Reached</h4>' +
                  '<p>' + limitNotice + '</p>' +
                  '<a href="javascript:void(0)" class="btn-wa-buy-license btn-contact-aleya" data-modal-title="WhatsApp Device Limit Reached" data-modal-notice="' + limitNotice + '"><i class="fi fi-rr-headset"></i> <span>Contact Aleya / Buy Licenses</span></a>' +
                '</div>'
              );
            } else {
              const err = errData ? errData.msg : "Unable to generate QR code.";
              $("#waModalQrCodeContainer").html('<div class="wa-qr-placeholder"><span>' + err + '</span></div>');
            }
          }
        });
      }

      function startModalStatusPolling(sessId) {
        if (sessId) currentModalSessionId = sessId;
        clearInterval(modalPollInterval);
        modalPollInterval = setInterval(function () {
          if (!$("#waAddDeviceModal").hasClass("is-active")) {
            clearInterval(modalPollInterval);
            if (modalCountdownInterval) clearInterval(modalCountdownInterval);
            return;
          }
          const pollTarget = currentModalSessionId || sessId;
          $.ajax({
            url: "/api/v3/integration/whatsapp_web/?action=check_status&session_id=" + encodeURIComponent(pollTarget),
            method: "GET",
            dataType: "json",
            success: function (res) {
              if (res && res.limit_reached) {
                clearInterval(modalPollInterval);
                if (modalCountdownInterval) clearInterval(modalCountdownInterval);
                const limitNotice = res.msg || "Device limit reached. Please contact Aleya to buy more licenses.";
                $("#waModalQrCodeContainer").html(
                  '<div class="wa-qr-placeholder wa-qr-limit-error">' +
                    '<i class="fi fi-rr-shield-exclamation"></i>' +
                    '<h4>Device Limit Reached</h4>' +
                    '<p>' + limitNotice + '</p>' +
                    '<a href="javascript:void(0)" class="btn-wa-buy-license btn-contact-aleya" data-modal-title="WhatsApp Device Limit Reached" data-modal-notice="' + limitNotice + '"><i class="fi fi-rr-headset"></i> <span>Contact Aleya / Buy Licenses</span></a>' +
                  '</div>'
                );
                return;
              }
              const isConnected = res && (
                res.connection_status === "connected" ||
                res.is_device_linked === true ||
                res.is_connected === true ||
                res.status === "connected"
              );
              if (isConnected) {
                clearInterval(modalPollInterval);
                if (modalCountdownInterval) clearInterval(modalCountdownInterval);
                $("#waAddDeviceModal").removeClass("is-active");
                self.showToast("New WhatsApp device connected successfully!", "success");
                loadHubState();
                setTimeout(function () {
                  loadHubState();
                }, 1000);
              }
            }
          });
        }, 2500);
      }

      $("#btnModalRefreshQr").on("click", function () {
        if (currentModalSessionId) loadModalQrCode(currentModalSessionId, true);
      });

      // Modal Phone Pairing
      $("#btnModalRequestPairingCode").on("click", function () {
        const phone = $("#waModalPairingPhoneInput").val().trim();
        if (!phone) {
          self.showToast("Please enter phone number with country code.", "warning");
          return;
        }
        const $btn = $(this);
        $btn.prop("disabled", true).html('<i class="fi fi-rr-spinner wa-spin"></i> Requesting...');

        $.ajax({
          url: "/api/v3/integration/whatsapp_web/?action=pairing_code",
          method: "POST",
          contentType: "application/json",
          data: JSON.stringify({
            phone: phone,
            session_id: currentModalSessionId,
            new_device: 1
          }),
          dataType: "json",
          success: function (res) {
            $btn.prop("disabled", false).html('<i class="fi fi-rr-key"></i> <span>Get Code</span>');
            if (res && res.status === "success" && res.pairing_code) {
              if (res.session_id) {
                currentModalSessionId = res.session_id;
                startModalStatusPolling(res.session_id);
              }
              const code = res.pairing_code.match(/.{1,4}/g)?.join(" - ") || res.pairing_code;
              $("#waModalPairingCodeValue").text(code);
              $("#waModalPairingCodeResult").removeClass("d-none");
              self.showToast("Code generated! Enter this in WhatsApp Linked Devices.", "success");
            } else {
              self.showToast(res.msg || "Failed to generate pairing code.", "error");
            }
          },
          error: function (xhr) {
            $btn.prop("disabled", false).html('<i class="fi fi-rr-key"></i> <span>Get Code</span>');
            const errData = xhr.responseJSON;
            if (errData && errData.limit_reached) {
              const limitMsg = errData.msg || "Device limit reached. Please contact Aleya to connect additional WhatsApp devices.";
              if (typeof window.showContactAleyaModal === "function") {
                window.showContactAleyaModal("WhatsApp Device Limit Reached", limitMsg);
              } else {
                const swalFn = window.swal || window.Swal;
                if (typeof swalFn === "function") {
                  swalFn({
                    title: "Device Limit Reached",
                    text: limitMsg,
                    type: "warning",
                    icon: "warning",
                    confirmButtonText: "OK",
                    confirmButtonColor: "#2563eb"
                  });
                } else {
                  self.showToast(limitMsg, "error");
                }
              }
            } else {
              const err = errData ? errData.msg : "Failed to generate pairing code.";
              self.showToast(err, "error");
            }
          }
        });
      });

      // 7. Agent Request Pairing Code (Phone Linking)
      $("#btnAgentRequestPairingCode").on("click", function () {
        const phone = $("#waAgentPairingPhoneInput").val().trim();
        if (!phone) {
          self.showToast("Please enter your phone number with country code.", "warning");
          $("#waAgentPairingPhoneInput").focus();
          return;
        }

        const $btn = $(this);
        $btn.prop("disabled", true).html('<i class="fi fi-rr-spinner wa-spin"></i> Requesting...');

        $.ajax({
          url: "/api/v3/integration/whatsapp_web/?action=pairing_code",
          method: "POST",
          contentType: "application/json",
          data: JSON.stringify({ phone: phone }),
          dataType: "json",
          success: function (res) {
            $btn.prop("disabled", false).html('<i class="fi fi-rr-key"></i> <span>Get Pairing Code</span>');
            if (res && res.status === "success" && res.pairing_code) {
              if (res.session_id) {
                currentAgentSessionId = res.session_id;
                startAgentStatusPolling(res.session_id);
              }
              const code = res.pairing_code.match(/.{1,4}/g)?.join(" - ") || res.pairing_code;
              $("#waAgentPairingCodeValue").text(code);
              $("#waAgentPairingCodeResult").removeClass("d-none");
              self.showToast("Code generated! Enter this code on your WhatsApp app.", "success");
            } else {
              self.showToast(res.msg || "Failed to generate pairing code.", "error");
            }
          },
          error: function (xhr) {
            $btn.prop("disabled", false).html('<i class="fi fi-rr-key"></i> <span>Get Pairing Code</span>');
            const err = xhr.responseJSON ? xhr.responseJSON.msg : "Failed to generate pairing code.";
            self.showToast(err, "error");
          }
        });
      });

      $("#btnAgentRefreshQr").on("click", function () {
        loadAgentQrCode(true);
      });

      // 8. Sync Chats
      $(document).on("click", ".btn-device-sync, #btnAgentSyncChats", function () {
        const $btn = $(this);
        const sessId = $btn.data("session-id") || "";
        $btn.prop("disabled", true).html('<i class="fi fi-rr-spinner wa-spin"></i> Syncing...');

        $.ajax({
          url: "/api/v3/integration/whatsapp_web/?action=sync_chats" + (sessId ? "&session_id=" + encodeURIComponent(sessId) : ""),
          method: "GET",
          dataType: "json",
          success: function (res) {
            $btn.prop("disabled", false).html('<i class="fi fi-rr-refresh"></i> Sync');
            if (res && res.status === "success") {
              self.showToast(res.msg || "Chats synchronized successfully!", "success");
              loadHubState();
            } else {
              self.showToast(res.msg || "Failed to sync chats.", "error");
            }
          },
          error: function (xhr) {
            $btn.prop("disabled", false).html('<i class="fi fi-rr-refresh"></i> Sync');
            const err = xhr.responseJSON ? xhr.responseJSON.msg : "Failed to sync chats.";
            self.showToast(err, "error");
          }
        });
      });

      // Helper: perform device disconnect
      function performDisconnect(sessId, devId, $btn) {
        $btn.prop("disabled", true).addClass("loading");

        $.ajax({
          url: "/api/v3/integration/whatsapp_web/?action=disconnect&session_id=" + encodeURIComponent(sessId) + "&device_id=" + encodeURIComponent(devId),
          method: "GET",
          dataType: "json",
          success: function (res) {
            $btn.prop("disabled", false).removeClass("loading");
            self.showToast(res.msg || "Device disconnected.", "info");
            window.dispatchEvent(new CustomEvent("v3:whatsapp-device-changed"));
            loadHubState();
          },
          error: function (xhr) {
            $btn.prop("disabled", false).removeClass("loading");
            const err = xhr.responseJSON ? xhr.responseJSON.msg : "Failed to disconnect device.";
            self.showToast(err, "error");
          }
        });
      }

      // 9. Disconnect Device (SweetAlert confirmation)
      $(document).off("click", ".btn-device-disconnect").on("click", ".btn-device-disconnect", function (e) {
        e.preventDefault();
        e.stopPropagation();
        const $btn = $(this);
        const sessId = $btn.attr("data-session-id") || $btn.data("session-id") || "default";
        const devId = $btn.attr("data-device-id") || $btn.data("device-id") || "";

        const swalInstance = (typeof Swal !== "undefined" && typeof Swal.fire === "function")
          ? Swal
          : ((typeof window.Swal !== "undefined" && typeof window.Swal.fire === "function") ? window.Swal : null);

        if (swalInstance) {
          swalInstance.fire({
            title: "Disconnect WhatsApp Device?",
            text: "Are you sure you want to disconnect this device? You will need to scan the QR code again to link it.",
            icon: "warning",
            type: "warning",
            showCancelButton: true,
            confirmButtonColor: "#ef4444",
            cancelButtonColor: "#64748b",
            confirmButtonText: "Yes, Disconnect",
            cancelButtonText: "Cancel",
            reverseButtons: true
          }).then(function (result) {
            if (result.isConfirmed || result.value) {
              performDisconnect(sessId, devId, $btn);
            }
          });
        } else if (typeof swal === "function") {
          swal({
            title: "Disconnect WhatsApp Device?",
            text: "Are you sure you want to disconnect this device? You will need to scan the QR code again to link it.",
            type: "warning",
            showCancelButton: true,
            confirmButtonColor: "#ef4444",
            confirmButtonText: "Yes, Disconnect",
            cancelButtonText: "Cancel",
            closeOnConfirm: true
          }, function (isConfirm) {
            if (isConfirm) {
              performDisconnect(sessId, devId, $btn);
            }
          });
        } else if (confirm("Are you sure you want to disconnect this WhatsApp device?")) {
          performDisconnect(sessId, devId, $btn);
        }
      });

      // 9b. Set Device as Default Communication Line for Alerts & Notifications
      $(document).off("click", ".btn-set-default").on("click", ".btn-set-default", function (e) {
        e.preventDefault();
        e.stopPropagation();
        const $btn = $(this);
        const devId = $btn.attr("data-device-id") || $btn.data("device-id") || "";
        if (!devId) return;

        $btn.prop("disabled", true).html('<i class="fi fi-rr-spinner wa-spin"></i> <span>Setting...</span>');

        $.ajax({
          url: "/api/v3/integration/whatsapp_web/?action=set_default_device",
          type: "POST",
          dataType: "json",
          contentType: "application/json",
          data: JSON.stringify({ device_id: Number(devId) }),
          success: function (res) {
            if (res && res.status === "success") {
              self.showToast(res.msg || "Device marked as default for customer alerts and notifications.", "success");
              loadHubState();
            } else {
              $btn.prop("disabled", false).html('<i class="fi fi-rr-star"></i> <span>Set as Default</span>');
              self.showToast((res && res.msg) ? res.msg : "Failed to set default device.", "error");
            }
          },
          error: function (xhr) {
            $btn.prop("disabled", false).html('<i class="fi fi-rr-star"></i> <span>Set as Default</span>');
            const err = xhr.responseJSON ? xhr.responseJSON.msg : "Error setting default device.";
            self.showToast(err, "error");
          }
        });
      });

      // 10. Pairing Mode Tabs
      $(document).on("click", ".wa-pairing-mode-btn", function () {
        const $btn = $(this);
        const $nav = $btn.closest(".wa-pairing-mode-nav");
        $nav.find(".wa-pairing-mode-btn").removeClass("active");
        $btn.addClass("active");
        const target = $btn.data("pane");
        const $container = $btn.closest(".wa-pairing-container, .wa-modal-body");
        $container.find(".wa-pairing-pane").addClass("d-none");
        $(target).removeClass("d-none");
      });

      // 11. Refresh Devices List
      $("#btnAdminRefreshDevices").on("click", function () {
        loadHubState();
        self.showToast("Refreshed WhatsApp devices list.", "info");
      });

      // 11b. Repair Signal Encryption Ratchets (Bad MAC Auto-Fix)
      $(document).on("click", "#btnRepairSessions, #btnAgentRepairSessions", function () {
        const $btn = $(this);
        const origHtml = $btn.html();
        $btn.prop("disabled", true).html('<i class="fi fi-rr-spinner wa-spin"></i> Repairing...');

        $.ajax({
          url: "/api/v3/integration/whatsapp_web/?action=repair_sessions",
          method: "GET",
          dataType: "json",
          success: function (res) {
            $btn.prop("disabled", false).html(origHtml);
            if (res && res.status === "success") {
              self.showToast(res.msg || "Encryption ratchets repaired! WhatsApp keys refreshed.", "success");
              loadHubState();
            } else {
              const msg = (res && res.msg) ? res.msg : "Could not contact WhatsApp gateway to repair sessions.";
              self.showToast(msg, "error");
            }
          },
          error: function (xhr) {
            $btn.prop("disabled", false).html(origHtml);
            const err = (xhr.responseJSON && xhr.responseJSON.msg) ? xhr.responseJSON.msg : "Could not contact WhatsApp gateway to repair sessions.";
            self.showToast(err, "error");
          }
        });
      });

      // 12. Copy Webhook
      $("#btnCopyWebhook").on("click", function () {
        const val = $("#waWebhookUrlDisplay").val();
        if (navigator.clipboard) {
          navigator.clipboard.writeText(val);
          self.showToast("Webhook URL copied to clipboard!", "success");
        } else {
          $("#waWebhookUrlDisplay").select();
          document.execCommand("copy");
          self.showToast("Webhook URL copied to clipboard!", "success");
        }
      });

      function updateWaWebSectionsVisibility(isActive) {
        if (isActive) {
          $("#waWebSectionsWrapper").removeClass("d-none").slideDown(200);
          $("#waWebSideCol").removeClass("d-none").slideDown(200);
          $("#waWebDisabledState").slideUp(200, function () {
            $(this).addClass("d-none");
          });
        } else {
          $("#waWebSectionsWrapper").slideUp(200, function () {
            $(this).addClass("d-none");
          });
          $("#waWebSideCol").slideUp(200, function () {
            $(this).addClass("d-none");
          });
          $("#waWebDisabledState").removeClass("d-none").slideDown(200);
        }
      }

      // 13. Active toggle switch
      $("#waWebActiveToggle").on("change", function () {
        const isChecked = $(this).is(":checked");
        const $toggle = $(this);
        $toggle.prop("disabled", true);

        const hasConnectedDev = !!(stateDevices && stateDevices.some(function (d) {
          return (d.status === "connected" || d.device_status === "connected");
        }));
        updateWaWebSectionsVisibility(isChecked);
        self.updateAsidePluginState("whatsapp_web", isChecked, hasConnectedDev);

        self.togglePlugin("whatsapp_web", "enable_whatsapp_web_api", isChecked, function (success) {
          $toggle.prop("disabled", false);
          if (!success) {
            $toggle.prop("checked", !isChecked);
            updateWaWebSectionsVisibility(!isChecked);
            self.updateAsidePluginState("whatsapp_web", !isChecked, hasConnectedDev);
          }
        });
      });

      // 14. Settings form submit
      $("#waWebSettingsForm").on("submit", function (e) {
        e.preventDefault();
        const $btn = $("#btnSaveWaWebSettings");
        $btn.prop("disabled", true);

        const payload = {
          enable_whatsapp_web_api: $("#waWebActiveToggle").is(":checked") ? "1" : "0",
          whatsapp_web_sync_incoming: $("#waWebSyncIncoming").is(":checked") ? "1" : "0",
          whatsapp_web_auto_create_lead: $("#waWebAutoCreateLead").is(":checked") ? "1" : "0"
        };
        if ($("#waWebGatewayUrl").length) {
          payload.whatsapp_web_gateway_url = ($("#waWebGatewayUrl").val() || "").trim();
        }

        $.ajax({
          url: "/api/v3/integration/whatsapp_web/",
          method: "POST",
          contentType: "application/json",
          data: JSON.stringify(payload),
          dataType: "json",
          success: function (res) {
            $btn.prop("disabled", false);
            if (res && res.status === "success") {
              self.showToast(res.msg || "Settings saved successfully.", "success");
            } else {
              self.showToast("Failed to save settings.", "error");
            }
          },
          error: function () {
            $btn.prop("disabled", false);
            self.showToast("Network error saving settings.", "error");
          }
        });
      });

      // Initial load of hub state and devices
      loadHubState();
    },

    // SMTP Email Server
    initSmtpPlugin: function () {
      const self = this;
      const $form = $("#pluginSmtpForm");
      // Initialize protocol based on current port value immediately
      const initialPort = ($("#smtpPort").val() || "587").trim();
      if (initialPort === "465") {
        $("#smtpSsl").val("ssl");
      } else if (initialPort === "25") {
        $("#smtpSsl").val("false");
      } else {
        $("#smtpSsl").val("tls");
      }

      $.ajax({
        url: "/api/v3/integration/smtp/",
        method: "GET",
        dataType: "json",
        success: function (res) {
          if (res && res.status === "success" && res.data) {
            const d = res.data;
            $("#smtpActiveToggle").prop("checked", d.enable_smtp_email === "1");
            $("#smtpHost").val(d.email_smtp_host || "");
            const portVal = (d.email_smtp_port || "587").toString().trim();
            $("#smtpPort").val(portVal);

            let sslVal = (d.email_smtp_ssl || "").toString().toLowerCase().trim();
            if (portVal === "465" || sslVal === "ssl") {
              sslVal = "ssl";
            } else if (portVal === "25" || sslVal === "false" || sslVal === "0") {
              sslVal = "false";
            } else {
              sslVal = "tls";
            }
            $("#smtpSsl").val(sslVal);

            $("#smtpUsername").val(d.email_smtp_username || "");
            $("#smtpPassword").val(d.email_smtp_password || "");
            $("#smtpEmail").val(d.email_smtp_email || "");
            $("#smtpName").val(d.email_smtp_name || "");
            $("#smtpReplyEmail").val(d.email_smtp_reply_email || "");
            $("#smtpReplyName").val(d.email_smtp_reply_name || "");
            if (d.zepto_webhook_url) {
              $("#zeptoUniversalWebhookUrl").val(d.zepto_webhook_url);
            }
          }
        },
      });

      // Copy Universal ZeptoMail Open Webhook URL
      $("#btnCopyZeptoWebhookUrl").off("click").on("click", function (e) {
        e.preventDefault();
        const urlVal = $("#zeptoUniversalWebhookUrl").val() || "";
        if (!urlVal) return;
        if (navigator.clipboard && navigator.clipboard.writeText) {
          navigator.clipboard.writeText(urlVal).then(function () {
            self.showToast("Universal ZeptoMail webhook URL copied.", "success");
          });
        } else {
          const $inp = $("#zeptoUniversalWebhookUrl");
          $inp.trigger("select");
          document.execCommand("copy");
          self.showToast("Universal ZeptoMail webhook URL copied.", "success");
        }
      });

      // Port input event -> auto select protocol
      $("#smtpPort").off("input change").on("input change", function () {
        const p = $(this).val().trim();
        if (p === "587" || p === "2525" || p === "5870") {
          $("#smtpSsl").val("tls");
        } else if (p === "465" || p === "993" || p === "995") {
          $("#smtpSsl").val("ssl");
        } else if (p === "25") {
          $("#smtpSsl").val("false");
        } else {
          $("#smtpSsl").val("tls");
        }
      });

      // Protocol select change -> auto set standard port
      $("#smtpSsl").off("change").on("change", function () {
        const proto = $(this).val();
        const curPort = $("#smtpPort").val().trim();
        if (proto === "tls" && (curPort === "465" || curPort === "25" || !curPort)) {
          $("#smtpPort").val("587");
        } else if (proto === "ssl" && (curPort === "587" || curPort === "25" || !curPort)) {
          $("#smtpPort").val("465");
        } else if (proto === "false" && (curPort === "587" || curPort === "465" || !curPort)) {
          $("#smtpPort").val("25");
        }
      });

      // Toggle SMTP Password Visibility
      $("#btnToggleSmtpPassword").off("click").on("click", function (e) {
        e.preventDefault();
        const $pwd = $("#smtpPassword");
        const $icon = $(this).find("i");
        if ($pwd.attr("type") === "password") {
          $pwd.attr("type", "text");
          $icon.removeClass("fi-rr-eye").addClass("fi-rr-eye-crossed");
          $(this).attr("title", "Hide password");
        } else {
          $pwd.attr("type", "password");
          $icon.removeClass("fi-rr-eye-crossed").addClass("fi-rr-eye");
          $(this).attr("title", "Show password");
        }
      });

      $form.off("submit").on("submit", function (e) {
        e.preventDefault();
        const $btn = $("#btnSaveSmtpPlugin");
        $btn.prop("disabled", true).addClass("is-loading");

        const payload = {
          enable_smtp_email: $("#smtpActiveToggle").is(":checked") ? "1" : "0",
          email_smtp_host: $("#smtpHost").val().trim(),
          email_smtp_port: $("#smtpPort").val().trim(),
          email_smtp_ssl: $("#smtpSsl").val(),
          email_smtp_username: $("#smtpUsername").val().trim(),
          email_smtp_password: $("#smtpPassword").val().trim(),
          email_smtp_email: $("#smtpEmail").val().trim(),
          email_smtp_name: $("#smtpName").val().trim(),
          email_smtp_reply_email: $("#smtpReplyEmail").val().trim(),
          email_smtp_reply_name: $("#smtpReplyName").val().trim(),
        };

        $.ajax({
          url: "/api/v3/integration/smtp/",
          method: "POST",
          data: JSON.stringify(payload),
          contentType: "application/json",
          dataType: "json",
          success: function (res) {
            $btn.prop("disabled", false).removeClass("is-loading");
            if (res && res.status === "success") {
              self.showToast(res.msg || "SMTP configuration saved.", "success");
            } else {
              self.showToast(res.msg || "Failed to save SMTP settings.", "error");
            }
          },
          error: function () {
            $btn.prop("disabled", false).removeClass("is-loading");
            self.showToast("Network error saving SMTP settings.", "error");
          },
        });
      });

      // Test SMTP Email Dispatch
      $("#btnTestSmtpConnection").off("click").on("click", function () {
        const recipient = $("#smtpTestRecipient").val().trim();
        if (!recipient) {
          self.showToast("Please enter a test recipient email address.", "error");
          $("#smtpTestRecipient").focus();
          return;
        }

        const $testBtn = $(this);
        const originalBtnHtml = '<i class="fi fi-rr-paper-plane"></i> <span>Send Test Email</span>';
        $testBtn.prop("disabled", true).addClass("is-loading").html('<i class="fi fi-rr-spinner animate-spin"></i> <span>Testing Connection...</span>');
        $("#smtpTestRecipient").prop("disabled", true);
        $("#smtpTestBadge").removeClass("v3-badge-green v3-badge-red").addClass("v3-badge-amber").html('<i class="fi fi-rr-spinner animate-spin"></i> Testing...');
        $("#smtpTestFeedback").html('<div class="v3-alert-inline process"><i class="fi fi-rr-spinner animate-spin"></i> <span>Connecting to SMTP server &amp; dispatching test email...</span></div>');

        const testPayload = {
          action: "send_test_email",
          recipient_email: recipient,
          email_smtp_host: $("#smtpHost").val().trim(),
          email_smtp_port: $("#smtpPort").val().trim(),
          email_smtp_ssl: $("#smtpSsl").val(),
          email_smtp_username: $("#smtpUsername").val().trim(),
          email_smtp_password: $("#smtpPassword").val().trim(),
          email_smtp_email: $("#smtpEmail").val().trim(),
          email_smtp_name: $("#smtpName").val().trim(),
        };

        $.ajax({
          url: "/api/v3/integration/smtp/",
          method: "POST",
          data: JSON.stringify(testPayload),
          contentType: "application/json",
          dataType: "json",
          success: function (res) {
            $testBtn.prop("disabled", false).removeClass("is-loading");
            $("#smtpTestRecipient").prop("disabled", false);
            if (res && res.status === "success") {
              $testBtn.html('<i class="fi fi-rr-check"></i> <span>Test Sent!</span>');
              $("#smtpTestBadge").removeClass("v3-badge-amber v3-badge-red").addClass("v3-badge-green").html('<i class="fi fi-rr-check"></i> Success');
              $("#smtpTestFeedback").html('<div class="v3-alert-inline info"><i class="fi fi-rr-check"></i> <span>' + (res.msg || 'Test email dispatched successfully!') + '</span></div>');
              self.showToast(res.msg || "Test email dispatched successfully!", "success");
              setTimeout(function () {
                $testBtn.html(originalBtnHtml);
              }, 4000);
            } else {
              $testBtn.html('<i class="fi fi-rr-paper-plane"></i> <span>Retry Test Email</span>');
              $("#smtpTestBadge").removeClass("v3-badge-amber v3-badge-green").addClass("v3-badge-red").html('<i class="fi fi-rr-cross"></i> Failed');
              $("#smtpTestFeedback").html('<div class="v3-alert-inline error"><i class="fi fi-rr-cross"></i> <span>' + (res.msg || 'Failed to send test email.') + '</span></div>');
              self.showToast(res.msg || "Failed to send test email.", "error");
            }
          },
          error: function () {
            $testBtn.prop("disabled", false).removeClass("is-loading").html('<i class="fi fi-rr-paper-plane"></i> <span>Retry Test Email</span>');
            $("#smtpTestRecipient").prop("disabled", false);
            $("#smtpTestBadge").removeClass("v3-badge-amber v3-badge-green").addClass("v3-badge-red").html('<i class="fi fi-rr-cross"></i> Error');
            $("#smtpTestFeedback").html('<div class="v3-alert-inline error"><i class="fi fi-rr-cross"></i> <span>Network error while communicating with mail server.</span></div>');
            self.showToast("Network error during test dispatch.", "error");
          },
        });
      });
    },

    // Razorpay
    initRazorpayPlugin: function () {
      const self = this;
      const $form = $("#pluginRazorpayForm");
      if (!$form.length) return;

      $.ajax({
        url: "/api/v3/integration/razorpay/",
        method: "GET",
        dataType: "json",
        success: function (res) {
          if (res && res.status === "success" && res.data) {
            const d = res.data;
            $("#rzpActiveToggle").prop("checked", d.enable_razorpay === "1");
            if (d.razorpay_mode === "test") {
              $("#rzpModeTest").prop("checked", true);
            } else {
              $("#rzpModeLive").prop("checked", true);
            }
            $("#rzpKeyId").val(d.razorpay_key_id || "");
            $("#rzpKeySecret").val(d.razorpay_key_secret || "");
            $("#rzpWebhookSecret").val(d.razorpay_webhook_secret || "");
            $("#rzpAutoReceipt").prop("checked", d.razorpay_auto_receipt === "1");
          }
        },
      });

      $form.on("submit", function (e) {
        e.preventDefault();
        const $btn = $("#btnSaveRazorpayPlugin");
        $btn.prop("disabled", true).addClass("is-loading");

        const payload = {
          enable_razorpay: $("#rzpActiveToggle").is(":checked") ? "1" : "0",
          razorpay_mode: $('input[name="razorpay_mode"]:checked').val() || "live",
          razorpay_key_id: $("#rzpKeyId").val().trim(),
          razorpay_key_secret: $("#rzpKeySecret").val().trim(),
          razorpay_webhook_secret: $("#rzpWebhookSecret").val().trim(),
          razorpay_auto_receipt: $("#rzpAutoReceipt").is(":checked") ? "1" : "0",
        };

        $.ajax({
          url: "/api/v3/integration/razorpay/",
          method: "POST",
          data: JSON.stringify(payload),
          contentType: "application/json",
          dataType: "json",
          success: function (res) {
            $btn.prop("disabled", false).removeClass("is-loading");
            if (res && res.status === "success") {
              self.showToast(res.msg || "Razorpay credentials saved.", "success");
            } else {
              self.showToast(res.msg || "Failed to save Razorpay settings.", "error");
            }
          },
          error: function () {
            $btn.prop("disabled", false).removeClass("is-loading");
            self.showToast("Network error saving Razorpay settings.", "error");
          },
        });
      });
    },

    // Instamojo
    initInstamojoPlugin: function () {
      const self = this;
      const $form = $("#pluginInstamojoForm");
      if (!$form.length) return;

      $.ajax({
        url: "/api/v3/integration/instamojo/",
        method: "GET",
        dataType: "json",
        success: function (res) {
          if (res && res.status === "success" && res.data) {
            const d = res.data;
            $("#imActiveToggle").prop("checked", d.enable_instamojo === "1");
            if (d.instamojo_mode === "test") {
              $("#imModeTest").prop("checked", true);
            } else {
              $("#imModeLive").prop("checked", true);
            }
            $("#imApiKey").val(d.instamojo_api_key || "");
            $("#imAuthToken").val(d.instamojo_auth_token || "");
            $("#imSaltKey").val(d.instamojo_salt_key || "");
          }
        },
      });

      $form.on("submit", function (e) {
        e.preventDefault();
        const $btn = $("#btnSaveInstamojoPlugin");
        $btn.prop("disabled", true).addClass("is-loading");

        const payload = {
          enable_instamojo: $("#imActiveToggle").is(":checked") ? "1" : "0",
          instamojo_mode: $('input[name="instamojo_mode"]:checked').val() || "live",
          instamojo_api_key: $("#imApiKey").val().trim(),
          instamojo_auth_token: $("#imAuthToken").val().trim(),
          instamojo_salt_key: $("#imSaltKey").val().trim(),
        };

        $.ajax({
          url: "/api/v3/integration/instamojo/",
          method: "POST",
          data: JSON.stringify(payload),
          contentType: "application/json",
          dataType: "json",
          success: function (res) {
            $btn.prop("disabled", false).removeClass("is-loading");
            if (res && res.status === "success") {
              self.showToast(res.msg || "Instamojo configuration saved.", "success");
            } else {
              self.showToast(res.msg || "Failed to save Instamojo settings.", "error");
            }
          },
          error: function () {
            $btn.prop("disabled", false).removeClass("is-loading");
            self.showToast("Network error saving Instamojo settings.", "error");
          },
        });
      });
    },

    // SabPaisa
    initSabpaisaPlugin: function () {
      const self = this;
      const $form = $("#pluginSabpaisaForm");
      if (!$form.length) return;

      $.ajax({
        url: "/api/v3/integration/sabpaisa/",
        method: "GET",
        dataType: "json",
        success: function (res) {
          if (res && res.status === "success" && res.data) {
            const d = res.data;
            $("#spActiveToggle").prop("checked", d.enable_sabpaisa === "1");
            if (d.sabpaisa_mode === "test") {
              $("#spModeTest").prop("checked", true);
            } else {
              $("#spModeLive").prop("checked", true);
            }
            $("#spClientCode").val(d.sabpaisa_client_code || "");
            $("#spUsername").val(d.sabpaisa_username || "");
            $("#spPassword").val(d.sabpaisa_password || "");
            $("#spAuthKey").val(d.sabpaisa_auth_key || "");
            $("#spAuthIv").val(d.sabpaisa_auth_iv || "");
          }
        },
      });

      $form.on("submit", function (e) {
        e.preventDefault();
        const $btn = $("#btnSaveSabpaisaPlugin");
        $btn.prop("disabled", true).addClass("is-loading");

        const payload = {
          enable_sabpaisa: $("#spActiveToggle").is(":checked") ? "1" : "0",
          sabpaisa_mode: $('input[name="sabpaisa_mode"]:checked').val() || "live",
          sabpaisa_client_code: $("#spClientCode").val().trim(),
          sabpaisa_username: $("#spUsername").val().trim(),
          sabpaisa_password: $("#spPassword").val().trim(),
          sabpaisa_auth_key: $("#spAuthKey").val().trim(),
          sabpaisa_auth_iv: $("#spAuthIv").val().trim(),
        };

        $.ajax({
          url: "/api/v3/integration/sabpaisa/",
          method: "POST",
          data: JSON.stringify(payload),
          contentType: "application/json",
          dataType: "json",
          success: function (res) {
            $btn.prop("disabled", false).removeClass("is-loading");
            if (res && res.status === "success") {
              self.showToast(res.msg || "SabPaisa configuration saved.", "success");
            } else {
              self.showToast(res.msg || "Failed to save SabPaisa settings.", "error");
            }
          },
          error: function () {
            $btn.prop("disabled", false).removeClass("is-loading");
            self.showToast("Network error saving SabPaisa settings.", "error");
          },
        });
      });
    },

    // PhonePe
    initPhonepePlugin: function () {
      const self = this;
      const $form = $("#pluginPhonepeForm");
      if (!$form.length) return;

      $.ajax({
        url: "/api/v3/integration/phonepe/",
        method: "GET",
        dataType: "json",
        success: function (res) {
          if (res && res.status === "success" && res.data) {
            const d = res.data;
            $("#ppActiveToggle").prop("checked", d.enable_phonepe === "1");
            if (d.phonepe_mode === "test") {
              $("#ppModeTest").prop("checked", true);
            } else {
              $("#ppModeLive").prop("checked", true);
            }
            $("#ppMerchantId").val(d.phonepe_merchant_id || "");
            $("#ppSaltKey").val(d.phonepe_salt_key || "");
            $("#ppSaltIndex").val(d.phonepe_salt_index || "1");
          }
        },
      });

      $form.on("submit", function (e) {
        e.preventDefault();
        const $btn = $("#btnSavePhonepePlugin");
        $btn.prop("disabled", true).addClass("is-loading");

        const payload = {
          enable_phonepe: $("#ppActiveToggle").is(":checked") ? "1" : "0",
          phonepe_mode: $('input[name="phonepe_mode"]:checked').val() || "live",
          phonepe_merchant_id: $("#ppMerchantId").val().trim(),
          phonepe_salt_key: $("#ppSaltKey").val().trim(),
          phonepe_salt_index: $("#ppSaltIndex").val().trim(),
        };

        $.ajax({
          url: "/api/v3/integration/phonepe/",
          method: "POST",
          data: JSON.stringify(payload),
          contentType: "application/json",
          dataType: "json",
          success: function (res) {
            $btn.prop("disabled", false).removeClass("is-loading");
            if (res && res.status === "success") {
              self.showToast(res.msg || "PhonePe configuration saved.", "success");
            } else {
              self.showToast(res.msg || "Failed to save PhonePe settings.", "error");
            }
          },
          error: function () {
            $btn.prop("disabled", false).removeClass("is-loading");
            self.showToast("Network error saving PhonePe settings.", "error");
          },
        });
      });
    },

    // Worldline
    initWorldlinePlugin: function () {
      const self = this;
      const $form = $("#pluginWorldlineForm");
      if (!$form.length) return;

      $.ajax({
        url: "/api/v3/integration/worldline/",
        method: "GET",
        dataType: "json",
        success: function (res) {
          if (res && res.status === "success" && res.data) {
            const d = res.data;
            $("#wlActiveToggle").prop("checked", d.enable_worldline === "1");
            if (d.worldline_mode === "test") {
              $("#wlModeTest").prop("checked", true);
            } else {
              $("#wlModeLive").prop("checked", true);
            }
            $("#wlMerchantCode").val(d.worldline_merchant_code || "");
            $("#wlSaltKey").val(d.worldline_salt_key || "");
            $("#wlScheme").val(d.worldline_scheme || "FIRST");
            $("#wlCurrency").val(d.worldline_currency || "INR");
          }
        },
      });

      $form.on("submit", function (e) {
        e.preventDefault();
        const $btn = $("#btnSaveWorldlinePlugin");
        $btn.prop("disabled", true).addClass("is-loading");

        const payload = {
          enable_worldline: $("#wlActiveToggle").is(":checked") ? "1" : "0",
          worldline_mode: $('input[name="worldline_mode"]:checked').val() || "live",
          worldline_merchant_code: $("#wlMerchantCode").val().trim(),
          worldline_salt_key: $("#wlSaltKey").val().trim(),
          worldline_scheme: $("#wlScheme").val().trim(),
          worldline_currency: $("#wlCurrency").val().trim(),
        };

        $.ajax({
          url: "/api/v3/integration/worldline/",
          method: "POST",
          data: JSON.stringify(payload),
          contentType: "application/json",
          dataType: "json",
          success: function (res) {
            $btn.prop("disabled", false).removeClass("is-loading");
            if (res && res.status === "success") {
              self.showToast(res.msg || "Worldline configuration saved.", "success");
            } else {
              self.showToast(res.msg || "Failed to save Worldline settings.", "error");
            }
          },
          error: function () {
            $btn.prop("disabled", false).removeClass("is-loading");
            self.showToast("Network error saving Worldline settings.", "error");
          },
        });
      });
    },

    // PayU
    initPayuPlugin: function () {
      const self = this;
      const $form = $("#pluginPayuForm");
      if (!$form.length) return;

      $.ajax({
        url: "/api/v3/integration/payu/",
        method: "GET",
        dataType: "json",
        success: function (res) {
          if (res && res.status === "success" && res.data) {
            const d = res.data;
            $("#payuActiveToggle").prop("checked", d.enable_payu === "1");
            if (d.payu_mode === "test") {
              $("#payuModeTest").prop("checked", true);
            } else {
              $("#payuModeLive").prop("checked", true);
            }
            $("#payuMerchantKey").val(d.payu_merchant_key || "");
            $("#payuMerchantSalt").val(d.payu_merchant_salt || "");
          }
        },
      });

      $form.on("submit", function (e) {
        e.preventDefault();
        const $btn = $("#btnSavePayuPlugin");
        $btn.prop("disabled", true).addClass("is-loading");

        const payload = {
          enable_payu: $("#payuActiveToggle").is(":checked") ? "1" : "0",
          payu_mode: $('input[name="payu_mode"]:checked').val() || "live",
          payu_merchant_key: $("#payuMerchantKey").val().trim(),
          payu_merchant_salt: $("#payuMerchantSalt").val().trim(),
        };

        $.ajax({
          url: "/api/v3/integration/payu/",
          method: "POST",
          data: JSON.stringify(payload),
          contentType: "application/json",
          dataType: "json",
          success: function (res) {
            $btn.prop("disabled", false).removeClass("is-loading");
            if (res && res.status === "success") {
              self.showToast(res.msg || "PayU configuration saved.", "success");
            } else {
              self.showToast(res.msg || "Failed to save PayU settings.", "error");
            }
          },
          error: function () {
            $btn.prop("disabled", false).removeClass("is-loading");
            self.showToast("Network error saving PayU settings.", "error");
          },
        });
      });
    },

    // Phi Commerce
    initPhiCommercePlugin: function () {
      const self = this;
      const $form = $("#pluginPhiCommerceForm");
      if (!$form.length) return;

      $.ajax({
        url: "/api/v3/integration/phi_commerce/",
        method: "GET",
        dataType: "json",
        success: function (res) {
          if (res && res.status === "success" && res.data) {
            const d = res.data;
            $("#phiActiveToggle").prop("checked", d.enable_phi_commerce === "1");
            if (d.phi_commerce_mode === "test") {
              $("#phiModeTest").prop("checked", true);
            } else {
              $("#phiModeLive").prop("checked", true);
            }
            $("#phiMerchantId").val(d.phi_commerce_merchant_id || "");
            $("#phiEncryptionKey").val(d.phi_commerce_encryption_key || "");
          }
        },
      });

      $form.on("submit", function (e) {
        e.preventDefault();
        const $btn = $("#btnSavePhiCommercePlugin");
        $btn.prop("disabled", true).addClass("is-loading");

        const payload = {
          enable_phi_commerce: $("#phiActiveToggle").is(":checked") ? "1" : "0",
          phi_commerce_mode: $('input[name="phi_commerce_mode"]:checked').val() || "live",
          phi_commerce_merchant_id: $("#phiMerchantId").val().trim(),
          phi_commerce_encryption_key: $("#phiEncryptionKey").val().trim(),
        };

        $.ajax({
          url: "/api/v3/integration/phi_commerce/",
          method: "POST",
          data: JSON.stringify(payload),
          contentType: "application/json",
          dataType: "json",
          success: function (res) {
            $btn.prop("disabled", false).removeClass("is-loading");
            if (res && res.status === "success") {
              self.showToast(res.msg || "Phi Commerce configuration saved.", "success");
            } else {
              self.showToast(res.msg || "Failed to save Phi Commerce settings.", "error");
            }
          },
          error: function () {
            $btn.prop("disabled", false).removeClass("is-loading");
            self.showToast("Network error saving Phi Commerce settings.", "error");
          },
        });
      });
    },

    // Cashfree
    initCashfreePlugin: function () {
      const self = this;
      const $form = $("#pluginCashfreeForm");
      if (!$form.length) return;

      $.ajax({
        url: "/api/v3/integration/cashfree/",
        method: "GET",
        dataType: "json",
        success: function (res) {
          if (res && res.status === "success" && res.data) {
            const d = res.data;
            $("#cfActiveToggle").prop("checked", d.enable_cashfree === "1");
            if (d.cashfree_mode === "test") {
              $("#cfModeTest").prop("checked", true);
            } else {
              $("#cfModeLive").prop("checked", true);
            }
            $("#cfAppId").val(d.cashfree_app_id || "");
            $("#cfSecretKey").val(d.cashfree_secret_key || "");
          }
        },
      });

      $form.on("submit", function (e) {
        e.preventDefault();
        const $btn = $("#btnSaveCashfreePlugin");
        $btn.prop("disabled", true).addClass("is-loading");

        const payload = {
          enable_cashfree: $("#cfActiveToggle").is(":checked") ? "1" : "0",
          cashfree_mode: $('input[name="cashfree_mode"]:checked').val() || "live",
          cashfree_app_id: $("#cfAppId").val().trim(),
          cashfree_secret_key: $("#cfSecretKey").val().trim(),
        };

        $.ajax({
          url: "/api/v3/integration/cashfree/",
          method: "POST",
          data: JSON.stringify(payload),
          contentType: "application/json",
          dataType: "json",
          success: function (res) {
            $btn.prop("disabled", false).removeClass("is-loading");
            if (res && res.status === "success") {
              self.showToast(res.msg || "Cashfree configuration saved.", "success");
            } else {
              self.showToast(res.msg || "Failed to save Cashfree settings.", "error");
            }
          },
          error: function () {
            $btn.prop("disabled", false).removeClass("is-loading");
            self.showToast("Network error saving Cashfree settings.", "error");
          },
        });
      });
    },

    // Google Ads
    initGoogleAdsPlugin: function () {
      const self = this;
      const $form = $("#pluginGoogleAdsForm");
      if (!$form.length) return;

      $.ajax({
        url: "/api/v3/integration/google_ads/",
        method: "GET",
        dataType: "json",
        success: function (res) {
          if (res && res.status === "success" && res.data) {
            const d = res.data;
            $("#gadActiveToggle").prop("checked", d.enable_google_ads === "1");
            $("#gadCustomerId").val(d.google_ads_customer_id || "");
            $("#gadConversionId").val(d.google_ads_conversion_id || "");
            $("#gadConversionLabel").val(d.google_ads_conversion_label || "");
            $("#gadWebhookKey").val(d.google_ads_lead_webhook_key || "gad_secret_key");
          }
        },
      });

      $form.on("submit", function (e) {
        e.preventDefault();
        const $btn = $("#btnSaveGoogleAdsPlugin");
        $btn.prop("disabled", true).addClass("is-loading");

        const payload = {
          enable_google_ads: $("#gadActiveToggle").is(":checked") ? "1" : "0",
          google_ads_customer_id: $("#gadCustomerId").val().trim(),
          google_ads_conversion_id: $("#gadConversionId").val().trim(),
          google_ads_conversion_label: $("#gadConversionLabel").val().trim(),
        };

        $.ajax({
          url: "/api/v3/integration/google_ads/",
          method: "POST",
          data: JSON.stringify(payload),
          contentType: "application/json",
          dataType: "json",
          success: function (res) {
            $btn.prop("disabled", false).removeClass("is-loading");
            if (res && res.status === "success") {
              self.showToast(res.msg || "Google Ads settings saved.", "success");
            } else {
              self.showToast(res.msg || "Failed to save Google Ads settings.", "error");
            }
          },
          error: function () {
            $btn.prop("disabled", false).removeClass("is-loading");
            self.showToast("Network error saving Google Ads settings.", "error");
          },
        });
      });
    },

    // UPI & Dynamic QR
    initUpiPlugin: function () {
      const self = this;
      const $form = $("#pluginUpiForm");
      if (!$form.length) return;

      const updateUpiPreview = function (vpa) {
        const v = vpa || "company@upi";
        $("#previewUpiVpaText").text(v);
        const encoded = encodeURIComponent("upi://pay?pa=" + v + "&pn=TravelBooking&cu=INR");
        $("#previewUpiQrImage").attr("src", "https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=" + encoded);
      };

      $("#upiDetails").on("input", function () {
        updateUpiPreview($(this).val().trim());
      });

      $.ajax({
        url: "/api/v3/integration/upi/",
        method: "GET",
        dataType: "json",
        success: function (res) {
          if (res && res.status === "success" && res.data) {
            const d = res.data;
            $("#upiActiveToggle").prop("checked", d.enable_upi === "1");
            $("#upiDetails").val(d.upi_details || d.pg_upi_address || "");
            $("#upiPayeeName").val(d.bank_ac_name || "");
            $("#upiMcc").val(d.upi_merchant_code || "4722");
            updateUpiPreview(d.upi_details || d.pg_upi_address || "");
          }
        },
      });

      $form.on("submit", function (e) {
        e.preventDefault();
        const $btn = $("#btnSaveUpiPlugin");
        $btn.prop("disabled", true).addClass("is-loading");

        const upiVal = $("#upiDetails").val().trim();
        const payload = {
          enable_upi: $("#upiActiveToggle").is(":checked") ? "1" : "0",
          upi_details: upiVal,
          pg_upi_address: upiVal,
          bank_ac_name: $("#upiPayeeName").val().trim(),
          upi_merchant_code: $("#upiMcc").val().trim(),
        };

        $.ajax({
          url: "/api/v3/integration/upi/",
          method: "POST",
          data: JSON.stringify(payload),
          contentType: "application/json",
          dataType: "json",
          success: function (res) {
            $btn.prop("disabled", false).removeClass("is-loading");
            if (res && res.status === "success") {
              self.showToast(res.msg || "UPI QR configuration saved.", "success");
            } else {
              self.showToast(res.msg || "Failed to save UPI settings.", "error");
            }
          },
          error: function () {
            $btn.prop("disabled", false).removeClass("is-loading");
            self.showToast("Network error saving UPI settings.", "error");
          },
        });
      });
    },

    // Custom Webhooks
    initWebhooksPlugin: function () {
      const self = this;
      const $form = $("#pluginWebhooksForm");
      if (!$form.length) return;

      $.ajax({
        url: "/api/v3/integration/webhooks/",
        method: "GET",
        dataType: "json",
        success: function (res) {
          if (res && res.status === "success" && res.data) {
            const d = res.data;
            $("#whActiveToggle").prop("checked", d.enable_webhooks === "1");
            $("#whLeadUrl").val(d.webhook_lead_created_url || "");
            $("#whPaymentUrl").val(d.webhook_payment_received_url || "");
            $("#whTourUrl").val(d.webhook_tour_booked_url || "");
            $("#whSecretKey").val(d.webhook_secret_key || "");
          }
        },
      });

      $form.on("submit", function (e) {
        e.preventDefault();
        const $btn = $("#btnSaveWebhooksPlugin");
        $btn.prop("disabled", true).addClass("is-loading");

        const payload = {
          enable_webhooks: $("#whActiveToggle").is(":checked") ? "1" : "0",
          webhook_lead_created_url: $("#whLeadUrl").val().trim(),
          webhook_payment_received_url: $("#whPaymentUrl").val().trim(),
          webhook_tour_booked_url: $("#whTourUrl").val().trim(),
        };

        $.ajax({
          url: "/api/v3/integration/webhooks/",
          method: "POST",
          data: JSON.stringify(payload),
          contentType: "application/json",
          dataType: "json",
          success: function (res) {
            $btn.prop("disabled", false).removeClass("is-loading");
            if (res && res.status === "success") {
              self.showToast(res.msg || "Webhooks configuration saved.", "success");
            } else {
              self.showToast(res.msg || "Failed to save Webhook settings.", "error");
            }
          },
          error: function () {
            $btn.prop("disabled", false).removeClass("is-loading");
            self.showToast("Network error saving Webhook settings.", "error");
          },
        });
      });
    },

    // Connect with ChatGPT API
    initChatgptPlugin: function () {
      const self = this;
      const $app = $("#pluginChatgptApp");
      const $form = $("#pluginChatgptForm");
      if (!$app.length || !$form.length) return;

      let hadSavedCustomKey = false;
      let userToggledManually = false;

      const updateSourceBadge = function (data) {
        const $badge = $("#chatgptKeySourceBadge");
        const $hint = $("#chatgptSavedKeyHint");
        const $restoreBtn = $("#btnRestoreDefaultChatgpt");
        if (!$badge.length) return;

        const isActive = data && data.enable_chatgpt_api === "1";
        const hasCustom = !!(data && data.has_custom_key);

        if (isActive && hasCustom) {
          $badge
            .removeClass("v3-badge-amber v3-badge-red")
            .addClass("v3-badge-green")
            .text("Custom API Key Active");
          $hint.text("Saved custom key (" + (data.masked_api_key || "sk-...") + ") is actively replacing the default ChatGPT API.");
        } else if (hasCustom) {
          $badge
            .removeClass("v3-badge-green v3-badge-red")
            .addClass("v3-badge-amber")
            .text("Paused · Using Default API");
          $hint.text("Custom key (" + (data.masked_api_key || "sk-...") + ") is saved but paused. Enable the toggle above to replace the default API.");
        } else {
          $badge
            .removeClass("v3-badge-green v3-badge-red")
            .addClass("v3-badge-amber")
            .text("Using Default API");
          $hint.text("Paste an API key generated from platform.openai.com. Leave disabled to continue using the default key.");
        }

        if (hasCustom) {
          $restoreBtn.removeClass("is-hidden");
        } else {
          $restoreBtn.addClass("is-hidden");
        }
      };

      $.ajax({
        url: "/api/v3/integration/chatgpt/",
        method: "GET",
        dataType: "json",
        success: function (res) {
          if (res && res.status === "success" && res.data) {
            const d = res.data;
            hadSavedCustomKey = !!d.has_custom_key;
            $("#chatgptActiveToggle").prop("checked", d.enable_chatgpt_api === "1");
            $("#chatgptApiKey").val(d.chatgpt_custom_api_key || "");
            if (d.chatgpt_model) {
              $("#chatgptModel").val(d.chatgpt_model);
            }
            updateSourceBadge(d);
          }
        },
        error: function () {
          self.showToast("Failed to load ChatGPT integration settings.", "error");
        },
      });

      $(document)
        .off("change.chatgptPlugin", "#chatgptActiveToggle")
        .on("change.chatgptPlugin", "#chatgptActiveToggle", function () {
          userToggledManually = true;
        });

      $(document)
        .off("input.chatgptPlugin", "#chatgptApiKey")
        .on("input.chatgptPlugin", "#chatgptApiKey", function () {
          const val = ($(this).val() || "").trim();
          if (!hadSavedCustomKey && !userToggledManually && val.length >= 10) {
            $("#chatgptActiveToggle").prop("checked", true);
          }
        });

      $(document)
        .off("click.chatgptPlugin", "#btnToggleChatgptKey")
        .on("click.chatgptPlugin", "#btnToggleChatgptKey", function (e) {
          e.preventDefault();
          const $inp = $("#chatgptApiKey");
          const $icon = $(this).find("i");
          if ($inp.attr("type") === "password") {
            $inp.attr("type", "text");
            $icon.removeClass("fi-rr-eye").addClass("fi-rr-eye-crossed");
            $(this).attr("title", "Hide API key");
          } else {
            $inp.attr("type", "password");
            $icon.removeClass("fi-rr-eye-crossed").addClass("fi-rr-eye");
            $(this).attr("title", "Show API key");
          }
        });

      $(document)
        .off("click.chatgptPlugin", "#btnTestChatgptConnection")
        .on("click.chatgptPlugin", "#btnTestChatgptConnection", function (e) {
          e.preventDefault();
          const apiKey = ($("#chatgptApiKey").val() || "").trim();
          if (!apiKey) {
            self.showToast("Please paste your ChatGPT (OpenAI) API key first.", "error");
            $("#chatgptApiKey").focus();
            return;
          }

          const $testBtn = $(this);
          const originalBtnHtml = '<i class="fi fi-rr-check-circle"></i> <span>Verify API Key</span>';
          $testBtn
            .prop("disabled", true)
            .addClass("is-loading")
            .html('<i class="fi fi-rr-spinner animate-spin"></i> <span>Verifying Key...</span>');
          $("#chatgptTestBadge")
            .removeClass("v3-badge-green v3-badge-red")
            .addClass("v3-badge-amber")
            .html('<i class="fi fi-rr-spinner animate-spin"></i> Checking...');
          $("#chatgptTestFeedback").html(
            '<div class="v3-alert-inline process"><i class="fi fi-rr-spinner animate-spin"></i> <span>Validating API key against OpenAI servers...</span></div>'
          );

          $.ajax({
            url: "/api/v3/integration/chatgpt/",
            method: "POST",
            data: JSON.stringify({
              action: "test_connection",
              chatgpt_custom_api_key: apiKey,
              chatgpt_model: $("#chatgptModel").val() || "gpt-4o-mini",
            }),
            contentType: "application/json",
            dataType: "json",
            success: function (res) {
              $testBtn.prop("disabled", false).removeClass("is-loading");
              if (res && res.status === "success") {
                $testBtn.html('<i class="fi fi-rr-check"></i> <span>Key Verified!</span>');
                $("#chatgptTestBadge")
                  .removeClass("v3-badge-amber v3-badge-red")
                  .addClass("v3-badge-green")
                  .html('<i class="fi fi-rr-check"></i> Verified');
                $("#chatgptTestFeedback").html(
                  '<div class="v3-alert-inline info"><i class="fi fi-rr-check"></i> <span>' +
                    self.esc(res.msg || "OpenAI API key verified!") +
                    "</span></div>"
                );
                self.showToast(res.msg || "OpenAI API key verified!", "success");
                setTimeout(function () {
                  $testBtn.html(originalBtnHtml);
                }, 4000);
              } else {
                $testBtn.html('<i class="fi fi-rr-check-circle"></i> <span>Retry Verification</span>');
                $("#chatgptTestBadge")
                  .removeClass("v3-badge-amber v3-badge-green")
                  .addClass("v3-badge-red")
                  .html('<i class="fi fi-rr-cross"></i> Invalid');
                $("#chatgptTestFeedback").html(
                  '<div class="v3-alert-inline error"><i class="fi fi-rr-cross"></i> <span>' +
                    self.esc((res && res.msg) || "Verification failed.") +
                    "</span></div>"
                );
                self.showToast((res && res.msg) || "Verification failed.", "error");
              }
            },
            error: function () {
              $testBtn.prop("disabled", false).removeClass("is-loading").html(originalBtnHtml);
              $("#chatgptTestBadge")
                .removeClass("v3-badge-amber v3-badge-green")
                .addClass("v3-badge-red")
                .html('<i class="fi fi-rr-cross"></i> Error');
              $("#chatgptTestFeedback").html(
                '<div class="v3-alert-inline error"><i class="fi fi-rr-cross"></i> <span>Network error communicating with verification endpoint.</span></div>'
              );
              self.showToast("Network error verifying OpenAI API key.", "error");
            },
          });
        });

      $(document)
        .off("click.chatgptPlugin", "#btnRestoreDefaultChatgpt")
        .on("click.chatgptPlugin", "#btnRestoreDefaultChatgpt", function (e) {
          e.preventDefault();
          const $btn = $(this);

          const executeRestore = function () {
            $btn.prop("disabled", true).addClass("is-loading");
            $.ajax({
              url: "/api/v3/integration/chatgpt/",
              method: "POST",
              data: JSON.stringify({ action: "restore_default" }),
              contentType: "application/json",
              dataType: "json",
              success: function (res) {
                $btn.prop("disabled", false).removeClass("is-loading");
                if (res && res.status === "success") {
                  hadSavedCustomKey = false;
                  userToggledManually = false;
                  $("#chatgptActiveToggle").prop("checked", false);
                  $("#chatgptApiKey").val("");
                  $("#chatgptTestFeedback").empty();
                  $("#chatgptTestBadge")
                    .removeClass("v3-badge-red v3-badge-amber")
                    .addClass("v3-badge-green")
                    .text("Ready to Verify");
                  updateSourceBadge(res.data || { enable_chatgpt_api: "0", has_custom_key: false });
                  self.updateAsidePluginState("chatgpt", false);
                  self.showToast(res.msg || "Restored default ChatGPT API.", "success");
                } else {
                  self.showToast((res && res.msg) || "Failed to restore default ChatGPT API.", "error");
                }
              },
              error: function () {
                $btn.prop("disabled", false).removeClass("is-loading");
                self.showToast("Network error restoring default ChatGPT API.", "error");
              },
            });
          };

          if (typeof Swal !== "undefined" && typeof Swal.fire === "function") {
            const isV9Plus = Swal.version && parseInt(String(Swal.version).split(".")[0], 10) >= 9;
            const opts = {
              title: "Restore Default ChatGPT API?",
              text: "Your custom OpenAI API key will be removed and AI features will fall back to the default ChatGPT API.",
              showCancelButton: true,
              confirmButtonText: "Yes, Restore Default",
              cancelButtonText: "Keep Custom Key",
            };
            opts[isV9Plus ? "icon" : "type"] = "warning";
            Swal.fire(opts).then(function (result) {
              if (result && (result.isConfirmed || result.value === true)) {
                executeRestore();
              }
            });
          } else if (window.confirm("Remove your custom OpenAI API key and restore the default ChatGPT API?")) {
            executeRestore();
          }
        });

      $(document)
        .off("submit.chatgptPlugin", "#pluginChatgptForm")
        .on("submit.chatgptPlugin", "#pluginChatgptForm", function (e) {
          e.preventDefault();
          const isActive = $("#chatgptActiveToggle").is(":checked");
          const apiKey = ($("#chatgptApiKey").val() || "").trim();
          const model = $("#chatgptModel").val() || "gpt-4o-mini";

          if (apiKey !== "" && (apiKey.indexOf("sk-") !== 0 || apiKey.length < 20 || /\s/.test(apiKey))) {
            self.showToast('Invalid OpenAI API key format. Keys must start with "sk-" and contain no spaces.', "error");
            $("#chatgptApiKey").focus();
            return;
          }

          if (isActive && apiKey === "") {
            self.showToast("Please paste your ChatGPT (OpenAI) API key before activating.", "error");
            $("#chatgptApiKey").focus();
            return;
          }

          const $btn = $("#btnSaveChatgptPlugin");
          $btn.prop("disabled", true).addClass("is-loading");

          $.ajax({
            url: "/api/v3/integration/chatgpt/",
            method: "POST",
            data: JSON.stringify({
              action: "save",
              enable_chatgpt_api: isActive ? "1" : "0",
              chatgpt_custom_api_key: apiKey,
              chatgpt_model: model,
            }),
            contentType: "application/json",
            dataType: "json",
            success: function (res) {
              $btn.prop("disabled", false).removeClass("is-loading");
              if (res && res.status === "success") {
                const d = res.data || {};
                hadSavedCustomKey = !!d.has_custom_key;
                updateSourceBadge(d);
                self.updateAsidePluginState("chatgpt", d.enable_chatgpt_api === "1");
                self.showToast(res.msg || "ChatGPT API configuration saved.", "success");
              } else {
                self.showToast((res && res.msg) || "Failed to save ChatGPT API settings.", "error");
              }
            },
            error: function (xhr) {
              $btn.prop("disabled", false).removeClass("is-loading");
              let errMsg = "Network error saving ChatGPT API settings.";
              if (xhr && xhr.responseJSON && xhr.responseJSON.msg) {
                errMsg = xhr.responseJSON.msg;
              }
              self.showToast(errMsg, "error");
            },
          });
        });
    },


    // -------------------------------------------------------------
    // Facebook Pages Overview Manager (Live Search & Fast Copy)
    // -------------------------------------------------------------
    initFacebookPagesOverview: function () {
      const $app = $("#fbIntegrationApp");
      if (!$app.length) return;

      const self = this;

      // Live search filter across connected Facebook pages
      $(document).off("input.fbPageSearch").on("input.fbPageSearch", "#fbPageSearchInput", function () {
        const query = ($(this).val() || "").toLowerCase().trim();
        const $cards = $app.find(".fb-page-card");
        let visibleCount = 0;

        $cards.each(function () {
          const $card = $(this);
          const name = ($card.attr("data-page-name") || "").toLowerCase();
          const pageId = ($card.attr("data-page-id") || "").toLowerCase();
          const category = ($card.attr("data-page-category") || "").toLowerCase();

          if (!query || name.indexOf(query) > -1 || pageId.indexOf(query) > -1 || category.indexOf(query) > -1) {
            $card.show();
            visibleCount++;
          } else {
            $card.hide();
          }
        });

        const $noResults = $("#fbPagesNoResults");
        if (visibleCount === 0 && query) {
          $noResults.show();
        } else {
          $noResults.hide();
        }
      });

      // One-click copy for Page ID chip
      $(document).off("click.fbCopyPageId").on("click.fbCopyPageId", ".btn-copy-id-chip, .fb-page-id-chip", function (e) {
        e.preventDefault();
        e.stopPropagation();
        const $chip = $(this).closest(".fb-page-id-chip");
        const $btn = $chip.find(".btn-copy-id-chip");
        const text = $btn.attr("data-copy") || $chip.find(".id-val").text().trim();
        if (!text) return;

        if (navigator.clipboard) {
          navigator.clipboard.writeText(text).then(function () {
            $btn.html('<i class="fi fi-rr-check"></i>');
            self.showToast("Copied Page ID: " + text, "success");
            setTimeout(function () {
              $btn.html('<i class="fi fi-rr-copy"></i>');
            }, 1800);
          });
        }
      });
    },


    // -------------------------------------------------------------
    // Facebook Page Forms Manager (Search & Real-Time Sync)
    // -------------------------------------------------------------
    initFacebookPageForms: function () {
      const $app = $("#fbFormsPageApp");
      if (!$app.length) return;

      const self = this;
      const pageId = $app.data("page-id") || "";

      // Real-time table search for forms
      $(document).off("input.fbFormSearch").on("input.fbFormSearch", "#fbFormSearchInput", function () {
        const query = ($(this).val() || "").toLowerCase().trim();
        const $rows = $("#fbFormsTableBody tr.fb-form-row");

        $rows.each(function () {
          const text = $(this).text().toLowerCase();
          if (!query || text.indexOf(query) > -1) {
            $(this).show();
          } else {
            $(this).hide();
          }
        });

        const visibleCount = $("#fbFormsTableBody tr.fb-form-row:visible").length;
        $("#formsCountBadge").text(visibleCount + " Active");
      });

      // Sync lead forms from Facebook via AJAX
      $(document).off("click.fbSyncForms").on("click.fbSyncForms", "#btnSyncFbForms, #btnSyncFbFormsEmpty", function (e) {
        e.preventDefault();
        const $btn = $(this);
        const targetPageId = $btn.data("page-id") || $btn.attr("data-page-id") || pageId || ($("#fbFormsPageApp").data("page-id")) || ($("#fbFormsPageApp").attr("data-page-id")) || "";
        if (!targetPageId) return;

        const originalHtml = $btn.html();
        $btn.prop("disabled", true).addClass("is-loading").html('<i class="fi fi-rr-spinner spinner"></i> <span>Syncing Forms...</span>');

        $.ajax({
          url: "/api/v3/integration/facebook/?action=sync_forms&page_id=" + encodeURIComponent(targetPageId),
          method: "POST",
          data: JSON.stringify({
            action: "sync_forms",
            page_id: targetPageId
          }),
          contentType: "application/json",
          dataType: "json",
          success: function (res) {
            $btn.prop("disabled", false).removeClass("is-loading").html(originalHtml);
            if (res && res.status === "success") {
              if (res.last_sync_time) {
                $("#fbPageLastSyncBadge").html('<i class="fi fi-rr-refresh"></i> Last Synced: Just now');
              }
              self.showToast(res.message || "Lead Forms synchronized from Facebook.", "success");
              setTimeout(function () {
                window.location.reload();
              }, 600);
            } else {
              self.showToast((res && (res.message || res.msg)) || "Failed to synchronize forms from Facebook.", "error");
            }
          },
          error: function (xhr) {
            $btn.prop("disabled", false).removeClass("is-loading").html(originalHtml);
            let errMsg = "Network error synchronizing Facebook forms.";
            try {
              const parsed = JSON.parse(xhr.responseText);
              if (parsed && (parsed.message || parsed.msg)) errMsg = parsed.message || parsed.msg;
            } catch (err) {}
            self.showToast(errMsg, "error");
          }
        });
      });
    },

    // -------------------------------------------------------------
    // Facebook Form Leads Viewer (Pagination, 20 Leads Fetch, CRM Sync)
    // -------------------------------------------------------------
    initFacebookFormLeads: function () {
      const $wrap = $("#fbFormLeadsApp");
      if (!$wrap.length) return;

      const self = this;
      let isLoading = false;

      function formatNumber(num) {
        return (num || 0).toString().replace(/\B(?=(\d{3})+(?!\d))/g, ",");
      }

      function escapeHtml(str) {
        if (!str) return "";
        return String(str)
          .replace(/&/g, "&amp;")
          .replace(/</g, "&lt;")
          .replace(/>/g, "&gt;")
          .replace(/"/g, "&quot;")
          .replace(/'/g, "&#039;");
      }

      function fetchPageLeads(targetPage, cursorAfter, cursorBefore) {
        if (isLoading) return;
        isLoading = true;

        const formId = $wrap.attr("data-form-id") || "";
        const limit = 20;

        const $tbody = $("#fbLeadsTableBody");
        $tbody.html(
          '<tr><td colspan="7" class="text-center py-4">' +
            '<div class="v3-table-loader-wrap">' +
              '<i class="fi fi-rr-spinner spinner v3-loader-spinner-icon"></i>' +
              '<span class="v3-table-loader-text">Fetching next set of leads from Facebook...</span>' +
            '</div>' +
          '</td></tr>'
        );

        $("#leadPrevPageBtn, #leadNextPageBtn").prop("disabled", true);

        const params = {
          action: "get_leads",
          form_id: formId,
          page: targetPage,
          limit: limit
        };
        if (cursorAfter) params.after = cursorAfter;
        if (cursorBefore) params.before = cursorBefore;

        $.ajax({
          url: "/api/v3/integration/facebook/?action=get_leads",
          method: "GET",
          data: params,
          dataType: "json",
          success: function (res) {
            isLoading = false;
            if (res && res.status === "success" && Array.isArray(res.data)) {
              renderLeadRows(res.data);

              // Update pagination state
              const pag = res.pagination || {};
              $wrap.attr("data-current-page", pag.page || targetPage);
              $wrap.attr("data-after", pag.after || "");
              $wrap.attr("data-before", pag.before || "");

              $("#leadPaginationInfo").text(
                "Showing " + (pag.start || 0) + " to " + (pag.end || 0) + " of " + formatNumber(pag.total || 0) + " campaign leads"
              );
              $("#leadPageIndicator").text(
                "Page " + (pag.page || targetPage) + " of " + (pag.total_pages || 1)
              );

              $("#leadPrevPageBtn").prop("disabled", !pag.has_prev);
              $("#leadNextPageBtn").prop("disabled", !pag.has_next);

              if (pag.total !== undefined) {
                $("#headerCampaignLeadsBadge").html('<i class="fi fi-rr-users"></i> ' + formatNumber(pag.total) + ' Campaign Leads');
                $("#kpiTotalCampaignLeads").text(formatNumber(pag.total));
                $("#tableHeaderLeadCount").text(formatNumber(pag.total) + " Campaign Leads");
              }

              // Update URL state without reloading
              const newUrl = window.location.pathname + "?id=" + encodeURIComponent(formId) + "&page=" + (pag.page || targetPage) + (pag.after ? "&after=" + encodeURIComponent(pag.after) : "");
              if (window.history && window.history.pushState) {
                window.history.pushState(null, "", newUrl);
              }
            } else {
              $tbody.html(
                '<tr><td colspan="7" class="v3-table-empty-td">' +
                  '<div class="v3-table-empty-state is-error">' +
                    '<div class="v3-table-empty-icon">' +
                      '<i class="fi fi-rr-exclamation"></i>' +
                    '</div>' +
                    '<h4>Unable to Retrieve Leads</h4>' +
                    '<p>' + ((res && (res.message || res.msg)) || "Failed to load leads from Facebook.") + '</p>' +
                    '<div class="v3-table-empty-actions">' +
                      '<button type="button" class="v3-btn-secondary" id="btnRetryFetchLeads">' +
                        '<i class="fi fi-rr-refresh"></i> <span>Retry Fetch</span>' +
                      '</button>' +
                    '</div>' +
                  '</div>' +
                '</td></tr>'
              );
              $("#leadPrevPageBtn, #leadNextPageBtn").prop("disabled", false);
            }
          },
          error: function (xhr) {
            isLoading = false;
            let errMsg = "Network error communicating with leads API.";
            try {
              const parsed = JSON.parse(xhr.responseText);
              if (parsed && (parsed.message || parsed.msg)) errMsg = parsed.message || parsed.msg;
            } catch (e) {}
            $tbody.html(
              '<tr><td colspan="7" class="v3-table-empty-td">' +
                '<div class="v3-table-empty-state is-error">' +
                  '<div class="v3-table-empty-icon">' +
                    '<i class="fi fi-rr-exclamation"></i>' +
                  '</div>' +
                  '<h4>Unable to Retrieve Leads</h4>' +
                  '<p>' + errMsg + '</p>' +
                  '<div class="v3-table-empty-actions">' +
                    '<button type="button" class="v3-btn-secondary" id="btnRetryFetchLeads">' +
                      '<i class="fi fi-rr-refresh"></i> <span>Retry Fetch</span>' +
                    '</button>' +
                  '</div>' +
                '</div>' +
              '</td></tr>'
            );
            $("#leadPrevPageBtn, #leadNextPageBtn").prop("disabled", false);
          }
        });
      }

      function renderLeadRows(leads) {
        const $tbody = $("#fbLeadsTableBody");
        $tbody.empty();

        if (!leads.length) {
          $tbody.html(
            '<tr>' +
              '<td colspan="7" class="v3-table-empty-td">' +
                '<div class="v3-table-empty-state">' +
                  '<div class="v3-table-empty-icon">' +
                    '<i class="fi fi-rr-users"></i>' +
                  '</div>' +
                  '<h4>No Leads Received Yet</h4>' +
                  '<p>This Facebook Lead Ad form has not captured any submissions yet. Once prospects submit this form on Facebook or Instagram, leads will stream directly into this table in real time.</p>' +
                  '<div class="v3-table-empty-actions">' +
                    '<button type="button" class="v3-btn-secondary" id="btnEmptyRefreshLeads">' +
                      '<i class="fi fi-rr-refresh"></i> <span>Refresh Leads Now</span>' +
                    '</button>' +
                  '</div>' +
                '</div>' +
              '</td>' +
            '</tr>'
          );
          return;
        }

        leads.forEach(function (lead) {
          const leadPayload = {
            id: lead.id,
            created_time: lead.created_time,
            full_name: lead.full_name,
            phone: lead.phone,
            email: lead.email,
            questions: lead.questions,
            is_synced: lead.is_synced,
            crm_enquiry_id: lead.crm_enquiry_id
          };
          const jsonEncoded = encodeURIComponent(JSON.stringify(leadPayload));
          const timeParts = (lead.created_time || "N/A").split(",");
          const datePart = timeParts[0] || "N/A";
          const hourPart = timeParts[1] ? timeParts[1].trim() : "";

          let contactHtml = "";
          if (lead.phone) {
            const cleanWa = String(lead.phone).replace(/[^0-9]/g, "");
            const waNum = (cleanWa.length === 10) ? ("91" + cleanWa) : cleanWa;
            const waUrl = "https://wa.me/" + waNum + "?text=" + encodeURIComponent("Hello " + (lead.full_name || "") + ", thank you for your enquiry on Facebook. How may we assist you?");
            contactHtml += 
              '<div class="fb-contact-phone-row">' +
                '<a href="tel:' + escapeHtml(lead.phone) + '" class="fb-contact-link phone"><i class="fi fi-rr-phone-call"></i> <span>' + escapeHtml(lead.phone) + '</span></a>' +
                '<a href="' + waUrl + '" target="_blank" rel="noopener noreferrer" class="fb-wa-action-btn" title="Chat on WhatsApp"><i class="fi fi-brands-whatsapp"></i></a>' +
              '</div>';
          }
          if (lead.email) {
            contactHtml += '<a href="mailto:' + escapeHtml(lead.email) + '" class="fb-contact-link email"><i class="fi fi-rr-envelope"></i> <span>' + escapeHtml(lead.email) + '</span></a>';
          }
          if (!lead.phone && !lead.email) {
            contactHtml = '<span class="fb-contact-empty">—</span>';
          }

          let respHtml = "";
          if (lead.questions && lead.questions.length > 0) {
            const firstTwo = lead.questions.slice(0, 2);
            firstTwo.forEach(function (q) {
              respHtml += '<span class="v3-response-chip" title="' + escapeHtml(q.label + ': ' + q.val) + '"><span class="chip-label">' + escapeHtml(q.label) + ':</span> <span class="chip-val">' + escapeHtml(q.val) + '</span></span> ';
            });
            if (lead.questions.length > 2) {
              respHtml += '<button type="button" class="v3-chip-more btn-view-lead-modal" data-lead="' + jsonEncoded + '" title="Click to view all responses">+' + (lead.questions.length - 2) + ' more</button>';
            }
          } else {
            respHtml = '<span class="v3-response-chip is-default">Default Ad Capture</span>';
          }

          // Dynamic Avatar Color Variant
          const avatarVariants = ['avatar-blue', 'avatar-indigo', 'avatar-purple', 'avatar-emerald', 'avatar-amber'];
          let charSum = 0;
          for (let c = 0; c < (lead.full_name || "").length; c++) {
            charSum += lead.full_name.charCodeAt(c);
          }
          const avatarClass = avatarVariants[charSum % 5];

          // Lead ID with One-Click Copy
          const leadIdHtml =
            '<div class="v3-lead-id-wrap">' +
              '<span class="v3-code-pill" title="Lead ID: ' + escapeHtml(lead.id) + '">' + escapeHtml(lead.id) + '</span>' +
              '<button type="button" class="v3-copy-chip-btn btn-copy-lead-id" data-copy="' + escapeHtml(lead.id) + '" title="Copy Lead ID">' +
                '<i class="fi fi-rr-copy"></i>' +
              '</button>' +
            '</div>';

          // CRM Sync Column HTML
          let crmSyncHtml = "";
          if (lead.is_synced) {
            crmSyncHtml =
              '<div class="v3-crm-sync-status-group">' +
                '<span class="v3-sync-badge is-synced" title="Lead successfully ingested into CRM">' +
                  '<span class="status-pulse-dot"></span>' +
                  '<span>Synced to CRM</span>' +
                '</span>' +
                (lead.crm_enquiry_id
                  ? '<a href="/dashboard/leads/view/?id=' + lead.crm_enquiry_id + '" class="v3-crm-link-chip" title="Open Enquiry #' + lead.crm_enquiry_id + ' in CRM">' +
                      '<i class="fi fi-rr-arrow-up-right-from-square"></i>' +
                      '<span>Enquiry #' + lead.crm_enquiry_id + '</span>' +
                    '</a>'
                  : '') +
              '</div>';
          } else {
            crmSyncHtml =
              '<div class="v3-crm-sync-status-group">' +
                '<span class="v3-sync-badge is-pending" title="Lead pending CRM ingestion">' +
                  '<span class="status-pulse-dot dot-amber"></span>' +
                  '<span>Not in CRM</span>' +
                '</span>' +
                '<button type="button" class="btn-v3-sync-now btn-sync-lead-crm" data-lead-id="' + escapeHtml(lead.id) + '" data-form-id="' + escapeHtml($wrap.attr("data-form-id") || "") + '" title="Push lead into CRM immediately">' +
                  '<i class="fi fi-rr-cloud-upload"></i>' +
                  '<span>Sync to CRM</span>' +
                '</button>' +
              '</div>';
          }

          const destBadge = lead.destination
            ? '<span class="v3-lead-dest-chip" title="Destination: ' + escapeHtml(lead.destination) + '"><i class="fi fi-rr-map-marker"></i> ' + escapeHtml(lead.destination) + '</span>'
            : '<span class="v3-lead-source-chip"><i class="fi fi-brands-facebook"></i> Meta Lead</span>';

          const rowHtml =
            '<tr class="fb-lead-row" data-lead-id="' + escapeHtml(lead.id) + '">' +
              '<td>' +
                '<div class="fb-lead-date-box">' +
                  '<span class="lead-date">' + escapeHtml(datePart) + '</span>' +
                  '<span class="lead-time"><i class="fi fi-rr-clock-three"></i> ' + escapeHtml(hourPart) + '</span>' +
                '</div>' +
              '</td>' +
              '<td>' +
                '<div class="v3-table-form-cell">' +
                  '<div class="fb-lead-avatar ' + avatarClass + '">' + escapeHtml(lead.initial || "F") + '</div>' +
                  '<div class="v3-table-form-info">' +
                    '<h4 class="lead-customer-name" title="' + escapeHtml(lead.full_name) + '">' + escapeHtml(lead.full_name) + '</h4>' +
                    '<div class="lead-sub-chips">' + destBadge + '</div>' +
                  '</div>' +
                '</div>' +
              '</td>' +
              '<td><div class="fb-contact-cell">' + contactHtml + '</div></td>' +
              '<td><div class="v3-response-pills-wrap">' + respHtml + '</div></td>' +
              '<td>' + leadIdHtml + '</td>' +
              '<td class="crm-sync-status-cell">' + crmSyncHtml + '</td>' +
              '<td class="text-end">' +
                '<button type="button" class="v3-btn-table-action btn-view-lead-modal" data-lead="' + jsonEncoded + '" title="Open Full Lead Profile">' +
                  '<i class="fi fi-rr-eye"></i> <span>View Details</span>' +
                '</button>' +
              '</td>' +
            '</tr>';

          $tbody.append(rowHtml);
        });
      }

      // Next Page Click Handler
      $(document).off("click.fbLeadNext").on("click.fbLeadNext", "#leadNextPageBtn", function (e) {
        e.preventDefault();
        const curPage = parseInt($wrap.attr("data-current-page") || "1", 10);
        const nextCursor = $wrap.attr("data-after") || "";
        fetchPageLeads(curPage + 1, nextCursor, null);
      });

      // Previous Page Click Handler
      $(document).off("click.fbLeadPrev").on("click.fbLeadPrev", "#leadPrevPageBtn", function (e) {
        e.preventDefault();
        const curPage = parseInt($wrap.attr("data-current-page") || "1", 10);
        const prevCursor = $wrap.attr("data-before") || "";
        if (curPage > 1) {
          fetchPageLeads(curPage - 1, null, prevCursor);
        }
      });

      // Refresh / Retry Leads Button Handlers
      $(document).off("click.fbRefreshLeads").on("click.fbRefreshLeads", "#btnRefreshFbLeads, #btnRetryFetchLeads, #btnEmptyRefreshLeads", function (e) {
        e.preventDefault();
        fetchPageLeads(1, null, null);
      });

      // Client-side quick filter on current 20 leads
      $(document).off("input.fbLeadSearch").on("input.fbLeadSearch", "#leadSearchInput", function () {
        const query = ($(this).val() || "").toLowerCase().trim();
        const $rows = $("#fbLeadsTableBody tr.fb-lead-row");

        $rows.each(function () {
          const text = $(this).text().toLowerCase();
          if (!query || text.indexOf(query) > -1) {
            $(this).show();
          } else {
            $(this).hide();
          }
        });
      });

      // Sync Single Lead to CRM
      $(document).off("click.fbSyncLead").on("click.fbSyncLead", ".btn-sync-lead-crm", function (e) {
        e.preventDefault();
        const $btn = $(this);
        const leadId = $btn.data("lead-id");
        const formId = $btn.data("form-id") || $wrap.attr("data-form-id") || "";
        if (!leadId || !formId) return;

        const $group = $btn.closest(".v3-crm-sync-status-group");
        $btn.prop("disabled", true).addClass("is-loading");
        $group.html('<span class="v3-sync-badge is-pending"><i class="fi fi-rr-spinner spinner"></i> <span>Syncing...</span></span>');

        $.ajax({
          url: "/api/v3/integration/facebook/?action=sync_single_lead",
          method: "POST",
          data: JSON.stringify({
            action: "sync_single_lead",
            form_id: formId,
            lead_id: leadId
          }),
          contentType: "application/json",
          dataType: "json",
          success: function (res) {
            if (res && res.status === "success" && res.enquiry_id) {
              const $cell = $group.closest(".crm-sync-status-cell");
              $cell.html(
                '<div class="v3-crm-sync-status-group">' +
                  '<span class="v3-sync-badge is-synced" title="Lead successfully ingested into CRM">' +
                    '<span class="status-pulse-dot"></span>' +
                    '<span>Synced to CRM</span>' +
                  '</span>' +
                  '<a href="/dashboard/leads/view/?id=' + res.enquiry_id + '" class="v3-crm-link-chip" title="Open Enquiry #' + res.enquiry_id + ' in CRM">' +
                    '<i class="fi fi-rr-arrow-up-right-from-square"></i>' +
                    '<span>Enquiry #' + res.enquiry_id + '</span>' +
                  '</a>' +
                '</div>'
              );
              self.showToast(res.message || "Lead #" + res.enquiry_id + " synced to CRM.", "success");
            } else {
              $group.html(
                '<span class="v3-sync-badge is-pending" title="Lead pending CRM ingestion"><span class="status-pulse-dot dot-amber"></span><span>Not in CRM</span></span>' +
                '<button type="button" class="btn-v3-sync-now btn-sync-lead-crm" data-lead-id="' + escapeHtml(leadId) + '" data-form-id="' + escapeHtml(formId) + '" title="Push lead into CRM immediately">' +
                  '<i class="fi fi-rr-cloud-upload"></i> <span>Push to CRM</span>' +
                '</button>'
              );
              self.showToast((res && res.msg) || "Failed to sync lead into CRM.", "error");
            }
          },
          error: function () {
            $group.html(
              '<span class="v3-sync-badge is-pending" title="Lead pending CRM ingestion"><span class="status-pulse-dot dot-amber"></span><span>Not in CRM</span></span>' +
              '<button type="button" class="btn-v3-sync-now btn-sync-lead-crm" data-lead-id="' + escapeHtml(leadId) + '" data-form-id="' + escapeHtml(formId) + '" title="Push lead into CRM immediately">' +
                '<i class="fi fi-rr-cloud-upload"></i> <span>Push to CRM</span>' +
              '</button>'
            );
            self.showToast("Network error syncing lead to CRM.", "error");
          }
        });
      });

      // Copy Lead ID chip handler
      $(document).off("click.fbCopyLeadId").on("click.fbCopyLeadId", ".btn-copy-lead-id", function (e) {
        e.preventDefault();
        const $btn = $(this);
        const text = $btn.attr("data-copy") || "";
        if (!text) return;
        if (navigator.clipboard) {
          navigator.clipboard.writeText(text).then(function () {
            $btn.addClass("copied").html('<i class="fi fi-rr-check"></i>');
            self.showToast("Copied ID: " + text, "success");
            setTimeout(function () {
              $btn.removeClass("copied").html('<i class="fi fi-rr-copy"></i>');
            }, 1800);
          });
        }
      });

      // View Details Modal Handler
      $(document).off("click.fbLeadModal").on("click.fbLeadModal", ".btn-view-lead-modal", function () {
        const leadJsonStr = $(this).attr("data-lead");
        if (!leadJsonStr) return;

        try {
          const lead = JSON.parse(decodeURIComponent(leadJsonStr));
          $("#fbModalLeadName").text(lead.full_name || "Facebook Lead");
          $("#fbModalLeadId").text(lead.id || "N/A");
          $("#fbModalCreatedTime").text(lead.created_time || "N/A");

          const $syncBadge = $("#fbModalSyncStatus");
          if (lead.is_synced) {
            $syncBadge.html(
              '<div class="v3-crm-sync-pill is-synced">' +
                '<span class="v3-sync-status-tag"><span class="status-pulse-dot"></span><span>Synced</span></span>' +
                (lead.crm_enquiry_id
                  ? '<a href="/dashboard/leads/view/?id=' + lead.crm_enquiry_id + '" class="v3-sync-enquiry-link" title="Open in CRM"><span class="enquiry-tag">#' + lead.crm_enquiry_id + '</span> <i class="fi fi-rr-arrow-up-right-from-square"></i></a>'
                  : '') +
              '</div>'
            );
            $("#fbModalCrmLeadBtn").attr("href", "/dashboard/leads/view/?id=" + lead.crm_enquiry_id);
          } else {
            $syncBadge.html(
              '<div class="v3-crm-sync-pill is-pending">' +
                '<span class="v3-sync-status-tag"><span class="status-pulse-dot"></span><span>Not Synced</span></span>' +
              '</div>'
            );
            $("#fbModalCrmLeadBtn").attr("href", "/dashboard/leads/list/");
          }

          const $contactCard = $("#fbModalContactInfo");
          $contactCard.empty();

          if (lead.phone) {
            $contactCard.append(
              '<div class="fb-modal-contact-row">' +
                '<i class="fi fi-rr-phone-call fb-modal-contact-icon"></i>' +
                '<span class="fb-modal-contact-text">Phone: <a href="tel:' + escapeHtml(lead.phone) + '">' + escapeHtml(lead.phone) + '</a></span>' +
                '<button type="button" class="btn-copy-mini fb-modal-btn-copy" data-copy="' + escapeHtml(lead.phone) + '" title="Copy Phone"><i class="fi fi-rr-copy"></i></button>' +
              '</div>'
            );
          }
          if (lead.email) {
            $contactCard.append(
              '<div class="fb-modal-contact-row">' +
                '<i class="fi fi-rr-envelope fb-modal-contact-icon"></i>' +
                '<span class="fb-modal-contact-text">Email: <a href="mailto:' + escapeHtml(lead.email) + '">' + escapeHtml(lead.email) + '</a></span>' +
                '<button type="button" class="btn-copy-mini fb-modal-btn-copy" data-copy="' + escapeHtml(lead.email) + '" title="Copy Email"><i class="fi fi-rr-copy"></i></button>' +
              '</div>'
            );
          }
          if (!lead.phone && !lead.email) {
            $contactCard.append(
              '<div class="fb-modal-contact-empty">Contact details are not available or restricted for this role.</div>'
            );
          }

          const $qaList = $("#fbModalQAList");
          $qaList.empty();

          if (lead.questions && lead.questions.length > 0) {
            lead.questions.forEach(function (q) {
              $qaList.append(
                '<div class="fb-modal-qa-card">' +
                  '<div class="qa-q">' + escapeHtml(q.label || "Question") + '</div>' +
                  '<div class="qa-a">' + escapeHtml(q.val || "—") + '</div>' +
                '</div>'
              );
            });
          } else {
            $qaList.append(
              '<div class="fb-modal-qa-empty">No additional question responses in this submission.</div>'
            );
          }

          $("#fbLeadDetailsModalOverlay").addClass("is-active active").show();
        } catch (e) {
          console.error("Error parsing lead data", e);
        }
      });

      // Dismiss Modal
      $(document).off("click.fbModalDismiss").on("click.fbModalDismiss", "#fbModalCloseBtn, .btn-modal-dismiss, #fbLeadDetailsModalOverlay", function (e) {
        if (e.target === this || $(this).is("#fbModalCloseBtn") || $(this).hasClass("btn-modal-dismiss")) {
          $("#fbLeadDetailsModalOverlay").removeClass("is-active active").hide();
        }
      });

      // Copy mini button inside modal
      $(document).off("click.fbCopyMini").on("click.fbCopyMini", ".btn-copy-mini", function () {
        const text = $(this).attr("data-copy");
        if (text && navigator.clipboard) {
          navigator.clipboard.writeText(text).then(function () {
            self.showToast("Copied to clipboard!", "success");
          });
        }
      });
    },

    // -------------------------------------------------------------
    // 5. Social Video Hub Plugin (/dashboard/integration/social_video_hub/)
    // -------------------------------------------------------------
    initSocialVideoHub: function () {
      if (!$("#svhApp").length) return;
      this.loadSocialVideoHub();
      this.bindSocialVideoHubEventsOnce();
    },

    bindSocialVideoHubEventsOnce: function () {
      if (this.svhBound) return;
      this.svhBound = true;
      const self = this;

      $(document).on("change", "#svhPluginToggle", function () {
        const isChecked = $(this).is(":checked");
        self.togglePlugin("social_video_hub", "enable_social_video_hub", isChecked, function (ok) {
          if (ok) {
            $("#svhStatState").text(isChecked ? "Active" : "Disabled");
          } else {
            $("#svhPluginToggle").prop("checked", !isChecked);
          }
        });
      });

      $(document).on("change", "#svhStatusFilter", function () {
        self.loadSocialVideoHub();
      });

      $(document).on("input", "#svhSearchInput", function () {
        clearTimeout(self.svhSearchTimer);
        self.svhSearchTimer = setTimeout(function () {
          self.loadSocialVideoHub();
        }, 300);
      });

      $(document).on("change", "#svhFieldThumb", function () {
        const file = this.files && this.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = function (ev) {
          $("#svhFieldRemoveImg").val("0");
          $("#svhThumbPreviewImg").attr("src", ev.target.result);
          $("#svhThumbPreviewWrap").removeClass("ev-hidden");
          $("#svhThumbUploadBox").addClass("ev-hidden");
        };
        reader.readAsDataURL(file);
      });

      $(document).on("click", "#svhThumbRemoveBtn", function () {
        $("#svhFieldThumb").val("");
        $("#svhFieldExistingImg").val("");
        $("#svhFieldRemoveImg").val("1");
        $("#svhThumbPreviewWrap").addClass("ev-hidden");
        $("#svhThumbUploadBox").removeClass("ev-hidden");
      });

      $(document).on("click", "#svhResetFormBtn, #svhCancelEditBtn", function () {
        self.resetSvhForm();
      });

      $(document).on("click", ".svh-btn-edit", function () {
        try {
          const item = JSON.parse($(this).attr("data-item") || "{}");
          $("#svhFieldId").val(item.id || "");
          $("#svhFieldTitle").val(item.title || "");
          $("#svhFieldVideoUrl").val(item.video_url || "");
          $("#svhFieldCategory").val(item.category_id || 0);
          $("#svhFieldRefId").val(item.ref_id || 0);
          $("#svhFieldDesc").val(item.description || "");
          $("#svhFieldStatus").val(item.status ?? 1);
          $("#svhFieldRemoveImg").val("0");
          if (item.image) {
            $("#svhFieldExistingImg").val(item.image);
            $("#svhThumbPreviewImg").attr("src", item.image);
            $("#svhThumbPreviewWrap").removeClass("ev-hidden");
            $("#svhThumbUploadBox").addClass("ev-hidden");
          } else {
            $("#svhFieldExistingImg").val("");
            $("#svhThumbPreviewWrap").addClass("ev-hidden");
            $("#svhThumbUploadBox").removeClass("ev-hidden");
          }
          $("#svhFormTitle").text("Edit Social Video Reel");
          $("#svhCancelEditBtn").removeClass("ev-hidden");
        } catch (err) {}
      });

      $(document).on("click", ".svh-btn-status", function () {
        const id = $(this).attr("data-id");
        const st = $(this).attr("data-status");
        $.post("/api/v3/integration/social_video_hub/", { action: "status", id: id, status: st }, function (res) {
          if (res && res.status === 200) {
            self.loadSocialVideoHub();
          } else {
            self.showToast((res && res.message) || "Status update failed.", "error");
          }
        }, "json");
      });

      $(document).on("click", ".svh-btn-delete", function () {
        const id = $(this).attr("data-id");
        const doDel = function () {
          $.post("/api/v3/integration/social_video_hub/", { action: "delete", id: id }, function (res) {
            if (res && res.status === 200) {
              self.showToast("Video reel deleted.", "success");
              self.loadSocialVideoHub();
            } else {
              self.showToast((res && res.message) || "Delete failed.", "error");
            }
          }, "json");
        };
        if (typeof Swal !== "undefined" && typeof Swal.fire === "function") {
          const opts = {
            title: "Delete Video Reel?",
            text: "Remove this video from Social Video Hub?",
            showCancelButton: true,
            confirmButtonColor: "#e11d48",
          };
          const isV9Plus = Swal.version && parseInt(String(Swal.version).split(".")[0], 10) >= 9;
          opts[isV9Plus ? "icon" : "type"] = "warning";
          Swal.fire(opts).then(function (r) {
            if (r && (r.isConfirmed || r.value)) doDel();
          });
        } else if (window.confirm("Remove this video from Social Video Hub?")) {
          doDel();
        }
      });

      $(document).on("submit", "#svhVideoForm", function (e) {
        e.preventDefault();
        const fd = new FormData(this);
        $("#svhSubmitBtn").prop("disabled", true);
        $.ajax({
          url: "/api/v3/integration/social_video_hub/",
          method: "POST",
          data: fd,
          processData: false,
          contentType: false,
          dataType: "json",
          success: function (res) {
            $("#svhSubmitBtn").prop("disabled", false);
            if (res && res.status === 200) {
              self.showToast(res.message || "Video saved.", "success");
              self.resetSvhForm();
              self.loadSocialVideoHub();
            } else {
              self.showToast((res && res.message) || "Save failed.", "error");
            }
          },
          error: function () {
            $("#svhSubmitBtn").prop("disabled", false);
            self.showToast("Server error saving video.", "error");
          },
        });
      });
    },

    resetSvhForm: function () {
      const form = document.getElementById("svhVideoForm");
      if (form) form.reset();
      $("#svhFieldId").val("");
      $("#svhFieldExistingImg").val("");
      $("#svhFieldRemoveImg").val("0");
      $("#svhThumbPreviewWrap").addClass("ev-hidden");
      $("#svhThumbUploadBox").removeClass("ev-hidden");
      $("#svhFormTitle").text("Add Social Video Reel");
      $("#svhCancelEditBtn").addClass("ev-hidden");
    },

    loadSocialVideoHub: function () {
      const self = this;
      const esc = function (s) {
        return String(s == null ? "" : s)
          .replace(/&/g, "&amp;")
          .replace(/</g, "&lt;")
          .replace(/>/g, "&gt;")
          .replace(/"/g, "&quot;")
          .replace(/'/g, "&#39;");
      };
      $.ajax({
        url: "/api/v3/integration/social_video_hub/",
        method: "GET",
        data: {
          status: $("#svhStatusFilter").val() || "all",
          search: $("#svhSearchInput").val() || "",
        },
        dataType: "json",
        success: function (res) {
          if (!res || res.status !== 200 || !res.data) return;
          const d = res.data;
          const st = d.stats || {};
          $("#svhStatTotal").text(st.total ?? 0);
          $("#svhStatPublished").text(st.published ?? 0);
          $("#svhStatDraft").text(st.draft ?? 0);
          $("#svhStatLinked").text(st.linked ?? 0);
          $("#svhPluginToggle").prop("checked", Boolean(d.is_active));
          $("#svhStatState").text(d.is_active ? "Active" : "Disabled");

          const catCur = $("#svhFieldCategory").val() || "0";
          let catHtml = '<option value="0">General</option>';
          (d.categories || []).forEach(function (c) {
            catHtml += '<option value="' + esc(c.id) + '">' + esc(c.title) + "</option>";
          });
          $("#svhFieldCategory").html(catHtml).val(catCur);

          const evCur = $("#svhFieldRefId").val() || "0";
          let evHtml = '<option value="0">None</option>';
          (d.events || []).forEach(function (e) {
            evHtml += '<option value="' + esc(e.id) + '">' + esc(e.title) + "</option>";
          });
          $("#svhFieldRefId").html(evHtml).val(evCur);

          const items = d.videos || [];
          const $body = $("#svhTableBody");
          if (!items.length) {
            $body.html('<tr><td colspan="4" class="ev-empty-cell">No social videos added yet.</td></tr>');
            return;
          }
          let html = "";
          items.forEach(function (v) {
            const thumb = v.image
              ? '<img src="' + esc(v.image) + '" alt="' + esc(v.title) + '" class="ev-thumb">'
              : '<div class="ev-thumb-placeholder"><i class="fi fi-rr-play-alt"></i></div>';
            const badge = v.status === 1
              ? '<span class="ev-badge ev-badge-success">Published</span>'
              : '<span class="ev-badge ev-badge-warning">Draft</span>';
            const nextStatus = v.status === 1 ? 0 : 1;
            html += "<tr>" +
              "<td><div class=\"ev-cell-event\">" + thumb + "<div><span class=\"ev-cell-title\">" + esc(v.title) + "</span><span class=\"ev-cell-sub\">" + esc(v.category) + "</span></div></div></td>" +
              "<td><span class=\"ev-cell-title\">" + esc(v.linked_event_title || "Not linked") + "</span></td>" +
              "<td>" + badge + "</td>" +
              "<td class=\"ev-text-right\"><div class=\"ev-row-actions\">" +
                "<button type=\"button\" class=\"ev-act-btn is-success svh-btn-status\" data-id=\"" + esc(v.id) + "\" data-status=\"" + nextStatus + "\" title=\"Toggle Publish\"><i class=\"fi fi-rr-power\"></i></button>" +
                (v.video_url ? "<a href=\"" + esc(v.video_url) + "\" target=\"_blank\" class=\"ev-act-btn\" title=\"Open Video Link\"><i class=\"fi fi-rr-eye\"></i></a>" : "") +
                "<button type=\"button\" class=\"ev-act-btn svh-btn-edit\" data-item='" + esc(JSON.stringify(v)) + "' title=\"Edit\"><i class=\"fi fi-rr-edit\"></i></button>" +
                "<button type=\"button\" class=\"ev-act-btn is-danger svh-btn-delete\" data-id=\"" + esc(v.id) + "\" title=\"Delete\"><i class=\"fi fi-rr-trash\"></i></button>" +
              "</div></td>" +
              "</tr>";
          });
          $body.html(html);
        },
      });
    },

    showToast: function (msg, type) {
      var iconType = (type === "danger" || type === "failed") ? "error" : (type || "success");
      if (typeof popUpMessage === "function") {
        popUpMessage("center", msg, iconType);
      } else if (typeof Swal !== "undefined" && typeof Swal.fire === "function") {
        const opts = {
          toast: true,
          position: "top-end",
          title: msg,
          showConfirmButton: false,
          timer: 3000,
        };
        const isV9Plus = Swal.version && parseInt(String(Swal.version).split(".")[0], 10) >= 9;
        opts[isV9Plus ? "icon" : "type"] = (iconType === "error" || iconType === "warning" || iconType === "info") ? iconType : "success";
        Swal.fire(opts);
      } else {
        alert(msg);
      }
    },
  };

  $(document).ready(function () {
    window.V3Integration.init();
  });

  $(document).on("spa:loaded", function () {
    if (window.V3Integration && typeof window.V3Integration.init === "function") {
      window.V3Integration.init();
    }
  });
});
