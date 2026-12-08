<?php

namespace App\Exceptions;

use Exception;

// Dilempar CancellationService::requestCancellation() ketika booking TIDAK
// bisa diajukan pembatalan sekarang (API-CONTRACT.md §5) — baik karena
// statusnya sudah final (checked_out/cancelled) maupun karena sudah ada
// cancellation_requests berstatus `pending` yang belum diputuskan admin
// (409, cegah duplikat request — lihat Booking::canRequestCancellation()).
class CancellationRequestException extends Exception
{
    public function __construct(string $message = 'Booking ini tidak bisa diajukan pembatalan sekarang.')
    {
        parent::__construct($message);
    }
}
