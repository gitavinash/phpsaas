/**
 * V3 Coupons Management & Form Controller
 * File: app/dashboard/v3/default/desktop/assets/js/coupons.js
 */

(function ($) {
  "use strict";

  const V3CouponsApp = {
    delegatedBound: false,
    isSubmitting: false,
    addAnotherFlag: false,
    listStatus: "all",
    listSearch: "",
    listTimer: null,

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

      if ($("#v3CouponFormApp").length) {
        this.initFormPage();
      }
      if ($("#v3CouponListApp").length) {
        this.initListPage();
      }
    },

    initFormPage: function () {
      const $wrap = $("#v3CouponFormApp");
      const mode = $wrap.attr("data-mode") || "add";
      const params = new URLSearchParams(window.location.search);
      const couponId = params.get("id") || $wrap.attr("data-coupon-id") || "";

      this.initExpiryPicker();

      if (mode === "edit" && couponId) {
        this.loadCouponDetails(couponId);
      } else {
        this.resetForm();
      }
    },

    initExpiryPicker: function () {
      const self = this;
      const $input = $("#cpExpiryDate");
      if (!$input.length || typeof $.fn.daterangepicker !== "function") return;

      try {
        const inst = $input.data("daterangepicker");
        if (inst && typeof inst.remove === "function") inst.remove();
      } catch (_) {}

      $input.daterangepicker({
        singleDatePicker: true,
        autoUpdateInput: false,
        showDropdowns: true,
        minYear: 2020,
        maxYear: 2050,
        locale: { format: "DD/MM/YYYY", cancelLabel: "Clear" },
      });

      $input.off("apply.daterangepicker.v3cp cancel.daterangepicker.v3cp");
      $input.on("apply.daterangepicker.v3cp", function (_, picker) {
        $(this).val(picker.startDate.format("DD/MM/YYYY"));
        $("#cpLifetimeCheck").prop("checked", false);
        self.syncLifetimeState();
        self.updatePreview();
      });

      $input.on("cancel.daterangepicker.v3cp", function () {
        $(this).val("");
        self.updatePreview();
      });
    },

    resetForm: function () {
      const form = document.getElementById("v3CouponForm");
      if (form) form.reset();

      $("#cpFieldId").val("");
      this.setDiscountType("%");
      this.setPaymentMode("all");
      this.setStatusValue("1");

      $("#cpUnlimitedCheck").prop("checked", true);
      $("#cpLimit").val("0").prop("readonly", true).addClass("is-disabled-field");

      $("#cpLifetimeCheck").prop("checked", false);
      if (typeof moment !== "undefined") {
        $("#cpExpiryDate").val(moment().add(30, "days").format("DD/MM/YYYY"));
      } else {
        $("#cpExpiryDate").val("");
      }
      this.syncLifetimeState();
      this.updatePreview();
    },

    loadCouponDetails: function (encodedId) {
      const self = this;
      $.ajax({
        url: "/api/v3/coupons/",
        method: "GET",
        data: { id: encodedId },
        dataType: "json",
        success: function (res) {
          if (!res || Number(res.status) !== 200 || !res.data || !res.data.coupon) {
            self.notify("Not Found", (res && res.msg) || "Coupon not found.", "error");
            return;
          }
          const c = res.data.coupon;
          $("#cpFieldId").val(c.encoded_id || encodedId);
          $("#cpTitle").val(c.title || "");
          $("#cpCode").val(c.code || "");
          $("#cpDescription").val(c.description || "");
          self.setDiscountType(c.discount_type || "%");
          $("#cpDiscount").val(c.discount > 0 ? c.discount : "");
          $("#cpMaxDiscount").val(c.max_discount > 0 ? c.max_discount : "");
          $("#cpMinCartAmount").val(c.min_cart > 0 ? c.min_cart : "");
          self.setPaymentMode(c.payment_mode || "all");
          self.setStatusValue(String(c.status === 2 ? 2 : 1));

          const limitVal = parseInt(c.limit || 0, 10);
          const isUnlim = limitVal <= 0;
          $("#cpUnlimitedCheck").prop("checked", isUnlim);
          $("#cpLimit")
            .val(limitVal)
            .prop("readonly", isUnlim)
            .toggleClass("is-disabled-field", isUnlim);

          const isLife = !!c.is_lifetime;
          $("#cpLifetimeCheck").prop("checked", isLife);
          $("#cpExpiryDate").val(isLife ? "" : (c.expiry_display || ""));
          self.syncLifetimeState();
          self.updatePreview();
        },
        error: function () {
          self.notify("Error", "Failed to load coupon details.", "error");
        },
      });
    },

    setDiscountType: function (type) {
      const clean = ["%", "₹", "$"].includes(type) ? type : "%";
      $("#cpDiscountType").val(clean);
      $("#cpDiscountUnitBadge").text(clean);

      $("#cpDiscountTypeGroup .v3-cp-type-btn").removeClass("is-active");
      $('#cpDiscountTypeGroup .v3-cp-type-btn[data-type="' + clean + '"]').addClass("is-active");

      const presets = clean === "%" ? [10, 15, 20, 25, 50] : [100, 250, 500, 1000, 2000];
      const html = presets
        .map(function (v) {
          const lbl = clean === "%" ? v + "%" : clean + v;
          return '<button type="button" class="v3-cp-chip" data-val="' + v + '">' + lbl + "</button>";
        })
        .join("");
      $("#cpDiscountPresets").html(html);
      this.updatePreview();
    },

    setPaymentMode: function (mode) {
      const clean = ["all", "online", "cash"].includes(mode) ? mode : "all";
      $("#cpPaymentMode").val(clean);
      $("#cpPaymentModeGroup .v3-cp-pill-btn").removeClass("is-active");
      $('#cpPaymentModeGroup .v3-cp-pill-btn[data-mode="' + clean + '"]').addClass("is-active");
      this.updatePreview();
    },

    setStatusValue: function (statusVal) {
      const clean = String(statusVal) === "2" ? "2" : "1";
      $("#cpStatusInput").val(clean);
      $("#cpStatusGroup .v3-cp-pill-btn").removeClass("is-active");
      $('#cpStatusGroup .v3-cp-pill-btn[data-status="' + clean + '"]').addClass("is-active");
      this.updatePreview();
    },

    syncLifetimeState: function () {
      const isLife = $("#cpLifetimeCheck").is(":checked");
      const $exp = $("#cpExpiryDate");
      $exp.prop("disabled", isLife).toggleClass("is-disabled-field", isLife);
      if (isLife) {
        $exp.val("");
      }
    },

    updatePreview: function () {
      if (!$("#v3CouponFormApp").length) return;

      const title = ($("#cpTitle").val() || "").trim() || "Untitled Coupon Offer";
      const code = (($("#cpCode").val() || "").trim() || "PROMO20").toUpperCase();
      const type = $("#cpDiscountType").val() || "%";
      const val = parseFloat($("#cpDiscount").val() || "0");
      const maxD = parseFloat($("#cpMaxDiscount").val() || "0");
      const minC = parseFloat($("#cpMinCartAmount").val() || "0");
      const mode = $("#cpPaymentMode").val() || "all";
      const status = $("#cpStatusInput").val() || "1";
      const isUnlim = $("#cpUnlimitedCheck").is(":checked");
      const limitVal = parseInt($("#cpLimit").val() || "0", 10);
      const isLife = $("#cpLifetimeCheck").is(":checked");
      const expStr = ($("#cpExpiryDate").val() || "").trim();

      let offerLabel = "PROMO";
      if (val > 0) {
        offerLabel = type === "%" ? val + "% OFF" : type + val + " OFF";
      } else {
        offerLabel = type === "%" ? "0% OFF" : type + "0 OFF";
      }

      $("#cpPrevStatusBadge").text(status === "1" ? "Active Promo" : "Paused / Inactive");
      $("#cpPrevOffer").text(offerLabel);
      $("#cpPrevTitle").text(title);
      $("#cpPrevCode").text(code);
      $("#cpPrevMinCart").text(minC > 0 ? "₹" + minC + "+" : "No minimum");
      $("#cpPrevMaxDisc").text(maxD > 0 ? "Up to ₹" + maxD : "Uncapped");

      const modeMap = { all: "All Methods", online: "Online Only", cash: "Cash / Offline" };
      $("#cpPrevPayMode").text(modeMap[mode] || "All Methods");
      $("#cpPrevLimit").text(isUnlim || limitVal <= 0 ? "Unlimited" : limitVal + " uses");
      $("#cpPrevExpiry").text(isLife ? "Lifetime (No expiry)" : (expStr || "Not set"));
    },

    generatePromoCode: function () {
      const title = ($("#cpTitle").val() || "").replace(/[^a-zA-Z0-9]/g, "").toUpperCase();
      const prefix = title.slice(0, 4) || "SAVE";
      const chars = "ABCDEFGHJKLMNPQRSTUVWXYZ23456789";
      let suffix = "";
      for (let i = 0; i < 4; i++) {
        suffix += chars.charAt(Math.floor(Math.random() * chars.length));
      }
      $("#cpCode").val((prefix + suffix).slice(0, 12));
      this.updatePreview();
    },

    /* ---------------- LIST PAGE ---------------- */
    initListPage: function () {
      const $wrap = $("#v3CouponListApp");
      const params = new URLSearchParams(window.location.search);
      this.listStatus = params.get("status") || $wrap.attr("data-status") || "all";
      $("#cpListStatusTabs .v3-cp-tab").removeClass("is-active");
      $('#cpListStatusTabs .v3-cp-tab[data-status="' + this.listStatus + '"]').addClass("is-active");
      this.loadList();
    },

    loadList: function () {
      const self = this;
      $.ajax({
        url: "/api/v3/coupons/",
        method: "GET",
        data: { status: self.listStatus, search: self.listSearch },
        dataType: "json",
        success: function (res) {
          if (!res || Number(res.status) !== 200 || !res.data) return;
          const k = res.data.kpis || {};
          $("#cpKpiTotal").text(k.total ?? 0);
          $("#cpKpiActive").text(k.active ?? 0);
          $("#cpKpiExpired").text(k.expired ?? 0);
          $("#cpKpiUsed").text(k.total_used ?? 0);
          self.renderListRows(res.data.coupons || []);
        },
        error: function () {
          $("#cpListTableBody").html('<tr><td colspan="8" class="ev-empty-cell">Failed to load coupons.</td></tr>');
        },
      });
    },

    renderListRows: function (rows) {
      const self = this;
      const $tbody = $("#cpListTableBody");
      if (!rows || !rows.length) {
        $tbody.html('<tr><td colspan="8" class="ev-empty-cell">No coupons found matching your filter.</td></tr>');
        return;
      }

      const html = rows
        .map(function (c) {
          const discFmt = c.discount_type === "%" ? c.discount + "%" : c.discount_type + " " + c.discount;
          const minFmt = c.min_cart > 0 ? "₹" + c.min_cart : "—";
          const limitFmt = c.limit > 0 ? c.used + " / " + c.limit : c.used + " / ∞";
          const isActive = Number(c.status) === 1 && !c.is_expired;
          const badgeCls = isActive ? "ev-badge-green" : "ev-badge-amber";
          const badgeLbl = isActive ? "Active" : (c.status === 2 ? "Paused" : "Expired");

          return (
            "<tr>" +
              "<td>" +
                '<span class="v3-cp-list-code-badge">' + self.esc(c.code) + "</span>" +
                '<span class="v3-cp-list-title">' + self.esc(c.title) + "</span>" +
              "</td>" +
              "<td><strong>" + self.esc(discFmt) + "</strong></td>" +
              "<td>" + self.esc(minFmt) + "</td>" +
              "<td>" + self.esc(c.payment_mode.toUpperCase()) + "</td>" +
              "<td>" + self.esc(limitFmt) + "</td>" +
              "<td>" + self.esc(c.expiry_label) + "</td>" +
              '<td><span class="ev-badge ' + badgeCls + '">' + self.esc(badgeLbl) + "</span></td>" +
              "<td>" +
                '<div class="ev-row-actions">' +
                  '<a href="/dashboard/coupon/?type=edit&amp;id=' + self.esc(c.encoded_id) + '" class="ev-btn ev-btn-ghost ev-btn-sm">Edit</a>' +
                  '<button type="button" class="ev-btn ev-btn-danger-sm v3-cp-delete-btn" data-id="' + self.esc(c.encoded_id) + '">Delete</button>' +
                "</div>" +
              "</td>" +
            "</tr>"
          );
        })
        .join("");

      $tbody.html(html);
    },

    bindEventsOnce: function () {
      if (this.delegatedBound) return;
      this.delegatedBound = true;
      const self = this;

      // Force uppercase promo code cleanly
      $(document).on("input.v3Coupons", "#cpCode", function () {
        const cleaned = String($(this).val() || "").toUpperCase().replace(/\s+/g, "");
        if ($(this).val() !== cleaned) {
          $(this).val(cleaned);
        }
        self.updatePreview();
      });

      // Live preview on input
      $(document).on(
        "input.v3Coupons change.v3Coupons",
        "#cpTitle, #cpDescription, #cpDiscount, #cpMaxDiscount, #cpMinCartAmount, #cpLimit, #cpExpiryDate",
        function () {
          self.updatePreview();
        }
      );

      // Generate promo code
      $(document).on("click.v3Coupons", "#cpGenCodeBtn", function (e) {
        e.preventDefault();
        self.generatePromoCode();
      });

      // Discount type cards
      $(document).on("click.v3Coupons", "#cpDiscountTypeGroup .v3-cp-type-btn", function (e) {
        e.preventDefault();
        self.setDiscountType($(this).attr("data-type"));
      });

      // Discount quick chips
      $(document).on("click.v3Coupons", "#cpDiscountPresets .v3-cp-chip", function (e) {
        e.preventDefault();
        $("#cpDiscount").val($(this).attr("data-val"));
        self.updatePreview();
      });

      // Payment mode pills
      $(document).on("click.v3Coupons", "#cpPaymentModeGroup .v3-cp-pill-btn", function (e) {
        e.preventDefault();
        self.setPaymentMode($(this).attr("data-mode"));
      });

      // Status pills
      $(document).on("click.v3Coupons", "#cpStatusGroup .v3-cp-pill-btn", function (e) {
        e.preventDefault();
        self.setStatusValue($(this).attr("data-status"));
      });

      // Unlimited toggle
      $(document).on("change.v3Coupons", "#cpUnlimitedCheck", function () {
        const isUnlim = $(this).is(":checked");
        const $lim = $("#cpLimit");
        $lim.prop("readonly", isUnlim).toggleClass("is-disabled-field", isUnlim);
        if (isUnlim) {
          $lim.val("0");
        } else if (parseInt($lim.val() || "0", 10) <= 0) {
          $lim.val("100").trigger("focus");
        }
        self.updatePreview();
      });

      // Lifetime toggle
      $(document).on("change.v3Coupons", "#cpLifetimeCheck", function () {
        self.syncLifetimeState();
        self.updatePreview();
      });

      // Quick expiry presets
      $(document).on("click.v3Coupons", ".v3-cp-exp-preset", function (e) {
        e.preventDefault();
        const days = parseInt($(this).attr("data-days") || "30", 10);
        if (typeof moment !== "undefined") {
          const target = moment().add(days, "days");
          $("#cpLifetimeCheck").prop("checked", false);
          self.syncLifetimeState();
          $("#cpExpiryDate").val(target.format("DD/MM/YYYY"));
          const inst = $("#cpExpiryDate").data("daterangepicker");
          if (inst) {
            inst.setStartDate(target);
            inst.setEndDate(target);
          }
          self.updatePreview();
        }
      });

      // Copy promo code from preview
      $(document).on("click.v3Coupons", "#cpPrevCopyBtn", function (e) {
        e.preventDefault();
        const txt = $("#cpPrevCode").text().trim();
        if (navigator.clipboard && txt) {
          navigator.clipboard.writeText(txt);
          const $ico = $(this).find("i");
          $ico.attr("class", "fi fi-rr-check");
          setTimeout(function () {
            $ico.attr("class", "fi fi-rr-copy-alt");
          }, 1200);
        }
      });

      // Save & Add Another trigger
      $(document).on("click.v3Coupons", "#v3CpSaveAnotherBtn", function (e) {
        e.preventDefault();
        self.addAnotherFlag = true;
        $("#v3CouponForm").trigger("submit");
      });

      // Form Submit
      $(document).on("submit.v3Coupons", "#v3CouponForm", function (e) {
        e.preventDefault();
        if (self.isSubmitting) return;

        const addAnother = self.addAnotherFlag;
        self.addAnotherFlag = false;

        const payload = {
          action: "save",
          coupon_id: ($("#cpFieldId").val() || "").trim(),
          title: ($("#cpTitle").val() || "").trim(),
          code: ($("#cpCode").val() || "").trim().toUpperCase(),
          description: ($("#cpDescription").val() || "").trim(),
          discountType: $("#cpDiscountType").val() || "%",
          discount: ($("#cpDiscount").val() || "").trim(),
          maxDiscount: ($("#cpMaxDiscount").val() || "0").trim(),
          minCartAmount: ($("#cpMinCartAmount").val() || "0").trim(),
          paymentMode: $("#cpPaymentMode").val() || "all",
          limit: $("#cpUnlimitedCheck").is(":checked") ? "0" : ($("#cpLimit").val() || "0").trim(),
          is_lifetime: $("#cpLifetimeCheck").is(":checked") ? "1" : "0",
          expiryDate: ($("#cpExpiryDate").val() || "").trim(),
          status: $("#cpStatusInput").val() || "1",
        };

        if (!payload.title) {
          self.notify("Title Required", "Please enter a coupon title.", "warning");
          $("#cpTitle").trigger("focus");
          return;
        }
        if (!payload.code) {
          self.notify("Code Required", "Please enter or generate a promo code.", "warning");
          $("#cpCode").trigger("focus");
          return;
        }
        if (!payload.discount || Number(payload.discount) <= 0) {
          self.notify("Discount Required", "Please enter a valid discount amount.", "warning");
          $("#cpDiscount").trigger("focus");
          return;
        }

        const $btn = $("#v3CpSubmitBtn");
        const $lbl = $("#v3CpSubmitLabel");
        const origText = $lbl.text();
        $btn.prop("disabled", true);
        $lbl.text("Saving...");
        self.isSubmitting = true;

        $.ajax({
          url: "/api/v3/coupons/",
          method: "POST",
          contentType: "application/json",
          data: JSON.stringify(payload),
          dataType: "json",
          success: function (res) {
            self.isSubmitting = false;
            $btn.prop("disabled", false);
            $lbl.text(origText);

            if (res && Number(res.status) === 200) {
              self.notify("Success", res.msg || "Coupon saved successfully.", "success");
              if (addAnother) {
                self.resetForm();
                $("#cpTitle").trigger("focus");
              } else {
                const a = document.createElement("a");
                a.href = "/dashboard/coupon/?type=list&status=all";
                document.body.appendChild(a);
                a.click();
                a.remove();
              }
            } else {
              self.notify("Error", (res && res.msg) || "Failed to save coupon.", "error");
            }
          },
          error: function (xhr) {
            self.isSubmitting = false;
            $btn.prop("disabled", false);
            $lbl.text(origText);
            const msg = (xhr && xhr.responseJSON && xhr.responseJSON.msg) || "Unable to save coupon.";
            self.notify("Error", msg, "error");
          },
        });
      });

      // List Tabs & Search & Delete
      $(document).on("click.v3Coupons", "#cpListStatusTabs .v3-cp-tab", function (e) {
        e.preventDefault();
        $("#cpListStatusTabs .v3-cp-tab").removeClass("is-active");
        $(this).addClass("is-active");
        self.listStatus = $(this).attr("data-status") || "all";
        self.loadList();
      });

      $(document).on("input.v3Coupons", "#cpListSearch", function () {
        self.listSearch = ($(this).val() || "").trim();
        clearTimeout(self.listTimer);
        self.listTimer = setTimeout(function () {
          self.loadList();
        }, 250);
      });

      $(document).on("click.v3Coupons", ".v3-cp-delete-btn", function (e) {
        e.preventDefault();
        const encodedId = $(this).attr("data-id");
        const runDelete = function () {
          $.ajax({
            url: "/api/v3/coupons/",
            method: "POST",
            contentType: "application/json",
            data: JSON.stringify({ action: "delete", id: encodedId }),
            dataType: "json",
            success: function (res) {
              if (res && Number(res.status) === 200) {
                self.notify("Deleted", res.msg || "Coupon deleted.", "success");
                self.loadList();
              } else {
                self.notify("Error", (res && res.msg) || "Delete failed.", "error");
              }
            },
            error: function () {
              self.notify("Error", "Unable to delete coupon.", "error");
            },
          });
        };

        if (typeof Swal !== "undefined" && typeof Swal.fire === "function") {
          const isV9Plus = Swal.version && parseInt(String(Swal.version).split(".")[0], 10) >= 9;
          const opts = {
            title: "Delete coupon?",
            text: "Customers will no longer be able to apply this promo code.",
            showCancelButton: true,
            confirmButtonColor: "#e11d48",
            cancelButtonColor: "#64748b",
            confirmButtonText: "Yes, delete",
          };
          opts[isV9Plus ? "icon" : "type"] = "warning";
          Swal.fire(opts).then(function (r) {
            if (r && (r.isConfirmed || r.value)) runDelete();
          });
        } else if (window.confirm("Delete this coupon?")) {
          runDelete();
        }
      });
    },
  };

  window.V3CouponsApp = V3CouponsApp;

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", function () {
      V3CouponsApp.init();
    });
  } else {
    V3CouponsApp.init();
  }

  $(document).on("spa:loaded", function () {
    V3CouponsApp.init();
  });
})(jQuery);
