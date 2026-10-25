<?php

/**
 * Plugin Name:       Deskhush Data Cleanup
 * Description:       Find leftover plugin options after uninstall. Review before delete — no scheduled auto-clean.
 * Version:           0.2.10
 * Requires at least: 6.0
 * Requires PHP:      8.0
 * Author:            Jason Madden
 * License:           GPL-2.0-or-later
 * Text Domain:       deskhush-data-cleanup
 */
defined( 'ABSPATH' ) || exit;
define( 'DHDC_VERSION', '0.2.10' );
define( 'DHDC_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'DHDC_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
require_once DHDC_PLUGIN_DIR . 'includes/class-dhdc-core-allowlist.php';
require_once DHDC_PLUGIN_DIR . 'includes/class-dhdc-plugin-signatures.php';
require_once DHDC_PLUGIN_DIR . 'includes/class-dhdc-option-scanner.php';
require_once DHDC_PLUGIN_DIR . 'includes/class-dhdc-cleanup-log.php';
require_once DHDC_PLUGIN_DIR . 'includes/class-dhdc-admin-page.php';
require_once DHDC_PLUGIN_DIR . 'includes/class-dhdc-uninstaller.php';
function dhdc_load_license() : void {
    foreach ( [DHDC_PLUGIN_DIR . 'includes/plugin-suite-shared/plugin-suite-bootstrap.php', dirname( DHDC_PLUGIN_DIR, 2 ) . '/shared/php/plugin-suite-bootstrap.php'] as $bootstrap ) {
        if ( is_readable( $bootstrap ) ) {
            require_once $bootstrap;
            plugin_suite_register( 'dhdc', __FILE__ );
            return;
        }
    }
}

/**
 * Freemius SDK access. The array must be written inline so the Free ZIP sets is_premium to false.
 *
 * @return object
 */
if ( !function_exists( 'dhdc_fs' ) ) {
    function dhdc_fs() {
        global $dhdc_fs;
        if ( !isset( $dhdc_fs ) ) {
            $sdk = dirname( __FILE__ ) . '/vendor/freemius/wordpress-sdk/start.php';
            if ( !is_readable( $sdk ) ) {
                $sdk = dirname( __FILE__ ) . '/vendor/freemius/start.php';
            }
            if ( is_readable( $sdk ) ) {
                require_once $sdk;
            }
            if ( function_exists( 'fs_dynamic_init' ) ) {
                $dhdc_fs = fs_dynamic_init( array(
                    'id'               => '40752',
                    'slug'             => 'deskhush-data-cleanup',
                    'type'             => 'plugin',
                    'public_key'       => 'pk_a147e6adf73b7270ba872d23e7e44',
                    'is_premium'       => false,
                    'premium_suffix'   => 'Premium',
                    'has_addons'       => false,
                    'has_paid_plans'   => true,
                    'is_org_compliant' => true,
                    'menu'             => array(
                        'slug'    => 'deskhush-data-cleanup',
                        'support' => false,
                    ),
                    'is_live'          => true,
                ) );
            }
        }
        if ( !isset( $dhdc_fs ) ) {
            if ( class_exists( '\\PluginSuite\\Shared\\License' ) ) {
                $dhdc_fs = \PluginSuite\Shared\License::free_only( 'dhdc' );
            } else {
                // Do not name a method is__premium_only — Freemius Free preprocessor strips those.
                $dhdc_fs = new class {
                    public function __call( string $name, array $arguments ) {
                        if ( 'is__premium_only' === $name ) {
                            return false;
                        }
                        return null;
                    }

                    public function is_premium_build() : bool {
                        return false;
                    }

                    public function is_free_plan() : bool {
                        return true;
                    }

                    public function get_upgrade_url() : string {
                        return '#';
                    }

                }
;
            }
        }
        return $dhdc_fs;
    }

    dhdc_fs();
    do_action( 'dhdc_fs_loaded' );
}
function dhdc_activate() : void {
    dhdc_load_license();
    if ( function_exists( 'plugin_suite_site_supported' ) && !plugin_suite_site_supported() ) {
        require_once ABSPATH . 'wp-admin/includes/plugin.php';
        deactivate_plugins( plugin_basename( __FILE__ ) );
        wp_die( esc_html__( 'Deskhush Data Cleanup does not support WordPress Multisite in v1. Activate it on a single-site install.', 'deskhush-data-cleanup' ), esc_html__( 'Plugin Activation Error', 'deskhush-data-cleanup' ), [
            'back_link' => true,
        ] );
    }
    require_once DHDC_PLUGIN_DIR . 'includes/class-dhdc-activator.php';
    DHDC_Activator::activate();
}

function dhdc_deactivate() : void {
    require_once DHDC_PLUGIN_DIR . 'includes/class-dhdc-deactivator.php';
    DHDC_Deactivator::deactivate();
}

register_activation_hook( __FILE__, 'dhdc_activate' );
register_deactivation_hook( __FILE__, 'dhdc_deactivate' );
function dhdc_init() : void {
    dhdc_load_license();
    if ( function_exists( 'plugin_suite_site_supported' ) && !plugin_suite_site_supported() ) {
        add_action( 'admin_notices', 'plugin_suite_unsupported_multisite_notice' );
        return;
    }
    if ( !is_admin() ) {
        return;
    }
    $signatures = new DHDC_Plugin_Signatures();
    $log = new DHDC_Cleanup_Log();
    $exporter = null;
    $scanners = [new DHDC_Option_Scanner($signatures)];
    ( new DHDC_Admin_Page(
        $scanners,
        $log,
        $exporter,
        $signatures
    ) )->register_hooks();
}

add_action( 'plugins_loaded', 'dhdc_init' );
function dhdc_register_uninstall() : void {
    dhdc_load_license();
    if ( function_exists( 'plugin_suite_register_uninstall_hook' ) ) {
        plugin_suite_register_uninstall_hook( dhdc_fs(), __FILE__, 'dhdc_uninstall_cleanup' );
        return;
    }
    register_uninstall_hook( __FILE__, 'dhdc_uninstall_cleanup' );
}

dhdc_register_uninstall();