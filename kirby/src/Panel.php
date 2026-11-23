<?php

declare(strict_types=1);

namespace Silvertrail\Kirby;

use Kirby\Cms\App;
use Kirby\Content\Content;
use Silvertrail\Core\Config;
use Silvertrail\Core\Core;
use Silvertrail\Core\Presets;
use Silvertrail\Core\Settings;
use Silvertrail\Core\Texts;

/**
 * The Silvertrail tab of the site blueprint, and what editors save in it. The config wins over the tab.
 */
final class Panel {

	public const FIELD = 'silvertrail_';

	private const CHOICES = array(
		'layout'            => array(
			'modal' => 'In the middle, over the page',
			'box'   => 'Box in a corner',
			'bar'   => 'Bar across the page',
		),
		'bar_position'      => array(
			'top'    => 'Top',
			'bottom' => 'Bottom',
		),
		'require_choice'    => array(
			'yes' => 'Visitors choose before they go on',
			'no'  => 'Visitors may close it without choosing',
		),
		'appearance'        => array(
			'light' => 'Light',
			'dark'  => 'Dark',
		),
		'floating_button'   => array(
			'never'  => 'Never',
			'auto'   => 'When the page has no link to the privacy settings',
			'always' => 'Always',
		),
		'floating_position' => array(
			'left'  => 'Bottom left',
			'right' => 'Bottom right',
		),
	);

	private const SWITCHES = array( 'enabled', 'gpc', 'trail', 'records', 'webmcp' );

	private const NUMBERS = array(
		'expiry_months'  => array( 1, 13 ),
		'retention_days' => array( 30, 3650 ),
	);

	private const LONG_TEXTS = array( 'intro', 'preferences_intro', 'embed_text', 'gpc' );

	public function __construct( private readonly App $kirby, private readonly KirbyHost $host ) {
	}

	/**
	 * What editors saved, in the settings' own format. A field nobody saved is left out, so it keeps its default.
	 *
	 * @return array<string, mixed>
	 */
	public function settings(): array {
		$content  = $this->content( $this->kirby->defaultLanguage()?->code() );
		$settings = array();
		foreach ( self::SWITCHES as $key ) {
			$value = $this->value( $content, $key );
			if ( null !== $value ) {
				$settings[ $key ] = 'true' === $value;
			}
		}
		foreach ( self::CHOICES as $key => $choices ) {
			$value = $this->value( $content, $key );
			if ( null !== $value && isset( $choices[ $value ] ) ) {
				$settings[ $key ] = 'require_choice' === $key ? 'yes' === $value : $value;
			}
		}
		foreach ( array_keys( self::NUMBERS ) as $key ) {
			$value = $this->value( $content, $key );
			if ( null !== $value && is_numeric( $value ) ) {
				$settings[ $key ] = (int) $value;
			}
		}

		$presets = array();
		foreach ( Presets::all() as $id => $preset ) {
			$entry = array();
			$on    = $this->value( $content, self::preset( $id, false ) );
			if ( null !== $on ) {
				$entry['enabled'] = 'true' === $on;
			}
			$tag_id = isset( $preset['tag_id'] ) ? $this->value( $content, self::preset( $id, false ) . '_id' ) : null;
			if ( null !== $tag_id ) {
				$entry['tag_id'] = $tag_id;
			}
			if ( array() !== $entry ) {
				$presets[ $id ] = $entry;
			}
		}
		if ( array() !== $presets ) {
			$settings['presets'] = $presets;
		}

		$texts = array();
		foreach ( $this->languages() as $language ) {
			$own = $this->content( $language )->get( self::FIELD . 'texts' )->yaml();
			$own = array_filter( $own, static fn( mixed $text ): bool => is_string( $text ) && '' !== trim( $text ) );
			if ( array() !== $own ) {
				$texts[ $language ?? $this->host->locale() ] = $own;
			}
		}
		if ( array() !== $texts ) {
			$settings['texts'] = $texts;
		}
		return $settings;
	}

	/**
	 * A page picked in the tab, as a URL.
	 */
	public function page( string $key ): string {
		$page = $this->content( $this->kirby->defaultLanguage()?->code() )->get( self::FIELD . $key )->toPage();
		return null === $page ? '' : $page->url();
	}

	public function revision(): ?int {
		$value = $this->value( $this->content( $this->kirby->defaultLanguage()?->code() ), 'revision' );
		return null !== $value && is_numeric( $value ) ? max( 1, (int) $value ) : null;
	}

	/**
	 * The tab, for a site blueprint that extends silvertrail/tab.
	 *
	 * @return array<string, mixed>
	 */
	public function tab(): array {
		$status = $this->status();
		return array(
			'label'   => 'Privacy',
			'icon'    => 'shield',
			'columns' => array(
				array(
					'width'    => '2/3',
					'sections' => array(
						'silvertrail_settings' => array(
							'type'   => 'fields',
							'fields' => $this->fields(),
						),
					),
				),
				array(
					'width'    => '1/3',
					'sections' => array(
						'silvertrail_status' => array(
							'type'   => 'fields',
							'fields' => array(
								self::FIELD . 'status' => array(
									'type'  => 'info',
									'label' => 'Silvertrail',
									'theme' => array() === KirbyHost::problems() ? 'positive' : 'notice',
									'text'  => $status,
								),
							),
						),
					),
				),
			),
		);
	}

	/**
	 * @return array<string, array<string, mixed>>
	 */
	private function fields(): array {
		$fields = array(
			self::FIELD . 'banner'            => array(
				'type'  => 'headline',
				'label' => 'Banner',
			),
			self::FIELD . 'enabled'           => $this->setting( 'enabled', self::switch( 'Silvertrail', 'On', 'Off: no banner, nothing held back', true ) ),
			self::FIELD . 'layout'            => $this->choice( 'layout', 'Layout', 'In the middle' ),
			self::FIELD . 'bar_position'      => $this->choice( 'bar_position', 'Bar position', 'Top' ) + array( 'when' => array( self::FIELD . 'layout' => 'bar' ) ),
			self::FIELD . 'require_choice'    => $this->choice( 'require_choice', 'Closing', 'Only the banner in the middle needs a choice' ),
			self::FIELD . 'appearance'        => $this->choice( 'appearance', 'Colours', 'Light' ),
			self::FIELD . 'floating_button'   => $this->choice( 'floating_button', 'Floating button', 'Never' ),
			self::FIELD . 'floating_position' => $this->choice( 'floating_position', 'Floating button position', 'Bottom left' ),
			self::FIELD . 'privacy'           => $this->page_field( 'privacy', 'Privacy policy' ),
			self::FIELD . 'imprint'           => $this->page_field( 'imprint', 'Imprint' ),
			self::FIELD . 'services'          => array(
				'type'  => 'headline',
				'label' => 'Services',
			),
		);

		$code = (array) $this->host->setting( 'services', array() );
		foreach ( Presets::all() as $id => $preset ) {
			$locked = isset( $code[ $id ] ) || '' !== Presets::code_state( $id );
			$field  = self::switch( $preset['service']['name'], 'On', 'Off', ! empty( $preset['on_by_default'] ) );

			$field['help']      = $locked ? 'Set in code.' : $preset['service']['purpose'] . ' ' . $field['help'];
			$field['disabled']  = $locked;
			$field['translate'] = false;
			$field['width']     = isset( $preset['tag_id'] ) ? '1/2' : '1/3';

			$fields[ self::preset( $id ) ] = $field;
			if ( isset( $preset['tag_id'] ) ) {
				$fields[ self::preset( $id ) . '_id' ] = array(
					'type'        => 'text',
					'label'       => $preset['tag_id']['label'],
					'placeholder' => $preset['tag_id']['example'],
					'pattern'     => trim( $preset['tag_id']['pattern'], '^$' ),
					'disabled'    => $locked,
					'translate'   => false,
					'width'       => '1/2',
					'when'        => array( self::preset( $id ) => 'true' ),
				);
			}
		}

		$fields[ self::FIELD . 'consent' ]        = array(
			'type'  => 'headline',
			'label' => 'Consent',
		);
		$fields[ self::FIELD . 'revision' ]       = $this->setting(
			'revision',
			array(
				'type'        => 'number',
				'label'       => 'Revision',
				'help'        => 'Raise it to ask every visitor again, for example after adding a service.',
				'min'         => 1,
				'placeholder' => '1',
			)
		);
		$fields[ self::FIELD . 'expiry_months' ]  = $this->number( 'expiry_months', 'Ask again after months', '6' );
		$fields[ self::FIELD . 'gpc' ]            = $this->setting( 'gpc', self::switch( 'Global Privacy Control', 'Honoured: such a browser gets only essential services, without a banner', 'Ignored', true ) );
		$fields[ self::FIELD . 'trail' ]          = $this->setting( 'trail', self::switch( 'Trail', 'Shown: the settings list what the page loaded from other sites', 'Hidden', true ) );
		$fields[ self::FIELD . 'records' ]        = $this->setting( 'records', self::switch( 'Consent records', 'Kept: each choice with a random ID, without IP address or browser details', 'Off', false ) );
		$fields[ self::FIELD . 'retention_days' ] = $this->number( 'retention_days', 'Keep records for days', '365' ) + array( 'when' => array( self::FIELD . 'records' => 'true' ) );
		$fields[ self::FIELD . 'webmcp' ]         = $this->setting( 'webmcp', self::switch( 'WebMCP', 'On: agents in the browser get tools to choose and check', 'Off', true ) );

		$texts = array();
		foreach ( Texts::defaults() as $key => $default ) {
			$texts[ $key ] = array(
				'type'        => in_array( $key, self::LONG_TEXTS, true ) ? 'textarea' : 'text',
				'label'       => ucfirst( str_replace( '_', ' ', $key ) ),
				'placeholder' => $default,
				'buttons'     => false,
				'size'        => 'small',
			);
		}
		$fields[ self::FIELD . 'texts' ] = array(
			'type'   => 'object',
			'label'  => 'Texts',
			'help'   => array() === (array) $this->host->setting( 'texts', array() ) ? 'Empty fields keep the text shown in grey, in each language.' : 'The config sets some texts, and they win over these.',
			'fields' => $texts,
		);
		return $fields;
	}

	/**
	 * Two buttons rather than a toggle, because a toggle shows off until someone saves it, even where the default is on.
	 *
	 * @return array<string, mixed>
	 */
	private static function switch( string $label, string $on, string $off, bool $default ): array {
		return array(
			'type'    => 'toggles',
			'label'   => $label,
			'options' => array(
				array(
					'value' => 'true',
					'text'  => $on,
				),
				array(
					'value' => 'false',
					'text'  => $off,
				),
			),
			'reset'   => true,
			'help'    => 'Default: ' . lcfirst( strtok( $default ? $on : $off, ':' ) ) . '.',
		);
	}

	private function status(): string {
		$services = Config::get()['services'];
		$groups   = Config::get()['groups'];
		$lines    = array( sprintf( '%d services, %s of them need consent.', count( $services ), count( Config::consent_ids() ) ) );
		foreach ( $groups as $id => $group ) {
			$names = array();
			foreach ( $services as $service ) {
				if ( $service['group'] === $id ) {
					$names[] = $service['name'];
				}
			}
			if ( array() !== $names ) {
				$lines[] = '- **' . $group['name'] . ':** ' . implode( ', ', $names );
			}
		}
		Settings::all();
		Texts::all();
		foreach ( KirbyHost::problems() as $problem ) {
			$lines[] = '- ' . $problem[1];
		}
		$lines[] = '';
		$lines[] = '[Run the Leak check](' . rtrim( $this->kirby->url( 'index' ), '/' ) . '/silvertrail/leak-check)';
		$lines[] = '';
		$lines[] = Core::license() . ' [Support Silvertrail](' . Core::LICENSE_URL . ')';
		return implode( "\n", $lines );
	}

	/**
	 * Locks what code sets, in the config or through a hook, because code wins over the tab.
	 *
	 * @param array<string, mixed> $field
	 * @return array<string, mixed>
	 */
	private function setting( string $key, array $field ): array {
		$field['translate'] = false;
		$in_code            = array_key_exists( $key, Settings::defaults() ) ? Settings::in_code( $key ) : null !== $this->host->setting( $key );
		if ( $in_code ) {
			$field['disabled'] = true;
			$field['help']     = 'Set in code.';
		}
		return $field;
	}

	/**
	 * @return array<string, mixed>
	 */
	private function choice( string $key, string $label, string $default ): array {
		$options = array();
		foreach ( self::CHOICES[ $key ] as $value => $text ) {
			$options[] = array(
				'value' => $value,
				'text'  => $text,
			);
		}
		return $this->setting(
			$key,
			array(
				'type'        => 'select',
				'label'       => $label,
				'options'     => $options,
				'placeholder' => 'Default: ' . $default,
				'width'       => '1/2',
			)
		);
	}

	/**
	 * @return array<string, mixed>
	 */
	private function number( string $key, string $label, string $default ): array {
		return $this->setting(
			$key,
			array(
				'type'        => 'number',
				'label'       => $label,
				'min'         => self::NUMBERS[ $key ][0],
				'max'         => self::NUMBERS[ $key ][1],
				'placeholder' => $default,
				'width'       => '1/2',
			)
		);
	}

	/**
	 * @return array<string, mixed>
	 */
	private function page_field( string $key, string $label ): array {
		return $this->setting(
			$key,
			array(
				'type'     => 'pages',
				'label'    => $label,
				'multiple' => false,
				'width'    => '1/2',
			)
		);
	}

	private function value( Content $content, string $key ): ?string {
		$value = $content->get( self::FIELD . $key )->value();
		return is_string( $value ) && '' !== trim( $value ) ? trim( $value ) : null;
	}

	private function content( ?string $language ): Content {
		return $this->kirby->site()->content( $language );
	}

	/**
	 * @return list<string|null> Language codes, or null alone for a site without languages.
	 */
	private function languages(): array {
		return $this->kirby->multilang() ? array_values( $this->kirby->languages()->codes() ) : array( null );
	}

	private static function preset( string $id, bool $field = true ): string {
		return ( $field ? self::FIELD : '' ) . str_replace( '-', '_', $id );
	}
}
