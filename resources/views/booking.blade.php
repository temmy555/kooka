@extends('layouts.app')

@section('title', 'Pesan — KOOKA Residence Surabaya')
@section('description', 'Pesan kamar, layanan & tur KOOKA Residence Surabaya. Per malam, per jam, atau per sesi. Bayar aman lewat Xendit.')

@section('content')

  {{-- ===== Page hero ===== --}}
  <section class="page-hero">
    <div class="container">
      <h1 data-i18n="bk.title">Pesan Masa Inap Anda</h1>
      <p data-i18n="bk.sub">Pilih kamar atau layanan, tentukan jadwal, dan selesaikan pembayaran dengan aman lewat Xendit.</p>
    </div>
  </section>

  {{-- ===== Booking — katalog ditarik dari tabel rooms/services (BookingPageController), submit sungguhan ke POST /api/v1/bookings (public/js/booking.js) ===== --}}
  <section class="section">
    <div class="container">

      {{-- Steps --}}
      <div class="steps">
        <div class="step active" id="ind-1"><span class="step__num">1</span><b data-i18n="bk.step1">Pilih</b></div>
        <span class="step__sep"></span>
        <div class="step" id="ind-2"><span class="step__num">2</span><b data-i18n="bk.step2">Detail Tamu</b></div>
        <span class="step__sep"></span>
        <div class="step" id="ind-3"><span class="step__num">3</span><b data-i18n="bk.step3">Pembayaran</b></div>
      </div>

      <div class="booking-layout">
        {{-- LEFT: panels --}}
        <div>
          {{-- STEP 1 --}}
          <div class="panel" id="panel-1">
            <div class="bk-tabs" id="bkTabs">
              <button type="button" data-cat="stay" class="active" data-i18n="bk.tab_stay">Menginap</button>
              <button type="button" data-cat="service" data-i18n="bk.tab_service">Layanan &amp; Tur</button>
            </div>

            <h3 id="catalogHeading" data-i18n="bk.pickroom">1. Pilih Tipe Kamar</h3>
            <div id="catalog">
              @if ($roomsJson->isEmpty())
                <p class="cart-empty">Belum ada kamar aktif — tambahkan lewat panel admin.</p>
              @endif
            </div>

            <h3 style="margin-top:28px" data-i18n="bk.schedule">Jadwal &amp; Tamu</h3>
            <div id="scheduleFields"><!-- injected by unit --></div>

            <p class="err" style="color:var(--danger);font-size:.88rem;display:none;margin-bottom:12px"></p>
            <div style="display:flex;gap:12px;flex-wrap:wrap">
              <button type="button" class="btn btn--ghost" id="addToCart" data-i18n="bk.add">+ Tambah ke Pesanan</button>
              <button type="button" class="btn btn--primary" data-next="2" data-i18n="bk.next">Lanjut</button>
            </div>
          </div>

          {{-- STEP 2 --}}
          <div class="panel hidden" id="panel-2">
            <h3 data-i18n="bk.guestdetail">2. Detail Tamu</h3>
            <div class="form-row">
              <div class="field"><label data-i18n="bk.fname">Nama Lengkap</label><input type="text" id="g-name" /></div>
              <div class="field"><label data-i18n="bk.email">Email</label><input type="email" id="g-email" /></div>
            </div>
            <div class="field"><label data-i18n="bk.phone">No. WhatsApp</label><input type="tel" id="g-phone" placeholder="08xxxxxxxxxx" /></div>
            <div class="field"><label data-i18n="bk.note">Catatan (opsional)</label><textarea id="g-note" data-i18n-ph="bk.note_ph"></textarea></div>
            <p class="err" style="color:var(--danger);font-size:.88rem;display:none;margin-bottom:12px"></p>
            <div style="display:flex;gap:12px;flex-wrap:wrap">
              <button type="button" class="btn btn--ghost" data-back="1" data-i18n="bk.back">Kembali</button>
              <button type="button" class="btn btn--primary" data-next="3" data-i18n="bk.topay">Lanjut ke Pembayaran</button>
            </div>
          </div>

          {{-- STEP 3 — tinjau & bayar (Xendit yang menampilkan pilihan metode, bukan situs ini) --}}
          <div class="panel hidden" id="panel-3">
            <h3 data-i18n="bk.payment">3. Tinjau &amp; Bayar</h3>
            <span class="xendit-badge">🔒 <span data-i18n="bk.securedby">Pembayaran aman diproses oleh Xendit</span></span>
            <p class="muted-note" data-i18n="bk.reviewnote">Anda akan diarahkan ke halaman pembayaran aman Xendit (QRIS, Virtual Account, e-wallet, atau kartu).</p>
            <div id="reviewSummary" style="margin-top:16px"></div>
            <p class="err" style="color:var(--danger);font-size:.88rem;display:none;margin:14px 0"></p>
            <div style="display:flex;gap:12px;flex-wrap:wrap;margin-top:20px">
              <button type="button" class="btn btn--ghost" data-back="2" data-i18n="bk.back">Kembali</button>
              <button type="button" class="btn btn--sand" id="payBtn"><span data-i18n="bk.pay">Bayar</span>&nbsp;<span id="payAmount"></span></button>
            </div>
          </div>

          {{-- PROCESSING (menunggu respons POST /api/v1/bookings, lalu redirect ke invoice_url Xendit) --}}
          <div class="panel hidden" id="panel-processing">
            <div class="spinner"></div>
            <p class="center" data-i18n="bk.processing">Memproses pembayaran melalui Xendit...</p>
          </div>
        </div>

        {{-- RIGHT: summary --}}
        <aside class="summary" id="summary">
          <h3 data-i18n="bk.summary">Ringkasan Pesanan</h3>
          <div id="sumRows"></div>
          <div class="summary__total"><span data-i18n="bk.total">Total</span><b id="sum-total">Rp 0</b></div>
          <p class="muted-note" data-i18n="price.fxnote">Mata uang asing hanya perkiraan; pembayaran final dalam IDR.</p>
          <p class="muted-note">🔒 <span data-i18n="bk.securedby">Pembayaran aman diproses oleh Xendit</span></p>
        </aside>
      </div>
    </div>
  </section>

@endsection

@push('data-before-scripts')
  <script>
    /* Data katalog dari database (Room::active / Service::active) —
       BookingPageController. Sama seperti home.blade.php: window.X (bukan
       const/let) supaya tidak bentrok dengan deklarasi lexical di rooms.js
       (lihat catatan panjang di public/js/rooms.js). */
    window.ROOMS = @json($roomsJson);
    window.SERVICES = @json($servicesJson);
  </script>
@endpush

@push('head')
  {{-- flatpickr — kalender custom bertema KOOKA menggantikan popup native
       browser <input type="date/time"> yang tidak bisa diskin (lihat catatan
       panjang di public/css/style.css bagian "Flatpickr"). Hanya dimuat di
       halaman ini karena hanya booking.blade.php punya field jadwal. --}}
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/flatpickr/4.6.13/flatpickr.min.css">
@endpush

@push('scripts')
  <script src="https://cdnjs.cloudflare.com/ajax/libs/flatpickr/4.6.13/flatpickr.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/flatpickr/4.6.13/l10n/id.js"></script>
  <script src="{{ asset('js/booking.js') }}"></script>
@endpush
