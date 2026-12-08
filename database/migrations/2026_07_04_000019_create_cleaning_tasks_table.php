<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// ERD.md §7 — jadwal cleaning PER TIPE KAMAR (bukan per unit fisik, sesuai
// keputusan 4 Juli 2026 — konsisten dengan penundaan room_units di §2).
// `booking_item_id` diisi kalau task dipicu otomatis saat checkout;
// null kalau dibuat manual/rutin oleh admin.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cleaning_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_type_id')->constrained('rooms')->restrictOnDelete();
            $table->foreignId('booking_item_id')->nullable()->constrained('booking_items')->nullOnDelete();
            $table->enum('trigger_source', ['checkout', 'manual', 'recurring']);
            $table->date('due_date');
            $table->enum('status', ['pending', 'done'])->default('pending');
            $table->foreignId('completed_by')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cleaning_tasks');
    }
};
