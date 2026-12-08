<?php

namespace App\Http\Controllers;

use App\Models\MenuItem;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Menyusun tabel `menu_items` (ERD.md §2, hanya baris `active`) menjadi
 * struktur MENU_CATEGORIES yang dikonsumsi public/js/menu.js
 * (IMPLEMENTATION-PLAN.md Tahap 3 — situs publik menarik data dari DB).
 *
 * Catatan: kolom `category` di DB adalah satu string tunggal (belum ada
 * kolom terjemahan ID/EN terpisah untuk nama kategori), jadi title.id dan
 * title.en sementara memakai nilai yang sama sampai ada kolom khusus.
 */
class MenuController extends Controller
{
    public function index(): View
    {
        $menuCategories = MenuItem::query()
            ->where('active', true)
            ->orderBy('category')
            ->orderBy('name_id')
            ->get()
            ->groupBy('category')
            ->map(fn ($items, $category) => [
                'id' => Str::slug($category),
                'title' => ['id' => $category, 'en' => $category],
                'note' => ['id' => '', 'en' => ''],
                'items' => $items->map(fn (MenuItem $item) => $this->mapItem($item))->values(),
            ])
            ->values();

        return view('menu', ['menuCategories' => $menuCategories]);
    }

    private function mapItem(MenuItem $item): array
    {
        $variants = collect($item->variants ?? [])
            ->map(fn ($v) => [
                'label' => ['id' => $v['name'] ?? '', 'en' => $v['name'] ?? ''],
                'price' => $item->price_idr + (int) ($v['extra_price_idr'] ?? 0),
            ])
            ->values();

        return [
            'name' => ['id' => $item->name_id, 'en' => $item->name_en],
            'desc' => ['id' => $item->desc_id, 'en' => $item->desc_en],
            'price' => $item->price_idr,
            'variants' => $variants->isNotEmpty() ? $variants : null,
            'tags' => $item->tags,
            'img' => $this->imageUrl($item->image),
        ];
    }

    /**
     * `image` disimpan sebagai path relatif disk `public` (Filament FileUpload)
     * UNTUK foto yang diupload lewat admin. Data hasil seeder (CatalogSeeder)
     * memakai URL eksternal penuh langsung — deteksi dan biarkan apa adanya.
     */
    private function imageUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        return str_starts_with($path, 'http://') || str_starts_with($path, 'https://')
            ? $path
            : Storage::disk('public')->url($path);
    }
}
