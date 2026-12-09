<?php
/**
 * Media Optimization tab template.
 *
 * @package Digitaluna_Technical_SEO_Assistant
 *
 * @var array<string, mixed> $dtseo_opts
 */

defined( 'ABSPATH' ) || exit;

return static function ( $dtseo_opts ) {
$dtseo_webp_supported = \Digitaluna_Technical_SEO_Assistant\Media::supports_webp();
$dtseo_image_driver   = \Digitaluna_Technical_SEO_Assistant\Media::get_image_driver();
$dtseo_media_stats    = \Digitaluna_Technical_SEO_Assistant\Media::get_library_stats();
?>

<form method="post" action="options.php" class="dtseo-form">
	<?php settings_fields( 'digitaluna_technical_seo_assistant_settings_group' ); ?>
	<input type="hidden" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[_active_tab]" value="media">

	<div class="dtseo-section-header">
		<h2><?php esc_html_e( 'Media Optimization', 'digitaluna-technical-seo-assistant' ); ?></h2>
		<p class="dtseo-muted">
			<?php
			printf(
				/* translators: %s: detected PHP image engine */
				esc_html__( 'Native browser lazy loading with LCP protection, upload resize limits, and universal PHP (%s) compression & WebP conversion, with no external CLI binaries required.', 'digitaluna-technical-seo-assistant' ),
				esc_html( $dtseo_image_driver )
			);
			?>
		</p>
	</div>

	<article class="dtseo-card">
		<div class="dtseo-card-head">
			<h3><?php esc_html_e( 'Native Lazy Load & LCP Hero Protection', 'digitaluna-technical-seo-assistant' ); ?></h3>
		</div>

		<div class="dtseo-toggle-row">
			<div class="dtseo-toggle-info">
				<label for="dtseo_lazy_load_enabled"><?php esc_html_e( 'Enable Native Lazy Loading', 'digitaluna-technical-seo-assistant' ); ?></label>
				<p><?php esc_html_e( 'Uses lightweight browser-native loading="lazy" and decoding="async" (zero external JS bundle overhead).', 'digitaluna-technical-seo-assistant' ); ?></p>
			</div>
			<label class="dtseo-switch">
				<input type="checkbox" id="dtseo_lazy_load_enabled" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[lazy_load_enabled]" value="1" <?php checked( ! empty( $dtseo_opts['lazy_load_enabled'] ) ); ?>>
				<span class="dtseo-switch-track"></span>
			</label>
		</div>

		<div class="dtseo-checklist dtseo-mt-12">
			<label class="dtseo-check-item">
				<input type="checkbox" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[lazy_load_images]" value="1" <?php checked( ! empty( $dtseo_opts['lazy_load_images'] ) ); ?>>
				<span><?php esc_html_e( 'Post & Page Content Images', 'digitaluna-technical-seo-assistant' ); ?></span>
			</label>
			<label class="dtseo-check-item">
				<input type="checkbox" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[lazy_load_thumbnails]" value="1" <?php checked( ! empty( $dtseo_opts['lazy_load_thumbnails'] ) ); ?>>
				<span><?php esc_html_e( 'Featured Thumbnails', 'digitaluna-technical-seo-assistant' ); ?></span>
			</label>
			<label class="dtseo-check-item">
				<input type="checkbox" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[lazy_load_gravatars]" value="1" <?php checked( ! empty( $dtseo_opts['lazy_load_gravatars'] ) ); ?>>
				<span><?php esc_html_e( 'Gravatars & Avatars', 'digitaluna-technical-seo-assistant' ); ?></span>
			</label>
			<label class="dtseo-check-item">
				<input type="checkbox" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[lazy_load_widgets]" value="1" <?php checked( ! empty( $dtseo_opts['lazy_load_widgets'] ) ); ?>>
				<span><?php esc_html_e( 'Sidebar & Block Widgets', 'digitaluna-technical-seo-assistant' ); ?></span>
			</label>
			<label class="dtseo-check-item">
				<input type="checkbox" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[lazy_load_woocommerce]" value="1" <?php checked( ! empty( $dtseo_opts['lazy_load_woocommerce'] ) ); ?>>
				<span><?php esc_html_e( 'WooCommerce Product Images', 'digitaluna-technical-seo-assistant' ); ?></span>
			</label>
			<label class="dtseo-check-item">
				<input type="checkbox" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[lazy_load_iframes]" value="1" <?php checked( ! empty( $dtseo_opts['lazy_load_iframes'] ) ); ?>>
				<span><?php esc_html_e( 'Embedded Iframes (YouTube, Maps)', 'digitaluna-technical-seo-assistant' ); ?></span>
			</label>
			<label class="dtseo-check-item">
				<input type="checkbox" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[lazy_load_videos]" value="1" <?php checked( ! empty( $dtseo_opts['lazy_load_videos'] ) ); ?>>
				<span><?php esc_html_e( 'HTML5 Videos (preload="none")', 'digitaluna-technical-seo-assistant' ); ?></span>
			</label>
		</div>

		<div class="dtseo-grid-2 dtseo-mt-16">
			<div class="dtseo-field">
				<label for="dtseo_lazy_load_lcp_skip"><?php esc_html_e( 'Protect Above-the-Fold LCP Images (fetchpriority="high")', 'digitaluna-technical-seo-assistant' ); ?></label>
				<select id="dtseo_lazy_load_lcp_skip" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[lazy_load_lcp_skip]" class="dtseo-select">
					<option value="0" <?php selected( (int) $dtseo_opts['lazy_load_lcp_skip'], 0 ); ?>><?php esc_html_e( '0 - Lazy-load all images', 'digitaluna-technical-seo-assistant' ); ?></option>
					<option value="1" <?php selected( (int) $dtseo_opts['lazy_load_lcp_skip'], 1 ); ?>><?php esc_html_e( '1 - Skip first image (Recommended for LCP)', 'digitaluna-technical-seo-assistant' ); ?></option>
					<option value="2" <?php selected( (int) $dtseo_opts['lazy_load_lcp_skip'], 2 ); ?>><?php esc_html_e( '2 - Skip first 2 images', 'digitaluna-technical-seo-assistant' ); ?></option>
					<option value="3" <?php selected( (int) $dtseo_opts['lazy_load_lcp_skip'], 3 ); ?>><?php esc_html_e( '3 - Skip first 3 images', 'digitaluna-technical-seo-assistant' ); ?></option>
				</select>
			</div>

			<div class="dtseo-field">
				<label for="dtseo_lazy_load_exclude_classes"><?php esc_html_e( 'Exclude CSS Classes (one per line)', 'digitaluna-technical-seo-assistant' ); ?></label>
				<textarea id="dtseo_lazy_load_exclude_classes" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[lazy_load_exclude_classes]" rows="2" class="dtseo-textarea"><?php echo esc_textarea( implode( "\n", (array) $dtseo_opts['lazy_load_exclude_classes'] ) ); ?></textarea>
			</div>
		</div>
	</article>

	<article class="dtseo-card">
		<div class="dtseo-card-head">
			<h3><?php esc_html_e( 'Core Web Vitals Media Boost (LCP, CLS & Third-Party Facades)', 'digitaluna-technical-seo-assistant' ); ?></h3>
		</div>

		<div class="dtseo-toggle-row">
			<div class="dtseo-toggle-info">
				<label for="dtseo_preload_lcp_image"><?php esc_html_e( 'Preload Largest Contentful Paint (LCP) Image', 'digitaluna-technical-seo-assistant' ); ?></label>
				<p><?php esc_html_e( 'Injects <link rel="preload" as="image" fetchpriority="high"> in <head> for the primary hero image (automatically uses .webp when available).', 'digitaluna-technical-seo-assistant' ); ?></p>
			</div>
			<label class="dtseo-switch">
				<input type="checkbox" id="dtseo_preload_lcp_image" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[preload_lcp_image]" value="1" <?php checked( ! empty( $dtseo_opts['preload_lcp_image'] ) ); ?>>
				<span class="dtseo-switch-track"></span>
			</label>
		</div>

		<div class="dtseo-toggle-row">
			<div class="dtseo-toggle-info">
				<label for="dtseo_add_image_dimensions"><?php esc_html_e( 'Add Missing Explicit Width & Height on Images (Prevent CLS)', 'digitaluna-technical-seo-assistant' ); ?></label>
				<p><?php esc_html_e( 'Resolves and injects missing width and height attributes on local <img> tags to eliminate Cumulative Layout Shift (0.000 CLS).', 'digitaluna-technical-seo-assistant' ); ?></p>
			</div>
			<label class="dtseo-switch">
				<input type="checkbox" id="dtseo_add_image_dimensions" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[add_image_dimensions]" value="1" <?php checked( ! empty( $dtseo_opts['add_image_dimensions'] ) ); ?>>
				<span class="dtseo-switch-track"></span>
			</label>
		</div>

		<div class="dtseo-toggle-row">
			<div class="dtseo-toggle-info">
				<label for="dtseo_youtube_facade"><?php esc_html_e( 'Lazy Load YouTube Embeds with Lightweight Facades', 'digitaluna-technical-seo-assistant' ); ?></label>
				<p><?php esc_html_e( 'Replaces heavy YouTube <iframe> players with a fast clickable preview thumbnail, saving up to 1 MB and 500 ms TBT until clicked.', 'digitaluna-technical-seo-assistant' ); ?></p>
			</div>
			<label class="dtseo-switch">
				<input type="checkbox" id="dtseo_youtube_facade" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[youtube_facade]" value="1" <?php checked( ! empty( $dtseo_opts['youtube_facade'] ) ); ?>>
				<span class="dtseo-switch-track"></span>
			</label>
		</div>
	</article>

	<article class="dtseo-card">
		<div class="dtseo-card-head">
			<h3><?php esc_html_e( 'Image Resize & Universal PHP Compression', 'digitaluna-technical-seo-assistant' ); ?></h3>
			<span class="dtseo-badge dtseo-badge--neutral" id="dtseo-compress-counter">
				<?php echo esc_html( $dtseo_media_stats['compressed'] . ' / ' . $dtseo_media_stats['total'] . ' ' . __( 'optimized', 'digitaluna-technical-seo-assistant' ) ); ?>
			</span>
		</div>

		<div class="dtseo-grid-2">
			<div class="dtseo-field">
				<label for="dtseo_max_image_width"><?php esc_html_e( 'Maximum Uploaded Image Width', 'digitaluna-technical-seo-assistant' ); ?></label>
				<select id="dtseo_max_image_width" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[max_image_width]" class="dtseo-select">
					<option value="2560" <?php selected( (int) $dtseo_opts['max_image_width'], 2560 ); ?>><?php esc_html_e( '2560px (WordPress Default)', 'digitaluna-technical-seo-assistant' ); ?></option>
					<option value="2048" <?php selected( (int) $dtseo_opts['max_image_width'], 2048 ); ?>>2048px</option>
					<option value="1920" <?php selected( (int) $dtseo_opts['max_image_width'], 1920 ); ?>><?php esc_html_e( '1920px (Full HD, Recommended)', 'digitaluna-technical-seo-assistant' ); ?></option>
					<option value="1600" <?php selected( (int) $dtseo_opts['max_image_width'], 1600 ); ?>>1600px</option>
					<option value="0" <?php selected( (int) $dtseo_opts['max_image_width'], 0 ); ?>><?php esc_html_e( 'Disabled (Keep original dimensions)', 'digitaluna-technical-seo-assistant' ); ?></option>
				</select>
			</div>

			<div class="dtseo-field">
				<label for="dtseo_image_compression_level"><?php esc_html_e( 'Image Compression Quality (GD / Imagick)', 'digitaluna-technical-seo-assistant' ); ?></label>
				<select id="dtseo_image_compression_level" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[image_compression_level]" class="dtseo-select">
					<option value="0" <?php selected( (int) $dtseo_opts['image_compression_level'], 0 ); ?>><?php esc_html_e( 'Off', 'digitaluna-technical-seo-assistant' ); ?></option>
					<option value="1" <?php selected( (int) $dtseo_opts['image_compression_level'], 1 ); ?>><?php esc_html_e( 'Low - 85% quality (Near lossless)', 'digitaluna-technical-seo-assistant' ); ?></option>
					<option value="2" <?php selected( (int) $dtseo_opts['image_compression_level'], 2 ); ?>><?php esc_html_e( 'Medium - 75% quality (Balanced)', 'digitaluna-technical-seo-assistant' ); ?></option>
					<option value="3" <?php selected( (int) $dtseo_opts['image_compression_level'], 3 ); ?>><?php esc_html_e( 'High - 60% quality (Smallest files)', 'digitaluna-technical-seo-assistant' ); ?></option>
				</select>
			</div>
		</div>

		<div class="dtseo-batch-bar dtseo-mt-16">
			<button type="button" class="dtseo-btn dtseo-btn-secondary dtseo-batch-trigger" data-mode="compress">
				<?php esc_html_e( 'Compress Existing Media Library', 'digitaluna-technical-seo-assistant' ); ?>
			</button>
			<div class="dtseo-progress-wrap" id="dtseo-progress-compress" hidden>
				<div class="dtseo-progress-bar"><div class="dtseo-progress-fill" style="width:0%"></div></div>
				<span class="dtseo-progress-label">0%</span>
			</div>
		</div>
	</article>

	<article class="dtseo-card">
		<div class="dtseo-card-head">
			<h3><?php esc_html_e( 'Next-Gen WebP Images', 'digitaluna-technical-seo-assistant' ); ?></h3>
			<?php if ( $dtseo_webp_supported ) : ?>
				<span class="dtseo-badge dtseo-badge--ok" id="dtseo-webp-counter">
					<?php echo esc_html( $dtseo_media_stats['webp'] . ' / ' . $dtseo_media_stats['total'] . ' ' . __( 'WebP ready', 'digitaluna-technical-seo-assistant' ) ); ?>
				</span>
			<?php else : ?>
				<span class="dtseo-badge dtseo-badge--warn"><?php esc_html_e( 'PHP WebP encoder unavailable on this host', 'digitaluna-technical-seo-assistant' ); ?></span>
			<?php endif; ?>
		</div>

		<div class="dtseo-toggle-row">
			<div class="dtseo-toggle-info">
				<label for="dtseo_webp_enabled"><?php esc_html_e( 'Generate WebP Copies for Uploaded Images', 'digitaluna-technical-seo-assistant' ); ?></label>
				<p><?php esc_html_e( 'Creates smaller sidecar .webp copies via PHP GD/Imagick and automatically discards copies that are not smaller than the original.', 'digitaluna-technical-seo-assistant' ); ?></p>
			</div>
			<label class="dtseo-switch">
				<input type="checkbox" id="dtseo_webp_enabled" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[webp_enabled]" value="1" <?php checked( ! empty( $dtseo_opts['webp_enabled'] ) ); ?> <?php disabled( ! $dtseo_webp_supported ); ?>>
				<span class="dtseo-switch-track"></span>
			</label>
		</div>

		<div class="dtseo-grid-2 dtseo-mt-12">
			<div class="dtseo-field">
				<label for="dtseo_webp_delivery_mode"><?php esc_html_e( 'WebP Delivery Method', 'digitaluna-technical-seo-assistant' ); ?></label>
				<select id="dtseo_webp_delivery_mode" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[webp_delivery_mode]" class="dtseo-select">
					<option value="picture" <?php selected( (string) $dtseo_opts['webp_delivery_mode'], 'picture' ); ?>><?php esc_html_e( 'HTML <picture> Tags (Works on NGINX, Apache, LiteSpeed)', 'digitaluna-technical-seo-assistant' ); ?></option>
					<option value="htaccess" <?php selected( (string) $dtseo_opts['webp_delivery_mode'], 'htaccess' ); ?>><?php esc_html_e( '.htaccess Rewrite Rules (Apache / LiteSpeed)', 'digitaluna-technical-seo-assistant' ); ?></option>
					<option value="none" <?php selected( (string) $dtseo_opts['webp_delivery_mode'], 'none' ); ?>><?php esc_html_e( 'Generate Only (CDN / Server handles delivery)', 'digitaluna-technical-seo-assistant' ); ?></option>
				</select>
			</div>

			<div class="dtseo-field">
				<label for="dtseo_webp_quality">
					<?php esc_html_e( 'WebP Quality', 'digitaluna-technical-seo-assistant' ); ?>:
					<output id="dtseo_webp_quality_out"><?php echo esc_html( (string) (int) $dtseo_opts['webp_quality'] ); ?>%</output>
				</label>
				<input
					type="range"
					id="dtseo_webp_quality"
					name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[webp_quality]"
					min="40"
					max="100"
					step="5"
					value="<?php echo esc_attr( (string) (int) $dtseo_opts['webp_quality'] ); ?>"
					class="dtseo-range"
				>
			</div>
		</div>

		<div class="dtseo-batch-bar dtseo-mt-16">
			<button type="button" class="dtseo-btn dtseo-btn-secondary dtseo-batch-trigger" data-mode="webp" <?php disabled( ! $dtseo_webp_supported ); ?>>
				<?php esc_html_e( 'Generate WebP for Existing Library', 'digitaluna-technical-seo-assistant' ); ?>
			</button>
			<div class="dtseo-progress-wrap" id="dtseo-progress-webp" hidden>
				<div class="dtseo-progress-bar"><div class="dtseo-progress-fill" style="width:0%"></div></div>
				<span class="dtseo-progress-label">0%</span>
			</div>
		</div>
	</article>

	<div class="dtseo-form-footer">
		<button type="submit" class="dtseo-btn dtseo-btn-primary">
			<?php esc_html_e( 'Save Media Settings', 'digitaluna-technical-seo-assistant' ); ?>
		</button>
	</div>
</form>
<?php
};
