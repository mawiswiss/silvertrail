<?php

declare(strict_types=1);

namespace Silvertrail\Core\Tests;

use Silvertrail\Core\Config;
use Silvertrail\Core\Settings;
use Silvertrail\Core\Tags;

final class TagsTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Config::reset();
		Settings::reset();
	}

	public function test_without_a_tag_id_nothing_is_printed(): void {
		$this->assertSame( array(), Tags::all() );
	}

	public function test_google_tag_manager_prints_one_inline_tag_with_its_id(): void {
		$this->enable( 'google-tag-manager', 'GTM-ABC123' );

		$tags = Tags::all();

		$this->assertCount( 1, $tags );
		$this->assertSame( '', $tags[0]['src'] );
		$this->assertStringContainsString( '"GTM-ABC123"', $tags[0]['code'] );
		$this->assertStringContainsString( 'googletagmanager.com/gtm.js', $tags[0]['code'] );
		$this->assertSame(
			array(
				'type'             => 'text/plain',
				'data-silvertrail' => 'google-tag-manager',
				'id'               => 'silvertrail-google-tag-manager-0',
			),
			$tags[0]['attributes']
		);
	}

	public function test_google_analytics_and_ads_print_a_loader_and_a_config_call(): void {
		$this->enable( 'google-analytics', 'G-ABC123' );
		$this->enable( 'google-ads', 'AW-12345' );

		$tags = Tags::all();

		$this->assertCount( 4, $tags );
		$this->assertSame( 'https://www.googletagmanager.com/gtag/js?id=G-ABC123', $tags[0]['src'] );
		$this->assertSame( '', $tags[0]['code'] );
		$this->assertSame( '', $tags[1]['src'] );
		$this->assertStringContainsString( "gtag('config',\"G-ABC123\");", $tags[1]['code'] );
		$this->assertSame( 'silvertrail-google-analytics-0', $tags[0]['attributes']['id'] );
		$this->assertSame( 'silvertrail-google-analytics-1', $tags[1]['attributes']['id'] );
		$this->assertSame( 'google-analytics', $tags[1]['attributes']['data-silvertrail'] );
		$this->assertSame( 'https://www.googletagmanager.com/gtag/js?id=AW-12345', $tags[2]['src'] );
		$this->assertStringContainsString( "gtag('config',\"AW-12345\");", $tags[3]['code'] );
		$this->assertSame( 'google-ads', $tags[3]['attributes']['data-silvertrail'] );
	}

	public function test_linkedin_and_meta_print_one_inline_tag_each(): void {
		$this->enable( 'linkedin-insight', '123456' );
		$this->enable( 'meta-pixel', '9876543210' );

		$tags = Tags::all();

		$this->assertCount( 2, $tags );
		$this->assertStringContainsString( 'window._linkedin_partner_id="123456";', $tags[0]['code'] );
		$this->assertStringContainsString( 'snap.licdn.com', $tags[0]['code'] );
		$this->assertSame( 'silvertrail-linkedin-insight-0', $tags[0]['attributes']['id'] );
		$this->assertStringContainsString( "fbq('init',\"9876543210\");", $tags[1]['code'] );
		$this->assertStringContainsString( 'connect.facebook.net', $tags[1]['code'] );
		$this->assertSame( 'text/plain', $tags[1]['attributes']['type'] );
		$this->assertSame( 'meta-pixel', $tags[1]['attributes']['data-silvertrail'] );
	}

	public function test_an_invalid_id_prints_nothing(): void {
		$this->enable( 'google-analytics', 'UA-1' );
		$this->enable( 'google-tag-manager', 'gtm-abc' );
		$this->enable( 'google-ads', 'AW-x' );
		$this->enable( 'linkedin-insight', '12ab' );
		$this->enable( 'meta-pixel', '' );

		$this->assertSame( array(), Tags::all() );
	}

	public function test_an_id_set_in_code_prints_like_one_from_the_admin(): void {
		$this->host->actions['silvertrail_register'][] = static function (): void {
			Config::register_service( 'google-analytics', array( 'tag_id' => 'G-CODE1' ) );
		};

		$tags = Tags::all();

		$this->assertCount( 2, $tags );
		$this->assertStringContainsString( 'G-CODE1', $tags[0]['src'] );
	}

	public function test_a_tag_id_cannot_break_out_of_the_code(): void {
		$this->host->actions['silvertrail_register'][] = static function (): void {
			Config::register_service( 'meta-pixel', array( 'tag_id' => '1";alert(1);"' ) );
		};

		$this->assertSame( array(), Tags::all() );
	}

	public function test_consent_mode_advanced_leaves_google_tags_ungated(): void {
		$this->enable( 'google-analytics', 'G-ABC123' );
		$this->enable( 'meta-pixel', '1234' );
		$this->host->filters['silvertrail_config'][] = static function ( array $config ): array {
			$config['google']['mode'] = 'advanced';
			return $config;
		};

		$tags = Tags::all();

		$this->assertCount( 3, $tags );
		$this->assertSame( array( 'id' => 'silvertrail-google-analytics-0' ), $tags[0]['attributes'] );
		$this->assertSame( array( 'id' => 'silvertrail-google-analytics-1' ), $tags[1]['attributes'] );
		$this->assertSame( 'text/plain', $tags[2]['attributes']['type'], 'Meta has no Consent Mode types and stays gated.' );
	}

	private function enable( string $id, string $tag_id ): void {
		$options                                 = $this->host->options[ Settings::OPTION ] ?? array();
		$options['presets'][ $id ]               = array(
			'enabled' => true,
			'tag_id'  => $tag_id,
		);
		$this->host->options[ Settings::OPTION ] = $options;
	}
}
