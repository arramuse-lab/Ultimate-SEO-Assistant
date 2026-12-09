<?php
/**
 * Frontend HTML enhancement pipeline using WordPress 6.9+ template enhancement output buffer.
 *
 * Strictly transforms HTML via WordPress Core's managed wp_template_enhancement_output_buffer
 * filter without opening unclosed output buffers or writing page caches.
 *
 * @package Digitaluna_Technical_SEO_Assistant
 */

namespace Digitaluna_Technical_SEO_Assistant;

defined( 'ABSPATH' ) || exit;

/**
 * Coordinates HTML output transformations safely on public HTML views via WordPress Core buffering.
 */
class Parser {

	/**
	 * Register template enhancement hook only when at least one HTML-pass optimization is active.
	 */
	public function register_hooks(): void {
		if ( ! $this->should_enhance_html() ) {
			return;
		}

		add_action( 'template_redirect', array( $this, 'maybe_hook_template_buffer' ), 1 );
	}

	/**
	 * Determine if the current request has any enabled HTML-pass optimizations.
	 *
	 * @return bool
	 */
	private function should_enhance_html(): bool {
		if (
			is_admin() ||
			wp_doing_ajax() ||
			wp_doing_cron() ||
			( defined( 'REST_REQUEST' ) && REST_REQUEST ) ||
			( defined( 'WP_CLI' ) && WP_CLI ) ||
			Plugin::is_builder_request()
		) {
			return false;
		}

		return (
			Options::is_enabled( 'fix_insecure_content' ) ||
			Options::is_enabled( 'delay_js' ) ||
			'' !== trim( (string) Options::get( 'cdn_url', '' ) ) ||
			Options::is_enabled( 'add_image_dimensions' ) ||
			Options::is_enabled( 'preload_lcp_image' ) ||
			Options::is_enabled( 'youtube_facade' ) ||
			Options::is_enabled( 'minify_html' ) ||
			( Options::is_enabled( 'webp_enabled' ) && 'picture' === Options::get( 'webp_delivery_mode', 'picture' ) )
		);
	}

	/**
	 * Attach to WordPress 6.9+ template enhancement output buffer after conditional tags are ready.
	 */
	public function maybe_hook_template_buffer(): void {
		if (
			is_feed() ||
			is_robots() ||
			is_trackback() ||
			is_embed() ||
			is_preview() ||
			is_customize_preview()
		) {
			return;
		}

		add_filter( 'wp_template_enhancement_output_buffer', array( $this, 'transform_html' ), 20 );
	}

	/**
	 * Execute enabled HTML optimization passes in deterministic order.
	 *
	 * @param string $html Rendered page HTML from WordPress template enhancement buffer.
	 * @return string
	 */
	public function transform_html( $html ) {
		if ( ! is_string( $html ) || '' === $html || false === stripos( $html, '</html>' ) ) {
			return (string) $html;
		}

		// Skip XML documents and AMP pages.
		$head_sample = substr( ltrim( $html ), 0, 250 );
		if ( 0 === strpos( $head_sample, '<?xml' ) || preg_match( '/<html\b[^>]*\b(?:amp|⚡)(?=[\s>])/i', $head_sample ) ) {
			return $html;
		}

		// 1. Mixed-content HTTPS upgrade.
		$html = Ssl::fix_insecure_content( $html );

		// 2. Add missing image width/height (CLS prevention), normalize duplicate attributes, YouTube facades, and LCP image preload.
		$html = Media::add_missing_image_dimensions( $html );
		$html = Media::normalize_img_attributes( $html );
		$html = Media::replace_youtube_with_facade( $html );
		$html = Media::preload_lcp_image_in_html( $html );

		// 3. WebP <picture> delivery rewrite (if enabled).
		if ( Options::is_enabled( 'webp_enabled' ) && 'picture' === Options::get( 'webp_delivery_mode', 'picture' ) ) {
			$html = Media::rewrite_images_to_picture( $html );
		}

		// 4. Delay non-critical third-party JavaScript until user interaction.
		$html = Frontend::delay_js_in_html( $html );

		// 5. Optional static asset CDN URL rewriting.
		$html = Frontend::rewrite_cdn_urls( $html );

		// 6. HTML minification (honoring URL exclusions).
		if ( Options::is_enabled( 'minify_html' ) && ! $this->is_current_url_excluded_from_html_minify() ) {
			$html = Minifier::minify_html( $html );
		}

		return $html;
	}

	/**
	 * Check whether the current request URI matches any user-excluded HTML minify patterns.
	 *
	 * @return bool
	 */
	private function is_current_url_excluded_from_html_minify(): bool {
		$excluded = Options::get( 'minify_html_exclude_urls', array() );
		if ( ! is_array( $excluded ) || empty( $excluded ) ) {
			return false;
		}

		$current = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';

		foreach ( $excluded as $pattern ) {
			$pattern = trim( (string) $pattern );
			if ( '' === $pattern ) {
				continue;
			}
			if ( false !== stripos( $current, $pattern ) ) {
				return true;
			}
		}

		return false;
	}
}
