<?php

namespace App\Services;

use App\Exceptions\AvailabilityException;
use App\Exceptions\InvalidBookingStatusException;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\PriceOverride;
use App\Models\Room;
use App\Models\Service;
use App\Notifications\BookingConfirmed;
use App\Services\Xendit\XenditGateway;
use App\Support\BookingCodeGenerator;
use App\Support\PricingResolver;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

/**
 * Inti alur booking (API-CONTRACT.md §3, BOOKING-FLOW.md §2.1 langkah 5-6).
 *
 * `createBooking()` mengikuti urutan PERSIS seperti didokumentasikan di
 * API-CONTRACT.md §3 "Alur di server": kunci stok -> buat booking (hold) ->
 * panggil Xendit Invoices API -> simpan invoice id -> commit SATU transaksi.
 * Ini SENGAJA menahan transaksi DB terbuka selama panggilan HTTP ke Xendit
 * (biasanya dihindari demi lock yang lama), tapi dipilih di sini karena
 * menjamin tidak pernah ada booking "hold" tanpa invoice yang menyertainya —
 * kalau panggilan Xendit gagal, SELURUH transaksi (termasuk kunci stok)
 * rollback bersih, tamu bisa langsung coba lagi tanpa slot ganjil ter-hold.
 */
class BookingService
{
    // AVAILABILITY.md §6 merekomendasikan 15-30 menit; BOOKING-FLOW.md §4.2
    // memberi contoh invoice_duration 1800 detik (30 menit) — dipakai persis.
    public const HOLD_MINUTES = 30;

    private const TAX_RATE = 0.11; // BOOKING-FLOW.md §2.1 langkah 4 — pajak 11%

    public function __construct(
        private AvailabilityService $availability,
        private XenditGateway $xendit,
        private CleaningTaskService $cleaningTasks,
    ) {}

    /**
     * @param  array{name: string, email: string, phone: string, country?: ?string}  $guest
     * @param  array<int, array<string, mixed>>  $items  Bentuk sama seperti AvailabilityService (API-CONTRACT.md §2)
     * @return array{booking: Booking, invoice_url: string}
     *
     * @throws \App\Exceptions\AvailabilityException Salah satu item tidak cukup tersedia (409)
     */
    public function createBooking(
        array $guest,
        array $items,
        ?string $note,
        ?string $displayCurrency,
        ?float $displayRate,
        ?float $displayTotal,
    ): array {
        $priced = $this->priceItems($items);

        $subtotalIdr = (int) array_sum(array_column($priced, 'subtotal_idr'));
        $taxIdr = (int) round($subtotalIdr * self::TAX_RATE);
        $totalIdr = $subtotalIdr + $taxIdr;

        // KRUSIAL: ensureRowsExist() harus jalan DI LUAR transaksi di bawah,
        // BUKAN dipanggil lewat AvailabilityService::reserve() (yang akan
        // menjalankannya di dalam transaksi kita kalau dipanggil dari sini).
        // Lihat komentar panjang di AvailabilityService::ensureRowsExist()
        // — bug nyata pernah terjadi persis karena ini sebelum diperbaiki:
        // rollback booking yang gagal ikut menghapus baris stay_inventory
        // milik item lain yang sebenarnya baru berhasil di-lazy-init.
        $this->availability->ensureRowsExist($items);

        return DB::transaction(function () use ($guest, $items, $priced, $note, $displayCurrency, $displayRate, $displayTotal, $subtotalIdr, $taxIdr, $totalIdr) {
            // Lempar AvailabilityException kalau ada item penuh — otomatis
            // membatalkan transaksi ini juga (belum ada apa pun yang dibuat
            // sebelum baris ini, jadi rollback-nya trivial di titik ini).
            // lockAndIncrement() (bukan reserve()) supaya lock+increment ini
            // ikut SATU transaksi yang sama dengan pembuatan booking +
            // panggilan Xendit di bawah (API-CONTRACT.md §3).
            $this->availability->lockAndIncrement($items);

            $booking = Booking::create([
                'code' => BookingCodeGenerator::generate(),
                'guest_name' => $guest['name'],
                'guest_email' => $guest['email'],
                'guest_phone' => $guest['phone'],
                'guest_country' => $guest['country'] ?? null,
                'note' => $note,
                'status' => 'hold',
                'subtotal_idr' => $subtotalIdr,
                'tax_idr' => $taxIdr,
                'total_idr' => $totalIdr,
                'display_currency' => $displayCurrency,
                'display_rate' => $displayRate,
                'display_total' => $displayTotal,
                'invoice_expires_at' => CarbonImmutable::now()->addMinutes(self::HOLD_MINUTES),
            ]);

            foreach ($priced as $itemAttributes) {
                $booking->items()->create($itemAttributes);
            }

            // success_redirect_url/failure_redirect_url (BOOKING-FLOW.md §4.2)
            // mengarahkan browser tamu kembali ke situs KOOKA setelah bayar/
            // gagal di halaman checkout Xendit. SEKALI LAGI: ini murni UX
            // ("cek email Anda") — BookingResultController yang menerima
            // redirect ini SENGAJA tidak query status booking, karena status
            // resmi hanya berubah lewat webhook invoice.paid (§4.3).
            $invoice = $this->xendit->createInvoice(
                externalId: $booking->code,
                amountIdr: $totalIdr,
                payerEmail: $guest['email'],
                description: "Booking KOOKA Residence - {$booking->code}",
                durationSeconds: self::HOLD_MINUTES * 60,
                successRedirectUrl: route('booking.success', ['code' => $booking->code]),
                failureRedirectUrl: route('booking.failed', ['code' => $booking->code]),
            );

            $booking->update(['xendit_invoice_id' => $invoice['invoice_id']]);

            return ['booking' => $booking->fresh('items'), 'invoice_url' => $invoice['invoice_url']];
        });
    }

    /**
     * Transisi hold -> paid, dipanggil dari webhook `invoice.paid`
     * (BOOKING-FLOW.md §4.3, ERD.md §4). Idempoten di level status: kalau
     * booking bukan lagi `hold`, dianggap sudah diproses sebelumnya dan
     * TIDAK ditimpa ulang (TESTING-STRATEGY.md §5.2 #2/#4) — lapisan
     * idempotensi UTAMA (xendit_events.event_id unique) ada di pemanggil
     * (XenditWebhookController), ini lapisan jaga kedua di level state.
     */
    public function markPaidFromWebhook(string $bookingCode, ?string $paymentMethod): void
    {
        $booking = Booking::where('code', $bookingCode)->first();

        if (! $booking) {
            Log::channel('booking')->warning("Webhook invoice.paid diterima untuk kode booking yang tidak ditemukan: {$bookingCode}");

            return;
        }

        // Sama seperti createBooking(): ensureRowsExist() WAJIB di luar
        // transaksi (lihat komentar panjang di AvailabilityService). Di jalur
        // normal (booking masih `hold`) ini no-op murni (baris sudah ada
        // sejak booking dibuat). Hanya relevan kalau status `expired` dan
        // kita akan mencoba re-hold di bawah.
        if ($booking->status === 'expired') {
            $this->availability->ensureRowsExist($this->itemsFromBooking($booking));
        }

        DB::transaction(function () use ($bookingCode, $paymentMethod) {
            $booking = Booking::where('code', $bookingCode)->lockForUpdate()->first();

            if ($booking->status === 'hold') {
                $booking->update([
                    'status' => 'paid',
                    'paid_at' => CarbonImmutable::now(),
                    'payment_method' => $paymentMethod,
                ]);
                $this->sendConfirmation($booking);

                return;
            }

            if ($booking->status === 'expired') {
                // BOOKING-FLOW.md edge case: webhook lunas datang SETELAH
                // hold sudah kedaluwarsa & stoknya sudah dilepas (mungkin
                // sudah direbut booking lain). Coba re-hold; kalau slotnya
                // sudah habis, JANGAN bikin jalur refund otomatis di luar
                // mekanisme resmi (Tahap 7 belum ada) — cukup log keras
                // untuk intervensi admin manual.
                try {
                    $this->availability->lockAndIncrement($this->itemsFromBooking($booking));
                    $booking->update([
                        'status' => 'paid',
                        'paid_at' => CarbonImmutable::now(),
                        'payment_method' => $paymentMethod,
                    ]);
                    $this->sendConfirmation($booking);
                    Log::channel('booking')->warning("Booking {$bookingCode}: webhook paid diterima setelah hold expired, berhasil di-re-hold otomatis (stok masih tersedia).");
                } catch (AvailabilityException) {
                    Log::channel('booking')->error("Booking {$bookingCode}: webhook paid diterima setelah hold expired DAN slot sudah direbut booking lain — BUTUH INTERVENSI ADMIN MANUAL (lihat BOOKING-FLOW.md §8 baris 'webhook paid setelah hold expired').");
                }

                return;
            }

            // Status lain (paid/confirmed/checked_in/dst) -> sudah pernah
            // diproses, no-op murni (idempoten by design).
            Log::channel('booking')->info("Webhook invoice.paid untuk {$bookingCode} diabaikan — status sudah '{$booking->status}'.");
        });
    }

    /**
     * Transisi hold -> expired + lepas stok. Dipakai OLEH DUA jalur yang
     * disengaja tumpang tindih (AVAILABILITY.md §6, BOOKING-FLOW.md §4.3):
     * job terjadwal `bookings:expire-holds` (jalur utama) DAN webhook
     * `invoice.expired` dari Xendit (jaring pengaman kedua, kalau-kalau job
     * telat jalan). Aman dipanggil dua kali untuk booking yang sama — no-op
     * kalau statusnya sudah bukan `hold` lagi.
     */
    public function expireBooking(Booking $booking): void
    {
        DB::transaction(function () use ($booking) {
            $fresh = Booking::where('id', $booking->id)->lockForUpdate()->first();

            if (! $fresh || $fresh->status !== 'hold') {
                return; // sudah paid/expired duluan — jangan menimpa (TESTING-STRATEGY §5.2 #4)
            }

            $this->availability->release($this->itemsFromBooking($fresh));
            $fresh->update(['status' => 'expired']);
        });
    }

    /**
     * Dipanggil job terjadwal `bookings:expire-holds` tiap menit
     * (AVAILABILITY.md §6). Mengembalikan jumlah booking yang di-expire,
     * untuk logging/observability command-nya.
     */
    public function expireDueHolds(): int
    {
        $due = Booking::where('status', 'hold')
            ->where('invoice_expires_at', '<', CarbonImmutable::now())
            ->get();

        foreach ($due as $booking) {
            $this->expireBooking($booking);
        }

        return $due->count();
    }

    /**
     * ADMIN-PANEL.md §3.1 "Tandai Check-in" (Tahap 9, sebelumnya ditunda
     * dari Tahap 5). Hanya valid dari status `paid`/`confirmed`
     * (Booking::canCheckIn()) — dikunci pakai `lockForUpdate()` supaya dua
     * klik nyaris bersamaan tidak lolos double-transition.
     *
     * @throws InvalidBookingStatusException Transisi tidak valid dari status saat ini.
     */
    public function markCheckedIn(Booking $booking): void
    {
        DB::transaction(function () use ($booking) {
            $fresh = Booking::where('id', $booking->id)->lockForUpdate()->first();

            if (! $fresh->canCheckIn()) {
                throw new InvalidBookingStatusException("Booking {$fresh->code} tidak bisa ditandai check-in dari status '{$fresh->status}'.");
            }

            $fresh->update(['status' => 'checked_in']);
        });
    }

    /**
     * ADMIN-PANEL.md §3.1 "Tandai Check-out". Hanya valid dari status
     * `checked_in` (Booking::canCheckOut()). Memicu
     * CleaningTaskService::createForCheckout() (ERD.md §7) — SATU baris
     * `cleaning_tasks` per item kamar di booking ini, di dalam transaksi
     * yang sama supaya tidak ada kondisi "checked_out tapi tugas cleaning
     * gagal terbuat" yang lolos diam-diam.
     *
     * @throws InvalidBookingStatusException Transisi tidak valid dari status saat ini.
     */
    public function markCheckedOut(Booking $booking): void
    {
        DB::transaction(function () use ($booking) {
            $fresh = Booking::where('id', $booking->id)->lockForUpdate()->first();

            if (! $fresh->canCheckOut()) {
                throw new InvalidBookingStatusException("Booking {$fresh->code} tidak bisa ditandai check-out dari status '{$fresh->status}'.");
            }

            $fresh->update(['status' => 'checked_out']);
            $this->cleaningTasks->createForCheckout($fresh->fresh('items'));
        });
    }

    private function sendConfirmation(Booking $booking): void
    {
        Notification::route('mail', $booking->guest_email)->notify(new BookingConfirmed($booking));

        // WA belum diintegrasikan — provider masih keputusan terbuka
        // (PRD.md §12). Dicatat eksplisit supaya kelihatan di log booking,
        // bukan diam-diam terlewat begitu provider akhirnya dipilih.
        Log::channel('booking')->info("Booking {$booking->code}: notifikasi email terkirim (queued). WA BELUM terkirim — provider belum dipilih, lihat PRD.md §12.");
    }

    /**
     * Rekonstruksi bentuk item AvailabilityService dari booking_items yang
     * sudah tersimpan — dipakai saat release() (expire, atau pembatalan
     * disetujui — CancellationService::approve(), Tahap 7) maupun reserve()
     * ulang (re-hold di markPaidFromWebhook()). PUBLIC (bukan private) sejak
     * Tahap 7 karena CancellationService juga perlu melepas inventaris
     * dengan bentuk item yang sama persis.
     *
     * @return array<int, array<string, mixed>>
     */
    public function itemsFromBooking(Booking $booking): array
    {
        return $booking->items->map(function (BookingItem $item) {
            if ($item->bookable_type === 'room') {
                return [
                    'bookable_type' => 'room',
                    'bookable_id' => $item->bookable_id,
                    'checkin' => $item->schedule_json['checkin'],
                    'checkout' => $item->schedule_json['checkout'],
                    'qty' => $item->qty,
                ];
            }

            return [
                'bookable_type' => 'service',
                'bookable_id' => $item->bookable_id,
                'date' => $item->schedule_json['date'],
                'time' => $item->schedule_json['time'] ?? null,
                'qty' => $item->qty,
            ];
        })->all();
    }

    /**
     * Snapshot harga dari katalog, MEMPERHITUNGKAN `price_overrides` aktif
     * (Tahap 8, BOOKING-FLOW.md §9, ERD.md §11 prinsip #1 — harga efektif
     * disalin ke `booking_items.price_idr`/`subtotal_idr` SAAT booking
     * dibuat; kalau admin mengubah/menghapus override setelahnya, booking
     * yang sudah ada tidak ikut berubah).
     *
     * Untuk item kamar, harga dihitung PER MALAM (BOOKING-FLOW.md §9.2)
     * karena override bisa hanya berlaku sebagian dari masa inap (mis. 3
     * malam menginap, cuma 1 malam kena harga libur) — override diambil
     * SEKALI per kamar (bukan satu query per malam, lihat
     * PriceOverride::activeOverridesFor()) lalu di-resolve ke tiap tanggal
     * malam di memori. `price_idr` hasil di sini adalah RATA-RATA per malam
     * (supaya invarian lama `price_idr * nights * qty ≈ subtotal_idr` tetap
     * kira-kira berlaku untuk tampilan "Harga/unit" di admin), sedangkan
     * `subtotal_idr` SELALU benar persis dari penjumlahan per malam.
     * `schedule_json.nightly_breakdown` HANYA disertakan kalau harga
     * per-malamnya benar-benar bervariasi (§9.2 — transparansi rincian),
     * supaya tidak membengkakkan data untuk kasus normal tanpa override.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array<string, mixed>>
     */
    private function priceItems(array $items): array
    {
        $priced = [];

        foreach ($items as $item) {
            $qty = (int) ($item['qty'] ?? 1);

            if ($item['bookable_type'] === 'room') {
                $room = Room::findOrFail($item['bookable_id']);
                $checkin = CarbonImmutable::parse($item['checkin']);
                $checkout = CarbonImmutable::parse($item['checkout']);
                $nights = $checkin->diffInDays($checkout);

                $overrides = PriceOverride::activeOverridesFor('room', $room->id);
                $nightlyBreakdown = [];
                $sumPerNight = 0;

                for ($i = 0; $i < $nights; $i++) {
                    $night = $checkin->addDays($i);
                    $resolved = PricingResolver::resolveForDate($overrides, $night, $room->price_idr);
                    $nightlyBreakdown[] = ['date' => $night->toDateString(), 'price_idr' => $resolved['price_idr']];
                    $sumPerNight += $resolved['price_idr'];
                }

                $scheduleJson = [
                    'checkin' => $item['checkin'],
                    'checkout' => $item['checkout'],
                ];

                // Hanya sertakan rincian kalau ADA variasi harga antar malam
                // (override cuma menyentuh sebagian masa inap) — BOOKING-
                // FLOW.md §9.2 menyebut ini "untuk transparansi", bukan
                // kewajiban selalu ada.
                if (count(array_unique(array_column($nightlyBreakdown, 'price_idr'))) > 1) {
                    $scheduleJson['nightly_breakdown'] = $nightlyBreakdown;
                }

                $priced[] = [
                    'bookable_type' => 'room',
                    'bookable_id' => $room->id,
                    'unit' => 'night',
                    'qty' => $qty,
                    'price_idr' => $nights > 0 ? (int) round($sumPerNight / $nights) : $room->price_idr,
                    'subtotal_idr' => $sumPerNight * $qty,
                    'schedule_json' => $scheduleJson,
                ];

                continue;
            }

            $service = Service::findOrFail($item['bookable_id']);
            $overrides = PriceOverride::activeOverridesFor('service', $service->id);
            $resolved = PricingResolver::resolveForDate($overrides, $item['date'], $service->price_idr);

            $priced[] = [
                'bookable_type' => 'service',
                'bookable_id' => $service->id,
                'unit' => $service->unit,
                'qty' => $qty,
                'price_idr' => $resolved['price_idr'],
                'subtotal_idr' => $resolved['price_idr'] * $qty,
                'schedule_json' => [
                    'date' => $item['date'],
                    'time' => $item['time'] ?? null,
                ],
            ];
        }

        return $priced;
    }
}
