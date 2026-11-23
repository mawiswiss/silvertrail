<?php

declare(strict_types=1);

namespace Silvertrail\Core\Tests;

use Silvertrail\Core\Config;
use Silvertrail\Core\ConsentMode;
use Silvertrail\Core\Settings;

final class ConsentModeTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Config::reset();
		Settings::reset();
	}

	public function test_without_google_types_there_is_no_script(): void {
		$this->assertSame( array(), ConsentMode::map() );
		$this->assertSame( '', ConsentMode::script() );
	}

	public function test_the_defaults_deny_everything_but_security_storage(): void {
		$this->enable( array( 'google-analytics' ) );

		$script = ConsentMode::script();

		$this->assertStringContainsString(
			'gtag("consent","default",{"ad_storage":"denied","ad_user_data":"denied","ad_personalization":"denied","analytics_storage":"denied","functionality_storage":"denied","personalization_storage":"denied","security_storage":"granted","wait_for_update":500});',
			$script
		);
		$this->assertStringStartsWith( 'window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}', $script );
		$this->assertStringContainsString( 'gtag("set","ads_data_redaction",true);', $script );
		$this->assertStringNotContainsString( 'url_passthrough', $script );
	}

	public function test_url_passthrough_adds_its_line(): void {
		$this->enable( array( 'google-analytics' ) );
		$this->host->filters['silvertrail_config'][] = static function ( array $config ): array {
			$config['google']['url_passthrough'] = true;
			return $config;
		};

		$this->assertStringContainsString( 'gtag("set","url_passthrough",true);', ConsentMode::script() );
	}

	public function test_the_map_lists_the_services_per_type(): void {
		$this->enable( array( 'google-tag-manager', 'google-analytics', 'google-ads' ) );

		$map = ConsentMode::map();

		$this->assertSame( array( 'google-tag-manager', 'google-ads' ), $map['ad_storage'] );
		$this->assertSame( array( 'google-tag-manager', 'google-ads' ), $map['ad_user_data'] );
		$this->assertSame( array( 'google-tag-manager', 'google-ads' ), $map['ad_personalization'] );
		$this->assertSame( array( 'google-tag-manager', 'google-analytics' ), $map['analytics_storage'] );
		$this->assertArrayNotHasKey( 'security_storage', $map );
		$this->assertStringContainsString( '{"ad_storage":["google-tag-manager","google-ads"]', ConsentMode::script() );
	}

	public function test_the_revision_the_cookie_name_and_the_gpc_flag_appear(): void {
		$this->enable( array( 'google-analytics' ) );
		$this->host->minimum = 7;
		$this->host->suffix  = '_3';

		$this->assertStringContainsString( '})("silvertrail_3",7,{"analytics_storage":["google-analytics"]},["silvertrail"],1);', ConsentMode::script() );
	}

	public function test_the_gpc_flag_is_off_when_the_site_ignores_global_privacy_control(): void {
		$this->enable( array( 'google-analytics' ) );
		$this->host->options[ Settings::OPTION ]['gpc'] = false;
		$this->host->minimum                            = 2;

		$this->assertStringContainsString( ',["silvertrail"],0);', ConsentMode::script() );
	}

	public function test_a_service_from_code_with_google_types_counts(): void {
		$this->host->actions['silvertrail_register'][] = static function (): void {
			Config::register_service( 'stats', array( 'group' => 'statistics', 'google' => array( 'analytics_storage' ) ) );
		};

		$this->assertSame( array( 'analytics_storage' => array( 'stats' ) ), ConsentMode::map() );
	}

	/**
	 * @param list<string> $ids
	 */
	private function enable( array $ids ): void {
		$presets = array();
		foreach ( $ids as $id ) {
			$presets[ $id ] = array(
				'enabled' => true,
				'tag_id'  => 'x',
			);
		}
		$this->host->options[ Settings::OPTION ] = array( 'presets' => $presets );
	}
}
