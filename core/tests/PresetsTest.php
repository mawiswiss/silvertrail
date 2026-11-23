<?php

declare(strict_types=1);

namespace Silvertrail\Core\Tests;

use Silvertrail\Core\Config;
use Silvertrail\Core\Presets;
use Silvertrail\Core\Settings;

final class PresetsTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Config::reset();
		Settings::reset();
	}

	public function test_only_the_embed_presets_are_on_by_default(): void {
		$on = array_keys( array_filter( Presets::all(), static fn( array $preset, string $id ): bool => Presets::switched_on( $id ), ARRAY_FILTER_USE_BOTH ) );

		$this->assertSame( array( 'youtube', 'vimeo', 'google-maps' ), $on );
		$this->assertSame( array( 'youtube', 'vimeo', 'google-maps' ), array_keys( Presets::enabled() ) );
	}

	public function test_every_preset_with_a_tag_id_has_a_pattern_that_matches_its_example(): void {
		foreach ( Presets::all() as $id => $preset ) {
			if ( isset( $preset['tag_id'] ) ) {
				$this->assertSame( 1, preg_match( '/' . $preset['tag_id']['pattern'] . '/', $preset['tag_id']['example'] ), $id );
			}
		}
	}

	public function test_the_stored_setting_wins_over_the_default(): void {
		$this->host->options[ Settings::OPTION ] = array(
			'presets' => array(
				'youtube'          => array( 'enabled' => false ),
				'google-analytics' => array(
					'enabled' => true,
					'tag_id'  => 'G-ABC123',
				),
			),
		);

		$this->assertFalse( Presets::switched_on( 'youtube' ) );
		$this->assertTrue( Presets::switched_on( 'google-analytics' ) );
		$this->assertTrue( Presets::switched_on( 'vimeo' ), 'A preset left out keeps its default.' );
		$this->assertFalse( Presets::switched_on( 'meta-pixel' ) );
		$enabled = Presets::enabled();
		$this->assertSame( array( 'google-analytics', 'vimeo', 'google-maps' ), array_keys( $enabled ) );
		$this->assertSame( 'G-ABC123', $enabled['google-analytics']['tag_id'] );
		$this->assertSame( '', $enabled['vimeo']['tag_id'] );
	}

	public function test_an_unknown_preset_is_switched_off(): void {
		$this->assertFalse( Presets::switched_on( 'nothing' ) );
	}

	public function test_code_state_is_empty_when_code_does_not_touch_a_preset(): void {
		$this->assertSame( '', Presets::code_state( 'youtube' ) );
		$this->assertSame( '', Presets::code_state( 'meta-pixel' ) );
	}

	public function test_code_state_says_on_when_code_adds_a_preset_that_is_off(): void {
		$this->host->actions['silvertrail_register'][] = static function (): void {
			Config::register_service( 'meta-pixel', array( 'tag_id' => '1234' ) );
		};

		$this->assertSame( 'on', Presets::code_state( 'meta-pixel' ) );
	}

	public function test_code_state_says_removed_when_code_drops_a_preset_that_is_on(): void {
		$this->host->filters['silvertrail_config'][] = static function ( array $config ): array {
			unset( $config['services']['youtube'] );
			return $config;
		};

		$this->assertSame( 'removed', Presets::code_state( 'youtube' ) );
		$this->assertSame( '', Presets::code_state( 'vimeo' ) );
	}

	public function test_code_state_says_changed_when_code_edits_a_preset_that_is_on(): void {
		$this->host->actions['silvertrail_register'][] = static function (): void {
			Config::register_service( 'vimeo', array( 'purpose' => 'Our own words.' ) );
		};

		$this->assertSame( 'changed', Presets::code_state( 'vimeo' ) );
		$this->assertSame( '', Presets::code_state( 'youtube' ) );
	}

	public function test_a_tag_id_from_the_admin_is_not_a_change(): void {
		$this->host->options[ Settings::OPTION ] = array( 'presets' => array( 'google-ads' => array( 'enabled' => true, 'tag_id' => 'AW-123' ) ) );

		$this->assertSame( '', Presets::code_state( 'google-ads' ) );
	}
}
