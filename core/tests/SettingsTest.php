<?php

declare(strict_types=1);

namespace Silvertrail\Core\Tests;

use Silvertrail\Core\Settings;

final class SettingsTest extends TestCase {

	protected function tearDown(): void {
		Settings::reset();
		parent::tearDown();
	}

	public function test_code_wins_over_the_stored_value(): void {
		$this->host->options[ Settings::OPTION ] = array( 'layout' => 'modal' );
		$this->set( array( 'layout' => 'box' ) );

		$this->assertSame( 'box', Settings::get( 'layout' ) );
		$this->assertSame( 'modal', Settings::stored()['layout'] );
		$this->assertSame( 'code', Settings::source( 'layout' ) );
		$this->assertSame( 'default', Settings::source( 'records' ) );
	}

	public function test_only_the_centred_banner_requires_a_choice_unless_set(): void {
		$this->assertTrue( Settings::get( 'require_choice' ) );

		$this->host->options[ Settings::OPTION ] = array( 'layout' => 'bar' );
		$this->assertFalse( Settings::get( 'require_choice' ) );
	}

	public function test_invalid_values_are_corrected_and_reported_once(): void {
		$this->set(
			array(
				'expiry_months'   => 24,
				'layout'          => 'sidebar',
				'imprint_page'    => '-7',
				'floating_button' => true,
				'colour'          => 'red',
			)
		);

		$this->assertSame( 13, Settings::get( 'expiry_months' ) );
		$this->assertSame( 'modal', Settings::get( 'layout' ) );
		$this->assertSame( 7, Settings::get( 'imprint_page' ) );
		$this->assertSame( 'always', Settings::get( 'floating_button' ) );
		$this->assertArrayNotHasKey( 'colour', Settings::all() );

		$sources = array_unique( array_column( $this->host->wrong, 0 ) );
		$this->assertSame( array( 'silvertrail_settings' ), $sources );
		$this->assertCount( 5, $this->host->wrong, 'Each key is reported once, however often it is read.' );
		$this->assertStringContainsString( '"colour"', $this->host->wrong[0][1] );
	}

	/**
	 * @param array<string, mixed> $values
	 */
	private function set( array $values ): void {
		$this->host->filters['silvertrail_settings'][] = static fn( array $settings ): array => array_replace( $settings, $values );
	}
}
