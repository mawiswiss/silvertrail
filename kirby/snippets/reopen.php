<?php
/**
 * A link that opens the privacy settings again. Copy it to site/snippets/silvertrail/reopen.php to change it.
 *
 * @var string|null $text
 */

use Silvertrail\Core\Texts;

?>
<a href="#silvertrail" class="silvertrail-link"><?= esc( $text ?? Texts::all()['reopen'] ) ?></a>
