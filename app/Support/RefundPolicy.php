<?php

namespace App\Support;

use App\Models\Booking;
use App\Models\CancellationRequest;
use Carbon\CarbonImmutable;
use DateTimeInterface;

/**
 * Kebijakan refund SEMENTARA (PRD.md §12 poin 1 — persentase & jendela
 * waktu H- masih terbuka, belum keputusan final pemilik, lihat memori
 * `kooka-refund-deferred`). Tier di bawah adalah DEFAULT yang wajar
 * berdasarkan praktik umum guesthouse/villa butik (kira-kira setara
 * kebijakan "Moderate" yang lazim dipakai Airbnb) — bukan angka final
 * bisnis. SENGAJA dikumpulkan di SATU tempat ini supaya gampang diubah
 * begitu pemilik memutuskan angka resminya, tidak tersebar di banyak file.
 *
 * Dihitung dari `cancellation_requests.requested_at` (tanggal TAMU
 * mengajukan), BUKAN tanggal admin approve — supaya tamu tidak dirugikan
 * kalau admin lambat memproses persetujuan.
 *
 * Biaya gateway (MDR Xendit) SENGAJA tidak dipotong dari jumlah refund di
 * sini — KOOKA menanggung biaya itu sendiri, supaya perhitungan tetap
 * sederhana & transparan buat tamu (juga masih bagian dari kebijakan yang
 * sama-sama terbuka, lihat BOOKING-FLOW.md §10.4 poin 2).
 */
class RefundPolicy
{
    /**
     * [minimum hari sebelum check-in => persentase refund]. Diurutkan dari
     * jendela TERPANJANG ke TERPENDEK — baris PERTAMA yang $daysBeforeCheckin
     * >= key-nya dipakai (lihat percentageFor()).
     *
     * @var array<int, int>
     */
    private const TIERS = [
        7 => 100,
        3 => 50,
        1 => 25,
        0 => 0,
    ];

    /**
     * @return int Persentase (0-100).
     */
    public static function percentageFor(int $daysBeforeCheckin): int
    {
        foreach (self::TIERS as $minDays => $percentage) {
            if ($daysBeforeCheckin >= $minDays) {
                return $percentage;
            }
        }

        // $daysBeforeCheckin negatif (diajukan SETELAH tanggal check-in/
        // no-show) -> tidak ada tier yang cocok -> paling konservatif, 0%.
        return 0;
    }

    /**
     * Jumlah refund default (IDR) untuk sebuah permintaan pembatalan,
     * mengikuti tier di atas. Admin tetap bisa override manual di form
     * approve (CancellationRequestsTable) — ini cuma nilai AWAL yang wajar.
     */
    public static function amountFor(CancellationRequest $request): int
    {
        $booking = $request->booking;
        $days = self::daysBeforeCheckin($booking, $request->requested_at);
        $percentage = self::percentageFor($days);

        return (int) round($booking->total_idr * $percentage / 100);
    }

    /**
     * Estimasi refund KALAU tamu mengajukan pembatalan SEKARANG (bukan hasil
     * final — kalau admin baru memproses beberapa hari kemudian, tier tetap
     * dikunci ke `requested_at` yang sebenarnya, lihat amountFor()). Dipakai
     * `BookingLookupController` supaya halaman /manage bisa menampilkan
     * perkiraan ke tamu SEBELUM mereka submit form pembatalan, bukan cuma
     * catatan umum "mengikuti kebijakan kami".
     *
     * @return array{days_before_checkin: int, percentage: int, amount_idr: int}
     */
    public static function estimateForBookingNow(Booking $booking, ?DateTimeInterface $referenceDate = null): array
    {
        $days = self::daysBeforeCheckin($booking, $referenceDate ?? CarbonImmutable::now());
        $percentage = self::percentageFor($days);

        return [
            'days_before_checkin' => $days,
            'percentage' => $percentage,
            'amount_idr' => (int) round($booking->total_idr * $percentage / 100),
        ];
    }

    /**
     * Jumlah hari antara $referenceDate dan tanggal check-in/pakai TERAWAL
     * di booking (checkin untuk item kamar, date untuk item layanan — sama
     * seperti pola nearest_checkin di BookingsTable). Positif = check-in
     * masih di masa depan relatif $referenceDate, negatif = sudah lewat.
     */
    public static function daysBeforeCheckin(Booking $booking, DateTimeInterface $referenceDate): int
    {
        $earliest = $booking->items
            ->map(fn ($item) => $item->schedule_json['checkin'] ?? $item->schedule_json['date'] ?? null)
            ->filter()
            ->sort()
            ->first();

        if (! $earliest) {
            // Tidak ada tanggal terdeteksi sama sekali (seharusnya tidak
            // terjadi di data nyata) -> paling konservatif, anggap H-0.
            return 0;
        }

        return (int) CarbonImmutable::parse($referenceDate)->startOfDay()
            ->diffInDays(CarbonImmutable::parse($earliest)->startOfDay(), false);
    }
}
