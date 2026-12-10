/**
 * EverBloom Global Storefront & Events Interactions (Zero CDN)
 */
(function () {
  "use strict";

  function popUpMessage(msgPosition, msgTxt, msgType) {
    var icon = msgType === 200 ? "success" : (msgType || "info");
    if (typeof window.Swal !== "undefined" && typeof window.Swal.fire === "function") {
      window.Swal.fire({
        position: msgPosition || "center",
        icon: icon,
        title: msgTxt,
        showConfirmButton: false,
        timer: 1800
      });
      return;
    }

    var region = document.getElementById("ebToastRegion");
    if (!region) {
      region = document.createElement("div");
      region.id = "ebToastRegion";
      region.className = "eb-toast-region";
      region.setAttribute("aria-live", "polite");
      document.body.appendChild(region);
    }
    var toast = document.createElement("div");
    toast.className = "eb-toast";
    toast.textContent = msgTxt;
    region.appendChild(toast);
    setTimeout(function () {
      toast.remove();
    }, 2800);
  }

  window.popUpMessage = popUpMessage;

  function initWhatsAppLinks() {
    var cfg = window.EVERBLOOM_CONFIG || {};
    var digits = String(cfg.whatsappNumber || "").replace(/\D/g, "");
    var defaultMsg = cfg.whatsappDefaultMessage || "Hello, I would like to enquire about an upcoming workshop or event.";

    document.querySelectorAll("[data-wa]").forEach(function (link) {
      var msg = link.getAttribute("data-message") || defaultMsg;
      if (digits) {
        link.href = "https://wa.me/" + digits + "?text=" + encodeURIComponent(msg);
      } else {
        link.href = "/contact-us/";
      }
      link.target = "_blank";
      link.rel = "noopener noreferrer";
    });
  }

  function initRevealObserver() {
    var els = document.querySelectorAll(".reveal");
    if (!els.length) return;
    if (!("IntersectionObserver" in window)) {
      els.forEach(function (el) { el.classList.add("is-visible"); });
      return;
    }
    var obs = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add("is-visible");
          obs.unobserve(entry.target);
        }
      });
    }, { threshold: 0.1 });
    els.forEach(function (el) { obs.observe(el); });
  }

  function initFaqAccordion() {
    document.querySelectorAll(".faq-item .faq-trigger").forEach(function (btn) {
      btn.addEventListener("click", function () {
        var item = btn.closest(".faq-item");
        if (!item) return;
        var isOpen = item.getAttribute("aria-expanded") === "true";
        document.querySelectorAll(".faq-item").forEach(function (other) {
          other.setAttribute("aria-expanded", "false");
          var otherBtn = other.querySelector(".faq-trigger");
          if (otherBtn) otherBtn.setAttribute("aria-expanded", "false");
        });
        item.setAttribute("aria-expanded", String(!isOpen));
        btn.setAttribute("aria-expanded", String(!isOpen));
      });
    });
  }

  function initHeroSlider() {
    var slider = document.getElementById("heroSlider");
    if (!slider) return;
    var slides = Array.from(slider.querySelectorAll(".eb-slide"));
    if (slides.length <= 1) return;

    var dots = Array.from(document.querySelectorAll(".slider-dot"));
    var prevBtn = document.querySelector(".slider-nav-btn.prev");
    var nextBtn = document.querySelector(".slider-nav-btn.next");
    var current = 0;
    var timer = null;

    function renderSlides() {
      slides.forEach(function (s, idx) {
        if (idx === current) {
          s.style.transform = "translateX(0)";
        } else if (idx < current) {
          s.style.transform = "translateX(-100%)";
        } else {
          s.style.transform = "translateX(100%)";
        }
      });
      dots.forEach(function (d, idx) {
        d.classList.toggle("is-active", idx === current);
      });
    }

    function next() {
      current = (current + 1) % slides.length;
      renderSlides();
    }

    function prev() {
      current = (current - 1 + slides.length) % slides.length;
      renderSlides();
    }

    function start() {
      stop();
      timer = setInterval(next, 5500);
    }

    function stop() {
      if (timer) clearInterval(timer);
    }

    if (prevBtn) prevBtn.addEventListener("click", function () { stop(); prev(); start(); });
    if (nextBtn) nextBtn.addEventListener("click", function () { stop(); next(); start(); });
    dots.forEach(function (d, idx) {
      d.addEventListener("click", function () { stop(); current = idx; renderSlides(); start(); });
    });
    slider.addEventListener("mouseenter", stop);
    slider.addEventListener("mouseleave", start);
    renderSlides();
    start();
  }

  function initGalleryAndLightbox() {
    var mainContainer = document.getElementById("productMainContainer");
    var mainImg = document.getElementById("mainProductImage");
    if (!mainContainer || !mainImg) return;

    var thumbs = Array.from(document.querySelectorAll(".thumbnail-item"));
    var counter = document.getElementById("galleryCounter");
    var lightbox = document.getElementById("productLightboxModal");
    var lightboxImg = document.getElementById("lightboxImage");
    var lightboxCounter = document.getElementById("lightboxCounter");
    var lightboxClose = document.getElementById("lightboxCloseBtn");
    var lightboxPrev = document.getElementById("lightboxPrevBtn");
    var lightboxNext = document.getElementById("lightboxNextBtn");
    var lightboxZoomIn = document.getElementById("lightboxZoomIn");
    var lightboxZoomOut = document.getElementById("lightboxZoomOut");
    var images = [];

    if (thumbs.length) {
      thumbs.forEach(function (el) {
        images.push({
          src: el.getAttribute("data-src") || "",
          alt: el.getAttribute("data-title") || mainImg.getAttribute("alt") || "Event image"
        });
      });
    } else {
      images.push({ src: mainImg.getAttribute("src") || "", alt: mainImg.getAttribute("alt") || "Event image" });
    }

    var currentIndex = 0;
    var zoomLevel = 1;

    function setActive(idx) {
      if (idx < 0) idx = images.length - 1;
      if (idx >= images.length) idx = 0;
      currentIndex = idx;
      var item = images[currentIndex];
      if (item && item.src) {
        mainImg.src = item.src;
      }
      if (counter) {
        counter.textContent = (currentIndex + 1) + " / " + images.length;
      }
      thumbs.forEach(function (t, i) {
        t.classList.toggle("is-active", i === currentIndex);
      });
      if (lightbox && !lightbox.hidden && lightboxImg && item) {
        lightboxImg.src = item.src;
        lightboxImg.alt = item.alt;
        zoomLevel = 1;
        lightboxImg.style.transform = "scale(1)";
        if (lightboxCounter) lightboxCounter.textContent = (currentIndex + 1) + " / " + images.length;
      }
    }

    thumbs.forEach(function (thumb, idx) {
      thumb.addEventListener("click", function () { setActive(idx); });
    });

    if (lightbox && lightboxImg) {
      mainContainer.addEventListener("click", function () {
        lightbox.hidden = false;
        document.body.style.overflow = "hidden";
        setActive(currentIndex);
      });

      var closeBox = function () {
        lightbox.hidden = true;
        document.body.style.overflow = "";
      };

      if (lightboxClose) lightboxClose.addEventListener("click", closeBox);
      if (lightboxPrev) lightboxPrev.addEventListener("click", function () { setActive(currentIndex - 1); });
      if (lightboxNext) lightboxNext.addEventListener("click", function () { setActive(currentIndex + 1); });
      if (lightboxZoomIn) lightboxZoomIn.addEventListener("click", function () {
        zoomLevel = Math.min(2.4, zoomLevel + 0.35);
        lightboxImg.style.transform = "scale(" + zoomLevel + ")";
      });
      if (lightboxZoomOut) lightboxZoomOut.addEventListener("click", function () {
        zoomLevel = Math.max(1, zoomLevel - 0.35);
        lightboxImg.style.transform = "scale(" + zoomLevel + ")";
      });
      document.addEventListener("keydown", function (e) {
        if (lightbox.hidden) return;
        if (e.key === "Escape") closeBox();
        if (e.key === "ArrowLeft") setActive(currentIndex - 1);
        if (e.key === "ArrowRight") setActive(currentIndex + 1);
      });
    }
  }

  function initQuantityStepper() {
    var dec = document.getElementById("decrease-quantity");
    var inc = document.getElementById("increase-quantity");
    var input = document.getElementById("quantity");
    if (!dec || !inc || !input) return;

    var max = parseInt(input.getAttribute("max"), 10) || 20;

    dec.addEventListener("click", function () {
      var val = parseInt(input.value, 10) || 1;
      if (val > 1) input.value = String(val - 1);
    });
    inc.addEventListener("click", function () {
      var val = parseInt(input.value, 10) || 1;
      if (val < max) input.value = String(val + 1);
    });
    input.addEventListener("change", function () {
      var val = parseInt(input.value, 10) || 1;
      input.value = String(Math.min(max, Math.max(1, val)));
    });
  }

  function addItemToCart(id, price, qty, itemType, onDone) {
    if (!window.jQuery) return;
    window.jQuery.ajax({
      url: "/api/ecom_gift/cart/add/",
      type: "POST",
      dataType: "json",
      data: {
        id: id,
        quantity: qty || 1,
        price: price || 0,
        itemType: itemType || "event",
        type: "cart",
        action: "add"
      },
      success: function (data) {
        if (data && data.status == 200) {
          var badge = document.getElementById("cartItems");
          if (badge) {
            var currentCount = parseInt(badge.textContent, 10) || 0;
            badge.textContent = String(currentCount + (qty || 1));
            badge.classList.remove("is-empty");
          }
          if (data.relationType === "event" || itemType === "event") {
            window.location.href = "/checkout/";
            return;
          }
          if (typeof window.Swal !== "undefined") {
            window.Swal.fire({
              icon: "success",
              title: "Added to Cart",
              text: "Do you want to proceed to checkout?",
              showCancelButton: true,
              confirmButtonText: "Go to Checkout",
              cancelButtonText: "Continue Browsing",
              reverseButtons: true
            }).then(function (result) {
              if (result && (result.isConfirmed || result.value)) {
                window.location.href = "/checkout/";
              }
            });
          } else {
            popUpMessage("center", "Added to cart!", "success");
          }
        } else {
          popUpMessage("center", (data && data.msg) || "Unable to add item to cart.", "error");
        }
        if (onDone) onDone(true);
      },
      error: function () {
        popUpMessage("center", "Network error while updating your booking.", "error");
        if (onDone) onDone(false);
      }
    });
  }

  function initCartActions() {
    var addToCartBtn = document.getElementById("addToCart");
    if (addToCartBtn) {
      addToCartBtn.addEventListener("click", function (e) {
        e.preventDefault();
        var infoEl = document.getElementById("productInfo");
        if (!infoEl) return;
        var raw = infoEl.getAttribute("value") || infoEl.getAttribute("data-value") || "";
        var parts = raw.split("_");
        var id = parts[0];
        var price = parts[1] || "0";
        var qtyInput = document.getElementById("quantity");
        var qty = qtyInput ? (parseInt(qtyInput.value, 10) || 1) : (parseInt(parts[2], 10) || 1);
        var itemType = infoEl.getAttribute("data-item-type") || "event";

        addToCartBtn.disabled = true;
        var originalHtml = addToCartBtn.innerHTML;
        addToCartBtn.textContent = "Reserving seat...";

        addItemToCart(id, price, qty, itemType, function () {
          addToCartBtn.disabled = false;
          addToCartBtn.innerHTML = originalHtml;
        });
      });
    }

    document.addEventListener("click", function (e) {
      var btn = e.target.closest(".quickAddToCart");
      if (!btn) return;
      e.preventDefault();
      var info = btn.getAttribute("data-info") || "";
      if (!info) return;
      var parts = info.split("_");
      var id = parts[0];
      var price = parts[1] || "0";
      var qty = parseInt(parts[2], 10) || 1;
      var itemType = btn.getAttribute("data-item-type") || "product";

      btn.disabled = true;
      var orig = btn.textContent;
      btn.textContent = "Adding...";
      addItemToCart(id, price, qty, itemType, function () {
        btn.disabled = false;
        btn.textContent = orig;
      });
    });
  }

  function initNewsletterForm() {
    var form = document.getElementById("ebNewsletterForm");
    if (!form) return;

    var emailInput = document.getElementById("ebNewsletterEmail");
    var fieldWrap = form.querySelector(".eb-newsletter-field-wrap");
    var submitBtn = document.getElementById("ebNewsletterSubmitBtn");
    var btnText = submitBtn ? submitBtn.querySelector(".eb-newsletter-btn-text") : null;
    var errorEl = document.getElementById("ebNewsletterError");
    var errorTextEl = document.getElementById("ebNewsletterErrorText");
    var microEl = document.getElementById("ebNewsletterMicro");
    var liveRegion = document.getElementById("ebNewsletterLive");

    var dialog = document.getElementById("ebNewsletterDialog");
    var dialogTitle = document.getElementById("ebNewsletterDialogTitle");
    var dialogPill = document.getElementById("ebNewsletterDialogPill");
    var dialogEmail = document.getElementById("ebNewsletterDialogEmail");
    var dialogMsg = document.getElementById("ebNewsletterDialogMsg");
    var dialogNote = document.getElementById("ebNewsletterDialogNote");

    if (!emailInput) return;

    var hasInteracted = false;
    var isSubmitting = false;
    var emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;

    if (dialog) {
      dialog.addEventListener("close", function () {
        dialog.returnValue = "";
      });

      if (!("closedBy" in HTMLDialogElement.prototype)) {
        var pressedOutside = false;
        var isOutsideDialog = function (ev) {
          var rect = dialog.getBoundingClientRect();
          return (
            ev.clientX < rect.left ||
            ev.clientX > rect.right ||
            ev.clientY < rect.top ||
            ev.clientY > rect.bottom
          );
        };
        dialog.addEventListener("pointerdown", function (ev) {
          pressedOutside = isOutsideDialog(ev);
        });
        dialog.addEventListener("pointerup", function (ev) {
          if (pressedOutside && isOutsideDialog(ev)) {
            dialog.close();
          }
          pressedOutside = false;
        });
      }
    }

    function announceLive(text) {
      if (!liveRegion) return;
      liveRegion.textContent = "";
      window.setTimeout(function () {
        liveRegion.textContent = text;
      }, 60);
    }

    function syncDescribedBy(showErr) {
      var ids = [];
      if (microEl && !microEl.hidden) ids.push("ebNewsletterMicro");
      if (showErr && errorEl) ids.push("ebNewsletterError");
      if (ids.length) {
        emailInput.setAttribute("aria-describedby", ids.join(" "));
      } else {
        emailInput.removeAttribute("aria-describedby");
      }
    }

    function validateEmailValue(raw) {
      var val = String(raw || "").trim();
      if (!val) {
        return "Please enter your email address.";
      }
      if (emailInput.validity && emailInput.validity.typeMismatch) {
        return "Enter an email address in the format you@example.com.";
      }
      if (!emailPattern.test(val)) {
        return "Enter an email address in the format you@example.com.";
      }
      return "";
    }

    function showError(msg, announce) {
      if (fieldWrap) fieldWrap.classList.add("is-invalid");
      emailInput.setAttribute("aria-invalid", "true");
      if (errorTextEl) errorTextEl.textContent = msg;
      if (errorEl) errorEl.hidden = false;
      syncDescribedBy(true);
      if (announce) announceLive(msg);
    }

    function clearError() {
      if (fieldWrap) fieldWrap.classList.remove("is-invalid");
      emailInput.setAttribute("aria-invalid", "false");
      emailInput.setCustomValidity("");
      if (errorEl) errorEl.hidden = true;
      syncDescribedBy(false);
    }

    function setLoading(loading) {
      isSubmitting = loading;
      if (submitBtn) {
        submitBtn.disabled = loading;
        submitBtn.classList.toggle("is-loading", loading);
      }
      if (btnText) {
        btnText.textContent = loading ? "Joining..." : "Join";
      }
    }

    function showResponsePopup(opts) {
      if (!dialog || typeof dialog.showModal !== "function") {
        popUpMessage("center", opts.message || opts.title || "Subscribed!", opts.variant || "info");
        return;
      }

      dialog.classList.remove("is-success", "is-info", "is-error");
      dialog.classList.add("is-" + (opts.variant || "success"));

      if (dialogTitle) dialogTitle.textContent = opts.title || "";
      if (dialogPill && dialogEmail) {
        if (opts.email) {
          dialogEmail.textContent = opts.email;
          dialogPill.hidden = false;
        } else {
          dialogEmail.textContent = "";
          dialogPill.hidden = true;
        }
      }
      if (dialogMsg) dialogMsg.textContent = opts.message || "";
      if (dialogNote) {
        if (opts.note) {
          dialogNote.textContent = opts.note;
          dialogNote.hidden = false;
        } else {
          dialogNote.hidden = true;
        }
      }

      if (!dialog.open) {
        dialog.showModal();
      }
    }

    emailInput.addEventListener("input", function () {
      hasInteracted = true;
      if (emailInput.getAttribute("aria-invalid") === "true" || (fieldWrap && fieldWrap.classList.contains("is-invalid"))) {
        if (!validateEmailValue(emailInput.value)) {
          clearError();
        }
      }
    });

    emailInput.addEventListener("blur", function () {
      var val = emailInput.value.trim();
      if (!hasInteracted && !val) return;
      var errMsg = validateEmailValue(val);
      if (errMsg) {
        showError(errMsg, true);
      } else {
        clearError();
      }
    });

    form.addEventListener("submit", function (e) {
      e.preventDefault();
      if (isSubmitting) return;

      var email = emailInput.value.trim();
      var errMsg = validateEmailValue(email);
      if (errMsg) {
        hasInteracted = true;
        showError(errMsg, false);
        emailInput.focus();
        return;
      }

      clearError();
      setLoading(true);

      var bodyParams = new URLSearchParams({
        email: email,
        type: "newsletter",
        action: "add"
      });

      fetch("/api/newsletter/add/", {
        method: "POST",
        headers: {
          "Content-Type": "application/x-www-form-urlencoded; charset=UTF-8"
        },
        body: bodyParams.toString()
      })
        .then(function (response) {
          return response
            .json()
            .catch(function () {
              return { status: response.ok ? "success" : "error", msg: "" };
            })
            .then(function (data) {
              return { ok: response.ok, statusCode: response.status, data: data };
            });
        })
        .then(function (res) {
          setLoading(false);
          var payload = res.data || {};
          var apiStatus = String(payload.status || "");

          if ((res.ok || res.statusCode === 200 || res.statusCode === 201) && (apiStatus === "success" || apiStatus === "info")) {
            var isAlready = apiStatus === "info";
            var isResent = !isAlready && res.statusCode === 200;

            hasInteracted = false;
            form.reset();
            clearError();

            if (isAlready) {
              showResponsePopup({
                variant: "info",
                title: "You're already subscribed",
                email: email,
                message: payload.msg || "This email address is already registered for our newsletter updates.",
                note: ""
              });
            } else if (isResent) {
              showResponsePopup({
                variant: "success",
                title: "Verification link sent",
                email: email,
                message: payload.msg || "We've re-sent your verification link. Open your inbox to confirm your subscription.",
                note: "Didn't spot it yet? Check your Promotions or Spam folder within a minute."
              });
            } else {
              showResponsePopup({
                variant: "success",
                title: "Thank you for subscribing!",
                email: email,
                message: payload.msg || "We've sent a confirmation link to your inbox. Confirm it once to receive early updates.",
                note: "Didn't spot it yet? Check your Promotions or Spam folder within a minute."
              });
            }
          } else {
            showResponsePopup({
              variant: "error",
              title: "Unable to subscribe",
              email: email,
              message: payload.msg || "Please check your email address and try again.",
              note: ""
            });
          }
        })
        .catch(function () {
          setLoading(false);
          showResponsePopup({
            variant: "error",
            title: "Connection issue",
            email: email,
            message: "Network error while subscribing. Please try again in a moment.",
            note: ""
          });
        });
    });
  }

  function initContactForm() {
    var form = document.getElementById("contactForm");
    if (!form || !window.jQuery) return;
    form.addEventListener("submit", function (e) {
      e.preventDefault();
      var btn = document.getElementById("contactSubmitBtn");
      if (btn) {
        btn.disabled = true;
        btn.textContent = "Sending...";
      }
      var payload = window.jQuery(form).serialize() + "&format=json";
      window.jQuery.ajax({
        url: "/api/enquiry/",
        type: "POST",
        dataType: "json",
        data: payload,
        success: function (res) {
          if (btn) {
            btn.disabled = false;
            btn.textContent = "Send Message";
          }
          if (res && (res.status === "success" || res.status === 200)) {
            popUpMessage("center", res.msg || "Message sent successfully!", "success");
            form.reset();
          } else {
            popUpMessage("center", (res && res.msg) || "Please check your details.", "warning");
          }
        },
        error: function () {
          if (btn) {
            btn.disabled = false;
            btn.textContent = "Send Message";
          }
          popUpMessage("center", "Unable to send message right now.", "error");
        }
      });
    });
  }

  function initPlugins() {
    document.querySelectorAll('[data-auto-submit="true"]').forEach(function (el) {
      el.addEventListener("change", function () {
        if (el.form) el.form.submit();
      });
    });

    if (window.jQuery && typeof window.jQuery.fn.select2 === "function") {
      window.jQuery(".selectJS").each(function () {
        var placeholder = window.jQuery(this).data("title") || "Select";
        window.jQuery(this).select2({ placeholder: placeholder, width: "100%" });
      });
    }
  }

  function boot() {
    initWhatsAppLinks();
    initRevealObserver();
    initFaqAccordion();
    initHeroSlider();
    initGalleryAndLightbox();
    initQuantityStepper();
    initCartActions();
    initNewsletterForm();
    initContactForm();
    initPlugins();
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", boot);
  } else {
    boot();
  }
})();
