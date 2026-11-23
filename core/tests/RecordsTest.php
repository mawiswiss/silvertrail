<?php

declare(strict_types=1);

namespace Silvertrail\Core\Tests;

use Silvertrail\Core\Records;
use Silvertrail\Core\RecordStore;
use Silvertrail\Core\Settings;

/**
 * @phpstan-import-type Record from Records
 */
final class RecordsTest extends TestCase {

	private const ID = '0123456789abcdef0123456789abcdef';

	public function test_a_decision_is_stored_only_with_records_on_and_listeners_always_hear_it(): void {
		$store = $this->store();
		$heard = array();
		$this->host->actions['silvertrail_recorded'][] = static function ( array $record ) use ( &$heard ): void {
			$heard[] = $record['source'];
		};

		$this->assertTrue( Records::listening(), 'A listener opens the endpoint.' );
		$this->assertSame( 204, Records::receive( $this->body( array( 'i' => '' ) ), $store ) );
		$this->assertSame( array(), $store->rows );

		$this->host->options[ Settings::OPTION ] = array( 'records' => true );
		Settings::reset();
		$this->assertSame( 204, Records::receive( $this->body(), $store ) );
		$this->assertSame( array( 'youtube' ), $store->rows[0]['choices'] );
		$this->assertSame( array( 'banner', 'banner' ), $heard );
	}

	public function test_bad_bodies_are_refused_and_nothing_is_taken_while_silvertrail_is_off(): void {
		$store                                   = $this->store();
		$this->host->options[ Settings::OPTION ] = array( 'records' => true );

		$this->assertSame( 413, Records::receive( str_repeat( 'x', 5000 ), $store ) );
		$this->assertSame( 400, Records::receive( $this->body( array( 'n' => 99 ) ), $store ) );
		$this->assertSame( 400, Records::receive( 'not json', $store ) );

		$this->host->options[ Settings::OPTION ] = array(
			'records' => true,
			'enabled' => false,
		);
		Settings::reset();
		$this->assertSame( 204, Records::receive( $this->body(), $store ) );
		$this->assertSame( array(), $store->rows );
	}

	public function test_old_records_go_after_the_retention_time_and_the_rest_export_as_csv(): void {
		$store                                   = $this->store();
		$this->host->options[ Settings::OPTION ] = array( 'retention_days' => 5 );
		$store->rows                             = array(
			$this->record( time() - 40 * 86400 ),
			$this->record( time() - 10 * 86400 ),
		);

		$this->assertSame( 1, Records::prune( $store ), 'Records are kept 30 days at least.' );

		$csv = fopen( 'php://memory', 'w+' );
		$this->assertIsResource( $csv );
		$this->assertSame( 1, Records::export( $store, $csv ) );
		rewind( $csv );
		$this->assertSame( "consent_id,revision,choices,source,created_at\n" . self::ID . ',1,"[""youtube""]",banner,"' . gmdate( 'Y-m-d H:i:s', time() - 10 * 86400 ) . "\"\n", stream_get_contents( $csv ) );
	}

	/**
	 * @param array<string, mixed> $change
	 */
	private function body( array $change = array() ): string {
		return (string) json_encode(
			$change + array(
				'i'      => self::ID,
				'n'      => 1,
				'c'      => array( 'youtube', 'silvertrail' ),
				'source' => 'banner',
			)
		);
	}

	/**
	 * @return Record
	 */
	private function record( int $time ): array {
		return array(
			'consent_id' => self::ID,
			'revision'   => 1,
			'choices'    => array( 'youtube' ),
			'source'     => 'banner',
			'created_at' => gmdate( 'Y-m-d H:i:s', $time ),
		);
	}

	private function store(): RecordStore {
		return new class() implements RecordStore {

			/** @var list<array{consent_id: string, revision: int, choices: list<string>, source: string, created_at: string}> */
			public array $rows = array();

			public function add( array $record ): void {
				$this->rows[] = $record;
			}

			public function prune( string $cutoff ): int {
				$before     = count( $this->rows );
				$this->rows = array_values( array_filter( $this->rows, static fn( array $row ): bool => $row['created_at'] >= $cutoff ) );
				return $before - count( $this->rows );
			}

			public function each( callable $callback ): int {
				array_map( $callback, $this->rows );
				return count( $this->rows );
			}
		};
	}
}
