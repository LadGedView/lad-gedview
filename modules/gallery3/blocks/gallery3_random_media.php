<?php
/**
 * Gallery 3 random media block (falls back to the built-in PhpGedView random media block)
 *
 * @package PhpGedView
 * @subpackage Gallery3
 */
if (!defined('PGV_PHPGEDVIEW')) {
	header('HTTP/1.0 403 Forbidden');
	exit;
}
require_once PGV_ROOT.'modules/gallery3/gallery3_lib.php';

$PGV_BLOCKS['print_g3_random_media']['name']      = $pgv_lang['mod_gallery3_block'];
$PGV_BLOCKS['print_g3_random_media']['descr']     = 'random_media_descr';
$PGV_BLOCKS['print_g3_random_media']['canconfig'] = false;
$PGV_BLOCKS['print_g3_random_media']['config']    = array('cache' => 0);

function print_g3_random_media($block = true, $config = '', $side = '', $index = 0) {
	global $pgv_lang, $PGV_BLOCKS;

	// Built-in mode: delegate to PhpGedView's own random media block.
	if (!gallery3_is_remote()) {
		if (!function_exists('print_random_media') && file_exists(PGV_ROOT.'blocks/random_media.php')) {
			require_once PGV_ROOT.'blocks/random_media.php';
		}
		if (function_exists('print_random_media')) {
			$cfg = isset($PGV_BLOCKS['print_random_media']['config']) ? $PGV_BLOCKS['print_random_media']['config'] : array();
			print_random_media($block, $cfg, $side, $index);
		}
		return;
	}

	$cfg = gallery3_config();
	$html = '';
	$root = gallery3_rest_get('item/'.$cfg['root_item'], array('scope' => 'all', 'type' => 'photo'));
	if (is_array($root) && !empty($root['members']) && is_array($root['members'])) {
		$url = $root['members'][random_int(0, count($root['members']) - 1)];
		$items = gallery3_rest_items(array($url));
		if ($items) {
			$e = $items[0]['entity'];
			$link = 'module.php?mod=gallery3&amp;pgvaction=index&amp;item='.gallery3_item_id($url);
			$html = gallery3_thumb_html($e, $link);
		}
	}
	if ($html === '') {
		$html = '<a href="module.php?mod=gallery3&amp;pgvaction=index">'.$pgv_lang['mod_gallery3'].'</a>';
	}

	echo '<div id="random_picture" class="block">',
		'<table class="blockheader" cellspacing="0" cellpadding="0" style="direction:ltr;"><tr>',
		'<td class="blockh1">&nbsp;</td><td class="blockh2"><div class="blockhc"><b>', $pgv_lang['mod_gallery3_block'], '</b></div></td>',
		'<td class="blockh3">&nbsp;</td></tr></table>',
		'<div class="blockcontent"><div class="center details1">', $html, '</div></div></div>';
}
