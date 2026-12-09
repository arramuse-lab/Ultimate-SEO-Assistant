<?php
/**
 * Tools tab template: JSON Export/Import, Reset Defaults, and WP-CLI reference.
 *
 * @package Digitaluna_Technical_SEO_Assistant
 */

defined( 'ABSPATH' ) || exit;

return static function () {
?>

<section class="dtseo-section">
	<div class="dtseo-section-header">
		<h2><?php esc_html_e( 'Tools & Portability', 'digitaluna-technical-seo-assistant' ); ?></h2>
		<p class="dtseo-muted"><?php esc_html_e( 'Export or import your Digitaluna Technical SEO Assistant configuration as clean JSON, reset to defaults, or automate via WP-CLI.', 'digitaluna-technical-seo-assistant' ); ?></p>
	</div>

	<div class="dtseo-grid-2">
		<article class="dtseo-card">
			<div class="dtseo-card-head">
				<h3><?php esc_html_e( 'Export Settings', 'digitaluna-technical-seo-assistant' ); ?></h3>
			</div>
			<p class="dtseo-muted dtseo-mb-16"><?php esc_html_e( 'Download a portable JSON snapshot of your optimization settings (API keys are excluded automatically).', 'digitaluna-technical-seo-assistant' ); ?></p>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="digitaluna_technical_seo_assistant_export_settings">
				<?php wp_nonce_field( 'digitaluna_technical_seo_assistant_export_action', 'digitaluna_technical_seo_assistant_export_nonce' ); ?>
				<button type="submit" class="dtseo-btn dtseo-btn-primary">
					<?php esc_html_e( 'Download JSON Export', 'digitaluna-technical-seo-assistant' ); ?>
				</button>
			</form>
		</article>

		<article class="dtseo-card">
			<div class="dtseo-card-head">
				<h3><?php esc_html_e( 'Reset Plugin Settings', 'digitaluna-technical-seo-assistant' ); ?></h3>
			</div>
			<p class="dtseo-muted dtseo-mb-16"><?php esc_html_e( 'Restores all options to clean defaults, removes Digitaluna Technical SEO Assistant .htaccess rule blocks, and clears generated CSS files.', 'digitaluna-technical-seo-assistant' ); ?></p>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="dtseo-reset-form">
				<input type="hidden" name="action" value="digitaluna_technical_seo_assistant_reset_settings">
				<?php wp_nonce_field( 'digitaluna_technical_seo_assistant_reset_action', 'digitaluna_technical_seo_assistant_reset_nonce' ); ?>
				<button type="submit" class="dtseo-btn dtseo-btn-danger">
					<?php esc_html_e( 'Reset All Settings', 'digitaluna-technical-seo-assistant' ); ?>
				</button>
			</form>
		</article>
	</div>

	<article class="dtseo-card">
		<div class="dtseo-card-head">
			<h3><?php esc_html_e( 'Import Settings (JSON)', 'digitaluna-technical-seo-assistant' ); ?></h3>
		</div>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="digitaluna_technical_seo_assistant_import_settings">
			<?php wp_nonce_field( 'digitaluna_technical_seo_assistant_import_action', 'digitaluna_technical_seo_assistant_import_nonce' ); ?>

			<div class="dtseo-field dtseo-mb-16">
				<label for="digitaluna_technical_seo_assistant_import_json"><?php esc_html_e( 'Paste exported JSON payload below', 'digitaluna-technical-seo-assistant' ); ?></label>
				<textarea id="digitaluna_technical_seo_assistant_import_json" name="digitaluna_technical_seo_assistant_import_json" rows="6" class="dtseo-textarea dtseo-code" placeholder='{ "plugin": "digitaluna-technical-seo-assistant", "settings": { ... } }'></textarea>
			</div>

			<button type="submit" class="dtseo-btn dtseo-btn-secondary">
				<?php esc_html_e( 'Import Configuration', 'digitaluna-technical-seo-assistant' ); ?>
			</button>
		</form>
	</article>

	<article class="dtseo-card">
		<div class="dtseo-card-head">
			<h3><?php esc_html_e( 'WP-CLI Commands', 'digitaluna-technical-seo-assistant' ); ?></h3>
		</div>
		<pre class="dtseo-pre"><code>wp digitaluna-technical-seo-assistant status
wp digitaluna-technical-seo-assistant clear-assets
wp digitaluna-technical-seo-assistant db-cleanup
wp digitaluna-technical-seo-assistant export &gt; digitaluna-technical-seo-assistant.json
wp digitaluna-technical-seo-assistant import digitaluna-technical-seo-assistant.json</code></pre>
	</article>
</section>
<?php
};
