@extends('layouts.app')

@section('title', 'Kelola Pesanan — KOOKA Residence Surabaya')
@section('description', 'Lihat detail pesanan KOOKA Residence Surabaya dengan kode booking dan email Anda.')

{{--
  IMPLEMENTATION-PLAN.md Tahap 6+7 — lookup via kode+email lewat POST
  /api/v1/bookings/lookup, dan (kalau `can_request_cancellation` true) form
  pengajuan pembatalan via POST /api/v1/bookings/{code}/cancel-request.
  Keduanya di public/js/manage.js, BUKAN localStorage seperti prototipe
  manage.html lama. Persetujuan pembatalan tetap wewenang admin (panel
  Filament, CancellationService) — halaman ini hanya mengajukan permintaan.
--}}

@section('content')

  <section class="page-hero">
    <div class="container">
      <h1 data-i18n="mg.title">Kelola Pesanan</h1>
      <p data-i18n="mg.sub">Masukkan kode booking dan email yang Anda gunakan saat memesan untuk melihat detail pesanan.</p>
    </div>
  </section>

  <section class="section">
    <div class="container" style="max-width:680px">
      <div class="form-card">
        <div class="form-row">
          <div class="field"><label data-i18n="mg.code">Kode Booking</label><input type="text" id="mgCode" placeholder="KOOKA-XXXXXX-XXXXX" /></div>
          <div class="field"><label data-i18n="mg.email">Email</label><input type="email" id="mgEmail" placeholder="email@contoh.com" /></div>
        </div>
        <button type="button" class="btn btn--primary btn--block" id="mgFind" data-i18n="mg.find">Cari Pesanan</button>
        <p id="mgError" style="color:var(--danger);font-size:.9rem;display:none;margin-top:14px"></p>
      </div>

      <div id="mgResult"><!-- injected --></div>
    </div>
  </section>

@endsection

@push('scripts')
  <script src="{{ asset('js/manage.js') }}"></script>
@endpush
