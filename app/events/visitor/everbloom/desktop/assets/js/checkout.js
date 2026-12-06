/**
 * EverBloom Checkout, Cart, Coupon & Order Payment Controller (Zero CDN)
 */
(function () {
  "use strict";

  function notify(msg, type) {
    if (typeof window.popUpMessage === "function") {
      window.popUpMessage("center", msg, type || "info");
    } else {
      alert(msg);
    }
  }

  $(document).ready(function () {
    var orderID = "";
    var selectedDeliveryDateStr = "";
    var deliveryDate = "";
    var deliveryTime = "";
    var deliverySlot = "";

    var deliverySlotHours = {
      morning: [7, 11],
      afternoon: [12, 16],
      evening: [17, 20],
      fixed: [7, 21]
    };

    // Sync cart badge from rendered cart items
    var initialUnits = 0;
    $(".eb-cart-item").each(function () {
      initialUnits += Math.max(1, parseInt($(this).attr("data-qty") || "1", 10) || 1);
    });
    if (initialUnits > 0) {
      $("#cartItems").text(initialUnits).removeClass("is-empty");
    }

    function formatDate(dateObj) {
      var dd = String(dateObj.getDate()).padStart(2, "0");
      var mm = String(dateObj.getMonth() + 1).padStart(2, "0");
      var yyyy = dateObj.getFullYear();
      return mm + "/" + dd + "/" + yyyy;
    }

    function formatDateDisplay(dateObj) {
      return dateObj.toLocaleDateString("en-IN", { day: "2-digit", month: "long", year: "numeric" });
    }

    function formatTimeAMPM(hour) {
      var adj = hour % 24;
      var period = adj >= 12 ? "PM" : "AM";
      var h12 = adj % 12 || 12;
      return h12 + ":00 " + period;
    }

    function showDeliveryTimeSlots(dateInput) {
      var now = new Date();
      var deliveryDateObj;
      if (dateInput === "today") {
        deliveryDateObj = new Date(now);
      } else if (dateInput === "tomorrow") {
        deliveryDateObj = new Date(now);
        deliveryDateObj.setDate(deliveryDateObj.getDate() + 1);
      } else {
        var parts = dateInput.split("/");
        deliveryDateObj = new Date(parseInt(parts[2], 10), parseInt(parts[0], 10) - 1, parseInt(parts[1], 10));
      }
      deliveryDateObj.setHours(12, 0, 0, 0);
      selectedDeliveryDateStr = formatDate(deliveryDateObj);
      $("#selectedDeliveryDate, #selectedDeliveryDateConfirm").text(formatDateDisplay(deliveryDateObj));
      $("#deliveryModal").removeClass("hidden");
      $(".deliveryDateBox, .showTimeBox").removeClass("hidden");
      $(".calenderBox, .showDeliveryTimeBox").addClass("hidden");
    }

    function generateTimeSlots(slotType, dateStr) {
      var bounds = deliverySlotHours[slotType] || [9, 20];
      var now = new Date();
      var parts = dateStr.split("/");
      var sel = new Date(parseInt(parts[2], 10), parseInt(parts[0], 10) - 1, parseInt(parts[1], 10));
      var isToday = now.toDateString() === sel.toDateString();

      var html = "";
      for (var h = bounds[0]; h <= bounds[1]; h++) {
        var adj = h % 24;
        if (isToday && adj <= now.getHours() + 2) continue;
        var slot = formatTimeAMPM(adj) + " - " + formatTimeAMPM(adj + 2);
        html += '<label class="eb-slot-option"><input type="radio" name="timeSlot" value="' + slot + '"><span>' + slot + "</span></label>";
      }
      $("#timeSlots").html(html || "<p>No slots available for today.</p>");
    }

    // Remove item from cart
    $(document).on("click", ".removeFromCart", function (e) {
      e.preventDefault();
      var id = $(this).attr("data-cart-id") || $(this).attr("id");
      var $item = $("#product_" + id);
      var totalCartItems = parseInt($("#cartItems").text(), 10) || 0;

      $.ajax({
        url: "/api/ecom_gift/cart/remove/",
        type: "POST",
        dataType: "json",
        data: { type: "cart", action: "remove", id: id },
        success: function (data) {
          if (data && data.status == 200) {
            var itemQty = Math.max(1, parseInt($item.attr("data-qty") || "1", 10) || 1);
            $item.slideUp("fast", function () {
              $(this).remove();
              var totalPrice = 0;
              var totalMRP = 0;
              $(".eb-cart-item").each(function () {
                var q = Math.max(1, parseInt($(this).attr("data-qty") || "1", 10) || 1);
                totalPrice += (parseFloat($(this).attr("data-price")) || 0) * q;
                totalMRP += (parseFloat($(this).attr("data-mrp")) || 0) * q;
              });
              $("#grandTotal").text("₹" + totalPrice.toLocaleString("en-IN"));
              if (totalMRP > totalPrice && totalMRP > 0) {
                var disc = totalMRP - totalPrice;
                var pct = Math.round((disc / totalMRP) * 100);
                $("#totalMRP").text("₹" + totalMRP.toLocaleString("en-IN")).closest(".eb-summary-row").show();
                $("#youSave").text("₹" + disc.toLocaleString("en-IN") + " (" + pct + "% OFF)").closest(".eb-summary-row").show();
              } else {
                $("#totalMRP").closest(".eb-summary-row").hide();
                $("#youSave").closest(".eb-summary-row").hide();
              }
              if ($(".eb-cart-item").length === 0) {
                window.location.reload();
              }
            });
            var nextCount = Math.max(0, totalCartItems - itemQty);
            $("#cartItems").text(nextCount).toggleClass("is-empty", nextCount === 0);
          } else {
            notify((data && data.msg) || "Could not remove item.", "error");
          }
        },
        error: function () {
          notify("Network error while removing item.", "error");
        }
      });
    });

    // Proceed from cart list to attendee/billing form
    $("#placeOrder").on("click", function (e) {
      e.preventDefault();
      try {
        var saved = JSON.parse(localStorage.getItem("everbloomCheckoutInfo") || localStorage.getItem("shippingInfo") || "null");
        if (saved) {
          $("#first_name").val(saved.first_name || "");
          $("#last_name").val(saved.last_name || "");
          $("#email").val(saved.email || "");
          $("#mobile").val(saved.mobile || "");
          $("#address_first_name").val(saved.address_first_name || saved.first_name || "");
          $("#address_last_name").val(saved.address_last_name || saved.last_name || "");
          $("#address_mobile").val(saved.address_mobile || saved.mobile || "");
          $("#house_no").val(saved.house_no || "");
          $("#area").val(saved.area || "");
          $("#landmark").val(saved.landmark || "");
          $("#city").val(saved.city || "");
          $("#state").val(saved.state || "");
          $("#pincode").val(saved.pincode || "");
        }
      } catch (_) {}

      $("#checkOut").addClass("eb-hidden");
      $("#placeOrder").addClass("eb-hidden");
      $("#shippingDetails").removeClass("eb-hidden");
      $("#continueShipping").removeClass("eb-hidden");
      window.scrollTo({ top: 0, behavior: "smooth" });
    });

    // Sync contact fields to billing/address fields if left empty
    $("#first_name, #last_name, #mobile").on("blur", function () {
      if (!$("#address_first_name").val()) $("#address_first_name").val($("#first_name").val());
      if (!$("#address_last_name").val()) $("#address_last_name").val($("#last_name").val());
      if (!$("#address_mobile").val()) $("#address_mobile").val($("#mobile").val());
    });

    // Submit checkout details & create order
    $("#continueShipping").on("click", function (e) {
      e.preventDefault();
      var $btn = $(this);
      var hasEvent = $btn.attr("data-has-event") === "true";
      var defaultLabel = hasEvent ? "Continue to Payment" : "Continue to Delivery Date & Time";

      var mobile = ($("#mobile").val() || "").trim();
      var email = ($("#email").val() || "").trim();
      if (!mobile) {
        notify("Please enter your mobile number.", "warning");
        $("#mobile").focus();
        return;
      }
      if (!email) {
        notify("Please enter your email address.", "warning");
        $("#email").focus();
        return;
      }

      if (!$("#address_first_name").val()) $("#address_first_name").val($("#first_name").val());
      if (!$("#address_last_name").val()) $("#address_last_name").val($("#last_name").val());
      if (!$("#address_mobile").val()) $("#address_mobile").val(mobile);

      var shippingSnapshot = {
        first_name: $("#first_name").val(),
        last_name: $("#last_name").val(),
        email: email,
        mobile: mobile,
        address_first_name: $("#address_first_name").val(),
        address_last_name: $("#address_last_name").val(),
        address_mobile: $("#address_mobile").val(),
        house_no: $("#house_no").val(),
        area: $("#area").val(),
        landmark: $("#landmark").val(),
        city: $("#city").val(),
        state: $("#state").val(),
        pincode: $("#pincode").val()
      };
      try {
        localStorage.setItem("everbloomCheckoutInfo", JSON.stringify(shippingSnapshot));
      } catch (_) {}

      $btn.prop("disabled", true).text("Processing...");

      var formData = $("#shippingForm").serializeArray();
      formData.push({ name: "type", value: "cart" });
      formData.push({ name: "action", value: "checkout" });

      $.ajax({
        url: "/api/ecom_gift/cart/checkout/",
        type: "POST",
        dataType: "json",
        data: formData,
        success: function (data) {
          if (data && data.status == 200) {
            orderID = data.order;
            if (hasEvent) {
              $.ajax({
                url: "/api/ecom_gift/order/meta/",
                type: "POST",
                dataType: "json",
                data: { type: "order", action: "meta", order_id: orderID },
                success: function (res) {
                  window.location.href = (res && res.redirect) ? res.redirect : ("/shipping/?id=" + orderID);
                },
                error: function () {
                  window.location.href = "/shipping/?id=" + orderID;
                }
              });
            } else {
              $("#shippingDetails").addClass("eb-hidden");
              $("#continueShipping").addClass("eb-hidden");
              $("#deliveryDetails").removeClass("eb-hidden");
              $("#continueCheckout").removeClass("eb-hidden");
            }
          } else {
            notify((data && data.msg) || "Please check all required fields.", "error");
            $btn.prop("disabled", false).text(defaultLabel);
          }
        },
        error: function () {
          notify("Unable to create order. Please try again.", "error");
          $btn.prop("disabled", false).text(defaultLabel);
        }
      });
    });

    // Optional physical delivery datepicker support
    if ($("#inlineCalendar").length && typeof $.fn.datepicker === "function") {
      $("#inlineCalendar")
        .datepicker({
          todayHighlight: true,
          startDate: new Date(),
          endDate: "+3m",
          format: "mm/dd/yyyy",
          autoclose: true
        })
        .on("changeDate", function (e) {
          showDeliveryTimeSlots(e.format());
        });
    }

    $("#deliverByToday").on("click", function (e) { e.preventDefault(); showDeliveryTimeSlots("today"); });
    $("#deliverByTomorrow").on("click", function (e) { e.preventDefault(); showDeliveryTimeSlots("tomorrow"); });
    $(".deliverByOther, #goToCalendar").on("click", function (e) {
      e.preventDefault();
      $("#deliveryModal").removeClass("hidden");
      $(".deliveryDateBox, .calenderBox").removeClass("hidden");
      $(".showTimeBox, .showDeliveryTimeBox").addClass("hidden");
    });
    $(".closeCalender").on("click", function (e) {
      e.preventDefault();
      $("#deliveryModal").addClass("hidden");
    });
    $(".deliverySlot").on("click", function () {
      var slotType = ($(this).val() || "").split("_")[0];
      if (slotType === "fixed") {
        generateTimeSlots(slotType, selectedDeliveryDateStr);
        $(".showTimeBox").addClass("hidden");
        $(".showDeliveryTimeBox").removeClass("hidden");
      }
    });
    $(".visibleShowTimeBox").on("click", function (e) {
      e.preventDefault();
      $(".showDeliveryTimeBox").addClass("hidden");
      $(".showTimeBox").removeClass("hidden");
    });
    $("#confirmDelivery, #confirmTimeSlot").on("click", function (e) {
      e.preventDefault();
      deliverySlot = $("input:radio[name='deliveryType']:checked").val() || "";
      deliveryTime = $("input:radio[name='timeSlot']:checked").val() || deliverySlot;
      deliveryDate = selectedDeliveryDateStr;
      if (!deliveryDate || !deliverySlot) {
        notify("Please select a delivery date and time slot.", "warning");
        return;
      }
      $(".deliveryDateBox").addClass("hidden");
      $(".specialNotesBox").removeClass("hidden");
    });
    $(".backToDelivery").on("click", function () {
      $(".specialNotesBox").addClass("hidden");
      $(".deliveryDateBox").removeClass("hidden");
    });
    $(".reviewBtn").on("click", function (e) {
      e.preventDefault();
      var $btn = $(this);
      $btn.prop("disabled", true).text("Processing...");
      $.ajax({
        url: "/api/ecom_gift/order/meta/",
        type: "POST",
        dataType: "json",
        data: {
          type: "order",
          action: "meta",
          order_id: orderID,
          occasion: $("#occasionSelect").val() || "",
          message: $("#specialNoteInput").val() || "",
          deliveryDate: deliveryDate,
          deliveryTime: deliveryTime,
          deliverySlot: deliverySlot
        },
        success: function (data) {
          if (data && data.status == 200) {
            window.location.href = data.redirect;
          } else {
            notify((data && data.msg) || "Unable to save delivery options.", "error");
            $btn.prop("disabled", false).text("Review Order");
          }
        },
        error: function () {
          notify("Unable to save delivery details.", "error");
          $btn.prop("disabled", false).text("Review Order");
        }
      });
    });

    // Coupon validation on /shipping/
    $(".checkCoupon").on("click", function (e) {
      e.preventDefault();
      var code = ($("#couponCode").val() || "").trim();
      if (!code) {
        notify("Please enter a coupon code.", "warning");
        return;
      }
      var $btn = $(this);
      $btn.prop("disabled", true);
      var cartPrice = ($("#subTotal").text() || $("#grandTotalAmount").text() || "0").replace(/[^\d.]/g, "");

      $.ajax({
        url: "/api/coupon/validate/",
        type: "POST",
        dataType: "json",
        data: {
          coupon: code,
          paymentMode: "online",
          cartPrice: cartPrice,
          type: "coupon",
          action: "validate"
        },
        success: function (data) {
          $btn.prop("disabled", false);
          if (data && data.status == 200) {
            $(".couponMsg").css("color", "#166534").text(data.msg || "Coupon applied!");
            var cur = parseFloat(($("#grandTotalAmount").text() || "0").replace(/[^\d.]/g, "")) || 0;
            var disc = parseFloat(data.discount || 0) || 0;
            var updated = Math.max(0, cur - disc);
            $("#grandTotalAmount").text("₹" + updated.toLocaleString("en-IN", { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
          } else {
            $(".couponMsg").css("color", "#b91c1c").text((data && data.msg) || "Invalid coupon code.");
          }
        },
        error: function () {
          $btn.prop("disabled", false);
          $(".couponMsg").css("color", "#b91c1c").text("Unable to verify coupon right now.");
        }
      });
    });

    // Proceed to Payment on /shipping/
    $("#continueToPayment").on("click", function (e) {
      e.preventDefault();
      var $btn = $(this);
      $btn.addClass("is-loading").attr("aria-disabled", "true").text("Preparing payment...");

      var formData = $(".shipping-box").serializeArray();
      formData.push({ name: "coupon", value: ($("#couponCode").val() || "").trim() });
      formData.push({ name: "type", value: "order" });
      formData.push({ name: "action", value: "generate" });
      formData.push({ name: "order", value: $("#orderId").val() });
      formData.push({ name: "paymentMode", value: "online" });

      $.ajax({
        url: "/api/ecom_gift/order/generate/",
        type: "POST",
        dataType: "json",
        data: formData,
        success: function (data) {
          if (data && data.status == 200 && data.url) {
            window.location.href = data.url;
          } else {
            notify((data && data.msg) || "Could not initiate payment.", "error");
            $btn.removeClass("is-loading").removeAttr("aria-disabled").text("Proceed to Payment");
          }
        },
        error: function () {
          notify("Payment gateway error. Please try again.", "error");
          $btn.removeClass("is-loading").removeAttr("aria-disabled").text("Proceed to Payment");
        }
      });
    });
  });
})();
