<?php
http_response_code(404);
include __DIR__ . '/../../back/Conexion_BD/sesion.php';
include __DIR__ . '/../includes/layout.php';

// La dirección pedida puede estar a cualquier profundidad: las rutas relativas
// de la plantilla se resuelven siempre desde esta carpeta.
ob_start();
rp_header('Página no encontrada', '', 'Esta página no existe en RetroPlay.');
$base = htmlspecialchars(rtrim(dirname($_SERVER['SCRIPT_NAME']), '/') . '/', ENT_QUOTES);
echo str_replace('<head>', "<head>\n  <base href=\"$base\">", ob_get_clean());
?>

<main id="contenido" class="empty">
  <h1>Cartucho en blanco</h1>
  <p>Error 404. Esta página no existe o cambió de sitio.</p>
  <a class="btn btn-primary" href="../inicio/inicio.php">Volver al catálogo</a>
  <?= rp_cartucho('') ?>
</main>

<?php rp_footer(); ?>
