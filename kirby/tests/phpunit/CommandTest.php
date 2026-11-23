<?php

declare(strict_types=1);

namespace Silvertrail\Kirby\Tests;

/**
 * Runs the plugin's commands with a console that writes down what it was told.
 */
final class CommandTest extends TestCase {

	/** @var list<array{0: string, 1: string}> */
	private array $said = array();

	/** @var list<list<array<string, string>>> */
	private array $tables = array();

	public function test_validate_names_each_mistake_and_ends_with_the_licence(): void {
		$this->app(
			array(
				'options' => array(
					'mawiswiss.silvertrail' => array(
						'services' => array(
							'google-analytics' => array(
								'tag_id' => 'UA-1',
								'colour' => 'red',
							),
						),
					),
				),
			)
		);

		$this->run_command( 'silvertrail:validate' );

		$this->assertSame( array( 'error', 'error', 'out' ), array_column( $this->said, 0 ) );
		$this->assertStringContainsString( 'unknown keys: colour', $this->said[0][1] );
		$this->assertStringContainsString( 'Silvertrail is free.', $this->said[2][1] );
	}

	public function test_validate_says_when_the_config_is_fine(): void {
		$this->app();

		$this->run_command( 'silvertrail:validate' );

		$this->assertSame( array( 'success', 'The config is fine. Silvertrail knows 4 services.' ), $this->said[0] );
	}

	public function test_settings_say_where_each_value_comes_from(): void {
		$this->app(
			array(
				'site'    => array( 'content' => array( 'silvertrail_layout' => 'box' ) ),
				'options' => array( 'mawiswiss.silvertrail' => array( 'trail' => false ) ),
			)
		);

		$this->run_command( 'silvertrail:settings' );

		$rows = array_column( $this->tables[0], null, 'key' );
		$this->assertSame( array( 'key' => 'layout', 'value' => '"box"', 'source' => 'panel' ), $rows['layout'] );
		$this->assertSame( 'code', $rows['trail']['source'] );
		$this->assertSame( 'default', $rows['gpc']['source'] );
	}

	public function test_services_list_each_service_with_its_hosts(): void {
		$this->app();

		$this->run_command( 'silvertrail:services' );

		$rows = array_column( $this->tables[0], null, 'id' );
		$this->assertSame( 'not needed', $rows['silvertrail']['consent'] );
		$this->assertSame( 'youtube.com youtube-nocookie.com youtu.be ytimg.com', $rows['youtube']['hosts'] );
	}

	public function test_ask_again_raises_the_revision_and_empties_the_page_cache(): void {
		$app = $this->app( array( 'options' => array( 'cache' => array( 'pages' => array( 'active' => true ) ) ) ) );
		$app->cache( 'pages' )->set( 'home', 'cached' );

		$this->run_command( 'silvertrail:ask-again' );

		$this->assertSame( array( 'success', 'Revision is now 2.' ), $this->said[0] );
		$this->assertNull( $app->cache( 'pages' )->get( 'home' ) );
	}

	public function test_records_export_to_a_file_or_say_they_are_off(): void {
		$this->app();
		$this->run_command( 'silvertrail:records' );
		$this->assertSame( array( 'error', 'Records are turned off.' ), $this->said[0] );

		$this->said = array();
		$this->app( array( 'options' => array( 'mawiswiss.silvertrail' => array( 'records' => true ) ) ) );
		$this->run_command(
			'silvertrail:records',
			array(
				'action' => 'export',
				'file'   => $this->root . '/records.csv',
			)
		);
		$this->assertSame( array( 'success', 'Exported 0 records to ' . $this->root . '/records.csv.' ), $this->said[0] );
		$this->assertSame( "consent_id,revision,choices,source,created_at\n", file_get_contents( $this->root . '/records.csv' ) );
	}

	public function test_the_html_check_names_what_pages_load_from_other_hosts(): void {
		mkdir( $this->root . '/site/templates', 0777, true );
		file_put_contents(
			$this->root . '/site/templates/default.php',
			'<!doctype html><html><head><script src="https://cdn.example.test/x.js"></script></head><body><iframe src="https://www.youtube.com/embed/x"></iframe><img src="/own.png"></body></html>'
		);
		$this->app(
			array(
				'site' => array(
					'children' => array(
						array(
							'slug'     => 'home',
							'template' => 'default',
						),
						array(
							'slug'     => 'about',
							'template' => 'default',
							'num'      => 1,
						),
						array(
							'slug'     => 'draft-like',
							'template' => 'default',
						),
					),
				),
			)
		);

		$this->run_command( 'silvertrail:html-check' );

		$said = array_column( $this->said, 1 );
		$this->assertSame( 'home: 1 from other hosts', $said[0] );
		$this->assertSame( '  script from cdn.example.test, listed by no service', $said[1] );
		$this->assertSame( 'about: 1 from other hosts', $said[2], 'Listed pages are checked, unlisted ones are not.' );
		$this->assertStringStartsWith( 'This reads the HTML only', $said[4] );
		$this->assertNotContains( 'success', array_column( $this->said, 0 ) );
	}

	/**
	 * @param array<string, mixed> $args
	 */
	protected function run_command( string $name, array $args = array() ): void {
		$command = kirby()->extension( 'commands', $name );
		$this->assertIsArray( $command, "The plugin registers {$name}." );
		$said   = &$this->said;
		$tables = &$this->tables;
		$cli    = new class( $said, $tables, $args ) {
			/**
			 * @param list<array{0: string, 1: string}>  $said
			 * @param list<list<array<string, string>>> $tables
			 * @param array<string, mixed>               $args
			 */
			public function __construct( private array &$said, private array &$tables, private array $args ) {
			}

			/**
			 * @param list<array<string, string>> $rows
			 */
			public function table( array $rows ): static {
				$this->tables[] = $rows;
				return $this;
			}

			public function __call( string $method, array $arguments ): mixed {
				if ( 'arg' === $method ) {
					return $this->args[ $arguments[0] ] ?? null;
				}
				if ( 'kirby' === $method ) {
					return kirby();
				}
				$this->said[] = array( $method, (string) ( $arguments[0] ?? '' ) );
				return $this;
			}
		};
		$command['command']( $cli );
	}
}
