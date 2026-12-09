/**
 * Digitaluna Technical SEO Assistant - Lightweight YouTube Facade Loader
 * Replaces placeholder thumbnails with privacy-enhanced YouTube embeds on click or keyboard activation.
 */
(function () {
	'use strict';

	function loadYouTubeIframe(container) {
		if (container.getAttribute('data-yt-loaded') === '1') {
			return;
		}
		var videoId = container.getAttribute('data-yt-id');
		if (!videoId) {
			return;
		}

		container.setAttribute('data-yt-loaded', '1');
		container.removeAttribute('data-yt-id');
		container.removeAttribute('role');
		container.removeAttribute('tabindex');

		var iframe = document.createElement('iframe');
		iframe.src = 'https://www.youtube-nocookie.com/embed/' + encodeURIComponent(videoId) + '?autoplay=1&rel=0';
		iframe.title = container.getAttribute('aria-label') || 'YouTube video player';
		iframe.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture';
		iframe.allowFullscreen = true;

		container.innerHTML = '';
		container.appendChild(iframe);
	}

	function initFacades() {
		var facades = document.querySelectorAll('.dtseo-yt-facade');
		if (!facades.length) {
			return;
		}

		facades.forEach(function (el) {
			el.addEventListener(
				'click',
				function () {
					loadYouTubeIframe(el);
				},
				{ once: true }
			);

			el.addEventListener(
				'keydown',
				function (event) {
					if (event.key === 'Enter' || event.key === ' ') {
						event.preventDefault();
						loadYouTubeIframe(el);
					}
				},
				{ once: true }
			);
		});
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', initFacades, { once: true });
	} else {
		initFacades();
	}
})();
