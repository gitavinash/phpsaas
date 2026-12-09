/**
 * V3 Appearance: Navigation & Menu Builder Controller
 * File: app/dashboard/v3/default/desktop/assets/js/menu.js
 */

(function ($) {
  "use strict";

  const V3MenuBuilderApp = {
    MAX_DEPTH: 3,
    delegatedBound: false,
    positionsCache: [],
    itemsTree: [],
    currentPosKey: "main_header",
    dragSrcPath: null,
    isSaving: false,

    esc: function (str) {
      return String(str == null ? "" : str)
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#39;");
    },

    notify: function (title, text, icon) {
      if (typeof Swal !== "undefined" && typeof Swal.fire === "function") {
        const brandHex =
          window.getComputedStyle(document.documentElement).getPropertyValue("--brand-700").trim() || "#4f46e5";
        const isV9Plus = Swal.version && parseInt(String(Swal.version).split(".")[0], 10) >= 9;
        const opts = {
          title: title,
          text: text,
          confirmButtonColor: /^#[0-9a-fA-F]{3,8}$/.test(brandHex) ? brandHex : "#4f46e5",
          timer: icon === "success" ? 1800 : undefined,
        };
        opts[isV9Plus ? "icon" : "type"] = icon || "info";
        Swal.fire(opts);
      } else {
        window.alert(title + ": " + text);
      }
    },

    init: function () {
      if (!$("#v3MenuBuilderApp").length) return;
      this.bindEventsOnce();
      this.loadMenuData("main_header", true);
    },

    loadMenuData: function (posKey, includeSources) {
      const self = this;
      $.ajax({
        url: "/api/v3/appearance/menu/",
        method: "GET",
        data: {
          name: posKey || "main_header",
          items_only: includeSources ? "0" : "1",
        },
        dataType: "json",
        success: function (res) {
          if (!res || Number(res.status) !== 200 || !res.data) return;
          const d = res.data;
          self.currentPosKey = d.position_key || "main_header";
          if (Array.isArray(d.positions)) {
            self.positionsCache = d.positions;
            self.renderPositionsSelect(self.positionsCache, self.currentPosKey);
          }
          if (d.sources) {
            self.renderSourceList("#v3MnCatList", d.sources.categories || [], "category");
            self.renderSourceList("#v3MnPageList", d.sources.pages || [], "page");
            self.renderSourceList("#v3MnTagList", d.sources.tags || [], "tag");
          }
          self.itemsTree = Array.isArray(d.items) ? d.items : [];
          self.renderTree();
        },
        error: function () {
          self.notify("Error", "Unable to load menu settings.", "error");
        },
      });
    },

    renderPositionsSelect: function (positions, selectedKey) {
      const $sel = $("#v3MnPositionSelect");
      let html = "";
      (positions || []).forEach(function (pos) {
        html +=
          '<option value="' +
          this.esc(pos.key) +
          '">' +
          this.esc(pos.label) +
          "</option>";
      }, this);
      html += '<option value="__NEW__">+ New Menu Position...</option>';
      $sel.html(html);
      if (selectedKey) {
        $sel.val(selectedKey);
      }
      this.syncPositionActions();
    },

    syncPositionActions: function () {
      const key = $("#v3MnPositionSelect").val();
      const posObj = this.positionsCache.find(function (p) {
        return p.key === key;
      });
      const label = posObj ? posObj.label : key || "Menu";
      $("#v3MnActivePosBadge").text(label);
      const isCustom = !!(posObj && !posObj.is_default);
      $("#v3MnRenamePosBtn").toggleClass("v3-mn-hidden", !isCustom);
      $("#v3MnDeletePosBtn").toggleClass("v3-mn-hidden", !isCustom);
    },

    renderSourceList: function (selector, items, kind) {
      const self = this;
      const $ul = $(selector);
      if (!items || !items.length) {
        $ul.html('<li class="v3-mn-source-empty">No ' + kind + " items available</li>");
        return;
      }
      const html = items
        .map(function (it) {
          const badgeText = kind === "tag" && it.count ? it.count + " · + Add" : "+ Add";
          return (
            '<li class="v3-mn-source-item" data-label="' +
            self.esc(it.label) +
            '" data-url="' +
            self.esc(it.url || "") +
            '">' +
            '<span class="v3-mn-source-name">' +
            self.esc(it.label) +
            "</span>" +
            '<span class="v3-mn-source-add">' +
            self.esc(badgeText) +
            "</span>" +
            "</li>"
          );
        })
        .join("");
      $ul.html(html);
    },

    getNodeAtPath: function (pathArr) {
      let arr = this.itemsTree;
      let node = null;
      for (let i = 0; i < pathArr.length; i++) {
        const idx = pathArr[i];
        if (!Array.isArray(arr) || idx < 0 || idx >= arr.length) return null;
        node = arr[idx];
        arr = node.children || [];
      }
      return node;
    },

    getParentListAtPath: function (pathArr) {
      if (!pathArr.length) return null;
      if (pathArr.length === 1) return this.itemsTree;
      const parentNode = this.getNodeAtPath(pathArr.slice(0, -1));
      if (!parentNode) return null;
      if (!Array.isArray(parentNode.children)) parentNode.children = [];
      return parentNode.children;
    },

    subtreeDepth: function (node) {
      if (!node || !Array.isArray(node.children) || !node.children.length) return 1;
      let max = 1;
      for (let i = 0; i < node.children.length; i++) {
        max = Math.max(max, 1 + this.subtreeDepth(node.children[i]));
      }
      return max;
    },

    parsePath: function (str) {
      return String(str || "")
        .split(".")
        .filter(function (s) {
          return s !== "";
        })
        .map(function (n) {
          return parseInt(n, 10);
        });
    },

    renderTree: function (expandAllFlag) {
      const self = this;
      const $root = $("#v3MenuRoot");
      const $empty = $("#v3MnEmptyState");

      if (!this.itemsTree || !this.itemsTree.length) {
        $root.empty();
        $empty.removeClass("v3-mn-hidden");
        return;
      }

      $empty.addClass("v3-mn-hidden");

      function renderNodes(list, prefix, depth) {
        let out = "";
        for (let i = 0; i < list.length; i++) {
          const item = list[i];
          const path = prefix ? prefix + "." + i : String(i);
          const canUp = i > 0;
          const canDown = i < list.length - 1;
          const canIndent = i > 0 && depth + self.subtreeDepth(item) <= self.MAX_DEPTH;
          const canOutdent = depth > 1;
          const editClass = expandAllFlag ? " is-editing" : "";

          out +=
            '<li class="v3-mn-item' +
            editClass +
            '" data-path="' +
            path +
            '" draggable="true">' +
              '<div class="v3-mn-row">' +
                '<div class="v3-mn-row-left">' +
                  '<span class="v3-mn-handle" title="Drag to reorder"><i class="fi fi-rr-menu-dots"></i></span>' +
                  '<div class="v3-mn-item-info">' +
                    '<span class="v3-mn-item-title">' + self.esc(item.label || "Untitled") + "</span>" +
                    (item.url ? '<span class="v3-mn-item-url">' + self.esc(item.url) + "</span>" : "") +
                  "</div>" +
                "</div>" +
                '<div class="v3-mn-row-actions">' +
                  '<button type="button" class="v3-mn-icon-btn v3-mn-move-up" title="Move Up"' + (canUp ? "" : " disabled") + '><i class="fi fi-rr-arrow-small-up"></i></button>' +
                  '<button type="button" class="v3-mn-icon-btn v3-mn-move-down" title="Move Down"' + (canDown ? "" : " disabled") + '><i class="fi fi-rr-arrow-small-down"></i></button>' +
                  '<button type="button" class="v3-mn-icon-btn v3-mn-indent" title="Nest under previous"' + (canIndent ? "" : " disabled") + '><i class="fi fi-rr-arrow-small-right"></i></button>' +
                  '<button type="button" class="v3-mn-icon-btn v3-mn-outdent" title="Move up one level"' + (canOutdent ? "" : " disabled") + '><i class="fi fi-rr-arrow-small-left"></i></button>' +
                  '<button type="button" class="v3-mn-icon-btn v3-mn-edit-toggle" title="Edit Item"><i class="fi fi-rr-edit"></i></button>' +
                  '<button type="button" class="v3-mn-icon-btn is-danger v3-mn-remove-item" title="Remove Item"><i class="fi fi-rr-cross-small"></i></button>' +
                "</div>" +
              "</div>" +
              '<div class="v3-mn-edit-box">' +
                '<div class="v3-mn-edit-grid">' +
                  '<div class="v3-mn-field">' +
                    "<label>Menu Name</label>" +
                    '<input type="text" class="v3-mn-input v3-mn-edit-label" value="' + self.esc(item.label || "") + '">' +
                  "</div>" +
                  '<div class="v3-mn-field">' +
                    "<label>URL</label>" +
                    '<input type="text" class="v3-mn-input v3-mn-edit-url" value="' + self.esc(item.url || "") + '">' +
                  "</div>" +
                "</div>" +
                '<div class="v3-mn-edit-actions">' +
                  '<button type="button" class="ev-btn ev-btn-ghost ev-btn-sm v3-mn-cancel-edit">Cancel</button>' +
                  '<button type="button" class="ev-btn ev-btn-primary ev-btn-sm v3-mn-apply-edit">Update Item</button>' +
                "</div>" +
              "</div>" +
              (Array.isArray(item.children) && item.children.length
                ? '<ol class="v3-mn-list">' + renderNodes(item.children, path, depth + 1) + "</ol>"
                : "") +
            "</li>";
        }
        return out;
      }

      $root.html(renderNodes(this.itemsTree, "", 1));
    },

    addItem: function (label, url) {
      this.itemsTree.push({
        label: String(label || "Untitled").trim() || "Untitled",
        url: String(url || "").trim(),
        children: [],
      });
      this.renderTree();
    },

    bindEventsOnce: function () {
      if (this.delegatedBound) return;
      this.delegatedBound = true;
      const self = this;

      // Left panel accordions
      $(document).on("click.v3Menu", ".v3-mn-acc-head", function (e) {
        e.preventDefault();
        const $acc = $(this).closest(".v3-mn-acc");
        const isOpen = $acc.hasClass("is-open");
        $acc.toggleClass("is-open", !isOpen);
        $(this).attr("aria-expanded", !isOpen ? "true" : "false");
      });

      // Live search in left lists
      $(document).on("input.v3Menu", "#v3MnCatSearch, #v3MnPageSearch, #v3MnTagSearch", function () {
        const $input = $(this);
        const query = String($input.val() || "").toLowerCase().trim();
        $input.siblings(".v3-mn-search-clear").toggleClass("v3-mn-hidden", query.length === 0);
        const $list = $input.closest(".v3-mn-acc-body").find(".v3-mn-source-list");
        $list.find("li.v3-mn-source-item").each(function () {
          const text = String($(this).find(".v3-mn-source-name").text() || "").toLowerCase();
          $(this).toggle(text.indexOf(query) !== -1);
        });
      });

      $(document).on("click.v3Menu", ".v3-mn-search-clear", function (e) {
        e.preventDefault();
        const target = $(this).attr("data-target");
        if (target) {
          $(target).val("").trigger("input");
        }
      });

      // Click source item to add
      $(document).on("click.v3Menu", ".v3-mn-source-item", function (e) {
        e.preventDefault();
        const label = $(this).attr("data-label") || $(this).find(".v3-mn-source-name").text();
        const url = $(this).attr("data-url") || "";
        self.addItem(label, url);
      });

      // Custom link add
      $(document).on("click.v3Menu", "#v3MnAddCustomBtn", function (e) {
        e.preventDefault();
        const label = ($("#v3MnCustomLabel").val() || "").trim();
        const url = ($("#v3MnCustomUrl").val() || "").trim();
        if (!label) {
          self.notify("Label Required", "Please enter a link label before adding.", "warning");
          $("#v3MnCustomLabel").trigger("focus");
          return;
        }
        self.addItem(label, url);
        $("#v3MnCustomLabel").val("");
        $("#v3MnCustomUrl").val("");
      });

      // Add blank item
      $(document).on("click.v3Menu", "#v3MnAddBlankBtn", function (e) {
        e.preventDefault();
        self.addItem("Untitled", "");
      });

      // Expand / Collapse / Clear
      $(document).on("click.v3Menu", "#v3MnExpandAllBtn", function (e) {
        e.preventDefault();
        $("#v3MenuRoot .v3-mn-item").addClass("is-editing");
      });

      $(document).on("click.v3Menu", "#v3MnCollapseAllBtn", function (e) {
        e.preventDefault();
        $("#v3MenuRoot .v3-mn-item").removeClass("is-editing");
      });

      $(document).on("click.v3Menu", "#v3MnClearAllBtn", function (e) {
        e.preventDefault();
        if (!self.itemsTree.length) return;
        self.itemsTree = [];
        self.renderTree();
      });

      // Menu item actions
      $(document).on("click.v3Menu", ".v3-mn-edit-toggle", function (e) {
        e.preventDefault();
        $(this).closest(".v3-mn-item").toggleClass("is-editing");
      });

      $(document).on("click.v3Menu", ".v3-mn-cancel-edit", function (e) {
        e.preventDefault();
        $(this).closest(".v3-mn-item").removeClass("is-editing");
      });

      $(document).on("click.v3Menu", ".v3-mn-apply-edit", function (e) {
        e.preventDefault();
        const $item = $(this).closest(".v3-mn-item");
        const path = self.parsePath($item.attr("data-path"));
        const node = self.getNodeAtPath(path);
        if (!node) return;
        node.label = ($item.find("> .v3-mn-edit-box .v3-mn-edit-label").val() || "").trim() || "Untitled";
        node.url = ($item.find("> .v3-mn-edit-box .v3-mn-edit-url").val() || "").trim();
        self.renderTree();
      });

      $(document).on("click.v3Menu", ".v3-mn-remove-item", function (e) {
        e.preventDefault();
        const path = self.parsePath($(this).closest(".v3-mn-item").attr("data-path"));
        const list = self.getParentListAtPath(path);
        const idx = path[path.length - 1];
        if (!list || idx < 0 || idx >= list.length) return;
        list.splice(idx, 1);
        self.renderTree();
      });

      $(document).on("click.v3Menu", ".v3-mn-move-up", function (e) {
        e.preventDefault();
        const path = self.parsePath($(this).closest(".v3-mn-item").attr("data-path"));
        const list = self.getParentListAtPath(path);
        const idx = path[path.length - 1];
        if (!list || idx <= 0) return;
        const temp = list[idx - 1];
        list[idx - 1] = list[idx];
        list[idx] = temp;
        self.renderTree();
      });

      $(document).on("click.v3Menu", ".v3-mn-move-down", function (e) {
        e.preventDefault();
        const path = self.parsePath($(this).closest(".v3-mn-item").attr("data-path"));
        const list = self.getParentListAtPath(path);
        const idx = path[path.length - 1];
        if (!list || idx < 0 || idx >= list.length - 1) return;
        const temp = list[idx + 1];
        list[idx + 1] = list[idx];
        list[idx] = temp;
        self.renderTree();
      });

      $(document).on("click.v3Menu", ".v3-mn-indent", function (e) {
        e.preventDefault();
        const path = self.parsePath($(this).closest(".v3-mn-item").attr("data-path"));
        const list = self.getParentListAtPath(path);
        const idx = path[path.length - 1];
        if (!list || idx <= 0) return;
        const moving = list[idx];
        if (path.length + self.subtreeDepth(moving) > self.MAX_DEPTH) {
          self.notify("Depth Limit", "Maximum of " + self.MAX_DEPTH + " menu levels allowed.", "warning");
          return;
        }
        list.splice(idx, 1);
        const prev = list[idx - 1];
        if (!Array.isArray(prev.children)) prev.children = [];
        prev.children.push(moving);
        self.renderTree();
      });

      $(document).on("click.v3Menu", ".v3-mn-outdent", function (e) {
        e.preventDefault();
        const path = self.parsePath($(this).closest(".v3-mn-item").attr("data-path"));
        if (path.length <= 1) return;
        const parentPath = path.slice(0, -1);
        const parentList = self.getParentListAtPath(parentPath);
        const parentIdx = parentPath[parentPath.length - 1];
        const curList = self.getParentListAtPath(path);
        const idx = path[path.length - 1];
        if (!parentList || !curList) return;
        const moving = curList.splice(idx, 1)[0];
        parentList.splice(parentIdx + 1, 0, moving);
        self.renderTree();
      });

      // Native HTML5 Drag-and-Drop reordering among siblings or top-level
      $(document).on("dragstart.v3Menu", "#v3MenuRoot .v3-mn-item", function (e) {
        e.stopPropagation();
        self.dragSrcPath = $(this).attr("data-path");
        $(this).addClass("is-dragging");
        if (e.originalEvent && e.originalEvent.dataTransfer) {
          e.originalEvent.dataTransfer.effectAllowed = "move";
          e.originalEvent.dataTransfer.setData("text/plain", self.dragSrcPath);
        }
      });

      $(document).on("dragover.v3Menu", "#v3MenuRoot .v3-mn-item", function (e) {
        e.preventDefault();
        e.stopPropagation();
        $(".v3-mn-item").removeClass("is-drag-over");
        $(this).addClass("is-drag-over");
      });

      $(document).on("dragleave.v3Menu", "#v3MenuRoot .v3-mn-item", function (e) {
        e.stopPropagation();
        $(this).removeClass("is-drag-over");
      });

      $(document).on("dragend.v3Menu", "#v3MenuRoot .v3-mn-item", function () {
        $(".v3-mn-item").removeClass("is-dragging is-drag-over");
        self.dragSrcPath = null;
      });

      $(document).on("drop.v3Menu", "#v3MenuRoot .v3-mn-item", function (e) {
        e.preventDefault();
        e.stopPropagation();
        $(".v3-mn-item").removeClass("is-drag-over is-dragging");
        const targetPathStr = $(this).attr("data-path");
        if (!self.dragSrcPath || self.dragSrcPath === targetPathStr) return;

        // Ignore drops onto descendants of dragged node
        if (targetPathStr.indexOf(self.dragSrcPath + ".") === 0) return;

        const srcPath = self.parsePath(self.dragSrcPath);
        const dstPath = self.parsePath(targetPathStr);
        const srcList = self.getParentListAtPath(srcPath);
        const dstList = self.getParentListAtPath(dstPath);
        if (!srcList || !dstList) return;

        const srcIdx = srcPath[srcPath.length - 1];
        const moving = srcList[srcIdx];
        if (!moving) return;

        if (dstPath.length + self.subtreeDepth(moving) - 1 > self.MAX_DEPTH) {
          self.notify("Depth Limit", "Maximum of " + self.MAX_DEPTH + " menu levels allowed.", "warning");
          return;
        }

        srcList.splice(srcIdx, 1);
        let dstIdx = dstPath[dstPath.length - 1];
        if (srcList === dstList && srcIdx < dstIdx) {
          dstIdx = Math.max(0, dstIdx);
        }
        dstList.splice(dstIdx, 0, moving);
        self.dragSrcPath = null;
        self.renderTree();
      });

      // Position dropdown change
      $(document).on("change.v3Menu", "#v3MnPositionSelect", function () {
        const val = $(this).val();
        if (val === "__NEW__") {
          const newName = (window.prompt("Enter new menu position name:") || "").trim();
          if (!newName) {
            $(this).val(self.currentPosKey);
            self.syncPositionActions();
            return;
          }
          const newKey = newName.toLowerCase().replace(/[^a-z0-9_\s-]+/g, "").replace(/[\s-]+/g, "_").replace(/^_+|_+$/g, "");
          if (!newKey) {
            $(this).val(self.currentPosKey);
            self.syncPositionActions();
            return;
          }
          if (!self.positionsCache.some(function (p) { return p.key === newKey; })) {
            self.positionsCache.push({ key: newKey, label: newName, is_default: false });
          }
          self.currentPosKey = newKey;
          self.renderPositionsSelect(self.positionsCache, newKey);
          self.itemsTree = [];
          self.renderTree();
          return;
        }

        self.currentPosKey = val;
        self.syncPositionActions();
        self.loadMenuData(val, false);
      });

      // Rename custom menu position
      $(document).on("click.v3Menu", "#v3MnRenamePosBtn", function (e) {
        e.preventDefault();
        const curKey = $("#v3MnPositionSelect").val();
        const posObj = self.positionsCache.find(function (p) { return p.key === curKey; });
        const curLabel = posObj ? posObj.label : curKey;
        const newName = (window.prompt("Rename menu position:", curLabel) || "").trim();
        if (!newName || newName === curLabel) return;

        $.ajax({
          url: "/api/v3/appearance/menu/",
          method: "POST",
          contentType: "application/json",
          data: JSON.stringify({ action: "rename", old_position: curKey, new_position: newName }),
          dataType: "json",
          success: function (res) {
            if (res && Number(res.status) === 200 && res.data) {
              self.currentPosKey = res.data.position_key || curKey;
              self.positionsCache = res.data.positions || self.positionsCache;
              self.renderPositionsSelect(self.positionsCache, self.currentPosKey);
              self.notify("Renamed", res.msg || "Menu renamed successfully.", "success");
            } else {
              self.notify("Error", (res && res.msg) || "Rename failed.", "error");
            }
          },
          error: function (xhr) {
            const msg = (xhr && xhr.responseJSON && xhr.responseJSON.msg) || "Rename failed.";
            self.notify("Error", msg, "error");
          },
        });
      });

      // Delete custom menu position
      $(document).on("click.v3Menu", "#v3MnDeletePosBtn", function (e) {
        e.preventDefault();
        const curKey = $("#v3MnPositionSelect").val();
        const posObj = self.positionsCache.find(function (p) { return p.key === curKey; });
        const curLabel = posObj ? posObj.label : curKey;
        if (!window.confirm("Delete menu position '" + curLabel + "'?")) return;

        $.ajax({
          url: "/api/v3/appearance/menu/",
          method: "POST",
          contentType: "application/json",
          data: JSON.stringify({ action: "delete", position: curKey }),
          dataType: "json",
          success: function (res) {
            if (res && Number(res.status) === 200) {
              self.notify("Deleted", res.msg || "Menu deleted successfully.", "success");
              self.loadMenuData("main_header", false);
            } else {
              self.notify("Error", (res && res.msg) || "Delete failed.", "error");
            }
          },
          error: function (xhr) {
            const msg = (xhr && xhr.responseJSON && xhr.responseJSON.msg) || "Delete failed.";
            self.notify("Error", msg, "error");
          },
        });
      });

      // Save menu
      $(document).on("click.v3Menu", "#v3MnSaveBtn", function (e) {
        e.preventDefault();
        if (self.isSaving) return;

        const posKey = $("#v3MnPositionSelect").val();
        if (!posKey || posKey === "__NEW__") {
          self.notify("Select Position", "Please select a valid menu position.", "warning");
          return;
        }

        // Sync any open edit inputs before saving
        $("#v3MenuRoot .v3-mn-item.is-editing").each(function () {
          const $item = $(this);
          const path = self.parsePath($item.attr("data-path"));
          const node = self.getNodeAtPath(path);
          if (node) {
            node.label = ($item.find("> .v3-mn-edit-box .v3-mn-edit-label").val() || "").trim() || node.label;
            node.url = ($item.find("> .v3-mn-edit-box .v3-mn-edit-url").val() || "").trim();
          }
        });

        const $btn = $("#v3MnSaveBtn");
        const $lbl = $("#v3MnSaveLabel");
        const origText = $lbl.text();
        $btn.prop("disabled", true);
        $lbl.text("Saving...");
        self.isSaving = true;

        $.ajax({
          url: "/api/v3/appearance/menu/",
          method: "POST",
          contentType: "application/json",
          data: JSON.stringify({
            action: "save",
            position: posKey,
            items: self.itemsTree,
          }),
          dataType: "json",
          success: function (res) {
            self.isSaving = false;
            $btn.prop("disabled", false);
            $lbl.text(origText);
            if (res && Number(res.status) === 200) {
              if (res.data && Array.isArray(res.data.positions)) {
                self.positionsCache = res.data.positions;
                self.renderPositionsSelect(self.positionsCache, res.data.position_key || posKey);
              }
              if (res.data && Array.isArray(res.data.items)) {
                self.itemsTree = res.data.items;
              }
              self.renderTree();
              self.notify("Saved", res.msg || "Menu saved successfully.", "success");
            } else {
              self.notify("Error", (res && res.msg) || "Failed to save menu.", "error");
            }
          },
          error: function (xhr) {
            self.isSaving = false;
            $btn.prop("disabled", false);
            $lbl.text(origText);
            const msg = (xhr && xhr.responseJSON && xhr.responseJSON.msg) || "Network error while saving menu.";
            self.notify("Error", msg, "error");
          },
        });
      });
    },
  };

  window.V3MenuBuilderApp = V3MenuBuilderApp;

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", function () {
      V3MenuBuilderApp.init();
    });
  } else {
    V3MenuBuilderApp.init();
  }

  $(document).on("spa:loaded", function () {
    V3MenuBuilderApp.init();
  });
})(jQuery);
