/**
 * V3 Policy Add / Edit CMS Controller (Reuses Current Add New Event UI)
 * File: app/dashboard/v3/default/desktop/assets/js/policy-form.js
 */

(function ($) {
  "use strict";

  const V3PolicyFormApp = {
    delegatedBound: false,
    slugEdited: false,
    metaEdited: { meta: false, fb: false, tw: false },
    shareCopyEdited: false,
    selectedShareCta: "Read Policy",
    isSaving: false,

    createApi: "/api/v3/policy/create/",
    updateApi: "/api/v3/policy/update/",
    detailsApi: "/api/v3/policy/details/",

    esc: function (str) {
      return String(str == null ? "" : str)
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#39;");
    },

    slugify: function (val) {
      return String(val || "")
        .toLowerCase()
        .replace(/[^\w\s-]/g, "")
        .trim()
        .replace(/[\s_-]+/g, "-")
        .replace(/^-+|-+$/g, "");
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

      const $app = $("#v3PolicyFormApp");
      if (!$app.length) return;

      const mode = $app.attr("data-mode") || "create";
      let policyId = ($app.attr("data-policy-id") || "").trim();
      if (!policyId && mode === "edit") {
        policyId = (new URLSearchParams(window.location.search).get("id") || "").trim();
      }

      this.slugEdited = mode === "edit";
      this.metaEdited = { meta: mode === "edit", fb: mode === "edit", tw: mode === "edit" };
      this.shareCopyEdited = false;

      if (typeof $.fn.v3Editor === "function") {
        const $desc = $("#policyFieldDesc");
        if ($desc.next(".v3-wysiwyg-wrapper").length) {
          $desc.next(".v3-wysiwyg-wrapper").remove();
          $desc.removeData("v3Editor");
        }
        $desc.v3Editor({
          minHeight: 280,
          placeholder: "Write the full legal policy or terms content...",
        });
      }

      if (mode === "edit" && policyId) {
        this.loadPolicyForEdit(policyId);
      } else {
        this.resetForm();
      }
    },

    resetForm: function () {
      const form = document.getElementById("v3PolicyForm");
      if (form) form.reset();

      $("#policyFieldId").val("");
      $("#policyFieldStatus").val("1");
      $('input[name="policy_visibility_choice"][value="1"]').prop("checked", true);
      $("#policyPublishBtnLabel").text("Publish Policy");
      $("#policyViewLiveLink").addClass("ev-hidden").attr("href", "#");
      $("#policyPermalinkLiveBtn").addClass("ev-hidden").attr("href", "#");

      const ed = $("#policyFieldDesc").data("v3Editor");
      if (ed && typeof ed.setContent === "function") ed.setContent("");

      this.resetMediaBoxes();
      this.updateSharePreview();
    },

    resetMediaBoxes: function () {
      $("#policyFieldRemoveImg").val("0");
      $("#policyFieldRemoveFbImg").val("0");
      $("#policyFieldRemoveTwImg").val("0");

      $("#policyCoverPreviewWrap, #policyFbPreviewWrap, #policyTwPreviewWrap").addClass("ev-hidden");
      $("#policyCoverUploadBox, #policyFbUploadBox, #policyTwUploadBox").removeClass("ev-hidden");
    },

    loadPolicyForEdit: function (encodedId) {
      const self = this;
      $.ajax({
        url: self.detailsApi,
        method: "GET",
        data: { id: encodedId },
        dataType: "json",
        success: function (res) {
          if (!res || res.status !== "success" || !res.policy) {
            self.notify("Not Found", (res && res.msg) || "Unable to load policy details.", "error");
            return;
          }

          const p = res.policy;
          const statusVal = String(p.status === "0" ? "0" : "1");
          $("#policyFieldId").val(p.encoded_id || encodedId);
          $("#policyFieldTitle").val(p.title || "");
          $("#policyFieldSlug").val(p.slug || "");
          $("#policyFieldStatus").val(statusVal);
          $('input[name="policy_visibility_choice"][value="' + statusVal + '"]').prop("checked", true);
          $("#policyPublishBtnLabel").text("Update Policy");

          if (p.full_slug) {
            $("#policyViewLiveLink").attr("href", p.full_slug).removeClass("ev-hidden");
            $("#policyPermalinkLiveBtn").attr("href", p.full_slug).removeClass("ev-hidden");
          }

          $("#policyFieldDesc").val(p.description || "");
          const ed = $("#policyFieldDesc").data("v3Editor");
          if (ed && typeof ed.setContent === "function") {
            ed.setContent(p.description || "");
          }

          $("#policyFieldMetaTitle").val(p.meta_title || p.title || "");
          $("#policyFieldMetaDesc").val(p.meta_description || "");
          $("#policyFieldMetaKey").val(p.meta_keywords || "");
          $("#policyFieldMetaCanonical").val(p.meta_canonical || "");
          $("#policyFieldMetaRobots").val(p.meta_robots || "index, follow");

          $("#policyFieldFbTitle").val(p.fb_title || p.title || "");
          $("#policyFieldFbDesc").val(p.fb_desc || "");
          $("#policyFieldTwTitle").val(p.tw_title || p.title || "");
          $("#policyFieldTwDesc").val(p.tw_desc || "");

          self.metaEdited.meta = !!(p.meta_title && p.meta_title !== p.title);
          self.metaEdited.fb = !!(p.fb_title && p.fb_title !== p.title);
          self.metaEdited.tw = !!(p.tw_title && p.tw_title !== p.title);
          self.slugEdited = true;

          if (p.image_url) {
            $("#policyCoverPreviewImg").attr("src", p.image_url);
            $("#policyCoverPreviewWrap").removeClass("ev-hidden");
            $("#policyCoverUploadBox").addClass("ev-hidden");
          }
          if (p.fb_img) {
            $("#policyFbPreviewImg").attr("src", p.fb_img);
            $("#policyFbPreviewWrap").removeClass("ev-hidden");
            $("#policyFbUploadBox").addClass("ev-hidden");
          }
          if (p.tw_img) {
            $("#policyTwPreviewImg").attr("src", p.tw_img);
            $("#policyTwPreviewWrap").removeClass("ev-hidden");
            $("#policyTwUploadBox").addClass("ev-hidden");
          }

          self.updateSharePreview();
        },
        error: function () {
          self.notify("Error", "Failed to load policy details.", "error");
        },
      });
    },

    updateSharePreview: function () {
      const title = ($("#policyFieldTitle").val() || "").trim() || "Your Policy Title Preview";
      const slug = ($("#policyFieldSlug").val() || "").trim() || this.slugify(title) || "policy-page";
      const origin = window.location.origin || "";
      const fullUrl = origin + "/" + slug + "/";

      const metaDesc = ($("#policyFieldMetaDesc").val() || "").trim();
      const rawBody = ($("#policyFieldDesc").val() || "").replace(/<[^>]+>/g, " ").replace(/\s+/g, " ").trim();
      const summary = metaDesc || (rawBody ? rawBody.slice(0, 140) : "Review our official terms, guidelines, and policy compliance statement.");
      const statusText = $("#policyFieldStatus").val() === "0" ? "Draft Policy" : "Published Policy";

      $("#policySharePreviewTitle").text(title);
      $("#policySharePreviewDesc").text(summary);
      $("#policySharePreviewStatus").text(statusText);
      $("#policyShareUrlInput").val(fullUrl);
      $("#policyShareCtaBadge").html(this.esc(this.selectedShareCta || "Read Policy") + ' <i class="fi fi-rr-arrow-small-right"></i>');

      if ($("#policyFieldSlug").val().trim()) {
        $("#policyShareOpenUrlBtn").attr("href", fullUrl).removeClass("ev-hidden");
      } else {
        $("#policyShareOpenUrlBtn").addClass("ev-hidden");
      }

      const coverSrc = $("#policyCoverPreviewWrap").hasClass("ev-hidden")
        ? ""
        : $("#policyCoverPreviewImg").attr("src") || "";
      if (coverSrc) {
        $("#policySharePreviewThumb").attr("src", coverSrc).removeClass("ev-hidden");
        $("#policySharePreviewThumbFallback").addClass("ev-hidden");
      } else {
        $("#policySharePreviewThumb").addClass("ev-hidden");
        $("#policySharePreviewThumbFallback").removeClass("ev-hidden");
      }

      if (!this.shareCopyEdited) {
        const defaultCopy = title + " — " + (this.selectedShareCta || "Read Policy") + ": " + fullUrl;
        $("#policyShareMessageText").val(defaultCopy);
      }

      const msgText = ($("#policyShareMessageText").val() || "").trim();
      $("#policyShareWaBtn").attr("href", "https://wa.me/?text=" + encodeURIComponent(msgText));
      $("#policyShareFbBtn").attr("href", "https://www.facebook.com/sharer/sharer.php?u=" + encodeURIComponent(fullUrl));
      $("#policyShareTwBtn").attr("href", "https://twitter.com/intent/tweet?text=" + encodeURIComponent(msgText));
      $("#policyShareLiBtn").attr("href", "https://www.linkedin.com/sharing/share-offsite/?url=" + encodeURIComponent(fullUrl));
      $("#policyShareEmailBtn").attr("href", "mailto:?subject=" + encodeURIComponent(title) + "&body=" + encodeURIComponent(msgText));
    },

    submitForm: function (forcedStatus) {
      if (this.isSaving) return;
      const self = this;

      const title = ($("#policyFieldTitle").val() || "").trim();
      if (!title) {
        self.notify("Required Field", "Please enter a policy title.", "warning");
        $("#policyFieldTitle").trigger("focus");
        return;
      }

      const ed = $("#policyFieldDesc").data("v3Editor");
      if (ed && typeof ed.getContent === "function") {
        $("#policyFieldDesc").val(ed.getContent());
      }
      const desc = ($("#policyFieldDesc").val() || "").trim();
      const plainDesc = desc.replace(/<[^>]*>/g, "").trim();
      if (!desc || (!plainDesc && desc.indexOf("<img") === -1 && desc.indexOf("<table") === -1)) {
        self.notify("Required Content", "Please write the policy body content.", "warning");
        return;
      }

      const finalStatus = typeof forcedStatus !== "undefined"
        ? String(forcedStatus)
        : String($("#policyFieldStatus").val() || "1");
      $("#policyFieldStatus").val(finalStatus);
      $('input[name="policy_visibility_choice"][value="' + finalStatus + '"]').prop("checked", true);

      // Default SEO/FB/TW titles to main title if blank
      if (!$("#policyFieldMetaTitle").val().trim()) $("#policyFieldMetaTitle").val(title);
      if (!$("#policyFieldFbTitle").val().trim()) $("#policyFieldFbTitle").val(title);
      if (!$("#policyFieldTwTitle").val().trim()) $("#policyFieldTwTitle").val(title);

      const formEl = document.getElementById("v3PolicyForm");
      const formData = new FormData(formEl);
      formData.set("status", finalStatus);
      formData.set("description", desc);

      const mode = $("#v3PolicyFormApp").attr("data-mode") || "create";
      const isEdit = mode === "edit" && ($("#policyFieldId").val() || "").trim() !== "";
      const targetUrl = isEdit ? self.updateApi : self.createApi;

      this.isSaving = true;
      const $btn = $("#policyPublishSubmitBtn");
      const origHtml = $btn.html();
      $btn.prop("disabled", true).html('<i class="fi fi-rr-spinner"></i> <span>Saving...</span>');

      $.ajax({
        url: targetUrl,
        method: "POST",
        data: formData,
        processData: false,
        contentType: false,
        dataType: "json",
        success: function (res) {
          self.isSaving = false;
          $btn.prop("disabled", false).html(origHtml);

          if (!res || res.status !== "success") {
            self.notify("Save Failed", (res && res.msg) || "Could not save policy.", "error");
            return;
          }

          self.notify("Saved", res.msg || "Policy saved successfully.", "success");
          setTimeout(function () {
            if (window.V3SPA && typeof window.V3SPA.navigate === "function") {
              window.V3SPA.navigate("/dashboard/policy/list/");
            } else {
              window.location.href = "/dashboard/policy/list/";
            }
          }, 800);
        },
        error: function (xhr) {
          self.isSaving = false;
          $btn.prop("disabled", false).html(origHtml);
          let errMsg = "Network or server error while saving policy.";
          try {
            const parsed = JSON.parse(xhr.responseText || "{}");
            if (parsed && parsed.msg) errMsg = parsed.msg;
          } catch (e) {}
          self.notify("Server Error", errMsg, "error");
        },
      });
    },

    bindEventsOnce: function () {
      if (this.delegatedBound) return;
      this.delegatedBound = true;
      const self = this;

      // Digital Marketing tabs
      $(document).on("click.v3Policy", "#policyMarketingTabs li", function (e) {
        e.preventDefault();
        const target = $(this).attr("data-tab-target");
        if (!target) return;
        $("#policyMarketingTabs li").removeClass("active");
        $(this).addClass("active");
        $("#v3PolicyFormApp .ev-tab-panel").addClass("ev-hidden");
        $("#" + target).removeClass("ev-hidden");
        if (target === "policyTabShare") {
          self.updateSharePreview();
        }
      });

      // Title -> auto-slug + auto Meta/FB/TW title
      $(document).on("input.v3Policy", "#policyFieldTitle", function () {
        const title = $(this).val() || "";
        if (!self.slugEdited) {
          $("#policyFieldSlug").val(self.slugify(title));
        }
        if (!self.metaEdited.meta) $("#policyFieldMetaTitle").val(title);
        if (!self.metaEdited.fb) $("#policyFieldFbTitle").val(title);
        if (!self.metaEdited.tw) $("#policyFieldTwTitle").val(title);
        self.updateSharePreview();
      });

      $(document).on("input.v3Policy", "#policyFieldSlug", function () {
        self.slugEdited = ($(this).val() || "").trim() !== "";
        self.updateSharePreview();
      });

      $(document).on("input.v3Policy", "#policyFieldMetaTitle", function () {
        self.metaEdited.meta = ($(this).val() || "").trim() !== "";
      });
      $(document).on("input.v3Policy", "#policyFieldFbTitle", function () {
        self.metaEdited.fb = ($(this).val() || "").trim() !== "";
      });
      $(document).on("input.v3Policy", "#policyFieldTwTitle", function () {
        self.metaEdited.tw = ($(this).val() || "").trim() !== "";
      });

      // Visibility radio sync
      $(document).on("change.v3Policy", 'input[name="policy_visibility_choice"]', function () {
        $("#policyFieldStatus").val($(this).val() || "1");
        self.updateSharePreview();
      });

      // Feature Image preview & removal
      $(document).on("change.v3Policy", "#policyFieldImage", function () {
        const file = this.files && this.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = function (ev) {
          $("#policyFieldRemoveImg").val("0");
          $("#policyCoverPreviewImg").attr("src", ev.target.result);
          $("#policyCoverPreviewWrap").removeClass("ev-hidden");
          $("#policyCoverUploadBox").addClass("ev-hidden");
          self.updateSharePreview();
        };
        reader.readAsDataURL(file);
      });

      $(document).on("click.v3Policy", "#policyFeatureRemoveBtn", function () {
        $("#policyFieldImage").val("");
        $("#policyFieldRemoveImg").val("1");
        $("#policyCoverPreviewImg").attr("src", "");
        $("#policyCoverPreviewWrap").addClass("ev-hidden");
        $("#policyCoverUploadBox").removeClass("ev-hidden");
        self.updateSharePreview();
      });

      // Facebook & Twitter share images
      $(document).on("change.v3Policy", "#policyFieldFbImage", function () {
        const file = this.files && this.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = function (ev) {
          $("#policyFieldRemoveFbImg").val("0");
          $("#policyFbPreviewImg").attr("src", ev.target.result);
          $("#policyFbPreviewWrap").removeClass("ev-hidden");
          $("#policyFbUploadBox").addClass("ev-hidden");
        };
        reader.readAsDataURL(file);
      });

      $(document).on("click.v3Policy", "#policyFbRemoveBtn", function () {
        $("#policyFieldFbImage").val("");
        $("#policyFieldRemoveFbImg").val("1");
        $("#policyFbPreviewImg").attr("src", "");
        $("#policyFbPreviewWrap").addClass("ev-hidden");
        $("#policyFbUploadBox").removeClass("ev-hidden");
      });

      $(document).on("change.v3Policy", "#policyFieldTwImage", function () {
        const file = this.files && this.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = function (ev) {
          $("#policyFieldRemoveTwImg").val("0");
          $("#policyTwPreviewImg").attr("src", ev.target.result);
          $("#policyTwPreviewWrap").removeClass("ev-hidden");
          $("#policyTwUploadBox").addClass("ev-hidden");
        };
        reader.readAsDataURL(file);
      });

      $(document).on("click.v3Policy", "#policyTwRemoveBtn", function () {
        $("#policyFieldTwImage").val("");
        $("#policyFieldRemoveTwImg").val("1");
        $("#policyTwPreviewImg").attr("src", "");
        $("#policyTwPreviewWrap").addClass("ev-hidden");
        $("#policyTwUploadBox").removeClass("ev-hidden");
      });

      // Common Share CTAs
      $(document).on("click.v3Policy", "#policyShareCtaChips .ev-cta-pill:not(#policyShareCustomCtaToggle)", function (e) {
        e.preventDefault();
        $("#policyShareCtaChips .ev-cta-pill").removeClass("active");
        $(this).addClass("active");
        self.selectedShareCta = $(this).attr("data-cta") || "Read Policy";
        $("#policyShareCustomCtaWrap").addClass("ev-hidden");
        self.updateSharePreview();
      });

      $(document).on("click.v3Policy", "#policyShareCustomCtaToggle", function (e) {
        e.preventDefault();
        $("#policyShareCustomCtaWrap").toggleClass("ev-hidden");
        if (!$("#policyShareCustomCtaWrap").hasClass("ev-hidden")) {
          $("#policyShareCustomCtaInput").trigger("focus");
        }
      });

      $(document).on("click.v3Policy", "#policyShareAddCustomCtaBtn", function (e) {
        e.preventDefault();
        const custom = ($("#policyShareCustomCtaInput").val() || "").trim();
        if (!custom) return;
        const $chips = $("#policyShareCtaChips");
        $chips.find(".ev-cta-pill").removeClass("active");
        const $chip = $('<button type="button" class="ev-cta-pill active"></button>')
          .attr("data-cta", custom)
          .text(custom);
        $chip.insertBefore("#policyShareCustomCtaToggle");
        self.selectedShareCta = custom;
        $("#policyShareCustomCtaInput").val("");
        $("#policyShareCustomCtaWrap").addClass("ev-hidden");
        self.updateSharePreview();
      });

      $(document).on("input.v3Policy", "#policyShareMessageText", function () {
        self.shareCopyEdited = true;
        self.updateSharePreview();
      });

      $(document).on("click.v3Policy", "#policyShareResetCopyBtn", function (e) {
        e.preventDefault();
        self.shareCopyEdited = false;
        self.updateSharePreview();
      });

      $(document).on("click.v3Policy", "#policyShareCopyLinkBtn, #policyShareCopyAllBtn", function (e) {
        e.preventDefault();
        const isAll = this.id === "policyShareCopyAllBtn";
        const val = isAll ? $("#policyShareMessageText").val() : $("#policyShareUrlInput").val();
        const $btn = $(this);
        if (navigator.clipboard && val) {
          navigator.clipboard.writeText(val);
          $btn.addClass("is-copied");
          setTimeout(function () {
            $btn.removeClass("is-copied");
          }, 1500);
        }
      });

      // Form submit & Save as Draft
      $(document).on("submit.v3Policy", "#v3PolicyForm", function (e) {
        e.preventDefault();
        self.submitForm();
      });

      $(document).on("click.v3Policy", "#policySaveDraftBtn", function (e) {
        e.preventDefault();
        self.submitForm("0");
      });
    },
  };

  window.V3PolicyForm = V3PolicyFormApp;

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", function () {
      V3PolicyFormApp.init();
    });
  } else {
    V3PolicyFormApp.init();
  }

  $(document).on("spa:loaded", function () {
    V3PolicyFormApp.init();
  });
})(jQuery);
