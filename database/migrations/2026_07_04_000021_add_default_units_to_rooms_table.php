<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// AVAILABILITY.md §2.1/§3 — gap yang baru ketahuan saat implementasi Tahap 4:
// `stay_inventory` butuh "units_total = default tipe" saat lazy-init baris
// tanggal baru (AVAILABILITY.md §3 catatan), tapi kolom itu TIDAK PERNAH ada
// di `rooms` (ERD.md §2 hanya punya `capacity` = kapasitas tamu per unit,
// BUKAN jumlah unit fisik per tipe). Tanpa kolom ini, tidak ada "sumber
// default" untuk membuat baris stay_inventory pertama kali secara otomatis.
// Migration baru (bukan edit migration lama) karena migration lama sudah
// dianggap final/sudah di-review — pola yang sama dipakai untuk penambahan
// permission/activitylog di Tahap 1.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rooms', function (Blueprint $table) {
            // Default 1 = aman (tidak mengasumsikan stok berlebih untuk tipe
            // yang belum diisi admin) — WAJIB diisi ulang oleh admin sesuai
            // jumlah unit fisik sungguhan per tipe (contoh AVAILABILITY.md
            // §2: One Bed Villa 8 unit, Two Bed Villa 3 unit, dst).
            $table->unsignedSmallInteger('default_units')->default(1)->after('beds');
        });
    }

    public function down(): void
    {
        Schema::table('rooms', function (Blueprint $table) {
            $table->dropColumn('default_units');
        });
    }
};
