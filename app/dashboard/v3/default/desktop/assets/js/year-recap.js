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
  };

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
          const emoji = escapeHtml(slide.emoji || "✨");
          const chapter = escapeHtml(slide.chapter || `Slide ${idx + 1}`);
          return `
            <button type="button" class="yr-ring-item" data-yr-open data-yr-slide="${idx}" aria-label="Jump to ${chapter}">
              <span class="yr-ring-circle">
                <span class="yr-ring-core" aria-hidden="true">${emoji}</span>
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
      ? `<div class="yr-finale-actions yr-stagger-4">
           <button type="button" class="yr-action-primary" data-yr-copy>
             <span>📋 Copy Summary</span>
           </button>
           <button type="button" class="yr-action-secondary" data-yr-replay>
             <span>🔄 Replay</span>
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

  function copyShareSummary() {
    const finale =
      state.slides.find((s) => s.isFinale) ||
      state.slides[state.slides.length - 1];
    const text = (finale && finale.shareText) || "";
    if (!text) return;

    const notifyCopied = () => {
      if (
        typeof window.Swal !== "undefined" &&
        typeof window.Swal.fire === "function"
      ) {
        window.Swal.fire({
          icon: "success",
          title: "Recap Copied",
          text: `${state.year} summary copied to clipboard.`,
          timer: 1800,
          showConfirmButton: false,
        });
      } else if (typeof window.swal === "function") {
        window.swal({
          title: "Recap Copied",
          text: `${state.year} summary copied to clipboard.`,
          type: "success",
          timer: 1800,
          showConfirmButton: false,
        });
      }
    };

    if (
      navigator.clipboard &&
      typeof navigator.clipboard.writeText === "function"
    ) {
      navigator.clipboard.writeText(text).then(notifyCopied).catch(() => {});
    } else {
      const ta = document.createElement("textarea");
      ta.value = text;
      document.body.appendChild(ta);
      ta.select();
      try {
        document.execCommand("copy");
        notifyCopied();
      } catch (e) {
        // Ignore clipboard errors
      }
      ta.remove();
    }
  }

  function setupDialogLifecycle() {
    const dialog = getDialogEl();
    if (!dialog || dialog.dataset.yrBound === "1") return;
    dialog.dataset.yrBound = "1";

    dialog.addEventListener("cancel", (event) => {
      event.preventDefault();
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
    if (!dialog || !dialog.open) return;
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

  function initYearRecap() {
    if (!isRecapAllowedInDom()) return;
    hookSpaLifecycle();
    setupDialogLifecycle();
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
