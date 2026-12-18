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
			$webpage = array(
				'@type'    => is_archive() ? 'CollectionPage' : 'WebPage',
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

			// 4. BreadcrumbList + Article / BlogPosting nodes on single posts.
			if ( is_singular( 'post' ) ) {
				$post = get_queried_object();
				if ( $post instanceof \WP_Post ) {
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
