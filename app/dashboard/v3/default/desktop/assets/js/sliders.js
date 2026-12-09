/**
 * V3 Appearance: Sliders & Banners Builder Controller
 * File: app/dashboard/v3/default/desktop/assets/js/sliders.js
 */

(function ($) {
  "use strict";

  const V3SlidersApp = {
    delegatedBound: false,
    slidesCache: [],
    isSubmitting: false,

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
          timer: icon === "success" ? 2000 : undefined,
        };
        opts[isV9Plus ? "icon" : "type"] = icon || "info";
        Swal.fire(opts);
      } else {
        window.alert(title + ": " + text);
      }
    },

    init: function () {
      const $app = $("#v3SlidersApp");
      if (!$app.length) return;

      this.bindEventsOnce();
      const params = new URLSearchParams(window.location.search);
      const urlSliderId = params.get("sliderId") || $app.attr("data-slider-id") || "";
      this.loadSlides(urlSliderId);
      this.updateLivePreview();
    },

    loadSlides: function (activeEncodedId) {
      const self = this;
      $.ajax({
        url: "/api/v3/appearance/sliders/",
        method: "GET",
        data: activeEncodedId ? { sliderId: activeEncodedId } : {},
        dataType: "json",
        success: function (res) {
          if (!res || Number(res.status) !== 200 || !res.data) return;
          self.slidesCache = res.data.slides || [];
          self.renderSlidesGrid(self.slidesCache);
          if (res.data.slide) {
            self.populateForm(res.data.slide);
          } else if (!activeEncodedId) {
            self.resetForm(false);
          }
        },
        error: function () {
          $("#v3SlCardsGrid").html(
            '<div class="v3-sl-empty-box"><i class="fi fi-rr-exclamation"></i><p>Unable to load slides.</p></div>'
          );
        },
      });
    },

    populateForm: function (slide) {
      if (!slide) return;
      $("#v3SlPageTitle").text("Update Slide");
      $("#v3SlSubmitLabel").text("Update Slide Settings");
      $("#v3SlNewSlideBtn").removeClass("v3-sl-hidden");

      $("#v3SlFieldId").val(slide.encoded_id || "");
      $("#v3SlFieldExistingImg").val(slide.feature_image || "");

      $("#slide_subtitle").val(slide.slide_subtitle || "");
      $("#title").val(slide.title || "");
      $("#slide_description").val(slide.description || "");

      $("#cta").val(slide.cta || "");
      $("#link").val(slide.link || "");
      $("#cta1_bg_color").val(slide.cta1_bg_color || "#F5D154");
      $("#cta1_bg_color").siblings(".v3-sl-color-text").text((slide.cta1_bg_color || "#F5D154").toUpperCase());
      $("#cta1_text_color").val(slide.cta1_text_color || "#1E293B");
      $("#cta1_text_color").siblings(".v3-sl-color-text").text((slide.cta1_text_color || "#1E293B").toUpperCase());
      $("#cta1_style").val(slide.cta1_style === "outline" ? "outline" : "solid");

      $("#cta2").val(slide.cta2 || "");
      $("#link2").val(slide.link2 || "");
      $("#cta2_bg_color").val(slide.cta2_bg_color || "#ffffff");
      $("#cta2_bg_color").siblings(".v3-sl-color-text").text((slide.cta2_bg_color || "#FFFFFF").toUpperCase());
      $("#cta2_text_color").val(slide.cta2_text_color || "#1e293b");
      $("#cta2_text_color").siblings(".v3-sl-color-text").text((slide.cta2_text_color || "#1E293B").toUpperCase());
      $("#cta2_style").val(slide.cta2_style === "solid" ? "solid" : "outline");

      const device = slide.slider_device === "mobile" ? "mobile" : "desktop";
      $('input[name="device"][value="' + device + '"]').prop("checked", true);

      const align = ["left", "center", "right"].includes(slide.slide_alignment) ? slide.slide_alignment : "center";
      $('input[name="slide_alignment"][value="' + align + '"]').prop("checked", true);

      const overlay = Number(slide.slide_overlay) === 1 ? "1" : "0";
      $('input[name="slide_overlay"][value="' + overlay + '"]').prop("checked", true);

      this.setViewport(device);

      if (slide.feature_image) {
        const imgUrl = slide.feature_image.startsWith("http") || slide.feature_image.startsWith("/")
          ? slide.feature_image
          : "/" + slide.feature_image;
        $("#featureImagePath").attr("src", imgUrl);
        $("#liveSliderPreview").css("background-image", 'url("' + imgUrl.replace(/"/g, '\\"') + '")');
        $("#slPreviewBox").removeClass("v3-sl-hidden");
        $("#slUploadBox").addClass("v3-sl-hidden");
      } else {
        this.clearImagePreview(false);
      }

      this.updateLivePreview();
    },

    resetForm: function (clearUrl) {
      $("#v3SlPageTitle").text("Sliders & Banners");
      $("#v3SlSubmitLabel").text("Publish New Slide");
      $("#v3SlNewSlideBtn").addClass("v3-sl-hidden");

      const form = document.getElementById("v3SliderForm");
      if (form) form.reset();

      $("#v3SlFieldId").val("");
      $("#v3SlFieldExistingImg").val("");
      $("#cta1_bg_color").val("#F5D154").siblings(".v3-sl-color-text").text("#F5D154");
      $("#cta1_text_color").val("#1E293B").siblings(".v3-sl-color-text").text("#1E293B");
      $("#cta2_bg_color").val("#ffffff").siblings(".v3-sl-color-text").text("#FFFFFF");
      $("#cta2_text_color").val("#1e293b").siblings(".v3-sl-color-text").text("#1E293B");

      $('input[name="device"][value="desktop"]').prop("checked", true);
      $('input[name="slide_alignment"][value="center"]').prop("checked", true);
      $('input[name="slide_overlay"][value="1"]').prop("checked", true);

      this.clearImagePreview(false);
      this.setViewport("desktop");
      this.updateLivePreview();

      if (clearUrl && window.history && window.history.replaceState) {
        window.history.replaceState({}, document.title, "/dashboard/appearance/?type=sliders");
      }
    },

    clearImagePreview: function (clearExisting) {
      $("#featureImage").val("");
      $("#featureImagePath").attr("src", "");
      $("#liveSliderPreview").css("background-image", "none");
      $("#slPreviewBox").addClass("v3-sl-hidden");
      $("#slUploadBox").removeClass("v3-sl-hidden");
      if (clearExisting) {
        $("#v3SlFieldExistingImg").val("");
      }
    },

    setViewport: function (viewport) {
      const mode = viewport === "mobile" ? "mobile" : "desktop";
      $(".v3-sl-view-btn").removeClass("active");
      $('.v3-sl-view-btn[data-viewport="' + mode + '"]').addClass("active");
      const $device = $("#v3SlSimulatedDevice");
      $device.removeClass("desktop-mode mobile-mode").addClass(mode + "-mode");
    },

    updateLivePreview: function () {
      const subtitle = ($("#slide_subtitle").val() || "").trim();
      const $sub = $("#v3SlPreviewSubtitle");
      if (subtitle) {
        $sub.text(subtitle).show();
      } else {
        $sub.hide();
      }

      const title = ($("#title").val() || "").trim();
      $("#v3SlPreviewTitle").text(title || "Slide Main Title");

      const desc = ($("#slide_description").val() || "").trim();
      $("#v3SlPreviewDesc").text(desc || "A beautiful descriptive kicker summary explaining what this slide contains.");

      // Primary CTA
      const cta1Text = ($("#cta").val() || "").trim();
      const cta1Bg = $("#cta1_bg_color").val() || "#F5D154";
      const cta1Color = $("#cta1_text_color").val() || "#1E293B";
      const cta1Style = $("#cta1_style").val() || "solid";
      const $cta1 = $("#v3SlPreviewCta1");
      if (cta1Text) {
        $cta1.removeClass("is-hidden").text(cta1Text);
        if (cta1Style === "outline") {
          $cta1.css({ backgroundColor: "transparent", color: cta1Bg, border: "2px solid " + cta1Bg });
        } else {
          $cta1.css({ backgroundColor: cta1Bg, color: cta1Color, border: "2px solid " + cta1Bg });
        }
      } else {
        $cta1.addClass("is-hidden");
      }

      // Secondary CTA
      const cta2Text = ($("#cta2").val() || "").trim();
      const cta2Bg = $("#cta2_bg_color").val() || "#ffffff";
      const cta2Color = $("#cta2_text_color").val() || "#1e293b";
      const cta2Style = $("#cta2_style").val() || "outline";
      const $cta2 = $("#v3SlPreviewCta2");
      if (cta2Text) {
        $cta2.removeClass("is-hidden").text(cta2Text);
        if (cta2Style === "outline") {
          $cta2.css({ backgroundColor: "transparent", color: cta2Color || cta2Bg, border: "2px solid " + cta2Bg });
        } else {
          $cta2.css({ backgroundColor: cta2Bg, color: cta2Color, border: "2px solid " + cta2Bg });
        }
      } else {
        $cta2.addClass("is-hidden");
      }

      // Alignment
      const align = $('input[name="slide_alignment"]:checked').val() || "center";
      $("#v3SlPreviewContent")
        .removeClass("align-left align-right align-center")
        .addClass("align-" + align);

      // Dark Overlay
      const overlay = $('input[name="slide_overlay"]:checked').val();
      $("#v3SlPreviewOverlay").toggleClass("is-active", overlay === "1");
    },

    renderSlidesGrid: function (slides) {
      const self = this;
      const $grid = $("#v3SlCardsGrid");
      $("#v3SlCountBadge").text((slides ? slides.length : 0) + " Slide" + ((slides && slides.length === 1) ? "" : "s"));

      if (!slides || !slides.length) {
        $grid.html(
          '<div class="v3-sl-empty-box"><i class="fi fi-rr-box-open"></i><p>No active slides found. Use the builder above to publish your first slide.</p></div>'
        );
        return;
      }

      const html = slides
        .map(function (s) {
          const isMobile = s.slider_device === "mobile";
          const img = s.feature_image
            ? (s.feature_image.startsWith("http") || s.feature_image.startsWith("/") ? s.feature_image : "/" + s.feature_image)
            : "";
          const desc = s.description ? (s.description.length > 90 ? s.description.slice(0, 90) + "..." : s.description) : "No description added.";
          return (
            '<div class="v3-sl-item-card" data-slide-id="' + self.esc(s.encoded_id) + '">' +
              '<div class="v3-sl-item-thumb" data-bg-url="' + self.esc(img) + '">' +
                '<span class="v3-sl-item-badge">' +
                  '<i class="fi ' + (isMobile ? "fi-rr-mobile-notch" : "fi-rr-computer") + '"></i>' +
                  '<span>' + (isMobile ? "Mobile" : "Desktop") + "</span>" +
                "</span>" +
                '<div class="v3-sl-item-text">' +
                  (s.slide_subtitle ? '<span class="v3-sl-item-kicker">' + self.esc(s.slide_subtitle) + "</span>" : "") +
                  "<h4>" + self.esc(s.title || "Untitled Slide") + "</h4>" +
                "</div>" +
              "</div>" +
              '<div class="v3-sl-item-body">' +
                '<p class="v3-sl-item-desc">' + self.esc(desc) + "</p>" +
                '<div class="v3-sl-item-actions">' +
                  '<button type="button" class="ev-btn ev-btn-ghost ev-btn-sm v3-sl-edit-btn" data-id="' + self.esc(s.encoded_id) + '">' +
                    '<i class="fi fi-rr-edit"></i> <span>Edit</span>' +
                  "</button>" +
                  '<button type="button" class="ev-btn ev-btn-danger-sm v3-sl-delete-btn" data-id="' + self.esc(s.encoded_id) + '">' +
                    '<i class="fi fi-rr-trash"></i> <span>Delete</span>' +
                  "</button>" +
                "</div>" +
              "</div>" +
            "</div>"
          );
        })
        .join("");

      $grid.html(html);
      $grid.find(".v3-sl-item-thumb[data-bg-url]").each(function () {
        const bgUrl = $(this).attr("data-bg-url");
        if (bgUrl) {
          $(this).css("background-image", 'url("' + bgUrl.replace(/"/g, '\\"') + '")');
        }
      });
    },

    handleImageFile: function (file) {
      if (!file) return;
      const self = this;
      const reader = new FileReader();
      reader.onload = function (ev) {
        $("#liveSliderPreview").css("background-image", 'url("' + ev.target.result + '")');
        $("#featureImagePath").attr("src", ev.target.result);
        $("#slPreviewBox").removeClass("v3-sl-hidden");
        $("#slUploadBox").addClass("v3-sl-hidden");
      };
      reader.readAsDataURL(file);
    },

    bindEventsOnce: function () {
      if (this.delegatedBound) return;
      this.delegatedBound = true;
      const self = this;

      // Accordion sections
      $(document).on("click.v3Sliders", ".v3-sl-card-header", function (e) {
        e.preventDefault();
        const $card = $(this).closest(".v3-sl-card");
        const isOpen = $card.hasClass("is-open");

        $(".v3-sl-card").removeClass("is-open").find(".v3-sl-card-header").attr("aria-expanded", "false");
        if (!isOpen) {
          $card.addClass("is-open");
          $(this).attr("aria-expanded", "true");
        }
      });

      // Preview Desktop/Mobile viewport toggle
      $(document).on("click.v3Sliders", ".v3-sl-view-btn", function (e) {
        e.preventDefault();
        self.setViewport($(this).attr("data-viewport"));
      });

      // Target Screen Device radio also syncs live preview frame
      $(document).on("change.v3Sliders", '#v3SliderForm input[name="device"]', function () {
        self.setViewport($(this).val());
      });

      // Live text / select / radio preview updates
      $(document).on(
        "input.v3Sliders change.v3Sliders",
        "#v3SliderForm #slide_subtitle, #v3SliderForm #title, #v3SliderForm #slide_description, #v3SliderForm #cta, #v3SliderForm #cta2, #v3SliderForm #cta1_style, #v3SliderForm #cta2_style, #v3SliderForm input[name=\"slide_alignment\"], #v3SliderForm input[name=\"slide_overlay\"]",
        function () {
          self.updateLivePreview();
        }
      );

      // Color pickers
      $(document).on("input.v3Sliders change.v3Sliders", "#v3SliderForm .v3-sl-color-input", function () {
        const val = String($(this).val() || "").toUpperCase();
        $(this).siblings(".v3-sl-color-text").text(val);
        self.updateLivePreview();
      });

      $(document).on("click.v3Sliders", ".v3-sl-color-wrap", function (e) {
        if (!$(e.target).hasClass("v3-sl-color-input")) {
          $(this).find(".v3-sl-color-input").trigger("click");
        }
      });

      // Image upload & preview
      $(document).on("change.v3Sliders", "#v3SliderForm #featureImage", function () {
        if (this.files && this.files[0]) {
          self.handleImageFile(this.files[0]);
        }
      });

      $(document).on("dragover.v3Sliders", "#slUploadBox", function (e) {
        e.preventDefault();
        $(this).addClass("is-dragover");
      });

      $(document).on("dragleave.v3Sliders drop.v3Sliders", "#slUploadBox", function (e) {
        e.preventDefault();
        $(this).removeClass("is-dragover");
        if (e.type === "drop" && e.originalEvent && e.originalEvent.dataTransfer && e.originalEvent.dataTransfer.files.length) {
          const inputEl = document.getElementById("featureImage");
          if (inputEl) {
            inputEl.files = e.originalEvent.dataTransfer.files;
          }
          self.handleImageFile(e.originalEvent.dataTransfer.files[0]);
        }
      });

      $(document).on("click.v3Sliders", "#featureChangeImage", function (e) {
        e.preventDefault();
        self.clearImagePreview(true);
      });

      // Reset to New Slide
      $(document).on("click.v3Sliders", "#v3SlNewSlideBtn", function (e) {
        e.preventDefault();
        self.resetForm(true);
      });

      // Edit slide inline from list
      $(document).on("click.v3Sliders", ".v3-sl-edit-btn", function (e) {
        e.preventDefault();
        const encodedId = $(this).attr("data-id");
        const found = self.slidesCache.find(function (s) {
          return s.encoded_id === encodedId;
        });
        if (found) {
          self.populateForm(found);
          if (window.history && window.history.replaceState) {
            window.history.replaceState({}, document.title, "/dashboard/appearance/?type=sliders&sliderId=" + encodeURIComponent(encodedId));
          }
          window.scrollTo({ top: 0, behavior: "smooth" });
        }
      });

      // Delete slide
      $(document).on("click.v3Sliders", ".v3-sl-delete-btn", function (e) {
        e.preventDefault();
        const encodedId = $(this).attr("data-id");
        const runDelete = function () {
          $.ajax({
            url: "/api/v3/appearance/sliders/",
            method: "POST",
            dataType: "json",
            data: { action: "delete", id: encodedId },
            success: function (res) {
              if (res && Number(res.status) === 200) {
                self.notify("Deleted", res.msg || "Slide deleted successfully.", "success");
                if ($("#v3SlFieldId").val() === encodedId) {
                  self.resetForm(true);
                }
                self.loadSlides("");
              } else {
                self.notify("Error", (res && res.msg) || "Unable to delete slide.", "error");
              }
            },
            error: function () {
              self.notify("Error", "Network error while deleting slide.", "error");
            },
          });
        };

        if (typeof Swal !== "undefined" && typeof Swal.fire === "function") {
          const isV9Plus = Swal.version && parseInt(String(Swal.version).split(".")[0], 10) >= 9;
          const opts = {
            title: "Delete this slide?",
            text: "This slide will be permanently removed from your storefront.",
            showCancelButton: true,
            confirmButtonColor: "#e11d48",
            cancelButtonColor: "#64748b",
            confirmButtonText: "Yes, delete it",
          };
          opts[isV9Plus ? "icon" : "type"] = "warning";
          Swal.fire(opts).then(function (r) {
            if (r && (r.isConfirmed || r.value)) {
              runDelete();
            }
          });
        } else if (window.confirm("Delete this slide?")) {
          runDelete();
        }
      });

      // Publish / Update form submission
      $(document).on("submit.v3Sliders", "#v3SliderForm", function (e) {
        e.preventDefault();
        if (self.isSubmitting) return;

        const fileInput = document.getElementById("featureImage");
        const hasNewFile = fileInput && fileInput.files && fileInput.files.length > 0;
        const existingImg = ($("#v3SlFieldExistingImg").val() || "").trim();

        if (!hasNewFile && !existingImg) {
          self.notify("Image Required", "Please select a slide background image before publishing.", "warning");
          return;
        }

        const formData = new FormData(this);
        formData.set("action", "save");

        const $btn = $("#v3SlSubmitBtn");
        const $label = $("#v3SlSubmitLabel");
        const prevText = $label.text();
        $btn.prop("disabled", true);
        $label.text("Saving...");
        self.isSubmitting = true;

        $.ajax({
          url: "/api/v3/appearance/sliders/",
          method: "POST",
          data: formData,
          processData: false,
          contentType: false,
          dataType: "json",
          success: function (res) {
            self.isSubmitting = false;
            $btn.prop("disabled", false);
            $label.text(prevText);

            if (res && Number(res.status) === 200) {
              self.notify("Saved", res.msg || "Slide saved successfully.", "success");
              self.resetForm(true);
              self.loadSlides("");
            } else {
              self.notify("Error", (res && res.msg) || "Unable to save slide.", "error");
            }
          },
          error: function (xhr) {
            self.isSubmitting = false;
            $btn.prop("disabled", false);
            $label.text(prevText);
            const msg = (xhr && xhr.responseJSON && xhr.responseJSON.msg) || "Something went wrong while saving.";
            self.notify("Error", msg, "error");
          },
        });
      });
    },
  };

  window.V3SlidersApp = V3SlidersApp;

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", function () {
      V3SlidersApp.init();
    });
  } else {
    V3SlidersApp.init();
  }

  $(document).on("spa:loaded", function () {
    V3SlidersApp.init();
  });
})(jQuery);
