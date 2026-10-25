<?php
defined( 'ABSPATH' ) || exit;

class DHDC_Deactivator {

	public static function deactivate(): void {
		// Intentionally minimal — cleanup runs on uninstall via Freemius after_uninstall hook.
	}
}
