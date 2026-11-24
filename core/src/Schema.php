<?php
/**
 * @package Silvertrail
 */

declare(strict_types=1);

namespace Silvertrail\Core;

/**
 * The JSON Schema of a config file, built from the rules core checks a config against.
 */
final class Schema {

	public const DRAFT = 'http://json-schema.org/draft-07/schema#';

	/**
	 * Settings a file does not set this way: presets come in as services, texts by language, and imprint_page is a WordPress page.
	 */
	private const NOT_IN_A_FILE = array( 'presets', 'texts', 'imprint_page' );

	private const STRINGS = array(
		'type'  => 'array',
		'items' => array( 'type' => 'string' ),
	);

	/**
	 * A host adds its own keys, such as where its privacy page is. Defaults and descriptions are English.
	 *
	 * @param array<string, array<string, mixed>> $own
	 * @return array<string, mixed>
	 */
	public static function config( array $own = array() ): array {
		return Core::host()->in_locale( 'en', static fn(): array => self::build( $own ) );
	}

	/**
	 * @param array<string, array<string, mixed>> $own
	 * @return array<string, mixed>
	 */
	private static function build( array $own ): array {
		$properties = array( '$schema' => array( 'type' => 'string' ) );
		foreach ( array_diff_key( Settings::defaults(), array_flip( self::NOT_IN_A_FILE ) ) as $key => $fallback ) {
			$properties[ $key ] = self::setting( $key, $fallback );
		}
		$texts = array();
		foreach ( Texts::defaults() as $key => $text ) {
			$texts[ $key ] = array(
				'type'    => 'string',
				'default' => $text,
			);
		}
		$properties += array(
			'services' => self::services(),
			'groups'   => self::by_id( self::group() ),
			'design'   => self::closed( array_fill_keys( Design::TOKENS, array( 'type' => 'string' ) ) ),
			'texts'    => array(
				'type'                 => 'object',
				'propertyNames'        => array( 'pattern' => '^[a-z]{2,3}([_-][A-Za-z0-9]+)*$' ),
				'additionalProperties' => self::closed( $texts ),
			),
		);
		return array(
			'$schema'              => self::DRAFT,
			'title'                => 'Silvertrail config',
			'type'                 => 'object',
			'properties'           => $properties + $own,
			'additionalProperties' => false,
		);
	}

	/**
	 * @return array<string, mixed>
	 */
	private static function setting( string $key, mixed $fallback ): array {
		$schema = match ( true ) {
			isset( Settings::CHOICES[ $key ] ) => array( 'enum' => Settings::CHOICES[ $key ] ),
			isset( Settings::RANGES[ $key ] )  => array(
				'type'    => 'integer',
				'minimum' => Settings::RANGES[ $key ][0],
				'maximum' => Settings::RANGES[ $key ][1],
			),
			'require_choice' === $key          => array( 'type' => array( 'boolean', 'null' ) ),
			is_bool( $fallback )                => array( 'type' => 'boolean' ),
			default                            => self::STRINGS,
		};
		return $schema + array( 'default' => $fallback );
	}

	/**
	 * A preset needs no group and checks its tag ID. Any other service needs a group.
	 *
	 * @return array<string, mixed>
	 */
	private static function services(): array {
		$presets = array();
		foreach ( Presets::all() as $id => $preset ) {
			$service = self::service();
			if ( isset( $preset['tag_id'] ) ) {
				$service['properties']['tag_id'] = array(
					'type'        => 'string',
					'pattern'     => $preset['tag_id']['pattern'],
					'description' => $preset['tag_id']['label'],
					'examples'    => array( $preset['tag_id']['example'] ),
				);
			}
			$presets[ $id ] = $service;
		}
		return self::by_id( array( 'required' => array( 'group' ) ) + self::service(), $presets );
	}

	/**
	 * @return array{type: 'object', properties: array<string, mixed>, additionalProperties: false}
	 */
	private static function service(): array {
		return self::closed(
			array(
				'group'       => array(
					'type'    => 'string',
					'pattern' => self::id(),
				),
				'name'        => array( 'type' => 'string' ),
				'provider'    => array( 'type' => 'string' ),
				'purpose'     => array( 'type' => 'string' ),
				'privacy_url' => array( 'type' => 'string' ),
				'cookies'     => array( 'type' => 'string' ),
				'expiry'      => array( 'type' => 'string' ),
				'hosts'       => self::STRINGS,
				'handles'     => self::STRINGS,
				'google'      => array(
					'type'  => 'array',
					'items' => array( 'enum' => Config::GOOGLE_TYPES ),
				),
				'consent'     => array( 'enum' => array( 'required', 'exempt' ) ),
				'tag_id'      => array( 'type' => 'string' ),
			)
		);
	}

	/**
	 * @return array<string, mixed>
	 */
	private static function group(): array {
		return self::closed(
			array(
				'name'        => array( 'type' => 'string' ),
				'description' => array( 'type' => 'string' ),
				'locked'      => array( 'type' => 'boolean' ),
				'consent_api' => array( 'enum' => Config::CONSENT_API ),
				'in_place'    => array( 'type' => 'boolean' ),
			)
		);
	}

	/**
	 * @param array<string, mixed> $item
	 * @param array<string, mixed> $known
	 * @return array<string, mixed>
	 */
	private static function by_id( array $item, array $known = array() ): array {
		return array(
			'type'                 => 'object',
			'propertyNames'        => array( 'pattern' => self::id() ),
			'additionalProperties' => $item,
		) + ( array() === $known ? array() : array( 'properties' => $known ) );
	}

	/**
	 * @param array<string, mixed> $properties
	 * @return array{type: 'object', properties: array<string, mixed>, additionalProperties: false}
	 */
	private static function closed( array $properties ): array {
		return array(
			'type'                 => 'object',
			'properties'           => $properties,
			'additionalProperties' => false,
		);
	}

	private static function id(): string {
		return trim( Config::ID_PATTERN, '/' );
	}
}
