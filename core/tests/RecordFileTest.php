<?php

declare(strict_types=1);

namespace Silvertrail\Core\Tests;

use Silvertrail\Core\RecordFile;

final class RecordFileTest extends TestCase {

	public function test_only_whole_records_are_read(): void {
		$folder = sys_get_temp_dir() . '/silvertrail-records-' . bin2hex( random_bytes( 4 ) );
		mkdir( $folder );
		$whole = array(
			'consent_id' => '0123456789abcdef0123456789abcdef',
			'revision'   => 2,
			'choices'    => array( 'youtube', 7 ),
			'source'     => 'banner',
			'created_at' => '2026-11-24 10:00:00',
		);
		file_put_contents(
			$folder . '/records.jsonl',
			implode(
				"\n",
				array(
					json_encode( $whole ),
					'not json',
					json_encode( array( 'revision' => '2' ) + $whole ),
					json_encode( array_diff_key( $whole, array( 'source' => true ) ) ),
				)
			) . "\n"
		);

		$records = ( new RecordFile( $folder ) )->all();
		unlink( $folder . '/records.jsonl' );
		rmdir( $folder );

		$this->assertSame( array( array_replace( $whole, array( 'choices' => array( 'youtube' ) ) ) ), $records );
	}
}
