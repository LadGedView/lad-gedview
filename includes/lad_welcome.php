<?php
/**
 * LAD GedView 5.0: livelier GEDCOM Welcome page (index.php?ctype=gedcom).
 *
 * - lad_default_to_charts(): a bare index.php (no ctype / action / command / logout) opens charts.php.
 * - lad_welcome_showcase(): dark-gold hero, quick actions and a strip of portraits on the Welcome page.
 * Styling lives in themes/ladgold/ladgold.css (.lad-welcome-*).
 */
if (!defined('PGV_PHPGEDVIEW')) { header('HTTP/1.0 403 Forbidden'); exit; }


// Photo helpers (same logic as charts.php, which defines them only for itself)
if (!function_exists('lad_welcome_is_image')) {
	function lad_welcome_is_image($file) {
		$parts = pathinfo_utf($file);
		$ext = isset($parts['extension']) ? strtolower($parts['extension']) : '';
		return in_array($ext, array('jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp'));
	}
	function lad_welcome_photo($person) {
		global $TBLPREFIX;
		if (function_exists('pgv_charts_photo')) return pgv_charts_photo($person);
		$pid = $person->getXref();
		if (!showFactDetails('OBJE', $pid)) return '';
		$hl = $person->findHighlightedMedia();
		if (is_array($hl) && !empty($hl['thumb']) && lad_welcome_is_image($hl['file'])) return $hl['thumb'];
		$rows = PGV_DB::prepare("SELECT m_media, m_file, m_gedrec, mm_gedrec FROM {$TBLPREFIX}media, {$TBLPREFIX}media_mapping WHERE m_media=mm_media AND m_gedfile=mm_gedfile AND m_gedfile=? AND mm_gid=? ORDER BY mm_order DESC")
			->execute(array(PGV_GED_ID, $pid))->fetchAll(PDO::FETCH_NUM);
		foreach ($rows as $row) {
			if (!displayDetailsById($row[0], 'OBJE') || FactViewRestricted($row[0], $row[2])) continue;
			$file = check_media_depth($row[1]);
			if (preg_match('/:\/\//i', $file)) continue;
			if (!lad_welcome_is_image($file)) continue;
			if (preg_match('/_PRIM N/', $row[3].' '.$row[2])) continue;
			return thumbnail_file($row[1]);
		}
		return '';
	}
}

function lad_is_russian() {
	global $LANGUAGE;
	return isset($LANGUAGE) && $LANGUAGE == 'russian';
}

/**
 * Redirect to charts.php unless the request explicitly asks for a page type or an action.
 */
function lad_default_to_charts() {
	if ($_SERVER['REQUEST_METHOD'] != 'GET' && $_SERVER['REQUEST_METHOD'] != 'HEAD') return;
	foreach (array('ctype', 'action', 'command', 'logout') as $k) {
		if (isset($_REQUEST[$k]) && $_REQUEST[$k] !== '') return;
	}
	if (!empty($_POST)) return;
	if (basename($_SERVER['SCRIPT_NAME']) != 'index.php') return;
	$q = $_GET;
	unset($q['ctype']);
	if (empty($q['ged']) && defined('PGV_GEDCOM')) $q['ged'] = PGV_GEDCOM;
	$url = 'charts.php' . ($q ? '?' . http_build_query($q, '', '&') : '');
	header('Cache-Control: no-cache');
	header('Location: ' . $url, true, 302);
	exit;
}

/** Portraits of people in the current GEDCOM that the current visitor may see. */
function lad_welcome_portraits($limit = 14) {
	global $TBLPREFIX;
	$out = array();
	if (!isset($TBLPREFIX)) return $out;
	try {
		$rows = PGV_DB::prepare("SELECT DISTINCT mm_gid FROM {$TBLPREFIX}media_mapping WHERE mm_gedfile=? LIMIT 400")
			->execute(array(PGV_GED_ID))->fetchAll(PDO::FETCH_COLUMN);
	} catch (Exception $e) {
		return $out;
	}
	if (!$rows) return $out;
	// stable but spread-out order: start at a different offset each day so the strip varies
	sort($rows, SORT_STRING);
	$n = count($rows);
	$start = ((int)date('z') * 7) % $n;
	for ($i = 0; $i < $n && count($out) < $limit; $i++) {
		$pid = $rows[($start + $i) % $n];
		$person = Person::getInstance($pid);
		if (!$person || !$person->canDisplayDetails() || !$person->canDisplayName()) continue;
		$photo = lad_welcome_photo($person);
		if ($photo == '' || preg_match('/silhouette/i', $photo)) continue;
		$by = $person->getBirthYear();
		$dy = $person->getDeathYear();
		$years = ($by ? $by : '') . (($by || $dy) ? "–" : '') . ($dy ? $dy : '');
		$out[] = array(
			'pid' => $pid,
			'name' => strip_tags($person->getFullName()),
			'years' => trim($years, "– "),
			'photo' => $photo,
		);
	}
	return $out;
}

function lad_welcome_showcase() {
	global $GEDCOM_TITLE, $GEDCOM, $TBLPREFIX, $MULTI_MEDIA, $LAD_DEMO_MODE, $LAD_SIGNUP_URL, $pgv_lang, $PRIVACY_MODULE;
	$ru = lad_is_russian();
	$ged = encode_url('ged=' . $GEDCOM);
	$title = !empty($GEDCOM_TITLE) ? PrintReady($GEDCOM_TITLE) : PrintReady($GEDCOM);

	$people = 0; $families = 0; $media = 0;
	try {
		$people = (int)PGV_DB::prepare("SELECT COUNT(*) FROM {$TBLPREFIX}individuals WHERE i_file=?")->execute(array(PGV_GED_ID))->fetchOne();
		$families = (int)PGV_DB::prepare("SELECT COUNT(*) FROM {$TBLPREFIX}families WHERE f_file=?")->execute(array(PGV_GED_ID))->fetchOne();
		$media = (int)PGV_DB::prepare("SELECT COUNT(*) FROM {$TBLPREFIX}media WHERE m_gedfile=?")->execute(array(PGV_GED_ID))->fetchOne();
	} catch (Exception $e) {}

	require_once PGV_ROOT . 'includes/functions/functions_charts.php';
	require_once PGV_ROOT . 'includes/functions/functions_mediadb.php';
	$portraits = lad_welcome_portraits(14);

	$charts = encode_url('charts.php?ged=' . $GEDCOM);

	$t = $ru ? array(
		'kicker' => 'Добро пожаловать в семейное древо',
		'lead' => 'Откройте интерактивную круговую схему: в центре человек, вокруг него родители, супруги, дети и другие родственники. Нажмите на любого, чтобы перейти дальше.',
		'open' => 'Открыть интерактивную схему',
		'people' => 'персон', 'families' => 'семей', 'media' => 'медиафайлов',
		'portraits' => 'Портреты из этого древа',
		'all' => 'Все фото и медиа',
		'qa_chart' => 'Интерактивная схема', 'qa_chart_d' => 'Круговая схема родственников',
		'qa_search' => 'Поиск людей', 'qa_search_d' => 'Найти человека по имени',
		'qa_media' => 'Фото и медиа', 'qa_media_d' => 'Портреты, документы, видео',
		'qa_rel' => 'Поиск родственников', 'qa_rel_d' => 'Найти возможных родных в других деревьях',
		'qa_list' => 'Список людей', 'qa_list_d' => 'Все персоны древа по алфавиту',
		'more' => 'Подробнее о древе',
	) : array(
		'kicker' => 'Welcome to the family tree',
		'lead' => 'Open the interactive radial chart: one person in the centre, with parents, spouses, children and other relatives around them. Click anyone to move on.',
		'open' => 'Open the interactive chart',
		'people' => 'people', 'families' => 'families', 'media' => 'media files',
		'portraits' => 'Portraits from this tree',
		'all' => 'All photos and media',
		'qa_chart' => 'Interactive chart', 'qa_chart_d' => 'Radial chart of relatives',
		'qa_search' => 'Search people', 'qa_search_d' => 'Find a person by name',
		'qa_media' => 'Photos and media', 'qa_media_d' => 'Portraits, documents, videos',
		'qa_rel' => 'Find relatives', 'qa_rel_d' => 'Look for possible relatives in other trees',
		'qa_list' => 'List of people', 'qa_list_d' => 'Everyone in the tree, alphabetically',
		'more' => 'More about this tree',
	);
	$h = function ($s) { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); };

	echo '<div class="lad-welcome" dir="ltr">';
	echo '<div class="lad-welcome-hero">';
	if ($portraits) {
		echo '<div class="lad-welcome-hero-bg" aria-hidden="true">';
		foreach (array_slice($portraits, 0, 8) as $p) echo '<img src="', $h($p['photo']), '" alt="" loading="lazy" />';
		echo '</div>';
	}
	echo '<div class="lad-welcome-hero-body">';
	echo '<div class="lad-welcome-kicker">', $t['kicker'], '</div>';
	echo '<h2 class="lad-welcome-title">', $title, '</h2>';
	if ($people) {
		echo '<div class="lad-welcome-stats">';
		echo '<span><b>', number_format($people, 0, '.', ' '), '</b> ', $t['people'], '</span>';
		if ($families) echo '<span><b>', number_format($families, 0, '.', ' '), '</b> ', $t['families'], '</span>';
		if ($media && $portraits) echo '<span><b>', number_format($media, 0, '.', ' '), '</b> ', $t['media'], '</span>';
		echo '</div>';
	}
	echo '<p class="lad-welcome-lead">', $t['lead'], '</p>';
	echo '<a class="lad-welcome-cta" href="', $charts, '"><span class="lad-welcome-cta-icon">&#10022;</span> ', $t['open'], '</a>';
	echo '</div></div>';

	// quick actions
	$cards = array();
	$cards[] = array($charts, '&#9678;', $t['qa_chart'], $t['qa_chart_d']);
	$cards[] = array(encode_url('search.php?ged=' . $GEDCOM), '&#128269;', $t['qa_search'], $t['qa_search_d']);
	if (!empty($MULTI_MEDIA) && file_exists(PGV_ROOT . 'medialist.php')) {
		$cards[] = array(encode_url('medialist.php?ged=' . $GEDCOM), '&#128247;', $t['qa_media'], $t['qa_media_d']);
	} else {
		$cards[] = array(encode_url('indilist.php?ged=' . $GEDCOM), '&#128101;', $t['qa_list'], $t['qa_list_d']);
	}
	if (!empty($LAD_DEMO_MODE)) {
		$url = !empty($LAD_SIGNUP_URL) ? $LAD_SIGNUP_URL : (defined('PGV_LAD_URL') ? PGV_LAD_URL . '#cloud' : '../#cloud');
		$cards[] = array($url, '&#129517;', $t['qa_rel'], $t['qa_rel_d']);
	} else {
		$cards[] = array(encode_url('indilist.php?ged=' . $GEDCOM), '&#128101;', $t['qa_list'], $t['qa_list_d']);
	}
	echo '<div class="lad-welcome-actions">';
	foreach ($cards as $c) {
		echo '<a class="lad-welcome-card" href="', $h($c[0]), '"><span class="lad-welcome-card-icon">', $c[1], '</span><b>', $c[2], '</b><small>', $c[3], '</small></a>';
	}
	echo '</div>';

	if ($portraits) {
		echo '<div class="lad-welcome-portraits">';
		echo '<div class="lad-welcome-portraits-head"><b>', $t['portraits'], '</b>';
		if (!empty($MULTI_MEDIA) && file_exists(PGV_ROOT . 'medialist.php')) echo '<a href="', encode_url('medialist.php?ged=' . $GEDCOM), '">', $t['all'], ' &rsaquo;</a>';
		echo '</div><div class="lad-welcome-strip">';
		foreach ($portraits as $p) {
			$href = encode_url('charts.php?ged=' . $GEDCOM . '&rootid=' . $p['pid']);
			echo '<a class="lad-welcome-portrait" href="', $href, '" title="', $h($p['name']), '">';
			echo '<span class="lad-welcome-portrait-img"><img src="', $h($p['photo']), '" alt="', $h($p['name']), '" loading="lazy" /></span>';
			echo '<span class="lad-welcome-portrait-name">', $h($p['name']), '</span>';
			if ($p['years'] !== '') echo '<span class="lad-welcome-portrait-years">', $h($p['years']), '</span>';
			echo '</a>';
		}
		echo '</div></div>';
	}
	echo '<div class="lad-welcome-more"><span>', $t['more'], '</span></div>';
	echo '</div>';
}
