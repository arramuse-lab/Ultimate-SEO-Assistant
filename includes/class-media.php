<?php
/**
 * Universal media optimization: Native Lazy Load + LCP protection, Max Image Resize,
 * PHP GD/Imagick Image Compression, YouTube Facades, and PHP GD/Imagick WebP Generation & Delivery.
 *
 * Zero external shell binary dependencies, compatible with all WordPress hosting environments.
 *
 * @package Digitaluna_Technical_SEO_Assistant
 */

namespace Digitaluna_Technical_SEO_Assistant;

defined( 'ABSPATH' ) || exit;

/**
 * Handles lazy loading, LCP hero protection, resizing, compression, YouTube facades, and WebP conversion.
 */
class Media {

	/**
	 * Counter of frontend images processed in the current request for LCP protection.
	 *
	 * @var int
	 */
	private $image_counter = 0;

	/**
	 * Register media optimization hooks.
	 */
	public function register_hooks() {
		// 1. Maximum image width threshold (core WP filter).
		$max_width = (int) Options::get( 'max_image_width', 2560 );
		if ( 2560 !== $max_width ) {
			add_filter(
				'big_image_size_threshold',
				static function () use ( $max_width ) {
					return 0 === $max_width ? false : $max_width;
				}
			);
		}

		// 2. Compression quality for new uploads via WordPress native GD / Imagick editors.
		$level = (int) Options::get( 'image_compression_level', 0 );
		if ( $level > 0 ) {
			add_filter( 'wp_editor_set_quality', array( $this, 'filter_editor_quality' ), 20, 2 );
			add_filter( 'jpeg_quality', array( $this, 'filter_jpeg_quality' ), 20 );
			add_filter( 'wp_generate_attachment_metadata', array( $this, 'on_upload_compress' ), 15, 2 );
		}

		// 3. WebP generation on new uploads + cleanup on attachment delete.
		if ( Options::is_enabled( 'webp_enabled' ) && self::supports_webp() ) {
			add_filter( 'wp_generate_attachment_metadata', array( $this, 'on_upload_generate_webp' ), 20, 2 );
			add_action( 'delete_attachment', array( $this, 'delete_webp_copies' ) );
		}

		// 4. Frontend media hooks.
		if ( ! is_admin() && ! Plugin::is_builder_request() ) {
			if ( Options::is_enabled( 'lazy_load_enabled' ) ) {
				$this->register_lazy_load_hooks();
			}

			if ( Options::is_enabled( 'youtube_facade' ) ) {
				add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_youtube_facade_assets' ), 20 );
			}
		}
	}

	/**
	 * Enqueue static CSS and deferred JS for lightweight YouTube facades via wp_enqueue APIs.
	 */
	public function enqueue_youtube_facade_assets() {
		wp_enqueue_style(
			'digitaluna-technical-seo-assistant-youtube-facade',
			DIGITALUNA_TECHNICAL_SEO_ASSISTANT_URL . 'assets/css/youtube-facade.css',
			array(),
			DIGITALUNA_TECHNICAL_SEO_ASSISTANT_VERSION
		);

		wp_enqueue_script(
			'digitaluna-technical-seo-assistant-youtube-facade',
			DIGITALUNA_TECHNICAL_SEO_ASSISTANT_URL . 'assets/js/youtube-facade.js',
			array(),
			DIGITALUNA_TECHNICAL_SEO_ASSISTANT_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}

	/**
	 * Map compression level preset (1..3) to numeric JPEG/WebP quality (85, 75, 60).
	 *
	 * @param int $level Preset level.
	 * @return int
	 */
	public static function level_to_quality( $level ) {
		switch ( (int) $level ) {
			case 1:
				return 85;
			case 2:
				return 75;
			case 3:
				return 60;
			default:
				return 82;
		}
	}

	/**
	 * Filter wp_editor_set_quality for GD and Imagick.
	 *
	 * @param mixed $quality   Default quality.
	 * @param mixed $mime_type Image MIME type.
	 * @return int
	 */
	public function filter_editor_quality( $quality, $mime_type = '' ) {
		if ( 'image/webp' === (string) $mime_type ) {
			return (int) Options::get( 'webp_quality', 80 );
		}

		$level = (int) Options::get( 'image_compression_level', 0 );
		return $level > 0 ? self::level_to_quality( $level ) : (int) $quality;
	}

	/**
	 * Filter legacy jpeg_quality hook.
	 *
	 * @param mixed $quality Default quality.
	 * @return int
	 */
	public function filter_jpeg_quality( $quality ) {
		$level = (int) Options::get( 'image_compression_level', 0 );
		return $level > 0 ? self::level_to_quality( $level ) : (int) $quality;
	}

	/**
	 * Re-save uploaded main image with chosen quality and record optimization meta.
	 *
	 * @param mixed $metadata      Attachment metadata.
	 * @param mixed $attachment_id Attachment ID.
	 * @return mixed
	 */
	public function on_upload_compress( $metadata, $attachment_id ) {
		if ( is_array( $metadata ) && (int) $attachment_id > 0 ) {
			$this->optimize_attachment( (int) $attachment_id, $metadata );
		}
		return $metadata;
	}

	/**
	 * Generate sidecar .webp copies on newly uploaded attachments.
	 *
	 * @param mixed $metadata      Attachment metadata.
	 * @param mixed $attachment_id Attachment ID.
	 * @return mixed
	 */
	public function on_upload_generate_webp( $metadata, $attachment_id ) {
		if ( is_array( $metadata ) && (int) $attachment_id > 0 ) {
			$this->generate_webp_for_attachment( (int) $attachment_id, $metadata );
		}
		return $metadata;
	}

	/**
	 * Check whether PHP GD or Imagick supports encoding WebP images on this server.
	 *
	 * @return bool
	 */
	public static function supports_webp() {
		try {
			if ( extension_loaded( 'imagick' ) && class_exists( '\Imagick' ) && method_exists( '\Imagick', 'queryFormats' ) ) {
				$formats = \Imagick::queryFormats( 'WEBP' );
				if ( is_array( $formats ) && ! empty( $formats ) ) {
					return true;
				}
			}
		} catch ( \Throwable $e ) {
			// Fall through to GD check.
		}

		if ( function_exists( 'imagewebp' ) && function_exists( 'gd_info' ) ) {
			$info = gd_info();
			if ( is_array( $info ) && ! empty( $info['WebP Support'] ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Return human-readable graphics driver name for server diagnostics.
	 *
	 * @return string
	 */
	public static function get_image_driver() {
		$drivers = array();
		if ( extension_loaded( 'imagick' ) && class_exists( '\Imagick' ) ) {
			$drivers[] = 'Imagick';
		}
		if ( extension_loaded( 'gd' ) && function_exists( 'gd_info' ) ) {
			$drivers[] = 'GD';
		}
		return empty( $drivers ) ? __( 'None', 'digitaluna-technical-seo-assistant' ) : implode( ' + ', $drivers );
	}

	/**
	 * Compress an attachment and all its intermediate sizes using WP native Image Editor.
	 *
	 * @param int                       $attachment_id Attachment post ID.
	 * @param array<string, mixed>|null $metadata      Optional metadata array.
	 * @return bool
	 */
	public function optimize_attachment( int $attachment_id, ?array $metadata = null ): bool {
		$level = (int) Options::get( 'image_compression_level', 0 );
		if ( $level <= 0 ) {
			return false;
		}

		$file = get_attached_file( $attachment_id );
		if ( ! is_string( $file ) || ! is_readable( $file ) ) {
			return false;
		}

		$mime = get_post_mime_type( $attachment_id );
		if ( ! in_array( $mime, array( 'image/jpeg', 'image/png', 'image/webp' ), true ) ) {
			return false;
		}

		$quality = self::level_to_quality( $level );
		$files   = array( $file );

		if ( null === $metadata ) {
			$meta     = wp_get_attachment_metadata( $attachment_id );
			$metadata = is_array( $meta ) ? $meta : array();
		}

		if ( ! empty( $metadata['sizes'] ) && is_array( $metadata['sizes'] ) ) {
			$dir = trailingslashit( dirname( $file ) );
			foreach ( $metadata['sizes'] as $size ) {
				if ( ! empty( $size['file'] ) ) {
					$files[] = $dir . $size['file'];
				}
			}
		}

		foreach ( array_unique( $files ) as $path ) {
			if ( ! is_readable( $path ) || ! wp_is_writable( $path ) ) {
				continue;
			}

			$before = (int) filesize( $path );
			$editor = wp_get_image_editor( $path );
			if ( is_wp_error( $editor ) ) {
				continue;
			}

			$editor->set_quality( $quality );

			// Write to a temporary sibling preserving file extension so WP_Image_Editor picks the right encoder.
			$ext_mime = $mime;
			$ext      = strtolower( pathinfo( $path, PATHINFO_EXTENSION ) );
			if ( 'png' === $ext ) {
				$ext_mime = 'image/png';
			} elseif ( 'webp' === $ext ) {
				$ext_mime = 'image/webp';
			} elseif ( in_array( $ext, array( 'jpg', 'jpeg' ), true ) ) {
				$ext_mime = 'image/jpeg';
			}

			$tmp   = preg_replace( '/(\.[^.]+)$/', '.dtseo-tmp$1', $path );
			$tmp   = ( is_string( $tmp ) && $tmp !== $path ) ? $tmp : ( $path . '.dtseo-tmp.jpg' );
			$saved = $editor->save( $tmp, $ext_mime );
			if ( ! is_wp_error( $saved ) && ! empty( $saved['path'] ) && file_exists( $saved['path'] ) ) {
				$after = (int) filesize( $saved['path'] );
				if ( $after > 0 && $after < $before ) {
					// phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename
					@rename( $saved['path'], $path );
				} else {
					wp_delete_file( $saved['path'] );
				}
			} elseif ( file_exists( $tmp ) ) {
				wp_delete_file( $tmp );
			}
		}

		// Mark processed even if original was already optimal so batch optimization advances.
		update_post_meta( $attachment_id, '_digitaluna_technical_seo_assistant_optimized', $level );
		return true;
	}

	/**
	 * Convert a single image file into a sidecar `.webp` file using Imagick or GD.
	 *
	 * @param string $filepath Absolute source image path.
	 * @param int    $quality  WebP quality (40..100).
	 * @return bool True if WebP exists or was created smaller than original.
	 */
	public static function create_webp_file( string $filepath, int $quality = 80 ): bool {
		if ( ! is_readable( $filepath ) ) {
			return false;
		}

		$ext = strtolower( pathinfo( $filepath, PATHINFO_EXTENSION ) );
		if ( ! in_array( $ext, array( 'jpg', 'jpeg', 'png' ), true ) ) {
			return false;
		}

		$dest   = $filepath . '.webp';
		$before = (int) filesize( $filepath );

		// Prefer Imagick when available with WebP encoder.
		try {
			if ( extension_loaded( 'imagick' ) && class_exists( '\Imagick' ) && method_exists( '\Imagick', 'queryFormats' ) && ! empty( \Imagick::queryFormats( 'WEBP' ) ) ) {
				$im = new \Imagick( $filepath );
				if ( method_exists( $im, 'autoOrient' ) ) {
					$im->autoOrient();
				}
				$im->setImageFormat( 'webp' );
				$im->setImageCompressionQuality( $quality );
				$im->stripImage();
				$im->writeImage( $dest );
				$im->clear();
				$im->destroy();
			}
		} catch ( \Throwable $e ) {
			// Fall through to GD if Imagick throws.
		}

		// Fallback to PHP GD.
		if ( ! file_exists( $dest ) && function_exists( 'imagewebp' ) ) {
			$img = null;
			if ( 'png' === $ext && function_exists( 'imagecreatefrompng' ) ) {
				$img = @imagecreatefrompng( $filepath );
				if ( $img ) {
					imagepalettetotruecolor( $img );
					imagealphablending( $img, true );
					imagesavealpha( $img, true );
				}
			} elseif ( function_exists( 'imagecreatefromjpeg' ) ) {
				$img = @imagecreatefromjpeg( $filepath );
			}

			if ( $img ) {
				@imagewebp( $img, $dest, $quality );
				imagedestroy( $img );
			}
		}

		if ( ! file_exists( $dest ) ) {
			return false;
		}

		// Discard WebP if larger than original.
		$after = (int) filesize( $dest );
		if ( 0 === $after || ( $before > 0 && $after >= $before ) ) {
			wp_delete_file( $dest );
			return false;
		}

		return true;
	}

	/**
	 * Generate WebP copies for an attachment and all its cropped sizes.
	 *
	 * @param int                       $attachment_id Attachment ID.
	 * @param array<string, mixed>|null $metadata      Optional metadata array.
	 * @return int Number of WebP files created.
	 */
	public function generate_webp_for_attachment( $attachment_id, $metadata = null ) {
		if ( ! self::supports_webp() ) {
			return 0;
		}

		$attachment_id = (int) $attachment_id;
		$file          = get_attached_file( $attachment_id );
		if ( ! is_string( $file ) || ! is_readable( $file ) ) {
			return 0;
		}

		$quality = (int) Options::get( 'webp_quality', 80 );
		$files   = array( $file );

		if ( ! is_array( $metadata ) ) {
			$meta     = wp_get_attachment_metadata( $attachment_id );
			$metadata = is_array( $meta ) ? $meta : array();
		}

		if ( ! empty( $metadata['sizes'] ) && is_array( $metadata['sizes'] ) ) {
			$dir = trailingslashit( dirname( $file ) );
			foreach ( $metadata['sizes'] as $size ) {
				if ( ! empty( $size['file'] ) ) {
					$files[] = $dir . $size['file'];
				}
			}
		}

		$created = 0;
		foreach ( array_unique( $files ) as $path ) {
			if ( self::create_webp_file( $path, $quality ) ) {
				$created++;
			}
		}

		update_post_meta( $attachment_id, '_digitaluna_technical_seo_assistant_webp_generated', 1 );
		return $created;
	}

	/**
	 * Delete sidecar `.webp` files when an attachment is deleted.
	 *
	 * @param mixed $attachment_id Attachment ID.
	 */
	public function delete_webp_copies( $attachment_id ) {
		$attachment_id = (int) $attachment_id;
		$file          = get_attached_file( $attachment_id );
		if ( ! is_string( $file ) || '' === $file ) {
			return;
		}

		$files = array( $file . '.webp' );
		$meta  = wp_get_attachment_metadata( $attachment_id );
		if ( is_array( $meta ) && ! empty( $meta['sizes'] ) ) {
			$dir = trailingslashit( dirname( $file ) );
			foreach ( $meta['sizes'] as $size ) {
				if ( ! empty( $size['file'] ) ) {
					$files[] = $dir . $size['file'] . '.webp';
				}
			}
		}

		foreach ( array_unique( $files ) as $webp ) {
			if ( file_exists( $webp ) ) {
				wp_delete_file( $webp );
			}
		}
	}

	/**
	 * Count Media Library JPEG/PNG attachments and how many are optimized / converted to WebP.
	 *
	 * @return array{total:int,compressed:int,webp:int}
	 */
	public static function get_library_stats(): array {
		global $wpdb;

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$total = (int) $wpdb->get_var(
			"SELECT COUNT(ID) FROM {$wpdb->posts} WHERE post_type = 'attachment' AND post_mime_type IN ('image/jpeg','image/png')"
		);

		$compressed = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(DISTINCT post_id) FROM {$wpdb->postmeta} WHERE meta_key = %s",
				'_digitaluna_technical_seo_assistant_optimized'
			)
		);

		$webp = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(DISTINCT post_id) FROM {$wpdb->postmeta} WHERE meta_key = %s",
				'_digitaluna_technical_seo_assistant_webp_generated'
			)
		);
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching

		return array(
			'total'      => $total,
			'compressed' => min( $compressed, $total ),
			'webp'       => min( $webp, $total ),
		);
	}

	/**
	 * Process a small batch of attachments for compression or WebP generation (called via admin-ajax).
	 *
	 * @param string $mode  'compress' or 'webp'.
	 * @param int    $limit Batch size per tick.
	 * @return array{processed:int,remaining:int,done:bool}
	 */
	public function process_batch( string $mode, int $limit = 5 ): array {
		$meta_key = 'webp' === $mode ? '_digitaluna_technical_seo_assistant_webp_generated' : '_digitaluna_technical_seo_assistant_optimized';

		$query = new \WP_Query(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'post_mime_type' => array( 'image/jpeg', 'image/png' ),
				'posts_per_page' => max( 1, min( 15, $limit ) ),
				'fields'         => 'ids',
				'no_found_rows'  => false,
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				'meta_query'     => array(
					array(
						'key'     => $meta_key,
						'compare' => 'NOT EXISTS',
					),
				),
			)
		);

		$processed = 0;
		foreach ( $query->posts as $id ) {
			$att_id = (int) $id;
			if ( 'webp' === $mode ) {
				$this->generate_webp_for_attachment( $att_id );
			} else {
				$this->optimize_attachment( $att_id );
			}
			$processed++;
		}

		$remaining = max( 0, (int) $query->found_posts - $processed );

		return array(
			'processed' => $processed,
			'remaining' => $remaining,
			'done'      => 0 === $remaining,
		);
	}

	/**
	 * Rewrite local <img> tags to <picture> with <source type="image/webp"> when sidecar .webp exists.
	 *
	 * Works universally on NGINX, Apache, and LiteSpeed without requiring server config edits.
	 *
	 * @param string $html Rendered HTML document.
	 * @return string
	 */
	public static function rewrite_images_to_picture( $html ) {
		if ( ! is_string( $html ) || false === stripos( $html, '<img' ) ) {
			return is_string( $html ) ? $html : '';
		}

		// Protect existing <picture>, <script>, <noscript>, and <template> blocks so we never double-wrap or corrupt fallback markup.
		$protected = array();
		$idx       = 0;
		$html      = preg_replace_callback(
			'/<(picture|script|noscript|template)\b[^>]*>[\s\S]*?<\/\1>/i',
			static function ( $m ) use ( &$protected, &$idx ) {
				$token               = '<!--DTSEO_PIC_' . ( $idx++ ) . '-->';
				$protected[ $token ] = $m[0];
				return $token;
			},
			$html
		) ?? $html;

		$html = preg_replace_callback(
			'/<img\b[^>]*\ssrc\s*=\s*["\']([^"\']+\.(?:jpe?g|png)(?:\?[^"\']*)?)["\'][^>]*>/i',
			static function ( $m ) {
				$img_tag = $m[0];
				$src_url = html_entity_decode( $m[1], ENT_QUOTES, 'UTF-8' );
				$local   = Frontend::url_to_local_path( $src_url );

				if ( false === $local || ! file_exists( $local . '.webp' ) ) {
					return $img_tag;
				}

				$webp_url = preg_replace( '/(\.(?:jpe?g|png))(\?.*)?$/i', '$1.webp$2', $src_url );
				if ( ! is_string( $webp_url ) ) {
					return $img_tag;
				}

				$source_srcset = esc_url( $webp_url );
				$sizes_attr    = '';

				if ( preg_match( '/\ssrcset\s*=\s*(["\'])([^"\']+)\1/i', $img_tag, $srcset_m ) ) {
					$raw_srcset    = html_entity_decode( $srcset_m[2], ENT_QUOTES, 'UTF-8' );
					$webp_entries  = array();
					$srcset_parts  = array_map( 'trim', explode( ',', $raw_srcset ) );

					foreach ( $srcset_parts as $part ) {
						if ( '' === $part ) {
							continue;
						}
						$tokens = preg_split( '/\s+/', $part, 2 );
						if ( ! is_array( $tokens ) || empty( $tokens[0] ) ) {
							continue;
						}
						$cand_url = $tokens[0];
						$desc     = isset( $tokens[1] ) ? ' ' . trim( $tokens[1] ) : '';
						if ( ! preg_match( '/\.(?:jpe?g|png)(?:\?.*)?$/i', $cand_url ) ) {
							continue;
						}
						$cand_local = Frontend::url_to_local_path( $cand_url );
						if ( false !== $cand_local && file_exists( $cand_local . '.webp' ) ) {
							$cand_webp = preg_replace( '/(\.(?:jpe?g|png))(\?.*)?$/i', '$1.webp$2', $cand_url );
							if ( is_string( $cand_webp ) ) {
								$webp_entries[] = esc_url( $cand_webp ) . esc_attr( $desc );
							}
						}
					}

					if ( ! empty( $webp_entries ) ) {
						$source_srcset = implode( ', ', $webp_entries );
						if ( preg_match( '/\ssizes\s*=\s*(["\'])([^"\']+)\1/i', $img_tag, $sizes_m ) ) {
							$sizes_val  = html_entity_decode( $sizes_m[2], ENT_QUOTES, 'UTF-8' );
							$sizes_attr = ' sizes="' . esc_attr( $sizes_val ) . '"';
						}
					}
				}

				$source = '<source type="image/webp" srcset="' . $source_srcset . '"' . $sizes_attr . '>';
				return '<picture>' . $source . $img_tag . '</picture>';
			},
			$html
		) ?? $html;

		if ( ! empty( $protected ) ) {
			$html = strtr( $html, $protected );
		}

		return $html;
	}

	/**
	 * Add missing explicit width and height attributes on local <img> tags to prevent CLS.
	 *
	 * @param mixed $html Rendered HTML document.
	 * @return string
	 */
	public static function add_missing_image_dimensions( $html ) {
		if ( ! is_string( $html ) || ! Options::is_enabled( 'add_image_dimensions' ) || false === stripos( $html, '<img' ) ) {
			return is_string( $html ) ? $html : '';
		}

		$protected = array();
		$idx       = 0;
		$html      = preg_replace_callback(
			'/<(script|noscript|template)\b[^>]*>[\s\S]*?<\/\1>/i',
			static function ( $m ) use ( &$protected, &$idx ) {
				$token               = '<!--DTSEO_DIM_' . ( $idx++ ) . '-->';
				$protected[ $token ] = $m[0];
				return $token;
			},
			$html
		) ?? $html;

		static $dim_cache = array();

		$html = preg_replace_callback(
			'/<img\b[^>]*>/i',
			static function ( $m ) use ( &$dim_cache ) {
				$tag = $m[0];
				if ( preg_match( '/\swidth\s*=/i', $tag ) && preg_match( '/\sheight\s*=/i', $tag ) ) {
					return $tag;
				}
				if ( ! preg_match( '/\ssrc\s*=\s*["\']([^"\']+)["\']/i', $tag, $src_m ) ) {
					return $tag;
				}

				$src_url = html_entity_decode( $src_m[1], ENT_QUOTES, 'UTF-8' );
				$local   = Frontend::url_to_local_path( $src_url );
				if ( false === $local || ! is_readable( $local ) ) {
					return $tag;
				}

				if ( ! isset( $dim_cache[ $local ] ) ) {
					$info                = @getimagesize( $local );
					$dim_cache[ $local ] = ( is_array( $info ) && ! empty( $info[0] ) && ! empty( $info[1] ) )
						? array( (int) $info[0], (int) $info[1] )
						: false;
				}

				if ( false === $dim_cache[ $local ] ) {
					return $tag;
				}

				$w   = $dim_cache[ $local ][0];
				$h   = $dim_cache[ $local ][1];
				$add = '';
				if ( ! preg_match( '/\swidth\s*=/i', $tag ) ) {
					$add .= ' width="' . $w . '"';
				}
				if ( ! preg_match( '/\sheight\s*=/i', $tag ) ) {
					$add .= ' height="' . $h . '"';
				}

				return preg_replace( '/<img\b/i', '<img' . $add, $tag, 1 ) ?? $tag;
			},
			$html
		) ?? $html;

		if ( ! empty( $protected ) ) {
			$html = strtr( $html, $protected );
		}

		return $html;
	}

	/**
	 * Deduplicate repeated loading/decoding attributes on <img> tags and resolve lazy+fetchpriority conflicts.
	 *
	 * @param mixed $html Rendered HTML document.
	 * @return string
	 */
	public static function normalize_img_attributes( $html ) {
		if ( ! is_string( $html ) || false === stripos( $html, '<img' ) ) {
			return is_string( $html ) ? $html : '';
		}

		$protected = array();
		$idx       = 0;
		$html      = preg_replace_callback(
			'/<(script|noscript|template)\b[^>]*>[\s\S]*?<\/\1>/i',
			static function ( $m ) use ( &$protected, &$idx ) {
				$token               = '<!--DTSEO_NORM_' . ( $idx++ ) . '-->';
				$protected[ $token ] = $m[0];
				return $token;
			},
			$html
		) ?? $html;

		$html = preg_replace_callback(
			'/<img\b[^>]*>/i',
			static function ( $m ) {
				$tag = $m[0];

				// If an image is marked fetchpriority="high", remove any conflicting loading="lazy".
				if ( preg_match( '/\sfetchpriority\s*=\s*["\']high["\']/i', $tag ) ) {
					$tag = preg_replace( '/\s+loading\s*=\s*["\']lazy["\']/i', '', $tag ) ?? $tag;
				}

				// Deduplicate repeated loading="..." or decoding="..." attributes (keep first occurrence).
				foreach ( array( 'loading', 'decoding' ) as $attr ) {
					$seen = false;
					$tag  = preg_replace_callback(
						'/\s+' . $attr . '\s*=\s*["\'][^"\']*["\']/i',
						static function ( $am ) use ( &$seen ) {
							if ( $seen ) {
								return '';
							}
							$seen = true;
							return $am[0];
						},
						$tag
					) ?? $tag;
				}

				return $tag;
			},
			$html
		) ?? $html;

		if ( ! empty( $protected ) ) {
			$html = strtr( $html, $protected );
		}

		return $html;
	}

	/**
	 * Determine whether an <img> tag is a small icon, avatar, tracking pixel, or small logo that should not consume LCP priority.
	 *
	 * @param string $tag              Raw <img> HTML tag.
	 * @param bool   $is_avatar_filter Whether currently executing inside WordPress get_avatar filter.
	 * @return bool
	 */
	private static function is_non_lcp_image( string $tag, bool $is_avatar_filter = false ): bool {
		if ( $is_avatar_filter ) {
			return true;
		}

		if ( preg_match( '/\ssrc\s*=\s*["\']([^"\']+)["\']/i', $tag, $sm ) ) {
			$src = strtolower( html_entity_decode( $sm[1], ENT_QUOTES, 'UTF-8' ) );
			if ( 0 === strpos( $src, 'data:' ) || false !== strpos( $src, '.svg' ) || false !== strpos( $src, 'gravatar.com/avatar' ) || false !== strpos( $src, 'facebook.com/tr' ) ) {
				return true;
			}
		}

		if ( preg_match( '/\sclass\s*=\s*["\']([^"\']+)["\']/i', $tag, $cm ) ) {
			$cls = ' ' . strtolower( $cm[1] ) . ' ';
			foreach (
				array(
					' avatar ',
					' custom-logo ',
					' site-logo ',
					' is-logo-image ',
					' header-image ',
					' emoji ',
					' wp-smiley ',
					' n2-arrow-normal-img ',
					' n2-arrow-hover-img ',
					' nextend-shadow-image ',
				) as $marker
			) {
				if ( false !== strpos( $cls, $marker ) ) {
					return true;
				}
			}
		}

		if ( preg_match( '/\sstyle\s*=\s*["\']([^"\']+)["\']/i', $tag, $stm ) ) {
			$style = strtolower( $stm[1] );
			if ( false !== strpos( $style, 'display:none' ) || false !== strpos( $style, 'display: none' ) ) {
				return true;
			}
			if ( preg_match( '/max-width\s*:\s*([0-9]+)\s*px/i', $style, $mwm ) && (int) $mwm[1] <= 300 ) {
				return true;
			}
		}

		if ( preg_match( '/\swidth\s*=\s*["\']([0-9]+)["\']/i', $tag, $wm ) && (int) $wm[1] > 0 && (int) $wm[1] < 200 ) {
			return true;
		}
		if ( preg_match( '/\sheight\s*=\s*["\']([0-9]+)["\']/i', $tag, $hm ) && (int) $hm[1] > 0 && (int) $hm[1] < 120 ) {
			return true;
		}

		return false;
	}

	/**
	 * Inject <link rel="preload" as="image" fetchpriority="high"> for the Largest Contentful Paint hero image.
	 *
	 * @param mixed $html Rendered HTML document.
	 * @return string
	 */
	public static function preload_lcp_image_in_html( $html ) {
		if ( ! is_string( $html ) || ! Options::is_enabled( 'preload_lcp_image' ) || false === stripos( $html, '</head>' ) ) {
			return is_string( $html ) ? $html : '';
		}

		if ( preg_match( '/<link\b[^>]*rel=["\']preload["\'][^>]*as=["\']image["\']/i', $html ) ) {
			return $html;
		}

		$scan_html = $html;
		if ( preg_match( '/<body\b[^>]*>([\s\S]*)$/i', $html, $body_m ) ) {
			$scan_html = $body_m[1];
		}

		// Strip <script>, <noscript>, and <template> so hidden tracking pixels are never picked as LCP.
		$scan_html = preg_replace( '/<(script|noscript|template)\b[^>]*>[\s\S]*?<\/\1>/i', '', $scan_html ) ?? $scan_html;

		// Never exclude eager hero/slider images tagged with lazy-opt-out classes (skip-lazy, no-lazy).
		$raw_excluded      = (array) Options::get( 'lazy_load_exclude_classes', array() );
		$lazy_optout_names = array( 'no-lazy', 'skip-lazy', 'jetpack-lazy-image', 'eager', 'nolazy' );
		$excluded          = array_values(
			array_filter(
				$raw_excluded,
				static function ( $cls ) use ( $lazy_optout_names ) {
					return is_string( $cls ) && '' !== trim( $cls ) && ! in_array( strtolower( trim( $cls ) ), $lazy_optout_names, true );
				}
			)
		);

		$high_priority_url = '';
		$featured_url      = '';
		$first_content_url = '';
		$fallback_high_url = '';
		$matched_tags      = array();

		if ( preg_match_all( '/<img\b[^>]*\ssrc\s*=\s*["\']([^"\']+)["\'][^>]*>/i', $scan_html, $imgs, PREG_SET_ORDER ) ) {
			foreach ( $imgs as $im ) {
				$tag = $im[0];
				$src = html_entity_decode( $im[1], ENT_QUOTES, 'UTF-8' );
				if ( '' === $src || 0 === stripos( $src, 'data:' ) || false !== stripos( $src, '.svg' ) || false !== stripos( $src, 'gravatar.com/avatar' ) ) {
					continue;
				}

				$is_high    = (bool) preg_match( '/\sfetchpriority\s*=\s*["\']high["\']/i', $tag );
				$is_non_lcp = self::is_non_lcp_image( $tag, false );

				if ( $is_high && ! $is_non_lcp && '' === $high_priority_url ) {
					$high_priority_url             = $src;
					$matched_tags['high_priority'] = $tag;
					break;
				}

				if ( ! $is_non_lcp && '' === $featured_url && preg_match( '/\sclass\s*=\s*["\'][^"\']*\b(?:wp-post-image|attachment-post-thumbnail)\b/i', $tag ) ) {
					$featured_url             = $src;
					$matched_tags['featured'] = $tag;
				}

				if ( ! $is_non_lcp && '' === $first_content_url ) {
					$skip = false;
					if ( ! empty( $excluded ) && preg_match( '/\sclass\s*=\s*["\']([^"\']+)["\']/i', $tag, $cm ) ) {
						$cls_list = preg_split( '/\s+/', trim( $cm[1] ) ) ?: array();
						foreach ( $excluded as $ex ) {
							if ( '' !== $ex && in_array( $ex, $cls_list, true ) ) {
								$skip = true;
								break;
							}
						}
					}
					if ( ! $skip ) {
						$first_content_url             = $src;
						$matched_tags['first_content'] = $tag;
					}
				}

				if ( $is_high && '' === $fallback_high_url && ! preg_match( '/\swidth\s*=\s*["\']1["\']/i', $tag ) ) {
					$fallback_high_url             = $src;
					$matched_tags['fallback_high'] = $tag;
				}
			}
		}

		$lcp_url = '';
		$lcp_tag = '';
		if ( '' !== $high_priority_url ) {
			$lcp_url = $high_priority_url;
			$lcp_tag = $matched_tags['high_priority'] ?? '';
		} elseif ( '' !== $featured_url ) {
			$lcp_url = $featured_url;
			$lcp_tag = $matched_tags['featured'] ?? '';
		} elseif ( '' !== $first_content_url ) {
			$lcp_url = $first_content_url;
			$lcp_tag = $matched_tags['first_content'] ?? '';
		} elseif ( '' !== $fallback_high_url ) {
			$lcp_url = $fallback_high_url;
			$lcp_tag = $matched_tags['fallback_high'] ?? '';
		}

		if ( '' === $lcp_url || 0 === stripos( $lcp_url, 'data:' ) ) {
			return $html;
		}

		// Ensure the selected LCP <img> itself is never left with loading="lazy" and receives fetchpriority="high".
		if ( '' !== $lcp_tag ) {
			$updated_lcp_tag = preg_replace( '/\s+loading\s*=\s*["\']lazy["\']/i', '', $lcp_tag ) ?? $lcp_tag;
			if ( ! preg_match( '/\sfetchpriority\s*=/i', $updated_lcp_tag ) ) {
				$updated_lcp_tag = preg_replace( '/<img\b/i', '<img fetchpriority="high"', $updated_lcp_tag, 1 ) ?? $updated_lcp_tag;
			}
			if ( $updated_lcp_tag !== $lcp_tag ) {
				$pos = strpos( $html, $lcp_tag );
				if ( false !== $pos ) {
					$html = substr_replace( $html, $updated_lcp_tag, $pos, strlen( $lcp_tag ) );
				}
			}
		}

		// Prefer sidecar .webp URL when WebP delivery is active and file exists locally.
		$type_attr = '';
		if ( Options::is_enabled( 'webp_enabled' ) ) {
			$local = Frontend::url_to_local_path( $lcp_url );
			if ( false !== $local && file_exists( $local . '.webp' ) ) {
				$webp_candidate = preg_replace( '/(\.(?:jpe?g|png))(\?.*)?$/i', '$1.webp$2', $lcp_url );
				if ( is_string( $webp_candidate ) ) {
					$lcp_url   = $webp_candidate;
					$type_attr = ' type="image/webp"';
				}
			}
		}

		$preload = '<link rel="preload" as="image" href="' . esc_url( $lcp_url ) . '"' . $type_attr . ' fetchpriority="high">' . "\n";
		return preg_replace( '/<\/head>/i', $preload . '</head>', $html, 1 ) ?? $html;
	}

	/**
	 * Replace heavy YouTube <iframe> embeds with lightweight click-to-load poster facades.
	 * Styling and click handler are enqueued natively via wp_enqueue_style / wp_enqueue_script.
	 *
	 * @param mixed $html Rendered HTML document.
	 * @return string
	 */
	public static function replace_youtube_with_facade( $html ) {
		if ( ! is_string( $html ) || ! Options::is_enabled( 'youtube_facade' ) || false === stripos( $html, '<iframe' ) ) {
			return is_string( $html ) ? $html : '';
		}

		return preg_replace_callback(
			'/<iframe\b[^>]*\ssrc\s*=\s*["\'](?:https?:)?\/\/(?:www\.)?(?:youtube\.com|youtube-nocookie\.com)\/embed\/([a-zA-Z0-9_-]{11})(?:\?[^"\']*)?["\'][^>]*>\s*<\/iframe>/i',
			static function ( $m ) {
				$tag      = $m[0];
				$video_id = $m[1];
				$title    = __( 'Play YouTube video', 'digitaluna-technical-seo-assistant' );
				if ( preg_match( '/\stitle\s*=\s*["\']([^"\']+)["\']/i', $tag, $tm ) ) {
					$title = html_entity_decode( $tm[1], ENT_QUOTES, 'UTF-8' );
				}

				$thumb = 'https://i.ytimg.com/vi/' . rawurlencode( $video_id ) . '/hqdefault.jpg';

				return '<div class="dtseo-yt-facade" data-yt-id="' . esc_attr( $video_id ) . '" role="button" tabindex="0" aria-label="' . esc_attr( $title ) . '">'
					. '<img src="' . esc_url( $thumb ) . '" alt="' . esc_attr( $title ) . '" loading="lazy" decoding="async" width="480" height="360">'
					. '<span class="dtseo-yt-play" aria-hidden="true"></span>'
					. '</div>';
			},
			$html
		) ?? $html;
	}

	/**
	 * Register native browser Lazy Loading & LCP First-Image protection hooks.
	 */
	private function register_lazy_load_hooks(): void {
		if (
			Options::is_enabled( 'lazy_load_images' ) ||
			Options::is_enabled( 'lazy_load_iframes' ) ||
			Options::is_enabled( 'lazy_load_videos' )
		) {
			add_filter( 'the_content', array( $this, 'filter_html_media' ), 999 );
		}
		if ( Options::is_enabled( 'lazy_load_thumbnails' ) ) {
			add_filter( 'post_thumbnail_html', array( $this, 'filter_html_media' ), 999 );
		}
		if ( Options::is_enabled( 'lazy_load_gravatars' ) ) {
			add_filter( 'get_avatar', array( $this, 'filter_html_media' ), 999 );
		}
		if ( Options::is_enabled( 'lazy_load_widgets' ) ) {
			add_filter( 'widget_text', array( $this, 'filter_html_media' ), 999 );
			add_filter( 'widget_block_content', array( $this, 'filter_html_media' ), 999 );
		}
		if ( Options::is_enabled( 'lazy_load_woocommerce' ) ) {
			add_filter( 'woocommerce_product_get_image', array( $this, 'filter_html_media' ), 999 );
			add_filter( 'woocommerce_single_product_image_thumbnail_html', array( $this, 'filter_html_media' ), 999 );
		}
	}

	/**
	 * Apply native loading="lazy", decoding="async", and LCP fetchpriority="high" to media HTML.
	 *
	 * @param mixed $html HTML fragment.
	 * @return mixed
	 */
	public function filter_html_media( $html ) {
		if ( ! is_string( $html ) || '' === $html || is_feed() ) {
			return $html;
		}

		$excluded_classes = (array) Options::get( 'lazy_load_exclude_classes', array() );
		$lcp_skip_count   = (int) Options::get( 'lazy_load_lcp_skip', 1 );
		$current_hook     = function_exists( 'current_filter' ) ? (string) current_filter() : '';
		$is_avatar_filter = 'get_avatar' === $current_hook;
		$process_images   = ( 'the_content' !== $current_hook ) || Options::is_enabled( 'lazy_load_images' );

		// Process <img> tags.
		if ( $process_images && false !== stripos( $html, '<img' ) ) {
			$html = preg_replace_callback(
				'/<img\b[^>]*>/i',
				function ( array $m ) use ( $excluded_classes, $lcp_skip_count, $is_avatar_filter ): string {
					$tag = $m[0];

					$is_excluded = $this->has_excluded_class( $tag, $excluded_classes );

					// Never let avatars, icons, tracking pixels, or small logos consume LCP hero priority.
					if ( ! self::is_non_lcp_image( $tag, $is_avatar_filter ) ) {
						$this->image_counter++;

						// Protect above-the-fold LCP image(s): force eager + high fetchpriority even if marked skip-lazy.
						if ( $this->image_counter <= $lcp_skip_count ) {
							$tag = preg_replace( '/\s+loading\s*=\s*["\'][^"\']*["\']/i', '', $tag ) ?? $tag;
							$tag = preg_replace( '/\s+decoding\s*=\s*["\'][^"\']*["\']/i', '', $tag ) ?? $tag;
							if ( ! preg_match( '/\sfetchpriority\s*=/i', $tag ) ) {
								$tag = preg_replace( '/<img\b/i', '<img fetchpriority="high" loading="eager" decoding="sync"', $tag, 1 ) ?? $tag;
							}
							return $tag;
						}
					}

					if ( $is_excluded ) {
						return $tag;
					}

					if ( ! preg_match( '/\sloading\s*=/i', $tag ) ) {
						$tag = preg_replace( '/<img\b/i', '<img loading="lazy"', $tag, 1 ) ?? $tag;
					}
					if ( ! preg_match( '/\sdecoding\s*=/i', $tag ) ) {
						$tag = preg_replace( '/<img\b/i', '<img decoding="async"', $tag, 1 ) ?? $tag;
					}

					return $tag;
				},
				$html
			) ?? $html;
		}

		// Process <iframe> tags.
		if ( Options::is_enabled( 'lazy_load_iframes' ) && false !== stripos( $html, '<iframe' ) ) {
			$html = preg_replace_callback(
				'/<iframe\b[^>]*>/i',
				function ( array $m ) use ( $excluded_classes ): string {
					$tag = $m[0];
					if ( $this->has_excluded_class( $tag, $excluded_classes ) || false !== stripos( $tag, 'loading=' ) ) {
						return $tag;
					}
					return preg_replace( '/<iframe\b/i', '<iframe loading="lazy"', $tag, 1 ) ?? $tag;
				},
				$html
			) ?? $html;
		}

		// Process <video> tags (set preload="none" to save initial bandwidth).
		if ( Options::is_enabled( 'lazy_load_videos' ) && false !== stripos( $html, '<video' ) ) {
			$html = preg_replace_callback(
				'/<video\b[^>]*>/i',
				function ( array $m ) use ( $excluded_classes ): string {
					$tag = $m[0];
					if ( $this->has_excluded_class( $tag, $excluded_classes ) || false !== stripos( $tag, 'autoplay' ) ) {
						return $tag;
					}
					if ( preg_match( '/\bpreload=["\'][^"\']*["\']/i', $tag ) ) {
						return preg_replace( '/\bpreload=["\'][^"\']*["\']/i', 'preload="none"', $tag, 1 ) ?? $tag;
					}
					return preg_replace( '/<video\b/i', '<video preload="none"', $tag, 1 ) ?? $tag;
				},
				$html
			) ?? $html;
		}

		return $html;
	}

	/**
	 * Check whether an HTML tag contains any excluded CSS class.
	 *
	 * @param string             $tag              HTML tag string.
	 * @param array<int, string> $excluded_classes Excluded class names.
	 * @return bool
	 */
	private function has_excluded_class( string $tag, array $excluded_classes ): bool {
		if ( empty( $excluded_classes ) || ! preg_match( '/\bclass=["\']([^"\']+)["\']/i', $tag, $m ) ) {
			return false;
		}

		$tag_classes = preg_split( '/\s+/', trim( $m[1] ) ) ?: array();
		foreach ( $excluded_classes as $cls ) {
			if ( '' !== $cls && in_array( $cls, $tag_classes, true ) ) {
				return true;
			}
		}

		return false;
	}
}
