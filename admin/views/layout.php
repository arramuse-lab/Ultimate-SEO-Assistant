<?php
/**
 * Main Ultimate SEO Assistant admin layout shell.
 *
 * @package Ultimate_SEO_Assistant
 *
 * @var array<string, string> $useoa_tabs
 * @var string                $useoa_active_tab
 * @var array<string, mixed>  $useoa_opts
 * @var array<string, array>  $useoa_summary
 * @var array<string, mixed>  $useoa_assets
 * @var string                $useoa_notice_code
 */

defined( 'ABSPATH' ) || exit;

return static function ( $useoa_tabs, $useoa_active_tab, $useoa_opts, $useoa_summary, $useoa_assets, $useoa_notice_code ) {
$useoa_tab_icons = array(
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

$useoa_total_active = ( $useoa_summary['seo']['active'] ?? 0 ) + $useoa_summary['environment']['active'] + $useoa_summary['frontend']['active'] + $useoa_summary['media']['active'];
$useoa_total_all    = ( $useoa_summary['seo']['total'] ?? 0 ) + $useoa_summary['environment']['total'] + $useoa_summary['frontend']['total'] + $useoa_summary['media']['total'];
?>
<div class="wrap useoa-wrap">
	<header class="useoa-header">
		<div class="useoa-brand">
			<img
				class="useoa-brand-logo"
				src="<?php echo esc_url( ULTIMATE_SEO_ASSISTANT_URL . 'admin/images/logo.png' ); ?>"
				alt="<?php esc_attr_e( 'Ultimate SEO Assistant Logo', 'ultimate-seo-assistant' ); ?>"
				width="46"
				height="46"
			>
			<div class="useoa-brand-meta">
				<div class="useoa-brand-title-row">
					<h1 class="useoa-brand-title"><?php esc_html_e( 'Ultimate SEO Assistant', 'ultimate-seo-assistant' ); ?></h1>
					<span class="useoa-version-tag">v<?php echo esc_html( ULTIMATE_SEO_ASSISTANT_VERSION ); ?></span>
				</div>
				<p class="useoa-brand-subtitle"><?php esc_html_e( 'Technical SEO, XML Sitemaps, Core Web Vitals & Performance Suite', 'ultimate-seo-assistant' ); ?></p>
			</div>
		</div>

		<div class="useoa-header-actions">
			<div class="useoa-header-stat" title="<?php esc_attr_e( 'Active optimizations across SEO, Environment, Frontend, and Media', 'ultimate-seo-assistant' ); ?>">
				<span class="useoa-header-stat-label"><?php esc_html_e( 'Active', 'ultimate-seo-assistant' ); ?></span>
				<strong class="useoa-header-stat-value"><?php echo esc_html( $useoa_total_active . '/' . $useoa_total_all ); ?></strong>
			</div>
			<button type="button" class="useoa-btn useoa-btn-secondary" id="useoa-clear-assets-top">
				<?php esc_html_e( 'Clear Minified CSS', 'ultimate-seo-assistant' ); ?>
				<span class="useoa-chip" id="useoa-assets-size-chip"><?php echo esc_html( (string) $useoa_assets['formatted'] ); ?></span>
			</button>
		</div>
	</header>

	<div class="useoa-toast-region" id="useoa-toast-region" role="status" aria-live="polite"></div>

	<?php
	if ( function_exists( 'settings_errors' ) ) {
		settings_errors( ULTIMATE_SEO_ASSISTANT_OPTION_KEY );
	}
	?>

	<?php if ( 'imported' === $useoa_notice_code ) : ?>
		<div class="useoa-inline-alert useoa-inline-alert--success">
			<?php esc_html_e( 'Settings imported successfully.', 'ultimate-seo-assistant' ); ?>
		</div>
	<?php elseif ( 'import_failed' === $useoa_notice_code ) : ?>
		<div class="useoa-inline-alert useoa-inline-alert--error">
			<?php esc_html_e( 'Import failed. Please provide a valid Ultimate SEO Assistant JSON export.', 'ultimate-seo-assistant' ); ?>
		</div>
	<?php elseif ( 'reset' === $useoa_notice_code ) : ?>
		<div class="useoa-inline-alert useoa-inline-alert--info">
			<?php esc_html_e( 'All settings have been reset to defaults and generated files cleared.', 'ultimate-seo-assistant' ); ?>
		</div>
	<?php elseif ( 'gsc_connected' === $useoa_notice_code ) : ?>
		<div class="useoa-inline-alert useoa-inline-alert--success">
			<?php esc_html_e( 'Google Search Console connected successfully via OAuth 2.0.', 'ultimate-seo-assistant' ); ?>
		</div>
	<?php elseif ( 'gsc_disconnected' === $useoa_notice_code ) : ?>
		<div class="useoa-inline-alert useoa-inline-alert--info">
			<?php esc_html_e( 'Google Search Console OAuth connection removed.', 'ultimate-seo-assistant' ); ?>
		</div>
	<?php elseif ( 'gsc_missing_creds' === $useoa_notice_code ) : ?>
		<div class="useoa-inline-alert useoa-inline-alert--error">
			<?php esc_html_e( 'Please enter and save your Google OAuth Client ID and Client Secret first before connecting.', 'ultimate-seo-assistant' ); ?>
		</div>
	<?php elseif ( 'gsc_auth_failed' === $useoa_notice_code ) : ?>
		<div class="useoa-inline-alert useoa-inline-alert--error">
			<?php esc_html_e( 'Google OAuth authorization failed. Double-check your Client ID, Secret, and Authorized Redirect URI.', 'ultimate-seo-assistant' ); ?>
		</div>
	<?php endif; ?>

	<div class="useoa-shell">
		<nav class="useoa-nav" aria-label="<?php esc_attr_e( 'Ultimate SEO Assistant Sections', 'ultimate-seo-assistant' ); ?>">
			<ul class="useoa-nav-list">
				<?php foreach ( $useoa_tabs as $useoa_slug => $useoa_label ) : ?>
					<?php
					$useoa_url       = add_query_arg(
						array(
							'page' => \Ultimate_SEO_Assistant\Admin::MENU_SLUG,
							'tab'  => $useoa_slug,
						),
						admin_url( 'admin.php' )
					);
					$useoa_is_active = ( $useoa_active_tab === $useoa_slug );
					?>
					<li>
						<a
							href="<?php echo esc_url( $useoa_url ); ?>"
							class="useoa-nav-link<?php echo $useoa_is_active ? ' is-active' : ''; ?>"
							<?php echo $useoa_is_active ? 'aria-current="page"' : ''; ?>
						>
							<span class="useoa-nav-icon">
								<?php
								echo wp_kses(
									$useoa_tab_icons[ $useoa_slug ] ?? '',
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
							<span><?php echo esc_html( $useoa_label ); ?></span>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
		</nav>

		<main class="useoa-main" tabindex="-1">
			<?php
			$useoa_view_file = ULTIMATE_SEO_ASSISTANT_DIR . 'admin/views/tab-' . $useoa_active_tab . '.php';
			if ( is_readable( $useoa_view_file ) ) {
				$useoa_render_tab = include $useoa_view_file;
				if ( is_callable( $useoa_render_tab ) ) {
					$useoa_render_tab( $useoa_opts, $useoa_summary, $useoa_assets );
				}
			}
			?>
		</main>
	</div>
</div>
<?php
};
