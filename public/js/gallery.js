/* ============================================================
   KOOKA Residence — Galeri Pengalaman (landing page, 5 Jul 2026)
   Data diinjeksi dari server (HomeController::mapGallery(), tabel
   `gallery_items`) lewat window.GALLERY = { items, categories } —
   pola SAMA dengan window.ROOMS/window.SERVICES di rooms.js.

   Struktur tampilan (gabungan 2 konsep yang disetujui user):
   - "Sorotan": filmstrip geser horizontal, isinya item is_featured=true
     (video biasanya ditaruh di sini, admin kontrol lewat urutan/flag).
   - "Jelajahi Semua": grid mosaik ber-filter kategori, isinya SEMUA item
     aktif (termasuk yang juga tampil di Sorotan — tidak saling eksklusif).
   ============================================================ */

const GALLERY = window.GALLERY || { items: [], categories: [] };

/* "kamar_suite" -> "Kamar Suite" — transformasi tampilan murni dari slug
   kategori bebas yang diisi admin, bukan terjemahan (sama untuk ID/EN). */
function galleryCategoryLabel(slug) {
  return String(slug)
    .replace(/[_-]+/g, " ")
    .replace(/\b\w/g, (c) => c.toUpperCase());
}

function galleryMediaThumb(item) {
  const img = item.media_url
    ? `<img src="${item.media_url}" alt="" loading="lazy" />`
    : "";
  const play = item.type === "video" ? `<span class="gallery-play">▶</span>` : "";
  const duration = item.type === "video" && item.duration
    ? `<span class="gallery-duration">${item.duration}</span>`
    : "";
  return img + play + duration;
}

function renderGallerySpotlight() {
  const row = document.getElementById("gallerySpotlight");
  const section = document.getElementById("gallerySpotlightSection");
  if (!row) return;

  const featured = GALLERY.items.filter((i) => i.featured);
  if (!featured.length) {
    if (section) section.style.display = "none";
    return;
  }
  if (section) section.style.display = "";

  row.innerHTML = featured.map((item) => `
    <div class="gallery-spotlight__card" data-gallery-id="${item.id}" data-reveal>
      ${galleryMediaThumb(item)}
      ${L(item.caption) ? `<span class="gallery-spotlight__caption">${L(item.caption)}</span>` : ""}
    </div>`
  ).join("");
  row.querySelectorAll("[data-reveal]").forEach((el) => el.classList.add("in"));
}

function renderGalleryFilters() {
  const wrap = document.getElementById("galleryFilters");
  if (!wrap) return;

  const pills = [`<button type="button" class="gallery-filter active" data-category="all">${t("gallery.filter.all")}</button>`]
    .concat(GALLERY.categories.map((c) => `<button type="button" class="gallery-filter" data-category="${c}">${galleryCategoryLabel(c)}</button>`));

  wrap.innerHTML = pills.join("");
  wrap.querySelectorAll(".gallery-filter").forEach((btn) => {
    btn.addEventListener("click", () => {
      wrap.querySelectorAll(".gallery-filter").forEach((b) => b.classList.remove("active"));
      btn.classList.add("active");
      filterGalleryGrid(btn.getAttribute("data-category"));
    });
  });
}

function renderGalleryGrid() {
  const grid = document.getElementById("galleryGrid");
  if (!grid) return;

  if (!GALLERY.items.length) {
    grid.innerHTML = `<p class="center muted-note">${t("gallery.empty")}</p>`;
    return;
  }

  grid.innerHTML = GALLERY.items.map((item) => `
    <div class="gallery-grid__item" data-gallery-id="${item.id}" data-category="${item.category}">
      ${galleryMediaThumb(item)}
    </div>`
  ).join("");
}

function filterGalleryGrid(category) {
  const grid = document.getElementById("galleryGrid");
  if (!grid) return;
  grid.querySelectorAll(".gallery-grid__item").forEach((el) => {
    const match = category === "all" || el.getAttribute("data-category") === category;
    el.hidden = !match;
  });
}

function findGalleryItem(id) {
  return GALLERY.items.find((i) => String(i.id) === String(id)) || null;
}

function openGalleryLightbox(item) {
  if (!item) return;

  // Video tanpa embed (bukan YouTube, mis. Instagram) — buka tab baru,
  // bukan lightbox kosong, karena tidak bisa di-embed sederhana.
  if (item.type === "video" && !item.embed_url) {
    if (item.video_url) window.open(item.video_url, "_blank", "noopener");
    return;
  }

  const overlay = document.getElementById("galleryLightbox");
  const content = document.getElementById("galleryLightboxContent");
  if (!overlay || !content) return;

  content.innerHTML = item.type === "video"
    ? `<iframe src="${item.embed_url}" allow="autoplay; encrypted-media" allowfullscreen title="${L(item.caption)}"></iframe>`
    : `<img src="${item.media_url}" alt="${L(item.caption)}" />`;

  overlay.hidden = false;
}

function closeGalleryLightbox() {
  const overlay = document.getElementById("galleryLightbox");
  const content = document.getElementById("galleryLightboxContent");
  if (!overlay || !content) return;
  overlay.hidden = true;
  content.innerHTML = ""; // hentikan iframe video yang sedang main
}

function initGalleryLightboxEvents() {
  const overlay = document.getElementById("galleryLightbox");
  if (!overlay || overlay.dataset.bound) return;
  overlay.dataset.bound = "1";

  overlay.addEventListener("click", (e) => {
    if (e.target === overlay || e.target.closest("[data-gallery-close]")) closeGalleryLightbox();
  });
  document.addEventListener("keydown", (e) => {
    if (e.key === "Escape") closeGalleryLightbox();
  });

  document.addEventListener("click", (e) => {
    const card = e.target.closest("[data-gallery-id]");
    if (!card) return;
    openGalleryLightbox(findGalleryItem(card.getAttribute("data-gallery-id")));
  });
}

function renderGallery() {
  renderGallerySpotlight();
  renderGalleryFilters();
  renderGalleryGrid();
  initGalleryLightboxEvents();
}
