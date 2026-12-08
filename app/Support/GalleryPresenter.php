<?php

namespace App\Support;

use App\Models\GalleryItem;
use Illuminate\Support\Collection;

/**
 * Bentuk JSON {items, categories} yang dikonsumsi public/js/gallery.js —
 * dipakai BERSAMA oleh `HomeController` (teaser "Sorotan" berisi item
 * `is_featured` di landing page) dan `GalleryPageController` (grid lengkap
 * "Jelajahi Semua" di halaman /galeri sendiri, 6 Jul 2026 — keputusan user
 * memisahkan grid galeri dari landing page, hanya Sorotan yang tetap di
 * sana) supaya KEDUA tempat selalu konsisten, bukan dua implementasi
 * terpisah yang bisa diam-diam berbeda.
 */
class GalleryPresenter
{
    /**
     * @param  Collection<int, GalleryItem>  $items
     * @return array{items: array<int, array<string, mixed>>, categories: array<int, string>}
     */
    public static function toJson(Collection $items): array
    {
        return [
            'items' => $items->map(fn (GalleryItem $item) => [
                'id' => $item->id,
                'category' => $item->category,
                'type' => $item->type,
                'media_url' => MediaUrlResolver::resolve($item->media_path),
                'video_url' => $item->video_url,
                'embed_url' => $item->type === 'video' ? self::youtubeEmbedUrl($item->video_url) : null,
                'duration' => $item->duration_label,
                'featured' => (bool) $item->is_featured,
                'caption' => ['id' => $item->caption_id, 'en' => $item->caption_en],
            ])->values(),
            // Urutan kategori mengikuti kemunculan pertama di data (sort_order),
            // BUKAN alfabetis — supaya admin bisa kontrol urutan pill filter
            // lewat urutan pengisian galeri, konsisten dengan sort_order kolom.
            'categories' => $items->pluck('category')->unique()->values()->all(),
        ];
    }

    /**
     * Konversi link YouTube (watch/share/short) ke URL embed iframe. Link
     * video LAIN (Instagram, Vimeo, dst.) sengaja TIDAK di-embed di sini —
     * dibuka di tab baru saat diklik (lihat gallery.js), karena platform
     * seperti Instagram tidak mengizinkan embed iframe sederhana tanpa
     * skrip resmi mereka (di luar cakupan implementasi ini).
     */
    private static function youtubeEmbedUrl(?string $url): ?string
    {
        if (! $url) {
            return null;
        }

        if (preg_match('/(?:youtu\.be\/|youtube\.com\/(?:watch\?v=|embed\/|shorts\/))([A-Za-z0-9_-]{6,})/', $url, $m)) {
            return "https://www.youtube.com/embed/{$m[1]}";
        }

        return null;
    }
}
