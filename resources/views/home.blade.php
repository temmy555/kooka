@extends('layouts.app')

@section('title', 'KOOKA Residence Surabaya — Cozy & Peaceful Stay')
@section('description', 'KOOKA Residence Surabaya — penginapan tenang & nyaman di Darmo Permai Selatan. Pesan villa & kamar dengan mudah, bayar aman lewat Xendit.')

@section('content')

  {{-- ===== Hero =====
       Tahap 10 — judul/subjudul & gambar latar sekarang dari content_blocks
       (page=home), bisa diedit admin lewat CMS Landing Page. Gambar
       diresolve SERVER-SIDE (tidak berubah per bahasa, tidak butuh JS).
       Judul/subjudul TIDAK pakai data-i18n lagi (lihat cmsHeroTitle/Sub di
       bawah) — diisi lewat JS dari window.CONTENT, supaya toggle bahasa
       tidak menimpanya balik dengan string default i18n.js. --}}
  <section class="hero" id="home"
    style="background-image: linear-gradient(105deg, rgba(47,61,49,0.78) 0%, rgba(47,61,49,0.35) 55%, rgba(47,61,49,0.15) 100%), url('{{ $heroImageUrl }}'); background-size: cover; background-position: center;">
    <div class="container">
      <div class="hero__inner" data-reveal>
        <span class="hero__badge" data-i18n="hero.badge">★ Penginapan tenang di tengah kota Surabaya</span>
        <h1 id="cmsHeroTitle"></h1>
        <p id="cmsHeroSub"></p>
        <div class="hero__actions">
          <a href="#rooms" class="btn btn--sand btn--lg" data-i18n="hero.cta1">Lihat Kamar & Pesan</a>
          <a href="#" data-wa class="btn btn--ghost btn--lg" style="color:var(--cream-50);border-color:var(--cream-50)" data-i18n="hero.cta2">Hubungi via WhatsApp</a>
        </div>
      </div>
    </div>
  </section>

  {{-- ===== Features ===== --}}
  <section class="section">
    <div class="container">
      <h2 class="center" data-reveal data-i18n="feat.title">Mengapa Tamu Betah di Sini</h2>
      <div class="features" style="margin-top:48px">
        <div class="feature" data-reveal>
          <div class="feature__icon">🌿</div>
          <h3 data-i18n="feat.1.t">Suasana Asri</h3>
          <p data-i18n="feat.1.d">Taman hijau yang menenangkan dengan air mancur dan udara segar.</p>
        </div>
        <div class="feature" data-reveal>
          <div class="feature__icon">🛏️</div>
          <h3 data-i18n="feat.2.t">Kamar Bersih & Nyaman</h3>
          <p data-i18n="feat.2.d">Kamar intim dan rapi yang dirancang untuk istirahat berkualitas.</p>
        </div>
        <div class="feature" data-reveal>
          <div class="feature__icon">📍</div>
          <h3 data-i18n="feat.3.t">Lokasi Strategis</h3>
          <p data-i18n="feat.3.d">Dekat tempat makan, perbelanjaan, sekolah, dan fasilitas medis.</p>
        </div>
      </div>
    </div>
  </section>

  {{-- ===== About =====
       Tahap 10 — gambar/judul/teks dari content_blocks (page=about). Judul
       eyebrow kecil & checklist TETAP statis i18n.js (di luar cakupan
       permintaan CMS awal: gambar hero/about + judul/teks utama).

       Video looping opsional (6 Jul 2026, permintaan user) — kalau admin
       upload video lewat panel (content_blocks.video_path), tampilkan
       <video> berputar otomatis TANPA suara memakai foto sebagai poster;
       kalau belum ada video, tetap <img> biasa seperti sebelumnya (fallback
       penuh, tidak ada perubahan tampilan kalau field video dibiarkan
       kosong). `autoplay` SENGAJA tidak ditulis langsung di HTML — diisi
       lewat JS di bawah supaya bisa dicek dulu `prefers-reduced-motion`
       (tamu yang memilih "kurangi animasi" di OS mereka akan melihat video
       diam di frame poster, bukan terus bergerak). --}}
  <section class="section section--tint" id="about">
    <div class="container">
      <div class="split">
        <div class="split__media" data-reveal>
          @if ($aboutVideoUrl)
            <video class="split__media-video" muted loop playsinline poster="{{ $aboutImageUrl }}" aria-label="KOOKA Residence ambience">
              <source src="{{ $aboutVideoUrl }}" />
            </video>
          @else
            <img src="{{ $aboutImageUrl }}" alt="KOOKA Residence garden" />
          @endif
        </div>
        <div class="split__body" data-reveal>
          <p class="section-eyebrow" data-i18n="about.eyebrow">Tentang KOOKA</p>
          <h2 id="cmsAboutTitle"></h2>
          {{-- value_id/value_en berupa HTML dari RichEditor admin (Filament
               sudah sanitasi saat disimpan) — dirender lewat innerHTML di JS,
               pola yang SAMA dengan cara rooms.js/menu.js merender deskripsi
               katalog yang juga berasal dari input admin, bukan dari tamu. --}}
          <div id="cmsAboutText"></div>
          <ul class="checklist">
            <li><span class="tick">✓</span><span data-i18n="about.li1">Lingkungan asri dengan pemandangan taman hijau</span></li>
            <li><span class="tick">✓</span><span data-i18n="about.li2">Kamar bersih dan intim untuk tidur nyenyak</span></li>
            <li><span class="tick">✓</span><span data-i18n="about.li3">Beberapa menit dari kuliner, ritel, dan medis</span></li>
          </ul>
        </div>
      </div>
    </div>
  </section>

  {{-- ===== Rooms — ditarik dari tabel `rooms` (Room::active), lihat HomeController ===== --}}
  <section class="section" id="rooms">
    <div class="container">
      <div class="center" data-reveal>
        <p class="section-eyebrow" data-i18n="rooms.eyebrow">Akomodasi</p>
        <h2 data-i18n="rooms.title">Temukan Kamar Anda</h2>
        <p class="lead" data-i18n="rooms.sub">Pilih ruang yang terasa seperti rumah dan dapatkan istirahat yang Anda butuhkan.</p>
      </div>

      <div class="rooms-grid" style="margin-top:48px" id="roomsGrid">
        @if ($rooms->isEmpty())
          <p class="center muted-note">Belum ada kamar aktif — tambahkan lewat panel admin.</p>
        @endif
      </div>
    </div>
  </section>

  {{-- ===== Services — ditarik dari tabel `services` (Service::active) ===== --}}
  <section class="section section--tint" id="services">
    <div class="container">
      <div class="center" data-reveal>
        <p class="section-eyebrow" data-i18n="svcsec.eyebrow">Layanan & Pengalaman</p>
        <h2 data-i18n="svcsec.title">Lebih dari Sekadar Menginap</h2>
        <p class="lead" data-i18n="svcsec.sub">Nikmati tur kota, pelatihan, area bermain anak, dan paket pengalaman keluarga — bisa dipesan per jam, per hari, atau per sesi.</p>
      </div>
      <div class="rooms-grid" style="margin-top:48px" id="servicesGrid">
        @if ($services->isEmpty())
          <p class="center muted-note">Belum ada layanan aktif — tambahkan lewat panel admin.</p>
        @endif
      </div>
    </div>
  </section>

  {{-- ===== Galeri Pengalaman — TEASER SAJA di landing page =====
       REVISI 6 Jul 2026: grid lengkap "Jelajahi Semua" ber-filter DIPINDAH
       ke halaman terpisah /galeri (GalleryPageController) — landing page
       hanya menampilkan filmstrip "Sorotan" (item is_featured) supaya tetap
       fokus ke alur booking, sama seperti menu makanan yang juga sudah
       punya halaman sendiri. HomeController hanya mengirim item featured
       (lihat HomeController::index()), jadi section ini otomatis tersembunyi
       kalau belum ada item yang ditandai "Tampilkan di Sorotan". --}}
  <section class="section" id="gallerySpotlightSection" style="display:none">
    <div class="container">
      <div class="center" data-reveal>
        <p class="section-eyebrow" data-i18n="gallery.eyebrow">Galeri</p>
        <h2 data-i18n="gallery.title">Pengalaman Tinggal di KOOKA</h2>
        <p class="lead" data-i18n="gallery.sub">Suasana, kamar, dan momen tamu kami — lewat foto dan video.</p>
      </div>

      <div class="gallery-spotlight" id="gallerySpotlight"></div>

      <div class="center" style="margin-top:28px">
        <a href="{{ route('gallery') }}" class="btn btn--ghost" data-i18n="gallery.viewall">Lihat Semua Foto & Video</a>
      </div>
    </div>
  </section>

  {{-- Lightbox — dipakai untuk foto & video YouTube embed (klik kartu Sorotan). --}}
  <div class="gallery-lightbox" id="galleryLightbox" hidden>
    <button type="button" class="gallery-lightbox__close" data-gallery-close aria-label="Tutup" data-i18n="gallery.close">✕</button>
    <div class="gallery-lightbox__content" id="galleryLightboxContent"></div>
  </div>

  {{-- ===== Location ===== --}}
  <section class="section section--tint" id="location">
    <div class="container">
      <div class="center" data-reveal>
        <p class="section-eyebrow" data-i18n="loc.eyebrow">Lokasi</p>
        <h2 data-i18n="loc.title">Jln. Darmo Permai Selatan XVI/28, Surabaya</h2>
        <p class="lead" data-i18n="loc.sub">Berada di lingkungan aman, dekat berbagai tempat terbaik dan suasana kota yang damai.</p>
      </div>

      <div class="loc-grid">
        <div class="loc-card" data-reveal><div class="ic">☕</div><h4 data-i18n="loc.1.t">Kafe & Kuliner</h4><p data-i18n="loc.1.d"></p></div>
        <div class="loc-card" data-reveal><div class="ic">🏥</div><h4 data-i18n="loc.2.t">Rumah Sakit</h4><p data-i18n="loc.2.d"></p></div>
        <div class="loc-card" data-reveal><div class="ic">🎓</div><h4 data-i18n="loc.3.t">Sekolah & Kampus</h4><p data-i18n="loc.3.d"></p></div>
        <div class="loc-card" data-reveal><div class="ic">🛍️</div><h4 data-i18n="loc.4.t">Mall & Hiburan</h4><p data-i18n="loc.4.d"></p></div>
      </div>

      <div class="map-wrap" data-reveal>
        <iframe
          src="https://www.google.com/maps?q=Darmo%20Permai%20Selatan%20XVI%2F28%2C%20Surabaya&output=embed"
          loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="KOOKA Residence Map"></iframe>
      </div>
    </div>
  </section>

  {{-- ===== Contact ===== --}}
  <section class="section" id="contact">
    <div class="container">
      <div class="contact-grid">
        <div class="contact-info" data-reveal>
          <p class="section-eyebrow" data-i18n="contact.eyebrow">Hubungi Kami</p>
          <h2 data-i18n="contact.title">Sampaikan salam</h2>
          <p class="lead" style="margin-bottom:28px" data-i18n="contact.sub">Kirim pesan untuk memesan atau sekadar ngobrol.</p>

          <div class="line"><span class="ic">📍</span><span><b data-i18n="contact.addr">Alamat</b><span>Jl. Darmo Permai Selatan XVI/28, Surabaya, Jawa Timur, Indonesia</span></span></div>
          <div class="line"><span class="ic">💬</span><span><b data-i18n="contact.wa">WhatsApp</b><span>+62 838-3145-5142</span></span></div>
          <div class="line"><span class="ic">✉️</span><span><b data-i18n="contact.email">Email</b><span>hello@kookaresidencesurabaya.com</span></span></div>
        </div>

        <div class="form-card" data-reveal>
          <form id="contactForm">
            <div class="form-row">
              <div class="field"><label data-i18n="contact.fname">Nama Lengkap</label><input type="text" required /></div>
              <div class="field"><label data-i18n="contact.email_l">Alamat Email</label><input type="email" required /></div>
            </div>
            <div class="field">
              <label data-i18n="contact.type">Jenis Pertanyaan</label>
              <select>
                <option data-i18n="contact.type.book">Reservasi</option>
                <option data-i18n="contact.type.info">Informasi Umum</option>
                <option data-i18n="contact.type.other">Lainnya</option>
              </select>
            </div>
            <div class="field"><label data-i18n="contact.msg">Pesan</label><textarea required></textarea></div>
            <button type="submit" class="btn btn--primary btn--block" data-i18n="contact.send">Kirim Pesan</button>
            <p class="form-ok" style="display:none;color:var(--ok);margin-top:14px;font-weight:600"></p>
          </form>
        </div>
      </div>
    </div>
  </section>

@endsection

@push('data-before-scripts')
  <script>
    /* Data katalog dari database (Room::active / Service::active) — HomeController.
       Dipakai oleh public/js/rooms.js (renderRoomCards/renderServiceCards).
       Sengaja `window.X = ...` (property assignment), BUKAN `const`/`let` —
       supaya tidak bentrok dengan deklarasi lexical di rooms.js sendiri
       (lihat catatan di public/js/rooms.js). */
    window.ROOMS = @json($roomsJson);
    window.SERVICES = @json($servicesJson);
    // Tahap 10 — blok teks bilingual dari content_blocks (HomeController),
    // tiap key sudah berbentuk {id, en} siap dipakai L() (i18n.js), dengan
    // fallback teks lama sudah dibakukan server-side kalau admin belum isi.
    window.CONTENT = @json($contentJson);
    // Galeri Pengalaman (5 Jul 2026) — lihat public/js/gallery.js.
    window.GALLERY = @json($galleryJson);
  </script>
@endpush

@push('scripts')
  <script>
    function renderCmsText() {
      const heroTitle = document.getElementById("cmsHeroTitle");
      if (heroTitle) heroTitle.textContent = L(window.CONTENT.hero_title);

      const heroSub = document.getElementById("cmsHeroSub");
      if (heroSub) heroSub.textContent = L(window.CONTENT.hero_subtitle);

      const aboutTitle = document.getElementById("cmsAboutTitle");
      if (aboutTitle) aboutTitle.textContent = L(window.CONTENT.about_title);

      // about_text berupa HTML (RichEditor admin) — innerHTML, bukan textContent.
      const aboutText = document.getElementById("cmsAboutText");
      if (aboutText) aboutText.innerHTML = L(window.CONTENT.about_text);
    }

    /* Video looping (6 Jul 2026, revisi sama hari — main hanya saat terlihat)
       — generik untuk SEMUA elemen `.split__media-video` di halaman, bukan
       cuma "Tentang KOOKA" (content_blocks.video_path bisa dipakai block
       gambar lain nanti, jadi logic ini tidak boleh terikat satu section).
       Autoplay TIDAK ditulis di HTML (lihat komentar form admin) — dicek
       dulu preferensi "reduced motion" tamu di sini; kalau aktif, video
       tetap diam di frame poster selamanya, terlepas section-nya terlihat
       atau tidak (elemen video tanpa autoplay otomatis menampilkan poster).
       Kalau tidak aktif, pakai IntersectionObserver: video main HANYA saat
       section-nya minimal separuh terlihat di layar, dan pause otomatis
       begitu discroll keluar dari layar — selain terasa lebih senyap (video
       tidak "mengganggu" dari section yang sedang tidak dilihat), ini juga
       menghemat proses decode video di HP tamu yang datanya terbatas.
       Dipanggil sekali saja (bukan bagian renderLanding/langchange) karena
       video tidak berubah per bahasa. */
    function initLoopingVideos() {
      const videos = document.querySelectorAll(".split__media-video");
      if (!videos.length) return;

      const prefersReducedMotion = window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;
      if (prefersReducedMotion) return;

      if (!("IntersectionObserver" in window)) {
        // Fallback browser lawas: main sekali saat halaman dimuat, tanpa
        // pause-saat-scroll — lebih baik daripada video diam total.
        videos.forEach((video) => video.play().catch(() => {}));
        return;
      }

      const observer = new IntersectionObserver(
        (entries) => {
          entries.forEach((entry) => {
            if (entry.isIntersecting) {
              entry.target.play().catch(() => {}); // beberapa browser tetap menolak autoplay walau muted — biarkan diam di poster.
            } else {
              entry.target.pause();
            }
          });
        },
        { threshold: 0.5 },
      );

      videos.forEach((video) => observer.observe(video));
    }

    function renderLanding() { renderRoomCards(); renderServiceCards(); renderCmsText(); renderGallery(); }
    document.addEventListener("DOMContentLoaded", renderLanding);
    document.addEventListener("DOMContentLoaded", initLoopingVideos);
    document.addEventListener("langchange", renderLanding);
  </script>
@endpush
