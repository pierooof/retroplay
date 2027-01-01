<?php
// Mapa del sitio con las páginas públicas, sobre el dominio desde el que se pide.
$https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
$base = ($https ? 'https' : 'http') . '://' . (isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost')
  . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');

header('Content-Type: application/xml; charset=utf-8');
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach (['inicio/inicio.php', 'login/login.php', 'registro/registro.php'] as $pagina) {
  echo '  <url><loc>' . htmlspecialchars("$base/$pagina", ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE) . "</loc></url>\n";
}
echo "</urlset>\n";
