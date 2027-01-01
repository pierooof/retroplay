/* Portada: cartucho, color y título. Catálogo: búsqueda, filtros, orden, favoritos, ficha y carrito */
(function () {
  'use strict';

  var FAV_KEY = 'retroplay_favs';
  var IMG = '../assets/img/';
  var $ = function (id) { return document.getElementById(id); };
  var gsap = window.gsap, ScrollTrigger = window.ScrollTrigger;
  var motion = !!gsap && !RP.reducedMotion;

  var cards = Array.prototype.slice.call(document.querySelectorAll('.item'));
  var products = cards.map(function (card) {
    var d = card.dataset;
    return { id: d.id, title: d.title, price: parseFloat(d.price) || 0, img: d.img, cat: d.cat, desc: d.desc, color: d.color, plat: d.plat, anio: d.anio, jugadores: d.jugadores, kart: d.kart, enc: d.enc, card: card };
  });
  var games = products.filter(function (p) { return p.cat === 'videojuego'; });
  function byId(id) { return products.filter(function (p) { return p.id === id; })[0]; }

  // "5 €" sin decimales si es entero, como en el PHP
  function euros(n) { return n % 1 ? RP.money(n) : n + '\u00a0€'; }

  /* ==========================================================
     Escenario: estado que lee la escena 3D (cartucho.js)
     p = lo metido que está el cartucho (0 fuera, 1 dentro)
     lift = lo que ha salido disparado hacia arriba (1 fuera de pantalla)
     ========================================================== */
  var set = $('set');
  var flat = set.querySelector('.flat');
  var flood = $('flood');
  var stage = RP.stage = { p: 0, scroll: 0, forced: 0, lift: 0, blow: false, src: set.dataset.cover };
  var game = byId(set.dataset.id);

  function paintStage() {
    stage.p = Math.max(stage.scroll, stage.forced);
    flat.style.setProperty('--p', stage.p);
    flat.style.transform = stage.lift ? 'translateY(' + -130 * stage.lift + '%)' : '';
    set.classList.toggle('on', stage.p > 0.96);
  }

  if (motion && ScrollTrigger) {
    gsap.registerPlugin(ScrollTrigger);
    var phone = window.matchMedia('(max-width: 700px)');
    ScrollTrigger.create({
      trigger: '#stage',
      start: 'top top',
      end: function () { return phone.matches ? '+=220' : 'bottom bottom'; },
      invalidateOnRefresh: true,
      onUpdate: function (st) { stage.scroll = Math.min(1, st.progress / 0.85); paintStage(); }
    });
  }

  /* ---------- Título: cada línea se estira o se estrecha hasta llenar el ancho ---------- */
  var titulo = $('titulo');
  var title = $('set-title').textContent;
  var WIDTHS = [62, 100, 125];

  // Ancho de un texto a 100px en cada uno de los anchos de la fuente
  function measure(text, probe) {
    probe.textContent = text;
    return WIDTHS.map(function (w) { probe.style.fontStretch = w + '%'; return probe.getBoundingClientRect().width; });
  }

  // Todas las formas de repartir las palabras en 1, 2 o 3 líneas
  function splits(words) {
    var out = [[words.join(' ')]];
    for (var i = 1; i < words.length; i++) {
      out.push([words.slice(0, i).join(' '), words.slice(i).join(' ')]);
      for (var j = i + 1; j < words.length; j++) {
        out.push([words.slice(0, i).join(' '), words.slice(i, j).join(' '), words.slice(j).join(' ')]);
      }
    }
    return out;
  }

  function stretchFor(w, target) {
    if (target >= w[2]) return 125;
    var k = target > w[1] ? 1 : 0;
    return Math.max(62, WIDTHS[k] + (WIDTHS[k + 1] - WIDTHS[k]) * (target - w[k]) / (w[k + 1] - w[k]));
  }

  function fitTitle() {
    var W = titulo.clientWidth, H = titulo.clientHeight;
    if (!W || !H) return;
    titulo.textContent = '';
    var probe = document.createElement('span');
    probe.style.cssText = 'display:inline-block;font-size:100px;visibility:hidden;position:absolute;transition:none!important';
    titulo.appendChild(probe);

    var cache = {}, best = null;
    // en pantallas anchas siempre una línea: con dos, el cartucho taparía una palabra
    (W > 900 ? [[title]] : splits(title.split(/\s+/))).forEach(function (texts) {
      var lines = texts.map(function (t) {
        var w = cache[t] || (cache[t] = measure(t, probe));
        // las mayúsculas con tilde necesitan más alto
        return { text: t, w: w, max: W / w[0] * 100, lh: 0.8, pad: /[ÁÉÍÓÚÑÜ]/i.test(t) ? 0.19 : 0 };
      });
      // tope de tamaño común: las líneas largas dejan su alto sobrante a las demás
      var lo = 0, hi = H * 2;
      for (var n = 0; n < 24; n++) {
        var mid = (lo + hi) / 2;
        var sum = lines.reduce(function (s, l) { return s + Math.min(mid, l.max) * (l.lh + l.pad); }, 0);
        if (sum > H) hi = mid; else lo = mid;
      }
      var area = 0;
      lines.forEach(function (l) {
        l.size = Math.min(lo, l.max);
        area += l.size * Math.min(W, l.w[2] * l.size / 100);
      });
      if (!best || area > best.area * 1.02) best = { area: area, lines: lines };
    });

    titulo.textContent = '';
    best.lines.forEach(function (l) {
      var span = document.createElement('span');
      span.textContent = l.text;
      span.style.cssText = 'width:max-content;font-size:' + l.size + 'px;line-height:' + l.lh + ';padding-top:' + l.pad + 'em;font-stretch:' + stretchFor(l.w, W / l.size * 100) + '%';
      titulo.appendChild(span);
      var real = span.getBoundingClientRect().width;   // ajuste final: el eje de ancho no es lineal
      if (real > W) span.style.fontSize = l.size * W / real + 'px';
    });
  }

  function dropTitle() {
    gsap.from(titulo.children, { yPercent: -130, duration: 0.5, ease: 'back.out(1.3)', stagger: { each: 0.06, from: 'end' } });
  }

  fitTitle();
  if (document.fonts) document.fonts.load('900 100px Archivo').then(fitTitle);
  window.addEventListener('resize', fitTitle);

  /* ---------- Cambio de cartucho: su color tiñe toda la web ---------- */
  function saveGame() {
    try { localStorage.setItem('retroplay_juego', JSON.stringify({ id: game.id, color: game.color })); } catch (e) { /* sin almacenamiento */ }
  }

  // el cartucho nuevo y, con él, su nombre, plataforma y precio
  function loadGame() {
    // cartucho.js lee carcasa y encuadre del cartucho plano al cambiar stage.src
    flat.querySelector('.kart').style.cssText = game.kart;
    var label = flat.querySelector('.kart-label');
    label.style.cssText = game.enc;
    stage.src = label.src = IMG + game.img;
    title = game.title;
    fitTitle();
    $('set-title').textContent = title;
    $('set-price').textContent = euros(game.price);
    $('set-plat').textContent = game.plat;
    calcId.value = game.id;
    paintCalc();
  }

  function paintColor() {
    var raiz = document.documentElement;
    // en oscuro el color cambia de golpe: sin transiciones que mezclen el viejo con el nuevo
    var oscuro = raiz.getAttribute('data-theme') === 'dark';
    if (oscuro) raiz.classList.add('encaje');
    raiz.style.setProperty('--game', game.color);
    saveGame();
    if (oscuro) { void raiz.offsetWidth; raiz.classList.remove('encaje'); }
  }

  var swapTl = null;
  function setGame(p, instant) {
    if (!p || p === game) return;
    if (swapTl) swapTl.progress(1);   // si ya había un cambio en marcha, se termina de golpe
    game = p;
    if (!motion || instant) { loadGame(); paintColor(); return; }

    var circle = { r: 0 };
    swapTl = gsap.timeline({ onUpdate: paintStage, onComplete: function () { swapTl = null; flood.style.cssText = ''; paintStage(); } })
      .to(stage, { lift: 1, duration: 0.32, ease: 'power2.in' })
      .call(function () { loadGame(); dropTitle(); })
      .to(stage, { lift: 0, duration: 0.34, ease: 'power2.out' })
      .to(stage, { forced: 1, duration: 0.2, ease: 'power2.in' }, '-=0.06')
      .call(function () { flood.style.background = p.color; paintColor(); })
      .to(circle, { r: 125, duration: 0.55, ease: 'power2.inOut', onUpdate: function () { flood.style.clipPath = 'circle(' + circle.r + '% at 50% 62%)'; } })
      .to(stage, { forced: 0, duration: 0.45, ease: 'power2.inOut' }, '-=0.2');
  }

  function step(n) {
    if (games.length) setGame(games[(games.indexOf(game) + n + games.length) % games.length]);
  }
  $('next').addEventListener('click', function () { step(1); });
  $('prev').addEventListener('click', function () { step(-1); });
  $('stage').addEventListener('keydown', function (e) {
    if (e.key !== 'ArrowLeft' && e.key !== 'ArrowRight' || e.target.closest('input, select, textarea')) return;
    e.preventDefault();
    step(e.key === 'ArrowRight' ? 1 : -1);
  });

  /* Soplar: mantener pulsado (ratón, dedo o teclado) */
  var blowBtn = $('blow');
  var blowStart = 0;
  function blow(on) {
    if (stage.blow === on) return;
    stage.blow = on;
    if (on) { blowStart = Date.now(); stage.forced = 0; paintStage(); }
    else if (Date.now() - blowStart > 600) RP.toast('Contactos limpios. Ya puedes insertarlo.', 'ok');
  }
  blowBtn.addEventListener('pointerdown', function (e) { blowBtn.setPointerCapture(e.pointerId); blow(true); });
  ['pointerup', 'pointercancel', 'blur'].forEach(function (ev) { blowBtn.addEventListener(ev, function () { blow(false); }); });
  blowBtn.addEventListener('keydown', function (e) { if (e.key === ' ' || e.key === 'Enter') { e.preventDefault(); blow(true); } });
  blowBtn.addEventListener('keyup', function (e) { if (e.key === ' ' || e.key === 'Enter') blow(false); });
  blowBtn.addEventListener('contextmenu', function (e) { e.preventDefault(); });

  /* ---------- Añadir al carrito ---------- */
  function addToCart(p, fromEl, weeks) {
    if (!RP.cart.add({ id: p.id, title: p.title, price: p.price, img: p.img, cat: p.cat, weeks: weeks })) return false;
    if (weeks) RP.cart.update(p.id, { weeks: weeks });
    RP.fly(fromEl, IMG + p.img);
    RP.toast(p.title + ' añadido al carrito', 'ok');
    return true;
  }
  $('rent').addEventListener('click', function () { if (game) addToCart(game, set); });

  /* ---------- La frase que calcula ---------- */
  var calcId = $('calc-id'), calcWeeks = $('calc-weeks');
  function paintCalc() {
    var p = byId(calcId.value);
    if (!p) return;
    var weeks = parseInt(calcWeeks.value, 10);
    $('calc-total').textContent = euros(p.price * weeks);
    $('calc-until').textContent = RP.until(weeks);
  }
  calcWeeks.addEventListener('change', paintCalc);
  calcId.addEventListener('change', function () {
    var p = byId(calcId.value);
    paintCalc();
    if (p.cat === 'videojuego') setGame(p, set.getBoundingClientRect().bottom < window.innerHeight * 0.3);
  });
  $('calc-add').addEventListener('click', function () {
    var p = byId(calcId.value);
    if (p) addToCart(p, calcId, parseInt(calcWeeks.value, 10));
  });

  /* ==========================================================
     Catálogo
     ========================================================== */
  var search = $('q'), sortSel = $('sort'), platSel = $('platform'), dialog = $('product-dialog'), weeksSel = $('pd-weeks');
  var filters = document.querySelectorAll('.filter');
  var state = { q: '', filter: 'todo', sort: 'default', plat: '' };
  var favs = [];
  try { favs = JSON.parse(localStorage.getItem(FAV_KEY) || '[]'); } catch (e) { favs = []; }
  function isFav(id) { return favs.indexOf(id) !== -1; }

  function apply() {
    var q = state.q.trim().toLowerCase();
    var shown = { videojuego: 0, consola: 0 };

    products.forEach(function (p) {
      var visible = (!q || (p.title + ' ' + p.desc + ' ' + p.plat).toLowerCase().indexOf(q) !== -1) &&
        (!state.plat || p.plat === state.plat) &&
        (state.filter === 'todo' || (state.filter === 'fav' ? isFav(p.id) : p.cat === state.filter));
      p.card.hidden = !visible;
      if (visible) shown[p.cat]++;
    });

    // cada producto se recoloca dentro de su propia lista
    products.slice().sort(function (a, b) {
      var order = a.card.dataset.order - b.card.dataset.order;
      if (state.sort === 'price-asc') return a.price - b.price || order;
      if (state.sort === 'price-desc') return b.price - a.price || order;
      if (state.sort === 'name') return a.title.localeCompare(b.title, 'es');
      return order;
    }).forEach(function (p) { p.card.parentNode.appendChild(p.card); });

    var total = shown.videojuego + shown.consola;
    $('juegos').hidden = !shown.videojuego;
    $('consolas').hidden = !shown.consola;
    $('empty').hidden = total !== 0;
    $('result-count').textContent = total + (total === 1 ? ' producto' : ' productos');
    var first = document.querySelector('.maquina:not([hidden])');
    if (first) showConsole(first);
    if (motion && ScrollTrigger) ScrollTrigger.refresh();
  }

  function setFilter(name) {
    state.filter = name;
    filters.forEach(function (b) {
      b.classList.toggle('active', b.dataset.filter === name);
      b.setAttribute('aria-pressed', b.dataset.filter === name);
    });
  }

  search.addEventListener('input', function () { state.q = search.value; apply(); });
  sortSel.addEventListener('change', function () { state.sort = sortSel.value; apply(); });
  platSel.addEventListener('change', function () { state.plat = platSel.value; apply(); });
  filters.forEach(function (btn) {
    btn.addEventListener('click', function () { setFilter(btn.dataset.filter); apply(); });
  });
  $('reset-filters').addEventListener('click', function () {
    state.q = search.value = '';
    state.sort = sortSel.value = 'default';
    state.plat = platSel.value = '';
    setFilter('todo');
    apply();
    search.focus();   // este botón acaba de ocultarse
  });

  /* ---------- Vitrina: la foto de la consola señalada ---------- */
  var vitrina = $('vitrina');
  function showConsole(card) {
    var src = IMG + card.dataset.img;
    if (!vitrina || vitrina.dataset.src === src) return;
    vitrina.dataset.src = src;
    var img = new Image();
    img.onload = function () {
      if (vitrina.dataset.src !== src) return;   // ya se ha señalado otra
      vitrina.src = src;
      if (!RP.reducedMotion && vitrina.animate) vitrina.animate([{ translate: '0 -48px' }, { translate: '0 0' }], { duration: 320, easing: 'cubic-bezier(.3,1.5,.5,1)' });
    };
    img.src = src;
  }
  ['pointerover', 'focusin'].forEach(function (ev) {
    $('indice').addEventListener(ev, function (e) {
      var card = e.target.closest('.maquina');
      if (card) showConsole(card);
    });
  });
  if (vitrina) vitrina.dataset.src = vitrina.getAttribute('src');

  /* ---------- Favoritos ---------- */
  function paintFav(card) {
    var on = isFav(card.dataset.id);
    var btn = card.querySelector('.fav');
    btn.classList.toggle('on', on);
    btn.setAttribute('aria-pressed', on);
  }
  cards.forEach(paintFav);

  /* ---------- Ficha (modal), con enlace directo ?juego=ID ---------- */
  var current = null;

  function paintTotal() {
    var weeks = parseInt(weeksSel.value, 10);
    $('pd-total').textContent = euros(current.price * weeks);
    $('pd-until').textContent = 'Lo devuelves antes del ' + RP.until(weeks) + '.';
  }

  function openDetails(p) {
    current = p;
    var img = $('pd-img');
    img.src = IMG + p.img;
    img.alt = p.title;
    $('pd-title').textContent = p.title;
    $('pd-desc').textContent = p.desc;
    $('pd-plat').textContent = 'Para ' + p.plat;
    $('pd-plat').hidden = !p.plat;
    $('pd-datos').hidden = !p.anio;
    $('pd-anio').textContent = p.anio;
    $('pd-jugadores').textContent = p.jugadores;
    $('pd-fianza').hidden = p.cat !== 'consola';
    $('pd-price').textContent = euros(p.price) + ' / semana';
    $('pd-try').hidden = p.cat !== 'videojuego';
    weeksSel.value = '1';
    paintTotal();
    history.replaceState(null, '', '?juego=' + encodeURIComponent(p.id) + location.hash);
    dialog.showModal();
  }

  weeksSel.addEventListener('change', paintTotal);
  dialog.addEventListener('close', function () { history.replaceState(null, '', location.pathname + location.hash); });
  dialog.addEventListener('click', function (e) {
    // clic en el fondo o en un botón de cerrar
    if (e.target === dialog || e.target.closest('[data-close]')) dialog.close();
  });
  $('pd-add').addEventListener('click', function () {
    dialog.close();
    addToCart(current, current.card.querySelector('.plate'), parseInt(weeksSel.value, 10));
  });
  $('pd-try').addEventListener('click', function () {
    dialog.close();
    RP.scrollTo($('stage'));
    setGame(current);
  });

  /* ---------- Eventos de los productos ---------- */
  $('catalogo').addEventListener('click', function (e) {
    var card = e.target.closest('.item');
    if (!card) return;
    var p = byId(card.dataset.id);

    var fav = e.target.closest('.fav');
    if (fav) {
      var i = favs.indexOf(p.id);
      if (i === -1) { favs.push(p.id); RP.toast('Añadido a favoritos'); } else { favs.splice(i, 1); }
      try { localStorage.setItem(FAV_KEY, JSON.stringify(favs)); } catch (err) { /* sin almacenamiento */ }
      paintFav(card);
      if (state.filter === 'fav') apply();
      return;
    }

    var add = e.target.closest('[data-action="add"]');
    if (add) {
      if (!add.classList.contains('ok') && addToCart(p, card.querySelector('.kart') || add)) {
        var label = add.getAttribute('aria-label');
        add.classList.add('ok');
        add.setAttribute('aria-label', p.title + ' añadido');
        setTimeout(function () { add.classList.remove('ok'); add.setAttribute('aria-label', label); }, 1100);
      }
      return;
    }

    if (e.target.closest('[data-action="details"]')) openDetails(p);
  });

  /* ---------- Arranque ---------- */
  apply();
  if (game) { calcId.value = game.id; saveGame(); }
  paintCalc();
  document.querySelectorAll('.juego .kart').forEach(function (k) { k.setAttribute('data-reveal', ''); });
  RP.reveal(document);

  if (motion) {
    stage.lift = 1;
    gsap.to(stage, { lift: 0, duration: 0.75, ease: 'bounce.out', onUpdate: paintStage });
    dropTitle();
  }

  var wanted = byId(new URLSearchParams(location.search).get('juego'));
  if (wanted) openDetails(wanted);
})();
