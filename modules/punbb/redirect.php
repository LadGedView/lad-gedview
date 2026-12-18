<?php
/**
 * The forum is now a stand-alone PunBB 1.4 (PHP 8) in AGedView/forum/ with
 * PhpGedView single sign-on (extension pgv_sso). Old module.php?mod=punbb links
 * are redirected (301) to the matching page of the new forum.
 */
if (!defined('PGV_PHPGEDVIEW')) {
	header('HTTP/1.0 403 Forbidden');
	exit;
}
require PGV_ROOT.'modules/punbb/settings.php';

$pgv_punbb_action = isset($pgvaction) ? (string)$pgvaction : 'index';
$pgv_punbb_map = array(
	'index' => 'index.php', 'viewforum' => 'viewforum.php', 'viewtopic' => 'viewtopic.php',
	'post' => 'post.php', 'edit' => 'edit.php', 'delete' => 'delete.php', 'search' => 'search.php',
	'userlist' => 'userlist.php', 'profile' => 'profile.php', 'misc' => 'misc.php', 'help' => 'help.php',
	'moderate' => 'moderate.php', 'extern' => 'extern.php', 'login' => 'login.php', 'register' => 'register.php',
	'admin_index' => 'admin/index.php', 'admin_bans' => 'admin/bans.php', 'admin_categories' => 'admin/categories.php',
	'admin_censoring' => 'admin/censoring.php', 'admin_forums' => 'admin/forums.php', 'admin_groups' => 'admin/groups.php',
	'admin_loader' => 'admin/extensions.php', 'admin_maintenance' => 'admin/reindex.php', 'admin_options' => 'admin/settings.php',
	'admin_permissions' => 'admin/settings.php', 'admin_prune' => 'admin/prune.php', 'admin_ranks' => 'admin/ranks.php',
	'admin_reports' => 'admin/reports.php', 'admin_users' => 'admin/users.php',
	'install' => 'admin/install.php', 'extras/12_to_1217_update' => 'admin/db_update.php',
);
$pgv_punbb_target = isset($pgv_punbb_map[$pgv_punbb_action]) ? $pgv_punbb_map[$pgv_punbb_action] : 'index.php';

// Pass on only simple, known query parameters (ids, page numbers, search words)
$pgv_punbb_keep = array('id', 'fid', 'tid', 'pid', 'p', 'action', 'keywords', 'author', 'user_id', 'section', 'search_id', 'show_as', 'forum', 'qid');
$pgv_punbb_query = array();
foreach ($pgv_punbb_keep as $k) {
	if (isset($_GET[$k]) && is_string($_GET[$k]) && strlen($_GET[$k]) <= 200) {
		$pgv_punbb_query[$k] = $_GET[$k];
	}
}
$pgv_punbb_dir = preg_replace('#[^A-Za-z0-9_./-]#', '', trim($PUNBB_DIR, '/'));
$pgv_punbb_url = $pgv_punbb_dir.'/'.$pgv_punbb_target.(empty($pgv_punbb_query) ? '' : '?'.http_build_query($pgv_punbb_query));
header('Location: '.$pgv_punbb_url, true, 301);
exit;
