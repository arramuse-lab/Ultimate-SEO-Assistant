<?php
/**
 * Performance Analyzer: Google PageSpeed Insights v5 & GTmetrix REST API v2.0,
 * Real User CrUX Field Data, Performance Recommendations Matrix, Scheduled Monitoring,
 * Regression Alerts, Weekly Digest, Historical SVG Graph, and CSV Export.
 *
 * @package Digitaluna_Technical_SEO_Assistant
 */

namespace Digitaluna_Technical_SEO_Assistant;

defined( 'ABSPATH' ) || exit;

/**
 * Handles PageSpeed Insights and GTmetrix performance testing, monitoring, alerts, and reporting.
 */
class Pagespeed {

	/**
	 * Google PageSpeed Insights API v5 endpoint.
	 */
	const API_ENDPOINT = 'https://www.googleapis.com/pagespeedonline/v5/runPagespeed';

	/**
	 * Official GTmetrix REST API v2.0 base URL.
	 */
	const GTMETRIX_API = 'https://gtmetrix.com/api/2.0/';

	/**
	 * Maximum stored history items (supports historical graphs and CSV export).
	 */
	const MAX_HISTORY = 30;

	/**
	 * Maximum stored regression alert log entries.
	 */
	const MAX_ALERTS = 20;

	/**
	 * Register cron schedules and automated monitoring / weekly digest callbacks.
	 */
	public function register_hooks() {
		add_filter( 'cron_schedules', array( $this, 'register_cron_schedules' ) );
		add_action( 'digitaluna_technical_seo_assistant_monitor_cron', array( __CLASS__, 'run_scheduled_monitoring' ) );
		add_action( 'digitaluna_technical_seo_assistant_weekly_digest_cron', array( __CLASS__, 'send_weekly_digest' ) );
	}

	/**
	 * Register monthly recurrence schedule for performance monitoring.
	 *
	 * @param mixed $schedules Existing WP cron schedules.
	 * @return array<string, mixed>
	 */
	public function register_cron_schedules( $schedules ) {
		if ( ! is_array( $schedules ) ) {
			$schedules = array();
		}

		if ( ! isset( $schedules['digitaluna_technical_seo_assistant_monthly'] ) ) {
			$schedules['digitaluna_technical_seo_assistant_monthly'] = array(
				'interval' => 30 * DAY_IN_SECONDS,
				'display'  => __( 'Once Monthly (Digitaluna Technical SEO Assistant)', 'digitaluna-technical-seo-assistant' ),
			);
		}

		return $schedules;
	}

	/**
	 * Supported global GTmetrix test server locations.
	 *
	 * @return array<string, string>
	 */
	public static function get_gtmetrix_locations() {
		return array(
			'1' => __( 'Vancouver, Canada (North America)', 'digitaluna-technical-seo-assistant' ),
			'2' => __( 'London, UK (Europe)', 'digitaluna-technical-seo-assistant' ),
			'3' => __( 'Sydney, Australia (Asia-Pacific)', 'digitaluna-technical-seo-assistant' ),
			'4' => __( 'San Antonio, USA (North America)', 'digitaluna-technical-seo-assistant' ),
			'5' => __( 'Mumbai, India (Asia)', 'digitaluna-technical-seo-assistant' ),
			'6' => __( 'Hong Kong, China (Asia)', 'digitaluna-technical-seo-assistant' ),
			'7' => __( 'Sao Paulo, Brazil (South America)', 'digitaluna-technical-seo-assistant' ),
		);
	}

	/**
	 * Supported GTmetrix connection throttling presets.
	 *
	 * @return array<string, string>
	 */
	public static function get_gtmetrix_connections() {
		return array(
			'unthrottled' => __( 'Unthrottled (Broadband)', 'digitaluna-technical-seo-assistant' ),
			'cable'       => __( 'Cable (5/1 Mbps, 28ms)', 'digitaluna-technical-seo-assistant' ),
			'lte'         => __( 'LTE Mobile (15/10 Mbps, 70ms)', 'digitaluna-technical-seo-assistant' ),
			'4g'          => __( '4G Mobile (9/9 Mbps, 170ms)', 'digitaluna-technical-seo-assistant' ),
			'3g'          => __( '3G Mobile (1.6/0.76 Mbps, 300ms)', 'digitaluna-technical-seo-assistant' ),
		);
	}

	/**
	 * Convert composite numeric score (0-100) into Letter Grade (A-F).
	 *
	 * @param int $score Composite score.
	 * @return string
	 */
	public static function score_to_grade( $score ) {
		$s = (int) $score;
		if ( $s >= 90 ) {
			return 'A';
		}
		if ( $s >= 80 ) {
			return 'B';
		}
		if ( $s >= 70 ) {
			return 'C';
		}
		if ( $s >= 60 ) {
			return 'D';
		}
		if ( $s >= 50 ) {
			return 'E';
		}
		return 'F';
	}

	/**
	 * Run a live performance analysis via Google PageSpeed Insights v5 (Lighthouse + CrUX)
	 * or Official GTmetrix REST API v2.0.
	 *
	 * @param string               $url      Target URL (defaults to home_url()).
	 * @param string               $strategy 'mobile' or 'desktop'.
	 * @param string               $engine   'psi' or 'gtmetrix'.
	 * @param array<string, mixed> $extra    Optional test overrides (location, connection, adblock).
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function run_test( $url = '', $strategy = 'mobile', $engine = 'psi', $extra = array() ) {
		$target   = '' !== trim( (string) $url ) ? esc_url_raw( trim( (string) $url ) ) : home_url( '/' );
		$strategy = 'desktop' === strtolower( (string) $strategy ) ? 'desktop' : 'mobile';
		$engine   = 'gtmetrix' === strtolower( (string) $engine ) ? 'gtmetrix' : 'psi';

		if ( empty( $target ) || ! wp_http_validate_url( $target ) ) {
			return new \WP_Error( 'invalid_url', __( 'Please enter a valid public URL to analyze.', 'digitaluna-technical-seo-assistant' ) );
		}

		if ( 'gtmetrix' === $engine ) {
			$result = self::run_gtmetrix_test( $target, $strategy, is_array( $extra ) ? $extra : array() );
		} else {
			$result = self::run_psi_test( $target, $strategy );
		}

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		self::append_history( $result );
		self::maybe_send_alert( $result );

		return $result;
	}

	/**
	 * Run analysis via Google PageSpeed Insights v5 (Lighthouse + CrUX Field Data).
	 *
	 * @param string $target   Validated public URL.
	 * @param string $strategy 'mobile' or 'desktop'.
	 * @return array<string, mixed>|\WP_Error
	 */
	private static function run_psi_test( $target, $strategy ) {
		$request_url = self::API_ENDPOINT
			. '?url=' . rawurlencode( $target )
			. '&strategy=' . rawurlencode( $strategy )
			. '&category=performance&category=best-practices';

		$api_key = trim( (string) Options::get( 'pagespeed_api_key', '' ) );
		if ( '' !== $api_key ) {
			$request_url .= '&key=' . rawurlencode( $api_key );
		}

		$response = wp_remote_get(
			$request_url,
			array(
				'timeout' => 50,
				'headers' => array(
					'Accept' => 'application/json',
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = json_decode( (string) wp_remote_retrieve_body( $response ), true );

		if ( 200 !== $code || ! is_array( $body ) || empty( $body['lighthouseResult'] ) ) {
			$api_message = isset( $body['error']['message'] )
				? sanitize_text_field( (string) $body['error']['message'] )
				: __( 'Unable to reach Google PageSpeed Insights API. Add a free API key below if rate-limited.', 'digitaluna-technical-seo-assistant' );

			return new \WP_Error( 'pagespeed_api_error', $api_message );
		}

		$lh     = $body['lighthouseResult'];
		$audits = is_array( $lh['audits'] ?? null ) ? $lh['audits'] : array();
		$score  = isset( $lh['categories']['performance']['score'] )
			? (int) round( (float) $lh['categories']['performance']['score'] * 100 )
			: 0;

		$structure_score = self::compute_structure_score( $lh, $audits );
		$composite       = (int) round( ( $score * 0.7 ) + ( $structure_score * 0.3 ) );
		$grade           = self::score_to_grade( $composite );

		$opportunities = array();
		foreach ( $audits as $id => $audit ) {
			if ( ! is_array( $audit ) ) {
				continue;
			}
			$details_type = $audit['details']['type'] ?? '';
			$audit_score  = $audit['score'] ?? null;
			if ( 'opportunity' === $details_type && is_numeric( $audit_score ) && (float) $audit_score < 0.9 ) {
				$opportunities[] = array(
					'id'      => sanitize_key( (string) $id ),
					'title'   => sanitize_text_field( (string) ( $audit['title'] ?? '' ) ),
					'display' => sanitize_text_field( (string) ( $audit['displayValue'] ?? '' ) ),
					'savings' => (int) ( $audit['details']['overallSavingsMs'] ?? 0 ),
				);
			}
		}

		usort(
			$opportunities,
			static function ( $a, $b ) {
				return (int) $b['savings'] <=> (int) $a['savings'];
			}
		);

		$lcp_ms = isset( $audits['largest-contentful-paint']['numericValue'] )
			? (int) round( (float) $audits['largest-contentful-paint']['numericValue'] )
			: 0;

		$crux      = self::extract_crux_field_data( $body );
		$resources = self::extract_resource_summary( $audits );

		return array(
			'engine'          => 'psi',
			'url'             => $target,
			'strategy'        => $strategy,
			'location'        => __( 'Google Lighthouse Lab', 'digitaluna-technical-seo-assistant' ),
			'tested_at'       => current_time( 'mysql' ),
			'grade'           => $grade,
			'score'           => $score,
			'structure_score' => $structure_score,
			'lcp_ms'          => $lcp_ms,
			'metrics'         => array(
				'lcp'  => self::extract_metric( $audits, 'largest-contentful-paint' ),
				'fcp'  => self::extract_metric( $audits, 'first-contentful-paint' ),
				'cls'  => self::extract_metric( $audits, 'cumulative-layout-shift' ),
				'tbt'  => self::extract_metric( $audits, 'total-blocking-time' ),
				'si'   => self::extract_metric( $audits, 'speed-index' ),
				'ttfb' => self::extract_metric( $audits, 'server-response-time' ),
			),
			'crux'            => $crux,
			'resources'       => $resources,
			'opportunities'   => array_slice( $opportunities, 0, 8 ),
			'report_url'      => 'https://pagespeed.web.dev/analysis?url=' . rawurlencode( $target ),
		);
	}

	/**
	 * Run performance analysis via Official GTmetrix REST API v2.0 (requires user's GTmetrix API key).
	 *
	 * @param string               $target   Validated public URL.
	 * @param string               $strategy 'mobile' or 'desktop'.
	 * @param array<string, mixed> $extra    Location, connection, adblock overrides.
	 * @return array<string, mixed>|\WP_Error
	 */
	private static function run_gtmetrix_test( $target, $strategy, $extra ) {
		$api_key = trim( (string) Options::get( 'gtmetrix_api_key', '' ) );
		if ( '' === $api_key ) {
			return new \WP_Error( 'missing_gtmetrix_key', __( 'Please save your GTmetrix API v2.0 key below to run performance tests via GTmetrix.', 'digitaluna-technical-seo-assistant' ) );
		}

		$location   = sanitize_text_field( (string) ( $extra['location'] ?? Options::get( 'gtmetrix_location', '1' ) ) );
		$connection = sanitize_key( (string) ( $extra['connection'] ?? Options::get( 'gtmetrix_connection', 'unthrottled' ) ) );
		$adblock    = isset( $extra['adblock'] ) ? ( ! empty( $extra['adblock'] ) ? 1 : 0 ) : (int) Options::get( 'gtmetrix_adblock', 0 );

		$attrs = array(
			'url'      => $target,
			'location' => $location,
			'adblock'  => $adblock,
			'report'   => 'lighthouse',
		);

		if ( 'unthrottled' !== $connection ) {
			$attrs['throttle'] = $connection;
		}
		if ( 'mobile' === $strategy ) {
			$attrs['browser'] = '3';
		}

		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Standard HTTP Basic Auth required by GTmetrix API v2.0.
		$auth_header = 'Basic ' . base64_encode( $api_key . ':' );

		$start_resp = wp_remote_post(
			self::GTMETRIX_API . 'tests',
			array(
				'timeout' => 25,
				'headers' => array(
					'Authorization' => $auth_header,
					'Content-Type'  => 'application/vnd.api+json',
					'Accept'        => 'application/vnd.api+json',
				),
				'body'    => wp_json_encode(
					array(
						'data' => array(
							'type'       => 'test',
							'attributes' => $attrs,
						),
					)
				),
			)
		);

		if ( is_wp_error( $start_resp ) ) {
			return $start_resp;
		}

		$start_code = (int) wp_remote_retrieve_response_code( $start_resp );
		$start_body = json_decode( (string) wp_remote_retrieve_body( $start_resp ), true );

		if ( $start_code < 200 || $start_code >= 300 || ! is_array( $start_body ) || empty( $start_body['data']['id'] ) ) {
			$err_msg = isset( $start_body['errors'][0]['detail'] )
				? sanitize_text_field( (string) $start_body['errors'][0]['detail'] )
				: __( 'GTmetrix API rejected the test request. Verify your API key and credits.', 'digitaluna-technical-seo-assistant' );
			return new \WP_Error( 'gtmetrix_api_error', $err_msg );
		}

		$test_id     = sanitize_text_field( (string) $start_body['data']['id'] );
		$report_data = null;

		// Poll test status cleanly (max 10 checks x 2.5s = ~25s).
		for ( $attempt = 0; $attempt < 10; $attempt++ ) {
			usleep( 2500000 );
			$poll = wp_remote_get(
				self::GTMETRIX_API . 'tests/' . rawurlencode( $test_id ),
				array(
					'timeout' => 15,
					'headers' => array(
						'Authorization' => $auth_header,
						'Accept'        => 'application/vnd.api+json',
					),
				)
			);

			if ( is_wp_error( $poll ) ) {
				continue;
			}

			$poll_body = json_decode( (string) wp_remote_retrieve_body( $poll ), true );
			$type      = $poll_body['data']['type'] ?? '';
			$state     = $poll_body['data']['attributes']['state'] ?? '';

			if ( 'report' === $type ) {
				$report_data = $poll_body['data'];
				break;
			}

			if ( 'error' === $state ) {
				$err = sanitize_text_field( (string) ( $poll_body['data']['attributes']['error'] ?? __( 'GTmetrix test failed.', 'digitaluna-technical-seo-assistant' ) ) );
				return new \WP_Error( 'gtmetrix_test_error', $err );
			}

			if ( ! empty( $poll_body['data']['relationships']['report']['data']['id'] ) ) {
				$rep_id = sanitize_text_field( (string) $poll_body['data']['relationships']['report']['data']['id'] );
				$rep    = wp_remote_get(
					self::GTMETRIX_API . 'reports/' . rawurlencode( $rep_id ),
					array(
						'timeout' => 15,
						'headers' => array(
							'Authorization' => $auth_header,
							'Accept'        => 'application/vnd.api+json',
						),
					)
				);
				if ( ! is_wp_error( $rep ) ) {
					$rep_body = json_decode( (string) wp_remote_retrieve_body( $rep ), true );
					if ( ! empty( $rep_body['data'] ) ) {
						$report_data = $rep_body['data'];
						break;
					}
				}
			}
		}

		if ( ! is_array( $report_data ) || empty( $report_data['attributes'] ) ) {
			return new \WP_Error( 'gtmetrix_timeout', __( 'GTmetrix test is still queued on the remote location. Please try again in a moment.', 'digitaluna-technical-seo-assistant' ) );
		}

		$a         = $report_data['attributes'];
		$perf      = (int) ( $a['performance_score'] ?? 0 );
		$struct    = (int) ( $a['structure_score'] ?? 0 );
		$grade     = strtoupper( sanitize_text_field( (string) ( $a['gtmetrix_grade'] ?? self::score_to_grade( (int) round( $perf * 0.7 + $struct * 0.3 ) ) ) ) );
		$lcp_ms    = (int) ( $a['largest_contentful_paint'] ?? 0 );
		$tbt_ms    = (int) ( $a['total_blocking_time'] ?? 0 );
		$cls_val   = (float) ( $a['cumulative_layout_shift'] ?? 0 );
		$fcp_ms    = (int) ( $a['first_contentful_paint'] ?? 0 );
		$si_ms     = (int) ( $a['speed_index'] ?? 0 );
		$ttfb_ms   = (int) ( $a['time_to_first_byte'] ?? 0 );
		$locations = self::get_gtmetrix_locations();

		return array(
			'engine'          => 'gtmetrix',
			'url'             => $target,
			'strategy'        => $strategy,
			'location'        => $locations[ $location ] ?? 'GTmetrix',
			'tested_at'       => current_time( 'mysql' ),
			'grade'           => $grade,
			'score'           => $perf,
			'structure_score' => $struct,
			'lcp_ms'          => $lcp_ms,
			'metrics'         => array(
				'lcp'  => self::format_ms_metric( $lcp_ms, 2500, 4000 ),
				'fcp'  => self::format_ms_metric( $fcp_ms, 1800, 3000 ),
				'cls'  => array(
					'display' => number_format( $cls_val, 3 ),
					'score'   => $cls_val <= 0.1 ? 1.0 : ( $cls_val <= 0.25 ? 0.6 : 0.2 ),
					'status'  => $cls_val <= 0.1 ? 'good' : ( $cls_val <= 0.25 ? 'needs-improvement' : 'poor' ),
				),
				'tbt'  => self::format_ms_metric( $tbt_ms, 200, 600, true ),
				'si'   => self::format_ms_metric( $si_ms, 3400, 5800 ),
				'ttfb' => self::format_ms_metric( $ttfb_ms, 800, 1800, true ),
			),
			'crux'            => array(),
			'resources'       => array(
				'total_bytes'     => (int) ( $a['page_bytes'] ?? 0 ),
				'total_formatted' => size_format( (int) ( $a['page_bytes'] ?? 0 ), 1 ),
				'total_requests'  => (int) ( $a['page_requests'] ?? 0 ),
				'dom_nodes'       => 0,
				'breakdown'       => array(),
			),
			'opportunities'   => array(),
			'report_url'      => esc_url_raw( (string) ( $report_data['links']['report_url'] ?? 'https://gtmetrix.com/' ) ),
		);
	}

	/**
	 * Compute Structure Score (0-100) from structural Lighthouse audits.
	 *
	 * @param array<string, mixed> $lh     Lighthouse result.
	 * @param array<string, mixed> $audits Lighthouse audits.
	 * @return int
	 */
	private static function compute_structure_score( $lh, $audits ) {
		$structural_keys = array(
			'uses-text-compression',
			'uses-long-cache-ttl',
			'render-blocking-resources',
			'unminified-css',
			'unminified-javascript',
			'uses-optimized-images',
			'modern-image-formats',
			'offscreen-images',
			'unsized-images',
			'font-display',
			'dom-size',
			'total-byte-weight',
			'uses-rel-preconnect',
			'third-party-facades',
			'bf-cache',
		);

		$sum   = 0.0;
		$count = 0;
		foreach ( $structural_keys as $k ) {
			if ( isset( $audits[ $k ]['score'] ) && is_numeric( $audits[ $k ]['score'] ) ) {
				$sum += (float) $audits[ $k ]['score'];
				$count++;
			}
		}

		if ( $count > 0 ) {
			return (int) round( ( $sum / $count ) * 100 );
		}

		if ( isset( $lh['categories']['best-practices']['score'] ) ) {
			return (int) round( (float) $lh['categories']['best-practices']['score'] * 100 );
		}

		return 0;
	}

	/**
	 * Extract Real User Experience (Chrome UX Report / CrUX Field Data including real INP).
	 *
	 * @param array<string, mixed> $body Full PageSpeed API JSON body.
	 * @return array<string, mixed>
	 */
	private static function extract_crux_field_data( $body ) {
		$exp = is_array( $body['loadingExperience'] ?? null ) ? $body['loadingExperience'] : array();
		if ( empty( $exp['metrics'] ) && ! empty( $body['originLoadingExperience']['metrics'] ) ) {
			$exp = $body['originLoadingExperience'];
		}

		if ( empty( $exp['metrics'] ) || ! is_array( $exp['metrics'] ) ) {
			return array();
		}

		$m   = $exp['metrics'];
		$out = array(
			'overall' => sanitize_text_field( (string) ( $exp['overall_category'] ?? '' ) ),
			'metrics' => array(),
		);

		$map = array(
			'INTERACTION_TO_NEXT_PAINT'     => array( 'key' => 'inp', 'label' => 'INP (Real Users)', 'unit' => 'ms' ),
			'LARGEST_CONTENTFUL_PAINT_MS'   => array( 'key' => 'lcp', 'label' => 'LCP (Real Users)', 'unit' => 's' ),
			'CUMULATIVE_LAYOUT_SHIFT_SCORE' => array( 'key' => 'cls', 'label' => 'CLS (Real Users)', 'unit' => 'cls' ),
			'FIRST_CONTENTFUL_PAINT_MS'     => array( 'key' => 'fcp', 'label' => 'FCP (Real Users)', 'unit' => 's' ),
			'EXPERIMENTAL_TIME_TO_FIRST_BYTE' => array( 'key' => 'ttfb', 'label' => 'TTFB (Real Users)', 'unit' => 'ms' ),
		);

		foreach ( $map as $crux_id => $meta ) {
			if ( empty( $m[ $crux_id ] ) || ! is_array( $m[ $crux_id ] ) ) {
				continue;
			}
			$p75 = (float) ( $m[ $crux_id ]['percentile'] ?? 0 );
			$cat = strtoupper( (string) ( $m[ $crux_id ]['category'] ?? '' ) );

			if ( 's' === $meta['unit'] ) {
				$display = number_format( $p75 / 1000, 1 ) . ' s';
			} elseif ( 'cls' === $meta['unit'] ) {
				$display = number_format( $p75 / 100, 2 );
			} else {
				$display = (int) round( $p75 ) . ' ms';
			}

			$status = 'FAST' === $cat ? 'good' : ( 'AVERAGE' === $cat ? 'needs-improvement' : 'poor' );

			$out['metrics'][ $meta['key'] ] = array(
				'label'   => $meta['label'],
				'display' => $display,
				'status'  => $status,
			);
		}

		return ! empty( $out['metrics'] ) ? $out : array();
	}

	/**
	 * Extract Page Weight, Request Count, DOM Size, and per-type Waterfall Summary.
	 *
	 * @param array<string, mixed> $audits Lighthouse audits.
	 * @return array<string, mixed>
	 */
	private static function extract_resource_summary( $audits ) {
		$total_bytes    = isset( $audits['total-byte-weight']['numericValue'] ) ? (int) round( (float) $audits['total-byte-weight']['numericValue'] ) : 0;
		$dom_nodes      = isset( $audits['dom-size']['numericValue'] ) ? (int) round( (float) $audits['dom-size']['numericValue'] ) : 0;
		$total_requests = 0;
		$breakdown      = array();

		$items = $audits['resource-summary']['details']['items'] ?? array();
		if ( is_array( $items ) ) {
			foreach ( $items as $item ) {
				if ( ! is_array( $item ) ) {
					continue;
				}
				$rtype = sanitize_key( (string) ( $item['resourceType'] ?? '' ) );
				$reqs  = (int) ( $item['requestCount'] ?? 0 );
				$bytes = (int) ( $item['transferSize'] ?? 0 );

				if ( 'total' === $rtype ) {
					$total_requests = $reqs;
					if ( $bytes > 0 ) {
						$total_bytes = $bytes;
					}
					continue;
				}

				if ( '' !== $rtype && ( $reqs > 0 || $bytes > 0 ) ) {
					$breakdown[] = array(
						'type'     => sanitize_text_field( (string) ( $item['label'] ?? ucfirst( $rtype ) ) ),
						'requests' => $reqs,
						'bytes'    => $bytes,
						'size'     => size_format( $bytes, 1 ),
					);
				}
			}
		}

		return array(
			'total_bytes'     => $total_bytes,
			'total_formatted' => $total_bytes > 0 ? size_format( $total_bytes, 1 ) : '-',
			'total_requests'  => $total_requests,
			'dom_nodes'       => $dom_nodes,
			'breakdown'       => $breakdown,
		);
	}

	/**
	 * Format a millisecond timing metric cleanly.
	 *
	 * @param int  $ms      Milliseconds.
	 * @param int  $good_ms Good threshold.
	 * @param int  $warn_ms Needs-improvement threshold.
	 * @param bool $keep_ms Keep as ms instead of seconds.
	 * @return array{display:string,score:float,status:string}
	 */
	private static function format_ms_metric( $ms, $good_ms, $warn_ms, $keep_ms = false ) {
		$ms      = (int) $ms;
		$display = $keep_ms ? ( $ms . ' ms' ) : ( number_format( $ms / 1000, 1 ) . ' s' );
		if ( $ms <= $good_ms ) {
			return array( 'display' => $display, 'score' => 1.0, 'status' => 'good' );
		}
		if ( $ms <= $warn_ms ) {
			return array( 'display' => $display, 'score' => 0.6, 'status' => 'needs-improvement' );
		}
		return array( 'display' => $display, 'score' => 0.2, 'status' => 'poor' );
	}

	/**
	 * Extract formatted display value and score bucket for a single Lighthouse audit.
	 *
	 * @param array<string, mixed> $audits All Lighthouse audits.
	 * @param string               $key    Audit identifier.
	 * @return array{display:string,score:float,status:string}
	 */
	private static function extract_metric( $audits, $key ) {
		$audit   = is_array( $audits[ $key ] ?? null ) ? $audits[ $key ] : array();
		$display = sanitize_text_field( (string) ( $audit['displayValue'] ?? '-' ) );
		$score   = isset( $audit['score'] ) && is_numeric( $audit['score'] ) ? (float) $audit['score'] : 0.0;

		if ( $score >= 0.9 ) {
			$status = 'good';
		} elseif ( $score >= 0.5 ) {
			$status = 'needs-improvement';
		} else {
			$status = 'poor';
		}

		return array(
			'display' => $display,
			'score'   => $score,
			'status'  => $status,
		);
	}

	/**
	 * Build live 16-point Performance Recommendations Audit Checklist (Lighthouse + GTmetrix + Core Web Vitals).
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_recommendations_checklist() {
		$o = Options::all();

		return array(
			array(
				'audit'    => __( 'Preload Largest Contentful Paint (LCP) Image', 'digitaluna-technical-seo-assistant' ),
				'category' => 'LCP / Lighthouse',
				'impact'   => 'High',
				'passed'   => ! empty( $o['preload_lcp_image'] ),
				'tab'      => 'media',
			),
			array(
				'audit'    => __( 'Do Not Lazy Load Largest Contentful Paint Image', 'digitaluna-technical-seo-assistant' ),
				'category' => 'LCP / Lighthouse',
				'impact'   => 'High',
				'passed'   => ! empty( $o['lazy_load_enabled'] ) && (int) $o['lazy_load_lcp_skip'] >= 1,
				'tab'      => 'media',
			),
			array(
				'audit'    => __( 'Use Explicit Width & Height on Image Elements (0.000 CLS)', 'digitaluna-technical-seo-assistant' ),
				'category' => 'CLS / Lighthouse',
				'impact'   => 'High',
				'passed'   => ! empty( $o['add_image_dimensions'] ),
				'tab'      => 'media',
			),
			array(
				'audit'    => __( 'Serve Images in Next-Gen Formats (WebP)', 'digitaluna-technical-seo-assistant' ),
				'category' => 'Media / Lighthouse',
				'impact'   => 'High',
				'passed'   => ! empty( $o['webp_enabled'] ) && Media::supports_webp(),
				'tab'      => 'media',
			),
			array(
				'audit'    => __( 'Defer Offscreen Images & Properly Size / Encode Images', 'digitaluna-technical-seo-assistant' ),
				'category' => 'Media / Lighthouse',
				'impact'   => 'High',
				'passed'   => ! empty( $o['lazy_load_enabled'] ) && (int) $o['image_compression_level'] > 0,
				'tab'      => 'media',
			),
			array(
				'audit'    => __( 'Lazy Load Third-Party Resources with Facades (YouTube)', 'digitaluna-technical-seo-assistant' ),
				'category' => 'TBT / Third-Party',
				'impact'   => 'High',
				'passed'   => ! empty( $o['youtube_facade'] ),
				'tab'      => 'media',
			),
			array(
				'audit'    => __( 'Eliminate Render-Blocking Resources (Defer JS & Inline Small CSS)', 'digitaluna-technical-seo-assistant' ),
				'category' => 'FCP / Lighthouse',
				'impact'   => 'High',
				'passed'   => ! empty( $o['defer_js'] ) && ( ! empty( $o['inline_small_css'] ) || ! empty( $o['preload_combined_css'] ) ),
				'tab'      => 'frontend',
			),
			array(
				'audit'    => __( 'Reduce JS Execution Time & Third-Party Impact (Delay Non-Critical JS)', 'digitaluna-technical-seo-assistant' ),
				'category' => 'TBT / INP',
				'impact'   => 'High',
				'passed'   => ! empty( $o['delay_js'] ),
				'tab'      => 'frontend',
			),
			array(
				'audit'    => __( 'Minify HTML & CSS', 'digitaluna-technical-seo-assistant' ),
				'category' => 'Payload / Lighthouse',
				'impact'   => 'Medium',
				'passed'   => ! empty( $o['minify_html'] ) && ! empty( $o['minify_css'] ),
				'tab'      => 'frontend',
			),
			array(
				'audit'    => __( 'Ensure Text Remains Visible During Webfont Load (display=swap)', 'digitaluna-technical-seo-assistant' ),
				'category' => 'Fonts / Lighthouse',
				'impact'   => 'Medium',
				'passed'   => ! empty( $o['optimize_web_fonts'] ),
				'tab'      => 'frontend',
			),
			array(
				'audit'    => __( 'Preconnect to Required Origins & DNS Prefetch', 'digitaluna-technical-seo-assistant' ),
				'category' => 'Network / Lighthouse',
				'impact'   => 'Medium',
				'passed'   => ! empty( $o['preconnect_urls'] ) || ! empty( $o['dns_prefetch_urls'] ),
				'tab'      => 'frontend',
			),
			array(
				'audit'    => __( 'Keep Request Counts Low (Disable Emojis, Embeds, Dashicons, Head Bloat)', 'digitaluna-technical-seo-assistant' ),
				'category' => 'Payload / Performance',
				'impact'   => 'Medium',
				'passed'   => ! empty( $o['disable_emojis'] ) && ( ! empty( $o['disable_embeds'] ) || ! empty( $o['disable_dashicons_frontend'] ) || ! empty( $o['clean_head_bloat'] ) ),
				'tab'      => 'frontend',
			),
			array(
				'audit'    => __( 'Enable Text Compression (GZIP + Vary: Accept-Encoding)', 'digitaluna-technical-seo-assistant' ),
				'category' => 'Server / Lighthouse',
				'impact'   => 'High',
				'passed'   => ! empty( $o['gzip_compression'] ),
				'tab'      => 'environment',
			),
			array(
				'audit'    => __( 'Serve Static Assets with Efficient Cache Policy (Expires, Immutable, ETag)', 'digitaluna-technical-seo-assistant' ),
				'category' => 'Server / Performance',
				'impact'   => 'High',
				'passed'   => ! empty( $o['browser_caching'] ),
				'tab'      => 'environment',
			),
			array(
				'audit'    => __( 'Enable HTTP Keep-Alive & Reduce Initial Server Response Time', 'digitaluna-technical-seo-assistant' ),
				'category' => 'TTFB / Server',
				'impact'   => 'Medium',
				'passed'   => ! empty( $o['keep_alive'] ) || ! empty( $o['db_schedule_enabled'] ),
				'tab'      => 'environment',
			),
			array(
				'audit'    => __( 'Use a Content Delivery Network (CDN) for Static Assets', 'digitaluna-technical-seo-assistant' ),
				'category' => 'Network / Performance',
				'impact'   => 'Medium',
				'passed'   => '' !== trim( (string) $o['cdn_url'] ),
				'tab'      => 'environment',
			),
		);
	}

	/**
	 * Compute Page Overview summary (Typical median, Best, Worst) across history.
	 *
	 * @param array<int, array<string, mixed>>|null $history Optional history list.
	 * @return array<string, mixed>
	 */
	public static function get_page_overview( $history = null ) {
		$items = is_array( $history ) ? $history : self::get_history();
		if ( empty( $items ) ) {
			return array();
		}

		$scores = array();
		foreach ( $items as $row ) {
			if ( isset( $row['score'] ) ) {
				$scores[] = (int) $row['score'];
			}
		}

		if ( empty( $scores ) ) {
			return array();
		}

		sort( $scores );
		$count  = count( $scores );
		$mid    = (int) floor( $count / 2 );
		$median = 0 === $count % 2 ? (int) round( ( $scores[ $mid - 1 ] + $scores[ $mid ] ) / 2 ) : $scores[ $mid ];

		return array(
			'runs'          => $count,
			'typical_score' => $median,
			'typical_grade' => self::score_to_grade( $median ),
			'best_score'    => max( $scores ),
			'best_grade'    => self::score_to_grade( max( $scores ) ),
			'worst_score'   => min( $scores ),
			'worst_grade'   => self::score_to_grade( min( $scores ) ),
		);
	}

	/**
	 * Render a clean, zero-dependency SVG Historical Performance & Structure Score chart.
	 *
	 * @param array<int, array<string, mixed>>|null $history Optional history list.
	 * @return string Safe inline SVG markup.
	 */
	public static function render_trend_svg( $history = null ) {
		$items = is_array( $history ) ? $history : self::get_history();
		if ( count( $items ) < 2 ) {
			return '';
		}

		// Chronological order (oldest -> newest), max 12 points.
		$points = array_reverse( array_slice( $items, 0, 12 ) );
		$n      = count( $points );
		$w      = 680;
		$h      = 190;
		$pad_l  = 38;
		$pad_r  = 18;
		$pad_t  = 16;
		$pad_b  = 30;
		$plot_w = $w - $pad_l - $pad_r;
		$plot_h = $h - $pad_t - $pad_b;

		$perf_coords   = array();
		$struct_coords = array();
		$dots_svg      = '';
		$x_labels_svg  = '';

		foreach ( $points as $i => $pt ) {
			$x       = $pad_l + ( $n > 1 ? ( $plot_w * $i / ( $n - 1 ) ) : ( $plot_w / 2 ) );
			$p_score = max( 0, min( 100, (int) ( $pt['score'] ?? 0 ) ) );
			$s_score = max( 0, min( 100, (int) ( $pt['structure_score'] ?? $p_score ) ) );
			$yp      = $pad_t + $plot_h - ( $plot_h * $p_score / 100 );
			$ys      = $pad_t + $plot_h - ( $plot_h * $s_score / 100 );

			$perf_coords[]   = round( $x, 1 ) . ',' . round( $yp, 1 );
			$struct_coords[] = round( $x, 1 ) . ',' . round( $ys, 1 );

			$date_lbl      = substr( (string) ( $pt['tested_at'] ?? '' ), 5, 5 );
			$dots_svg     .= '<circle cx="' . round( $x, 1 ) . '" cy="' . round( $yp, 1 ) . '" r="4" fill="#0052cc"><title>Performance: ' . $p_score . ' (' . esc_attr( $date_lbl ) . ')</title></circle>';
			$dots_svg     .= '<circle cx="' . round( $x, 1 ) . '" cy="' . round( $ys, 1 ) . '" r="3.5" fill="#0ea66c"><title>Structure: ' . $s_score . ' (' . esc_attr( $date_lbl ) . ')</title></circle>';
			$x_labels_svg .= '<text x="' . round( $x, 1 ) . '" y="' . ( $h - 8 ) . '" text-anchor="middle" font-size="10" fill="#64748b">' . esc_html( $date_lbl ) . '</text>';
		}

		$grid = '';
		foreach ( array( 0, 50, 75, 100 ) as $val ) {
			$yg    = $pad_t + $plot_h - ( $plot_h * $val / 100 );
			$grid .= '<line x1="' . $pad_l . '" y1="' . round( $yg, 1 ) . '" x2="' . ( $w - $pad_r ) . '" y2="' . round( $yg, 1 ) . '" stroke="#e2e8f0" stroke-dasharray="3 3"/>';
			$grid .= '<text x="' . ( $pad_l - 8 ) . '" y="' . round( $yg + 3, 1 ) . '" text-anchor="end" font-size="10" fill="#64748b">' . $val . '</text>';
		}

		return '<svg viewBox="0 0 ' . $w . ' ' . $h . '" class="dtseo-trend-svg" role="img" aria-label="Historical Performance and Structure Scores">'
			. $grid
			. '<polyline fill="none" stroke="#0ea66c" stroke-width="2" stroke-dasharray="4 3" points="' . implode( ' ', $struct_coords ) . '"/>'
			. '<polyline fill="none" stroke="#0052cc" stroke-width="2.5" points="' . implode( ' ', $perf_coords ) . '"/>'
			. $dots_svg
			. $x_labels_svg
			. '</svg>';
	}

	/**
	 * Trigger email alert & append to alert log when a test breaches configured thresholds.
	 *
	 * @param array<string, mixed> $result Parsed test result.
	 */
	public static function maybe_send_alert( $result ) {
		if ( ! Options::is_enabled( 'alert_enabled' ) || ! is_array( $result ) ) {
			return;
		}

		$score_min = (int) Options::get( 'alert_score_threshold', 80 );
		$lcp_max   = (int) Options::get( 'alert_lcp_threshold', 2500 );
		$score     = (int) ( $result['score'] ?? 100 );
		$lcp_ms    = (int) ( $result['lcp_ms'] ?? 0 );
		$reasons   = array();

		if ( $score < $score_min ) {
			$reasons[] = sprintf( 'Performance score dropped to %d (threshold: %d)', $score, $score_min );
		}
		if ( $lcp_ms > 0 && $lcp_ms > $lcp_max ) {
			$reasons[] = sprintf( 'LCP reached %d ms (threshold: %d ms)', $lcp_ms, $lcp_max );
		}

		if ( empty( $reasons ) ) {
			return;
		}

		$url          = (string) ( $result['url'] ?? home_url( '/' ) );
		$suppress_key = 'dtseo_alert_cool_' . substr( md5( $url ), 0, 12 );

		$alerts = self::get_alert_log();
		array_unshift(
			$alerts,
			array(
				'time'    => current_time( 'mysql' ),
				'url'     => $url,
				'grade'   => (string) ( $result['grade'] ?? self::score_to_grade( $score ) ),
				'score'   => $score,
				'reason'  => implode( '; ', $reasons ),
				'emailed' => false,
			)
		);

		// Automatic 6-hour suppression per URL to avoid inbox flooding.
		if ( false === get_transient( $suppress_key ) ) {
			$to = trim( (string) Options::get( 'alert_email', '' ) );
			if ( '' === $to ) {
				$to = (string) get_option( 'admin_email', '' );
			}
			if ( is_email( $to ) ) {
				$subject = sprintf( '[Digitaluna Technical SEO Assistant Alert] Performance Regression on %s', wp_parse_url( $url, PHP_URL_HOST ) ?: home_url() );
				$body    = "Digitaluna Technical SEO Assistant detected a performance regression:\n\n"
					. 'URL: ' . $url . "\n"
					. 'Grade: ' . (string) ( $result['grade'] ?? self::score_to_grade( $score ) ) . "\n"
					. 'Performance Score: ' . $score . "/100\n"
					. 'Trigger: ' . implode( '; ', $reasons ) . "\n"
					. 'Tested at: ' . (string) ( $result['tested_at'] ?? current_time( 'mysql' ) ) . "\n\n"
					. 'Review full report in WordPress Admin > SEO Assistant > PageSpeed & GTmetrix.';
				$sent                 = (bool) wp_mail( $to, $subject, $body );
				$alerts[0]['emailed'] = $sent;
				set_transient( $suppress_key, 1, 6 * HOUR_IN_SECONDS );
			}
		}

		update_option( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_ALERTS_KEY, array_slice( $alerts, 0, self::MAX_ALERTS ), false );
	}

	/**
	 * WP-Cron handler: automatically test configured monitored URLs.
	 */
	public static function run_scheduled_monitoring() {
		if ( ! Options::is_enabled( 'monitor_enabled' ) ) {
			return;
		}

		$urls = (array) Options::get( 'monitor_urls', array() );
		if ( empty( $urls ) ) {
			$urls = array( home_url( '/' ) );
		}

		$engine = '' !== trim( (string) Options::get( 'gtmetrix_api_key', '' ) ) ? 'gtmetrix' : 'psi';
		$urls   = array_slice( $urls, 0, 5 );

		foreach ( $urls as $url ) {
			self::run_test( (string) $url, 'mobile', $engine );
		}
	}

	/**
	 * WP-Cron handler: send Weekly Performance Digest email summarizing recent scores & Web Vitals.
	 */
	public static function send_weekly_digest() {
		if ( ! Options::is_enabled( 'weekly_digest_enabled' ) ) {
			return;
		}

		$history = self::get_history();
		if ( empty( $history ) ) {
			return;
		}

		$to = trim( (string) Options::get( 'alert_email', '' ) );
		if ( '' === $to ) {
			$to = (string) get_option( 'admin_email', '' );
		}
		if ( ! is_email( $to ) ) {
			return;
		}

		$overview = self::get_page_overview( $history );
		$lines    = array(
			'Digitaluna Technical SEO Assistant Weekly Performance Digest',
			'Site: ' . get_bloginfo( 'name' ) . ' (' . home_url( '/' ) . ')',
			sprintf(
				'Overview (%d test runs): Typical %s (%d/100) | Best %s (%d) | Worst %s (%d)',
				(int) ( $overview['runs'] ?? 0 ),
				(string) ( $overview['typical_grade'] ?? '-' ),
				(int) ( $overview['typical_score'] ?? 0 ),
				(string) ( $overview['best_grade'] ?? '-' ),
				(int) ( $overview['best_score'] ?? 0 ),
				(string) ( $overview['worst_grade'] ?? '-' ),
				(int) ( $overview['worst_score'] ?? 0 )
			),
			'',
			'Latest Results:',
		);

		foreach ( array_slice( $history, 0, 8 ) as $row ) {
			$lines[] = sprintf(
				'- %s | %s (%s) | Grade %s | Perf %d | Struct %d | LCP %s | CLS %s',
				(string) ( $row['tested_at'] ?? '' ),
				(string) ( $row['url'] ?? '' ),
				strtoupper( (string) ( $row['strategy'] ?? 'mobile' ) ),
				(string) ( $row['grade'] ?? self::score_to_grade( (int) ( $row['score'] ?? 0 ) ) ),
				(int) ( $row['score'] ?? 0 ),
				(int) ( $row['structure_score'] ?? (int) ( $row['score'] ?? 0 ) ),
				(string) ( $row['metrics']['lcp']['display'] ?? '-' ),
				(string) ( $row['metrics']['cls']['display'] ?? '-' )
			);
		}

		wp_mail(
			$to,
			sprintf( '[Digitaluna Technical SEO Assistant] Weekly Performance Digest - %s', get_bloginfo( 'name' ) ),
			implode( "\n", $lines )
		);
	}

	/**
	 * Build RFC-4180 CSV export of full performance test history.
	 *
	 * @param array<int, array<string, mixed>>|null $history Optional history rows.
	 * @return string
	 */
	public static function build_csv( $history = null ) {
		$items = is_array( $history ) ? $history : self::get_history();
		$rows  = array(
			array( 'Date', 'URL', 'Engine', 'Device', 'Location', 'Grade', 'Performance', 'Structure', 'LCP', 'FCP', 'CLS', 'TBT', 'Speed Index', 'TTFB', 'Total Size', 'Requests' ),
		);

		foreach ( $items as $row ) {
			$score  = (int) ( $row['score'] ?? 0 );
			$rows[] = array(
				(string) ( $row['tested_at'] ?? '' ),
				(string) ( $row['url'] ?? '' ),
				strtoupper( (string) ( $row['engine'] ?? 'psi' ) ),
				ucfirst( (string) ( $row['strategy'] ?? 'mobile' ) ),
				(string) ( $row['location'] ?? 'Lighthouse' ),
				(string) ( $row['grade'] ?? self::score_to_grade( $score ) ),
				(string) $score,
				(string) ( $row['structure_score'] ?? $score ),
				(string) ( $row['metrics']['lcp']['display'] ?? 'N/A' ),
				(string) ( $row['metrics']['fcp']['display'] ?? 'N/A' ),
				(string) ( $row['metrics']['cls']['display'] ?? 'N/A' ),
				(string) ( $row['metrics']['tbt']['display'] ?? 'N/A' ),
				(string) ( $row['metrics']['si']['display'] ?? 'N/A' ),
				(string) ( $row['metrics']['ttfb']['display'] ?? 'N/A' ),
				(string) ( $row['resources']['total_formatted'] ?? 'N/A' ),
				(string) ( $row['resources']['total_requests'] ?? 'N/A' ),
			);
		}

		$out = '';
		foreach ( $rows as $r ) {
			$escaped = array();
			foreach ( $r as $cell ) {
				$value = (string) $cell;
				// Neutralize spreadsheet CSV formula injection (=, +, -, @, tab, CR).
				if ( '' !== $value && preg_match( '/^[=+\-@\t\r]/', $value ) ) {
					$value = "'" . $value;
				}
				$escaped[] = '"' . str_replace( '"', '""', $value ) . '"';
			}
			$out .= implode( ',', $escaped ) . "\r\n";
		}

		return $out;
	}

	/**
	 * Retrieve saved performance test history (newest first).
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_history() {
		$history = get_option( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_HISTORY_KEY, array() );
		return is_array( $history ) ? $history : array();
	}

	/**
	 * Retrieve saved regression alert log (newest first).
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_alert_log() {
		$key  = defined( 'DIGITALUNA_TECHNICAL_SEO_ASSISTANT_ALERTS_KEY' ) ? DIGITALUNA_TECHNICAL_SEO_ASSISTANT_ALERTS_KEY : 'digitaluna_technical_seo_assistant_alert_log';
		$logs = get_option( $key, array() );
		return is_array( $logs ) ? $logs : array();
	}

	/**
	 * Prepend a test result and trim history to MAX_HISTORY.
	 *
	 * @param array<string, mixed> $entry Parsed result entry.
	 */
	private static function append_history( $entry ) {
		$history = self::get_history();
		array_unshift( $history, $entry );
		$history = array_slice( $history, 0, self::MAX_HISTORY );
		update_option( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_HISTORY_KEY, $history, false );
	}
}
