/* ==========================================================
   SALEXO — Three.js scenes (classic script; Three.js is loaded
   by a small inline module at the bottom of each page)
   - Hero / auth: glossy tooth with a live "dental scan" that
     reveals an X-ray view (fresnel shell, wireframe, pulp)
   - Services: scroll-driven 3D dental arch
   - Inner pages: flowing particle wave with floating teeth
   ========================================================== */
(function () {
"use strict";
function salexoScenes(THREE, RoomEnvironment) {

const BRAND = { navy: 0x0a2557, blue: 0x2c6ca3, sky: 0x6aa9d2, slate: 0x2a4170, glow: 0x8fd3ff };
const reduceMotion = matchMedia("(prefers-reduced-motion: reduce)").matches;

/* ---------- helpers ---------- */
function makeRenderer(canvas) {
  const r = new THREE.WebGLRenderer({ canvas, antialias: true, alpha: true, powerPreference: "high-performance" });
  r.setPixelRatio(Math.min(devicePixelRatio, 2));
  r.outputColorSpace = THREE.SRGBColorSpace;
  r.toneMapping = THREE.ACESFilmicToneMapping;
  r.toneMappingExposure = 1.05;
  return r;
}
function addEnvironment(renderer, scene) {
  const pmrem = new THREE.PMREMGenerator(renderer);
  scene.environment = pmrem.fromScene(new RoomEnvironment(), 0.04).texture;
  pmrem.dispose();
}
function fit(renderer, camera, canvas) {
  const w = canvas.clientWidth, h = canvas.clientHeight;
  if (!w || !h) return false;
  const pr = renderer.getPixelRatio();
  if (canvas.width !== Math.floor(w * pr) || canvas.height !== Math.floor(h * pr)) {
    renderer.setSize(w, h, false); camera.aspect = w / h; camera.updateProjectionMatrix(); return true;
  }
  return false;
}
function visibility(el) {
  let v = true;
  if ("IntersectionObserver" in window) new IntersectionObserver(([e]) => { v = e.isIntersecting; }).observe(el);
  return () => v && !document.hidden;
}
let _dot;
function dotTexture() {
  if (_dot) return _dot;
  const c = document.createElement("canvas"); c.width = c.height = 64;
  const x = c.getContext("2d"), g = x.createRadialGradient(32, 32, 0, 32, 32, 32);
  g.addColorStop(0, "rgba(255,255,255,1)"); g.addColorStop(.35, "rgba(255,255,255,.6)"); g.addColorStop(1, "rgba(255,255,255,0)");
  x.fillStyle = g; x.fillRect(0, 0, 64, 64);
  return (_dot = new THREE.CanvasTexture(c));
}

/** Molar silhouette — the same tooth as the Salexo logo. */
function toothShape() {
  const s = new THREE.Shape();
  s.moveTo(-0.55, -1.2);
  s.bezierCurveTo(-0.72, -0.6, -0.98, -0.1, -0.98, 0.45);
  s.bezierCurveTo(-0.98, 1.08, -0.56, 1.2, -0.3, 1.06);
  s.bezierCurveTo(-0.12, 0.96, 0.12, 0.96, 0.3, 1.06);
  s.bezierCurveTo(0.56, 1.2, 0.98, 1.08, 0.98, 0.45);
  s.bezierCurveTo(0.98, -0.1, 0.72, -0.6, 0.55, -1.2);
  s.bezierCurveTo(0.5, -1.38, 0.28, -1.36, 0.24, -1.14);
  s.bezierCurveTo(0.18, -0.76, 0.12, -0.46, 0, -0.46);
  s.bezierCurveTo(-0.12, -0.46, -0.18, -0.76, -0.24, -1.14);
  s.bezierCurveTo(-0.28, -1.36, -0.5, -1.38, -0.55, -1.2);
  return s;
}
function toothGeometry(detail = 1) {
  const g = new THREE.ExtrudeGeometry(toothShape(), {
    depth: 0.7, bevelEnabled: true, bevelThickness: 0.42, bevelSize: 0.2,
    bevelSegments: Math.max(3, Math.round(14 * detail)), curveSegments: Math.max(10, Math.round(56 * detail)),
  });
  g.center(); g.computeVertexNormals();
  return g;
}
const pearl = (o = {}) => new THREE.MeshPhysicalMaterial({ color: 0xffffff, roughness: 0.16, metalness: 0, clearcoat: 1, clearcoatRoughness: 0.06, sheen: 0.6, sheenColor: new THREE.Color(BRAND.glow), ...o });

function segmentedRing(radius, tube) {
  const group = new THREE.Group(), gap = 0.12;
  [{ from: 0, len: 3.6, color: BRAND.sky }, { from: 3.6, len: 1.25, color: BRAND.blue }, { from: 4.85, len: 1.43, color: BRAND.slate }].forEach(p => {
    const m = new THREE.Mesh(new THREE.TorusGeometry(radius, tube, 24, 160, p.len - gap), new THREE.MeshPhysicalMaterial({ color: p.color, roughness: .25, metalness: .15, clearcoat: 1, clearcoatRoughness: .1 }));
    m.rotation.z = p.from + gap / 2; group.add(m);
  });
  return group;
}
function particleShell(count, rMin, rMax, size, color) {
  const pos = new Float32Array(count * 3);
  for (let i = 0; i < count; i++) {
    const r = rMin + Math.random() * (rMax - rMin), t = Math.random() * Math.PI * 2, p = Math.acos(2 * Math.random() - 1);
    pos.set([r * Math.sin(p) * Math.cos(t), r * Math.sin(p) * Math.sin(t), r * Math.cos(p)], i * 3);
  }
  const g = new THREE.BufferGeometry(); g.setAttribute("position", new THREE.BufferAttribute(pos, 3));
  return new THREE.Points(g, new THREE.PointsMaterial({ color, size, transparent: true, opacity: .85, depthWrite: false, blending: THREE.AdditiveBlending, map: dotTexture() }));
}
/** Fresnel "x-ray" shader that respects clipping planes. */
function xrayMaterial(colorA, colorB, power = 2.2, base = 0.08) {
  return new THREE.ShaderMaterial({
    uniforms: { cA: { value: new THREE.Color(colorA) }, cB: { value: new THREE.Color(colorB) }, pw: { value: power }, base: { value: base } },
    vertexShader: `
      #include <clipping_planes_pars_vertex>
      varying vec3 vN; varying vec3 vV;
      void main(){
        vec4 mvPosition = modelViewMatrix * vec4(position,1.0);
        vN = normalize(normalMatrix * normal); vV = -mvPosition.xyz;
        gl_Position = projectionMatrix * mvPosition;
        #include <clipping_planes_vertex>
      }`,
    fragmentShader: `
      #include <clipping_planes_pars_fragment>
      uniform vec3 cA; uniform vec3 cB; uniform float pw; uniform float base;
      varying vec3 vN; varying vec3 vV;
      void main(){
        #include <clipping_planes_fragment>
        float f = pow(1.0 - abs(dot(normalize(vN), normalize(vV))), pw);
        gl_FragColor = vec4(mix(cA, cB, f), base + f);
      }`,
    transparent: true, depthWrite: false, blending: THREE.AdditiveBlending, side: THREE.DoubleSide, clipping: true,
  });
}
function radialTexture(inner, outer) {
  const c = document.createElement("canvas"); c.width = c.height = 256;
  const x = c.getContext("2d"), g = x.createRadialGradient(128, 128, 0, 128, 128, 128);
  g.addColorStop(0, inner); g.addColorStop(.7, outer); g.addColorStop(1, "rgba(0,0,0,0)");
  x.fillStyle = g; x.fillRect(0, 0, 256, 256);
  return new THREE.CanvasTexture(c);
}

/* ==========================================================
   HERO / AUTH — scanning tooth
   ========================================================== */
function initHero(canvas, { compact = false } = {}) {
  const renderer = makeRenderer(canvas);
  renderer.localClippingEnabled = true;
  const scene = new THREE.Scene();
  addEnvironment(renderer, scene);
  const camera = new THREE.PerspectiveCamera(35, 1, 0.1, 100);
  camera.position.set(0, 0, 11);

  scene.add(new THREE.AmbientLight(0xffffff, .35));
  const key = new THREE.DirectionalLight(0xffffff, 2.2); key.position.set(4, 6, 6); scene.add(key);
  const rim = new THREE.PointLight(BRAND.glow, 40, 20); rim.position.set(-4, 2, -3); scene.add(rim);
  const under = new THREE.PointLight(BRAND.blue, 30, 16); under.position.set(0, -4, 3); scene.add(under);

  const rig = new THREE.Group(); scene.add(rig);
  const toothPivot = new THREE.Group(); rig.add(toothPivot);

  // clipping planes (world space) — the scan line
  const keepBelow = new THREE.Plane(new THREE.Vector3(0, -1, 0), 0);
  const keepAbove = new THREE.Plane(new THREE.Vector3(0, 1, 0), 0);

  const geo = toothGeometry();
  const S = 1.25;
  const solid = new THREE.Mesh(geo, pearl({ clippingPlanes: [keepBelow], clipShadows: true }));
  const shell = new THREE.Mesh(geo, xrayMaterial(0x0b3a7a, BRAND.glow, 2.0, .05));
  shell.material.clippingPlanes = [keepAbove];
  const wire = new THREE.Mesh(toothGeometry(.35), new THREE.MeshBasicMaterial({ color: BRAND.glow, wireframe: true, transparent: true, opacity: .18, clippingPlanes: [keepAbove], blending: THREE.AdditiveBlending, depthWrite: false }));
  const pulp = new THREE.Mesh(toothGeometry(.6), xrayMaterial(0xff6f9f, 0xffc2d6, 1.4, .25));
  pulp.material.clippingPlanes = [keepAbove];
  pulp.scale.set(.42, .72, .32); pulp.position.y = -.05;
  [solid, shell, wire].forEach(m => m.scale.setScalar(S));
  pulp.scale.multiplyScalar(S);
  toothPivot.add(solid, shell, wire, pulp);

  // scan disc + ring that ride the scan line
  const scanGroup = new THREE.Group(); rig.add(scanGroup);
  const disc = new THREE.Mesh(new THREE.CircleGeometry(2.1, 64), new THREE.MeshBasicMaterial({ map: radialTexture("rgba(143,211,255,.55)", "rgba(44,108,163,.12)"), transparent: true, depthWrite: false, blending: THREE.AdditiveBlending, side: THREE.DoubleSide }));
  disc.rotation.x = -Math.PI / 2;
  const scanRing = new THREE.Mesh(new THREE.TorusGeometry(2.1, .025, 12, 120), new THREE.MeshBasicMaterial({ color: BRAND.glow, transparent: true, opacity: .9 }));
  scanRing.rotation.x = -Math.PI / 2;
  const ticks = new THREE.Group();
  for (let i = 0; i < 48; i++) {
    const t = new THREE.Mesh(new THREE.BoxGeometry(.02, .01, i % 4 ? .1 : .22), scanRing.material);
    const a = i / 48 * Math.PI * 2; t.position.set(Math.cos(a) * 2.32, 0, Math.sin(a) * 2.32); t.rotation.y = -a; ticks.add(t);
  }
  scanGroup.add(disc, scanRing, ticks);

  // logo rings & growth arrow
  const ringA = segmentedRing(3.0, .17); rig.add(ringA);
  const ringB = segmentedRing(3.6, .045); ringB.rotation.x = Math.PI / 2.3; rig.add(ringB);
  const arrow = new THREE.Group();
  const am = new THREE.MeshStandardMaterial({ color: 0xffffff, emissive: BRAND.glow, emissiveIntensity: .6 });
  const shaft = new THREE.Mesh(new THREE.CylinderGeometry(.05, .05, .8, 12), am), head = new THREE.Mesh(new THREE.ConeGeometry(.16, .32, 20), am);
  head.position.y = .55; arrow.add(shaft, head); arrow.rotation.z = -.7; arrow.position.set(3.6, 0, 0);
  const arrowOrbit = new THREE.Group(); arrowOrbit.add(arrow); arrowOrbit.rotation.x = Math.PI / 2.3; rig.add(arrowOrbit);

  const bubbles = new THREE.Group();
  const bm = new THREE.MeshPhysicalMaterial({ color: 0xffffff, roughness: .05, transmission: .9, thickness: .4, transparent: true, opacity: .5, clearcoat: 1 });
  for (let i = 0; i < (compact ? 5 : 8); i++) {
    const b = new THREE.Mesh(new THREE.SphereGeometry(.08 + Math.random() * .2, 20, 20), bm);
    b.position.set((Math.random() - .5) * 9, (Math.random() - .5) * 7, (Math.random() - .5) * 4);
    b.userData = { sp: .2 + Math.random() * .5, ph: Math.random() * 6 }; bubbles.add(b);
  }
  rig.add(bubbles);
  const dust = particleShell(compact ? 300 : 650, 3.5, 9, .07, BRAND.glow); scene.add(dust);

  // state
  const mouse = { x: 0, y: 0, tx: 0, ty: 0, last: -10, cy: .5 };
  let spin = 0, spun = 0, scrollP = 0, intro = 0, scanP = 0, lastEmit = 0;
  addEventListener("pointermove", e => {
    mouse.tx = e.clientX / innerWidth - .5; mouse.ty = e.clientY / innerHeight - .5;
    const r = canvas.getBoundingClientRect();
    if (e.clientX > r.left + r.width * .5 && e.clientY > r.top && e.clientY < r.bottom) { mouse.last = performance.now() / 1000; mouse.cy = (e.clientY - r.top) / r.height; }
  }, { passive: true });
  canvas.addEventListener("click", () => { spin += Math.PI * 2; });
  if (!compact) addEventListener("scroll", () => { scrollP = Math.min(1, scrollY / innerHeight); }, { passive: true });

  const hud = compact ? null : document.querySelector(".scan-hud");
  const vis = new THREE.Vector3();
  const layout = () => {
    const a = camera.aspect, dist = camera.position.z;
    const vh = 2 * Math.tan(THREE.MathUtils.degToRad(camera.fov / 2)) * dist, vw = vh * a;
    if (hud && hud.offsetWidth) {
      const cr = canvas.getBoundingClientRect(), hr = hud.getBoundingClientRect();
      const cx = (hr.left + hr.width / 2 - cr.left) / cr.width, cy = (hr.top + hr.height / 2 - cr.top) / cr.height;
      rig.position.set((cx - .5) * vw, -(cy - .5) * vh, 0);
      rig.scale.setScalar((hr.height / cr.height) * vh / (a < 1 ? 6.2 : 4.6));
    } else {
      const k = Math.min(.7, Math.max(.36, .62 * a)); rig.scale.setScalar(k); rig.position.set(0, a < .8 ? 1.2 : .75, 0);
    }
  };

  const isVisible = visibility(canvas);
  const clock = new THREE.Clock();
  const loop = () => {
    requestAnimationFrame(loop);
    if (!isVisible()) { clock.getDelta(); return; }
    if (fit(renderer, camera, canvas) || !loop._laid) { layout(); loop._laid = true; }
    const dt = Math.min(clock.getDelta(), .05), t = clock.elapsedTime, m = reduceMotion ? 0 : 1;

    intro = Math.min(1, intro + dt * .7);
    const e = 1 - Math.pow(1 - intro, 3), el = intro >= 1 ? 1 : 1 + Math.sin(intro * 9) * Math.pow(1 - intro, 2) * .6;
    toothPivot.scale.setScalar(e * el);

    mouse.x += (mouse.tx - mouse.x) * .05; mouse.y += (mouse.ty - mouse.y) * .05;
    spun += (spin - spun) * .06;
    toothPivot.rotation.y = (Math.sin(t * .5) * .6 + mouse.x * 1.1) * m + spun + scrollP * 2.5;
    toothPivot.rotation.x = (mouse.y * .35) * m;
    toothPivot.position.y = Math.sin(t * 1.2) * .1 * m;

    // scan progress: follows the pointer over the tooth, otherwise sweeps on its own
    const manual = performance.now() / 1000 - mouse.last < 1.6;
    const target = manual ? THREE.MathUtils.clamp((mouse.cy - .22) / .56, 0, 1) : (reduceMotion ? .45 : .5 - .5 * Math.cos(t * .55));
    scanP += (target - scanP) * (manual ? .12 : 1);
    const hLocal = 1.95 - scanP * 3.9;
    scanGroup.position.y = hLocal;
    vis.set(0, hLocal, 0); rig.localToWorld(vis);
    keepBelow.constant = vis.y; keepAbove.constant = -vis.y;
    const edge = Math.sin(Math.max(0, Math.min(1, scanP)) * Math.PI);
    scanGroup.scale.setScalar(.55 + edge * .5);
    disc.material.opacity = .35 + edge * .65;
    ticks.rotation.y = t * .6;
    if (t - lastEmit > .08) { lastEmit = t; dispatchEvent(new CustomEvent("salexo:scan", { detail: { progress: scanP } })); }

    ringA.rotation.z = t * .22 * m; ringA.rotation.x = (-.35 + mouse.y * .4) * m; ringA.rotation.y = (.25 + mouse.x * .5) * m;
    ringB.rotation.z = -t * .35 * m;
    arrowOrbit.rotation.z = t * .7 * m;
    bubbles.children.forEach(b => { b.position.y += dt * b.userData.sp * m; b.position.x += Math.sin(t + b.userData.ph) * .002 * m; if (b.position.y > 4.5) b.position.y = -4.5; });
    dust.rotation.y = t * .03 * m; dust.rotation.x = mouse.y * .2;
    rig.rotation.y = mouse.x * .12 * m;
    if (!compact) rig.position.z = -scrollP * 3;
    renderer.render(scene, camera);
  };
  addEventListener("resize", () => { loop._laid = false; });
  loop();
}

/* ==========================================================
   SERVICES — scroll-driven dental arch
   ========================================================== */
function labelSprite(text) {
  const c = document.createElement("canvas"); c.width = 192; c.height = 96;
  const x = c.getContext("2d");
  x.fillStyle = "rgba(255,255,255,.96)"; x.beginPath(); x.roundRect(6, 14, 180, 68, 34); x.fill();
  x.fillStyle = "#0a2557"; x.font = "800 44px Manrope, sans-serif"; x.textAlign = "center"; x.textBaseline = "middle"; x.fillText(text, 96, 50);
  const tex = new THREE.CanvasTexture(c); tex.colorSpace = THREE.SRGBColorSpace;
  const s = new THREE.Sprite(new THREE.SpriteMaterial({ map: tex, transparent: true, depthWrite: false }));
  s.scale.set(.8, .4, 1); return s;
}

function initArch(canvas, services) {
  const renderer = makeRenderer(canvas);
  const scene = new THREE.Scene();
  addEnvironment(renderer, scene);
  scene.fog = new THREE.Fog(0x071a3f, 8, 16);
  const camera = new THREE.PerspectiveCamera(36, 1, .1, 100);

  scene.add(new THREE.AmbientLight(0xffffff, .4));
  const key = new THREE.DirectionalLight(0xffffff, 2); key.position.set(3, 8, 6); scene.add(key);
  const spot = new THREE.PointLight(BRAND.glow, 18, 6); scene.add(spot);

  const arch = new THREE.Group(); scene.add(arch);
  const n = services.length, R = 3.1, SPAN = Math.PI * .9;
  const angleOf = i => -SPAN / 2 + (i / (n - 1)) * SPAN;
  const geo = toothGeometry(.6);
  const teeth = [], curvePts = [];
  for (let i = 0; i < n; i++) {
    const a = angleOf(i);
    const holder = new THREE.Group();
    holder.position.set(Math.sin(a) * R, 0, Math.cos(a) * R);
    holder.rotation.y = a;
    const mesh = new THREE.Mesh(geo, pearl({ emissive: new THREE.Color(BRAND.blue), emissiveIntensity: 0 }));
    const front = 1 - Math.abs(i / (n - 1) - .5) * 2;
    mesh.scale.set(.36 - front * .06, .44 + front * .05, .32);
    mesh.userData.index = i;
    const label = labelSprite(String(i + 1).padStart(2, "0")); label.material.opacity = 0;
    holder.add(mesh, label);
    holder.userData = { mesh, label, lift: 0, hover: 0 };
    arch.add(holder); teeth.push(holder);
    curvePts.push(new THREE.Vector3(Math.sin(a) * R, -.58, Math.cos(a) * R));
  }
  const gumMat = new THREE.MeshPhysicalMaterial({ color: BRAND.blue, roughness: .3, clearcoat: 1, transparent: true, opacity: .85, emissive: BRAND.navy, emissiveIntensity: .4 });
  arch.add(new THREE.Mesh(new THREE.TubeGeometry(new THREE.CatmullRomCurve3(curvePts), 140, .32, 24, false), gumMat));
  [curvePts[0], curvePts[n - 1]].forEach(p => { const c = new THREE.Mesh(new THREE.SphereGeometry(.32, 24, 24), gumMat); c.position.copy(p); arch.add(c); });

  const ringMat = new THREE.MeshBasicMaterial({ color: BRAND.sky, transparent: true, opacity: .22, side: THREE.DoubleSide });
  [R + .6, R + 1.3, R + 2.2].forEach((r, k) => { const f = new THREE.Mesh(new THREE.RingGeometry(r, r + .025, 160), ringMat.clone()); f.material.opacity = .22 - k * .06; f.rotation.x = -Math.PI / 2; f.position.y = -.95; arch.add(f); });

  const halo = new THREE.Mesh(new THREE.TorusGeometry(.6, .03, 16, 80), new THREE.MeshBasicMaterial({ color: BRAND.glow }));
  halo.rotation.x = Math.PI / 2; scene.add(halo);
  const beam = new THREE.Mesh(new THREE.CylinderGeometry(.5, .5, 2.4, 32, 1, true), new THREE.MeshBasicMaterial({ color: BRAND.glow, transparent: true, opacity: .045, side: THREE.DoubleSide, depthWrite: false, blending: THREE.AdditiveBlending }));
  scene.add(beam);
  const dust = particleShell(260, 2, 8, .05, BRAND.glow); scene.add(dust);

  let selected = 0, progress = 0, hovered = -1, drag = 0, dragV = 0, dragging = false, lastX = 0, moved = 0;
  addEventListener("salexo:service", e => { selected = e.detail.index; progress = e.detail.progress; });

  const ray = new THREE.Raycaster(), ptr = new THREE.Vector2(), meshes = teeth.map(t => t.userData.mesh);
  const pick = e => { const r = canvas.getBoundingClientRect(); ptr.set(((e.clientX - r.left) / r.width) * 2 - 1, -((e.clientY - r.top) / r.height) * 2 + 1); ray.setFromCamera(ptr, camera); const h = ray.intersectObjects(meshes, false)[0]; return h ? h.object.userData.index : -1; };
  canvas.addEventListener("pointerdown", e => { dragging = true; lastX = e.clientX; moved = 0; });
  canvas.addEventListener("pointermove", e => {
    if (dragging) { const dx = e.clientX - lastX; lastX = e.clientX; moved += Math.abs(dx); dragV = dx * .004; drag += dragV; }
    else { hovered = pick(e); canvas.style.cursor = hovered >= 0 ? "pointer" : "grab"; }
  });
  addEventListener("pointerup", e => {
    if (!dragging) return; dragging = false;
    if (moved < 6 && e.target === canvas) { const i = pick(e); if (i >= 0) dispatchEvent(new CustomEvent("salexo:arch-pick", { detail: { index: i } })); }
  });
  canvas.addEventListener("pointerleave", () => { hovered = -1; });

  const layout = () => {
    const a = camera.aspect;
    const z = a < .8 ? 15.5 : a < 1.1 ? 13.2 : 11.5;
    camera.position.set(0, 3.4, z);
    camera.lookAt(0, -.1, .6);
  };

  const isVisible = visibility(canvas);
  const clock = new THREE.Clock(), tmp = new THREE.Vector3(), haloTarget = new THREE.Vector3();
  let rotY = 0;
  const loop = () => {
    requestAnimationFrame(loop);
    if (!isVisible()) { clock.getDelta(); return; }
    if (fit(renderer, camera, canvas) || !loop._laid) { layout(); loop._laid = true; }
    const t = clock.getElapsedTime();

    // continuous rotation that follows the scroll position
    const f = THREE.MathUtils.clamp(progress * n - .5, 0, n - 1);
    const targetRot = -(-SPAN / 2 + (f / (n - 1)) * SPAN);
    if (!dragging) { dragV *= .9; drag += dragV; drag *= .94; }
    rotY += (targetRot + drag - rotY) * .08;
    arch.rotation.y = rotY;

    teeth.forEach((h, i) => {
      const d = h.userData;
      d.lift += ((i === selected ? 1 : 0) - d.lift) * .1;
      d.hover += ((i === hovered ? 1 : 0) - d.hover) * .15;
      h.position.y = d.lift * .6 + d.hover * .15 + (reduceMotion ? 0 : Math.sin(t * 2 + i) * .025);
      d.mesh.rotation.y = reduceMotion ? 0 : d.lift * Math.sin(t * 1.4) * .6;
      d.mesh.material.emissiveIntensity = d.lift * .5 + d.hover * .25;
      d.label.material.opacity = Math.max(d.lift, d.hover * .85);
      d.label.position.y = 1 + d.lift * .25;
    });
    teeth[selected].getWorldPosition(tmp);
    haloTarget.set(tmp.x, -.93, tmp.z);
    halo.position.lerp(haloTarget, .15);
    halo.scale.setScalar(1 + Math.sin(t * 4) * .08);
    beam.position.set(halo.position.x, .25, halo.position.z);
    spot.position.set(tmp.x, tmp.y + 1.5, tmp.z + .8);
    dust.rotation.y = t * .03;
    renderer.render(scene, camera);
  };
  addEventListener("resize", () => { loop._laid = false; });
  loop();
}

/* ==========================================================
   INNER PAGES — particle wave + floating teeth
   ========================================================== */
function initPageBackground(canvas) {
  const renderer = makeRenderer(canvas);
  const scene = new THREE.Scene();
  addEnvironment(renderer, scene);
  const camera = new THREE.PerspectiveCamera(50, 1, .1, 100);
  camera.position.set(0, 3.2, 9); camera.lookAt(0, 0, 0);
  const COLS = 90, ROWS = 40, SP = .32;
  const pos = new Float32Array(COLS * ROWS * 3), col = new Float32Array(COLS * ROWS * 3);
  const c1 = new THREE.Color(BRAND.sky), c2 = new THREE.Color(BRAND.glow);
  for (let i = 0; i < COLS; i++) for (let j = 0; j < ROWS; j++) {
    const k = (i * ROWS + j) * 3; pos[k] = (i - COLS / 2) * SP; pos[k + 2] = (j - ROWS / 2) * SP;
    const c = c1.clone().lerp(c2, j / ROWS); col[k] = c.r; col[k + 1] = c.g; col[k + 2] = c.b;
  }
  const g = new THREE.BufferGeometry();
  g.setAttribute("position", new THREE.BufferAttribute(pos, 3)); g.setAttribute("color", new THREE.BufferAttribute(col, 3));
  const wave = new THREE.Points(g, new THREE.PointsMaterial({ size: .07, vertexColors: true, transparent: true, opacity: .8, depthWrite: false, blending: THREE.AdditiveBlending, map: dotTexture() }));
  wave.position.y = -1.2; scene.add(wave);
  scene.add(new THREE.AmbientLight(0xffffff, .5));
  const dl = new THREE.DirectionalLight(0xffffff, 2); dl.position.set(3, 5, 5); scene.add(dl);
  const teeth = [], geo = toothGeometry(.5);
  [[5.2, 1.5, -1, .42], [7.4, .4, -3, .3], [4.4, -.7, 1.4, .2]].forEach(([x, y, z, s], i) => { const m = new THREE.Mesh(geo, pearl()); m.position.set(x, y, z); m.scale.setScalar(s); m.userData.p = i * 2; scene.add(m); teeth.push(m); });
  const mouse = { x: 0, tx: 0 };
  addEventListener("pointermove", e => { mouse.tx = e.clientX / innerWidth - .5; }, { passive: true });
  const isVisible = visibility(canvas), clock = new THREE.Clock();
  const loop = () => {
    requestAnimationFrame(loop);
    if (!isVisible()) return;
    if (fit(renderer, camera, canvas)) { const narrow = camera.aspect < 1; teeth.forEach(t => t.visible = !narrow || t.scale.x > .4); if (narrow) teeth[0].position.set(1.4, 2.6, -1); }
    const t = reduceMotion ? 0 : clock.getElapsedTime(), p = g.attributes.position.array;
    for (let i = 0; i < COLS; i++) for (let j = 0; j < ROWS; j++) { const k = (i * ROWS + j) * 3; p[k + 1] = Math.sin(i * .18 + t * .9) * .35 + Math.cos(j * .25 + t * .6) * .3; }
    g.attributes.position.needsUpdate = true;
    mouse.x += (mouse.tx - mouse.x) * .04; wave.rotation.y = mouse.x * .2;
    teeth.forEach(m => { m.rotation.y = t * .5 + m.userData.p; m.position.y += Math.sin(t + m.userData.p) * .002; });
    renderer.render(scene, camera);
  };
  loop();
}

/* ---------- boot by canvas id ---------- */
const safe = fn => { try { fn(); } catch (err) { console.warn("[Salexo 3D]", err); } };
const $ = id => document.getElementById(id);
if ($("hero-canvas")) safe(() => initHero($("hero-canvas")));
if ($("auth-canvas")) safe(() => initHero($("auth-canvas"), { compact: true }));
if ($("page-canvas")) safe(() => initPageBackground($("page-canvas")));
if ($("arch-canvas")) safe(() => initArch($("arch-canvas"), window.SALEXO_SERVICES || []));
}

if (window.THREE && window.THREE.RoomEnvironment) salexoScenes(window.THREE, window.THREE.RoomEnvironment);
else window.addEventListener("salexo:three-ready", () => salexoScenes(window.THREE, window.THREE.RoomEnvironment), { once: true });
})();
