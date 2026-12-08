<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// AVAILABILITY.md §3/§9 — blokir manual admin (maintenance, acara privat).
// `blockable_type`/`blockable_id` polimorfik ke rooms (room_type) atau
// services, TANPA foreign key keras (room_unit belum ada, ERD.md §13).
class Block extends Model
{
    protected $fillable = [
        'blockable_type',
        'blockable_id',
        'date_start',
        'date_end',
        'reason',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            // Format eksplisit, BUKAN 'date' polos — lihat catatan panjang di
            // StayInventory::casts() (Tahap 4): cast 'date' biasa masih
            // menyerialisasi ke datetime penuh saat save, merusak perbandingan
            // string 'Y-m-d' di AvailabilityService::isBlocked().
            'date_start' => 'date:Y-m-d',
            'date_end' => 'date:Y-m-d',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'created_by');
    }

    /** Nama tampilan tipe/layanan yang diblok, lintas tabel (room atau service). */
    public function getBlockableLabelAttribute(): string
    {
        $model = match ($this->blockable_type) {
            'room_type' => Room::find($this->blockable_id),
            'service' => Service::find($this->blockable_id),
            default => null,
        };

        return $model?->name_id ?? "#{$this->blockable_id}";
    }
}
