<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Halaman publik Kelola Pesanan (IMPLEMENTATION-PLAN.md Tahap 6, titik MVP).
 * Sama seperti BookingPageTest — membuktikan halaman render tanpa error 500,
 * bukan hanya bahwa route-nya terdaftar. Halaman ini tidak butuh data awal
 * dari DB (lookup terjadi via fetch client-side), jadi tidak perlu seed apa
 * pun untuk test render dasar.
 */
class ManagePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_manage_page_renders(): void
    {
        $response = $this->get('/manage');

        $response->assertOk();
        $response->assertSee('mgCode', false);
        $response->assertSee('mgEmail', false);
        $response->assertSee('js/manage.js', false);
    }

    public function test_nav_kelola_pesanan_links_to_manage_route(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee(route('manage'), false);
    }
}
