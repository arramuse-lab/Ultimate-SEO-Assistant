<?php
/**
 * Lightweight WP-CLI commands for Digitaluna Technical SEO Assistant.
 *
 * @package Digitaluna_Technical_SEO_Assistant
 */

namespace Digitaluna_Technical_SEO_Assistant;

defined( 'ABSPATH' ) || exit;

/**
 * Registers `wp digitaluna-technical-seo-assistant` CLI utilities when WP-CLI is present.
 */
class Cli {

	/**
	 * Register WP-CLI subcommands.
	 */
	public static function register(): void {
		if ( ! defined( 'WP_CLI' ) || ! WP_CLI || ! class_exists( '\WP_CLI' ) ) {
			return;
		}

		\WP_CLI::add_command( 'digitaluna-technical-seo-assistant status', array( __CLASS__, 'status' ) );
		\WP_CLI::add_command( 'digitaluna-technical-seo-assistant clear-assets', array( __CLASS__, 'clear_assets' ) );
		\WP_CLI::add_command( 'digitaluna-technical-seo-assistant db-cleanup', array( __CLASS__, 'db_cleanup' ) );
		\WP_CLI::add_command( 'digitaluna-technical-seo-assistant export', array( __CLASS__, 'export' ) );
		\WP_CLI::add_command( 'digitaluna-technical-seo-assistant import', array( __CLASS__, 'import' ) );
	}

	/**
	 * Show active Digitaluna Technical SEO Assistant optimization counts and generated CSS disk usage.
	 *
	 * ## EXAMPLES
	 *     wp digitaluna-technical-seo-assistant status
	 */
	public static function status(): void {
		$summary = Options::get_summary_counts();
		$assets  = Assets_Store::stats();

		\WP_CLI::line( 'Digitaluna Technical SEO Assistant v' . DIGITALUNA_TECHNICAL_SEO_ASSISTANT_VERSION );
		\WP_CLI::line( sprintf( 'SEO optimizations:         %d/%d', $summary['seo']['active'], $summary['seo']['total'] ) );
		\WP_CLI::line( sprintf( 'Environment optimizations: %d/%d', $summary['environment']['active'], $summary['environment']['total'] ) );
		\WP_CLI::line( sprintf( 'Frontend optimizations:    %d/%d', $summary['frontend']['active'], $summary['frontend']['total'] ) );
		\WP_CLI::line( sprintf( 'Media optimizations:       %d/%d', $summary['media']['active'], $summary['media']['total'] ) );
		\WP_CLI::line( sprintf( 'Generated CSS assets:      %d files (%s)', $assets['files'], $assets['formatted'] ) );
	}

	/**
	 * Delete generated minified and combined CSS asset files.
	 *
	 * ## EXAMPLES
	 *     wp digitaluna-technical-seo-assistant clear-assets
	 */
	public static function clear_assets(): void {
		$deleted = Assets_Store::purge_all( false );
		\WP_CLI::success( sprintf( 'Removed %d generated CSS file(s).', $deleted ) );
	}

	/**
	 * Execute configured database maintenance tasks immediately.
	 *
	 * ## EXAMPLES
	 *     wp digitaluna-technical-seo-assistant db-cleanup
	 */
	public static function db_cleanup(): void {
		$db      = new Database();
		$results = $db->run_scheduled();

		if ( empty( $results ) ) {
			\WP_CLI::warning( 'No database cleanup tasks are currently enabled in Digitaluna Technical SEO Assistant settings.' );
			return;
		}

		foreach ( $results as $task => $count ) {
			\WP_CLI::line( sprintf( '  - %s: %d', $task, $count ) );
		}
		\WP_CLI::success( 'Database maintenance completed.' );
	}

	/**
	 * Export Digitaluna Technical SEO Assistant settings as JSON to stdout.
	 *
	 * ## EXAMPLES
	 *     wp digitaluna-technical-seo-assistant export > digitaluna-technical-seo-assistant-settings.json
	 */
	public static function export(): void {
		\WP_CLI::line( Options::export_json( false ) );
	}

	/**
	 * Import Digitaluna Technical SEO Assistant settings from a JSON file path.
	 *
	 * ## OPTIONS
	 * <file>
	 * : Path to JSON file exported by Digitaluna Technical SEO Assistant.
	 *
	 * ## EXAMPLES
	 *     wp digitaluna-technical-seo-assistant import digitaluna-technical-seo-assistant-settings.json
	 *
	 * @param array<int, string> $args Positional CLI arguments.
	 */
	public static function import( array $args ): void {
		$file = $args[0] ?? '';
		if ( '' === $file || ! is_readable( $file ) ) {
			\WP_CLI::error( 'Settings file not found or not readable.' );
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$json = (string) file_get_contents( $file );
		if ( ! Options::import_json( $json ) ) {
			\WP_CLI::error( 'Invalid Digitaluna Technical SEO Assistant JSON file.' );
		}

		\WP_CLI::success( 'Digitaluna Technical SEO Assistant settings imported successfully.' );
	}
}
