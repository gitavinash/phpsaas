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

  window.V3MediaUploadApp = V3MediaUploadApp;

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", function () {
      V3MediaUploadApp.init();
    });
  } else {
    V3MediaUploadApp.init();
  }

  $(document).on("spa:loaded", function () {
    V3MediaUploadApp.init();
  });
})(jQuery);
