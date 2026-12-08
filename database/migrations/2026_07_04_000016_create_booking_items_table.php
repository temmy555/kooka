<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// ERD.md §4 — baris kamar/layanan dalam satu booking. `bookable_type`/
// `bookable_id` polymorphic ke rooms/services TANPA foreign key constraint
// keras (ERD.md prinsip #4). `price_idr` adalah harga EFEKTIF (sudah
// memperhitungkan price_overrides bila ada) yang di-SNAPSHOT saat booking
// dibuat — tidak berubah walau katalog/diskon diedit belakangan.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->enum('bookable_type', ['room', 'service']);
            $table->unsignedBigInteger('bookable_id'); // polymorphic, sengaja tanpa ->constrained()
            $table->enum('unit', ['night', 'hour', 'day', 'session']);
            $table->unsignedSmallInteger('qty');
            $table->unsignedInteger('price_idr');
            $table->unsignedInteger('subtotal_idr');
            // {checkin, checkout, date, time, hours, days, participants, guests,
            //  nightly_breakdown?} — lihat ERD.md §2 & §4
            $table->json('schedule_json');
            $table->timestamps();

            $table->index(['bookable_type', 'bookable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_items');
    }
};
