@extends('layouts.app')

@section('title', ($outcome === 'success' ? 'Pembayaran Diterima' : 'Pembayaran Belum Selesai').' — KOOKA Residence Surabaya')
@section('description', 'Status pembayaran booking KOOKA Residence Surabaya.')

{{--
  Tujuan success_redirect_url/failure_redirect_url Xendit (BOOKING-FLOW.md
  §4.2-4.3) — lihat catatan panjang di BookingResultController kenapa
  halaman ini SENGAJA tidak query DB (redirect bukan sumber kebenaran
  status bayar, cuma UX). $outcome/$code datang dari controller.
--}}

@section('content')

  <section class="page-hero">
    <div class="container">
      <h1 data-i18n="{{ $outcome === 'success' ? 'bk.success_t' : 'bk.failed_t' }}">
        {{ $outcome === 'success' ? 'Pembayaran Diterima!' : 'Pembayaran Belum Selesai' }}
      </h1>
    </div>
  </section>

  <section class="section">
    <div class="container" style="max-width:640px">
      <div class="panel">
        <div class="success-box">
          <div class="big-ic" style="color: {{ $outcome === 'success' ? 'var(--ok)' : 'var(--danger)' }}">
            {{ $outcome === 'success' ? '✓' : '✕' }}
          </div>
          <p style="color:var(--muted);max-width:44ch;margin:8px auto 0" data-i18n="{{ $outcome === 'success' ? 'bk.success_d' : 'bk.failed_d' }}">
            {{ $outcome === 'success'
                ? 'Terima kasih! Kode booking Anda sudah tercatat. Kami akan mengirim email konfirmasi begitu pembayaran terverifikasi (biasanya hanya beberapa menit).'
                : 'Sepertinya pembayaran belum berhasil diselesaikan atau dibatalkan. Slot Anda masih tertahan sampai batas waktu — silakan coba bayar lagi atau hubungi kami lewat WhatsApp.' }}
          </p>

          @if ($code)
            <p style="margin-top:18px;font-size:.85rem;color:var(--muted)" data-i18n="bk.booking_code">Kode Booking</p>
            <span class="code">{{ $code }}</span>
          @endif

          <div style="margin-top:22px;display:flex;gap:12px;justify-content:center;flex-wrap:wrap">
            @if ($outcome === 'success')
              <a href="{{ route('home') }}" class="btn btn--primary" data-i18n="bk.backhome">Kembali ke Beranda</a>
            @else
              <a href="{{ route('booking') }}" class="btn btn--primary" data-i18n="bk.tryagain">Coba Pesan Lagi</a>
              <a href="#" data-wa class="btn btn--ghost">WhatsApp</a>
              <a href="{{ route('home') }}" class="btn btn--ghost" data-i18n="bk.backhome">Kembali ke Beranda</a>
            @endif
          </div>
        </div>
      </div>
    </div>
  </section>

@endsection
