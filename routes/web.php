<?php

use App\Http\Controllers\BookingPageController;
use App\Http\Controllers\BookingResultController;
use App\Http\Controllers\GalleryPageController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ManagePageController;
use App\Http\Controllers\MenuController;
use Illuminate\Support\Facades\Route;

// Situs publik — menarik katalog dari DB (IMPLEMENTATION-PLAN.md Tahap 3).
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/menu', [MenuController::class, 'index'])->name('menu');
Route::get('/booking', [BookingPageController::class, 'index'])->name('booking');

// Galeri Pengalaman — grid lengkap "Jelajahi Semua" (6 Jul 2026, dipindah
// dari landing page). Landing tetap punya teaser "Sorotan", lihat HomeController.
Route::get('/galeri', [GalleryPageController::class, 'index'])->name('gallery');

// IMPLEMENTATION-PLAN.md Tahap 6 (titik MVP) — lookup kode+email lewat
// POST /api/v1/bookings/lookup (public/js/manage.js). Cancel-request belum
// aktif di sini, itu Tahap 7 bersamaan Resource admin.
Route::get('/manage', [ManagePageController::class, 'index'])->name('manage');

// Tujuan success_redirect_url/failure_redirect_url Xendit (BOOKING-FLOW.md
// §4.2/§4.3) — SENGAJA tidak query DB sama sekali (lihat BookingResultController):
// redirect di browser tamu BUKAN sumber kebenaran status bayar (itu tetap
// webhook invoice.paid), jadi halaman ini murni UX/pesan, bukan status resmi.
Route::get('/booking/success', [BookingResultController::class, 'success'])->name('booking.success');
Route::get('/booking/failed', [BookingResultController::class, 'failed'])->name('booking.failed');
