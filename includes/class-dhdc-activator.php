<?php
defined( 'ABSPATH' ) || exit;

class DHDC_Activator {

	public static function activate(): void {
		self::create_tables();
		add_option( 'dhdc_settings', [
			'show_core_items' => false,
			'ignore_rules'    => '',
		] );
	}

	public static function create_tables(): void {
		global $wpdb;
		$charset = $wpdb->get_charset_collate();
		$table   = $wpdb->prefix . 'dhdc_cleanup_log';

		$sql = "CREATE TABLE {$table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			item_type varchar(50) NOT NULL,
			item_name varchar(255) NOT NULL,
			source_plugin varchar(255) DEFAULT '',
			action_taken varchar(50) NOT NULL,
			details longtext DEFAULT '',
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY (id),
			KEY item_type (item_type),
			KEY created_at (created_at)
		) {$charset};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );
	}
}
