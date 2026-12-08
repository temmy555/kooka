<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// ERD.md §4 (bagian `refunds`) / BOOKING-FLOW.md §10 — eksekusi refund:
// `method` = auto_card (panggil Xendit Refund API otomatis) atau
// manual_transfer (admin transfer manual di luar sistem, lalu upload
// proof_file). `amount_idr` diisi admin saat approve cancellation — angka
// kebijakan (persentase/jendela waktu) MASIH DITUNDA, lihat memori
// kooka-refund-deferred; skema ini cuma menampung mekanismenya.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('refunds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('cancellation_request_id')->nullable()
                ->constrained('cancellation_requests')->nullOnDelete();
            $table->unsignedInteger('amount_idr');
            $table->enum('method', ['auto_card', 'manual_transfer']);
            $table->enum('status', ['pending', 'processing', 'completed', 'failed'])->default('pending');
            $table->string('xendit_refund_id')->nullable(); // diisi kalau method = auto_card
            $table->string('proof_file')->nullable(); // diisi kalau method = manual_transfer
            $table->foreignId('initiated_by')->constrained('admins')->restrictOnDelete();
            $table->timestamp('initiated_at')->useCurrent();
            $table->timestamp('completed_at')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('refunds');
    }
};
