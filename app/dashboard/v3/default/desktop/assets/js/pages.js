/**
 * V3 Pages Controller (List & Event-Style Add/Edit Page CMS)
 * File: app/dashboard/v3/default/desktop/assets/js/pages.js
 */

(function ($) {
  "use strict";

  const V3PagesApp = {
    delegatedBound: false,
    listStatus: "all",
    listSearch: "",
    listTimer: null,

    slugEdited: false,
    metaEdited: { meta: false, fb: false, tw: false },
    shareCopyEdited: false,
    selectedShareCta: "Explore Page",
    isSaving: false,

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

      if ($("#v3PagesListApp").length) {
        this.initListPage();
      } else if ($("#v3PageFormApp").length) {
        this.initFormPage();
      }
    },

    /* ---------------- PAGES LIST ---------------- */
    initListPage: function () {
      const $wrap = $("#v3PagesListApp");
      const params = new URLSearchParams(window.location.search);
      this.listStatus = params.get("status") || $wrap.attr("data-status") || "all";
      $("#pgStatusTabs .ev-tab-btn").removeClass("active");
      $('#pgStatusTabs .ev-tab-btn[data-status="' + this.listStatus + '"]').addClass("active");
      this.loadPagesList();
    },

    loadPagesList: function () {
      const self = this;
      $.ajax({
        url: "/api/v3/pages/list/",
        method: "GET",
        data: {
          status: self.listStatus,
          search: self.listSearch,
        },
        dataType: "json",
        success: function (res) {
          if (!res || Number(res.status) !== 200 || !res.data) return;
          const k = res.data.kpis || {};
          $("#pgKpiTotal").text(k.total ?? 0);
          $("#pgKpiPublished").text(k.published ?? 0);
          $("#pgKpiDrafts").text(k.drafts ?? 0);
          $("#pgTabCountAll").text(k.total ?? 0);
          $("#pgTabCountPublished").text(k.published ?? 0);
          $("#pgTabCountDraft").text(k.drafts ?? 0);
          self.renderPageRows(res.data.pages || []);
        },
        error: function () {
          $("#pgCatalogBody").html('<tr><td colspan="5" class="ev-empty-cell">Failed to load pages.</td></tr>');
        },
      });
    },

    renderPageRows: function (rows) {
      const self = this;
      const $tbody = $("#pgCatalogBody");
      if (!rows || !rows.length) {
        $tbody.html('<tr><td colspan="5" class="ev-empty-cell">No pages found. Click "Add New Page" to create one.</td></tr>');
        return;
      }

      const html = rows
        .map(function (p) {
          const thumbHtml = p.image
            ? '<img src="' + self.esc(p.image) + '" class="ev-thumb" alt="">'
            : '<div class="ev-thumb-placeholder"><i class="fi fi-rr-document"></i></div>';
          const badgeCls = Number(p.status) === 1 ? "ev-badge-success" : "ev-badge-muted";
          const badgeLbl = Number(p.status) === 1 ? "Published" : "Draft";
          const viewBtn = p.link_url
            ? '<a href="' + self.esc(p.link_url) + '" target="_blank" rel="noopener" class="ev-act-btn" title="View Live"><i class="fi fi-rr-eye"></i> View</a>'
            : "";

          return (
            "<tr>" +
              "<td>" +
                '<div class="ev-cell-event">' +
                  thumbHtml +
                  "<div>" +
                    '<a href="/dashboard/page/?type=edit&editor=true&id=' + self.esc(p.encoded_id) + '" class="ev-cell-title">' + self.esc(p.title) + "</a>" +
                    '<span class="ev-cell-sub">' + self.esc(p.link_url || "/") + "</span>" +
                  "</div>" +
                "</div>" +
              "</td>" +
              "<td>" + self.esc(p.author || "Admin") + "</td>" +
              "<td>" + self.esc(p.published_label) + "</td>" +
              '<td><span class="ev-badge ' + badgeCls + '">' + self.esc(badgeLbl) + "</span></td>" +
              '<td class="ev-text-right">' +
                '<div class="ev-row-actions">' +
                  '<a href="/dashboard/page/?type=edit&editor=true&id=' + self.esc(p.encoded_id) + '" class="ev-act-btn"><i class="fi fi-rr-edit"></i> Edit</a>' +
                  '<a href="/dashboard/page/?type=add&editor=true&duplicate_id=' + self.esc(p.encoded_id) + '" class="ev-act-btn" title="Duplicate Page"><i class="fi fi-rr-copy-alt"></i> Copy</a>' +
                  viewBtn +
                  '<button type="button" class="ev-btn ev-btn-danger-sm v3-pg-delete-btn" data-id="' + self.esc(p.encoded_id) + '">Delete</button>' +
                "</div>" +
              "</td>" +
            "</tr>"
          );
        })
        .join("");

      $tbody.html(html);
    },

    /* ---------------- PAGE ADD / EDIT FORM ---------------- */
    initFormPage: function () {
      const $wrap = $("#v3PageFormApp");
      const mode = $wrap.attr("data-mode") || "create";
      const params = new URLSearchParams(window.location.search);
      const pageId = params.get("id") || $wrap.attr("data-page-id") || "";
      const dupId = params.get("duplicate_id") || $wrap.attr("data-duplicate-id") || "";

      this.slugEdited = mode === "edit";
      this.metaEdited = { meta: mode === "edit", fb: mode === "edit", tw: mode === "edit" };
      this.shareCopyEdited = false;
      this.selectedShareCta = "Explore Page";

      if (typeof $.fn.v3Editor === "function") {
        const $desc = $("#pgFieldDesc");
        if ($desc.next(".v3-wysiwyg-wrapper").length) {
          $desc.next(".v3-wysiwyg-wrapper").remove();
          $desc.removeData("v3Editor");
        }
        $desc.v3Editor({
          minHeight: 280,
          placeholder: "Write the full page content...",
        });
      }

      if (mode === "edit" && pageId) {
        this.loadPageData(pageId, false);
      } else if (dupId) {
        this.loadPageData(dupId, true);
      } else {
        this.resetForm();
      }
    },

    resetForm: function () {
      const form = document.getElementById("v3PageForm");
      if (form) form.reset();

      $("#pgFieldId").val("");
      $("#pgFieldStatus").val("1");
      $('input[name="pg_visibility_choice"][value="1"]').prop("checked", true);
      $("#pgPublishBtnLabel").text("Publish Page");
      $("#pgViewLiveLink, #pgPermalinkLiveBtn").addClass("ev-hidden").attr("href", "#");

      const ed = $("#pgFieldDesc").data("v3Editor");
      if (ed && typeof ed.setContent === "function") ed.setContent("");

      this.resetMediaBoxes();
      this.updateSharePreview();
    },

    resetMediaBoxes: function () {
      $("#pgFieldRemoveImg").val("0");
      $("#pgFieldRemoveFbImg").val("0");
      $("#pgFieldRemoveTwImg").val("0");
      $("#pgCoverPreviewWrap, #pgFbPreviewWrap, #pgTwPreviewWrap").addClass("ev-hidden");
      $("#pgCoverUploadBox, #pgFbUploadBox, #pgTwUploadBox").removeClass("ev-hidden");
    },

    loadPageData: function (encodedId, isDuplicate) {
      const self = this;
      $.ajax({
        url: "/api/v3/pages/list/",
        method: "GET",
        data: { id: encodedId },
        dataType: "json",
        success: function (res) {
          if (!res || Number(res.status) !== 200 || !res.data || !res.data.page) {
            self.notify("Not Found", "Unable to load page details.", "error");
            return;
          }

          const p = res.data.page;
          const title = isDuplicate ? (p.title || "Page") + " (Copy)" : (p.title || "");
          const slug = isDuplicate ? (p.slug ? p.slug + "-copy" : self.slugify(title)) : (p.slug || "");
          const statusVal = String(p.status === 0 ? "0" : "1");

          $("#pgFieldId").val(isDuplicate ? "" : (p.encoded_id || encodedId));
          $("#pgFieldTitle").val(title);
          $("#pgFieldSlug").val(slug);
          $("#pgFieldStatus").val(statusVal);
          $('input[name="pg_visibility_choice"][value="' + statusVal + '"]').prop("checked", true);
          $("#pgPublishBtnLabel").text(isDuplicate ? "Publish Page" : "Update Page");

          if (!isDuplicate && p.full_url) {
            $("#pgViewLiveLink").attr("href", p.full_url).removeClass("ev-hidden");
            $("#pgPermalinkLiveBtn").attr("href", p.full_url).removeClass("ev-hidden");
          }

          $("#pgFieldDesc").val(p.description || "");
          const ed = $("#pgFieldDesc").data("v3Editor");
          if (ed && typeof ed.setContent === "function") {
            ed.setContent(p.description || "");
          }

          $("#pgFieldMetaTitle").val(p.meta_title || title);
          $("#pgFieldMetaDesc").val(p.meta_desc || "");
          $("#pgFieldMetaKey").val(p.meta_key || "");
          $("#pgFieldMetaCanonical").val(isDuplicate ? "" : (p.meta_canonical || ""));
          $("#pgFieldMetaRobots").val(p.meta_robots || "index, follow");

          $("#pgFieldFbTitle").val(p.fb_title || title);
          $("#pgFieldFbDesc").val(p.fb_desc || "");
          $("#pgFieldTwTitle").val(p.tw_title || title);
          $("#pgFieldTwDesc").val(p.tw_desc || "");

          self.metaEdited.meta = !isDuplicate && !!(p.meta_title && p.meta_title !== p.title);
          self.metaEdited.fb = !isDuplicate && !!(p.fb_title && p.fb_title !== p.title);
          self.metaEdited.tw = !isDuplicate && !!(p.tw_title && p.tw_title !== p.title);
          self.slugEdited = !isDuplicate;

          if (!isDuplicate && p.image) {
            $("#pgCoverPreviewImg").attr("src", p.image);
            $("#pgCoverPreviewWrap").removeClass("ev-hidden");
            $("#pgCoverUploadBox").addClass("ev-hidden");
          }
          if (!isDuplicate && p.fb_img) {
            $("#pgFbPreviewImg").attr("src", p.fb_img);
            $("#pgFbPreviewWrap").removeClass("ev-hidden");
            $("#pgFbUploadBox").addClass("ev-hidden");
          }
          if (!isDuplicate && p.tw_img) {
            $("#pgTwPreviewImg").attr("src", p.tw_img);
            $("#pgTwPreviewWrap").removeClass("ev-hidden");
            $("#pgTwUploadBox").addClass("ev-hidden");
          }

          self.updateSharePreview();
        },
        error: function () {
          self.notify("Error", "Failed to load page details.", "error");
        },
      });
    },

    updateSharePreview: function () {
      if (!$("#v3PageFormApp").length) return;
      const title = ($("#pgFieldTitle").val() || "").trim() || "Your Page Title Preview";
      const slug = ($("#pgFieldSlug").val() || "").trim() || this.slugify(title) || "new-page";
      const origin = window.location.origin || "";
      const fullUrl = origin + "/" + slug + "/";

      const metaDesc = ($("#pgFieldMetaDesc").val() || "").trim();
      const rawBody = ($("#pgFieldDesc").val() || "").replace(/<[^>]+>/g, " ").replace(/\s+/g, " ").trim();
      const summary = metaDesc || (rawBody ? rawBody.slice(0, 140) : "Explore this page on our website for complete information.");
      const statusText = $("#pgFieldStatus").val() === "0" ? "Draft Page" : "Website Page";

      $("#pgSharePreviewTitle").text(title);
      $("#pgSharePreviewDesc").text(summary);
      $("#pgSharePreviewStatus").text(statusText);
      $("#pgShareUrlInput").val(fullUrl);
      $("#pgShareCtaBadge").html(this.esc(this.selectedShareCta || "Explore Page") + ' <i class="fi fi-rr-arrow-small-right"></i>');

      if ($("#pgFieldSlug").val().trim()) {
        $("#pgShareOpenUrlBtn").attr("href", fullUrl).removeClass("ev-hidden");
      } else {
        $("#pgShareOpenUrlBtn").addClass("ev-hidden");
      }

      const coverSrc =
        (!$("#pgCoverPreviewWrap").hasClass("ev-hidden") && $("#pgCoverPreviewImg").attr("src")) ||
        (!$("#pgFbPreviewWrap").hasClass("ev-hidden") && $("#pgFbPreviewImg").attr("src")) ||
        "";
      if (coverSrc) {
        $("#pgSharePreviewThumb").attr("src", coverSrc).removeClass("ev-hidden");
        $("#pgSharePreviewThumbFallback").addClass("ev-hidden");
      } else {
        $("#pgSharePreviewThumb").addClass("ev-hidden");
        $("#pgSharePreviewThumbFallback").removeClass("ev-hidden");
      }

      if (!this.shareCopyEdited) {
        const defaultCopy = title + " — " + (this.selectedShareCta || "Explore Page") + ": " + fullUrl;
        $("#pgShareMessageText").val(defaultCopy);
      }

      const msgText = ($("#pgShareMessageText").val() || "").trim();
      $("#pgShareWaBtn").attr("href", "https://wa.me/?text=" + encodeURIComponent(msgText));
      $("#pgShareFbBtn").attr("href", "https://www.facebook.com/sharer/sharer.php?u=" + encodeURIComponent(fullUrl));
      $("#pgShareTwBtn").attr("href", "https://twitter.com/intent/tweet?text=" + encodeURIComponent(msgText));
      $("#pgShareLiBtn").attr("href", "https://www.linkedin.com/sharing/share-offsite/?url=" + encodeURIComponent(fullUrl));
      $("#pgShareEmailBtn").attr("href", "mailto:?subject=" + encodeURIComponent(title) + "&body=" + encodeURIComponent(msgText));
    },

    submitForm: function (forcedStatus) {
      if (this.isSaving) return;
      const self = this;

      const title = ($("#pgFieldTitle").val() || "").trim();
      if (!title) {
        self.notify("Title Required", "Please enter a page title.", "warning");
        $("#pgFieldTitle").trigger("focus");
        return;
      }

      const ed = $("#pgFieldDesc").data("v3Editor");
      if (ed && typeof ed.getContent === "function") {
        $("#pgFieldDesc").val(ed.getContent());
      }

      const finalStatus = typeof forcedStatus !== "undefined"
        ? String(forcedStatus)
        : String($("#pgFieldStatus").val() || "1");
      $("#pgFieldStatus").val(finalStatus);
      $('input[name="pg_visibility_choice"][value="' + finalStatus + '"]').prop("checked", true);

      if (!$("#pgFieldMetaTitle").val().trim()) $("#pgFieldMetaTitle").val(title);
      if (!$("#pgFieldFbTitle").val().trim()) $("#pgFieldFbTitle").val(title);
      if (!$("#pgFieldTwTitle").val().trim()) $("#pgFieldTwTitle").val(title);

      const formEl = document.getElementById("v3PageForm");
      const formData = new FormData(formEl);
      formData.set("status", finalStatus);

      this.isSaving = true;
      const $btn = finalStatus === "0" ? $("#pgSaveDraftBtn") : $("#pgPublishSubmitBtn");
      const origHtml = $btn.html();
      $btn.prop("disabled", true).html('<i class="fi fi-rr-spinner"></i> <span>Saving...</span>');

      $.ajax({
        url: "/api/v3/pages/save/",
        method: "POST",
        data: formData,
        processData: false,
        contentType: false,
        dataType: "json",
        success: function (res) {
          self.isSaving = false;
          $btn.prop("disabled", false).html(origHtml);

          if (!res || Number(res.status) !== 200) {
            self.notify("Save Failed", (res && res.msg) || "Could not save page.", "error");
            return;
          }

          self.notify("Saved", res.msg || "Page saved successfully.", "success");
          setTimeout(function () {
            if (window.V3SPA && typeof window.V3SPA.navigate === "function") {
              window.V3SPA.navigate("/dashboard/page/?type=list");
            } else {
              window.location.href = "/dashboard/page/?type=list";
            }
          }, 700);
        },
        error: function (xhr) {
          self.isSaving = false;
          $btn.prop("disabled", false).html(origHtml);
          let errMsg = "Network error while saving page.";
          try {
            const parsed = JSON.parse(xhr.responseText || "{}");
            if (parsed && parsed.msg) errMsg = parsed.msg;
          } catch (e) {}
          self.notify("Error", errMsg, "error");
        },
      });
    },

    bindEventsOnce: function () {
      if (this.delegatedBound) return;
      this.delegatedBound = true;
      const self = this;

      // List controls
      $(document).on("click.v3Pages", "#pgStatusTabs .ev-tab-btn", function (e) {
        e.preventDefault();
        $("#pgStatusTabs .ev-tab-btn").removeClass("active");
        $(this).addClass("active");
        self.listStatus = $(this).attr("data-status") || "all";
        self.loadPagesList();
      });

      $(document).on("click.v3Pages", "#pgRefreshBtn", function (e) {
        e.preventDefault();
        self.loadPagesList();
      });

      $(document).on("input.v3Pages", "#pgSearchInput", function () {
        self.listSearch = ($(this).val() || "").trim();
        clearTimeout(self.listTimer);
        self.listTimer = setTimeout(function () {
          self.loadPagesList();
        }, 250);
      });

      $(document).on("click.v3Pages", ".v3-pg-delete-btn", function (e) {
        e.preventDefault();
        const encodedId = $(this).attr("data-id");
        const runDelete = function () {
          $.ajax({
            url: "/api/v3/pages/delete/",
            method: "POST",
            data: { id: encodedId },
            dataType: "json",
            success: function (res) {
              if (res && Number(res.status) === 200) {
                self.notify("Deleted", res.msg || "Page deleted.", "success");
                self.loadPagesList();
              } else {
                self.notify("Error", (res && res.msg) || "Delete failed.", "error");
              }
            },
            error: function () {
              self.notify("Error", "Unable to delete page.", "error");
            },
          });
        };

        if (typeof Swal !== "undefined" && typeof Swal.fire === "function") {
          const isV9Plus = Swal.version && parseInt(String(Swal.version).split(".")[0], 10) >= 9;
          const opts = {
            title: "Delete this page?",
            text: "This page will be permanently removed.",
            showCancelButton: true,
            confirmButtonColor: "#e11d48",
            cancelButtonColor: "#64748b",
            confirmButtonText: "Yes, delete",
          };
          opts[isV9Plus ? "icon" : "type"] = "warning";
          Swal.fire(opts).then(function (r) {
            if (r && (r.isConfirmed || r.value)) runDelete();
          });
        } else if (window.confirm("Delete this page?")) {
          runDelete();
        }
      });

      // Marketing tabs
      $(document).on("click.v3Pages", "#pgMarketingTabs li", function (e) {
        e.preventDefault();
        const target = $(this).attr("data-tab-target");
        if (!target) return;
        $("#pgMarketingTabs li").removeClass("active");
        $(this).addClass("active");
        $("#v3PageFormApp .ev-tab-panel").addClass("ev-hidden");
        $("#" + target).removeClass("ev-hidden");
        if (target === "pgTabShare") {
          self.updateSharePreview();
        }
      });

      // Title -> auto-slug + auto Meta/FB/TW titles
      $(document).on("input.v3Pages", "#pgFieldTitle", function () {
        const title = $(this).val() || "";
        if (!self.slugEdited) $("#pgFieldSlug").val(self.slugify(title));
        if (!self.metaEdited.meta) $("#pgFieldMetaTitle").val(title);
        if (!self.metaEdited.fb) $("#pgFieldFbTitle").val(title);
        if (!self.metaEdited.tw) $("#pgFieldTwTitle").val(title);
        self.updateSharePreview();
      });

      $(document).on("input.v3Pages", "#pgFieldSlug", function () {
        self.slugEdited = ($(this).val() || "").trim() !== "";
        self.updateSharePreview();
      });

      $(document).on("input.v3Pages", "#pgFieldMetaTitle", function () {
        self.metaEdited.meta = ($(this).val() || "").trim() !== "";
      });
      $(document).on("input.v3Pages", "#pgFieldFbTitle", function () {
        self.metaEdited.fb = ($(this).val() || "").trim() !== "";
      });
      $(document).on("input.v3Pages", "#pgFieldTwTitle", function () {
        self.metaEdited.tw = ($(this).val() || "").trim() !== "";
      });
      $(document).on("input.v3Pages", "#pgFieldMetaDesc", function () {
        self.updateSharePreview();
      });

      $(document).on("change.v3Pages", 'input[name="pg_visibility_choice"]', function () {
        $("#pgFieldStatus").val($(this).val() || "1");
        self.updateSharePreview();
      });

      // Feature / OG / TW image previews
      $(document).on("change.v3Pages", "#pgFieldImage", function () {
        const file = this.files && this.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = function (ev) {
          $("#pgFieldRemoveImg").val("0");
          $("#pgCoverPreviewImg").attr("src", ev.target.result);
          $("#pgCoverPreviewWrap").removeClass("ev-hidden");
          $("#pgCoverUploadBox").addClass("ev-hidden");
          self.updateSharePreview();
        };
        reader.readAsDataURL(file);
      });

      $(document).on("click.v3Pages", "#pgFeatureRemoveBtn", function () {
        $("#pgFieldImage").val("");
        $("#pgFieldRemoveImg").val("1");
        $("#pgCoverPreviewImg").attr("src", "");
        $("#pgCoverPreviewWrap").addClass("ev-hidden");
        $("#pgCoverUploadBox").removeClass("ev-hidden");
        self.updateSharePreview();
      });

      $(document).on("change.v3Pages", "#pgFieldFbImage", function () {
        const file = this.files && this.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = function (ev) {
          $("#pgFieldRemoveFbImg").val("0");
          $("#pgFbPreviewImg").attr("src", ev.target.result);
          $("#pgFbPreviewWrap").removeClass("ev-hidden");
          $("#pgFbUploadBox").addClass("ev-hidden");
          self.updateSharePreview();
        };
        reader.readAsDataURL(file);
      });

      $(document).on("click.v3Pages", "#pgFbRemoveBtn", function () {
        $("#pgFieldFbImage").val("");
        $("#pgFieldRemoveFbImg").val("1");
        $("#pgFbPreviewImg").attr("src", "");
        $("#pgFbPreviewWrap").addClass("ev-hidden");
        $("#pgFbUploadBox").removeClass("ev-hidden");
        self.updateSharePreview();
      });

      $(document).on("change.v3Pages", "#pgFieldTwImage", function () {
        const file = this.files && this.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = function (ev) {
          $("#pgFieldRemoveTwImg").val("0");
          $("#pgTwPreviewImg").attr("src", ev.target.result);
          $("#pgTwPreviewWrap").removeClass("ev-hidden");
          $("#pgTwUploadBox").addClass("ev-hidden");
        };
        reader.readAsDataURL(file);
      });

      $(document).on("click.v3Pages", "#pgTwRemoveBtn", function () {
        $("#pgFieldTwImage").val("");
        $("#pgFieldRemoveTwImg").val("1");
        $("#pgTwPreviewImg").attr("src", "");
        $("#pgTwPreviewWrap").addClass("ev-hidden");
        $("#pgTwUploadBox").removeClass("ev-hidden");
      });

      // Common Share CTAs
      $(document).on("click.v3Pages", "#pgShareCtaChips .ev-cta-pill:not(#pgShareCustomCtaToggle)", function (e) {
        e.preventDefault();
        $("#pgShareCtaChips .ev-cta-pill").removeClass("active");
        $(this).addClass("active");
        self.selectedShareCta = $(this).attr("data-cta") || "Explore Page";
        $("#pgShareCustomCtaWrap").addClass("ev-hidden");
        self.updateSharePreview();
      });

      $(document).on("click.v3Pages", "#pgShareCustomCtaToggle", function (e) {
        e.preventDefault();
        $("#pgShareCustomCtaWrap").toggleClass("ev-hidden");
        if (!$("#pgShareCustomCtaWrap").hasClass("ev-hidden")) {
          $("#pgShareCustomCtaInput").trigger("focus");
        }
      });

      $(document).on("click.v3Pages", "#pgShareAddCustomCtaBtn", function (e) {
        e.preventDefault();
        const custom = ($("#pgShareCustomCtaInput").val() || "").trim();
        if (!custom) return;
        const $chips = $("#pgShareCtaChips");
        $chips.find(".ev-cta-pill").removeClass("active");
        const $chip = $('<button type="button" class="ev-cta-pill active"></button>').attr("data-cta", custom).text(custom);
        $chip.insertBefore("#pgShareCustomCtaToggle");
        self.selectedShareCta = custom;
        $("#pgShareCustomCtaInput").val("");
        $("#pgShareCustomCtaWrap").addClass("ev-hidden");
        self.updateSharePreview();
      });

      $(document).on("input.v3Pages", "#pgShareMessageText", function () {
        self.shareCopyEdited = true;
        self.updateSharePreview();
      });

      $(document).on("click.v3Pages", "#pgShareResetCopyBtn", function (e) {
        e.preventDefault();
        self.shareCopyEdited = false;
        self.updateSharePreview();
      });

      $(document).on("click.v3Pages", "#pgShareCopyLinkBtn, #pgShareCopyAllBtn", function (e) {
        e.preventDefault();
        const isAll = this.id === "pgShareCopyAllBtn";
        const val = isAll ? $("#pgShareMessageText").val() : $("#pgShareUrlInput").val();
        const $btn = $(this);
        if (navigator.clipboard && val) {
          navigator.clipboard.writeText(val);
          $btn.addClass("is-copied");
          setTimeout(function () {
            $btn.removeClass("is-copied");
          }, 1500);
        }
      });

      $(document).on("submit.v3Pages", "#v3PageForm", function (e) {
        e.preventDefault();
        self.submitForm();
      });

      $(document).on("click.v3Pages", "#pgSaveDraftBtn", function (e) {
        e.preventDefault();
        self.submitForm("0");
      });
    },
  };

  window.V3PagesApp = V3PagesApp;

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", function () {
      V3PagesApp.init();
    });
  } else {
    V3PagesApp.init();
  }

  $(document).on("spa:loaded", function () {
    V3PagesApp.init();
  });
})(jQuery);
