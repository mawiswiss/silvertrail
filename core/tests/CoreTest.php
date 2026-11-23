<?php

declare(strict_types=1);

namespace Silvertrail\Core\Tests;

use function Silvertrail\Core\__;
use function Silvertrail\Core\_n;
use function Silvertrail\Core\esc_html;
use function Silvertrail\Core\wp_parse_url;

final class CoreTest extends TestCase {

	public function test_runs_without_wordpress(): void {
		$this->assertFalse( function_exists( 'add_filter' ) );
		$this->assertFalse( defined( 'ABSPATH' ) );
	}

	public function test_the_wordpress_names_ask_the_host(): void {
		$this->host->translations['de_DE'] = array(
			'Accept all' => 'Alle akzeptieren',
			'%d service' => '%d Dienst',
		);
		$this->host->current_locale        = 'de_DE';

		$this->assertSame( 'Alle akzeptieren', __( 'Accept all', 'silvertrail' ) );
		$this->assertSame( '%d Dienst', _n( '%d service', '%d services', 1, 'silvertrail' ) );
		$this->assertSame( '%d services', _n( '%d service', '%d services', 2, 'silvertrail' ) );
		$this->assertSame( '&lt;b&gt;', esc_html( '<b>' ) );
		$this->assertSame( 'example.com', wp_parse_url( 'https://example.com/a', PHP_URL_HOST ) );
	}
}
