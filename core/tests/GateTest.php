<?php

declare(strict_types=1);

namespace Silvertrail\Core\Tests;

use Silvertrail\Core\Config;
use Silvertrail\Core\Gate;
use Silvertrail\Core\Settings;
use Silvertrail\Core\Texts;

final class GateTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Config::reset();
		Settings::reset();
		Texts::reset();
		Config::register_service( 'stats', array( 'group' => 'statistics', 'hosts' => array( 'stats.example.test' ) ) );
	}

	public function test_scripts_of_known_services_wait_for_consent(): void {
		$html = Gate::html(
			'<script src="https://stats.example.test/s.js" async></script>'
			. '<script data-silvertrail="stats">track();</script>'
			. '<script type="module" src="https://cdn.stats.example.test/m.js"></script>',
			'light'
		);

		$this->assertSame(
			'<script type="text/plain" data-silvertrail="stats" src="https://stats.example.test/s.js" async></script>'
			. '<script type="text/plain" data-silvertrail="stats">track();</script>'
			. '<script type="text/plain" data-silvertrail="stats" data-silvertrail-type="module" src="https://cdn.stats.example.test/m.js"></script>',
			$html
		);
	}

	public function test_everything_else_stays_as_it_is(): void {
		$html = '<script>var a = "<script src=https://stats.example.test/x.js></script>";</script>'
			. '<!-- <script src="https://stats.example.test/c.js"></script> -->'
			. '<script type="application/ld+json">{"a":1}</script>'
			. '<script src="https://other.example.test/o.js"></script>'
			. '<script type="text/plain" data-silvertrail="stats">done();</script>'
			. '<template><iframe src="https://www.youtube.com/embed/x"></iframe></template>'
			. '<iframe src="https://other.example.test/frame"></iframe>';

		$this->assertSame( $html, Gate::html( $html, 'light' ) );
	}

	public function test_a_host_that_gates_scripts_itself_gets_only_the_embeds(): void {
		$html = Gate::html( '<script src="https://stats.example.test/s.js"></script><iframe src="https://www.youtube.com/embed/x"></iframe>', 'light', false );

		$this->assertStringStartsWith( '<script src="https://stats.example.test/s.js"></script>', $html );
		$this->assertStringContainsString( 'data-silvertrail-embed="youtube"', $html );
		$this->assertSame( 'youtube', Gate::service( '<blockquote></blockquote><iframe src="https://other.example.test/x"></iframe><iframe src="https://youtu.be/x"></iframe>' ) );
		$this->assertNull( Gate::service( '<blockquote>No frame</blockquote>' ) );
	}

	public function test_a_large_inline_script_does_not_let_a_tracker_through(): void {
		$html = '<script>var big = "' . str_repeat( 'x', 2000000 ) . '";</script><script src="https://stats.example.test/s.js"></script>';

		$this->assertStringEndsWith( '<script type="text/plain" data-silvertrail="stats" src="https://stats.example.test/s.js"></script>', Gate::html( $html, 'light' ) );
	}

	public function test_an_unclosed_script_ends_the_page_unchanged(): void {
		$html = '<p>x</p><script src="https://stats.example.test/s.js">';

		$this->assertSame( '<p>x</p><script type="text/plain" data-silvertrail="stats" src="https://stats.example.test/s.js">', Gate::html( $html, 'light' ) );
	}

	public function test_an_embed_waits_in_its_placeholder_with_its_size(): void {
		$html = Gate::html( '<p>Video</p><iframe width="560" height="315" src="https://www.youtube-nocookie.com/embed/x"></iframe>', 'dark' );

		$this->assertStringStartsWith( '<p>Video</p>', $html );
		$this->assertStringContainsString( '<div style="--silvertrail-embed-width:560px;--silvertrail-embed-height:315px;--silvertrail-embed-ratio:auto" class="silvertrail-embed" data-silvertrail-embed="youtube" data-silvertrail-appearance="dark">', $html );
		$this->assertStringContainsString( '<template><iframe data-silvertrail-wrapped width="560"', $html );
		$this->assertStringContainsString( 'This content comes from YouTube.', $html );
		$this->assertSame( $html, Gate::html( $html, 'dark' ), 'A second pass changes nothing.' );
	}

	public function test_code_adds_buttons_to_the_placeholder(): void {
		$this->host->filters['silvertrail_embed_actions'][] = static fn( array $actions, string $service ): array => array(
			array(
				'label' => 'All media',
				'grant' => array( 'external-media' ),
			),
		);

		$html = Gate::html( '<iframe src="https://vimeo.com/1"></iframe>', 'light' );

		$this->assertStringContainsString( 'data-silvertrail-grant="youtube vimeo google-maps">All media</button>', $html );
	}
}
