<?php
/**
 * PhpGedView Gallery 3 module - REST client and helpers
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

define('PGV_GALLERY3_LOADED', true);

global $language_settings, $LANGUAGE, $pgv_lang;
require_once PGV_ROOT.'modules/gallery3/language/mod_en.php';
if (isset($language_settings[$LANGUAGE]['lang_short_cut'])) {
	$g3_lang = preg_replace('/[^a-z_-]/i', '', $language_settings[$LANGUAGE]['lang_short_cut']);
	if ($g3_lang != 'en' && file_exists(PGV_ROOT.'modules/gallery3/language/mod_'.$g3_lang.'.php')) {
		require_once PGV_ROOT.'modules/gallery3/language/mod_'.$g3_lang.'.php';
	}
}

/**
 * Module configuration from modules/gallery3.php
 */
function gallery3_config() {
	static $cfg = null;
	if ($cfg === null) {
		$ini = @parse_ini_file(PGV_ROOT.'modules/gallery3.php', true);
		$g = (is_array($ini) && isset($ini['Gallery3']) && is_array($ini['Gallery3'])) ? $ini['Gallery3'] : array();
		$cfg = array(
			'rest_url'  => isset($g['rest_url']) ? trim((string)$g['rest_url']) : '',
			'api_key'   => isset($g['api_key']) ? trim((string)$g['api_key']) : '',
			'root_item' => isset($g['root_item']) ? max(1, (int)$g['root_item']) : 1,
			'cache_ttl' => isset($g['cache_ttl']) ? max(0, (int)$g['cache_ttl']) : 300,
		);
		if (!gallery3_valid_url($cfg['rest_url'])) {
			$cfg['rest_url'] = '';
		}
		$cfg['rest_url'] = rtrim($cfg['rest_url'], '/');
		if (!preg_match('/^[A-Za-z0-9]{0,64}$/', $cfg['api_key'])) {
			$cfg['api_key'] = '';
		}
	}
	return $cfg;
}

/**
 * Is Gallery 3 REST configured?  Otherwise the built-in media gallery is used.
 */
function gallery3_is_remote() {
	$cfg = gallery3_config();
	return $cfg['rest_url'] !== '' && function_exists('curl_init');
}

/**
 * Only absolute http(s) URLs with a host and without credentials are accepted.
 */
function gallery3_valid_url($url) {
	if (!is_string($url) || $url === '' || strlen($url) > 2048) {
		return false;
	}
	if (!filter_var($url, FILTER_VALIDATE_URL)) {
		return false;
	}
	$p = parse_url($url);
	return isset($p['scheme'], $p['host']) && in_array(strtolower($p['scheme']), array('http', 'https'), true)
		&& !isset($p['user']) && !isset($p['pass']);
}

/**
 * Restrict a REST URL returned by Gallery 3 to the configured REST endpoint.
 */
function gallery3_is_own_rest_url($url) {
	$cfg = gallery3_config();
	return gallery3_valid_url($url) && strpos($url, $cfg['rest_url'].'/') === 0;
}

/**
 * GET a Gallery 3 REST resource, e.g. gallery3_rest_get('item/1', array('scope'=>'direct'))
 * Returns the decoded JSON (array) or null on error.
 */
function gallery3_rest_get($resource_or_url, $params = array()) {
	$cfg = gallery3_config();
	if (!gallery3_is_remote()) {
		return null;
	}
	if (gallery3_is_own_rest_url($resource_or_url)) {
		$url = $resource_or_url;
	} else {
		if (!preg_match('#^[a-z_]+(/[0-9]+)?$#', $resource_or_url)) {
			return null;
		}
		$url = $cfg['rest_url'].'/'.$resource_or_url;
	}
	if ($params) {
		$url .= (strpos($url, '?') === false ? '?' : '&').http_build_query($params, '', '&', PHP_QUERY_RFC3986);
	}

	$cache_key = sha1($url.'|'.$cfg['api_key']);
	if ($cfg['cache_ttl'] > 0 && isset($_SESSION['gallery3_cache'][$cache_key])) {
		$c = $_SESSION['gallery3_cache'][$cache_key];
		if ($c['t'] > time() - $cfg['cache_ttl']) {
			return $c['d'];
		}
	}

	$headers = array('Accept: application/json', 'X-Gallery-Request-Method: get');
	if ($cfg['api_key'] !== '') {
		$headers[] = 'X-Gallery-Request-Key: '.$cfg['api_key'];
	}
	$ch = curl_init($url);
	curl_setopt_array($ch, array(
		CURLOPT_RETURNTRANSFER => true,
		CURLOPT_FOLLOWLOCATION => false,
		CURLOPT_CONNECTTIMEOUT => 5,
		CURLOPT_TIMEOUT        => 15,
		CURLOPT_HTTPHEADER     => $headers,
		CURLOPT_PROTOCOLS      => CURLPROTO_HTTP | CURLPROTO_HTTPS,
		CURLOPT_SSL_VERIFYPEER => true,
		CURLOPT_SSL_VERIFYHOST => 2,
		CURLOPT_USERAGENT      => 'PhpGedView-Gallery3/1.0',
	));
	$body = curl_exec($ch);
	$code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
	curl_close($ch);
	if ($body === false || $code != 200 || strlen($body) > 8388608) {
		return null;
	}
	$data = json_decode($body, true);
	if (!is_array($data)) {
		return null;
	}
	if ($cfg['cache_ttl'] > 0) {
		if (!isset($_SESSION['gallery3_cache']) || count($_SESSION['gallery3_cache']) > 200) {
			$_SESSION['gallery3_cache'] = array();
		}
		$_SESSION['gallery3_cache'][$cache_key] = array('t' => time(), 'd' => $data);
	}
	return $data;
}

/**
 * GET binary data (Gallery 3 "data" resource) with the API key.
 * Returns array('type' => mime, 'body' => bytes) for images/movies only, or null.
 */
function gallery3_rest_raw($resource, $params = array()) {
	$cfg = gallery3_config();
	if (!gallery3_is_remote() || !preg_match('#^data/[0-9]+$#', $resource)) {
		return null;
	}
	$url = $cfg['rest_url'].'/'.$resource;
	if ($params) {
		$url .= '?'.http_build_query($params, '', '&', PHP_QUERY_RFC3986);
	}
	$headers = array('X-Gallery-Request-Method: get');
	if ($cfg['api_key'] !== '') {
		$headers[] = 'X-Gallery-Request-Key: '.$cfg['api_key'];
	}
	$ch = curl_init($url);
	curl_setopt_array($ch, array(
		CURLOPT_RETURNTRANSFER => true,
		CURLOPT_FOLLOWLOCATION => false,
		CURLOPT_CONNECTTIMEOUT => 5,
		CURLOPT_TIMEOUT        => 60,
		CURLOPT_HTTPHEADER     => $headers,
		CURLOPT_PROTOCOLS      => CURLPROTO_HTTP | CURLPROTO_HTTPS,
		CURLOPT_SSL_VERIFYPEER => true,
		CURLOPT_SSL_VERIFYHOST => 2,
		CURLOPT_USERAGENT      => 'PhpGedView-Gallery3/1.1',
		CURLOPT_MAXFILESIZE    => 67108864,
	));
	$body = curl_exec($ch);
	$code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
	$type = strtolower(trim(explode(';', (string)curl_getinfo($ch, CURLINFO_CONTENT_TYPE))[0]));
	curl_close($ch);
	$allowed = array('image/jpeg', 'image/png', 'image/gif', 'image/webp', 'video/mp4', 'video/webm', 'video/ogg', 'video/x-m4v', 'video/x-flv');
	if ($body === false || $code != 200 || !in_array($type, $allowed, true)) {
		return null;
	}
	return array('type' => $type, 'body' => $body);
}

/**
 * Browser-usable image URL for an entity: the public Gallery 3 file when the item is
 * public, otherwise PhpGedView's proxy (module.php?mod=gallery3&pgvaction=image).
 * $size: thumb | resize | full.  Returns an HTML-escaped URL or ''.
 */
function gallery3_image_url($entity, $size) {
	$pub = array('thumb' => 'thumb_url_public', 'resize' => 'resize_url_public', 'full' => 'file_url_public');
	$priv = array('thumb' => 'thumb_url', 'resize' => 'resize_url', 'full' => 'file_url');
	if (!isset($pub[$size])) {
		return '';
	}
	if (!empty($entity[$pub[$size]]) && gallery3_safe_url($entity[$pub[$size]]) !== '') {
		return gallery3_safe_url($entity[$pub[$size]]);
	}
	if (!empty($entity[$priv[$size]]) && !empty($entity['id'])) {
		return 'module.php?mod=gallery3&amp;pgvaction=image&amp;item='.(int)$entity['id'].'&amp;size='.$size;
	}
	return '';
}

/**
 * Fetch several items in one request (Gallery 3 "items" resource).
 */
function gallery3_rest_items($urls) {
	$urls = array_values(array_filter((array)$urls, 'gallery3_is_own_rest_url'));
	$out = array();
	foreach (array_chunk($urls, 50) as $chunk) {
		$res = gallery3_rest_get('items', array('urls' => json_encode($chunk)));
		if (is_array($res)) {
			foreach ($res as $item) {
				if (is_array($item) && isset($item['entity'])) {
					$out[] = $item;
				}
			}
		}
	}
	return $out;
}

/**
 * Numeric item id from a Gallery 3 REST item URL.
 */
function gallery3_item_id($url) {
	return preg_match('#/item/([0-9]+)$#', (string)$url, $m) ? (int)$m[1] : 0;
}

function gallery3_h($s) {
	return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

/**
 * Safe image/link URL (http/https only) or ''.
 */
function gallery3_safe_url($url) {
	return gallery3_valid_url($url) ? gallery3_h($url) : '';
}

/**
 * Thumbnail HTML for an item entity.
 */
function gallery3_thumb_html($entity, $link) {
	$thumb = gallery3_image_url($entity, 'thumb');
	$title = isset($entity['title']) ? $entity['title'] : '';
	$img = $thumb !== '' ? '<img src="'.$thumb.'" alt="'.gallery3_h($title).'" style="max-width:200px;max-height:200px;border:0" />' : '';
	return '<a href="'.$link.'">'.$img.'<br />'.gallery3_h($title).'</a>';
}

/**
 * Base URL of the Gallery 3 installation, derived from the configured REST URL
 * (e.g. https://example.com/gallery3/index.php/rest -> https://example.com/gallery3).
 * Returns '' when no valid REST URL is configured.
 */
function gallery3_base_url() {
	$cfg = gallery3_config();
	$url = $cfg['rest_url'];
	if ($url === '') return '';
	$url = preg_replace('~/index\.php/rest$~i', '', $url);
	$url = preg_replace('~/rest$~i', '', $url);
	$url = rtrim($url, '/');
	return gallery3_valid_url($url) ? $url : '';
}

/**
 * Gallery 3 language code for the current PhpGedView language:
 * "ru" when the site is in Russian, "en" otherwise (English fallback).
 */
function gallery3_lang_code() {
	global $LANGUAGE;
	$lang = strtolower((string)$LANGUAGE);
	return ($lang == 'russian' || strpos($lang, 'ru') === 0) ? 'ru' : 'en';
}

/**
 * Add ?lang=ru|en (current PhpGedView language) to a Gallery 3 URL.
 * The Gallery 3 module "AGedView language sync" reads it and switches the gallery language.
 * Input is a raw (not HTML-escaped) URL; returns a raw URL.
 */
function gallery3_url_with_lang($url) {
	$url = (string)$url;
	if ($url === '') return '';
	$frag = '';
	$h = strpos($url, '#');
	if ($h !== false) { $frag = substr($url, $h); $url = substr($url, 0, $h); }
	// Drop an existing lang parameter if present.
	$url = preg_replace('/([?&])lang=[^&#]*&?/', '$1', $url);
	$url = rtrim($url, '?&');
	$sep = (strpos($url, '?') === false) ? '?' : '&';
	return $url.$sep.'lang='.gallery3_lang_code().$frag;
}

/**
 * Links shown above "Media gallery (built-in)":
 *  - "Gallery administration" (Gallery 3 admin panel) for site administrators only;
 *  - "Open full gallery" (Gallery 3 itself) for every logged-in user.
 * Nothing is printed for visitors or when Gallery 3 is not configured.
 */
function gallery3_user_links_html() {
	global $pgv_lang;
	$base = gallery3_base_url();
	if ($base === '' || !PGV_USER_ID) return '';
	$out = '';
	if (PGV_USER_IS_ADMIN) {
		$admin = gallery3_safe_url(gallery3_url_with_lang($base.'/index.php/admin'));
		if ($admin !== '') {
			$out .= '<p><a href="'.$admin.'">'.gallery3_h($pgv_lang['mod_gallery3_admin']).'</a></p>';
		}
	}
	$full = gallery3_safe_url(gallery3_url_with_lang($base.'/index.php'));
	if ($full !== '') {
		$out .= '<p><a href="'.$full.'">'.gallery3_h($pgv_lang['mod_gallery3_full']).'</a></p>';
	}
	return $out;
}
