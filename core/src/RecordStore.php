<?php
/**
 * @package Silvertrail
 */

declare(strict_types=1);

namespace Silvertrail\Core;

/**
 * Where a host keeps the consent records: a database table, a file, anything that keeps rows in order.
 *
 * @phpstan-import-type Record from Records
 */
interface RecordStore {

	/**
	 * @param Record $record
	 */
	public function add( array $record ): void;

	/**
	 * Drops the records created before the cutoff, given as Y-m-d H:i:s in UTC, and says how many went.
	 */
	public function prune( string $cutoff ): int;

	/**
	 * Hands each record to the callback, oldest first, and says how many there were.
	 *
	 * @param callable(Record): void $callback
	 */
	public function each( callable $callback ): int;
}
