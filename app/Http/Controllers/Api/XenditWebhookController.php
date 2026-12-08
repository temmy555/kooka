<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\XenditEvent;
use App\Services\BookingService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

// API-CONTRACT.md §6 / BOOKING-FLOW.md §4.3 — POST /api/webhooks/xendit.
// TIDAK dipanggil frontend, tidak butuh CSRF (routes/api.php sudah di luar
// grup middleware `web` yang punya VerifyCsrfToken, jadi tidak perlu
// pengecualian eksplisit tambahan).
class XenditWebhookController extends Controller
{
    public function handle(Request $request, BookingService $bookings): JsonResponse
    {
        // TESTING-STRATEGY.md §5.2 #3 — token salah/tidak ada -> 401, JANGAN
        // sentuh data booking sama sekali (dicek sebelum apa pun yang lain).
        $expectedToken = config('services.xendit.webhook_token');
        $givenToken = $request->header('x-callback-token');

        if (blank($expectedToken) || ! hash_equals((string) $expectedToken, (string) $givenToken)) {
            Log::channel('xendit')->warning('Webhook Xendit ditolak — x-callback-token tidak cocok.', [
                'ip' => $request->ip(),
            ]);

            return response()->json(['error' => ['code' => 'INVALID_WEBHOOK_TOKEN', 'message' => 'Token webhook tidak valid.']], 401);
        }

        $payload = $request->all();
        $eventId = (string) ($payload['id'] ?? '');
        $type = (string) ($payload['event'] ?? '');

        // BUG NYATA ditemukan 2026-07-05 lewat payload sandbox asli: webhook
        // Invoice Xendit TIDAK PERNAH mengirim field `event` sama sekali —
        // body-nya langsung objek Invoice apa adanya (id, external_id,
        // status, paid_amount, dst — lihat storage/logs/xendit-2026-07-05.log
        // & docs.xendit.co). Beda dari asumsi awal (fixture test kita pakai
        // 'event' => 'invoice.paid' buatan sendiri, bukan bentuk asli).
        // Akibatnya $type selalu '' untuk webhook Invoice sungguhan -> match()
        // di bawah selalu jatuh ke default -> status booking TIDAK PERNAH
        // ter-update meski token & external_id valid. Fallback: kalau tidak
        // ada `event`, turunkan dari field `status` yang memang selalu ada
        // di webhook Invoice.
        if ($type === '' && array_key_exists('status', $payload)) {
            $type = match (strtoupper((string) $payload['status'])) {
                'PAID', 'SETTLED' => 'invoice.paid',
                'EXPIRED' => 'invoice.expired',
                default => 'invoice.'.strtolower((string) $payload['status']),
            };
        }

        if ($eventId === '') {
            // Payload tidak punya id sama sekali — tidak bisa diidentifikasi
            // untuk idempotensi. Log & tetap balas 200 (TESTING-STRATEGY.md
            // §5.2 #7 — jangan crash karena field asing/hilang), tidak ada
            // efek samping yang bisa diproses tanpa event_id.
            Log::channel('xendit')->warning('Webhook Xendit tanpa field id — diabaikan.', ['payload' => $payload]);

            return response()->json(['received' => true]);
        }

        Log::channel('xendit')->info("Webhook Xendit diterima: {$type} ({$eventId})", ['payload' => $payload]);

        // Idempotensi UTAMA: coba INSERT baris event dulu. Kalau gagal
        // karena unique constraint, event ini SUDAH pernah diproses —
        // berhenti di sini, jangan ulangi efek samping apa pun
        // (TESTING-STRATEGY.md §5.2 #2, AVAILABILITY.md §9).
        try {
            $event = XenditEvent::create([
                'event_id' => $eventId,
                'type' => $type,
                'payload_json' => $payload,
            ]);
        } catch (UniqueConstraintViolationException) {
            Log::channel('xendit')->info("Webhook Xendit {$eventId} sudah pernah diproses sebelumnya — diabaikan (idempoten).");

            return response()->json(['received' => true]);
        }

        $externalId = (string) ($payload['external_id'] ?? '');

        match ($type) {
            'invoice.paid' => $bookings->markPaidFromWebhook($externalId, $payload['payment_method'] ?? null),
            'invoice.expired' => $this->handleExpired($externalId, $bookings),
            // Tipe event lain (mis. invoice.pending, produk selain Invoice
            // di masa depan) -> sudah tercatat di xendit_events untuk audit,
            // tidak ada aksi lebih lanjut yang didefinisikan sekarang.
            default => Log::channel('xendit')->info("Tipe event Xendit '{$type}' belum ditangani secara khusus — hanya dicatat."),
        };

        $event->update(['processed_at' => now()]);

        return response()->json(['received' => true]);
    }

    private function handleExpired(string $externalId, BookingService $bookings): void
    {
        $booking = Booking::where('code', $externalId)->first();

        if (! $booking) {
            Log::channel('xendit')->warning("Webhook invoice.expired untuk kode booking yang tidak ditemukan: {$externalId}");

            return;
        }

        // expireBooking() sendiri no-op kalau status booking sudah bukan
        // `hold` (mis. sudah `paid` duluan — TESTING-STRATEGY.md §5.2 #4,
        // event yang datang terlambat/salah urutan tidak boleh menimpa).
        $bookings->expireBooking($booking);
    }
}
