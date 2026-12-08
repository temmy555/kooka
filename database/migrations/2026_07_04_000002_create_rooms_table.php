<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// ERD.md §2 — tipe kamar. `price_idr` adalah harga dasar per malam, dipakai
// kalau tidak ada price_overrides aktif (lihat 2026_07_04_000007). `active`
// dipakai untuk soft-disable, bukan hard delete, supaya data booking historis
// tidak kehilangan referensi katalog.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->string('type')->unique(); // slug internal, mis. one_bed_villa
            $table->string('name_id');
            $table->string('name_en');
            $table->text('desc_id');
            $table->text('desc_en');
            $table->unsignedInteger('price_idr');
            $table->unsignedSmallInteger('capacity');
            $table->unsignedSmallInteger('beds');
            $table->json('images')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rooms');
    }
};
