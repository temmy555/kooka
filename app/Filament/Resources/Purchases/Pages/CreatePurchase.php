<?php

namespace App\Filament\Resources\Purchases\Pages;

use App\Filament\Resources\Purchases\PurchaseResource;
use App\Models\InventoryItem;
use App\Services\InventoryService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;

class CreatePurchase extends CreateRecord
{
    protected static string $resource = PurchaseResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['recorded_by'] = Auth::guard('admin')->id();

        return $data;
    }

    /**
     * REVISI 6 Jul 2026 (diskusi dengan user, ERD.md §5): kalau Pembelian
     * di-tag ke Inventory Item, catat OTOMATIS transaksi "Masuk" sejumlah
     * qty lewat App\Services\InventoryService — satu-satunya jalur yang
     * boleh mengubah `inventory_items.current_stock` (lihat komentar kelas
     * InventoryService), supaya locking/konsistensi stok tetap terjaga sama
     * seperti transaksi manual. HANYA di sini (create), TIDAK di EditPurchase
     * — edit/hapus pembelian sengaja tidak menyesuaikan stok balik (lihat
     * helper text PurchaseForm), supaya tidak perlu logic pembalikan
     * transaksi yang lebih rumit untuk sekarang. Validasi satuan cocok
     * dengan item Inventory sudah dijamin oleh rule di PurchaseForm sebelum
     * form ini sampai tersimpan, jadi di sini tinggal percaya `qty`/`unit`.
     */
    protected function afterCreate(): void
    {
        $purchase = $this->record;

        if (! $purchase->inventory_item_id) {
            return;
        }

        $item = InventoryItem::find($purchase->inventory_item_id);
        if (! $item) {
            return;
        }

        app(InventoryService::class)->recordTransaction(
            $item,
            'in',
            (float) $purchase->qty,
            $purchase->date,
            Auth::guard('admin')->user(),
            "Otomatis dari Pembelian #{$purchase->id}: {$purchase->item_name}",
        );

        Notification::make()
            ->title('Stok bertambah')
            ->body("Stok \"{$item->name}\" bertambah {$purchase->qty} {$purchase->unit} dari pembelian ini.")
            ->success()
            ->send();
    }
}
