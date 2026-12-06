<?php
/**
 * Tools tab template: JSON Export/Import, Reset Defaults, and WP-CLI reference.
 *
 * @package Ultimate_SEO_Assistant
 */

defined( 'ABSPATH' ) || exit;

return static function () {
?>

<section class="useoa-section">
	<div class="useoa-section-header">
		<h2><?php esc_html_e( 'Tools & Portability', 'ultimate-seo-assistant' ); ?></h2>
		<p class="useoa-muted"><?php esc_html_e( 'Export or import your Ultimate SEO Assistant configuration as clean JSON, reset to defaults, or automate via WP-CLI.', 'ultimate-seo-assistant' ); ?></p>
	</div>

	<div class="useoa-grid-2">
		<article class="useoa-card">
			<div class="useoa-card-head">
				<h3><?php esc_html_e( 'Export Settings', 'ultimate-seo-assistant' ); ?></h3>
			</div>
			<p class="useoa-muted useoa-mb-16"><?php esc_html_e( 'Download a portable JSON snapshot of your optimization settings (API keys are excluded automatically).', 'ultimate-seo-assistant' ); ?></p>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="ultimate_seo_assistant_export_settings">
				<?php wp_nonce_field( 'ultimate_seo_assistant_export_action', 'ultimate_seo_assistant_export_nonce' ); ?>
				<button type="submit" class="useoa-btn useoa-btn-primary">
					<?php esc_html_e( 'Download JSON Export', 'ultimate-seo-assistant' ); ?>
				</button>
			</form>
		</article>

		<article class="useoa-card">
			<div class="useoa-card-head">
				<h3><?php esc_html_e( 'Reset Plugin Settings', 'ultimate-seo-assistant' ); ?></h3>
			</div>
			<p class="useoa-muted useoa-mb-16"><?php esc_html_e( 'Restores all options to clean defaults, removes Ultimate SEO Assistant .htaccess rule blocks, and clears generated CSS files.', 'ultimate-seo-assistant' ); ?></p>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="useoa-reset-form">
				<input type="hidden" name="action" value="ultimate_seo_assistant_reset_settings">
				<?php wp_nonce_field( 'ultimate_seo_assistant_reset_action', 'ultimate_seo_assistant_reset_nonce' ); ?>
				<button type="submit" class="useoa-btn useoa-btn-danger">
					<?php esc_html_e( 'Reset All Settings', 'ultimate-seo-assistant' ); ?>
				</button>
			</form>
		</article>
	</div>

	<article class="useoa-card">
		<div class="useoa-card-head">
			<h3><?php esc_html_e( 'Import Settings (JSON)', 'ultimate-seo-assistant' ); ?></h3>
		</div>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="ultimate_seo_assistant_import_settings">
			<?php wp_nonce_field( 'ultimate_seo_assistant_import_action', 'ultimate_seo_assistant_import_nonce' ); ?>

			<div class="useoa-field useoa-mb-16">
				<label for="ultimate_seo_assistant_import_json"><?php esc_html_e( 'Paste exported JSON payload below', 'ultimate-seo-assistant' ); ?></label>
				<textarea id="ultimate_seo_assistant_import_json" name="ultimate_seo_assistant_import_json" rows="6" class="useoa-textarea useoa-code" placeholder='{ "plugin": "ultimate-seo-assistant", "settings": { ... } }'></textarea>
			</div>

			<button type="submit" class="useoa-btn useoa-btn-secondary">
				<?php esc_html_e( 'Import Configuration', 'ultimate-seo-assistant' ); ?>
			</button>
		</form>
	</article>

	<article class="useoa-card">
		<div class="useoa-card-head">
			<h3><?php esc_html_e( 'WP-CLI Commands', 'ultimate-seo-assistant' ); ?></h3>
		</div>
		<pre class="useoa-pre"><code>wp ultimate-seo-assistant status
wp ultimate-seo-assistant clear-assets
wp ultimate-seo-assistant db-cleanup
wp ultimate-seo-assistant export &gt; ultimate-seo-assistant.json
wp ultimate-seo-assistant import ultimate-seo-assistant.json</code></pre>
	</article>
</section>
<?php
};
