<?php
/**
 * HTML5 playback of video, audio and PDF media (replaces the old Silverlight/Flash players).
 *
 * phpGedView: Genealogy Viewer
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 *
 * @package PhpGedView
 * @subpackage Media
 */

if (!defined('PGV_PHPGEDVIEW')) {
	header('HTTP/1.0 403 Forbidden');
	exit;
}

/**
 * Texts used by the player (English / Russian, English for other languages).
 */
function pgv_player_text($key) {
	global $LANGUAGE;
	static $texts = array(
		'en' => array(
			'unsupported' => 'Your browser cannot play this format. Download the file or convert it to MP4.',
			'download' => 'Download file',
			'open_new' => 'Open in a new tab',
			'pdf_fallback' => 'If the PDF is not shown here, open it in a new tab or download it.',
			'converted' => 'Playing the MP4 copy of this video.',
			'not_found' => 'The file was not found or is not accessible.',
			'external' => 'External video',
		),
		'ru' => array(
			'unsupported' => 'Этот формат браузер не воспроизводит — скачайте файл или конвертируйте в MP4.',
			'download' => 'Скачать файл',
			'open_new' => 'Открыть в новой вкладке',
			'pdf_fallback' => 'Если PDF здесь не отображается, откройте его в новой вкладке или скачайте.',
			'converted' => 'Воспроизводится MP4-копия этого видео.',
			'not_found' => 'Файл не найден или недоступен.',
			'external' => 'Внешнее видео',
		),
	);
	$lang = (isset($LANGUAGE) && $LANGUAGE === 'russian') ? 'ru' : 'en';
	return isset($texts[$lang][$key]) ? $texts[$lang][$key] : '';
}

function pgv_player_h($s) {
	return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

/**
 * Lower-case extension of a media path/URL (query string ignored).
 */
function pgv_player_ext($file) {
	$path = preg_replace('/[?#].*$/', '', (string)$file);
	$base = basename(str_replace('\\', '/', $path));
	$pos = strrpos($base, '.');
	return $pos === false ? '' : strtolower(substr($base, $pos + 1));
}

function pgv_player_is_external($file) {
	return (bool)preg_match('~^https?://~i', (string)$file);
}

/**
 * Kind of media handled by the HTML5 player: video | unplayable | audio | pdf | '' (not handled).
 */
function pgv_player_kind($file) {
	$ext = pgv_player_ext($file);
	if (in_array($ext, array('mp4', 'm4v', 'webm', 'ogv', 'mov'), true)) return 'video';
	if (in_array($ext, array('wmv', 'avi', 'flv', 'mpg', 'mpeg', 'mpe', '3gp', '3g2', 'asf', 'mkv', 'rm', 'rmvb', 'vob', 'divx', 'swf', 'mts', 'm2ts'), true)) return 'unplayable';
	if (in_array($ext, array('mp3', 'ogg', 'oga', 'wav', 'm4a', 'aac', 'flac', 'opus'), true)) return 'audio';
	if ($ext === 'pdf') return 'pdf';
	return '';
}

function pgv_player_mime($ext) {
	$map = array(
		'mp4' => 'video/mp4', 'm4v' => 'video/mp4', 'webm' => 'video/webm', 'ogv' => 'video/ogg',
		'mov' => 'video/quicktime', 'mp3' => 'audio/mpeg', 'ogg' => 'audio/ogg', 'oga' => 'audio/ogg',
		'wav' => 'audio/wav', 'm4a' => 'audio/mp4', 'aac' => 'audio/aac', 'flac' => 'audio/flac', 'opus' => 'audio/ogg',
		'pdf' => 'application/pdf',
	);
	return isset($map[$ext]) ? $map[$ext] : '';
}

/**
 * Relative local path of a media reference, or '' if it is not a safe local media path.
 * Accepts "media/x.wmv" and absolute URLs of this site (SERVER_URL . path).
 */
function pgv_player_local_path($file) {
	global $SERVER_URL;
	$file = (string)$file;
	if (pgv_player_is_external($file)) {
		if (!empty($SERVER_URL) && stripos($file, $SERVER_URL) === 0) {
			$file = substr($file, strlen($SERVER_URL));
		} else {
			return '';
		}
	}
	$file = preg_replace('/[?#].*$/', '', $file);
	$file = rawurldecode($file);
	$file = str_replace('\\', '/', $file);
	$file = ltrim($file, '/');
	if ($file === '' || strpos($file, '..') !== false || strpos($file, "\0") !== false) return '';
	return $file;
}

/**
 * Does this local media file exist (public media folder or media firewall folder)?
 */
function pgv_player_local_exists($rel) {
	global $USE_MEDIA_FIREWALL;
	if ($rel === '') return false;
	if (is_file($rel)) return true;
	if (!empty($USE_MEDIA_FIREWALL) && function_exists('get_media_firewall_path')) {
		$p = get_media_firewall_path($rel);
		if (is_file($p)) return true;
	}
	return false;
}

/**
 * URL a browser can use for a local media file (relative to the site root).
 */
function pgv_player_local_url($rel) {
	$parts = explode('/', $rel);
	foreach ($parts as $k => $p) $parts[$k] = rawurlencode($p);
	return implode('/', $parts);
}

/**
 * If a non-playable video has a converted copy with the same base name (.mp4, .m4v, .webm)
 * in the same folder, return that copy's relative path, otherwise ''.
 */
function pgv_player_sibling_playable($rel) {
	if ($rel === '') return '';
	$pos = strrpos($rel, '.');
	if ($pos === false) return '';
	$stem = substr($rel, 0, $pos);
	foreach (array('mp4', 'm4v', 'webm') as $ext) {
		foreach (array($ext, strtoupper($ext)) as $e) {
			if (pgv_player_local_exists($stem.'.'.$e)) return $stem.'.'.$e;
		}
	}
	return '';
}

function pgv_player_download_link($url, $label = '') {
	if ($label === '') $label = pgv_player_text('download');
	return '<a class="pgv_player_download" href="'.pgv_player_h($url).'" download>'.pgv_player_h($label).'</a>';
}

/**
 * HTML for a media file: <video>/<audio>, PDF <iframe>, or a message with a download link.
 * $file is the media path as stored by PGV (e.g. media/Esterrs_dance.wmv) or a URL.
 * $context: 'popup' (lightbox iframe / popup window) or 'inline' (media detail page).
 */
function pgv_player_html($file, $context = 'popup') {
	$kind = pgv_player_kind($file);
	$external = pgv_player_is_external($file);
	$rel = pgv_player_local_path($file);
	$css = '<style type="text/css">'
		.'.pgv_player{text-align:center;margin:6px auto;max-width:100%;}'
		.'.pgv_player video{max-width:100%;max-height:70vh;background:#000;}'
		.'.pgv_player audio{width:90%;max-width:480px;}'
		.'.pgv_player iframe.pgv_pdf{width:100%;height:75vh;min-height:400px;border:0;background:#fff;}'
		.'.pgv_player .pgv_player_msg{padding:14px;margin:8px auto;max-width:520px;border:1px solid #888;}'
		.'.pgv_player .pgv_player_links{margin:6px 0;}'
		.'.pgv_player .pgv_player_links a{margin:0 8px;}'
		.'</style>';

	// External URLs
	if ($external && $rel === '') {
		if (preg_match('~^https?://(?:www\.)?(?:youtube\.com/watch\?.*v=|youtu\.be/)([A-Za-z0-9_-]{6,20})~i', $file, $m)) {
			return $css.'<div class="pgv_player"><iframe width="560" height="315" style="max-width:100%;border:0" src="https://www.youtube.com/embed/'.pgv_player_h($m[1]).'" allowfullscreen="allowfullscreen"></iframe></div>';
		}
		$url = $file;
		if (!preg_match('~^https?://~i', $url)) return '';
		if ($kind === 'video') {
			return $css.'<div class="pgv_player"><video controls="controls" preload="metadata" src="'.pgv_player_h($url).'"></video></div>';
		}
		if ($kind === 'audio') {
			return $css.'<div class="pgv_player"><audio controls="controls" preload="metadata" src="'.pgv_player_h($url).'"></audio></div>';
		}
		return $css.'<div class="pgv_player"><div class="pgv_player_links"><a href="'.pgv_player_h($url).'" target="_blank" rel="noopener">'.pgv_player_h(pgv_player_text('open_new')).'</a></div></div>';
	}

	if ($rel === '' || $kind === '') {
		return $css.'<div class="pgv_player"><div class="pgv_player_msg">'.pgv_player_h(pgv_player_text('not_found')).'</div></div>';
	}

	$url = pgv_player_local_url($rel);
	$note = '';
	if ($kind === 'unplayable') {
		$sib = pgv_player_sibling_playable($rel);
		if ($sib !== '') {
			$kind = 'video';
			$url_play = pgv_player_local_url($sib);
			$note = '<div class="pgv_player_links"><small>'.pgv_player_h(pgv_player_text('converted')).'</small></div>';
		}
	}
	if (!isset($url_play)) $url_play = $url;

	$out = $css.'<div class="pgv_player pgv_player_'.$kind.'">';
	switch ($kind) {
	case 'video':
		$mime = pgv_player_mime(pgv_player_ext($url_play));
		$out .= '<video controls="controls" preload="metadata" playsinline="playsinline">'
			.'<source src="'.pgv_player_h($url_play).'"'.($mime !== '' ? ' type="'.$mime.'"' : '').' />'
			.'</video>'.$note;
		$out .= '<div class="pgv_player_links">'.pgv_player_download_link($url);
		if ($url_play !== $url) $out .= pgv_player_download_link($url_play, basename($url_play));
		$out .= '</div>';
		break;
	case 'audio':
		$mime = pgv_player_mime(pgv_player_ext($rel));
		$out .= '<audio controls="controls" preload="metadata">'
			.'<source src="'.pgv_player_h($url).'"'.($mime !== '' ? ' type="'.$mime.'"' : '').' />'
			.'</audio>';
		$out .= '<div class="pgv_player_links">'.pgv_player_download_link($url).'</div>';
		break;
	case 'pdf':
		$out .= '<iframe class="pgv_pdf" src="'.pgv_player_h($url).'" title="PDF"></iframe>';
		$out .= '<div class="pgv_player_links"><small>'.pgv_player_h(pgv_player_text('pdf_fallback')).'</small><br />'
			.'<a href="'.pgv_player_h($url).'" target="_blank" rel="noopener">'.pgv_player_h(pgv_player_text('open_new')).'</a>'
			.pgv_player_download_link($url).'</div>';
		break;
	default:
		$out .= '<div class="pgv_player_msg">'.pgv_player_h(pgv_player_text('unsupported'))
			.'<div class="pgv_player_links">'.pgv_player_download_link($url).'</div></div>';
	}
	$out .= '</div>';
	return $out;
}
