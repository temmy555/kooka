<?php

namespace Tests\Feature;

use App\Exceptions\InsufficientStockException;
use App\Models\Admin;
use App\Models\InventoryItem;
use App\Services\InventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * ERD.md §6 — InventoryService adalah SATU-SATUNYA jalur yang boleh
 * mengubah current_stock. `in`/`out` = delta, `adjustment` = absolut
 * (stok opname).
 */
class InventoryServiceTest extends TestCase
{
    use RefreshDatabase;

    private function makeItem(float $currentStock = 10, ?float $minThreshold = null): InventoryItem
    {
        return InventoryItem::create([
            'name' => 'Sprei King', 'unit' => 'pcs',
            'current_stock' => $currentStock, 'min_threshold' => $minThreshold, 'active' => true,
        ]);
    }

    private function makeAdmin(): Admin
    {
        return Admin::create(['name' => 'Owner Test', 'email' => 'owner+'.uniqid().'@kooka.test', 'password' => 'secret']);
    }

    public function test_type_in_adds_to_current_stock(): void
    {
        $item = $this->makeItem(10);
        $admin = $this->makeAdmin();

        $transaction = app(InventoryService::class)->recordTransaction($item, 'in', 5, '2026-07-05', $admin, 'Restock');

        $this->assertSame(15.0, (float) $item->fresh()->current_stock);
        $this->assertSame('in', $transaction->type);
        $this->assertSame(5.0, (float) $transaction->qty);
        $this->assertSame('Restock', $transaction->note);
        $this->assertSame($admin->id, $transaction->recorded_by);
    }

    public function test_type_out_subtracts_from_current_stock(): void
    {
        $item = $this->makeItem(10);

        app(InventoryService::class)->recordTransaction($item, 'out', 4, '2026-07-05', $this->makeAdmin());

        $this->assertSame(6.0, (float) $item->fresh()->current_stock);
    }

    public function test_type_out_exceeding_stock_throws_and_does_not_change_stock(): void
    {
        $item = $this->makeItem(3);

        $this->expectException(InsufficientStockException::class);

        try {
            app(InventoryService::class)->recordTransaction($item, 'out', 10, '2026-07-05', $this->makeAdmin());
        } finally {
            $this->assertSame(3.0, (float) $item->fresh()->current_stock);
            $this->assertSame(0, $item->fresh()->transactions()->count());
        }
    }

    public function test_type_adjustment_sets_absolute_stock_value(): void
    {
        $item = $this->makeItem(10);

        app(InventoryService::class)->recordTransaction($item, 'adjustment', 7, '2026-07-05', $this->makeAdmin(), 'Stok opname bulanan');

        // Bukan 10-7=3, tapi LANGSUNG jadi 7 (absolut, bukan delta).
        $this->assertSame(7.0, (float) $item->fresh()->current_stock);
    }

    public function test_invalid_type_throws(): void
    {
        $item = $this->makeItem(10);

        $this->expectException(\InvalidArgumentException::class);
        app(InventoryService::class)->recordTransaction($item, 'bogus', 1, '2026-07-05', $this->makeAdmin());
    }

    public function test_is_low_stock_reflects_min_threshold(): void
    {
        $lowStock = $this->makeItem(currentStock: 2, minThreshold: 5);
        $okStock = $this->makeItem(currentStock: 10, minThreshold: 5);
        $noThreshold = $this->makeItem(currentStock: 0, minThreshold: null);

        $this->assertTrue($lowStock->isLowStock());
        $this->assertFalse($okStock->isLowStock());
        $this->assertFalse($noThreshold->isLowStock());
    }
}
