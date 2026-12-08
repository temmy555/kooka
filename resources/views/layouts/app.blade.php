<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>@yield('title', 'KOOKA Residence Surabaya — Cozy & Peaceful Stay')</title>
  <meta name="description" content="@yield('description', 'KOOKA Residence Surabaya — penginapan tenang & nyaman di Darmo Permai Selatan. Pesan villa & kamar dengan mudah, bayar aman lewat Xendit.')" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="{{ asset('css/style.css') }}" />
  @stack('head')
</head>
<body>

  {{-- ===== Header (sama di semua halaman) ===== --}}
  <header class="header">
    <div class="container">
      <a href="{{ route('home') }}" class="brand">
        <img class="brand__logo" src="https://static.wixstatic.com/media/043a56_81105967f67b488abd56fe976db7c357~mv2.png/v1/fill/w_520,h_180,al_c,q_90,enc_auto/file.png" alt="KOOKA Residence Surabaya" />
      </a>

      <nav class="nav">
        {{-- "Beranda" sengaja tidak diulang di sini — klik logo sudah
             berfungsi sebagai link ke home (konvensi umum), menghemat satu
             slot di nav yang sudah padat (6 Jul 2026, header terlihat sesak
             setelah "Galeri" ditambahkan). Tetap ada di footer. --}}
        <a href="{{ route('home') }}#rooms" data-i18n="nav.rooms">Kamar</a>
        <a href="{{ route('home') }}#services" data-i18n="nav.services">Layanan</a>
        <a href="{{ route('menu') }}" data-i18n="nav.menu">Menu</a>
        <a href="{{ route('gallery') }}" data-i18n="nav.gallery">Galeri</a>
        <a href="{{ route('home') }}#location" data-i18n="nav.location">Lokasi</a>
        <a href="{{ route('home') }}#contact" data-i18n="nav.contact">Kontak</a>
        <a href="{{ route('manage') }}" data-i18n="nav.manage">Kelola Pesanan</a>
        <a href="{{ route('booking') }}" class="btn btn--primary" data-i18n="nav.book">Pesan Sekarang</a>
      </nav>

      <div class="header__actions">
        <select class="currency-select" id="currencySelect" aria-label="Currency">
          <option value="IDR">IDR</option>
          <option value="USD">USD</option>
          <option value="SGD">SGD</option>
          <option value="AUD">AUD</option>
        </select>
        <div class="lang-toggle">
          <button data-lang="id" class="active">ID</button>
          <button data-lang="en">EN</button>
        </div>
        <button class="nav-toggle" aria-label="Menu"><span></span><span></span><span></span></button>
      </div>
    </div>
  </header>

  @yield('content')

  {{-- ===== Footer (sama di semua halaman) ===== --}}
  <footer class="footer">
    <div class="container">
      <div class="footer__grid">
        <div class="footer__brand">
          <div class="brand">
            <span class="brand__mark">K</span>
            <span class="brand__name">KOOKA<small>Residence Surabaya</small></span>
          </div>
          <p data-i18n="footer.tagline">Tempat retret tenang untuk momen-momen lembut Anda di Surabaya.</p>
          <div class="socials">
            <a href="https://instagram.com" target="_blank" rel="noopener" aria-label="Instagram" data-social="instagram">IG</a>
            <a href="https://facebook.com" target="_blank" rel="noopener" aria-label="Facebook" data-social="facebook">FB</a>
            <a href="https://tiktok.com" target="_blank" rel="noopener" aria-label="TikTok" data-social="tiktok">TT</a>
            <a href="#" data-wa aria-label="WhatsApp" data-social="whatsapp">WA</a>
          </div>
        </div>
        <div>
          <h4 data-i18n="footer.explore">Jelajahi</h4>
          <div class="footer__links">
            <a href="{{ route('home') }}#home" data-i18n="nav.home">Beranda</a>
            <a href="{{ route('home') }}#rooms" data-i18n="nav.rooms">Kamar</a>
            <a href="{{ route('home') }}#services" data-i18n="nav.services">Layanan</a>
            <a href="{{ route('menu') }}" data-i18n="nav.menu">Menu</a>
            <a href="{{ route('gallery') }}" data-i18n="nav.gallery">Galeri</a>
            <a href="{{ route('home') }}#location" data-i18n="nav.location">Lokasi</a>
            <a href="{{ route('booking') }}" data-i18n="nav.book">Pesan Sekarang</a>
            <a href="{{ route('manage') }}" data-i18n="nav.manage">Kelola Pesanan</a>
          </div>
        </div>
        <div>
          <h4 data-i18n="footer.contact">Kontak</h4>
          <div class="footer__links">
            <a href="#" data-wa>+62 838-3145-5142</a>
            <a href="mailto:hello@kookaresidencesurabaya.com">hello@kookaresidence...</a>
            <span>Jl. Darmo Permai Selatan XVI/28</span>
            <span>Surabaya, Jawa Timur</span>
          </div>
        </div>
      </div>
      <div class="footer__bottom">
        <span data-i18n="footer.rights">© 2026 KOOKA Residence. Hak cipta dilindungi.</span>
        <span>Surabaya, East Java, Indonesia</span>
      </div>
    </div>
  </footer>

  <a href="#" data-wa class="wa-float" aria-label="WhatsApp">💬</a>

  @stack('data-before-scripts')

  <script src="{{ asset('js/currency.js') }}"></script>
  <script src="{{ asset('js/rooms.js') }}"></script>
  <script src="{{ asset('js/gallery.js') }}"></script>
  <script src="{{ asset('js/i18n.js') }}"></script>
  <script src="{{ asset('js/main.js') }}"></script>
  @stack('scripts')
</body>
</html>
