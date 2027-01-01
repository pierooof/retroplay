<?php
// Plantilla común: cabecera con navegación y pie de página.
// Cada página llama a rp_header() al principio y a rp_footer() al final.

// Condiciones del alquiler que se muestran en la web (la fianza no entra en el total de la reserva).
const RP_FIANZA_CONSOLA = 50;
const RP_DIAS_CORTESIA = 2;

// Iconos SVG (trazo, 24x24). Se usan en la navegación móvil y en algunos botones.
function rp_icon($name)
{
  $paths = [
    'home' => '<path d="M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z"/>',
    'user' => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
    'calendar' => '<path d="M3 4h18v18H3zM16 2v4M8 2v4M3 10h18"/>',
    'cart' => '<circle cx="9" cy="20" r="1"/><circle cx="18" cy="20" r="1"/><path d="M2 3h3l2.7 12.4a2 2 0 0 0 2 1.6h7.7a2 2 0 0 0 2-1.6L21 8H6"/>',
    'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>',
    'moon' => '<path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/>',
    'heart' => '<path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1.1L12 21l7.8-7.5 1-1.1a5.5 5.5 0 0 0 0-7.8z"/>',
    'eye' => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
    'eye-off' => '<path d="M17.9 17.9A10.1 10.1 0 0 1 12 19c-6.5 0-10-7-10-7a18 18 0 0 1 5.1-5.9M9.9 5.2A9.7 9.7 0 0 1 12 5c6.5 0 10 7 10 7a18 18 0 0 1-2.2 3.2M1 1l22 22"/>',
    'x' => '<path d="M18 6 6 18M6 6l12 12"/>',
    'plus' => '<path d="M12 5v14M5 12h14"/>',
    'prev' => '<path d="m14 6-6 6 6 6"/>',
  ];
  $p = isset($paths[$name]) ? $paths[$name] : '';
  return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="square" aria-hidden="true">' . $p . '</svg>';
}

// Cartucho dibujado en CSS, con la carátula como etiqueta.
function rp_cartucho($img, $alt = '', $lazy = false)
{
  $pegatina = $img === ''
    ? '<span class="kart-label"></span>'   // pegatina en blanco
    : '<img class="kart-label" src="../assets/img/' . htmlspecialchars($img, ENT_QUOTES) . '" alt="' . htmlspecialchars($alt, ENT_QUOTES) . '" width="360" height="338" style="' . rp_encuadre($img) . '"'
      . ($lazy ? ' loading="lazy"' : '') . '>';
  $estilo = rp_carcasa($img);
  return '<div class="kart"' . ($estilo !== '' ? ' style="' . $estilo . '"' : '') . '><span class="kart-grip"><i></i><i></i><i></i></span>' . $pegatina . '</div>';
}

// URL de un recurso con la fecha de modificación, para que el navegador no use una copia vieja.
function rp_asset($path)
{
  $file = __DIR__ . '/../assets/' . $path;
  return '../assets/' . $path . (file_exists($file) ? '?v=' . filemtime($file) : '');
}

// Color de cada juego: tiñe la web cuando su cartucho está puesto.
// Siempre claros o medios: la tinta oscura tiene que leerse encima.
function rp_color($img)
{
  $colores = [
    'crash1' => '#f58f35', 'dk_country' => '#8cc63f', 'ff7' => '#86cfc4', 'goldeneye' => '#dba63a',
    'mario64' => '#ff6552', 'mario_nes' => '#ff7d4f', 'mario_world' => '#ffcf2e', 'mariokart64' => '#5cb8ff',
    'mariokart_ds' => '#ff7272', 'new_mario_ds' => '#52c4f5', 'nintendogs' => '#f0a583', 'pokemon_azul' => '#63a6ff',
    'pokemon_emerald' => '#3dcb8f', 'pokemon_rojo' => '#ff7043', 'sf2' => '#ffa72e', 'sonic_1' => '#5c9dff',
    'spyro' => '#b891ff', 'tetris_gb' => '#7799ff', 'zelda_gb' => '#e3b341', 'zelda_oot' => '#cdb551',
  ];
  $clave = pathinfo($img, PATHINFO_FILENAME);
  return isset($colores[$clave]) ? $colores[$clave] : '#c7c4bc';
}

// Plataforma de cada juego; '' si no se conoce (las consolas no tienen).
function rp_plataforma($img)
{
  $plataformas = [
    'mario_nes' => 'NES', 'tetris_gb' => 'Game Boy', 'pokemon_rojo' => 'Game Boy', 'pokemon_azul' => 'Game Boy',
    'zelda_gb' => 'Game Boy', 'mario_world' => 'Super Nintendo', 'sf2' => 'Super Nintendo', 'dk_country' => 'Super Nintendo',
    'sonic_1' => 'Mega Drive', 'mario64' => 'Nintendo 64', 'zelda_oot' => 'Nintendo 64', 'goldeneye' => 'Nintendo 64',
    'mariokart64' => 'Nintendo 64', 'ff7' => 'PlayStation', 'crash1' => 'PlayStation', 'spyro' => 'PlayStation',
    'pokemon_emerald' => 'Game Boy Advance', 'new_mario_ds' => 'Nintendo DS', 'nintendogs' => 'Nintendo DS',
    'mariokart_ds' => 'Nintendo DS',
  ];
  $clave = pathinfo($img, PATHINFO_FILENAME);
  return isset($plataformas[$clave]) ? $plataformas[$clave] : '';
}

// Año de lanzamiento original y número de jugadores de cada juego.
function rp_ficha($img)
{
  $fichas = [
    'mario_nes' => [1985, '1 a 2'], 'tetris_gb' => [1989, '1 a 2'], 'pokemon_rojo' => [1996, '1 a 2'],
    'pokemon_azul' => [1996, '1 a 2'], 'zelda_gb' => [1993, '1'], 'mario_world' => [1990, '1 a 2'],
    'sonic_1' => [1991, '1'], 'sf2' => [1992, '1 a 2'], 'dk_country' => [1994, '1 a 2'], 'mario64' => [1996, '1'],
    'zelda_oot' => [1998, '1'], 'goldeneye' => [1997, '1 a 4'], 'mariokart64' => [1996, '1 a 4'], 'ff7' => [1997, '1'],
    'crash1' => [1996, '1'], 'spyro' => [1998, '1'], 'pokemon_emerald' => [2004, '1 a 4'],
    'new_mario_ds' => [2006, '1 a 4'], 'nintendogs' => [2005, '1'], 'mariokart_ds' => [2005, '1 a 8'],
  ];
  $clave = pathinfo($img, PATHINFO_FILENAME);
  return isset($fichas[$clave]) ? $fichas[$clave] : ['', ''];
}

// Color de la carcasa según la plataforma, como estilo en línea. '' deja el gris (NES, consolas, en blanco).
function rp_carcasa($img)
{
  $carcasas = [ // carcasa, muescas, corazón, corazón marcado, filo
    'Game Boy' => ['#d6d0c0', '#aca593'],
    'Super Nintendo' => ['#cdd0d8', '#9a9eab'],
    'Mega Drive' => ['#2e2c33', '#8a8791', '#fff', '#ff8ab8', '#77747f'],
    'Nintendo 64' => ['#9d9ba1', '#68666e', '#141216', '#6d0a38'],
    'PlayStation' => ['#45434a', '#8d8a94', '#fff', '#ff9cc2', '#77747f'],
    'Game Boy Advance' => ['#9db3a3', '#6a8273', '#141216', '#6d0a38'],
    'Nintendo DS' => ['#465060', '#8c99ad', '#fff', '#ff9cc2', '#78849a'],
  ];
  $clave = rp_plataforma($img);
  if (!isset($carcasas[$clave])) return '';
  $estilo = '';
  foreach (['carcasa', 'muesca', 'fav', 'fav-on', 'filo'] as $i => $nombre) {
    if (isset($carcasas[$clave][$i])) $estilo .= "--$nombre:{$carcasas[$clave][$i]};";
  }
  return $estilo;
}

// Encuadre de la carátula en la pegatina, para que no se corte el logotipo. '' la centra.
function rp_encuadre($img)
{
  $encuadres = [
    'mario64' => 'object-position:0 50%', 'mariokart64' => 'object-position:10% 50%',
    'dk_country' => 'object-position:0 50%', 'goldeneye' => 'object-position:8% 50%',
    'zelda_oot' => 'object-position:30% 50%', 'mario_world' => 'object-position:50% 30%',
    'sf2' => 'object-position:50% 92%', 'crash1' => 'object-position:50% 20%',
    'spyro' => 'object-position:50% 0', 'tetris_gb' => 'object-position:50% 0',
    'pokemon_rojo' => 'object-position:50% 75%', 'pokemon_azul' => 'object-position:50% 30%',
    'sonic_1' => 'object-fit:contain', // logotipo arriba y abajo: entera
  ];
  $clave = pathinfo($img, PATHINFO_FILENAME);
  return isset($encuadres[$clave]) ? $encuadres[$clave] : '';
}

// Cabecera HTML + barra de navegación.
// $active: 'inicio' | 'carrito' | 'reservas' | 'cuenta'. $img: juego que da color a la página.
function rp_header($title, $active = '', $description = 'Alquila consolas y videojuegos retro por semanas.', $img = '')
{
  $logged = isset($_SESSION['user_id']);
  $links = [
    'inicio' => ['../inicio/inicio.php', 'home', 'Catálogo'],
    'reservas' => ['../mis_reservas/reservas.php', 'calendar', 'Reservas'],
    'cuenta' => [$logged ? '../mi_cuenta/mi_cuenta.php' : '../login/login.php', 'user', $logged ? 'Mi cuenta' : 'Entrar'],
  ];
  $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
  $origen = ($https ? 'https' : 'http') . '://' . htmlspecialchars(isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost', ENT_QUOTES);
  $url = $origen . htmlspecialchars($_SERVER['SCRIPT_NAME'], ENT_QUOTES);
  $front = $origen . htmlspecialchars(dirname($_SERVER['SCRIPT_NAME'], 2), ENT_QUOTES);
  ?>
<!DOCTYPE html>
<html lang="es" data-theme="light"<?= $img !== '' ? ' style="--game:' . rp_color($img) . '"' : '' ?>>

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <title><?= htmlspecialchars($title) ?> | RetroPlay</title>
  <meta name="description" content="<?= htmlspecialchars($description) ?>">
  <?php if (in_array(basename($_SERVER['SCRIPT_NAME']), ['carrito.php', 'reservas.php', 'mi_cuenta.php', '404.php'], true)): ?>
    <meta name="robots" content="noindex">
  <?php endif; ?>
  <?php
  // Datos estructurados: solo lo que es cierto. El Host llega del visitante, así que va escapado con las banderas HEX.
  $sitio = ($https ? 'https' : 'http') . '://' . (isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost') . dirname($_SERVER['SCRIPT_NAME'], 2) . '/inicio/inicio.php';
  $ld = ['@context' => 'https://schema.org', '@graph' => [
    ['@type' => 'WebSite', 'name' => 'RetroPlay', 'url' => $sitio],
    ['@type' => 'Organization', 'name' => 'RetroPlay', 'url' => $sitio],
  ]];
  ?>
  <script type="application/ld+json"><?= json_encode($ld, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
  <link rel="canonical" href="<?= $url ?>">
  <meta property="og:type" content="website">
  <meta property="og:site_name" content="RetroPlay">
  <meta property="og:title" content="<?= htmlspecialchars($title) ?>">
  <meta property="og:description" content="<?= htmlspecialchars($description) ?>">
  <meta property="og:url" content="<?= $url ?>">
  <meta property="og:image" content="<?= $front ?>/assets/img/og.jpg">
  <meta name="twitter:card" content="summary_large_image">
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'><path fill='%232b2930' d='M2 1h10v2h2v12H2z'/><path fill='%23ffcf2e' d='M4 5h8v7H4z'/></svg>">
  <script>
    // Tema y color del último cartucho antes de pintar, para evitar parpadeos.
    try {
      var raiz = document.documentElement;
      raiz.setAttribute('data-theme', localStorage.getItem('retroplay_theme') || 'light');
      var juego = JSON.parse(localStorage.getItem('retroplay_juego') || 'null');
      if (juego && /^#[0-9a-f]{6}$/i.test(juego.color) && !raiz.style.getPropertyValue('--game')) raiz.style.setProperty('--game', juego.color);
    } catch (e) { }
    // Si el navegador cancela la transición entre páginas, no es un error.
    ['pageswap', 'pagereveal'].forEach(function (name) {
      addEventListener(name, function (e) {
        var t = e.viewTransition;
        if (t) [t.ready, t.finished, t.updateCallbackDone].forEach(function (p) { if (p) p.catch(function () { }); });
      });
    });
  </script>
  <style>@view-transition { navigation: auto; } @media (prefers-reduced-motion: reduce) { @view-transition { navigation: none; } }</style>
  <link rel="preload" href="../assets/fonts/archivo-latin.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="<?= rp_asset('css/retroplay.css') ?>">
</head>

<body class="page-<?= htmlspecialchars($active ?: 'auth') ?>">
  <a class="skip" href="#contenido">Saltar al contenido</a>
  <header class="topbar">
    <a class="brand" href="../inicio/inicio.php" aria-label="RetroPlay, ir al catálogo">RetroPlay</a>
    <nav class="nav" aria-label="Principal">
      <?php foreach ($links as $key => $l): ?>
        <a href="<?= $l[0] ?>" <?= $active === $key ? 'aria-current="page"' : '' ?>>
          <?= rp_icon($l[1]) ?><span><?= $l[2] ?></span>
        </a>
      <?php endforeach; ?>
      <a id="cart-link" class="nav-cart" href="../carrito/carrito.php" <?= $active === 'carrito' ? 'aria-current="page"' : '' ?>>
        <?= rp_icon('cart') ?><span>Carrito</span>
        <b id="cart-badge" class="badge"><span class="sr-only">Artículos: </span><span id="cart-count">0</span></b>
      </a>
    </nav>
    <button class="theme" id="theme-toggle" type="button" aria-label="Cambiar entre tema de color y oscuro">
      <span class="i-sun"><?= rp_icon('sun') ?></span><span class="i-moon"><?= rp_icon('moon') ?></span>
    </button>
  </header>
  <?php
}

// Pie de página (la consola donde encaja la página) y scripts comunes.
// $scripts: ficheros JS de la página.
function rp_footer($scripts = [])
{
  ?>
  <footer class="consola">
    <div class="contactos" aria-hidden="true"></div>
    <div class="consola-cuerpo">
      <p class="consola-nombre" aria-hidden="true">RetroPlay</p>
      <div>
        <p class="consola-texto">Alquiler de consolas y videojuegos clásicos, por semanas.</p>
        <p class="consola-credito">Foto de la Dreamcast: <a href="https://commons.wikimedia.org/wiki/File:Dreamcast-Console-Set.jpg">Evan-Amos</a>, <a href="https://creativecommons.org/licenses/by-sa/3.0/">CC BY-SA 3.0</a>, recortada.</p>
      </div>
      <nav class="mandos" aria-label="Pie">
        <a href="../mis_reservas/reservas.php"><i aria-hidden="true"></i>Reservas</a>
        <a href="../carrito/carrito.php"><i aria-hidden="true"></i>Carrito</a>
        <a href="#contenido"><i aria-hidden="true"></i>Arriba</a>
      </nav>
    </div>
  </footer>
  <div id="toasts" class="toasts" aria-live="polite"></div>
  <script src="../assets/vendor/gsap.min.js"></script>
  <script src="../assets/vendor/ScrollTrigger.min.js"></script>
  <script src="../assets/vendor/lenis.min.js"></script>
  <script src="<?= rp_asset('js/app.js') ?>"></script>
  <?php foreach ($scripts as $s): ?>
    <script <?= $s === 'cartucho.js' ? 'type="module" fetchpriority="low" ' : '' ?>src="<?= rp_asset('js/' . $s) ?>"></script>
  <?php endforeach; ?>
</body>

</html>
  <?php
}
