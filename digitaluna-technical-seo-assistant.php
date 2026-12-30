<?php
/**
 * Plugin Name:       Digitaluna Technical SEO Assistant
 * Plugin URI:        https://www.digitaluna.co.id/plugin-digitaluna-technical-seo-assistant/
 * Description:       Technical SEO, XML sitemap controls, Core Web Vitals optimization, image compression, WebP conversion, and PageSpeed Insights and GTmetrix performance testing.
 * Version:           1.0.3
 * Requires at least: 6.9
 * Requires PHP:      7.4
 * Author:            Komara
 * Author URI:        https://github.com/arramuse-lab
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       digitaluna-technical-seo-assistant
 * Domain Path:       /languages
 *
 * @package Digitaluna_Technical_SEO_Assistant
 */

namespace Digitaluna_Technical_SEO_Assistant;

defined( 'ABSPATH' ) || exit;

define( 'DIGITALUNA_TECHNICAL_SEO_ASSISTANT_VERSION', '1.0.3' );
define( 'DIGITALUNA_TECHNICAL_SEO_ASSISTANT_FILE', __FILE__ );
define( 'DIGITALUNA_TECHNICAL_SEO_ASSISTANT_DIR', plugin_dir_path( __FILE__ ) );
define( 'DIGITALUNA_TECHNICAL_SEO_ASSISTANT_URL', plugin_dir_url( __FILE__ ) );
define( 'DIGITALUNA_TECHNICAL_SEO_ASSISTANT_BASENAME', plugin_basename( __FILE__ ) );
define( 'DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY', 'digitaluna_technical_seo_assistant_options' );
define( 'DIGITALUNA_TECHNICAL_SEO_ASSISTANT_HISTORY_KEY', 'digitaluna_technical_seo_assistant_speed_history' );
define( 'DIGITALUNA_TECHNICAL_SEO_ASSISTANT_ALERTS_KEY', 'digitaluna_technical_seo_assistant_alert_log' );
define( 'DIGITALUNA_TECHNICAL_SEO_ASSISTANT_MAX_SEO_BACKUP_KEY', 'digitaluna_technical_seo_assistant_max_seo_backup' );

/**
 * PSR-4 style autoloader for Digitaluna_Technical_SEO_Assistant\ classes inside includes/.
 */
spl_autoload_register(
	static function ( $class_name ) {
		if ( ! is_string( $class_name ) ) {
			return;
		}

		$prefix = 'Digitaluna_Technical_SEO_Assistant\\';

		if ( 0 !== strpos( $class_name, $prefix ) ) {
			return;
		}

		$relative = substr( $class_name, strlen( $prefix ) );
		$slug     = strtolower( str_replace( array( '\\', '_' ), array( '/', '-' ), $relative ) );
		$file     = DIGITALUNA_TECHNICAL_SEO_ASSISTANT_DIR . 'includes/class-' . $slug . '.php';

		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}
);

/**
 * Activation routine: seed defaults without overwriting existing settings or performing side effects.
 */
function activate() {
	if ( false === get_option( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY, false ) ) {
		add_option( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY, Options::defaults(), '', 'no' );
	}
}

/**
 * Deactivation routine: unschedule plugin cron hooks.
 */
function deactivate() {
	wp_clear_scheduled_hook( 'digitaluna_technical_seo_assistant_db_maintenance_cron' );
	wp_clear_scheduled_hook( 'digitaluna_technical_seo_assistant_assets_gc_cron' );
	wp_clear_scheduled_hook( 'digitaluna_technical_seo_assistant_monitor_cron' );
	wp_clear_scheduled_hook( 'digitaluna_technical_seo_assistant_weekly_digest_cron' );
}

register_activation_hook( __FILE__, __NAMESPACE__ . '\\activate' );
register_deactivation_hook( __FILE__, __NAMESPACE__ . '\\deactivate' );

/**
 * Boot the plugin once WordPress plugins are loaded.
 */
function boot() {
	Plugin::instance()->init();
}

add_action( 'plugins_loaded', __NAMESPACE__ . '\\boot' );
