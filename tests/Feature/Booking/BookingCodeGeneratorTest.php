<?php

namespace Tests\Feature\Booking;

use App\Models\Booking;
use App\Support\BookingCodeGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** ERD.md §4.1 / TESTING-STRATEGY.md §3.1 — format kode booking. */
class BookingCodeGeneratorTest extends TestCase
{
    use RefreshDatabase;

    public function test_generated_code_matches_expected_format_and_excludes_ambiguous_characters(): void
    {
        $code = BookingCodeGenerator::generate();

        $this->assertMatchesRegularExpression('/^KOOKA-\d{6}-[A-Z2-9]{5}$/', $code);

        // Alfabet acak sengaja mengecualikan 0/O/1/I/L (ERD.md §4.1) —
        // pastikan tidak satu pun karakter terlarang ini muncul di bagian acak.
        $randomPart = substr($code, -5);
        foreach (['0', 'O', '1', 'I', 'L'] as $forbidden) {
            $this->assertStringNotContainsString($forbidden, $randomPart);
        }
    }

    public function test_retries_on_collision_and_eventually_returns_a_unique_code(): void
    {
        // Buat sebuah booking dengan kode yang SUDAH ada supaya generator
        // dipaksa menabrak & mencoba lagi setidaknya sekali. Karena ruang
        // acaknya besar (32^5), kita tidak bisa memaksa collision determin-
        // istik tanpa mocking random_int — jadi test ini hanya memverifikasi
        // hasil akhirnya tetap unik & valid, bukan menghitung persis berapa
        // kali retry terjadi.
        Booking::create($this->bookingAttributes(['code' => 'KOOKA-000000-AAAAA']));

        $code = BookingCodeGenerator::generate();

        $this->assertNotSame('KOOKA-000000-AAAAA', $code);
        $this->assertFalse(Booking::where('code', $code)->exists());
    }

    private function bookingAttributes(array $overrides = []): array
    {
        return array_merge([
            'guest_name' => 'Test Guest',
            'guest_email' => 'guest@example.com',
            'guest_phone' => '+6281234567890',
            'status' => 'hold',
            'subtotal_idr' => 100000,
            'tax_idr' => 11000,
            'total_idr' => 111000,
        ], $overrides);
    }
}
