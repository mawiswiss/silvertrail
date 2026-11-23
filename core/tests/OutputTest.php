<?php

declare(strict_types=1);

namespace Silvertrail\Core\Tests;

use Silvertrail\Core\Banner;
use Silvertrail\Core\Config;
use Silvertrail\Core\ConsentMode;
use Silvertrail\Core\Core;
use Silvertrail\Core\Payload;
use Silvertrail\Core\Settings;
use Silvertrail\Core\Tags;
use Silvertrail\Core\Texts;

final class OutputTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Config::reset();
		Settings::reset();
		Texts::reset();
		Config::register_service( 'google-analytics', array( 'tag_id' => 'G-TEST1' ) );
	}

	public function test_the_payload_carries_what_the_script_reads(): void {
		$data = Payload::data();

		$this->assertSame(
			array( 'n', 'cookie', 'path', 'maxAge', 'essential', 'ungated', 'services', 'needsBanner', 'google', 'consentApi', 'gpc', 'webmcp', 'layout', 'require', 'check', 'record', 'recordIds', 'texts' ),
			array_keys( $data )
		);
		$this->assertSame( 6 * 2592000, $data['maxAge'] );
		$this->assertSame( 'G-TEST1', $data['services']['google-analytics']['tagId'] );
		$this->assertSame( array( 'google-analytics' ), ( (array) $data['google'] )['analytics_storage'] );
		$this->assertTrue( $data['needsBanner'] );
	}

	public function test_preset_tags_stay_inert_until_consent(): void {
		$tags = Tags::all();

		$this->assertSame( 'https://www.googletagmanager.com/gtag/js?id=G-TEST1', $tags[0]['src'] );
		$this->assertSame(
			array(
				'type'             => 'text/plain',
				'data-silvertrail' => 'google-analytics',
				'id'               => 'silvertrail-google-analytics-0',
			),
			$tags[0]['attributes']
		);
		$this->assertStringContainsString( 'gtag(\'config\',"G-TEST1")', $tags[1]['code'] );
	}

	public function test_consent_mode_denies_by_default_and_reads_the_cookie(): void {
		$script = ConsentMode::script();

		$this->assertStringContainsString( '"analytics_storage":"denied"', $script );
		$this->assertStringContainsString( '})("silvertrail",1,', $script );
	}

	public function test_the_banner_groups_only_the_groups_with_services(): void {
		$args = Banner::args( 'light', '' );

		$this->assertSame( array( 'essential', 'statistics', 'external-media' ), array_keys( $args['groups'] ) );
		$this->assertTrue( $args['groups']['essential']['locked'] );
		$this->assertFalse( $args['groups']['statistics']['locked'] );
		$this->assertSame( 'Accept all', $args['texts']['accept_all'] );
	}

	public function test_the_licence_sentence_is_translated_by_the_host(): void {
		$this->assertStringStartsWith( 'Silvertrail is free.', Core::license() );
	}
}
