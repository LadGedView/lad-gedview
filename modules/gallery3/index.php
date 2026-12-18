<?php
/**
 * PhpGedView Gallery 3 module - album / item viewer
 *
 * Replaces the Gallery 2 embed module. Talks to Gallery 3 / "Gallery the Revival" 3.1.x
 * through its REST API; falls back to PhpGedView's built-in media gallery when no
 * Gallery 3 REST URL is configured in modules/gallery3.php.
 *
 * phpGedView: Genealogy Viewer
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 *
 * @package PhpGedView
 * @subpackage Gallery3
 */
if (!defined('PGV_PHPGEDVIEW')) {
	header('HTTP/1.0 403 Forbidden');
	exit;
}

require_once PGV_ROOT.'modules/gallery3/gallery3_lib.php';
global $pgv_lang;

// Built-in mode: PhpGedView's own media gallery (privacy rules included).
if (!gallery3_is_remote()) {
	header('Location: medialist.php');
	exit;
}

$cfg = gallery3_config();
$item_id = isset($_GET['item']) ? (int)$_GET['item'] : $cfg['root_item'];
if ($item_id < 1) {
	$item_id = $cfg['root_item'];
}

$item = gallery3_rest_get('item/'.$item_id, array('scope' => 'direct'));
$title = $pgv_lang['mod_gallery3'];
if (is_array($item) && isset($item['entity']['title'])) {
	$title .= ' - '.$item['entity']['title'];
}
print_header(gallery3_h($title));

echo '<div class="center"><h2>', gallery3_h($title), '</h2>';
if (!is_array($item) || !isset($item['entity'])) {
	echo '<p class="error">', $pgv_lang['mod_gallery3_error'], '</p>';
	echo gallery3_user_links_html();
	echo '<p><a href="medialist.php">', $pgv_lang['mod_gallery3_builtin'], '</a></p></div>';
	print_footer();
	exit;
}

$entity = $item['entity'];
// Breadcrumb to parent album
if (!empty($entity['parent']) && ($pid = gallery3_item_id($entity['parent']))) {
	echo '<p><a href="module.php?mod=gallery3&amp;pgvaction=index&amp;item=', $pid, '">&laquo; ', $pgv_lang['mod_gallery3_up'], '</a></p>';
}
if (!empty($entity['description'])) {
	echo '<p>', nl2br(gallery3_h($entity['description'])), '</p>';
}

if (isset($entity['type']) && $entity['type'] == 'album') {
	$members = isset($item['members']) && is_array($item['members']) ? $item['members'] : array();
	$children = gallery3_rest_items($members);
	if (!$children) {
		echo '<p>', $pgv_lang['mod_gallery3_empty'], '</p>';
	} else {
		echo '<table class="list_table" style="margin:auto"><tr>';
		$col = 0;
		foreach ($children as $child) {
			$ce = $child['entity'];
			$cid = gallery3_item_id(isset($child['url']) ? $child['url'] : '');
			if (!$cid && isset($ce['id'])) $cid = (int)$ce['id'];
			$link = 'module.php?mod=gallery3&amp;pgvaction=index&amp;item='.$cid;
			echo '<td class="list_value" style="text-align:center;vertical-align:top;padding:8px">', gallery3_thumb_html($ce, $link), '</td>';
			if (++$col % 4 == 0) echo '</tr><tr>';
		}
		echo '</tr></table>';
	}
} else {
	// Photo / movie
	$src = gallery3_image_url($entity, 'resize');
	if ($src === '') {
		$src = gallery3_image_url($entity, 'full');
	}
	$full = gallery3_image_url($entity, 'full');
	if ($src !== '') {
		if (isset($entity['type']) && $entity['type'] == 'movie') {
			echo '<p><video src="', $src, '" controls="controls" style="max-width:100%"></video></p>';
		} else {
			echo '<p><a href="', ($full !== '' ? $full : $src), '"><img src="', $src, '" alt="', gallery3_h($entity['title']), '" style="max-width:100%" /></a></p>';
		}
	}
	if (!empty($entity['web_url']) && gallery3_safe_url($entity['web_url']) !== '') {
		echo '<p><a href="', gallery3_safe_url(gallery3_url_with_lang($entity['web_url'])), '">', $pgv_lang['mod_gallery3_open'], '</a></p>';
	}
}
echo gallery3_user_links_html();
echo '<p><a href="medialist.php">', $pgv_lang['mod_gallery3_builtin'], '</a></p></div>';
print_footer();
