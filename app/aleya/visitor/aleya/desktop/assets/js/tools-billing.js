/**
 * ALEYA — Payments, Pricing & Billing Tools Suite
 * Powers:
 * 1. UPI Payment QR Generator
 * 2. GST & Profit Margin Calculator
 * 3. Free Invoice & Quotation PDF Generator
 */

document.addEventListener("DOMContentLoaded", function () {
  "use strict";

  var ALEYA_CREDIT_TEXT = "Powered by Aleya · aleya.in";

  var CARD_THEMES = {
    teal: { bandStart: "#00647a", bandEnd: "#0388a6", qrColor: "#00647a" },
    google: { bandStart: "#1a73e8", bandEnd: "#0d47a1", qrColor: "#1a73e8" },
    dark: { bandStart: "#0f172a", bandEnd: "#1e293b", qrColor: "#0f172a" },
    crimson: { bandStart: "#ba3034", bandEnd: "#8f1d21", qrColor: "#ba3034" },
  };

  var CURRENCY_MAP = {
    INR: { symbol: "₹", pdfCode: "Rs. ", locale: "en-IN" },
    USD: { symbol: "$", pdfCode: "$", locale: "en-US" },
    EUR: { symbol: "€", pdfCode: "EUR ", locale: "en-US" },
    GBP: { symbol: "£", pdfCode: "GBP ", locale: "en-US" },
    AED: { symbol: "AED ", pdfCode: "AED ", locale: "en-US" },
  };

  function showToast(elToast, msg) {
    if (!elToast) return;
    elToast.textContent = msg;
    elToast.classList.add("visible");
    clearTimeout(elToast._timer);
    elToast._timer = setTimeout(function () {
      elToast.classList.remove("visible");
    }, 2800);
  }

  function copyText(text, toastEl, msg) {
    if (!text) return;
    function fallback() {
      var ta = document.createElement("textarea");
      ta.value = text;
      document.body.appendChild(ta);
      ta.select();
      document.execCommand("copy");
      document.body.removeChild(ta);
      showToast(toastEl, msg);
    }
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(text).then(function () {
        showToast(toastEl, msg);
      }).catch(fallback);
    } else {
      fallback();
    }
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

  function roundedRect(ctx, x, y, w, h, r) {
    var rad = Math.min(r, w / 2, h / 2);
    ctx.beginPath();
    ctx.moveTo(x + rad, y);
    ctx.arcTo(x + w, y, x + w, y + h, rad);
    ctx.arcTo(x + w, y + h, x, y + h, rad);
    ctx.arcTo(x, y + h, x, y, rad);
    ctx.arcTo(x, y, x + w, y, rad);
    ctx.closePath();
  }

  function fmtCurrency(amount, code, forPdf) {
    var cfg = CURRENCY_MAP[code] || CURRENCY_MAP.INR;
    var prefix = forPdf ? cfg.pdfCode : cfg.symbol;
    var absStr = Math.abs(amount).toLocaleString(cfg.locale, {
      minimumFractionDigits: 2,
      maximumFractionDigits: 2,
    });
    return (amount < 0 ? "-" : "") + prefix + absStr;
  }

  function fmtInrWhole(amount) {
    var absStr = Math.abs(amount).toLocaleString("en-IN", {
      minimumFractionDigits: 0,
      maximumFractionDigits: 2,
    });
    return (amount < 0 ? "-" : "") + "₹" + absStr;
  }

  /* =========================================================
     1. UPI Payment QR Generator
     ========================================================= */
  var upiQrMount = document.getElementById("upiQrMount");
  if (upiQrMount) {
    var upi = {
      business: document.getElementById("upiBusinessInput"),
      vpa: document.getElementById("upiIdInput"),
      amount: document.getElementById("upiAmountInput"),
      note: document.getElementById("upiNoteInput"),
      logoInput: document.getElementById("upiLogoInput"),
      logoDropzone: document.getElementById("upiLogoDropzone"),
      logoThumb: document.getElementById("upiLogoThumbImg"),
      logoFileName: document.getElementById("upiLogoFileName"),
      clearLogoBtn: document.getElementById("upiClearLogoBtn"),
      themeBtns: document.querySelectorAll("[data-upi-theme]"),
      pdfFormat: document.getElementById("upiPdfFormatSelect"),
      cardPreview: document.getElementById("upiCardPreview"),
      previewLogo: document.getElementById("upiPreviewLogo"),
      previewBusiness: document.getElementById("upiPreviewBusiness"),
      previewVpa: document.getElementById("upiPreviewVpa"),
      previewPrompt: document.getElementById("upiPreviewPrompt"),
      amountBadge: document.getElementById("upiAmountBadge"),
      dlPngBtn: document.getElementById("upiDownloadPngBtn"),
      dlPdfBtn: document.getElementById("upiDownloadPdfBtn"),
      toast: document.getElementById("upiToast"),
      theme: "teal",
      logoDataUrl: "",
      qrInstance: null,
    };

    function buildUpiUri() {
      var pa = ((upi.vpa && upi.vpa.value) || "").trim() || "aleya@okaxis";
      var pn = ((upi.business && upi.business.value) || "").trim() || "Business";
      var amNum = parseFloat((upi.amount && upi.amount.value) || "0");
      var tn = ((upi.note && upi.note.value) || "").trim();

      var parts = [
        "pa=" + encodeURIComponent(pa),
        "pn=" + encodeURIComponent(pn),
        "cu=INR",
      ];
      if (!isNaN(amNum) && amNum > 0) {
        parts.push("am=" + encodeURIComponent(amNum.toFixed(2)));
      }
      if (tn) {
        parts.push("tn=" + encodeURIComponent(tn));
      }
      return "upi://pay?" + parts.join("&");
    }

    function buildUpiQrOptions(sizePx) {
      var themeCfg = CARD_THEMES[upi.theme] || CARD_THEMES.teal;
      var opts = {
        width: sizePx,
        height: sizePx,
        type: "svg",
        data: buildUpiUri(),
        margin: 6,
        qrOptions: { errorCorrectionLevel: "H" },
        dotsOptions: { type: "rounded", color: themeCfg.qrColor },
        cornersSquareOptions: { type: "extra-rounded", color: themeCfg.qrColor },
        cornersDotOptions: { type: "square", color: themeCfg.qrColor },
        backgroundOptions: { color: "#ffffff" },
      };
      if (upi.logoDataUrl) {
        opts.image = upi.logoDataUrl;
        opts.imageOptions = {
          crossOrigin: "anonymous",
          hideBackgroundDots: true,
          imageSize: 0.24,
          margin: 5,
        };
      }
      return opts;
    }

    function renderUpiCard() {
      var biz = ((upi.business && upi.business.value) || "").trim() || "Your Business Name";
      var vpa = ((upi.vpa && upi.vpa.value) || "").trim() || "yourname@upi";
      var amNum = parseFloat((upi.amount && upi.amount.value) || "0");

      if (upi.previewBusiness) upi.previewBusiness.textContent = biz;
      if (upi.previewVpa) upi.previewVpa.textContent = vpa;
      if (upi.amountBadge) {
        upi.amountBadge.textContent = !isNaN(amNum) && amNum > 0 ? fmtInrWhole(amNum) : "Any Amount";
      }
      if (upi.previewPrompt) {
        upi.previewPrompt.textContent =
          !isNaN(amNum) && amNum > 0 ? "Scan to Pay " + fmtInrWhole(amNum) : "Scan & Pay via any UPI App";
      }
      if (upi.cardPreview) {
        upi.cardPreview.className = "rc-card-preview theme-" + upi.theme;
      }

      if (typeof QRCodeStyling === "undefined") return;
      var opts = buildUpiQrOptions(176);
      if (!upi.qrInstance) {
        upi.qrInstance = new QRCodeStyling(opts);
        upiQrMount.innerHTML = "";
        upi.qrInstance.append(upiQrMount);
      } else {
        upi.qrInstance.update(opts);
      }
    }

    function setUpiLogo(dataUrl, name) {
      upi.logoDataUrl = dataUrl || "";
      if (upi.logoDataUrl) {
        if (upi.logoDropzone) upi.logoDropzone.classList.add("has-logo");
        if (upi.logoThumb) upi.logoThumb.src = upi.logoDataUrl;
        if (upi.logoFileName) upi.logoFileName.textContent = name || "logo.png";
        if (upi.clearLogoBtn) upi.clearLogoBtn.classList.add("visible");
        if (upi.previewLogo) {
          upi.previewLogo.src = upi.logoDataUrl;
          upi.previewLogo.classList.remove("hidden");
        }
      } else {
        if (upi.logoDropzone) upi.logoDropzone.classList.remove("has-logo");
        if (upi.logoThumb) upi.logoThumb.src = "";
        if (upi.clearLogoBtn) upi.clearLogoBtn.classList.remove("visible");
        if (upi.logoInput) upi.logoInput.value = "";
        if (upi.previewLogo) {
          upi.previewLogo.src = "";
          upi.previewLogo.classList.add("hidden");
        }
      }
      renderUpiCard();
    }

    if (upi.logoInput) {
      upi.logoInput.addEventListener("change", function () {
        var file = upi.logoInput.files && upi.logoInput.files[0];
        if (!file) return;
        if (!/^image\/(png|jpeg|jpg|webp|svg\+xml)$/i.test(file.type)) {
          showToast(upi.toast, "Please upload PNG, SVG, JPG, or WebP.");
          return;
        }
        var reader = new FileReader();
        reader.onload = function (ev) {
          setUpiLogo(ev.target.result, file.name);
        };
        reader.readAsDataURL(file);
      });
    }

    if (upi.clearLogoBtn) {
      upi.clearLogoBtn.addEventListener("click", function () {
        setUpiLogo("", "");
      });
    }

    upi.themeBtns.forEach(function (btn) {
      btn.addEventListener("click", function () {
        upi.theme = btn.dataset.upiTheme;
        upi.themeBtns.forEach(function (b) {
          b.classList.toggle("active", b === btn);
        });
        renderUpiCard();
      });
    });

    [upi.business, upi.vpa, upi.amount, upi.note].forEach(function (inp) {
      if (inp) inp.addEventListener("input", renderUpiCard);
    });

    function buildUpiCanvas() {
      var W = 1600;
      var H = 2260;
      var canvas = document.createElement("canvas");
      canvas.width = W;
      canvas.height = H;
      var ctx = canvas.getContext("2d");
      var themeCfg = CARD_THEMES[upi.theme] || CARD_THEMES.teal;

      ctx.fillStyle = "#ffffff";
      roundedRect(ctx, 0, 0, W, H, 84);
      ctx.fill();

      var hasLogo = Boolean(upi.logoDataUrl);
      var bandH = hasLogo ? 620 : 470;
      ctx.save();
      roundedRect(ctx, 0, 0, W, H, 84);
      ctx.clip();
      var grad = ctx.createLinearGradient(0, 0, W, bandH);
      grad.addColorStop(0, themeCfg.bandStart);
      grad.addColorStop(1, themeCfg.bandEnd);
      ctx.fillStyle = grad;
      ctx.fillRect(0, 0, W, bandH);
      ctx.restore();

      var logoPromise = hasLogo ? loadImg(upi.logoDataUrl).catch(function () { return null; }) : Promise.resolve(null);
      var qrOpts = buildUpiQrOptions(860);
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
            roundedRect(ctx, (W - boxSize) / 2, cursorY, boxSize, boxSize, 36);
            ctx.fill();
            ctx.drawImage(logoImg, (W - boxSize) / 2 + 20, cursorY + 20, boxSize - 40, boxSize - 40);
            cursorY += boxSize + 44;
          } else {
            cursorY += 45;
          }

          ctx.fillStyle = "#ffffff";
          ctx.font = "700 70px Inter, Arial, sans-serif";
          ctx.textAlign = "center";
          ctx.textBaseline = "middle";
          ctx.fillText(((upi.business && upi.business.value) || "").trim() || "Your Business", W / 2, cursorY);
          cursorY += 96;

          var vpa = ((upi.vpa && upi.vpa.value) || "").trim() || "yourname@upi";
          ctx.fillStyle = "rgba(255,255,255,0.18)";
          var chipW = Math.min(920, Math.max(460, vpa.length * 30 + 90));
          roundedRect(ctx, (W - chipW) / 2, cursorY - 34, chipW, 68, 34);
          ctx.fill();
          ctx.fillStyle = "#ffffff";
          ctx.font = "600 36px monospace";
          ctx.fillText(vpa, W / 2, cursorY);

          var amNum = parseFloat((upi.amount && upi.amount.value) || "0");
          var promptText = !isNaN(amNum) && amNum > 0 ? "Scan to Pay " + fmtInrWhole(amNum) : "Scan & Pay via any UPI App";
          ctx.fillStyle = "#0f172a";
          ctx.font = "700 62px Inter, Arial, sans-serif";
          ctx.fillText(promptText, W / 2, bandH + 120);

          var qrFrameSize = 940;
          var qrBoxX = (W - qrFrameSize) / 2;
          var qrBoxY = bandH + 215;
          ctx.fillStyle = "#ffffff";
          roundedRect(ctx, qrBoxX, qrBoxY, qrFrameSize, qrFrameSize, 48);
          ctx.fill();
          ctx.strokeStyle = "#e2e8f0";
          ctx.lineWidth = 4;
          ctx.stroke();
          ctx.drawImage(qrImg, qrBoxX + 40, qrBoxY + 40, 860, 860);

          var apps = ["GPay", "PhonePe", "Paytm", "BHIM"];
          var pillY = qrBoxY + qrFrameSize + 74;
          var pillW = 200;
          var gap = 24;
          var startX = (W - (apps.length * pillW + (apps.length - 1) * gap)) / 2;
          ctx.font = "700 34px Inter, Arial, sans-serif";
          apps.forEach(function (appName, idx) {
            var px = startX + idx * (pillW + gap);
            ctx.fillStyle = "#f1f5f9";
            roundedRect(ctx, px, pillY, pillW, 74, 18);
            ctx.fill();
            ctx.fillStyle = "#334155";
            ctx.fillText(appName, px + pillW / 2, pillY + 38);
          });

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
    }

    if (upi.dlPngBtn) {
      upi.dlPngBtn.addEventListener("click", function () {
        buildUpiCanvas().then(function (canvas) {
          canvas.toBlob(function (blob) {
            if (!blob) return;
            var url = URL.createObjectURL(blob);
            var a = document.createElement("a");
            a.href = url;
            a.download = "aleya-upi-payment-qr.png";
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            setTimeout(function () {
              URL.revokeObjectURL(url);
            }, 1000);
            showToast(upi.toast, "Downloaded High-Res UPI Payment Card PNG");
          }, "image/png");
        });
      });
    }

    if (upi.dlPdfBtn) {
      upi.dlPdfBtn.addEventListener("click", function () {
        if (typeof window.jspdf === "undefined" || !window.jspdf.jsPDF) {
          showToast(upi.toast, "PDF library unavailable; use PNG download.");
          return;
        }
        var format = (upi.pdfFormat && upi.pdfFormat.value) || "a5";
        buildUpiCanvas().then(function (canvas) {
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
          doc.addImage(imgData, "PNG", (pageW - drawW) / 2, (pageH - drawH) / 2, drawW, drawH);
          doc.save("aleya-upi-payment-card-" + format + ".pdf");
          showToast(upi.toast, "Downloaded Print-Ready " + format.toUpperCase() + " PDF");
        });
      });
    }

    renderUpiCard();
  }

  /* =========================================================
     2. GST & Profit Margin Calculator
     ========================================================= */
  var gstCostInput = document.getElementById("gstCostInput");
  if (gstCostInput) {
    var gst = {
      dirBtns: document.querySelectorAll("[data-gst-dir]"),
      rateBtns: document.querySelectorAll("[data-gst-rate]"),
      cost: gstCostInput,
      markupGroup: document.getElementById("gstMarkupGroup"),
      markup: document.getElementById("gstMarkupInput"),
      sellingGroup: document.getElementById("gstSellingGroup"),
      selling: document.getElementById("gstSellingInput"),
      discount: document.getElementById("gstDiscountInput"),
      rate: document.getElementById("gstRateInput"),
      mode: document.getElementById("gstModeSelect"),
      supply: document.getElementById("gstSupplySelect"),
      marginBadge: document.getElementById("gstMarginBadge"),
      finalTotal: document.getElementById("gstFinalTotalOut"),
      modeOut: document.getElementById("gstModeOut"),
      netProfit: document.getElementById("gstNetProfitOut"),
      effMarkup: document.getElementById("gstEffMarkupOut"),
      costOut: document.getElementById("gstCostOut"),
      taxableOut: document.getElementById("gstTaxableOut"),
      splitRow1: document.getElementById("gstSplitRow1"),
      splitLabel1: document.getElementById("gstSplitLabel1"),
      splitVal1: document.getElementById("gstSplitVal1"),
      splitRow2: document.getElementById("gstSplitRow2"),
      splitLabel2: document.getElementById("gstSplitLabel2"),
      splitVal2: document.getElementById("gstSplitVal2"),
      totalTaxOut: document.getElementById("gstTotalTaxOut"),
      copyBtn: document.getElementById("gstCopyBreakdownBtn"),
      toast: document.getElementById("gstToast"),
      dir: "forward",
      lastSummary: "",
    };

    function calculateGst() {
      var cost = Math.max(0, parseFloat(gst.cost.value) || 0);
      var discPct = Math.min(99, Math.max(0, parseFloat(gst.discount.value) || 0));
      var ratePct = Math.min(50, Math.max(0, parseFloat(gst.rate.value) || 0));
      var mode = (gst.mode && gst.mode.value) || "exclusive";
      var supply = (gst.supply && gst.supply.value) || "intra";

      var baseSelling;
      if (gst.dir === "forward") {
        var markupPct = Math.max(0, parseFloat(gst.markup.value) || 0);
        baseSelling = cost * (1 + markupPct / 100);
      } else {
        baseSelling = Math.max(0, parseFloat(gst.selling.value) || 0);
      }

      var afterDiscount = baseSelling * (1 - discPct / 100);
      var taxableValue, taxAmount, finalTotal;

      if (mode === "inclusive") {
        finalTotal = afterDiscount;
        taxableValue = ratePct > 0 ? finalTotal / (1 + ratePct / 100) : finalTotal;
        taxAmount = finalTotal - taxableValue;
      } else {
        taxableValue = afterDiscount;
        taxAmount = taxableValue * (ratePct / 100);
        finalTotal = taxableValue + taxAmount;
      }

      var netProfit = taxableValue - cost;
      var marginPct = taxableValue > 0 ? (netProfit / taxableValue) * 100 : 0;
      var effMarkupPct = cost > 0 ? (netProfit / cost) * 100 : 0;

      if (gst.finalTotal) gst.finalTotal.textContent = fmtInrWhole(finalTotal);
      if (gst.modeOut) {
        gst.modeOut.textContent = (mode === "inclusive" ? "Inclusive" : "Exclusive") + " GST @ " + ratePct + "%";
      }
      if (gst.netProfit) gst.netProfit.textContent = fmtInrWhole(netProfit);
      if (gst.effMarkup) gst.effMarkup.textContent = "Effective Markup: " + effMarkupPct.toFixed(1) + "%";
      if (gst.costOut) gst.costOut.textContent = fmtInrWhole(cost);
      if (gst.taxableOut) gst.taxableOut.textContent = fmtInrWhole(taxableValue);
      if (gst.totalTaxOut) gst.totalTaxOut.textContent = fmtInrWhole(taxAmount);

      if (supply === "intra") {
        var halfRate = ratePct / 2;
        var halfTax = taxAmount / 2;
        if (gst.splitLabel1) gst.splitLabel1.textContent = "CGST (" + halfRate + "%)";
        if (gst.splitVal1) gst.splitVal1.textContent = fmtInrWhole(halfTax);
        if (gst.splitRow2) gst.splitRow2.classList.remove("hidden");
        if (gst.splitLabel2) gst.splitLabel2.textContent = "SGST (" + halfRate + "%)";
        if (gst.splitVal2) gst.splitVal2.textContent = fmtInrWhole(halfTax);
      } else {
        if (gst.splitLabel1) gst.splitLabel1.textContent = "IGST (" + ratePct + "%)";
        if (gst.splitVal1) gst.splitVal1.textContent = fmtInrWhole(taxAmount);
        if (gst.splitRow2) gst.splitRow2.classList.add("hidden");
      }

      if (gst.marginBadge) {
        gst.marginBadge.textContent = marginPct.toFixed(1) + "% Margin";
        gst.marginBadge.classList.remove("profitable", "breakeven", "loss");
        if (netProfit > 0) gst.marginBadge.classList.add("profitable");
        else if (Math.abs(netProfit) < 0.5) gst.marginBadge.classList.add("breakeven");
        else gst.marginBadge.classList.add("loss");
      }

      gst.lastSummary = [
        "Pricing & GST Breakdown",
        "-----------------------",
        "Base Cost: " + fmtInrWhole(cost),
        "Taxable Value: " + fmtInrWhole(taxableValue),
        "GST (" + ratePct + "% " + (supply === "intra" ? "CGST+SGST" : "IGST") + "): " + fmtInrWhole(taxAmount),
        "Final Client Total: " + fmtInrWhole(finalTotal),
        "Net Profit: " + fmtInrWhole(netProfit) + " (" + marginPct.toFixed(1) + "% Margin)",
      ].join("\n");
    }

    gst.dirBtns.forEach(function (btn) {
      btn.addEventListener("click", function () {
        gst.dir = btn.dataset.gstDir;
        gst.dirBtns.forEach(function (b) {
          b.classList.toggle("active", b === btn);
        });
        if (gst.markupGroup) gst.markupGroup.classList.toggle("hidden", gst.dir !== "forward");
        if (gst.sellingGroup) gst.sellingGroup.classList.toggle("hidden", gst.dir !== "reverse");
        calculateGst();
      });
    });

    gst.rateBtns.forEach(function (btn) {
      btn.addEventListener("click", function () {
        gst.rateBtns.forEach(function (b) {
          b.classList.toggle("active", b === btn);
        });
        if (gst.rate) gst.rate.value = btn.dataset.gstRate;
        calculateGst();
      });
    });

    [gst.cost, gst.markup, gst.selling, gst.discount, gst.rate, gst.mode, gst.supply].forEach(function (inp) {
      if (!inp) return;
      var evt = inp.tagName === "SELECT" ? "change" : "input";
      inp.addEventListener(evt, calculateGst);
    });

    if (gst.copyBtn) {
      gst.copyBtn.addEventListener("click", function () {
        copyText(gst.lastSummary, gst.toast, "Quote & GST breakdown copied!");
      });
    }

    calculateGst();
  }

  /* =========================================================
     3. Free Invoice & Quotation PDF Generator
     ========================================================= */
  var invItemsContainer = document.getElementById("invItemsList");
  if (invItemsContainer) {
    var inv = {
      typeBtns: document.querySelectorAll("[data-inv-type]"),
      num: document.getElementById("invNumberInput"),
      date: document.getElementById("invDateInput"),
      currency: document.getElementById("invCurrencySelect"),
      logoInput: document.getElementById("invLogoInput"),
      logoDropzone: document.getElementById("invLogoDropzone"),
      logoThumb: document.getElementById("invLogoThumbImg"),
      logoFileName: document.getElementById("invLogoFileName"),
      clearLogoBtn: document.getElementById("invClearLogoBtn"),
      fromName: document.getElementById("invFromNameInput"),
      fromTax: document.getElementById("invFromTaxInput"),
      fromAddr: document.getElementById("invFromAddressInput"),
      toName: document.getElementById("invToNameInput"),
      toTax: document.getElementById("invToTaxInput"),
      toAddr: document.getElementById("invToAddressInput"),
      itemsList: invItemsContainer,
      addItemBtn: document.getElementById("invAddItemBtn"),
      discount: document.getElementById("invDiscountInput"),
      taxMode: document.getElementById("invTaxModeSelect"),
      showUpi: document.getElementById("invShowUpiToggle"),
      upiId: document.getElementById("invUpiIdInput"),
      notes: document.getElementById("invNotesInput"),
      badgeTotal: document.getElementById("invGrandTotalBadge"),
      paperLogo: document.getElementById("invPaperLogo"),
      paperFromName: document.getElementById("invPaperFromName"),
      paperFromTax: document.getElementById("invPaperFromTax"),
      paperFromAddr: document.getElementById("invPaperFromAddr"),
      paperType: document.getElementById("invPaperType"),
      paperNum: document.getElementById("invPaperNum"),
      paperDate: document.getElementById("invPaperDate"),
      paperToName: document.getElementById("invPaperToName"),
      paperToTax: document.getElementById("invPaperToTax"),
      paperToAddr: document.getElementById("invPaperToAddr"),
      paperItemsBody: document.getElementById("invPaperItemsBody"),
      paperUpiBox: document.getElementById("invPaperUpiBox"),
      qrMount: document.getElementById("invQrMount"),
      paperTotals: document.getElementById("invPaperTotals"),
      paperNotes: document.getElementById("invPaperNotes"),
      dlPdfBtn: document.getElementById("invDownloadPdfBtn"),
      toast: document.getElementById("invToast"),
      docType: "TAX INVOICE",
      logoDataUrl: "",
      qrInstance: null,
      items: [
        { desc: "Kashmir 5N/6D Package (2 Adults)", qty: 1, rate: 15000, tax: 18 },
        { desc: "Airport Transfer & Sightseeing Cab", qty: 1, rate: 3000, tax: 18 },
      ],
    };

    if (inv.date && !inv.date.value) {
      inv.date.value = new Date().toISOString().slice(0, 10);
    }

    function computeInvoiceTotals() {
      var discPct = Math.min(99, Math.max(0, parseFloat((inv.discount && inv.discount.value) || "0") || 0));
      var subtotal = 0;
      var totalTax = 0;
      inv.items.forEach(function (it) {
        var lineBase = (parseFloat(it.qty) || 0) * (parseFloat(it.rate) || 0);
        var lineAfterDisc = lineBase * (1 - discPct / 100);
        var lineTax = lineAfterDisc * ((parseFloat(it.tax) || 0) / 100);
        subtotal += lineBase;
        totalTax += lineTax;
      });
      var discountAmt = subtotal * (discPct / 100);
      var taxable = subtotal - discountAmt;
      var grandTotal = taxable + totalTax;
      return {
        subtotal: subtotal,
        discountPct: discPct,
        discountAmt: discountAmt,
        taxable: taxable,
        totalTax: totalTax,
        grandTotal: grandTotal,
      };
    }

    function renderItemInputs() {
      inv.itemsList.innerHTML = "";
      inv.items.forEach(function (item, idx) {
        var row = document.createElement("div");
        row.className = "inv-item-row";

        var desc = document.createElement("input");
        desc.type = "text";
        desc.className = "qr-input";
        desc.value = item.desc;
        desc.placeholder = "Service / Item Description";
        desc.setAttribute("aria-label", "Item description " + (idx + 1));
        desc.addEventListener("input", function () {
          inv.items[idx].desc = desc.value;
          renderInvoicePreview();
        });

        var qty = document.createElement("input");
        qty.type = "number";
        qty.min = "1";
        qty.className = "qr-input";
        qty.value = item.qty;
        qty.setAttribute("aria-label", "Item quantity " + (idx + 1));
        qty.addEventListener("input", function () {
          inv.items[idx].qty = parseFloat(qty.value) || 0;
          renderInvoicePreview();
        });

        var rate = document.createElement("input");
        rate.type = "number";
        rate.min = "0";
        rate.className = "qr-input";
        rate.value = item.rate;
        rate.setAttribute("aria-label", "Item rate " + (idx + 1));
        rate.addEventListener("input", function () {
          inv.items[idx].rate = parseFloat(rate.value) || 0;
          renderInvoicePreview();
        });

        var tax = document.createElement("input");
        tax.type = "number";
        tax.min = "0";
        tax.max = "50";
        tax.className = "qr-input";
        tax.value = item.tax;
        tax.title = "Tax %";
        tax.setAttribute("aria-label", "Item tax percentage " + (idx + 1));
        tax.addEventListener("input", function () {
          inv.items[idx].tax = parseFloat(tax.value) || 0;
          renderInvoicePreview();
        });

        var rem = document.createElement("button");
        rem.type = "button";
        rem.className = "inv-remove-btn";
        rem.setAttribute("aria-label", "Remove item");
        rem.innerHTML = '<i class="fas fa-trash"></i>';
        rem.addEventListener("click", function () {
          if (inv.items.length <= 1) return;
          inv.items.splice(idx, 1);
          renderItemInputs();
          renderInvoicePreview();
        });

        row.appendChild(desc);
        row.appendChild(qty);
        row.appendChild(rate);
        row.appendChild(tax);
        row.appendChild(rem);
        inv.itemsList.appendChild(row);
      });
    }

    function buildInvoiceUpiUri(grandTotal) {
      var pa = ((inv.upiId && inv.upiId.value) || "").trim() || "aleya@okaxis";
      var pn = ((inv.fromName && inv.fromName.value) || "").trim() || "Business";
      var tn = ((inv.num && inv.num.value) || "").trim() || "Invoice";
      return (
        "upi://pay?pa=" +
        encodeURIComponent(pa) +
        "&pn=" +
        encodeURIComponent(pn) +
        "&am=" +
        encodeURIComponent(Math.max(0, grandTotal).toFixed(2)) +
        "&cu=INR&tn=" +
        encodeURIComponent(tn)
      );
    }

    function renderInvoicePreview() {
      var code = (inv.currency && inv.currency.value) || "INR";
      var totals = computeInvoiceTotals();

      if (inv.badgeTotal) inv.badgeTotal.textContent = fmtCurrency(totals.grandTotal, code, false);
      if (inv.paperType) inv.paperType.textContent = inv.docType;
      if (inv.paperNum && inv.num) inv.paperNum.textContent = inv.num.value.trim() || "INV-001";
      if (inv.paperDate && inv.date) inv.paperDate.textContent = "Date: " + (inv.date.value || "");

      if (inv.paperFromName && inv.fromName) inv.paperFromName.textContent = inv.fromName.value.trim() || "Your Business";
      if (inv.paperFromTax && inv.fromTax) {
        var ft = inv.fromTax.value.trim();
        inv.paperFromTax.textContent = ft ? "GSTIN: " + ft : "";
      }
      if (inv.paperFromAddr && inv.fromAddr) inv.paperFromAddr.textContent = inv.fromAddr.value.trim();

      if (inv.paperToName && inv.toName) inv.paperToName.textContent = inv.toName.value.trim() || "Client Name";
      if (inv.paperToTax && inv.toTax) {
        var tt = inv.toTax.value.trim();
        inv.paperToTax.textContent = tt ? "GSTIN: " + tt : "";
      }
      if (inv.paperToAddr && inv.toAddr) inv.paperToAddr.textContent = inv.toAddr.value.trim();

      if (inv.paperItemsBody) {
        inv.paperItemsBody.innerHTML = "";
        inv.items.forEach(function (it) {
          var tr = document.createElement("tr");
          var lineAmt = (parseFloat(it.qty) || 0) * (parseFloat(it.rate) || 0);
          var td1 = document.createElement("td");
          td1.textContent = it.desc || "Item";
          var td2 = document.createElement("td");
          td2.textContent = String(it.qty || 0);
          var td3 = document.createElement("td");
          td3.textContent = fmtCurrency(parseFloat(it.rate) || 0, code, false);
          var td4 = document.createElement("td");
          td4.textContent = fmtCurrency(lineAmt, code, false);
          tr.appendChild(td1);
          tr.appendChild(td2);
          tr.appendChild(td3);
          tr.appendChild(td4);
          inv.paperItemsBody.appendChild(tr);
        });
      }

      if (inv.paperTotals) {
        inv.paperTotals.innerHTML = "";
        var taxMode = (inv.taxMode && inv.taxMode.value) || "single";
        var lines = [{ label: "Subtotal", val: fmtCurrency(totals.subtotal, code, false) }];
        if (totals.discountPct > 0) {
          lines.push({
            label: "Discount (" + totals.discountPct + "%)",
            val: "-" + fmtCurrency(totals.discountAmt, code, false),
          });
        }
        if (taxMode === "cgst_sgst") {
          lines.push({ label: "CGST", val: fmtCurrency(totals.totalTax / 2, code, false) });
          lines.push({ label: "SGST", val: fmtCurrency(totals.totalTax / 2, code, false) });
        } else if (taxMode === "igst") {
          lines.push({ label: "IGST", val: fmtCurrency(totals.totalTax, code, false) });
        } else {
          lines.push({ label: "Tax (GST)", val: fmtCurrency(totals.totalTax, code, false) });
        }
        lines.push({ label: "Grand Total", val: fmtCurrency(totals.grandTotal, code, false), grand: true });

        lines.forEach(function (ln) {
          var div = document.createElement("div");
          div.className = "inv-total-line" + (ln.grand ? " grand" : "");
          var s1 = document.createElement("span");
          s1.textContent = ln.label;
          var s2 = document.createElement("span");
          s2.textContent = ln.val;
          div.appendChild(s1);
          div.appendChild(s2);
          inv.paperTotals.appendChild(div);
        });
      }

      if (inv.paperNotes && inv.notes) {
        inv.paperNotes.textContent = inv.notes.value.trim();
      }

      var showQr = Boolean(inv.showUpi && inv.showUpi.checked && inv.upiId && inv.upiId.value.trim());
      if (inv.paperUpiBox) inv.paperUpiBox.classList.toggle("hidden", !showQr);
      if (showQr && inv.qrMount && typeof QRCodeStyling !== "undefined") {
        var qrOpts = {
          width: 72,
          height: 72,
          type: "svg",
          data: buildInvoiceUpiUri(totals.grandTotal),
          margin: 2,
          dotsOptions: { color: "#0f172a", type: "square" },
          backgroundOptions: { color: "#ffffff" },
        };
        if (!inv.qrInstance) {
          inv.qrInstance = new QRCodeStyling(qrOpts);
          inv.qrMount.innerHTML = "";
          inv.qrInstance.append(inv.qrMount);
        } else {
          inv.qrInstance.update(qrOpts);
        }
      }
    }

    inv.typeBtns.forEach(function (btn) {
      btn.addEventListener("click", function () {
        inv.docType = btn.dataset.invType;
        inv.typeBtns.forEach(function (b) {
          b.classList.toggle("active", b === btn);
        });
        renderInvoicePreview();
      });
    });

    if (inv.addItemBtn) {
      inv.addItemBtn.addEventListener("click", function () {
        inv.items.push({ desc: "Additional Service", qty: 1, rate: 1000, tax: 18 });
        renderItemInputs();
        renderInvoicePreview();
      });
    }

    if (inv.logoInput) {
      inv.logoInput.addEventListener("change", function () {
        var file = inv.logoInput.files && inv.logoInput.files[0];
        if (!file) return;
        var reader = new FileReader();
        reader.onload = function (ev) {
          inv.logoDataUrl = ev.target.result;
          if (inv.logoDropzone) inv.logoDropzone.classList.add("has-logo");
          if (inv.logoThumb) inv.logoThumb.src = inv.logoDataUrl;
          if (inv.logoFileName) inv.logoFileName.textContent = file.name;
          if (inv.clearLogoBtn) inv.clearLogoBtn.classList.add("visible");
          if (inv.paperLogo) {
            inv.paperLogo.src = inv.logoDataUrl;
            inv.paperLogo.classList.remove("hidden");
          }
        };
        reader.readAsDataURL(file);
      });
    }

    if (inv.clearLogoBtn) {
      inv.clearLogoBtn.addEventListener("click", function () {
        inv.logoDataUrl = "";
        if (inv.logoDropzone) inv.logoDropzone.classList.remove("has-logo");
        if (inv.logoThumb) inv.logoThumb.src = "";
        if (inv.clearLogoBtn) inv.clearLogoBtn.classList.remove("visible");
        if (inv.logoInput) inv.logoInput.value = "";
        if (inv.paperLogo) {
          inv.paperLogo.src = "";
          inv.paperLogo.classList.add("hidden");
        }
      });
    }

    [
      inv.num,
      inv.date,
      inv.currency,
      inv.fromName,
      inv.fromTax,
      inv.fromAddr,
      inv.toName,
      inv.toTax,
      inv.toAddr,
      inv.discount,
      inv.taxMode,
      inv.showUpi,
      inv.upiId,
      inv.notes,
    ].forEach(function (inp) {
      if (!inp) return;
      var evt = inp.tagName === "SELECT" || inp.type === "checkbox" || inp.type === "date" ? "change" : "input";
      inp.addEventListener(evt, renderInvoicePreview);
    });

    if (inv.dlPdfBtn) {
      inv.dlPdfBtn.addEventListener("click", function () {
        if (typeof window.jspdf === "undefined" || !window.jspdf.jsPDF) {
          showToast(inv.toast, "PDF library unavailable.");
          return;
        }
        var code = (inv.currency && inv.currency.value) || "INR";
        var totals = computeInvoiceTotals();
        var jsPDF = window.jspdf.jsPDF;
        var doc = new jsPDF({ orientation: "portrait", unit: "mm", format: "a4" });
        var margin = 16;
        var pageW = doc.internal.pageSize.getWidth();
        var rightX = pageW - margin;
        var y = 18;

        var qrBlobPromise =
          inv.showUpi && inv.showUpi.checked && inv.upiId && inv.upiId.value.trim() && typeof QRCodeStyling !== "undefined"
            ? new QRCodeStyling({
                width: 300,
                height: 300,
                type: "canvas",
                data: buildInvoiceUpiUri(totals.grandTotal),
                margin: 4,
                dotsOptions: { color: "#0f172a", type: "square" },
                backgroundOptions: { color: "#ffffff" },
              }).getRawData("png")
            : Promise.resolve(null);

        qrBlobPromise.then(function (qrBlob) {
          var qrUrlPromise = qrBlob
            ? new Promise(function (res) {
                var r = new FileReader();
                r.onload = function (e) {
                  res(e.target.result);
                };
                r.readAsDataURL(qrBlob);
              })
            : Promise.resolve("");

          qrUrlPromise.then(function (qrDataUrl) {
            if (inv.logoDataUrl) {
              try {
                doc.addImage(inv.logoDataUrl, margin, y - 4, 24, 14);
                y += 14;
              } catch (e) {
                // Ignore unsupported image format
              }
            }

            doc.setFont("helvetica", "bold");
            doc.setFontSize(14);
            doc.setTextColor(15, 23, 42);
            doc.text((inv.fromName && inv.fromName.value.trim()) || "Your Business", margin, y);

            doc.setFontSize(16);
            doc.setTextColor(0, 100, 122);
            doc.text(inv.docType, rightX, 20, { align: "right" });

            doc.setFont("helvetica", "normal");
            doc.setFontSize(9.5);
            doc.setTextColor(100, 116, 139);
            var ft = inv.fromTax ? inv.fromTax.value.trim() : "";
            if (ft) {
              y += 5;
              doc.text("GSTIN: " + ft, margin, y);
            }
            if (inv.fromAddr && inv.fromAddr.value.trim()) {
              y += 5;
              doc.text(inv.fromAddr.value.trim(), margin, y);
            }

            doc.setTextColor(15, 23, 42);
            doc.text("# " + ((inv.num && inv.num.value.trim()) || "INV-001"), rightX, 26, { align: "right" });
            doc.setTextColor(100, 116, 139);
            doc.text("Date: " + ((inv.date && inv.date.value) || ""), rightX, 31, { align: "right" });

            y = Math.max(y + 8, 42);
            doc.setDrawColor(0, 100, 122);
            doc.setLineWidth(0.6);
            doc.line(margin, y, rightX, y);
            y += 8;

            doc.setFont("helvetica", "bold");
            doc.setFontSize(8.5);
            doc.setTextColor(148, 163, 184);
            doc.text("BILL TO", margin, y);
            y += 5;
            doc.setFontSize(11);
            doc.setTextColor(15, 23, 42);
            doc.text((inv.toName && inv.toName.value.trim()) || "Client Name", margin, y);
            doc.setFont("helvetica", "normal");
            doc.setFontSize(9.5);
            doc.setTextColor(100, 116, 139);
            var tt = inv.toTax ? inv.toTax.value.trim() : "";
            if (tt) {
              y += 5;
              doc.text("GSTIN: " + tt, margin, y);
            }
            if (inv.toAddr && inv.toAddr.value.trim()) {
              y += 5;
              doc.text(inv.toAddr.value.trim(), margin, y);
            }

            y += 10;
            doc.setFillColor(248, 250, 252);
            doc.rect(margin, y - 5, rightX - margin, 8, "F");
            doc.setFont("helvetica", "bold");
            doc.setFontSize(9);
            doc.setTextColor(15, 23, 42);
            doc.text("Description", margin + 2, y);
            doc.text("Qty", rightX - 64, y, { align: "right" });
            doc.text("Rate", rightX - 34, y, { align: "right" });
            doc.text("Amount", rightX - 2, y, { align: "right" });
            y += 7;

            doc.setFont("helvetica", "normal");
            inv.items.forEach(function (it) {
              var amt = (parseFloat(it.qty) || 0) * (parseFloat(it.rate) || 0);
              doc.setTextColor(51, 65, 85);
              doc.text(String(it.desc || "Item").slice(0, 56), margin + 2, y);
              doc.text(String(it.qty || 0), rightX - 64, y, { align: "right" });
              doc.text(fmtCurrency(parseFloat(it.rate) || 0, code, true), rightX - 34, y, { align: "right" });
              doc.text(fmtCurrency(amt, code, true), rightX - 2, y, { align: "right" });
              y += 7;
            });

            y += 4;
            doc.setDrawColor(226, 232, 240);
            doc.setLineWidth(0.3);
            doc.line(margin, y, rightX, y);
            y += 8;

            var totalsStartY = y;
            if (qrDataUrl) {
              doc.addImage(qrDataUrl, "PNG", margin, y, 28, 28);
              doc.setFontSize(8);
              doc.setTextColor(100, 116, 139);
              doc.text("Scan to Pay via UPI", margin + 14, y + 32, { align: "center" });
            }

            var tXLabel = rightX - 48;
            doc.setFontSize(9.5);
            doc.setTextColor(71, 85, 105);
            doc.text("Subtotal:", tXLabel, y);
            doc.text(fmtCurrency(totals.subtotal, code, true), rightX, y, { align: "right" });
            y += 6;

            if (totals.discountPct > 0) {
              doc.text("Discount (" + totals.discountPct + "%):", tXLabel, y);
              doc.text("-" + fmtCurrency(totals.discountAmt, code, true), rightX, y, { align: "right" });
              y += 6;
            }

            var taxMode = (inv.taxMode && inv.taxMode.value) || "single";
            if (taxMode === "cgst_sgst") {
              doc.text("CGST:", tXLabel, y);
              doc.text(fmtCurrency(totals.totalTax / 2, code, true), rightX, y, { align: "right" });
              y += 6;
              doc.text("SGST:", tXLabel, y);
              doc.text(fmtCurrency(totals.totalTax / 2, code, true), rightX, y, { align: "right" });
              y += 6;
            } else {
              doc.text(taxMode === "igst" ? "IGST:" : "Tax (GST):", tXLabel, y);
              doc.text(fmtCurrency(totals.totalTax, code, true), rightX, y, { align: "right" });
              y += 6;
            }

            doc.setFont("helvetica", "bold");
            doc.setFontSize(11.5);
            doc.setTextColor(0, 100, 122);
            doc.text("Grand Total:", tXLabel, y + 2);
            doc.text(fmtCurrency(totals.grandTotal, code, true), rightX, y + 2, { align: "right" });

            var notesY = Math.max(y + 16, totalsStartY + 42);
            if (inv.notes && inv.notes.value.trim()) {
              doc.setFont("helvetica", "normal");
              doc.setFontSize(8.5);
              doc.setTextColor(100, 116, 139);
              doc.text("Notes: " + inv.notes.value.trim(), margin, notesY, { maxWidth: rightX - margin });
            }

            doc.setFontSize(8);
            doc.setTextColor(148, 163, 184);
            doc.text(ALEYA_CREDIT_TEXT, pageW / 2, 284, { align: "center" });

            var docSlug = ((inv.num && inv.num.value.trim()) || "invoice").replace(/[^a-zA-Z0-9_-]/g, "-");
            doc.save("aleya-" + docSlug + ".pdf");
            showToast(inv.toast, "Downloaded Print-Ready A4 PDF");
          });
        });
      });
    }

    renderItemInputs();
    renderInvoicePreview();
  }
});
