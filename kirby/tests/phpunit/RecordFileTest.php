<?php

declare(strict_types=1);

namespace Silvertrail\Kirby\Tests;

use Kirby\Http\Response;
use Silvertrail\Core\Records;
use Silvertrail\Core\RecordFile;

final class RecordFileTest extends TestCase {

	private const ID = '0123456789abcdef0123456789abcdef';

	public function test_a_choice_posted_to_the_route_is_stored_and_exported(): void {
		$app = $this->app(
			array(
				'options' => array( 'mawiswiss.silvertrail' => array( 'records' => true ) ),
				'request' => array(
					'method' => 'POST',
					'body'   => (string) json_encode( $this->body() ),
				),
			)
		);

		$response = $app->call( 'silvertrail/record', 'POST' );

		$this->assertInstanceOf( Response::class, $response );
		$this->assertSame( 204, $response->code() );
		$records = new RecordFile( $this->host()->folder() );
		$this->assertSame( $this->root . '/logs/silvertrail/records.jsonl', $records->file() );
		$this->assertSame( array( 'youtube' ), $records->all()[0]['choices'], 'Unknown and essential services are dropped.' );

		$csv = fopen( 'php://memory', 'w+' );
		$this->assertSame( 1, Records::export( $records, $csv ) );
		rewind( $csv );
		$lines = explode( "\n", trim( (string) stream_get_contents( $csv ) ) );
		$this->assertSame( 'consent_id,revision,choices,source,created_at', $lines[0] );
		$this->assertStringStartsWith( self::ID . ',1,"[""youtube""]",banner,', $lines[1] );
	}

	public function test_bad_or_large_bodies_are_refused(): void {
		$this->app( array( 'options' => array( 'mawiswiss.silvertrail' => array( 'records' => true ) ) ) );
		$records = new RecordFile( $this->host()->folder() );

		$this->assertSame( 400, Records::receive( (string) json_encode( array( 'i' => 'short' ) + $this->body() ), $records ) );
		$this->assertSame( 400, Records::receive( (string) json_encode( array( 'n' => 9 ) + $this->body() ), $records ), 'A revision from the future does not hold.' );
		$this->assertSame( 413, Records::receive( str_repeat( 'x', 5000 ), $records ) );
		$this->assertSame( array(), $records->all() );
	}

	public function test_without_records_the_route_only_exists_for_a_listener(): void {
		$this->app();
		$this->assertFalse( Records::listening() );

		$heard = array();
		$this->app(
			array(
				'hooks' => array(
					'silvertrail.recorded' => function ( array $record ) use ( &$heard ): void {
						$heard[] = $record;
					},
				),
			)
		);
		$records = new RecordFile( $this->host()->folder() );

		$this->assertTrue( Records::listening() );
		$this->assertSame( 204, Records::receive( (string) json_encode( array( 'i' => '' ) + $this->body() ), $records ) );
		$this->assertSame( 'banner', $heard[0]['source'] );
		$this->assertFileDoesNotExist( $records->file(), 'Nothing is stored while records are off.' );
	}

	public function test_old_records_are_pruned_and_the_folder_can_move(): void {
		$this->app(
			array(
				'options' => array(
					'mawiswiss.silvertrail' => array(
						'records'        => true,
						'retention_days' => 30,
						'data_root'      => $this->root . '/private',
					),
				),
			)
		);
		$records = new RecordFile( $this->host()->folder() );
		$this->assertSame( 204, Records::receive( (string) json_encode( $this->body() ), $records ) );
		$this->assertSame( $this->root . '/private/records.jsonl', $records->file() );

		$old = array(
			'consent_id' => self::ID,
			'revision'   => 1,
			'choices'    => array(),
			'source'     => 'banner',
			'created_at' => gmdate( 'Y-m-d H:i:s', time() - 40 * 86400 ),
		);
		file_put_contents( $records->file(), json_encode( $old ) . "\n", FILE_APPEND );

		$this->assertSame( 1, Records::prune( $records ) );
		$this->assertCount( 1, $records->all() );
		$this->assertSame( 0, Records::prune( $records ) );
	}

	/**
	 * @return array{i: string, n: int, c: list<string>, source: string}
	 */
	private function body(): array {
		return array(
			'i'      => self::ID,
			'n'      => 1,
			'c'      => array( 'youtube', 'silvertrail', 'made-up' ),
			'source' => 'banner',
		);
	}
}
