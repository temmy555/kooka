<?php

namespace App\Exceptions;

use Exception;

// Dilempar oleh AvailabilityService::reserve() saat satu atau lebih item
// tidak cukup tersedia (409 di API-CONTRACT.md §3, response "AVAILABILITY_
// INSUFFICIENT"). $details berisi item mana saja yang gagal + sisa stok.
class AvailabilityException extends Exception
{
    /**
     * @param  array<int, array{bookable_type: string, bookable_id: int, remaining: int}>  $details
     */
    public function __construct(
        public readonly array $details = [],
        string $message = 'Salah satu item tidak cukup tersedia.'
    ) {
        parent::__construct($message);
    }
}
