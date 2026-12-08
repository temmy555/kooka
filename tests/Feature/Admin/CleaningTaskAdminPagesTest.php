<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\CleaningTask;
use App\Models\Room;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

// Smoke test Resource baru Tahap 9 (Jadwal Cleaning) — route:list membuktikan
// registrasi + render tanpa error, pola sama seperti resource Tahap 8/10.
class CleaningTaskAdminPagesTest extends TestCase
{
    use RefreshDatabase;

    private Admin $owner;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'Owner', 'guard_name' => 'admin']);
        $this->owner = Admin::create([
            'name' => 'Owner Test', 'email' => 'owner-cleaning-test@example.com', 'password' => 'x',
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
        $this->actingAs($this->owner, 'admin')->get('/admin/cleaning-tasks')->assertOk();
    }

    public function test_create_page_renders(): void
    {
        $this->actingAs($this->owner, 'admin')->get('/admin/cleaning-tasks/create')->assertOk();
    }

    public function test_edit_page_renders_for_manual_task(): void
    {
        $room = $this->makeRoom();
        $task = CleaningTask::create([
            'room_type_id' => $room->id,
            'trigger_source' => 'manual',
            'due_date' => '2026-09-10',
            'status' => 'pending',
            'notes' => 'Deep clean mingguan',
        ]);

        $this->actingAs($this->owner, 'admin')
            ->get("/admin/cleaning-tasks/{$task->id}/edit")
            ->assertOk()
            ->assertSee('Deep clean mingguan');
    }

    public function test_edit_page_renders_for_checkout_task(): void
    {
        $room = $this->makeRoom();
        $task = CleaningTask::create([
            'room_type_id' => $room->id,
            'trigger_source' => 'checkout',
            'due_date' => '2026-09-10',
            'status' => 'pending',
        ]);

        $this->actingAs($this->owner, 'admin')
            ->get("/admin/cleaning-tasks/{$task->id}/edit")
            ->assertOk();
    }
}
