;<?php exit; ?>
[Module]
type = PGV_MOD_SIMPLE

[Gallery3]
; Gallery 3 (Gallery the Revival 3.1.x) REST endpoint, e.g. https://example.com/gallery3/index.php/rest
; Leave empty to use PhpGedView's built-in media gallery.
rest_url = ""
; REST API key of the Gallery 3 user whose permissions should be used (Gallery 3: user profile -> "REST API key").
; Leave empty for guest (public albums only).
api_key = ""
; Root album id
root_item = 1
; Seconds to cache REST responses in the PhpGedView session
cache_ttl = 300
