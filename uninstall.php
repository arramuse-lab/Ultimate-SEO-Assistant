<?php
/**
 * Uninstall routine for Digitaluna Technical SEO Assistant.
 *
 * Removes plugin options, scheduled events, .htaccess markers, and generated
 * minified/combined CSS assets when the plugin is deleted via WordPress Admin.
 *
 * @package Digitaluna_Technical_SEO_Assistant
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

if ( ! defined( 'DIGITALUNA_TECHNICAL_SEO_ASSISTANT_DIR' ) ) {
	define( 'DIGITALUNA_TECHNICAL_SEO_ASSISTANT_DIR', plugin_dir_path( __FILE__ ) );
}

require_once DIGITALUNA_TECHNICAL_SEO_ASSISTANT_DIR . 'includes/class-htaccess.php';
require_once DIGITALUNA_TECHNICAL_SEO_ASSISTANT_DIR . 'includes/class-assets-store.php';

// Remove .htaccess blocks managed by Digitaluna Technical SEO Assistant.
\Digitaluna_Technical_SEO_Assistant\Htaccess::remove_all_blocks();

// Clear generated minified/combined CSS files.
\Digitaluna_Technical_SEO_Assistant\Assets_Store::purge_all( true );

// Clear scheduled cron hooks.
wp_clear_scheduled_hook( 'digitaluna_technical_seo_assistant_db_maintenance_cron' );
wp_clear_scheduled_hook( 'digitaluna_technical_seo_assistant_assets_gc_cron' );
wp_clear_scheduled_hook( 'digitaluna_technical_seo_assistant_monitor_cron' );
wp_clear_scheduled_hook( 'digitaluna_technical_seo_assistant_weekly_digest_cron' );

// Delete plugin options.
delete_option( 'digitaluna_technical_seo_assistant_options' );
delete_option( 'digitaluna_technical_seo_assistant_speed_history' );
delete_option( 'digitaluna_technical_seo_assistant_alert_log' );
delete_option( 'digitaluna_technical_seo_assistant_last_db_cleanup' );
delete_option( 'digitaluna_technical_seo_assistant_gsc_tokens' );
delete_option( 'digitaluna_technical_seo_assistant_gsc_stats_cache' );
delete_option( 'digitaluna_technical_seo_assistant_max_seo_backup' );

// Clean up attachment & post SEO meta keys.
delete_metadata( 'post', 0, '_digitaluna_technical_seo_assistant_optimized', '', true );
delete_metadata( 'post', 0, '_digitaluna_technical_seo_assistant_webp_generated', '', true );
delete_metadata( 'post', 0, '_digitaluna_technical_seo_assistant_seo_title', '', true );
delete_metadata( 'post', 0, '_digitaluna_technical_seo_assistant_seo_desc', '', true );
delete_metadata( 'post', 0, '_digitaluna_technical_seo_assistant_seo_canonical', '', true );
delete_metadata( 'post', 0, '_digitaluna_technical_seo_assistant_seo_noindex', '', true );
delete_metadata( 'post', 0, '_digitaluna_technical_seo_assistant_seo_nofollow', '', true );
delete_metadata( 'post', 0, '_digitaluna_technical_seo_assistant_focus_keyphrase', '', true );
delete_metadata( 'post', 0, '_digitaluna_technical_seo_assistant_content_format', '', true );
delete_metadata( 'post', 0, '_digitaluna_technical_seo_assistant_schema_page_type', '', true );
delete_metadata( 'post', 0, '_digitaluna_technical_seo_assistant_schema_article_type', '', true );
delete_metadata( 'post', 0, '_digitaluna_technical_seo_assistant_cornerstone', '', true );
delete_metadata( 'post', 0, '_digitaluna_technical_seo_assistant_preview_date', '', true );
delete_metadata( 'post', 0, '_digitaluna_technical_seo_assistant_seo_score', '', true );
delete_metadata( 'post', 0, '_digitaluna_technical_seo_assistant_readability_score', '', true );
