<?php
/**
 * WordPress Core XML Sitemap Controls tab template.
 *
 * @package Digitaluna_Technical_SEO_Assistant
 *
 * @var array<string, mixed> $dtseo_opts
 */

defined( 'ABSPATH' ) || exit;

return static function ( $dtseo_opts ) {
$dtseo_sitemap_url     = \Digitaluna_Technical_SEO_Assistant\Sitemap::get_index_url();
$dtseo_sitemap_entries = \Digitaluna_Technical_SEO_Assistant\Sitemap::get_index_entries();
$dtseo_external_seo    = \Digitaluna_Technical_SEO_Assistant\Search_Appearance::detect_external_seo_plugin();
$dtseo_is_yielding     = '' !== $dtseo_external_seo && ! empty( $dtseo_opts['seo_auto_yield'] );

$dtseo_public_post_types = get_post_types( array( 'public' => true ), 'objects' );
unset( $dtseo_public_post_types['attachment'] );

$dtseo_public_taxonomies = get_taxonomies( array( 'public' => true ), 'objects' );
unset( $dtseo_public_taxonomies['post_format'] );

$dtseo_selected_pts  = (array) ( $dtseo_opts['sitemap_post_types'] ?? array( 'post', 'page' ) );
$dtseo_selected_taxs = (array) ( $dtseo_opts['sitemap_taxonomies'] ?? array( 'category', 'post_tag' ) );
?>

<form method="post" action="options.php" class="dtseo-form">
	<?php settings_fields( 'digitaluna_technical_seo_assistant_settings_group' ); ?>
	<input type="hidden" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[_active_tab]" value="sitemap">

	<div class="dtseo-section-header">
		<h2><?php esc_html_e( 'XML Sitemap Controls', 'digitaluna-technical-seo-assistant' ); ?></h2>
		<p class="dtseo-muted"><?php esc_html_e( 'Enhances WordPress Core XML Sitemaps cleanly across both plain and pretty permalinks, adds lastmod dates, excludes noindex posts, and stays compatible with robots.txt and other SEO plugins.', 'digitaluna-technical-seo-assistant' ); ?></p>
	</div>

	<?php if ( $dtseo_is_yielding ) : ?>
		<div class="dtseo-inline-alert dtseo-inline-alert--info">
			<?php
			printf(
				/* translators: %s: active external SEO plugin name */
				esc_html__( 'Auto-Yield active: %s is active, so Digitaluna Technical SEO Assistant is not modifying XML sitemaps.', 'digitaluna-technical-seo-assistant' ),
				esc_html( $dtseo_external_seo )
			);
			?>
		</div>
	<?php endif; ?>

	<article class="dtseo-card">
		<div class="dtseo-card-head">
			<h3><?php esc_html_e( 'WordPress Core XML Sitemap Customization', 'digitaluna-technical-seo-assistant' ); ?></h3>
			<?php if ( \Digitaluna_Technical_SEO_Assistant\Sitemap::is_active() ) : ?>
				<span class="dtseo-badge dtseo-badge--ok"><?php esc_html_e( 'Customizations Active', 'digitaluna-technical-seo-assistant' ); ?></span>
			<?php else : ?>
				<span class="dtseo-badge dtseo-badge--neutral"><?php esc_html_e( 'Core Defaults', 'digitaluna-technical-seo-assistant' ); ?></span>
			<?php endif; ?>
		</div>

		<div class="dtseo-toggle-row">
			<div class="dtseo-toggle-info">
				<label for="dtseo_sitemap_enabled"><?php esc_html_e( 'Enable XML Sitemap Customizations', 'digitaluna-technical-seo-assistant' ); ?></label>
				<p><?php esc_html_e( 'Customizes WordPress Core XML Sitemaps with post-type/taxonomy selection, lastmod timestamps, noindex exclusions, and clean stylesheet formatting without disabling core sitemaps.', 'digitaluna-technical-seo-assistant' ); ?></p>
			</div>
			<label class="dtseo-switch">
				<input type="checkbox" id="dtseo_sitemap_enabled" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[sitemap_enabled]" value="1" <?php checked( ! empty( $dtseo_opts['sitemap_enabled'] ) ); ?>>
				<span class="dtseo-switch-track"></span>
			</label>
		</div>

		<div class="dtseo-field dtseo-mt-12 dtseo-mb-12">
			<label for="dtseo_sitemap_index_url"><?php esc_html_e( 'Your WordPress XML Sitemap Index URL', 'digitaluna-technical-seo-assistant' ); ?></label>
			<div class="dtseo-copy-row">
				<input type="text" id="dtseo_sitemap_index_url" readonly value="<?php echo esc_attr( $dtseo_sitemap_url ); ?>" class="dtseo-input dtseo-code">
				<button type="button" class="dtseo-btn dtseo-btn-secondary dtseo-copy-btn" data-copy-target="dtseo_sitemap_index_url">
					<?php esc_html_e( 'Copy', 'digitaluna-technical-seo-assistant' ); ?>
				</button>
				<a href="<?php echo esc_url( $dtseo_sitemap_url ); ?>" target="_blank" rel="noopener noreferrer" class="dtseo-btn dtseo-btn-primary">
					<?php esc_html_e( 'Open Sitemap', 'digitaluna-technical-seo-assistant' ); ?> &nearr;
				</a>
			</div>
			<p class="dtseo-muted dtseo-mt-4"><?php esc_html_e( 'WordPress automatically references this sitemap index URL inside your site robots.txt when search engine visibility is enabled.', 'digitaluna-technical-seo-assistant' ); ?></p>
		</div>

		<div class="dtseo-toggle-row">
			<div class="dtseo-toggle-info">
				<label for="dtseo_sitemap_include_authors"><?php esc_html_e( 'Include Author Archives Sitemap', 'digitaluna-technical-seo-assistant' ); ?></label>
				<p><?php esc_html_e( 'Includes the users/author sitemap provider in WordPress Core sitemaps (leave off for single-author sites).', 'digitaluna-technical-seo-assistant' ); ?></p>
			</div>
			<label class="dtseo-switch">
				<input type="checkbox" id="dtseo_sitemap_include_authors" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[sitemap_include_authors]" value="1" <?php checked( ! empty( $dtseo_opts['sitemap_include_authors'] ) ); ?>>
				<span class="dtseo-switch-track"></span>
			</label>
		</div>
	</article>

	<article class="dtseo-card">
		<div class="dtseo-card-head">
			<h3><?php esc_html_e( 'Content Included & Pagination', 'digitaluna-technical-seo-assistant' ); ?></h3>
		</div>

		<div class="dtseo-grid-2 dtseo-mb-16">
			<div>
				<p class="dtseo-field-title"><?php esc_html_e( 'Post Types', 'digitaluna-technical-seo-assistant' ); ?></p>
				<div class="dtseo-checklist" style="grid-template-columns:1fr;">
					<?php foreach ( $dtseo_public_post_types as $dtseo_pt_slug => $dtseo_pt_obj ) : ?>
						<label class="dtseo-check-item">
							<input type="checkbox" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[sitemap_post_types][]" value="<?php echo esc_attr( $dtseo_pt_slug ); ?>" <?php checked( in_array( $dtseo_pt_slug, $dtseo_selected_pts, true ) ); ?>>
							<span><?php echo esc_html( (string) $dtseo_pt_obj->labels->name ); ?></span>
							<span class="dtseo-count-pill"><?php echo esc_html( $dtseo_pt_slug ); ?></span>
						</label>
					<?php endforeach; ?>
				</div>
			</div>

			<div>
				<p class="dtseo-field-title"><?php esc_html_e( 'Taxonomies', 'digitaluna-technical-seo-assistant' ); ?></p>
				<div class="dtseo-checklist" style="grid-template-columns:1fr;">
					<?php foreach ( $dtseo_public_taxonomies as $dtseo_tax_slug => $dtseo_tax_obj ) : ?>
						<label class="dtseo-check-item">
							<input type="checkbox" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[sitemap_taxonomies][]" value="<?php echo esc_attr( $dtseo_tax_slug ); ?>" <?php checked( in_array( $dtseo_tax_slug, $dtseo_selected_taxs, true ) ); ?>>
							<span><?php echo esc_html( (string) $dtseo_tax_obj->labels->name ); ?></span>
							<span class="dtseo-count-pill"><?php echo esc_html( $dtseo_tax_slug ); ?></span>
						</label>
					<?php endforeach; ?>
				</div>
			</div>
		</div>

		<div class="dtseo-grid-2">
			<div class="dtseo-field">
				<label for="dtseo_sitemap_links_per_index"><?php esc_html_e( 'Links Per Sitemap File (100-5000)', 'digitaluna-technical-seo-assistant' ); ?></label>
				<input type="number" id="dtseo_sitemap_links_per_index" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[sitemap_links_per_index]" value="<?php echo esc_attr( (string) (int) $dtseo_opts['sitemap_links_per_index'] ); ?>" min="100" max="5000" step="100" class="dtseo-input">
			</div>
			<div class="dtseo-field">
				<label for="dtseo_sitemap_exclude_post_ids"><?php esc_html_e( 'Exclude Post / Page IDs (comma or newline separated)', 'digitaluna-technical-seo-assistant' ); ?></label>
				<input type="text" id="dtseo_sitemap_exclude_post_ids" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[sitemap_exclude_post_ids]" value="<?php echo esc_attr( implode( ', ', (array) $dtseo_opts['sitemap_exclude_post_ids'] ) ); ?>" class="dtseo-input dtseo-code" placeholder="42, 108, 215">
			</div>
		</div>
	</article>

	<?php if ( ! empty( $dtseo_sitemap_entries ) ) : ?>
		<article class="dtseo-card">
			<div class="dtseo-card-head">
				<h3><?php esc_html_e( 'Active Sitemap Files', 'digitaluna-technical-seo-assistant' ); ?></h3>
				<span class="dtseo-badge dtseo-badge--neutral"><?php echo esc_html( count( $dtseo_sitemap_entries ) . ' ' . __( 'file(s)', 'digitaluna-technical-seo-assistant' ) ); ?></span>
			</div>
			<div class="dtseo-table-wrap">
				<table class="dtseo-table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Sub-Sitemap URL', 'digitaluna-technical-seo-assistant' ); ?></th>
							<th><?php esc_html_e( 'Last Modified', 'digitaluna-technical-seo-assistant' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $dtseo_sitemap_entries as $dtseo_entry ) : ?>
							<tr>
								<td><a href="<?php echo esc_url( $dtseo_entry['loc'] ); ?>" target="_blank" rel="noopener noreferrer" class="dtseo-text-link"><?php echo esc_html( $dtseo_entry['loc'] ); ?></a></td>
								<td><?php echo esc_html( '' !== $dtseo_entry['lastmod'] ? $dtseo_entry['lastmod'] : '-' ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</article>
	<?php endif; ?>

	<div class="dtseo-form-footer">
		<button type="submit" class="dtseo-btn dtseo-btn-primary">
			<?php esc_html_e( 'Save Sitemap Settings', 'digitaluna-technical-seo-assistant' ); ?>
		</button>
	</div>
</form>
<?php
};
