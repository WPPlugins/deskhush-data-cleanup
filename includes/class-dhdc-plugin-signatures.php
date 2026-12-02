<?php
defined( 'ABSPATH' ) || exit;

/**
 * Known plugin leftover signatures (v1 pack).
 *
 * Confidence is high only for prefixes we trust. Unknown leftovers stay
 * review-only and are never deleted by the API.
 */
class DHDC_Plugin_Signatures {

	public const PACK_VERSION = 2;

	/**
	 * Canonical main plugin file per signature slug (for accurate active checks).
	 *
	 * @var array<string, string>
	 */
	private array $plugin_files = [
		'woocommerce'            => 'woocommerce/woocommerce.php',
		'yoast-seo'              => 'wordpress-seo/wp-seo.php',
		'rank-math'              => 'seo-by-rank-math/rank-math.php',
		'elementor'              => 'elementor/elementor.php',
		'elementor-pro'          => 'elementor-pro/elementor-pro.php',
		'wordfence'              => 'wordfence/wordfence.php',
		'contact-form-7'         => 'contact-form-7/wp-contact-form-7.php',
		'gravity-forms'          => 'gravityforms/gravityforms.php',
		'wpforms'                => 'wpforms-lite/wpforms.php',
		'all-in-one-seo'         => 'all-in-one-seo-pack/all_in_one_seo_pack.php',
		'jetpack'                => 'jetpack/jetpack.php',
		'akismet'                => 'akismet/akismet.php',
		'updraftplus'            => 'updraftplus/updraftplus.php',
		'redirection'            => 'redirection/redirection.php',
		'litespeed-cache'        => 'litespeed-cache/litespeed-cache.php',
		'w3-total-cache'         => 'w3-total-cache/w3-total-cache.php',
		'wp-super-cache'         => 'wp-super-cache/wp-cache.php',
		'tablepress'             => 'tablepress/tablepress.php',
		'advanced-custom-fields' => 'advanced-custom-fields/acf.php',
		'duplicate-post'         => 'duplicate-post/duplicate-post.php',
		'really-simple-ssl'      => 'really-simple-ssl/rlrsssl-really-simple-ssl.php',
		'wp-optimize'            => 'wp-optimize/wp-optimize.php',
		'broken-link-checker'    => 'broken-link-checker/broken-link-checker.php',
		'mailchimp-for-wp'       => 'mailchimp-for-wp/mailchimp-for-wp.php',
		'fluentform'             => 'fluentform/fluentform.php',
		'ninja-forms'            => 'ninja-forms/ninja-forms.php',
		'monsterinsights'        => 'google-analytics-for-wordpress/googleanalytics.php',
		'optinmonster'           => 'optinmonster/optin-monster-wp-api.php',
		'easy-digital-downloads' => 'easy-digital-downloads/easy-digital-downloads.php',
		'bbpress'                => 'bbpress/bbpress.php',
		'buddypress'             => 'buddypress/bp-loader.php',
		'smush'                  => 'wp-smushit/wp-smush.php',
		'autoptimize'            => 'autoptimize/autoptimize.php',
	];

	/**
	 * @var array<string, array{tables: string[], options: string[]}>
	 */
	private array $signatures = [
		'woocommerce'            => [ 'tables' => [ 'wc_', 'woocommerce_' ], 'options' => [ 'woocommerce_', 'wc_' ] ],
		'yoast-seo'              => [ 'tables' => [ 'yoast_' ], 'options' => [ 'wpseo', 'yoast_' ] ],
		'rank-math'              => [ 'tables' => [ 'rank_math_' ], 'options' => [ 'rank_math_', 'rank-math-' ] ],
		'elementor'              => [ 'tables' => [ 'e_events' ], 'options' => [ 'elementor_', '_elementor_' ] ],
		'elementor-pro'          => [ 'tables' => [], 'options' => [ 'elementor_pro_', '_elementor_pro_' ] ],
		'wordfence'              => [ 'tables' => [ 'wfblockediplog', 'wfblocks', 'wfconfig', 'wfcrawlers', 'wffilechanges', 'wffilemods', 'wfhits', 'wfhoover', 'wfissues', 'wfknownfilelist', 'wflivetraffichuman', 'wflocs', 'wflogins', 'wfls_', 'wfnotifications', 'wfpendingissues', 'wfreversecache', 'wfsnipcache', 'wfstatus', 'wftrafficrates' ], 'options' => [ 'wordfence', 'wf_' ] ],
		'contact-form-7'         => [ 'tables' => [], 'options' => [ 'wpcf7', '_wpcf7_' ] ],
		'gravity-forms'          => [ 'tables' => [ 'gf_', 'rg_' ], 'options' => [ 'gform_', 'gravityforms', 'rg_' ] ],
		'wpforms'                => [ 'tables' => [ 'wpforms_' ], 'options' => [ 'wpforms_', 'wpforms-' ] ],
		'all-in-one-seo'         => [ 'tables' => [ 'aioseo_' ], 'options' => [ 'aioseo_' ] ],
		'jetpack'                => [ 'tables' => [], 'options' => [ 'jetpack_' ] ],
		'akismet'                => [ 'tables' => [], 'options' => [ 'akismet_', 'wordpress_api_key' ] ],
		'updraftplus'            => [ 'tables' => [], 'options' => [ 'updraft_', 'updraftplus_' ] ],
		'redirection'            => [ 'tables' => [ 'redirection_' ], 'options' => [ 'redirection_' ] ],
		'litespeed-cache'        => [ 'tables' => [], 'options' => [ 'litespeed' ] ],
		'w3-total-cache'         => [ 'tables' => [], 'options' => [ 'w3tc_' ] ],
		'wp-super-cache'         => [ 'tables' => [], 'options' => [ 'ossdl', 'super_cache_', 'wpsupercache_' ] ],
		'tablepress'             => [ 'tables' => [ 'tablepress_' ], 'options' => [ 'tablepress_' ] ],
		'advanced-custom-fields' => [ 'tables' => [], 'options' => [ 'acf_', 'options_acf_' ] ],
		'duplicate-post'         => [ 'tables' => [], 'options' => [ 'duplicate_post_' ] ],
		'really-simple-ssl'      => [ 'tables' => [], 'options' => [ 'rlrsssl_', 'rsssl_' ] ],
		'wp-optimize'            => [ 'tables' => [], 'options' => [ 'wpo_', 'wp-optimize-' ] ],
		'broken-link-checker'    => [ 'tables' => [ 'blc_' ], 'options' => [ 'wsblc_', 'blc_' ] ],
		'mailchimp-for-wp'       => [ 'tables' => [], 'options' => [ 'mc4wp_' ] ],
		'fluentform'             => [ 'tables' => [ 'fluentform_' ], 'options' => [ '_fluentform_', 'fluentform_' ] ],
		'ninja-forms'            => [ 'tables' => [ 'nf_' ], 'options' => [ 'ninja_forms_', 'nf_' ] ],
		'monsterinsights'        => [ 'tables' => [], 'options' => [ 'monsterinsights_', 'gadwp_' ] ],
		'optinmonster'           => [ 'tables' => [], 'options' => [ 'optin_monster_', 'omapi_' ] ],
		'easy-digital-downloads' => [ 'tables' => [ 'edd_' ], 'options' => [ 'edd_' ] ],
		'bbpress'                => [ 'tables' => [], 'options' => [ '_bbp_', 'bbpress_' ] ],
		'buddypress'             => [ 'tables' => [ 'bp_' ], 'options' => [ 'bp-', 'bp_' ] ],
		'smush'                  => [ 'tables' => [], 'options' => [ 'wp-smush-', 'wp_smush' ] ],
		'autoptimize'            => [ 'tables' => [], 'options' => [ 'autoptimize_' ] ],
	];

	public function get_pack_version(): int {
		return self::PACK_VERSION;
	}

	public function get_signature_count(): int {
		return count( $this->signatures );
	}

	public function identify_table( string $unprefixed ): array {
		foreach ( $this->signatures as $plugin => $sig ) {
			foreach ( $sig['tables'] as $pattern ) {
				if ( str_starts_with( $unprefixed, $pattern ) || $unprefixed === rtrim( $pattern, '_' ) ) {
					return [ 'plugin' => $plugin, 'confidence' => 'high' ];
				}
			}
		}
		return [];
	}

	public function identify_option( string $option_name ): array {
		foreach ( $this->signatures as $plugin => $sig ) {
			foreach ( $sig['options'] as $pattern ) {
				if ( str_starts_with( $option_name, $pattern ) ) {
					return [ 'plugin' => $plugin, 'confidence' => 'high' ];
				}
			}
		}
		return [];
	}

	/**
	 * Meta keys use the same prefix heuristics as options.
	 */
	public function identify_meta( string $meta_key ): array {
		foreach ( $this->signatures as $plugin => $sig ) {
			foreach ( $sig['options'] as $pattern ) {
				$patterns = [ $pattern, '_' . ltrim( $pattern, '_' ) ];
				foreach ( $patterns as $p ) {
					if ( '' !== $p && str_starts_with( $meta_key, $p ) ) {
						return [ 'plugin' => $plugin, 'confidence' => 'high' ];
					}
				}
			}
		}
		return [];
	}

	public function identify_cron_hook( string $hook ): array {
		foreach ( $this->signatures as $plugin => $sig ) {
			foreach ( array_merge( $sig['tables'], $sig['options'] ) as $pattern ) {
				$clean = rtrim( $pattern, '_' );
				if ( '' !== $clean && str_contains( $hook, $clean ) ) {
					return [ 'plugin' => $plugin, 'confidence' => 'medium' ];
				}
			}
		}
		return [];
	}

	public function is_plugin_active( string $plugin_slug ): bool {
		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$file = $this->plugin_files[ $plugin_slug ] ?? '';
		if ( $file && is_plugin_active( $file ) ) {
			return true;
		}

		// Fallback: folder slug appears in an active plugin path.
		$active = (array) get_option( 'active_plugins', [] );
		foreach ( $active as $path ) {
			$path = strtolower( (string) $path );
			if ( str_contains( $path, $plugin_slug . '/' ) || str_starts_with( $path, $plugin_slug . '.' ) ) {
				return true;
			}
		}

		return false;
	}
}
