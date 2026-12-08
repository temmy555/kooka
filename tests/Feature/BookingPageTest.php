<?php

namespace Tests\Feature;

use App\Models\Room;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Halaman booking publik (IMPLEMENTATION-PLAN.md Tahap 5 lanjutan —
 * BookingPageController + resources/views/booking.blade.php +
 * public/js/booking.js). Sama seperti test Blade Tahap 3 (HomeController/
 * MenuController): membuktikan halaman RENDER tanpa error 500 dan
 * mengandung data katalog yang diinjeksi, bukan hanya bahwa route terdaftar.
 */
class BookingPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_booking_page_renders_with_active_catalog(): void
    {
        $room = Room::create([
            'type' => 'room_'.uniqid(), 'name_id' => 'Kamar Uji', 'name_en' => 'Test Room',
            'desc_id' => '-', 'desc_en' => '-', 'price_idr' => 500000,
            'capacity' => 2, 'beds' => 1, 'default_units' => 2, 'active' => true,
        ]);

        $service = Service::create([
            'name_id' => 'Layanan Uji', 'name_en' => 'Test Service',
            'desc_id' => '-', 'desc_en' => '-', 'unit' => 'hour',
            'price_idr' => 100000, 'capacity' => 3, 'active' => true,
        ]);

        $response = $this->get('/booking');

        $response->assertOk();
        $response->assertSee('bkTabs', false);
        $response->assertSee('js/booking.js', false);
        // Data katalog diinjeksi sebagai window.ROOMS/window.SERVICES lewat
        // @json() Blade — pastikan nama & harga sungguhan tampil di HTML.
        $response->assertSee((string) $room->price_idr, false);
        $response->assertSee((string) $service->price_idr, false);
    }

    public function test_booking_page_ignores_inactive_catalog_items(): void
    {
        Room::create([
            'type' => 'inactive_room', 'name_id' => 'Kamar Nonaktif', 'name_en' => 'Inactive Room',
            'desc_id' => '-', 'desc_en' => '-', 'price_idr' => 999000,
            'capacity' => 2, 'beds' => 1, 'default_units' => 2, 'active' => false,
        ]);

        $response = $this->get('/booking');

        $response->assertOk();
        $response->assertDontSee('999000', false);
    }

    public function test_booking_page_renders_when_catalog_is_empty(): void
    {
        // Tidak ada Room/Service sama sekali — halaman tetap harus render
        // (bukan error 500 karena ROOMS/SERVICES kosong), sama seperti
        // home.blade.php/menu.blade.php menampilkan pesan "belum ada".
        $response = $this->get('/booking');

        $response->assertOk();
        $response->assertSee('panel-1', false);
    }

    public function test_nav_pesan_sekarang_links_to_booking_route(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee(route('booking'), false);
    }
}
