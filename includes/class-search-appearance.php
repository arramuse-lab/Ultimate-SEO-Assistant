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
			add_action( 'post_submitbox_misc_actions', array( $this, 'render_publish_box_indicator' ) );
			add_action( 'wp_ajax_digitaluna_technical_seo_assistant_check_keyphrase', array( $this, 'ajax_check_keyphrase' ) );
		}

		if ( ! self::is_active() ) {
			return;
		}

		add_filter( 'document_title_separator', array( $this, 'filter_title_separator' ), 20 );
		add_filter( 'pre_get_document_title', array( $this, 'filter_document_title' ), 20 );
		add_filter( 'wp_robots', array( $this, 'filter_wp_robots' ), 20 );
		add_action( 'wp_head', array( $this, 'output_head_meta' ), 2 );
		add_filter( 'get_canonical_url', array( $this, 'filter_singular_canonical' ), 20, 2 );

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
						return $this->parse_vars( $custom, $front_post );
					}
				}
			}

			$template = (string) Options::get( 'seo_home_title', '{site_title} {separator} {tagline}' );
			return $this->parse_vars( $template );
		}

		if ( is_home() ) {
			$posts_page_id = (int) get_option( 'page_for_posts', 0 );
			$posts_page    = $posts_page_id > 0 ? get_post( $posts_page_id ) : null;
			if ( $posts_page instanceof \WP_Post ) {
				$custom = trim( (string) get_post_meta( $posts_page->ID, '_digitaluna_technical_seo_assistant_seo_title', true ) );
				if ( '' !== $custom ) {
					return $this->parse_vars( $custom, $posts_page );
				}

				$template = (string) Options::get( 'seo_page_title', '{title} {separator} {site_title}' );
				return $this->parse_vars( $template, $posts_page );
			}

			$template = (string) Options::get( 'seo_home_title', '{site_title} {separator} {tagline}' );
			return $this->parse_vars( $template );
		}

		if ( is_singular() ) {
			$post = get_queried_object();
			if ( $post instanceof \WP_Post ) {
				$custom = trim( (string) get_post_meta( $post->ID, '_digitaluna_technical_seo_assistant_seo_title', true ) );
				if ( '' !== $custom ) {
					return $this->parse_vars( $custom, $post );
				}

				$opt_key  = 'page' === $post->post_type ? 'seo_page_title' : 'seo_post_title';
				$template = (string) Options::get( $opt_key, '{title} {separator} {site_title}' );
				return $this->parse_vars( $template, $post );
			}
		}

		if ( is_archive() ) {
			$template = (string) Options::get( 'seo_archive_title', '{archive_title} {separator} {site_title}' );
			return $this->parse_vars( $template );
		}

		return '';
	}

	/**
	 * Resolve meta description (trimmed cleanly to ~160 chars on word boundaries).
	 *
	 * @return string
	 */
	public function resolve_description() {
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

			$webpage = array(
				'@type'    => is_archive() ? 'CollectionPage' : $schema_types['page_type'],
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

			// 4. BreadcrumbList + Article / BlogPosting / NewsArticle nodes when active.
			if ( $singular_post instanceof \WP_Post && '' !== $schema_types['article_type'] ) {
				$post          = $singular_post;
				$post_headline = html_entity_decode( wp_strip_all_tags( get_the_title( $post ) ), ENT_QUOTES, 'UTF-8' );
				$author_name   = get_the_author_meta( 'display_name', (int) $post->post_author );

				$crumbs = array(
					array(
						'@type'    => 'ListItem',
						'position' => 1,
						'name'     => $site_name,
						'item'     => $home_url,
					),
				);
				$pos  = 2;
				$cats = get_the_category( $post->ID );
				if ( is_array( $cats ) && ! empty( $cats[0] ) ) {
					$cat_link = get_category_link( $cats[0]->term_id );
					if ( is_string( $cat_link ) ) {
						$crumbs[] = array(
							'@type'    => 'ListItem',
							'position' => $pos++,
							'name'     => html_entity_decode( (string) $cats[0]->name, ENT_QUOTES, 'UTF-8' ),
							'item'     => $cat_link,
						);
					}
				}
				$crumbs[] = array(
					'@type'    => 'ListItem',
					'position' => $pos,
					'name'     => $post_headline,
					'item'     => $url,
				);

				$webpage['breadcrumb'] = array( '@id' => $url . '#breadcrumb' );
				$nodes[]               = $webpage;
				$nodes[]               = array(
					'@type'           => 'BreadcrumbList',
					'@id'             => $url . '#breadcrumb',
					'itemListElement' => $crumbs,
				);

				$article_schema_type = 'BlogPosting' === $schema_types['article_type']
					? array( 'Article', 'BlogPosting' )
					: $schema_types['article_type'];

				$article = array(
					'@type'            => $article_schema_type,
					'@id'              => $url . '#article',
					'headline'         => $post_headline,
					'description'      => $description,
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
			} else {
				$nodes[] = $webpage;
			}
		}

		return array(
			'@context' => 'https://schema.org',
			'@graph'   => $nodes,
		);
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
		if ( ! ( $post instanceof \WP_Post ) ) {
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
		);

		$out = strtr( (string) $template, $replacements );
		$out = preg_replace( '/\s+/', ' ', $out ) ?? $out;
		$out = trim( $out );

		// Trim dangling separator when e.g. tagline is empty.
		$escaped_sep = preg_quote( $sep, '/' );
		$out         = preg_replace( '/^(?:' . $escaped_sep . '\s*)+|(?:\s*' . $escaped_sep . ')+$/', '', $out ) ?? $out;

		return trim( $out );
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
			return wp_strip_all_tags( strip_shortcodes( (string) $post->post_excerpt ) );
		}

		$content = (string) $post->post_content;
		if ( function_exists( 'excerpt_remove_blocks' ) ) {
			$content = excerpt_remove_blocks( $content );
		}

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

		if ( is_paged() ) {
			$paged = max( 1, (int) get_query_var( 'paged' ) );
			return (string) get_pagenum_link( $paged );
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
