<?php

declare(strict_types=1);

namespace Silvertrail\Core\Tests;

use Silvertrail\Core\Config;
use Silvertrail\Core\Page;
use Silvertrail\Core\Settings;
use Silvertrail\Core\Texts;

final class PageTest extends TestCase {

	private const PAGE = '<!doctype html><html><head><meta charset="utf-8"><title>T</title><script src="https://www.googletagmanager.com/gtag/js?id=G-X"></script></head><body><iframe src="https://www.youtube.com/embed/x"></iframe></body></html>';

	protected function setUp(): void {
		parent::setUp();
		Config::reset();
		Settings::reset();
		Texts::reset();
	}

	public function test_a_page_is_gated_and_gets_the_banner_the_config_and_the_tags(): void {
		$this->site( array( 'services' => array( 'google-analytics' => array( 'tag_id' => 'G-TEST1' ) ) ) );

		$html = $this->page( self::PAGE );

		$this->assertStringContainsString( '<script type="text/plain" data-silvertrail="google-analytics" src="https://www.googletagmanager.com/gtag/js?id=G-X">', $html );
		$this->assertStringContainsString( 'data-silvertrail-embed="youtube"', $html );
		$this->assertStringContainsString( '<link rel="stylesheet" href="/assets/silvertrail.css">', $html );
		$this->assertStringContainsString( 'window.silvertrailConfig = {"n":1,', $html );
		$this->assertStringContainsString( '<script src="/assets/silvertrail.js" defer></script>', $html );
		$this->assertStringContainsString( 'id="silvertrail-google-analytics-0" src="https://www.googletagmanager.com/gtag/js?id=G-TEST1"', $html );
		$this->assertMatchesRegularExpression( '#<meta charset="utf-8"><title>T</title><script id="silvertrail-consent-mode">#', $html, 'Consent Mode comes before the first script, after the charset.' );
		$this->assertMatchesRegularExpression( '#<dialog\s+id="silvertrail-banner".*</dialog>\s*</body>#s', $html );
	}

	public function test_a_fragment_is_gated_without_a_banner(): void {
		$html = $this->page( '<section><iframe src="https://vimeo.com/1"></iframe></section>' );

		$this->assertStringContainsString( 'data-silvertrail-embed="vimeo"', $html );
		$this->assertStringNotContainsString( 'silvertrail-banner', $html );
		$this->assertStringNotContainsString( 'silvertrailConfig', $html );
	}

	public function test_a_page_without_end_tags_still_gets_everything(): void {
		$html = $this->page( '<!doctype html><html><meta charset="utf-8"><title>T</title><h1>Hi</h1>' );

		$this->assertStringContainsString( 'silvertrailConfig', $html );
		$this->assertStringEndsWith( "</dialog>\n", $html );
	}

	public function test_switched_off_leaves_the_page_alone(): void {
		$this->site( array( 'settings' => array( 'enabled' => false ) ) );

		$this->assertSame( self::PAGE, $this->page( self::PAGE ) );
	}

	public function test_the_floating_button_follows_its_setting(): void {
		$this->site(
			array(
				'settings' => array(
					'floating_button'   => 'always',
					'floating_position' => 'right',
				),
			)
		);

		$html = $this->page( self::PAGE );

		$this->assertStringContainsString( 'class="silvertrail-reopen silvertrail-reopen--right has-background has-text-color"', $html );
		$this->assertStringContainsString( 'data-silvertrail-reopen="always"', $html );
	}

	public function test_webmcp_loads_its_tools_and_prints_a_valid_trial_token(): void {
		$payload = (string) json_encode(
			array(
				'origin'  => 'https://example.test',
				'feature' => 'WebMCP',
				'expiry'  => time() + 86400,
			)
		);
		$token   = base64_encode( str_repeat( "\0", 65 ) . pack( 'N', strlen( $payload ) ) . $payload );
		$expired = base64_encode( str_repeat( "\0", 65 ) . pack( 'N', 40 ) . str_pad( '{"origin":"x","feature":"f","expiry":1}', 40 ) );
		$this->site( array( 'settings' => array( 'webmcp_tokens' => array( $token, $expired ) ) ) );

		$html = $this->page( self::PAGE );

		$this->assertSame( 1, substr_count( $html, 'http-equiv="origin-trial"' ) );
		$this->assertStringContainsString( 'content="' . $token . '"', $html );
		$this->assertStringContainsString( '"webmcp":"\\/assets\\/webmcp.js"', $html );
	}

	public function test_the_sites_own_stylesheet_comes_after_the_defaults(): void {
		$css = (string) tempnam( sys_get_temp_dir(), 'silvertrail' );
		file_put_contents( $css, '.silvertrail { content: "</style>"; }' );
		$this->host->files[ Page::CSS ] = $css;

		$html = $this->page( self::PAGE );
		unlink( $css );

		$this->assertStringContainsString( 'silvertrail.css"><style id="silvertrail-site">.silvertrail { content: "<\\/style>"; }</style>', $html );
	}

	public function test_records_go_to_the_hosts_address_only_while_someone_listens(): void {
		$this->assertStringContainsString( '"record":""', $this->page( self::PAGE ) );

		$this->site( array( 'settings' => array( 'records' => true ) ) );

		$this->assertStringContainsString( '"record":"\\/record"', $this->page( self::PAGE ) );
	}

	public function test_the_leak_check_scans_a_switched_off_site_and_records_nothing(): void {
		$this->site(
			array(
				'settings' => array(
					'enabled' => false,
					'records' => true,
				),
			)
		);
		$this->host->scan = true;

		$html = $this->page( self::PAGE );

		$this->assertStringContainsString( 'data-silvertrail-embed="youtube"', $html );
		$this->assertStringContainsString( '"record":"","recordIds":false', $html );
	}

	public function test_the_banner_links_the_imprint_the_host_gives(): void {
		$this->assertStringContainsString( 'href="/imprint"', $this->page( self::PAGE ) );
	}

	/**
	 * @param array<string, mixed> $config
	 */
	private function site( array $config ): void {
		Config::reset();
		Settings::reset();
		Texts::reset();
		$this->host->config = $config;
	}

	private function page( string $html ): string {
		return ( new Page( static fn( string $file ): string => '/assets/' . $file, '/record', '/imprint' ) )->html( $html );
	}
}
