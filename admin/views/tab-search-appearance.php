<?php
/**
 * Search Appearance tab template (Title/Description templates, Robots, Open Graph, Knowledge Graph Schema).
 *
 * @package Ultimate_SEO_Assistant
 *
 * @var array<string, mixed> $useoa_opts
 */

defined( 'ABSPATH' ) || exit;

return static function ( $useoa_opts ) {
$useoa_external_seo = \Ultimate_SEO_Assistant\Search_Appearance::detect_external_seo_plugin();
$useoa_is_yielding  = '' !== $useoa_external_seo && ! empty( $useoa_opts['seo_auto_yield'] );
$useoa_separators   = array( '-', '|', '•', '»', '—', '/' );
$useoa_site_name    = (string) get_bloginfo( 'name' );
$useoa_tagline      = (string) get_bloginfo( 'description' );
$useoa_sep          = (string) $useoa_opts['seo_separator'];
$useoa_serp_title   = strtr(
	(string) $useoa_opts['seo_home_title'],
	array(
		'{site_title}' => $useoa_site_name,
		'{tagline}'    => $useoa_tagline,
		'{separator}'  => $useoa_sep,
	)
);
$useoa_serp_desc    = strtr(
	(string) $useoa_opts['seo_home_description'],
	array(
		'{site_title}' => $useoa_site_name,
		'{tagline}'    => $useoa_tagline,
		'{separator}'  => $useoa_sep,
	)
);
?>

<form method="post" action="options.php" class="useoa-form">
	<?php settings_fields( 'ultimate_seo_assistant_settings_group' ); ?>
	<input type="hidden" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[_active_tab]" value="search-appearance">

	<div class="useoa-section-header">
		<h2><?php esc_html_e( 'Search Appearance', 'ultimate-seo-assistant' ); ?></h2>
		<p class="useoa-muted"><?php esc_html_e( 'Control how your titles, meta descriptions, robots directives, Knowledge Graph Schema.org JSON-LD, and social cards appear in search results.', 'ultimate-seo-assistant' ); ?></p>
	</div>

	<?php if ( $useoa_is_yielding ) : ?>
		<div class="useoa-inline-alert useoa-inline-alert--info">
			<?php
			printf(
				/* translators: %s: active external SEO plugin name */
				esc_html__( 'Auto-Yield active: %s is currently active, so Ultimate SEO Assistant is pausing duplicate meta/schema output automatically. Disable Auto-Yield below only if you intend to use Ultimate SEO Assistant exclusively.', 'ultimate-seo-assistant' ),
				esc_html( $useoa_external_seo )
			);
			?>
		</div>
	<?php endif; ?>

	<article class="useoa-card">
		<div class="useoa-card-head">
			<h3><?php esc_html_e( 'Global Search Appearance & Title Separator', 'ultimate-seo-assistant' ); ?></h3>
			<span class="useoa-badge <?php echo \Ultimate_SEO_Assistant\Search_Appearance::is_active() ? 'useoa-badge--ok' : 'useoa-badge--neutral'; ?>">
				<?php echo \Ultimate_SEO_Assistant\Search_Appearance::is_active() ? esc_html__( 'Active', 'ultimate-seo-assistant' ) : esc_html__( 'Inactive / Yielding', 'ultimate-seo-assistant' ); ?>
			</span>
		</div>

		<div class="useoa-toggle-row">
			<div class="useoa-toggle-info">
				<label for="useoa_seo_enabled"><?php esc_html_e( 'Enable Search Appearance & Technical SEO', 'ultimate-seo-assistant' ); ?></label>
				<p><?php esc_html_e( 'Manages document titles, meta descriptions, canonical URLs, robots directives, Open Graph, and Schema.org @graph JSON-LD.', 'ultimate-seo-assistant' ); ?></p>
			</div>
			<label class="useoa-switch">
				<input type="checkbox" id="useoa_seo_enabled" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[seo_enabled]" value="1" <?php checked( ! empty( $useoa_opts['seo_enabled'] ) ); ?>>
				<span class="useoa-switch-track"></span>
			</label>
		</div>

		<div class="useoa-toggle-row">
			<div class="useoa-toggle-info">
				<label for="useoa_seo_auto_yield"><?php esc_html_e( 'Auto-Yield to Dedicated SEO Plugins', 'ultimate-seo-assistant' ); ?></label>
				<p><?php esc_html_e( 'Automatically pauses head meta, JSON-LD, and XML sitemap filters if Yoast SEO, Rank Math, AIOSEO, SEOPress, or The SEO Framework is active to prevent duplicate tags.', 'ultimate-seo-assistant' ); ?></p>
			</div>
			<label class="useoa-switch">
				<input type="checkbox" id="useoa_seo_auto_yield" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[seo_auto_yield]" value="1" <?php checked( ! empty( $useoa_opts['seo_auto_yield'] ) ); ?>>
				<span class="useoa-switch-track"></span>
			</label>
		</div>

		<div class="useoa-field useoa-mt-12">
			<label><?php esc_html_e( 'Title Separator Character', 'ultimate-seo-assistant' ); ?></label>
			<div class="useoa-sep-group">
				<?php foreach ( $useoa_separators as $useoa_s ) : ?>
					<label class="useoa-sep-option">
						<input type="radio" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[seo_separator]" value="<?php echo esc_attr( $useoa_s ); ?>" <?php checked( $useoa_sep, $useoa_s ); ?>>
						<span><?php echo esc_html( $useoa_s ); ?></span>
					</label>
				<?php endforeach; ?>
			</div>
		</div>
	</article>

	<article class="useoa-card">
		<div class="useoa-card-head">
			<h3><?php esc_html_e( 'Homepage Snippet & Content Type Templates', 'ultimate-seo-assistant' ); ?></h3>
		</div>

		<div
			class="useoa-serp-preview useoa-mb-16"
			id="useoa-home-serp-preview"
			data-site-name="<?php echo esc_attr( html_entity_decode( $useoa_site_name, ENT_QUOTES, 'UTF-8' ) ); ?>"
			data-tagline="<?php echo esc_attr( html_entity_decode( $useoa_tagline, ENT_QUOTES, 'UTF-8' ) ); ?>"
		>
			<div class="useoa-serp-eyebrow"><?php esc_html_e( 'Homepage Search Preview', 'ultimate-seo-assistant' ); ?></div>
			<div class="useoa-serp-url"><?php echo esc_html( trailingslashit( home_url( '/' ) ) ); ?></div>
			<div class="useoa-serp-title" id="useoa-home-serp-title"><?php echo esc_html( html_entity_decode( trim( $useoa_serp_title ) ?: $useoa_site_name, ENT_QUOTES, 'UTF-8' ) ); ?></div>
			<div class="useoa-serp-desc" id="useoa-home-serp-desc"><?php echo esc_html( html_entity_decode( trim( $useoa_serp_desc ) ?: __( 'Set a clear homepage meta description below to control how your site appears in search results.', 'ultimate-seo-assistant' ), ENT_QUOTES, 'UTF-8' ) ); ?></div>
		</div>

		<p class="useoa-muted useoa-mb-12">
			<?php esc_html_e( 'Smart tags:', 'ultimate-seo-assistant' ); ?>
			<code>{site_title}</code> <code>{tagline}</code> <code>{separator}</code> <code>{title}</code> <code>{excerpt}</code> <code>{category}</code> <code>{author}</code> <code>{year}</code> <code>{archive_title}</code> <code>{archive_description}</code>
		</p>

		<div class="useoa-grid-2">
			<div class="useoa-field">
				<label for="useoa_seo_home_title"><?php esc_html_e( 'Homepage Title Format', 'ultimate-seo-assistant' ); ?></label>
				<input type="text" id="useoa_seo_home_title" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[seo_home_title]" value="<?php echo esc_attr( (string) $useoa_opts['seo_home_title'] ); ?>" class="useoa-input">
			</div>
			<div class="useoa-field">
				<label for="useoa_seo_home_description"><?php esc_html_e( 'Homepage Meta Description', 'ultimate-seo-assistant' ); ?></label>
				<input type="text" id="useoa_seo_home_description" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[seo_home_description]" value="<?php echo esc_attr( (string) $useoa_opts['seo_home_description'] ); ?>" class="useoa-input">
			</div>
			<div class="useoa-field">
				<label for="useoa_seo_post_title"><?php esc_html_e( 'Single Post Title Format', 'ultimate-seo-assistant' ); ?></label>
				<input type="text" id="useoa_seo_post_title" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[seo_post_title]" value="<?php echo esc_attr( (string) $useoa_opts['seo_post_title'] ); ?>" class="useoa-input">
			</div>
			<div class="useoa-field">
				<label for="useoa_seo_post_description"><?php esc_html_e( 'Single Post Description Format', 'ultimate-seo-assistant' ); ?></label>
				<input type="text" id="useoa_seo_post_description" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[seo_post_description]" value="<?php echo esc_attr( (string) $useoa_opts['seo_post_description'] ); ?>" class="useoa-input">
			</div>
			<div class="useoa-field">
				<label for="useoa_seo_page_title"><?php esc_html_e( 'Page Title Format', 'ultimate-seo-assistant' ); ?></label>
				<input type="text" id="useoa_seo_page_title" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[seo_page_title]" value="<?php echo esc_attr( (string) $useoa_opts['seo_page_title'] ); ?>" class="useoa-input">
			</div>
			<div class="useoa-field">
				<label for="useoa_seo_page_description"><?php esc_html_e( 'Page Description Format', 'ultimate-seo-assistant' ); ?></label>
				<input type="text" id="useoa_seo_page_description" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[seo_page_description]" value="<?php echo esc_attr( (string) $useoa_opts['seo_page_description'] ); ?>" class="useoa-input">
			</div>
			<div class="useoa-field">
				<label for="useoa_seo_archive_title"><?php esc_html_e( 'Archive & Taxonomy Title Format', 'ultimate-seo-assistant' ); ?></label>
				<input type="text" id="useoa_seo_archive_title" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[seo_archive_title]" value="<?php echo esc_attr( (string) $useoa_opts['seo_archive_title'] ); ?>" class="useoa-input">
			</div>
			<div class="useoa-field">
				<label for="useoa_seo_archive_description"><?php esc_html_e( 'Archive Description Format', 'ultimate-seo-assistant' ); ?></label>
				<input type="text" id="useoa_seo_archive_description" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[seo_archive_description]" value="<?php echo esc_attr( (string) $useoa_opts['seo_archive_description'] ); ?>" class="useoa-input">
			</div>
		</div>
	</article>

	<article class="useoa-card">
		<div class="useoa-card-head">
			<h3><?php esc_html_e( 'Knowledge Graph, Schema.org @graph & Social Cards', 'ultimate-seo-assistant' ); ?></h3>
		</div>

		<div class="useoa-toggle-row">
			<div class="useoa-toggle-info">
				<label for="useoa_seo_schema_enabled"><?php esc_html_e( 'Output Connected Schema.org @graph JSON-LD', 'ultimate-seo-assistant' ); ?></label>
				<p><?php esc_html_e( 'Outputs Organization/Person, WebSite (with SearchAction), WebPage, BlogPosting, and BreadcrumbList structured data.', 'ultimate-seo-assistant' ); ?></p>
			</div>
			<label class="useoa-switch">
				<input type="checkbox" id="useoa_seo_schema_enabled" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[seo_schema_enabled]" value="1" <?php checked( ! empty( $useoa_opts['seo_schema_enabled'] ) ); ?>>
				<span class="useoa-switch-track"></span>
			</label>
		</div>

		<div class="useoa-grid-3 useoa-mt-12 useoa-mb-16">
			<div class="useoa-field">
				<label for="useoa_seo_kg_type"><?php esc_html_e( 'Entity Type', 'ultimate-seo-assistant' ); ?></label>
				<select id="useoa_seo_kg_type" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[seo_kg_type]" class="useoa-select">
					<option value="Organization" <?php selected( (string) $useoa_opts['seo_kg_type'], 'Organization' ); ?>><?php esc_html_e( 'Organization', 'ultimate-seo-assistant' ); ?></option>
					<option value="Person" <?php selected( (string) $useoa_opts['seo_kg_type'], 'Person' ); ?>><?php esc_html_e( 'Person', 'ultimate-seo-assistant' ); ?></option>
				</select>
			</div>
			<div class="useoa-field">
				<label for="useoa_seo_kg_name"><?php esc_html_e( 'Organization / Person Name', 'ultimate-seo-assistant' ); ?></label>
				<input type="text" id="useoa_seo_kg_name" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[seo_kg_name]" value="<?php echo esc_attr( (string) $useoa_opts['seo_kg_name'] ); ?>" class="useoa-input" placeholder="<?php echo esc_attr( $useoa_site_name ); ?>">
			</div>
			<div class="useoa-field">
				<label for="useoa_seo_kg_logo"><?php esc_html_e( 'Logo URL (defaults to Theme Logo)', 'ultimate-seo-assistant' ); ?></label>
				<input type="url" id="useoa_seo_kg_logo" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[seo_kg_logo]" value="<?php echo esc_attr( (string) $useoa_opts['seo_kg_logo'] ); ?>" class="useoa-input" placeholder="https://example.com/logo.png">
			</div>
		</div>

		<div class="useoa-toggle-row">
			<div class="useoa-toggle-info">
				<label for="useoa_seo_open_graph"><?php esc_html_e( 'Open Graph Meta Tags', 'ultimate-seo-assistant' ); ?></label>
				<p><?php esc_html_e( 'Generates og:title, og:description, og:url, og:type, og:image, and article timestamps for social link previews.', 'ultimate-seo-assistant' ); ?></p>
			</div>
			<label class="useoa-switch">
				<input type="checkbox" id="useoa_seo_open_graph" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[seo_open_graph]" value="1" <?php checked( ! empty( $useoa_opts['seo_open_graph'] ) ); ?>>
				<span class="useoa-switch-track"></span>
			</label>
		</div>

		<div class="useoa-toggle-row">
			<div class="useoa-toggle-info">
				<label for="useoa_seo_twitter_cards"><?php esc_html_e( 'Summary Card Meta Tags', 'ultimate-seo-assistant' ); ?></label>
				<p><?php esc_html_e( 'Outputs twitter:card (summary_large_image), twitter:title, twitter:description, and twitter:image tags.', 'ultimate-seo-assistant' ); ?></p>
			</div>
			<label class="useoa-switch">
				<input type="checkbox" id="useoa_seo_twitter_cards" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[seo_twitter_cards]" value="1" <?php checked( ! empty( $useoa_opts['seo_twitter_cards'] ) ); ?>>
				<span class="useoa-switch-track"></span>
			</label>
		</div>

		<div class="useoa-field useoa-mt-12">
			<label for="useoa_seo_default_social_image"><?php esc_html_e( 'Fallback Social Share Image URL (1200×630 recommended)', 'ultimate-seo-assistant' ); ?></label>
			<input type="url" id="useoa_seo_default_social_image" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[seo_default_social_image]" value="<?php echo esc_attr( (string) $useoa_opts['seo_default_social_image'] ); ?>" class="useoa-input" placeholder="https://example.com/wp-content/uploads/social-share.jpg">
		</div>
	</article>

	<article class="useoa-card">
		<div class="useoa-card-head">
			<h3><?php esc_html_e( 'Search Indexing Controls (Robots noindex)', 'ultimate-seo-assistant' ); ?></h3>
		</div>
		<p class="useoa-muted useoa-mb-12"><?php esc_html_e( 'Check archive or content types you want to exclude from search engine indexing to avoid thin or duplicate content.', 'ultimate-seo-assistant' ); ?></p>

		<div class="useoa-checklist">
			<label class="useoa-check-item">
				<input type="checkbox" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[seo_noindex_search]" value="1" <?php checked( ! empty( $useoa_opts['seo_noindex_search'] ) ); ?>>
				<span><?php esc_html_e( 'Noindex Search Results & 404 Pages (Recommended)', 'ultimate-seo-assistant' ); ?></span>
			</label>
			<label class="useoa-check-item">
				<input type="checkbox" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[seo_noindex_author]" value="1" <?php checked( ! empty( $useoa_opts['seo_noindex_author'] ) ); ?>>
				<span><?php esc_html_e( 'Noindex Author Archives', 'ultimate-seo-assistant' ); ?></span>
			</label>
			<label class="useoa-check-item">
				<input type="checkbox" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[seo_noindex_date]" value="1" <?php checked( ! empty( $useoa_opts['seo_noindex_date'] ) ); ?>>
				<span><?php esc_html_e( 'Noindex Date Archives', 'ultimate-seo-assistant' ); ?></span>
			</label>
			<label class="useoa-check-item">
				<input type="checkbox" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[seo_noindex_categories]" value="1" <?php checked( ! empty( $useoa_opts['seo_noindex_categories'] ) ); ?>>
				<span><?php esc_html_e( 'Noindex Category Archives', 'ultimate-seo-assistant' ); ?></span>
			</label>
			<label class="useoa-check-item">
				<input type="checkbox" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[seo_noindex_tags]" value="1" <?php checked( ! empty( $useoa_opts['seo_noindex_tags'] ) ); ?>>
				<span><?php esc_html_e( 'Noindex Tag Archives', 'ultimate-seo-assistant' ); ?></span>
			</label>
			<label class="useoa-check-item">
				<input type="checkbox" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[seo_post_noindex]" value="1" <?php checked( ! empty( $useoa_opts['seo_post_noindex'] ) ); ?>>
				<span><?php esc_html_e( 'Noindex All Posts (Caution)', 'ultimate-seo-assistant' ); ?></span>
			</label>
			<label class="useoa-check-item">
				<input type="checkbox" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[seo_page_noindex]" value="1" <?php checked( ! empty( $useoa_opts['seo_page_noindex'] ) ); ?>>
				<span><?php esc_html_e( 'Noindex All Pages (Caution)', 'ultimate-seo-assistant' ); ?></span>
			</label>
		</div>
	</article>

	<div class="useoa-form-footer">
		<button type="submit" class="useoa-btn useoa-btn-primary">
			<?php esc_html_e( 'Save Search Appearance Settings', 'ultimate-seo-assistant' ); ?>
		</button>
	</div>
</form>
<?php
};
