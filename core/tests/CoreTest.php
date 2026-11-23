<?php

declare(strict_types=1);

namespace Silvertrail\Core\Tests;

use Silvertrail\Core\Core;

use function Silvertrail\Core\__;
use function Silvertrail\Core\_n;
use function Silvertrail\Core\esc_html;
use function Silvertrail\Core\wp_parse_url;

final class CoreTest extends TestCase {

	public function test_the_check_collects_every_problem_without_telling_the_host(): void {
		$this->host->files['texts-de_DE.json'] = (string) tempnam( sys_get_temp_dir(), 'silvertrail' );
		file_put_contents( $this->host->files['texts-de_DE.json'], '{"accept_all":"Ja","nonsense":"x"}' );
		$this->host->config = array(
			'settings' => array( 'layout' => 'sidebar' ),
			'services' => array( 'lost' => array( 'group' => 'nowhere' ) ),
		);

		$report = Core::check( array( 'en_US', 'de_DE', 'en_US' ) );
		unlink( $this->host->files['texts-de_DE.json'] );

		$this->assertSame( 4, $report['services'] );
		$this->assertCount( 3, $report['problems'] );
		$this->assertStringContainsString( 'invalid "layout"', $report['problems'][0] );
		$this->assertStringContainsString( 'Skipped the service "lost"', $report['problems'][1] );
		$this->assertStringContainsString( 'nonsense is not a Silvertrail text', $report['problems'][2] );
		$this->assertSame( array( 'Texts for de_DE come from ' . $this->host->files['texts-de_DE.json'] . '.' ), $report['notes'] );
		$this->assertSame( array(), $this->host->wrong, 'A check tells the host nothing.' );

		Core::wrong( 'silvertrail_after', 'Loud again.' );
		$this->assertSame( array( array( 'silvertrail_after', 'Loud again.' ) ), $this->host->wrong );
	}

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
