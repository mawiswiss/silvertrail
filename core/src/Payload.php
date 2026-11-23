<?php
/**
 * @package Silvertrail
 */

declare(strict_types=1);

namespace Silvertrail\Core;

/**
 * The script's configuration, printed as window.silvertrailConfig.
 */
final class Payload {

	/**
	 * @param array<string, list<string>> $consent_api Category of the WP Consent API => services.
	 * @return array<string, mixed>
	 */
	public static function data( array $consent_api = array(), string $webmcp = '', string $record = '', bool $record_ids = false ): array {
		$services = array();
		foreach ( Config::get()['services'] as $id => $service ) {
			$services[ $id ] = array(
				'name'   => $service['name'],
				'group'  => $service['group'],
				'hosts'  => $service['hosts'],
				'google' => $service['google'],
			);
			if ( '' !== $service['tag_id'] ) {
				$services[ $id ]['tagId'] = $service['tag_id'];
			}
			foreach ( array( 'provider', 'purpose' ) as $key ) {
				if ( '' !== $service[ $key ] ) {
					$services[ $id ][ $key ] = $service[ $key ];
				}
			}
		}

		$scan = Core::host()->scanning();
		return array(
			'n'           => Config::revision(),
			'cookie'      => Config::cookie(),
			'path'        => Config::cookie_path(),
			'maxAge'      => $scan ? 600 : max( 1, (int) Settings::get( 'expiry_months' ) ) * 2592000,
			'essential'   => Config::essential_ids(),
			'ungated'     => array_values( array_filter( array_keys( Config::get()['services'] ), array( Config::class, 'ungated' ) ) ),
			'services'    => $services,
			'needsBanner' => Config::needs_banner(),
			'google'      => (object) ConsentMode::map(),
			'consentApi'  => $consent_api,
			'gpc'         => (bool) Settings::get( 'gpc' ),
			'webmcp'      => $webmcp,
			'layout'      => Settings::get( 'layout' ),
			'require'     => (bool) Settings::get( 'require_choice' ),
			'check'       => $scan,
			'record'      => $record,
			'recordIds'   => $record_ids,
			'texts'       => self::trail_texts(),
		);
	}

	/**
	 * @return array<string, string>
	 */
	private static function trail_texts(): array {
		$texts = Texts::all();
		return array(
			'held'    => $texts['trail_held'],
			'unknown' => $texts['trail_unknown'],
			'none'    => $texts['trail_none'],
		);
	}
}
