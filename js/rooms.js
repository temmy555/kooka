/* ============================================================
   KOOKA Residence — Catalog (rooms + services), shared
   Harga dalam IDR. Edit di sini untuk update tarif & item.
   unit: "night" | "hour" | "day" | "session"(per orang)
   ============================================================ */

const ROOMS = [
  { id: "onebed", category: "stay", unit: "night", nameKey: "room.onebed.t", descKey: "room.onebed.d", price: 450000, guests: 2, beds: 1,
    img: "https://images.unsplash.com/photo-1582719478250-c89cae4dc85b?q=80&w=1200&auto=format&fit=crop" },
  { id: "twobed", category: "stay", unit: "night", nameKey: "room.twobed.t", descKey: "room.twobed.d", price: 750000, guests: 4, beds: 2,
    img: "https://images.unsplash.com/photo-1631049307264-da0ec9d70304?q=80&w=1200&auto=format&fit=crop" },
  { id: "mezz", category: "stay", unit: "night", nameKey: "room.mezz.t", descKey: "room.mezz.d", price: 600000, guests: 3, beds: 1,
    img: "https://images.unsplash.com/photo-1505693416388-ac5ce068fe85?q=80&w=1200&auto=format&fit=crop" },
  { id: "exec", category: "stay", unit: "night", nameKey: "room.exec.t", descKey: "room.exec.d", price: 850000, guests: 2, beds: 1,
    img: "https://images.unsplash.com/photo-1611892440504-42a792e24d32?q=80&w=1200&auto=format&fit=crop" },
  { id: "family", category: "stay", unit: "night", nameKey: "room.family.t", descKey: "room.family.d", price: 950000, guests: 4, beds: 2,
    img: "https://images.unsplash.com/photo-1578683010236-d716f9a3f461?q=80&w=1200&auto=format&fit=crop" },
];

const SERVICES = [
  { id: "familystay", category: "service", unit: "day", nameKey: "svc.familystay.t", descKey: "svc.familystay.d",
    price: 1500000, capacity: 6,
    img: "https://images.unsplash.com/photo-1600585154340-be6161a56a0c?q=80&w=1200&auto=format&fit=crop" },
  { id: "tour", category: "service", unit: "session", nameKey: "svc.tour.t", descKey: "svc.tour.d",
    price: 150000, capacity: 12, duration: 3,
    img: "https://images.unsplash.com/photo-1502920917128-1aa500764cbd?q=80&w=1200&auto=format&fit=crop" },
  { id: "execacc", category: "service", unit: "hour", nameKey: "svc.execacc.t", descKey: "svc.execacc.d",
    price: 400000, capacity: 2,
    img: "https://images.unsplash.com/photo-1564013799919-ab600027ffc6?q=80&w=1200&auto=format&fit=crop" },
  { id: "children", category: "service", unit: "hour", nameKey: "svc.children.t", descKey: "svc.children.d",
    price: 50000, capacity: 8,
    img: "https://images.unsplash.com/photo-1560421683-6856ea585c78?q=80&w=1200&auto=format&fit=crop" },
  { id: "training", category: "service", unit: "hour", nameKey: "svc.training.t", descKey: "svc.training.d",
    price: 750000, capacity: 10,
    img: "https://images.unsplash.com/photo-1571902943202-507ec2618e8f?q=80&w=1200&auto=format&fit=crop" },
];

const ALL_ITEMS = ROOMS.concat(SERVICES);
function getItemById(id) { return ALL_ITEMS.find((x) => x.id === id) || null; }

/* formatIDR(idr) didefinisikan di js/currency.js (currency-aware) */

/* "/ malam", "/ jam", "/ hari", "/ orang" */
function priceSuffix(unit) {
  return { night: t("per.night"), hour: t("per.hour"), day: t("per.day"), session: t("per.person") }[unit] || "";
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
        <img src="${r.img}" alt="${t(r.nameKey)}" loading="lazy" />
      </div>
      <div class="room-card__body">
        <h3>${t(r.nameKey)}</h3>
        <p class="room-card__desc">${t(r.descKey)}</p>
        <div class="room-card__meta">
          <span>👤 ${r.guests} ${t("rooms.guests")}</span>
          <span>🛏️ ${r.beds} ${t("rooms.bed")}</span>
        </div>
        <div class="room-card__foot">
          <div class="price"><small>${t("rooms.from")}</small><b>${formatIDR(r.price)}</b></div>
          <a href="booking.html?item=${r.id}" class="btn btn--primary">${t("rooms.book")}</a>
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
        <img src="${s.img}" alt="${t(s.nameKey)}" loading="lazy" />
      </div>
      <div class="room-card__body">
        <h3>${t(s.nameKey)}</h3>
        <p class="room-card__desc">${t(s.descKey)}</p>
        <div class="room-card__meta">
          <span>⏱️ ${t("unit." + s.unit)}</span>
          <span>👥 ${t("svc.upto")} ${s.capacity}</span>
        </div>
        <div class="room-card__foot">
          <div class="price"><small>${t("rooms.from")}</small><b>${formatIDR(s.price)}</b></div>
          <a href="booking.html?item=${s.id}" class="btn btn--primary">${t("rooms.book")}</a>
        </div>
      </div>
    </article>`
  ).join("");
  grid.querySelectorAll("[data-reveal]").forEach((el) => el.classList.add("in"));
}
