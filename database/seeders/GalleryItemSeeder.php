<?php

namespace Database\Seeders;

use App\Models\GalleryItem;
use Illuminate\Database\Seeder;

/**
 * Data dummy Galeri Pengalaman (gallery_items, ERD.md §14) — supaya section
 * "Sorotan"/"Jelajahi Semua" di landing page langsung terlihat terisi tanpa
 * admin harus upload manual dulu. Sama seperti CatalogSeeder/ContentBlockSeeder,
 * gambar pakai URL EKSTERNAL PENUH (Unsplash, sudah dicek 200 sebelum ditulis
 * di sini) — HomeController meneruskannya apa adanya lewat pola http(s)://
 * passthrough yang sama.
 *
 * Video pakai film pendek Blender Foundation "Big Buck Bunny" (Creative
 * Commons, bebas dipakai) sekadar CONTOH placeholder bahwa video benar-benar
 * ter-embed — GANTI ke video suasana KOOKA yang sesungguhnya lewat panel
 * admin begitu ada, ini bukan konten final.
 *
 * `updateOrCreate` keyed `(category, media_path)` — aman dijalankan ulang,
 * tidak menumpuk duplikat setiap kali seeder ini dipanggil lagi.
 */
class GalleryItemSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            [
                'category' => 'kamar', 'type' => 'photo', 'sort_order' => 1, 'is_featured' => true,
                'media_path' => 'https://images.unsplash.com/photo-1611892440504-42a792e24d32?q=80&w=1200&auto=format&fit=crop',
                'caption_id' => 'Kamar tidur yang nyaman dan bersih', 'caption_en' => 'A cozy, spotless bedroom',
            ],
            [
                'category' => 'kamar', 'type' => 'photo', 'sort_order' => 2, 'is_featured' => false,
                'media_path' => 'https://images.unsplash.com/photo-1522708323590-d24dbb6b0267?q=80&w=1200&auto=format&fit=crop',
                'caption_id' => 'Ruang tamu yang hangat', 'caption_en' => 'A warm, inviting living space',
            ],
            [
                'category' => 'kamar', 'type' => 'photo', 'sort_order' => 3, 'is_featured' => false,
                'media_path' => 'https://images.unsplash.com/photo-1512918728675-ed5a9ecdebfd?q=80&w=1200&auto=format&fit=crop',
                'caption_id' => 'Detail interior kamar', 'caption_en' => 'Room interior detail',
            ],
            [
                'category' => 'taman', 'type' => 'photo', 'sort_order' => 4, 'is_featured' => true,
                'media_path' => 'https://images.unsplash.com/photo-1600607687939-ce8a6c25118c?q=80&w=1200&auto=format&fit=crop',
                'caption_id' => 'Taman hijau tempat bersantai', 'caption_en' => 'A green garden to unwind in',
            ],
            [
                'category' => 'taman', 'type' => 'photo', 'sort_order' => 5, 'is_featured' => false,
                'media_path' => 'https://images.unsplash.com/photo-1560448204-e02f11c3d0e2?q=80&w=1200&auto=format&fit=crop',
                'caption_id' => 'Sudut taman yang asri', 'caption_en' => 'A lush corner of the garden',
            ],
            [
                'category' => 'momen_tamu', 'type' => 'photo', 'sort_order' => 6, 'is_featured' => false,
                'media_path' => 'https://images.unsplash.com/photo-1521783988139-89397d761dce?q=80&w=1200&auto=format&fit=crop',
                'caption_id' => 'Sarapan pagi bersama tamu', 'caption_en' => 'Breakfast moments with guests',
            ],
            [
                'category' => 'momen_tamu', 'type' => 'photo', 'sort_order' => 7, 'is_featured' => false,
                'media_path' => 'https://images.unsplash.com/photo-1571896349842-33c89424de2d?q=80&w=1200&auto=format&fit=crop',
                'caption_id' => 'Suasana santai di teras', 'caption_en' => 'Relaxed moments on the terrace',
            ],
            [
                'category' => 'suasana', 'type' => 'video', 'sort_order' => 8, 'is_featured' => true,
                'media_path' => 'https://images.unsplash.com/photo-1600607687939-ce8a6c25118c?q=80&w=1200&auto=format&fit=crop',
                'video_url' => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ', 'duration_label' => '0:45',
                'caption_id' => 'Video suasana KOOKA (contoh placeholder)', 'caption_en' => 'KOOKA ambience video (placeholder example)',
            ],
        ];

        foreach ($items as $item) {
            GalleryItem::updateOrCreate(
                ['category' => $item['category'], 'media_path' => $item['media_path']],
                $item + ['active' => true],
            );
        }
    }
}
