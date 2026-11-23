<?php

declare(strict_types=1);

namespace Silvertrail\Core\Tests;

use Silvertrail\Core\Config;
use Silvertrail\Core\Consent;
use Silvertrail\Core\Settings;

final class ConsentStateTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Config::reset();
		Settings::reset();
		Config::register_service( 'stats', array( 'group' => 'statistics' ) );
		Config::register_service( 'heat', array( 'group' => 'statistics' ) );
		Config::register_service( 'ads', array( 'group' => 'marketing' ) );
	}

	public function test_a_single_service_is_granted_or_denied(): void {
		$this->choose( array( 'stats' ) );

		$this->assertSame(
			array(
				'status'  => 'granted',
				'granted' => array( 'stats' ),
				'denied'  => array(),
			),
			Consent::state( 'stats' )
		);
		$this->assertSame(
			array(
				'status'  => 'denied',
				'granted' => array(),
				'denied'  => array( 'ads' ),
			),
			Consent::state( 'ads' )
		);
	}

	public function test_a_group_is_granted_when_all_its_services_are(): void {
		$this->choose( array( 'stats', 'heat' ) );

		$state = Consent::state( 'statistics' );

		$this->assertSame( 'granted', $state['status'] );
		$this->assertSame( array( 'stats', 'heat' ), $state['granted'] );
		$this->assertSame( array(), $state['denied'] );
		$this->assertTrue( Consent::has( 'statistics' ) );
	}

	public function test_a_group_is_denied_when_none_of_its_services_are(): void {
		$this->choose( array( 'ads' ) );

		$state = Consent::state( 'statistics' );

		$this->assertSame( 'denied', $state['status'] );
		$this->assertSame( array( 'stats', 'heat' ), $state['denied'] );
		$this->assertFalse( Consent::has( 'statistics' ) );
	}

	public function test_a_group_is_mixed_when_some_of_its_services_are_granted(): void {
		$this->choose( array( 'heat' ) );

		$state = Consent::state( 'statistics' );

		$this->assertSame( 'mixed', $state['status'] );
		$this->assertSame( array( 'heat' ), $state['granted'] );
		$this->assertSame( array( 'stats' ), $state['denied'] );
		$this->assertFalse( Consent::has( 'statistics' ) );
	}

	public function test_the_essential_group_is_granted_without_a_choice(): void {
		$this->assertSame( 'granted', Consent::state( 'essential' )['status'] );
		$this->assertTrue( Consent::has( 'silvertrail' ) );
	}

	public function test_an_unknown_id_is_denied(): void {
		$this->choose( array( 'stats' ) );

		$this->assertSame(
			array(
				'status'  => 'denied',
				'granted' => array(),
				'denied'  => array( 'nothing' ),
			),
			Consent::state( 'nothing' )
		);
	}

	public function test_a_choice_for_a_service_that_no_longer_exists_is_ignored(): void {
		$this->choose( array( 'stats', 'gone' ) );

		$this->assertSame( array( 'stats' ), Consent::consented_ids() );
	}

	public function test_without_a_cookie_nothing_is_granted(): void {
		$this->assertNull( Consent::cookie() );
		$this->assertSame( array(), Consent::consented_ids() );
		$this->assertFalse( Consent::has( 'stats' ) );
	}

	public function test_an_outdated_revision_denies_everything(): void {
		$this->choose( array( 'stats', 'heat', 'ads' ), Config::revision() - 1 );

		$this->assertSame( array(), Consent::consented_ids() );
		$this->assertSame( 'denied', Consent::state( 'statistics' )['status'] );
	}

	public function test_a_newer_revision_still_counts(): void {
		$this->choose( array( 'stats' ), Config::revision() + 5 );

		$this->assertTrue( Consent::has( 'stats' ) );
	}

	public function test_global_privacy_control_denies_a_choice_made_without_the_g_flag(): void {
		$this->host->headers['sec-gpc'] = '1';
		$this->choose( array( 'stats' ) );

		$this->assertTrue( Consent::gpc() );
		$this->assertSame( 'denied', Consent::state( 'stats' )['status'] );
		$this->assertTrue( Consent::has( 'silvertrail' ) );

		$this->choose( array( 'stats' ), null, true );
		$this->assertSame( 'granted', Consent::state( 'stats' )['status'] );
	}

	public function test_a_site_that_ignores_global_privacy_control_honours_the_choice(): void {
		$this->host->headers['sec-gpc']                  = '1';
		$this->host->options[ Settings::OPTION ]['gpc'] = false;
		$this->choose( array( 'stats' ) );

		$this->assertFalse( Consent::gpc() );
		$this->assertTrue( Consent::has( 'stats' ) );
	}

	public function test_a_header_other_than_one_is_no_signal(): void {
		$this->host->headers['sec-gpc'] = '0';

		$this->assertFalse( Consent::gpc() );
	}

	public function test_a_malformed_cookie_is_no_choice(): void {
		foreach ( array( '{"n":', '[]', '{"n":1}', '{"n":1,"c":"stats"}', 'null' ) as $raw ) {
			$this->host->cookies[ Config::cookie() ] = $raw;
			$this->assertNull( Consent::cookie(), $raw );
		}
	}

	public function test_the_cookie_keeps_only_string_ids(): void {
		$this->host->cookies[ Config::cookie() ] = '{"n":3,"c":["stats",5,null,"heat"],"t":9,"g":1}';

		$this->assertSame(
			array(
				'n' => 3,
				'c' => array( 'stats', 'heat' ),
				't' => 9,
				'g' => true,
			),
			Consent::cookie()
		);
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
