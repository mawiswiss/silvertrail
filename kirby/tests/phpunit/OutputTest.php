<?php

declare(strict_types=1);

namespace Silvertrail\Kirby\Tests;

use Silvertrail\Kirby\Output;

final class OutputTest extends TestCase {

	private const PAGE = '<!doctype html><html><head><meta charset="utf-8"><title>T</title><script src="https://www.googletagmanager.com/gtag/js?id=G-X"></script></head><body><iframe src="https://www.youtube.com/embed/x"></iframe></body></html>';

	public function test_a_page_is_gated_and_gets_the_banner_the_config_and_the_tags(): void {
		$this->app( array( 'options' => array( 'mawiswiss.silvertrail' => array( 'services' => array( 'google-analytics' => array( 'tag_id' => 'G-TEST1' ) ) ) ) ) );

		$html = $this->output( self::PAGE );

		$this->assertStringContainsString( '<script type="text/plain" data-silvertrail="google-analytics" src="https://www.googletagmanager.com/gtag/js?id=G-X">', $html );
		$this->assertStringContainsString( 'data-silvertrail-embed="youtube"', $html );
		$this->assertStringContainsString( 'window.silvertrailConfig = {"n":1,', $html );
		$this->assertStringContainsString( 'id="silvertrail-google-analytics-0" src="https://www.googletagmanager.com/gtag/js?id=G-TEST1"', $html );
		$this->assertMatchesRegularExpression( '#<meta charset="utf-8"><title>T</title><script id="silvertrail-consent-mode">#', $html, 'Consent Mode comes before the first script, after the charset.' );
		$this->assertMatchesRegularExpression( '#<dialog\s+id="silvertrail-banner".*</dialog>\s*</body>#s', $html );
	}

	public function test_a_fragment_is_gated_without_a_banner(): void {
		$this->app();

		$html = $this->output( '<section><iframe src="https://vimeo.com/1"></iframe></section>' );

		$this->assertStringContainsString( 'data-silvertrail-embed="vimeo"', $html );
		$this->assertStringNotContainsString( 'silvertrail-banner', $html );
		$this->assertStringNotContainsString( 'silvertrailConfig', $html );
	}

	public function test_a_page_without_end_tags_still_gets_everything(): void {
		$this->app();

		$html = $this->output( '<!doctype html><html><meta charset="utf-8"><title>T</title><h1>Hi</h1>' );

		$this->assertStringContainsString( 'silvertrailConfig', $html );
		$this->assertStringEndsWith( "</dialog>\n", $html );
	}

	public function test_switched_off_leaves_the_page_alone(): void {
		$this->app( array( 'options' => array( 'mawiswiss.silvertrail' => array( 'enabled' => false ) ) ) );

		$this->assertSame( self::PAGE, $this->output( self::PAGE ) );
	}

	public function test_a_kirby_hook_adds_buttons_to_the_placeholder(): void {
		$this->app(
			array(
				'hooks' => array(
					'silvertrail.embedActions' => function ( array $actions, string $service ): array {
						$actions[] = array(
							'label' => 'All media for ' . $service,
							'grant' => array( 'external-media' ),
						);
						return $actions;
					},
				),
			)
		);

		$this->assertStringContainsString( '>All media for youtube</button>', $this->output( self::PAGE ) );
	}

	public function test_the_floating_button_follows_its_setting(): void {
		$this->app( array( 'options' => array( 'mawiswiss.silvertrail' => array( 'floating_button' => 'always', 'floating_position' => 'right' ) ) ) );

		$html = $this->output( self::PAGE );

		$this->assertStringContainsString( 'class="silvertrail-reopen silvertrail-reopen--right has-background has-text-color"', $html );
		$this->assertStringContainsString( 'data-silvertrail-reopen="always"', $html );
		$this->assertStringContainsString( '<path fill="currentColor"', $html );
	}

	private function output( string $html ): string {
		return ( new Output( kirby(), $this->host() ) )->page( $html );
	}
}
