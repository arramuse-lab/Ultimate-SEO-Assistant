/**
 * Digitaluna Technical SEO Assistant Admin Vanilla JavaScript
 * Zero jQuery, zero React, zero REST API. Communicates via nonce-verified admin-ajax.php.
 */
(function () {
	'use strict';

	if (typeof window.digitalunaTechnicalSeoAssistantAdmin === 'undefined') {
		return;
	}

	var cfg = window.digitalunaTechnicalSeoAssistantAdmin;

	/**
	 * Display an accessible status toast in the top toast region.
	 *
	 * @param {string} message Text message.
	 * @param {string} type    'success' | 'error' | 'info'
	 */
	function showToast(message, type) {
		var region = document.getElementById('dtseo-toast-region');
		if (!region) {
			return;
		}
		var el = document.createElement('div');
		el.className = 'dtseo-toast dtseo-toast--' + (type || 'info');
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
	var webpRange = document.getElementById('dtseo_webp_quality');
	var webpOut = document.getElementById('dtseo_webp_quality_out');
	if (webpRange && webpOut) {
		webpRange.addEventListener('input', function () {
			webpOut.textContent = webpRange.value + '%';
		});
	}

	// 2. Clear generated minified/combined CSS assets button.
	var clearAssetsBtn = document.getElementById('dtseo-clear-assets-top');
	if (clearAssetsBtn) {
		clearAssetsBtn.addEventListener('click', function () {
			var originalHtml = clearAssetsBtn.innerHTML;
			clearAssetsBtn.disabled = true;
			clearAssetsBtn.textContent = cfg.i18n.clearing;

			postAjax('digitaluna_technical_seo_assistant_clear_assets')
				.then(function (resp) {
					if (resp && resp.success) {
						showToast(resp.data.message, 'success');
						clearAssetsBtn.innerHTML = originalHtml;
						var chip = document.getElementById('dtseo-assets-size-chip');
						if (chip && resp.data.stats) {
							chip.textContent = resp.data.stats.formatted;
						}
						var dashStat = document.getElementById('dtseo-dashboard-assets-stat');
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
	var runDbBtn = document.getElementById('dtseo-run-db-cleanup');
	if (runDbBtn) {
		runDbBtn.addEventListener('click', function () {
			var checks = document.querySelectorAll('.dtseo-db-task-checkbox:checked');
			var fd = new FormData();
			checks.forEach(function (box) {
				fd.append('tasks[]', box.getAttribute('data-task') || '');
			});

			var label = runDbBtn.textContent;
			runDbBtn.disabled = true;
			runDbBtn.textContent = cfg.i18n.cleaning;

			postAjax('digitaluna_technical_seo_assistant_run_db_cleanup', fd)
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
						var lastRun = document.getElementById('dtseo-db-last-run');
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
	var batchButtons = document.querySelectorAll('.dtseo-batch-trigger');
	batchButtons.forEach(function (btn) {
		btn.addEventListener('click', function () {
			var mode = btn.getAttribute('data-mode') || 'webp';
			var progressWrap = document.getElementById('dtseo-progress-' + mode);
			var fill = progressWrap ? progressWrap.querySelector('.dtseo-progress-fill') : null;
			var pctLabel = progressWrap ? progressWrap.querySelector('.dtseo-progress-label') : null;
			var origText = btn.textContent;

			btn.disabled = true;
			btn.textContent = cfg.i18n.processing;
			if (progressWrap) {
				progressWrap.hidden = false;
			}

			function step() {
				var fd = new FormData();
				fd.append('mode', mode);

				postAjax('digitaluna_technical_seo_assistant_batch_media', fd)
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

						var counterEl = document.getElementById(mode === 'webp' ? 'dtseo-webp-counter' : 'dtseo-compress-counter');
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
	var psiBtn = document.getElementById('dtseo-run-psi');
	if (psiBtn) {
		psiBtn.addEventListener('click', function () {
			var urlInput = document.getElementById('dtseo-psi-url');
			var stratInput = document.getElementById('dtseo-psi-strategy');
			var engineInput = document.getElementById('dtseo-psi-engine');
			var resultsEl = document.getElementById('dtseo-psi-results');
			var trendWrap = document.getElementById('dtseo-trend-chart-wrap');
			var origText = psiBtn.textContent;

			var fd = new FormData();
			fd.append('url', urlInput ? urlInput.value : '');
			fd.append('strategy', stratInput ? stratInput.value : 'mobile');
			fd.append('engine', engineInput ? engineInput.value : 'psi');

			psiBtn.disabled = true;
			psiBtn.textContent = cfg.i18n.running;
			showToast(cfg.i18n.testing, 'info');

			postAjax('digitaluna_technical_seo_assistant_run_speed_test', fd)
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
							'<div class="dtseo-trend-legend">' +
								'<span class="dtseo-legend-item"><i class="dtseo-dot dtseo-dot--blue"></i> Performance Score</span>' +
								'<span class="dtseo-legend-item"><i class="dtseo-dot dtseo-dot--emerald"></i> Structure Score</span>' +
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
			return '<div class="dtseo-cwv-tile dtseo-cwv-tile--' + escapeHtml(m.status) + '">' +
				'<span class="dtseo-cwv-label">' + escapeHtml(pair[1]) + '</span>' +
				'<strong class="dtseo-cwv-val">' + escapeHtml(m.display) + '</strong>' +
				'</div>';
		}).join('');

		var cruxHtml = '';
		if (r.crux && r.crux.metrics) {
			var cruxKeys = Object.keys(r.crux.metrics);
			if (cruxKeys.length > 0) {
				cruxHtml = '<div class="dtseo-subpanel"><div class="dtseo-subpanel-head"><h4>Real User Experience (CrUX Field Data)</h4>' +
					(r.crux.overall ? '<span class="dtseo-badge dtseo-badge--ok">' + escapeHtml(r.crux.overall) + '</span>' : '') +
					'</div><div class="dtseo-cwv-grid dtseo-cwv-grid--5">' +
					cruxKeys.map(function (k) {
						var cm = r.crux.metrics[k];
						return '<div class="dtseo-cwv-tile dtseo-cwv-tile--' + escapeHtml(cm.status) + '">' +
							'<span class="dtseo-cwv-label">' + escapeHtml(cm.label) + '</span>' +
							'<strong class="dtseo-cwv-val">' + escapeHtml(cm.display) + '</strong>' +
							'</div>';
					}).join('') +
					'</div></div>';
			}
		}

		var resHtml = '';
		if (r.resources && (r.resources.total_bytes || r.resources.total_requests)) {
			resHtml = '<div class="dtseo-subpanel"><h4>Page Weight & Request Waterfall Summary</h4>' +
				'<div class="dtseo-grid-3">' +
					'<div class="dtseo-cwv-tile"><span class="dtseo-cwv-label">Total Page Size</span><strong class="dtseo-cwv-val">' + escapeHtml(r.resources.total_formatted || '-') + '</strong></div>' +
					'<div class="dtseo-cwv-tile"><span class="dtseo-cwv-label">Total HTTP Requests</span><strong class="dtseo-cwv-val">' + escapeHtml(String(r.resources.total_requests || 0)) + '</strong></div>' +
					'<div class="dtseo-cwv-tile"><span class="dtseo-cwv-label">DOM Elements</span><strong class="dtseo-cwv-val">' + escapeHtml(String(r.resources.dom_nodes || 0)) + '</strong></div>' +
				'</div></div>';
		}

		var oppsHtml = '';
		if (Array.isArray(r.opportunities) && r.opportunities.length > 0) {
			oppsHtml = '<div class="dtseo-opps"><h4>Top Optimization Opportunities (Ranked by Impact)</h4><ul class="dtseo-opps-list">' +
				r.opportunities.map(function (o) {
					return '<li><span>' + escapeHtml(o.title) + '</span><span class="dtseo-muted">' + escapeHtml(o.display) + '</span></li>';
				}).join('') +
				'</ul></div>';
		}

		container.classList.remove('is-empty');
		container.innerHTML =
			'<div class="dtseo-psi-summary">' +
				'<div class="dtseo-grade-tile dtseo-grade-tile--' + gBand + '"><span>GRADE</span><strong>' + escapeHtml(grade) + '</strong></div>' +
				'<div class="dtseo-score-circle dtseo-score-circle--' + band + '"><strong>' + escapeHtml(score) + '</strong><span>PERF</span></div>' +
				'<div class="dtseo-score-circle dtseo-score-circle--' + sBand + '"><strong>' + escapeHtml(structScore) + '</strong><span>STRUCT</span></div>' +
				'<div class="dtseo-psi-meta">' +
					'<p class="dtseo-psi-url-display">' + escapeHtml(r.url) + '</p>' +
					'<p class="dtseo-muted">' + escapeHtml(String(r.engine || 'psi').toUpperCase() + ' | ' + String(r.strategy || 'mobile').toUpperCase() + ' | ' + (r.location || 'Lighthouse Lab') + ' | ' + (r.tested_at || '')) + '</p>' +
				'</div>' +
			'</div>' +
			'<div class="dtseo-cwv-grid">' + cwvHtml + '</div>' +
			cruxHtml +
			resHtml +
			oppsHtml;
	}

	// 6. Confirm before full settings reset.
	var resetForm = document.getElementById('dtseo-reset-form');
	if (resetForm) {
		resetForm.addEventListener('submit', function (e) {
			if (!window.confirm(cfg.i18n.confirmReset)) {
				e.preventDefault();
			}
		});
	}

	// 7. Copy-to-clipboard buttons (Redirect URI & Sitemap URL).
	document.querySelectorAll('.dtseo-copy-btn').forEach(function (btn) {
		btn.addEventListener('click', function () {
			var targetId = btn.getAttribute('data-copy-target');
			var input = targetId ? document.getElementById(targetId) : null;
			if (!input) {
				return;
			}
			var val = input.value || '';
			var fallbackCopy = function () {
				input.select();
				document.execCommand('copy');
				showToast('Copied to clipboard.', 'success');
			};
			if (navigator.clipboard && navigator.clipboard.writeText) {
				navigator.clipboard.writeText(val).then(function () {
					showToast('Copied to clipboard.', 'success');
				}).catch(fallbackCopy);
			} else {
				fallbackCopy();
			}
		});
	});

	// 8. Google Search Console: 1-Click Submit Sitemap via OAuth API.
	var gscSubmitBtn = document.getElementById('dtseo-gsc-submit-sitemap');
	if (gscSubmitBtn) {
		gscSubmitBtn.addEventListener('click', function () {
			var orig = gscSubmitBtn.textContent;
			gscSubmitBtn.disabled = true;
			gscSubmitBtn.textContent = cfg.i18n.running;

			postAjax('digitaluna_technical_seo_assistant_gsc_submit_sitemap')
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
	var gscStatsBtn = document.getElementById('dtseo-gsc-fetch-stats');
	if (gscStatsBtn) {
		gscStatsBtn.addEventListener('click', function () {
			var orig = gscStatsBtn.textContent;
			var panel = document.getElementById('dtseo-gsc-stats-panel');
			gscStatsBtn.disabled = true;
			gscStatsBtn.textContent = cfg.i18n.running;

			postAjax('digitaluna_technical_seo_assistant_gsc_fetch_stats')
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
							rowsHtml = '<div class="dtseo-table-wrap dtseo-mt-16"><table class="dtseo-table"><thead><tr><th>Top Query</th><th>Clicks</th><th>Impressions</th><th>CTR</th><th>Position</th></tr></thead><tbody>' +
								s.queries.map(function (q) {
									return '<tr><td>' + escapeHtml(q.query) + '</td><td>' + escapeHtml(q.clicks) + '</td><td>' + escapeHtml(q.impressions) + '</td><td>' + escapeHtml(q.ctr) + '</td><td>' + escapeHtml(q.position) + '</td></tr>';
								}).join('') +
								'</tbody></table></div>';
						}
						panel.innerHTML =
							'<p class="dtseo-muted dtseo-mb-12">Period: ' + escapeHtml(s.period) + ' (updated ' + escapeHtml(s.fetched_at) + ')</p>' +
							'<div class="dtseo-cwv-grid" style="grid-template-columns:repeat(4,minmax(0,1fr));">' +
								'<div class="dtseo-cwv-tile dtseo-cwv-tile--good"><span class="dtseo-cwv-label">Total Clicks</span><strong class="dtseo-cwv-val">' + escapeHtml(s.clicks) + '</strong></div>' +
								'<div class="dtseo-cwv-tile dtseo-cwv-tile--good"><span class="dtseo-cwv-label">Impressions</span><strong class="dtseo-cwv-val">' + escapeHtml(s.impressions) + '</strong></div>' +
								'<div class="dtseo-cwv-tile"><span class="dtseo-cwv-label">Average CTR</span><strong class="dtseo-cwv-val">' + escapeHtml(s.ctr) + '</strong></div>' +
								'<div class="dtseo-cwv-tile"><span class="dtseo-cwv-label">Avg. Position</span><strong class="dtseo-cwv-val">' + escapeHtml(s.position) + '</strong></div>' +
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
	var serpPreview = document.getElementById('dtseo-home-serp-preview');
	if (serpPreview) {
		var serpTitleEl = document.getElementById('dtseo-home-serp-title');
		var serpDescEl = document.getElementById('dtseo-home-serp-desc');
		var homeTitleInput = document.getElementById('dtseo_seo_home_title');
		var homeDescInput = document.getElementById('dtseo_seo_home_description');
		var sepRadios = document.querySelectorAll('input[name="digitaluna_technical_seo_assistant_options[seo_separator]"]');
		var siteName = serpPreview.getAttribute('data-site-name') || '';
		var tagline = serpPreview.getAttribute('data-tagline') || '';
		var fallbackDesc = serpDescEl ? serpDescEl.textContent : '';

		var getSelectedSeparator = function () {
			var checked = document.querySelector('input[name="digitaluna_technical_seo_assistant_options[seo_separator]"]:checked');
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

	// 11. Dashboard: Instant "Auto Setting Max SEO" & "Article / Page Editor SEO Indicator" toggles.
	var maxSeoToggle = document.getElementById('dtseo-toggle-auto-max-seo');
	if (maxSeoToggle) {
		maxSeoToggle.addEventListener('change', function () {
			var nextState = !!maxSeoToggle.checked;
			var card = document.getElementById('dtseo-hero-toggle-max-seo-card');
			var badge = document.getElementById('dtseo-max-seo-badge');
			var fd = new FormData();
			fd.append('enabled', nextState ? '1' : '0');

			maxSeoToggle.disabled = true;
			showToast(nextState ? (cfg.i18n.applyingMaxSeo || 'Applying Auto Setting Max SEO...') : (cfg.i18n.restoringSettings || 'Restoring previous SEO settings...'), 'info');

			postAjax('digitaluna_technical_seo_assistant_toggle_auto_max_seo', fd)
				.then(function (resp) {
					if (resp && resp.success && resp.data) {
						var d = resp.data;
						var isOn = !!d.enabled;
						maxSeoToggle.checked = isOn;
						if (card) {
							card.classList.toggle('is-active', isOn);
						}
						if (badge) {
							badge.textContent = isOn ? (cfg.i18n.maxSeoOn || 'Max SEO Active') : (cfg.i18n.maxSeoOff || 'Off');
							badge.className = 'dtseo-badge ' + (isOn ? 'dtseo-badge--ok' : 'dtseo-badge--neutral');
						}
						var heroTextEl = document.getElementById('dtseo-hero-readiness-text');
						if (heroTextEl && d.heroText) {
							heroTextEl.textContent = d.heroText;
						}
						var headerStatEl = document.getElementById('dtseo-header-stat-value');
						if (headerStatEl && typeof d.totalActive !== 'undefined' && typeof d.totalAll !== 'undefined') {
							headerStatEl.textContent = d.totalActive + '/' + d.totalAll;
						}
						var gaugeFill = document.getElementById('dtseo-gauge-fill');
						if (gaugeFill && typeof d.dashOffset !== 'undefined') {
							gaugeFill.setAttribute('stroke-dashoffset', String(d.dashOffset));
						}
						var gaugePct = document.getElementById('dtseo-gauge-pct');
						if (gaugePct && typeof d.pct !== 'undefined') {
							gaugePct.textContent = d.pct + '%';
						}
						var gaugeWrap = document.getElementById('dtseo-gauge-wrap');
						if (gaugeWrap && typeof d.pct !== 'undefined') {
							gaugeWrap.setAttribute('aria-label', d.pct + '%');
						}
						if (d.summary) {
							Object.keys(d.summary).forEach(function (k) {
								var pill = document.querySelector('[data-dtseo-summary-pill="' + k + '"]');
								if (pill && d.summary[k]) {
									pill.textContent = d.summary[k].active + '/' + d.summary[k].total;
								}
							});
						}
						showToast(d.message || cfg.i18n.done, 'success');
					} else {
						maxSeoToggle.checked = !nextState;
						showToast((resp && resp.data && resp.data.message) || cfg.i18n.errorGeneric, 'error');
					}
				})
				.catch(function () {
					maxSeoToggle.checked = !nextState;
					showToast(cfg.i18n.errorGeneric, 'error');
				})
				.finally(function () {
					maxSeoToggle.disabled = false;
				});
		});
	}

	var editorIndToggle = document.getElementById('dtseo-toggle-editor-indicator');
	if (editorIndToggle) {
		editorIndToggle.addEventListener('change', function () {
			var nextState = !!editorIndToggle.checked;
			var card = document.getElementById('dtseo-hero-toggle-editor-card');
			var badge = document.getElementById('dtseo-editor-ind-badge');
			var fd = new FormData();
			fd.append('enabled', nextState ? '1' : '0');

			editorIndToggle.disabled = true;
			showToast(cfg.i18n.savingToggle || 'Saving setting...', 'info');

			postAjax('digitaluna_technical_seo_assistant_toggle_editor_indicator', fd)
				.then(function (resp) {
					if (resp && resp.success && resp.data) {
						var isOn = !!resp.data.enabled;
						editorIndToggle.checked = isOn;
						if (card) {
							card.classList.toggle('is-active', isOn);
						}
						if (badge) {
							badge.textContent = isOn ? (cfg.i18n.indicatorOn || 'On') : (cfg.i18n.indicatorOff || 'Off (Default)');
							badge.className = 'dtseo-badge ' + (isOn ? 'dtseo-badge--ok' : 'dtseo-badge--neutral');
						}
						showToast(resp.data.message || cfg.i18n.done, 'success');
					} else {
						editorIndToggle.checked = !nextState;
						showToast((resp && resp.data && resp.data.message) || cfg.i18n.errorGeneric, 'error');
					}
				})
				.catch(function () {
					editorIndToggle.checked = !nextState;
					showToast(cfg.i18n.errorGeneric, 'error');
				})
				.finally(function () {
					editorIndToggle.disabled = false;
				});
		});
	}
})();
