<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// `/` bukan lagi welcome page bawaan Laravel sejak IMPLEMENTATION-PLAN.md
// Tahap 3 (HomeController menarik data dari tabel `rooms`/`services`) — test
// bawaan scaffold ini butuh RefreshDatabase supaya skema ada saat diakses,
// kalau tidak selalu gagal "no such table: rooms" tidak peduli kodenya benar.
class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }
}
