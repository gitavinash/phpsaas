/**
 * V3 Policies & Legal Terms Directory Controller
 * Path: /app/dashboard/v3/default/desktop/assets/js/policy-list.js
 */

(function (window, $) {
  "use strict";

  const V3PolicyList = {
    delegatedBound: false,
    listApi: "/api/v3/policy/list/",
    deleteApi: "/api/v3/policy/delete/",
    allPolicies: [],
    filteredPolicies: [],
    activeStatus: "",
    searchQuery: "",
    currentPage: 1,
    perPage: 25,
    searchTimer: null,

    init: function () {
      const $root = $("#policyListApp");
      if (!$root.length) return;

      this.currentPage = 1;
      this.perPage = parseInt($("#policyPerPage").val(), 10) || 25;
      this.activeStatus = ($root.attr("data-status") || "").trim();
      if (this.activeStatus === "all") this.activeStatus = "";
      this.searchQuery = "";

      $("#policyStatusTabs .ev-tab-btn").removeClass("active");
      $('#policyStatusTabs .ev-tab-btn[data-status="' + this.activeStatus + '"]').addClass("active");

      this.bindEvents();
      this.fetchPolicies();
    },

    notify: function (title, text, icon) {
      if (window.Swal && typeof window.Swal.fire === "function") {
        const brandHex =
          window.getComputedStyle(document.documentElement).getPropertyValue("--brand-700").trim() || "#4f46e5";
        const isV9Plus = window.Swal.version && parseInt(String(window.Swal.version).split(".")[0], 10) >= 9;
        const opts = {
          title: title,
          text: text,
          confirmButtonColor: /^#[0-9a-fA-F]{3,8}$/.test(brandHex) ? brandHex : "#4f46e5",
          timer: icon === "success" ? 1600 : undefined,
        };
        opts[isV9Plus ? "icon" : "type"] = icon || "info";
        window.Swal.fire(opts);
      } else {
        window.alert(title + ": " + text);
      }
    },

    bindEvents: function () {
      if (this.delegatedBound) return;
      this.delegatedBound = true;
      const self = this;

      // Status Tabs
      $(document).on("click.policyList", "#policyStatusTabs .ev-tab-btn", function (e) {
        e.preventDefault();
        $("#policyStatusTabs .ev-tab-btn").removeClass("active");
        $(this).addClass("active");
        self.activeStatus = $(this).attr("data-status") || "";
        self.currentPage = 1;
        self.applyFilters();
      });

      // Search with debounce
      $(document).on("input.policyList", "#policySearchInput", function () {
        const val = ($(this).val() || "").trim();
        clearTimeout(self.searchTimer);
        self.searchTimer = setTimeout(function () {
          self.searchQuery = val.toLowerCase();
          self.currentPage = 1;
          self.applyFilters();
        }, 180);
      });

      // Reset / Refresh button
      $(document).on("click.policyList", "#btnResetPolicyFilters, #btnRetryPolicyLoad, #btnResetEmptyPolicyFilters", function (e) {
        e.preventDefault();
        const isRetry = this.id === "btnRetryPolicyLoad";
        if (!isRetry) {
          self.activeStatus = "";
          self.searchQuery = "";
          $("#policySearchInput").val("");
          $("#policyStatusTabs .ev-tab-btn").removeClass("active");
          $('#policyStatusTabs .ev-tab-btn[data-status=""]').addClass("active");
        }
        self.currentPage = 1;
        self.fetchPolicies();
      });

      // Rows Per Page
      $(document).on("change.policyList", "#policyPerPage", function () {
        self.perPage = parseInt($(this).val(), 10) || 25;
        self.currentPage = 1;
        self.renderCurrentPage();
      });

      // Pagination Clicks
      $(document).on("click.policyList", "#policyPaginationPages .ev-act-btn", function (e) {
        e.preventDefault();
        const page = parseInt($(this).attr("data-page") || "0", 10);
        if (page > 0 && page !== self.currentPage) {
          self.currentPage = page;
          self.renderCurrentPage();
        }
      });

      // Delete Policy
      $(document).on("click.policyList", ".btn-delete-policy", function (e) {
        e.preventDefault();
        const id = $(this).attr("data-id");
        const title = $(this).attr("data-title") || "this policy";
        self.confirmDeletePolicy(id, title);
      });
    },

    fetchPolicies: function () {
      const self = this;
      const $tbody = $("#policyTableBody");

      $tbody.html('<tr><td colspan="4" class="ev-empty-cell">Loading policies...</td></tr>');

      $.ajax({
        url: self.listApi,
        type: "GET",
        dataType: "json",
        success: function (res) {
          if (res && res.status === "success" && Array.isArray(res.policies)) {
            self.allPolicies = res.policies;
            self.updateKpiCards(res.summary || {});
            self.currentPage = 1;
            self.applyFilters();
          } else {
            self.allPolicies = [];
            self.renderEmptyState();
          }
        },
        error: function () {
          self.allPolicies = [];
          $tbody.html(
            '<tr><td colspan="4" class="ev-empty-cell">' +
              "Failed to load policy records. " +
              '<button type="button" class="ev-act-btn" id="btnRetryPolicyLoad"><i class="fi fi-rr-refresh"></i> Retry</button>' +
            "</td></tr>"
          );
          $("#policyPaginationBar").addClass("ev-hidden");
        },
      });
    },

    updateKpiCards: function (summary) {
      const total = summary.total ?? 0;
      const active = summary.active ?? 0;
      const published = summary.published ?? 0;
      const draft = summary.draft ?? 0;

      $("#statTotalPolicies").text(total);
      $("#statActivePolicies").text(active);
      $("#statPublishedPolicies").text(published);
      $("#statDraftPolicies").text(draft);

      $("#policyTabCountAll").text(total);
      $("#policyTabCountActive").text(active);
      $("#policyTabCountDraft").text(draft);
    },

    applyFilters: function () {
      const self = this;
      let list = self.allPolicies.slice();

      if (self.activeStatus !== "" && self.activeStatus !== "all") {
        list = list.filter(function (p) {
          return String(p.status) === String(self.activeStatus);
        });
      }

      if (self.searchQuery) {
        const q = self.searchQuery;
        list = list.filter(function (p) {
          return (
            (p.title && p.title.toLowerCase().indexOf(q) !== -1) ||
            (p.slug && p.slug.toLowerCase().indexOf(q) !== -1) ||
            (p.excerpt && p.excerpt.toLowerCase().indexOf(q) !== -1)
          );
        });
      }

      self.filteredPolicies = list;
      self.renderCurrentPage();
    },

    renderCurrentPage: function () {
      const self = this;
      const totalItems = self.filteredPolicies.length;
      const totalPages = Math.ceil(totalItems / self.perPage) || 1;

      if (self.currentPage > totalPages) self.currentPage = totalPages;
      if (self.currentPage < 1) self.currentPage = 1;

      const startIdx = (self.currentPage - 1) * self.perPage;
      const endIdx = Math.min(startIdx + self.perPage, totalItems);
      const pageData = self.filteredPolicies.slice(startIdx, endIdx);

      const $tbody = $("#policyTableBody");
      $tbody.empty();

      if (totalItems === 0) {
        self.renderEmptyState();
        return;
      }

      const rowsHtml = pageData
        .map(function (p) {
          return self.buildRowHtml(p);
        })
        .join("");
      $tbody.html(rowsHtml);

      if (totalPages <= 1 && totalItems <= self.perPage) {
        $("#policyPaginationBar").addClass("ev-hidden");
        return;
      }

      const startDisplay = startIdx + 1;
      $("#policyPaginationInfo").text("Showing " + startDisplay + "–" + endIdx + " of " + totalItems + " policies");

      let btnsHtml = "";
      if (self.currentPage > 1) {
        btnsHtml += '<button type="button" class="ev-act-btn" data-page="' + (self.currentPage - 1) + '"><i class="fi fi-rr-angle-left"></i> Prev</button>';
      }
      for (let i = 1; i <= totalPages; i++) {
        if (i === 1 || i === totalPages || (i >= self.currentPage - 1 && i <= self.currentPage + 1)) {
          const isCur = i === self.currentPage;
          const cls = isCur ? "ev-act-btn active" : "ev-act-btn";
          btnsHtml += '<button type="button" class="' + cls + '" data-page="' + i + '">' + i + "</button>";
        }
      }
      if (self.currentPage < totalPages) {
        btnsHtml += '<button type="button" class="ev-act-btn" data-page="' + (self.currentPage + 1) + '">Next <i class="fi fi-rr-angle-right"></i></button>';
      }

      $("#policyPaginationPages").html(btnsHtml);
      $("#policyPaginationBar").removeClass("ev-hidden");
    },

    buildRowHtml: function (p) {
      const isDraft = String(p.status) === "0" || p.status === "inactive" || p.status === "draft";
      const badgeCls = isDraft ? "ev-badge-muted" : "ev-badge-success";
      const badgeLbl = isDraft ? "Draft" : "Published";

      const thumbHtml = p.image_url
        ? '<img src="' + this.escapeHtml(p.image_url) + '" class="ev-thumb" alt="">'
        : '<div class="ev-thumb-placeholder"><i class="fi fi-rr-shield-check"></i></div>';

      const viewBtn = p.public_url && p.public_url !== "#"
        ? '<a href="' + this.escapeHtml(p.public_url) + '" target="_blank" rel="noopener" class="ev-act-btn" title="View live page"><i class="fi fi-rr-eye"></i> View</a>'
        : "";

      return (
        "<tr>" +
          "<td>" +
            '<div class="ev-cell-event">' +
              thumbHtml +
              "<div>" +
                '<a href="' + this.escapeHtml(p.edit_url) + '" class="ev-cell-title">' + this.escapeHtml(p.title) + "</a>" +
                '<span class="ev-cell-sub">' + this.escapeHtml(p.slug || "/") + "</span>" +
              "</div>" +
            "</div>" +
          "</td>" +
          "<td>" + this.escapeHtml(p.published_at || p.created_at || "—") + "</td>" +
          '<td><span class="ev-badge ' + badgeCls + '">' + badgeLbl + "</span></td>" +
          '<td class="ev-text-right">' +
            '<div class="ev-row-actions">' +
              '<a href="' + this.escapeHtml(p.edit_url) + '" class="ev-act-btn"><i class="fi fi-rr-edit"></i> Edit</a>' +
              viewBtn +
              '<button type="button" class="ev-btn ev-btn-danger-sm btn-delete-policy" data-id="' + this.escapeHtml(String(p.id)) + '" data-title="' + this.escapeHtml(p.title) + '">Delete</button>' +
            "</div>" +
          "</td>" +
        "</tr>"
      );
    },

    renderEmptyState: function () {
      const isFiltered = this.searchQuery || this.activeStatus !== "";
      const actionHtml = isFiltered
        ? '<button type="button" id="btnResetEmptyPolicyFilters" class="ev-act-btn"><i class="fi fi-rr-refresh"></i> Reset Filters</button>'
        : '<a href="/dashboard/policy/add/" class="ev-btn ev-btn-primary"><i class="fi fi-rr-add"></i> Add First Policy</a>';

      $("#policyTableBody").html(
        '<tr><td colspan="4" class="ev-empty-cell">' +
          (isFiltered
            ? "No policies match your search criteria. "
            : "No policies created yet. ") +
          actionHtml +
        "</td></tr>"
      );
      $("#policyPaginationBar").addClass("ev-hidden");
    },

    confirmDeletePolicy: function (id, title) {
      const self = this;

      if (window.Swal && typeof window.Swal.fire === "function") {
        const isV9Plus = window.Swal.version && parseInt(String(window.Swal.version).split(".")[0], 10) >= 9;
        const opts = {
          title: "Delete Policy?",
          text: 'Are you sure you want to remove "' + title + '"? This cannot be undone.',
          showCancelButton: true,
          confirmButtonColor: "#e11d48",
          cancelButtonColor: "#64748b",
          confirmButtonText: "Yes, Delete",
          cancelButtonText: "Cancel",
        };
        opts[isV9Plus ? "icon" : "type"] = "warning";
        window.Swal.fire(opts).then(function (result) {
          if (result && (result.isConfirmed || result.value)) {
            self.executeDelete(id);
          }
        });
      } else if (window.confirm('Are you sure you want to delete "' + title + '"?')) {
        self.executeDelete(id);
      }
    },

    executeDelete: function (id) {
      const self = this;
      $.ajax({
        url: self.deleteApi,
        type: "POST",
        data: { id: id },
        dataType: "json",
        success: function (res) {
          if (res && res.status === "success") {
            self.notify("Deleted", res.msg || "Policy deleted successfully.", "success");
            self.fetchPolicies();
          } else {
            self.notify("Error", (res && res.msg) || "Could not delete policy.", "error");
          }
        },
        error: function () {
          self.notify("Error", "Network error while deleting policy.", "error");
        },
      });
    },

    escapeHtml: function (text) {
      if (!text) return "";
      return String(text)
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
    },
  };

  window.V3PolicyList = V3PolicyList;

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", function () {
      V3PolicyList.init();
    });
  } else {
    V3PolicyList.init();
  }

  $(document).on("spa:loaded", function () {
    V3PolicyList.init();
  });
})(window, jQuery);
