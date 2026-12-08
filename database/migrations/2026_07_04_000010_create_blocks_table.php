<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// AVAILABILITY.md §3 / ERD.md §3 — blokir manual admin (maintenance, acara
// privat). `blockable_type`/`blockable_id` polymorphic ke rooms/room_units/
// services TANPA foreign key constraint keras (room_units sendiri masih
// DITUNDA, lihat ERD.md §2 & §13).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('blocks', function (Blueprint $table) {
            $table->id();
            $table->enum('blockable_type', ['room_type', 'room_unit', 'service']);
            $table->unsignedBigInteger('blockable_id'); // polymorphic, sengaja tanpa ->constrained()
            $table->date('date_start');
            $table->date('date_end');
            $table->string('reason');
            $table->foreignId('created_by')->constrained('admins')->restrictOnDelete();
            $table->timestamps();

            $table->index(['blockable_type', 'blockable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blocks');
    }
};
