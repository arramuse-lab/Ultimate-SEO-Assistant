<?php
/**
 * Post & Page Editor SEO, Readability & Schema Indicators Metabox view.
 *
 * Lightweight, expandable Eldora-inspired UI:
 * - Compact Live Indicator Bar by default (SEO ring, Readability ring, Hard Rules, Schema & Issues)
 * - Smooth Expand/Collapse drawer keeping all form inputs active on save
 * - Progressive collapsible indicator groups (groups with issues expand automatically)
 *
 * @package Digitaluna_Technical_SEO_Assistant
 */

defined( 'ABSPATH' ) || exit;

return static function ( array $dtseo_mb ) {
	$dtseo_is_active        = ! empty( $dtseo_mb['is_active'] );
	$dtseo_seo_title        = (string) ( $dtseo_mb['seo_title'] ?? '' );
	$dtseo_seo_desc         = (string) ( $dtseo_mb['seo_desc'] ?? '' );
	$dtseo_seo_canonical    = (string) ( $dtseo_mb['seo_canonical'] ?? '' );
	$dtseo_seo_noindex      = ! empty( $dtseo_mb['seo_noindex'] );
	$dtseo_seo_nofollow     = ! empty( $dtseo_mb['seo_nofollow'] );
	$dtseo_focus_keyphrase  = (string) ( $dtseo_mb['focus_keyphrase'] ?? '' );
	$dtseo_content_format   = (string) ( $dtseo_mb['content_format'] ?? 'guide' );
	$dtseo_schema_page_type = (string) ( $dtseo_mb['schema_page_type'] ?? 'auto' );
	$dtseo_schema_article   = (string) ( $dtseo_mb['schema_article_type'] ?? 'auto' );
	$dtseo_cornerstone      = ! empty( $dtseo_mb['cornerstone'] );
	$dtseo_preview_date     = ! empty( $dtseo_mb['preview_date'] );
	$dtseo_preview_date_str = (string) ( $dtseo_mb['preview_date_str'] ?? '' );
	$dtseo_preview_title    = (string) ( $dtseo_mb['preview_title'] ?? '' );
	$dtseo_preview_desc     = (string) ( $dtseo_mb['preview_desc'] ?? '' );
	$dtseo_permalink        = (string) ( $dtseo_mb['permalink'] ?? '' );
	$dtseo_saved_seo_score  = (int) ( $dtseo_mb['saved_seo_score'] ?? 0 );
	$dtseo_saved_read_score = (int) ( $dtseo_mb['saved_readability_score'] ?? 0 );
	$dtseo_title_len        = function_exists( 'mb_strlen' ) ? mb_strlen( $dtseo_seo_title, 'UTF-8' ) : strlen( $dtseo_seo_title );
	$dtseo_desc_len         = function_exists( 'mb_strlen' ) ? mb_strlen( $dtseo_seo_desc, 'UTF-8' ) : strlen( $dtseo_seo_desc );
	?>
	<div class="dtseo-metabox" id="dtseo-metabox-root" data-expanded="false">
		<?php if ( ! $dtseo_is_active ) : ?>
			<div class="dtseo-metabox-notice">
				<?php esc_html_e( 'Note: Digitaluna Technical SEO Assistant frontend Search Appearance output is currently paused (disabled or auto-yielding to another active SEO plugin). Live editor indicators remain active as editorial guidance.', 'digitaluna-technical-seo-assistant' ); ?>
			</div>
		<?php endif; ?>

		<input type="hidden" id="digitaluna_technical_seo_assistant_seo_score" name="digitaluna_technical_seo_assistant_seo_score" value="<?php echo esc_attr( (string) $dtseo_saved_seo_score ); ?>">
		<input type="hidden" id="digitaluna_technical_seo_assistant_readability_score" name="digitaluna_technical_seo_assistant_readability_score" value="<?php echo esc_attr( (string) $dtseo_saved_read_score ); ?>">

		<!-- Compact Eldora-style Expandable Live Scoreboard Bar -->
		<div class="dtseo-mb-scoreboard dtseo-eldora-frame" aria-live="polite">
			<span class="dtseo-corner-plus dtseo-corner-plus--tl" aria-hidden="true">+</span>
			<span class="dtseo-corner-plus dtseo-corner-plus--tr" aria-hidden="true">+</span>
			<span class="dtseo-corner-plus dtseo-corner-plus--bl" aria-hidden="true">+</span>
			<span class="dtseo-corner-plus dtseo-corner-plus--br" aria-hidden="true">+</span>

			<div class="dtseo-mb-bar-top">
				<div class="dtseo-mb-scores">
					<div class="dtseo-score-card dtseo-score-card--neutral" id="dtseo-seo-score-card">
						<span class="dtseo-ring-wrap" aria-hidden="true">
							<svg class="dtseo-ring-svg" viewBox="0 0 36 36" width="34" height="34">
								<circle class="dtseo-ring-bg" cx="18" cy="18" r="15" />
								<circle class="dtseo-ring-fg" id="dtseo-seo-ring-arc" cx="18" cy="18" r="15" stroke-dasharray="94.25" stroke-dashoffset="94.25" />
							</svg>
							<span class="dtseo-ring-num" id="dtseo-seo-score-val"><?php echo esc_html( (string) $dtseo_saved_seo_score ); ?></span>
						</span>
						<div class="dtseo-score-meta">
							<span class="dtseo-score-label"><?php esc_html_e( 'SEO', 'digitaluna-technical-seo-assistant' ); ?></span>
							<span class="dtseo-score-band" id="dtseo-seo-score-band"><?php esc_html_e( 'Analyzing...', 'digitaluna-technical-seo-assistant' ); ?></span>
						</div>
					</div>

					<div class="dtseo-score-card dtseo-score-card--neutral" id="dtseo-read-score-card">
						<span class="dtseo-ring-wrap" aria-hidden="true">
							<svg class="dtseo-ring-svg" viewBox="0 0 36 36" width="34" height="34">
								<circle class="dtseo-ring-bg" cx="18" cy="18" r="15" />
								<circle class="dtseo-ring-fg" id="dtseo-read-ring-arc" cx="18" cy="18" r="15" stroke-dasharray="94.25" stroke-dashoffset="94.25" />
							</svg>
							<span class="dtseo-ring-num" id="dtseo-read-score-val"><?php echo esc_html( (string) $dtseo_saved_read_score ); ?></span>
						</span>
						<div class="dtseo-score-meta">
							<span class="dtseo-score-label"><?php esc_html_e( 'Readability', 'digitaluna-technical-seo-assistant' ); ?></span>
							<span class="dtseo-score-band" id="dtseo-read-score-band"><?php esc_html_e( 'Analyzing...', 'digitaluna-technical-seo-assistant' ); ?></span>
						</div>
					</div>

					<div class="dtseo-score-card dtseo-score-card--neutral" id="dtseo-hard-rules-card">
						<span class="dtseo-score-ring dtseo-score-ring--compact" id="dtseo-hard-rules-val">0/0</span>
						<div class="dtseo-score-meta">
							<span class="dtseo-score-label"><?php esc_html_e( 'Hard Rules', 'digitaluna-technical-seo-assistant' ); ?></span>
							<span class="dtseo-score-band" id="dtseo-hard-rules-band"><?php esc_html_e( 'Technical checks', 'digitaluna-technical-seo-assistant' ); ?></span>
						</div>
					</div>
				</div>

				<div class="dtseo-bar-actions">
					<span class="dtseo-live-badge" id="dtseo-live-issues-badge">
						<span class="dtseo-live-pulse dtseo-dot--neutral" id="dtseo-live-pulse-dot" aria-hidden="true"></span>
						<span id="dtseo-live-issues-text"><?php esc_html_e( 'Live', 'digitaluna-technical-seo-assistant' ); ?></span>
					</span>
					<button
						type="button"
						class="dtseo-expand-btn"
						id="dtseo-expand-toggle"
						aria-expanded="false"
						aria-controls="dtseo-metabox-drawer"
					>
						<span id="dtseo-expand-label"><?php esc_html_e( 'Expand', 'digitaluna-technical-seo-assistant' ); ?></span>
						<svg class="dtseo-chevron" width="14" height="14" viewBox="0 0 16 16" fill="none" aria-hidden="true">
							<path d="M4 6l4 4 4-4" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" />
						</svg>
					</button>
				</div>
			</div>

			<div class="dtseo-mb-quickstats" id="dtseo-mb-quickstats">
				<span class="dtseo-qstat dtseo-qstat--kw" id="dtseo-stat-kw"><?php echo '' !== $dtseo_focus_keyphrase ? esc_html( $dtseo_focus_keyphrase ) : esc_html__( 'No focus keyphrase', 'digitaluna-technical-seo-assistant' ); ?></span>
				<span class="dtseo-qstat"><strong id="dtseo-stat-words">0</strong> <?php esc_html_e( 'words', 'digitaluna-technical-seo-assistant' ); ?></span>
				<span class="dtseo-qstat"><strong id="dtseo-stat-headings">0</strong> <?php esc_html_e( 'H2/H3', 'digitaluna-technical-seo-assistant' ); ?></span>
				<span class="dtseo-qstat"><strong id="dtseo-stat-links">0/0</strong> <?php esc_html_e( 'int/ext', 'digitaluna-technical-seo-assistant' ); ?></span>
				<span class="dtseo-qstat"><strong id="dtseo-stat-images">0</strong> <?php esc_html_e( 'img', 'digitaluna-technical-seo-assistant' ); ?></span>
				<span class="dtseo-qstat dtseo-qstat--schema" id="dtseo-stat-schema">WebPage</span>
			</div>
		</div>

		<!-- Expandable Full Editor Panel (inputs remain active in DOM when collapsed so Save always persists) -->
		<div class="dtseo-mb-drawer" id="dtseo-metabox-drawer">
			<div class="dtseo-mb-drawer-inner">
				<p class="dtseo-mb-disclaimer">
					<?php esc_html_e( 'Editorial feedback only (Hard Rules = technical/accessibility standards; Soft Guidelines = flexible editorial targets). Never pad text or force unnatural phrasing to chase scores.', 'digitaluna-technical-seo-assistant' ); ?>
				</p>

				<!-- Metabox Navigation Tabs -->
				<div class="dtseo-mb-tabs" role="tablist" aria-label="<?php esc_attr_e( 'SEO Indicator Sections', 'digitaluna-technical-seo-assistant' ); ?>">
					<button type="button" class="dtseo-mb-tab is-active" role="tab" aria-selected="true" aria-controls="dtseo-panel-seo" id="dtseo-tab-seo" data-dtseo-tab="seo">
						<?php esc_html_e( 'SEO & Snippet', 'digitaluna-technical-seo-assistant' ); ?>
						<span class="dtseo-tab-dot dtseo-dot--neutral" id="dtseo-tab-dot-seo" aria-hidden="true"></span>
					</button>
					<button type="button" class="dtseo-mb-tab" role="tab" aria-selected="false" aria-controls="dtseo-panel-readability" id="dtseo-tab-readability" data-dtseo-tab="readability">
						<?php esc_html_e( 'Readability (7)', 'digitaluna-technical-seo-assistant' ); ?>
						<span class="dtseo-tab-dot dtseo-dot--neutral" id="dtseo-tab-dot-readability" aria-hidden="true"></span>
					</button>
					<button type="button" class="dtseo-mb-tab" role="tab" aria-selected="false" aria-controls="dtseo-panel-schema" id="dtseo-tab-schema" data-dtseo-tab="schema">
						<?php esc_html_e( 'Schema & News', 'digitaluna-technical-seo-assistant' ); ?>
						<span class="dtseo-tab-dot dtseo-dot--neutral" id="dtseo-tab-dot-schema" aria-hidden="true"></span>
					</button>
					<button type="button" class="dtseo-mb-tab" role="tab" aria-selected="false" aria-controls="dtseo-panel-checklist" id="dtseo-tab-checklist" data-dtseo-tab="checklist">
						<?php esc_html_e( 'Outline & Checklist', 'digitaluna-technical-seo-assistant' ); ?>
					</button>
				</div>

				<!-- TAB 1: SEO & Snippet -->
				<section class="dtseo-mb-panel is-active" id="dtseo-panel-seo" role="tabpanel" aria-labelledby="dtseo-tab-seo" data-dtseo-panel="seo">
					<!-- Focus Keyphrase & Content Format Grid -->
					<div class="dtseo-mb-grid-2">
						<div class="dtseo-metabox-field">
							<label for="digitaluna_technical_seo_assistant_focus_keyphrase">
								<?php esc_html_e( 'Focus Keyphrase', 'digitaluna-technical-seo-assistant' ); ?>
								<span id="dtseo-kw-meta-badge" class="dtseo-inline-pill dtseo-inline-pill--neutral"><?php esc_html_e( '1–4 meaningful words', 'digitaluna-technical-seo-assistant' ); ?></span>
							</label>
							<input
								type="text"
								id="digitaluna_technical_seo_assistant_focus_keyphrase"
								name="digitaluna_technical_seo_assistant_focus_keyphrase"
								value="<?php echo esc_attr( $dtseo_focus_keyphrase ); ?>"
								class="widefat"
								placeholder="<?php esc_attr_e( 'e.g., technical seo checklist', 'digitaluna-technical-seo-assistant' ); ?>"
							>
							<div id="dtseo-kw-dup-status" class="dtseo-field-hint" aria-live="polite"></div>
						</div>

						<div class="dtseo-metabox-field">
							<label for="digitaluna_technical_seo_assistant_content_format">
								<?php esc_html_e( 'Content Format', 'digitaluna-technical-seo-assistant' ); ?>
							</label>
							<select id="digitaluna_technical_seo_assistant_content_format" name="digitaluna_technical_seo_assistant_content_format" class="widefat">
								<option value="guide" <?php selected( $dtseo_content_format, 'guide' ); ?>><?php esc_html_e( 'Guide Article (WebPage + Article)', 'digitaluna-technical-seo-assistant' ); ?></option>
								<option value="blog" <?php selected( $dtseo_content_format, 'blog' ); ?>><?php esc_html_e( 'Blog Post / Opinion (WebPage + BlogPosting)', 'digitaluna-technical-seo-assistant' ); ?></option>
								<option value="service" <?php selected( $dtseo_content_format, 'service' ); ?>><?php esc_html_e( 'Service / Info Page (WebPage / About / Contact)', 'digitaluna-technical-seo-assistant' ); ?></option>
								<option value="news" <?php selected( $dtseo_content_format, 'news' ); ?>><?php esc_html_e( 'News Article (WebPage + NewsArticle)', 'digitaluna-technical-seo-assistant' ); ?></option>
							</select>
							<div class="dtseo-field-hint">
								<?php esc_html_e( 'Tailors schema defaults, readability guardrails, and outlines to reader intent.', 'digitaluna-technical-seo-assistant' ); ?>
							</div>
						</div>
					</div>

					<div class="dtseo-mb-inline-toggles">
						<label class="dtseo-check-pill">
							<input type="checkbox" id="digitaluna_technical_seo_assistant_cornerstone" name="digitaluna_technical_seo_assistant_cornerstone" value="1" <?php checked( $dtseo_cornerstone ); ?>>
							<span><?php esc_html_e( 'Cornerstone content (900+ words, ≤250 words/section, ≤20% long sentences)', 'digitaluna-technical-seo-assistant' ); ?></span>
						</label>
						<label class="dtseo-check-pill">
							<input type="checkbox" id="digitaluna_technical_seo_assistant_preview_date" name="digitaluna_technical_seo_assistant_preview_date" value="1" <?php checked( $dtseo_preview_date ); ?>>
							<span>
								<?php
								printf(
									/* translators: %s: formatted date string example such as Dec 28, 2026 */
									esc_html__( 'Show date in SERP preview (%s + 3 sep chars → target 110–140 chars)', 'digitaluna-technical-seo-assistant' ),
									esc_html( $dtseo_preview_date_str )
								);
								?>
							</span>
						</label>
					</div>

					<!-- Live SERP Snippet Preview -->
					<div class="dtseo-metabox-preview dtseo-eldora-frame" id="dtseo-serp-preview-box">
						<div class="dtseo-preview-top">
							<div class="dtseo-metabox-eyebrow">
								<?php esc_html_e( 'Live Search Result Preview', 'digitaluna-technical-seo-assistant' ); ?>
							</div>
							<div class="dtseo-device-toggle" role="group" aria-label="<?php esc_attr_e( 'Preview device width', 'digitaluna-technical-seo-assistant' ); ?>">
								<button type="button" class="dtseo-device-btn is-active" data-dtseo-device="desktop"><?php esc_html_e( 'Desktop', 'digitaluna-technical-seo-assistant' ); ?></button>
								<button type="button" class="dtseo-device-btn" data-dtseo-device="mobile"><?php esc_html_e( 'Mobile', 'digitaluna-technical-seo-assistant' ); ?></button>
							</div>
						</div>
						<div class="dtseo-metabox-url" id="dtseo-serp-url"><?php echo esc_html( $dtseo_permalink ); ?></div>
						<div id="dtseo-serp-title" class="dtseo-metabox-serp-title"><?php echo esc_html( $dtseo_preview_title ); ?></div>
						<div class="dtseo-metabox-serp-desc">
							<span id="dtseo-serp-date-prefix" class="dtseo-serp-date"<?php echo $dtseo_preview_date ? '' : ' hidden'; ?>><?php echo esc_html( $dtseo_preview_date_str ); ?> &mdash; </span><span id="dtseo-serp-desc"><?php echo esc_html( $dtseo_preview_desc ?: __( 'Add a compelling, factual meta description to improve click-through rate in search results.', 'digitaluna-technical-seo-assistant' ) ); ?></span>
						</div>
					</div>

					<!-- SEO Title & Meta Description Inputs with Live Meters -->
					<div class="dtseo-metabox-field">
						<div class="dtseo-label-row">
							<label for="digitaluna_technical_seo_assistant_seo_title">
								<?php esc_html_e( 'SEO Title', 'digitaluna-technical-seo-assistant' ); ?>
							</label>
							<span id="dtseo-title-count" class="dtseo-metabox-count"><?php echo esc_html( (string) $dtseo_title_len ); ?> chars</span>
						</div>
						<input type="text" id="digitaluna_technical_seo_assistant_seo_title" name="digitaluna_technical_seo_assistant_seo_title" value="<?php echo esc_attr( $dtseo_seo_title ); ?>" class="widefat" placeholder="<?php echo esc_attr( $dtseo_preview_title ); ?>">
						<div class="dtseo-meter-track" aria-hidden="true"><div class="dtseo-meter-fill" id="dtseo-title-meter"></div></div>
					</div>

					<div class="dtseo-metabox-field">
						<div class="dtseo-label-row">
							<label for="digitaluna_technical_seo_assistant_seo_desc">
								<?php esc_html_e( 'Meta Description', 'digitaluna-technical-seo-assistant' ); ?>
							</label>
							<span id="dtseo-desc-count" class="dtseo-metabox-count"><?php echo esc_html( (string) $dtseo_desc_len ); ?>/156</span>
						</div>
						<textarea id="digitaluna_technical_seo_assistant_seo_desc" name="digitaluna_technical_seo_assistant_seo_desc" rows="3" class="widefat" placeholder="<?php esc_attr_e( 'Summarize this page factually in 121–156 characters (110–140 when publication date displays)...', 'digitaluna-technical-seo-assistant' ); ?>"><?php echo esc_textarea( $dtseo_seo_desc ); ?></textarea>
						<div class="dtseo-meter-track" aria-hidden="true"><div class="dtseo-meter-fill" id="dtseo-desc-meter"></div></div>
					</div>

					<!-- Collapsible Advanced Canonical & Robots -->
					<details class="dtseo-advanced-accordion">
						<summary class="dtseo-advanced-summary">
							<span><?php esc_html_e( 'Advanced: Canonical URL & Robots Directives', 'digitaluna-technical-seo-assistant' ); ?></span>
							<span class="dtseo-advanced-status" id="dtseo-advanced-status"><?php echo ( $dtseo_seo_noindex || $dtseo_seo_nofollow || '' !== $dtseo_seo_canonical ) ? esc_html__( 'Custom', 'digitaluna-technical-seo-assistant' ) : esc_html__( 'Default (index, follow)', 'digitaluna-technical-seo-assistant' ); ?></span>
						</summary>
						<div class="dtseo-mb-grid-2 dtseo-mb-advanced-row">
							<div class="dtseo-metabox-field">
								<label for="digitaluna_technical_seo_assistant_seo_canonical">
									<?php esc_html_e( 'Canonical URL (optional)', 'digitaluna-technical-seo-assistant' ); ?>
								</label>
								<input type="url" id="digitaluna_technical_seo_assistant_seo_canonical" name="digitaluna_technical_seo_assistant_seo_canonical" value="<?php echo esc_attr( $dtseo_seo_canonical ); ?>" class="widefat" placeholder="<?php echo esc_attr( $dtseo_permalink ); ?>">
							</div>

							<div class="dtseo-metabox-field dtseo-robots-box">
								<span class="dtseo-field-title"><?php esc_html_e( 'Robots Directives', 'digitaluna-technical-seo-assistant' ); ?></span>
								<div class="dtseo-metabox-checks">
									<label>
										<input type="checkbox" id="digitaluna_technical_seo_assistant_seo_noindex" name="digitaluna_technical_seo_assistant_seo_noindex" value="1" <?php checked( $dtseo_seo_noindex ); ?>>
										<?php esc_html_e( 'Noindex (hide from search & XML sitemap)', 'digitaluna-technical-seo-assistant' ); ?>
									</label>
									<label>
										<input type="checkbox" id="digitaluna_technical_seo_assistant_seo_nofollow" name="digitaluna_technical_seo_assistant_seo_nofollow" value="1" <?php checked( $dtseo_seo_nofollow ); ?>>
										<?php esc_html_e( 'Nofollow links on this page', 'digitaluna-technical-seo-assistant' ); ?>
									</label>
								</div>
							</div>
						</div>
					</details>

					<!-- Live SEO Indicators Panel (Smart Expandable Accordions) -->
					<div class="dtseo-analysis-box">
						<div class="dtseo-analysis-head">
							<div>
								<h4 class="dtseo-analysis-title"><?php esc_html_e( 'Live SEO Analysis Indicators', 'digitaluna-technical-seo-assistant' ); ?></h4>
								<span class="dtseo-analysis-sub" id="dtseo-seo-counts-summary"></span>
							</div>
							<div class="dtseo-analysis-controls">
								<div class="dtseo-filter-pills" role="group" aria-label="<?php esc_attr_e( 'Filter SEO indicators', 'digitaluna-technical-seo-assistant' ); ?>">
									<button type="button" class="dtseo-filter-pill is-active" data-dtseo-filter="all"><?php esc_html_e( 'All', 'digitaluna-technical-seo-assistant' ); ?></button>
									<button type="button" class="dtseo-filter-pill" data-dtseo-filter="issues"><?php esc_html_e( 'Issues', 'digitaluna-technical-seo-assistant' ); ?></button>
									<button type="button" class="dtseo-filter-pill" data-dtseo-filter="hard"><?php esc_html_e( 'Hard Rules', 'digitaluna-technical-seo-assistant' ); ?></button>
									<button type="button" class="dtseo-filter-pill" data-dtseo-filter="soft"><?php esc_html_e( 'Soft Guidelines', 'digitaluna-technical-seo-assistant' ); ?></button>
									<button type="button" class="dtseo-filter-pill" data-dtseo-filter="good"><?php esc_html_e( 'Good', 'digitaluna-technical-seo-assistant' ); ?></button>
								</div>
								<button type="button" class="dtseo-text-btn" id="dtseo-toggle-all-groups"><?php esc_html_e( 'Expand all', 'digitaluna-technical-seo-assistant' ); ?></button>
							</div>
						</div>
						<div id="dtseo-seo-indicators" class="dtseo-ind-groups"></div>
					</div>
				</section>

				<!-- TAB 2: Readability -->
				<section class="dtseo-mb-panel" id="dtseo-panel-readability" role="tabpanel" aria-labelledby="dtseo-tab-readability" data-dtseo-panel="readability" hidden>
					<div class="dtseo-read-stats-grid" id="dtseo-read-stats-grid">
						<div class="dtseo-mini-stat">
							<span class="dtseo-mini-stat-val" id="dtseo-rstat-words">0</span>
							<span class="dtseo-mini-stat-lbl"><?php esc_html_e( 'Words', 'digitaluna-technical-seo-assistant' ); ?></span>
						</div>
						<div class="dtseo-mini-stat">
							<span class="dtseo-mini-stat-val" id="dtseo-rstat-sentences">0</span>
							<span class="dtseo-mini-stat-lbl"><?php esc_html_e( 'Sentences', 'digitaluna-technical-seo-assistant' ); ?></span>
						</div>
						<div class="dtseo-mini-stat">
							<span class="dtseo-mini-stat-val" id="dtseo-rstat-paragraphs">0</span>
							<span class="dtseo-mini-stat-lbl"><?php esc_html_e( 'Paragraphs', 'digitaluna-technical-seo-assistant' ); ?></span>
						</div>
						<div class="dtseo-mini-stat">
							<span class="dtseo-mini-stat-val" id="dtseo-rstat-avg-sent">0</span>
							<span class="dtseo-mini-stat-lbl"><?php esc_html_e( 'Avg words/sentence', 'digitaluna-technical-seo-assistant' ); ?></span>
						</div>
						<div class="dtseo-mini-stat">
							<span class="dtseo-mini-stat-val" id="dtseo-rstat-readtime">0m</span>
							<span class="dtseo-mini-stat-lbl"><?php esc_html_e( 'Est. reading time', 'digitaluna-technical-seo-assistant' ); ?></span>
						</div>
					</div>

					<div class="dtseo-analysis-box">
						<div class="dtseo-analysis-head">
							<div>
								<h4 class="dtseo-analysis-title"><?php esc_html_e( 'Seven Readability Parameters & Anti-AI-Slop Guardrails', 'digitaluna-technical-seo-assistant' ); ?></h4>
								<span class="dtseo-analysis-sub" id="dtseo-read-counts-summary"></span>
							</div>
						</div>
						<div id="dtseo-readability-indicators" class="dtseo-ind-list"></div>
					</div>
				</section>

				<!-- TAB 3: Schema & News -->
				<section class="dtseo-mb-panel" id="dtseo-panel-schema" role="tabpanel" aria-labelledby="dtseo-tab-schema" data-dtseo-panel="schema" hidden>
					<div class="dtseo-schema-panel dtseo-eldora-frame">
						<div class="dtseo-schema-head">
							<div>
								<h4 class="dtseo-analysis-title"><?php esc_html_e( 'Structured Data (Schema.org @graph)', 'digitaluna-technical-seo-assistant' ); ?></h4>
								<p class="dtseo-field-hint"><?php esc_html_e( 'Select page and article types matching reader intent. Standard posts default to WebPage + Article; pages default to WebPage with Article type = None.', 'digitaluna-technical-seo-assistant' ); ?></p>
							</div>
							<button type="button" class="button button-secondary button-small" id="dtseo-apply-recommended-schema">
								<?php esc_html_e( 'Apply Recommended for Format', 'digitaluna-technical-seo-assistant' ); ?>
							</button>
						</div>

						<div class="dtseo-mb-grid-2">
							<div class="dtseo-metabox-field">
								<label for="digitaluna_technical_seo_assistant_schema_page_type">
									<?php esc_html_e( 'Page Type', 'digitaluna-technical-seo-assistant' ); ?>
								</label>
								<select id="digitaluna_technical_seo_assistant_schema_page_type" name="digitaluna_technical_seo_assistant_schema_page_type" class="widefat">
									<option value="auto" <?php selected( $dtseo_schema_page_type, 'auto' ); ?>><?php esc_html_e( 'Auto (WebPage)', 'digitaluna-technical-seo-assistant' ); ?></option>
									<option value="WebPage" <?php selected( $dtseo_schema_page_type, 'WebPage' ); ?>><?php esc_html_e( 'WebPage', 'digitaluna-technical-seo-assistant' ); ?></option>
									<option value="AboutPage" <?php selected( $dtseo_schema_page_type, 'AboutPage' ); ?>><?php esc_html_e( 'AboutPage', 'digitaluna-technical-seo-assistant' ); ?></option>
									<option value="ContactPage" <?php selected( $dtseo_schema_page_type, 'ContactPage' ); ?>><?php esc_html_e( 'ContactPage', 'digitaluna-technical-seo-assistant' ); ?></option>
								</select>
							</div>

							<div class="dtseo-metabox-field">
								<label for="digitaluna_technical_seo_assistant_schema_article_type">
									<?php esc_html_e( 'Article Type', 'digitaluna-technical-seo-assistant' ); ?>
								</label>
								<select id="digitaluna_technical_seo_assistant_schema_article_type" name="digitaluna_technical_seo_assistant_schema_article_type" class="widefat">
									<option value="auto" <?php selected( $dtseo_schema_article, 'auto' ); ?>><?php esc_html_e( 'Auto (Based on Format / Post Type)', 'digitaluna-technical-seo-assistant' ); ?></option>
									<option value="none" <?php selected( $dtseo_schema_article, 'none' ); ?>><?php esc_html_e( 'None (Omit Article object)', 'digitaluna-technical-seo-assistant' ); ?></option>
									<option value="Article" <?php selected( $dtseo_schema_article, 'Article' ); ?>><?php esc_html_e( 'Article (Guide / Standard Article)', 'digitaluna-technical-seo-assistant' ); ?></option>
									<option value="BlogPosting" <?php selected( $dtseo_schema_article, 'BlogPosting' ); ?>><?php esc_html_e( 'BlogPosting (["Article", "BlogPosting"])', 'digitaluna-technical-seo-assistant' ); ?></option>
									<option value="NewsArticle" <?php selected( $dtseo_schema_article, 'NewsArticle' ); ?>><?php esc_html_e( 'NewsArticle (News & Journalism)', 'digitaluna-technical-seo-assistant' ); ?></option>
								</select>
							</div>
						</div>

						<div class="dtseo-schema-preview-bar" id="dtseo-schema-graph-preview"></div>
					</div>

					<div class="dtseo-analysis-box">
						<div class="dtseo-analysis-head">
							<div>
								<h4 class="dtseo-analysis-title"><?php esc_html_e( 'Schema & News Standards Verification', 'digitaluna-technical-seo-assistant' ); ?></h4>
								<span class="dtseo-analysis-sub" id="dtseo-news-counts-summary"></span>
							</div>
						</div>
						<div id="dtseo-news-indicators" class="dtseo-ind-list"></div>
					</div>
				</section>

				<!-- TAB 4: Outline & Pre-Publish Checklist -->
				<section class="dtseo-mb-panel" id="dtseo-panel-checklist" role="tabpanel" aria-labelledby="dtseo-tab-checklist" data-dtseo-panel="checklist" hidden>
					<div class="dtseo-outline-card dtseo-eldora-frame">
						<div class="dtseo-schema-head">
							<div>
								<h4 class="dtseo-analysis-title" id="dtseo-outline-heading"><?php esc_html_e( 'Recommended Content Outline', 'digitaluna-technical-seo-assistant' ); ?></h4>
								<p class="dtseo-field-hint"><?php esc_html_e( 'If your theme renders the post title as H1, begin the body directly with the opening paragraph and use H2/H3 subheadings.', 'digitaluna-technical-seo-assistant' ); ?></p>
							</div>
							<button type="button" class="button button-secondary button-small" id="dtseo-copy-outline-btn">
								<?php esc_html_e( 'Copy Markdown Outline', 'digitaluna-technical-seo-assistant' ); ?>
							</button>
						</div>
						<pre class="dtseo-outline-pre" id="dtseo-outline-content"></pre>
					</div>

					<div class="dtseo-analysis-box">
						<div class="dtseo-analysis-head">
							<div>
								<h4 class="dtseo-analysis-title"><?php esc_html_e( 'Pre-Publish & News Editorial Checklist', 'digitaluna-technical-seo-assistant' ); ?></h4>
								<span class="dtseo-analysis-sub"><?php esc_html_e( 'Technical items update automatically from your draft; manual editorial items can be ticked during review.', 'digitaluna-technical-seo-assistant' ); ?></span>
							</div>
						</div>
						<div id="dtseo-prepublish-checklist" class="dtseo-checklist"></div>
					</div>
				</section>
			</div>
		</div>
	</div>
	<?php
};
