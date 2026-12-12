var captcha_width;
jQuery(document).ready(function () {
	captcha_width = 280;

	jQuery('.wpfc-captcha').each(function () {
		var $captcha = jQuery(this);
		var $form = $captcha.closest('form');
		var token = $captcha.data('token');
		var form = $captcha.data('form');

		$form.find('input[type="submit"], button[type="submit"]').prop('disabled', true);

		var $tokenInput = $captcha.closest('.wpfc-slidercaptcha').find('input[name="wfpc_token"]');
		var nonce = window.wfpc_ajax ? wfpc_ajax.nonce : '';

		if (!form || !window.wfpc_ajax) {
			return;
		}

		jQuery.ajax({
			url: wfpc_ajax.url,
			type: 'POST',
			dataType: 'json',
			data: {
				action: 'wfpc_get_challenge',
				nonce: nonce,
				token: token || '',
				form: form
			}
		}).done(function (response) {
			if (!response || !response.success || !response.data) {
				return;
			}
			// The server may issue a fresh token (e.g. the page came from a cache).
			if (response.data.token) {
				token = response.data.token;
				$captcha.attr('data-token', token).data('token', token);
				$tokenInput.val(token);
			}
			if (response.data.nonce) {
				nonce = response.data.nonce;
			}

			$captcha.sliderCaptcha({
				width: captcha_width,
				successText: (wfpc_ajax.i18n && wfpc_ajax.i18n.verified) || '',
				refreshLabel: (wfpc_ajax.i18n && wfpc_ajax.i18n.refresh) || '',
				barText: $captcha.data('slider'),
				failedText: $captcha.data('tryagain'),
				backgroundImage: response.data.background,
				pieceImage: response.data.piece,
				onRefresh: function () {
					var self = jQuery(this).data('lgb.SliderCaptcha');
					if (!self) {
						return;
					}
					jQuery.ajax({
						url: wfpc_ajax.url,
						type: 'POST',
						dataType: 'json',
						data: {
							action: 'wfpc_get_challenge',
							nonce: nonce,
							token: '',
							form: form
						}
					}).done(function (fresh) {
						if (!fresh || !fresh.success || !fresh.data) {
							return;
						}
						if (fresh.data.token) {
							token = fresh.data.token;
							$captcha.attr('data-token', token).data('token', token);
							$tokenInput.val(token);
						}
						if (fresh.data.nonce) {
							nonce = fresh.data.nonce;
						}
						self.options.backgroundImage = fresh.data.background;
						self.options.pieceImage = fresh.data.piece;
						self.img.setSrc();
					});
				},
				onSuccess: function () {
					var self = this;
					var position = parseInt(this.block && this.block.style ? this.block.style.left : this.x, 10);
					jQuery.ajax({
						url: wfpc_ajax.url,
						type: 'POST',
						dataType: 'json',
						data: {
							action: 'wfpc_ajax_verify',
							nonce: nonce,
							token: token,
							form: form,
							position: position
						}
					}).done(function (verify) {
						if (verify && verify.success) {
							$form.find('input[type="submit"], button[type="submit"]').prop('disabled', false);
						}
					}).fail(function () {
						self.status.text(self.options.failedText).addClass('wpfc-status-error');
						self.sliderContainer.removeClass('wpfc-sliderContainer_success').addClass('wpfc-sliderContainer_fail');
						self.$element.removeClass('wpfc-is-success');
						setTimeout(function () { self.reset(); }, 1200);
					});
				}
			});
		});
	});
});
