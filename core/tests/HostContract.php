<?php

declare(strict_types=1);

namespace Silvertrail\Core\Tests;

use RuntimeException;
use Silvertrail\Core\Core;
use Silvertrail\Core\Host;
use Silvertrail\Core\Settings;

/**
 * What every host must do, the same on each CMS. A test case for a host uses this trait and
 * fills in how its CMS registers a filter, carries a cookie or keeps a file.
 */
trait HostContract {

	abstract protected function contract_host(): Host;

	/**
	 * @param non-empty-string $hook
	 * @param callable(mixed, mixed...): mixed $callback
	 */
	abstract protected function add_contract_filter( string $hook, callable $callback ): void;

	/**
	 * @param non-empty-string $hook
	 */
	abstract protected function add_contract_action( string $hook, callable $callback ): void;

	abstract protected function set_contract_request( string $cookie, string $value, string $header, string $header_value ): void;

	/**
	 * Puts a file where the host looks for the site's own copies, and returns its path.
	 */
	abstract protected function add_contract_file( string $name, string $contents ): string;

	abstract protected function expect_contract_wrong( string $source ): void;

	abstract protected function assert_contract_wrong( string $source, string $message ): void;

	public function test_contract_a_filter_gets_the_value_and_the_arguments(): void {
		$this->add_contract_filter( 'silvertrail_translation', static fn( mixed $value, mixed $locale ): string => $value . '|' . $locale );
		$host = $this->contract_host();

		$this->assertTrue( $host->has_filter( 'silvertrail_translation' ) );
		$this->assertFalse( $host->has_filter( 'silvertrail_texts' ) );
		$this->assertSame( 'file.json|de', $host->filter( 'silvertrail_translation', 'file.json', 'de' ) );
		$this->assertSame( array( 'kept' ), $host->filter( 'silvertrail_texts', array( 'kept' ) ) );
	}

	public function test_contract_an_action_runs_its_callbacks_with_its_arguments(): void {
		$ran = array();
		$this->add_contract_action(
			'silvertrail_register',
			static function () use ( &$ran ): void {
				$ran[] = 'registered';
			}
		);
		$this->add_contract_action(
			'silvertrail_recorded',
			static function ( array $record ) use ( &$ran ): void {
				$ran[] = $record['source'];
			}
		);
		$host = $this->contract_host();
		$host->action( 'silvertrail_register' );
		$host->action( 'silvertrail_recorded', array( 'source' => 'banner' ) );

		$this->assertSame( array( 'registered', 'banner' ), $ran );
		$this->assertTrue( $host->has_filter( 'silvertrail_recorded' ), 'An action counts as something listening.' );
	}

	public function test_contract_keeps_what_core_saves_and_settings_are_an_array(): void {
		$host = $this->contract_host();

		$this->assertIsArray( $host->option( Settings::OPTION, array() ) );
		$this->assertSame( 'fallback', $host->option( 'silvertrail_contract', 'fallback' ) );
		$host->save(
			'silvertrail_contract',
			array(
				'hash' => 'abc',
				'n'    => 3,
			),
			false
		);
		$this->assertSame(
			array(
				'hash' => 'abc',
				'n'    => 3,
			),
			$this->contract_host()->option( 'silvertrail_contract' ),
			'A new request finds what an earlier one saved.'
		);
		$this->assertGreaterThanOrEqual( 0, $host->min_revision() );
		$this->assertSame( array(), array_diff( array_keys( $host->config() ), array( 'settings', 'texts', 'design', 'groups', 'services' ) ), 'Core reads only these parts of a config.' );

		list( $tokens, $colours ) = $host->design();
		$this->assertContainsOnly( 'string', $tokens );
		$this->assertSame( array(), array_diff( array_keys( $colours ), array( 'background', 'text', 'accent', 'on-accent' ) ), 'The resolved colours are only these four.' );
	}

	public function test_contract_text_without_a_translation_comes_back_as_it_is(): void {
		$host = $this->contract_host();

		$this->assertSame( 'No such text, contract', $host->translate( 'No such text, contract' ) );
		$this->assertSame( '%d thing', $host->translate_plural( '%d thing', '%d things', 1 ) );
		$this->assertSame( '%d things', $host->translate_plural( '%d thing', '%d things', 3 ) );
		$this->assertNotSame( '', $host->locale() );
	}

	public function test_contract_a_locale_switch_ends_with_the_callback_even_when_it_throws(): void {
		$host   = $this->contract_host();
		$before = $host->locale();

		$this->assertSame( 'done', $host->in_locale( $before, static fn(): string => 'done' ) );
		try {
			$host->in_locale(
				'de',
				static function (): void {
					throw new RuntimeException( 'contract' );
				}
			);
			$this->fail( 'The exception must reach the caller.' );
		} catch ( RuntimeException $exception ) {
			$this->assertSame( 'contract', $exception->getMessage() );
		}
		$this->assertSame( $before, $host->locale() );
	}

	public function test_contract_escaping(): void {
		$host = $this->contract_host();

		$this->assertSame( '&lt;b&gt; &amp; &quot;q&quot; &#039;a&#039;', $host->html( '<b> & "q" \'a\'' ) );
		$this->assertSame( 'a &amp; b &lt;', $host->html( 'a &amp; b <' ), 'An entity already in the text stays as it is.' );
		$this->assertSame( '&quot;&gt;&lt;script&gt;', $host->attr( '"><script>' ) );
		$this->assertSame( '', $host->url( 'javascript:alert(1)' ) );
		$this->assertSame( '', $host->url( " java\tscript:alert(1)" ) );
		$this->assertStringStartsWith( 'https://example.test/privacy', $host->url( 'https://example.test/privacy' ) );
		$this->assertSame( 'example.test', $host->url_part( 'https://example.test/a/b?c=1', PHP_URL_HOST ) );
		$this->assertSame( '/a/b', $host->url_part( 'https://example.test/a/b?c=1', PHP_URL_PATH ) );
		$this->assertNull( $host->url_part( 'https://example.test', PHP_URL_PATH ) );
	}

	public function test_contract_keeps_only_allowed_markup(): void {
		$clean = $this->contract_host()->kses(
			'<svg onload="steal()" viewBox="0 0 2 2"><path d="M0 0" onclick="x()"/><script>steal()</script></svg><a href="javascript:x()">link</a>',
			array(
				'svg'  => array( 'viewbox' => true ),
				'path' => array( 'd' => true ),
			)
		);

		$this->assertStringContainsString( 'd="M0 0"', $clean );
		$this->assertMatchesRegularExpression( '/viewbox="0 0 2 2"/i', $clean );
		$this->assertStringNotContainsString( 'onload', $clean );
		$this->assertStringNotContainsString( 'onclick', $clean );
		$this->assertStringNotContainsString( '<script', $clean );
		$this->assertStringNotContainsString( 'javascript:', $clean );
	}

	public function test_contract_reads_the_cookie_and_a_header_unchanged(): void {
		$this->set_contract_request( 'silvertrail_contract', '{"n":2,"c":["a"]}', 'Sec-GPC', '1' );
		$host = $this->contract_host();

		$this->assertSame( '{"n":2,"c":["a"]}', $host->cookie( 'silvertrail_contract' ) );
		$this->assertNull( $host->cookie( 'silvertrail_missing' ) );
		$this->assertSame( '1', $host->header( 'Sec-GPC' ) );
		$this->assertNull( $host->header( 'X-Silvertrail-Missing' ) );
	}

	public function test_contract_finds_the_sites_own_files_first_match_wins(): void {
		$path = $this->add_contract_file( 'texts.json', '{}' );
		$host = $this->contract_host();

		$this->assertSame( realpath( $path ), realpath( $host->file( array( 'texts-xx.json', 'texts.json' ) ) ) );
		$this->assertSame( '', $host->file( array( 'texts-missing.json' ) ) );
	}

	public function test_contract_renders_the_shared_embed_template(): void {
		$html = $this->contract_host()->render(
			'embed',
			array(
				'service' => 'contract',
				'name'    => 'Contract <Video>',
				'texts'   => array(
					'embed_text'     => 'From %s.',
					'embed_load'     => 'Load',
					'embed_remember' => 'Always %s',
				),
				'theme'   => 'dark',
				'actions' => array(),
			)
		);

		$this->assertStringContainsString( 'data-silvertrail-embed="contract"', $html );
		$this->assertStringContainsString( 'From Contract &lt;Video&gt;.', $html );
		$this->assertStringContainsString( '<template></template>', $html );
	}

	public function test_contract_reports_a_mistake_and_is_ready(): void {
		$host = $this->contract_host();
		$this->expect_contract_wrong( 'silvertrail_contract' );
		Core::wrong( 'silvertrail_contract', 'A contract mistake.' );

		$this->assertContains( array( 'silvertrail_contract', 'A contract mistake.' ), Core::problems() );
		$this->assert_contract_wrong( 'silvertrail_contract', 'A contract mistake.' );
		$this->assertTrue( $host->ready() );
		$this->assertSame( '', $host->cookie_suffix() );
		$this->assertStringNotContainsString( '://', $host->home_path(), 'A path, not a URL.' );
		$this->assertFalse( $host->scanning() );
	}
}
