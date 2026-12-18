<?php
/**
 * fix22: all media files linked to one fact/event, shown as a strip.
 * - desktop: column to the right of the fact text
 * - mobile (<=768px): below the fact
 * - many files: horizontal scrolling strip (swipe), left/right arrows on desktop
 * - click opens the file in the lightbox (images as image gallery, other files in the HTML5 player)
 * Privacy: same checks as print_media_links() (showFact / showFactDetails for OBJE, displayDetailsById).
 */

if (!defined('PGV_PHPGEDVIEW')) {
	header('HTTP/1.0 403 Forbidden');
	exit;
}

/**
 * Collect OBJE references inside a fact record, at every level below the fact line.
 * Returns list of array('id'=>media xref or '', 'file'=>..., 'title'=>..., 'rec'=>OBJE subrecord).
 */
function pgv_fact_media_collect($factrec) {
	global $TBLPREFIX, $GEDCOM;
	$items = array();
	$lines = preg_split("/\r\n|\r|\n/", trim($factrec));
	$n = count($lines);
	if ($n < 2) return $items;
	$seen = array();
	for ($i = 1; $i < $n; $i++) {
		if (!preg_match('/^(\d+) OBJE(?: +(.*))?\s*$/', $lines[$i], $m)) continue;
		$level = (int)$m[1];
		$val = isset($m[2]) ? trim($m[2]) : '';
		// sub-record of this OBJE
		$sub = $lines[$i];
		for ($j = $i + 1; $j < $n; $j++) {
			if (preg_match('/^(\d+) /', $lines[$j], $lm) && (int)$lm[1] <= $level) break;
			$sub .= "\n".$lines[$j];
		}
		if (preg_match('/^@(.+)@$/', $val, $mm)) {
			$id = trim($mm[1]);
			if (isset($seen['@'.$id])) continue;
			$seen['@'.$id] = true;
			$items[] = array('id'=>$id, 'file'=>'', 'title'=>'', 'rec'=>$sub);
		} else {
			$file = get_gedcom_value('FILE', 1, $sub, '', false);
			if ($file === '') continue;
			if (isset($seen['F'.$file])) continue;
			$seen['F'.$file] = true;
			$title = get_gedcom_value('TITL', 1, $sub, '', false);
			if ($title === '') $title = get_gedcom_value('FILE:TITL', 1, $sub, '', false);
			$items[] = array('id'=>'', 'file'=>$file, 'title'=>$title, 'rec'=>$sub);
		}
	}
	// resolve linked media records
	$out = array();
	foreach ($items as $it) {
		if ($it['id'] !== '') {
			if (!displayDetailsById($it['id'], 'OBJE')) continue;
			$row = PGV_DB::prepare("SELECT m_titl, m_file, m_gedrec FROM {$TBLPREFIX}media WHERE m_media=? AND m_gedfile=?")
				->execute(array($it['id'], PGV_GED_ID))->fetchOneRow(PDO::FETCH_ASSOC);
			if (!$row && PGV_USER_CAN_EDIT) {
				$mediarec = find_updated_record($it['id'], PGV_GED_ID);
				if ($mediarec) {
					$row = array('m_file'=>get_gedcom_value('FILE', 1, $mediarec), 'm_titl'=>get_gedcom_value('TITL', 1, $mediarec), 'm_gedrec'=>$mediarec);
					if (empty($row['m_titl'])) $row['m_titl'] = get_gedcom_value('FILE:TITL', 1, $mediarec);
				}
			}
			if (!$row || empty($row['m_file'])) continue;
			$it['file'] = $row['m_file'];
			$it['title'] = $row['m_titl'];
			$it['rec'] = $row['m_gedrec'];
		}
		if ($it['title'] === '' || $it['title'] === null) $it['title'] = basename($it['file']);
		$out[] = $it;
	}
	return $out;
}

/** kind of a media file: image, video, audio, pdf, other */
function pgv_fact_media_kind($file) {
	$f = preg_replace('/[?#].*$/', '', $file);
	if (preg_match('/\.(jpe?g|gif|png|webp|bmp)$/i', $f)) return 'image';
	if (preg_match('/\.(wmv|avi|mp4|m4v|webm|ogv|mov|mpg|mpeg|mpe|3gp|3g2|asf|mkv|rm|rmvb|vob|divx|flv)$/i', $f)) return 'video';
	if (preg_match('/\.(mp3|ogg|oga|wav|m4a|aac|flac|opus)$/i', $f)) return 'audio';
	if (preg_match('/\.pdf$/i', $f)) return 'pdf';
	return 'other';
}

/** URL that shows this media item inside the lightbox iframe (HTML5 player) */
function pgv_fact_media_player_url($file) {
	global $SERVER_URL;
	$full = isFileExternal($file) ? $file : $SERVER_URL.$file;
	$kind = pgv_fact_media_kind($file);
	if ($kind === 'pdf') return 'module.php?mod=JWplayer&pgvaction=pdfView&pdfView='.encrypt($full);
	if ($kind === 'video' || $kind === 'audio') return 'module.php?mod=JWplayer&pgvaction=wmvVideo&wmvVideo='.encrypt($full);
	return $file;
}

/**
 * Print the strip of all media of a fact. Returns true if something was printed.
 */
function pgv_print_fact_media_strip($factrec, $pid, $linenum, $items=null) {
	global $MULTI_MEDIA, $TEXT_DIRECTION, $SEARCH_SPIDER, $USE_MEDIA_VIEWER, $THUMBNAIL_WIDTH, $GEDCOM;
	global $LB_URL_WIDTH, $LB_URL_HEIGHT, $PGV_IMAGE_DIR, $PGV_IMAGES;
	static $strip_no = 0;

	if (!$MULTI_MEDIA) return false;
	if (!showFact('OBJE', $pid)) return false;
	if (!showFactDetails('OBJE', $pid)) return false;
	if ($items === null) $items = pgv_fact_media_collect($factrec);
	if (count($items) == 0) return false;

	require_once PGV_ROOT.'modules/lightbox/lb_defaultconfig.php';
	$strip_no++;
	$group = 'pgvfact'.$strip_no;
	$lbw = empty($LB_URL_WIDTH) ? 900 : (int)$LB_URL_WIDTH;
	$lbh = empty($LB_URL_HEIGHT) ? 650 : (int)$LB_URL_HEIGHT;

	echo '<div class="pgv_fmedia" id="'.$group.'">';
	echo '<button type="button" class="pgv_fmedia_arrow pgv_fmedia_prev noprint" aria-label="&#8592;" onclick="return pgvFmediaScroll(this,-1);">&#10094;</button>';
	echo '<div class="pgv_fmedia_strip">';
	foreach ($items as $k => $it) {
		$file = $it['file'];
		$main = check_media_depth($file, 'NOTRUNC');
		$kind = pgv_fact_media_kind($file);
		$thumb = thumbnail_file($main, true, false, $pid);
		$external = isFileExternal($file);
		$title = $it['title'];
		$rev = ($it['id'] !== '' ? $it['id'] : '').'::'.$GEDCOM.'::'.PrintReady(htmlspecialchars($title, ENT_COMPAT, 'UTF-8'));
		$href = '';
		$attr = '';
		if ($SEARCH_SPIDER) {
			$href = '';
		} else if (PGV_USE_LIGHTBOX && $kind === 'image') {
			$href = $main;
			$attr = ' rel="clearbox['.$group.']" rev="'.htmlspecialchars($rev, ENT_COMPAT, 'UTF-8').'"';
		} else if (PGV_USE_LIGHTBOX) {
			// non-image files: shown in the HTML5 player inside the lightbox; same gallery as the images of this fact
			$href = ($kind === 'image') ? $main : pgv_fact_media_player_url($main);
			$attr = ' rel="clearbox['.$group.']" rev="'.htmlspecialchars($rev, ENT_COMPAT, 'UTF-8').'"';
		} else if ($it['id'] !== '' && $USE_MEDIA_VIEWER) {
			$href = 'mediaviewer.php?mid='.$it['id'];
		} else {
			$href = $main;
			$attr = ' target="_blank"';
		}
		$showThumb = $external || media_exists($thumb) || $kind !== 'image';
		echo '<div class="pgv_fmedia_item pgv_fmedia_'.$kind.'">';
		$open = $href !== '' ? '<a href="'.encode_url($href).'"'.$attr.' title="'.PrintReady(htmlspecialchars($title, ENT_COMPAT, 'UTF-8')).'">' : '<span>';
		$close = $href !== '' ? '</a>' : '</span>';
		echo $open;
		echo '<span class="pgv_fmedia_thumb">';
		if ($showThumb) {
			echo '<img src="'.htmlspecialchars($thumb, ENT_COMPAT, 'UTF-8').'" class="thumbnail" alt="'.PrintReady(htmlspecialchars($title, ENT_COMPAT, 'UTF-8')).'" />';
		}
		if ($kind === 'video') echo '<span class="pgv_fmedia_play">&#9654;</span>';
		if ($kind === 'audio') echo '<span class="pgv_fmedia_badge">&#9835;</span>';
		echo '</span>';
		echo '<span class="pgv_fmedia_title">'.PrintReady(htmlspecialchars($title, ENT_COMPAT, 'UTF-8')).'</span>';
		echo $close;
		echo '</div>';
	}
	echo '</div>';
	echo '<button type="button" class="pgv_fmedia_arrow pgv_fmedia_next noprint" aria-label="&#8594;" onclick="return pgvFmediaScroll(this,1);">&#10095;</button>';
	echo '</div>';
	pgv_fact_media_script();
	return true;
}

function pgv_fact_media_script() {
	static $done = false;
	if ($done) return;
	$done = true;
	?>
<script type="text/javascript">
//<![CDATA[
function pgvFmediaScroll(btn, dir) {
	var box = btn.parentNode;
	var strip = null, kids = box.childNodes;
	for (var i = 0; i < kids.length; i++) if (kids[i].className && (' ' + kids[i].className + ' ').indexOf(' pgv_fmedia_strip ') >= 0) strip = kids[i];
	if (strip) {
		var step = Math.max(120, Math.round(strip.clientWidth * 0.8)) * dir;
		if (strip.scrollBy) strip.scrollBy({ left: step, behavior: 'smooth' }); else strip.scrollLeft += step;
	}
	return false;
}
function pgvFmediaUpdate() {
	var boxes = document.querySelectorAll ? document.querySelectorAll('.pgv_fmedia') : [];
	for (var i = 0; i < boxes.length; i++) {
		var strip = boxes[i].querySelector('.pgv_fmedia_strip');
		if (!strip) continue;
		if (strip.scrollWidth > strip.clientWidth + 2) boxes[i].className = boxes[i].className.replace(/ ?pgv_fmedia_many/g, '') + ' pgv_fmedia_many';
		else boxes[i].className = boxes[i].className.replace(/ ?pgv_fmedia_many/g, '');
	}
}
if (window.addEventListener) { window.addEventListener('load', pgvFmediaUpdate); window.addEventListener('resize', pgvFmediaUpdate); }
// Fact media in the lightbox: non-image files of the same strip join the image gallery of that strip,
// so the arrows of the lightbox move through all files of the fact.
(function () {
	function hasClass(el, c) { return el && (' ' + el.className + ' ').indexOf(' ' + c + ' ') >= 0; }
	function stripOf(a) { for (var e = a; e; e = e.parentNode) if (hasClass(e, 'pgv_fmedia')) return e; return null; }
	function groupOf(rel) {
		if (!rel) return null;
		var m = /^clearbox\[([^,\]]+)/.exec(rel);
		return m ? m[1].replace(/^\s+|\s+$/g, '') : null;
	}
	function isUrlRel(rel) { return /^clearbox\(/.test(rel || ''); }
	function patch() {
		if (typeof CB_ClickIMG != 'function' || typeof CB_LoadImage != 'function') return false;
		if (CB_ClickIMG._pgvFmedia) return true;
		var origClick = CB_ClickIMG;
		var wrapped = function (a) {
			var r = origClick.apply(this, arguments);
			try { pgvFmediaMark(); } catch (e) {}
			return r;
		};
		wrapped._pgvFmedia = true;
		CB_ClickIMG = wrapped;
		var origLoad = CB_LoadImage;
		CB_LoadImage = function (a) {
			try {
				var idx = a ? parseInt(a) : CB_ActImgId;
				var item = CB_Gallery && CB_Gallery[idx];
				if (item && item.pgvUrl) { try { pgvFmediaShowUrl(idx, item); } catch (e) {} return; }
				pgvFmediaHideUrl();
			} catch (e) {}
			return origLoad.apply(this, arguments);
		};
		return true;
	}
	function pgvFmediaMark() {
		if (!CB_Gallery || !CB_Gallery.length) return;
		var g = CB_Gallery[0][0];
		if (!g || String(g).indexOf('pgvfact') !== 0) return;
		var links = document.getElementsByTagName('a');
		for (var k = 1; k < CB_Gallery.length; k++) {
			var href = CB_Gallery[k][0];
			CB_Gallery[k].pgvUrl = /module\.php\?mod=JWplayer/i.test(String(href)) || !/\.(jpe?g|gif|png|webp|bmp)(\?.*)?$/i.test(String(href));
		}
	}
	function pgvFmediaFrame() {
		var f = document.getElementById('CB_FmediaFrame');
		if (!f) {
			f = document.createElement('iframe');
			f.id = 'CB_FmediaFrame';
			f.setAttribute('frameborder', '0');
			f.style.position = 'absolute';
			f.style.border = '0';
			f.style.background = '#000';
			f.style.display = 'none';
			var c = document.getElementById('CB_ImgContainer');
			if (c) c.appendChild(f);
		}
		return f;
	}
	function pgvFmediaHideUrl() {
		var f = document.getElementById('CB_FmediaFrame');
		if (f) { f.style.display = 'none'; f.removeAttribute('data-pgv-src'); f.src = 'about:blank'; }
		var img = document.getElementById('CB_Image');
		if (img) img.style.visibility = '';
	}
	// keep the window centred and the player frame the chosen size (the animation may stop early)
	function pgvFmediaPlace(w, h) {
		try {
			if (!pgvFmediaCurrentIsUrl()) return;
			CB_ImgWidth = w; CB_ImgHeight = h; CB_ImgWidthOld = w; CB_ImgHeightOld = h;
			var img = document.getElementById('CB_Image');
			img.style.width = w + 'px'; img.style.height = h + 'px';
			CB_ImgCont.style.height = (h + 2 * CB_ImgBorder) + 'px';
			var f = document.getElementById('CB_FmediaFrame');
			if (f) { f.style.width = w + 'px'; f.style.height = h + 'px'; }
			CB_SetMargins();
		} catch (e) {}
	}
	function pgvFmediaShowUrl(idx, item) {
		CB_ActImgId = idx;
		try { CB_SlideShowStop(); } catch (e) {}
		// fit into the browser window together with the lightbox frame, title and navigation bar
		var chromeX = 2 * (CB_RoundPix + CB_ImgBorder + CB_Padd + CB_WinPadd) + 16;
		var chromeY = 2 * (CB_RoundPix + CB_ImgBorder + CB_Padd + CB_WinPadd) + 3 * CB_TextH + 10;
		var w = Math.max(200, Math.min(900, BrSizeX - chromeX)), h = Math.max(150, Math.min(620, BrSizeY - chromeY));
		CB_ImgWidth = w; CB_ImgHeight = h;
		CB_ImgWidthOld = w; CB_ImgHeightOld = h;
		var img = document.getElementById('CB_Image');
		img.style.width = w + 'px'; img.style.height = h + 'px';
		img.style.display = 'block'; img.style.visibility = 'hidden';
		CB_ImgCont.style.height = (h + 2 * CB_ImgBorder) + 'px';
		var f = pgvFmediaFrame();
		f.style.top = CB_ImgBorder + 'px'; f.style.left = CB_ImgBorder + 'px';
		f.style.width = w + 'px'; f.style.height = h + 'px';
		f.style.display = 'block';
		f.setAttribute('data-pgv-src', item[0]);
		f.src = item[0];
		CB_LoadingImg.style.visibility = 'hidden';
		document.getElementById('CB_Text').innerHTML = item[1] ? item[1] : '';
		CB_Txt.style.visibility = 'visible';
		// CB_WindowResizeX/Y read CB_TimerX/CB_TimerY before they are ever set when the size
		// does not change; define them so the animation cannot throw
		try { if (typeof CB_TimerX == 'undefined') CB_TimerX = null; } catch (e) { window.CB_TimerX = null; }
		try { if (typeof CB_TimerY == 'undefined') CB_TimerY = null; } catch (e) { window.CB_TimerY = null; }
		try { CB_AnimatePlease(); } catch (e) {}
		pgvFmediaPlace(w, h);
		setTimeout(function () { pgvFmediaPlace(w, h); try { CB_PrevNext(); } catch (e) {} }, 400);
		setTimeout(function () { pgvFmediaPlace(w, h); }, 1200);
	}
	// image after a url item: hide the player frame
	function pgvFmediaCurrentIsUrl() {
		try { var it = CB_Gallery && CB_Gallery[CB_ActImgId]; return !!(it && it.pgvUrl && CB_Gallery[0] && String(CB_Gallery[0][0]).indexOf('pgvfact') === 0); } catch (e) { return false; }
	}
	function pgvFmediaReveal(item) {
		// the window animation has finished: put the player frame back over the (blank) image
		var w = CB_ImgWidth, h = CB_ImgHeight;
		var img = document.getElementById('CB_Image');
		if (img) img.style.visibility = 'hidden';
		var f = pgvFmediaFrame();
		f.style.top = CB_ImgBorder + 'px'; f.style.left = CB_ImgBorder + 'px';
		f.style.width = w + 'px'; f.style.height = h + 'px';
		f.style.display = 'block';
		if (f.getAttribute('data-pgv-src') !== item[0]) { f.setAttribute('data-pgv-src', item[0]); f.src = item[0]; }
		CB_LoadingImg.style.visibility = 'hidden';
		if (item[1]) document.getElementById('CB_Text').innerHTML = item[1];
		CB_Txt.style.visibility = 'visible';
		try { CB_PrevNext(); } catch (e) {}
	}
	function hookShow() {
		if (typeof CB_ShowImage != 'function' || CB_ShowImage._pgvFmedia) return;
		var orig = CB_ShowImage;
		var w = function () {
			// fix22: when the animation ends, ClearBox shows the gallery address as an image;
			// for a video/audio/pdf of a fact strip show the player frame instead
			if (pgvFmediaCurrentIsUrl()) {
				var item = CB_Gallery[CB_ActImgId], saved = item[0], r;
				item[0] = (typeof CB_PicDir != 'undefined' ? CB_PicDir : 'modules/lightbox/pic/') + 'blank.gif';
				try { r = orig.apply(this, arguments); } finally { item[0] = saved; }
				try { pgvFmediaReveal(item); } catch (e) {}
				return r;
			}
			try { pgvFmediaHideUrl(); } catch (e) {}
			return orig.apply(this, arguments);
		};
		w._pgvFmedia = true;
		CB_ShowImage = w;
	}
	function hookClose() {
		if (typeof CB_Close != 'function' || CB_Close._pgvFmedia) return;
		var orig = CB_Close;
		var w = function () { try { pgvFmediaHideUrl(); } catch (e) {} return orig.apply(this, arguments); };
		w._pgvFmedia = true;
		CB_Close = w;
	}
	function init() { if (patch()) { hookShow(); hookClose(); } }
	if (window.addEventListener) window.addEventListener('load', function () { setTimeout(init, 50); });
	else if (window.attachEvent) window.attachEvent('onload', function () { setTimeout(init, 50); });
})();
//]]>
</script>
	<?php
}

/* ======================================================================
 * fix23: main image of a fact + other files in a strip; edit form controls.
 * The main file is stored as a custom sub-tag of the fact:  "2 _PGVMAIN @Mxx@"
 * (custom underscore tags are ignored by other GEDCOM programs and by PGV
 * display; the order of the OBJE links is not changed). Without this tag the
 * main file is the first image, as before fix22.
 * ==================================================================== */

/** stored main media id of a fact record, or '' */
function pgv_fact_main_stored($factrec) {
	if (preg_match('/\n(\d+) _PGVMAIN +@([^@]+)@/', "\n".trim($factrec), $m)) return trim($m[2]);
	return '';
}

/** index of the main item in the collected list */
function pgv_fact_main_index($items, $factrec) {
	$stored = pgv_fact_main_stored($factrec);
	if ($stored !== '') {
		foreach ($items as $k => $it) if ($it['id'] === $stored) return $k;
	}
	foreach ($items as $k => $it) if (pgv_fact_media_kind($it['file']) === 'image') return $k;
	return 0;
}

/**
 * Show the main file of a fact as before fix22 (print_media_links) and the other
 * files as a scrolling strip to its right (below it on phones).
 */
function pgv_print_fact_media($factrec, $pid, $linenum) {
	global $MULTI_MEDIA;
	if (!$MULTI_MEDIA) return false;
	if (!showFact('OBJE', $pid)) return false;
	if (!showFactDetails('OBJE', $pid)) return false;
	$items = pgv_fact_media_collect($factrec);
	if (count($items) == 0) {
		// nothing usable collected (e.g. inline objects): old behaviour
		print_media_links($factrec, 2, $pid);
		return false;
	}
	$mainIdx = pgv_fact_main_index($items, $factrec);
	$main = $items[$mainIdx];
	$others = array();
	foreach ($items as $k => $it) if ($k != $mainIdx) $others[] = $it;
	if (count($others) == 0) {
		pgv_print_main_media_old($main, $pid);
		return true;
	}
	echo '<div class="pgv_fmedia_wrap">';
	echo '<div class="pgv_fmedia_main">';
	pgv_print_main_media_old($main, $pid);
	echo '</div>';
	pgv_print_fact_media_strip($factrec, $pid, $linenum, $others);
	echo '</div>';
	return true;
}

/** main file rendered with the original print_media_links() (same markup as before fix22) */
function pgv_print_main_media_old($it, $pid) {
	if ($it['id'] !== '') {
		print_media_links("1 FACT\n2 OBJE @".$it['id']."@", 2, $pid);
		return;
	}
	// inline object (no media record): let the original function render the sub-record
	print_media_links("1 FACT\n".$it['rec'], 2, $pid);
}

/* ---------------- fix23: edit / add fact form ---------------- */

function pgv_fact_media_lang($key) {
	global $pgv_lang;
	$def = array(
		'pgv_fact_main' => 'Main',
		'pgv_fact_unlink' => 'Remove',
		'pgv_fact_unlink_confirm' => 'Remove this file from this event? The file itself stays on the server.',
		'pgv_fact_undo' => 'Undo',
		'pgv_fact_removed' => 'will be removed on save',
	);
	return isset($pgv_lang[$key]) ? $pgv_lang[$key] : $def[$key];
}

/** the fact sub-record currently edited (edit form), or '' */
function pgv_edit_current_factrec() {
	global $gedrec, $linenum, $action;
	if ($action !== 'edit' || !isset($gedrec) || !is_numeric($linenum)) return '';
	$lines = explode("\n", $gedrec);
	$n = (int)$linenum;
	if (!isset($lines[$n]) || !preg_match('/^(\d+) /', $lines[$n], $m)) return '';
	$lvl = (int)$m[1];
	$rec = $lines[$n];
	for ($i = $n + 1; $i < count($lines); $i++) {
		if (preg_match('/^(\d+) /', $lines[$i], $mm) && (int)$mm[1] <= $lvl) break;
		$rec .= "\n".$lines[$i];
	}
	return $rec;
}

/** which media id is the main one in the edited fact (stored, else first image, else first) */
function pgv_edit_main_id() {
	static $done = false, $id = '';
	if ($done) return $id;
	$done = true;
	$rec = pgv_edit_current_factrec();
	if ($rec === '') return $id;
	$stored = pgv_fact_main_stored($rec);
	$ids = array(); $firstImage = '';
	if (preg_match_all('/\n2 OBJE +@([^@]+)@/', "\n".$rec, $m)) $ids = $m[1];
	if ($stored !== '' && in_array($stored, $ids)) { $id = $stored; return $id; }
	foreach ($ids as $mid) {
		$row = GedcomRecord::getInstance($mid);
		if ($row) {
			$f = get_gedcom_value('FILE', 1, $row->getGedcomRecord());
			if ($f && pgv_fact_media_kind($f) === 'image') { $firstImage = $mid; break; }
		}
	}
	$id = $firstImage !== '' ? $firstImage : (count($ids) ? $ids[0] : '');
	return $id;
}

/** controls printed in an OBJE row of the edit/add fact form */
function pgv_edit_obje_controls($element_id, $level, $value) {
	global $action;
	if ($level < 2) return; // only media linked to a fact/event
	if ($action !== 'edit' && $action !== 'add') return;
	$value = trim($value);
	$isNew = ($value === '' || $value === 'new');
	$mainId = ($action === 'edit') ? pgv_edit_main_id() : '';
	$checked = (!$isNew && $mainId !== '' && $value === $mainId) ? ' checked="checked"' : '';
	$eid = htmlspecialchars($element_id, ENT_COMPAT, 'UTF-8');
	echo '<span class="pgv_obje_ctl pgv_obje_mainctl"'.($isNew ? ' style="display:none;"' : '').'>';
	echo '<label><input type="radio" name="pgv_fact_main" value="'.htmlspecialchars($isNew ? '' : $value, ENT_COMPAT, 'UTF-8').'"'.$checked.' data-for="'.$eid.'" /> ';
	echo PrintReady(pgv_fact_media_lang('pgv_fact_main')).'</label></span>';
	if (!$isNew) {
		echo '<span class="pgv_obje_ctl"><button type="button" class="pgv_obje_unlink" data-for="'.$eid.'">'.PrintReady(pgv_fact_media_lang('pgv_fact_unlink')).'</button>';
		echo '<button type="button" class="pgv_obje_undo" data-for="'.$eid.'" style="display:none;">'.PrintReady(pgv_fact_media_lang('pgv_fact_undo')).'</button></span>';
		echo '<input type="hidden" name="pgv_obje_unlink[]" value="" disabled="disabled" data-for="'.$eid.'" class="pgv_obje_unlinkflag" />';
	}
	pgv_edit_obje_script();
}

function pgv_edit_obje_script() {
	static $done = false;
	if ($done) return;
	$done = true;
	$confirm = json_encode(pgv_fact_media_lang('pgv_fact_unlink_confirm'), JSON_UNESCAPED_UNICODE);
	// hidden field: remember that the form contained the controls (so "no radio chosen" is meaningful)
	echo '<input type="hidden" name="pgv_fact_main_form" value="1" />';
	?>
<script type="text/javascript">
//<![CDATA[
(function () {
	var CONFIRM = <?php echo $confirm; ?>;
	function rowOf(el) { while (el && el.tagName != 'TR') el = el.parentNode; return el; }
	function inputOfRow(row) { if (!row) return null; var ins = row.getElementsByTagName('input'); for (var i = 0; i < ins.length; i++) if (ins[i].name == 'text[]') return ins[i]; return null; }
	function trim(s) { return (s || '').replace(/^\s+|\s+$/g, ''); }
	function hasClass(el, c) { return el && (' ' + el.className + ' ').indexOf(' ' + c + ' ') >= 0; }
	function q(row, sel) { return row.querySelector ? row.querySelector(sel) : null; }
	function syncRow(row) {
		var inp = inputOfRow(row); if (!inp) return;
		var r = q(row, 'input[name="pgv_fact_main"]'); if (!r) return;
		var v = trim(inp.getAttribute('data-pgv-orig') !== null && hasClass(row, 'pgv_obje_removed') ? inp.getAttribute('data-pgv-orig') : inp.value);
		r.value = v;
		var box = r.parentNode.parentNode;
		if (box && !hasClass(row, 'pgv_obje_removed')) box.style.display = (v && v != 'new') ? '' : 'none';
	}
	function mark(btn, removed) {
		var row = rowOf(btn), inp = inputOfRow(row); if (!inp) return;
		var r = q(row, 'input[name="pgv_fact_main"]');
		if (removed) {
			if (inp.getAttribute('data-pgv-orig') === null) inp.setAttribute('data-pgv-orig', inp.value);
			inp.value = ''; // empty OBJE link: dropped by the form on save; arrays stay aligned
			if (r && r.checked) r.checked = false;
			if (r) r.disabled = true;
			if (!hasClass(row, 'pgv_obje_removed')) row.className += ' pgv_obje_removed';
		} else {
			if (inp.getAttribute('data-pgv-orig') !== null) inp.value = inp.getAttribute('data-pgv-orig');
			if (r) r.disabled = false;
			row.className = row.className.replace(/\s*pgv_obje_removed/g, '');
		}
		var u = q(row, '.pgv_obje_unlink'), un = q(row, '.pgv_obje_undo');
		if (u) u.style.display = removed ? 'none' : '';
		if (un) un.style.display = removed ? '' : 'none';
	}
	function onClick(e) {
		var t = e.target || e.srcElement;
		if (!t) return;
		if (hasClass(t, 'pgv_obje_unlink')) {
			if (window.confirm(CONFIRM)) mark(t, true);
			if (e.preventDefault) e.preventDefault();
			return false;
		} else if (hasClass(t, 'pgv_obje_undo')) {
			mark(t, false);
			if (e.preventDefault) e.preventDefault();
			return false;
		}
	}
	function syncAll() {
		var rs = document.getElementsByName('pgv_fact_main');
		for (var i = 0; i < rs.length; i++) syncRow(rowOf(rs[i]));
	}
	if (document.addEventListener) document.addEventListener('click', onClick, false); else document.attachEvent('onclick', onClick);
	// new media chosen in an empty row (autocomplete / find / paste): show its "Main" radio
	setInterval(syncAll, 700);
	var forms = document.getElementsByTagName('form');
	for (var i = 0; i < forms.length; i++) {
		if (!forms[i].elements['pgv_fact_main_form']) continue;
		var prev = forms[i].onsubmit;
		forms[i].onsubmit = function (ev) { syncAll(); return prev ? prev.call(this, ev) : true; };
	}
})();
//]]>
</script>
	<?php
}

/**
 * Apply the edit-form choices to the saved record $newged (whole INDI/FAM record).
 * $startLine: line index where the edited fact begins in $newged.
 * - unlink: remove the OBJE (with its sub-lines) of this fact only; media record/file untouched
 * - main: store "<level+1> _PGVMAIN @id@" in the fact
 */
function pgv_apply_fact_media_choices($newged, $startLine) {
	if (empty($_REQUEST['pgv_fact_main_form'])) return $newged;
	$lines = explode("\n", rtrim($newged, "\n"));
	if (!isset($lines[$startLine]) || !preg_match('/^(\d+) /', $lines[$startLine], $m)) return $newged;
	$lvl = (int)$m[1];
	if ($lvl < 1) return $newged;
	$end = count($lines);
	for ($i = $startLine + 1; $i < count($lines); $i++) {
		if (preg_match('/^(\d+) /', $lines[$i], $mm) && (int)$mm[1] <= $lvl) { $end = $i; break; }
	}
	$sub = $lvl + 1;
	// unlink
	$unlink = array();
	if (!empty($_REQUEST['pgv_obje_unlink']) && is_array($_REQUEST['pgv_obje_unlink'])) {
		foreach ($_REQUEST['pgv_obje_unlink'] as $u) { $u = trim($u, " @\t\r\n"); if ($u !== '') $unlink[] = $u; }
	}
	if ($unlink) {
		$keep = array();
		$skipUntil = -1;
		for ($i = $startLine + 1; $i < $end; $i++) {
			if ($i < $skipUntil) continue;
			if (preg_match('/^(\d+) OBJE +@([^@]+)@\s*$/', $lines[$i], $om) && (int)$om[1] == $sub && in_array(trim($om[2]), $unlink)) {
				$j = $i + 1;
				while ($j < $end && preg_match('/^(\d+) /', $lines[$j], $lm) && (int)$lm[1] > $sub) $j++;
				$skipUntil = $j;
				continue;
			}
			$keep[] = $lines[$i];
		}
		array_splice($lines, $startLine + 1, $end - $startLine - 1, $keep);
		$end = $startLine + 1 + count($keep);
	}
	// remaining OBJE ids of this fact
	$ids = array();
	for ($i = $startLine + 1; $i < $end; $i++) if (preg_match('/^(\d+) OBJE +@([^@]+)@\s*$/', $lines[$i], $om) && (int)$om[1] == $sub) $ids[] = trim($om[2]);
	// existing stored main
	$storedIdx = -1; $stored = '';
	for ($i = $startLine + 1; $i < $end; $i++) if (preg_match('/^(\d+) _PGVMAIN +@([^@]+)@\s*$/', $lines[$i], $sm) && (int)$sm[1] == $sub) { $storedIdx = $i; $stored = trim($sm[2]); }
	$chosen = isset($_REQUEST['pgv_fact_main']) ? trim($_REQUEST['pgv_fact_main'], " @\t\r\n") : '';
	if ($chosen !== '' && in_array($chosen, $ids)) $newMain = $chosen;
	else if ($stored !== '' && in_array($stored, $ids)) $newMain = $stored;
	else $newMain = '';
	if ($storedIdx >= 0) {
		if ($newMain === '') { array_splice($lines, $storedIdx, 1); }
		else $lines[$storedIdx] = $sub.' _PGVMAIN @'.$newMain.'@';
	} else if ($newMain !== '') {
		// put it right after the fact line
		array_splice($lines, $startLine + 1, 0, array($sub.' _PGVMAIN @'.$newMain.'@'));
	}
	return implode("\n", $lines)."\n";
}
