<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\BookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

// API-CONTRACT.md §3 — POST /api/v1/bookings. Mengunci inventaris (hold) +
// membuat invoice Xendit dalam satu transaksi (BookingService::createBooking()).
// AvailabilityException dari situ ditangani secara global (409, lihat
// bootstrap/app.php withExceptions()), bukan di-catch manual di sini.
class BookingController extends Controller
{
    public function store(Request $request, BookingService $bookings): JsonResponse
    {
        $validated = $request->validate([
            'guest.name' => ['required', 'string', 'max:255'],
            'guest.email' => ['required', 'email', 'max:255'],
            'guest.phone' => ['required', 'string', 'max:50'],
            'guest.country' => ['nullable', 'string', 'max:2'],
            'note' => ['nullable', 'string', 'max:2000'],
            // Snapshot tampilan currency dari klien (js/currency.js sudah
            // menghitungnya) — server TIDAK menghitung ulang kurs, lihat
            // catatan scope di BookingService.
            'display_currency' => ['nullable', 'string', 'max:10'],
            'display_rate' => ['nullable', 'numeric'],
            'display_total' => ['nullable', 'numeric'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.bookable_type' => ['required', Rule::in(['room', 'service'])],
            'items.*.bookable_id' => [
                'required', 'integer', 'min:1',
                function ($attribute, $value, $fail) use ($request) {
                    $index = explode('.', $attribute)[1];
                    $type = $request->input("items.{$index}.bookable_type");
                    $table = $type === 'room' ? 'rooms' : 'services';

                    if (in_array($type, ['room', 'service'], true) && ! DB::table($table)->where('id', $value)->exists()) {
                        $fail('Item tidak ditemukan di katalog.');
                    }
                },
            ],
            'items.*.qty' => ['nullable', 'integer', 'min:1'],
            'items.*.checkin' => ['required_if:items.*.bookable_type,room', 'date_format:Y-m-d'],
            'items.*.checkout' => ['required_if:items.*.bookable_type,room', 'date_format:Y-m-d', 'after:items.*.checkin'],
            'items.*.date' => ['required_if:items.*.bookable_type,service', 'date_format:Y-m-d'],
            'items.*.time' => ['nullable', 'date_format:H:i'],
        ]);

        $result = $bookings->createBooking(
            guest: $validated['guest'],
            items: $validated['items'],
            note: $validated['note'] ?? null,
            displayCurrency: $validated['display_currency'] ?? null,
            displayRate: isset($validated['display_rate']) ? (float) $validated['display_rate'] : null,
            displayTotal: isset($validated['display_total']) ? (float) $validated['display_total'] : null,
        );

        $booking = $result['booking'];

        return response()->json([
            'booking_code' => $booking->code,
            'status' => $booking->status,
            'total_idr' => $booking->total_idr,
            'display_currency' => $booking->display_currency,
            'display_total' => $booking->display_total,
            'invoice_url' => $result['invoice_url'],
            'invoice_expires_at' => $booking->invoice_expires_at?->toIso8601String(),
        ], 201);
    }
}
