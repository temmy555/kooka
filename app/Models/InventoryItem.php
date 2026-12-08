<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * ERD.md §6 — daftar barang inventory (linen, amenities, dsb). `current_stock`
 * dijaga konsisten oleh App\Services\InventoryService tiap ada
 * `inventory_transactions` baru — TIDAK dihitung ulang live tiap query, dan
 * TIDAK boleh diedit langsung lewat form (lihat InventoryItemForm).
 */
class InventoryItem extends Model
{
    protected $fillable = [
        'name',
        'unit',
        'current_stock',
        'min_threshold',
        'category',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'current_stock' => 'decimal:2',
            'min_threshold' => 'decimal:2',
            'active' => 'boolean',
        ];
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(InventoryTransaction::class);
    }

    /**
     * ADMIN-PANEL.md §3.8 — indikator VISUAL saja (badge di tabel admin),
     * bukan alert/notifikasi otomatis (tier sederhana, ERD.md §6).
     */
    public function isLowStock(): bool
    {
        if ($this->min_threshold === null) {
            return false;
        }

        return (float) $this->current_stock <= (float) $this->min_threshold;
    }
}
