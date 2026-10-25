<?php

defined( 'ABSPATH' ) || exit;
class DHDC_Option_Scanner {
    private DHDC_Plugin_Signatures $signatures;

    public function __construct( DHDC_Plugin_Signatures $signatures ) {
        $this->signatures = $signatures;
    }

    public function get_type() : string {
        return 'option';
    }

    public function scan() : array {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- option names are not known ahead of the scan.
        $options = $wpdb->get_results( "SELECT option_name, LENGTH(option_value) AS size, autoload FROM {$wpdb->options} WHERE option_name NOT LIKE '\\_transient\\_%' AND option_name NOT LIKE '\\_site\\_transient\\_%'" );
        $results = [];
        foreach ( $options as $opt ) {
            if ( DHDC_Core_Allowlist::is_core_option( $opt->option_name ) ) {
                continue;
            }
            if ( str_starts_with( $opt->option_name, 'dhdc_' ) ) {
                continue;
            }
            $match = $this->signatures->identify_option( $opt->option_name );
            $plugin = $match['plugin'] ?? '';
            if ( !$plugin ) {
                continue;
            }
            if ( $this->signatures->is_plugin_active( $plugin ) ) {
                continue;
            }
            $row = [
                'type'       => 'option',
                'name'       => $opt->option_name,
                'plugin'     => $plugin,
                'selectable' => true,
                'size'       => (int) $opt->size,
                'autoload'   => $opt->autoload,
                'details'    => sprintf( 
                    /* translators: 1: plugin slug or name, 2: autoload value (yes/no) */
                    __( 'Option from %1$s (not active), autoload: %2$s', 'deskhush-data-cleanup' ),
                    $plugin,
                    $opt->autoload
                 ),
            ];
            $results[] = $row;
        }
        return $results;
    }

    public function delete( string $name ) : bool {
        if ( '' === $name || str_starts_with( $name, 'dhdc_' ) ) {
            return false;
        }
        if ( DHDC_Core_Allowlist::is_core_option( $name ) ) {
            return false;
        }
        $plugin = (string) ($this->signatures->identify_option( $name )['plugin'] ?? '');
        if ( '' === $plugin || $this->signatures->is_plugin_active( $plugin ) ) {
            return false;
        }
        return delete_option( $name );
    }

    public function export( string $name ) : array {
        return [
            'option_name'  => $name,
            'option_value' => get_option( $name ),
        ];
    }

}
