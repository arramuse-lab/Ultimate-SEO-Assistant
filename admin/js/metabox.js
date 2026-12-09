/**
 * Digitaluna Technical SEO Assistant - Post Editor Search Appearance Metabox Live SERP Preview
 */
(function () {
	'use strict';

	function initMetaboxPreview() {
		var titleInput = document.getElementById('digitaluna_technical_seo_assistant_seo_title');
		var descInput = document.getElementById('digitaluna_technical_seo_assistant_seo_desc');
		var titlePreview = document.getElementById('dtseo-serp-title');
		var descPreview = document.getElementById('dtseo-serp-desc');
		var titleCount = document.getElementById('dtseo-title-count');
		var descCount = document.getElementById('dtseo-desc-count');

		if (titleInput && titlePreview && titleCount) {
			titleInput.addEventListener('input', function () {
				titleCount.textContent = titleInput.value.length + '/60';
				titlePreview.textContent = titleInput.value || titleInput.placeholder;
			});
		}

		if (descInput && descPreview && descCount) {
			descInput.addEventListener('input', function () {
				descCount.textContent = descInput.value.length + '/160';
				descPreview.textContent = descInput.value || descInput.placeholder;
			});
		}
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', initMetaboxPreview, { once: true });
	} else {
		initMetaboxPreview();
	}
})();
