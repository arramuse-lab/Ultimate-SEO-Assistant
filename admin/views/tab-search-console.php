<?php
/**
 * Connect Your Site to Google Search Console & Webmaster Tools tab template.
 *
 * @package Ultimate_SEO_Assistant
 *
 * @var array<string, mixed> $useoa_opts
 */

defined( 'ABSPATH' ) || exit;

return static function ( $useoa_opts ) {
$useoa_gsc_verified  = ! empty( $useoa_opts['gsc_verification_code'] );
$useoa_gsc_connected = \Ultimate_SEO_Assistant\Search_Console::is_oauth_connected();
$useoa_redirect_uri  = \Ultimate_SEO_Assistant\Search_Console::get_redirect_uri();
$useoa_property_url  = \Ultimate_SEO_Assistant\Search_Console::get_property_url();
$useoa_gsc_stats     = get_option( \Ultimate_SEO_Assistant\Search_Console::STATS_OPTION, array() );
$useoa_gsc_console   = 'https://search.google.com/search-console?resource_id=' . rawurlencode( $useoa_property_url );
$useoa_gsc_sitemaps  = 'https://search.google.com/search-console/sitemaps?resource_id=' . rawurlencode( $useoa_property_url );
?>

<section class="useoa-section">
	<div class="useoa-section-header">
		<h2><?php esc_html_e( 'Connect Your Site to Google Search Console', 'ultimate-seo-assistant' ); ?></h2>
		<p class="useoa-muted"><?php esc_html_e( 'Verify site ownership via HTML meta tag in seconds, submit your XML sitemap, and optionally connect Google Search Console directly via OAuth 2.0 (zero third-party proxy servers).', 'ultimate-seo-assistant' ); ?></p>
	</div>

	<form method="post" action="options.php" class="useoa-form">
		<?php settings_fields( 'ultimate_seo_assistant_settings_group' ); ?>
		<input type="hidden" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[_active_tab]" value="search-console">

		<article class="useoa-card">
			<div class="useoa-card-head">
				<h3><?php esc_html_e( '1. Google Search Console HTML Verification (Quick Connect)', 'ultimate-seo-assistant' ); ?></h3>
				<?php if ( $useoa_gsc_verified ) : ?>
					<span class="useoa-badge useoa-badge--ok"><?php esc_html_e( 'Verification Tag Active', 'ultimate-seo-assistant' ); ?></span>
				<?php else : ?>
					<span class="useoa-badge useoa-badge--neutral"><?php esc_html_e( 'Not Verified Yet', 'ultimate-seo-assistant' ); ?></span>
				<?php endif; ?>
			</div>

			<p class="useoa-muted useoa-mb-12">
				<?php esc_html_e( 'In Google Search Console, choose URL Prefix → HTML Tag and paste either the full <meta> tag or just the verification code below. Ultimate SEO Assistant extracts the clean token and outputs it in your homepage <head>.', 'ultimate-seo-assistant' ); ?>
			</p>

			<div class="useoa-field useoa-mb-16">
				<label for="useoa_gsc_verification_code"><?php esc_html_e( 'Google Verification Code (google-site-verification)', 'ultimate-seo-assistant' ); ?></label>
				<input
					type="text"
					id="useoa_gsc_verification_code"
					name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[gsc_verification_code]"
					value="<?php echo esc_attr( (string) $useoa_opts['gsc_verification_code'] ); ?>"
					class="useoa-input useoa-code"
					placeholder='Paste code or <meta name="google-site-verification" content="..." />'
				>
			</div>

			<div class="useoa-hero-links">
				<a href="<?php echo esc_url( $useoa_gsc_console ); ?>" target="_blank" rel="noopener noreferrer" class="useoa-btn useoa-btn-secondary">
					<?php esc_html_e( 'Open Google Search Console', 'ultimate-seo-assistant' ); ?> &nearr;
				</a>
				<a href="<?php echo esc_url( $useoa_gsc_sitemaps ); ?>" target="_blank" rel="noopener noreferrer" class="useoa-btn useoa-btn-secondary">
					<?php esc_html_e( 'Submit Sitemap in GSC', 'ultimate-seo-assistant' ); ?> &nearr;
				</a>
			</div>
		</article>

		<article class="useoa-card">
			<div class="useoa-card-head">
				<h3><?php esc_html_e( '2. Additional Webmaster Verification Tags (Optional)', 'ultimate-seo-assistant' ); ?></h3>
			</div>
			<div class="useoa-grid-2">
				<div class="useoa-field">
					<label for="useoa_bing_verification_code"><?php esc_html_e( 'Bing Webmaster Tools (msvalidate.01)', 'ultimate-seo-assistant' ); ?></label>
					<input type="text" id="useoa_bing_verification_code" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[bing_verification_code]" value="<?php echo esc_attr( (string) $useoa_opts['bing_verification_code'] ); ?>" class="useoa-input useoa-code">
				</div>
				<div class="useoa-field">
					<label for="useoa_yandex_verification_code"><?php esc_html_e( 'Yandex Webmaster (yandex-verification)', 'ultimate-seo-assistant' ); ?></label>
					<input type="text" id="useoa_yandex_verification_code" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[yandex_verification_code]" value="<?php echo esc_attr( (string) $useoa_opts['yandex_verification_code'] ); ?>" class="useoa-input useoa-code">
				</div>
				<div class="useoa-field">
					<label for="useoa_pinterest_verification_code"><?php esc_html_e( 'Pinterest Verification (p:domain_verify)', 'ultimate-seo-assistant' ); ?></label>
					<input type="text" id="useoa_pinterest_verification_code" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[pinterest_verification_code]" value="<?php echo esc_attr( (string) $useoa_opts['pinterest_verification_code'] ); ?>" class="useoa-input useoa-code">
				</div>
				<div class="useoa-field">
					<label for="useoa_baidu_verification_code"><?php esc_html_e( 'Baidu Webmaster (baidu-site-verification)', 'ultimate-seo-assistant' ); ?></label>
					<input type="text" id="useoa_baidu_verification_code" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[baidu_verification_code]" value="<?php echo esc_attr( (string) $useoa_opts['baidu_verification_code'] ); ?>" class="useoa-input useoa-code">
				</div>
			</div>
		</article>

		<article class="useoa-card">
			<div class="useoa-card-head">
				<h3><?php esc_html_e( '3. Direct Google Search Console OAuth 2.0 API (Optional)', 'ultimate-seo-assistant' ); ?></h3>
				<?php if ( $useoa_gsc_connected ) : ?>
					<span class="useoa-badge useoa-badge--ok"><?php esc_html_e( 'OAuth Connected', 'ultimate-seo-assistant' ); ?></span>
				<?php else : ?>
					<span class="useoa-badge useoa-badge--neutral"><?php esc_html_e( 'Disconnected', 'ultimate-seo-assistant' ); ?></span>
				<?php endif; ?>
			</div>

			<p class="useoa-muted useoa-mb-12">
				<?php esc_html_e( 'Connect directly using your own Google Cloud OAuth 2.0 Web Application credentials (enable Google Search Console API). Enables 1-click XML Sitemap submission and on-demand 28-day Clicks/Impressions analytics right inside WordPress.', 'ultimate-seo-assistant' ); ?>
			</p>

			<div class="useoa-field useoa-mb-12">
				<label for="useoa_gsc_redirect_uri"><?php esc_html_e( 'Authorized Redirect URI (add this to your Google Cloud OAuth Client)', 'ultimate-seo-assistant' ); ?></label>
				<div class="useoa-copy-row">
					<input type="text" id="useoa_gsc_redirect_uri" readonly value="<?php echo esc_attr( $useoa_redirect_uri ); ?>" class="useoa-input useoa-code">
					<button type="button" class="useoa-btn useoa-btn-secondary useoa-copy-btn" data-copy-target="useoa_gsc_redirect_uri">
						<?php esc_html_e( 'Copy', 'ultimate-seo-assistant' ); ?>
					</button>
				</div>
			</div>

			<div class="useoa-grid-3">
				<div class="useoa-field">
					<label for="useoa_gsc_client_id"><?php esc_html_e( 'Google OAuth Client ID', 'ultimate-seo-assistant' ); ?></label>
					<input type="text" id="useoa_gsc_client_id" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[gsc_client_id]" value="<?php echo esc_attr( (string) $useoa_opts['gsc_client_id'] ); ?>" class="useoa-input useoa-code" autocomplete="off">
				</div>
				<div class="useoa-field">
					<label for="useoa_gsc_client_secret"><?php esc_html_e( 'Google OAuth Client Secret', 'ultimate-seo-assistant' ); ?></label>
					<input type="password" id="useoa_gsc_client_secret" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[gsc_client_secret]" value="<?php echo esc_attr( (string) $useoa_opts['gsc_client_secret'] ); ?>" class="useoa-input useoa-code" autocomplete="off">
				</div>
				<div class="useoa-field">
					<label for="useoa_gsc_property_url"><?php esc_html_e( 'GSC Property URL (or sc-domain:example.com)', 'ultimate-seo-assistant' ); ?></label>
					<input type="text" id="useoa_gsc_property_url" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[gsc_property_url]" value="<?php echo esc_attr( (string) $useoa_opts['gsc_property_url'] ); ?>" class="useoa-input useoa-code" placeholder="<?php echo esc_attr( trailingslashit( home_url( '/' ) ) ); ?>">
				</div>
			</div>
		</article>

		<div class="useoa-form-footer useoa-mb-16">
			<button type="submit" class="useoa-btn useoa-btn-primary">
				<?php esc_html_e( 'Save Search Console Settings', 'ultimate-seo-assistant' ); ?>
			</button>
		</div>
	</form>

	<article class="useoa-card">
		<div class="useoa-card-head">
			<h3><?php esc_html_e( 'Google Search Console Connection & Live Actions', 'ultimate-seo-assistant' ); ?></h3>
		</div>

		<div class="useoa-hero-links">
			<?php if ( ! $useoa_gsc_connected ) : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="ultimate_seo_assistant_gsc_connect">
					<?php wp_nonce_field( 'ultimate_seo_assistant_gsc_connect_action', 'ultimate_seo_assistant_gsc_connect_nonce' ); ?>
					<button type="submit" class="useoa-btn useoa-btn-primary">
						<?php esc_html_e( 'Connect to Google Search Console', 'ultimate-seo-assistant' ); ?>
					</button>
				</form>
			<?php else : ?>
				<button type="button" class="useoa-btn useoa-btn-primary" id="useoa-gsc-submit-sitemap">
					<?php esc_html_e( 'Submit Sitemap Now', 'ultimate-seo-assistant' ); ?>
				</button>
				<button type="button" class="useoa-btn useoa-btn-secondary" id="useoa-gsc-fetch-stats">
					<?php esc_html_e( 'Refresh 28-Day Search Performance', 'ultimate-seo-assistant' ); ?>
				</button>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="ultimate_seo_assistant_gsc_disconnect">
					<?php wp_nonce_field( 'ultimate_seo_assistant_gsc_disconnect_action', 'ultimate_seo_assistant_gsc_disconnect_nonce' ); ?>
					<button type="submit" class="useoa-btn useoa-btn-danger">
						<?php esc_html_e( 'Disconnect', 'ultimate-seo-assistant' ); ?>
					</button>
				</form>
			<?php endif; ?>
		</div>

		<div id="useoa-gsc-stats-panel" class="useoa-mt-16">
			<?php if ( is_array( $useoa_gsc_stats ) && ! empty( $useoa_gsc_stats['fetched_at'] ) ) : ?>
				<p class="useoa-muted useoa-mb-12">
					<?php
					printf(
						/* translators: 1: date range, 2: timestamp */
						esc_html__( 'Period: %1$s (updated %2$s)', 'ultimate-seo-assistant' ),
						esc_html( (string) ( $useoa_gsc_stats['period'] ?? '' ) ),
						esc_html( (string) ( $useoa_gsc_stats['fetched_at'] ?? '' ) )
					);
					?>
				</p>
				<div class="useoa-cwv-grid" style="grid-template-columns:repeat(4,minmax(0,1fr));">
					<div class="useoa-cwv-tile useoa-cwv-tile--good"><span class="useoa-cwv-label"><?php esc_html_e( 'Total Clicks', 'ultimate-seo-assistant' ); ?></span><strong class="useoa-cwv-val"><?php echo esc_html( (string) ( $useoa_gsc_stats['clicks'] ?? 0 ) ); ?></strong></div>
					<div class="useoa-cwv-tile useoa-cwv-tile--good"><span class="useoa-cwv-label"><?php esc_html_e( 'Impressions', 'ultimate-seo-assistant' ); ?></span><strong class="useoa-cwv-val"><?php echo esc_html( (string) ( $useoa_gsc_stats['impressions'] ?? 0 ) ); ?></strong></div>
					<div class="useoa-cwv-tile"><span class="useoa-cwv-label"><?php esc_html_e( 'Average CTR', 'ultimate-seo-assistant' ); ?></span><strong class="useoa-cwv-val"><?php echo esc_html( (string) ( $useoa_gsc_stats['ctr'] ?? '0%' ) ); ?></strong></div>
					<div class="useoa-cwv-tile"><span class="useoa-cwv-label"><?php esc_html_e( 'Avg. Position', 'ultimate-seo-assistant' ); ?></span><strong class="useoa-cwv-val"><?php echo esc_html( (string) ( $useoa_gsc_stats['position'] ?? 0 ) ); ?></strong></div>
				</div>
				<?php if ( ! empty( $useoa_gsc_stats['queries'] ) && is_array( $useoa_gsc_stats['queries'] ) ) : ?>
					<div class="useoa-table-wrap useoa-mt-16">
						<table class="useoa-table">
							<thead>
								<tr>
									<th><?php esc_html_e( 'Top Query', 'ultimate-seo-assistant' ); ?></th>
									<th><?php esc_html_e( 'Clicks', 'ultimate-seo-assistant' ); ?></th>
									<th><?php esc_html_e( 'Impressions', 'ultimate-seo-assistant' ); ?></th>
									<th><?php esc_html_e( 'CTR', 'ultimate-seo-assistant' ); ?></th>
									<th><?php esc_html_e( 'Position', 'ultimate-seo-assistant' ); ?></th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ( $useoa_gsc_stats['queries'] as $useoa_q ) : ?>
									<tr>
										<td><?php echo esc_html( (string) ( $useoa_q['query'] ?? '' ) ); ?></td>
										<td><?php echo esc_html( (string) ( $useoa_q['clicks'] ?? 0 ) ); ?></td>
										<td><?php echo esc_html( (string) ( $useoa_q['impressions'] ?? 0 ) ); ?></td>
										<td><?php echo esc_html( (string) ( $useoa_q['ctr'] ?? '0%' ) ); ?></td>
										<td><?php echo esc_html( (string) ( $useoa_q['position'] ?? 0 ) ); ?></td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				<?php endif; ?>
			<?php endif; ?>
		</div>
	</article>
</section>
<?php
};
