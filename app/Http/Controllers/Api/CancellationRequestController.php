<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\CancellationRequestException;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\CancellationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * API-CONTRACT.md §5 — POST /api/v1/bookings/{code}/cancel-request. Tamu
 * mengajukan PERMINTAAN pembatalan (bukan pembatalan instan — persetujuan
 * tetap wewenang admin, CancellationService::approve()/reject(), Tahap 7).
 * Verifikasi email cocok memakai pola IDENTIK dengan BookingLookupController
 * (404 generik "kode/email tidak cocok", tidak membedakan mana yang salah).
 */
class CancellationRequestController extends Controller
{
    public function store(Request $request, string $code, CancellationService $cancellations): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'reason' => ['required', 'string', 'max:2000'],
        ]);

        $booking = Booking::where('code', strtoupper(trim($code)))->first();

        if (! $booking || strcasecmp($booking->guest_email, $validated['email']) !== 0) {
            return response()->json([
                'error' => [
                    'code' => 'BOOKING_NOT_FOUND',
                    'message' => 'Kode booking atau email tidak cocok.',
                ],
            ], 404);
        }

        try {
            $cancellations->requestCancellation($booking, $validated['reason']);
        } catch (CancellationRequestException $e) {
            // API-CONTRACT.md §5 — 409 kalau sudah ada request `pending`
            // aktif (cegah duplikat), atau booking sudah berstatus final.
            return response()->json([
                'error' => [
                    'code' => 'CANCELLATION_NOT_ALLOWED',
                    'message' => $e->getMessage(),
                ],
            ], 409);
        }

        return response()->json([
            'status' => 'cancel_requested',
            'message' => 'Permintaan pembatalan diterima, admin akan meninjau dalam 1x24 jam.',
        ]);
    }
}
