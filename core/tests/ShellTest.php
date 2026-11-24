<?php

declare(strict_types=1);

namespace Silvertrail\Core\Tests;

use Silvertrail\Core\Config;
use Silvertrail\Core\Settings;
use Silvertrail\Core\Shell;

final class ShellTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Config::reset();
		Settings::reset();
	}

	public function test_services_list_each_service_with_its_hosts_and_whether_it_needs_consent(): void {
		Config::register_service( 'youtube', array() );

		$rows = array_column( Shell::services(), null, 'id' );

		$this->assertSame(
			array(
				'id'      => 'youtube',
				'group'   => 'external-media',
				'name'    => 'YouTube',
				'consent' => 'required',
				'hosts'   => 'youtube.com youtube-nocookie.com youtu.be ytimg.com',
			),
			$rows['youtube']
		);
		$this->assertSame( 'not needed', $rows['silvertrail']['consent'] );
	}

	public function test_settings_keep_their_values_and_say_where_each_comes_from(): void {
		$this->host->options[ Settings::OPTION ] = array( 'layout' => 'box' );
		$this->host->config                      = array( 'settings' => array( 'expiry_months' => 3 ) );

		$rows = array_column( Shell::settings(), null, 'key' );

		$this->assertSame(
			array(
				'key'    => 'layout',
				'value'  => 'box',
				'source' => 'admin',
			),
			$rows['layout']
		);
		$this->assertSame( 3, $rows['expiry_months']['value'] );
		$this->assertSame( 'code', $rows['expiry_months']['source'] );
		$this->assertSame( 'default', $rows['gpc']['source'] );
		$this->assertArrayNotHasKey( 'presets', $rows );
		$this->assertArrayNotHasKey( 'texts', $rows );
	}
}
