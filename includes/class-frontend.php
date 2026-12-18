<?php
/**
 * Frontend asset optimization: CSS minify/inline/combine, JS defer & delay, query strings, bloat cleanup.
 *
 * Uses WordPress native enqueue APIs ($wp_styles, wp_enqueue_style, wp_enqueue_script,
 * wp_add_inline_style, WP_HTML_Tag_Processor) with zero raw <script>/<style>/<link rel="stylesheet">
 * tags and zero generated JavaScript files on disk.
 *
 * @package Digitaluna_Technical_SEO_Assistant
 */

namespace Digitaluna_Technical_SEO_Assistant;

defined( 'ABSPATH' ) || exit;

/**
 * Optimizes enqueued stylesheets, scripts, query strings, CDN URLs, and WordPress core bloat.
 */
class Frontend {

	/**
	 * Built-in CSS handles never minified, inlined, or combined to prevent core or editor regressions.
	 *
	 * @var array<int, string>
	 */
	private $default_css_exclude = array(
		'admin-bar',
		'dashicons',
		'digitaluna-technical-seo-assistant-combined-css',
		'digitaluna-technical-seo-assistant-youtube-facade',
	);

	/**
	 * Built-in JS handles never deferred to prevent core or plugin regressions.
	 *
	 * @var array<int, string>
	 */
	private $default_js_exclude = array(
		'admin-bar',
		'wp-i18n',
		'wp-hooks',
		'digitaluna-technical-seo-assistant-delay-loader',
		'digitaluna-technical-seo-assistant-youtube-facade',
	);

	/**
	 * Register frontend hooks.
	 */
	public function register_hooks() {
		// Daily disk cap check for generated CSS files (only scheduled when CSS disk features are enabled).
		add_action( 'digitaluna_technical_seo_assistant_assets_gc_cron', array( Assets_Store::class, 'maybe_garbage_collect' ) );

		// Disable emojis globally (head + feeds + email + TinyMCE) when enabled.
		if ( Options::is_enabled( 'disable_emojis' ) ) {
			$this->register_emoji_removal_hooks();
		}

		// Disable WordPress oEmbed host scripts & discovery links (cuts extra JS requests).
		if ( Options::is_enabled( 'disable_embeds' ) ) {
			$this->register_embed_removal_hooks();
		}

		// Remove unnecessary head meta tags (RSD, WLWManifest, Shortlink, WP Generator).
		if ( Options::is_enabled( 'clean_head_bloat' ) ) {
			$this->register_head_cleanup_hooks();
		}

		if ( is_admin() || Plugin::is_builder_request() ) {
			return;
		}

		// Dequeue dashicons CSS on frontend for logged-out visitors.
		if ( Options::is_enabled( 'disable_dashicons_frontend' ) ) {
			add_action( 'wp_enqueue_scripts', array( $this, 'dequeue_frontend_dashicons' ), 100 );
		}

		// Enqueue lightweight passive interaction loader when Delay Third-Party JS is enabled.
		if ( Options::is_enabled( 'delay_js' ) ) {
			add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_delay_loader' ), 20 );
		}

		// Remove ?ver= query strings from static CSS/JS resources.
		if ( Options::is_enabled( 'remove_query_strings' ) ) {
			add_filter( 'style_loader_src', array( $this, 'strip_query_strings' ), 15 );
			add_filter( 'script_loader_src', array( $this, 'strip_query_strings' ), 15 );
		}

		// Defer non-excluded render-blocking JS via WP_HTML_Tag_Processor.
		if ( Options::is_enabled( 'defer_js' ) ) {
			add_filter( 'script_loader_tag', array( $this, 'add_defer_attribute' ), 20, 3 );
		}

		// Inline small local stylesheets (<= 4 KB) natively via $wp_styles + wp_add_inline_style.
		if ( Options::is_enabled( 'inline_small_css' ) ) {
			add_action( 'wp_print_styles', array( $this, 'inline_small_enqueued_styles' ), 8 );
			add_action( 'wp_print_footer_scripts', array( $this, 'inline_small_enqueued_styles' ), 8 );
		}

		// Combine eligible local enqueued stylesheets via wp_enqueue_style (CSS-only Assets_Store).
		if ( Options::is_enabled( 'combine_css' ) ) {
			add_action( 'wp_print_styles', array( $this, 'combine_enqueued_styles' ), 9 );
			if ( Options::is_enabled( 'preload_combined_css' ) ) {
				add_filter( 'style_loader_tag', array( $this, 'maybe_preload_combined_css' ), 20, 4 );
			}
		}

		// Individual local CSS file minification at print time (CSS-only Assets_Store).
		if ( Options::is_enabled( 'minify_css' ) ) {
			add_action( 'wp_print_styles', array( $this, 'minify_enqueued_styles' ), 11 );
			add_action( 'wp_print_footer_scripts', array( $this, 'minify_enqueued_styles' ), 11 );
		}
	}

	/**
	 * Enqueue the passive interaction loader for delayed third-party scripts.
	 */
	public function enqueue_delay_loader() {
		wp_enqueue_script(
			'digitaluna-technical-seo-assistant-delay-loader',
			DIGITALUNA_TECHNICAL_SEO_ASSISTANT_URL . 'assets/js/delay-loader.js',
			array(),
			DIGITALUNA_TECHNICAL_SEO_ASSISTANT_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}

	/**
	 * Disable WordPress oEmbed scripts and head discovery tags.
	 */
	private function register_embed_removal_hooks() {
		remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
		remove_action( 'wp_head', 'wp_oembed_add_host_js' );
		add_filter( 'embed_oembed_discover', '__return_false' );
		add_action(
			'wp_footer',
			static function () {
				wp_deregister_script( 'wp-embed' );
			}
		);
	}

	/**
	 * Remove non-essential discovery and generator tags from <head>.
	 */
	private function register_head_cleanup_hooks() {
		remove_action( 'wp_head', 'rsd_link' );
		remove_action( 'wp_head', 'wlwmanifest_link' );
		remove_action( 'wp_head', 'wp_shortlink_wp_head', 10 );
		remove_action( 'wp_head', 'wp_generator' );
		remove_action( 'wp_head', 'rest_output_link_wp_head', 10 );
		remove_action( 'wp_head', 'adjacent_posts_rel_link_wp_head', 10 );
		add_filter( 'the_generator', '__return_empty_string' );

		// Also remove third-party page builder generator tags (e.g. WPBakery Page Builder).
		add_action(
			'init',
			static function () {
				if ( function_exists( 'visual_composer' ) ) {
					$vc = visual_composer();
					if ( is_object( $vc ) && method_exists( $vc, 'addMetaData' ) ) {
						remove_action( 'wp_head', array( $vc, 'addMetaData' ) );
					}
				}
			},
			100
		);
	}

	/**
	 * Remove Dashicons stylesheet for non-logged-in frontend visitors.
	 */
	public function dequeue_frontend_dashicons() {
		if ( ! is_user_logged_in() ) {
			wp_deregister_style( 'dashicons' );
		}
	}

	/**
	 * Disable WordPress emoji scripts, styles (including WP 6.4+ wp_enqueue_emoji_styles), and DNS prefetch.
	 */
	private function register_emoji_removal_hooks() {
		remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
		remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
		remove_action( 'wp_print_styles', 'print_emoji_styles' );
		remove_action( 'admin_print_styles', 'print_emoji_styles' );
		remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
		remove_action( 'admin_enqueue_scripts', 'wp_enqueue_emoji_styles' );
		remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
		remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
		remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
		add_filter( 'option_use_smilies', '__return_false' );
		add_filter( 'tiny_mce_plugins', array( $this, 'filter_tinymce_emojis' ) );
		add_filter( 'wp_resource_hints', array( $this, 'filter_emoji_resource_hints' ), 10, 2 );
	}

	/**
	 * Strip wpemoji from TinyMCE plugins.
	 *
	 * @param mixed $plugins TinyMCE plugins.
	 * @return array<int, string>
	 */
	public function filter_tinymce_emojis( $plugins ) {
		if ( ! is_array( $plugins ) ) {
			return array();
		}
		return array_values( array_diff( $plugins, array( 'wpemoji' ) ) );
	}

	/**
	 * Remove WordPress.org emoji CDN from dns-prefetch resource hints.
	 *
	 * @param mixed $urls          Resource hint URLs.
	 * @param mixed $relation_type Hint relation type.
	 * @return array<int, mixed>
	 */
	public function filter_emoji_resource_hints( $urls, $relation_type = '' ) {
		if ( ! is_array( $urls ) ) {
			return array();
		}

		if ( 'dns-prefetch' !== (string) $relation_type ) {
			return $urls;
		}

		return array_values(
			array_filter(
				$urls,
				static function ( $item ) {
					$href = is_array( $item ) ? (string) ( $item['href'] ?? '' ) : (string) $item;
					return false === strpos( $href, '/images/core/emoji/' );
				}
			)
		);
	}

	/**
	 * Remove version query string (`?ver=`) from static asset URLs.
	 *
	 * @param mixed $src Asset URL.
	 * @return mixed
	 */
	public function strip_query_strings( $src ) {
		if ( ! is_string( $src ) || '' === $src || false === strpos( $src, 'ver=' ) ) {
			return $src;
		}

		// Keep Google Fonts family queries intact.
		if ( false !== stripos( $src, 'fonts.googleapis.com' ) ) {
			return $src;
		}

		return remove_query_arg( 'ver', $src );
	}

	/**
	 * Add `defer` attribute to frontend scripts via WP_HTML_Tag_Processor unless excluded or already async/defer/module.
	 *
	 * @param mixed $tag    Script HTML tag.
	 * @param mixed $handle Registered script handle.
	 * @param mixed $src    Script source URL.
	 * @return mixed
	 */
	public function add_defer_attribute( $tag, $handle = '', $src = '' ) {
		if ( ! is_string( $tag ) || ! is_string( $src ) || '' === $src ) {
			return $tag;
		}

		$excluded = array_merge(
			$this->default_js_exclude,
			(array) Options::get( 'defer_js_exclude', array() )
		);
		$excluded = (array) apply_filters( 'digitaluna_technical_seo_assistant_defer_js_exclude', $excluded );

		$handle_str = (string) $handle;
		foreach ( $excluded as $token ) {
			$token = trim( (string) $token );
			if ( '' !== $token && ( $token === $handle_str || false !== stripos( $src, $token ) ) ) {
				return $tag;
			}
		}

		if ( ! class_exists( '\WP_HTML_Tag_Processor' ) ) {
			return $tag;
		}

		$processor = new \WP_HTML_Tag_Processor( $tag );
		while ( $processor->next_tag( 'SCRIPT' ) ) {
			$script_src = $processor->get_attribute( 'src' );
			if ( ! is_string( $script_src ) || '' === $script_src ) {
				continue;
			}
			if ( null !== $processor->get_attribute( 'defer' ) || null !== $processor->get_attribute( 'async' ) ) {
				continue;
			}
			$type = $processor->get_attribute( 'type' );
			if ( is_string( $type ) && 'module' === strtolower( trim( $type ) ) ) {
				continue;
			}
			$processor->set_attribute( 'defer', true );
		}

		return $processor->get_updated_html();
	}

	/**
	 * Inline small local enqueued stylesheets (<= 4 KB) natively via $wp_styles and wp_add_inline_style().
	 */
	public function inline_small_enqueued_styles(): void {
		global $wp_styles;
		if ( ! ( $wp_styles instanceof \WP_Styles ) || empty( $wp_styles->queue ) ) {
			return;
		}

		static $inlined_total = 0;

		$max_bytes       = (int) apply_filters( 'digitaluna_technical_seo_assistant_inline_css_max_bytes', 4096 );
		$max_total_bytes = (int) apply_filters( 'digitaluna_technical_seo_assistant_inline_css_max_total_bytes', 16384 );
		$excluded        = array_merge(
			$this->default_css_exclude,
			(array) Options::get( 'minify_css_exclude', array() )
		);

		foreach ( $wp_styles->queue as $handle ) {
			if ( $inlined_total >= $max_total_bytes ) {
				break;
			}

			if ( in_array( $handle, $excluded, true ) || ! isset( $wp_styles->registered[ $handle ] ) ) {
				continue;
			}

			$obj = $wp_styles->registered[ $handle ];
			if ( empty( $obj->src ) || ! is_string( $obj->src ) ) {
				continue;
			}

			// Skip non-screen/all media, conditional styles, or RTL-swapped stylesheets.
			$media = is_string( $obj->args ) ? strtolower( trim( $obj->args ) ) : 'all';
			if ( '' !== $media && 'all' !== $media && 'screen' !== $media ) {
				continue;
			}
			if ( ! empty( $obj->extra['conditional'] ) || ! empty( $obj->extra['alt'] ) ) {
				continue;
			}

			$skip = false;
			foreach ( $excluded as $token ) {
				if ( '' !== $token && false !== strpos( $obj->src, $token ) ) {
					$skip = true;
					break;
				}
			}
			if ( $skip ) {
				continue;
			}

			$local = self::url_to_local_path( $obj->src );
			if ( false === $local || ! is_readable( $local ) ) {
				continue;
			}

			$size = (int) @filesize( $local );
			if ( $size <= 0 || $size > $max_bytes ) {
				continue;
			}

			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			$raw = @file_get_contents( $local );
			if ( ! is_string( $raw ) || '' === trim( $raw ) || false !== stripos( $raw, '@import' ) ) {
				continue;
			}

			$min = Minifier::minify_css( $raw, self::normalize_asset_url( $obj->src ) );
			if ( '' === $min ) {
				continue;
			}

			$min_len = strlen( $min );
			if ( ( $inlined_total + $min_len ) > $max_total_bytes ) {
				continue;
			}

			// Preserve cascade order if existing inline CSS is already attached to this handle.
			$existing_after = $wp_styles->get_data( $handle, 'after' );
			$wp_styles->registered[ $handle ]->src = false;

			if ( is_array( $existing_after ) && ! empty( $existing_after ) ) {
				array_unshift( $existing_after, $min );
				$wp_styles->add_data( $handle, 'after', $existing_after );
			} else {
				wp_add_inline_style( $handle, $min );
			}

			$inlined_total += $min_len;
		}
	}

	/**
	 * Combine eligible local enqueued stylesheets into a single static CSS file via wp_enqueue_style().
	 */
	public function combine_enqueued_styles(): void {
		global $wp_styles;
		if ( ! ( $wp_styles instanceof \WP_Styles ) || empty( $wp_styles->queue ) ) {
			return;
		}

		$excluded_tokens = array_merge(
			$this->default_css_exclude,
			(array) Options::get( 'combine_css_exclude', array() )
		);
		$excluded_tokens = (array) apply_filters( 'digitaluna_technical_seo_assistant_combine_css_exclude', $excluded_tokens );

		$targets     = array();
		$hash_inputs = array();

		foreach ( $wp_styles->queue as $handle ) {
			if ( in_array( $handle, $excluded_tokens, true ) || ! isset( $wp_styles->registered[ $handle ] ) ) {
				continue;
			}

			$obj = $wp_styles->registered[ $handle ];
			if ( empty( $obj->src ) || ! is_string( $obj->src ) ) {
				continue;
			}

			// Skip special media queries, conditional, or alternate stylesheets.
			$media = is_string( $obj->args ) ? strtolower( trim( $obj->args ) ) : 'all';
			if ( '' !== $media && 'all' !== $media && 'screen' !== $media ) {
				continue;
			}
			if ( ! empty( $obj->extra['conditional'] ) || ! empty( $obj->extra['alt'] ) ) {
				continue;
			}

			$skip = false;
			foreach ( $excluded_tokens as $token ) {
				if ( '' !== $token && ( $token === $handle || false !== strpos( $obj->src, $token ) ) ) {
					$skip = true;
					break;
				}
			}
			if ( $skip ) {
				continue;
			}

			$local = self::url_to_local_path( $obj->src );
			if ( false === $local || ! is_readable( $local ) ) {
				continue;
			}

			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			$raw = @file_get_contents( $local );
			if ( ! is_string( $raw ) || '' === trim( $raw ) || false !== stripos( $raw, '@import' ) ) {
				continue;
			}

			$targets[]     = array(
				'handle' => $handle,
				'path'   => $local,
				'url'    => self::normalize_asset_url( $obj->src ),
				'raw'    => $raw,
			);
			$hash_inputs[] = $local . '|' . (int) filemtime( $local );
		}

		if ( count( $targets ) < 2 ) {
			return;
		}

		$bundle_file = 'bundle-' . substr( md5( implode( ';', $hash_inputs ) ), 0, 16 ) . '.css';
		$bundle_url  = Assets_Store::get_url_if_exists( $bundle_file );

		if ( false === $bundle_url ) {
			$combined = '';
			foreach ( $targets as $item ) {
				// Strip @charset rules that are only valid at top of file.
				$raw       = preg_replace( '/@charset\s+["\'][^"\']+["\']\s*;/i', '', $item['raw'] ) ?? $item['raw'];
				$combined .= Minifier::minify_css( $raw, $item['url'] ) . "\n";
			}

			if ( '' === trim( $combined ) ) {
				return;
			}

			$bundle_url = Assets_Store::put( $bundle_file, $combined );
			if ( false === $bundle_url ) {
				return;
			}
		}

		// Collect any attached inline styles in order so they print after the combined stylesheet.
		$collected_after = array();
		foreach ( $targets as $item ) {
			$handle = $item['handle'];
			$after  = $wp_styles->get_data( $handle, 'after' );
			if ( is_array( $after ) && ! empty( $after ) ) {
				foreach ( $after as $inline_css ) {
					if ( is_string( $inline_css ) && '' !== trim( $inline_css ) ) {
						$collected_after[] = $inline_css;
					}
				}
			}
			wp_dequeue_style( $handle );
		}

		// Enqueue combined static CSS cleanly through WordPress Core.
		// phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- Content-hashed filename provides cache busting.
		wp_enqueue_style( 'digitaluna-technical-seo-assistant-combined-css', $bundle_url, array(), null, 'all' );

		if ( ! empty( $collected_after ) ) {
			wp_add_inline_style( 'digitaluna-technical-seo-assistant-combined-css', implode( "\n", $collected_after ) );
		}
	}

	/**
	 * Detect active third-party CSS minification/combining plugins that rewrite stylesheet hrefs
	 * in an output buffer (which would cause a <link rel="preload"> URL mismatch and double download).
	 *
	 * @return string Detected plugin name, or empty string if none.
	 */
	public static function detect_external_css_minifier(): string {
		// WP Fastest Cache (Minify CSS / Minify CSS Plus / Combine CSS).
		if ( class_exists( 'WpFastestCache', false ) ) {
			$wpfc_raw = get_option( 'WpFastestCache', '' );
			$wpfc     = is_string( $wpfc_raw ) ? json_decode( $wpfc_raw, true ) : ( is_array( $wpfc_raw ) ? $wpfc_raw : array() );
			if (
				is_array( $wpfc ) &&
				(
					! empty( $wpfc['wpFastestCacheMinifyCss'] ) ||
					! empty( $wpfc['wpFastestCacheMinifyCssPowerFul'] ) ||
					! empty( $wpfc['wpFastestCacheCombineCss'] )
				)
			) {
				return 'WP Fastest Cache';
			}
		}

		// Autoptimize CSS optimization.
		if ( defined( 'AUTOPTIMIZE_PLUGIN_VERSION' ) && ! empty( get_option( 'autoptimize_css' ) ) ) {
			return 'Autoptimize';
		}

		// LiteSpeed Cache CSS minify/combine.
		if (
			defined( 'LSCWP_V' ) &&
			( ! empty( get_option( 'litespeed.conf.optm-css_min' ) ) || ! empty( get_option( 'litespeed.conf.optm-css_comb' ) ) )
		) {
			return 'LiteSpeed Cache';
		}

		// WP Rocket CSS minify/combine.
		if ( defined( 'WP_ROCKET_VERSION' ) ) {
			$rocket = get_option( 'wp_rocket_settings', array() );
			if ( is_array( $rocket ) && ( ! empty( $rocket['minify_css'] ) || ! empty( $rocket['minify_concatenate_css'] ) ) ) {
				return 'WP Rocket';
			}
		}

		return '';
	}

	/**
	 * Prepend a <link rel="preload" as="style"> hint before the enqueued combined CSS stylesheet.
	 * Automatically skips when an external CSS minifier will rewrite the stylesheet URL.
	 *
	 * @param mixed $html   Stylesheet HTML tag.
	 * @param mixed $handle Stylesheet handle.
	 * @param mixed $href   Stylesheet URL.
	 * @param mixed $media  Stylesheet media attribute.
	 * @return string
	 */
	public function maybe_preload_combined_css( $html, $handle = '', $href = '', $media = '' ) {
		if ( 'digitaluna-technical-seo-assistant-combined-css' !== (string) $handle || ! is_string( $href ) || '' === $href ) {
			return (string) $html;
		}

		if ( '' !== self::detect_external_css_minifier() ) {
			return (string) $html;
		}

		$preload = '<link rel="preload" as="style" href="' . esc_url( $href ) . '">' . "\n";
		return $preload . (string) $html;
	}

	/**
	 * Minify individual enqueued local CSS files and point $wp_styles to static generated CSS copies.
	 */
	public function minify_enqueued_styles(): void {
		global $wp_styles;
		if ( ! ( $wp_styles instanceof \WP_Styles ) || empty( $wp_styles->queue ) ) {
			return;
		}

		$excluded = array_merge(
			$this->default_css_exclude,
			(array) Options::get( 'minify_css_exclude', array() )
		);
		$excluded = (array) apply_filters( 'digitaluna_technical_seo_assistant_minify_css_exclude', $excluded );

		$assets_dir      = Assets_Store::dir();
		$assets_dir_real = '' !== $assets_dir ? realpath( $assets_dir ) : false;
		$assets_prefix   = is_string( $assets_dir_real )
			? rtrim( $assets_dir_real, DIRECTORY_SEPARATOR ) . DIRECTORY_SEPARATOR
			: ( '' !== $assets_dir ? rtrim( $assets_dir, DIRECTORY_SEPARATOR ) . DIRECTORY_SEPARATOR : '' );

		foreach ( $wp_styles->queue as $handle ) {
			if ( in_array( $handle, $excluded, true ) || ! isset( $wp_styles->registered[ $handle ] ) ) {
				continue;
			}

			$obj = $wp_styles->registered[ $handle ];
			if ( empty( $obj->src ) || ! is_string( $obj->src ) ) {
				continue;
			}

			$skip = false;
			foreach ( $excluded as $token ) {
				if ( '' !== $token && ( $token === $handle || false !== strpos( $obj->src, $token ) ) ) {
					$skip = true;
					break;
				}
			}
			if ( $skip ) {
				continue;
			}

			$local_path = self::url_to_local_path( $obj->src );
			if ( false === $local_path || ! is_readable( $local_path ) ) {
				continue;
			}

			// Skip files already minified or inside our own generated CSS directory.
			if ( ( '' !== $assets_prefix && 0 === strpos( $local_path, $assets_prefix ) ) || preg_match( '/\.min\.css$/i', $local_path ) ) {
				continue;
			}

			$mtime    = (int) filemtime( $local_path );
			$filename = 'min-' . substr( md5( $local_path . '|' . $mtime ), 0, 16 ) . '.css';
			$cached   = Assets_Store::get_url_if_exists( $filename );

			if ( false === $cached ) {
				// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
				$raw = @file_get_contents( $local_path );
				if ( ! is_string( $raw ) || '' === trim( $raw ) ) {
					continue;
				}
				$min    = Minifier::minify_css( $raw, self::normalize_asset_url( $obj->src ) );
				$cached = Assets_Store::put( $filename, $min );
			}

			if ( false !== $cached ) {
				$wp_styles->registered[ $handle ]->src = $cached;
			}
		}
	}

	/**
	 * Convert a local site asset URL into a validated absolute server path using runtime
	 * WordPress directory functions (uploads, themes, plugins) with separator-bounded realpath checks.
	 *
	 * @param string $url Asset URL (absolute or root-relative).
	 * @return string|false
	 */
	public static function url_to_local_path( string $url ) {
		$clean_url = strtok( trim( $url ), '?#' );
		if ( ! is_string( $clean_url ) || '' === $clean_url ) {
			return false;
		}

		$site_host = wp_parse_url( site_url( '/' ), PHP_URL_HOST );
		$home_host = wp_parse_url( home_url( '/' ), PHP_URL_HOST );
		$url_host  = wp_parse_url( $clean_url, PHP_URL_HOST );

		if ( is_string( $url_host ) && '' !== $url_host && $url_host !== $site_host && $url_host !== $home_host ) {
			return false;
		}

		$url_path = (string) wp_parse_url( $clean_url, PHP_URL_PATH );
		if ( '' === $url_path ) {
			return false;
		}

		foreach ( self::get_local_directory_mappings() as $mapping ) {
			$prefix = rtrim( $mapping['url_path'], '/' ) . '/';
			if ( 0 === strpos( $url_path, $prefix ) ) {
				$relative = substr( $url_path, strlen( $prefix ) );
				$resolved = self::resolve_path_within_base( $mapping['dir'], $relative );
				if ( false !== $resolved ) {
					return $resolved;
				}
			}
		}

		return false;
	}

	/**
	 * Return runtime URL-path to filesystem-directory mappings derived exclusively from
	 * WordPress core location functions (wp_upload_dir, get_theme_root, plugin_dir_path/plugins_url).
	 *
	 * @return array<int, array{url_path:string,dir:string}>
	 */
	private static function get_local_directory_mappings(): array {
		$mappings = array();

		$upload = wp_upload_dir();
		if ( is_array( $upload ) && empty( $upload['error'] ) && ! empty( $upload['baseurl'] ) && ! empty( $upload['basedir'] ) ) {
			$upload_url_path = (string) wp_parse_url( (string) $upload['baseurl'], PHP_URL_PATH );
			if ( '' !== $upload_url_path ) {
				$mappings[] = array(
					'url_path' => $upload_url_path,
					'dir'      => (string) $upload['basedir'],
				);
			}
		}

		$theme_url_path = (string) wp_parse_url( get_theme_root_uri(), PHP_URL_PATH );
		$theme_dir      = get_theme_root();
		if ( '' !== $theme_url_path && is_string( $theme_dir ) && '' !== $theme_dir ) {
			$mappings[] = array(
				'url_path' => $theme_url_path,
				'dir'      => $theme_dir,
			);
		}

		$plugins_url_path = (string) wp_parse_url( plugins_url(), PHP_URL_PATH );
		$plugins_dir      = dirname( untrailingslashit( plugin_dir_path( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_FILE ) ) );
		if ( '' !== $plugins_url_path && '' !== $plugins_dir ) {
			$mappings[] = array(
				'url_path' => $plugins_url_path,
				'dir'      => $plugins_dir,
			);
		}

		return $mappings;
	}

	/**
	 * Resolve a relative asset path strictly inside a canonical base directory using a
	 * separator-bounded realpath() prefix check to prevent traversal and sibling-directory matches.
	 *
	 * @param string $base_dir      Base directory path.
	 * @param string $relative_path Relative path inside base directory.
	 * @return string|false Canonical file path, or false if invalid or outside base directory.
	 */
	private static function resolve_path_within_base( string $base_dir, string $relative_path ) {
		if ( '' === $base_dir || '' === $relative_path || false !== strpos( $relative_path, "\0" ) ) {
			return false;
		}

		$decoded = rawurldecode( $relative_path );
		if ( false !== strpos( $decoded, "\0" ) || preg_match( '#(^|[\\\\/])\.\.([\\\\/]|$)#', $decoded ) ) {
			return false;
		}

		$real_base = realpath( $base_dir );
		if ( false === $real_base || ! is_dir( $real_base ) ) {
			return false;
		}

		$real_base_bounded = rtrim( $real_base, DIRECTORY_SEPARATOR ) . DIRECTORY_SEPARATOR;
		$normalized_rel    = ltrim( str_replace( '\\', '/', $decoded ), '/' );
		$real_path         = realpath( $real_base_bounded . $normalized_rel );

		if ( false === $real_path || ! is_file( $real_path ) ) {
			return false;
		}

		if ( 0 !== strpos( $real_path, $real_base_bounded ) ) {
			return false;
		}

		return $real_path;
	}

	/**
	 * Delay matching non-critical third-party JavaScript until first user interaction
	 * (or 5s fallback) using WP_HTML_Tag_Processor and the enqueued delay-loader.js script.
	 *
	 * @param mixed $html Rendered HTML document.
	 * @return string
	 */
	public static function delay_js_in_html( $html ) {
		if ( ! is_string( $html ) || '' === $html || ! Options::is_enabled( 'delay_js' ) ) {
			return is_string( $html ) ? $html : '';
		}

		if ( ! class_exists( '\WP_HTML_Tag_Processor' ) ) {
			return $html;
		}

		$keywords = (array) Options::get( 'delay_js_keywords', array() );
		$keywords = array_values( array_filter( array_map( 'trim', $keywords ) ) );
		if ( empty( $keywords ) ) {
			return self::strip_unused_delay_loader_tag( $html );
		}

		// Automatically pair inline fbq() calls when fbevents is delayed to prevent ReferenceError.
		$lower_keywords = array_map( 'strtolower', $keywords );
		if ( in_array( 'fbevents', $lower_keywords, true ) && ! in_array( 'fbq(', $lower_keywords, true ) ) {
			$keywords[] = 'fbq(';
		}

		$processor     = new \WP_HTML_Tag_Processor( $html );
		$delayed_count = 0;

		while ( $processor->next_tag( 'SCRIPT' ) ) {
			$type      = $processor->get_attribute( 'type' );
			$norm_type = '';
			if ( is_string( $type ) && '' !== trim( $type ) ) {
				$norm_type = strtolower( trim( $type ) );
				if ( ! in_array( $norm_type, array( 'text/javascript', 'application/javascript', 'module' ), true ) ) {
					continue;
				}
			}

			$src  = (string) ( $processor->get_attribute( 'src' ) ?? '' );
			$id   = (string) ( $processor->get_attribute( 'id' ) ?? '' );
			$body = method_exists( $processor, 'get_modifiable_text' ) ? (string) $processor->get_modifiable_text() : '';

			// Never delay core jQuery or Digitaluna Technical SEO Assistant own scripts.
			if (
				preg_match( '/jquery(?:-core|-migrate)?(?:\.min)?\.js|digitaluna-technical-seo-assistant/i', $src ) ||
				preg_match( '/jquery(?:-core|-migrate)?|digitaluna-technical-seo-assistant/i', $id )
			) {
				continue;
			}

			// Never delay synchronous inline Google Consent Mode v2 default bootstrap scripts.
			if (
				'' === $src &&
				(
					false !== stripos( $id, 'consent-mode' ) ||
					preg_match( '/\bgtag\s*\(\s*["\']consent["\']\s*,\s*["\']default["\']/i', $body )
				)
			) {
				continue;
			}

			$matched = false;
			foreach ( $keywords as $kw ) {
				if (
					'' !== $kw &&
					(
						false !== stripos( $src, $kw ) ||
						false !== stripos( $id, $kw ) ||
						false !== stripos( $body, $kw )
					)
				) {
					$matched = true;
					break;
				}
			}

			if ( ! $matched ) {
				continue;
			}

			if ( 'module' === $norm_type ) {
				$processor->set_attribute( 'data-dtseo-type', 'module' );
			}
			$processor->set_attribute( 'type', 'text/dtseo-delayed' );
			if ( '' !== $src ) {
				$processor->set_attribute( 'data-dtseo-src', $src );
				$processor->remove_attribute( 'src' );
			}
			$delayed_count++;
		}

		$updated = $processor->get_updated_html();
		if ( 0 === $delayed_count ) {
			return self::strip_unused_delay_loader_tag( $updated );
		}

		return $updated;
	}

	/**
	 * Remove the enqueued delay-loader.js script tag when no scripts on the current page were delayed.
	 *
	 * @param string $html Rendered HTML document.
	 * @return string
	 */
	private static function strip_unused_delay_loader_tag( string $html ): string {
		return preg_replace(
			'/<script\b[^>]*\bid=["\']digitaluna-technical-seo-assistant-delay-loader-js["\'][^>]*>\s*<\/script>\s*/i',
			'',
			$html
		) ?? $html;
	}

	/**
	 * Rewrite local static asset URLs (uploads, themes, plugins) to a configured CDN origin.
	 *
	 * @param mixed $html Rendered HTML document.
	 * @return string
	 */
	public static function rewrite_cdn_urls( $html ) {
		if ( ! is_string( $html ) || '' === $html ) {
			return is_string( $html ) ? $html : '';
		}

		$cdn = rtrim( trim( (string) Options::get( 'cdn_url', '' ) ), '/' );
		if ( '' === $cdn || ! preg_match( '/^https?:\/\//i', $cdn ) ) {
			return $html;
		}

		$site_origin = rtrim( (string) home_url( '' ), '/' );
		if ( '' === $site_origin || 0 === strcasecmp( $site_origin, $cdn ) ) {
			return $html;
		}

		$path_prefixes = array();
		foreach ( self::get_local_directory_mappings() as $mapping ) {
			$clean_prefix = rtrim( $mapping['url_path'], '/' );
			if ( '' !== $clean_prefix ) {
				$path_prefixes[] = preg_quote( $clean_prefix, '/' );
			}
		}

		if ( empty( $path_prefixes ) ) {
			return $html;
		}

		$quoted_origin = preg_quote( $site_origin, '/' );
		$prefix_group  = implode( '|', array_unique( $path_prefixes ) );
		$exts          = 'css|js|jpe?g|png|gif|webp|avif|svg|ico|woff2?|ttf|otf|mp4|webm';
		$regex         = '/(' . $quoted_origin . ')((?:' . $prefix_group . ')\/[^"\'\s\)>]+\.(?:' . $exts . ')(?:\?[^"\'\s\)>]*)?)/i';

		return preg_replace( $regex, $cdn . '$2', $html ) ?? $html;
	}

	/**
	 * Ensure root-relative asset URLs resolve cleanly with site origin.
	 *
	 * @param string $url Raw asset URL.
	 * @return string
	 */
	private static function normalize_asset_url( string $url ): string {
		if ( 0 === strpos( $url, '//' ) ) {
			return ( is_ssl() ? 'https:' : 'http:' ) . $url;
		}
		if ( 0 === strpos( $url, '/' ) ) {
			return home_url( $url );
		}
		return $url;
	}
}
