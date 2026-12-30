<?php
/**
 * Main Digitaluna Technical SEO Assistant admin layout shell.
 *
 * @package Digitaluna_Technical_SEO_Assistant
 *
 * @var array<string, string> $dtseo_tabs
 * @var string                $dtseo_active_tab
 * @var array<string, mixed>  $dtseo_opts
 * @var array<string, array>  $dtseo_summary
 * @var array<string, mixed>  $dtseo_assets
 * @var string                $dtseo_notice_code
 */

defined( 'ABSPATH' ) || exit;

return static function ( $dtseo_tabs, $dtseo_active_tab, $dtseo_opts, $dtseo_summary, $dtseo_assets, $dtseo_notice_code ) {
$dtseo_tab_icons = array(
	'dashboard'         => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg>',
	'search-console'    => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/><path d="M8 11h6"/><path d="M11 8v6"/></svg>',
	'search-appearance' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M7 9h10"/><path d="M7 13h6"/><path d="M7 17h4"/></svg>',
	'sitemap'           => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="3" width="6" height="4" rx="1"/><rect x="3" y="17" width="6" height="4" rx="1"/><rect x="15" y="17" width="6" height="4" rx="1"/><path d="M12 7v4"/><path d="M6 17v-3a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v3"/></svg>',
	'environment'       => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="4" width="20" height="6" rx="2"/><rect x="2" y="14" width="20" height="6" rx="2"/><circle cx="6" cy="7" r="1"/><circle cx="6" cy="17" r="1"/></svg>',
	'frontend'          => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg>',
	'media'             => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="8.5" cy="9.5" r="1.5"/><path d="m21 15-5-5L5 20"/></svg>',
	'pagespeed'         => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 14l4-4"/><path d="M3.34 19a10 10 0 1 1 17.32 0"/></svg>',
	'tools'             => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>',
);

$dtseo_total_active = ( $dtseo_summary['seo']['active'] ?? 0 ) + $dtseo_summary['environment']['active'] + $dtseo_summary['frontend']['active'] + $dtseo_summary['media']['active'];
$dtseo_total_all    = ( $dtseo_summary['seo']['total'] ?? 0 ) + $dtseo_summary['environment']['total'] + $dtseo_summary['frontend']['total'] + $dtseo_summary['media']['total'];
?>
<div class="wrap dtseo-wrap">
	<header class="dtseo-header">
		<div class="dtseo-brand">
			<img
				class="dtseo-brand-logo"
				src="<?php echo esc_url( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_URL . 'admin/images/logo.png' ); ?>"
				alt="<?php esc_attr_e( 'Digitaluna Technical SEO Assistant Logo', 'digitaluna-technical-seo-assistant' ); ?>"
				width="46"
				height="46"
			>
			<div class="dtseo-brand-meta">
				<div class="dtseo-brand-title-row">
					<h1 class="dtseo-brand-title"><?php esc_html_e( 'Digitaluna Technical SEO Assistant', 'digitaluna-technical-seo-assistant' ); ?></h1>
					<span class="dtseo-version-tag">v<?php echo esc_html( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_VERSION ); ?></span>
				</div>
				<p class="dtseo-brand-subtitle"><?php esc_html_e( 'Technical SEO, XML Sitemaps, Core Web Vitals & Performance Suite', 'digitaluna-technical-seo-assistant' ); ?></p>
			</div>
		</div>

		<div class="dtseo-header-actions">
			<div class="dtseo-header-stat" title="<?php esc_attr_e( 'Active optimizations across SEO, Environment, Frontend, and Media', 'digitaluna-technical-seo-assistant' ); ?>">
				<span class="dtseo-header-stat-label"><?php esc_html_e( 'Active', 'digitaluna-technical-seo-assistant' ); ?></span>
				<strong class="dtseo-header-stat-value" id="dtseo-header-stat-value"><?php echo esc_html( $dtseo_total_active . '/' . $dtseo_total_all ); ?></strong>
			</div>
			<button type="button" class="dtseo-btn dtseo-btn-secondary" id="dtseo-clear-assets-top">
				<?php esc_html_e( 'Clear Minified CSS', 'digitaluna-technical-seo-assistant' ); ?>
				<span class="dtseo-chip" id="dtseo-assets-size-chip"><?php echo esc_html( (string) $dtseo_assets['formatted'] ); ?></span>
			</button>
		</div>
	</header>

	<div class="dtseo-toast-region" id="dtseo-toast-region" role="status" aria-live="polite"></div>

	<?php
	if ( function_exists( 'settings_errors' ) ) {
		settings_errors( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY );
	}
	?>

	<?php if ( 'imported' === $dtseo_notice_code ) : ?>
		<div class="dtseo-inline-alert dtseo-inline-alert--success">
			<?php esc_html_e( 'Settings imported successfully.', 'digitaluna-technical-seo-assistant' ); ?>
		</div>
	<?php elseif ( 'import_failed' === $dtseo_notice_code ) : ?>
		<div class="dtseo-inline-alert dtseo-inline-alert--error">
			<?php esc_html_e( 'Import failed. Please provide a valid Digitaluna Technical SEO Assistant JSON export.', 'digitaluna-technical-seo-assistant' ); ?>
		</div>
	<?php elseif ( 'reset' === $dtseo_notice_code ) : ?>
		<div class="dtseo-inline-alert dtseo-inline-alert--info">
			<?php esc_html_e( 'All settings have been reset to defaults and generated files cleared.', 'digitaluna-technical-seo-assistant' ); ?>
		</div>
	<?php elseif ( 'gsc_connected' === $dtseo_notice_code ) : ?>
		<div class="dtseo-inline-alert dtseo-inline-alert--success">
			<?php esc_html_e( 'Google Search Console connected successfully via OAuth 2.0.', 'digitaluna-technical-seo-assistant' ); ?>
		</div>
	<?php elseif ( 'gsc_disconnected' === $dtseo_notice_code ) : ?>
		<div class="dtseo-inline-alert dtseo-inline-alert--info">
			<?php esc_html_e( 'Google Search Console OAuth connection removed.', 'digitaluna-technical-seo-assistant' ); ?>
		</div>
	<?php elseif ( 'gsc_missing_creds' === $dtseo_notice_code ) : ?>
		<div class="dtseo-inline-alert dtseo-inline-alert--error">
			<?php esc_html_e( 'Please enter and save your Google OAuth Client ID and Client Secret first before connecting.', 'digitaluna-technical-seo-assistant' ); ?>
		</div>
	<?php elseif ( 'gsc_auth_failed' === $dtseo_notice_code ) : ?>
		<div class="dtseo-inline-alert dtseo-inline-alert--error">
			<?php esc_html_e( 'Google OAuth authorization failed. Double-check your Client ID, Secret, and Authorized Redirect URI.', 'digitaluna-technical-seo-assistant' ); ?>
		</div>
	<?php endif; ?>

	<div class="dtseo-shell">
		<nav class="dtseo-nav" aria-label="<?php esc_attr_e( 'Digitaluna Technical SEO Assistant Sections', 'digitaluna-technical-seo-assistant' ); ?>">
			<ul class="dtseo-nav-list">
				<?php foreach ( $dtseo_tabs as $dtseo_slug => $dtseo_label ) : ?>
					<?php
					$dtseo_url       = add_query_arg(
						array(
							'page' => \Digitaluna_Technical_SEO_Assistant\Admin::MENU_SLUG,
							'tab'  => $dtseo_slug,
						),
						admin_url( 'admin.php' )
					);
					$dtseo_is_active = ( $dtseo_active_tab === $dtseo_slug );
					?>
					<li>
						<a
							href="<?php echo esc_url( $dtseo_url ); ?>"
							class="dtseo-nav-link<?php echo $dtseo_is_active ? ' is-active' : ''; ?>"
							<?php echo $dtseo_is_active ? 'aria-current="page"' : ''; ?>
						>
							<span class="dtseo-nav-icon">
								<?php
								echo wp_kses(
									$dtseo_tab_icons[ $dtseo_slug ] ?? '',
									array(
										'svg'      => array(
											'viewbox'         => true,
											'fill'            => true,
											'stroke'          => true,
											'stroke-width'    => true,
											'stroke-linecap'  => true,
											'stroke-linejoin' => true,
											'aria-hidden'     => true,
										),
										'rect'     => array(
											'x'      => true,
											'y'      => true,
											'width'  => true,
											'height' => true,
											'rx'     => true,
										),
										'circle'   => array(
											'cx' => true,
											'cy' => true,
											'r'  => true,
										),
										'polyline' => array(
											'points' => true,
										),
										'path'     => array(
											'd' => true,
										),
									)
								);
								?>
							</span>
							<span><?php echo esc_html( $dtseo_label ); ?></span>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
		</nav>

		<main class="dtseo-main" tabindex="-1">
			<?php
			$dtseo_view_file = DIGITALUNA_TECHNICAL_SEO_ASSISTANT_DIR . 'admin/views/tab-' . $dtseo_active_tab . '.php';
			if ( is_readable( $dtseo_view_file ) ) {
				$dtseo_render_tab = include $dtseo_view_file;
				if ( is_callable( $dtseo_render_tab ) ) {
					$dtseo_render_tab( $dtseo_opts, $dtseo_summary, $dtseo_assets );
				}
			}
			?>
		</main>
	</div>
</div>
<?php
};
