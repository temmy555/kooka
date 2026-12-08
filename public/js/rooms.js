/* ============================================================
   KOOKA Residence — Catalog (rooms + services)
   Data ROOMS & SERVICES SEKARANG diinjeksi dari server (Blade, dari tabel
   `rooms`/`services` di database) lewat <script> inline SEBELUM file ini
   dimuat — lihat resources/views/home.blade.php. Array di sini TIDAK lagi
   di-hardcode (dulu prototipe statis, sekarang tarik dari DB — IMPLEMENTATION-
   PLAN.md Tahap 3).
   Bentuk tiap item: { id, unit, price, name:{id,en}, desc:{id,en}, guests?,
   beds?, capacity?, img }
   ============================================================ */

/* Blade meng-assign ke `window.ROOMS`/`window.SERVICES` (bukan const/let),
   supaya tidak bentrok dengan deklarasi lain di halaman. Baris di bawah ini
   satu-satunya deklarasi lexical `ROOMS`/`SERVICES` di halaman — JANGAN
   ganti balik ke pola `if (typeof X === "undefined") var X = ...`, itu
   menyebabkan SyntaxError "Identifier sudah dideklarasikan" kalau Blade
   sudah mendeklarasikan `const ROOMS` lebih dulu (var ikut di-hoist ke
   scope global saat parsing, sekalipun ada di dalam blok if yang tidak
   pernah jalan). */
const ROOMS = window.ROOMS || [];
const SERVICES = window.SERVICES || [];

const ALL_ITEMS = ROOMS.concat(SERVICES);
function getItemById(id) { return ALL_ITEMS.find((x) => String(x.id) === String(id)) || null; }

/* formatIDR(idr) didefinisikan di js/currency.js (currency-aware) */
/* L(obj) didefinisikan di js/i18n.js (helper bilingual {id,en}) */

/* "/ malam", "/ jam", "/ hari", "/ orang" */
function priceSuffix(unit) {
  return { night: t("per.night"), hour: t("per.hour"), day: t("per.day"), session: t("per.person") }[unit] || "";
}

function mediaOrPlaceholder(img) {
  return img
    ? `<img src="${img}" alt="" loading="lazy" />`
    : `<div class="room-card__noimg">🏡</div>`;
}

/* ---------- Tahap 8: blok harga (diskon coret / harga musiman) ----------
   Dipakai renderRoomCards()/renderServiceCards() untuk kartu di landing
   page. Data `show_strikethrough`/`base_price`/`promo_label` diisi server
   (HomeController::mapRoom()/mapService(), PricingResolver — harga
   EFEKTIF "hari ini", BOOKING-FLOW.md §9.1). Pola markup PERSIS mengikuti
   DESIGN-SYSTEM.md §3.2.1:
   - Ada override DAN show_strikethrough=true (promo/diskon) -> harga
     dasar dicoret + harga final + pill promo.
   - Ada override tapi show_strikethrough=false (harga musiman/naik) ->
     JANGAN pakai pola coret sama sekali, cukup harga normal + pill label
     tanpa nuansa "hemat" (supaya tidak menyesatkan tamu).
   - Tidak ada override -> harga normal seperti sebelumnya. */
function priceBlock(item) {
  const hasDiscountOverride =
    item.show_strikethrough && item.base_price != null && item.base_price !== item.price;

  if (hasDiscountOverride) {
    return `
      <div class="price price--discount">
        <small>${t("rooms.from")}</small>
        <span class="price__original">${formatIDR(item.base_price)}</span>
        <b class="price__final">${formatIDR(item.price)}</b>
        ${item.promo_label ? `<span class="unit-pill promo-pill">${item.promo_label}</span>` : ""}
      </div>`;
  }

  const hasSeasonalOverride = item.promo_label && item.base_price !== item.price;

  return `
    <div class="price">
      <small>${t("rooms.from")}</small>
      <b>${formatIDR(item.price)}</b>
      ${hasSeasonalOverride ? `<span class="unit-pill">${item.promo_label}</span>` : ""}
    </div>`;
}

/* ---------- Landing: room cards ---------- */
function renderRoomCards() {
  const grid = document.getElementById("roomsGrid");
  if (!grid) return;
  grid.innerHTML = ROOMS.map(
    (r) => `
    <article class="room-card" data-reveal>
      <div class="room-card__media">
        <span class="room-card__tag">${formatIDR(r.price)} ${priceSuffix(r.unit)}</span>
        ${mediaOrPlaceholder(r.img)}
      </div>
      <div class="room-card__body">
        <h3>${L(r.name)}</h3>
        <p class="room-card__desc">${L(r.desc)}</p>
        <div class="room-card__meta">
          <span>👤 ${r.guests} ${t("rooms.guests")}</span>
          <span>🛏️ ${r.beds} ${t("rooms.bed")}</span>
        </div>
        <div class="room-card__foot">
          ${priceBlock(r)}
          <a href="/booking?item=room-${r.id}" class="btn btn--primary">${t("rooms.book")}</a>
        </div>
      </div>
    </article>`
  ).join("");
  grid.querySelectorAll("[data-reveal]").forEach((el) => el.classList.add("in"));
}

/* ---------- Landing: service cards ---------- */
function renderServiceCards() {
  const grid = document.getElementById("servicesGrid");
  if (!grid) return;
  grid.innerHTML = SERVICES.map(
    (s) => `
    <article class="room-card" data-reveal>
      <div class="room-card__media">
        <span class="room-card__tag">${formatIDR(s.price)} ${priceSuffix(s.unit)}</span>
        ${mediaOrPlaceholder(s.img)}
      </div>
      <div class="room-card__body">
        <h3>${L(s.name)}</h3>
        <p class="room-card__desc">${L(s.desc)}</p>
        <div class="room-card__meta">
          <span>⏱️ ${t("unit." + s.unit)}</span>
          <span>👥 ${t("svc.upto")} ${s.capacity}</span>
        </div>
        <div class="room-card__foot">
          ${priceBlock(s)}
          <a href="/booking?item=service-${s.id}" class="btn btn--primary">${t("rooms.book")}</a>
        </div>
      </div>
    </article>`
  ).join("");
  grid.querySelectorAll("[data-reveal]").forEach((el) => el.classList.add("in"));
}
