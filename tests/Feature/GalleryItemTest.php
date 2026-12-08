<?php

namespace Tests\Feature;

use App\Models\GalleryItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// ERD.md §14 — Galeri Pengalaman. Cakupan: scope query + helper isVideo(),
// bukan form admin (lihat GalleryItemAdminPagesTest) atau JSON mapping ke
// public site (lihat HomeControllerGalleryTest).
class GalleryItemTest extends TestCase
{
    use RefreshDatabase;

    private function makeItem(array $overrides = []): GalleryItem
    {
        return GalleryItem::create(array_merge([
            'category' => 'kamar',
            'type' => 'photo',
            'media_path' => 'gallery/foo.jpg',
            'is_featured' => false,
            'sort_order' => 0,
            'active' => true,
        ], $overrides));
    }

    public function test_active_scope_excludes_inactive_items(): void
    {
        $this->makeItem(['active' => true]);
        $this->makeItem(['active' => false]);

        $this->assertSame(1, GalleryItem::active()->count());
    }

    public function test_featured_scope_only_returns_featured_items(): void
    {
        $this->makeItem(['is_featured' => true]);
        $this->makeItem(['is_featured' => false]);

        $this->assertSame(1, GalleryItem::featured()->count());
    }

    public function test_is_video_reflects_type_column(): void
    {
        $photo = $this->makeItem(['type' => 'photo']);
        $video = $this->makeItem(['type' => 'video', 'video_url' => 'https://youtu.be/abc123xyz']);

        $this->assertFalse($photo->isVideo());
        $this->assertTrue($video->isVideo());
    }
}
