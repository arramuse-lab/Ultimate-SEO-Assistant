<?php
/**
 * Search Appearance module: SEO Title/Description templates, Robots, Canonicals,
 * Open Graph, Twitter Cards, Knowledge Graph Schema.org @graph JSON-LD,
 * 5-plugin Auto-Yield, and Per-Post/Page SEO Metabox with live SERP preview.
 *
 * @package Digitaluna_Technical_SEO_Assistant
 */

namespace Digitaluna_Technical_SEO_Assistant;

defined( 'ABSPATH' ) || exit;

/**
 * Manages WordPress Search Appearance metadata, structured data, and editor metabox.
 */
class Search_Appearance {

	/**
	 * Register Search Appearance frontend & editor hooks.
	 */
	public function register_hooks() {
		if ( is_admin() ) {
			add_action( 'add_meta_boxes', array( $this, 'register_metabox' ) );
			add_action( 'save_post', array( $this, 'save_metabox' ), 10, 2 );
			add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_metabox_assets' ) );
		}

		// Always register breadcrumb shortcodes so disabling breadcrumbs renders empty output cleanly instead of raw shortcode text.
		if ( function_exists( 'add_shortcode' ) ) {
			add_shortcode( 'dtseo_breadcrumbs', array( $this, 'shortcode_breadcrumbs' ) );
			add_shortcode( 'digitaluna_technical_seo_assistant_breadcrumbs', array( $this, 'shortcode_breadcrumbs' ) );
		}

		if ( ! self::is_active() ) {
			return;
		}

		add_filter( 'document_title_separator', array( $this, 'filter_title_separator' ), 20 );
		add_filter( 'pre_get_document_title', array( $this, 'filter_document_title' ), 20 );
		add_filter( 'wp_robots', array( $this, 'filter_wp_robots' ), 20 );
		add_action( 'wp_head', array( $this, 'output_head_meta' ), 2 );
		add_filter( 'get_canonical_url', array( $this, 'filter_singular_canonical' ), 20, 2 );
		add_filter( 'get_the_archive_description', array( $this, 'filter_paginated_archive_description' ), 20 );
		add_filter( 'get_the_excerpt', array( $this, 'filter_leaked_editorial_excerpt' ), 15, 2 );

		// Prevent duplicate/conflicting Open Graph & Twitter Card tags from Jetpack when ours are active.
		if ( Options::is_enabled( 'seo_open_graph' ) || Options::is_enabled( 'seo_twitter_cards' ) ) {
			add_filter( 'jetpack_enable_open_graph', '__return_false', 99 );
		}
	}

	/**
	 * Enqueue metabox CSS and JS strictly on public post-editor screens.
	 *
	 * @param mixed $hook_suffix Current admin screen hook suffix.
	 */
	public function enqueue_metabox_assets( $hook_suffix = '' ) {
		if ( ! in_array( (string) $hook_suffix, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! ( $screen instanceof \WP_Screen ) || '' === (string) $screen->post_type || 'attachment' === $screen->post_type ) {
			return;
		}

		$post_type_obj = get_post_type_object( $screen->post_type );
		if ( ! ( $post_type_obj instanceof \WP_Post_Type ) || empty( $post_type_obj->public ) ) {
			return;
		}

		wp_enqueue_style(
			'digitaluna-technical-seo-assistant-metabox',
			DIGITALUNA_TECHNICAL_SEO_ASSISTANT_URL . 'admin/css/metabox.css',
			array(),
			DIGITALUNA_TECHNICAL_SEO_ASSISTANT_VERSION
		);

		wp_enqueue_script(
			'digitaluna-technical-seo-assistant-metabox',
			DIGITALUNA_TECHNICAL_SEO_ASSISTANT_URL . 'admin/js/metabox.js',
			array(),
			DIGITALUNA_TECHNICAL_SEO_ASSISTANT_VERSION,
			true
		);
	}

	/**
	 * Detect whether one of the 5 major dedicated SEO plugins is already active.
	 *
	 * @return string Detected plugin name, or empty string if none.
	 */
	public static function detect_external_seo_plugin() {
		if ( defined( 'WPSEO_VERSION' ) || class_exists( 'WPSEO_Frontend', false ) ) {
			return 'Yoast SEO';
		}
		if ( defined( 'RANK_MATH_VERSION' ) || class_exists( 'RankMath', false ) ) {
			return 'Rank Math SEO';
		}
		if ( defined( 'AIOSEO_VERSION' ) || function_exists( 'aioseo' ) ) {
			return 'All in One SEO';
		}
		if ( defined( 'SEOPRESS_VERSION' ) || function_exists( 'seopress_init' ) ) {
			return 'SEOPress';
		}
		if ( defined( 'THE_SEO_FRAMEWORK_VERSION' ) || function_exists( 'the_seo_framework' ) ) {
			return 'The SEO Framework';
		}
		return '';
	}

	/**
	 * Determine if Digitaluna Technical SEO Assistant Search Appearance output should run.
	 *
	 * @return bool
	 */
	public static function is_active() {
		if ( ! Options::is_enabled( 'seo_enabled' ) ) {
			return false;
		}

		if ( Options::is_enabled( 'seo_auto_yield' ) && '' !== self::detect_external_seo_plugin() ) {
			return false;
		}

		return true;
	}

	/**
	 * Filter WordPress document title separator.
	 *
	 * @param mixed $sep Default separator.
	 * @return string
	 */
	public function filter_title_separator( $sep ) {
		$custom = trim( (string) Options::get( 'seo_separator', '-' ) );
		return '' !== $custom ? $custom : (string) $sep;
	}

	/**
	 * Compute resolved SEO title for the current query context.
	 *
	 * @param mixed $title Existing pre-filtered title.
	 * @return string
	 */
	public function filter_document_title( $title ) {
		$resolved = $this->resolve_title();
		return '' !== $resolved ? $resolved : (string) $title;
	}

	/**
	 * Determine current pagination number (>= 1) across archives, blog home, and multi-page singular views.
	 *
	 * @return int
	 */
	public function get_current_page_number() {
		$paged = function_exists( 'get_query_var' ) ? (int) get_query_var( 'paged', 0 ) : 0;
		$page  = function_exists( 'get_query_var' ) ? (int) get_query_var( 'page', 0 ) : 0;
		return max( 1, $paged, $page );
	}

	/**
	 * Determine whether the current view is page 2+ of an archive, blog index, category, CPT archive, or author archive.
	 *
	 * @return bool
	 */
	public function is_paginated_archive() {
		if ( is_singular() ) {
			return false;
		}
		if ( function_exists( 'is_paged' ) && is_paged() ) {
			return true;
		}
		return $this->get_current_page_number() >= 2;
	}

	/**
	 * Suppress repeated page-1 archive/category/author descriptions on page 2+ when enabled.
	 *
	 * @param mixed $description Archive description HTML.
	 * @return string
	 */
	public function filter_paginated_archive_description( $description ) {
		if ( $this->is_paginated_archive() && Options::is_enabled( 'seo_paginated_archive_cleanup' ) ) {
			return '';
		}
		return (string) $description;
	}

	/**
	 * Append localized "Page N" segment to paginated titles when not already present.
	 *
	 * @param string $resolved_title Resolved title string.
	 * @param string $template       Original template used to build the title.
	 * @return string
	 */
	private function maybe_append_page_to_title( $resolved_title, $template = '' ) {
		if ( '' === $resolved_title || ! Options::is_enabled( 'seo_paginated_archive_cleanup' ) ) {
			return $resolved_title;
		}

		$page_num = $this->get_current_page_number();
		if ( $page_num < 2 || false !== strpos( (string) $template, '{page}' ) ) {
			return $resolved_title;
		}

		/* translators: %d: current pagination page number (2 or higher) */
		$page_label = sprintf( __( 'Page %d', 'digitaluna-technical-seo-assistant' ), $page_num );
		if ( false !== stripos( $resolved_title, $page_label ) ) {
			return $resolved_title;
		}

		$extra_labels = array( 'page' );
		if ( function_exists( 'apply_filters' ) ) {
			$filtered_labels = apply_filters( 'digitaluna_technical_seo_assistant_pagination_labels', $extra_labels, $page_num );
			if ( is_array( $filtered_labels ) ) {
				$extra_labels = $filtered_labels;
			}
		}

		$escaped_labels = array();
		foreach ( $extra_labels as $lbl ) {
			$trimmed = trim( (string) $lbl );
			if ( '' !== $trimmed ) {
				$escaped_labels[] = preg_quote( $trimmed, '/' );
			}
		}

		if ( ! empty( $escaped_labels ) && 1 === preg_match( '/\b(?:' . implode( '|', $escaped_labels ) . ')\s+' . $page_num . '\b/iu', $resolved_title ) ) {
			return $resolved_title;
		}

		$sep       = trim( (string) Options::get( 'seo_separator', '-' ) );
		$sep       = '' !== $sep ? $sep : '-';
		$site_name = html_entity_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' );
		$suffix    = ' ' . $sep . ' ' . $site_name;

		if ( '' !== $site_name && strlen( $resolved_title ) > strlen( $suffix ) && substr( $resolved_title, -strlen( $suffix ) ) === $suffix ) {
			return substr( $resolved_title, 0, -strlen( $suffix ) ) . ' ' . $sep . ' ' . $page_label . $suffix;
		}

		return $resolved_title . ' ' . $sep . ' ' . $page_label;
	}

	/**
	 * Resolve page title using per-post override or Search Appearance template.
	 *
	 * @return string
	 */
	public function resolve_title() {
		if ( is_front_page() ) {
			if ( is_singular() ) {
				$front_post = get_queried_object();
				if ( $front_post instanceof \WP_Post ) {
					$custom = trim( (string) get_post_meta( $front_post->ID, '_digitaluna_technical_seo_assistant_seo_title', true ) );
					if ( '' !== $custom ) {
						return $this->maybe_append_page_to_title( $this->parse_vars( $custom, $front_post ), $custom );
					}
				}
			}

			$template = (string) Options::get( 'seo_home_title', '{site_title} {separator} {tagline}' );
			return $this->maybe_append_page_to_title( $this->parse_vars( $template ), $template );
		}

		if ( is_home() ) {
			$posts_page_id = (int) get_option( 'page_for_posts', 0 );
			$posts_page    = $posts_page_id > 0 ? get_post( $posts_page_id ) : null;
			if ( $posts_page instanceof \WP_Post ) {
				$custom = trim( (string) get_post_meta( $posts_page->ID, '_digitaluna_technical_seo_assistant_seo_title', true ) );
				if ( '' !== $custom ) {
					return $this->maybe_append_page_to_title( $this->parse_vars( $custom, $posts_page ), $custom );
				}

				$template = (string) Options::get( 'seo_page_title', '{title} {separator} {site_title}' );
				return $this->maybe_append_page_to_title( $this->parse_vars( $template, $posts_page ), $template );
			}

			$template = (string) Options::get( 'seo_home_title', '{site_title} {separator} {tagline}' );
			return $this->maybe_append_page_to_title( $this->parse_vars( $template ), $template );
		}

		if ( is_singular() ) {
			$post = get_queried_object();
			if ( $post instanceof \WP_Post ) {
				$custom = trim( (string) get_post_meta( $post->ID, '_digitaluna_technical_seo_assistant_seo_title', true ) );
				if ( '' !== $custom ) {
					return $this->maybe_append_page_to_title( $this->parse_vars( $custom, $post ), $custom );
				}

				$opt_key  = 'page' === $post->post_type ? 'seo_page_title' : 'seo_post_title';
				$template = (string) Options::get( $opt_key, '{title} {separator} {site_title}' );
				return $this->maybe_append_page_to_title( $this->parse_vars( $template, $post ), $template );
			}
		}

		if ( is_archive() ) {
			$template = (string) Options::get( 'seo_archive_title', '{archive_title} {separator} {site_title}' );
			return $this->maybe_append_page_to_title( $this->parse_vars( $template ), $template );
		}

		return '';
	}

	/**
	 * Resolve meta description (trimmed cleanly to ~160 chars on word boundaries).
	 * Returns empty string on paginated archives (page 2+) when duplicate-description omission is enabled.
	 *
	 * @return string
	 */
	public function resolve_description() {
		if ( $this->is_paginated_archive() && Options::is_enabled( 'seo_omit_paginated_meta_desc' ) ) {
			return '';
		}

		$raw = '';

		if ( is_front_page() ) {
			$front_post = is_singular() ? get_queried_object() : null;
			if ( $front_post instanceof \WP_Post ) {
				$custom = trim( (string) get_post_meta( $front_post->ID, '_digitaluna_technical_seo_assistant_seo_desc', true ) );
				if ( '' !== $custom ) {
					$raw = $this->parse_vars( $custom, $front_post );
				}
			}

			if ( '' === $raw ) {
				$template = (string) Options::get( 'seo_home_description', '{tagline}' );
				$raw      = $this->parse_vars( $template, $front_post instanceof \WP_Post ? $front_post : null );
			}

			if ( '' === $raw && $front_post instanceof \WP_Post ) {
				$raw = $this->extract_post_excerpt( $front_post );
			}
		} elseif ( is_home() ) {
			$posts_page_id = (int) get_option( 'page_for_posts', 0 );
			$posts_page    = $posts_page_id > 0 ? get_post( $posts_page_id ) : null;
			if ( $posts_page instanceof \WP_Post ) {
				$custom = trim( (string) get_post_meta( $posts_page->ID, '_digitaluna_technical_seo_assistant_seo_desc', true ) );
				if ( '' !== $custom ) {
					$raw = $this->parse_vars( $custom, $posts_page );
				} else {
					$template = (string) Options::get( 'seo_page_description', '{excerpt}' );
					$raw      = $this->parse_vars( $template, $posts_page );
				}
			} else {
				$template = (string) Options::get( 'seo_home_description', '{tagline}' );
				$raw      = $this->parse_vars( $template );
			}
		} elseif ( is_singular() ) {
			$post = get_queried_object();
			if ( $post instanceof \WP_Post ) {
				$custom = trim( (string) get_post_meta( $post->ID, '_digitaluna_technical_seo_assistant_seo_desc', true ) );
				if ( '' !== $custom ) {
					$raw = $this->parse_vars( $custom, $post );
				} else {
					$opt_key  = 'page' === $post->post_type ? 'seo_page_description' : 'seo_post_description';
					$template = (string) Options::get( $opt_key, '{excerpt}' );
					$raw      = $this->parse_vars( $template, $post );
				}
			}
		} elseif ( is_archive() ) {
			$template = (string) Options::get( 'seo_archive_description', '{archive_description}' );
			$raw      = $this->parse_vars( $template );
		}

		return self::trim_text( $raw, 160 );
	}

	/**
	 * Filter native WordPress wp_robots directives.
	 *
	 * @param mixed $robots Existing robots directives.
	 * @return array<string, mixed>
	 */
	public function filter_wp_robots( $robots ) {
		if ( ! is_array( $robots ) ) {
			$robots = array();
		}

		if ( ( is_search() || is_404() ) && Options::is_enabled( 'seo_noindex_search' ) ) {
			$robots['noindex'] = true;
			$robots['follow']  = true;
			return $robots;
		}

		if ( is_category() && Options::is_enabled( 'seo_noindex_categories' ) ) {
			$robots['noindex'] = true;
			$robots['follow']  = true;
		} elseif ( is_tag() && Options::is_enabled( 'seo_noindex_tags' ) ) {
			$robots['noindex'] = true;
			$robots['follow']  = true;
		} elseif ( is_author() && Options::is_enabled( 'seo_noindex_author' ) ) {
			$robots['noindex'] = true;
			$robots['follow']  = true;
		} elseif ( is_date() && Options::is_enabled( 'seo_noindex_date' ) ) {
			$robots['noindex'] = true;
			$robots['follow']  = true;
		} elseif ( is_home() && ! is_front_page() ) {
			$posts_page_id = (int) get_option( 'page_for_posts', 0 );
			if ( $posts_page_id > 0 ) {
				$post_noindex = ! empty( get_post_meta( $posts_page_id, '_digitaluna_technical_seo_assistant_seo_noindex', true ) );
				if ( $post_noindex || Options::is_enabled( 'seo_page_noindex' ) ) {
					$robots['noindex'] = true;
				}
				if ( ! empty( get_post_meta( $posts_page_id, '_digitaluna_technical_seo_assistant_seo_nofollow', true ) ) ) {
					$robots['nofollow'] = true;
				}
			}
		} elseif ( is_singular() ) {
			$post = get_queried_object();
			if ( $post instanceof \WP_Post ) {
				$post_noindex = ! empty( get_post_meta( $post->ID, '_digitaluna_technical_seo_assistant_seo_noindex', true ) );
				$type_noindex = ( 'page' === $post->post_type && Options::is_enabled( 'seo_page_noindex' ) )
					|| ( 'post' === $post->post_type && Options::is_enabled( 'seo_post_noindex' ) );

				if ( $post_noindex || $type_noindex ) {
					$robots['noindex'] = true;
				}
				if ( ! empty( get_post_meta( $post->ID, '_digitaluna_technical_seo_assistant_seo_nofollow', true ) ) ) {
					$robots['nofollow'] = true;
				}
			}
		}

		return $robots;
	}

	/**
	 * Allow per-post custom canonical URL override on singular posts/pages.
	 *
	 * @param mixed $canonical_url Core canonical URL.
	 * @param mixed $post          WP_Post object.
	 * @return string
	 */
	public function filter_singular_canonical( $canonical_url, $post = null ) {
		if ( $post instanceof \WP_Post ) {
			$custom = trim( (string) get_post_meta( $post->ID, '_digitaluna_technical_seo_assistant_seo_canonical', true ) );
			if ( '' !== $custom ) {
				return esc_url_raw( $custom );
			}
		}
		return (string) $canonical_url;
	}

	/**
	 * Print meta description, non-singular canonical, Open Graph, Twitter Cards, and Schema.org @graph JSON-LD.
	 */
	public function output_head_meta() {
		$title       = $this->resolve_title();
		$description = $this->resolve_description();
		$current_url = $this->resolve_current_url();
		$image_url   = $this->resolve_social_image();

		if ( '' === $title ) {
			$title = wp_get_document_title();
		}

		// Meta description.
		if ( '' !== $description ) {
			echo '<meta name="description" content="' . esc_attr( $description ) . '">' . "\n";
		}

		// Canonical on home & archive views (WP core already prints rel_canonical() on singular views).
		if ( ! is_singular() && ! is_search() && ! is_404() && '' !== $current_url ) {
			echo '<link rel="canonical" href="' . esc_url( $current_url ) . '">' . "\n";
		}

		// Open Graph tags.
		if ( Options::is_enabled( 'seo_open_graph' ) && ! is_404() ) {
			$og_type = is_singular( 'post' ) ? 'article' : 'website';
			echo '<meta property="og:locale" content="' . esc_attr( get_locale() ) . '">' . "\n";
			echo '<meta property="og:type" content="' . esc_attr( $og_type ) . '">' . "\n";
			echo '<meta property="og:site_name" content="' . esc_attr( get_bloginfo( 'name' ) ) . '">' . "\n";
			echo '<meta property="og:title" content="' . esc_attr( $title ) . '">' . "\n";
			if ( '' !== $description ) {
				echo '<meta property="og:description" content="' . esc_attr( $description ) . '">' . "\n";
			}
			if ( '' !== $current_url ) {
				echo '<meta property="og:url" content="' . esc_url( $current_url ) . '">' . "\n";
			}
			if ( '' !== $image_url ) {
				echo '<meta property="og:image" content="' . esc_url( $image_url ) . '">' . "\n";
			}
			if ( is_singular( 'post' ) ) {
				$post = get_queried_object();
				if ( $post instanceof \WP_Post ) {
					echo '<meta property="article:published_time" content="' . esc_attr( get_the_date( 'c', $post ) ) . '">' . "\n";
					echo '<meta property="article:modified_time" content="' . esc_attr( get_the_modified_date( 'c', $post ) ) . '">' . "\n";
				}
			}
		}

		// Twitter Card tags.
		if ( Options::is_enabled( 'seo_twitter_cards' ) && ! is_404() ) {
			$card = '' !== $image_url ? 'summary_large_image' : 'summary';
			echo '<meta name="twitter:card" content="' . esc_attr( $card ) . '">' . "\n";
			echo '<meta name="twitter:title" content="' . esc_attr( $title ) . '">' . "\n";
			if ( '' !== $description ) {
				echo '<meta name="twitter:description" content="' . esc_attr( $description ) . '">' . "\n";
			}
			if ( '' !== $image_url ) {
				echo '<meta name="twitter:image" content="' . esc_url( $image_url ) . '">' . "\n";
			}
		}

		// Connected Schema.org @graph JSON-LD (Knowledge Graph + WebSite + WebPage + Article).
		if ( Options::is_enabled( 'seo_schema_enabled' ) && ! is_404() ) {
			$graph = $this->build_schema_graph( $title, $description, $current_url, $image_url );
			if ( ! empty( $graph ) ) {
				$json = wp_json_encode( $graph, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
				if ( is_string( $json ) ) {
					// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON-LD safely encoded via wp_json_encode().
					echo wp_get_inline_script_tag( str_replace( '</', '<\/', $json ), array( 'type' => 'application/ld+json' ) );
				}
			}
		}
	}

	/**
	 * Build connected Schema.org @graph payload.
	 *
	 * @param string $title       Page title.
	 * @param string $description Page meta description.
	 * @param string $url         Canonical URL.
	 * @param string $image_url   Primary image URL.
	 * @return array<string, mixed>
	 */
	private function build_schema_graph( $title, $description, $url, $image_url ) {
		$home_url  = trailingslashit( home_url( '/' ) );
		$site_name = html_entity_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' );
		$kg_type   = 'Person' === Options::get( 'seo_kg_type', 'Organization' ) ? 'Person' : 'Organization';
		$kg_name   = trim( (string) Options::get( 'seo_kg_name', '' ) );
		$kg_name   = '' !== $kg_name ? $kg_name : $site_name;
		$kg_logo   = trim( (string) Options::get( 'seo_kg_logo', '' ) );

		if ( '' === $kg_logo && has_custom_logo() ) {
			$logo_id = (int) get_theme_mod( 'custom_logo' );
			$src     = $logo_id > 0 ? wp_get_attachment_image_url( $logo_id, 'full' ) : '';
			if ( is_string( $src ) ) {
				$kg_logo = $src;
			}
		}

		$nodes = array();

		// 1. Organization or Person node.
		$identity = array(
			'@type' => $kg_type,
			'@id'   => $home_url . '#identity',
			'name'  => $kg_name,
			'url'   => $home_url,
		);
		if ( '' !== $kg_logo ) {
			$identity['logo'] = array(
				'@type' => 'ImageObject',
				'url'   => $kg_logo,
			);
		}
		$nodes[] = $identity;

		// 2. WebSite node with SearchAction.
		$site_desc    = trim( html_entity_decode( (string) get_bloginfo( 'description' ), ENT_QUOTES, 'UTF-8' ) );
		$website_node = array(
			'@type'           => 'WebSite',
			'@id'             => $home_url . '#website',
			'url'             => $home_url,
			'name'            => $site_name,
			'publisher'       => array( '@id' => $home_url . '#identity' ),
			'potentialAction' => array(
				'@type'       => 'SearchAction',
				'target'      => $home_url . '?s={search_term_string}',
				'query-input' => 'required name=search_term_string',
			),
		);
		if ( '' !== $site_desc ) {
			$website_node['description'] = $site_desc;
		}
		$nodes[] = $website_node;

		// 3. WebPage / CollectionPage node.
		if ( '' !== $url ) {
			$is_collection = is_archive() || ( function_exists( 'is_home' ) && is_home() && ! is_front_page() );
			$webpage       = array(
				'@type'    => $is_collection ? 'CollectionPage' : 'WebPage',
				'@id'      => $url . '#webpage',
				'url'      => $url,
				'name'     => $title,
				'isPartOf' => array( '@id' => $home_url . '#website' ),
			);

			if ( '' !== $description ) {
				$webpage['description'] = $description;
			}

			if ( '' !== $image_url ) {
				$webpage['primaryImageOfPage'] = array(
					'@type' => 'ImageObject',
					'url'   => $image_url,
				);
			}

			// 3b. Optional BreadcrumbList node controlled by seo_breadcrumbs_enabled.
			$breadcrumb_node = null;
			if ( Options::is_enabled( 'seo_breadcrumbs_enabled' ) ) {
				$crumb_items = $this->build_breadcrumb_items( $url );
				if ( count( $crumb_items ) >= 2 ) {
					$schema_crumbs = array();
					$pos           = 1;
					foreach ( $crumb_items as $ci ) {
						$entry = array(
							'@type'    => 'ListItem',
							'position' => $pos++,
							'name'     => $ci['name'],
						);
						if ( '' !== $ci['url'] ) {
							$entry['item'] = $ci['url'];
						}
						$schema_crumbs[] = $entry;
					}
					$webpage['breadcrumb'] = array( '@id' => $url . '#breadcrumb' );
					$breadcrumb_node       = array(
						'@type'           => 'BreadcrumbList',
						'@id'             => $url . '#breadcrumb',
						'itemListElement' => $schema_crumbs,
					);
				}
			}

			$nodes[] = $webpage;
			if ( null !== $breadcrumb_node ) {
				$nodes[] = $breadcrumb_node;
			}

			// 4. BlogPosting node on single posts.
			if ( is_singular( 'post' ) ) {
				$post = get_queried_object();
				if ( $post instanceof \WP_Post ) {
					$post_headline = html_entity_decode( wp_strip_all_tags( get_the_title( $post ) ), ENT_QUOTES, 'UTF-8' );
					$author_name   = get_the_author_meta( 'display_name', (int) $post->post_author );

					$article = array(
						'@type'            => 'BlogPosting',
						'@id'              => $url . '#article',
						'headline'         => $post_headline,
						'datePublished'    => get_the_date( 'c', $post ),
						'dateModified'     => get_the_modified_date( 'c', $post ),
						'author'           => array(
							'@type' => 'Person',
							'name'  => $author_name ? $author_name : $kg_name,
							'url'   => get_author_posts_url( (int) $post->post_author ),
						),
						'publisher'        => array( '@id' => $home_url . '#identity' ),
						'mainEntityOfPage' => array( '@id' => $url . '#webpage' ),
					);

					if ( '' !== $description ) {
						$article['description'] = $description;
					}

					if ( '' !== $image_url ) {
						$article['image'] = array( $image_url );
					}

					$nodes[] = $article;
				}
			}
		}

		return array(
			'@context' => 'https://schema.org',
			'@graph'   => $nodes,
		);
	}

	/**
	 * Build an ordered breadcrumb trail for singular posts/pages, CPTs, taxonomies, authors, and paginated archives.
	 *
	 * @param string $current_url Optional resolved canonical URL of current view.
	 * @return array<int, array{name: string, url: string}>
	 */
	public function build_breadcrumb_items( $current_url = '' ) {
		$home_url  = trailingslashit( home_url( '/' ) );
		$site_name = html_entity_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' );
		$home_name = '' !== $site_name ? $site_name : __( 'Home', 'digitaluna-technical-seo-assistant' );
		$url       = '' !== $current_url ? $current_url : $this->resolve_current_url();

		if ( function_exists( 'is_front_page' ) && is_front_page() && ! $this->is_paginated_archive() ) {
			return array(
				array(
					'name' => $home_name,
					'url'  => $home_url,
				),
			);
		}

		$crumbs = array(
			array(
				'name' => $home_name,
				'url'  => $home_url,
			),
		);

		if ( is_singular() ) {
			$post = get_queried_object();
			if ( $post instanceof \WP_Post ) {
				if ( 'post' === $post->post_type ) {
					$cats = get_the_category( $post->ID );
					if ( is_array( $cats ) && ! empty( $cats[0] ) ) {
						$primary_cat = $cats[0];
						if ( function_exists( 'get_ancestors' ) && ! empty( $primary_cat->parent ) ) {
							$ancestor_ids = array_reverse( get_ancestors( (int) $primary_cat->term_id, 'category', 'taxonomy' ) );
							foreach ( $ancestor_ids as $aid ) {
								$term = get_term( (int) $aid, 'category' );
								$link = $term instanceof \WP_Term ? get_term_link( $term ) : '';
								if ( $term instanceof \WP_Term && is_string( $link ) ) {
									$crumbs[] = array(
										'name' => html_entity_decode( (string) $term->name, ENT_QUOTES, 'UTF-8' ),
										'url'  => $link,
									);
								}
							}
						}
						$cat_link = get_category_link( $primary_cat->term_id );
						if ( is_string( $cat_link ) ) {
							$crumbs[] = array(
								'name' => html_entity_decode( (string) $primary_cat->name, ENT_QUOTES, 'UTF-8' ),
								'url'  => $cat_link,
							);
						}
					}
				} elseif ( 'page' === $post->post_type ) {
					if ( function_exists( 'get_post_ancestors' ) ) {
						$ancestors = array_reverse( get_post_ancestors( $post ) );
						foreach ( $ancestors as $anc_id ) {
							$anc_title = html_entity_decode( wp_strip_all_tags( (string) get_the_title( (int) $anc_id ) ), ENT_QUOTES, 'UTF-8' );
							$anc_link  = (string) get_permalink( (int) $anc_id );
							if ( '' !== $anc_title && '' !== $anc_link ) {
								$crumbs[] = array(
									'name' => $anc_title,
									'url'  => $anc_link,
								);
							}
						}
					}
				} else {
					$pt_obj = get_post_type_object( $post->post_type );
					if ( $pt_obj instanceof \WP_Post_Type && ! empty( $pt_obj->has_archive ) && function_exists( 'get_post_type_archive_link' ) ) {
						$pt_link = get_post_type_archive_link( $post->post_type );
						if ( is_string( $pt_link ) && '' !== $pt_link ) {
							$pt_label = isset( $pt_obj->labels->name ) ? (string) $pt_obj->labels->name : $post->post_type;
							$crumbs[] = array(
								'name' => html_entity_decode( $pt_label, ENT_QUOTES, 'UTF-8' ),
								'url'  => $pt_link,
							);
						}
					}
				}

				$crumbs[] = array(
					'name' => html_entity_decode( wp_strip_all_tags( (string) get_the_title( $post ) ), ENT_QUOTES, 'UTF-8' ),
					'url'  => $url,
				);
			}
		} elseif ( function_exists( 'is_home' ) && is_home() && ! is_front_page() ) {
			$posts_page_id = (int) get_option( 'page_for_posts', 0 );
			$blog_title    = $posts_page_id > 0
				? html_entity_decode( wp_strip_all_tags( (string) get_the_title( $posts_page_id ) ), ENT_QUOTES, 'UTF-8' )
				: __( 'Blog', 'digitaluna-technical-seo-assistant' );
			$blog_url      = $posts_page_id > 0 ? (string) get_permalink( $posts_page_id ) : $url;
			$crumbs[]      = array(
				'name' => $blog_title,
				'url'  => $blog_url,
			);
		} elseif ( ( function_exists( 'is_category' ) && is_category() ) || ( function_exists( 'is_tag' ) && is_tag() ) || ( function_exists( 'is_tax' ) && is_tax() ) ) {
			$term = get_queried_object();
			if ( $term instanceof \WP_Term ) {
				if ( function_exists( 'get_ancestors' ) && ! empty( $term->parent ) ) {
					$ancestor_ids = array_reverse( get_ancestors( (int) $term->term_id, (string) $term->taxonomy, 'taxonomy' ) );
					foreach ( $ancestor_ids as $aid ) {
						$parent_term = get_term( (int) $aid, (string) $term->taxonomy );
						$parent_link = $parent_term instanceof \WP_Term ? get_term_link( $parent_term ) : '';
						if ( $parent_term instanceof \WP_Term && is_string( $parent_link ) ) {
							$crumbs[] = array(
								'name' => html_entity_decode( (string) $parent_term->name, ENT_QUOTES, 'UTF-8' ),
								'url'  => $parent_link,
							);
						}
					}
				}
				$term_link = get_term_link( $term );
				$crumbs[]  = array(
					'name' => html_entity_decode( (string) $term->name, ENT_QUOTES, 'UTF-8' ),
					'url'  => is_string( $term_link ) ? $term_link : $url,
				);
			}
		} elseif ( function_exists( 'is_post_type_archive' ) && is_post_type_archive() ) {
			$pt = get_query_var( 'post_type' );
			if ( is_array( $pt ) ) {
				$pt = reset( $pt );
			}
			$pt_obj   = is_string( $pt ) ? get_post_type_object( $pt ) : null;
			$pt_label = ( $pt_obj instanceof \WP_Post_Type && isset( $pt_obj->labels->name ) )
				? (string) $pt_obj->labels->name
				: html_entity_decode( wp_strip_all_tags( (string) get_the_archive_title() ), ENT_QUOTES, 'UTF-8' );
			$pt_link  = is_string( $pt ) ? get_post_type_archive_link( $pt ) : '';
			$crumbs[] = array(
				'name' => html_entity_decode( $pt_label, ENT_QUOTES, 'UTF-8' ),
				'url'  => is_string( $pt_link ) && '' !== $pt_link ? $pt_link : $url,
			);
		} elseif ( function_exists( 'is_author' ) && is_author() ) {
			$author_id   = (int) get_queried_object_id();
			$author_name = (string) get_the_author_meta( 'display_name', $author_id );
			$crumbs[]    = array(
				'name' => '' !== $author_name ? $author_name : __( 'Author', 'digitaluna-technical-seo-assistant' ),
				'url'  => (string) get_author_posts_url( $author_id ),
			);
		} elseif ( is_archive() ) {
			$crumbs[] = array(
				'name' => html_entity_decode( wp_strip_all_tags( (string) get_the_archive_title() ), ENT_QUOTES, 'UTF-8' ),
				'url'  => $url,
			);
		}

		// Append page indicator item on paginated archives (page 2+).
		if ( $this->is_paginated_archive() ) {
			$page_num = $this->get_current_page_number();
			$crumbs[] = array(
				/* translators: %d: current pagination page number (2 or higher) */
				'name' => sprintf( __( 'Page %d', 'digitaluna-technical-seo-assistant' ), $page_num ),
				'url'  => $url,
			);
		}

		return $crumbs;
	}

	/**
	 * Shortcode callback for [dtseo_breadcrumbs].
	 *
	 * @param mixed $atts Shortcode attributes.
	 * @return string
	 */
	public function shortcode_breadcrumbs( $atts = array() ) {
		if ( ! self::is_active() || ! Options::is_enabled( 'seo_breadcrumbs_enabled' ) ) {
			return '';
		}

		$atts = is_array( $atts ) ? $atts : array();
		return self::render_breadcrumbs( $atts );
	}

	/**
	 * Render accessible HTML breadcrumb navigation when Breadcrumbs are enabled.
	 *
	 * @param array<string, mixed> $args Optional rendering arguments ('separator', 'class').
	 * @return string
	 */
	public static function render_breadcrumbs( array $args = array() ) {
		if ( ! Options::is_enabled( 'seo_breadcrumbs_enabled' ) ) {
			return '';
		}

		$instance = new self();
		$items    = $instance->build_breadcrumb_items();
		if ( count( $items ) < 2 ) {
			return '';
		}

		$sep   = isset( $args['separator'] ) && is_string( $args['separator'] ) && '' !== trim( $args['separator'] )
			? sanitize_text_field( $args['separator'] )
			: '›';
		$class = isset( $args['class'] ) && is_string( $args['class'] )
			? sanitize_html_class( $args['class'] )
			: 'dtseo-breadcrumbs';

		$html  = '<nav class="' . esc_attr( $class ) . '" aria-label="' . esc_attr__( 'Breadcrumb', 'digitaluna-technical-seo-assistant' ) . '">';
		$html .= '<ol class="dtseo-breadcrumbs-list">';
		$last  = count( $items ) - 1;
		foreach ( $items as $idx => $item ) {
			$html .= '<li class="dtseo-breadcrumbs-item">';
			if ( $idx < $last && '' !== $item['url'] ) {
				$html .= '<a href="' . esc_url( $item['url'] ) . '">' . esc_html( $item['name'] ) . '</a>';
				$html .= '<span class="dtseo-breadcrumbs-sep" aria-hidden="true"> ' . esc_html( $sep ) . ' </span>';
			} else {
				$html .= '<span aria-current="page">' . esc_html( $item['name'] ) . '</span>';
			}
			$html .= '</li>';
		}
		$html .= '</ol></nav>';

		return $html;
	}

	/**
	 * Register per-post/page Digitaluna Technical SEO Assistant Metabox on public post types.
	 */
	public function register_metabox() {
		$post_types = get_post_types( array( 'public' => true ), 'names' );
		unset( $post_types['attachment'] );

		foreach ( $post_types as $post_type ) {
			add_meta_box(
				'digitaluna_technical_seo_assistant_seo_metabox',
				__( 'Digitaluna Technical SEO Assistant - Search Appearance', 'digitaluna-technical-seo-assistant' ),
				array( $this, 'render_metabox' ),
				$post_type,
				'normal',
				'high'
			);
		}
	}

	/**
	 * Render the per-post SEO Metabox with live Google SERP snippet preview.
	 * Styling and JS live preview are enqueued via admin_enqueue_scripts.
	 *
	 * @param \WP_Post $post Current post being edited.
	 */
	public function render_metabox( $post ) {
		wp_nonce_field( 'digitaluna_technical_seo_assistant_seo_metabox_save', 'digitaluna_technical_seo_assistant_seo_metabox_nonce' );

		$seo_title     = (string) get_post_meta( $post->ID, '_digitaluna_technical_seo_assistant_seo_title', true );
		$seo_desc      = (string) get_post_meta( $post->ID, '_digitaluna_technical_seo_assistant_seo_desc', true );
		$seo_canonical = (string) get_post_meta( $post->ID, '_digitaluna_technical_seo_assistant_seo_canonical', true );
		$seo_noindex   = ! empty( get_post_meta( $post->ID, '_digitaluna_technical_seo_assistant_seo_noindex', true ) );
		$seo_nofollow  = ! empty( get_post_meta( $post->ID, '_digitaluna_technical_seo_assistant_seo_nofollow', true ) );

		$preview_title = '' !== $seo_title ? $this->parse_vars( $seo_title, $post ) : $this->parse_vars(
			(string) Options::get( 'page' === $post->post_type ? 'seo_page_title' : 'seo_post_title', '{title} {separator} {site_title}' ),
			$post
		);
		$preview_desc  = '' !== $seo_desc ? $seo_desc : self::trim_text( $this->extract_post_excerpt( $post ), 160 );
		$permalink     = get_permalink( $post->ID ) ?: home_url( '/' );
		?>
		<div class="dtseo-metabox">
			<?php if ( ! self::is_active() ) : ?>
				<div class="dtseo-metabox-notice">
					<?php esc_html_e( 'Note: Digitaluna Technical SEO Assistant Search Appearance output is currently paused (disabled or yielding to another active SEO plugin).', 'digitaluna-technical-seo-assistant' ); ?>
				</div>
			<?php endif; ?>

			<div class="dtseo-metabox-preview">
				<div class="dtseo-metabox-eyebrow">
					<?php esc_html_e( 'Search Result Preview', 'digitaluna-technical-seo-assistant' ); ?>
				</div>
				<div class="dtseo-metabox-url"><?php echo esc_html( $permalink ); ?></div>
				<div id="dtseo-serp-title" class="dtseo-metabox-serp-title"><?php echo esc_html( $preview_title ); ?></div>
				<div id="dtseo-serp-desc" class="dtseo-metabox-serp-desc"><?php echo esc_html( $preview_desc ?: __( 'Add a compelling meta description to improve click-through rate in Google Search.', 'digitaluna-technical-seo-assistant' ) ); ?></div>
			</div>

			<p class="dtseo-metabox-field">
				<label for="digitaluna_technical_seo_assistant_seo_title">
					<?php esc_html_e( 'SEO Title', 'digitaluna-technical-seo-assistant' ); ?>
					<span id="dtseo-title-count" class="dtseo-metabox-count"><?php echo esc_html( (string) ( function_exists( 'mb_strlen' ) ? mb_strlen( $seo_title, 'UTF-8' ) : strlen( $seo_title ) ) ); ?>/60</span>
				</label>
				<input type="text" id="digitaluna_technical_seo_assistant_seo_title" name="digitaluna_technical_seo_assistant_seo_title" value="<?php echo esc_attr( $seo_title ); ?>" class="widefat" placeholder="<?php echo esc_attr( $preview_title ); ?>">
			</p>

			<p class="dtseo-metabox-field">
				<label for="digitaluna_technical_seo_assistant_seo_desc">
					<?php esc_html_e( 'Meta Description', 'digitaluna-technical-seo-assistant' ); ?>
					<span id="dtseo-desc-count" class="dtseo-metabox-count"><?php echo esc_html( (string) ( function_exists( 'mb_strlen' ) ? mb_strlen( $seo_desc, 'UTF-8' ) : strlen( $seo_desc ) ) ); ?>/160</span>
				</label>
				<textarea id="digitaluna_technical_seo_assistant_seo_desc" name="digitaluna_technical_seo_assistant_seo_desc" rows="3" class="widefat" placeholder="<?php esc_attr_e( 'Summarize this page in 140-160 characters...', 'digitaluna-technical-seo-assistant' ); ?>"><?php echo esc_textarea( $seo_desc ); ?></textarea>
			</p>

			<p class="dtseo-metabox-field">
				<label for="digitaluna_technical_seo_assistant_seo_canonical">
					<?php esc_html_e( 'Canonical URL (optional)', 'digitaluna-technical-seo-assistant' ); ?>
				</label>
				<input type="url" id="digitaluna_technical_seo_assistant_seo_canonical" name="digitaluna_technical_seo_assistant_seo_canonical" value="<?php echo esc_attr( $seo_canonical ); ?>" class="widefat" placeholder="<?php echo esc_attr( $permalink ); ?>">
			</p>

			<p class="dtseo-metabox-checks">
				<label>
					<input type="checkbox" name="digitaluna_technical_seo_assistant_seo_noindex" value="1" <?php checked( $seo_noindex ); ?>>
					<?php esc_html_e( 'Noindex (hide from search engines & XML sitemap)', 'digitaluna-technical-seo-assistant' ); ?>
				</label>
				<label>
					<input type="checkbox" name="digitaluna_technical_seo_assistant_seo_nofollow" value="1" <?php checked( $seo_nofollow ); ?>>
					<?php esc_html_e( 'Nofollow links on this page', 'digitaluna-technical-seo-assistant' ); ?>
				</label>
			</p>
		</div>
		<?php
	}

	/**
	 * Persist per-post SEO metadata on save_post.
	 *
	 * @param mixed $post_id Post ID.
	 * @param mixed $post    Post object.
	 */
	public function save_metabox( $post_id, $post = null ) {
		$post_id = (int) $post_id;
		if ( $post_id <= 0 || wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) ) {
			return;
		}

		if ( empty( $_POST['digitaluna_technical_seo_assistant_seo_metabox_nonce'] ) ) {
			return;
		}

		$nonce = sanitize_text_field( wp_unslash( $_POST['digitaluna_technical_seo_assistant_seo_metabox_nonce'] ) );
		if ( ! wp_verify_nonce( $nonce, 'digitaluna_technical_seo_assistant_seo_metabox_save' ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$title     = isset( $_POST['digitaluna_technical_seo_assistant_seo_title'] ) ? sanitize_text_field( wp_unslash( $_POST['digitaluna_technical_seo_assistant_seo_title'] ) ) : '';
		$desc      = isset( $_POST['digitaluna_technical_seo_assistant_seo_desc'] ) ? sanitize_textarea_field( wp_unslash( $_POST['digitaluna_technical_seo_assistant_seo_desc'] ) ) : '';
		$canonical = isset( $_POST['digitaluna_technical_seo_assistant_seo_canonical'] ) ? esc_url_raw( wp_unslash( $_POST['digitaluna_technical_seo_assistant_seo_canonical'] ) ) : '';
		$noindex   = ! empty( $_POST['digitaluna_technical_seo_assistant_seo_noindex'] ) ? 1 : 0;
		$nofollow  = ! empty( $_POST['digitaluna_technical_seo_assistant_seo_nofollow'] ) ? 1 : 0;

		self::update_or_delete_meta( $post_id, '_digitaluna_technical_seo_assistant_seo_title', $title );
		self::update_or_delete_meta( $post_id, '_digitaluna_technical_seo_assistant_seo_desc', $desc );
		self::update_or_delete_meta( $post_id, '_digitaluna_technical_seo_assistant_seo_canonical', $canonical );
		self::update_or_delete_meta( $post_id, '_digitaluna_technical_seo_assistant_seo_noindex', $noindex ? '1' : '' );
		self::update_or_delete_meta( $post_id, '_digitaluna_technical_seo_assistant_seo_nofollow', $nofollow ? '1' : '' );
	}

	/**
	 * Store non-empty post meta or remove empty keys cleanly.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $key     Meta key.
	 * @param string $value   Meta value.
	 */
	private static function update_or_delete_meta( $post_id, $key, $value ) {
		if ( '' === trim( (string) $value ) ) {
			delete_post_meta( $post_id, $key );
		} else {
			update_post_meta( $post_id, $key, $value );
		}
	}

	/**
	 * Replace smart template variables ({title}, {site_title}, {tagline}, {separator}, etc.).
	 * Decodes WP HTML entities once so output is never double-encoded (&amp;amp;).
	 *
	 * @param string        $template Template string.
	 * @param \WP_Post|null $post     Optional post context.
	 * @return string
	 */
	private function parse_vars( $template, $post = null ) {
		$sep       = (string) Options::get( 'seo_separator', '-' );
		$site_name = html_entity_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' );
		$tagline   = html_entity_decode( (string) get_bloginfo( 'description' ), ENT_QUOTES, 'UTF-8' );

		$post_title   = '';
		$post_excerpt = '';
		$category     = '';
		$author       = '';

		if ( $post instanceof \WP_Post ) {
			$post_title   = html_entity_decode( wp_strip_all_tags( get_the_title( $post ) ), ENT_QUOTES, 'UTF-8' );
			$post_excerpt = $this->extract_post_excerpt( $post );
			$author       = (string) get_the_author_meta( 'display_name', (int) $post->post_author );
			$cats         = get_the_category( $post->ID );
			if ( is_array( $cats ) && ! empty( $cats[0] ) ) {
				$category = html_entity_decode( (string) $cats[0]->name, ENT_QUOTES, 'UTF-8' );
			}
		}

		$archive_title = is_archive() ? html_entity_decode( wp_strip_all_tags( get_the_archive_title() ), ENT_QUOTES, 'UTF-8' ) : '';
		$archive_desc  = is_archive() ? html_entity_decode( wp_strip_all_tags( get_the_archive_description() ), ENT_QUOTES, 'UTF-8' ) : '';
		$page_num      = $this->get_current_page_number();
		/* translators: %d: current pagination page number (2 or higher) */
		$page_label = $page_num >= 2 ? sprintf( __( 'Page %d', 'digitaluna-technical-seo-assistant' ), $page_num ) : '';

		$replacements = array(
			'{site_title}'          => $site_name,
			'{tagline}'             => $tagline,
			'{separator}'           => $sep,
			'{title}'               => $post_title,
			'{excerpt}'             => $post_excerpt,
			'{category}'            => $category,
			'{author}'              => $author,
			'{year}'                => gmdate( 'Y' ),
			'{archive_title}'       => $archive_title,
			'{archive_description}' => $archive_desc,
			'{page}'                => $page_label,
		);

		$out = strtr( (string) $template, $replacements );
		$out = preg_replace( '/\s+/', ' ', $out ) ?? $out;
		$out = trim( $out );

		// Trim dangling or doubled separators when e.g. tagline or {page} is empty.
		$escaped_sep = preg_quote( $sep, '/' );
		$out         = preg_replace( '/\s*' . $escaped_sep . '\s*' . $escaped_sep . '\s*/', ' ' . $sep . ' ', $out ) ?? $out;
		$out         = preg_replace( '/^(?:' . $escaped_sep . '\s*)+|(?:\s*' . $escaped_sep . ')+$/', '', $out ) ?? $out;

		return trim( $out );
	}

	/**
	 * Return default universal English draft/frontmatter metadata keys, extensible via WordPress filter.
	 *
	 * - `unique`: Unmistakable SEO or draft header keys that trigger stripping even when appearing alone.
	 * - `generic`: Common header keys that require at least 2 matching keys in the opening block to avoid false positives.
	 *
	 * @return array{unique: array<int, string>, generic: array<int, string>}
	 */
	public static function get_draft_metadata_keys() {
		$defaults = array(
			'unique'  => array(
				'meta_description',
				'meta_title',
				'seo_title',
				'focus_keyphrase',
				'canonical_url',
				'draft_status',
				'editorial_notes',
				'photo_plan',
			),
			'generic' => array(
				'title',
				'slug',
				'author',
				'category',
				'subcategory',
				'tags',
				'source',
				'status',
			),
		);

		$filtered = function_exists( 'apply_filters' )
			? apply_filters( 'digitaluna_technical_seo_assistant_draft_metadata_keys', $defaults )
			: $defaults;

		$normalize = static function ( $list ) {
			$out = array();
			if ( ! is_array( $list ) ) {
				return $out;
			}
			foreach ( $list as $item ) {
				$clean = trim( (string) $item );
				if ( '' !== $clean ) {
					$out[] = $clean;
				}
			}
			return array_values( array_unique( $out ) );
		};

		return array(
			'unique'  => $normalize( $filtered['unique'] ?? $defaults['unique'] ),
			'generic' => $normalize( $filtered['generic'] ?? $defaults['generic'] ),
		);
	}

	/**
	 * Build a safe PCRE alternation snippet for a list of metadata key names.
	 * Treats spaces and underscores interchangeably in multi-word keys (e.g. `draft_status` matches `draft status`).
	 *
	 * @param array<int, string> $keys Metadata key names.
	 * @return string
	 */
	private static function build_metadata_keys_pattern( array $keys ) {
		$parts = array();
		foreach ( $keys as $key ) {
			$escaped = preg_quote( $key, '/' );
			$escaped = preg_replace( '/(?:\\\\_|\\s)+/', '[\\s_]+', $escaped ) ?? $escaped;
			if ( '' !== $escaped ) {
				$parts[] = $escaped;
			}
		}
		return implode( '|', $parts );
	}

	/**
	 * Detect whether a text/HTML lead contains leaked YAML frontmatter or draft key-value metadata headers
	 * (such as meta_description:, focus_keyphrase:, draft_status:, or multi-key title:/slug:/tags: blocks).
	 *
	 * @param string $text Raw HTML or plain text.
	 * @return bool
	 */
	public static function has_editorial_metadata_leak( $text ) {
		$raw = ltrim( (string) $text );
		if ( '' === $raw ) {
			return false;
		}

		$without_comments = ltrim( preg_replace( '/<!--[\s\S]*?-->/', '', $raw ) ?? $raw );
		if ( 0 === strpos( $without_comments, '---' ) && 1 === preg_match( '/\A---\s*\R.*?\R---/s', $without_comments ) ) {
			return true;
		}

		$plain = trim( wp_strip_all_tags( $without_comments ) );
		if ( '' === $plain ) {
			return false;
		}

		$keys        = self::get_draft_metadata_keys();
		$unique_pat  = self::build_metadata_keys_pattern( $keys['unique'] );
		$generic_pat = self::build_metadata_keys_pattern( $keys['generic'] );
		$head        = function_exists( 'mb_substr' ) ? mb_substr( $plain, 0, 600, 'UTF-8' ) : substr( $plain, 0, 600 );

		if ( '' !== $unique_pat && 1 === preg_match( '/\b(?:' . $unique_pat . ')\s*:/iu', $head ) ) {
			return true;
		}

		if ( '' !== $generic_pat ) {
			$generic_hits = preg_match_all( '/\b(?:' . $generic_pat . ')\s*:/iu', $head );
			if ( is_int( $generic_hits ) && $generic_hits >= 2 ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Strip accidentally pasted YAML frontmatter or internal draft key-value metadata headers
	 * (e.g. meta_description:, focus_keyphrase:, draft_status:, or title:/slug:/tags: blocks) before generating excerpts.
	 *
	 * @param string $raw_html Raw post HTML or text.
	 * @return string
	 */
	public static function strip_editorial_metadata_blocks( $raw_html ) {
		$text = ltrim( (string) $raw_html );
		if ( '' === $text ) {
			return '';
		}

		// 1. Strip leading YAML frontmatter block (`--- ... ---`), ignoring optional leading Gutenberg comments.
		$no_leading_comments = ltrim( preg_replace( '/\A(?:\s*<!--[\s\S]*?-->\s*)+/', '', $text ) ?? $text );
		if ( 0 === strpos( $no_leading_comments, '---' ) ) {
			$stripped_yaml = preg_replace( '/\A---\s*\R.*?\R---\s*\R?/s', '', $no_leading_comments ) ?? $no_leading_comments;
			if ( $stripped_yaml !== $no_leading_comments ) {
				$text = ltrim( $stripped_yaml );
			}
		}

		$keys       = self::get_draft_metadata_keys();
		$unique_pat = self::build_metadata_keys_pattern( $keys['unique'] );
		$all_pat    = self::build_metadata_keys_pattern( array_merge( $keys['unique'], $keys['generic'] ) );
		if ( '' === $all_pat ) {
			return $text;
		}

		// 2. Drop leading <p> blocks (including Gutenberg wp:paragraph wrappers) that contain unmistakable draft metadata keys.
		$unique_re = '' !== $unique_pat ? '/\b(?:' . $unique_pat . ')\s*:/iu' : '';
		$all_re    = '/\b(?:' . $all_pat . ')\s*:/iu';
		$max_loops = 12;
		while ( $max_loops-- > 0 && preg_match( '/\A((?:\s*<!--[\s\S]*?-->\s*)*<p\b[^>]*>.*?<\/p>\s*(?:<!--[\s\S]*?-->\s*)*)/is', $text, $first_p ) ) {
			$first_plain = trim( wp_strip_all_tags( $first_p[1] ) );
			$has_unique  = '' !== $unique_re && 1 === preg_match( $unique_re, $first_plain );
			$meta_hits   = preg_match_all( $all_re, $first_plain );
			if ( $has_unique || ( is_int( $meta_hits ) && $meta_hits >= 2 ) ) {
				$text = ltrim( substr( $text, strlen( $first_p[1] ) ) );
				continue;
			}
			break;
		}

		// 3. Strip leading plain-text/single-line key: value draft headers only when the leading header cluster
		//    contains a unique metadata key or at least 2 metadata keys (avoids stripping a lone "Source:" credit).
		$lines        = preg_split( '/\R/', $text ) ?: array();
		$line_meta_re = '/^\s*(?:' . $all_pat . ')\s*:/iu';
		$head_end     = 0;
		$head_hits    = 0;
		$head_unique  = false;
		$total_lines  = count( $lines );

		for ( $i = 0; $i < $total_lines; $i++ ) {
			$plain_line = trim( wp_strip_all_tags( $lines[ $i ] ) );
			if ( '' === $plain_line ) {
				$head_end = $i + 1;
				continue;
			}
			if ( 1 === preg_match( $line_meta_re, $plain_line ) ) {
				++$head_hits;
				if ( '' !== $unique_re && 1 === preg_match( $unique_re, $plain_line ) ) {
					$head_unique = true;
				}
				$head_end = $i + 1;
				continue;
			}
			break;
		}

		if ( $head_unique || $head_hits >= 2 ) {
			$text = ltrim( implode( "\n", array_slice( $lines, $head_end ) ) );
		}

		return $text;
	}

	/**
	 * Shield archive card excerpts (`get_the_excerpt`) if an article accidentally starts with leaked editorial metadata.
	 * Leaves all clean excerpts untouched.
	 *
	 * @param mixed         $excerpt Existing excerpt string.
	 * @param \WP_Post|null $post    Current post object.
	 * @return string
	 */
	public function filter_leaked_editorial_excerpt( $excerpt, $post = null ) {
		$excerpt_str = (string) $excerpt;
		if ( ! self::has_editorial_metadata_leak( $excerpt_str ) ) {
			return $excerpt_str;
		}

		if ( $post instanceof \WP_Post ) {
			$clean_full = $this->extract_post_excerpt( $post );
			if ( '' !== $clean_full && ! self::has_editorial_metadata_leak( $clean_full ) ) {
				if ( function_exists( 'wp_trim_words' ) ) {
					return (string) wp_trim_words( $clean_full, 55, ' [&hellip;]' );
				}
				return self::trim_text( $clean_full, 280 );
			}
		}

		$cleaned = self::strip_editorial_metadata_blocks( $excerpt_str );
		return wp_strip_all_tags( strip_shortcodes( $cleaned ) );
	}

	/**
	 * Extract clean text summary from manual excerpt or post content,
	 * safely handling page-builder enclosing shortcodes (WPBakery, Divi, Fusion).
	 *
	 * @param \WP_Post $post Post object.
	 * @return string
	 */
	private function extract_post_excerpt( $post ) {
		if ( ! empty( $post->post_excerpt ) ) {
			$cleaned = self::strip_editorial_metadata_blocks( (string) $post->post_excerpt );
			$plain   = trim( wp_strip_all_tags( strip_shortcodes( $cleaned ) ) );
			if ( '' !== $plain ) {
				return $plain;
			}
		}

		$content = (string) $post->post_content;
		if ( function_exists( 'excerpt_remove_blocks' ) ) {
			$content = excerpt_remove_blocks( $content );
		}

		$content = self::strip_editorial_metadata_blocks( $content );

		$plain = trim( wp_strip_all_tags( strip_shortcodes( $content ) ) );
		if ( '' !== $plain ) {
			return $plain;
		}

		// Fallback for page builders (e.g. WPBakery [vc_row], Divi [et_pb_section]) whose enclosing shortcodes wrap all text.
		$unwrapped = preg_replace( '/\[(vc_raw_html|vc_raw_js|style|script)\b[^\]]*\][\s\S]*?\[\/\1\]/i', ' ', $content ) ?? $content;
		$unwrapped = preg_replace( '/\[\/?[a-zA-Z0-9_-]+(?:\s[^\]]*)?\]/', ' ', $unwrapped ) ?? $unwrapped;
		$unwrapped = preg_replace( '/<\/(?:h[1-6]|p|div|li|tr|td|th|blockquote)>|<br\s*\/?>/i', '$0 ', $unwrapped ) ?? $unwrapped;
		return trim( wp_strip_all_tags( $unwrapped ) );
	}

	/**
	 * Resolve current view canonical URL including pagination (/page/2/) and CPT archives.
	 *
	 * @return string
	 */
	private function resolve_current_url() {
		if ( is_singular() ) {
			$post = get_queried_object();
			if ( $post instanceof \WP_Post ) {
				$custom = trim( (string) get_post_meta( $post->ID, '_digitaluna_technical_seo_assistant_seo_canonical', true ) );
				return '' !== $custom ? $custom : (string) get_permalink( $post->ID );
			}
		}

		if ( $this->is_paginated_archive() ) {
			$paged = $this->get_current_page_number();
			return (string) get_pagenum_link( $paged, false );
		}

		if ( is_home() && ! is_front_page() ) {
			$posts_page_id = (int) get_option( 'page_for_posts', 0 );
			if ( $posts_page_id > 0 ) {
				$custom = trim( (string) get_post_meta( $posts_page_id, '_digitaluna_technical_seo_assistant_seo_canonical', true ) );
				return '' !== $custom ? $custom : (string) get_permalink( $posts_page_id );
			}
		}

		if ( is_front_page() || is_home() ) {
			return trailingslashit( home_url( '/' ) );
		}

		if ( is_category() || is_tag() || is_tax() ) {
			$term = get_queried_object();
			if ( $term instanceof \WP_Term ) {
				$link = get_term_link( $term );
				return is_string( $link ) ? $link : '';
			}
		}

		if ( is_post_type_archive() ) {
			$pt = get_query_var( 'post_type' );
			if ( is_array( $pt ) ) {
				$pt = reset( $pt );
			}
			$link = is_string( $pt ) ? get_post_type_archive_link( $pt ) : false;
			return is_string( $link ) ? $link : '';
		}

		if ( is_author() ) {
			return (string) get_author_posts_url( (int) get_queried_object_id() );
		}

		if ( is_date() ) {
			$year = (int) get_query_var( 'year' );
			if ( $year > 0 ) {
				if ( is_day() ) {
					return (string) get_day_link( $year, (int) get_query_var( 'monthnum' ), (int) get_query_var( 'day' ) );
				}
				if ( is_month() ) {
					return (string) get_month_link( $year, (int) get_query_var( 'monthnum' ) );
				}
				return (string) get_year_link( $year );
			}
		}

		return '';
	}

	/**
	 * Resolve social share image (featured image -> default social image -> custom logo).
	 *
	 * @return string
	 */
	private function resolve_social_image() {
		if ( is_singular() ) {
			$post = get_queried_object();
			if ( $post instanceof \WP_Post && has_post_thumbnail( $post->ID ) ) {
				$thumb = get_the_post_thumbnail_url( $post->ID, 'large' );
				if ( is_string( $thumb ) && '' !== $thumb ) {
					return $thumb;
				}
			}
		} elseif ( is_home() && ! is_front_page() ) {
			$posts_page_id = (int) get_option( 'page_for_posts', 0 );
			if ( $posts_page_id > 0 && has_post_thumbnail( $posts_page_id ) ) {
				$thumb = get_the_post_thumbnail_url( $posts_page_id, 'large' );
				if ( is_string( $thumb ) && '' !== $thumb ) {
					return $thumb;
				}
			}
		}

		$fallback = trim( (string) Options::get( 'seo_default_social_image', '' ) );
		if ( '' !== $fallback ) {
			return $fallback;
		}

		$logo = trim( (string) Options::get( 'seo_kg_logo', '' ) );
		if ( '' !== $logo ) {
			return $logo;
		}

		if ( function_exists( 'has_custom_logo' ) && has_custom_logo() ) {
			$logo_id = (int) get_theme_mod( 'custom_logo' );
			$src     = $logo_id > 0 ? wp_get_attachment_image_url( $logo_id, 'full' ) : '';
			if ( is_string( $src ) && '' !== $src ) {
				return $src;
			}
		}

		return '';
	}

	/**
	 * Trim plain text cleanly to a character budget on word boundaries.
	 *
	 * @param string $text Raw text.
	 * @param int    $max  Max character length.
	 * @return string
	 */
	public static function trim_text( $text, $max = 160 ) {
		$clean = html_entity_decode( wp_strip_all_tags( (string) $text ), ENT_QUOTES, 'UTF-8' );
		$clean = trim( preg_replace( '/\s+/', ' ', $clean ) ?? $clean );

		$len = function_exists( 'mb_strlen' ) ? mb_strlen( $clean, 'UTF-8' ) : strlen( $clean );
		if ( $len <= $max ) {
			return $clean;
		}

		$cut = function_exists( 'mb_substr' ) ? mb_substr( $clean, 0, $max, 'UTF-8' ) : substr( $clean, 0, $max );
		$pos = strrpos( $cut, ' ' );
		if ( false !== $pos && $pos > (int) ( $max * 0.6 ) ) {
			$cut = substr( $cut, 0, $pos );
		}

		return rtrim( $cut, ".,;:!? \t\n\r" ) . '…';
	}
}
