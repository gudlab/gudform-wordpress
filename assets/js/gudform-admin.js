/**
 * Settings screen: test the stored GudForm API key.
 */
(function () {
	'use strict';

	function ready(fn) {
		if (document.readyState === 'loading') {
			document.addEventListener('DOMContentLoaded', fn);
		} else {
			fn();
		}
	}

	ready(function () {
		var button = document.getElementById('gudform-test-connection');
		var result = document.getElementById('gudform-test-result');
		var config = window.gudformAdmin;

		if (!button || !result || !config || !config.restUrl) {
			return;
		}

		button.addEventListener('click', function () {
			var i18n = config.i18n || {};
			button.disabled = true;
			result.textContent = i18n.testing || 'Testing…';
			result.className = '';

			fetch(config.restUrl, {
				method: 'POST',
				credentials: 'same-origin',
				headers: {
					'Content-Type': 'application/json',
					'X-WP-Nonce': config.restNonce
				},
				body: '{}'
			})
				.then(function (response) {
					return response.json().then(function (body) {
						return { ok: response.ok, body: body };
					});
				})
				.then(function (payload) {
					var body = payload.body || {};
					if (payload.ok && body.ok) {
						result.textContent = body.message || '';
						result.className = 'notice notice-success inline';
						return;
					}

					var message = body.message || i18n.failed || '';
					result.textContent = message;
					result.className = 'notice notice-error inline';
				})
				.catch(function () {
					result.textContent = i18n.failed || '';
					result.className = 'notice notice-error inline';
				})
				.then(function () {
					button.disabled = false;
				});
		});
	});
})();
