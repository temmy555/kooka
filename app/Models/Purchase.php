<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * ERD.md §5 — pencatatan pembelian. `inventory_item_id` tag opsional ke
 * Inventory. REVISI 6 Juli 2026 (semula "tidak otomatis" 4 Juli 2026, diubah
 * atas permintaan user setelah didiskusikan trade-off-nya): kalau di-tag,
 * MEMBUAT baris di sini (create, bukan edit) otomatis menambah stok di
 * `inventory_items` lewat App\Services\InventoryService — lihat
 * App\Filament\Resources\Purchases\Pages\CreatePurchase::afterCreate().
 * Kalau TIDAK di-tag (`inventory_item_id` null), tetap murni pencatatan
 * biasa seperti sebelumnya. Edit/hapus Pembelian yang sudah tersimpan TIDAK
 * menyesuaikan stok balik — itu sengaja, bukan kelalaian.
 */
class Purchase extends Model
{
    protected $fillable = [
        'item_name',
        'supplier',
        'qty',
        'unit',
        'unit_cost_idr',
        'total_idr',
        'date',
        'inventory_item_id',
        'proof_file',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'qty' => 'decimal:2',
            'unit_cost_idr' => 'integer',
            'total_idr' => 'integer',
            'date' => 'date:Y-m-d',
        ];
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'recorded_by');
    }

    public function inventoryItem(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class);
    }
}
