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
		if ( is_admin() && Options::is_enabled( 'seo_editor_indicators' ) ) {
			add_action( 'add_meta_boxes', array( $this, 'register_metabox' ) );
			add_action( 'save_post', array( $this, 'save_metabox' ), 10, 2 );
			add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_metabox_assets' ) );
			add_action( 'post_submitbox_misc_actions', array( $this, 'render_publish_box_indicator' ) );
			add_action( 'wp_ajax_digitaluna_technical_seo_assistant_check_keyphrase', array( $this, 'ajax_check_keyphrase' ) );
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
	 * Enqueue metabox CSS and JS strictly on public post-editor screens, with localized editor context.
	 *
	 * @param mixed $hook_suffix Current admin screen hook suffix.
	 */
	public function enqueue_metabox_assets( $hook_suffix = '' ) {
		if ( ! Options::is_enabled( 'seo_editor_indicators' ) ) {
			return;
		}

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

		$is_block_editor = method_exists( $screen, 'is_block_editor' ) && $screen->is_block_editor();
		$script_deps     = $is_block_editor ? array( 'wp-plugins', 'wp-element', 'wp-data' ) : array();

		wp_enqueue_style(
			'digitaluna-technical-seo-assistant-metabox',
			DIGITALUNA_TECHNICAL_SEO_ASSISTANT_URL . 'admin/css/metabox.css',
			array(),
			DIGITALUNA_TECHNICAL_SEO_ASSISTANT_VERSION
		);

		wp_enqueue_script(
			'digitaluna-technical-seo-assistant-metabox',
			DIGITALUNA_TECHNICAL_SEO_ASSISTANT_URL . 'admin/js/metabox.js',
			$script_deps,
			DIGITALUNA_TECHNICAL_SEO_ASSISTANT_VERSION,
			true
		);

		$current_post = $this->resolve_admin_editor_post();
		$post_id      = $current_post instanceof \WP_Post ? (int) $current_post->ID : 0;
		$post_type    = (string) $screen->post_type;

		$author_id   = $current_post instanceof \WP_Post ? (int) $current_post->post_author : get_current_user_id();
		$author_name = $author_id > 0 ? (string) get_the_author_meta( 'display_name', $author_id ) : '';
		$author_url  = $author_id > 0 ? (string) get_author_posts_url( $author_id ) : '';
		$author_bio  = $author_id > 0 ? trim( (string) get_the_author_meta( 'description', $author_id ) ) : '';

		$primary_category = '';
		if ( $post_id > 0 ) {
			$cats = get_the_category( $post_id );
			if ( is_array( $cats ) && ! empty( $cats[0] ) ) {
				$primary_category = html_entity_decode( (string) $cats[0]->name, ENT_QUOTES, 'UTF-8' );
			}
		}

		$featured_image = array(
			'id'       => 0,
			'url'      => '',
			'alt'      => '',
			'width'    => 0,
			'height'   => 0,
			'filename' => '',
		);
		if ( $post_id > 0 && has_post_thumbnail( $post_id ) ) {
			$thumb_id = (int) get_post_thumbnail_id( $post_id );
			$img_data = wp_get_attachment_image_src( $thumb_id, 'full' );
			$img_url  = is_array( $img_data ) && ! empty( $img_data[0] ) ? (string) $img_data[0] : '';
			$img_path = '' !== $img_url ? (string) wp_parse_url( $img_url, PHP_URL_PATH ) : '';

			$featured_image = array(
				'id'       => $thumb_id,
				'url'      => $img_url,
				'alt'      => (string) get_post_meta( $thumb_id, '_wp_attachment_image_alt', true ),
				'width'    => is_array( $img_data ) && isset( $img_data[1] ) ? (int) $img_data[1] : 0,
				'height'   => is_array( $img_data ) && isset( $img_data[2] ) ? (int) $img_data[2] : 0,
				'filename' => '' !== $img_path ? basename( $img_path ) : '',
			);
		}

		$site_name = html_entity_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' );
		$kg_name   = trim( (string) Options::get( 'seo_kg_name', '' ) );
		$kg_logo   = trim( (string) Options::get( 'seo_kg_logo', '' ) );
		if ( '' === $kg_logo && has_custom_logo() ) {
			$logo_id = (int) get_theme_mod( 'custom_logo' );
			$src     = $logo_id > 0 ? wp_get_attachment_image_url( $logo_id, 'full' ) : '';
			if ( is_string( $src ) ) {
				$kg_logo = $src;
			}
		}

		$focus_keyphrase  = $post_id > 0 ? trim( (string) get_post_meta( $post_id, '_digitaluna_technical_seo_assistant_focus_keyphrase', true ) ) : '';
		$preview_ts       = $current_post instanceof \WP_Post && ! empty( $current_post->post_date ) ? strtotime( $current_post->post_date ) : time();
		$preview_date_str = date_i18n( 'M j, Y', $preview_ts ? $preview_ts : time() );
		$opt_key          = 'page' === $post_type ? 'seo_page_title' : 'seo_post_title';

		wp_localize_script(
			'digitaluna-technical-seo-assistant-metabox',
			'digitalunaTechnicalSeoAssistantMetabox',
			array(
				'ajaxUrl'                => admin_url( 'admin-ajax.php' ),
				'nonce'                  => wp_create_nonce( 'digitaluna_technical_seo_assistant_metabox_nonce' ),
				'postId'                 => $post_id,
				'postType'               => $post_type,
				'postTypeLabel'          => isset( $post_type_obj->labels->singular_name ) ? (string) $post_type_obj->labels->singular_name : $post_type,
				'postTypeSupportsAuthor' => post_type_supports( $post_type, 'author' ),
				'isFrontPage'            => $post_id > 0 && (int) get_option( 'page_on_front', 0 ) === $post_id,
				'isBlockEditor'          => $is_block_editor,
				'siteHost'               => strtolower( (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) ),
				'homeUrl'                => trailingslashit( home_url( '/' ) ),
				'permalink'              => $post_id > 0 ? ( (string) get_permalink( $post_id ) ?: home_url( '/' ) ) : home_url( '/' ),
				'initialSlug'            => $current_post instanceof \WP_Post ? (string) $current_post->post_name : '',
				'siteName'               => $site_name,
				'tagline'                => html_entity_decode( (string) get_bloginfo( 'description' ), ENT_QUOTES, 'UTF-8' ),
				'separator'              => (string) Options::get( 'seo_separator', '-' ),
				'titleTemplate'          => (string) Options::get( $opt_key, '{title} {separator} {site_title}' ),
				'authorName'             => $author_name,
				'authorUrl'              => $author_url,
				'authorHasBio'           => '' !== $author_bio,
				'primaryCategory'        => $primary_category,
				'year'                   => gmdate( 'Y' ),
				'previewDateStr'         => $preview_date_str,
				'publishedIso'           => $current_post instanceof \WP_Post ? (string) get_the_date( 'c', $current_post ) : '',
				'modifiedIso'            => $current_post instanceof \WP_Post ? (string) get_the_modified_date( 'c', $current_post ) : '',
				'timezone'               => function_exists( 'wp_timezone_string' ) ? (string) wp_timezone_string() : (string) get_option( 'timezone_string', 'UTC' ),
				'featuredImage'          => $featured_image,
				'publisher'              => array(
					'type'        => 'Person' === Options::get( 'seo_kg_type', 'Organization' ) ? 'Person' : 'Organization',
					'name'        => '' !== $kg_name ? $kg_name : $site_name,
					'logo'        => $kg_logo,
					'settingsUrl' => admin_url( 'admin.php?page=' . Admin::MENU_SLUG . '&tab=search-appearance' ),
				),
				'schemaEnabled'          => Options::is_enabled( 'seo_schema_enabled' ) && self::is_active(),
				'breadcrumbsEnabled'     => Options::is_enabled( 'seo_breadcrumbs_enabled' ),
				'initialDuplicates'      => '' !== $focus_keyphrase ? self::find_duplicate_keyphrase_posts( $focus_keyphrase, $post_id ) : array(),
			)
		);
	}

	/**
	 * Resolve the WP_Post currently being edited on post.php / post-new.php screens.
	 *
	 * @return \WP_Post|null
	 */
	private function resolve_admin_editor_post() {
		global $post;
		if ( $post instanceof \WP_Post ) {
			return $post;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$post_id = isset( $_GET['post'] ) ? absint( wp_unslash( $_GET['post'] ) ) : 0;
		if ( $post_id > 0 ) {
			$resolved = get_post( $post_id );
			if ( $resolved instanceof \WP_Post ) {
				return $resolved;
			}
		}

		return null;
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
		if ( false !== stripos( $resolved_title, $page_label ) || 1 === preg_match( '/\b(?:page|halaman)\s+' . $page_num . '\b/i', $resolved_title ) ) {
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
			$singular_post = is_singular() ? get_queried_object() : null;
			$is_article_og = $singular_post instanceof \WP_Post && '' !== self::resolve_post_schema_types( $singular_post )['article_type'];
			$og_type       = $is_article_og ? 'article' : 'website';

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
			if ( $is_article_og && $singular_post instanceof \WP_Post ) {
				echo '<meta property="article:published_time" content="' . esc_attr( get_the_date( 'c', $singular_post ) ) . '">' . "\n";
				echo '<meta property="article:modified_time" content="' . esc_attr( get_the_modified_date( 'c', $singular_post ) ) . '">' . "\n";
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

		// Connected Schema.org @graph JSON-LD (Knowledge Graph + WebSite + WebPage + Article/BlogPosting/NewsArticle).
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
	 * Determine default content format for a post type.
	 *
	 * @param string $post_type WordPress post type slug.
	 * @return string One of guide, blog, service, news.
	 */
	public static function default_content_format( $post_type ) {
		$post_type = (string) $post_type;
		if ( 'news' === $post_type ) {
			return 'news';
		}
		if ( 'post' === $post_type ) {
			return 'guide';
		}
		return 'service';
	}

	/**
	 * Resolve effective Schema.org WebPage subtype and Article subtype for a singular post/page.
	 *
	 * Follows editorial SOP defaults:
	 * - Standard `post` defaults to WebPage + Article
	 * - `page` and custom post types default to WebPage with Article type = none (unless configured)
	 * - Selecting BlogPosting outputs ["Article", "BlogPosting"]; NewsArticle outputs "NewsArticle"
	 *
	 * @param \WP_Post $post Post object.
	 * @return array{page_type: string, article_type: string}
	 */
	public static function resolve_post_schema_types( \WP_Post $post ) {
		$page_meta    = (string) get_post_meta( $post->ID, '_digitaluna_technical_seo_assistant_schema_page_type', true );
		$article_meta = (string) get_post_meta( $post->ID, '_digitaluna_technical_seo_assistant_schema_article_type', true );
		$format_meta  = (string) get_post_meta( $post->ID, '_digitaluna_technical_seo_assistant_content_format', true );

		$page_type = in_array( $page_meta, array( 'WebPage', 'AboutPage', 'ContactPage' ), true ) ? $page_meta : 'WebPage';

		if ( 'none' === $article_meta ) {
			$article_type = '';
		} elseif ( in_array( $article_meta, array( 'Article', 'BlogPosting', 'NewsArticle' ), true ) ) {
			$article_type = $article_meta;
		} elseif ( 'news' === $format_meta ) {
			$article_type = 'NewsArticle';
		} elseif ( 'blog' === $format_meta ) {
			$article_type = 'BlogPosting';
		} elseif ( 'service' === $format_meta ) {
			$article_type = '';
		} elseif ( 'guide' === $format_meta ) {
			$article_type = 'Article';
		} elseif ( 'post' === $post->post_type ) {
			$article_type = 'Article';
		} else {
			$article_type = '';
		}

		return array(
			'page_type'    => $page_type,
			'article_type' => $article_type,
		);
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

		// 3. WebPage / AboutPage / ContactPage / CollectionPage node.
		if ( '' !== $url ) {
			$singular_post = is_singular() ? get_queried_object() : null;
			$schema_types  = $singular_post instanceof \WP_Post
				? self::resolve_post_schema_types( $singular_post )
				: array(
					'page_type'    => 'WebPage',
					'article_type' => '',
				);

			$is_collection = is_archive() || ( function_exists( 'is_home' ) && is_home() && ! is_front_page() );
			$webpage       = array(
				'@type'    => $is_collection ? 'CollectionPage' : $schema_types['page_type'],
				'@id'      => $url . '#webpage',
				'url'      => $url,
				'name'     => $title,
				'isPartOf' => array( '@id' => $home_url . '#website' ),
			);
			if ( '' !== $description ) {
				$webpage['description'] = $description;
			}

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

			// 4. Article / BlogPosting / NewsArticle node when active.
			if ( $singular_post instanceof \WP_Post && '' !== $schema_types['article_type'] ) {
				$post          = $singular_post;
				$post_headline = html_entity_decode( wp_strip_all_tags( get_the_title( $post ) ), ENT_QUOTES, 'UTF-8' );
				$author_name   = get_the_author_meta( 'display_name', (int) $post->post_author );

				$article_schema_type = 'BlogPosting' === $schema_types['article_type']
					? array( 'Article', 'BlogPosting' )
					: $schema_types['article_type'];

				$article = array(
					'@type'            => $article_schema_type,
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

				$article_images = array();
				if ( has_post_thumbnail( $post->ID ) ) {
					$thumb_id = (int) get_post_thumbnail_id( $post->ID );
					$full_url = wp_get_attachment_image_url( $thumb_id, 'full' );
					if ( is_string( $full_url ) && '' !== $full_url ) {
						$article_images[] = $full_url;
					}
				}
				if ( '' !== $image_url && ! in_array( $image_url, $article_images, true ) ) {
					$article_images[] = $image_url;
				}
				if ( ! empty( $article_images ) ) {
					$article['image'] = $article_images;
				}

				$nodes[] = $article;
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
			/* translators: %d: current pagination page number (2 or higher) */
			$crumbs[] = array(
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
		if ( ! Options::is_enabled( 'seo_editor_indicators' ) ) {
			return;
		}

		$post_types = get_post_types( array( 'public' => true ), 'names' );
		unset( $post_types['attachment'] );

		foreach ( $post_types as $post_type ) {
			add_meta_box(
				'digitaluna_technical_seo_assistant_seo_metabox',
				__( 'Digitaluna Technical SEO Assistant - SEO & Readability Indicators', 'digitaluna-technical-seo-assistant' ),
				array( $this, 'render_metabox' ),
				$post_type,
				'normal',
				'high'
			);
		}
	}

	/**
	 * Render compact live SEO & Readability indicator inside the Classic Editor Publish box.
	 *
	 * @param \WP_Post|mixed $post Current post object.
	 */
	public function render_publish_box_indicator( $post = null ) {
		if ( ! Options::is_enabled( 'seo_editor_indicators' ) || ! ( $post instanceof \WP_Post ) ) {
			return;
		}

		$post_type_obj = get_post_type_object( $post->post_type );
		if ( ! ( $post_type_obj instanceof \WP_Post_Type ) || empty( $post_type_obj->public ) || 'attachment' === $post->post_type ) {
			return;
		}

		$saved_seo  = (int) get_post_meta( $post->ID, '_digitaluna_technical_seo_assistant_seo_score', true );
		$saved_read = (int) get_post_meta( $post->ID, '_digitaluna_technical_seo_assistant_readability_score', true );
		?>
		<div class="misc-pub-section dtseo-submitbox-row" id="dtseo-publish-indicator">
			<span class="dtseo-submitbox-item">
				<span class="dtseo-dot dtseo-dot--neutral" id="dtseo-pub-seo-dot" aria-hidden="true"></span>
				<?php esc_html_e( 'SEO:', 'digitaluna-technical-seo-assistant' ); ?>
				<strong id="dtseo-pub-seo-text"><?php echo esc_html( (string) $saved_seo ); ?>/100</strong>
			</span>
			<span class="dtseo-submitbox-item">
				<span class="dtseo-dot dtseo-dot--neutral" id="dtseo-pub-read-dot" aria-hidden="true"></span>
				<?php esc_html_e( 'Readability:', 'digitaluna-technical-seo-assistant' ); ?>
				<strong id="dtseo-pub-read-text"><?php echo esc_html( (string) $saved_read ); ?>/100</strong>
			</span>
			<span class="dtseo-submitbox-item">
				<span class="dtseo-dot dtseo-dot--neutral" id="dtseo-pub-hard-dot" aria-hidden="true"></span>
				<?php esc_html_e( 'Hard Rules:', 'digitaluna-technical-seo-assistant' ); ?>
				<strong id="dtseo-pub-hard-text">—</strong>
			</span>
		</div>
		<?php
	}

	/**
	 * Render the per-post/page SEO, Readability & Schema Indicators Metabox.
	 *
	 * @param \WP_Post $post Current post being edited.
	 */
	public function render_metabox( $post ) {
		wp_nonce_field( 'digitaluna_technical_seo_assistant_seo_metabox_save', 'digitaluna_technical_seo_assistant_seo_metabox_nonce' );

		$seo_title           = (string) get_post_meta( $post->ID, '_digitaluna_technical_seo_assistant_seo_title', true );
		$seo_desc            = (string) get_post_meta( $post->ID, '_digitaluna_technical_seo_assistant_seo_desc', true );
		$seo_canonical       = (string) get_post_meta( $post->ID, '_digitaluna_technical_seo_assistant_seo_canonical', true );
		$seo_noindex         = ! empty( get_post_meta( $post->ID, '_digitaluna_technical_seo_assistant_seo_noindex', true ) );
		$seo_nofollow        = ! empty( get_post_meta( $post->ID, '_digitaluna_technical_seo_assistant_seo_nofollow', true ) );
		$focus_keyphrase     = (string) get_post_meta( $post->ID, '_digitaluna_technical_seo_assistant_focus_keyphrase', true );
		$content_format_meta = (string) get_post_meta( $post->ID, '_digitaluna_technical_seo_assistant_content_format', true );
		$content_format      = in_array( $content_format_meta, array( 'guide', 'blog', 'service', 'news' ), true )
			? $content_format_meta
			: self::default_content_format( $post->post_type );

		$schema_page_meta = (string) get_post_meta( $post->ID, '_digitaluna_technical_seo_assistant_schema_page_type', true );
		$schema_page_type = in_array( $schema_page_meta, array( 'auto', 'WebPage', 'AboutPage', 'ContactPage' ), true )
			? $schema_page_meta
			: 'auto';

		$schema_article_meta = (string) get_post_meta( $post->ID, '_digitaluna_technical_seo_assistant_schema_article_type', true );
		$schema_article_type = in_array( $schema_article_meta, array( 'auto', 'none', 'Article', 'BlogPosting', 'NewsArticle' ), true )
			? $schema_article_meta
			: 'auto';

		$cornerstone       = ! empty( get_post_meta( $post->ID, '_digitaluna_technical_seo_assistant_cornerstone', true ) );
		$preview_date_meta = get_post_meta( $post->ID, '_digitaluna_technical_seo_assistant_preview_date', true );
		if ( '' === $preview_date_meta ) {
			$preview_date = in_array( $content_format, array( 'guide', 'blog', 'news' ), true ) && 'page' !== $post->post_type;
		} else {
			$preview_date = '1' === (string) $preview_date_meta;
		}

		$preview_ts       = ! empty( $post->post_date ) ? strtotime( $post->post_date ) : time();
		$preview_date_str = date_i18n( 'M j, Y', $preview_ts ? $preview_ts : time() );

		$preview_title = '' !== $seo_title ? $this->parse_vars( $seo_title, $post ) : $this->parse_vars(
			(string) Options::get( 'page' === $post->post_type ? 'seo_page_title' : 'seo_post_title', '{title} {separator} {site_title}' ),
			$post
		);
		$preview_desc  = '' !== $seo_desc ? $seo_desc : self::trim_text( $this->extract_post_excerpt( $post ), 160 );
		$permalink     = get_permalink( $post->ID ) ?: home_url( '/' );

		$view = include DIGITALUNA_TECHNICAL_SEO_ASSISTANT_DIR . 'admin/views/metabox-seo.php';
		if ( is_callable( $view ) ) {
			$view(
				array(
					'is_active'               => self::is_active(),
					'seo_title'               => $seo_title,
					'seo_desc'                => $seo_desc,
					'seo_canonical'           => $seo_canonical,
					'seo_noindex'             => $seo_noindex,
					'seo_nofollow'            => $seo_nofollow,
					'focus_keyphrase'         => $focus_keyphrase,
					'content_format'          => $content_format,
					'schema_page_type'        => $schema_page_type,
					'schema_article_type'     => $schema_article_type,
					'cornerstone'             => $cornerstone,
					'preview_date'            => $preview_date,
					'preview_date_str'        => $preview_date_str,
					'preview_title'           => $preview_title,
					'preview_desc'            => $preview_desc,
					'permalink'               => $permalink,
					'saved_seo_score'         => (int) get_post_meta( $post->ID, '_digitaluna_technical_seo_assistant_seo_score', true ),
					'saved_readability_score' => (int) get_post_meta( $post->ID, '_digitaluna_technical_seo_assistant_readability_score', true ),
				)
			);
		}
	}

	/**
	 * Persist per-post SEO, Editorial Format, Schema, and Indicator score metadata on save_post.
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

		$title           = isset( $_POST['digitaluna_technical_seo_assistant_seo_title'] ) ? sanitize_text_field( wp_unslash( $_POST['digitaluna_technical_seo_assistant_seo_title'] ) ) : '';
		$desc            = isset( $_POST['digitaluna_technical_seo_assistant_seo_desc'] ) ? sanitize_textarea_field( wp_unslash( $_POST['digitaluna_technical_seo_assistant_seo_desc'] ) ) : '';
		$canonical       = isset( $_POST['digitaluna_technical_seo_assistant_seo_canonical'] ) ? esc_url_raw( wp_unslash( $_POST['digitaluna_technical_seo_assistant_seo_canonical'] ) ) : '';
		$noindex         = ! empty( $_POST['digitaluna_technical_seo_assistant_seo_noindex'] ) ? 1 : 0;
		$nofollow        = ! empty( $_POST['digitaluna_technical_seo_assistant_seo_nofollow'] ) ? 1 : 0;
		$focus_keyphrase = isset( $_POST['digitaluna_technical_seo_assistant_focus_keyphrase'] ) ? sanitize_text_field( wp_unslash( $_POST['digitaluna_technical_seo_assistant_focus_keyphrase'] ) ) : '';

		$raw_format     = isset( $_POST['digitaluna_technical_seo_assistant_content_format'] ) ? sanitize_key( wp_unslash( $_POST['digitaluna_technical_seo_assistant_content_format'] ) ) : '';
		$content_format = in_array( $raw_format, array( 'guide', 'blog', 'service', 'news' ), true ) ? $raw_format : '';

		$raw_page_type    = isset( $_POST['digitaluna_technical_seo_assistant_schema_page_type'] ) ? sanitize_text_field( wp_unslash( $_POST['digitaluna_technical_seo_assistant_schema_page_type'] ) ) : 'auto';
		$schema_page_type = in_array( $raw_page_type, array( 'WebPage', 'AboutPage', 'ContactPage' ), true ) ? $raw_page_type : '';

		$raw_article_type    = isset( $_POST['digitaluna_technical_seo_assistant_schema_article_type'] ) ? sanitize_text_field( wp_unslash( $_POST['digitaluna_technical_seo_assistant_schema_article_type'] ) ) : 'auto';
		$schema_article_type = in_array( $raw_article_type, array( 'none', 'Article', 'BlogPosting', 'NewsArticle' ), true ) ? $raw_article_type : '';

		$cornerstone  = ! empty( $_POST['digitaluna_technical_seo_assistant_cornerstone'] ) ? '1' : '';
		$preview_date = ! empty( $_POST['digitaluna_technical_seo_assistant_preview_date'] ) ? '1' : '0';

		$seo_score  = isset( $_POST['digitaluna_technical_seo_assistant_seo_score'] ) ? min( 100, absint( wp_unslash( $_POST['digitaluna_technical_seo_assistant_seo_score'] ) ) ) : 0;
		$read_score = isset( $_POST['digitaluna_technical_seo_assistant_readability_score'] ) ? min( 100, absint( wp_unslash( $_POST['digitaluna_technical_seo_assistant_readability_score'] ) ) ) : 0;

		self::update_or_delete_meta( $post_id, '_digitaluna_technical_seo_assistant_seo_title', $title );
		self::update_or_delete_meta( $post_id, '_digitaluna_technical_seo_assistant_seo_desc', $desc );
		self::update_or_delete_meta( $post_id, '_digitaluna_technical_seo_assistant_seo_canonical', $canonical );
		self::update_or_delete_meta( $post_id, '_digitaluna_technical_seo_assistant_seo_noindex', $noindex ? '1' : '' );
		self::update_or_delete_meta( $post_id, '_digitaluna_technical_seo_assistant_seo_nofollow', $nofollow ? '1' : '' );
		self::update_or_delete_meta( $post_id, '_digitaluna_technical_seo_assistant_focus_keyphrase', $focus_keyphrase );
		self::update_or_delete_meta( $post_id, '_digitaluna_technical_seo_assistant_content_format', $content_format );
		self::update_or_delete_meta( $post_id, '_digitaluna_technical_seo_assistant_schema_page_type', $schema_page_type );
		self::update_or_delete_meta( $post_id, '_digitaluna_technical_seo_assistant_schema_article_type', $schema_article_type );
		self::update_or_delete_meta( $post_id, '_digitaluna_technical_seo_assistant_cornerstone', $cornerstone );
		update_post_meta( $post_id, '_digitaluna_technical_seo_assistant_preview_date', $preview_date );
		update_post_meta( $post_id, '_digitaluna_technical_seo_assistant_seo_score', (string) $seo_score );
		update_post_meta( $post_id, '_digitaluna_technical_seo_assistant_readability_score', (string) $read_score );
	}

	/**
	 * AJAX handler: check whether another post/page already targets the same Focus Keyphrase.
	 */
	public function ajax_check_keyphrase(): void {
		check_ajax_referer( 'digitaluna_technical_seo_assistant_metabox_nonce', 'nonce' );

		$post_id = isset( $_POST['post_id'] ) ? absint( wp_unslash( $_POST['post_id'] ) ) : 0;
		if ( $post_id > 0 ? ! current_user_can( 'edit_post', $post_id ) : ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized.', 'digitaluna-technical-seo-assistant' ) ), 403 );
		}

		$keyphrase = isset( $_POST['keyphrase'] ) ? sanitize_text_field( wp_unslash( $_POST['keyphrase'] ) ) : '';
		$matches   = '' !== trim( $keyphrase ) ? self::find_duplicate_keyphrase_posts( $keyphrase, $post_id ) : array();

		wp_send_json_success(
			array(
				'keyphrase'  => $keyphrase,
				'duplicates' => $matches,
			)
		);
	}

	/**
	 * Find up to 5 other posts/pages targeting the exact same focus keyphrase (case-insensitive).
	 *
	 * @param string $keyphrase       Focus keyphrase.
	 * @param int    $exclude_post_id Current post ID to exclude.
	 * @return array<int, array{id: int, title: string, edit_url: string, status: string}>
	 */
	public static function find_duplicate_keyphrase_posts( $keyphrase, $exclude_post_id = 0 ) {
		global $wpdb;

		$normalized = function_exists( 'mb_strtolower' )
			? mb_strtolower( trim( preg_replace( '/\s+/', ' ', (string) $keyphrase ) ?? (string) $keyphrase ), 'UTF-8' )
			: strtolower( trim( preg_replace( '/\s+/', ' ', (string) $keyphrase ) ?? (string) $keyphrase ) );

		if ( '' === $normalized || ! ( $wpdb instanceof \wpdb ) ) {
			return array();
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$post_ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT DISTINCT p.ID
				FROM {$wpdb->postmeta} pm
				INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
				WHERE pm.meta_key = %s
					AND LOWER(TRIM(pm.meta_value)) = %s
					AND p.ID <> %d
					AND p.post_status IN ('publish', 'future', 'draft', 'pending', 'private')
					AND p.post_type NOT IN ('revision', 'attachment', 'nav_menu_item')
				ORDER BY p.post_modified DESC
				LIMIT 5",
				'_digitaluna_technical_seo_assistant_focus_keyphrase',
				$normalized,
				(int) $exclude_post_id
			)
		);

		if ( ! is_array( $post_ids ) || empty( $post_ids ) ) {
			return array();
		}

		$results = array();
		foreach ( $post_ids as $pid ) {
			$pid = (int) $pid;
			if ( $pid <= 0 ) {
				continue;
			}
			$title    = html_entity_decode( wp_strip_all_tags( (string) get_the_title( $pid ) ), ENT_QUOTES, 'UTF-8' );
			$edit_url = current_user_can( 'edit_post', $pid ) ? (string) get_edit_post_link( $pid, 'raw' ) : '';
			$results[] = array(
				'id'       => $pid,
				'title'    => '' !== $title ? $title : '#' . $pid,
				'edit_url' => $edit_url,
				'status'   => (string) get_post_status( $pid ),
			);
		}

		return $results;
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
	 * Detect whether a text/HTML lead contains leaked internal editorial draft metadata
	 * (YAML frontmatter or editorial key-value headers such as meta_description:, audit_60:, status naskah:, rencana foto:).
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

		$head = function_exists( 'mb_substr' ) ? mb_substr( $plain, 0, 600, 'UTF-8' ) : substr( $plain, 0, 600 );
		if ( 1 === preg_match( '/\b(?:meta_description|audit_60|status\s+naskah|rencana\s+foto|focus_keyphrase|subkategori)\s*:/i', $head ) ) {
			return true;
		}

		$generic_hits = preg_match_all( '/\b(?:judul|slug|penulis|tags|sumber)\s*:/i', $head );
		return is_int( $generic_hits ) && $generic_hits >= 2;
	}

	/**
	 * Strip accidentally pasted YAML frontmatter or internal editorial draft metadata headers
	 * (e.g. meta_description, audit_60, status naskah, rencana foto, slug/tags blocks) before generating excerpts.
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

		// 2. Drop leading <p> blocks (including Gutenberg wp:paragraph wrappers) that contain unmistakable editorial metadata keys.
		$unique_re = '/\b(?:meta_description|audit_60|status\s+naskah|rencana\s+foto|focus_keyphrase|subkategori)\s*:/i';
		$all_re    = '/\b(?:judul|slug|penulis|subkategori|meta_description|tags|sumber|audit_60|status\s+naskah|rencana\s+foto|focus_keyphrase)\s*:/i';
		$max_loops = 12;
		while ( $max_loops-- > 0 && preg_match( '/\A((?:\s*<!--[\s\S]*?-->\s*)*<p\b[^>]*>.*?<\/p>\s*(?:<!--[\s\S]*?-->\s*)*)/is', $text, $first_p ) ) {
			$first_plain = trim( wp_strip_all_tags( $first_p[1] ) );
			$has_unique  = 1 === preg_match( $unique_re, $first_plain );
			$meta_hits   = preg_match_all( $all_re, $first_plain );
			if ( $has_unique || ( is_int( $meta_hits ) && $meta_hits >= 2 ) ) {
				$text = ltrim( substr( $text, strlen( $first_p[1] ) ) );
				continue;
			}
			break;
		}

		// 3. Strip leading plain-text/single-line key: value editorial headers only when the leading header cluster
		//    contains a unique editorial key or at least 2 editorial keys (avoids stripping a lone "Sumber:" credit).
		$lines        = preg_split( '/\R/', $text ) ?: array();
		$line_meta_re = '/^\s*(?:judul|slug|penulis|subkategori|meta_description|tags|sumber|audit_60|status\s+naskah|rencana\s+foto|focus_keyphrase)\s*:/i';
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
				if ( 1 === preg_match( $unique_re, $plain_line ) ) {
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
