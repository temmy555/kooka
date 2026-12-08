<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

/**
 * Halaman publik "Kelola Pesanan" (IMPLEMENTATION-PLAN.md Tahap 6 — titik
 * MVP). Beda dengan HomeController/BookingPageController: halaman ini TIDAK
 * butuh data awal apa pun dari server (tidak ada katalog untuk ditampilkan
 * sebelum tamu mencari) — lookup sepenuhnya terjadi lewat fetch() di
 * public/js/manage.js ke POST /api/v1/bookings/lookup setelah tamu submit
 * form kode+email. Controller ini murni merender shell halaman.
 */
class ManagePageController extends Controller
{
    public function index(): View
    {
        return view('manage');
    }
}
