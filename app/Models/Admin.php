<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

// ERD.md §9 — akun admin/staf panel Filament. Tamu TIDAK punya akun (accountless,
// identifikasi via bookings.code + guest_email) — model ini TIDAK dipakai untuk tamu.
// Role/permission (Owner/Front Desk/Finance/Cleaning Staff, ADMIN-PANEL.md §1.2)
// disimpan lewat spatie/laravel-permission (trait HasRoles), bukan kolom di tabel ini.
class Admin extends Authenticatable implements FilamentUser
{
    use HasRoles, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        // Semua admin yang punya akun boleh masuk panel — pembatasan akses
        // per modul/resource diatur lewat role & permission (Filament Shield),
        // bukan di sini. Lihat ADMIN-PANEL.md §1.2 untuk matrix permission.
        return true;
    }
}
