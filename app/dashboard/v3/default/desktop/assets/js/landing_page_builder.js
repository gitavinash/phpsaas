/*
 * V3 AI Landing Page Studio Controller
 * Path: /app/dashboard/v3/default/desktop/assets/js/landing_page_builder.js
 */
(function ($) {
  "use strict";

  const API_URL = "/api/v3/integration/landing_page_builder/";

  const STARTER_BLUEPRINTS = {
    travel: {
      label: "Luxury Travel Offer",
      title: "Kashmir Luxury Escape 2026 — 6 Days / 5 Nights",
      cta: "Get Custom Quote",
      audience: "Couples, families & luxury holiday seekers",
      prompt:
        "Create an inspiring luxury travel package landing page for a 6-day Kashmir tour covering Srinagar Dal Lake houseboats, Gulmarg Gondola, and Pahalgam valleys. Include curated stays, private transfers, traveler reviews, and an instant quote CTA.",
      themeSlug: "travel-luxury-escape",
    },
    saas: {
      label: "SaaS Product Launch",
      title: "FlowPulse — AI Operations Workspace for Modern Teams",
      cta: "Start 14-Day Free Trial",
      audience: "Founders, product managers & operations teams",
      prompt:
        "Build a crisp SaaS product launch landing page for FlowPulse, an AI workflow platform that automates client onboarding and reporting. Include a bold hero, trust metrics, 3-column feature bento grid, 3-tier pricing, testimonials, and FAQ.",
      themeSlug: "saas-modern-indigo",
    },
    webinar: {
      label: "Webinar Registration",
      title: "Live Masterclass: Scale Inbound Leads 3x in 90 Days",
      cta: "Reserve My Free Seat",
      audience: "Marketing leads, agency owners & growth teams",
      prompt:
        "Design a high-energy webinar registration landing page for a live 60-minute masterclass on paid ad funnels and WhatsApp automation. Highlight event schedule, 3 key takeaways, speaker bio cards, attendee bonus, and seat registration CTA.",
      themeSlug: "event-webinar-spotlight",
    },
    lead: {
      label: "Lead Capture Funnel",
      title: "Free Business Growth Audit & Custom Funnel Strategy",
      cta: "Claim Free Audit",
      audience: "Local businesses & B2B service companies",
      prompt:
        "Create a conversion-focused lead generation landing page offering a free 30-minute marketing & funnel audit. Feature a split hero with 3 bullet outcomes, client case study results, 3-step process, urgency banner, and prominent inquiry CTA.",
      themeSlug: "bold-lead-capture",
    },
    product: {
      label: "Product Showcase",
      title: "AuraPod Pro — Studio-Grade Wireless Audio",
      cta: "Pre-Order Now",
      audience: "Creators, remote professionals & audiophiles",
      prompt:
        "Create a minimal Apple-inspired product launch landing page showcasing key specs, battery life highlights, comparison cards, customer reviews, and a pre-order CTA.",
      themeSlug: "minimal-product-launch",
    },
  };

  const REFINE_SUGGESTIONS = [
    { label: "+ Pricing Table", prompt: "Add a clean 3-tier pricing comparison section with highlighted recommended plan." },
    { label: "Darker Hero", prompt: "Make the hero section darker with stronger contrast and a vibrant CTA button." },
    { label: "+ FAQ Accordion", prompt: "Add an interactive FAQ accordion section before the footer." },
    { label: "Shorter Copy", prompt: "Make all headlines and body copy sharper, shorter, and more benefit-focused." },
    { label: "+ Testimonials", prompt: "Add a social proof section with 3 realistic customer review cards." },
    { label: "Stronger CTA", prompt: "Make the primary call-to-action sections bolder with urgency badges." },
  ];

  const V3LandingPageBuilder = {
    state: {
      eventsBound: false,
      origin: "",
      siteThemeColor: "#4f46e5",
      ai: { has_key: false, source: "none" },
      themes: [],
      pages: [],
      webForms: [],
      selectedThemeId: null,
      currentPage: null,
      chatMessages: [],
      stageMode: "preview",
      viewport: "desktop",
      pageFilter: "all",
      pageSearch: "",
      hasUnsavedEdits: false,
      isGenerating: false,
      genStatusTimer: null,
      studioOpen: false,
    },

    getSitePrimaryColor: function () {
      if (this.state.siteThemeColor) return this.state.siteThemeColor;
      const cssVar = getComputedStyle(document.documentElement).getPropertyValue("--theme-color").trim();
      return /^#[0-9a-fA-F]{6}$/.test(cssVar) ? cssVar : "#4f46e5";
    },

    init: function () {
      const $root = $("#pluginLandingPageBuilderApp");
      if (!$root.length) {
        document.body.classList.remove("v3-lpb-studio-active");
        return;
      }

      const siteHex = String($root.data("site-theme-color") || "").trim();
      if (/^#[0-9a-fA-F]{6}$/.test(siteHex)) {
        this.state.siteThemeColor = siteHex;
      } else {
        const cssVar = getComputedStyle(document.documentElement).getPropertyValue("--theme-color").trim();
        if (/^#[0-9a-fA-F]{6}$/.test(cssVar)) {
          this.state.siteThemeColor = cssVar;
        }
      }

      if (!this.state.eventsBound) {
        this.bindEvents();
        this.state.eventsBound = true;
      }

      const urlTab = new URLSearchParams(window.location.search).get("tab");
      const initTab = urlTab || $root.data("initial-tab") || "pages";

      if (initTab === "studio") {
        this.enterStudioMode(false);
      } else {
        this.exitStudioMode();
        this.switchHubTab(initTab);
      }

      this.loadBootstrap();
    },

    esc: function (str) {
      return $("<div>").text(str == null ? "" : String(str)).html();
    },

    notify: function (icon, title, text) {
      if (typeof Swal !== "undefined") {
        Swal.fire({
          icon: icon,
          title: title,
          text: text,
          timer: icon === "success" ? 2200 : undefined,
          showConfirmButton: icon !== "success",
        });
      }
    },

    showAiError: function (title, payload) {
      const msg = (payload && payload.message) || "Unable to complete AI request right now. Please try again.";
      const showKeyCta = !!(payload && payload.show_key_cta);
      if (typeof Swal !== "undefined") {
        Swal.fire({
          icon: "warning",
          title: title || "Generation Unavailable",
          text: msg,
          showCancelButton: showKeyCta,
          confirmButtonText: showKeyCta ? "Connect Own API Key" : "OK",
          cancelButtonText: "Close",
        }).then((result) => {
          if (showKeyCta && result.isConfirmed) {
            this.exitStudioMode();
            window.location.href = "/dashboard/integration/chatgpt/";
          }
        });
      }
    },

    setBtnBusy: function ($btn, busy, label) {
      if (!$btn || !$btn.length) return;
      if (busy) {
        if (!$btn.data("orig-html")) {
          $btn.data("orig-html", $btn.html());
        }
        $btn
          .prop("disabled", true)
          .html('<i class="fi fi-rr-spinner"></i> <span>' + this.esc(label || "Working...") + "</span>");
      } else {
        const orig = $btn.data("orig-html");
        $btn.prop("disabled", false);
        if (orig) {
          $btn.html(orig);
        }
      }
    },

    enterStudioMode: function (resetToNew) {
      this.state.studioOpen = true;
      $("#lpbFullscreenStudio").removeClass("is-hidden");
      document.body.classList.add("v3-lpb-studio-active");
      if (resetToNew) {
        this.resetStudioForNewPage();
      } else {
        this.renderChatThread();
        this.renderChatSuggestions();
      }
    },

    exitStudioMode: function () {
      this.state.studioOpen = false;
      $("#lpbFullscreenStudio").addClass("is-hidden");
      document.body.classList.remove("v3-lpb-studio-active");
    },

    showGeneratingOverlay: function (heading, subtext) {
      const self = this;
      self.state.isGenerating = true;
      $("#lpbGeneratingHeading").text(heading || "Designing Your Landing Page");
      $("#lpbGeneratingSubtext").text(subtext || "Crafting layout, responsive CSS, and conversion copy...");
      $("#lpbGeneratingOverlay").removeClass("is-hidden");
      self.renderChatThread();

      const steps = [
        "Structuring hero & conversion sections...",
        "Applying theme palette & responsive typography...",
        "Compiling standalone HTML, CSS & interactions...",
        "Saving output to your workspace...",
      ];
      let idx = 0;
      clearInterval(self.state.genStatusTimer);
      self.state.genStatusTimer = setInterval(function () {
        idx = (idx + 1) % steps.length;
        $("#lpbGeneratingSubtext").text(steps[idx]);
      }, 2800);
    },

    hideGeneratingOverlay: function () {
      clearInterval(this.state.genStatusTimer);
      this.state.genStatusTimer = null;
      this.state.isGenerating = false;
      $("#lpbGeneratingOverlay").addClass("is-hidden");
      this.renderChatThread();
    },

    loadBootstrap: function (onDone) {
      const self = this;
      $.ajax({
        url: API_URL + "?action=bootstrap",
        method: "GET",
        dataType: "json",
        success: function (res) {
          if (!res || res.status !== "success" || !res.data) return;
          const d = res.data;
          self.state.origin = d.origin || window.location.origin;
          self.state.ai = d.ai || self.state.ai;
          self.state.themes = Array.isArray(d.themes) ? d.themes : [];
          self.state.pages = Array.isArray(d.pages) ? d.pages : [];
          self.state.webForms = Array.isArray(d.web_forms) ? d.web_forms : [];

          if (self.state.selectedThemeId === null && self.state.themes.length > 0) {
            self.selectTheme(self.state.themes[0].id);
          }

          $("#lpbPluginToggle").prop("checked", !!d.is_active);
          self.renderHeaderStats(d.stats || {});
          self.renderThemePicker();
          self.renderThemeLibrary();
          self.renderWebFormsSelect();
          self.renderSavedPages();

          if (typeof onDone === "function") onDone();
        },
      });
    },

    renderHeaderStats: function (stats) {
      const ai = this.state.ai;
      $("#lpbStatTotalPages").text(stats.total_pages || 0);
      $("#lpbStatPublished").text(stats.published_pages || 0);
      $("#lpbStatThemes").text(stats.total_themes || 0);
      $("#lpbStatViews").text(stats.total_views || 0);
      $("#lpbTabCountPages").text(stats.total_pages || 0);
      $("#lpbTabCountThemes").text(stats.total_themes || 0);

      const $pill = $("#lpbAiStatusPill");
      $pill.removeClass("is-custom is-missing");
      if (!ai.has_key) {
        $pill.addClass("is-missing");
        $("#lpbAiStatusText").text("AI Key Required");
      } else if (ai.source === "custom") {
        $pill.addClass("is-custom");
        $("#lpbAiStatusText").text("Custom AI Connected");
      } else {
        $("#lpbAiStatusText").text("AI Studio Ready");
      }
    },

    renderWebFormsSelect: function () {
      const $sel = $("#lpbWebFormSelect");
      const currentVal = $sel.val() || (this.state.currentPage ? this.state.currentPage.web_form_uid : "");
      $sel.empty().append('<option value="">None (AI-generated CTA only)</option>');
      this.state.webForms.forEach((wf) => {
        const $opt = $("<option>").val(wf.uid).text(wf.title + " (/form/" + wf.slug + "/)");
        $sel.append($opt);
      });
      if (currentVal) {
        $sel.val(currentVal);
      }
    },

    createSwatchStrip: function (tokens) {
      const $strip = $('<div class="lpb-theme-swatches"></div>');
      const colors = [
        tokens.primary_color || this.getSitePrimaryColor(),
        tokens.secondary_color || "#0f172a",
        tokens.accent_color || this.getSitePrimaryColor(),
        tokens.background_color || "#ffffff",
      ];
      colors.forEach((hex) => {
        const $dot = $('<span class="lpb-swatch"></span>').css("backgroundColor", hex);
        $strip.append($dot);
      });
      return $strip;
    },

    createMiniMockup: function (tokens, ctaLabel) {
      const tok = tokens || {};
      const bg = tok.background_color || "#ffffff";
      const primary = tok.primary_color || this.getSitePrimaryColor();
      const secondary = tok.secondary_color || "#0f172a";
      const accent = tok.accent_color || "#06b6d4";

      const $box = $('<div class="lpb-mini-mockup"></div>').css("backgroundColor", bg);
      const $top = $('<div class="lpb-mini-mockup-top"></div>');
      $top.append($('<span class="lpb-mini-mockup-bar"></span>').css("backgroundColor", secondary));
      $top.append($('<span class="lpb-swatch"></span>').css("backgroundColor", accent));
      $box.append($top);
      $box.append($('<div class="lpb-mini-mockup-sub"></div>').css("backgroundColor", secondary));
      $box.append($('<span class="lpb-mini-mockup-cta"></span>').css("backgroundColor", primary).text(ctaLabel || "Primary CTA"));
      return $box;
    },

    renderThemePicker: function () {
      const self = this;
      const $grid = $("#lpbThemePickerGrid");
      $grid.empty();

      this.state.themes.forEach((theme) => {
        const isActive = Number(theme.id) === Number(self.state.selectedThemeId);
        const $btn = $('<button type="button" class="lpb-theme-option"></button>')
          .attr("data-theme-id", theme.id)
          .toggleClass("active", isActive);

        $btn.append(self.createSwatchStrip(theme.tokens || {}));
        $btn.append($('<span class="lpb-theme-option-name"></span>').text(theme.name));
        $btn.append(
          $('<span class="lpb-theme-option-tag"></span>').text(
            (theme.is_system ? "Preset" : "Saved") + " · " + (theme.tokens && theme.tokens.heading_font ? theme.tokens.heading_font : "Sans")
          )
        );
        $grid.append($btn);
      });
    },

    selectTheme: function (themeId) {
      const found = this.state.themes.find((t) => Number(t.id) === Number(themeId));
      if (!found) return;
      this.state.selectedThemeId = found.id;
      const tok = found.tokens || {};
      const sitePrimary = this.getSitePrimaryColor();
      $("#lpbTokenPrimary").val(tok.primary_color || sitePrimary);
      $("#lpbTokenSecondary").val(tok.secondary_color || "#0f172a");
      $("#lpbTokenAccent").val(tok.accent_color || sitePrimary);
      $("#lpbTokenBg").val(tok.background_color || "#ffffff");
      $("#lpbTokenText").val(tok.text_color || "#0f172a");
      if (tok.heading_font) $("#lpbTokenHeadingFont").val(tok.heading_font);
      if (tok.body_font) $("#lpbTokenBodyFont").val(tok.body_font);
      $("#lpbChatActiveThemeLabel").text("Theme: " + found.name);
      this.renderThemePicker();
    },

    applyStarterBlueprint: function (key) {
      const bp = STARTER_BLUEPRINTS[key];
      if (!bp) return;
      $("#lpbTitleInput").val(bp.title);
      $("#lpbCtaInput").val(bp.cta);
      $("#lpbAudienceInput").val(bp.audience);
      $("#lpbChatPromptInput").val(bp.prompt);

      if (bp.themeSlug) {
        const match = this.state.themes.find((t) => t.slug === bp.themeSlug);
        if (match) {
          this.selectTheme(match.id);
        }
      }
      $("#lpbChatPromptInput").focus();
    },

    collectCurrentTokens: function () {
      const selected = this.state.themes.find((t) => Number(t.id) === Number(this.state.selectedThemeId));
      const base = selected && selected.tokens ? Object.assign({}, selected.tokens) : {};
      const sitePrimary = this.getSitePrimaryColor();
      return Object.assign(base, {
        primary_color: $("#lpbTokenPrimary").val() || sitePrimary,
        secondary_color: $("#lpbTokenSecondary").val() || "#0f172a",
        accent_color: $("#lpbTokenAccent").val() || sitePrimary,
        background_color: $("#lpbTokenBg").val() || "#ffffff",
        text_color: $("#lpbTokenText").val() || "#0f172a",
        heading_font: $("#lpbTokenHeadingFont").val() || "Plus Jakarta Sans",
        body_font: $("#lpbTokenBodyFont").val() || "Inter",
      });
    },

    renderChatThread: function () {
      const self = this;
      const $feed = $("#lpbChatMessages");
      if (!$feed.length) return;
      $feed.empty();

      const cur = this.state.currentPage;
      const messages = [];

      messages.push({
        role: "assistant",
        text: cur
          ? "Loaded \"" + (cur.title || "Landing Page") + "\". Preview it on the right, inspect/download code, or tell me what changes you'd like."
          : "Describe the landing page you want to create below (or pick a Quick Prompt Idea). I'll design the layout, copy, and responsive code.",
        meta: "AI Assistant",
      });

      if (cur && Array.isArray(cur.refine_history) && cur.refine_history.length > 0) {
        cur.refine_history.forEach((entry) => {
          if (entry && entry.prompt) {
            messages.push({
              role: "user",
              text: entry.prompt,
              meta: entry.created_at || "",
            });
            messages.push({
              role: "assistant",
              text: entry.role === "generate"
                ? "Built your landing page and saved a draft. You can preview, refine, publish, or download HTML/ZIP."
                : "Updated your landing page with those changes.",
              meta: "Done",
            });
          }
        });
      } else if (cur && cur.prompt) {
        messages.push({ role: "user", text: cur.prompt, meta: cur.created_at || "" });
        messages.push({
          role: "assistant",
          text: "Built your landing page and saved it to your workspace.",
          meta: "Done",
        });
      }

      if (this.state.chatMessages.length > 0) {
        this.state.chatMessages.forEach((m) => messages.push(m));
      }

      messages.forEach((m) => {
        const isUser = m.role === "user";
        const $msg = $('<div class="lpb-msg"></div>').addClass(isUser ? "lpb-msg-user" : "lpb-msg-assistant");
        $msg.append($('<div class="lpb-msg-bubble"></div>').text(m.text));
        if (m.meta) {
          $msg.append($('<span class="lpb-msg-meta"></span>').text(m.meta));
        }
        $feed.append($msg);
      });

      if (this.state.isGenerating) {
        const $typing = $('<div class="lpb-msg lpb-msg-assistant lpb-msg-typing"></div>');
        $typing.append('<div class="lpb-msg-bubble"><i class="fi fi-rr-spinner"></i> <span>Building landing page...</span></div>');
        $feed.append($typing);
      }

      $feed.scrollTop($feed[0].scrollHeight);
    },

    renderChatSuggestions: function () {
      const $list = $("#lpbChatSuggestionsList");
      if (!$list.length) return;
      $list.empty();

      const hasPage = !!this.state.currentPage;
      $("#lpbChatSuggTitle").text(hasPage ? "Quick Edit Suggestions" : "Quick Prompt Ideas");
      $("#lpbChatSendLabel").text(hasPage ? "Update Page" : "Build Page");
      $("#lpbChatPromptInput").attr(
        "placeholder",
        hasPage
          ? "Ask AI to tweak sections, colors, copy, or add pricing/FAQ..."
          : "Describe your landing page offer, audience, and goal..."
      );

      if (hasPage) {
        REFINE_SUGGESTIONS.forEach((item) => {
          const $btn = $('<button type="button" class="lpb-sugg-chip js-lpb-sugg-refine"></button>')
            .text(item.label)
            .attr("data-prompt", item.prompt);
          $list.append($btn);
        });
      } else {
        Object.keys(STARTER_BLUEPRINTS).forEach((key) => {
          const bp = STARTER_BLUEPRINTS[key];
          const $btn = $('<button type="button" class="lpb-sugg-chip js-lpb-sugg-starter"></button>')
            .text(bp.label)
            .attr("data-starter", key);
          $list.append($btn);
        });
      }
    },

    renderSavedPages: function () {
      const self = this;
      const $grid = $("#lpbSavedPagesGrid");
      $grid.empty();

      const q = (this.state.pageSearch || "").toLowerCase().trim();
      const filter = this.state.pageFilter || "all";

      const filtered = this.state.pages.filter((p) => {
        if (filter !== "all" && p.status !== filter) return false;
        if (!q) return true;
        return (
          (p.title || "").toLowerCase().includes(q) ||
          (p.slug || "").toLowerCase().includes(q) ||
          (p.prompt || "").toLowerCase().includes(q)
        );
      });

      if (!filtered.length) {
        const hasSearchOrFilter = (q !== "" || filter !== "all");
        const $empty = $('<div class="lpb-empty-state-box"></div>');
        $empty.append('<div class="lpb-empty-state-icon"><i class="fi fi-rr-magic-wand"></i></div>');
        $empty.append(
          $("<h4></h4>").text(hasSearchOrFilter ? "No Matching Landing Pages" : "Create Your First AI Landing Page")
        );
        $empty.append(
          $("<p></p>").text(
            hasSearchOrFilter
              ? "Try clearing your search or switching the status filter."
              : "Use the full-screen AI Studio to describe your offer, pick a reusable theme, preview live, and export HTML or ZIP."
          )
        );
        if (!hasSearchOrFilter) {
          $empty.append(
            '<button type="button" class="ev-btn ev-btn-primary lpb-btn-new-hero js-lpb-empty-create"><i class="fi fi-rr-add"></i> <span>Create First Landing Page</span></button>'
          );
        }
        $grid.append($empty);
        return;
      }

      filtered.forEach((p) => {
        const isPub = p.status === "published";
        const $card = $('<div class="lpb-page-card"></div>');
        $card.append(self.createMiniMockup(p.theme_tokens || {}, p.theme_name || "Landing Page"));

        const $body = $('<div class="lpb-page-card-body"></div>');
        const $top = $('<div class="lpb-page-card-top"></div>');
        const $info = $("<div></div>");
        $info.append($('<h4 class="lpb-page-card-title"></h4>').text(p.title || "Untitled"));
        $info.append($('<div class="lpb-page-card-slug"></div>').text("/lp/" + p.slug + "/"));

        const $badge = $('<span class="lpb-status-chip"></span>')
          .toggleClass("is-published", isPub)
          .text(isPub ? "Published" : "Draft");

        $top.append($info, $badge);
        $body.append($top);

        const $meta = $('<div class="lpb-page-card-meta"></div>');
        $meta.append($("<span></span>").text("Theme: " + (p.theme_name || "Custom")));
        $meta.append($("<span></span>").text("Views: " + (p.views || 0)));
        $body.append($meta);

        const $actions = $('<div class="lpb-page-card-actions"></div>');
        $actions.append(
          $('<button type="button" class="lpb-mini-btn is-primary js-lpb-open-page"><i class="fi fi-rr-edit"></i> Studio</button>').attr("data-id", p.id),
          $('<button type="button" class="lpb-mini-btn js-lpb-toggle-status"></button>')
            .attr("data-id", p.id)
            .attr("data-next-status", isPub ? "draft" : "published")
            .html(isPub ? '<i class="fi fi-rr-pause-circle"></i> Unpublish' : '<i class="fi fi-rr-globe"></i> Publish'),
          $('<button type="button" class="lpb-mini-btn js-lpb-dl-html"><i class="fi fi-rr-download"></i> HTML</button>').attr("data-id", p.id),
          $('<button type="button" class="lpb-mini-btn js-lpb-dl-zip"><i class="fi fi-rr-folder-download"></i> ZIP</button>').attr("data-id", p.id),
          $('<button type="button" class="lpb-mini-btn js-lpb-dup-page"><i class="fi fi-rr-copy"></i></button>').attr("data-id", p.id).attr("title", "Duplicate"),
          $('<button type="button" class="lpb-mini-btn is-danger js-lpb-del-page"><i class="fi fi-rr-trash"></i></button>').attr("data-id", p.id).attr("title", "Delete")
        );
        if (isPub) {
          $actions.append(
            $('<a target="_blank" rel="noopener" class="lpb-mini-btn"><i class="fi fi-rr-arrow-up-right-from-square"></i> Live</a>').attr("href", p.public_path)
          );
        }

        $body.append($actions);
        $card.append($body);
        $grid.append($card);
      });
    },

    renderThemeLibrary: function () {
      const self = this;
      const $grid = $("#lpbThemeLibraryGrid");
      $grid.empty();

      if (!this.state.themes.length) {
        $grid.append('<div class="lpb-empty-list">No themes found.</div>');
        return;
      }

      this.state.themes.forEach((t) => {
        const $card = $('<div class="lpb-theme-card"></div>');
        $card.append(self.createMiniMockup(t.tokens || {}, (t.tokens && t.tokens.heading_font) || "Heading Font"));

        const $body = $('<div class="lpb-theme-card-body"></div>');
        const $head = $('<div class="lpb-theme-card-head"></div>');
        $head.append($('<h4 class="lpb-theme-card-title"></h4>').text(t.name));
        $head.append(
          $('<span class="lpb-theme-badge"></span>')
            .toggleClass("is-custom", !t.is_system)
            .text(t.is_system ? "Preset" : "Saved")
        );
        $body.append($head);
        $body.append(self.createSwatchStrip(t.tokens || {}));
        $body.append($('<p class="lpb-theme-card-desc"></p>').text(t.description || t.style_prompt || "Custom reusable landing page theme."));

        const $actions = $('<div class="lpb-theme-card-actions"></div>');
        $actions.append(
          $('<button type="button" class="lpb-mini-btn is-primary js-lpb-use-theme"><i class="fi fi-rr-magic-wand"></i> Use in Studio</button>').attr("data-id", t.id)
        );
        if (!t.is_system) {
          $actions.append(
            $('<button type="button" class="lpb-mini-btn js-lpb-edit-theme"><i class="fi fi-rr-edit"></i> Edit</button>').attr("data-id", t.id),
            $('<button type="button" class="lpb-mini-btn is-danger js-lpb-del-theme"><i class="fi fi-rr-trash"></i></button>').attr("data-id", t.id)
          );
        }
        $body.append($actions);
        $card.append($body);
        $grid.append($card);
      });
    },

    markUnsaved: function (dirty) {
      this.state.hasUnsavedEdits = !!dirty;
      $("#lpbUnsavedBadge").toggleClass("is-hidden", !dirty);
    },

    setCurrentPage: function (page) {
      this.state.currentPage = page;
      this.state.chatMessages = [];
      this.markUnsaved(false);

      if (!page) {
        $("#lpbEditingStatus").removeClass("is-published").text("new");
        $("#lpbEmptyStage").removeClass("is-hidden");
        $("#lpbPreviewWrap, #lpbCodeWrapHtml, #lpbCodeWrapCss, #lpbCodeWrapJs, #lpbLiveUrlBar").addClass("is-hidden");
        $("#lpbSavePageBtn, #lpbPublishToggleBtn, #lpbDownloadHtmlBtn, #lpbDownloadZipBtn").prop("disabled", true);
        $("#lpbCodeHtml, #lpbCodeCss, #lpbCodeJs").val("");
        $("#lpbBrowserUrl").text("/lp/preview/");
        this.renderChatThread();
        this.renderChatSuggestions();
        return;
      }

      $("#lpbTitleInput").val(page.title || "");
      $("#lpbSlugInput").val(page.slug || "");
      $("#lpbMetaTitleInput").val(page.meta_title || "");
      $("#lpbWebFormSelect").val(page.web_form_uid || "");

      if (page.theme_id !== undefined && page.theme_id !== null) {
        this.selectTheme(page.theme_id);
      }
      if (page.theme_tokens) {
        const tok = page.theme_tokens;
        if (tok.primary_color) $("#lpbTokenPrimary").val(tok.primary_color);
        if (tok.secondary_color) $("#lpbTokenSecondary").val(tok.secondary_color);
        if (tok.accent_color) $("#lpbTokenAccent").val(tok.accent_color);
        if (tok.background_color) $("#lpbTokenBg").val(tok.background_color);
        if (tok.text_color) $("#lpbTokenText").val(tok.text_color);
        if (tok.heading_font) $("#lpbTokenHeadingFont").val(tok.heading_font);
        if (tok.body_font) $("#lpbTokenBodyFont").val(tok.body_font);
      }

      $("#lpbCodeHtml").val(page.html || "");
      $("#lpbCodeCss").val(page.css || "");
      $("#lpbCodeJs").val(page.js || "");

      const isPub = page.status === "published";
      $("#lpbEditingStatus")
        .toggleClass("is-published", isPub)
        .text(isPub ? "Published" : "Draft");

      $("#lpbBrowserUrl").text(page.public_path || ("/lp/" + (page.slug || "preview") + "/"));
      $("#lpbPublishToggleBtn span").text(isPub ? "Unpublish" : "Publish");
      if (isPub) {
        $("#lpbLiveUrlBar").removeClass("is-hidden");
        $("#lpbLiveUrlInput").val(page.public_url || (window.location.origin + page.public_path));
        $("#lpbOpenLiveUrlLink").attr("href", page.public_path || "#");
      } else {
        $("#lpbLiveUrlBar").addClass("is-hidden");
      }

      $("#lpbSavePageBtn, #lpbPublishToggleBtn, #lpbDownloadHtmlBtn, #lpbDownloadZipBtn").prop("disabled", false);
      this.renderChatThread();
      this.renderChatSuggestions();
      this.renderPreviewFromEditors(page.preview_html);
      this.switchStageMode(this.state.stageMode || "preview");
    },

    renderPreviewFromEditors: function (serverCompiledHtml) {
      const $frame = $("#lpbPreviewFrame");
      if (!$frame.length) return;

      if (serverCompiledHtml && !this.state.hasUnsavedEdits && this.state.stageMode === "preview") {
        $frame.attr("srcdoc", serverCompiledHtml);
        return;
      }

      const html = $("#lpbCodeHtml").val() || "";
      const css = $("#lpbCodeCss").val() || "";
      const js = $("#lpbCodeJs").val() || "";
      const title = $("#lpbMetaTitleInput").val() || $("#lpbTitleInput").val() || "Preview";
      const formUid = $("#lpbWebFormSelect").val() || "";
      let body = html;
      if (formUid) {
        const origin = this.state.origin || window.location.origin;
        const iframeTag = '<div style="max-width:640px;margin:0 auto;"><iframe src="' + origin + "/form/" + encodeURIComponent(formUid) + '/" style="width:100%;min-height:440px;border:0;border-radius:12px;"></iframe></div>';
        body = body.includes("{{WEB_FORM_EMBED}}") ? body.replace("{{WEB_FORM_EMBED}}", iframeTag) : body + iframeTag;
      } else {
        body = body.replace("{{WEB_FORM_EMBED}}", "");
      }

      const doc = [
        "<!DOCTYPE html><html><head><meta charset='UTF-8'><meta name='viewport' content='width=device-width,initial-scale=1.0'>",
        "<title>" + this.esc(title) + "</title>",
        "<style>" + css + "</style>",
        "</head><body>",
        body,
        js ? "<script>" + js + "</script>" : "",
        "</body></html>",
      ].join("\n");
      $frame.attr("srcdoc", doc);
    },

    switchHubTab: function (tabName) {
      $("#lpbWorkspaceTabs .lpb-tab-btn").removeClass("active").filter('[data-lpb-tab="' + tabName + '"]').addClass("active");
      $(".lpb-tab-pane").removeClass("active");
      if (tabName === "themes") {
        $("#lpbPaneThemes").addClass("active");
      } else {
        $("#lpbPanePages").addClass("active");
      }
    },

    switchStageMode: function (mode) {
      this.state.stageMode = mode;
      $("#lpbStageViewModes .lpb-mode-btn").removeClass("active").filter('[data-stage-mode="' + mode + '"]').addClass("active");
      if (!this.state.currentPage) {
        $("#lpbEmptyStage").removeClass("is-hidden");
        $("#lpbPreviewWrap, #lpbCodeWrapHtml, #lpbCodeWrapCss, #lpbCodeWrapJs").addClass("is-hidden");
        return;
      }
      $("#lpbEmptyStage").addClass("is-hidden");
      $("#lpbPreviewWrap, #lpbCodeWrapHtml, #lpbCodeWrapCss, #lpbCodeWrapJs").addClass("is-hidden");
      if (mode === "preview") {
        this.renderPreviewFromEditors();
        $("#lpbPreviewWrap").removeClass("is-hidden");
      } else if (mode === "html") {
        $("#lpbCodeWrapHtml").removeClass("is-hidden");
      } else if (mode === "css") {
        $("#lpbCodeWrapCss").removeClass("is-hidden");
      } else if (mode === "js") {
        $("#lpbCodeWrapJs").removeClass("is-hidden");
      }
    },

    openPageById: function (pageId) {
      const self = this;
      $.ajax({
        url: API_URL + "?action=get&id=" + encodeURIComponent(pageId),
        method: "GET",
        dataType: "json",
        success: function (res) {
          if (res && res.status === "success" && res.data) {
            self.setCurrentPage(res.data);
            self.enterStudioMode(false);
          } else {
            self.notify("error", "Error", (res && res.message) || "Unable to load landing page.");
          }
        },
      });
    },

    resetStudioForNewPage: function () {
      const defBrand = $("#pluginLandingPageBuilderApp").data("default-brand") || "";
      $("#lpbTitleInput, #lpbAudienceInput, #lpbSlugInput, #lpbMetaTitleInput, #lpbChatPromptInput").val("");
      $("#lpbBrandInput").val(defBrand);
      $("#lpbCtaInput").val("Get Free Quote");
      $("#lpbWebFormSelect").val("");
      $("#lpbChatOptionsDrawer").addClass("is-hidden");
      this.setCurrentPage(null);
      $("#lpbChatPromptInput").focus();
    },

    handleChatSubmit: function () {
      if (this.state.isGenerating) return;
      const promptText = ($("#lpbChatPromptInput").val() || "").trim();
      if (!promptText) {
        this.notify("warning", "Prompt Required", "Describe the landing page or edit you want AI to make.");
        $("#lpbChatPromptInput").focus();
        return;
      }

      if (this.state.currentPage) {
        this.handleRefine(promptText);
      } else {
        this.handleGenerate(promptText);
      }
    },

    handleGenerate: function (promptText) {
      const self = this;
      const title = ($("#lpbTitleInput").val() || "").trim() || promptText.slice(0, 60);

      const sections = [];
      $("#lpbSectionChips input:checked").each(function () {
        sections.push($(this).val());
      });

      this.state.chatMessages.push({ role: "user", text: promptText, meta: "Just now" });
      $("#lpbChatPromptInput").val("");

      const $btn = $("#lpbChatSendBtn");
      self.setBtnBusy($btn, true, "Building...");
      self.showGeneratingOverlay("Designing Your Landing Page", "Crafting layout, responsive CSS, and conversion copy...");

      $.ajax({
        url: API_URL,
        method: "POST",
        contentType: "application/json",
        dataType: "json",
        data: JSON.stringify({
          action: "generate",
          title: title,
          prompt: promptText,
          brand_name: ($("#lpbBrandInput").val() || "").trim(),
          cta_text: ($("#lpbCtaInput").val() || "").trim(),
          audience: ($("#lpbAudienceInput").val() || "").trim(),
          slug: ($("#lpbSlugInput").val() || "").trim(),
          theme_id: self.state.selectedThemeId,
          tokens: self.collectCurrentTokens(),
          web_form_uid: $("#lpbWebFormSelect").val() || "",
          sections: sections,
        }),
        success: function (res) {
          if (res && res.status === "success" && res.data) {
            self.setCurrentPage(res.data);
            self.loadBootstrap();
          } else {
            self.state.chatMessages.push({
              role: "assistant",
              text: (res && res.message) || "Unable to generate right now.",
              meta: "Notice",
            });
            self.showAiError("Generation Unavailable", res);
          }
        },
        error: function (xhr) {
          const payload = xhr.responseJSON || {};
          self.state.chatMessages.push({
            role: "assistant",
            text: payload.message || "Unable to generate right now.",
            meta: "Notice",
          });
          self.showAiError("Generation Unavailable", payload);
        },
        complete: function () {
          self.hideGeneratingOverlay();
          self.setBtnBusy($btn, false);
          self.renderChatSuggestions();
        },
      });
    },

    handleRefine: function (instruction) {
      const self = this;
      if (!this.state.currentPage) return;

      this.state.chatMessages.push({ role: "user", text: instruction, meta: "Just now" });
      $("#lpbChatPromptInput").val("");

      const $btn = $("#lpbChatSendBtn");
      self.setBtnBusy($btn, true, "Updating...");
      self.showGeneratingOverlay("Updating Your Landing Page", instruction);

      $.ajax({
        url: API_URL,
        method: "POST",
        contentType: "application/json",
        dataType: "json",
        data: JSON.stringify({
          action: "refine",
          id: self.state.currentPage.id,
          refine_prompt: instruction,
          tokens: self.collectCurrentTokens(),
        }),
        success: function (res) {
          if (res && res.status === "success" && res.data) {
            self.setCurrentPage(res.data);
            self.loadBootstrap();
          } else {
            self.state.chatMessages.push({
              role: "assistant",
              text: (res && res.message) || "Unable to refine right now.",
              meta: "Notice",
            });
            self.showAiError("Refinement Unavailable", res);
          }
        },
        error: function (xhr) {
          const payload = xhr.responseJSON || {};
          self.state.chatMessages.push({
            role: "assistant",
            text: payload.message || "Unable to refine right now.",
            meta: "Notice",
          });
          self.showAiError("Refinement Unavailable", payload);
        },
        complete: function () {
          self.hideGeneratingOverlay();
          self.setBtnBusy($btn, false);
          self.renderChatSuggestions();
        },
      });
    },

    handleSavePage: function (overrideStatus) {
      const self = this;
      const cur = this.state.currentPage;
      const title = ($("#lpbTitleInput").val() || "").trim();
      if (!title) {
        this.notify("warning", "Title Required", "Please enter a page title before saving.");
        return;
      }
      const status = overrideStatus || (cur ? cur.status : "draft");
      const $btn = $("#lpbSavePageBtn");
      self.setBtnBusy($btn, true, "Saving...");

      $.ajax({
        url: API_URL,
        method: "POST",
        contentType: "application/json",
        dataType: "json",
        data: JSON.stringify({
          action: "save",
          id: cur ? cur.id : 0,
          title: title,
          slug: ($("#lpbSlugInput").val() || "").trim(),
          meta_title: ($("#lpbMetaTitleInput").val() || "").trim(),
          meta_description: cur ? cur.meta_description : "",
          html: $("#lpbCodeHtml").val() || "",
          css: $("#lpbCodeCss").val() || "",
          js: $("#lpbCodeJs").val() || "",
          theme_id: self.state.selectedThemeId,
          theme_tokens: self.collectCurrentTokens(),
          web_form_uid: $("#lpbWebFormSelect").val() || "",
          status: status,
        }),
        success: function (res) {
          if (res && res.status === "success" && res.data) {
            self.setCurrentPage(res.data);
            self.loadBootstrap();
            self.notify("success", "Saved", res.message || "Landing page saved.");
          } else {
            self.notify("error", "Save Failed", (res && res.message) || "Unable to save page.");
          }
        },
        complete: function () {
          self.setBtnBusy($btn, false);
        },
      });
    },

    handleSaveThemeFromForm: function () {
      const self = this;
      const name = ($("#lpbThemeNameInput").val() || "").trim();
      if (!name) {
        this.notify("warning", "Theme Name Required", "Please enter a name for the theme.");
        return;
      }
      const $btn = $("#lpbThemeSaveBtn");
      self.setBtnBusy($btn, true, "Saving...");

      $.ajax({
        url: API_URL,
        method: "POST",
        contentType: "application/json",
        dataType: "json",
        data: JSON.stringify({
          action: "save_theme",
          id: $("#lpbThemeEditId").val() || 0,
          name: name,
          category: $("#lpbThemeCategoryInput").val() || "custom",
          description: ($("#lpbThemeDescInput").val() || "").trim(),
          style_prompt: ($("#lpbThemeStylePromptInput").val() || "").trim(),
          tokens: {
            primary_color: $("#lpbThemePrimary").val(),
            secondary_color: $("#lpbThemeSecondary").val(),
            accent_color: $("#lpbThemeAccent").val(),
            background_color: $("#lpbThemeBg").val(),
            text_color: $("#lpbThemeText").val(),
            heading_font: $("#lpbThemeHeadingFont").val(),
            body_font: $("#lpbThemeBodyFont").val(),
            border_radius: "12px",
            layout_style: "custom",
          },
        }),
        success: function (res) {
          if (res && res.status === "success") {
            self.resetThemeEditor();
            self.loadBootstrap(function () {
              if (res.data && res.data.id) {
                self.selectTheme(res.data.id);
              }
            });
            self.notify("success", "Theme Saved", res.message || "Custom theme saved.");
          } else {
            self.notify("error", "Error", (res && res.message) || "Unable to save theme.");
          }
        },
        complete: function () {
          self.setBtnBusy($btn, false);
        },
      });
    },

    resetThemeEditor: function () {
      $("#lpbThemeEditId").val("");
      $("#lpbThemeFormTitle").html('<i class="fi fi-rr-add"></i> Create Custom Theme');
      $("#lpbThemeNameInput, #lpbThemeDescInput, #lpbThemeStylePromptInput").val("");
      $("#lpbThemeCategoryInput").val("custom");
      const sitePrimary = this.getSitePrimaryColor();
      $("#lpbThemePrimary").val(sitePrimary);
      $("#lpbThemeSecondary").val("#0f172a");
      $("#lpbThemeAccent").val(sitePrimary);
      $("#lpbThemeBg").val("#ffffff");
      $("#lpbThemeText").val("#0f172a");
    },

    triggerDownload: function (pageId, kind) {
      const action = kind === "zip" ? "export_zip" : "export_html";
      window.location.href = API_URL + "?action=" + action + "&id=" + encodeURIComponent(pageId);
    },

    bindEvents: function () {
      const self = this;

      $(document).on("change", "#lpbPluginToggle", function () {
        const isChecked = $(this).is(":checked");
        if (window.V3Integration && typeof window.V3Integration.togglePlugin === "function") {
          window.V3Integration.togglePlugin("landing_page_builder", "enable_landing_page_builder", isChecked);
        } else {
          $.ajax({
            url: "/api/v3/integration/",
            method: "POST",
            contentType: "application/json",
            data: JSON.stringify({
              plugin_slug: "landing_page_builder",
              toggle_key: "enable_landing_page_builder",
              is_active: isChecked ? 1 : 0,
            }),
          });
        }
      });

      $(document).on("click", "#lpbWorkspaceTabs .lpb-tab-btn", function () {
        self.switchHubTab($(this).data("lpb-tab"));
      });

      $(document).on("click", "#lpbNewPageBtn, #lpbStudioNewChatBtn, .js-lpb-empty-create", function () {
        self.enterStudioMode(true);
      });

      $(document).on("click", "#lpbOpenLastStudioBtn", function () {
        self.enterStudioMode(false);
      });

      $(document).on("click", "#lpbExitStudioBtn", function () {
        self.exitStudioMode();
        self.switchHubTab("pages");
      });

      $(document).on("click", "#lpbToggleStudioOptionsBtn", function () {
        $("#lpbChatOptionsDrawer").toggleClass("is-hidden");
      });

      $(document).on("click", ".lpb-empty-starter-card, .js-lpb-sugg-starter", function () {
        self.applyStarterBlueprint($(this).data("starter"));
      });

      $(document).on("click", ".js-lpb-sugg-refine", function () {
        const prompt = $(this).data("prompt");
        if (prompt && self.state.currentPage) {
          self.handleRefine(prompt);
        }
      });

      $(document).on("click", "#lpbThemePickerGrid .lpb-theme-option", function () {
        self.selectTheme($(this).data("theme-id"));
      });

      $(document).on("submit", "#lpbChatForm", function (e) {
        e.preventDefault();
        self.handleChatSubmit();
      });

      $(document).on("keydown", "#lpbChatPromptInput", function (e) {
        if (e.key === "Enter" && !e.shiftKey) {
          e.preventDefault();
          self.handleChatSubmit();
        }
      });

      $(document).on("input", "#lpbCodeHtml, #lpbCodeCss, #lpbCodeJs", function () {
        self.markUnsaved(true);
      });

      $(document).on("click", "#lpbRefreshPreviewBtn", function () {
        self.renderPreviewFromEditors();
      });

      $(document).on("click", "#lpbStageViewModes .lpb-mode-btn", function () {
        self.switchStageMode($(this).data("stage-mode"));
      });

      $(document).on("click", "#lpbViewportSwitcher .lpb-vp-btn[data-viewport]", function () {
        const vp = $(this).data("viewport");
        self.state.viewport = vp;
        $("#lpbViewportSwitcher .lpb-vp-btn[data-viewport]").removeClass("active");
        $(this).addClass("active");
        $("#lpbBrowserFrame").removeClass("is-desktop is-tablet is-mobile").addClass("is-" + vp);
      });

      $(document).on("click", "#lpbSavePageBtn", function () {
        self.handleSavePage();
      });

      $(document).on("click", "#lpbPublishToggleBtn", function () {
        if (!self.state.currentPage) return;
        const nextStatus = self.state.currentPage.status === "published" ? "draft" : "published";
        self.handleSavePage(nextStatus);
      });

      $(document).on("click", "#lpbDownloadHtmlBtn", function () {
        if (self.state.currentPage) self.triggerDownload(self.state.currentPage.id, "html");
      });

      $(document).on("click", "#lpbDownloadZipBtn", function () {
        if (self.state.currentPage) self.triggerDownload(self.state.currentPage.id, "zip");
      });

      $(document).on("click", ".js-lpb-copy-code", function () {
        const targetId = $(this).data("target");
        const val = $("#" + targetId).val() || "";
        if (navigator.clipboard) {
          navigator.clipboard.writeText(val);
          self.notify("success", "Copied", "Code copied to clipboard.");
        }
      });

      $(document).on("click", "#lpbCopyLiveUrlBtn", function () {
        const url = $("#lpbLiveUrlInput").val();
        if (url && navigator.clipboard) {
          navigator.clipboard.writeText(url);
          self.notify("success", "Copied", "Live URL copied to clipboard.");
        }
      });

      $(document).on("click", "#lpbOpenSaveThemeFromTokensBtn", function () {
        const tok = self.collectCurrentTokens();
        self.resetThemeEditor();
        const sitePrimary = self.getSitePrimaryColor();
        $("#lpbThemePrimary").val(tok.primary_color || sitePrimary);
        $("#lpbThemeSecondary").val(tok.secondary_color || "#0f172a");
        $("#lpbThemeAccent").val(tok.accent_color || sitePrimary);
        $("#lpbThemeBg").val(tok.background_color || "#ffffff");
        $("#lpbThemeText").val(tok.text_color || "#0f172a");
        if (tok.heading_font) $("#lpbThemeHeadingFont").val(tok.heading_font);
        if (tok.body_font) $("#lpbThemeBodyFont").val(tok.body_font);
        const curTitle = ($("#lpbTitleInput").val() || "").trim();
        if (curTitle) $("#lpbThemeNameInput").val(curTitle + " Theme");
        self.exitStudioMode();
        self.switchHubTab("themes");
        $("#lpbThemeNameInput").focus();
      });

      // Saved Pages Library Actions
      $(document).on("input", "#lpbSearchPagesInput", function () {
        self.state.pageSearch = $(this).val() || "";
        self.renderSavedPages();
      });

      $(document).on("click", "#lpbPagesStatusFilter .lpb-pill", function () {
        $("#lpbPagesStatusFilter .lpb-pill").removeClass("active");
        $(this).addClass("active");
        self.state.pageFilter = $(this).data("filter") || "all";
        self.renderSavedPages();
      });

      $(document).on("click", ".js-lpb-open-page", function () {
        self.openPageById($(this).data("id"));
      });

      $(document).on("click", ".js-lpb-toggle-status", function () {
        const id = $(this).data("id");
        const nextStatus = $(this).data("next-status");
        $.ajax({
          url: API_URL,
          method: "POST",
          contentType: "application/json",
          dataType: "json",
          data: JSON.stringify({ action: "set_status", id: id, status: nextStatus }),
          success: function (res) {
            if (res && res.status === "success") {
              if (self.state.currentPage && Number(self.state.currentPage.id) === Number(id) && res.data) {
                self.setCurrentPage(res.data);
              }
              self.loadBootstrap();
              self.notify("success", "Status Updated", res.message);
            }
          },
        });
      });

      $(document).on("click", ".js-lpb-dl-html", function () {
        self.triggerDownload($(this).data("id"), "html");
      });

      $(document).on("click", ".js-lpb-dl-zip", function () {
        self.triggerDownload($(this).data("id"), "zip");
      });

      $(document).on("click", ".js-lpb-dup-page", function () {
        const id = $(this).data("id");
        $.ajax({
          url: API_URL,
          method: "POST",
          contentType: "application/json",
          dataType: "json",
          data: JSON.stringify({ action: "duplicate", id: id }),
          success: function (res) {
            if (res && res.status === "success") {
              self.loadBootstrap();
              self.notify("success", "Duplicated", res.message);
            }
          },
        });
      });

      $(document).on("click", ".js-lpb-del-page", function () {
        const id = $(this).data("id");
        const proceed = function () {
          $.ajax({
            url: API_URL,
            method: "POST",
            contentType: "application/json",
            dataType: "json",
            data: JSON.stringify({ action: "delete", id: id }),
            success: function (res) {
              if (res && res.status === "success") {
                if (self.state.currentPage && Number(self.state.currentPage.id) === Number(id)) {
                  self.setCurrentPage(null);
                }
                self.loadBootstrap();
                self.notify("success", "Deleted", "Landing page removed.");
              }
            },
          });
        };

        if (typeof Swal !== "undefined") {
          Swal.fire({
            icon: "warning",
            title: "Delete Landing Page?",
            text: "This saved landing page will be permanently removed.",
            showCancelButton: true,
            confirmButtonText: "Delete",
            confirmButtonColor: "#dc2626",
          }).then((r) => {
            if (r.isConfirmed) proceed();
          });
        } else {
          proceed();
        }
      });

      // Theme Library Actions
      $(document).on("submit", "#lpbThemeEditorForm", function (e) {
        e.preventDefault();
        self.handleSaveThemeFromForm();
      });

      $(document).on("click", "#lpbThemeResetBtn", function () {
        self.resetThemeEditor();
      });

      $(document).on("click", ".js-lpb-use-theme", function () {
        self.selectTheme($(this).data("id"));
        self.enterStudioMode(true);
      });

      $(document).on("click", ".js-lpb-edit-theme", function () {
        const id = Number($(this).data("id"));
        const theme = self.state.themes.find((t) => Number(t.id) === id);
        if (!theme) return;
        const tok = theme.tokens || {};
        $("#lpbThemeEditId").val(theme.id);
        $("#lpbThemeFormTitle").html('<i class="fi fi-rr-edit"></i> Edit Custom Theme');
        $("#lpbThemeNameInput").val(theme.name);
        $("#lpbThemeCategoryInput").val(theme.category || "custom");
        $("#lpbThemeDescInput").val(theme.description || "");
        $("#lpbThemeStylePromptInput").val(theme.style_prompt || "");
        const sitePrimary = self.getSitePrimaryColor();
        $("#lpbThemePrimary").val(tok.primary_color || sitePrimary);
        $("#lpbThemeSecondary").val(tok.secondary_color || "#0f172a");
        $("#lpbThemeAccent").val(tok.accent_color || sitePrimary);
        $("#lpbThemeBg").val(tok.background_color || "#ffffff");
        $("#lpbThemeText").val(tok.text_color || "#0f172a");
        if (tok.heading_font) $("#lpbThemeHeadingFont").val(tok.heading_font);
        if (tok.body_font) $("#lpbThemeBodyFont").val(tok.body_font);
      });

      $(document).on("click", ".js-lpb-del-theme", function () {
        const id = $(this).data("id");
        $.ajax({
          url: API_URL,
          method: "POST",
          contentType: "application/json",
          dataType: "json",
          data: JSON.stringify({ action: "delete_theme", id: id }),
          success: function (res) {
            if (res && res.status === "success") {
              self.loadBootstrap();
              self.notify("success", "Theme Deleted", "Custom theme removed.");
            }
          },
        });
      });
    },
  };

  window.V3LandingPageBuilder = V3LandingPageBuilder;

  $(document).ready(function () {
    V3LandingPageBuilder.init();
  });

  $(document).on("spa:loaded", function () {
    V3LandingPageBuilder.init();
  });
})(jQuery);
