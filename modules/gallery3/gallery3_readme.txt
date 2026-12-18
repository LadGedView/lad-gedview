Gallery 3 module for PhpGedView 4.3 (PHP 8.x)

Replaces the old Gallery 2 embed module (modules/gallery2).

1. Without configuration the module uses PhpGedView's built-in media gallery
   (medialist.php) and the built-in random media block - no external software needed.
2. To show albums from Gallery 3 / Gallery the Revival 3.1.x, edit modules/gallery3.php:
     rest_url = "https://example.com/gallery3/index.php/rest"
     api_key  = "<REST API key of a Gallery 3 user>" (optional, empty = public albums)
   Gallery 3 must have the REST module enabled. PHP needs the curl extension.
3. Optional block 'Random Gallery 3 picture' can be added on the home page.

Migrating pictures from Gallery 2: use Gallery 3's g2_import module (requires Gallery 2.3.x).
