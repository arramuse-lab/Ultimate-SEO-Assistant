<?php
/**
 * Uninstall routine for Ultimate SEO Assistant.
 *
 * Removes plugin options, scheduled events, .htaccess markers, and generated
 * minified/combined CSS assets when the plugin is deleted via WordPress Admin.
 *
 * @package Ultimate_SEO_Assistant
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

if ( ! defined( 'ULTIMATE_SEO_ASSISTANT_DIR' ) ) {
	define( 'ULTIMATE_SEO_ASSISTANT_DIR', plugin_dir_path( __FILE__ ) );
}

require_once ULTIMATE_SEO_ASSISTANT_DIR . 'includes/class-htaccess.php';
require_once ULTIMATE_SEO_ASSISTANT_DIR . 'includes/class-assets-store.php';

// Remove .htaccess blocks managed by Ultimate SEO Assistant.
\Ultimate_SEO_Assistant\Htaccess::remove_all_blocks();

// Clear generated minified/combined CSS files.
\Ultimate_SEO_Assistant\Assets_Store::purge_all( true );

// Clear scheduled cron hooks.
wp_clear_scheduled_hook( 'ultimate_seo_assistant_db_maintenance_cron' );
wp_clear_scheduled_hook( 'ultimate_seo_assistant_assets_gc_cron' );
wp_clear_scheduled_hook( 'ultimate_seo_assistant_monitor_cron' );
wp_clear_scheduled_hook( 'ultimate_seo_assistant_weekly_digest_cron' );

// Delete plugin options.
delete_option( 'ultimate_seo_assistant_options' );
delete_option( 'ultimate_seo_assistant_speed_history' );
delete_option( 'ultimate_seo_assistant_alert_log' );
delete_option( 'ultimate_seo_assistant_last_db_cleanup' );
delete_option( 'ultimate_seo_assistant_gsc_tokens' );
delete_option( 'ultimate_seo_assistant_gsc_stats_cache' );

// Clean up attachment & post SEO meta keys.
delete_metadata( 'post', 0, '_ultimate_seo_assistant_optimized', '', true );
delete_metadata( 'post', 0, '_ultimate_seo_assistant_webp_generated', '', true );
delete_metadata( 'post', 0, '_ultimate_seo_assistant_seo_title', '', true );
delete_metadata( 'post', 0, '_ultimate_seo_assistant_seo_desc', '', true );
delete_metadata( 'post', 0, '_ultimate_seo_assistant_seo_canonical', '', true );
delete_metadata( 'post', 0, '_ultimate_seo_assistant_seo_noindex', '', true );
delete_metadata( 'post', 0, '_ultimate_seo_assistant_seo_nofollow', '', true );
