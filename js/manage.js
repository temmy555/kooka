/* ============================================================
   KOOKA Residence — Kelola Pesanan (lookup via kode + email)
   PROTOTIPE: data tersimpan di localStorage browser.
   Pada versi live, ganti getBookings()/cancel dgn panggilan API.
   ============================================================ */

let MG_CURRENT = null; // booking yang sedang ditampilkan

function getBookings() {
  try { return JSON.parse(localStorage.getItem("kooka_bookings") || "{}"); }
  catch (e) { return {}; }
}
function saveBookings(all) {
  try { localStorage.setItem("kooka_bookings", JSON.stringify(all)); } catch (e) {}
}

function mgFmtDate(s) {
  if (!s) return "—";
  return new Date(s).toLocaleDateString(currentLang === "id" ? "id-ID" : "en-US",
    { day: "numeric", month: "short", year: "numeric" });
}
function mgUnitWord(u) {
  return { night: t("u.night"), hour: t("u.hour"), day: t("u.day"), session: t("u.person") }[u] || "";
}
function mgSchedText(l) {
  const f = l.fields || {};
  if (l.unit === "night") return `${mgFmtDate(f.checkin)} → ${mgFmtDate(f.checkout)} · ${f.guests} ${t("u.person")} · ${l.qty} ${t("u.night")}`;
  if (l.unit === "hour") return `${mgFmtDate(f.date)} ${f.time || ""} · ${f.hours} ${t("u.hour")} · ${f.participants} ${t("u.person")}`;
  if (l.unit === "day") return `${mgFmtDate(f.date)} · ${f.days} ${t("u.day")} · ${f.participants} ${t("u.person")}`;
  if (l.unit === "session") return `${mgFmtDate(f.date)} ${f.time || ""} · ${f.participants} ${t("u.person")}`;
  return "";
}
function mgRow(label, value) {
  return `<div class="summary__row"><span>${label}</span><span>${value}</span></div>`;
}

function renderManageResult() {
  const box = document.getElementById("mgResult");
  if (!box) return;
  const b = MG_CURRENT;
  if (!b) { box.innerHTML = ""; return; }

  const cancelled = b.status === "cancelled";
  const statusKey = cancelled ? "mg.status.cancelled" : "mg.status.confirmed";
  const statusColor = cancelled ? "var(--danger)" : "var(--ok)";

  const lines = b.items.map((l) => {
    const it = getItemById(l.itemId);
    if (!it) return "";
    return `
      <div class="cart-line">
        <img src="${it.img}" alt="${t(it.nameKey)}" />
        <div class="cart-line__info">
          <h5>${t(it.nameKey)}</h5>
          <p>${mgSchedText(l)}</p>
          <p>${formatIDR(l.price)} × ${l.qty} ${mgUnitWord(l.unit)}</p>
        </div>
        <div class="cart-line__right"><b>${formatIDR(l.subtotal)}</b></div>
      </div>`;
  }).join("");

  box.innerHTML = `
    <div class="panel" style="margin-top:24px">
      <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:6px">
        <h3 style="margin:0">${b.code}</h3>
        <span class="status-pill" style="background:${statusColor}">${t(statusKey)}</span>
      </div>
      <p style="color:var(--muted);font-size:.9rem;margin-bottom:18px">
        ${t("mg.guest")}: <b style="color:var(--sage-900)">${b.guest.name || "—"}</b> · ${t("mg.bookedon")} ${mgFmtDate(b.createdAt)}
      </p>
      <h4 style="font-family:var(--font-body);font-weight:700;margin-bottom:10px">${t("mg.items")}</h4>
      ${lines}
      <div style="margin-top:14px">${mgRow(t("bk.subtotal"), formatIDR(b.subtotal))}${mgRow(t("bk.tax"), formatIDR(b.tax))}</div>
      <div class="summary__total"><span>${t("bk.total")}</span><b>${formatIDR(b.total)}</b></div>
      ${cancelled
        ? `<p class="muted-note" style="color:var(--danger);font-weight:600">${t("mg.cancelled_msg")}</p>`
        : `<button class="btn btn--ghost" id="mgCancelBtn" style="margin-top:16px;border-color:var(--danger);color:var(--danger)">${t("mg.cancel")}</button>`}
      <p class="muted-note">${t("price.fxnote")}</p>
    </div>`;

  const cb = document.getElementById("mgCancelBtn");
  if (cb) cb.addEventListener("click", () => {
    if (!confirm(t("mg.confirmcancel"))) return;
    const all = getBookings();
    if (all[b.code]) { all[b.code].status = "cancelled"; saveBookings(all); MG_CURRENT = all[b.code]; renderManageResult(); }
  });
}

function mgSearch() {
  const code = (document.getElementById("mgCode").value || "").trim().toUpperCase();
  const email = (document.getElementById("mgEmail").value || "").trim().toLowerCase();
  const err = document.getElementById("mgError");
  err.style.display = "none";

  if (!code || !email) { MG_CURRENT = null; renderManageResult(); err.textContent = t("mg.fill"); err.style.display = "block"; return; }

  const b = getBookings()[code];
  if (b && b.guest && b.guest.email === email) {
    MG_CURRENT = b; renderManageResult();
  } else {
    MG_CURRENT = null; renderManageResult();
    err.textContent = t("mg.notfound"); err.style.display = "block";
  }
}

document.addEventListener("DOMContentLoaded", () => {
  const pc = new URLSearchParams(location.search).get("code");
  if (pc) { const c = document.getElementById("mgCode"); if (c) c.value = pc; }

  const btn = document.getElementById("mgFind");
  if (btn) btn.addEventListener("click", mgSearch);
  ["mgCode", "mgEmail"].forEach((id) => {
    const el = document.getElementById(id);
    if (el) el.addEventListener("keydown", (e) => { if (e.key === "Enter") mgSearch(); });
  });
});

/* re-render hasil saat ganti bahasa */
document.addEventListener("langchange", renderManageResult);
