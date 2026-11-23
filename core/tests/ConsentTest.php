<?php

declare(strict_types=1);

namespace Silvertrail\Core\Tests;

use Silvertrail\Core\Config;
use Silvertrail\Core\Consent;
use Silvertrail\Core\Settings;

final class ConsentTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Config::reset();
		Settings::reset();
		Config::register_service( 'stats', array( 'group' => 'statistics' ) );
		Config::register_service( 'ads', array( 'group' => 'statistics' ) );
	}

	public function test_reads_the_choice_from_the_cookie(): void {
		$this->choose( array( 'stats' ) );

		$this->assertTrue( Consent::has( 'stats' ) );
		$this->assertFalse( Consent::has( 'ads' ) );
		$this->assertTrue( Consent::has( 'silvertrail' ), 'Essential services need no choice.' );
		$this->assertSame( 'mixed', Consent::state( 'statistics' )['status'] );
	}

	public function test_an_outdated_or_broken_cookie_counts_as_no_choice(): void {
		$this->choose( array( 'stats' ), Config::revision() - 1 );
		$this->assertFalse( Consent::has( 'stats' ) );

		$this->host->cookies[ Config::cookie() ] = '{"n":';
		$this->assertFalse( Consent::has( 'stats' ) );
	}

	public function test_global_privacy_control_needs_a_choice_made_under_it(): void {
		$this->host->headers['sec-gpc'] = '1';
		$this->choose( array( 'stats' ) );
		$this->assertTrue( Consent::gpc() );
		$this->assertFalse( Consent::has( 'stats' ) );

		$this->choose( array( 'stats' ), null, true );
		$this->assertTrue( Consent::has( 'stats' ) );
	}

	/**
	 * @param list<string> $ids
	 */
	private function choose( array $ids, ?int $revision = null, bool $gpc = false ): void {
		$data = array(
			'n' => $revision ?? Config::revision(),
			'c' => $ids,
			't' => time(),
		);
		if ( $gpc ) {
			$data['g'] = 1;
		}
		$this->host->cookies[ Config::cookie() ] = (string) json_encode( $data );
	}
}
