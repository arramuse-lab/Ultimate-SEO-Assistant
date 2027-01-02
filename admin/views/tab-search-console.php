<?php
/**
 * Connect Your Site to Google Search Console & Webmaster Tools tab template.
 *
 * @package Digitaluna_Technical_SEO_Assistant
 *
 * @var array<string, mixed> $dtseo_opts
 */

defined( 'ABSPATH' ) || exit;

return static function ( $dtseo_opts ) {
$dtseo_gsc_verified      = ! empty( $dtseo_opts['gsc_verification_code'] );
$dtseo_gsc_connected     = \Digitaluna_Technical_SEO_Assistant\Search_Console::is_oauth_connected();
$dtseo_redirect_uri      = \Digitaluna_Technical_SEO_Assistant\Search_Console::get_redirect_uri();
$dtseo_property_url      = \Digitaluna_Technical_SEO_Assistant\Search_Console::get_property_url();
$dtseo_gsc_stats         = get_option( \Digitaluna_Technical_SEO_Assistant\Search_Console::STATS_OPTION, array() );
$dtseo_gsc_console       = 'https://search.google.com/search-console?resource_id=' . rawurlencode( $dtseo_property_url );
$dtseo_gsc_sitemaps      = 'https://search.google.com/search-console/sitemaps?resource_id=' . rawurlencode( $dtseo_property_url );
$dtseo_robots_enabled    = ! empty( $dtseo_opts['robots_txt_enabled'] );
$dtseo_blog_public       = (string) get_option( 'blog_public', '1' );
$dtseo_robots_preview    = '0' === $dtseo_blog_public
	? "User-agent: *\nDisallow: /"
	: rtrim( \Digitaluna_Technical_SEO_Assistant\Search_Console::build_robots_txt(), "\n" );
$dtseo_robots_snippet    = \Digitaluna_Technical_SEO_Assistant\Search_Console::get_standalone_robots_snippet();
$dtseo_physical_robots   = \Digitaluna_Technical_SEO_Assistant\Search_Console::has_physical_robots_txt();
$dtseo_robots_public_url = rtrim( (string) home_url( '/' ), '/' ) . '/robots.txt';
?>

<section class="dtseo-section">
	<div class="dtseo-section-header">
		<h2><?php esc_html_e( 'Connect Your Site to Google Search Console', 'digitaluna-technical-seo-assistant' ); ?></h2>
		<p class="dtseo-muted"><?php esc_html_e( 'Verify site ownership via HTML meta tag in seconds, submit your XML sitemap, configure dynamic robots.txt rules, and optionally connect Google Search Console directly via OAuth 2.0 (zero third-party proxy servers).', 'digitaluna-technical-seo-assistant' ); ?></p>
	</div>

	<form method="post" action="options.php" class="dtseo-form">
		<?php settings_fields( 'digitaluna_technical_seo_assistant_settings_group' ); ?>
		<input type="hidden" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[_active_tab]" value="search-console">

		<article class="dtseo-card">
			<div class="dtseo-card-head">
				<h3><?php esc_html_e( '1. Google Search Console HTML Verification (Quick Connect)', 'digitaluna-technical-seo-assistant' ); ?></h3>
				<?php if ( $dtseo_gsc_verified ) : ?>
					<span class="dtseo-badge dtseo-badge--ok"><?php esc_html_e( 'Verification Tag Active', 'digitaluna-technical-seo-assistant' ); ?></span>
				<?php else : ?>
					<span class="dtseo-badge dtseo-badge--neutral"><?php esc_html_e( 'Not Verified Yet', 'digitaluna-technical-seo-assistant' ); ?></span>
				<?php endif; ?>
			</div>

			<p class="dtseo-muted dtseo-mb-12">
				<?php esc_html_e( 'In Google Search Console, choose URL Prefix → HTML Tag and paste either the full <meta> tag or just the verification code below. Digitaluna Technical SEO Assistant extracts the clean token and outputs it in your homepage <head>.', 'digitaluna-technical-seo-assistant' ); ?>
			</p>

			<div class="dtseo-field dtseo-mb-16">
				<label for="dtseo_gsc_verification_code"><?php esc_html_e( 'Google Verification Code (google-site-verification)', 'digitaluna-technical-seo-assistant' ); ?></label>
				<input
					type="text"
					id="dtseo_gsc_verification_code"
					name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[gsc_verification_code]"
					value="<?php echo esc_attr( (string) $dtseo_opts['gsc_verification_code'] ); ?>"
					class="dtseo-input dtseo-code"
					placeholder='Paste code or <meta name="google-site-verification" content="..." />'
				>
			</div>

			<div class="dtseo-hero-links">
				<a href="<?php echo esc_url( $dtseo_gsc_console ); ?>" target="_blank" rel="noopener noreferrer" class="dtseo-btn dtseo-btn-secondary">
					<?php esc_html_e( 'Open Google Search Console', 'digitaluna-technical-seo-assistant' ); ?> &nearr;
				</a>
				<a href="<?php echo esc_url( $dtseo_gsc_sitemaps ); ?>" target="_blank" rel="noopener noreferrer" class="dtseo-btn dtseo-btn-secondary">
					<?php esc_html_e( 'Submit Sitemap in GSC', 'digitaluna-technical-seo-assistant' ); ?> &nearr;
				</a>
			</div>
		</article>

		<article class="dtseo-card">
			<div class="dtseo-card-head">
				<h3><?php esc_html_e( '2. Additional Webmaster Verification Tags (Optional)', 'digitaluna-technical-seo-assistant' ); ?></h3>
			</div>
			<div class="dtseo-grid-2">
				<div class="dtseo-field">
					<label for="dtseo_bing_verification_code"><?php esc_html_e( 'Bing Webmaster Tools (msvalidate.01)', 'digitaluna-technical-seo-assistant' ); ?></label>
					<input type="text" id="dtseo_bing_verification_code" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[bing_verification_code]" value="<?php echo esc_attr( (string) $dtseo_opts['bing_verification_code'] ); ?>" class="dtseo-input dtseo-code">
				</div>
				<div class="dtseo-field">
					<label for="dtseo_yandex_verification_code"><?php esc_html_e( 'Yandex Webmaster (yandex-verification)', 'digitaluna-technical-seo-assistant' ); ?></label>
					<input type="text" id="dtseo_yandex_verification_code" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[yandex_verification_code]" value="<?php echo esc_attr( (string) $dtseo_opts['yandex_verification_code'] ); ?>" class="dtseo-input dtseo-code">
				</div>
				<div class="dtseo-field">
					<label for="dtseo_pinterest_verification_code"><?php esc_html_e( 'Pinterest Verification (p:domain_verify)', 'digitaluna-technical-seo-assistant' ); ?></label>
					<input type="text" id="dtseo_pinterest_verification_code" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[pinterest_verification_code]" value="<?php echo esc_attr( (string) $dtseo_opts['pinterest_verification_code'] ); ?>" class="dtseo-input dtseo-code">
				</div>
				<div class="dtseo-field">
					<label for="dtseo_baidu_verification_code"><?php esc_html_e( 'Baidu Webmaster (baidu-site-verification)', 'digitaluna-technical-seo-assistant' ); ?></label>
					<input type="text" id="dtseo_baidu_verification_code" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[baidu_verification_code]" value="<?php echo esc_attr( (string) $dtseo_opts['baidu_verification_code'] ); ?>" class="dtseo-input dtseo-code">
				</div>
			</div>
		</article>

		<article class="dtseo-card">
			<div class="dtseo-card-head">
				<h3><?php esc_html_e( '3. Direct Google Search Console OAuth 2.0 API (Optional)', 'digitaluna-technical-seo-assistant' ); ?></h3>
				<?php if ( $dtseo_gsc_connected ) : ?>
					<span class="dtseo-badge dtseo-badge--ok"><?php esc_html_e( 'OAuth Connected', 'digitaluna-technical-seo-assistant' ); ?></span>
				<?php else : ?>
					<span class="dtseo-badge dtseo-badge--neutral"><?php esc_html_e( 'Disconnected', 'digitaluna-technical-seo-assistant' ); ?></span>
				<?php endif; ?>
			</div>

			<p class="dtseo-muted dtseo-mb-12">
				<?php esc_html_e( 'Connect directly using your own Google Cloud OAuth 2.0 Web Application credentials (enable Google Search Console API). Enables 1-click XML Sitemap submission and on-demand 28-day Clicks/Impressions analytics right inside WordPress.', 'digitaluna-technical-seo-assistant' ); ?>
			</p>

			<div class="dtseo-field dtseo-mb-12">
				<label for="dtseo_gsc_redirect_uri"><?php esc_html_e( 'Authorized Redirect URI (add this to your Google Cloud OAuth Client)', 'digitaluna-technical-seo-assistant' ); ?></label>
				<div class="dtseo-copy-row">
					<input type="text" id="dtseo_gsc_redirect_uri" readonly value="<?php echo esc_attr( $dtseo_redirect_uri ); ?>" class="dtseo-input dtseo-code">
					<button type="button" class="dtseo-btn dtseo-btn-secondary dtseo-copy-btn" data-copy-target="dtseo_gsc_redirect_uri">
						<?php esc_html_e( 'Copy', 'digitaluna-technical-seo-assistant' ); ?>
					</button>
				</div>
			</div>

			<div class="dtseo-grid-3">
				<div class="dtseo-field">
					<label for="dtseo_gsc_client_id"><?php esc_html_e( 'Google OAuth Client ID', 'digitaluna-technical-seo-assistant' ); ?></label>
					<input type="text" id="dtseo_gsc_client_id" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[gsc_client_id]" value="<?php echo esc_attr( (string) $dtseo_opts['gsc_client_id'] ); ?>" class="dtseo-input dtseo-code" autocomplete="off">
				</div>
				<div class="dtseo-field">
					<label for="dtseo_gsc_client_secret"><?php esc_html_e( 'Google OAuth Client Secret', 'digitaluna-technical-seo-assistant' ); ?></label>
					<input type="password" id="dtseo_gsc_client_secret" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[gsc_client_secret]" value="<?php echo esc_attr( (string) $dtseo_opts['gsc_client_secret'] ); ?>" class="dtseo-input dtseo-code" autocomplete="off">
				</div>
				<div class="dtseo-field">
					<label for="dtseo_gsc_property_url"><?php esc_html_e( 'GSC Property URL (or sc-domain:example.com)', 'digitaluna-technical-seo-assistant' ); ?></label>
					<input type="text" id="dtseo_gsc_property_url" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[gsc_property_url]" value="<?php echo esc_attr( (string) $dtseo_opts['gsc_property_url'] ); ?>" class="dtseo-input dtseo-code" placeholder="<?php echo esc_attr( trailingslashit( home_url( '/' ) ) ); ?>">
				</div>
			</div>
		</article>

		<article class="dtseo-card">
			<div class="dtseo-card-head">
				<h3><?php esc_html_e( '4. Dynamic robots.txt Rules (WordPress robots_txt Filter)', 'digitaluna-technical-seo-assistant' ); ?></h3>
				<?php if ( $dtseo_robots_enabled ) : ?>
					<span class="dtseo-badge dtseo-badge--ok"><?php esc_html_e( 'Active', 'digitaluna-technical-seo-assistant' ); ?></span>
				<?php else : ?>
					<span class="dtseo-badge dtseo-badge--neutral"><?php esc_html_e( 'Default WordPress', 'digitaluna-technical-seo-assistant' ); ?></span>
				<?php endif; ?>
			</div>

			<div class="dtseo-toggle-row dtseo-mb-12">
				<div class="dtseo-toggle-info">
					<label for="dtseo_robots_txt_enabled"><?php esc_html_e( 'Enable Dynamic robots.txt Output', 'digitaluna-technical-seo-assistant' ); ?></label>
					<p><?php esc_html_e( 'Dynamically replaces WordPress default virtual robots.txt using the robots_txt filter with clean crawl rules and automatic domain/protocol detection via home_url() for wp-sitemap.xml and news-sitemap.xml. Automatically respects "Discourage search engines from indexing this site" when enabled.', 'digitaluna-technical-seo-assistant' ); ?></p>
				</div>
				<label class="dtseo-switch">
					<input type="checkbox" id="dtseo_robots_txt_enabled" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[robots_txt_enabled]" value="1" <?php checked( $dtseo_robots_enabled ); ?>>
					<span class="dtseo-switch-track"></span>
				</label>
			</div>

			<?php if ( $dtseo_physical_robots ) : ?>
				<div class="dtseo-inline-alert dtseo-inline-alert--error">
					<?php esc_html_e( 'A physical robots.txt file was detected in your WordPress root directory. Web servers serve static files directly before WordPress runs; remove or rename the physical robots.txt file for dynamic rules to take effect.', 'digitaluna-technical-seo-assistant' ); ?>
				</div>
			<?php endif; ?>

			<?php if ( '0' === $dtseo_blog_public ) : ?>
				<div class="dtseo-inline-alert dtseo-inline-alert--info">
					<?php esc_html_e( 'Search Engine Visibility is currently set to "Discourage search engines from indexing this site" (Settings → Reading). WordPress will serve User-agent: * / Disallow: / until indexing is allowed.', 'digitaluna-technical-seo-assistant' ); ?>
				</div>
			<?php endif; ?>

			<div class="dtseo-field dtseo-mb-12">
				<label for="dtseo_robots_txt_preview"><?php esc_html_e( 'Live robots.txt Output Preview (Auto-Resolved Domain)', 'digitaluna-technical-seo-assistant' ); ?></label>
				<textarea id="dtseo_robots_txt_preview" readonly rows="13" class="dtseo-textarea dtseo-code"><?php echo esc_textarea( $dtseo_robots_preview ); ?></textarea>
			</div>

			<div class="dtseo-hero-links dtseo-mb-12">
				<button type="button" class="dtseo-btn dtseo-btn-secondary dtseo-copy-btn" data-copy-target="dtseo_robots_txt_preview">
					<?php esc_html_e( 'Copy robots.txt Output', 'digitaluna-technical-seo-assistant' ); ?>
				</button>
				<a href="<?php echo esc_url( $dtseo_robots_public_url ); ?>" target="_blank" rel="noopener noreferrer" class="dtseo-btn dtseo-btn-secondary">
					<?php esc_html_e( 'Open /robots.txt', 'digitaluna-technical-seo-assistant' ); ?> &nearr;
				</a>
			</div>

			<details class="dtseo-code-details">
				<summary><?php esc_html_e( 'Standalone PHP Snippet (Code Snippets / MU-Plugin)', 'digitaluna-technical-seo-assistant' ); ?></summary>
				<div class="dtseo-code-details-body">
					<p class="dtseo-muted dtseo-mb-12">
						<?php esc_html_e( 'Optional: copy this standalone PHP snippet if you prefer running the same dynamic robots_txt filter in Code Snippets (omit the opening <?php tag if your snippet editor adds it automatically) or save it as wp-content/mu-plugins/dynamic-robots-txt.php.', 'digitaluna-technical-seo-assistant' ); ?>
					</p>
					<textarea id="dtseo_robots_txt_snippet" readonly rows="18" class="dtseo-textarea dtseo-code dtseo-mb-12"><?php echo esc_textarea( $dtseo_robots_snippet ); ?></textarea>
					<div>
						<button type="button" class="dtseo-btn dtseo-btn-secondary dtseo-copy-btn" data-copy-target="dtseo_robots_txt_snippet">
							<?php esc_html_e( 'Copy PHP Snippet', 'digitaluna-technical-seo-assistant' ); ?>
						</button>
					</div>
				</div>
			</details>
		</article>

		<div class="dtseo-form-footer dtseo-mb-16">
			<button type="submit" class="dtseo-btn dtseo-btn-primary">
				<?php esc_html_e( 'Save Search Console Settings', 'digitaluna-technical-seo-assistant' ); ?>
			</button>
		</div>
	</form>

	<article class="dtseo-card">
		<div class="dtseo-card-head">
			<h3><?php esc_html_e( 'Google Search Console Connection & Live Actions', 'digitaluna-technical-seo-assistant' ); ?></h3>
		</div>

		<div class="dtseo-hero-links">
			<?php if ( ! $dtseo_gsc_connected ) : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="digitaluna_technical_seo_assistant_gsc_connect">
					<?php wp_nonce_field( 'digitaluna_technical_seo_assistant_gsc_connect_action', 'digitaluna_technical_seo_assistant_gsc_connect_nonce' ); ?>
					<button type="submit" class="dtseo-btn dtseo-btn-primary">
						<?php esc_html_e( 'Connect to Google Search Console', 'digitaluna-technical-seo-assistant' ); ?>
					</button>
				</form>
			<?php else : ?>
				<button type="button" class="dtseo-btn dtseo-btn-primary" id="dtseo-gsc-submit-sitemap">
					<?php esc_html_e( 'Submit Sitemap Now', 'digitaluna-technical-seo-assistant' ); ?>
				</button>
				<button type="button" class="dtseo-btn dtseo-btn-secondary" id="dtseo-gsc-fetch-stats">
					<?php esc_html_e( 'Refresh 28-Day Search Performance', 'digitaluna-technical-seo-assistant' ); ?>
				</button>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="digitaluna_technical_seo_assistant_gsc_disconnect">
					<?php wp_nonce_field( 'digitaluna_technical_seo_assistant_gsc_disconnect_action', 'digitaluna_technical_seo_assistant_gsc_disconnect_nonce' ); ?>
					<button type="submit" class="dtseo-btn dtseo-btn-danger">
						<?php esc_html_e( 'Disconnect', 'digitaluna-technical-seo-assistant' ); ?>
					</button>
				</form>
			<?php endif; ?>
		</div>

		<div id="dtseo-gsc-stats-panel" class="dtseo-mt-16">
			<?php if ( is_array( $dtseo_gsc_stats ) && ! empty( $dtseo_gsc_stats['fetched_at'] ) ) : ?>
				<p class="dtseo-muted dtseo-mb-12">
					<?php
					printf(
						/* translators: 1: date range, 2: timestamp */
						esc_html__( 'Period: %1$s (updated %2$s)', 'digitaluna-technical-seo-assistant' ),
						esc_html( (string) ( $dtseo_gsc_stats['period'] ?? '' ) ),
						esc_html( (string) ( $dtseo_gsc_stats['fetched_at'] ?? '' ) )
					);
					?>
				</p>
				<div class="dtseo-cwv-grid" style="grid-template-columns:repeat(4,minmax(0,1fr));">
					<div class="dtseo-cwv-tile dtseo-cwv-tile--good"><span class="dtseo-cwv-label"><?php esc_html_e( 'Total Clicks', 'digitaluna-technical-seo-assistant' ); ?></span><strong class="dtseo-cwv-val"><?php echo esc_html( (string) ( $dtseo_gsc_stats['clicks'] ?? 0 ) ); ?></strong></div>
					<div class="dtseo-cwv-tile dtseo-cwv-tile--good"><span class="dtseo-cwv-label"><?php esc_html_e( 'Impressions', 'digitaluna-technical-seo-assistant' ); ?></span><strong class="dtseo-cwv-val"><?php echo esc_html( (string) ( $dtseo_gsc_stats['impressions'] ?? 0 ) ); ?></strong></div>
					<div class="dtseo-cwv-tile"><span class="dtseo-cwv-label"><?php esc_html_e( 'Average CTR', 'digitaluna-technical-seo-assistant' ); ?></span><strong class="dtseo-cwv-val"><?php echo esc_html( (string) ( $dtseo_gsc_stats['ctr'] ?? '0%' ) ); ?></strong></div>
					<div class="dtseo-cwv-tile"><span class="dtseo-cwv-label"><?php esc_html_e( 'Avg. Position', 'digitaluna-technical-seo-assistant' ); ?></span><strong class="dtseo-cwv-val"><?php echo esc_html( (string) ( $dtseo_gsc_stats['position'] ?? 0 ) ); ?></strong></div>
				</div>
				<?php if ( ! empty( $dtseo_gsc_stats['queries'] ) && is_array( $dtseo_gsc_stats['queries'] ) ) : ?>
					<div class="dtseo-table-wrap dtseo-mt-16">
						<table class="dtseo-table">
							<thead>
								<tr>
									<th><?php esc_html_e( 'Top Query', 'digitaluna-technical-seo-assistant' ); ?></th>
									<th><?php esc_html_e( 'Clicks', 'digitaluna-technical-seo-assistant' ); ?></th>
									<th><?php esc_html_e( 'Impressions', 'digitaluna-technical-seo-assistant' ); ?></th>
									<th><?php esc_html_e( 'CTR', 'digitaluna-technical-seo-assistant' ); ?></th>
									<th><?php esc_html_e( 'Position', 'digitaluna-technical-seo-assistant' ); ?></th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ( $dtseo_gsc_stats['queries'] as $dtseo_q ) : ?>
									<tr>
										<td><?php echo esc_html( (string) ( $dtseo_q['query'] ?? '' ) ); ?></td>
										<td><?php echo esc_html( (string) ( $dtseo_q['clicks'] ?? 0 ) ); ?></td>
										<td><?php echo esc_html( (string) ( $dtseo_q['impressions'] ?? 0 ) ); ?></td>
										<td><?php echo esc_html( (string) ( $dtseo_q['ctr'] ?? '0%' ) ); ?></td>
										<td><?php echo esc_html( (string) ( $dtseo_q['position'] ?? 0 ) ); ?></td>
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
