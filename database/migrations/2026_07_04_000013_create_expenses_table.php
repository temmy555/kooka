<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// ERD.md §5 — pencatatan pengeluaran sederhana (form manual, untuk laporan
// Laba-Rugi kasar di ADMIN-PANEL.md §3.9). ERD.md hanya menyebutkan
// `created_at` (bukan updated_at) untuk tabel ini — kalau dipakai dengan
// Eloquent, set `const UPDATED_AT = null;` pada model Expense.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->string('category'); // mis. Listrik, Gaji, Maintenance
            $table->string('description');
            $table->unsignedInteger('amount_idr');
            $table->date('date');
            $table->string('proof_file')->nullable();
            $table->foreignId('recorded_by')->constrained('admins')->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
    }
};
