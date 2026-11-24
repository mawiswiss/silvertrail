<?php
/**
 * @package Silvertrail
 */

declare(strict_types=1);

namespace Silvertrail\Core;

/**
 * Consent records as JSON lines, one file a site, in the host's folder.
 *
 * @phpstan-import-type Record from Records
 */
final class RecordFile implements RecordStore {

	public function __construct( private readonly string $folder ) {
	}

	public function file(): string {
		return $this->folder . '/records.jsonl';
	}

	/**
	 * Without a scheduler, the first record of a day drops the old ones.
	 */
	public function add( array $record ): void {
		if ( ! is_dir( $this->folder ) ) {
			mkdir( $this->folder, 0775, true );
		}
		file_put_contents( $this->file(), json_encode( $record ) . "\n", FILE_APPEND | LOCK_EX );
		$marker = $this->folder . '/pruned';
		if ( ! is_file( $marker ) || filemtime( $marker ) < time() - 86400 ) {
			touch( $marker );
			Records::prune( $this );
		}
	}

	public function prune( string $cutoff ): int {
		$kept    = array();
		$dropped = 0;
		foreach ( $this->all() as $record ) {
			if ( $record['created_at'] < $cutoff ) {
				++$dropped;
			} else {
				$kept[] = json_encode( $record ) . "\n";
			}
		}
		if ( $dropped > 0 ) {
			file_put_contents( $this->file(), implode( '', $kept ), LOCK_EX );
		}
		return $dropped;
	}

	public function each( callable $callback ): int {
		$records = $this->all();
		array_map( $callback, $records );
		return count( $records );
	}

	/**
	 * @return list<Record>
	 */
	public function all(): array {
		$records = array();
		foreach ( is_file( $this->file() ) ? (array) file( $this->file(), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES ) : array() as $line ) {
			$record = self::record( json_decode( (string) $line, true ) );
			if ( null !== $record ) {
				$records[] = $record;
			}
		}
		return $records;
	}

	/**
	 * A line that is not a whole record is skipped.
	 *
	 * @return Record|null
	 */
	private static function record( mixed $line ): ?array {
		if ( ! is_array( $line ) || ! isset( $line['consent_id'], $line['revision'], $line['choices'], $line['source'], $line['created_at'] ) ) {
			return null;
		}
		[ 'consent_id' => $id, 'revision' => $revision, 'choices' => $choices, 'source' => $source, 'created_at' => $created ] = $line;
		if ( ! is_string( $id ) || ! is_int( $revision ) || ! is_array( $choices ) || ! is_string( $source ) || ! is_string( $created ) ) {
			return null;
		}
		return array(
			'consent_id' => $id,
			'revision'   => $revision,
			'choices'    => array_values( array_filter( $choices, 'is_string' ) ),
			'source'     => $source,
			'created_at' => $created,
		);
	}
}
