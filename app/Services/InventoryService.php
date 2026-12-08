<?php

namespace App\Services;

use App\Exceptions\InsufficientStockException;
use App\Models\Admin;
use App\Models\InventoryItem;
use App\Models\InventoryTransaction;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * ERD.md §6 / ADMIN-PANEL.md §3.8 — SATU-SATUNYA jalur yang boleh mengubah
 * `inventory_items.current_stock`. Filament TIDAK PERNAH ->create() langsung
 * ke `inventory_transactions` — selalu lewat recordTransaction() ini supaya
 * stok dan baris transaksi selalu konsisten dalam satu kunci transaksi DB.
 *
 * Arti `qty` BEDA tergantung `type`:
 * - `in`/`out`: DELTA — ditambah/dikurangi dari stok saat ini.
 * - `adjustment`: ABSOLUT — angka stok hasil hitung fisik (opname), bukan
 *   selisih. Baris `inventory_transactions` tetap merekam angka APA ADANYA
 *   yang admin masukkan (delta ATAU absolut, sesuai `type`) untuk audit,
 *   bukan angka yang sudah diterjemahkan.
 */
class InventoryService
{
    /**
     * @throws InsufficientStockException Transaksi `out` melebihi stok saat ini.
     * @throws InvalidArgumentException `$type` bukan salah satu in/out/adjustment.
     */
    public function recordTransaction(
        InventoryItem $item,
        string $type,
        float $qty,
        DateTimeInterface|string $date,
        Admin $admin,
        ?string $note = null,
    ): InventoryTransaction {
        if (! in_array($type, ['in', 'out', 'adjustment'], true)) {
            throw new InvalidArgumentException("Tipe transaksi inventory tidak dikenal: {$type}");
        }

        return DB::transaction(function () use ($item, $type, $qty, $date, $admin, $note) {
            $locked = InventoryItem::where('id', $item->id)->lockForUpdate()->first();

            $newStock = match ($type) {
                'in' => (float) $locked->current_stock + $qty,
                'out' => (float) $locked->current_stock - $qty,
                'adjustment' => $qty,
            };

            if ($newStock < 0) {
                throw new InsufficientStockException(
                    "Stok {$locked->name} saat ini ".rtrim(rtrim(number_format((float) $locked->current_stock, 2), '0'), '.')
                    .", tidak cukup untuk transaksi keluar {$qty}."
                );
            }

            $locked->update(['current_stock' => $newStock]);

            return InventoryTransaction::create([
                'inventory_item_id' => $locked->id,
                'type' => $type,
                'qty' => $qty,
                'date' => CarbonImmutable::parse($date)->toDateString(),
                'note' => $note,
                'recorded_by' => $admin->id,
            ]);
        });
    }
}
