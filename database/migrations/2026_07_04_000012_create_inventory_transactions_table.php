<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// ERD.md §6 — pencatatan MANUAL masuk/keluar/koreksi stok. Tidak otomatis
// terhubung ke purchases atau konsumsi menu (tier sederhana, keputusan
// 4 Juli 2026).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventory_item_id')->constrained('inventory_items')->restrictOnDelete();
            $table->enum('type', ['in', 'out', 'adjustment']);
            $table->decimal('qty', 12, 2);
            $table->date('date');
            $table->string('note')->nullable();
            $table->foreignId('recorded_by')->constrained('admins')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_transactions');
    }
};
