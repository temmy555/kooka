<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// ERD.md §2 — layanan/tur. `unit` menentukan model kapasitas yang dipakai di
// service_capacity (AVAILABILITY.md §2): night/hour/day/session.
class Service extends Model
{
    protected $fillable = [
        'name_id',
        'name_en',
        'desc_id',
        'desc_en',
        'unit',
        'price_idr',
        'capacity',
        'duration_minutes',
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
            'duration_minutes' => 'integer',
        ];
    }
}
