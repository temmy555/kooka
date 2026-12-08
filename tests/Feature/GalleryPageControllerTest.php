<?php

namespace Tests\Feature;

use App\Models\GalleryItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// GalleryPageController — halaman /galeri (6 Jul 2026), grid lengkap
// "Jelajahi Semua" DIPINDAH ke sini dari landing page (lihat
// HomeControllerGalleryTeaserTest untuk cakupan teaser "Sorotan" yang
// TETAP di landing). Cakupan di sini: hanya item active tersertakan (TIDAK
// difilter featured — beda dengan teaser landing), urutan kategori
// mengikuti sort_order (bukan alfabetis), path relatif diresolve lewat
// disk `public`, URL eksternal (http/https) lewat apa adanya, dan link
// YouTube dikonversi ke embed_url sedangkan link non-YouTube tidak.
class GalleryPageControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function galleryJsonFromGalleryPage(): array
    {
        $html = $this->get('/galeri')->getContent();

        $this->assertNotFalse($html);
        preg_match('/window\.GALLERY\s*=\s*(\{.*?\});/s', $html, $m);
        $this->assertNotEmpty($m, 'window.GALLERY assignment not found in gallery page HTML.');

        return json_decode($m[1], true);
    }

    public function test_page_renders(): void
    {
        $this->get('/galeri')->assertOk();
    }

    public function test_inactive_items_are_excluded(): void
    {
        GalleryItem::create([
            'category' => 'kamar', 'type' => 'photo',
            'media_path' => 'gallery/active.jpg', 'active' => true, 'sort_order' => 1,
        ]);
        GalleryItem::create([
            'category' => 'kamar', 'type' => 'photo',
            'media_path' => 'gallery/inactive.jpg', 'active' => false, 'sort_order' => 2,
        ]);

        $json = $this->galleryJsonFromGalleryPage();

        $this->assertCount(1, $json['items']);
        $this->assertStringContainsString('active.jpg', $json['items'][0]['media_url']);
    }

    public function test_non_featured_items_are_still_included_unlike_the_landing_teaser(): void
    {
        GalleryItem::create([
            'category' => 'kamar', 'type' => 'photo',
            'media_path' => 'gallery/not-featured.jpg', 'is_featured' => false, 'sort_order' => 1,
        ]);

        $json = $this->galleryJsonFromGalleryPage();

        $this->assertCount(1, $json['items']);
        $this->assertFalse($json['items'][0]['featured']);
    }

    public function test_items_are_ordered_by_sort_order_and_categories_follow_suit(): void
    {
        GalleryItem::create(['category' => 'taman', 'type' => 'photo', 'media_path' => 'a.jpg', 'sort_order' => 2]);
        GalleryItem::create(['category' => 'kamar', 'type' => 'photo', 'media_path' => 'b.jpg', 'sort_order' => 1]);

        $json = $this->galleryJsonFromGalleryPage();

        $this->assertSame('kamar', $json['items'][0]['category']);
        $this->assertSame('taman', $json['items'][1]['category']);
        // Kategori mengikuti urutan kemunculan (sort_order), bukan alfabetis.
        $this->assertSame(['kamar', 'taman'], $json['categories']);
    }

    public function test_relative_media_path_is_resolved_via_public_disk_while_external_url_passes_through(): void
    {
        GalleryItem::create([
            'category' => 'kamar', 'type' => 'photo',
            'media_path' => 'gallery/local.jpg', 'sort_order' => 1,
        ]);
        GalleryItem::create([
            'category' => 'kamar', 'type' => 'photo',
            'media_path' => 'https://images.example.com/seed.jpg', 'sort_order' => 2,
        ]);

        $json = $this->galleryJsonFromGalleryPage();

        $this->assertStringContainsString('storage/gallery/local.jpg', $json['items'][0]['media_url']);
        $this->assertSame('https://images.example.com/seed.jpg', $json['items'][1]['media_url']);
    }

    public function test_youtube_url_produces_embed_url_but_other_hosts_do_not(): void
    {
        GalleryItem::create([
            'category' => 'suasana', 'type' => 'video',
            'media_path' => 'gallery/thumb.jpg', 'video_url' => 'https://youtu.be/dQw4w9WgXcQ',
            'sort_order' => 1,
        ]);
        GalleryItem::create([
            'category' => 'suasana', 'type' => 'video',
            'media_path' => 'gallery/thumb2.jpg', 'video_url' => 'https://www.instagram.com/reel/abc123/',
            'sort_order' => 2,
        ]);

        $json = $this->galleryJsonFromGalleryPage();

        $this->assertSame('https://www.youtube.com/embed/dQw4w9WgXcQ', $json['items'][0]['embed_url']);
        $this->assertNull($json['items'][1]['embed_url']);
        $this->assertSame('https://www.instagram.com/reel/abc123/', $json['items'][1]['video_url']);
    }

    public function test_caption_is_bilingual_and_featured_flag_is_boolean(): void
    {
        GalleryItem::create([
            'category' => 'momen', 'type' => 'photo', 'media_path' => 'gallery/x.jpg',
            'caption_id' => 'Momen tamu', 'caption_en' => 'Guest moment',
            'is_featured' => true, 'sort_order' => 1,
        ]);

        $json = $this->galleryJsonFromGalleryPage();

        $this->assertSame(['id' => 'Momen tamu', 'en' => 'Guest moment'], $json['items'][0]['caption']);
        $this->assertTrue($json['items'][0]['featured']);
    }
}
