<?php

use App\Http\Controllers\Api\AvailabilityController;
use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Api\BookingLookupController;
use App\Http\Controllers\Api\CancellationRequestController;
use App\Http\Controllers\Api\XenditWebhookController;
use Illuminate\Support\Facades\Route;

// API-CONTRACT.md — prefix /api/v1, thin-API hanya untuk frontend KOOKA
// sendiri (bukan API publik pihak ketiga).
Route::prefix('v1')->group(function () {
    Route::post('/availability/check', [AvailabilityController::class, 'check'])
        ->middleware('throttle:availability')
        ->name('api.v1.availability.check');

    Route::post('/bookings', [BookingController::class, 'store'])
        ->middleware('throttle:bookings')
        ->name('api.v1.bookings.store');

    // API-CONTRACT.md §4 — titik paling rawan brute-force kode booking,
    // rate limit jauh lebih ketat (10/menit) daripada endpoint lain.
    Route::post('/bookings/lookup', [BookingLookupController::class, 'lookup'])
        ->middleware('throttle:bookings-lookup')
        ->name('api.v1.bookings.lookup');

    // API-CONTRACT.md §5 (Tahap 7) — sama-sama butuh kode+email, jadi
    // rate limit sama ketatnya dengan lookup.
    Route::post('/bookings/{code}/cancel-request', [CancellationRequestController::class, 'store'])
        ->middleware('throttle:bookings-lookup')
        ->name('api.v1.bookings.cancel-request');
});

// API-CONTRACT.md §6 — SENGAJA di luar prefix v1 (bukan endpoint yang
// dipanggil frontend, kontraknya milik Xendit). Rate limit lebih longgar
// karena Xendit bisa retry beberapa kali untuk event yang sama.
Route::post('/webhooks/xendit', [XenditWebhookController::class, 'handle'])
    ->middleware('throttle:xendit-webhook')
    ->name('api.webhooks.xendit');
