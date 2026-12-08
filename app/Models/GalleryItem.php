<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * ERD.md §14 — Galeri Pengalaman landing page. Satu tabel untuk foto DAN
 * video: `type` menentukan interpretasi `media_path` (foto: gambar itu
 * sendiri; video: thumbnail-nya saja, video sungguhan ada di `video_url`).
 * `is_featured` menandai item yang tampil di filmstrip "Sorotan" (bagian
 * atas section galeri) — section "Jelajahi Semua" di bawahnya tetap
 * menampilkan SEMUA item aktif, termasuk yang featured.
 */
class GalleryItem extends Model
{
    protected $fillable = [
        'category',
        'type',
        'media_path',
        'video_url',
        'caption_id',
        'caption_en',
        'duration_label',
        'is_featured',
        'sort_order',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'is_featured' => 'boolean',
            'sort_order' => 'integer',
            'active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('active', true);
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    public function isVideo(): bool
    {
        return $this->type === 'video';
    }
}
