<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * BOOKING-FLOW.md §4.3 — halaman /booking/success & /booking/failed. Prinsip
 * wajib yang diuji di sini: halaman ini SENGAJA tidak query DB sama sekali
 * (lihat BookingResultController), jadi harus tetap render 200 walau `code`
 * di query string tidak ada di database atau bahkan kosong — karena status
 * resmi tidak pernah ditentukan dari sini, cuma dari webhook.
 */
class BookingResultPageTest extends TestCase
{
    public function test_success_page_renders_and_echoes_code_without_querying_db(): void
    {
        $response = $this->get('/booking/success?code=KOOKA-260705-KJMGR');

        $response->assertOk();
        $response->assertViewIs('booking-result');
        $response->assertViewHas('outcome', 'success');
        $response->assertViewHas('code', 'KOOKA-260705-KJMGR');
        $response->assertSee('KOOKA-260705-KJMGR');
    }

    public function test_failed_page_renders_and_echoes_code(): void
    {
        $response = $this->get('/booking/failed?code=KOOKA-260705-KJMGR');

        $response->assertOk();
        $response->assertViewIs('booking-result');
        $response->assertViewHas('outcome', 'failed');
        $response->assertViewHas('code', 'KOOKA-260705-KJMGR');
    }

    public function test_success_page_renders_fine_even_with_unknown_or_missing_code(): void
    {
        // Kode acak yang tidak ada di DB sama sekali -> tetap 200, tidak 404/500.
        $response = $this->get('/booking/success?code=KOOKA-000000-NOPE');
        $response->assertOk();

        // Tanpa query string `code` sama sekali -> tetap 200.
        $response = $this->get('/booking/success');
        $response->assertOk();
        $response->assertViewHas('code', null);
    }
}
