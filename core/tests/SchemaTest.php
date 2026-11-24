<?php

declare(strict_types=1);

namespace Silvertrail\Core\Tests;

use ReflectionClassConstant;
use Silvertrail\Core\Config;
use Silvertrail\Core\Design;
use Silvertrail\Core\Schema;
use Silvertrail\Core\Settings;
use Silvertrail\Core\Texts;

final class SchemaTest extends TestCase {

	public function test_every_setting_a_file_sets_has_its_values_its_range_and_its_default(): void {
		$properties = Schema::config()['properties'];

		foreach ( array_diff_key( Settings::defaults(), array_flip( array( 'presets', 'texts', 'imprint_page' ) ) ) as $key => $default ) {
			$this->assertArrayHasKey( $key, $properties );
			$this->assertSame( $default, $properties[ $key ]['default'], "{$key} has the default core uses." );
		}
		$this->assertArrayNotHasKey( 'imprint_page', $properties );
		$this->assertSame( Settings::CHOICES['layout'], $properties['layout']['enum'] );
		$this->assertSame( Settings::CHOICES['floating_button'], $properties['floating_button']['enum'] );
		$this->assertSame( Settings::RANGES['expiry_months'], array( $properties['expiry_months']['minimum'], $properties['expiry_months']['maximum'] ) );
		$this->assertSame( array( 'boolean', 'null' ), $properties['require_choice']['type'] );
		$this->assertSame( 'boolean', $properties['gpc']['type'] );
		$this->assertSame( 'string', $properties['webmcp_tokens']['items']['type'] );
	}

	public function test_services_take_the_keys_core_knows_and_a_preset_checks_its_tag_id(): void {
		$services = Schema::config()['properties']['services'];
		$keys     = ( new ReflectionClassConstant( Config::class, 'KEYS' ) )->getValue();

		$this->assertSame( $keys['service'], array_keys( $services['additionalProperties']['properties'] ) );
		$this->assertSame( array( 'group' ), $services['additionalProperties']['required'], 'A service of its own needs a group.' );
		$this->assertArrayNotHasKey( 'required', $services['properties']['youtube'], 'A preset has its group.' );
		$this->assertSame( '^G-[A-Z0-9]+$', $services['properties']['google-analytics']['properties']['tag_id']['pattern'] );
		$this->assertSame( '^[a-z0-9][a-z0-9_-]*$', $services['propertyNames']['pattern'] );
		$this->assertSame( $keys['group'], array_keys( Schema::config()['properties']['groups']['additionalProperties']['properties'] ) );
	}

	public function test_design_takes_the_tokens_and_texts_every_text_with_its_english_default(): void {
		$this->host->current_locale = 'de_DE';
		$this->host->translations   = array( 'de_DE' => array( 'Accept all' => 'Alle akzeptieren' ) );
		$properties                 = Schema::config()['properties'];

		$this->assertSame( Design::TOKENS, array_keys( $properties['design']['properties'] ) );
		$texts = $properties['texts']['additionalProperties']['properties'];
		$this->assertSame( array_keys( Texts::defaults() ), array_keys( $texts ) );
		$this->assertSame( 'Accept all', $texts['accept_all']['default'] );
		$this->assertSame( 'de_DE', $this->host->locale() );
	}

	public function test_a_host_adds_its_own_keys_and_no_other_key_is_allowed(): void {
		$schema = Schema::config( array( 'privacy' => array( 'type' => 'string' ) ) );

		$this->assertSame( Schema::DRAFT, $schema['$schema'] );
		$this->assertSame( array( 'type' => 'string' ), $schema['properties']['privacy'] );
		$this->assertFalse( $schema['additionalProperties'] );
	}
}
