(function (window, $) {
  "use strict";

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

        if (/^###\s+/.test(line)) {
          if (inList) {
            htmlParts.push("</ul>");
            inList = false;
          }
          htmlParts.push("<h3>" + formatInline(line.replace(/^###\s+/, "")) + "</h3>");
          return;
        }
        if (/^####\s+/.test(line) || /^##\s+/.test(line)) {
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

      if (inList) {
        htmlParts.push("</ul>");
      }

      return htmlParts.join("");
    },

    cleanRequirementsText: function (rawReq) {
      if (!rawReq) return "";
      const str = String(rawReq).trim();
      if (!str || str === "{}" || str === "[]") return "";
      const ignoredKeys = new Set([
        "gad_source", "gad_campaignid", "campaignid", "gclid", "fbclid",
        "ad_id", "adset_id", "form_id", "page_id", "leadgen_id"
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
                  const label = k.replace(/[_-]+/g, " ").trim();
                  items.push(label + ": " + valClean);
                }
              }
            });
            return items.slice(0, 4).join(", ");
          }
        } catch (e) {
          return "";
        }
      }
      return str.replace(/\s+/g, " ").slice(0, 140);
    },

    buildLeadPromptSuggestion: function () {
      const lv = this.leadView || {};
      const lead = lv.leadData || (this.siteContext && this.siteContext.lead) || {};
      const td = lead.travel_details || {};

      const isGeneric = function (val) {
        if (!val || typeof val !== "string") return true;
        const s = val.trim().toLowerCase();
        return (
          !s ||
          s === "-" ||
          s === "tour package enquiry" ||
          s === "tour package inquiry" ||
          s === "tour inquiry" ||
          s === "tour enquiry" ||
          s === "general enquiry" ||
          s === "general inquiry" ||
          s === "website inquiry" ||
          s === "website enquiry" ||
          s === "whatsapp inquiry" ||
          s === "whatsapp web inquiry"
        );
      };

      let dest = ($("#itineraryDestinationInput").val() || "").trim();
      if (!dest && td.destination && !isGeneric(td.destination)) {
        dest = td.destination.trim();
      }
      if (!dest && lead.subject && !isGeneric(lead.subject)) {
        dest = lead.subject.trim();
      }
      if (!dest && this.siteContext && this.siteContext.lead && this.siteContext.lead.destination) {
        dest = this.siteContext.lead.destination.trim();
      }
      if (!dest) {
        dest = "custom destination";
      }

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

      const pickup = (td.pickup_location || td.current_location || lead.pickup || "").trim();
      const drop = (td.drop_location || lead.drop || "").trim();
      const reqNotes = this.cleanRequirementsText(td.requirements || lead.requirements || "");

      const durText = durDays > 1 ? `${durDays - 1} Nights / ${durDays} Days ` : "";
      const styleText = styleVal ? `${styleVal} ` : "";

      const paxParts = [`${adults} Adult${adults > 1 ? "s" : ""}`];
      if (children > 0) paxParts.push(`${children} Child${children > 1 ? "ren" : ""}`);
      if (infants > 0) paxParts.push(`${infants} Infant${infants > 1 ? "s" : ""}`);

      let prompt = `Create a ${durText}${styleText}${dest} tour itinerary`;
      if (leadName && !/^lead\s*#/i.test(leadName)) {
        prompt += ` for ${leadName}`;
      }
      prompt += ` (${paxParts.join(", ")})`;
      if (travelDate) {
        prompt += ` starting ${travelDate}`;
      }
      if (pickup && drop && pickup.toLowerCase() !== drop.toLowerCase()) {
        prompt += `, pickup from ${pickup} and drop at ${drop}`;
      } else if (pickup) {
        prompt += `, pickup from ${pickup}`;
      } else if (drop && drop.toLowerCase() !== dest.toLowerCase()) {
        prompt += `, drop at ${drop}`;
      }
      if (reqNotes) {
        prompt += ` with preferences: ${reqNotes}`;
      }

      this.leadDefaultSuggestion = prompt;
      return prompt;
    },

    updateContextPills: function () {
      const lv = this.leadView || {};
      const lead = lv.leadData || {};
      const td = lead.travel_details || {};

      const parts = [];
      if (lead.id) parts.push(`Lead #${lead.id}`);
      if (lead.name) parts.push(lead.name);
      const dest = ($("#itineraryDestinationInput").val() || td.destination || lead.subject || "").trim();
      if (dest) parts.push(dest);
      const travelDate = ($("#itineraryCustomTravelDate").val() || td.date_of_travel || "").trim();
      if (travelDate) parts.push(travelDate);
      const adults = parseInt(td.adults || 2, 10) || 2;
      parts.push(`${adults} Adult${adults > 1 ? "s" : ""}`);

      $("#itinAiLeadContextPill span").text(parts.join(" • ") || "Lead Context Attached");

      if (this.siteContext) {
        const sc = this.siteContext;
        const c = sc.counts || {};
        const siteLabel = `${sc.site_name || "Current Site"}: ${c.hotels || 0} Hotels • ${c.vehicles || 0} Fleet • ${c.packages || 0} Packages (${sc.currency_symbol || "₹"})`;
        $("#itinAiSiteContextPill span").text(siteLabel);
      }
    },

    loadSiteContext: function () {
      const self = this;
      const lv = self.leadView || {};
      const rawLeadId = (lv.leadData && lv.leadData.id) || lv.leadId || "";
      const destHint = ($("#itineraryDestinationInput").val() || "").trim();

      $("#itinAiSiteContextPill span").text("Loading current site inventory...");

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
            self.updateContextPills();
            self.buildLeadPromptSuggestion();
            self.updateGhostSuggestion();
          }
        },
        error: function () {
          $("#itinAiSiteContextPill span").text("Current Site Data Active");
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

      if (targetMode === "ai") {
        $aiTab.attr("aria-selected", "true");
        $formTab.attr("aria-selected", "false");
        if (aiPanel) aiPanel.hidden = false;
        if (formPanel) formPanel.hidden = true;
        this.updateGhostSuggestion();
        setTimeout(function () {
          const el = document.getElementById("itinAiPromptInput");
          if (el) el.focus();
        }, 60);
      } else {
        $aiTab.attr("aria-selected", "false");
        $formTab.attr("aria-selected", "true");
        if (aiPanel) aiPanel.hidden = true;
        if (formPanel) formPanel.hidden = false;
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
        return {
          typed: val,
          suffix: suggestion.slice(val.length),
          full: suggestion,
        };
      }

      return null;
    },

    updateGhostSuggestion: function () {
      const ghostEl = document.getElementById("itinAiPromptGhost");
      const inputEl = document.getElementById("itinAiPromptInput");
      const $tabHint = $("#itinAiTabHint");
      const $leadHint = $("#itinAiLeadHintLabel");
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
        $tabHint.removeClass("v3-hidden");
        $leadHint.html('<i class="fi fi-rr-bulb"></i> Lead prompt suggestion active — press <strong>Tab</strong> to insert');
      } else {
        ghostEl.innerHTML = "";
        $tabHint.addClass("v3-hidden");
        $leadHint.html('<i class="fi fi-rr-sparkles"></i> Custom prompt mode — click "Tab: Insert Lead Details" anytime');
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
      $("#itinAiSrStatus").text("Lead details prompt inserted. Continue typing or press Enter to generate.");
      return true;
    },

    autoResizeTextarea: function (el) {
      if (!el) return;
      el.style.height = "auto";
      const nextH = Math.min(200, Math.max(76, el.scrollHeight));
      el.style.height = nextH + "px";
      const ghostEl = document.getElementById("itinAiPromptGhost");
      if (ghostEl) {
        ghostEl.style.height = nextH + "px";
      }
    },

    resetConversation: function (keepInput) {
      this.stopStreaming();
      this.conversationHistory = [];
      this.lastGeneratedItinerary = null;
      this.lastSubmittedPrompt = "";
      $("#itinAiMessagesList").empty();
      $("#itinAiWelcomeCard").removeClass("v3-hidden");
      $("#itinAiFollowupsBar").addClass("v3-hidden");
      $("#itinAiSyncStatus")
        .removeClass("is-synced")
        .html('<i class="fi fi-rr-database"></i> <span>Grounded in Current Site Hotels, Fleet &amp; Packages</span>');
      if (!keepInput) {
        $("#itinAiPromptInput").val("");
        this.updateGhostSuggestion();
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
      if (thread) {
        thread.scrollTop = thread.scrollHeight;
      }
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
                <span class="v3-status-text">Connecting to live site context...</span>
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
      const curr = sg.currency_symbol || "₹";
      const daysCount = Array.isArray(itin.days) ? itin.days.length : 0;
      const nightsCount = Math.max(1, daysCount - 1);
      const matchedHotels = Array.isArray(sg.matched_hotels) ? sg.matched_hotels : [];
      const matchedVehicles = Array.isArray(sg.matched_vehicles) ? sg.matched_vehicles : [];

      const hotelTag = matchedHotels.length > 0
        ? `<span class="v3-itin-ai-tag"><i class="fi fi-rr-bed"></i> Site Hotels: ${self.escapeHtml(matchedHotels.slice(0, 2).join(", "))}${matchedHotels.length > 2 ? ` +${matchedHotels.length - 2}` : ""}</span>`
        : `<span class="v3-itin-ai-tag"><i class="fi fi-rr-bed"></i> Custom Stay Plan</span>`;

      const vehicleTag = matchedVehicles.length > 0
        ? `<span class="v3-itin-ai-tag"><i class="fi fi-rr-car"></i> Site Fleet: ${self.escapeHtml(matchedVehicles[0])}</span>`
        : "";

      const modelTag = payload.used_ai
        ? `<span class="v3-itin-ai-tag"><i class="fi fi-rr-sparkles"></i> Aleya AI (${self.escapeHtml(payload.model || "Live")})</span>`
        : `<span class="v3-itin-ai-tag"><i class="fi fi-rr-database"></i> Aleya AI Smart Engine</span>`;

      const totalFormatted = Number(itin.total_price || 0).toLocaleString("en-IN");
      const adultFormatted = Number(itin.adult_per_person || 0).toLocaleString("en-IN");

      const cardHtml = `
        <div class="v3-itin-ai-result-card">
          <div class="v3-itin-ai-result-head">
            <div class="v3-itin-ai-result-title">${self.escapeHtml(itin.title || "Custom Tour Itinerary")}</div>
            <div class="v3-itin-ai-result-price">${self.escapeHtml(curr)}${totalFormatted} Total (${self.escapeHtml(curr)}${adultFormatted}/adult)</div>
          </div>
          <div class="v3-itin-ai-result-tags">
            <span class="v3-itin-ai-tag"><i class="fi fi-rr-calendar"></i> ${nightsCount}N / ${daysCount}D • ${self.escapeHtml(itin.travel_date || "")}</span>
            <span class="v3-itin-ai-tag"><i class="fi fi-rr-users"></i> ${parseInt(itin.adults || 2, 10)} Adults${parseInt(itin.children || 0, 10) > 0 ? `, ${parseInt(itin.children, 10)} Children` : ""}</span>
            ${hotelTag}
            ${vehicleTag}
            ${modelTag}
          </div>
          <div class="v3-itin-ai-result-actions">
            <button type="button" class="btn-v3-action btn-outline btn-sm v3-btn-ai-edit-form">
              <i class="fi fi-rr-settings-sliders"></i> Edit in Default Form
            </button>
            <button type="button" class="btn-v3-action btn-green btn-sm v3-btn-ai-preview-proposal">
              <i class="fi fi-rr-eye"></i> Preview &amp; Send Proposal
            </button>
          </div>
        </div>
      `;
      $slot.html(cardHtml);
      this.scrollThreadToBottom();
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
      const totalPrice = parseFloat(itin.total_price || 0) || Math.round(adultRate * adults + childRate * children + infantRate * infants);

      $("#itineraryCustomTitle").val(itin.title || "Custom Tour Itinerary");

      if (itin.travel_date) {
        $("#itineraryCustomTravelDate").val(itin.travel_date);
        if (typeof lv.initSingleDatePickers === "function") {
          lv.initSingleDatePickers();
        }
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
      $("#itineraryCustomInclusions").val(
        Array.isArray(itin.inclusions) ? itin.inclusions.join("\n") : (itin.inclusions || "")
      );
      $("#itineraryCustomExclusions").val(
        Array.isArray(itin.exclusions) ? itin.exclusions.join("\n") : (itin.exclusions || "")
      );

      const days = Array.isArray(itin.days) ? itin.days : [];
      const firstVehicle = days.length > 0 && days[0].vehicle ? days[0].vehicle : "";

      lv.selectedPackage = Object.assign({}, lv.selectedPackage || {}, {
        tour_package_id: 0,
        tour_package_title: itin.title || "Custom Tour Itinerary",
        tour_package_template: itin.template || "mit",
        tour_package_city: itin.destination_city || "",
        destination: itin.destination_city || "",
        outstation_vehicle: firstVehicle,
        localsightseen_vehicle: firstVehicle,
      });
      lv.selectedPackageTemplate = itin.template || "mit";

      const mappedDays = days.map(function (d) {
        const showHotel = d.show_hotel === 0 || d.show_hotel === false ? 0 : 1;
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
        .html('<i class="fi fi-rr-check-circle"></i> <span>Synced to Form &amp; Ready to Preview</span>');
    },

    submitPrompt: async function (overridePrompt) {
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
      const destHint = ($("#itineraryDestinationInput").val() || $("#itineraryCustomCity").val() || "").trim();
      const themeHint = ($("#itineraryTravelStyle").val() || $("#itineraryCustomTheme").val() || "").trim();

      let streamedText = "";
      let completedPayload = null;

      try {
        const response = await fetch("/api/v3/itinerary/ai-chat/", {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
            Accept: "text/event-stream",
          },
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
            if (errJson && (errJson.message || errJson.msg)) {
              errMsg = errJson.message || errJson.msg;
            }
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
            throw new Error("Aleya AI could not parse the server response. Please try again.");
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
              if (l.startsWith("event:")) {
                eventName = l.slice(6).trim();
              } else if (l.startsWith("data:")) {
                dataLines.push(l.slice(5).trim());
              }
            });
            if (dataLines.length === 0) return;
            const rawData = dataLines.join("\n");
            let parsed = null;
            try {
              parsed = JSON.parse(rawData);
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
          if (sseBuffer.trim()) {
            processSseFrame(sseBuffer);
          }
        }

        if (completedPayload && completedPayload.itinerary) {
          const finalMarkdown = completedPayload.assistant_markdown || streamedText;
          $prose.html(self.renderSafeMarkdown(finalMarkdown));
          const siteName = (completedPayload.site_context && completedPayload.site_context.site_name) || "Site Data";
          const modelLabel = completedPayload.used_ai
            ? `Generated live by Aleya AI (${siteName})`
            : `Generated by Aleya AI Smart Engine (${siteName})`;
          $statusLine.addClass("is-done").html('<i class="fi fi-rr-check-circle"></i> <span class="v3-status-text">' + self.escapeHtml(modelLabel) + "</span>");

          self.lastGeneratedItinerary = completedPayload.itinerary;
          self.conversationHistory.push({ role: "user", content: prompt });
          self.conversationHistory.push({ role: "assistant", content: finalMarkdown });

          self.applyItineraryToForm(completedPayload.itinerary);
          self.renderResultSummaryCard($resultSlot, completedPayload);
          $("#itinAiFollowupsBar").removeClass("v3-hidden");
          $("#itinAiSrStatus").text("Itinerary generated by Aleya AI and synced to builder.");
        } else {
          $prose.html(self.renderSafeMarkdown(streamedText || "Unable to structure itinerary. Please try refining your prompt."));
          $statusLine.html('<i class="fi fi-rr-info"></i> <span class="v3-status-text">Response complete</span>');
        }
      } catch (err) {
        if (err && err.name === "AbortError") {
          $prose.html(self.renderSafeMarkdown(streamedText || "*Generation stopped.*"));
          $statusLine.html('<i class="fi fi-rr-stop"></i> <span class="v3-status-text">Stopped by user</span>');
        } else {
          const safeErr = self.escapeHtml((err && err.message) || "Failed to connect to Aleya AI generator.");
          $prose.html(
            '<div class="v3-itin-ai-error-box">' +
              '<div class="v3-itin-ai-error-msg"><i class="fi fi-rr-exclamation"></i><span>' + safeErr + "</span></div>" +
              '<button type="button" class="btn-v3-action btn-outline btn-xs v3-btn-ai-retry"><i class="fi fi-rr-rotate-right"></i> Retry</button>' +
            "</div>"
          );
          $statusLine.addClass("is-error").html('<i class="fi fi-rr-cross-circle"></i> <span class="v3-status-text">Error generating itinerary</span>');
        }
      } finally {
        self.stopStreaming();
        self.scrollThreadToBottom();
      }
    },

    bindEvents: function () {
      const self = this;

      // Mode Tab Switching
      $(document).on("click", ".v3-itin-mode-tab", function (e) {
        e.preventDefault();
        const mode = $(this).data("builder-mode");
        self.setMode(mode);
      });

      // Keyboard Arrow Navigation between mode tabs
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

      $(document).on("click", "#btnAiSwitchToFormQuick, .v3-btn-ai-edit-form", function (e) {
        e.preventDefault();
        self.setMode("form");
      });

      $(document).on("click", ".v3-btn-ai-preview-proposal", function (e) {
        e.preventDefault();
        $("#btnPreviewItinerary").trigger("click");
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

      // Tab-Autocomplete & Scroll Sync in Prompt Input
      $(document).on("input focus", "#itinAiPromptInput", function () {
        self.updateGhostSuggestion();
      });

      $(document).on("scroll", "#itinAiPromptInput", function () {
        const ghostEl = document.getElementById("itinAiPromptGhost");
        if (ghostEl) {
          ghostEl.scrollTop = this.scrollTop;
        }
      });

      $(document).on("compositionend", "#itinAiPromptInput", function (e) {
        self._lastCompositionEndAt = e.timeStamp || Date.now();
      });

      $(document).on("keydown", "#itinAiPromptInput", function (e) {
        // Tab: Accept ghost suggestion of lead details & continue typing
        if (e.key === "Tab" && !e.shiftKey && !e.ctrlKey && !e.metaKey && !e.altKey) {
          const match = self.getActiveGhostSuffix();
          if (match) {
            e.preventDefault();
            self.acceptGhostSuggestion();
          }
          return;
        }

        // Enter (without Shift): IME-safe submit
        if (e.key === "Enter" && !e.shiftKey) {
          e.preventDefault();
          if (e.isComposing || e.keyCode === 229) {
            return;
          }
          if (self._lastCompositionEndAt && Math.abs((e.timeStamp || 0) - self._lastCompositionEndAt) < 50) {
            return;
          }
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
        const addon = $(this).data("addon") || "";
        self.acceptGhostSuggestion(addon);
      });

      $(document).on("click", ".v3-itin-ai-followup-chip", function (e) {
        e.preventDefault();
        const followupPrompt = $(this).data("followup") || "";
        if (followupPrompt) {
          self.submitPrompt(String(followupPrompt));
        }
      });

      $(document).on("click", ".v3-btn-ai-retry", function (e) {
        e.preventDefault();
        if (self.lastSubmittedPrompt) {
          self.submitPrompt(self.lastSubmittedPrompt);
        }
      });

      $(document).on("submit", "#itinAiPromptForm", function (e) {
        e.preventDefault();
        self.submitPrompt();
      });
    },
  };

  window.V3ItineraryAiBuilder = V3ItineraryAiBuilder;
})(window, jQuery);
