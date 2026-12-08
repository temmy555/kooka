<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

// ERD.md §4 / BOOKING-FLOW.md §3 — pesanan tamu. `status` mengikuti state
// machine: hold -> paid/confirmed -> checked_in -> checked_out, atau
// hold -> expired, atau -> cancel_requested -> cancelled -> refunded/
// partially_refunded (cancel/refund itu sendiri baru Tahap 7). `display_*`
// adalah SNAPSHOT estimasi mata uang tamu saat checkout (BOOKING-FLOW.md
// §5.2), diterima apa adanya dari klien (yang sudah menghitungnya lewat
// public/js/currency.js) — bukan dihitung ulang server, karena tujuannya
// konsistensi dengan yang tamu lihat saat itu, bukan akurasi real-time.
class Booking extends Model
{
    protected $fillable = [
        'code',
        'guest_name',
        'guest_email',
        'guest_phone',
        'guest_country',
        'note',
        'status',
        'subtotal_idr',
        'tax_idr',
        'total_idr',
        'display_currency',
        'display_rate',
        'display_total',
        'payment_method',
        'xendit_invoice_id',
        'invoice_expires_at',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'subtotal_idr' => 'integer',
            'tax_idr' => 'integer',
            'total_idr' => 'integer',
            'display_rate' => 'decimal:4',
            'display_total' => 'decimal:2',
            'invoice_expires_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(BookingItem::class);
    }

    public function cancellationRequests(): HasMany
    {
        return $this->hasMany(CancellationRequest::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    /**
     * API-CONTRACT.md §4 — dasar `can_request_cancellation`: booking yang
     * statusnya sudah final (checked_out/cancelled) TIDAK BISA diajukan
     * pembatalan lagi, begitu juga kalau sudah ada permintaan `pending` yang
     * belum diputuskan admin (cegah tamu spam ajukan berkali-kali).
     */
    public function canRequestCancellation(): bool
    {
        if (in_array($this->status, ['checked_out', 'cancelled'], true)) {
            return false;
        }

        return ! $this->cancellationRequests()->where('status', 'pending')->exists();
    }

    /**
     * ADMIN-PANEL.md §3.1 "Tandai Check-in" — hanya valid dari status
     * `paid`/`confirmed` (BOOKING-FLOW.md §3 state machine).
     */
    public function canCheckIn(): bool
    {
        return in_array($this->status, ['paid', 'confirmed'], true);
    }

    /**
     * ADMIN-PANEL.md §3.1 "Tandai Check-out" — hanya valid dari status
     * `checked_in`. Menandai check-out memicu App\Services\CleaningTaskService
     * membuat jadwal cleaning otomatis (ERD.md §7, BookingService::markCheckedOut()).
     */
    public function canCheckOut(): bool
    {
        return $this->status === 'checked_in';
    }
}
