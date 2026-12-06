/**
 * EverBloom Responsive Header & Navigation Controller (Zero CDN)
 */
(function () {
  "use strict";

  function supportsNativePopover() {
    return typeof HTMLElement !== "undefined" && Object.prototype.hasOwnProperty.call(HTMLElement.prototype, "popover");
  }

  function isPopoverOpen(el) {
    if (!el) return false;
    try {
      if (el.matches(":popover-open")) return true;
    } catch (_) {
      // Fallback
    }
    return el.classList.contains(":popover-open");
  }

  function showPanel(el, trigger) {
    if (!el) return;
    if (supportsNativePopover() && typeof el.showPopover === "function") {
      try {
        el.showPopover(trigger ? { source: trigger } : undefined);
        return;
      } catch (_) {
        // Fallback below
      }
    }
    el.classList.add(":popover-open");
    el.hidden = false;
  }

  function hidePanel(el) {
    if (!el) return;
    if (supportsNativePopover() && typeof el.hidePopover === "function") {
      try {
        if (isPopoverOpen(el)) {
          el.hidePopover();
        }
      } catch (_) {
        // Ignore
      }
    }
    el.classList.remove(":popover-open");
  }

  function togglePanel(el, trigger) {
    if (!el) return;
    if (isPopoverOpen(el)) {
      hidePanel(el);
    } else {
      showPanel(el, trigger);
    }
  }

  function doesWideRowFit(inner, logo, menu, actions) {
    if (!inner || !logo || !menu || !actions) return false;
    var cs = window.getComputedStyle(inner);
    var padLeft = parseFloat(cs.paddingLeft) || 0;
    var padRight = parseFloat(cs.paddingRight) || 0;
    var colGap = parseFloat(cs.columnGap) || 0;
    var innerWidth = inner.getBoundingClientRect().width;
    var requiredWidth =
      padLeft +
      padRight +
      logo.getBoundingClientRect().width +
      menu.getBoundingClientRect().width +
      actions.getBoundingClientRect().width +
      colGap * 2;
    return requiredWidth <= innerWidth - 6 && inner.scrollWidth <= inner.clientWidth + 1;
  }

  function positionSubmenu(trigger, submenu) {
    if (!trigger || !submenu) return;
    var tr = trigger.getBoundingClientRect();
    submenu.style.position = "fixed";
    submenu.style.top = Math.round(tr.bottom + 8) + "px";
    submenu.style.left = Math.round(Math.min(tr.left, Math.max(12, window.innerWidth - 260))) + "px";
    submenu.style.zIndex = "70";
  }

  function initHeader() {
    var header = document.getElementById("site-header");
    var inner = document.getElementById("site-header-inner");
    var logo = inner ? inner.querySelector(".site-logo") : null;
    var actions = inner ? inner.querySelector(".site-actions") : null;
    var menu = document.getElementById("site-menu");
    var menuButton = document.getElementById("mobile-menu-button");
    var searchButton = document.getElementById("header-search-button");
    var searchPopover = document.getElementById("header-search-popover");
    var searchPopoverInput = document.getElementById("header-search-popover-input");

    if (!header || !inner || !logo || !actions || !menu || !menuButton) return;

    var branchItems = Array.from(menu.querySelectorAll(".site-nav-dropdown"));
    var currentWide = null;

    function updateScrollState() {
      header.classList.toggle("nav-scrolled", window.scrollY > 16);
    }
    window.addEventListener("scroll", updateScrollState, { passive: true });
    updateScrollState();

    function syncLayout() {
      header.classList.add("is-measuring", "is-wide");
      header.classList.remove("is-compact-search");
      menu.removeAttribute("popover");
      menu.hidden = false;

      branchItems.forEach(function (item) {
        var sub = item.querySelector(":scope > .site-dropdown-list");
        if (sub) {
          sub.removeAttribute("popover");
          sub.hidden = true;
        }
      });

      var wide = false;
      var compactSearch = false;

      if (doesWideRowFit(inner, logo, menu, actions)) {
        wide = true;
        compactSearch = false;
      } else {
        header.classList.add("is-compact-search");
        if (doesWideRowFit(inner, logo, menu, actions)) {
          wide = true;
          compactSearch = true;
        }
      }

      currentWide = wide;
      header.classList.toggle("is-wide", wide);
      header.classList.toggle("is-compact-search", compactSearch);

      if (wide) {
        menu.removeAttribute("popover");
        menu.classList.remove(":popover-open");
        menu.hidden = false;
        menuButton.setAttribute("aria-expanded", "false");
        branchItems.forEach(function (item) {
          var sub = item.querySelector(":scope > .site-dropdown-list");
          var trigger = item.querySelector(":scope > .site-dropdown-trigger");
          if (sub && trigger) {
            sub.hidden = false;
            if (supportsNativePopover()) sub.setAttribute("popover", "auto");
            trigger.setAttribute("aria-expanded", "false");
          }
        });
      } else {
        if (supportsNativePopover()) menu.setAttribute("popover", "auto");
        branchItems.forEach(function (item) {
          var sub = item.querySelector(":scope > .site-dropdown-list");
          var trigger = item.querySelector(":scope > .site-dropdown-trigger");
          if (sub && trigger) {
            sub.removeAttribute("popover");
            sub.style.position = "";
            sub.style.top = "";
            sub.style.left = "";
            sub.hidden = trigger.getAttribute("aria-expanded") !== "true";
          }
        });
      }

      requestAnimationFrame(function () {
        header.classList.remove("is-measuring");
      });
    }

    menuButton.addEventListener("click", function (e) {
      if (currentWide) return;
      if (!supportsNativePopover()) {
        e.preventDefault();
        togglePanel(menu, menuButton);
        menuButton.setAttribute("aria-expanded", isPopoverOpen(menu) ? "true" : "false");
      }
    });

    menu.addEventListener("toggle", function (e) {
      if (currentWide) return;
      menuButton.setAttribute("aria-expanded", e.newState === "open" ? "true" : "false");
    });

    if (searchButton && searchPopover) {
      searchButton.addEventListener("click", function (e) {
        if (!supportsNativePopover()) {
          e.preventDefault();
          togglePanel(searchPopover, searchButton);
          var open = isPopoverOpen(searchPopover);
          searchButton.setAttribute("aria-expanded", open ? "true" : "false");
          if (open && searchPopoverInput) {
            requestAnimationFrame(function () { searchPopoverInput.focus(); });
          }
        }
      });

      searchPopover.addEventListener("toggle", function (e) {
        var open = e.newState === "open";
        searchButton.setAttribute("aria-expanded", open ? "true" : "false");
        if (open && searchPopoverInput) {
          requestAnimationFrame(function () { searchPopoverInput.focus(); });
        }
      });
    }

    branchItems.forEach(function (item) {
      var trigger = item.querySelector(":scope > .site-dropdown-trigger");
      var sub = item.querySelector(":scope > .site-dropdown-list");
      if (!trigger || !sub) return;

      trigger.addEventListener("click", function (e) {
        if (currentWide) {
          if (!supportsNativePopover()) {
            e.preventDefault();
            togglePanel(sub, trigger);
          }
          if (isPopoverOpen(sub) || !supportsNativePopover()) {
            positionSubmenu(trigger, sub);
          }
          trigger.setAttribute("aria-expanded", isPopoverOpen(sub) ? "true" : "false");
        } else {
          e.preventDefault();
          var expanded = trigger.getAttribute("aria-expanded") === "true";
          trigger.setAttribute("aria-expanded", expanded ? "false" : "true");
          sub.hidden = expanded;
        }
      });

      sub.addEventListener("toggle", function (e) {
        if (!currentWide) return;
        var open = e.newState === "open";
        trigger.setAttribute("aria-expanded", open ? "true" : "false");
        if (open) {
          positionSubmenu(trigger, sub);
        }
      });
    });

    document.addEventListener("click", function (e) {
      if (!supportsNativePopover()) {
        if (!currentWide && isPopoverOpen(menu) && !menu.contains(e.target) && !menuButton.contains(e.target)) {
          hidePanel(menu);
          menuButton.setAttribute("aria-expanded", "false");
        }
        if (searchPopover && isPopoverOpen(searchPopover) && !searchPopover.contains(e.target) && (!searchButton || !searchButton.contains(e.target))) {
          hidePanel(searchPopover);
          if (searchButton) searchButton.setAttribute("aria-expanded", "false");
        }
      }
    });

    document.addEventListener("keydown", function (e) {
      if (e.key === "Escape") {
        hidePanel(menu);
        hidePanel(searchPopover);
        menuButton.setAttribute("aria-expanded", "false");
        if (searchButton) searchButton.setAttribute("aria-expanded", "false");
      }
    });

    syncLayout();
    window.addEventListener("resize", syncLayout);
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initHeader);
  } else {
    initHeader();
  }
})();
