<?php

defined( 'ABSPATH' ) || exit;
class DHDC_Admin_Page {
    private array $scanners;

    private DHDC_Cleanup_Log $log;

    private $exporter;

    private DHDC_Plugin_Signatures $signatures;

    public function __construct(
        array $scanners,
        DHDC_Cleanup_Log $log,
        $exporter,
        DHDC_Plugin_Signatures $signatures
    ) {
        $this->scanners = $scanners;
        $this->log = $log;
        $this->exporter = $exporter;
        $this->signatures = $signatures;
    }

    public function register_hooks() : void {
        add_action( 'admin_menu', [$this, 'register_menus'] );
        add_action( 'admin_init', [$this, 'register_settings'] );
        add_action( 'wp_ajax_dhdc_scan', [$this, 'ajax_scan'] );
        add_action( 'wp_ajax_dhdc_delete_items', [$this, 'ajax_delete_items'] );
        add_action( 'admin_enqueue_scripts', [$this, 'enqueue_assets'] );
    }

    public function register_settings() : void {
        register_setting( 'dhdc_settings_group', 'dhdc_settings', [
            'sanitize_callback' => [$this, 'sanitize_settings'],
        ] );
    }

    public function sanitize_settings( $input ) : array {
        $prev = get_option( 'dhdc_settings', [] );
        $out = [
            'show_core_items'     => !empty( $prev['show_core_items'] ),
            'ignore_rules'        => ( is_array( $prev ) ? (string) ($prev['ignore_rules'] ?? '') : '' ),
            'scan_report_enabled' => !empty( $prev['scan_report_enabled'] ),
            'scan_report_email'   => ( is_array( $prev ) ? (string) ($prev['scan_report_email'] ?? '') : '' ),
        ];
        return $out;
    }

    public function register_menus() : void {
        add_menu_page(
            __( 'Deskhush Cleanup', 'deskhush-data-cleanup' ),
            __( 'Deskhush Cleanup', 'deskhush-data-cleanup' ),
            'manage_options',
            'deskhush-data-cleanup',
            [$this, 'render_scan'],
            'dashicons-database-remove',
            86
        );
        add_submenu_page(
            'deskhush-data-cleanup',
            __( 'Scan', 'deskhush-data-cleanup' ),
            __( 'Scan', 'deskhush-data-cleanup' ),
            'manage_options',
            'deskhush-data-cleanup',
            [$this, 'render_scan']
        );
        add_submenu_page(
            'deskhush-data-cleanup',
            __( 'Action Log', 'deskhush-data-cleanup' ),
            __( 'Action Log', 'deskhush-data-cleanup' ),
            'manage_options',
            'dhdc-log',
            [$this, 'render_log']
        );
        add_submenu_page(
            'deskhush-data-cleanup',
            __( 'Settings', 'deskhush-data-cleanup' ),
            __( 'Settings', 'deskhush-data-cleanup' ),
            'manage_options',
            'dhdc-settings',
            [$this, 'render_settings']
        );
    }

    public function enqueue_assets( string $hook ) : void {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- admin screen router via ?page=.
        $page = ( isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '' );
        $dhdc_pages = ['deskhush-data-cleanup', 'dhdc-log', 'dhdc-settings'];
        if ( !in_array( $page, $dhdc_pages, true ) && !str_contains( $hook, 'dhdc-' ) ) {
            return;
        }
        wp_enqueue_style(
            'dhdc-admin',
            DHDC_PLUGIN_URL . 'admin/css/admin.css',
            [],
            DHDC_VERSION
        );
        wp_enqueue_script(
            'dhdc-admin',
            DHDC_PLUGIN_URL . 'admin/js/admin.js',
            ['jquery'],
            DHDC_VERSION,
            true
        );
        $is_pro = false;
        // translators: 1: count of new items, 2: count unchanged, 3: count removed since last scan.
        $compare_summary = __( 'Compare: %1$d new, %2$d same, %3$d gone', 'deskhush-data-cleanup' );
        wp_localize_script( 'dhdc-admin', 'dhdc', [
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( 'dhdc_nonce' ),
            'isPro'   => $is_pro,
            'i18n'    => [
                'scanning'           => __( 'Scanning…', 'deskhush-data-cleanup' ),
                'scanError'          => __( 'Scan failed. Try again.', 'deskhush-data-cleanup' ),
                'noItems'            => __( 'No orphaned data found.', 'deskhush-data-cleanup' ),
                'confirmDelete'      => __( 'Delete the selected items permanently? This cannot be undone. Nothing is deleted on a schedule — only what you confirm now.', 'deskhush-data-cleanup' ),
                'confirmHighRisk'    => __( 'Your selection includes high-risk items. Type DELETE in the next prompt to confirm.', 'deskhush-data-cleanup' ),
                'confirmHighTyped'   => __( 'Type DELETE to permanently remove high-risk items:', 'deskhush-data-cleanup' ),
                'deleting'           => __( 'Deleting…', 'deskhush-data-cleanup' ),
                'deleted'            => __( 'Deleted', 'deskhush-data-cleanup' ),
                'deleteError'        => __( 'Could not delete. Try again.', 'deskhush-data-cleanup' ),
                'exporting'          => __( 'Exporting…', 'deskhush-data-cleanup' ),
                'exported'           => __( 'Backup downloaded.', 'deskhush-data-cleanup' ),
                'exportError'        => __( 'Export failed. Try again.', 'deskhush-data-cleanup' ),
                'reviewOnly'         => __( 'Review only', 'deskhush-data-cleanup' ),
                'filterNoMatch'      => __( 'No rows match the filter.', 'deskhush-data-cleanup' ),
                'csvNeedScan'        => __( 'Run a scan before downloading CSV.', 'deskhush-data-cleanup' ),
                'compareSummary'     => $compare_summary,
                'baselineSaved'      => __( 'Baseline saved. Run scan again to compare.', 'deskhush-data-cleanup' ),
                'exportBeforeDelete' => __( 'Export a JSON backup of heavy autoload options before deleting them.', 'deskhush-data-cleanup' ),
                'playbookEmpty'      => __( 'No heavy autoload options in this scan.', 'deskhush-data-cleanup' ),
                'playbookReady'      => __( 'Heavy autoload options selected. Export before delete.', 'deskhush-data-cleanup' ),
            ],
        ] );
    }

    public function render_scan() : void {
        ?>
		<div class="wrap dhdc-admin">
			<h1><?php 
        esc_html_e( 'Orphaned Data Scanner', 'deskhush-data-cleanup' );
        ?></h1>
			<p class="dhdc-lead">
						<?php 
        esc_html_e( 'Scan for leftover options from inactive or deleted plugins.', 'deskhush-data-cleanup' );
        ?>
				</p>

			<div class="notice notice-info inline">
				<p><?php 
        esc_html_e( 'Manual review only — this plugin never schedules automatic deletion. Unknown-origin tables are listed for review but cannot be deleted here.', 'deskhush-data-cleanup' );
        ?></p>
			</div>

			<div class="dhdc-card">
				<div class="dhdc-toolbar">
					<button type="button" class="button button-primary" id="dhdc-run-scan"><?php 
        esc_html_e( 'Run scan', 'deskhush-data-cleanup' );
        ?></button>
							<button type="button" class="button button-link-delete" id="dhdc-delete-selected" disabled><?php 
        esc_html_e( 'Delete selected', 'deskhush-data-cleanup' );
        ?></button>
					<span class="dhdc-toolbar-spacer"></span>
					<label class="screen-reader-text" for="dhdc-filter-results"><?php 
        esc_html_e( 'Filter results', 'deskhush-data-cleanup' );
        ?></label>
					<input type="search" id="dhdc-filter-results" class="dhdc-filter-input" placeholder="<?php 
        esc_attr_e( 'Filter results…', 'deskhush-data-cleanup' );
        ?>" disabled autocomplete="off">
					<label for="dhdc-filter-autoload">
						<span class="screen-reader-text"><?php 
        esc_html_e( 'Autoload', 'deskhush-data-cleanup' );
        ?></span>
						<select id="dhdc-filter-autoload" disabled>
							<option value=""><?php 
        esc_html_e( 'All autoload', 'deskhush-data-cleanup' );
        ?></option>
							<option value="yes"><?php 
        esc_html_e( 'Autoload yes', 'deskhush-data-cleanup' );
        ?></option>
							<option value="no"><?php 
        esc_html_e( 'Autoload no', 'deskhush-data-cleanup' );
        ?></option>
						</select>
					</label>
					<label for="dhdc-sort-size">
						<span class="screen-reader-text"><?php 
        esc_html_e( 'Sort by size', 'deskhush-data-cleanup' );
        ?></span>
						<select id="dhdc-sort-size" disabled>
							<option value=""><?php 
        esc_html_e( 'Size: default', 'deskhush-data-cleanup' );
        ?></option>
							<option value="desc"><?php 
        esc_html_e( 'Size: largest', 'deskhush-data-cleanup' );
        ?></option>
							<option value="asc"><?php 
        esc_html_e( 'Size: smallest', 'deskhush-data-cleanup' );
        ?></option>
						</select>
					</label>
					<button type="button" class="button" id="dhdc-download-csv" disabled><?php 
        esc_html_e( 'Download CSV', 'deskhush-data-cleanup' );
        ?></button>
					<p class="dhdc-status" id="dhdc-status" aria-live="polite"></p>
				</div>

				<table class="wp-list-table widefat fixed striped" id="dhdc-results">
					<thead>
						<tr>
							<th scope="col" class="check-column"><input type="checkbox" id="dhdc-select-all"></th>
							<th scope="col"><?php 
        esc_html_e( 'Type', 'deskhush-data-cleanup' );
        ?></th>
							<th scope="col"><?php 
        esc_html_e( 'Name', 'deskhush-data-cleanup' );
        ?></th>
							<th scope="col"><?php 
        esc_html_e( 'Source Plugin', 'deskhush-data-cleanup' );
        ?></th>
											<th scope="col"><?php 
        esc_html_e( 'Autoload', 'deskhush-data-cleanup' );
        ?></th>
							<th scope="col"><?php 
        esc_html_e( 'Size', 'deskhush-data-cleanup' );
        ?></th>
							<th scope="col"><?php 
        esc_html_e( 'Compare', 'deskhush-data-cleanup' );
        ?></th>
							<th scope="col"><?php 
        esc_html_e( 'Details', 'deskhush-data-cleanup' );
        ?></th>
						</tr>
					</thead>
					<tbody></tbody>
				</table>
			</div>
		</div>
		<?php 
    }

    public function render_settings() : void {
        $settings = get_option( 'dhdc_settings', [] );
        if ( !is_array( $settings ) ) {
            $settings = [];
        }
        ?>
		<div class="wrap dhdc-admin">
			<h1><?php 
        esc_html_e( 'Settings', 'deskhush-data-cleanup' );
        ?></h1>
			<p class="dhdc-lead"><?php 
        esc_html_e( 'Safety policy and signature pack for Deskhush Data Cleanup.', 'deskhush-data-cleanup' );
        ?></p>

			<div class="notice notice-warning inline">
				<p><?php 
        esc_html_e( 'Safety policy: no cron or scheduled auto-clean. Deletions require an explicit confirmation in the Scan screen. Unknown database tables are never deleted through this plugin.', 'deskhush-data-cleanup' );
        ?></p>
			</div>

			<div class="dhdc-card">
				<p>
					<?php 
        printf( 
            /* translators: 1: signature pack version, 2: number of known plugins */
            esc_html__( 'Signature pack v%1$d — %2$d known plugin patterns.', 'deskhush-data-cleanup' ),
            (int) $this->signatures->get_pack_version(),
            (int) $this->signatures->get_signature_count()
         );
        ?>
				</p>
				<?php 
        if ( dhdc_fs()->is_free_plan() ) {
            ?>
					<p>
						<?php 
            esc_html_e( 'Pro adds table, transient, cron, and orphaned meta detection, risk scoring, ignore/allowlist rules, heavy-autoload playbook with export-before-delete, duplicate-key queue, post-removal recipe, and scheduled scan report email. Free still finds and removes orphaned options, with snapshot compare, autoload/size filters, and CSV download.', 'deskhush-data-cleanup' );
            ?>
						<a href="<?php 
            echo esc_url( dhdc_fs()->get_upgrade_url() );
            ?>"><?php 
            esc_html_e( 'Upgrade', 'deskhush-data-cleanup' );
            ?></a>
					</p>
				<?php 
        } else {
            ?>
					<p><?php 
            esc_html_e( 'Pro features are active: full scan types (including orphaned meta), risk labels, ignore rules, and JSON backup before delete.', 'deskhush-data-cleanup' );
            ?></p>
				<?php 
        }
        ?>
			</div>

		</div>
		<?php 
    }

    public function render_log() : void {
        $entries = $this->log->get_entries( 100 );
        ?>
		<div class="wrap dhdc-admin">
			<h1><?php 
        esc_html_e( 'Cleanup Action Log', 'deskhush-data-cleanup' );
        ?></h1>
			<p class="dhdc-lead"><?php 
        esc_html_e( 'Recent delete and export actions from this plugin.', 'deskhush-data-cleanup' );
        ?></p>

			<div class="dhdc-card">
				<table class="wp-list-table widefat fixed striped">
					<thead>
						<tr>
							<th scope="col"><?php 
        esc_html_e( 'Date', 'deskhush-data-cleanup' );
        ?></th>
							<th scope="col"><?php 
        esc_html_e( 'Type', 'deskhush-data-cleanup' );
        ?></th>
							<th scope="col"><?php 
        esc_html_e( 'Name', 'deskhush-data-cleanup' );
        ?></th>
							<th scope="col"><?php 
        esc_html_e( 'Source Plugin', 'deskhush-data-cleanup' );
        ?></th>
							<th scope="col"><?php 
        esc_html_e( 'Action', 'deskhush-data-cleanup' );
        ?></th>
						</tr>
					</thead>
					<tbody>
					<?php 
        if ( empty( $entries ) ) {
            ?>
						<tr><td colspan="5"><?php 
            esc_html_e( 'No cleanup actions recorded yet.', 'deskhush-data-cleanup' );
            ?></td></tr>
					<?php 
        } else {
            ?>
						<?php 
            foreach ( $entries as $e ) {
                ?>
						<tr>
							<td><?php 
                echo esc_html( $e->created_at );
                ?></td>
							<td><span class="dhdc-type-pill dhdc-type-<?php 
                echo esc_attr( $e->item_type );
                ?>"><?php 
                echo esc_html( $e->item_type );
                ?></span></td>
							<td><code><?php 
                echo esc_html( $e->item_name );
                ?></code></td>
							<td><?php 
                echo esc_html( ( $e->source_plugin ?: '—' ) );
                ?></td>
							<td><?php 
                echo esc_html( $e->action_taken );
                ?></td>
						</tr>
						<?php 
            }
            ?>
					<?php 
        }
        ?>
					</tbody>
				</table>
			</div>
		</div>
		<?php 
    }

    public function ajax_scan() : void {
        check_ajax_referer( 'dhdc_nonce', 'nonce' );
        if ( !current_user_can( 'manage_options' ) ) {
            wp_send_json_error( 'Forbidden', 403 );
        }
        $all = [];
        foreach ( $this->scanners as $scanner ) {
            $all = array_merge( $all, $scanner->scan() );
        }
        $compared = DHDC_Scan_Snapshot::compare_and_save( $all );
        $rows = $compared['rows'];
        $dupes = [];
        wp_send_json_success( [
            'items'   => $rows,
            'summary' => $compared['summary'],
            'dupes'   => $dupes,
        ] );
    }

    /**
     * @return string[]
     */
    private function get_ignore_rules() : array {
        $settings = get_option( 'dhdc_settings', [] );
        $raw = (string) (( is_array( $settings ) ? $settings['ignore_rules'] ?? '' : '' ));
        $lines = ( preg_split( '/\\R/', $raw ) ?: [] );
        $out = [];
        foreach ( $lines as $line ) {
            $line = trim( $line );
            if ( '' !== $line ) {
                $out[] = strtolower( $line );
            }
        }
        return $out;
    }

    /**
     * @param string[] $rules
     */
    private function name_matches_ignore( string $name, array $rules ) : bool {
        $n = strtolower( $name );
        foreach ( $rules as $rule ) {
            if ( '' === $rule ) {
                continue;
            }
            if ( $n === $rule || str_starts_with( $n, $rule ) || str_contains( $n, $rule ) ) {
                return true;
            }
        }
        return false;
    }

    public function ajax_delete_items() : void {
        check_ajax_referer( 'dhdc_nonce', 'nonce' );
        if ( !current_user_can( 'manage_options' ) ) {
            wp_send_json_error( 'Forbidden', 403 );
        }
        $confirmed = isset( $_POST['confirm'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['confirm'] ) );
        if ( !$confirmed ) {
            wp_send_json_error( 'Confirmation required', 400 );
        }
        $confirm_high = isset( $_POST['confirm_high'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['confirm_high'] ) );
        // JSON list; each type/name sanitized per-item below.
        $items_raw = ( isset( $_POST['items'] ) ? sanitize_textarea_field( wp_unslash( $_POST['items'] ) ) : '[]' );
        $items_raw = ( is_string( $items_raw ) ? $items_raw : '[]' );
        $items = json_decode( $items_raw, true );
        if ( !is_array( $items ) ) {
            wp_send_json_error( 'Invalid items', 400 );
        }
        $deleted = 0;
        $skipped = 0;
        $scanner_map = [];
        foreach ( $this->scanners as $scanner ) {
            $scanner_map[$scanner->get_type()] = $scanner;
        }
        foreach ( $items as $item ) {
            if ( !is_array( $item ) ) {
                continue;
            }
            $type = sanitize_key( (string) ($item['type'] ?? '') );
            $name = sanitize_text_field( (string) ($item['name'] ?? '') );
            if ( !$type || !$name || !isset( $scanner_map[$type] ) ) {
                continue;
            }
            $allow = 'option' === $type;
            if ( !$allow ) {
                ++$skipped;
                continue;
            }
            if ( $scanner_map[$type]->delete( $name ) ) {
                $this->log->log(
                    $type,
                    $name,
                    'deleted',
                    sanitize_text_field( (string) ($item['plugin'] ?? '') )
                );
                ++$deleted;
            } else {
                ++$skipped;
            }
        }
        wp_send_json_success( [
            'deleted' => $deleted,
            'skipped' => $skipped,
        ] );
    }

    public function ajax_export_items() : void {
    }

}
