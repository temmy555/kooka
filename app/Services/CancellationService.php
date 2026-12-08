<?php

namespace App\Services;

use App\Exceptions\CancellationRequestException;
use App\Models\Admin;
use App\Models\Booking;
use App\Models\CancellationRequest;
use App\Models\Refund;
use App\Notifications\CancellationApproved;
use App\Notifications\CancellationRejected;
use App\Services\Xendit\XenditGateway;
use App\Support\RefundPolicy;
use Carbon\CarbonImmutable;
use Illuminate\Notifications\Notification as NotificationClass;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use LogicException;
use Throwable;

/**
 * BOOKING-FLOW.md §10 / ADMIN-PANEL.md §3.2-3.3 — alur pembatalan & refund.
 * Tamu HANYA mengajukan (`requestCancellation`); persetujuan/penolakan dan
 * eksekusi refund SELALU keputusan admin (`approve`/`reject`), tidak pernah
 * otomatis dari sisi tamu. `approve()` membuat baris `refunds` dan, untuk
 * booking berbayar kartu, MEMANGGIL Xendit Refund API sungguhan secara
 * sinkron — untuk QRIS/VA/e-wallet, refund tetap `pending` menunggu admin
 * transfer manual di luar sistem (`markManualTransferCompleted()`).
 */
class CancellationService
{
    public function __construct(
        private AvailabilityService $availability,
        private BookingService $bookings,
        private XenditGateway $xendit,
    ) {}

    /**
     * @throws CancellationRequestException Booking sudah final (checked_out/
     *   cancelled) atau sudah ada permintaan `pending` aktif (API-CONTRACT.md §5).
     */
    public function requestCancellation(Booking $booking, string $reason): CancellationRequest
    {
        return DB::transaction(function () use ($booking, $reason) {
            // Lock + cek ULANG di dalam transaksi (bukan cuma di controller)
            // — mencegah race dua request cancel-request nyaris bersamaan
            // untuk booking yang sama sama-sama lolos pengecekan awal.
            $fresh = Booking::where('id', $booking->id)->lockForUpdate()->first();

            if (! $fresh->canRequestCancellation()) {
                throw new CancellationRequestException();
            }

            return CancellationRequest::create([
                'booking_id' => $fresh->id,
                'reason' => $reason,
                'requested_at' => CarbonImmutable::now(),
                'status' => 'pending',
            ]);
        });
    }

    /**
     * ADMIN-PANEL.md §3.2 — Setujui: status request -> approved, booking ->
     * cancelled, inventaris dilepas, baris `refunds` dibuat. Panggilan Xendit
     * (untuk method auto_card) SENGAJA tetap di dalam transaksi yang sama
     * seperti BookingService::createBooking() — konsisten dengan preseden
     * proyek ini: lebih penting menjamin approval+refund selalu konsisten
     * satu sama lain daripada menghindari lock lama saat panggilan HTTP.
     * Kegagalan panggilan Xendit TIDAK membatalkan approval (di-catch di
     * executeAutoCardRefund()) — booking tetap `cancelled`, refund tercatat
     * `failed` untuk ditindaklanjuti admin manual.
     *
     * @param  ?int  $amountIdrOverride  Kalau diisi (dari form admin di
     *   Filament), dipakai APA ADANYA — memberi admin ruang untuk kasus
     *   khusus (mis. goodwill refund penuh walau lewat jendela waktu).
     *   Kalau null, dihitung otomatis dari RefundPolicy (default sementara,
     *   PRD.md §12 poin 1 masih terbuka — lihat komentar panjang di
     *   App\Support\RefundPolicy).
     *
     * @throws CancellationRequestException Request sudah diputuskan sebelumnya (bukan pending lagi).
     */
    public function approve(CancellationRequest $request, Admin $admin, ?string $adminNote = null, ?int $amountIdrOverride = null): Refund
    {
        return DB::transaction(function () use ($request, $admin, $adminNote, $amountIdrOverride) {
            $lockedRequest = CancellationRequest::where('id', $request->id)->lockForUpdate()->first();

            if ($lockedRequest->status !== 'pending') {
                throw new CancellationRequestException('Permintaan ini sudah diputuskan sebelumnya.');
            }

            $booking = Booking::where('id', $lockedRequest->booking_id)->lockForUpdate()->first();

            $lockedRequest->update([
                'status' => 'approved',
                'admin_note' => $adminNote,
                'resolved_by' => $admin->id,
                'resolved_at' => CarbonImmutable::now(),
            ]);

            $booking->update(['status' => 'cancelled']);

            $this->availability->release($this->bookings->itemsFromBooking($booking));

            $method = $this->refundMethodFor($booking);

            $days = RefundPolicy::daysBeforeCheckin($booking, $lockedRequest->requested_at);
            $policyPercentage = RefundPolicy::percentageFor($days);
            $amountIdr = $amountIdrOverride ?? (int) round($booking->total_idr * $policyPercentage / 100);

            $refund = Refund::create([
                'booking_id' => $booking->id,
                'cancellation_request_id' => $lockedRequest->id,
                'amount_idr' => $amountIdr,
                'method' => $method,
                'status' => 'pending',
                'initiated_by' => $admin->id,
                'initiated_at' => CarbonImmutable::now(),
                // Dicatat otomatis supaya kelihatan di panel KENAPA jumlahnya
                // segitu (tier kebijakan sementara), terutama kalau admin
                // TIDAK override manual — auditability, bukan cuma angka polos.
                'note' => "Kebijakan refund otomatis: diajukan H-{$days} sebelum check-in, tier {$policyPercentage}% dari total (Rp".number_format($booking->total_idr, 0, ',', '.').').'
                    .($amountIdrOverride !== null && $amountIdrOverride !== (int) round($booking->total_idr * $policyPercentage / 100)
                        ? ' Jumlah DIUBAH MANUAL oleh admin saat approve.'
                        : ''),
            ]);

            if ($method === 'auto_card') {
                $this->executeAutoCardRefund($refund->fresh(), $booking);
            }

            $this->sendGuestNotification($booking, new CancellationApproved($booking, $refund->fresh()));

            return $refund->fresh();
        });
    }

    /**
     * ADMIN-PANEL.md §3.2 — Tolak: booking TIDAK disentuh (kembali seperti
     * sebelumnya apa adanya, bukan status baru), hanya request yang berubah.
     *
     * @throws CancellationRequestException Request sudah diputuskan sebelumnya.
     */
    public function reject(CancellationRequest $request, Admin $admin, string $adminNote): void
    {
        DB::transaction(function () use ($request, $admin, $adminNote) {
            $lockedRequest = CancellationRequest::where('id', $request->id)->lockForUpdate()->first();

            if ($lockedRequest->status !== 'pending') {
                throw new CancellationRequestException('Permintaan ini sudah diputuskan sebelumnya.');
            }

            $lockedRequest->update([
                'status' => 'rejected',
                'admin_note' => $adminNote,
                'resolved_by' => $admin->id,
                'resolved_at' => CarbonImmutable::now(),
            ]);

            $this->sendGuestNotification($lockedRequest->booking, new CancellationRejected($lockedRequest->booking, $adminNote));
        });
    }

    /**
     * ADMIN-PANEL.md §3.3 — "Tandai Sudah Ditransfer": admin SUDAH transfer
     * manual di luar sistem (bank/e-wallet sendiri — SISTEM TIDAK PERNAH
     * mengeksekusi transfer), lalu upload bukti di sini untuk mencatatnya.
     */
    public function markManualTransferCompleted(Refund $refund, string $proofFilePath): void
    {
        DB::transaction(function () use ($refund, $proofFilePath) {
            $locked = Refund::where('id', $refund->id)->lockForUpdate()->first();

            if ($locked->method !== 'manual_transfer') {
                throw new LogicException('Refund ini bukan jalur manual_transfer, tidak bisa ditandai lewat aksi ini.');
            }

            if ($locked->status === 'completed') {
                return; // sudah selesai sebelumnya — idempoten, no-op.
            }

            $locked->update([
                'status' => 'completed',
                'proof_file' => $proofFilePath,
                'completed_at' => CarbonImmutable::now(),
            ]);

            Booking::where('id', $locked->booking_id)->update(['status' => 'refunded']);
        });
    }

    private function executeAutoCardRefund(Refund $refund, Booking $booking): void
    {
        try {
            $result = $this->xendit->createRefund(
                invoiceId: (string) $booking->xendit_invoice_id,
                amountIdr: $refund->amount_idr,
                reason: 'CANCELLATION',
                // Idempotency key stabil per cancellation_request — retry
                // aman (mis. timeout jaringan) tidak memicu refund ganda di
                // sisi Xendit untuk approval yang sama.
                idempotencyKey: 'kooka-refund-'.$refund->cancellation_request_id,
            );

            $status = match (strtoupper((string) $result['status'])) {
                'SUCCEEDED' => 'completed',
                'FAILED' => 'failed',
                default => 'processing', // PENDING atau nilai lain yang belum dikenal
            };

            $refund->update([
                'xendit_refund_id' => $result['refund_id'],
                'status' => $status,
                'completed_at' => $status === 'completed' ? CarbonImmutable::now() : null,
            ]);

            if ($status === 'completed') {
                $booking->update(['status' => 'refunded']);
            } else {
                // BOOKING-FLOW.md §10.4 mengakui webhook refund terpisah
                // BELUM didesain penuh (sama seperti WA provider — dicatat
                // eksplisit, bukan diam-diam terlewat). Untuk sekarang,
                // status 'processing' butuh admin memantau manual lewat
                // dashboard Xendit sampai mekanisme itu dibangun.
                Log::channel('booking')->warning("Refund booking {$booking->code}: status Xendit '{$result['status']}' (bukan langsung SUCCEEDED) — belum ada webhook refund terpisah, admin perlu memantau manual via dashboard Xendit.");
            }
        } catch (Throwable $e) {
            $refund->update([
                'status' => 'failed',
                'note' => 'Panggilan Xendit Refund API gagal: '.$e->getMessage(),
            ]);
            Log::channel('booking')->error("Refund booking {$booking->code} GAGAL dipanggil ke Xendit ({$e->getMessage()}) — booking tetap 'cancelled', butuh intervensi admin manual untuk refund.");
        }
    }

    /**
     * BOOKING-FLOW.md §10.3 — kartu (`CREDIT_CARD`, field payment_method
     * Xendit — lihat XenditInvoiceGateway) punya jalur refund API resmi yang
     * andal; QRIS/VA/e-wallet tidak selalu mendukung refund otomatis ke
     * rekening asal via API, jadi manual_transfer. `str_contains` (bukan
     * `===` ketat) sengaja dipakai untuk tahan variasi penamaan Xendit.
     */
    private function refundMethodFor(Booking $booking): string
    {
        return str_contains(strtoupper((string) $booking->payment_method), 'CARD')
            ? 'auto_card'
            : 'manual_transfer';
    }

    private function sendGuestNotification(Booking $booking, NotificationClass $notification): void
    {
        Notification::route('mail', $booking->guest_email)->notify($notification);
    }
}
