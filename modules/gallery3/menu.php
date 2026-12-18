<?php
/**
 * PhpGedView Gallery 3 module - menu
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

global $language_settings, $LANGUAGE, $pgv_lang;
require_once PGV_ROOT.'modules/gallery3/language/mod_en.php';
if (isset($language_settings[$LANGUAGE]['lang_short_cut'])) {
	$g3_lang = preg_replace('/[^a-z_-]/i', '', $language_settings[$LANGUAGE]['lang_short_cut']);
	if ($g3_lang != 'en' && file_exists(PGV_ROOT.'modules/gallery3/language/mod_'.$g3_lang.'.php')) {
		require_once PGV_ROOT.'modules/gallery3/language/mod_'.$g3_lang.'.php';
	}
}

class gallery3_ModuleMenu {
	function getMenu() {
		global $TEXT_DIRECTION, $PGV_IMAGE_DIR, $PGV_IMAGES, $pgv_lang, $SEARCH_SPIDER;
		if (!file_exists(PGV_ROOT.'modules/gallery3.php') || !empty($SEARCH_SPIDER)) {
			return null;
		}
		$ff = ($TEXT_DIRECTION == 'rtl') ? '_rtl' : '';

		$menu = new Menu($pgv_lang['mod_gallery3'], 'module.php?mod=gallery3&amp;pgvaction=index', 'down');
		if (!empty($PGV_IMAGES['menu_gallery']['large'])) {
			$menu->addIcon($PGV_IMAGE_DIR.'/'.$PGV_IMAGES['menu_gallery']['large']);
		}
		$menu->addClass("menuitem{$ff}", "menuitem_hover{$ff}", "submenu{$ff}", 'icon_large_menu_gallery');

		$submenu = new Menu($pgv_lang['mod_gallery3_builtin'], 'medialist.php');
		if (!empty($PGV_IMAGES['media']['small'])) {
			$submenu->addIcon($PGV_IMAGE_DIR.'/'.$PGV_IMAGES['media']['small']);
		}
		$submenu->addClass("submenuitem{$ff}", "submenuitem_hover{$ff}", '', 'icon_small_media');
		$menu->addSubmenu($submenu);

		return $menu;
	}
}
