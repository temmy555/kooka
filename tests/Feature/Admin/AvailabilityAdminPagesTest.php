<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\Room;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

// route:list membuktikan route TERDAFTAR, bukan bahwa halamannya benar-benar
// render tanpa error (Blade/Livewire typo, komponen Filament yang salah
// nama, dll baru ketahuan saat benar-benar di-hit). Ini smoke test untuk
// Resource/Page baru Tahap 4 (Ketersediaan: Blok Manual + Kalender Okupansi).
class AvailabilityAdminPagesTest extends TestCase
{
    use RefreshDatabase;

    private Admin $owner;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'Owner', 'guard_name' => 'admin']);
        $this->owner = Admin::create([
            'name' => 'Owner Test', 'email' => 'owner-admin-test@example.com', 'password' => 'x',
        ]);
        $this->owner->assignRole('Owner');
    }

    public function test_blocks_index_page_renders(): void
    {
        $this->actingAs($this->owner, 'admin')
            ->get('/admin/blocks')
            ->assertOk();
    }

    public function test_blocks_create_page_renders_with_room_and_service_options(): void
    {
        Room::create([
            'type' => 'block_admin_test_room', 'name_id' => 'Kamar', 'name_en' => 'Room',
            'desc_id' => '-', 'desc_en' => '-', 'price_idr' => 100000,
            'capacity' => 2, 'beds' => 1, 'default_units' => 2, 'active' => true,
        ]);
        Service::create([
            'name_id' => 'Layanan', 'name_en' => 'Service', 'desc_id' => '-', 'desc_en' => '-',
            'unit' => 'hour', 'price_idr' => 50000, 'capacity' => 3, 'active' => true,
        ]);

        $this->actingAs($this->owner, 'admin')
            ->get('/admin/blocks/create')
            ->assertOk();
    }

    public function test_occupancy_calendar_page_renders(): void
    {
        Room::create([
            'type' => 'occupancy_admin_test_room', 'name_id' => 'Kamar', 'name_en' => 'Room',
            'desc_id' => '-', 'desc_en' => '-', 'price_idr' => 100000,
            'capacity' => 2, 'beds' => 1, 'default_units' => 2, 'active' => true,
        ]);

        $this->actingAs($this->owner, 'admin')
            ->get('/admin/occupancy-calendar')
            ->assertOk()
            ->assertSee('Kalender Okupansi');
    }
}
