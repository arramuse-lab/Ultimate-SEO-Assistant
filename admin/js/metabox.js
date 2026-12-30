/**
 * Digitaluna Technical SEO Assistant - Post & Page Editor Live SEO, Readability & Schema Indicators.
 *
 * Supports both WordPress Block Editor (Gutenberg) and Classic Editor (TinyMCE / Text)
 * using zero external build tools and zero custom REST API routes.
 */
(function () {
	'use strict';

	var cfg = window.digitalunaTechnicalSeoAssistantMetabox || {};

	/* -------------------------------------------------------------------------
	 * Dictionaries & Constants (English + Indonesian editorial support)
	 * ---------------------------------------------------------------------- */

	var STOPWORDS = new Set([
		// English function words
		'a', 'an', 'the', 'and', 'or', 'but', 'in', 'on', 'at', 'to', 'for', 'of', 'with',
		'by', 'from', 'as', 'is', 'are', 'was', 'were', 'be', 'been', 'being', 'that', 'this',
		'these', 'those', 'it', 'its', 'if', 'then', 'than', 'so', 'not', 'no', 'nor', 'up',
		'out', 'about', 'into', 'over', 'after', 'under', 'between', 'through', 'during',
		'before', 'above', 'below', 'how', 'what', 'when', 'where', 'why', 'who', 'which',
		'can', 'will', 'just', 'should', 'now', 'your', 'our', 'their', 'my', 'we', 'you',
		// Indonesian function words
		'dan', 'atau', 'di', 'ke', 'dari', 'yang', 'untuk', 'dengan', 'pada', 'ini', 'itu',
		'adalah', 'ialah', 'sebagai', 'dalam', 'oleh', 'agar', 'supaya', 'karena', 'sebab',
		'jika', 'bila', 'kalau', 'maka', 'tapi', 'tetapi', 'namun', 'serta', 'bagi', 'pun',
		'para', 'sang', 'si', 'juga', 'sudah', 'telah', 'akan', 'sedang', 'bisa', 'dapat',
		'apa', 'bagaimana', 'kapan', 'dimana', 'mengapa', 'siapa', 'tidak', 'bukan', 'ya'
	]);

	var ID_MARKERS = new Set([
		'yang', 'dan', 'dengan', 'untuk', 'dari', 'pada', 'tidak', 'adalah', 'dalam', 'ini',
		'itu', 'atau', 'juga', 'sebagai', 'akan', 'dapat', 'karena', 'namun', 'sehingga', 'oleh'
	]);

	var EN_MARKERS = new Set([
		'the', 'and', 'with', 'for', 'from', 'that', 'this', 'are', 'was', 'were',
		'have', 'has', 'not', 'but', 'your', 'their', 'about', 'which', 'when', 'however'
	]);

	var VAGUE_TITLES = new Set([
		'home', 'homepage', 'profile', 'untitled', 'auto draft', 'blog', 'page', 'post',
		'welcome', 'index', 'main', 'test', 'beranda', 'profil', 'halaman', 'artikel'
	]);

	var GENERIC_ANCHORS = new Set([
		'click here', 'here', 'read more', 'more', 'link', 'this', 'this link', 'website',
		'learn more', 'visit', 'source', 'klik di sini', 'di sini', 'selengkapnya',
		'baca selengkapnya', 'lihat di sini', 'tautan ini'
	]);

	var TRANSITION_PHRASES_EN = [
		'however', 'therefore', 'moreover', 'furthermore', 'consequently', 'meanwhile',
		'instead', 'otherwise', 'nevertheless', 'nonetheless', 'additionally', 'similarly',
		'likewise', 'specifically', 'particularly', 'finally', 'first', 'second', 'third',
		'next', 'then', 'because', 'although', 'though', 'while', 'whereas', 'since',
		'unless', 'until', 'despite', 'besides', 'overall', 'ultimately', 'indeed',
		'for example', 'for instance', 'in addition', 'as a result', 'on the other hand',
		'in contrast', 'in short', 'in summary', 'in conclusion', 'in particular',
		'even though', 'so that', 'as well as', 'due to', 'such as', 'that is'
	];

	var TRANSITION_PHRASES_ID = [
		'namun', 'tetapi', 'akan tetapi', 'sehingga', 'karena itu', 'oleh karena itu',
		'selain itu', 'di samping itu', 'misalnya', 'contohnya', 'sementara itu',
		'sebaliknya', 'akibatnya', 'dampaknya', 'pertama', 'kedua', 'ketiga', 'akhirnya',
		'selanjutnya', 'kemudian', 'meskipun', 'walaupun', 'kendati', 'sebab', 'karena',
		'dengan demikian', 'padahal', 'bahkan', 'singkatnya', 'intinya', 'khususnya',
		'terutama', 'artinya', 'yakni', 'yaitu', 'lebih lanjut', 'sebagai hasilnya'
	];

	var AI_CLICHE_TRANSITIONS = [
		'moreover', 'furthermore', 'additionally', 'consequently', 'nevertheless',
		'nonetheless', 'in conclusion', 'it is worth noting', 'delve into',
		'oleh karena itu', 'selain itu', 'lebih lanjut', 'dengan demikian'
	];

	var EN_IRREGULAR_PARTICIPLES =
		'written|built|made|done|seen|shown|known|taken|given|found|told|held|brought|kept|' +
		'left|set|run|sent|paid|met|read|led|sold|felt|put|cut|let|heard|begun|broken|chosen|' +
		'drawn|driven|eaten|fallen|forgotten|gotten|grown|hidden|risen|spoken|stolen|thrown|worn|' +
		'born|caught|dealt|fed|fought|hung|laid|lost|meant|proved|shut|spent|stood|struck|taught|understood|won';

	var EN_PASSIVE_RE = new RegExp(
		'\\b(?:am|is|are|was|were|be|been|being)\\s+(?:not\\s+)?(?:[a-z]+ly\\s+)?(?:[a-z]{3,}ed|' + EN_IRREGULAR_PARTICIPLES + ')\\b',
		'i'
	);

	var ID_NON_PASSIVE_DI = new Set([
		'dia', 'diri', 'dinas', 'dinding', 'diskusi', 'digital', 'dunia', 'dimensi',
		'distribusi', 'direktur', 'diagnosa', 'diagnosis', 'diagram', 'dialog', 'disiplin',
		'distrik', 'disini', 'disana', 'disitu', 'dimana', 'diantara', 'diatas', 'dibawah',
		'didalam', 'diluar', 'didepan', 'dibelakang', 'disamping', 'dinamis', 'dinamika',
		'divisi', 'diskon', 'display', 'direct', 'different', 'discover', 'discuss'
	]);

	var OUTLINES = {
		guide: {
			title: 'Guide Article Outline (WebPage + Article)',
			text: [
				'# [Primary Question Title]',
				'',
				'Opening paragraph: Answer the main question directly in 1–2 plain-language sentences (include the focus keyphrase naturally in one sentence).',
				'',
				'## How does [topic] work?',
				'### [Core Concept 1]',
				'### [Core Concept 2]',
				'',
				'## What is the difference between [topic] and [alternative]?',
				'',
				'## Practical example',
				'',
				'## What to check before [making a decision]?',
				'- Link to official terms / primary documentation and relevant internal guides.'
			].join('\n')
		},
		blog: {
			title: 'Blog Post / Opinion Outline (WebPage + BlogPosting)',
			text: [
				'# [Number] Questions / Tips Before [Action]',
				'',
				'Opening paragraph: Introduce a concrete reader scenario and include the focus keyphrase naturally.',
				'',
				'## 1. [First Focused Point]',
				'Short concrete example or experience.',
				'',
				'## 2. [Second Focused Point]',
				'## 3. [Third Focused Point]',
				'## 4. [Fourth Focused Point]',
				'## 5. [Fifth Focused Point]',
				'',
				'## Key Takeaways',
				'- Concise actionable checklist + internal link to your foundational guide.'
			].join('\n')
		},
		service: {
			title: 'Service / Product / Info Page Outline (WebPage / AboutPage / ContactPage)',
			text: [
				'# [Product / Service & Organization Name]',
				'',
				'Opening paragraph: Explain what it does, who qualifies, and provide the primary action link or button.',
				'',
				'## Eligibility and requirements',
				'',
				'## Terms, fees, and effective date',
				'- Link directly to official documentation or policy terms.',
				'',
				'## How to apply or get started',
				'',
				'## Contact and locations',
				'(Contact page exception: If address, operating hours, phone, and map satisfy user intent, never pad with filler paragraphs.)'
			].join('\n')
		},
		news: {
			title: 'News Article Outline (WebPage + NewsArticle)',
			text: [
				'# [Factual Headline Stating Core Event]',
				'',
				'By [Author Name] | Published [Date & Time + Timezone] | Updated [If applicable]',
				'',
				'Lead (5W+1H): Lead with the most important confirmed facts and official source attribution.',
				'',
				'## What are the key outcomes or impacts?',
				'',
				'## How can readers verify or follow up?',
				'',
				'Closing: Primary source links, photo captions & credits, and transparent correction note if updated.',
				'(Short breaking news may stay tight without forcing subheadings.)'
			].join('\n')
		}
	};

	/* -------------------------------------------------------------------------
	 * State & Pub/Sub for Metabox + Gutenberg Sidebar + Classic Publish Box
	 * ---------------------------------------------------------------------- */

	var state = {
		filter: 'all',
		device: 'desktop',
		expanded: false,
		allGroupsExpanded: false,
		groupOpenState: {},
		duplicates: Array.isArray(cfg.initialDuplicates) ? cfg.initialDuplicates : [],
		duplicateQueryKey: '',
		duplicateLoading: false,
		manualChecklist: {},
		lastFingerprint: '',
		lastReport: null,
		listeners: []
	};

	function setExpanded(nextExpanded, persist) {
		state.expanded = Boolean(nextExpanded);
		var root = document.getElementById('dtseo-metabox-root');
		var btn = document.getElementById('dtseo-expand-toggle');
		var lbl = document.getElementById('dtseo-expand-label');
		if (root) {
			root.setAttribute('data-expanded', state.expanded ? 'true' : 'false');
		}
		if (btn) {
			btn.setAttribute('aria-expanded', state.expanded ? 'true' : 'false');
		}
		if (lbl) {
			lbl.textContent = state.expanded ? 'Collapse' : 'Expand';
		}
		if (persist) {
			try {
				window.localStorage.setItem('dtseo_mb_expanded', state.expanded ? '1' : '0');
			} catch (e) {
				// Ignore storage errors in private browsing.
			}
		}
	}

	function notifyListeners(report) {
		state.lastReport = report;
		for (var i = 0; i < state.listeners.length; i++) {
			try {
				state.listeners[i](report);
			} catch (e) {
				// Keep UI isolated if a subscriber fails.
			}
		}
	}

	/* -------------------------------------------------------------------------
	 * Text, Pixel Width & Linguistic Helpers
	 * ---------------------------------------------------------------------- */

	var measureCtx = null;

	function measureTitlePixels(text) {
		var str = String(text || '').trim();
		if (!str) {
			return 0;
		}
		try {
			if (!measureCtx) {
				var canvas = document.createElement('canvas');
				measureCtx = canvas.getContext('2d');
			}
			if (measureCtx) {
				measureCtx.font = '20px Arial, sans-serif';
				return Math.round(measureCtx.measureText(str).width);
			}
		} catch (e) {
			// Fallback below.
		}
		var px = 0;
		for (var i = 0; i < str.length; i++) {
			var ch = str.charAt(i);
			if ('ilIjtfr1.,!|:; '.indexOf(ch) !== -1) {
				px += 5.5;
			} else if ('WMm@GOQ'.indexOf(ch) !== -1) {
				px += 15;
			} else {
				px += 10.4;
			}
		}
		return Math.round(px);
	}

	function normalizeSpace(text) {
		return String(text || '').replace(/\s+/g, ' ').trim();
	}

	function normalizeLower(text) {
		return normalizeSpace(text).toLowerCase();
	}

	function tokenizeWords(text) {
		var matches = String(text || '').toLowerCase().match(/[a-z0-9\u00c0-\u024f\u1e00-\u1eff]+/g);
		return matches || [];
	}

	function getMeaningfulWords(text) {
		var words = tokenizeWords(text);
		return words.filter(function (w) {
			return w.length > 1 && !STOPWORDS.has(w);
		});
	}

	function detectLanguage(words) {
		var idScore = 0;
		var enScore = 0;
		for (var i = 0; i < words.length; i++) {
			var w = words[i];
			if (ID_MARKERS.has(w)) {
				idScore++;
			}
			if (EN_MARKERS.has(w)) {
				enScore++;
			}
		}
		return idScore > enScore ? 'id' : 'en';
	}

	function stemWord(word) {
		var w = String(word || '').toLowerCase();
		if (w.length <= 4) {
			return w;
		}
		if (w.endsWith('ies') && w.length > 5) {
			return w.slice(0, -3) + 'y';
		}
		if (w.endsWith('ing') && w.length > 6) {
			return w.slice(0, -3);
		}
		if (w.endsWith('ed') && w.length > 5) {
			return w.slice(0, -2);
		}
		if (w.endsWith('es') && w.length > 5) {
			return w.slice(0, -2);
		}
		if (w.endsWith('s') && !w.endsWith('ss') && w.length > 4) {
			return w.slice(0, -1);
		}
		return w;
	}

	function escapeRegex(str) {
		return String(str).replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
	}

	function countExactPhrase(text, phrase) {
		var p = normalizeLower(phrase);
		var t = normalizeLower(text);
		if (!p || !t) {
			return 0;
		}
		var re = new RegExp('(^|[^a-z0-9\\u00c0-\\u024f\\u1e00-\\u1eff])' + escapeRegex(p) + '(?=$|[^a-z0-9\\u00c0-\\u024f\\u1e00-\\u1eff])', 'g');
		var m = t.match(re);
		return m ? m.length : 0;
	}

	function sentenceContainsKeyphrase(sentence, rawPhrase, meaningfulWords) {
		if (!rawPhrase) {
			return { exact: false, morph: false };
		}
		if (countExactPhrase(sentence, rawPhrase) > 0) {
			return { exact: true, morph: false };
		}
		var targetWords = meaningfulWords.length ? meaningfulWords : tokenizeWords(rawPhrase);
		if (!targetWords.length) {
			return { exact: false, morph: false };
		}
		var sentTokens = tokenizeWords(sentence);
		var sentSet = new Set(sentTokens);
		var sentStems = new Set(sentTokens.map(stemWord));
		var allExact = true;
		var allStem = true;
		for (var i = 0; i < targetWords.length; i++) {
			var tw = targetWords[i];
			if (!sentSet.has(tw)) {
				allExact = false;
			}
			if (!sentSet.has(tw) && !sentStems.has(stemWord(tw))) {
				allStem = false;
			}
		}
		return { exact: allExact, morph: !allExact && allStem };
	}

	function splitSentences(text) {
		var clean = normalizeSpace(text);
		if (!clean) {
			return [];
		}
		// Protect common abbreviations and decimal numbers from false splits.
		var protectedText = clean
			.replace(/\b(Mr|Mrs|Ms|Dr|Prof|Jr|Sr|St|vs|etc|e\.g|i\.e|No|Rp|Jl)\./gi, '$1__DOT__')
			.replace(/(\d)\.(\d)/g, '$1__DOT__$2');

		var raw = protectedText.split(/(?<=[.!?])\s+|\n+/);
		var out = [];
		for (var i = 0; i < raw.length; i++) {
			var s = raw[i].replace(/__DOT__/g, '.').trim();
			if (tokenizeWords(s).length > 0) {
				out.push(s);
			}
		}
		return out;
	}

	function stripShortcodesAndBlocks(html) {
		return String(html || '')
			.replace(/<!--[\s\S]*?-->/g, ' ')
			.replace(/\[\/?[a-zA-Z0-9_-]+(?:\s+[^\]]*)?\]/g, ' ');
	}

	function parseHtmlContent(rawHtml) {
		var cleaned = stripShortcodesAndBlocks(rawHtml);
		var parser = new DOMParser();
		var doc = parser.parseFromString('<div>' + cleaned + '</div>', 'text/html');
		var root = doc.body.firstElementChild || doc.body;

		// Remove non-prose tags from copy analysis.
		var ignored = root.querySelectorAll('script, style, noscript, iframe, svg');
		for (var i = 0; i < ignored.length; i++) {
			ignored[i].remove();
		}

		// Detect inline CSS background-image usage.
		var bgImageNodes = 0;
		var styledNodes = root.querySelectorAll('[style]');
		for (var sIdx = 0; sIdx < styledNodes.length; sIdx++) {
			var styleAttr = (styledNodes[sIdx].getAttribute('style') || '').toLowerCase();
			if (styleAttr.indexOf('background-image') !== -1 && styleAttr.indexOf('url(') !== -1) {
				bgImageNodes++;
			}
		}

		// Headings
		var h1s = [];
		var subheadings = [];
		var headingEls = root.querySelectorAll('h1, h2, h3, h4, h5, h6');
		for (var h = 0; h < headingEls.length; h++) {
			var tag = headingEls[h].tagName.toLowerCase();
			var hText = normalizeSpace(headingEls[h].textContent || '');
			if (!hText) {
				continue;
			}
			if (tag === 'h1') {
				h1s.push(hText);
			} else if (tag === 'h2' || tag === 'h3') {
				subheadings.push({ tag: tag, text: hText });
			}
		}

		// Paragraphs
		var paragraphs = [];
		var pEls = root.querySelectorAll('p');
		for (var p = 0; p < pEls.length; p++) {
			var pText = normalizeSpace(pEls[p].textContent || '');
			if (pText) {
				paragraphs.push(pText);
			}
		}
		if (!paragraphs.length) {
			var fallbackText = normalizeSpace(root.textContent || '');
			if (fallbackText) {
				var chunks = cleaned.replace(/<[^>]+>/g, '\n').split(/\n\s*\n/);
				for (var c = 0; c < chunks.length; c++) {
					var chunk = normalizeSpace(chunks[c]);
					if (chunk) {
						paragraphs.push(chunk);
					}
				}
			}
		}

		// Sections separated by headings for Subheading Distribution check.
		var sections = [];
		var currentWords = 0;
		var walker = doc.createTreeWalker(root, NodeFilter.SHOW_ELEMENT | NodeFilter.SHOW_TEXT, null);
		var node = walker.nextNode();
		while (node) {
			if (node.nodeType === 1) {
				var tn = node.tagName.toLowerCase();
				if (/^h[1-6]$/.test(tn)) {
					if (currentWords > 0) {
						sections.push(currentWords);
					}
					currentWords = 0;
				}
			} else if (node.nodeType === 3) {
				var parentTag = node.parentElement ? node.parentElement.tagName.toLowerCase() : '';
				if (!/^h[1-6]$/.test(parentTag)) {
					currentWords += tokenizeWords(node.nodeValue || '').length;
				}
			}
			node = walker.nextNode();
		}
		if (currentWords > 0) {
			sections.push(currentWords);
		}

		// Links
		var links = [];
		var aEls = root.querySelectorAll('a[href]');
		for (var a = 0; a < aEls.length; a++) {
			var href = (aEls[a].getAttribute('href') || '').trim();
			if (!href || href.charAt(0) === '#' || /^(javascript|mailto|tel):/i.test(href)) {
				continue;
			}
			var rel = (aEls[a].getAttribute('rel') || '').toLowerCase();
			var anchor = normalizeSpace(aEls[a].textContent || '');
			var isInternal = false;
			if (href.charAt(0) === '/' && href.charAt(1) !== '/') {
				isInternal = true;
			} else {
				try {
					var parsedUrl = new URL(href, cfg.homeUrl || window.location.origin);
					isInternal = parsedUrl.hostname.toLowerCase() === String(cfg.siteHost || window.location.hostname).toLowerCase();
				} catch (e) {
					isInternal = false;
				}
			}
			links.push({
				href: href,
				anchor: anchor,
				isInternal: isInternal,
				nofollow: /\bnofollow\b/.test(rel)
			});
		}

		// Images
		var images = [];
		var imgEls = root.querySelectorAll('img');
		for (var im = 0; im < imgEls.length; im++) {
			var src = (imgEls[im].getAttribute('src') || '').trim();
			var hasAlt = imgEls[im].hasAttribute('alt');
			var alt = hasAlt ? (imgEls[im].getAttribute('alt') || '') : null;
			var filename = '';
			try {
				var u = new URL(src, cfg.homeUrl || window.location.origin);
				filename = u.pathname.split('/').pop() || '';
			} catch (e) {
				filename = src.split('/').pop() || '';
			}
			images.push({
				src: src,
				hasAlt: hasAlt,
				alt: alt,
				filename: filename
			});
		}

		// Full plain text (excluding pre/code blocks for readability)
		var cloneForProse = root.cloneNode(true);
		var codeNodes = cloneForProse.querySelectorAll('pre, code');
		for (var cn = 0; cn < codeNodes.length; cn++) {
			codeNodes[cn].remove();
		}
		var plainText = normalizeSpace(cloneForProse.textContent || '');
		var words = tokenizeWords(plainText);

		return {
			plainText: plainText,
			words: words,
			wordCount: words.length,
			h1s: h1s,
			subheadings: subheadings,
			paragraphs: paragraphs,
			sections: sections,
			links: links,
			images: images,
			bgImageNodes: bgImageNodes
		};
	}

	function resolveTemplateVars(template, postTitle, excerpt) {
		var sep = String(cfg.separator || '-');
		var map = {
			'{site_title}': String(cfg.siteName || ''),
			'{tagline}': String(cfg.tagline || ''),
			'{separator}': sep,
			'{title}': String(postTitle || ''),
			'{excerpt}': String(excerpt || ''),
			'{category}': String(cfg.primaryCategory || ''),
			'{author}': String(cfg.authorName || ''),
			'{year}': String(cfg.year || new Date().getFullYear()),
			'{archive_title}': '',
			'{archive_description}': ''
		};
		var out = String(template || '');
		Object.keys(map).forEach(function (key) {
			out = out.split(key).join(map[key]);
		});
		out = normalizeSpace(out);
		var escSep = escapeRegex(sep);
		out = out.replace(new RegExp('^(?:' + escSep + '\\s*)+|(?:\\s*' + escSep + ')+$', 'g'), '');
		return out.trim();
	}

	function trimToChars(text, max) {
		var clean = normalizeSpace(text);
		if (clean.length <= max) {
			return clean;
		}
		var cut = clean.slice(0, max);
		var pos = cut.lastIndexOf(' ');
		if (pos > Math.floor(max * 0.6)) {
			cut = cut.slice(0, pos);
		}
		return cut.replace(/[.,;:!?\s]+$/, '') + '…';
	}

	/* -------------------------------------------------------------------------
	 * Reading Live Editor Fields (Block Editor + Classic Editor + Metabox)
	 * ---------------------------------------------------------------------- */

	function getGutenbergEditor() {
		if (window.wp && window.wp.data && typeof window.wp.data.select === 'function') {
			var ed = window.wp.data.select('core/editor');
			if (ed && typeof ed.getEditedPostContent === 'function') {
				return ed;
			}
		}
		return null;
	}

	function getLiveEditorData() {
		var gb = getGutenbergEditor();
		var postTitle = '';
		var contentHtml = '';
		var slug = String(cfg.initialSlug || '');
		var excerpt = '';
		var featured = Object.assign({ id: 0, url: '', alt: '', width: 0, height: 0, filename: '' }, cfg.featuredImage || {});

		if (gb) {
			postTitle = String(gb.getEditedPostAttribute('title') || '');
			contentHtml = String(gb.getEditedPostContent() || '');
			var gbSlug = typeof gb.getEditedPostSlug === 'function'
				? gb.getEditedPostSlug()
				: gb.getEditedPostAttribute('slug');
			if (gbSlug) {
				slug = String(gbSlug);
			}
			excerpt = String(gb.getEditedPostAttribute('excerpt') || '');
			var mediaId = parseInt(gb.getEditedPostAttribute('featured_media') || 0, 10);
			if (mediaId !== featured.id) {
				featured = { id: mediaId, url: '', alt: '', width: 0, height: 0, filename: '' };
				if (mediaId > 0 && window.wp.data.select('core') && typeof window.wp.data.select('core').getMedia === 'function') {
					var mediaObj = window.wp.data.select('core').getMedia(mediaId);
					if (mediaObj) {
						var mUrl = mediaObj.source_url || '';
						var mPath = '';
						try {
							mPath = new URL(mUrl).pathname.split('/').pop() || '';
						} catch (e) {
							mPath = mUrl.split('/').pop() || '';
						}
						featured = {
							id: mediaId,
							url: mUrl,
							alt: mediaObj.alt_text || '',
							width: mediaObj.media_details ? parseInt(mediaObj.media_details.width || 0, 10) : 0,
							height: mediaObj.media_details ? parseInt(mediaObj.media_details.height || 0, 10) : 0,
							filename: mPath
						};
					}
				}
			}
		} else {
			var titleEl = document.getElementById('title');
			postTitle = titleEl ? titleEl.value : '';

			if (window.tinymce && typeof window.tinymce.get === 'function') {
				var mce = window.tinymce.get('content');
				if (mce && !mce.isHidden()) {
					contentHtml = mce.getContent() || '';
				}
			}
			if (!contentHtml) {
				var contentEl = document.getElementById('content');
				contentHtml = contentEl ? contentEl.value : '';
			}

			var slugFull = document.getElementById('editable-post-name-full');
			var slugShort = document.getElementById('editable-post-name');
			var postNameInput = document.getElementById('post_name');
			if (postNameInput && postNameInput.value) {
				slug = postNameInput.value;
			} else if (slugFull && slugFull.textContent) {
				slug = slugFull.textContent.trim();
			} else if (slugShort && slugShort.textContent) {
				slug = slugShort.textContent.trim();
			}

			var excerptEl = document.getElementById('excerpt');
			excerpt = excerptEl ? excerptEl.value : '';

			var thumbInput = document.getElementById('_thumbnail_id');
			if (thumbInput) {
				var tid = parseInt(thumbInput.value || '-1', 10);
				if (tid <= 0) {
					featured = { id: 0, url: '', alt: '', width: 0, height: 0, filename: '' };
				} else if (tid !== featured.id) {
					var thumbImg = document.querySelector('#postimagediv img');
					featured = {
						id: tid,
						url: thumbImg ? (thumbImg.getAttribute('src') || '') : '',
						alt: thumbImg ? (thumbImg.getAttribute('alt') || '') : '',
						width: thumbImg ? (thumbImg.naturalWidth || 0) : 0,
						height: thumbImg ? (thumbImg.naturalHeight || 0) : 0,
						filename: thumbImg ? ((thumbImg.getAttribute('src') || '').split('/').pop() || '') : ''
					};
				}
			}
		}

		// Read metabox fields
		var seoTitleEl = document.getElementById('digitaluna_technical_seo_assistant_seo_title');
		var seoDescEl = document.getElementById('digitaluna_technical_seo_assistant_seo_desc');
		var focusKwEl = document.getElementById('digitaluna_technical_seo_assistant_focus_keyphrase');
		var formatEl = document.getElementById('digitaluna_technical_seo_assistant_content_format');
		var pageSchemaEl = document.getElementById('digitaluna_technical_seo_assistant_schema_page_type');
		var articleSchemaEl = document.getElementById('digitaluna_technical_seo_assistant_schema_article_type');
		var cornerstoneEl = document.getElementById('digitaluna_technical_seo_assistant_cornerstone');
		var previewDateEl = document.getElementById('digitaluna_technical_seo_assistant_preview_date');
		var canonicalEl = document.getElementById('digitaluna_technical_seo_assistant_seo_canonical');
		var noindexEl = document.getElementById('digitaluna_technical_seo_assistant_seo_noindex');

		return {
			postTitle: normalizeSpace(postTitle),
			contentHtml: contentHtml,
			slug: normalizeSpace(slug),
			excerpt: normalizeSpace(excerpt),
			featuredImage: featured,
			seoTitleRaw: seoTitleEl ? seoTitleEl.value : '',
			seoDescRaw: seoDescEl ? seoDescEl.value : '',
			focusKeyphrase: focusKwEl ? normalizeSpace(focusKwEl.value) : '',
			contentFormat: formatEl ? formatEl.value : 'guide',
			schemaPageType: pageSchemaEl ? pageSchemaEl.value : 'auto',
			schemaArticleType: articleSchemaEl ? articleSchemaEl.value : 'auto',
			cornerstone: Boolean(cornerstoneEl && cornerstoneEl.checked),
			previewDate: Boolean(previewDateEl && previewDateEl.checked),
			canonical: canonicalEl ? canonicalEl.value.trim() : '',
			noindex: Boolean(noindexEl && noindexEl.checked)
		};
	}

	function resolveEffectiveSchema(input) {
		var pageType = (input.schemaPageType && input.schemaPageType !== 'auto') ? input.schemaPageType : 'WebPage';
		var articleType = '';
		if (input.schemaArticleType === 'none') {
			articleType = '';
		} else if (input.schemaArticleType && input.schemaArticleType !== 'auto') {
			articleType = input.schemaArticleType;
		} else if (input.contentFormat === 'news') {
			articleType = 'NewsArticle';
		} else if (input.contentFormat === 'blog') {
			articleType = 'BlogPosting';
		} else if (input.contentFormat === 'service') {
			articleType = '';
		} else if (input.contentFormat === 'guide') {
			articleType = 'Article';
		} else if (cfg.postType === 'post') {
			articleType = 'Article';
		}
		return {
			pageType: pageType,
			articleType: articleType,
			label: articleType ? (pageType + ' + ' + articleType) : pageType
		};
	}

	/* -------------------------------------------------------------------------
	 * Score Aggregation (Exact SOP Formula)
	 * round(100 * sum(scores) / (9 * count))
	 * 0 = No focus, 1-40 = Needs improvement, 41-70 = OK, 71-100 = Good
	 * ---------------------------------------------------------------------- */

	function scoreToBand(score, emptyLabel) {
		if (score <= 0) {
			return { tone: 'neutral', label: emptyLabel || 'No focus' };
		}
		if (score <= 40) {
			return { tone: 'bad', label: 'Needs improvement' };
		}
		if (score <= 70) {
			return { tone: 'ok', label: 'OK' };
		}
		return { tone: 'good', label: 'Good' };
	}

	function statusToScore(status, ruleType) {
		if (status === 'good') {
			return 9;
		}
		if (status === 'ok') {
			return 6;
		}
		if (status === 'bad') {
			return ruleType === 'hard' ? 0 : 1;
		}
		return null;
	}

	function aggregateScore(items) {
		var sum = 0;
		var count = 0;
		for (var i = 0; i < items.length; i++) {
			if (items[i].scored === false) {
				continue;
			}
			var s = statusToScore(items[i].status, items[i].ruleType);
			if (s !== null) {
				sum += s;
				count++;
			}
		}
		if (count === 0) {
			return 0;
		}
		return Math.max(1, Math.round((100 * sum) / (9 * count)));
	}

	/* -------------------------------------------------------------------------
	 * Core Analyzer: 21+ SEO Indicators, 7 Readability Indicators & News Checks
	 * ---------------------------------------------------------------------- */

	function runAnalysis(input) {
		var parsed = parseHtmlContent(input.contentHtml);
		var schema = resolveEffectiveSchema(input);
		var isNews = input.contentFormat === 'news' || schema.articleType === 'NewsArticle';
		var isService = input.contentFormat === 'service';
		var kw = input.focusKeyphrase;
		var kwWordsAll = tokenizeWords(kw);
		var kwMeaningful = getMeaningfulWords(kw);
		var hasKw = kwWordsAll.length > 0;

		var autoExcerpt = trimToChars(input.excerpt || parsed.plainText, 160);
		var resolvedTitle = input.seoTitleRaw.trim()
			? resolveTemplateVars(input.seoTitleRaw, input.postTitle, autoExcerpt)
			: resolveTemplateVars(cfg.titleTemplate || '{title} {separator} {site_title}', input.postTitle, autoExcerpt);
		var effectiveDesc = input.seoDescRaw.trim() || autoExcerpt;
		var customDescLen = input.seoDescRaw.trim().length;
		var titlePx = measureTitlePixels(resolvedTitle);
		var previewDateStr = String(cfg.previewDateStr || 'Dec 28, 2026');
		var dateOverhead = input.previewDate ? (previewDateStr.length + 3) : 0;
		var effectiveDescLen = customDescLen + dateOverhead;

		var seoIndicators = [];
		function addSeo(item) {
			seoIndicators.push(item);
		}

		/* =====================================================================
		 * GROUP A: Title (SEO Title & H1)
		 * =================================================================== */

		// 1. Unique & Descriptive <title> (Hard Rule)
		var titleLower = normalizeLower(resolvedTitle);
		var titleTokens = getMeaningfulWords(resolvedTitle);
		var titleFreq = {};
		var maxTitleWordRepeat = 0;
		for (var ti = 0; ti < titleTokens.length; ti++) {
			titleFreq[titleTokens[ti]] = (titleFreq[titleTokens[ti]] || 0) + 1;
			if (titleFreq[titleTokens[ti]] > maxTitleWordRepeat) {
				maxTitleWordRepeat = titleFreq[titleTokens[ti]];
			}
		}
		var kwInTitleCount = hasKw ? countExactPhrase(resolvedTitle, kw) : 0;
		var titleHardStatus = 'good';
		var titleHardMsg = 'Descriptive, unique SEO <title> ready for search results.';
		if (!resolvedTitle || resolvedTitle.length < 10) {
			titleHardStatus = 'bad';
			titleHardMsg = 'Missing or overly short <title>. Write a concise, descriptive title unique to this URL.';
		} else if (VAGUE_TITLES.has(titleLower) || VAGUE_TITLES.has(normalizeLower(input.postTitle))) {
			titleHardStatus = 'bad';
			titleHardMsg = 'Title uses a vague label ("Home", "Profile", "Untitled"). Replace with a specific topic title.';
		} else if (maxTitleWordRepeat >= 3 || kwInTitleCount >= 2) {
			titleHardStatus = 'bad';
			titleHardMsg = 'Possible keyword stuffing detected in <title>. Mention the topic once naturally.';
		}
		addSeo({
			id: 'title_unique',
			group: 'A. Title (SEO Title & H1)',
			name: 'Unique & Descriptive <title>',
			ruleType: 'hard',
			status: titleHardStatus,
			metric: resolvedTitle.length + ' chars',
			message: titleHardMsg
		});

		// 2. Single Primary H1 (Hard Rule)
		var h1Status = 'good';
		var h1Msg = 'Post title acts as the single primary <h1> and body content uses H2/H3 cleanly.';
		if (!input.postTitle) {
			h1Status = 'bad';
			h1Msg = 'Post/Page title (primary <h1>) is empty. Add a clear, prominent main heading.';
		} else if (parsed.h1s.length > 0) {
			h1Status = 'bad';
			h1Msg = 'Found ' + parsed.h1s.length + ' extra <h1> tag(s) in body content. Use <h2> and <h3> for subheadings so the page has exactly 1 primary <h1>.';
		}
		addSeo({
			id: 'single_h1',
			group: 'A. Title (SEO Title & H1)',
			name: 'Single Primary H1',
			ruleType: 'hard',
			status: h1Status,
			metric: (input.postTitle ? 1 : 0) + parsed.h1s.length + ' H1',
			message: h1Msg
		});

		// 3. News Headline (Hard Rule — scored when News format/NewsArticle is active)
		if (isNews) {
			var hl = input.postTitle;
			var isAllCaps = hl.length >= 10 && hl === hl.toUpperCase() && /[A-Z]/.test(hl);
			var clickbaitPunct = /[!?]{2,}/.test(hl);
			var hlStatus = 'good';
			var hlMsg = 'Factual post title ready for NewsArticle headline schema.';
			if (!hl || hl.length < 15) {
				hlStatus = 'bad';
				hlMsg = 'News headline is missing or too brief. State the core confirmed event clearly.';
			} else if (isAllCaps || clickbaitPunct) {
				hlStatus = 'bad';
				hlMsg = 'Avoid all-caps or sensational punctuation in news headlines; keep phrasing factual.';
			} else if (hl.length > 110) {
				hlStatus = 'ok';
				hlMsg = 'News headline is quite long (' + hl.length + ' chars). Consider tightening to stay scannable.';
			}
			addSeo({
				id: 'news_headline',
				group: 'A. Title (SEO Title & H1)',
				name: 'News Headline (NewsArticle)',
				ruleType: 'hard',
				status: hlStatus,
				metric: hl.length + ' chars',
				message: hlMsg
			});
		}

		// 4. Keyphrase Placement in Title (Soft Guideline)
		if (hasKw) {
			var exactIdx = titleLower.indexOf(normalizeLower(kw));
			var kwTitleStatus = 'bad';
			var kwTitleMsg = 'Focus keyphrase not found in the SEO title. Include it naturally near the start if appropriate.';
			var titleMatchObj = sentenceContainsKeyphrase(resolvedTitle, kw, kwMeaningful);
			if (exactIdx !== -1 && (exactIdx <= 15 || exactIdx <= Math.floor(resolvedTitle.length * 0.35))) {
				kwTitleStatus = 'good';
				kwTitleMsg = 'Exact focus keyphrase appears near the start of the SEO title.';
			} else if (exactIdx !== -1 || titleMatchObj.exact || titleMatchObj.morph) {
				kwTitleStatus = 'ok';
				kwTitleMsg = 'Focus keyphrase appears in the SEO title, though moving it closer to the beginning can improve prominence if natural.';
			}
			addSeo({
				id: 'kw_in_title',
				group: 'A. Title (SEO Title & H1)',
				name: 'Keyphrase Placement in Title',
				ruleType: 'soft',
				status: kwTitleStatus,
				metric: exactIdx !== -1 ? 'pos ' + (exactIdx + 1) : (titleMatchObj.exact || titleMatchObj.morph ? 'partial' : 'missing'),
				message: kwTitleMsg
			});
		} else {
			addSeo({
				id: 'kw_in_title',
				group: 'A. Title (SEO Title & H1)',
				name: 'Keyphrase Placement in Title',
				ruleType: 'soft',
				status: 'neutral',
				scored: false,
				metric: '—',
				message: 'Enter a Focus Keyphrase above to evaluate title placement.'
			});
		}

		// 5. Title Display Width ≤ 600 px (Soft Guideline)
		var pxStatus = 'good';
		var pxMsg = 'SEO title width (' + titlePx + ' px) fits comfortably within the 600 px search preview limit.';
		if (titlePx === 0) {
			pxStatus = 'bad';
			pxMsg = 'SEO title is empty (0 px). Target up to 600 px.';
		} else if (titlePx > 650) {
			pxStatus = 'bad';
			pxMsg = 'SEO title width (' + titlePx + ' px) exceeds 600 px and will likely truncate in search results.';
		} else if (titlePx > 600) {
			pxStatus = 'ok';
			pxMsg = 'SEO title width (' + titlePx + ' px) slightly exceeds 600 px; consider trimming a few characters.';
		} else if (titlePx < 200) {
			pxStatus = 'ok';
			pxMsg = 'SEO title width (' + titlePx + ' px) is quite short. Make sure it clearly communicates the topic and brand.';
		}
		addSeo({
			id: 'title_width_px',
			group: 'A. Title (SEO Title & H1)',
			name: 'Title Display Width (≤600 px)',
			ruleType: 'soft',
			status: pxStatus,
			metric: titlePx + ' / 600 px',
			message: pxMsg
		});

		/* =====================================================================
		 * GROUP B: Meta Description
		 * =================================================================== */

		// 6. Factual Summary & Standard Spelling (Hard Rule)
		var descTrim = input.seoDescRaw.trim();
		var descTokens = getMeaningfulWords(descTrim);
		var descFreq = {};
		var maxDescRepeat = 0;
		for (var di = 0; di < descTokens.length; di++) {
			descFreq[descTokens[di]] = (descFreq[descTokens[di]] || 0) + 1;
			if (descFreq[descTokens[di]] > maxDescRepeat) {
				maxDescRepeat = descFreq[descTokens[di]];
			}
		}
		var descHardStatus = 'good';
		var descHardMsg = 'Custom factual meta description set using clean standard text.';
		if (!descTrim) {
			descHardStatus = autoExcerpt ? 'ok' : 'bad';
			descHardMsg = autoExcerpt
				? 'No custom meta description entered — search engines will build a snippet from page text/excerpt. Write a factual summary for better control.'
				: 'Meta description and excerpt are empty. Write an accurate factual summary of this page.';
		} else if (descTrim.length >= 20 && descTrim === descTrim.toUpperCase() && /[A-Z]/.test(descTrim)) {
			descHardStatus = 'bad';
			descHardMsg = 'Meta description is written in ALL CAPS. Use standard sentence casing and proper spelling.';
		} else if (maxDescRepeat >= 4) {
			descHardStatus = 'bad';
			descHardMsg = 'Excessive word repetition in meta description. Keep it natural and factual.';
		}
		addSeo({
			id: 'meta_desc_quality',
			group: 'B. Meta Description',
			name: 'Factual Summary & Standard Spelling',
			ruleType: 'hard',
			status: descHardStatus,
			metric: descTrim ? 'custom' : 'auto',
			message: descHardMsg
		});

		// 6b. No Leaked Internal Editorial Metadata in Body / Excerpt (Hard Rule)
		var leadInspect = (parsed.paragraphs.slice(0, 2).join('\n') + '\n' + (input.excerpt || '')).trim();
		var hasFrontmatter = /^\s*---\s*[\r\n]/.test(String(input.contentHtml || '').replace(/<!--[\s\S]*?-->/g, ''));
		var uniqueLeakKeys = leadInspect.match(/\b(?:meta_description|audit_60|status\s+naskah|rencana\s+foto|focus_keyphrase|subkategori)\s*:/gi) || [];
		var genericLeakKeys = leadInspect.match(/\b(?:judul|slug|penulis|tags|sumber)\s*:/gi) || [];
		var leakedMetaDetected = hasFrontmatter || uniqueLeakKeys.length > 0 || genericLeakKeys.length >= 2;
		addSeo({
			id: 'editorial_metadata_leak',
			group: 'B. Meta Description',
			name: 'Clean Excerpt (No Leaked Editorial Metadata)',
			ruleType: 'hard',
			status: leakedMetaDetected ? 'bad' : 'good',
			metric: leakedMetaDetected ? 'leak detected' : 'clean',
			message: leakedMetaDetected
				? 'Internal draft metadata block detected in body/excerpt (e.g., meta_description:, audit_60:, status naskah:, slug:/tags:, or YAML frontmatter). Remove editorial notes before publishing so they never leak into archive excerpts or snippets.'
				: 'No internal editorial metadata or frontmatter blocks leaked into opening text or excerpt.'
		});

		// 7. Description Length + Preview Date Formula (Soft Guideline)
		var descLenStatus = 'bad';
		var descLenMetric = '';
		var descLenMsg = '';
		if (input.previewDate) {
			descLenMetric = customDescLen + ' + ' + previewDateStr.length + ' + 3 = ' + effectiveDescLen + '/156';
			if (customDescLen === 0) {
				descLenStatus = 'bad';
				descLenMsg = 'Write a 110–140 character meta description so date + separator (' + dateOverhead + ' chars) stays within 156 chars.';
			} else if ((customDescLen >= 110 && customDescLen <= 140 && effectiveDescLen <= 156) || (effectiveDescLen >= 121 && effectiveDescLen <= 156)) {
				descLenStatus = 'good';
				descLenMsg = 'Meta description fits cleanly with the preview date (' + customDescLen + ' + ' + previewDateStr.length + ' + 3 = ' + effectiveDescLen + ' chars).';
			} else if (customDescLen >= 80 && effectiveDescLen <= 165) {
				descLenStatus = 'ok';
				descLenMsg = effectiveDescLen > 156
					? 'With the preview date (' + effectiveDescLen + ' chars total), snippet may truncate slightly. Safe text target: 110–140 chars.'
					: 'Slightly short with preview date (' + customDescLen + ' chars). Safe target: 110–140 chars.';
			} else {
				descLenStatus = 'bad';
				descLenMsg = effectiveDescLen > 165
					? 'Too long when publication date displays (' + effectiveDescLen + ' chars total). Tighten description text to 110–140 chars.'
					: 'Meta description is too short (' + customDescLen + ' chars). Target 110–140 chars when dates display.';
			}
		} else {
			descLenMetric = customDescLen + ' / 156 chars';
			if (customDescLen === 0) {
				descLenStatus = 'bad';
				descLenMsg = 'No custom meta description yet. Target 121–156 characters.';
			} else if (customDescLen >= 121 && customDescLen <= 156) {
				descLenStatus = 'good';
				descLenMsg = 'Meta description length (' + customDescLen + ' chars) is inside the optimal 121–156 character window.';
			} else if ((customDescLen >= 80 && customDescLen <= 120) || (customDescLen >= 157 && customDescLen <= 170)) {
				descLenStatus = 'ok';
				descLenMsg = customDescLen < 121
					? 'Meta description (' + customDescLen + ' chars) is slightly short. Aim for 121–156 characters.'
					: 'Meta description (' + customDescLen + ' chars) is slightly over 156 characters and may truncate.';
			} else {
				descLenStatus = 'bad';
				descLenMsg = customDescLen > 170
					? 'Meta description (' + customDescLen + ' chars) exceeds 156 characters and will likely be truncated.'
					: 'Meta description (' + customDescLen + ' chars) is too brief. Aim for 121–156 characters.';
			}
		}
		addSeo({
			id: 'meta_desc_length',
			group: 'B. Meta Description',
			name: input.previewDate ? 'Description Length (Preview Date Formula)' : 'Description Length (121–156 chars)',
			ruleType: 'soft',
			status: descLenStatus,
			metric: descLenMetric,
			message: descLenMsg
		});

		// 8. Keyphrase in Description (Soft Guideline)
		if (hasKw) {
			var descTargetText = descTrim || effectiveDesc;
			var kwDescExact = countExactPhrase(descTargetText, kw);
			var kwDescMorph = kwDescExact === 0 && sentenceContainsKeyphrase(descTargetText, kw, kwMeaningful).morph ? 1 : 0;
			var kwDescTotal = kwDescExact + kwDescMorph;
			var kwDescStatus = 'bad';
			var kwDescMsg = 'Focus keyphrase not found in the meta description. Include it 1–2 times naturally.';
			if (kwDescTotal >= 1 && kwDescTotal <= 2) {
				kwDescStatus = 'good';
				kwDescMsg = 'Focus keyphrase appears ' + kwDescTotal + ' time(s) naturally in the meta description.';
			} else if (kwDescTotal > 2) {
				kwDescStatus = 'ok';
				kwDescMsg = 'Focus keyphrase appears ' + kwDescTotal + ' times in the meta description. Keep to 1–2 natural occurrences.';
			}
			addSeo({
				id: 'kw_in_desc',
				group: 'B. Meta Description',
				name: 'Keyphrase in Description',
				ruleType: 'soft',
				status: kwDescStatus,
				metric: kwDescTotal + ' match(es)',
				message: kwDescMsg
			});
		} else {
			addSeo({
				id: 'kw_in_desc',
				group: 'B. Meta Description',
				name: 'Keyphrase in Description',
				ruleType: 'soft',
				status: 'neutral',
				scored: false,
				metric: '—',
				message: 'Enter a Focus Keyphrase to evaluate description alignment.'
			});
		}

		/* =====================================================================
		 * GROUP C: Focus Keyphrase, Slug & Density
		 * =================================================================== */

		if (hasKw) {
			// 9. Keyphrase Length (1-4 meaningful words)
			var kwLenCount = kwMeaningful.length || kwWordsAll.length;
			var kwLenStatus = 'good';
			var kwLenMsg = 'Focus keyphrase has ' + kwLenCount + ' meaningful word(s) — optimal (1–4 words).';
			if (kwLenCount >= 5 && kwLenCount <= 8) {
				kwLenStatus = 'ok';
				kwLenMsg = 'Focus keyphrase has ' + kwLenCount + ' meaningful words (moderate). Aim for 1–4 core words.';
			} else if (kwLenCount > 8) {
				kwLenStatus = 'bad';
				kwLenMsg = 'Focus keyphrase is too long (' + kwLenCount + ' meaningful words). Narrow to 1–4 focused terms.';
			}
			addSeo({
				id: 'kw_length',
				group: 'C. Focus Keyphrase, Slug & Density',
				name: 'Keyphrase Length',
				ruleType: 'soft',
				status: kwLenStatus,
				metric: kwLenCount + ' word(s)',
				message: kwLenMsg
			});

			// 10. Topic Specificity
			var specStatus = kwMeaningful.length > 0 ? 'good' : 'bad';
			addSeo({
				id: 'kw_specificity',
				group: 'C. Focus Keyphrase, Slug & Density',
				name: 'Topic Specificity',
				ruleType: 'soft',
				status: specStatus,
				metric: kwMeaningful.length + ' topic term(s)',
				message: specStatus === 'good'
					? 'Contains concrete topic term(s): "' + kwMeaningful.join(', ') + '".'
					: 'Keyphrase consists exclusively of function/stop words. Add concrete topic terms.'
			});

			// 11. Keyphrase in Slug
			if (cfg.isFrontPage) {
				addSeo({
					id: 'kw_in_slug',
					group: 'C. Focus Keyphrase, Slug & Density',
					name: 'Keyphrase in Slug',
					ruleType: 'soft',
					status: 'neutral',
					scored: false,
					metric: 'homepage',
					message: 'Skipped on the homepage URL.'
				});
			} else {
				var slugTokens = tokenizeWords(input.slug.replace(/[-_]+/g, ' '));
				var slugSet = new Set(slugTokens);
				var targetSlugWords = kwMeaningful.length ? kwMeaningful : kwWordsAll;
				var slugMatches = 0;
				for (var sw = 0; sw < targetSlugWords.length; sw++) {
					if (slugSet.has(targetSlugWords[sw]) || input.slug.toLowerCase().indexOf(targetSlugWords[sw]) !== -1) {
						slugMatches++;
					}
				}
				var slugRatio = targetSlugWords.length ? (slugMatches / targetSlugWords.length) : 0;
				var slugStatus = 'bad';
				var slugMsg = 'Focus keyphrase words are missing from the URL slug.';
				if (!input.slug) {
					slugStatus = 'ok';
					slugMsg = 'Slug not generated yet — save a draft or set a concise URL slug containing the keyphrase.';
				} else if ((targetSlugWords.length <= 2 && slugRatio === 1) || (targetSlugWords.length > 2 && slugRatio > 0.5)) {
					slugStatus = 'good';
					slugMsg = 'URL slug "/' + input.slug + '/" matches ' + slugMatches + '/' + targetSlugWords.length + ' keyphrase word(s).';
				} else if (slugMatches > 0) {
					slugStatus = 'ok';
					slugMsg = 'URL slug "/' + input.slug + '/" partially matches (' + slugMatches + '/' + targetSlugWords.length + '). Include more core keyphrase words if URL is not yet published.';
				} else {
					slugMsg = 'URL slug "/' + input.slug + '/" does not include the focus keyphrase.';
				}
				addSeo({
					id: 'kw_in_slug',
					group: 'C. Focus Keyphrase, Slug & Density',
					name: 'Keyphrase in Slug',
					ruleType: 'soft',
					status: slugStatus,
					metric: input.slug ? (slugMatches + '/' + targetSlugWords.length) : 'pending',
					message: slugMsg
				});
			}

			// 12. Unique Keyphrase per Intent (Hard Rule — live DB check)
			var dupCount = state.duplicates.length;
			var dupStatus = state.duplicateLoading ? 'neutral' : (dupCount === 0 ? 'good' : 'bad');
			var dupMsg = state.duplicateLoading
				? 'Checking other posts and pages for duplicate keyphrase intent...'
				: (dupCount === 0
					? 'Unique focus keyphrase — no other post or page on this site targets the exact same phrase.'
					: 'Cannibalization risk: ' + dupCount + ' other item(s) already use this exact focus keyphrase.');
			addSeo({
				id: 'kw_unique',
				group: 'C. Focus Keyphrase, Slug & Density',
				name: 'Unique Keyphrase per Intent',
				ruleType: 'hard',
				status: dupStatus,
				scored: !state.duplicateLoading,
				metric: state.duplicateLoading ? 'checking' : (dupCount === 0 ? 'unique' : dupCount + ' conflict(s)'),
				message: dupMsg,
				links: dupCount > 0 ? state.duplicates : null
			});

			// 13. Keyphrase in Opening Paragraph (one sentence in first paragraph)
			var firstPara = parsed.paragraphs.length ? parsed.paragraphs[0] : '';
			var firstParaSentences = splitSentences(firstPara);
			var foundInFirstSent = false;
			for (var fs = 0; fs < firstParaSentences.length; fs++) {
				var sm = sentenceContainsKeyphrase(firstParaSentences[fs], kw, kwMeaningful);
				if (sm.exact || sm.morph) {
					foundInFirstSent = true;
					break;
				}
			}
			var openStatus = 'bad';
			var openMsg = 'Include the focus keyphrase naturally within one sentence of the opening paragraph.';
			if (!firstPara) {
				openMsg = 'Opening paragraph is empty. Start with a direct answer or lead containing the focus keyphrase.';
			} else if (foundInFirstSent) {
				openStatus = 'good';
				openMsg = 'Focus keyphrase appears naturally within a single sentence in the opening paragraph.';
			} else if (sentenceContainsKeyphrase(firstPara, kw, kwMeaningful).exact) {
				openStatus = 'ok';
				openMsg = 'Keyphrase words appear across the opening paragraph, but not within one sentence.';
			}
			addSeo({
				id: 'kw_opening',
				group: 'C. Focus Keyphrase, Slug & Density',
				name: 'Keyphrase in Opening Paragraph',
				ruleType: 'soft',
				status: openStatus,
				metric: foundInFirstSent ? 'in 1st para' : 'missing',
				message: openMsg
			});

			// 14. Keyphrase Density (Exact SOP Formula)
			// Raw density = (matches / total words) * 100%
			// Length factor = 0.7 + (recognized keyphrase words / 3)
			// Adjusted density = raw density * length factor
			var exactMatches = countExactPhrase(parsed.plainText, kw);
			var morphMatches = 0;
			var allSentences = splitSentences(parsed.plainText);
			if (kwMeaningful.length > 0) {
				for (var ds = 0; ds < allSentences.length; ds++) {
					var exactInSent = countExactPhrase(allSentences[ds], kw);
					if (exactInSent === 0) {
						var sentCheck = sentenceContainsKeyphrase(allSentences[ds], kw, kwMeaningful);
						if (sentCheck.morph) {
							morphMatches++;
						}
					}
				}
			}
			var totalMatches = exactMatches + morphMatches;
			var recognizedKwWords = kwMeaningful.length || kwWordsAll.length;
			var rawDensity = parsed.wordCount > 0 ? ((totalMatches / parsed.wordCount) * 100) : 0;
			var lengthFactor = 0.7 + (recognizedKwWords / 3);
			var adjustedDensity = rawDensity * lengthFactor;
			var upperDensity = morphMatches > 0 ? 3.5 : 3.0;
			var densityStatus = 'bad';
			var densityMsg = '';
			var densityMetric = totalMatches + ' match(es)';

			if (parsed.wordCount === 0) {
				densityStatus = 'bad';
				densityMsg = 'Add body content to evaluate focus keyphrase density.';
			} else if (parsed.wordCount <= 50) {
				if (totalMatches === 1) {
					densityStatus = 'good';
					densityMsg = 'Short text (1–50 words): 1 match is optimal.';
				} else if (totalMatches > 1) {
					densityStatus = 'ok';
					densityMsg = 'Short text (1–50 words): ' + totalMatches + ' matches found (target 1 match to keep prose natural).';
				} else {
					densityStatus = 'bad';
					densityMsg = 'Short text (1–50 words): 0 matches found (target 1 natural occurrence).';
				}
			} else if (parsed.wordCount <= 99) {
				if (totalMatches >= 1 && totalMatches <= 2) {
					densityStatus = 'good';
					densityMsg = 'Short text (51–99 words): ' + totalMatches + ' match(es) is inside the 1–2 match target.';
				} else if (totalMatches > 2) {
					densityStatus = 'ok';
					densityMsg = 'Short text (51–99 words): ' + totalMatches + ' matches (target 1–2 natural occurrences).';
				} else {
					densityStatus = 'bad';
					densityMsg = 'Short text (51–99 words): 0 matches found (target 1–2 occurrences).';
				}
			} else {
				densityMetric = adjustedDensity.toFixed(2) + '% (' + totalMatches + '×)';
				if (totalMatches === 0) {
					densityStatus = 'bad';
					densityMsg = 'Focus keyphrase not found in body text. Target adjusted density 0.5%–' + upperDensity.toFixed(1) + '% naturally.';
				} else if (totalMatches === 1) {
					densityStatus = 'ok';
					densityMsg = 'Only 1 occurrence found (adjusted ' + adjustedDensity.toFixed(2) + '%). A single occurrence is flagged low on texts ≥100 words; mention naturally where helpful.';
				} else if (adjustedDensity >= 0.5 && adjustedDensity <= upperDensity) {
					densityStatus = 'good';
					densityMsg = 'Adjusted density ' + adjustedDensity.toFixed(2) + '% (raw ' + rawDensity.toFixed(2) + '% × ' + lengthFactor.toFixed(2) + ' factor, ' + totalMatches + ' matches) is within 0.5%–' + upperDensity.toFixed(1) + '%.';
				} else if (adjustedDensity < 0.5 && adjustedDensity >= 0.25) {
					densityStatus = 'ok';
					densityMsg = 'Adjusted density ' + adjustedDensity.toFixed(2) + '% (' + totalMatches + ' matches) is slightly below 0.5%. Never force repetition if prose is already clear.';
				} else if (adjustedDensity > upperDensity && adjustedDensity <= upperDensity + 0.7) {
					densityStatus = 'ok';
					densityMsg = 'Adjusted density ' + adjustedDensity.toFixed(2) + '% (' + totalMatches + ' matches) is slightly above ' + upperDensity.toFixed(1) + '%. Replace redundant repeats with synonyms.';
				} else if (adjustedDensity > upperDensity + 0.7) {
					densityStatus = 'bad';
					densityMsg = 'Adjusted density ' + adjustedDensity.toFixed(2) + '% (' + totalMatches + ' matches) is too high (>' + upperDensity.toFixed(1) + '%). Reduce repetition to prevent keyword stuffing.';
				} else {
					densityStatus = 'bad';
					densityMsg = 'Adjusted density ' + adjustedDensity.toFixed(2) + '% (' + totalMatches + ' matches) is very low (<0.5%).';
				}
			}

			addSeo({
				id: 'kw_density',
				group: 'C. Focus Keyphrase, Slug & Density',
				name: 'Keyphrase Density',
				ruleType: 'soft',
				status: densityStatus,
				metric: densityMetric,
				message: densityMsg
			});
		} else {
			addSeo({
				id: 'kw_missing_prompt',
				group: 'C. Focus Keyphrase, Slug & Density',
				name: 'Focus Keyphrase Checks (6 indicators)',
				ruleType: 'soft',
				status: 'neutral',
				scored: false,
				metric: 'No focus',
				message: 'Add a 1–4 word Focus Keyphrase above to unlock Length, Specificity, Slug, Uniqueness, Opening Paragraph, and Adjusted Density checks.'
			});
		}

		/* =====================================================================
		 * GROUP D: Text Length, Subheadings & Links
		 * =================================================================== */

		// 15. Content Length (Soft Guideline)
		var wordTarget = input.cornerstone ? 900 : 300;
		var looksLikeContactPage = (schema.pageType === 'ContactPage') ||
			(isService && /\b(address|phone|hours|email|whatsapp|map|location|alamat|telepon|jam buka|kontak)\b/i.test(parsed.plainText));
		var lenStatus = 'bad';
		var lenMsg = '';
		if (parsed.wordCount >= wordTarget) {
			lenStatus = 'good';
			lenMsg = parsed.wordCount + ' words meets the ' + wordTarget + '+ word ' + (input.cornerstone ? 'cornerstone' : 'standard') + ' benchmark.';
		} else if (looksLikeContactPage && parsed.wordCount >= 15) {
			lenStatus = 'good';
			lenMsg = parsed.wordCount + ' words — Contact/Info page exception applies: never pad a concise contact or service page with filler paragraphs.';
		} else if (parsed.wordCount >= Math.round(wordTarget * 0.65)) {
			lenStatus = 'ok';
			lenMsg = parsed.wordCount + ' words (benchmark ' + wordTarget + '+). Expand only with useful facts, examples, or answers — Google has no hard word-count requirement.';
		} else {
			lenStatus = 'bad';
			lenMsg = parsed.wordCount + ' words is below the ' + wordTarget + '-word editorial benchmark. Ensure the topic is answered completely without adding fluff.';
		}
		addSeo({
			id: 'content_length',
			group: 'D. Text Length, Subheadings & Links',
			name: 'Content Length',
			ruleType: 'soft',
			status: lenStatus,
			metric: parsed.wordCount + ' / ' + wordTarget + 'w',
			message: lenMsg
		});

		// 16. Keyphrase in Subheadings H2/H3 (Soft Guideline)
		var subCount = parsed.subheadings.length;
		if (hasKw) {
			var subMatches = 0;
			for (var sh = 0; sh < subCount; sh++) {
				var shRes = sentenceContainsKeyphrase(parsed.subheadings[sh].text, kw, kwMeaningful);
				if (shRes.exact || shRes.morph) {
					subMatches++;
				}
			}
			var subStatus = 'ok';
			var subMsg = '';
			if (subCount === 0) {
				if (parsed.wordCount < 300 || isNews) {
					subStatus = 'ok';
					subMsg = 'No H2/H3 subheadings yet (optional on short articles or breaking news).';
				} else {
					subStatus = 'bad';
					subMsg = 'No H2/H3 subheadings found on a ' + parsed.wordCount + '-word piece. Add scannable H2/H3 headings.';
				}
			} else if (subCount === 1) {
				subStatus = subMatches === 1 ? 'good' : 'ok';
				subMsg = subMatches === 1
					? '1 of 1 subheading reflects the focus keyphrase.'
					: '0 of 1 subheading contains the focus keyphrase (acceptable if phrasing feels more natural).';
			} else {
				var minSub = Math.ceil(subCount * 0.30);
				var maxSub = Math.floor(subCount * 0.75);
				if (maxSub < minSub) {
					maxSub = minSub;
				}
				if (subMatches >= minSub && subMatches <= maxSub) {
					subStatus = 'good';
					subMsg = subMatches + ' of ' + subCount + ' H2/H3 subheadings include the keyphrase (target ' + minSub + '–' + maxSub + ', 30%–75%).';
				} else if (subMatches === 0) {
					subStatus = 'bad';
					subMsg = '0 of ' + subCount + ' H2/H3 subheadings reflect the focus keyphrase (target ' + minSub + '–' + maxSub + ' when natural).';
				} else if (subMatches > maxSub) {
					subStatus = 'ok';
					subMsg = subMatches + ' of ' + subCount + ' subheadings repeat the keyphrase (>75%). Vary headings so they read naturally.';
				} else {
					subStatus = 'ok';
					subMsg = subMatches + ' of ' + subCount + ' subheadings match (benchmark ' + minSub + '–' + maxSub + '). Repeat only where genuinely helpful.';
				}
			}
			addSeo({
				id: 'kw_in_subheadings',
				group: 'D. Text Length, Subheadings & Links',
				name: 'Keyphrase in Subheadings (H2/H3)',
				ruleType: 'soft',
				status: subStatus,
				metric: subMatches + '/' + subCount + ' H2/H3',
				message: subMsg
			});
		} else {
			addSeo({
				id: 'kw_in_subheadings',
				group: 'D. Text Length, Subheadings & Links',
				name: 'Subheadings Structure (H2/H3)',
				ruleType: 'soft',
				status: subCount > 0 || parsed.wordCount < 300 || isNews ? 'good' : 'ok',
				metric: subCount + ' H2/H3',
				message: subCount > 0
					? 'Found ' + subCount + ' H2/H3 subheading(s). Add a Focus Keyphrase to check 30%–75% subheading alignment.'
					: 'No H2/H3 subheadings yet. Add structured subheadings for longer articles.'
			});
		}

		// 17. Internal Links (Hard Rule)
		var internalLinks = parsed.links.filter(function (l) { return l.isInternal; });
		var intNofollow = internalLinks.filter(function (l) { return l.nofollow; }).length;
		var intGeneric = internalLinks.filter(function (l) { return GENERIC_ANCHORS.has(normalizeLower(l.anchor)); }).length;
		var intStatus = 'good';
		var intMsg = internalLinks.length + ' descriptive followed internal link(s) found.';
		if (internalLinks.length === 0) {
			intStatus = 'bad';
			intMsg = 'No internal links found. Link to topically relevant pages on your site using descriptive anchor text.';
		} else if (intNofollow > 0) {
			intStatus = 'ok';
			intMsg = internalLinks.length + ' internal link(s) found, but ' + intNofollow + ' use rel="nofollow". Remove nofollow from normal internal links.';
		} else if (intGeneric > 0) {
			intStatus = 'ok';
			intMsg = internalLinks.length + ' internal link(s) found, but ' + intGeneric + ' use generic anchor text ("click here"/"read more"). Use descriptive anchors.';
		}
		addSeo({
			id: 'internal_links',
			group: 'D. Text Length, Subheadings & Links',
			name: 'Internal Links',
			ruleType: 'hard',
			status: intStatus,
			metric: internalLinks.length + ' link(s)' + (intNofollow ? ' · ' + intNofollow + ' nf' : ''),
			message: intMsg
		});

		// 18. External Links (Hard Rule)
		var externalLinks = parsed.links.filter(function (l) { return !l.isInternal; });
		var extNofollow = externalLinks.filter(function (l) { return l.nofollow; }).length;
		var extGeneric = externalLinks.filter(function (l) { return GENERIC_ANCHORS.has(normalizeLower(l.anchor)); }).length;
		var extStatus = 'good';
		var extMsg = externalLinks.length + ' outbound source link(s) (' + (externalLinks.length - extNofollow) + ' followed, ' + extNofollow + ' nofollow).';
		if (externalLinks.length === 0) {
			extStatus = isService ? 'ok' : 'bad';
			extMsg = isService
				? 'No external links (optional on internal service/contact pages unless citing official terms or maps).'
				: 'No external links found. Cite active primary sources so readers can verify facts and quotes.';
		} else if (extGeneric > 0) {
			extStatus = 'ok';
			extMsg = externalLinks.length + ' external link(s) found, but ' + extGeneric + ' use generic anchor text. Describe the destination source clearly.';
		}
		addSeo({
			id: 'external_links',
			group: 'D. Text Length, Subheadings & Links',
			name: 'External Links (Primary Sources)',
			ruleType: 'hard',
			status: extStatus,
			metric: externalLinks.length + ' link(s)' + (extNofollow ? ' · ' + extNofollow + ' nf' : ''),
			message: extMsg
		});

		// 19. No Competing Links (Hard Rule)
		if (hasKw) {
			var normKw = normalizeLower(kw);
			var currentPath = '';
			try {
				currentPath = new URL(cfg.permalink || '', cfg.homeUrl || window.location.origin).pathname.replace(/\/+$/, '');
			} catch (e) {
				currentPath = '';
			}
			var competing = parsed.links.filter(function (l) {
				var anchorNorm = normalizeLower(l.anchor);
				if (!anchorNorm) {
					return false;
				}
				var matchesKw = anchorNorm === normKw || (kwWordsAll.length >= 2 && countExactPhrase(anchorNorm, kw) > 0 && tokenizeWords(anchorNorm).length <= kwWordsAll.length + 1);
				if (!matchesKw) {
					return false;
				}
				try {
					var linkPath = new URL(l.href, cfg.homeUrl || window.location.origin).pathname.replace(/\/+$/, '');
					if (currentPath && linkPath === currentPath && l.isInternal) {
						return false;
					}
				} catch (e) {
					// Treat unparseable href as external/other target.
				}
				return true;
			});
			addSeo({
				id: 'no_competing_links',
				group: 'D. Text Length, Subheadings & Links',
				name: 'No Competing Links',
				ruleType: 'hard',
				status: competing.length === 0 ? 'good' : 'bad',
				metric: competing.length === 0 ? 'clean' : competing.length + ' conflict(s)',
				message: competing.length === 0
					? 'No links use this page\'s focus keyphrase as anchor text to another URL.'
					: 'Found ' + competing.length + ' link(s) using the exact focus keyphrase "' + kw + '" as anchor text pointing elsewhere. Change the anchor text.'
			});
		} else {
			addSeo({
				id: 'no_competing_links',
				group: 'D. Text Length, Subheadings & Links',
				name: 'No Competing Links',
				ruleType: 'hard',
				status: 'neutral',
				scored: false,
				metric: '—',
				message: 'Enter a Focus Keyphrase to verify no outbound anchor competes with this page.'
			});
		}

		/* =====================================================================
		 * GROUP E: Images & Alt Attributes
		 * =================================================================== */

		var hasFeatured = Boolean(input.featuredImage && (input.featuredImage.id > 0 || input.featuredImage.url));
		var bodyImages = parsed.images;
		var allImagesForFilename = bodyImages.slice();
		if (hasFeatured) {
			allImagesForFilename.push({
				src: input.featuredImage.url,
				hasAlt: true,
				alt: input.featuredImage.alt || '',
				filename: input.featuredImage.filename || '',
				isFeatured: true
			});
		}

		var genericNameRe = /^(img|dsc|pxl|mvimg|screenshot|image|photo|pic|untitled|whatsapp[-_ ]image)[-_ ]?\d*/i;
		var genericFileCount = allImagesForFilename.filter(function (im) {
			return im.filename && genericNameRe.test(im.filename);
		}).length;

		// 20. HTML Image Standard & Filenames (Hard Rule)
		var imgStdStatus = 'good';
		var imgStdMsg = '';
		if (bodyImages.length === 0 && !hasFeatured) {
			imgStdStatus = 'bad';
			imgStdMsg = 'No HTML <img> or featured image found. Add at least 1 relevant image using standard HTML <img> near related text.';
		} else if (parsed.bgImageNodes > 0) {
			imgStdStatus = 'bad';
			imgStdMsg = 'Detected ' + parsed.bgImageNodes + ' inline CSS background-image style(s). Search engines index HTML <img> elements, not CSS backgrounds.';
		} else if (genericFileCount > 0) {
			imgStdStatus = 'ok';
			imgStdMsg = (bodyImages.length + (hasFeatured ? 1 : 0)) + ' image(s) found, but ' + genericFileCount + ' use generic filenames (e.g., IMG_*, screenshot-*). Use descriptive filenames.';
		} else {
			imgStdMsg = bodyImages.length + ' HTML <img> in content' + (hasFeatured ? ' + featured image set' : '') + ' with descriptive filenames.';
		}
		addSeo({
			id: 'html_image_standard',
			group: 'E. Images & Alt Attributes',
			name: 'HTML Image Standard & Filenames',
			ruleType: 'hard',
			status: imgStdStatus,
			metric: bodyImages.length + ' body' + (hasFeatured ? ' + feat' : ''),
			message: imgStdMsg
		});

		// Alt analysis across body images (plus featured image if no body images exist)
		var altTargets = bodyImages.length ? bodyImages : (hasFeatured ? [{
			hasAlt: true,
			alt: input.featuredImage.alt || '',
			filename: input.featuredImage.filename || '',
			isFeatured: true
		}] : []);

		var missingAltAttr = 0;
		var decorativeCount = 0;
		var nonEmptyAlts = [];
		var badLenAlts = 0;
		var rawFileOrPrefixAlts = 0;
		var dupAltMap = {};
		var dupAltCount = 0;
		var altKwWarn = 0;
		var altKwBad = 0;

		for (var ai = 0; ai < altTargets.length; ai++) {
			var imgObj = altTargets[ai];
			if (!imgObj.hasAlt) {
				missingAltAttr++;
				continue;
			}
			var altText = normalizeSpace(imgObj.alt || '');
			if (altText === '') {
				if (imgObj.isFeatured) {
					missingAltAttr++;
				} else {
					decorativeCount++;
				}
				continue;
			}
			nonEmptyAlts.push(altText);
			if (altText.length <= 10 || altText.length >= 200) {
				badLenAlts++;
			}
			if (/\.(jpe?g|png|webp|gif|svg|avif)$/i.test(altText) || /^https?:\/\//i.test(altText) || /^(image|photo|picture|graphic|icon|foto|gambar)\s+(of|dari)\b/i.test(altText)) {
				rawFileOrPrefixAlts++;
			}
			var altKey = altText.toLowerCase();
			dupAltMap[altKey] = (dupAltMap[altKey] || 0) + 1;
			if (dupAltMap[altKey] === 2) {
				dupAltCount++;
			}
			if (hasKw) {
				var kwInAlt = countExactPhrase(altText, kw);
				if (kwInAlt === 2) {
					altKwWarn++;
				} else if (kwInAlt > 2) {
					altKwBad++;
				}
			}
		}

		// 21. Alt Text Quality & Decorative Images (Hard Rule)
		if (altTargets.length === 0) {
			addSeo({
				id: 'alt_quality',
				group: 'E. Images & Alt Attributes',
				name: 'Alt Text Quality & Decorative alt=""',
				ruleType: 'hard',
				status: 'neutral',
				scored: false,
				metric: '0 images',
				message: 'Add an image first to verify alt attribute quality.'
			});
		} else {
			var altQualStatus = 'good';
			var altQualIssues = [];
			if (missingAltAttr > 0) {
				altQualStatus = 'bad';
				altQualIssues.push(missingAltAttr + ' image(s) missing alt attribute/description');
			}
			if (rawFileOrPrefixAlts > 0) {
				altQualStatus = 'bad';
				altQualIssues.push(rawFileOrPrefixAlts + ' alt text(s) contain raw filenames, URLs, or "image/photo of" prefixes');
			}
			if (dupAltCount > 0) {
				altQualStatus = altQualStatus === 'bad' ? 'bad' : 'ok';
				altQualIssues.push(dupAltCount + ' duplicate alt text(s) across different images');
			}
			var altQualMsg = altQualIssues.length
				? altQualIssues.join('; ') + '.'
				: 'All informative images have unique, concrete alt descriptions' + (decorativeCount ? ' (' + decorativeCount + ' decorative image(s) cleanly marked alt="")' : '') + '.';
			addSeo({
				id: 'alt_quality',
				group: 'E. Images & Alt Attributes',
				name: 'Alt Text Quality & Decorative alt=""',
				ruleType: 'hard',
				status: altQualStatus,
				metric: nonEmptyAlts.length + ' described' + (decorativeCount ? ' · ' + decorativeCount + ' deco' : ''),
				message: altQualMsg
			});
		}

		// 22. Alt Text Length (11-199 chars, Soft Guideline)
		if (nonEmptyAlts.length > 0) {
			addSeo({
				id: 'alt_length',
				group: 'E. Images & Alt Attributes',
				name: 'Alt Text Length (11–199 chars)',
				ruleType: 'soft',
				status: badLenAlts === 0 ? 'good' : (badLenAlts === 1 && nonEmptyAlts.length > 1 ? 'ok' : 'bad'),
				metric: (nonEmptyAlts.length - badLenAlts) + '/' + nonEmptyAlts.length + ' ok',
				message: badLenAlts === 0
					? 'All ' + nonEmptyAlts.length + ' descriptive alt text(s) fall within 11–199 characters.'
					: badLenAlts + ' alt text(s) are ≤10 or ≥200 characters. Aim for 11–199 clear characters.'
			});
		}

		// 23. Keyphrase Limit in Alt (max 1 per alt, Soft Guideline)
		if (hasKw && nonEmptyAlts.length > 0) {
			var altKwStatus = 'good';
			var altKwMsg = 'No alt attribute exceeds the maximum of 1 focus keyphrase match.';
			if (altKwBad > 0) {
				altKwStatus = 'bad';
				altKwMsg = altKwBad + ' alt attribute(s) repeat the focus keyphrase >2 times. Limit to at most 1 natural match per image.';
			} else if (altKwWarn > 0) {
				altKwStatus = 'ok';
				altKwMsg = altKwWarn + ' alt attribute(s) contain 2 keyphrase matches. Keep to ≤1 match per image.';
			}
			addSeo({
				id: 'alt_kw_limit',
				group: 'E. Images & Alt Attributes',
				name: 'Keyphrase Limit in Alt (≤1 per image)',
				ruleType: 'soft',
				status: altKwStatus,
				metric: altKwBad > 0 ? '>2× stuffed' : (altKwWarn > 0 ? '2× warn' : '≤1× ok'),
				message: altKwMsg
			});
		}

		/* =====================================================================
		 * SECTION 4: Seven Readability Parameters & Anti-AI-Slop Guardrails
		 * =================================================================== */

		var readabilityIndicators = [];
		var sentences = splitSentences(parsed.plainText);
		var lang = detectLanguage(parsed.words);
		var avgWordsPerSentence = sentences.length ? (parsed.wordCount / sentences.length) : 0;
		var readMinutes = parsed.wordCount > 0 ? Math.max(1, Math.round(parsed.wordCount / 220)) : 0;
		var hasMinText = parsed.plainText.length >= 50;

		// R1: Minimum Text Presence (>= 50 chars)
		readabilityIndicators.push({
			id: 'read_min_text',
			name: '1. Minimum Text Presence',
			ruleType: 'soft',
			status: hasMinText ? 'good' : 'bad',
			metric: parsed.plainText.length + ' / 50 chars',
			message: hasMinText
				? 'Draft contains ' + parsed.plainText.length + ' cleaned characters (threshold ≥50 chars).'
				: 'Write at least 50 characters of body copy to activate the remaining 6 readability indicators.'
		});

		if (hasMinText) {
			// R2: Paragraph Length (<= 150 words)
			var longParas = 0;
			var maxParaWords = 0;
			for (var pi = 0; pi < parsed.paragraphs.length; pi++) {
				var pw = tokenizeWords(parsed.paragraphs[pi]).length;
				if (pw > maxParaWords) {
					maxParaWords = pw;
				}
				if (pw > 150) {
					longParas++;
				}
			}
			var paraStatus = 'good';
			var paraMsg = 'All ' + parsed.paragraphs.length + ' paragraph(s) stay within 150 words (longest: ' + maxParaWords + ' words).';
			if (longParas === 1 && maxParaWords <= 200) {
				paraStatus = 'ok';
				paraMsg = '1 paragraph exceeds 150 words (longest: ' + maxParaWords + ' words). Break when ideas shift for mobile scanning.';
			} else if (longParas > 0) {
				paraStatus = 'bad';
				paraMsg = longParas + ' paragraph(s) exceed 150 words (longest: ' + maxParaWords + ' words). Split dense blocks into shorter paragraphs.';
			}
			readabilityIndicators.push({
				id: 'read_paragraph_len',
				name: '2. Paragraph Length (≤150 words)',
				ruleType: 'soft',
				status: paraStatus,
				metric: 'max ' + maxParaWords + 'w',
				message: paraMsg
			});

			// R3: Subheading Distribution (<=300 standard / <=250 cornerstone)
			var sectionLimit = input.cornerstone ? 250 : 300;
			var longSections = 0;
			var maxSection = 0;
			for (var si = 0; si < parsed.sections.length; si++) {
				if (parsed.sections[si] > maxSection) {
					maxSection = parsed.sections[si];
				}
				if (parsed.sections[si] > sectionLimit) {
					longSections++;
				}
			}
			var secStatus = 'good';
			var secMsg = parsed.wordCount <= sectionLimit
				? 'Text is concise (' + parsed.wordCount + ' words) — subheading distribution is balanced.'
				: 'All sections stay within ' + sectionLimit + ' words (longest section: ' + maxSection + ' words).';
			if (longSections > 0) {
				if (isNews && parsed.wordCount <= 450) {
					secStatus = 'ok';
					secMsg = 'Longest section has ' + maxSection + ' words (limit ' + sectionLimit + '). Short breaking news may omit subheadings when concise.';
				} else if (longSections === 1 && maxSection <= sectionLimit + 50) {
					secStatus = 'ok';
					secMsg = '1 section slightly exceeds ' + sectionLimit + ' words (' + maxSection + ' words). Consider adding a helpful H2/H3.';
				} else {
					secStatus = 'bad';
					secMsg = longSections + ' section(s) exceed ' + sectionLimit + ' words (longest: ' + maxSection + ' words). Break long stretches with clear H2/H3 subheadings.';
				}
			}
			readabilityIndicators.push({
				id: 'read_subheading_dist',
				name: '3. Subheading Distribution (≤' + sectionLimit + ' words/section)',
				ruleType: 'soft',
				status: secStatus,
				metric: 'max ' + maxSection + 'w',
				message: secMsg
			});

			// R4: Sentence Length (<=25% >20 words, or <=20% cornerstone)
			var longSentLimitPct = input.cornerstone ? 20 : 25;
			var longSentences = 0;
			for (var sj = 0; sj < sentences.length; sj++) {
				if (tokenizeWords(sentences[sj]).length > 20) {
					longSentences++;
				}
			}
			var longSentPct = sentences.length ? ((longSentences / sentences.length) * 100) : 0;
			var sentStatus = 'good';
			var sentMsg = longSentPct.toFixed(1) + '% of sentences (' + longSentences + '/' + sentences.length + ') exceed 20 words — within the ≤' + longSentLimitPct + '% target.';
			if (longSentPct > longSentLimitPct + 8) {
				sentStatus = 'bad';
				sentMsg = longSentPct.toFixed(1) + '% of sentences (' + longSentences + '/' + sentences.length + ') exceed 20 words (target ≤' + longSentLimitPct + '%). Mix shorter sentences for smoother mobile cadence.';
			} else if (longSentPct > longSentLimitPct) {
				sentStatus = 'ok';
				sentMsg = longSentPct.toFixed(1) + '% of sentences (' + longSentences + '/' + sentences.length + ') exceed 20 words (target ≤' + longSentLimitPct + '%). Trim a few long clauses where natural.';
			}
			readabilityIndicators.push({
				id: 'read_sentence_len',
				name: '4. Sentence Length (≤' + longSentLimitPct + '% over 20 words)',
				ruleType: 'soft',
				status: sentStatus,
				metric: longSentPct.toFixed(1) + '%',
				message: sentMsg
			});

			// R5: Passive Voice (<=10%, flexible for News)
			var passiveCount = 0;
			for (var pv = 0; pv < sentences.length; pv++) {
				var sentStr = sentences[pv];
				var isPassive = EN_PASSIVE_RE.test(sentStr);
				if (!isPassive && lang === 'id') {
					var idTokens = tokenizeWords(sentStr);
					for (var it = 0; it < idTokens.length; it++) {
						var tok = idTokens[it];
						if (tok.length >= 6 && tok.indexOf('di') === 0 && !ID_NON_PASSIVE_DI.has(tok)) {
							isPassive = true;
							break;
						}
					}
				}
				if (isPassive) {
					passiveCount++;
				}
			}
			var passivePct = sentences.length ? ((passiveCount / sentences.length) * 100) : 0;
			var passiveGoodMax = isNews ? 12 : 10;
			var passiveOkMax = isNews ? 18 : 15;
			var passiveStatus = 'good';
			var passiveMsg = passivePct.toFixed(1) + '% passive sentences (' + passiveCount + '/' + sentences.length + ') — within benchmark.';
			if (passivePct > passiveOkMax) {
				passiveStatus = 'bad';
				passiveMsg = passivePct.toFixed(1) + '% passive sentences (' + passiveCount + '/' + sentences.length + '). Rewrite into active voice where clearer' + (isNews ? ' (factual news passives like "was confirmed" remain acceptable).' : '.');
			} else if (passivePct > passiveGoodMax) {
				passiveStatus = 'ok';
				passiveMsg = passivePct.toFixed(1) + '% passive sentences (' + passiveCount + '/' + sentences.length + '). Benchmark ≤10%' + (isNews ? ' — flexible for straight news reporting.' : '.');
			} else if (isNews && passiveCount > 0) {
				passiveMsg += ' (News mode: factual passive constructions remain acceptable.)';
			}
			readabilityIndicators.push({
				id: 'read_passive_voice',
				name: '5. Passive Voice (≤10%' + (isNews ? ', news-flexible' : '') + ')',
				ruleType: 'soft',
				status: passiveStatus,
				metric: passivePct.toFixed(1) + '%',
				message: passiveMsg
			});

			// R6: Transition Words (>=30% on texts >=200 words, with Anti-AI-Slop Guardrail)
			if (parsed.wordCount < 200) {
				readabilityIndicators.push({
					id: 'read_transitions',
					name: '6. Transition Words (≥30% on ≥200w)',
					ruleType: 'soft',
					status: 'neutral',
					scored: false,
					metric: parsed.wordCount + '/200w',
					message: 'Evaluated on texts ≥200 words. Use transitions only when logic requires them — avoid AI-slop padding.'
				});
			} else {
				var transDict = lang === 'id'
					? TRANSITION_PHRASES_ID.concat(TRANSITION_PHRASES_EN)
					: TRANSITION_PHRASES_EN.concat(TRANSITION_PHRASES_ID);
				var transSents = 0;
				var aiClicheCount = 0;
				for (var ts = 0; ts < sentences.length; ts++) {
					var lowSent = ' ' + normalizeLower(sentences[ts]).replace(/[^a-z0-9\u00c0-\u024f\u1e00-\u1eff\s]/g, ' ') + ' ';
					var hasTrans = false;
					for (var td = 0; td < transDict.length; td++) {
						if (lowSent.indexOf(' ' + transDict[td] + ' ') !== -1) {
							hasTrans = true;
							break;
						}
					}
					if (hasTrans) {
						transSents++;
					}
					for (var ac = 0; ac < AI_CLICHE_TRANSITIONS.length; ac++) {
						if (lowSent.indexOf(' ' + AI_CLICHE_TRANSITIONS[ac] + ' ') !== -1) {
							aiClicheCount++;
						}
					}
				}
				var transPct = sentences.length ? ((transSents / sentences.length) * 100) : 0;
				var aiSlopWarn = aiClicheCount >= 4 && sentences.length > 0 && ((aiClicheCount / sentences.length) > 0.18);
				var transStatus = 'good';
				var transMsg = transPct.toFixed(1) + '% of sentences (' + transSents + '/' + sentences.length + ') use natural transitions (target ≥30%).';
				if (aiSlopWarn) {
					transStatus = 'ok';
					transMsg = transPct.toFixed(1) + '% transitions, but detected ' + aiClicheCount + ' heavy formulaic transitions ("moreover/furthermore/selain itu"). Trim mechanical connectors to avoid AI slop.';
				} else if (transPct < 20) {
					transStatus = 'bad';
					transMsg = transPct.toFixed(1) + '% of sentences use transitions (target ≥30%). Connect logical steps naturally — never pad with robotic connectors.';
				} else if (transPct < 30) {
					transStatus = 'ok';
					transMsg = transPct.toFixed(1) + '% of sentences use transitions (target ≥30%). Add logical connectors only where flow improves.';
				}
				readabilityIndicators.push({
					id: 'read_transitions',
					name: '6. Transition Words & Anti-AI-Slop Guardrail',
					ruleType: 'soft',
					status: transStatus,
					metric: transPct.toFixed(1) + '%',
					message: transMsg
				});
			}

			// R7: Consecutive Sentence Starts (avoid >= 3 consecutive identical first words)
			var runs = 0;
			var runWord = '';
			var prevFirst = '';
			var streak = 0;
			for (var cs = 0; cs < sentences.length; cs++) {
				var stoks = tokenizeWords(sentences[cs]);
				var firstWord = stoks.length ? stoks[0] : '';
				if (firstWord && firstWord === prevFirst) {
					streak++;
					if (streak === 3) {
						runs++;
						if (!runWord) {
							runWord = firstWord;
						}
					}
				} else {
					prevFirst = firstWord;
					streak = firstWord ? 1 : 0;
				}
			}
			var consecStatus = runs === 0 ? 'good' : 'bad';
			readabilityIndicators.push({
				id: 'read_consecutive_starts',
				name: '7. Consecutive Sentence Starts',
				ruleType: 'soft',
				status: consecStatus,
				metric: runs === 0 ? '0 runs' : runs + ' run(s)',
				message: runs === 0
					? 'No 3+ consecutive sentences start with the same word.'
					: 'Found ' + runs + ' sequence(s) of ≥3 consecutive sentences starting with the same word (e.g., "' + runWord + '"). Vary sentence openings.'
			});
		}

		/* =====================================================================
		 * SECTION 1 & 5: Schema & News Standards Indicators
		 * =================================================================== */

		var newsIndicators = [];

		// S1: Schema Configuration Alignment
		var recommendedArticle = input.contentFormat === 'guide'
			? 'Article'
			: (input.contentFormat === 'blog' ? 'BlogPosting' : (input.contentFormat === 'news' ? 'NewsArticle' : ''));
		var schemaAligned = schema.articleType === recommendedArticle;
		newsIndicators.push({
			id: 'schema_alignment',
			name: 'Schema Type Alignment',
			ruleType: 'hard',
			status: !cfg.schemaEnabled ? 'ok' : (schemaAligned ? 'good' : 'ok'),
			metric: schema.label,
			message: !cfg.schemaEnabled
				? 'Plugin JSON-LD output is currently disabled or auto-yielding. Selected schema: ' + schema.label + '.'
				: (schemaAligned
					? 'Outputs ' + schema.label + ' matching the selected Content Format.'
					: 'Outputs ' + schema.label + ' (recommended for this format: ' + (recommendedArticle ? schema.pageType + ' + ' + recommendedArticle : schema.pageType + ' with Article = None') + ').')
		});

		// S2: Author Support & Profile (critical for NewsArticle & Article)
		var authorOk = Boolean(cfg.postTypeSupportsAuthor && cfg.authorName);
		newsIndicators.push({
			id: 'schema_author',
			name: 'Author Support & Profile (author.name / author.url)',
			ruleType: isNews ? 'hard' : 'soft',
			status: !schema.articleType ? 'neutral' : (authorOk ? (cfg.authorHasBio ? 'good' : 'ok') : 'bad'),
			scored: Boolean(schema.articleType),
			metric: cfg.authorName || 'missing',
			message: !schema.articleType
				? 'Article schema omitted (Page/Service mode) — author schema not required.'
				: (!cfg.postTypeSupportsAuthor
					? 'Post type "' + (cfg.postType || '') + '" does not declare WordPress "author" support. Enable author support in register_post_type().'
					: (cfg.authorHasBio
						? 'Byline "' + cfg.authorName + '" with author URL and bio ready for structured data.'
						: 'Byline "' + cfg.authorName + '" active, but the author profile bio is empty. Add editorial credentials in Users → Profile.'))
		});

		// S3: ISO 8601 Timestamps & Timezone
		newsIndicators.push({
			id: 'schema_dates',
			name: 'ISO 8601 Publication & Update Dates',
			ruleType: isNews ? 'hard' : 'soft',
			status: cfg.timezone ? 'good' : 'ok',
			scored: Boolean(schema.articleType),
			metric: cfg.timezone || 'UTC',
			message: 'Outputs ISO 8601 datePublished & dateModified with site timezone (' + (cfg.timezone || 'UTC') + '). Update modified dates only for substantive revisions.'
		});

		// S4: Featured Image & Multi-Ratio Readiness (16:9, 4:3, 1:1)
		var featW = input.featuredImage ? (input.featuredImage.width || 0) : 0;
		var featH = input.featuredImage ? (input.featuredImage.height || 0) : 0;
		var ratioLabel = (featW > 0 && featH > 0) ? (featW + '×' + featH + ' (' + (featW / featH).toFixed(2) + ':1)') : 'none';
		var imgNewsStatus = 'good';
		var imgNewsMsg = '';
		if (!hasFeatured) {
			imgNewsStatus = isNews ? 'bad' : 'ok';
			imgNewsMsg = 'No featured image set. Google recommends high-resolution images (≥1200 px wide) and 16:9, 4:3, and 1:1 aspect ratios for News/Article rich results.';
		} else if (featW > 0 && featW < 1200) {
			imgNewsStatus = 'ok';
			imgNewsMsg = 'Featured image is ' + ratioLabel + ' (<1200 px wide). Use ≥1200 px wide imagery for Search & Google Discover (max-image-preview:large) and provide 16:9, 4:3, 1:1 crops.';
		} else {
			imgNewsMsg = 'Featured image ready (' + ratioLabel + '). For NewsArticle rich results, ensure 16:9, 4:3, and 1:1 high-res visuals stay clean of foreign promotional text.';
		}
		newsIndicators.push({
			id: 'schema_image_ratios',
			name: 'Featured Image & Multi-Ratio Guidance (16:9, 4:3, 1:1)',
			ruleType: isNews ? 'hard' : 'soft',
			status: imgNewsStatus,
			scored: Boolean(schema.articleType),
			metric: ratioLabel,
			message: imgNewsMsg
		});

		// S5: Publisher Identity (Organization Name & Logo)
		var pub = cfg.publisher || {};
		var pubHasName = Boolean(pub.name);
		var pubHasLogo = Boolean(pub.logo);
		var pubStatus = (pubHasName && pubHasLogo) ? 'good' : (isNews ? 'bad' : 'ok');
		newsIndicators.push({
			id: 'schema_publisher',
			name: 'Publisher Identity (Organization & Logo)',
			ruleType: isNews ? 'hard' : 'soft',
			status: pubStatus,
			scored: Boolean(schema.articleType),
			metric: pubHasLogo ? (pub.name || 'OK') : 'logo missing',
			message: (pubHasName && pubHasLogo)
				? 'Publisher "' + pub.name + '" (' + (pub.type || 'Organization') + ') and logo URL are configured in Search Appearance.'
				: 'Publisher logo is not set in Search Appearance or Theme Custom Logo. Configure your organization name & logo for complete publisher schema.',
			actionUrl: (!pubHasLogo && pub.settingsUrl) ? pub.settingsUrl : '',
			actionLabel: 'Open Search Appearance Settings'
		});

		// S6: News Sitemap 2-Day / 1,000-Entry Rule (when News mode is active)
		if (isNews) {
			newsIndicators.push({
				id: 'news_sitemap_rule',
				name: 'News Sitemap Rules (≤2 days · ≤1,000 entries)',
				ruleType: 'hard',
				status: 'neutral',
				scored: false,
				metric: 'SOP reminder',
				message: 'If a dedicated Google News Sitemap is enabled, include only articles published within the last 2 days, cap at 1,000 <news:news> URLs per file, and match headline/date/language verbatim.'
			});
		}

		// Aggregate scores
		var seoScore = hasKw ? aggregateScore(seoIndicators) : 0;
		var readScore = hasMinText ? aggregateScore(readabilityIndicators) : 0;

		// Hard Rules summary across SEO + active News checks
		var hardTotal = 0;
		var hardPass = 0;
		var allHardSources = seoIndicators.concat(isNews ? newsIndicators : []);
		for (var hr = 0; hr < allHardSources.length; hr++) {
			var item = allHardSources[hr];
			if (item.ruleType === 'hard' && item.scored !== false && item.status !== 'neutral') {
				hardTotal++;
				if (item.status === 'good') {
					hardPass++;
				}
			}
		}

		return {
			input: input,
			parsed: parsed,
			schema: schema,
			isNews: isNews,
			resolvedTitle: resolvedTitle,
			effectiveDesc: effectiveDesc,
			titlePx: titlePx,
			customDescLen: customDescLen,
			effectiveDescLen: effectiveDescLen,
			previewDateStr: previewDateStr,
			seoIndicators: seoIndicators,
			readabilityIndicators: readabilityIndicators,
			newsIndicators: newsIndicators,
			seoScore: seoScore,
			seoBand: scoreToBand(seoScore, 'No focus'),
			readScore: readScore,
			readBand: scoreToBand(readScore, 'Too short'),
			hardPass: hardPass,
			hardTotal: hardTotal,
			stats: {
				words: parsed.wordCount,
				sentences: sentences.length,
				paragraphs: parsed.paragraphs.length,
				avgWordsPerSentence: avgWordsPerSentence,
				readMinutes: readMinutes,
				headings: parsed.subheadings.length,
				internalLinks: internalLinks.length,
				externalLinks: externalLinks.length,
				images: bodyImages.length + (hasFeatured ? 1 : 0)
			}
		};
	}

	/* -------------------------------------------------------------------------
	 * Safe DOM Rendering
	 * ---------------------------------------------------------------------- */

	function createEl(tag, className, text) {
		var el = document.createElement(tag);
		if (className) {
			el.className = className;
		}
		if (text !== undefined && text !== null) {
			el.textContent = String(text);
		}
		return el;
	}

	function setCardTone(cardEl, tone) {
		if (!cardEl) {
			return;
		}
		cardEl.classList.remove('dtseo-score-card--good', 'dtseo-score-card--ok', 'dtseo-score-card--bad', 'dtseo-score-card--neutral');
		cardEl.classList.add('dtseo-score-card--' + tone);
	}

	function setDotTone(dotEl, tone) {
		if (!dotEl) {
			return;
		}
		dotEl.classList.remove('dtseo-dot--good', 'dtseo-dot--ok', 'dtseo-dot--bad', 'dtseo-dot--neutral');
		dotEl.classList.add('dtseo-dot--' + tone);
	}

	function renderIndicatorRow(ind) {
		var row = createEl('div', 'dtseo-ind-row');
		row.appendChild(createEl('span', 'dtseo-dot dtseo-dot--' + ind.status));

		var body = createEl('div', 'dtseo-ind-body');
		var top = createEl('div', 'dtseo-ind-top');
		top.appendChild(createEl('span', 'dtseo-ind-name', ind.name));

		var ruleTag = createEl(
			'span',
			'dtseo-rule-tag ' + (ind.ruleType === 'hard' ? 'dtseo-rule-tag--hard' : 'dtseo-rule-tag--soft'),
			ind.ruleType === 'hard' ? 'Hard Rule' : 'Soft Guideline'
		);
		top.appendChild(ruleTag);

		if (ind.metric) {
			top.appendChild(createEl('span', 'dtseo-ind-metric', ind.metric));
		}
		body.appendChild(top);

		var msg = createEl('div', 'dtseo-ind-msg', ind.message);
		if (ind.links && ind.links.length) {
			msg.appendChild(document.createTextNode(' '));
			for (var i = 0; i < ind.links.length; i++) {
				var lk = ind.links[i];
				if (i > 0) {
					msg.appendChild(document.createTextNode(', '));
				}
				if (lk.edit_url) {
					var a = createEl('a', '', lk.title);
					a.href = lk.edit_url;
					a.target = '_blank';
					a.rel = 'noopener noreferrer';
					msg.appendChild(a);
				} else {
					msg.appendChild(document.createTextNode(lk.title));
				}
			}
		}
		if (ind.actionUrl && ind.actionLabel) {
			msg.appendChild(document.createTextNode(' '));
			var actLink = createEl('a', '', ind.actionLabel);
			actLink.href = ind.actionUrl;
			actLink.target = '_blank';
			actLink.rel = 'noopener noreferrer';
			msg.appendChild(actLink);
		}
		body.appendChild(msg);
		row.appendChild(body);
		return row;
	}

	function renderAllUI(report) {
		// Hidden score inputs persisted on save
		var hiddenSeo = document.getElementById('digitaluna_technical_seo_assistant_seo_score');
		var hiddenRead = document.getElementById('digitaluna_technical_seo_assistant_readability_score');
		if (hiddenSeo) {
			hiddenSeo.value = String(report.seoScore);
		}
		if (hiddenRead) {
			hiddenRead.value = String(report.readScore);
		}

		// Scoreboard cards + animated SVG rings (circumference = 2 * pi * 15 = 94.25)
		var RING_CIRC = 94.25;
		var seoCard = document.getElementById('dtseo-seo-score-card');
		var seoVal = document.getElementById('dtseo-seo-score-val');
		var seoBand = document.getElementById('dtseo-seo-score-band');
		var seoArc = document.getElementById('dtseo-seo-ring-arc');
		setCardTone(seoCard, report.seoBand.tone);
		if (seoVal) {
			seoVal.textContent = String(report.seoScore);
		}
		if (seoBand) {
			seoBand.textContent = report.seoBand.label;
		}
		if (seoArc) {
			seoArc.setAttribute('stroke-dashoffset', (RING_CIRC * (1 - Math.max(0, Math.min(100, report.seoScore)) / 100)).toFixed(2));
		}

		var readCard = document.getElementById('dtseo-read-score-card');
		var readVal = document.getElementById('dtseo-read-score-val');
		var readBand = document.getElementById('dtseo-read-score-band');
		var readArc = document.getElementById('dtseo-read-ring-arc');
		setCardTone(readCard, report.readBand.tone);
		if (readVal) {
			readVal.textContent = String(report.readScore);
		}
		if (readBand) {
			readBand.textContent = report.readBand.label;
		}
		if (readArc) {
			readArc.setAttribute('stroke-dashoffset', (RING_CIRC * (1 - Math.max(0, Math.min(100, report.readScore)) / 100)).toFixed(2));
		}

		var hardTone = report.hardTotal === 0
			? 'neutral'
			: (report.hardPass === report.hardTotal ? 'good' : (report.hardPass >= report.hardTotal - 2 ? 'ok' : 'bad'));
		var hardCard = document.getElementById('dtseo-hard-rules-card');
		var hardVal = document.getElementById('dtseo-hard-rules-val');
		var hardBand = document.getElementById('dtseo-hard-rules-band');
		setCardTone(hardCard, hardTone);
		if (hardVal) {
			hardVal.textContent = report.hardPass + '/' + report.hardTotal;
		}
		if (hardBand) {
			hardBand.textContent = report.hardPass === report.hardTotal ? 'All passed' : (report.hardTotal - report.hardPass) + ' to fix';
		}

		// Live pulsing issue status pill in Eldora top bar
		var totalBadCount = report.seoIndicators.filter(function (x) { return x.status === 'bad'; }).length
			+ report.readabilityIndicators.filter(function (x) { return x.status === 'bad'; }).length;
		var totalOkCount = report.seoIndicators.filter(function (x) { return x.status === 'ok'; }).length
			+ report.readabilityIndicators.filter(function (x) { return x.status === 'ok'; }).length;
		var liveTone = !report.input.focusKeyphrase
			? 'neutral'
			: (totalBadCount > 0 ? 'bad' : (totalOkCount > 0 ? 'ok' : 'good'));
		setDotTone(document.getElementById('dtseo-live-pulse-dot'), liveTone);
		var liveTextEl = document.getElementById('dtseo-live-issues-text');
		if (liveTextEl) {
			if (!report.input.focusKeyphrase) {
				liveTextEl.textContent = 'Set focus keyphrase';
			} else if (totalBadCount > 0) {
				liveTextEl.textContent = totalBadCount + ' issue(s)';
			} else if (totalOkCount > 0) {
				liveTextEl.textContent = totalOkCount + ' suggestion(s)';
			} else {
				liveTextEl.textContent = 'All clear';
			}
		}

		// Tab dots
		setDotTone(document.getElementById('dtseo-tab-dot-seo'), report.seoBand.tone);
		setDotTone(document.getElementById('dtseo-tab-dot-readability'), report.readBand.tone);
		var newsHasBad = report.newsIndicators.some(function (n) { return n.status === 'bad'; });
		var newsHasOk = report.newsIndicators.some(function (n) { return n.status === 'ok'; });
		setDotTone(document.getElementById('dtseo-tab-dot-schema'), newsHasBad ? 'bad' : (newsHasOk ? 'ok' : 'good'));

		// Quick stats
		var elKw = document.getElementById('dtseo-stat-kw');
		var elWords = document.getElementById('dtseo-stat-words');
		var elHeadings = document.getElementById('dtseo-stat-headings');
		var elLinks = document.getElementById('dtseo-stat-links');
		var elImages = document.getElementById('dtseo-stat-images');
		var elSchema = document.getElementById('dtseo-stat-schema');
		if (elKw) { elKw.textContent = report.input.focusKeyphrase ? ('"' + report.input.focusKeyphrase + '"') : 'No focus keyphrase'; }
		if (elWords) { elWords.textContent = String(report.stats.words); }
		if (elHeadings) { elHeadings.textContent = String(report.stats.headings); }
		if (elLinks) { elLinks.textContent = report.stats.internalLinks + '/' + report.stats.externalLinks; }
		if (elImages) { elImages.textContent = String(report.stats.images); }
		if (elSchema) { elSchema.textContent = report.schema.label; }

		// Advanced accordion status badge
		var advStatus = document.getElementById('dtseo-advanced-status');
		if (advStatus) {
			var nofollowEl = document.getElementById('digitaluna_technical_seo_assistant_seo_nofollow');
			var hasNofollow = Boolean(nofollowEl && nofollowEl.checked);
			var advParts = [];
			if (report.input.noindex) { advParts.push('noindex'); }
			if (hasNofollow) { advParts.push('nofollow'); }
			if (report.input.canonical) { advParts.push('custom canonical'); }
			advStatus.textContent = advParts.length ? advParts.join(' · ') : 'Default (index, follow)';
		}

		// Classic Publish Box indicator
		setDotTone(document.getElementById('dtseo-pub-seo-dot'), report.seoBand.tone);
		setDotTone(document.getElementById('dtseo-pub-read-dot'), report.readBand.tone);
		setDotTone(document.getElementById('dtseo-pub-hard-dot'), hardTone);
		var pubSeoText = document.getElementById('dtseo-pub-seo-text');
		var pubReadText = document.getElementById('dtseo-pub-read-text');
		var pubHardText = document.getElementById('dtseo-pub-hard-text');
		if (pubSeoText) { pubSeoText.textContent = report.seoScore + '/100 (' + report.seoBand.label + ')'; }
		if (pubReadText) { pubReadText.textContent = report.readScore + '/100 (' + report.readBand.label + ')'; }
		if (pubHardText) { pubHardText.textContent = report.hardPass + '/' + report.hardTotal; }

		// Focus keyphrase badge & duplicate hint
		var kwBadge = document.getElementById('dtseo-kw-meta-badge');
		if (kwBadge) {
			kwBadge.classList.remove('dtseo-inline-pill--neutral', 'dtseo-inline-pill--good', 'dtseo-inline-pill--ok', 'dtseo-inline-pill--bad');
			if (!report.input.focusKeyphrase) {
				kwBadge.classList.add('dtseo-inline-pill--neutral');
				kwBadge.textContent = '1–4 meaningful words';
			} else {
				var kwLenItem = report.seoIndicators.find(function (i) { return i.id === 'kw_length'; });
				var kwSpecItem = report.seoIndicators.find(function (i) { return i.id === 'kw_specificity'; });
				var tone = (kwSpecItem && kwSpecItem.status === 'bad') ? 'bad' : (kwLenItem ? kwLenItem.status : 'neutral');
				kwBadge.classList.add('dtseo-inline-pill--' + tone);
				kwBadge.textContent = kwLenItem ? kwLenItem.metric : '';
			}
		}

		var dupHint = document.getElementById('dtseo-kw-dup-status');
		if (dupHint) {
			dupHint.textContent = '';
			dupHint.className = 'dtseo-field-hint';
			if (!report.input.focusKeyphrase) {
				dupHint.textContent = 'Target 1 unique keyphrase per search intent across your site.';
			} else if (state.duplicateLoading) {
				dupHint.textContent = 'Checking sitewide uniqueness...';
			} else if (state.duplicates.length === 0) {
				dupHint.classList.add('dtseo-field-hint--good');
				dupHint.textContent = 'Unique keyphrase — not used by any other post or page.';
			} else {
				dupHint.classList.add('dtseo-field-hint--bad');
				dupHint.appendChild(document.createTextNode('Already used on ' + state.duplicates.length + ' other item(s): '));
				for (var d = 0; d < state.duplicates.length; d++) {
					if (d > 0) {
						dupHint.appendChild(document.createTextNode(', '));
					}
					if (state.duplicates[d].edit_url) {
						var dupLink = createEl('a', '', state.duplicates[d].title);
						dupLink.href = state.duplicates[d].edit_url;
						dupLink.target = '_blank';
						dupLink.rel = 'noopener noreferrer';
						dupHint.appendChild(dupLink);
					} else {
						dupHint.appendChild(document.createTextNode(state.duplicates[d].title));
					}
				}
			}
		}

		// Live SERP Preview
		var serpTitle = document.getElementById('dtseo-serp-title');
		var serpDesc = document.getElementById('dtseo-serp-desc');
		var serpDatePrefix = document.getElementById('dtseo-serp-date-prefix');
		var serpUrl = document.getElementById('dtseo-serp-url');
		if (serpTitle) {
			serpTitle.textContent = report.resolvedTitle || '(Untitled)';
		}
		if (serpDesc) {
			serpDesc.textContent = report.effectiveDesc || 'Add a compelling, factual meta description to improve click-through rate in search results.';
		}
		if (serpDatePrefix) {
			serpDatePrefix.hidden = !report.input.previewDate;
		}
		if (serpUrl) {
			if (report.input.canonical) {
				serpUrl.textContent = report.input.canonical;
			} else if (report.input.slug && cfg.homeUrl && !cfg.isFrontPage) {
				var livePermalink = String(cfg.permalink || (cfg.homeUrl + report.input.slug + '/'));
				if (cfg.initialSlug && cfg.initialSlug !== report.input.slug && livePermalink.indexOf(cfg.initialSlug) !== -1) {
					livePermalink = livePermalink.replace(cfg.initialSlug, report.input.slug);
				} else if (!cfg.initialSlug && livePermalink.indexOf('?p=') === -1) {
					livePermalink = cfg.homeUrl.replace(/\/?$/, '/') + report.input.slug + '/';
				}
				serpUrl.textContent = livePermalink;
			}
		}

		// Title Pixel Meter
		var titleCountEl = document.getElementById('dtseo-title-count');
		var titleMeterEl = document.getElementById('dtseo-title-meter');
		var titlePxItem = report.seoIndicators.find(function (i) { return i.id === 'title_width_px'; });
		var titleTone = titlePxItem ? titlePxItem.status : 'neutral';
		if (titleCountEl) {
			titleCountEl.className = 'dtseo-metabox-count dtseo-metabox-count--' + titleTone;
			titleCountEl.textContent = report.titlePx + ' / 600 px · ' + report.resolvedTitle.length + ' chars';
		}
		if (titleMeterEl) {
			titleMeterEl.className = 'dtseo-meter-fill dtseo-meter-fill--' + titleTone;
			titleMeterEl.style.width = Math.min(100, Math.round((report.titlePx / 600) * 100)) + '%';
		}

		// Description Length Meter
		var descCountEl = document.getElementById('dtseo-desc-count');
		var descMeterEl = document.getElementById('dtseo-desc-meter');
		var descLenItem = report.seoIndicators.find(function (i) { return i.id === 'meta_desc_length'; });
		var descTone = descLenItem ? descLenItem.status : 'neutral';
		if (descCountEl) {
			descCountEl.className = 'dtseo-metabox-count dtseo-metabox-count--' + descTone;
			descCountEl.textContent = report.input.previewDate
				? (report.customDescLen + ' + ' + report.previewDateStr.length + ' + 3 = ' + report.effectiveDescLen + '/156 chars')
				: (report.customDescLen + ' / 156 chars');
		}
		if (descMeterEl) {
			descMeterEl.className = 'dtseo-meter-fill dtseo-meter-fill--' + descTone;
			descMeterEl.style.width = Math.min(100, Math.round((report.effectiveDescLen / 156) * 100)) + '%';
		}

		// Render SEO Indicators grouped by SOP Sections A-E inside lightweight collapsible <details>
		var seoContainer = document.getElementById('dtseo-seo-indicators');
		var seoSummary = document.getElementById('dtseo-seo-counts-summary');
		if (seoContainer) {
			seoContainer.textContent = '';
			var badCnt = 0, okCnt = 0, goodCnt = 0;
			var filtered = report.seoIndicators.filter(function (ind) {
				if (ind.status === 'bad') { badCnt++; }
				else if (ind.status === 'ok') { okCnt++; }
				else if (ind.status === 'good') { goodCnt++; }

				if (state.filter === 'issues') { return ind.status === 'bad' || ind.status === 'ok'; }
				if (state.filter === 'hard') { return ind.ruleType === 'hard'; }
				if (state.filter === 'soft') { return ind.ruleType === 'soft'; }
				if (state.filter === 'good') { return ind.status === 'good'; }
				return true;
			});

			if (seoSummary) {
				seoSummary.textContent = goodCnt + ' Good · ' + okCnt + ' OK · ' + badCnt + ' Needs improvement';
			}

			if (!filtered.length) {
				seoContainer.appendChild(createEl('div', 'dtseo-empty-filter', 'No indicators match the active filter.'));
			} else {
				var groupsOrder = [];
				var groupsMap = {};
				for (var fi = 0; fi < filtered.length; fi++) {
					var g = filtered[fi].group || 'General';
					if (!groupsMap[g]) {
						groupsMap[g] = [];
						groupsOrder.push(g);
					}
					groupsMap[g].push(filtered[fi]);
				}

				for (var gi = 0; gi < groupsOrder.length; gi++) {
					var gName = groupsOrder[gi];
					var gItems = groupsMap[gName];
					var gBad = gItems.filter(function (x) { return x.status === 'bad'; }).length;
					var gOk = gItems.filter(function (x) { return x.status === 'ok'; }).length;
					var gGood = gItems.filter(function (x) { return x.status === 'good'; }).length;

					var gWrap = createEl('details', 'dtseo-ind-group');
					var shouldOpen = state.allGroupsExpanded
						|| state.filter !== 'all'
						|| (Object.prototype.hasOwnProperty.call(state.groupOpenState, gName)
							? state.groupOpenState[gName]
							: (gBad > 0 || gOk > 0));
					if (shouldOpen) {
						gWrap.open = true;
					}
					(function (groupKey, detailsEl) {
						detailsEl.addEventListener('toggle', function () {
							state.groupOpenState[groupKey] = detailsEl.open;
						});
					})(gName, gWrap);

					var gHead = createEl('summary', 'dtseo-ind-group-head');
					var gTitleWrap = createEl('span', 'dtseo-ind-group-title');
					gTitleWrap.appendChild(createEl('span', 'dtseo-ind-caret', '▸'));
					gTitleWrap.appendChild(createEl('span', '', gName));
					gHead.appendChild(gTitleWrap);

					var gCounts = createEl('span', 'dtseo-ind-group-counts');
					if (gBad) { gCounts.appendChild(createEl('span', 'dtseo-cnt--bad', gBad + ' problem')); }
					if (gOk) { gCounts.appendChild(createEl('span', 'dtseo-cnt--ok', gOk + ' OK')); }
					if (gGood) { gCounts.appendChild(createEl('span', 'dtseo-cnt--good', gGood + ' good')); }
					gHead.appendChild(gCounts);
					gWrap.appendChild(gHead);

					var gList = createEl('div', 'dtseo-ind-list');
					for (var ii = 0; ii < gItems.length; ii++) {
						gList.appendChild(renderIndicatorRow(gItems[ii]));
					}
					gWrap.appendChild(gList);
					seoContainer.appendChild(gWrap);
				}
			}
		}

		// Render Readability Stats & 7 Indicators
		var rsWords = document.getElementById('dtseo-rstat-words');
		var rsSents = document.getElementById('dtseo-rstat-sentences');
		var rsParas = document.getElementById('dtseo-rstat-paragraphs');
		var rsAvg = document.getElementById('dtseo-rstat-avg-sent');
		var rsTime = document.getElementById('dtseo-rstat-readtime');
		if (rsWords) { rsWords.textContent = String(report.stats.words); }
		if (rsSents) { rsSents.textContent = String(report.stats.sentences); }
		if (rsParas) { rsParas.textContent = String(report.stats.paragraphs); }
		if (rsAvg) { rsAvg.textContent = report.stats.avgWordsPerSentence ? report.stats.avgWordsPerSentence.toFixed(1) : '0'; }
		if (rsTime) { rsTime.textContent = report.stats.readMinutes + 'm'; }

		var readContainer = document.getElementById('dtseo-readability-indicators');
		var readSummary = document.getElementById('dtseo-read-counts-summary');
		if (readContainer) {
			readContainer.textContent = '';
			var rGood = 0, rOk = 0, rBad = 0;
			for (var ri = 0; ri < report.readabilityIndicators.length; ri++) {
				var rItem = report.readabilityIndicators[ri];
				if (rItem.status === 'good') { rGood++; }
				else if (rItem.status === 'ok') { rOk++; }
				else if (rItem.status === 'bad') { rBad++; }
				readContainer.appendChild(renderIndicatorRow(rItem));
			}
			if (readSummary) {
				readSummary.textContent = rGood + ' Good · ' + rOk + ' OK · ' + rBad + ' Needs improvement';
			}
		}

		// Render Schema @graph Preview Bar & News Verification Indicators
		var schemaBar = document.getElementById('dtseo-schema-graph-preview');
		if (schemaBar) {
			schemaBar.textContent = '';
			schemaBar.appendChild(createEl('strong', '', 'Active @graph nodes:'));
			var breadcrumbsOn = cfg.breadcrumbsEnabled !== false;
			var nodes = [
				(cfg.publisher && cfg.publisher.type) || 'Organization',
				'WebSite',
				report.schema.pageType
			];
			if (breadcrumbsOn && !cfg.isFrontPage) {
				nodes.push('BreadcrumbList');
			}
			if (report.schema.articleType) {
				nodes.push(report.schema.articleType === 'BlogPosting' ? '["Article", "BlogPosting"]' : report.schema.articleType);
			}
			for (var ni = 0; ni < nodes.length; ni++) {
				schemaBar.appendChild(createEl('span', 'dtseo-schema-node', nodes[ni]));
			}
			if (!breadcrumbsOn) {
				schemaBar.appendChild(createEl('span', 'dtseo-schema-node dtseo-schema-node--muted', 'Breadcrumbs disabled'));
			}
			if (!report.schema.articleType) {
				schemaBar.appendChild(createEl('span', 'dtseo-schema-node dtseo-schema-node--muted', 'Article omitted'));
			}
		}

		var newsContainer = document.getElementById('dtseo-news-indicators');
		var newsSummary = document.getElementById('dtseo-news-counts-summary');
		if (newsContainer) {
			newsContainer.textContent = '';
			var nGood = 0, nOk = 0, nBad = 0;
			for (var nIdx = 0; nIdx < report.newsIndicators.length; nIdx++) {
				var nItem = report.newsIndicators[nIdx];
				if (nItem.status === 'good') { nGood++; }
				else if (nItem.status === 'ok') { nOk++; }
				else if (nItem.status === 'bad') { nBad++; }
				newsContainer.appendChild(renderIndicatorRow(nItem));
			}
			if (newsSummary) {
				newsSummary.textContent = (report.isNews ? 'News mode active · ' : '') + nGood + ' Good · ' + nOk + ' OK · ' + nBad + ' Problem';
			}
		}

		// Render Outline & Pre-Publish Checklist
		var outlineObj = OUTLINES[report.input.contentFormat] || OUTLINES.guide;
		var outlineHeading = document.getElementById('dtseo-outline-heading');
		var outlinePre = document.getElementById('dtseo-outline-content');
		if (outlineHeading) { outlineHeading.textContent = outlineObj.title; }
		if (outlinePre) { outlinePre.textContent = outlineObj.text; }

		renderChecklist(report);
		notifyListeners(report);
	}

	function getIndicatorStatus(list, id) {
		for (var i = 0; i < list.length; i++) {
			if (list[i].id === id) {
				return list[i].status;
			}
		}
		return 'neutral';
	}

	function renderChecklist(report) {
		var container = document.getElementById('dtseo-prepublish-checklist');
		if (!container) {
			return;
		}
		container.textContent = '';

		var items = [
			{
				section: 'Pre-Publish Technical & Editorial Checks',
				list: [
					{ id: 'cl_opening', label: 'Opening directly answers the reader\'s core question or delivers the 5W+1H lead.', manual: true },
					{ id: 'cl_h1', label: 'Exactly 1 prominent H1; H2/H3 subheadings are logical and scannable.', auto: getIndicatorStatus(report.seoIndicators, 'single_h1') },
					{ id: 'cl_title_meta', label: '<title>, slug, and <meta name="description"> are unique, accurate, and free of keyword stuffing.', auto: (getIndicatorStatus(report.seoIndicators, 'title_unique') === 'good' && getIndicatorStatus(report.seoIndicators, 'meta_desc_quality') === 'good') ? 'good' : 'ok' },
					{ id: 'cl_facts', label: 'All figures, names, dates, and quotes are verified and linked to primary sources.', manual: true },
					{ id: 'cl_int_links', label: 'Internal links are topically relevant with natural grammar and descriptive anchor text.', auto: getIndicatorStatus(report.seoIndicators, 'internal_links') },
					{ id: 'cl_images', label: 'All images use HTML <img>, descriptive filenames, and concrete alt text (or alt="" for decorative visuals).', auto: (getIndicatorStatus(report.seoIndicators, 'html_image_standard') === 'good' && getIndicatorStatus(report.seoIndicators, 'alt_quality') === 'good') ? 'good' : 'bad' },
					{ id: 'cl_schema', label: 'Page type and Article type in the Schema panel match the actual content.', auto: getIndicatorStatus(report.newsIndicators, 'schema_alignment') },
					{ id: 'cl_guardrail', label: 'Automated SEO & readability warnings reviewed without adding filler or harming natural prose.', manual: true }
				]
			}
		];

		if (report.isNews) {
			items.push({
				section: 'News-Specific Additions',
				list: [
					{ id: 'cl_news_hl', label: 'Headline is factual and the lead states the most important confirmed facts (5W+1H).', auto: getIndicatorStatus(report.seoIndicators, 'news_headline') },
					{ id: 'cl_news_sources', label: 'Claims, data, and quotes are traceable via clickable primary source links.', auto: getIndicatorStatus(report.seoIndicators, 'external_links') },
					{ id: 'cl_news_author', label: 'Author byline, real author profile, publisher identity, and contact/address details are visible.', auto: getIndicatorStatus(report.newsIndicators, 'schema_author') },
					{ id: 'cl_news_sponsor', label: 'Sponsored or promotional material is clearly disclosed.', manual: true },
					{ id: 'cl_news_images', label: 'Multi-ratio images (16:9, 4:3, 1:1) supplied; if using News Sitemap, entries are ≤2 days old & ≤1,000 per file.', auto: getIndicatorStatus(report.newsIndicators, 'schema_image_ratios') }
				]
			});
		}

		for (var s = 0; s < items.length; s++) {
			container.appendChild(createEl('div', 'dtseo-cl-section', items[s].section));
			for (var j = 0; j < items[s].list.length; j++) {
				var entry = items[s].list[j];
				var row = createEl('label', 'dtseo-cl-item');
				var cb = document.createElement('input');
				cb.type = 'checkbox';
				if (entry.manual) {
					cb.checked = Boolean(state.manualChecklist[entry.id]);
					(function (key, checkbox) {
						checkbox.addEventListener('change', function () {
							state.manualChecklist[key] = checkbox.checked;
						});
					})(entry.id, cb);
				} else {
					cb.checked = entry.auto === 'good';
					cb.disabled = true;
				}
				row.appendChild(cb);
				row.appendChild(createEl('span', '', entry.label));

				var badgeClass = 'dtseo-cl-badge ';
				var badgeText = 'Manual';
				if (entry.manual) {
					badgeClass += 'dtseo-cl-badge--manual';
				} else if (entry.auto === 'good') {
					badgeClass += 'dtseo-cl-badge--auto-pass';
					badgeText = 'Auto Pass';
				} else if (entry.auto === 'ok') {
					badgeClass += 'dtseo-cl-badge--auto-warn';
					badgeText = 'Review';
				} else {
					badgeClass += 'dtseo-cl-badge--auto-fail';
					badgeText = 'Needs Fix';
				}
				row.appendChild(createEl('span', badgeClass, badgeText));
				container.appendChild(row);
			}
		}
	}

	/* -------------------------------------------------------------------------
	 * Live Duplicate Focus Keyphrase AJAX Check (nonce-protected admin-ajax)
	 * ---------------------------------------------------------------------- */

	var dupTimer = null;

	function scheduleDuplicateCheck(keyphrase) {
		var norm = normalizeLower(keyphrase);
		if (norm === state.duplicateQueryKey) {
			return;
		}
		state.duplicateQueryKey = norm;

		if (dupTimer) {
			clearTimeout(dupTimer);
		}
		if (!norm || !cfg.ajaxUrl || !cfg.nonce) {
			state.duplicates = [];
			state.duplicateLoading = false;
			return;
		}

		state.duplicateLoading = true;
		dupTimer = setTimeout(function () {
			var body = new URLSearchParams();
			body.append('action', 'digitaluna_technical_seo_assistant_check_keyphrase');
			body.append('nonce', cfg.nonce);
			body.append('post_id', String(cfg.postId || 0));
			body.append('keyphrase', keyphrase);

			fetch(cfg.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
				body: body.toString()
			})
				.then(function (res) { return res.json(); })
				.then(function (json) {
					if (normalizeLower(keyphrase) !== state.duplicateQueryKey) {
						return;
					}
					state.duplicateLoading = false;
					state.duplicates = (json && json.success && json.data && Array.isArray(json.data.duplicates))
						? json.data.duplicates
						: [];
					triggerAnalysis(true);
				})
				.catch(function () {
					state.duplicateLoading = false;
					triggerAnalysis(true);
				});
		}, 500);
	}

	/* -------------------------------------------------------------------------
	 * Debounced Scheduler & Event Wiring
	 * ---------------------------------------------------------------------- */

	var analyzeTimer = null;

	function computeFingerprint(input) {
		return [
			input.postTitle,
			input.contentHtml.length,
			input.contentHtml.slice(0, 120),
			input.contentHtml.slice(-120),
			input.slug,
			input.excerpt,
			input.featuredImage ? input.featuredImage.id : 0,
			input.featuredImage ? input.featuredImage.alt : '',
			input.seoTitleRaw,
			input.seoDescRaw,
			input.focusKeyphrase,
			input.contentFormat,
			input.schemaPageType,
			input.schemaArticleType,
			input.cornerstone ? '1' : '0',
			input.previewDate ? '1' : '0',
			input.canonical,
			input.noindex ? '1' : '0',
			state.filter,
			state.duplicateLoading ? 'L' : String(state.duplicates.length)
		].join('|');
	}

	function triggerAnalysis(force) {
		var root = document.getElementById('dtseo-metabox-root');
		if (!root) {
			return;
		}
		var input = getLiveEditorData();
		var fp = computeFingerprint(input);
		if (!force && fp === state.lastFingerprint) {
			return;
		}
		state.lastFingerprint = fp;
		var report = runAnalysis(input);
		renderAllUI(report);
	}

	function scheduleAnalysis(force) {
		if (analyzeTimer) {
			clearTimeout(analyzeTimer);
		}
		analyzeTimer = setTimeout(function () {
			triggerAnalysis(Boolean(force));
		}, 180);
	}

	function initTabsAndControls() {
		var root = document.getElementById('dtseo-metabox-root');
		if (!root) {
			return;
		}

		// Expand/Collapse main Eldora drawer (collapsed by default for lightweight footprint)
		var savedExpand = false;
		try {
			savedExpand = window.localStorage.getItem('dtseo_mb_expanded') === '1';
		} catch (e) {
			savedExpand = false;
		}
		setExpanded(savedExpand, false);

		var expandBtn = document.getElementById('dtseo-expand-toggle');
		if (expandBtn) {
			expandBtn.addEventListener('click', function () {
				setExpanded(!state.expanded, true);
			});
		}

		// Expand all / Collapse all indicator group accordions
		var toggleGroupsBtn = document.getElementById('dtseo-toggle-all-groups');
		if (toggleGroupsBtn) {
			toggleGroupsBtn.addEventListener('click', function () {
				state.allGroupsExpanded = !state.allGroupsExpanded;
				state.groupOpenState = {};
				toggleGroupsBtn.textContent = state.allGroupsExpanded ? 'Collapse all' : 'Expand all';
				var detailsList = root.querySelectorAll('#dtseo-seo-indicators details.dtseo-ind-group');
				for (var dg = 0; dg < detailsList.length; dg++) {
					detailsList[dg].open = state.allGroupsExpanded;
				}
			});
		}

		// Tab navigation
		var tabs = root.querySelectorAll('[data-dtseo-tab]');
		var panels = root.querySelectorAll('[data-dtseo-panel]');
		for (var i = 0; i < tabs.length; i++) {
			tabs[i].addEventListener('click', function () {
				var target = this.getAttribute('data-dtseo-tab');
				for (var t = 0; t < tabs.length; t++) {
					var active = tabs[t].getAttribute('data-dtseo-tab') === target;
					tabs[t].classList.toggle('is-active', active);
					tabs[t].setAttribute('aria-selected', active ? 'true' : 'false');
				}
				for (var p = 0; p < panels.length; p++) {
					var pActive = panels[p].getAttribute('data-dtseo-panel') === target;
					panels[p].classList.toggle('is-active', pActive);
					panels[p].hidden = !pActive;
				}
			});
		}

		// Device preview toggle
		var previewBox = document.getElementById('dtseo-serp-preview-box');
		var deviceBtns = root.querySelectorAll('[data-dtseo-device]');
		for (var d = 0; d < deviceBtns.length; d++) {
			deviceBtns[d].addEventListener('click', function () {
				state.device = this.getAttribute('data-dtseo-device');
				for (var b = 0; b < deviceBtns.length; b++) {
					deviceBtns[b].classList.toggle('is-active', deviceBtns[b] === this);
				}
				if (previewBox) {
					previewBox.classList.toggle('is-mobile', state.device === 'mobile');
				}
			});
		}

		// Indicator filters
		var filterBtns = root.querySelectorAll('[data-dtseo-filter]');
		for (var f = 0; f < filterBtns.length; f++) {
			filterBtns[f].addEventListener('click', function () {
				state.filter = this.getAttribute('data-dtseo-filter') || 'all';
				for (var fb = 0; fb < filterBtns.length; fb++) {
					filterBtns[fb].classList.toggle('is-active', filterBtns[fb] === this);
				}
				triggerAnalysis(true);
			});
		}

		// Metabox inputs
		var watchIds = [
			'digitaluna_technical_seo_assistant_seo_title',
			'digitaluna_technical_seo_assistant_seo_desc',
			'digitaluna_technical_seo_assistant_seo_canonical',
			'digitaluna_technical_seo_assistant_seo_noindex',
			'digitaluna_technical_seo_assistant_seo_nofollow',
			'digitaluna_technical_seo_assistant_focus_keyphrase',
			'digitaluna_technical_seo_assistant_content_format',
			'digitaluna_technical_seo_assistant_schema_page_type',
			'digitaluna_technical_seo_assistant_schema_article_type',
			'digitaluna_technical_seo_assistant_cornerstone',
			'digitaluna_technical_seo_assistant_preview_date'
		];
		for (var w = 0; w < watchIds.length; w++) {
			var el = document.getElementById(watchIds[w]);
			if (!el) {
				continue;
			}
			el.addEventListener('input', function () {
				if (this.id === 'digitaluna_technical_seo_assistant_focus_keyphrase') {
					scheduleDuplicateCheck(this.value);
				}
				scheduleAnalysis(true);
			});
			el.addEventListener('change', function () {
				if (this.id === 'digitaluna_technical_seo_assistant_focus_keyphrase') {
					scheduleDuplicateCheck(this.value);
				}
				scheduleAnalysis(true);
			});
		}

		// Initialize duplicate keyphrase query key from initial value
		var initKwEl = document.getElementById('digitaluna_technical_seo_assistant_focus_keyphrase');
		if (initKwEl) {
			state.duplicateQueryKey = normalizeLower(initKwEl.value);
		}

		// Apply Recommended Schema button
		var applySchemaBtn = document.getElementById('dtseo-apply-recommended-schema');
		if (applySchemaBtn) {
			applySchemaBtn.addEventListener('click', function () {
				var fmtEl = document.getElementById('digitaluna_technical_seo_assistant_content_format');
				var pgEl = document.getElementById('digitaluna_technical_seo_assistant_schema_page_type');
				var artEl = document.getElementById('digitaluna_technical_seo_assistant_schema_article_type');
				var fmt = fmtEl ? fmtEl.value : 'guide';
				if (pgEl) {
					pgEl.value = 'WebPage';
				}
				if (artEl) {
					if (fmt === 'guide') { artEl.value = 'Article'; }
					else if (fmt === 'blog') { artEl.value = 'BlogPosting'; }
					else if (fmt === 'news') { artEl.value = 'NewsArticle'; }
					else { artEl.value = 'none'; }
				}
				triggerAnalysis(true);
			});
		}

		// Copy Outline button
		var copyBtn = document.getElementById('dtseo-copy-outline-btn');
		if (copyBtn) {
			copyBtn.addEventListener('click', function () {
				var pre = document.getElementById('dtseo-outline-content');
				var txt = pre ? pre.textContent : '';
				if (!txt) {
					return;
				}
				var originalLabel = copyBtn.textContent;
				var onCopied = function () {
					copyBtn.textContent = 'Copied!';
					setTimeout(function () { copyBtn.textContent = originalLabel; }, 1600);
				};
				if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
					navigator.clipboard.writeText(txt).then(onCopied).catch(function () {});
				} else {
					var ta = document.createElement('textarea');
					ta.value = txt;
					document.body.appendChild(ta);
					ta.select();
					try {
						document.execCommand('copy');
						onCopied();
					} catch (e) {}
					ta.remove();
				}
			});
		}
	}

	function attachEditorListeners() {
		// Block Editor (Gutenberg) subscription
		if (window.wp && window.wp.data && typeof window.wp.data.subscribe === 'function' && getGutenbergEditor()) {
			window.wp.data.subscribe(function () {
				scheduleAnalysis(false);
			});
			return;
		}

		// Classic Editor listeners
		var classicIds = ['title', 'content', 'excerpt', 'post_name'];
		for (var i = 0; i < classicIds.length; i++) {
			var el = document.getElementById(classicIds[i]);
			if (el) {
				el.addEventListener('input', function () { scheduleAnalysis(false); });
				el.addEventListener('change', function () { scheduleAnalysis(false); });
			}
		}

		var slugBox = document.getElementById('edit-slug-box');
		if (slugBox && typeof MutationObserver === 'function') {
			new MutationObserver(function () { scheduleAnalysis(false); }).observe(slugBox, {
				childList: true,
				subtree: true,
				characterData: true
			});
		}

		var thumbBox = document.getElementById('postimagediv');
		if (thumbBox && typeof MutationObserver === 'function') {
			new MutationObserver(function () { scheduleAnalysis(false); }).observe(thumbBox, {
				childList: true,
				subtree: true
			});
		}

		// TinyMCE binding (retry briefly in case TinyMCE initializes asynchronously)
		var mceAttempts = 0;
		function bindTinyMce() {
			if (window.tinymce && typeof window.tinymce.get === 'function') {
				var ed = window.tinymce.get('content');
				if (ed && !ed._dtseoBound) {
					ed._dtseoBound = true;
					ed.on('keyup change SetContent NodeChange', function () {
						scheduleAnalysis(false);
					});
					scheduleAnalysis(true);
					return;
				}
			}
			if (mceAttempts < 20) {
				mceAttempts++;
				setTimeout(bindTinyMce, 400);
			}
		}
		bindTinyMce();
	}

	/* -------------------------------------------------------------------------
	 * Optional Block Editor (Gutenberg) Document Sidebar Summary Panel
	 * Pure wp.element.createElement — zero build step required.
	 * ---------------------------------------------------------------------- */

	var gutenbergRegistered = false;

	function registerGutenbergSidebarPanel() {
		if (gutenbergRegistered || !window.wp || !window.wp.plugins || !window.wp.element) {
			return;
		}
		var Panel = (window.wp.editor && window.wp.editor.PluginDocumentSettingPanel)
			|| (window.wp.editPost && window.wp.editPost.PluginDocumentSettingPanel);
		if (!Panel || typeof window.wp.plugins.registerPlugin !== 'function') {
			return;
		}

		var el = window.wp.element.createElement;
		var useState = window.wp.element.useState;
		var useEffect = window.wp.element.useEffect;

		function SidebarSummary() {
			var pair = useState(state.lastReport);
			var report = pair[0];
			var setReport = pair[1];

			useEffect(function () {
				var fn = function (next) { setReport(next); };
				state.listeners.push(fn);
				if (state.lastReport) {
					setReport(state.lastReport);
				}
				return function () {
					var idx = state.listeners.indexOf(fn);
					if (idx !== -1) {
						state.listeners.splice(idx, 1);
					}
				};
			}, []);

			var seoTone = report ? report.seoBand.tone : 'neutral';
			var readTone = report ? report.readBand.tone : 'neutral';
			var hardTone = !report || report.hardTotal === 0
				? 'neutral'
				: (report.hardPass === report.hardTotal ? 'good' : (report.hardPass >= report.hardTotal - 2 ? 'ok' : 'bad'));

			return el(
				Panel,
				{
					name: 'dtseo-editor-indicators-panel',
					title: 'Digitaluna SEO & Readability',
					className: 'dtseo-gb-setting-panel'
				},
				el(
					'div',
					{ className: 'dtseo-gb-panel' },
					el(
						'div',
						{ className: 'dtseo-gb-row' },
						el('span', { className: 'dtseo-gb-left' },
							el('span', { className: 'dtseo-dot dtseo-dot--' + seoTone }),
							'SEO Score'
						),
						el('span', { className: 'dtseo-gb-val dtseo-gb-val--' + seoTone },
							report ? (report.seoScore + '/100 · ' + report.seoBand.label) : 'Analyzing…'
						)
					),
					el(
						'div',
						{ className: 'dtseo-gb-row' },
						el('span', { className: 'dtseo-gb-left' },
							el('span', { className: 'dtseo-dot dtseo-dot--' + readTone }),
							'Readability'
						),
						el('span', { className: 'dtseo-gb-val dtseo-gb-val--' + readTone },
							report ? (report.readScore + '/100 · ' + report.readBand.label) : 'Analyzing…'
						)
					),
					el(
						'div',
						{ className: 'dtseo-gb-row' },
						el('span', { className: 'dtseo-gb-left' },
							el('span', { className: 'dtseo-dot dtseo-dot--' + hardTone }),
							'Hard Rules'
						),
						el('span', { className: 'dtseo-gb-val dtseo-gb-val--' + hardTone },
							report ? (report.hardPass + '/' + report.hardTotal) : '—'
						)
					),
					report ? el(
						'div',
						{ className: 'dtseo-gb-meta' },
						'Schema: ' + report.schema.label + ' · ' + report.stats.words + ' words' + (report.input.focusKeyphrase ? (' · Focus: "' + report.input.focusKeyphrase + '"') : '')
					) : null,
					el(
						'button',
						{
							type: 'button',
							className: 'components-button is-secondary dtseo-gb-jump',
							onClick: function () {
								setExpanded(true, true);
								var box = document.getElementById('digitaluna_technical_seo_assistant_seo_metabox');
								if (box && typeof box.scrollIntoView === 'function') {
									box.scrollIntoView({ behavior: 'smooth', block: 'start' });
								}
							}
						},
						'Open Full SEO Panel'
					)
				)
			);
		}

		try {
			window.wp.plugins.registerPlugin('digitaluna-technical-seo-assistant-indicators', {
				render: SidebarSummary
			});
			gutenbergRegistered = true;
		} catch (e) {
			// Ignore duplicate registration if re-evaluated.
		}
	}

	function boot() {
		initTabsAndControls();
		attachEditorListeners();
		registerGutenbergSidebarPanel();
		triggerAnalysis(true);
	}

	registerGutenbergSidebarPanel();

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot, { once: true });
	} else {
		boot();
	}
})();
