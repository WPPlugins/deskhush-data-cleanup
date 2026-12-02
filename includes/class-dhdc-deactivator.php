<?php
defined( 'ABSPATH' ) || exit;

class DHDC_Deactivator {

	public static function deactivate(): void {
		wp_clear_scheduled_hook( 'dhdc_scan_report' );
		$timestamp = wp_next_scheduled( 'dhdc_scan_report' );
		while ( $timestamp ) {
			wp_unschedule_event( $timestamp, 'dhdc_scan_report' );
			$timestamp = wp_next_scheduled( 'dhdc_scan_report' );
		}
	}
}
