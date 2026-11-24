<?php

declare(strict_types=1);

namespace Silvertrail\Kirby\Tests;

use ReflectionMethod;
use Silvertrail\Core\Design;
use Silvertrail\Core\Tests\SameOnEveryHost;

final class SameOnEveryHostTest extends TestCase {

	use SameOnEveryHost;

	protected function same_site( array $site ): void {
		$this->app(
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
		$page = $this->host()->page();
		return (string) ( new ReflectionMethod( $page, 'banner' ) )->invoke( $page, Design::appearance() );
	}

	protected function same_gate( string $html ): string {
		return $this->host()->page()->html( $html );
	}
}
