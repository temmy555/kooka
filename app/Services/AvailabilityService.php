<?php

namespace App\Services;

use App\Exceptions\AvailabilityException;
use App\Models\Block;
use App\Models\Room;
use App\Models\Service;
use App\Models\ServiceCapacity;
use App\Models\StayInventory;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Inti anti-overbooking KOOKA (AVAILABILITY.md, IMPLEMENTATION-PLAN.md
 * Tahap 4). Dua operasi utama:
 *
 * - checkAvailability(): baca-saja, TIDAK mengunci/menulis apa pun
 *   (API-CONTRACT.md §2) — dipakai berkali-kali saat tamu isi cart.
 * - reserve(): mengunci + mengurangi stok secara atomik untuk SEMUA item
 *   sekaligus (guarded UPDATE via lockForUpdate, AVAILABILITY.md §5.2 +
 *   §8) — dipakai saat submit booking (Tahap 5, API-CONTRACT.md §3).
 *
 * Bentuk tiap item (sama seperti API-CONTRACT.md §2):
 *   Room:    ['bookable_type' => 'room', 'bookable_id' => int, 'checkin' => 'Y-m-d', 'checkout' => 'Y-m-d', 'qty' => int]
 *   Service: ['bookable_type' => 'service', 'bookable_id' => int, 'date' => 'Y-m-d', 'time' => 'H:i'|null, 'qty' => int]
 */
class AvailabilityService
{
    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array{available: bool, items: array<int, array<string, mixed>>}
     */
    public function checkAvailability(array $items): array
    {
        $results = [];
        $allAvailable = true;

        foreach ($items as $item) {
            $result = $item['bookable_type'] === 'room'
                ? $this->checkStay(
                    (int) $item['bookable_id'],
                    $item['checkin'],
                    $item['checkout'],
                    (int) ($item['qty'] ?? 1)
                )
                : $this->checkServiceSlot(
                    (int) $item['bookable_id'],
                    $item['date'],
                    $item['time'] ?? null,
                    (int) ($item['qty'] ?? 1)
                );

            if (! $result['available']) {
                $allAvailable = false;
            }

            $results[] = [
                'bookable_type' => $item['bookable_type'],
                'bookable_id' => $item['bookable_id'],
                'available' => $result['available'],
                'remaining' => $result['remaining'],
            ];
        }

        return ['available' => $allAvailable, 'items' => $results];
    }

    /**
     * Kunci & kurangi stok SEMUA item sekaligus, atomik — semua berhasil
     * atau semua ROLLBACK (AVAILABILITY.md §8, TESTING-STRATEGY.md §4.2 #2-3).
     * Lempar AvailabilityException kalau ada item yang tidak cukup.
     *
     * Dipakai untuk pemanggilan BERDIRI SENDIRI (tidak dibungkus transaksi
     * lain di luar). Kalau dipanggil dari alur yang BUTUH stok-lock + efek
     * lain (mis. buat booking + panggil Xendit) jadi SATU transaksi besar
     * (API-CONTRACT.md §3), JANGAN panggil reserve() begitu saja di dalam
     * transaksi sendiri — panggil ensureRowsExist() dulu di luar transaksi,
     * baru lockAndIncrement() di dalamnya (lihat BookingService::createBooking()
     * untuk contoh nyata + kenapa ini penting).
     *
     * @param  array<int, array<string, mixed>>  $items
     *
     * @throws AvailabilityException
     */
    public function reserve(array $items): void
    {
        $this->ensureRowsExist($items);

        DB::transaction(function () use ($items) {
            $this->lockAndIncrement($items);
        });
    }

    /**
     * Fase 1: pastikan semua baris inventaris/kapasitas ADA, DI LUAR
     * transaksi apa pun (termasuk transaksi milik PEMANGGIL, bukan cuma
     * transaksi internal method ini). Kalau lazy-create dilakukan DI DALAM
     * sebuah transaksi, gagal INSERT karena unique constraint (dua proses
     * sama-sama coba buat baris yang sama) akan meracuni SELURUH transaksi
     * PostgreSQL yang sedang membungkusnya (semua statement berikutnya
     * ditolak sampai ROLLBACK) — termasuk kalau transaksi itu punya efek
     * lain yang tidak seharusnya ikut batal (bug nyata yang sempat kejadian
     * di Tahap 5: baris ini dulunya dipanggil dari DALAM transaksi
     * BookingService, membuat rollback booking yang gagal karena SATU item
     * penuh ikut menghapus baris stay_inventory milik item LAIN yang
     * sebenarnya baru saja berhasil di-lazy-init).
     *
     * @param  array<int, array<string, mixed>>  $items
     */
    public function ensureRowsExist(array $items): void
    {
        foreach ($items as $item) {
            $this->ensureRowsExistForItem($item);
        }
    }

    /**
     * Fase 2: kunci baris yang SUDAH dipastikan ada (lewat ensureRowsExist()
     * sebelumnya) satu-satu dengan urutan KONSISTEN (bukan urutan request —
     * mencegah deadlock saat dua reservasi sama-sama memesan >1 tipe dengan
     * urutan terbalik, TESTING-STRATEGY.md §4.2 #8), evaluasi ulang sisa
     * stok, baru increment. HARUS dipanggil di dalam sebuah DB::transaction
     * (baik milik sendiri lewat reserve(), atau milik pemanggil kalau perlu
     * digabung dengan efek lain — lihat catatan di reserve()).
     *
     * @param  array<int, array<string, mixed>>  $items
     *
     * @throws AvailabilityException
     */
    public function lockAndIncrement(array $items): void
    {
        $lockPlan = $this->buildLockPlan($items);
        usort($lockPlan, fn ($a, $b) => $a['sort_key'] <=> $b['sort_key']);

        $lockedRows = [];

        foreach ($lockPlan as $plan) {
            $row = $plan['type'] === 'stay'
                ? StayInventory::where('room_type_id', $plan['room_type_id'])
                    ->where('date', $plan['date'])
                    ->lockForUpdate()
                    ->firstOrFail()
                : ServiceCapacity::where('service_id', $plan['service_id'])
                    ->where('date', $plan['date'])
                    ->where('slot_start', $plan['slot_start'])
                    ->lockForUpdate()
                    ->firstOrFail();

            $lockedRows[] = $plan + ['row' => $row];
        }

        $insufficient = [];

        // Blokir admin (dicek setelah lock diambil, supaya tidak ada
        // celah antara cek blocks dan increment stok).
        foreach ($items as $item) {
            if ($this->isBlocked($item)) {
                $insufficient[] = [
                    'bookable_type' => $item['bookable_type'],
                    'bookable_id' => $item['bookable_id'],
                    'remaining' => 0,
                ];
            }
        }

        // Guarded check: evaluasi ULANG tiap baris terkunci terhadap
        // qty yang diminta. lockForUpdate menjamin ini nilai TERBARU
        // (bukan snapshot sebelum transaksi lain commit).
        foreach ($lockedRows as $locked) {
            $remaining = $locked['type'] === 'stay'
                ? $locked['row']->units_total - $locked['row']->units_booked
                : $locked['row']->capacity_total - $locked['row']->capacity_booked;

            if ($remaining < $locked['qty']) {
                $insufficient[] = [
                    'bookable_type' => $locked['ref']['bookable_type'],
                    'bookable_id' => $locked['ref']['bookable_id'],
                    'remaining' => max(0, $remaining),
                ];
            }
        }

        if ($insufficient !== []) {
            throw new AvailabilityException($insufficient);
        }

        foreach ($lockedRows as $locked) {
            $locked['row']->increment(
                $locked['type'] === 'stay' ? 'units_booked' : 'capacity_booked',
                $locked['qty']
            );
        }
    }

    /**
     * Kembalikan stok (dipakai saat hold expired / booking dibatalkan —
     * Tahap 5). Dilindungi lockForUpdate + floor di 0 supaya double-release
     * tidak sengaja bikin units_booked negatif.
     *
     * @param  array<int, array<string, mixed>>  $items
     */
    public function release(array $items): void
    {
        DB::transaction(function () use ($items) {
            foreach ($items as $item) {
                $qty = (int) ($item['qty'] ?? 1);

                if ($item['bookable_type'] === 'room') {
                    foreach ($this->nightsBetween($item['checkin'], $item['checkout']) as $date) {
                        $row = StayInventory::where('room_type_id', $item['bookable_id'])
                            ->where('date', $date)
                            ->lockForUpdate()
                            ->first();

                        if ($row) {
                            $row->units_booked = max(0, $row->units_booked - $qty);
                            $row->save();
                        }
                    }

                    continue;
                }

                $service = Service::findOrFail($item['bookable_id']);
                $slot = $service->unit === 'day' ? null : ($item['time'] ?? null);

                $row = ServiceCapacity::where('service_id', $item['bookable_id'])
                    ->where('date', $item['date'])
                    ->where('slot_start', $slot)
                    ->lockForUpdate()
                    ->first();

                if ($row) {
                    $row->capacity_booked = max(0, $row->capacity_booked - $qty);
                    $row->save();
                }
            }
        });
    }

    /**
     * Tanggal malam half-open [checkin, checkout) — AVAILABILITY.md §2.2.
     *
     * @return array<int, string>
     */
    protected function nightsBetween(string $checkin, string $checkout): array
    {
        $dates = [];
        $cursor = CarbonImmutable::parse($checkin);
        $end = CarbonImmutable::parse($checkout);

        while ($cursor->lt($end)) {
            $dates[] = $cursor->toDateString();
            $cursor = $cursor->addDay();
        }

        return $dates;
    }

    protected function checkStay(int $roomTypeId, string $checkin, string $checkout, int $qty): array
    {
        $room = Room::find($roomTypeId);

        if (! $room) {
            return ['available' => false, 'remaining' => 0];
        }

        $nights = $this->nightsBetween($checkin, $checkout);

        if ($nights === []) {
            return ['available' => false, 'remaining' => 0];
        }

        $existingRows = StayInventory::where('room_type_id', $roomTypeId)
            ->whereIn('date', $nights)
            ->get()
            ->keyBy(fn (StayInventory $row) => $row->date->toDateString());

        $minRemaining = null;

        foreach ($nights as $date) {
            $row = $existingRows->get($date);
            // Baris belum ada = belum pernah dipesan sama sekali untuk
            // tanggal ini -> dianggap penuh tersedia sejumlah default tipe
            // (AVAILABILITY.md §3 "lazy init"), TANPA membuat baris di sini.
            $remaining = $row ? ($row->units_total - $row->units_booked) : $room->default_units;
            $minRemaining = $minRemaining === null ? $remaining : min($minRemaining, $remaining);
        }

        $blocked = $this->isBlocked([
            'bookable_type' => 'room',
            'bookable_id' => $roomTypeId,
            'checkin' => $checkin,
            'checkout' => $checkout,
        ]);

        return [
            'available' => (! $blocked) && $minRemaining >= $qty,
            'remaining' => $blocked ? 0 : $minRemaining,
        ];
    }

    protected function checkServiceSlot(int $serviceId, string $date, ?string $time, int $qty): array
    {
        $service = Service::find($serviceId);

        if (! $service) {
            return ['available' => false, 'remaining' => 0];
        }

        $slot = $service->unit === 'day' ? null : $time;

        $row = ServiceCapacity::where('service_id', $serviceId)
            ->where('date', $date)
            ->where('slot_start', $slot)
            ->first();

        $remaining = $row ? ($row->capacity_total - $row->capacity_booked) : $service->capacity;

        $blocked = $this->isBlocked([
            'bookable_type' => 'service',
            'bookable_id' => $serviceId,
            'date' => $date,
        ]);

        return [
            'available' => (! $blocked) && $remaining >= $qty,
            'remaining' => $blocked ? 0 : $remaining,
        ];
    }

    /** Pastikan baris stay_inventory/service_capacity ada untuk SATU item — idempoten, aman dipanggil konkuren. */
    protected function ensureRowsExistForItem(array $item): void
    {
        if ($item['bookable_type'] === 'room') {
            $room = Room::findOrFail($item['bookable_id']);

            foreach ($this->nightsBetween($item['checkin'], $item['checkout']) as $date) {
                $this->ensureStayRow((int) $item['bookable_id'], $date, $room->default_units);
            }

            return;
        }

        $service = Service::findOrFail($item['bookable_id']);
        $slot = $service->unit === 'day' ? null : ($item['time'] ?? null);
        $this->ensureServiceRow((int) $item['bookable_id'], $item['date'], $slot, $service->capacity);
    }

    protected function ensureStayRow(int $roomTypeId, string $date, int $defaultUnits): void
    {
        try {
            StayInventory::firstOrCreate(
                ['room_type_id' => $roomTypeId, 'date' => $date],
                ['units_total' => $defaultUnits, 'units_booked' => 0]
            );
        } catch (UniqueConstraintViolationException) {
            // Race SUNGGUHAN: transaksi lain barusan insert baris
            // (room_type_id, date) yang sama di antara SELECT dan INSERT
            // firstOrCreate. Baris sudah ada sekarang — fase 2 (lock) akan
            // menemukannya. SENGAJA hanya menangkap exception unique-
            // constraint ini secara spesifik (bukan QueryException umum),
            // supaya bug schema/tipe data lain tidak ikut tertelan diam-diam
            // seolah-olah "race yang wajar".
        }
    }

    protected function ensureServiceRow(int $serviceId, string $date, ?string $slotStart, int $defaultCapacity): void
    {
        try {
            ServiceCapacity::firstOrCreate(
                ['service_id' => $serviceId, 'date' => $date, 'slot_start' => $slotStart],
                ['capacity_total' => $defaultCapacity, 'capacity_booked' => 0]
            );
        } catch (UniqueConstraintViolationException) {
            // Sama seperti ensureStayRow() — race sungguhan, baris sudah ada.
        }
    }

    /**
     * Pecah item menjadi rencana per-baris (satu baris stay = satu malam),
     * lengkap dengan sort_key untuk urutan akuisisi lock yang konsisten.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array<string, mixed>>
     */
    protected function buildLockPlan(array $items): array
    {
        $plan = [];

        foreach ($items as $item) {
            $qty = (int) ($item['qty'] ?? 1);

            if ($item['bookable_type'] === 'room') {
                foreach ($this->nightsBetween($item['checkin'], $item['checkout']) as $date) {
                    $plan[] = [
                        'type' => 'stay',
                        'room_type_id' => (int) $item['bookable_id'],
                        'date' => $date,
                        'qty' => $qty,
                        'sort_key' => sprintf('room:%06d:%s', $item['bookable_id'], $date),
                        'ref' => ['bookable_type' => 'room', 'bookable_id' => $item['bookable_id']],
                    ];
                }

                continue;
            }

            $service = Service::findOrFail($item['bookable_id']);
            $slot = $service->unit === 'day' ? null : ($item['time'] ?? null);

            $plan[] = [
                'type' => 'service',
                'service_id' => (int) $item['bookable_id'],
                'date' => $item['date'],
                'slot_start' => $slot,
                'qty' => $qty,
                'sort_key' => sprintf('service:%06d:%s:%s', $item['bookable_id'], $item['date'], $slot ?? ''),
                'ref' => ['bookable_type' => 'service', 'bookable_id' => $item['bookable_id']],
            ];
        }

        return $plan;
    }

    /** Blokir admin aktif (AVAILABILITY.md §9) — tanggal yang diblok dianggap tidak tersedia. */
    protected function isBlocked(array $item): bool
    {
        if ($item['bookable_type'] === 'room') {
            return Block::where('blockable_type', 'room_type')
                ->where('blockable_id', $item['bookable_id'])
                ->where('date_start', '<', $item['checkout'])
                ->where('date_end', '>=', $item['checkin'])
                ->exists();
        }

        return Block::where('blockable_type', 'service')
            ->where('blockable_id', $item['bookable_id'])
            ->where('date_start', '<=', $item['date'])
            ->where('date_end', '>=', $item['date'])
            ->exists();
    }
}
