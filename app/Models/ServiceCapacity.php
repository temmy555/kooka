<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// AVAILABILITY.md §3 — kapasitas layanan per tanggal/slot jam. `slot_start`
// null untuk layanan berunit `day` (kapasitas per tanggal, bukan per jam).
class ServiceCapacity extends Model
{
    protected $table = 'service_capacity';

    // Sama seperti StayInventory — migration-nya (2026_07_04_000009) sengaja
    // tidak punya kolom created_at/updated_at.
    public $timestamps = false;

    protected $fillable = [
        'service_id',
        'date',
        'slot_start',
        'capacity_total',
        'capacity_booked',
    ];

    protected function casts(): array
    {
        return [
            // Format eksplisit — lihat catatan panjang di StayInventory::casts()
            // untuk alasan (cast 'date' polos serialize ke datetime penuh saat
            // save, merusak query where('date', 'Y-m-d') di AvailabilityService).
            'date' => 'date:Y-m-d',
            'capacity_total' => 'integer',
            'capacity_booked' => 'integer',
        ];
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function getRemainingAttribute(): int
    {
        return $this->capacity_total - $this->capacity_booked;
    }
}
