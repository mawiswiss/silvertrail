<?php
/**
 * The demo site's config, copied on the first run of scripts/kirby-demo.sh. Change it and reload.
 */

return array(
	'debug'                 => true,
	'cache'                 => array(
		'pages' => array( 'active' => true ),
	),
	'mawiswiss.silvertrail' => array(
		'layout'   => 'modal',
		'privacy'  => 'https://example.com/privacy',
		'gpc_since' => '2026-11-23',
		'services' => array(
			'google-analytics' => array( 'tag_id' => 'G-SAMPLE0001' ),
			'confetti'         => array(
				'group'       => 'preferences',
				'name'        => 'Confetti',
				'provider'    => 'jsDelivr',
				'purpose'     => 'Celebrates each page view with confetti.',
				'privacy_url' => 'https://www.jsdelivr.com/terms/privacy-policy-jsdelivr-net',
				'hosts'       => array( 'cdn.jsdelivr.net' ),
			),
			'openstreetmap'    => array(
				'group'       => 'external-media',
				'name'        => 'OpenStreetMap',
				'provider'    => 'OpenStreetMap Foundation',
				'purpose'     => 'Shows embedded maps.',
				'privacy_url' => 'https://osmfoundation.org/wiki/Privacy_Policy',
				'hosts'       => array( 'openstreetmap.org' ),
			),
		),
	),
);
