<?php
/**
 * @package Silvertrail
 */

declare(strict_types=1);

namespace Silvertrail\Core;

use LogicException;

final class Core {

	public const LICENSE_URL = 'https://marcwieland.name/support/';

	private static ?Host $host = null;

	/** @var list<array{0: string, 1: string}> */
	private static array $problems = array();

	private static bool $quiet = false;

	public static function boot( Host $host ): void {
		self::$host = $host;
	}

	/**
	 * Forgets everything core built or noted on this request, for a host that serves many requests in one process.
	 */
	public static function reset(): void {
		Config::reset();
		Settings::reset();
		Texts::reset();
		self::$problems = array();
	}

	/**
	 * Notes a mistake in the site's setup and tells the host, unless a check is collecting quietly.
	 */
	public static function wrong( string $source, string $message ): void {
		self::$problems[] = array( $source, $message );
		if ( ! self::$quiet ) {
			self::host()->wrong( $source, $message );
		}
	}

	/**
	 * The mistakes noted on this request, as source and message.
	 *
	 * @return list<array{0: string, 1: string}>
	 */
	public static function problems(): array {
		return self::$problems;
	}

	/**
	 * Builds the settings, the services and the texts of each locale anew, and collects what is wrong in them
	 * without telling the host.
	 *
	 * @param array<string> $locales Repeats are checked once.
	 * @return array{services: int, problems: list<string>, notes: list<string>}
	 */
	public static function check( array $locales ): array {
		$before      = count( self::$problems );
		$services    = 0;
		$notes       = array();
		self::$quiet = true;
		try {
			Settings::reset();
			Settings::all();
			Config::rebuild();
			$services = count( Config::get()['services'] );
			Texts::reset();
			foreach ( array_values( array_unique( $locales ) ) as $locale ) {
				$translation = Texts::translation( $locale );
				if ( null !== $translation ) {
					$notes[] = sprintf( 'Texts for %s come from %s.', $locale, $translation['from'] );
				}
				Texts::all( $locale );
			}
		} finally {
			self::$quiet = false;
		}
		return array(
			'services' => $services,
			'problems' => array_column( array_slice( self::$problems, $before ), 1 ),
			'notes'    => $notes,
		);
	}

	public static function host(): Host {
		if ( null === self::$host ) {
			throw new LogicException( 'Call Silvertrail\Core\Core::boot() with a Host first.' );
		}
		return self::$host;
	}

	/**
	 * One part of the site's config file, such as its settings, or an empty array.
	 *
	 * @param 'settings'|'texts'|'design'|'groups'|'services' $part
	 * @return array<mixed>
	 */
	public static function configured( string $part ): array {
		$value = self::host()->config()[ $part ] ?? array();
		return is_array( $value ) ? $value : array();
	}

	/**
	 * The one sentence that asks for the honour licence, shown with LICENSE_URL.
	 */
	public static function license(): string {
		return __( 'Silvertrail is free. When you are paid to put it on a client’s site, consider supporting its development with a site license.', 'silvertrail' );
	}
}
