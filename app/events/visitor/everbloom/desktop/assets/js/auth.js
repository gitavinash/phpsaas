/**
 * EverBloom Authentication Controller (Password + Email OTP + Registration + Reset)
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

  function getRedirectUrl() {
    var params = new URLSearchParams(window.location.search);
    var raw = params.get("redirect_url") || params.get("redirect");
    if (!raw) return null;
    try {
      raw = decodeURIComponent(raw);
    } catch (_) {}
    return raw.startsWith("/") && !raw.startsWith("//") ? raw : null;
  }

  function startResendCountdown(btnId) {
    var countdown = 30;
    var $btn = $("#" + btnId);
    $btn.text("Resend OTP in " + countdown + "s").addClass("disabled").css("pointer-events", "none");
    var timer = setInterval(function () {
      countdown--;
      $btn.text("Resend OTP in " + countdown + "s");
      if (countdown <= 0) {
        clearInterval(timer);
        $btn.text("Resend OTP").removeClass("disabled").css("pointer-events", "auto");
      }
    }, 1000);
  }

  $(document).ready(function () {
    // Password visibility toggle
    $(document).on("click", ".password-toggle-btn", function (e) {
      e.preventDefault();
      var $btn = $(this);
      var $input = $btn.closest(".eb-password-wrap").find("input");
      if (!$input.length) return;
      var showing = $input.attr("type") === "text";
      $input.attr("type", showing ? "password" : "text");
      $btn.attr("aria-label", showing ? "Show password" : "Hide password");
      $btn.find(".icon-eye").toggleClass("eb-hidden", !showing);
      $btn.find(".icon-eye-off").toggleClass("eb-hidden", showing);
    });

    // Password Login
    $("#loginBtn").on("click", function (e) {
      e.preventDefault();
      var $btn = $(this);
      var email = ($("#email").val() || "").trim();
      var pass = $("#pass").val() || "";
      if (!email) { notify("Please enter your email address.", "warning"); return; }
      if (!pass) { notify("Please enter your password.", "warning"); return; }

      $btn.prop("disabled", true).text("Signing in...");
      $.ajax({
        url: "/api/auth/login/",
        type: "POST",
        dataType: "json",
        data: $("#login").serialize(),
        success: function (data) {
          if (data && data.status === "success") {
            window.location.href = data.url || "/dashboard/";
          } else {
            notify((data && data.msg) || "Invalid credentials.", (data && data.status) || "error");
            $btn.prop("disabled", false).text("Log in");
          }
        },
        error: function (xhr) {
          var msg = (xhr.responseJSON && xhr.responseJSON.msg) || "Unable to log in right now.";
          notify(msg, "error");
          $btn.prop("disabled", false).text("Log in");
        }
      });
    });

    // Email OTP Step 1: Send OTP
    $("#emailLoginContinueBtn").on("click", function (e) {
      e.preventDefault();
      var $btn = $(this);
      var email = ($("#email").val() || "").trim();
      var regex = /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;
      if (!regex.test(email)) {
        notify("Please enter a valid email address.", "warning");
        return;
      }
      $btn.prop("disabled", true).text("Sending code...");
      $.ajax({
        url: "/api/auth/auth-by-email/",
        type: "GET",
        dataType: "json",
        data: { email: email, reg_type: "customer" },
        success: function (data) {
          $btn.prop("disabled", false).text("Continue");
          if (data && data.status === "success") {
            $("#enterEmail").addClass("eb-hidden");
            $("#verifyEmailOTP").removeClass("eb-hidden");
            $("#otpEmailValue").val("").focus();
            startResendCountdown("resendEmailOTPBtn");
            try {
              localStorage.setItem("email", email);
              localStorage.setItem("otpRef", data.otpRef);
            } catch (_) {}
          } else {
            notify((data && data.msg) || "Could not send verification code.", "error");
          }
        },
        error: function (xhr) {
          $btn.prop("disabled", false).text("Continue");
          notify((xhr.responseJSON && xhr.responseJSON.msg) || "Failed to send OTP.", "error");
        }
      });
    });

    // Email OTP Step 2: Verify OTP
    $("#verifyEmailOTPBtn").on("click", function (e) {
      e.preventDefault();
      var $btn = $(this);
      var otpValue = ($("#otpEmailValue").val() || "").trim();
      if (!/^\d{6}$/.test(otpValue)) {
        notify("Please enter a valid 6-digit code.", "warning");
        return;
      }
      $btn.prop("disabled", true).text("Verifying...");
      $.ajax({
        url: "/api/auth/verify-otp/",
        type: "GET",
        dataType: "json",
        data: {
          otp_ref_id: localStorage.getItem("otpRef"),
          otp_code: otpValue,
          otp_mode: "email"
        },
        success: function (data) {
          $btn.prop("disabled", false).text("Verify OTP");
          if (data && data.status === "success") {
            $("#verifyEmailOTP").addClass("eb-hidden");
            var redirect = getRedirectUrl();
            if (data.existingUser) {
              notify("Signed in successfully!", "success");
              window.location.href = redirect || "/dashboard/";
            } else {
              $("#registrationForm").removeClass("eb-hidden");
              try { localStorage.setItem("user_id", data.userInfo); } catch (_) {}
            }
          } else {
            notify((data && data.msg) || "Invalid OTP code.", "error");
          }
        },
        error: function (xhr) {
          $btn.prop("disabled", false).text("Verify OTP");
          notify((xhr.responseJSON && xhr.responseJSON.msg) || "OTP verification failed.", "error");
        }
      });
    });

    $("#resendEmailOTPBtn").on("click", function (e) {
      e.preventDefault();
      startResendCountdown("resendEmailOTPBtn");
      $.ajax({
        url: "/api/auth/resend-otp/",
        type: "GET",
        dataType: "json",
        data: { otp_ref_id: localStorage.getItem("otpRef"), otp_mode: "email" },
        success: function (data) {
          notify((data && data.msg) || "OTP resent.", (data && data.status) || "info");
        },
        error: function (xhr) {
          notify((xhr.responseJSON && xhr.responseJSON.msg) || "Unable to resend OTP.", "error");
        }
      });
    });

    // Email OTP Step 3: Complete Profile Registration
    $("#registration").on("submit", function (e) {
      e.preventDefault();
      var $btn = $("#registrationeBtn");
      var fullName = ($("#fullName").val() || "").trim();
      var mobile = ($("#mobile").val() || "").trim().replace(/^(\+91[\-\s]?|0)/, "");
      if (!fullName) { notify("Full name is required.", "warning"); return; }
      if (!/^[6-9]\d{9}$/.test(mobile)) { notify("Please enter a valid 10-digit mobile number.", "warning"); return; }

      var fd = new FormData(this);
      var uid = localStorage.getItem("user_id");
      if (uid) fd.append("user_id", uid);

      $btn.prop("disabled", true).text("Creating profile...");
      $.ajax({
        url: "/api/auth/registation/",
        type: "POST",
        data: fd,
        processData: false,
        contentType: false,
        dataType: "json",
        success: function (data) {
          if (data && data.status === "success") {
            notify(data.msg || "Registration complete!", "success");
            try {
              localStorage.removeItem("user_id");
              localStorage.removeItem("otpRef");
              localStorage.removeItem("email");
            } catch (_) {}
            var redirect = getRedirectUrl();
            setTimeout(function () { window.location.href = redirect || "/dashboard/"; }, 1200);
          } else {
            notify((data && data.msg) || "Unable to complete profile.", "error");
            $btn.prop("disabled", false).text("Complete Registration");
          }
        },
        error: function (xhr) {
          notify((xhr.responseJSON && xhr.responseJSON.msg) || "Something went wrong.", "error");
          $btn.prop("disabled", false).text("Complete Registration");
        }
      });
    });

    // Standard Registration
    $("#registerBtn").on("click", function (e) {
      e.preventDefault();
      var $btn = $(this);
      var firstName = ($("#first_name").val() || "").trim();
      var lastName = ($("#last_name").val() || "").trim();
      var mobile = ($("#mobile").val() || "").trim().replace(/^(\+91[\-\s]?|0)/, "");
      var email = ($("#email").val() || "").trim();
      var password = $("#password").val() || "";
      var confirmPassword = $("#confirmPassword").val() || "";

      if (!firstName) { notify("Please enter your first name.", "warning"); return; }
      if (!lastName) { notify("Please enter your last name.", "warning"); return; }
      if (!/^[6-9]\d{9}$/.test(mobile)) { notify("Please enter a valid 10-digit mobile number.", "warning"); return; }
      if (!email) { notify("Please enter your email address.", "warning"); return; }
      if (!password || password !== confirmPassword) { notify("Passwords do not match.", "warning"); return; }

      $btn.prop("disabled", true).text("Creating account...");
      $.ajax({
        url: "/api/auth/register/",
        type: "POST",
        dataType: "json",
        data: $("#register").serialize(),
        success: function (data) {
          if (data && data.status === "success") {
            notify(data.msg || "Account created!", "success");
            window.location.href = (data.url && data.url !== "#") ? data.url : "/login/";
          } else {
            notify((data && data.msg) || "Registration failed.", (data && data.status) || "error");
            $btn.prop("disabled", false).text("Create Account");
          }
        },
        error: function (xhr) {
          notify((xhr.responseJSON && xhr.responseJSON.msg) || "Unable to register right now.", "error");
          $btn.prop("disabled", false).text("Create Account");
        }
      });
    });

    // Forgot Password
    $("#forgotPassword").on("click", function (e) {
      e.preventDefault();
      var $btn = $(this);
      var email = ($("#email").val() || "").trim();
      if (!email) { notify("Please enter your registered email.", "warning"); return; }
      $btn.prop("disabled", true).text("Sending...");
      $.ajax({
        url: "/api/auth/forgotPassword/",
        type: "POST",
        dataType: "json",
        data: $("#forgot").serialize(),
        success: function (data) {
          $btn.prop("disabled", false).text("Send Reset Link");
          if (data && data.status === "success") {
            $(".beforeClick").addClass("eb-hidden");
            $(".afterClick").removeClass("eb-hidden");
            $("#statusMsg").text(data.msg);
            notify(data.msg, "success");
          } else {
            notify((data && data.msg) || "No account found.", (data && data.status) || "warning");
          }
        },
        error: function () {
          $btn.prop("disabled", false).text("Send Reset Link");
          notify("Unable to send reset instructions.", "error");
        }
      });
    });

    // Update Password
    $("#updatePassword").on("click", function (e) {
      e.preventDefault();
      var $btn = $(this);
      var pass = $("#password").val() || "";
      var cnf = $("#confirmPassword").val() || "";
      if (!pass || pass !== cnf) {
        notify("Passwords do not match.", "warning");
        return;
      }
      $btn.prop("disabled", true).text("Updating...");
      $.ajax({
        url: "/api/auth/updatePassword/",
        type: "POST",
        dataType: "json",
        data: $("#updatePasswordForm").serialize(),
        success: function (data) {
          if (data && data.status === "success") {
            $(".beforeClick").addClass("eb-hidden");
            $(".afterClick").removeClass("eb-hidden");
            $("#statusMsg").text(data.msg);
            notify(data.msg, "success");
            setTimeout(function () { window.location.href = "/login/"; }, 1500);
          } else {
            $btn.prop("disabled", false).text("Update Password");
            notify((data && data.msg) || "Unable to update password.", "error");
          }
        },
        error: function () {
          $btn.prop("disabled", false).text("Update Password");
          notify("Error updating password.", "error");
        }
      });
    });

    // Resend Verification Email
    $("#resendVerificationMail").on("click", function (e) {
      e.preventDefault();
      var $btn = $(this);
      $btn.prop("disabled", true).text("Sending...");
      $.ajax({
        url: "/api/auth/emailVerification/",
        type: "POST",
        dataType: "json",
        data: $("#verifyEmail").serialize(),
        success: function (data) {
          if (data && data.status === "success") {
            $(".beforeClick").addClass("eb-hidden");
            $(".afterClick").removeClass("eb-hidden");
            $("#statusMsg").text(data.msg);
            notify(data.msg, "success");
          } else {
            $btn.prop("disabled", false).text("Resend Verification Email");
            notify((data && data.msg) || "Unable to send verification email.", "error");
          }
        },
        error: function () {
          $btn.prop("disabled", false).text("Resend Verification Email");
          notify("Network error.", "error");
        }
      });
    });
  });
})();
