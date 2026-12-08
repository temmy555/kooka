<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// ERD.md §6 — daftar barang inventory (linen, amenities, dsb). `current_stock`
// dijaga konsisten oleh aplikasi tiap ada inventory_transactions baru, bukan
// dihitung ulang live tiap query. `min_threshold` cuma indikator visual
// "stok menipis" di admin, bukan alert otomatis (tier sederhana, ERD.md §5/§6).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_items', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('unit'); // mis. pcs, kg, liter
            $table->decimal('current_stock', 12, 2)->default(0);
            $table->decimal('min_threshold', 12, 2)->nullable();
            $table->string('category')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_items');
    }
};
