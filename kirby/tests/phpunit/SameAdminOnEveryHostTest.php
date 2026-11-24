<?php

declare(strict_types=1);

namespace Silvertrail\Kirby\Tests;

use Kirby\Data\Yaml;
use Silvertrail\Core\Presets;
use Silvertrail\Core\Settings;
use Silvertrail\Core\Tests\SameAdminOnEveryHost;
use Silvertrail\Kirby\Panel;

final class SameAdminOnEveryHostTest extends TestCase {

	use SameAdminOnEveryHost;

	/** @var array<string, string> */
	private array $content = array();

	protected function admin_offers(): array {
		return array( 'enabled', 'layout', 'bar_position', 'require_choice', 'appearance', 'floating_button', 'floating_position', 'records', 'expiry_months', 'retention_days', 'gpc', 'trail', 'webmcp', 'presets', 'texts' );
	}

	/**
	 * Fills the tab's fields and saves the site. Back to the default is an empty field.
	 */
	protected function admin_save( array $decisions ): void {
		foreach ( $decisions as $key => $value ) {
			if ( 'presets' === $key ) {
				foreach ( $value as $id => $preset ) {
					$tracker = isset( Presets::all()[ $id ]['tag_id'] );
					$this->content[ Panel::FIELD . str_replace( '-', '_', $id ) ] = $tracker ? ( $preset['enabled'] ? $preset['tag_id'] : '' ) : ( $preset['enabled'] ? 'true' : 'false' );
				}
				continue;
			}
			$this->content[ Panel::FIELD . $key ] = match ( true ) {
				'texts' === $key                      => Yaml::encode( $value ),
				Settings::defaults()[ $key ] === $value => '',
				'require_choice' === $key             => $value ? 'yes' : 'no',
				is_bool( $value )                     => $value ? 'true' : 'false',
				default                               => (string) $value,
			};
		}
		$this->app( array( 'site' => array( 'content' => $this->content ) ) );
	}
}
