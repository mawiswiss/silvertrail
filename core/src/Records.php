<?php
/**
 * @package Silvertrail
 */

declare(strict_types=1);

namespace Silvertrail\Core;

/**
 * What a consent record holds: a random consent ID, the revision, the choices, the source
 * and the time. No IP address and no browser details.
 *
 * @phpstan-type Record array{consent_id: string, revision: int, choices: list<string>, source: string, created_at: string}
 */
final class Records {

	public const SOURCES = array( 'banner', 'embed', 'gpc', 'hook', 'agent' );

	public const MAX_BODY = 4096;

	public const COLUMNS = array( 'consent_id', 'revision', 'choices', 'source', 'created_at' );

	/**
	 * The record a browser posted, with its choices cut to the services that need consent, or null when it does not hold.
	 * Without stored records, a decision without a consent ID still counts, for listeners.
	 *
	 * @return Record|null
	 */
	public static function parse( mixed $body ): ?array {
		$consent_id = is_array( $body ) && is_string( $body['i'] ?? null ) ? $body['i'] : '';
		$revision   = is_array( $body ) && is_int( $body['n'] ?? null ) ? $body['n'] : 0;
		$source     = is_array( $body ) && is_string( $body['source'] ?? null ) ? $body['source'] : '';
		$choices    = is_array( $body ) && is_array( $body['c'] ?? null ) ? array_filter( $body['c'], 'is_string' ) : null;

		$valid = null !== $choices
			&& $revision >= 1 && $revision <= Config::revision()
			&& in_array( $source, self::SOURCES, true )
			&& ( preg_match( '/^[a-f0-9]{32}$/', $consent_id ) || ( '' === $consent_id && ! Settings::get( 'records' ) ) );
		if ( ! $valid ) {
			return null;
		}
		return array(
			'consent_id' => $consent_id,
			'revision'   => $revision,
			'choices'    => array_values( array_intersect( Config::consent_ids(), $choices ) ),
			'source'     => $source,
			'created_at' => gmdate( 'Y-m-d H:i:s' ),
		);
	}

	/**
	 * A record as a CSV row, in the order of COLUMNS.
	 *
	 * @param Record $record
	 * @return list<string|int>
	 */
	public static function row( array $record ): array {
		return array( $record['consent_id'], $record['revision'], (string) json_encode( $record['choices'] ), $record['source'], $record['created_at'] );
	}
}
