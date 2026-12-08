<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\Purchases\Pages\CreatePurchase;
use App\Filament\Resources\Purchases\Pages\EditPurchase;
use App\Models\Admin;
use App\Models\InventoryItem;
use App\Models\InventoryTransaction;
use App\Models\Purchase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * ERD.md §5, revisi 6 Jul 2026 — Pembelian yang di-tag ke Inventory Item
 * sekarang otomatis mencatat transaksi "Masuk" saat DIBUAT (bukan diedit),
 * lewat App\Services\InventoryService (satu-satunya jalur yang boleh
 * mengubah current_stock). Ini kebalikan dari perilaku SEBELUM revisi
 * (murni penanda laporan, tidak menyentuh stok sama sekali) — lihat
 * kooka-project.md memory untuk konteks keputusan.
 */
class PurchaseInventoryAutoPostTest extends TestCase
{
    use RefreshDatabase;

    private Admin $owner;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'Owner', 'guard_name' => 'admin']);
        $this->owner = Admin::create([
            'name' => 'Owner Test', 'email' => 'owner-purchase-inventory-test@example.com', 'password' => 'x',
        ]);
        $this->owner->assignRole('Owner');
    }

    public function test_creating_a_tagged_purchase_with_matching_unit_auto_increments_stock(): void
    {
        $item = InventoryItem::create([
            'name' => 'Beras', 'unit' => 'kg', 'current_stock' => 10, 'active' => true,
        ]);

        Livewire::actingAs($this->owner, 'admin')
            ->test(CreatePurchase::class)
            ->fillForm([
                'item_name' => 'Beras', 'qty' => 25, 'unit' => 'kg',
                'unit_cost_idr' => 20000, 'total_idr' => 500000,
                'date' => '2026-07-06', 'inventory_item_id' => $item->id,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $item->refresh();
        $this->assertSame('35.00', (string) $item->current_stock);

        $transaction = InventoryTransaction::where('inventory_item_id', $item->id)->first();
        $this->assertNotNull($transaction);
        $this->assertSame('in', $transaction->type);
        $this->assertSame('25.00', (string) $transaction->qty);
        $this->assertStringContainsString('Otomatis dari Pembelian', $transaction->note);
    }

    public function test_creating_a_tagged_purchase_with_mismatched_unit_fails_validation_and_does_not_touch_stock(): void
    {
        $item = InventoryItem::create([
            'name' => 'Beras', 'unit' => 'kg', 'current_stock' => 10, 'active' => true,
        ]);

        Livewire::actingAs($this->owner, 'admin')
            ->test(CreatePurchase::class)
            ->fillForm([
                'item_name' => 'Beras', 'qty' => 25, 'unit' => 'pcs', // salah satuan — item ini "kg"
                'unit_cost_idr' => 20000, 'total_idr' => 500000,
                'date' => '2026-07-06', 'inventory_item_id' => $item->id,
            ])
            ->call('create')
            ->assertHasFormErrors(['unit']);

        $item->refresh();
        $this->assertSame('10.00', (string) $item->current_stock);
        $this->assertSame(0, InventoryTransaction::count());
        $this->assertSame(0, Purchase::count());
    }

    public function test_creating_an_untagged_purchase_does_not_touch_inventory_at_all(): void
    {
        $item = InventoryItem::create([
            'name' => 'Beras', 'unit' => 'kg', 'current_stock' => 10, 'active' => true,
        ]);

        Livewire::actingAs($this->owner, 'admin')
            ->test(CreatePurchase::class)
            ->fillForm([
                'item_name' => 'Sabun cuci piring', 'qty' => 3, 'unit' => 'pcs',
                'unit_cost_idr' => 15000, 'total_idr' => 45000,
                'date' => '2026-07-06', 'inventory_item_id' => null,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $item->refresh();
        $this->assertSame('10.00', (string) $item->current_stock);
        $this->assertSame(0, InventoryTransaction::count());
        $this->assertSame(1, Purchase::count());
    }

    public function test_editing_an_already_auto_posted_purchase_does_not_post_a_second_transaction(): void
    {
        $item = InventoryItem::create([
            'name' => 'Beras', 'unit' => 'kg', 'current_stock' => 10, 'active' => true,
        ]);

        Livewire::actingAs($this->owner, 'admin')
            ->test(CreatePurchase::class)
            ->fillForm([
                'item_name' => 'Beras', 'qty' => 25, 'unit' => 'kg',
                'unit_cost_idr' => 20000, 'total_idr' => 500000,
                'date' => '2026-07-06', 'inventory_item_id' => $item->id,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $item->refresh();
        $this->assertSame('35.00', (string) $item->current_stock);
        $this->assertSame(1, InventoryTransaction::count());

        $purchase = Purchase::firstOrFail();

        // Edit-nya cuma ganti qty — EditPurchase TIDAK punya afterSave() hook
        // sama sekali, jadi stok/transaksi harus tetap sama seperti sebelum
        // diedit (edit sengaja tidak menyesuaikan stok balik).
        Livewire::actingAs($this->owner, 'admin')
            ->test(EditPurchase::class, ['record' => $purchase->getKey()])
            ->fillForm(['qty' => 999])
            ->call('save')
            ->assertHasNoFormErrors();

        $item->refresh();
        $this->assertSame('35.00', (string) $item->current_stock);
        $this->assertSame(1, InventoryTransaction::count());
    }
}
