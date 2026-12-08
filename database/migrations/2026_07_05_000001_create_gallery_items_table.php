<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// ERD.md §14 — Galeri Pengalaman (landing page), disetujui user 5 Jul 2026
// setelah diskusi 2 konsep tampilan (mosaik bento vs filmstrip) + gabungan
// keduanya: filmstrip "Sorotan" (item is_featured=true, video duluan) di
// atas, grid mosaik ber-filter kategori di bawah untuk semua item.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gallery_items', function (Blueprint $table) {
            $table->id();
            // Slug bebas diisi admin (bukan enum) — supaya kategori baru
            // (mis. "Kuliner") bisa ditambah tanpa migration baru. Filter
            // pill di situs publik dibangun dari daftar kategori yang
            // benar-benar dipakai baris aktif, bukan daftar tetap di kode.
            $table->string('category');
            $table->enum('type', ['photo', 'video']);
            // type=photo: path/URL gambar itu sendiri (disk 'public', lewat
            // CatalogFileUpload — bisa juga URL eksternal utk migrasi awal).
            // type=video: path/URL THUMBNAIL video (video sungguhan ada di
            // video_url), karena tidak semua tamu perlu unduh/streaming
            // videonya dulu cuma untuk lihat preview di grid/filmstrip.
            $table->string('media_path')->nullable();
            // Hanya diisi utk type=video. Link YouTube dikonversi ke iframe
            // embed otomatis (lihat gallery.js); link lain (Instagram, dst.)
            // dibuka di tab baru saat diklik — Instagram tidak mengizinkan
            // embed iframe sederhana tanpa skrip resminya.
            $table->string('video_url')->nullable();
            $table->string('caption_id')->nullable();
            $table->string('caption_en')->nullable();
            // Label durasi DEKORATIF SAJA, diketik manual admin (mis. "0:32")
            // — bukan hasil parsing metadata video sungguhan, supaya tidak
            // perlu proses video di server (di luar skala proyek ini).
            $table->string('duration_label', 10)->nullable();
            // true = tampil di filmstrip "Sorotan" (bagian atas galeri).
            // Section "Jelajahi Semua" di bawahnya menampilkan SEMUA item
            // aktif (termasuk yang featured), dikelompokkan per kategori.
            $table->boolean('is_featured')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gallery_items');
    }
};
