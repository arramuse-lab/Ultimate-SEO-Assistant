<?php
/**
 * Frontend Optimization tab template.
 *
 * @package Ultimate_SEO_Assistant
 *
 * @var array<string, mixed> $useoa_opts
 */

defined( 'ABSPATH' ) || exit;

return static function ( $useoa_opts ) {
?>

<form method="post" action="options.php" class="useoa-form">
	<?php settings_fields( 'ultimate_seo_assistant_settings_group' ); ?>
	<input type="hidden" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[_active_tab]" value="frontend">

	<div class="useoa-section-header">
		<h2><?php esc_html_e( 'Frontend Optimization', 'ultimate-seo-assistant' ); ?></h2>
		<p class="useoa-muted"><?php esc_html_e( 'Pure-PHP HTML & CSS minification, script deferral, Google Fonts optimization, font preloading, and WordPress bloat removal.', 'ultimate-seo-assistant' ); ?></p>
	</div>

	<article class="useoa-card">
		<div class="useoa-card-head">
			<h3><?php esc_html_e( 'HTML Optimization', 'ultimate-seo-assistant' ); ?></h3>
		</div>

		<div class="useoa-toggle-row">
			<div class="useoa-toggle-info">
				<label for="useoa_minify_html"><?php esc_html_e( 'Minify HTML Output', 'ultimate-seo-assistant' ); ?></label>
				<p><?php esc_html_e( 'Removes unnecessary whitespace and HTML comments while safely preserving pre, code, textarea, script, and style tags.', 'ultimate-seo-assistant' ); ?></p>
			</div>
			<label class="useoa-switch">
				<input type="checkbox" id="useoa_minify_html" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[minify_html]" value="1" <?php checked( ! empty( $useoa_opts['minify_html'] ) ); ?>>
				<span class="useoa-switch-track"></span>
			</label>
		</div>

		<div class="useoa-field useoa-mt-12">
			<label for="useoa_minify_html_exclude_urls"><?php esc_html_e( 'Exclude URLs from HTML Minification (one path or keyword per line)', 'ultimate-seo-assistant' ); ?></label>
			<textarea id="useoa_minify_html_exclude_urls" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[minify_html_exclude_urls]" rows="2" class="useoa-textarea" placeholder="/checkout/&#10;/my-account/"><?php echo esc_textarea( implode( "\n", (array) $useoa_opts['minify_html_exclude_urls'] ) ); ?></textarea>
		</div>
	</article>

	<article class="useoa-card">
		<div class="useoa-card-head">
			<h3><?php esc_html_e( 'CSS Optimization', 'ultimate-seo-assistant' ); ?></h3>
		</div>

		<div class="useoa-toggle-row">
			<div class="useoa-toggle-info">
				<label for="useoa_minify_css"><?php esc_html_e( 'Minify CSS Files', 'ultimate-seo-assistant' ); ?></label>
				<p><?php esc_html_e( 'Compresses local stylesheets into uploads/ultimate-seo-assistant/ while preserving calc() expressions and rebasing url() paths.', 'ultimate-seo-assistant' ); ?></p>
			</div>
			<label class="useoa-switch">
				<input type="checkbox" id="useoa_minify_css" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[minify_css]" value="1" <?php checked( ! empty( $useoa_opts['minify_css'] ) ); ?>>
				<span class="useoa-switch-track"></span>
			</label>
		</div>

		<div class="useoa-toggle-row">
			<div class="useoa-toggle-info">
				<label for="useoa_inline_small_css"><?php esc_html_e( 'Inline Small Local CSS (<= 4 KB)', 'ultimate-seo-assistant' ); ?></label>
				<p><?php esc_html_e( 'Inlines small local stylesheets directly via WordPress inline styles to eliminate render-blocking CSS round-trips.', 'ultimate-seo-assistant' ); ?></p>
			</div>
			<label class="useoa-switch">
				<input type="checkbox" id="useoa_inline_small_css" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[inline_small_css]" value="1" <?php checked( ! empty( $useoa_opts['inline_small_css'] ) ); ?>>
				<span class="useoa-switch-track"></span>
			</label>
		</div>

		<div class="useoa-toggle-row">
			<div class="useoa-toggle-info">
				<label for="useoa_combine_css"><?php esc_html_e( 'Combine CSS Files', 'ultimate-seo-assistant' ); ?></label>
				<p><?php esc_html_e( 'Bundles multiple local screen/all stylesheets into a single CSS file to cut HTTP requests. Optional on HTTP/2 & HTTP/3 servers.', 'ultimate-seo-assistant' ); ?></p>
			</div>
			<label class="useoa-switch">
				<input type="checkbox" id="useoa_combine_css" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[combine_css]" value="1" <?php checked( ! empty( $useoa_opts['combine_css'] ) ); ?>>
				<span class="useoa-switch-track"></span>
			</label>
		</div>

		<div class="useoa-toggle-row">
			<div class="useoa-toggle-info">
				<label for="useoa_preload_combined_css"><?php esc_html_e( 'Preload Combined CSS', 'ultimate-seo-assistant' ); ?></label>
				<p><?php esc_html_e( 'Emits a <link rel="preload" as="style"> hint for the combined stylesheet to accelerate First Contentful Paint.', 'ultimate-seo-assistant' ); ?></p>
			</div>
			<label class="useoa-switch">
				<input type="checkbox" id="useoa_preload_combined_css" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[preload_combined_css]" value="1" <?php checked( ! empty( $useoa_opts['preload_combined_css'] ) ); ?>>
				<span class="useoa-switch-track"></span>
			</label>
		</div>

		<div class="useoa-grid-2 useoa-mt-12">
			<div class="useoa-field">
				<label for="useoa_minify_css_exclude"><?php esc_html_e( 'Exclude Handles from CSS Minify', 'ultimate-seo-assistant' ); ?></label>
				<textarea id="useoa_minify_css_exclude" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[minify_css_exclude]" rows="2" class="useoa-textarea" placeholder="theme-custom-style"><?php echo esc_textarea( implode( "\n", (array) $useoa_opts['minify_css_exclude'] ) ); ?></textarea>
			</div>
			<div class="useoa-field">
				<label for="useoa_combine_css_exclude"><?php esc_html_e( 'Exclude Handles/Paths from CSS Combine', 'ultimate-seo-assistant' ); ?></label>
				<textarea id="useoa_combine_css_exclude" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[combine_css_exclude]" rows="2" class="useoa-textarea" placeholder="woocommerce-layout"><?php echo esc_textarea( implode( "\n", (array) $useoa_opts['combine_css_exclude'] ) ); ?></textarea>
			</div>
		</div>
	</article>

	<article class="useoa-card">
		<div class="useoa-card-head">
			<h3><?php esc_html_e( 'JavaScript Optimization', 'ultimate-seo-assistant' ); ?></h3>
		</div>

		<div class="useoa-toggle-row">
			<div class="useoa-toggle-info">
				<label for="useoa_defer_js"><?php esc_html_e( 'Defer Render-Blocking JavaScript', 'ultimate-seo-assistant' ); ?></label>
				<p><?php esc_html_e( 'Adds defer to non-excluded frontend scripts so HTML rendering finishes faster.', 'ultimate-seo-assistant' ); ?></p>
			</div>
			<label class="useoa-switch">
				<input type="checkbox" id="useoa_defer_js" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[defer_js]" value="1" <?php checked( ! empty( $useoa_opts['defer_js'] ) ); ?>>
				<span class="useoa-switch-track"></span>
			</label>
		</div>

		<div class="useoa-toggle-row">
			<div class="useoa-toggle-info">
				<label for="useoa_delay_js"><?php esc_html_e( 'Delay Non-Critical Third-Party JS Until User Interaction', 'ultimate-seo-assistant' ); ?></label>
				<p><?php esc_html_e( 'Delays matching analytics, chat, and ad scripts until scroll/click/keydown (passive listeners, bfcache-safe) to slash TBT and main-thread work.', 'ultimate-seo-assistant' ); ?></p>
			</div>
			<label class="useoa-switch">
				<input type="checkbox" id="useoa_delay_js" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[delay_js]" value="1" <?php checked( ! empty( $useoa_opts['delay_js'] ) ); ?>>
				<span class="useoa-switch-track"></span>
			</label>
		</div>

		<div class="useoa-grid-2 useoa-mt-12">
			<div class="useoa-field">
				<label for="useoa_delay_js_keywords"><?php esc_html_e( 'Delayed Third-Party Script Keywords (one keyword per line)', 'ultimate-seo-assistant' ); ?></label>
				<textarea id="useoa_delay_js_keywords" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[delay_js_keywords]" rows="3" class="useoa-textarea" placeholder="googletagmanager&#10;fbevents&#10;hotjar"><?php echo esc_textarea( implode( "\n", (array) $useoa_opts['delay_js_keywords'] ) ); ?></textarea>
			</div>
			<div class="useoa-field">
				<label for="useoa_defer_js_exclude"><?php esc_html_e( 'Exclude Handles/Paths from JS Defer', 'ultimate-seo-assistant' ); ?></label>
				<textarea id="useoa_defer_js_exclude" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[defer_js_exclude]" rows="3" class="useoa-textarea"><?php echo esc_textarea( implode( "\n", (array) $useoa_opts['defer_js_exclude'] ) ); ?></textarea>
			</div>
		</div>
	</article>

	<article class="useoa-card">
		<div class="useoa-card-head">
			<h3><?php esc_html_e( 'Web Fonts, Resource Hints & Bloat Cleanup', 'ultimate-seo-assistant' ); ?></h3>
		</div>

		<div class="useoa-toggle-row">
			<div class="useoa-toggle-info">
				<label for="useoa_optimize_web_fonts"><?php esc_html_e( 'Combine & Optimize Google Fonts', 'ultimate-seo-assistant' ); ?></label>
				<p><?php esc_html_e( 'Merges multiple enqueued Google Fonts stylesheets, enforces font-display=swap, and adds clean preconnect hints via WordPress core resource hints.', 'ultimate-seo-assistant' ); ?></p>
			</div>
			<label class="useoa-switch">
				<input type="checkbox" id="useoa_optimize_web_fonts" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[optimize_web_fonts]" value="1" <?php checked( ! empty( $useoa_opts['optimize_web_fonts'] ) ); ?>>
				<span class="useoa-switch-track"></span>
			</label>
		</div>

		<div class="useoa-toggle-row">
			<div class="useoa-toggle-info">
				<label for="useoa_remove_query_strings"><?php esc_html_e( 'Remove Query Strings (?ver=) from Static Resources', 'ultimate-seo-assistant' ); ?></label>
				<p><?php esc_html_e( 'Strips version query parameters from CSS and JavaScript asset URLs for cleaner CDN/proxy caching.', 'ultimate-seo-assistant' ); ?></p>
			</div>
			<label class="useoa-switch">
				<input type="checkbox" id="useoa_remove_query_strings" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[remove_query_strings]" value="1" <?php checked( ! empty( $useoa_opts['remove_query_strings'] ) ); ?>>
				<span class="useoa-switch-track"></span>
			</label>
		</div>

		<div class="useoa-toggle-row">
			<div class="useoa-toggle-info">
				<label for="useoa_disable_emojis"><?php esc_html_e( 'Disable WordPress Core Emojis', 'ultimate-seo-assistant' ); ?></label>
				<p><?php esc_html_e( 'Removes wp-emoji-release.min.js, inline emoji styles, and the WordPress core emoji DNS prefetch request.', 'ultimate-seo-assistant' ); ?></p>
			</div>
			<label class="useoa-switch">
				<input type="checkbox" id="useoa_disable_emojis" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[disable_emojis]" value="1" <?php checked( ! empty( $useoa_opts['disable_emojis'] ) ); ?>>
				<span class="useoa-switch-track"></span>
			</label>
		</div>

		<div class="useoa-toggle-row">
			<div class="useoa-toggle-info">
				<label for="useoa_disable_embeds"><?php esc_html_e( 'Disable WordPress oEmbed Script (wp-embed)', 'ultimate-seo-assistant' ); ?></label>
				<p><?php esc_html_e( 'Removes oEmbed discovery links and wp-embed.min.js to keep frontend request counts low.', 'ultimate-seo-assistant' ); ?></p>
			</div>
			<label class="useoa-switch">
				<input type="checkbox" id="useoa_disable_embeds" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[disable_embeds]" value="1" <?php checked( ! empty( $useoa_opts['disable_embeds'] ) ); ?>>
				<span class="useoa-switch-track"></span>
			</label>
		</div>

		<div class="useoa-toggle-row">
			<div class="useoa-toggle-info">
				<label for="useoa_disable_dashicons_frontend"><?php esc_html_e( 'Remove Dashicons CSS for Logged-Out Visitors', 'ultimate-seo-assistant' ); ?></label>
				<p><?php esc_html_e( 'Dequeues the ~35 KB WordPress Dashicons stylesheet on public pages while keeping it active for logged-in admins.', 'ultimate-seo-assistant' ); ?></p>
			</div>
			<label class="useoa-switch">
				<input type="checkbox" id="useoa_disable_dashicons_frontend" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[disable_dashicons_frontend]" value="1" <?php checked( ! empty( $useoa_opts['disable_dashicons_frontend'] ) ); ?>>
				<span class="useoa-switch-track"></span>
			</label>
		</div>

		<div class="useoa-toggle-row">
			<div class="useoa-toggle-info">
				<label for="useoa_clean_head_bloat"><?php esc_html_e( 'Clean Unnecessary WordPress Head Tags', 'ultimate-seo-assistant' ); ?></label>
				<p><?php esc_html_e( 'Removes RSD, WLWManifest, Shortlink, WP Generator, and adjacent post links from <head> for a leaner HTML document.', 'ultimate-seo-assistant' ); ?></p>
			</div>
			<label class="useoa-switch">
				<input type="checkbox" id="useoa_clean_head_bloat" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[clean_head_bloat]" value="1" <?php checked( ! empty( $useoa_opts['clean_head_bloat'] ) ); ?>>
				<span class="useoa-switch-track"></span>
			</label>
		</div>

		<div class="useoa-grid-3 useoa-mt-12">
			<div class="useoa-field">
				<label for="useoa_preconnect_urls"><?php esc_html_e( 'Preconnect Critical Origins (one origin per line)', 'ultimate-seo-assistant' ); ?></label>
				<textarea id="useoa_preconnect_urls" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[preconnect_urls]" rows="3" class="useoa-textarea" placeholder="https://fonts.gstatic.com&#10;https://cdn.example.com"><?php echo esc_textarea( implode( "\n", (array) $useoa_opts['preconnect_urls'] ) ); ?></textarea>
			</div>

			<div class="useoa-field">
				<label for="useoa_fonts_preload_urls"><?php esc_html_e( 'Preload Local Font URLs (one .woff2/.woff URL per line)', 'ultimate-seo-assistant' ); ?></label>
				<textarea id="useoa_fonts_preload_urls" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[fonts_preload_urls]" rows="3" class="useoa-textarea" placeholder="https://example.com/wp-content/themes/my-theme/fonts/inter.woff2"><?php echo esc_textarea( implode( "\n", (array) $useoa_opts['fonts_preload_urls'] ) ); ?></textarea>
			</div>

			<div class="useoa-field">
				<label for="useoa_dns_prefetch_urls"><?php esc_html_e( 'DNS Prefetch External Domains (one domain per line)', 'ultimate-seo-assistant' ); ?></label>
				<textarea id="useoa_dns_prefetch_urls" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[dns_prefetch_urls]" rows="3" class="useoa-textarea" placeholder="cdn.example.com&#10;fonts.gstatic.com"><?php echo esc_textarea( implode( "\n", (array) $useoa_opts['dns_prefetch_urls'] ) ); ?></textarea>
			</div>
		</div>
	</article>

	<div class="useoa-form-footer">
		<button type="submit" class="useoa-btn useoa-btn-primary">
			<?php esc_html_e( 'Save Frontend Settings', 'ultimate-seo-assistant' ); ?>
		</button>
	</div>
</form>
<?php
};
