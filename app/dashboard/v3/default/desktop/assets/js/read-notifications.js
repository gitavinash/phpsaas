/* ==========================================================================
   Dashboard V3: Sales Agent Read Notifications (Email & WhatsApp)
   ========================================================================== */
(function () {
  "use strict";

  var POLL_INTERVAL_MS = 15000;
  var PUSH_STORAGE_PREFIX = "v3_read_push_";
  var TOAST_STORAGE_PREFIX = "v3_read_toast_";
  var pollTimer = null;
  var initialSyncDone = false;
  var isFetching = false;

  var state = {
    notifications: [],
    unreadCount: 0,
    channelCounts: { all: 0, email: 0, whatsapp: 0 },
    bellChannel: "all",
    widgetChannel: "all",
    agentId: "all",
    agents: [],
    isAdmin: false
  };

  function escapeHtml(str) {
    if (str === null || str === undefined) return "";
    return String(str)
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;")
      .replace(/'/g, "&#39;");
  }

  function formatRelativeTime(dateStr, fallbackFormatted) {
    if (!dateStr) return fallbackFormatted || "";
    var parsed = new Date(dateStr.replace(" ", "T"));
    if (isNaN(parsed.getTime())) return fallbackFormatted || dateStr;
    var diffSec = Math.max(0, Math.floor((Date.now() - parsed.getTime()) / 1000));
    if (diffSec < 60) return "Just now";
    if (diffSec < 3600) return Math.floor(diffSec / 60) + "m ago";
    if (diffSec < 86400) return Math.floor(diffSec / 3600) + "h ago";
    return fallbackFormatted || parsed.toLocaleDateString();
  }

  function eventKey(prefix, item) {
    return prefix + item.id + "_" + (item.last_event_at || "");
  }

  function hasPushBeenSent(item) {
    try {
      return !!localStorage.getItem(eventKey(PUSH_STORAGE_PREFIX, item));
    } catch (e) {
      return false;
    }
  }

  function markPushSent(item) {
    try {
      localStorage.setItem(eventKey(PUSH_STORAGE_PREFIX, item), String(Date.now()));
    } catch (e) {}
  }

  function hasToastBeenShown(item) {
    try {
      return !!sessionStorage.getItem(eventKey(TOAST_STORAGE_PREFIX, item));
    } catch (e) {
      return false;
    }
  }

  function markToastShown(item) {
    try {
      sessionStorage.setItem(eventKey(TOAST_STORAGE_PREFIX, item), "1");
    } catch (e) {}
  }

  function playReadChime() {
    try {
      var AudioCtx = window.AudioContext || window.webkitAudioContext;
      if (!AudioCtx) return;
      var audioCtx = new AudioCtx();
      var doPlay = function () {
        var osc = audioCtx.createOscillator();
        var gain = audioCtx.createGain();
        osc.type = "sine";
        osc.frequency.setValueAtTime(987.77, audioCtx.currentTime);
        osc.frequency.setValueAtTime(1318.51, audioCtx.currentTime + 0.11);
        gain.gain.setValueAtTime(0.18, audioCtx.currentTime);
        gain.gain.exponentialRampToValueAtTime(0.0001, audioCtx.currentTime + 0.35);
        osc.connect(gain);
        gain.connect(audioCtx.destination);
        osc.start(audioCtx.currentTime);
        osc.stop(audioCtx.currentTime + 0.36);
      };
      if (audioCtx.state === "suspended") {
        audioCtx.resume().then(doPlay).catch(function () {});
      } else {
        doPlay();
      }
    } catch (e) {}
  }

  function ensureToastContainer() {
    var $c = $("#v3ReadToastContainer");
    if ($c.length === 0) {
      $c = $('<div id="v3ReadToastContainer" class="v3-read-toast-container" aria-live="polite"></div>');
      $("body").append($c);
    }
    return $c;
  }

  function showInAppReadToast(item) {
    var $container = ensureToastContainer();
    var isWa = item.channel === "whatsapp";
    var iconClass = isWa ? "ri-whatsapp-line" : "fi fi-rr-envelope-open";
    var chClass = isWa ? "is-whatsapp" : "is-email";
    var chLabel = isWa ? "WhatsApp Read" : "Email Read";
    var preview = item.preview_text || item.customer_contact || "";

    var $toast = $(
      '<div class="v3-read-toast ' + chClass + '" data-toast-notif-id="' + item.id + '">' +
        '<a href="' + escapeHtml(item.target_url) + '" class="v3-read-toast-link v3-read-notif-item" data-notif-id="' + item.id + '">' +
          '<span class="v3-read-notif-icon ' + chClass + '">' +
            '<i class="' + iconClass + '"></i>' +
          "</span>" +
          '<span class="v3-read-notif-body">' +
            '<span class="v3-read-notif-item-title">' +
              "<span>" + escapeHtml(item.title) + "</span>" +
            "</span>" +
            (preview ? '<span class="v3-read-notif-item-preview">' + escapeHtml(preview) + "</span>" : "") +
            '<span class="v3-read-notif-item-meta">' +
              '<span class="v3-read-notif-channel-pill ' + chClass + '">' + chLabel + "</span>" +
              "<span>" + escapeHtml(formatRelativeTime(item.last_event_at, item.formatted_time)) + "</span>" +
            "</span>" +
          "</span>" +
        "</a>" +
        '<button type="button" class="v3-read-toast-close" aria-label="Dismiss alert">&times;</button>' +
      "</div>"
    );

    $container.prepend($toast);
    while ($container.children().length > 3) {
      $container.children().last().remove();
    }

    setTimeout(function () {
      $toast.fadeOut(220, function () {
        $(this).remove();
      });
    }, 9000);
  }

  function triggerOsPushNotification(item) {
    if (!("Notification" in window)) return;
    if (Notification.permission !== "granted") return;

    var iconPath = "/app/aleya/visitor/aleya/desktop/assets/images/aleya_favicon.png";
    var channelLabel = item.channel === "whatsapp" ? "WhatsApp Read" : "Email Read";
    var title = channelLabel + ": " + (item.customer_name || "Customer");
    var body = item.preview_text
      ? item.title + " — " + item.preview_text
      : item.title;
    var targetUrl = item.target_url || "/dashboard/leads/list/";

    var options = {
      body: body,
      icon: iconPath,
      badge: iconPath,
      tag: "v3-read-" + item.channel + "-" + item.id,
      data: { url: targetUrl }
    };

    var created = false;
    try {
      var notif = new Notification(title, options);
      notif.onclick = function () {
        window.focus();
        markSingleRead(item.id, targetUrl);
        this.close();
      };
      created = true;
    } catch (e) {}

    if (!created && "serviceWorker" in navigator && navigator.serviceWorker.ready) {
      navigator.serviceWorker.ready
        .then(function (reg) {
          return reg.showNotification(title, options);
        })
        .catch(function () {});
    }
  }

  function navigateToTarget(url) {
    if (!url) return;
    window.location.href = url;
  }

  function renderPermissionBanner() {
    var $dd = $("#v3ReadNotifDropdown");
    if ($dd.length === 0) return;

    $("#v3ReadNotifPermBar").remove();
    if ("Notification" in window && Notification.permission === "default") {
      var $bar = $(
        '<div class="v3-read-notif-perm-bar" id="v3ReadNotifPermBar">' +
          "<span>Enable desktop popup alerts for instant read receipts.</span>" +
          '<button type="button" class="v3-read-notif-perm-btn" id="v3ReadNotifEnablePushBtn">Enable</button>' +
        "</div>"
      );
      $dd.find(".v3-read-notif-tabs").after($bar);
    }
  }

  function renderBell() {
    var $wrap = $("#v3ReadNotifWrap");
    if ($wrap.length === 0) return;

    var $badge = $("#v3ReadNotifBadge");
    var $sub = $("#v3ReadNotifUnreadSub");

    if (state.unreadCount > 0) {
      $badge.text(state.unreadCount > 99 ? "99+" : String(state.unreadCount)).removeClass("is-hidden");
      $sub.text(state.unreadCount + " unread");
    } else {
      $badge.text("0").addClass("is-hidden");
      $sub.text("All caught up");
    }

    $("#v3BellCountAll").text(state.channelCounts.all || 0);
    $("#v3BellCountEmail").text(state.channelCounts.email || 0);
    $("#v3BellCountWhatsapp").text(state.channelCounts.whatsapp || 0);

    $("#v3ReadNotifWrap .v3-read-notif-tab").each(function () {
      var ch = $(this).data("channel");
      $(this).toggleClass("is-active", ch === state.bellChannel);
    });

    renderPermissionBanner();

    var filtered = state.notifications.filter(function (n) {
      return state.bellChannel === "all" || n.channel === state.bellChannel;
    });

    var $list = $("#v3ReadNotifList");
    if (filtered.length === 0) {
      $list.html(
        '<div class="v3-read-notif-empty">' +
          '<i class="fi fi-rr-bell"></i>' +
          "<div>No customer read alerts yet.</div>" +
        "</div>"
      );
      return;
    }

    var html = filtered
      .slice(0, 20)
      .map(function (item) {
        var isWa = item.channel === "whatsapp";
        var iconClass = isWa ? "ri-whatsapp-line" : "fi fi-rr-envelope-open";
        var chClass = isWa ? "is-whatsapp" : "is-email";
        var chLabel = isWa ? "WhatsApp" : "Email";
        var unreadClass = item.is_read ? "" : " is-unread";
        var relTime = formatRelativeTime(item.last_event_at, item.formatted_time);
        var agentMeta = state.isAdmin && item.agent_name
          ? "<span>• Agent: " + escapeHtml(item.agent_name) + "</span>"
          : "";

        return (
          '<a href="' + escapeHtml(item.target_url) + '" ' +
            'class="v3-read-notif-item' + unreadClass + '" ' +
            'data-notif-id="' + item.id + '" ' +
            'data-target-url="' + escapeHtml(item.target_url) + '">' +
            '<span class="v3-read-notif-icon ' + chClass + '">' +
              '<i class="' + iconClass + '"></i>' +
            "</span>" +
            '<span class="v3-read-notif-body">' +
              '<span class="v3-read-notif-item-title">' +
                "<span>" + escapeHtml(item.title) + "</span>" +
              "</span>" +
              '<span class="v3-read-notif-item-preview">' +
                escapeHtml(item.preview_text || item.customer_contact || "") +
              "</span>" +
              '<span class="v3-read-notif-item-meta">' +
                '<span class="v3-read-notif-channel-pill ' + chClass + '">' + chLabel + "</span>" +
                "<span>" + escapeHtml(relTime) + "</span>" +
                agentMeta +
              "</span>" +
            "</span>" +
            (item.is_read ? "" : '<span class="v3-read-notif-unread-dot" title="Unread"></span>') +
          "</a>"
        );
      })
      .join("");

    $list.html(html);
  }

  function renderWidget() {
    var $widget = $("#v3ReadActivityWidget");
    if ($widget.length === 0) return;

    $("#v3WidgetCountAll").text(state.channelCounts.all || 0);
    $("#v3WidgetCountEmail").text(state.channelCounts.email || 0);
    $("#v3WidgetCountWhatsapp").text(state.channelCounts.whatsapp || 0);

    $widget.find(".v3-read-notif-tab").each(function () {
      var ch = $(this).data("channel");
      $(this).toggleClass("is-active", ch === state.widgetChannel);
    });

    var $agentSelect = $("#v3ReadWidgetAgentFilter");
    if (state.isAdmin && Array.isArray(state.agents) && state.agents.length > 0) {
      var opts = '<option value="all">All Agents</option><option value="0">Unassigned</option>';
      state.agents.forEach(function (ag) {
        var sel = String(state.agentId) === String(ag.id) ? " selected" : "";
        opts += '<option value="' + ag.id + '"' + sel + ">" + escapeHtml(ag.name) + "</option>";
      });
      $agentSelect.html(opts).removeClass("is-hidden");
    } else {
      $agentSelect.addClass("is-hidden");
    }

    var filtered = state.notifications.filter(function (n) {
      return state.widgetChannel === "all" || n.channel === state.widgetChannel;
    });

    var $grid = $("#v3ReadWidgetGrid");
    if (filtered.length === 0) {
      $grid.html(
        '<div class="v3-read-notif-empty">' +
          '<i class="fi fi-rr-envelope-open"></i>' +
          "<div>No email opens or WhatsApp read receipts recorded yet.</div>" +
        "</div>"
      );
      return;
    }

    var html = filtered
      .slice(0, 12)
      .map(function (item) {
        var isWa = item.channel === "whatsapp";
        var iconClass = isWa ? "ri-whatsapp-line" : "fi fi-rr-envelope-open";
        var chClass = isWa ? "is-whatsapp" : "is-email";
        var chLabel = isWa ? "WhatsApp" : "Email";
        var ctaLabel = isWa ? "Open Chat" : "View Lead";
        var unreadClass = item.is_read ? "" : " is-unread";
        var relTime = formatRelativeTime(item.last_event_at, item.formatted_time);
        var agentMeta = state.isAdmin && item.agent_name
          ? "<span>• " + escapeHtml(item.agent_name) + "</span>"
          : "";

        return (
          '<a href="' + escapeHtml(item.target_url) + '" ' +
            'class="v3-read-widget-item' + unreadClass + '" ' +
            'data-notif-id="' + item.id + '" ' +
            'data-target-url="' + escapeHtml(item.target_url) + '">' +
            '<span class="v3-read-notif-icon ' + chClass + '">' +
              '<i class="' + iconClass + '"></i>' +
            "</span>" +
            '<span class="v3-read-notif-body">' +
              '<span class="v3-read-notif-item-title">' +
                "<span>" + escapeHtml(item.title) + "</span>" +
                '<span class="v3-read-widget-item-action">' + ctaLabel + " &rarr;</span>" +
              "</span>" +
              '<span class="v3-read-notif-item-preview">' +
                escapeHtml(item.preview_text || item.customer_contact || "") +
              "</span>" +
              '<span class="v3-read-notif-item-meta">' +
                '<span class="v3-read-notif-channel-pill ' + chClass + '">' + chLabel + "</span>" +
                "<span>" + escapeHtml(relTime) + "</span>" +
                agentMeta +
              "</span>" +
            "</span>" +
          "</a>"
        );
      })
      .join("");

    $grid.html(html);
  }

  function fetchReadNotifications() {
    if ($("#v3ReadNotifWrap").length === 0 && $("#v3ReadActivityWidget").length === 0) {
      return;
    }
    if (isFetching) return;
    isFetching = true;

    $.ajax({
      url: "/api/v3/notifications/reads/",
      type: "GET",
      dataType: "json",
      data: {
        limit: 30,
        agent_id: state.agentId
      },
      success: function (res) {
        if (!res || res.status !== "success" || !res.data) return;

        var items = Array.isArray(res.data.notifications) ? res.data.notifications : [];
        state.notifications = items;
        state.unreadCount = parseInt(res.data.unread_count || 0, 10);
        state.channelCounts = res.data.channel_counts || { all: 0, email: 0, whatsapp: 0 };
        state.isAdmin = !!res.data.is_admin;
        if (Array.isArray(res.data.agents)) {
          state.agents = res.data.agents;
        }

        // Show visible in-app toast + chime for unseen unread alerts (even on first page load)
        var unseenToasts = items.filter(function (item) {
          return !item.is_read && !hasToastBeenShown(item);
        });
        if (unseenToasts.length > 0) {
          if (initialSyncDone) {
            playReadChime();
          }
          unseenToasts.slice(0, 3).forEach(function (item) {
            markToastShown(item);
            showInAppReadToast(item);
          });
        }

        // Dispatch OS Browser Push Notifications for newly arrived unread events
        if (initialSyncDone) {
          var newUnpushed = items.filter(function (item) {
            return !item.is_read && !hasPushBeenSent(item);
          });
          newUnpushed.slice(0, 3).forEach(function (item) {
            markPushSent(item);
            triggerOsPushNotification(item);
          });
        } else {
          items.forEach(function (item) {
            if (!item.is_read) {
              markPushSent(item);
            }
          });
        }

        initialSyncDone = true;
        renderBell();
        renderWidget();
      },
      complete: function () {
        isFetching = false;
      }
    });
  }

  function markSingleRead(notifId, targetUrl) {
    if (!notifId) {
      if (targetUrl) navigateToTarget(targetUrl);
      return;
    }

    state.notifications = state.notifications.map(function (n) {
      if (Number(n.id) === Number(notifId) && !n.is_read) {
        n.is_read = true;
        if (state.unreadCount > 0) state.unreadCount--;
        if (state.channelCounts[n.channel] > 0) state.channelCounts[n.channel]--;
        if (state.channelCounts.all > 0) state.channelCounts.all--;
      }
      return n;
    });
    renderBell();
    renderWidget();

    $.ajax({
      url: "/api/v3/notifications/mark-read/",
      type: "POST",
      dataType: "json",
      data: { id: notifId }
    });

    $("#v3ReadNotifWrap").removeClass("is-open");
    $("#v3ReadNotifBellBtn").attr("aria-expanded", "false");
    $('.v3-read-toast[data-toast-notif-id="' + notifId + '"]').remove();

    if (targetUrl) {
      navigateToTarget(targetUrl);
    }
  }

  function markAllRead(channel) {
    var ch = channel || "all";
    $.ajax({
      url: "/api/v3/notifications/mark-read/",
      type: "POST",
      dataType: "json",
      data: {
        mark_all: 1,
        channel: ch,
        agent_id: state.agentId
      },
      success: function () {
        $("#v3ReadToastContainer").empty();
        fetchReadNotifications();
      }
    });
  }

  function startPolling() {
    if (pollTimer) {
      clearInterval(pollTimer);
    }
    pollTimer = setInterval(function () {
      if (!document.hidden) {
        fetchReadNotifications();
      }
    }, POLL_INTERVAL_MS);
  }

  // Delegated UI Event Handlers (SPA-safe)
  $(document).on("click", "#v3ReadNotifBellBtn", function (e) {
    e.preventDefault();
    e.stopPropagation();
    var $wrap = $("#v3ReadNotifWrap");
    var willOpen = !$wrap.hasClass("is-open");
    $wrap.toggleClass("is-open", willOpen);
    $(this).attr("aria-expanded", willOpen ? "true" : "false");
    if (willOpen) {
      fetchReadNotifications();
    }
  });

  $(document).on("click", "#v3ReadNotifEnablePushBtn", function (e) {
    e.preventDefault();
    e.stopPropagation();
    if ("Notification" in window && typeof Notification.requestPermission === "function") {
      Notification.requestPermission().then(function () {
        renderPermissionBanner();
      });
    }
  });

  $(document).on("click", function (e) {
    var $wrap = $("#v3ReadNotifWrap");
    if ($wrap.length && !$(e.target).closest("#v3ReadNotifWrap").length) {
      $wrap.removeClass("is-open");
      $("#v3ReadNotifBellBtn").attr("aria-expanded", "false");
    }
  });

  $(document).on("click", "#v3ReadNotifWrap .v3-read-notif-tab", function (e) {
    e.preventDefault();
    e.stopPropagation();
    state.bellChannel = $(this).data("channel") || "all";
    renderBell();
  });

  $(document).on("click", "#v3ReadActivityWidget .v3-read-notif-tab", function (e) {
    e.preventDefault();
    state.widgetChannel = $(this).data("channel") || "all";
    renderWidget();
  });

  $(document).on("click", "#v3ReadNotifMarkAllBtn", function (e) {
    e.preventDefault();
    e.stopPropagation();
    markAllRead(state.bellChannel);
  });

  $(document).on("click", "#v3ReadWidgetMarkAllBtn", function (e) {
    e.preventDefault();
    markAllRead(state.widgetChannel);
  });

  $(document).on("click", "#v3ReadWidgetRefreshBtn", function (e) {
    e.preventDefault();
    fetchReadNotifications();
  });

  $(document).on("change", "#v3ReadWidgetAgentFilter", function () {
    state.agentId = $(this).val() || "all";
    fetchReadNotifications();
  });

  $(document).on("click", ".v3-read-toast-close", function (e) {
    e.preventDefault();
    e.stopPropagation();
    $(this).closest(".v3-read-toast").remove();
  });

  $(document).on("click", ".v3-read-notif-item, .v3-read-widget-item", function () {
    var notifId = $(this).data("notif-id");
    markSingleRead(notifId, null);
  });

  $(document).on("visibilitychange", function () {
    if (!document.hidden) {
      fetchReadNotifications();
    }
  });

  $(document).on("spa:loaded", function () {
    renderWidget();
    fetchReadNotifications();
  });

  $(document).ready(function () {
    fetchReadNotifications();
    startPolling();
  });
})();
