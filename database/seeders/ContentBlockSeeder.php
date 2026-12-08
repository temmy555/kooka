<?php

namespace Database\Seeders;

use App\Models\ContentBlock;
use Illuminate\Database\Seeder;

/**
 * IMPLEMENTATION-PLAN.md Tahap 10 — isi AWAL content_blocks, meng-copy
 * teks/gambar yang SEBELUMNYA hardcode di public/js/i18n.js + home.blade.php
 * (hero + Tentang Kooka), supaya sejak hari pertama panel CMS menampilkan
 * apa yang SUDAH tampil di situs (bisa langsung diedit admin), bukan blank.
 * `updateOrCreate` keyed (page, block_key) — aman dijalankan ulang.
 *
 * Gambar disimpan sebagai URL EKSTERNAL PENUH (sama seperti CatalogSeeder
 * memakai foto hotlink Unsplash/Wix untuk Room/Service) — HomeController
 * meneruskannya apa adanya lewat pola http(s):// passthrough yang sama.
 */
class ContentBlockSeeder extends Seeder
{
    public function run(): void
    {
        $blocks = [
            [
                'page' => 'home', 'block_key' => 'hero_title', 'type' => 'text', 'sort_order' => 1,
                'value_id' => 'Hunian Tenang & Nyaman di Surabaya',
                'value_en' => 'A Calm, Comfy Stay in Surabaya',
            ],
            [
                'page' => 'home', 'block_key' => 'hero_subtitle', 'type' => 'text', 'sort_order' => 2,
                'value_id' => 'Beristirahatlah di rumah taman kami yang asri. Tidur nyenyak dengan pemandangan hijau, hanya beberapa menit dari mall, kafe, dan rumah sakit.',
                'value_en' => 'Relax in our leafy garden home. Enjoy deep sleep and green views, all while being minutes from malls, cafes, and hospitals.',
            ],
            [
                'page' => 'home', 'block_key' => 'hero_image', 'type' => 'image', 'sort_order' => 3,
                'image_path' => 'https://images.unsplash.com/photo-1505693416388-ac5ce068fe85?q=80&w=1600&auto=format&fit=crop',
            ],
            [
                'page' => 'about', 'block_key' => 'about_title', 'type' => 'text', 'sort_order' => 1,
                'value_id' => 'Oase tenang untuk momen yang nyaman',
                'value_en' => 'A calm retreat for gentle moments',
            ],
            [
                'page' => 'about', 'block_key' => 'about_text', 'type' => 'richtext', 'sort_order' => 2,
                'value_id' => '<p>Rasakan pesona hangat KOOKA Residence, tempat berteduh nyaman Anda di Surabaya. Guesthouse kami yang tenang berlokasi strategis namun tetap menawarkan ketenangan dari hiruk-pikuk kota.</p><p>Bersantailah di dekat air mancur kami yang menenangkan dan nikmati taman yang bermandikan sinar matahari. Baik untuk urusan kerja maupun liburan, keramahan kami memastikan masa inap yang nyaman.</p>',
                'value_en' => '<p>Experience the inviting charm of KOOKA Residence, your cozy haven in Surabaya. Our tranquil guesthouse is perfectly situated for your convenience while offering a peaceful escape from the city bustle.</p><p>Relax by our calming water fountain and enjoy the sun-drenched gardens. Whether you are visiting for work or leisure, our warm hospitality ensures a restful and easy stay.</p>',
            ],
            [
                'page' => 'about', 'block_key' => 'about_image', 'type' => 'image', 'sort_order' => 3,
                'image_path' => 'https://images.unsplash.com/photo-1566073771259-6a8506099945?q=80&w=1200&auto=format&fit=crop',
            ],
        ];

        foreach ($blocks as $block) {
            ContentBlock::updateOrCreate(
                ['page' => $block['page'], 'block_key' => $block['block_key']],
                $block,
            );
        }
    }
}
