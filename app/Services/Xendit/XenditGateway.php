<?php

namespace App\Services\Xendit;

// Dinding tipis di atas SDK Xendit (BOOKING-FLOW.md §4.1-4.2) — BookingService
// bergantung pada interface ini, BUKAN langsung ke kelas SDK. Dua alasan:
// (1) TESTING-STRATEGY.md §2 mewajibkan test TIDAK PERNAH memanggil API
// eksternal sungguhan — binding interface ini ke implementasi fake di test
// jauh lebih sederhana daripada mem-mock internal Guzzle client SDK; (2)
// kalau nanti pindah dari Invoices API ke Payment Sessions API (disebut
// sebagai "alternatif lanjutan" di BOOKING-FLOW.md §4.1), hanya implementasi
// ini yang berubah, BookingService tidak perlu disentuh.
interface XenditGateway
{
    /**
     * Buat invoice baru. Kembalikan bentuk minimal yang dibutuhkan
     * BookingService untuk menyimpan `bookings.xendit_invoice_id` dan
     * mengembalikan `invoice_url` ke klien (API-CONTRACT.md §3).
     *
     * @return array{invoice_id: string, invoice_url: string}
     */
    public function createInvoice(
        string $externalId,
        int $amountIdr,
        string $payerEmail,
        string $description,
        int $durationSeconds,
        ?string $successRedirectUrl = null,
        ?string $failureRedirectUrl = null,
    ): array;

    /**
     * Buat refund untuk sebuah invoice yang sudah lunas (BOOKING-FLOW.md §10,
     * dipicu CancellationService::approve() untuk booking berbayar kartu).
     * `$idempotencyKey` WAJIB unik per percobaan refund nyata (dipakai kode
     * cancellation_request) supaya retry aman tidak membuat refund ganda.
     *
     * @return array{refund_id: string, status: string} status: salah satu
     *   dari 'PENDING'/'SUCCEEDED'/'FAILED' (nilai mentah dari Xendit, belum
     *   dipetakan ke enum refunds.status — itu tanggung jawab pemanggil).
     */
    public function createRefund(
        string $invoiceId,
        int $amountIdr,
        string $reason,
        string $idempotencyKey,
    ): array;
}
