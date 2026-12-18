<?php
/**
 * Environment Optimization tab template.
 *
 * @package Digitaluna_Technical_SEO_Assistant
 *
 * @var array<string, mixed> $dtseo_opts
 */

defined( 'ABSPATH' ) || exit;

return static function ( $dtseo_opts ) {
$dtseo_htaccess_writable = \Digitaluna_Technical_SEO_Assistant\Htaccess::is_writable();
$dtseo_db_counts         = \Digitaluna_Technical_SEO_Assistant\Database::get_counts();
$dtseo_last_cleanup      = (string) get_option( 'digitaluna_technical_seo_assistant_last_db_cleanup', '' );

$dtseo_intervals = array(
	0   => __( 'Disabled', 'digitaluna-technical-seo-assistant' ),
	15  => __( 'Every 15s (WP Default Post)', 'digitaluna-technical-seo-assistant' ),
	30  => __( 'Every 30s', 'digitaluna-technical-seo-assistant' ),
	60  => __( 'Every 60s (WP Default Admin)', 'digitaluna-technical-seo-assistant' ),
	90  => __( 'Every 90s', 'digitaluna-technical-seo-assistant' ),
	120 => __( 'Every 120s (Recommended Post)', 'digitaluna-technical-seo-assistant' ),
);

$dtseo_db_task_labels = array(
	'revisions'          => array(
		'opt'   => 'db_delete_revisions',
		'label' => __( 'Delete Post Revisions', 'digitaluna-technical-seo-assistant' ),
	),
	'auto_drafts'        => array(
		'opt'   => 'db_delete_auto_drafts',
		'label' => __( 'Delete Auto-Drafts', 'digitaluna-technical-seo-assistant' ),
	),
	'trashed_posts'      => array(
		'opt'   => 'db_delete_trashed_posts',
		'label' => __( 'Delete Trashed Posts', 'digitaluna-technical-seo-assistant' ),
	),
	'spam_comments'      => array(
		'opt'   => 'db_delete_spam_comments',
		'label' => __( 'Delete Spam Comments', 'digitaluna-technical-seo-assistant' ),
	),
	'trash_comments'     => array(
		'opt'   => 'db_delete_trash_comments',
		'label' => __( 'Delete Trashed Comments', 'digitaluna-technical-seo-assistant' ),
	),
	'expired_transients' => array(
		'opt'   => 'db_delete_expired_transients',
		'label' => __( 'Delete Expired Transients', 'digitaluna-technical-seo-assistant' ),
	),
	'optimize_tables'    => array(
		'opt'   => 'db_optimize_tables',
		'label' => __( 'Optimize Database Tables', 'digitaluna-technical-seo-assistant' ),
	),
);
?>

<form method="post" action="options.php" class="dtseo-form">
	<?php settings_fields( 'digitaluna_technical_seo_assistant_settings_group' ); ?>
	<input type="hidden" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[_active_tab]" value="environment">

	<div class="dtseo-section-header">
		<h2><?php esc_html_e( 'Environment Optimization', 'digitaluna-technical-seo-assistant' ); ?></h2>
		<p class="dtseo-muted"><?php esc_html_e( 'Server compression headers, WordPress Heartbeat control, database maintenance, and HTTPS rules.', 'digitaluna-technical-seo-assistant' ); ?></p>
	</div>

	<article class="dtseo-card">
		<div class="dtseo-card-head">
			<h3><?php esc_html_e( 'Server & Compression Rules (.htaccess)', 'digitaluna-technical-seo-assistant' ); ?></h3>
			<?php if ( ! $dtseo_htaccess_writable ) : ?>
				<span class="dtseo-badge dtseo-badge--warn"><?php esc_html_e( '.htaccess not writable (NGINX or read-only)', 'digitaluna-technical-seo-assistant' ); ?></span>
			<?php endif; ?>
		</div>

		<div class="dtseo-toggle-row">
			<div class="dtseo-toggle-info">
				<label for="dtseo_gzip_compression"><?php esc_html_e( 'GZIP Compression', 'digitaluna-technical-seo-assistant' ); ?></label>
				<p><?php esc_html_e( 'Writes mod_deflate rules to compress HTML, CSS, JavaScript, JSON, SVG, and fonts in transit.', 'digitaluna-technical-seo-assistant' ); ?></p>
			</div>
			<label class="dtseo-switch">
				<input type="checkbox" id="dtseo_gzip_compression" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[gzip_compression]" value="1" <?php checked( ! empty( $dtseo_opts['gzip_compression'] ) ); ?>>
				<span class="dtseo-switch-track"></span>
			</label>
		</div>

		<div class="dtseo-toggle-row">
			<div class="dtseo-toggle-info">
				<label for="dtseo_browser_caching"><?php esc_html_e( 'Browser Caching (Expires, Cache-Control Immutable & ETag)', 'digitaluna-technical-seo-assistant' ); ?></label>
				<p><?php esc_html_e( 'Sets 1-year expiry, Cache-Control immutable headers, and clean ETag rules for static images, fonts, stylesheets, and scripts.', 'digitaluna-technical-seo-assistant' ); ?></p>
			</div>
			<label class="dtseo-switch">
				<input type="checkbox" id="dtseo_browser_caching" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[browser_caching]" value="1" <?php checked( ! empty( $dtseo_opts['browser_caching'] ) ); ?>>
				<span class="dtseo-switch-track"></span>
			</label>
		</div>

		<div class="dtseo-toggle-row">
			<div class="dtseo-toggle-info">
				<label for="dtseo_keep_alive"><?php esc_html_e( 'Enable HTTP Keep-Alive', 'digitaluna-technical-seo-assistant' ); ?></label>
				<p><?php esc_html_e( 'Adds Connection: keep-alive header in .htaccess so browsers reuse TCP connections across multiple asset requests.', 'digitaluna-technical-seo-assistant' ); ?></p>
			</div>
			<label class="dtseo-switch">
				<input type="checkbox" id="dtseo_keep_alive" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[keep_alive]" value="1" <?php checked( ! empty( $dtseo_opts['keep_alive'] ) ); ?>>
				<span class="dtseo-switch-track"></span>
			</label>
		</div>

		<div class="dtseo-toggle-row">
			<div class="dtseo-toggle-info">
				<label for="dtseo_enforce_https"><?php esc_html_e( 'Enforce HTTPS Redirect (301)', 'digitaluna-technical-seo-assistant' ); ?></label>
				<p><?php esc_html_e( 'Adds a 301 HTTP-to-HTTPS redirect rule in .htaccess. Only enable if your SSL certificate is already active.', 'digitaluna-technical-seo-assistant' ); ?></p>
			</div>
			<label class="dtseo-switch">
				<input type="checkbox" id="dtseo_enforce_https" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[enforce_https]" value="1" <?php checked( ! empty( $dtseo_opts['enforce_https'] ) ); ?>>
				<span class="dtseo-switch-track"></span>
			</label>
		</div>

		<div class="dtseo-toggle-row">
			<div class="dtseo-toggle-info">
				<label for="dtseo_fix_insecure_content"><?php esc_html_e( 'Fix Insecure Content (Mixed Content)', 'digitaluna-technical-seo-assistant' ); ?></label>
				<p><?php esc_html_e( 'Automatically upgrades same-domain http:// image, script, stylesheet, and font URLs to https:// in frontend HTML.', 'digitaluna-technical-seo-assistant' ); ?></p>
			</div>
			<label class="dtseo-switch">
				<input type="checkbox" id="dtseo_fix_insecure_content" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[fix_insecure_content]" value="1" <?php checked( ! empty( $dtseo_opts['fix_insecure_content'] ) ); ?>>
				<span class="dtseo-switch-track"></span>
			</label>
		</div>

		<div class="dtseo-toggle-row">
			<div class="dtseo-toggle-info">
				<label for="dtseo_security_headers"><?php esc_html_e( 'Add HTTP Security Headers (.htaccess)', 'digitaluna-technical-seo-assistant' ); ?></label>
				<p><?php esc_html_e( 'Writes X-Content-Type-Options, X-Frame-Options (SAMEORIGIN), Referrer-Policy, and Permissions-Policy headers in .htaccess to harden clickjacking and MIME-sniffing protection.', 'digitaluna-technical-seo-assistant' ); ?></p>
			</div>
			<label class="dtseo-switch">
				<input type="checkbox" id="dtseo_security_headers" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[security_headers]" value="1" <?php checked( ! empty( $dtseo_opts['security_headers'] ) ); ?>>
				<span class="dtseo-switch-track"></span>
			</label>
		</div>

		<div class="dtseo-field dtseo-mt-12">
			<label for="dtseo_cdn_url"><?php esc_html_e( 'Content Delivery Network (CDN) Origin URL (Optional)', 'digitaluna-technical-seo-assistant' ); ?></label>
			<input type="url" id="dtseo_cdn_url" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[cdn_url]" value="<?php echo esc_attr( (string) $dtseo_opts['cdn_url'] ); ?>" class="dtseo-input" placeholder="https://cdn.example.com">
			<p class="dtseo-muted"><?php esc_html_e( 'Rewrites local static asset URLs (uploads, themes, plugins) to your pull-zone CDN hostname for faster global delivery.', 'digitaluna-technical-seo-assistant' ); ?></p>
		</div>
	</article>

	<article class="dtseo-card">
		<div class="dtseo-card-head">
			<h3><?php esc_html_e( 'WordPress Heartbeat Control', 'digitaluna-technical-seo-assistant' ); ?></h3>
		</div>
		<p class="dtseo-muted dtseo-mb-16"><?php esc_html_e( 'Reduce admin-ajax.php CPU spikes by lowering or disabling Heartbeat polling per area.', 'digitaluna-technical-seo-assistant' ); ?></p>

		<div class="dtseo-grid-3">
			<div class="dtseo-field">
				<label for="dtseo_heartbeat_post"><?php esc_html_e( 'Post & Page Editor', 'digitaluna-technical-seo-assistant' ); ?></label>
				<select id="dtseo_heartbeat_post" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[heartbeat_post]" class="dtseo-select">
					<?php foreach ( $dtseo_intervals as $dtseo_sec => $dtseo_label ) : ?>
						<option value="<?php echo esc_attr( (string) $dtseo_sec ); ?>" <?php selected( (int) $dtseo_opts['heartbeat_post'], $dtseo_sec ); ?>>
							<?php echo esc_html( $dtseo_label ); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>

			<div class="dtseo-field">
				<label for="dtseo_heartbeat_dashboard"><?php esc_html_e( 'WordPress Dashboard', 'digitaluna-technical-seo-assistant' ); ?></label>
				<select id="dtseo_heartbeat_dashboard" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[heartbeat_dashboard]" class="dtseo-select">
					<?php foreach ( $dtseo_intervals as $dtseo_sec => $dtseo_label ) : ?>
						<option value="<?php echo esc_attr( (string) $dtseo_sec ); ?>" <?php selected( (int) $dtseo_opts['heartbeat_dashboard'], $dtseo_sec ); ?>>
							<?php echo esc_html( $dtseo_label ); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>

			<div class="dtseo-field">
				<label for="dtseo_heartbeat_frontend"><?php esc_html_e( 'Frontend Visitors', 'digitaluna-technical-seo-assistant' ); ?></label>
				<select id="dtseo_heartbeat_frontend" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[heartbeat_frontend]" class="dtseo-select">
					<?php foreach ( $dtseo_intervals as $dtseo_sec => $dtseo_label ) : ?>
						<option value="<?php echo esc_attr( (string) $dtseo_sec ); ?>" <?php selected( (int) $dtseo_opts['heartbeat_frontend'], $dtseo_sec ); ?>>
							<?php echo esc_html( $dtseo_label ); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>
		</div>
	</article>

	<article class="dtseo-card">
		<div class="dtseo-card-head">
			<h3><?php esc_html_e( 'Database Maintenance', 'digitaluna-technical-seo-assistant' ); ?></h3>
			<button type="button" class="dtseo-btn dtseo-btn-secondary" id="dtseo-run-db-cleanup">
				<?php esc_html_e( 'Run Selected Cleanup Now', 'digitaluna-technical-seo-assistant' ); ?>
			</button>
		</div>

		<div class="dtseo-toggle-row">
			<div class="dtseo-toggle-info">
				<label for="dtseo_db_schedule_enabled"><?php esc_html_e( 'Scheduled Weekly Maintenance', 'digitaluna-technical-seo-assistant' ); ?></label>
				<p>
					<?php esc_html_e( 'Automatically runs the checked cleanup tasks once a week via WP-Cron.', 'digitaluna-technical-seo-assistant' ); ?>
					<?php if ( '' !== $dtseo_last_cleanup ) : ?>
						<span class="dtseo-last-run" id="dtseo-db-last-run">
							<?php
							/* translators: %s: timestamp */
							printf( esc_html__( 'Last run: %s', 'digitaluna-technical-seo-assistant' ), esc_html( $dtseo_last_cleanup ) );
							?>
						</span>
					<?php else : ?>
						<span class="dtseo-last-run" id="dtseo-db-last-run"></span>
					<?php endif; ?>
				</p>
			</div>
			<label class="dtseo-switch">
				<input type="checkbox" id="dtseo_db_schedule_enabled" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[db_schedule_enabled]" value="1" <?php checked( ! empty( $dtseo_opts['db_schedule_enabled'] ) ); ?>>
				<span class="dtseo-switch-track"></span>
			</label>
		</div>

		<div class="dtseo-checklist">
			<?php foreach ( $dtseo_db_task_labels as $dtseo_task_key => $dtseo_meta ) : ?>
				<label class="dtseo-check-item">
					<input
						type="checkbox"
						class="dtseo-db-task-checkbox"
						data-task="<?php echo esc_attr( $dtseo_task_key ); ?>"
						name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[<?php echo esc_attr( $dtseo_meta['opt'] ); ?>]"
						value="1"
						<?php checked( ! empty( $dtseo_opts[ $dtseo_meta['opt'] ] ) ); ?>
					>
					<span><?php echo esc_html( $dtseo_meta['label'] ); ?></span>
					<span class="dtseo-count-pill" data-db-count="<?php echo esc_attr( $dtseo_task_key ); ?>">
						<?php echo esc_html( (string) ( $dtseo_db_counts[ $dtseo_task_key ] ?? 0 ) ); ?>
					</span>
				</label>
			<?php endforeach; ?>
		</div>
	</article>

	<div class="dtseo-form-footer">
		<button type="submit" class="dtseo-btn dtseo-btn-primary">
			<?php esc_html_e( 'Save Environment Settings', 'digitaluna-technical-seo-assistant' ); ?>
		</button>
	</div>
</form>
<?php
};
