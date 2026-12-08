<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Tujuan `success_redirect_url`/`failure_redirect_url` Xendit setelah tamu
 * menyelesaikan (atau membatalkan) pembayaran di halaman checkout ter-hosted
 * Xendit (BOOKING-FLOW.md §4.2-4.3).
 *
 * SENGAJA TIDAK query tabel `bookings` sama sekali di sini — prinsip wajib
 * BOOKING-FLOW.md §4.3: "redirect URL di browser tamu tidak pernah jadi
 * sumber kebenaran status bayar, hanya UX". Status resmi HANYA berubah lewat
 * webhook `invoice.paid`/`invoice.expired` (XenditWebhookController), yang
 * bisa datang beberapa detik SETELAH tamu diarahkan ke halaman ini — kalau
 * halaman ini query DB dan bilang "LUNAS" berdasarkan kehadiran redirect
 * semata, itu bisa salah (webhook belum tentu sudah diproses). `code` yang
 * ditampilkan murni dikutip dari query string (nilai yang KITA sendiri
 * sisipkan saat membuat invoice, BookingService::createBooking()), bukan
 * hasil lookup — jadi juga tidak membocorkan data pesanan siapa pun lewat
 * URL yang bisa ditebak/dibagikan.
 */
class BookingResultController extends Controller
{
    public function success(Request $request): View
    {
        return view('booking-result', [
            'outcome' => 'success',
            'code' => $request->query('code'),
        ]);
    }

    public function failed(Request $request): View
    {
        return view('booking-result', [
            'outcome' => 'failed',
            'code' => $request->query('code'),
        ]);
    }
}
