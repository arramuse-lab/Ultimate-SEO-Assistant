<?php
/**
 * Media Optimization tab template.
 *
 * @package Ultimate_SEO_Assistant
 *
 * @var array<string, mixed> $useoa_opts
 */

defined( 'ABSPATH' ) || exit;

return static function ( $useoa_opts ) {
$useoa_webp_supported = \Ultimate_SEO_Assistant\Media::supports_webp();
$useoa_image_driver   = \Ultimate_SEO_Assistant\Media::get_image_driver();
$useoa_media_stats    = \Ultimate_SEO_Assistant\Media::get_library_stats();
?>

<form method="post" action="options.php" class="useoa-form">
	<?php settings_fields( 'ultimate_seo_assistant_settings_group' ); ?>
	<input type="hidden" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[_active_tab]" value="media">

	<div class="useoa-section-header">
		<h2><?php esc_html_e( 'Media Optimization', 'ultimate-seo-assistant' ); ?></h2>
		<p class="useoa-muted">
			<?php
			printf(
				/* translators: %s: detected PHP image engine */
				esc_html__( 'Native browser lazy loading with LCP protection, upload resize limits, and universal PHP (%s) compression & WebP conversion, with no external CLI binaries required.', 'ultimate-seo-assistant' ),
				esc_html( $useoa_image_driver )
			);
			?>
		</p>
	</div>

	<article class="useoa-card">
		<div class="useoa-card-head">
			<h3><?php esc_html_e( 'Native Lazy Load & LCP Hero Protection', 'ultimate-seo-assistant' ); ?></h3>
		</div>

		<div class="useoa-toggle-row">
			<div class="useoa-toggle-info">
				<label for="useoa_lazy_load_enabled"><?php esc_html_e( 'Enable Native Lazy Loading', 'ultimate-seo-assistant' ); ?></label>
				<p><?php esc_html_e( 'Uses lightweight browser-native loading="lazy" and decoding="async" (zero external JS bundle overhead).', 'ultimate-seo-assistant' ); ?></p>
			</div>
			<label class="useoa-switch">
				<input type="checkbox" id="useoa_lazy_load_enabled" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[lazy_load_enabled]" value="1" <?php checked( ! empty( $useoa_opts['lazy_load_enabled'] ) ); ?>>
				<span class="useoa-switch-track"></span>
			</label>
		</div>

		<div class="useoa-checklist useoa-mt-12">
			<label class="useoa-check-item">
				<input type="checkbox" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[lazy_load_images]" value="1" <?php checked( ! empty( $useoa_opts['lazy_load_images'] ) ); ?>>
				<span><?php esc_html_e( 'Post & Page Content Images', 'ultimate-seo-assistant' ); ?></span>
			</label>
			<label class="useoa-check-item">
				<input type="checkbox" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[lazy_load_thumbnails]" value="1" <?php checked( ! empty( $useoa_opts['lazy_load_thumbnails'] ) ); ?>>
				<span><?php esc_html_e( 'Featured Thumbnails', 'ultimate-seo-assistant' ); ?></span>
			</label>
			<label class="useoa-check-item">
				<input type="checkbox" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[lazy_load_gravatars]" value="1" <?php checked( ! empty( $useoa_opts['lazy_load_gravatars'] ) ); ?>>
				<span><?php esc_html_e( 'Gravatars & Avatars', 'ultimate-seo-assistant' ); ?></span>
			</label>
			<label class="useoa-check-item">
				<input type="checkbox" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[lazy_load_widgets]" value="1" <?php checked( ! empty( $useoa_opts['lazy_load_widgets'] ) ); ?>>
				<span><?php esc_html_e( 'Sidebar & Block Widgets', 'ultimate-seo-assistant' ); ?></span>
			</label>
			<label class="useoa-check-item">
				<input type="checkbox" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[lazy_load_woocommerce]" value="1" <?php checked( ! empty( $useoa_opts['lazy_load_woocommerce'] ) ); ?>>
				<span><?php esc_html_e( 'WooCommerce Product Images', 'ultimate-seo-assistant' ); ?></span>
			</label>
			<label class="useoa-check-item">
				<input type="checkbox" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[lazy_load_iframes]" value="1" <?php checked( ! empty( $useoa_opts['lazy_load_iframes'] ) ); ?>>
				<span><?php esc_html_e( 'Embedded Iframes (YouTube, Maps)', 'ultimate-seo-assistant' ); ?></span>
			</label>
			<label class="useoa-check-item">
				<input type="checkbox" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[lazy_load_videos]" value="1" <?php checked( ! empty( $useoa_opts['lazy_load_videos'] ) ); ?>>
				<span><?php esc_html_e( 'HTML5 Videos (preload="none")', 'ultimate-seo-assistant' ); ?></span>
			</label>
		</div>

		<div class="useoa-grid-2 useoa-mt-16">
			<div class="useoa-field">
				<label for="useoa_lazy_load_lcp_skip"><?php esc_html_e( 'Protect Above-the-Fold LCP Images (fetchpriority="high")', 'ultimate-seo-assistant' ); ?></label>
				<select id="useoa_lazy_load_lcp_skip" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[lazy_load_lcp_skip]" class="useoa-select">
					<option value="0" <?php selected( (int) $useoa_opts['lazy_load_lcp_skip'], 0 ); ?>><?php esc_html_e( '0 - Lazy-load all images', 'ultimate-seo-assistant' ); ?></option>
					<option value="1" <?php selected( (int) $useoa_opts['lazy_load_lcp_skip'], 1 ); ?>><?php esc_html_e( '1 - Skip first image (Recommended for LCP)', 'ultimate-seo-assistant' ); ?></option>
					<option value="2" <?php selected( (int) $useoa_opts['lazy_load_lcp_skip'], 2 ); ?>><?php esc_html_e( '2 - Skip first 2 images', 'ultimate-seo-assistant' ); ?></option>
					<option value="3" <?php selected( (int) $useoa_opts['lazy_load_lcp_skip'], 3 ); ?>><?php esc_html_e( '3 - Skip first 3 images', 'ultimate-seo-assistant' ); ?></option>
				</select>
			</div>

			<div class="useoa-field">
				<label for="useoa_lazy_load_exclude_classes"><?php esc_html_e( 'Exclude CSS Classes (one per line)', 'ultimate-seo-assistant' ); ?></label>
				<textarea id="useoa_lazy_load_exclude_classes" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[lazy_load_exclude_classes]" rows="2" class="useoa-textarea"><?php echo esc_textarea( implode( "\n", (array) $useoa_opts['lazy_load_exclude_classes'] ) ); ?></textarea>
			</div>
		</div>
	</article>

	<article class="useoa-card">
		<div class="useoa-card-head">
			<h3><?php esc_html_e( 'Core Web Vitals Media Boost (LCP, CLS & Third-Party Facades)', 'ultimate-seo-assistant' ); ?></h3>
		</div>

		<div class="useoa-toggle-row">
			<div class="useoa-toggle-info">
				<label for="useoa_preload_lcp_image"><?php esc_html_e( 'Preload Largest Contentful Paint (LCP) Image', 'ultimate-seo-assistant' ); ?></label>
				<p><?php esc_html_e( 'Injects <link rel="preload" as="image" fetchpriority="high"> in <head> for the primary hero image (automatically uses .webp when available).', 'ultimate-seo-assistant' ); ?></p>
			</div>
			<label class="useoa-switch">
				<input type="checkbox" id="useoa_preload_lcp_image" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[preload_lcp_image]" value="1" <?php checked( ! empty( $useoa_opts['preload_lcp_image'] ) ); ?>>
				<span class="useoa-switch-track"></span>
			</label>
		</div>

		<div class="useoa-toggle-row">
			<div class="useoa-toggle-info">
				<label for="useoa_add_image_dimensions"><?php esc_html_e( 'Add Missing Explicit Width & Height on Images (Prevent CLS)', 'ultimate-seo-assistant' ); ?></label>
				<p><?php esc_html_e( 'Resolves and injects missing width and height attributes on local <img> tags to eliminate Cumulative Layout Shift (0.000 CLS).', 'ultimate-seo-assistant' ); ?></p>
			</div>
			<label class="useoa-switch">
				<input type="checkbox" id="useoa_add_image_dimensions" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[add_image_dimensions]" value="1" <?php checked( ! empty( $useoa_opts['add_image_dimensions'] ) ); ?>>
				<span class="useoa-switch-track"></span>
			</label>
		</div>

		<div class="useoa-toggle-row">
			<div class="useoa-toggle-info">
				<label for="useoa_youtube_facade"><?php esc_html_e( 'Lazy Load YouTube Embeds with Lightweight Facades', 'ultimate-seo-assistant' ); ?></label>
				<p><?php esc_html_e( 'Replaces heavy YouTube <iframe> players with a fast clickable preview thumbnail, saving up to 1 MB and 500 ms TBT until clicked.', 'ultimate-seo-assistant' ); ?></p>
			</div>
			<label class="useoa-switch">
				<input type="checkbox" id="useoa_youtube_facade" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[youtube_facade]" value="1" <?php checked( ! empty( $useoa_opts['youtube_facade'] ) ); ?>>
				<span class="useoa-switch-track"></span>
			</label>
		</div>
	</article>

	<article class="useoa-card">
		<div class="useoa-card-head">
			<h3><?php esc_html_e( 'Image Resize & Universal PHP Compression', 'ultimate-seo-assistant' ); ?></h3>
			<span class="useoa-badge useoa-badge--neutral" id="useoa-compress-counter">
				<?php echo esc_html( $useoa_media_stats['compressed'] . ' / ' . $useoa_media_stats['total'] . ' ' . __( 'optimized', 'ultimate-seo-assistant' ) ); ?>
			</span>
		</div>

		<div class="useoa-grid-2">
			<div class="useoa-field">
				<label for="useoa_max_image_width"><?php esc_html_e( 'Maximum Uploaded Image Width', 'ultimate-seo-assistant' ); ?></label>
				<select id="useoa_max_image_width" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[max_image_width]" class="useoa-select">
					<option value="2560" <?php selected( (int) $useoa_opts['max_image_width'], 2560 ); ?>><?php esc_html_e( '2560px (WordPress Default)', 'ultimate-seo-assistant' ); ?></option>
					<option value="2048" <?php selected( (int) $useoa_opts['max_image_width'], 2048 ); ?>>2048px</option>
					<option value="1920" <?php selected( (int) $useoa_opts['max_image_width'], 1920 ); ?>><?php esc_html_e( '1920px (Full HD, Recommended)', 'ultimate-seo-assistant' ); ?></option>
					<option value="1600" <?php selected( (int) $useoa_opts['max_image_width'], 1600 ); ?>>1600px</option>
					<option value="0" <?php selected( (int) $useoa_opts['max_image_width'], 0 ); ?>><?php esc_html_e( 'Disabled (Keep original dimensions)', 'ultimate-seo-assistant' ); ?></option>
				</select>
			</div>

			<div class="useoa-field">
				<label for="useoa_image_compression_level"><?php esc_html_e( 'Image Compression Quality (GD / Imagick)', 'ultimate-seo-assistant' ); ?></label>
				<select id="useoa_image_compression_level" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[image_compression_level]" class="useoa-select">
					<option value="0" <?php selected( (int) $useoa_opts['image_compression_level'], 0 ); ?>><?php esc_html_e( 'Off', 'ultimate-seo-assistant' ); ?></option>
					<option value="1" <?php selected( (int) $useoa_opts['image_compression_level'], 1 ); ?>><?php esc_html_e( 'Low - 85% quality (Near lossless)', 'ultimate-seo-assistant' ); ?></option>
					<option value="2" <?php selected( (int) $useoa_opts['image_compression_level'], 2 ); ?>><?php esc_html_e( 'Medium - 75% quality (Balanced)', 'ultimate-seo-assistant' ); ?></option>
					<option value="3" <?php selected( (int) $useoa_opts['image_compression_level'], 3 ); ?>><?php esc_html_e( 'High - 60% quality (Smallest files)', 'ultimate-seo-assistant' ); ?></option>
				</select>
			</div>
		</div>

		<div class="useoa-batch-bar useoa-mt-16">
			<button type="button" class="useoa-btn useoa-btn-secondary useoa-batch-trigger" data-mode="compress">
				<?php esc_html_e( 'Compress Existing Media Library', 'ultimate-seo-assistant' ); ?>
			</button>
			<div class="useoa-progress-wrap" id="useoa-progress-compress" hidden>
				<div class="useoa-progress-bar"><div class="useoa-progress-fill" style="width:0%"></div></div>
				<span class="useoa-progress-label">0%</span>
			</div>
		</div>
	</article>

	<article class="useoa-card">
		<div class="useoa-card-head">
			<h3><?php esc_html_e( 'Next-Gen WebP Images', 'ultimate-seo-assistant' ); ?></h3>
			<?php if ( $useoa_webp_supported ) : ?>
				<span class="useoa-badge useoa-badge--ok" id="useoa-webp-counter">
					<?php echo esc_html( $useoa_media_stats['webp'] . ' / ' . $useoa_media_stats['total'] . ' ' . __( 'WebP ready', 'ultimate-seo-assistant' ) ); ?>
				</span>
			<?php else : ?>
				<span class="useoa-badge useoa-badge--warn"><?php esc_html_e( 'PHP WebP encoder unavailable on this host', 'ultimate-seo-assistant' ); ?></span>
			<?php endif; ?>
		</div>

		<div class="useoa-toggle-row">
			<div class="useoa-toggle-info">
				<label for="useoa_webp_enabled"><?php esc_html_e( 'Generate WebP Copies for Uploaded Images', 'ultimate-seo-assistant' ); ?></label>
				<p><?php esc_html_e( 'Creates smaller sidecar .webp copies via PHP GD/Imagick and automatically discards copies that are not smaller than the original.', 'ultimate-seo-assistant' ); ?></p>
			</div>
			<label class="useoa-switch">
				<input type="checkbox" id="useoa_webp_enabled" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[webp_enabled]" value="1" <?php checked( ! empty( $useoa_opts['webp_enabled'] ) ); ?> <?php disabled( ! $useoa_webp_supported ); ?>>
				<span class="useoa-switch-track"></span>
			</label>
		</div>

		<div class="useoa-grid-2 useoa-mt-12">
			<div class="useoa-field">
				<label for="useoa_webp_delivery_mode"><?php esc_html_e( 'WebP Delivery Method', 'ultimate-seo-assistant' ); ?></label>
				<select id="useoa_webp_delivery_mode" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[webp_delivery_mode]" class="useoa-select">
					<option value="picture" <?php selected( (string) $useoa_opts['webp_delivery_mode'], 'picture' ); ?>><?php esc_html_e( 'HTML <picture> Tags (Works on NGINX, Apache, LiteSpeed)', 'ultimate-seo-assistant' ); ?></option>
					<option value="htaccess" <?php selected( (string) $useoa_opts['webp_delivery_mode'], 'htaccess' ); ?>><?php esc_html_e( '.htaccess Rewrite Rules (Apache / LiteSpeed)', 'ultimate-seo-assistant' ); ?></option>
					<option value="none" <?php selected( (string) $useoa_opts['webp_delivery_mode'], 'none' ); ?>><?php esc_html_e( 'Generate Only (CDN / Server handles delivery)', 'ultimate-seo-assistant' ); ?></option>
				</select>
			</div>

			<div class="useoa-field">
				<label for="useoa_webp_quality">
					<?php esc_html_e( 'WebP Quality', 'ultimate-seo-assistant' ); ?>:
					<output id="useoa_webp_quality_out"><?php echo esc_html( (string) (int) $useoa_opts['webp_quality'] ); ?>%</output>
				</label>
				<input
					type="range"
					id="useoa_webp_quality"
					name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[webp_quality]"
					min="40"
					max="100"
					step="5"
					value="<?php echo esc_attr( (string) (int) $useoa_opts['webp_quality'] ); ?>"
					class="useoa-range"
				>
			</div>
		</div>

		<div class="useoa-batch-bar useoa-mt-16">
			<button type="button" class="useoa-btn useoa-btn-secondary useoa-batch-trigger" data-mode="webp" <?php disabled( ! $useoa_webp_supported ); ?>>
				<?php esc_html_e( 'Generate WebP for Existing Library', 'ultimate-seo-assistant' ); ?>
			</button>
			<div class="useoa-progress-wrap" id="useoa-progress-webp" hidden>
				<div class="useoa-progress-bar"><div class="useoa-progress-fill" style="width:0%"></div></div>
				<span class="useoa-progress-label">0%</span>
			</div>
		</div>
	</article>

	<div class="useoa-form-footer">
		<button type="submit" class="useoa-btn useoa-btn-primary">
			<?php esc_html_e( 'Save Media Settings', 'ultimate-seo-assistant' ); ?>
		</button>
	</div>
</form>
<?php
};
