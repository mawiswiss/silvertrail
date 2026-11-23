<?php

declare(strict_types=1);

namespace Silvertrail\Core\Tests;

use Silvertrail\Core\Banner;
use Silvertrail\Core\Config;
use Silvertrail\Core\Gate;
use Silvertrail\Core\Settings;
use Silvertrail\Core\Texts;

final class SameOnEveryHostTest extends TestCase {

	use SameOnEveryHost;

	protected function same_site( array $site ): void {
		Config::reset();
		Settings::reset();
		Texts::reset();
		$this->host->filters['silvertrail_settings'][] = static fn( array $settings ): array => array_replace( $settings, $site['settings'] );
		$this->host->filters['silvertrail_texts'][]    = static fn( array $texts ): array => array_replace( $texts, $site['texts'] );
		$this->host->actions['silvertrail_register'][] = static function () use ( $site ): void {
			foreach ( $site['services'] as $id => $service ) {
				Config::register_service( $id, $service );
			}
		};
		$this->host->privacy = $site['privacy'];
	}

	protected function same_banner(): string {
		return $this->host->render( 'banner', Banner::args( (string) Settings::get( 'appearance' ), '' ) );
	}

	protected function same_gate( string $html ): string {
		return Gate::html( $html, (string) Settings::get( 'appearance' ) );
	}
}
