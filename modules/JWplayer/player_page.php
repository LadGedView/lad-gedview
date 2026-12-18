<?php
/**
 * Shared HTML5 player page used by wmvVideo.php, flvVideo.php and pdfView.php
 * (lightbox iframe or popup window).
 * Expects $pgv_player_param: name of the GET parameter holding the encrypted media path.
 */
if (!defined('PGV_PHPGEDVIEW')) {
	header('HTTP/1.0 403 Forbidden');
	exit;
}
require_once PGV_ROOT.'includes/functions/functions_mediaplayer.php';
$pgv_player_file = decrypt(safe_GET($pgv_player_param));
if (!is_string($pgv_player_file)) $pgv_player_file = '';
header('Content-Type: text/html; charset=UTF-8');
?>
<!DOCTYPE html>
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
	<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
	<meta http-equiv="Expires" content="Tue, 01 Jan 1980 1:00:00 GMT" />
	<meta http-equiv="Pragma" content="no-cache" />
	<title><?php echo htmlspecialchars(basename($pgv_player_file), ENT_QUOTES, 'UTF-8'); ?></title>
	<style type="text/css">
		html, body { margin: 0; padding: 0; background: #000; color: #eee; font-family: sans-serif; font-size: 14px; }
		body { padding: 6px; }
		a { color: #9cf; }
		.pgv_player video { width: 100%; max-height: 85vh; }
		.pgv_player iframe.pgv_pdf { height: 85vh; }
	</style>
</head>
<body>
<?php echo pgv_player_html($pgv_player_file, 'popup'); ?>
</body>
</html>
