/**
 * ALEYA — Business Tools & High-Quality QR Code Studio
 * Handles multi-preset payload generation, oxt.best short URLs,
 * brand center logo upload, Aleya credit attribution, and PNG/SVG/PDF export.
 */

document.addEventListener("DOMContentLoaded", function () {
  "use strict";

  var SHORTEN_ENDPOINT = "/api/v3/shortener/shorten/";
  var SHORT_DOMAIN = "oxt.best";
  var ALEYA_CREDIT_TEXT = "Powered by Aleya · aleya.in";

  var DEFAULT_CTA_BY_CATEGORY = {
    gmb: "Scan to Review Us",
    website: "Visit Our Website",
    social: "Follow Us",
    whatsapp: "Chat on WhatsApp",
    more: "Scan Me",
  };

  var SOCIAL_BASE_URLS = {
    instagram: "https://www.instagram.com/",
    facebook: "https://www.facebook.com/",
    youtube: "https://www.youtube.com/@",
    linkedin: "https://www.linkedin.com/in/",
    x: "https://x.com/",
  };

  // Crisp inline SVG data-URI preset icons (zero CORS issues)
  var PRESET_LOGOS = {
    none: "",
    gmb: svgToDataUri(
      '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><circle cx="32" cy="32" r="30" fill="#ffffff"/><path fill="#4285F4" d="M51.5 32.5c0-1.4-.1-2.8-.4-4.1H32v7.8h10.9c-.5 2.5-1.9 4.7-4 6.1v5.1h6.5c3.8-3.5 6.1-8.7 6.1-14.9z"/><path fill="#34A853" d="M32 52c5.5 0 10.1-1.8 13.5-4.9l-6.5-5.1c-1.8 1.2-4.1 1.9-7 1.9-5.4 0-9.9-3.6-11.5-8.5h-6.7v5.2C17.2 47.4 24.1 52 32 52z"/><path fill="#FBBC05" d="M20.5 35.4c-.4-1.2-.7-2.5-.7-3.9s.2-2.7.7-3.9v-5.2h-6.7C12.4 25.1 11.6 28.4 11.6 31.5s.8 6.4 2.2 9.1l6.7-5.2z"/><path fill="#EA4335" d="M32 19.1c3 0 5.7 1 7.8 3.1l5.8-5.8C42.1 13.1 37.5 11 32 11c-7.9 0-14.8 4.6-18.2 11.4l6.7 5.2C22.1 22.7 26.6 19.1 32 19.1z"/></svg>'
    ),
    website: svgToDataUri(
      '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><circle cx="32" cy="32" r="30" fill="#00647a"/><circle cx="32" cy="32" r="16" fill="none" stroke="#ffffff" stroke-width="3"/><ellipse cx="32" cy="32" rx="7.5" ry="16" fill="none" stroke="#ffffff" stroke-width="2.6"/><line x1="16" y1="32" x2="48" y2="32" stroke="#ffffff" stroke-width="2.6"/><line x1="19" y1="23" x2="45" y2="23" stroke="#ffffff" stroke-width="2"/><line x1="19" y1="41" x2="45" y2="41" stroke="#ffffff" stroke-width="2"/></svg>'
    ),
    instagram: svgToDataUri(
      '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><defs><linearGradient id="ig" x1="0" y1="1" x2="1" y2="0"><stop offset="0%" stop-color="#f58529"/><stop offset="50%" stop-color="#dd2a7b"/><stop offset="100%" stop-color="#515bd4"/></linearGradient></defs><rect x="4" y="4" width="56" height="56" rx="16" fill="url(#ig)"/><rect x="16" y="16" width="32" height="32" rx="9" fill="none" stroke="#ffffff" stroke-width="3.5"/><circle cx="32" cy="32" r="7.5" fill="none" stroke="#ffffff" stroke-width="3.5"/><circle cx="42" cy="22" r="2.2" fill="#ffffff"/></svg>'
    ),
    facebook: svgToDataUri(
      '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><circle cx="32" cy="32" r="30" fill="#1877F2"/><path fill="#ffffff" d="M35.5 52V33.8h6.1l.9-7.1h-7v-4.5c0-2.1.6-3.5 3.6-3.5h3.8v-6.4c-.7-.1-2.9-.3-5.5-.3-5.4 0-9.1 3.3-9.1 9.4v5.3h-6.1v7.1h6.1V52h7.2z"/></svg>'
    ),
    youtube: svgToDataUri(
      '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><circle cx="32" cy="32" r="30" fill="#FF0000"/><path fill="#ffffff" d="M47.8 25.4c-.4-1.6-1.7-2.9-3.3-3.3C41.6 21.3 32 21.3 32 21.3s-9.6 0-12.5.8c-1.6.4-2.9 1.7-3.3 3.3-.8 2.9-.8 6.6-.8 6.6s0 3.7.8 6.6c.4 1.6 1.7 2.9 3.3 3.3 2.9.8 12.5.8 12.5.8s9.6 0 12.5-.8c1.6-.4 2.9-1.7 3.3-3.3.8-2.9.8-6.6.8-6.6s0-3.7-.8-6.6zM28.5 37.1V26.9l9 5.1-9 5.1z"/></svg>'
    ),
    whatsapp: svgToDataUri(
      '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><circle cx="32" cy="32" r="30" fill="#25D366"/><path fill="#ffffff" d="M44.7 19.3A17.8 17.8 0 0 0 16.6 40.9L14 50.3l9.6-2.5A17.8 17.8 0 0 0 44.7 19.3zm-12.6 27a14.8 14.8 0 0 1-7.5-2.1l-.5-.3-5.7 1.5 1.5-5.5-.4-.6a14.8 14.8 0 1 1 12.6 7zm8.1-11.1c-.4-.2-2.6-1.3-3-1.4-.4-.2-.7-.2-1 .2-.3.4-1.2 1.4-1.4 1.7-.3.3-.5.3-.9.1-.4-.2-1.9-.7-3.6-2.2-1.3-1.2-2.2-2.6-2.5-3.1-.3-.4 0-.7.2-.9.2-.2.4-.5.7-.8.2-.3.3-.4.4-.7.1-.3.1-.6 0-.8-.1-.2-1-2.4-1.4-3.3-.4-.9-.7-.8-1-.8h-.9c-.3 0-.8.1-1.2.6-.4.4-1.6 1.6-1.6 3.8s1.6 4.4 1.9 4.7c.2.3 3.2 4.9 7.8 6.8 1.1.5 1.9.7 2.6.9 1.1.3 2.1.3 2.9.2.9-.1 2.6-1.1 3-2.1.4-1 .4-1.9.3-2.1-.2-.2-.5-.3-.9-.5z"/></svg>'
    ),
    aleya: "",
  };

  function svgToDataUri(svgMarkup) {
    return "data:image/svg+xml;charset=utf-8," + encodeURIComponent(svgMarkup);
  }

  // Application State
  var state = {
    category: "gmb",
    gmbMode: "url",
    socialPlatform: "instagram",
    moreMode: "phone",
    useOxt: true,
    shortCache: {}, // key: `${longUrl}|${alias}` -> short_url
    activeShortUrl: "",
    logoDataUrl: "",
    logoPreset: "none",
    logoSize: 0.26,
    logoHalo: true,
    fgColor: "#00647a",
    bgColor: "#ffffff",
    gradColor: "#0388a6",
    useGradient: false,
    dotType: "rounded",
    cornerType: "extra-rounded",
    ecLevel: "H",
    frameStyle: "card-frame",
    frameLabel: "Scan to Review Us",
    frameColor: "#00647a",
    ctaEditedManually: false,
  };

  // DOM References
  var el = {
    catBtns: document.querySelectorAll(".qr-cat-btn"),
    panes: document.querySelectorAll(".qr-input-pane"),
    gmbModeBtns: document.querySelectorAll("[data-gmb-mode]"),
    gmbPanes: document.querySelectorAll("[data-gmb-pane]"),
    socialBtns: document.querySelectorAll("[data-social]"),
    moreModeBtns: document.querySelectorAll("[data-more-mode]"),
    morePanes: document.querySelectorAll("[data-more-pane]"),

    gmbUrlInput: document.getElementById("gmbUrlInput"),
    gmbPlaceIdInput: document.getElementById("gmbPlaceIdInput"),
    websiteUrlInput: document.getElementById("websiteUrlInput"),
    socialInput: document.getElementById("socialInput"),
    waCodeInput: document.getElementById("waCodeInput"),
    waPhoneInput: document.getElementById("waPhoneInput"),
    waMessageInput: document.getElementById("waMessageInput"),
    phoneInput: document.getElementById("phoneInput"),
    emailToInput: document.getElementById("emailToInput"),
    emailSubjectInput: document.getElementById("emailSubjectInput"),
    emailBodyInput: document.getElementById("emailBodyInput"),
    wifiSsidInput: document.getElementById("wifiSsidInput"),
    wifiSecurityInput: document.getElementById("wifiSecurityInput"),
    wifiPasswordInput: document.getElementById("wifiPasswordInput"),
    wifiHiddenInput: document.getElementById("wifiHiddenInput"),
    vcardNameInput: document.getElementById("vcardNameInput"),
    vcardOrgInput: document.getElementById("vcardOrgInput"),
    vcardTitleInput: document.getElementById("vcardTitleInput"),
    vcardPhoneInput: document.getElementById("vcardPhoneInput"),
    vcardEmailInput: document.getElementById("vcardEmailInput"),
    vcardWebsiteInput: document.getElementById("vcardWebsiteInput"),
    vcardAddressInput: document.getElementById("vcardAddressInput"),
    plainTextInput: document.getElementById("plainTextInput"),

    oxtBox: document.getElementById("oxtShortenerBox"),
    oxtControls: document.getElementById("oxtControls"),
    oxtAliasInput: document.getElementById("oxtAliasInput"),
    generateQrBtn: document.getElementById("generateQrBtn"),
    oxtResultBar: document.getElementById("oxtResultBar"),
    oxtShortUrlText: document.getElementById("oxtShortUrlText"),
    copyShortUrlBtn: document.getElementById("copyShortUrlBtn"),
    openShortUrlBtn: document.getElementById("openShortUrlBtn"),
    oxtErrorBanner: document.getElementById("oxtErrorBanner"),

    brandLogoInput: document.getElementById("brandLogoInput"),
    brandLogoDropzone: document.getElementById("brandLogoDropzone"),
    logoThumbImg: document.getElementById("logoThumbImg"),
    logoFileName: document.getElementById("logoFileName"),
    clearLogoBtn: document.getElementById("clearLogoBtn"),
    logoPresetBtns: document.querySelectorAll("[data-logo-preset]"),
    logoSizeRange: document.getElementById("logoSizeRange"),
    logoSizeVal: document.getElementById("logoSizeVal"),
    logoHaloToggle: document.getElementById("logoHaloToggle"),

    swatchBtns: document.querySelectorAll(".qr-swatch"),
    fgColorInput: document.getElementById("fgColorInput"),
    fgColorHex: document.getElementById("fgColorHex"),
    bgColorInput: document.getElementById("bgColorInput"),
    bgColorHex: document.getElementById("bgColorHex"),
    gradColorInput: document.getElementById("gradColorInput"),
    useGradientToggle: document.getElementById("useGradientToggle"),
    dotStyleSelect: document.getElementById("dotStyleSelect"),
    cornerStyleSelect: document.getElementById("cornerStyleSelect"),
    ecLevelSelect: document.getElementById("ecLevelSelect"),

    frameStyleSelect: document.getElementById("frameStyleSelect"),
    frameLabelInput: document.getElementById("frameLabelInput"),
    frameColorInput: document.getElementById("frameColorInput"),
    frameColorHex: document.getElementById("frameColorHex"),

    qrEcBadge: document.getElementById("qrEcBadge"),
    qrCardStage: document.getElementById("qrCardStage"),
    qrCanvasMount: document.getElementById("qrCanvasMount"),
    qrCtaBanner: document.getElementById("qrCtaBanner"),
    qrCtaText: document.getElementById("qrCtaText"),
    qrAleyaCredit: document.getElementById("qrAleyaCredit"),
    qrAleyaCreditImg: document.querySelector("#qrAleyaCredit img"),
    qrPayloadPreview: document.getElementById("qrPayloadPreview"),

    exportSizeSelect: document.getElementById("exportSizeSelect"),
    downloadPngBtn: document.getElementById("downloadPngBtn"),
    downloadSvgBtn: document.getElementById("downloadSvgBtn"),
    downloadPdfBtn: document.getElementById("downloadPdfBtn"),
    copyQrImgBtn: document.getElementById("copyQrImgBtn"),
    qrToast: document.getElementById("qrToast"),
  };

  if (!el.qrCanvasMount) return;

  // Preload Aleya mark as data URL so exports remain self-contained and CORS-safe
  var aleyaMarkDataUrl = "";
  if (el.qrAleyaCreditImg && el.qrAleyaCreditImg.src) {
    imageUrlToDataUrl(el.qrAleyaCreditImg.src, function (dataUrl) {
      aleyaMarkDataUrl = dataUrl || "";
      PRESET_LOGOS.aleya = aleyaMarkDataUrl;
    });
  }

  var qrInstance = null;
  var shortenTimer = null;
  var toastTimer = null;
  var inFlightRequests = {};

  function showToast(msg) {
    if (!el.qrToast) return;
    el.qrToast.textContent = msg;
    el.qrToast.classList.add("visible");
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () {
      el.qrToast.classList.remove("visible");
    }, 2800);
  }

  function showOxtError(msg) {
    if (!el.oxtErrorBanner) return;
    if (!msg) {
      el.oxtErrorBanner.textContent = "";
      el.oxtErrorBanner.classList.remove("visible");
    } else {
      el.oxtErrorBanner.textContent = msg;
      el.oxtErrorBanner.classList.add("visible");
    }
  }

  function isUrlCategory() {
    return (
      state.category === "gmb" ||
      state.category === "website" ||
      state.category === "social" ||
      state.category === "whatsapp"
    );
  }

  function normalizeHttpUrl(raw) {
    var val = (raw || "").trim();
    if (!val) return "";
    if (!/^https?:\/\//i.test(val)) {
      val = "https://" + val;
    }
    return val;
  }

  function isLikelyValidUrl(url) {
    if (!url) return false;
    try {
      var parsed = new URL(url);
      return (
        (parsed.protocol === "http:" || parsed.protocol === "https:") &&
        parsed.hostname.indexOf(".") !== -1
      );
    } catch (e) {
      return false;
    }
  }

  function escapeWifiField(val) {
    return String(val || "").replace(/([\\;,:"])/g, "\\$1");
  }

  function buildRawPayload() {
    switch (state.category) {
      case "gmb": {
        if (state.gmbMode === "review") {
          var pid = (el.gmbPlaceIdInput.value || "").trim();
          if (!pid) return "";
          return "https://search.google.com/local/writereview?placeid=" + encodeURIComponent(pid);
        }
        return normalizeHttpUrl(el.gmbUrlInput.value);
      }

      case "website":
        return normalizeHttpUrl(el.websiteUrlInput.value);

      case "social": {
        var rawSocial = (el.socialInput.value || "").trim();
        if (!rawSocial) return "";
        if (/^https?:\/\//i.test(rawSocial) || rawSocial.indexOf(".") !== -1) {
          return normalizeHttpUrl(rawSocial);
        }
        var handle = rawSocial.replace(/^@+/, "");
        var base = SOCIAL_BASE_URLS[state.socialPlatform] || "https://www.instagram.com/";
        return base + encodeURIComponent(handle);
      }

      case "whatsapp": {
        var cc = (el.waCodeInput.value || "").replace(/\D+/g, "");
        var num = (el.waPhoneInput.value || "").replace(/\D+/g, "");
        if (!num) return "";
        var waUrl = "https://wa.me/" + cc + num;
        var msg = (el.waMessageInput.value || "").trim();
        if (msg) {
          waUrl += "?text=" + encodeURIComponent(msg);
        }
        return waUrl;
      }

      case "more": {
        switch (state.moreMode) {
          case "phone": {
            var p = (el.phoneInput.value || "").trim();
            return p ? "tel:" + p.replace(/\s+/g, "") : "";
          }
          case "email": {
            var to = (el.emailToInput.value || "").trim();
            if (!to) return "";
            var params = [];
            var sub = (el.emailSubjectInput.value || "").trim();
            var body = (el.emailBodyInput.value || "").trim();
            if (sub) params.push("subject=" + encodeURIComponent(sub));
            if (body) params.push("body=" + encodeURIComponent(body));
            return "mailto:" + to + (params.length ? "?" + params.join("&") : "");
          }
          case "wifi": {
            var ssid = (el.wifiSsidInput.value || "").trim();
            if (!ssid) return "";
            var sec = el.wifiSecurityInput.value || "WPA";
            var pass = sec === "nopass" ? "" : el.wifiPasswordInput.value || "";
            var hid = el.wifiHiddenInput.checked ? "true" : "false";
            return (
              "WIFI:T:" +
              sec +
              ";S:" +
              escapeWifiField(ssid) +
              ";P:" +
              escapeWifiField(pass) +
              ";H:" +
              hid +
              ";;"
            );
          }
          case "vcard": {
            var fullName = (el.vcardNameInput.value || "").trim();
            var org = (el.vcardOrgInput.value || "").trim();
            var title = (el.vcardTitleInput.value || "").trim();
            var tel = (el.vcardPhoneInput.value || "").trim();
            var email = (el.vcardEmailInput.value || "").trim();
            var site = (el.vcardWebsiteInput.value || "").trim();
            var addr = (el.vcardAddressInput.value || "").trim();
            if (!fullName && !org && !tel && !email) return "";
            var lines = ["BEGIN:VCARD", "VERSION:3.0"];
            if (fullName) lines.push("FN:" + fullName, "N:;" + fullName + ";;;");
            if (org) lines.push("ORG:" + org);
            if (title) lines.push("TITLE:" + title);
            if (tel) lines.push("TEL;TYPE=CELL:" + tel);
            if (email) lines.push("EMAIL:" + email);
            if (site) lines.push("URL:" + normalizeHttpUrl(site));
            if (addr) lines.push("ADR:;;" + addr + ";;;;");
            lines.push("END:VCARD");
            return lines.join("\n");
          }
          case "text":
            return (el.plainTextInput.value || "").trim();
        }
      }
    }
    return "";
  }

  function getActiveQrData() {
    var raw = buildRawPayload();
    if (isUrlCategory() && state.useOxt && raw) {
      var alias = (el.oxtAliasInput.value || "").trim();
      var cacheKey = raw + "|" + alias;
      if (state.shortCache[cacheKey]) {
        return state.shortCache[cacheKey];
      }
    }
    return raw || "https://aleya.in";
  }

  function buildQrOptions(sizePx) {
    var data = getActiveQrData();
    var dotsColor = state.fgColor;
    var dotsObj = {
      type: state.dotType,
      color: dotsColor,
    };

    if (state.useGradient) {
      dotsObj.gradient = {
        type: "linear",
        rotation: 0.78,
        colorStops: [
          { offset: 0, color: state.fgColor },
          { offset: 1, color: state.gradColor },
        ],
      };
    }

    var opts = {
      width: sizePx,
      height: sizePx,
      type: "svg",
      data: data,
      margin: 8,
      qrOptions: {
        errorCorrectionLevel: state.ecLevel,
      },
      dotsOptions: dotsObj,
      cornersSquareOptions: {
        type: state.cornerType,
        color: state.fgColor,
      },
      cornersDotOptions: {
        type: state.cornerType === "dot" ? "dot" : "square",
        color: state.fgColor,
      },
      backgroundOptions: {
        color: state.bgColor,
      },
    };

    if (state.logoDataUrl) {
      opts.image = state.logoDataUrl;
      opts.imageOptions = {
        crossOrigin: "anonymous",
        hideBackgroundDots: true,
        imageSize: state.logoSize,
        margin: state.logoHalo ? 6 : 0,
      };
    } else {
      opts.image = undefined;
    }

    return opts;
  }

  function renderPreview() {
    var data = getActiveQrData();
    if (el.qrPayloadPreview) {
      el.qrPayloadPreview.textContent = data;
    }

    // Update frame visuals
    if (el.qrCardStage) {
      el.qrCardStage.classList.remove("frame-card-frame", "frame-bottom-pill", "frame-none");
      el.qrCardStage.classList.add("frame-" + state.frameStyle);
    }
    if (el.qrCtaBanner) {
      el.qrCtaBanner.style.backgroundColor = state.frameColor;
    }
    if (el.qrCtaText) {
      el.qrCtaText.textContent = state.frameLabel.trim() || "Scan Me";
    }
    if (el.qrEcBadge) {
      var labelMap = { H: "EC: H (30%)", Q: "EC: Q (25%)", M: "EC: M (15%)" };
      el.qrEcBadge.textContent = labelMap[state.ecLevel] || "EC: H (30%)";
    }

    if (typeof QRCodeStyling === "undefined") {
      el.qrCanvasMount.textContent = "QR engine loading…";
      return;
    }

    var opts = buildQrOptions(248);
    if (!qrInstance) {
      qrInstance = new QRCodeStyling(opts);
      el.qrCanvasMount.innerHTML = "";
      qrInstance.append(el.qrCanvasMount);
    } else {
      qrInstance.update(opts);
    }
  }

  function updateShortResultUi(shortUrl) {
    state.activeShortUrl = shortUrl || "";
    if (!el.oxtResultBar) return;

    if (shortUrl) {
      el.oxtShortUrlText.textContent = shortUrl;
      el.openShortUrlBtn.setAttribute("href", shortUrl);
      el.oxtResultBar.classList.add("visible");
    } else {
      el.oxtResultBar.classList.remove("visible");
    }
  }

  function requestShortUrl(showFeedback) {
    clearTimeout(shortenTimer);

    if (!isUrlCategory() || !state.useOxt) {
      updateShortResultUi("");
      return Promise.resolve("");
    }

    var longUrl = buildRawPayload();
    if (!isLikelyValidUrl(longUrl)) {
      if (showFeedback) {
        showOxtError("Please enter a valid destination URL to shorten.");
      }
      return Promise.resolve("");
    }

    var alias = (el.oxtAliasInput.value || "").trim();
    var cacheKey = longUrl + "|" + alias;
    if (state.shortCache[cacheKey]) {
      showOxtError("");
      updateShortResultUi(state.shortCache[cacheKey]);
      renderPreview();
      return Promise.resolve(state.shortCache[cacheKey]);
    }

    if (inFlightRequests[cacheKey]) {
      return inFlightRequests[cacheKey];
    }

    showOxtError("");
    if (el.generateQrBtn) {
      el.generateQrBtn.disabled = true;
      el.generateQrBtn.querySelector("span").textContent = "Shortening…";
    }

    var reqPromise = fetch(SHORTEN_ENDPOINT, {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        Accept: "application/json",
      },
      body: JSON.stringify({
        url: longUrl,
        long_url: longUrl,
        alias: alias,
        short_domain: SHORT_DOMAIN,
      }),
    })
      .then(function (res) {
        return res.json().then(function (json) {
          return { ok: res.ok, data: json };
        });
      })
      .then(function (resp) {
        if (resp.ok && resp.data && resp.data.status === "success" && resp.data.short_url) {
          var shortUrl = resp.data.short_url;
          state.shortCache[cacheKey] = shortUrl;
          updateShortResultUi(shortUrl);
          renderPreview();
          if (showFeedback) {
            showToast("Shortened to " + shortUrl);
          }
          return shortUrl;
        }
        var errMsg = (resp.data && resp.data.msg) || "Could not create short link.";
        showOxtError(errMsg);
        return "";
      })
      .catch(function () {
        showOxtError("Network error while reaching the shortener service.");
        return "";
      })
      .finally(function () {
        delete inFlightRequests[cacheKey];
        if (el.generateQrBtn) {
          el.generateQrBtn.disabled = false;
          el.generateQrBtn.querySelector("span").textContent = "Generate Short Link";
        }
      });

    inFlightRequests[cacheKey] = reqPromise;
    return reqPromise;
  }

  function scheduleShortenAndRender() {
    renderPreview();
    if (!isUrlCategory() || !state.useOxt) {
      updateShortResultUi("");
      showOxtError("");
      return;
    }

    var raw = buildRawPayload();
    var alias = (el.oxtAliasInput.value || "").trim();
    var cacheKey = raw + "|" + alias;
    if (state.shortCache[cacheKey]) {
      showOxtError("");
      updateShortResultUi(state.shortCache[cacheKey]);
      renderPreview();
      return;
    }

    updateShortResultUi("");
    clearTimeout(shortenTimer);
    if (isLikelyValidUrl(raw)) {
      shortenTimer = setTimeout(function () {
        requestShortUrl(false);
      }, 750);
    }
  }

  // Category & Submode Switching
  function setCategory(cat) {
    state.category = cat;
    el.catBtns.forEach(function (btn) {
      var active = btn.dataset.category === cat;
      btn.classList.toggle("active", active);
      btn.setAttribute("aria-selected", active ? "true" : "false");
    });

    el.panes.forEach(function (pane) {
      pane.classList.toggle("active", pane.dataset.pane === cat);
    });

    if (el.oxtBox) {
      el.oxtBox.classList.toggle("hidden", !isUrlCategory());
    }

    if (!state.ctaEditedManually) {
      state.frameLabel = DEFAULT_CTA_BY_CATEGORY[cat] || "Scan Me";
      if (el.frameLabelInput) {
        el.frameLabelInput.value = state.frameLabel;
      }
    }

    scheduleShortenAndRender();
  }

  el.catBtns.forEach(function (btn) {
    btn.addEventListener("click", function () {
      setCategory(btn.dataset.category);
    });
  });

  // Handoff listener from UTM Builder -> QR Code Studio
  document.addEventListener("aleya:open-qr-url", function (ev) {
    var detail = (ev && ev.detail) || {};
    if (!detail.url) return;
    if (el.websiteUrlInput) {
      el.websiteUrlInput.value = detail.url;
    }
    if (el.oxtAliasInput) {
      el.oxtAliasInput.value = "";
    }
    if (detail.shortUrl) {
      state.shortCache[detail.url + "|"] = detail.shortUrl;
      updateShortResultUi(detail.shortUrl);
    }
    if (detail.cta && el.frameLabelInput) {
      state.ctaEditedManually = true;
      state.frameLabel = detail.cta;
      el.frameLabelInput.value = detail.cta;
    }
    setCategory("website");
    if (!detail.shortUrl) {
      requestShortUrl(false);
    }
  });

  el.gmbModeBtns.forEach(function (btn) {
    btn.addEventListener("click", function () {
      state.gmbMode = btn.dataset.gmbMode;
      el.gmbModeBtns.forEach(function (b) {
        b.classList.toggle("active", b === btn);
      });
      el.gmbPanes.forEach(function (p) {
        p.classList.toggle("active", p.dataset.gmbPane === state.gmbMode);
      });
      scheduleShortenAndRender();
    });
  });

  el.socialBtns.forEach(function (btn) {
    btn.addEventListener("click", function () {
      state.socialPlatform = btn.dataset.social;
      el.socialBtns.forEach(function (b) {
        b.classList.toggle("active", b === btn);
      });
      scheduleShortenAndRender();
    });
  });

  el.moreModeBtns.forEach(function (btn) {
    btn.addEventListener("click", function () {
      state.moreMode = btn.dataset.moreMode;
      el.moreModeBtns.forEach(function (b) {
        b.classList.toggle("active", b === btn);
      });
      el.morePanes.forEach(function (p) {
        p.classList.toggle("active", p.dataset.morePane === state.moreMode);
      });
      renderPreview();
    });
  });

  // Wire all content inputs
  var contentInputs = [
    el.gmbUrlInput,
    el.gmbPlaceIdInput,
    el.websiteUrlInput,
    el.socialInput,
    el.waCodeInput,
    el.waPhoneInput,
    el.waMessageInput,
    el.phoneInput,
    el.emailToInput,
    el.emailSubjectInput,
    el.emailBodyInput,
    el.wifiSsidInput,
    el.wifiSecurityInput,
    el.wifiPasswordInput,
    el.wifiHiddenInput,
    el.vcardNameInput,
    el.vcardOrgInput,
    el.vcardTitleInput,
    el.vcardPhoneInput,
    el.vcardEmailInput,
    el.vcardWebsiteInput,
    el.vcardAddressInput,
    el.plainTextInput,
    el.oxtAliasInput,
  ];

  contentInputs.forEach(function (input) {
    if (!input) return;
    var evt = input.tagName === "SELECT" || input.type === "checkbox" ? "change" : "input";
    input.addEventListener(evt, scheduleShortenAndRender);
  });

  // Shortener controls
  if (el.generateQrBtn) {
    el.generateQrBtn.addEventListener("click", function () {
      requestShortUrl(true);
    });
  }

  if (el.copyShortUrlBtn) {
    el.copyShortUrlBtn.addEventListener("click", function () {
      if (!state.activeShortUrl) return;
      copyText(state.activeShortUrl, "Copied short URL: " + state.activeShortUrl);
    });
  }

  // Brand Logo Upload & Presets
  function setLogo(dataUrl, label, presetKey) {
    state.logoDataUrl = dataUrl || "";
    state.logoPreset = presetKey || "custom";

    if (state.logoDataUrl) {
      // Auto-upgrade error correction to H for scan safety with center logo
      state.ecLevel = "H";
      if (el.ecLevelSelect) el.ecLevelSelect.value = "H";
      if (el.brandLogoDropzone) el.brandLogoDropzone.classList.add("has-logo");
      if (el.logoThumbImg) el.logoThumbImg.src = state.logoDataUrl;
      if (el.logoFileName) el.logoFileName.textContent = label || "Brand Logo";
      if (el.clearLogoBtn) el.clearLogoBtn.classList.add("visible");
    } else {
      if (el.brandLogoDropzone) el.brandLogoDropzone.classList.remove("has-logo");
      if (el.logoThumbImg) el.logoThumbImg.src = "";
      if (el.clearLogoBtn) el.clearLogoBtn.classList.remove("visible");
      if (el.brandLogoInput) el.brandLogoInput.value = "";
    }

    el.logoPresetBtns.forEach(function (b) {
      b.classList.toggle("active", b.dataset.logoPreset === state.logoPreset);
    });

    renderPreview();
  }

  function handleLogoFile(file) {
    if (!file) return;
    if (!/^image\/(png|jpeg|jpg|webp|svg\+xml)$/i.test(file.type)) {
      showToast("Please upload a PNG, SVG, JPG, or WebP logo.");
      return;
    }
    if (file.size > 4 * 1024 * 1024) {
      showToast("Logo image should be under 4 MB.");
      return;
    }
    var reader = new FileReader();
    reader.onload = function (ev) {
      setLogo(ev.target.result, file.name, "custom");
      showToast("Brand logo placed in QR center");
    };
    reader.readAsDataURL(file);
  }

  if (el.brandLogoInput) {
    el.brandLogoInput.addEventListener("change", function () {
      if (el.brandLogoInput.files && el.brandLogoInput.files[0]) {
        handleLogoFile(el.brandLogoInput.files[0]);
      }
    });
  }

  if (el.brandLogoDropzone) {
    el.brandLogoDropzone.addEventListener("dragover", function (e) {
      e.preventDefault();
      el.brandLogoDropzone.classList.add("drag-over");
    });
    el.brandLogoDropzone.addEventListener("dragleave", function () {
      el.brandLogoDropzone.classList.remove("drag-over");
    });
    el.brandLogoDropzone.addEventListener("drop", function (e) {
      e.preventDefault();
      el.brandLogoDropzone.classList.remove("drag-over");
      if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0]) {
        handleLogoFile(e.dataTransfer.files[0]);
      }
    });
  }

  if (el.clearLogoBtn) {
    el.clearLogoBtn.addEventListener("click", function () {
      setLogo("", "", "none");
      showToast("Center logo removed");
    });
  }

  el.logoPresetBtns.forEach(function (btn) {
    btn.addEventListener("click", function () {
      var key = btn.dataset.logoPreset;
      if (key === "none") {
        setLogo("", "", "none");
        return;
      }
      var dataUrl = PRESET_LOGOS[key] || "";
      if (key === "aleya" && !dataUrl && el.qrAleyaCreditImg) {
        dataUrl = el.qrAleyaCreditImg.src;
      }
      setLogo(dataUrl, key.toUpperCase() + " Icon", key);
    });
  });

  if (el.logoSizeRange) {
    el.logoSizeRange.addEventListener("input", function () {
      var pct = parseInt(el.logoSizeRange.value, 10) || 26;
      state.logoSize = pct / 100;
      if (el.logoSizeVal) el.logoSizeVal.textContent = pct + "%";
      renderPreview();
    });
  }

  if (el.logoHaloToggle) {
    el.logoHaloToggle.addEventListener("change", function () {
      state.logoHalo = el.logoHaloToggle.checked;
      renderPreview();
    });
  }

  // Color & Style Controls
  el.swatchBtns.forEach(function (btn) {
    btn.addEventListener("click", function () {
      el.swatchBtns.forEach(function (b) {
        b.classList.remove("active");
      });
      btn.classList.add("active");
      state.fgColor = btn.dataset.fg;
      state.bgColor = btn.dataset.bg;
      state.frameColor = btn.dataset.fg;
      if (el.fgColorInput) el.fgColorInput.value = state.fgColor;
      if (el.fgColorHex) el.fgColorHex.textContent = state.fgColor;
      if (el.bgColorInput) el.bgColorInput.value = state.bgColor;
      if (el.bgColorHex) el.bgColorHex.textContent = state.bgColor;
      if (el.frameColorInput) el.frameColorInput.value = state.frameColor;
      if (el.frameColorHex) el.frameColorHex.textContent = state.frameColor;
      renderPreview();
    });
  });

  if (el.fgColorInput) {
    el.fgColorInput.addEventListener("input", function () {
      state.fgColor = el.fgColorInput.value;
      if (el.fgColorHex) el.fgColorHex.textContent = state.fgColor;
      renderPreview();
    });
  }

  if (el.bgColorInput) {
    el.bgColorInput.addEventListener("input", function () {
      state.bgColor = el.bgColorInput.value;
      if (el.bgColorHex) el.bgColorHex.textContent = state.bgColor;
      renderPreview();
    });
  }

  if (el.gradColorInput) {
    el.gradColorInput.addEventListener("input", function () {
      state.gradColor = el.gradColorInput.value;
      renderPreview();
    });
  }

  if (el.useGradientToggle) {
    el.useGradientToggle.addEventListener("change", function () {
      state.useGradient = el.useGradientToggle.checked;
      renderPreview();
    });
  }

  if (el.dotStyleSelect) {
    el.dotStyleSelect.addEventListener("change", function () {
      state.dotType = el.dotStyleSelect.value;
      renderPreview();
    });
  }

  if (el.cornerStyleSelect) {
    el.cornerStyleSelect.addEventListener("change", function () {
      state.cornerType = el.cornerStyleSelect.value;
      renderPreview();
    });
  }

  if (el.ecLevelSelect) {
    el.ecLevelSelect.addEventListener("change", function () {
      state.ecLevel = el.ecLevelSelect.value;
      renderPreview();
    });
  }

  if (el.frameStyleSelect) {
    el.frameStyleSelect.addEventListener("change", function () {
      state.frameStyle = el.frameStyleSelect.value;
      renderPreview();
    });
  }

  if (el.frameLabelInput) {
    el.frameLabelInput.addEventListener("input", function () {
      state.ctaEditedManually = true;
      state.frameLabel = el.frameLabelInput.value;
      renderPreview();
    });
  }

  if (el.frameColorInput) {
    el.frameColorInput.addEventListener("input", function () {
      state.frameColor = el.frameColorInput.value;
      if (el.frameColorHex) el.frameColorHex.textContent = state.frameColor;
      renderPreview();
    });
  }

  // Export Helpers: Composite High-Res PNG, Vector SVG, Print PDF
  function ensureReadyForExport() {
    if (isUrlCategory() && state.useOxt) {
      var raw = buildRawPayload();
      var alias = (el.oxtAliasInput.value || "").trim();
      var key = raw + "|" + alias;
      if (isLikelyValidUrl(raw) && !state.shortCache[key]) {
        return requestShortUrl(false);
      }
    }
    return Promise.resolve("");
  }

  function buildCompositeCanvas(qrSize) {
    return ensureReadyForExport().then(function () {
      var exportOpts = buildQrOptions(qrSize);
      exportOpts.type = "canvas";
      var exportQr = new QRCodeStyling(exportOpts);
      return exportQr.getRawData("png").then(function (qrBlob) {
        return blobToImage(qrBlob).then(function (qrImg) {
          var showCta = state.frameStyle !== "none";
          var pad = Math.round(qrSize * 0.08);
          var ctaH = showCta ? Math.round(qrSize * 0.13) : 0;
          var ctaGap = showCta ? Math.round(qrSize * 0.04) : 0;
          var creditH = Math.round(qrSize * 0.085);
          var totalW = qrSize + pad * 2;
          var totalH = pad + qrSize + ctaGap + ctaH + creditH + Math.round(pad * 0.55);

          var canvas = document.createElement("canvas");
          canvas.width = totalW;
          canvas.height = totalH;
          var ctx = canvas.getContext("2d");

          // Card background
          ctx.fillStyle = "#ffffff";
          drawRoundedRect(ctx, 0, 0, totalW, totalH, Math.round(qrSize * 0.06));
          ctx.fill();

          // Subtle outer border
          ctx.strokeStyle = "rgba(15, 23, 42, 0.10)";
          ctx.lineWidth = Math.max(2, Math.round(qrSize * 0.003));
          ctx.stroke();

          // Draw high-res QR code
          ctx.drawImage(qrImg, pad, pad, qrSize, qrSize);

          var cursorY = pad + qrSize;

          // Draw CTA Banner
          if (showCta) {
            cursorY += ctaGap;
            var bannerW = state.frameStyle === "bottom-pill" ? Math.round(qrSize * 0.78) : qrSize;
            var bannerX = Math.round((totalW - bannerW) / 2);
            var bannerRadius =
              state.frameStyle === "bottom-pill" ? Math.round(ctaH / 2) : Math.round(qrSize * 0.03);

            ctx.fillStyle = state.frameColor || "#00647a";
            drawRoundedRect(ctx, bannerX, cursorY, bannerW, ctaH, bannerRadius);
            ctx.fill();

            ctx.fillStyle = "#ffffff";
            ctx.font = "700 " + Math.round(ctaH * 0.42) + "px Inter, Arial, sans-serif";
            ctx.textAlign = "center";
            ctx.textBaseline = "middle";
            ctx.fillText(
              (state.frameLabel || "Scan Me").trim() || "Scan Me",
              totalW / 2,
              cursorY + ctaH / 2 + 1
            );
            cursorY += ctaH;
          }

          // Dashed divider & Aleya Credit below QR code
          var dividerY = cursorY + Math.round(creditH * 0.22);
          ctx.save();
          ctx.strokeStyle = "rgba(15, 23, 42, 0.12)";
          ctx.lineWidth = Math.max(1, Math.round(qrSize * 0.002));
          ctx.setLineDash([Math.round(qrSize * 0.01), Math.round(qrSize * 0.01)]);
          ctx.beginPath();
          ctx.moveTo(pad, dividerY);
          ctx.lineTo(totalW - pad, dividerY);
          ctx.stroke();
          ctx.restore();

          ctx.fillStyle = "#475569";
          ctx.font = "600 " + Math.round(qrSize * 0.032) + "px Inter, Arial, sans-serif";
          ctx.textAlign = "center";
          ctx.textBaseline = "middle";
          ctx.fillText(
            ALEYA_CREDIT_TEXT,
            totalW / 2,
            dividerY + Math.round((totalH - dividerY) * 0.55)
          );

          return canvas;
        });
      });
    });
  }

  function buildFramedSvgString() {
    var qrSize = 600;
    return ensureReadyForExport().then(function () {
      var exportQr = new QRCodeStyling(buildQrOptions(qrSize));
      return exportQr.getRawData("svg").then(function (svgBlob) {
        return svgBlob.text().then(function (rawSvg) {
          var parser = new DOMParser();
          var doc = parser.parseFromString(rawSvg, "image/svg+xml");
          var innerSvg = doc.documentElement;
          innerSvg.setAttribute("x", "48");
          innerSvg.setAttribute("y", "48");
          innerSvg.setAttribute("width", String(qrSize));
          innerSvg.setAttribute("height", String(qrSize));

          var showCta = state.frameStyle !== "none";
          var totalW = 696;
          var ctaBlock = "";
          var creditY = 696;
          var totalH = 736;

          if (showCta) {
            var bannerW = state.frameStyle === "bottom-pill" ? 460 : qrSize;
            var bannerX = Math.round((totalW - bannerW) / 2);
            var rx = state.frameStyle === "bottom-pill" ? 36 : 16;
            var safeLabel = escapeXml((state.frameLabel || "Scan Me").trim() || "Scan Me");
            ctaBlock =
              '<rect x="' +
              bannerX +
              '" y="672" width="' +
              bannerW +
              '" height="72" rx="' +
              rx +
              '" fill="' +
              escapeXml(state.frameColor || "#00647a") +
              '"/>' +
              '<text x="' +
              totalW / 2 +
              '" y="717" text-anchor="middle" font-family="Inter, Arial, sans-serif" font-size="30" font-weight="700" fill="#ffffff">' +
              safeLabel +
              "</text>";
            creditY = 794;
            totalH = 824;
          }

          var serializer = new XMLSerializer();
          var innerSerialized = serializer.serializeToString(innerSvg);

          return (
            '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" viewBox="0 0 ' +
            totalW +
            " " +
            totalH +
            '" width="' +
            totalW +
            '" height="' +
            totalH +
            '">' +
            '<rect x="2" y="2" width="' +
            (totalW - 4) +
            '" height="' +
            (totalH - 4) +
            '" rx="34" fill="#ffffff" stroke="#e2e8f0" stroke-width="2"/>' +
            innerSerialized +
            ctaBlock +
            '<line x1="48" y1="' +
            (creditY - 34) +
            '" x2="' +
            (totalW - 48) +
            '" y2="' +
            (creditY - 34) +
            '" stroke="#cbd5e1" stroke-width="2" stroke-dasharray="6 6"/>' +
            '<text x="' +
            totalW / 2 +
            '" y="' +
            creditY +
            '" text-anchor="middle" font-family="Inter, Arial, sans-serif" font-size="20" font-weight="600" fill="#475569">' +
            escapeXml(ALEYA_CREDIT_TEXT) +
            "</text></svg>"
          );
        });
      });
    });
  }

  function escapeXml(str) {
    return String(str)
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;");
  }

  function drawRoundedRect(ctx, x, y, w, h, r) {
    var radius = Math.min(r, w / 2, h / 2);
    ctx.beginPath();
    ctx.moveTo(x + radius, y);
    ctx.arcTo(x + w, y, x + w, y + h, radius);
    ctx.arcTo(x + w, y + h, x, y + h, radius);
    ctx.arcTo(x, y + h, x, y, radius);
    ctx.arcTo(x, y, x + w, y, radius);
    ctx.closePath();
  }

  function blobToImage(blob) {
    return new Promise(function (resolve, reject) {
      var url = URL.createObjectURL(blob);
      var img = new Image();
      img.onload = function () {
        URL.revokeObjectURL(url);
        resolve(img);
      };
      img.onerror = function (err) {
        URL.revokeObjectURL(url);
        reject(err);
      };
      img.src = url;
    });
  }

  function imageUrlToDataUrl(url, cb) {
    var img = new Image();
    img.crossOrigin = "anonymous";
    img.onload = function () {
      try {
        var c = document.createElement("canvas");
        c.width = img.naturalWidth || 64;
        c.height = img.naturalHeight || 64;
        c.getContext("2d").drawImage(img, 0, 0);
        cb(c.toDataURL("image/png"));
      } catch (e) {
        cb("");
      }
    };
    img.onerror = function () {
      cb("");
    };
    img.src = url;
  }

  function triggerDownload(blob, filename) {
    var url = URL.createObjectURL(blob);
    var a = document.createElement("a");
    a.href = url;
    a.download = filename;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    setTimeout(function () {
      URL.revokeObjectURL(url);
    }, 1000);
  }

  function getExportBasename() {
    var slug = (el.oxtAliasInput && el.oxtAliasInput.value.trim()) || state.category;
    return "aleya-qr-" + slug.replace(/[^a-zA-Z0-9_-]/g, "-");
  }

  function copyText(text, successMsg) {
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(text).then(function () {
        showToast(successMsg);
      });
    } else {
      var tmp = document.createElement("input");
      tmp.value = text;
      document.body.appendChild(tmp);
      tmp.select();
      document.execCommand("copy");
      document.body.removeChild(tmp);
      showToast(successMsg);
    }
  }

  // Export Button Handlers
  if (el.downloadPngBtn) {
    el.downloadPngBtn.addEventListener("click", function () {
      var sizePx = parseInt(el.exportSizeSelect.value, 10) || 2048;
      buildCompositeCanvas(sizePx).then(function (canvas) {
        canvas.toBlob(function (blob) {
          if (!blob) return;
          triggerDownload(blob, getExportBasename() + "-" + sizePx + "px.png");
          showToast("Downloaded " + sizePx + "px PNG");
        }, "image/png");
      });
    });
  }

  if (el.downloadSvgBtn) {
    el.downloadSvgBtn.addEventListener("click", function () {
      buildFramedSvgString().then(function (svgStr) {
        var blob = new Blob([svgStr], { type: "image/svg+xml;charset=utf-8" });
        triggerDownload(blob, getExportBasename() + ".svg");
        showToast("Downloaded Vector SVG");
      });
    });
  }

  if (el.downloadPdfBtn) {
    el.downloadPdfBtn.addEventListener("click", function () {
      if (typeof window.jspdf === "undefined" || !window.jspdf.jsPDF) {
        showToast("PDF library failed to load. Please use PNG or SVG.");
        return;
      }
      buildCompositeCanvas(2048).then(function (canvas) {
        var imgData = canvas.toDataURL("image/png");
        var jsPDF = window.jspdf.jsPDF;
        var doc = new jsPDF({ orientation: "portrait", unit: "mm", format: "a4" });
        var pageW = doc.internal.pageSize.getWidth();
        var cardW = 140;
        var cardH = (canvas.height / canvas.width) * cardW;
        var x = (pageW - cardW) / 2;
        var y = 34;

        doc.setFont("helvetica", "bold");
        doc.setFontSize(18);
        doc.setTextColor(15, 23, 42);
        doc.text("Scan QR Code", pageW / 2, 22, { align: "center" });

        doc.addImage(imgData, "PNG", x, y, cardW, cardH);

        var encodedText = getActiveQrData();
        doc.setFont("helvetica", "normal");
        doc.setFontSize(10);
        doc.setTextColor(100, 116, 139);
        doc.text(
          encodedText.length > 85 ? encodedText.slice(0, 82) + "..." : encodedText,
          pageW / 2,
          y + cardH + 12,
          { align: "center" }
        );

        doc.save(getExportBasename() + "-print.pdf");
        showToast("Downloaded Print-Ready PDF");
      });
    });
  }

  if (el.copyQrImgBtn) {
    el.copyQrImgBtn.addEventListener("click", function () {
      if (!navigator.clipboard || typeof ClipboardItem === "undefined") {
        showToast("Clipboard image copy not supported in this browser; download PNG instead.");
        return;
      }
      buildCompositeCanvas(1024).then(function (canvas) {
        canvas.toBlob(function (blob) {
          if (!blob) return;
          navigator.clipboard
            .write([new ClipboardItem({ "image/png": blob })])
            .then(function () {
              showToast("High-res QR image copied to clipboard");
            })
            .catch(function () {
              showToast("Clipboard permission denied; use Download PNG.");
            });
        }, "image/png");
      });
    });
  }

  // Initial render (supports query-param handoff from UTM Builder)
  var initParams = new URLSearchParams(window.location.search);
  var handoffUrl = initParams.get("url");
  var handoffShort = initParams.get("short_url");
  var handoffCta = initParams.get("cta");

  if (handoffUrl) {
    if (el.websiteUrlInput) el.websiteUrlInput.value = handoffUrl;
    if (handoffShort) {
      state.shortCache[handoffUrl + "|"] = handoffShort;
      updateShortResultUi(handoffShort);
    }
    if (handoffCta && el.frameLabelInput) {
      state.ctaEditedManually = true;
      state.frameLabel = handoffCta;
      el.frameLabelInput.value = handoffCta;
    }
    setCategory("website");
    if (!handoffShort) {
      requestShortUrl(false);
    }
  } else {
    setCategory("gmb");
  }
});
