<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// 6 Jul 2026 — user ingin video looping (autoplay, muted) di section
// "Tentang KOOKA" alih-alih foto statis. Opsi yang dipilih user: video
// diupload SENDIRI lewat panel admin (bukan link YouTube — YouTube tidak
// bisa dijadikan loop ambient bersih tanpa kontrol/watermark platform).
//
// Kolom ini SENGAJA ditambah ke `content_blocks` yang sudah ada, BUKAN
// tabel/tipe baru — supaya bisa dipakai ULANG oleh blok bertipe `image`
// MANAPUN (hero_image, about_image, dst.) tanpa menambah risiko bug
// "[object Object]" (5 Jul 2026): field ini TIDAK berbagi statePath dengan
// field lain, ia field baru yang berdiri sendiri. Kalau kosong, halaman
// publik tetap tampil sebagai gambar biasa (fallback, backward compatible).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('content_blocks', function (Blueprint $table) {
            $table->string('video_path')->nullable()->after('image_path');
        });
    }

    public function down(): void
    {
        Schema::table('content_blocks', function (Blueprint $table) {
            $table->dropColumn('video_path');
        });
    }
};
