<?php

declare(strict_types=1);

namespace Silvertrail\Tests;

use Silvertrail\Admin\SettingsPage;
use Silvertrail\Core\Config;
use Silvertrail\Core\Design;
use Silvertrail\Core\Presets;
use Silvertrail\Core\Settings;
use Silvertrail\Core\Tests\SameAdminOnEveryHost;
use Silvertrail\Core\Texts;
use WP_UnitTestCase;

final class SameAdminOnEveryHostTest extends WP_UnitTestCase {

	use SameAdminOnEveryHost;

	public function set_up(): void {
		parent::set_up();
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		SettingsPage::setting();
	}

	public function tear_down(): void {
		delete_option( Settings::OPTION );
		Config::reset();
		Settings::reset();
		Texts::reset();
		parent::tear_down();
	}

	protected function admin_offers(): array {
		return array( 'enabled', 'layout', 'bar_position', 'require_choice', 'appearance', 'floating_button', 'floating_position', 'records', 'presets', 'texts' );
	}

	/**
	 * Posts each tab the decisions touch, with the rest of the tab as the form shows it.
	 */
	protected function admin_save( array $decisions ): void {
		$now = array_replace( Settings::all(), $decisions );
		if ( array_key_exists( 'enabled', $decisions ) ) {
			$this->post( 'switch', array( 'enabled' => $now['enabled'] ) );
		}
		if ( array() !== array_intersect_key( $decisions, array_flip( array( 'layout', 'bar_position', 'require_choice', 'appearance', 'floating_button', 'floating_position' ) ) ) ) {
			$this->post(
				'design',
				array(
					'layout'         => $now['layout'],
					'bar_position'   => $now['bar_position'],
					'require_choice' => ( $now['require_choice'] ?? Settings::requires_choice( $now['layout'] ) ) ? '1' : null,
					'appearance'     => 'theme' === $now['appearance'] ? Design::scheme() : $now['appearance'],
					'floating'       => 'never' === $now['floating_button'] ? 'never' : $now['floating_position'],
				)
			);
		}
		if ( array_key_exists( 'records', $decisions ) ) {
			$this->post( 'tools', array( 'records' => $now['records'] ? '1' : null ) );
		}
		if ( array_key_exists( 'presets', $decisions ) ) {
			$presets = array();
			foreach ( array_keys( Presets::all() ) as $id ) {
				$presets[ $id ] = array(
					'enabled' => $decisions['presets'][ $id ]['enabled'] ?? Presets::switched_on( $id ),
					'tag_id'  => $decisions['presets'][ $id ]['tag_id'] ?? Settings::stored()['presets'][ $id ]['tag_id'] ?? '',
				);
			}
			$this->post( 'services', array( 'presets' => $presets ) );
		}
		if ( array_key_exists( 'texts', $decisions ) ) {
			$this->post(
				'texts',
				array(
					'texts_json'   => (string) wp_json_encode( array_replace( Texts::all(), $decisions['texts'] ) ),
					'imprint_page' => $now['imprint_page'],
				)
			);
		}
	}

	/**
	 * An unticked checkbox, given as null, is left out of the form.
	 *
	 * @param array<string, mixed> $fields
	 */
	private function post( string $tab, array $fields ): void {
		update_option( Settings::OPTION, array( '_tab' => $tab ) + array_filter( $fields, static fn( mixed $value ): bool => null !== $value ) );
		Config::reset();
		Texts::reset();
	}
}
