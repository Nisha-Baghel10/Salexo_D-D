/* ==========================================================
   SALEXO — "Request a demo" floating button + popup
   Step 1: details form → Step 2: 6-digit OTP → Step 3: thank you
   Everything is injected by this file; just include it once.
   ========================================================== */
(function () {
  "use strict";

  /* ------------------------------------------------------------
     CONFIG — connect your backend here
     ------------------------------------------------------------
     Leave the URLs empty ("") to run in DEMO MODE: no request is
     sent and any 6-digit code is accepted (a hint is shown).

     sendOtpUrl   → POST {name, email, mobile, description}
                    expected JSON: { "success": true, "message": "..." }
     verifyOtpUrl → POST {mobile, email, otp}
                    expected JSON: { "success": true }  or  { "success": false, "message": "Invalid code" }
     For Laravel, add <meta name="csrf-token" content="{{ csrf_token() }}"> in <head>;
     the token is sent automatically as X-CSRF-TOKEN.
  ------------------------------------------------------------ */
  // Laravel injects window.SALEXO_DEMO (resources/views/website/partials/scripts.blade.php):
  // URLs, OTP settings and the form fields managed in Super Admin → Request a Demo → Form Fields.
  const CONFIG = Object.assign({
    sendOtpUrl: "",
    verifyOtpUrl: "",
    otpChannel: "email",       // "mobile" or "email" — only changes the wording
    otpLength: 6,
    resendSeconds: 60,
    contactWithin: "24 hours", // shown on the thank-you screen
    trialDays: 14,
    teaserDelay: 6000,         // ms before the small speech bubble appears (0 = never)
    fields: [
      { key: "name", label: "Full name", type: "text", placeholder: "Dr. Ananya Iyer", required: true, max: 80 },
      { key: "email", label: "Email address", type: "email", placeholder: "you@clinic.com", required: true, max: 120 },
      { key: "mobile", label: "Mobile number", type: "mobile", placeholder: "10-digit mobile number", required: true, max: 10 },
      { key: "message", label: "Description", type: "textarea", placeholder: "Tell us about your clinic…", required: false, max: 500 }
    ]
  }, window.SALEXO_DEMO || {});

  const reduce = matchMedia("(prefers-reduced-motion: reduce)").matches;
  const icon = {
    user: '<svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6"/></svg>',
    mail: '<svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="3"/><path d="M3.5 6.5l8.5 6 8.5-6"/></svg>',
    phone: '<svg viewBox="0 0 24 24"><rect x="6.5" y="2.5" width="11" height="19" rx="2.5"/><path d="M11 18.5h2"/></svg>',
    note: '<svg viewBox="0 0 24 24"><path d="M4 20h4L19 9l-4-4L4 16z"/><path d="M13.5 6.5l4 4"/></svg>',
    play: '<svg viewBox="0 0 24 24"><rect x="2.5" y="4.5" width="19" height="13" rx="3"/><path d="M10 8.5v5l4.5-2.5z" fill="currentColor"/><path d="M8 21h8"/></svg>',
    shield: '<svg viewBox="0 0 24 24"><path d="M12 2l8 3v6c0 5-3.5 9-8 11-4.5-2-8-6-8-11V5z"/><path d="M8.5 12l2.5 2.5 4.5-5"/></svg>',
    lock: '<svg viewBox="0 0 24 24"><rect x="4" y="10" width="16" height="11" rx="3"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>'
  };
  const esc = s => String(s).replace(/[&<>"']/g, c => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));

  /* ---------- form fields (from the admin panel) ---------- */
  const ERRORS = {
    email: "Please enter a valid email",
    mobile: "Please enter a valid 10-digit mobile number",
    tel: "Please enter a valid phone number",
    number: "Please enter a number",
    select: "Please choose an option"
  };
  function fieldHTML(f) {
    const id = "rd-f-" + f.key, req = f.required ? ' <span class="req">*</span>' : "";
    const ph = esc(f.placeholder || ""), max = +f.max || 150;
    const full = (f.type === "textarea" || f.type === "mobile") ? " full" : "";
    let input;
    if (f.type === "textarea") {
      input = `<span class="ic">${icon.note}</span><textarea id="${id}" name="${esc(f.key)}" maxlength="${max}" placeholder="${ph}"></textarea><span class="count" data-count-for="${id}">0/${max}</span>`;
    } else if (f.type === "select") {
      input = `<span class="ic">${icon.note}</span><select id="${id}" name="${esc(f.key)}" style="border:0;background:transparent;width:100%;outline:0;font:inherit;padding:14px 14px 14px 0"><option value="">${ph || "Select…"}</option>${(f.options || []).map(o => `<option>${esc(o)}</option>`).join("")}</select>`;
    } else if (f.type === "mobile") {
      input = `<span class="ic">${icon.phone}</span><span class="prefix">+91</span><input id="${id}" name="${esc(f.key)}" type="tel" inputmode="numeric" maxlength="10" placeholder="${ph}" autocomplete="tel-national">`;
    } else {
      const ic = f.type === "email" ? icon.mail : (f.key === "name" ? icon.user : (f.type === "tel" ? icon.phone : icon.note));
      const type = ["email", "tel", "number"].includes(f.type) ? f.type : "text";
      const ac = f.key === "name" ? ' autocomplete="name"' : (f.type === "email" ? ' autocomplete="email"' : "");
      input = `<span class="ic">${ic}</span><input id="${id}" name="${esc(f.key)}" type="${type}" maxlength="${max}" placeholder="${ph}"${ac}>`;
    }
    const err = ERRORS[f.type] || ("Please enter " + String(f.label || "this field").toLowerCase());
    return `<div class="rd-field${full}" data-key="${esc(f.key)}">
                <label for="${id}">${esc(f.label)}${req}</label>
                <div class="rd-in${f.type === "mobile" ? " has-prefix" : ""}">${input}</div>
                <div class="err">${esc(err)}</div>
              </div>`;
  }
  const validators = {
    email: v => /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v.trim()),
    mobile: v => /^[6-9]\d{9}$/.test(v),
    tel: v => /^[0-9+\-\s]{6,15}$/.test(v.trim()),
    number: v => v.trim() !== "" && !isNaN(v)
  };
  const isValid = (f, v) => {
    if (!v.trim()) return !f.required;
    if (f.key === "name") return v.trim().length >= 2;
    return validators[f.type] ? validators[f.type](v) : true;
  };

  /* ---------- markup ---------- */
  const fab = document.createElement("button");
  fab.type = "button";
  fab.className = "rd-fab";
  fab.setAttribute("aria-haspopup", "dialog");
  fab.setAttribute("aria-label", "Request a demo");
  fab.innerHTML = `
    <span class="rd-label">Request a free demo<small>See Salexo live · 15 min</small></span>
    <span class="rd-badge">
      <span class="rd-pulse"></span><span class="rd-pulse p2"></span>
      <svg class="rd-ring" viewBox="0 0 88 88" aria-hidden="true"><defs><path id="rdCirc" d="M44 44 m-33 0 a33 33 0 1 1 66 0 a33 33 0 1 1 -66 0"/></defs><text><textPath href="#rdCirc">REQUEST A DEMO • REQUEST A DEMO • </textPath></text></svg>
      <span class="rd-core">${icon.play}</span>
      <span class="rd-live" aria-hidden="true"></span>
    </span>`;

  const bubble = document.createElement("div");
  bubble.className = "rd-bubble";
  bubble.setAttribute("role", "status");
  bubble.innerHTML = `<b>👋 Want a quick tour?</b>See how Salexo runs a dental clinic in a free 15-minute demo.<button class="rd-x" type="button" aria-label="Dismiss">✕</button>`;

  const overlay = document.createElement("div");
  overlay.className = "rd-overlay";
  overlay.innerHTML = `
    <div class="rd-modal" role="dialog" aria-modal="true" aria-labelledby="rd-title">
      <button class="rd-close" type="button" aria-label="Close">✕</button>
      <aside class="rd-side">
        <span class="rd-kicker">✦ Free live demo</span>
        <h3 id="rd-title">See Salexo <span>in action.</span></h3>
        <p>A product expert will walk you through appointments, charting, billing and reminders, tailored to your clinic.</p>
        <ul class="rd-perks">
          <li><i>⏱</i>15-minute personal walkthrough</li>
          <li><i>🦷</i>Built around your clinic's workflow</li>
          <li><i>🎁</i>Includes a ${+CONFIG.trialDays}-day free trial</li>
        </ul>
        <ol class="rd-stepper">
          <li data-s="1" class="active"><span class="n">1</span>Your details</li>
          <li data-s="2"><span class="n">2</span>Verify OTP</li>
          <li data-s="3"><span class="n">3</span>All set</li>
        </ol>
      </aside>
      <div class="rd-body">

        <!-- STEP 1 · details -->
        <section class="rd-step active" data-step="1">
          <h4>Request a demo</h4>
          <p class="rd-sub">Tell us a little about you and we'll set up a personal demo.</p>
          <form id="rd-form" novalidate>
            <div class="rd-grid">${CONFIG.fields.map(fieldHTML).join("")}</div>
            <div class="rd-consent">${icon.shield}We'll only use these details to arrange your demo.</div>
            <button class="rd-btn" type="submit" id="rd-send"><span>Get OTP &amp; Verify</span><span class="arr">→</span></button>
          </form>
        </section>

        <!-- STEP 2 · OTP -->
        <section class="rd-step" data-step="2">
          <div class="rd-otp-head">
            <span class="rd-otp-ic">${icon.lock}</span>
            <div><h4 class="mb-1">Enter the 6-digit code</h4><span class="rd-sentto">Sent to <span id="rd-target"></span> <button type="button" id="rd-edit">Edit</button></span></div>
          </div>
          <form id="rd-otp-form" novalidate>
            <div class="rd-otp" id="rd-otp" role="group" aria-label="One-time password"></div>
            <div class="rd-otp-err" id="rd-otp-err" aria-live="polite"></div>
            <button class="rd-btn gold" type="submit" id="rd-verify"><span>Verify</span><span class="arr">✓</span></button>
          </form>
          <div class="rd-resend">Didn't get it? <button type="button" id="rd-resend" disabled>Resend code</button> <span id="rd-timer"></span></div>
          <div class="rd-demo-hint" id="rd-demo-hint" hidden>Demo mode: no code is sent. Enter any 6 digits to continue.</div>
        </section>

        <!-- STEP 3 · thank you -->
        <section class="rd-step" data-step="3">
          <div class="rd-done">
            <div class="rd-check"><svg viewBox="0 0 110 110"><circle cx="55" cy="55" r="47"/><path d="M34 57l14 14 28-30"/></svg></div>
            <h4>Thank you, <span id="rd-first"></span>! 🎉</h4>
            <p>Your demo request is confirmed. Our team will contact you within <b>${esc(CONFIG.contactWithin)}</b> to schedule a time that suits you.</p>
            <div class="rd-summary">
              <div><i>📞</i><span>We'll call you on<small id="rd-sum-mobile"></small></span></div>
              <div><i>✉️</i><span>Confirmation sent to<small id="rd-sum-email"></small></span></div>
            </div>
            <button class="rd-btn" type="button" id="rd-finish" style="max-width:420px;margin-left:auto;margin-right:auto"><span>Back to the website</span><span class="arr">↗</span></button>
          </div>
        </section>
        <div class="rd-confetti" id="rd-confetti" aria-hidden="true"></div>
      </div>
    </div>`;

  document.body.append(fab, bubble, overlay);

  /* ---------- helpers ---------- */
  const $ = (s, c = overlay) => c.querySelector(s);
  const modal = $(".rd-modal");
  const data = {};
  let requestToken = "";
  const demoMode = !CONFIG.sendOtpUrl || !CONFIG.verifyOtpUrl;
  let lastFocus = null, resendTimer = null;

  const post = async (url, body) => {
    const token = document.querySelector('meta[name="csrf-token"]');
    const res = await fetch(url, {
      method: "POST",
      headers: Object.assign({ "Content-Type": "application/json", "Accept": "application/json" }, token ? { "X-CSRF-TOKEN": token.content } : {}),
      body: JSON.stringify(body)
    });
    let json = {}; try { json = await res.json(); } catch (e) {}
    if (!res.ok || json.success === false) {
      const err = new Error(json.message || (res.status === 429 ? "Too many attempts. Please wait a minute and try again." : "Something went wrong. Please try again."));
      err.errors = json.errors || null;
      throw err;
    }
    return json;
  };
  const wait = ms => new Promise(r => setTimeout(r, ms));
  const loading = (btn, on, text) => {
    btn.classList.toggle("loading", on);
    if (text) btn.querySelector("span").textContent = text;
  };

  const goStep = n => {
    overlay.querySelectorAll(".rd-step").forEach(s => s.classList.toggle("active", +s.dataset.step === n));
    overlay.querySelectorAll(".rd-stepper li").forEach(li => {
      const s = +li.dataset.s;
      li.classList.toggle("active", s === n);
      li.classList.toggle("done", s < n);
    });
    const first = $(`.rd-step[data-step="${n}"] input, .rd-step[data-step="${n}"] button.rd-btn`);
    if (first) setTimeout(() => first.focus(), 80);
  };

  /* ---------- open / close ---------- */
  const open = () => {
    lastFocus = document.activeElement;
    overlay.classList.add("open");
    fab.classList.add("is-hidden");
    bubble.classList.remove("show");
    document.documentElement.style.overflow = "hidden";
    setTimeout(() => { const f = $(".rd-step.active input, .rd-step.active select"); if (f) f.focus(); }, 300);
  };
  const close = () => {
    overlay.classList.remove("open");
    fab.classList.remove("is-hidden");
    document.documentElement.style.overflow = "";
    if (lastFocus) lastFocus.focus();
    // after finishing, the next open starts fresh
    if ($('.rd-step[data-step="3"]').classList.contains("active")) setTimeout(reset, 400);
  };
  const reset = () => {
    $("#rd-form").reset(); requestToken = "";
    overlay.querySelectorAll("[data-count-for]").forEach(c => c.textContent = "0/" + ($("#" + c.dataset.countFor).maxLength || 500));
    overlay.querySelectorAll(".rd-field").forEach(f => f.classList.remove("invalid"));
    loading($("#rd-send"), false, "Get OTP & Verify");
    loading($("#rd-verify"), false, "Verify");
    clearOtp(); goStep(1);
  };

  fab.addEventListener("click", open);
  $(".rd-close").addEventListener("click", close);
  $("#rd-finish").addEventListener("click", close);
  overlay.addEventListener("mousedown", e => { if (e.target === overlay) close(); });
  document.addEventListener("keydown", e => {
    if (!overlay.classList.contains("open")) return;
    if (e.key === "Escape") close();
    if (e.key === "Tab") { // keep focus inside the popup
      const f = [...modal.querySelectorAll("button, input, textarea, select, a[href]")].filter(el => !el.disabled && el.offsetParent !== null);
      if (!f.length) return;
      if (e.shiftKey && document.activeElement === f[0]) { e.preventDefault(); f[f.length - 1].focus(); }
      else if (!e.shiftKey && document.activeElement === f[f.length - 1]) { e.preventDefault(); f[0].focus(); }
    }
  });
  // any element with data-demo-open also opens the popup (e.g. a link in the header)
  document.addEventListener("click", e => { const t = e.target.closest("[data-demo-open]"); if (t) { e.preventDefault(); open(); } });
  // links from other pages: index.html#request-demo opens the popup on arrival
  const fromHash = () => { if (location.hash === "#request-demo") { open(); history.replaceState(null, "", location.pathname + location.search); } };
  fromHash(); addEventListener("hashchange", fromHash);

  /* ---------- attention: teaser bubble + periodic nudge ---------- */
  if (CONFIG.teaserDelay && !reduce) {
    let dismissed = false; try { dismissed = sessionStorage.getItem("rd-bubble") === "x"; } catch (e) {}
    if (!dismissed) setTimeout(() => { if (!overlay.classList.contains("open")) bubble.classList.add("show"); }, CONFIG.teaserDelay);
    bubble.addEventListener("click", e => {
      bubble.classList.remove("show");
      try { sessionStorage.setItem("rd-bubble", "x"); } catch (err) {}
      if (!e.target.closest(".rd-x")) open();
    });
    setInterval(() => {
      if (overlay.classList.contains("open")) return;
      fab.classList.remove("nudge"); void fab.offsetWidth; fab.classList.add("nudge");
    }, 9000);
    // show the label briefly once, so people know what the badge is
    setTimeout(() => { fab.classList.add("peek"); setTimeout(() => fab.classList.remove("peek"), 3200); }, 2500);
  }

  /* ---------- step 1: validation + send OTP ---------- */
  const mobileIn = $("#rd-f-mobile");
  if (mobileIn) mobileIn.addEventListener("input", () => { mobileIn.value = mobileIn.value.replace(/\D/g, "").slice(0, 10); });
  overlay.querySelectorAll("[data-count-for]").forEach(c => { const t = $("#" + c.dataset.countFor); t.addEventListener("input", () => { c.textContent = t.value.length + "/" + t.maxLength; }); });
  overlay.querySelectorAll("#rd-form input, #rd-form textarea, #rd-form select").forEach(i => i.addEventListener("input", () => i.closest(".rd-field").classList.remove("invalid")));
  const fieldEl = key => $("#rd-f-" + key);
  const markServerErrors = errors => {
    let first = null;
    Object.keys(errors || {}).forEach(key => {
      const box = overlay.querySelector(`.rd-field[data-key="${CSS.escape(key)}"]`);
      if (!box) return;
      box.classList.add("invalid"); $(".err", box).textContent = errors[key][0];
      if (!first) first = fieldEl(key);
    });
    if (first) first.focus();
    return !!first;
  };

  $("#rd-form").addEventListener("submit", async e => {
    e.preventDefault();
    let firstBad = null;
    CONFIG.fields.forEach(f => {
      const el = fieldEl(f.key); if (!el) return;
      const ok = isValid(f, el.value);
      el.closest(".rd-field").classList.toggle("invalid", !ok);
      if (!ok && !firstBad) firstBad = el;
    });
    if (firstBad) { firstBad.focus(); return; }

    CONFIG.fields.forEach(f => { const el = fieldEl(f.key); if (el) data[f.key] = el.value.trim(); });
    data.source_page = location.pathname;

    const btn = $("#rd-send");
    loading(btn, true, "Sending OTP…");
    try {
      if (demoMode) await wait(900);
      else { const res = await post(CONFIG.sendOtpUrl, Object.assign({ token: requestToken }, data)); requestToken = res.token || requestToken; }
      $("#rd-target").textContent = CONFIG.otpChannel === "email" ? data.email : "+91 " + String(data.mobile || "").replace(/(\d{2})\d{6}(\d{2})/, "$1••••••$2");
      $("#rd-demo-hint").hidden = !demoMode;
      clearOtp(); goStep(2); startResend();
    } catch (err) {
      if (!markServerErrors(err.errors)) alertField(btn, err.message);
    } finally {
      loading(btn, false, "Get OTP & Verify");
    }
  });
  const alertField = (btn, msg) => { btn.insertAdjacentHTML("afterend", `<div class="rd-otp-err" style="margin-top:10px">${esc(msg)}</div>`); setTimeout(() => { const n = btn.nextElementSibling; if (n && n.classList.contains("rd-otp-err")) n.remove(); }, 4000); };
  $("#rd-edit").addEventListener("click", () => goStep(1));

  /* ---------- step 2: 6 OTP boxes ---------- */
  const otpWrap = $("#rd-otp");
  otpWrap.innerHTML = Array.from({ length: CONFIG.otpLength }, (_, i) =>
    `<input type="text" inputmode="numeric" maxlength="1" aria-label="Digit ${i + 1}" ${i === 0 ? 'autocomplete="one-time-code"' : 'autocomplete="off"'}>`).join("");
  const boxes = [...otpWrap.querySelectorAll("input")];
  const code = () => boxes.map(b => b.value).join("");
  const paint = () => {
    boxes.forEach(b => b.classList.toggle("filled", !!b.value));
    otpWrap.classList.toggle("complete", code().length === CONFIG.otpLength);
    otpWrap.classList.remove("invalid"); $("#rd-otp-err").textContent = "";
  };
  const fill = (from, digits) => { digits.split("").forEach((d, k) => { if (boxes[from + k]) boxes[from + k].value = d; }); paint(); const next = boxes[Math.min(from + digits.length, boxes.length - 1)]; next.focus(); };
  function clearOtp() { boxes.forEach(b => b.value = ""); paint(); }

  boxes.forEach((b, i) => {
    b.addEventListener("input", () => {
      const v = b.value.replace(/\D/g, "");
      if (v.length > 1) { b.value = ""; fill(i, v.slice(0, CONFIG.otpLength - i)); return; } // autofill / fast typing
      b.value = v; paint();
      if (v && boxes[i + 1]) boxes[i + 1].focus();
    });
    b.addEventListener("keydown", e => {
      if (e.key === "Backspace" && !b.value && boxes[i - 1]) { boxes[i - 1].value = ""; boxes[i - 1].focus(); paint(); e.preventDefault(); }
      if (e.key === "ArrowLeft" && boxes[i - 1]) boxes[i - 1].focus();
      if (e.key === "ArrowRight" && boxes[i + 1]) boxes[i + 1].focus();
    });
    b.addEventListener("paste", e => {
      e.preventDefault();
      const v = (e.clipboardData || window.clipboardData).getData("text").replace(/\D/g, "");
      if (v) fill(i, v.slice(0, CONFIG.otpLength - i));
    });
    b.addEventListener("focus", () => b.select());
  });

  $("#rd-otp-form").addEventListener("submit", async e => {
    e.preventDefault();
    const otp = code();
    if (otp.length !== CONFIG.otpLength) { otpError("Please enter all " + CONFIG.otpLength + " digits"); return; }
    const btn = $("#rd-verify");
    loading(btn, true, "Verifying…");
    try {
      if (demoMode) await wait(900);
      else await post(CONFIG.verifyOtpUrl, { token: requestToken, otp });
      stopResend(); success();
    } catch (err) {
      otpError(err.message || "Invalid code. Please try again.");
    } finally {
      loading(btn, false, "Verify");
    }
  });
  const otpError = msg => {
    otpWrap.classList.remove("invalid"); void otpWrap.offsetWidth; otpWrap.classList.add("invalid");
    $("#rd-otp-err").textContent = msg;
    const firstEmpty = boxes.find(b => !b.value) || boxes[0]; firstEmpty.focus();
  };

  /* resend countdown */
  const resendBtn = $("#rd-resend"), timerEl = $("#rd-timer");
  function startResend() {
    stopResend();
    let s = CONFIG.resendSeconds;
    resendBtn.disabled = true; timerEl.textContent = `(${s}s)`;
    resendTimer = setInterval(() => {
      s--; timerEl.textContent = s > 0 ? `(${s}s)` : "";
      if (s <= 0) { stopResend(); resendBtn.disabled = false; }
    }, 1000);
  }
  function stopResend() { clearInterval(resendTimer); timerEl.textContent = ""; }
  resendBtn.addEventListener("click", async () => {
    resendBtn.disabled = true;
    try {
      if (!demoMode) { const res = await post(CONFIG.sendOtpUrl, Object.assign({ token: requestToken }, data)); requestToken = res.token || requestToken; }
      clearOtp(); boxes[0].focus();
      $("#rd-otp-err").style.color = "#17a673"; $("#rd-otp-err").textContent = "A new code has been sent.";
      setTimeout(() => { $("#rd-otp-err").style.color = ""; }, 3000);
      startResend();
    } catch (err) { otpError(err.message); resendBtn.disabled = false; }
  });

  /* ---------- step 3: thank you ---------- */
  function success() {
    $("#rd-first").textContent = String(data.name || "").replace(/^dr\.?\s*/i, "Dr. ").split(" ").slice(0, 2).join(" ");
    $("#rd-sum-mobile").textContent = data.mobile ? "+91 " + data.mobile : "";
    $("#rd-sum-email").textContent = data.email;
    goStep(3);
    if (!reduce) confetti();
  }
  function confetti() {
    const box = $("#rd-confetti"), colors = ["#ffc93c", "#8fd3ff", "#2c6ca3", "#17a673", "#0a2557"];
    box.innerHTML = Array.from({ length: 60 }, () => {
      const left = Math.random() * 100, delay = Math.random() * .6, dur = 1.6 + Math.random() * 1.4, c = colors[Math.random() * colors.length | 0];
      return `<i style="left:${left}%;background:${c};animation-duration:${dur}s;animation-delay:${delay}s;transform:rotate(${Math.random() * 360}deg)"></i>`;
    }).join("");
    setTimeout(() => box.innerHTML = "", 3500);
  }
})();