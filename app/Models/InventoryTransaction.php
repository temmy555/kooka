<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * ERD.md §6 — pencatatan MANUAL masuk/keluar/koreksi stok. Baris di sini
 * SELALU dibuat lewat App\Services\InventoryService::recordTransaction()
 * (bukan langsung ->create() dari Filament) supaya `inventory_items.
 * current_stock` selalu ikut ter-update konsisten dalam transaksi yang sama.
 * TIDAK otomatis terhubung ke `purchases` atau konsumsi menu (keputusan
 * 4 Juli 2026).
 */
class InventoryTransaction extends Model
{
    protected $fillable = [
        'inventory_item_id',
        'type',
        'qty',
        'date',
        'note',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'qty' => 'decimal:2',
            'date' => 'date:Y-m-d',
        ];
    }

    public function inventoryItem(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class);
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'recorded_by');
    }
}
