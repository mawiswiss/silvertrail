<?php
/**
 * Writes what the package without a CMS takes from core into build/web: the presets with their tags,
 * the groups, every text in English and German, the settings' values and ranges, and the config's JSON Schema.
 * With a config file as its argument, it prints core's problems with that config instead.
 *
 * Usage: php scripts/build-web-data.php [config.json]
 *
 * @package Silvertrail
 */

declare(strict_types=1);

use Silvertrail\Core\Config;
use Silvertrail\Core\Core;
use Silvertrail\Core\Presets;
use Silvertrail\Core\Settings;
use Silvertrail\Core\Tags;
use Silvertrail\Core\Tests\FakeHost;
use Silvertrail\Core\Texts;

require dirname( __DIR__ ) . '/core/tests/bootstrap.php';

const SILVERTRAIL_TAG_ID = 'SILVERTRAIL_TAG_ID';

$root = dirname( __DIR__ );
$host = new FakeHost();
$host->translations['de'] = require "{$root}/core/translations/de.php";
Core::boot( $host );

/**
 * The flat config of a page without a CMS, split into the parts core reads.
 *
 * @param array<string, mixed> $flat
 * @return array<string, mixed>
 */
function silvertrail_web_parts( array $flat ): array {
	$parts = array(
		'settings' => array_intersect_key( $flat, Settings::defaults() ),
		'texts'    => (array) ( $flat['texts'] ?? array() ),
		'groups'   => (array) ( $flat['groups'] ?? array() ),
		'services' => array_filter( (array) ( $flat['services'] ?? array() ), static fn( mixed $service ): bool => false !== $service ),
	);
	unset( $parts['settings']['texts'], $parts['settings']['presets'] );
	return $parts;
}

if ( isset( $argv[1] ) ) {
	$flat         = json_decode( (string) file_get_contents( $argv[1] ), true );
	$flat         = is_array( $flat ) ? $flat : array();
	$host->config = silvertrail_web_parts( $flat );
	if ( isset( $flat['google'] ) ) {
		$host->filters['silvertrail_config'][] = static fn( array $config ): array => array( 'google' => $flat['google'] ) + $config;
	}
	echo json_encode( Core::check( array( 'en' ) )['problems'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "\n";
	exit;
}

/**
 * Core's values in one language.
 *
 * @return array<string, mixed>
 */
function silvertrail_web_language( FakeHost $host, string $locale ): array {
	return $host->in_locale(
		$locale,
		static function () use ( $locale ): array {
			Config::reset();
			Texts::reset();
			$groups = array();
			foreach ( Config::get()['groups'] as $id => $group ) {
				$groups[ $id ] = array(
					'name'        => $group['name'],
					'description' => $group['description'],
				);
			}
			$own      = Config::get()['services']['silvertrail'];
			$purposes = array();
			foreach ( Presets::all() as $id => $preset ) {
				$purposes[ $id ] = $preset['service']['purpose'];
			}
			return array(
				'texts'    => Texts::all( $locale ),
				'groups'   => $groups,
				'purposes' => $purposes,
				'own'      => array(
					'provider' => $own['provider'],
					'purpose'  => $own['purpose'],
				),
				/* translators: %d: number of months */
				'months'   => array( _silvertrail_web_n( '%d month', '%d months', 1 ), _silvertrail_web_n( '%d month', '%d months', 2 ) ),
			);
		}
	);
}

function _silvertrail_web_n( string $single, string $plural, int $number ): string {
	return Core::host()->translate_plural( $single, $plural, $number );
}

$presets = array();
foreach ( Presets::all() as $id => $preset ) {
	$entry = array(
		'service'     => array_diff_key( $preset['service'], array_flip( array( 'purpose', 'handles', 'tag_id' ) ) ),
		'onByDefault' => ! empty( $preset['on_by_default'] ),
	);
	if ( isset( $preset['tag_id'] ) ) {
		$entry['tagId'] = array(
			'pattern' => $preset['tag_id']['pattern'],
			'example' => $preset['tag_id']['example'],
		);
		$entry['tags']  = Tags::tags( $id, SILVERTRAIL_TAG_ID );
	}
	$presets[ $id ] = $entry;
}

Config::reset();
$groups = array();
foreach ( Config::get()['groups'] as $id => $group ) {
	$groups[ $id ] = array_diff_key( $group, array_flip( array( 'name', 'description' ) ) );
}

$keys = ( new ReflectionClassConstant( Config::class, 'KEYS' ) )->getValue();
$data = array(
	'tagId'       => SILVERTRAIL_TAG_ID,
	'license'     => Core::license() . ' ' . Core::LICENSE_URL,
	'settings'    => array(
		'defaults' => array_diff_key( Settings::defaults(), array_flip( array( 'texts', 'presets', 'imprint_page', 'load_css' ) ) ),
		'choices'  => Settings::CHOICES,
		'ranges'   => Settings::RANGES,
	),
	'keys'        => $keys,
	'googleTypes' => Config::GOOGLE_TYPES,
	'consentApi'  => Config::CONSENT_API,
	'presets'     => $presets,
	'groups'      => $groups,
	'languages'   => array(
		'en' => silvertrail_web_language( $host, 'en' ),
		'de' => silvertrail_web_language( $host, 'de' ),
	),
);

$texts  = array_fill_keys( array_keys( Texts::defaults() ), array( 'type' => 'string' ) );
$schema = array(
	'$schema'              => 'https://json-schema.org/draft/2020-12/schema',
	'title'                => 'Silvertrail config for a page without a CMS',
	'type'                 => 'object',
	'additionalProperties' => false,
	'properties'           => array(
		'$schema'  => array( 'type' => 'string' ),
		'services' => array(
			'description'          => 'Services by ID. A preset ID turns the preset on, and false turns an embed preset off.',
			'type'                 => 'object',
			'additionalProperties' => array(
				'oneOf' => array(
					array( 'const' => false ),
					array(
						'type'                 => 'object',
						'additionalProperties' => false,
						'properties'           => array_fill_keys( array_diff( $keys['service'], array( 'handles' ) ), new stdClass() ),
					),
				),
			),
		),
		'groups'   => array(
			'type'                 => 'object',
			'additionalProperties' => array(
				'type'                 => 'object',
				'additionalProperties' => false,
				'properties'           => array_fill_keys( $keys['group'], new stdClass() ),
			),
		),
		'google'   => array(
			'type'                 => 'object',
			'additionalProperties' => false,
			'properties'           => array(
				'mode'            => array( 'enum' => array( 'basic', 'advanced' ) ),
				'url_passthrough' => array( 'type' => 'boolean' ),
			),
		),
		'texts'    => array(
			'description'          => 'Texts by language code, such as de.',
			'type'                 => 'object',
			'additionalProperties' => array(
				'type'                 => 'object',
				'additionalProperties' => false,
				'properties'           => $texts,
			),
		),
		'privacy'  => array( 'type' => 'string' ),
		'locale'   => array( 'type' => 'string' ),
		'revision' => array(
			'type'    => 'integer',
			'minimum' => 1,
		),
		'path'     => array( 'type' => 'string' ),
		'record'   => array( 'type' => 'string' ),
	),
);
foreach ( $data['settings']['defaults'] as $key => $default ) {
	$property = match ( true ) {
		isset( Settings::CHOICES[ $key ] ) => array( 'enum' => Settings::CHOICES[ $key ] ),
		isset( Settings::RANGES[ $key ] )  => array(
			'type'    => 'integer',
			'minimum' => Settings::RANGES[ $key ][0],
			'maximum' => Settings::RANGES[ $key ][1],
		),
		is_bool( $default ) || null === $default => array( 'type' => 'boolean' ),
		default => array(
			'type'  => 'array',
			'items' => array( 'type' => 'string' ),
		),
	};
	$schema['properties'][ $key ] = $property + array( 'default' => $default );
}

$out = "{$root}/build/web";
if ( ! is_dir( $out ) ) {
	mkdir( $out, 0777, true );
}
$flags = JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE;
file_put_contents( "{$out}/data.json", json_encode( $data, $flags ) . "\n" );
file_put_contents( "{$out}/silvertrail.schema.json", json_encode( $schema, $flags ) . "\n" );
echo "Wrote build/web/data.json and build/web/silvertrail.schema.json\n";
