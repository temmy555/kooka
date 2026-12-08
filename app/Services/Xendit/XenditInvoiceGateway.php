<?php

namespace App\Services\Xendit;

use GuzzleHttp\Client;
use Xendit\Invoice\CreateInvoiceRequest;
use Xendit\Invoice\InvoiceApi;

// Implementasi sungguhan XenditGateway, pakai xendit/xendit-php v7 (generasi
// OpenAPI-generator — lihat catatan di IMPLEMENTATION-PLAN.md Tahap 0/5:
// gaya pemakaiannya beda dari SDK v2.x lama yang banyak beredar di contoh).
// Key sudah di-set global sekali lewat Configuration::setXenditKey() di
// AppServiceProvider::boot(), jadi di sini cukup instansiasi InvoiceApi()
// tanpa argumen — otomatis pakai Configuration::getDefaultConfiguration().
class XenditInvoiceGateway implements XenditGateway
{
    public function createInvoice(
        string $externalId,
        int $amountIdr,
        string $payerEmail,
        string $description,
        int $durationSeconds,
        ?string $successRedirectUrl = null,
        ?string $failureRedirectUrl = null,
    ): array {
        $api = new InvoiceApi();

        // BOOKING-FLOW.md §4.2 — amount & currency SELALU IDR (satu-satunya
        // mata uang settlement sah untuk merchant Indonesia, §5.1). Daftar
        // payment_methods mengikuti contoh payload di dokumen yang sama.
        // success_redirect_url/failure_redirect_url (field ini sudah
        // diverifikasi ada di vendor/xendit/xendit-php/lib/Invoice/
        // CreateInvoiceRequest.php, bukan tebakan) mengarahkan browser tamu
        // KEMBALI ke situs KOOKA setelah bayar/gagal — BOOKING-FLOW.md §4.3
        // menegaskan ini SEMATA UX ("cek email Anda"), BUKAN sumber
        // kebenaran status bayar (itu tetap webhook `invoice.paid`).
        $request = new CreateInvoiceRequest([
            'external_id' => $externalId,
            'amount' => (float) $amountIdr,
            'currency' => 'IDR',
            'payer_email' => $payerEmail,
            'description' => $description,
            'invoice_duration' => (float) $durationSeconds,
            'payment_methods' => [
                'QRIS', 'BCA', 'BNI', 'BRI', 'MANDIRI', 'OVO', 'DANA', 'LINKAJA', 'SHOPEEPAY', 'CREDIT_CARD',
            ],
            'success_redirect_url' => $successRedirectUrl,
            'failure_redirect_url' => $failureRedirectUrl,
        ]);

        $invoice = $api->createInvoice($request);

        return [
            'invoice_id' => $invoice->getId(),
            'invoice_url' => $invoice->getInvoiceUrl(),
        ];
    }

    /**
     * SENGAJA TIDAK memakai `\Xendit\Refund\RefundApi::createRefund()` bawaan
     * SDK untuk membaca RESPONS-nya — dicek langsung ke source
     * (vendor/xendit/xendit-php/lib/Refund/Refund.php), model response SDK
     * v7 ini TIDAK memetakan field `status` sama sekali (openAPITypes-nya
     * cuma id/payment_request_id/amount/channel_code/country/currency/
     * reference_id/failure_code/refund_fee_amount/created/updated/metadata),
     * padahal field itu justru YANG PALING KITA BUTUHKAN (PENDING/SUCCEEDED/
     * FAILED — dikonfirmasi ada di docs.xendit.co & response API sungguhan).
     * Ini persis kelas bug yang sama dengan webhook `event` yang hilang
     * (lihat IMPLEMENTATION-PLAN.md Tahap 5 lanjutan #3) — SDK generated
     * code tidak selalu memetakan semua field respons API asli. Jadi di sini
     * kita bangun request-nya lewat model SDK (field REQUEST sudah
     * diverifikasi benar: invoice_id/amount/reason), tapi kirim & baca
     * RESPONS-nya sendiri lewat Guzzle mentah supaya `status` tidak hilang.
     */
    public function createRefund(
        string $invoiceId,
        int $amountIdr,
        string $reason,
        string $idempotencyKey,
    ): array {
        $client = new Client;

        $response = $client->post('https://api.xendit.co/refunds', [
            'auth' => [config('services.xendit.secret_key'), ''],
            'headers' => ['idempotency-key' => $idempotencyKey],
            'json' => [
                'invoice_id' => $invoiceId,
                'amount' => $amountIdr,
                'reason' => $reason,
            ],
        ]);

        $data = json_decode((string) $response->getBody(), true);

        return [
            'refund_id' => $data['id'],
            'status' => $data['status'] ?? 'PENDING',
        ];
    }
}
