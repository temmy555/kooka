<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// ERD.md §2 — menu makanan, murni informasi, TIDAK terhubung ke sistem
// booking/pembayaran sama sekali (tidak ada FK ke/dari tabel lain).
class MenuItem extends Model
{
    protected $fillable = [
        'category',
        'name_id',
        'name_en',
        'desc_id',
        'desc_en',
        'price_idr',
        'variants',
        'tags',
        'image',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'variants' => 'array',
            'tags' => 'array',
            'active' => 'boolean',
            'price_idr' => 'integer',
        ];
    }
}
