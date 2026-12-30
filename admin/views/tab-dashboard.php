<?php
/**
 * Dashboard Overview tab template.
 *
 * @package Digitaluna_Technical_SEO_Assistant
 *
 * @var array<string, mixed> $dtseo_opts
 * @var array<string, array> $dtseo_summary
 * @var array<string, mixed> $dtseo_assets
 */

defined( 'ABSPATH' ) || exit;

return static function ( $dtseo_opts, $dtseo_summary, $dtseo_assets ) {
$dtseo_total_active = ( $dtseo_summary['seo']['active'] ?? 0 ) + $dtseo_summary['environment']['active'] + $dtseo_summary['frontend']['active'] + $dtseo_summary['media']['active'];
$dtseo_total_all    = max( 1, ( $dtseo_summary['seo']['total'] ?? 0 ) + $dtseo_summary['environment']['total'] + $dtseo_summary['frontend']['total'] + $dtseo_summary['media']['total'] );
$dtseo_pct          = (int) round( ( $dtseo_total_active / $dtseo_total_all ) * 100 );
$dtseo_dash_offset  = (int) round( 251.2 - ( 251.2 * $dtseo_pct / 100 ) );

$dtseo_htaccess_ok = \Digitaluna_Technical_SEO_Assistant\Htaccess::is_writable();
$dtseo_webp_ok     = \Digitaluna_Technical_SEO_Assistant\Media::supports_webp();
$dtseo_driver      = \Digitaluna_Technical_SEO_Assistant\Media::get_image_driver();
$dtseo_media_stats = \Digitaluna_Technical_SEO_Assistant\Media::get_library_stats();
$dtseo_history     = \Digitaluna_Technical_SEO_Assistant\Pagespeed::get_history();
$dtseo_latest_psi  = $dtseo_history[0] ?? null;

$dtseo_category_cards = array(
	array(
		'key'    => 'seo',
		'tab'    => 'search-console',
		'title'  => __( 'SEO, Search Console & Sitemap', 'digitaluna-technical-seo-assistant' ),
		'desc'   => __( 'Google Search Console connect, Search Appearance titles/schema, and WordPress Core XML Sitemap controls.', 'digitaluna-technical-seo-assistant' ),
		'active' => $dtseo_summary['seo']['active'] ?? 0,
		'total'  => $dtseo_summary['seo']['total'] ?? 5,
		'accent' => 'blue',
	),
	array(
		'key'    => 'environment',
		'tab'    => 'environment',
		'title'  => __( 'Environment', 'digitaluna-technical-seo-assistant' ),
		'desc'   => __( 'GZIP, Browser Caching (Immutable/ETag), Keep-Alive, CDN, Heartbeat API, Database hygiene, and HTTPS.', 'digitaluna-technical-seo-assistant' ),
		'active' => $dtseo_summary['environment']['active'],
		'total'  => $dtseo_summary['environment']['total'],
		'accent' => 'blue',
	),
	array(
		'key'    => 'frontend',
		'tab'    => 'frontend',
		'title'  => __( 'Frontend', 'digitaluna-technical-seo-assistant' ),
		'desc'   => __( 'HTML & CSS minification, Inline small CSS, Defer & Delay 3rd-party JS, Preconnect, Web Fonts, and bloat cleanup.', 'digitaluna-technical-seo-assistant' ),
		'active' => $dtseo_summary['frontend']['active'],
		'total'  => $dtseo_summary['frontend']['total'],
		'accent' => 'emerald',
	),
	array(
		'key'    => 'media',
		'tab'    => 'media',
		'title'  => __( 'Media', 'digitaluna-technical-seo-assistant' ),
		'desc'   => __( 'Lazy Load, LCP Preload, Explicit CLS Dimensions, YouTube Facades, GD/Imagick compression, and WebP.', 'digitaluna-technical-seo-assistant' ),
		'active' => $dtseo_summary['media']['active'],
		'total'  => $dtseo_summary['media']['total'],
		'accent' => 'crimson',
	),
);

$dtseo_max_seo_on          = ! empty( $dtseo_opts['auto_max_seo_enabled'] );
$dtseo_editor_indicator_on = ! empty( $dtseo_opts['seo_editor_indicators'] );
?>

<section class="dtseo-section">
	<div class="dtseo-hero-card">
		<div class="dtseo-hero-main">
			<div class="dtseo-hero-copy">
				<h2><?php esc_html_e( 'SEO & Core Web Vitals Readiness', 'digitaluna-technical-seo-assistant' ); ?></h2>
				<p id="dtseo-hero-readiness-text">
					<?php
					printf(
						/* translators: 1: active optimizations count, 2: total optimizations count */
						esc_html__( '%1$d of %2$d core SEO and Core Web Vitals optimizations are currently active. Digitaluna Technical SEO Assistant operates without page-cache conflicts, custom REST endpoints, or background telemetry.', 'digitaluna-technical-seo-assistant' ),
						(int) $dtseo_total_active,
						(int) $dtseo_total_all
					);
					?>
				</p>
				<div class="dtseo-hero-links">
					<a class="dtseo-btn dtseo-btn-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=' . \Digitaluna_Technical_SEO_Assistant\Admin::MENU_SLUG . '&tab=search-console' ) ); ?>">
						<?php esc_html_e( 'Connect Search Console', 'digitaluna-technical-seo-assistant' ); ?>
					</a>
					<a class="dtseo-btn dtseo-btn-secondary" href="<?php echo esc_url( admin_url( 'admin.php?page=' . \Digitaluna_Technical_SEO_Assistant\Admin::MENU_SLUG . '&tab=sitemap' ) ); ?>">
						<?php esc_html_e( 'XML Sitemap', 'digitaluna-technical-seo-assistant' ); ?>
					</a>
					<a class="dtseo-btn dtseo-btn-secondary" href="<?php echo esc_url( admin_url( 'admin.php?page=' . \Digitaluna_Technical_SEO_Assistant\Admin::MENU_SLUG . '&tab=pagespeed' ) ); ?>">
						<?php esc_html_e( 'PageSpeed & GTmetrix', 'digitaluna-technical-seo-assistant' ); ?>
					</a>
				</div>
			</div>

			<div class="dtseo-gauge" id="dtseo-gauge-wrap" aria-label="<?php echo esc_attr( sprintf( '%d%%', $dtseo_pct ) ); ?>">
				<svg viewBox="0 0 100 100" class="dtseo-gauge-svg" aria-hidden="true">
					<circle cx="50" cy="50" r="40" class="dtseo-gauge-track" />
					<circle cx="50" cy="50" r="40" class="dtseo-gauge-fill" id="dtseo-gauge-fill" stroke-dasharray="251.2" stroke-dashoffset="<?php echo esc_attr( (string) $dtseo_dash_offset ); ?>" />
				</svg>
				<div class="dtseo-gauge-center">
					<strong id="dtseo-gauge-pct"><?php echo esc_html( (string) $dtseo_pct ); ?>%</strong>
					<span><?php esc_html_e( 'Active', 'digitaluna-technical-seo-assistant' ); ?></span>
				</div>
			</div>
		</div>

		<div class="dtseo-hero-controls">
			<div class="dtseo-hero-toggle<?php echo $dtseo_max_seo_on ? ' is-active' : ''; ?>" id="dtseo-hero-toggle-max-seo-card">
				<div class="dtseo-hero-toggle-info">
					<div class="dtseo-hero-toggle-head">
						<label for="dtseo-toggle-auto-max-seo"><?php esc_html_e( 'Auto Setting Max SEO', 'digitaluna-technical-seo-assistant' ); ?></label>
						<span class="dtseo-badge <?php echo $dtseo_max_seo_on ? 'dtseo-badge--ok' : 'dtseo-badge--neutral'; ?>" id="dtseo-max-seo-badge">
							<?php echo $dtseo_max_seo_on ? esc_html__( 'Max SEO Active', 'digitaluna-technical-seo-assistant' ) : esc_html__( 'Off', 'digitaluna-technical-seo-assistant' ); ?>
						</span>
					</div>
					<p><?php esc_html_e( 'Automatically applies the maximum safe SEO, XML Sitemap, Environment, Frontend CWV, and Media optimization preset in one switch. Toggle off anytime to restore your previous settings.', 'digitaluna-technical-seo-assistant' ); ?></p>
				</div>
				<label class="dtseo-switch">
					<input type="checkbox" id="dtseo-toggle-auto-max-seo" <?php checked( $dtseo_max_seo_on ); ?>>
					<span class="dtseo-switch-track"></span>
				</label>
			</div>

			<div class="dtseo-hero-toggle<?php echo $dtseo_editor_indicator_on ? ' is-active' : ''; ?>" id="dtseo-hero-toggle-editor-card">
				<div class="dtseo-hero-toggle-info">
					<div class="dtseo-hero-toggle-head">
						<label for="dtseo-toggle-editor-indicator"><?php esc_html_e( 'Article / Page Editor SEO Indicator', 'digitaluna-technical-seo-assistant' ); ?></label>
						<span class="dtseo-badge <?php echo $dtseo_editor_indicator_on ? 'dtseo-badge--ok' : 'dtseo-badge--neutral'; ?>" id="dtseo-editor-ind-badge">
							<?php echo $dtseo_editor_indicator_on ? esc_html__( 'On', 'digitaluna-technical-seo-assistant' ) : esc_html__( 'Off (Default)', 'digitaluna-technical-seo-assistant' ); ?>
						</span>
					</div>
					<p><?php esc_html_e( 'Enable or disable the live SEO, Readability, and Schema indicator panel inside the Post and Page editors (Off by default). Synced with Plugins list and Search Appearance.', 'digitaluna-technical-seo-assistant' ); ?></p>
				</div>
				<label class="dtseo-switch">
					<input type="checkbox" id="dtseo-toggle-editor-indicator" <?php checked( $dtseo_editor_indicator_on ); ?>>
					<span class="dtseo-switch-track"></span>
				</label>
			</div>
		</div>
	</div>

	<div class="dtseo-grid-2">
		<?php foreach ( $dtseo_category_cards as $dtseo_card ) : ?>
			<article class="dtseo-card dtseo-card--stat">
				<div class="dtseo-card-head">
					<h3><?php echo esc_html( $dtseo_card['title'] ); ?></h3>
					<span class="dtseo-pill dtseo-pill--<?php echo esc_attr( $dtseo_card['accent'] ); ?>" data-dtseo-summary-pill="<?php echo esc_attr( $dtseo_card['key'] ); ?>">
						<?php echo esc_html( $dtseo_card['active'] . '/' . $dtseo_card['total'] ); ?>
					</span>
				</div>
				<p class="dtseo-muted"><?php echo esc_html( $dtseo_card['desc'] ); ?></p>
				<a class="dtseo-text-link" href="<?php echo esc_url( admin_url( 'admin.php?page=' . \Digitaluna_Technical_SEO_Assistant\Admin::MENU_SLUG . '&tab=' . $dtseo_card['tab'] ) ); ?>">
					<?php esc_html_e( 'Manage settings', 'digitaluna-technical-seo-assistant' ); ?> &rarr;
				</a>
			</article>
		<?php endforeach; ?>
	</div>

	<div class="dtseo-grid-2">
		<article class="dtseo-card">
			<div class="dtseo-card-head">
				<h3><?php esc_html_e( 'Server Capabilities', 'digitaluna-technical-seo-assistant' ); ?></h3>
			</div>
			<dl class="dtseo-dl">
				<div class="dtseo-dl-row">
					<dt><?php esc_html_e( 'PHP Version', 'digitaluna-technical-seo-assistant' ); ?></dt>
					<dd><span class="dtseo-badge dtseo-badge--ok"><?php echo esc_html( PHP_VERSION ); ?></span></dd>
				</div>
				<div class="dtseo-dl-row">
					<dt><?php esc_html_e( 'Image Engine', 'digitaluna-technical-seo-assistant' ); ?></dt>
					<dd><?php echo esc_html( $dtseo_driver ); ?></dd>
				</div>
				<div class="dtseo-dl-row">
					<dt><?php esc_html_e( 'Native WebP Encoding', 'digitaluna-technical-seo-assistant' ); ?></dt>
					<dd>
						<?php if ( $dtseo_webp_ok ) : ?>
							<span class="dtseo-badge dtseo-badge--ok"><?php esc_html_e( 'Supported', 'digitaluna-technical-seo-assistant' ); ?></span>
						<?php else : ?>
							<span class="dtseo-badge dtseo-badge--warn"><?php esc_html_e( 'Unavailable', 'digitaluna-technical-seo-assistant' ); ?></span>
						<?php endif; ?>
					</dd>
				</div>
				<div class="dtseo-dl-row">
					<dt><?php esc_html_e( '.htaccess Writable', 'digitaluna-technical-seo-assistant' ); ?></dt>
					<dd>
						<?php if ( $dtseo_htaccess_ok ) : ?>
							<span class="dtseo-badge dtseo-badge--ok"><?php esc_html_e( 'Writable', 'digitaluna-technical-seo-assistant' ); ?></span>
						<?php else : ?>
							<span class="dtseo-badge dtseo-badge--neutral"><?php esc_html_e( 'Read-only / Non-Apache', 'digitaluna-technical-seo-assistant' ); ?></span>
						<?php endif; ?>
					</dd>
				</div>
				<div class="dtseo-dl-row">
					<dt><?php esc_html_e( 'Generated CSS Assets', 'digitaluna-technical-seo-assistant' ); ?></dt>
					<dd id="dtseo-dashboard-assets-stat">
						<?php
						printf(
							/* translators: 1: file count, 2: formatted size */
							esc_html__( '%1$d files (%2$s)', 'digitaluna-technical-seo-assistant' ),
							(int) $dtseo_assets['files'],
							esc_html( (string) $dtseo_assets['formatted'] )
						);
						?>
					</dd>
				</div>
			</dl>
		</article>

		<article class="dtseo-card">
			<div class="dtseo-card-head">
				<h3><?php esc_html_e( 'Media & Latest Performance Check', 'digitaluna-technical-seo-assistant' ); ?></h3>
			</div>
			<dl class="dtseo-dl">
				<div class="dtseo-dl-row">
					<dt><?php esc_html_e( 'JPEG/PNG Library Items', 'digitaluna-technical-seo-assistant' ); ?></dt>
					<dd><?php echo esc_html( (string) $dtseo_media_stats['total'] ); ?></dd>
				</div>
				<div class="dtseo-dl-row">
					<dt><?php esc_html_e( 'Optimized Images', 'digitaluna-technical-seo-assistant' ); ?></dt>
					<dd><?php echo esc_html( $dtseo_media_stats['compressed'] . ' / ' . $dtseo_media_stats['total'] ); ?></dd>
				</div>
				<div class="dtseo-dl-row">
					<dt><?php esc_html_e( 'WebP Copies Generated', 'digitaluna-technical-seo-assistant' ); ?></dt>
					<dd><?php echo esc_html( $dtseo_media_stats['webp'] . ' / ' . $dtseo_media_stats['total'] ); ?></dd>
				</div>
				<div class="dtseo-dl-row">
					<dt><?php esc_html_e( 'Last Performance Score', 'digitaluna-technical-seo-assistant' ); ?></dt>
					<dd>
						<?php if ( is_array( $dtseo_latest_psi ) ) : ?>
							<?php
							$dtseo_psi_score = (int) ( $dtseo_latest_psi['score'] ?? 0 );
							$dtseo_psi_cls   = $dtseo_psi_score >= 90 ? 'ok' : ( $dtseo_psi_score >= 50 ? 'warn' : 'bad' );
							?>
							<span class="dtseo-badge dtseo-badge--<?php echo esc_attr( $dtseo_psi_cls ); ?>">
								<?php echo esc_html( $dtseo_psi_score . '/100 (' . strtoupper( (string) ( $dtseo_latest_psi['strategy'] ?? 'mobile' ) ) . ')' ); ?>
							</span>
						<?php else : ?>
							<span class="dtseo-muted"><?php esc_html_e( 'Not tested yet', 'digitaluna-technical-seo-assistant' ); ?></span>
						<?php endif; ?>
					</dd>
				</div>
			</dl>
		</article>
	</div>
</section>
<?php
};
