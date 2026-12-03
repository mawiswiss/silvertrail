<?php

declare(strict_types=1);

namespace Silvertrail\Kirby\Tests;

use Kirby\Api\Controller\Changes;
use Kirby\Cms\Blueprint;
use Kirby\Exception\PermissionException;
use Kirby\Form\Form;
use Silvertrail\Core\Config;
use Silvertrail\Core\Settings;
use Silvertrail\Core\Texts;

final class PanelTest extends TestCase {

	public function test_what_editors_save_becomes_the_stored_settings(): void {
		$this->app(
			array(
				'site' => array(
					'content' => array(
						'silvertrail_layout'              => 'box',
						'silvertrail_require_choice'      => 'yes',
						'silvertrail_records'             => 'false',
						'silvertrail_trail'               => 'false',
						'silvertrail_expiry_months'       => '3',
						'silvertrail_google_analytics'    => 'G-PANEL1',
						'silvertrail_google_ads'          => 'false',
						'silvertrail_youtube'             => 'false',
						'silvertrail_texts'               => "accept_all: Sure\nintro: ''\n",
					),
				),
			)
		);

		$this->assertSame( 'box', Settings::get( 'layout' ) );
		$this->assertSame( 'admin', Settings::source( 'layout' ) );
		$this->assertTrue( Settings::get( 'require_choice' ) );
		$this->assertFalse( Settings::get( 'records' ), 'A toggle saved as false is false.' );
		$this->assertFalse( Settings::get( 'trail' ) );
		$this->assertSame( 3, Settings::get( 'expiry_months' ) );
		$this->assertSame( 'default', Settings::source( 'gpc' ), 'A field nobody saved keeps its default.' );

		$services = Config::get()['services'];
		$this->assertSame( 'G-PANEL1', $services['google-analytics']['tag_id'] );
		$this->assertArrayNotHasKey( 'google-ads', $services, 'Anything but a valid ID leaves a tracker off.' );
		$this->assertArrayNotHasKey( 'youtube', $services );
		$this->assertArrayHasKey( 'vimeo', $services );

		$this->assertSame( 'Sure', Texts::all()['accept_all'] );
		$this->assertSame( Texts::defaults()['intro'], Texts::all()['intro'], 'An empty text keeps the default.' );
	}

	public function test_the_config_wins_and_locks_its_fields(): void {
		$this->app(
			array(
				'site'    => array(
					'content' => array(
						'silvertrail_layout'           => 'box',
						'silvertrail_google_analytics' => 'G-PANEL1',
						'silvertrail_texts'            => "accept_all: From the Panel\n",
					),
				),
				'options' => array(
					'mawiswiss.silvertrail' => array(
						'layout'   => 'bar',
						'services' => array( 'google-analytics' => array( 'tag_id' => 'G-CODE1' ) ),
						'texts'    => array( 'en' => array( 'accept_all' => 'From the config' ) ),
					),
				),
			)
		);

		$this->assertSame( 'bar', Settings::get( 'layout' ) );
		$this->assertSame( 'code', Settings::source( 'layout' ) );
		$this->assertSame( 'G-CODE1', Config::get()['services']['google-analytics']['tag_id'] );
		$this->assertSame( 'From the config', Texts::all()['accept_all'] );

		$fields = self::fields();
		$this->assertTrue( $fields['silvertrail_layout']['disabled'] ?? false );
		$this->assertSame( 'bar', $fields['silvertrail_layout']['shown'] );
		$this->assertTrue( $fields['silvertrail_google_analytics']['disabled'] );
		$this->assertSame( 'G-CODE1', $fields['silvertrail_google_analytics']['shown'] );
		$this->assertFalse( $fields['silvertrail_youtube']['disabled'] );
		$this->assertArrayNotHasKey( 'disabled', $fields['silvertrail_bar_position'] );
		$this->assertSame( 'toggles', $fields['silvertrail_bar_position']['type'], 'A field the config leaves alone stays a plain Kirby field.' );
	}

	public function test_a_locked_field_shows_the_code_value_and_keeps_the_stored_one(): void {
		$app = $this->app(
			array(
				'blueprints' => array( 'site' => array( 'tabs' => array( 'silvertrail' => array( 'extends' => 'silvertrail/tab' ) ) ) ),
				'site'       => array(
					'content' => array(
						'silvertrail_layout'           => 'box',
						'silvertrail_google_analytics' => 'G-PANEL1',
						'silvertrail_vimeo'            => 'false',
					),
				),
				'options' => array(
					'mawiswiss.silvertrail' => array(
						'layout'   => 'bar',
						'revision' => 4,
						'services' => array(
							'google-analytics' => array( 'tag_id' => 'G-CODE1' ),
							'openstreetmap'    => array(
								'group' => 'external-media',
								'name'  => 'OpenStreetMap',
								'hosts' => array( 'openstreetmap.org' ),
							),
							'hubspot'          => array(
								'group' => 'marketing',
								'name'  => 'HubSpot',
								'hosts' => array( 'js.hs-scripts.com' ),
							),
						),
					),
				),
			)
		);

		$shown = $app->site()->panel()->versions()['latest'];
		$this->assertSame( 'bar', $shown['silvertrail_layout'] );
		$this->assertSame( 'G-CODE1', $shown['silvertrail_google_analytics'] );
		$this->assertSame( 4, self::fields()['silvertrail_revision']['revision'], 'The tab shows the live revision.' );
		$this->assertTrue( $shown['silvertrail_youtube'], 'An embed nobody saved shows that it is on.' );
		$this->assertFalse( $shown['silvertrail_vimeo'] );
		$this->assertTrue( $shown['silvertrail_openstreetmap'], 'An embed from code is listed with the presets.' );
		$this->assertTrue( self::fields()['silvertrail_openstreetmap']['disabled'] );
		$this->assertArrayNotHasKey( 'silvertrail_hubspot', self::fields(), 'A service of another group is no embed.' );

		$app->impersonate( 'kirby', static fn() => Changes::publish( $app->site(), array( 'silvertrail_layout' => 'modal' ) ) );
		$content = $app->site()->content();
		$this->assertSame( 'box', $content->get( 'silvertrail_layout' )->value(), 'Saving neither takes the edit nor writes the code value.' );
		$this->assertSame( 'G-PANEL1', $content->get( 'silvertrail_google_analytics' )->value() );
	}

	public function test_the_panel_builds_every_field_of_the_tab(): void {
		$app = $this->app(
			array(
				'blueprints' => array( 'site' => array( 'tabs' => array( 'silvertrail' => array( 'extends' => 'silvertrail/tab' ) ) ) ),
				'options'    => array(
					'mawiswiss.silvertrail' => array(
						'layout'        => 'bar',
						'expiry_months' => 6,
						'services'      => array(
							'google-analytics' => array( 'tag_id' => 'G-CODE1' ),
							'youtube'          => false,
						),
					),
				),
			)
		);

		$built = Form::for( $app->site() )->fields();
		$types = array();
		foreach ( self::fields() as $name => $field ) {
			if ( str_starts_with( $field['type'], 'silvertrail-' ) ) {
				$types[ $field['type'] ] = true;
				$this->assertSame( $field['type'], $built->get( $name )?->toArray()['type'], "Kirby builds {$name} as it is." );
			}
		}
		$this->assertCount( 5, $types, 'The tab uses every field type of the plugin.' );
	}

	public function test_settings_and_presets_from_hooks_are_locked_too(): void {
		$this->app(
			array(
				'hooks' => array(
					'silvertrail.settings' => function ( array $settings ): array {
						return array( 'layout' => 'box' ) + $settings;
					},
					'silvertrail.register' => function (): void {
						Config::register_service( 'meta-pixel', array( 'tag_id' => '123' ) );
					},
					'silvertrail.config'   => function ( array $config ): array {
						unset( $config['services']['vimeo'] );
						return $config;
					},
				),
			)
		);

		$fields = self::fields();
		$this->assertTrue( $fields['silvertrail_layout']['disabled'] ?? false );
		$this->assertTrue( $fields['silvertrail_meta_pixel']['disabled'] );
		$this->assertTrue( $fields['silvertrail_vimeo']['disabled'], 'A preset code removes is locked as well.' );
		$this->assertFalse( $fields['silvertrail_vimeo']['shown'] );
		$this->assertSame( 'box', $fields['silvertrail_layout']['shown'] );
		$this->assertFalse( $fields['silvertrail_youtube']['disabled'] );
		$this->assertArrayNotHasKey( 'disabled', $fields['silvertrail_appearance'] );
	}

	public function test_settings_come_from_the_default_language_and_texts_from_each(): void {
		$this->app(
			array(
				'languages' => array(
					array(
						'code'    => 'en',
						'default' => true,
					),
					array( 'code' => 'de' ),
				),
				'site'      => array(
					'translations' => array(
						array(
							'code'    => 'en',
							'content' => array(
								'silvertrail_layout' => 'box',
								'silvertrail_texts'  => "accept_all: Yes please\n",
							),
						),
						array(
							'code'    => 'de',
							'content' => array(
								'silvertrail_layout' => 'bar',
								'silvertrail_texts'  => "accept_all: Ja bitte\n",
							),
						),
					),
				),
			)
		);

		$this->assertSame( 'box', Settings::get( 'layout' ), 'An untranslated setting reads the default language.' );
		$this->assertSame( 'Yes please', Texts::all( 'en' )['accept_all'] );
		$this->assertSame( 'Ja bitte', Texts::all( 'de' )['accept_all'] );
		$this->assertSame( 'Auswahl speichern', Texts::all( 'de' )['save'], 'German defaults fill what the Panel leaves empty.' );
	}

	public function test_pages_come_from_the_panel_unless_the_config_sets_them(): void {
		$this->app(
			array(
				'site' => array(
					'children' => array(
						array( 'slug' => 'privacy' ),
						array( 'slug' => 'imprint' ),
					),
					'content'  => array(
						'silvertrail_privacy' => '- privacy',
						'silvertrail_imprint' => '- imprint',
					),
				),
			)
		);
		$this->assertSame( 'http://127.0.0.1:8895/privacy', $this->host()->privacy_url() );
		$this->assertSame( 'http://127.0.0.1:8895/imprint', $this->host()->imprint_url() );

		$this->app( array( 'options' => array( 'mawiswiss.silvertrail' => array( 'privacy' => 'https://example.test/privacy' ) ) ) );
		$this->assertSame( 'https://example.test/privacy', $this->host()->privacy_url() );
	}

	public function test_ask_everyone_again_in_the_panel_needs_the_right_to_update_the_site(): void {
		$app    = $this->app(
			array(
				'users' => array(
					array(
						'email' => 'editor@example.test',
						'role'  => 'admin',
					),
				),
			)
		);
		$dialog = $app->extensions( 'areas' )['site'][0]()['dialogs']['silvertrail/ask-again'];

		$this->assertSame( 'k-text-dialog', $dialog['load']()['component'] );
		$this->assertSame( array( 'message' => 'Revision is now 2.' ), $app->impersonate( 'editor@example.test', $dialog['submit'] ) );

		$this->expectException( PermissionException::class );
		$app->impersonate( 'nobody', $dialog['submit'] );
	}

	public function test_the_status_lists_services_problems_and_the_licence(): void {
		$this->app(
			array(
				'options' => array(
					'mawiswiss.silvertrail' => array( 'services' => array( 'broken' => array( 'group' => 'nowhere' ) ) ),
				),
			)
		);

		$tab     = Blueprint::find( 'silvertrail/tab' );
		$reports = array_column( $tab['columns'][0]['sections']['silvertrail_overview']['reports'], null, 'label' );
		$fields  = self::fields();

		$this->assertSame( '4', $reports['Services']['value'] );
		$this->assertSame( '1 mistake', $reports['Config']['value'] );
		$this->assertSame( 'negative', $reports['Config']['theme'] );
		$this->assertSame( 'http://127.0.0.1:8895/silvertrail/leak-check', $reports['Leak check']['link'] );
		$this->assertStringContainsString( 'Skipped the service "broken"', $fields['silvertrail_problems']['text'] );
		$this->assertStringContainsString( '**External media**<br>YouTube, Vimeo, Google Maps', $fields['silvertrail_services_list']['text'] );
		$this->assertStringContainsString( 'Silvertrail is free.', $fields['silvertrail_licence']['text'] );
	}

	public function test_a_panel_save_empties_the_page_cache(): void {
		$app   = $this->app( array( 'options' => array( 'cache' => array( 'pages' => array( 'active' => true ) ) ) ) );
		$cache = $app->cache( 'pages' );
		$cache->set( 'home', 'cached' );

		$app->impersonate( 'kirby', static fn() => $app->site()->update( array( 'silvertrail_layout' => 'bar' ) ) );

		$this->assertNull( $cache->get( 'home' ) );
	}

	public function test_no_field_shows_or_hides_another(): void {
		$this->app();

		foreach ( self::fields() as $name => $field ) {
			$this->assertArrayNotHasKey( 'when', $field, "{$name} must not move other fields." );
		}
		$this->assertSame( 'text', self::fields()['silvertrail_meta_pixel']['type'], 'A tracker is one ID field.' );
	}

	public function test_the_tab_offers_the_values_and_ranges_core_knows(): void {
		$this->app();
		$fields = self::fields();

		foreach ( Settings::CHOICES as $key => $values ) {
			$this->assertSame( array_values( array_diff( $values, array( 'theme' ) ) ), array_column( $fields[ 'silvertrail_' . $key ]['options'], 'value' ), "{$key} offers core's values. The theme appearance is the empty field." );
		}
		foreach ( Settings::RANGES as $key => [ $min, $max ] ) {
			$this->assertSame( array( $min, $max ), array( $fields[ 'silvertrail_' . $key ]['min'], $fields[ 'silvertrail_' . $key ]['max'] ) );
		}
	}

	/**
	 * Every field of the tab, across its sections.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private static function fields(): array {
		$fields = array();
		foreach ( Blueprint::find( 'silvertrail/tab' )['columns'] as $column ) {
			foreach ( $column['sections'] as $section ) {
				$fields += $section['fields'] ?? array();
			}
		}
		return $fields;
	}
}
