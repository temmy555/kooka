<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// AVAILABILITY.md §3 / ERD.md §3 — kapasitas layanan per tanggal/slot jam.
// `slot_start` null untuk layanan berunit `day`.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_capacity', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->constrained('services')->restrictOnDelete();
            $table->date('date');
            $table->time('slot_start')->nullable();
            $table->unsignedSmallInteger('capacity_total');
            $table->unsignedSmallInteger('capacity_booked')->default(0);

            $table->unique(['service_id', 'date', 'slot_start']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_capacity');
    }
};
