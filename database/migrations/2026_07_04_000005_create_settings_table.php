<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// ERD.md §9 — tabel key-value konfigurasi aplikasi, sengaja berdiri sendiri
// tanpa relasi (lihat percakapan: tax_percent, currency_markup_percent,
// active_payment_methods sebagai satu baris JSON array).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value');
            $table->enum('type', ['string', 'number', 'boolean', 'json']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
