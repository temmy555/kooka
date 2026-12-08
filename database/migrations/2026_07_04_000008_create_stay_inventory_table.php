<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// AVAILABILITY.md §3 / ERD.md §3 — ledger allotment kamar per tipe per
// tanggal, SUMBER KEBENARAN ketersediaan. Anti double-booking memakai
// guarded UPDATE / lockForUpdate di Service layer (AVAILABILITY.md §5),
// bukan constraint di migration ini. restrictOnDelete() dipakai supaya tipe
// kamar yang punya riwayat inventaris tidak bisa terhapus tidak sengaja.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stay_inventory', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_type_id')->constrained('rooms')->restrictOnDelete();
            $table->date('date');
            $table->unsignedSmallInteger('units_total');
            $table->unsignedSmallInteger('units_booked')->default(0);

            $table->unique(['room_type_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stay_inventory');
    }
};
