<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// ERD.md §5 — pencatatan pembelian. `inventory_item_id` HANYA tag opsional
// untuk pelaporan silang, TIDAK otomatis menambah stok di inventory_items
// (keputusan 4 Juli 2026: tier pencatatan sederhana, upgrade otomasi adalah
// keputusan terpisah nanti).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchases', function (Blueprint $table) {
            $table->id();
            $table->string('item_name');
            $table->string('supplier')->nullable();
            $table->decimal('qty', 12, 2);
            $table->string('unit'); // mis. pcs, kg, liter
            $table->unsignedInteger('unit_cost_idr');
            $table->unsignedInteger('total_idr');
            $table->date('date');
            $table->foreignId('inventory_item_id')->nullable()->constrained('inventory_items')->nullOnDelete();
            $table->string('proof_file')->nullable();
            $table->foreignId('recorded_by')->constrained('admins')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchases');
    }
};
