/**
 * Ultimate SEO Assistant Admin Vanilla JavaScript
 * Zero jQuery, zero React, zero REST API. Communicates via nonce-verified admin-ajax.php.
 */
(function () {
	'use strict';

	if (typeof window.ultimateSeoAssistantAdmin === 'undefined') {
		return;
	}

	var cfg = window.ultimateSeoAssistantAdmin;

	/**
	 * Display an accessible status toast in the top toast region.
	 *
	 * @param {string} message Text message.
	 * @param {string} type    'success' | 'error' | 'info'
	 */
	function showToast(message, type) {
		var region = document.getElementById('useoa-toast-region');
		if (!region) {
			return;
		}
		var el = document.createElement('div');
		el.className = 'useoa-toast useoa-toast--' + (type || 'info');
		el.textContent = message;
		region.innerHTML = '';
		region.appendChild(el);
	}

	/**
	 * Escape HTML entities safely before inserting dynamic text.
	 *
	 * @param {string} str Raw string.
	 * @returns {string}
	 */
	function escapeHtml(str) {
		var div = document.createElement('div');
		div.textContent = String(str == null ? '' : str);
		return div.innerHTML;
	}

	/**
	 * Helper for POSTing FormData to admin-ajax.php with CSRF nonce.
	 *
	 * @param {string} action WordPress ajax action name.
	 * @param {FormData} [extraData] Optional additional form fields.
	 * @returns {Promise<Object>}
	 */
	function postAjax(action, extraData) {
		var fd = extraData instanceof FormData ? extraData : new FormData();
		fd.append('action', action);
		fd.append('nonce', cfg.nonce);

		return fetch(cfg.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			body: fd
		}).then(function (res) {
			return res.json();
		});
	}

	// 1. Live WebP quality slider readout.
	var webpRange = document.getElementById('useoa_webp_quality');
	var webpOut = document.getElementById('useoa_webp_quality_out');
	if (webpRange && webpOut) {
		webpRange.addEventListener('input', function () {
			webpOut.textContent = webpRange.value + '%';
		});
	}

	// 2. Clear generated minified/combined CSS assets button.
	var clearAssetsBtn = document.getElementById('useoa-clear-assets-top');
	if (clearAssetsBtn) {
		clearAssetsBtn.addEventListener('click', function () {
			var originalHtml = clearAssetsBtn.innerHTML;
			clearAssetsBtn.disabled = true;
			clearAssetsBtn.textContent = cfg.i18n.clearing;

			postAjax('ultimate_seo_assistant_clear_assets')
				.then(function (resp) {
					if (resp && resp.success) {
						showToast(resp.data.message, 'success');
						clearAssetsBtn.innerHTML = originalHtml;
						var chip = document.getElementById('useoa-assets-size-chip');
						if (chip && resp.data.stats) {
							chip.textContent = resp.data.stats.formatted;
						}
						var dashStat = document.getElementById('useoa-dashboard-assets-stat');
						if (dashStat && resp.data.stats) {
							dashStat.textContent = resp.data.stats.files + ' files (' + resp.data.stats.formatted + ')';
						}
					} else {
						clearAssetsBtn.innerHTML = originalHtml;
						showToast((resp && resp.data && resp.data.message) || cfg.i18n.errorGeneric, 'error');
					}
				})
				.catch(function () {
					clearAssetsBtn.innerHTML = originalHtml;
					showToast(cfg.i18n.errorGeneric, 'error');
				})
				.finally(function () {
					clearAssetsBtn.disabled = false;
				});
		});
	}

	// 3. On-demand Database Maintenance runner.
	var runDbBtn = document.getElementById('useoa-run-db-cleanup');
	if (runDbBtn) {
		runDbBtn.addEventListener('click', function () {
			var checks = document.querySelectorAll('.useoa-db-task-checkbox:checked');
			var fd = new FormData();
			checks.forEach(function (box) {
				fd.append('tasks[]', box.getAttribute('data-task') || '');
			});

			var label = runDbBtn.textContent;
			runDbBtn.disabled = true;
			runDbBtn.textContent = cfg.i18n.cleaning;

			postAjax('ultimate_seo_assistant_run_db_cleanup', fd)
				.then(function (resp) {
					if (resp && resp.success) {
						showToast(resp.data.message, 'success');
						if (resp.data.counts) {
							Object.keys(resp.data.counts).forEach(function (key) {
								var pill = document.querySelector('[data-db-count="' + key + '"]');
								if (pill) {
									pill.textContent = String(resp.data.counts[key]);
								}
							});
						}
						var lastRun = document.getElementById('useoa-db-last-run');
						if (lastRun && resp.data.last_cleanup) {
							lastRun.textContent = 'Last run: ' + resp.data.last_cleanup;
						}
					} else {
						showToast((resp && resp.data && resp.data.message) || cfg.i18n.errorGeneric, 'error');
					}
				})
				.catch(function () {
					showToast(cfg.i18n.errorGeneric, 'error');
				})
				.finally(function () {
					runDbBtn.disabled = false;
					runDbBtn.textContent = label;
				});
		});
	}

	// 4. Batch Media Optimizer (Compression / WebP) chunked runner.
	var batchButtons = document.querySelectorAll('.useoa-batch-trigger');
	batchButtons.forEach(function (btn) {
		btn.addEventListener('click', function () {
			var mode = btn.getAttribute('data-mode') || 'webp';
			var progressWrap = document.getElementById('useoa-progress-' + mode);
			var fill = progressWrap ? progressWrap.querySelector('.useoa-progress-fill') : null;
			var pctLabel = progressWrap ? progressWrap.querySelector('.useoa-progress-label') : null;
			var origText = btn.textContent;

			btn.disabled = true;
			btn.textContent = cfg.i18n.processing;
			if (progressWrap) {
				progressWrap.hidden = false;
			}

			function step() {
				var fd = new FormData();
				fd.append('mode', mode);

				postAjax('ultimate_seo_assistant_batch_media', fd)
					.then(function (resp) {
						if (!resp || !resp.success) {
							showToast((resp && resp.data && resp.data.message) || cfg.i18n.errorGeneric, 'error');
							btn.disabled = false;
							btn.textContent = origText;
							return;
						}

						var stats = resp.data.stats || {};
						var total = stats.total || 0;
						var doneCount = mode === 'webp' ? (stats.webp || 0) : (stats.compressed || 0);
						var pct = total > 0 ? Math.min(100, Math.round((doneCount / total) * 100)) : 100;

						if (fill) {
							fill.style.width = pct + '%';
						}
						if (pctLabel) {
							pctLabel.textContent = pct + '%';
						}

						var counterEl = document.getElementById(mode === 'webp' ? 'useoa-webp-counter' : 'useoa-compress-counter');
						if (counterEl && total >= 0) {
							counterEl.textContent = doneCount + ' / ' + total + (mode === 'webp' ? ' WebP ready' : ' optimized');
						}

						if (resp.data.batch && !resp.data.batch.done && resp.data.batch.processed > 0) {
							step();
						} else {
							showToast(cfg.i18n.done + ' (' + doneCount + '/' + total + ')', 'success');
							btn.disabled = false;
							btn.textContent = origText;
						}
					})
					.catch(function () {
						showToast(cfg.i18n.errorGeneric, 'error');
						btn.disabled = false;
						btn.textContent = origText;
					});
			}

			step();
		});
	});

	// 5. On-demand Google PageSpeed Insights v5 / GTmetrix API v2.0 analyzer.
	var psiBtn = document.getElementById('useoa-run-psi');
	if (psiBtn) {
		psiBtn.addEventListener('click', function () {
			var urlInput = document.getElementById('useoa-psi-url');
			var stratInput = document.getElementById('useoa-psi-strategy');
			var engineInput = document.getElementById('useoa-psi-engine');
			var resultsEl = document.getElementById('useoa-psi-results');
			var trendWrap = document.getElementById('useoa-trend-chart-wrap');
			var origText = psiBtn.textContent;

			var fd = new FormData();
			fd.append('url', urlInput ? urlInput.value : '');
			fd.append('strategy', stratInput ? stratInput.value : 'mobile');
			fd.append('engine', engineInput ? engineInput.value : 'psi');

			psiBtn.disabled = true;
			psiBtn.textContent = cfg.i18n.running;
			showToast(cfg.i18n.testing, 'info');

			postAjax('ultimate_seo_assistant_run_speed_test', fd)
				.then(function (resp) {
					if (!resp || !resp.success) {
						showToast((resp && resp.data && resp.data.message) || cfg.i18n.errorGeneric, 'error');
						return;
					}

					showToast(resp.data.message, 'success');
					if (resultsEl && resp.data.result) {
						renderPsiResult(resultsEl, resp.data.result);
					}
					if (trendWrap && resp.data.trend_svg) {
						trendWrap.innerHTML =
							'<div class="useoa-trend-legend">' +
								'<span class="useoa-legend-item"><i class="useoa-dot useoa-dot--blue"></i> Performance Score</span>' +
								'<span class="useoa-legend-item"><i class="useoa-dot useoa-dot--emerald"></i> Structure Score</span>' +
							'</div>' + resp.data.trend_svg;
					}
				})
				.catch(function () {
					showToast(cfg.i18n.errorGeneric, 'error');
				})
				.finally(function () {
					psiBtn.disabled = false;
					psiBtn.textContent = origText;
				});
		});
	}

	/**
	 * Render returned PageSpeed Insights / GTmetrix result into the container.
	 *
	 * @param {HTMLElement} container Target DOM element.
	 * @param {Object} r Parsed analyzer result object.
	 */
	function renderPsiResult(container, r) {
		var score = Number(r.score || 0);
		var structScore = Number(r.structure_score != null ? r.structure_score : score);
		var grade = String(r.grade || (score >= 90 ? 'A' : (score >= 80 ? 'B' : (score >= 70 ? 'C' : (score >= 60 ? 'D' : 'F')))));
		var band = score >= 90 ? 'good' : (score >= 50 ? 'warn' : 'poor');
		var sBand = structScore >= 90 ? 'good' : (structScore >= 50 ? 'warn' : 'poor');
		var gBand = (grade === 'A' || grade === 'B') ? 'good' : ((grade === 'C' || grade === 'D') ? 'warn' : 'poor');
		var metrics = r.metrics || {};
		var order = [
			['lcp', 'LCP'],
			['fcp', 'FCP'],
			['cls', 'CLS'],
			['tbt', 'TBT'],
			['si', 'Speed Index'],
			['ttfb', 'TTFB']
		];

		var cwvHtml = order.map(function (pair) {
			var m = metrics[pair[0]] || { display: '-', status: 'neutral' };
			return '<div class="useoa-cwv-tile useoa-cwv-tile--' + escapeHtml(m.status) + '">' +
				'<span class="useoa-cwv-label">' + escapeHtml(pair[1]) + '</span>' +
				'<strong class="useoa-cwv-val">' + escapeHtml(m.display) + '</strong>' +
				'</div>';
		}).join('');

		var cruxHtml = '';
		if (r.crux && r.crux.metrics) {
			var cruxKeys = Object.keys(r.crux.metrics);
			if (cruxKeys.length > 0) {
				cruxHtml = '<div class="useoa-subpanel"><div class="useoa-subpanel-head"><h4>Real User Experience (CrUX Field Data)</h4>' +
					(r.crux.overall ? '<span class="useoa-badge useoa-badge--ok">' + escapeHtml(r.crux.overall) + '</span>' : '') +
					'</div><div class="useoa-cwv-grid useoa-cwv-grid--5">' +
					cruxKeys.map(function (k) {
						var cm = r.crux.metrics[k];
						return '<div class="useoa-cwv-tile useoa-cwv-tile--' + escapeHtml(cm.status) + '">' +
							'<span class="useoa-cwv-label">' + escapeHtml(cm.label) + '</span>' +
							'<strong class="useoa-cwv-val">' + escapeHtml(cm.display) + '</strong>' +
							'</div>';
					}).join('') +
					'</div></div>';
			}
		}

		var resHtml = '';
		if (r.resources && (r.resources.total_bytes || r.resources.total_requests)) {
			resHtml = '<div class="useoa-subpanel"><h4>Page Weight & Request Waterfall Summary</h4>' +
				'<div class="useoa-grid-3">' +
					'<div class="useoa-cwv-tile"><span class="useoa-cwv-label">Total Page Size</span><strong class="useoa-cwv-val">' + escapeHtml(r.resources.total_formatted || '-') + '</strong></div>' +
					'<div class="useoa-cwv-tile"><span class="useoa-cwv-label">Total HTTP Requests</span><strong class="useoa-cwv-val">' + escapeHtml(String(r.resources.total_requests || 0)) + '</strong></div>' +
					'<div class="useoa-cwv-tile"><span class="useoa-cwv-label">DOM Elements</span><strong class="useoa-cwv-val">' + escapeHtml(String(r.resources.dom_nodes || 0)) + '</strong></div>' +
				'</div></div>';
		}

		var oppsHtml = '';
		if (Array.isArray(r.opportunities) && r.opportunities.length > 0) {
			oppsHtml = '<div class="useoa-opps"><h4>Top Optimization Opportunities (Ranked by Impact)</h4><ul class="useoa-opps-list">' +
				r.opportunities.map(function (o) {
					return '<li><span>' + escapeHtml(o.title) + '</span><span class="useoa-muted">' + escapeHtml(o.display) + '</span></li>';
				}).join('') +
				'</ul></div>';
		}

		container.classList.remove('is-empty');
		container.innerHTML =
			'<div class="useoa-psi-summary">' +
				'<div class="useoa-grade-tile useoa-grade-tile--' + gBand + '"><span>GRADE</span><strong>' + escapeHtml(grade) + '</strong></div>' +
				'<div class="useoa-score-circle useoa-score-circle--' + band + '"><strong>' + escapeHtml(score) + '</strong><span>PERF</span></div>' +
				'<div class="useoa-score-circle useoa-score-circle--' + sBand + '"><strong>' + escapeHtml(structScore) + '</strong><span>STRUCT</span></div>' +
				'<div class="useoa-psi-meta">' +
					'<p class="useoa-psi-url-display">' + escapeHtml(r.url) + '</p>' +
					'<p class="useoa-muted">' + escapeHtml(String(r.engine || 'psi').toUpperCase() + ' | ' + String(r.strategy || 'mobile').toUpperCase() + ' | ' + (r.location || 'Lighthouse Lab') + ' | ' + (r.tested_at || '')) + '</p>' +
				'</div>' +
			'</div>' +
			'<div class="useoa-cwv-grid">' + cwvHtml + '</div>' +
			cruxHtml +
			resHtml +
			oppsHtml;
	}

	// 6. Confirm before full settings reset.
	var resetForm = document.getElementById('useoa-reset-form');
	if (resetForm) {
		resetForm.addEventListener('submit', function (e) {
			if (!window.confirm(cfg.i18n.confirmReset)) {
				e.preventDefault();
			}
		});
	}

	// 7. Copy-to-clipboard buttons (Redirect URI & Sitemap URL).
	document.querySelectorAll('.useoa-copy-btn').forEach(function (btn) {
		btn.addEventListener('click', function () {
			var targetId = btn.getAttribute('data-copy-target');
			var input = targetId ? document.getElementById(targetId) : null;
			if (!input) {
				return;
			}
			var val = input.value || '';
			if (navigator.clipboard && navigator.clipboard.writeText) {
				navigator.clipboard.writeText(val).then(function () {
					showToast('Copied to clipboard.', 'success');
				});
			} else {
				input.select();
				document.execCommand('copy');
				showToast('Copied to clipboard.', 'success');
			}
		});
	});

	// 8. Google Search Console: 1-Click Submit Sitemap via OAuth API.
	var gscSubmitBtn = document.getElementById('useoa-gsc-submit-sitemap');
	if (gscSubmitBtn) {
		gscSubmitBtn.addEventListener('click', function () {
			var orig = gscSubmitBtn.textContent;
			gscSubmitBtn.disabled = true;
			gscSubmitBtn.textContent = cfg.i18n.running;

			postAjax('ultimate_seo_assistant_gsc_submit_sitemap')
				.then(function (resp) {
					if (resp && resp.success) {
						showToast(resp.data.message, 'success');
					} else {
						showToast((resp && resp.data && resp.data.message) || cfg.i18n.errorGeneric, 'error');
					}
				})
				.catch(function () {
					showToast(cfg.i18n.errorGeneric, 'error');
				})
				.finally(function () {
					gscSubmitBtn.disabled = false;
					gscSubmitBtn.textContent = orig;
				});
		});
	}

	// 9. Google Search Console: On-demand 28-day Search Performance fetch.
	var gscStatsBtn = document.getElementById('useoa-gsc-fetch-stats');
	if (gscStatsBtn) {
		gscStatsBtn.addEventListener('click', function () {
			var orig = gscStatsBtn.textContent;
			var panel = document.getElementById('useoa-gsc-stats-panel');
			gscStatsBtn.disabled = true;
			gscStatsBtn.textContent = cfg.i18n.running;

			postAjax('ultimate_seo_assistant_gsc_fetch_stats')
				.then(function (resp) {
					if (!resp || !resp.success) {
						showToast((resp && resp.data && resp.data.message) || cfg.i18n.errorGeneric, 'error');
						return;
					}
					showToast(resp.data.message, 'success');
					if (panel && resp.data.stats) {
						var s = resp.data.stats;
						var rowsHtml = '';
						if (Array.isArray(s.queries) && s.queries.length > 0) {
							rowsHtml = '<div class="useoa-table-wrap useoa-mt-16"><table class="useoa-table"><thead><tr><th>Top Query</th><th>Clicks</th><th>Impressions</th><th>CTR</th><th>Position</th></tr></thead><tbody>' +
								s.queries.map(function (q) {
									return '<tr><td>' + escapeHtml(q.query) + '</td><td>' + escapeHtml(q.clicks) + '</td><td>' + escapeHtml(q.impressions) + '</td><td>' + escapeHtml(q.ctr) + '</td><td>' + escapeHtml(q.position) + '</td></tr>';
								}).join('') +
								'</tbody></table></div>';
						}
						panel.innerHTML =
							'<p class="useoa-muted useoa-mb-12">Period: ' + escapeHtml(s.period) + ' (updated ' + escapeHtml(s.fetched_at) + ')</p>' +
							'<div class="useoa-cwv-grid" style="grid-template-columns:repeat(4,minmax(0,1fr));">' +
								'<div class="useoa-cwv-tile useoa-cwv-tile--good"><span class="useoa-cwv-label">Total Clicks</span><strong class="useoa-cwv-val">' + escapeHtml(s.clicks) + '</strong></div>' +
								'<div class="useoa-cwv-tile useoa-cwv-tile--good"><span class="useoa-cwv-label">Impressions</span><strong class="useoa-cwv-val">' + escapeHtml(s.impressions) + '</strong></div>' +
								'<div class="useoa-cwv-tile"><span class="useoa-cwv-label">Average CTR</span><strong class="useoa-cwv-val">' + escapeHtml(s.ctr) + '</strong></div>' +
								'<div class="useoa-cwv-tile"><span class="useoa-cwv-label">Avg. Position</span><strong class="useoa-cwv-val">' + escapeHtml(s.position) + '</strong></div>' +
							'</div>' +
							rowsHtml;
					}
				})
				.catch(function () {
					showToast(cfg.i18n.errorGeneric, 'error');
				})
				.finally(function () {
					gscStatsBtn.disabled = false;
					gscStatsBtn.textContent = orig;
				});
		});
	}

	// 10. Search Appearance: Live Homepage Google Search Snippet Preview.
	var serpPreview = document.getElementById('useoa-home-serp-preview');
	if (serpPreview) {
		var serpTitleEl = document.getElementById('useoa-home-serp-title');
		var serpDescEl = document.getElementById('useoa-home-serp-desc');
		var homeTitleInput = document.getElementById('useoa_seo_home_title');
		var homeDescInput = document.getElementById('useoa_seo_home_description');
		var sepRadios = document.querySelectorAll('input[name="ultimate_seo_assistant_options[seo_separator]"]');
		var siteName = serpPreview.getAttribute('data-site-name') || '';
		var tagline = serpPreview.getAttribute('data-tagline') || '';
		var fallbackDesc = serpDescEl ? serpDescEl.textContent : '';

		var getSelectedSeparator = function () {
			var checked = document.querySelector('input[name="ultimate_seo_assistant_options[seo_separator]"]:checked');
			return checked ? checked.value : '-';
		};

		var renderTemplate = function (tpl) {
			var sep = getSelectedSeparator();
			return String(tpl || '')
				.replace(/\{site_title\}/g, siteName)
				.replace(/\{tagline\}/g, tagline)
				.replace(/\{separator\}/g, sep)
				.replace(/\s+/g, ' ')
				.trim();
		};

		var updateHomeSerpPreview = function () {
			if (serpTitleEl && homeTitleInput) {
				serpTitleEl.textContent = renderTemplate(homeTitleInput.value) || siteName;
			}
			if (serpDescEl && homeDescInput) {
				serpDescEl.textContent = renderTemplate(homeDescInput.value) || fallbackDesc;
			}
		};

		if (homeTitleInput) {
			homeTitleInput.addEventListener('input', updateHomeSerpPreview);
		}
		if (homeDescInput) {
			homeDescInput.addEventListener('input', updateHomeSerpPreview);
		}
		sepRadios.forEach(function (radio) {
			radio.addEventListener('change', updateHomeSerpPreview);
		});
	}
})();
