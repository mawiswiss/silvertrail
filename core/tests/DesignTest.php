<?php

declare(strict_types=1);

namespace Silvertrail\Core\Tests;

use Silvertrail\Core\Design;
use Silvertrail\Core\Settings;

final class DesignTest extends TestCase {

	public function test_the_sites_own_design_keeps_its_colours_in_its_own_appearance(): void {
		$this->theme( '#ffffff', '#222222', '#0055aa', '#ffffff' );

		$this->assertSame( 'light', Design::appearance() );
		$this->assertSame(
			array(
				'background' => 'var(--base)',
				'text'       => 'var(--contrast)',
				'accent'     => 'var(--accent)',
				'on-accent'  => 'var(--on-accent)',
				'radius'     => '4px',
			),
			Design::tokens()
		);
		$this->assertSame( '.silvertrail,.silvertrail-embed,.silvertrail-reopen{--silvertrail-background:var(--base);--silvertrail-text:var(--contrast);--silvertrail-accent:var(--accent);--silvertrail-on-accent:var(--on-accent);--silvertrail-radius:4px;color-scheme:light}', Design::css() );
	}

	public function test_the_other_appearance_puts_the_darkest_colour_behind_and_keeps_the_buttons_readable(): void {
		$this->theme( '#ffffff', '#222222', '#111111', '#ffffff' );
		$this->host->options[ Settings::OPTION ] = array( 'appearance' => 'dark' );

		$tokens = Design::tokens();

		$this->assertSame( 'var(--base)', $tokens['text'], 'The background is the first of the two whites.' );
		$this->assertSame( 'var(--accent)', $tokens['background'], '#111111 is the darkest colour.' );
		$this->assertSame( 'var(--on-accent)', $tokens['accent'], 'A dark accent on a dark background swaps with its text.' );
		$this->assertSame( 'var(--accent)', $tokens['on-accent'] );
		$this->assertStringContainsString( 'color-scheme:dark', Design::css() );
		$this->assertSame( $tokens, Design::theme( 'dark' ), 'Without a filter the tokens are the theme values.' );
	}

	public function test_a_dark_config_turns_light_with_the_lightest_colour_behind(): void {
		$this->host->config = array(
			'design'   => array(
				'background' => '#101820',
				'text'       => '#f5f5f5',
				'accent'     => '#ffcc00',
			),
			'settings' => array( 'appearance' => 'light' ),
		);

		$this->assertSame( 'dark', Design::scheme(), 'The config takes the place of a theme.' );
		$this->assertSame( '.silvertrail,.silvertrail-embed,.silvertrail-reopen{--silvertrail-background:#f5f5f5;--silvertrail-text:#111111;--silvertrail-accent:#111111;--silvertrail-on-accent:#ffcc00;color-scheme:light}', Design::css() );
	}

	public function test_grey_text_keeps_the_secondary_text_readable(): void {
		$this->host->config = array(
			'design' => array(
				'background' => '#f8f7f5',
				'text'       => '#5f5f5f',
			),
		);

		$this->assertSame( '#5f5f5f', Design::tokens()['muted'] );

		$this->host->config['design']['text'] = '#111111';
		$this->assertArrayNotHasKey( 'muted', Design::tokens() );
	}

	public function test_the_filter_wins_and_a_new_accent_gets_readable_text(): void {
		$this->theme( '#ffffff', '#222222', '#0055aa', '#ffffff' );
		$this->host->filters['silvertrail_design'][] = static fn( array $design, string $mode ): array => array(
			'accent'     => 'dark' === $mode ? '#ffcc00' : '#cc0000',
			'background' => 'red;}</style><script>',
		) + $design;

		$tokens = Design::tokens();

		$this->assertSame( '#cc0000', $tokens['accent'] );
		$this->assertSame( '#ffffff', $tokens['on-accent'] );
		$this->assertArrayNotHasKey( 'background', $tokens );
		$this->assertSame( '#111111', Design::tokens( 'dark' )['on-accent'] );
		$this->assertSame( 'light', Design::appearance(), 'The filter does not change the appearance.' );
	}

	public function test_a_site_without_a_design_keeps_the_built_in_look(): void {
		$this->assertSame( 'light', Design::appearance() );
		$this->assertSame( array(), Design::tokens( 'dark' ) );
		$this->assertSame( '', Design::css() );
	}

	private function theme( string $background, string $text, string $accent, string $on_accent ): void {
		$this->host->design = array(
			array(
				'background' => 'var(--base)',
				'text'       => 'var(--contrast)',
				'accent'     => 'var(--accent)',
				'on-accent'  => 'var(--on-accent)',
				'radius'     => '4px',
			),
			array(
				'background' => $background,
				'text'       => $text,
				'accent'     => $accent,
				'on-accent'  => $on_accent,
			),
		);
	}
}
