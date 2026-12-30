<?php
/**
 * WordPress Dashboard UI controller using native Settings API, admin-post, and nonce-verified admin-ajax.
 *
 * Strictly zero custom REST API routes, zero external telemetry, zero promotional banners,
 * and zero global admin CSS outside the plugin's own screens.
 *
 * @package Digitaluna_Technical_SEO_Assistant
 */

namespace Digitaluna_Technical_SEO_Assistant;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the Digitaluna Technical SEO Assistant admin menu, assets, Settings API, and interactive tools.
 */
class Admin {

	/**
	 * Top-level menu slug matching the plugin slug.
	 */
	const MENU_SLUG = 'digitaluna-technical-seo-assistant';

	/**
	 * Return valid UI tabs in display order (resolved lazily after init for WP 6.7+ i18n).
	 *
	 * @return array<string, string>
	 */
	public function get_tabs() {
		return array(
			'dashboard'         => __( 'Dashboard', 'digitaluna-technical-seo-assistant' ),
			'search-console'    => __( 'Search Console', 'digitaluna-technical-seo-assistant' ),
			'search-appearance' => __( 'Search Appearance', 'digitaluna-technical-seo-assistant' ),
			'sitemap'           => __( 'XML Sitemap', 'digitaluna-technical-seo-assistant' ),
			'environment'       => __( 'Environment', 'digitaluna-technical-seo-assistant' ),
			'frontend'          => __( 'Frontend', 'digitaluna-technical-seo-assistant' ),
			'media'             => __( 'Media', 'digitaluna-technical-seo-assistant' ),
			'pagespeed'         => __( 'PageSpeed & GTmetrix', 'digitaluna-technical-seo-assistant' ),
			'tools'             => __( 'Tools', 'digitaluna-technical-seo-assistant' ),
		);
	}

	/**
	 * Register all WordPress admin hooks.
	 */
	public function register_hooks() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_filter( 'plugin_action_links_' . DIGITALUNA_TECHNICAL_SEO_ASSISTANT_BASENAME, array( $this, 'add_settings_link' ) );

		// Nonce-protected interactive tool handlers (zero REST API).
		add_action( 'wp_ajax_digitaluna_technical_seo_assistant_clear_assets', array( $this, 'ajax_clear_assets' ) );
		add_action( 'wp_ajax_digitaluna_technical_seo_assistant_run_db_cleanup', array( $this, 'ajax_run_db_cleanup' ) );
		add_action( 'wp_ajax_digitaluna_technical_seo_assistant_run_speed_test', array( $this, 'ajax_run_speed_test' ) );
		add_action( 'wp_ajax_digitaluna_technical_seo_assistant_batch_media', array( $this, 'ajax_batch_media' ) );
		add_action( 'wp_ajax_digitaluna_technical_seo_assistant_toggle_auto_max_seo', array( $this, 'ajax_toggle_auto_max_seo' ) );
		add_action( 'wp_ajax_digitaluna_technical_seo_assistant_toggle_editor_indicator', array( $this, 'ajax_toggle_editor_indicator' ) );

		// Native admin-post handlers for JSON Export, Import, Reset, CSV Export, and Plugins-screen Editor Indicator toggle.
		add_action( 'admin_post_digitaluna_technical_seo_assistant_export_settings', array( $this, 'handle_export' ) );
		add_action( 'admin_post_digitaluna_technical_seo_assistant_import_settings', array( $this, 'handle_import' ) );
		add_action( 'admin_post_digitaluna_technical_seo_assistant_reset_settings', array( $this, 'handle_reset' ) );
		add_action( 'admin_post_digitaluna_technical_seo_assistant_export_csv', array( $this, 'handle_export_csv' ) );
		add_action( 'admin_post_digitaluna_technical_seo_assistant_toggle_editor_indicators', array( $this, 'handle_toggle_editor_indicators' ) );
		add_action( 'admin_notices', array( $this, 'render_plugins_toggle_notice' ) );
	}

	/**
	 * Register top-level Digitaluna Technical SEO Assistant admin menu with native 20x20 PNG icon.
	 */
	public function register_menu() {
		add_menu_page(
			__( 'Digitaluna Technical SEO Assistant', 'digitaluna-technical-seo-assistant' ),
			__( 'SEO Assistant', 'digitaluna-technical-seo-assistant' ),
			'manage_options',
			self::MENU_SLUG,
			array( $this, 'render_page' ),
			DIGITALUNA_TECHNICAL_SEO_ASSISTANT_URL . 'admin/images/menu-icon.png',
			81
		);
	}

	/**
	 * Add quick "Settings" and "SEO & Readability Indicators" toggle links on the Plugins list screen.
	 *
	 * @param mixed $links Existing plugin action links.
	 * @return array<int, string>
	 */
	public function add_settings_link( $links ) {
		if ( ! is_array( $links ) ) {
			$links = array();
		}

		$url         = admin_url( 'admin.php?page=' . self::MENU_SLUG );
		$extra_links = array(
			'<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'digitaluna-technical-seo-assistant' ) . '</a>',
		);

		if ( current_user_can( 'manage_options' ) ) {
			$enabled    = Options::is_enabled( 'seo_editor_indicators' );
			$toggle_url = wp_nonce_url(
				admin_url( 'admin-post.php?action=digitaluna_technical_seo_assistant_toggle_editor_indicators' ),
				'digitaluna_technical_seo_assistant_toggle_editor_indicators'
			);
			$label      = $enabled
				? __( 'Article / Page Editor SEO Indicator: On', 'digitaluna-technical-seo-assistant' )
				: __( 'Article / Page Editor SEO Indicator: Off', 'digitaluna-technical-seo-assistant' );
			$title_attr = $enabled
				? __( 'Click to disable Article / Page Editor SEO Indicator in Post and Page editors', 'digitaluna-technical-seo-assistant' )
				: __( 'Click to enable Article / Page Editor SEO Indicator in Post and Page editors', 'digitaluna-technical-seo-assistant' );

			$extra_links[] = '<a href="' . esc_url( $toggle_url ) . '" title="' . esc_attr( $title_attr ) . '">' . esc_html( $label ) . '</a>';
		}

		return array_merge( $extra_links, $links );
	}

	/**
	 * Register unified plugin setting with WordPress Settings API.
	 */
	public function register_settings() {
		register_setting(
			'digitaluna_technical_seo_assistant_settings_group',
			DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( Options::class, 'sanitize' ),
				'default'           => Options::defaults(),
			)
		);
	}

	/**
	 * Enqueue lightweight vanilla CSS and vanilla JS strictly on the Digitaluna Technical SEO Assistant admin screen.
	 *
	 * @param mixed $hook_suffix Current admin screen hook suffix.
	 */
	public function enqueue_assets( $hook_suffix = '' ) {
		if ( 'toplevel_page_' . self::MENU_SLUG !== (string) $hook_suffix ) {
			return;
		}

		wp_enqueue_style(
			'digitaluna-technical-seo-assistant-admin',
			DIGITALUNA_TECHNICAL_SEO_ASSISTANT_URL . 'admin/css/admin.css',
			array(),
			DIGITALUNA_TECHNICAL_SEO_ASSISTANT_VERSION
		);

		wp_enqueue_script(
			'digitaluna-technical-seo-assistant-admin',
			DIGITALUNA_TECHNICAL_SEO_ASSISTANT_URL . 'admin/js/admin.js',
			array(),
			DIGITALUNA_TECHNICAL_SEO_ASSISTANT_VERSION,
			true
		);

		wp_localize_script(
			'digitaluna-technical-seo-assistant-admin',
			'digitalunaTechnicalSeoAssistantAdmin',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'digitaluna_technical_seo_assistant_admin_nonce' ),
				'i18n'    => array(
					'running'      => __( 'Running...', 'digitaluna-technical-seo-assistant' ),
					'testing'      => __( 'Running performance analysis (15-30s)...', 'digitaluna-technical-seo-assistant' ),
					'clearing'     => __( 'Clearing...', 'digitaluna-technical-seo-assistant' ),
					'cleaning'     => __( 'Cleaning database...', 'digitaluna-technical-seo-assistant' ),
					'processing'   => __( 'Processing images...', 'digitaluna-technical-seo-assistant' ),
					'done'              => __( 'Completed.', 'digitaluna-technical-seo-assistant' ),
					'errorGeneric'      => __( 'Request failed. Please try again.', 'digitaluna-technical-seo-assistant' ),
					'confirmReset'      => __( 'Reset all Digitaluna Technical SEO Assistant settings to defaults?', 'digitaluna-technical-seo-assistant' ),
					'applyingMaxSeo'    => __( 'Applying Auto Setting Max SEO...', 'digitaluna-technical-seo-assistant' ),
					'restoringSettings' => __( 'Restoring previous SEO settings...', 'digitaluna-technical-seo-assistant' ),
					'savingToggle'      => __( 'Saving setting...', 'digitaluna-technical-seo-assistant' ),
					'maxSeoOn'          => __( 'Max SEO Active', 'digitaluna-technical-seo-assistant' ),
					'maxSeoOff'         => __( 'Off', 'digitaluna-technical-seo-assistant' ),
					'indicatorOn'       => __( 'On', 'digitaluna-technical-seo-assistant' ),
					'indicatorOff'      => __( 'Off (Default)', 'digitaluna-technical-seo-assistant' ),
				),
			)
		);
	}

	/**
	 * Determine the currently requested tab slug.
	 *
	 * @return string
	 */
	public function get_active_tab() {
		$tabs = $this->get_tabs();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'dashboard';
		return array_key_exists( $tab, $tabs ) ? $tab : 'dashboard';
	}

	/**
	 * Render the Digitaluna Technical SEO Assistant admin dashboard shell and active tab template.
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'digitaluna-technical-seo-assistant' ) );
		}

		$dtseo_tabs       = $this->get_tabs();
		$dtseo_active_tab = $this->get_active_tab();
		$dtseo_opts       = Options::all();
		$dtseo_summary    = Options::get_summary_counts();
		$dtseo_assets     = Assets_Store::stats();

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$dtseo_notice_code = isset( $_GET['dtseo_notice'] ) ? sanitize_key( wp_unslash( $_GET['dtseo_notice'] ) ) : '';

		$render_layout = include DIGITALUNA_TECHNICAL_SEO_ASSISTANT_DIR . 'admin/views/layout.php';
		if ( is_callable( $render_layout ) ) {
			$render_layout( $dtseo_tabs, $dtseo_active_tab, $dtseo_opts, $dtseo_summary, $dtseo_assets, $dtseo_notice_code );
		}
	}

	/**
	 * AJAX handler: clear generated minified/combined CSS files.
	 */
	public function ajax_clear_assets(): void {
		check_ajax_referer( 'digitaluna_technical_seo_assistant_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized.', 'digitaluna-technical-seo-assistant' ) ), 403 );
		}

		$deleted = Assets_Store::purge_all( false );
		$stats   = Assets_Store::stats();

		wp_send_json_success(
			array(
				'deleted' => $deleted,
				'stats'   => $stats,
				/* translators: %d: number of removed CSS files */
				'message' => sprintf( __( 'Cleared %d generated CSS file(s).', 'digitaluna-technical-seo-assistant' ), $deleted ),
			)
		);
	}

	/**
	 * AJAX handler: run selected database maintenance tasks on demand.
	 */
	public function ajax_run_db_cleanup(): void {
		check_ajax_referer( 'digitaluna_technical_seo_assistant_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized.', 'digitaluna-technical-seo-assistant' ) ), 403 );
		}

		$raw_tasks = isset( $_POST['tasks'] ) && is_array( $_POST['tasks'] )
			? array_map( 'sanitize_key', wp_unslash( $_POST['tasks'] ) )
			: array();
		$tasks     = array_values( array_intersect( Database::TASKS, $raw_tasks ) );

		if ( empty( $tasks ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Select at least one cleanup task before running maintenance.', 'digitaluna-technical-seo-assistant' ) )
			);
		}

		$db      = new Database();
		$results = $db->run_tasks( $tasks );
		$counts  = Database::get_counts();
		$total   = array_sum( $results );

		wp_send_json_success(
			array(
				'results'      => $results,
				'counts'       => $counts,
				'last_cleanup' => (string) get_option( 'digitaluna_technical_seo_assistant_last_db_cleanup', '' ),
				/* translators: %d: total database items cleaned */
				'message'      => sprintf( __( 'Database maintenance complete (%d item(s) cleaned/optimized).', 'digitaluna-technical-seo-assistant' ), $total ),
			)
		);
	}

	/**
	 * AJAX handler: run on-demand Google PageSpeed Insights v5 or GTmetrix v2.0 performance analysis.
	 */
	public function ajax_run_speed_test() {
		check_ajax_referer( 'digitaluna_technical_seo_assistant_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized.', 'digitaluna-technical-seo-assistant' ) ), 403 );
		}

		$url      = isset( $_POST['url'] ) ? esc_url_raw( wp_unslash( $_POST['url'] ) ) : home_url( '/' );
		$strategy = isset( $_POST['strategy'] ) ? sanitize_key( wp_unslash( $_POST['strategy'] ) ) : 'mobile';
		$engine   = isset( $_POST['engine'] ) ? sanitize_key( wp_unslash( $_POST['engine'] ) ) : 'psi';
		$extra    = array(
			'location'   => isset( $_POST['location'] ) ? sanitize_text_field( wp_unslash( $_POST['location'] ) ) : (string) Options::get( 'gtmetrix_location', '1' ),
			'connection' => isset( $_POST['connection'] ) ? sanitize_key( wp_unslash( $_POST['connection'] ) ) : (string) Options::get( 'gtmetrix_connection', 'unthrottled' ),
			'adblock'    => isset( $_POST['adblock'] ) ? ( ! empty( $_POST['adblock'] ) ? 1 : 0 ) : (int) Options::get( 'gtmetrix_adblock', 0 ),
		);

		$result = Pagespeed::run_test( $url, $strategy, $engine, $extra );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		$history = Pagespeed::get_history();

		wp_send_json_success(
			array(
				'result'    => $result,
				'history'   => $history,
				'trend_svg' => Pagespeed::render_trend_svg( $history ),
				'message'   => 'gtmetrix' === $engine
					? __( 'GTmetrix performance analysis completed.', 'digitaluna-technical-seo-assistant' )
					: __( 'PageSpeed Insights analysis completed.', 'digitaluna-technical-seo-assistant' ),
			)
		);
	}

	/**
	 * AJAX handler: batch-process existing Media Library images (compression or WebP).
	 */
	public function ajax_batch_media() {
		check_ajax_referer( 'digitaluna_technical_seo_assistant_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized.', 'digitaluna-technical-seo-assistant' ) ), 403 );
		}

		$mode = isset( $_POST['mode'] ) ? sanitize_key( wp_unslash( $_POST['mode'] ) ) : 'webp';
		if ( ! in_array( $mode, array( 'compress', 'webp' ), true ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid batch mode.', 'digitaluna-technical-seo-assistant' ) ) );
		}

		if ( 'webp' === $mode && ! Media::supports_webp() ) {
			wp_send_json_error( array( 'message' => __( 'WebP encoding is not supported by PHP GD/Imagick on this server.', 'digitaluna-technical-seo-assistant' ) ) );
		}

		if ( 'compress' === $mode && (int) Options::get( 'image_compression_level', 0 ) <= 0 ) {
			wp_send_json_error( array( 'message' => __( 'Select a compression level (Low, Medium, or High) and save settings first.', 'digitaluna-technical-seo-assistant' ) ) );
		}

		$media = new Media();
		$batch = $media->process_batch( $mode, 5 );
		$stats = Media::get_library_stats();

		wp_send_json_success(
			array(
				'batch' => $batch,
				'stats' => $stats,
			)
		);
	}

	/**
	 * Download current plugin settings as a JSON file.
	 */
	public function handle_export() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized.', 'digitaluna-technical-seo-assistant' ) );
		}

		check_admin_referer( 'digitaluna_technical_seo_assistant_export_action', 'digitaluna_technical_seo_assistant_export_nonce' );

		$filename = 'digitaluna-technical-seo-assistant-settings-' . gmdate( 'Y-m-d' ) . '.json';
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON file download.
		echo Options::export_json( false );
		exit;
	}

	/**
	 * Download performance test history as an RFC-4180 CSV report.
	 */
	public function handle_export_csv() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized.', 'digitaluna-technical-seo-assistant' ) );
		}

		check_admin_referer( 'digitaluna_technical_seo_assistant_export_csv_action', 'digitaluna_technical_seo_assistant_export_csv_nonce' );

		$filename = 'digitaluna-technical-seo-assistant-performance-report-' . gmdate( 'Y-m-d' ) . '.csv';
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSV file download.
		echo Pagespeed::build_csv();
		exit;
	}

	/**
	 * Import settings from pasted JSON string.
	 */
	public function handle_import() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized.', 'digitaluna-technical-seo-assistant' ) );
		}

		check_admin_referer( 'digitaluna_technical_seo_assistant_import_action', 'digitaluna_technical_seo_assistant_import_nonce' );

		$raw_json = isset( $_POST['digitaluna_technical_seo_assistant_import_json'] ) ? sanitize_textarea_field( wp_unslash( $_POST['digitaluna_technical_seo_assistant_import_json'] ) ) : '';
		$ok       = '' !== trim( $raw_json ) && Options::import_json( $raw_json );

		$redirect = add_query_arg(
			array(
				'page'         => self::MENU_SLUG,
				'tab'          => 'tools',
				'dtseo_notice' => $ok ? 'imported' : 'import_failed',
			),
			admin_url( 'admin.php' )
		);

		wp_safe_redirect( $redirect );
		exit;
	}

	/**
	 * Reset all settings to clean defaults, remove .htaccess blocks, and clear generated CSS files.
	 */
	public function handle_reset() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized.', 'digitaluna-technical-seo-assistant' ) );
		}

		check_admin_referer( 'digitaluna_technical_seo_assistant_reset_action', 'digitaluna_technical_seo_assistant_reset_nonce' );

		Htaccess::remove_all_blocks();
		Assets_Store::purge_all( false );
		wp_clear_scheduled_hook( 'digitaluna_technical_seo_assistant_db_maintenance_cron' );
		wp_clear_scheduled_hook( 'digitaluna_technical_seo_assistant_assets_gc_cron' );
		wp_clear_scheduled_hook( 'digitaluna_technical_seo_assistant_monitor_cron' );
		wp_clear_scheduled_hook( 'digitaluna_technical_seo_assistant_weekly_digest_cron' );

		update_option( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY, Options::defaults(), false );
		delete_option( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_MAX_SEO_BACKUP_KEY );
		Options::flush_cache();

		$redirect = add_query_arg(
			array(
				'page'         => self::MENU_SLUG,
				'tab'          => 'tools',
				'dtseo_notice' => 'reset',
			),
			admin_url( 'admin.php' )
		);

		wp_safe_redirect( $redirect );
		exit;
	}

	/**
	 * AJAX handler: Toggle "Auto Setting Max SEO" directly from the Dashboard readiness card.
	 */
	public function ajax_toggle_auto_max_seo(): void {
		check_ajax_referer( 'digitaluna_technical_seo_assistant_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized.', 'digitaluna-technical-seo-assistant' ) ), 403 );
		}

		$enable = isset( $_POST['enabled'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['enabled'] ) );
		$result = Options::apply_auto_max_seo( $enable );
		$sum    = $result['summary'];

		$total_active = ( $sum['seo']['active'] ?? 0 ) + $sum['environment']['active'] + $sum['frontend']['active'] + $sum['media']['active'];
		$total_all    = max( 1, ( $sum['seo']['total'] ?? 0 ) + $sum['environment']['total'] + $sum['frontend']['total'] + $sum['media']['total'] );
		$pct          = (int) round( ( $total_active / $total_all ) * 100 );
		$dash_offset  = (int) round( 251.2 - ( 251.2 * $pct / 100 ) );

		$hero_text = sprintf(
			/* translators: 1: active optimizations count, 2: total optimizations count */
			__( '%1$d of %2$d core SEO and Core Web Vitals optimizations are currently active. Digitaluna Technical SEO Assistant operates without page-cache conflicts, custom REST endpoints, or background telemetry.', 'digitaluna-technical-seo-assistant' ),
			(int) $total_active,
			(int) $total_all
		);

		if ( $enable ) {
			$message = sprintf(
				/* translators: 1: active optimizations count, 2: total optimizations count */
				__( 'Auto Setting Max SEO enabled (%1$d/%2$d optimizations active). Previous settings saved — toggle off anytime to restore.', 'digitaluna-technical-seo-assistant' ),
				(int) $total_active,
				(int) $total_all
			);
		} else {
			$message = ! empty( $result['restored'] )
				? __( 'Auto Setting Max SEO disabled. Your previous settings have been restored.', 'digitaluna-technical-seo-assistant' )
				: __( 'Auto Setting Max SEO disabled and optimization presets reverted to defaults.', 'digitaluna-technical-seo-assistant' );
		}

		wp_send_json_success(
			array(
				'enabled'     => $enable,
				'restored'    => ! empty( $result['restored'] ),
				'summary'     => $sum,
				'totalActive' => $total_active,
				'totalAll'    => $total_all,
				'pct'         => $pct,
				'dashOffset'  => $dash_offset,
				'heroText'    => $hero_text,
				'message'     => $message,
			)
		);
	}

	/**
	 * AJAX handler: Toggle "Article / Page Editor SEO Indicator" directly from the Dashboard.
	 */
	public function ajax_toggle_editor_indicator(): void {
		check_ajax_referer( 'digitaluna_technical_seo_assistant_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized.', 'digitaluna-technical-seo-assistant' ) ), 403 );
		}

		$enable                        = isset( $_POST['enabled'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['enabled'] ) );
		$opts                          = Options::all();
		$opts['seo_editor_indicators'] = $enable ? 1 : 0;

		update_option( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY, $opts, false );
		Options::flush_cache();

		$message = $enable
			? __( 'Article / Page Editor SEO Indicator enabled.', 'digitaluna-technical-seo-assistant' )
			: __( 'Article / Page Editor SEO Indicator disabled.', 'digitaluna-technical-seo-assistant' );

		wp_send_json_success(
			array(
				'enabled' => $enable,
				'message' => $message,
			)
		);
	}

	/**
	 * Toggle the Article / Page Editor SEO Indicator directly from the Plugins list screen.
	 */
	public function handle_toggle_editor_indicators() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized.', 'digitaluna-technical-seo-assistant' ) );
		}

		check_admin_referer( 'digitaluna_technical_seo_assistant_toggle_editor_indicators' );

		$opts                          = Options::all();
		$next_state                    = empty( $opts['seo_editor_indicators'] ) ? 1 : 0;
		$opts['seo_editor_indicators'] = $next_state;

		update_option( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY, $opts, false );
		Options::flush_cache();

		$redirect = add_query_arg(
			array(
				'dtseo_editor_indicators' => $next_state ? 'on' : 'off',
			),
			admin_url( 'plugins.php' )
		);

		wp_safe_redirect( $redirect );
		exit;
	}

	/**
	 * Display confirmation notice on Plugins screen after toggling Article / Page Editor SEO Indicator.
	 */
	public function render_plugins_toggle_notice() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! ( $screen instanceof \WP_Screen ) || 'plugins' !== $screen->id ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$status = isset( $_GET['dtseo_editor_indicators'] ) ? sanitize_key( wp_unslash( $_GET['dtseo_editor_indicators'] ) ) : '';
		if ( ! in_array( $status, array( 'on', 'off' ), true ) ) {
			return;
		}

		$message = 'on' === $status
			? __( 'Digitaluna Technical SEO Assistant: Article / Page Editor SEO Indicator enabled.', 'digitaluna-technical-seo-assistant' )
			: __( 'Digitaluna Technical SEO Assistant: Article / Page Editor SEO Indicator disabled.', 'digitaluna-technical-seo-assistant' );

		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $message ) . '</p></div>';
	}
}
