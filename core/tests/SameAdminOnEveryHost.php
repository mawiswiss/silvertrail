<?php

declare(strict_types=1);

namespace Silvertrail\Core\Tests;

use Silvertrail\Core\Config;
use Silvertrail\Core\Design;
use Silvertrail\Core\Settings;
use Silvertrail\Core\Texts;

/**
 * Every host's admin saves a decision through its own form, and core reads the same settings from it.
 * How the admin looks and stores is the host's own. The same decision has to do the same thing.
 */
trait SameAdminOnEveryHost {

	/**
	 * The settings this admin lets an editor change.
	 *
	 * @return list<string>
	 */
	abstract protected function admin_offers(): array;

	/**
	 * Saves the decisions as an editor does in this admin. Each key is a setting it offers, in core's format,
	 * and a value equal to the default, or null for require_choice, means back to the default.
	 *
	 * @param array<string, mixed> $decisions
	 */
	abstract protected function admin_save( array $decisions ): void;

	public function test_same_admin_offers_every_decision_the_wordpress_admin_offers(): void {
		$this->assertSame( array(), array_values( array_diff( array( 'enabled', 'layout', 'bar_position', 'require_choice', 'appearance', 'floating_button', 'floating_position', 'records', 'presets', 'texts' ), $this->admin_offers() ) ) );
	}

	public function test_same_admin_a_decision_does_what_it_does_on_every_host(): void {
		$decisions = array_intersect_key( self::same_admin_decisions(), array_flip( $this->admin_offers() ) );
		$this->admin_save( $decisions );

		foreach ( array_diff_key( $decisions, array_flip( array( 'appearance', 'presets', 'texts' ) ) ) as $key => $value ) {
			$this->assertSame( $value, Settings::get( $key ), "Saving {$key} in the admin." );
			$this->assertSame( 'admin', Settings::source( $key ), "Saving {$key} in the admin." );
		}
		$this->assertSame( 'dark', Design::appearance() );
		$this->assertSame( 'G-ADMIN1234', Config::get()['services']['google-analytics']['tag_id'] ?? null, 'A tracker turned on with its ID.' );
		$this->assertArrayNotHasKey( 'youtube', Config::get()['services'], 'An embed turned off.' );
		$this->assertSame( 'Sure, all of it', Texts::all()['accept_all'] );
	}

	public function test_same_admin_back_at_the_default_follows_the_default(): void {
		$keys = array_diff( $this->admin_offers(), array( 'presets', 'texts' ) );
		$this->admin_save( array_intersect_key( self::same_admin_decisions(), array_flip( $keys ) ) );
		$this->admin_save( array_intersect_key( Settings::defaults(), array_flip( $keys ) ) );

		foreach ( $keys as $key ) {
			$this->assertSame( 'default', Settings::source( $key ), "Setting {$key} back in the admin." );
		}
		$this->assertTrue( Settings::get( 'require_choice' ), 'The dialog asks for a choice by default.' );
	}

	/**
	 * A value other than the default for every setting an admin may offer.
	 *
	 * @return array<string, mixed>
	 */
	private static function same_admin_decisions(): array {
		return array(
			'enabled'           => false,
			'layout'            => 'bar',
			'bar_position'      => 'bottom',
			'require_choice'    => true,
			'appearance'        => 'dark',
			'floating_button'   => 'auto',
			'floating_position' => 'right',
			'records'           => true,
			'expiry_months'     => 3,
			'retention_days'    => 90,
			'gpc'               => false,
			'trail'             => false,
			'webmcp'            => false,
			'presets'           => array(
				'google-analytics' => array(
					'enabled' => true,
					'tag_id'  => 'G-ADMIN1234',
				),
				'youtube'          => array(
					'enabled' => false,
					'tag_id'  => '',
				),
			),
			'texts'             => array( 'accept_all' => 'Sure, all of it' ),
		);
	}
}
