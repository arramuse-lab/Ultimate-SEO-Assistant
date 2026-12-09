/**
 * Digitaluna Technical SEO Assistant - Delayed Third-Party JavaScript Loader
 * Passive-only interaction trigger (bfcache-safe, zero unload listeners).
 */
(function () {
	'use strict';

	var triggered = false;
	var interactionEvents = ['pointerdown', 'keydown', 'touchstart', 'scroll', 'mousemove'];

	function loadDelayedScripts() {
		if (triggered) {
			return;
		}
		triggered = true;

		interactionEvents.forEach(function (eventName) {
			window.removeEventListener(eventName, loadDelayedScripts, { passive: true });
		});

		var placeholders = document.querySelectorAll('script[type="text/dtseo-delayed"]');
		if (!placeholders.length) {
			return;
		}

		placeholders.forEach(function (placeholder) {
			var script = document.createElement('script');
			var delayedSrc = placeholder.getAttribute('data-dtseo-src');
			var delayedType = placeholder.getAttribute('data-dtseo-type');

			Array.prototype.slice.call(placeholder.attributes).forEach(function (attr) {
				if (attr.name === 'type' || attr.name === 'data-dtseo-src' || attr.name === 'data-dtseo-type') {
					return;
				}
				if (delayedSrc && attr.name === 'async') {
					return;
				}
				script.setAttribute(attr.name, attr.value);
			});

			if (delayedType) {
				script.type = delayedType;
			}

			if (delayedSrc) {
				script.src = delayedSrc;
				script.async = false;
			} else {
				script.text = placeholder.textContent;
			}

			if (placeholder.parentNode) {
				placeholder.parentNode.replaceChild(script, placeholder);
			}
		});
	}

	interactionEvents.forEach(function (eventName) {
		window.addEventListener(eventName, loadDelayedScripts, { passive: true, once: true });
	});

	window.setTimeout(loadDelayedScripts, 5000);
})();
