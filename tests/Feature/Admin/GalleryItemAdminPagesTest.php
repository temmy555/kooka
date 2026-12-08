<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\GalleryItems\Pages\CreateGalleryItem;
use App\Filament\Resources\GalleryItems\Pages\EditGalleryItem;
use App\Models\Admin;
use App\Models\GalleryItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

// Smoke + form-state test Resource baru "Galeri Pengalaman" (gallery_items,
// ERD.md §14, disetujui user 5 Jul 2026). Cek KEDUA tipe (photo/video) sebab
// form punya section kondisional per `type` (lihat GalleryItemForm) — pola
// sama seperti ContentBlockAdminPagesTest untuk ContentBlock::type.
class GalleryItemAdminPagesTest extends TestCase
{
    use RefreshDatabase;

    private Admin $owner;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'Owner', 'guard_name' => 'admin']);
        $this->owner = Admin::create([
            'name' => 'Owner Test', 'email' => 'owner-gallery-test@example.com', 'password' => 'x',
        ]);
        $this->owner->assignRole('Owner');
    }

    public function test_index_page_renders(): void
    {
        $this->actingAs($this->owner, 'admin')
            ->get('/admin/gallery-items')
            ->assertOk();
    }

    public function test_create_page_renders(): void
    {
        $this->actingAs($this->owner, 'admin')
            ->get('/admin/gallery-items/create')
            ->assertOk();
    }

    public function test_edit_page_renders_for_photo_item(): void
    {
        $item = GalleryItem::create([
            'category' => 'kamar', 'type' => 'photo',
            'media_path' => 'gallery/kamar-1.jpg', 'caption_id' => 'Kamar Suite',
        ]);

        $this->actingAs($this->owner, 'admin')
            ->get("/admin/gallery-items/{$item->id}/edit")
            ->assertOk()
            ->assertSee('Kamar Suite');
    }

    public function test_edit_page_renders_for_video_item(): void
    {
        $item = GalleryItem::create([
            'category' => 'suasana', 'type' => 'video',
            'media_path' => 'gallery/thumb.jpg', 'video_url' => 'https://youtu.be/abc123xyz',
            'duration_label' => '0:32',
        ]);

        $this->actingAs($this->owner, 'admin')
            ->get("/admin/gallery-items/{$item->id}/edit")
            ->assertOk()
            ->assertSee('0:32');
    }

    public function test_creating_a_photo_item_persists_expected_fields(): void
    {
        Livewire::actingAs($this->owner, 'admin')
            ->test(CreateGalleryItem::class)
            ->fillForm([
                'category' => 'taman', 'type' => 'photo',
                'is_featured' => true, 'active' => true, 'sort_order' => 1,
                'caption_id' => 'Taman hijau', 'caption_en' => 'Green garden',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $item = GalleryItem::where('category', 'taman')->firstOrFail();
        $this->assertSame('photo', $item->type);
        $this->assertTrue($item->is_featured);
        $this->assertSame('Taman hijau', $item->caption_id);
    }

    public function test_editing_a_video_item_preserves_type_specific_fields(): void
    {
        $item = GalleryItem::create([
            'category' => 'momen', 'type' => 'video',
            'media_path' => 'gallery/thumb2.jpg', 'video_url' => 'https://youtu.be/xyz987abc',
        ]);

        Livewire::actingAs($this->owner, 'admin')
            ->test(EditGalleryItem::class, ['record' => $item->getKey()])
            ->assertFormSet(['video_url' => 'https://youtu.be/xyz987abc'])
            ->fillForm(['duration_label' => '1:05'])
            ->call('save')
            ->assertHasNoFormErrors();

        $item->refresh();
        $this->assertSame('1:05', $item->duration_label);
        $this->assertSame('https://youtu.be/xyz987abc', $item->video_url);
    }
}
