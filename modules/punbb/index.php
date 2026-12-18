<?php
// Old embedded PunBB 1.2 entry point: redirect to the stand-alone PunBB 1.4 forum.
if (!defined('PGV_PHPGEDVIEW')) { header('HTTP/1.0 403 Forbidden'); exit; }
require PGV_ROOT.'modules/punbb/redirect.php';
