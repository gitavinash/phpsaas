/**
 * V3 Event Management Dashboard & SPA Controller
 * File: app/dashboard/v3/default/desktop/assets/js/events.js
 */

(function ($) {
  "use strict";

  const EventsApp = {
    overviewPeriod: "30d",
    overviewDateRange: "",
    trendChart: null,
    categoryChart: null,

    catalogPage: 1,
    catalogStatus: "all",
    catalogCategoryId: 0,
    catalogSearch: "",
    catalogTimer: null,

    bookingsPage: 1,
    bookingsStatus: "all",
    bookingsEventId: 0,
    bookingsDateRange: "",
    bookingsSearch: "",
    bookingsTimer: null,

    importStep: 1,
    importMaxStep: 1,
    importSourceSiteId: "all",
    importFreshFilter: "all",
    importSearch: "",
    importEventsList: [],
    importParentSites: [],
    importSelectedKeys: {},
    importTimer: null,
    isImporting: false,

    delegatedBound: false,

    init: function () {
      this.bindEventsOnce();

      if ($("#evOverviewApp").length) {
        this.initOverview();
      }
      if ($("#evCatalogApp").length) {
        this.initCatalog();
      }
      if ($("#evEventAddApp").length) {
        this.initStandaloneForm();
      }
      if ($("#evCategoriesApp").length) {
        this.initCategories();
      }
      if ($("#evBookingsApp").length) {
        this.initBookings();
      }
      if ($("#evPaymentsApp").length) {
        this.initPayments();
      }
      if ($("#evImportApp").length) {
        this.initImport();
      }
    },

    esc: function (str) {
      return String(str == null ? "" : str)
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#39;");
    },

    getBrandColor: function () {
      const val = window.getComputedStyle(document.documentElement).getPropertyValue("--brand-700").trim();
      return /^#[0-9a-fA-F]{3,8}$/.test(val) ? val : "#4f46e5";
    },

    hexToRgba: function (hex, alpha) {
      const clean = String(hex || "").replace("#", "").trim();
      let full = clean;
      if (clean.length === 3) {
        full = clean.split("").map(function (ch) { return ch + ch; }).join("");
      }
      if (!/^[0-9a-fA-F]{6}$/.test(full)) {
        return "rgba(79, 70, 229, " + alpha + ")";
      }
      const r = parseInt(full.slice(0, 2), 16);
      const g = parseInt(full.slice(2, 4), 16);
      const b = parseInt(full.slice(4, 6), 16);
      return "rgba(" + r + ", " + g + ", " + b + ", " + alpha + ")";
    },

    notify: function (title, text, icon) {
      if (typeof Swal !== "undefined" && typeof Swal.fire === "function") {
        const opts = {
          title: title,
          text: text,
          confirmButtonColor: this.getBrandColor(),
          timer: icon === "success" ? 2200 : undefined,
        };
        const isV9Plus = Swal.version && parseInt(String(Swal.version).split(".")[0], 10) >= 9;
        opts[isV9Plus ? "icon" : "type"] = icon || "info";
        Swal.fire(opts);
      } else if (typeof swal === "function") {
        swal(title, text, icon || "info");
      } else {
        window.alert(title + ": " + text);
      }
    },

    confirmAction: function (title, text, onConfirm) {
      if (typeof Swal !== "undefined" && typeof Swal.fire === "function") {
        const opts = {
          title: title,
          text: text,
          showCancelButton: true,
          confirmButtonColor: "#e11d48",
          cancelButtonColor: "#64748b",
          confirmButtonText: "Yes, proceed",
        };
        const isV9Plus = Swal.version && parseInt(String(Swal.version).split(".")[0], 10) >= 9;
        opts[isV9Plus ? "icon" : "type"] = "warning";
        Swal.fire(opts).then(function (res) {
          if (res && (res.isConfirmed || res.value) && typeof onConfirm === "function") {
            onConfirm();
          }
        });
      } else if (window.confirm(title + "\n" + text)) {
        if (typeof onConfirm === "function") onConfirm();
      }
    },

    navigateSpa: function (url) {
      const a = document.createElement("a");
      a.href = url;
      document.body.appendChild(a);
      a.click();
      a.remove();
    },

    /* ------------------------------------------------------------
     * 1. EXECUTIVE OVERVIEW (/dashboard/)
     * ------------------------------------------------------------ */
    initOverview: function () {
      const self = this;
      self.initPicker("#evOverviewDateRange", function (formatted) {
        self.overviewDateRange = formatted;
        $("#evOverviewPeriodGroup .ev-preset-btn").removeClass("active");
        self.loadOverview();
      });
      self.loadOverview();
    },

    loadOverview: function () {
      const self = this;
      $.ajax({
        url: "/api/v3/events/overview/",
        method: "GET",
        data: {
          period: self.overviewPeriod,
          daterange: self.overviewDateRange,
        },
        dataType: "json",
        success: function (res) {
          if (!res || res.status !== 200 || !res.data) return;
          const d = res.data;
          const k = d.kpis || {};

          $("#evKpiTotalEvents").text(k.totalEvents ?? 0);
          $("#evKpiDraftEvents").text(k.draftEvents ?? 0);
          $("#evKpiCategories").text(k.activeCategories ?? 0);
          $("#evKpiUpcomingEvents").text(k.upcomingEvents ?? 0);
          $("#evKpiPublishedEvents").text(k.publishedEvents ?? 0);
          $("#evKpiTotalBookings").text(k.totalBookings ?? 0);
          $("#evKpiConfirmedBookings").text(k.confirmedBookings ?? 0);
          $("#evKpiPendingBookings").text(k.pendingBookings ?? 0);
          $("#evKpiAttendees").text(k.totalAttendees ?? 0);
          $("#evKpiAvailSeats").text(k.availableSeats ?? 0);
          $("#evKpiRevenue").text(k.totalRevenueFmt || "₹0");
          $("#evKpiEnquiries").text(k.totalEnquiries ?? 0);

          self.renderOverviewCharts(d.charts || {});
          self.renderUpcomingTable(d.upcoming_events || []);
          self.renderRecentBookingsTable(d.recent_bookings || []);
        },
      });
    },

    renderOverviewCharts: function (charts) {
      const self = this;
      if (typeof Chart === "undefined") return;

      // Trend Chart
      const trendEl = document.getElementById("evTrendChart");
      if (trendEl && charts.trend) {
        if (self.trendChart) {
          self.trendChart.destroy();
        }
        const brandHex = self.getBrandColor();
        self.trendChart = new Chart(trendEl.getContext("2d"), {
          type: "bar",
          data: {
            labels: charts.trend.labels || [],
            datasets: [
              {
                label: "Registrations",
                data: charts.trend.bookings || [],
                backgroundColor: self.hexToRgba(brandHex, 0.78),
                borderRadius: 6,
                yAxisID: "y",
              },
              {
                label: "Revenue (₹)",
                data: charts.trend.revenue || [],
                type: "line",
                borderColor: "#10b981",
                backgroundColor: "rgba(16, 185, 129, 0.12)",
                tension: 0.35,
                fill: true,
                yAxisID: "y1",
              },
            ],
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: "index", intersect: false },
            plugins: { legend: { position: "top" } },
            scales: {
              y: { beginAtZero: true, title: { display: true, text: "Bookings" } },
              y1: {
                beginAtZero: true,
                position: "right",
                grid: { drawOnChartArea: false },
                title: { display: true, text: "Revenue (₹)" },
              },
            },
          },
        });
      }

      // Category Doughnut Chart
      const catEl = document.getElementById("evCategoryChart");
      if (catEl) {
        if (self.categoryChart) {
          self.categoryChart.destroy();
        }
        const cats = charts.categories && charts.categories.length ? charts.categories : [{ title: "No Events Yet", count: 1 }];
        const palette = [self.getBrandColor(), "#2563eb", "#10b981", "#f59e0b", "#ec4899", "#8b5cf6", "#06b6d4", "#64748b"];
        self.categoryChart = new Chart(catEl.getContext("2d"), {
          type: "doughnut",
          data: {
            labels: cats.map(function (c) { return c.title; }),
            datasets: [{
              data: cats.map(function (c) { return c.count; }),
              backgroundColor: cats.map(function (_, i) { return palette[i % palette.length]; }),
              borderWidth: 2,
              borderColor: "#ffffff",
            }],
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: "66%",
            plugins: { legend: { position: "bottom" } },
          },
        });
      }
    },

    renderUpcomingTable: function (items) {
      const self = this;
      const $body = $("#evOverviewUpcomingBody");
      if (!items.length) {
        $body.html('<tr><td colspan="5" class="ev-empty-cell">No upcoming events scheduled yet. <a href="/dashboard/events/add/">Create one</a></td></tr>');
        return;
      }
      let html = "";
      items.forEach(function (ev) {
        const badge = ev.status === 1
          ? (ev.is_upcoming ? '<span class="ev-badge ev-badge-success">Upcoming</span>' : '<span class="ev-badge ev-badge-muted">Past</span>')
          : '<span class="ev-badge ev-badge-warning">Draft</span>';
        const capLabel = ev.total_seats > 0 ? (ev.seats_left + " / " + ev.total_seats) : (ev.seats_left + " open");
        html += "<tr>" +
          "<td><div class=\"ev-cell-event\"><div><a href=\"/dashboard/events/\" class=\"ev-cell-title\">" + self.esc(ev.title) + "</a><span class=\"ev-cell-sub\">" + self.esc(ev.category) + "</span></div></div></td>" +
          "<td><span class=\"ev-cell-title\">" + self.esc(ev.start_date) + "</span><span class=\"ev-cell-sub\">" + self.esc(ev.location) + "</span></td>" +
          "<td><strong>" + self.esc(ev.price_fmt) + "</strong></td>" +
          "<td>" + self.esc(capLabel) + "</td>" +
          "<td>" + badge + "</td>" +
          "</tr>";
      });
      $body.html(html);
    },

    renderRecentBookingsTable: function (items) {
      const self = this;
      const $body = $("#evOverviewBookingsBody");
      if (!items.length) {
        $body.html('<tr><td colspan="5" class="ev-empty-cell">No ticket bookings recorded yet.</td></tr>');
        return;
      }
      let html = "";
      items.forEach(function (bk) {
        html += "<tr>" +
          "<td><strong>#" + self.esc(bk.order_id) + "</strong><span class=\"ev-cell-sub\">" + self.esc(bk.booked_at) + "</span></td>" +
          "<td><span class=\"ev-cell-title\">" + self.esc(bk.attendee) + "</span><span class=\"ev-cell-sub\">" + self.esc(bk.mobile || bk.email) + "</span></td>" +
          "<td><span class=\"ev-cell-title\">" + self.esc(bk.event_title) + "</span><span class=\"ev-cell-sub\">" + self.esc(bk.qty) + " seat(s)</span></td>" +
          "<td><strong>" + self.esc(bk.amount_fmt) + "</strong><span class=\"ev-cell-sub\">" + self.esc(bk.payment_mode) + "</span></td>" +
          "<td>" + self.bookingBadge(bk.status) + "</td>" +
          "</tr>";
      });
      $body.html(html);
    },

    /* ------------------------------------------------------------
     * 2. EVENTS CATALOG (/dashboard/events/)
     * ------------------------------------------------------------ */
    initCatalog: function () {
      const params = new URLSearchParams(window.location.search);
      const st = (params.get("status") || "all").toLowerCase();
      this.catalogStatus = st;
      this.catalogPage = 1;
      $("#evCatalogTabs .ev-tab-btn").removeClass("active");
      $("#evCatalogTabs .ev-tab-btn[data-status='" + st + "']").addClass("active");
      this.loadCatalog();
    },

    loadCatalog: function () {
      const self = this;
      $.ajax({
        url: "/api/v3/events/list/",
        method: "GET",
        data: {
          page: self.catalogPage,
          limit: 12,
          status: self.catalogStatus,
          category_id: self.catalogCategoryId,
          search: self.catalogSearch,
        },
        dataType: "json",
        success: function (res) {
          if (!res || res.status !== 200 || !res.data) return;
          const d = res.data;
          const c = d.counts || {};

          $("#evTabCountAll").text(c.all ?? 0);
          $("#evTabCountUpcoming").text(c.upcoming ?? 0);
          $("#evTabCountPublished").text(c.published ?? 0);
          $("#evTabCountPast").text(c.past ?? 0);
          $("#evTabCountDraft").text(c.draft ?? 0);

          self.populateCategorySelect("#evCatalogCategoryFilter", d.categories || [], self.catalogCategoryId, "All Categories");
          const currentCatId = $('input[name="category_id"]:checked').val() || 0;
          self.populateCategoryRadios(d.categories || [], currentCatId);

          self.renderCatalogTable(d.events || []);
          self.renderPagination("#evCatalogPagination", res.pagination, "catalog");
        },
      });
    },

    renderCatalogTable: function (events) {
      const self = this;
      const $body = $("#evCatalogTableBody");
      if (!events.length) {
        $body.html('<tr><td colspan="7" class="ev-empty-cell">No events match your current filters.</td></tr>');
        return;
      }

      let html = "";
      events.forEach(function (ev) {
        const thumbHtml = ev.thumbnail
          ? '<img src="' + self.esc(ev.thumbnail) + '" alt="' + self.esc(ev.title) + '" class="ev-thumb">'
          : '<div class="ev-thumb-placeholder"><i class="fi fi-rr-calendar"></i></div>';

        const statusBadge = ev.status === 1
          ? '<span class="ev-badge ev-badge-success">Published</span>'
          : '<span class="ev-badge ev-badge-warning">Draft</span>';

        const pct = ev.total_seats > 0
          ? Math.min(100, Math.round(((ev.total_seats - ev.seats_left) / ev.total_seats) * 100))
          : 0;

        const nextStatus = ev.status === 1 ? 0 : 1;
        const statusTitle = ev.status === 1 ? "Move to Draft" : "Publish Event";
        const starClass = ev.is_featured ? "ev-act-btn is-star-on" : "ev-act-btn";
        const repeatBadge = ev.is_repeatable
          ? '<span class="ev-badge ev-badge-info">Repeatable' + (ev.repeat_freq ? ' • ' + self.esc(ev.repeat_freq.charAt(0).toUpperCase() + ev.repeat_freq.slice(1)) : '') + '</span>'
          : (ev.parent_id > 0 ? '<span class="ev-badge ev-badge-muted">Series</span>' : '');

        html += "<tr>" +
          "<td><div class=\"ev-cell-event\">" + thumbHtml + "<div><span class=\"ev-cell-title\">" + self.esc(ev.title) + "</span><span class=\"ev-cell-sub\">" + self.esc(ev.category) + (ev.sku ? " • " + self.esc(ev.sku) : "") + "</span></div></div></td>" +
          "<td><span class=\"ev-cell-title\">" + self.esc(ev.start_date) + "</span><span class=\"ev-cell-sub\">" + self.esc(ev.start_time || "Time TBA") + "</span>" + (repeatBadge ? "<div>" + repeatBadge + "</div>" : "") + "</td>" +
          "<td>" + self.esc(ev.location) + "</td>" +
          "<td><strong>" + self.esc(ev.price_fmt) + "</strong>" + (ev.mrp > ev.price ? "<span class=\"ev-cell-sub\">MRP ₹" + self.esc(ev.mrp) + "</span>" : "") + "</td>" +
          "<td><div class=\"ev-cap-wrap\"><span class=\"ev-cap-text\">" + self.esc(ev.seats_left) + (ev.total_seats > 0 ? " / " + self.esc(ev.total_seats) : "") + " left</span><div class=\"ev-cap-bar\"><div class=\"ev-cap-fill\" data-pct=\"" + pct + "\"></div></div></div></td>" +
          "<td>" + statusBadge + "</td>" +
          "<td class=\"ev-text-right\"><div class=\"ev-row-actions\">" +
            "<button type=\"button\" class=\"" + starClass + " ev-btn-toggle-featured\" data-id=\"" + self.esc(ev.id) + "\" data-featured=\"" + (ev.is_featured ? 0 : 1) + "\" title=\"Toggle Featured\"><i class=\"fi fi-rr-star\"></i></button>" +
            "<button type=\"button\" class=\"ev-act-btn is-success ev-btn-toggle-status\" data-id=\"" + self.esc(ev.id) + "\" data-status=\"" + nextStatus + "\" title=\"" + statusTitle + "\"><i class=\"fi fi-rr-power\"></i></button>" +
            "<a href=\"/dashboard/events/add/?repeat_from=" + encodeURIComponent(ev.id) + "\" class=\"ev-act-btn\" title=\"Repeat Event\"><i class=\"fi fi-rr-rotate-right\"></i></a>" +
            (ev.link_url ? "<a href=\"" + self.esc(ev.link_url) + "\" target=\"_blank\" class=\"ev-act-btn\" title=\"Preview on Storefront\"><i class=\"fi fi-rr-eye\"></i></a>" : "") +
            "<a href=\"/dashboard/events/edit/?id=" + encodeURIComponent(ev.id) + "\" class=\"ev-act-btn\" title=\"Edit Event\"><i class=\"fi fi-rr-edit\"></i></a>" +
            "<button type=\"button\" class=\"ev-act-btn is-danger ev-btn-delete-event\" data-id=\"" + self.esc(ev.id) + "\" data-title=\"" + self.esc(ev.title) + "\" title=\"Delete Event\"><i class=\"fi fi-rr-trash\"></i></button>" +
          "</div></td>" +
          "</tr>";
      });

      $body.html(html);
      $body.find(".ev-cap-fill").each(function () {
        const p = parseInt($(this).attr("data-pct"), 10) || 0;
        $(this).css("width", p + "%");
      });
    },

    initDescriptionEditor: function () {
      const $desc = $("#evFieldDescription");
      if (!$desc.length) return;
      if ($desc.next(".v3-wysiwyg-wrapper").length) {
        $desc.next(".v3-wysiwyg-wrapper").remove();
        $desc.removeData("v3Editor");
      }
      if (typeof $.fn.v3Editor === "function") {
        $desc.v3Editor({
          minHeight: 280,
          placeholder: "Write full event description, itinerary, workshop highlights, and inclusions..."
        });
      }
    },

    setDescriptionContent: function (html) {
      const val = html || "";
      const $desc = $("#evFieldDescription");
      $desc.val(val);
      const editor = $desc.data("v3Editor");
      if (editor && typeof editor.setContent === "function") {
        editor.setContent(val);
      }
    },

    getDescriptionContent: function () {
      const $desc = $("#evFieldDescription");
      const editor = $desc.data("v3Editor");
      if (editor && typeof editor.getContent === "function") {
        return editor.getContent();
      }
      return $desc.val() || "";
    },

    populateCategoryRadios: function (list, activeVal) {
      const self = this;
      const $box = $("#evCategoryRadioList");
      if (!$box.length) return;
      const sel = String(activeVal || 0);
      const visible = (list || []).filter(function (item) {
        return String(item.title || "").trim().toLowerCase() !== "uncategorized";
      });
      if (!visible.length) {
        $box.html('<span class="ev-cat-empty">No categories added yet.</span>');
        return;
      }
      let html = "";
      visible.forEach(function (item) {
        const idVal = String(item.numeric_id || item.id);
        html += '<label class="ev-cat-radio-item"><input type="radio" name="category_id" value="' + self.esc(idVal) + '"' + (sel !== "0" && sel === idVal ? " checked" : "") + '><span>' + self.esc(item.title) + '</span></label>';
      });
      $box.html(html);
    },

    renderTagChips: function (csv) {
      const self = this;
      const tags = String(csv || "")
        .split(",")
        .map(function (t) { return t.trim(); })
        .filter(Boolean);
      const unique = [];
      tags.forEach(function (t) {
        if (unique.indexOf(t) === -1) unique.push(t);
      });
      $("#evFieldTags").val(unique.join(", "));
      const $wrap = $("#evTagChips");
      let html = "";
      unique.forEach(function (t) {
        html += '<span class="ev-tag-chip" data-tag="' + self.esc(t) + '">' + self.esc(t) + '<button type="button" class="ev-tag-remove" aria-label="Remove tag">&times;</button></span>';
      });
      $wrap.html(html);
    },

    renderGalleryPreview: function (savedArr, pendingFiles) {
      const self = this;
      const $grid = $("#evGalleryPreviewGrid");
      if (!$grid.length) return;
      $("#evFieldKeptGallery").val(JSON.stringify(savedArr || []));
      let html = "";
      (savedArr || []).forEach(function (src, idx) {
        html += '<div class="ev-gallery-item"><img src="' + self.esc(src) + '" alt="Gallery image"><button type="button" class="ev-gallery-remove" data-gal-idx="' + idx + '" title="Remove image">&times;</button></div>';
      });
      $grid.html(html);
      if (pendingFiles && pendingFiles.length) {
        Array.from(pendingFiles).forEach(function (file) {
          const reader = new FileReader();
          reader.onload = function (ev) {
            $grid.append('<div class="ev-gallery-item"><img src="' + self.esc(ev.target.result) + '" alt="New upload"></div>');
          };
          reader.readAsDataURL(file);
        });
      }
    },

    resetMediaState: function () {
      $("#evFieldExistingImg").val("");
      $("#evFieldRemoveImg").val("0");
      $("#evCoverPreviewWrap").addClass("ev-hidden");
      $("#evCoverUploadBox").removeClass("ev-hidden");

      $("#evFieldExistingFbImg").val("");
      $("#evFieldRemoveFbImg").val("0");
      $("#evFbPreviewWrap").addClass("ev-hidden");
      $("#evFbUploadBox").removeClass("ev-hidden");

      $("#evFieldExistingTwImg").val("");
      $("#evFieldRemoveTwImg").val("0");
      $("#evTwPreviewWrap").addClass("ev-hidden");
      $("#evTwUploadBox").removeClass("ev-hidden");

      this.renderGalleryPreview([], null);
    },

    syncRepeatUi: function () {
      const isRep = $("#evFieldRepeatable").is(":checked");
      $("#evRepeatOptions").toggleClass("ev-hidden", !isRep);
      const freq = $("#evFieldRepeatFreq").val() || "weekly";
      $("#evRepeatWeekdaysWrap").toggleClass("ev-hidden", freq !== "weekly");
      this.updateRepeatPreview();
    },

    updateRepeatPreview: function () {
      const $prev = $("#evRepeatPreview");
      if (!$prev.length) return;
      if (!$("#evFieldRepeatable").is(":checked")) {
        $prev.text("");
        return;
      }
      const freq = $("#evFieldRepeatFreq").val() || "weekly";
      const count = Math.max(2, Math.min(52, parseInt($("#evFieldRepeatCount").val(), 10) || 4));
      const until = $("#evFieldRepeatUntil").val() || "";
      const start = $("#evFieldDate").val() || "selected date";
      const daysChecked = [];
      $(".ev-weekday-pill input:checked").each(function () {
        daysChecked.push($(this).next("span").text());
      });
      const dayText = (freq === "weekly" && daysChecked.length) ? (" on " + daysChecked.join(", ")) : "";
      const rangeText = until ? ("until " + until) : (count + " total occurrence(s)");
      const willGen = $("#evFieldGenerateOccurrences").is(":checked");
      $prev.text((willGen ? "Scheduled: " : "Preference saved (auto-generate unchecked): ") + freq + dayText + ", " + rangeText + ", starting " + start + ".");
    },

    loadEventIntoForm: function (encodedId, isRepeatClone) {
      const self = this;
      $.ajax({
        url: "/api/v3/events/list/",
        method: "GET",
        data: { id: encodedId },
        dataType: "json",
        success: function (res) {
          if (!res || res.status !== 200 || !res.data) return;
          const ev = res.data;
          $("#evFieldId").val(isRepeatClone ? "" : ev.id);
          $("#evFieldTitle").val(ev.title);
          if (isRepeatClone) {
            $("#evFieldSlug").val(ev.slug + "-repeat").removeData("manual");
          } else {
            $("#evFieldSlug").val(ev.slug).data("manual", true);
            $("#evTabShare").data("savedLink", { slug: ev.slug, url: ev.link_url });
          }
          $('input[name="category_id"][value="' + (ev.category_id || 0) + '"]').prop("checked", true);
          $("#evFieldHighlight").val(ev.highlight);
          self.setDescriptionContent(ev.description || "");

          if (isRepeatClone && ev.start_date) {
            const base = new Date(ev.start_date + "T00:00:00");
            const freq = (ev.recurrence && ev.recurrence.frequency) || "weekly";
            if (!isNaN(base.getTime())) {
              if (freq === "daily") base.setDate(base.getDate() + 1);
              else if (freq === "biweekly") base.setDate(base.getDate() + 14);
              else if (freq === "monthly") base.setMonth(base.getMonth() + 1);
              else if (freq === "yearly") base.setFullYear(base.getFullYear() + 1);
              else base.setDate(base.getDate() + 7);
              const yyyy = base.getFullYear();
              const mm = String(base.getMonth() + 1).padStart(2, "0");
              const dd = String(base.getDate()).padStart(2, "0");
              self.setSingleDateValue("#evFieldDate", yyyy + "-" + mm + "-" + dd);
            }
          } else {
            self.setSingleDateValue("#evFieldDate", ev.start_date);
          }

          self.setTimePickerValue("#evFieldStartTime", ev.start_time);
          self.setTimePickerValue("#evFieldEndTime", ev.end_time);
          $("#evFieldLocation").val(ev.location);
          $("#evFieldMap").val(ev.map_embed);
          $("#evFieldMetaTitle").val(ev.meta_title || ev.title || "");
          $("#evFieldMetaDesc").val(ev.meta_desc || "");
          $("#evFieldMetaKey").val(ev.meta_key || "");
          $("#evFieldCanonical").val(isRepeatClone ? "" : (ev.canonical || ""));
          $("#evFieldRobots").val(ev.robots || "index, follow");
          $("#evFieldFbTitle").val(ev.fb_title || ev.title || "");
          $("#evFieldFbDesc").val(ev.fb_desc || "");
          $("#evFieldTwTitle").val(ev.tw_title || ev.title || "");
          $("#evFieldTwDesc").val(ev.tw_desc || "");

          $("#evFieldMetaTitle").data("manual", Boolean(ev.meta_title && ev.meta_title !== ev.title));
          $("#evFieldFbTitle").data("manual", Boolean(ev.fb_title && ev.fb_title !== ev.title));
          $("#evFieldTwTitle").data("manual", Boolean(ev.tw_title && ev.tw_title !== ev.title));

          self.renderTagChips(ev.tags || "");
          $("#evFieldPrice").val(ev.price);
          $("#evFieldMrp").val(ev.mrp);
          $("#evFieldCapacity").val(ev.capacity);
          $("#evFieldSeatsLeft").val(isRepeatClone ? ev.capacity : ev.seats_left);
          $("#evFieldSku").val(ev.sku);
          $("#evFieldTaxStatus").val(ev.tax_status ?? 0);
          $("#evFieldTaxRate").val(ev.tax_rate ?? 0);
          $("#evFieldStatus").val(isRepeatClone ? "1" : ev.status);
          $("#evPublishBtnLabel").text((!isRepeatClone && Number(ev.status) === 1) ? "Update Event" : "Publish Event");
          $("#evFieldFeatured").prop("checked", Number(ev.is_featured) === 1);
          $("#evFieldInStock").prop("checked", Number(ev.in_stock) === 1);
          $("#evFieldBackorder").prop("checked", Number(ev.backorder) === 1);

          // Recurrence fields
          const rec = ev.recurrence || {};
          const repChecked = isRepeatClone ? true : Boolean(Number(rec.is_repeatable));
          $("#evFieldRepeatable").prop("checked", repChecked);
          if (rec.frequency) $("#evFieldRepeatFreq").val(rec.frequency);
          if (rec.count) $("#evFieldRepeatCount").val(rec.count);
          if (rec.until) self.setSingleDateValue("#evFieldRepeatUntil", rec.until);
          $(".ev-weekday-pill input").prop("checked", false);
          if (Array.isArray(rec.days)) {
            rec.days.forEach(function (d) {
              $('.ev-weekday-pill input[value="' + d + '"]').prop("checked", true);
            });
          }
          $("#evFieldGenerateOccurrences").prop("checked", isRepeatClone);
          self.syncRepeatUi();

          if (!isRepeatClone && ev.link_url) {
            $("#evViewLiveLink").attr("href", ev.link_url).removeClass("ev-hidden");
          }

          if (ev.image) {
            $("#evFieldExistingImg").val(ev.image);
            $("#evCoverPreviewImg").attr("src", ev.image);
            $("#evCoverPreviewWrap").removeClass("ev-hidden");
            $("#evCoverUploadBox").addClass("ev-hidden");
          }
          if (ev.fb_img) {
            $("#evFieldExistingFbImg").val(ev.fb_img);
            $("#evFbPreviewImg").attr("src", ev.fb_img);
            $("#evFbPreviewWrap").removeClass("ev-hidden");
            $("#evFbUploadBox").addClass("ev-hidden");
          }
          if (ev.tw_img) {
            $("#evFieldExistingTwImg").val(ev.tw_img);
            $("#evTwPreviewImg").attr("src", ev.tw_img);
            $("#evTwPreviewWrap").removeClass("ev-hidden");
            $("#evTwUploadBox").addClass("ev-hidden");
          }

          self.renderGalleryPreview(Array.isArray(ev.gallery) ? ev.gallery : [], null);
          self.updateSharePreview();
        },
        error: function () {
          self.notify("Error", "Could not fetch event details.", "error");
        },
      });
    },

    saveEventForm: function (formEl) {
      const self = this;
      if (!String($("#evFieldDate").val() || "").trim()) {
        self.notify("Date Required", "Please select the event date.", "warning");
        const drp = $("#evFieldDate").data("daterangepicker");
        if (drp) drp.show();
        return;
      }
      $("#evFieldDescription").val(self.getDescriptionContent());

      const fd = new FormData(formEl);
      if (!fd.get("category_id")) fd.set("category_id", "0");
      if (!$("#evFieldFeatured").is(":checked")) fd.set("is_featured", "0");
      if (!$("#evFieldInStock").is(":checked")) fd.set("in_stock", "0");
      if (!$("#evFieldBackorder").is(":checked")) fd.set("backorder", "0");
      if (!$("#evFieldRepeatable").is(":checked")) fd.set("is_repeatable", "0");
      if (!$("#evFieldGenerateOccurrences").is(":checked")) fd.set("generate_occurrences", "0");

      const $btn = $("#evPublishSubmitBtn, #evSaveDraftBtn");
      $btn.prop("disabled", true);

      $.ajax({
        url: "/api/v3/events/save/",
        method: "POST",
        data: fd,
        processData: false,
        contentType: false,
        dataType: "json",
        success: function (res) {
          $btn.prop("disabled", false);
          if (res && res.status === 200) {
            self.notify("Saved", res.message || "Event saved successfully.", "success");
            self.navigateSpa("/dashboard/events/");
          } else {
            self.notify("Error", (res && res.message) || "Failed to save event.", "error");
          }
        },
        error: function () {
          $btn.prop("disabled", false);
          self.notify("Error", "Server error while saving event.", "error");
        },
      });
    },

    /* ------------------------------------------------------------
     * 3. DEDICATED CREATE / EDIT / REPEAT PAGE (/dashboard/events/add/ & edit/)
     * ------------------------------------------------------------ */
    initStandaloneForm: function () {
      const self = this;
      const params = new URLSearchParams(window.location.search);
      const editId = params.get("id") || "";
      const repeatFromId = params.get("repeat_from") || "";

      self.initDescriptionEditor();
      self.initDateTimePickers();
      self.resetMediaState();
      self.renderTagChips("");
      self.syncRepeatUi();
      $("#evTabShare").removeData("savedLink");
      $("#evFieldMetaTitle, #evFieldFbTitle, #evFieldTwTitle, #evFieldSlug, #evShareMessageInput").removeData("manual");
      $('#evShareCtaPills .ev-cta-pill[data-custom-saved="1"]').remove();
      $("#evShareCtaPills .ev-cta-pill").removeClass("active").first().addClass("active");
      $("#evShareCustomCtaWrap").addClass("ev-hidden");
      $("#evShareCustomCtaInput").val("");
      self.updateSharePreview();

      $.ajax({
        url: "/api/v3/events/categories/",
        method: "GET",
        dataType: "json",
        success: function (res) {
          if (res && res.status === 200 && res.data) {
            self.populateCategoryRadios(res.data.categories || [], 0);
          }
          if (editId) {
            $("#evAddPageHeading").text("Update Event");
            self.loadEventIntoForm(editId, false);
          } else if (repeatFromId) {
            $("#evAddPageHeading").text("Repeat Event Schedule");
            self.loadEventIntoForm(repeatFromId, true);
          }
        },
      });
    },

    syncTitleDefaults: function () {
      const title = String($("#evFieldTitle").val() || "");
      const $meta = $("#evFieldMetaTitle");
      const $fb = $("#evFieldFbTitle");
      const $tw = $("#evFieldTwTitle");

      if (!$meta.data("manual")) $meta.val(title);
      if (!$fb.data("manual")) $fb.val(title);
      if (!$tw.data("manual")) $tw.val(title);
    },

    getShareUrl: function () {
      const origin = String($("#evTabShare").attr("data-site-origin") || window.location.origin).replace(/\/+$/, "");
      const slug = String($("#evFieldSlug").val() || "")
        .toLowerCase()
        .replace(/[^a-z0-9-]+/g, "-")
        .replace(/^-+|-+$/g, "") || "upcoming-event";
      const saved = $("#evTabShare").data("savedLink");
      if (saved && saved.url && saved.slug === $("#evFieldSlug").val()) {
        return origin + "/" + String(saved.url).replace(/^\/+/, "");
      }
      return origin + "/events/" + slug + "/";
    },

    getActiveShareCta: function () {
      const $active = $("#evShareCtaPills .ev-cta-pill.active");
      const dataCta = $active.attr("data-cta") || "";
      if (dataCta === "__custom__") {
        return String($("#evShareCustomCtaInput").val() || "").trim() || "Reserve Your Spot";
      }
      return dataCta || "Reserve Your Spot";
    },

    updateSharePreview: function () {
      const $panel = $("#evTabShare");
      if (!$panel.length) return;
      const title = String($("#evFieldTitle").val() || "").trim() || "Upcoming Event";
      const desc = String($("#evFieldHighlight").val() || $("#evFieldMetaDesc").val() || "").trim() || "Join us for an unforgettable workshop experience.";
      const dateStr = String($("#evFieldDate").val() || "").trim();
      const timeStr = String($("#evFieldStartTime").val() || "").trim();
      const locStr = String($("#evFieldLocation").val() || "").trim();
      const whenParts = [];
      if (dateStr) whenParts.push(dateStr);
      if (timeStr) whenParts.push(timeStr);
      if (locStr) whenParts.push(locStr);
      const whenText = whenParts.length ? whenParts.join(" • ") : "Date & Venue TBA";
      const activeCta = this.getActiveShareCta();
      const shareUrl = this.getShareUrl();

      $("#evSharePreviewTitle").text(title);
      $("#evSharePreviewDesc").text(desc);
      $("#evSharePreviewWhen").text(whenText);
      $("#evSharePreviewCta").html(this.esc(activeCta) + ' <i class="fi fi-rr-arrow-small-right"></i>');
      $("#evShareUrlInput").val(shareUrl);
      $("#evShareOpenLinkBtn").attr("href", shareUrl);

      const coverSrc = $("#evCoverPreviewWrap").hasClass("ev-hidden") ? "" : ($("#evCoverPreviewImg").attr("src") || "");
      if (coverSrc) {
        $("#evSharePreviewImg").attr("src", coverSrc).removeClass("ev-hidden");
        $("#evSharePreviewFallback").addClass("ev-hidden");
      } else {
        $("#evSharePreviewImg").attr("src", "").addClass("ev-hidden");
        $("#evSharePreviewFallback").removeClass("ev-hidden");
      }

      const $msg = $("#evShareMessageInput");
      if (!$msg.data("manual")) {
        const metaLine = whenParts.length ? " (" + whenParts.join(" • ") + ")" : "";
        const inviteCopy = "You're invited to " + title + metaLine + ".\n" + activeCta + ":";
        $msg.val(inviteCopy);
      }
    },

    copyTextToClipboard: function (text, successTitle) {
      const self = this;
      if (navigator.clipboard && typeof navigator.clipboard.writeText === "function") {
        navigator.clipboard.writeText(text).then(function () {
          self.notify("Copied", successTitle, "success");
        }).catch(function () {
          self.notify("Copied", successTitle, "success");
        });
      } else {
        const ta = document.createElement("textarea");
        ta.value = text;
        document.body.appendChild(ta);
        ta.select();
        try { document.execCommand("copy"); } catch (err) {}
        ta.remove();
        self.notify("Copied", successTitle, "success");
      }
    },

    /* ------------------------------------------------------------
     * 4. CATEGORIES (/dashboard/events/categories/)
     * ------------------------------------------------------------ */
    initCategories: function () {
      this.loadCategories("");
    },

    loadCategories: function (search) {
      const self = this;
      $.ajax({
        url: "/api/v3/events/categories/",
        method: "GET",
        data: { search: search || "" },
        dataType: "json",
        success: function (res) {
          if (!res || res.status !== 200 || !res.data) return;
          const cats = res.data.categories || [];
          const $parent = $("#evCatParent");
          const prevVal = $parent.val() || "0";
          let optHtml = '<option value="0">None (Top Level)</option>';
          cats.forEach(function (c) {
            optHtml += '<option value="' + self.esc(c.numeric_id) + '">' + self.esc(c.title) + "</option>";
          });
          $parent.html(optHtml).val(prevVal);

          const $body = $("#evCatTableBody");
          if (!cats.length) {
            $body.html('<tr><td colspan="5" class="ev-empty-cell">No event categories created yet.</td></tr>');
            return;
          }
          let html = "";
          cats.forEach(function (c) {
            const stBadge = c.status === 1
              ? '<span class="ev-badge ev-badge-success">Active</span>'
              : '<span class="ev-badge ev-badge-muted">Hidden</span>';
            html += "<tr>" +
              "<td><span class=\"ev-cell-title\">" + self.esc(c.title) + "</span><span class=\"ev-cell-sub\">" + self.esc(c.description) + "</span></td>" +
              "<td><code>" + self.esc(c.link_url) + "</code></td>" +
              "<td><strong>" + self.esc(c.event_count) + "</strong></td>" +
              "<td>" + stBadge + "</td>" +
              "<td class=\"ev-text-right\"><div class=\"ev-row-actions\">" +
                "<button type=\"button\" class=\"ev-act-btn ev-btn-edit-cat\" data-cat='" + self.esc(JSON.stringify(c)) + "' title=\"Edit\"><i class=\"fi fi-rr-edit\"></i></button>" +
                (c.deletable !== 0 ? "<button type=\"button\" class=\"ev-act-btn is-danger ev-btn-del-cat\" data-id=\"" + self.esc(c.id) + "\" data-title=\"" + self.esc(c.title) + "\" title=\"Delete\"><i class=\"fi fi-rr-trash\"></i></button>" : "") +
              "</div></td>" +
              "</tr>";
          });
          $body.html(html);
        },
      });
    },

    resetCategoryForm: function () {
      $("#evCategoryForm")[0].reset();
      $("#evCatId").val("");
      $("#evCatFormTitle").text("Add Category");
      $("#evCatCancelEditBtn").addClass("ev-hidden");
    },

    /* ------------------------------------------------------------
     * 5. BOOKINGS & CHECK-IN (/dashboard/events/bookings/)
     * ------------------------------------------------------------ */
    initBookings: function () {
      const self = this;
      const params = new URLSearchParams(window.location.search);
      const st = (params.get("status") || "all").toLowerCase();
      self.bookingsStatus = st;
      self.bookingsPage = 1;
      $("#evBookingsStatusTabs .ev-tab-btn").removeClass("active");
      $("#evBookingsStatusTabs .ev-tab-btn[data-status='" + st + "']").addClass("active");

      self.initPicker("#evBookingsDateRange", function (formatted) {
        self.bookingsDateRange = formatted;
        self.bookingsPage = 1;
        self.loadBookings();
      });

      self.loadBookings();
    },

    loadBookings: function () {
      const self = this;
      $.ajax({
        url: "/api/v3/events/bookings/",
        method: "GET",
        data: {
          page: self.bookingsPage,
          limit: 20,
          status: self.bookingsStatus,
          event_id: self.bookingsEventId,
          daterange: self.bookingsDateRange,
          search: self.bookingsSearch,
        },
        dataType: "json",
        success: function (res) {
          if (!res || res.status !== 200 || !res.data) return;
          const d = res.data;
          const s = d.summary || {};

          $("#evBkStatTotal").text(s.total ?? 0);
          $("#evBkStatConfirmed").text(s.confirmed ?? 0);
          $("#evBkStatPending").text(s.pending ?? 0);
          $("#evBkStatCheckedIn").text(s.checked_in ?? 0);
          $("#evBkStatRevenue").text(s.revenue_fmt || "₹0");

          self.populateCategorySelect("#evBookingsEventFilter", d.event_options || [], self.bookingsEventId, "All Events");
          self.renderBookingsTable(d.bookings || []);
          self.renderPagination("#evBookingsPagination", res.pagination, "bookings");
        },
      });
    },

    bookingBadge: function (status) {
      const st = Number(status);
      if (st === 1) return '<span class="ev-badge ev-badge-success">Confirmed</span>';
      if (st === 4) return '<span class="ev-badge ev-badge-info">Checked-In</span>';
      if (st === 3) return '<span class="ev-badge ev-badge-danger">Cancelled</span>';
      return '<span class="ev-badge ev-badge-warning">Pending</span>';
    },

    renderBookingsTable: function (items) {
      const self = this;
      const $body = $("#evBookingsTableBody");
      if (!items.length) {
        $body.html('<tr><td colspan="7" class="ev-empty-cell">No bookings match your filters.</td></tr>');
        return;
      }
      let html = "";
      items.forEach(function (bk) {
        html += "<tr>" +
          "<td><strong>#" + self.esc(bk.order_id) + "</strong><span class=\"ev-cell-sub\">" + self.esc(bk.booked_at) + "</span></td>" +
          "<td><span class=\"ev-cell-title\">" + self.esc(bk.attendee_name) + "</span><span class=\"ev-cell-sub\">" + self.esc(bk.mobile || bk.email || "-") + "</span></td>" +
          "<td><span class=\"ev-cell-title\">" + self.esc(bk.event_title) + "</span><span class=\"ev-cell-sub\">" + self.esc(bk.event_date) + (bk.event_location ? " • " + self.esc(bk.event_location) : "") + "</span></td>" +
          "<td><strong>" + self.esc(bk.qty) + "</strong> seat(s)</td>" +
          "<td><strong>" + self.esc(bk.amount_fmt) + "</strong><span class=\"ev-cell-sub\">" + self.esc(bk.payment_mode) + "</span></td>" +
          "<td>" + self.bookingBadge(bk.status) + "</td>" +
          "<td class=\"ev-text-right\"><div class=\"ev-row-actions\">" +
            (bk.status !== 1 ? "<button type=\"button\" class=\"ev-act-btn is-success ev-btn-bk-status\" data-order-id=\"" + self.esc(bk.order_id) + "\" data-status=\"1\" title=\"Confirm Booking\"><i class=\"fi fi-rr-check\"></i> Confirm</button>" : "") +
            (bk.status !== 4 ? "<button type=\"button\" class=\"ev-act-btn ev-btn-bk-status\" data-order-id=\"" + self.esc(bk.order_id) + "\" data-status=\"4\" title=\"Mark Checked-In\"><i class=\"fi fi-rr-badge-check\"></i> Check-In</button>" : "") +
            (bk.status !== 3 ? "<button type=\"button\" class=\"ev-act-btn is-danger ev-btn-bk-status\" data-order-id=\"" + self.esc(bk.order_id) + "\" data-status=\"3\" title=\"Cancel Booking\"><i class=\"fi fi-rr-cross-small\"></i></button>" : "") +
          "</div></td>" +
          "</tr>";
      });
      $body.html(html);
    },

    /* ------------------------------------------------------------
     * 6. PAYMENT GATEWAYS CONFIG (/dashboard/setting/payments/)
     * ------------------------------------------------------------ */
    initPayments: function () {
      this.loadPayments();
    },

    loadPayments: function () {
      const self = this;
      const $grid = $("#evPaymentsGrid");
      $.ajax({
        url: "/api/v3/integration/",
        method: "GET",
        dataType: "json",
        success: function (res) {
          const list = (res && res.plugins ? res.plugins : (res && res.data ? res.data : []));
          const gateways = list.filter(function (item) {
            return String(item.category || "").toLowerCase() === "payments";
          });

          if (!gateways.length) {
            $grid.html('<div class="ev-card ev-empty-cell">No payment gateways found.</div>');
            return;
          }

          let html = "";
          gateways.forEach(function (gw) {
            const isActive = Boolean(gw.is_active);
            const feats = Array.isArray(gw.features) ? gw.features.slice(0, 3) : [];
            const featHtml = feats.map(function (f) {
              return '<li><i class="fi fi-rr-check"></i><span>' + self.esc(f) + "</span></li>";
            }).join("");

            html += '<div class="ev-pg-card' + (isActive ? " is-active" : "") + '">' +
              '<div class="ev-pg-head">' +
                '<div class="ev-pg-title-wrap">' +
                  '<div class="ev-pg-icon"><i class="fi fi-rr-credit-card"></i></div>' +
                  '<div>' +
                    '<h3>' + self.esc(gw.title) + "</h3>" +
                    (isActive
                      ? '<span class="ev-badge ev-badge-success">Active Checkout Gateway</span>'
                      : '<span class="ev-badge ev-badge-muted">Disabled</span>') +
                  "</div>" +
                "</div>" +
                '<label class="ev-switch" title="Toggle ' + self.esc(gw.title) + '">' +
                  '<input type="checkbox" class="ev-pg-toggle" data-slug="' + self.esc(gw.slug) + '" data-key="' + self.esc(gw.toggle_key) + '"' + (isActive ? " checked" : "") + ">" +
                  '<span class="ev-switch-slider"></span>' +
                "</label>" +
              "</div>" +
              '<p class="ev-pg-desc">' + self.esc(gw.description) + "</p>" +
              (featHtml ? '<ul class="ev-pg-features">' + featHtml + "</ul>" : "") +
              '<div class="ev-pg-actions">' +
                '<span class="ev-cell-sub">' + (isActive ? "Serving checkout payments" : "Click configure to enter API keys") + "</span>" +
                '<a href="' + self.esc(gw.config_url) + '" class="ev-btn ev-btn-ghost">Configure Keys <i class="fi fi-rr-angle-small-right"></i></a>' +
              "</div>" +
            "</div>";
          });

          $grid.html(html);
        },
        error: function () {
          $grid.html('<div class="ev-card ev-empty-cell">Unable to load payment gateway configurations.</div>');
        },
      });
    },

    /* ------------------------------------------------------------
     * SHARED HELPERS & DELEGATED EVENTS
     * ------------------------------------------------------------ */
    populateCategorySelect: function (selector, list, activeVal, defaultLabel) {
      const self = this;
      const $sel = $(selector);
      if (!$sel.length) return;
      let html = '<option value="0">' + self.esc(defaultLabel) + "</option>";
      list.forEach(function (item) {
        const idVal = item.id || item.numeric_id;
        html += '<option value="' + self.esc(idVal) + '">' + self.esc(item.title) + "</option>";
      });
      $sel.html(html);
      if (activeVal) $sel.val(String(activeVal));
    },

    renderPagination: function (selector, pg, targetType) {
      const $wrap = $(selector);
      if (!pg || pg.total_pages <= 1) {
        $wrap.html(pg ? '<span class="ev-page-info">Showing ' + pg.total + " total record(s)</span>" : "");
        return;
      }
      const prevDisabled = pg.page <= 1 ? "disabled" : "";
      const nextDisabled = pg.page >= pg.total_pages ? "disabled" : "";
      $wrap.html(
        '<span class="ev-page-info">Page ' + pg.page + " of " + pg.total_pages + " (" + pg.total + " total)</span>" +
        '<div class="ev-page-btns">' +
          '<button type="button" class="ev-act-btn ev-pg-btn" data-target="' + targetType + '" data-page="' + (pg.page - 1) + '" ' + prevDisabled + ">Prev</button>" +
          '<button type="button" class="ev-act-btn ev-pg-btn" data-target="' + targetType + '" data-page="' + (pg.page + 1) + '" ' + nextDisabled + ">Next</button>" +
        "</div>"
      );
    },

    initPicker: function (selector, onApply) {
      const $el = $(selector);
      if (!$el.length || typeof $.fn.daterangepicker === "undefined" || typeof moment === "undefined") return;
      if ($el.data("daterangepicker")) $el.data("daterangepicker").remove();

      $el.daterangepicker({
        autoUpdateInput: false,
        opens: "left",
        ranges: {
          "Today": [moment(), moment()],
          "Last 7 Days": [moment().subtract(6, "days"), moment()],
          "Last 30 Days": [moment().subtract(29, "days"), moment()],
          "This Month": [moment().startOf("month"), moment().endOf("month")],
        },
        locale: { cancelLabel: "Clear", format: "YYYY-MM-DD" },
      });

      $el.off("apply.daterangepicker cancel.daterangepicker");
      $el.on("apply.daterangepicker", function (ev, picker) {
        const val = picker.startDate.format("YYYY-MM-DD") + " - " + picker.endDate.format("YYYY-MM-DD");
        $(this).val(val);
        if (typeof onApply === "function") onApply(val);
      });
      $el.on("cancel.daterangepicker", function () {
        $(this).val("");
        if (typeof onApply === "function") onApply("");
      });
    },

    /* ------------------------------------------------------------
     * Click-to-open Single Calendar & Visual Time Pickers
     * ------------------------------------------------------------ */
    initDateTimePickers: function () {
      this.initSingleDatePicker("#evFieldDate");
      this.initSingleDatePicker("#evFieldRepeatUntil");
      this.ensureTimePickerPopover();
      this.syncClearButtons();
    },

    initSingleDatePicker: function (selector) {
      const self = this;
      const $el = $(selector);
      if (!$el.length || typeof $.fn.daterangepicker === "undefined" || typeof moment === "undefined") return;
      if ($el.data("daterangepicker")) $el.data("daterangepicker").remove();

      $el.daterangepicker({
        singleDatePicker: true,
        showDropdowns: true,
        autoUpdateInput: false,
        autoApply: true,
        opens: "left",
        drops: "auto",
        locale: { format: "YYYY-MM-DD" },
      });

      $el.off("apply.daterangepicker.evSingle click.evSingle");
      $el.on("apply.daterangepicker.evSingle", function (ev, picker) {
        const val = picker.startDate.format("YYYY-MM-DD");
        self.setSingleDateValue(selector, val);
        self.updateSharePreview();
        self.updateRepeatPreview();
      });

      $el.closest(".ev-picker-wrap").off("click.evWrapCal").on("click.evWrapCal", function (e) {
        if (e.target === $el[0] || $(e.target).closest(".ev-picker-clear").length) return;
        $("#evTimePickerPopover").addClass("ev-hidden");
        const drp = $el.data("daterangepicker");
        if (drp) {
          drp.show();
        }
      });
    },

    setSingleDateValue: function (selector, dateStr) {
      const $el = $(selector);
      if (!$el.length) return;
      const clean = String(dateStr || "").trim();
      $el.val(clean).trigger("change");
      const drp = $el.data("daterangepicker");
      if (drp && clean && typeof moment !== "undefined") {
        const m = moment(clean, "YYYY-MM-DD", true);
        if (m.isValid()) {
          drp.setStartDate(m);
          drp.setEndDate(m);
        }
      }
      this.syncClearButtons();
    },

    parseTimeValue: function (raw) {
      const str = String(raw || "").trim();
      if (!str) return null;
      const m12 = str.match(/^(\d{1,2}):(\d{2})\s*(AM|PM)$/i);
      if (m12) {
        let h = parseInt(m12[1], 10);
        const min = parseInt(m12[2], 10);
        const per = m12[3].toUpperCase();
        if (h < 1 || h > 12) h = 10;
        return { hour12: h, minute: min, period: per };
      }
      const m24 = str.match(/^(\d{1,2}):(\d{2})(?::\d{2})?$/);
      if (m24) {
        let h24 = parseInt(m24[1], 10);
        const min = parseInt(m24[2], 10);
        const per = h24 >= 12 ? "PM" : "AM";
        let h12 = h24 % 12;
        if (h12 === 0) h12 = 12;
        return { hour12: h12, minute: min, period: per };
      }
      return null;
    },

    formatTimeDisplay: function (hour12, minute, period) {
      const hh = String(hour12).padStart(2, "0");
      const mm = String(minute).padStart(2, "0");
      return hh + ":" + mm + " " + period;
    },

    toMinutesSinceMidnight: function (parsed) {
      if (!parsed) return null;
      let h = parsed.hour12 % 12;
      if (parsed.period === "PM") h += 12;
      return h * 60 + parsed.minute;
    },

    setTimePickerValue: function (selector, raw) {
      const $el = $(selector);
      if (!$el.length) return;
      const parsed = this.parseTimeValue(raw);
      $el.val(parsed ? this.formatTimeDisplay(parsed.hour12, parsed.minute, parsed.period) : "").trigger("change");
      this.syncClearButtons();
    },

    syncClearButtons: function () {
      $(".ev-picker-clear").each(function () {
        const target = $(this).attr("data-clear-for");
        const hasVal = target && String($(target).val() || "").trim() !== "";
        $(this).toggleClass("ev-hidden", !hasVal);
      });
    },

    ensureTimePickerPopover: function () {
      const self = this;
      if ($("#evTimePickerPopover").length) return;

      const hoursHtml = [1,2,3,4,5,6,7,8,9,10,11,12].map(function (h) {
        const lbl = String(h).padStart(2, "0");
        return '<button type="button" class="ev-tp-chip" data-tp-hour="' + h + '">' + lbl + "</button>";
      }).join("");

      const minsHtml = [0,5,10,15,20,25,30,35,40,45,50,55].map(function (m) {
        const lbl = String(m).padStart(2, "0");
        return '<button type="button" class="ev-tp-chip" data-tp-min="' + m + '">:' + lbl + "</button>";
      }).join("");

      const $pop = $(`
        <div id="evTimePickerPopover" class="ev-time-popover ev-hidden" role="dialog" aria-label="Choose time">
          <div class="ev-tp-head">
            <span id="evTpTitle">Select Time</span>
            <strong id="evTpPreview">10:00 AM</strong>
          </div>
          <div class="ev-tp-presets" id="evTpPresets"></div>
          <div class="ev-tp-grid-wrap">
            <div class="ev-tp-col">
              <div class="ev-tp-col-label">Hour</div>
              <div class="ev-tp-chips-grid">${hoursHtml}</div>
            </div>
            <div class="ev-tp-col">
              <div class="ev-tp-col-label">Min</div>
              <div class="ev-tp-chips-grid">${minsHtml}</div>
            </div>
            <div class="ev-tp-col ev-tp-col-period">
              <div class="ev-tp-col-label">AM/PM</div>
              <button type="button" class="ev-tp-period-btn" data-tp-period="AM">AM</button>
              <button type="button" class="ev-tp-period-btn" data-tp-period="PM">PM</button>
            </div>
          </div>
          <div class="ev-tp-foot">
            <button type="button" class="ev-btn ev-btn-ghost ev-tp-btn-sm" id="evTpClearBtn">Clear</button>
            <button type="button" class="ev-btn ev-btn-primary ev-tp-btn-sm" id="evTpDoneBtn">Done</button>
          </div>
        </div>
      `);

      $("body").append($pop);

      $pop.on("click", "[data-tp-hour]", function () {
        self.activeTpState.hour12 = parseInt($(this).attr("data-tp-hour"), 10) || 10;
        self.applyActiveTimeState();
      });

      $pop.on("click", "[data-tp-min]", function () {
        self.activeTpState.minute = parseInt($(this).attr("data-tp-min"), 10) || 0;
        self.applyActiveTimeState();
      });

      $pop.on("click", "[data-tp-period]", function () {
        self.activeTpState.period = $(this).attr("data-tp-period") || "AM";
        self.applyActiveTimeState();
      });

      $pop.on("click", "[data-tp-preset]", function () {
        const val = $(this).attr("data-tp-preset") || "";
        const parsed = self.parseTimeValue(val);
        if (parsed) {
          self.activeTpState = parsed;
          self.applyActiveTimeState();
          $pop.addClass("ev-hidden");
        }
      });

      $pop.on("click", "#evTpClearBtn", function () {
        if (self.activeTpInput) {
          self.activeTpInput.val("").trigger("change");
          self.syncClearButtons();
        }
        $pop.addClass("ev-hidden");
      });

      $pop.on("click", "#evTpDoneBtn", function () {
        self.applyActiveTimeState();
        $pop.addClass("ev-hidden");
      });

      $(document).off("click.evTimePopClose").on("click.evTimePopClose", function (e) {
        if (!$(e.target).closest("#evTimePickerPopover, .ev-time-picker-input").length && !$(e.target).closest(".ev-picker-wrap").find(".ev-time-picker-input").length) {
          $("#evTimePickerPopover").addClass("ev-hidden");
        }
      });
    },

    applyActiveTimeState: function () {
      const s = this.activeTpState;
      const formatted = this.formatTimeDisplay(s.hour12, s.minute, s.period);
      $("#evTpPreview").text(formatted);
      const $pop = $("#evTimePickerPopover");
      $pop.find("[data-tp-hour]").removeClass("is-active");
      $pop.find(`[data-tp-hour="${s.hour12}"]`).addClass("is-active");
      $pop.find("[data-tp-min]").removeClass("is-active");
      $pop.find(`[data-tp-min="${s.minute}"]`).addClass("is-active");
      $pop.find("[data-tp-period]").removeClass("is-active");
      $pop.find(`[data-tp-period="${s.period}"]`).addClass("is-active");

      if (this.activeTpInput) {
        this.activeTpInput.val(formatted).trigger("change");
        this.syncClearButtons();
      }
    },

    openTimePickerFor: function ($input) {
      const self = this;
      $(".daterangepicker:visible").hide();
      self.ensureTimePickerPopover();
      self.activeTpInput = $input;

      const isEnd = $input.attr("id") === "evFieldEndTime";
      $("#evTpTitle").text(isEnd ? "End Time" : "Start Time");

      const currentParsed = self.parseTimeValue($input.val());
      const startParsed = isEnd ? self.parseTimeValue($("#evFieldStartTime").val()) : null;

      if (currentParsed) {
        self.activeTpState = currentParsed;
      } else if (startParsed) {
        const endTotal = (self.toMinutesSinceMidnight(startParsed) + 120) % 1440;
        const h24 = Math.floor(endTotal / 60);
        const per = h24 >= 12 ? "PM" : "AM";
        let h12 = h24 % 12;
        if (h12 === 0) h12 = 12;
        self.activeTpState = { hour12: h12, minute: endTotal % 60, period: per };
      } else {
        self.activeTpState = { hour12: 10, minute: 0, period: "AM" };
      }

      // Build Quick Presets (Smart durations if End Time + Start Time exists)
      const $presets = $("#evTpPresets").empty();
      if (isEnd && startParsed) {
        const startMins = self.toMinutesSinceMidnight(startParsed);
        [60, 90, 120, 180].forEach(function (addMins) {
          const total = (startMins + addMins) % 1440;
          const h24 = Math.floor(total / 60);
          const m = total % 60;
          const per = h24 >= 12 ? "PM" : "AM";
          let h12 = h24 % 12;
          if (h12 === 0) h12 = 12;
          const tStr = self.formatTimeDisplay(h12, m, per);
          const durLbl = addMins === 60 ? "+1 hr" : (addMins === 90 ? "+1.5 hrs" : (addMins === 120 ? "+2 hrs" : "+3 hrs"));
          $presets.append('<button type="button" class="ev-tp-preset-btn" data-tp-preset="' + tStr + '">' + durLbl + " (" + tStr + ")</button>");
        });
      } else {
        ["09:00 AM", "10:00 AM", "11:00 AM", "02:00 PM", "04:00 PM", "06:00 PM"].forEach(function (tStr) {
          $presets.append('<button type="button" class="ev-tp-preset-btn" data-tp-preset="' + tStr + '">' + tStr + "</button>");
        });
      }

      self.applyActiveTimeState();

      const $pop = $("#evTimePickerPopover");
      $pop.removeClass("ev-hidden");

      const rect = $input[0].getBoundingClientRect();
      const popW = $pop.outerWidth() || 310;
      const popH = $pop.outerHeight() || 290;
      const left = Math.max(12, Math.min(rect.left, window.innerWidth - popW - 12));
      const spaceBelow = window.innerHeight - rect.bottom;
      const top = spaceBelow >= popH + 10 ? (rect.bottom + window.scrollY + 6) : Math.max(12, rect.top + window.scrollY - popH - 6);

      $pop.css({ left: left + window.scrollX + "px", top: top + "px" });
    },

    // -------------------------------------------------------------
    // 7. PARENT SITES EVENTS IMPORT WIZARD (/dashboard/events/import/)
    // -------------------------------------------------------------
    initImport: function () {
      this.importStep = 1;
      this.importMaxStep = 1;
      this.importSourceSiteId = "all";
      this.importFreshFilter = "all";
      this.importSearch = "";
      this.importSelectedKeys = {};
      $("#evImpSearchInput").val("");
      $("#evImpSelectAll").prop("checked", false);
      $('#evImpFreshTabs .ev-tab-btn').removeClass("active");
      $('#evImpFreshTabs .ev-tab-btn[data-fresh-filter="all"]').addClass("active");
      this.syncImportChoiceCards();
      this.goToImportStep(1);
      this.loadImportEvents(false);
    },

    goToImportStep: function (step) {
      const target = Math.max(1, Math.min(4, Number(step) || 1));
      this.importStep = target;
      if (target > this.importMaxStep) {
        this.importMaxStep = target;
      }

      const maxStep = this.importMaxStep;
      $("#evImpStepper .ev-wiz-step-trigger").each(function () {
        const $btn = $(this);
        const s = Number($btn.data("step"));
        const isActive = s === target;
        const isDone = s < target;
        $btn.toggleClass("active", isActive).toggleClass("completed", isDone);
        $btn.prop("disabled", s > maxStep);
        $btn.attr("aria-selected", isActive ? "true" : "false");
      });

      $(".ev-wiz-panel").removeClass("is-active");
      $("#evImpStep" + target).addClass("is-active");

      if (target === 4) {
        $("#evImpReviewCard").removeClass("ev-hidden");
        $("#evImpResultCard").addClass("ev-hidden");
        this.updateImportReview();
      }
    },

    syncImportChoiceCards: function () {
      $('input[name="ev_imp_mode"]').each(function () {
        $(this).closest(".ev-wiz-choice-card").toggleClass("is-selected", $(this).is(":checked"));
      });
      $('input[name="ev_imp_status"]').each(function () {
        $(this).closest(".ev-wiz-choice-card").toggleClass("is-selected", $(this).is(":checked"));
      });
    },

    loadImportEvents: function (preserveSelection) {
      const self = this;
      $("#evImpTableBody").html('<tr><td colspan="6" class="ev-empty-cell">Loading parent sites &amp; events...</td></tr>');
      if (!preserveSelection) {
        $("#evImpSourcesGrid").html('<div class="ev-wiz-source-empty">Loading linked parent sites...</div>');
      }

      $.getJSON(
        "/api/v3/events/import/",
        {
          source_site_id: self.importSourceSiteId,
          search: self.importSearch,
        },
        function (res) {
          if (!res || res.status !== 200 || !res.data) {
            $("#evImpSourcesGrid").html('<div class="ev-wiz-source-empty">Unable to load linked parent sites.</div>');
            $("#evImpTableBody").html('<tr><td colspan="6" class="ev-empty-cell">Unable to load parent site events.</td></tr>');
            $("#evWizNext1Btn").prop("disabled", true);
            return;
          }

          const d = res.data;
          const sum = d.summary || {};
          self.importParentSites = d.parent_sites || [];
          self.importEventsList = d.events || [];

          $("#evImpKpiSites").text(sum.parent_site_count || 0);
          $("#evImpKpiTotal").text(sum.total_parent_events || 0);
          $("#evImpKpiNew").text(sum.new_count || 0);
          $("#evImpKpiDup").text(sum.existing_count || 0);

          if (!preserveSelection) {
            self.importSelectedKeys = {};
            self.importEventsList.forEach(function (ev) {
              if (!ev.already_imported && ev.item_key) {
                self.importSelectedKeys[ev.item_key] = true;
              }
            });
          } else {
            const validKeys = {};
            self.importEventsList.forEach(function (ev) {
              if (ev.item_key && self.importSelectedKeys[ev.item_key]) {
                validKeys[ev.item_key] = true;
              }
            });
            self.importSelectedKeys = validKeys;
          }

          self.renderImportSources(sum);
          self.renderImportTable();
        }
      ).fail(function () {
        $("#evImpSourcesGrid").html('<div class="ev-wiz-source-empty">Error loading parent sites.</div>');
        $("#evImpTableBody").html('<tr><td colspan="6" class="ev-empty-cell">Error loading parent site events.</td></tr>');
        $("#evWizNext1Btn").prop("disabled", true);
      });
    },

    renderImportSources: function (sum) {
      const self = this;
      const $grid = $("#evImpSourcesGrid");
      const sites = self.importParentSites || [];
      const totalEv = Number((sum && sum.total_parent_events) || 0);
      const freshEv = Number((sum && sum.new_count) || 0);
      const dupEv = Number((sum && sum.existing_count) || 0);

      if (!sites.length) {
        $grid.html('<div class="ev-wiz-source-empty">No parent site is linked to this workspace yet.</div>');
        $("#evImpStep1Hint").text("Connect a parent site to this workspace before importing events.");
        $("#evWizNext1Btn").prop("disabled", true);
        return;
      }

      let html = "";
      const allChecked = self.importSourceSiteId === "all";
      html +=
        '<label class="ev-wiz-source-card' + (allChecked ? " is-selected" : "") + '">' +
          '<input type="radio" name="ev_imp_source_site" value="all"' + (allChecked ? " checked" : "") + ">" +
          '<div class="ev-wiz-source-top">' +
            '<span class="ev-wiz-source-name">All Linked Parent Sites</span>' +
            '<span class="ev-wiz-source-badge">' + sites.length + " site" + (sites.length === 1 ? "" : "s") + "</span>" +
          "</div>" +
          '<div class="ev-wiz-source-meta">' +
            "<span>" + totalEv + " events total · " + freshEv + " fresh · " + dupEv + " duplicates</span>" +
          "</div>" +
        "</label>";

      sites.forEach(function (ps) {
        const sid = String(ps.site_id);
        const isSel = String(self.importSourceSiteId) === sid;
        const domainText = ps.site_domain || ("Site #" + sid);
        html +=
          '<label class="ev-wiz-source-card' + (isSel ? " is-selected" : "") + '">' +
            '<input type="radio" name="ev_imp_source_site" value="' + self.esc(sid) + '"' + (isSel ? " checked" : "") + ">" +
            '<div class="ev-wiz-source-top">' +
              '<span class="ev-wiz-source-name">' + self.esc(ps.site_name || domainText) + "</span>" +
              '<span class="ev-wiz-source-badge">Parent #' + self.esc(sid) + "</span>" +
            "</div>" +
            '<div class="ev-wiz-source-meta">' +
              "<span>" + self.esc(domainText) + "</span>" +
            "</div>" +
          "</label>";
      });

      $grid.html(html);

      const hasEvents = self.importEventsList.length > 0;
      $("#evWizNext1Btn").prop("disabled", !hasEvents);
      $("#evImpStep1Hint").text(
        hasEvents
          ? "Pre-checked " + freshEv + " fresh event(s) for Step 2. Duplicate records are highlighted separately."
          : "No events found on the selected parent site source."
      );
    },

    getFilteredImportEvents: function () {
      const items = this.importEventsList || [];
      const f = this.importFreshFilter || "all";
      if (f === "fresh") {
        return items.filter(function (ev) { return !ev.already_imported; });
      }
      if (f === "duplicate") {
        return items.filter(function (ev) { return !!ev.already_imported; });
      }
      return items;
    },

    renderImportTable: function () {
      const self = this;
      const $body = $("#evImpTableBody");
      const allItems = self.importEventsList || [];

      let freshCount = 0;
      let dupCount = 0;
      allItems.forEach(function (ev) {
        if (ev.already_imported) dupCount++;
        else freshCount++;
      });

      $("#evImpTabAll").text(allItems.length);
      $("#evImpTabFresh").text(freshCount);
      $("#evImpTabDup").text(dupCount);

      if (!self.importParentSites.length) {
        $body.html('<tr><td colspan="6" class="ev-empty-cell">No parent site is linked to this workspace.</td></tr>');
        self.updateImportSelSummary();
        return;
      }

      const items = self.getFilteredImportEvents();
      if (!items.length) {
        $body.html('<tr><td colspan="6" class="ev-empty-cell">No events match the current filter or search query.</td></tr>');
        self.updateImportSelSummary();
        return;
      }

      let html = "";
      items.forEach(function (ev) {
        const isDup = !!ev.already_imported;
        const rowClass = isDup ? "is-ev-duplicate" : "is-ev-fresh";
        const thumb = ev.image
          ? '<img src="' + self.esc(ev.image) + '" alt="' + self.esc(ev.title) + '" class="ev-thumb">'
          : '<div class="ev-thumb-placeholder"><i class="fi fi-rr-calendar"></i></div>';

        const dtStr = ev.start_date
          ? ev.start_date + (ev.start_time && ev.start_time !== "00:00" ? " · " + ev.start_time : "")
          : "Date TBA";

        const priceNum = Number(ev.price || 0);
        const priceStr = priceNum > 0
          ? "₹" + priceNum.toLocaleString("en-IN")
          : '<span class="ev-badge ev-badge-success">Free</span>';

        const matchPill = isDup
          ? '<span class="ev-imp-match-pill is-duplicate"><span class="ev-imp-dot"></span> Duplicate · Already Imported</span>'
          : '<span class="ev-imp-match-pill is-fresh"><span class="ev-imp-dot"></span> Fresh · New</span>';

        const srcBadge = '<span class="ev-site-pill">' + self.esc(ev.source_site_domain || ev.source_site_name) + "</span>";
        const isChecked = !!self.importSelectedKeys[ev.item_key];

        html +=
          '<tr class="' + rowClass + '">' +
            '<td class="ev-imp-chk-col"><input type="checkbox" class="ev-imp-row-chk" value="' + self.esc(ev.item_key) + '"' + (isChecked ? " checked" : "") + "></td>" +
            '<td><div class="ev-cell-event">' + thumb + '<div><span class="ev-cell-title">' + self.esc(ev.title) + '</span><span class="ev-cell-sub">' + self.esc(ev.category) + "</span></div></div></td>" +
            "<td>" + srcBadge + "</td>" +
            '<td><span class="ev-cell-title">' + self.esc(dtStr) + '</span><span class="ev-cell-sub">' + self.esc(ev.location || "Location TBA") + "</span></td>" +
            "<td>" + priceStr + "</td>" +
            "<td>" + matchPill + "</td>" +
          "</tr>";
      });
      $body.html(html);
      self.updateImportSelSummary();
    },

    updateImportSelSummary: function () {
      const self = this;
      const items = self.importEventsList || [];
      let selTotal = 0;
      let selFresh = 0;
      let selDup = 0;

      items.forEach(function (ev) {
        if (ev.item_key && self.importSelectedKeys[ev.item_key]) {
          selTotal++;
          if (ev.already_imported) selDup++;
          else selFresh++;
        }
      });

      const visTotal = $(".ev-imp-row-chk").length;
      const visChecked = $(".ev-imp-row-chk:checked").length;
      $("#evImpSelectAll").prop("checked", visTotal > 0 && visChecked === visTotal);

      $("#evImpSelSummary").text(
        selTotal + " selected (" + selFresh + " Fresh, " + selDup + " Duplicate)"
      );
      $("#evWizNext2Btn").prop("disabled", selTotal === 0 || self.isImporting);
    },

    updateImportReview: function () {
      const self = this;
      const items = self.importEventsList || [];
      let selFresh = 0;
      let selDup = 0;

      items.forEach(function (ev) {
        if (ev.item_key && self.importSelectedKeys[ev.item_key]) {
          if (ev.already_imported) selDup++;
          else selFresh++;
        }
      });

      const mode = $('input[name="ev_imp_mode"]:checked').val() || "skip";
      const status = $('input[name="ev_imp_status"]:checked').val() || "keep";

      $("#evImpRevFreshCount").text(selFresh + " Fresh Event" + (selFresh === 1 ? "" : "s"));
      $("#evImpRevDupCount").text(selDup + " Duplicate Event" + (selDup === 1 ? "" : "s"));
      $("#evImpRevDupAction").text(
        mode === "overwrite" ? "Overwrite existing records" : "Skip duplicates safely"
      );

      let srcLabel = "All Linked Parent Sites";
      if (self.importSourceSiteId !== "all") {
        const match = (self.importParentSites || []).filter(function (ps) {
          return String(ps.site_id) === String(self.importSourceSiteId);
        })[0];
        srcLabel = match ? (match.site_name || match.site_domain) : ("Parent #" + self.importSourceSiteId);
      }
      $("#evImpRevSourceText").text(srcLabel);

      const statusLabels = {
        keep: "Keep Parent Status",
        published: "Publish Immediately",
        draft: "Import as Draft",
      };
      $("#evImpRevStatusText").text(statusLabels[status] || "Keep Parent Status");

      const totalSel = selFresh + selDup;
      $("#evImpExecuteBtn").prop("disabled", totalSel === 0 || self.isImporting);
    },

    runImport: function () {
      if (this.isImporting) return;
      const self = this;
      const mode = $('input[name="ev_imp_mode"]:checked').val() || "skip";
      const importStatus = $('input[name="ev_imp_status"]:checked').val() || "keep";

      const itemsPayload = [];
      (self.importEventsList || []).forEach(function (ev) {
        if (ev.item_key && self.importSelectedKeys[ev.item_key]) {
          itemsPayload.push(ev.item_key);
        }
      });

      if (!itemsPayload.length) {
        self.notify("Select Events", "Please select at least one event in Step 2.", "warning");
        return;
      }

      this.isImporting = true;
      const $btn = $("#evImpExecuteBtn");
      $btn.prop("disabled", true);
      $("#evWizBack4Btn").prop("disabled", true);
      $("#evImpExecuteLabel").text("Importing...");

      $.ajax({
        url: "/api/v3/events/import/",
        method: "POST",
        contentType: "application/json",
        data: JSON.stringify({
          source_site_id: self.importSourceSiteId,
          mode: mode,
          import_status: importStatus,
          items: itemsPayload,
        }),
        dataType: "json",
        success: function (res) {
          self.isImporting = false;
          $btn.prop("disabled", false);
          $("#evWizBack4Btn").prop("disabled", false);
          $("#evImpExecuteLabel").text("Start Import");

          if (res && res.status === 200) {
            const d = res.data || {};
            $("#evImpResultTitle").text("Import Complete");
            $("#evImpResultMessage").text(res.message || "Parent events processed successfully.");
            $("#evImpResImported").text(d.imported_count || 0);
            $("#evImpResUpdated").text(d.updated_count || 0);
            $("#evImpResSkipped").text(d.skipped_count || 0);
            $("#evImpResCats").text(d.categories_created || 0);
            $("#evImpStepper .ev-wiz-step-trigger[data-step=\"4\"]").addClass("completed");
            $("#evImpReviewCard").addClass("ev-hidden");
            $("#evImpResultCard").removeClass("ev-hidden");
            self.notify("Import Complete", res.message || "Parent events imported successfully.", "success");
          } else {
            self.notify("Import Error", (res && res.message) || "Unable to import events.", "error");
          }
        },
        error: function (xhr) {
          self.isImporting = false;
          $btn.prop("disabled", false);
          $("#evWizBack4Btn").prop("disabled", false);
          $("#evImpExecuteLabel").text("Start Import");
          const msg = (xhr.responseJSON && xhr.responseJSON.message) || "Network error during import.";
          self.notify("Import Failed", msg, "error");
        },
      });
    },

    bindEventsOnce: function () {
      if (this.delegatedBound) return;
      this.delegatedBound = true;
      const self = this;

      // Overview Period Presets
      $(document).on("click", "#evOverviewPeriodGroup .ev-preset-btn", function () {
        $("#evOverviewPeriodGroup .ev-preset-btn").removeClass("active");
        $(this).addClass("active");
        self.overviewPeriod = $(this).attr("data-period") || "30d";
        self.overviewDateRange = "";
        $("#evOverviewDateRange").val("");
        self.loadOverview();
      });

      $(document).on("click", "#evOverviewRefreshBtn", function () {
        self.loadOverview();
      });

      // Catalog Tabs, Filters & Search
      $(document).on("click", "#evCatalogTabs .ev-tab-btn", function () {
        $("#evCatalogTabs .ev-tab-btn").removeClass("active");
        $(this).addClass("active");
        self.catalogStatus = $(this).attr("data-status") || "all";
        self.catalogPage = 1;
        self.loadCatalog();
      });

      $(document).on("change", "#evCatalogCategoryFilter", function () {
        self.catalogCategoryId = parseInt($(this).val(), 10) || 0;
        self.catalogPage = 1;
        self.loadCatalog();
      });

      $(document).on("input", "#evCatalogSearchInput", function () {
        const val = $(this).val();
        clearTimeout(self.catalogTimer);
        self.catalogTimer = setTimeout(function () {
          self.catalogSearch = val;
          self.catalogPage = 1;
          self.loadCatalog();
        }, 300);
      });

      $(document).on("click", "#evCatalogRefreshBtn", function () {
        self.loadCatalog();
      });

      // Repeatable / Recurring Schedule Controls
      $(document).on("change", "#evFieldRepeatable, #evFieldRepeatFreq", function () {
        self.syncRepeatUi();
      });

      $(document).on("change input", "#evFieldDate, #evFieldRepeatCount, #evFieldRepeatUntil, #evFieldGenerateOccurrences, .ev-weekday-pill input", function () {
        self.updateRepeatPreview();
      });

      // Open visual Time Picker on click anywhere inside time picker box
      $(document).on("click", ".ev-time-picker-input", function (e) {
        e.stopPropagation();
        self.openTimePickerFor($(this));
      });

      $(document).on("click", ".ev-picker-wrap", function (e) {
        if ($(e.target).closest(".ev-picker-clear").length) return;
        const $timeIn = $(this).find(".ev-time-picker-input");
        if ($timeIn.length && e.target !== $timeIn[0]) {
          e.stopPropagation();
          self.openTimePickerFor($timeIn);
        }
      });

      $(document).on("click", ".ev-picker-clear", function (e) {
        e.preventDefault();
        e.stopPropagation();
        const sel = $(this).attr("data-clear-for");
        if (!sel) return;
        if (sel === "#evFieldRepeatUntil") {
          self.setSingleDateValue(sel, "");
          self.updateRepeatPreview();
        } else {
          $(sel).val("").trigger("change");
          self.syncClearButtons();
        }
      });

      // Auto-sync Capacity -> Seats Left when adding new
      $(document).on("input", "#evFieldCapacity", function () {
        if (!$("#evFieldId").val()) {
          $("#evFieldSeatsLeft").val($(this).val());
        }
      });

      // CMS Tabs Switching (General / Inventory / Gallery & SEO / Facebook / Twitter)
      $(document).on("click", ".ev-cms-tabs li button", function () {
        const $li = $(this).closest("li");
        const $ul = $li.closest(".ev-cms-tabs");
        const targetId = $li.attr("data-tab-target");
        $ul.find("li").each(function () {
          const isMe = this === $li[0];
          $(this).toggleClass("active", isMe);
          const tid = $(this).attr("data-tab-target");
          if (tid) $("#" + tid).toggleClass("ev-hidden", !isMe);
        });
        if (targetId) $("#" + targetId).removeClass("ev-hidden");
      });

      // Auto-generate permalink slug & default SEO/Social titles from Event Title
      $(document).on("input", "#evFieldTitle", function () {
        const $slug = $("#evFieldSlug");
        if (!$("#evFieldId").val() && !$slug.data("manual")) {
          const generated = String($(this).val() || "")
            .toLowerCase()
            .replace(/[^a-z0-9]+/g, "-")
            .replace(/^-+|-+$/g, "");
          $slug.val(generated);
        }
        self.syncTitleDefaults();
        self.updateSharePreview();
      });

      $(document).on("input", "#evFieldMetaTitle, #evFieldFbTitle, #evFieldTwTitle", function () {
        const hasText = String($(this).val() || "").trim() !== "";
        $(this).data("manual", hasText);
      });

      $(document).on("input", "#evFieldSlug", function () {
        $(this).data("manual", String($(this).val() || "").trim() !== "");
        self.updateSharePreview();
      });

      $(document).on("input change", "#evFieldHighlight, #evFieldMetaDesc, #evFieldDate, #evFieldStartTime, #evFieldLocation", function () {
        self.updateSharePreview();
      });

      // Common Share Tab & CTA Controls
      $(document).on("input", "#evShareMessageInput", function () {
        $(this).data("manual", String($(this).val() || "").trim() !== "");
      });

      $(document).on("click", "#evShareResetCopyBtn", function () {
        $("#evShareMessageInput").removeData("manual");
        self.updateSharePreview();
      });

      $(document).on("click", "#evShareCtaPills .ev-cta-pill", function () {
        $("#evShareCtaPills .ev-cta-pill").removeClass("active");
        $(this).addClass("active");
        const ctaVal = $(this).attr("data-cta") || "";
        if (ctaVal === "__custom__") {
          $("#evShareCustomCtaWrap").removeClass("ev-hidden");
          $("#evShareCustomCtaInput").focus();
        } else {
          $("#evShareCustomCtaWrap").addClass("ev-hidden");
        }
        $("#evShareMessageInput").removeData("manual");
        self.updateSharePreview();
      });

      $(document).on("input", "#evShareCustomCtaInput", function () {
        if ($("#evShareCtaPills .ev-cta-pill.active").attr("data-cta") !== "__custom__") {
          $("#evShareCtaPills .ev-cta-pill").removeClass("active");
          $("#evShareCustomCtaToggle").addClass("active");
        }
        $("#evShareMessageInput").removeData("manual");
        self.updateSharePreview();
      });

      function applyCustomCtaPill() {
        const val = String($("#evShareCustomCtaInput").val() || "").trim();
        if (!val) {
          self.notify("CTA Required", "Please type a custom CTA first.", "warning");
          $("#evShareCustomCtaInput").focus();
          return;
        }
        let $customSaved = $('#evShareCtaPills .ev-cta-pill[data-custom-saved="1"]');
        if ($customSaved.length) {
          $customSaved.attr("data-cta", val).text(val);
        } else {
          $customSaved = $('<button type="button" class="ev-cta-pill" data-custom-saved="1"></button>')
            .attr("data-cta", val)
            .text(val);
          $("#evShareCustomCtaToggle").before($customSaved);
        }
        $("#evShareCtaPills .ev-cta-pill").removeClass("active");
        $customSaved.addClass("active");
        $("#evShareCustomCtaWrap").addClass("ev-hidden");
        $("#evShareMessageInput").removeData("manual");
        self.updateSharePreview();
      }

      $(document).on("click", "#evShareAddCustomCtaBtn", function () {
        applyCustomCtaPill();
      });

      $(document).on("keydown", "#evShareCustomCtaInput", function (e) {
        if (e.key === "Enter") {
          e.preventDefault();
          applyCustomCtaPill();
        }
      });

      $(document).on("click", "#evShareCopyLinkBtn", function () {
        const $btn = $(this);
        self.copyTextToClipboard(self.getShareUrl(), "Event invitation link copied to clipboard.");
        $btn.find("span").text("Copied!");
        setTimeout(function () {
          $btn.find("span").text("Copy Link");
        }, 1800);
      });

      $(document).on("click", "#evShareCopyInviteBtn", function () {
        const fullText = String($("#evShareMessageInput").val() || "").trim() + "\n" + self.getShareUrl();
        self.copyTextToClipboard(fullText, "Complete event invitation & CTA copied.");
      });

      $(document).on("click", "#evShareWhatsappBtn", function () {
        const fullText = String($("#evShareMessageInput").val() || "").trim() + " " + self.getShareUrl();
        window.open("https://wa.me/?text=" + encodeURIComponent(fullText), "_blank", "noopener");
      });

      $(document).on("click", "#evShareFacebookBtn", function () {
        window.open("https://www.facebook.com/sharer/sharer.php?u=" + encodeURIComponent(self.getShareUrl()), "_blank", "noopener");
      });

      $(document).on("click", "#evShareTwitterBtn", function () {
        const msg = String($("#evShareMessageInput").val() || "").trim();
        window.open("https://twitter.com/intent/tweet?text=" + encodeURIComponent(msg) + "&url=" + encodeURIComponent(self.getShareUrl()), "_blank", "noopener");
      });

      $(document).on("click", "#evShareLinkedinBtn", function () {
        window.open("https://www.linkedin.com/sharing/share-offsite/?url=" + encodeURIComponent(self.getShareUrl()), "_blank", "noopener");
      });

      $(document).on("click", "#evShareEmailBtn", function () {
        const subject = $("#evFieldTitle").val() || "You're Invited!";
        const body = String($("#evShareMessageInput").val() || "").trim() + "\n\nEvent Link: " + self.getShareUrl();
        window.location.href = "mailto:?subject=" + encodeURIComponent(subject) + "&body=" + encodeURIComponent(body);
      });

      // Interactive Tag Chips
      $(document).on("keydown", "#evTagChipInput", function (e) {
        if (e.key === "Enter" || e.key === ",") {
          e.preventDefault();
          const newTag = String($(this).val() || "").replace(/,/g, "").trim();
          if (newTag) {
            const cur = $("#evFieldTags").val();
            self.renderTagChips(cur ? cur + ", " + newTag : newTag);
            $(this).val("");
          }
        }
      });

      $(document).on("click", ".ev-tag-remove", function () {
        const rem = $(this).closest(".ev-tag-chip").attr("data-tag");
        const list = String($("#evFieldTags").val() || "")
          .split(",")
          .map(function (t) { return t.trim(); })
          .filter(function (t) { return t && t !== rem; });
        self.renderTagChips(list.join(", "));
      });

      // Feature / Facebook / Twitter Image Upload Previews & Remove (No URL option)
      $(document).on("change", "#evFieldImage", function () {
        const file = this.files && this.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = function (ev) {
          $("#evFieldRemoveImg").val("0");
          $("#evCoverPreviewImg").attr("src", ev.target.result);
          $("#evCoverPreviewWrap").removeClass("ev-hidden");
          $("#evCoverUploadBox").addClass("ev-hidden");
          self.updateSharePreview();
        };
        reader.readAsDataURL(file);
      });

      $(document).on("click", "#evFeatureRemoveBtn", function () {
        $("#evFieldImage").val("");
        $("#evFieldExistingImg").val("");
        $("#evFieldRemoveImg").val("1");
        $("#evCoverPreviewWrap").addClass("ev-hidden");
        $("#evCoverUploadBox").removeClass("ev-hidden");
        self.updateSharePreview();
      });

      $(document).on("change", "#evFieldFbImage", function () {
        const file = this.files && this.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = function (ev) {
          $("#evFieldRemoveFbImg").val("0");
          $("#evFbPreviewImg").attr("src", ev.target.result);
          $("#evFbPreviewWrap").removeClass("ev-hidden");
          $("#evFbUploadBox").addClass("ev-hidden");
        };
        reader.readAsDataURL(file);
      });

      $(document).on("click", "#evFbRemoveBtn", function () {
        $("#evFieldFbImage").val("");
        $("#evFieldExistingFbImg").val("");
        $("#evFieldRemoveFbImg").val("1");
        $("#evFbPreviewWrap").addClass("ev-hidden");
        $("#evFbUploadBox").removeClass("ev-hidden");
      });

      $(document).on("change", "#evFieldTwImage", function () {
        const file = this.files && this.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = function (ev) {
          $("#evFieldRemoveTwImg").val("0");
          $("#evTwPreviewImg").attr("src", ev.target.result);
          $("#evTwPreviewWrap").removeClass("ev-hidden");
          $("#evTwUploadBox").addClass("ev-hidden");
        };
        reader.readAsDataURL(file);
      });

      $(document).on("click", "#evTwRemoveBtn", function () {
        $("#evFieldTwImage").val("");
        $("#evFieldExistingTwImg").val("");
        $("#evFieldRemoveTwImg").val("1");
        $("#evTwPreviewWrap").addClass("ev-hidden");
        $("#evTwUploadBox").removeClass("ev-hidden");
      });

      // Multi Gallery File Selection & Saved Item Removal
      $(document).on("change", "#evFieldGalleryInput", function () {
        let kept = [];
        try { kept = JSON.parse($("#evFieldKeptGallery").val() || "[]"); } catch (e) {}
        self.renderGalleryPreview(kept, this.files);
      });

      $(document).on("click", ".ev-gallery-remove", function () {
        const idx = parseInt($(this).attr("data-gal-idx"), 10);
        let kept = [];
        try { kept = JSON.parse($("#evFieldKeptGallery").val() || "[]"); } catch (e) {}
        if (!isNaN(idx) && idx >= 0 && idx < kept.length) {
          kept.splice(idx, 1);
        }
        self.renderGalleryPreview(kept, $("#evFieldGalleryInput")[0] ? $("#evFieldGalleryInput")[0].files : null);
      });

      // Publish / Save Draft Form Submission
      $(document).on("click", "#evPublishSubmitBtn", function () {
        $("#evFieldStatus").val("1");
      });

      $(document).on("click", "#evSaveDraftBtn", function () {
        $("#evFieldStatus").val("0");
        $(this).closest("form").trigger("submit");
      });

      $(document).on("submit", "#evEventStandaloneForm", function (e) {
        e.preventDefault();
        self.saveEventForm(this);
      });

      // Event Row Actions (Status / Featured / Delete)
      $(document).on("click", ".ev-btn-toggle-status", function () {
        const id = $(this).attr("data-id");
        const st = $(this).attr("data-status");
        $.post("/api/v3/events/delete/", { id: id, action: "status", status: st }, function (res) {
          if (res && res.status === 200) {
            self.loadCatalog();
          } else {
            self.notify("Error", (res && res.message) || "Status update failed.", "error");
          }
        }, "json");
      });

      $(document).on("click", ".ev-btn-toggle-featured", function () {
        const id = $(this).attr("data-id");
        const feat = $(this).attr("data-featured");
        $.post("/api/v3/events/delete/", { id: id, action: "featured", is_featured: feat }, function (res) {
          if (res && res.status === 200) {
            self.loadCatalog();
          }
        }, "json");
      });

      $(document).on("click", ".ev-btn-delete-event", function () {
        const id = $(this).attr("data-id");
        const title = $(this).attr("data-title") || "this event";
        self.confirmAction("Delete Event?", "Permanently remove \"" + title + "\" and its ticket inventory?", function () {
          $.post("/api/v3/events/delete/", { id: id, action: "delete" }, function (res) {
            if (res && res.status === 200) {
              self.notify("Deleted", "Event removed successfully.", "success");
              self.loadCatalog();
            } else {
              self.notify("Error", (res && res.message) || "Delete failed.", "error");
            }
          }, "json");
        });
      });

      // Categories Handlers
      $(document).on("submit", "#evCategoryForm", function (e) {
        e.preventDefault();
        const payload = {
          action: "save",
          id: $("#evCatId").val(),
          title: $("#evCatTitle").val(),
          slug: $("#evCatSlug").val(),
          parent_id: $("#evCatParent").val(),
          description: $("#evCatDesc").val(),
          status: $("#evCatStatus").val(),
        };
        $.post("/api/v3/events/categories/", payload, function (res) {
          if (res && res.status === 200) {
            self.notify("Saved", res.message || "Category saved.", "success");
            self.resetCategoryForm();
            self.loadCategories($("#evCatSearchInput").val() || "");
          } else {
            self.notify("Error", (res && res.message) || "Could not save category.", "error");
          }
        }, "json");
      });

      $(document).on("click", ".ev-btn-edit-cat", function () {
        try {
          const cat = JSON.parse($(this).attr("data-cat") || "{}");
          $("#evCatId").val(cat.id || "");
          $("#evCatTitle").val(cat.title || "");
          $("#evCatSlug").val(cat.slug || "");
          $("#evCatParent").val(cat.parent_id || 0);
          $("#evCatDesc").val(cat.description || "");
          $("#evCatStatus").val(cat.status ?? 1);
          $("#evCatFormTitle").text("Edit Category");
          $("#evCatCancelEditBtn").removeClass("ev-hidden");
        } catch (err) {}
      });

      $(document).on("click", "#evCatResetBtn, #evCatCancelEditBtn", function () {
        self.resetCategoryForm();
      });

      $(document).on("click", ".ev-btn-del-cat", function () {
        const id = $(this).attr("data-id");
        const title = $(this).attr("data-title") || "this category";
        self.confirmAction("Delete Category?", "Remove \"" + title + "\"?", function () {
          $.post("/api/v3/events/categories/", { action: "delete", id: id }, function (res) {
            if (res && res.status === 200) {
              self.notify("Deleted", "Category removed.", "success");
              self.loadCategories($("#evCatSearchInput").val() || "");
            } else {
              self.notify("Error", (res && res.message) || "Could not delete category.", "error");
            }
          }, "json");
        });
      });

      $(document).on("input", "#evCatSearchInput", function () {
        self.loadCategories($(this).val());
      });

      // Bookings Handlers
      $(document).on("click", "#evBookingsStatusTabs .ev-tab-btn", function () {
        $("#evBookingsStatusTabs .ev-tab-btn").removeClass("active");
        $(this).addClass("active");
        self.bookingsStatus = $(this).attr("data-status") || "all";
        self.bookingsPage = 1;
        self.loadBookings();
      });

      $(document).on("change", "#evBookingsEventFilter", function () {
        self.bookingsEventId = parseInt($(this).val(), 10) || 0;
        self.bookingsPage = 1;
        self.loadBookings();
      });

      $(document).on("input", "#evBookingsSearchInput", function () {
        const val = $(this).val();
        clearTimeout(self.bookingsTimer);
        self.bookingsTimer = setTimeout(function () {
          self.bookingsSearch = val;
          self.bookingsPage = 1;
          self.loadBookings();
        }, 300);
      });

      $(document).on("click", "#evBookingsRefreshBtn", function () {
        self.loadBookings();
      });

      $(document).on("click", ".ev-btn-bk-status", function () {
        const orderId = $(this).attr("data-order-id");
        const st = $(this).attr("data-status");
        $.post("/api/v3/events/bookings/", { order_id: orderId, status: st }, function (res) {
          if (res && res.status === 200) {
            self.loadBookings();
          } else {
            self.notify("Error", (res && res.message) || "Status update failed.", "error");
          }
        }, "json");
      });

      // Payment Gateway Activation Toggle
      $(document).on("change", ".ev-pg-toggle", function () {
        const $cb = $(this);
        const slug = $cb.attr("data-slug");
        const key = $cb.attr("data-key");
        const isActive = $cb.is(":checked") ? 1 : 0;

        $.ajax({
          url: "/api/v3/integration/",
          method: "POST",
          contentType: "application/json",
          data: JSON.stringify({
            plugin_slug: slug,
            toggle_key: key,
            is_active: isActive,
          }),
          dataType: "json",
          success: function (res) {
            if (res && res.status === "success") {
              self.notify("Updated", res.msg || "Payment gateway updated.", "success");
              self.loadPayments();
            } else {
              self.notify("Error", (res && res.msg) || "Could not update payment gateway.", "error");
              self.loadPayments();
            }
          },
          error: function (xhr) {
            const msg = (xhr.responseJSON && xhr.responseJSON.msg) || "Unable to update payment gateway.";
            self.notify("Error", msg, "error");
            self.loadPayments();
          },
        });
      });

      // Pagination Handler
      $(document).on("click", ".ev-pg-btn", function () {
        if ($(this).is(":disabled")) return;
        const page = parseInt($(this).attr("data-page"), 10) || 1;
        const target = $(this).attr("data-target");
        if (target === "catalog") {
          self.catalogPage = page;
          self.loadCatalog();
        } else if (target === "bookings") {
          self.bookingsPage = page;
          self.loadBookings();
        }
      });

      // Parent Site Events Import Wizard Events
      $(document).on("click", "#evImpStepper .ev-wiz-step-trigger", function () {
        const s = Number($(this).data("step"));
        if (s >= 1 && s <= self.importMaxStep) {
          self.goToImportStep(s);
        }
      });

      $(document).on("change", 'input[name="ev_imp_source_site"]', function () {
        self.importSourceSiteId = $(this).val() || "all";
        $("#evImpSourcesGrid .ev-wiz-source-card").removeClass("is-selected");
        $(this).closest(".ev-wiz-source-card").addClass("is-selected");
        self.loadImportEvents(false);
      });

      $(document).on("click", "#evWizNext1Btn", function () {
        self.goToImportStep(2);
      });

      $(document).on("click", "#evWizNext2Btn", function () {
        self.goToImportStep(3);
      });

      $(document).on("click", "#evWizNext3Btn", function () {
        self.goToImportStep(4);
      });

      $(document).on("click", "[data-wiz-prev]", function () {
        const prev = Number($(this).data("wiz-prev"));
        self.goToImportStep(prev);
      });

      $(document).on("click", "#evImpFreshTabs .ev-tab-btn", function () {
        $("#evImpFreshTabs .ev-tab-btn").removeClass("active");
        $(this).addClass("active");
        self.importFreshFilter = $(this).data("fresh-filter") || "all";
        self.renderImportTable();
      });

      $(document).on("input", "#evImpSearchInput", function () {
        const val = $(this).val();
        clearTimeout(self.importTimer);
        self.importTimer = setTimeout(function () {
          self.importSearch = val;
          self.loadImportEvents(true);
        }, 280);
      });

      $(document).on("click", "#evImpPickFreshBtn", function () {
        self.importSelectedKeys = {};
        (self.importEventsList || []).forEach(function (ev) {
          if (!ev.already_imported && ev.item_key) {
            self.importSelectedKeys[ev.item_key] = true;
          }
        });
        self.renderImportTable();
      });

      $(document).on("click", "#evImpPickAllBtn", function () {
        self.getFilteredImportEvents().forEach(function (ev) {
          if (ev.item_key) {
            self.importSelectedKeys[ev.item_key] = true;
          }
        });
        self.renderImportTable();
      });

      $(document).on("click", "#evImpClearSelBtn", function () {
        self.importSelectedKeys = {};
        self.renderImportTable();
      });

      $(document).on("change", "#evImpSelectAll", function () {
        const checked = $(this).is(":checked");
        $(".ev-imp-row-chk").each(function () {
          const k = $(this).val();
          $(this).prop("checked", checked);
          if (checked) self.importSelectedKeys[k] = true;
          else delete self.importSelectedKeys[k];
        });
        self.updateImportSelSummary();
      });

      $(document).on("change", ".ev-imp-row-chk", function () {
        const k = $(this).val();
        if ($(this).is(":checked")) self.importSelectedKeys[k] = true;
        else delete self.importSelectedKeys[k];
        self.updateImportSelSummary();
      });

      $(document).on("change", 'input[name="ev_imp_mode"], input[name="ev_imp_status"]', function () {
        self.syncImportChoiceCards();
        if (self.importStep === 4) {
          self.updateImportReview();
        }
      });

      $(document).on("click", "#evImpRefreshBtn", function () {
        self.loadImportEvents(false);
      });

      $(document).on("click", "#evImpExecuteBtn", function () {
        self.runImport();
      });

      $(document).on("click", "#evImpRestartBtn", function () {
        self.initImport();
      });
    },
  };

  $(document).ready(function () {
    EventsApp.init();
  });

  $(document).on("spa:loaded", function () {
    EventsApp.init();
  });
})(jQuery);
