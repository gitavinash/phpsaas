/**
 * V3 Upload Media Page Controller
 * File: app/dashboard/v3/default/desktop/assets/js/media-upload.js
 */

(function ($) {
  "use strict";

  const V3MediaUploadApp = {
    delegatedBound: false,
    isUploading: false,

    esc: function (str) {
      return String(str == null ? "" : str)
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#39;");
    },

    formatBytes: function (bytes) {
      if (!bytes || bytes <= 0) return "0 KB";
      if (bytes < 1024) return bytes + " B";
      if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + " KB";
      return (bytes / (1024 * 1024)).toFixed(2) + " MB";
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
      if (!$("#v3MediaUploadApp").length) return;
      this.bindEventsOnce();
      this.loadRecent();
    },

    loadRecent: function () {
      const self = this;
      $.ajax({
        url: "/api/v3/media/",
        method: "GET",
        data: { limit: 8 },
        dataType: "json",
        success: function (res) {
          if (!res || Number(res.status) !== 200 || !res.data) return;
          const items = res.data.items || [];
          const $grid = $("#v3MdRecentGrid");
          if (!items.length) {
            $grid.html('<div class="v3-md-recent-empty">No uploaded files yet.</div>');
            return;
          }
          const html = items
            .map(function (it) {
              const thumb = it.is_image && it.url
                ? '<img src="' + self.esc(it.url) + '" alt="' + self.esc(it.title) + '">'
                : '<i class="fi fi-rr-document"></i>';
              return (
                '<div class="v3-md-recent-card">' +
                  '<div class="v3-md-recent-thumb">' + thumb + "</div>" +
                  '<div class="v3-md-recent-foot">' +
                    '<span title="' + self.esc(it.title) + '">' + self.esc(it.title) + "</span>" +
                    '<button type="button" class="v3-md-copy-url" data-url="' + self.esc(it.url) + '" title="Copy file URL"><i class="fi fi-rr-copy-alt"></i></button>' +
                  "</div>" +
                "</div>"
              );
            })
            .join("");
          $grid.html(html);
        },
      });
    },

    previewSelectedFile: function (file) {
      if (!file) {
        $("#v3MdSelectedCard").addClass("v3-md-hidden");
        return;
      }
      $("#v3MdSelectedName").text(file.name);
      $("#v3MdSelectedSize").text(this.formatBytes(file.size));
      $("#v3MdSelectedCard").removeClass("v3-md-hidden");

      const $thumb = $("#v3MdSelectedThumb");
      if (file.type && file.type.indexOf("image/") === 0) {
        const reader = new FileReader();
        reader.onload = function (ev) {
          $thumb.html('<img src="' + ev.target.result + '" alt="">');
        };
        reader.readAsDataURL(file);
      } else {
        $thumb.html('<i class="fi fi-rr-document"></i>');
      }
    },

    bindEventsOnce: function () {
      if (this.delegatedBound) return;
      this.delegatedBound = true;
      const self = this;

      $(document).on("change.v3MediaUpload", "#v3MdFileInput", function () {
        const file = this.files && this.files[0];
        self.previewSelectedFile(file);
      });

      $(document).on("dragover.v3MediaUpload", "#v3MdDropzone", function (e) {
        e.preventDefault();
        $(this).addClass("is-dragover");
      });

      $(document).on("dragleave.v3MediaUpload drop.v3MediaUpload", "#v3MdDropzone", function (e) {
        e.preventDefault();
        $(this).removeClass("is-dragover");
        if (e.type === "drop" && e.originalEvent && e.originalEvent.dataTransfer && e.originalEvent.dataTransfer.files.length) {
          const input = document.getElementById("v3MdFileInput");
          if (input) input.files = e.originalEvent.dataTransfer.files;
          self.previewSelectedFile(e.originalEvent.dataTransfer.files[0]);
        }
      });

      $(document).on("click.v3MediaUpload", "#v3MdClearFileBtn", function (e) {
        e.preventDefault();
        $("#v3MdFileInput").val("");
        $("#v3MdSelectedCard").addClass("v3-md-hidden");
      });

      $(document).on("click.v3MediaUpload", ".v3-md-copy-url", function (e) {
        e.preventDefault();
        const url = $(this).attr("data-url") || "";
        const $btn = $(this);
        if (navigator.clipboard && url) {
          const fullUrl = url.startsWith("http") ? url : window.location.origin + url;
          navigator.clipboard.writeText(fullUrl);
          $btn.find("i").attr("class", "fi fi-rr-check");
          setTimeout(function () {
            $btn.find("i").attr("class", "fi fi-rr-copy-alt");
          }, 1200);
        }
      });

      $(document).on("submit.v3MediaUpload", "#v3MediaUploadForm", function (e) {
        e.preventDefault();
        if (self.isUploading) return;

        const input = document.getElementById("v3MdFileInput");
        if (!input || !input.files || !input.files.length) {
          self.notify("File Required", "Please choose a file to upload.", "warning");
          return;
        }

        const formData = new FormData(this);
        const $btn = $("#v3MdSubmitBtn");
        const $lbl = $("#v3MdSubmitLabel");
        const orig = $lbl.text();
        $btn.prop("disabled", true);
        $lbl.text("Uploading...");
        self.isUploading = true;

        $.ajax({
          url: "/api/v3/media/",
          method: "POST",
          data: formData,
          processData: false,
          contentType: false,
          dataType: "json",
          success: function (res) {
            self.isUploading = false;
            $btn.prop("disabled", false);
            $lbl.text(orig);
            if (res && Number(res.status) === 200) {
              $("#v3MediaUploadForm")[0].reset();
              $("#v3MdSelectedCard").addClass("v3-md-hidden");
              self.notify("Uploaded", res.msg || "File uploaded successfully.", "success");
              self.loadRecent();
            } else {
              self.notify("Error", (res && res.msg) || "Upload failed.", "error");
            }
          },
          error: function (xhr) {
            self.isUploading = false;
            $btn.prop("disabled", false);
            $lbl.text(orig);
            const msg = (xhr && xhr.responseJSON && xhr.responseJSON.msg) || "Upload failed.";
            self.notify("Error", msg, "error");
          },
        });
      });
    },
  };

  const V3MediaLibraryApp = {
    delegatedBound: false,
    filter: "all",
    search: "",
    limit: 48,
    offset: 0,
    totalFiltered: 0,
    items: [],
    activeIndex: -1,
    searchTimer: null,
    isBusy: false,

    esc: function (str) {
      return V3MediaUploadApp.esc(str);
    },

    notify: function (title, text, icon) {
      V3MediaUploadApp.notify(title, text, icon);
    },

    copyText: function (url, $iconTarget) {
      const fullUrl = url && url.indexOf("http") === 0 ? url : window.location.origin + (url || "");
      if (!fullUrl) return;
      const onSuccess = function () {
        if ($iconTarget && $iconTarget.length) {
          const $ico = $iconTarget.find("i");
          if ($ico.length) {
            $ico.attr("class", "fi fi-rr-check");
            setTimeout(function () {
              $ico.attr("class", "fi fi-rr-copy-alt");
            }, 1200);
          }
        }
      };

      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(fullUrl).then(onSuccess);
      } else {
        const tmp = document.createElement("textarea");
        tmp.value = fullUrl;
        document.body.appendChild(tmp);
        tmp.select();
        try {
          document.execCommand("copy");
          onSuccess();
        } catch (err) {
          // ignore
        }
        document.body.removeChild(tmp);
      }
    },

    init: function () {
      if (!$("#v3MediaLibraryApp").length) return;
      this.filter = $("#v3MdFilterTabs .ev-tab-btn.active").attr("data-filter") || "all";
      this.search = ($("#v3MdSearchInput").val() || "").trim();
      this.offset = 0;
      this.items = [];
      this.activeIndex = -1;
      this.bindEventsOnce();
      this.loadLibrary(false);
    },

    loadLibrary: function (append) {
      const self = this;
      const reqOffset = append ? this.items.length : 0;

      if (!append) {
        $("#v3MdLibraryGrid").html(
          '<div class="v3-lib-empty"><i class="fi fi-rr-spinner"></i><p>Loading Media Library...</p></div>'
        );
      }

      $.ajax({
        url: "/api/v3/media/",
        method: "GET",
        data: {
          limit: self.limit,
          offset: reqOffset,
          filter: self.filter,
          search: self.search,
        },
        dataType: "json",
        success: function (res) {
          if (!res || Number(res.status) !== 200 || !res.data) {
            $("#v3MdLibraryGrid").html(
              '<div class="v3-lib-empty"><i class="fi fi-rr-exclamation"></i><h4>Unable to load Media Library</h4><p>Please try refreshing the page.</p></div>'
            );
            return;
          }

          const kpis = res.data.kpis || {};
          const totalAll = Number(kpis.total || 0);
          const totalImg = Number(kpis.images || 0);
          const totalDoc = Number(kpis.documents || 0);

          $("#v3MdKpiTotal").text(totalAll);
          $("#v3MdKpiImages").text(totalImg);
          $("#v3MdKpiDocs").text(totalDoc);
          $("#v3MdTabCountAll").text(totalAll);
          $("#v3MdTabCountImages").text(totalImg);
          $("#v3MdTabCountDocs").text(totalDoc);

          const batch = res.data.items || [];
          self.totalFiltered = Number(res.data.total_filtered || batch.length);
          self.items = append ? self.items.concat(batch) : batch;

          self.renderGrid();
        },
        error: function () {
          $("#v3MdLibraryGrid").html(
            '<div class="v3-lib-empty"><i class="fi fi-rr-exclamation"></i><h4>Error Loading Media</h4><p>Please check your session and try again.</p></div>'
          );
        },
      });
    },

    renderGrid: function () {
      const self = this;
      const $grid = $("#v3MdLibraryGrid");
      const $loadWrap = $("#v3MdLoadMoreWrap");

      if (!this.items.length) {
        const msg = this.search
          ? 'No files matched "' + this.esc(this.search) + '". Try clearing your search filter.'
          : "Upload images, PDFs, or documents to build your website media library.";
        $grid.html(
          '<div class="v3-lib-empty">' +
            '<i class="fi fi-rr-picture"></i>' +
            "<h4>No Media Files Found</h4>" +
            "<p>" + msg + "</p>" +
            '<a href="/dashboard/media/?type=add" class="ev-btn ev-btn-primary"><i class="fi fi-rr-cloud-upload"></i><span>Upload Media</span></a>' +
          "</div>"
        );
        $loadWrap.addClass("v3-md-hidden");
        return;
      }

      const html = this.items
        .map(function (it, idx) {
          const extLabel = (it.ext || (it.is_image ? "IMG" : "FILE")).toUpperCase();
          const thumbHtml = it.is_image && it.url
            ? '<img src="' + self.esc(it.url) + '" alt="' + self.esc(it.alt || it.title) + '" loading="lazy">'
            : '<div class="v3-lib-file-badge"><i class="fi fi-rr-document"></i><span>' + self.esc(extLabel) + "</span></div>";

          const metaText = it.uploaded_at ? self.esc(it.uploaded_at) : self.esc(it.type || extLabel);

          return (
            '<div class="v3-lib-card" data-idx="' + idx + '" data-id="' + Number(it.id) + '">' +
              '<div class="v3-lib-thumb" data-action="inspect">' +
                thumbHtml +
                '<span class="v3-lib-ext-chip">' + self.esc(extLabel) + "</span>" +
              "</div>" +
              '<div class="v3-lib-body">' +
                '<h4 class="v3-lib-title" data-action="inspect" title="' + self.esc(it.title) + '">' + self.esc(it.title) + "</h4>" +
                '<div class="v3-lib-meta">' + metaText + "</div>" +
              "</div>" +
              '<div class="v3-lib-actions">' +
                '<button type="button" class="v3-lib-action-btn is-inspect" data-action="inspect"><i class="fi fi-rr-eye"></i><span>Inspect</span></button>' +
                '<button type="button" class="v3-lib-action-btn is-icon" data-action="copy" title="Copy File URL"><i class="fi fi-rr-copy-alt"></i></button>' +
                '<button type="button" class="v3-lib-action-btn is-icon is-danger" data-action="delete" title="Delete Media"><i class="fi fi-rr-trash"></i></button>' +
              "</div>" +
            "</div>"
          );
        })
        .join("");

      $grid.html(html);

      if (this.items.length < this.totalFiltered) {
        $loadWrap.removeClass("v3-md-hidden");
      } else {
        $loadWrap.addClass("v3-md-hidden");
      }
    },

    openModal: function (idx) {
      if (idx < 0 || idx >= this.items.length) return;
      this.activeIndex = idx;
      const it = this.items[idx];
      const fullUrl = it.url && it.url.indexOf("http") === 0 ? it.url : window.location.origin + (it.url || "");
      const extLabel = (it.ext || (it.is_image ? "IMAGE" : "FILE")).toUpperCase();

      if (it.is_image && it.url) {
        $("#v3MdModalImg").attr("src", it.url).attr("alt", it.alt || it.title).removeClass("v3-md-hidden");
        $("#v3MdModalFileBox").addClass("v3-md-hidden");
      } else {
        $("#v3MdModalImg").addClass("v3-md-hidden").attr("src", "");
        $("#v3MdModalFileExt").text(extLabel);
        $("#v3MdModalFileBox").removeClass("v3-md-hidden");
      }

      $("#v3MdModalUrlInput").val(fullUrl);
      $("#v3MdModalOpenRaw").attr("href", it.url || "#");
      $("#v3MdModalTypeBadge").text((it.type || extLabel).toUpperCase());
      $("#v3MdModalDateBadge").text(it.uploaded_at || "Uploaded asset");

      $("#v3MdEditId").val(it.id);
      $("#v3MdEditTitle").val(it.title || "");
      $("#v3MdEditAlt").val(it.alt || "");
      $("#v3MdEditDesc").val(it.description || "");

      $("#v3MdPrevBtn").prop("disabled", idx <= 0);
      $("#v3MdNextBtn").prop("disabled", idx >= this.items.length - 1);

      $("#v3MdDetailModal").removeClass("v3-md-hidden");
    },

    closeModal: function () {
      $("#v3MdDetailModal").addClass("v3-md-hidden");
      this.activeIndex = -1;
    },

    saveDetails: function () {
      if (this.isBusy) return;
      const self = this;
      const mediaId = Number($("#v3MdEditId").val() || 0);
      const title = ($("#v3MdEditTitle").val() || "").trim();
      const alt = ($("#v3MdEditAlt").val() || "").trim();
      const description = ($("#v3MdEditDesc").val() || "").trim();

      if (!mediaId || !title) {
        self.notify("Title Required", "Please enter a valid media title.", "warning");
        return;
      }

      this.isBusy = true;
      const $btn = $("#v3MdModalSaveBtn");
      const $lbl = $("#v3MdModalSaveLabel");
      $btn.prop("disabled", true);
      $lbl.text("Saving...");

      $.ajax({
        url: "/api/v3/media/",
        method: "POST",
        data: {
          action: "update",
          id: mediaId,
          title: title,
          alt: alt,
          description: description,
        },
        dataType: "json",
        success: function (res) {
          self.isBusy = false;
          $btn.prop("disabled", false);
          $lbl.text("Save Changes");
          if (res && Number(res.status) === 200) {
            if (self.activeIndex >= 0 && self.items[self.activeIndex]) {
              self.items[self.activeIndex].title = title;
              self.items[self.activeIndex].alt = alt;
              self.items[self.activeIndex].description = description;
            }
            self.renderGrid();
            self.notify("Saved", res.msg || "Media details updated.", "success");
          } else {
            self.notify("Error", (res && res.msg) || "Unable to update media.", "error");
          }
        },
        error: function () {
          self.isBusy = false;
          $btn.prop("disabled", false);
          $lbl.text("Save Changes");
          self.notify("Error", "Unable to save media metadata.", "error");
        },
      });
    },

    confirmDelete: function (idx) {
      const self = this;
      const it = this.items[idx];
      if (!it) return;

      const executeDelete = function () {
        $.ajax({
          url: "/api/v3/media/",
          method: "POST",
          data: { action: "delete", id: it.id },
          dataType: "json",
          success: function (res) {
            if (res && Number(res.status) === 200) {
              self.closeModal();
              self.loadLibrary(false);
              self.notify("Deleted", res.msg || "Media removed from library.", "success");
            } else {
              self.notify("Error", (res && res.msg) || "Unable to delete media.", "error");
            }
          },
          error: function () {
            self.notify("Error", "Unable to delete media item.", "error");
          },
        });
      };

      if (typeof Swal !== "undefined" && typeof Swal.fire === "function") {
        const brandHex =
          window.getComputedStyle(document.documentElement).getPropertyValue("--brand-700").trim() || "#4f46e5";
        const isV9Plus = Swal.version && parseInt(String(Swal.version).split(".")[0], 10) >= 9;
        const opts = {
          title: "Delete Media File?",
          text: '"' + it.title + '" will be permanently removed from your Media Library.',
          showCancelButton: true,
          confirmButtonColor: "#dc2626",
          cancelButtonColor: /^#[0-9a-fA-F]{3,8}$/.test(brandHex) ? brandHex : "#64748b",
          confirmButtonText: "Yes, Delete",
        };
        opts[isV9Plus ? "icon" : "type"] = "warning";
        Swal.fire(opts).then(function (r) {
          if (r && (r.isConfirmed || r.value)) executeDelete();
        });
      } else if (window.confirm('Delete "' + it.title + '" from Media Library?')) {
        executeDelete();
      }
    },

    bindEventsOnce: function () {
      if (this.delegatedBound) return;
      this.delegatedBound = true;
      const self = this;

      $(document).on("click.v3MediaLib", "#v3MdFilterTabs .ev-tab-btn", function () {
        const nextFilter = $(this).attr("data-filter") || "all";
        if (nextFilter === self.filter) return;
        $("#v3MdFilterTabs .ev-tab-btn").removeClass("active");
        $(this).addClass("active");
        self.filter = nextFilter;
        self.loadLibrary(false);
      });

      $(document).on("input.v3MediaLib", "#v3MdSearchInput", function () {
        const val = ($(this).val() || "").trim();
        if (self.searchTimer) clearTimeout(self.searchTimer);
        self.searchTimer = setTimeout(function () {
          self.search = val;
          self.loadLibrary(false);
        }, 260);
      });

      $(document).on("click.v3MediaLib", "#v3MdRefreshBtn", function () {
        self.loadLibrary(false);
      });

      $(document).on("click.v3MediaLib", "#v3MdLoadMoreBtn", function () {
        self.loadLibrary(true);
      });

      $(document).on("click.v3MediaLib", "#v3MdLibraryGrid [data-action]", function (e) {
        e.preventDefault();
        e.stopPropagation();
        const action = $(this).attr("data-action");
        const $card = $(this).closest(".v3-lib-card");
        const idx = parseInt($card.attr("data-idx") || "-1", 10);
        if (idx < 0 || !self.items[idx]) return;

        if (action === "inspect") {
          self.openModal(idx);
        } else if (action === "copy") {
          self.copyText(self.items[idx].url, $(this));
        } else if (action === "delete") {
          self.confirmDelete(idx);
        }
      });

      $(document).on("click.v3MediaLib", "#v3MdModalCloseBtn", function () {
        self.closeModal();
      });

      $(document).on("click.v3MediaLib", "#v3MdDetailModal", function (e) {
        if (e.target && e.target.id === "v3MdDetailModal") {
          self.closeModal();
        }
      });

      $(document).on("click.v3MediaLib", "#v3MdPrevBtn", function () {
        if (self.activeIndex > 0) self.openModal(self.activeIndex - 1);
      });

      $(document).on("click.v3MediaLib", "#v3MdNextBtn", function () {
        if (self.activeIndex >= 0 && self.activeIndex < self.items.length - 1) {
          self.openModal(self.activeIndex + 1);
        }
      });

      $(document).on("keydown.v3MediaLib", function (e) {
        if ($("#v3MdDetailModal").hasClass("v3-md-hidden")) return;
        if (e.key === "Escape") self.closeModal();
        if (e.key === "ArrowLeft" && self.activeIndex > 0) self.openModal(self.activeIndex - 1);
        if (e.key === "ArrowRight" && self.activeIndex < self.items.length - 1) self.openModal(self.activeIndex + 1);
      });

      $(document).on("click.v3MediaLib", "#v3MdModalCopyUrlBtn", function () {
        self.copyText($("#v3MdModalUrlInput").val(), $(this));
      });

      $(document).on("click.v3MediaLib", "#v3MdModalDeleteBtn", function () {
        if (self.activeIndex >= 0) self.confirmDelete(self.activeIndex);
      });

      $(document).on("submit.v3MediaLib", "#v3MdEditForm", function (e) {
        e.preventDefault();
        self.saveDetails();
      });
    },
  };

  window.V3MediaUploadApp = V3MediaUploadApp;
  window.V3MediaLibraryApp = V3MediaLibraryApp;

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", function () {
      V3MediaUploadApp.init();
      V3MediaLibraryApp.init();
    });
  } else {
    V3MediaUploadApp.init();
    V3MediaLibraryApp.init();
  }

  $(document).on("spa:loaded", function () {
    V3MediaUploadApp.init();
    V3MediaLibraryApp.init();
  });
})(jQuery);
