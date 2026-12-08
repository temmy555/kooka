<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// ERD.md §2 — diskon coret & harga tanggal merah/hari libur, satu tabel
// untuk keduanya (bedanya cuma nilai lebih rendah/lebih tinggi dari harga
// dasar + show_strikethrough). `bookable_type`/`bookable_id` polymorphic ke
// rooms/services TANPA foreign key constraint keras (ERD.md prinsip #4) —
// integritasnya dijaga di Service layer, bukan di database.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('price_overrides', function (Blueprint $table) {
            $table->id();
            $table->enum('bookable_type', ['room', 'service']);
            $table->unsignedBigInteger('bookable_id'); // polymorphic, sengaja tanpa ->constrained()
            $table->string('label'); // mis. "Promo 17 Agustus"
            $table->unsignedInteger('override_price_idr');
            $table->date('date_start')->nullable(); // null = berlaku sejak sekarang
            $table->date('date_end')->nullable(); // null = tanpa tanggal akhir
            $table->boolean('show_strikethrough')->default(true);
            $table->unsignedSmallInteger('priority')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->index(['bookable_type', 'bookable_id', 'date_start', 'date_end'], 'price_overrides_lookup_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('price_overrides');
    }
};
