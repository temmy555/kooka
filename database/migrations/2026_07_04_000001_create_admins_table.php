<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// ERD.md §9 — tabel akun admin/staf panel. Tamu TIDAK punya akun (accountless,
// identifikasi via bookings.code + guest_email). Peran/role disimpan lewat
// paket spatie/laravel-permission (lihat README.md di folder ini), bukan
// kolom di sini.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admins', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admins');
    }
};
