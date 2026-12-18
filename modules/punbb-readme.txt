PunBB forum for PhpGedView (PGV/PHP8 package)

The forum is no longer embedded in PhpGedView. It is a stand-alone
PunBB 1.4 (maintained PHP 8 fork by Visman, hardened) installed in the
folder "forum" inside the PhpGedView folder (e.g. AGedView/forum/).
The forum extension "pgv_sso" makes the PhpGedView login the only login:
forum accounts are created/synchronised from PhpGedView users.

This module only adds the "Message Forum" menu (shown when forum/config.php
exists) and redirects old module.php?mod=punbb links to the new forum.
Change the folder name in modules/punbb/settings.php if needed.
See INSTALL-ru.md in the forum package.
