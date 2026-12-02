<?php
defined( 'ABSPATH' ) || exit;

/**
 * Free: persist a slim scan fingerprint for compare-on-next-scan.
 */
class DHDC_Scan_Snapshot {

	public const OPTION = 'dhdc_scan_snapshot';

	/**
	 * @param array<int,array<string,mixed>> $rows Scan rows.
	 * @return array{taken_at:string,keys:array<string,array{type:string,name:string,size:int,autoload:string}>}
	 */
	public static function from_rows( array $rows ): array {
		$keys = [];
		foreach ( $rows as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$type = sanitize_key( (string) ( $row['type'] ?? '' ) );
			$name = sanitize_text_field( (string) ( $row['name'] ?? '' ) );
			if ( '' === $type || '' === $name ) {
				continue;
			}
			$id = self::row_id( $type, $name );
			$keys[ $id ] = [
				'type'     => $type,
				'name'     => $name,
				'size'     => (int) ( $row['size'] ?? 0 ),
				'autoload' => sanitize_text_field( (string) ( $row['autoload'] ?? '' ) ),
			];
		}
		return [
			'taken_at' => gmdate( 'c' ),
			'keys'     => $keys,
		];
	}

	public static function row_id( string $type, string $name ): string {
		return $type . '|' . $name;
	}

	/**
	 * Annotate current rows and append gone rows from the previous snapshot.
	 *
	 * @param array<int,array<string,mixed>> $rows Current scan.
	 * @return array{rows:array<int,array<string,mixed>>,summary:array{new:int,same:int,gone:int,has_baseline:bool}}
	 */
	public static function compare_and_save( array $rows ): array {
		$prev = get_option( self::OPTION, [] );
		$prev_keys = is_array( $prev ) && isset( $prev['keys'] ) && is_array( $prev['keys'] ) ? $prev['keys'] : [];
		$has_baseline = ! empty( $prev_keys );

		$seen = [];
		$new  = 0;
		$same = 0;
		foreach ( $rows as &$row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$type = sanitize_key( (string) ( $row['type'] ?? '' ) );
			$name = sanitize_text_field( (string) ( $row['name'] ?? '' ) );
			$id   = self::row_id( $type, $name );
			$seen[ $id ] = true;
			if ( ! $has_baseline ) {
				$row['compare'] = 'baseline';
				continue;
			}
			if ( isset( $prev_keys[ $id ] ) ) {
				$row['compare'] = 'same';
				++$same;
			} else {
				$row['compare'] = 'new';
				++$new;
			}
		}
		unset( $row );

		$gone = 0;
		if ( $has_baseline ) {
			foreach ( $prev_keys as $id => $meta ) {
				if ( isset( $seen[ $id ] ) || ! is_array( $meta ) ) {
					continue;
				}
				$rows[] = [
					'type'       => (string) ( $meta['type'] ?? 'option' ),
					'name'       => (string) ( $meta['name'] ?? '' ),
					'plugin'     => '',
					'selectable' => false,
					'size'       => (int) ( $meta['size'] ?? 0 ),
					'autoload'   => (string) ( $meta['autoload'] ?? '' ),
					'details'    => __( 'Present in last scan baseline; not found this scan.', 'deskhush-data-cleanup' ),
					'compare'    => 'gone',
				];
				++$gone;
			}
		}

		update_option( self::OPTION, self::from_rows( array_values( array_filter( $rows, static function ( $r ) {
			return is_array( $r ) && ( $r['compare'] ?? '' ) !== 'gone';
		} ) ) ), false );

		return [
			'rows'    => $rows,
			'summary' => [
				'new'          => $new,
				'same'         => $same,
				'gone'         => $gone,
				'has_baseline' => $has_baseline,
			],
		];
	}
}
