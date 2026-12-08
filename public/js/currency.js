/* ============================================================
   KOOKA Residence — Multi-currency (display only)
   Base = IDR (sumber kebenaran semua harga). Mata uang lain
   hanya estimasi; pembayaran final tetap IDR.
   Kurs: live (open.er-api.com) cache 12 jam + fallback statis.
   ============================================================ */

const CURRENCIES = {
  IDR: { symbol: "Rp", name: "Rupiah" },
  USD: { symbol: "$", name: "US Dollar" },
  SGD: { symbol: "S$", name: "Singapore Dollar" },
  AUD: { symbol: "A$", name: "Australian Dollar" },
};

/* Buffer untuk menutup fluktuasi kurs & biaya kartu */
const FX_MARKUP = 0.03;

/* Kurs cadangan: berapa unit mata uang per 1 IDR (dipakai bila API gagal) */
const FALLBACK_RATES = { USD: 1 / 16300, SGD: 1 / 12100, AUD: 1 / 10700 };

let RATES = Object.assign({}, FALLBACK_RATES);

let currentCurrency =
  localStorage.getItem("kooka_currency") ||
  (localStorage.getItem("kooka_lang") === "en" ? "USD" : "IDR");

/* Format sebuah nilai IDR ke mata uang aktif.
   Dipakai di seluruh situs (nama dipertahankan agar minim perubahan). */
function formatIDR(idr) {
  idr = Math.round(idr || 0);
  if (currentCurrency === "IDR" || !RATES[currentCurrency]) {
    return "Rp " + idr.toLocaleString("id-ID");
  }
  let v = Math.round(idr * RATES[currentCurrency] * (1 + FX_MARKUP));
  if (v < 1) v = 1;
  return "≈ " + CURRENCIES[currentCurrency].symbol + v.toLocaleString("en-US");
}

/* Render ulang semua harga yang tampil */
function refreshPrices() {
  ["renderRoomCards", "renderServiceCards", "renderMenu", "renderCatalog", "renderSchedule", "renderCart", "renderManageResult"]
    .forEach((fn) => { if (typeof window[fn] === "function") { try { window[fn](); } catch (e) {} } });
}

async function loadRates() {
  // 1) cache segar?
  try {
    const cache = JSON.parse(localStorage.getItem("kooka_rates") || "null");
    if (cache && cache.rates && Date.now() - cache.ts < 12 * 3600 * 1000) {
      RATES = cache.rates; refreshPrices(); return;
    }
  } catch (e) {}
  // 2) ambil live
  try {
    const res = await fetch("https://open.er-api.com/v6/latest/IDR");
    const j = await res.json();
    if (j && j.rates && j.rates.USD) {
      RATES = { USD: j.rates.USD, SGD: j.rates.SGD, AUD: j.rates.AUD };
      localStorage.setItem("kooka_rates", JSON.stringify({ ts: Date.now(), rates: RATES }));
      refreshPrices();
    }
  } catch (e) { /* tetap pakai fallback */ }
}

function setCurrency(c) {
  if (!CURRENCIES[c]) return;
  currentCurrency = c;
  localStorage.setItem("kooka_currency", c);
  document.querySelectorAll(".currency-select").forEach((s) => (s.value = c));
  refreshPrices();
}

document.addEventListener("DOMContentLoaded", () => {
  document.querySelectorAll(".currency-select").forEach((s) => {
    s.value = currentCurrency;
    s.addEventListener("change", () => setCurrency(s.value));
  });
  loadRates();
});
