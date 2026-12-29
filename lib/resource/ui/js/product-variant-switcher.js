/**
 * In-page product variant switcher for ecom_gift visitor themes.
 * Fetches the target variant HTML, swaps [data-pdp-variant-root], updates
 * document title / canonical / history URL, and re-initializes the gallery.
 */
(function () {
  'use strict';

  var ROOT_SELECTOR = '[data-pdp-variant-root]';
  var LINK_SELECTOR = 'a[data-variant-switch]';
  var htmlCache = new Map();
  var activeController = null;
  var requestToken = 0;

  function normalizePath(urlString) {
    try {
      var parsed = new URL(urlString, window.location.origin);
      var path = parsed.pathname.replace(/\/+$/, '');
      return (path || '/') + parsed.search;
    } catch (_) {
      return String(urlString || '').trim();
    }
  }

  function isSameOriginUrl(urlString) {
    try {
      var parsed = new URL(urlString, window.location.origin);
      return parsed.origin === window.location.origin;
    } catch (_) {
      return false;
    }
  }

  function setLoading(root, isLoading, clickedEl) {
    if (!root) return;
    if (isLoading) {
      root.setAttribute('aria-busy', 'true');
      root.style.opacity = '0.6';
      root.style.transition = 'opacity 150ms ease';
      if (clickedEl) {
        clickedEl.setAttribute('data-variant-loading', 'true');
      }
    } else {
      root.removeAttribute('aria-busy');
      root.style.opacity = '';
      var loadingEls = root.querySelectorAll('[data-variant-loading]');
      for (var i = 0; i < loadingEls.length; i++) {
        loadingEls[i].removeAttribute('data-variant-loading');
      }
    }
  }

  function syncHeadFromDoc(nextDoc) {
    if (nextDoc.title) {
      document.title = nextDoc.title;
    }
    var nextCanonical = nextDoc.querySelector('link[rel="canonical"]');
    if (nextCanonical && nextCanonical.getAttribute('href')) {
      var currentCanonical = document.querySelector('link[rel="canonical"]');
      if (currentCanonical) {
        currentCanonical.setAttribute('href', nextCanonical.getAttribute('href'));
      }
    }
  }

  function syncGalleryGlobal(nextRoot) {
    var mainContainer = nextRoot.querySelector('#productMainContainer');
    var rawGallery = mainContainer ? mainContainer.getAttribute('data-gallery-images') : '';
    if (rawGallery) {
      try {
        var parsed = JSON.parse(rawGallery);
        if (Array.isArray(parsed)) {
          window.PRODUCT_GALLERY_IMAGES = parsed;
          return;
        }
      } catch (_) {
        // Ignore parse failure and let product-gallery.js fall back to DOM thumbnails.
      }
    }
    window.PRODUCT_GALLERY_IMAGES = [];
  }

  function applyVariantHtml(html, targetUrl, pushHistory) {
    var currentRoot = document.querySelector(ROOT_SELECTOR);
    if (!currentRoot) {
      window.location.href = targetUrl;
      return;
    }

    var parser = new DOMParser();
    var nextDoc = parser.parseFromString(html, 'text/html');
    var nextRoot = nextDoc.querySelector(ROOT_SELECTOR);
    if (!nextRoot) {
      window.location.href = targetUrl;
      return;
    }

    // Close any open lightbox before replacing DOM
    var openLightbox = document.getElementById('productLightboxModal');
    if (openLightbox && !openLightbox.classList.contains('hidden')) {
      openLightbox.classList.add('hidden');
      openLightbox.classList.remove('flex');
      document.body.style.overflow = '';
    }

    var importedRoot = document.importNode(nextRoot, true);
    currentRoot.replaceWith(importedRoot);

    syncHeadFromDoc(nextDoc);
    syncGalleryGlobal(importedRoot);

    if (pushHistory) {
      window.history.pushState({ pdpVariantUrl: targetUrl }, '', targetUrl);
    }

    if (typeof window.initProductGallery === 'function') {
      window.initProductGallery();
    }

    document.dispatchEvent(new CustomEvent('pdp:variant-loaded', {
      detail: { url: targetUrl, root: importedRoot },
    }));
  }

  function loadVariant(targetUrl, clickedEl, pushHistory) {
    var currentRoot = document.querySelector(ROOT_SELECTOR);
    if (!currentRoot || !isSameOriginUrl(targetUrl)) {
      window.location.href = targetUrl;
      return;
    }

    var cacheKey = normalizePath(targetUrl);
    if (htmlCache.has(cacheKey)) {
      applyVariantHtml(htmlCache.get(cacheKey), targetUrl, pushHistory);
      return;
    }

    if (activeController && typeof activeController.abort === 'function') {
      activeController.abort();
    }

    var token = ++requestToken;
    var controller = typeof AbortController === 'function' ? new AbortController() : null;
    activeController = controller;

    setLoading(currentRoot, true, clickedEl);

    fetch(targetUrl, {
      method: 'GET',
      credentials: 'same-origin',
      headers: { 'X-Requested-With': 'fetch' },
      signal: controller ? controller.signal : undefined,
    })
      .then(function (response) {
        if (!response.ok) {
          throw new Error('HTTP ' + response.status);
        }
        return response.text();
      })
      .then(function (html) {
        if (token !== requestToken) return;
        htmlCache.set(cacheKey, html);
        applyVariantHtml(html, targetUrl, pushHistory);
      })
      .catch(function (err) {
        if (err && err.name === 'AbortError') return;
        if (token !== requestToken) return;
        setLoading(document.querySelector(ROOT_SELECTOR), false, null);
        window.location.href = targetUrl;
      });
  }

  // Seed cache with initial page HTML so pressing Back returns instantly.
  if (document.querySelector(ROOT_SELECTOR)) {
    try {
      htmlCache.set(normalizePath(window.location.href), document.documentElement.outerHTML);
    } catch (_) {
      // Ignore cache seed failures.
    }
    if (!window.history.state || !window.history.state.pdpVariantUrl) {
      window.history.replaceState({ pdpVariantUrl: window.location.href }, '', window.location.href);
    }
  }

  document.addEventListener('click', function (e) {
    var link = e.target && e.target.closest ? e.target.closest(LINK_SELECTOR) : null;
    if (!link) return;

    if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) {
      return;
    }

    var href = link.getAttribute('href') || '';
    if (!href || href === '#') return;

    if (link.getAttribute('aria-current') === 'true' || normalizePath(href) === normalizePath(window.location.href)) {
      e.preventDefault();
      return;
    }

    e.preventDefault();
    loadVariant(link.href, link, true);
  });

  window.addEventListener('popstate', function () {
    if (!document.querySelector(ROOT_SELECTOR)) return;
    loadVariant(window.location.href, null, false);
  });
})();
