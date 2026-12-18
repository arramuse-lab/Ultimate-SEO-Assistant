<?php
/**
 * Safe Apache / LiteSpeed .htaccess marker manager for Digitaluna Technical SEO Assistant.
 *
 * @package Digitaluna_Technical_SEO_Assistant
 */

namespace Digitaluna_Technical_SEO_Assistant;

defined( 'ABSPATH' ) || exit;

/**
 * Manages clean, removable .htaccess rule blocks for GZIP, Browser Caching, Keep-Alive, HTTPS, and WebP.
 */
class Htaccess {

	/**
	 * Marker names keyed by feature slug.
	 *
	 * @var array<string, string>
	 */
	private static $markers = array(
		'gzip'             => 'Digitaluna Technical SEO Assistant GZIP',
		'browser_caching'  => 'Digitaluna Technical SEO Assistant Browser Caching',
		'keep_alive'       => 'Digitaluna Technical SEO Assistant Keep-Alive',
		'https'            => 'Digitaluna Technical SEO Assistant HTTPS',
		'security_headers' => 'Digitaluna Technical SEO Assistant Security Headers',
		'webp'             => 'Digitaluna Technical SEO Assistant WebP',
	);

	/**
	 * Locate the WordPress root .htaccess file path safely using get_home_path().
	 *
	 * @return string Empty string if WordPress home path cannot be resolved.
	 */
	public static function path() {
		$home_path = '';

		try {
			if ( ! function_exists( 'get_home_path' ) && file_exists( ABSPATH . 'wp-admin/includes/file.php' ) ) {
				require_once ABSPATH . 'wp-admin/includes/file.php';
			}

			if ( function_exists( 'get_home_path' ) ) {
				$detected = get_home_path();
				if ( is_string( $detected ) && '' !== trim( $detected ) ) {
					$home_path = $detected;
				}
			}
		} catch ( \Throwable $e ) {
			$home_path = '';
		}

		if ( '' === $home_path ) {
			return '';
		}

		return trailingslashit( $home_path ) . '.htaccess';
	}

	/**
	 * Check whether .htaccess exists and is writable (or root dir is writable).
	 *
	 * @return bool
	 */
	public static function is_writable() {
		try {
			$path = self::path();
			if ( '' === $path ) {
				return false;
			}
			if ( @file_exists( $path ) ) {
				return (bool) wp_is_writable( $path );
			}

			$parent = dirname( $path );
			return ( '' !== $parent && @is_dir( $parent ) && (bool) wp_is_writable( $parent ) );
		} catch ( \Throwable $e ) {
			return false;
		}
	}

	/**
	 * Check whether the current server software is Apache or LiteSpeed.
	 *
	 * @return bool
	 */
	public static function is_apache_like() {
		$software = isset( $_SERVER['SERVER_SOFTWARE'] ) ? strtolower( sanitize_text_field( wp_unslash( $_SERVER['SERVER_SOFTWARE'] ) ) ) : '';
		return ( false !== strpos( $software, 'apache' ) || false !== strpos( $software, 'litespeed' ) );
	}

	/**
	 * Enable or disable a named .htaccess block.
	 *
	 * @param string $block  One of: gzip, browser_caching, keep_alive, https, webp.
	 * @param bool   $enable True to write rules, false to remove block.
	 * @return bool
	 */
	public static function toggle_block( $block, $enable ) {
		if ( ! is_string( $block ) || ! isset( self::$markers[ $block ] ) || ! self::is_writable() ) {
			return false;
		}

		try {
			if ( ! function_exists( 'insert_with_markers' ) && file_exists( ABSPATH . 'wp-admin/includes/misc.php' ) ) {
				require_once ABSPATH . 'wp-admin/includes/misc.php';
			}

			if ( ! function_exists( 'insert_with_markers' ) ) {
				return false;
			}

			$path  = self::path();
			$lines = $enable ? self::get_rules( $block ) : array();
			return '' !== $path && (bool) insert_with_markers( $path, self::$markers[ $block ], $lines );
		} catch ( \Throwable $e ) {
			return false;
		}
	}

	/**
	 * Remove every Digitaluna Technical SEO Assistant marker block from .htaccess (used during uninstall/reset).
	 */
	public static function remove_all_blocks() {
		foreach ( array_keys( self::$markers ) as $block ) {
			self::toggle_block( $block, false );
		}
	}

	/**
	 * Return clean Apache/LiteSpeed rules for a given block.
	 *
	 * @param string $block Block identifier.
	 * @return array<int, string>
	 */
	public static function get_rules( $block ) {
		switch ( $block ) {
			case 'gzip':
				return array(
					'<IfModule mod_deflate.c>',
					'  <IfModule mod_filter.c>',
					'    AddOutputFilterByType DEFLATE "application/atom+xml" "application/javascript" "application/json" "application/ld+json" "application/manifest+json" "application/rss+xml" "application/vnd.ms-fontobject" "application/x-javascript" "application/xml" "font/opentype" "font/ttf" "image/svg+xml" "image/x-icon" "text/css" "text/html" "text/javascript" "text/plain" "text/xml"',
					'  </IfModule>',
					'</IfModule>',
					'<IfModule mod_headers.c>',
					'  <FilesMatch "\.(js|css|xml|gz|html|svg|json)$">',
					'    Header append Vary Accept-Encoding',
					'  </FilesMatch>',
					'</IfModule>',
				);

			case 'browser_caching':
				return array(
					'<IfModule mod_expires.c>',
					'  ExpiresActive On',
					'  ExpiresByType text/css "access plus 1 year"',
					'  ExpiresByType text/javascript "access plus 1 year"',
					'  ExpiresByType application/javascript "access plus 1 year"',
					'  ExpiresByType application/x-javascript "access plus 1 year"',
					'  ExpiresByType image/avif "access plus 1 year"',
					'  ExpiresByType image/webp "access plus 1 year"',
					'  ExpiresByType image/jpeg "access plus 1 year"',
					'  ExpiresByType image/png "access plus 1 year"',
					'  ExpiresByType image/gif "access plus 1 year"',
					'  ExpiresByType image/svg+xml "access plus 1 year"',
					'  ExpiresByType image/x-icon "access plus 1 year"',
					'  ExpiresByType font/woff2 "access plus 1 year"',
					'  ExpiresByType font/woff "access plus 1 year"',
					'  ExpiresByType font/ttf "access plus 1 year"',
					'  ExpiresByType font/otf "access plus 1 year"',
					'  ExpiresByType video/mp4 "access plus 1 year"',
					'  ExpiresByType video/webm "access plus 1 year"',
					'  ExpiresByType text/html "access plus 0 seconds"',
					'  ExpiresByType application/json "access plus 0 seconds"',
					'  ExpiresByType application/xml "access plus 0 seconds"',
					'</IfModule>',
					'<IfModule mod_headers.c>',
					'  <FilesMatch "\.(css|js|ico|jpg|jpeg|png|gif|webp|avif|svg|woff2|woff|ttf|otf|mp4|webm)$">',
					'    Header set Cache-Control "public, max-age=31536000, immutable"',
					'  </FilesMatch>',
					'  Header unset ETag',
					'</IfModule>',
					'FileETag None',
				);

			case 'keep_alive':
				return array(
					'<IfModule mod_headers.c>',
					'  Header set Connection keep-alive',
					'</IfModule>',
				);

			case 'https':
				return array(
					'<IfModule mod_rewrite.c>',
					'  RewriteEngine On',
					'  RewriteCond %{HTTP:X-Forwarded-Proto} !https',
					'  RewriteCond %{HTTPS} off',
					'  RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]',
					'</IfModule>',
				);

			case 'security_headers':
				return array(
					'<IfModule mod_headers.c>',
					'  Header always set X-Content-Type-Options "nosniff"',
					'  Header always set X-Frame-Options "SAMEORIGIN"',
					'  Header always set Referrer-Policy "strict-origin-when-cross-origin"',
					'  Header always set Permissions-Policy "camera=(), microphone=(), geolocation=()"',
					'</IfModule>',
				);

			case 'webp':
				return array(
					'<IfModule mod_rewrite.c>',
					'  RewriteEngine On',
					'  RewriteCond %{HTTP_ACCEPT} image/webp',
					'  RewriteCond %{REQUEST_FILENAME} \.(jpe?g|png)$ [NC]',
					'  RewriteCond %{REQUEST_FILENAME}.webp -f',
					'  RewriteRule ^(.+)$ $1.webp [T=image/webp,E=REQUEST_image,L]',
					'</IfModule>',
					'<IfModule mod_headers.c>',
					'  <FilesMatch "\.(jpe?g|png)$">',
					'    Header append Vary Accept env=REQUEST_image',
					'  </FilesMatch>',
					'</IfModule>',
					'<IfModule mod_mime.c>',
					'  AddType image/webp .webp',
					'</IfModule>',
				);

			default:
				return array();
		}
	}
}
