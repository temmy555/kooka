<?php

namespace App\Exceptions;

use Exception;

// Dilempar BookingService::markCheckedIn()/markCheckedOut() ketika transisi
// status yang diminta admin TIDAK valid dari state machine saat ini
// (BOOKING-FLOW.md §3: hold -> paid/confirmed -> checked_in -> checked_out).
// Mis. mencoba "Tandai Check-out" pada booking yang belum pernah check-in.
class InvalidBookingStatusException extends Exception
{
    public function __construct(string $message = 'Transisi status booking ini tidak valid.')
    {
        parent::__construct($message);
    }
}
