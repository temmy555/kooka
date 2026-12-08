<?php

namespace Tests\Feature;

use App\Models\GalleryItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// HomeController — REVISI 6 Jul 2026: landing page hanya menampilkan
// teaser "Sorotan" (item `is_featured`), BUKAN grid lengkap lagi (itu
// dipindah ke /galeri, lihat GalleryPageControllerTest untuk cakupan
// penuh — urutan sort_order, resolusi URL, embed YouTube, caption
// bilingual sudah dicek di sana dengan data yang sama). Cakupan di sini
// HANYA behavior yang KHUSUS untuk landing: cuma item featured yang
// dikirim ke window.GALLERY, item aktif tapi TIDAK featured harus TIDAK
// muncul (beda dengan /galeri yang mengirim semua item aktif).
class HomeControllerGalleryTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function galleryJsonFromHomePage(): array
    {
        $html = $this->get('/')->getContent();

        $this->assertNotFalse($html);
        preg_match('/window\.GALLERY\s*=\s*(\{.*?\});/s', $html, $m);
        $this->assertNotEmpty($m, 'window.GALLERY assignment not found in home page HTML.');

        return json_decode($m[1], true);
    }

    public function test_only_featured_active_items_appear_in_the_landing_teaser(): void
    {
        GalleryItem::create([
            'category' => 'kamar', 'type' => 'photo', 'media_path' => 'gallery/featured.jpg',
            'active' => true, 'is_featured' => true, 'sort_order' => 1,
        ]);
        GalleryItem::create([
            'category' => 'kamar', 'type' => 'photo', 'media_path' => 'gallery/not-featured.jpg',
            'active' => true, 'is_featured' => false, 'sort_order' => 2,
        ]);
        GalleryItem::create([
            'category' => 'kamar', 'type' => 'photo', 'media_path' => 'gallery/featured-but-inactive.jpg',
            'active' => false, 'is_featured' => true, 'sort_order' => 3,
        ]);

        $json = $this->galleryJsonFromHomePage();

        $this->assertCount(1, $json['items']);
        $this->assertStringContainsString('featured.jpg', $json['items'][0]['media_url']);
        $this->assertTrue($json['items'][0]['featured']);
    }

    public function test_teaser_json_is_empty_when_no_item_is_featured(): void
    {
        GalleryItem::create([
            'category' => 'kamar', 'type' => 'photo', 'media_path' => 'gallery/a.jpg',
            'active' => true, 'is_featured' => false,
        ]);

        $json = $this->galleryJsonFromHomePage();

        $this->assertSame([], $json['items']);
    }
}
