<?php

declare(strict_types=1);

namespace Silvertrail\Core\Tests;

use Silvertrail\Core\Config;
use Silvertrail\Core\Settings;

final class ConfigTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Config::reset();
		Settings::reset();
	}

	public function test_a_fresh_site_blocks_embeds_but_needs_no_banner(): void {
		$this->assertSame( array( 'silvertrail', 'youtube', 'vimeo', 'google-maps' ), array_keys( Config::get()['services'] ) );
		$this->assertFalse( Config::needs_banner() );
	}

	public function test_registered_services_and_the_filter_shape_the_config(): void {
		$this->host->actions['silvertrail_register'][] = static function (): void {
			Config::register_service( 'stats', array( 'group' => 'statistics' ) );
			Config::register_service( 'google-analytics', array( 'tag_id' => 'G-TEST1' ) );
		};
		$this->host->filters['silvertrail_config'][]   = static function ( array $config ): array {
			unset( $config['services']['vimeo'] );
			return $config;
		};

		$services = Config::get()['services'];
		$this->assertSame( 'statistics', $services['stats']['group'] );
		$this->assertSame( 'G-TEST1', $services['google-analytics']['tag_id'] );
		$this->assertSame( 'Google Analytics', $services['google-analytics']['name'], 'A preset ID in code keeps the preset’s fields.' );
		$this->assertArrayNotHasKey( 'vimeo', $services );
		$this->assertTrue( Config::needs_banner() );
	}

	public function test_mistakes_are_reported_and_skipped(): void {
		$this->host->actions['silvertrail_register'][] = static function (): void {
			Config::register_service( 'Bad ID', array( 'group' => 'statistics' ) );
			Config::register_service( 'lost', array( 'group' => 'nowhere' ) );
			Config::register_service( 'typo', array( 'group' => 'statistics', 'hostz' => array( 'x.test' ) ) );
		};

		$services = Config::get()['services'];
		$this->assertArrayNotHasKey( 'lost', $services );
		$this->assertArrayHasKey( 'typo', $services );
		$this->assertSame( array( 'silvertrail_config' ), array_values( array_unique( array_column( $this->host->wrong, 0 ) ) ) );
		$this->assertCount( 3, $this->host->wrong );
	}

	public function test_the_revision_rises_only_when_the_services_change_and_is_saved(): void {
		$first = Config::revision();
		Config::rebuild();
		$this->assertSame( $first, Config::revision() );

		Config::register_service( 'stats', array( 'group' => 'statistics' ) );
		Config::rebuild();
		$this->assertSame( $first + 1, Config::revision() );
		$this->assertSame( $first + 1, $this->host->options[ Config::VERSION_OPTION ]['n'] );
		$this->assertSame( $first + 2, Config::ask_again() );
	}

	public function test_the_minimum_revision_lifts_the_counter_and_changes_rise_above_it(): void {
		$this->host->minimum = 4;
		$this->assertSame( 4, Config::revision(), 'A site that lost its counter starts at its last revision.' );

		Config::register_service( 'stats', array( 'group' => 'statistics' ) );
		Config::rebuild();
		$this->assertSame( 5, Config::revision() );
		$this->assertSame( 6, Config::ask_again() );

		$this->host->options[ Config::VERSION_OPTION ]['n'] = 2;
		$this->host->minimum                                = 9;
		Config::rebuild();
		$this->assertSame( 9, Config::revision(), 'A stored count below the minimum never counts.' );
		$this->assertSame( 10, Config::ask_again() );
	}

	public function test_the_cookie_follows_the_host(): void {
		$this->host->suffix = '_3';
		$this->host->path   = '/shop/';
		$this->assertSame( 'silvertrail_3', Config::cookie() );
		$this->assertSame( 'silvertrail_scan_3', Config::cookie( true ) );
		$this->assertSame( '/shop', Config::cookie_path() );
	}

	public function test_urls_match_hosts_and_paths(): void {
		$this->assertSame( 'youtube', Config::service_for_url( 'https://www.youtube-nocookie.com/embed/x' ) );
		$this->assertSame( 'google-maps', Config::service_for_url( '//www.google.com/maps/embed?pb=1' ) );
		$this->assertNull( Config::service_for_url( 'https://www.google.com/search' ) );
		$this->assertNull( Config::service_for_url( 'https://notyoutube.com/' ) );
	}
}
