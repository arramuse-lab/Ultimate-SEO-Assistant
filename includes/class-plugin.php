<?php
/**
 * Main plugin orchestrator wiring all non-cache SEO and speed optimization modules.
 *
 * @package Digitaluna_Technical_SEO_Assistant
 */

namespace Digitaluna_Technical_SEO_Assistant;

defined( 'ABSPATH' ) || exit;

/**
 * Singleton plugin bootstrapper.
 */
class Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var self|null
	 */
	private static $instance = null;

	/**
	 * Return singleton instance.
	 *
	 * @return self
	 */
	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Wire up all Digitaluna Technical SEO Assistant modules (strictly zero page caching, zero REST API, zero telemetry).
	 */
	public function init() {
		// SEO & Search Engine modules.
		( new Search_Console() )->register_hooks();
		( new Search_Appearance() )->register_hooks();
		( new Sitemap() )->register_hooks();

		// Environment modules.
		( new Heartbeat() )->register_hooks();
		( new Database() )->register_hooks();

		// Frontend & Resource Hints optimization modules.
		( new Fonts_Dns() )->register_hooks();
		( new Frontend() )->register_hooks();
		( new Parser() )->register_hooks();

		// Media optimization module.
		( new Media() )->register_hooks();

		// Performance Monitoring & Weekly Digest cron module.
		( new Pagespeed() )->register_hooks();

		// Admin Dashboard UI (native WordPress Settings API + nonce-verified admin-ajax/admin-post).
		if ( is_admin() ) {
			( new Admin() )->register_hooks();
		}

		// Optional WP-CLI commands.
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			Cli::register();
		}
	}

	/**
	 * Detect active visual page-builder preview/editor requests so frontend optimizers yield safely.
	 *
	 * @return bool
	 */
	public static function is_builder_request(): bool {
		$builder_params = array(
			'elementor-preview',
			'et_fb',
			'fl_builder',
			'vc_editable',
			'bricks',
			'ct_builder',
			'tve',
			'brizy-edit',
			'brizy-edit-iframe',
			'cornerstone_preview',
		);

		foreach ( $builder_params as $param ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( isset( $_GET[ $param ] ) ) {
				return true;
			}
		}

		return false;
	}
}
