/**
 * Ultimate SEO Assistant - Post Editor Search Appearance Metabox Live SERP Preview
 */
(function () {
	'use strict';

	function initMetaboxPreview() {
		var titleInput = document.getElementById('ultimate_seo_assistant_seo_title');
		var descInput = document.getElementById('ultimate_seo_assistant_seo_desc');
		var titlePreview = document.getElementById('useoa-serp-title');
		var descPreview = document.getElementById('useoa-serp-desc');
		var titleCount = document.getElementById('useoa-title-count');
		var descCount = document.getElementById('useoa-desc-count');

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
