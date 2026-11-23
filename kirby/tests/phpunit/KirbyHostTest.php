<?php

declare(strict_types=1);

namespace Silvertrail\Kirby\Tests;

use Silvertrail\Core\Config;
use Silvertrail\Core\Host;
use Silvertrail\Core\Texts;
use Silvertrail\Core\Tests\HostContract;
use Silvertrail\Kirby\KirbyHost;

final class KirbyHostTest extends TestCase {

	use HostContract;

	/** @var array<string, callable> */
	private array $hooks = array();

	protected function contract_host(): Host {
		$this->app( array( 'hooks' => $this->hooks ) );
		return $this->host();
	}

	protected function add_contract_filter( string $hook, callable $callback ): void {
		$this->assertSame( 'silvertrail_translation', $hook, 'The adapter knows the arguments of this hook only.' );
		// Kirby binds its own object to a hook, so a hook cannot be a static closure.
		$this->hooks['silvertrail.translation'] = fn( mixed $translation, mixed $locale ): mixed => $callback( $translation, $locale );
	}

	protected function add_contract_action( string $hook, callable $callback ): void {
		$this->hooks[ str_replace( '_', '.', $hook ) ] = function () use ( $callback ): void {
			$callback();
		};
	}

	protected function set_contract_request( string $cookie, string $value, string $header, string $header_value ): void {
		$_COOKIE[ $cookie ] = $value;
		$_SERVER[ 'HTTP_' . strtoupper( str_replace( '-', '_', $header ) ) ] = $header_value;
	}

	protected function add_contract_file( string $name, string $contents ): string {
		mkdir( $this->root . '/site/silvertrail', 0777, true );
		file_put_contents( $this->root . '/site/silvertrail/' . $name, $contents );
		return $this->root . '/site/silvertrail/' . $name;
	}

	protected function expect_contract_wrong( string $source ): void {
	}

	protected function assert_contract_wrong( string $source, string $message ): void {
		$this->assertContains( array( $source, $message ), KirbyHost::problems() );
	}

	public function test_german_comes_with_the_plugin_and_follows_the_language(): void {
		$this->app(
			array(
				'options' => array( 'mawiswiss.silvertrail' => array( 'locale' => 'de' ) ),
			)
		);

		$this->assertSame( 'Alle akzeptieren', Texts::all()['accept_all'] );
		$this->assertSame( 'Accept all', Texts::all( 'en' )['accept_all'] );
		$this->assertSame( '3 Dienste', sprintf( $this->host()->translate_plural( '%d service', '%d services', 3 ), 3 ) );
	}

	public function test_services_and_groups_come_from_the_config_and_hooks(): void {
		$this->app(
			array(
				'options' => array(
					'mawiswiss.silvertrail' => array(
						'groups'   => array( 'social' => array( 'name' => 'Social', 'in_place' => true ) ),
						'services' => array(
							'google-analytics' => array( 'tag_id' => 'G-CODE1' ),
							'mastodon'         => array(
								'group' => 'social',
								'hosts' => array( 'mastodon.social' ),
							),
						),
					),
				),
				'hooks'   => array(
					'silvertrail.config' => function ( array $config ): array {
						unset( $config['services']['vimeo'] );
						return $config;
					},
				),
			)
		);

		$services = Config::get()['services'];
		$this->assertSame( 'G-CODE1', $services['google-analytics']['tag_id'] );
		$this->assertSame( 'social', $services['mastodon']['group'] );
		$this->assertArrayNotHasKey( 'vimeo', $services );
		$this->assertSame( array(), KirbyHost::problems() );
	}

	public function test_the_revision_rises_when_the_services_change_as_in_wordpress(): void {
		$this->app();
		$this->assertSame( 1, Config::revision() );

		$this->app( array( 'options' => array( 'mawiswiss.silvertrail' => array( 'services' => array( 'google-analytics' => array( 'tag_id' => 'G-NEW1' ) ) ) ) ) );
		$this->assertSame( 2, Config::revision(), 'A new service asks every visitor again.' );
		$this->assertFileExists( $this->root . '/logs/silvertrail/silvertrail_version.json', 'The counter sits beside the records.' );

		$this->app( array( 'options' => array( 'mawiswiss.silvertrail' => array( 'services' => array( 'google-analytics' => array( 'tag_id' => 'G-NEW1' ) ) ) ) ) );
		$this->assertSame( 2, Config::revision(), 'The next request reads the same count.' );
	}

	public function test_the_revision_in_the_config_is_the_lowest_one(): void {
		$this->app( array( 'options' => array( 'mawiswiss.silvertrail' => array( 'revision' => 4 ) ) ) );
		$this->assertSame( 4, Config::revision(), 'A site that lost its data folder starts at the revision it names.' );

		$this->app(
			array(
				'options' => array(
					'mawiswiss.silvertrail' => array(
						'revision' => 4,
						'services' => array( 'google-analytics' => array( 'tag_id' => 'G-NEW1' ) ),
					),
				),
			)
		);
		$this->assertSame( 5, Config::revision() );
	}

	public function test_reading_the_cookie_tells_the_page_cache(): void {
		$_COOKIE['silvertrail'] = '{"n":1,"c":["youtube"]}';
		$app                    = $this->app();

		$this->assertTrue( silvertrail()->has( 'youtube' ) );
		$this->assertSame( 'denied', silvertrail()->state( 'vimeo' )['status'] );
		$this->assertContains( 'silvertrail', $app->response()->usesCookies() );
	}
}
