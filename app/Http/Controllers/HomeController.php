<?php

namespace App\Http\Controllers;

use App\Models\ContentBlock;
use App\Models\GalleryItem;
use App\Models\Room;
use App\Models\Service;
use App\Support\GalleryPresenter;
use App\Support\MediaUrlResolver;
use App\Support\PricingResolver;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Menyusun tabel `rooms` & `services` (ERD.md §2, hanya baris `active`)
 * menjadi struktur ROOMS / SERVICES yang dikonsumsi public/js/rooms.js
 * (IMPLEMENTATION-PLAN.md Tahap 3 — situs publik menarik data dari DB).
 *
 * Tahap 10 menambah `content_blocks` (ERD.md §8, ADMIN-PANEL.md §3.7) untuk
 * hero + Tentang Kooka: teks BILINGUAL diteruskan ke JS sebagai JSON
 * `{id, en}` (dirender ulang via `L()` saat ganti bahasa — pola SAMA seperti
 * ROOMS/SERVICES, BUKAN lewat atribut `data-i18n` yang dipakai teks statis
 * lain di halaman ini, supaya pass client-side `applyLang()` tidak menimpa
 * balik konten dari DB dengan string default `i18n.js` — lihat catatan di
 * home.blade.php). Gambar (tidak berubah per bahasa) diresolve LANGSUNG
 * server-side, tidak perlu JS sama sekali.
 *
 * Tahap 8 menambah harga EFEKTIF "hari ini" dari `price_overrides`
 * (BOOKING-FLOW.md §9.1 "saat tamu melihat katalog") ke tiap kartu kamar/
 * layanan — murni tampilan "mulai dari" SEBELUM tamu memilih tanggal;
 * harga final yang benar-benar ditagih tetap dihitung ULANG per malam saat
 * booking dibuat (BookingService::priceItems()), snapshot bukan referensi
 * live (ERD.md §11 prinsip #1).
 *
 * Galeri Pengalaman (`gallery_items`, ERD.md §14, 5 Jul 2026) — REVISI
 * 6 Jul 2026: landing page hanya menampilkan filmstrip "Sorotan" (item
 * `is_featured`) sebagai TEASER, bukan grid lengkap lagi. Grid "Jelajahi
 * Semua" ber-filter dipindah ke halaman terpisah `/galeri` (lihat
 * `GalleryPageController`) — keputusan user supaya landing page tetap
 * fokus ke alur booking, sama seperti menu makanan yang juga punya halaman
 * sendiri. Pemetaan JSON galeri dipakai BERSAMA lewat `GalleryPresenter`
 * (dulu method private di sini) supaya kedua halaman selalu konsisten.
 */
class HomeController extends Controller
{
    public function index(): View
    {
        $rooms = Room::query()->where('active', true)->orderBy('price_idr')->get();
        $services = Service::query()->where('active', true)->orderBy('price_idr')->get();

        $blocks = ContentBlock::query()
            ->whereIn('page', ['home', 'about'])
            ->get()
            ->keyBy(fn (ContentBlock $b) => "{$b->page}.{$b->block_key}");

        // Hanya item featured — ini teaser "Sorotan", bukan grid lengkap
        // (itu di /galeri, lihat GalleryPageController).
        $galleryItems = GalleryItem::query()
            ->where('active', true)
            ->where('is_featured', true)
            ->orderBy('sort_order')
            ->get();

        return view('home', [
            'rooms' => $rooms,
            'services' => $services,
            'roomsJson' => $rooms->map(fn (Room $r) => $this->mapRoom($r))->values(),
            'servicesJson' => $services->map(fn (Service $s) => $this->mapService($s))->values(),
            'galleryJson' => GalleryPresenter::toJson($galleryItems),
            'contentJson' => [
                'hero_title' => $this->blockText($blocks, 'home.hero_title',
                    'Hunian Tenang & Nyaman di Surabaya', 'A Calm, Comfy Stay in Surabaya'),
                'hero_subtitle' => $this->blockText($blocks, 'home.hero_subtitle',
                    'Beristirahatlah di rumah taman kami yang asri. Tidur nyenyak dengan pemandangan hijau, hanya beberapa menit dari mall, kafe, dan rumah sakit.',
                    'Relax in our leafy garden home. Enjoy deep sleep and green views, all while being minutes from malls, cafes, and hospitals.'),
                'about_title' => $this->blockText($blocks, 'about.about_title',
                    'Oase tenang untuk momen yang nyaman', 'A calm retreat for gentle moments'),
                'about_text' => $this->blockText($blocks, 'about.about_text',
                    '<p>Rasakan pesona hangat KOOKA Residence, tempat berteduh nyaman Anda di Surabaya. Guesthouse kami yang tenang berlokasi strategis namun tetap menawarkan ketenangan dari hiruk-pikuk kota.</p><p>Bersantailah di dekat air mancur kami yang menenangkan dan nikmati taman yang bermandikan sinar matahari. Baik untuk urusan kerja maupun liburan, keramahan kami memastikan masa inap yang nyaman.</p>',
                    '<p>Experience the inviting charm of KOOKA Residence, your cozy haven in Surabaya. Our tranquil guesthouse is perfectly situated for your convenience while offering a peaceful escape from the city bustle.</p><p>Relax by our calming water fountain and enjoy the sun-drenched gardens. Whether you are visiting for work or leisure, our warm hospitality ensures a restful and easy stay.</p>'),
            ],
            'heroImageUrl' => $this->blockImage($blocks, 'home.hero_image',
                'https://images.unsplash.com/photo-1505693416388-ac5ce068fe85?q=80&w=1600&auto=format&fit=crop'),
            'aboutImageUrl' => $this->blockImage($blocks, 'about.about_image',
                'https://images.unsplash.com/photo-1566073771259-6a8506099945?q=80&w=1200&auto=format&fit=crop'),
            // Video looping opsional (6 Jul 2026) — lihat blockVideo(). null
            // kalau admin belum upload video, home.blade.php lalu tetap
            // merender <img> biasa (aboutImageUrl tetap dipakai sebagai poster).
            'aboutVideoUrl' => $this->blockVideo($blocks, 'about.about_image'),
        ]);
    }

    /**
     * @param  Collection<string, ContentBlock>  $blocks
     * @return array{id: string, en: string}
     */
    private function blockText(Collection $blocks, string $key, string $fallbackId, string $fallbackEn): array
    {
        $block = $blocks->get($key);

        return [
            'id' => filled($block?->value_id) ? $block->value_id : $fallbackId,
            'en' => filled($block?->value_en) ? $block->value_en : $fallbackEn,
        ];
    }

    /**
     * @param  Collection<string, ContentBlock>  $blocks
     */
    private function blockImage(Collection $blocks, string $key, string $fallbackUrl): string
    {
        $path = $blocks->get($key)?->image_path;

        return $path ? MediaUrlResolver::resolve($path) : $fallbackUrl;
    }

    /**
     * Video looping opsional (6 Jul 2026, `content_blocks.video_path`) untuk
     * blok bertipe `image` mana pun — dipakai KHUSUS untuk `about.about_image`
     * saat ini (permintaan user), tapi kolomnya generik jadi bisa dipakai
     * blok gambar lain nanti tanpa migration baru. `null` kalau admin belum
     * upload apa pun — home.blade.php lalu tetap merender `<img>` biasa.
     *
     * @param  Collection<string, ContentBlock>  $blocks
     */
    private function blockVideo(Collection $blocks, string $key): ?string
    {
        return MediaUrlResolver::resolve($blocks->get($key)?->video_path);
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
            'img' => $this->firstImageUrl($s->images),
        ];
    }

    /**
     * Harga EFEKTIF "hari ini" (BOOKING-FLOW.md §9.1) untuk tampilan kartu
     * katalog — lihat komentar kelas di atas.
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
     * biarkan apa adanya supaya keduanya sama-sama jalan (lihat
     * `MediaUrlResolver`).
     */
    private function firstImageUrl(?array $images): ?string
    {
        return MediaUrlResolver::resolve($images[0] ?? null);
    }
}
