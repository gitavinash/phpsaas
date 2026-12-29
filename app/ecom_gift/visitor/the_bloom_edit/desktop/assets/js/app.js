/**
 * The Bloom Edit Storefront Interactions & AJAX Workflows
 */

let isMainProductAddedToCart = false;

function popUpMessage(msgPostion, msgTxt, msgType) {
  if (msgType == 200) {
    msgType = "success";
  }

  Swal.fire({
    position: msgPostion || "center",
    icon: msgType,
    title: msgTxt,
    confirmButtonColor: "#183028",
    showConfirmButton: false,
    timer: 1800,
  });
}

function tbeShowCartToast(payload) {
  if (typeof Swal === "undefined" || typeof Swal.fire !== "function") {
    return;
  }

  var opts = typeof payload === "string" ? { heading: payload } : (payload || {});
  var heading = String(opts.heading || "Added to bag").trim();
  var productName = String(opts.productName || "").trim();
  var qty = parseInt(opts.qty, 10) || 1;
  var imageUrl = String(opts.image || "").trim();

  var contentWrap = document.createElement("div");
  contentWrap.className = "tbe-toast-content";

  if (imageUrl) {
    var thumb = document.createElement("img");
    thumb.className = "tbe-toast-thumb";
    thumb.src = imageUrl;
    thumb.alt = "";
    contentWrap.appendChild(thumb);
  }

  var textCol = document.createElement("div");
  textCol.className = "tbe-toast-text";

  var titleEl = document.createElement("p");
  titleEl.className = "tbe-toast-heading";
  titleEl.textContent = heading;
  textCol.appendChild(titleEl);

  if (productName) {
    var subEl = document.createElement("p");
    subEl.className = "tbe-toast-sub";
    subEl.textContent = (qty > 1 ? qty + " × " : "") + productName;
    textCol.appendChild(subEl);
  }

  contentWrap.appendChild(textCol);

  var bagLink = document.createElement("a");
  bagLink.href = "/checkout/";
  bagLink.className = "tbe-toast-bag-link";
  bagLink.textContent = "View Bag";
  contentWrap.appendChild(bagLink);

  Swal.fire({
    toast: true,
    position: "bottom-end",
    icon: "success",
    html: contentWrap,
    showConfirmButton: false,
    timer: 1900,
    timerProgressBar: true,
    customClass: {
      container: "tbe-swal-toast-container",
      popup: "tbe-swal-toast",
    },
    didOpen: function (toast) {
      toast.addEventListener("mouseenter", Swal.stopTimer);
      toast.addEventListener("mouseleave", Swal.resumeTimer);
      toast.addEventListener("focusin", Swal.stopTimer);
      toast.addEventListener("focusout", Swal.resumeTimer);
    },
  });
}

function tbeUpdateCartBadges(delta, itemMeta) {
  const step = parseInt(delta, 10) || 1;
  const meta = itemMeta || {};
  let resolvedCount = null;

  const $cartItems = $("#cartItems");
  if ($cartItems.length) {
    const current = parseInt($cartItems.text().trim(), 10) || 0;
    const nextCount = Math.max(0, current + step);
    resolvedCount = nextCount;
    $cartItems.text(nextCount);
    if (nextCount > 0) {
      $cartItems
        .removeClass("bg-gray-300 bg-[#EFE8DC] text-[#5E5650] border border-[#D4C8BA]")
        .addClass("bg-[#183028] text-white");
    }
    $cartItems.removeClass("is-bumped");
    if ($cartItems[0]) {
      void $cartItems[0].offsetWidth;
      $cartItems.addClass("is-bumped");
      setTimeout(function () {
        $cartItems.removeClass("is-bumped");
      }, 450);
    }
    const $bagLink = $cartItems.siblings('a[href="/checkout/"]');
    if ($bagLink.length) {
      $bagLink.attr("aria-label", "Shopping bag, " + nextCount + (nextCount === 1 ? " item" : " items"));
    }
  }

  const $cartCountPill = $(".tbe-cart-count-pill");
  if ($cartCountPill.length) {
    const currentPill = parseInt($cartCountPill.text().trim(), 10) || 0;
    const nextPill = resolvedCount !== null ? resolvedCount : Math.max(0, currentPill + step);
    resolvedCount = nextPill;
    $cartCountPill.text(nextPill + (nextPill === 1 ? " item" : " items"));
  }

  // Keep mini-bag dropdown & inline post-add confirmation bar synced cleanly after AJAX adds
  if (resolvedCount !== null && resolvedCount > 0) {
    const $statusEl = $("#tbeCartDropdownStatus");
    if ($statusEl.length) {
      $statusEl.text("");
      const icon = document.createElement("i");
      icon.className = "ri-checkbox-circle-line text-[#183028] mr-1";
      icon.setAttribute("aria-hidden", "true");
      const strong = document.createElement("strong");
      strong.className = "text-[#1C1A18] font-semibold";
      strong.textContent = String(resolvedCount);
      $statusEl[0].appendChild(icon);
      $statusEl[0].appendChild(document.createTextNode("You have "));
      $statusEl[0].appendChild(strong);
      $statusEl[0].appendChild(
        document.createTextNode(" curated " + (resolvedCount === 1 ? "item" : "items") + " ready for checkout.")
      );
    }

    const $checkoutCta = $("#tbeCartDropdown [data-cart-checkout-cta]");
    const $shopCta = $("#tbeCartDropdown [data-cart-shop-cta]");
    if ($checkoutCta.length) $checkoutCta.removeClass("hidden");
    if ($shopCta.length) {
      $shopCta.removeClass("tbe-btn-forest").addClass("tbe-btn-outline text-xs");
      $shopCta.find("span").text("Continue Shopping");
    }

    if (meta.productName) {
      const $lastWrap = $("#tbeCartLastAdded");
      const $lastImg = $("#tbeCartLastImg");
      const $lastTitle = $("#tbeCartLastTitle");
      const $lastMeta = $("#tbeCartLastMeta");
      if ($lastWrap.length) {
        $lastTitle.text(String(meta.productName));
        $lastMeta.text("Qty: " + (parseInt(meta.qty, 10) || step));
        if (meta.image && $lastImg.length) {
          $lastImg.attr("src", String(meta.image)).removeClass("hidden");
        }
        $lastWrap.removeClass("hidden");
      }
    }

    const $postAddBar = $("#pdpPostAddBar");
    if ($postAddBar.length) {
      const msgTarget = document.querySelector("#pdpPostAddMsg span");
      if (msgTarget) {
        msgTarget.textContent =
          "In your bag (" + resolvedCount + (resolvedCount === 1 ? " item" : " items") + " ready)";
      }
      $postAddBar.removeClass("hidden");
    }
  }

  const liveRegion = document.getElementById("tbeCartLiveRegion");
  if (liveRegion && resolvedCount !== null) {
    const label = meta.productName ? meta.productName + " added to bag." : "Item added to bag.";
    liveRegion.textContent = label + " " + resolvedCount + (resolvedCount === 1 ? " item" : " items") + " in bag.";
  }

  const cartCircle = document.querySelector(".crt-crcl");
  if (cartCircle) {
    const currentVal = parseInt(cartCircle.textContent.trim(), 10) || 0;
    const nextCircle = Math.max(0, currentVal + step);
    cartCircle.textContent = nextCircle;
    $("#cartNumber")
      .text(nextCircle)
      .css({ background: "#183028", color: "#fff" });
  }
}

function tbeParseCurrencyNumber(value) {
  if (typeof value === "number" && !Number.isNaN(value)) return value;
  const cleaned = String(value || "").replace(/[^0-9.]/g, "");
  const num = parseFloat(cleaned);
  return Number.isNaN(num) ? 0 : num;
}

function tbeFormatINR(amount) {
  const safe = Number(amount) || 0;
  return (
    "₹" +
    safe.toLocaleString("en-IN", {
      minimumFractionDigits: 2,
      maximumFractionDigits: 2,
    })
  );
}

$(document).ready(function () {
  // Legacy sticky purchase block support
  var $cartPurchase = $(".cart-purchase");
  function handleLegacySticky() {
    if (!$cartPurchase.length) return;
    if ($(window).width() > 768) {
      $(window)
        .off("scroll.tbeLegacySticky")
        .on("scroll.tbeLegacySticky", function () {
          if ($(window).scrollTop() > 200) {
            $cartPurchase.addClass("sticky");
          } else {
            $cartPurchase.removeClass("sticky");
          }
        });
    } else {
      $cartPurchase.removeClass("sticky");
      $(window).off("scroll.tbeLegacySticky");
    }
  }
  handleLegacySticky();
  $(window).on("resize.tbeLegacySticky", handleLegacySticky);

  // Header scroll elevation
  var $header = $("#site-header").length ? $("#site-header") : $("header");
  $(window).on("scroll.tbeHeader", function () {
    if ($(this).scrollTop() > 40) {
      $header.removeClass("header-transparent").addClass("header-solid");
    } else {
      $header.addClass("header-transparent").removeClass("header-solid");
    }
  });

  // PDP Sticky Action Bar + Add-on Filter Controls (re-binds after variant swap)
  function bindPdpStickyCta() {
    var $mediaSticky = $(".product-media-sticky");
    var $desktopStickyCta = $(".desktop-sticky-cta");
    var $desktopDefaultCta = $(".desktop-default-cta");
    var $productDetails = $(".product-details");

    $(window).off("scroll.tbePdpCta resize.tbePdpCta");

    if ($desktopStickyCta.length && $desktopDefaultCta.length) {
      function updatePdpStickyCta() {
        if (window.innerWidth < 768) {
          $desktopStickyCta.removeClass("is-active is-visible").css({ left: "", width: "" });
          $desktopDefaultCta.removeClass("is-hidden");
          return;
        }
        var defaultRect = $desktopDefaultCta[0].getBoundingClientRect();
        if (defaultRect.bottom < 80) {
          if ($productDetails.length && !$desktopStickyCta.hasClass("tbe-pdp-sticky")) {
            var detailsRect = $productDetails[0].getBoundingClientRect();
            $desktopStickyCta.css({
              left: detailsRect.left + "px",
              width: detailsRect.width + "px",
            });
          }
          $desktopStickyCta.addClass("is-active is-visible");
        } else {
          $desktopStickyCta.removeClass("is-active is-visible");
        }
      }

      updatePdpStickyCta();
      $(window).on("scroll.tbePdpCta resize.tbePdpCta", updatePdpStickyCta);
    } else if ($mediaSticky.length && $desktopStickyCta.length && $productDetails.length) {
      function updateLegacyPdpSticky() {
        if (window.innerWidth < 768) {
          $desktopStickyCta.removeClass("is-active").css({ left: "", width: "" });
          return;
        }
        var stickyTop = parseFloat(getComputedStyle($mediaSticky[0]).top) || 0;
        var mediaRect = $mediaSticky[0].getBoundingClientRect();
        var mediaHeight = $mediaSticky[0].offsetHeight;
        var isStuck = mediaRect.top <= stickyTop + 1 && mediaRect.bottom >= stickyTop + mediaHeight - 1;
        if (isStuck) {
          var detailsRect = $productDetails[0].getBoundingClientRect();
          $desktopStickyCta
            .css({ left: detailsRect.left + "px", width: detailsRect.width + "px" })
            .addClass("is-active");
        } else {
          $desktopStickyCta.removeClass("is-active");
        }
      }
      updateLegacyPdpSticky();
      $(window).on("scroll.tbePdpCta resize.tbePdpCta", updateLegacyPdpSticky);
    }
  }
  bindPdpStickyCta();

  $(document).on("click", ".addon-filter-btn", function () {
    var $btn = $(this);
    var selectedCategory = $btn.attr("data-category");
    var $filterBtns = $(".addon-filter-btn");
    var $cards = $(".addon-product-card");

    $filterBtns
      .removeClass("active is-active border-forest bg-forest border-[#183028] bg-[#183028] text-white border-primary text-primary")
      .addClass("border-[#D4C8BA] text-[#5E5650] bg-white")
      .attr("aria-pressed", "false");

    $btn
      .removeClass("border-[#D4C8BA] text-[#5E5650] bg-white")
      .addClass("active is-active border-[#183028] bg-[#183028] text-white")
      .attr("aria-pressed", "true");

    $cards.each(function () {
      var $card = $(this);
      if (selectedCategory === "all" || $card.attr("data-category") === selectedCategory) {
        $card.removeClass("hidden").show();
      } else {
        $card.addClass("hidden").hide();
      }
    });
  });

  function syncTriggerAddToCart(disabled, labelText) {
    $("[data-trigger-add-to-cart]").each(function () {
      var $trg = $(this);
      var $lbl = $trg.find("span").last();
      var $ico = $trg.find("i").first();
      if (!$trg.data("orig-label")) {
        $trg.data("orig-label", $lbl.length ? $lbl.text() : $trg.text());
      }
      if ($ico.length && !$trg.data("orig-icon-class")) {
        $trg.data("orig-icon-class", $ico.attr("class"));
      }
      var isRestore = labelText === "__restore__";
      var nextText = isRestore ? $trg.data("orig-label") : labelText;
      $trg.prop("disabled", Boolean(disabled));
      $trg.toggleClass("is-added", !isRestore && !disabled && /Added/i.test(String(labelText)));
      if ($ico.length) {
        if (disabled) {
          $ico.attr("class", "ri-loader-4-line tbe-spin");
        } else if (!isRestore && /Added/i.test(String(labelText))) {
          $ico.attr("class", "ri-check-line");
        } else {
          $ico.attr("class", $trg.data("orig-icon-class") || "ri-shopping-bag-line");
        }
      }
      if ($lbl.length) {
        $lbl.text(nextText);
      } else {
        $trg.text(nextText);
      }
    });
  }

  // Delegate sticky / mobile PDP buttons to #addToCart without inline onclick
  $(document).on("click", "[data-trigger-add-to-cart]", function (e) {
    e.preventDefault();
    var $mainBtn = $("#addToCart");
    if ($mainBtn.length) {
      $mainBtn.trigger("click");
    }
  });

  // Global product sorting across category/tag/search/filter pages
  $(document).on("change", 'select[name="sort"], .sorting', function () {
    var selected = $(this).val();
    var params = new URLSearchParams(window.location.search);
    if (!selected || selected === "#") {
      params.delete("sort");
    } else {
      params.set("sort", selected);
    }
    params.delete("page");
    var query = params.toString();
    window.location.href = window.location.pathname + (query ? "?" + query : "");
  });

  function tbeCacheButtonOriginals($btn) {
    if (!$btn.data("tbeOrigHtml")) {
      $btn.data("tbeOrigHtml", $btn.html());
    }
    var prevTimer = $btn.data("tbeResetTimer");
    if (prevTimer) {
      clearTimeout(prevTimer);
      $btn.removeData("tbeResetTimer");
    }
  }

  function tbeSetButtonLoading($btn, text) {
    tbeCacheButtonOriginals($btn);
    $btn.removeClass("is-added").prop("disabled", true).text("");
    var icon = document.createElement("i");
    icon.className = "ri-loader-4-line tbe-spin";
    icon.setAttribute("aria-hidden", "true");
    var span = document.createElement("span");
    span.textContent = text || "Adding...";
    $btn[0].appendChild(icon);
    $btn[0].appendChild(span);
  }

  function tbeRestoreButton($btn) {
    var orig = $btn.data("tbeOrigHtml");
    $btn.prop("disabled", false).removeClass("is-added");
    if (orig) {
      $btn.html(orig);
    }
  }

  function tbeShowButtonSuccess($btn, text, syncSticky) {
    $btn.prop("disabled", false).addClass("is-added").text("");
    var icon = document.createElement("i");
    icon.className = "ri-check-line";
    icon.setAttribute("aria-hidden", "true");
    var span = document.createElement("span");
    span.textContent = text || "Added";
    $btn[0].appendChild(icon);
    $btn[0].appendChild(span);

    var resetId = setTimeout(function () {
      tbeRestoreButton($btn);
      if (syncSticky) {
        syncTriggerAddToCart(false, "__restore__");
      }
    }, 1800);
    $btn.data("tbeResetTimer", resetId);
  }

  // Primary Add to Cart (Product & Event pages) - delegated for variant swaps
  $(document).on("click", "#addToCart", function (e) {
    e.preventDefault();
    var $btn = $(this);
    var rawInfo = $("#productInfo").attr("value") || $("#productInfo").val() || "";
    if (!rawInfo) return;

    var parts = rawInfo.split("_");
    var id = parts[0];
    var price = parts[1];
    var qty = parseInt($("#quantity").val(), 10) || parseInt(parts[2], 10) || 1;
    var itemType = $("#productInfo").attr("data-item-type") || "product";
    var fallbackTitle = $("h1").first().text().trim();
    var fallbackImg = $("#mainProductImage").attr("src") || "";

    tbeSetButtonLoading($btn, "Adding...");
    syncTriggerAddToCart(true, "Adding...");

    $.ajax({
      type: "POST",
      dataType: "json",
      data: {
        id: id,
        quantity: qty,
        price: price,
        itemType: itemType,
        type: "cart",
        action: "add",
      },
      success: function (data) {
        if (data && data.status == 200) {
          isMainProductAddedToCart = true;
          var resolvedName = (data.productName && String(data.productName).trim()) || fallbackTitle;
          var resolvedImg = (data.productImage && String(data.productImage).trim()) || fallbackImg;
          $("#addToCardPopUp").show();
          $("#selectedName").text(resolvedName);
          $("#selectedImg").attr("src", resolvedImg);
          $("#selectedQty").text(data.productQty || qty);

          tbeUpdateCartBadges(qty, {
            productName: resolvedName,
            image: resolvedImg,
            qty: qty,
          });

          if (
            data.relationType === "event" ||
            window.location.pathname.indexOf("/event") !== -1 ||
            $("#productInfo").attr("data-item-type") === "event"
          ) {
            window.location.href = "/checkout/";
          } else {
            tbeShowButtonSuccess($btn, "Added to Bag", true);
            syncTriggerAddToCart(false, "Added to Bag");
            tbeShowCartToast({
              heading: "Added to bag",
              productName: resolvedName,
              qty: qty,
              image: resolvedImg,
            });
          }
        } else {
          tbeRestoreButton($btn);
          syncTriggerAddToCart(false, "__restore__");
          popUpMessage("center", (data && data.msg) || "Could not add item to bag.", "error");
        }
      },
      error: function () {
        tbeRestoreButton($btn);
        syncTriggerAddToCart(false, "__restore__");
        popUpMessage("center", "Unable to add item right now. Please try again.", "error");
      },
    });
  });

  // Add-on product button on Product Detail page
  $(document).on("click", ".addAddOnProductToCart", function (e) {
    e.preventDefault();
    var $btn = $(this);
    var $allAddonBtns = $(".addAddOnProductToCart");
    var addonProductInfo = String($btn.data("info") || "");
    if (!addonProductInfo) return;

    var addonParts = addonProductInfo.split("_");
    var addonId = addonParts[0];
    var addonPrice = addonParts[1];
    var addonQtyVal = parseInt(addonParts[2], 10) || 1;
    var $card = $btn.closest(".addon-product-card");
    var addonTitle = $card.find("h3").text().trim() || "Floral pairing";
    var addonImg = $card.find("img").attr("src") || "";

    tbeSetButtonLoading($btn, "Adding...");
    $allAddonBtns.prop("disabled", true);

    if (!isMainProductAddedToCart && $("#productInfo").length) {
      var mainInfo = $("#productInfo").attr("value") || $("#productInfo").val() || "";
      var mainParts = mainInfo.split("_");
      var mainId = mainParts[0];
      var mainPrice = mainParts[1];
      var mainQty = parseInt($("#quantity").val(), 10) || parseInt(mainParts[2], 10) || 1;

      Promise.all([
        $.ajax({
          type: "POST",
          dataType: "json",
          data: { id: mainId, quantity: mainQty, price: mainPrice, itemType: "product", type: "cart", action: "add" },
        }),
        $.ajax({
          type: "POST",
          dataType: "json",
          data: { id: addonId, quantity: addonQtyVal, price: addonPrice, itemType: "product", type: "cart", action: "add" },
        }),
      ])
        .then(function (responses) {
          var mainData = responses[0];
          var addonData = responses[1];
          $allAddonBtns.prop("disabled", false);
          if (mainData && mainData.status == 200 && addonData && addonData.status == 200) {
            isMainProductAddedToCart = true;
            tbeUpdateCartBadges(mainQty + addonQtyVal, {
              productName: addonTitle,
              image: addonImg,
              qty: mainQty + addonQtyVal,
            });
            tbeShowButtonSuccess($btn, "Added", false);
            tbeShowCartToast({
              heading: "Curated pair added to bag",
              productName: addonTitle,
              qty: addonQtyVal,
              image: addonImg,
            });
          } else {
            tbeRestoreButton($btn);
            popUpMessage("center", (addonData && addonData.msg) || "Could not add pairing to bag.", "error");
          }
        })
        .catch(function () {
          $allAddonBtns.prop("disabled", false);
          tbeRestoreButton($btn);
          popUpMessage("center", "Unable to add pairing right now.", "error");
        });
    } else {
      $.ajax({
        type: "POST",
        dataType: "json",
        data: { id: addonId, quantity: addonQtyVal, price: addonPrice, itemType: "product", type: "cart", action: "add" },
        success: function (data) {
          $allAddonBtns.prop("disabled", false);
          if (data && data.status == 200) {
            tbeUpdateCartBadges(addonQtyVal, {
              productName: addonTitle,
              image: addonImg,
              qty: addonQtyVal,
            });
            tbeShowButtonSuccess($btn, "Added", false);
            tbeShowCartToast({
              heading: "Pairing added to bag",
              productName: addonTitle,
              qty: addonQtyVal,
              image: addonImg,
            });
          } else {
            tbeRestoreButton($btn);
            popUpMessage("center", (data && data.msg) || "Could not add pairing.", "error");
          }
        },
        error: function () {
          $allAddonBtns.prop("disabled", false);
          tbeRestoreButton($btn);
          popUpMessage("center", "Unable to add pairing right now.", "error");
        },
      });
    }
  });

  // Quick Add to Bag across listing cards
  $(document).on("click", ".quickAddToCart", function (e) {
    e.preventDefault();
    var $btn = $(this);
    var productInfo = String($btn.data("info") || "");
    if (!productInfo) return;

    var parts = productInfo.split("_");
    var id = parts[0];
    var price = parts[1];
    var qty = parseInt(parts[2], 10) || 1;
    var $card = $btn.closest(".product-card, .tbe-product-card");
    var cardTitle = $card.find(".tbe-product-title").text().trim();
    var cardImg = $card.find(".tbe-product-img").attr("src") || "";

    tbeSetButtonLoading($btn, "Adding...");

    $.ajax({
      type: "POST",
      dataType: "json",
      data: {
        id: id,
        quantity: qty,
        price: price,
        itemType: "product",
        type: "cart",
        action: "add",
      },
      success: function (data) {
        if (data && data.status == 200) {
          var resolvedName = (data.productName && String(data.productName).trim()) || cardTitle;
          var resolvedImg = (data.productImage && String(data.productImage).trim()) || cardImg;
          $("#addToCardPopUp").show();
          $("#selectedName").text(resolvedName);
          $("#selectedImg").attr("src", resolvedImg);
          $("#selectedQty").text(data.productQty || qty);

          tbeUpdateCartBadges(qty, {
            productName: resolvedName,
            image: resolvedImg,
            qty: qty,
          });
          tbeShowButtonSuccess($btn, "Added", false);
          tbeShowCartToast({
            heading: "Added to bag",
            productName: resolvedName,
            qty: qty,
            image: resolvedImg,
          });
        } else {
          tbeRestoreButton($btn);
          popUpMessage("center", (data && data.msg) || "Unable to add item.", "error");
        }
      },
      error: function () {
        tbeRestoreButton($btn);
        popUpMessage("center", "Unable to add item right now.", "error");
      },
    });
  });

  $("#closeAddToCartPopUp").on("click", function (e) {
    e.preventDefault();
    $("#addToCardPopUp").hide();
  });

  $("#online").on("click", function () {
    $(".shippingCharge").html("Free");
    var totaPrice = $("#subTotal").html();
    $("#finalPrice, #finalPrice2, #mobileFinalPrice").html(totaPrice);
  });

  $("#cod").on("click", function () {
    $(".shippingCharge").html("₹50");
    var totaPrice = tbeParseCurrencyNumber($("#finalPrice").text());
    var next = totaPrice + 50;
    $("#finalPrice, #finalPrice2, #mobileFinalPrice").text(tbeFormatINR(next));
  });

  $("#returnToCheckout").on("click", function () {
    $(".shipping-box").hide();
    $(".checkout-form").show();
  });

  function syncTriggerPayment(disabled, labelText) {
    $("[data-trigger-payment]").each(function () {
      var $trg = $(this);
      $trg.prop("disabled", Boolean(disabled));
      var $sp = $trg.find("span").last();
      if ($sp.length) {
        $sp.text(labelText);
      } else {
        $trg.text(labelText);
      }
    });
  }

  // Payment generation on /shipping/
  function handleContinueToPayment(e) {
    e.preventDefault();
    var $btn = $("#continueToPayment");
    if (!$btn.length || $btn.prop("disabled")) return;

    $btn.prop("disabled", true).text("Preparing Payment...");
    syncTriggerPayment(true, "Preparing Payment...");
    var couponCode = $("#couponCode").val() || "";
    var formData = $(".shipping-box").serializeArray();
    formData.push({ name: "coupon", value: couponCode });
    formData.push({ name: "type", value: "order" });
    formData.push({ name: "action", value: "generate" });
    formData.push({ name: "order", value: $("#orderId").val() });
    formData.push({ name: "paymentMode", value: "online" });

    $.ajax({
      type: "POST",
      dataType: "json",
      data: formData,
      success: function (data) {
        if (data && data.status == 200 && data.url) {
          window.location.href = data.url;
        } else {
          $btn.prop("disabled", false).text("Proceed to Payment");
          syncTriggerPayment(false, "Proceed to Payment");
          popUpMessage("center", (data && data.msg) || "Could not initiate payment.", "error");
        }
      },
      error: function () {
        $btn.prop("disabled", false).text("Proceed to Payment");
        syncTriggerPayment(false, "Proceed to Payment");
        popUpMessage("center", "Payment gateway request failed. Please try again.", "error");
      },
    });
  }

  $(document).on("click", "#continueToPayment", handleContinueToPayment);
  $(document).on("click", "[data-trigger-payment]", function (e) {
    e.preventDefault();
    var $payBtn = $("#continueToPayment");
    if ($payBtn.length) {
      $payBtn.trigger("click");
    }
  });
  $(document).on("submit", "form.shipping-box", handleContinueToPayment);

  // Coupon handling on /shipping/ (strips ₹ / commas safely for PHP (float)$cartPrice)
  if (!$("#couponCode").val()) {
    $(".checkCoupon").hide();
  }

  $("#couponCode").on("input", function () {
    if (String($(this).val() || "").trim().length > 0) {
      $(".checkCoupon").show();
    } else {
      $(".checkCoupon").hide();
    }
  });

  $(document).on("click", ".checkCoupon", function (e) {
    e.preventDefault();
    var $btn = $(this);
    var couponCode = String($("#couponCode").val() || "").trim();
    var paymentMode = "online";
    var rawAmount = $("#cartPrice").attr("data-amount");
    var cartPrice = rawAmount ? parseFloat(rawAmount) : tbeParseCurrencyNumber($("#cartPrice").text());

    if (!couponCode) {
      popUpMessage("center", "Please enter a coupon code.", "warning");
      return;
    }

    $btn.prop("disabled", true).text("Checking...");

    $.ajax({
      type: "POST",
      dataType: "json",
      data: {
        coupon: couponCode,
        paymentMode: paymentMode,
        cartPrice: cartPrice,
        type: "coupon",
        action: "validate",
      },
      success: function (data) {
        $btn.prop("disabled", false).text("Apply");
        if (data && data.status == 200) {
          $(".couponMsg").css("color", "#166534").text(data.msg || "Coupon applied.");
          var rawBaseTotal = $("#finalPrice").attr("data-base-total");
          var baseTotal = rawBaseTotal ? parseFloat(rawBaseTotal) : tbeParseCurrencyNumber($("#finalPrice").text());
          var discountAmt = parseFloat(data.discount) || 0;
          var updatedTotal = Math.max(0, baseTotal - discountAmt);
          var formattedTotal = tbeFormatINR(updatedTotal);
          $("#finalPrice, #mobileFinalPrice").text(formattedTotal);
          if ($("#couponDiscountRow").length && $("#couponDiscountAmount").length) {
            $("#couponDiscountAmount").text("-" + tbeFormatINR(discountAmt));
            $("#couponDiscountRow").removeClass("hidden");
          }
        } else {
          $(".couponMsg").css("color", "#991B1B").text((data && data.msg) || "Invalid coupon code.");
        }
      },
      error: function () {
        $btn.prop("disabled", false).text("Apply");
        $(".couponMsg").css("color", "#991B1B").text("Unable to validate coupon right now.");
      },
    });
  });

  // Quantity Control + Live Subtotal Sync (delegated for variant swaps)
  function syncPdpQtyTotals() {
    var $quantityInput = $("#quantity");
    var $decrease = $("#decrease-quantity");
    if (!$quantityInput.length) return;
    var val = parseInt($quantityInput.val(), 10);
    if (Number.isNaN(val) || val < 1) val = 1;
    if (val > 99) val = 99;
    $quantityInput.val(val);
    if ($decrease.length) {
      $decrease.prop("disabled", val <= 1).toggleClass("opacity-40 cursor-not-allowed", val <= 1);
    }
    var $infoEl = $("#productInfo");
    var unitPrice = parseFloat($infoEl.attr("data-unit-price"));
    var currency = $infoEl.attr("data-currency") || "₹";
    if (!Number.isNaN(unitPrice) && unitPrice > 0) {
      var formatted = currency + " " + Math.round(unitPrice * val).toLocaleString("en-IN");
      $("#pdpQtyTotal").text(formatted);
      $("#pdpMobilePrice").text(formatted);
    }
  }
  $(document).on("click", "#decrease-quantity", function () {
    var $quantityInput = $("#quantity");
    var val = parseInt($quantityInput.val(), 10) || 1;
    if (val > 1) {
      $quantityInput.val(val - 1);
      syncPdpQtyTotals();
    }
  });
  $(document).on("click", "#increase-quantity", function () {
    var $quantityInput = $("#quantity");
    var val = parseInt($quantityInput.val(), 10) || 1;
    if (val < 99) {
      $quantityInput.val(val + 1);
      syncPdpQtyTotals();
    }
  });
  $(document).on("input change", "#quantity", syncPdpQtyTotals);
  syncPdpQtyTotals();

  // Legacy Checkbox Styling (chocolate, card, vase)
  $('label[for="chocolate"], label[for="card"], label[for="vase"]').on("click", function (e) {
    e.preventDefault();
    var forAttr = $(this).attr("for");
    var $checkbox = $("#" + forAttr);
    var $checkIcon = $(this).find(".ri-check-line");
    var $customCheckbox = $(this).find(".checkbox-custom");
    $checkbox.prop("checked", !$checkbox.prop("checked"));
    if ($checkbox.prop("checked")) {
      $customCheckbox.addClass("bg-forest border-forest");
      $checkIcon.removeClass("hidden");
    } else {
      $customCheckbox.removeClass("bg-forest border-forest");
      $checkIcon.addClass("hidden");
    }
  });

  // WAI-ARIA Product Information Tabs (delegated for variant swaps)
  function activateTab($targetBtn) {
    var tabName = $targetBtn.data("tab");
    var $tabButtons = $(".tab-button");
    var $tabContents = $(".tab-content");
    $tabButtons
      .removeClass("border-primary border-forest border-[#183028] text-primary text-forest text-[#183028]")
      .addClass("border-transparent text-[#5E5650]")
      .attr("aria-selected", "false")
      .attr("tabindex", "-1");

    $targetBtn
      .removeClass("border-transparent text-[#5E5650]")
      .addClass("border-[#183028] text-[#183028]")
      .attr("aria-selected", "true")
      .attr("tabindex", "0");

    $tabContents.removeClass("active").attr("hidden", true);
    $("#" + tabName + "-content")
      .addClass("active")
      .removeAttr("hidden");
  }

  $(document).on("click", ".tab-button", function () {
    activateTab($(this));
  });

  $(document).on("keydown", ".tab-button", function (e) {
    var $tabButtons = $(".tab-button");
    var idx = $tabButtons.index(this);
    var nextIdx = -1;
    if (e.key === "ArrowRight") nextIdx = (idx + 1) % $tabButtons.length;
    if (e.key === "ArrowLeft") nextIdx = (idx - 1 + $tabButtons.length) % $tabButtons.length;
    if (e.key === "Home") nextIdx = 0;
    if (e.key === "End") nextIdx = $tabButtons.length - 1;
    if (nextIdx !== -1) {
      e.preventDefault();
      var $next = $tabButtons.eq(nextIdx);
      activateTab($next);
      $next.focus();
    }
  });

  // Editorial Hero Slider with Pause Control & Reduced Motion Awareness
  var $slider = $("#heroSlider");
  var $slides = $slider.find(".tbe-hero-slide, .slide");
  var $dots = $(".tbe-hero-dot, .slider-dot");
  var $prevBtn = $(".slider-nav-btn.prev");
  var $nextBtn = $(".slider-nav-btn.next");
  var $heroPauseBtn = $("#heroPauseBtn");

  if ($slider.length && $slides.length) {
    var currentSlide = 0;
    var slideInterval = null;
    var prefersReduced = window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    var isHeroPaused = prefersReduced || $slides.length <= 1;

    function updateSlides() {
      $slides.each(function (index) {
        var offset = (index - currentSlide) * 100;
        $(this)
          .css("transform", "translateX(" + offset + "%)")
          .attr("aria-hidden", index !== currentSlide ? "true" : "false");
      });

      $dots.each(function (index) {
        var active = index === currentSlide;
        $(this)
          .toggleClass("is-active", active)
          .toggleClass("bg-opacity-100", active)
          .toggleClass("bg-opacity-50", !active)
          .attr("aria-pressed", active ? "true" : "false");
      });
    }

    function nextSlide() {
      currentSlide = (currentSlide + 1) % $slides.length;
      updateSlides();
    }

    function prevSlide() {
      currentSlide = (currentSlide - 1 + $slides.length) % $slides.length;
      updateSlides();
    }

    function stopSlideShow() {
      if (slideInterval) {
        clearInterval(slideInterval);
        slideInterval = null;
      }
    }

    function startSlideShow() {
      stopSlideShow();
      if (isHeroPaused || $slides.length <= 1) return;
      slideInterval = setInterval(nextSlide, 5500);
    }

    function syncPauseBtnUI() {
      if (!$heroPauseBtn.length) return;
      $heroPauseBtn.attr("aria-pressed", isHeroPaused ? "true" : "false");
      $heroPauseBtn.attr("aria-label", isHeroPaused ? "Play hero slideshow" : "Pause hero slideshow");
      $heroPauseBtn.find("i").attr("class", isHeroPaused ? "ri-play-fill" : "ri-pause-fill");
    }

    $prevBtn.on("click", function () {
      prevSlide();
      startSlideShow();
    });

    $nextBtn.on("click", function () {
      nextSlide();
      startSlideShow();
    });

    $dots.on("click", function () {
      var target = parseInt($(this).attr("data-index"), 10);
      currentSlide = Number.isNaN(target) ? $(this).index() : target;
      updateSlides();
      startSlideShow();
    });

    if ($heroPauseBtn.length) {
      $heroPauseBtn.on("click", function () {
        isHeroPaused = !isHeroPaused;
        syncPauseBtnUI();
        if (isHeroPaused) {
          stopSlideShow();
        } else {
          startSlideShow();
        }
      });
      syncPauseBtnUI();
    }

    var heroTouchStartX = 0;
    var heroTouchStartY = 0;
    var heroTouchStartTime = 0;
    var heroSwiping = false;

    $slider.on("touchstart", function (e) {
      var ev = e.originalEvent || e;
      if ($(ev.target).closest(".tbe-hero-controls, a, button").length) {
        heroSwiping = false;
        return;
      }
      if (ev.touches && ev.touches.length === 1) {
        heroTouchStartX = ev.touches[0].clientX;
        heroTouchStartY = ev.touches[0].clientY;
        heroTouchStartTime = Date.now();
        heroSwiping = true;
      }
    });

    $slider.on("touchend", function (e) {
      var ev = e.originalEvent || e;
      if (!heroSwiping || !ev.changedTouches || ev.changedTouches.length !== 1) return;
      heroSwiping = false;
      var dx = ev.changedTouches[0].clientX - heroTouchStartX;
      var dy = ev.changedTouches[0].clientY - heroTouchStartY;
      var duration = Date.now() - heroTouchStartTime;
      if (Math.abs(dx) > 40 && Math.abs(dx) > Math.abs(dy) && duration < 600) {
        if (dx < 0) {
          nextSlide();
        } else {
          prevSlide();
        }
        startSlideShow();
      }
    });

    $slider.on("mouseenter", stopSlideShow).on("mouseleave", startSlideShow);
    updateSlides();
    startSlideShow();
  }

  // Brand Marquee Pause/Play Toggle
  var $marqueeContainer = $(".client-marquee-container");
  var $marqueePauseBtn = $("#marqueePauseBtn");
  if ($marqueeContainer.length && $marqueePauseBtn.length) {
    $marqueePauseBtn.on("click", function () {
      var paused = $marqueeContainer.toggleClass("is-paused").hasClass("is-paused");
      $marqueePauseBtn.attr("aria-pressed", paused ? "true" : "false");
      $marqueePauseBtn.attr("aria-label", paused ? "Resume brand partners ticker" : "Pause brand partners ticker");
      $marqueePauseBtn.find("span").text(paused ? "Play" : "Pause");
      $marqueePauseBtn.find("i").attr("class", paused ? "ri-play-line" : "ri-pause-line");
    });
  }

  // Click-to-Play YouTube Facade
  $(document).on("click", "[data-yt-facade]", function () {
    var $facade = $(this);
    var videoId = $facade.attr("data-yt-id");
    var videoTitle = $facade.attr("data-yt-title") || "The Bloom Edit Story";
    if (!videoId) return;

    var iframe = document.createElement("iframe");
    iframe.className = "w-full h-full";
    iframe.src = "https://www.youtube.com/embed/" + encodeURIComponent(videoId) + "?autoplay=1&rel=0";
    iframe.title = videoTitle;
    iframe.allow = "accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share";
    iframe.referrerPolicy = "strict-origin-when-cross-origin";
    iframe.allowFullscreen = true;

    $facade.replaceWith(iframe);
  });

  // Fallback thumbnail switcher when product-gallery.js isn't loaded
  if (!document.getElementById("productMainContainer")) {
    $(".thumbnail img").on("click", function () {
      var newSrc = $(this).attr("src");
      $("#mainProductImage").attr("src", newSrc);
    });
  }

  // Same-Day Delivery Cutoff Urgency Timer
  function updateUrgencyTimer() {
    var timerEl = document.getElementById("urgency-timer");
    if (!timerEl) return;

    var now = new Date();
    var cutoffTime = new Date();
    cutoffTime.setHours(11, 0, 0, 0);

    if (now < cutoffTime) {
      var diff = cutoffTime - now;
      var hours = Math.floor(diff / (1000 * 60 * 60));
      var minutes = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
      timerEl.textContent = "within " + hours + "h " + minutes + "m";
    } else if (timerEl.parentElement) {
      timerEl.parentElement.textContent = "Next-day complimentary delivery available across Delhi NCR";
    }
  }
  updateUrgencyTimer();
  setInterval(updateUrgencyTimer, 60000);

  document.addEventListener("pdp:variant-loaded", function () {
    isMainProductAddedToCart = false;
    bindPdpStickyCta();
    syncPdpQtyTotals();
    updateUrgencyTimer();
  });

  // Recent Orders Toast Notification (safe DOM creation, zero HTML string interpolation)
  var orders = [];
  var orderToastIndex = 0;
  var toastHideTimeout = null;

  function fetchOrders() {
    var popup = document.getElementById("orderPopup");
    if (!popup) return;
    fetch("/api/order/recent/")
      .then(function (res) {
        return res.json();
      })
      .then(function (json) {
        if (json && json.status === "success" && Array.isArray(json.data)) {
          orders = json.data;
        }
      })
      .catch(function () {});
  }

  function showOrderPopup() {
    var popup = document.getElementById("orderPopup");
    if (!popup || !orders.length) return;

    var item = orders[orderToastIndex];
    popup.textContent = "";

    var link = document.createElement("a");
    link.className = "order-toast-link";
    link.href = item.link_url || "/";
    link.setAttribute("aria-label", "View " + (item.product_title || "arrangement"));

    var card = document.createElement("div");
    card.className = "order-toast";

    var img = document.createElement("img");
    img.className = "toast-img";
    img.src = item.product_image || "";
    img.alt = item.product_title || "";

    var body = document.createElement("div");
    body.className = "toast-body";

    var header = document.createElement("div");
    header.className = "toast-header";
    var badge = document.createElement("span");
    badge.className = "toast-urgency-title";
    badge.textContent = "Recently Commissioned";
    header.appendChild(badge);

    var content = document.createElement("div");
    content.className = "toast-body-content";
    var customerSpan = document.createElement("span");
    customerSpan.className = "font-semibold";
    customerSpan.textContent = String(item.profile_display_name || "A patron").toUpperCase();
    var verbSpan = document.createElement("span");
    verbSpan.textContent = " ordered ";
    var prodSpan = document.createElement("span");
    prodSpan.className = "toast-product";
    prodSpan.textContent = String(item.product_title || "");
    content.appendChild(customerSpan);
    content.appendChild(verbSpan);
    content.appendChild(prodSpan);

    var footer = document.createElement("div");
    footer.className = "toast-footer";
    var timeIcon = document.createElement("i");
    timeIcon.className = "ri-time-line";
    timeIcon.setAttribute("aria-hidden", "true");
    var timeText = document.createElement("span");
    timeText.textContent = "Ordered " + (item.order_update || "just now");
    footer.appendChild(timeIcon);
    footer.appendChild(timeText);

    body.appendChild(header);
    body.appendChild(content);
    body.appendChild(footer);

    var closeBtn = document.createElement("button");
    closeBtn.type = "button";
    closeBtn.className = "toast-close";
    closeBtn.setAttribute("aria-label", "Dismiss notification");
    var closeIcon = document.createElement("i");
    closeIcon.className = "ri-close-line";
    closeIcon.setAttribute("aria-hidden", "true");
    closeBtn.appendChild(closeIcon);
    closeBtn.addEventListener("click", function (ev) {
      ev.preventDefault();
      ev.stopPropagation();
      popup.style.display = "none";
      if (toastHideTimeout) clearTimeout(toastHideTimeout);
    });

    card.appendChild(img);
    card.appendChild(body);
    card.appendChild(closeBtn);
    link.appendChild(card);
    popup.appendChild(link);
    popup.style.display = "block";

    if (toastHideTimeout) clearTimeout(toastHideTimeout);
    toastHideTimeout = setTimeout(function () {
      popup.style.display = "none";
    }, 6000);

    orderToastIndex = (orderToastIndex + 1) % orders.length;
  }

  if (document.getElementById("orderPopup")) {
    fetchOrders();
    setInterval(showOrderPopup, 14000);
    setInterval(fetchOrders, 100000);
  }

  // Accessible Form Validation Sync (:user-invalid + aria-invalid + live announcer)
  (function initAccessibleFormSync() {
    var formSelector = "#shippingForm, #contactForm, #franchiseForm, #newsletterForm";
    if (!document.querySelector(formSelector)) return;

    var supportsUserInvalid = false;
    try {
      supportsUserInvalid = window.CSS && CSS.supports && CSS.supports("selector(:user-invalid)");
    } catch (_) {
      supportsUserInvalid = false;
    }

    var announcer = document.createElement("div");
    announcer.setAttribute("aria-live", "polite");
    announcer.className = "visually-hidden";
    document.body.appendChild(announcer);

    var announceTimer = null;
    var announcedField = null;
    var dirtyState = new WeakMap();
    var flagged = new WeakSet();
    var announced = new WeakSet();

    function linkError(el, shown) {
      var errorId = el.getAttribute("data-error");
      if (!errorId) return;
      var ids = (el.getAttribute("aria-describedby") || "")
        .split(/\s+/)
        .filter(function (id) {
          return id && id !== errorId;
        });
      if (shown) ids.push(errorId);
      if (ids.length) {
        el.setAttribute("aria-describedby", ids.join(" "));
      } else {
        el.removeAttribute("aria-describedby");
      }
    }

    function spokenText(node) {
      var copy = node.cloneNode(true);
      copy.querySelectorAll('[aria-hidden="true"]').forEach(function (n) {
        n.remove();
      });
      copy.querySelectorAll('[role="img"][aria-label]').forEach(function (n) {
        n.replaceWith(n.getAttribute("aria-label") + ": ");
      });
      return String(copy.textContent || "").replace(/\s+/g, " ").trim();
    }

    function announceError(el) {
      var errorId = el.getAttribute("data-error");
      var errorEl = errorId ? document.getElementById(errorId) : null;
      if (!errorEl) return;
      var labelEl = el.labels && el.labels[0] ? el.labels[0] : null;
      var labelPrefix = labelEl ? spokenText(labelEl) + ": " : "";
      clearTimeout(announceTimer);
      announcer.textContent = "";
      announcedField = el;
      announceTimer = setTimeout(function () {
        announcer.textContent = labelPrefix + spokenText(errorEl);
      }, 450);
    }

    function isFieldConsideredInvalid(el, forceSubmitCheck) {
      if (!el.validity) return false;
      var state = dirtyState.get(el) || { interacted: false, blurred: false };
      if (forceSubmitCheck) {
        state.interacted = true;
        state.blurred = true;
        dirtyState.set(el, state);
      }
      if (!supportsUserInvalid) {
        return !el.validity.valid && state.blurred;
      }
      try {
        if (el.matches(":user-invalid")) return true;
      } catch (_) {}
      return !el.validity.valid && state.blurred && state.interacted;
    }

    function syncAria(el, announce, forceSubmitCheck) {
      if (!el || !el.matches || !el.matches("input, select, textarea")) return;
      if (!el.closest || !el.closest(formSelector)) return;
      var invalid = isFieldConsideredInvalid(el, forceSubmitCheck);
      if (invalid) {
        el.classList.add("user-invalid-fallback");
        el.classList.remove("user-valid-fallback");
        if (announce && !announced.has(el)) {
          announceError(el);
          announced.add(el);
        }
        el.setAttribute("aria-invalid", "true");
        linkError(el, true);
        flagged.add(el);
      } else if (flagged.has(el) || el.getAttribute("aria-invalid") !== "true") {
        el.classList.remove("user-invalid-fallback");
        el.setAttribute("aria-invalid", "false");
        linkError(el, false);
        flagged.delete(el);
        announced.delete(el);
        if (announcedField === el) {
          clearTimeout(announceTimer);
          announcer.textContent = "";
        }
      }
    }

    document.querySelectorAll(formSelector).forEach(function (formEl) {
      formEl.querySelectorAll("input, select, textarea").forEach(function (el) {
        if (el.type !== "hidden" && !el.hasAttribute("aria-invalid")) {
          el.setAttribute("aria-invalid", "false");
        }
      });
    });

    document.addEventListener(
      "input",
      function (e) {
        var el = e.target;
        if (!el || !el.closest || !el.closest(formSelector)) return;
        var st = dirtyState.get(el) || { interacted: false, blurred: false };
        st.interacted = true;
        dirtyState.set(el, st);
        if (el.hasAttribute("aria-invalid") && el.validity && el.validity.valid) {
          syncAria(el, false, false);
        }
      },
      true
    );

    document.addEventListener(
      "blur",
      function (e) {
        var el = e.target;
        if (!el || !el.closest || !el.closest(formSelector)) return;
        var st = dirtyState.get(el) || { interacted: false, blurred: false };
        st.blurred = true;
        dirtyState.set(el, st);
        syncAria(el, true, false);
      },
      true
    );

    document.addEventListener(
      "change",
      function (e) {
        var el = e.target;
        if (!el || !el.closest || !el.closest(formSelector)) return;
        var st = dirtyState.get(el) || { interacted: false, blurred: false };
        st.interacted = true;
        st.blurred = true;
        dirtyState.set(el, st);
        syncAria(el, true, false);
      },
      true
    );

    document.addEventListener(
      "invalid",
      function (e) {
        var el = e.target;
        if (!el || !el.closest || !el.closest(formSelector)) return;
        announced.add(el);
        syncAria(el, false, true);
      },
      true
    );

    document.addEventListener(
      "reset",
      function (e) {
        var formEl = e.target;
        if (!formEl || !formEl.matches || !formEl.matches(formSelector)) return;
        setTimeout(function () {
          Array.prototype.forEach.call(formEl.elements, function (el) {
            dirtyState.delete(el);
            flagged.delete(el);
            announced.delete(el);
            el.classList.remove("user-invalid-fallback", "user-valid-fallback");
            if (el.matches && el.matches("input, select, textarea") && el.type !== "hidden") {
              el.setAttribute("aria-invalid", "false");
              linkError(el, false);
            }
          });
        }, 0);
      },
      true
    );
  })();

  // Newsletter Subscription Handler (/api/newsletter/add/)
  $("#newsletterForm").on("submit", function (e) {
    e.preventDefault();
    var $form = $(this);
    var $email = $form.find('input[name="email"]');
    var $submit = $form.find('button[type="submit"]');
    var $status = $("#newsletterStatus");
    var emailVal = String($email.val() || "").trim();

    if (!emailVal || !$email[0].checkValidity()) {
      $status.removeClass("text-emerald-300").addClass("text-amber-200").text("Please enter a valid email address.");
      $email.focus();
      return;
    }

    var originalBtnText = $submit.text();
    $submit.prop("disabled", true).text("Joining...");
    $status.text("");

    $.ajax({
      url: "/api/newsletter/add/",
      type: "POST",
      dataType: "json",
      data: { email: emailVal },
      success: function (res) {
        $submit.prop("disabled", false).text(originalBtnText);
        var msg = (res && res.msg) || "Thank you for subscribing.";
        var ok = res && (res.status === "success" || res.status === "info");
        $status
          .toggleClass("text-emerald-300", ok)
          .toggleClass("text-amber-200", !ok)
          .text(msg);
        if (ok) {
          $email.val("");
        }
      },
      error: function (xhr) {
        $submit.prop("disabled", false).text(originalBtnText);
        var errMsg = "Could not complete your subscription. Please try again.";
        if (xhr && xhr.responseJSON && xhr.responseJSON.msg) {
          errMsg = xhr.responseJSON.msg;
        }
        $status.removeClass("text-emerald-300").addClass("text-amber-200").text(errMsg);
      },
    });
  });

  // Contact Enquiry Handler (POST / with type=enquiry)
  $("#contactForm").on("submit", function (e) {
    e.preventDefault();
    var $form = $(this);
    if (this.checkValidity && !this.checkValidity()) {
      var firstInvalid = this.querySelector(":invalid");
      if (firstInvalid) firstInvalid.focus();
      $("#contactFormStatus")
        .removeClass("text-emerald-800")
        .addClass("text-[#991B1B]")
        .text("Please review and complete the highlighted fields above.");
      return;
    }

    var $submit = $form.find('button[type="submit"]');
    var $status = $("#contactFormStatus");
    var rawPhone = String($form.find('input[name="phone"], input[name="mobile"]').val() || "").trim();
    var cleanMobile = rawPhone.replace(/[\s+\-()]/g, "");

    var payload = {
      type: "enquiry",
      action: "contact",
      format: "json",
      name: String($form.find('input[name="name"]').val() || "").trim(),
      email: String($form.find('input[name="email"]').val() || "").trim(),
      mobile: cleanMobile,
      subject: String($form.find('[name="subject"]').val() || "Contact Enquiry").trim(),
      message: String($form.find('textarea[name="message"]').val() || "").trim(),
    };

    if (!payload.mobile || !/^\d{7,15}$/.test(payload.mobile)) {
      $status.removeClass("text-emerald-800").addClass("text-[#991B1B]").text("Please enter a valid numeric mobile number (7–15 digits).");
      $form.find('input[name="phone"], input[name="mobile"]').focus();
      return;
    }

    var originalText = $submit.text();
    $submit.prop("disabled", true).text("Sending...");
    $status.text("");

    $.ajax({
      url: "/",
      type: "POST",
      dataType: "json",
      data: payload,
      success: function (res) {
        $submit.prop("disabled", false).text(originalText);
        if (res && res.status === "success") {
          $form[0].reset();
          $status.removeClass("text-[#991B1B] text-red-700").addClass("text-emerald-800").text("Thank you — our concierge team has received your message and will reply shortly.");
          popUpMessage("center", "Message received. We will contact you shortly.", "success");
        } else {
          $status.removeClass("text-emerald-800").addClass("text-[#991B1B]").text((res && res.msg) || "Could not submit your inquiry.");
        }
      },
      error: function () {
        $submit.prop("disabled", false).text(originalText);
        $status.removeClass("text-emerald-800").addClass("text-[#991B1B]").text("Unable to send message right now. Please call +91-9910744119.");
      },
    });
  });

  // Franchise Application Handler (POST / with type=enquiry)
  $("#franchiseForm").on("submit", function (e) {
    e.preventDefault();
    var $form = $(this);
    if (this.checkValidity && !this.checkValidity()) {
      var firstInvalid = this.querySelector(":invalid");
      if (firstInvalid) firstInvalid.focus();
      $("#franchiseFormStatus")
        .removeClass("text-emerald-800")
        .addClass("text-[#991B1B]")
        .text("Please complete all required application fields highlighted above.");
      return;
    }

    var $submit = $form.find('button[type="submit"]');
    var $status = $("#franchiseFormStatus");
    var firstName = String($form.find('input[name="first_name"], input[name="firstName"]').val() || "").trim();
    var lastName = String($form.find('input[name="last_name"], input[name="lastName"]').val() || "").trim();
    var rawPhone = String($form.find('input[name="mobile"], input[name="phone"]').val() || "").trim();
    var cleanMobile = rawPhone.replace(/[\s+\-()]/g, "");

    if (!cleanMobile || !/^\d{7,15}$/.test(cleanMobile)) {
      $status.removeClass("text-emerald-800").addClass("text-[#991B1B]").text("Please enter a valid numeric mobile number (7–15 digits).");
      $form.find('input[name="mobile"], input[name="phone"]').focus();
      return;
    }

    var payload = {
      type: "enquiry",
      action: "franchise",
      format: "json",
      first_name: firstName,
      last_name: lastName,
      email: String($form.find('input[name="email"]').val() || "").trim(),
      mobile: cleanMobile,
      subject: "Franchise Partnership Application",
      business_experience: String($form.find('[name="businessExp"]').val() || "").trim(),
      industry: String($form.find('[name="industry"]').val() || "").trim(),
      investment: String($form.find('[name="investment"]').val() || "").trim(),
      timeline: String($form.find('[name="timeline"]').val() || "").trim(),
      preferred_city: String($form.find('[name="preferredCity"]').val() || "").trim(),
      alternate_city: String($form.find('[name="alternateCity"]').val() || "").trim(),
      motivation: String($form.find('[name="motivation"]').val() || "").trim(),
    };

    var originalText = $submit.text();
    $submit.prop("disabled", true).text("Submitting...");
    $status.text("");

    $.ajax({
      url: "/",
      type: "POST",
      dataType: "json",
      data: payload,
      success: function (res) {
        $submit.prop("disabled", false).text(originalText);
        if (res && res.status === "success") {
          $form[0].reset();
          $form.find(".checkmark").removeClass("bg-forest");
          $status.removeClass("text-[#991B1B] text-red-700").addClass("text-emerald-800").text("Application submitted successfully. Our partnerships team will contact you within 2 business days.");
          popUpMessage("center", "Franchise application submitted.", "success");
        } else {
          $status.removeClass("text-emerald-800").addClass("text-[#991B1B]").text((res && res.msg) || "Submission failed. Please verify all required fields.");
        }
      },
      error: function () {
        $submit.prop("disabled", false).text(originalText);
        $status.removeClass("text-emerald-800").addClass("text-[#991B1B]").text("Unable to submit application right now. Please contact +91-9910744119.");
      },
    });
  });

  // Select2 enhancement (top-layer safe when nested inside <dialog>)
  if ($(".selectJS").length) {
    $(".selectJS").each(function () {
      var placeholder = $(this).data("title") || "Select";
      var $modalContainer = $(this).closest(".specialNotesBox, dialog");
      var opts = {
        placeholder: placeholder,
        width: "100%",
        selectionCssClass: "tailwind-select2-selection",
        dropdownCssClass: "tailwind-select2-dropdown",
      };
      if ($modalContainer.length) {
        opts.dropdownParent = $modalContainer.first();
      }
      $(this).select2(opts);
    });
  }
});
