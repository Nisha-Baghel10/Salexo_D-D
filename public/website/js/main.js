/* ==========================================================
   SALEXO — UI interactions (no build step needed)
   ========================================================== */
(function () {
  "use strict";

  // Values injected by Laravel (resources/views/website/layouts/app.blade.php)
  const APP = Object.assign({ trialDays: 14, routes: {} }, window.SALEXO || {});
  const R = Object.assign({ register: "/clinic/register", blog: "/blog" }, APP.routes);
  const $ = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => Array.from(c.querySelectorAll(s));
  const reduceMotion = matchMedia("(prefers-reduced-motion: reduce)").matches;
  const finePointer = matchMedia("(hover: hover) and (pointer: fine)").matches;
  const pad = n => String(n).padStart(2, "0");
  const esc = s => String(s).replace(/[&<>"]/g, c => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;" }[c]));

  /* ---------- Icons ---------- */
  const TOOTH = "M7 3c-2.2 0-3.5 1.8-3.5 4.4 0 3 1.2 5.4 1.8 8.8.3 1.9.9 4.8 2.2 4.8 1.4 0 1.5-2.6 2-4.6.3-1.2.7-1.7 1.5-1.7s1.2.5 1.5 1.7c.5 2 .6 4.6 2 4.6 1.3 0 1.9-2.9 2.2-4.8.6-3.4 1.8-5.8 1.8-8.8C20.5 4.8 19.2 3 17 3c-1.9 0-3 1-5 1S8.9 3 7 3z";
  const ICONS = {
    checkup: `<path d="${TOOTH}"/><path d="M9 10.5l2 2 4-4"/>`,
    whitening: `<path d="${TOOTH}"/><path d="M19.5 1v4M17.5 3h4M2.5 18v3M1 19.5h3"/>`,
    implant: `<path d="M6.5 3h11c1.4 0 2.5 1.1 2.5 2.6C20 8 17 9 12 9S4 8 4 5.6C4 4.1 5.1 3 6.5 3z"/><path d="M12 9v13M9 12.5h6M9.5 15.5h5M10 18.5h4"/>`,
    rootcanal: `<path d="${TOOTH}"/><path d="M10.2 8.5c.4 2.2.3 4.6-.4 7.2M13.8 8.5c-.4 2.2-.3 4.6.4 7.2"/>`,
    aligners: `<path d="${TOOTH}"/><path d="M2.5 10.5h19"/><rect x="6" y="9" width="3" height="3" rx=".6"/><rect x="15" y="9" width="3" height="3" rx=".6"/>`,
    veneers: `<path d="M6 3h12l4 6-10 12L2 9z"/><path d="M2 9h20M9 3l3 18 3-18"/>`,
    kids: `<path d="${TOOTH}"/><path d="M9.3 11.8c1.5 1.4 3.9 1.4 5.4 0"/><circle cx="9.5" cy="8.5" r=".6" fill="currentColor"/><circle cx="14.5" cy="8.5" r=".6" fill="currentColor"/>`,
    gum: `<path d="M7 2c-2 0-3 1.6-3 3.8 0 2.6 1 4.6 1.6 7.6"/><path d="M17 2c2 0 3 1.6 3 3.8 0 2.6-1 4.6-1.6 7.6"/><path d="M7 2c1.6 0 2.6.9 5 .9S15.4 2 17 2"/><path d="M2 15c2.5-1.6 5 1.6 10 0s7.5 1.6 10 0M2 19c2.5-1.6 5 1.6 10 0s7.5 1.6 10 0"/>`,
    crown: `<path d="M3 8l4.5 4L12 5l4.5 7L21 8l-2 11H5z"/><path d="M5 22h14"/>`,
    emergency: `<path d="${TOOTH}"/><path d="M12 7.5v6M9 10.5h6"/>`,
    search: `<circle cx="11" cy="11" r="7"/><path d="M21 21l-5-5"/>`,
    shield: `<path d="M12 2l8 3v6c0 5-3.5 9-8 11-4.5-2-8-6-8-11V5z"/><path d="M8.5 12l2.5 2.5 4.5-5"/>`,
    calendar: `<rect x="3" y="4.5" width="18" height="17" rx="3"/><path d="M3 9.5h18M8 2.5v4M16 2.5v4"/>`,
    chat: `<path d="M21 12a8 8 0 0 1-11.8 7L3 21l2-6A8 8 0 1 1 21 12z"/>`,
    smile: `<circle cx="12" cy="12" r="9.5"/><path d="M8 14c2 2.4 6 2.4 8 0"/><circle cx="9" cy="9.5" r=".7" fill="currentColor"/><circle cx="15" cy="9.5" r=".7" fill="currentColor"/>`,
    records: `<path d="M4 4.5A1.5 1.5 0 0 1 5.5 3H10l2 2.5h6.5A1.5 1.5 0 0 1 20 7v11.5a1.5 1.5 0 0 1-1.5 1.5h-13A1.5 1.5 0 0 1 4 18.5z"/><circle cx="12" cy="11.5" r="2.2"/><path d="M8.5 17c.6-1.7 2-2.6 3.5-2.6s2.9.9 3.5 2.6"/>`,
    chart: `<path d="${TOOTH}"/><path d="M8 9.5h8M8 12.5h5"/>`,
    plan: `<rect x="5" y="3.5" width="14" height="18" rx="2.5"/><path d="M9 3.5h6v2.5H9zM8.5 11l1.5 1.5 3-3M8.5 16.5h7"/>`,
    billing: `<path d="M6 2.5h12v19l-2.4-1.6-2.4 1.6-2.4-1.6-2.4 1.6L6 21.5z"/><path d="M9 7.5h6M9 11h6M9 14.5h3.5"/>`,
    remind: `<path d="M21 12a8 8 0 0 1-11.8 7L3 21l2-6A8 8 0 1 1 21 12z"/><path d="M12 8.5v3.5l2.2 1.4"/>`,
    rx: `<path d="M6 21V3.5h5a3.8 3.8 0 0 1 0 7.6H6M10.5 11.1L19 21M19 14l-6 7"/>`,
    box: `<path d="M3.5 7.5L12 3l8.5 4.5v9L12 21l-8.5-4.5z"/><path d="M3.5 7.5L12 12l8.5-4.5M12 12v9"/>`,
    report: `<path d="M3.5 20.5h17"/><rect x="5" y="12" width="3" height="6" rx="1"/><rect x="10.5" y="8" width="3" height="10" rx="1"/><rect x="16" y="4" width="3" height="14" rx="1"/>`,
    team: `<circle cx="9" cy="8" r="3.2"/><path d="M3 20c.7-3.3 3-5.2 6-5.2s5.3 1.9 6 5.2"/><circle cx="17" cy="9" r="2.4"/><path d="M16.5 14.2c2.4.2 4 1.8 4.5 4.3"/>`,
    gift: `<rect x="3.5" y="9" width="17" height="12" rx="2"/><path d="M2.5 9h19v-3.5h-19zM12 5.5V21M12 5.5C10.5 2 6.5 2 7 4.5S12 5.5 12 5.5zM12 5.5c1.5-3.5 5.5-3.5 5-1S12 5.5 12 5.5z"/>`,
    star: `<path d="M12 2.5l2.9 6 6.6.9-4.8 4.6 1.2 6.5L12 17.4l-5.9 3.1 1.2-6.5L2.5 9.4l6.6-.9z"/>`
  };
  const icon = k => `<svg class="ic-svg" viewBox="0 0 24 24" aria-hidden="true">${ICONS[k]}</svg>`;
  window.salexoIcon = icon;

  /* ---------- Cover art for blog posts ---------- */
  const T92 = "M28 18c-6 0-10 5-10 13 0 10 4 18 6 30 1 6 3 9 6 9 4 0 4-8 6-15 1-3 2-4 4-4s3 1 4 4c2 7 2 15 6 15 3 0 5-3 6-9 2-12 6-20 6-30 0-8-4-13-10-13-5 0-8 3-12 3s-7-3-12-3z";
  const MOTIFS = {
    1: `<g fill="none" stroke="rgba(255,255,255,.55)" stroke-width="2"><circle cx="300" cy="90" r="60"/><circle cx="300" cy="90" r="92" stroke-dasharray="6 10"/></g><path d="${T92}" transform="translate(265 50)" fill="rgba(255,255,255,.92)"/><g fill="#fff"><circle cx="60" cy="190" r="4"/><circle cx="90" cy="160" r="2"/><circle cx="130" cy="200" r="3"/></g>`,
    2: `<g fill="rgba(255,255,255,.85)"><path d="M300 40l8 22 22 8-22 8-8 22-8-22-22-8 22-8z"/><path d="M90 150l5 13 13 5-13 5-5 13-5-13-13-5 13-5z"/></g><path d="${T92}" transform="translate(160 70) scale(1.4)" fill="none" stroke="#fff" stroke-width="2.5"/>`,
    3: `<g fill="none" stroke="rgba(255,255,255,.35)">${Array.from({ length: 8 }, (_, i) => `<ellipse cx="200" cy="125" rx="${40 + i * 22}" ry="${18 + i * 10}"/>`).join("")}</g><circle cx="200" cy="125" r="10" fill="#fff"/>`,
    4: `<g fill="rgba(143,211,255,.7)">${Array.from({ length: 9 }, (_, i) => `<circle cx="${40 + i * 40}" cy="${170 - (i % 3) * 30}" r="${4 + (i % 4) * 3}"/>`).join("")}</g><path d="M0 200 C100 140 200 260 400 170" stroke="#fff" stroke-width="2" fill="none" opacity=".6"/>`,
    5: `<g fill="#fff" opacity=".95"><path d="${T92}" transform="translate(130 70) scale(1.1)"/><path d="${T92}" transform="translate(215 95) scale(.8)" opacity=".7"/></g><circle cx="320" cy="60" r="26" fill="rgba(255,255,255,.6)"/><circle cx="70" cy="70" r="14" fill="rgba(255,255,255,.6)"/>`,
    6: `<g fill="rgba(255,255,255,.18)"><rect x="70" y="150" width="34" height="60" rx="8"/><rect x="120" y="120" width="34" height="90" rx="8"/><rect x="170" y="90" width="34" height="120" rx="8"/><rect x="220" y="60" width="34" height="150" rx="8"/></g><path d="M80 140 L140 110 L190 80 L280 40" stroke="#8fd3ff" stroke-width="4" fill="none" stroke-linecap="round"/><path d="M268 34 L290 36 L282 56" stroke="#8fd3ff" stroke-width="4" fill="none" stroke-linecap="round" stroke-linejoin="round"/>`
  };
  const art = n => `<div class="art art-${n}"><svg viewBox="0 0 400 250" preserveAspectRatio="xMidYMid slice">${MOTIFS[n]}</svg></div>`;
  const initials = name => name.replace(/^Dr\.\s*/, "").split(" ").map(w => w[0]).join("").slice(0, 2).toUpperCase();
  const postUrl = p => p.url || `${R.blog}/${encodeURIComponent(p.slug)}`;
  // Cover: uploaded featured image when the post has one, otherwise the generated art
  const cover = p => p.img ? `<div class="art art-img"><img src="${esc(p.img)}" alt="" loading="lazy" style="width:100%;height:100%;object-fit:cover;display:block"></div>` : art(p.art);

  /* ---------- Preloader ---------- */
  const pre = $(".preloader");
  if (pre) {
    const cnt = $(".pre-count", pre);
    let v = 0;
    const tick = setInterval(() => { v = Math.min(100, v + Math.ceil(Math.random() * 12)); if (cnt) cnt.textContent = v + "%"; if (v >= 100) clearInterval(tick); }, 60);
    const hide = () => { clearInterval(tick); if (cnt) cnt.textContent = "100%"; setTimeout(() => pre.classList.add("is-hidden"), 250); };
    addEventListener("load", hide);
    setTimeout(hide, 3000);
  }

  /* ---------- Custom cursor ---------- */
  if (finePointer && !reduceMotion) {
    const dot = document.createElement("div"), ring = document.createElement("div");
    dot.className = "cursor-dot"; ring.className = "cursor-ring";
    document.body.append(dot, ring);
    let x = -100, y = -100, rx = x, ry = y;
    addEventListener("pointermove", e => { x = e.clientX; y = e.clientY; dot.style.transform = `translate(${x}px,${y}px)`; }, { passive: true });
    (function loop() { rx += (x - rx) * .18; ry += (y - ry) * .18; ring.style.transform = `translate(${rx}px,${ry}px)`; requestAnimationFrame(loop); })();
    document.addEventListener("pointerover", e => {
      const t = e.target;
      ring.classList.toggle("is-hover", !!t.closest("a, button, input, select, label, [data-tilt], .ed-row"));
      ring.classList.toggle("on-dark", !!t.closest(".hero, .services, .site-footer, .page-hero, .auth-visual, .post-hero"));
    });
  }

  /* ---------- Rolling-letter text (nav + buttons) ---------- */
  $$("[data-roll]").forEach(el => {
    const txt = el.textContent.trim();
    el.classList.add("roll");
    el.setAttribute("aria-label", txt);
    el.innerHTML = [...txt].map((c, i) => `<span class="ch" style="--i:${i}" data-ch="${c === " " ? " " : c}" aria-hidden="true">${c === " " ? "&nbsp;" : c}</span>`).join("");
  });

  /* ==========================================================
     HEADER — sliding indicator, scroll spy, hide on scroll
     ========================================================== */
  const header = $(".site-header");
  const nav = $(".main-nav");
  const indicator = $(".nav-indicator");
  const navLinks = $$(".main-nav a");
  let currentLink = navLinks.find(a => a.classList.contains("active"));

  const moveIndicator = link => {
    if (!indicator || !nav) return;
    navLinks.forEach(a => a.classList.toggle("is-on", a === link));
    if (!link) { indicator.style.opacity = 0; return; }
    const nr = nav.getBoundingClientRect(), lr = link.getBoundingClientRect();
    indicator.style.opacity = 1;
    indicator.style.width = lr.width + "px";
    indicator.style.transform = `translateX(${lr.left - nr.left}px)`;
  };
  if (nav) {
    navLinks.forEach(a => a.addEventListener("mouseenter", () => moveIndicator(a)));
    nav.addEventListener("mouseleave", () => moveIndicator(currentLink));
    addEventListener("resize", () => moveIndicator(currentLink));
    document.fonts && document.fonts.ready.then(() => moveIndicator(currentLink));
    moveIndicator(currentLink);
  }

  // scroll spy on the home page
  const spy = $$("[data-spy]");
  if (spy.length) {
    const io = new IntersectionObserver(es => es.forEach(e => {
      if (!e.isIntersecting) return;
      const link = navLinks.find(a => a.dataset.nav === e.target.dataset.spy);
      if (link && link !== currentLink) {
        navLinks.forEach(a => a.classList.remove("active"));
        link.classList.add("active"); currentLink = link;
        if (!nav.matches(":hover")) moveIndicator(link);
      }
    }), { rootMargin: "-45% 0px -50% 0px" });
    spy.forEach(s => io.observe(s));
  }

  const navProg = $(".nav-progress i");
  let lastY = scrollY;
  const onScroll = () => {
    const y = scrollY, max = document.documentElement.scrollHeight - innerHeight;
    if (header) {
      header.classList.toggle("is-scrolled", y > 40);
      if (!header.classList.contains("nav-open")) header.classList.toggle("is-hidden", y > lastY && y > 500);
    }
    if (navProg) navProg.style.transform = `scaleX(${max > 0 ? y / max : 0})`;
    lastY = y;
  };
  addEventListener("scroll", onScroll, { passive: true }); onScroll();

  const toggle = $(".nav-toggle");
  if (toggle) toggle.addEventListener("click", () => {
    const open = header.classList.toggle("nav-open");
    toggle.setAttribute("aria-expanded", open);
    document.body.style.overflow = open ? "hidden" : "";
  });
  $$(".nav-menu a").forEach(a => a.addEventListener("click", () => { header.classList.remove("nav-open"); document.body.style.overflow = ""; }));

  /* ---------- Reveal on scroll (+ split words) ---------- */
  $$("[data-split]").forEach(el => {
    let i = 0;
    const walk = node => {
      [...node.childNodes].forEach(n => {
        if (n.nodeType === 3) {
          const frag = document.createDocumentFragment();
          n.textContent.split(/(\s+)/).forEach(part => {
            if (!part) return;
            if (/^\s+$/.test(part)) { frag.append(" "); return; }
            const w = document.createElement("span"); w.className = "w";
            const s = document.createElement("span"); s.style.setProperty("--i", i++); s.textContent = part;
            w.append(s); frag.append(w);
          });
          n.replaceWith(frag);
        } else if (n.nodeType === 1) walk(n);
      });
    };
    walk(el); el.classList.add("split-words"); el.setAttribute("data-reveal", "split");
  });
  const revealIO = "IntersectionObserver" in window ? new IntersectionObserver(es => es.forEach(e => {
    if (!e.isIntersecting) return;
    const d = e.target.dataset.delay; if (d) e.target.style.transitionDelay = d + "ms";
    e.target.classList.add("is-visible"); revealIO.unobserve(e.target);
  }), { threshold: .12 }) : null;
  const observeReveal = root => $$("[data-reveal]", root).forEach(el => revealIO ? revealIO.observe(el) : el.classList.add("is-visible"));
  observeReveal(document);
  $$('[data-reveal="split"]').forEach(el => el.style.opacity = 1);

  /* ---------- Count-up ---------- */
  const countIO = new IntersectionObserver(es => es.forEach(e => {
    if (!e.isIntersecting) return;
    const el = e.target, end = parseFloat(el.dataset.count), dec = (el.dataset.count.split(".")[1] || "").length, suf = el.dataset.suffix || "", t0 = performance.now();
    const step = now => { const p = Math.min(1, (now - t0) / 1800), v = end * (1 - Math.pow(1 - p, 4)); el.textContent = v.toLocaleString("en-IN", { minimumFractionDigits: dec, maximumFractionDigits: dec }) + suf; if (p < 1) requestAnimationFrame(step); };
    requestAnimationFrame(step); countIO.unobserve(el);
  }), { threshold: .4 });
  $$("[data-count]").forEach(c => countIO.observe(c));

  // stat rings
  const ringIO = new IntersectionObserver(es => es.forEach(e => { if (e.isIntersecting) { e.target.style.strokeDashoffset = 283 - 283 * (+e.target.dataset.ring / 100); ringIO.unobserve(e.target); } }), { threshold: .5 });
  $$("[data-ring]").forEach(r => ringIO.observe(r));

  /* ---------- Magnetic buttons, tilt, spotlight tiles ---------- */
  if (finePointer && !reduceMotion) {
    $$(".btn-salexo, .btn-light-glass, .btn-ghost").forEach(btn => {
      btn.addEventListener("pointermove", e => { const r = btn.getBoundingClientRect(); btn.style.setProperty("--bx", (e.clientX - r.left - r.width / 2) * .15 + "px"); btn.style.setProperty("--by", (e.clientY - r.top - r.height / 2) * .25 + "px"); });
      btn.addEventListener("pointerleave", () => { btn.style.setProperty("--bx", "0px"); btn.style.setProperty("--by", "0px"); });
    });
  }
  const bindTilt = el => {
    if (!finePointer || reduceMotion) return;
    const max = parseFloat(el.dataset.tilt) || 8;
    el.addEventListener("pointermove", e => {
      const r = el.getBoundingClientRect(), px = (e.clientX - r.left) / r.width, py = (e.clientY - r.top) / r.height;
      el.style.transform = `perspective(1000px) rotateX(${(.5 - py) * max}deg) rotateY(${(px - .5) * max}deg) translateY(-6px)`;
      el.style.setProperty("--mx", px * 100 + "%"); el.style.setProperty("--my", py * 100 + "%");
    });
    el.addEventListener("pointerleave", () => el.style.transform = "");
  };
  $$("[data-tilt]").forEach(bindTilt);
  $$(".tile").forEach(t => t.addEventListener("pointermove", e => { const r = t.getBoundingClientRect(); t.style.setProperty("--mx", e.clientX - r.left + "px"); t.style.setProperty("--my", e.clientY - r.top + "px"); }));
  const phone = $(".phone");
  if (phone && finePointer) {
    const box = phone.closest(".tile");
    box.addEventListener("pointermove", e => { const r = box.getBoundingClientRect(); const x = (e.clientX - r.left) / r.width - .5, y = (e.clientY - r.top) / r.height - .5; phone.style.transform = `rotateY(${-14 + x * 24}deg) rotateX(${6 - y * 16}deg)`; });
    box.addEventListener("pointerleave", () => phone.style.transform = "");
  }

  /* ==========================================================
     HERO
     ========================================================== */
  const rot = $(".rotator");
  if (rot) {
    const words = rot.dataset.words.split(",");
    rot.innerHTML = words.map(w => `<span>${[...w].map((c, i) => `<span class="ch" style="--i:${i}">${c}</span>`).join("")}</span>`).join("");
    const items = $$(":scope > span", rot);
    let k = 0;
    setTimeout(() => items[0].classList.add("on"), 900);
    if (!reduceMotion) setInterval(() => {
      items[k].classList.remove("on"); items[k].classList.add("out");
      const prev = items[k]; setTimeout(() => prev.classList.remove("out"), 900);
      k = (k + 1) % items.length; items[k].classList.add("on");
    }, 2600);
  }
  // trial sign-up forms (hero, trial section, footer) -> register page with email prefilled
  $$(".trial-form").forEach(f => f.addEventListener("submit", e => {
    e.preventDefault();
    const inp = $("input[type=email]", f);
    if (!inp.value || !inp.checkValidity()) { toast("Please enter your clinic email to start the free trial"); inp.focus(); return; }
    toast(`Great! Let's set up your ${APP.trialDays}-day free trial 🎉`);
    setTimeout(() => location.href = R.register + (R.register.includes("?") ? "&" : "?") + "email=" + encodeURIComponent(inp.value.trim()), 900);
  }));

  /* ---------- Promo bar ---------- */
  const promo = $(".promo-bar");
  if (promo) {
    let closed = false; try { closed = sessionStorage.getItem("salexo-promo") === "x"; } catch (e) {}
    if (closed) document.body.classList.add("promo-closed");
    $(".promo-close", promo).addEventListener("click", () => { document.body.classList.add("promo-closed"); try { sessionStorage.setItem("salexo-promo", "x"); } catch (e) {} });
  }

  /* ---------- Sticky trial pill ---------- */
  const pill = $(".trial-pill");
  if (pill) {
    const hide = $$(".hero, .trial, .site-footer, .auth-page");
    const vis = new Map();
    const io = new IntersectionObserver(es => { es.forEach(e => vis.set(e.target, e.isIntersecting)); pill.classList.toggle("show", ![...vis.values()].some(Boolean) && scrollY > 300); }, { threshold: 0 });
    hide.forEach(h => { vis.set(h, false); io.observe(h); });
    addEventListener("scroll", () => pill.classList.toggle("show", ![...vis.values()].some(Boolean) && scrollY > 300), { passive: true });
  }

  /* ---------- 14-day journey (trial section) ---------- */
  const days = $(".days-grid");
  if (days) {
    const nDays = Math.max(1, Math.min(31, APP.trialDays));
    days.innerHTML = Array.from({ length: nDays }, (_, i) => `<span style="--i:${i}"><b>${i + 1}</b>${[0, 1, 2, 6, nDays - 1].includes(i) ? "<i></i>" : ""}</span>`).join("");
    const io = new IntersectionObserver(([e]) => { if (e.isIntersecting) { days.classList.add("run"); $(".trial-steps").classList.add("run"); io.disconnect(); } }, { threshold: .35 });
    io.observe(days);
  }

  /* ---------- Interactive odontogram (about tile) ---------- */
  const odo = $(".odontogram");
  if (odo) {
    const states = ["", "caries", "treated", "planned"];
    const preset = { 3: 2, 6: 1, 12: 3, 18: 2, 21: 1, 27: 2 };
    odo.innerHTML = Array.from({ length: 32 }, (_, i) => `<button type="button" class="odo-t ${states[preset[i] || 0]}" data-s="${preset[i] || 0}" aria-label="Tooth ${i + 1}"><svg viewBox="0 0 24 24"><path d="${TOOTH}"/></svg><small></small></button>`).join("");
    // FDI-style numbering: upper 18..11 21..28, lower 48..41 31..38
    const fdi = i => i < 8 ? 18 - i : i < 16 ? 21 + (i - 8) : i < 24 ? 48 - (i - 16) : 31 + (i - 24);
    $$(".odo-t", odo).forEach((b, i) => {
      $("small", b).textContent = fdi(i);
      b.addEventListener("click", () => { const n = (+b.dataset.s + 1) % states.length; b.dataset.s = n; b.className = "odo-t " + states[n]; });
    });
  }

  // scanner HUD numbers (driven by the 3D scene)
  const hudPct = $("#hud-pct"), hudBar = $(".hud-meter .bar i"), hudZone = $("#hud-zone");
  addEventListener("salexo:scan", e => {
    const p = Math.round(e.detail.progress * 100);
    if (hudPct) hudPct.textContent = pad(p) + "%";
    if (hudBar) hudBar.style.width = p + "%";
    if (hudZone) hudZone.textContent = p < 35 ? "Crown · enamel" : p < 65 ? "Dentin · pulp" : "Roots · canals";
  });

  /* ---------- Before / after ---------- */
  $$(".ba").forEach(ba => {
    const r = $("input", ba);
    const set = () => ba.style.setProperty("--pos", r.value + "%");
    r.addEventListener("input", set); set();
    // gentle hint animation once visible
    const io = new IntersectionObserver(([e]) => {
      if (!e.isIntersecting || reduceMotion) return; io.disconnect();
      let t0 = null; const anim = t => { t0 = t0 || t; const p = (t - t0) / 1800; if (p > 1) return; r.value = 50 + Math.sin(p * Math.PI * 2) * 25; set(); requestAnimationFrame(anim); };
      requestAnimationFrame(anim);
    }, { threshold: .6 }); io.observe(ba);
  });

  /* ==========================================================
     SERVICES — data + scroll-driven journey
     ========================================================== */
  const SERVICES = [
    { ic: "records", name: "Patient Records", short: "Patient Records", text: "Every patient's history, X-rays, documents and notes in one secure digital file, searchable in seconds.", points: ["Complete medical & dental history", "Upload X-rays, photos & reports", "Find any patient instantly"] },
    { ic: "calendar", name: "Appointment Scheduling", short: "Appointments", text: "A colour-coded calendar for every chair and dentist. Book, move and confirm appointments in a couple of clicks.", points: ["Chair & doctor-wise calendar", "Online booking link for patients", "Drag-and-drop rescheduling"] },
    { ic: "chart", name: "Digital Dental Charting", short: "Dental Charting", text: "An interactive odontogram that records conditions and procedures tooth by tooth, with complete treatment history.", points: ["Adult & child tooth charts", "Tooth-wise treatment history", "Clinical notes templates"] },
    { ic: "plan", name: "Treatment Plans & Estimates", short: "Treatment Plans", text: "Build multi-visit treatment plans with costs, share estimates with patients and track progress visit by visit.", points: ["Multi-stage treatment plans", "Instant cost estimates", "Patient consent & sign-off"] },
    { ic: "billing", name: "Billing & Invoicing", short: "Billing", text: "Generate GST-ready invoices straight from treatments, record payments and keep track of every pending due.", points: ["GST-ready invoices & receipts", "Partial payments & dues", "Daily collection reports"] },
    { ic: "remind", name: "WhatsApp & SMS Reminders", short: "Reminders", text: "Automatic appointment reminders, recall messages and birthday wishes that cut no-shows and bring patients back.", points: ["Automatic appointment reminders", "Recall & follow-up campaigns", "Two-way confirmations"] },
    { ic: "rx", name: "Prescriptions & Lab Orders", short: "Prescriptions", text: "Create clean digital prescriptions from saved templates and track lab work from order to delivery.", points: ["Prescription templates", "Share on WhatsApp or print", "Lab order tracking"] },
    { ic: "box", name: "Inventory Management", short: "Inventory", text: "Track materials and consumables, get low-stock and expiry alerts, and never run out mid-procedure.", points: ["Low-stock alerts", "Expiry date tracking", "Supplier & purchase records"] },
    { ic: "report", name: "Reports & Analytics", short: "Reports", text: "See revenue, new patients, treatment acceptance and chair utilisation on one live dashboard.", points: ["Live clinic dashboard", "Revenue & collection reports", "Export to Excel / PDF"] },
    { ic: "team", name: "Multi-Clinic & Staff Access", short: "Multi-Clinic", text: "Manage multiple branches, dentists and staff from one account, with role-based access for everyone.", points: ["Role-based permissions", "Multi-branch dashboard", "Secure cloud, any device"] }
  ];
  window.SALEXO_SERVICES = SERVICES;

  // ticker under the hero
  const ticker = $(".ticker-track");
  if (ticker) { const row = SERVICES.map(s => `<span>${icon(s.ic)}${s.short}</span>`).join(""); ticker.innerHTML = row + row; }

  const svcScroll = $(".svc-scroll");
  if (svcScroll) {
    const n = SERVICES.length;
    svcScroll.style.setProperty("--n", n);
    const content = $(".svc-content"), rail = $(".svc-rail"), word = $(".svc-bg-word"), prog = $(".svc-progress i");
    rail.innerHTML = SERVICES.map((s, i) => `<button type="button" aria-label="${s.name}"><i></i><span>${pad(i + 1)} ${s.short}</span></button>`).join("");
    const railBtns = $$("button", rail);
    let current = -1;
    const render = i => {
      const s = SERVICES[i];
      content.innerHTML = `
        <div class="svc-anim">
          <div class="svc-top"><div class="svc-icon">${icon(s.ic)}</div><span class="svc-count">Feature ${pad(i + 1)} / ${pad(n)}</span></div>
          <h3>${s.name}</h3>
          <p>${s.text}</p>
          <ul class="svc-list">${s.points.map(p => `<li>${p}</li>`).join("")}</ul>
          <div class="d-flex flex-wrap align-items-center gap-3"><a href="${R.register}" class="btn-trial">Start ${APP.trialDays}-day free trial <span class="arrow-c">↗</span></a><span class="svc-note">Included in every plan</span></div>
        </div>`;
      railBtns.forEach((b, k) => b.classList.toggle("active", k === i));
      word.textContent = s.short;
    };
    const indexFor = i => {
      const top = svcScroll.getBoundingClientRect().top + scrollY;
      return top + ((i + .5) / n) * (svcScroll.offsetHeight - innerHeight);
    };
    const update = () => {
      const r = svcScroll.getBoundingClientRect();
      const total = svcScroll.offsetHeight - innerHeight;
      const p = Math.min(1, Math.max(0, -r.top / total));
      const i = Math.min(n - 1, Math.floor(p * n));
      if (prog) prog.style.transform = `scaleX(${p})`;
      if (i !== current) { current = i; render(i); }
      dispatchEvent(new CustomEvent("salexo:service", { detail: { index: i, progress: p } }));
    };
    railBtns.forEach((b, i) => b.addEventListener("click", () => scrollTo({ top: indexFor(i), behavior: "smooth" })));
    addEventListener("salexo:arch-pick", e => scrollTo({ top: indexFor(e.detail.index), behavior: "smooth" }));
    addEventListener("scroll", update, { passive: true });
    addEventListener("resize", update);
    update();
  }

  /* ==========================================================
     TESTIMONIALS — orbit + quote stage + marquee
     ========================================================== */
  const TESTI_DEFAULT = [
    { n: "Dr. Ananya Iyer", r: "Smile Studio · Bengaluru", tag: "2 chairs", q: "We moved from paper files to Salexo during the free trial itself. Today appointments, charts and billing all live in one place, and my front desk finishes an hour earlier." },
    { n: "Dr. Rahul Mehta", r: "Mehta Dental Care · Mumbai", tag: "3 branches", q: "Managing three branches used to mean three registers and endless calls. Now I see every clinic's schedule and collections on one dashboard." },
    { n: "Dr. Priya Sharma", r: "Aligned Orthodontics · Pune", tag: "Orthodontics", q: "The tooth charting and treatment plans are brilliant. Patients finally understand their aligner journey when I show it on screen." },
    { n: "Dr. Arjun Nair", r: "Coastal Dental · Kochi", tag: "No-shows ↓", q: "Automatic WhatsApp reminders cut our no-shows dramatically within the first month. That alone paid for the software." },
    { n: "Dr. Sneha Kapoor", r: "Little Teeth Kids Clinic · Delhi", tag: "Paediatric", q: "Setup was shockingly easy. The Salexo team imported all our patient data for free and trained my staff in a single afternoon." },
    { n: "Dr. Vikram Singh", r: "Singh Dental Hospital · Chandigarh", tag: "5 dentists", q: "Role-based access means each dentist and receptionist sees exactly what they need. Billing mistakes have basically disappeared." },
    { n: "Dr. Meera Joshi", r: "Pearl Dental · Jaipur", tag: "Billing", q: "GST invoices, partial payments and pending dues are finally under control. The daily collection report is the first thing I check every evening." },
    { n: "Dr. Fatima Sheikh", r: "Smile Lounge · Lucknow", tag: "Solo practice", q: "I'm a solo dentist and thought software would be overkill. The 14-day trial proved me wrong. I now run my whole practice from my phone." }
  ];
  // Active testimonials managed in Super Admin → Testimonials (falls back to the built-in list)
  const TESTI = Array.isArray(window.SALEXO_TESTIMONIALS) ? window.SALEXO_TESTIMONIALS : TESTI_DEFAULT;
  const avatarHTML = t => t.img ? `<img src="${esc(t.img)}" alt="" style="width:100%;height:100%;object-fit:cover;border-radius:50%">` : initials(t.n);
  const stars = r => "★".repeat(Math.max(1, Math.min(5, r || 5))) + "☆".repeat(5 - Math.max(1, Math.min(5, r || 5)));
  const orbit = $(".orbit");
  if (orbit && TESTI.length) {
    const track = $(".orbit-track", orbit), stage = $(".quote-stage"), n = TESTI.length;
    track.innerHTML = TESTI.map((t, i) => {
      const a = (i / n) * Math.PI * 2;
      return `<button class="orbit-av" style="left:${50 + Math.cos(a) * 41}%;top:${50 + Math.sin(a) * 41}%" aria-label="Show review from ${esc(t.n)}"><span>${avatarHTML(t)}</span></button>`;
    }).join("");
    const avs = $$(".orbit-av", track);
    let idx = 0, angle = 0, timer;
    const show = i => {
      // rotate the shortest way so avatar i lands at 0° (pointing at the quote)
      const target = -(i / n) * 360;
      let diff = ((target - angle) % 360 + 540) % 360 - 180;
      angle += diff; idx = i;
      track.style.transform = `rotate(${angle}deg)`;
      avs.forEach((a, k) => { a.classList.toggle("active", k === i); $("span", a).style.transform = `rotate(${-angle}deg)`; });
      const t = TESTI[i];
      $(".q-tag", stage).textContent = t.tag || "";
      $(".q-tag", stage).style.display = t.tag ? "" : "none";
      $(".q-stars", stage).textContent = stars(t.rating);
      $(".q-stars", stage).setAttribute("aria-label", `${t.rating || 5} out of 5 stars`);
      $(".q-text", stage).innerHTML = t.q.split(" ").map((w, k) => `<span class="w" style="--i:${k}">${esc(w)}</span>`).join(" ");
      $(".q-person .avatar", stage).innerHTML = avatarHTML(t);
      $(".q-person strong", stage).textContent = t.n;
      $(".q-person small", stage).textContent = t.r;
      const bar = $(".q-timer i", stage); bar.classList.remove("run"); void bar.offsetWidth; if (!reduceMotion) bar.classList.add("run");
      clearTimeout(timer); if (!reduceMotion) timer = setTimeout(() => show((idx + 1) % n), 6000);
    };
    avs.forEach((a, i) => a.addEventListener("click", () => show(i)));
    $(".q-prev").addEventListener("click", () => show((idx - 1 + n) % n));
    $(".q-next").addEventListener("click", () => show((idx + 1) % n));
    stage.addEventListener("mouseenter", () => { clearTimeout(timer); $(".q-timer i", stage).style.animationPlayState = "paused"; });
    stage.addEventListener("mouseleave", () => { $(".q-timer i", stage).style.animationPlayState = "running"; timer = setTimeout(() => show((idx + 1) % n), 3000); });
    show(0);
  }
  const rm = $(".review-marquee");
  if (rm) {
    const SHORT_DEFAULT = [["RK", "Went paperless in a week", "Dr. Ravi · Pune"], ["AN", "No-shows down a lot", "Dr. Aisha · Delhi"], ["MJ", "Billing finally sorted", "Dr. Meera · Jaipur"], ["VS", "Setup in one afternoon", "Dr. Vikas · Surat"], ["DP", "Love the dental chart", "Dr. Deepa · Chennai"], ["SN", "Free data import was 🔥", "Dr. Sahil · Indore"], ["KM", "Runs on my phone too", "Dr. Kavya · Kochi"], ["TJ", "Best support team", "Dr. Tarun · Goa"]];
    // Marquee chips are built from the same testimonials (tag or first words of the quote)
    const fromTesti = TESTI.map(t => [initials(t.n), esc(t.tag || t.q.split(" ").slice(0, 5).join(" ") + "…"), esc(t.n.split(" ").slice(0, 2).join(" ") + (t.r ? " · " + (t.r.split("·").pop() || "").trim() : ""))]);
    const SHORT = fromTesti.length >= 4 ? fromTesti : SHORT_DEFAULT;
    const chip = ([a, t, w]) => `<span class="chip-review"><span class="a">${a}</span>${t}<span class="s">★★★★★</span><small>${w}</small></span>`;
    const half = Math.ceil(SHORT.length / 2);
    const r1 = SHORT.slice(0, half).concat(SHORT.slice(0, half)).map(chip).join(""), r2 = SHORT.slice(half).concat(SHORT.slice(half)).map(chip).join("");
    rm.innerHTML = `<div class="rm-row">${r1 + r1}</div><div class="rm-row rev">${r2 + r2}</div>`;
  }

  /* ==========================================================
     BLOG
     ========================================================== */
  const POSTS = window.SALEXO_POSTS || [];
  const cardHTML = (p, i = 0) => `
    <div class="col-md-6 col-lg-4 blog-item" style="animation-delay:${(i % 3) * 90}ms">
      <a href="${postUrl(p)}" class="blog-card" data-tilt="6">
        <span class="glare"></span>
        <div class="blog-cover">${cover(p)}<span class="cat">${esc(p.catLabel)}</span><span class="rt">${p.read} min read</span></div>
        <div class="blog-body">
          <div class="blog-meta"><span class="mini-av">${initials(p.author)}</span><span>${esc(p.author)}</span><span>•</span><span>${esc(p.date)}</span></div>
          <h4>${esc(p.title)}</h4>
          <p>${esc(p.excerpt)}</p>
          <span class="read-more">Read article <span>→</span></span>
        </div>
      </a>
    </div>`;

  // Editorial list (same design on the home page and the blog page)
  let edPreview, edRaf, epx = 0, epy = 0, etx = 0, ety = 0;
  const edFollow = () => { epx += (etx - epx) * .15; epy += (ety - epy) * .15; edPreview.style.left = epx + "px"; edPreview.style.top = epy + "px"; edRaf = requestAnimationFrame(edFollow); };
  const renderEdRows = (container, posts, startIndex = 0) => {
    if (!edPreview) { edPreview = document.createElement("div"); edPreview.className = "ed-preview"; document.body.appendChild(edPreview); }
    container.insertAdjacentHTML("beforeend", posts.map((p, i) => `
      <a href="${postUrl(p)}" class="ed-row" data-art="${p.art}" data-img="${esc(p.img || "")}" data-reveal data-delay="${(i % 6) * 80}">
        <span class="ed-thumb">${cover(p)}</span>
        <span class="n">${pad(startIndex + i + 1)}</span>
        <span class="c">${esc(p.catLabel)}</span>
        <h4>${esc(p.title)}</h4>
        <span class="d">${esc(p.date)} · ${p.read} min</span>
        <span class="go">↗</span>
      </a>`).join(""));
    $$(".ed-row:not([data-bound])", container).forEach(row => {
      row.dataset.bound = "1";
      row.addEventListener("mouseenter", e => { edPreview.innerHTML = cover({ art: row.dataset.art, img: row.dataset.img }); epx = etx = e.clientX + 30; epy = ety = e.clientY - 120; edPreview.classList.add("show"); cancelAnimationFrame(edRaf); edFollow(); });
      row.addEventListener("mousemove", e => { etx = e.clientX + 30; ety = e.clientY - 120; });
      row.addEventListener("mouseleave", () => { edPreview.classList.remove("show"); cancelAnimationFrame(edRaf); });
    });
    observeReveal(container);
  };

  // Home page — latest 4 posts
  const edList = $(".ed-list:not(#blog-list)");
  if (edList && POSTS.length) renderEdRows(edList, POSTS.slice(0, 4));

  // Blog page — all posts with category filter, search and "load more"
  // (When posts come from your admin/API, just fill window.SALEXO_POSTS before main.js runs,
  //  or call window.salexoRenderBlog(postsArray) after fetching.)
  const blogList = $("#blog-list");
  if (blogList) {
    const PAGE = +blogList.dataset.pageSize || 6;
    const fb = $(".filter-bar"), more = $("#blog-more"), countEl = $("#blog-count"), empty = $(".empty-state");
    let all = [], cat = "all", q = "", shown = 0, list = [];
    const moveFi = b => { const fi = $(".fi", fb); if (!b || !fi) return; fi.style.width = b.offsetWidth + "px"; fi.style.transform = `translateX(${b.offsetLeft - 5}px)`; };
    const draw = (reset = true) => {
      if (reset) {
        list = all.filter(p => (cat === "all" || p.cat === cat) && [p.title, p.excerpt, p.catLabel, (p.tags || []).join(" "), p.author].join(" ").toLowerCase().includes(q));
        blogList.innerHTML = ""; shown = 0;
      }
      const next = list.slice(shown, shown + PAGE);
      renderEdRows(blogList, next, shown);
      shown += next.length;
      if (countEl) countEl.textContent = `${list.length} article${list.length === 1 ? "" : "s"}`;
      empty.style.display = list.length ? "none" : "block";
      more.style.display = shown < list.length ? "" : "none";
    };
    window.salexoRenderBlog = posts => {
      all = posts || [];
      // categories are built from the data, so new admin categories appear automatically
      const cats = [...new Map(all.map(p => [p.cat, p.catLabel])).entries()];
      fb.innerHTML = `<span class="fi"></span><button type="button" data-filter="all" class="active">All</button>` + cats.map(([k, v]) => `<button type="button" data-filter="${esc(k)}">${esc(v)}</button>`).join("");
      fb.querySelectorAll("button").forEach(b => b.addEventListener("click", () => {
        fb.querySelectorAll("button").forEach(x => x.classList.remove("active")); b.classList.add("active");
        moveFi(b); cat = b.dataset.filter; draw();
      }));
      cat = "all";
      setTimeout(() => moveFi($("button.active", fb)), 0);
      draw();
    };
    const moveActive = () => moveFi($("button.active", fb));
    addEventListener("resize", moveActive);
    (document.fonts ? document.fonts.ready : Promise.resolve()).then(moveActive);
    more.addEventListener("click", () => draw(false));
    $("#blog-search").addEventListener("input", e => { q = e.target.value.trim().toLowerCase(); draw(); });
    // ?q=tag from the "Popular topics" links on an article
    const qParam = new URLSearchParams(location.search).get("q");
    if (qParam) { $("#blog-search").value = qParam; q = qParam.trim().toLowerCase(); }
    const src = blogList.dataset.src;
    if (src) fetch(src).then(r => r.json()).then(d => window.salexoRenderBlog(Array.isArray(d) ? d : d.posts)).catch(() => window.salexoRenderBlog(POSTS));
    else window.salexoRenderBlog(POSTS);
  }

  // Blog detail page — the article is rendered by Laravel (resources/views/website/blog/show.blade.php);
  // here we only add the table of contents, reading progress, related cards and share links.
  const article = $("#article");
  if (article) {
    const id = h => h.toLowerCase().replace(/[^a-z0-9]+/g, "-").replace(/(^-|-$)/g, "") || "section";
    const used = {};
    const heads = $$("h2", article).filter(h => !h.closest(".takeaways, .author-card, .post-nav"));
    heads.forEach(h => { let k = h.id || id(h.textContent); if (used[k]) k += "-" + (++used[k]); else used[k] = 1; h.id = k; });
    const toc = $("#toc");
    if (toc) {
      if (heads.length) toc.innerHTML = `<h6>In this article</h6>` + heads.map(h => `<a href="#${h.id}">${esc(h.textContent)}</a>`).join("");
      else toc.style.display = "none";
    }
    $$("[data-art-placeholder]").forEach(el => { el.outerHTML = art(+el.dataset.artPlaceholder || 1); });
    const relatedGrid = $("#related-grid");
    if (relatedGrid && Array.isArray(window.SALEXO_RELATED)) relatedGrid.innerHTML = window.SALEXO_RELATED.map(cardHTML).join("");
    $$("#related-grid [data-tilt]").forEach(bindTilt);
    const rp = $(".read-progress i");
    if (rp) addEventListener("scroll", () => { const r = article.getBoundingClientRect(); const pr = Math.min(1, Math.max(0, -r.top / Math.max(1, r.height - innerHeight * .6))); rp.style.transform = `scaleX(${pr})`; }, { passive: true });
    const tocLinks = $$("#toc a");
    const tio = new IntersectionObserver(es => es.forEach(e => { if (e.isIntersecting) tocLinks.forEach(a => a.classList.toggle("active", a.getAttribute("href") === "#" + e.target.id)); }), { rootMargin: "-20% 0px -70% 0px" });
    heads.forEach(h => tio.observe(h));
    const url = encodeURIComponent(location.href), title = encodeURIComponent(document.title);
    if ($("#share-x")) $("#share-x").href = `https://twitter.com/intent/tweet?url=${url}&text=${title}`;
    if ($("#share-in")) $("#share-in").href = `https://www.linkedin.com/sharing/share-offsite/?url=${url}`;
    if ($("#share-wa")) $("#share-wa").href = `https://wa.me/?text=${title}%20${url}`;
    if ($("#share-copy")) $("#share-copy").addEventListener("click", () => { (navigator.clipboard ? navigator.clipboard.writeText(location.href) : Promise.reject()).then(() => toast("Link copied ✓"), () => toast("Copy the link from the address bar")); });
  }

  /* ==========================================================
     FOOTER — interactive particle word
     ========================================================== */
  const pw = $(".particle-word canvas");
  if (pw) {
    const ctx = pw.getContext("2d");
    let W, H, parts = [], mouse = { x: -999, y: -999 }, running = false, dpr = Math.min(devicePixelRatio, 2);
    const build = () => {
      const r = pw.getBoundingClientRect(); W = r.width; H = r.height;
      pw.width = W * dpr; pw.height = H * dpr; ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
      const off = document.createElement("canvas"); off.width = W; off.height = H;
      const o = off.getContext("2d");
      let fs = H * .95; o.font = `800 ${fs}px "Bricolage Grotesque", Manrope, sans-serif`;
      const tw = o.measureText("SALEXO").width; if (tw > W * .98) { fs *= (W * .98) / tw; o.font = `800 ${fs}px "Bricolage Grotesque", Manrope, sans-serif`; }
      o.textAlign = "center"; o.textBaseline = "middle"; o.fillStyle = "#fff"; o.fillText("SALEXO", W / 2, H / 2 + fs * .05);
      const data = o.getImageData(0, 0, W, H).data, gap = Math.max(4, Math.round(W / 220));
      const old = parts; parts = [];
      for (let y = 0; y < H; y += gap) for (let x = 0; x < W; x += gap) {
        if (data[(y * W + x) * 4 + 3] > 128) {
          const prev = old[parts.length];
          parts.push({ hx: x, hy: y, x: prev ? prev.x : Math.random() * W, y: prev ? prev.y : H + Math.random() * H, vx: 0, vy: 0, s: gap * .42, c: x / W });
        }
      }
    };
    const frame = () => {
      if (!running) return;
      ctx.clearRect(0, 0, W, H);
      for (const p of parts) {
        const dx = p.x - mouse.x, dy = p.y - mouse.y, d2 = dx * dx + dy * dy, R = 90;
        if (d2 < R * R) { const d = Math.sqrt(d2) || 1, f = (R - d) / R * 6; p.vx += dx / d * f; p.vy += dy / d * f; }
        p.vx += (p.hx - p.x) * .05; p.vy += (p.hy - p.y) * .05; p.vx *= .82; p.vy *= .82;
        p.x += p.vx; p.y += p.vy;
        const sp = Math.min(1, Math.hypot(p.vx, p.vy) / 6);
        ctx.fillStyle = `rgba(${106 + 37 * p.c + sp * 100 | 0}, ${169 + 42 * p.c | 0}, ${210 + 45 * p.c | 0}, ${.55 + sp * .45})`;
        ctx.beginPath(); ctx.arc(p.x, p.y, p.s * (1 + sp * .6), 0, 6.283); ctx.fill();
      }
      requestAnimationFrame(frame);
    };
    pw.addEventListener("pointermove", e => { const r = pw.getBoundingClientRect(); mouse.x = e.clientX - r.left; mouse.y = e.clientY - r.top; });
    pw.addEventListener("pointerleave", () => { mouse.x = mouse.y = -999; });
    (document.fonts ? document.fonts.ready : Promise.resolve()).then(build);
    addEventListener("resize", () => { clearTimeout(pw._t); pw._t = setTimeout(build, 200); });
    new IntersectionObserver(([e]) => { const was = running; running = e.isIntersecting; if (running && !was) { if (!parts.length) build(); frame(); } }).observe(pw);
  }
  $$("[data-top]").forEach(b => b.addEventListener("click", () => scrollTo({ top: 0, behavior: "smooth" })));

  /* ==========================================================
     AUTH — role switch, password, validation
     ========================================================== */
  const roleSwitch = $(".role-switch");
  if (roleSwitch) {
    const form = roleSwitch.closest("form");
    $$("button", roleSwitch).forEach((b, i) => b.addEventListener("click", () => {
      $$("button", roleSwitch).forEach(x => x.classList.remove("active")); b.classList.add("active");
      roleSwitch.classList.toggle("right", i === 1); form.classList.toggle("is-dentist", i === 1);
      $$(".dentist-only input, .dentist-only select", form).forEach(f => f.required = i === 1);
      const role = $("#role-input"); if (role) role.value = b.dataset.role;
    }));
    if (location.hash === "#dentist") $$("button", roleSwitch)[1].click();
  }
  $$(".toggle-pass").forEach(btn => btn.addEventListener("click", () => { const inp = btn.parentElement.querySelector("input"); inp.type = inp.type === "password" ? "text" : "password"; btn.textContent = inp.type === "password" ? "Show" : "Hide"; }));
  const pwd = $("#reg-password");
  if (pwd) {
    const segs = $$(".strength i"), label = $(".strength-label"), colors = ["#e04a5f", "#f0a020", "#6aa9d2", "#17a673"], names = ["Weak", "Fair", "Good", "Strong"];
    pwd.addEventListener("input", () => {
      const v = pwd.value; let s = 0;
      if (v.length >= 8) s++; if (/[A-Z]/.test(v) && /[a-z]/.test(v)) s++; if (/\d/.test(v)) s++; if (/[^A-Za-z0-9]/.test(v)) s++;
      segs.forEach((g, i) => g.style.background = i < s ? colors[s - 1] : "");
      label.textContent = v ? `Password strength: ${names[Math.max(0, s - 1)]}` : "Use 8+ characters with a mix of letters, numbers & symbols";
    });
  }
  $$("form[data-validate]").forEach(form => {
    form.addEventListener("submit", e => {
      e.preventDefault(); let ok = true;
      $$(".field", form).forEach(f => {
        const inp = $("input, select, textarea", f);
        if (!inp || (inp.closest(".dentist-only") && !form.classList.contains("is-dentist"))) { f.classList.remove("invalid"); return; }
        let valid = inp.checkValidity();
        if (inp.id === "reg-confirm") valid = valid && inp.value === $("#reg-password").value;
        if (inp.dataset.pattern) valid = valid && new RegExp(inp.dataset.pattern).test(inp.value.trim());
        f.classList.toggle("invalid", !valid); if (!valid) ok = false;
      });
      const terms = $("#agree", form);
      if (terms && !terms.checked) { ok = false; toast("Please accept the Terms & Privacy Policy"); }
      if (!ok) { const first = $(".field.invalid input, .field.invalid select", form); if (first) first.focus(); return; }
      // Forms connected to Laravel (login / registration) are submitted for real after the checks pass
      if (form.dataset.submit === "server") {
        const btn = $("button[type=submit]", form); if (btn) { btn.disabled = true; btn.classList.add("is-loading"); }
        form.submit();
        return;
      }
      const success = $(".form-success", form.parentElement);
      if (success) { form.style.display = "none"; success.style.display = "block"; }
    });
    $$("input, select", form).forEach(inp => inp.addEventListener("input", () => inp.closest(".field") && inp.closest(".field").classList.remove("invalid")));
  });

  /* ---------- Trial sign-up page ---------- */
  const regEmail = $("#reg-email");
  if (regEmail) {
    const em = new URLSearchParams(location.search).get("email");
    if (em) regEmail.value = em;
    const end = new Date(Date.now() + APP.trialDays * 864e5);
    $$("[data-trial-end]").forEach(el => el.textContent = end.toLocaleDateString("en-IN", { day: "numeric", month: "long", year: "numeric" }));
  }

  /* ---------- Newsletter ---------- */
  $$(".newsletter").forEach(f => f.addEventListener("submit", e => {
    e.preventDefault();
    const inp = $("input", f);
    if (!inp.value || !inp.checkValidity()) { toast("Please enter a valid email"); return; }
    f.classList.add("sent"); setTimeout(() => f.classList.remove("sent"), 1400);
    inp.value = ""; toast("You're subscribed — fresh smiles ahead ✨");
  }));

  /* ==========================================================
     POLICY PAGE — content is plain HTML (e.g. from your admin panel).
     The table of contents, section numbers and reading time are
     generated automatically from the <h2> headings.
     ========================================================== */
  const policy = $("#policy-content");
  if (policy) {
    const slug = t => t.toLowerCase().replace(/<[^>]+>/g, "").replace(/[^a-z0-9]+/g, "-").replace(/(^-|-$)/g, "") || "section";
    const build = () => {
      const used = {};
      const hs = $$("h2", policy);
      const toc = $("#policy-toc");
      const tocHTML = hs.map(h => {
        let id = h.id || slug(h.textContent);
        if (used[id]) id += "-" + (++used[id]); else used[id] = 1;
        h.id = id;
        return `<a href="#${id}">${esc(h.textContent)}</a>`;
      }).join("");
      if (toc) toc.innerHTML = tocHTML;
      const tocBox = $(".policy-toc"); if (tocBox) tocBox.style.display = hs.length ? "" : "none";
      const words = policy.textContent.trim().split(/\s+/).length;
      const rt = $("#policy-read"); if (rt) rt.textContent = Math.max(1, Math.round(words / 200)) + " min read";
      const links = toc ? $$("a", toc) : [];
      const io = new IntersectionObserver(es => es.forEach(e => { if (e.isIntersecting) links.forEach(a => a.classList.toggle("active", a.getAttribute("href") === "#" + e.target.id)); }), { rootMargin: "-25% 0px -65% 0px" });
      hs.forEach(h => io.observe(h));
      if (location.hash) { const t = document.getElementById(location.hash.slice(1)); if (t) setTimeout(() => t.scrollIntoView(), 50); }
    };
    // Optional: load from your API → <article id="policy-content" data-src="/api/pages/privacy">
    // expecting JSON like { "title": "...", "updated": "...", "html": "<h2>…</h2><p>…</p>" }
    const src = policy.dataset.src;
    if (src) {
      fetch(src).then(r => r.json()).then(d => {
        if (d.title) $$("[data-policy-title]").forEach(el => el.textContent = d.title);
        if (d.updated) $$("[data-policy-updated]").forEach(el => el.textContent = d.updated);
        if (d.summary) $$("[data-policy-summary]").forEach(el => el.textContent = d.summary);
        policy.innerHTML = d.html || ""; build();
      }).catch(build);
    } else build();
    const pr = $("#policy-print"); if (pr) pr.addEventListener("click", () => print());
    const rp = $(".read-progress i");
    if (rp) addEventListener("scroll", () => { const r = policy.getBoundingClientRect(); rp.style.transform = `scaleX(${Math.min(1, Math.max(0, -r.top / Math.max(1, r.height - innerHeight * .6)))})`; }, { passive: true });
  }

  /* ---------- Legal TOC ---------- */
  const legalLinks = $$(".legal-toc a");
  if (legalLinks.length) {
    const io = new IntersectionObserver(es => es.forEach(e => { if (e.isIntersecting) legalLinks.forEach(a => a.classList.toggle("active", a.getAttribute("href") === "#" + e.target.id)); }), { rootMargin: "-30% 0px -60% 0px" });
    $$(".legal-content section").forEach(s => io.observe(s));
  }

  /* ---------- Toast ---------- */
  function toast(msg) {
    let t = $(".salexo-toast");
    if (!t) { t = document.createElement("div"); t.className = "salexo-toast"; t.setAttribute("role", "status"); document.body.appendChild(t); }
    t.textContent = msg; t.classList.add("show");
    clearTimeout(t._h); t._h = setTimeout(() => t.classList.remove("show"), 2800);
  }
  window.salexoToast = toast;
  $$("[data-year]").forEach(el => el.textContent = new Date().getFullYear());
})();