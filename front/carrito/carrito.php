<?php
include __DIR__ . '/../../back/Conexion_BD/sesion.php';
include '../../back/Conexion_BD/conexion.php';
include '../includes/layout.php';

// El contenido del carrito vive en el navegador (localStorage); aquí solo
// necesitamos saber si hay sesión para permitir reservar.
$logged = isset($_SESSION['user_id']);

// Los juegos: estilo de su carcasa para carrito.js y cuatro al azar para la balda del carrito vacío.
$sugeridos = [];
$karts = [];
$res = mysqli_query($conexion, "SELECT id, titulo, precio, imagen FROM producto WHERE LOWER(TRIM(categoria)) = 'videojuego' ORDER BY RAND()");
if ($res) {
  while ($p = mysqli_fetch_assoc($res)) {
    $file = basename(trim($p['imagen']));
    if ($file === '' || !file_exists(__DIR__ . "/../assets/img/videojuegos/$file")) $file = 'nintendogs.jpg';
    $p['img'] = "videojuegos/$file";
    $karts[$p['img']] = [rp_carcasa($p['img']), rp_encuadre($p['img'])];
    $sugeridos[] = $p;
  }
}
$sugeridos = array_slice($sugeridos, 0, 4);

rp_header('Carrito', 'carrito', 'Revisa los juegos y consolas de tu carrito, elige las semanas y haz la reserva.');
?>

<main id="contenido" class="page">
  <div class="page-head">
    <h1>Tu carrito</h1>
    <p class="muted" id="cart-sub"></p>
  </div>

  <div class="split" id="cart-layout" data-fianza="<?= RP_FIANZA_CONSOLA ?>" hidden>
    <div class="cart-items" id="cart-list"></div>

    <aside class="summary">
      <div class="cartucho"><div class="pegatina">
        <h2>Resumen</h2>
        <dl>
          <div><dt>Artículos</dt><dd id="s-items">0</dd></div>
          <div><dt>Consolas</dt><dd id="s-consolas">0,00 €</dd></div>
          <div><dt>Videojuegos</dt><dd id="s-juegos">0,00 €</dd></div>
          <div><dt>Devuelve antes del</dt><dd id="s-until"></dd></div>
        </dl>
        <p class="total" id="total">0,00 €</p>
        <p class="muted">Total del alquiler</p>
        <?php if ($logged): ?>
          <button class="btn btn-primary btn-block reservar" id="checkout" type="button">Reservar ahora</button>
        <?php else: ?>
          <a class="btn btn-primary btn-block reservar" href="../login/login.php">Inicia sesión para reservar</a>
          <p class="muted">Tu carrito se guarda: podrás continuar después de entrar.</p>
        <?php endif; ?>
        <dl class="fianza" id="s-fianza-fila" hidden>
          <div><dt>Fianza (se devuelve)</dt><dd id="s-fianza"></dd></div>
        </dl>
        <p class="muted">Recogida en la tienda, con <?= RP_DIAS_CORTESIA ?> días de cortesía en la devolución.</p>
      </div></div>
      <button class="btn btn-danger" id="clear-cart" type="button">Vaciar carrito</button>
    </aside>

    <!-- En el teléfono, el total y la reserva van fijos sobre las pestañas -->
    <div class="barra-reserva">
      <p><span class="sr-only">Total del alquiler: </span><strong id="barra-total">0,00 €</strong></p>
      <?php if ($logged): ?>
        <button class="btn btn-primary reservar" type="button">Reservar ahora</button>
      <?php else: ?>
        <a class="btn btn-primary" href="../login/login.php">Inicia sesión</a>
      <?php endif; ?>
    </div>
  </div>

  <div id="cart-empty" hidden>
    <div class="empty">
      <h2>Aún está en blanco</h2>
      <p>Elige consolas y juegos en el catálogo y aparecerán aquí.</p>
      <a class="btn btn-primary" href="../inicio/inicio.php#catalogo">Ir al catálogo</a>
      <?= rp_cartucho('') ?>
    </div>

    <?php if ($sugeridos): ?>
      <section class="sugeridos" aria-labelledby="sug-t">
        <h2 id="sug-t">Para estrenarlo</h2>
        <div class="balda">
          <?php foreach ($sugeridos as $p): ?>
            <a class="juego" href="../inicio/inicio.php?juego=<?= (int) $p['id'] ?>">
              <div class="plate"><?= rp_cartucho($p['img'], '', true) ?></div>
              <div class="canto">
                <h3><?= htmlspecialchars($p['titulo']) ?></h3>
                <span class="plataforma"><?= rp_plataforma($p['img']) ?></span>
                <span class="price"><?= str_replace('€', '&nbsp;€', htmlspecialchars($p['precio'])) ?> <small>/ semana</small></span>
              </div>
            </a>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endif; ?>
  </div>
</main>

<!-- Confirmación de la reserva -->
<dialog class="small" id="confirm-dialog" aria-labelledby="cd-title" data-lenis-prevent>
  <div class="cartucho"><div class="pegatina modal" id="cd-body">
    <h2 id="cd-title">Confirmar reserva</h2>
    <p class="muted" id="cd-text"></p>
    <p class="alert" id="cd-error" role="alert"></p>
    <div class="btn-row">
      <button class="btn btn-primary" type="button" id="cd-ok">Confirmar</button>
      <button class="btn" type="button" id="cd-cancel">Cancelar</button>
    </div>
  </div></div>
</dialog>

<script>
  window.RP_LOGGED = <?= $logged ? 'true' : 'false' ?>;
  window.RP_KARTS = <?= json_encode((object) $karts, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
</script>
<?php rp_footer(['carrito.js']); ?>
