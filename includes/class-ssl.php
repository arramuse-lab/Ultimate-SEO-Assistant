<?php
/**
 * Mixed-content HTTPS URL fixer for frontend HTML output.
 *
 * @package Digitaluna_Technical_SEO_Assistant
 */

namespace Digitaluna_Technical_SEO_Assistant;

defined( 'ABSPATH' ) || exit;

/**
 * Upgrades insecure http:// asset references on the current site domain to https://.
 */
class Ssl {

	/**
	 * Replace insecure http:// asset URLs in HTML output when enabled.
	 *
	 * @param string $html Rendered HTML document.
	 * @return string
	 */
	public static function fix_insecure_content( string $html ): string {
		if ( ! Options::is_enabled( 'fix_insecure_content' ) ) {
			return $html;
		}

		$host = wp_parse_url( home_url( '/' ), PHP_URL_HOST );
		if ( ! is_string( $host ) || '' === $host ) {
			return $html;
		}

		$quoted_host = preg_quote( $host, '/' );

		// Upgrade same-origin http:// links inside common resource attributes and CSS url().
		$patterns = array(
			'/(<(?:img|script|link|iframe|source|video|audio|embed|object)\b[^>]*?\b(?:src|href|poster|data-src)\s*=\s*["\'])http:\/\/(' . $quoted_host . '[^"\']*["\'])/i',
			'/(url\(\s*["\']?)http:\/\/(' . $quoted_host . '[^)"\']*["\']?\s*\))/i',
		);

		$result = preg_replace( $patterns, '$1https://$2', $html );
		return is_string( $result ) ? $result : $html;
	}
}
