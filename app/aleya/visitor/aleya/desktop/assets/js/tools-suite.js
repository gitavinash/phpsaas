/**
 * ALEYA — Growth Tools Suite Controller
 * Powers:
 * 1. HTML Email Signature Builder
 * 2. Campaign ROAS & CPL Calculator
 * 3. WhatsApp Broadcast Template Formatter
 * 4. WhatsApp Click-to-Chat Link Generator
 */

document.addEventListener("DOMContentLoaded", function () {
  "use strict";

  var SHORTEN_ENDPOINT = "/api/v3/shortener/shorten/";
  var SHORT_DOMAIN = "oxt.best";

  function escapeHtml(str) {
    return String(str || "")
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;")
      .replace(/'/g, "&#39;");
  }

  function safeHttpUrl(url) {
    var raw = String(url || "").trim();
    if (!raw) return "";
    if (!/^https?:\/\//i.test(raw)) {
      raw = "https://" + raw;
    }
    try {
      var u = new URL(raw);
      return u.protocol === "http:" || u.protocol === "https:" ? u.toString() : "";
    } catch (e) {
      return "";
    }
  }

  function showToast(elToast, msg) {
    if (!elToast) return;
    elToast.textContent = msg;
    elToast.classList.add("visible");
    clearTimeout(elToast._timer);
    elToast._timer = setTimeout(function () {
      elToast.classList.remove("visible");
    }, 2800);
  }

  function copyPlainText(text, toastEl, msg) {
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
     1. HTML Email Signature Builder
     ========================================================= */
  var sigMount = document.getElementById("sigRenderMount");
  if (sigMount) {
    var sig = {
      layoutBtns: document.querySelectorAll("[data-sig-layout]"),
      layoutBadge: document.getElementById("sigLayoutBadge"),
      name: document.getElementById("sigNameInput"),
      title: document.getElementById("sigTitleInput"),
      company: document.getElementById("sigCompanyInput"),
      phone: document.getElementById("sigPhoneInput"),
      email: document.getElementById("sigEmailInput"),
      website: document.getElementById("sigWebsiteInput"),
      address: document.getElementById("sigAddressInput"),
      logoUrl: document.getElementById("sigLogoUrlInput"),
      accent: document.getElementById("sigAccentInput"),
      accentHex: document.getElementById("sigAccentHex"),
      linkedin: document.getElementById("sigLinkedinInput"),
      instagram: document.getElementById("sigInstagramInput"),
      ctaText: document.getElementById("sigCtaTextInput"),
      ctaUrl: document.getElementById("sigCtaUrlInput"),
      copyRichBtn: document.getElementById("sigCopyRichBtn"),
      copyHtmlBtn: document.getElementById("sigCopyHtmlBtn"),
      toast: document.getElementById("sigToast"),
      layout: "classic",
    };

    var SIG_LAYOUT_LABELS = {
      classic: "Modern Classic",
      minimal: "Minimalist Horizontal",
      executive: "Executive Card",
    };

    function buildSignatureHtml() {
      var name = escapeHtml((sig.name && sig.name.value.trim()) || "Your Name");
      var role = escapeHtml((sig.title && sig.title.value.trim()) || "");
      var company = escapeHtml((sig.company && sig.company.value.trim()) || "");
      var phone = (sig.phone && sig.phone.value.trim()) || "";
      var email = (sig.email && sig.email.value.trim()) || "";
      var website = safeHttpUrl(sig.website && sig.website.value);
      var address = escapeHtml((sig.address && sig.address.value.trim()) || "");
      var logo = safeHttpUrl(sig.logoUrl && sig.logoUrl.value);
      var accent = escapeHtml((sig.accent && sig.accent.value) || "#00647a");
      var linkedin = safeHttpUrl(sig.linkedin && sig.linkedin.value);
      var instagram = safeHttpUrl(sig.instagram && sig.instagram.value);
      var ctaText = escapeHtml((sig.ctaText && sig.ctaText.value.trim()) || "");
      var ctaUrl = safeHttpUrl(sig.ctaUrl && sig.ctaUrl.value);

      var roleLine = [role, company].filter(Boolean).join(" · ");
      var contactParts = [];
      if (phone) {
        contactParts.push(
          '<a href="tel:' +
            escapeHtml(phone.replace(/\s+/g, "")) +
            '" style="color:#334155;text-decoration:none;">' +
            escapeHtml(phone) +
            "</a>"
        );
      }
      if (email) {
        contactParts.push(
          '<a href="mailto:' +
            escapeHtml(email) +
            '" style="color:#334155;text-decoration:none;">' +
            escapeHtml(email) +
            "</a>"
        );
      }
      if (website) {
        contactParts.push(
          '<a href="' +
            escapeHtml(website) +
            '" style="color:' +
            accent +
            ';text-decoration:none;font-weight:600;">' +
            escapeHtml(website.replace(/^https?:\/\//i, "").replace(/\/$/, "")) +
            "</a>"
        );
      }

      var socialLinks = [];
      if (linkedin) {
        socialLinks.push(
          '<a href="' +
            escapeHtml(linkedin) +
            '" style="color:' +
            accent +
            ';text-decoration:none;font-weight:600;margin-right:10px;">LinkedIn</a>'
        );
      }
      if (instagram) {
        socialLinks.push(
          '<a href="' +
            escapeHtml(instagram) +
            '" style="color:' +
            accent +
            ';text-decoration:none;font-weight:600;margin-right:10px;">Instagram</a>'
        );
      }

      var ctaHtml =
        ctaText && ctaUrl
          ? '<div style="margin-top:10px;"><a href="' +
            escapeHtml(ctaUrl) +
            '" style="display:inline-block;background:' +
            accent +
            ';color:#ffffff;font-size:12px;font-weight:600;text-decoration:none;padding:7px 14px;border-radius:6px;">' +
            ctaText +
            "</a></div>"
          : "";

      var logoCell = logo
        ? '<td style="padding-right:14px;vertical-align:top;">' +
          '<img src="' +
          escapeHtml(logo) +
          '" alt="' +
          company +
          '" width="62" height="62" style="display:block;border-radius:10px;object-fit:contain;border:1px solid #e2e8f0;padding:4px;background:#ffffff;" />' +
          "</td>"
        : "";

      var detailsHtml =
        '<div style="font-size:16px;font-weight:700;color:#0f172a;line-height:1.25;">' +
        name +
        "</div>" +
        (roleLine
          ? '<div style="font-size:13px;color:' +
            accent +
            ';font-weight:600;margin-top:2px;">' +
            roleLine +
            "</div>"
          : "") +
        (contactParts.length
          ? '<div style="font-size:12px;color:#334155;margin-top:8px;line-height:1.6;">' +
            contactParts.join(" &nbsp;|&nbsp; ") +
            "</div>"
          : "") +
        (address
          ? '<div style="font-size:12px;color:#64748b;margin-top:3px;">' + address + "</div>"
          : "") +
        (socialLinks.length
          ? '<div style="font-size:12px;margin-top:6px;">' + socialLinks.join("") + "</div>"
          : "") +
        ctaHtml;

      if (sig.layout === "minimal") {
        return (
          '<table cellpadding="0" cellspacing="0" border="0" style="font-family:Arial,Helvetica,sans-serif;border-collapse:collapse;">' +
          "<tr>" +
          logoCell +
          '<td style="vertical-align:top;">' +
          detailsHtml +
          "</td>" +
          "</tr></table>"
        );
      }

      if (sig.layout === "executive") {
        return (
          '<table cellpadding="0" cellspacing="0" border="0" style="font-family:Arial,Helvetica,sans-serif;border-collapse:collapse;border:1px solid #e2e8f0;border-top:4px solid ' +
          accent +
          ';border-radius:8px;background:#f8fafc;">' +
          '<tr><td style="padding:14px 16px;">' +
          '<table cellpadding="0" cellspacing="0" border="0" style="border-collapse:collapse;"><tr>' +
          logoCell +
          '<td style="vertical-align:top;">' +
          detailsHtml +
          "</td></tr></table></td></tr></table>"
        );
      }

      // Modern Classic (default)
      return (
        '<table cellpadding="0" cellspacing="0" border="0" style="font-family:Arial,Helvetica,sans-serif;border-collapse:collapse;">' +
        "<tr>" +
        logoCell +
        '<td style="border-left:3px solid ' +
        accent +
        ';padding-left:14px;vertical-align:top;">' +
        detailsHtml +
        "</td>" +
        "</tr></table>"
      );
    }

    function renderSignature() {
      if (sig.accentHex && sig.accent) sig.accentHex.textContent = sig.accent.value;
      if (sig.layoutBadge) sig.layoutBadge.textContent = SIG_LAYOUT_LABELS[sig.layout] || "Modern Classic";
      sigMount.innerHTML = buildSignatureHtml();
    }

    sig.layoutBtns.forEach(function (btn) {
      btn.addEventListener("click", function () {
        sig.layout = btn.dataset.sigLayout;
        sig.layoutBtns.forEach(function (b) {
          b.classList.toggle("active", b === btn);
        });
        renderSignature();
      });
    });

    [
      sig.name,
      sig.title,
      sig.company,
      sig.phone,
      sig.email,
      sig.website,
      sig.address,
      sig.logoUrl,
      sig.accent,
      sig.linkedin,
      sig.instagram,
      sig.ctaText,
      sig.ctaUrl,
    ].forEach(function (inp) {
      if (inp) inp.addEventListener("input", renderSignature);
    });

    if (sig.copyRichBtn) {
      sig.copyRichBtn.addEventListener("click", function () {
        var html = buildSignatureHtml();
        var plain = sigMount.innerText || "";
        if (navigator.clipboard && typeof ClipboardItem !== "undefined") {
          var item = new ClipboardItem({
            "text/html": new Blob([html], { type: "text/html" }),
            "text/plain": new Blob([plain], { type: "text/plain" }),
          });
          navigator.clipboard
            .write([item])
            .then(function () {
              showToast(sig.toast, "Visual signature copied — paste directly into Gmail/Outlook!");
            })
            .catch(function () {
              fallbackSelectCopy();
            });
        } else {
          fallbackSelectCopy();
        }

        function fallbackSelectCopy() {
          var range = document.createRange();
          range.selectNodeContents(sigMount);
          var sel = window.getSelection();
          sel.removeAllRanges();
          sel.addRange(range);
          document.execCommand("copy");
          sel.removeAllRanges();
          showToast(sig.toast, "Visual signature copied!");
        }
      });
    }

    if (sig.copyHtmlBtn) {
      sig.copyHtmlBtn.addEventListener("click", function () {
        copyPlainText(buildSignatureHtml(), sig.toast, "Inline HTML source copied!");
      });
    }

    renderSignature();
  }

  /* =========================================================
     2. Campaign ROAS & CPL Calculator
     ========================================================= */
  var roasSpend = document.getElementById("roasSpendInput");
  if (roasSpend) {
    var CURRENCY_CFG = {
      INR: { symbol: "₹", locale: "en-IN" },
      USD: { symbol: "$", locale: "en-US" },
      EUR: { symbol: "€", locale: "en-US" },
      GBP: { symbol: "£", locale: "en-US" },
      AED: { symbol: "AED ", locale: "en-US" },
    };

    var ROAS_PRESETS = {
      meta: { spend: 35000, impressions: 95000, clicks: 1900, leads: 240, deals: 14, dealValue: 16000, margin: 30 },
      google: { spend: 60000, impressions: 45000, clicks: 1600, leads: 210, deals: 22, dealValue: 22000, margin: 28 },
      travel: { spend: 50000, impressions: 120000, clicks: 2400, leads: 280, deals: 18, dealValue: 18500, margin: 30 },
    };

    var rc = {
      currency: document.getElementById("roasCurrencySelect"),
      presetBtns: document.querySelectorAll("[data-roas-preset]"),
      spend: roasSpend,
      impressions: document.getElementById("roasImpressionsInput"),
      clicks: document.getElementById("roasClicksInput"),
      leads: document.getElementById("roasLeadsInput"),
      deals: document.getElementById("roasDealsInput"),
      dealValue: document.getElementById("roasDealValueInput"),
      margin: document.getElementById("roasMarginInput"),
      healthPill: document.getElementById("roasHealthPill"),
      roasVal: document.getElementById("roasValueOut"),
      roasPct: document.getElementById("roasPctOut"),
      cplVal: document.getElementById("cplValueOut"),
      maxCpl: document.getElementById("maxCplOut"),
      cacVal: document.getElementById("cacValueOut"),
      closeRate: document.getElementById("closeRateOut"),
      netProfit: document.getElementById("netProfitOut"),
      netRoi: document.getElementById("netRoiOut"),
      grossRev: document.getElementById("grossRevOut"),
      ctrCpc: document.getElementById("ctrCpcOut"),
      cvr: document.getElementById("cvrOut"),
      breakEvenRoas: document.getElementById("breakEvenRoasOut"),
      copyBtn: document.getElementById("roasCopyReportBtn"),
      toast: document.getElementById("roasToast"),
      lastReportText: "",
    };

    function fmtMoney(amount, decimals) {
      var code = (rc.currency && rc.currency.value) || "INR";
      var cfg = CURRENCY_CFG[code] || CURRENCY_CFG.INR;
      var absStr = Math.abs(amount).toLocaleString(cfg.locale, {
        minimumFractionDigits: decimals || 0,
        maximumFractionDigits: decimals || 0,
      });
      return (amount < 0 ? "-" : "") + cfg.symbol + absStr;
    }

    function calculateRoas() {
      var spend = Math.max(0, parseFloat(rc.spend.value) || 0);
      var imps = Math.max(0, parseFloat(rc.impressions.value) || 0);
      var clicks = Math.max(0, parseFloat(rc.clicks.value) || 0);
      var leads = Math.max(0, parseFloat(rc.leads.value) || 0);
      var deals = Math.max(0, parseFloat(rc.deals.value) || 0);
      var dealValue = Math.max(0, parseFloat(rc.dealValue.value) || 0);
      var marginPct = Math.min(100, Math.max(1, parseFloat(rc.margin.value) || 30));

      var grossRev = deals * dealValue;
      var marginDecimal = marginPct / 100;
      var grossProfit = grossRev * marginDecimal;
      var netProfit = grossProfit - spend;
      var roas = spend > 0 ? grossRev / spend : 0;
      var netRoiPct = spend > 0 ? (netProfit / spend) * 100 : 0;
      var breakEvenRoas = 1 / marginDecimal;

      var cpl = leads > 0 ? spend / leads : 0;
      var cac = deals > 0 ? spend / deals : 0;
      var closeRate = leads > 0 ? (deals / leads) * 100 : 0;
      var maxCpl = (closeRate / 100) * dealValue * marginDecimal;

      var ctr = imps > 0 ? (clicks / imps) * 100 : 0;
      var cpc = clicks > 0 ? spend / clicks : 0;
      var cvr = clicks > 0 ? (leads / clicks) * 100 : 0;

      if (rc.roasVal) rc.roasVal.textContent = roas.toFixed(2) + "x";
      if (rc.roasPct) rc.roasPct.textContent = Math.round(roas * 100) + "% Gross Return";
      if (rc.cplVal) rc.cplVal.textContent = fmtMoney(cpl, 0);
      if (rc.maxCpl) rc.maxCpl.textContent = "Max Break-Even CPL: " + fmtMoney(maxCpl, 0);
      if (rc.cacVal) rc.cacVal.textContent = fmtMoney(cac, 0);
      if (rc.closeRate) rc.closeRate.textContent = "Close Rate: " + closeRate.toFixed(1) + "%";
      if (rc.netProfit) rc.netProfit.textContent = fmtMoney(netProfit, 0);
      if (rc.netRoi) rc.netRoi.textContent = "Net ROI: " + (netRoiPct >= 0 ? "+" : "") + netRoiPct.toFixed(1) + "%";

      if (rc.grossRev) rc.grossRev.textContent = fmtMoney(grossRev, 0);
      if (rc.ctrCpc) rc.ctrCpc.textContent = ctr.toFixed(2) + "% · " + fmtMoney(cpc, 2);
      if (rc.cvr) rc.cvr.textContent = cvr.toFixed(2) + "%";
      if (rc.breakEvenRoas) rc.breakEvenRoas.textContent = breakEvenRoas.toFixed(2) + "x";

      if (rc.healthPill) {
        rc.healthPill.classList.remove("profitable", "breakeven", "loss");
        if (netProfit > 0) {
          rc.healthPill.textContent = "Profitable";
          rc.healthPill.classList.add("profitable");
        } else if (Math.abs(netProfit) < 1) {
          rc.healthPill.textContent = "Break-Even";
          rc.healthPill.classList.add("breakeven");
        } else {
          rc.healthPill.textContent = "Needs Optimization";
          rc.healthPill.classList.add("loss");
        }
      }

      rc.lastReportText = [
        "Campaign ROAS & CPL Summary",
        "---------------------------",
        "Ad Spend: " + fmtMoney(spend, 0),
        "Gross Revenue: " + fmtMoney(grossRev, 0),
        "ROAS: " + roas.toFixed(2) + "x (Break-Even: " + breakEvenRoas.toFixed(2) + "x)",
        "Leads: " + leads + " | CPL: " + fmtMoney(cpl, 0) + " (Max CPL: " + fmtMoney(maxCpl, 0) + ")",
        "Deals: " + deals + " | CAC: " + fmtMoney(cac, 0),
        "Net Profit (" + marginPct + "% Margin): " + fmtMoney(netProfit, 0) + " (" + netRoiPct.toFixed(1) + "% ROI)",
      ].join("\n");
    }

    rc.presetBtns.forEach(function (btn) {
      btn.addEventListener("click", function () {
        var p = ROAS_PRESETS[btn.dataset.roasPreset];
        if (!p) return;
        rc.presetBtns.forEach(function (b) {
          b.classList.toggle("active", b === btn);
        });
        rc.spend.value = p.spend;
        rc.impressions.value = p.impressions;
        rc.clicks.value = p.clicks;
        rc.leads.value = p.leads;
        rc.deals.value = p.deals;
        rc.dealValue.value = p.dealValue;
        rc.margin.value = p.margin;
        calculateRoas();
      });
    });

    [rc.currency, rc.spend, rc.impressions, rc.clicks, rc.leads, rc.deals, rc.dealValue, rc.margin].forEach(
      function (inp) {
        if (!inp) return;
        var evt = inp.tagName === "SELECT" ? "change" : "input";
        inp.addEventListener(evt, calculateRoas);
      }
    );

    if (rc.copyBtn) {
      rc.copyBtn.addEventListener("click", function () {
        copyPlainText(rc.lastReportText, rc.toast, "Campaign ROAS summary copied!");
      });
    }

    calculateRoas();
  }

  /* =========================================================
     3. WhatsApp Broadcast Template Formatter
     ========================================================= */
  var waBodyInput = document.getElementById("waTplBodyInput");
  if (waBodyInput) {
    var wf = {
      catSelect: document.getElementById("waTplCategorySelect"),
      catBadge: document.getElementById("waCatBadge"),
      headerInput: document.getElementById("waTplHeaderInput"),
      bodyInput: waBodyInput,
      charCount: document.getElementById("waCharCount"),
      wrapBtns: document.querySelectorAll("[data-wa-wrap]"),
      bulletBtn: document.getElementById("waInsertBulletBtn"),
      varBtn: document.getElementById("waInsertVarBtn"),
      varGrid: document.getElementById("waVarInputsGrid"),
      footerInput: document.getElementById("waTplFooterInput"),
      btnLabelInput: document.getElementById("waTplBtnLabelInput"),
      btnUrlInput: document.getElementById("waTplBtnUrlInput"),
      complianceList: document.getElementById("waComplianceList"),
      prevHeader: document.getElementById("waPreviewHeader"),
      prevBody: document.getElementById("waPreviewBody"),
      prevFooter: document.getElementById("waPreviewFooter"),
      prevCtaWrap: document.getElementById("waPreviewCtaWrap"),
      prevCtaLabel: document.getElementById("waPreviewCtaLabel"),
      copyFormattedBtn: document.getElementById("waCopyFormattedBtn"),
      copyJsonBtn: document.getElementById("waCopyMetaJsonBtn"),
      toast: document.getElementById("waFmtToast"),
      varSamples: { 1: "Priya", 2: "Kashmir" },
    };

    function extractVariables(text) {
      var matches = text.match(/\{\{(\d+)\}\}/g) || [];
      var nums = [];
      matches.forEach(function (m) {
        var n = parseInt(m.replace(/\D+/g, ""), 10);
        if (n > 0 && nums.indexOf(n) === -1) nums.push(n);
      });
      nums.sort(function (a, b) {
        return a - b;
      });
      return nums;
    }

    function syncVariableInputs(vars) {
      if (!wf.varGrid) return;
      wf.varGrid.innerHTML = "";
      if (!vars.length) {
        var empty = document.createElement("span");
        empty.className = "qr-field-hint";
        empty.textContent = "No {{1}} variables yet. Click + Variable to insert dynamic fields.";
        wf.varGrid.appendChild(empty);
        return;
      }

      vars.forEach(function (num) {
        var wrap = document.createElement("div");
        var label = document.createElement("label");
        label.className = "qr-field-label";
        label.setAttribute("for", "waVarSample_" + num);
        label.textContent = "Sample for {{" + num + "}}";

        var input = document.createElement("input");
        input.type = "text";
        input.id = "waVarSample_" + num;
        input.className = "qr-input";
        input.value = wf.varSamples[num] || "Value " + num;
        input.addEventListener("input", function () {
          wf.varSamples[num] = input.value;
          renderWhatsappBubble(false);
        });

        wrap.appendChild(label);
        wrap.appendChild(input);
        wf.varGrid.appendChild(wrap);
      });
    }

    function resolveBodyWithSamples(raw) {
      return raw.replace(/\{\{(\d+)\}\}/g, function (full, n) {
        var sample = wf.varSamples[parseInt(n, 10)];
        return sample ? sample : full;
      });
    }

    function formatWhatsappHtml(text) {
      var safe = escapeHtml(text);
      safe = safe.replace(/\{\{(\d+)\}\}/g, function (m, n) {
        var sample = wf.varSamples[parseInt(n, 10)];
        return '<span class="wa-var-chip">' + escapeHtml(sample || m) + "</span>";
      });
      safe = safe.replace(/```([^`]+)```/g, "<code>$1</code>");
      safe = safe.replace(/\*([^*\n]+)\*/g, "<strong>$1</strong>");
      safe = safe.replace(/_([^_\n]+)_/g, "<em>$1</em>");
      safe = safe.replace(/~([^~\n]+)~/g, "<del>$1</del>");
      return safe;
    }

    function renderCompliance(rawBody, vars) {
      if (!wf.complianceList) return;
      var checks = [];
      checks.push({
        ok: rawBody.length > 0 && rawBody.length <= 1024,
        text:
          rawBody.length <= 1024
            ? "Body length within Meta 1,024-character limit (" + rawBody.length + " chars)"
            : "Body exceeds Meta 1,024-character limit (" + rawBody.length + " chars)",
      });

      var sequential = true;
      for (var i = 0; i < vars.length; i++) {
        if (vars[i] !== i + 1) {
          sequential = false;
          break;
        }
      }
      checks.push({
        ok: sequential,
        text: sequential
          ? "Variable numbering is sequential ({{1}}, {{2}}…)"
          : "Variables must be numbered sequentially starting at {{1}}",
      });

      var trimmed = rawBody.trim();
      var edgeVar = /^\{\{\d+\}\}|\{\{\d+\}\}$/.test(trimmed);
      checks.push({
        ok: !edgeVar,
        text: !edgeVar
          ? "Variables are surrounded by context text (Meta compliant)"
          : "Avoid starting or ending the message directly with a {{variable}}",
      });

      wf.complianceList.innerHTML = "";
      checks.forEach(function (c) {
        var row = document.createElement("div");
        row.className = "wa-check-item " + (c.ok ? "ok" : "warn");
        var icon = document.createElement("i");
        icon.className = c.ok ? "fas fa-circle-check" : "fas fa-triangle-exclamation";
        var span = document.createElement("span");
        span.textContent = c.text;
        row.appendChild(icon);
        row.appendChild(span);
        wf.complianceList.appendChild(row);
      });
    }

    function renderWhatsappBubble(rebuildVars) {
      var rawBody = wf.bodyInput.value || "";
      var vars = extractVariables(rawBody);
      if (rebuildVars) {
        syncVariableInputs(vars);
      }

      if (wf.charCount) {
        wf.charCount.textContent = rawBody.length + " / 1024";
        wf.charCount.classList.toggle("over", rawBody.length > 1024);
      }
      if (wf.catBadge && wf.catSelect) {
        wf.catBadge.textContent = wf.catSelect.value;
      }

      var headerTxt = (wf.headerInput && wf.headerInput.value.trim()) || "";
      if (wf.prevHeader) {
        wf.prevHeader.textContent = headerTxt;
        wf.prevHeader.classList.toggle("hidden", !headerTxt);
      }

      if (wf.prevBody) {
        wf.prevBody.innerHTML = formatWhatsappHtml(rawBody);
      }

      var footerTxt = (wf.footerInput && wf.footerInput.value.trim()) || "";
      if (wf.prevFooter) {
        wf.prevFooter.textContent = footerTxt;
        wf.prevFooter.classList.toggle("hidden", !footerTxt);
      }

      var btnTxt = (wf.btnLabelInput && wf.btnLabelInput.value.trim()) || "";
      if (wf.prevCtaWrap && wf.prevCtaLabel) {
        wf.prevCtaLabel.textContent = btnTxt;
        wf.prevCtaWrap.classList.toggle("hidden", !btnTxt);
      }

      renderCompliance(rawBody, vars);
    }

    function wrapSelection(token) {
      var ta = wf.bodyInput;
      var start = ta.selectionStart || 0;
      var end = ta.selectionEnd || 0;
      var val = ta.value;
      var selected = val.slice(start, end) || "text";
      ta.value = val.slice(0, start) + token + selected + token + val.slice(end);
      ta.focus();
      renderWhatsappBubble(false);
    }

    wf.wrapBtns.forEach(function (btn) {
      btn.addEventListener("click", function () {
        wrapSelection(btn.dataset.waWrap);
      });
    });

    if (wf.bulletBtn) {
      wf.bulletBtn.addEventListener("click", function () {
        var ta = wf.bodyInput;
        var pos = ta.selectionStart || ta.value.length;
        var prefix = pos > 0 && ta.value[pos - 1] !== "\n" ? "\n• " : "• ";
        ta.value = ta.value.slice(0, pos) + prefix + ta.value.slice(pos);
        ta.focus();
        renderWhatsappBubble(false);
      });
    }

    if (wf.varBtn) {
      wf.varBtn.addEventListener("click", function () {
        var vars = extractVariables(wf.bodyInput.value);
        var nextNum = vars.length ? Math.max.apply(null, vars) + 1 : 1;
        var ta = wf.bodyInput;
        var pos = ta.selectionStart || ta.value.length;
        var token = "{{" + nextNum + "}}";
        ta.value = ta.value.slice(0, pos) + token + ta.value.slice(pos);
        ta.focus();
        renderWhatsappBubble(true);
      });
    }

    wf.bodyInput.addEventListener("input", function () {
      renderWhatsappBubble(true);
    });

    [wf.catSelect, wf.headerInput, wf.footerInput, wf.btnLabelInput, wf.btnUrlInput].forEach(function (inp) {
      if (!inp) return;
      var evt = inp.tagName === "SELECT" ? "change" : "input";
      inp.addEventListener(evt, function () {
        renderWhatsappBubble(false);
      });
    });

    if (wf.copyFormattedBtn) {
      wf.copyFormattedBtn.addEventListener("click", function () {
        var headerTxt = (wf.headerInput && wf.headerInput.value.trim()) || "";
        var bodyTxt = resolveBodyWithSamples(wf.bodyInput.value || "");
        var footerTxt = (wf.footerInput && wf.footerInput.value.trim()) || "";
        var out = [];
        if (headerTxt) out.push("*" + headerTxt + "*");
        if (bodyTxt) out.push(bodyTxt);
        if (footerTxt) out.push("_" + footerTxt + "_");
        copyPlainText(out.join("\n\n"), wf.toast, "Formatted WhatsApp message copied!");
      });
    }

    if (wf.copyJsonBtn) {
      wf.copyJsonBtn.addEventListener("click", function () {
        var components = [];
        var headerTxt = (wf.headerInput && wf.headerInput.value.trim()) || "";
        var footerTxt = (wf.footerInput && wf.footerInput.value.trim()) || "";
        var btnTxt = (wf.btnLabelInput && wf.btnLabelInput.value.trim()) || "";
        var btnUrl = safeHttpUrl(wf.btnUrlInput && wf.btnUrlInput.value);

        if (headerTxt) components.push({ type: "HEADER", format: "TEXT", text: headerTxt });
        components.push({ type: "BODY", text: wf.bodyInput.value || "" });
        if (footerTxt) components.push({ type: "FOOTER", text: footerTxt });
        if (btnTxt && btnUrl) {
          components.push({ type: "BUTTONS", buttons: [{ type: "URL", text: btnTxt, url: btnUrl }] });
        }

        var payload = {
          category: (wf.catSelect && wf.catSelect.value) || "MARKETING",
          language: "en",
          components: components,
        };
        copyPlainText(JSON.stringify(payload, null, 2), wf.toast, "Meta Business API template JSON copied!");
      });
    }

    renderWhatsappBubble(true);
  }

  /* =========================================================
     4. WhatsApp Click-to-Chat Link Generator
     ========================================================= */
  var wlPhone = document.getElementById("wlPhoneInput");
  if (wlPhone) {
    var wl = {
      cc: document.getElementById("wlCountryCodeInput"),
      phone: wlPhone,
      presetBtns: document.querySelectorAll("[data-wl-preset]"),
      msg: document.getElementById("wlMessageInput"),
      alias: document.getElementById("wlAliasInput"),
      genBtn: document.getElementById("wlGenerateBtn"),
      shortResultBar: document.getElementById("wlShortResultBar"),
      shortUrlText: document.getElementById("wlShortUrlText"),
      copyShortBtn: document.getElementById("wlCopyShortBtn"),
      openChatBtn: document.getElementById("wlOpenChatBtn"),
      errBanner: document.getElementById("wlErrorBanner"),
      previewMsg: document.getElementById("wlPreviewMessage"),
      rawUrlPreview: document.getElementById("wlRawUrlPreview"),
      copyRawBtn: document.getElementById("wlCopyRawBtn"),
      copyHtmlBtn: document.getElementById("wlCopyHtmlBtn"),
      sendToQrBtn: document.getElementById("wlSendToQrBtn"),
      toast: document.getElementById("wlToast"),
      shortCache: {},
      activeShortUrl: "",
      debounceTimer: null,
    };

    function buildWaLink() {
      var cc = ((wl.cc && wl.cc.value) || "").replace(/\D+/g, "");
      var num = ((wl.phone && wl.phone.value) || "").replace(/\D+/g, "");
      if (!num) return "";
      var base = "https://wa.me/" + cc + num;
      var msg = (wl.msg && wl.msg.value.trim()) || "";
      return msg ? base + "?text=" + encodeURIComponent(msg) : base;
    }

    function renderWaLinkPreview() {
      var msgTxt = (wl.msg && wl.msg.value.trim()) || "Your pre-filled WhatsApp message appears here...";
      if (wl.previewMsg) wl.previewMsg.textContent = msgTxt;
      var rawUrl = buildWaLink();
      if (wl.rawUrlPreview) wl.rawUrlPreview.textContent = rawUrl || "Enter your WhatsApp phone number above.";
      if (wl.openChatBtn && rawUrl) {
        wl.openChatBtn.setAttribute("href", wl.activeShortUrl || rawUrl);
      }
    }

    function requestWaShortLink(showFeedback) {
      clearTimeout(wl.debounceTimer);
      var rawUrl = buildWaLink();
      if (!rawUrl) {
        if (showFeedback && wl.errBanner) {
          wl.errBanner.textContent = "Please enter a valid WhatsApp phone number.";
          wl.errBanner.classList.add("visible");
        }
        return;
      }

      var alias = (wl.alias && wl.alias.value.trim()) || "";
      var key = rawUrl + "|" + alias;
      if (wl.shortCache[key]) {
        wl.activeShortUrl = wl.shortCache[key];
        if (wl.shortUrlText) wl.shortUrlText.textContent = wl.activeShortUrl;
        if (wl.shortResultBar) wl.shortResultBar.classList.add("visible");
        if (wl.openChatBtn) wl.openChatBtn.setAttribute("href", wl.activeShortUrl);
        return;
      }

      if (wl.errBanner) {
        wl.errBanner.textContent = "";
        wl.errBanner.classList.remove("visible");
      }

      if (wl.genBtn) {
        wl.genBtn.disabled = true;
        wl.genBtn.querySelector("span").textContent = "Shortening…";
      }

      shortenUrlRequest(rawUrl, alias)
        .then(function (resp) {
          if (resp.ok && resp.data && resp.data.status === "success" && resp.data.short_url) {
            wl.activeShortUrl = resp.data.short_url;
            wl.shortCache[key] = wl.activeShortUrl;
            if (wl.shortUrlText) wl.shortUrlText.textContent = wl.activeShortUrl;
            if (wl.shortResultBar) wl.shortResultBar.classList.add("visible");
            if (wl.openChatBtn) wl.openChatBtn.setAttribute("href", wl.activeShortUrl);
            if (showFeedback) showToast(wl.toast, "Short WhatsApp link ready!");
          } else if (wl.errBanner) {
            wl.errBanner.textContent = (resp.data && resp.data.msg) || "Could not create short link.";
            wl.errBanner.classList.add("visible");
          }
        })
        .catch(function () {
          if (wl.errBanner) {
            wl.errBanner.textContent = "Network error while creating short link.";
            wl.errBanner.classList.add("visible");
          }
        })
        .finally(function () {
          if (wl.genBtn) {
            wl.genBtn.disabled = false;
            wl.genBtn.querySelector("span").textContent = "Generate Short Link";
          }
        });
    }

    wl.presetBtns.forEach(function (btn) {
      btn.addEventListener("click", function () {
        wl.presetBtns.forEach(function (b) {
          b.classList.toggle("active", b === btn);
        });
        if (wl.msg) wl.msg.value = btn.dataset.wlPreset || "";
        wl.activeShortUrl = "";
        renderWaLinkPreview();
        clearTimeout(wl.debounceTimer);
        wl.debounceTimer = setTimeout(function () {
          requestWaShortLink(false);
        }, 550);
      });
    });

    [wl.cc, wl.phone, wl.msg, wl.alias].forEach(function (inp) {
      if (!inp) return;
      inp.addEventListener("input", function () {
        wl.activeShortUrl = "";
        if (wl.shortResultBar) wl.shortResultBar.classList.remove("visible");
        renderWaLinkPreview();
        clearTimeout(wl.debounceTimer);
        wl.debounceTimer = setTimeout(function () {
          requestWaShortLink(false);
        }, 750);
      });
    });

    if (wl.genBtn) {
      wl.genBtn.addEventListener("click", function () {
        requestWaShortLink(true);
      });
    }

    if (wl.copyShortBtn) {
      wl.copyShortBtn.addEventListener("click", function () {
        if (wl.activeShortUrl) copyPlainText(wl.activeShortUrl, wl.toast, "Short WhatsApp link copied!");
      });
    }

    if (wl.copyRawBtn) {
      wl.copyRawBtn.addEventListener("click", function () {
        var raw = buildWaLink();
        if (raw) copyPlainText(raw, wl.toast, "WhatsApp link copied!");
      });
    }

    if (wl.copyHtmlBtn) {
      wl.copyHtmlBtn.addEventListener("click", function () {
        var link = wl.activeShortUrl || buildWaLink();
        if (!link) return;
        var snippet =
          '<a href="' +
          escapeHtml(link) +
          '" target="_blank" rel="noopener noreferrer" style="display:inline-flex;align-items:center;gap:8px;background:#25D366;color:#ffffff;padding:12px 20px;border-radius:999px;font-family:sans-serif;font-weight:600;text-decoration:none;">Chat on WhatsApp</a>';
        copyPlainText(snippet, wl.toast, "HTML WhatsApp button snippet copied!");
      });
    }

    if (wl.sendToQrBtn) {
      wl.sendToQrBtn.addEventListener("click", function (e) {
        var raw = buildWaLink();
        if (!raw) return;
        e.preventDefault();
        var params = new URLSearchParams();
        params.set("url", raw);
        params.set("cta", "Chat on WhatsApp");
        if (wl.activeShortUrl) params.set("short_url", wl.activeShortUrl);
        window.location.href = "/tools/qr-code-generator/?" + params.toString();
      });
    }

    renderWaLinkPreview();
    requestWaShortLink(false);
  }

  /* =========================================================
     5. Dedicated URL Shortener Tool
     ========================================================= */
  var usLongInput = document.getElementById("usLongUrlInput");
  if (usLongInput) {
    var HISTORY_KEY = "aleya_short_links_v1";
    var us = {
      longInput: usLongInput,
      aliasInput: document.getElementById("usAliasInput"),
      pasteBtn: document.getElementById("usPasteBtn"),
      shortenBtn: document.getElementById("usShortenBtn"),
      errBanner: document.getElementById("usErrorBanner"),
      historyList: document.getElementById("usHistoryList"),
      savingsBadge: document.getElementById("usSavingsBadge"),
      shortDisplay: document.getElementById("usShortUrlDisplay"),
      longPreview: document.getElementById("usLongPreview"),
      copyBtn: document.getElementById("usCopyBtn"),
      openBtn: document.getElementById("usOpenBtn"),
      sendToQrBtn: document.getElementById("usSendToQrBtn"),
      toast: document.getElementById("usToast"),
      activeShortUrl: "",
      activeLongUrl: "",
    };

    function loadHistory() {
      try {
        var raw = localStorage.getItem(HISTORY_KEY);
        var parsed = raw ? JSON.parse(raw) : [];
        return Array.isArray(parsed) ? parsed : [];
      } catch (e) {
        return [];
      }
    }

    function saveHistory(shortUrl, longUrl) {
      var list = loadHistory().filter(function (item) {
        return item && item.shortUrl !== shortUrl;
      });
      list.unshift({ shortUrl: shortUrl, longUrl: longUrl });
      if (list.length > 8) list = list.slice(0, 8);
      try {
        localStorage.setItem(HISTORY_KEY, JSON.stringify(list));
      } catch (e) {
        // Ignore quota errors
      }
      renderHistory();
    }

    function renderHistory() {
      if (!us.historyList) return;
      var list = loadHistory();
      us.historyList.innerHTML = "";
      if (!list.length) {
        var hint = document.createElement("p");
        hint.className = "qr-field-hint";
        hint.textContent = "Your recently shortened links will appear here.";
        us.historyList.appendChild(hint);
        return;
      }

      list.forEach(function (item) {
        var row = document.createElement("div");
        row.className = "us-history-item";

        var urls = document.createElement("div");
        urls.className = "us-history-urls";
        var strong = document.createElement("strong");
        strong.textContent = item.shortUrl;
        var span = document.createElement("span");
        span.textContent = item.longUrl;
        urls.appendChild(strong);
        urls.appendChild(span);

        var actions = document.createElement("div");
        actions.className = "us-history-actions";

        var copyBtn = document.createElement("button");
        copyBtn.type = "button";
        copyBtn.className = "qr-mini-btn";
        copyBtn.textContent = "Copy";
        copyBtn.addEventListener("click", function () {
          copyPlainText(item.shortUrl, us.toast, "Copied " + item.shortUrl);
        });

        var openLink = document.createElement("a");
        openLink.href = item.shortUrl;
        openLink.target = "_blank";
        openLink.rel = "noopener noreferrer";
        openLink.className = "qr-mini-btn";
        openLink.setAttribute("aria-label", "Open short link");
        var icon = document.createElement("i");
        icon.className = "fas fa-arrow-up-right-from-square";
        openLink.appendChild(icon);

        actions.appendChild(copyBtn);
        actions.appendChild(openLink);
        row.appendChild(urls);
        row.appendChild(actions);
        us.historyList.appendChild(row);
      });
    }

    function executeShorten(showFeedback) {
      var normalized = safeHttpUrl(us.longInput.value);
      if (!normalized) {
        if (showFeedback && us.errBanner) {
          us.errBanner.textContent = "Please enter a valid destination URL (e.g. https://aleya.in).";
          us.errBanner.classList.add("visible");
        }
        return;
      }

      var alias = (us.aliasInput && us.aliasInput.value.trim()) || "";
      if (us.errBanner) {
        us.errBanner.textContent = "";
        us.errBanner.classList.remove("visible");
      }

      if (us.shortenBtn) {
        us.shortenBtn.disabled = true;
        us.shortenBtn.querySelector("span").textContent = "Shortening…";
      }

      shortenUrlRequest(normalized, alias)
        .then(function (resp) {
          if (resp.ok && resp.data && resp.data.status === "success" && resp.data.short_url) {
            us.activeShortUrl = resp.data.short_url;
            us.activeLongUrl = resp.data.long_url || normalized;

            if (us.shortDisplay) us.shortDisplay.textContent = us.activeShortUrl;
            if (us.longPreview) us.longPreview.textContent = "Redirects to: " + us.activeLongUrl;
            if (us.openBtn) us.openBtn.setAttribute("href", us.activeShortUrl);

            if (us.savingsBadge) {
              var saved = Math.max(0, Math.round((1 - us.activeShortUrl.length / us.activeLongUrl.length) * 100));
              us.savingsBadge.textContent = saved > 0 ? "Saved " + saved + "% length" : "301 Redirect";
            }

            saveHistory(us.activeShortUrl, us.activeLongUrl);
            if (showFeedback) showToast(us.toast, "Short URL ready: " + us.activeShortUrl);
          } else if (us.errBanner) {
            us.errBanner.textContent = (resp.data && resp.data.msg) || "Could not shorten URL.";
            us.errBanner.classList.add("visible");
          }
        })
        .catch(function () {
          if (us.errBanner) {
            us.errBanner.textContent = "Network error while reaching shortener service.";
            us.errBanner.classList.add("visible");
          }
        })
        .finally(function () {
          if (us.shortenBtn) {
            us.shortenBtn.disabled = false;
            us.shortenBtn.querySelector("span").textContent = "Shorten URL";
          }
        });
    }

    if (us.pasteBtn) {
      us.pasteBtn.addEventListener("click", function () {
        if (navigator.clipboard && navigator.clipboard.readText) {
          navigator.clipboard
            .readText()
            .then(function (txt) {
              if (txt) {
                us.longInput.value = txt.trim();
                us.longInput.focus();
              }
            })
            .catch(function () {
              us.longInput.focus();
            });
        } else {
          us.longInput.focus();
        }
      });
    }

    if (us.shortenBtn) {
      us.shortenBtn.addEventListener("click", function () {
        executeShorten(true);
      });
    }

    if (us.copyBtn) {
      us.copyBtn.addEventListener("click", function () {
        if (us.activeShortUrl) {
          copyPlainText(us.activeShortUrl, us.toast, "Short link copied: " + us.activeShortUrl);
        }
      });
    }

    if (us.sendToQrBtn) {
      us.sendToQrBtn.addEventListener("click", function (e) {
        if (!us.activeLongUrl) return;
        e.preventDefault();
        var params = new URLSearchParams();
        params.set("url", us.activeLongUrl);
        params.set("cta", "Scan Link");
        if (us.activeShortUrl) params.set("short_url", us.activeShortUrl);
        window.location.href = "/tools/qr-code-generator/?" + params.toString();
      });
    }

    renderHistory();
    executeShorten(false);
  }
});
