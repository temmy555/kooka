<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\ContentBlocks\Pages\EditContentBlock;
use App\Filament\Resources\MenuItems\Pages\EditMenuItem;
use App\Filament\Resources\Rooms\Pages\EditRoom;
use App\Filament\Resources\Services\Pages\EditService;
use App\Models\Admin;
use App\Models\ContentBlock;
use App\Models\MenuItem;
use App\Models\Room;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Regression test for a real bug (5 Jul 2026): editing a Room and saving —
 * even when only changing an UNRELATED field like `default_units` — wiped
 * the `images` column to an empty array. Root cause: Room/Service/MenuItem/
 * ContentBlock were seeded with hotlinked external image URLs
 * (CatalogSeeder/ContentBlockSeeder), but Filament's stock FileUpload
 * ALWAYS drops any stored value that fails Storage::disk()->exists() when
 * the Edit form hydrates — an absolute http(s) URL never "exists" on the
 * local disk, so it silently vanished from the field's state before the
 * admin even touched anything, and the very next save persisted the
 * now-empty array. Fixed with App\Filament\Forms\Components\
 * CatalogFileUpload, swapped in for the plain FileUpload on all four
 * catalog forms. This test simulates the EXACT reported scenario: load the
 * Edit form (real hydration), change only `default_units`, save, and
 * assert the image survives untouched.
 */
class RoomImagePreservationTest extends TestCase
{
    use RefreshDatabase;

    private Admin $owner;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'Owner', 'guard_name' => 'admin']);
        $this->owner = Admin::create([
            'name' => 'Owner Test', 'email' => 'owner-room-image-test@example.com', 'password' => 'x',
        ]);
        $this->owner->assignRole('Owner');
    }

    public function test_editing_unrelated_field_preserves_hotlinked_room_image(): void
    {
        $externalUrl = 'https://images.unsplash.com/photo-fake-test?q=80&w=1200';

        $room = Room::create([
            'type' => 'room_'.uniqid(), 'name_id' => 'Kamar Uji', 'name_en' => 'Test Room',
            'desc_id' => '-', 'desc_en' => '-', 'price_idr' => 500000,
            'capacity' => 2, 'beds' => 1, 'default_units' => 4, 'active' => true,
            'images' => [$externalUrl],
        ]);

        Livewire::actingAs($this->owner, 'admin')
            ->test(EditRoom::class, ['record' => $room->getKey()])
            ->assertFormSet(['images' => [$externalUrl]])
            ->fillForm(['default_units' => 6])
            ->call('save')
            ->assertHasNoFormErrors();

        $room->refresh();

        $this->assertSame(6, $room->default_units);
        $this->assertSame([$externalUrl], $room->images);
    }

    public function test_removing_the_image_in_the_form_still_clears_it(): void
    {
        $externalUrl = 'https://images.unsplash.com/photo-fake-test?q=80&w=1200';

        $room = Room::create([
            'type' => 'room_'.uniqid(), 'name_id' => 'Kamar Uji 2', 'name_en' => 'Test Room 2',
            'desc_id' => '-', 'desc_en' => '-', 'price_idr' => 500000,
            'capacity' => 2, 'beds' => 1, 'default_units' => 4, 'active' => true,
            'images' => [$externalUrl],
        ]);

        Livewire::actingAs($this->owner, 'admin')
            ->test(EditRoom::class, ['record' => $room->getKey()])
            ->fillForm(['images' => []])
            ->call('save')
            ->assertHasNoFormErrors();

        $room->refresh();

        $this->assertSame([], $room->images);
    }

    /**
     * Regression test for a SECOND, separate real bug found right after the
     * first fix shipped: the user uploaded a genuinely NEW photo through the
     * (now-fixed) form, and it showed as a broken image on the public site.
     * Root cause: none of the 4 catalog FileUpload fields pinned ->disk(),
     * so they fell back to `filament.default_filesystem_disk` =
     * env('FILESYSTEM_DISK', 'local') — and Laravel 13's 'local' disk root
     * is storage/app/private (changed from the pre-Laravel-11 storage/app),
     * a location the public site's Storage::disk('public')->url() helpers
     * never look at. The upload silently succeeded on the WRONG disk. Fixed
     * by pinning ->disk('public') explicitly on all 4 forms so this can't
     * depend on the app-wide FILESYSTEM_DISK default. This test fakes BOTH
     * disks and asserts a freshly uploaded file lands on 'public', not
     * 'local' — Storage::disk()->exists() alone isn't enough proof here
     * since a wrong-disk write would still "exist" on ITS disk; the test
     * must check the specific disk the public site actually reads from.
     */
    public function test_new_room_photo_upload_lands_on_the_public_disk_not_local(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $room = Room::create([
            'type' => 'room_'.uniqid(), 'name_id' => 'Kamar Uji Upload', 'name_en' => 'Test Upload Room',
            'desc_id' => '-', 'desc_en' => '-', 'price_idr' => 500000,
            'capacity' => 2, 'beds' => 1, 'default_units' => 4, 'active' => true,
            'images' => [],
        ]);

        Livewire::actingAs($this->owner, 'admin')
            ->test(EditRoom::class, ['record' => $room->getKey()])
            ->fillForm(['images' => [UploadedFile::fake()->image('kamar-baru.jpg')]])
            ->call('save')
            ->assertHasNoFormErrors();

        $room->refresh();

        $this->assertNotEmpty($room->images, 'Room should have exactly one stored image path after upload.');
        $storedPath = $room->images[0];

        $this->assertTrue(
            Storage::disk('public')->exists($storedPath),
            "Uploaded room photo [{$storedPath}] must exist on the 'public' disk (what the public site actually serves from).",
        );
        $this->assertSame(
            [],
            Storage::disk('local')->allFiles(),
            "Uploaded room photo must NOT land on the 'local' disk — that would reproduce the wrong-disk bug.",
        );
    }

    public function test_service_edit_preserves_hotlinked_image(): void
    {
        $externalUrl = 'https://images.unsplash.com/photo-fake-test?q=80&w=1200';

        $service = Service::create([
            'name_id' => 'Layanan Uji', 'name_en' => 'Test Service',
            'desc_id' => '-', 'desc_en' => '-', 'unit' => 'hour',
            'price_idr' => 100000, 'capacity' => 5, 'active' => true,
            'images' => [$externalUrl],
        ]);

        Livewire::actingAs($this->owner, 'admin')
            ->test(EditService::class, ['record' => $service->getKey()])
            ->assertFormSet(['images' => [$externalUrl]])
            ->fillForm(['capacity' => 8])
            ->call('save')
            ->assertHasNoFormErrors();

        $service->refresh();
        $this->assertSame(8, $service->capacity);
        $this->assertSame([$externalUrl], $service->images);
    }

    public function test_menu_item_edit_preserves_hotlinked_image(): void
    {
        $externalUrl = 'https://images.unsplash.com/photo-fake-test?q=80&w=1200';

        $menuItem = MenuItem::create([
            'category' => 'Uji', 'name_id' => 'Menu Uji', 'name_en' => 'Test Menu',
            'desc_id' => '-', 'desc_en' => '-', 'price_idr' => 50000, 'active' => true,
            'image' => $externalUrl,
        ]);

        Livewire::actingAs($this->owner, 'admin')
            ->test(EditMenuItem::class, ['record' => $menuItem->getKey()])
            ->assertFormSet(['image' => $externalUrl])
            ->fillForm(['price_idr' => 60000])
            ->call('save')
            ->assertHasNoFormErrors();

        $menuItem->refresh();
        $this->assertSame(60000, $menuItem->price_idr);
        $this->assertSame($externalUrl, $menuItem->image);
    }

    public function test_content_block_edit_preserves_hotlinked_image(): void
    {
        $externalUrl = 'https://images.unsplash.com/photo-fake-test?q=80&w=1200';

        $contentBlock = ContentBlock::create([
            'page' => 'home', 'block_key' => 'about_image_test', 'type' => 'image',
            'image_path' => $externalUrl, 'sort_order' => 0,
        ]);

        Livewire::actingAs($this->owner, 'admin')
            ->test(EditContentBlock::class, ['record' => $contentBlock->getKey()])
            ->assertFormSet(['image_path' => $externalUrl])
            ->fillForm(['sort_order' => 5])
            ->call('save')
            ->assertHasNoFormErrors();

        $contentBlock->refresh();
        $this->assertSame(5, $contentBlock->sort_order);
        $this->assertSame($externalUrl, $contentBlock->image_path);
    }

    /**
     * `content_blocks.video_path` (6 Jul 2026) — optional looping video for
     * an `image`-type block (e.g. `about.about_image`). Uses the SAME
     * CatalogFileUpload component as image_path, so this asserts the two
     * fields don't clobber each other on upload/save (same "safe reuse"
     * reasoning already proven for GalleryItemForm's photo/video sections).
     */
    public function test_content_block_image_and_video_upload_independently_without_clobbering(): void
    {
        Storage::fake('public');

        $contentBlock = ContentBlock::create([
            'page' => 'about', 'block_key' => 'about_image_video_test', 'type' => 'image',
            'sort_order' => 0,
        ]);

        Livewire::actingAs($this->owner, 'admin')
            ->test(EditContentBlock::class, ['record' => $contentBlock->getKey()])
            ->fillForm([
                'image_path' => [UploadedFile::fake()->image('poster.jpg')],
                'video_path' => [UploadedFile::fake()->create('loop.mp4', 500, 'video/mp4')],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $contentBlock->refresh();

        $this->assertNotEmpty($contentBlock->image_path);
        $this->assertNotEmpty($contentBlock->video_path);
        $this->assertNotSame($contentBlock->image_path, $contentBlock->video_path);
        $this->assertTrue(Storage::disk('public')->exists($contentBlock->image_path));
        $this->assertTrue(Storage::disk('public')->exists($contentBlock->video_path));
    }

    public function test_content_block_video_edit_preserves_hotlinked_video_url(): void
    {
        $externalVideoUrl = 'https://cdn.example.com/kooka-ambience.mp4';

        $contentBlock = ContentBlock::create([
            'page' => 'about', 'block_key' => 'about_image_video_hotlink_test', 'type' => 'image',
            'image_path' => 'content-blocks/poster.jpg', 'video_path' => $externalVideoUrl,
        ]);

        Livewire::actingAs($this->owner, 'admin')
            ->test(EditContentBlock::class, ['record' => $contentBlock->getKey()])
            ->assertFormSet(['video_path' => $externalVideoUrl])
            ->fillForm(['sort_order' => 2])
            ->call('save')
            ->assertHasNoFormErrors();

        $contentBlock->refresh();
        $this->assertSame(2, $contentBlock->sort_order);
        $this->assertSame($externalVideoUrl, $contentBlock->video_path);
    }
}
