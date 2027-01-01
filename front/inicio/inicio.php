<?php
include __DIR__ . '/../../back/Conexion_BD/sesion.php';
// Incluir el archivo de conexión a la base de datos.
include '../../back/Conexion_BD/conexion.php';
include '../includes/layout.php';

// Capturar mensaje flash (si existe) y eliminarlo de la sesión.
$flash = '';
if (isset($_SESSION['flash'])) {
  $flash = $_SESSION['flash'];
  unset($_SESSION['flash']);
}

// Todos los productos: primero consolas, luego videojuegos (orden del catálogo).
$productos = [];
$res = mysqli_query($conexion, "SELECT id, categoria, titulo, descripcion, precio, imagen FROM producto ORDER BY LOWER(categoria) = 'videojuego', id");
if ($res) {
  while ($p = mysqli_fetch_assoc($res)) {
    $cat = strtolower(trim($p['categoria'])) === 'consola' ? 'consola' : 'videojuego';
    $folder = $cat === 'consola' ? 'consolas' : 'videojuegos';
    $file = trim($p['imagen']) !== '' ? basename($p['imagen']) : '';
    // Imagen por defecto si no existe el archivo.
    if ($file === '' || !file_exists(__DIR__ . "/../assets/img/$folder/$file")) {
      $folder = 'videojuegos';
      $file = 'nintendogs.jpg';
    }
    $p['cat'] = $cat;
    $p['img'] = "$folder/$file";
    // El precio se guarda como texto ("15€"): lo pasamos a número.
    $p['num'] = (float) str_replace(',', '.', preg_replace('/[^0-9,.]/', '', $p['precio']));
    $productos[] = $p;
  }
}

$juegos = array_values(array_filter($productos, function ($p) { return $p['cat'] === 'videojuego'; }));
$consolas = array_values(array_filter($productos, function ($p) { return $p['cat'] === 'consola'; }));
$euros = function ($n) { return number_format($n, 0, ',', '.') . '&nbsp;€'; };
// El cartucho de la portada lleva un juego distinto en cada visita.
$portada = $juegos ? $juegos[array_rand($juegos)] : ['id' => 0, 'titulo' => 'RetroPlay', 'img' => 'videojuegos/nintendogs.jpg', 'num' => 0];

$plataformas = array_filter(array_unique(array_map(function ($p) { return rp_plataforma($p['img']); }, $juegos)));
sort($plataformas);

// Atributos data-* que leen los scripts del catálogo.
$datos = function ($p, $i) {
  $out = '';
  foreach (['id' => (int) $p['id'], 'cat' => $p['cat'], 'title' => $p['titulo'], 'price' => $p['num'], 'img' => $p['img'],
    'desc' => $p['descripcion'], 'color' => rp_color($p['img']), 'plat' => rp_plataforma($p['img']), 'anio' => rp_ficha($p['img'])[0], 'jugadores' => rp_ficha($p['img'])[1],
    'kart' => rp_carcasa($p['img']), 'enc' => rp_encuadre($p['img']), 'order' => $i] as $k => $v) {
    $out .= " data-$k=\"" . htmlspecialchars((string) $v, ENT_QUOTES) . '"';
  }
  return $out;
};

rp_header('Consolas y juegos retro en alquiler', 'inicio', 'Alquila consolas y videojuegos retro de 1 a 8 semanas. Elige cartucho, mira el precio y la fecha de devolución, y reserva.', $portada['img']);
?>

<main id="contenido">
  <section class="stage" id="stage" aria-label="Portada">
    <div class="stage-set" id="set" data-id="<?= (int) $portada['id'] ?>" data-cover="../assets/img/<?= htmlspecialchars($portada['img'], ENT_QUOTES) ?>">
      <div class="flood" id="flood" aria-hidden="true"></div>
      <p class="sr-only" aria-live="polite">En el cartucho: <span id="set-title"><?= htmlspecialchars($portada['titulo']) ?></span></p>
      <p class="titulo" id="titulo" aria-hidden="true"><span><?= htmlspecialchars($portada['titulo']) ?></span></p>

      <div class="flat" aria-hidden="true">
        <?= rp_cartucho($portada['img']) ?>
        <div class="slot"><i></i></div>
      </div>
      <canvas id="scene" aria-hidden="true"></canvas>

      <div class="hero-tienda">
        <h1>Consolas y juegos retro en alquiler, por semanas.</h1>
        <p class="saltos"><a class="enlace" href="#juegos"><?= count($juegos) ?> juegos</a> <a class="enlace" href="#consolas"><?= count($consolas) ?> consolas</a></p>
      </div>

      <div class="hero-mandos">
        <button class="tecla" type="button" id="prev" aria-label="Cartucho anterior"><?= rp_icon('prev') ?></button>
        <button class="tecla tecla-ancha" type="button" id="next">Otro cartucho</button>
        <button class="tecla" type="button" id="blow" hidden>Soplar</button>
      </div>

      <div class="hero-precio">
        <p><span class="plataforma" id="set-plat"><?= rp_plataforma($portada['img']) ?></span><strong id="set-price"><?= $euros($portada['num']) ?></strong> a la semana</p>
        <button class="btn btn-primary" type="button" id="rent">Alquilar este juego</button>
      </div>
    </div>
  </section>

  <section class="frase" id="como" aria-labelledby="como-t">
    <h2 class="sr-only" id="como-t">Calcula tu alquiler</h2>
    <p class="frase-texto">
      Me llevo
      <select id="calc-id" aria-label="Producto">
        <?php foreach (['Juegos' => $juegos, 'Consolas' => $consolas] as $grupo => $lista): ?>
          <optgroup label="<?= $grupo ?>">
            <?php foreach ($lista as $p): ?>
              <option value="<?= (int) $p['id'] ?>" <?= $p['id'] === $portada['id'] ? 'selected' : '' ?>><?= htmlspecialchars($p['titulo']) ?></option>
            <?php endforeach; ?>
          </optgroup>
        <?php endforeach; ?>
      </select>
      durante
      <select id="calc-weeks" aria-label="Semanas de alquiler">
        <?php for ($w = 1; $w <= 8; $w++): ?>
          <option value="<?= $w ?>"><?= $w ?> <?= $w === 1 ? 'semana' : 'semanas' ?></option>
        <?php endfor; ?>
      </select>.
      <span aria-live="polite">Son <b id="calc-total"><?= $euros($portada['num']) ?></b> y lo devuelvo antes del <b id="calc-until"><?= date('j/n/Y', strtotime('+1 week')) ?></b>.</span>
    </p>
    <div class="frase-pie">
      <button class="btn btn-primary" type="button" id="calc-add">Añadir al carrito</button>
      <p>Para reservar necesitas una cuenta. Si te quedas a medias, repites la reserva desde «Reservas».</p>
    </div>
  </section>

  <section class="condiciones" aria-labelledby="cond-t">
    <div class="condiciones-pegatina">
      <h2 id="cond-t">Cómo funciona el alquiler</h2>
      <dl>
        <div><dt>Recogida</dt><dd>Recoges el pedido en la tienda y lo devuelves allí.</dd></div>
        <div><dt>Fianza</dt><dd><?= RP_FIANZA_CONSOLA ?>&nbsp;€ por consola, que se devuelven al entregarla. Los juegos no llevan fianza.</dd></div>
        <div><dt>Retrasos</dt><dd>Tienes <?= RP_DIAS_CORTESIA ?> días de cortesía. Pasados esos días se cobra otra semana.</dd></div>
      </dl>
    </div>
  </section>

  <div class="catalogo" id="catalogo">
    <div class="toolbar">
      <label class="search">
        <span class="sr-only">Buscar productos</span>
        <input class="input" type="search" id="q" placeholder="Busca Mario o Zelda" autocomplete="off">
      </label>
      <div class="filters" role="group" aria-label="Filtrar por categoría">
        <button class="filter active" type="button" data-filter="todo" aria-pressed="true">Todo</button>
        <button class="filter" type="button" data-filter="videojuego" aria-pressed="false">Juegos</button>
        <button class="filter" type="button" data-filter="consola" aria-pressed="false">Consolas</button>
        <button class="filter" type="button" data-filter="fav" aria-pressed="false">Favoritos</button>
      </div>
      <label>
        <span class="sr-only">Filtrar por plataforma</span>
        <select id="platform">
          <option value="">Todas las plataformas</option>
          <?php foreach ($plataformas as $pl): ?>
            <option><?= htmlspecialchars($pl) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>
        <span class="sr-only">Ordenar por</span>
        <select id="sort">
          <option value="default">Orden de la balda</option>
          <option value="price-asc">Precio: menor a mayor</option>
          <option value="price-desc">Precio: mayor a menor</option>
          <option value="name">Nombre A-Z</option>
        </select>
      </label>
      <p id="result-count" aria-live="polite"></p>
    </div>

    <section class="juegos" id="juegos" aria-labelledby="juegos-t">
      <h2 id="juegos-t">Juegos</h2>
      <div class="balda" id="grid">
        <?php foreach ($juegos as $i => $p): $t = htmlspecialchars($p['titulo'], ENT_QUOTES); ?>
          <article class="item juego"<?= $datos($p, $i) ?> style="<?= rp_carcasa($p['img']) ?>">
            <button class="plate" type="button" data-action="details" aria-label="Ver ficha de <?= $t ?>">
              <?= rp_cartucho($p['img'], '', true) ?>
            </button>
            <button class="fav" type="button" aria-label="Favorito: <?= $t ?>" aria-pressed="false"><?= rp_icon('heart') ?></button>
            <div class="canto">
              <h3><?= $t ?></h3>
              <p class="plataforma"><?= rp_plataforma($p['img']) ?></p>
              <p class="price"><?= $euros($p['num']) ?> <small>/ semana</small></p>
              <button class="tecla tecla-mas" type="button" data-action="add" aria-label="Añadir <?= $t ?> al carrito"><?= rp_icon('plus') ?></button>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </section>

    <section class="consolas" id="consolas" aria-labelledby="consolas-t">
      <div class="vitrina">
        <h2 id="consolas-t">Consolas</h2>
        <?php if ($consolas): ?>
          <div class="vitrina-foto cartucho" aria-hidden="true"><div class="pegatina"><img id="vitrina" src="../assets/img/<?= htmlspecialchars($consolas[0]['img'], ENT_QUOTES) ?>" alt="" loading="lazy" width="800" height="600"></div></div>
        <?php endif; ?>
      </div>
      <div class="indice" id="indice">
        <?php foreach ($consolas as $i => $p): $t = htmlspecialchars($p['titulo'], ENT_QUOTES); ?>
          <article class="item maquina"<?= $datos($p, $i) ?>>
            <button class="plate" type="button" data-action="details" aria-label="Ver ficha de <?= $t ?>">
              <img src="../assets/img/<?= htmlspecialchars($p['img'], ENT_QUOTES) ?>" alt="" loading="lazy" width="96" height="72">
            </button>
            <div class="maquina-texto">
              <h3><?= $t ?></h3>
              <p><?= htmlspecialchars($p['descripcion']) ?></p>
            </div>
            <p class="price"><?= $euros($p['num']) ?></p>
            <button class="fav" type="button" aria-label="Favorito: <?= $t ?>" aria-pressed="false"><?= rp_icon('heart') ?></button>
            <button class="tecla tecla-mas" type="button" data-action="add" aria-label="Añadir <?= $t ?> al carrito"><?= rp_icon('plus') ?></button>
          </article>
        <?php endforeach; ?>
      </div>
    </section>

    <div class="empty" id="empty" hidden>
      <h2>Nada en esa ranura</h2>
      <p>Prueba con otra búsqueda o quita los filtros.</p>
      <button class="btn" type="button" id="reset-filters">Quitar filtros</button>
    </div>
  </div>
</main>

<dialog id="product-dialog" aria-labelledby="pd-title" data-lenis-prevent>
  <button class="modal-close" type="button" data-close aria-label="Cerrar"><?= rp_icon('x') ?></button>
  <div class="sheet cartucho">
    <div class="sheet-img"><img id="pd-img" alt="" width="600" height="500"></div>
    <div class="sheet-body">
      <h2 id="pd-title"></h2>
      <p class="plataforma" id="pd-plat"></p>
      <p class="muted" id="pd-desc"></p>
      <dl class="datos" id="pd-datos">
        <div><dt>Año</dt><dd id="pd-anio"></dd></div>
        <div><dt>Jugadores</dt><dd id="pd-jugadores"></dd></div>
      </dl>
      <label class="weeks">
        <span id="pd-price" class="price"></span>
        <select id="pd-weeks" aria-label="Semanas de alquiler">
          <?php for ($w = 1; $w <= 8; $w++): ?>
            <option value="<?= $w ?>"><?= $w ?> <?= $w === 1 ? 'semana' : 'semanas' ?></option>
          <?php endfor; ?>
        </select>
      </label>
      <div aria-live="polite">
        <p class="sheet-total" id="pd-total"></p>
        <p class="muted" id="pd-until"></p>
      </div>
      <p id="pd-fianza">Fianza de <?= RP_FIANZA_CONSOLA ?>&nbsp;€, se devuelve al entregarla.</p>
      <button class="btn btn-primary" type="button" id="pd-add">Añadir al carrito</button>
      <button class="btn" type="button" id="pd-try">Probar en la consola</button>
    </div>
  </div>
</dialog>

<?php if ($flash !== ''): ?>
  <script>window.addEventListener('DOMContentLoaded', function () { RP.toast(<?= json_encode($flash, JSON_HEX_TAG) ?>, 'ok'); });</script>
<?php endif; ?>

<?php rp_footer(['inicio.js', 'cartucho.js']); ?>
