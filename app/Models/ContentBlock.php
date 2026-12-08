<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * ERD.md §8 — CMS landing page (teks + gambar diedit admin). Migration
 * hanya punya kolom `updated_at` (bukan created_at) — CREATED_AT null
 * supaya Eloquent tidak mencoba mengisi kolom yang tidak ada saat INSERT.
 *
 * `UNIQUE(page, block_key)` di level DB — satu baris per kombinasi.
 * `page` di sini sekadar label PENGELOMPOKAN di admin (mis. "home"/"about"),
 * BUKAN route/URL terpisah — situs publik ini masih satu halaman panjang
 * (home.blade.php), jadi beberapa `page` berbeda tetap dirender di URL yang
 * sama, cuma dikelompokkan biar rapi di navigasi admin (ADMIN-PANEL.md §3.7).
 *
 * `video_path` (6 Jul 2026) — OPSIONAL, hanya relevan untuk blok bertipe
 * `image`. Kalau diisi, situs publik merender `<video>` (loop, muted,
 * autoplay) memakai `image_path` sebagai poster/fallback alih-alih `<img>`
 * biasa — lihat HomeController::blockVideo(). Kosong = tetap gambar statis.
 */
class ContentBlock extends Model
{
    const CREATED_AT = null;

    protected $fillable = [
        'page',
        'block_key',
        'type',
        'value_id',
        'value_en',
        'image_path',
        'video_path',
        'sort_order',
    ];

    protected $casts = [
        'sort_order' => 'integer',
    ];
}
