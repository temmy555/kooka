<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// ERD.md §2 — tipe kamar. `active` = soft-disable (bukan hard delete) supaya
// booking historis tidak kehilangan referensi katalog (lihat FK delete-rule
// RESTRICT di database/migrations/README.md).
class Room extends Model
{
    protected $fillable = [
        'type',
        'name_id',
        'name_en',
        'desc_id',
        'desc_en',
        'price_idr',
        'capacity',
        'beds',
        'default_units',
        'images',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'images' => 'array',
            'active' => 'boolean',
            'price_idr' => 'integer',
            'capacity' => 'integer',
            'beds' => 'integer',
            'default_units' => 'integer',
        ];
    }
}
