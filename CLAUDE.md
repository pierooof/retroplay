# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

RetroPlay is a rental shop for retro consoles and videogames: plain PHP (mysqli), MySQL and vanilla JS/CSS. There is no framework, package manager, build step, linter or test suite. UI text, comments and identifiers are in Spanish; keep them that way.

## Commands

Run from the repo root, because pages use relative paths between `front/` and `back/`:

```bash
# Create the database, its MySQL user and the seed data.
# DESTRUCTIVE: starts with DROP DATABASE IF EXISTS retroplay.
sudo mysql < BBDD/setup.sql

# Serve, then open http://localhost:8000/front/inicio/inicio.php
php -S localhost:8000

# Syntax-check every PHP file (the only automated check available)
find front back -name '*.php' -print0 | xargs -0 -n1 php -l
```

- On a second run, `setup.sql` stops with an error at the final `CREATE USER 'if0_36418436'@'%'` (InfinityFree hosting user, no `IF NOT EXISTS`). By then the tables and seed data are already in place.
- DB credentials are hardcoded in `back/Conexion_BD/conexion.php` and must match `setup.sql`.

## Architecture

**All writes go through `back/Procesar/procesar.php`**, which dispatches on `$_POST['accion']`: `registro`, `login`, `create_reserva`, `update_profile`. Pages under `front/` only read from the DB, including `conexion.php` directly. Two response styles:

- Form actions redirect with `volver($pagina, $clave, $valor)`, passing messages in the query string (`?error=...`, `?registrado=1`, `?ok=1`). The welcome message after login uses `$_SESSION['flash']` instead.
- `create_reserva` is called with `fetch` from `carrito.js` and returns JSON `{success, error | reserva_id, total}`. The outer `catch` also special-cases it, so any new JSON action needs the same treatment there.

Login state is `$_SESSION['user_id']` and `$_SESSION['nickname']`.

**Page layout.** Every page starts the session with `back/Conexion_BD/sesion.php` (sets HttpOnly + SameSite=Lax; don't call `session_start()` directly) and uses `rp_header()` / `rp_footer(['page.js'])` from `front/includes/layout.php`, which also provides `rp_icon($name)`, `rp_cartucho($img)` (CSS cartridge; shell colour by platform via `rp_carcasa`, cover framing via `rp_encuadre`, game year/players in `rp_ficha`) and `rp_asset($path)` (cache-busted asset URL).

**Home scene.** `inicio.js` writes the cartridge state to `RP.stage` (`p` inserted, `lift` ejected, `blow`, `src`); `cartucho.js` (an ES module using three.js) only reads it to draw the 3D cartridge and console. Without WebGL or with reduced motion, the CSS version stays.

**Game colour.** The loaded game tints the whole site through `--game` on `<html>`. The colour per game comes from `rp_color()` in `layout.php`, keyed by image filename (add an entry for each new game; keep colours light enough for the dark ink). The platform shown per game comes from `rp_plataforma()`, keyed the same way (add an entry there too). `inicio.js` saves the current game in `localStorage` (`retroplay_juego`) and the `<head>` script restores it on every page. Libraries (three, GSAP, Lenis) are committed in `front/assets/vendor/`. Read `DESIGN.md` before changing the look: it defines palette, typography and motion rules.

**The cart lives only in the browser** (`localStorage`, `retroplay_cart_v2`) until checkout. `front/assets/js/app.js` loads on every `rp_footer` page and exposes `window.RP` (`RP.cart`, `toast`, `money`, `esc`, `fly`, `reveal`); page scripts build on it. Cart writes dispatch `cart:change`; changes from another tab dispatch `cart:external`. Product ids in the cart are strings and compared with `===`. Favourites (`retroplay_favs`) and theme (`retroplay_theme`) are also localStorage only.

The catalogue is fully server-rendered by `inicio.php` with product data in `data-*` attributes on each card; `inicio.js` searches, filters and sorts those DOM nodes without further requests.

## Things that must stay in sync

- **Prices** are stored as text (`'15€'`) in `producto.precio`. The same parsing expression is repeated in `procesar.php` (`precio_a_numero`), `reservas.php` (`precio_num`) and `inicio.php`. Checkout recomputes the total from the DB and ignores any price sent by the browser.
- **Cart limits** (10 units, 8 weeks): `MAX_CANTIDAD`/`MAX_SEMANAS` in `procesar.php` and `MAX_QTY`/`MAX_WEEKS` in `app.js`.
- **Password rules**: `back/Validadores/validar_contrasena.php` and the inline script in `registro.php`.
- **Product images**: `producto.imagen` is a bare filename, resolved to `front/assets/img/consolas/` or `videojuegos/` depending on `categoria`, falling back to `videojuegos/nintendogs.jpg`. This logic is duplicated in `inicio.php` and `reservas.php`.

A reservation has no stored status: `reservas.php` derives active/finished from `fecha` plus the longest `semanas` among its lines.

Styling is a single file, `front/assets/css/retroplay.css`, with colour tokens as CSS variables and `light` (default, the colour theme) / `dark` themes via `data-theme` on `<html>`. `front/error/404.php` is served by `front/.htaccess` (Apache only; `php -S` ignores it).

- **Cart page**: `carrito.php` exposes shell colour and cover framing per game image as `window.RP_KARTS`, so `carrito.js` needs no platform map. On phones the summary button is hidden and `.barra-reserva` (fixed above the tabs) takes over; both buttons are `.reservar`.
- **Page transitions**: `.topbar` (and the phone `.nav`) have their own `view-transition-name` so they stay put; only the root snapshot drops.
- **SEO**: `rp_header()` emits JSON-LD and adds `noindex` by script name (cart, reservations, account, 404). Add public pages to `front/sitemap.php`; `robots.txt` still needs the `Sitemap:` line with the real domain.
