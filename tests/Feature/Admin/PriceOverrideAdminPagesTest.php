<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\PriceOverride;
use App\Models\Room;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

// Smoke test Resource baru Tahap 8 (Diskon & Harga Musiman) — route:list
// membuktikan registrasi + render tanpa error, pola sama seperti
// FinanceAdminPagesTest/ContentBlockAdminPagesTest.
class PriceOverrideAdminPagesTest extends TestCase
{
    use RefreshDatabase;

    private Admin $owner;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'Owner', 'guard_name' => 'admin']);
        $this->owner = Admin::create([
            'name' => 'Owner Test', 'email' => 'owner-priceoverride-test@example.com', 'password' => 'x',
        ]);
        $this->owner->assignRole('Owner');
    }

    private function makeRoom(): Room
    {
        return Room::create([
            'type' => 'room_'.uniqid(),
            'name_id' => 'Kamar Test', 'name_en' => 'Test Room',
            'desc_id' => '-', 'desc_en' => '-',
            'price_idr' => 500000, 'capacity' => 2, 'beds' => 1,
            'default_units' => 2, 'active' => true,
        ]);
    }

    public function test_index_page_renders(): void
    {
        $this->actingAs($this->owner, 'admin')->get('/admin/price-overrides')->assertOk();
    }

    public function test_create_page_renders(): void
    {
        $this->actingAs($this->owner, 'admin')->get('/admin/price-overrides/create')->assertOk();
    }

    public function test_edit_page_renders(): void
    {
        $room = $this->makeRoom();
        $override = PriceOverride::create([
            'bookable_type' => 'room', 'bookable_id' => $room->id,
            'label' => 'Promo 17 Agustus', 'override_price_idr' => 400000,
            'date_start' => '2026-08-17', 'date_end' => '2026-08-17',
            'show_strikethrough' => true, 'priority' => 0, 'active' => true,
        ]);

        $this->actingAs($this->owner, 'admin')
            ->get("/admin/price-overrides/{$override->id}/edit")
            ->assertOk()
            ->assertSee('Promo 17 Agustus');
    }
}
