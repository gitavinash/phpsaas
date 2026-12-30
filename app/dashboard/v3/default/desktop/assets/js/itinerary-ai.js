(function (window, $) {
  "use strict";

  const FALLBACK_COVER_IMG =
    "https://images.unsplash.com/photo-1469854523086-cc02fe5d8800?w=1200&auto=format&fit=crop&q=80";
  const FALLBACK_HOTEL_IMG =
    "https://images.unsplash.com/photo-1520250497591-112f2f40a3f4?w=400&auto=format&fit=crop&q=80";

  const V3ItineraryAiBuilder = {
    leadView: null,
    isInitialized: false,
    isCustomMode: false,
    activeMode: "form",
    isStreaming: false,
    abortController: null,
    conversationHistory: [],
    lastGeneratedItinerary: null,
    lastSubmittedPrompt: "",
    siteContext: null,
    leadDefaultSuggestion: "",
    photoPickerTarget: null,
    _suggestTimer: null,
    _lastCompositionEndAt: 0,

    init: function (leadViewInstance) {
      if (leadViewInstance) {
        this.leadView = leadViewInstance;
      }
      if (this.isInitialized) return;
      this.isInitialized = true;
      this.bindEvents();
    },

    escapeHtml: function (str) {
      if (str === null || str === undefined) return "";
      return String(str)
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#39;");
    },

    isGenericLabel: function (val) {
      if (!val || typeof val !== "string") return true;
      const s = val.trim().toLowerCase();
      return (
        !s ||
        s === "-" ||
        s === "na" ||
        s === "n/a" ||
        s === "flexible" ||
        s.includes("website enquir") ||
        s.includes("website inquir") ||
        s.includes("web inquir") ||
        s.includes("whatsapp") ||
        s.includes("general enquir") ||
        s.includes("general inquir") ||
        s.includes("tour package enquir") ||
        s.includes("tour package inquir") ||
        s === "tour inquiry" ||
        s === "tour enquiry"
      );
    },

    renderSafeMarkdown: function (mdText) {
      const self = this;
      const escaped = self.escapeHtml(mdText || "");
      const lines = escaped.split(/\r?\n/);
      const htmlParts = [];
      let inList = false;

      const formatInline = function (text) {
        return text
          .replace(/\*\*(.+?)\*\*/g, "<strong>$1</strong>")
          .replace(/\*(.+?)\*/g, "<em>$1</em>")
          .replace(/`([^`]+)`/g, "<code>$1</code>");
      };

      lines.forEach(function (rawLine) {
        const line = rawLine.trim();
        if (!line) {
          if (inList) {
            htmlParts.push("</ul>");
            inList = false;
          }
          return;
        }
        if (/^#{2,4}\s+/.test(line)) {
          if (inList) {
            htmlParts.push("</ul>");
            inList = false;
          }
          htmlParts.push("<h4>" + formatInline(line.replace(/^#{2,4}\s+/, "")) + "</h4>");
          return;
        }
        if (/^[-*•]\s+/.test(line)) {
          if (!inList) {
            htmlParts.push("<ul>");
            inList = true;
          }
          htmlParts.push("<li>" + formatInline(line.replace(/^[-*•]\s+/, "")) + "</li>");
          return;
        }
        if (inList) {
          htmlParts.push("</ul>");
          inList = false;
        }
        htmlParts.push("<p>" + formatInline(line) + "</p>");
      });

      if (inList) htmlParts.push("</ul>");
      return htmlParts.join("");
    },

    cleanRequirementsText: function (rawReq) {
      if (!rawReq) return "";
      const str = String(rawReq).trim();
      if (!str || str === "{}" || str === "[]") return "";
      const ignoredKeys = new Set([
        "gad_source", "gad_campaignid", "campaignid", "gclid", "fbclid",
        "ad_id", "adset_id", "form_id", "page_id", "leadgen_id",
      ]);
      const plainValueKeys = new Set(["msg", "message", "notes", "note", "requirements", "requirement", "comments"]);
      if (str.startsWith("{") || str.startsWith("[")) {
        try {
          const parsed = JSON.parse(str);
          if (parsed && typeof parsed === "object") {
            const items = [];
            Object.keys(parsed).forEach(function (k) {
              const keyLower = k.toLowerCase().trim();
              if (ignoredKeys.has(keyLower) || keyLower.startsWith("utm_")) return;
              const v = parsed[k];
              if (v !== null && v !== undefined && String(v).trim() !== "" && String(v).trim() !== "#") {
                const valClean = String(v).replace(/\s+/g, " ").trim();
                if (plainValueKeys.has(keyLower)) {
                  items.push(valClean);
                } else {
                  items.push(k.replace(/[_-]+/g, " ").trim() + ": " + valClean);
                }
              }
            });
            return items.slice(0, 3).join(", ");
          }
        } catch (e) {
          return "";
        }
      }
      return str.replace(/\s+/g, " ").slice(0, 120);
    },

    buildLeadPromptSuggestion: function () {
      const lv = this.leadView || {};
      const lead = lv.leadData || (this.siteContext && this.siteContext.lead) || {};
      const td = lead.travel_details || {};

      let dest = ($("#itineraryDestinationInput").val() || "").trim();
      if (this.isGenericLabel(dest) && !this.isGenericLabel(td.destination)) dest = td.destination.trim();
      if (this.isGenericLabel(dest) && !this.isGenericLabel(lead.subject)) dest = lead.subject.trim();
      if (this.isGenericLabel(dest) && this.siteContext && this.siteContext.lead && !this.isGenericLabel(this.siteContext.lead.destination)) {
        dest = this.siteContext.lead.destination.trim();
      }
      if (this.isGenericLabel(dest)) dest = "custom destination";

      const styleVal = ($("#itineraryTravelStyle").val() || "").trim();
      const leadName = (lead.name || "").trim();
      const adults = parseInt(td.adults || lead.adults || 2, 10) || 2;
      const children = parseInt(td.children || lead.children || 0, 10) || 0;
      const infants = parseInt(td.infants || lead.infants || 0, 10) || 0;
      const durDays = parseInt(td.duration_days || lead.duration_days || 0, 10) || 0;

      let travelDate = (td.date_of_travel_raw || td.date_of_travel || lead.travel_date || "").trim();
      if (travelDate.toLowerCase() === "flexible" || !travelDate) {
        travelDate = ($("#itineraryCustomTravelDate").val() || "").trim();
      }

      const pickup = !this.isGenericLabel(td.pickup_location || td.current_location || lead.pickup)
        ? (td.pickup_location || td.current_location || lead.pickup || "").trim()
        : "";
      const drop = !this.isGenericLabel(td.drop_location || lead.drop)
        ? (td.drop_location || lead.drop || "").trim()
        : "";
      const reqNotes = this.cleanRequirementsText(td.requirements || lead.requirements || "");

      const durText = durDays > 0 ? `${durDays} Night${durDays > 1 ? "s" : ""} / ${durDays + 1} Days ` : "";
      const styleText = styleVal ? `${styleVal} ` : "";

      const paxParts = [`${adults} Adult${adults > 1 ? "s" : ""}`];
      if (children > 0) paxParts.push(`${children} Child${children > 1 ? "ren" : ""}`);
      if (infants > 0) paxParts.push(`${infants} Infant${infants > 1 ? "s" : ""}`);

      let prompt = `Create a ${durText}${styleText}${dest} tour itinerary`;
      if (leadName && !/^lead\s*#/i.test(leadName)) prompt += ` for ${leadName}`;
      prompt += ` (${paxParts.join(", ")})`;
      if (travelDate) prompt += ` starting ${travelDate}`;
      if (pickup && drop && pickup.toLowerCase() !== drop.toLowerCase()) {
        prompt += `, pickup from ${pickup} and drop at ${drop}`;
      } else if (pickup) {
        prompt += `, pickup from ${pickup}`;
      } else if (drop && drop.toLowerCase() !== dest.toLowerCase()) {
        prompt += `, drop at ${drop}`;
      }
      if (reqNotes) prompt += ` (${reqNotes})`;

      this.leadDefaultSuggestion = prompt;
      return prompt;
    },

    updateContextPills: function () {
      const lv = this.leadView || {};
      const lead = lv.leadData || {};
      const td = lead.travel_details || {};

      const leadLabel = lead.name
        ? `${lead.name} • ${parseInt(td.adults || 2, 10) || 2}A`
        : "Lead Attached";
      $("#itinAiLeadContextPill span").text(leadLabel);

      if (this.siteContext) {
        const sc = this.siteContext;
        const c = sc.counts || {};
        $("#itinAiSiteContextPill span").text(`${c.hotels || 0} Hotels • ${c.vehicles || 0} Fleet • ${c.packages || 0} Pkg`);
        $("#itinAiStatHotels").text(c.hotels || 0);
        $("#itinAiStatFleet").text(c.vehicles || 0);
        $("#itinAiStatPackages").text(c.packages || 0);
      }
    },

    renderMatchedPackagesWelcome: function () {
      const self = this;
      const $wrap = $("#itinAiMatchedPackages");
      const $list = $("#itinAiMatchedPkgList");
      if (!$wrap.length || !$list.length) return;

      const sc = self.siteContext;
      const pkgs = sc && Array.isArray(sc.packages) ? sc.packages : [];
      if (pkgs.length === 0) {
        $wrap.addClass("v3-hidden");
        $list.empty();
        return;
      }

      const curr = (sc && sc.currency_symbol) || "₹";
      const rawDest = ($("#itineraryDestinationInput").val() || "").trim();
      const destHint = !self.isGenericLabel(rawDest) ? rawDest.toLowerCase() : "";
      const sorted = pkgs
        .slice()
        .sort(function (a, b) {
          const aMatch = destHint && String(a.title + " " + a.city).toLowerCase().includes(destHint) ? 0 : 1;
          const bMatch = destHint && String(b.title + " " + b.city).toLowerCase().includes(destHint) ? 0 : 1;
          return aMatch - bMatch;
        })
        .slice(0, 2);

      const html = sorted
        .map(function (p) {
          const thumb = p.cover_image || FALLBACK_COVER_IMG;
          const rateStr = Number(p.adult_rate || 0) > 0 ? `${curr}${Number(p.adult_rate).toLocaleString("en-IN")}/adult` : "Custom";
          const nights = Math.max(1, parseInt(p.duration_nights || 3, 10));
          return `
            <button type="button" class="v3-itin-ai-pkg-seed" data-pkg-id="${p.id}" data-pkg-title="${self.escapeHtml(p.title)}" data-pkg-city="${self.escapeHtml(p.city || "")}" data-pkg-nights="${nights}">
              <img src="${self.escapeHtml(thumb)}" alt="" class="v3-itin-ai-pkg-seed-thumb">
              <div class="v3-itin-ai-pkg-seed-info">
                <div class="v3-itin-ai-pkg-seed-title">${self.escapeHtml(p.title)}</div>
                <div class="v3-itin-ai-pkg-seed-meta">${nights}N/${nights + 1}D • ${self.escapeHtml(p.city || "Site Package")} • ${self.escapeHtml(rateStr)}</div>
              </div>
              <i class="fi fi-rr-angle-small-right"></i>
            </button>
          `;
        })
        .join("");

      $list.html(html);
      $wrap.removeClass("v3-hidden");
    },

    analyzePromptAndSuggest: function () {
      const self = this;
      const $bar = $("#itinAiLiveSuggestions");
      const $chips = $("#itinAiLiveSuggestChips");
      if (!$bar.length || !$chips.length) return;

      // Keep only ONE suggestion bar visible at a time: if follow-up refine chips are active and input is empty, show refine chips instead
      const inputVal = ($("#itinAiPromptInput").val() || "").trim();
      if (self.lastGeneratedItinerary && inputVal === "") {
        $bar.addClass("v3-hidden");
        $("#itinAiFollowupsBar").removeClass("v3-hidden");
        return;
      }

      const sc = self.siteContext;
      if (!sc) {
        $bar.addClass("v3-hidden");
        return;
      }

      if (inputVal !== "") {
        $("#itinAiFollowupsBar").addClass("v3-hidden");
      }

      const destInput = ($("#itineraryDestinationInput").val() || "").trim();
      const cleanDest = !self.isGenericLabel(destInput) ? destInput : "";
      const searchCorpus = (inputVal + " " + cleanDest).toLowerCase();

      const chips = [];
      const addChip = function (label, addon, isSite, icon) {
        if (inputVal.toLowerCase().includes(addon.toLowerCase())) return;
        chips.push({ label: label, addon: addon, isSite: !!isSite, icon: icon || "fi-rr-plus" });
      };

      const hotels = Array.isArray(sc.hotels) ? sc.hotels : [];
      const matchedHotels = hotels.filter(function (h) {
        const c = (h.city || "").toLowerCase();
        const s = (h.state || "").toLowerCase();
        return (c && searchCorpus.includes(c)) || (s && searchCorpus.includes(s));
      });

      if (matchedHotels.length > 0) {
        matchedHotels.slice(0, 2).forEach(function (h) {
          addChip(`${h.title}`, `using site hotel ${h.title}`, true, "fi-rr-bed");
        });
      }

      const vehicles = Array.isArray(sc.vehicles) ? sc.vehicles : [];
      if (vehicles.length > 0 && !/\b(innova|ertiga|dzire|sedan|suv|tempo|traveller|coach)\b/i.test(inputVal)) {
        addChip(vehicles[0].title, `with ${vehicles[0].title}`, true, "fi-rr-car");
      }

      if (!/\d+\s*(?:n|nights?|d|days?)/i.test(inputVal)) {
        addChip("4N / 5D", "4 Nights 5 Days", false, "fi-rr-calendar");
      }
      if (!/\b(cp|map|ap|breakfast|dinner)\b/i.test(inputVal)) {
        addChip("MAP Meals", "with MAP meal plan", false, "fi-rr-utensils");
      }

      if (chips.length === 0) {
        $bar.addClass("v3-hidden");
        $chips.empty();
        return;
      }

      const html = chips
        .slice(0, 4)
        .map(function (c) {
          return `<button type="button" class="v3-itin-ai-suggest-chip ${c.isSite ? "is-site-item" : ""}" data-suggest-addon="${self.escapeHtml(c.addon)}"><i class="fi ${c.icon}"></i> ${self.escapeHtml(c.label)}</button>`;
        })
        .join("");

      $chips.html(html);
      $bar.removeClass("v3-hidden");
    },

    loadSiteContext: function () {
      const self = this;
      const lv = self.leadView || {};
      const rawLeadId = (lv.leadData && lv.leadData.id) || lv.leadId || "";
      const destHint = ($("#itineraryDestinationInput").val() || "").trim();

      $("#itinAiSiteContextPill span").text("Loading...");

      $.ajax({
        url: "/api/v3/itinerary/ai-chat/",
        type: "GET",
        data: {
          action: "context",
          lead_id: rawLeadId,
          destination: destHint,
        },
        dataType: "json",
        success: function (res) {
          if (res && res.status === "success" && res.data) {
            self.siteContext = res.data;
            if (res.data.default_template) {
              $("#itinAiPreviewTemplate").val(res.data.default_template);
            }
            self.updateContextPills();
            self.buildLeadPromptSuggestion();
            self.updateGhostSuggestion();
            self.renderMatchedPackagesWelcome();
            self.analyzePromptAndSuggest();
          }
        },
        error: function () {
          $("#itinAiSiteContextPill span").text("Site Ready");
        },
      });
    },

    openCustomBuilder: function (options) {
      const opts = options || {};
      this.isCustomMode = !!opts.isCustomMode;

      const $modeBar = $("#itineraryBuilderModeBar");
      if (this.isCustomMode) {
        $modeBar.removeClass("v3-hidden");
        this.resetConversation(false);
        this.buildLeadPromptSuggestion();
        this.updateContextPills();
        this.loadSiteContext();
        this.setMode(opts.defaultMode || "form");
        this.updateGhostSuggestion();
      } else {
        $modeBar.addClass("v3-hidden");
        this.setMode("form");
      }
    },

    hideModeSwitcher: function () {
      this.isCustomMode = false;
      this.stopStreaming();
      $("#itineraryBuilderModeBar").addClass("v3-hidden");
      this.setMode("form");
    },

    setMode: function (mode) {
      const targetMode = mode === "form" ? "form" : "ai";
      this.activeMode = targetMode;

      const $aiTab = $("#btnModeAiChat");
      const $formTab = $("#btnModeDefaultForm");
      const aiPanel = document.getElementById("itinAiBuilderPanel");
      const formPanel = document.getElementById("itinFormBuilderPanel");
      const $canvas = $(".v3-itin-canvas-container");

      if (targetMode === "ai") {
        $aiTab.attr("aria-selected", "true");
        $formTab.attr("aria-selected", "false");
        if (aiPanel) aiPanel.hidden = false;
        if (formPanel) formPanel.hidden = true;
        $canvas.addClass("is-ai-wide");
        this.updateGhostSuggestion();
        this.analyzePromptAndSuggest();
        setTimeout(function () {
          const el = document.getElementById("itinAiPromptInput");
          if (el) el.focus();
        }, 60);
      } else {
        $aiTab.attr("aria-selected", "false");
        $formTab.attr("aria-selected", "true");
        if (aiPanel) aiPanel.hidden = true;
        if (formPanel) formPanel.hidden = false;
        $canvas.removeClass("is-ai-wide");
      }
    },

    getActiveGhostSuffix: function () {
      const el = document.getElementById("itinAiPromptInput");
      if (!el) return null;
      const val = el.value || "";
      const suggestion = this.leadDefaultSuggestion || this.buildLeadPromptSuggestion();
      if (!suggestion) return null;

      if (val.length === 0) {
        return { typed: "", suffix: suggestion, full: suggestion };
      }
      if (val.length < suggestion.length && suggestion.toLowerCase().startsWith(val.toLowerCase())) {
        return { typed: val, suffix: suggestion.slice(val.length), full: suggestion };
      }
      return null;
    },

    updateGhostSuggestion: function () {
      const ghostEl = document.getElementById("itinAiPromptGhost");
      const inputEl = document.getElementById("itinAiPromptInput");
      if (!ghostEl || !inputEl) return;

      this.autoResizeTextarea(inputEl);

      const match = this.getActiveGhostSuffix();
      if (match) {
        ghostEl.innerHTML =
          '<span class="v3-ghost-typed">' +
          this.escapeHtml(match.typed) +
          '</span><span class="v3-ghost-suffix">' +
          this.escapeHtml(match.suffix) +
          "</span>";
        ghostEl.scrollTop = inputEl.scrollTop;
      } else {
        ghostEl.innerHTML = "";
      }
    },

    acceptGhostSuggestion: function (appendAddon) {
      const inputEl = document.getElementById("itinAiPromptInput");
      if (!inputEl) return false;
      const suggestion = this.leadDefaultSuggestion || this.buildLeadPromptSuggestion();
      if (!suggestion) return false;

      const currentVal = inputEl.value || "";
      let nextVal = "";
      if (appendAddon) {
        const base = currentVal.trim() ? currentVal.trim() : suggestion;
        nextVal = base + (base.endsWith(",") || base.endsWith(" ") ? " " : " ") + appendAddon.trim();
      } else if (!currentVal.trim()) {
        nextVal = suggestion + " ";
      } else if (suggestion.toLowerCase().startsWith(currentVal.toLowerCase())) {
        nextVal = suggestion + " ";
      } else if (!currentVal.toLowerCase().includes(suggestion.toLowerCase())) {
        nextVal = suggestion + " — " + currentVal;
      } else {
        return false;
      }

      inputEl.value = nextVal;
      inputEl.focus();
      inputEl.setSelectionRange(nextVal.length, nextVal.length);
      this.updateGhostSuggestion();
      this.analyzePromptAndSuggest();
      $("#itinAiSrStatus").text("Lead details inserted.");
      return true;
    },

    autoResizeTextarea: function (el) {
      if (!el) return;
      el.style.height = "auto";
      const nextH = Math.min(110, Math.max(48, el.scrollHeight));
      el.style.height = nextH + "px";
      const ghostEl = document.getElementById("itinAiPromptGhost");
      if (ghostEl) ghostEl.style.height = nextH + "px";
    },

    resetConversation: function (keepInput) {
      this.stopStreaming();
      this.conversationHistory = [];
      this.lastGeneratedItinerary = null;
      this.lastSubmittedPrompt = "";
      $("#itinAiMessagesList").empty();
      $("#itinAiWelcomeCard").removeClass("v3-hidden");
      $("#itinAiFollowupsBar").addClass("v3-hidden");
      $("#itinAiPreviewContent").addClass("v3-hidden").empty();
      $("#itinAiPreviewEmpty").removeClass("v3-hidden");
      $("#itinAiSyncStatus")
        .removeClass("is-synced")
        .html('<i class="fi fi-rr-database"></i> <span>Grounded in Current Site Hotels, Fleet &amp; Packages</span>');
      if (!keepInput) {
        $("#itinAiPromptInput").val("");
        this.updateGhostSuggestion();
        this.analyzePromptAndSuggest();
      }
    },

    stopStreaming: function () {
      if (this.abortController) {
        try {
          this.abortController.abort();
        } catch (e) {}
        this.abortController = null;
      }
      this.isStreaming = false;
      $("#btnAiStopStream").addClass("v3-hidden");
      $("#btnAiSendPrompt").prop("disabled", false).html('<i class="fi fi-rr-sparkles"></i> Ask Aleya AI');
    },

    scrollThreadToBottom: function () {
      const thread = document.getElementById("itinAiChatThread");
      if (thread) thread.scrollTop = thread.scrollHeight;
    },

    appendUserMessage: function (text) {
      const html = `
        <div class="v3-itin-ai-msg is-user">
          <div class="v3-itin-ai-bubble">${this.escapeHtml(text).replace(/\n/g, "<br>")}</div>
          <div class="v3-itin-ai-avatar" aria-hidden="true"><i class="fi fi-rr-user"></i></div>
        </div>
      `;
      $("#itinAiMessagesList").append(html);
      this.scrollThreadToBottom();
    },

    createAssistantMessageSlot: function () {
      const msgId = "itinAiMsg_" + Date.now() + "_" + Math.floor(Math.random() * 1000);
      const html = `
        <div class="v3-itin-ai-msg is-assistant" id="${msgId}">
          <div class="v3-itin-ai-avatar" aria-hidden="true"><i class="fi fi-rr-sparkles"></i></div>
          <div class="v3-itin-ai-bubble">
            <div class="v3-itin-ai-bubble-top">
              <span class="v3-itin-ai-author">Aleya AI</span>
              <div class="v3-itin-ai-status-line">
                <i class="fi fi-rr-spinner fi-spin"></i>
                <span class="v3-status-text">Thinking...</span>
              </div>
            </div>
            <div class="v3-itin-ai-prose"><span class="v3-itin-ai-cursor"></span></div>
            <div class="v3-itin-ai-result-slot"></div>
          </div>
        </div>
      `;
      $("#itinAiMessagesList").append(html);
      this.scrollThreadToBottom();
      return $("#" + msgId);
    },

    renderResultSummaryCard: function ($slot, payload) {
      const self = this;
      const itin = payload.itinerary;
      if (!itin) return;
      const sg = itin.site_grounding || {};
      const matchedHotels = Array.isArray(sg.matched_hotels) ? sg.matched_hotels : [];
      const defaultHotels = parseInt(sg.default_hotels || 0, 10) || 0;
      const matchedVehicles = Array.isArray(sg.matched_vehicles) ? sg.matched_vehicles : [];

      const tags = [];
      if (matchedHotels.length > 0) {
        tags.push(`<span class="v3-itin-ai-tag is-site">${matchedHotels.length} Site Hotel${matchedHotels.length > 1 ? "s" : ""}</span>`);
      }
      if (defaultHotels > 0) {
        tags.push(`<span class="v3-itin-ai-tag is-default">${defaultHotels} Default Stay${defaultHotels > 1 ? "s" : ""}</span>`);
      }
      if (matchedVehicles.length > 0) {
        tags.push(`<span class="v3-itin-ai-tag is-site">${self.escapeHtml(matchedVehicles[0])}</span>`);
      }

      $slot.html(tags.length ? `<div class="v3-itin-ai-mini-synced">${tags.join("")}</div>` : "");
      this.scrollThreadToBottom();
    },

    buildInlineHotelOptions: function (dayCity, selectedHotelId, selectedHotelTitle, hotelSource) {
      const self = this;
      const hotels = self.siteContext && Array.isArray(self.siteContext.hotels) ? self.siteContext.hotels : [];
      const cityLower = (dayCity || "").toLowerCase().trim();
      const matched = [];
      const others = [];

      hotels.forEach(function (h) {
        const hc = (h.city || "").toLowerCase();
        const hs = (h.state || "").toLowerCase();
        if (cityLower && (hc.includes(cityLower) || cityLower.includes(hc) || (hs && (hs.includes(cityLower) || cityLower.includes(hs))))) {
          matched.push(h);
        } else {
          others.push(h);
        }
      });

      let html = "";
      let foundSelected = false;
      const renderOpt = function (h) {
        const isSel = parseInt(selectedHotelId, 10) > 0 && parseInt(selectedHotelId, 10) === parseInt(h.id, 10);
        if (isSel) foundSelected = true;
        return `<option value="${h.id}" ${isSel ? "selected" : ""}>${self.escapeHtml(h.title)}${h.city ? ` — ${self.escapeHtml(h.city)}` : ""}</option>`;
      };

      if (matched.length > 0) {
        html += `<optgroup label="Site Hotels in ${self.escapeHtml(dayCity || "City")}">`;
        matched.forEach(function (h) { html += renderOpt(h); });
        html += "</optgroup>";
      }
      if (others.length > 0) {
        html += `<optgroup label="Other Site Hotels">`;
        others.slice(0, 25).forEach(function (h) { html += renderOpt(h); });
        html += "</optgroup>";
      }

      const isCustom = !foundSelected && (hotelSource === "default" || !!selectedHotelTitle);
      html += `<option value="custom" ${isCustom ? "selected" : ""}>Custom / Default Hotel</option>`;
      html += `<option value="no_hotel" ${!foundSelected && !selectedHotelTitle ? "selected" : ""}>No Hotel Stay</option>`;
      return { html: html, isCustom: isCustom };
    },

    buildInlineRoomOptions: function (hotelId, selectedRoom) {
      const self = this;
      const hotels = self.siteContext && Array.isArray(self.siteContext.hotels) ? self.siteContext.hotels : [];
      const h = hotels.find(function (item) { return parseInt(item.id, 10) === parseInt(hotelId, 10); });
      const roomNames =
        h && Array.isArray(h.rooms) && h.rooms.length > 0
          ? h.rooms.map(function (r) { return r.name; })
          : ["Deluxe Room", "Super Deluxe Room", "Standard Room", "Executive Suite", "Family Room"];

      if (selectedRoom && !roomNames.some(function (n) { return n.toLowerCase() === selectedRoom.toLowerCase(); })) {
        roomNames.unshift(selectedRoom);
      }

      return roomNames
        .map(function (name) {
          const isSel = selectedRoom && name.toLowerCase() === selectedRoom.toLowerCase();
          return `<option value="${self.escapeHtml(name)}" ${isSel ? "selected" : ""}>${self.escapeHtml(name)}</option>`;
        })
        .join("");
    },

    buildInlineVehicleOptions: function (selectedVehicle) {
      const self = this;
      const siteVehicles = self.siteContext && Array.isArray(self.siteContext.vehicles) ? self.siteContext.vehicles : [];
      const defaults = [
        "Private Sedan (Dzire / Etios)",
        "SUV (Innova / Ertiga)",
        "Tempo Traveller (12-Seater)",
        "Luxury Coach",
      ];
      const selLower = (selectedVehicle || "").toLowerCase().trim();
      let found = false;
      let html = "";

      if (siteVehicles.length > 0) {
        html += `<optgroup label="Site Fleet">`;
        siteVehicles.forEach(function (v) {
          const isSel = !found && selLower && v.title.toLowerCase() === selLower;
          if (isSel) found = true;
          html += `<option value="${self.escapeHtml(v.title)}" ${isSel ? "selected" : ""}>${self.escapeHtml(v.title)}</option>`;
        });
        html += "</optgroup>";
      }

      html += `<optgroup label="Defaults">`;
      defaults.forEach(function (d) {
        const isSel = !found && selLower && d.toLowerCase() === selLower;
        if (isSel) found = true;
        html += `<option value="${self.escapeHtml(d)}" ${isSel ? "selected" : ""}>${self.escapeHtml(d)}</option>`;
      });
      if (!found && selectedVehicle) {
        html += `<option value="${self.escapeHtml(selectedVehicle)}" selected>${self.escapeHtml(selectedVehicle)}</option>`;
      }
      html += "</optgroup>";
      return html;
    },

    renderVisualPreview: function (itin) {
      const self = this;
      if (!itin) return;

      const sg = itin.site_grounding || {};
      const curr = sg.currency_symbol || "₹";
      const days = Array.isArray(itin.days) ? itin.days : [];
      const nights = Math.max(1, days.length - 1);
      const coverImg = itin.cover_image || FALLBACK_COVER_IMG;
      const coverSrcLabel = itin.cover_image_source === "site"
        ? "Site Cover"
        : (itin.cover_image_source === "pexels" ? "Destination Photo" : "Default Cover");

      if (itin.template) {
        $("#itinAiPreviewTemplate").val(itin.template);
      }

      const daysHtml = days
        .map(function (d, idx) {
          const dayNum = idx + 1;
          const dayImg = d.image || d.day_image || coverImg;
          const isStayDay = d.show_hotel !== 0;
          const hotelThumb = d.hotel_thumbnail || FALLBACK_HOTEL_IMG;
          const isSiteHotel = d.hotel_source === "site" && parseInt(d.hotel_id || 0, 10) > 0;
          const isSiteVeh = d.vehicle_source === "site";

          const hotelOpts = isStayDay
            ? self.buildInlineHotelOptions(d.city, d.hotel_id, d.hotel_title, d.hotel_source)
            : { html: '<option value="no_hotel" selected>No Hotel Stay</option>', isCustom: false };
          const roomOpts = isStayDay ? self.buildInlineRoomOptions(d.hotel_id, d.room_type) : "";
          const mealPlan = (d.meal_plan || "CP").toUpperCase();
          const vehOpts = self.buildInlineVehicleOptions(d.vehicle);

          const stayPillHtml = isStayDay
            ? `<button type="button" class="v3-itin-ai-meta-pill v3-btn-ai-toggle-edit" data-day-idx="${idx}" title="Click to edit stay">
                 <img src="${self.escapeHtml(hotelThumb)}" alt="" class="v3-itin-ai-meta-thumb">
                 <span class="v3-itin-ai-dot ${isSiteHotel ? "is-site" : "is-default"}"></span>
                 <span class="v3-day-pill-hotel-txt">${self.escapeHtml(d.hotel_title || "Default Hotel")} • ${self.escapeHtml(d.room_type || "Deluxe")} • ${self.escapeHtml(mealPlan)}</span>
               </button>`
            : `<span class="v3-itin-ai-meta-pill"><i class="fi fi-rr-plane-departure"></i> No Stay</span>`;

          const vehPillHtml = `
            <button type="button" class="v3-itin-ai-meta-pill v3-btn-ai-toggle-edit" data-day-idx="${idx}" title="Click to edit vehicle">
              <span class="v3-itin-ai-dot ${isSiteVeh ? "is-site" : "is-default"}"></span>
              <span class="v3-day-pill-veh-txt">${self.escapeHtml(d.vehicle || "Private Sedan")}</span>
            </button>
          `;

          return `
            <div class="v3-itin-ai-day-card" data-day-idx="${idx}">
              <div class="v3-itin-ai-day-row">
                <div class="v3-itin-ai-day-photo-box">
                  <img src="${self.escapeHtml(dayImg)}" alt="${self.escapeHtml(d.city || d.day || "")}" class="v3-itin-ai-day-photo">
                  <button type="button" class="v3-itin-ai-day-photo-btn v3-btn-ai-swap-photo" data-photo-target="day" data-day-idx="${idx}">
                    <i class="fi fi-rr-camera"></i> Swap
                  </button>
                </div>
                <div class="v3-itin-ai-day-body">
                  <div class="v3-itin-ai-day-head-row">
                    <div class="v3-itin-ai-day-badges">
                      <span class="v3-itin-ai-day-badge">Day ${dayNum}</span>
                      <span class="v3-itin-ai-city-pill">${self.escapeHtml(d.city || itin.destination_city || "Destination")}</span>
                    </div>
                    <button type="button" class="v3-itin-ai-day-edit-btn v3-btn-ai-toggle-edit" data-day-idx="${idx}">
                      <i class="fi fi-rr-pencil"></i> Edit
                    </button>
                  </div>
                  <div class="v3-itin-ai-day-title-text">${self.escapeHtml(d.day || "")}</div>
                  <p class="v3-itin-ai-day-summary">${self.escapeHtml(d.overview || "")}</p>
                  <div class="v3-itin-ai-day-pills">
                    ${stayPillHtml}
                    ${vehPillHtml}
                  </div>
                </div>
              </div>

              <div class="v3-itin-ai-day-drawer v3-hidden">
                <div class="v3-itin-ai-drawer-field">
                  <label>Day Title</label>
                  <input type="text" class="v3-itin-ai-mini-input v3-itin-ai-day-title-input" data-day-idx="${idx}" value="${self.escapeHtml(d.day || "")}">
                </div>
                <div class="v3-itin-ai-drawer-field">
                  <label>Activities &amp; Schedule</label>
                  <textarea class="v3-itin-ai-day-desc-input" data-day-idx="${idx}" rows="3">${self.escapeHtml(d.overview || "")}</textarea>
                </div>
                <div class="v3-itin-ai-drawer-grid">
                  ${isStayDay ? `
                    <div class="v3-itin-ai-drawer-field">
                      <label>Hotel <span class="v3-itin-ai-source-badge ${isSiteHotel ? "is-site" : "is-default"}">${isSiteHotel ? "Site" : "Default"}</span></label>
                      <select class="v3-itin-ai-mini-select v3-itin-ai-day-hotel-sel" data-day-idx="${idx}">${hotelOpts.html}</select>
                      <input type="text" class="v3-itin-ai-mini-input v3-itin-ai-day-hotel-custom ${hotelOpts.isCustom ? "" : "v3-hidden"}" data-day-idx="${idx}" value="${self.escapeHtml(d.hotel_title || "")}" placeholder="Enter hotel name...">
                    </div>
                    <div class="v3-itin-ai-drawer-field">
                      <label>Room &amp; Meal Plan</label>
                      <div class="v3-itin-ai-drawer-grid">
                        <select class="v3-itin-ai-mini-select v3-itin-ai-day-room-sel" data-day-idx="${idx}">${roomOpts}</select>
                        <select class="v3-itin-ai-mini-select v3-itin-ai-day-meal-sel" data-day-idx="${idx}">
                          <option value="EP" ${mealPlan === "EP" ? "selected" : ""}>EP</option>
                          <option value="CP" ${mealPlan === "CP" ? "selected" : ""}>CP (Bfast)</option>
                          <option value="MAP" ${mealPlan === "MAP" ? "selected" : ""}>MAP</option>
                          <option value="AP" ${mealPlan === "AP" ? "selected" : ""}>AP</option>
                        </select>
                      </div>
                    </div>
                  ` : ""}
                  <div class="v3-itin-ai-drawer-field">
                    <label>Transport <span class="v3-itin-ai-source-badge ${isSiteVeh ? "is-site" : "is-default"}">${isSiteVeh ? "Site" : "Default"}</span></label>
                    <select class="v3-itin-ai-mini-select v3-itin-ai-day-veh-sel" data-day-idx="${idx}">${vehOpts}</select>
                  </div>
                  <div class="v3-itin-ai-drawer-field">
                    <label>Transfer Notes</label>
                    <input type="text" class="v3-itin-ai-mini-input v3-itin-ai-day-transfer-input" data-day-idx="${idx}" value="${self.escapeHtml(d.transfer_notes || "")}" placeholder="Transfer notes...">
                  </div>
                </div>
              </div>
            </div>
          `;
        })
        .join("");

      const previewHtml = `
        <div class="v3-itin-ai-hero">
          <img src="${self.escapeHtml(coverImg)}" alt="${self.escapeHtml(itin.title || "")}" class="v3-itin-ai-hero-img">
          <div class="v3-itin-ai-hero-overlay">
            <div class="v3-itin-ai-hero-top">
              <span class="v3-itin-ai-img-src-badge">${self.escapeHtml(coverSrcLabel)}</span>
              <button type="button" class="v3-itin-ai-swap-photo-btn v3-btn-ai-swap-photo" data-photo-target="cover">
                <i class="fi fi-rr-camera"></i> Change Cover
              </button>
            </div>
            <div class="v3-itin-ai-hero-bottom">
              <input type="text" id="itinAiInlineTitle" class="v3-itin-ai-hero-title-input" value="${self.escapeHtml(itin.title || "Custom Tour Itinerary")}" placeholder="Itinerary Title">
              <div class="v3-itin-ai-hero-meta">
                <span>${nights}N / ${days.length}D</span>
                <span>• ${self.escapeHtml(itin.destination_city || "Custom")}</span>
                <span>• ${parseInt(itin.adults || 2, 10)} Adults${parseInt(itin.children || 0, 10) > 0 ? `, ${parseInt(itin.children, 10)} Children` : ""}</span>
              </div>
            </div>
          </div>
        </div>

        <div class="v3-itin-ai-commercials">
          <div class="v3-itin-ai-comm-field">
            <div class="v3-itin-ai-comm-label"><span>Per Adult (${self.escapeHtml(curr)})</span></div>
            <input type="number" id="itinAiInlineAdultRate" class="v3-itin-ai-comm-input" value="${Math.round(Number(itin.adult_per_person || 0))}" min="0">
          </div>
          <div class="v3-itin-ai-comm-field">
            <div class="v3-itin-ai-comm-label"><span>Total Quote (${self.escapeHtml(curr)})</span></div>
            <input type="number" id="itinAiInlineTotalPrice" class="v3-itin-ai-comm-input is-total" value="${Math.round(Number(itin.total_price || 0))}" min="0">
          </div>
          <div class="v3-itin-ai-comm-field">
            <div class="v3-itin-ai-comm-label"><span>Travel Date</span></div>
            <input type="date" id="itinAiInlineTravelDate" class="v3-itin-ai-comm-input" value="${self.escapeHtml(itin.travel_date || "")}">
          </div>
        </div>

        <div class="v3-itin-ai-days-list">${daysHtml}</div>
      `;

      $("#itinAiPreviewEmpty").addClass("v3-hidden");
      $("#itinAiPreviewContent").html(previewHtml).removeClass("v3-hidden");
    },

    syncInlineEditsToStateAndForm: function (recalculateFrom) {
      const self = this;
      const itin = self.lastGeneratedItinerary;
      if (!itin) return;

      itin.title = $("#itinAiInlineTitle").val() || itin.title;
      itin.template = $("#itinAiPreviewTemplate").val() || itin.template || "mit";
      itin.travel_date = $("#itinAiInlineTravelDate").val() || itin.travel_date;

      const adults = Math.max(1, parseInt(itin.adults || 2, 10));
      const children = Math.max(0, parseInt(itin.children || 0, 10));
      const infants = Math.max(0, parseInt(itin.infants || 0, 10));
      let adultRate = parseFloat($("#itinAiInlineAdultRate").val() || 0) || 0;
      const childRate = parseFloat(itin.child_per_person || 0) || 0;
      const infantRate = parseFloat(itin.infant_per_person || 0) || 0;
      let totalPrice = parseFloat($("#itinAiInlineTotalPrice").val() || 0) || 0;

      if (recalculateFrom === "total") {
        const rem = Math.max(0, totalPrice - childRate * children - infantRate * infants);
        adultRate = Math.round(rem / adults);
        $("#itinAiInlineAdultRate").val(adultRate);
      } else {
        totalPrice = Math.round(adultRate * adults + childRate * children + infantRate * infants);
        $("#itinAiInlineTotalPrice").val(totalPrice);
      }

      itin.adult_per_person = adultRate;
      itin.total_price = totalPrice;

      if (Array.isArray(itin.days)) {
        $("#itinAiPreviewContent .v3-itin-ai-day-card").each(function () {
          const $card = $(this);
          const idx = parseInt($card.data("day-idx"), 10);
          const d = itin.days[idx];
          if (!d) return;

          d.day = $card.find(".v3-itin-ai-day-title-input").val() || d.day;
          d.overview = $card.find(".v3-itin-ai-day-desc-input").val() || "";
          d.transfer_notes = $card.find(".v3-itin-ai-day-transfer-input").val() || "";
          d.vehicle = $card.find(".v3-itin-ai-day-veh-sel").val() || d.vehicle;

          $card.find(".v3-itin-ai-day-title-text").text(d.day);
          $card.find(".v3-itin-ai-day-summary").text(d.overview);
          $card.find(".v3-day-pill-veh-txt").text(d.vehicle);

          const $hotelSel = $card.find(".v3-itin-ai-day-hotel-sel");
          if ($hotelSel.length) {
            const hVal = $hotelSel.val();
            if (hVal === "no_hotel") {
              d.show_hotel = 0;
              d.hotel_id = 0;
              d.hotel_title = "";
              d.hotel = "";
              d.hotel_source = "none";
            } else if (hVal === "custom") {
              d.show_hotel = 1;
              d.hotel_id = 0;
              d.hotel_title = ($card.find(".v3-itin-ai-day-hotel-custom").val() || "").trim();
              d.hotel = d.hotel_title;
              d.hotel_source = "default";
            } else if (parseInt(hVal, 10) > 0) {
              d.show_hotel = 1;
              d.hotel_id = parseInt(hVal, 10);
              const hotels = (self.siteContext && self.siteContext.hotels) || [];
              const matched = hotels.find(function (item) { return parseInt(item.id, 10) === d.hotel_id; });
              if (matched) {
                d.hotel_title = matched.title;
                d.hotel = matched.title;
                d.hotel_stars = matched.type || d.hotel_stars;
                d.hotel_thumbnail = matched.thumbnail || FALLBACK_HOTEL_IMG;
                d.hotel_source = "site";
              }
            }
            d.room_type = $card.find(".v3-itin-ai-day-room-sel").val() || d.room_type;
            d.meal_plan = $card.find(".v3-itin-ai-day-meal-sel").val() || d.meal_plan;

            $card.find(".v3-day-pill-hotel-txt").text(`${d.hotel_title || "No Stay"} • ${d.room_type || "Deluxe"} • ${d.meal_plan || "CP"}`);
            $card.find(".v3-itin-ai-meta-thumb").attr("src", d.hotel_thumbnail || FALLBACK_HOTEL_IMG);
          }
        });
      }

      self.applyItineraryToForm(itin);
    },

    openPhotoPicker: function (targetType, dayIndex) {
      const self = this;
      const itin = self.lastGeneratedItinerary;
      if (!itin) return;

      self.photoPickerTarget = { type: targetType, dayIndex: dayIndex };
      let seedQuery = !self.isGenericLabel(itin.destination_city) ? itin.destination_city : "";
      if (targetType === "day" && Array.isArray(itin.days) && itin.days[dayIndex]) {
        const d = itin.days[dayIndex];
        const cleanCity = !self.isGenericLabel(d.city) ? d.city : seedQuery;
        seedQuery = (cleanCity || "").trim();
        $("#itinAiPhotoPickerTitle").text(`Swap Photo — Day ${dayIndex + 1} (${seedQuery || "Sightseeing"})`);
      } else {
        $("#itinAiPhotoPickerTitle").text(`Choose Cover Photo (${seedQuery || "Destination"})`);
      }

      $("#itinAiPhotoSearchInput").val(seedQuery);
      $("#itinAiPhotoPickerModal").removeClass("v3-hidden");
      self.loadPhotoPickerResults(seedQuery);
    },

    loadPhotoPickerResults: function (query) {
      const self = this;
      const $body = $("#itinAiPhotoPickerBody");
      $body.html('<div class="v3-itin-ai-status-line"><i class="fi fi-rr-spinner fi-spin"></i> Loading photos...</div>');

      $.ajax({
        url: "/api/v3/itinerary/ai-chat/",
        type: "GET",
        data: { action: "images", query: query || "", page: 1 },
        dataType: "json",
        success: function (res) {
          const data = (res && res.data) || {};
          const siteImgs = Array.isArray(data.site_images) ? data.site_images : [];
          const stockImgs = Array.isArray(data.stock_images) ? data.stock_images : [];
          let html = "";

          if (siteImgs.length > 0) {
            html += '<div><div class="v3-itin-ai-photo-section-title">Current Site Photos</div><div class="v3-itin-ai-photo-grid">';
            siteImgs.forEach(function (img) {
              html += `
                <button type="button" class="v3-itin-ai-photo-item" data-pick-url="${self.escapeHtml(img.url)}" data-pick-src="site">
                  <img src="${self.escapeHtml(img.thumb || img.url)}" alt="${self.escapeHtml(img.label || "")}">
                  <span class="v3-itin-ai-photo-caption">${self.escapeHtml(img.label || "Site Photo")}</span>
                </button>
              `;
            });
            html += "</div></div>";
          }

          if (stockImgs.length > 0) {
            html += '<div><div class="v3-itin-ai-photo-section-title">Destination Photos (Pexels)</div><div class="v3-itin-ai-photo-grid">';
            stockImgs.forEach(function (img) {
              html += `
                <button type="button" class="v3-itin-ai-photo-item" data-pick-url="${self.escapeHtml(img.url)}" data-pick-src="pexels">
                  <img src="${self.escapeHtml(img.thumb || img.url)}" alt="${self.escapeHtml(img.alt || "")}">
                  <span class="v3-itin-ai-photo-caption">${self.escapeHtml(img.alt || img.photographer || "Travel Photo")}</span>
                </button>
              `;
            });
            html += "</div></div>";
          }

          if (!html) {
            html = '<p class="v3-itin-ai-welcome-sub">No matching photos found. Try searching another city or landmark.</p>';
          }
          $body.html(html);
        },
        error: function () {
          $body.html('<p class="v3-itin-ai-welcome-sub">Unable to load photos right now.</p>');
        },
      });
    },

    applyItineraryToForm: function (itin) {
      const lv = this.leadView;
      if (!lv || !itin) return;

      const adults = Math.max(1, parseInt(itin.adults || 2, 10));
      const children = Math.max(0, parseInt(itin.children || 0, 10));
      const infants = Math.max(0, parseInt(itin.infants || 0, 10));
      const adultRate = parseFloat(itin.adult_per_person || 0) || 0;
      const childRate = parseFloat(itin.child_per_person || 0) || 0;
      const infantRate = parseFloat(itin.infant_per_person || 0) || 0;
      const totalPrice =
        parseFloat(itin.total_price || 0) ||
        Math.round(adultRate * adults + childRate * children + infantRate * infants);

      $("#itineraryCustomTitle").val(itin.title || "Custom Tour Itinerary");

      if (itin.travel_date) {
        $("#itineraryCustomTravelDate").val(itin.travel_date);
        if (typeof lv.initSingleDatePickers === "function") lv.initSingleDatePickers();
      }
      if (typeof lv.setupItineraryCitySelect === "function") {
        lv.setupItineraryCitySelect(itin.destination_city || "");
      }
      if (typeof lv.setupPickupDropSelects === "function") {
        lv.setupPickupDropSelects(itin.pickup_location || "", itin.drop_location || "");
      }

      const theme = (itin.travel_theme || "standard").toLowerCase().trim();
      if ($("#itineraryCustomTheme option[value='" + theme + "']").length > 0) {
        $("#itineraryCustomTheme").val(theme);
      } else {
        $("#itineraryCustomTheme").val("standard");
      }
      if ($("#itineraryCustomTheme").hasClass("select2-hidden-accessible")) {
        $("#itineraryCustomTheme").trigger("change.select2");
      }

      $("#itineraryCustomAdultCount").val(adults);
      $("#itineraryCustomChildCount").val(children);
      $("#itineraryCustomInfantCount").val(infants);
      $("#itineraryCustomAdultPrice").val(adultRate);
      $("#itineraryCustomChildPrice").val(childRate);
      $("#itineraryCustomInfantPrice").val(infantRate);
      $("#itineraryCustomTotalPrice").val(totalPrice);

      const travelerParts = [`${adults} Adults`];
      if (children > 0) travelerParts.push(`${children} Children`);
      if (infants > 0) travelerParts.push(`${infants} Infants`);
      $("#itinTravelerCountBadge").text(travelerParts.join(", "));

      $("#itineraryCustomOverview").val(itin.overview || "");
      const rawInc = Array.isArray(itin.inclusions) ? itin.inclusions.join("\n") : (itin.inclusions || "");
      const rawExc = Array.isArray(itin.exclusions) ? itin.exclusions.join("\n") : (itin.exclusions || "");
      $("#itineraryCustomInclusions").val(
        typeof lv.cleanBulletListLines === "function" ? lv.cleanBulletListLines(rawInc) : rawInc
      );
      $("#itineraryCustomExclusions").val(
        typeof lv.cleanBulletListLines === "function" ? lv.cleanBulletListLines(rawExc) : rawExc
      );

      const days = Array.isArray(itin.days) ? itin.days : [];
      const firstVehicle = days.length > 0 && days[0].vehicle ? days[0].vehicle : "";
      const chosenTemplate = itin.template || $("#itinAiPreviewTemplate").val() || "mit";

      lv.selectedPackage = Object.assign({}, lv.selectedPackage || {}, {
        tour_package_id: parseInt(itin.matched_package_id || 0, 10) || 0,
        tour_package_title: itin.title || "Custom Tour Itinerary",
        tour_package_template: chosenTemplate,
        tour_package_city: itin.destination_city || "",
        destination: itin.destination_city || "",
        tour_package_image: itin.cover_image || "",
        cover_image: itin.cover_image || "",
        outstation_vehicle: firstVehicle,
        localsightseen_vehicle: firstVehicle,
      });
      lv.selectedPackageTemplate = chosenTemplate;

      const mappedDays = days.map(function (d) {
        const showHotel = d.show_hotel === 0 || d.show_hotel === false ? 0 : 1;
        const dayImg = d.image || d.day_image || d.feature_image || "";
        return {
          day: d.day || "",
          city: d.city || "",
          stay: d.city || "",
          stay_city: d.city || "",
          overview: d.overview || "",
          hotel_id: parseInt(d.hotel_id || 0, 10) || 0,
          hotel_title: d.hotel_title || d.hotel || "",
          hotel: d.hotel_title || d.hotel || "",
          hotel_stars: d.hotel_stars || "3_star_hotel",
          room_type: d.room_type || "Deluxe Room",
          meal_plan: d.meal_plan || "CP",
          vehicle: d.vehicle || firstVehicle || "Private Sedan (Dzire / Etios)",
          transfer_notes: d.transfer_notes || "",
          show_hotel: showHotel,
          is_hotel_hidden: showHotel ? 0 : 1,
          hide_hotel: showHotel ? 0 : 1,
          image: dayImg,
          day_image: dayImg,
          feature_image: dayImg,
        };
      });

      if (typeof lv.renderItineraryDays === "function") {
        lv.renderItineraryDays(mappedDays);
      }
      setTimeout(function () {
        if (typeof lv.markItineraryModified === "function") {
          lv.markItineraryModified(true);
        }
      }, 320);

      $("#itinAiSyncStatus")
        .addClass("is-synced")
        .html('<i class="fi fi-rr-check-circle"></i> <span>Synced to Form</span>');
    },

    submitPrompt: async function (overridePrompt, overrideDestHint) {
      const self = this;
      if (self.isStreaming) return;

      const inputEl = document.getElementById("itinAiPromptInput");
      const prompt = typeof overridePrompt === "string" && overridePrompt.trim() !== ""
        ? overridePrompt.trim()
        : (inputEl ? inputEl.value.trim() : "");
      if (!prompt) {
        if (self.leadView && typeof self.leadView.notify === "function") {
          self.leadView.notify("Please write a prompt or press Tab to insert lead details first.", "warning");
        }
        if (inputEl) inputEl.focus();
        return;
      }

      self.lastSubmittedPrompt = prompt;
      $("#itinAiWelcomeCard").addClass("v3-hidden");
      self.appendUserMessage(prompt);
      if (inputEl && typeof overridePrompt !== "string") {
        inputEl.value = "";
        self.updateGhostSuggestion();
        self.analyzePromptAndSuggest();
      }

      const $assistantMsg = self.createAssistantMessageSlot();
      const $statusLine = $assistantMsg.find(".v3-itin-ai-status-line");
      const $statusText = $assistantMsg.find(".v3-status-text");
      const $prose = $assistantMsg.find(".v3-itin-ai-prose");
      const $resultSlot = $assistantMsg.find(".v3-itin-ai-result-slot");

      self.isStreaming = true;
      self.abortController = typeof AbortController !== "undefined" ? new AbortController() : null;
      $("#btnAiStopStream").removeClass("v3-hidden");
      $("#btnAiSendPrompt").prop("disabled", true).html('<i class="fi fi-rr-spinner fi-spin"></i> Generating...');

      const lv = self.leadView || {};
      const rawLeadId = (lv.leadData && lv.leadData.id) || lv.leadId || "";
      const rawDestHint = (overrideDestHint || $("#itineraryDestinationInput").val() || $("#itineraryCustomCity").val() || "").trim();
      const destHint = !self.isGenericLabel(rawDestHint) ? rawDestHint : "";
      const themeHint = ($("#itineraryTravelStyle").val() || $("#itineraryCustomTheme").val() || "").trim();

      let streamedText = "";
      let completedPayload = null;

      try {
        const response = await fetch("/api/v3/itinerary/ai-chat/", {
          method: "POST",
          headers: { "Content-Type": "application/json", Accept: "text/event-stream" },
          body: JSON.stringify({
            prompt: prompt,
            lead_id: rawLeadId,
            destination_hint: destHint,
            theme_hint: themeHint,
            messages: self.conversationHistory,
            current_itinerary: self.lastGeneratedItinerary,
            stream: true,
          }),
          signal: self.abortController ? self.abortController.signal : undefined,
        });

        if (!response.ok) {
          const errRaw = await response.text().catch(function () { return ""; });
          let errMsg = "Server returned status " + response.status;
          try {
            const errJson = JSON.parse(errRaw);
            if (errJson && (errJson.message || errJson.msg)) errMsg = errJson.message || errJson.msg;
          } catch (ignore) {}
          throw new Error(errMsg);
        }

        const contentType = (response.headers.get("content-type") || "").toLowerCase();
        if (contentType.includes("application/json") || !response.body) {
          const rawText = await response.text();
          let jsonRes = null;
          try {
            jsonRes = JSON.parse(rawText);
          } catch (parseErr) {
            throw new Error("Aleya AI could not parse the server response.");
          }
          if (jsonRes && jsonRes.status === "success") {
            streamedText = jsonRes.assistant_markdown || "";
            completedPayload = jsonRes;
            $prose.html(self.renderSafeMarkdown(streamedText));
          } else {
            throw new Error((jsonRes && (jsonRes.message || jsonRes.msg)) || "Failed to generate itinerary.");
          }
        } else {
          const reader = response.body.getReader();
          const decoder = new TextDecoder("utf-8");
          let sseBuffer = "";

          const processSseFrame = function (frame) {
            const lines = frame.split(/\r?\n/);
            let eventName = "message";
            const dataLines = [];
            lines.forEach(function (l) {
              if (l.startsWith("event:")) eventName = l.slice(6).trim();
              else if (l.startsWith("data:")) dataLines.push(l.slice(5).trim());
            });
            if (dataLines.length === 0) return;
            let parsed = null;
            try {
              parsed = JSON.parse(dataLines.join("\n"));
            } catch (e) {
              return;
            }
            if (eventName === "status" && parsed && parsed.message) {
              $statusText.text(parsed.message);
            } else if (eventName === "delta" && parsed && typeof parsed.text === "string") {
              streamedText += parsed.text;
              $prose.html(self.renderSafeMarkdown(streamedText) + '<span class="v3-itin-ai-cursor"></span>');
              self.scrollThreadToBottom();
            } else if (eventName === "error" && parsed && parsed.message) {
              throw new Error(parsed.message);
            } else if (eventName === "complete" && parsed) {
              completedPayload = parsed;
            }
          };

          while (true) {
            const { value, done } = await reader.read();
            if (done) break;
            sseBuffer += decoder.decode(value, { stream: true });
            const parts = sseBuffer.split(/\r?\n\r?\n/);
            sseBuffer = parts.pop() || "";
            parts.forEach(processSseFrame);
          }
          if (sseBuffer.trim()) processSseFrame(sseBuffer);
        }

        if (completedPayload && completedPayload.itinerary) {
          const finalMarkdown = completedPayload.assistant_markdown || streamedText;
          $prose.html(self.renderSafeMarkdown(finalMarkdown));
          const modelLabel = completedPayload.used_ai ? "Aleya AI" : "Smart Engine";
          $statusLine.addClass("is-done").html('<i class="fi fi-rr-check-circle"></i> <span class="v3-status-text">' + modelLabel + "</span>");

          self.lastGeneratedItinerary = completedPayload.itinerary;
          self.conversationHistory.push({ role: "user", content: prompt });
          self.conversationHistory.push({ role: "assistant", content: finalMarkdown });

          self.renderResultSummaryCard($resultSlot, completedPayload);
          self.renderVisualPreview(completedPayload.itinerary);
          self.applyItineraryToForm(completedPayload.itinerary);
          $("#itinAiLiveSuggestions").addClass("v3-hidden");
          $("#itinAiFollowupsBar").removeClass("v3-hidden");
          $("#itinAiSrStatus").text("Itinerary generated and synced.");
        } else {
          $prose.html(self.renderSafeMarkdown(streamedText || "Unable to structure itinerary. Please refine your prompt."));
          $statusLine.html('<i class="fi fi-rr-info"></i> <span class="v3-status-text">Done</span>');
        }
      } catch (err) {
        if (err && err.name === "AbortError") {
          $prose.html(self.renderSafeMarkdown(streamedText || "*Generation stopped.*"));
          $statusLine.html('<i class="fi fi-rr-stop"></i> <span class="v3-status-text">Stopped</span>');
        } else {
          const safeErr = self.escapeHtml((err && err.message) || "Failed to connect to Aleya AI.");
          $prose.html(
            '<div class="v3-itin-ai-error-box">' +
              '<span><i class="fi fi-rr-exclamation"></i> ' + safeErr + "</span>" +
              '<button type="button" class="btn-v3-action btn-outline btn-xs v3-btn-ai-retry"><i class="fi fi-rr-rotate-right"></i> Retry</button>' +
            "</div>"
          );
          $statusLine.addClass("is-error").html('<i class="fi fi-rr-cross-circle"></i> <span class="v3-status-text">Error</span>');
        }
      } finally {
        self.stopStreaming();
        self.scrollThreadToBottom();
      }
    },

    bindEvents: function () {
      const self = this;

      $(document).on("click", ".v3-itin-mode-tab", function (e) {
        e.preventDefault();
        self.setMode($(this).data("builder-mode"));
      });

      $(document).on("keydown", ".v3-itin-mode-tab", function (e) {
        if (e.key === "ArrowLeft" || e.key === "ArrowRight") {
          e.preventDefault();
          const $tabs = $(".v3-itin-mode-tab");
          const idx = $tabs.index(this);
          const nextIdx = e.key === "ArrowRight" ? (idx + 1) % $tabs.length : (idx - 1 + $tabs.length) % $tabs.length;
          const $next = $tabs.eq(nextIdx);
          $next.focus();
          self.setMode($next.data("builder-mode"));
        }
      });

      $(document).on("click", "#btnAiChatReset", function (e) {
        e.preventDefault();
        self.resetConversation(false);
        const el = document.getElementById("itinAiPromptInput");
        if (el) el.focus();
      });

      $(document).on("click", "#btnAiStopStream", function (e) {
        e.preventDefault();
        self.stopStreaming();
      });

      $(document).on("input focus", "#itinAiPromptInput", function () {
        self.updateGhostSuggestion();
        clearTimeout(self._suggestTimer);
        self._suggestTimer = setTimeout(function () {
          self.analyzePromptAndSuggest();
        }, 120);
      });

      $(document).on("scroll", "#itinAiPromptInput", function () {
        const ghostEl = document.getElementById("itinAiPromptGhost");
        if (ghostEl) ghostEl.scrollTop = this.scrollTop;
      });

      $(document).on("compositionend", "#itinAiPromptInput", function (e) {
        self._lastCompositionEndAt = e.timeStamp || Date.now();
      });

      $(document).on("keydown", "#itinAiPromptInput", function (e) {
        if (e.key === "Tab" && !e.shiftKey && !e.ctrlKey && !e.metaKey && !e.altKey) {
          const match = self.getActiveGhostSuffix();
          if (match) {
            e.preventDefault();
            self.acceptGhostSuggestion();
          }
          return;
        }
        if (e.key === "Enter" && !e.shiftKey) {
          e.preventDefault();
          if (e.isComposing || e.keyCode === 229) return;
          if (self._lastCompositionEndAt && Math.abs((e.timeStamp || 0) - self._lastCompositionEndAt) < 50) return;
          const formEl = document.getElementById("itinAiPromptForm");
          if (formEl && typeof formEl.requestSubmit === "function") {
            formEl.requestSubmit();
          } else {
            self.submitPrompt();
          }
        }
      });

      $(document).on("click", "#btnInsertLeadPromptChip", function (e) {
        e.preventDefault();
        self.acceptGhostSuggestion();
      });

      $(document).on("click", ".v3-itin-ai-starter-chip", function (e) {
        e.preventDefault();
        self.acceptGhostSuggestion($(this).data("addon") || "");
      });

      $(document).on("click", ".v3-itin-ai-suggest-chip", function (e) {
        e.preventDefault();
        const addon = $(this).data("suggest-addon") || "";
        if (addon) self.acceptGhostSuggestion(String(addon));
      });

      $(document).on("click", ".v3-itin-ai-pkg-seed", function (e) {
        e.preventDefault();
        const pkgTitle = $(this).data("pkg-title") || "";
        const pkgCity = $(this).data("pkg-city") || "";
        const nights = parseInt($(this).data("pkg-nights") || 3, 10);
        const destPart = !self.isGenericLabel(pkgCity) ? pkgCity : "";
        const seedPrompt = `Create a ${nights} Nights ${nights + 1} Days ${destPart} itinerary modeled on "${pkgTitle}"`.replace(/\s+/g, " ");
        self.submitPrompt(seedPrompt, destPart);
      });

      $(document).on("click", ".v3-itin-ai-followup-chip", function (e) {
        e.preventDefault();
        const followupPrompt = $(this).data("followup") || "";
        if (followupPrompt) self.submitPrompt(String(followupPrompt));
      });

      $(document).on("click", ".v3-btn-ai-retry", function (e) {
        e.preventDefault();
        if (self.lastSubmittedPrompt) self.submitPrompt(self.lastSubmittedPrompt);
      });

      $(document).on("submit", "#itinAiPromptForm", function (e) {
        e.preventDefault();
        self.submitPrompt();
      });

      // Expand/collapse day inline edit drawer
      $(document).on("click", ".v3-btn-ai-toggle-edit", function (e) {
        e.preventDefault();
        const $card = $(this).closest(".v3-itin-ai-day-card");
        const $drawer = $card.find(".v3-itin-ai-day-drawer");
        const $editBtn = $card.find(".v3-itin-ai-day-edit-btn");
        const willOpen = $drawer.hasClass("v3-hidden");
        $drawer.toggleClass("v3-hidden", !willOpen);
        $editBtn.toggleClass("is-open", willOpen);
      });

      $(document).on("change", "#itinAiPreviewTemplate", function () {
        if (self.lastGeneratedItinerary) {
          self.syncInlineEditsToStateAndForm();
        }
      });

      $(document).on("input change", "#itinAiInlineAdultRate", function () {
        self.syncInlineEditsToStateAndForm("rate");
      });

      $(document).on("input change", "#itinAiInlineTotalPrice", function () {
        self.syncInlineEditsToStateAndForm("total");
      });

      $(document).on(
        "change",
        "#itinAiInlineTitle, #itinAiInlineTravelDate, .v3-itin-ai-day-title-input, .v3-itin-ai-day-desc-input, .v3-itin-ai-day-transfer-input, .v3-itin-ai-day-room-sel, .v3-itin-ai-day-meal-sel, .v3-itin-ai-day-veh-sel, .v3-itin-ai-day-hotel-custom",
        function () {
          self.syncInlineEditsToStateAndForm();
        }
      );

      $(document).on("change", ".v3-itin-ai-day-hotel-sel", function () {
        const $sel = $(this);
        const $card = $sel.closest(".v3-itin-ai-day-card");
        const val = $sel.val();
        const $customInput = $card.find(".v3-itin-ai-day-hotel-custom");
        const $roomSel = $card.find(".v3-itin-ai-day-room-sel");
        const $badge = $card.find(".v3-itin-ai-drawer-field").first().find(".v3-itin-ai-source-badge");
        const $dot = $card.find(".v3-itin-ai-meta-pill").first().find(".v3-itin-ai-dot");

        if (val === "custom") {
          $customInput.removeClass("v3-hidden").focus();
          $badge.removeClass("is-site").addClass("is-default").text("Default");
          $dot.removeClass("is-site").addClass("is-default");
          $roomSel.html(self.buildInlineRoomOptions(0, $roomSel.val()));
        } else if (val === "no_hotel") {
          $customInput.addClass("v3-hidden");
        } else {
          $customInput.addClass("v3-hidden");
          const hotels = (self.siteContext && self.siteContext.hotels) || [];
          const h = hotels.find(function (item) { return String(item.id) === String(val); });
          if (h) {
            $badge.removeClass("is-default").addClass("is-site").text("Site");
            $dot.removeClass("is-default").addClass("is-site");
            $roomSel.html(self.buildInlineRoomOptions(h.id, ""));
          }
        }
        self.syncInlineEditsToStateAndForm();
      });

      // Photo swap modal events
      $(document).on("click", ".v3-btn-ai-swap-photo", function (e) {
        e.preventDefault();
        const targetType = $(this).data("photo-target") || "cover";
        const dayIdx = parseInt($(this).data("day-idx"), 10);
        self.openPhotoPicker(targetType, isNaN(dayIdx) ? 0 : dayIdx);
      });

      $(document).on("click", "#btnCloseAiPhotoPicker", function (e) {
        e.preventDefault();
        $("#itinAiPhotoPickerModal").addClass("v3-hidden");
      });

      $(document).on("click", "#itinAiPhotoPickerModal", function (e) {
        if (e.target === this) {
          $("#itinAiPhotoPickerModal").addClass("v3-hidden");
        }
      });

      $(document).on("click", "#btnAiPhotoSearchGo", function (e) {
        e.preventDefault();
        self.loadPhotoPickerResults($("#itinAiPhotoSearchInput").val());
      });

      $(document).on("keydown", "#itinAiPhotoSearchInput", function (e) {
        if (e.key === "Enter") {
          e.preventDefault();
          self.loadPhotoPickerResults($(this).val());
        }
      });

      $(document).on("click", ".v3-itin-ai-photo-item", function (e) {
        e.preventDefault();
        const pickedUrl = $(this).data("pick-url");
        const pickedSrc = $(this).data("pick-src") || "pexels";
        const itin = self.lastGeneratedItinerary;
        const target = self.photoPickerTarget;
        if (!pickedUrl || !itin || !target) return;

        if (target.type === "cover") {
          itin.cover_image = pickedUrl;
          itin.cover_image_source = pickedSrc;
        } else if (target.type === "day" && Array.isArray(itin.days) && itin.days[target.dayIndex]) {
          itin.days[target.dayIndex].image = pickedUrl;
          itin.days[target.dayIndex].day_image = pickedUrl;
          itin.days[target.dayIndex].feature_image = pickedUrl;
          itin.days[target.dayIndex].image_source = pickedSrc;
        }

        $("#itinAiPhotoPickerModal").addClass("v3-hidden");
        self.renderVisualPreview(itin);
        self.applyItineraryToForm(itin);
      });
    },
  };

  window.V3ItineraryAiBuilder = V3ItineraryAiBuilder;
})(window, jQuery);
