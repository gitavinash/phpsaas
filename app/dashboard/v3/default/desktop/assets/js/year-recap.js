/**
 * Universal Dashboard Year Recap ("Web Story") Controller (V1, V2 & V3)
 * Module: app/dashboard/v3/default/desktop/assets/js/year-recap.js
 */
(function (window, document) {
  "use strict";

  const API_ENDPOINT = "/api/v3/dashboard/year-recap/";
  const STORAGE_EXPAND_KEY = "isw_yr_strip_expanded";
  const DEFAULT_YEAR = new Date().getFullYear();

  const PAUSE_SVG =
    '<svg class="yr-svg-icon" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><rect x="6" y="5" width="4" height="14" rx="1"/><rect x="14" y="5" width="4" height="14" rx="1"/></svg>';
  const PLAY_SVG =
    '<svg class="yr-svg-icon" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5.14v14l11-7-11-7z"/></svg>';
  const SHARE_SVG =
    '<svg class="yr-svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/></svg>';
  const COPY_SVG =
    '<svg class="yr-svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>';
  const REPLAY_SVG =
    '<svg class="yr-svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"/></svg>';

  function getChapterIconSvg(slideId) {
    const id = String(slideId || "cover").toLowerCase();
    const map = {
      cover:
        '<svg class="yr-svg-icon" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2l2.1 5.9L20 10l-5.9 2.1L12 18l-2.1-5.9L4 10l5.9-2.1L12 2z"/></svg>',
      impact:
        '<svg class="yr-svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><polyline points="12 7 12 12 15 14"/></svg>',
      performance:
        '<svg class="yr-svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/></svg>',
      revenue:
        '<svg class="yr-svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>',
      "aleya-funnel":
        '<svg class="yr-svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>',
      "aleya-trips":
        '<svg class="yr-svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 2L11 13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>',
      rhythm:
        '<svg class="yr-svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>',
      engagement:
        '<svg class="yr-svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>',
      whatsapp:
        '<svg class="yr-svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>',
      channels:
        '<svg class="yr-svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="6"/><circle cx="12" cy="12" r="2"/></svg>',
      finale:
        '<svg class="yr-svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M4 22h16"/><path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"/><path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"/><path d="M18 2H6v7a6 6 0 0 0 12 0V2z"/></svg>',
    };
    return map[id] || map.cover;
  }

  const state = {
    year: DEFAULT_YEAR,
    cache: {},
    loading: false,
    activeIndex: 0,
    direction: "next",
    paused: false,
    slides: [],
    data: null,
    supportsDisplayTransition: undefined,
    fallbackTimer: null,
    countUpRaf: null,
    holdTimer: null,
    isHolding: false,
    wasPausedByHold: false,
    suppressTapClick: false,
    pointerStartX: null,
    pointerStartY: null,
    spaHooked: false,
    shareOpen: false,
    shareScope: "card",
    toastTimer: null,
    cachedCardIndex: -1,
    cachedCardFile: null,
    cachedSiteIconUrl: "",
    cachedSiteIconImg: null,
  };

  function bindSiteIconFallback(imgEl, fbEl) {
    if (!imgEl || !fbEl) return;
    if (imgEl.dataset.yrIconBound !== "1") {
      imgEl.dataset.yrIconBound = "1";
      imgEl.addEventListener("load", () => {
        imgEl.classList.remove("yr-is-hidden");
        fbEl.classList.add("yr-is-hidden");
      });
      imgEl.addEventListener("error", () => {
        imgEl.classList.add("yr-is-hidden");
        fbEl.classList.remove("yr-is-hidden");
      });
    }
    if (imgEl.complete && imgEl.getAttribute("src") && imgEl.naturalWidth === 0) {
      imgEl.classList.add("yr-is-hidden");
      fbEl.classList.remove("yr-is-hidden");
    }
  }

  function preloadCanvasSiteIcon(url) {
    if (!url || state.cachedSiteIconUrl === url) return;
    state.cachedSiteIconUrl = url;
    state.cachedSiteIconImg = null;
    try {
      const img = new window.Image();
      img.crossOrigin = "anonymous";
      img.onload = () => {
        state.cachedSiteIconImg = img;
      };
      img.onerror = () => {
        state.cachedSiteIconImg = null;
      };
      img.src = url;
    } catch (e) {
      state.cachedSiteIconImg = null;
    }
  }

  function syncSiteIcons(siteIconUrl) {
    const pairs = [
      ["yrHeadIconImg", "yrHeadIconFallback"],
      ["yrStripAvatarImg", "yrStripAvatarFallback"],
      ["yrPublicFallbackImg", "yrPublicFallbackFallback"],
    ];
    pairs.forEach(([imgId, fbId]) => {
      const imgEl = document.getElementById(imgId);
      const fbEl = document.getElementById(fbId);
      if (!imgEl || !fbEl) return;
      bindSiteIconFallback(imgEl, fbEl);
      if (siteIconUrl) {
        if (imgEl.getAttribute("src") !== siteIconUrl) {
          imgEl.setAttribute("src", siteIconUrl);
        }
        imgEl.classList.remove("yr-is-hidden");
        fbEl.classList.add("yr-is-hidden");
      }
    });
    if (siteIconUrl) {
      preloadCanvasSiteIcon(siteIconUrl);
    }
  }

  function isRecapAllowedInDom() {
    return Boolean(
      document.getElementById("yrDashboardStrip") ||
        document.getElementById("yrStoryDialog") ||
        document.getElementById("yrOpenStoryBtn")
    );
  }

  function escapeHtml(str) {
    return String(str ?? "")
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;")
      .replace(/'/g, "&#39;");
  }

  function quantizeStep5(pct) {
    return Math.max(5, Math.min(100, Math.round(pct / 5) * 5));
  }

  function canTransitionDisplay() {
    if (state.supportsDisplayTransition !== undefined) {
      return state.supportsDisplayTransition;
    }
    if (
      !window.CSS ||
      typeof window.CSS.supports !== "function" ||
      !window.CSS.supports("transition-behavior", "allow-discrete") ||
      !document.body
    ) {
      state.supportsDisplayTransition = false;
      return false;
    }
    const probe = document.createElement("div");
    probe.style.cssText =
      "transition: display 1s allow-discrete !important; display: block;";
    document.body.appendChild(probe);
    window.getComputedStyle(probe).display;
    probe.style.display = "none";
    state.supportsDisplayTransition =
      window.getComputedStyle(probe).display === "block";
    probe.remove();
    return state.supportsDisplayTransition;
  }

  function supportsTopLayerExit() {
    return (
      window.CSS &&
      typeof window.CSS.supports === "function" &&
      window.CSS.supports("overlay", "auto") &&
      canTransitionDisplay()
    );
  }

  function getDialogEl() {
    return document.getElementById("yrStoryDialog");
  }

  function getStageEl() {
    return document.getElementById("yrStoryStage");
  }

  function clearFallbackTimer() {
    if (state.fallbackTimer) {
      clearTimeout(state.fallbackTimer);
      state.fallbackTimer = null;
    }
  }

  async function closeTopLayer(dialog) {
    closeShareSheet();
    if (!dialog || !dialog.open) return;
    clearFallbackTimer();
    if (!supportsTopLayerExit()) {
      dialog.setAttribute("data-closing", "");
      const animations =
        typeof dialog.getAnimations === "function"
          ? dialog.getAnimations({ subtree: true })
          : [];
      if (animations.length > 0) {
        await Promise.race([
          Promise.allSettled(animations.map((a) => a.finished)),
          new Promise((resolve) => setTimeout(resolve, 450)),
        ]);
      }
      if (!dialog.hasAttribute("data-closing")) return;
      dialog.removeAttribute("data-closing");
    }
    dialog.close();
  }

  function scheduleReducedMotionFallback() {
    clearFallbackTimer();
    const prefersReduced =
      window.matchMedia &&
      window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    if (!prefersReduced || state.paused) return;
    if (state.activeIndex >= state.slides.length - 1) return;
    state.fallbackTimer = setTimeout(() => {
      if (!state.paused && state.activeIndex < state.slides.length - 1) {
        goToSlide(state.activeIndex + 1);
      }
    }, 6500);
  }

  async function fetchRecapData(year) {
    const targetYear = Number(year) || DEFAULT_YEAR;
    if (state.cache[targetYear]) {
      return state.cache[targetYear];
    }

    const res = await fetch(
      `${API_ENDPOINT}?year=${encodeURIComponent(String(targetYear))}`,
      {
        method: "GET",
        credentials: "same-origin",
        headers: {
          Accept: "application/json",
          "X-Requested-With": "XMLHttpRequest",
        },
      }
    );

    let payload = null;
    try {
      payload = await res.json();
    } catch (e) {
      payload = null;
    }

    if (!res.ok || !payload || payload.status !== "success" || !payload.data) {
      throw new Error(
        (payload && (payload.message || payload.msg)) ||
          "Unable to load year recap."
      );
    }

    state.cache[targetYear] = payload.data;
    return payload.data;
  }

  function hydrateDashboardStrip(data) {
    const strip = document.getElementById("yrDashboardStrip");
    if (!strip || !data) return;

    const titleEl = document.getElementById("yrStripTitle");
    const subEl = document.getElementById("yrStripSubtitle");
    const ringsEl = document.getElementById("yrChapterRings");
    const chipsWrap = document.getElementById("yrStripHighlights");

    if (titleEl) {
      titleEl.textContent = `${data.year} Business Recap`;
    }
    if (subEl && data.persona) {
      subEl.textContent = `${data.persona.title} — ${data.persona.subtitle}`;
    }
    if (data.site_icon) {
      syncSiteIcons(data.site_icon);
    }

    const hl = data.highlights || {};
    if (chipsWrap && Array.isArray(hl.chips) && hl.chips.length) {
      chipsWrap.innerHTML = hl.chips
        .map(
          (chip) => `
            <div class="yr-highlight-chip">
              <span class="yr-highlight-chip-label">${escapeHtml(chip.label || "")}</span>
              <strong class="yr-highlight-chip-val">${escapeHtml(chip.value || "--")}</strong>
            </div>
          `
        )
        .join("");
    }

    if (ringsEl && Array.isArray(data.slides)) {
      ringsEl.innerHTML = data.slides
        .map((slide, idx) => {
          const iconSvg = getChapterIconSvg(slide.id);
          const chapter = escapeHtml(slide.chapter || `Slide ${idx + 1}`);
          return `
            <button type="button" class="yr-ring-item" data-yr-open data-yr-slide="${idx}" aria-label="Jump to ${chapter}">
              <span class="yr-ring-circle">
                <span class="yr-ring-core" aria-hidden="true">${iconSvg}</span>
              </span>
              <span class="yr-ring-label">${chapter}</span>
            </button>
          `;
        })
        .join("");
    }
  }

  function initDashboardStrip() {
    const strip = document.getElementById("yrDashboardStrip");
    if (!strip) return;

    try {
      if (window.localStorage.getItem(STORAGE_EXPAND_KEY) === "1") {
        strip.classList.remove("is-collapsed");
      } else {
        strip.classList.add("is-collapsed");
      }
    } catch (e) {
      strip.classList.add("is-collapsed");
    }

    fetchRecapData(state.year)
      .then((data) => {
        state.data = data;
        state.slides = Array.isArray(data.slides) ? data.slides : [];
        hydrateDashboardStrip(data);
      })
      .catch(() => {
        // Keep strip graceful if API is temporarily unavailable
      });
  }

  function renderProgressTrack() {
    const track = document.getElementById("yrProgressTrack");
    if (!track) return;

    track.innerHTML = state.slides
      .map((_, idx) => {
        let cls = "yr-progress-seg";
        if (idx < state.activeIndex) cls += " is-done";
        else if (idx === state.activeIndex) cls += " is-active";
        return `
          <div class="${cls}" data-yr-jump="${idx}" role="button" tabindex="0" aria-label="Go to slide ${idx + 1}">
            <div class="yr-progress-fill"></div>
          </div>
        `;
      })
      .join("");
  }

  function renderChartHtml(chart) {
    if (!chart) return "";

    if (chart.type === "bars" && Array.isArray(chart.values)) {
      const vals = chart.values.map((v) => Number(v) || 0);
      const labels = Array.isArray(chart.labels) ? chart.labels : [];
      const maxVal = Math.max(1, ...vals);
      let peakIdx = -1;
      let peakNum = 0;
      vals.forEach((v, i) => {
        if (v > peakNum) {
          peakNum = v;
          peakIdx = i;
        }
      });

      const colsHtml = vals
        .map((val, idx) => {
          const pct = val > 0 ? Math.max(8, (val / maxVal) * 100) : 5;
          const step = quantizeStep5(pct);
          const isPeak = idx === peakIdx && peakNum > 0;
          const lbl = escapeHtml((labels[idx] || "").slice(0, 1));
          const titleText = escapeHtml(
            `${labels[idx] || ""}: ${val.toLocaleString("en-IN")}`
          );
          return `
            <div class="yr-bar-col ${isPeak ? "is-peak" : ""}" title="${titleText}">
              <div class="yr-bar-fill yr-h-${step}"></div>
              <span class="yr-bar-lbl">${lbl}</span>
            </div>
          `;
        })
        .join("");

      return `<div class="yr-mini-bars" aria-hidden="true">${colsHtml}</div>`;
    }

    if (chart.type === "progress" && Array.isArray(chart.items)) {
      const rows = chart.items
        .map((item) => {
          const step = quantizeStep5(Number(item.pct) || 5);
          return `
            <div class="yr-channel-row">
              <div class="yr-channel-top">
                <span>${escapeHtml(item.name)}</span>
                <span>${escapeHtml(item.pct)}% (${Number(item.count || 0).toLocaleString("en-IN")})</span>
              </div>
              <div class="yr-channel-track">
                <div class="yr-channel-bar yr-w-${step}"></div>
              </div>
            </div>
          `;
        })
        .join("");
      return `<div class="yr-channel-list">${rows}</div>`;
    }

    if (chart.type === "funnel" && Array.isArray(chart.items)) {
      const rows = chart.items
        .map((item) => {
          const step = quantizeStep5(Number(item.pct) || 5);
          return `
            <div class="yr-funnel-row">
              <div class="yr-funnel-top">
                <span>${escapeHtml(item.label)}</span>
                <span class="yr-funnel-meta">${Number(item.count || 0).toLocaleString("en-IN")} (${escapeHtml(item.pct)}%)</span>
              </div>
              <div class="yr-funnel-track">
                <div class="yr-funnel-bar yr-w-${step}"></div>
              </div>
            </div>
          `;
        })
        .join("");
      return `<div class="yr-funnel-list">${rows}</div>`;
    }

    return "";
  }

  function animateHeroCountUp(el, rawText) {
    if (state.countUpRaf) {
      cancelAnimationFrame(state.countUpRaf);
      state.countUpRaf = null;
    }
    if (!el || !rawText) return;
    const prefersReduced =
      window.matchMedia &&
      window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    if (prefersReduced) {
      el.textContent = rawText;
      return;
    }

    const match = String(rawText).match(/^([₹+-]?\s*)([\d,]+(?:\.\d+)?)(.*)$/);
    if (!match) {
      el.textContent = rawText;
      return;
    }

    const prefix = match[1] || "";
    const numStr = match[2] || "0";
    const suffix = match[3] || "";
    const target = parseFloat(numStr.replace(/,/g, ""));
    if (!Number.isFinite(target) || target <= 0) {
      el.textContent = rawText;
      return;
    }

    const decimals = numStr.indexOf(".") !== -1 ? numStr.split(".")[1].length : 0;
    const duration = 560;
    const startTime = performance.now();

    function step(now) {
      const progress = Math.min(1, (now - startTime) / duration);
      const eased = 1 - Math.pow(1 - progress, 3);
      const current = target * eased;
      if (progress >= 1) {
        el.textContent = rawText;
        state.countUpRaf = null;
        return;
      }
      const formatted =
        decimals > 0
          ? current.toFixed(decimals)
          : Math.round(current).toLocaleString("en-IN");
      el.textContent = `${prefix}${formatted}${suffix}`;
      state.countUpRaf = requestAnimationFrame(step);
    }

    state.countUpRaf = requestAnimationFrame(step);
  }

  function updatePauseIcon() {
    const pauseBtn = document.querySelector("[data-yr-pause]");
    if (!pauseBtn) return;
    pauseBtn.innerHTML = state.paused ? PLAY_SVG : PAUSE_SVG;
    pauseBtn.setAttribute(
      "aria-label",
      state.paused ? "Resume story" : "Pause story"
    );
  }

  function renderActiveSlide() {
    const stage = getStageEl();
    const viewport = document.getElementById("yrSlideViewport");
    const counterEl = document.getElementById("yrSlideCounter");
    const prevBtn = document.getElementById("yrDesktopPrevBtn");
    const nextBtn = document.getElementById("yrDesktopNextBtn");
    const headTitle = document.getElementById("yrStoryTitle");
    const headSub = document.getElementById("yrStoryHeadSub");

    if (!stage || !viewport || !state.slides.length) return;

    const slide = state.slides[state.activeIndex];
    stage.setAttribute("data-theme", slide.theme || "cosmic");
    stage.classList.toggle("is-paused", state.paused);

    if (headTitle && state.data) {
      headTitle.textContent = `${state.data.site_name} • ${state.data.year}`;
    }
    if (state.data && state.data.site_icon) {
      syncSiteIcons(state.data.site_icon);
    }
    if (headSub && state.data) {
      headSub.textContent = `${state.data.app_title} • ${slide.emoji || "✨"} ${slide.chapter || "Recap"}`;
    }

    if (counterEl) {
      counterEl.textContent = `${state.activeIndex + 1} / ${state.slides.length}`;
    }
    if (prevBtn) prevBtn.disabled = state.activeIndex === 0;
    if (nextBtn) nextBtn.disabled = state.activeIndex >= state.slides.length - 1;

    renderProgressTrack();

    const deltaHtml = slide.delta
      ? `<div class="yr-delta-pill yr-stagger-3 is-${escapeHtml(slide.deltaType || "info")}">
           <span>${escapeHtml(slide.delta)}</span>
         </div>`
      : "";

    const statsHtml =
      Array.isArray(slide.stats) && slide.stats.length
        ? `<div class="yr-stats-grid yr-stagger-4 ${slide.stats.length >= 4 ? "is-quad" : ""}">
             ${slide.stats
               .slice(0, 3)
               .map(
                 (st) => `
                   <div class="yr-stat-tile">
                     <span class="yr-stat-label">${escapeHtml(st.label)}</span>
                     <span class="yr-stat-val">${escapeHtml(st.value)}</span>
                   </div>
                 `
               )
               .join("")}
           </div>`
        : "";

    const finaleHtml = slide.isFinale
      ? `<div class="yr-finale-actions is-triple yr-stagger-4">
           <button type="button" class="yr-action-primary" data-yr-open-share="story">
             ${SHARE_SVG}
             <span>Share Story</span>
           </button>
           <button type="button" class="yr-action-secondary" data-yr-copy>
             ${COPY_SVG}
             <span>Copy</span>
           </button>
           <button type="button" class="yr-action-secondary" data-yr-replay>
             ${REPLAY_SVG}
             <span>Replay</span>
           </button>
         </div>`
      : "";

    const chartHtml = renderChartHtml(slide.chart);
    const rawHero = String(slide.heroValue || "");
    const isNumericHero = /^[₹+-]?\s*\d/.test(rawHero);
    let heroSizeClass = "";
    if (!isNumericHero && rawHero.length > 14) {
      heroSizeClass = "is-text-lg";
    } else if (!isNumericHero && rawHero.length > 7) {
      heroSizeClass = "is-text-md";
    }

    viewport.innerHTML = `
      <div class="yr-slide-animate" data-dir="${escapeHtml(state.direction || "next")}">
        <div class="yr-emoji-hero" aria-hidden="true">${escapeHtml(slide.emoji || "✨")}</div>
        <span class="yr-slide-eyebrow yr-stagger-1">${escapeHtml(slide.eyebrow || "")}</span>
        <h2 class="yr-slide-title yr-stagger-1">${escapeHtml(slide.title || "")}</h2>
        <div class="yr-hero-block yr-stagger-2">
          <div class="yr-hero-value ${heroSizeClass}" id="yrHeroCountEl">${escapeHtml(rawHero)}</div>
          <div class="yr-hero-unit">${escapeHtml(slide.heroUnit || "")}</div>
        </div>
        ${deltaHtml}
        <p class="yr-slide-subtitle yr-stagger-3">${escapeHtml(slide.subtitle || "")}</p>
        ${chartHtml ? `<div class="yr-stagger-3">${chartHtml}</div>` : ""}
        ${statsHtml}
        ${finaleHtml}
      </div>
    `;

    animateHeroCountUp(
      document.getElementById("yrHeroCountEl"),
      slide.heroValue || ""
    );

    updatePauseIcon();
    scheduleReducedMotionFallback();
    precacheMobileCard();
  }

  function goToSlide(index) {
    if (!state.slides.length) return;
    const bounded = Math.max(0, Math.min(state.slides.length - 1, index));
    state.direction = bounded < state.activeIndex ? "prev" : "next";
    state.activeIndex = bounded;
    renderActiveSlide();
  }

  function populateYearSelect(data) {
    const selectEl = document.getElementById("yrYearSelect");
    if (!selectEl || !data || !Array.isArray(data.available_years)) return;
    selectEl.innerHTML = data.available_years
      .map(
        (yr) =>
          `<option value="${Number(yr)}" ${Number(yr) === Number(data.year) ? "selected" : ""}>${Number(yr)}</option>`
      )
      .join("");
  }

  function showLoadingState() {
    const viewport = document.getElementById("yrSlideViewport");
    if (!viewport) return;
    viewport.innerHTML = `
      <div class="yr-story-loading">
        <div class="yr-spinner" aria-hidden="true"></div>
        <p class="yr-slide-subtitle">Generating your ${state.year} Web Story from stored workspace metrics...</p>
      </div>
    `;
  }

  function openStoryModal(startIndex, targetYear) {
    const dialog = getDialogEl();
    if (!dialog) return;

    state.activeIndex = Number.isFinite(startIndex) ? startIndex : 0;
    state.direction = "next";
    state.paused = false;
    if (targetYear) {
      state.year = Number(targetYear);
    }

    if (!dialog.open && typeof dialog.showModal === "function") {
      dialog.showModal();
    }

    if (state.cache[state.year]) {
      state.data = state.cache[state.year];
      state.slides = state.data.slides || [];
      populateYearSelect(state.data);
      if (state.activeIndex >= state.slides.length) {
        state.activeIndex = 0;
      }
      renderActiveSlide();
      return;
    }

    showLoadingState();
    fetchRecapData(state.year)
      .then((data) => {
        state.data = data;
        state.slides = Array.isArray(data.slides) ? data.slides : [];
        populateYearSelect(data);
        hydrateDashboardStrip(data);
        if (state.activeIndex >= state.slides.length) {
          state.activeIndex = 0;
        }
        renderActiveSlide();
      })
      .catch((err) => {
        const viewport = document.getElementById("yrSlideViewport");
        if (viewport) {
          viewport.innerHTML = `
            <div class="yr-story-loading">
              <h2 class="yr-slide-title">Recap Unavailable</h2>
              <p class="yr-slide-subtitle">${escapeHtml(err.message)}</p>
              <button type="button" class="yr-action-primary" data-yr-close>Close</button>
            </div>
          `;
        }
      });
  }

  function togglePause(forceState) {
    const stage = getStageEl();
    state.paused = typeof forceState === "boolean" ? forceState : !state.paused;
    if (stage) {
      stage.classList.toggle("is-paused", state.paused);
    }
    updatePauseIcon();
    if (state.paused) {
      clearFallbackTimer();
    } else {
      scheduleReducedMotionFallback();
    }
  }

  function showStoryToast(message) {
    const toastEl = document.getElementById("yrStoryToast");
    if (!toastEl || !message) return;
    if (state.toastTimer) {
      clearTimeout(state.toastTimer);
      state.toastTimer = null;
    }
    toastEl.textContent = message;
    toastEl.hidden = false;
    state.toastTimer = setTimeout(() => {
      toastEl.hidden = true;
    }, 2800);
  }

  function copyTextToClipboard(text) {
    if (!text) return Promise.resolve(false);
    if (
      navigator.clipboard &&
      typeof navigator.clipboard.writeText === "function"
    ) {
      return navigator.clipboard
        .writeText(text)
        .then(() => true)
        .catch(() => false);
    }
    const ta = document.createElement("textarea");
    ta.value = text;
    document.body.appendChild(ta);
    ta.select();
    let ok = false;
    try {
      ok = document.execCommand("copy");
    } catch (e) {
      ok = false;
    }
    ta.remove();
    return Promise.resolve(ok);
  }

  function getShareFooterCaption() {
    const meta = (state.data && state.data.share_meta) || {};
    if (meta.footer_caption) {
      return meta.footer_caption;
    }
    const appTitle = (state.data && state.data.app_title) || "App";
    const creditName = meta.credit_name || "Blumox Technologies";
    const creditUrl = meta.credit_url || "https://blumox.com";
    const intro =
      meta.product_intro ||
      `${appTitle} automates CRM, operations & customer experiences.`;
    return (
      `✨ Powered by ${appTitle} (${creditName}) — ${intro}\n\n` +
      `🌐 ${creditName}: ${creditUrl}`
    );
  }

  function buildShareDescription(scope) {
    if (scope === "story") {
      const finale =
        state.slides.find((s) => s.isFinale) ||
        state.slides[state.slides.length - 1];
      if (finale && finale.shareText) {
        return finale.shareText;
      }
    }

    const slide = state.slides[state.activeIndex];
    if (slide && slide.shareText) {
      return slide.shareText;
    }

    const d = state.data || {};
    const head = `${(slide && slide.emoji) || "✨"} ${
      d.site_name || "Workspace"
    } — ${state.year} ${(slide && slide.chapter) || "Recap"}`;
    const body = slide
      ? `📌 ${slide.title || ""}: ${slide.heroValue || ""} ${
          slide.heroUnit || ""
        }\n${slide.subtitle || ""}`
      : "";
    return `${head}\n${body}\n\n${getShareFooterCaption()}`.trim();
  }

  function getShareUrl(scope) {
    const d = state.data || {};
    const meta = d.share_meta || {};
    const basePublic = meta.public_story_url || meta.primary_url || window.location.href;
    if (scope === "card" && state.activeIndex > 0 && meta.public_story_url) {
      const sep = meta.public_story_url.indexOf("?") >= 0 ? "&" : "?";
      return `${meta.public_story_url}${sep}slide=${state.activeIndex}`;
    }
    return basePublic;
  }

  function isPublicUrlView() {
    return Boolean(document.body && document.body.hasAttribute("data-yr-public"));
  }

  function isMobileDevice() {
    const ua = (navigator.userAgent || "").toLowerCase();
    const isMobileUa =
      /android|iphone|ipad|ipod|blackberry|iemobile|opera mini|mobile/i.test(
        ua
      );
    const hasTouch =
      (window.matchMedia && window.matchMedia("(pointer: coarse)").matches) ||
      (typeof navigator.maxTouchPoints === "number" &&
        navigator.maxTouchPoints > 1 &&
        window.innerWidth <= 1024);
    const narrowViewport =
      window.matchMedia && window.matchMedia("(max-width: 768px)").matches;
    return Boolean(isMobileUa || hasTouch || narrowViewport);
  }

  function precacheMobileCard() {
    if (!isMobileDevice()) return;
    if (!navigator.share || typeof navigator.canShare !== "function") return;
    const targetIdx = state.activeIndex;
    const targetScope = resolveDefaultShareScope("");
    const d = state.data || {};
    const slug = (d.site_name || "recap")
      .toLowerCase()
      .replace(/[^a-z0-9]+/g, "-");
    const fileName = `${slug}-${state.year}-${
      targetScope === "story" ? "story" : `card-${targetIdx + 1}`
    }.png`;
    renderStoryCardCanvas(targetScope)
      .then((blob) => {
        if (state.activeIndex === targetIdx) {
          state.cachedCardIndex = targetIdx;
          state.cachedCardFile = new File([blob], fileName, {
            type: "image/png",
          });
        }
      })
      .catch(() => {});
  }

  function refreshShareSheetUi() {
    const titleEl = document.getElementById("yrShareTitle");
    const subEl = document.getElementById("yrShareSub");
    const linkRow = document.getElementById("yrPublicLinkRow");
    const linkAnchor = document.getElementById("yrPublicLinkOpen");
    const linkTextEl = document.getElementById("yrPublicLinkText");
    const slide = state.slides[state.activeIndex] || {};
    const isStory = state.shareScope === "story";
    const shareUrl = getShareUrl(state.shareScope);

    if (titleEl) {
      titleEl.textContent = isStory
        ? `Share Entire ${state.year} Web Story`
        : "Share This Card";
    }
    if (subEl) {
      subEl.textContent = isStory
        ? "Share public Web Story link, social post or full view"
        : `${slide.chapter || "Milestone"} card • Ready for social & status`;
    }
    if (linkRow) {
      linkRow.classList.toggle("yr-is-hidden", !isStory || !shareUrl);
    }
    if (linkAnchor && shareUrl) {
      linkAnchor.href = shareUrl;
    }
    if (linkTextEl && shareUrl) {
      linkTextEl.textContent = shareUrl.replace(/^https?:\/\//i, "");
    }
  }

  function resolveDefaultShareScope(explicitScope) {
    if (explicitScope === "story" || explicitScope === "card") {
      return explicitScope;
    }
    const slide = state.slides[state.activeIndex] || {};
    if (state.activeIndex === 0 || slide.isFinale) {
      return "story";
    }
    return "card";
  }

  function openShareSheet(explicitScope) {
    if (!state.slides.length) return;
    const scope = resolveDefaultShareScope(explicitScope);
    state.shareScope = scope;

    // On mobile devices (both internal dashboards and public URLs), trigger native Android / iOS share sheet
    if (isMobileDevice() && typeof navigator.share === "function") {
      const d = state.data || {};
      const shareUrl = getShareUrl(scope);
      const shareText = buildShareDescription(scope);
      const shareTitle = `${d.site_name || "Workspace"} • ${state.year} Web Story`;
      togglePause(true);

      const payload = {
        title: shareTitle,
        text: shareText,
        url: shareUrl,
      };
      if (
        state.cachedCardIndex === state.activeIndex &&
        state.cachedCardFile &&
        typeof navigator.canShare === "function" &&
        navigator.canShare({ files: [state.cachedCardFile] })
      ) {
        payload.files = [state.cachedCardFile];
      }

      navigator.share(payload).catch((err) => {
        if (err && err.name === "AbortError") return;
        const dialog = getDialogEl();
        if (dialog && !dialog.open && typeof dialog.showModal === "function") {
          dialog.showModal();
          renderActiveSlide();
        }
        const sheet = document.getElementById("yrShareSheet");
        if (sheet) {
          state.shareOpen = true;
          refreshShareSheetUi();
          sheet.classList.add("is-open");
          sheet.setAttribute("aria-hidden", "false");
        }
      });
      return;
    }

    const dialog = getDialogEl();
    if (dialog && !dialog.open && typeof dialog.showModal === "function") {
      dialog.showModal();
      renderActiveSlide();
    }
    const sheet = document.getElementById("yrShareSheet");
    if (!sheet) return;
    state.shareOpen = true;
    togglePause(true);
    refreshShareSheetUi();
    sheet.classList.add("is-open");
    sheet.setAttribute("aria-hidden", "false");
  }

  function closeShareSheet() {
    const sheet = document.getElementById("yrShareSheet");
    state.shareOpen = false;
    if (sheet) {
      sheet.classList.remove("is-open");
      sheet.setAttribute("aria-hidden", "true");
    }
  }

  function drawRoundedRect(ctx, x, y, w, h, r) {
    const radius = Math.min(r, w / 2, h / 2);
    ctx.beginPath();
    ctx.moveTo(x + radius, y);
    ctx.lineTo(x + w - radius, y);
    ctx.quadraticCurveTo(x + w, y, x + w, y + radius);
    ctx.lineTo(x + w, y + h - radius);
    ctx.quadraticCurveTo(x + w, y + h, x + w - radius, y + h);
    ctx.lineTo(x + radius, y + h);
    ctx.quadraticCurveTo(x, y + h, x, y + h - radius);
    ctx.lineTo(x, y + radius);
    ctx.quadraticCurveTo(x, y, x + radius, y);
    ctx.closePath();
  }

  function wrapCanvasLines(ctx, text, maxWidth, maxLines) {
    const words = String(text || "").split(/\s+/).filter(Boolean);
    const lines = [];
    let current = "";
    for (let i = 0; i < words.length; i++) {
      const test = current ? `${current} ${words[i]}` : words[i];
      if (ctx.measureText(test).width <= maxWidth) {
        current = test;
      } else {
        if (current) lines.push(current);
        current = words[i];
        if (maxLines && lines.length >= maxLines - 1) {
          break;
        }
      }
    }
    if (current && (!maxLines || lines.length < maxLines)) {
      lines.push(current);
    }
    return lines;
  }

  function getCanvasThemePalette(theme) {
    const palettes = {
      cosmic: { c1: "#1e1b4b", c2: "#3b0764", c3: "#0f172a", orb1: "rgba(236,72,153,0.42)", orb2: "rgba(56,189,248,0.34)" },
      emerald: { c1: "#064e3b", c2: "#0f766e", c3: "#0f172a", orb1: "rgba(52,211,153,0.4)", orb2: "rgba(14,165,233,0.32)" },
      amber: { c1: "#451a03", c2: "#9a3412", c3: "#1e1b4b", orb1: "rgba(251,191,36,0.42)", orb2: "rgba(244,63,94,0.3)" },
      violet: { c1: "#2e1065", c2: "#581c87", c3: "#0f172a", orb1: "rgba(168,85,247,0.44)", orb2: "rgba(244,114,182,0.32)" },
      cyan: { c1: "#083344", c2: "#0e7490", c3: "#0f172a", orb1: "rgba(34,211,238,0.42)", orb2: "rgba(99,102,241,0.35)" },
      rose: { c1: "#4c0519", c2: "#881337", c3: "#1e1b4b", orb1: "rgba(251,113,133,0.42)", orb2: "rgba(245,158,11,0.32)" },
      midnight: { c1: "#090d16", c2: "#1e1b4b", c3: "#0f172a", orb1: "rgba(250,204,21,0.34)", orb2: "rgba(99,102,241,0.36)" },
    };
    return palettes[theme] || palettes.cosmic;
  }

  function renderStoryCardCanvas(scope) {
    return new Promise((resolve, reject) => {
      const canvas = document.createElement("canvas");
      canvas.width = 1080;
      canvas.height = 1920;
      const ctx = canvas.getContext("2d");
      if (!ctx) {
        reject(new Error("Canvas not available"));
        return;
      }

      const d = state.data || {};
      const activeSlide =
        state.slides[state.activeIndex] || state.slides[0] || {};
      const isStoryMode = scope === "story";
      const pal = getCanvasThemePalette(
        isStoryMode ? "midnight" : activeSlide.theme || "cosmic"
      );

      // Background Gradient & Ambient Orbs
      const bgGrad = ctx.createLinearGradient(0, 0, 1080, 1920);
      bgGrad.addColorStop(0, pal.c1);
      bgGrad.addColorStop(0.55, pal.c2);
      bgGrad.addColorStop(1, pal.c3);
      ctx.fillStyle = bgGrad;
      ctx.fillRect(0, 0, 1080, 1920);

      const g1 = ctx.createRadialGradient(860, 290, 20, 860, 290, 560);
      g1.addColorStop(0, pal.orb1);
      g1.addColorStop(1, "rgba(0,0,0,0)");
      ctx.fillStyle = g1;
      ctx.fillRect(0, 0, 1080, 1920);

      const g2 = ctx.createRadialGradient(180, 1580, 20, 180, 1580, 560);
      g2.addColorStop(0, pal.orb2);
      g2.addColorStop(1, "rgba(0,0,0,0)");
      ctx.fillStyle = g2;
      ctx.fillRect(0, 0, 1080, 1920);

      const fontSans =
        '"Plus Jakarta Sans", "Inter", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif';

      // Story Progress Track
      const totalSegs = Math.max(1, state.slides.length);
      const segGap = 14;
      const trackW = 944;
      const segW = (trackW - segGap * (totalSegs - 1)) / totalSegs;
      for (let i = 0; i < totalSegs; i++) {
        ctx.fillStyle =
          isStoryMode || i <= state.activeIndex
            ? "rgba(255,255,255,0.95)"
            : "rgba(255,255,255,0.26)";
        drawRoundedRect(ctx, 68 + i * (segW + segGap), 64, segW, 8, 4);
        ctx.fill();
      }

      // Header Row
      const headPrimary =
        d.employee_mode && d.employee_name
          ? `${d.employee_name} • ${d.year || state.year}`
          : `${d.site_name || "Workspace"} • ${d.year || state.year}`;
      ctx.fillStyle = "rgba(255,255,255,0.16)";
      drawRoundedRect(ctx, 68, 104, 80, 80, 24);
      ctx.fill();
      if (state.cachedSiteIconImg) {
        try {
          ctx.save();
          drawRoundedRect(ctx, 74, 110, 68, 68, 18);
          ctx.clip();
          ctx.drawImage(state.cachedSiteIconImg, 74, 110, 68, 68);
          ctx.restore();
        } catch (e) {
          ctx.fillStyle = "#ffffff";
          ctx.font = `700 34px ${fontSans}`;
          ctx.textAlign = "center";
          ctx.textBaseline = "middle";
          ctx.fillText(
            String(d.site_name || "W").slice(0, 1).toUpperCase(),
            108,
            146
          );
        }
      } else {
        ctx.fillStyle = "#ffffff";
        ctx.font = `700 34px ${fontSans}`;
        ctx.textAlign = "center";
        ctx.textBaseline = "middle";
        ctx.fillText(
          String(d.site_name || "W").slice(0, 1).toUpperCase(),
          108,
          146
        );
      }

      ctx.textAlign = "left";
      ctx.textBaseline = "alphabetic";
      ctx.fillStyle = "#ffffff";
      ctx.font = `700 34px ${fontSans}`;
      ctx.fillText(headPrimary, 168, 138, 840);
      ctx.fillStyle = "rgba(255,255,255,0.78)";
      ctx.font = `600 26px ${fontSans}`;
      ctx.fillText(
        `${d.app_title || "Blumox"} • ${
          isStoryMode
            ? "Complete Web Story"
            : activeSlide.chapter || "Milestone"
        }`,
        168,
        176,
        840
      );

      let cursorY = 260;

      if (isStoryMode) {
        // Complete Story Poster Layout
        ctx.fillStyle = "rgba(255,255,255,0.78)";
        ctx.font = `700 26px ${fontSans}`;
        ctx.fillText(
          `${(d.app_title || "APP").toUpperCase()} • ${d.year || state.year} COMPLETE STORY`,
          68,
          cursorY
        );
        cursorY += 56;

        ctx.fillStyle = "#ffffff";
        ctx.font = `800 60px ${fontSans}`;
        const persona = (d.persona && d.persona.title) || `${state.year} Recap`;
        ctx.fillText(persona, 68, cursorY, 944);
        cursorY += 48;

        ctx.fillStyle = "rgba(241,245,249,0.88)";
        ctx.font = `500 30px ${fontSans}`;
        const subLines = wrapCanvasLines(
          ctx,
          (d.persona && d.persona.subtitle) || "Key highlights across the year",
          944,
          2
        );
        subLines.forEach((ln) => {
          ctx.fillText(ln, 68, cursorY);
          cursorY += 40;
        });
        cursorY += 26;

        const highlightSlides = state.slides
          .filter((s) => !s.isFinale)
          .slice(0, 6);
        highlightSlides.forEach((sl) => {
          ctx.fillStyle = "rgba(15,23,42,0.42)";
          ctx.strokeStyle = "rgba(255,255,255,0.16)";
          ctx.lineWidth = 2;
          drawRoundedRect(ctx, 68, cursorY, 944, 154, 28);
          ctx.fill();
          ctx.stroke();

          ctx.font = `44px ${fontSans}`;
          ctx.textBaseline = "middle";
          ctx.fillText(sl.emoji || "✨", 104, cursorY + 77);

          ctx.textBaseline = "alphabetic";
          ctx.fillStyle = "rgba(203,213,225,0.88)";
          ctx.font = `700 24px ${fontSans}`;
          ctx.fillText(String(sl.title || sl.chapter || "").toUpperCase(), 176, cursorY + 50, 440);

          ctx.fillStyle = "rgba(241,245,249,0.8)";
          ctx.font = `500 25px ${fontSans}`;
          ctx.fillText(String(sl.heroUnit || ""), 176, cursorY + 102, 460);

          ctx.textAlign = "right";
          ctx.fillStyle = "#ffffff";
          ctx.font = `800 44px ${fontSans}`;
          ctx.fillText(String(sl.heroValue || ""), 976, cursorY + 88, 320);
          ctx.textAlign = "left";

          cursorY += 174;
        });
      } else {
        // Single Card Layout
        ctx.fillStyle = "rgba(255,255,255,0.14)";
        ctx.strokeStyle = "rgba(255,255,255,0.24)";
        ctx.lineWidth = 2;
        drawRoundedRect(ctx, 68, cursorY, 128, 128, 36);
        ctx.fill();
        ctx.stroke();
        ctx.font = `64px ${fontSans}`;
        ctx.textAlign = "center";
        ctx.textBaseline = "middle";
        ctx.fillText(activeSlide.emoji || "✨", 132, cursorY + 66);
        ctx.textAlign = "left";
        ctx.textBaseline = "alphabetic";
        cursorY += 188;

        ctx.fillStyle = "rgba(255,255,255,0.78)";
        ctx.font = `700 26px ${fontSans}`;
        ctx.fillText(String(activeSlide.eyebrow || "").toUpperCase(), 68, cursorY, 944);
        cursorY += 54;

        ctx.fillStyle = "#ffffff";
        ctx.font = `700 48px ${fontSans}`;
        const titleLines = wrapCanvasLines(ctx, activeSlide.title || "", 944, 2);
        titleLines.forEach((ln) => {
          ctx.fillText(ln, 68, cursorY, 944);
          cursorY += 58;
        });
        cursorY += 28;

        const heroText = String(activeSlide.heroValue || "");
        const heroFontSize = heroText.length > 14 ? 64 : heroText.length > 7 ? 84 : 118;
        ctx.fillStyle = "#ffffff";
        ctx.font = `800 ${heroFontSize}px ${fontSans}`;
        const heroLines = wrapCanvasLines(ctx, heroText, 944, 2);
        heroLines.forEach((ln) => {
          ctx.fillText(ln, 68, cursorY, 944);
          cursorY += heroFontSize + 10;
        });

        ctx.fillStyle = "rgba(255,255,255,0.92)";
        ctx.font = `600 34px ${fontSans}`;
        ctx.fillText(String(activeSlide.heroUnit || ""), 68, cursorY, 944);
        cursorY += 54;

        if (activeSlide.delta) {
          ctx.font = `700 28px ${fontSans}`;
          const pillW = Math.min(944, ctx.measureText(activeSlide.delta).width + 56);
          ctx.fillStyle =
            activeSlide.deltaType === "up"
              ? "rgba(16,185,129,0.28)"
              : activeSlide.deltaType === "down"
              ? "rgba(244,63,94,0.28)"
              : "rgba(255,255,255,0.16)";
          drawRoundedRect(ctx, 68, cursorY, pillW, 56, 28);
          ctx.fill();
          ctx.fillStyle =
            activeSlide.deltaType === "up"
              ? "#d1fae5"
              : activeSlide.deltaType === "down"
              ? "#ffe4e6"
              : "#ffffff";
          ctx.fillText(activeSlide.delta, 96, cursorY + 38, pillW - 40);
          cursorY += 96;
        } else {
          cursorY += 24;
        }

        if (activeSlide.subtitle) {
          ctx.fillStyle = "rgba(241,245,249,0.9)";
          ctx.font = `500 32px ${fontSans}`;
          const subL = wrapCanvasLines(ctx, activeSlide.subtitle, 944, 3);
          subL.forEach((ln) => {
            ctx.fillText(ln, 68, cursorY);
            cursorY += 44;
          });
          cursorY += 28;
        }

        // Optional Visual Chart inside Canvas Card
        if (activeSlide.chart && activeSlide.chart.type === "bars" && Array.isArray(activeSlide.chart.values)) {
          const vals = activeSlide.chart.values.map((v) => Number(v) || 0);
          const lbls = activeSlide.chart.labels || [];
          const maxV = Math.max(1, ...vals);
          let peakIdx = -1;
          let peakNum = 0;
          vals.forEach((v, idx) => {
            if (v > peakNum) {
              peakNum = v;
              peakIdx = idx;
            }
          });
          ctx.fillStyle = "rgba(15,23,42,0.36)";
          ctx.strokeStyle = "rgba(255,255,255,0.14)";
          ctx.lineWidth = 2;
          drawRoundedRect(ctx, 68, cursorY, 944, 240, 28);
          ctx.fill();
          ctx.stroke();

          const colW = 900 / 12;
          for (let i = 0; i < Math.min(12, vals.length); i++) {
            const pct = vals[i] > 0 ? Math.max(0.1, vals[i] / maxV) : 0.06;
            const barH = Math.round(pct * 150);
            const bx = 92 + i * colW + 10;
            const bw = colW - 20;
            const by = cursorY + 184 - barH;
            ctx.fillStyle = i === peakIdx ? "#fbbf24" : "rgba(255,255,255,0.42)";
            drawRoundedRect(ctx, bx, by, bw, barH, 10);
            ctx.fill();
            ctx.fillStyle = i === peakIdx ? "#fde047" : "rgba(255,255,255,0.75)";
            ctx.font = `700 20px ${fontSans}`;
            ctx.textAlign = "center";
            ctx.fillText(String((lbls[i] || "").slice(0, 1)), bx + bw / 2, cursorY + 216);
          }
          ctx.textAlign = "left";
          cursorY += 276;
        } else if (
          activeSlide.chart &&
          (activeSlide.chart.type === "funnel" || activeSlide.chart.type === "progress") &&
          Array.isArray(activeSlide.chart.items)
        ) {
          const items = activeSlide.chart.items.slice(0, 4);
          const boxH = 44 + items.length * 64;
          ctx.fillStyle = "rgba(15,23,42,0.36)";
          ctx.strokeStyle = "rgba(255,255,255,0.14)";
          ctx.lineWidth = 2;
          drawRoundedRect(ctx, 68, cursorY, 944, boxH, 28);
          ctx.fill();
          ctx.stroke();

          let iy = cursorY + 48;
          items.forEach((it) => {
            const name = String(it.label || it.name || "");
            const metaText = `${it.pct || 0}% (${it.count || 0})`;
            ctx.fillStyle = "#ffffff";
            ctx.font = `600 24px ${fontSans}`;
            ctx.fillText(name, 98, iy, 620);
            ctx.textAlign = "right";
            ctx.fillStyle = "rgba(255,255,255,0.82)";
            ctx.fillText(metaText, 982, iy);
            ctx.textAlign = "left";

            ctx.fillStyle = "rgba(255,255,255,0.14)";
            drawRoundedRect(ctx, 98, iy + 14, 884, 14, 7);
            ctx.fill();
            const fw = Math.max(24, Math.round(((Number(it.pct) || 5) / 100) * 884));
            ctx.fillStyle = "#a855f7";
            drawRoundedRect(ctx, 98, iy + 14, fw, 14, 7);
            ctx.fill();
            iy += 64;
          });
          cursorY += boxH + 34;
        }

        // Bottom 3-Column Stats
        if (Array.isArray(activeSlide.stats) && activeSlide.stats.length) {
          const statsY = Math.max(cursorY + 10, 1410);
          ctx.strokeStyle = "rgba(255,255,255,0.18)";
          ctx.lineWidth = 2;
          ctx.beginPath();
          ctx.moveTo(68, statsY);
          ctx.lineTo(1012, statsY);
          ctx.stroke();

          const statsList = activeSlide.stats.slice(0, 3);
          const colStep = 944 / statsList.length;
          statsList.forEach((st, idx) => {
            const sx = 68 + idx * colStep;
            ctx.fillStyle = "rgba(255,255,255,0.72)";
            ctx.font = `700 22px ${fontSans}`;
            ctx.fillText(String(st.label || "").toUpperCase(), sx, statsY + 52, colStep - 24);
            ctx.fillStyle = "#ffffff";
            ctx.font = `800 38px ${fontSans}`;
            ctx.fillText(String(st.value || ""), sx, statsY + 102, colStep - 24);
          });
        }
      }

      // Proud Product Intro & Website Links Footer Strip inside PNG
      ctx.fillStyle = "rgba(2,6,23,0.72)";
      ctx.strokeStyle = "rgba(255,255,255,0.16)";
      ctx.lineWidth = 2;
      drawRoundedRect(ctx, 68, 1650, 944, 200, 28);
      ctx.fill();
      ctx.stroke();

      const meta = d.share_meta || {};
      const creditName = meta.credit_name || "Blumox Technologies";
      const creditDomain =
        meta.credit_domain ||
        String(meta.credit_url || "blumox.com")
          .replace(/^https?:\/\//i, "")
          .replace(/\/$/, "");
      const linkSummary = `${creditName} • ${creditDomain}`;
      ctx.fillStyle = "#ffffff";
      ctx.font = `700 25px ${fontSans}`;
      ctx.fillText(`✨ Powered by ${d.app_title || creditName} (${creditName})`, 100, 1708, 880);

      ctx.fillStyle = "rgba(203,213,225,0.9)";
      ctx.font = `500 22px ${fontSans}`;
      const introLines = wrapCanvasLines(
        ctx,
        meta.product_intro || "Smart CRM, ERP, Commerce & Cloud Automation.",
        880,
        2
      );
      let fy = 1746;
      introLines.forEach((ln) => {
        ctx.fillText(ln, 100, fy, 880);
        fy += 30;
      });

      ctx.fillStyle = "#a5b4fc";
      ctx.font = `700 22px ${fontSans}`;
      ctx.fillText(`🌐 ${linkSummary}`, 100, 1820, 880);

      canvas.toBlob((blob) => {
        if (blob) {
          resolve(blob);
        } else {
          reject(new Error("PNG export failed"));
        }
      }, "image/png");
    });
  }

  function renderEntireViewCanvas() {
    return new Promise((resolve, reject) => {
      const slides = state.slides || [];
      if (!slides.length) {
        reject(new Error("No slides to export"));
        return;
      }

      const d = state.data || {};
      const cols = 2;
      const padX = 64;
      const gap = 36;
      const cardW = 660;
      const cardH = 430;
      const headerH = 190;
      const footerH = 220;
      const rows = Math.ceil(slides.length / cols);
      const canvasW = padX * 2 + cols * cardW + gap;
      const canvasH = headerH + rows * cardH + Math.max(0, rows - 1) * gap + footerH + 64;

      const canvas = document.createElement("canvas");
      canvas.width = canvasW;
      canvas.height = canvasH;
      const ctx = canvas.getContext("2d");
      if (!ctx) {
        reject(new Error("Canvas not available"));
        return;
      }

      const fontSans =
        '"Plus Jakarta Sans", "Inter", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif';

      // Master Dark Backdrop
      const bg = ctx.createLinearGradient(0, 0, canvasW, canvasH);
      bg.addColorStop(0, "#090d16");
      bg.addColorStop(0.5, "#151936");
      bg.addColorStop(1, "#0b1120");
      ctx.fillStyle = bg;
      ctx.fillRect(0, 0, canvasW, canvasH);

      // Header Banner
      const subjectLabel =
        d.employee_mode && d.employee_name
          ? `${d.employee_name} (${d.site_name || "Workspace"})`
          : d.site_name || "Workspace";
      ctx.fillStyle = "#ffffff";
      ctx.font = `800 46px ${fontSans}`;
      ctx.fillText(
        `✨ ${subjectLabel} — ${d.year || state.year} Web Story`,
        padX,
        88,
        canvasW - padX * 2
      );
      ctx.fillStyle = "rgba(203,213,225,0.88)";
      ctx.font = `600 24px ${fontSans}`;
      const pTitle = (d.persona && d.persona.title) || "Year in Review";
      const pSub = (d.persona && d.persona.subtitle) || "";
      ctx.fillText(
        `${d.app_title || "Blumox"}  •  🏆 ${pTitle}${pSub ? " — " + pSub : ""}`,
        padX,
        134,
        canvasW - padX * 2
      );

      // Render Each Slide Card in 2-Column Grid
      slides.forEach((sl, idx) => {
        const col = idx % cols;
        const row = Math.floor(idx / cols);
        const cx = padX + col * (cardW + gap);
        const cy = headerH + row * (cardH + gap);
        const pal = getCanvasThemePalette(sl.theme || "cosmic");

        ctx.save();
        drawRoundedRect(ctx, cx, cy, cardW, cardH, 28);
        ctx.clip();

        const cg = ctx.createLinearGradient(cx, cy, cx + cardW, cy + cardH);
        cg.addColorStop(0, pal.c1);
        cg.addColorStop(0.6, pal.c2);
        cg.addColorStop(1, pal.c3);
        ctx.fillStyle = cg;
        ctx.fillRect(cx, cy, cardW, cardH);

        // Card Index Pill & Emoji
        ctx.fillStyle = "rgba(255,255,255,0.16)";
        drawRoundedRect(ctx, cx + 26, cy + 24, 54, 54, 16);
        ctx.fill();
        ctx.font = `28px ${fontSans}`;
        ctx.textAlign = "center";
        ctx.textBaseline = "middle";
        ctx.fillText(sl.emoji || "✨", cx + 53, cy + 52);

        ctx.textAlign = "right";
        ctx.textBaseline = "alphabetic";
        ctx.fillStyle = "rgba(255,255,255,0.72)";
        ctx.font = `700 18px ${fontSans}`;
        ctx.fillText(`${idx + 1}/${slides.length}`, cx + cardW - 26, cy + 50);

        // Eyebrow & Title
        ctx.textAlign = "left";
        ctx.fillStyle = "rgba(255,255,255,0.78)";
        ctx.font = `700 17px ${fontSans}`;
        ctx.fillText(String(sl.chapter || sl.eyebrow || "").toUpperCase(), cx + 94, cy + 44, cardW - 180);

        ctx.fillStyle = "#ffffff";
        ctx.font = `700 24px ${fontSans}`;
        ctx.fillText(String(sl.title || ""), cx + 94, cy + 74, cardW - 130);

        // Hero Metric & Unit
        const hTxt = String(sl.heroValue || "");
        const hSize = hTxt.length > 14 ? 38 : hTxt.length > 7 ? 48 : 62;
        ctx.fillStyle = "#ffffff";
        ctx.font = `800 ${hSize}px ${fontSans}`;
        ctx.fillText(hTxt, cx + 26, cy + 162, cardW - 52);

        ctx.fillStyle = "rgba(255,255,255,0.9)";
        ctx.font = `600 21px ${fontSans}`;
        ctx.fillText(String(sl.heroUnit || ""), cx + 26, cy + 198, cardW - 52);

        // Subtitle
        ctx.fillStyle = "rgba(241,245,249,0.85)";
        ctx.font = `500 19px ${fontSans}`;
        const sLines = wrapCanvasLines(ctx, sl.subtitle || "", cardW - 52, 2);
        let sy = cy + 236;
        sLines.forEach((ln) => {
          ctx.fillText(ln, cx + 26, sy, cardW - 52);
          sy += 26;
        });

        // Bottom Stats Row
        if (Array.isArray(sl.stats) && sl.stats.length) {
          ctx.strokeStyle = "rgba(255,255,255,0.18)";
          ctx.lineWidth = 1.5;
          ctx.beginPath();
          ctx.moveTo(cx + 26, cy + cardH - 102);
          ctx.lineTo(cx + cardW - 26, cy + cardH - 102);
          ctx.stroke();

          const stSlice = sl.stats.slice(0, 3);
          const step = (cardW - 52) / stSlice.length;
          stSlice.forEach((st, sIdx) => {
            const sx = cx + 26 + sIdx * step;
            ctx.fillStyle = "rgba(255,255,255,0.7)";
            ctx.font = `700 14px ${fontSans}`;
            ctx.fillText(String(st.label || "").toUpperCase(), sx, cy + cardH - 72, step - 12);
            ctx.fillStyle = "#ffffff";
            ctx.font = `800 23px ${fontSans}`;
            ctx.fillText(String(st.value || ""), sx, cy + cardH - 38, step - 12);
          });
        }

        ctx.restore();
        ctx.strokeStyle = "rgba(255,255,255,0.16)";
        ctx.lineWidth = 2;
        drawRoundedRect(ctx, cx, cy, cardW, cardH, 28);
        ctx.stroke();
      });

      // Footer Brand Strip with Proud Intro & Website Links
      const fyStart = canvasH - footerH - 24;
      ctx.fillStyle = "rgba(15,23,42,0.88)";
      ctx.strokeStyle = "rgba(255,255,255,0.18)";
      ctx.lineWidth = 2;
      drawRoundedRect(ctx, padX, fyStart, canvasW - padX * 2, footerH, 26);
      ctx.fill();
      ctx.stroke();

      const meta = d.share_meta || {};
      const creditName = meta.credit_name || "Blumox Technologies";
      const creditDomain =
        meta.credit_domain ||
        String(meta.credit_url || "blumox.com")
          .replace(/^https?:\/\//i, "")
          .replace(/\/$/, "");
      const linksTxt = `${creditName} • ${creditDomain}`;
      ctx.fillStyle = "#ffffff";
      ctx.font = `800 26px ${fontSans}`;
      ctx.fillText(
        `✨ Powered by ${d.app_title || creditName} (${creditName})`,
        padX + 32,
        fyStart + 54,
        canvasW - padX * 2 - 64
      );
      ctx.fillStyle = "rgba(203,213,225,0.9)";
      ctx.font = `500 21px ${fontSans}`;
      const fIntro = wrapCanvasLines(
        ctx,
        meta.product_intro || "",
        canvasW - padX * 2 - 64,
        2
      );
      let fy = fyStart + 94;
      fIntro.forEach((ln) => {
        ctx.fillText(ln, padX + 32, fy, canvasW - padX * 2 - 64);
        fy += 28;
      });
      ctx.fillStyle = "#a5b4fc";
      ctx.font = `700 21px ${fontSans}`;
      ctx.fillText(
        `🌐 ${linksTxt}`,
        padX + 32,
        fyStart + 182,
        canvasW - padX * 2 - 64
      );

      canvas.toBlob((blob) => {
        if (blob) resolve(blob);
        else reject(new Error("Full view PNG export failed"));
      }, "image/png");
    });
  }

  function triggerBlobDownload(blob, filename) {
    const url = URL.createObjectURL(blob);
    const a = document.createElement("a");
    a.href = url;
    a.download = filename;
    document.body.appendChild(a);
    a.click();
    a.remove();
    setTimeout(() => URL.revokeObjectURL(url), 4000);
  }

  async function handleShareTarget(target) {
    const text = buildShareDescription(state.shareScope);
    const d = state.data || {};
    const meta = d.share_meta || {};
    const shareUrl = getShareUrl(state.shareScope);
    const slug = (d.site_name || "recap")
      .toLowerCase()
      .replace(/[^a-z0-9]+/g, "-");
    const fileName = `${slug}-${state.year}-${
      state.shareScope === "story" ? "story" : `card-${state.activeIndex + 1}`
    }.png`;

    if (target === "copy" || target === "copy_link") {
      const toCopy = target === "copy_link" ? shareUrl : text;
      await copyTextToClipboard(toCopy);
      showStoryToast(
        target === "copy_link"
          ? "Web Story link copied!"
          : "Summary & links copied!"
      );
      return;
    }

    if (target === "download_entire") {
      try {
        showStoryToast("Preparing full Web Story poster...");
        const entireBlob = await renderEntireViewCanvas();
        triggerBlobDownload(
          entireBlob,
          `${slug}-${state.year}-entire-web-story.png`
        );
        await copyTextToClipboard(buildShareDescription("story"));
        showStoryToast("Entire Web Story image downloaded!");
      } catch (err) {
        showStoryToast("Could not export entire Web Story image.");
      }
      return;
    }

    if (target === "whatsapp_chat") {
      await copyTextToClipboard(text);
      window.open(
        `https://wa.me/?text=${encodeURIComponent(text)}`,
        "_blank",
        "noopener,noreferrer"
      );
      showStoryToast("Opened WhatsApp with highlight & links!");
      return;
    }

    if (target === "linkedin") {
      await copyTextToClipboard(text);
      window.open(
        `https://www.linkedin.com/feed/?shareActive=true&text=${encodeURIComponent(
          text
        )}`,
        "_blank",
        "noopener,noreferrer"
      );
      showStoryToast("Caption copied & LinkedIn opened!");
      return;
    }

    if (target === "facebook") {
      await copyTextToClipboard(text);
      window.open(
        `https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(
          shareUrl
        )}&quote=${encodeURIComponent(text)}`,
        "_blank",
        "noopener,noreferrer"
      );
      showStoryToast("Description copied & Facebook share opened!");
      return;
    }

    if (target === "x") {
      const slide = state.slides[state.activeIndex] || {};
      const compact =
        state.shareScope === "story"
          ? `✨ ${d.site_name || "Our"} ${state.year} Web Story powered by ${
              d.app_title || "Blumox"
            }\n${shareUrl}`
          : `${slide.emoji || "✨"} ${slide.title || "Milestone"}: ${
              slide.heroValue || ""
            } ${slide.heroUnit || ""} — powered by ${
              d.app_title || "Blumox"
            }\n${shareUrl}`;
      await copyTextToClipboard(text);
      window.open(
        `https://twitter.com/intent/tweet?text=${encodeURIComponent(compact)}`,
        "_blank",
        "noopener,noreferrer"
      );
      showStoryToast("Opened X with Web Story link!");
      return;
    }

    // PNG Card export for WhatsApp Status, Instagram Story, or Direct Save Image
    try {
      const blob = await renderStoryCardCanvas(state.shareScope);
      await copyTextToClipboard(text);
      const pngFile = new File([blob], fileName, { type: "image/png" });

      if (
        (target === "whatsapp_status" || target === "instagram") &&
        typeof navigator.share === "function" &&
        typeof navigator.canShare === "function" &&
        navigator.canShare({ files: [pngFile] })
      ) {
        try {
          await navigator.share({
            files: [pngFile],
            title: `${d.site_name || "Workspace"} ${state.year} Recap`,
            text: text,
            url: shareUrl,
          });
          showStoryToast("Shared 9:16 story card!");
          return;
        } catch (shareErr) {
          if (shareErr && shareErr.name === "AbortError") {
            return;
          }
        }
      }

      triggerBlobDownload(blob, fileName);
      if (target === "whatsapp_status") {
        showStoryToast("9:16 image saved — upload to WhatsApp Status!");
      } else if (target === "instagram") {
        showStoryToast("9:16 image saved — ready for Instagram Story!");
      } else {
        showStoryToast("Image saved cleanly!");
      }
    } catch (err) {
      showStoryToast("Could not generate image.");
    }
  }

  function copyShareSummary() {
    const text = buildShareDescription("story");
    if (!text) return;
    copyTextToClipboard(text).then((ok) => {
      if (ok) {
        showStoryToast("Complete story summary & all links copied!");
      }
    });
  }

  function setupDialogLifecycle() {
    const dialog = getDialogEl();
    if (!dialog || dialog.dataset.yrBound === "1") return;
    dialog.dataset.yrBound = "1";

    dialog.addEventListener("cancel", (event) => {
      event.preventDefault();
      if (state.shareOpen) {
        closeShareSheet();
        return;
      }
      closeTopLayer(dialog);
    });

    dialog.addEventListener("close", () => {
      clearFallbackTimer();
      dialog.returnValue = "";
    });

    if (!("closedBy" in HTMLDialogElement.prototype)) {
      const isOutside = (e) => {
        const stage = getStageEl();
        if (!stage) return false;
        const r = stage.getBoundingClientRect();
        return (
          e.clientX < r.left ||
          e.clientX > r.right ||
          e.clientY < r.top ||
          e.clientY > r.bottom
        );
      };
      let pressedOutside = false;
      dialog.addEventListener("pointerdown", (e) => {
        if (e.target === dialog) {
          pressedOutside = isOutside(e);
        } else {
          pressedOutside = false;
        }
      });
      dialog.addEventListener("pointerup", (e) => {
        if (pressedOutside && e.target === dialog && isOutside(e)) {
          closeTopLayer(dialog);
        }
        pressedOutside = false;
      });
    }

    dialog.addEventListener("animationend", (e) => {
      if (e.animationName === "yrStoryProgress") {
        if (!state.paused && state.activeIndex < state.slides.length - 1) {
          goToSlide(state.activeIndex + 1);
        }
      }
    });

    const stage = getStageEl();
    if (stage) {
      const releaseHold = () => {
        if (state.holdTimer) {
          clearTimeout(state.holdTimer);
          state.holdTimer = null;
        }
        if (state.isHolding) {
          state.isHolding = false;
          stage.classList.remove("is-holding");
          if (state.wasPausedByHold) {
            state.wasPausedByHold = false;
            togglePause(false);
          }
        }
      };

      stage.addEventListener("pointerdown", (e) => {
        if (state.shareOpen || e.target.closest("#yrShareSheet")) {
          return;
        }
        if (
          e.target.closest(
            "button:not(.yr-tap-prev):not(.yr-tap-next), select, a"
          )
        ) {
          return;
        }
        state.pointerStartX = e.clientX;
        state.pointerStartY = e.clientY;
        state.suppressTapClick = false;
        state.holdTimer = setTimeout(() => {
          state.isHolding = true;
          state.suppressTapClick = true;
          stage.classList.add("is-holding");
          if (!state.paused) {
            state.wasPausedByHold = true;
            togglePause(true);
          }
        }, 170);
      });

      stage.addEventListener("pointerup", (e) => {
        if (state.shareOpen || e.target.closest("#yrShareSheet")) {
          state.pointerStartX = null;
          state.pointerStartY = null;
          releaseHold();
          return;
        }
        const hadSwipeStart = state.pointerStartX !== null;
        const dx = hadSwipeStart ? e.clientX - state.pointerStartX : 0;
        const dy = hadSwipeStart ? e.clientY - state.pointerStartY : 0;
        state.pointerStartX = null;
        state.pointerStartY = null;
        releaseHold();

        if (hadSwipeStart && Math.abs(dx) > 48 && Math.abs(dx) > Math.abs(dy)) {
          state.suppressTapClick = true;
          if (dx < 0 && state.activeIndex < state.slides.length - 1) {
            goToSlide(state.activeIndex + 1);
          } else if (dx > 0 && state.activeIndex > 0) {
            goToSlide(state.activeIndex - 1);
          }
        }
      });

      stage.addEventListener("pointercancel", () => {
        state.pointerStartX = null;
        state.pointerStartY = null;
        releaseHold();
      });
    }
  }

  // Native delegated DOM events (works across V1, V2, and V3 SPA)
  document.addEventListener("click", (e) => {
    const openTrigger = e.target.closest("[data-yr-open]");
    if (openTrigger) {
      e.preventDefault();
      const slideAttr = openTrigger.getAttribute("data-yr-slide");
      const idx = slideAttr !== null ? parseInt(slideAttr, 10) : 0;
      openStoryModal(Number.isNaN(idx) ? 0 : idx);
      return;
    }

    if (e.target.closest("[data-yr-close]")) {
      e.preventDefault();
      closeTopLayer(getDialogEl());
      return;
    }

    if (e.target.closest("[data-yr-pause]")) {
      e.preventDefault();
      togglePause();
      return;
    }

    const prevTrigger = e.target.closest("[data-yr-prev]");
    if (prevTrigger) {
      e.preventDefault();
      if (state.suppressTapClick && prevTrigger.classList.contains("yr-tap-prev")) {
        state.suppressTapClick = false;
        return;
      }
      if (state.activeIndex > 0) {
        goToSlide(state.activeIndex - 1);
      }
      return;
    }

    const nextTrigger = e.target.closest("[data-yr-next]");
    if (nextTrigger) {
      e.preventDefault();
      if (state.suppressTapClick && nextTrigger.classList.contains("yr-tap-next")) {
        state.suppressTapClick = false;
        return;
      }
      if (state.activeIndex < state.slides.length - 1) {
        goToSlide(state.activeIndex + 1);
      } else {
        closeTopLayer(getDialogEl());
      }
      return;
    }

    const jumpTrigger = e.target.closest("[data-yr-jump]");
    if (jumpTrigger) {
      e.preventDefault();
      const idx = parseInt(jumpTrigger.getAttribute("data-yr-jump"), 10);
      if (!Number.isNaN(idx)) {
        goToSlide(idx);
      }
      return;
    }

    if (e.target.closest("[data-yr-replay]")) {
      e.preventDefault();
      state.paused = false;
      goToSlide(0);
      return;
    }

    const shareOpenBtn = e.target.closest("[data-yr-open-share]");
    if (shareOpenBtn) {
      e.preventDefault();
      const explicitScope = shareOpenBtn.getAttribute("data-yr-open-share") || "";
      openShareSheet(explicitScope);
      return;
    }

    if (e.target.closest("[data-yr-close-share]")) {
      e.preventDefault();
      closeShareSheet();
      return;
    }

    const shareScopeBtn = e.target.closest("[data-yr-share-scope]");
    if (shareScopeBtn) {
      e.preventDefault();
      state.shareScope =
        shareScopeBtn.getAttribute("data-yr-share-scope") === "story"
          ? "story"
          : "card";
      refreshShareSheetUi();
      return;
    }

    const shareTargetBtn = e.target.closest("[data-yr-share-target]");
    if (shareTargetBtn) {
      e.preventDefault();
      handleShareTarget(shareTargetBtn.getAttribute("data-yr-share-target"));
      return;
    }

    if (e.target.closest("[data-yr-copy]")) {
      e.preventDefault();
      copyShareSummary();
      return;
    }

    const toggleTrigger = e.target.closest("[data-yr-toggle-strip]");
    if (toggleTrigger) {
      e.preventDefault();
      const strip = document.getElementById("yrDashboardStrip");
      if (!strip) return;
      const collapsed = strip.classList.toggle("is-collapsed");
      toggleTrigger.setAttribute(
        "aria-label",
        collapsed ? "Expand year recap banner" : "Minimize year recap banner"
      );
      try {
        window.localStorage.setItem(
          STORAGE_EXPAND_KEY,
          collapsed ? "0" : "1"
        );
      } catch (err) {
        // Ignore storage errors
      }
    }
  });

  document.addEventListener("change", (e) => {
    if (e.target && e.target.id === "yrYearSelect") {
      const selectedYear = parseInt(e.target.value, 10);
      if (!Number.isNaN(selectedYear)) {
        openStoryModal(0, selectedYear);
      }
    }
  });

  document.addEventListener("keydown", (e) => {
    const jumpEl = e.target && e.target.closest ? e.target.closest("[data-yr-jump]") : null;
    if (jumpEl && (e.key === "Enter" || e.key === " ")) {
      e.preventDefault();
      const idx = parseInt(jumpEl.getAttribute("data-yr-jump"), 10);
      if (!Number.isNaN(idx)) {
        goToSlide(idx);
      }
      return;
    }

    const dialog = getDialogEl();
    if (e.key === "Escape" && state.shareOpen) {
      e.preventDefault();
      closeShareSheet();
      return;
    }
    if (!dialog || !dialog.open || state.shareOpen) return;
    if (e.target && e.target.tagName === "SELECT") return;

    if (e.key === "ArrowRight") {
      e.preventDefault();
      if (state.activeIndex < state.slides.length - 1) {
        goToSlide(state.activeIndex + 1);
      }
    } else if (e.key === "ArrowLeft") {
      e.preventDefault();
      if (state.activeIndex > 0) {
        goToSlide(state.activeIndex - 1);
      }
    } else if (e.key === " " || e.key === "Spacebar") {
      e.preventDefault();
      togglePause();
    }
  });

  function hookSpaLifecycle() {
    if (!state.spaHooked && window.jQuery) {
      state.spaHooked = true;
      window.jQuery(document).on("spa:loaded", initYearRecap);
    }
  }

  function initPublicStoryViewer() {
    if (!isPublicUrlView()) return false;
    const rawPayload = document.body.getAttribute("data-yr-public-payload");
    if (!rawPayload) return false;

    try {
      const data = JSON.parse(rawPayload);
      if (!data || !Array.isArray(data.slides) || !data.slides.length) {
        return false;
      }
      state.year = Number(data.year) || DEFAULT_YEAR;
      state.data = data;
      state.slides = data.slides;
      state.cache[state.year] = data;
      if (data.site_icon) {
        syncSiteIcons(data.site_icon);
      }

      const yearSel = document.getElementById("yrYearSelect");
      if (yearSel && Array.isArray(data.available_years) && data.available_years.length <= 1) {
        yearSel.classList.add("yr-is-hidden");
      }

      const initAttr = document.body.getAttribute("data-yr-initial-slide");
      const startIdx = initAttr !== null ? parseInt(initAttr, 10) : 0;
      openStoryModal(Number.isNaN(startIdx) ? 0 : startIdx, state.year);
      return true;
    } catch (err) {
      return false;
    }
  }

  function initYearRecap() {
    if (!isRecapAllowedInDom() && !isPublicUrlView()) return;
    syncSiteIcons("");
    hookSpaLifecycle();
    setupDialogLifecycle();
    if (initPublicStoryViewer()) {
      return;
    }
    initDashboardStrip();
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initYearRecap);
  } else {
    initYearRecap();
  }

  window.addEventListener("load", hookSpaLifecycle);

  window.V3YearRecap = {
    open: openStoryModal,
    close: function () {
      closeTopLayer(getDialogEl());
    },
    refresh: initDashboardStrip,
  };
})(window, document);
