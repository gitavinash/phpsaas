$(document).ready(function() {

	/** SweetAlert Pop Up Box */

	function popUpMessage(msgPostion, msgTxt, msgType) {

		Swal.fire({
			position: msgPostion,
			type: msgType,
			title: msgTxt,
			showConfirmButton: false,
			timer: 1500
		})

	}
	
	/** Image Uplaod Function */

	function imageUpload(formName, returnMsg, btnName) {
		$('#'+btnName).hide();
		var data = new FormData(document.getElementById(formName));
		$.ajax({
			type: 'POST',
			data: data,
			processData: false,
			contentType: false,
			dataType: 'JSON',
			encrypt: 'multipart/form-data',
			success: function(data) {
				popUpMessage('center', data.msg, data.status);
				$('#'+btnName).show();
			},
			error: function(data) {
				console.log(data);
				popUpMessage('center', data.msg, data.status);
				$('#'+btnName).show();
			}
		});
	}

	/** Start Image Preview Section */

	// Image Preview Default Function

	function imagePreview(input, imageName) {
		if (input.files && input.files[0]) {
		  	var reader = new FileReader();
		  	reader.onload = function(e) {
				$('.' + imageName + 'PreviewBox').show();
				$('#' + imageName + 'Path').attr('src', e.target.result);
				$('.' + imageName + 'UploadBox').hide();

				/** Only for feature image */

				if(imageName=='featureImage') {

					if($('#facebookPath').attr('src')=='') {
						$('.facebookPreviewBox').show();
						$('#facebookPath').attr('src', e.target.result);
						$('.facebookUploadBox').hide();
					}
	
					if($('#twitterPath').attr('src')=='') {
						$('.twitterPreviewBox').show();
						$('#twitterPath').attr('src', e.target.result);
						$('.twitterUploadBox').hide();
					}

				}

		  	}
		  	reader.readAsDataURL(input.files[0]);
		}
	}

	// Image Replace Default Function

	function imageReplace(idName) {
		$('.' + idName + 'PreviewBox').hide();
		$('#' + idName + 'Path').attr('src', '');
		if (idName === 'featureImage') {
			$('input[name="oldFeatureImage"], input[name="oldThumbnailImage"]').val('');
		} else if (idName === 'facebook') {
			$('input[name="oldFacebookImage"]').val('');
		} else if (idName === 'twitter') {
			$('input[name="oldTwitterImage"]').val('');
		}
		var $uploadBox = $('.' + idName + 'UploadBox');
		$uploadBox.show();
		$uploadBox.find('input[type="file"]').val('');
	}

	$(document).on(
		'click',
		'.featureImageUploadBox span, .facebookUploadBox span, .twitterUploadBox span, .profileUploadBox span, .siteIconUploadBox span, .siteLogoUploadBox span',
		function (e) {
			e.preventDefault();
			var $file = $(this).siblings('input[type="file"]');
			if ($file.length && $file[0]) {
				$file[0].click();
			}
		}
	);

	// change image action

	$(document).on('change', '#featureImage', function() {
		imagePreview(this, 'featureImage');
	});

	$(document).on('change', '#facebookImage', function() {
		imagePreview(this, 'facebook');
	});

	$(document).on('change', '#twitterImage', function() {
		imagePreview(this, 'twitter');
	});

	$(document).on('change', '#profileImage', function() {
		$('#updateProfileImage').show();
		imagePreview(this, 'profile');
	});

	$(document).on('change', '#siteIconImage', function() {
		imagePreview(this, 'siteIcon');
	});

	$(document).on('change', '#siteLogoImage', function() {
		imagePreview(this, 'siteLogo');
	});

	// replace image actions

	$(document).on('click', '#featureChangeImage', function(e) {
		e.preventDefault();
		imageReplace('featureImage');
	});

	$(document).on('click', '#facebookChangeImage', function(e) {
		e.preventDefault();
		imageReplace('facebook');
	});

	$(document).on('click', '#twitterChangeImage', function(e) {
		e.preventDefault();
		imageReplace('twitter');
	});

	$(document).on('click', '#profileChangeImage', function(e) {
		e.preventDefault();
		imageReplace('profile');
	});

	$(document).on('click', '#siteIconChangeImage', function(e) {
		e.preventDefault();
		imageReplace('siteIcon');
		$('#updateSiteIcon').show();
	});

	$(document).on('click', '#siteLogoChangeImage', function(e) {
		e.preventDefault();
		imageReplace('siteLogo');
		$('#updateSiteLogo').show();
	});

	/** End Image Preview Section */

	/** Start Tabs Section */

	$(document).on("click", ".tabs li", function (e) {
		e.preventDefault();
		var $tab = $(this);
		var targetId = $tab.attr("id");
		if (!targetId) return;

		var $tabsUl = $tab.closest("ul.tabs");
		var $section = $tab.closest("section");
		if (!$section.length) {
			$section = $tab.closest(".form-box, .product-add-ui, main, body");
		}

		$tabsUl.find("> li").removeClass("active");
		$tab.addClass("active");

		$section.find("> .generalTab, > .seo, > .fb, > .tw").hide();

		var $target = $section.find("> ." + targetId);
		if ($target.length) {
			$target.show();
		} else {
			$section.find("." + targetId).show();
		}

		if (typeof window.dispatchEvent === "function") {
			window.dispatchEvent(new Event("resize"));
		}
	});

	/** End Tabs Section */

	/** Start Code of Website Configuration Accordion Tabs */

	//  Website Configuration tab

	$('#configurationBtn').click(function() {

		$('#configurationBtn').addClass('active');
		$('#configurationTabBox').css('display', 'block');

		$('#adsTab').removeClass('active');
		$('#adsTabBox').hide();

		$('#robotsTab').removeClass('active');
		$('#robotsTabBox').hide();

		$('#mainfestTab').removeClass('active');
		$('#mainfestTabBox').hide();

	});

	$('#adsTab').click(function() {

		$('#adsTab').addClass('active');
		$('#adsTabBox').css('display', 'block');

		$('#configurationBtn').removeClass('active');
		$('#configurationTabBox').hide();

		$('#robotsTab').removeClass('active');
		$('#robotsTabBox').hide();

		$('#mainfestTab').removeClass('active');
		$('#mainfestTabBox').hide();

	});

	$('#robotsTab').click(function() {

		$('#robotsTab').addClass('active');
		$('#robotsTabBox').css('display', 'block');

		$('#configurationBtn').removeClass('active');
		$('#configurationTabBox').hide();

		$('#adsTab').removeClass('active');
		$('#adsTabBox').hide();

		$('#mainfestTab').removeClass('active');
		$('#mainfestTabBox').hide();

	});

	$('#mainfestTab').click(function() {

		$('#mainfestTab').addClass('active');
		$('#mainfestTabBox').css('display', 'block');

		$('#configurationBtn').removeClass('active');
		$('#configurationTabBox').hide();

		$('#adsTab').removeClass('active');
		$('#adsTabBox').hide();

		$('#robotsTab').removeClass('active');
		$('#robotsTabBox').hide();

	});

	/** Website Configuration */

	$('#updateWebsite').click(function(e) {
		e.preventDefault();

		$('#updateWebsite').hide();

		var websiteName = $('#websiteName').val();
		var websiteDescription = $('#websiteDescription').val();
		var websiteKeyword = $('#websiteKeyword').val();

		if(websiteName=='') {
			popUpMessage('center', 'Please enter website name', 'warning');
			$('#updateWebsite').show();
		} else if(websiteDescription=='') {
			popUpMessage('center', 'Please enter website description', 'warning');
			$('#updateWebsite').show();
		} else if(websiteKeyword=='') {
			popUpMessage('center', 'Please enter website keywords', 'warning');
			$('#updateWebsite').show();
		} else {
			
			$.ajax({
				type: 'POST',
				dataType: 'json',
				data: $('#websiteData').serialize(),
				success: function(data) {
					popUpMessage('center', data.msg, data.status);
					$('#updateWebsite').show();
				},
				error: function(data) {
					console.log(data);
					$('#updateWebsite').show();
				}
			})

		}

	});

	/** Ads.txt */

	$('#updateAdsTxt').click(function(e) {
		e.preventDefault();
		$('#updateAdsTxt').hide();
		$.ajax({
			type: 'POST',
			data: {
				type : 'setting',
				action : 'ads',
				adsData : $('#ads_txt').val()
			},
			success: function(data) {
				popUpMessage('center', data.msg, data.status);
				$('#updateAdsTxt').show();
			}, error : function(data) {
				console.log(data)
				popUpMessage('center', data.msg, data.status);
				$('#updateAdsTxt').show();
			}
		})

	});

	/** Robots.txt Website Configuration tab */

	$('#updateRobotTxt').click(function(e) {
		e.preventDefault();
		$('#updateRobotTxt').hide();
		
		$.ajax({
			type: 'POST',
			data: {
				type : 'setting',
				action : 'robots',
				robotsData : $('#robots_txt').val()
			},
			success: function(data) {
				popUpMessage('center', data.msg, data.status);
				$('#updateRobotTxt').show();
			}, error : function(data) {
				console.log(data);
				popUpMessage('center', data.msg, data.status);
				$('#updateRobotTxt').show();
			}
		})

	});

	/** Mainfest.json Website Configuration tab */

	$('#updateMainfestJson').click(function(e) {
		e.preventDefault();
		$('#updateMainfestJson').hide();
		
		$.ajax({
			type: 'POST',
			data: {
				type : 'setting',
				action : 'mainfest',
				mainfestData : $('#mainfest_json').val()
			},
			success: function(data) {
				popUpMessage('center', data.msg, data.status);
				$('#updateMainfestJson').show();
			}, error : function(data) {
				console.log(data);
				popUpMessage('center', data.msg, data.status);
				$('#updateMainfestJson').show();
			}
		})

	});

	/** End Code of Website Configuration Accordion Tabs */

	/** Update Password */

	$('#updatePasswordBtn').click(function(e) {
		e.preventDefault();
		$('#updatePasswordBtn').hide();

		var password = $('#password').val();
		var confirmPassword = $('#confirmPassword').val();

		var isPasswordSame = password.localeCompare(confirmPassword);

		if(password=='') {
			popUpMessage('center', 'Please enter your password', 'warning');
			$('#updatePasswordBtn').show();
		} else if(confirmPassword=='') {
			popUpMessage('center', 'Please confirm your password', 'warning');
			$('#updatePasswordBtn').show();
		} else if(isPasswordSame===0) {	
			
			$.ajax({
				type: 'POST',
				dataType: 'json',
				data: $('#updatePassword').serialize(),
				success: function(data) {

					popUpMessage('center', data.msg, data.status);

					$('#password').val('');
					$('#confirmPassword').val('');

					$('#updatePasswordBtn').show();
				},
				error: function(data) {
					console.log(data);
					$('#updatePasswordBtn').show();
				}
			})
			
		} else {
			popUpMessage('center', 'Your password not matched', 'warning');
			$('#updatePasswordBtn').show();
		}

	})

	/** Change Site Logo */

	$('#updateSiteLogo').click(function(e) {
		imageUpload('updateSiteLogoForm', true, 'updateSiteLogo');
	});

	/** Change Website Icon */

	$('#updateSiteIcon').click(function(e) {
		imageUpload('updateSiteIconForm', true, 'updateSiteIcon');
	});

	/** Change Profile Picture */

	$('#updateProfileImage').click(function() {
		imageUpload('updateProfileImageForm', true, 'updateProfileImage');
	});

	/** User profile update */

	$('#updateProfile').click(function(e) {
		e.preventDefault();
		$('#updateProfile').hide();
		var firstName = $('#firstName').val();
		var lastName = $('#lastName').val();
		var fullName = $('#fullName').val();
		var mobile = $('#mobile').val();

		if(firstName=='') {
			popUpMessage('center', 'Please enter your first name', 'warning');
			$('#updateProfile').show();
		} else if(lastName=='') {
			popUpMessage('center', 'Please enter your last name', 'warning');
			$('#updateProfile').show();
		} else if(fullName=='') {
			popUpMessage('center', 'Please enter your full name', 'warning');
			$('#updateProfile').show();
		} else if(mobile=='') {
			popUpMessage('center', 'Please enter your mobile number', 'warning');
			$('#updateProfile').show();
		} else {

			$.ajax({
				type: 'POST',
				dataType: 'json',
				data: $('#profileData').serialize(),
				success: function(data) {

					popUpMessage('center', data.msg, data.status);
					$('#updateProfile').show();
				},
				error: function(data) {
					console.log(data);
					$('#updateProfile').show();
				}
			})			

		}

	});

});