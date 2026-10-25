<?php
/**
 * Shared uninstall helpers.
 *
 * @package PluginSuite
 */

namespace PluginSuite\Shared;

defined( 'ABSPATH' ) || exit;

if ( ! trait_exists( Clean_Uninstall::class, false ) ) {

	trait Clean_Uninstall {

		public static function uninstall(): void {
			if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
				return;
			}

			foreach ( static::get_option_keys() as $key ) {
				delete_option( $key );
			}

			global $wpdb;
			foreach ( static::get_table_names() as $table ) {
				$table = esc_sql( $table );
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- uninstall drops plugin tables by name.
				$wpdb->query( "DROP TABLE IF EXISTS `{$table}`" );
			}
		}

		abstract protected static function get_option_keys(): array;

		abstract protected static function get_table_names(): array;
	}
}
