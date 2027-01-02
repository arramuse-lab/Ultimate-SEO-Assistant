<?php
/**
 * Google Search Console connection & Webmaster Verification module.
 *
 * Supports both instant HTML meta-tag verification (Google, Bing, Yandex, Pinterest, Baidu)
 * and direct self-hosted Google OAuth 2.0 API integration (1-click Sitemap submission +
 * on-demand 28-day Search Analytics) without any intermediary third-party proxy servers.
 *
 * @package Digitaluna_Technical_SEO_Assistant
 */

namespace Digitaluna_Technical_SEO_Assistant;

defined( 'ABSPATH' ) || exit;

/**
 * Manages Search Console verification meta tags and direct Google Search Console API actions.
 */
class Search_Console {

	/**
	 * Option key for storing OAuth tokens locally.
	 */
	const TOKEN_OPTION = 'digitaluna_technical_seo_assistant_gsc_tokens';

	/**
	 * Option key for caching the most recent on-demand 28-day GSC summary.
	 */
	const STATS_OPTION = 'digitaluna_technical_seo_assistant_gsc_stats_cache';

	/**
	 * Google OAuth 2.0 & Search Console Webmasters v3 endpoints.
	 */
	const OAUTH_AUTH_URL  = 'https://accounts.google.com/o/oauth2/v2/auth';
	const OAUTH_TOKEN_URL = 'https://oauth2.googleapis.com/token';
	const GSC_API_BASE    = 'https://www.googleapis.com/webmasters/v3/';

	/**
	 * Register frontend verification head tags, dynamic robots.txt filter, and admin OAuth/AJAX handlers.
	 */
	public function register_hooks() {
		add_action( 'wp_head', array( $this, 'output_verification_tags' ), 1 );
		add_filter( 'robots_txt', array( $this, 'filter_robots_txt' ), 999, 2 );

		if ( is_admin() ) {
			add_action( 'admin_post_digitaluna_technical_seo_assistant_gsc_connect', array( $this, 'handle_oauth_connect' ) );
			add_action( 'admin_post_digitaluna_technical_seo_assistant_gsc_oauth_callback', array( $this, 'handle_oauth_callback' ) );
			add_action( 'admin_post_digitaluna_technical_seo_assistant_gsc_disconnect', array( $this, 'handle_oauth_disconnect' ) );
			add_action( 'wp_ajax_digitaluna_technical_seo_assistant_gsc_submit_sitemap', array( $this, 'ajax_submit_sitemap' ) );
			add_action( 'wp_ajax_digitaluna_technical_seo_assistant_gsc_fetch_stats', array( $this, 'ajax_fetch_stats' ) );
		}
	}

	/**
	 * Dynamically replace WordPress virtual robots.txt output when enabled in Search Console settings.
	 * Respects WordPress "Discourage search engines from indexing this site" ($public == '0').
	 *
	 * @param mixed $output Default robots.txt output.
	 * @param mixed $public Site visibility flag ('1' public, '0' discouraged).
	 * @return string
	 */
	public function filter_robots_txt( $output, $public ) {
		if ( ! Options::is_enabled( 'robots_txt_enabled' ) ) {
			return (string) $output;
		}

		if ( '0' === (string) $public || empty( $public ) ) {
			return "User-agent: *\nDisallow: /\n";
		}

		return self::build_robots_txt();
	}

	/**
	 * Build clean dynamic robots.txt rules with domain resolved automatically from WordPress home_url().
	 *
	 * @return string
	 */
	public static function build_robots_txt() {
		$domain = rtrim( (string) home_url( '/' ), '/' );

		$lines = array(
			'User-agent: *',
			'Disallow: /wp-admin/',
			'Allow: /wp-admin/admin-ajax.php',
			'Disallow: /?s=',
			'Disallow: /search/',
			'Disallow: /*/feed/',
			'Disallow: /*?feed=',
			'Disallow: /*&feed=',
			'Disallow: /*?*replytocom=',
			'Disallow: /trackback/',
			'',
			'Sitemap: ' . $domain . '/wp-sitemap.xml',
			'Sitemap: ' . $domain . '/news-sitemap.xml',
		);

		return implode( "\n", $lines ) . "\n";
	}

	/**
	 * Detect whether a physical static robots.txt file exists in ABSPATH (which bypasses WordPress robots_txt filter).
	 *
	 * @return bool
	 */
	public static function has_physical_robots_txt() {
		return defined( 'ABSPATH' ) && is_file( ABSPATH . 'robots.txt' );
	}

	/**
	 * Return ready-to-copy standalone PHP snippet (Code Snippets / MU-plugin) matching the exact dynamic robots.txt rules.
	 *
	 * @return string
	 */
	public static function get_standalone_robots_snippet() {
		$lines = array(
			'<?php',
			'/**',
			' * Plugin Name: Dynamic robots.txt Rules',
			' * Description: Dynamically replaces WordPress robots.txt using the active home_url() domain while respecting blog_public.',
			' */',
			'',
			"defined( 'ABSPATH' ) || exit;",
			'',
			"add_filter( 'robots_txt', function ( \$output, \$public ) {",
			"	if ( '0' === (string) \$public || empty( \$public ) ) {",
			'		return "User-agent: *\\nDisallow: /\\n";',
			'	}',
			'',
			"	\$domain = untrailingslashit( home_url( '/' ) );",
			'',
			'	$lines = array(',
			"		'User-agent: *',",
			"		'Disallow: /wp-admin/',",
			"		'Allow: /wp-admin/admin-ajax.php',",
			"		'Disallow: /?s=',",
			"		'Disallow: /search/',",
			"		'Disallow: /*/feed/',",
			"		'Disallow: /*?feed=',",
			"		'Disallow: /*&feed=',",
			"		'Disallow: /*?*replytocom=',",
			"		'Disallow: /trackback/',",
			"		'',",
			"		'Sitemap: ' . \$domain . '/wp-sitemap.xml',",
			"		'Sitemap: ' . \$domain . '/news-sitemap.xml',",
			'	);',
			'',
			'	return implode( "\\n", $lines ) . "\\n";',
			'}, 999, 2 );',
		);

		return implode( "\n", $lines );
	}

	/**
	 * Print clean Webmaster verification <meta> tags inside <head>.
	 */
	public function output_verification_tags() {
		if ( ! is_front_page() && ! is_home() ) {
			return;
		}

		$map = array(
			'gsc_verification_code'       => 'google-site-verification',
			'bing_verification_code'      => 'msvalidate.01',
			'yandex_verification_code'    => 'yandex-verification',
			'pinterest_verification_code' => 'p:domain_verify',
			'baidu_verification_code'     => 'baidu-site-verification',
		);

		foreach ( $map as $opt_key => $meta_name ) {
			$token = trim( (string) Options::get( $opt_key, '' ) );
			if ( '' !== $token ) {
				echo '<meta name="' . esc_attr( $meta_name ) . '" content="' . esc_attr( $token ) . '">' . "\n";
			}
		}
	}

	/**
	 * Return the OAuth 2.0 Redirect URI to register in Google Cloud Console.
	 *
	 * @return string
	 */
	public static function get_redirect_uri() {
		return admin_url( 'admin-post.php?action=digitaluna_technical_seo_assistant_gsc_oauth_callback' );
	}

	/**
	 * Check whether direct Google Search Console OAuth tokens are stored.
	 *
	 * @return bool
	 */
	public static function is_oauth_connected() {
		$tokens = get_option( self::TOKEN_OPTION, array() );
		return is_array( $tokens ) && ! empty( $tokens['access_token'] );
	}

	/**
	 * Return the active GSC property identifier (user-configured or default home URL).
	 *
	 * @return string
	 */
	public static function get_property_url() {
		$prop = trim( (string) Options::get( 'gsc_property_url', '' ) );
		return '' !== $prop ? $prop : trailingslashit( home_url( '/' ) );
	}

	/**
	 * Start direct Google OAuth 2.0 authorization flow.
	 */
	public function handle_oauth_connect() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized.', 'digitaluna-technical-seo-assistant' ) );
		}

		check_admin_referer( 'digitaluna_technical_seo_assistant_gsc_connect_action', 'digitaluna_technical_seo_assistant_gsc_connect_nonce' );

		$client_id     = trim( (string) Options::get( 'gsc_client_id', '' ) );
		$client_secret = trim( (string) Options::get( 'gsc_client_secret', '' ) );

		if ( '' === $client_id || '' === $client_secret ) {
			wp_safe_redirect(
				add_query_arg(
					array(
						'page'         => Admin::MENU_SLUG,
						'tab'          => 'search-console',
						'dtseo_notice' => 'gsc_missing_creds',
					),
					admin_url( 'admin.php' )
				)
			);
			exit;
		}

		$state = wp_create_nonce( 'digitaluna_technical_seo_assistant_gsc_oauth_state' );

		$auth_url = add_query_arg(
			array(
				'client_id'              => $client_id,
				'redirect_uri'           => self::get_redirect_uri(),
				'response_type'          => 'code',
				'scope'                  => 'https://www.googleapis.com/auth/webmasters',
				'access_type'            => 'offline',
				'prompt'                 => 'consent',
				'include_granted_scopes' => 'true',
				'state'                  => $state,
			),
			self::OAUTH_AUTH_URL
		);

		// phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- External Google OAuth consent screen.
		wp_redirect( $auth_url );
		exit;
	}

	/**
	 * Handle OAuth 2.0 callback from Google and exchange authorization code for tokens.
	 */
	public function handle_oauth_callback() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized.', 'digitaluna-technical-seo-assistant' ) );
		}

		$state = isset( $_GET['state'] ) ? sanitize_text_field( wp_unslash( $_GET['state'] ) ) : '';
		$code  = isset( $_GET['code'] ) ? sanitize_text_field( wp_unslash( $_GET['code'] ) ) : '';

		if ( '' === $code || ! wp_verify_nonce( $state, 'digitaluna_technical_seo_assistant_gsc_oauth_state' ) ) {
			wp_safe_redirect(
				add_query_arg(
					array(
						'page'         => Admin::MENU_SLUG,
						'tab'          => 'search-console',
						'dtseo_notice' => 'gsc_auth_failed',
					),
					admin_url( 'admin.php' )
				)
			);
			exit;
		}

		$response = wp_remote_post(
			self::OAUTH_TOKEN_URL,
			array(
				'timeout' => 20,
				'body'    => array(
					'code'          => $code,
					'client_id'     => trim( (string) Options::get( 'gsc_client_id', '' ) ),
					'client_secret' => trim( (string) Options::get( 'gsc_client_secret', '' ) ),
					'redirect_uri'  => self::get_redirect_uri(),
					'grant_type'    => 'authorization_code',
				),
			)
		);

		$ok = false;
		if ( ! is_wp_error( $response ) && 200 === (int) wp_remote_retrieve_response_code( $response ) ) {
			$body = json_decode( (string) wp_remote_retrieve_body( $response ), true );
			if ( is_array( $body ) && ! empty( $body['access_token'] ) ) {
				$existing_tokens = get_option( self::TOKEN_OPTION, array() );
				$prev_refresh    = is_array( $existing_tokens ) ? (string) ( $existing_tokens['refresh_token'] ?? '' ) : '';
				$new_refresh     = ! empty( $body['refresh_token'] ) ? (string) $body['refresh_token'] : $prev_refresh;

				$tokens = array(
					'access_token'  => sanitize_text_field( (string) $body['access_token'] ),
					'refresh_token' => sanitize_text_field( $new_refresh ),
					'expires_at'    => time() + (int) ( $body['expires_in'] ?? 3500 ),
					'connected_at'  => current_time( 'mysql' ),
				);
				update_option( self::TOKEN_OPTION, $tokens, false );
				$ok = true;
			}
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'         => Admin::MENU_SLUG,
					'tab'          => 'search-console',
					'dtseo_notice' => $ok ? 'gsc_connected' : 'gsc_auth_failed',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Disconnect Google Search Console OAuth tokens.
	 */
	public function handle_oauth_disconnect() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized.', 'digitaluna-technical-seo-assistant' ) );
		}

		check_admin_referer( 'digitaluna_technical_seo_assistant_gsc_disconnect_action', 'digitaluna_technical_seo_assistant_gsc_disconnect_nonce' );

		delete_option( self::TOKEN_OPTION );
		delete_option( self::STATS_OPTION );

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'         => Admin::MENU_SLUG,
					'tab'          => 'search-console',
					'dtseo_notice' => 'gsc_disconnected',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Retrieve a valid access token, automatically refreshing via refresh_token if expired.
	 *
	 * @return string|\WP_Error
	 */
	private static function get_valid_access_token() {
		$tokens = get_option( self::TOKEN_OPTION, array() );
		if ( ! is_array( $tokens ) || empty( $tokens['access_token'] ) ) {
			return new \WP_Error( 'not_connected', __( 'Google Search Console OAuth is not connected yet.', 'digitaluna-technical-seo-assistant' ) );
		}

		$expires_at = (int) ( $tokens['expires_at'] ?? 0 );
		if ( $expires_at > ( time() + 60 ) ) {
			return (string) $tokens['access_token'];
		}

		$refresh = (string) ( $tokens['refresh_token'] ?? '' );
		if ( '' === $refresh ) {
			return new \WP_Error( 'token_expired', __( 'Access token expired. Please reconnect Google Search Console.', 'digitaluna-technical-seo-assistant' ) );
		}

		$response = wp_remote_post(
			self::OAUTH_TOKEN_URL,
			array(
				'timeout' => 20,
				'body'    => array(
					'client_id'     => trim( (string) Options::get( 'gsc_client_id', '' ) ),
					'client_secret' => trim( (string) Options::get( 'gsc_client_secret', '' ) ),
					'refresh_token' => $refresh,
					'grant_type'    => 'refresh_token',
				),
			)
		);

		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			return new \WP_Error( 'refresh_failed', __( 'Failed to refresh Google OAuth token. Please reconnect.', 'digitaluna-technical-seo-assistant' ) );
		}

		$body = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $body ) || empty( $body['access_token'] ) ) {
			return new \WP_Error( 'refresh_invalid', __( 'Invalid refresh response from Google.', 'digitaluna-technical-seo-assistant' ) );
		}

		$tokens['access_token'] = sanitize_text_field( (string) $body['access_token'] );
		$tokens['expires_at']   = time() + (int) ( $body['expires_in'] ?? 3500 );
		update_option( self::TOKEN_OPTION, $tokens, false );

		return $tokens['access_token'];
	}

	/**
	 * AJAX handler: submit the WordPress XML Sitemap URL directly to Google Search Console.
	 */
	public function ajax_submit_sitemap() {
		check_ajax_referer( 'digitaluna_technical_seo_assistant_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized.', 'digitaluna-technical-seo-assistant' ) ), 403 );
		}

		$token = self::get_valid_access_token();
		if ( is_wp_error( $token ) ) {
			wp_send_json_error( array( 'message' => $token->get_error_message() ) );
		}

		$property    = self::get_property_url();
		$sitemap_url = Sitemap::get_index_url();
		$endpoint    = self::GSC_API_BASE . 'sites/' . rawurlencode( $property ) . '/sitemaps/' . rawurlencode( $sitemap_url );

		$response = wp_remote_request(
			$endpoint,
			array(
				'method'  => 'PUT',
				'timeout' => 20,
				'body'    => '',
				'headers' => array(
					'Authorization'  => 'Bearer ' . $token,
					'Content-Length' => '0',
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			wp_send_json_error( array( 'message' => $response->get_error_message() ) );
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( $code >= 200 && $code < 300 ) {
			wp_send_json_success(
				array(
					/* translators: %s: submitted sitemap URL */
					'message' => sprintf( __( 'Sitemap submitted to Google Search Console: %s', 'digitaluna-technical-seo-assistant' ), $sitemap_url ),
				)
			);
		}

		$body = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		$msg  = isset( $body['error']['message'] )
			? sanitize_text_field( (string) $body['error']['message'] )
			: __( 'Google Search Console rejected the sitemap submission. Verify property URL matches GSC.', 'digitaluna-technical-seo-assistant' );

		wp_send_json_error( array( 'message' => $msg ) );
	}

	/**
	 * AJAX handler: fetch last 28 days of Google Search Console Search Performance on demand.
	 */
	public function ajax_fetch_stats() {
		check_ajax_referer( 'digitaluna_technical_seo_assistant_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized.', 'digitaluna-technical-seo-assistant' ) ), 403 );
		}

		$token = self::get_valid_access_token();
		if ( is_wp_error( $token ) ) {
			wp_send_json_error( array( 'message' => $token->get_error_message() ) );
		}

		$property = self::get_property_url();
		$endpoint = self::GSC_API_BASE . 'sites/' . rawurlencode( $property ) . '/searchAnalytics/query';
		$end      = gmdate( 'Y-m-d', strtotime( '-2 days' ) );
		$start    = gmdate( 'Y-m-d', strtotime( '-30 days' ) );

		$response = wp_remote_post(
			$endpoint,
			array(
				'timeout' => 25,
				'headers' => array(
					'Authorization' => 'Bearer ' . $token,
					'Content-Type'  => 'application/json',
				),
				'body'    => wp_json_encode(
					array(
						'startDate'  => $start,
						'endDate'    => $end,
						'dimensions' => array( 'query' ),
						'rowLimit'   => 10,
					)
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			wp_send_json_error( array( 'message' => $response->get_error_message() ) );
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = json_decode( (string) wp_remote_retrieve_body( $response ), true );

		if ( 200 !== $code || ! is_array( $body ) ) {
			$msg = isset( $body['error']['message'] )
				? sanitize_text_field( (string) $body['error']['message'] )
				: __( 'Could not fetch Search Analytics from Google Search Console.', 'digitaluna-technical-seo-assistant' );
			wp_send_json_error( array( 'message' => $msg ) );
		}

		$rows        = is_array( $body['rows'] ?? null ) ? $body['rows'] : array();
		$clicks      = 0;
		$impressions = 0;
		$pos_sum     = 0.0;
		$queries     = array();

		foreach ( $rows as $row ) {
			$r_clicks = (int) ( $row['clicks'] ?? 0 );
			$r_impr   = (int) ( $row['impressions'] ?? 0 );
			$r_ctr    = round( (float) ( $row['ctr'] ?? 0 ) * 100, 1 );
			$r_pos    = round( (float) ( $row['position'] ?? 0 ), 1 );

			$clicks      += $r_clicks;
			$impressions += $r_impr;
			$pos_sum     += $r_pos;

			$queries[] = array(
				'query'       => sanitize_text_field( (string) ( $row['keys'][0] ?? '' ) ),
				'clicks'      => $r_clicks,
				'impressions' => $r_impr,
				'ctr'         => $r_ctr . '%',
				'position'    => $r_pos,
			);
		}

		$count       = count( $rows );
		$total_ctr   = $impressions > 0 ? round( ( $clicks / $impressions ) * 100, 1 ) . '%' : '0%';
		$avg_pos     = $count > 0 ? round( $pos_sum / $count, 1 ) : 0;

		// Fetch true site-wide 28-day summary totals (without dimensions) so totals are not limited to the top 10 queries.
		$summary_resp = wp_remote_post(
			$endpoint,
			array(
				'timeout' => 20,
				'headers' => array(
					'Authorization' => 'Bearer ' . $token,
					'Content-Type'  => 'application/json',
				),
				'body'    => wp_json_encode(
					array(
						'startDate' => $start,
						'endDate'   => $end,
					)
				),
			)
		);

		if ( ! is_wp_error( $summary_resp ) && 200 === (int) wp_remote_retrieve_response_code( $summary_resp ) ) {
			$summary_body = json_decode( (string) wp_remote_retrieve_body( $summary_resp ), true );
			$summary_row  = is_array( $summary_body['rows'][0] ?? null ) ? $summary_body['rows'][0] : null;
			if ( is_array( $summary_row ) ) {
				$clicks      = (int) ( $summary_row['clicks'] ?? $clicks );
				$impressions = (int) ( $summary_row['impressions'] ?? $impressions );
				$total_ctr   = round( (float) ( $summary_row['ctr'] ?? 0 ) * 100, 1 ) . '%';
				$avg_pos     = round( (float) ( $summary_row['position'] ?? $avg_pos ), 1 );
			}
		}

		$stats = array(
			'fetched_at'  => current_time( 'mysql' ),
			'period'      => $start . ' → ' . $end,
			'clicks'      => $clicks,
			'impressions' => $impressions,
			'ctr'         => $total_ctr,
			'position'    => $avg_pos,
			'queries'     => $queries,
		);

		update_option( self::STATS_OPTION, $stats, false );

		wp_send_json_success(
			array(
				'stats'   => $stats,
				'message' => __( 'Search Console metrics updated.', 'digitaluna-technical-seo-assistant' ),
			)
		);
	}
}
