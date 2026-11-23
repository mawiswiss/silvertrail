<?php

declare(strict_types=1);

namespace Silvertrail\Kirby\Tests;

use Kirby\Http\Response;
use Silvertrail\Core\Config;
use Silvertrail\Core\Payload;
use Silvertrail\Kirby\LeakCheck;

final class LeakCheckTest extends TestCase {

	public function test_visitors_are_sent_to_the_panel_login(): void {
		$app = $this->app();

		$response = $app->call( 'silvertrail/leak-check' );

		$this->assertInstanceOf( Response::class, $response );
		$this->assertSame( 302, $response->code() );
		$this->assertSame( 'http://127.0.0.1:8895/panel/login', $response->header( 'Location' ) );
	}

	public function test_a_panel_user_gets_the_check_with_kirby_advice(): void {
		$app = $this->app();

		$response = $app->impersonate( 'kirby', static fn() => $app->call( 'silvertrail/leak-check' ) );

		$this->assertSame( 200, $response->code() );
		$this->assertSame( 'no-store', $response->header( 'Cache-Control' ) );
		$this->assertStringContainsString( 'data-silvertrail-scan-run', $response->body() );
		$this->assertStringContainsString( 'scan.js', $response->body() );

		$data = ( new LeakCheck( $app, $this->host() ) )->data();
		$this->assertSame( 'http://127.0.0.1:8895/panel/site?tab=silvertrail', $data['settings'] );
		$this->assertSame( 'Panel', $data['texts']['sourceSettings'] );
		$this->assertStringContainsString( 'silvertrail()->has()', $data['texts']['todoReload'] );
		$this->assertSame( 'Page %1$s of %2$s', $data['texts']['stepPage'], 'The rest stays the shared text.' );
	}

	public function test_a_page_opened_for_the_check_uses_the_checks_own_cookie(): void {
		$this->app( array( 'request' => array( 'query' => array( 'silvertrail-scan' => '' ) ) ) );

		$data = Payload::data();
		$this->assertTrue( $this->host()->scanning() );
		$this->assertSame( 'silvertrail_scan', Config::cookie() );
		$this->assertTrue( $data['check'] );
		$this->assertSame( 600, $data['maxAge'] );
	}
}
