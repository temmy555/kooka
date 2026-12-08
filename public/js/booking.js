/* ============================================================
   KOOKA Residence — Booking (situs publik, terhubung ke backend nyata)

   Beda dari prototipe statis (booking.html/js/booking.js di root repo,
   sengaja dibiarkan sebagai referensi historis — sama seperti home.html/
   menu.html tidak dihapus setelah Tahap 3):
   - Katalog (ROOMS/SERVICES) diinjeksi dari DB lewat resources/views/
     booking.blade.php (BookingPageController), BUKAN array hardcode.
   - Step 3 TIDAK lagi memilih metode pembayaran & mensimulasikan QRIS/
     sukses di sisi klien — itu semua sekarang ditangani oleh halaman
     checkout Xendit sungguhan. Step 3 di sini hanya "Tinjau & Bayar":
     klik Bayar -> POST /api/v1/bookings -> redirect browser ke invoice_url
     yang dikembalikan Xendit (IMPLEMENTATION-PLAN.md Tahap 5, API-CONTRACT.md §3).
   - Tidak ada lagi localStorage/kode booking acak di klien — booking_code
     dibuat server (BookingCodeGenerator) dan dikirim via email konfirmasi
     (BookingConfirmed notification) setelah webhook invoice.paid diterima.

   Fungsi global yang DIPAKAI ULANG dari file lain (dimuat lebih dulu oleh
   layouts/app.blade.php): t()/L()/currentLang (i18n.js), formatIDR()/
   RATES/FX_MARKUP/currentCurrency (currency.js), mediaOrPlaceholder()/
   priceSuffix() (rooms.js). TIDAK didefinisikan ulang di sini.
   ============================================================ */

const TAX_RATE = 0.11; // Estimasi tampilan SAJA — server (BookingService::TAX_RATE) yang otoritatif.
const BOOKING_API_URL = "/api/v1/bookings";
let LINE_SEQ = 1;

const ROOMS_CAT = window.ROOMS || [];
const SERVICES_CAT = window.SERVICES || [];

const state = {
  category: "stay",        // tab yang sedang dibuka: "stay" | "service"
  itemType: null,          // "room" | "service" — item yang sedang dikonfigurasi
  itemId: null,            // id numerik dari DB
  checkin: null, checkout: null, guests: 2,
  date: null, time: null, hours: 1, days: 1, participants: 1,
  cart: [],
  submitting: false,
};

const todayISO = () => new Date().toISOString().slice(0, 10);
const iso = (d) => d.toISOString().slice(0, 10);

/* ---------- Lookup katalog (BUKAN getItemById(id) global di rooms.js —
   itu mencari lintas ROOMS+SERVICES dengan id mentah, dan room id vs
   service id adalah dua sequence berbeda di DB sehingga BISA bentrok,
   mis. room id=3 dan service id=3 sama-sama ada. Di sini selalu dicari
   per-tipe supaya tidak ambigu.) ---------- */
function catalogFor(type) { return type === "room" ? ROOMS_CAT : SERVICES_CAT; }
function findItem(type, id) {
  if (!type || id == null) return null;
  return catalogFor(type).find((x) => String(x.id) === String(id)) || null;
}
function getItem() { return findItem(state.itemType, state.itemId); }

function nights() {
  if (!state.checkin || !state.checkout) return 0;
  const diff = Math.round((new Date(state.checkout) - new Date(state.checkin)) / 86400000);
  return diff > 0 ? diff : 0;
}
function unitWord(unit) {
  return { night: t("u.night"), hour: t("u.hour"), day: t("u.day"), session: t("u.person") }[unit] || "";
}

/* qty untuk item yang sedang dikonfigurasi. PENTING: angka ini dikirim
   APA ADANYA sebagai `items[].qty` ke POST /api/v1/bookings dan dipakai
   server untuk DUA hal sekaligus — pengali harga (BookingService::
   priceItems(): subtotal_idr = price_idr * qty untuk service) DAN
   pengurang kapasitas (AvailabilityService::lockAndIncrement()). Supaya
   total yang tampil di sini SAMA PERSIS dengan yang dihitung ulang
   server, qty harus persis mengikuti definisi harga masing-masing unit:
   per malam -> jumlah malam (room, dihitung server dari checkin/checkout,
   qty room itu sendiri dikirim tetap 1 unit kamar); per jam -> jumlah
   jam; per hari -> jumlah hari; per sesi -> jumlah peserta. */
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
  const type = state.category === "stay" ? "room" : "service";
  const list = catalogFor(type);
  wrap.innerHTML = list.map((it) => {
    const meta = type === "room"
      ? `👤 ${it.guests} ${t("rooms.guests")} · 🛏️ ${it.beds} ${t("rooms.bed")}`
      : `⏱️ ${t("unit." + it.unit)} · 👥 ${t("svc.upto")} ${it.capacity}`;
    const selected = state.itemType === type && String(state.itemId) === String(it.id);
    return `
    <label class="room-pick ${selected ? "selected" : ""}" data-item="${it.id}">
      ${mediaOrPlaceholder(it.img)}
      <div class="room-pick__info"><h4>${L(it.name)}</h4><p>${meta}</p></div>
      <div class="room-pick__price"><b>${formatIDR(it.price)}</b><small>${priceSuffix(it.unit)}</small></div>
    </label>`;
  }).join("");
  wrap.querySelectorAll(".room-pick").forEach((el) => {
    el.addEventListener("click", () => {
      state.itemType = type;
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

  // input type="text" (BUKAN type="date"/"time") SENGAJA — flatpickr
  // mengambil alih tampilan & interaksi field ini sepenuhnya (lihat
  // bindScheduleInputs()); membiarkan type="date" akan memunculkan DUA
  // popup kalender sekaligus (punya browser + punya flatpickr) di beberapa
  // browser/OS. Nilai awal (value="...") tetap dalam format ISO Y-m-d/H:i,
  // diparse otomatis oleh flatpickr sesuai `dateFormat` di config-nya.
  if (item.unit === "night") {
    wrap.innerHTML = `
      <div class="sched-grid">
        <div class="field"><label data-i18n="bk.checkin">Check-in</label><input type="text" id="s-checkin" value="${state.checkin || ""}" autocomplete="off"></div>
        <div class="field"><label data-i18n="bk.checkout">Check-out</label><input type="text" id="s-checkout" value="${state.checkout || ""}" autocomplete="off"></div>
        <div class="field full"><label data-i18n="bk.guests">Jumlah Tamu</label><select id="s-guests">${opts(1, maxGuests, +state.guests, (i) => i + " " + t("u.person"))}</select></div>
      </div>`;
  } else if (item.unit === "hour") {
    wrap.innerHTML = `
      <div class="sched-note">⏱️ <span data-i18n="bk.hint_hour"></span></div>
      <div class="sched-grid">
        <div class="field"><label data-i18n="bk.date">Tanggal</label><input type="text" id="s-date" value="${state.date || ""}" autocomplete="off"></div>
        <div class="field"><label data-i18n="bk.starttime">Jam Mulai</label><input type="text" id="s-time" value="${state.time || ""}" autocomplete="off"></div>
        <div class="field"><label data-i18n="bk.duration">Durasi</label><select id="s-hours">${opts(1, 8, +state.hours, (i) => i + " " + t("u.hour"))}</select></div>
        <div class="field"><label data-i18n="bk.participants">Jumlah Peserta</label><select id="s-part">${opts(1, maxPart, +state.participants, (i) => i + " " + t("u.person"))}</select></div>
      </div>`;
  } else if (item.unit === "day") {
    wrap.innerHTML = `
      <div class="sched-grid">
        <div class="field"><label data-i18n="bk.date">Tanggal Mulai</label><input type="text" id="s-date" value="${state.date || ""}" autocomplete="off"></div>
        <div class="field"><label data-i18n="bk.numdays">Jumlah Hari</label><select id="s-days">${opts(1, 14, +state.days, (i) => i + " " + t("u.day"))}</select></div>
        <div class="field full"><label data-i18n="bk.participants">Jumlah Peserta</label><select id="s-part">${opts(1, maxPart, +state.participants, (i) => i + " " + t("u.person"))}</select></div>
      </div>`;
  } else if (item.unit === "session") {
    const dur = item.duration ? `${t("bk.fixeddur")} ${item.duration} ${t("u.hour")}` : "";
    wrap.innerHTML = `
      <div class="sched-note">⏱️ <span>${dur}</span></div>
      <div class="sched-grid">
        <div class="field"><label data-i18n="bk.date">Tanggal</label><input type="text" id="s-date" value="${state.date || ""}" autocomplete="off"></div>
        <div class="field"><label data-i18n="bk.starttime">Jam Mulai</label><input type="text" id="s-time" value="${state.time || ""}" autocomplete="off"></div>
        <div class="field full"><label data-i18n="bk.participants">Jumlah Peserta</label><select id="s-part">${opts(1, maxPart, +state.participants, (i) => i + " " + t("u.person"))}</select></div>
      </div>`;
  }
  wrap.querySelectorAll("[data-i18n]").forEach((el) => (el.textContent = t(el.getAttribute("data-i18n"))));
  bindScheduleInputs();
}

/* Instance flatpickr yang sedang aktif di #scheduleFields — dilacak supaya
   bisa di-destroy() bersih sebelum renderSchedule() menimpa innerHTML-nya
   (kalau tidak, popup kalender flatpickr yang nempel di document.body akan
   BOCOR/menumpuk karena tidak ikut terhapus saat input-nya diganti). */
let activePickers = [];

function destroyActivePickers() {
  activePickers.forEach((fp) => fp.destroy());
  activePickers = [];
}

/* Konfigurasi dasar flatpickr yang dipakai ulang untuk field tanggal —
   altInput menampilkan format ramah-baca (locale-aware lewat currentLang)
   sementara nilai ASLI input tetap format ISO Y-m-d yang dipakai seluruh
   logic lain di file ini (nights(), validateCurrent(), buildBookingPayload()). */
function dateFpOptions(extra) {
  return Object.assign({
    dateFormat: "Y-m-d",
    altInput: true,
    altFormat: "j F Y",
    altInputClass: "flatpickr-alt-input",
    locale: currentLang === "id" && typeof flatpickr !== "undefined" && flatpickr.l10ns.id ? flatpickr.l10ns.id : "default",
    disableMobile: true,
    // "static" = nama bulan tampil sebagai teks biasa (navigasi lewat
    // panah ‹ › saja), BUKAN <select> — <select> dropdown-nya kalau dibuka
    // tetap dirender native oleh OS/browser (persis masalah yang sama yang
    // sedang diperbaiki lewat flatpickr: popup tak bisa diskin), jadi kalau
    // dibiarkan default ("dropdown") hasilnya masih terlihat jadul di
    // bagian itu meski sisa kalendernya sudah custom.
    monthSelectorType: "static",
  }, extra);
}
function timeFpOptions(extra) {
  return Object.assign({
    enableTime: true,
    noCalendar: true,
    dateFormat: "H:i",
    time_24hr: true,
    disableMobile: true,
  }, extra);
}

function bindScheduleInputs() {
  destroyActivePickers();

  if (typeof flatpickr === "undefined") {
    // flatpickr gagal/belum termuat (mis. CDN down) — jangan biarkan
    // seluruh halaman rusak, field tetap berfungsi sebagai input teks biasa.
    return bindScheduleInputsFallback();
  }

  const ci = document.getElementById("s-checkin");
  const co = document.getElementById("s-checkout");
  if (ci && co) {
    let coPicker = null;
    const ciPicker = flatpickr(ci, dateFpOptions({
      minDate: "today",
      defaultDate: state.checkin || null,
      onChange: (selectedDates, dateStr) => {
        state.checkin = dateStr;
        const minCheckout = iso(new Date(new Date(dateStr).getTime() + 86400000));
        if (coPicker) {
          coPicker.set("minDate", minCheckout);
          if (state.checkout && new Date(state.checkout) <= new Date(dateStr)) {
            coPicker.clear();
            state.checkout = null;
          }
        }
        updateAddState();
      },
    }));
    coPicker = flatpickr(co, dateFpOptions({
      minDate: state.checkin ? iso(new Date(new Date(state.checkin).getTime() + 86400000)) : "today",
      defaultDate: state.checkout || null,
      onChange: (selectedDates, dateStr) => { state.checkout = dateStr; updateAddState(); },
    }));
    activePickers.push(ciPicker, coPicker);
  }

  const g = document.getElementById("s-guests"); if (g) g.addEventListener("change", () => { state.guests = +g.value; });

  const d = document.getElementById("s-date");
  if (d) {
    const dPicker = flatpickr(d, dateFpOptions({
      minDate: "today",
      defaultDate: state.date || null,
      onChange: (selectedDates, dateStr) => { state.date = dateStr; updateAddState(); },
    }));
    activePickers.push(dPicker);
  }

  const tm = document.getElementById("s-time");
  if (tm) {
    const tPicker = flatpickr(tm, timeFpOptions({
      defaultDate: state.time || null,
      onChange: (selectedDates, dateStr) => { state.time = dateStr; updateAddState(); },
    }));
    activePickers.push(tPicker);
  }

  const h = document.getElementById("s-hours"); if (h) { state.hours = +h.value; h.addEventListener("change", () => { state.hours = +h.value; }); }
  const dd = document.getElementById("s-days"); if (dd) { state.days = +dd.value; dd.addEventListener("change", () => { state.days = +dd.value; }); }
  const p = document.getElementById("s-part"); if (p) { state.participants = +p.value; p.addEventListener("change", () => { state.participants = +p.value; }); }
}

/* Jalur cadangan kalau flatpickr gagal termuat (CDN down/offline) — pakai
   input type="text" polos + parsing manual, supaya form tetap BISA dipakai
   (tanpa kalender bagus) alih-alih rusak total. Guests/hours/days/
   participants sama seperti jalur normal (bukan bagian dari date picker). */
function bindScheduleInputsFallback() {
  const ci = document.getElementById("s-checkin");
  const co = document.getElementById("s-checkout");
  if (ci && co) {
    ci.addEventListener("change", () => { state.checkin = ci.value; updateAddState(); });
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

  state.cart.push({
    lineId: LINE_SEQ++,
    itemType: state.itemType,
    itemId: state.itemId,
    unit: item.unit,
    qty: q,
    price: item.price,
    subtotal: item.price * q,
    fields,
  });

  // reset working selection untuk item berikutnya
  state.itemType = null; state.itemId = null;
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
  if (!rows) return;
  const { subtotal, tax, total } = cartTotals();

  if (!state.cart.length) {
    rows.innerHTML = `<p class="cart-empty">${t("bk.cartempty")}</p>`;
  } else {
    let html = state.cart.map((l) => {
      const it = findItem(l.itemType, l.itemId);
      const img = it ? it.img : null;
      const name = it ? L(it.name) : "";
      return `
      <div class="cart-line">
        ${mediaOrPlaceholder(img)}
        <div class="cart-line__info">
          <h5>${name}</h5>
          <p>${lineScheduleText(l)}</p>
          <p>${formatIDR(l.price)} × ${l.qty} ${unitWord(l.unit)}</p>
        </div>
        <div class="cart-line__right">
          <b>${formatIDR(l.subtotal)}</b>
          <button type="button" class="cart-line__remove" data-remove="${l.lineId}">✕ ${t("bk.remove")}</button>
        </div>
      </div>`;
    }).join("");
    html += `<div style="margin-top:10px">${row(t("bk.subtotal"), formatIDR(subtotal))}${row(t("bk.tax"), formatIDR(tax))}</div>`;
    rows.innerHTML = html;
    rows.querySelectorAll("[data-remove]").forEach((b) =>
      b.addEventListener("click", () => removeLine(+b.dataset.remove))
    );
  }

  const st = document.getElementById("sum-total"); if (st) st.textContent = formatIDR(total);
  const pa = document.getElementById("payAmount"); if (pa) pa.textContent = formatIDR(total);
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
  state.itemType = null; state.itemId = null;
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

/* ---------- Step 3: tinjau (rekap data tamu, TANPA innerHTML mentah dari
   input pengguna — dibangun lewat DOM API supaya tidak ada celah XSS). ---------- */
function fieldVal(id) { const el = document.getElementById(id); return el ? el.value.trim() : ""; }

function renderReview() {
  const wrap = document.getElementById("reviewSummary");
  if (!wrap) return;
  wrap.innerHTML = "";
  [
    ["bk.fname", "g-name"],
    ["bk.email", "g-email"],
    ["bk.phone", "g-phone"],
  ].forEach(([labelKey, inputId]) => {
    const val = fieldVal(inputId);
    if (!val) return;
    const p = document.createElement("p");
    p.style.margin = "4px 0";
    const b = document.createElement("b");
    b.textContent = t(labelKey) + ": ";
    p.appendChild(b);
    p.appendChild(document.createTextNode(val));
    wrap.appendChild(p);
  });
}

/* ---------- Kirim booking sungguhan ---------- */

/* Bentuk items[] HARUS cocok dengan validasi BookingController::store()
   (API-CONTRACT.md §3): room -> {bookable_type, bookable_id, checkin,
   checkout, qty}; service -> {bookable_type, bookable_id, date, time, qty}.
   qty room SELALU 1 unit kamar (jumlah malam dihitung server dari
   checkin/checkout, BUKAN qty) — cart di sini tidak mendukung pemesanan
   >1 unit tipe kamar yang sama dalam satu baris, sama seperti prototipe
   lama. qty service memakai currentQty() saat item ditambahkan (lihat
   catatan di atas fungsi itu). */
function buildBookingPayload() {
  const items = state.cart.map((l) => {
    if (l.itemType === "room") {
      return {
        bookable_type: "room",
        bookable_id: Number(l.itemId),
        checkin: l.fields.checkin,
        checkout: l.fields.checkout,
        qty: 1,
      };
    }
    return {
      bookable_type: "service",
      bookable_id: Number(l.itemId),
      date: l.fields.date,
      time: l.fields.time || null,
      qty: l.qty,
    };
  });

  const payload = {
    guest: {
      name: fieldVal("g-name"),
      email: fieldVal("g-email").toLowerCase(),
      phone: fieldVal("g-phone"),
      country: null, // tidak ada field negara di form — lihat catatan scope di BookingController (nullable)
    },
    note: fieldVal("g-note") || null,
    items,
  };

  // Snapshot tampilan currency (js/currency.js) — server TIDAK menghitung
  // ulang kurs, hanya menyimpan snapshot ini untuk ditampilkan kembali
  // (BookingService catatan scope). Kalau tamu sedang lihat IDR, tidak
  // perlu kirim field ini sama sekali.
  if (typeof currentCurrency !== "undefined" && currentCurrency !== "IDR" && RATES[currentCurrency]) {
    const { total } = cartTotals();
    const rate = RATES[currentCurrency] * (1 + FX_MARKUP);
    payload.display_currency = currentCurrency;
    payload.display_rate = rate;
    payload.display_total = Math.round(total * rate * 100) / 100;
  }

  return payload;
}

function extractErrorMessage(status, data) {
  if (status === 409 && data && data.error) return data.error.message || t("bk.payerror");
  if (status === 422 && data && data.errors) {
    const firstKey = Object.keys(data.errors)[0];
    const firstMsg = firstKey && Array.isArray(data.errors[firstKey]) ? data.errors[firstKey][0] : null;
    return firstMsg || t("bk.payerror");
  }
  if (data && data.error && data.error.message) return data.error.message;
  return t("bk.payerror");
}

async function submitBooking() {
  if (state.submitting) return;
  state.submitting = true;
  clearError("panel-3");
  showPanel("panel-processing");

  try {
    const res = await fetch(BOOKING_API_URL, {
      method: "POST",
      headers: { "Content-Type": "application/json", Accept: "application/json" },
      body: JSON.stringify(buildBookingPayload()),
    });
    const data = await res.json().catch(() => ({}));

    if (!res.ok) {
      state.submitting = false;
      showPanel("panel-3");
      showError("panel-3", extractErrorMessage(res.status, data));
      return;
    }
    if (!data.invoice_url) {
      state.submitting = false;
      showPanel("panel-3");
      showError("panel-3", t("bk.payerror"));
      return;
    }

    // Sukses: booking berstatus "hold" sudah dibuat + invoice Xendit sudah
    // terbit — arahkan browser ke halaman checkout Xendit sungguhan.
    window.location.href = data.invoice_url;
  } catch (e) {
    state.submitting = false;
    showPanel("panel-3");
    showError("panel-3", t("bk.payerror"));
  }
}

/* ---------- Preset dari ?item=room-{id} atau ?item=service-{id} ----------
   Format INI (bukan id mentah) supaya tidak ambigu antara id kamar dan id
   layanan yang sama-sama sequence auto-increment terpisah di DB — lihat
   public/js/rooms.js renderRoomCards()/renderServiceCards() yang sudah
   menghasilkan link dengan format ini. */
function parsePresetItem(raw) {
  if (!raw) return null;
  const m = /^(room|service)-(\d+)$/.exec(raw);
  if (!m) return null;
  const type = m[1];
  const id = m[2];
  return findItem(type, id) ? { type, id } : null;
}

/* ---------- Init ---------- */
document.addEventListener("DOMContentLoaded", () => {
  document.querySelectorAll("#bkTabs button").forEach((b) => b.addEventListener("click", () => setTab(b.dataset.cat)));

  const preset = parsePresetItem(new URLSearchParams(location.search).get("item"));
  if (preset) {
    state.category = preset.type === "room" ? "stay" : "service";
    state.itemType = preset.type;
    state.itemId = preset.id;
    document.querySelectorAll("#bkTabs button").forEach((b) => b.classList.toggle("active", b.dataset.cat === state.category));
    const heading = document.getElementById("catalogHeading");
    heading.setAttribute("data-i18n", state.category === "stay" ? "bk.pickroom" : "bk.pickservice");
  }

  renderCatalog(); renderSchedule(); updateAddState(); renderCart();

  const addBtn = document.getElementById("addToCart");
  if (addBtn) addBtn.addEventListener("click", addToCart);

  document.querySelectorAll("[data-next]").forEach((btn) => {
    btn.addEventListener("click", () => {
      const next = parseInt(btn.dataset.next, 10);
      if (next === 2) { goToStep2(); return; }
      if (next === 3) {
        if (!validateStep2()) return;
        renderReview();
        showPanel("panel-3"); setStepIndicator(3);
        window.scrollTo({ top: 0, behavior: "smooth" });
      }
    });
  });
  document.querySelectorAll("[data-back]").forEach((btn) => {
    btn.addEventListener("click", () => { const back = parseInt(btn.dataset.back, 10); showPanel("panel-" + back); setStepIndicator(back); });
  });

  const payBtn = document.getElementById("payBtn");
  if (payBtn) payBtn.addEventListener("click", submitBooking);
});

/* re-render on language change */
document.addEventListener("langchange", () => { renderCatalog(); renderSchedule(); updateAddState(); renderCart(); renderReview(); });
