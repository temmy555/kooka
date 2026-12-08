<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

// Catatan: seeder default Laravel (User::factory()) sengaja DIHAPUS — skema
// KOOKA tidak punya tabel `users` sama sekali (tamu accountless, ERD.md §9).
// Seeder ini menggantikannya dengan: 4 role dasar (ADMIN-PANEL.md §1.2) +
// satu akun Owner pertama supaya panel Filament bisa langsung dipakai.
class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 4 role dasar — guard_name 'admin' harus cocok dengan guard di
        // config/auth.php (panel Filament pakai ->authGuard('admin')).
        foreach (['Owner', 'Front Desk', 'Finance', 'Cleaning Staff'] as $roleName) {
            Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'admin']);
        }

        // Akun Owner pertama — password placeholder, WAJIB diganti setelah
        // login pertama kali. 'Owner' otomatis bypass semua permission check
        // lewat Gate::before (config/filament-shield.php super_admin.name).
        $owner = Admin::firstOrCreate(
            ['email' => 'owner@kookaresidencesurabaya.com'],
            ['name' => 'Owner KOOKA', 'password' => Hash::make('ganti-password-ini')]
        );

        if (! $owner->hasRole('Owner')) {
            $owner->assignRole('Owner');
        }

        // Data katalog awal (kamar/layanan/menu) dipindahkan dari prototipe
        // statis js/rooms.js & js/menu.js — lihat CatalogSeeder untuk detail
        // & catatan scope (IMPLEMENTATION-PLAN.md Tahap 3).
        $this->call(CatalogSeeder::class);

        // Isi awal blok CMS (hero + Tentang Kooka) — copy dari teks/gambar
        // yang sebelumnya hardcode, lihat ContentBlockSeeder (Tahap 10).
        $this->call(ContentBlockSeeder::class);

        // Data dummy Galeri Pengalaman (foto+video) supaya section landing
        // page langsung terlihat terisi — lihat GalleryItemSeeder.
        $this->call(GalleryItemSeeder::class);
    }
}
