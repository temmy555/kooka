<?php

namespace App\Providers;

use App\Services\Xendit\XenditGateway;
use App\Services\Xendit\XenditInvoiceGateway;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Xendit\Configuration as XenditConfiguration;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // BookingService bergantung pada interface XenditGateway, bukan SDK
        // langsung (lihat komentar di XenditGateway) — binding di sini,
        // di-override ke FakeXenditGateway di test lewat $this->app->instance().
        $this->app->bind(XenditGateway::class, XenditInvoiceGateway::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // API-CONTRACT.md §1 — endpoint publik yang mengunci/membaca stok
        // dibatasi per-IP untuk mencegah spam hold inventaris (AVAILABILITY.md
        // §6). `availability/check` murni baca tapi tetap dipanggil berkali-
        // kali dari cart, jadi tetap perlu dibatasi wajar (30/menit).
        RateLimiter::for('availability', function ($request) {
            return Limit::perMinute(30)->by($request->ip());
        });

        // API-CONTRACT.md §1 — submit booking mengunci stok sungguhan
        // (hold), jadi dibatasi sama ketatnya dengan availability/check.
        RateLimiter::for('bookings', function ($request) {
            return Limit::perMinute(30)->by($request->ip());
        });

        // API-CONTRACT.md §4 — lookup Kelola Pesanan (kode+email) adalah
        // titik PALING rawan brute-force menebak kombinasi kode booking,
        // jadi jauh lebih ketat dari endpoint publik lain (10/menit/IP,
        // bukan 30/menit).
        RateLimiter::for('bookings-lookup', function ($request) {
            return Limit::perMinute(10)->by($request->ip());
        });

        // Webhook Xendit — lebih longgar karena Xendit retry beberapa kali
        // untuk event yang sama (BOOKING-FLOW.md §4.4); ini jaring pengaman
        // anti-storm, bukan proteksi anti-abuse ketat seperti endpoint publik.
        RateLimiter::for('xendit-webhook', function ($request) {
            return Limit::perMinute(120)->by($request->ip());
        });

        // Xendit PHP SDK (v7, gaya OpenAPI-generator — BUKAN static call
        // model versi lama seperti `\Xendit\Invoice::create()`) butuh key
        // di-set sekali lewat Configuration::setXenditKey() sebelum
        // instansiasi *Api manapun (InvoiceApi, RefundApi, dst — dipakai
        // mulai Tahap 5). Disentralkan di sini supaya controller/service
        // Tahap 5 nanti tidak masing-masing mengulang pemanggilan ini.
        // Dibiarkan kosong dengan aman kalau XENDIT_SECRET_KEY belum diisi
        // (development awal sebelum akun sandbox aktif) — SDK baru butuh
        // key ini saat benar-benar memanggil API, bukan saat boot.
        if (filled(config('services.xendit.secret_key'))) {
            XenditConfiguration::setXenditKey(config('services.xendit.secret_key'));
        }
    }
}
