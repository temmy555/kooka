/* ============================================================
   KOOKA Residence — Booking with multi-item CART
   (kamar + layanan/tur sekaligus) + Xendit checkout (simulasi)
   ============================================================ */

const TAX_RATE = 0.11;
let LINE_SEQ = 1;

const state = {
  category: "stay",   // tab yang sedang dibuka
  itemId: null,       // item yang sedang dikonfigurasi
  // jadwal kerja (untuk item yang sedang dikonfigurasi)
  checkin: null, checkout: null, guests: 2,
  date: null, time: null, hours: 1, days: 1, participants: 1,
  // keranjang & pembayaran
  cart: [],
  paymentMethod: null,
};

const todayISO = () => new Date().toISOString().slice(0, 10);
const iso = (d) => d.toISOString().slice(0, 10);
function getItem() { return getItemById(state.itemId); }

function nights() {
  if (!state.checkin || !state.checkout) return 0;
  const diff = Math.round((new Date(state.checkout) - new Date(state.checkin)) / 86400000);
  return diff > 0 ? diff : 0;
}
function unitWord(unit) {
  return { night: t("u.night"), hour: t("u.hour"), day: t("u.day"), session: t("u.person") }[unit] || "";
}

/* qty untuk item yang sedang dikonfigurasi */
function currentQty(item) {
  if (!item) return 0;
  switch (item.unit) {
    case "night": return nights();
    case "hour": return state.hours || 0;
    case "day": return state.days || 0;
    case "session": return state.participants || 0;
  }
  return 0;
}

/* ---------- Catalog ---------- */
function renderCatalog() {
  const wrap = document.getElementById("catalog");
  if (!wrap) return;
  const list = state.category === "stay" ? ROOMS : SERVICES;
  wrap.innerHTML = list.map((it) => {
    const meta = it.category === "stay"
      ? `👤 ${it.guests} ${t("rooms.guests")} · 🛏️ ${it.beds} ${t("rooms.bed")}`
      : `⏱️ ${t("unit." + it.unit)} · 👥 ${t("svc.upto")} ${it.capacity}`;
    return `
    <label class="room-pick ${state.itemId === it.id ? "selected" : ""}" data-item="${it.id}">
      <img src="${it.img}" alt="${t(it.nameKey)}" loading="lazy" />
      <div class="room-pick__info"><h4>${t(it.nameKey)}</h4><p>${meta}</p></div>
      <div class="room-pick__price"><b>${formatIDR(it.price)}</b><small>${priceSuffix(it.unit)}</small></div>
    </label>`;
  }).join("");
  wrap.querySelectorAll(".room-pick").forEach((el) => {
    el.addEventListener("click", () => {
      state.itemId = el.dataset.item;
      renderCatalog(); renderSchedule(); updateAddState();
    });
  });
}

/* ---------- Schedule fields ---------- */
function opts(from, to, current, labelFn) {
  let s = "";
  for (let i = from; i <= to; i++) s += `<option value="${i}" ${current === i ? "selected" : ""}>${labelFn(i)}</option>`;
  return s;
}
function renderSchedule() {
  const wrap = document.getElementById("scheduleFields");
  if (!wrap) return;
  const item = getItem();
  if (!item) { wrap.innerHTML = `<p style="color:var(--muted);font-size:.92rem">${t("bk.cartempty")}</p>`; return; }

  const maxGuests = item.guests || item.capacity || 4;
  const maxPart = item.capacity || 10;

  if (item.unit === "night") {
    wrap.innerHTML = `
      <div class="sched-grid">
        <div class="field"><label data-i18n="bk.checkin">Check-in</label><input type="date" id="s-checkin" min="${todayISO()}" value="${state.checkin || ""}"></div>
        <div class="field"><label data-i18n="bk.checkout">Check-out</label><input type="date" id="s-checkout" value="${state.checkout || ""}"></div>
        <div class="field full"><label data-i18n="bk.guests">Jumlah Tamu</label><select id="s-guests">${opts(1, maxGuests, +state.guests, (i) => i + " " + t("u.person"))}</select></div>
      </div>`;
  } else if (item.unit === "hour") {
    wrap.innerHTML = `
      <div class="sched-note">⏱️ <span data-i18n="bk.hint_hour"></span></div>
      <div class="sched-grid">
        <div class="field"><label data-i18n="bk.date">Tanggal</label><input type="date" id="s-date" min="${todayISO()}" value="${state.date || ""}"></div>
        <div class="field"><label data-i18n="bk.starttime">Jam Mulai</label><input type="time" id="s-time" value="${state.time || ""}"></div>
        <div class="field"><label data-i18n="bk.duration">Durasi</label><select id="s-hours">${opts(1, 8, +state.hours, (i) => i + " " + t("u.hour"))}</select></div>
        <div class="field"><label data-i18n="bk.participants">Jumlah Peserta</label><select id="s-part">${opts(1, maxPart, +state.participants, (i) => i + " " + t("u.person"))}</select></div>
      </div>`;
  } else if (item.unit === "day") {
    wrap.innerHTML = `
      <div class="sched-grid">
        <div class="field"><label data-i18n="bk.date">Tanggal Mulai</label><input type="date" id="s-date" min="${todayISO()}" value="${state.date || ""}"></div>
        <div class="field"><label data-i18n="bk.numdays">Jumlah Hari</label><select id="s-days">${opts(1, 14, +state.days, (i) => i + " " + t("u.day"))}</select></div>
        <div class="field full"><label data-i18n="bk.participants">Jumlah Peserta</label><select id="s-part">${opts(1, maxPart, +state.participants, (i) => i + " " + t("u.person"))}</select></div>
      </div>`;
  } else if (item.unit === "session") {
    const dur = item.duration ? `${t("bk.fixeddur")} ${item.duration} ${t("u.hour")}` : "";
    wrap.innerHTML = `
      <div class="sched-note">⏱️ <span>${dur}</span></div>
      <div class="sched-grid">
        <div class="field"><label data-i18n="bk.date">Tanggal</label><input type="date" id="s-date" min="${todayISO()}" value="${state.date || ""}"></div>
        <div class="field"><label data-i18n="bk.starttime">Jam Mulai</label><input type="time" id="s-time" value="${state.time || ""}"></div>
        <div class="field full"><label data-i18n="bk.participants">Jumlah Peserta</label><select id="s-part">${opts(1, maxPart, +state.participants, (i) => i + " " + t("u.person"))}</select></div>
      </div>`;
  }
  wrap.querySelectorAll("[data-i18n]").forEach((el) => (el.textContent = t(el.getAttribute("data-i18n"))));
  bindScheduleInputs();
}

function bindScheduleInputs() {
  const ci = document.getElementById("s-checkin");
  const co = document.getElementById("s-checkout");
  if (ci && co) {
    const syncCoMin = () => { if (ci.value) co.min = iso(new Date(new Date(ci.value).getTime() + 86400000)); };
    syncCoMin();
    ci.addEventListener("change", () => {
      state.checkin = ci.value; syncCoMin();
      if (co.value && new Date(co.value) <= new Date(ci.value)) { co.value = ""; state.checkout = ""; }
      updateAddState();
    });
    co.addEventListener("change", () => { state.checkout = co.value; updateAddState(); });
  }
  const g = document.getElementById("s-guests"); if (g) g.addEventListener("change", () => { state.guests = +g.value; });
  const d = document.getElementById("s-date"); if (d) d.addEventListener("change", () => { state.date = d.value; updateAddState(); });
  const tm = document.getElementById("s-time"); if (tm) tm.addEventListener("change", () => { state.time = tm.value; updateAddState(); });
  const h = document.getElementById("s-hours"); if (h) { state.hours = +h.value; h.addEventListener("change", () => { state.hours = +h.value; }); }
  const dd = document.getElementById("s-days"); if (dd) { state.days = +dd.value; dd.addEventListener("change", () => { state.days = +dd.value; }); }
  const p = document.getElementById("s-part"); if (p) { state.participants = +p.value; p.addEventListener("change", () => { state.participants = +p.value; }); }
}

/* ---------- Add to cart ---------- */
function validateCurrent() {
  const item = getItem();
  if (!item) return t("bk.cartempty");
  if (item.unit === "night" && nights() <= 0) return t("bk.filldates");
  if ((item.unit === "hour" || item.unit === "session") && (!state.date || !state.time)) return t("bk.filltime");
  if (item.unit === "day" && !state.date) return t("bk.filldate");
  return null;
}

function addToCart() {
  clearError("panel-1");
  const item = getItem();
  const err = validateCurrent();
  if (err) { showError("panel-1", err); return false; }

  const q = currentQty(item);
  const fields = {};
  if (item.unit === "night") { fields.checkin = state.checkin; fields.checkout = state.checkout; fields.guests = state.guests; }
  else if (item.unit === "hour") { fields.date = state.date; fields.time = state.time; fields.hours = state.hours; fields.participants = state.participants; }
  else if (item.unit === "day") { fields.date = state.date; fields.days = state.days; fields.participants = state.participants; }
  else if (item.unit === "session") { fields.date = state.date; fields.time = state.time; fields.participants = state.participants; }

  state.cart.push({ lineId: LINE_SEQ++, itemId: item.id, unit: item.unit, qty: q, price: item.price, subtotal: item.price * q, fields });

  // reset working selection untuk item berikutnya
  state.itemId = null;
  state.checkin = state.checkout = state.date = state.time = null;
  state.guests = 2; state.hours = 1; state.days = 1; state.participants = 1;

  renderCatalog(); renderSchedule(); updateAddState(); renderCart();
  return true;
}

function removeLine(lineId) {
  state.cart = state.cart.filter((l) => l.lineId !== lineId);
  renderCart();
}

/* ---------- Summary / cart ---------- */
function fmtDate(s) {
  if (!s) return "—";
  return new Date(s).toLocaleDateString(currentLang === "id" ? "id-ID" : "en-US", { day: "numeric", month: "short", year: "numeric" });
}
function lineScheduleText(line) {
  const f = line.fields;
  if (line.unit === "night") return `${fmtDate(f.checkin)} → ${fmtDate(f.checkout)} · ${f.guests} ${t("u.person")} · ${line.qty} ${t("u.night")}`;
  if (line.unit === "hour") return `${fmtDate(f.date)} ${f.time} · ${f.hours} ${t("u.hour")} · ${f.participants} ${t("u.person")}`;
  if (line.unit === "day") return `${fmtDate(f.date)} · ${f.days} ${t("u.day")} · ${f.participants} ${t("u.person")}`;
  if (line.unit === "session") return `${fmtDate(f.date)} ${f.time} · ${f.participants} ${t("u.person")}`;
  return "";
}
function cartTotals() {
  const subtotal = state.cart.reduce((s, l) => s + l.subtotal, 0);
  const tax = Math.round(subtotal * TAX_RATE);
  return { subtotal, tax, total: subtotal + tax };
}
function row(label, value) {
  return `<div class="summary__row"><span>${label}</span><span>${value}</span></div>`;
}
function renderCart() {
  const rows = document.getElementById("sumRows");
  const { subtotal, tax, total } = cartTotals();

  if (!state.cart.length) {
    rows.innerHTML = `<p class="cart-empty">${t("bk.cartempty")}</p>`;
  } else {
    let html = state.cart.map((l) => {
      const it = getItemById(l.itemId);
      return `
      <div class="cart-line">
        <img src="${it.img}" alt="${t(it.nameKey)}" />
        <div class="cart-line__info">
          <h5>${t(it.nameKey)}</h5>
          <p>${lineScheduleText(l)}</p>
          <p>${formatIDR(l.price)} × ${l.qty} ${unitWord(l.unit)}</p>
        </div>
        <div class="cart-line__right">
          <b>${formatIDR(l.subtotal)}</b>
          <button class="cart-line__remove" data-remove="${l.lineId}">✕ ${t("bk.remove")}</button>
        </div>
      </div>`;
    }).join("");
    html += `<div style="margin-top:10px">${row(t("bk.subtotal"), formatIDR(subtotal))}${row(t("bk.tax"), formatIDR(tax))}</div>`;
    rows.innerHTML = html;
    rows.querySelectorAll("[data-remove]").forEach((b) =>
      b.addEventListener("click", () => removeLine(+b.dataset.remove))
    );
  }

  document.getElementById("sum-total").textContent = formatIDR(total);
  const pa = document.getElementById("payAmount"); if (pa) pa.textContent = formatIDR(total);
  const qa = document.getElementById("qrisAmount"); if (qa) qa.textContent = formatIDR(total);
}

/* enable/disable Add button hint */
function updateAddState() {
  const btn = document.getElementById("addToCart");
  if (!btn) return;
  btn.disabled = !state.itemId;
  btn.style.opacity = state.itemId ? "1" : ".5";
}

/* ---------- Tabs ---------- */
function setTab(cat) {
  state.category = cat;
  state.itemId = null;
  document.querySelectorAll("#bkTabs button").forEach((b) => b.classList.toggle("active", b.dataset.cat === cat));
  const heading = document.getElementById("catalogHeading");
  heading.setAttribute("data-i18n", cat === "stay" ? "bk.pickroom" : "bk.pickservice");
  heading.textContent = t(cat === "stay" ? "bk.pickroom" : "bk.pickservice");
  renderCatalog(); renderSchedule(); updateAddState();
}

/* ---------- Steps ---------- */
function showPanel(id) {
  document.querySelectorAll(".panel").forEach((p) => p.classList.add("hidden"));
  document.getElementById(id).classList.remove("hidden");
}
function setStepIndicator(step) {
  [1, 2, 3].forEach((i) => {
    const ind = document.getElementById("ind-" + i);
    ind.classList.toggle("active", i === step);
    ind.classList.toggle("done", i < step);
  });
}
function showError(panelId, msg) { const p = document.querySelector(`#${panelId} .err`); if (p) { p.textContent = msg; p.style.display = "block"; } }
function clearError(panelId) { const p = document.querySelector(`#${panelId} .err`); if (p) p.style.display = "none"; }

function goToStep2() {
  clearError("panel-1");
  // jika ada item terkonfigurasi tapi belum ditambahkan, tambahkan dulu
  if (state.itemId) { if (!addToCart()) return; }
  if (!state.cart.length) { showError("panel-1", t("bk.needitem")); return; }
  showPanel("panel-2"); setStepIndicator(2); window.scrollTo({ top: 0, behavior: "smooth" });
}
function validateStep2() {
  clearError("panel-2");
  const name = document.getElementById("g-name").value.trim();
  const email = document.getElementById("g-email").value.trim();
  const phone = document.getElementById("g-phone").value.trim();
  if (!name || !email || !phone) { showError("panel-2", t("bk.fillguest")); return false; }
  return true;
}

/* ---------- Init ---------- */
document.addEventListener("DOMContentLoaded", () => {
  document.querySelectorAll("#bkTabs button").forEach((b) => b.addEventListener("click", () => setTab(b.dataset.cat)));

  // preselect dari ?item=
  const preset = new URLSearchParams(location.search).get("item");
  const presetItem = preset && getItemById(preset);
  if (presetItem) {
    state.category = presetItem.category;
    state.itemId = presetItem.id;
    document.querySelectorAll("#bkTabs button").forEach((b) => b.classList.toggle("active", b.dataset.cat === state.category));
    const heading = document.getElementById("catalogHeading");
    heading.setAttribute("data-i18n", state.category === "stay" ? "bk.pickroom" : "bk.pickservice");
  }

  renderCatalog(); renderSchedule(); updateAddState(); renderCart();

  document.getElementById("addToCart").addEventListener("click", addToCart);

  document.querySelectorAll("[data-next]").forEach((btn) => {
    btn.addEventListener("click", () => {
      const next = parseInt(btn.dataset.next, 10);
      if (next === 2) { goToStep2(); return; }
      if (next === 3) { if (!validateStep2()) return; showPanel("panel-3"); setStepIndicator(3); window.scrollTo({ top: 0, behavior: "smooth" }); }
    });
  });
  document.querySelectorAll("[data-back]").forEach((btn) => {
    btn.addEventListener("click", () => { const back = parseInt(btn.dataset.back, 10); showPanel("panel-" + back); setStepIndicator(back); });
  });

  document.querySelectorAll(".pay-method").forEach((el) => {
    el.addEventListener("click", () => {
      document.querySelectorAll(".pay-method").forEach((m) => m.classList.remove("selected"));
      el.classList.add("selected");
      el.querySelector("input").checked = true;
      state.paymentMethod = el.querySelector("input").value;
      clearError("panel-3");
    });
  });

  document.getElementById("payBtn").addEventListener("click", () => {
    clearError("panel-3");
    if (!state.paymentMethod) { showError("panel-3", t("bk.selectpay")); return; }
    showPanel("panel-processing");
    setTimeout(() => { if (state.paymentMethod === "qris") showPanel("panel-qris"); else completePayment(); }, 1600);
  });
  const simBtn = document.getElementById("simulateBtn");
  if (simBtn) simBtn.addEventListener("click", () => { showPanel("panel-processing"); setTimeout(completePayment, 1200); });
});

function saveBooking(code) {
  const totals = cartTotals();
  const val = (id) => { const el = document.getElementById(id); return el ? el.value.trim() : ""; };
  const booking = {
    code, createdAt: Date.now(), status: "confirmed",
    guest: { name: val("g-name"), email: val("g-email").toLowerCase(), phone: val("g-phone"), note: val("g-note") },
    paymentMethod: state.paymentMethod,
    items: state.cart.map((l) => ({ itemId: l.itemId, unit: l.unit, qty: l.qty, price: l.price, subtotal: l.subtotal, fields: l.fields })),
    subtotal: totals.subtotal, tax: totals.tax, total: totals.total,
  };
  try {
    const all = JSON.parse(localStorage.getItem("kooka_bookings") || "{}");
    all[code] = booking;
    localStorage.setItem("kooka_bookings", JSON.stringify(all));
  } catch (e) {}
}

function completePayment() {
  const code = "KOOKA-" + Math.random().toString(36).slice(2, 7).toUpperCase();
  saveBooking(code);
  document.getElementById("bookingCode").textContent = code;
  const link = document.getElementById("manageLink");
  if (link) link.href = "manage.html?code=" + encodeURIComponent(code);
  showPanel("panel-success"); setStepIndicator(4); window.scrollTo({ top: 0, behavior: "smooth" });
}

/* re-render on language change */
document.addEventListener("langchange", () => { renderCatalog(); renderSchedule(); updateAddState(); renderCart(); });
