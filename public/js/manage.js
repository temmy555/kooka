/* ============================================================
   KOOKA Residence — Kelola Pesanan (IMPLEMENTATION-PLAN.md Tahap 6+7)
   Lookup NYATA lewat POST /api/v1/bookings/lookup (BookingLookupController),
   BUKAN localStorage seperti prototipe manage.html lama. Tombol "Batalkan
   Pesanan" SEKARANG fungsional (Tahap 7) — memanggil sungguhan POST
   /api/v1/bookings/{code}/cancel-request (CancellationRequestController).
   Ini HANYA mengajukan permintaan; persetujuan/penolakan + eksekusi refund
   tetap wewenang admin lewat panel Filament (CancellationService), tidak
   pernah otomatis dari sisi tamu. Reuse global `formatIDR`/`t`/`L`/
   `currentLang` dari currency.js/i18n.js yang sudah dimuat lebih dulu di
   layouts/app.blade.php — tidak didefinisikan ulang di sini (pola yang
   sama seperti booking.js).
   ============================================================ */

const LOOKUP_API_URL = "/api/v1/bookings/lookup";

let MG_CURRENT = null; // hasil lookup terakhir (response API, bukan objek localStorage lagi)

// State form pembatalan — lokal ke sesi render ini, direset tiap lookup baru
// berhasil (lihat mgSearch()). MG_CANCEL_JUST_SUBMITTED sengaja dipertahankan
// terus sampai lookup BARU dilakukan, supaya tamu tidak bingung form-nya
// hilang begitu saja setelah submit (server tidak mengirim balik status
// "ada request pending" secara eksplisit di respons lookup, jadi flag lokal
// ini dipakai untuk membedakan "baru saja diajukan" vs "memang tidak bisa").
let MG_CANCEL_OPEN = false;
let MG_CANCEL_SUBMITTING = false;
let MG_CANCEL_JUST_SUBMITTED = false;
let MG_CANCEL_ERROR = null;

const MG_STATUS_LABEL = {
  hold: { key: "mg.status.hold", color: "var(--sand)" },
  paid: { key: "mg.status.paid", color: "var(--ok)" },
  confirmed: { key: "mg.status.confirmed", color: "var(--ok)" },
  checked_in: { key: "mg.status.checked_in", color: "var(--ok)" },
  checked_out: { key: "mg.status.checked_out", color: "var(--muted)" },
  expired: { key: "mg.status.expired", color: "var(--danger)" },
  cancel_requested: { key: "mg.status.cancel_requested", color: "var(--sand)" },
  cancelled: { key: "mg.status.cancelled", color: "var(--danger)" },
  refunded: { key: "mg.status.refunded", color: "var(--danger)" },
  partially_refunded: { key: "mg.status.refunded", color: "var(--danger)" },
};

function mgFmtDate(s) {
  if (!s) return "—";
  return new Date(s).toLocaleDateString(currentLang === "id" ? "id-ID" : "en-US", {
    day: "numeric",
    month: "short",
    year: "numeric",
  });
}

function mgUnitWord(u) {
  return { night: t("u.night"), hour: t("u.hour"), day: t("u.day"), session: t("u.person") }[u] || "";
}

function mgSchedText(item) {
  if (item.unit === "night") {
    return `${mgFmtDate(item.checkin)} → ${mgFmtDate(item.checkout)} · ${item.qty} ${t("u.night")}`;
  }

  const dateText = `${mgFmtDate(item.date)}${item.time ? " " + item.time : ""}`;

  return `${dateText} · ${item.qty} ${mgUnitWord(item.unit)}`;
}

function mgRow(label, value) {
  const row = document.createElement("div");
  row.className = "summary__row";
  const l = document.createElement("span");
  l.textContent = label;
  const v = document.createElement("span");
  v.textContent = value;
  row.append(l, v);
  return row;
}

/* Dibangun via DOM API (bukan innerHTML dari data server) — sama seperti
   booking.js renderReview(), kebiasaan aman untuk alur yang menyentuh uang
   walau di sini datanya dari server sendiri (bukan input tamu langsung). */
function renderManageResult() {
  const box = document.getElementById("mgResult");
  if (!box) return;
  box.innerHTML = "";

  const b = MG_CURRENT;
  if (!b) return;

  const statusInfo = MG_STATUS_LABEL[b.status] || { key: null, color: "var(--muted)" };

  const panel = document.createElement("div");
  panel.className = "panel";
  panel.style.marginTop = "24px";

  const head = document.createElement("div");
  head.style.cssText = "display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:6px";
  const code = document.createElement("h3");
  code.style.margin = "0";
  code.textContent = b.booking_code;
  const pill = document.createElement("span");
  pill.className = "status-pill";
  pill.style.background = statusInfo.color;
  pill.textContent = statusInfo.key ? t(statusInfo.key) : b.status;
  head.append(code, pill);
  panel.appendChild(head);

  const guestLine = document.createElement("p");
  guestLine.style.cssText = "color:var(--muted);font-size:.9rem;margin-bottom:18px";
  guestLine.textContent = `${t("mg.guest")}: ${b.guest_name || "—"}`;
  panel.appendChild(guestLine);

  const itemsHeading = document.createElement("h4");
  itemsHeading.style.cssText = "font-family:var(--font-body);font-weight:700;margin-bottom:10px";
  itemsHeading.textContent = t("mg.items");
  panel.appendChild(itemsHeading);

  (b.items || []).forEach((item) => {
    const line = document.createElement("div");
    line.className = "cart-line";

    const info = document.createElement("div");
    info.className = "cart-line__info";
    const h5 = document.createElement("h5");
    h5.textContent = L(item.name);
    const p1 = document.createElement("p");
    p1.textContent = mgSchedText(item);
    const p2 = document.createElement("p");
    p2.textContent = `${formatIDR(item.price_idr)} × ${item.qty} ${mgUnitWord(item.unit)}`;
    info.append(h5, p1, p2);

    const right = document.createElement("div");
    right.className = "cart-line__right";
    const b2 = document.createElement("b");
    b2.textContent = formatIDR(item.subtotal_idr);
    right.appendChild(b2);

    line.append(info, right);
    panel.appendChild(line);
  });

  const totals = document.createElement("div");
  totals.style.marginTop = "14px";
  totals.appendChild(mgRow(t("bk.subtotal"), formatIDR(b.subtotal_idr)));
  totals.appendChild(mgRow(t("bk.tax"), formatIDR(b.tax_idr)));
  panel.appendChild(totals);

  const totalRow = document.createElement("div");
  totalRow.className = "summary__total";
  const totalLabel = document.createElement("span");
  totalLabel.textContent = t("bk.total");
  const totalValue = document.createElement("b");
  totalValue.textContent = formatIDR(b.total_idr);
  totalRow.append(totalLabel, totalValue);
  panel.appendChild(totalRow);

  if (b.display_currency && b.display_total) {
    const fx = document.createElement("p");
    fx.className = "muted-note";
    fx.textContent = t("price.fxnote");
    panel.appendChild(fx);
  }

  appendCancelSection(panel, b);

  box.appendChild(panel);
}

/* Elemen dibuat SETELAH main.js sudah menjalankan pass sekali-jalan yang
   mengisi href semua [data-wa] (DOMContentLoaded, main.js) — jadi href-nya
   diisi langsung di sini, bukan mengandalkan pass itu lagi. WHATSAPP_NUMBER
   adalah top-level const di main.js, dimuat lebih dulu di layouts/app.blade.php,
   jadi bisa diakses langsung di sini (sama-sama satu lexical scope global
   lintas tag <script>, seperti currentLang dari i18n.js). */
function mgWaLink(bookingCode) {
  const waLink = document.createElement("a");
  waLink.setAttribute("data-wa", "");
  waLink.href = `https://wa.me/${WHATSAPP_NUMBER}?text=${encodeURIComponent(
    `Halo KOOKA Residence, saya ingin bertanya soal pesanan ${bookingCode}.`
  )}`;
  waLink.target = "_blank";
  waLink.rel = "noopener";
  waLink.className = "btn btn--ghost";
  waLink.style.cssText = "margin-top:8px;display:inline-block";
  waLink.textContent = t("mg.contact_wa");
  return waLink;
}

/* Kalimat estimasi refund (App\Support\RefundPolicy::estimateForBookingNow(),
   dikirim BookingLookupController lewat `cancellation_refund_estimate`) —
   ESTIMASI kalau tamu mengajukan HARI INI, bukan angka final (tier dikunci
   ke tanggal submit SUNGGUHAN, bisa beda kalau tamu baru submit besok/lusa).
   Dibuat lewat template string i18n + .replace(), bukan hardcode dua bahasa
   di sini, supaya tetap ikut pola bilingual file ini. */
function mgEstimateText(b) {
  const est = b.cancellation_refund_estimate;
  if (!est) return null;

  const amount = formatIDR(est.amount_idr);

  if (est.percentage <= 0) {
    return t("mg.cancel_estimate_zero").replace("{amount}", amount);
  }

  return t("mg.cancel_estimate")
    .replace("{amount}", amount)
    .replace("{percent}", est.percentage)
    .replace("{days}", est.days_before_checkin);
}

function mgAppendEstimate(container, b) {
  const text = mgEstimateText(b);
  if (!text) return;
  const p = document.createElement("p");
  p.className = "muted-note";
  p.style.marginTop = "10px";
  p.textContent = text;
  container.appendChild(p);
}

/* Tahap 7 — bagian "Batalkan Pesanan" di panel hasil lookup. Empat state:
   1) baru saja diajukan (MG_CANCEL_JUST_SUBMITTED) -> pesan sukses, tidak
      ada form lagi (mencegah submit ganda tanpa refresh halaman).
   2) tidak bisa mengajukan (`can_request_cancellation` false, dan BUKAN
      baru saja submit) -> pesan netral (bisa jadi status final ATAU sudah
      ada request pending dari sesi sebelumnya — API tidak membedakan
      keduanya lewat field terpisah, lihat BookingLookupController) + WA.
   3) bisa mengajukan, form belum dibuka -> tombol "Batalkan Pesanan" +
      estimasi refund saat ini, supaya tamu tahu perkiraan SEBELUM klik.
   4) form dibuka -> textarea alasan + estimasi (diulang di sini juga,
      berdampingan dengan alasan) + tombol submit/batal. */
function appendCancelSection(panel, b) {
  if (MG_CANCEL_JUST_SUBMITTED) {
    const note = document.createElement("p");
    note.className = "muted-note";
    note.style.cssText = "margin-top:16px;color:var(--ok)";
    note.textContent = t("mg.cancel_pending");
    panel.appendChild(note);
    return;
  }

  if (!b.can_request_cancellation) {
    const note = document.createElement("p");
    note.className = "muted-note";
    note.style.marginTop = "16px";
    note.textContent = t("mg.cancel_not_available");
    panel.appendChild(note);
    panel.appendChild(mgWaLink(b.booking_code));
    return;
  }

  if (!MG_CANCEL_OPEN) {
    const btn = document.createElement("button");
    btn.type = "button";
    btn.className = "btn btn--ghost";
    btn.style.cssText = "border-color:var(--danger);color:var(--danger);margin-top:16px";
    btn.textContent = t("mg.cancel");
    btn.addEventListener("click", () => {
      MG_CANCEL_OPEN = true;
      MG_CANCEL_ERROR = null;
      renderManageResult();
    });
    panel.appendChild(btn);
    mgAppendEstimate(panel, b);
    return;
  }

  const wrap = document.createElement("div");
  wrap.style.cssText = "margin-top:16px;padding-top:16px;border-top:1px solid var(--cream-200)";

  const field = document.createElement("div");
  field.className = "field";
  const label = document.createElement("label");
  label.textContent = t("mg.cancel_reason_label");
  const textarea = document.createElement("textarea");
  textarea.id = "mgCancelReason";
  textarea.disabled = MG_CANCEL_SUBMITTING;
  textarea.setAttribute("placeholder", t("mg.cancel_reason_placeholder"));
  field.append(label, textarea);
  wrap.appendChild(field);

  const policyNote = document.createElement("p");
  policyNote.className = "muted-note";
  policyNote.textContent = t("mg.cancel_policy_note");
  wrap.appendChild(policyNote);
  mgAppendEstimate(wrap, b);

  if (MG_CANCEL_ERROR) {
    const err = document.createElement("p");
    err.style.cssText = "color:var(--danger);font-size:.9rem;margin-top:6px";
    err.textContent = MG_CANCEL_ERROR;
    wrap.appendChild(err);
  }

  const actions = document.createElement("div");
  actions.style.cssText = "display:flex;gap:10px;margin-top:12px;flex-wrap:wrap";

  const submitBtn = document.createElement("button");
  submitBtn.type = "button";
  submitBtn.className = "btn btn--primary";
  submitBtn.disabled = MG_CANCEL_SUBMITTING;
  submitBtn.textContent = t("mg.cancel_submit");
  submitBtn.addEventListener("click", () => mgSubmitCancel(b));
  actions.appendChild(submitBtn);

  const closeBtn = document.createElement("button");
  closeBtn.type = "button";
  closeBtn.className = "btn btn--ghost";
  closeBtn.disabled = MG_CANCEL_SUBMITTING;
  closeBtn.textContent = t("mg.cancel_close");
  closeBtn.addEventListener("click", () => {
    MG_CANCEL_OPEN = false;
    MG_CANCEL_ERROR = null;
    renderManageResult();
  });
  actions.appendChild(closeBtn);

  wrap.appendChild(actions);
  panel.appendChild(wrap);
}

async function mgSubmitCancel(b) {
  const textarea = document.getElementById("mgCancelReason");
  const reason = (textarea?.value || "").trim();
  const emailEl = document.getElementById("mgEmail");
  const email = (emailEl?.value || "").trim();

  if (!reason) {
    MG_CANCEL_ERROR = t("mg.cancel_reason_required");
    renderManageResult();
    return;
  }

  MG_CANCEL_SUBMITTING = true;
  MG_CANCEL_ERROR = null;
  renderManageResult();

  try {
    const res = await fetch(`/api/v1/bookings/${encodeURIComponent(b.booking_code)}/cancel-request`, {
      method: "POST",
      headers: { "Content-Type": "application/json", Accept: "application/json" },
      body: JSON.stringify({ email, reason }),
    });

    const data = await res.json().catch(() => ({}));

    if (!res.ok) {
      MG_CANCEL_SUBMITTING = false;
      MG_CANCEL_ERROR = data?.error?.message || t("mg.cancel_submit_error");
      renderManageResult();
      return;
    }

    MG_CANCEL_SUBMITTING = false;
    MG_CANCEL_OPEN = false;
    MG_CANCEL_JUST_SUBMITTED = true;
    // Booking tetap sama di server sampai admin memutuskan (lihat catatan
    // Booking::canRequestCancellation()) — cukup tandai lokal supaya form
    // tidak muncul lagi tanpa perlu lookup ulang ke server.
    if (MG_CURRENT) MG_CURRENT.can_request_cancellation = false;
    renderManageResult();
  } catch (e) {
    MG_CANCEL_SUBMITTING = false;
    MG_CANCEL_ERROR = t("mg.cancel_submit_error");
    renderManageResult();
  }
}

async function mgSearch() {
  const codeEl = document.getElementById("mgCode");
  const emailEl = document.getElementById("mgEmail");
  const err = document.getElementById("mgError");
  const btn = document.getElementById("mgFind");

  const code = (codeEl.value || "").trim();
  const email = (emailEl.value || "").trim();

  err.style.display = "none";

  // Lookup baru -> reset state form pembatalan dari pencarian sebelumnya
  // (mis. tamu mencari booking lain setelah sebelumnya submit pembatalan).
  MG_CANCEL_OPEN = false;
  MG_CANCEL_SUBMITTING = false;
  MG_CANCEL_JUST_SUBMITTED = false;
  MG_CANCEL_ERROR = null;

  if (!code || !email) {
    MG_CURRENT = null;
    renderManageResult();
    err.textContent = t("mg.fill");
    err.style.display = "block";
    return;
  }

  btn.disabled = true;

  try {
    const res = await fetch(LOOKUP_API_URL, {
      method: "POST",
      headers: { "Content-Type": "application/json", Accept: "application/json" },
      body: JSON.stringify({ code, email }),
    });

    const data = await res.json().catch(() => ({}));

    if (!res.ok) {
      MG_CURRENT = null;
      renderManageResult();
      err.textContent = res.status === 404 ? t("mg.notfound") : t("mg.error");
      err.style.display = "block";
      return;
    }

    MG_CURRENT = data;
    renderManageResult();
  } catch (e) {
    MG_CURRENT = null;
    renderManageResult();
    err.textContent = t("mg.error");
    err.style.display = "block";
  } finally {
    btn.disabled = false;
  }
}

document.addEventListener("DOMContentLoaded", () => {
  const pc = new URLSearchParams(location.search).get("code");
  if (pc) {
    const c = document.getElementById("mgCode");
    if (c) c.value = pc;
  }

  const btn = document.getElementById("mgFind");
  if (btn) btn.addEventListener("click", mgSearch);

  ["mgCode", "mgEmail"].forEach((id) => {
    const el = document.getElementById(id);
    if (el) {
      el.addEventListener("keydown", (e) => {
        if (e.key === "Enter") mgSearch();
      });
    }
  });
});

/* re-render hasil saat ganti bahasa, sama seperti prototipe lama */
document.addEventListener("langchange", renderManageResult);
