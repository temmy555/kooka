<?php

namespace App\Support;

use App\Models\Booking;
use Carbon\CarbonImmutable;

// ERD.md §4.1 — format KOOKA-{YYMMDD}-{5 karakter acak}, alfabet 32 simbol
// (A-Z, 2-9) SENGAJA mengecualikan 0/O/1/I/L (gampang tertukar saat tamu
// membacakan/mengetik ulang kode lewat telepon/WA). Nomor urut ditolak by
// design (ERD.md §4.1) karena bisa ditebak & membocorkan volume booking —
// kombinasi tanggal+acak (32^5 ~= 33,5 juta/hari) menghindari itu.
class BookingCodeGenerator
{
    private const ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789'; // tanpa 0/O/1/I/L

    private const MAX_ATTEMPTS = 5;

    public static function generate(): string
    {
        for ($attempt = 0; $attempt < self::MAX_ATTEMPTS; $attempt++) {
            $code = self::build();

            if (! Booking::where('code', $code)->exists()) {
                return $code;
            }
        }

        // Tabrakan 5x berturut-turut untuk ruang 32^5 per hari secara
        // praktis mustahil kecuali ada bug lain (mis. generator rusak) —
        // gagal keras di sini lebih aman daripada diam-diam memberi kode
        // duplikat (UNIQUE constraint di DB juga akan menolak insert-nya).
        throw new \RuntimeException('Gagal membuat kode booking unik setelah '.self::MAX_ATTEMPTS.' percobaan.');
    }

    private static function build(): string
    {
        $random = '';
        for ($i = 0; $i < 5; $i++) {
            $random .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }

        return 'KOOKA-'.CarbonImmutable::now()->format('ymd').'-'.$random;
    }
}
