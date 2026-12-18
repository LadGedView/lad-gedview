<?php
/**
 * PunBB 1.4 bridge settings (PGV/PHP8 package).
 * URL/path of the stand-alone forum relative to the PhpGedView folder.
 */
if (!defined('PGV_PHPGEDVIEW')) {
	header('HTTP/1.0 403 Forbidden');
	exit;
}
$PUNBB_DIR = 'forum';	// folder of the forum inside the PhpGedView folder (AGedView/forum/)
