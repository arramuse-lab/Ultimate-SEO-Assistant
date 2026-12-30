<?php
/**
 * Search Appearance tab template (Title/Description templates, Robots, Open Graph, Knowledge Graph Schema).
 *
 * @package Digitaluna_Technical_SEO_Assistant
 *
 * @var array<string, mixed> $dtseo_opts
 */

defined( 'ABSPATH' ) || exit;

return static function ( $dtseo_opts ) {
$dtseo_external_seo = \Digitaluna_Technical_SEO_Assistant\Search_Appearance::detect_external_seo_plugin();
$dtseo_is_yielding  = '' !== $dtseo_external_seo && ! empty( $dtseo_opts['seo_auto_yield'] );
$dtseo_separators   = array( '-', '|', '•', '»', '—', '/' );
$dtseo_site_name    = (string) get_bloginfo( 'name' );
$dtseo_tagline      = (string) get_bloginfo( 'description' );
$dtseo_sep          = (string) $dtseo_opts['seo_separator'];
$dtseo_serp_title   = strtr(
	(string) $dtseo_opts['seo_home_title'],
	array(
		'{site_title}' => $dtseo_site_name,
		'{tagline}'    => $dtseo_tagline,
		'{separator}'  => $dtseo_sep,
	)
);
$dtseo_serp_desc    = strtr(
	(string) $dtseo_opts['seo_home_description'],
	array(
		'{site_title}' => $dtseo_site_name,
		'{tagline}'    => $dtseo_tagline,
		'{separator}'  => $dtseo_sep,
	)
);
?>

<form method="post" action="options.php" class="dtseo-form">
	<?php settings_fields( 'digitaluna_technical_seo_assistant_settings_group' ); ?>
	<input type="hidden" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[_active_tab]" value="search-appearance">

	<div class="dtseo-section-header">
		<h2><?php esc_html_e( 'Search Appearance', 'digitaluna-technical-seo-assistant' ); ?></h2>
		<p class="dtseo-muted"><?php esc_html_e( 'Control how your titles, meta descriptions, robots directives, Knowledge Graph Schema.org JSON-LD, and social cards appear in search results.', 'digitaluna-technical-seo-assistant' ); ?></p>
	</div>

	<?php if ( $dtseo_is_yielding ) : ?>
		<div class="dtseo-inline-alert dtseo-inline-alert--info">
			<?php
			printf(
				/* translators: %s: active external SEO plugin name */
				esc_html__( 'Auto-Yield active: %s is currently active, so Digitaluna Technical SEO Assistant is pausing duplicate meta/schema output automatically. Disable Auto-Yield below only if you intend to use Digitaluna Technical SEO Assistant exclusively.', 'digitaluna-technical-seo-assistant' ),
				esc_html( $dtseo_external_seo )
			);
			?>
		</div>
	<?php endif; ?>

	<article class="dtseo-card">
		<div class="dtseo-card-head">
			<h3><?php esc_html_e( 'Global Search Appearance & Title Separator', 'digitaluna-technical-seo-assistant' ); ?></h3>
			<span class="dtseo-badge <?php echo \Digitaluna_Technical_SEO_Assistant\Search_Appearance::is_active() ? 'dtseo-badge--ok' : 'dtseo-badge--neutral'; ?>">
				<?php echo \Digitaluna_Technical_SEO_Assistant\Search_Appearance::is_active() ? esc_html__( 'Active', 'digitaluna-technical-seo-assistant' ) : esc_html__( 'Inactive / Yielding', 'digitaluna-technical-seo-assistant' ); ?>
			</span>
		</div>

		<div class="dtseo-toggle-row">
			<div class="dtseo-toggle-info">
				<label for="dtseo_seo_enabled"><?php esc_html_e( 'Enable Search Appearance & Technical SEO', 'digitaluna-technical-seo-assistant' ); ?></label>
				<p><?php esc_html_e( 'Manages document titles, meta descriptions, canonical URLs, robots directives, Open Graph, and Schema.org @graph JSON-LD.', 'digitaluna-technical-seo-assistant' ); ?></p>
			</div>
			<label class="dtseo-switch">
				<input type="checkbox" id="dtseo_seo_enabled" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[seo_enabled]" value="1" <?php checked( ! empty( $dtseo_opts['seo_enabled'] ) ); ?>>
				<span class="dtseo-switch-track"></span>
			</label>
		</div>

		<div class="dtseo-toggle-row">
			<div class="dtseo-toggle-info">
				<label for="dtseo_seo_auto_yield"><?php esc_html_e( 'Auto-Yield to Dedicated SEO Plugins', 'digitaluna-technical-seo-assistant' ); ?></label>
				<p><?php esc_html_e( 'Automatically pauses head meta, JSON-LD, and XML sitemap filters if Yoast SEO, Rank Math, AIOSEO, SEOPress, or The SEO Framework is active to prevent duplicate tags.', 'digitaluna-technical-seo-assistant' ); ?></p>
			</div>
			<label class="dtseo-switch">
				<input type="checkbox" id="dtseo_seo_auto_yield" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[seo_auto_yield]" value="1" <?php checked( ! empty( $dtseo_opts['seo_auto_yield'] ) ); ?>>
				<span class="dtseo-switch-track"></span>
			</label>
		</div>

		<div class="dtseo-toggle-row">
			<div class="dtseo-toggle-info">
				<label for="dtseo_seo_editor_indicators"><?php esc_html_e( 'Post & Page Editor SEO & Readability Indicators', 'digitaluna-technical-seo-assistant' ); ?></label>
				<p><?php esc_html_e( 'Displays the expandable live SEO, Readability, Schema & News indicator panel inside the Block Editor and Classic Editor. Turn off to disable all editor metabox UI and scripts while keeping frontend SEO active.', 'digitaluna-technical-seo-assistant' ); ?></p>
			</div>
			<label class="dtseo-switch">
				<input type="checkbox" id="dtseo_seo_editor_indicators" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[seo_editor_indicators]" value="1" <?php checked( ! empty( $dtseo_opts['seo_editor_indicators'] ) ); ?>>
				<span class="dtseo-switch-track"></span>
			</label>
		</div>

		<div class="dtseo-field dtseo-mt-12">
			<label><?php esc_html_e( 'Title Separator Character', 'digitaluna-technical-seo-assistant' ); ?></label>
			<div class="dtseo-sep-group">
				<?php foreach ( $dtseo_separators as $dtseo_s ) : ?>
					<label class="dtseo-sep-option">
						<input type="radio" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[seo_separator]" value="<?php echo esc_attr( $dtseo_s ); ?>" <?php checked( $dtseo_sep, $dtseo_s ); ?>>
						<span><?php echo esc_html( $dtseo_s ); ?></span>
					</label>
				<?php endforeach; ?>
			</div>
		</div>
	</article>

	<article class="dtseo-card">
		<div class="dtseo-card-head">
			<h3><?php esc_html_e( 'Homepage Snippet & Content Type Templates', 'digitaluna-technical-seo-assistant' ); ?></h3>
		</div>

		<div
			class="dtseo-serp-preview dtseo-mb-16"
			id="dtseo-home-serp-preview"
			data-site-name="<?php echo esc_attr( html_entity_decode( $dtseo_site_name, ENT_QUOTES, 'UTF-8' ) ); ?>"
			data-tagline="<?php echo esc_attr( html_entity_decode( $dtseo_tagline, ENT_QUOTES, 'UTF-8' ) ); ?>"
		>
			<div class="dtseo-serp-eyebrow"><?php esc_html_e( 'Homepage Search Preview', 'digitaluna-technical-seo-assistant' ); ?></div>
			<div class="dtseo-serp-url"><?php echo esc_html( trailingslashit( home_url( '/' ) ) ); ?></div>
			<div class="dtseo-serp-title" id="dtseo-home-serp-title"><?php echo esc_html( html_entity_decode( trim( $dtseo_serp_title ) ?: $dtseo_site_name, ENT_QUOTES, 'UTF-8' ) ); ?></div>
			<div class="dtseo-serp-desc" id="dtseo-home-serp-desc"><?php echo esc_html( html_entity_decode( trim( $dtseo_serp_desc ) ?: __( 'Set a clear homepage meta description below to control how your site appears in search results.', 'digitaluna-technical-seo-assistant' ), ENT_QUOTES, 'UTF-8' ) ); ?></div>
		</div>

		<p class="dtseo-muted dtseo-mb-12">
			<?php esc_html_e( 'Smart tags:', 'digitaluna-technical-seo-assistant' ); ?>
			<code>{site_title}</code> <code>{tagline}</code> <code>{separator}</code> <code>{title}</code> <code>{excerpt}</code> <code>{category}</code> <code>{author}</code> <code>{year}</code> <code>{archive_title}</code> <code>{archive_description}</code> <code>{page}</code>
		</p>

		<div class="dtseo-grid-2">
			<div class="dtseo-field">
				<label for="dtseo_seo_home_title"><?php esc_html_e( 'Homepage Title Format', 'digitaluna-technical-seo-assistant' ); ?></label>
				<input type="text" id="dtseo_seo_home_title" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[seo_home_title]" value="<?php echo esc_attr( (string) $dtseo_opts['seo_home_title'] ); ?>" class="dtseo-input">
			</div>
			<div class="dtseo-field">
				<label for="dtseo_seo_home_description"><?php esc_html_e( 'Homepage Meta Description', 'digitaluna-technical-seo-assistant' ); ?></label>
				<input type="text" id="dtseo_seo_home_description" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[seo_home_description]" value="<?php echo esc_attr( (string) $dtseo_opts['seo_home_description'] ); ?>" class="dtseo-input">
			</div>
			<div class="dtseo-field">
				<label for="dtseo_seo_post_title"><?php esc_html_e( 'Single Post Title Format', 'digitaluna-technical-seo-assistant' ); ?></label>
				<input type="text" id="dtseo_seo_post_title" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[seo_post_title]" value="<?php echo esc_attr( (string) $dtseo_opts['seo_post_title'] ); ?>" class="dtseo-input">
			</div>
			<div class="dtseo-field">
				<label for="dtseo_seo_post_description"><?php esc_html_e( 'Single Post Description Format', 'digitaluna-technical-seo-assistant' ); ?></label>
				<input type="text" id="dtseo_seo_post_description" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[seo_post_description]" value="<?php echo esc_attr( (string) $dtseo_opts['seo_post_description'] ); ?>" class="dtseo-input">
			</div>
			<div class="dtseo-field">
				<label for="dtseo_seo_page_title"><?php esc_html_e( 'Page Title Format', 'digitaluna-technical-seo-assistant' ); ?></label>
				<input type="text" id="dtseo_seo_page_title" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[seo_page_title]" value="<?php echo esc_attr( (string) $dtseo_opts['seo_page_title'] ); ?>" class="dtseo-input">
			</div>
			<div class="dtseo-field">
				<label for="dtseo_seo_page_description"><?php esc_html_e( 'Page Description Format', 'digitaluna-technical-seo-assistant' ); ?></label>
				<input type="text" id="dtseo_seo_page_description" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[seo_page_description]" value="<?php echo esc_attr( (string) $dtseo_opts['seo_page_description'] ); ?>" class="dtseo-input">
			</div>
			<div class="dtseo-field">
				<label for="dtseo_seo_archive_title"><?php esc_html_e( 'Archive & Taxonomy Title Format', 'digitaluna-technical-seo-assistant' ); ?></label>
				<input type="text" id="dtseo_seo_archive_title" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[seo_archive_title]" value="<?php echo esc_attr( (string) $dtseo_opts['seo_archive_title'] ); ?>" class="dtseo-input">
			</div>
			<div class="dtseo-field">
				<label for="dtseo_seo_archive_description"><?php esc_html_e( 'Archive Description Format', 'digitaluna-technical-seo-assistant' ); ?></label>
				<input type="text" id="dtseo_seo_archive_description" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[seo_archive_description]" value="<?php echo esc_attr( (string) $dtseo_opts['seo_archive_description'] ); ?>" class="dtseo-input">
			</div>
		</div>
	</article>

	<article class="dtseo-card">
		<div class="dtseo-card-head">
			<h3><?php esc_html_e( 'Knowledge Graph, Schema.org @graph, Breadcrumbs & Social Cards', 'digitaluna-technical-seo-assistant' ); ?></h3>
		</div>

		<div class="dtseo-toggle-row">
			<div class="dtseo-toggle-info">
				<label for="dtseo_seo_schema_enabled"><?php esc_html_e( 'Output Connected Schema.org @graph JSON-LD', 'digitaluna-technical-seo-assistant' ); ?></label>
				<p><?php esc_html_e( 'Outputs Organization/Person, WebSite (with SearchAction), WebPage/AboutPage/ContactPage, and Article/BlogPosting/NewsArticle structured data.', 'digitaluna-technical-seo-assistant' ); ?></p>
			</div>
			<label class="dtseo-switch">
				<input type="checkbox" id="dtseo_seo_schema_enabled" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[seo_schema_enabled]" value="1" <?php checked( ! empty( $dtseo_opts['seo_schema_enabled'] ) ); ?>>
				<span class="dtseo-switch-track"></span>
			</label>
		</div>

		<div class="dtseo-toggle-row">
			<div class="dtseo-toggle-info">
				<label for="dtseo_seo_breadcrumbs_enabled"><?php esc_html_e( 'Enable Breadcrumbs (BreadcrumbList Schema & Shortcode)', 'digitaluna-technical-seo-assistant' ); ?></label>
				<p>
					<?php esc_html_e( 'Outputs connected BreadcrumbList JSON-LD across posts, pages, and archives, and activates the optional', 'digitaluna-technical-seo-assistant' ); ?>
					<code>[dtseo_breadcrumbs]</code>
					<?php esc_html_e( 'shortcode. Disable if your active theme already renders its own breadcrumb schema to avoid duplicates.', 'digitaluna-technical-seo-assistant' ); ?>
				</p>
			</div>
			<label class="dtseo-switch">
				<input type="checkbox" id="dtseo_seo_breadcrumbs_enabled" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[seo_breadcrumbs_enabled]" value="1" <?php checked( ! empty( $dtseo_opts['seo_breadcrumbs_enabled'] ) ); ?>>
				<span class="dtseo-switch-track"></span>
			</label>
		</div>

		<div class="dtseo-grid-3 dtseo-mt-12 dtseo-mb-16">
			<div class="dtseo-field">
				<label for="dtseo_seo_kg_type"><?php esc_html_e( 'Entity Type', 'digitaluna-technical-seo-assistant' ); ?></label>
				<select id="dtseo_seo_kg_type" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[seo_kg_type]" class="dtseo-select">
					<option value="Organization" <?php selected( (string) $dtseo_opts['seo_kg_type'], 'Organization' ); ?>><?php esc_html_e( 'Organization', 'digitaluna-technical-seo-assistant' ); ?></option>
					<option value="Person" <?php selected( (string) $dtseo_opts['seo_kg_type'], 'Person' ); ?>><?php esc_html_e( 'Person', 'digitaluna-technical-seo-assistant' ); ?></option>
				</select>
			</div>
			<div class="dtseo-field">
				<label for="dtseo_seo_kg_name"><?php esc_html_e( 'Organization / Person Name', 'digitaluna-technical-seo-assistant' ); ?></label>
				<input type="text" id="dtseo_seo_kg_name" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[seo_kg_name]" value="<?php echo esc_attr( (string) $dtseo_opts['seo_kg_name'] ); ?>" class="dtseo-input" placeholder="<?php echo esc_attr( $dtseo_site_name ); ?>">
			</div>
			<div class="dtseo-field">
				<label for="dtseo_seo_kg_logo"><?php esc_html_e( 'Logo URL (defaults to Theme Logo)', 'digitaluna-technical-seo-assistant' ); ?></label>
				<input type="url" id="dtseo_seo_kg_logo" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[seo_kg_logo]" value="<?php echo esc_attr( (string) $dtseo_opts['seo_kg_logo'] ); ?>" class="dtseo-input" placeholder="https://example.com/logo.png">
			</div>
		</div>

		<div class="dtseo-toggle-row">
			<div class="dtseo-toggle-info">
				<label for="dtseo_seo_open_graph"><?php esc_html_e( 'Open Graph Meta Tags', 'digitaluna-technical-seo-assistant' ); ?></label>
				<p><?php esc_html_e( 'Generates og:title, og:description, og:url, og:type, og:image, and article timestamps for social link previews.', 'digitaluna-technical-seo-assistant' ); ?></p>
			</div>
			<label class="dtseo-switch">
				<input type="checkbox" id="dtseo_seo_open_graph" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[seo_open_graph]" value="1" <?php checked( ! empty( $dtseo_opts['seo_open_graph'] ) ); ?>>
				<span class="dtseo-switch-track"></span>
			</label>
		</div>

		<div class="dtseo-toggle-row">
			<div class="dtseo-toggle-info">
				<label for="dtseo_seo_twitter_cards"><?php esc_html_e( 'Summary Card Meta Tags', 'digitaluna-technical-seo-assistant' ); ?></label>
				<p><?php esc_html_e( 'Outputs twitter:card (summary_large_image), twitter:title, twitter:description, and twitter:image tags.', 'digitaluna-technical-seo-assistant' ); ?></p>
			</div>
			<label class="dtseo-switch">
				<input type="checkbox" id="dtseo_seo_twitter_cards" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[seo_twitter_cards]" value="1" <?php checked( ! empty( $dtseo_opts['seo_twitter_cards'] ) ); ?>>
				<span class="dtseo-switch-track"></span>
			</label>
		</div>

		<div class="dtseo-field dtseo-mt-12">
			<label for="dtseo_seo_default_social_image"><?php esc_html_e( 'Fallback Social Share Image URL (1200×630 recommended)', 'digitaluna-technical-seo-assistant' ); ?></label>
			<input type="url" id="dtseo_seo_default_social_image" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[seo_default_social_image]" value="<?php echo esc_attr( (string) $dtseo_opts['seo_default_social_image'] ); ?>" class="dtseo-input" placeholder="https://example.com/wp-content/uploads/social-share.jpg">
		</div>
	</article>

	<article class="dtseo-card">
		<div class="dtseo-card-head">
			<h3><?php esc_html_e( 'Archive Pagination Hygiene & Search Indexing Controls', 'digitaluna-technical-seo-assistant' ); ?></h3>
		</div>

		<div class="dtseo-toggle-row">
			<div class="dtseo-toggle-info">
				<label for="dtseo_seo_omit_paginated_meta_desc"><?php esc_html_e( 'Omit Duplicate Meta, OG & Twitter Descriptions on Paginated Archives (Page 2+)', 'digitaluna-technical-seo-assistant' ); ?></label>
				<p><?php esc_html_e( 'Prevents duplicate search snippets across /page/2/, /blog/page/2/, category, CPT, and author pagination while keeping index, follow and self-referencing canonical URLs intact.', 'digitaluna-technical-seo-assistant' ); ?></p>
			</div>
			<label class="dtseo-switch">
				<input type="checkbox" id="dtseo_seo_omit_paginated_meta_desc" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[seo_omit_paginated_meta_desc]" value="1" <?php checked( ! empty( $dtseo_opts['seo_omit_paginated_meta_desc'] ) ); ?>>
				<span class="dtseo-switch-track"></span>
			</label>
		</div>

		<div class="dtseo-toggle-row dtseo-mb-16">
			<div class="dtseo-toggle-info">
				<label for="dtseo_seo_paginated_archive_cleanup"><?php esc_html_e( 'Append Page Number to Paginated Titles & Hide Repeated Archive Descriptions (Page 2+)', 'digitaluna-technical-seo-assistant' ); ?></label>
				<p><?php esc_html_e( 'Adds the page number to <title> on page 2+ archives and suppresses repeated page-1 archive/author description copy via get_the_archive_description so Google differentiates paginated pages by their article lists.', 'digitaluna-technical-seo-assistant' ); ?></p>
			</div>
			<label class="dtseo-switch">
				<input type="checkbox" id="dtseo_seo_paginated_archive_cleanup" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[seo_paginated_archive_cleanup]" value="1" <?php checked( ! empty( $dtseo_opts['seo_paginated_archive_cleanup'] ) ); ?>>
				<span class="dtseo-switch-track"></span>
			</label>
		</div>

		<p class="dtseo-muted dtseo-mb-12"><?php esc_html_e( 'Check archive or content types you want to exclude from search engine indexing (robots noindex) to avoid thin or duplicate content.', 'digitaluna-technical-seo-assistant' ); ?></p>

		<div class="dtseo-checklist">
			<label class="dtseo-check-item">
				<input type="checkbox" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[seo_noindex_search]" value="1" <?php checked( ! empty( $dtseo_opts['seo_noindex_search'] ) ); ?>>
				<span><?php esc_html_e( 'Noindex Search Results & 404 Pages (Recommended)', 'digitaluna-technical-seo-assistant' ); ?></span>
			</label>
			<label class="dtseo-check-item">
				<input type="checkbox" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[seo_noindex_author]" value="1" <?php checked( ! empty( $dtseo_opts['seo_noindex_author'] ) ); ?>>
				<span><?php esc_html_e( 'Noindex Author Archives (leave unchecked on news/multi-author sites so author profiles remain indexable)', 'digitaluna-technical-seo-assistant' ); ?></span>
			</label>
			<label class="dtseo-check-item">
				<input type="checkbox" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[seo_noindex_date]" value="1" <?php checked( ! empty( $dtseo_opts['seo_noindex_date'] ) ); ?>>
				<span><?php esc_html_e( 'Noindex Date Archives', 'digitaluna-technical-seo-assistant' ); ?></span>
			</label>
			<label class="dtseo-check-item">
				<input type="checkbox" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[seo_noindex_categories]" value="1" <?php checked( ! empty( $dtseo_opts['seo_noindex_categories'] ) ); ?>>
				<span><?php esc_html_e( 'Noindex Category Archives', 'digitaluna-technical-seo-assistant' ); ?></span>
			</label>
			<label class="dtseo-check-item">
				<input type="checkbox" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[seo_noindex_tags]" value="1" <?php checked( ! empty( $dtseo_opts['seo_noindex_tags'] ) ); ?>>
				<span><?php esc_html_e( 'Noindex Tag Archives', 'digitaluna-technical-seo-assistant' ); ?></span>
			</label>
			<label class="dtseo-check-item">
				<input type="checkbox" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[seo_post_noindex]" value="1" <?php checked( ! empty( $dtseo_opts['seo_post_noindex'] ) ); ?>>
				<span><?php esc_html_e( 'Noindex All Posts (Caution)', 'digitaluna-technical-seo-assistant' ); ?></span>
			</label>
			<label class="dtseo-check-item">
				<input type="checkbox" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[seo_page_noindex]" value="1" <?php checked( ! empty( $dtseo_opts['seo_page_noindex'] ) ); ?>>
				<span><?php esc_html_e( 'Noindex All Pages (Caution)', 'digitaluna-technical-seo-assistant' ); ?></span>
			</label>
		</div>
	</article>

	<div class="dtseo-form-footer">
		<button type="submit" class="dtseo-btn dtseo-btn-primary">
			<?php esc_html_e( 'Save Search Appearance Settings', 'digitaluna-technical-seo-assistant' ); ?>
		</button>
	</div>
</form>
<?php
};
