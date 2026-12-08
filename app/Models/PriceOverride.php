<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * ERD.md §2 — satu tabel untuk DUA kebutuhan sekaligus: diskon coret (harga
 * lebih RENDAH dari dasar, `show_strikethrough = true`) DAN harga tanggal
 * merah/musiman (harga lebih TINGGI dari dasar, `show_strikethrough =
 * false`). `bookable_type`/`bookable_id` polymorphic ke `rooms`/`services`
 * TANPA foreign key constraint keras (ERD.md prinsip #4) — integritas dijaga
 * di Service layer (App\Support\PricingResolver), bukan di database.
 *
 * Resolusi harga efektif SENGAJA tidak dilakukan statis di model ini
 * (mis. `PriceOverride::effectivePriceFor(...)`) supaya pemanggil yang perlu
 * iterasi banyak tanggal sekaligus (booking multi-malam, BOOKING-FLOW.md
 * §9.2) bisa mengambil daftar override SEKALI (activeOverridesFor()) lalu
 * mencocokkan tiap tanggal di memori — bukan satu query per malam. Lihat
 * App\Support\PricingResolver.
 */
class PriceOverride extends Model
{
    protected $fillable = [
        'bookable_type',
        'bookable_id',
        'label',
        'override_price_idr',
        'date_start',
        'date_end',
        'show_strikethrough',
        'priority',
        'active',
    ];

    protected $casts = [
        'bookable_id' => 'integer',
        'override_price_idr' => 'integer',
        'date_start' => 'date:Y-m-d',
        'date_end' => 'date:Y-m-d',
        'show_strikethrough' => 'boolean',
        'priority' => 'integer',
        'active' => 'boolean',
    ];

    public function scopeForBookable(Builder $query, string $bookableType, int $bookableId): Builder
    {
        return $query->where('bookable_type', $bookableType)->where('bookable_id', $bookableId);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('active', true);
    }

    /**
     * Semua override AKTIF untuk satu bookable, diurutkan `priority`
     * TERTINGGI dulu (tie-break: baris terbaru/`id` terbesar) — ERD.md §2
     * "kalau ada >1 override aktif tumpang tindih, yang priority tertinggi
     * menang". Diurutkan di query supaya pemanggil (PricingResolver) tinggal
     * ambil kandidat PERTAMA yang cocok tanggalnya, tanpa perlu membandingkan
     * priority lagi sendiri.
     *
     * @return Collection<int, PriceOverride>
     */
    public static function activeOverridesFor(string $bookableType, int $bookableId): Collection
    {
        return static::query()
            ->forBookable($bookableType, $bookableId)
            ->active()
            ->orderByDesc('priority')
            ->orderByDesc('id')
            ->get();
    }
}
