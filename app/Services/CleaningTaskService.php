<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\Booking;
use App\Models\CleaningTask;
use Carbon\CarbonImmutable;

/**
 * ERD.md §7 — jadwal cleaning per tipe kamar. Ini SATU-SATUNYA jalur yang
 * boleh membuat baris `cleaning_tasks` dengan `trigger_source = checkout`
 * (dipanggil dari BookingService::markCheckedOut()); Filament resource
 * hanya boleh membuat baris `manual`/`recurring` lewat form, tidak pernah
 * `checkout` (itu selalu otomatis).
 */
class CleaningTaskService
{
    /**
     * Buat 1 baris `cleaning_tasks` untuk TIAP item kamar (bookable_type =
     * `room`) di booking yang baru saja ditandai check-out. Item layanan
     * (tur/aktivitas) diabaikan — cleaning cuma relevan untuk kamar.
     *
     * SENGAJA idempoten (`firstOrCreate` dikunci ke `booking_item_id`) —
     * aman dipanggil berkali-kali kalau "Tandai Check-out" ter-klik dobel
     * atau dipanggil ulang, tidak akan membuat tugas cleaning duplikat
     * untuk item yang sama.
     */
    public function createForCheckout(Booking $booking): void
    {
        foreach ($booking->items as $item) {
            if ($item->bookable_type !== 'room') {
                continue;
            }

            $checkout = $item->schedule_json['checkout'] ?? null;

            if (! $checkout) {
                continue;
            }

            CleaningTask::firstOrCreate(
                ['booking_item_id' => $item->id],
                [
                    'room_type_id' => $item->bookable_id,
                    'trigger_source' => 'checkout',
                    'due_date' => CarbonImmutable::parse($checkout)->toDateString(),
                    'status' => 'pending',
                ]
            );
        }
    }

    /**
     * ADMIN-PANEL.md §3.5 "Tandai Selesai" — bisa dilakukan Front Desk atau
     * Cleaning Staff (§1.2), akses diatur lewat permission Filament Shield,
     * bukan hardcode di sini.
     */
    public function markDone(CleaningTask $task, Admin $admin, ?string $notes = null): CleaningTask
    {
        $task->update([
            'status' => 'done',
            'completed_by' => $admin->id,
            'completed_at' => CarbonImmutable::now(),
            'notes' => $notes ?? $task->notes,
        ]);

        return $task->fresh();
    }
}
