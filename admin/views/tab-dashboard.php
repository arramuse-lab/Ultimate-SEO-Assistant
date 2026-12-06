<?php
/**
 * Dashboard Overview tab template.
 *
 * @package Ultimate_SEO_Assistant
 *
 * @var array<string, mixed> $useoa_opts
 * @var array<string, array> $useoa_summary
 * @var array<string, mixed> $useoa_assets
 */

defined( 'ABSPATH' ) || exit;

return static function ( $useoa_opts, $useoa_summary, $useoa_assets ) {
$useoa_total_active = ( $useoa_summary['seo']['active'] ?? 0 ) + $useoa_summary['environment']['active'] + $useoa_summary['frontend']['active'] + $useoa_summary['media']['active'];
$useoa_total_all    = max( 1, ( $useoa_summary['seo']['total'] ?? 0 ) + $useoa_summary['environment']['total'] + $useoa_summary['frontend']['total'] + $useoa_summary['media']['total'] );
$useoa_pct          = (int) round( ( $useoa_total_active / $useoa_total_all ) * 100 );
$useoa_dash_offset  = (int) round( 251.2 - ( 251.2 * $useoa_pct / 100 ) );

$useoa_htaccess_ok = \Ultimate_SEO_Assistant\Htaccess::is_writable();
$useoa_webp_ok     = \Ultimate_SEO_Assistant\Media::supports_webp();
$useoa_driver      = \Ultimate_SEO_Assistant\Media::get_image_driver();
$useoa_media_stats = \Ultimate_SEO_Assistant\Media::get_library_stats();
$useoa_history     = \Ultimate_SEO_Assistant\Pagespeed::get_history();
$useoa_latest_psi  = $useoa_history[0] ?? null;

$useoa_category_cards = array(
	array(
		'tab'    => 'search-console',
		'title'  => __( 'SEO, Search Console & Sitemap', 'ultimate-seo-assistant' ),
		'desc'   => __( 'Google Search Console connect, Search Appearance titles/schema, and WordPress Core XML Sitemap controls.', 'ultimate-seo-assistant' ),
		'active' => $useoa_summary['seo']['active'] ?? 0,
		'total'  => $useoa_summary['seo']['total'] ?? 5,
		'accent' => 'blue',
	),
	array(
		'tab'    => 'environment',
		'title'  => __( 'Environment', 'ultimate-seo-assistant' ),
		'desc'   => __( 'GZIP, Browser Caching (Immutable/ETag), Keep-Alive, CDN, Heartbeat API, Database hygiene, and HTTPS.', 'ultimate-seo-assistant' ),
		'active' => $useoa_summary['environment']['active'],
		'total'  => $useoa_summary['environment']['total'],
		'accent' => 'blue',
	),
	array(
		'tab'    => 'frontend',
		'title'  => __( 'Frontend', 'ultimate-seo-assistant' ),
		'desc'   => __( 'HTML & CSS minification, Inline small CSS, Defer & Delay 3rd-party JS, Preconnect, Web Fonts, and bloat cleanup.', 'ultimate-seo-assistant' ),
		'active' => $useoa_summary['frontend']['active'],
		'total'  => $useoa_summary['frontend']['total'],
		'accent' => 'emerald',
	),
	array(
		'tab'    => 'media',
		'title'  => __( 'Media', 'ultimate-seo-assistant' ),
		'desc'   => __( 'Lazy Load, LCP Preload, Explicit CLS Dimensions, YouTube Facades, GD/Imagick compression, and WebP.', 'ultimate-seo-assistant' ),
		'active' => $useoa_summary['media']['active'],
		'total'  => $useoa_summary['media']['total'],
		'accent' => 'crimson',
	),
);
?>

<section class="useoa-section">
	<div class="useoa-hero-card">
		<div class="useoa-hero-copy">
			<h2><?php esc_html_e( 'SEO & Core Web Vitals Readiness', 'ultimate-seo-assistant' ); ?></h2>
			<p>
				<?php
				printf(
					/* translators: 1: active optimizations count, 2: total optimizations count */
					esc_html__( '%1$d of %2$d core SEO and Core Web Vitals optimizations are currently active. Ultimate SEO Assistant operates without page-cache conflicts, custom REST endpoints, or background telemetry.', 'ultimate-seo-assistant' ),
					(int) $useoa_total_active,
					(int) $useoa_total_all
				);
				?>
			</p>
			<div class="useoa-hero-links">
				<a class="useoa-btn useoa-btn-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=' . \Ultimate_SEO_Assistant\Admin::MENU_SLUG . '&tab=search-console' ) ); ?>">
					<?php esc_html_e( 'Connect Search Console', 'ultimate-seo-assistant' ); ?>
				</a>
				<a class="useoa-btn useoa-btn-secondary" href="<?php echo esc_url( admin_url( 'admin.php?page=' . \Ultimate_SEO_Assistant\Admin::MENU_SLUG . '&tab=sitemap' ) ); ?>">
					<?php esc_html_e( 'XML Sitemap', 'ultimate-seo-assistant' ); ?>
				</a>
				<a class="useoa-btn useoa-btn-secondary" href="<?php echo esc_url( admin_url( 'admin.php?page=' . \Ultimate_SEO_Assistant\Admin::MENU_SLUG . '&tab=pagespeed' ) ); ?>">
					<?php esc_html_e( 'PageSpeed & GTmetrix', 'ultimate-seo-assistant' ); ?>
				</a>
			</div>
		</div>

		<div class="useoa-gauge" aria-label="<?php echo esc_attr( sprintf( '%d%%', $useoa_pct ) ); ?>">
			<svg viewBox="0 0 100 100" class="useoa-gauge-svg" aria-hidden="true">
				<circle cx="50" cy="50" r="40" class="useoa-gauge-track" />
				<circle cx="50" cy="50" r="40" class="useoa-gauge-fill" stroke-dasharray="251.2" stroke-dashoffset="<?php echo esc_attr( (string) $useoa_dash_offset ); ?>" />
			</svg>
			<div class="useoa-gauge-center">
				<strong><?php echo esc_html( (string) $useoa_pct ); ?>%</strong>
				<span><?php esc_html_e( 'Active', 'ultimate-seo-assistant' ); ?></span>
			</div>
		</div>
	</div>

	<div class="useoa-grid-2">
		<?php foreach ( $useoa_category_cards as $useoa_card ) : ?>
			<article class="useoa-card useoa-card--stat">
				<div class="useoa-card-head">
					<h3><?php echo esc_html( $useoa_card['title'] ); ?></h3>
					<span class="useoa-pill useoa-pill--<?php echo esc_attr( $useoa_card['accent'] ); ?>">
						<?php echo esc_html( $useoa_card['active'] . '/' . $useoa_card['total'] ); ?>
					</span>
				</div>
				<p class="useoa-muted"><?php echo esc_html( $useoa_card['desc'] ); ?></p>
				<a class="useoa-text-link" href="<?php echo esc_url( admin_url( 'admin.php?page=' . \Ultimate_SEO_Assistant\Admin::MENU_SLUG . '&tab=' . $useoa_card['tab'] ) ); ?>">
					<?php esc_html_e( 'Manage settings', 'ultimate-seo-assistant' ); ?> &rarr;
				</a>
			</article>
		<?php endforeach; ?>
	</div>

	<div class="useoa-grid-2">
		<article class="useoa-card">
			<div class="useoa-card-head">
				<h3><?php esc_html_e( 'Server Capabilities', 'ultimate-seo-assistant' ); ?></h3>
			</div>
			<dl class="useoa-dl">
				<div class="useoa-dl-row">
					<dt><?php esc_html_e( 'PHP Version', 'ultimate-seo-assistant' ); ?></dt>
					<dd><span class="useoa-badge useoa-badge--ok"><?php echo esc_html( PHP_VERSION ); ?></span></dd>
				</div>
				<div class="useoa-dl-row">
					<dt><?php esc_html_e( 'Image Engine', 'ultimate-seo-assistant' ); ?></dt>
					<dd><?php echo esc_html( $useoa_driver ); ?></dd>
				</div>
				<div class="useoa-dl-row">
					<dt><?php esc_html_e( 'Native WebP Encoding', 'ultimate-seo-assistant' ); ?></dt>
					<dd>
						<?php if ( $useoa_webp_ok ) : ?>
							<span class="useoa-badge useoa-badge--ok"><?php esc_html_e( 'Supported', 'ultimate-seo-assistant' ); ?></span>
						<?php else : ?>
							<span class="useoa-badge useoa-badge--warn"><?php esc_html_e( 'Unavailable', 'ultimate-seo-assistant' ); ?></span>
						<?php endif; ?>
					</dd>
				</div>
				<div class="useoa-dl-row">
					<dt><?php esc_html_e( '.htaccess Writable', 'ultimate-seo-assistant' ); ?></dt>
					<dd>
						<?php if ( $useoa_htaccess_ok ) : ?>
							<span class="useoa-badge useoa-badge--ok"><?php esc_html_e( 'Writable', 'ultimate-seo-assistant' ); ?></span>
						<?php else : ?>
							<span class="useoa-badge useoa-badge--neutral"><?php esc_html_e( 'Read-only / Non-Apache', 'ultimate-seo-assistant' ); ?></span>
						<?php endif; ?>
					</dd>
				</div>
				<div class="useoa-dl-row">
					<dt><?php esc_html_e( 'Generated CSS Assets', 'ultimate-seo-assistant' ); ?></dt>
					<dd id="useoa-dashboard-assets-stat">
						<?php
						printf(
							/* translators: 1: file count, 2: formatted size */
							esc_html__( '%1$d files (%2$s)', 'ultimate-seo-assistant' ),
							(int) $useoa_assets['files'],
							esc_html( (string) $useoa_assets['formatted'] )
						);
						?>
					</dd>
				</div>
			</dl>
		</article>

		<article class="useoa-card">
			<div class="useoa-card-head">
				<h3><?php esc_html_e( 'Media & Latest Performance Check', 'ultimate-seo-assistant' ); ?></h3>
			</div>
			<dl class="useoa-dl">
				<div class="useoa-dl-row">
					<dt><?php esc_html_e( 'JPEG/PNG Library Items', 'ultimate-seo-assistant' ); ?></dt>
					<dd><?php echo esc_html( (string) $useoa_media_stats['total'] ); ?></dd>
				</div>
				<div class="useoa-dl-row">
					<dt><?php esc_html_e( 'Optimized Images', 'ultimate-seo-assistant' ); ?></dt>
					<dd><?php echo esc_html( $useoa_media_stats['compressed'] . ' / ' . $useoa_media_stats['total'] ); ?></dd>
				</div>
				<div class="useoa-dl-row">
					<dt><?php esc_html_e( 'WebP Copies Generated', 'ultimate-seo-assistant' ); ?></dt>
					<dd><?php echo esc_html( $useoa_media_stats['webp'] . ' / ' . $useoa_media_stats['total'] ); ?></dd>
				</div>
				<div class="useoa-dl-row">
					<dt><?php esc_html_e( 'Last Performance Score', 'ultimate-seo-assistant' ); ?></dt>
					<dd>
						<?php if ( is_array( $useoa_latest_psi ) ) : ?>
							<?php
							$useoa_psi_score = (int) ( $useoa_latest_psi['score'] ?? 0 );
							$useoa_psi_cls   = $useoa_psi_score >= 90 ? 'ok' : ( $useoa_psi_score >= 50 ? 'warn' : 'bad' );
							?>
							<span class="useoa-badge useoa-badge--<?php echo esc_attr( $useoa_psi_cls ); ?>">
								<?php echo esc_html( $useoa_psi_score . '/100 (' . strtoupper( (string) ( $useoa_latest_psi['strategy'] ?? 'mobile' ) ) . ')' ); ?>
							</span>
						<?php else : ?>
							<span class="useoa-muted"><?php esc_html_e( 'Not tested yet', 'ultimate-seo-assistant' ); ?></span>
						<?php endif; ?>
					</dd>
				</div>
			</dl>
		</article>
	</div>
</section>
<?php
};
