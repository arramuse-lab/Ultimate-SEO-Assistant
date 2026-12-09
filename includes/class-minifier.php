<?php
/**
 * Pure-PHP HTML and CSS minifier with zero external vendor dependencies.
 *
 * @package Digitaluna_Technical_SEO_Assistant
 */

namespace Digitaluna_Technical_SEO_Assistant;

defined( 'ABSPATH' ) || exit;

/**
 * Minifies HTML and CSS (preserving calc() spacing and rebasing relative url() references) safely.
 */
class Minifier {

	/**
	 * Minify an HTML document while preserving preformatted blocks, scripts, styles, and IE conditionals.
	 *
	 * @param string $html Raw HTML document.
	 * @return string
	 */
	public static function minify_html( string $html ): string {
		if ( '' === trim( $html ) ) {
			return $html;
		}

		$placeholders = array();
		$index        = 0;

		// Protect <pre>, <code>, <textarea>, <script>, <style>, and conditional comments.
		$protected_pattern = '/(<(pre|code|textarea|script|style)\b[^>]*>[\s\S]*?<\/\2>|<!--\[if[\s\S]*?<!\[endif\]-->)/i';

		$html = preg_replace_callback(
			$protected_pattern,
			static function ( array $matches ) use ( &$placeholders, &$index ): string {
				$token                  = '<!--DTSEO_HOLD_' . ( $index++ ) . '-->';
				$placeholders[ $token ] = $matches[0];
				return $token;
			},
			$html
		) ?? $html;

		// Remove standard HTML comments (keeping our temporary tokens).
		$html = preg_replace( '/<!--(?!DTSEO_HOLD_\d+-->)[\s\S]*?-->/', '', $html ) ?? $html;

		// Collapse redundant whitespace safely without gluing inline text nodes.
		$html = preg_replace( '/[ \t]+/', ' ', $html ) ?? $html;
		$html = preg_replace( '/\s*\r?\n\s*/', "\n", $html ) ?? $html;
		$html = preg_replace( '/>\n+</', '><', $html ) ?? $html;

		// Restore protected blocks verbatim.
		if ( ! empty( $placeholders ) ) {
			$html = strtr( $html, $placeholders );
		}

		return trim( $html );
	}

	/**
	 * Minify CSS safely (preserves quoted strings, data URIs, descendant pseudo-classes, and calc() operators).
	 *
	 * @param string $css      Raw CSS content.
	 * @param string $base_url Optional source stylesheet URL for rebasing relative url().
	 * @return string
	 */
	public static function minify_css( string $css, string $base_url = '' ): string {
		if ( '' === trim( $css ) ) {
			return '';
		}

		if ( '' !== $base_url ) {
			$css = self::rewrite_css_urls( $css, $base_url );
		}

		// Strip /* ... */ comments and protect quoted strings + url(...) in a single lexical pass
		// so apostrophes/quotes inside comments never swallow CSS rules and /* inside strings stays intact.
		$tokens = array();
		$idx    = 0;

		$css = preg_replace_callback(
			'/\/\*[\s\S]*?\*\/|"(?:\\\\.|[^"\\\\])*"|\'(?:\\\\.|[^\'\\\\])*\'|url\(\s*(?:"(?:\\\\.|[^"\\\\])*"|\'(?:\\\\.|[^\'\\\\])*\'|[^)]+)\s*\)/i',
			static function ( array $m ) use ( &$tokens, &$idx ): string {
				if ( 0 === strpos( $m[0], '/*' ) ) {
					return '';
				}
				$key            = '__DTSEO_CSS_' . ( $idx++ ) . '__';
				$tokens[ $key ] = $m[0];
				return $key;
			},
			$css
		) ?? $css;

		// Protect calc(...) / clamp(...) / min(...) / max(...) expressions so +/- spacing stays valid.
		$calc_tokens = array();
		$css         = preg_replace_callback(
			'/\b(?:calc|clamp|min|max)\((?:[^()]+|\((?:[^()]+|\([^()]*\))*\))*\)/i',
			static function ( array $m ) use ( &$calc_tokens, &$idx ): string {
				$normalized          = preg_replace( '/\s+/', ' ', $m[0] ) ?? $m[0];
				$key                 = '__DTSEO_CALC_' . ( $idx++ ) . '__';
				$calc_tokens[ $key ] = $normalized;
				return $key;
			},
			$css
		) ?? $css;

		// Collapse whitespace and trim around CSS punctuation while preserving space before ':'
		// so descendant pseudo-class selectors (e.g. ".card :hover", ".nav :not(.active)") remain valid.
		$css = preg_replace( '/\s+/', ' ', $css ) ?? $css;
		$css = preg_replace( '/(?<!:)\s*([\{\};,>~])\s*/', '$1', $css ) ?? $css;
		$css = preg_replace( '/:\s+(?=[^;\}])/', ':', $css ) ?? $css;
		$css = str_replace( ';}', '}', $css );

		if ( ! empty( $calc_tokens ) ) {
			$css = strtr( $css, $calc_tokens );
		}

		if ( ! empty( $tokens ) ) {
			$css = strtr( $css, $tokens );
		}

		return trim( $css );
	}

	/**
	 * Rewrite relative url(...) references in CSS to absolute paths so combined/moved files stay valid.
	 *
	 * @param string $css      Raw CSS string.
	 * @param string $base_url Original stylesheet URL.
	 * @return string
	 */
	public static function rewrite_css_urls( string $css, string $base_url ): string {
		$parsed = wp_parse_url( $base_url );
		if ( ! is_array( $parsed ) || empty( $parsed['path'] ) ) {
			return $css;
		}

		$scheme   = isset( $parsed['scheme'] ) ? $parsed['scheme'] . '://' : '//';
		$host     = $parsed['host'] ?? '';
		$port     = isset( $parsed['port'] ) ? ':' . $parsed['port'] : '';
		$origin   = '' !== $host ? $scheme . $host . $port : '';
		$base_dir = trailingslashit( dirname( $parsed['path'] ) );

		return preg_replace_callback(
			'/url\(\s*(["\']?)([^)"\']+)\1\s*\)/i',
			static function ( array $m ) use ( $origin, $base_dir ): string {
				$quote = $m[1];
				$ref   = trim( $m[2] );

				if (
					'' === $ref ||
					0 === strpos( $ref, 'data:' ) ||
					0 === strpos( $ref, 'http://' ) ||
					0 === strpos( $ref, 'https://' ) ||
					0 === strpos( $ref, '//' ) ||
					0 === strpos( $ref, '#' )
				) {
					return $m[0];
				}

				if ( 0 === strpos( $ref, '/' ) ) {
					$resolved = $origin . $ref;
				} else {
					$resolved = $origin . self::normalize_path( $base_dir . $ref );
				}

				return 'url(' . $quote . $resolved . $quote . ')';
			},
			$css
		) ?? $css;
	}

	/**
	 * Normalize ../ and ./ segments in a URL path.
	 *
	 * @param string $path Path with optional query/fragment.
	 * @return string
	 */
	private static function normalize_path( string $path ): string {
		$suffix = '';
		$pos    = strcspn( $path, '?#' );
		if ( $pos < strlen( $path ) ) {
			$suffix = substr( $path, $pos );
			$path   = substr( $path, 0, $pos );
		}

		$parts = explode( '/', $path );
		$stack = array();

		foreach ( $parts as $part ) {
			if ( '' === $part || '.' === $part ) {
				continue;
			}
			if ( '..' === $part ) {
				array_pop( $stack );
			} else {
				$stack[] = $part;
			}
		}

		return '/' . implode( '/', $stack ) . $suffix;
	}
}
