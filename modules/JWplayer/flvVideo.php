<?php
/** HTML5 media player (replaces the old Silverlight/Flash player). */
if (!defined('PGV_PHPGEDVIEW')) {
	header('HTTP/1.0 403 Forbidden');
	exit;
}
$pgv_player_param = 'flvVideo';
require PGV_ROOT.'modules/JWplayer/player_page.php';
