<?php

namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

// ADMIN-PANEL.md §3.2 — dikirim CancellationService::reject(). Booking TIDAK
// berubah status apa pun (tetap seperti sebelum request diajukan), jadi
// notifikasi ini murni menjelaskan keputusan + alasan admin ke tamu.
class CancellationRejected extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly Booking $booking,
        private readonly string $adminNote,
    ) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Permintaan Pembatalan Ditolak — Booking {$this->booking->code}")
            ->greeting("Halo {$this->booking->guest_name},")
            ->line("Mohon maaf, permintaan pembatalan untuk booking {$this->booking->code} tidak dapat kami setujui.")
            ->line("Alasan: {$this->adminNote}")
            ->line('Booking Anda tetap berjalan seperti semula. Jika ada pertanyaan, silakan hubungi kami.')
            ->line('Kontak WhatsApp KOOKA Residence: +62 838-3145-5142.');
    }
}
