<?php

namespace App\Notifications;

use App\Models\Booking;
use App\Models\Refund;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

// ADMIN-PANEL.md §3.2 — dikirim CancellationService::approve() setelah admin
// menyetujui permintaan pembatalan. Isi pesan BEDA tergantung method+status
// refund saat ini (auto_card selesai vs masih diproses vs manual_transfer)
// supaya tamu tidak salah paham dananya sudah pasti kembali kalau ternyata
// masih `processing`/`pending` (BOOKING-FLOW.md §10 — status refund resmi
// belum tentu langsung `completed` saat notifikasi ini dikirim).
class CancellationApproved extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly Booking $booking,
        private readonly Refund $refund,
    ) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $booking = $this->booking;
        $refund = $this->refund;

        $mail = (new MailMessage)
            ->subject("Pembatalan Disetujui — Booking {$booking->code}")
            ->greeting("Halo {$booking->guest_name},")
            ->line("Permintaan pembatalan untuk booking {$booking->code} telah kami setujui.")
            ->line('Jumlah pengembalian dana: Rp'.number_format($refund->amount_idr, 0, ',', '.'));

        if ($refund->method === 'auto_card' && $refund->status === 'completed') {
            $mail->line('Dana telah kami kembalikan otomatis ke kartu yang Anda gunakan saat pembayaran. Waktu kemunculan di rekening/tagihan kartu Anda mengikuti kebijakan bank penerbit.');
        } elseif ($refund->method === 'auto_card') {
            $mail->line('Pengembalian dana ke kartu Anda sedang kami proses. Kami akan menginformasikan lebih lanjut jika ada kendala.');
        } else {
            $mail->line('Tim kami akan melakukan transfer manual ke rekening/e-wallet Anda dalam beberapa hari kerja. Mohon konfirmasi detail rekening tujuan lewat WhatsApp kami jika belum kami hubungi.');
        }

        return $mail->line('Kontak WhatsApp KOOKA Residence: +62 838-3145-5142.');
    }
}
