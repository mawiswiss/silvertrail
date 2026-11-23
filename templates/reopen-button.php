<?php
/**
 * The floating button that reopens the preferences. Copy it to your theme as
 * silvertrail/reopen-button.php to change it, and keep the data-silvertrail-* attributes.
 * In auto mode it stays hidden on pages with another link to #silvertrail.
 *
 * @package Silvertrail
 */

namespace Silvertrail\Core;

if ( ! defined( 'ABSPATH' ) ) {
	defined( 'SILVERTRAIL_CORE' ) || exit;
}

/**
 * @var array{label: string, appearance: string, mode: string, position: string, icon: string} $args
 */
?>
<button
	type="button"
	class="<?php echo esc_attr( 'silvertrail-reopen silvertrail-reopen--' . $args['position'] . ' has-background has-text-color' ); ?>"
	data-silvertrail-open
	data-silvertrail-reopen="<?php echo esc_attr( $args['mode'] ); ?>"
	data-silvertrail-appearance="<?php echo esc_attr( $args['appearance'] ); ?>"
	aria-label="<?php echo esc_attr( $args['label'] ); ?>"
	hidden
>
	<?php echo wp_kses( $args['icon'], Reopen::allowed() ); ?>
</button>
