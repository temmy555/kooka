<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// ERD.md §4 / BOOKING-FLOW.md §4.3 — log event webhook Xendit. `event_id`
// unique adalah MEKANISME IDEMPOTENSI: dua event dengan id yang sama hanya
// baris pertama yang berhasil di-insert (constraint unique), yang kedua
// gagal dan itu sinyal "sudah pernah diproses, jangan ulangi efek samping".
// Sengaja TANPA foreign key ke bookings (lihat komentar di migration) —
// dihubungkan lewat external_id di dalam payload_json, bukan kolom FK.
class XenditEvent extends Model
{
    protected $fillable = [
        'event_id',
        'type',
        'payload_json',
        'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'payload_json' => 'array',
            'processed_at' => 'datetime',
        ];
    }
}
