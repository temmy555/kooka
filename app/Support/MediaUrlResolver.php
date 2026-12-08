<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/**
 * Resolusi URL gambar/media yang KONSISTEN di seluruh situs publik: path
 * relatif hasil upload admin (disk `public`, lewat CatalogFileUpload)
 * di-resolve lewat Storage::disk('public')->url(), sedangkan URL eksternal
 * penuh (http/https — dipakai data seed CatalogSeeder/ContentBlockSeeder/
 * GalleryItemSeeder) diteruskan apa adanya.
 *
 * Sebelumnya logic ini terduplikasi di beberapa method private
 * HomeController (firstImageUrl/blockImage/resolveMediaUrl) — disatukan di
 * sini (6 Jul 2026) supaya SATU sumber kebenaran dipakai HomeController
 * (gambar kamar/layanan/CMS) MAUPUN GalleryPresenter (galeri pengalaman),
 * bukan dua implementasi yang bisa diam-diam berbeda seiring waktu.
 */
class MediaUrlResolver
{
    public static function resolve(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        return str_starts_with($path, 'http://') || str_starts_with($path, 'https://')
            ? $path
            : Storage::disk('public')->url($path);
    }
}
