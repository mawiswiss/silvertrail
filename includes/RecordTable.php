<?php
/**
 * @package Silvertrail
 */

declare(strict_types=1);

namespace Silvertrail;

use Silvertrail\Core\RecordStore;

defined( 'ABSPATH' ) || exit;

/**
 * Consent records in their own database table.
 */
final class RecordTable implements RecordStore {

	public function add( array $record ): void {
		Records::heal();
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- a custom table.
		$wpdb->insert( Records::table(), array( 'choices' => (string) wp_json_encode( $record['choices'] ) ) + $record );
	}

	public function prune( string $cutoff ): int {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- a custom table.
		return (int) $wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE created_at < %s', Records::table(), $cutoff ) );
	}

	public function each( callable $callback ): int {
		global $wpdb;
		$count = 0;
		$last  = 0;
		do {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- a custom table, read in pages.
			$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT id, consent_id, revision, choices, source, created_at FROM %i WHERE id > %d ORDER BY id LIMIT 1000', Records::table(), $last ), ARRAY_A );
			$rows = is_array( $rows ) ? $rows : array();
			foreach ( $rows as $row ) {
				$last    = (int) $row['id'];
				$choices = json_decode( (string) $row['choices'], true );
				$callback(
					array(
						'consent_id' => (string) $row['consent_id'],
						'revision'   => (int) $row['revision'],
						'choices'    => is_array( $choices ) ? array_values( array_filter( $choices, 'is_string' ) ) : array(),
						'source'     => (string) $row['source'],
						'created_at' => (string) $row['created_at'],
					)
				);
				++$count;
			}
			$fetched = count( $rows );
		} while ( 1000 === $fetched );
		return $count;
	}
}
