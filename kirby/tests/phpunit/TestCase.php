<?php

declare(strict_types=1);

namespace Silvertrail\Kirby\Tests;

use Kirby\Cms\App;
use Kirby\Cms\Blueprint;
use Kirby\Filesystem\Dir;
use PHPUnit\Framework\TestCase as Base;
use Silvertrail\Core\Config;
use Silvertrail\Core\Core;
use Silvertrail\Core\Settings;
use Silvertrail\Core\Texts;
use Silvertrail\Kirby\KirbyHost;

/**
 * Runs Kirby from the Plainkit in build/kirby-site, with the built plugin and a site of the test's own.
 */
abstract class TestCase extends Base {

	protected string $root = '';

	protected function setUp(): void {
		parent::setUp();
		$this->root = sys_get_temp_dir() . '/silvertrail-kirby-' . bin2hex( random_bytes( 4 ) );
		mkdir( $this->root . '/site', 0777, true );
	}

	protected function tearDown(): void {
		Dir::remove( $this->root );
		unset( $_COOKIE['silvertrail'], $_COOKIE['silvertrail_contract'], $_SERVER['HTTP_SEC_GPC'] );
		self::reset();
		parent::tearDown();
	}

	/**
	 * @param array<string, mixed> $props
	 */
	protected function app( array $props = array() ): App {
		self::reset();
		return new App(
			array_replace_recursive(
				array(
					'roots' => array(
						'index'    => $this->root,
						'site'     => $this->root . '/site',
						'content'  => $this->root . '/content',
						'plugins'  => SILVERTRAIL_KIRBY_PLUGINS,
						'cache'    => $this->root . '/cache',
						'media'    => $this->root . '/media',
						'accounts' => $this->root . '/accounts',
						'sessions' => $this->root . '/sessions',
						'logs'     => $this->root . '/logs',
					),
					'urls'  => array( 'index' => 'http://127.0.0.1:8895' ),
				),
				$props
			)
		);
	}

	protected function host(): KirbyHost {
		$host = Core::host();
		$this->assertInstanceOf( KirbyHost::class, $host );
		return $host;
	}

	private static function reset(): void {
		Blueprint::$loaded = array();
		foreach ( array( Config::class, Settings::class, Texts::class, KirbyHost::class ) as $cached ) {
			if ( class_exists( $cached, false ) ) {
				$cached::reset();
			}
		}
	}
}
