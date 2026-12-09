<?php
/**
 * Scheduled and on-demand WordPress database maintenance.
 *
 * @package Digitaluna_Technical_SEO_Assistant
 */

namespace Digitaluna_Technical_SEO_Assistant;

defined( 'ABSPATH' ) || exit;

/**
 * Cleans up database overhead safely using WordPress core deletion functions and prepared queries.
 */
class Database {

	/**
	 * Supported maintenance task keys.
	 *
	 * @var array<int, string>
	 */
	const TASKS = array(
		'revisions',
		'auto_drafts',
		'trashed_posts',
		'spam_comments',
		'trash_comments',
		'expired_transients',
		'optimize_tables',
	);

	/**
	 * Register cron hook for scheduled database maintenance.
	 */
	public function register_hooks(): void {
		add_action( 'digitaluna_technical_seo_assistant_db_maintenance_cron', array( $this, 'run_scheduled' ) );
	}

	/**
	 * Run all tasks currently enabled in plugin options (invoked by WP-Cron or CLI).
	 *
	 * @return array<string, int> Counts of removed/optimized items per task.
	 */
	public function run_scheduled(): array {
		$selected = array();

		$map = array(
			'revisions'          => 'db_delete_revisions',
			'auto_drafts'        => 'db_delete_auto_drafts',
			'trashed_posts'      => 'db_delete_trashed_posts',
			'spam_comments'      => 'db_delete_spam_comments',
			'trash_comments'     => 'db_delete_trash_comments',
			'expired_transients' => 'db_delete_expired_transients',
			'optimize_tables'    => 'db_optimize_tables',
		);

		foreach ( $map as $task => $opt_key ) {
			if ( Options::is_enabled( $opt_key ) ) {
				$selected[] = $task;
			}
		}

		if ( empty( $selected ) ) {
			return array();
		}

		return $this->run_tasks( $selected );
	}

	/**
	 * Execute a list of cleanup tasks immediately.
	 *
	 * @param array<int, string> $tasks Task names from self::TASKS.
	 * @return array<string, int> Map of task => items affected.
	 */
	public function run_tasks( array $tasks ): array {
		$results = array();

		foreach ( $tasks as $task ) {
			if ( ! in_array( $task, self::TASKS, true ) ) {
				continue;
			}

			switch ( $task ) {
				case 'revisions':
					$results[ $task ] = $this->delete_revisions();
					break;
				case 'auto_drafts':
					$results[ $task ] = $this->delete_auto_drafts();
					break;
				case 'trashed_posts':
					$results[ $task ] = $this->delete_trashed_posts();
					break;
				case 'spam_comments':
					$results[ $task ] = $this->delete_comments_by_status( 'spam' );
					break;
				case 'trash_comments':
					$results[ $task ] = $this->delete_comments_by_status( 'trash' );
					break;
				case 'expired_transients':
					$results[ $task ] = $this->delete_expired_transients();
					break;
				case 'optimize_tables':
					$results[ $task ] = $this->optimize_tables();
					break;
			}
		}

		update_option( 'digitaluna_technical_seo_assistant_last_db_cleanup', current_time( 'mysql' ), false );

		return $results;
	}

	/**
	 * Collect current database bloat counts for display in the Environment tab.
	 *
	 * @return array<string, int>
	 */
	public static function get_counts(): array {
		global $wpdb;

		$now = time();

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$revisions = (int) $wpdb->get_var(
			$wpdb->prepare( "SELECT COUNT(ID) FROM {$wpdb->posts} WHERE post_type = %s", 'revision' )
		);

		$auto_drafts = (int) $wpdb->get_var(
			$wpdb->prepare( "SELECT COUNT(ID) FROM {$wpdb->posts} WHERE post_status = %s", 'auto-draft' )
		);

		$trashed_posts = (int) $wpdb->get_var(
			$wpdb->prepare( "SELECT COUNT(ID) FROM {$wpdb->posts} WHERE post_status = %s", 'trash' )
		);

		$spam_comments = (int) $wpdb->get_var(
			$wpdb->prepare( "SELECT COUNT(comment_ID) FROM {$wpdb->comments} WHERE comment_approved = %s", 'spam' )
		);

		$trash_comments = (int) $wpdb->get_var(
			$wpdb->prepare( "SELECT COUNT(comment_ID) FROM {$wpdb->comments} WHERE comment_approved = %s", 'trash' )
		);

		$expired_transients = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(option_id) FROM {$wpdb->options} WHERE option_name LIKE %s AND CAST(option_value AS UNSIGNED) < %d",
				$wpdb->esc_like( '_transient_timeout_' ) . '%',
				$now
			)
		);

		$optimizable_tables = 0;
		if ( defined( 'DB_NAME' ) && '' !== (string) DB_NAME ) {
			try {
				$prev_suppress = $wpdb->suppress_errors( true );
				$res           = $wpdb->get_var(
					$wpdb->prepare(
						'SELECT COUNT(table_name) FROM information_schema.tables WHERE table_schema = %s AND table_name LIKE %s AND data_free > 0',
						DB_NAME,
						$wpdb->esc_like( $wpdb->prefix ) . '%'
					)
				);
				$wpdb->suppress_errors( $prev_suppress );
				$optimizable_tables = (int) $res;
			} catch ( \Throwable $e ) {
				$optimizable_tables = 0;
			}
		}
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching

		return array(
			'revisions'          => $revisions,
			'auto_drafts'        => $auto_drafts,
			'trashed_posts'      => $trashed_posts,
			'spam_comments'      => $spam_comments,
			'trash_comments'     => $trash_comments,
			'expired_transients' => $expired_transients,
			'optimize_tables'    => $optimizable_tables,
		);
	}

	/**
	 * Delete post revisions.
	 *
	 * @return int Count removed.
	 */
	private function delete_revisions(): int {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$ids = $wpdb->get_col(
			$wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s LIMIT 500", 'revision' )
		);

		$count = 0;
		foreach ( $ids as $id ) {
			if ( wp_delete_post_revision( (int) $id ) ) {
				$count++;
			}
		}

		return $count;
	}

	/**
	 * Delete auto-drafts.
	 *
	 * @return int Count removed.
	 */
	private function delete_auto_drafts(): int {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$ids = $wpdb->get_col(
			$wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_status = %s LIMIT 500", 'auto-draft' )
		);

		$count = 0;
		foreach ( $ids as $id ) {
			if ( wp_delete_post( (int) $id, true ) ) {
				$count++;
			}
		}

		return $count;
	}

	/**
	 * Delete trashed posts permanently.
	 *
	 * @return int Count removed.
	 */
	private function delete_trashed_posts(): int {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$ids = $wpdb->get_col(
			$wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_status = %s LIMIT 500", 'trash' )
		);

		$count = 0;
		foreach ( $ids as $id ) {
			if ( wp_delete_post( (int) $id, true ) ) {
				$count++;
			}
		}

		return $count;
	}

	/**
	 * Delete spam or trashed comments.
	 *
	 * @param string $status 'spam' or 'trash'.
	 * @return int Count removed.
	 */
	private function delete_comments_by_status( string $status ): int {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$ids = $wpdb->get_col(
			$wpdb->prepare( "SELECT comment_ID FROM {$wpdb->comments} WHERE comment_approved = %s LIMIT 500", $status )
		);

		$count = 0;
		foreach ( $ids as $id ) {
			if ( wp_delete_comment( (int) $id, true ) ) {
				$count++;
			}
		}

		return $count;
	}

	/**
	 * Delete expired transients from wp_options.
	 *
	 * @return int Count removed.
	 */
	private function delete_expired_transients(): int {
		global $wpdb;

		$now = time();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$names = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s AND CAST(option_value AS UNSIGNED) < %d LIMIT 500",
				$wpdb->esc_like( '_transient_timeout_' ) . '%',
				$now
			)
		);

		$count = 0;
		foreach ( $names as $name ) {
			$transient = substr( (string) $name, strlen( '_transient_timeout_' ) );
			if ( '' !== $transient && delete_transient( $transient ) ) {
				$count++;
			}
		}

		return $count;
	}

	/**
	 * Run OPTIMIZE TABLE on WordPress tables with reclaimable data_free.
	 *
	 * @return int Number of tables optimized.
	 */
	private function optimize_tables(): int {
		global $wpdb;

		if ( ! defined( 'DB_NAME' ) || '' === (string) DB_NAME ) {
			return 0;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$tables = $wpdb->get_col(
			$wpdb->prepare(
				'SELECT table_name FROM information_schema.tables WHERE table_schema = %s AND table_name LIKE %s AND data_free > 0',
				DB_NAME,
				$wpdb->esc_like( $wpdb->prefix ) . '%'
			)
		);

		$excluded = (array) apply_filters( 'digitaluna_technical_seo_assistant_db_optimize_exclude_tables', array() );
		$count    = 0;

		foreach ( $tables as $table ) {
			$table_name = (string) $table;
			if ( '' === $table_name || in_array( $table_name, $excluded, true ) ) {
				continue;
			}

			// Allow only safe SQL identifier characters.
			if ( ! preg_match( '/^[a-zA-Z0-9_]+$/', $table_name ) ) {
				continue;
			}

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$wpdb->query( "OPTIMIZE TABLE `{$table_name}`" );
			$count++;
		}

		return $count;
	}
}
