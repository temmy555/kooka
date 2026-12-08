<?php

namespace Tests\Support;

use App\Services\Xendit\XenditGateway;

// TESTING-STRATEGY.md §2 — test TIDAK PERNAH memanggil API eksternal
// sungguhan. Dibind menggantikan XenditInvoiceGateway lewat
// $this->app->instance(XenditGateway::class, new FakeXenditGateway()) di
// setUp() test yang butuh BookingService. Menyimpan setiap panggilan di
// $calls supaya test bisa assert argumen yang dikirim tanpa menyentuh SDK.
class FakeXenditGateway implements XenditGateway
{
    /** @var array<int, array{external_id: string, amount_idr: int, payer_email: string, description: string, duration_seconds: int, success_redirect_url: ?string, failure_redirect_url: ?string}> */
    public array $calls = [];

    /** @var array<int, array{invoice_id: string, amount_idr: int, reason: string, idempotency_key: string}> */
    public array $refundCalls = [];

    public bool $shouldFail = false;

    // Test bisa override respons refund tanpa perlu subclass baru — default
    // 'SUCCEEDED' supaya jalur happy-path auto_card tidak perlu setup ekstra
    // di tiap test yang tidak sedang menguji kegagalan refund secara spesifik.
    public string $refundStatus = 'SUCCEEDED';

    public bool $refundShouldFail = false;

    public function createInvoice(
        string $externalId,
        int $amountIdr,
        string $payerEmail,
        string $description,
        int $durationSeconds,
        ?string $successRedirectUrl = null,
        ?string $failureRedirectUrl = null,
    ): array {
        if ($this->shouldFail) {
            throw new \RuntimeException('Simulasi gagal memanggil Xendit (test).');
        }

        $this->calls[] = [
            'external_id' => $externalId,
            'amount_idr' => $amountIdr,
            'payer_email' => $payerEmail,
            'description' => $description,
            'duration_seconds' => $durationSeconds,
            'success_redirect_url' => $successRedirectUrl,
            'failure_redirect_url' => $failureRedirectUrl,
        ];

        return [
            'invoice_id' => 'fake-invoice-'.$externalId,
            'invoice_url' => "https://checkout.xendit.co/web/fake-{$externalId}",
        ];
    }

    public function createRefund(
        string $invoiceId,
        int $amountIdr,
        string $reason,
        string $idempotencyKey,
    ): array {
        if ($this->refundShouldFail) {
            throw new \RuntimeException('Simulasi gagal memanggil Xendit Refund API (test).');
        }

        $this->refundCalls[] = [
            'invoice_id' => $invoiceId,
            'amount_idr' => $amountIdr,
            'reason' => $reason,
            'idempotency_key' => $idempotencyKey,
        ];

        return [
            'refund_id' => 'fake-refund-'.$invoiceId,
            'status' => $this->refundStatus,
        ];
    }
}
