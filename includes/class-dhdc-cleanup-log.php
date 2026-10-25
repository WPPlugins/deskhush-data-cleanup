<?php
defined( 'ABSPATH' ) || exit;

class DHDC_Cleanup_Log {

	private function table(): string {
		global $wpdb;
		return $wpdb->prefix . 'dhdc_cleanup_log';
	}

	public function log( string $type, string $name, string $action, string $plugin = '', string $details = '' ): void {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- plugin action log table.
		$wpdb->insert(
			$this->table(),
			[
				'item_type'     => $type,
				'item_name'     => $name,
				'source_plugin' => $plugin,
				'action_taken'  => $action,
				'details'       => $details,
			]
		);
	}

	public function get_entries( int $limit = 100, int $offset = 0 ): array {
		global $wpdb;
		$table = esc_sql( $this->table() );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- fixed plugin table name.
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM `{$table}` ORDER BY created_at DESC LIMIT %d OFFSET %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table is $wpdb->prefix plus a fixed suffix.
				$limit,
				$offset
			)
		);
	}

	public function get_count(): int {
		global $wpdb;
		$table = esc_sql( $this->table() );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- fixed plugin table name.
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM `{$table}`" );
	}

	public function clear(): void {
		global $wpdb;
		$table = esc_sql( $this->table() );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- fixed plugin table name.
		$wpdb->query( "TRUNCATE TABLE `{$table}`" );
	}
}
