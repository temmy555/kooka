<?php

namespace App\Providers\Filament;

use Filament\Http\Middleware\Authenticate;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->authGuard('admin')
            // Branding KOOKA — DESIGN-SYSTEM.md §8.1: palet dihasilkan dari hex
            // token yang sama dipakai situs publik (css/style.css), bukan warna
            // default Filament (Amber). Font body panel TIDAK di-set manual
            // lewat ->font() — default Filament sudah "Inter Variable" (lihat
            // Filament\Panel\Concerns\HasFont::getFontFamily()), persis token
            // --font-body di DESIGN-SYSTEM.md §2.2, jadi tidak perlu override.
            ->colors([
                'primary' => Color::hex('#45593f'), // --sage-700
                'success' => Color::hex('#4f8a52'), // --ok
                'danger' => Color::hex('#b3534a'), // --danger
                'warning' => Color::hex('#c9a87a'), // --sand
                'gray' => Color::hex('#6f6a60'), // dekat --muted, dasar neutral shades
            ])
            // Logo KOOKA yang sama dengan situs publik (DESIGN-SYSTEM.md §8.2)
            // — URL eksternal langsung, BUKAN lewat asset() (itu untuk file
            // lokal di public/, akan merusak URL absolut kalau dipakai di sini).
            ->brandLogo('https://static.wixstatic.com/media/043a56_81105967f67b488abd56fe976db7c357~mv2.png/v1/fill/w_520,h_180,al_c,q_90,enc_auto/file.png')
            ->brandLogoHeight('2.5rem')
            // Tema Vite khusus admin (4 Jul 2026) — tanpa ini, Page/Resource
            // kustom (mis. OccupancyCalendar) hanya bisa memakai kelas yang
            // sudah dipakai komponen Filament bawaan; kelas Tailwind lain
            // yang kita tulis sendiri diam-diam tidak terkompilasi ke CSS.
            // Butuh `npm run build` (atau `npm run dev` saat develop) di
            // root project supaya asset ini benar-benar ada di public/build.
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            // AccountWidget ("Welcome/Sign out") dan FilamentInfoWidget (versi
            // Filament + link Docs/GitHub) SENGAJA dibuang (5 Jul 2026, atas
            // permintaan user) — tidak relevan buat admin operasional KOOKA.
            // Widget dashboard yang dipakai sekarang murni yang di-discover
            // dari App\Filament\Widgets (TodaysBookingsWidget/OperationsStatsWidget).
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->plugins([
                FilamentShieldPlugin::make(),
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
