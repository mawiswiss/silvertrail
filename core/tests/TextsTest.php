<?php

declare(strict_types=1);

namespace Silvertrail\Core\Tests;

use Silvertrail\Core\Settings;
use Silvertrail\Core\Texts;

final class TextsTest extends TestCase {

	private string $file = '';

	protected function tearDown(): void {
		Texts::reset();
		Settings::reset();
		if ( '' !== $this->file ) {
			unlink( $this->file );
		}
		parent::tearDown();
	}

	public function test_texts_stack_from_translation_to_file_to_edits_to_filter(): void {
		$this->host->translations['de_DE'] = array(
			'Accept all'     => 'Alle akzeptieren',
			'Only essential' => 'Nur notwendige',
			'Choose'         => 'Auswählen',
		);
		$this->file                        = (string) tempnam( sys_get_temp_dir(), 'silvertrail' );
		file_put_contents( $this->file, (string) json_encode( array( 'reject_all' => 'Nur nötige' ) ) );
		$this->host->files['texts-de_DE.json']   = $this->file;
		$this->host->options[ Settings::OPTION ] = array( 'texts' => array( 'de_DE' => array( 'preferences' => 'Einstellen' ) ) );
		$this->host->filters['silvertrail_texts'][] = static fn( array $texts ): array => array( 'close' => 'Zu' ) + $texts;

		$texts = Texts::all( 'de_DE' );

		$this->assertSame( 'Alle akzeptieren', $texts['accept_all'] );
		$this->assertSame( 'Nur nötige', $texts['reject_all'] );
		$this->assertSame( 'Einstellen', $texts['preferences'] );
		$this->assertSame( 'Zu', $texts['close'] );
		$this->assertSame( 'en_US', $this->host->locale(), 'The host returns to its own locale.' );
		$this->assertSame( 'Accept all', Texts::all()['accept_all'] );
	}

	public function test_a_broken_translation_is_reported(): void {
		$this->host->filters['silvertrail_translation'][] = static fn(): array => array(
			'embed_text' => 'Kein Platzhalter',
			'colour'     => 'Rot',
		);

		$texts = Texts::all();

		$this->assertSame( 'This content comes from %s. Loading it tells them about your visit.', $texts['embed_text'] );
		$this->assertCount( 2, $this->host->wrong );
		$this->assertSame( Texts::class, $this->host->wrong[0][0] );
	}
}
