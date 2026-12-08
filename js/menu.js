/* ============================================================
   KOOKA Residence — Food & Drinks Menu (bilingual, self-contained)
   Harga IDR (placeholder, mudah diedit). Foto dari menu lama.
   ============================================================ */

const IMG = (id) =>
  `https://static.wixstatic.com/media/ec845c_${id}~mv2.jpg/v1/fill/w_400,h_300,al_c,q_80,enc_auto/file.jpg`;

/* Label tag diet/alergen (ID / EN) */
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

const MENU_CATEGORIES = [
  {
    id: "appetizers",
    title: { id: "Pembuka", en: "Appetizers" },
    note: { id: "Cocok untuk berbagi", en: "Great for sharing" },
    items: [
      { name: { id: "Roti & Cocolan", en: "Bread & dips" },
        desc: { id: "Roti sourdough dengan hummus, bit, dan whipped feta", en: "Sourdough bread with hummus, beetroot & whipped feta dips" },
        price: 45000, tags: ["vegetarian"], img: IMG("bfcda5f9249c4229b29012f98be80c7f") },
      { name: { id: "Salad Hijau", en: "Green salad" },
        desc: { id: "Salad segar dengan sayuran musiman dan almond panggang", en: "A garden-fresh salad with seasonal greens and roasted almonds" },
        variants: [ { label: { id: "Kecil", en: "Small" }, price: 35000 }, { label: { id: "Sedang", en: "Medium" }, price: 55000 } ],
        tags: ["dairyfree", "mild"], img: IMG("a6e150add26341928a59a4a2210d76be") },
      { name: { id: "Sashimi Tuna", en: "Tuna sashimi" },
        desc: { id: "Tuna segar yang di-sear, herba segar, sentuhan cabai", en: "Seared fresh tuna, fresh herbs, and a touch of chili" },
        price: 45000, tags: ["coriander"], img: IMG("579903ceb1654c9ea0a22e336345dca2") },
    ],
  },
  {
    id: "mains",
    title: { id: "Hidangan Utama", en: "Mains" },
    note: { id: "Bahan dipilih segar setiap hari", en: "Sourced daily and locally" },
    items: [
      { name: { id: "Ravioli Buatan Tangan", en: "Hand-made ravioli" },
        desc: { id: "Ravioli buatan tangan isi paduan keju dengan saus pesto basil", en: "Artisanal hand-made ravioli, blend of cheeses in a basil pesto sauce" },
        price: 65000, tags: [], img: IMG("e1910e857c1b42e39b394ad9de2b8870") },
      { name: { id: "Sate Tahu", en: "Tofu skewers" },
        desc: { id: "Tahu panggang berbumbu kecap & wijen dengan sayuran panggang musiman", en: "Grilled tofu marinated in soy and sesame with seasonal roast vegetables" },
        price: 75000, tags: ["vegan"], img: IMG("0420a84b378a49e28e0b97d32c7a8282") },
      { name: { id: "Ikan Hari Ini", en: "Fish of the day" },
        desc: { id: "Ikan tangkapan segar dengan asparagus & krim ubi manis", en: "Fresh catch of the day with asparagus & a cream of sweet potato" },
        price: 80000, tags: ["fish", "shellfish"], img: IMG("5956a101ab344a2aa6181b3124131afc") },
      { name: { id: "Steak Berlapis Kacang", en: "Peanut crusted steak" },
        desc: { id: "Steak empuk sesuai selera, disajikan dengan sayuran kukus", en: "Juicy, tender steak cooked to your liking, served with steamed vegetables" },
        price: 80000, tags: ["peanuts", "raw"], img: IMG("939605a79b964c619f0ce5c24b55f632") },
      { name: { id: "Burger Klasik", en: "Classic burger" },
        desc: { id: "Burger klasik dengan selada, acar, tomat heirloom, dan kentang goreng", en: "Classic burger with lettuce, pickles, heirloom tomatoes, served with fries" },
        variants: [ { label: { id: "Jamur", en: "Mushroom" }, price: 70000 }, { label: { id: "Ayam", en: "Chicken" }, price: 75000 }, { label: { id: "Sapi", en: "Beef" }, price: 90000 } ],
        tags: [], img: IMG("bfb0d41ee594410cba7737e55da0f447") },
      { name: { id: "Schnitzel", en: "Schnitzel" },
        desc: { id: "Renyah keemasan di luar, berlapis herba dan parmesan", en: "Crisp and golden on the outside, in a herb and parmesan crumb" },
        price: 40000, tags: [], img: IMG("3cebda0fe5e34038b72c9c899b5b6d53") },
    ],
  },
  {
    id: "desserts",
    title: { id: "Hidangan Penutup", en: "Desserts" },
    note: { id: "Dibuat sendiri oleh pastry chef kami", en: "Made in house by our pastry chef" },
    items: [
      { name: { id: "Sticky Date & Es Krim", en: "Sticky date & ice cream" },
        desc: { id: "Disajikan dengan es krim vanila, saus toffee & remah kacang", en: "Served with vanilla ice cream, toffee sauce & a peanut crumble" },
        price: 70000, tags: ["vegetarian"], img: IMG("9a10415f93ca462fac597bc9a98dd82b") },
      { name: { id: "Cheesecake Klasik", en: "Classic cheesecake" },
        desc: { id: "Dilapisi selai raspberry & irisan stroberi", en: "Topped with a layer of raspberry jam & sliced strawberries" },
        price: 65000, tags: [], img: IMG("f7736b5d96034766874e1a7443445b0a") },
      { name: { id: "Pai Lemon Meringue", en: "Lemon meringue pie" },
        desc: { id: "Meringue lemon segar, remah pistachio, dengan krim chantilly", en: "Zesty lemon meringue, a pistachio crumble, served with chantilly cream" },
        price: 55000, tags: ["treenuts"], img: IMG("04af96bd7a6144e58344d9bb045883cc") },
      { name: { id: "Mousse Cokelat", en: "Chocolate mousse" },
        desc: { id: "Mousse cokelat khas kami yang lembut namun kaya rasa", en: "Our delicate, yet rich signature chocolate mousse dessert" },
        variants: [ { label: { id: "Porsi tunggal", en: "Single serve" }, price: 40000 }, { label: { id: "Porsi ganda", en: "Double serve" }, price: 70000 } ],
        tags: [], img: IMG("0cdc0dfb197843fd8ed6e9d48d80c3e8") },
      { name: { id: "Carrot Cake", en: "Carrot cake" },
        desc: { id: "Kue wortel berbumbu lembut dengan lapisan cream cheese", en: "Lightly spiced carrot cake layered with cream cheese frosting" },
        price: 55000, tags: [], img: IMG("11a5dcfa74f14b1dab1c91837f1e1c38") },
      { name: { id: "Brownie", en: "Brownie" },
        desc: { id: "Brownie hangat berisi cokelat hitam & kenari", en: "Fresh out the oven brownie filled with dark chocolate chips & walnuts" },
        price: 50000, tags: ["dairyfree"], img: IMG("c46d8fff4c8e410c816429ce6148acd8") },
    ],
  },
  {
    id: "drinks",
    title: { id: "Minuman", en: "Drinks" },
    note: { id: "", en: "" },
    items: [
      { name: { id: "Smoothie Sehat", en: "Healthy smoothie" },
        desc: { id: "Pilihan smoothie sehat untuk menyegarkan tubuh", en: "Nourish your body with our selection of healthy smoothies" },
        price: 30000, tags: [] },
      { name: { id: "Jus Segar", en: "Fresh juice" },
        desc: { id: "Perasan segar jeruk, semangka, wortel, dan jahe", en: "Freshly squeezed orange, watermelon, carrot, and ginger" },
        variants: [ { label: { id: "Kecil", en: "Small" }, price: 20000 }, { label: { id: "Sedang", en: "Medium" }, price: 30000 }, { label: { id: "Besar", en: "Large" }, price: 40000 } ],
        tags: [] },
      { name: { id: "Wine", en: "Wine" },
        desc: { id: "Pilihan merah, putih, atau rosé", en: "Choice of red, white, or rosé" },
        price: 60000, tags: [] },
      { name: { id: "Soft Drink", en: "Soft drink" },
        desc: { id: "Soda, Sprite, Pepsi & Diet Coke", en: "Soda, Sprite, Pepsi & Diet Coke" },
        price: 15000, tags: [] },
      { name: { id: "Kopi", en: "Coffee" },
        desc: { id: "Kopi sangrai lokal, diseduh sendiri", en: "Locally roasted coffee, brewed in-house" },
        price: 25000, tags: [] },
      { name: { id: "Koktail", en: "Cocktails" },
        desc: { id: "Aperol Spritz, Gin & Tonic, Mojito", en: "Aperol Spritz, Gin & Tonic, Mojito" },
        price: 45000, tags: [] },
    ],
  },
];

/* ---------- Render ---------- */
function L(obj) { return (obj && (obj[currentLang] ?? obj.id)) || ""; }

function priceCell(item) {
  if (item.variants) {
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

  // category chips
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
