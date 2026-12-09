<?php
/**
 * WordPress Core XML Sitemaps Enhancer for Digitaluna Technical SEO Assistant.
 *
 * Extends WordPress Core's built-in XML Sitemaps cleanly via official wp_sitemaps_*
 * filters (compatible with both plain and pretty permalinks), auto-yields to dedicated
 * SEO plugins, and never disables core sitemaps or outputs raw <style> tags.
 *
 * @package Digitaluna_Technical_SEO_Assistant
 */

namespace Digitaluna_Technical_SEO_Assistant;

defined( 'ABSPATH' ) || exit;

/**
 * Customizes WordPress Core XML Sitemaps safely without hijacking sitemap URLs.
 */
class Sitemap {

	/**
	 * Register WordPress Core XML Sitemap filters when opt-in controls are active and not yielding.
	 */
	public function register_hooks() {
		if ( ! self::is_active() ) {
			return;
		}

		add_filter( 'wp_sitemaps_post_types', array( $this, 'filter_post_types' ), 20 );
		add_filter( 'wp_sitemaps_taxonomies', array( $this, 'filter_taxonomies' ), 20 );
		add_filter( 'wp_sitemaps_add_provider', array( $this, 'filter_providers' ), 20, 2 );
		add_filter( 'wp_sitemaps_max_urls', array( $this, 'filter_max_urls' ), 20 );
		add_filter( 'wp_sitemaps_posts_query_args', array( $this, 'filter_posts_query_args' ), 20, 2 );
		add_filter( 'wp_sitemaps_posts_entry', array( $this, 'filter_posts_entry' ), 20, 3 );
		add_filter( 'wp_sitemaps_stylesheet_css', array( $this, 'filter_stylesheet_css' ), 20 );
	}

	/**
	 * Determine whether Digitaluna Technical SEO Assistant sitemap customizations should apply.
	 * Opt-in by default and automatically yields when a dedicated SEO plugin is active.
	 *
	 * @return bool
	 */
	public static function is_active() {
		if ( ! Options::is_enabled( 'sitemap_enabled' ) ) {
			return false;
		}

		if ( Options::is_enabled( 'seo_auto_yield' ) && '' !== Search_Appearance::detect_external_seo_plugin() ) {
			return false;
		}

		return true;
	}

	/**
	 * Return the active WordPress Core Sitemap Index URL (works on both plain and pretty permalinks).
	 *
	 * @return string
	 */
	public static function get_index_url() {
		if ( function_exists( 'wp_sitemaps_get_server' ) ) {
			$server = wp_sitemaps_get_server();
			if ( is_object( $server ) && isset( $server->index ) && method_exists( $server->index, 'get_index_url' ) ) {
				return (string) $server->index->get_index_url();
			}
		}

		return get_option( 'permalink_structure' )
			? home_url( '/wp-sitemap.xml' )
			: home_url( '/?sitemap=index' );
	}

	/**
	 * Return active sitemap index entries reported by WordPress Core Sitemaps.
	 *
	 * @return array<int, array{loc:string,lastmod:string}>
	 */
	public static function get_index_entries() {
		$entries = array();

		if ( ! function_exists( 'wp_sitemaps_get_server' ) ) {
			return $entries;
		}

		$server = wp_sitemaps_get_server();
		if ( ! is_object( $server ) || ! method_exists( $server, 'sitemaps_enabled' ) || ! $server->sitemaps_enabled() ) {
			return $entries;
		}

		if ( ! isset( $server->index ) || ! method_exists( $server->index, 'get_sitemap_list' ) ) {
			return $entries;
		}

		$list = $server->index->get_sitemap_list();
		if ( ! is_array( $list ) ) {
			return $entries;
		}

		foreach ( $list as $item ) {
			if ( is_array( $item ) && ! empty( $item['loc'] ) ) {
				$entries[] = array(
					'loc'     => (string) $item['loc'],
					'lastmod' => isset( $item['lastmod'] ) ? (string) $item['lastmod'] : '',
				);
			}
		}

		return $entries;
	}

	/**
	 * Filter included post types in WordPress Core XML Sitemaps.
	 *
	 * @param array<string, \WP_Post_Type> $post_types Default sitemap post types.
	 * @return array<string, \WP_Post_Type>
	 */
	public function filter_post_types( $post_types ) {
		if ( ! is_array( $post_types ) ) {
			return array();
		}

		$selected = (array) Options::get( 'sitemap_post_types', array( 'post', 'page' ) );
		foreach ( array_keys( $post_types ) as $slug ) {
			if ( ! in_array( $slug, $selected, true ) ) {
				unset( $post_types[ $slug ] );
			}
		}

		return $post_types;
	}

	/**
	 * Filter included taxonomies in WordPress Core XML Sitemaps.
	 *
	 * @param array<string, \WP_Taxonomy> $taxonomies Default sitemap taxonomies.
	 * @return array<string, \WP_Taxonomy>
	 */
	public function filter_taxonomies( $taxonomies ) {
		if ( ! is_array( $taxonomies ) ) {
			return array();
		}

		$selected = (array) Options::get( 'sitemap_taxonomies', array( 'category', 'post_tag' ) );
		foreach ( array_keys( $taxonomies ) as $slug ) {
			if ( ! in_array( $slug, $selected, true ) ) {
				unset( $taxonomies[ $slug ] );
			}
		}

		return $taxonomies;
	}

	/**
	 * Optionally omit the WordPress Core users/authors sitemap provider unless enabled.
	 *
	 * @param mixed  $provider Sitemap provider instance.
	 * @param string $name     Provider name.
	 * @return mixed
	 */
	public function filter_providers( $provider, $name = '' ) {
		if ( 'users' === (string) $name && ! Options::is_enabled( 'sitemap_include_authors' ) ) {
			return false;
		}

		return $provider;
	}

	/**
	 * Filter the maximum URLs per sitemap file.
	 *
	 * @param int $max_urls Core default maximum URLs per sitemap.
	 * @return int
	 */
	public function filter_max_urls( $max_urls ) {
		$configured = (int) Options::get( 'sitemap_links_per_index', 1000 );
		return max( 100, min( 5000, $configured > 0 ? $configured : (int) $max_urls ) );
	}

	/**
	 * Exclude manually excluded Post IDs and posts flagged noindex from post sitemaps.
	 *
	 * @param array<string, mixed> $args      WP_Query arguments.
	 * @param string               $post_type Post type slug.
	 * @return array<string, mixed>
	 */
	public function filter_posts_query_args( $args, $post_type = '' ) {
		if ( ! is_array( $args ) ) {
			return $args;
		}

		$excluded = self::get_excluded_post_ids();
		if ( empty( $excluded ) ) {
			return $args;
		}

		$existing = isset( $args['post__not_in'] ) && is_array( $args['post__not_in'] ) ? $args['post__not_in'] : array();
		// phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- WordPress Core wp_sitemaps_posts_query_args uses post__not_in to exclude configured and noindex posts before sitemap pagination.
		$args['post__not_in'] = array_values( array_unique( array_merge( array_map( 'intval', $existing ), $excluded ) ) );

		return $args;
	}

	/**
	 * Add accurate ISO-8601 lastmod dates to WordPress Core post sitemap entries.
	 *
	 * @param array<string, mixed> $sitemap_entry Sitemap entry array.
	 * @param \WP_Post             $post          Post object.
	 * @param string               $post_type     Post type slug.
	 * @return array<string, mixed>
	 */
	public function filter_posts_entry( $sitemap_entry, $post, $post_type = '' ) {
		if ( is_array( $sitemap_entry ) && $post instanceof \WP_Post && empty( $sitemap_entry['lastmod'] ) ) {
			$lastmod = get_post_modified_time( 'c', true, $post );
			if ( is_string( $lastmod ) && '' !== $lastmod ) {
				$sitemap_entry['lastmod'] = $lastmod;
			}
		}

		return $sitemap_entry;
	}

	/**
	 * Provide clean browser-readable CSS for WordPress Core's built-in XSL sitemap stylesheet.
	 *
	 * @param string $css Core default sitemap CSS.
	 * @return string
	 */
	public function filter_stylesheet_css( $css ) {
		return 'body{font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;background:#f6f8fb;color:#0f172a;margin:0;padding:32px 16px;}'
			. '#sitemap{max-width:960px;margin:0 auto;}'
			. '#sitemap__header{background:#fff;border:1px solid #e2e8f0;border-left:4px solid #0052cc;border-radius:10px;padding:20px 24px;margin-bottom:20px;}'
			. '#sitemap__header h1{margin:0 0 6px;font-size:20px;color:#0b1a4a;}'
			. '#sitemap__header p{margin:0;font-size:13px;color:#475569;}'
			. '#sitemap__table{width:100%;border-collapse:collapse;background:#fff;border:1px solid #e2e8f0;border-radius:10px;overflow:hidden;font-size:13px;}'
			. '#sitemap__table th{text-align:left;background:#f1f5f9;color:#475569;font-size:11.5px;text-transform:uppercase;letter-spacing:.04em;padding:11px 14px;border-bottom:1px solid #e2e8f0;}'
			. '#sitemap__table td{padding:10px 14px;border-bottom:1px solid #e2e8f0;word-break:break-all;}'
			. '#sitemap__table tr:last-child td{border-bottom:0;}'
			. '#sitemap__table tr:hover td{background:#f8fafc;}'
			. 'a{color:#0052cc;text-decoration:none;}'
			. 'a:hover{text-decoration:underline;}';
	}

	/**
	 * Combine manually excluded Post IDs and posts flagged noindex in the SEO metabox.
	 *
	 * @return array<int, int>
	 */
	private static function get_excluded_post_ids() {
		global $wpdb;

		$manual = array_map( 'intval', (array) Options::get( 'sitemap_exclude_post_ids', array() ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$noindex_ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value = %s",
				'_digitaluna_technical_seo_assistant_seo_noindex',
				'1'
			)
		);

		$noindex_ids = is_array( $noindex_ids ) ? array_map( 'intval', $noindex_ids ) : array();
		return array_values( array_unique( array_filter( array_merge( $manual, $noindex_ids ) ) ) );
	}
}
