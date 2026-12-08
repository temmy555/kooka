<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// ERD.md §4 — satu baris kamar/layanan dalam sebuah booking. `price_idr`
// adalah harga EFEKTIF per satuan `unit`, di-SNAPSHOT saat booking dibuat
// (price_overrides belum ada — Tahap 8 — jadi untuk sekarang ini selalu
// menyalin rooms.price_idr/services.price_idr apa adanya). `bookable_type`/
// `bookable_id` polymorphic TANPA foreign key keras (ERD.md prinsip #4).
class BookingItem extends Model
{
    protected $fillable = [
        'booking_id',
        'bookable_type',
        'bookable_id',
        'unit',
        'qty',
        'price_idr',
        'subtotal_idr',
        'schedule_json',
    ];

    protected function casts(): array
    {
        return [
            'qty' => 'integer',
            'price_idr' => 'integer',
            'subtotal_idr' => 'integer',
            'schedule_json' => 'array',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /** Model katalog terkait (Room atau Service) — dibaca via bookable_type, TANPA relasi Eloquent polymorphic bawaan karena sengaja tanpa FK (ERD.md prinsip #4). */
    public function bookable(): Room|Service|null
    {
        return match ($this->bookable_type) {
            'room' => Room::find($this->bookable_id),
            'service' => Service::find($this->bookable_id),
            default => null,
        };
    }
}
