<?php
/**
 * Manages generated minified and combined static CSS files on disk.
 *
 * Strictly stores static CSS files inside the runtime WordPress uploads directory
 * under the plugin slug folder (never writes JavaScript or executable code, and
 * never falls back to hardcoded paths).
 *
 * @package Digitaluna_Technical_SEO_Assistant
 */

namespace Digitaluna_Technical_SEO_Assistant;

defined( 'ABSPATH' ) || exit;

/**
 * Disk storage manager for wp_upload_dir()['basedir'] . '/digitaluna-technical-seo-assistant/'.
 */
class Assets_Store {

	/**
	 * Maximum directory size in bytes before automatic cleanup (250 MB).
	 */
	const MAX_DIR_SIZE_BYTES = 262144000;

	/**
	 * Subdirectory name inside WordPress uploads directory matching the plugin slug.
	 */
	const SUBDIR = 'digitaluna-technical-seo-assistant';

	/**
	 * Get absolute directory path for generated CSS assets (with trailing slash),
	 * or empty string if wp_upload_dir() reports an error.
	 *
	 * @return string
	 */
	public static function dir() {
		$upload = wp_upload_dir();
		if ( ! is_array( $upload ) || ! empty( $upload['error'] ) || empty( $upload['basedir'] ) ) {
			return '';
		}

		return trailingslashit( (string) $upload['basedir'] ) . self::SUBDIR . '/';
	}

	/**
	 * Get public URL for generated CSS assets (with trailing slash),
	 * or empty string if wp_upload_dir() reports an error.
	 *
	 * @return string
	 */
	public static function url() {
		$upload = wp_upload_dir();
		if ( ! is_array( $upload ) || ! empty( $upload['error'] ) || empty( $upload['baseurl'] ) ) {
			return '';
		}

		$baseurl = (string) $upload['baseurl'];
		if ( is_ssl() && 0 === strpos( $baseurl, 'http://' ) ) {
			$baseurl = 'https://' . substr( $baseurl, 7 );
		}

		return trailingslashit( $baseurl ) . self::SUBDIR . '/';
	}

	/**
	 * Ensure the plugin uploads subdirectory exists and is writable.
	 * Fails safely without writing if wp_upload_dir() did not return a valid path.
	 *
	 * @return bool
	 */
	public static function ensure_dir() {
		$dir = self::dir();
		if ( '' === $dir ) {
			return false;
		}

		if ( ! is_dir( $dir ) ) {
			if ( ! wp_mkdir_p( $dir ) ) {
				return false;
			}
		}

		if ( ! is_dir( $dir ) || ! wp_is_writable( $dir ) ) {
			return false;
		}

		$index = $dir . 'index.php';
		if ( ! file_exists( $index ) ) {
			// Empty index.php prevents directory listing without writing executable PHP code.
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
			@file_put_contents( $index, '' );
		}

		return true;
	}

	/**
	 * Write an optimized static CSS file inside the plugin uploads subdirectory if not already present.
	 * Rejects any non-CSS filename to guarantee no executable code is ever written to disk.
	 *
	 * @param string $filename Clean basename ending in .css (e.g. min-abc123.css).
	 * @param string $content  Minified CSS content.
	 * @return string|false Public URL on success, false on failure.
	 */
	public static function put( $filename, $content ) {
		$safe_name = sanitize_file_name( (string) $filename );
		if ( '' === $safe_name || 'css' !== strtolower( pathinfo( $safe_name, PATHINFO_EXTENSION ) ) ) {
			return false;
		}

		if ( ! self::ensure_dir() ) {
			return false;
		}

		$dir = self::dir();
		$url = self::url();
		if ( '' === $dir || '' === $url ) {
			return false;
		}

		$real_dir = realpath( $dir );
		if ( false === $real_dir ) {
			return false;
		}

		$real_dir_bounded = rtrim( $real_dir, DIRECTORY_SEPARATOR ) . DIRECTORY_SEPARATOR;
		$path             = $real_dir_bounded . $safe_name;

		if ( dirname( $path ) !== rtrim( $real_dir, DIRECTORY_SEPARATOR ) ) {
			return false;
		}

		if ( ! file_exists( $path ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
			$written = @file_put_contents( $path, (string) $content, LOCK_EX );
			if ( false === $written ) {
				return false;
			}
		}

		return $url . $safe_name;
	}

	/**
	 * Check if a generated CSS file already exists and return its URL.
	 *
	 * @param string $filename Clean basename ending in .css.
	 * @return string|false
	 */
	public static function get_url_if_exists( $filename ) {
		$safe_name = sanitize_file_name( (string) $filename );
		if ( '' === $safe_name || 'css' !== strtolower( pathinfo( $safe_name, PATHINFO_EXTENSION ) ) ) {
			return false;
		}

		$dir = self::dir();
		$url = self::url();
		if ( '' === $dir || '' === $url ) {
			return false;
		}

		$path = $dir . $safe_name;
		if ( is_readable( $path ) && (int) @filesize( $path ) > 0 ) {
			return $url . $safe_name;
		}

		return false;
	}

	/**
	 * Compute directory stats (CSS file count and total bytes) using portable scandir().
	 *
	 * @return array{files:int,bytes:int,formatted:string}
	 */
	public static function stats() {
		$dir   = self::dir();
		$files = 0;
		$bytes = 0;

		if ( '' !== $dir && is_dir( $dir ) && is_readable( $dir ) ) {
			$items = @scandir( $dir );
			if ( is_array( $items ) ) {
				foreach ( $items as $item ) {
					if ( '.' === $item || '..' === $item ) {
						continue;
					}
					$ext = strtolower( pathinfo( $item, PATHINFO_EXTENSION ) );
					if ( 'css' !== $ext ) {
						continue;
					}
					$full = $dir . $item;
					if ( is_file( $full ) ) {
						$files++;
						$size = @filesize( $full );
						if ( false !== $size ) {
							$bytes += (int) $size;
						}
					}
				}
			}
		}

		$formatted = function_exists( 'size_format' ) ? size_format( $bytes, 2 ) : false;
		if ( ! is_string( $formatted ) || '' === $formatted ) {
			$formatted = '0 B';
		}

		return array(
			'files'     => $files,
			'bytes'     => $bytes,
			'formatted' => $formatted,
		);
	}

	/**
	 * Delete all generated CSS asset files.
	 *
	 * @param bool $remove_dir Whether to also remove the directory itself (uninstall).
	 * @return int Number of deleted files.
	 */
	public static function purge_all( $remove_dir = false ) {
		$dir     = self::dir();
		$deleted = 0;

		if ( '' === $dir || ! is_dir( $dir ) || ! is_readable( $dir ) ) {
			return 0;
		}

		$items = @scandir( $dir );
		if ( is_array( $items ) ) {
			foreach ( $items as $item ) {
				if ( '.' === $item || '..' === $item ) {
					continue;
				}

				if ( ! $remove_dir && 'index.php' === $item ) {
					continue;
				}

				$full = $dir . $item;
				if ( is_file( $full ) && self::delete_file_internal( $full ) ) {
					$deleted++;
				}
			}
		}

		if ( $remove_dir ) {
			@rmdir( $dir ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir
		}

		return $deleted;
	}

	/**
	 * Safely delete a single file using wp_delete_file() when available.
	 *
	 * @param string $path File path to delete.
	 * @return bool
	 */
	private static function delete_file_internal( $path ) {
		if ( function_exists( 'wp_delete_file' ) ) {
			wp_delete_file( $path );
			return ! file_exists( $path );
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink
		return (bool) @unlink( $path );
	}

	/**
	 * Daily garbage collector to prevent unbounded disk growth.
	 */
	public static function maybe_garbage_collect() {
		$stats = self::stats();
		if ( $stats['bytes'] > self::MAX_DIR_SIZE_BYTES ) {
			self::purge_all( false );
		}
	}
}
