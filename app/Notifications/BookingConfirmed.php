<?php

namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

// BOOKING-FLOW.md §2.1 langkah 11 & §7 — dikirim lewat queue (Redis) saat
// webhook invoice.paid diproses, supaya provider email lambat/gagal TIDAK
// menggagalkan pemrosesan webhook itu sendiri (BOOKING-FLOW.md §4.4).
//
// HANYA channel email untuk sekarang. Channel WhatsApp SENGAJA belum
// ditambahkan — provider WA masih keputusan terbuka (PRD.md §12), menambah
// integrasi ke provider yang belum dipilih berisiko salah tebak API. Baris
// log di BookingService (channel `booking`) mencatat eksplisit bahwa WA
// belum terkirim untuk booking ini, supaya tidak diam-diam terlewat begitu
// providernya akhirnya dipilih.
class BookingConfirmed extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly Booking $booking) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $booking = $this->booking;

        $itemLines = $booking->items->map(function ($item) {
            $schedule = $item->schedule_json;
            $when = $item->bookable_type === 'room'
                ? "{$schedule['checkin']} s/d {$schedule['checkout']}"
                : ($schedule['date'].($schedule['time'] ? ' '.$schedule['time'] : ''));

            return "- {$item->bookable_type} #{$item->bookable_id} ({$when}), qty {$item->qty}: Rp".number_format($item->subtotal_idr, 0, ',', '.');
        })->implode("\n");

        $mail = (new MailMessage)
            ->subject("Konfirmasi Booking {$booking->code} — KOOKA Residence Surabaya")
            ->greeting("Halo {$booking->guest_name},")
            ->line('Pembayaran booking Anda telah kami terima. Berikut ringkasannya:')
            ->line("Kode booking: {$booking->code}")
            ->line($itemLines)
            ->line('Total: Rp'.number_format($booking->total_idr, 0, ',', '.'));

        if ($booking->display_currency && $booking->display_total) {
            $mail->line("≈ {$booking->display_total} {$booking->display_currency} (estimasi saat checkout, kurs dapat berubah)");
        }

        return $mail
            ->line('Silakan simpan kode booking ini beserta email yang Anda gunakan untuk keperluan Kelola Pesanan.')
            ->line('Kontak WhatsApp KOOKA Residence: +62 838-3145-5142.');
    }
}
