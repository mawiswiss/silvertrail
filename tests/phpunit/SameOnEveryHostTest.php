<?php

declare(strict_types=1);

namespace Silvertrail\Tests;

use Silvertrail\Core\Config;
use Silvertrail\Core\Settings;
use Silvertrail\Core\Tests\SameOnEveryHost;
use Silvertrail\Core\Texts;
use Silvertrail\EmbedGate;
use Silvertrail\Frontend;
use WP_UnitTestCase;

final class SameOnEveryHostTest extends WP_UnitTestCase {

	use SameOnEveryHost;

	public function tear_down(): void {
		remove_all_filters( 'silvertrail_settings' );
		remove_all_filters( 'silvertrail_texts' );
		remove_all_filters( 'privacy_policy_url' );
		remove_all_actions( 'silvertrail_register' );
		Config::reset();
		Settings::reset();
		Texts::reset();
		parent::tear_down();
	}

	protected function same_reference(): bool {
		return true;
	}

	protected function same_site( array $site ): void {
		add_filter( 'silvertrail_settings', static fn( array $settings ): array => array_replace( $settings, $site['settings'] ) );
		add_filter( 'silvertrail_texts', static fn( array $texts ): array => array_replace( $texts, $site['texts'] ) );
		add_filter( 'privacy_policy_url', static fn(): string => $site['privacy'] );
		add_action(
			'silvertrail_register',
			static function () use ( $site ): void {
				foreach ( $site['services'] as $id => $service ) {
					silvertrail_register_service( $id, $service );
				}
			}
		);
		Config::reset();
		Settings::reset();
		Texts::reset();
	}

	protected function same_banner(): string {
		ob_start();
		Frontend::render();
		return (string) ob_get_clean();
	}

	protected function same_gate( string $html ): string {
		return (string) EmbedGate::content( $html );
	}
}
