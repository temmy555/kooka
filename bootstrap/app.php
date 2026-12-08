<?php

use App\Exceptions\AvailabilityException;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withSchedule(function (Schedule $schedule): void {
        // AVAILABILITY.md §6 — job tiap menit yang mengubah hold->expired
        // dan mengembalikan stok untuk booking yang lewat invoice_expires_at
        // tanpa dibayar. `withoutOverlapping` mencegah dua eksekusi tumpang
        // tindih kalau job sebelumnya belum selesai (jaga-jaga volume naik).
        $schedule->command('bookings:expire-holds')->everyMinute()->withoutOverlapping();
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );

        // API-CONTRACT.md §1/§3 — amplop error standar untuk kegagalan
        // availability saat submit booking (409). Disentralkan di sini
        // (bukan try/catch per controller) supaya konsisten di endpoint
        // manapun yang memanggil AvailabilityService::reserve().
        $exceptions->render(function (AvailabilityException $e, Request $request) {
            if (! $request->is('api/*')) {
                return null; // biarkan Laravel menangani seperti biasa di luar API
            }

            return response()->json([
                'error' => [
                    'code' => 'AVAILABILITY_INSUFFICIENT',
                    'message' => 'Salah satu item baru saja habis. Silakan pilih tanggal/jumlah lain.',
                    'details' => $e->details,
                ],
            ], 409);
        });
    })->create();
