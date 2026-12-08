@extends('layouts.app')

@section('title', 'Menu — KOOKA Residence Surabaya')
@section('description', 'Menu makanan & minuman KOOKA Residence Surabaya — pembuka, hidangan utama, penutup, dan minuman.')

@section('content')

  {{-- ===== Page hero ===== --}}
  <section class="page-hero">
    <div class="container">
      <h1 data-i18n="menu.title">Menu Makan Malam</h1>
      <p data-i18n="menu.sub">Hidangan segar yang dipilih setiap hari, dibuat dengan penuh perhatian untuk masa inap Anda.</p>
    </div>
  </section>

  {{-- ===== Menu — ditarik dari tabel `menu_items` (MenuItem::active), lihat MenuController ===== --}}
  <section class="section">
    <div class="container">
      <div id="menuRoot">
        @if ($menuCategories->isEmpty())
          <p class="center muted-note">Belum ada menu aktif — tambahkan lewat panel admin.</p>
        @endif
      </div>
      <p class="center muted-note" style="margin-top:8px" data-i18n="menu.note">Harga dalam Rupiah dan dapat berubah sewaktu-waktu.</p>
    </div>
  </section>

@endsection

@push('data-before-scripts')
  <script>
    /* Data menu dari database (MenuItem::active, dikelompokkan per category) — MenuController.
       Dipakai oleh public/js/menu.js (renderMenu).
       Sengaja `window.X = ...` (property assignment), BUKAN `const`/`let` —
       lihat catatan di public/js/menu.js soal kenapa. */
    window.MENU_CATEGORIES = @json($menuCategories);
  </script>
@endpush

@push('scripts')
  <script src="{{ asset('js/menu.js') }}"></script>
@endpush
