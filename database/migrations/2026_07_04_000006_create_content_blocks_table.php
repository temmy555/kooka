<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// ERD.md §8 — CMS landing page (teks + gambar bisa diedit admin).
// Catatan: ERD.md hanya menyebutkan kolom `updated_at` (bukan created_at)
// untuk tabel ini — kalau dipakai dengan Eloquent, set
// `const CREATED_AT = null;` pada model ContentBlock.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_blocks', function (Blueprint $table) {
            $table->id();
            $table->string('page'); // mis. home, about, contact
            $table->string('block_key'); // mis. hero_title, hero_image
            $table->enum('type', ['text', 'richtext', 'image']);
            $table->text('value_id')->nullable();
            $table->text('value_en')->nullable();
            $table->string('image_path')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamp('updated_at')->nullable();

            $table->unique(['page', 'block_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_blocks');
    }
};
