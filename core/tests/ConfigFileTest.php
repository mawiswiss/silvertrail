<?php

declare(strict_types=1);

namespace Silvertrail\Core\Tests;

use Silvertrail\Core\Config;
use Silvertrail\Core\Design;
use Silvertrail\Core\Settings;
use Silvertrail\Core\Texts;

/**
 * A host's config file is code: it wins over the admin, and the hooks run after it, the same on every CMS.
 */
final class ConfigFileTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Config::reset();
		Settings::reset();
		Texts::reset();
	}

	public function test_settings_from_the_config_win_over_the_admin_and_the_filter_sees_them(): void {
		$this->host->options[ Settings::OPTION ] = array(
			'layout' => 'box',
			'trail'  => false,
		);
		$this->host->config                      = array(
			'settings' => array(
				'layout'        => 'bar',
				'expiry_months' => 99,
				'texts'         => array( 'en' => array( 'save' => 'Not this way' ) ),
			),
		);
		$seen                                         = array();
		$this->host->filters['silvertrail_settings'][] = static function ( array $settings ) use ( &$seen ): array {
			$seen = $settings;
			return array( 'trail' => true ) + $settings;
		};

		$this->assertSame( 'bar', Settings::get( 'layout' ) );
		$this->assertSame( 'bar', $seen['layout'], 'The filter gets what the config set.' );
		$this->assertSame( 'code', Settings::source( 'layout' ) );
		$this->assertTrue( Settings::get( 'trail' ) );
		$this->assertSame( 'code', Settings::source( 'trail' ) );
		$this->assertSame( 13, Settings::get( 'expiry_months' ) );
		$this->assertSame( array( 'The config sets an invalid "expiry_months", so Silvertrail uses 13.' ), array_column( $this->host->wrong, 1 ) );
		$this->assertSame( 'Save choices', Texts::all()['save'], 'Texts have a way in of their own.' );
	}

	public function test_texts_from_the_config_win_over_the_admin_for_their_language(): void {
		$this->host->options[ Settings::OPTION ] = array( 'texts' => array( 'en_US' => array( 'accept_all' => 'From the admin' ) ) );
		$this->host->config                      = array(
			'texts' => array(
				'en_US' => array(
					'accept_all' => 'From the config',
					'nonsense'   => 'x',
				),
				'de_DE' => array( 'accept_all' => 'Aus der Konfiguration' ),
			),
		);

		$this->assertSame( 'From the config', Texts::all()['accept_all'] );
		$this->assertSame( 'Aus der Konfiguration', Texts::all( 'de_DE' )['accept_all'] );
		$this->assertSame( array( 'The Silvertrail translation from the config: nonsense is not a Silvertrail text.' ), array_column( $this->host->wrong, 1 ) );
	}

	public function test_services_from_the_config_come_before_registered_ones(): void {
		$this->host->config                            = array(
			'groups'   => array( 'social' => array( 'name' => 'Social' ) ),
			'services' => array(
				'mastodon'         => array( 'group' => 'social' ),
				'google-analytics' => array( 'tag_id' => 'G-CONFIG1' ),
			),
		);
		$this->host->actions['silvertrail_register'][] = static function (): void {
			Config::register_service( 'google-analytics', array( 'tag_id' => 'G-HOOK1' ) );
		};

		$services = Config::get()['services'];
		$this->assertSame( 'social', $services['mastodon']['group'] );
		$this->assertSame( 'Social', Config::get()['groups']['social']['name'] );
		$this->assertSame( 'G-HOOK1', $services['google-analytics']['tag_id'] );
	}

	public function test_design_from_the_config_sits_on_the_sites_own_before_the_filter(): void {
		$this->host->design                          = array( array( 'background' => '#ffffff' ), array( 'background' => '#ffffff' ) );
		$this->host->config                          = array(
			'design' => array(
				'accent'     => '#ffcc00',
				'background' => 'url(evil)"',
			),
		);
		$this->host->filters['silvertrail_design'][] = static fn( array $design ): array => array( 'radius' => '0' ) + $design;

		$tokens = Design::tokens( 'light' );

		$this->assertSame( '#ffcc00', $tokens['accent'] );
		$this->assertSame( '#111111', $tokens['on-accent'], 'A light accent from the config gets dark text.' );
		$this->assertSame( '#ffffff', $tokens['background'], 'An unsafe value from the config is dropped.' );
		$this->assertSame( '0', $tokens['radius'] );
	}
}
