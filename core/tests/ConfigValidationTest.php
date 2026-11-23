<?php

declare(strict_types=1);

namespace Silvertrail\Core\Tests;

use Silvertrail\Core\Config;
use Silvertrail\Core\Settings;

final class ConfigValidationTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Config::reset();
		Settings::reset();
	}

	public function test_unknown_keys_are_reported(): void {
		$this->host->filters['silvertrail_config'][] = static function ( array $config ): array {
			$config['extra']                           = 1;
			$config['google']['moed']                  = 'advanced';
			$config['groups']['statistics']['colour']  = 'red';
			$config['services']['youtube']['hostz']    = array( 'x.test' );
			return $config;
		};

		Config::get();

		$messages = $this->messages();
		$this->assertCount( 4, $messages );
		$this->assertStringContainsString( 'The config array has unknown keys: extra.', $messages[0] );
		$this->assertStringContainsString( 'The google array has unknown keys: moed.', $messages[1] );
		$this->assertStringContainsString( 'The group "statistics" has unknown keys: colour.', $messages[2] );
		$this->assertStringContainsString( 'The service "youtube" has unknown keys: hostz.', $messages[3] );
		$this->assertSame( array( 'silvertrail_config' ), array_values( array_unique( array_column( $this->host->wrong, 0 ) ) ) );
	}

	public function test_invalid_ids_are_skipped(): void {
		$this->host->actions['silvertrail_register'][] = static function (): void {
			Config::register_group( 'Bad Group', array( 'name' => 'Bad' ) );
			Config::register_group( '-dash', array( 'name' => 'Bad' ) );
			Config::register_service( 'Bad Service', array( 'group' => 'statistics' ) );
			Config::register_service( 'good_one-2', array( 'group' => 'statistics' ) );
		};

		$config = Config::get();

		$this->assertArrayNotHasKey( 'Bad Group', $config['groups'] );
		$this->assertArrayNotHasKey( '-dash', $config['groups'] );
		$this->assertArrayNotHasKey( 'Bad Service', $config['services'] );
		$this->assertArrayHasKey( 'good_one-2', $config['services'] );
		$this->assertSame( array( 'Skipped a group with an invalid ID.', 'Skipped a group with an invalid ID.', 'Skipped a service with an invalid ID.' ), $this->messages() );
	}

	public function test_a_service_in_an_unknown_group_is_skipped(): void {
		$this->host->actions['silvertrail_register'][] = static function (): void {
			Config::register_service( 'lost', array( 'group' => 'nowhere' ) );
			Config::register_service( 'ungrouped', array() );
		};

		$services = Config::get()['services'];

		$this->assertArrayNotHasKey( 'lost', $services );
		$this->assertArrayNotHasKey( 'ungrouped', $services );
		$this->assertStringContainsString( 'Skipped the service "lost" because its group "nowhere" does not exist.', $this->messages()[0] );
		$this->assertStringContainsString( 'its group "" does not exist', $this->messages()[1] );
	}

	public function test_unknown_consent_mode_types_are_dropped_and_reported(): void {
		$this->host->actions['silvertrail_register'][] = static function (): void {
			Config::register_service( 'stats', array( 'group' => 'statistics', 'google' => array( 'analytics_storage', 'bogus', 'ad_storage' ) ) );
		};

		$this->assertSame( array( 'analytics_storage', 'ad_storage' ), Config::get()['services']['stats']['google'] );
		$this->assertSame( array( 'The service "stats" names unknown Consent Mode types: bogus.' ), $this->messages() );
	}

	public function test_an_invalid_consent_mode_falls_back_to_basic(): void {
		$this->host->filters['silvertrail_config'][] = static function ( array $config ): array {
			$config['google']['mode'] = 'weird';
			return $config;
		};

		$this->assertSame( 'basic', Config::get()['google']['mode'] );
		$this->assertCount( 1, $this->host->wrong );
	}

	public function test_the_advanced_consent_mode_is_kept(): void {
		$this->host->filters['silvertrail_config'][] = static function ( array $config ): array {
			$config['google']['mode'] = 'advanced';
			return $config;
		};

		$this->assertSame( 'advanced', Config::get()['google']['mode'] );
		$this->assertSame( array(), $this->host->wrong );
	}

	public function test_a_tag_id_that_does_not_fit_the_preset_is_reported(): void {
		$this->host->actions['silvertrail_register'][] = static function (): void {
			Config::register_service( 'google-analytics', array( 'tag_id' => 'UA-1' ) );
			Config::register_service( 'meta-pixel', array( 'tag_id' => '1234' ) );
		};

		Config::get();

		$this->assertCount( 1, $this->host->wrong );
		$this->assertStringContainsString( 'The service "google-analytics" has the tag ID "UA-1", which does not look like G-XXXXXXXXXX', $this->messages()[0] );
	}

	public function test_a_preset_the_admin_switched_on_is_not_checked_for_its_tag_id(): void {
		$this->host->options[ Settings::OPTION ] = array( 'presets' => array( 'google-analytics' => array( 'enabled' => true ) ) );

		Config::get();

		$this->assertSame( array(), $this->host->wrong );
	}

	public function test_scripts_or_tag_ids_in_an_in_place_group_are_reported(): void {
		$this->host->actions['silvertrail_register'][] = static function (): void {
			Config::register_service( 'loads', array( 'group' => 'external-media', 'handles' => array( 'window.loadIt' ) ) );
			Config::register_service( 'tagged', array( 'group' => 'external-media', 'tag_id' => 'X' ) );
			Config::register_service( 'plain', array( 'group' => 'external-media', 'hosts' => array( 'plain.test' ) ) );
		};

		Config::get();

		$messages = $this->messages();
		$this->assertCount( 2, $messages );
		$this->assertStringContainsString( 'The service "loads" loads scripts, but its group "external-media" asks in place', $messages[0] );
		$this->assertStringContainsString( 'The service "tagged" loads scripts', $messages[1] );
	}

	public function test_consent_must_be_required_or_exempt(): void {
		$this->host->actions['silvertrail_register'][] = static function (): void {
			Config::register_service( 'odd', array( 'group' => 'statistics', 'consent' => 'maybe' ) );
			Config::register_service( 'free', array( 'group' => 'statistics', 'consent' => 'exempt' ) );
		};

		$services = Config::get()['services'];

		$this->assertSame( 'required', $services['odd']['consent'] );
		$this->assertSame( 'exempt', $services['free']['consent'] );
		$this->assertSame( array( 'The service "odd" sets consent to neither required nor exempt, so it needs consent.' ), $this->messages() );
	}

	public function test_an_exempt_service_needs_no_banner(): void {
		$this->host->actions['silvertrail_register'][] = static function (): void {
			Config::register_service( 'free', array( 'group' => 'statistics', 'consent' => 'exempt' ) );
		};

		$this->assertFalse( Config::needs_banner() );
	}

	public function test_a_filter_cannot_remove_the_own_service(): void {
		$this->host->filters['silvertrail_config'][] = static function ( array $config ): array {
			$config['services'] = array();
			$config['groups']   = array();
			return $config;
		};

		$config = Config::get();

		$this->assertSame( array( 'silvertrail' ), array_keys( $config['services'] ) );
		$this->assertArrayHasKey( 'essential', $config['groups'] );
		$this->assertSame( 'essential', $config['services']['silvertrail']['group'] );
	}

	public function test_a_filter_cannot_overwrite_the_own_service(): void {
		$this->host->filters['silvertrail_config'][] = static function ( array $config ): array {
			$config['services']['silvertrail']['group'] = 'marketing';
			return $config;
		};

		$this->assertSame( 'essential', Config::get()['services']['silvertrail']['group'] );
	}

	public function test_a_filter_returning_something_else_than_an_array_leaves_the_minimum(): void {
		$this->host->filters['silvertrail_config'][] = static fn(): string => 'nope';

		$config = Config::get();

		$this->assertSame( array( 'silvertrail' ), array_keys( $config['services'] ) );
		$this->assertSame( 'basic', $config['google']['mode'] );
	}

	public function test_essential_and_consent_ids_split_the_services(): void {
		$this->host->actions['silvertrail_register'][] = static function (): void {
			Config::register_service( 'free', array( 'group' => 'statistics', 'consent' => 'exempt' ) );
			Config::register_service( 'stats', array( 'group' => 'statistics' ) );
			Config::register_service( 'must', array( 'group' => 'essential' ) );
			Config::register_group( 'own-locked', array( 'locked' => true ) );
			Config::register_service( 'locked', array( 'group' => 'own-locked' ) );
		};

		$this->assertSame( array( 'silvertrail', 'free', 'must', 'locked' ), Config::essential_ids() );
		$this->assertSame( array( 'youtube', 'vimeo', 'google-maps', 'stats' ), Config::consent_ids() );
	}

	public function test_a_banner_is_needed_once_a_service_asks_outside_an_in_place_group(): void {
		$this->assertFalse( Config::needs_banner() );

		$this->host->actions['silvertrail_register'][] = static function (): void {
			Config::register_service( 'stats', array( 'group' => 'statistics' ) );
		};
		Config::rebuild();

		$this->assertTrue( Config::needs_banner() );
	}

	public function test_an_in_place_group_alone_needs_no_banner(): void {
		$this->host->actions['silvertrail_register'][] = static function (): void {
			Config::register_group( 'maps', array( 'in_place' => true ) );
			Config::register_service( 'osm', array( 'group' => 'maps' ) );
		};

		$this->assertArrayHasKey( 'osm', Config::get()['services'] );
		$this->assertFalse( Config::needs_banner() );
	}

	public function test_ungated_applies_to_google_services_in_advanced_mode_only(): void {
		$this->host->options[ Settings::OPTION ] = array( 'presets' => array( 'google-analytics' => array( 'enabled' => true, 'tag_id' => 'G-ABC' ), 'meta-pixel' => array( 'enabled' => true, 'tag_id' => '1' ) ) );
		$this->assertFalse( Config::ungated( 'google-analytics' ) );

		$this->host->filters['silvertrail_config'][] = static function ( array $config ): array {
			$config['google']['mode'] = 'advanced';
			return $config;
		};
		Config::rebuild();

		$this->assertTrue( Config::ungated( 'google-analytics' ) );
		$this->assertFalse( Config::ungated( 'meta-pixel' ) );
		$this->assertFalse( Config::ungated( 'unknown' ) );
	}

	public function test_hosts_are_normalized_and_groups_get_defaults(): void {
		$this->host->actions['silvertrail_register'][] = static function (): void {
			Config::register_group( 'tools', array( 'name' => 'Tools', 'consent_api' => 'nonsense' ) );
			Config::register_service( 'stats', array( 'group' => 'tools', 'hosts' => array( ' HTTPS://www.Stats.test/Path ', '', 5 ) ) );
		};

		$config = Config::get();

		$this->assertSame( array( 'stats.test/path' ), $config['services']['stats']['hosts'] );
		$this->assertSame( 'marketing', $config['groups']['tools']['consent_api'] );
		$this->assertFalse( $config['groups']['tools']['locked'] );
		$this->assertFalse( $config['groups']['tools']['in_place'] );
		$this->assertSame( 'stats', $config['services']['stats']['name'] );
	}

	/**
	 * @return list<string>
	 */
	private function messages(): array {
		return array_column( $this->host->wrong, 1 );
	}
}
