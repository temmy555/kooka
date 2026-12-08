<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// ERD.md §4 — pesanan tamu. `code` format KOOKA-{YYMMDD}-{5 karakter acak}
// (ERD.md §4.1), digenerate & dicek unik di Service layer, bukan di migration
// ini. `status` mengikuti state machine BOOKING-FLOW.md §3. `payment_method`,
// `xendit_invoice_id` diisi setelah tamu memilih metode bayar di Xendit.
// `display_*` adalah SNAPSHOT estimasi mata uang tamu saat checkout (BOOKING-FLOW.md
// §5.2) — bukan tagihan resmi, yang resmi selalu subtotal_idr/tax_idr/total_idr.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('guest_name');
            $table->string('guest_email')->index();
            $table->string('guest_phone');
            $table->string('guest_country')->nullable(); // ISO country code
            $table->text('note')->nullable();
            $table->enum('status', [
                'hold', 'paid', 'confirmed', 'checked_in', 'checked_out',
                'expired', 'cancel_requested', 'cancelled', 'refunded', 'partially_refunded',
            ])->default('hold');
            $table->unsignedInteger('subtotal_idr');
            $table->unsignedInteger('tax_idr');
            $table->unsignedInteger('total_idr');
            $table->string('display_currency')->nullable();
            $table->decimal('display_rate', 14, 4)->nullable();
            $table->decimal('display_total', 14, 2)->nullable();
            $table->string('payment_method')->nullable();
            $table->string('xendit_invoice_id')->nullable()->index();
            $table->timestamp('invoice_expires_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            // dipasangkan dengan guest_email untuk lookup halaman Kelola Pesanan
            // (API-CONTRACT.md §4)
            $table->index(['code', 'guest_email']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
