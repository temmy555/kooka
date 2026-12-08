<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AvailabilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// API-CONTRACT.md §2 — POST /api/v1/availability/check. Murni baca, TIDAK
// mengunci stok (lihat AvailabilityService::checkAvailability()).
class AvailabilityController extends Controller
{
    public function check(Request $request, AvailabilityService $availability): JsonResponse
    {
        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.bookable_type' => ['required', Rule::in(['room', 'service'])],
            'items.*.bookable_id' => ['required', 'integer', 'min:1'],
            'items.*.qty' => ['nullable', 'integer', 'min:1'],
            // Room: checkin/checkout wajib. Service: date wajib, time opsional
            // (kosong untuk layanan berunit `day`) — divalidasi silang di bawah.
            'items.*.checkin' => ['required_if:items.*.bookable_type,room', 'date_format:Y-m-d'],
            'items.*.checkout' => ['required_if:items.*.bookable_type,room', 'date_format:Y-m-d', 'after:items.*.checkin'],
            'items.*.date' => ['required_if:items.*.bookable_type,service', 'date_format:Y-m-d'],
            'items.*.time' => ['nullable', 'date_format:H:i'],
        ]);

        $result = $availability->checkAvailability($validated['items']);

        return response()->json($result);
    }
}
