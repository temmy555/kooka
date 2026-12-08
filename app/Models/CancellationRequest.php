<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// ERD.md §4 / ADMIN-PANEL.md §3.2 — permintaan pembatalan dari tamu, BUKAN
// pembatalan instan. `status` pending -> approved/rejected, hanya admin yang
// mengubahnya (Tahap 7, belum dibangun). Booking.status TIDAK otomatis
// berubah saat baris ini dibuat (API-CONTRACT.md §5) — tetap seperti semula
// sampai admin approve.
class CancellationRequest extends Model
{
    protected $fillable = [
        'booking_id',
        'reason',
        'requested_at',
        'status',
        'admin_note',
        'resolved_by',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'requested_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'resolved_by');
    }

    public function refund(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Refund::class);
    }
}
