<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// ERD.md §4 (bagian `refunds`) / BOOKING-FLOW.md §10 — eksekusi refund yang
// dipicu approve cancellation_requests. `method` ditentukan OTOMATIS dari
// bookings.payment_method (kartu -> auto_card, selain itu -> manual_transfer),
// bukan pilihan admin. `amount_idr` untuk sekarang selalu total penuh —
// kebijakan persentase/jendela waktu masih ditunda (memori kooka-refund-deferred).
class Refund extends Model
{
    protected $fillable = [
        'booking_id',
        'cancellation_request_id',
        'amount_idr',
        'method',
        'status',
        'xendit_refund_id',
        'proof_file',
        'initiated_by',
        'initiated_at',
        'completed_at',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'amount_idr' => 'integer',
            'initiated_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function cancellationRequest(): BelongsTo
    {
        return $this->belongsTo(CancellationRequest::class);
    }

    public function initiatedBy(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'initiated_by');
    }
}
