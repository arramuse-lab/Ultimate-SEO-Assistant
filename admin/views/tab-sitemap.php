<?php
/**
 * WordPress Core XML Sitemap Controls tab template.
 *
 * @package Ultimate_SEO_Assistant
 *
 * @var array<string, mixed> $useoa_opts
 */

defined( 'ABSPATH' ) || exit;

return static function ( $useoa_opts ) {
$useoa_sitemap_url     = \Ultimate_SEO_Assistant\Sitemap::get_index_url();
$useoa_sitemap_entries = \Ultimate_SEO_Assistant\Sitemap::get_index_entries();
$useoa_external_seo    = \Ultimate_SEO_Assistant\Search_Appearance::detect_external_seo_plugin();
$useoa_is_yielding     = '' !== $useoa_external_seo && ! empty( $useoa_opts['seo_auto_yield'] );

$useoa_public_post_types = get_post_types( array( 'public' => true ), 'objects' );
unset( $useoa_public_post_types['attachment'] );

$useoa_public_taxonomies = get_taxonomies( array( 'public' => true ), 'objects' );
unset( $useoa_public_taxonomies['post_format'] );

$useoa_selected_pts  = (array) ( $useoa_opts['sitemap_post_types'] ?? array( 'post', 'page' ) );
$useoa_selected_taxs = (array) ( $useoa_opts['sitemap_taxonomies'] ?? array( 'category', 'post_tag' ) );
?>

<form method="post" action="options.php" class="useoa-form">
	<?php settings_fields( 'ultimate_seo_assistant_settings_group' ); ?>
	<input type="hidden" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[_active_tab]" value="sitemap">

	<div class="useoa-section-header">
		<h2><?php esc_html_e( 'XML Sitemap Controls', 'ultimate-seo-assistant' ); ?></h2>
		<p class="useoa-muted"><?php esc_html_e( 'Enhances WordPress Core XML Sitemaps cleanly across both plain and pretty permalinks, adds lastmod dates, excludes noindex posts, and stays compatible with robots.txt and other SEO plugins.', 'ultimate-seo-assistant' ); ?></p>
	</div>

	<?php if ( $useoa_is_yielding ) : ?>
		<div class="useoa-inline-alert useoa-inline-alert--info">
			<?php
			printf(
				/* translators: %s: active external SEO plugin name */
				esc_html__( 'Auto-Yield active: %s is active, so Ultimate SEO Assistant is not modifying XML sitemaps.', 'ultimate-seo-assistant' ),
				esc_html( $useoa_external_seo )
			);
			?>
		</div>
	<?php endif; ?>

	<article class="useoa-card">
		<div class="useoa-card-head">
			<h3><?php esc_html_e( 'WordPress Core XML Sitemap Customization', 'ultimate-seo-assistant' ); ?></h3>
			<?php if ( \Ultimate_SEO_Assistant\Sitemap::is_active() ) : ?>
				<span class="useoa-badge useoa-badge--ok"><?php esc_html_e( 'Customizations Active', 'ultimate-seo-assistant' ); ?></span>
			<?php else : ?>
				<span class="useoa-badge useoa-badge--neutral"><?php esc_html_e( 'Core Defaults', 'ultimate-seo-assistant' ); ?></span>
			<?php endif; ?>
		</div>

		<div class="useoa-toggle-row">
			<div class="useoa-toggle-info">
				<label for="useoa_sitemap_enabled"><?php esc_html_e( 'Enable XML Sitemap Customizations', 'ultimate-seo-assistant' ); ?></label>
				<p><?php esc_html_e( 'Customizes WordPress Core XML Sitemaps with post-type/taxonomy selection, lastmod timestamps, noindex exclusions, and clean stylesheet formatting without disabling core sitemaps.', 'ultimate-seo-assistant' ); ?></p>
			</div>
			<label class="useoa-switch">
				<input type="checkbox" id="useoa_sitemap_enabled" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[sitemap_enabled]" value="1" <?php checked( ! empty( $useoa_opts['sitemap_enabled'] ) ); ?>>
				<span class="useoa-switch-track"></span>
			</label>
		</div>

		<div class="useoa-field useoa-mt-12 useoa-mb-12">
			<label for="useoa_sitemap_index_url"><?php esc_html_e( 'Your WordPress XML Sitemap Index URL', 'ultimate-seo-assistant' ); ?></label>
			<div class="useoa-copy-row">
				<input type="text" id="useoa_sitemap_index_url" readonly value="<?php echo esc_attr( $useoa_sitemap_url ); ?>" class="useoa-input useoa-code">
				<button type="button" class="useoa-btn useoa-btn-secondary useoa-copy-btn" data-copy-target="useoa_sitemap_index_url">
					<?php esc_html_e( 'Copy', 'ultimate-seo-assistant' ); ?>
				</button>
				<a href="<?php echo esc_url( $useoa_sitemap_url ); ?>" target="_blank" rel="noopener noreferrer" class="useoa-btn useoa-btn-primary">
					<?php esc_html_e( 'Open Sitemap', 'ultimate-seo-assistant' ); ?> &nearr;
				</a>
			</div>
			<p class="useoa-muted useoa-mt-4"><?php esc_html_e( 'WordPress automatically references this sitemap index URL inside your site robots.txt when search engine visibility is enabled.', 'ultimate-seo-assistant' ); ?></p>
		</div>

		<div class="useoa-toggle-row">
			<div class="useoa-toggle-info">
				<label for="useoa_sitemap_include_authors"><?php esc_html_e( 'Include Author Archives Sitemap', 'ultimate-seo-assistant' ); ?></label>
				<p><?php esc_html_e( 'Includes the users/author sitemap provider in WordPress Core sitemaps (leave off for single-author sites).', 'ultimate-seo-assistant' ); ?></p>
			</div>
			<label class="useoa-switch">
				<input type="checkbox" id="useoa_sitemap_include_authors" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[sitemap_include_authors]" value="1" <?php checked( ! empty( $useoa_opts['sitemap_include_authors'] ) ); ?>>
				<span class="useoa-switch-track"></span>
			</label>
		</div>
	</article>

	<article class="useoa-card">
		<div class="useoa-card-head">
			<h3><?php esc_html_e( 'Content Included & Pagination', 'ultimate-seo-assistant' ); ?></h3>
		</div>

		<div class="useoa-grid-2 useoa-mb-16">
			<div>
				<p class="useoa-field-title"><?php esc_html_e( 'Post Types', 'ultimate-seo-assistant' ); ?></p>
				<div class="useoa-checklist" style="grid-template-columns:1fr;">
					<?php foreach ( $useoa_public_post_types as $useoa_pt_slug => $useoa_pt_obj ) : ?>
						<label class="useoa-check-item">
							<input type="checkbox" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[sitemap_post_types][]" value="<?php echo esc_attr( $useoa_pt_slug ); ?>" <?php checked( in_array( $useoa_pt_slug, $useoa_selected_pts, true ) ); ?>>
							<span><?php echo esc_html( (string) $useoa_pt_obj->labels->name ); ?></span>
							<span class="useoa-count-pill"><?php echo esc_html( $useoa_pt_slug ); ?></span>
						</label>
					<?php endforeach; ?>
				</div>
			</div>

			<div>
				<p class="useoa-field-title"><?php esc_html_e( 'Taxonomies', 'ultimate-seo-assistant' ); ?></p>
				<div class="useoa-checklist" style="grid-template-columns:1fr;">
					<?php foreach ( $useoa_public_taxonomies as $useoa_tax_slug => $useoa_tax_obj ) : ?>
						<label class="useoa-check-item">
							<input type="checkbox" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[sitemap_taxonomies][]" value="<?php echo esc_attr( $useoa_tax_slug ); ?>" <?php checked( in_array( $useoa_tax_slug, $useoa_selected_taxs, true ) ); ?>>
							<span><?php echo esc_html( (string) $useoa_tax_obj->labels->name ); ?></span>
							<span class="useoa-count-pill"><?php echo esc_html( $useoa_tax_slug ); ?></span>
						</label>
					<?php endforeach; ?>
				</div>
			</div>
		</div>

		<div class="useoa-grid-2">
			<div class="useoa-field">
				<label for="useoa_sitemap_links_per_index"><?php esc_html_e( 'Links Per Sitemap File (100-5000)', 'ultimate-seo-assistant' ); ?></label>
				<input type="number" id="useoa_sitemap_links_per_index" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[sitemap_links_per_index]" value="<?php echo esc_attr( (string) (int) $useoa_opts['sitemap_links_per_index'] ); ?>" min="100" max="5000" step="100" class="useoa-input">
			</div>
			<div class="useoa-field">
				<label for="useoa_sitemap_exclude_post_ids"><?php esc_html_e( 'Exclude Post / Page IDs (comma or newline separated)', 'ultimate-seo-assistant' ); ?></label>
				<input type="text" id="useoa_sitemap_exclude_post_ids" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[sitemap_exclude_post_ids]" value="<?php echo esc_attr( implode( ', ', (array) $useoa_opts['sitemap_exclude_post_ids'] ) ); ?>" class="useoa-input useoa-code" placeholder="42, 108, 215">
			</div>
		</div>
	</article>

	<?php if ( ! empty( $useoa_sitemap_entries ) ) : ?>
		<article class="useoa-card">
			<div class="useoa-card-head">
				<h3><?php esc_html_e( 'Active Sitemap Files', 'ultimate-seo-assistant' ); ?></h3>
				<span class="useoa-badge useoa-badge--neutral"><?php echo esc_html( count( $useoa_sitemap_entries ) . ' ' . __( 'file(s)', 'ultimate-seo-assistant' ) ); ?></span>
			</div>
			<div class="useoa-table-wrap">
				<table class="useoa-table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Sub-Sitemap URL', 'ultimate-seo-assistant' ); ?></th>
							<th><?php esc_html_e( 'Last Modified', 'ultimate-seo-assistant' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $useoa_sitemap_entries as $useoa_entry ) : ?>
							<tr>
								<td><a href="<?php echo esc_url( $useoa_entry['loc'] ); ?>" target="_blank" rel="noopener noreferrer" class="useoa-text-link"><?php echo esc_html( $useoa_entry['loc'] ); ?></a></td>
								<td><?php echo esc_html( '' !== $useoa_entry['lastmod'] ? $useoa_entry['lastmod'] : '-' ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</article>
	<?php endif; ?>

	<div class="useoa-form-footer">
		<button type="submit" class="useoa-btn useoa-btn-primary">
			<?php esc_html_e( 'Save Sitemap Settings', 'ultimate-seo-assistant' ); ?>
		</button>
	</div>
</form>
<?php
};
