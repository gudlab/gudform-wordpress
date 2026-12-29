/**
 * Resizes GudForm embed iframes from postMessage.
 *
 * Accepts gudform:resize only from https://www.gudform.com or
 * https://gudform.com, and only for the iframe whose contentWindow
 * is event.source, so several forms on one page resize independently.
 */
(function () {
	'use strict';

	var allowedOrigins = {
		'https://www.gudform.com': true,
		'https://gudform.com': true
	};

	function onMessage(event) {
		if (!allowedOrigins[event.origin]) {
			return;
		}

		var data = event.data;
		if (!data || data.type !== 'gudform:resize') {
			return;
		}

		if (typeof data.height !== 'number' || !isFinite(data.height) || data.height <= 0) {
			return;
		}

		var height = Math.max(320, Math.round(data.height));
		var frames = document.querySelectorAll('iframe[data-gudform-embed]');
		var i;

		for (i = 0; i < frames.length; i++) {
			if (event.source === frames[i].contentWindow) {
				frames[i].style.height = height + 'px';
				break;
			}
		}
	}

	window.addEventListener('message', onMessage);
})();
