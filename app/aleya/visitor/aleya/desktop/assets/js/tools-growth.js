/**
 * ALEYA — Tools Hub Switcher, UTM Campaign Builder & Printable Review Card Studio
 */

document.addEventListener("DOMContentLoaded", function () {
  "use strict";

  var SHORTEN_ENDPOINT = "/api/v3/shortener/shorten/";
  var SHORT_DOMAIN = "oxt.best";
  var ALEYA_CREDIT_TEXT = "Powered by Aleya · aleya.in";

  /* =========================================================
     Shared Helpers
     ========================================================= */
  function showToast(elToast, msg) {
    if (!elToast) return;
    elToast.textContent = msg;
    elToast.classList.add("visible");
    clearTimeout(elToast._timer);
    elToast._timer = setTimeout(function () {
      elToast.classList.remove("visible");
    }, 2800);
  }

  function copyToClipboard(text, toastEl, msg) {
    if (!text) return;
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(text).then(function () {
        showToast(toastEl, msg);
      });
    } else {
      var tmp = document.createElement("input");
      tmp.value = text;
      document.body.appendChild(tmp);
      tmp.select();
      document.execCommand("copy");
      document.body.removeChild(tmp);
      showToast(toastEl, msg);
    }
  }

  function shortenUrlRequest(longUrl, alias) {
    return fetch(SHORTEN_ENDPOINT, {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        Accept: "application/json",
      },
      body: JSON.stringify({
        url: longUrl,
        long_url: longUrl,
        alias: alias || "",
        short_domain: SHORT_DOMAIN,
      }),
    }).then(function (res) {
      return res.json().then(function (data) {
        return { ok: res.ok, data: data };
      });
    });
  }

  /* =========================================================
     2. UTM Campaign Builder
     ========================================================= */
  var UTM_PRESETS = {
    meta: { source: "facebook", medium: "paid_social", campaign: "meta_lead_gen" },
    google: { source: "google", medium: "cpc", campaign: "search_brand" },
    whatsapp: { source: "whatsapp", medium: "messaging", campaign: "wa_broadcast" },
    email: { source: "newsletter", medium: "email", campaign: "monthly_digest" },
    instagram: { source: "instagram", medium: "bio_link", campaign: "profile_traffic" },
  };

  var utm = {
    presetBtns: document.querySelectorAll("[data-utm-preset]"),
    baseUrl: document.getElementById("utmBaseUrlInput"),
    source: document.getElementById("utmSourceInput"),
    medium: document.getElementById("utmMediumInput"),
    campaign: document.getElementById("utmCampaignInput"),
    content: document.getElementById("utmContentInput"),
    term: document.getElementById("utmTermInput"),
    alias: document.getElementById("utmAliasInput"),
    shortenBtn: document.getElementById("utmShortenBtn"),
    shortResultBar: document.getElementById("utmShortResultBar"),
    shortUrlText: document.getElementById("utmShortUrlText"),
    copyShortBtn: document.getElementById("utmCopyShortBtn"),
    openShortBtn: document.getElementById("utmOpenShortBtn"),
    shortErrorBanner: document.getElementById("utmShortErrorBanner"),
    fullUrlPreview: document.getElementById("utmFullUrlPreview"),
    tagsBreakdown: document.getElementById("utmTagsBreakdown"),
    copyFullBtn: document.getElementById("utmCopyFullBtn"),
    sendToQrBtn: document.getElementById("utmSendToQrBtn"),
    resetBtn: document.getElementById("utmResetBtn"),
    toast: document.getElementById("utmToast"),
    shortUrl: "",
  };

  function buildUtmUrl() {
    var rawBase = ((utm.baseUrl && utm.baseUrl.value) || "").trim();
    if (!rawBase) return "";
    if (!/^https?:\/\//i.test(rawBase)) {
      rawBase = "https://" + rawBase;
    }

    try {
      var parsed = new URL(rawBase);
      var pairs = [
        ["utm_source", utm.source ? utm.source.value.trim() : ""],
        ["utm_medium", utm.medium ? utm.medium.value.trim() : ""],
        ["utm_campaign", utm.campaign ? utm.campaign.value.trim() : ""],
        ["utm_content", utm.content ? utm.content.value.trim() : ""],
        ["utm_term", utm.term ? utm.term.value.trim() : ""],
      ];
      pairs.forEach(function (pair) {
        if (pair[1]) {
          parsed.searchParams.set(pair[0], pair[1]);
        }
      });
      return parsed.toString();
    } catch (e) {
      return rawBase;
    }
  }

  function renderUtmPreview() {
    if (!utm.fullUrlPreview) return;
    var fullUrl = buildUtmUrl();
    utm.fullUrlPreview.textContent = fullUrl || "Enter a valid website URL above to generate your tracking link.";

    if (utm.tagsBreakdown) {
      utm.tagsBreakdown.innerHTML = "";
      var fields = [
        { label: "Source", val: utm.source ? utm.source.value.trim() : "" },
        { label: "Medium", val: utm.medium ? utm.medium.value.trim() : "" },
        { label: "Campaign", val: utm.campaign ? utm.campaign.value.trim() : "" },
        { label: "Content", val: utm.content ? utm.content.value.trim() : "" },
        { label: "Term", val: utm.term ? utm.term.value.trim() : "" },
      ];
      fields.forEach(function (f) {
        if (!f.val) return;
        var pill = document.createElement("span");
        pill.className = "utm-tag-pill";
        var strong = document.createElement("strong");
        strong.textContent = f.label + ":";
        pill.appendChild(strong);
        pill.appendChild(document.createTextNode(" " + f.val));
        utm.tagsBreakdown.appendChild(pill);
      });
    }

    utm.shortUrl = "";
    if (utm.shortResultBar) utm.shortResultBar.classList.remove("visible");
    if (utm.shortErrorBanner) {
      utm.shortErrorBanner.textContent = "";
      utm.shortErrorBanner.classList.remove("visible");
    }
  }

  utm.presetBtns.forEach(function (btn) {
    btn.addEventListener("click", function () {
      var preset = UTM_PRESETS[btn.dataset.utmPreset];
      if (!preset) return;
      utm.presetBtns.forEach(function (b) {
        b.classList.toggle("active", b === btn);
      });
      if (utm.source) utm.source.value = preset.source;
      if (utm.medium) utm.medium.value = preset.medium;
      if (utm.campaign && !utm.campaign.value.trim()) utm.campaign.value = preset.campaign;
      renderUtmPreview();
    });
  });

  [utm.baseUrl, utm.source, utm.medium, utm.campaign, utm.content, utm.term].forEach(function (input) {
    if (input) input.addEventListener("input", renderUtmPreview);
  });

  if (utm.shortenBtn) {
    utm.shortenBtn.addEventListener("click", function () {
      var fullUrl = buildUtmUrl();
      if (!fullUrl) return;
      var alias = utm.alias ? utm.alias.value.trim() : "";

      if (utm.shortErrorBanner) {
        utm.shortErrorBanner.textContent = "";
        utm.shortErrorBanner.classList.remove("visible");
      }

      utm.shortenBtn.disabled = true;
      utm.shortenBtn.querySelector("span").textContent = "Shortening…";

      shortenUrlRequest(fullUrl, alias)
        .then(function (resp) {
          if (resp.ok && resp.data && resp.data.status === "success" && resp.data.short_url) {
            utm.shortUrl = resp.data.short_url;
            if (utm.shortUrlText) utm.shortUrlText.textContent = utm.shortUrl;
            if (utm.openShortBtn) utm.openShortBtn.setAttribute("href", utm.shortUrl);
            if (utm.shortResultBar) utm.shortResultBar.classList.add("visible");
            showToast(utm.toast, "Short link ready: " + utm.shortUrl);
          } else {
            var errMsg = (resp.data && resp.data.msg) || "Could not shorten this UTM URL.";
            if (utm.shortErrorBanner) {
              utm.shortErrorBanner.textContent = errMsg;
              utm.shortErrorBanner.classList.add("visible");
            }
          }
        })
        .catch(function () {
          if (utm.shortErrorBanner) {
            utm.shortErrorBanner.textContent = "Network error while shortening URL.";
            utm.shortErrorBanner.classList.add("visible");
          }
        })
        .finally(function () {
          utm.shortenBtn.disabled = false;
          utm.shortenBtn.querySelector("span").textContent = "Shorten UTM Link";
        });
    });
  }

  if (utm.copyFullBtn) {
    utm.copyFullBtn.addEventListener("click", function () {
      var url = buildUtmUrl();
      if (url) copyToClipboard(url, utm.toast, "Full UTM tracking URL copied!");
    });
  }

  if (utm.copyShortBtn) {
    utm.copyShortBtn.addEventListener("click", function () {
      if (utm.shortUrl) copyToClipboard(utm.shortUrl, utm.toast, "Short UTM link copied!");
    });
  }

  if (utm.resetBtn) {
    utm.resetBtn.addEventListener("click", function () {
      if (utm.source) utm.source.value = "";
      if (utm.medium) utm.medium.value = "";
      if (utm.campaign) utm.campaign.value = "";
      if (utm.content) utm.content.value = "";
      if (utm.term) utm.term.value = "";
      if (utm.alias) utm.alias.value = "";
      utm.presetBtns.forEach(function (b) {
        b.classList.remove("active");
      });
      renderUtmPreview();
    });
  }

  if (utm.sendToQrBtn) {
    utm.sendToQrBtn.addEventListener("click", function (e) {
      var fullUrl = buildUtmUrl();
      if (!fullUrl) return;
      e.preventDefault();
      var params = new URLSearchParams();
      params.set("url", fullUrl);
      params.set("cta", "Scan Campaign Link");
      if (utm.shortUrl) {
        params.set("short_url", utm.shortUrl);
      }
      window.location.href = "/tools/qr-code-generator/?" + params.toString();
    });
  }

  if (utm.fullUrlPreview) {
    renderUtmPreview();
  }

  /* =========================================================
     3. Printable Google Review Card Studio
     ========================================================= */
  var RC_THEMES = {
    teal: { bandStart: "#00647a", bandEnd: "#0388a6", qrColor: "#00647a" },
    google: { bandStart: "#1a73e8", bandEnd: "#0d47a1", qrColor: "#1a73e8" },
    dark: { bandStart: "#0f172a", bandEnd: "#1e293b", qrColor: "#0f172a" },
    crimson: { bandStart: "#ba3034", bandEnd: "#8f1d21", qrColor: "#ba3034" },
  };

  var rc = {
    businessInput: document.getElementById("rcBusinessNameInput"),
    headlineInput: document.getElementById("rcHeadlineInput"),
    subtitleInput: document.getElementById("rcSubtitleInput"),
    linkModeBtns: document.querySelectorAll("[data-rc-link-mode]"),
    linkPanes: document.querySelectorAll("[data-rc-pane]"),
    urlInput: document.getElementById("rcUrlInput"),
    placeIdInput: document.getElementById("rcPlaceIdInput"),
    shortenBtn: document.getElementById("rcShortenBtn"),
    shortResultBar: document.getElementById("rcShortResultBar"),
    shortUrlText: document.getElementById("rcShortUrlText"),
    copyShortBtn: document.getElementById("rcCopyShortBtn"),
    shortErrorBanner: document.getElementById("rcShortErrorBanner"),
    logoInput: document.getElementById("rcLogoInput"),
    logoDropzone: document.getElementById("rcLogoDropzone"),
    logoThumbImg: document.getElementById("rcLogoThumbImg"),
    logoFileName: document.getElementById("rcLogoFileName"),
    clearLogoBtn: document.getElementById("rcClearLogoBtn"),
    themeBtns: document.querySelectorAll("[data-rc-theme]"),
    pdfFormatSelect: document.getElementById("rcPdfFormatSelect"),
    cardPreview: document.getElementById("rcCardPreview"),
    previewLogo: document.getElementById("rcPreviewLogo"),
    previewBusiness: document.getElementById("rcPreviewBusiness"),
    previewHeadline: document.getElementById("rcPreviewHeadline"),
    previewSubtitle: document.getElementById("rcPreviewSubtitle"),
    qrMount: document.getElementById("rcQrMount"),
    downloadPngBtn: document.getElementById("rcDownloadPngBtn"),
    downloadPdfBtn: document.getElementById("rcDownloadPdfBtn"),
    toast: document.getElementById("rcToast"),
    linkMode: "url",
    theme: "teal",
    logoDataUrl: "",
    shortCache: {},
    qrInstance: null,
    shortenTimer: null,
  };

  function getReviewRawUrl() {
    if (rc.linkMode === "placeid") {
      var pid = (rc.placeIdInput && rc.placeIdInput.value.trim()) || "";
      return pid ? "https://search.google.com/local/writereview?placeid=" + encodeURIComponent(pid) : "";
    }
    var url = (rc.urlInput && rc.urlInput.value.trim()) || "";
    if (!url) return "";
    if (!/^https?:\/\//i.test(url)) url = "https://" + url;
    return url;
  }

  function getReviewQrPayload() {
    var raw = getReviewRawUrl();
    if (raw && rc.shortCache[raw]) {
      return rc.shortCache[raw];
    }
    return raw || "https://aleya.in";
  }

  function buildReviewQrOptions(sizePx) {
    var themeCfg = RC_THEMES[rc.theme] || RC_THEMES.teal;
    var opts = {
      width: sizePx,
      height: sizePx,
      type: "svg",
      data: getReviewQrPayload(),
      margin: 6,
      qrOptions: { errorCorrectionLevel: "H" },
      dotsOptions: { type: "rounded", color: themeCfg.qrColor },
      cornersSquareOptions: { type: "extra-rounded", color: themeCfg.qrColor },
      cornersDotOptions: { type: "square", color: themeCfg.qrColor },
      backgroundOptions: { color: "#ffffff" },
    };
    if (rc.logoDataUrl) {
      opts.image = rc.logoDataUrl;
      opts.imageOptions = {
        crossOrigin: "anonymous",
        hideBackgroundDots: true,
        imageSize: 0.26,
        margin: 5,
      };
    }
    return opts;
  }

  function renderReviewQr() {
    if (rc.previewBusiness && rc.businessInput) {
      rc.previewBusiness.textContent = rc.businessInput.value.trim() || "Your Business Name";
    }
    if (rc.previewHeadline && rc.headlineInput) {
      rc.previewHeadline.textContent = rc.headlineInput.value.trim() || "Enjoyed our service?";
    }
    if (rc.previewSubtitle && rc.subtitleInput) {
      rc.previewSubtitle.textContent =
        rc.subtitleInput.value.trim() || "Scan the QR code below to leave a 5-star review!";
    }
    if (rc.cardPreview) {
      rc.cardPreview.className = "rc-card-preview theme-" + rc.theme;
    }

    if (!rc.qrMount || typeof QRCodeStyling === "undefined") return;
    var opts = buildReviewQrOptions(176);
    if (!rc.qrInstance) {
      rc.qrInstance = new QRCodeStyling(opts);
      rc.qrMount.innerHTML = "";
      rc.qrInstance.append(rc.qrMount);
    } else {
      rc.qrInstance.update(opts);
    }
  }

  function shortenReviewUrl(showMsg) {
    clearTimeout(rc.shortenTimer);
    var raw = getReviewRawUrl();
    if (!raw) return Promise.resolve("");
    if (rc.shortCache[raw]) {
      if (rc.shortUrlText) rc.shortUrlText.textContent = rc.shortCache[raw];
      if (rc.shortResultBar) rc.shortResultBar.classList.add("visible");
      renderReviewQr();
      return Promise.resolve(rc.shortCache[raw]);
    }

    if (rc.shortErrorBanner) {
      rc.shortErrorBanner.textContent = "";
      rc.shortErrorBanner.classList.remove("visible");
    }

    return shortenUrlRequest(raw, "")
      .then(function (resp) {
        if (resp.ok && resp.data && resp.data.status === "success" && resp.data.short_url) {
          rc.shortCache[raw] = resp.data.short_url;
          if (rc.shortUrlText) rc.shortUrlText.textContent = resp.data.short_url;
          if (rc.shortResultBar) rc.shortResultBar.classList.add("visible");
          renderReviewQr();
          if (showMsg) showToast(rc.toast, "Review link updated");
          return resp.data.short_url;
        }
        if (rc.shortErrorBanner) {
          rc.shortErrorBanner.textContent = (resp.data && resp.data.msg) || "Could not shorten review URL.";
          rc.shortErrorBanner.classList.add("visible");
        }
        return "";
      })
      .catch(function () {
        return "";
      });
  }

  rc.linkModeBtns.forEach(function (btn) {
    btn.addEventListener("click", function () {
      rc.linkMode = btn.dataset.rcLinkMode;
      rc.linkModeBtns.forEach(function (b) {
        b.classList.toggle("active", b === btn);
      });
      rc.linkPanes.forEach(function (p) {
        p.classList.toggle("active", p.dataset.rcPane === rc.linkMode);
      });
      renderReviewQr();
      rc.shortenTimer = setTimeout(function () {
        shortenReviewUrl(false);
      }, 650);
    });
  });

  rc.themeBtns.forEach(function (btn) {
    btn.addEventListener("click", function () {
      rc.theme = btn.dataset.rcTheme;
      rc.themeBtns.forEach(function (b) {
        b.classList.toggle("active", b === btn);
      });
      renderReviewQr();
    });
  });

  [rc.businessInput, rc.headlineInput, rc.subtitleInput].forEach(function (inp) {
    if (inp) inp.addEventListener("input", renderReviewQr);
  });

  [rc.urlInput, rc.placeIdInput].forEach(function (inp) {
    if (!inp) return;
    inp.addEventListener("input", function () {
      renderReviewQr();
      clearTimeout(rc.shortenTimer);
      rc.shortenTimer = setTimeout(function () {
        shortenReviewUrl(false);
      }, 750);
    });
  });

  if (rc.shortenBtn) {
    rc.shortenBtn.addEventListener("click", function () {
      shortenReviewUrl(true);
    });
  }

  if (rc.copyShortBtn) {
    rc.copyShortBtn.addEventListener("click", function () {
      var raw = getReviewRawUrl();
      var link = (raw && rc.shortCache[raw]) || raw;
      if (link) copyToClipboard(link, rc.toast, "Review short link copied!");
    });
  }

  function setRcLogo(dataUrl, name) {
    rc.logoDataUrl = dataUrl || "";
    if (rc.logoDataUrl) {
      if (rc.logoDropzone) rc.logoDropzone.classList.add("has-logo");
      if (rc.logoThumbImg) rc.logoThumbImg.src = rc.logoDataUrl;
      if (rc.logoFileName) rc.logoFileName.textContent = name || "logo.png";
      if (rc.clearLogoBtn) rc.clearLogoBtn.classList.add("visible");
      if (rc.previewLogo) {
        rc.previewLogo.src = rc.logoDataUrl;
        rc.previewLogo.classList.remove("hidden");
      }
    } else {
      if (rc.logoDropzone) rc.logoDropzone.classList.remove("has-logo");
      if (rc.logoThumbImg) rc.logoThumbImg.src = "";
      if (rc.clearLogoBtn) rc.clearLogoBtn.classList.remove("visible");
      if (rc.logoInput) rc.logoInput.value = "";
      if (rc.previewLogo) {
        rc.previewLogo.src = "";
        rc.previewLogo.classList.add("hidden");
      }
    }
    renderReviewQr();
  }

  if (rc.logoInput) {
    rc.logoInput.addEventListener("change", function () {
      var file = rc.logoInput.files && rc.logoInput.files[0];
      if (!file) return;
      if (!/^image\/(png|jpeg|jpg|webp|svg\+xml)$/i.test(file.type)) {
        showToast(rc.toast, "Please upload PNG, SVG, JPG, or WebP.");
        return;
      }
      var reader = new FileReader();
      reader.onload = function (ev) {
        setRcLogo(ev.target.result, file.name);
      };
      reader.readAsDataURL(file);
    });
  }

  if (rc.clearLogoBtn) {
    rc.clearLogoBtn.addEventListener("click", function () {
      setRcLogo("", "");
    });
  }

  function loadImg(src) {
    return new Promise(function (resolve, reject) {
      var img = new Image();
      img.onload = function () {
        resolve(img);
      };
      img.onerror = reject;
      img.src = src;
    });
  }

  function roundedRectPath(ctx, x, y, w, h, r) {
    var rad = Math.min(r, w / 2, h / 2);
    ctx.beginPath();
    ctx.moveTo(x + rad, y);
    ctx.arcTo(x + w, y, x + w, y + h, rad);
    ctx.arcTo(x + w, y + h, x, y + h, rad);
    ctx.arcTo(x, y + h, x, y, rad);
    ctx.arcTo(x, y, x + w, y, rad);
    ctx.closePath();
  }

  function wrapCenterText(ctx, text, x, y, maxW, lineH) {
    var words = String(text || "").split(/\s+/);
    var line = "";
    var currY = y;
    for (var i = 0; i < words.length; i++) {
      var testLine = line ? line + " " + words[i] : words[i];
      if (ctx.measureText(testLine).width > maxW && line) {
        ctx.fillText(line, x, currY);
        line = words[i];
        currY += lineH;
      } else {
        line = testLine;
      }
    }
    if (line) {
      ctx.fillText(line, x, currY);
    }
    return currY;
  }

  function drawStar(ctx, cx, cy, outerR, innerR) {
    ctx.beginPath();
    for (var i = 0; i < 10; i++) {
      var r = i % 2 === 0 ? outerR : innerR;
      var angle = (Math.PI / 5) * i - Math.PI / 2;
      var sx = cx + Math.cos(angle) * r;
      var sy = cy + Math.sin(angle) * r;
      if (i === 0) ctx.moveTo(sx, sy);
      else ctx.lineTo(sx, sy);
    }
    ctx.closePath();
    ctx.fill();
  }

  function buildReviewCardCanvas() {
    var ensureShort = getReviewRawUrl() && !rc.shortCache[getReviewRawUrl()]
      ? shortenReviewUrl(false)
      : Promise.resolve();

    return ensureShort.then(function () {
      var W = 1600;
      var H = 2260;
      var canvas = document.createElement("canvas");
      canvas.width = W;
      canvas.height = H;
      var ctx = canvas.getContext("2d");
      var themeCfg = RC_THEMES[rc.theme] || RC_THEMES.teal;

      // White card base
      ctx.fillStyle = "#ffffff";
      roundedRectPath(ctx, 0, 0, W, H, 84);
      ctx.fill();

      // Header band
      var hasLogo = Boolean(rc.logoDataUrl);
      var bandH = hasLogo ? 620 : 470;
      ctx.save();
      roundedRectPath(ctx, 0, 0, W, H, 84);
      ctx.clip();
      var grad = ctx.createLinearGradient(0, 0, W, bandH);
      grad.addColorStop(0, themeCfg.bandStart);
      grad.addColorStop(1, themeCfg.bandEnd);
      ctx.fillStyle = grad;
      ctx.fillRect(0, 0, W, bandH);
      ctx.restore();

      var logoPromise = hasLogo ? loadImg(rc.logoDataUrl).catch(function () { return null; }) : Promise.resolve(null);
      var qrOpts = buildReviewQrOptions(860);
      qrOpts.type = "canvas";
      var exportQr = new QRCodeStyling(qrOpts);

      return Promise.all([logoPromise, exportQr.getRawData("png")]).then(function (results) {
        var logoImg = results[0];
        var qrBlobUrl = URL.createObjectURL(results[1]);

        return loadImg(qrBlobUrl).then(function (qrImg) {
          URL.revokeObjectURL(qrBlobUrl);

          var cursorY = 95;
          if (logoImg) {
            var boxSize = 180;
            ctx.fillStyle = "#ffffff";
            roundedRectPath(ctx, (W - boxSize) / 2, cursorY, boxSize, boxSize, 36);
            ctx.fill();
            ctx.drawImage(logoImg, (W - boxSize) / 2 + 20, cursorY + 20, boxSize - 40, boxSize - 40);
            cursorY += boxSize + 44;
          } else {
            cursorY += 35;
          }

          // Business Name
          ctx.fillStyle = "#ffffff";
          ctx.font = "700 72px Inter, Arial, sans-serif";
          ctx.textAlign = "center";
          ctx.textBaseline = "middle";
          ctx.fillText((rc.businessInput && rc.businessInput.value.trim()) || "Your Business Name", W / 2, cursorY);
          cursorY += 96;

          // 5 Gold Stars
          ctx.fillStyle = "#fbbf24";
          var starGap = 76;
          var startX = W / 2 - starGap * 2;
          for (var s = 0; s < 5; s++) {
            drawStar(ctx, startX + s * starGap, cursorY, 28, 12);
          }

          // Body Headline & Subtitle
          var bodyY = bandH + 115;
          ctx.fillStyle = "#0f172a";
          ctx.font = "700 66px Inter, Arial, sans-serif";
          ctx.fillText((rc.headlineInput && rc.headlineInput.value.trim()) || "Enjoyed our service?", W / 2, bodyY);

          bodyY += 90;
          ctx.fillStyle = "#475569";
          ctx.font = "500 40px Inter, Arial, sans-serif";
          var endTextY = wrapCenterText(
            ctx,
            (rc.subtitleInput && rc.subtitleInput.value.trim()) || "Scan the QR code below to leave a 5-star review!",
            W / 2,
            bodyY,
            W - 260,
            56
          );

          // QR Frame Box
          var qrFrameSize = 940;
          var qrBoxX = (W - qrFrameSize) / 2;
          var qrBoxY = Math.max(endTextY + 65, bandH + 290);
          ctx.fillStyle = "#ffffff";
          roundedRectPath(ctx, qrBoxX, qrBoxY, qrFrameSize, qrFrameSize, 48);
          ctx.fill();
          ctx.strokeStyle = "#e2e8f0";
          ctx.lineWidth = 4;
          ctx.stroke();

          ctx.drawImage(qrImg, qrBoxX + 40, qrBoxY + 40, 860, 860);

          // "Review us on Google" pill
          var pillY = qrBoxY + qrFrameSize + 74;
          var pillW = 540;
          var pillH = 92;
          ctx.fillStyle = "#f1f5f9";
          roundedRectPath(ctx, (W - pillW) / 2, pillY, pillW, pillH, 46);
          ctx.fill();
          ctx.fillStyle = "#0f172a";
          ctx.font = "700 38px Inter, Arial, sans-serif";
          ctx.fillText("★  Review us on Google", W / 2, pillY + pillH / 2 + 2);

          // Footer Aleya Credit
          ctx.fillStyle = "#f8fafc";
          ctx.fillRect(0, H - 140, W, 140);
          ctx.strokeStyle = "#e2e8f0";
          ctx.lineWidth = 2;
          ctx.beginPath();
          ctx.moveTo(0, H - 140);
          ctx.lineTo(W, H - 140);
          ctx.stroke();

          ctx.fillStyle = "#475569";
          ctx.font = "600 34px Inter, Arial, sans-serif";
          ctx.fillText(ALEYA_CREDIT_TEXT, W / 2, H - 68);

          return canvas;
        });
      });
    });
  }

  if (rc.downloadPngBtn) {
    rc.downloadPngBtn.addEventListener("click", function () {
      buildReviewCardCanvas().then(function (canvas) {
        canvas.toBlob(function (blob) {
          if (!blob) return;
          var url = URL.createObjectURL(blob);
          var a = document.createElement("a");
          a.href = url;
          a.download = "aleya-google-review-card.png";
          document.body.appendChild(a);
          a.click();
          document.body.removeChild(a);
          setTimeout(function () {
            URL.revokeObjectURL(url);
          }, 1000);
          showToast(rc.toast, "Downloaded High-Res Review Card PNG");
        }, "image/png");
      });
    });
  }

  if (rc.downloadPdfBtn) {
    rc.downloadPdfBtn.addEventListener("click", function () {
      if (typeof window.jspdf === "undefined" || !window.jspdf.jsPDF) {
        showToast(rc.toast, "PDF library unavailable; use PNG download.");
        return;
      }
      var format = (rc.pdfFormatSelect && rc.pdfFormatSelect.value) || "a5";
      buildReviewCardCanvas().then(function (canvas) {
        var imgData = canvas.toDataURL("image/png");
        var jsPDF = window.jspdf.jsPDF;
        var doc = new jsPDF({ orientation: "portrait", unit: "mm", format: format });
        var pageW = doc.internal.pageSize.getWidth();
        var pageH = doc.internal.pageSize.getHeight();
        var margin = format === "a5" ? 8 : 14;
        var drawW = pageW - margin * 2;
        var drawH = (canvas.height / canvas.width) * drawW;
        if (drawH > pageH - margin * 2) {
          drawH = pageH - margin * 2;
          drawW = (canvas.width / canvas.height) * drawH;
        }
        var x = (pageW - drawW) / 2;
        var y = (pageH - drawH) / 2;
        doc.addImage(imgData, "PNG", x, y, drawW, drawH);
        doc.save("aleya-google-review-card-" + format + ".pdf");
        showToast(rc.toast, "Downloaded Print-Ready " + format.toUpperCase() + " PDF");
      });
    });
  }

  // Initial Review Card QR render + shorten only when Review Card workspace is active
  if (rc.qrMount) {
    renderReviewQr();
    shortenReviewUrl(false);
  }
});
