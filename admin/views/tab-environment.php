<?php
/**
 * Environment Optimization tab template.
 *
 * @package Ultimate_SEO_Assistant
 *
 * @var array<string, mixed> $useoa_opts
 */

defined( 'ABSPATH' ) || exit;

return static function ( $useoa_opts ) {
$useoa_htaccess_writable = \Ultimate_SEO_Assistant\Htaccess::is_writable();
$useoa_db_counts         = \Ultimate_SEO_Assistant\Database::get_counts();
$useoa_last_cleanup      = (string) get_option( 'ultimate_seo_assistant_last_db_cleanup', '' );

$useoa_intervals = array(
	0   => __( 'Disabled', 'ultimate-seo-assistant' ),
	15  => __( 'Every 15s (WP Default Post)', 'ultimate-seo-assistant' ),
	30  => __( 'Every 30s', 'ultimate-seo-assistant' ),
	60  => __( 'Every 60s (WP Default Admin)', 'ultimate-seo-assistant' ),
	90  => __( 'Every 90s', 'ultimate-seo-assistant' ),
	120 => __( 'Every 120s (Recommended Post)', 'ultimate-seo-assistant' ),
);

$useoa_db_task_labels = array(
	'revisions'          => array(
		'opt'   => 'db_delete_revisions',
		'label' => __( 'Delete Post Revisions', 'ultimate-seo-assistant' ),
	),
	'auto_drafts'        => array(
		'opt'   => 'db_delete_auto_drafts',
		'label' => __( 'Delete Auto-Drafts', 'ultimate-seo-assistant' ),
	),
	'trashed_posts'      => array(
		'opt'   => 'db_delete_trashed_posts',
		'label' => __( 'Delete Trashed Posts', 'ultimate-seo-assistant' ),
	),
	'spam_comments'      => array(
		'opt'   => 'db_delete_spam_comments',
		'label' => __( 'Delete Spam Comments', 'ultimate-seo-assistant' ),
	),
	'trash_comments'     => array(
		'opt'   => 'db_delete_trash_comments',
		'label' => __( 'Delete Trashed Comments', 'ultimate-seo-assistant' ),
	),
	'expired_transients' => array(
		'opt'   => 'db_delete_expired_transients',
		'label' => __( 'Delete Expired Transients', 'ultimate-seo-assistant' ),
	),
	'optimize_tables'    => array(
		'opt'   => 'db_optimize_tables',
		'label' => __( 'Optimize Database Tables', 'ultimate-seo-assistant' ),
	),
);
?>

<form method="post" action="options.php" class="useoa-form">
	<?php settings_fields( 'ultimate_seo_assistant_settings_group' ); ?>
	<input type="hidden" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[_active_tab]" value="environment">

	<div class="useoa-section-header">
		<h2><?php esc_html_e( 'Environment Optimization', 'ultimate-seo-assistant' ); ?></h2>
		<p class="useoa-muted"><?php esc_html_e( 'Server compression headers, WordPress Heartbeat control, database maintenance, and HTTPS rules.', 'ultimate-seo-assistant' ); ?></p>
	</div>

	<article class="useoa-card">
		<div class="useoa-card-head">
			<h3><?php esc_html_e( 'Server & Compression Rules (.htaccess)', 'ultimate-seo-assistant' ); ?></h3>
			<?php if ( ! $useoa_htaccess_writable ) : ?>
				<span class="useoa-badge useoa-badge--warn"><?php esc_html_e( '.htaccess not writable (NGINX or read-only)', 'ultimate-seo-assistant' ); ?></span>
			<?php endif; ?>
		</div>

		<div class="useoa-toggle-row">
			<div class="useoa-toggle-info">
				<label for="useoa_gzip_compression"><?php esc_html_e( 'GZIP Compression', 'ultimate-seo-assistant' ); ?></label>
				<p><?php esc_html_e( 'Writes mod_deflate rules to compress HTML, CSS, JavaScript, JSON, SVG, and fonts in transit.', 'ultimate-seo-assistant' ); ?></p>
			</div>
			<label class="useoa-switch">
				<input type="checkbox" id="useoa_gzip_compression" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[gzip_compression]" value="1" <?php checked( ! empty( $useoa_opts['gzip_compression'] ) ); ?>>
				<span class="useoa-switch-track"></span>
			</label>
		</div>

		<div class="useoa-toggle-row">
			<div class="useoa-toggle-info">
				<label for="useoa_browser_caching"><?php esc_html_e( 'Browser Caching (Expires, Cache-Control Immutable & ETag)', 'ultimate-seo-assistant' ); ?></label>
				<p><?php esc_html_e( 'Sets 1-year expiry, Cache-Control immutable headers, and clean ETag rules for static images, fonts, stylesheets, and scripts.', 'ultimate-seo-assistant' ); ?></p>
			</div>
			<label class="useoa-switch">
				<input type="checkbox" id="useoa_browser_caching" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[browser_caching]" value="1" <?php checked( ! empty( $useoa_opts['browser_caching'] ) ); ?>>
				<span class="useoa-switch-track"></span>
			</label>
		</div>

		<div class="useoa-toggle-row">
			<div class="useoa-toggle-info">
				<label for="useoa_keep_alive"><?php esc_html_e( 'Enable HTTP Keep-Alive', 'ultimate-seo-assistant' ); ?></label>
				<p><?php esc_html_e( 'Adds Connection: keep-alive header in .htaccess so browsers reuse TCP connections across multiple asset requests.', 'ultimate-seo-assistant' ); ?></p>
			</div>
			<label class="useoa-switch">
				<input type="checkbox" id="useoa_keep_alive" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[keep_alive]" value="1" <?php checked( ! empty( $useoa_opts['keep_alive'] ) ); ?>>
				<span class="useoa-switch-track"></span>
			</label>
		</div>

		<div class="useoa-toggle-row">
			<div class="useoa-toggle-info">
				<label for="useoa_enforce_https"><?php esc_html_e( 'Enforce HTTPS Redirect (301)', 'ultimate-seo-assistant' ); ?></label>
				<p><?php esc_html_e( 'Adds a 301 HTTP-to-HTTPS redirect rule in .htaccess. Only enable if your SSL certificate is already active.', 'ultimate-seo-assistant' ); ?></p>
			</div>
			<label class="useoa-switch">
				<input type="checkbox" id="useoa_enforce_https" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[enforce_https]" value="1" <?php checked( ! empty( $useoa_opts['enforce_https'] ) ); ?>>
				<span class="useoa-switch-track"></span>
			</label>
		</div>

		<div class="useoa-toggle-row">
			<div class="useoa-toggle-info">
				<label for="useoa_fix_insecure_content"><?php esc_html_e( 'Fix Insecure Content (Mixed Content)', 'ultimate-seo-assistant' ); ?></label>
				<p><?php esc_html_e( 'Automatically upgrades same-domain http:// image, script, stylesheet, and font URLs to https:// in frontend HTML.', 'ultimate-seo-assistant' ); ?></p>
			</div>
			<label class="useoa-switch">
				<input type="checkbox" id="useoa_fix_insecure_content" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[fix_insecure_content]" value="1" <?php checked( ! empty( $useoa_opts['fix_insecure_content'] ) ); ?>>
				<span class="useoa-switch-track"></span>
			</label>
		</div>

		<div class="useoa-field useoa-mt-12">
			<label for="useoa_cdn_url"><?php esc_html_e( 'Content Delivery Network (CDN) Origin URL (Optional)', 'ultimate-seo-assistant' ); ?></label>
			<input type="url" id="useoa_cdn_url" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[cdn_url]" value="<?php echo esc_attr( (string) $useoa_opts['cdn_url'] ); ?>" class="useoa-input" placeholder="https://cdn.example.com">
			<p class="useoa-muted"><?php esc_html_e( 'Rewrites local static asset URLs (uploads, themes, plugins) to your pull-zone CDN hostname for faster global delivery.', 'ultimate-seo-assistant' ); ?></p>
		</div>
	</article>

	<article class="useoa-card">
		<div class="useoa-card-head">
			<h3><?php esc_html_e( 'WordPress Heartbeat Control', 'ultimate-seo-assistant' ); ?></h3>
		</div>
		<p class="useoa-muted useoa-mb-16"><?php esc_html_e( 'Reduce admin-ajax.php CPU spikes by lowering or disabling Heartbeat polling per area.', 'ultimate-seo-assistant' ); ?></p>

		<div class="useoa-grid-3">
			<div class="useoa-field">
				<label for="useoa_heartbeat_post"><?php esc_html_e( 'Post & Page Editor', 'ultimate-seo-assistant' ); ?></label>
				<select id="useoa_heartbeat_post" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[heartbeat_post]" class="useoa-select">
					<?php foreach ( $useoa_intervals as $useoa_sec => $useoa_label ) : ?>
						<option value="<?php echo esc_attr( (string) $useoa_sec ); ?>" <?php selected( (int) $useoa_opts['heartbeat_post'], $useoa_sec ); ?>>
							<?php echo esc_html( $useoa_label ); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>

			<div class="useoa-field">
				<label for="useoa_heartbeat_dashboard"><?php esc_html_e( 'WordPress Dashboard', 'ultimate-seo-assistant' ); ?></label>
				<select id="useoa_heartbeat_dashboard" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[heartbeat_dashboard]" class="useoa-select">
					<?php foreach ( $useoa_intervals as $useoa_sec => $useoa_label ) : ?>
						<option value="<?php echo esc_attr( (string) $useoa_sec ); ?>" <?php selected( (int) $useoa_opts['heartbeat_dashboard'], $useoa_sec ); ?>>
							<?php echo esc_html( $useoa_label ); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>

			<div class="useoa-field">
				<label for="useoa_heartbeat_frontend"><?php esc_html_e( 'Frontend Visitors', 'ultimate-seo-assistant' ); ?></label>
				<select id="useoa_heartbeat_frontend" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[heartbeat_frontend]" class="useoa-select">
					<?php foreach ( $useoa_intervals as $useoa_sec => $useoa_label ) : ?>
						<option value="<?php echo esc_attr( (string) $useoa_sec ); ?>" <?php selected( (int) $useoa_opts['heartbeat_frontend'], $useoa_sec ); ?>>
							<?php echo esc_html( $useoa_label ); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>
		</div>
	</article>

	<article class="useoa-card">
		<div class="useoa-card-head">
			<h3><?php esc_html_e( 'Database Maintenance', 'ultimate-seo-assistant' ); ?></h3>
			<button type="button" class="useoa-btn useoa-btn-secondary" id="useoa-run-db-cleanup">
				<?php esc_html_e( 'Run Selected Cleanup Now', 'ultimate-seo-assistant' ); ?>
			</button>
		</div>

		<div class="useoa-toggle-row">
			<div class="useoa-toggle-info">
				<label for="useoa_db_schedule_enabled"><?php esc_html_e( 'Scheduled Weekly Maintenance', 'ultimate-seo-assistant' ); ?></label>
				<p>
					<?php esc_html_e( 'Automatically runs the checked cleanup tasks once a week via WP-Cron.', 'ultimate-seo-assistant' ); ?>
					<?php if ( '' !== $useoa_last_cleanup ) : ?>
						<span class="useoa-last-run" id="useoa-db-last-run">
							<?php
							/* translators: %s: timestamp */
							printf( esc_html__( 'Last run: %s', 'ultimate-seo-assistant' ), esc_html( $useoa_last_cleanup ) );
							?>
						</span>
					<?php else : ?>
						<span class="useoa-last-run" id="useoa-db-last-run"></span>
					<?php endif; ?>
				</p>
			</div>
			<label class="useoa-switch">
				<input type="checkbox" id="useoa_db_schedule_enabled" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[db_schedule_enabled]" value="1" <?php checked( ! empty( $useoa_opts['db_schedule_enabled'] ) ); ?>>
				<span class="useoa-switch-track"></span>
			</label>
		</div>

		<div class="useoa-checklist">
			<?php foreach ( $useoa_db_task_labels as $useoa_task_key => $useoa_meta ) : ?>
				<label class="useoa-check-item">
					<input
						type="checkbox"
						class="useoa-db-task-checkbox"
						data-task="<?php echo esc_attr( $useoa_task_key ); ?>"
						name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[<?php echo esc_attr( $useoa_meta['opt'] ); ?>]"
						value="1"
						<?php checked( ! empty( $useoa_opts[ $useoa_meta['opt'] ] ) ); ?>
					>
					<span><?php echo esc_html( $useoa_meta['label'] ); ?></span>
					<span class="useoa-count-pill" data-db-count="<?php echo esc_attr( $useoa_task_key ); ?>">
						<?php echo esc_html( (string) ( $useoa_db_counts[ $useoa_task_key ] ?? 0 ) ); ?>
					</span>
				</label>
			<?php endforeach; ?>
		</div>
	</article>

	<div class="useoa-form-footer">
		<button type="submit" class="useoa-btn useoa-btn-primary">
			<?php esc_html_e( 'Save Environment Settings', 'ultimate-seo-assistant' ); ?>
		</button>
	</div>
</form>
<?php
};
