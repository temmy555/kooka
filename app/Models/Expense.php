<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * ERD.md §5 — pencatatan pengeluaran manual sederhana (bukan sistem
 * akuntansi penuh), dipakai untuk laporan Laba-Rugi kasar (Tahap 11,
 * ADMIN-PANEL.md §3.9 — belum dibangun di Tahap 10 ini). Migration hanya
 * punya `created_at` (bukan updated_at) — UPDATED_AT null.
 */
class Expense extends Model
{
    const UPDATED_AT = null;

    protected $fillable = [
        'category',
        'description',
        'amount_idr',
        'date',
        'proof_file',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'amount_idr' => 'integer',
            'date' => 'date:Y-m-d',
        ];
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'recorded_by');
    }
}
