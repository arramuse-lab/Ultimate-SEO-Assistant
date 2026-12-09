<?php
/**
 * Web Fonts optimizer (Google Fonts combiner + local font preload), Preconnect, and DNS Prefetch.
 *
 * Uses native WordPress style enqueuing (wp_enqueue_style / wp_dequeue_style) and
 * the core wp_resource_hints filter with zero raw stylesheet tags.
 *
 * @package Digitaluna_Technical_SEO_Assistant
 */

namespace Digitaluna_Technical_SEO_Assistant;

defined( 'ABSPATH' ) || exit;

/**
 * Optimizes enqueued Google Fonts, preloads local font files, and injects resource hints natively.
 */
class Fonts_Dns {

	/**
	 * Tracks whether enqueued Google Fonts were detected on the current request.
	 *
	 * @var bool
	 */
	private $google_fonts_detected = false;

	/**
	 * Accumulated Google Fonts CSS2 family queries across passes.
	 *
	 * @var array<int, string>
	 */
	private $combined_css2_families = array();

	/**
	 * Accumulated Google Fonts CSS1 family queries across passes.
	 *
	 * @var array<int, string>
	 */
	private $combined_css1_families = array();

	/**
	 * Register native WordPress font and resource hint hooks on public views.
	 */
	public function register_hooks() {
		if ( is_admin() || Plugin::is_builder_request() ) {
			return;
		}

		if ( Options::is_enabled( 'optimize_web_fonts' ) ) {
			add_action( 'wp_enqueue_scripts', array( $this, 'combine_enqueued_google_fonts' ), 9999 );
			add_action( 'wp_print_styles', array( $this, 'combine_enqueued_google_fonts' ), 5 );
		}

		if (
			Options::is_enabled( 'optimize_web_fonts' ) ||
			! empty( Options::get( 'preconnect_urls', array() ) ) ||
			! empty( Options::get( 'dns_prefetch_urls', array() ) )
		) {
			add_filter( 'wp_resource_hints', array( $this, 'filter_resource_hints' ), 10, 2 );
		}

		if ( ! empty( Options::get( 'fonts_preload_urls', array() ) ) ) {
			add_action( 'wp_head', array( $this, 'output_font_preloads' ), 2 );
		}
	}

	/**
	 * Combine multiple enqueued Google Fonts stylesheets into a single wp_enqueue_style() call
	 * with font-display=swap enforced.
	 */
	public function combine_enqueued_google_fonts() {
		global $wp_styles;

		if ( ! ( $wp_styles instanceof \WP_Styles ) || empty( $wp_styles->queue ) ) {
			return;
		}

		$css2_families   = array();
		$css1_families   = array();
		$matched_handles = array();
		$css2_handle     = 'digitaluna-technical-seo-assistant-google-fonts-css2';
		$css1_handle     = 'digitaluna-technical-seo-assistant-google-fonts-css';
		$own_handles     = array( $css2_handle, $css1_handle );

		foreach ( $wp_styles->queue as $handle ) {
			if ( in_array( $handle, $own_handles, true ) || ! isset( $wp_styles->registered[ $handle ] ) ) {
				continue;
			}

			$obj = $wp_styles->registered[ $handle ];
			if ( empty( $obj->src ) || ! is_string( $obj->src ) ) {
				continue;
			}

			$raw_url = html_entity_decode( $obj->src, ENT_QUOTES, 'UTF-8' );
			if ( ! preg_match( '/^(?:https?:)?\/\/fonts\.googleapis\.com\/css2?\?/i', $raw_url ) ) {
				continue;
			}

			$matched_handles[] = $handle;
			$query             = (string) wp_parse_url( $raw_url, PHP_URL_QUERY );

			if ( false !== stripos( $raw_url, '/css2?' ) ) {
				if ( preg_match_all( '/(?:^|&)family=([^&]+)/i', $query, $fam_matches ) ) {
					foreach ( $fam_matches[1] as $fam ) {
						$css2_families[] = $fam;
					}
				}
			} else {
				parse_str( $query, $params );
				if ( ! empty( $params['family'] ) && is_string( $params['family'] ) ) {
					foreach ( explode( '|', $params['family'] ) as $fam ) {
						$fam = trim( $fam );
						if ( '' !== $fam ) {
							$css1_families[] = $fam;
						}
					}
				}
			}
		}

		if ( empty( $matched_handles ) || ( empty( $css2_families ) && empty( $css1_families ) ) ) {
			return;
		}

		$this->google_fonts_detected = true;

		foreach ( $matched_handles as $handle ) {
			wp_dequeue_style( $handle );
		}

		if ( ! empty( $css2_families ) ) {
			$this->combined_css2_families = array_values( array_unique( array_merge( $this->combined_css2_families, $css2_families ) ) );
			$url                          = esc_url_raw( 'https://fonts.googleapis.com/css2?family=' . implode( '&family=', $this->combined_css2_families ) . '&display=swap' );
			if ( isset( $wp_styles->registered[ $css2_handle ] ) ) {
				$wp_styles->registered[ $css2_handle ]->src = $url;
				if ( ! in_array( $css2_handle, $wp_styles->queue, true ) ) {
					wp_enqueue_style( $css2_handle );
				}
			} else {
				// phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- Google Fonts API ignores arbitrary version queries.
				wp_enqueue_style( $css2_handle, $url, array(), null );
			}
		}

		if ( ! empty( $css1_families ) ) {
			$this->combined_css1_families = array_values( array_unique( array_merge( $this->combined_css1_families, $css1_families ) ) );
			$url                          = esc_url_raw( 'https://fonts.googleapis.com/css?family=' . rawurlencode( implode( '|', $this->combined_css1_families ) ) . '&display=swap' );
			if ( isset( $wp_styles->registered[ $css1_handle ] ) ) {
				$wp_styles->registered[ $css1_handle ]->src = $url;
				if ( ! in_array( $css1_handle, $wp_styles->queue, true ) ) {
					wp_enqueue_style( $css1_handle );
				}
			} else {
				// phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- Google Fonts API ignores arbitrary version queries.
				wp_enqueue_style( $css1_handle, $url, array(), null );
			}
		}
	}

	/**
	 * Append Preconnect and DNS Prefetch hints using WordPress Core's wp_resource_hints filter.
	 *
	 * @param mixed $urls          Existing hint URLs.
	 * @param mixed $relation_type Resource hint relation type.
	 * @return array<int, mixed>
	 */
	public function filter_resource_hints( $urls, $relation_type = '' ) {
		if ( ! is_array( $urls ) ) {
			$urls = array();
		}

		$relation = (string) $relation_type;

		if ( 'preconnect' === $relation ) {
			$origins = array();

			if ( $this->google_fonts_detected ) {
				$origins[] = array( 'href' => 'https://fonts.googleapis.com' );
				$origins[] = array(
					'href'        => 'https://fonts.gstatic.com',
					'crossorigin' => 'anonymous',
				);
			}

			$configured = Options::get( 'preconnect_urls', array() );
			if ( is_array( $configured ) ) {
				foreach ( $configured as $raw ) {
					$origin = self::normalize_origin( (string) $raw );
					if ( '' !== $origin ) {
						$origins[] = array(
							'href'        => $origin,
							'crossorigin' => 'anonymous',
						);
					}
				}
			}

			$seen = array();
			foreach ( $urls as $existing ) {
				$href = is_array( $existing ) ? (string) ( $existing['href'] ?? '' ) : (string) $existing;
				if ( '' !== $href ) {
					$seen[ rtrim( strtolower( $href ), '/' ) ] = true;
				}
			}

			foreach ( $origins as $entry ) {
				$key = rtrim( strtolower( $entry['href'] ), '/' );
				if ( ! isset( $seen[ $key ] ) ) {
					$seen[ $key ] = true;
					$urls[]       = $entry;
				}
			}
		} elseif ( 'dns-prefetch' === $relation ) {
			$configured = Options::get( 'dns_prefetch_urls', array() );
			if ( is_array( $configured ) ) {
				foreach ( $configured as $domain ) {
					$clean = preg_replace( '/^(?:https?:)?\/\//i', '', trim( (string) $domain ) ) ?? '';
					$clean = strtok( $clean, '/' ) ?: '';
					$clean = preg_replace( '/[^a-zA-Z0-9\.\-:]/', '', $clean ) ?? '';

					if ( '' !== $clean && false !== strpos( $clean, '.' ) ) {
						$urls[] = '//' . $clean;
					}
				}
			}
		}

		return $urls;
	}

	/**
	 * Output clean <link rel="preload" as="font"> hints in wp_head for configured local fonts.
	 */
	public function output_font_preloads() {
		$urls = Options::get( 'fonts_preload_urls', array() );
		if ( ! is_array( $urls ) || empty( $urls ) ) {
			return;
		}

		foreach ( $urls as $url ) {
			$safe = esc_url( (string) $url );
			if ( '' === $safe ) {
				continue;
			}

			$type = '';
			$path = strtolower( (string) wp_parse_url( $safe, PHP_URL_PATH ) );
			if ( '.woff2' === substr( $path, -6 ) ) {
				$type = ' type="font/woff2"';
			} elseif ( '.woff' === substr( $path, -5 ) ) {
				$type = ' type="font/woff"';
			}

			echo '<link rel="preload" as="font" href="' . esc_url( $safe ) . '"' . $type . ' crossorigin>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static MIME attribute string.
		}
	}

	/**
	 * Normalize a configured preconnect origin string to scheme://host[:port].
	 *
	 * @param string $raw Raw origin value.
	 * @return string
	 */
	private static function normalize_origin( string $raw ): string {
		$raw = trim( $raw );
		if ( '' === $raw ) {
			return '';
		}

		if ( ! preg_match( '/^https?:\/\//i', $raw ) ) {
			$raw = 'https://' . ltrim( $raw, '/' );
		}

		$parts = wp_parse_url( $raw );
		if ( ! is_array( $parts ) || empty( $parts['host'] ) ) {
			return '';
		}

		$scheme = ! empty( $parts['scheme'] ) && in_array( strtolower( $parts['scheme'] ), array( 'http', 'https' ), true )
			? strtolower( $parts['scheme'] )
			: 'https';

		$origin = $scheme . '://' . strtolower( $parts['host'] );
		if ( ! empty( $parts['port'] ) ) {
			$origin .= ':' . (int) $parts['port'];
		}

		return $origin;
	}
}
