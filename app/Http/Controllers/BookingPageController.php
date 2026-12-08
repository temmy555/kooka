<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Models\Service;
use App\Support\PricingResolver;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * Halaman booking publik (IMPLEMENTATION-PLAN.md Tahap 5 lanjutan — form
 * tamu + keranjang multi-item + panggilan NYATA ke POST /api/v1/bookings,
 * lihat public/js/booking.js). Backend booking (BookingService, Xendit,
 * webhook) sudah selesai di Tahap 5; controller ini HANYA menyusun katalog
 * untuk ditampilkan, sama seperti HomeController.
 *
 * mapRoom()/mapService() SENGAJA duplikat kecil dari HomeController
 * (bukan diekstrak ke helper bersama) — mengikuti pola yang sudah dipakai
 * MenuController vs HomeController di proyek ini: masing-masing controller
 * halaman publik menyusun bentuk data sendiri, tanpa abstraksi prematur.
 */
class BookingPageController extends Controller
{
    public function index(): View
    {
        $rooms = Room::query()->where('active', true)->orderBy('price_idr')->get();
        $services = Service::query()->where('active', true)->orderBy('price_idr')->get();

        return view('booking', [
            'roomsJson' => $rooms->map(fn (Room $r) => $this->mapRoom($r))->values(),
            'servicesJson' => $services->map(fn (Service $s) => $this->mapService($s))->values(),
        ]);
    }

    private function mapRoom(Room $r): array
    {
        $pricing = $this->effectivePricingToday('room', $r->id, $r->price_idr);

        return [
            'id' => $r->id,
            'unit' => 'night',
            'price' => $pricing['price_idr'],
            'base_price' => $r->price_idr,
            'show_strikethrough' => (bool) $pricing['override']?->show_strikethrough,
            'promo_label' => $pricing['override']?->label,
            'name' => ['id' => $r->name_id, 'en' => $r->name_en],
            'desc' => ['id' => $r->desc_id, 'en' => $r->desc_en],
            'guests' => $r->capacity,
            'beds' => $r->beds,
            'img' => $this->firstImageUrl($r->images),
        ];
    }

    private function mapService(Service $s): array
    {
        $pricing = $this->effectivePricingToday('service', $s->id, $s->price_idr);

        return [
            'id' => $s->id,
            'unit' => $s->unit,
            'price' => $pricing['price_idr'],
            'base_price' => $s->price_idr,
            'show_strikethrough' => (bool) $pricing['override']?->show_strikethrough,
            'promo_label' => $pricing['override']?->label,
            'name' => ['id' => $s->name_id, 'en' => $s->name_en],
            'desc' => ['id' => $s->desc_id, 'en' => $s->desc_en],
            'capacity' => $s->capacity,
            // Ditampilkan sebagai hint "durasi tetap" untuk unit `session`
            // (mis. tur 3 jam) — lihat public/js/booking.js renderSchedule().
            'duration' => $s->duration_minutes ? (int) round($s->duration_minutes / 60) : null,
            'img' => $this->firstImageUrl($s->images),
        ];
    }

    /**
     * Harga EFEKTIF "hari ini" (BOOKING-FLOW.md §9.1) — dipakai untuk
     * tampilan "mulai dari" di picker booking, bukan harga final (yang
     * dihitung ulang PER MALAM oleh BookingService::priceItems() saat
     * tamu benar-benar submit dengan tanggal yang dipilih).
     *
     * @return array{price_idr: int, override: ?\App\Models\PriceOverride}
     */
    private function effectivePricingToday(string $bookableType, int $bookableId, int $basePriceIdr): array
    {
        return PricingResolver::effectivePriceForDate($bookableType, $bookableId, CarbonImmutable::now(), $basePriceIdr);
    }

    /**
     * `images` disimpan sebagai array path relatif disk `public` (Filament
     * FileUpload) UNTUK foto yang diupload lewat admin. Data hasil seeder
     * (CatalogSeeder) memakai URL eksternal penuh langsung — deteksi dan
     * biarkan apa adanya supaya keduanya sama-sama jalan.
     */
    private function firstImageUrl(?array $images): ?string
    {
        $path = $images[0] ?? null;
        if (! $path) {
            return null;
        }

        return str_starts_with($path, 'http://') || str_starts_with($path, 'https://')
            ? $path
            : Storage::disk('public')->url($path);
    }
}
