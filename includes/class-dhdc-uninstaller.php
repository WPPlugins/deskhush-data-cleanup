<?php
defined( 'ABSPATH' ) || exit;

function dhdc_uninstall_cleanup(): void {

	global $wpdb;

	$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}dhdc_cleanup_log" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- uninstall drops this plugin's log table.

	delete_option( 'dhdc_settings' );
}
