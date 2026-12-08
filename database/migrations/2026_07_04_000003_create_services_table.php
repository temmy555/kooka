<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// ERD.md §2 — layanan/tur. `unit` menentukan model kapasitas yang dipakai
// di service_capacity (AVAILABILITY.md §2): night/hour/day/session.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->string('name_id');
            $table->string('name_en');
            $table->text('desc_id');
            $table->text('desc_en');
            $table->enum('unit', ['night', 'hour', 'day', 'session']);
            $table->unsignedInteger('price_idr');
            $table->unsignedSmallInteger('capacity');
            $table->unsignedInteger('duration_minutes')->nullable();
            $table->json('images')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('services');
    }
};
