<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// AVAILABILITY.md §3 — ledger allotment kamar per tipe per tanggal, SUMBER
// KEBENARAN ketersediaan. Baris dibuat lazy (lihat AvailabilityService),
// bukan pre-generated untuk semua tanggal masa depan.
class StayInventory extends Model
{
    protected $table = 'stay_inventory';

    // Migration-nya (2026_07_04_000008) sengaja TIDAK punya kolom
    // created_at/updated_at — ini tabel ledger/counter murni, bukan entitas
    // yang perlu riwayat perubahan (itu peran activity log, bukan tabel ini).
    public $timestamps = false;

    protected $fillable = [
        'room_type_id',
        'date',
        'units_total',
        'units_booked',
    ];

    protected function casts(): array
    {
        return [
            // 'date:Y-m-d', BUKAN 'date' polos — cast 'date' biasa masih
            // menyerialisasi ke format datetime penuh ("2026-10-10 00:00:00")
            // saat SAVE (Eloquent memakai getDateFormat() koneksi, bukan
            // format khusus tanggal), sehingga query where('date', '2026-10-10')
            // (dipakai di seluruh AvailabilityService) tidak pernah cocok
            // dengan baris yang baru dibuat. Format eksplisit memaksa Y-m-d
            // murni di kedua arah (baca & tulis) — bug nyata yang ketahuan
            // saat menjalankan test konkurensi Tahap 4, bukan cuma dugaan.
            'date' => 'date:Y-m-d',
            'units_total' => 'integer',
            'units_booked' => 'integer',
        ];
    }

    public function roomType(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'room_type_id');
    }

    public function getRemainingAttribute(): int
    {
        return $this->units_total - $this->units_booked;
    }
}
