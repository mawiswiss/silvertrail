<?php

declare(strict_types=1);

namespace Silvertrail\Kirby;

use Silvertrail\Core\Records;
use Silvertrail\Core\RecordStore;

/**
 * Consent records as JSON lines, one file a site, in the data folder.
 *
 * @phpstan-import-type Record from Records
 */
final class RecordFile implements RecordStore {

	public function __construct( private readonly KirbyHost $host ) {
	}

	public function file(): string {
		return $this->host->folder() . '/records.jsonl';
	}

	/**
	 * Kirby has no scheduler, so the first record of a day drops the old ones.
	 */
	public function add( array $record ): void {
		if ( ! is_dir( $this->host->folder() ) ) {
			mkdir( $this->host->folder(), 0775, true );
		}
		file_put_contents( $this->file(), json_encode( $record ) . "\n", FILE_APPEND | LOCK_EX );
		$marker = $this->host->folder() . '/pruned';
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
			$record = json_decode( (string) $line, true );
			if ( is_array( $record ) && isset( $record['consent_id'], $record['created_at'] ) ) {
				$records[] = $record;
			}
		}
		return $records;
	}
}
