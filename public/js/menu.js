/* ============================================================
   KOOKA Residence — Food & Drinks Menu
   MENU_CATEGORIES SEKARANG diinjeksi dari server (Blade, dari tabel
   `menu_items` di database, dikelompokkan per `category`) lewat <script>
   inline SEBELUM file ini dimuat — lihat resources/views/menu.blade.php.
   Tidak lagi di-hardcode di sini (IMPLEMENTATION-PLAN.md Tahap 3).

   Bentuk data per kategori: { id, title:{id,en}, note:{id,en}, items: [
     { name:{id,en}, desc:{id,en}, price?, variants?:[{label:{id,en},price}],
       tags?:[string], img? }
   ]}
   MENU_TAGS (ikon + label tiap tag diet/alergen) tetap statis di sini —
   ini kosakata UI tetap, bukan data yang berubah-ubah oleh admin.
   ============================================================ */

/* Sama seperti rooms.js: Blade meng-assign `window.MENU_CATEGORIES` (bukan
   const/let), baris ini satu-satunya deklarasi lexical-nya di halaman. */
const MENU_CATEGORIES = window.MENU_CATEGORIES || [];

const MENU_TAGS = {
  vegetarian: { id: "Vegetarian", en: "Vegetarian", ic: "🥗" },
  vegan:      { id: "Vegan", en: "Vegan", ic: "🌱" },
  dairyfree:  { id: "Bebas susu", en: "Dairy free", ic: "🥛" },
  mild:       { id: "Tidak pedas", en: "Mild", ic: "🌶️" },
  coriander:  { id: "Ketumbar", en: "Coriander", ic: "🌿" },
  fish:       { id: "Ikan", en: "Fish", ic: "🐟" },
  shellfish:  { id: "Kerang", en: "Shellfish", ic: "🦐" },
  peanuts:    { id: "Kacang tanah", en: "Peanuts", ic: "🥜" },
  treenuts:   { id: "Kacang pohon", en: "Tree nuts", ic: "🌰" },
  raw:        { id: "Mentah", en: "Raw", ic: "🔪" },
};

/* L(obj) didefinisikan di js/i18n.js (helper bilingual {id,en}) */

function priceCell(item) {
  if (item.variants && item.variants.length) {
    return `<div class="menu-prices">${item.variants
      .map((v) => `<span><i>${L(v.label)}</i> ${formatIDR(v.price)}</span>`)
      .join("")}</div>`;
  }
  return `<div class="menu-price">${formatIDR(item.price)}</div>`;
}

function tagPills(tags) {
  if (!tags || !tags.length) return "";
  return `<div class="menu-tags">${tags
    .map((tg) => MENU_TAGS[tg] ? `<span class="menu-tag">${MENU_TAGS[tg].ic} ${L(MENU_TAGS[tg])}</span>` : "")
    .join("")}</div>`;
}

function renderMenu() {
  const root = document.getElementById("menuRoot");
  if (!root) return;

  if (!MENU_CATEGORIES.length) {
    root.innerHTML = `<p class="center muted-note">—</p>`;
    return;
  }

  const chips = MENU_CATEGORIES.map(
    (c) => `<a href="#cat-${c.id}" class="menu-chip">${L(c.title)}</a>`
  ).join("");

  const sections = MENU_CATEGORIES.map((c) => `
    <div class="menu-cat" id="cat-${c.id}">
      <div class="menu-cat__head">
        <h2>${L(c.title)}</h2>
        ${L(c.note) ? `<p>${L(c.note)}</p>` : ""}
      </div>
      <div class="menu-items">
        ${c.items.map((it) => `
          <div class="menu-item">
            ${it.img ? `<img src="${it.img}" alt="${L(it.name)}" loading="lazy" />` : `<div class="menu-item__noimg">🍽️</div>`}
            <div class="menu-item__body">
              <div class="menu-item__top">
                <h4>${L(it.name)}</h4>
                ${priceCell(it)}
              </div>
              <p class="menu-item__desc">${L(it.desc)}</p>
              ${tagPills(it.tags)}
            </div>
          </div>`).join("")}
      </div>
    </div>`).join("");

  root.innerHTML = `<div class="menu-chips">${chips}</div>${sections}`;
}

document.addEventListener("DOMContentLoaded", renderMenu);
document.addEventListener("langchange", renderMenu);
