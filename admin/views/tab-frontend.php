<?php
/**
 * Frontend Optimization tab template.
 *
 * @package Digitaluna_Technical_SEO_Assistant
 *
 * @var array<string, mixed> $dtseo_opts
 */

defined( 'ABSPATH' ) || exit;

return static function ( $dtseo_opts ) {
?>

<form method="post" action="options.php" class="dtseo-form">
	<?php settings_fields( 'digitaluna_technical_seo_assistant_settings_group' ); ?>
	<input type="hidden" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[_active_tab]" value="frontend">

	<div class="dtseo-section-header">
		<h2><?php esc_html_e( 'Frontend Optimization', 'digitaluna-technical-seo-assistant' ); ?></h2>
		<p class="dtseo-muted"><?php esc_html_e( 'Pure-PHP HTML & CSS minification, script deferral, Google Fonts optimization, font preloading, and WordPress bloat removal.', 'digitaluna-technical-seo-assistant' ); ?></p>
	</div>

	<article class="dtseo-card">
		<div class="dtseo-card-head">
			<h3><?php esc_html_e( 'HTML Optimization', 'digitaluna-technical-seo-assistant' ); ?></h3>
		</div>

		<div class="dtseo-toggle-row">
			<div class="dtseo-toggle-info">
				<label for="dtseo_minify_html"><?php esc_html_e( 'Minify HTML Output', 'digitaluna-technical-seo-assistant' ); ?></label>
				<p><?php esc_html_e( 'Removes unnecessary whitespace and HTML comments while safely preserving pre, code, textarea, script, and style tags.', 'digitaluna-technical-seo-assistant' ); ?></p>
			</div>
			<label class="dtseo-switch">
				<input type="checkbox" id="dtseo_minify_html" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[minify_html]" value="1" <?php checked( ! empty( $dtseo_opts['minify_html'] ) ); ?>>
				<span class="dtseo-switch-track"></span>
			</label>
		</div>

		<div class="dtseo-field dtseo-mt-12">
			<label for="dtseo_minify_html_exclude_urls"><?php esc_html_e( 'Exclude URLs from HTML Minification (one path or keyword per line)', 'digitaluna-technical-seo-assistant' ); ?></label>
			<textarea id="dtseo_minify_html_exclude_urls" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[minify_html_exclude_urls]" rows="2" class="dtseo-textarea" placeholder="/checkout/&#10;/my-account/"><?php echo esc_textarea( implode( "\n", (array) $dtseo_opts['minify_html_exclude_urls'] ) ); ?></textarea>
		</div>
	</article>

	<article class="dtseo-card">
		<div class="dtseo-card-head">
			<h3><?php esc_html_e( 'CSS Optimization', 'digitaluna-technical-seo-assistant' ); ?></h3>
			<?php $dtseo_ext_css_minifier = \Digitaluna_Technical_SEO_Assistant\Frontend::detect_external_css_minifier(); ?>
			<?php if ( '' !== $dtseo_ext_css_minifier ) : ?>
				<span class="dtseo-badge dtseo-badge--warn">
					<?php
					/* translators: %s: third-party caching/minification plugin name */
					printf( esc_html__( '%s CSS minify detected — combined CSS preload auto-yields to avoid double downloads', 'digitaluna-technical-seo-assistant' ), esc_html( $dtseo_ext_css_minifier ) );
					?>
				</span>
			<?php endif; ?>
		</div>

		<div class="dtseo-toggle-row">
			<div class="dtseo-toggle-info">
				<label for="dtseo_minify_css"><?php esc_html_e( 'Minify CSS Files', 'digitaluna-technical-seo-assistant' ); ?></label>
				<p><?php esc_html_e( 'Compresses local stylesheets into uploads/digitaluna-technical-seo-assistant/ while preserving calc() expressions and rebasing url() paths.', 'digitaluna-technical-seo-assistant' ); ?></p>
			</div>
			<label class="dtseo-switch">
				<input type="checkbox" id="dtseo_minify_css" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[minify_css]" value="1" <?php checked( ! empty( $dtseo_opts['minify_css'] ) ); ?>>
				<span class="dtseo-switch-track"></span>
			</label>
		</div>

		<div class="dtseo-toggle-row">
			<div class="dtseo-toggle-info">
				<label for="dtseo_inline_small_css"><?php esc_html_e( 'Inline Small Local CSS (<= 4 KB)', 'digitaluna-technical-seo-assistant' ); ?></label>
				<p><?php esc_html_e( 'Inlines small local stylesheets directly via WordPress inline styles to eliminate render-blocking CSS round-trips.', 'digitaluna-technical-seo-assistant' ); ?></p>
			</div>
			<label class="dtseo-switch">
				<input type="checkbox" id="dtseo_inline_small_css" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[inline_small_css]" value="1" <?php checked( ! empty( $dtseo_opts['inline_small_css'] ) ); ?>>
				<span class="dtseo-switch-track"></span>
			</label>
		</div>

		<div class="dtseo-toggle-row">
			<div class="dtseo-toggle-info">
				<label for="dtseo_combine_css"><?php esc_html_e( 'Combine CSS Files', 'digitaluna-technical-seo-assistant' ); ?></label>
				<p><?php esc_html_e( 'Bundles multiple local screen/all stylesheets into a single CSS file to cut HTTP requests. Optional on HTTP/2 & HTTP/3 servers.', 'digitaluna-technical-seo-assistant' ); ?></p>
			</div>
			<label class="dtseo-switch">
				<input type="checkbox" id="dtseo_combine_css" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[combine_css]" value="1" <?php checked( ! empty( $dtseo_opts['combine_css'] ) ); ?>>
				<span class="dtseo-switch-track"></span>
			</label>
		</div>

		<div class="dtseo-toggle-row">
			<div class="dtseo-toggle-info">
				<label for="dtseo_preload_combined_css"><?php esc_html_e( 'Preload Combined CSS', 'digitaluna-technical-seo-assistant' ); ?></label>
				<p><?php esc_html_e( 'Emits a <link rel="preload" as="style"> hint for the combined stylesheet to accelerate First Contentful Paint.', 'digitaluna-technical-seo-assistant' ); ?></p>
			</div>
			<label class="dtseo-switch">
				<input type="checkbox" id="dtseo_preload_combined_css" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[preload_combined_css]" value="1" <?php checked( ! empty( $dtseo_opts['preload_combined_css'] ) ); ?>>
				<span class="dtseo-switch-track"></span>
			</label>
		</div>

		<div class="dtseo-grid-2 dtseo-mt-12">
			<div class="dtseo-field">
				<label for="dtseo_minify_css_exclude"><?php esc_html_e( 'Exclude Handles from CSS Minify', 'digitaluna-technical-seo-assistant' ); ?></label>
				<textarea id="dtseo_minify_css_exclude" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[minify_css_exclude]" rows="2" class="dtseo-textarea" placeholder="theme-custom-style"><?php echo esc_textarea( implode( "\n", (array) $dtseo_opts['minify_css_exclude'] ) ); ?></textarea>
			</div>
			<div class="dtseo-field">
				<label for="dtseo_combine_css_exclude"><?php esc_html_e( 'Exclude Handles/Paths from CSS Combine', 'digitaluna-technical-seo-assistant' ); ?></label>
				<textarea id="dtseo_combine_css_exclude" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[combine_css_exclude]" rows="2" class="dtseo-textarea" placeholder="woocommerce-layout"><?php echo esc_textarea( implode( "\n", (array) $dtseo_opts['combine_css_exclude'] ) ); ?></textarea>
			</div>
		</div>
	</article>

	<article class="dtseo-card">
		<div class="dtseo-card-head">
			<h3><?php esc_html_e( 'JavaScript Optimization', 'digitaluna-technical-seo-assistant' ); ?></h3>
		</div>

		<div class="dtseo-toggle-row">
			<div class="dtseo-toggle-info">
				<label for="dtseo_defer_js"><?php esc_html_e( 'Defer Render-Blocking JavaScript', 'digitaluna-technical-seo-assistant' ); ?></label>
				<p><?php esc_html_e( 'Adds defer to non-excluded frontend scripts so HTML rendering finishes faster.', 'digitaluna-technical-seo-assistant' ); ?></p>
			</div>
			<label class="dtseo-switch">
				<input type="checkbox" id="dtseo_defer_js" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[defer_js]" value="1" <?php checked( ! empty( $dtseo_opts['defer_js'] ) ); ?>>
				<span class="dtseo-switch-track"></span>
			</label>
		</div>

		<div class="dtseo-toggle-row">
			<div class="dtseo-toggle-info">
				<label for="dtseo_delay_js"><?php esc_html_e( 'Delay Non-Critical Third-Party JS Until User Interaction', 'digitaluna-technical-seo-assistant' ); ?></label>
				<p><?php esc_html_e( 'Delays matching analytics, chat, and ad scripts until scroll/click/keydown (passive listeners, bfcache-safe) to slash TBT and main-thread work.', 'digitaluna-technical-seo-assistant' ); ?></p>
			</div>
			<label class="dtseo-switch">
				<input type="checkbox" id="dtseo_delay_js" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[delay_js]" value="1" <?php checked( ! empty( $dtseo_opts['delay_js'] ) ); ?>>
				<span class="dtseo-switch-track"></span>
			</label>
		</div>

		<div class="dtseo-grid-2 dtseo-mt-12">
			<div class="dtseo-field">
				<label for="dtseo_delay_js_keywords"><?php esc_html_e( 'Delayed Third-Party Script Keywords (one keyword per line)', 'digitaluna-technical-seo-assistant' ); ?></label>
				<textarea id="dtseo_delay_js_keywords" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[delay_js_keywords]" rows="3" class="dtseo-textarea" placeholder="googletagmanager&#10;fbevents&#10;hotjar"><?php echo esc_textarea( implode( "\n", (array) $dtseo_opts['delay_js_keywords'] ) ); ?></textarea>
			</div>
			<div class="dtseo-field">
				<label for="dtseo_defer_js_exclude"><?php esc_html_e( 'Exclude Handles/Paths from JS Defer', 'digitaluna-technical-seo-assistant' ); ?></label>
				<textarea id="dtseo_defer_js_exclude" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[defer_js_exclude]" rows="3" class="dtseo-textarea"><?php echo esc_textarea( implode( "\n", (array) $dtseo_opts['defer_js_exclude'] ) ); ?></textarea>
			</div>
		</div>
	</article>

	<article class="dtseo-card">
		<div class="dtseo-card-head">
			<h3><?php esc_html_e( 'Web Fonts, Resource Hints & Bloat Cleanup', 'digitaluna-technical-seo-assistant' ); ?></h3>
		</div>

		<div class="dtseo-toggle-row">
			<div class="dtseo-toggle-info">
				<label for="dtseo_optimize_web_fonts"><?php esc_html_e( 'Combine & Optimize Google Fonts', 'digitaluna-technical-seo-assistant' ); ?></label>
				<p><?php esc_html_e( 'Merges multiple enqueued Google Fonts stylesheets, enforces font-display=swap, and adds clean preconnect hints via WordPress core resource hints.', 'digitaluna-technical-seo-assistant' ); ?></p>
			</div>
			<label class="dtseo-switch">
				<input type="checkbox" id="dtseo_optimize_web_fonts" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[optimize_web_fonts]" value="1" <?php checked( ! empty( $dtseo_opts['optimize_web_fonts'] ) ); ?>>
				<span class="dtseo-switch-track"></span>
			</label>
		</div>

		<div class="dtseo-toggle-row">
			<div class="dtseo-toggle-info">
				<label for="dtseo_remove_query_strings"><?php esc_html_e( 'Remove Query Strings (?ver=) from Static Resources', 'digitaluna-technical-seo-assistant' ); ?></label>
				<p><?php esc_html_e( 'Strips version query parameters from CSS and JavaScript asset URLs for cleaner CDN/proxy caching.', 'digitaluna-technical-seo-assistant' ); ?></p>
			</div>
			<label class="dtseo-switch">
				<input type="checkbox" id="dtseo_remove_query_strings" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[remove_query_strings]" value="1" <?php checked( ! empty( $dtseo_opts['remove_query_strings'] ) ); ?>>
				<span class="dtseo-switch-track"></span>
			</label>
		</div>

		<div class="dtseo-toggle-row">
			<div class="dtseo-toggle-info">
				<label for="dtseo_disable_emojis"><?php esc_html_e( 'Disable WordPress Core Emojis', 'digitaluna-technical-seo-assistant' ); ?></label>
				<p><?php esc_html_e( 'Removes wp-emoji-release.min.js, inline emoji styles, and the WordPress core emoji DNS prefetch request.', 'digitaluna-technical-seo-assistant' ); ?></p>
			</div>
			<label class="dtseo-switch">
				<input type="checkbox" id="dtseo_disable_emojis" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[disable_emojis]" value="1" <?php checked( ! empty( $dtseo_opts['disable_emojis'] ) ); ?>>
				<span class="dtseo-switch-track"></span>
			</label>
		</div>

		<div class="dtseo-toggle-row">
			<div class="dtseo-toggle-info">
				<label for="dtseo_disable_embeds"><?php esc_html_e( 'Disable WordPress oEmbed Script (wp-embed)', 'digitaluna-technical-seo-assistant' ); ?></label>
				<p><?php esc_html_e( 'Removes oEmbed discovery links and wp-embed.min.js to keep frontend request counts low.', 'digitaluna-technical-seo-assistant' ); ?></p>
			</div>
			<label class="dtseo-switch">
				<input type="checkbox" id="dtseo_disable_embeds" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[disable_embeds]" value="1" <?php checked( ! empty( $dtseo_opts['disable_embeds'] ) ); ?>>
				<span class="dtseo-switch-track"></span>
			</label>
		</div>

		<div class="dtseo-toggle-row">
			<div class="dtseo-toggle-info">
				<label for="dtseo_disable_dashicons_frontend"><?php esc_html_e( 'Remove Dashicons CSS for Logged-Out Visitors', 'digitaluna-technical-seo-assistant' ); ?></label>
				<p><?php esc_html_e( 'Dequeues the ~35 KB WordPress Dashicons stylesheet on public pages while keeping it active for logged-in admins.', 'digitaluna-technical-seo-assistant' ); ?></p>
			</div>
			<label class="dtseo-switch">
				<input type="checkbox" id="dtseo_disable_dashicons_frontend" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[disable_dashicons_frontend]" value="1" <?php checked( ! empty( $dtseo_opts['disable_dashicons_frontend'] ) ); ?>>
				<span class="dtseo-switch-track"></span>
			</label>
		</div>

		<div class="dtseo-toggle-row">
			<div class="dtseo-toggle-info">
				<label for="dtseo_clean_head_bloat"><?php esc_html_e( 'Clean Unnecessary WordPress Head Tags', 'digitaluna-technical-seo-assistant' ); ?></label>
				<p><?php esc_html_e( 'Removes RSD, WLWManifest, Shortlink, WP Generator, and adjacent post links from <head> for a leaner HTML document.', 'digitaluna-technical-seo-assistant' ); ?></p>
			</div>
			<label class="dtseo-switch">
				<input type="checkbox" id="dtseo_clean_head_bloat" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[clean_head_bloat]" value="1" <?php checked( ! empty( $dtseo_opts['clean_head_bloat'] ) ); ?>>
				<span class="dtseo-switch-track"></span>
			</label>
		</div>

		<div class="dtseo-grid-3 dtseo-mt-12">
			<div class="dtseo-field">
				<label for="dtseo_preconnect_urls"><?php esc_html_e( 'Preconnect Critical Origins (one origin per line)', 'digitaluna-technical-seo-assistant' ); ?></label>
				<textarea id="dtseo_preconnect_urls" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[preconnect_urls]" rows="3" class="dtseo-textarea" placeholder="https://fonts.gstatic.com&#10;https://cdn.example.com"><?php echo esc_textarea( implode( "\n", (array) $dtseo_opts['preconnect_urls'] ) ); ?></textarea>
			</div>

			<div class="dtseo-field">
				<label for="dtseo_fonts_preload_urls"><?php esc_html_e( 'Preload Local Font URLs (one .woff2/.woff URL per line)', 'digitaluna-technical-seo-assistant' ); ?></label>
				<textarea id="dtseo_fonts_preload_urls" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[fonts_preload_urls]" rows="3" class="dtseo-textarea" placeholder="https://example.com/wp-content/themes/my-theme/fonts/inter.woff2"><?php echo esc_textarea( implode( "\n", (array) $dtseo_opts['fonts_preload_urls'] ) ); ?></textarea>
			</div>

			<div class="dtseo-field">
				<label for="dtseo_dns_prefetch_urls"><?php esc_html_e( 'DNS Prefetch External Domains (one domain per line)', 'digitaluna-technical-seo-assistant' ); ?></label>
				<textarea id="dtseo_dns_prefetch_urls" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[dns_prefetch_urls]" rows="3" class="dtseo-textarea" placeholder="cdn.example.com&#10;fonts.gstatic.com"><?php echo esc_textarea( implode( "\n", (array) $dtseo_opts['dns_prefetch_urls'] ) ); ?></textarea>
			</div>
		</div>
	</article>

	<div class="dtseo-form-footer">
		<button type="submit" class="dtseo-btn dtseo-btn-primary">
			<?php esc_html_e( 'Save Frontend Settings', 'digitaluna-technical-seo-assistant' ); ?>
		</button>
	</div>
</form>
<?php
};
