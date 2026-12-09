/**
 * V3 Blog & Editorial Controller (List, Event-Style Add/Edit CMS, Categories)
 * File: app/dashboard/v3/default/desktop/assets/js/blog.js
 */

(function ($) {
  "use strict";

  const V3BlogApp = {
    delegatedBound: false,
    listStatus: "all",
    listCatId: 0,
    listSearch: "",
    listTimer: null,

    catsCache: [],
    slugEdited: false,
    catSlugEdited: false,
    metaEdited: { meta: false, fb: false, tw: false },
    shareCopyEdited: false,
    selectedShareCta: "Read Full Story",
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

      if ($("#v3BlogListApp").length) {
        this.initListPage();
      } else if ($("#v3BlogFormApp").length) {
        this.initFormPage();
      } else if ($("#v3BlogCategoriesApp").length) {
        this.initCategoriesPage();
      }
    },

    /* ---------------- BLOG LIST ---------------- */
    initListPage: function () {
      const $wrap = $("#v3BlogListApp");
      const params = new URLSearchParams(window.location.search);
      this.listStatus = params.get("status") || $wrap.attr("data-status") || "all";
      $("#blogStatusTabs .ev-tab-btn").removeClass("active");
      $('#blogStatusTabs .ev-tab-btn[data-status="' + this.listStatus + '"]').addClass("active");
      this.loadCategoriesForFilter();
      this.loadBlogList();
    },

    loadCategoriesForFilter: function () {
      const self = this;
      $.ajax({
        url: "/api/v3/blog/categories/",
        method: "GET",
        dataType: "json",
        success: function (res) {
          if (!res || Number(res.status) !== 200 || !res.data) return;
          const cats = res.data.categories || [];
          let html = '<option value="0">All Categories</option>';
          cats.forEach(function (c) {
            html += '<option value="' + c.id + '">' + self.esc(c.title) + "</option>";
          });
          $("#blogCategoryFilter").html(html);
        },
      });
    },

    loadBlogList: function () {
      const self = this;
      $.ajax({
        url: "/api/v3/blog/list/",
        method: "GET",
        data: {
          status: self.listStatus,
          category_id: self.listCatId,
          search: self.listSearch,
        },
        dataType: "json",
        success: function (res) {
          if (!res || Number(res.status) !== 200 || !res.data) return;
          const k = res.data.kpis || {};
          $("#blogKpiTotal").text(k.total ?? 0);
          $("#blogKpiPublished").text(k.published ?? 0);
          $("#blogKpiDrafts").text(k.drafts ?? 0);
          $("#blogKpiFeatured").text(k.featured ?? 0);
          $("#blogTabCountAll").text(k.total ?? 0);
          $("#blogTabCountPublished").text(k.published ?? 0);
          $("#blogTabCountDraft").text(k.drafts ?? 0);
          self.renderBlogRows(res.data.posts || []);
        },
        error: function () {
          $("#blogCatalogBody").html('<tr><td colspan="5" class="ev-empty-cell">Failed to load blog posts.</td></tr>');
        },
      });
    },

    renderBlogRows: function (rows) {
      const self = this;
      const $tbody = $("#blogCatalogBody");
      if (!rows || !rows.length) {
        $tbody.html('<tr><td colspan="5" class="ev-empty-cell">No blog posts found. Click "Add New Blog" to write one.</td></tr>');
        return;
      }

      const html = rows
        .map(function (p) {
          const thumbHtml = p.image
            ? '<img src="' + self.esc(p.image) + '" class="ev-thumb" alt="">'
            : '<div class="ev-thumb-placeholder"><i class="fi fi-rr-edit"></i></div>';
          const featPill = Number(p.is_featured) === 1 ? ' <span class="ev-badge ev-badge-warning">Featured</span>' : "";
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
                    '<a href="/dashboard/blog/update/?id=' + self.esc(p.encoded_id) + '" class="ev-cell-title">' + self.esc(p.title) + "</a>" +
                    '<span class="ev-cell-sub">' + self.esc(p.link_url || "") + featPill + "</span>" +
                  "</div>" +
                "</div>" +
              "</td>" +
              '<td><span class="ev-badge ev-badge-info">' + self.esc(p.category_title || "General") + "</span></td>" +
              "<td>" + self.esc(p.published_label) + "</td>" +
              '<td><span class="ev-badge ' + badgeCls + '">' + self.esc(badgeLbl) + "</span></td>" +
              '<td class="ev-text-right">' +
                '<div class="ev-row-actions">' +
                  '<a href="/dashboard/blog/update/?id=' + self.esc(p.encoded_id) + '" class="ev-act-btn"><i class="fi fi-rr-edit"></i> Edit</a>' +
                  viewBtn +
                  '<button type="button" class="ev-btn ev-btn-danger-sm v3-blog-delete-btn" data-id="' + self.esc(p.encoded_id) + '">Delete</button>' +
                "</div>" +
              "</td>" +
            "</tr>"
          );
        })
        .join("");

      $tbody.html(html);
    },

    /* ---------------- BLOG ADD / EDIT FORM ---------------- */
    initFormPage: function () {
      const self = this;
      const $wrap = $("#v3BlogFormApp");
      const mode = $wrap.attr("data-mode") || "create";
      const params = new URLSearchParams(window.location.search);
      const blogId = params.get("id") || $wrap.attr("data-blog-id") || "";

      this.slugEdited = false;
      this.metaEdited = { meta: false, fb: false, tw: false };
      this.shareCopyEdited = false;
      this.selectedShareCta = "Read Full Story";

      if (typeof $.fn.v3Editor === "function") {
        const $desc = $("#blogFieldDesc");
        if ($desc.next(".v3-wysiwyg-wrapper").length) {
          $desc.next(".v3-wysiwyg-wrapper").remove();
          $desc.removeData("v3Editor");
        }
        $desc.v3Editor({
          minHeight: 280,
          placeholder: "Write the full blog article content...",
        });
      }

      this.loadCategoriesRadios(function () {
        if (mode === "edit" && blogId) {
          self.loadBlogForEdit(blogId);
        } else {
          self.resetBlogForm();
        }
      });
    },

    loadCategoriesRadios: function (done) {
      const self = this;
      $.ajax({
        url: "/api/v3/blog/categories/",
        method: "GET",
        dataType: "json",
        success: function (res) {
          const cats = (res && Number(res.status) === 200 && res.data && res.data.categories) ? res.data.categories : [];
          self.catsCache = cats;
          if (!cats.length) {
            $("#blogCatRadioList").html('<p class="ev-cat-empty">No categories created yet.</p>');
          } else {
            const html = cats
              .map(function (c) {
                return (
                  '<label class="ev-cat-radio-item">' +
                    '<input type="radio" name="category_id" value="' + c.id + '">' +
                    "<span>" + self.esc(c.title) + "</span>" +
                  "</label>"
                );
              })
              .join("");
            $("#blogCatRadioList").html(html);
          }
          if (typeof done === "function") done();
        },
        error: function () {
          $("#blogCatRadioList").html('<p class="ev-cat-empty">Unable to load categories.</p>');
          if (typeof done === "function") done();
        },
      });
    },

    resetBlogForm: function () {
      const form = document.getElementById("v3BlogForm");
      if (form) form.reset();

      $("#blogFieldId").val("");
      $("#blogFieldStatus").val("1");
      $("#blogPublishBtnLabel").text("Publish Post");
      $("#blogViewLiveLink").addClass("ev-hidden").attr("href", "#");
      $("#blogPermalinkLiveBtn").addClass("ev-hidden").attr("href", "#");

      const ed = $("#blogFieldDesc").data("v3Editor");
      if (ed && typeof ed.setContent === "function") ed.setContent("");

      this.renderTagChips("");
      this.resetMediaBoxes();
      this.updateSharePreview();
    },

    resetMediaBoxes: function () {
      $("#blogFieldExistingImg").val("");
      $("#blogFieldRemoveImg").val("0");
      $("#blogFieldRemoveFbImg").val("0");
      $("#blogFieldRemoveTwImg").val("0");

      $("#blogCoverPreviewWrap, #blogFbPreviewWrap, #blogTwPreviewWrap").addClass("ev-hidden");
      $("#blogCoverUploadBox, #blogFbUploadBox, #blogTwUploadBox").removeClass("ev-hidden");
    },

    loadBlogForEdit: function (encodedId) {
      const self = this;
      $.ajax({
        url: "/api/v3/blog/list/",
        method: "GET",
        data: { id: encodedId },
        dataType: "json",
        success: function (res) {
          if (!res || Number(res.status) !== 200 || !res.data || !res.data.post) {
            self.notify("Not Found", "Unable to locate this blog post.", "error");
            return;
          }
          const p = res.data.post;
          $("#blogFieldId").val(p.encoded_id || encodedId);
          $("#blogFieldTitle").val(p.title || "");
          $("#blogFieldSlug").val(p.slug || "");
          $("#blogFieldFeatured").prop("checked", Number(p.is_featured) === 1);
          $("#blogFieldStatus").val(String(p.status ?? 1));
          $("#blogPublishBtnLabel").text("Update Post");

          if (p.category_id > 0) {
            $('#blogCatRadioList input[name="category_id"][value="' + p.category_id + '"]').prop("checked", true);
          }

          if (p.full_url) {
            $("#blogViewLiveLink").attr("href", p.full_url).removeClass("ev-hidden");
            $("#blogPermalinkLiveBtn").attr("href", p.full_url).removeClass("ev-hidden");
          }

          $("#blogFieldDesc").val(p.description || "");
          const ed = $("#blogFieldDesc").data("v3Editor");
          if (ed && typeof ed.setContent === "function") {
            ed.setContent(p.description || "");
          }

          $("#blogFieldMetaTitle").val(p.meta_title || p.title || "");
          $("#blogFieldMetaDesc").val(p.meta_desc || "");
          $("#blogFieldMetaKey").val(p.meta_key || "");
          $("#blogFieldMetaCanonical").val(p.meta_canonical || "");
          $("#blogFieldMetaRobots").val(p.meta_robots || "index, follow");

          $("#blogFieldFbTitle").val(p.fb_title || p.title || "");
          $("#blogFieldFbDesc").val(p.fb_desc || "");
          $("#blogFieldTwTitle").val(p.tw_title || p.title || "");
          $("#blogFieldTwDesc").val(p.tw_desc || "");

          self.metaEdited.meta = !!(p.meta_title && p.meta_title !== p.title);
          self.metaEdited.fb = !!(p.fb_title && p.fb_title !== p.title);
          self.metaEdited.tw = !!(p.tw_title && p.tw_title !== p.title);
          self.slugEdited = true;

          self.renderTagChips(p.tags || "");

          if (p.image) {
            $("#blogFieldExistingImg").val(p.image);
            $("#blogCoverPreviewImg").attr("src", p.image);
            $("#blogCoverPreviewWrap").removeClass("ev-hidden");
            $("#blogCoverUploadBox").addClass("ev-hidden");
          }
          if (p.fb_img) {
            $("#blogFbPreviewImg").attr("src", p.fb_img);
            $("#blogFbPreviewWrap").removeClass("ev-hidden");
            $("#blogFbUploadBox").addClass("ev-hidden");
          }
          if (p.tw_img) {
            $("#blogTwPreviewImg").attr("src", p.tw_img);
            $("#blogTwPreviewWrap").removeClass("ev-hidden");
            $("#blogTwUploadBox").addClass("ev-hidden");
          }

          self.updateSharePreview();
        },
        error: function () {
          self.notify("Error", "Failed to load blog details.", "error");
        },
      });
    },

    renderTagChips: function (csv) {
      const self = this;
      const list = String(csv || "")
        .split(",")
        .map(function (t) { return t.trim(); })
        .filter(Boolean);
      const unique = [];
      list.forEach(function (t) {
        if (unique.indexOf(t) === -1) unique.push(t);
      });
      $("#blogFieldTags").val(unique.join(", "));
      const html = unique
        .map(function (t) {
          return '<span class="ev-tag-chip" data-tag="' + self.esc(t) + '">' + self.esc(t) + ' <button type="button" class="blog-tag-remove">&times;</button></span>';
        })
        .join("");
      $("#blogTagChipsWrap").html(html);
    },

    updateSharePreview: function () {
      if (!$("#v3BlogFormApp").length) return;
      const title = ($("#blogFieldTitle").val() || "").trim() || "Your Blog Title Preview";
      const slug = ($("#blogFieldSlug").val() || "").trim() || this.slugify(title);
      const liveHref = $("#blogPermalinkLiveBtn").attr("href");
      const url = (liveHref && liveHref !== "#" && liveHref.startsWith("http"))
        ? liveHref
        : (window.location.origin + (liveHref && liveHref !== "#" ? liveHref : "/" + (slug || "blog-post") + "/"));

      const metaDesc = ($("#blogFieldMetaDesc").val() || "").trim() || "Read the full story and highlights on our blog.";
      const catLabel = ($('#blogCatRadioList input[name="category_id"]:checked').closest("label").find("span").text() || "").trim() || "General";

      $("#blogSharePreviewTitle").text(title);
      $("#blogSharePreviewDesc").text(metaDesc);
      $("#blogSharePreviewCat").text(catLabel);
      $("#blogShareCtaBadge").html(this.esc(this.selectedShareCta || "Read Full Story") + ' <i class="fi fi-rr-arrow-small-right"></i>');
      $("#blogShareUrlInput").val(url);
      $("#blogShareOpenUrlBtn").attr("href", url).removeClass("ev-hidden");

      const previewSrc =
        (!$("#blogCoverPreviewWrap").hasClass("ev-hidden") && $("#blogCoverPreviewImg").attr("src")) ||
        (!$("#blogFbPreviewWrap").hasClass("ev-hidden") && $("#blogFbPreviewImg").attr("src")) ||
        "";

      if (previewSrc) {
        $("#blogSharePreviewThumb").attr("src", previewSrc).removeClass("ev-hidden");
        $("#blogSharePreviewThumbFallback").addClass("ev-hidden");
      } else {
        $("#blogSharePreviewThumb").attr("src", "").addClass("ev-hidden");
        $("#blogSharePreviewThumbFallback").removeClass("ev-hidden");
      }

      if (!this.shareCopyEdited) {
        const msg = title + "\n" + (this.selectedShareCta ? this.selectedShareCta + ": " : "") + url;
        $("#blogShareMessageText").val(msg);
      }

      const finalMsg = ($("#blogShareMessageText").val() || "").trim();
      $("#blogShareWaBtn").attr("href", "https://wa.me/?text=" + encodeURIComponent(finalMsg));
      $("#blogShareFbBtn").attr("href", "https://www.facebook.com/sharer/sharer.php?u=" + encodeURIComponent(url));
      $("#blogShareTwBtn").attr("href", "https://twitter.com/intent/tweet?text=" + encodeURIComponent(title + " " + url));
      $("#blogShareLiBtn").attr("href", "https://www.linkedin.com/sharing/share-offsite/?url=" + encodeURIComponent(url));
      $("#blogShareEmailBtn").attr("href", "mailto:?subject=" + encodeURIComponent(title) + "&body=" + encodeURIComponent(finalMsg));
    },

    submitBlogForm: function (statusOverride) {
      const self = this;
      if (self.isSaving) return;

      const title = ($("#blogFieldTitle").val() || "").trim();
      if (!title) {
        self.notify("Title Required", "Please enter a blog title.", "warning");
        $("#blogFieldTitle").trigger("focus");
        return;
      }

      $("#blogFieldStatus").val(String(statusOverride));
      const ed = $("#blogFieldDesc").data("v3Editor");
      if (ed && typeof ed.getContent === "function") {
        $("#blogFieldDesc").val(ed.getContent());
      }

      const form = document.getElementById("v3BlogForm");
      const formData = new FormData(form);
      formData.set("status", String(statusOverride));

      const $btn = statusOverride === 0 ? $("#blogSaveDraftBtn") : $("#blogPublishSubmitBtn");
      const origHtml = $btn.html();
      $btn.prop("disabled", true).text("Saving...");
      self.isSaving = true;

      $.ajax({
        url: "/api/v3/blog/save/",
        method: "POST",
        data: formData,
        processData: false,
        contentType: false,
        dataType: "json",
        success: function (res) {
          self.isSaving = false;
          $btn.prop("disabled", false).html(origHtml);
          if (res && Number(res.status) === 200) {
            self.notify("Success", res.msg || "Blog post saved successfully.", "success");
            const a = document.createElement("a");
            a.href = "/dashboard/blog/list/";
            document.body.appendChild(a);
            a.click();
            a.remove();
          } else {
            self.notify("Error", (res && res.msg) || "Unable to save blog post.", "error");
          }
        },
        error: function (xhr) {
          self.isSaving = false;
          $btn.prop("disabled", false).html(origHtml);
          const msg = (xhr && xhr.responseJSON && xhr.responseJSON.msg) || "Network error while saving.";
          self.notify("Error", msg, "error");
        },
      });
    },

    /* ---------------- BLOG CATEGORIES ---------------- */
    initCategoriesPage: function () {
      const $wrap = $("#v3BlogCategoriesApp");
      const params = new URLSearchParams(window.location.search);
      const editId = params.get("id") || $wrap.attr("data-edit-cat-id") || "";
      this.catSlugEdited = false;
      this.loadBlogCategories(editId);
    },

    loadBlogCategories: function (editEncodedId) {
      const self = this;
      $.ajax({
        url: "/api/v3/blog/categories/",
        method: "GET",
        dataType: "json",
        success: function (res) {
          if (!res || Number(res.status) !== 200 || !res.data) return;
          self.catsCache = res.data.categories || [];
          self.renderCatParentDropdown();
          self.renderCatTable(self.catsCache);

          if (editEncodedId) {
            const match = self.catsCache.find(function (c) {
              return c.encoded_id === editEncodedId || String(c.id) === String(editEncodedId);
            });
            if (match) self.populateCatForm(match);
          }
        },
        error: function () {
          $("#blogCatTableBody").html('<tr><td colspan="4" class="ev-empty-cell">Failed to load blog categories.</td></tr>');
        },
      });
    },

    renderCatParentDropdown: function () {
      const self = this;
      const curId = parseInt($("#blogCatId").val() || "0", 10);
      let html = '<option value="0">None (Top Level)</option>';
      this.catsCache.forEach(function (c) {
        if (c.id !== curId) {
          html += '<option value="' + c.id + '">' + self.esc(c.title) + "</option>";
        }
      });
      $("#blogCatParent").html(html);
    },

    renderCatTable: function (rows) {
      const self = this;
      const $tbody = $("#blogCatTableBody");
      const query = ($("#blogCatSearchInput").val() || "").toLowerCase().trim();
      const filtered = (rows || []).filter(function (c) {
        if (!query) return true;
        return (c.title + " " + c.slug + " " + c.parent_title).toLowerCase().indexOf(query) !== -1;
      });

      if (!filtered.length) {
        $tbody.html('<tr><td colspan="4" class="ev-empty-cell">No blog categories found.</td></tr>');
        return;
      }

      const html = filtered
        .map(function (c) {
          return (
            "<tr>" +
              "<td>" +
                '<span class="ev-cell-title">' + self.esc(c.title) + "</span>" +
                '<span class="ev-cell-sub">' + self.esc(c.link_url || "") + "</span>" +
              "</td>" +
              "<td>" + self.esc(c.parent_title || "—") + "</td>" +
              '<td><span class="ev-badge ev-badge-info">' + (c.post_count || 0) + "</span></td>" +
              '<td class="ev-text-right">' +
                '<div class="ev-row-actions">' +
                  '<button type="button" class="ev-act-btn v3-bcat-edit-btn" data-id="' + c.id + '"><i class="fi fi-rr-edit"></i> Edit</button>' +
                  '<button type="button" class="ev-btn ev-btn-danger-sm v3-bcat-delete-btn" data-id="' + c.id + '">Delete</button>' +
                "</div>" +
              "</td>" +
            "</tr>"
          );
        })
        .join("");

      $tbody.html(html);
    },

    populateCatForm: function (cat) {
      $("#blogCatFormTitle").text("Edit Category");
      $("#blogCatSubmitLabel").text("Update Category");
      $("#blogCatCancelBtn").removeClass("ev-hidden");
      $("#blogCatId").val(cat.id);
      $("#blogCatTitle").val(cat.title || "");
      $("#blogCatSlug").val(cat.slug || "");
      this.renderCatParentDropdown();
      $("#blogCatParent").val(String(cat.parent_id || 0));
      $("#blogCatDesc").val(cat.description || "");
      this.catSlugEdited = true;
    },

    resetCatForm: function () {
      $("#blogCatFormTitle").text("Add Category");
      $("#blogCatSubmitLabel").text("Save Category");
      $("#blogCatCancelBtn").addClass("ev-hidden");
      $("#v3BlogCatForm")[0].reset();
      $("#blogCatId").val("");
      this.catSlugEdited = false;
      this.renderCatParentDropdown();
    },

    bindEventsOnce: function () {
      if (this.delegatedBound) return;
      this.delegatedBound = true;
      const self = this;

      // Blog list filters & delete
      $(document).on("click.v3Blog", "#blogStatusTabs .ev-tab-btn", function (e) {
        e.preventDefault();
        $("#blogStatusTabs .ev-tab-btn").removeClass("active");
        $(this).addClass("active");
        self.listStatus = $(this).attr("data-status") || "all";
        self.loadBlogList();
      });

      $(document).on("click.v3Blog", "#blogRefreshBtn", function (e) {
        e.preventDefault();
        self.loadBlogList();
      });

      $(document).on("change.v3Blog", "#blogCategoryFilter", function () {
        self.listCatId = parseInt($(this).val() || "0", 10);
        self.loadBlogList();
      });

      $(document).on("input.v3Blog", "#blogSearchInput", function () {
        self.listSearch = ($(this).val() || "").trim();
        clearTimeout(self.listTimer);
        self.listTimer = setTimeout(function () {
          self.loadBlogList();
        }, 250);
      });

      $(document).on("click.v3Blog", ".v3-blog-delete-btn", function (e) {
        e.preventDefault();
        const encodedId = $(this).attr("data-id");
        const runDelete = function () {
          $.ajax({
            url: "/api/v3/blog/delete/",
            method: "POST",
            data: { id: encodedId },
            dataType: "json",
            success: function (res) {
              if (res && Number(res.status) === 200) {
                self.notify("Deleted", res.msg || "Blog post deleted.", "success");
                self.loadBlogList();
              } else {
                self.notify("Error", (res && res.msg) || "Delete failed.", "error");
              }
            },
            error: function () {
              self.notify("Error", "Unable to delete blog post.", "error");
            },
          });
        };

        if (typeof Swal !== "undefined" && typeof Swal.fire === "function") {
          const isV9Plus = Swal.version && parseInt(String(Swal.version).split(".")[0], 10) >= 9;
          const opts = {
            title: "Delete blog post?",
            text: "This post will be permanently removed.",
            showCancelButton: true,
            confirmButtonColor: "#e11d48",
            cancelButtonColor: "#64748b",
            confirmButtonText: "Yes, delete",
          };
          opts[isV9Plus ? "icon" : "type"] = "warning";
          Swal.fire(opts).then(function (r) {
            if (r && (r.isConfirmed || r.value)) runDelete();
          });
        } else if (window.confirm("Delete this blog post?")) {
          runDelete();
        }
      });

      // Form marketing tabs
      $(document).on("click.v3Blog", "#blogMarketingTabs li", function (e) {
        e.preventDefault();
        const target = $(this).attr("data-tab-target");
        if (!target) return;
        $("#blogMarketingTabs li").removeClass("active");
        $(this).addClass("active");
        $("#v3BlogFormApp .ev-tab-panel").addClass("ev-hidden");
        $("#" + target).removeClass("ev-hidden");
        if (target === "blogTabShare") {
          self.updateSharePreview();
        }
      });

      // Title -> auto-slug + auto Meta/FB/TW titles
      $(document).on("input.v3Blog", "#blogFieldTitle", function () {
        const title = $(this).val();
        if (!self.slugEdited) $("#blogFieldSlug").val(self.slugify(title));
        if (!self.metaEdited.meta) $("#blogFieldMetaTitle").val(title);
        if (!self.metaEdited.fb) $("#blogFieldFbTitle").val(title);
        if (!self.metaEdited.tw) $("#blogFieldTwTitle").val(title);
        self.updateSharePreview();
      });

      $(document).on("input.v3Blog", "#blogFieldSlug", function () {
        self.slugEdited = true;
        self.updateSharePreview();
      });

      $(document).on("input.v3Blog", "#blogFieldMetaTitle", function () {
        self.metaEdited.meta = ($(this).val() || "").trim() !== "";
      });
      $(document).on("input.v3Blog", "#blogFieldFbTitle", function () {
        self.metaEdited.fb = ($(this).val() || "").trim() !== "";
      });
      $(document).on("input.v3Blog", "#blogFieldTwTitle", function () {
        self.metaEdited.tw = ($(this).val() || "").trim() !== "";
      });
      $(document).on("input.v3Blog change.v3Blog", '#blogFieldMetaDesc, #blogCatRadioList input[name="category_id"]', function () {
        self.updateSharePreview();
      });

      // Tags chips
      $(document).on("keydown.v3Blog", "#blogTagInput", function (e) {
        if (e.key === "Enter" || e.key === ",") {
          e.preventDefault();
          const newTag = $(this).val().replace(/,/g, "").trim();
          if (newTag) {
            const existing = ($("#blogFieldTags").val() || "").trim();
            self.renderTagChips(existing ? existing + ", " + newTag : newTag);
            $(this).val("");
          }
        }
      });

      $(document).on("click.v3Blog", ".blog-tag-remove", function () {
        const rem = $(this).closest(".ev-tag-chip").attr("data-tag");
        const next = ($("#blogFieldTags").val() || "")
          .split(",")
          .map(function (t) { return t.trim(); })
          .filter(function (t) { return t && t !== rem; });
        self.renderTagChips(next.join(", "));
      });

      // Image previews & remove
      $(document).on("change.v3Blog", "#blogFieldImage", function () {
        const file = this.files && this.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = function (ev) {
          $("#blogFieldRemoveImg").val("0");
          $("#blogCoverPreviewImg").attr("src", ev.target.result);
          $("#blogCoverPreviewWrap").removeClass("ev-hidden");
          $("#blogCoverUploadBox").addClass("ev-hidden");
          self.updateSharePreview();
        };
        reader.readAsDataURL(file);
      });

      $(document).on("click.v3Blog", "#blogFeatureRemoveBtn", function () {
        $("#blogFieldImage").val("");
        $("#blogFieldExistingImg").val("");
        $("#blogFieldRemoveImg").val("1");
        $("#blogCoverPreviewImg").attr("src", "");
        $("#blogCoverPreviewWrap").addClass("ev-hidden");
        $("#blogCoverUploadBox").removeClass("ev-hidden");
        self.updateSharePreview();
      });

      $(document).on("change.v3Blog", "#blogFieldFbImage", function () {
        const file = this.files && this.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = function (ev) {
          $("#blogFieldRemoveFbImg").val("0");
          $("#blogFbPreviewImg").attr("src", ev.target.result);
          $("#blogFbPreviewWrap").removeClass("ev-hidden");
          $("#blogFbUploadBox").addClass("ev-hidden");
          self.updateSharePreview();
        };
        reader.readAsDataURL(file);
      });

      $(document).on("click.v3Blog", "#blogFbRemoveBtn", function () {
        $("#blogFieldFbImage").val("");
        $("#blogFieldRemoveFbImg").val("1");
        $("#blogFbPreviewImg").attr("src", "");
        $("#blogFbPreviewWrap").addClass("ev-hidden");
        $("#blogFbUploadBox").removeClass("ev-hidden");
        self.updateSharePreview();
      });

      $(document).on("change.v3Blog", "#blogFieldTwImage", function () {
        const file = this.files && this.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = function (ev) {
          $("#blogFieldRemoveTwImg").val("0");
          $("#blogTwPreviewImg").attr("src", ev.target.result);
          $("#blogTwPreviewWrap").removeClass("ev-hidden");
          $("#blogTwUploadBox").addClass("ev-hidden");
        };
        reader.readAsDataURL(file);
      });

      $(document).on("click.v3Blog", "#blogTwRemoveBtn", function () {
        $("#blogFieldTwImage").val("");
        $("#blogFieldRemoveTwImg").val("1");
        $("#blogTwPreviewImg").attr("src", "");
        $("#blogTwPreviewWrap").addClass("ev-hidden");
        $("#blogTwUploadBox").removeClass("ev-hidden");
      });

      // Common Share CTAs
      $(document).on("click.v3Blog", "#blogShareCtaChips .ev-cta-pill:not(#blogShareCustomCtaToggle)", function (e) {
        e.preventDefault();
        $("#blogShareCtaChips .ev-cta-pill").removeClass("active");
        $(this).addClass("active");
        self.selectedShareCta = $(this).attr("data-cta") || "Read Full Story";
        $("#blogShareCustomCtaWrap").addClass("ev-hidden");
        self.updateSharePreview();
      });

      $(document).on("click.v3Blog", "#blogShareCustomCtaToggle", function (e) {
        e.preventDefault();
        $("#blogShareCustomCtaWrap").toggleClass("ev-hidden");
        if (!$("#blogShareCustomCtaWrap").hasClass("ev-hidden")) {
          $("#blogShareCustomCtaInput").trigger("focus");
        }
      });

      $(document).on("click.v3Blog", "#blogShareAddCustomCtaBtn", function (e) {
        e.preventDefault();
        const custom = ($("#blogShareCustomCtaInput").val() || "").trim();
        if (!custom) return;
        const $chips = $("#blogShareCtaChips");
        $chips.find(".ev-cta-pill").removeClass("active");
        const $chip = $('<button type="button" class="ev-cta-pill active"></button>').attr("data-cta", custom).text(custom);
        $chip.insertBefore("#blogShareCustomCtaToggle");
        self.selectedShareCta = custom;
        $("#blogShareCustomCtaInput").val("");
        $("#blogShareCustomCtaWrap").addClass("ev-hidden");
        self.updateSharePreview();
      });

      $(document).on("input.v3Blog", "#blogShareMessageText", function () {
        self.shareCopyEdited = true;
        self.updateSharePreview();
      });

      $(document).on("click.v3Blog", "#blogShareResetCopyBtn", function (e) {
        e.preventDefault();
        self.shareCopyEdited = false;
        self.updateSharePreview();
      });

      $(document).on("click.v3Blog", "#blogShareCopyLinkBtn, #blogShareCopyAllBtn", function (e) {
        e.preventDefault();
        const isAll = this.id === "blogShareCopyAllBtn";
        const val = isAll ? $("#blogShareMessageText").val() : $("#blogShareUrlInput").val();
        const $btn = $(this);
        if (navigator.clipboard && val) {
          navigator.clipboard.writeText(val);
          $btn.addClass("is-copied");
          setTimeout(function () {
            $btn.removeClass("is-copied");
          }, 1500);
        }
      });

      // Form submit (Publish vs Draft)
      $(document).on("submit.v3Blog", "#v3BlogForm", function (e) {
        e.preventDefault();
        self.submitBlogForm(1);
      });

      $(document).on("click.v3Blog", "#blogSaveDraftBtn", function (e) {
        e.preventDefault();
        self.submitBlogForm(0);
      });

      // Blog Categories events
      $(document).on("input.v3Blog", "#blogCatTitle", function () {
        if (!self.catSlugEdited) {
          $("#blogCatSlug").val(self.slugify($(this).val()));
        }
      });

      $(document).on("input.v3Blog", "#blogCatSlug", function () {
        self.catSlugEdited = ($(this).val() || "").trim() !== "";
      });

      $(document).on("input.v3Blog", "#blogCatSearchInput", function () {
        self.renderCatTable(self.catsCache);
      });

      $(document).on("click.v3Blog", ".v3-bcat-edit-btn", function (e) {
        e.preventDefault();
        const id = parseInt($(this).attr("data-id") || "0", 10);
        const cat = self.catsCache.find(function (c) { return c.id === id; });
        if (cat) self.populateCatForm(cat);
      });

      $(document).on("click.v3Blog", "#blogCatCancelBtn", function (e) {
        e.preventDefault();
        self.resetCatForm();
      });

      $(document).on("click.v3Blog", ".v3-bcat-delete-btn", function (e) {
        e.preventDefault();
        const id = parseInt($(this).attr("data-id") || "0", 10);
        const runDel = function () {
          $.ajax({
            url: "/api/v3/blog/categories/",
            method: "POST",
            data: { action: "delete", id: id },
            dataType: "json",
            success: function (res) {
              if (res && Number(res.status) === 200) {
                self.notify("Deleted", res.msg || "Category deleted.", "success");
                self.loadBlogCategories("");
              } else {
                self.notify("Error", (res && res.msg) || "Delete failed.", "error");
              }
            },
          });
        };

        if (typeof Swal !== "undefined" && typeof Swal.fire === "function") {
          const isV9Plus = Swal.version && parseInt(String(Swal.version).split(".")[0], 10) >= 9;
          const opts = {
            title: "Delete category?",
            text: "Articles inside this category will become uncategorized.",
            showCancelButton: true,
            confirmButtonColor: "#e11d48",
            cancelButtonColor: "#64748b",
            confirmButtonText: "Yes, delete",
          };
          opts[isV9Plus ? "icon" : "type"] = "warning";
          Swal.fire(opts).then(function (r) {
            if (r && (r.isConfirmed || r.value)) runDel();
          });
        } else if (window.confirm("Delete this blog category?")) {
          runDel();
        }
      });

      $(document).on("submit.v3Blog", "#v3BlogCatForm", function (e) {
        e.preventDefault();
        const title = ($("#blogCatTitle").val() || "").trim();
        if (!title) {
          self.notify("Name Required", "Please enter a category name.", "warning");
          return;
        }
        const $btn = $("#blogCatSubmitBtn");
        const $lbl = $("#blogCatSubmitLabel");
        const orig = $lbl.text();
        $btn.prop("disabled", true);
        $lbl.text("Saving...");

        $.ajax({
          url: "/api/v3/blog/categories/",
          method: "POST",
          data: {
            action: "save",
            id: $("#blogCatId").val(),
            title: title,
            slug: ($("#blogCatSlug").val() || "").trim(),
            parent_id: $("#blogCatParent").val() || "0",
            description: ($("#blogCatDesc").val() || "").trim(),
          },
          dataType: "json",
          success: function (res) {
            $btn.prop("disabled", false);
            $lbl.text(orig);
            if (res && Number(res.status) === 200) {
              self.notify("Saved", res.msg || "Blog category saved.", "success");
              self.resetCatForm();
              self.loadBlogCategories("");
            } else {
              self.notify("Error", (res && res.msg) || "Unable to save category.", "error");
            }
          },
          error: function (xhr) {
            $btn.prop("disabled", false);
            $lbl.text(orig);
            const msg = (xhr && xhr.responseJSON && xhr.responseJSON.msg) || "Save failed.";
            self.notify("Error", msg, "error");
          },
        });
      });
    },
  };

  window.V3BlogApp = V3BlogApp;

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", function () {
      V3BlogApp.init();
    });
  } else {
    V3BlogApp.init();
  }

  $(document).on("spa:loaded", function () {
    V3BlogApp.init();
  });
})(jQuery);
