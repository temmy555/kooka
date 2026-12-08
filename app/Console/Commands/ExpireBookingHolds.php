<?php

namespace App\Console\Commands;

use App\Services\BookingService;
use Illuminate\Console\Command;

// AVAILABILITY.md §6 — dijadwalkan tiap menit lewat bootstrap/app.php
// withSchedule(). Jaring pengaman KEDUA (invoice.expired dari webhook
// Xendit) ada di XenditWebhookController, tapi job ini yang WAJIB selalu
// jalan terlepas dari apakah webhook expired terkirim atau tidak.
class ExpireBookingHolds extends Command
{
    protected $signature = 'bookings:expire-holds';

    protected $description = 'Ubah booking hold yang lewat invoice_expires_at menjadi expired dan kembalikan stoknya.';

    public function handle(BookingService $bookings): int
    {
        $count = $bookings->expireDueHolds();

        if ($count > 0) {
            $this->info("{$count} booking hold di-expire dan stoknya dikembalikan.");
        }

        return self::SUCCESS;
    }
}
