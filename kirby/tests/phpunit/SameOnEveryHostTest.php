<?php

declare(strict_types=1);

namespace Silvertrail\Kirby\Tests;

use Kirby\Cms\App;
use ReflectionMethod;
use Silvertrail\Core\Design;
use Silvertrail\Core\Tests\SameOnEveryHost;
use Silvertrail\Kirby\Output;

final class SameOnEveryHostTest extends TestCase {

	use SameOnEveryHost;

	private ?App $kirby = null;

	protected function same_site( array $site ): void {
		$this->kirby = $this->app(
			array(
				'options' => array(
					'mawiswiss.silvertrail' => $site['settings'] + array(
						'services' => $site['services'],
						'texts'    => array( 'en' => $site['texts'] ),
						'privacy'  => $site['privacy'],
					),
				),
			)
		);
	}

	protected function same_banner(): string {
		$output = $this->output();
		return (string) ( new ReflectionMethod( $output, 'banner' ) )->invoke( $output, Design::appearance() );
	}

	protected function same_gate( string $html ): string {
		return $this->output()->page( $html );
	}

	private function output(): Output {
		$this->assertNotNull( $this->kirby );
		return new Output( $this->kirby, $this->host() );
	}
}
