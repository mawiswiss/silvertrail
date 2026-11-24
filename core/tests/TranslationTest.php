<?php

declare(strict_types=1);

namespace Silvertrail\Core\Tests;

use Silvertrail\Core\Config;
use Silvertrail\Core\Core;
use Silvertrail\Core\Presets;
use Silvertrail\Core\Texts;

/**
 * WordPress gets German from its language packs, a host with PhpHost from core/translations/de.php. Both start
 * from the same English strings in languages/silvertrail.pot, so the file must cover what visitors read and nothing stale.
 */
final class TranslationTest extends TestCase {

	private const SAME_IN_GERMAN = array( 'Cookies', 'Marketing' );

	public function test_german_covers_every_text_a_visitor_reads(): void {
		$english = $this->visible( 'en' );
		$german  = $this->visible( 'de' );

		foreach ( $english as $where => $text ) {
			if ( ! in_array( $text, self::SAME_IN_GERMAN, true ) ) {
				$this->assertNotSame( $text, $german[ $where ], "{$where} has no German in core/translations/de.php." );
			}
		}
	}

	public function test_every_german_string_still_has_its_english_source(): void {
		$pot = (string) file_get_contents( dirname( __DIR__, 2 ) . '/languages/silvertrail.pot' );

		foreach ( array_keys( require dirname( __DIR__ ) . '/translations/de.php' ) as $source ) {
			$this->assertMatchesRegularExpression( '/^msgid(_plural)? "' . preg_quote( addcslashes( (string) $source, '"\\' ), '/' ) . '"$/m', $pot, "\"{$source}\" is no longer a Silvertrail string." );
		}
	}

	/**
	 * Every string a visitor can read in the banner and on a placeholder, by where it shows.
	 *
	 * @return array<string, string>
	 */
	private function visible( string $locale ): array {
		$host = new PlainHost( sys_get_temp_dir(), $locale );
		Core::boot( $host );
		Core::reset();
		$values = array();
		foreach ( Texts::all() as $key => $text ) {
			$values[ "text {$key}" ] = $text;
		}
		foreach ( Config::get()['groups'] as $id => $group ) {
			$values[ "group {$id}" ]             = $group['name'];
			$values[ "group {$id} description" ] = $group['description'];
		}
		foreach ( Presets::all() as $id => $preset ) {
			$values[ "preset {$id}" ] = $preset['service']['purpose'];
		}
		$own                      = Config::get()['services']['silvertrail'];
		$values['own provider']   = $own['provider'];
		$values['own purpose']    = $own['purpose'];
		$values['own expiry']     = $own['expiry'];
		$values['one month']      = $host->translate_plural( '%d month', '%d months', 1 );
		$values['services count'] = $host->translate_plural( '%d service', '%d services', 2 );
		$values['one service']    = $host->translate_plural( '%d service', '%d services', 1 );
		return $values;
	}
}
