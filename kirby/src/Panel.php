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
 * No field shows or hides another, so nothing moves while an editor works in the tab.
 */
final class Panel {

	public const FIELD = 'silvertrail_';

	/**
	 * Setting => label, help, and value => button text and icon. Core's Settings::CHOICES decides which values exist.
	 * A value without a button here, such as the theme appearance, is the empty field.
	 */
	private const CHOICES = array(
		'layout'            => array(
			'Layout',
			'',
			array(
				'modal' => array( 'Middle', 'window' ),
				'box'   => array( 'Corner', 'grid-bottom-right' ),
				'bar'   => array( 'Bar', 'layout-bottom' ),
			),
		),
		'appearance'        => array(
			'Colours',
			'Without a choice, the design option\'s background decides. The other choice puts its lightest or darkest colour behind.',
			array(
				'light' => array( 'Light', 'sun' ),
				'dark'  => array( 'Dark', 'moon' ),
			),
		),
		'bar_position'      => array(
			'Bar position',
			'Only for the bar.',
			array(
				'top'    => array( 'Top', 'layout-top' ),
				'bottom' => array( 'Bottom', 'layout-bottom' ),
			),
		),
		'require_choice'    => array(
			'Closing',
			'By default, only the banner in the middle asks for a choice first.',
			array(
				'yes' => array( 'Choice first', 'lock' ),
				'no'  => array( 'May close', 'unlock' ),
			),
		),
		'floating_button'   => array(
			'Floating button',
			'Auto leaves it out on pages with a link to the privacy settings.',
			array(
				'never'  => array( 'Never', 'cancel' ),
				'auto'   => array( 'Auto', 'wand' ),
				'always' => array( 'Always', 'check' ),
			),
		),
		'floating_position' => array(
			'Button corner',
			'',
			array(
				'left'  => array( 'Left', 'grid-bottom-left' ),
				'right' => array( 'Right', 'grid-bottom-right' ),
			),
		),
	);

	/**
	 * Setting => label, help, and the two button texts.
	 */
	private const SWITCHES = array(
		'enabled' => array( 'Silvertrail', 'Off shows no banner and holds nothing back.', 'On', 'Off' ),
		'gpc'     => array( 'Global Privacy Control', 'Such a browser gets only essential services, without a banner.', 'Honour', 'Ignore' ),
		'trail'   => array( 'Trail', 'The settings list what a page loaded from other sites.', 'Show', 'Hide' ),
		'records' => array( 'Consent records', 'A random ID per browser, with no IP address.', 'Keep', 'Off' ),
		'webmcp'  => array( 'WebMCP', 'Tools for agents that work in the browser.', 'On', 'Off' ),
	);

	/**
	 * Setting => label, help and unit. Core's Settings::RANGES sets the lowest and highest value.
	 */
	private const NUMBERS = array(
		'expiry_months'  => array( 'Ask again after', '', 'months' ),
		'retention_days' => array( 'Keep records for', 'Only with records kept.', 'days' ),
	);

	private const ICONS = array(
		'google-tag-manager' => 'google',
		'google-analytics'   => 'chart',
		'google-ads'         => 'google',
		'linkedin-insight'   => 'linkedin',
		'meta-pixel'         => 'facebook',
	);

	private const LONG_TEXTS = array( 'intro', 'preferences_intro', 'embed_text', 'gpc' );

	/** @var list<string>|null */
	private ?array $problems = null;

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
		foreach ( array_keys( self::SWITCHES ) as $key ) {
			$value = $this->value( $content, $key );
			if ( null !== $value ) {
				$settings[ $key ] = 'true' === $value;
			}
		}
		foreach ( array_keys( self::CHOICES ) as $key ) {
			$value = $this->value( $content, $key );
			if ( null !== $value && in_array( $value, Settings::CHOICES[ $key ] ?? array( 'yes', 'no' ), true ) ) {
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
			$value = $this->value( $content, self::preset( $id ) );
			if ( null === $value || ( isset( $preset['tag_id'] ) && 1 !== preg_match( '/' . $preset['tag_id']['pattern'] . '/', $value ) ) ) {
				continue;
			}
			$presets[ $id ] = isset( $preset['tag_id'] )
				? array(
					'enabled' => true,
					'tag_id'  => $value,
				)
				: array( 'enabled' => 'true' === $value );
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

	/**
	 * The tab, for a site blueprint that extends silvertrail/tab.
	 *
	 * @return array<string, mixed>
	 */
	public function tab(): array {
		$reports = $this->reports();
		return array(
			'label'   => 'Privacy',
			'icon'    => 'shield',
			'columns' => array(
				array(
					'width'    => '1/1',
					'sections' => array(
						'silvertrail_overview' => array(
							'type'    => 'stats',
							'label'   => 'Overview',
							'size'    => 'small',
							'reports' => $reports,
						),
					),
				),
				array(
					'width'    => '2/3',
					'sections' => array(
						'silvertrail_banner'   => $this->section( 'Banner', 'How the banner looks and behaves. An empty choice keeps the default, which shows in grey or in the help below it.', $this->banner() ),
						'silvertrail_trackers' => $this->section( 'Trackers', 'Enter an ID to turn a tracker on. Silvertrail prints the provider’s official tag and holds it back until the visitor agrees. Clear the ID to turn the tracker off.', $this->trackers() ),
						'silvertrail_embeds'   => $this->section( 'Embeds', 'Videos and maps from these services wait behind a placeholder until the visitor agrees. A service the site never embeds costs nothing.', $this->embeds() ),
						'silvertrail_consent'  => $this->section( 'Consent', 'How long a choice lasts, and what else Silvertrail does with it.', $this->consent() ),
						'silvertrail_wording'  => $this->section( 'Texts', 'Every text of the banner, in each language. An empty field keeps the text shown in grey.', $this->texts() ),
					),
				),
				array(
					'width'    => '1/3',
					'sections' => array(
						'silvertrail_about' => array(
							'type'   => 'fields',
							'fields' => $this->about(),
						),
					),
				),
			),
		);
	}

	/**
	 * @return list<array<string, string>>
	 */
	private function reports(): array {
		$problems = count( $this->problems() );
		$services = Config::get()['services'];
		$layout   = (string) Settings::get( 'layout' );
		return array(
			array(
				'label' => 'Services',
				'value' => (string) count( $services ),
				'info'  => count( Config::consent_ids() ) . ' need consent',
				'icon'  => 'shield',
			),
			array(
				'label' => 'Banner',
				'value' => Settings::get( 'enabled' ) ? ( Config::needs_banner() ? self::CHOICES['layout'][2][ $layout ][0] ?? 'Shown' : 'Not needed' ) : 'Off',
				'info'  => Config::needs_banner() ? 'Asks every new visitor' : 'Only embeds ask, on their placeholder',
				'icon'  => self::CHOICES['layout'][2][ $layout ][1] ?? 'window',
			),
			array(
				'label' => 'Config',
				'value' => 0 === $problems ? 'Fine' : $problems . ( 1 === $problems ? ' mistake' : ' mistakes' ),
				'info'  => 0 === $problems ? 'Nothing to fix' : 'Listed on the right',
				'theme' => 0 === $problems ? 'positive' : 'negative',
				'icon'  => 0 === $problems ? 'check' : 'alert',
			),
			array(
				'label' => 'Leak check',
				'value' => 'Run it',
				'info'  => 'What loads before consent',
				'link'  => rtrim( $this->kirby->url( 'index' ), '/' ) . '/silvertrail/leak-check',
				'icon'  => 'search',
			),
		);
	}

	/**
	 * @param array<string, array<string, mixed>> $fields
	 * @return array<string, mixed>
	 */
	private function section( string $title, string $intro, array $fields ): array {
		$key = self::FIELD . strtolower( $title );
		return array(
			'type'   => 'fields',
			'fields' => array(
				$key . '_title' => array(
					'type'  => 'headline',
					'label' => $title,
				),
				$key . '_intro' => array(
					'type'  => 'info',
					'label' => '',
					'theme' => 'none',
					'text'  => $intro,
				),
			) + $fields,
		);
	}

	/**
	 * @return array<string, array<string, mixed>>
	 */
	private function banner(): array {
		return array(
			self::FIELD . 'enabled'           => $this->switch( 'enabled', '1/2' ),
			self::FIELD . 'appearance'        => $this->choice( 'appearance', '1/2' ),
			self::FIELD . 'layout'            => $this->choice( 'layout', '1/1' ),
			self::FIELD . 'bar_position'      => $this->choice( 'bar_position', '1/2' ),
			self::FIELD . 'require_choice'    => $this->choice( 'require_choice', '1/2' ),
			self::FIELD . 'floating_button'   => $this->choice( 'floating_button', '1/2' ),
			self::FIELD . 'floating_position' => $this->choice( 'floating_position', '1/2' ),
			self::FIELD . 'privacy'           => $this->page_field( 'privacy', 'Privacy policy' ),
			self::FIELD . 'imprint'           => $this->page_field( 'imprint', 'Imprint' ),
		);
	}

	/**
	 * @return array<string, array<string, mixed>>
	 */
	private function trackers(): array {
		$fields = array();
		foreach ( Presets::all() as $id => $preset ) {
			if ( ! isset( $preset['tag_id'] ) ) {
				continue;
			}
			$field = array(
				'type'        => 'text',
				'label'       => $preset['service']['name'],
				'placeholder' => $preset['tag_id']['example'],
				'pattern'     => trim( $preset['tag_id']['pattern'], '^$' ),
				'icon'        => self::ICONS[ $id ] ?? 'code',
				'translate'   => false,
				'width'       => '1/2',
			);
			if ( $this->locked( $id ) ) {
				$tag_id = (string) ( Config::get()['services'][ $id ]['tag_id'] ?? '' );
				$field  = self::locked_to( $field, $tag_id, '' === $tag_id ? 'Off, set in code.' : 'Set in code.' );
				unset( $field['placeholder'] );
			}
			$fields[ self::FIELD . self::preset( $id ) ] = $field;
		}
		return $fields;
	}

	/**
	 * @return array<string, array<string, mixed>>
	 */
	private function embeds(): array {
		$fields = array();
		$groups = array();
		foreach ( Presets::all() as $id => $preset ) {
			if ( isset( $preset['tag_id'] ) ) {
				continue;
			}
			$groups[]                                    = $preset['service']['group'];
			$fields[ self::FIELD . self::preset( $id ) ] = self::embed( $preset['service']['name'], isset( Config::get()['services'][ $id ] ), $this->locked( $id ) );
		}
		foreach ( Config::get()['services'] as $id => $service ) {
			if ( in_array( $service['group'], $groups, true ) && ! isset( Presets::all()[ $id ] ) ) {
				$fields[ self::FIELD . self::preset( $id ) ] = self::embed( $service['name'], true, true );
			}
		}
		return $fields;
	}

	/**
	 * @return array<string, mixed>
	 */
	private static function embed( string $name, bool $on, bool $locked ): array {
		return array(
			'type'      => 'silvertrail-toggle',
			'label'     => '',
			'text'      => $name,
			'shown'     => $on,
			'disabled'  => $locked,
			'help'      => $locked ? 'Set in code.' : '',
			'translate' => false,
		);
	}

	/**
	 * @return array<string, array<string, mixed>>
	 */
	private function consent(): array {
		return array(
			self::FIELD . 'revision'       => array(
				'type'     => 'silvertrail-revision',
				'label'    => 'Consent revision',
				'revision' => Config::revision(),
				'help'     => 'Goes up when services are added or removed, and with Ask everyone again. A visitor whose cookie holds a lower number is asked again.',
				'width'    => '1/2',
			),
			self::FIELD . 'expiry_months'  => $this->number( 'expiry_months' ),
			self::FIELD . 'gpc'            => $this->switch( 'gpc', '1/2' ),
			self::FIELD . 'trail'          => $this->switch( 'trail', '1/2' ),
			self::FIELD . 'records'        => $this->switch( 'records', '1/2' ),
			self::FIELD . 'retention_days' => $this->number( 'retention_days' ),
			self::FIELD . 'webmcp'         => $this->switch( 'webmcp', '1/2' ),
		);
	}

	/**
	 * @return array<string, array<string, mixed>>
	 */
	private function texts(): array {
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
		return array(
			self::FIELD . 'texts' => array(
				'type'   => 'object',
				'label'  => 'Banner texts',
				'help'   => array() === (array) $this->host->setting( 'texts', array() ) ? '' : 'The config sets some texts, and they win over these.',
				'fields' => $texts,
			),
		);
	}

	/**
	 * @return array<string, array<string, mixed>>
	 */
	private function about(): array {
		$fields   = array();
		$problems = $this->problems();
		if ( array() !== $problems ) {
			$fields[ self::FIELD . 'problems' ] = array(
				'type'  => 'info',
				'label' => 'To fix in the config',
				'theme' => 'negative',
				'text'  => implode( "\n", array_map( static fn( string $problem ): string => '- ' . $problem, $problems ) ),
			);
		}

		$lines = array();
		foreach ( Config::get()['groups'] as $id => $group ) {
			$names = array();
			foreach ( Config::get()['services'] as $service ) {
				if ( $service['group'] === $id ) {
					$names[] = $service['name'];
				}
			}
			if ( array() !== $names ) {
				$lines[] = '**' . $group['name'] . '**<br>' . implode( ', ', $names );
			}
		}
		$fields[ self::FIELD . 'services_list' ] = array(
			'type'  => 'info',
			'label' => 'Services on this site',
			'theme' => 'text',
			'text'  => implode( "\n\n", $lines ),
		);
		$fields[ self::FIELD . 'licence' ]       = array(
			'type'  => 'info',
			'label' => 'Honour licence',
			'theme' => 'none',
			'text'  => Core::license() . ' [Support Silvertrail](' . Core::LICENSE_URL . ')',
		);
		return $fields;
	}

	/**
	 * What core's check finds wrong, in every language of the site.
	 *
	 * @return list<string>
	 */
	private function problems(): array {
		return $this->problems ??= Core::check( $this->host->locales() )['problems'];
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
		if ( ! $in_code ) {
			return $field;
		}
		if ( 'pages' === $field['type'] ) {
			$field['disabled'] = true;
			$field['help']     = 'Set in code: ' . ( 'privacy' === $key ? $this->host->privacy_url() : $this->host->imprint_url() ) . '.';
			return $field;
		}
		$value = Settings::get( $key );
		if ( isset( self::SWITCHES[ $key ] ) ) {
			$value = $value ? 'true' : 'false';
		} elseif ( 'require_choice' === $key ) {
			$value = $value ? 'yes' : 'no';
		}
		return self::locked_to( $field, is_int( $value ) ? $value : (string) $value, 'Set in code.' );
	}

	/**
	 * A field of the types in fields.php, which shows the value from code and cannot change it.
	 *
	 * @param array<string, mixed> $field
	 * @return array<string, mixed>
	 */
	private static function locked_to( array $field, int|string $value, string $help ): array {
		return array(
			'type'     => 'silvertrail-' . $field['type'],
			'shown'    => $value,
			'disabled' => true,
			'help'     => $help,
		) + $field;
	}

	/**
	 * Whether code turned the preset on, off or changed it, so the tab cannot.
	 */
	private function locked( string $id ): bool {
		return isset( ( (array) $this->host->setting( 'services', array() ) )[ $id ] ) || '' !== Presets::code_state( $id );
	}

	/**
	 * @return array<string, mixed>
	 */
	private function switch( string $key, string $width ): array {
		[ $label, $help, $on, $off ] = self::SWITCHES[ $key ];
		$default                     = Settings::defaults()[ $key ];
		return $this->setting(
			$key,
			array(
				'type'    => 'toggles',
				'label'   => $label,
				'options' => array(
					array(
						'value' => 'true',
						'text'  => $on,
						'icon'  => 'check',
					),
					array(
						'value' => 'false',
						'text'  => $off,
						'icon'  => 'cancel',
					),
				),
				'reset'   => true,
				'help'    => trim( $help . ' Default: ' . strtolower( $default ? $on : $off ) . '.' ),
				'width'   => $width,
			)
		);
	}

	/**
	 * @return array<string, mixed>
	 */
	private function choice( string $key, string $width ): array {
		[ $label, $help, $choices ] = self::CHOICES[ $key ];
		$options                    = array();
		foreach ( Settings::CHOICES[ $key ] ?? array_keys( $choices ) as $value ) {
			if ( isset( $choices[ $value ] ) ) {
				$options[] = array(
					'value' => $value,
					'text'  => $choices[ $value ][0],
					'icon'  => $choices[ $value ][1],
				);
			}
		}
		$default = Settings::defaults()[ $key ] ?? null;
		if ( is_string( $default ) && isset( $choices[ $default ] ) ) {
			$help = trim( $help . ' Default: ' . strtolower( $choices[ $default ][0] ) . '.' );
		}
		return $this->setting(
			$key,
			array(
				'type'    => 'toggles',
				'label'   => $label,
				'options' => $options,
				'reset'   => true,
				'help'    => $help,
				'width'   => $width,
			)
		);
	}

	/**
	 * @return array<string, mixed>
	 */
	private function number( string $key ): array {
		[ $label, $help, $unit ] = self::NUMBERS[ $key ];
		[ $min, $max ]           = Settings::RANGES[ $key ];
		$default                 = Settings::defaults()[ $key ];
		return $this->setting(
			$key,
			array_filter(
				array(
					'type'        => 'number',
					'label'       => $label,
					'help'        => $help,
					'after'       => $unit,
					'min'         => $min,
					'max'         => $max,
					'placeholder' => (string) $default,
					'width'       => '1/2',
				),
				static fn( mixed $value ): bool => null !== $value && '' !== $value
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

	private static function preset( string $id ): string {
		return str_replace( '-', '_', $id );
	}
}
