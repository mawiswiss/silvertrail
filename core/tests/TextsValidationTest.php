<?php

declare(strict_types=1);

namespace Silvertrail\Core\Tests;

use Silvertrail\Core\Settings;
use Silvertrail\Core\Texts;

final class TextsValidationTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Settings::reset();
		Texts::reset();
	}

	public function test_known_texts_are_kept(): void {
		list( $valid, $problems ) = Texts::validate( array( 'title' => 'Datenschutz', 'close' => 'Zu' ) );

		$this->assertSame( array( 'title' => 'Datenschutz', 'close' => 'Zu' ), $valid );
		$this->assertSame( array(), $problems );
	}

	public function test_unknown_keys_are_reported_and_dropped(): void {
		list( $valid, $problems ) = Texts::validate( array( 'colour' => 'Rot', 'title' => 'Hallo' ) );

		$this->assertSame( array( 'title' => 'Hallo' ), $valid );
		$this->assertSame( array( 'colour is not a Silvertrail text.' ), $problems );
	}

	public function test_non_strings_are_reported_and_dropped(): void {
		list( $valid, $problems ) = Texts::validate( array( 'title' => array( 'x' ), 'close' => 5, 'save' => null ) );

		$this->assertSame( array(), $valid );
		$this->assertSame( array( 'title must be a string.', 'close must be a string.', 'save must be a string.' ), $problems );
	}

	public function test_empty_strings_are_skipped_without_a_complaint(): void {
		list( $valid, $problems ) = Texts::validate( array( 'title' => '', 'close' => " \t\n", 'embed_text' => '' ) );

		$this->assertSame( array(), $valid );
		$this->assertSame( array(), $problems );
	}

	public function test_embed_texts_need_exactly_one_placeholder(): void {
		list( $valid, $problems ) = Texts::validate(
			array(
				'embed_text'     => 'Dieser Inhalt kommt von %s.',
				'embed_remember' => '%s immer erlauben',
			)
		);
		$this->assertCount( 2, $valid );
		$this->assertSame( array(), $problems );

		list( $valid, $problems ) = Texts::validate(
			array(
				'embed_text'     => 'Kein Platzhalter',
				'embed_remember' => '%s und %s',
			)
		);
		$this->assertSame( array(), $valid );
		$this->assertSame(
			array(
				'embed_text needs exactly one %s where the service name goes, and no other % sign.',
				'embed_remember needs exactly one %s where the service name goes, and no other % sign.',
			),
			$problems
		);
	}

	public function test_embed_texts_allow_no_other_percent_sign(): void {
		list( $valid, $problems ) = Texts::validate(
			array(
				'embed_text'     => '100% von %s',
				'embed_remember' => '%d mal %s',
			)
		);

		$this->assertSame( array(), $valid );
		$this->assertCount( 2, $problems );
	}

	public function test_a_numbered_placeholder_and_an_escaped_percent_sign_pass(): void {
		list( $valid, $problems ) = Texts::validate(
			array(
				'embed_text'     => '%1$s liefert 100%% Inhalt',
				'embed_remember' => '%s',
			)
		);

		$this->assertSame( array( 'embed_text', 'embed_remember' ), array_keys( $valid ) );
		$this->assertSame( array(), $problems );
	}

	public function test_other_texts_may_hold_percent_signs(): void {
		list( $valid, $problems ) = Texts::validate( array( 'intro' => '100% sicher %s' ) );

		$this->assertSame( array( 'intro' => '100% sicher %s' ), $valid );
		$this->assertSame( array(), $problems );
	}

	public function test_a_custom_text_applies_to_its_locale_only(): void {
		$this->host->options[ Settings::OPTION ] = array(
			'texts' => array(
				'de_DE' => array( 'accept_all' => 'Alles klar' ),
				'fr_FR' => array( 'accept_all' => 'Tout accepter' ),
			),
		);

		$this->assertSame( array( 'accept_all' => 'Alles klar' ), Texts::custom( 'de_DE' ) );
		$this->assertSame( array(), Texts::custom( 'it_IT' ) );
		$this->assertSame( 'Alles klar', Texts::all( 'de_DE' )['accept_all'] );
		$this->assertSame( 'Tout accepter', Texts::all( 'fr_FR' )['accept_all'] );
		$this->assertSame( 'Accept all', Texts::all( 'en_US' )['accept_all'] );
		$this->assertSame( 'Accept all', Texts::all()['accept_all'] );
	}

	public function test_a_custom_text_for_the_host_locale_is_used_without_naming_it(): void {
		$this->host->current_locale              = 'de_CH';
		$this->host->options[ Settings::OPTION ] = array( 'texts' => array( 'de_CH' => array( 'close' => 'Zue' ) ) );

		$this->assertSame( 'Zue', Texts::all()['close'] );
	}

	public function test_invalid_custom_texts_are_dropped_silently(): void {
		$this->host->options[ Settings::OPTION ] = array(
			'texts' => array(
				'de_DE' => array(
					'embed_text' => 'Kein Platzhalter',
					'colour'     => 'Rot',
					'close'      => 'Zu',
				),
			),
		);

		$this->assertSame( array( 'close' => 'Zu' ), Texts::custom( 'de_DE' ) );
		$this->assertSame( 'Zu', Texts::all( 'de_DE' )['close'] );
		$this->assertStringContainsString( '%s', Texts::all( 'de_DE' )['embed_text'] );
	}

	public function test_a_custom_text_beats_the_translation(): void {
		$this->host->translations['de_DE']       = array( 'Close' => 'Schliessen' );
		$this->host->options[ Settings::OPTION ] = array( 'texts' => array( 'de_DE' => array( 'close' => 'Zu' ) ) );

		$this->assertSame( 'Zu', Texts::all( 'de_DE' )['close'] );
		$this->assertSame( 'Schliessen', Texts::base( 'de_DE' )['close'] );
	}

	public function test_a_malformed_texts_setting_is_ignored(): void {
		$this->host->options[ Settings::OPTION ] = array( 'texts' => 'nope' );

		$this->assertSame( array(), Texts::custom( 'de_DE' ) );
	}
}
