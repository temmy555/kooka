<?php

namespace Tests\Feature;

use App\Models\ContentBlock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * IMPLEMENTATION-PLAN.md Tahap 10 — hero + Tentang Kooka sekarang dari
 * `content_blocks` (ERD.md §8), dengan fallback ke teks/gambar lama kalau
 * admin belum mengisi baris untuk sebuah block_key.
 */
class HomePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_renders_with_fallback_content_when_no_blocks_exist(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        // Substring bebas karakter & (JSON encoding Blade meng-escape & jadi
        // & di dalam <script>, jadi hindari memakai frasa yang mengandung &).
        $response->assertSee('Hunian Tenang', false);
        $response->assertSee('A Calm, Comfy Stay in Surabaya', false);
        $response->assertSee('Oase tenang untuk momen yang nyaman', false);
        // Gambar fallback (URL lama) dipakai langsung sebagai src/inline style.
        $response->assertSee('photo-1505693416388-ac5ce068fe85', false); // hero
        $response->assertSee('photo-1566073771259-6a8506099945', false); // about
    }

    public function test_renders_admin_edited_content_when_blocks_exist(): void
    {
        ContentBlock::create([
            'page' => 'home', 'block_key' => 'hero_title', 'type' => 'text',
            'value_id' => 'Judul Kustom dari Admin', 'value_en' => 'Custom Admin Title',
        ]);
        ContentBlock::create([
            'page' => 'about', 'block_key' => 'about_image', 'type' => 'image',
            'image_path' => 'content-blocks/custom-about.jpg',
        ]);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Judul Kustom dari Admin', false);
        $response->assertSee('Custom Admin Title', false);
        // Path relatif (bukan http/https) diteruskan lewat Storage::disk('public')->url().
        $response->assertSee('content-blocks/custom-about.jpg', false);
        // Fallback hero_title LAMA tidak lagi muncul karena sudah di-override.
        $response->assertDontSee('Hunian Tenang & Nyaman di Surabaya');
    }

    public function test_about_text_richtext_html_passes_through_uninjected(): void
    {
        ContentBlock::create([
            'page' => 'about', 'block_key' => 'about_text', 'type' => 'richtext',
            'value_id' => '<p>Paragraf kustom admin.</p>', 'value_en' => '<p>Custom admin paragraph.</p>',
        ]);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Paragraf kustom admin.', false);
    }

    /**
     * `content_blocks.video_path` (6 Jul 2026) — video looping opsional
     * untuk section "Tentang KOOKA". Kalau kosong, tetap render <img> biasa
     * (backward compatible). Cek marker SPESIFIK `<video class="split__media-video"`
     * (elemen sungguhan) — BUKAN cuma bare "<video" atau bare class name
     * "split__media-video": keduanya ternyata TIDAK reliable, sebab sebuah
     * komentar JS di dalam <script> (mendokumentasikan initAboutVideo())
     * memuat kata "video" dan literal "<video>" sebagai teks penjelasan,
     * yang SELALU ikut terkirim ke response terlepas elemen videonya
     * benar-benar dirender atau tidak (bug nyata ditemukan sendiri saat
     * menulis test ini — awalnya dikira bug isolasi database/RefreshDatabase,
     * ternyata cuma assertion yang tidak cukup spesifik).
     */
    public function test_about_renders_plain_image_when_no_video_uploaded(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        // alt text spesifik gambar About — beda dari alt logo brand di
        // header, supaya assertion ini benar-benar soal section About.
        $response->assertSee('alt="KOOKA Residence garden"', false);
        $response->assertDontSee('<video class="split__media-video"', false);
    }

    public function test_about_renders_looping_video_with_image_as_poster_when_video_uploaded(): void
    {
        ContentBlock::create([
            'page' => 'about', 'block_key' => 'about_image', 'type' => 'image',
            'image_path' => 'content-blocks/about-poster.jpg',
            'video_path' => 'content-blocks/about-loop.mp4',
        ]);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('<video class="split__media-video"', false);
        $response->assertSee('content-blocks/about-loop.mp4', false);
        // Gambar tetap dipakai sebagai poster, bukan hilang begitu ada video.
        $response->assertSee('poster="', false);
        $response->assertSee('content-blocks/about-poster.jpg', false);
        // <img> gambar About TIDAK boleh muncul dobel bersamaan dengan <video>
        // (logo brand di header tetap <img>, jadi cek alt spesifik About).
        $response->assertDontSee('alt="KOOKA Residence garden"', false);
    }

    public function test_about_video_element_has_muted_loop_playsinline_but_no_hardcoded_autoplay(): void
    {
        ContentBlock::create([
            'page' => 'about', 'block_key' => 'about_image', 'type' => 'image',
            'image_path' => 'content-blocks/poster.jpg', 'video_path' => 'content-blocks/loop.mp4',
        ]);

        $html = $this->get('/')->getContent();

        $this->assertNotFalse($html);
        preg_match('/<video[^>]*class="split__media-video"[^>]*>/', $html, $m);
        $this->assertNotEmpty($m, 'video element not found');
        $tag = $m[0];

        $this->assertStringContainsString('muted', $tag);
        $this->assertStringContainsString('loop', $tag);
        $this->assertStringContainsString('playsinline', $tag);
        // autoplay SENGAJA tidak ditulis di HTML — diisi via JS supaya bisa
        // mengecek prefers-reduced-motion dulu (lihat home.blade.php).
        $this->assertStringNotContainsString('autoplay', $tag);
    }
}
