<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// ERD.md §4 / BOOKING-FLOW.md §4.3 — log event webhook Xendit, untuk
// idempotensi (`event_id` unique — event yang sama tidak diproses dua kali)
// dan audit. Dihubungkan ke bookings HANYA via external_id/kode (soft link),
// SENGAJA TANPA foreign key keras — satu invoice bisa kirim beberapa event,
// dan payload webhook harus tetap tersimpan apa pun status booking terkait.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('xendit_events', function (Blueprint $table) {
            $table->id();
            $table->string('event_id')->unique();
            $table->string('type'); // mis. invoice.paid, invoice.expired
            $table->json('payload_json'); // payload mentah, untuk audit/debug
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('xendit_events');
    }
};
