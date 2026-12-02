<?php
/**
 * Freemius product registry — fill `id` + `public_key` when products exist in the dashboard.
 *
 * Multiple plugin ZIPs may load this file; each copy merges into the shared filter.
 *
 * @package PluginSuite
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- shared by every suite plugin, not owned by one product prefix.

if ( ! function_exists( 'plugin_suite_freemius_products' ) ) {
	/**
	 * @return array<string, array<string, mixed>>
	 */
	function plugin_suite_freemius_products(): array {
		return apply_filters( 'plugin_suite_freemius_products', [] );
	}
}

// Anonymous: safe when several plugin copies of this file are loaded.
add_filter(
	'plugin_suite_freemius_products',
	static function ( array $products ): array {
		$env = static function ( string $slug, string $field ): string {
			$key = 'FS_' . strtoupper( str_replace( '-', '_', $slug ) ) . '_' . strtoupper( $field );
			$val = getenv( $key );
			return is_string( $val ) ? $val : '';
		};

		$mine = [
			'dhnc' => [
				'slug'       => 'deskhush-notice-cleaner',
				'title'      => 'Deskhush Notice Cleaner',
				'menu'       => 'deskhush-notice-cleaner',
				'id'         => 38033,
				'public_key' => 'pk_9f577adfde2bc1a30e6db01e26a00',
			],
			's404' => [
				'slug'       => 'deskhush-404-companion',
				'title'      => 'Deskhush 404 Companion',
				'menu'       => 'deskhush-404-companion',
				'id'         => 40756,
				'public_key' => 'pk_444c44555daea2d6127519eae3ab9',
			],
			'dhfi'  => [
				'slug'       => 'deskhush-form-insights',
				'title'      => 'Deskhush Form Insights',
				'menu'       => 'deskhush-form-insights',
				'id'         => 40757,
				'public_key' => 'pk_1b00e1ccf6034fb3bd9b3ff2f1f06',
			],
			'dhce' => [
				'slug'       => 'deskhush-client-editor',
				'title'      => 'Deskhush Client Editor',
				'menu'       => 'deskhush-client-editor',
				'id'         => 40758,
				'public_key' => 'pk_2467b338dd2e871d84ef835f5a803',
			],
			'dhse'  => [
				'slug'       => 'deskhush-search',
				'title'      => 'Deskhush Search',
				'menu'       => 'deskhush-search',
				'id'         => 40759,
				'public_key' => 'pk_57e2baebbb8efc2caaef97d1ff1a5',
			],
			'dhma'  => [
				'slug'       => 'deskhush-media-alt',
				'title'      => 'Deskhush Media Alt',
				'menu'       => 'deskhush-media-alt',
				'parent'     => 'upload.php',
				'id'         => 40760,
				'public_key' => 'pk_afd77bf6b0377b8d675f19a092ece',
			],
			'dhdc'  => [
				'slug'       => 'deskhush-data-cleanup',
				'title'      => 'Deskhush Data Cleanup',
				'menu'       => 'deskhush-data-cleanup',
				'id'         => 40752,
				'public_key' => 'pk_a147e6adf73b7270ba872d23e7e44',
			],
			'dhcd'  => [
				'slug'       => 'deskhush-client-dashboard',
				'title'      => 'Deskhush Client Dashboard',
				'menu'       => 'deskhush-client-dashboard',
				'id'         => 40782,
				'public_key' => 'pk_d6a7da5a85de3c422faf02ae55f54',
			],
			'dhil'  => [
				'slug'       => 'deskhush-internal-links',
				'title'      => 'Deskhush Internal Links',
				'menu'       => 'deskhush-internal-links',
				'id'         => 40786,
				'public_key' => 'pk_cc1fdc670fef7551d6f86a782e6c1',
			],
			'dhcw'  => [
				'slug'       => 'deskhush-content-warnings',
				'title'      => 'Deskhush Content Warnings',
				'menu'       => 'deskhush-content-warnings',
				'id'         => 40788,
				'public_key' => 'pk_a89bf3dddedec6686b6011f176db4',
			],
			'dhle'  => [
				'slug'       => 'deskhush-lead-enrichment',
				'title'      => 'Deskhush Lead Enrichment',
				'menu'       => 'deskhush-lead-enrichment',
				'id'         => 40789,
				'public_key' => 'pk_fc69dc4e409065417994183ee2fdd',
			],
		];

		foreach ( $mine as $key => &$product ) {
			$product['id']           = (int) ( $env( $key, 'id' ) ?: ( $product['id'] ?? 0 ) );
			$product['public_key']   = $env( $key, 'public_key' ) ?: ( $product['public_key'] ?? '' );
			$product['premium_slug'] = $product['slug'] . '-premium';
		}
		unset( $product );

		return array_replace( $products, $mine );
	}
);
