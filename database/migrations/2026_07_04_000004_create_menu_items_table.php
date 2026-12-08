<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// ERD.md §2 — menu makanan, murni informasi, TIDAK terhubung ke sistem
// booking/pembayaran sama sekali (tidak ada FK ke/dari tabel lain).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menu_items', function (Blueprint $table) {
            $table->id();
            $table->string('category'); // mis. main, dessert
            $table->string('name_id');
            $table->string('name_en');
            $table->text('desc_id');
            $table->text('desc_en');
            $table->unsignedInteger('price_idr');
            $table->json('variants')->nullable(); // mis. varian ukuran/topping
            $table->json('tags')->nullable(); // mis. ["vegetarian"]
            $table->string('image')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_items');
    }
};
