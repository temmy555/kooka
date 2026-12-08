@extends('layouts.app')

@section('title', 'Galeri — KOOKA Residence Surabaya')
@section('description', 'Galeri foto & video KOOKA Residence Surabaya — suasana kamar, taman, dan momen tamu.')

@section('content')

  {{-- ===== Page hero ===== --}}
  <section class="page-hero">
    <div class="container">
      <h1 data-i18n="gallery.title">Pengalaman Tinggal di KOOKA</h1>
      <p data-i18n="gallery.sub">Suasana, kamar, dan momen tamu kami — lewat foto dan video.</p>
    </div>
  </section>

  {{-- ===== Galeri lengkap — ditarik dari tabel `gallery_items`
       (GalleryItem::active), lihat GalleryPageController. Halaman terpisah
       dari landing page (6 Jul 2026) — landing hanya punya teaser "Sorotan",
       grid ber-filter lengkap ada di sini supaya tidak menumpuk landing page. ===== --}}
  <section class="section">
    <div class="container">
      <div class="gallery-filters" id="galleryFilters"></div>
      <div class="gallery-grid" id="galleryGrid"></div>
    </div>
  </section>

  {{-- Lightbox — dipakai untuk foto & video YouTube embed (klik item galeri). --}}
  <div class="gallery-lightbox" id="galleryLightbox" hidden>
    <button type="button" class="gallery-lightbox__close" data-gallery-close aria-label="Tutup" data-i18n="gallery.close">✕</button>
    <div class="gallery-lightbox__content" id="galleryLightboxContent"></div>
  </div>

@endsection

@push('data-before-scripts')
  <script>
    /* Data galeri LENGKAP (semua item aktif, bukan cuma featured) dari
       GalleryPageController — dipakai public/js/gallery.js. Sengaja
       `window.X = ...`, BUKAN `const`/`let`, sama seperti window.ROOMS/
       window.SERVICES/window.GALLERY di home.blade.php. */
    window.GALLERY = @json($galleryJson);
  </script>
@endpush

@push('scripts')
  {{-- gallery.js sudah dimuat global lewat layouts/app.blade.php (sama
       seperti rooms.js) — di sini cukup panggil render-nya. --}}
  <script>
    document.addEventListener("DOMContentLoaded", renderGallery);
    document.addEventListener("langchange", renderGallery);
  </script>
@endpush
