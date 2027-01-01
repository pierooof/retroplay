/* Escena 3D de la portada: un cartucho y una consola propios (no copian ninguna marca),
   dibujados con código. Lee el estado de RP.stage (lo escribe inicio.js). */
import * as THREE from '../vendor/three.module.min.js';

const RP = window.RP;
const set = document.getElementById('set');
const canvas = document.getElementById('scene');

// Sin WebGL o con movimiento reducido se queda la versión en CSS.
if (RP && RP.stage && window.gsap && !RP.reducedMotion) start();

function start() {
  let renderer;
  try {
    renderer = new THREE.WebGLRenderer({ canvas, antialias: true, alpha: true });
  } catch (e) {
    return;
  }
  const small = window.matchMedia('(max-width: 700px), (pointer: coarse)').matches;
  renderer.setPixelRatio(Math.min(window.devicePixelRatio, small ? 1.5 : 2));

  const stage = RP.stage;
  const scene = new THREE.Scene();
  const camera = new THREE.PerspectiveCamera(30, 1, 0.1, 100);
  scene.add(new THREE.HemisphereLight(0xffffff, 0x77747d, 2.3));
  const sun = new THREE.DirectionalLight(0xffffff, 1.4);
  sun.position.set(3, 6, 5);
  scene.add(sun);

  const mat = (color, extra) => new THREE.MeshStandardMaterial({ color, roughness: 0.65, ...extra });
  const box = (w, h, d, material, x = 0, y = 0, z = 0, parent) => {
    const mesh = new THREE.Mesh(new THREE.BoxGeometry(w, h, d), material);
    mesh.position.set(x, y, z);
    parent.add(mesh);
    return mesh;
  };
  const extrude = (shape, depth) => new THREE.ExtrudeGeometry(shape, {
    depth, bevelEnabled: true, bevelThickness: 0.035, bevelSize: 0.035, bevelSegments: 2, curveSegments: 8
  });
  const canvasTexture = (w, h) => {
    const c = document.createElement('canvas');
    c.width = w; c.height = h;
    const texture = new THREE.CanvasTexture(c);
    texture.colorSpace = THREE.SRGBColorSpace;
    texture.anisotropy = 4;
    return { ctx: c.getContext('2d'), texture };
  };

  const root = new THREE.Group();
  scene.add(root);

  /* ---------- Consola ---------- */
  const consola = new THREE.Group();
  consola.position.y = -1.15;
  root.add(consola);

  const W = 4.5, D = 2.7, R = 0.22;
  const body = new THREE.Shape();
  body.moveTo(-W / 2 + R, -D / 2);
  body.lineTo(W / 2 - R, -D / 2); body.quadraticCurveTo(W / 2, -D / 2, W / 2, -D / 2 + R);
  body.lineTo(W / 2, D / 2 - R); body.quadraticCurveTo(W / 2, D / 2, W / 2 - R, D / 2);
  body.lineTo(-W / 2 + R, D / 2); body.quadraticCurveTo(-W / 2, D / 2, -W / 2, D / 2 - R);
  body.lineTo(-W / 2, -D / 2 + R); body.quadraticCurveTo(-W / 2, -D / 2, -W / 2 + R, -D / 2);
  const shell = new THREE.Mesh(extrude(body, 0.72), mat(0x2b2930));
  shell.rotation.x = -Math.PI / 2;
  consola.add(shell);

  box(2.6, 0.18, 0.95, mat(0x3c3944), 0, 0.84, -0.25, consola);   // boca de la ranura
  box(2.2, 0.02, 0.52, mat(0x08070a), 0, 0.94, -0.25, consola);   // ranura
  for (let i = 0; i < 6; i++) box(0.05, 0.02, 0.9, mat(0x141316), -1.95 + i * 0.1, 0.765, -0.3, consola);
  const magenta = mat(0xb01f62, { roughness: 0.4 });
  for (const x of [1.25, 1.75]) {
    const button = new THREE.Mesh(new THREE.CylinderGeometry(0.19, 0.19, 0.14, 32), magenta);
    button.position.set(x, 0.82, 0.75);
    consola.add(button);
  }
  const ledMat = mat(0x55515c, { emissive: 0x000000 });
  box(0.22, 0.06, 0.12, ledMat, -1.8, 0.78, 0.85, consola);

  const plate = canvasTexture(512, 96);
  const paintPlate = () => {
    plate.ctx.clearRect(0, 0, 512, 96);
    plate.ctx.fillStyle = '#c7c4bc';
    plate.ctx.font = '54px pixel, monospace';
    plate.ctx.textAlign = 'center';
    plate.ctx.textBaseline = 'middle';
    plate.ctx.fillText('RetroPlay', 256, 52);
    plate.texture.needsUpdate = true;
  };
  paintPlate();
  document.fonts.load('54px pixel').then(paintPlate);
  const name = new THREE.Mesh(new THREE.PlaneGeometry(1.9, 0.356), new THREE.MeshBasicMaterial({ map: plate.texture, transparent: true }));
  name.position.set(0, 0.36, D / 2 + 0.045);
  consola.add(name);

  /* ---------- Cartucho ---------- */
  const cart = new THREE.Group();
  root.add(cart);

  const outline = new THREE.Shape();
  outline.moveTo(-1, -1.15);
  outline.lineTo(1, -1.15); outline.lineTo(1, 0.95); outline.lineTo(0.76, 0.95);
  outline.lineTo(0.76, 1.15); outline.lineTo(-1, 1.15); outline.closePath();
  const plastic = mat(0xc7c4bc);
  const shellCart = new THREE.Mesh(extrude(outline, 0.34), plastic);
  shellCart.position.z = -0.17;
  cart.add(shellCart);

  const ridge = mat(0x97938a);
  for (const y of [0.96, 0.82, 0.68]) box(1.4, 0.06, 0.04, ridge, -0.12, y, 0.215, cart);
  for (const x of [-0.7, 0.7]) box(0.14, 0.14, 0.04, ridge, x, 0.6, -0.215, cart);
  // placa con contactos, asoma por debajo
  box(1.5, 0.3, 0.1, mat(0x1f4a2c), 0, -1.3, 0, cart);
  const gold = mat(0xd8ab3c, { metalness: 0.5, roughness: 0.35 });
  for (let i = 0; i < 12; i++) box(0.07, 0.18, 0.13, gold, -0.66 + i * 0.12, -1.34, 0, cart);

  const label = canvasTexture(640, 600);
  const sticker = new THREE.Mesh(new THREE.PlaneGeometry(1.62, 1.52), new THREE.MeshBasicMaterial({ map: label.texture, toneMapped: false }));
  sticker.position.set(0, -0.185, 0.212);
  cart.add(sticker);

  // carcasa y encuadre salen del cartucho plano, que ya los trae de layout.php
  const flatKart = set.querySelector('.flat .kart');
  const flatLabel = flatKart.querySelector('.kart-label');

  let loaded = '';
  const loadLabel = (src) => {
    loaded = src;
    plastic.color.set(flatKart.style.getPropertyValue('--carcasa') || '#c7c4bc');
    ridge.color.set(flatKart.style.getPropertyValue('--muesca') || '#97938a');
    const contain = flatLabel.style.objectFit === 'contain';
    const [px, py = 0.5] = (flatLabel.style.objectPosition || '50% 50%').split(' ').map((v) => parseFloat(v) / 100);
    const img = new Image();
    img.onload = () => {
      if (src !== loaded) return;
      const { ctx, texture } = label;
      const scale = (contain ? Math.min : Math.max)(640 / img.width, 600 / img.height);
      ctx.fillStyle = '#eae8e2';
      ctx.fillRect(0, 0, 640, 600);
      ctx.drawImage(img, (640 - img.width * scale) * px, (600 - img.height * scale) * py, img.width * scale, img.height * scale);
      texture.needsUpdate = true;
    };
    img.src = src;
  };

  /* ---------- Polvo (al soplar) ---------- */
  const COUNT = 260;
  const pos = new Float32Array(COUNT * 3).fill(99);
  const vel = new Float32Array(COUNT * 3);
  const life = new Float32Array(COUNT);
  const dustGeo = new THREE.BufferGeometry();
  dustGeo.setAttribute('position', new THREE.BufferAttribute(pos, 3));
  // motas oscuras y claras: alguna se lee sobre cualquier color de fondo
  const tint = new Float32Array(COUNT * 3);
  for (let i = 0; i < COUNT; i++) tint.fill(i % 3 ? 0.03 : 0.9, i * 3, i * 3 + 3);
  dustGeo.setAttribute('color', new THREE.BufferAttribute(tint, 3));
  const dust = new THREE.Points(dustGeo, new THREE.PointsMaterial({ color: 0xf6f5f1, size: 0.085, vertexColors: true }));
  dust.frustumCulled = false;
  root.add(dust);
  const mouth = new THREE.Vector3();
  let next = 0;

  function puff(dt, blowing) {
    if (blowing) {
      root.updateMatrixWorld(true);
      cart.localToWorld(mouth.set(0, -1.4, 0));
      root.worldToLocal(mouth);
      for (let n = 0; n < 5; n++) {
        const i = next = (next + 1) % COUNT;
        pos[i * 3] = mouth.x + (Math.random() - 0.5) * 1.5;
        pos[i * 3 + 1] = mouth.y;
        pos[i * 3 + 2] = mouth.z;
        vel[i * 3] = (Math.random() - 0.5) * 3;
        vel[i * 3 + 1] = (Math.random() - 0.3) * 2;
        vel[i * 3 + 2] = Math.random() * 2.5;
        life[i] = 0.5 + Math.random() * 0.6;
      }
    }
    for (let i = 0; i < COUNT; i++) {
      if (life[i] <= 0) continue;
      life[i] -= dt;
      if (life[i] <= 0) { pos[i * 3 + 1] = 99; continue; }
      vel[i * 3 + 1] -= 2.4 * dt;
      for (let k = 0; k < 3; k++) pos[i * 3 + k] += vel[i * 3 + k] * dt;
    }
    dustGeo.attributes.position.needsUpdate = true;
  }

  /* ---------- Entrada del usuario ---------- */
  let spin = 0, drag = null, pointer = 0;
  canvas.addEventListener('pointerdown', (e) => { drag = e.clientX; canvas.setPointerCapture(e.pointerId); });
  canvas.addEventListener('pointermove', (e) => {
    if (drag === null) return;
    spin += (e.clientX - drag) * 0.012;
    drag = e.clientX;
  });
  for (const ev of ['pointerup', 'pointercancel']) canvas.addEventListener(ev, () => { drag = null; });
  window.addEventListener('pointermove', (e) => { pointer = e.clientX / window.innerWidth - 0.5; }, { passive: true });

  /* ---------- Tamaño y bucle ---------- */
  // La cámara no se mueve: se encaja la caja proyectada entre el título y los mandos.
  const YAW = -0.28;
  camera.position.set(0, 4.3, 11.2);
  camera.lookAt(0, 0.2, 0);
  camera.updateProjectionMatrix();
  camera.updateMatrixWorld();
  const frame = new THREE.Box2();
  for (const [x, y, z] of [
    [-2.3, -1.15, 1.4], [2.3, -1.15, 1.4], [-2.3, -1.15, -1.4], [2.3, -1.15, -1.4], [2.3, -0.35, 1.4], [-2.3, -0.35, 1.4],
    [-1, 3.02, 0.35], [1, 3.02, 0.35]
  ]) {
    const v = new THREE.Vector3(x, y, z).applyAxisAngle(new THREE.Vector3(0, 1, 0), YAW).project(camera);
    frame.expandByPoint(new THREE.Vector2(v.x, v.y));
  }
  const size = frame.getSize(new THREE.Vector2());
  const title = document.getElementById('titulo');
  const keys = set.querySelector('.hero-mandos');

  function resize() {
    const box = canvas.getBoundingClientRect();
    const w = canvas.clientWidth, h = canvas.clientHeight;
    if (!w || !h) return;
    const t = title.getBoundingClientRect();
    // asoma sobre el pie de las letras; fijo, para que la consola no cambie de tamaño con cada título
    const top = Math.max(10, t.top + t.height * (title.clientWidth > 900 ? 0.4 : 0.84) - box.top);
    const floor = Math.min(h, keys.getBoundingClientRect().top - box.top) - 16;
    const k = Math.min((floor - top) / size.y, w * 0.92 / size.x);   // px por unidad proyectada
    const middle = floor - size.y * k / 2;
    renderer.setSize(w, h, false);
    camera.aspect = w / h;
    camera.zoom = 2 * k / h;
    camera.setViewOffset(w, h, (frame.min.x + frame.max.x) / 2 * k, h / 2 - middle - (frame.min.y + frame.max.y) / 2 * k, w, h);
  }
  const ro = new ResizeObserver(resize);
  for (const el of [set, canvas]) ro.observe(el);
  resize();

  let visible = true;
  new IntersectionObserver((es) => { visible = es[0].isIntersecting; }).observe(canvas);

  let t = 0, p = stage.p, blow = 0, inserted = false, bounce = 0;
  function tick(time, deltaMs) {
    if (!visible || document.hidden) return;
    const dt = Math.min(deltaMs / 1000, 0.05);
    t += dt;
    if (stage.src !== loaded) loadLabel(stage.src);
    const lift = stage.lift || 0;                    // expulsado hacia arriba al cambiar de juego

    p += (stage.p - p) * Math.min(1, dt * 12);
    blow += ((stage.blow ? 1 : 0) - blow) * Math.min(1, dt * 9);
    if (drag === null) spin *= Math.pow(0.04, dt);   // vuelve de frente

    const free = 1 - Math.min(1, p * 2);             // cuánto puede moverse fuera de la ranura
    const drop = p * p * (3 - 2 * p);
    cart.position.set(0, 1.75 - 1.33 * drop + Math.sin(t * 1.6) * 0.09 * free + lift * 9, -0.25 * Math.min(1, p * 2) + 0.35 * free);
    cart.rotation.set(
      -1.05 * blow - lift * 0.35,
      (spin + Math.sin(t * 0.7) * 0.35) * free + lift * 1.2,
      Math.sin(t * 45) * 0.045 * blow + lift * 0.3
    );
    root.rotation.y = YAW + pointer * 0.22;

    const isIn = p > 0.96;
    if (isIn && !inserted) bounce = 1;
    inserted = isIn;
    bounce = Math.max(0, bounce - dt * 3);
    root.position.y = -Math.sin(bounce * Math.PI) * 0.12;
    ledMat.color.set(isIn ? 0xff3d8f : 0x55515c);
    ledMat.emissive.set(isIn ? 0xd01c6c : 0x000000);

    puff(dt, stage.blow);
    renderer.render(scene, camera);
  }
  window.gsap.ticker.add(tick);

  canvas.addEventListener('webglcontextlost', () => {
    window.gsap.ticker.remove(tick);
    set.classList.remove('has-gl');
    canvas.hidden = true;
  });

  set.classList.add('has-gl');
  document.getElementById('blow').hidden = false;
}
