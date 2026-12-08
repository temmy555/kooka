<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Support\RefundPolicy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * API-CONTRACT.md §4 — POST /api/v1/bookings/lookup (Kelola Pesanan).
 * SENGAJA POST bukan GET (kode+email tidak boleh nyangkut di access
 * log/URL history sebagai query string) — dipakai `resources/views/
 * manage.blade.php` + `public/js/manage.js` (IMPLEMENTATION-PLAN.md Tahap 6).
 *
 * Cancel-request (POST /api/v1/bookings/{code}/cancel-request, API-CONTRACT
 * §5) ada di `CancellationRequestController` (Tahap 7), dibangun bersamaan
 * dengan Resource admin "Permintaan Pembatalan" (kalau dibangun terpisah
 * tanpa sisi admin, permintaan tamu akan menghilang begitu saja tanpa ada
 * yang menindaklanjuti). `can_request_cancellation` di respons ini dipakai
 * `manage.js` untuk menampilkan (atau menyembunyikan) form pengajuannya.
 */
class BookingLookupController extends Controller
{
    public function lookup(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50'],
            'email' => ['required', 'email', 'max:255'],
        ]);

        $booking = Booking::with('items')
            ->where('code', strtoupper(trim($validated['code'])))
            ->first();

        // SENGAJA tidak membedakan pesan "kode salah" vs "email salah" —
        // mencegah enumerasi kode booking oleh pihak tidak berwenang
        // (API-CONTRACT.md §4).
        if (! $booking || strcasecmp($booking->guest_email, $validated['email']) !== 0) {
            return response()->json([
                'error' => [
                    'code' => 'BOOKING_NOT_FOUND',
                    'message' => 'Kode booking atau email tidak cocok.',
                ],
            ], 404);
        }

        $canRequestCancellation = $booking->canRequestCancellation();

        return response()->json([
            'booking_code' => $booking->code,
            'status' => $booking->status,
            'guest_name' => $booking->guest_name,
            'items' => $booking->items->map(fn (BookingItem $item) => $this->mapItem($item))->values(),
            'subtotal_idr' => $booking->subtotal_idr,
            'tax_idr' => $booking->tax_idr,
            'total_idr' => $booking->total_idr,
            'display_currency' => $booking->display_currency,
            'display_total' => $booking->display_total,
            'invoice_expires_at' => $booking->invoice_expires_at?->toIso8601String(),
            'can_request_cancellation' => $canRequestCancellation,
            // Estimasi KALAU tamu mengajukan HARI INI — bukan angka final,
            // sekadar transparansi di form pembatalan (App\Support\RefundPolicy,
            // PRD.md §12 poin 1 masih default sementara). null kalau memang
            // tidak bisa mengajukan sama sekali, supaya frontend tidak perlu
            // menampilkan estimasi yang tidak relevan.
            'cancellation_refund_estimate' => $canRequestCancellation
                ? RefundPolicy::estimateForBookingNow($booking)
                : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function mapItem(BookingItem $item): array
    {
        // bookable() dipanggil sebagai METHOD, bukan properti — lihat
        // catatan panjang di BookingItemsRelationManager soal kenapa akses
        // properti (`$item->bookable`) memicu magic __get() Eloquent yang
        // salah kira method biasa ini sebagai relasi. Bisa null kalau item
        // katalog sudah dihapus/nonaktif sejak booking dibuat — pakai
        // fallback "#{id}" persis seperti panel admin.
        $catalog = $item->bookable();

        $schedule = $item->schedule_json ?? [];

        return [
            'bookable_type' => $item->bookable_type,
            'name' => $catalog
                ? ['id' => $catalog->name_id, 'en' => $catalog->name_en]
                : ['id' => "#{$item->bookable_id}", 'en' => "#{$item->bookable_id}"],
            'unit' => $item->unit,
            'qty' => $item->qty,
            'checkin' => $schedule['checkin'] ?? null,
            'checkout' => $schedule['checkout'] ?? null,
            'date' => $schedule['date'] ?? null,
            'time' => $schedule['time'] ?? null,
            'price_idr' => $item->price_idr,
            'subtotal_idr' => $item->subtotal_idr,
        ];
    }
}
