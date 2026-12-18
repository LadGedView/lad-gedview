<?php
/**
 * PhpGedView Gallery 3 module - image proxy
 *
 * Streams thumbnails / resizes / full images of Gallery 3 items that are not public
 * (their REST "data" URLs need the API key, which must never reach the browser).
 * Only items visible to the configured Gallery 3 API user can be fetched.
 *
 * @package PhpGedView
 * @subpackage Gallery3
 */
if (!defined('PGV_PHPGEDVIEW')) {
	header('HTTP/1.0 403 Forbidden');
	exit;
}
require_once PGV_ROOT.'modules/gallery3/gallery3_lib.php';

$item_id = isset($_GET['item']) ? (int)$_GET['item'] : 0;
$size = isset($_GET['size']) ? (string)$_GET['size'] : 'thumb';
if (!in_array($size, array('thumb', 'resize', 'full'), true)) {
	$size = 'thumb';
}
if ($item_id < 1 || !gallery3_is_remote()) {
	header('HTTP/1.0 404 Not Found');
	exit;
}
$res = gallery3_rest_raw('data/'.$item_id, array('size' => $size));
if ($res === null) {
	header('HTTP/1.0 404 Not Found');
	exit;
}
while (ob_get_level() > 0) {
	@ob_end_clean();
}
header('Content-Type: '.$res['type']);
header('Content-Length: '.strlen($res['body']));
header('Cache-Control: private, max-age=3600');
header('X-Content-Type-Options: nosniff');
header('Content-Disposition: inline');
echo $res['body'];
exit;
