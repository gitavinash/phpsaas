/**
 * V3 Newsletter Subscribers Controller
 * File: app/dashboard/v3/default/desktop/assets/js/subscribers.js
 */

(function ($) {
  "use strict";

  const V3SubscribersApp = {
    delegatedBound: false,
    status: "all",
    search: "",
    daterange: "",
    rowsCache: [],
    timer: null,

    esc: function (str) {
      return String(str == null ? "" : str)
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#39;");
    },

    notify: function (title, text, icon) {
      if (typeof Swal !== "undefined" && typeof Swal.fire === "function") {
        const brandHex =
          window.getComputedStyle(document.documentElement).getPropertyValue("--brand-700").trim() || "#4f46e5";
        const isV9Plus = Swal.version && parseInt(String(Swal.version).split(".")[0], 10) >= 9;
        const opts = {
          title: title,
          text: text,
          confirmButtonColor: /^#[0-9a-fA-F]{3,8}$/.test(brandHex) ? brandHex : "#4f46e5",
          timer: icon === "success" ? 1800 : undefined,
        };
        opts[isV9Plus ? "icon" : "type"] = icon || "info";
        Swal.fire(opts);
      } else {
        window.alert(title + ": " + text);
      }
    },

    init: function () {
      this.bindEventsOnce();

      if ($("#v3SubscribersListApp").length) {
        this.initListPage();
      } else if ($("#v3SubscribersHubApp").length) {
        this.loadHubStats();
      }
    },

    loadHubStats: function () {
      $.ajax({
        url: "/api/v3/subscribers/",
        method: "GET",
        dataType: "json",
        success: function (res) {
          if (!res || Number(res.status) !== 200 || !res.data || !res.data.kpis) return;
          const k = res.data.kpis;
          $("#sbHubTotal").text(k.total ?? 0);
          $("#sbHubConfirmed").text(k.confirmed ?? 0);
          $("#sbHubPending").text(k.pending ?? 0);
        },
      });
    },

    initListPage: function () {
      const $wrap = $("#v3SubscribersListApp");
      const params = new URLSearchParams(window.location.search);
      let st = params.get("status") || $wrap.attr("data-status") || "all";
      if (st === "0") st = "2";
      this.status = ["1", "2"].includes(st) ? st : "all";

      $("#v3SbStatusTabs .v3-sb-tab").removeClass("is-active");
      $('#v3SbStatusTabs .v3-sb-tab[data-status="' + this.status + '"]').addClass("is-active");

      this.initDateRange();
      this.loadList();
    },

    initDateRange: function () {
      const self = this;
      const $el = $("#v3SbDateRange");
      if (!$el.length || typeof $.fn.daterangepicker !== "function") return;

      try {
        const inst = $el.data("daterangepicker");
        if (inst && typeof inst.remove === "function") inst.remove();
      } catch (_) {}

      $el.daterangepicker({
        autoUpdateInput: false,
        showDropdowns: true,
        locale: { cancelLabel: "Clear", format: "YYYY-MM-DD" },
      });

      $el.off("apply.daterangepicker.v3sb cancel.daterangepicker.v3sb");
      $el.on("apply.daterangepicker.v3sb", function (_, picker) {
        const formatted = picker.startDate.format("YYYY-MM-DD") + " - " + picker.endDate.format("YYYY-MM-DD");
        $(this).val(formatted);
        self.daterange = formatted;
        self.loadList();
      });

      $el.on("cancel.daterangepicker.v3sb", function () {
        $(this).val("");
        self.daterange = "";
        self.loadList();
      });
    },

    loadList: function () {
      const self = this;
      $.ajax({
        url: "/api/v3/subscribers/",
        method: "GET",
        data: {
          status: self.status,
          search: self.search,
          daterange: self.daterange,
        },
        dataType: "json",
        success: function (res) {
          if (!res || Number(res.status) !== 200 || !res.data) return;
          const k = res.data.kpis || {};
          $("#sbKpiTotal").text(k.total ?? 0);
          $("#sbKpiConfirmed").text(k.confirmed ?? 0);
          $("#sbKpiPending").text(k.pending ?? 0);
          $("#sbKpiRecent").text(k.recent ?? 0);
          self.rowsCache = res.data.subscribers || [];
          self.renderRows(self.rowsCache);
        },
        error: function () {
          $("#v3SbTableBody").html('<tr><td colspan="6" class="ev-empty-cell">Failed to load subscribers.</td></tr>');
        },
      });
    },

    renderRows: function (rows) {
      const self = this;
      const $tbody = $("#v3SbTableBody");
      if (!rows || !rows.length) {
        $tbody.html('<tr><td colspan="6" class="ev-empty-cell">No newsletter subscribers found matching your filter.</td></tr>');
        return;
      }

      const html = rows
        .map(function (r, idx) {
          const badgeCls = r.is_confirmed ? "ev-badge-green" : "ev-badge-amber";
          const badgeLbl = r.is_confirmed ? "Confirmed" : "Pending";
          const confirmBtn = r.is_confirmed
            ? ""
            : '<button type="button" class="ev-btn ev-btn-ghost ev-btn-sm v3-sb-confirm-btn" data-id="' + self.esc(r.encoded_id) + '">Confirm</button>';

          return (
            "<tr>" +
              "<td>" + (idx + 1) + "</td>" +
              "<td>" +
                '<span class="v3-sb-email-cell">' +
                  "<span>" + self.esc(r.email) + "</span>" +
                  '<button type="button" class="v3-sb-copy-btn" data-email="' + self.esc(r.email) + '" title="Copy email"><i class="fi fi-rr-copy-alt"></i></button>' +
                "</span>" +
              "</td>" +
              '<td><span class="ev-badge ' + badgeCls + '">' + self.esc(badgeLbl) + "</span></td>" +
              "<td>" + self.esc(r.joined_label) + "</td>" +
              "<td>" + self.esc(r.verified_label) + "</td>" +
              "<td>" +
                '<div class="ev-row-actions">' +
                  confirmBtn +
                  '<button type="button" class="ev-btn ev-btn-danger-sm v3-sb-delete-btn" data-id="' + self.esc(r.encoded_id) + '">Delete</button>' +
                "</div>" +
              "</td>" +
            "</tr>"
          );
        })
        .join("");

      $tbody.html(html);
    },

    exportCsv: function () {
      if (!this.rowsCache || !this.rowsCache.length) {
        this.notify("No Data", "There are no subscribers to export.", "info");
        return;
      }
      const header = ["Email", "Status", "Joined On", "Verified On"];
      const lines = [header.join(",")];
      this.rowsCache.forEach(function (r) {
        const vals = [
          r.email || "",
          r.is_confirmed ? "Confirmed" : "Pending",
          r.joined_label || "",
          r.verified_label || "",
        ].map(function (v) {
          return '"' + String(v).replace(/"/g, '""') + '"';
        });
        lines.push(vals.join(","));
      });
      const blob = new Blob([lines.join("\n")], { type: "text/csv;charset=utf-8;" });
      const url = URL.createObjectURL(blob);
      const a = document.createElement("a");
      a.href = url;
      a.download = "newsletter-subscribers.csv";
      document.body.appendChild(a);
      a.click();
      a.remove();
      URL.revokeObjectURL(url);
    },

    bindEventsOnce: function () {
      if (this.delegatedBound) return;
      this.delegatedBound = true;
      const self = this;

      $(document).on("click.v3Subscribers", "#v3SbStatusTabs .v3-sb-tab", function (e) {
        e.preventDefault();
        $("#v3SbStatusTabs .v3-sb-tab").removeClass("is-active");
        $(this).addClass("is-active");
        self.status = $(this).attr("data-status") || "all";
        self.loadList();
      });

      $(document).on("input.v3Subscribers", "#v3SbSearchInput", function () {
        self.search = ($(this).val() || "").trim();
        clearTimeout(self.timer);
        self.timer = setTimeout(function () {
          self.loadList();
        }, 250);
      });

      $(document).on("click.v3Subscribers", "#v3SbOpenAddBtn", function (e) {
        e.preventDefault();
        $("#v3SbAddCard").removeClass("v3-sb-hidden");
        $("#v3SbAddEmail").trigger("focus");
      });

      $(document).on("click.v3Subscribers", "#v3SbAddCancelBtn", function (e) {
        e.preventDefault();
        $("#v3SbAddCard").addClass("v3-sb-hidden");
        $("#v3SbAddEmail").val("");
      });

      $(document).on("submit.v3Subscribers", "#v3SbAddForm", function (e) {
        e.preventDefault();
        const email = ($("#v3SbAddEmail").val() || "").trim();
        const confirmed = $("#v3SbAddConfirmed").val() || "1";
        if (!email) {
          self.notify("Email Required", "Please enter a subscriber email address.", "warning");
          return;
        }
        const $btn = $("#v3SbAddSubmitBtn");
        $btn.prop("disabled", true).text("Saving...");

        $.ajax({
          url: "/api/v3/subscribers/",
          method: "POST",
          contentType: "application/json",
          data: JSON.stringify({ action: "add", email: email, confirmed: confirmed }),
          dataType: "json",
          success: function (res) {
            $btn.prop("disabled", false).text("Save");
            if (res && Number(res.status) === 200) {
              $("#v3SbAddEmail").val("");
              $("#v3SbAddCard").addClass("v3-sb-hidden");
              self.notify("Added", res.msg || "Subscriber added.", "success");
              self.loadList();
            } else {
              self.notify("Error", (res && res.msg) || "Unable to add subscriber.", "error");
            }
          },
          error: function (xhr) {
            $btn.prop("disabled", false).text("Save");
            const msg = (xhr && xhr.responseJSON && xhr.responseJSON.msg) || "Unable to add subscriber.";
            self.notify("Error", msg, "error");
          },
        });
      });

      $(document).on("click.v3Subscribers", ".v3-sb-copy-btn", function (e) {
        e.preventDefault();
        const email = $(this).attr("data-email") || "";
        const $btn = $(this);
        if (navigator.clipboard && email) {
          navigator.clipboard.writeText(email);
          $btn.find("i").attr("class", "fi fi-rr-check");
          setTimeout(function () {
            $btn.find("i").attr("class", "fi fi-rr-copy-alt");
          }, 1200);
        }
      });

      $(document).on("click.v3Subscribers", ".v3-sb-confirm-btn", function (e) {
        e.preventDefault();
        const id = $(this).attr("data-id");
        $.ajax({
          url: "/api/v3/subscribers/",
          method: "POST",
          contentType: "application/json",
          data: JSON.stringify({ action: "confirm", id: id }),
          dataType: "json",
          success: function (res) {
            if (res && Number(res.status) === 200) {
              self.notify("Confirmed", res.msg || "Subscriber confirmed.", "success");
              self.loadList();
            } else {
              self.notify("Error", (res && res.msg) || "Unable to confirm subscriber.", "error");
            }
          },
          error: function () {
            self.notify("Error", "Unable to confirm subscriber.", "error");
          },
        });
      });

      $(document).on("click.v3Subscribers", ".v3-sb-delete-btn", function (e) {
        e.preventDefault();
        const id = $(this).attr("data-id");
        const runDelete = function () {
          $.ajax({
            url: "/api/v3/subscribers/",
            method: "POST",
            contentType: "application/json",
            data: JSON.stringify({ action: "delete", id: id }),
            dataType: "json",
            success: function (res) {
              if (res && Number(res.status) === 200) {
                self.notify("Deleted", res.msg || "Subscriber deleted.", "success");
                self.loadList();
              } else {
                self.notify("Error", (res && res.msg) || "Delete failed.", "error");
              }
            },
            error: function () {
              self.notify("Error", "Unable to delete subscriber.", "error");
            },
          });
        };

        if (typeof Swal !== "undefined" && typeof Swal.fire === "function") {
          const isV9Plus = Swal.version && parseInt(String(Swal.version).split(".")[0], 10) >= 9;
          const opts = {
            title: "Remove subscriber?",
            text: "This email will be removed from your newsletter list.",
            showCancelButton: true,
            confirmButtonColor: "#e11d48",
            cancelButtonColor: "#64748b",
            confirmButtonText: "Yes, remove",
          };
          opts[isV9Plus ? "icon" : "type"] = "warning";
          Swal.fire(opts).then(function (r) {
            if (r && (r.isConfirmed || r.value)) runDelete();
          });
        } else if (window.confirm("Remove this subscriber?")) {
          runDelete();
        }
      });

      $(document).on("click.v3Subscribers", "#v3SbExportCsvBtn", function (e) {
        e.preventDefault();
        self.exportCsv();
      });
    },
  };

  window.V3SubscribersApp = V3SubscribersApp;

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", function () {
      V3SubscribersApp.init();
    });
  } else {
    V3SubscribersApp.init();
  }

  $(document).on("spa:loaded", function () {
    V3SubscribersApp.init();
  });
})(jQuery);
