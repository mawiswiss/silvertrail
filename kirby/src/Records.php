<?php

declare(strict_types=1);

namespace Silvertrail\Kirby;

use Kirby\Cms\App;
use Silvertrail\Core\Records as CoreRecords;
use Silvertrail\Core\Settings;

/**
 * Consent records as JSON lines, one file a site, pruned once a day as records come in.
 *
 * @phpstan-import-type Record from CoreRecords
 */
final class Records {

	public function __construct( private readonly App $kirby, private readonly KirbyHost $host ) {
	}

	public static function enabled(): bool {
		return (bool) Settings::get( 'records' );
	}

	/**
	 * The endpoint exists only when something will use what it receives.
	 */
	public function listening(): bool {
		return self::enabled() || array() !== ( $this->kirby->extensions( 'hooks' )['silvertrail.recorded'] ?? array() );
	}

	/**
	 * Kirby's .htaccess keeps the site folder private. On nginx, deny it as Kirby's docs show, or move the records.
	 */
	public function folder(): string {
		$folder = $this->host->setting( 'records_root' );
		return is_string( $folder ) && '' !== $folder ? rtrim( $folder, '/' ) : $this->kirby->root( 'logs' ) . '/silvertrail';
	}

	public function file(): string {
		return $this->folder() . '/records.jsonl';
	}

	/**
	 * Checks a posted body, stores it when records are on and tells listeners.
	 *
	 * @return int The HTTP status for the browser.
	 */
	public function receive( string $body ): int {
		if ( ! Settings::get( 'enabled' ) ) {
			return 204;
		}
		if ( strlen( $body ) > CoreRecords::MAX_BODY ) {
			return 413;
		}
		$record = CoreRecords::parse( json_decode( $body, true ) );
		if ( null === $record ) {
			return 400;
		}
		if ( self::enabled() ) {
			$this->store( $record );
		}
		$this->kirby->trigger( 'silvertrail.recorded', array( 'record' => $record ) );
		return 204;
	}

	/**
	 * @param Record $record
	 */
	public function store( array $record ): void {
		if ( ! is_dir( $this->folder() ) ) {
			mkdir( $this->folder(), 0775, true );
		}
		file_put_contents( $this->file(), json_encode( $record ) . "\n", FILE_APPEND | LOCK_EX );
		$this->prune( false );
	}

	/**
	 * Drops records past the retention time. Without force, at most once a day.
	 */
	public function prune( bool $force = true ): int {
		$marker = $this->folder() . '/pruned';
		if ( ! is_file( $this->file() ) || ( ! $force && is_file( $marker ) && filemtime( $marker ) > time() - 86400 ) ) {
			return 0;
		}
		touch( $marker );
		$cutoff  = gmdate( 'Y-m-d H:i:s', time() - max( 30, (int) Settings::get( 'retention_days' ) ) * 86400 );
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

	/**
	 * @param resource $handle
	 */
	public function export( $handle ): int {
		fputcsv( $handle, CoreRecords::COLUMNS, ',', '"', '' );
		$count = 0;
		foreach ( $this->all() as $record ) {
			fputcsv( $handle, CoreRecords::row( $record ), ',', '"', '' );
			++$count;
		}
		return $count;
	}
}
