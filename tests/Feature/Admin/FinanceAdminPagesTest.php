<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\Expense;
use App\Models\InventoryItem;
use App\Models\Purchase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

// Smoke test Resource baru Tahap 10 (Keuangan: Pengeluaran/Pembelian/Inventory)
// — route:list membuktikan registrasi, bukan render tanpa error (lihat
// AvailabilityAdminPagesTest untuk pola yang sama).
class FinanceAdminPagesTest extends TestCase
{
    use RefreshDatabase;

    private Admin $owner;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'Owner', 'guard_name' => 'admin']);
        $this->owner = Admin::create([
            'name' => 'Owner Test', 'email' => 'owner-finance-admin-test@example.com', 'password' => 'x',
        ]);
        $this->owner->assignRole('Owner');
    }

    // ---- Expenses ----

    public function test_expenses_index_page_renders(): void
    {
        $this->actingAs($this->owner, 'admin')->get('/admin/expenses')->assertOk();
    }

    public function test_expenses_create_page_renders(): void
    {
        $this->actingAs($this->owner, 'admin')->get('/admin/expenses/create')->assertOk();
    }

    public function test_expenses_edit_page_renders(): void
    {
        $expense = Expense::create([
            'category' => 'Listrik', 'description' => 'Tagihan PLN Juli', 'amount_idr' => 500000,
            'date' => '2026-07-01', 'recorded_by' => $this->owner->id,
        ]);

        $this->actingAs($this->owner, 'admin')
            ->get("/admin/expenses/{$expense->id}/edit")
            ->assertOk()
            ->assertSee('Tagihan PLN Juli');
    }

    // ---- Purchases ----

    public function test_purchases_index_page_renders(): void
    {
        $this->actingAs($this->owner, 'admin')->get('/admin/purchases')->assertOk();
    }

    public function test_purchases_create_page_renders(): void
    {
        $this->actingAs($this->owner, 'admin')->get('/admin/purchases/create')->assertOk();
    }

    public function test_purchases_edit_page_renders(): void
    {
        $purchase = Purchase::create([
            'item_name' => 'Sprei King', 'qty' => 10, 'unit' => 'pcs',
            'unit_cost_idr' => 150000, 'total_idr' => 1_500_000,
            'date' => '2026-07-01', 'recorded_by' => $this->owner->id,
        ]);

        $this->actingAs($this->owner, 'admin')
            ->get("/admin/purchases/{$purchase->id}/edit")
            ->assertOk()
            ->assertSee('Sprei King');
    }

    // ---- Inventory ----

    public function test_inventory_index_page_renders(): void
    {
        $this->actingAs($this->owner, 'admin')->get('/admin/inventory-items')->assertOk();
    }

    public function test_inventory_create_page_renders(): void
    {
        $this->actingAs($this->owner, 'admin')->get('/admin/inventory-items/create')->assertOk();
    }

    public function test_inventory_edit_page_renders(): void
    {
        $item = InventoryItem::create([
            'name' => 'Sabun Tamu', 'unit' => 'pcs', 'current_stock' => 20, 'active' => true,
        ]);

        $this->actingAs($this->owner, 'admin')
            ->get("/admin/inventory-items/{$item->id}/edit")
            ->assertOk()
            ->assertSee('Sabun Tamu');
    }

    public function test_inventory_view_page_renders_with_transaction_history(): void
    {
        $item = InventoryItem::create([
            'name' => 'Sabun Tamu', 'unit' => 'pcs', 'current_stock' => 20, 'active' => true,
        ]);
        app(\App\Services\InventoryService::class)->recordTransaction($item, 'in', 20, '2026-07-01', $this->owner, 'Stok awal');

        $this->actingAs($this->owner, 'admin')
            ->get("/admin/inventory-items/{$item->id}")
            ->assertOk()
            ->assertSee('Sabun Tamu');
    }
}
