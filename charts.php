<?php
/**
 * Charts start page (fix18)
 *
 * Shows cards of close relatives (photo, name, birth/death dates, birth place).
 * Clicking a card opens the user's favourite chart with that person as the root.
 * The favourite chart type is chosen on this page and highlighted.
 *
 * phpGedView: Genealogy Viewer
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 *
 * @package PhpGedView
 */
define('PGV_SCRIPT_NAME', 'charts.php');
require './config.php';
require_once PGV_ROOT.'includes/functions/functions_charts.php';
require_once PGV_ROOT.'includes/classes/class_person.php';
require_once PGV_ROOT.'includes/classes/class_family.php';

// Chart types that can be rooted at one person: key => array(script, root parameter, language key)
$pgv_chart_types = array(
	'pedigree'    => array('pedigree.php',    'rootid', 'pedigree_chart'),
	'descendancy' => array('descendancy.php', 'pid',    'descend_chart'),
	'ancestry'    => array('ancestry.php',    'rootid', 'ancestry_chart'),
	'compact'     => array('compact.php',     'rootid', 'compact_chart'),
	'fanchart'    => array('fanchart.php',    'rootid', 'fan_chart'),
	'hourglass'   => array('hourglass.php',   'pid',    'hourglass_chart'),
	'familybook'  => array('familybook.php',  'pid',    'familybook_chart'),
	'treenav'     => array('treenav.php',     'rootid', 'interactive_tree'),
);
foreach ($pgv_chart_types as $k => $c) {
	if (!file_exists(PGV_ROOT.$c[0])) unset($pgv_chart_types[$k]);
	else if ($k == 'fanchart' && !function_exists('imagettftext')) unset($pgv_chart_types[$k]);
}

// Favourite chart: user setting when logged in, cookie otherwise
$fav = safe_GET('fav', array_keys($pgv_chart_types));
if ($fav) {
	if (PGV_USER_ID) set_user_setting(PGV_USER_ID, 'charts_favorite', $fav);
	else setcookie('pgv_charts_favorite', $fav, time() + 365 * 86400);
	$_COOKIE['pgv_charts_favorite'] = $fav;
}
$favorite = '';
if (PGV_USER_ID) $favorite = (string)get_user_setting(PGV_USER_ID, 'charts_favorite');
if (!$favorite) $favorite = (string)safe_COOKIE('pgv_charts_favorite', array_keys($pgv_chart_types), '');
if (!isset($pgv_chart_types[$favorite])) $favorite = 'pedigree';

// Centre person: requested rootid, otherwise the logged-in user's linked person,
// otherwise the default root person of the chart pages (check_rootid)
$center = safe_GET_xref('rootid');
if (!$center || !find_person_record($center, PGV_GED_ID)) {
	$center = '';
	if (PGV_USER_GEDCOM_ID && find_person_record(PGV_USER_GEDCOM_ID, PGV_GED_ID)) $center = PGV_USER_GEDCOM_ID;
	if (!$center) $center = check_rootid('');
}
$centerPerson = Person::getInstance($center);

function pgv_charts_url($type, $pid) {
	global $pgv_chart_types, $GEDCOM;
	$c = $pgv_chart_types[$type];
	return encode_url($c[0].'?ged='.$GEDCOM.'&'.$c[1].'='.$pid);
}

// Collect relatives grouped by relation
$groups = array('charts_center' => array(), 'parents' => array(), 'spouse' => array(), 'children' => array(),
	'siblings' => array(), 'gparents' => array(), 'grandchildren' => array());
$seen = array();
$rels = array();
function pgv_charts_add($group, $pid, $role = '', $m = '', $f = '', $u = '') {
	global $groups, $seen, $rels;
	if (!$pid || isset($seen[$pid])) return;
	$p = Person::getInstance($pid);
	if (is_null($p)) return;
	// privacy: do not show people whose details are private
	if (!displayDetailsById($pid, 'INDI') || !$p->canDisplayDetails()) return;
	$seen[$pid] = true;
	$groups[$group][] = $p;
	$sex = $p->getSex();
	if ($role == 'husb') $sex = 'M';
	else if ($role == 'wife') $sex = 'F';
	$rels[$pid] = ($sex == 'M') ? $m : (($sex == 'F') ? $f : $u);
}

if (!is_null($centerPerson)) {
	pgv_charts_add('charts_center', $center, '', 'charts_center', 'charts_center', 'charts_center');
	$parentFams = $centerPerson->getChildFamilies();
	foreach ($parentFams as $fam) {
		pgv_charts_add('parents', $fam->getHusbId(), 'husb', 'father', 'mother', 'charts_rel_parent');
		pgv_charts_add('parents', $fam->getWifeId(), 'wife', 'father', 'mother', 'charts_rel_parent');
	}
	$children = array();
	foreach ($centerPerson->getSpouseFamilies() as $fam) {
		if ($fam->getHusbId() == $center) pgv_charts_add('spouse', $fam->getWifeId(), 'wife', 'charts_rel_husband', 'charts_rel_wife', 'spouse');
		else pgv_charts_add('spouse', $fam->getHusbId(), 'husb', 'charts_rel_husband', 'charts_rel_wife', 'spouse');
		foreach ($fam->getChildrenIds() as $cid) {
			$children[] = $cid;
			pgv_charts_add('children', $cid, '', 'son', 'daughter', 'charts_rel_child');
		}
	}
	foreach ($parentFams as $fam) {
		foreach ($fam->getChildrenIds() as $cid) pgv_charts_add('siblings', $cid, '', 'brother', 'sister', 'charts_rel_sibling');
	}
	foreach ($parentFams as $fam) {
		foreach (array('husb' => $fam->getHusbId(), 'wife' => $fam->getWifeId()) as $role => $parid) {
			if (!$parid) continue;
			$par = Person::getInstance($parid);
			if (is_null($par)) continue;
			foreach ($par->getChildFamilies() as $pf) {
				pgv_charts_add('gparents', $pf->getHusbId(), 'husb', 'charts_rel_grandfather', 'charts_rel_grandmother', 'charts_rel_grandparent');
				pgv_charts_add('gparents', $pf->getWifeId(), 'wife', 'charts_rel_grandfather', 'charts_rel_grandmother', 'charts_rel_grandparent');
			}
		}
	}
	$grand = array();
	foreach ($children as $cid) {
		$ch = Person::getInstance($cid);
		if (is_null($ch)) continue;
		foreach ($ch->getSpouseFamilies() as $cf) foreach ($cf->getChildrenIds() as $gc) $grand[] = $gc;
	}
	$grand = array_unique($grand);
	if (count($grand) <= 12) foreach ($grand as $gc) pgv_charts_add('grandchildren', $gc, '', 'grandson', 'granddaughter', 'charts_rel_grandchild');
}

// Photo: highlighted (primary) PGV media; otherwise the most recently linked image
// true if the file is a picture (not video, audio or document, whose thumbnail is just an icon)
function pgv_charts_is_image($file) {
	$parts = pathinfo_utf($file);
	$ext = isset($parts['extension']) ? strtolower($parts['extension']) : '';
	return in_array($ext, array('jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp'));
}

function pgv_charts_photo($person) {
	global $TBLPREFIX;
	$pid = $person->getXref();
	if (!showFactDetails('OBJE', $pid)) return '';
	$hl = $person->findHighlightedMedia();
	if (is_array($hl) && !empty($hl['thumb']) && pgv_charts_is_image($hl['file'])) return $hl['thumb'];
	$rows = PGV_DB::prepare("SELECT m_media, m_file, m_gedrec, mm_gedrec FROM {$TBLPREFIX}media, {$TBLPREFIX}media_mapping WHERE m_media=mm_media AND m_gedfile=mm_gedfile AND m_gedfile=? AND mm_gid=? ORDER BY mm_order DESC")
		->execute(array(PGV_GED_ID, $pid))->fetchAll(PDO::FETCH_NUM);
	foreach ($rows as $row) {
		if (!displayDetailsById($row[0], 'OBJE') || FactViewRestricted($row[0], $row[2])) continue;
		$file = check_media_depth($row[1]);
		if (preg_match('/:\/\//i', $file)) continue;
		if (!pgv_charts_is_image($file)) continue;
		if (preg_match('/_PRIM N/', $row[3].' '.$row[2])) continue;
		return thumbnail_file($row[1]);
	}
	return '';
}

function pgv_charts_silhouette($person) {
	$sex = $person->getSex();
	if ($sex == 'F') return 'images/silhouette_female.gif';
	return 'images/silhouette_male.gif';
}

function pgv_charts_h($s) {
	$s = preg_replace('#<br\s*/?>#i', ' ', (string)$s);
	return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

print_header(pgv_charts_h($pgv_lang['charts']));
?>
<style type="text/css">
.pgv_charts_wrap { max-width: 1200px; margin: 0 auto; padding: 4px 8px 20px 8px; }
.pgv_charts_fav { display: flex; flex-wrap: wrap; gap: 6px; justify-content: center; align-items: center; margin: 8px 0 12px 0; }
.pgv_charts_fav a { display: inline-block; padding: 4px 10px; border: 1px solid #888; border-radius: 4px; text-decoration: none; }
.pgv_charts_fav a.selected { font-weight: bold; border: 2px solid #d08000; background: #ffe9b0; color: #000; box-shadow: 0 0 4px #d08000; }
.pgv_charts_pick { text-align: center; margin: 6px 0 14px 0; }
.pgv_charts_grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 10px; position: relative; }
.pgv_charts_card { display: block; border: 1px solid #999; border-radius: 6px; padding: 6px; text-align: center; text-decoration: none; overflow: hidden; box-sizing: border-box; }
.pgv_charts_card:hover { border-color: #d08000; box-shadow: 0 0 6px rgba(208,128,0,0.6); }
.pgv_charts_card.center { border: 2px solid #d08000; }
.pgv_charts_card .thumbbox { height: 120px; display: flex; align-items: center; justify-content: center; }
.pgv_charts_card img { max-height: 120px; max-width: 100%; border: 0; }
.pgv_charts_card .nm { font-weight: bold; margin-top: 4px; }
.pgv_charts_card .rel { font-size: 85%; font-style: italic; opacity: 0.8; }
.pgv_charts_card .dt { font-size: 90%; }
.pgv_charts_card .pl { font-size: 85%; font-style: italic; }
/* fix19: ring layout (wide screens, enabled by script) */
.pgv_charts_grid.pgv_ring { display: block; margin: 10px auto 0 auto; }
.pgv_charts_grid.pgv_ring .pgv_charts_card { position: absolute; z-index: 2; padding: 4px; }
.pgv_charts_grid.pgv_ring .pgv_charts_card .thumbbox { height: 90px; }
.pgv_charts_grid.pgv_ring .pgv_charts_card img { max-height: 90px; }
.pgv_charts_grid.pgv_ring .pgv_charts_card.center { z-index: 3; padding: 8px; box-shadow: 0 0 10px rgba(208,128,0,0.45); }
.pgv_charts_grid.pgv_ring .pgv_charts_card.center .thumbbox { height: 140px; }
.pgv_charts_grid.pgv_ring .pgv_charts_card.center img { max-height: 140px; }
.pgv_charts_grid.pgv_ring .pgv_charts_card.center .nm { font-size: 110%; }
.pgv_charts_lines { position: absolute; left: 0; top: 0; z-index: 1; pointer-events: none; overflow: visible; }
.pgv_charts_lines line { stroke: #d08000; stroke-width: 1; stroke-opacity: 0.45; }
.pgv_charts_lines ellipse { fill: none; stroke: #888; stroke-width: 1; stroke-opacity: 0.18; stroke-dasharray: 3 5; }
</style>
<div class="pgv_charts_wrap">
<h2 class="center"><?php echo pgv_charts_h($pgv_lang['charts_relatives_title']); ?></h2>

<div class="pgv_charts_fav">
	<span class="descriptionbox" style="padding:3px 6px;"><?php echo pgv_charts_h($pgv_lang['charts_favorite']); ?></span>
<?php
$self = 'charts.php?ged='.rawurlencode($GEDCOM).'&amp;rootid='.rawurlencode($center);
foreach ($pgv_chart_types as $k => $c) {
	$label = isset($pgv_lang[$c[2]]) ? $pgv_lang[$c[2]] : $k;
	echo '<a href="', $self, '&amp;fav=', $k, '" class="', ($k == $favorite ? 'selected' : ''), '"', ($k == $favorite ? ' aria-current="true"' : ''), '>', pgv_charts_h($label), '</a>';
}
?>
</div>

<div class="pgv_charts_pick">
<form method="get" action="charts.php">
	<input type="hidden" name="ged" value="<?php echo pgv_charts_h($GEDCOM); ?>" />
	<?php print_help_link('rootid_help', 'qm', 'root_person'); ?>
	<?php echo $pgv_lang['root_person']; ?>
	<input type="text" name="rootid" id="rootid" size="4" value="<?php echo pgv_charts_h($center); ?>" />
	<?php print_findindi_link('rootid', ''); ?>
	<input type="submit" value="<?php echo pgv_charts_h($pgv_lang['charts_show_relatives']); ?>" />
</form>
<div><small><?php echo pgv_charts_h($pgv_lang['charts_card_hint']); ?></small></div>
</div>

<?php
// fix19: ring layout. Sector of the ring for each group (angles: 0 = right, 90 = top, counter-clockwise)
$pgv_charts_sector = array('charts_center' => 'center', 'parents' => 'top', 'gparents' => 'top',
	'spouse' => 'right', 'siblings' => 'left', 'children' => 'bottom', 'grandchildren' => 'bottom');
// Ring preference: 1 = inner ring, 2 = outer ring (grandparents, grandchildren)
$pgv_charts_ring = array('gparents' => 2, 'grandchildren' => 2);

function pgv_charts_card($p, $g) {
	global $favorite, $rels, $pgv_lang, $pgv_charts_sector, $pgv_charts_ring;
	$pid = $p->getXref();
	$url = pgv_charts_url($favorite, $pid);
	$photo = pgv_charts_photo($p);
	if ($photo === '' || $photo === false) $photo = pgv_charts_silhouette($p);
	$name = strip_tags($p->getFullName());
	$rel = isset($rels[$pid], $pgv_lang[$rels[$pid]]) ? rtrim($pgv_lang[$rels[$pid]], ': ') : '';
	$sector = isset($pgv_charts_sector[$g]) ? $pgv_charts_sector[$g] : 'bottom';
	$ring = isset($pgv_charts_ring[$g]) ? $pgv_charts_ring[$g] : 1;
	echo '<a class="pgv_charts_card list_value', ($g == 'charts_center' ? ' center' : ''), '" href="', $url, '" title="', pgv_charts_h($name.($rel !== '' ? ' — '.$rel : '')), '"',
		' data-sector="', $sector, '" data-ring="', $ring, '">';
	echo '<span class="thumbbox"><img src="', pgv_charts_h($photo), '" alt="', pgv_charts_h($name), '" /></span>';
	echo '<div class="nm">', pgv_charts_h($name), '</div>';
	if ($rel !== '') echo '<div class="rel">', pgv_charts_h($rel), '</div>';
	$bd = $p->getBirthDate();
	if ($bd->isOK()) echo '<div class="dt">* ', $bd->Display(), '</div>';
	if ($p->isDead()) {
		$dd = $p->getDeathDate();
		echo '<div class="dt">&dagger; ', ($dd->isOK() ? $dd->Display() : ''), '</div>';
	}
	$bp = trim(strip_tags($p->getBirthPlace()));
	if ($bp !== '') echo '<div class="pl">', pgv_charts_h($bp), '</div>';
	echo '</a>';
}

$total = 0;
foreach ($groups as $people) $total += count($people);
if ($total > 0) {
	echo '<div class="pgv_charts_grid" id="pgv_charts_grid">';
	// centre person first (also first in the mobile grid)
	foreach ($groups['charts_center'] as $p) pgv_charts_card($p, 'charts_center');
	foreach ($groups as $g => $people) {
		if ($g == 'charts_center') continue;
		foreach ($people as $p) pgv_charts_card($p, $g);
	}
	echo '</div>';
} else {
	echo '<p class="center error">', pgv_charts_h($pgv_lang['charts_no_relatives']), '</p>';
}
?>
</div>
<script type="text/javascript">
/* fix19: place the centre card in the middle and relatives evenly on rings around it.
   Narrow screens (< 700px) keep the plain grid with the centre card first. */
(function () {
	var grid = document.getElementById('pgv_charts_grid');
	if (!grid) return;
	var NS = 'http://www.w3.org/2000/svg';
	// sector: [middle angle, span] in degrees; 0 = right, 90 = top, counter-clockwise
	var SECTORS = { top: [90, 150], right: [0, 70], bottom: [270, 150], left: [180, 70] };
	var ORDER = ['top', 'right', 'bottom', 'left'];
	var GAP = 16;

	function cards() {
		var out = [], all = grid.getElementsByTagName('a');
		for (var i = 0; i < all.length; i++) if ((' ' + all[i].className + ' ').indexOf(' pgv_charts_card ') >= 0) out.push(all[i]);
		return out;
	}
	function reset(list) {
		grid.className = grid.className.replace(/\s*pgv_ring\b/, '');
		grid.style.height = '';
		var old = document.getElementById('pgv_charts_lines');
		if (old) old.parentNode.removeChild(old);
		for (var i = 0; i < list.length; i++) { list[i].style.left = ''; list[i].style.top = ''; list[i].style.width = ''; }
	}
	function rad(d) { return d * Math.PI / 180; }

	// rings: array of {cards: [], ang: [], sec: []}
	function buildRings(sectors, capFn) {
		var queues = {}, rings = [], guard = 0;
		for (var k = 0; k < ORDER.length; k++) {
			var items = sectors[ORDER[k]], q1 = [], q2 = [];
			for (var i = 0; i < items.length; i++) (items[i].getAttribute('data-ring') == '2' ? q2 : q1).push(items[i]);
			// outer-preference cards (grandparents, grandchildren) go to the next ring if there are inner ones
			if (!q1.length && q2.length) { q1 = q2; q2 = []; }
			else if (q2.length) q2.unshift(null); // marker: start outer cards on a new ring
			queues[ORDER[k]] = q1.concat(q2);
		}
		function left() { for (var k = 0; k < ORDER.length; k++) if (queues[ORDER[k]].length) return true; return false; }
		while (left() && guard++ < 20) {
			var ring = { cards: [], ang: [], sec: [] };
			for (var k = 0; k < ORDER.length; k++) {
				var name = ORDER[k], q = queues[name];
				if (q.length && q[0] === null) q.shift();
				var cap = Math.max(1, capFn(rings.length, name));
				var take = [];
				while (q.length && q[0] !== null && take.length < cap) take.push(q.shift());
				var mid = SECTORS[name][0], span = SECTORS[name][1], n = take.length;
				for (var j = 0; j < n; j++) {
					ring.cards.push(take[j]);
					ring.sec.push(name);
					ring.ang.push(rad(mid + span / 2 - span * (j + 0.5) / n));
				}
			}
			if (ring.cards.length) rings.push(ring);
			else if (!left()) break;
		}
		return rings;
	}

	function layout() {
		var list = cards();
		reset(list);
		var W = grid.clientWidth;
		if (window.innerWidth < 700 || W < 640 || list.length == 0) return;
		grid.className += ' pgv_ring';

		var center = null, sectors = { top: [], right: [], bottom: [], left: [] };
		for (var i = 0; i < list.length; i++) {
			var s = list[i].getAttribute('data-sector');
			if (s == 'center' && !center) center = list[i]; else (sectors[s] || sectors.bottom).push(list[i]);
		}
		var cw = W >= 1000 ? 150 : 130, chw = center ? (W >= 1000 ? 210 : 180) : 0;
		for (i = 0; i < list.length; i++) list[i].style.width = (list[i] == center ? chw : cw) + 'px';
		var sx = W < 1000 ? 0.9 : 1;

		function size(el) { return { w: el.offsetWidth, h: el.offsetHeight }; }
		var cs = center ? size(center) : { w: 0, h: 0 };

		// minimum distance from the ring centre so that a card at angle a does not touch the centre card
		function clearOf(a, el, other, gap) {
			var c = Math.abs(Math.cos(a)), s = Math.abs(Math.sin(a)), e = size(el);
			var needX = (other.w + e.w) / 2 + gap, needY = (other.h + e.h) / 2 + gap;
			var d = 0;
			if (c > 0.001) d = Math.max(d, Math.min(needX / (c * sx), 1e6));
			if (s > 0.001) d = Math.max(d, needY / s);
			// rectangle separation: the larger of the axis requirements is enough only if both are satisfied; iterate
			for (var it = 0; it < 40; it++) {
				var dx = d * c * sx, dy = d * s;
				if (dx >= needX - 0.5 || dy >= needY - 0.5) break;
				d += 4;
			}
			return d;
		}

		var rings = buildRings(sectors, function (idx, name) {
			// capacity grows with ring index; re-evaluated below once radii are known
			return name == 'top' || name == 'bottom' ? 3 + idx * 2 : 1 + idx;
		});

		// radii
		var prev = null, radii = [];
		for (var r = 0; r < rings.length; r++) {
			var ring = rings[r], R = 0;
			for (var j = 0; j < ring.cards.length; j++) {
				var el = ring.cards[j], a = ring.ang[j];
				if (!prev) R = Math.max(R, clearOf(a, el, cs, GAP + 6));
				else {
					// stay clear of every card of the previous ring
					for (var q = 0; q < prev.cards.length; q++) {
						var b = prev.ang[q], pe = prev.cards[q], ps = size(pe), es = size(el);
						// previous card centre
						var px = radii[r - 1] * Math.cos(b) * sx, py = radii[r - 1] * Math.sin(b);
						// search distance along this ray
						var d = radii[r - 1];
						for (var it = 0; it < 400; it++) {
							var x = d * Math.cos(a) * sx, y = d * Math.sin(a);
							if (Math.abs(x - px) >= (ps.w + es.w) / 2 + GAP || Math.abs(y - py) >= (ps.h + es.h) / 2 + GAP) break;
							d += 3;
						}
						R = Math.max(R, d);
					}
				}
			}
			// neighbours on the same ring must not overlap either
			for (var pass = 0; pass < 60; pass++) {
				var ok = true;
				for (var j = 0; j < ring.cards.length; j++) {
					for (var q = j + 1; q < ring.cards.length; q++) {
						var a1 = ring.ang[j], a2 = ring.ang[q], s1 = size(ring.cards[j]), s2 = size(ring.cards[q]);
						var x1 = R * Math.cos(a1) * sx, y1 = R * Math.sin(a1), x2 = R * Math.cos(a2) * sx, y2 = R * Math.sin(a2);
						if (Math.abs(x1 - x2) < (s1.w + s2.w) / 2 + GAP - 1 && Math.abs(y1 - y2) < (s1.h + s2.h) / 2 + GAP - 1) { ok = false; }
					}
				}
				if (ok) break;
				R += 4;
			}
			radii.push(R);
			prev = ring;
		}

		// horizontal fit: scale x if needed
		var maxX = chw / 2;
		for (r = 0; r < rings.length; r++) for (j = 0; j < rings[r].cards.length; j++)
			maxX = Math.max(maxX, Math.abs(radii[r] * Math.cos(rings[r].ang[j]) * sx) + size(rings[r].cards[j]).w / 2);
		var fit = Math.min(1, (W / 2 - 4) / Math.max(1, maxX));

		function pos(r, j) { return { x: radii[r] * Math.cos(rings[r].ang[j]) * sx * fit, y: -radii[r] * Math.sin(rings[r].ang[j]) }; }

		var top = -cs.h / 2, bottom = cs.h / 2;
		for (r = 0; r < rings.length; r++) for (j = 0; j < rings[r].cards.length; j++) {
			var pp = pos(r, j), h = size(rings[r].cards[j]).h;
			top = Math.min(top, pp.y - h / 2); bottom = Math.max(bottom, pp.y + h / 2);
		}
		var cy = -top + 10, cx = W / 2;
		var H = Math.ceil(bottom - top + 20);
		grid.style.height = H + 'px';

		function put(el, x, y) {
			el.style.left = Math.round(cx + x - el.offsetWidth / 2) + 'px';
			el.style.top = Math.round(cy + y - el.offsetHeight / 2) + 'px';
		}
		if (center) put(center, 0, 0);

		var svg = document.createElementNS(NS, 'svg');
		svg.setAttribute('id', 'pgv_charts_lines');
		svg.setAttribute('class', 'pgv_charts_lines');
		svg.setAttribute('width', W);
		svg.setAttribute('height', H);
		for (r = 0; r < rings.length; r++) {
			var e = document.createElementNS(NS, 'ellipse');
			e.setAttribute('cx', cx); e.setAttribute('cy', cy);
			e.setAttribute('rx', radii[r] * sx * fit); e.setAttribute('ry', radii[r]);
			svg.appendChild(e);
		}
		for (r = 0; r < rings.length; r++) for (j = 0; j < rings[r].cards.length; j++) {
			var p = pos(r, j);
			put(rings[r].cards[j], p.x, p.y);
			var l = document.createElementNS(NS, 'line');
			l.setAttribute('x1', cx); l.setAttribute('y1', cy);
			l.setAttribute('x2', cx + p.x); l.setAttribute('y2', cy + p.y);
			svg.appendChild(l);
		}
		grid.insertBefore(svg, grid.firstChild);
	}

	var t = null;
	function schedule() { if (t) clearTimeout(t); t = setTimeout(layout, 60); }
	if (window.addEventListener) { window.addEventListener('resize', schedule); window.addEventListener('load', layout); }
	if (document.addEventListener) document.addEventListener('DOMContentLoaded', layout);
	layout();
})();
</script>
<?php
print_footer();
