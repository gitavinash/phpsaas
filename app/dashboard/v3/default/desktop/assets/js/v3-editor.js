/**
 * V3 Modern Rich Text Editor
 * Path: /app/dashboard/v3/default/desktop/assets/js/v3-editor.js
 * Designed exclusively for Aleya V3 Dashboard.
 * Supports full formatting, sub/superscript, quote/code blocks, image upload & media library,
 * media/social/iframe embeds, tables, plain-paste mode, HTML source, and fullscreen.
 */

(function (window, $) {
  "use strict";

  const V3EditorDefaults = {
    minHeight: 340,
    maxHeight: null,
    placeholder: "Start writing your content here...",
    pastePlainDefault: true,
    mediaApiUrl: "/api/v3/events/media/",
    toolbar: [
      "history",
      "format",
      "size",
      "styling",
      "colors",
      "lists",
      "alignment",
      "blocks",
      "inserts",
      "tools"
    ]
  };

  function V3Editor(textarea, options) {
    this.$textarea = $(textarea);
    this.opts = $.extend({}, V3EditorDefaults, options);
    this.id = this.$textarea.attr("id") || "v3_editor_" + Math.random().toString(36).substring(2, 9);
    this.isSourceMode = false;
    this.isFullscreen = false;
    this.pastePlainMode = this.opts.pastePlainDefault !== false;
    this.savedRange = null;
    this.isExecuting = false;
    this.init();
  }

  V3Editor.prototype = {
    init: function () {
      const self = this;

      if (this.$textarea.next(".v3-wysiwyg-wrapper").length) {
        this.$textarea.next(".v3-wysiwyg-wrapper").remove();
      }

      this.$textarea.hide();

      this.$wrapper = $(`
        <div class="v3-wysiwyg-wrapper" id="wrap_${this.id}">
          <div class="v3-editor-toolbar" id="tb_${this.id}"></div>
          <div class="v3-editor-body-wrap">
            <div class="v3-editor-content" id="content_${this.id}" contenteditable="true" spellcheck="true" data-placeholder="${self.escapeHtml(self.opts.placeholder)}"></div>
            <textarea class="v3-editor-source-view" id="source_${this.id}" style="display: none;"></textarea>
          </div>
        </div>
      `);

      this.$toolbar = this.$wrapper.find(".v3-editor-toolbar");
      this.$content = this.$wrapper.find(".v3-editor-content");
      this.$source = this.$wrapper.find(".v3-editor-source-view");

      const initialHtml = this.$textarea.val() || "";
      this.$content.html(initialHtml);
      this.$source.val(initialHtml);

      this.buildToolbar();
      this.$textarea.after(this.$wrapper);
      this.bindEvents();
      this.syncPastePlainButtonState();
    },

    buildToolbar: function () {
      const tb = this.$toolbar;
      tb.empty();

      tb.append(`
        <div class="v3-tb-group" aria-label="History">
          <button type="button" class="v3-tb-btn" data-command="undo" title="Undo (Ctrl+Z)"><i class="fi fi-rr-undo"></i></button>
          <button type="button" class="v3-tb-btn" data-command="redo" title="Redo (Ctrl+Y)"><i class="fi fi-rr-redo"></i></button>
        </div>
        <div class="v3-tb-group" aria-label="Typography">
          <select class="v3-tb-select v3-format-select" title="Text Style">
            <option value="p">Normal</option>
            <option value="h1">Heading 1</option>
            <option value="h2">Heading 2</option>
            <option value="h3">Heading 3</option>
            <option value="h4">Heading 4</option>
            <option value="blockquote">Quote</option>
            <option value="pre">Code</option>
          </select>
          <select class="v3-tb-select v3-size-select" title="Font Size">
            <option value="">Size</option>
            <option value="12px">12px</option>
            <option value="14px">14px</option>
            <option value="16px">16px</option>
            <option value="18px">18px</option>
            <option value="20px">20px</option>
            <option value="24px">24px</option>
            <option value="28px">28px</option>
            <option value="32px">32px</option>
          </select>
        </div>
        <div class="v3-tb-group" aria-label="Text Formatting">
          <button type="button" class="v3-tb-btn" data-command="bold" title="Bold (Ctrl+B)"><i class="fi fi-rr-bold"></i></button>
          <button type="button" class="v3-tb-btn" data-command="italic" title="Italic (Ctrl+I)"><i class="fi fi-rr-italic"></i></button>
          <button type="button" class="v3-tb-btn" data-command="underline" title="Underline (Ctrl+U)"><i class="fi fi-rr-underline"></i></button>
          <button type="button" class="v3-tb-btn" data-command="strikeThrough" title="Strikethrough"><i class="fi fi-rr-strikethrough"></i></button>
          <button type="button" class="v3-tb-btn" data-command="subscript" title="Subscript"><i class="ri-subscript"></i></button>
          <button type="button" class="v3-tb-btn" data-command="superscript" title="Superscript"><i class="ri-superscript"></i></button>
        </div>
        <div class="v3-tb-group" aria-label="Colors">
          <label class="v3-tb-color-picker" title="Text Color">
            <i class="fi fi-rr-text"></i>
            <span class="v3-color-indicator" id="ind_text_${this.id}" style="background-color: #1e293b;"></span>
            <input type="color" class="v3-color-input" data-color-type="foreColor" value="#1e293b">
          </label>
          <label class="v3-tb-color-picker" title="Highlight Color">
            <i class="fi fi-rr-brush"></i>
            <span class="v3-color-indicator" id="ind_bg_${this.id}" style="background-color: #fef08a;"></span>
            <input type="color" class="v3-color-input" data-color-type="hiliteColor" value="#fef08a">
          </label>
          <button type="button" class="v3-tb-btn v3-btn-clear-format" title="Clear Formatting"><i class="fi fi-rr-eraser"></i></button>
        </div>
        <div class="v3-tb-group" aria-label="Lists">
          <button type="button" class="v3-tb-btn" data-command="insertUnorderedList" title="Bullet List"><i class="ri-list-unordered"></i></button>
          <button type="button" class="v3-tb-btn" data-command="insertOrderedList" title="Numbered List"><i class="ri-list-ordered"></i></button>
          <button type="button" class="v3-tb-btn" data-command="indent" title="Increase Indent (Tab)"><i class="ri-indent-increase"></i></button>
          <button type="button" class="v3-tb-btn" data-command="outdent" title="Decrease Indent (Shift+Tab)"><i class="ri-indent-decrease"></i></button>
        </div>
        <div class="v3-tb-group" aria-label="Alignment">
          <button type="button" class="v3-tb-btn" data-command="justifyLeft" title="Align Left"><i class="ri-align-left"></i></button>
          <button type="button" class="v3-tb-btn" data-command="justifyCenter" title="Align Center"><i class="ri-align-center"></i></button>
          <button type="button" class="v3-tb-btn" data-command="justifyRight" title="Align Right"><i class="ri-align-right"></i></button>
          <button type="button" class="v3-tb-btn" data-command="justifyFull" title="Justify"><i class="ri-align-justify"></i></button>
        </div>
        <div class="v3-tb-group" aria-label="Blocks">
          <button type="button" class="v3-tb-btn v3-btn-quote" data-block="blockquote" title="Quote"><i class="ri-double-quotes-l"></i></button>
          <button type="button" class="v3-tb-btn v3-btn-codeblock" data-block="pre" title="Code Block"><i class="ri-code-s-slash-line"></i></button>
          <button type="button" class="v3-tb-btn" data-command="insertHorizontalRule" title="Divider Line"><i class="fi fi-rr-minus"></i></button>
        </div>
        <div class="v3-tb-group" aria-label="Media and Inserts">
          <button type="button" class="v3-tb-btn v3-btn-link" title="Insert Link"><i class="ri-link"></i></button>
          <button type="button" class="v3-tb-btn" data-command="unlink" title="Remove Link"><i class="ri-link-unlink"></i></button>
          <button type="button" class="v3-tb-btn v3-btn-image" title="Insert Image"><i class="ri-image-add-line"></i></button>
          <button type="button" class="v3-tb-btn v3-btn-embed" title="Embed Video, Social Post or Map"><i class="ri-plug-line"></i></button>
          <button type="button" class="v3-tb-btn v3-btn-table" title="Insert Table"><i class="fi fi-rr-table"></i></button>
        </div>
        <div class="v3-tb-group v3-tb-group-right" aria-label="View Modes">
          <button type="button" class="v3-tb-btn v3-btn-paste-plain" title="Paste Plain Text: ON"><i class="ri-clipboard-line"></i></button>
          <button type="button" class="v3-tb-btn v3-btn-source" title="Toggle HTML Source"><i class="fi fi-rr-code-simple"></i></button>
          <button type="button" class="v3-tb-btn v3-btn-fullscreen" title="Fullscreen"><i class="fi fi-rr-expand"></i></button>
        </div>
      `);
    },

    bindEvents: function () {
      const self = this;

      this.$toolbar.on("mousedown", ".v3-tb-btn", function (e) {
        self.saveSelection();
        e.preventDefault();
      });

      this.$toolbar.on("click", ".v3-tb-btn[data-command]", function (e) {
        e.preventDefault();
        const cmd = $(this).data("command");
        self.execCommand(cmd);
        self.updateActiveButtons();
      });

      // Block toggle buttons (Quote / Code Block)
      this.$toolbar.on("click", ".v3-tb-btn[data-block]", function (e) {
        e.preventDefault();
        const targetTag = $(this).data("block");
        self.toggleBlockTag(targetTag);
      });

      // Clear Formatting
      this.$toolbar.on("click", ".v3-btn-clear-format", function (e) {
        e.preventDefault();
        self.clearFormatting();
      });

      // Format Select
      this.$toolbar.on("mousedown focus", ".v3-format-select", function () {
        self.saveSelection();
      });

      this.$toolbar.on("change", ".v3-format-select", function () {
        const val = $(this).val();
        if (val) {
          self.formatBlock(val);
        }
      });

      // Font Size Select (clean pixel spans)
      this.$toolbar.on("mousedown focus", ".v3-size-select", function () {
        self.saveSelection();
      });

      this.$toolbar.on("change", ".v3-size-select", function () {
        const pxSize = $(this).val();
        if (pxSize) {
          self.applyFontSizePx(pxSize);
          $(this).val("");
        }
      });

      // Color Pickers
      this.$toolbar.on("mousedown", ".v3-tb-color-picker", function () {
        self.saveSelection();
      });

      this.$toolbar.on("input change", ".v3-color-input", function () {
        const color = $(this).val();
        const colorType = $(this).data("color-type");
        const $ind = $(this).siblings(".v3-color-indicator");
        $ind.css("background-color", color);
        if (colorType === "hiliteColor") {
          try {
            self.execCommand("hiliteColor", color);
          } catch (err) {
            self.execCommand("backColor", color);
          }
        } else {
          self.execCommand(colorType, color);
        }
      });

      // Link, Image, Embed, Table modals
      this.$toolbar.on("click", ".v3-btn-link", function (e) {
        e.preventDefault();
        self.openLinkModal();
      });

      this.$toolbar.on("click", ".v3-btn-image", function (e) {
        e.preventDefault();
        self.openImageModal();
      });

      this.$toolbar.on("click", ".v3-btn-embed", function (e) {
        e.preventDefault();
        self.openEmbedModal();
      });

      this.$toolbar.on("click", ".v3-btn-table", function (e) {
        e.preventDefault();
        self.openTableModal();
      });

      // Paste Plain Text toggle
      this.$toolbar.on("click", ".v3-btn-paste-plain", function (e) {
        e.preventDefault();
        self.pastePlainMode = !self.pastePlainMode;
        self.syncPastePlainButtonState();
      });

      // HTML Source Toggle
      this.$toolbar.on("click", ".v3-btn-source", function (e) {
        e.preventDefault();
        self.toggleSourceMode();
      });

      // Fullscreen Toggle
      this.$toolbar.on("click", ".v3-btn-fullscreen", function (e) {
        e.preventDefault();
        self.toggleFullscreen();
      });

      // Content editing sync
      this.$content.on("input keyup mouseup blur", function () {
        self.saveSelection();
        self.syncToTextarea();
        self.updateActiveButtons();
      });

      // Plain-text paste interceptor
      this.$content.on("paste", function (e) {
        if (!self.pastePlainMode || self.isSourceMode) {
          setTimeout(function () {
            self.saveSelection();
            self.syncToTextarea();
          }, 0);
          return;
        }
        const oe = e.originalEvent;
        const clip = oe && oe.clipboardData ? oe.clipboardData : window.clipboardData;
        if (!clip) return;
        const plainText = clip.getData("text/plain");
        if (typeof plainText === "string") {
          e.preventDefault();
          self.saveSelection();
          const escaped = self.escapeHtml(plainText).replace(/\r?\n/g, "<br>");
          self.insertHtmlAtCursor(escaped);
        }
      });

      // Tab key inside lists or pre blocks
      this.$content.on("keydown", function (e) {
        if (e.key === "Tab") {
          const sel = window.getSelection();
          if (sel && sel.anchorNode) {
            const $li = $(sel.anchorNode).closest("li");
            if ($li.length && $.contains(self.$content[0], $li[0])) {
              e.preventDefault();
              self.execCommand(e.shiftKey ? "outdent" : "indent");
            }
          }
        }
      });

      this.$source.on("input keyup paste", function () {
        const html = $(this).val();
        self.$content.html(html);
        self.$textarea.val(html).trigger("input").trigger("change");
      });

      $(document).on("selectionchange.v3editor_" + self.id, function () {
        if (self.isExecuting) return;
        const sel = window.getSelection();
        if (sel && sel.anchorNode && ($.contains(self.$content[0], sel.anchorNode) || self.$content[0] === sel.anchorNode)) {
          self.saveSelection();
          self.updateActiveButtons();
        }
      });
    },

    syncPastePlainButtonState: function () {
      const $btn = this.$toolbar.find(".v3-btn-paste-plain");
      if (!$btn.length) return;
      if (this.pastePlainMode) {
        $btn.addClass("v3-paste-active").attr("title", "Paste Plain Text: ON (click to paste formatted HTML)");
      } else {
        $btn.removeClass("v3-paste-active").attr("title", "Paste Plain Text: OFF (click to paste plain text)");
      }
    },

    execCommand: function (command, value) {
      if (this.isSourceMode) return;

      if (command === "insertUnorderedList" || command === "insertOrderedList") {
        this.applyList(command === "insertOrderedList" ? "ol" : "ul");
        return;
      }

      this.isExecuting = true;
      try {
        if (document.activeElement !== this.$content[0]) {
          this.$content[0].focus();
        }
        this.restoreSelection();
        document.execCommand(command, false, value !== undefined ? value : null);
      } catch (err) {
        console.warn("V3Editor execCommand error:", err);
      } finally {
        this.isExecuting = false;
      }

      this.saveSelection();
      this.syncToTextarea();
      this.updateActiveButtons();
    },

    insertHtmlAtCursor: function (html) {
      if (this.isSourceMode) {
        const cur = this.$source.val() || "";
        this.$source.val(cur + html).trigger("input");
        return true;
      }

      this.isExecuting = true;
      try {
        if (document.activeElement !== this.$content[0]) {
          this.$content[0].focus();
        }
        this.restoreSelection();

        const sel = window.getSelection();
        if (!sel || sel.rangeCount === 0) {
          this.$content.append(html);
        } else {
          const range = sel.getRangeAt(0);
          range.deleteContents();
          const holder = document.createElement("div");
          holder.innerHTML = html;
          const frag = document.createDocumentFragment();
          let lastNode = null;
          while (holder.firstChild) {
            lastNode = frag.appendChild(holder.firstChild);
          }
          range.insertNode(frag);
          if (lastNode) {
            const nextRange = range.cloneRange();
            nextRange.setStartAfter(lastNode);
            nextRange.collapse(true);
            sel.removeAllRanges();
            sel.addRange(nextRange);
            this.savedRange = nextRange.cloneRange();
          }
        }
      } catch (err) {
        this.$content.append(html);
      } finally {
        this.isExecuting = false;
      }

      this.syncToTextarea();
      this.updateActiveButtons();
      return true;
    },

    applyFontSizePx: function (pxSize) {
      if (this.isSourceMode || !pxSize) return;
      this.isExecuting = true;
      try {
        if (document.activeElement !== this.$content[0]) {
          this.$content[0].focus();
        }
        this.restoreSelection();
        const sel = window.getSelection();
        if (sel && sel.rangeCount > 0 && !sel.getRangeAt(0).collapsed) {
          document.execCommand("fontSize", false, "7");
          this.$content.find("font[size='7']").each(function () {
            const $span = $("<span></span>").css("fontSize", pxSize).html($(this).html());
            $(this).replaceWith($span);
          });
        } else {
          const span = document.createElement("span");
          span.style.fontSize = pxSize;
          span.innerHTML = "\u200B";
          if (sel && sel.rangeCount > 0) {
            const range = sel.getRangeAt(0);
            range.insertNode(span);
            const nextRange = document.createRange();
            nextRange.setStart(span.firstChild, 1);
            nextRange.collapse(true);
            sel.removeAllRanges();
            sel.addRange(nextRange);
            this.savedRange = nextRange.cloneRange();
          }
        }
      } catch (err) {
        console.warn("V3Editor fontSize error:", err);
      } finally {
        this.isExecuting = false;
      }
      this.syncToTextarea();
      this.updateActiveButtons();
    },

    toggleBlockTag: function (tagName) {
      if (this.isSourceMode) return;
      const clean = String(tagName || "p").toLowerCase();
      this.restoreSelection();
      const sel = window.getSelection();
      let currentBlock = null;
      if (sel && sel.anchorNode) {
        let node = sel.anchorNode.nodeType === Node.TEXT_NODE ? sel.anchorNode.parentNode : sel.anchorNode;
        const $match = $(node).closest(clean);
        if ($match.length && ($.contains(this.$content[0], $match[0]) || this.$content[0] === $match[0])) {
          currentBlock = $match[0];
        }
      }
      this.formatBlock(currentBlock ? "p" : clean);
    },

    clearFormatting: function () {
      if (this.isSourceMode) return;
      this.execCommand("removeFormat");
      const sel = window.getSelection();
      if (sel && sel.rangeCount > 0 && !sel.getRangeAt(0).collapsed) {
        const range = sel.getRangeAt(0);
        const $container = $(range.commonAncestorContainer.nodeType === 3 ? range.commonAncestorContainer.parentNode : range.commonAncestorContainer);
        $container.find("font, span").addBack("font, span").each(function () {
          if ($.contains($container[0], this) || $container[0] === this) {
            $(this).removeAttr("style").removeAttr("color").removeAttr("size");
          }
        });
        this.syncToTextarea();
      }
    },

    applyList: function (listType) {
      if (this.isSourceMode) return;
      this.isExecuting = true;

      try {
        if (document.activeElement !== this.$content[0]) {
          this.$content[0].focus();
        }
        this.restoreSelection();

        const sel = window.getSelection();
        if (!sel || sel.rangeCount === 0) {
          this.isExecuting = false;
          return;
        }

        const range = sel.getRangeAt(0);
        const text = this.$content.text().trim();
        const html = this.$content.html().trim();
        if (!text && (!html || html === "<br>" || html === "<p><br></p>")) {
          this.$content.html(`<${listType}><li><br></li></${listType}>`);
          const li = this.$content.find("li")[0];
          if (li) {
            const newRange = document.createRange();
            newRange.setStart(li, 0);
            newRange.collapse(true);
            sel.removeAllRanges();
            sel.addRange(newRange);
            this.savedRange = newRange.cloneRange();
          }
          this.syncToTextarea();
          this.updateActiveButtons();
          return;
        }

        let node = range.commonAncestorContainer;
        if (node.nodeType === Node.TEXT_NODE) node = node.parentNode;
        const $closestList = $(node).closest("ul, ol");
        const insideEditor = $closestList.length && ($.contains(this.$content[0], $closestList[0]) || this.$content[0] === $closestList[0]);

        if (insideEditor) {
          document.execCommand(listType === "ol" ? "insertOrderedList" : "insertUnorderedList", false, null);
          this.saveSelection();
          this.syncToTextarea();
          this.updateActiveButtons();
          return;
        }

        if (!range.collapsed) {
          const fragment = range.cloneContents();
          const temp = document.createElement("div");
          temp.appendChild(fragment);

          const fragmentHtml = temp.innerHTML;
          const hasBreaks = /<br\s*\/?>/i.test(fragmentHtml) || /<\/(p|div|li|h[1-6])>/i.test(fragmentHtml) || /\r?\n/.test(temp.textContent || "");

          if (hasBreaks) {
            let cleaned = fragmentHtml
              .replace(/<br\s*\/?>/gi, "\n")
              .replace(/<\/(p|div|li|h[1-6]|tr)>/gi, "\n")
              .replace(/<(p|div|li|h[1-6]|tr)[^>]*>/gi, "");

            let lines = cleaned
              .split(/\r?\n/)
              .map(l => l.trim().replace(/^[\*\-\•\–\—]\s*/, "").replace(/^\d+[\.\)]\s*/, ""))
              .filter(l => l.length > 0 && l !== "<br>");

            if (lines.length > 1) {
              range.deleteContents();

              const listEl = document.createElement(listType);
              lines.forEach(lineText => {
                const li = document.createElement("li");
                li.innerHTML = lineText;
                listEl.appendChild(li);
              });

              range.insertNode(listEl);

              const parent = listEl.parentNode;
              if (parent && parent !== this.$content[0]) {
                if (parent.tagName === "P" || parent.tagName === "DIV") {
                  parent.parentNode.insertBefore(listEl, parent);
                  if (!parent.textContent.trim() && !parent.querySelector("img, input, table")) {
                    parent.parentNode.removeChild(parent);
                  }
                }
              }

              const lastLi = $(listEl).find("li").last()[0];
              if (lastLi) {
                const newRange = document.createRange();
                newRange.selectNodeContents(lastLi);
                newRange.collapse(false);
                sel.removeAllRanges();
                sel.addRange(newRange);
                this.savedRange = newRange.cloneRange();
              }

              this.syncToTextarea();
              this.updateActiveButtons();
              return;
            }
          }
        }

        document.execCommand(listType === "ol" ? "insertOrderedList" : "insertUnorderedList", false, null);
        this.saveSelection();
        this.syncToTextarea();
        this.updateActiveButtons();
      } catch (err) {
        console.warn("applyList error:", err);
      } finally {
        this.isExecuting = false;
      }
    },

    saveSelection: function () {
      const sel = window.getSelection();
      if (sel && sel.rangeCount > 0) {
        const range = sel.getRangeAt(0);
        if (
          $.contains(this.$content[0], range.commonAncestorContainer) ||
          this.$content[0] === range.commonAncestorContainer
        ) {
          this.savedRange = range.cloneRange();
        }
      }
    },

    restoreSelection: function () {
      const sel = window.getSelection();
      if (!sel) return;

      if (this.savedRange) {
        try {
          if (
            $.contains(this.$content[0], this.savedRange.commonAncestorContainer) ||
            this.$content[0] === this.savedRange.commonAncestorContainer
          ) {
            sel.removeAllRanges();
            sel.addRange(this.savedRange);
            return;
          }
        } catch (e) {}
      }

      try {
        const range = document.createRange();
        range.selectNodeContents(this.$content[0]);
        range.collapse(false);
        sel.removeAllRanges();
        sel.addRange(range);
        this.savedRange = range.cloneRange();
      } catch (e) {}
    },

    syncToTextarea: function () {
      const html = this.$content.html();
      this.$source.val(html);
      this.$textarea.val(html).trigger("input").trigger("change");
    },

    formatBlock: function (tag) {
      if (this.isSourceMode) return;
      this.isExecuting = true;

      try {
        if (document.activeElement !== this.$content[0]) {
          this.$content[0].focus();
        }
        this.restoreSelection();

        const cleanTag = String(tag).toLowerCase().replace(/[<>]/g, "");
        let success = false;
        try {
          success = document.execCommand("formatBlock", false, `<${cleanTag}>`);
        } catch (e) {}
        if (!success) {
          try {
            document.execCommand("formatBlock", false, cleanTag);
          } catch (e) {}
        }
      } catch (err) {
        console.warn("formatBlock error:", err);
      } finally {
        this.isExecuting = false;
      }

      this.saveSelection();
      this.syncToTextarea();
      this.updateActiveButtons();
    },

    updateActiveButtons: function () {
      const self = this;
      const commands = [
        "bold", "italic", "underline", "strikeThrough",
        "subscript", "superscript",
        "justifyLeft", "justifyCenter", "justifyRight", "justifyFull",
        "insertUnorderedList", "insertOrderedList"
      ];

      commands.forEach(function (cmd) {
        let isActive = false;
        try {
          isActive = document.queryCommandState ? document.queryCommandState(cmd) : false;
        } catch (e) {}
        self.$toolbar.find(`.v3-tb-btn[data-command='${cmd}']`).toggleClass("active", !!isActive);
      });

      try {
        let blockVal = "p";
        const sel = window.getSelection();
        if (sel && sel.rangeCount > 0) {
          let node = sel.anchorNode;
          if (node) {
            if (node.nodeType === Node.TEXT_NODE) node = node.parentNode;
            const $block = $(node).closest("p, h1, h2, h3, h4, h5, h6, blockquote, pre", self.$content[0]);
            if ($block.length && ($.contains(self.$content[0], $block[0]) || self.$content[0] === $block[0])) {
              blockVal = $block[0].tagName.toLowerCase();
            }
          }
        }

        self.$toolbar.find(".v3-btn-quote").toggleClass("active", blockVal === "blockquote");
        self.$toolbar.find(".v3-btn-codeblock").toggleClass("active", blockVal === "pre");

        const $formatSelect = self.$toolbar.find(".v3-format-select");
        if ($formatSelect.length && (!document.activeElement || !document.activeElement.classList.contains("v3-format-select"))) {
          if ($formatSelect.find(`option[value='${blockVal}']`).length) {
            $formatSelect.val(blockVal);
          } else {
            $formatSelect.val("p");
          }
        }
      } catch (e) {}
    },

    /* ------------------------------------------------------------
     * SweetAlert Helpers (Compatible with SweetAlert2 v7.x & v9+)
     * ------------------------------------------------------------ */
    isSwalConfirmed: function (result) {
      if (!result) return false;
      if (result.dismiss !== undefined && result.dismiss !== null) return false;
      if (result.isConfirmed !== undefined) return Boolean(result.isConfirmed);
      return Boolean(result.value !== undefined ? result.value : result === true);
    },

    showSwalValidation: function (msg) {
      if (window.Swal && typeof window.Swal.showValidationMessage === "function") {
        window.Swal.showValidationMessage(msg);
      } else if (window.Swal && typeof window.Swal.showValidationError === "function") {
        window.Swal.showValidationError(msg);
      }
    },

    fireModal: function (opts, onReadyCallback) {
      if (!window.Swal || typeof window.Swal.fire !== "function") {
        return null;
      }
      const supportsDidOpen =
        typeof window.Swal.isValidParameter === "function"
          ? window.Swal.isValidParameter("didOpen")
          : parseInt(String(window.Swal.version || "0").split(".")[0], 10) >= 10;

      const safeOpts = Object.assign({}, opts);
      if (typeof onReadyCallback === "function") {
        safeOpts[supportsDidOpen ? "didOpen" : "onOpen"] = onReadyCallback;
      }
      return window.Swal.fire(safeOpts);
    },

    /* ------------------------------------------------------------
     * Modals: Link, Table, Image (Upload + Library), Embed (Media/Post)
     * ------------------------------------------------------------ */
    openLinkModal: function () {
      const self = this;
      self.saveSelection();
      const selectedText = window.getSelection().toString();

      const promise = self.fireModal({
        title: "Insert Link",
        html: `
          <div class="v3-modal-fields">
            <label for="swal_link_url">Link URL (e.g. https://...)</label>
            <input id="swal_link_url" class="v3-modal-input" placeholder="https://example.com">
            <label for="swal_link_text">Display Text</label>
            <input id="swal_link_text" class="v3-modal-input" value="${self.escapeHtml(selectedText)}" placeholder="Click here">
            <label class="v3-modal-check"><input type="checkbox" id="swal_link_newtab" checked> <span>Open in new tab</span></label>
          </div>
        `,
        focusConfirm: false,
        showCancelButton: true,
        confirmButtonColor: "#4f46e5",
        confirmButtonText: "Insert Link",
        preConfirm: function () {
          const url = String($("#swal_link_url").val() || "").trim();
          const text = String($("#swal_link_text").val() || "").trim();
          const newTab = $("#swal_link_newtab").is(":checked");
          if (!url || /^javascript:/i.test(url)) {
            self.showSwalValidation("Please enter a valid URL.");
            return false;
          }
          return { url: url, text: text || url, newTab: newTab };
        }
      });

      if (promise) {
        promise.then(function (result) {
          if (!self.isSwalConfirmed(result) || !result.value) return;
          let finalUrl = result.value.url;
          if (!/^https?:\/\//i.test(finalUrl) && !finalUrl.startsWith("/") && !finalUrl.startsWith("mailto:") && !finalUrl.startsWith("tel:")) {
            finalUrl = "https://" + finalUrl;
          }
          const targetAttr = result.value.newTab ? ' target="_blank" rel="noopener noreferrer"' : "";
          const linkHtml = `<a href="${self.escapeHtml(finalUrl)}"${targetAttr}>${self.escapeHtml(result.value.text)}</a>`;
          self.insertHtmlAtCursor(linkHtml);
        });
      } else {
        const url = prompt("Enter link URL:", "https://");
        if (url && !/^javascript:/i.test(url)) {
          self.execCommand("createLink", url);
        }
      }
    },

    openTableModal: function () {
      const self = this;
      self.saveSelection();

      const promise = self.fireModal({
        title: "Insert Table",
        html: `
          <div class="v3-modal-fields v3-modal-row">
            <div>
              <label for="swal_tbl_rows">Rows</label>
              <input type="number" id="swal_tbl_rows" class="v3-modal-input" value="3" min="1" max="20">
            </div>
            <div>
              <label for="swal_tbl_cols">Columns</label>
              <input type="number" id="swal_tbl_cols" class="v3-modal-input" value="3" min="1" max="10">
            </div>
          </div>
        `,
        focusConfirm: false,
        showCancelButton: true,
        confirmButtonColor: "#4f46e5",
        confirmButtonText: "Create Table",
        preConfirm: function () {
          const rows = parseInt($("#swal_tbl_rows").val(), 10) || 3;
          const cols = parseInt($("#swal_tbl_cols").val(), 10) || 3;
          return { rows: Math.min(20, Math.max(1, rows)), cols: Math.min(10, Math.max(1, cols)) };
        }
      });

      if (promise) {
        promise.then(function (result) {
          if (!self.isSwalConfirmed(result) || !result.value) return;
          let tableHtml = `<table class="v3-rich-table"><thead><tr>`;
          for (let c = 1; c <= result.value.cols; c++) {
            tableHtml += `<th>Header ${c}</th>`;
          }
          tableHtml += `</tr></thead><tbody>`;
          for (let r = 1; r <= result.value.rows; r++) {
            tableHtml += `<tr>`;
            for (let c = 1; c <= result.value.cols; c++) {
              tableHtml += `<td>Cell (${r}, ${c})</td>`;
            }
            tableHtml += `</tr>`;
          }
          tableHtml += `</tbody></table><p><br></p>`;
          self.insertHtmlAtCursor(tableHtml);
        });
      }
    },

    openImageModal: function () {
      const self = this;
      self.saveSelection();
      let selectedUrl = "";

      function loadLibrary(search) {
        const $grid = $("#v3ImgLibraryGrid");
        $grid.html('<div class="v3-media-loading">Loading images...</div>');
        $.ajax({
          url: self.opts.mediaApiUrl,
          method: "GET",
          data: { search: search || "" },
          dataType: "json",
          success: function (res) {
            const items = (res && res.data && Array.isArray(res.data.images)) ? res.data.images : [];
            if (!items.length) {
              $grid.html('<div class="v3-media-loading">No uploaded images found yet.</div>');
              return;
            }
            let html = "";
            items.forEach(function (img) {
              const activeCls = selectedUrl === img.url ? " is-selected" : "";
              html += `<button type="button" class="v3-media-tile${activeCls}" data-url="${self.escapeHtml(img.url)}" title="${self.escapeHtml(img.title || "")}">
                <img src="${self.escapeHtml(img.url)}" alt="${self.escapeHtml(img.title || "")}">
              </button>`;
            });
            $grid.html(html);
          },
          error: function () {
            $grid.html('<div class="v3-media-loading">Could not load media library.</div>');
          }
        });
      }

      const promise = self.fireModal({
        title: "Insert Image",
        width: 560,
        html: `
          <div class="v3-modal-fields">
            <div class="v3-media-tabs">
              <button type="button" class="v3-media-tab is-active" data-tab="upload">Upload Image</button>
              <button type="button" class="v3-media-tab" data-tab="library">Media Library</button>
            </div>

            <div class="v3-media-panel" id="v3ImgPanelUpload">
              <label class="v3-media-dropzone" for="v3ImgUploadInput">
                <i class="fi fi-rr-cloud-upload"></i>
                <span id="v3ImgUploadStatus">Click to upload image (JPG, PNG, WEBP, GIF)</span>
                <input type="file" id="v3ImgUploadInput" accept="image/jpeg,image/png,image/webp,image/gif" style="display:none;">
              </label>
            </div>

            <div class="v3-media-panel" id="v3ImgPanelLibrary" style="display:none;">
              <input type="search" id="v3ImgLibrarySearch" class="v3-modal-input" placeholder="Search uploaded images...">
              <div class="v3-media-grid-picker" id="v3ImgLibraryGrid"></div>
            </div>

            <div id="v3ImgSelectedPreviewWrap" class="v3-selected-img-preview" style="display:none;">
              <img id="v3ImgSelectedPreview" src="" alt="Selected preview">
              <span id="v3ImgSelectedPath"></span>
            </div>

            <div class="v3-modal-row">
              <div>
                <label for="v3ImgWidth">Display Size</label>
                <select id="v3ImgWidth" class="v3-modal-input">
                  <option value="100%">Full Width (100%)</option>
                  <option value="75%">Medium (75%)</option>
                  <option value="50%">Half Width (50%)</option>
                  <option value="auto">Original Size</option>
                </select>
              </div>
              <div>
                <label for="v3ImgAlt">Alt Text</label>
                <input type="text" id="v3ImgAlt" class="v3-modal-input" placeholder="Describe image (optional)">
              </div>
            </div>
          </div>
        `,
        focusConfirm: false,
        showCancelButton: true,
        confirmButtonColor: "#4f46e5",
        confirmButtonText: "Insert Image",
        preConfirm: function () {
          if (!selectedUrl) {
            self.showSwalValidation("Please upload an image or pick one from the Media Library.");
            return false;
          }
          return {
            url: selectedUrl,
            width: $("#v3ImgWidth").val() || "100%",
            alt: String($("#v3ImgAlt").val() || "").trim()
          };
        }
      }, function () {
        let searchTimer = null;

        $(".v3-media-tab").on("click", function () {
          const tab = $(this).data("tab");
          $(".v3-media-tab").removeClass("is-active");
          $(this).addClass("is-active");
          if (tab === "library") {
            $("#v3ImgPanelUpload").hide();
            $("#v3ImgPanelLibrary").show();
            loadLibrary($("#v3ImgLibrarySearch").val());
          } else {
            $("#v3ImgPanelLibrary").hide();
            $("#v3ImgPanelUpload").show();
          }
        });

        $("#v3ImgLibrarySearch").on("input", function () {
          const q = $(this).val();
          clearTimeout(searchTimer);
          searchTimer = setTimeout(function () {
            loadLibrary(q);
          }, 250);
        });

        $(document).off("click.v3EditorImgTile").on("click.v3EditorImgTile", "#v3ImgLibraryGrid .v3-media-tile", function () {
          $("#v3ImgLibraryGrid .v3-media-tile").removeClass("is-selected");
          $(this).addClass("is-selected");
          selectedUrl = $(this).attr("data-url") || "";
          if (selectedUrl) {
            $("#v3ImgSelectedPreview").attr("src", selectedUrl);
            $("#v3ImgSelectedPath").text(selectedUrl);
            $("#v3ImgSelectedPreviewWrap").show();
          }
        });

        $("#v3ImgUploadInput").on("change", function () {
          const file = this.files && this.files[0];
          if (!file) return;
          const fd = new FormData();
          fd.append("file", file);
          $("#v3ImgUploadStatus").text("Uploading image...");
          $.ajax({
            url: self.opts.mediaApiUrl,
            method: "POST",
            data: fd,
            processData: false,
            contentType: false,
            dataType: "json",
            success: function (res) {
              if (res && res.status === 200 && res.data && res.data.url) {
                selectedUrl = res.data.url;
                $("#v3ImgUploadStatus").text("Uploaded: " + (res.data.title || "Image ready"));
                $("#v3ImgSelectedPreview").attr("src", selectedUrl);
                $("#v3ImgSelectedPath").text(selectedUrl);
                $("#v3ImgSelectedPreviewWrap").show();
              } else {
                $("#v3ImgUploadStatus").text((res && res.message) || "Upload failed. Try again.");
              }
            },
            error: function () {
              $("#v3ImgUploadStatus").text("Upload error. Please check file size/type.");
            }
          });
        });
      });

      if (promise) {
        promise.then(function (result) {
          $(document).off("click.v3EditorImgTile");
          if (!self.isSwalConfirmed(result) || !result.value || !result.value.url) return;
          const widthStyle = result.value.width === "auto"
            ? "max-width:100%;height:auto;"
            : "width:" + result.value.width + ";max-width:100%;height:auto;";
          const html = `<p><img src="${self.escapeHtml(result.value.url)}" alt="${self.escapeHtml(result.value.alt)}" style="${widthStyle}border-radius:8px;display:block;"></p>`;
          self.insertHtmlAtCursor(html);
        });
      }
    },

    buildEmbedFromInput: function (rawInput, forcedType) {
      const self = this;
      let text = String(rawInput || "").trim();
      if (!text) return null;

      // Strip any accidental <script> tags when handling raw embed/HTML
      const safeRaw = text.replace(/<script[\s\S]*?<\/script>/gi, "").trim();

      if (forcedType === "iframe" || /<iframe[\s\S]*?<\/iframe>/i.test(safeRaw)) {
        const match = safeRaw.match(/<iframe[\s\S]*?<\/iframe>/i);
        if (match && match[0]) {
          const iframeCode = match[0].replace(/on\w+\s*=\s*("[^"]*"|'[^']*'|[^\s>]+)/gi, "");
          if (/javascript:/i.test(iframeCode)) return null;
          return { html: iframeCode };
        }
        return null;
      }

      if (/^<blockquote[^>]*class=["'][^"']*(instagram-media|tiktok-embed)[^"']*["'][\s\S]*<\/blockquote>$/i.test(safeRaw)) {
        return { html: safeRaw };
      }

      const urlMatch = text.match(/https?:\/\/[^\s"'<>]+/i);
      let url = urlMatch ? urlMatch[0].replace(/[),.;]+$/, "") : text;
      if (!/^https?:\/\//i.test(url)) {
        url = "https://" + url;
      }
      if (/^javascript:/i.test(url)) return null;

      // YouTube
      if (forcedType === "youtube" || /youtube\.com|youtu\.be/i.test(url)) {
        let ytId = "";
        let m = url.match(/[?&]v=([^&#]+)/i) ||
          url.match(/youtu\.be\/([^?&#/]+)/i) ||
          url.match(/youtube\.com\/(?:shorts|embed|live)\/([^?&#/]+)/i);
        if (m && m[1]) ytId = m[1].replace(/[^a-zA-Z0-9_-]/g, "");
        if (!ytId) return null;
        return {
          html: `<div class="v3-embed-responsive"><iframe src="https://www.youtube.com/embed/${ytId}" title="YouTube video" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe></div>`
        };
      }

      // Vimeo
      if (forcedType === "vimeo" || /vimeo\.com/i.test(url)) {
        const vm = url.match(/vimeo\.com\/(?:video\/)?(\d+)/i);
        if (!vm || !vm[1]) return null;
        return {
          html: `<div class="v3-embed-responsive"><iframe src="https://player.vimeo.com/video/${vm[1]}" title="Vimeo video" frameborder="0" allow="autoplay; fullscreen; picture-in-picture" allowfullscreen></iframe></div>`
        };
      }

      // X / Twitter
      if (forcedType === "x" || /x\.com|twitter\.com/i.test(url)) {
        const xm = url.match(/\/status\/(\d+)/i);
        if (!xm || !xm[1]) return null;
        return {
          html: `<iframe src="https://platform.twitter.com/embed/Tweet.html?id=${xm[1]}&dnt=true" width="550" height="520" frameborder="0" scrolling="no" style="max-width:100%;border:0;" allowfullscreen="true" title="X post"></iframe>`
        };
      }

      // LinkedIn
      if (forcedType === "linkedin" || /linkedin\.com/i.test(url)) {
        const lm = url.match(/(?:activity|share)[:\/-](\d{10,})/i) || url.match(/-(\d{10,})-[^/?#]+/i);
        const src = lm && lm[1]
          ? `https://www.linkedin.com/embed/feed/update/urn:li:activity:${lm[1]}`
          : url;
        return {
          html: `<iframe src="${self.escapeHtml(src)}" height="620" width="504" frameborder="0" allowfullscreen="true" title="LinkedIn post" style="max-width:100%;border:0;"></iframe>`
        };
      }

      // Instagram
      if (forcedType === "instagram" || /instagram\.com\/(?:p|reel|tv)\//i.test(url)) {
        const ig = url.match(/instagram\.com\/(p|reel|tv)\/([^/?#]+)/i);
        if (!ig) return null;
        const embedUrl = `https://www.instagram.com/${ig[1].toLowerCase()}/${ig[2]}/embed`;
        return {
          html: `<iframe src="${self.escapeHtml(embedUrl)}" width="420" height="520" frameborder="0" scrolling="no" allowtransparency="true" style="max-width:100%;border:1px solid #e2e8f0;border-radius:10px;" title="Instagram post"></iframe>`
        };
      }

      // Facebook
      if (forcedType === "facebook" || /facebook\.com|fb\.watch/i.test(url)) {
        const fbSrc = "https://www.facebook.com/plugins/post.php?href=" + encodeURIComponent(url) + "&show_text=true&width=500";
        return {
          html: `<iframe src="${self.escapeHtml(fbSrc)}" width="500" height="560" style="border:none;overflow:hidden;max-width:100%;" scrolling="no" frameborder="0" allowfullscreen="true"></iframe>`
        };
      }

      // TikTok
      if (forcedType === "tiktok" || /tiktok\.com/i.test(url)) {
        const tm = url.match(/\/video\/(\d+)/i);
        if (tm && tm[1]) {
          return {
            html: `<iframe src="https://www.tiktok.com/embed/v2/${tm[1]}" width="340" height="600" frameborder="0" allowfullscreen style="max-width:100%;border:0;" title="TikTok video"></iframe>`
          };
        }
        return null;
      }

      // Google Maps
      if (forcedType === "maps" || /google\.[a-z.]+\/maps|maps\.google\.[a-z.]+|maps\.app\.goo\.gl/i.test(url)) {
        let mapSrc = url;
        if (!/output=embed|maps\/embed/i.test(url)) {
          if (/maps\.google\.[a-z.]+/i.test(url) && /[?&](?:q|ll)=/i.test(url)) {
            mapSrc = url + (url.indexOf("?") !== -1 ? "&" : "?") + "output=embed";
          } else {
            const placeMatch = url.match(/\/maps\/(?:place|search)\/([^/?#]+)/i);
            const qParam = placeMatch && placeMatch[1] ? decodeURIComponent(placeMatch[1].replace(/\+/g, " ")) : url;
            mapSrc = "https://maps.google.com/maps?q=" + encodeURIComponent(qParam) + "&output=embed";
          }
        }
        return {
          html: `<div class="v3-embed-responsive"><iframe src="${self.escapeHtml(mapSrc)}" frameborder="0" style="border:0;" allowfullscreen loading="lazy" title="Map"></iframe></div>`
        };
      }

      // Direct video (.mp4 / .webm / .mov)
      if (/\.(mp4|webm|ogg)(\?.*)?$/i.test(url)) {
        return {
          html: `<video controls playsinline style="width:100%;max-width:100%;border-radius:8px;"><source src="${self.escapeHtml(url)}"></video>`
        };
      }

      return null;
    },

    openEmbedModal: function () {
      const self = this;
      self.saveSelection();

      function updateLivePreview() {
        const size = $("#v3EmbedSize").val() || "100";
        const align = $("#v3EmbedAlign").val() || "center";
        const caption = String($("#v3EmbedCaption").val() || "").trim();
        const widthCss = size === "auto" ? "width:auto;max-width:100%;" : `width:${size}%;max-width:100%;`;
        let previewHtml = `<div style="text-align:${align};">`;
        previewHtml += `<div class="v3-embed-preview-card" style="display:inline-block;${widthCss}">`;
        previewHtml += `<div>Embed Preview</div><small>Size: ${size === "auto" ? "Auto" : size + "%"} | Align: ${align}</small></div>`;
        if (caption) {
          previewHtml += `<div class="v3-embed-preview-cap">${self.escapeHtml(caption)}</div>`;
        }
        previewHtml += `</div>`;
        $("#v3EmbedLivePreview").html(previewHtml);
      }

      const promise = self.fireModal({
        title: "Embed Media / Post",
        width: 520,
        html: `
          <div class="v3-modal-fields">
            <label for="v3EmbedType">Embed Provider</label>
            <select id="v3EmbedType" class="v3-modal-input">
              <option value="auto">Auto Detect (Recommended)</option>
              <option value="youtube">YouTube Video / Shorts</option>
              <option value="vimeo">Vimeo Video</option>
              <option value="instagram">Instagram Post / Reel</option>
              <option value="x">X / Twitter Post</option>
              <option value="linkedin">LinkedIn Post</option>
              <option value="facebook">Facebook Post / Video</option>
              <option value="tiktok">TikTok Video</option>
              <option value="maps">Google Maps</option>
              <option value="iframe">Raw &lt;iframe&gt; Embed Code</option>
            </select>

            <label for="v3EmbedInput">Paste URL or &lt;iframe&gt; Embed Code</label>
            <textarea id="v3EmbedInput" class="v3-modal-input v3-modal-textarea" rows="3" placeholder="https://www.youtube.com/watch?v=... or paste &lt;iframe&gt;...&lt;/iframe&gt;"></textarea>

            <div class="v3-modal-row">
              <div>
                <label for="v3EmbedSize">Size</label>
                <select id="v3EmbedSize" class="v3-modal-input">
                  <option value="100">Full (100%)</option>
                  <option value="75">Medium (75%)</option>
                  <option value="50">Small (50%)</option>
                  <option value="auto">Auto</option>
                </select>
              </div>
              <div>
                <label for="v3EmbedAlign">Position</label>
                <select id="v3EmbedAlign" class="v3-modal-input">
                  <option value="left">Left</option>
                  <option value="center" selected>Center</option>
                  <option value="right">Right</option>
                </select>
              </div>
            </div>

            <label for="v3EmbedCaption">Caption (Optional)</label>
            <input type="text" id="v3EmbedCaption" class="v3-modal-input" placeholder="Short caption shown below embed">

            <div id="v3EmbedLivePreview"></div>
          </div>
        `,
        focusConfirm: false,
        showCancelButton: true,
        confirmButtonColor: "#4f46e5",
        confirmButtonText: "Insert Embed",
        preConfirm: function () {
          const embedType = $("#v3EmbedType").val() || "auto";
          const source = String($("#v3EmbedInput").val() || "").trim();
          const size = $("#v3EmbedSize").val() || "100";
          const align = $("#v3EmbedAlign").val() || "center";
          const caption = String($("#v3EmbedCaption").val() || "").trim();

          if (!source) {
            self.showSwalValidation("Please paste a valid video/social URL or <iframe> embed code.");
            return false;
          }

          const embedData = self.buildEmbedFromInput(source, embedType);
          if (!embedData || !embedData.html) {
            self.showSwalValidation("Could not parse this link or <iframe> code. Try choosing Raw <iframe> mode or check the URL.");
            return false;
          }

          return { embedData: embedData, size: size, align: align, caption: caption };
        }
      }, function () {
        updateLivePreview();
        $("#v3EmbedSize, #v3EmbedAlign").on("change", updateLivePreview);
        $("#v3EmbedCaption").on("input", updateLivePreview);
      });

      if (promise) {
        promise.then(function (result) {
          if (!self.isSwalConfirmed(result) || !result.value || !result.value.embedData) return;
          const p = result.value;
          const widthCss = p.size === "auto" ? "width:auto;max-width:100%;" : `width:${p.size}%;max-width:100%;`;
          let finalHtml = `<div class="v3-embed-wrap" style="text-align:${p.align};margin:14px 0;">`;
          finalHtml += `<div class="v3-embed-inner" style="display:inline-block;${widthCss}">${p.embedData.html}</div>`;
          if (p.caption) {
            finalHtml += `<p class="v3-embed-caption">${self.escapeHtml(p.caption)}</p>`;
          }
          finalHtml += `</div><p><br></p>`;
          self.insertHtmlAtCursor(finalHtml);
        });
      }
    },

    toggleSourceMode: function () {
      this.isSourceMode = !this.isSourceMode;
      const $btn = this.$toolbar.find(".v3-btn-source");

      if (this.isSourceMode) {
        this.$source.val(this.$content.html());
        this.$content.hide();
        this.$source.show().focus();
        $btn.addClass("active").attr("title", "Back to Visual Editor");
      } else {
        this.$content.html(this.$source.val());
        this.$source.hide();
        this.$content.show().focus();
        $btn.removeClass("active").attr("title", "Toggle HTML Source");
        this.syncToTextarea();
      }
    },

    toggleFullscreen: function () {
      this.isFullscreen = !this.isFullscreen;
      const $btn = this.$toolbar.find(".v3-btn-fullscreen");
      this.$wrapper.toggleClass("v3-editor-fullscreen", this.isFullscreen);
      $("body").toggleClass("v3-editor-fs-locked", this.isFullscreen);

      if (this.isFullscreen) {
        $btn.find("i").attr("class", "fi fi-rr-compress");
        $btn.attr("title", "Exit Fullscreen (Esc)");
      } else {
        $btn.find("i").attr("class", "fi fi-rr-expand");
        $btn.attr("title", "Fullscreen");
      }
    },

    setContent: function (html) {
      const content = html || "";
      this.$content.html(content);
      this.$source.val(content);
      this.$textarea.val(content).trigger("input").trigger("change");
    },

    getContent: function () {
      if (this.isSourceMode) {
        return this.$source.val();
      }
      return this.$content.html();
    },

    escapeHtml: function (text) {
      if (!text) return "";
      return String(text)
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
    }
  };

  $.fn.v3Editor = function (options) {
    return this.each(function () {
      if (!$.data(this, "v3Editor")) {
        $.data(this, "v3Editor", new V3Editor(this, options));
      }
    });
  };

  $.fn.rte = function (options) {
    return this.v3Editor(options);
  };

  $(document).on("keydown.v3EditorFs", function (e) {
    if (e.key === "Escape") {
      $(".v3-wysiwyg-wrapper.v3-editor-fullscreen").each(function () {
        const editor = $(this).prev("textarea").data("v3Editor");
        if (editor && editor.isFullscreen) {
          editor.toggleFullscreen();
        }
      });
    }
  });

  window.V3Editor = V3Editor;
})(window, jQuery);
