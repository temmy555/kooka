<?php

namespace App\Http\Controllers;

use App\Models\GalleryItem;
use App\Support\GalleryPresenter;
use Illuminate\View\View;

/**
 * Halaman `/galeri` sendiri (6 Jul 2026) — grid lengkap "Jelajahi Semua"
 * (semua item aktif, filter kategori + lightbox) DIPINDAH ke sini dari
 * landing page, atas keputusan user: landing page tetap fokus ke alur
 * booking dan hanya menampilkan teaser "Sorotan" (lihat HomeController),
 * sama seperti menu makanan yang juga sudah punya halaman sendiri
 * (`/menu`, `MenuController`) alih-alih ditumpuk di landing page.
 *
 * BEDA dengan HomeController: di sini SEMUA item aktif diambil (bukan
 * hanya `is_featured`), karena halaman ini memang tempat tamu menjelajah
 * semua foto/video, bukan sekadar cuplikan.
 */
class GalleryPageController extends Controller
{
    public function index(): View
    {
        $items = GalleryItem::query()
            ->where('active', true)
            ->orderBy('sort_order')
            ->get();

        return view('gallery', [
            'galleryJson' => GalleryPresenter::toJson($items),
        ]);
    }
}
