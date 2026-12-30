<?php
/**
 * Centralized options schema, sanitization, and JSON import/export for Digitaluna Technical SEO Assistant.
 *
 * @package Digitaluna_Technical_SEO_Assistant
 */

namespace Digitaluna_Technical_SEO_Assistant;

defined( 'ABSPATH' ) || exit;

/**
 * Manages all Digitaluna Technical SEO Assistant plugin configuration inside a single wp_options row.
 */
class Options {

	/**
	 * Runtime cache of loaded options.
	 *
	 * @var array<string, mixed>|null
	 */
	private static $cache = null;

	/**
	 * Return default configuration values.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults() {
		return array(
			// Google Search Console & Webmaster Verification.
			'gsc_verification_code'        => '',
			'bing_verification_code'       => '',
			'yandex_verification_code'     => '',
			'pinterest_verification_code'  => '',
			'baidu_verification_code'      => '',
			'gsc_client_id'                => '',
			'gsc_client_secret'            => '',
			'gsc_property_url'             => '',

			// Search Appearance (Technical SEO, Meta, Open Graph, Knowledge Graph).
			'seo_enabled'                  => 1,
			'seo_auto_yield'               => 1,
			'seo_editor_indicators'        => 0,
			'auto_max_seo_enabled'         => 0,
			'seo_separator'                => '-',
			'seo_home_title'               => '{site_title} {separator} {tagline}',
			'seo_home_description'         => '{tagline}',
			'seo_post_title'               => '{title} {separator} {site_title}',
			'seo_post_description'         => '{excerpt}',
			'seo_post_noindex'             => 0,
			'seo_page_title'               => '{title} {separator} {site_title}',
			'seo_page_description'         => '{excerpt}',
			'seo_page_noindex'             => 0,
			'seo_archive_title'            => '{archive_title} {separator} {site_title}',
			'seo_archive_description'      => '{archive_description}',
			'seo_omit_paginated_meta_desc' => 1,
			'seo_paginated_archive_cleanup' => 1,
			'seo_noindex_categories'       => 0,
			'seo_noindex_tags'             => 0,
			'seo_noindex_author'           => 1,
			'seo_noindex_date'             => 1,
			'seo_noindex_search'           => 1,
			'seo_open_graph'               => 1,
			'seo_twitter_cards'            => 1,
			'seo_default_social_image'     => '',
			'seo_schema_enabled'           => 1,
			'seo_breadcrumbs_enabled'      => 1,
			'seo_kg_type'                  => 'Organization',
			'seo_kg_name'                  => '',
			'seo_kg_logo'                  => '',

			// WordPress Core XML Sitemap Customizations (opt-in by default).
			'sitemap_enabled'              => 0,
			'sitemap_links_per_index'      => 1000,
			'sitemap_post_types'           => array( 'post', 'page' ),
			'sitemap_taxonomies'           => array( 'category', 'post_tag' ),
			'sitemap_include_authors'      => 0,
			'sitemap_exclude_post_ids'     => array(),

			// Environment.
			'gzip_compression'             => 0,
			'browser_caching'              => 0,
			'keep_alive'                   => 0,
			'enforce_https'                => 0,
			'fix_insecure_content'         => 0,
			'security_headers'             => 0,
			'cdn_url'                      => '',
			'heartbeat_post'               => 60,
			'heartbeat_dashboard'          => 60,
			'heartbeat_frontend'           => 60,
			'db_schedule_enabled'          => 0,
			'db_delete_revisions'          => 0,
			'db_delete_auto_drafts'        => 0,
			'db_delete_trashed_posts'      => 0,
			'db_delete_spam_comments'      => 0,
			'db_delete_trash_comments'     => 0,
			'db_delete_expired_transients' => 0,
			'db_optimize_tables'           => 0,

			// Frontend Optimization.
			'minify_html'                  => 0,
			'minify_html_exclude_urls'     => array(),
			'minify_css'                   => 0,
			'minify_css_exclude'           => array(),
			'inline_small_css'             => 0,
			'combine_css'                  => 0,
			'combine_css_exclude'          => array(),
			'preload_combined_css'         => 0,
			'defer_js'                     => 0,
			'defer_js_exclude'             => array( 'jquery-core', 'jquery-migrate' ),
			'delay_js'                     => 0,
			'delay_js_keywords'            => array( 'googletagmanager', 'google-analytics', 'gtag', 'fbevents', 'fbq(', 'hotjar', 'crisp', 'tawk', 'intercom', 'adsense' ),
			'optimize_web_fonts'           => 0,
			'preconnect_urls'              => array(),
			'fonts_preload_urls'           => array(),
			'dns_prefetch_urls'            => array(),
			'remove_query_strings'         => 0,
			'disable_emojis'               => 0,
			'disable_embeds'               => 0,
			'disable_dashicons_frontend'   => 0,
			'clean_head_bloat'             => 0,

			// Media Optimization.
			'lazy_load_enabled'            => 0,
			'lazy_load_images'             => 1,
			'lazy_load_thumbnails'         => 1,
			'lazy_load_gravatars'          => 1,
			'lazy_load_widgets'            => 1,
			'lazy_load_woocommerce'        => 1,
			'lazy_load_iframes'            => 1,
			'lazy_load_videos'             => 0,
			'lazy_load_lcp_skip'           => 1,
			'lazy_load_exclude_classes'    => array( 'no-lazy', 'skip-lazy', 'custom-logo' ),
			'preload_lcp_image'            => 0,
			'add_image_dimensions'         => 0,
			'youtube_facade'               => 0,
			'max_image_width'              => 2560,
			'image_compression_level'      => 0,
			'webp_enabled'                 => 0,
			'webp_quality'                 => 80,
			'webp_delivery_mode'           => 'picture',

			// PageSpeed Insights & GTmetrix Analyzer, Monitoring, Alerts & Reports.
			'pagespeed_api_key'            => '',
			'gtmetrix_api_key'             => '',
			'gtmetrix_location'            => '1',
			'gtmetrix_connection'          => 'unthrottled',
			'gtmetrix_adblock'             => 0,
			'monitor_enabled'              => 0,
			'monitor_frequency'            => 'weekly',
			'monitor_urls'                 => array(),
			'alert_enabled'                => 0,
			'alert_email'                  => '',
			'alert_score_threshold'        => 80,
			'alert_lcp_threshold'          => 2500,
			'weekly_digest_enabled'        => 0,
		);
	}

	/**
	 * Fetch merged plugin options.
	 *
	 * @return array<string, mixed>
	 */
	public static function all() {
		if ( null !== self::$cache ) {
			return self::$cache;
		}

		$saved = get_option( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}

		self::$cache = wp_parse_args( $saved, self::defaults() );
		return self::$cache;
	}

	/**
	 * Get a single option value.
	 *
	 * @param string $key     Option key.
	 * @param mixed  $default Fallback value.
	 * @return mixed
	 */
	public static function get( $key, $default = null ) {
		$all = self::all();
		if ( array_key_exists( $key, $all ) ) {
			return $all[ $key ];
		}
		return $default;
	}

	/**
	 * Check whether a boolean toggle option is enabled.
	 *
	 * @param string $key Option key.
	 * @return bool
	 */
	public static function is_enabled( $key ) {
		return ! empty( self::get( $key, 0 ) );
	}

	/**
	 * Clear the in-memory cache after writes.
	 */
	public static function flush_cache() {
		self::$cache = null;
	}

	/**
	 * Extract clean verification token whether user pasted a full <meta ...> tag or just the code.
	 *
	 * @param mixed $raw User input.
	 * @return string
	 */
	public static function extract_verification_token( $raw ) {
		$val = stripslashes( trim( (string) $raw ) );
		if ( '' === $val ) {
			return '';
		}

		if ( preg_match( '/content\s*=\s*["\']([^"\']+)["\']/i', $val, $m ) ) {
			$val = trim( $m[1] );
		} elseif ( 0 === stripos( $val, 'google-site-verification=' ) ) {
			$val = trim( substr( $val, strlen( 'google-site-verification=' ) ) );
		}

		$val = wp_strip_all_tags( $val );
		return preg_replace( '/[^a-zA-Z0-9_\-\.\:]/', '', $val ) ?? '';
	}

	/**
	 * Save sanitized options and sync side effects (.htaccess, cron, assets).
	 *
	 * @param mixed $raw Raw submitted input.
	 * @return array<string, mixed>
	 */
	public static function sanitize( $raw ) {
		$defaults = self::defaults();
		$current  = self::all();
		$input    = is_array( $raw ) ? $raw : array();

		$tab          = isset( $input['_active_tab'] ) ? sanitize_key( (string) $input['_active_tab'] ) : 'all';
		$clean        = $current;
		$tab_fields   = self::get_fields_by_tab();
		$allowed_keys = ( 'all' !== $tab && isset( $tab_fields[ $tab ] ) )
			? $tab_fields[ $tab ]
			: array_keys( $defaults );

		$bool_keys = array(
			'seo_enabled',
			'seo_auto_yield',
			'seo_editor_indicators',
			'auto_max_seo_enabled',
			'seo_omit_paginated_meta_desc',
			'seo_paginated_archive_cleanup',
			'seo_post_noindex',
			'seo_page_noindex',
			'seo_noindex_categories',
			'seo_noindex_tags',
			'seo_noindex_author',
			'seo_noindex_date',
			'seo_noindex_search',
			'seo_open_graph',
			'seo_twitter_cards',
			'seo_schema_enabled',
			'seo_breadcrumbs_enabled',
			'sitemap_enabled',
			'sitemap_include_authors',
			'gzip_compression',
			'browser_caching',
			'keep_alive',
			'enforce_https',
			'fix_insecure_content',
			'security_headers',
			'db_schedule_enabled',
			'db_delete_revisions',
			'db_delete_auto_drafts',
			'db_delete_trashed_posts',
			'db_delete_spam_comments',
			'db_delete_trash_comments',
			'db_delete_expired_transients',
			'db_optimize_tables',
			'minify_html',
			'minify_css',
			'inline_small_css',
			'combine_css',
			'preload_combined_css',
			'defer_js',
			'delay_js',
			'optimize_web_fonts',
			'remove_query_strings',
			'disable_emojis',
			'disable_embeds',
			'disable_dashicons_frontend',
			'clean_head_bloat',
			'lazy_load_enabled',
			'lazy_load_images',
			'lazy_load_thumbnails',
			'lazy_load_gravatars',
			'lazy_load_widgets',
			'lazy_load_woocommerce',
			'lazy_load_iframes',
			'lazy_load_videos',
			'preload_lcp_image',
			'add_image_dimensions',
			'youtube_facade',
			'webp_enabled',
			'gtmetrix_adblock',
			'monitor_enabled',
			'alert_enabled',
			'weekly_digest_enabled',
		);

		$verification_keys = array(
			'gsc_verification_code',
			'bing_verification_code',
			'yandex_verification_code',
			'pinterest_verification_code',
			'baidu_verification_code',
		);

		$text_keys = array(
			'gsc_client_id',
			'gsc_client_secret',
			'seo_home_title',
			'seo_home_description',
			'seo_post_title',
			'seo_post_description',
			'seo_page_title',
			'seo_page_description',
			'seo_archive_title',
			'seo_archive_description',
			'seo_kg_name',
			'pagespeed_api_key',
			'gtmetrix_api_key',
		);

		$url_keys = array(
			'gsc_property_url',
			'seo_default_social_image',
			'seo_kg_logo',
			'cdn_url',
		);

		$heartbeat_allowed  = array( 0, 15, 30, 60, 90, 120 );
		$width_allowed      = array( 0, 1600, 1920, 2048, 2560 );
		$delivery_allowed   = array( 'picture', 'htaccess', 'none' );
		$sep_allowed        = array( '-', '|', '•', '»', '—', '/' );
		$location_allowed   = array( '1', '2', '3', '4', '5', '6', '7' );
		$connection_allowed = array( 'unthrottled', 'cable', 'lte', '4g', '3g' );
		$freq_allowed       = array( 'daily', 'weekly', 'monthly' );

		foreach ( $allowed_keys as $key ) {
			if ( in_array( $key, $bool_keys, true ) ) {
				$clean[ $key ] = ! empty( $input[ $key ] ) ? 1 : 0;
				continue;
			}

			if ( in_array( $key, $verification_keys, true ) ) {
				$clean[ $key ] = self::extract_verification_token( $input[ $key ] ?? '' );
				continue;
			}

			if ( in_array( $key, $text_keys, true ) ) {
				$clean[ $key ] = isset( $input[ $key ] ) ? sanitize_text_field( trim( (string) $input[ $key ] ) ) : '';
				continue;
			}

			if ( in_array( $key, $url_keys, true ) ) {
				$raw_url = isset( $input[ $key ] ) ? trim( (string) $input[ $key ] ) : '';
				if ( 'gsc_property_url' === $key && 0 === strpos( $raw_url, 'sc-domain:' ) ) {
					$clean[ $key ] = sanitize_text_field( $raw_url );
				} elseif ( 'cdn_url' === $key ) {
					$clean[ $key ] = '' !== $raw_url ? rtrim( esc_url_raw( $raw_url ), '/' ) : '';
				} else {
					$clean[ $key ] = '' !== $raw_url ? esc_url_raw( $raw_url ) : '';
				}
				continue;
			}

			switch ( $key ) {
				case 'seo_separator':
					$val           = isset( $input[ $key ] ) ? trim( (string) $input[ $key ] ) : '-';
					$clean[ $key ] = in_array( $val, $sep_allowed, true ) ? $val : '-';
					break;

				case 'seo_kg_type':
					$val           = isset( $input[ $key ] ) ? (string) $input[ $key ] : 'Organization';
					$clean[ $key ] = in_array( $val, array( 'Organization', 'Person' ), true ) ? $val : 'Organization';
					break;

				case 'sitemap_links_per_index':
					$val           = isset( $input[ $key ] ) ? (int) $input[ $key ] : 1000;
					$clean[ $key ] = max( 100, min( 5000, $val ) );
					break;

				case 'sitemap_post_types':
				case 'sitemap_taxonomies':
					$raw_arr       = isset( $input[ $key ] ) && is_array( $input[ $key ] ) ? $input[ $key ] : array();
					$clean[ $key ] = array_values( array_unique( array_filter( array_map( 'sanitize_key', $raw_arr ) ) ) );
					break;

				case 'sitemap_exclude_post_ids':
					$raw_ids = self::sanitize_list( $input[ $key ] ?? array(), 'token' );
					$ids     = array();
					foreach ( $raw_ids as $id_str ) {
						$id_int = (int) $id_str;
						if ( $id_int > 0 ) {
							$ids[] = $id_int;
						}
					}
					$clean[ $key ] = array_values( array_unique( $ids ) );
					break;

				case 'heartbeat_post':
				case 'heartbeat_dashboard':
				case 'heartbeat_frontend':
					$val           = isset( $input[ $key ] ) ? (int) $input[ $key ] : (int) $defaults[ $key ];
					$clean[ $key ] = in_array( $val, $heartbeat_allowed, true ) ? $val : (int) $defaults[ $key ];
					break;

				case 'max_image_width':
					$val           = isset( $input[ $key ] ) ? (int) $input[ $key ] : 2560;
					$clean[ $key ] = in_array( $val, $width_allowed, true ) ? $val : 2560;
					break;

				case 'image_compression_level':
					$val           = isset( $input[ $key ] ) ? (int) $input[ $key ] : 0;
					$clean[ $key ] = max( 0, min( 3, $val ) );
					break;

				case 'lazy_load_lcp_skip':
					$val           = isset( $input[ $key ] ) ? (int) $input[ $key ] : 1;
					$clean[ $key ] = max( 0, min( 5, $val ) );
					break;

				case 'webp_quality':
					$val           = isset( $input[ $key ] ) ? (int) $input[ $key ] : 80;
					$clean[ $key ] = max( 40, min( 100, $val ) );
					break;

				case 'webp_delivery_mode':
					$val           = isset( $input[ $key ] ) ? sanitize_key( (string) $input[ $key ] ) : 'picture';
					$clean[ $key ] = in_array( $val, $delivery_allowed, true ) ? $val : 'picture';
					break;

				case 'gtmetrix_location':
					$val           = isset( $input[ $key ] ) ? trim( (string) $input[ $key ] ) : '1';
					$clean[ $key ] = in_array( $val, $location_allowed, true ) ? $val : '1';
					break;

				case 'gtmetrix_connection':
					$val           = isset( $input[ $key ] ) ? sanitize_key( (string) $input[ $key ] ) : 'unthrottled';
					$clean[ $key ] = in_array( $val, $connection_allowed, true ) ? $val : 'unthrottled';
					break;

				case 'monitor_frequency':
					$val           = isset( $input[ $key ] ) ? sanitize_key( (string) $input[ $key ] ) : 'weekly';
					$clean[ $key ] = in_array( $val, $freq_allowed, true ) ? $val : 'weekly';
					break;

				case 'alert_email':
					$raw_email     = isset( $input[ $key ] ) ? trim( (string) $input[ $key ] ) : '';
					$clean[ $key ] = '' !== $raw_email ? sanitize_email( $raw_email ) : '';
					break;

				case 'alert_score_threshold':
					$val           = isset( $input[ $key ] ) ? (int) $input[ $key ] : 80;
					$clean[ $key ] = max( 10, min( 99, $val ) );
					break;

				case 'alert_lcp_threshold':
					$val           = isset( $input[ $key ] ) ? (int) $input[ $key ] : 2500;
					$clean[ $key ] = max( 500, min( 10000, $val ) );
					break;

				case 'preconnect_urls':
				case 'fonts_preload_urls':
				case 'dns_prefetch_urls':
				case 'minify_html_exclude_urls':
				case 'monitor_urls':
					$clean[ $key ] = self::sanitize_list( $input[ $key ] ?? array(), 'url' );
					break;

				case 'minify_css_exclude':
				case 'combine_css_exclude':
				case 'defer_js_exclude':
				case 'delay_js_keywords':
				case 'lazy_load_exclude_classes':
					$clean[ $key ] = self::sanitize_list( $input[ $key ] ?? array(), 'token' );
					break;
			}
		}

		self::sync_side_effects( $current, $clean );
		self::$cache = $clean;

		return $clean;
	}

	/**
	 * Map option keys to their respective Settings UI tab for safe partial saves.
	 *
	 * @return array<string, array<int, string>>
	 */
	public static function get_fields_by_tab() {
		return array(
			'search-console'    => array(
				'gsc_verification_code',
				'bing_verification_code',
				'yandex_verification_code',
				'pinterest_verification_code',
				'baidu_verification_code',
				'gsc_client_id',
				'gsc_client_secret',
				'gsc_property_url',
			),
			'search-appearance' => array(
				'seo_enabled',
				'seo_auto_yield',
				'seo_editor_indicators',
				'seo_separator',
				'seo_home_title',
				'seo_home_description',
				'seo_post_title',
				'seo_post_description',
				'seo_post_noindex',
				'seo_page_title',
				'seo_page_description',
				'seo_page_noindex',
				'seo_archive_title',
				'seo_archive_description',
				'seo_omit_paginated_meta_desc',
				'seo_paginated_archive_cleanup',
				'seo_noindex_categories',
				'seo_noindex_tags',
				'seo_noindex_author',
				'seo_noindex_date',
				'seo_noindex_search',
				'seo_open_graph',
				'seo_twitter_cards',
				'seo_default_social_image',
				'seo_schema_enabled',
				'seo_breadcrumbs_enabled',
				'seo_kg_type',
				'seo_kg_name',
				'seo_kg_logo',
			),
			'sitemap'           => array(
				'sitemap_enabled',
				'sitemap_links_per_index',
				'sitemap_post_types',
				'sitemap_taxonomies',
				'sitemap_include_authors',
				'sitemap_exclude_post_ids',
			),
			'environment'       => array(
				'gzip_compression',
				'browser_caching',
				'keep_alive',
				'enforce_https',
				'fix_insecure_content',
				'security_headers',
				'cdn_url',
				'heartbeat_post',
				'heartbeat_dashboard',
				'heartbeat_frontend',
				'db_schedule_enabled',
				'db_delete_revisions',
				'db_delete_auto_drafts',
				'db_delete_trashed_posts',
				'db_delete_spam_comments',
				'db_delete_trash_comments',
				'db_delete_expired_transients',
				'db_optimize_tables',
			),
			'frontend'          => array(
				'minify_html',
				'minify_html_exclude_urls',
				'minify_css',
				'minify_css_exclude',
				'inline_small_css',
				'combine_css',
				'combine_css_exclude',
				'preload_combined_css',
				'defer_js',
				'defer_js_exclude',
				'delay_js',
				'delay_js_keywords',
				'optimize_web_fonts',
				'preconnect_urls',
				'fonts_preload_urls',
				'dns_prefetch_urls',
				'remove_query_strings',
				'disable_emojis',
				'disable_embeds',
				'disable_dashicons_frontend',
				'clean_head_bloat',
			),
			'media'             => array(
				'lazy_load_enabled',
				'lazy_load_images',
				'lazy_load_thumbnails',
				'lazy_load_gravatars',
				'lazy_load_widgets',
				'lazy_load_woocommerce',
				'lazy_load_iframes',
				'lazy_load_videos',
				'lazy_load_lcp_skip',
				'lazy_load_exclude_classes',
				'preload_lcp_image',
				'add_image_dimensions',
				'youtube_facade',
				'max_image_width',
				'image_compression_level',
				'webp_enabled',
				'webp_quality',
				'webp_delivery_mode',
			),
			'pagespeed'         => array(
				'pagespeed_api_key',
				'gtmetrix_api_key',
				'gtmetrix_location',
				'gtmetrix_connection',
				'gtmetrix_adblock',
				'monitor_enabled',
				'monitor_frequency',
				'monitor_urls',
				'alert_enabled',
				'alert_email',
				'alert_score_threshold',
				'alert_lcp_threshold',
				'weekly_digest_enabled',
			),
		);
	}

	/**
	 * Sanitize textarea/array line lists.
	 *
	 * @param mixed  $value Raw string (newline/comma separated) or array.
	 * @param string $mode  'url' or 'token'.
	 * @return array<int, string>
	 */
	public static function sanitize_list( $value, $mode = 'token' ) {
		if ( is_string( $value ) ) {
			$items = preg_split( '/[\r\n,]+/', $value ) ?: array();
		} elseif ( is_array( $value ) ) {
			$items = $value;
		} else {
			return array();
		}

		$result = array();
		foreach ( $items as $item ) {
			if ( ! is_scalar( $item ) ) {
				continue;
			}

			$item = trim( wp_strip_all_tags( (string) $item ) );
			if ( '' === $item ) {
				continue;
			}

			if ( 'url' === $mode ) {
				$item = preg_replace( '/[\s"\'<>`]/', '', $item ) ?? '';
			} else {
				$item = preg_replace( '/[^a-zA-Z0-9_\-\.\/\(]/', '', $item ) ?? '';
			}

			if ( '' !== $item ) {
				$result[] = $item;
			}
		}

		return array_values( array_unique( $result ) );
	}

	/**
	 * Synchronize .htaccess rules, cron schedules, and generated CSS assets on option change.
	 *
	 * @param array<string, mixed> $old Previous options.
	 * @param array<string, mixed> $new New options.
	 */
	private static function sync_side_effects( $old, $new ) {
		if ( (int) $old['gzip_compression'] !== (int) $new['gzip_compression'] ) {
			Htaccess::toggle_block( 'gzip', ! empty( $new['gzip_compression'] ) );
		}

		if ( (int) $old['browser_caching'] !== (int) $new['browser_caching'] ) {
			Htaccess::toggle_block( 'browser_caching', ! empty( $new['browser_caching'] ) );
		}

		if ( (int) ( $old['keep_alive'] ?? 0 ) !== (int) ( $new['keep_alive'] ?? 0 ) ) {
			Htaccess::toggle_block( 'keep_alive', ! empty( $new['keep_alive'] ) );
		}

		if ( (int) $old['enforce_https'] !== (int) $new['enforce_https'] ) {
			Htaccess::toggle_block( 'https', ! empty( $new['enforce_https'] ) );
		}

		if ( (int) ( $old['security_headers'] ?? 0 ) !== (int) ( $new['security_headers'] ?? 0 ) ) {
			Htaccess::toggle_block( 'security_headers', ! empty( $new['security_headers'] ) );
		}

		$old_webp_ht = ! empty( $old['webp_enabled'] ) && 'htaccess' === $old['webp_delivery_mode'];
		$new_webp_ht = ! empty( $new['webp_enabled'] ) && 'htaccess' === $new['webp_delivery_mode'];
		if ( $old_webp_ht !== $new_webp_ht ) {
			Htaccess::toggle_block( 'webp', $new_webp_ht );
		}

		if ( ! empty( $new['db_schedule_enabled'] ) ) {
			if ( ! wp_next_scheduled( 'digitaluna_technical_seo_assistant_db_maintenance_cron' ) ) {
				wp_schedule_event( time() + HOUR_IN_SECONDS, 'weekly', 'digitaluna_technical_seo_assistant_db_maintenance_cron' );
			}
		} else {
			wp_clear_scheduled_hook( 'digitaluna_technical_seo_assistant_db_maintenance_cron' );
		}

		// Schedule daily CSS disk garbage collection only when CSS disk features are enabled.
		if ( ! empty( $new['minify_css'] ) || ! empty( $new['combine_css'] ) ) {
			if ( ! wp_next_scheduled( 'digitaluna_technical_seo_assistant_assets_gc_cron' ) ) {
				wp_schedule_event( time() + DAY_IN_SECONDS, 'daily', 'digitaluna_technical_seo_assistant_assets_gc_cron' );
			}
		} else {
			wp_clear_scheduled_hook( 'digitaluna_technical_seo_assistant_assets_gc_cron' );
		}

		// Sync scheduled performance monitoring cron.
		$old_mon_freq = (string) ( $old['monitor_frequency'] ?? 'weekly' );
		$new_mon_freq = (string) ( $new['monitor_frequency'] ?? 'weekly' );
		if ( ! empty( $new['monitor_enabled'] ) ) {
			if ( $old_mon_freq !== $new_mon_freq ) {
				wp_clear_scheduled_hook( 'digitaluna_technical_seo_assistant_monitor_cron' );
			}
			if ( ! wp_next_scheduled( 'digitaluna_technical_seo_assistant_monitor_cron' ) ) {
				$recurrence = 'monthly' === $new_mon_freq ? 'digitaluna_technical_seo_assistant_monthly' : $new_mon_freq;
				wp_schedule_event( time() + HOUR_IN_SECONDS, $recurrence, 'digitaluna_technical_seo_assistant_monitor_cron' );
			}
		} else {
			wp_clear_scheduled_hook( 'digitaluna_technical_seo_assistant_monitor_cron' );
		}

		// Sync weekly performance digest email cron.
		if ( ! empty( $new['weekly_digest_enabled'] ) ) {
			if ( ! wp_next_scheduled( 'digitaluna_technical_seo_assistant_weekly_digest_cron' ) ) {
				wp_schedule_event( time() + DAY_IN_SECONDS, 'weekly', 'digitaluna_technical_seo_assistant_weekly_digest_cron' );
			}
		} else {
			wp_clear_scheduled_hook( 'digitaluna_technical_seo_assistant_weekly_digest_cron' );
		}

		$asset_keys = array(
			'minify_css',
			'minify_css_exclude',
			'inline_small_css',
			'combine_css',
			'combine_css_exclude',
		);

		foreach ( $asset_keys as $k ) {
			if ( ( $old[ $k ] ?? null ) !== ( $new[ $k ] ?? null ) ) {
				Assets_Store::purge_all( false );
				break;
			}
		}
	}

	/**
	 * Export current settings as portable JSON (excluding sensitive credentials by default).
	 *
	 * @param bool $include_secrets Whether to include API keys / OAuth secrets.
	 * @return string
	 */
	public static function export_json( $include_secrets = false ) {
		$data = self::all();
		if ( ! $include_secrets ) {
			$data['pagespeed_api_key'] = '';
			$data['gtmetrix_api_key']  = '';
			$data['gsc_client_secret'] = '';
		}

		$payload = array(
			'plugin'   => 'digitaluna-technical-seo-assistant',
			'version'  => DIGITALUNA_TECHNICAL_SEO_ASSISTANT_VERSION,
			'exported' => gmdate( 'c' ),
			'settings' => $data,
		);

		return (string) wp_json_encode( $payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
	}

	/**
	 * Import settings from a JSON string.
	 *
	 * @param string $json Raw JSON string.
	 * @return bool True on success, false on invalid JSON.
	 */
	public static function import_json( $json ) {
		$decoded = json_decode( (string) $json, true );
		if ( ! is_array( $decoded ) || JSON_ERROR_NONE !== json_last_error() ) {
			return false;
		}

		$settings = isset( $decoded['settings'] ) && is_array( $decoded['settings'] )
			? $decoded['settings']
			: $decoded;

		$settings['_active_tab'] = 'all';
		$clean                   = self::sanitize( $settings );

		update_option( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY, $clean, false );
		self::flush_cache();

		return true;
	}

	/**
	 * Build the safe, high-impact "Auto Setting Max SEO" configuration preset.
	 *
	 * Preserves user credentials, custom templates, CDN, indexing rules, and the independent
	 * Article / Page Editor SEO Indicator toggle while activating maximum safe SEO & Core Web Vitals settings.
	 *
	 * @param array<string, mixed> $current Current saved plugin options.
	 * @return array<string, mixed>
	 */
	public static function get_max_seo_preset( array $current = array() ) {
		$site_is_https = ( function_exists( 'is_ssl' ) && is_ssl() )
			|| ( function_exists( 'home_url' ) && 0 === stripos( (string) home_url( '/' ), 'https://' ) );

		$webp_supported = class_exists( __NAMESPACE__ . '\\Media' ) && Media::supports_webp();

		$existing_dns = isset( $current['dns_prefetch_urls'] ) && is_array( $current['dns_prefetch_urls'] )
			? array_values( array_filter( $current['dns_prefetch_urls'] ) )
			: array();
		$existing_pre = isset( $current['preconnect_urls'] ) && is_array( $current['preconnect_urls'] )
			? array_values( array_filter( $current['preconnect_urls'] ) )
			: array();

		$preset = array(
			// Technical SEO, Breadcrumbs, Pagination Hygiene & XML Sitemap.
			'seo_enabled'                  => 1,
			'seo_auto_yield'               => 1,
			'seo_open_graph'               => 1,
			'seo_twitter_cards'            => 1,
			'seo_schema_enabled'           => 1,
			'seo_breadcrumbs_enabled'      => 1,
			'seo_omit_paginated_meta_desc' => 1,
			'seo_paginated_archive_cleanup' => 1,
			'sitemap_enabled'              => 1,

			// Environment & Server Optimization (HTTPS guarded for non-SSL staging sites).
			'gzip_compression'             => 1,
			'browser_caching'              => 1,
			'keep_alive'                   => 1,
			'enforce_https'                => $site_is_https ? 1 : (int) ! empty( $current['enforce_https'] ),
			'fix_insecure_content'         => $site_is_https ? 1 : (int) ! empty( $current['fix_insecure_content'] ),
			'security_headers'             => 1,
			'heartbeat_post'               => 120,
			'heartbeat_dashboard'          => 120,
			'heartbeat_frontend'           => 0,
			'db_schedule_enabled'          => 1,
			'db_delete_expired_transients' => 1,
			'db_optimize_tables'           => 1,

			// Frontend & Core Web Vitals Optimization (safe exclusions preserved).
			'minify_html'                  => 1,
			'minify_css'                   => 1,
			'inline_small_css'             => 1,
			'combine_css'                  => 1,
			'preload_combined_css'         => 1,
			'defer_js'                     => 1,
			'delay_js'                     => 1,
			'optimize_web_fonts'           => 1,
			'remove_query_strings'         => 1,
			'disable_emojis'               => 1,
			'disable_embeds'               => 1,
			'disable_dashicons_frontend'   => 1,
			'clean_head_bloat'             => 1,

			// Media, LCP Preload, CLS Dimensions & WebP (WebP guarded by server GD/Imagick support).
			'lazy_load_enabled'            => 1,
			'lazy_load_images'             => 1,
			'lazy_load_thumbnails'         => 1,
			'lazy_load_gravatars'          => 1,
			'lazy_load_widgets'            => 1,
			'lazy_load_woocommerce'        => 1,
			'lazy_load_iframes'            => 1,
			'lazy_load_lcp_skip'           => 1,
			'preload_lcp_image'            => 1,
			'add_image_dimensions'         => 1,
			'youtube_facade'               => 1,
			'max_image_width'              => 1920,
			'image_compression_level'      => 2,
			'webp_enabled'                 => $webp_supported ? 1 : 0,
			'webp_quality'                 => 82,
			'webp_delivery_mode'           => 'picture',
		);

		if ( empty( $existing_dns ) && empty( $existing_pre ) ) {
			$preset['dns_prefetch_urls'] = array(
				'https://fonts.googleapis.com',
				'https://fonts.gstatic.com',
			);
		}

		return $preset;
	}

	/**
	 * Enable or disable "Auto Setting Max SEO" with automatic backup & clean restore of prior settings.
	 *
	 * @param bool $enable True to activate Max SEO preset, false to restore previous settings.
	 * @return array{enabled: bool, restored: bool, options: array<string, mixed>, summary: array<string, array{active:int,total:int}>}
	 */
	public static function apply_auto_max_seo( $enable ) {
		$enable     = (bool) $enable;
		$current    = self::all();
		$preset     = self::get_max_seo_preset( $current );
		$backup_key = defined( 'DIGITALUNA_TECHNICAL_SEO_ASSISTANT_MAX_SEO_BACKUP_KEY' )
			? DIGITALUNA_TECHNICAL_SEO_ASSISTANT_MAX_SEO_BACKUP_KEY
			: 'digitaluna_technical_seo_assistant_max_seo_backup';
		$restored   = false;

		if ( $enable ) {
			// Save snapshot of current preset keys before switching ON so turning OFF restores prior state.
			if ( empty( $current['auto_max_seo_enabled'] ) ) {
				$snapshot = array();
				foreach ( array_keys( $preset ) as $key ) {
					if ( array_key_exists( $key, $current ) ) {
						$snapshot[ $key ] = $current[ $key ];
					}
				}
				update_option( $backup_key, $snapshot, false );
			}

			$next                         = array_merge( $current, $preset );
			$next['auto_max_seo_enabled'] = 1;
		} else {
			$defaults = self::defaults();
			$snapshot = get_option( $backup_key, array() );
			$next     = $current;

			if ( is_array( $snapshot ) && ! empty( $snapshot ) ) {
				$restore_keys = array_unique( array_merge( array_keys( $preset ), array_keys( $snapshot ) ) );
				foreach ( $restore_keys as $key ) {
					if ( array_key_exists( $key, $snapshot ) ) {
						$next[ $key ] = $snapshot[ $key ];
					} elseif ( array_key_exists( $key, $defaults ) ) {
						$next[ $key ] = $defaults[ $key ];
					}
				}
				$restored = true;
			} else {
				foreach ( array_keys( $preset ) as $key ) {
					if ( array_key_exists( $key, $defaults ) ) {
						$next[ $key ] = $defaults[ $key ];
					}
				}
			}

			$next['auto_max_seo_enabled'] = 0;
			delete_option( $backup_key );
		}

		$next['_active_tab'] = 'all';
		$clean               = self::sanitize( $next );

		update_option( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY, $clean, false );
		self::flush_cache();

		return array(
			'enabled'  => $enable,
			'restored' => $restored,
			'options'  => $clean,
			'summary'  => self::get_summary_counts(),
		);
	}

	/**
	 * Count active optimization & SEO features for dashboard overview.
	 *
	 * @return array<string, array{active:int,total:int}>
	 */
	public static function get_summary_counts() {
		$opts = self::all();

		$seo_active = (int) ( ! empty( $opts['gsc_verification_code'] ) || Search_Console::is_oauth_connected() )
			+ (int) ! empty( $opts['seo_enabled'] )
			+ (int) ! empty( $opts['seo_open_graph'] )
			+ (int) ! empty( $opts['seo_schema_enabled'] )
			+ (int) ! empty( $opts['sitemap_enabled'] );

		$env_active = (int) ! empty( $opts['gzip_compression'] )
			+ (int) ! empty( $opts['browser_caching'] )
			+ (int) ! empty( $opts['keep_alive'] )
			+ (int) ! empty( $opts['enforce_https'] )
			+ (int) ! empty( $opts['security_headers'] )
			+ (int) ! empty( $opts['cdn_url'] )
			+ (int) ( (int) $opts['heartbeat_dashboard'] !== 60 || (int) $opts['heartbeat_frontend'] !== 60 || (int) $opts['heartbeat_post'] !== 60 )
			+ (int) ! empty( $opts['db_schedule_enabled'] );

		$fe_active = (int) ! empty( $opts['minify_html'] )
			+ (int) ! empty( $opts['minify_css'] )
			+ (int) ! empty( $opts['inline_small_css'] )
			+ (int) ! empty( $opts['combine_css'] )
			+ (int) ! empty( $opts['defer_js'] )
			+ (int) ! empty( $opts['delay_js'] )
			+ (int) ! empty( $opts['optimize_web_fonts'] )
			+ (int) ( ! empty( $opts['preconnect_urls'] ) || ! empty( $opts['dns_prefetch_urls'] ) )
			+ (int) ! empty( $opts['remove_query_strings'] )
			+ (int) ( ! empty( $opts['disable_emojis'] ) || ! empty( $opts['disable_embeds'] ) || ! empty( $opts['disable_dashicons_frontend'] ) || ! empty( $opts['clean_head_bloat'] ) );

		$media_active = (int) ! empty( $opts['lazy_load_enabled'] )
			+ (int) ! empty( $opts['preload_lcp_image'] )
			+ (int) ! empty( $opts['add_image_dimensions'] )
			+ (int) ! empty( $opts['youtube_facade'] )
			+ (int) ( (int) $opts['max_image_width'] > 0 && (int) $opts['max_image_width'] < 2560 )
			+ (int) ( (int) $opts['image_compression_level'] > 0 )
			+ (int) ! empty( $opts['webp_enabled'] );

		return array(
			'seo'         => array(
				'active' => $seo_active,
				'total'  => 5,
			),
			'environment' => array(
				'active' => $env_active,
				'total'  => 8,
			),
			'frontend'    => array(
				'active' => $fe_active,
				'total'  => 10,
			),
			'media'       => array(
				'active' => $media_active,
				'total'  => 7,
			),
		);
	}
}
