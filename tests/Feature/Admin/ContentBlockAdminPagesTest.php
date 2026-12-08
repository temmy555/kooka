<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\ContentBlocks\Pages\EditContentBlock;
use App\Models\Admin;
use App\Models\ContentBlock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

// Smoke test Resource baru Tahap 10 (CMS Landing Page) — route:list membuktikan
// registrasi, bukan render tanpa error (lihat AvailabilityAdminPagesTest).
class ContentBlockAdminPagesTest extends TestCase
{
    use RefreshDatabase;

    private Admin $owner;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'Owner', 'guard_name' => 'admin']);
        $this->owner = Admin::create([
            'name' => 'Owner Test', 'email' => 'owner-content-admin-test@example.com', 'password' => 'x',
        ]);
        $this->owner->assignRole('Owner');
    }

    public function test_index_page_renders(): void
    {
        $this->actingAs($this->owner, 'admin')
            ->get('/admin/content-blocks')
            ->assertOk();
    }

    public function test_create_page_renders(): void
    {
        $this->actingAs($this->owner, 'admin')
            ->get('/admin/content-blocks/create')
            ->assertOk();
    }

    public function test_edit_page_renders_for_text_block(): void
    {
        $block = ContentBlock::create([
            'page' => 'home', 'block_key' => 'hero_title', 'type' => 'text',
            'value_id' => 'Judul Uji', 'value_en' => 'Test Title',
        ]);

        $this->actingAs($this->owner, 'admin')
            ->get("/admin/content-blocks/{$block->id}/edit")
            ->assertOk()
            ->assertSee('Judul Uji');
    }

    public function test_edit_page_renders_for_richtext_block(): void
    {
        $block = ContentBlock::create([
            'page' => 'about', 'block_key' => 'about_text', 'type' => 'richtext',
            'value_id' => '<p>Isi uji.</p>', 'value_en' => '<p>Test content.</p>',
        ]);

        $this->actingAs($this->owner, 'admin')
            ->get("/admin/content-blocks/{$block->id}/edit")
            ->assertOk();
    }

    public function test_edit_page_renders_for_image_block(): void
    {
        $block = ContentBlock::create([
            'page' => 'home', 'block_key' => 'hero_image', 'type' => 'image',
            'image_path' => 'content-blocks/test.jpg',
        ]);

        $this->actingAs($this->owner, 'admin')
            ->get("/admin/content-blocks/{$block->id}/edit")
            ->assertOk();
    }

    /**
     * Regression test for a real bug (5 Jul 2026): editing a `text`-type
     * ContentBlock showed literal "[object Object]" instead of the actual
     * value. Root cause: `TextInput::make('value_id')` and
     * `RichEditor::make('value_id')` both bound to the SAME statePath —
     * Filament hydrates every component in a schema regardless of
     * `visible()`, so RichEditor's Tiptap-JSON state cast clobbered the
     * shared 'value_id' entry with an array, which the TextInput then
     * displayed. A plain `assertSee()` HTTP smoke test (see
     * test_edit_page_renders_for_text_block above) does NOT catch this —
     * the original text still appears somewhere inside the raw
     * `wire:snapshot` JSON blob (nested inside the clobbering array's own
     * structure), so the substring check passes even though the actual
     * bound field value is wrong. This test uses `Livewire::test()` +
     * `assertFormSet()` to check the REAL bound value, the same technique
     * established in RoomImagePreservationTest.
     */
    public function test_edit_form_state_for_text_block_is_a_plain_string_not_an_array(): void
    {
        $block = ContentBlock::create([
            'page' => 'home', 'block_key' => 'hero_title_regression', 'type' => 'text',
            'value_id' => 'Judul Uji', 'value_en' => 'Test Title',
        ]);

        Livewire::actingAs($this->owner, 'admin')
            ->test(EditContentBlock::class, ['record' => $block->getKey()])
            ->assertFormSet(['value_id_text' => 'Judul Uji', 'value_en_text' => 'Test Title'])
            ->fillForm(['value_id_text' => 'Judul Diubah'])
            ->call('save')
            ->assertHasNoFormErrors();

        $block->refresh();
        $this->assertSame('Judul Diubah', $block->value_id);
        $this->assertIsString($block->value_id, 'value_id must be persisted as a plain string, not a Tiptap JSON array.');
    }

    public function test_edit_form_state_for_richtext_block_survives_save(): void
    {
        $block = ContentBlock::create([
            'page' => 'about', 'block_key' => 'about_text_regression', 'type' => 'richtext',
            'value_id' => '<p>Isi uji.</p>', 'value_en' => '<p>Test content.</p>',
        ]);

        Livewire::actingAs($this->owner, 'admin')
            ->test(EditContentBlock::class, ['record' => $block->getKey()])
            ->fillForm(['sort_order' => 3])
            ->call('save')
            ->assertHasNoFormErrors();

        $block->refresh();
        $this->assertSame(3, $block->sort_order);
        $this->assertIsString($block->value_id);
        $this->assertStringContainsString('Isi uji.', $block->value_id);
    }

    public function test_creating_a_text_block_persists_a_plain_string(): void
    {
        Livewire::actingAs($this->owner, 'admin')
            ->test(\App\Filament\Resources\ContentBlocks\Pages\CreateContentBlock::class)
            ->fillForm([
                'page' => 'home', 'block_key' => 'new_text_block', 'type' => 'text',
                'value_id_text' => 'Baru Dibuat', 'value_en_text' => 'Newly Created',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $block = ContentBlock::where('block_key', 'new_text_block')->firstOrFail();
        $this->assertSame('Baru Dibuat', $block->value_id);
        $this->assertSame('Newly Created', $block->value_en);
    }
}
