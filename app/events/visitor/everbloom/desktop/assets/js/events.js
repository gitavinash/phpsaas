/**
 * EverBloom Events Listing: Tab Switcher, Instant Filter, View Toggle & Sort
 */
(function () {
  "use strict";

  var VIEW_STORAGE_KEY = "everbloom_events_view";

  function initEventsListing() {
    var page = document.querySelector(".events-page");
    if (!page) return;

    var tabButtons = Array.from(document.querySelectorAll(".event-tab-btn"));
    var switchButtons = Array.from(document.querySelectorAll(".event-switch-tab-btn"));
    var viewButtons = Array.from(document.querySelectorAll("[data-events-view]"));
    var grids = Array.from(document.querySelectorAll(".events-grid"));
    var panels = {
      upcoming: document.getElementById("tab-panel-upcoming"),
      previous: document.getElementById("tab-panel-previous"),
      all: document.getElementById("tab-panel-all")
    };

    var tabInput = document.getElementById("eventSortTabInput");
    var sortSearchInput = document.getElementById("eventSortSearchInput");
    var sortSelect = document.getElementById("eventSortSelect");
    var searchInput = document.getElementById("eventSearchInput");
    var searchClear = document.getElementById("eventSearchClear");
    var filterStatus = document.getElementById("eventsFilterStatus");
    var filterStatusText = document.getElementById("eventsFilterStatusText");
    var filterResetBtn = document.getElementById("eventsResetSearch");
    var noMatchBox = document.getElementById("eventsNoFilterMatch");
    var noMatchClearBtn = document.getElementById("eventsNoMatchClearBtn");
    var noMatchAllBtn = document.getElementById("eventsNoMatchAllBtn");

    var activeTab = (tabInput && panels[tabInput.value]) ? tabInput.value : "upcoming";

    function applyViewMode(mode, persist) {
      var safeMode = mode === "list" ? "list" : "grid";
      grids.forEach(function (grid) {
        grid.classList.toggle("events-view-list", safeMode === "list");
        grid.classList.toggle("events-view-grid", safeMode !== "list");
      });
      viewButtons.forEach(function (btn) {
        btn.setAttribute("aria-pressed", btn.getAttribute("data-events-view") === safeMode ? "true" : "false");
      });
      if (persist) {
        try {
          window.localStorage.setItem(VIEW_STORAGE_KEY, safeMode);
        } catch (_) {}
      }
    }

    function applySearchFilter() {
      var query = searchInput ? searchInput.value.trim().toLowerCase() : "";
      if (sortSearchInput) sortSearchInput.value = searchInput ? searchInput.value.trim() : "";
      if (searchClear) searchClear.hidden = query.length === 0;

      var activePanel = panels[activeTab];
      if (!activePanel) return;

      var cards = Array.from(activePanel.querySelectorAll(".event-card"));
      var matched = 0;

      cards.forEach(function (card) {
        var hay = (card.getAttribute("data-search") || "").toLowerCase();
        var isMatch = query === "" || hay.indexOf(query) !== -1;
        card.hidden = !isMatch;
        if (isMatch) matched++;
      });

      Array.from(activePanel.querySelectorAll(".events-group")).forEach(function (group) {
        group.hidden = query !== "" && !group.querySelector(".event-card:not([hidden])");
      });

      var isFiltering = query !== "" && cards.length > 0;
      if (filterStatus && filterStatusText) {
        filterStatus.hidden = !isFiltering;
        if (isFiltering) {
          var noun = matched === 1 ? "event" : "events";
          filterStatusText.textContent = "Showing " + matched + " of " + cards.length + " " + noun + ' for "' + searchInput.value.trim() + '"';
        }
      }

      if (noMatchBox) {
        noMatchBox.hidden = !(query !== "" && cards.length > 0 && matched === 0);
      }
      if (noMatchAllBtn) {
        noMatchAllBtn.hidden = activeTab === "all";
      }
    }

    function syncUrlParams(nextTab) {
      if (!(window.history && window.history.replaceState)) return;
      try {
        var currentUrl = new URL(window.location.href);
        currentUrl.searchParams.set("tab", nextTab);
        var rawQuery = searchInput ? searchInput.value.trim() : "";
        if (rawQuery !== "") {
          currentUrl.searchParams.set("q", rawQuery);
        } else {
          currentUrl.searchParams.delete("q");
        }
        window.history.replaceState(null, "", currentUrl.toString());
      } catch (_) {}
    }

    function setActiveTab(tabName, updateUrl) {
      var nextTab = panels[tabName] ? tabName : "upcoming";
      activeTab = nextTab;
      Object.keys(panels).forEach(function (k) {
        if (panels[k]) panels[k].hidden = k !== nextTab;
      });
      tabButtons.forEach(function (btn) {
        var selected = btn.getAttribute("data-tab") === nextTab;
        btn.classList.toggle("is-active", selected);
        if (selected) btn.setAttribute("aria-current", "page");
        else btn.removeAttribute("aria-current");
      });
      if (tabInput) tabInput.value = nextTab;
      applySearchFilter();
      if (updateUrl) syncUrlParams(nextTab);
    }

    var savedView = "grid";
    try {
      var stored = window.localStorage.getItem(VIEW_STORAGE_KEY);
      if (stored === "list" || stored === "grid") savedView = stored;
    } catch (_) {}
    applyViewMode(savedView, false);

    tabButtons.forEach(function (btn) {
      btn.addEventListener("click", function (e) {
        e.preventDefault();
        setActiveTab(btn.getAttribute("data-tab"), true);
      });
    });

    switchButtons.forEach(function (btn) {
      btn.addEventListener("click", function (e) {
        e.preventDefault();
        setActiveTab(btn.getAttribute("data-switch-tab"), true);
      });
    });

    viewButtons.forEach(function (btn) {
      btn.addEventListener("click", function () {
        applyViewMode(btn.getAttribute("data-events-view"), true);
      });
    });

    if (searchInput) {
      searchInput.addEventListener("input", applySearchFilter);
    }

    var clearSearch = function () {
      if (!searchInput) return;
      searchInput.value = "";
      applySearchFilter();
      syncUrlParams(activeTab);
      searchInput.focus();
    };

    if (searchClear) searchClear.addEventListener("click", clearSearch);
    if (filterResetBtn) filterResetBtn.addEventListener("click", clearSearch);
    if (noMatchClearBtn) noMatchClearBtn.addEventListener("click", clearSearch);

    if (sortSelect) {
      sortSelect.addEventListener("change", function () {
        if (this.form) this.form.submit();
      });
    }

    setActiveTab(activeTab, false);
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initEventsListing);
  } else {
    initEventsListing();
  }
})();
