<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * ERD.md §7 — jadwal cleaning PER TIPE KAMAR (bukan per unit fisik, sama
 * keputusan penundaan `room_units` di §2). `trigger_source`:
 * - `checkout`  — dibuat OTOMATIS oleh App\Services\CleaningTaskService saat
 *                 admin menandai booking check-out (BookingService::markCheckedOut()).
 *                 `booking_item_id` TERISI, menunjuk item kamar yang checkout.
 * - `manual`/`recurring` — dibuat admin lewat form Filament (Front Desk/Owner),
 *                 untuk cleaning rutin di luar siklus checkout. `booking_item_id`
 *                 selalu null.
 */
class CleaningTask extends Model
{
    protected $fillable = [
        'room_type_id',
        'booking_item_id',
        'trigger_source',
        'due_date',
        'status',
        'completed_by',
        'completed_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date:Y-m-d',
            'completed_at' => 'datetime',
        ];
    }

    public function roomType(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'room_type_id');
    }

    public function bookingItem(): BelongsTo
    {
        return $this->belongsTo(BookingItem::class);
    }

    public function completedBy(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'completed_by');
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }
}
