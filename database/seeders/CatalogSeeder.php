<?php

namespace Database\Seeders;

use App\Models\MenuItem;
use App\Models\Room;
use App\Models\Service;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

// Memindahkan data katalog dari prototipe statis (js/rooms.js, js/menu.js,
// js/i18n.js) ke tabel `rooms`/`services`/`menu_items` (ERD.md §2), supaya
// situs publik (Tahap 3) langsung punya data nyata tanpa input manual satu-
// satu lewat panel admin. Aman dijalankan berulang (pakai updateOrCreate,
// dikunci ke kolom natural: `type` untuk Room, `name_id` untuk Service/MenuItem
// dikombinasikan `category`).
//
// Catatan scope (sama seperti di IMPLEMENTATION-PLAN.md Tahap 3):
// - Foto memakai URL eksternal (Unsplash/Wix) langsung dari prototipe lama,
//   BUKAN hasil upload Filament — HomeController/MenuController sudah
//   dibuat mendeteksi ini (URL absolut dibiarkan apa adanya).
// - Kategori menu (`category`) di DB cuma satu string, jadi dipakai label
//   Indonesia-nya saja (mis. "Hidangan Utama") — belum ada kolom judul
//   kategori terjemahan terpisah.
// - Item menu yang di prototipe cuma punya varian (tanpa harga dasar
//   tunggal) diberi `price_idr` = harga varian termurah, varian lain
//   disimpan sebagai `extra_price_idr` relatif terhadap itu.
class CatalogSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->seedRooms();
        $this->seedServices();
        $this->seedMenuItems();
    }

    private function seedRooms(): void
    {
        $rooms = [
            [
                'type' => 'onebed',
                'name_id' => 'One Bed Villa',
                'name_en' => 'One Bed Villa',
                'desc_id' => 'Vila satu kamar yang nyaman di tengah taman, ideal untuk pasangan atau solo traveler.',
                'desc_en' => 'A cozy one-bedroom villa nestled in the garden, ideal for couples or solo travelers.',
                'price_idr' => 450000,
                'capacity' => 2,
                'beds' => 1,
                'default_units' => 8, // contoh dari AVAILABILITY.md §2
                'images' => ['https://images.unsplash.com/photo-1582719478250-c89cae4dc85b?q=80&w=1200&auto=format&fit=crop'],
            ],
            [
                'type' => 'twobed',
                'name_id' => 'Two Bed Villa',
                'name_en' => 'Two Bed Villa',
                'desc_id' => 'Vila dua kamar yang lapang, pas untuk keluarga kecil atau perjalanan bersama.',
                'desc_en' => 'A spacious two-bedroom villa, perfect for small families or trips together.',
                'price_idr' => 750000,
                'capacity' => 4,
                'beds' => 2,
                'default_units' => 3, // contoh dari AVAILABILITY.md §2
                'images' => ['https://images.unsplash.com/photo-1631049307264-da0ec9d70304?q=80&w=1200&auto=format&fit=crop'],
            ],
            [
                'type' => 'mezz',
                'name_id' => 'Room with Mezzanine',
                'name_en' => 'Room with Mezzanine',
                'desc_id' => 'Kamar dua lantai dengan mezanin, ruang ekstra yang lapang dan terang.',
                'desc_en' => 'A two-level room with a mezzanine — extra airy, bright living space.',
                'price_idr' => 600000,
                'capacity' => 3,
                'beds' => 1,
                'default_units' => 4, // contoh dari AVAILABILITY.md §2
                'images' => ['https://images.unsplash.com/photo-1505693416388-ac5ce068fe85?q=80&w=1200&auto=format&fit=crop'],
            ],
            [
                'type' => 'exec',
                'name_id' => 'Executive Room',
                'name_en' => 'Executive Room',
                'desc_id' => 'Kamar eksekutif dengan fasilitas lengkap untuk kenyamanan maksimal.',
                'desc_en' => 'An executive room with full amenities for maximum comfort.',
                'price_idr' => 850000,
                'capacity' => 2,
                'beds' => 1,
                'default_units' => 2, // tidak disebutkan di AVAILABILITY.md §2, angka wajar untuk tipe premium
                'images' => ['https://images.unsplash.com/photo-1611892440504-42a792e24d32?q=80&w=1200&auto=format&fit=crop'],
            ],
            [
                'type' => 'family',
                'name_id' => 'Family Room',
                'name_en' => 'Family Room',
                'desc_id' => 'Kamar luas untuk keluarga, dekat area bermain anak dan gym.',
                'desc_en' => 'A roomy family suite, close to the children\'s play area and gym.',
                'price_idr' => 950000,
                'capacity' => 4,
                'beds' => 2,
                'default_units' => 2, // tidak disebutkan di AVAILABILITY.md §2, angka wajar untuk tipe premium
                'images' => ['https://images.unsplash.com/photo-1578683010236-d716f9a3f461?q=80&w=1200&auto=format&fit=crop'],
            ],
        ];

        foreach ($rooms as $room) {
            Room::updateOrCreate(
                ['type' => $room['type']],
                $room + ['active' => true]
            );
        }
    }

    private function seedServices(): void
    {
        $services = [
            [
                'name_id' => 'Family Stay Experience',
                'name_en' => 'Family Stay Experience',
                'desc_id' => 'Paket pengalaman menginap keluarga seharian penuh dengan aktivitas dan kenyamanan ekstra.',
                'desc_en' => 'A full-day family stay experience with extra activities and comfort.',
                'unit' => 'day',
                'price_idr' => 1500000,
                'capacity' => 6,
                'duration_minutes' => null,
                'images' => ['https://images.unsplash.com/photo-1600585154340-be6161a56a0c?q=80&w=1200&auto=format&fit=crop'],
            ],
            [
                'name_id' => 'Tur Surabaya Under the Stars',
                'name_en' => 'Surabaya Under the Stars Tour',
                'desc_id' => 'Jelajahi sisi kota di malam hari bersama pemandu lokal. Durasi sekitar 3 jam.',
                'desc_en' => 'Explore the city by night with a local guide. About 3 hours long.',
                'unit' => 'session',
                'price_idr' => 150000,
                'capacity' => 12,
                'duration_minutes' => 180,
                'images' => ['https://images.unsplash.com/photo-1502920917128-1aa500764cbd?q=80&w=1200&auto=format&fit=crop'],
            ],
            [
                'name_id' => 'Akomodasi Eksekutif (per jam)',
                'name_en' => 'Executive Accommodation (hourly)',
                'desc_id' => 'Ruang eksekutif yang dapat dipesan per jam untuk rapat singkat atau istirahat.',
                'desc_en' => 'An executive space bookable by the hour for short meetings or rest.',
                'unit' => 'hour',
                'price_idr' => 400000,
                'capacity' => 2,
                'duration_minutes' => null,
                'images' => ['https://images.unsplash.com/photo-1564013799919-ab600027ffc6?q=80&w=1200&auto=format&fit=crop'],
            ],
            [
                'name_id' => 'Children Play & Gym',
                'name_en' => 'Children Play & Gym',
                'desc_id' => 'Area bermain dan gym anak yang aman dan menyenangkan, dipesan per jam.',
                'desc_en' => 'A safe, fun children\'s play area and gym, bookable by the hour.',
                'unit' => 'hour',
                'price_idr' => 50000,
                'capacity' => 8,
                'duration_minutes' => null,
                'images' => ['https://images.unsplash.com/photo-1560421683-6856ea585c78?q=80&w=1200&auto=format&fit=crop'],
            ],
            [
                'name_id' => 'Latihan Grup & Privat',
                'name_en' => 'Group & Private Training',
                'desc_id' => 'Sesi latihan grup atau privat bersama instruktur, per jam.',
                'desc_en' => 'Group or private training sessions with an instructor, per hour.',
                'unit' => 'hour',
                'price_idr' => 750000,
                'capacity' => 10,
                'duration_minutes' => null,
                'images' => ['https://images.unsplash.com/photo-1571902943202-507ec2618e8f?q=80&w=1200&auto=format&fit=crop'],
            ],
        ];

        foreach ($services as $service) {
            Service::updateOrCreate(
                ['name_id' => $service['name_id']],
                $service + ['active' => true]
            );
        }
    }

    private function seedMenuItems(): void
    {
        $img = fn (string $id) => "https://static.wixstatic.com/media/ec845c_{$id}~mv2.jpg/v1/fill/w_400,h_300,al_c,q_80,enc_auto/file.jpg";

        $categories = [
            'Pembuka' => [
                [
                    'name_id' => 'Roti & Cocolan', 'name_en' => 'Bread & dips',
                    'desc_id' => 'Roti sourdough dengan hummus, bit, dan whipped feta',
                    'desc_en' => 'Sourdough bread with hummus, beetroot & whipped feta dips',
                    'price_idr' => 45000, 'variants' => null, 'tags' => ['vegetarian'],
                    'image' => $img('bfcda5f9249c4229b29012f98be80c7f'),
                ],
                [
                    'name_id' => 'Salad Hijau', 'name_en' => 'Green salad',
                    'desc_id' => 'Salad segar dengan sayuran musiman dan almond panggang',
                    'desc_en' => 'A garden-fresh salad with seasonal greens and roasted almonds',
                    'price_idr' => 35000,
                    'variants' => [
                        ['name' => 'Kecil', 'extra_price_idr' => 0],
                        ['name' => 'Sedang', 'extra_price_idr' => 20000],
                    ],
                    'tags' => ['dairyfree', 'mild'],
                    'image' => $img('a6e150add26341928a59a4a2210d76be'),
                ],
                [
                    'name_id' => 'Sashimi Tuna', 'name_en' => 'Tuna sashimi',
                    'desc_id' => 'Tuna segar yang di-sear, herba segar, sentuhan cabai',
                    'desc_en' => 'Seared fresh tuna, fresh herbs, and a touch of chili',
                    'price_idr' => 45000, 'variants' => null, 'tags' => ['coriander'],
                    'image' => $img('579903ceb1654c9ea0a22e336345dca2'),
                ],
            ],
            'Hidangan Utama' => [
                [
                    'name_id' => 'Ravioli Buatan Tangan', 'name_en' => 'Hand-made ravioli',
                    'desc_id' => 'Ravioli buatan tangan isi paduan keju dengan saus pesto basil',
                    'desc_en' => 'Artisanal hand-made ravioli, blend of cheeses in a basil pesto sauce',
                    'price_idr' => 65000, 'variants' => null, 'tags' => [],
                    'image' => $img('e1910e857c1b42e39b394ad9de2b8870'),
                ],
                [
                    'name_id' => 'Sate Tahu', 'name_en' => 'Tofu skewers',
                    'desc_id' => 'Tahu panggang berbumbu kecap & wijen dengan sayuran panggang musiman',
                    'desc_en' => 'Grilled tofu marinated in soy and sesame with seasonal roast vegetables',
                    'price_idr' => 75000, 'variants' => null, 'tags' => ['vegan'],
                    'image' => $img('0420a84b378a49e28e0b97d32c7a8282'),
                ],
                [
                    'name_id' => 'Ikan Hari Ini', 'name_en' => 'Fish of the day',
                    'desc_id' => 'Ikan tangkapan segar dengan asparagus & krim ubi manis',
                    'desc_en' => 'Fresh catch of the day with asparagus & a cream of sweet potato',
                    'price_idr' => 80000, 'variants' => null, 'tags' => ['fish', 'shellfish'],
                    'image' => $img('5956a101ab344a2aa6181b3124131afc'),
                ],
                [
                    'name_id' => 'Steak Berlapis Kacang', 'name_en' => 'Peanut crusted steak',
                    'desc_id' => 'Steak empuk sesuai selera, disajikan dengan sayuran kukus',
                    'desc_en' => 'Juicy, tender steak cooked to your liking, served with steamed vegetables',
                    'price_idr' => 80000, 'variants' => null, 'tags' => ['peanuts', 'raw'],
                    'image' => $img('939605a79b964c619f0ce5c24b55f632'),
                ],
                [
                    'name_id' => 'Burger Klasik', 'name_en' => 'Classic burger',
                    'desc_id' => 'Burger klasik dengan selada, acar, tomat heirloom, dan kentang goreng',
                    'desc_en' => 'Classic burger with lettuce, pickles, heirloom tomatoes, served with fries',
                    'price_idr' => 70000,
                    'variants' => [
                        ['name' => 'Jamur', 'extra_price_idr' => 0],
                        ['name' => 'Ayam', 'extra_price_idr' => 5000],
                        ['name' => 'Sapi', 'extra_price_idr' => 20000],
                    ],
                    'tags' => [],
                    'image' => $img('bfb0d41ee594410cba7737e55da0f447'),
                ],
                [
                    'name_id' => 'Schnitzel', 'name_en' => 'Schnitzel',
                    'desc_id' => 'Renyah keemasan di luar, berlapis herba dan parmesan',
                    'desc_en' => 'Crisp and golden on the outside, in a herb and parmesan crumb',
                    'price_idr' => 40000, 'variants' => null, 'tags' => [],
                    'image' => $img('3cebda0fe5e34038b72c9c899b5b6d53'),
                ],
            ],
            'Hidangan Penutup' => [
                [
                    'name_id' => 'Sticky Date & Es Krim', 'name_en' => 'Sticky date & ice cream',
                    'desc_id' => 'Disajikan dengan es krim vanila, saus toffee & remah kacang',
                    'desc_en' => 'Served with vanilla ice cream, toffee sauce & a peanut crumble',
                    'price_idr' => 70000, 'variants' => null, 'tags' => ['vegetarian'],
                    'image' => $img('9a10415f93ca462fac597bc9a98dd82b'),
                ],
                [
                    'name_id' => 'Cheesecake Klasik', 'name_en' => 'Classic cheesecake',
                    'desc_id' => 'Dilapisi selai raspberry & irisan stroberi',
                    'desc_en' => 'Topped with a layer of raspberry jam & sliced strawberries',
                    'price_idr' => 65000, 'variants' => null, 'tags' => [],
                    'image' => $img('f7736b5d96034766874e1a7443445b0a'),
                ],
                [
                    'name_id' => 'Pai Lemon Meringue', 'name_en' => 'Lemon meringue pie',
                    'desc_id' => 'Meringue lemon segar, remah pistachio, dengan krim chantilly',
                    'desc_en' => 'Zesty lemon meringue, a pistachio crumble, served with chantilly cream',
                    'price_idr' => 55000, 'variants' => null, 'tags' => ['treenuts'],
                    'image' => $img('04af96bd7a6144e58344d9bb045883cc'),
                ],
                [
                    'name_id' => 'Mousse Cokelat', 'name_en' => 'Chocolate mousse',
                    'desc_id' => 'Mousse cokelat khas kami yang lembut namun kaya rasa',
                    'desc_en' => 'Our delicate, yet rich signature chocolate mousse dessert',
                    'price_idr' => 40000,
                    'variants' => [
                        ['name' => 'Porsi tunggal', 'extra_price_idr' => 0],
                        ['name' => 'Porsi ganda', 'extra_price_idr' => 30000],
                    ],
                    'tags' => [],
                    'image' => $img('0cdc0dfb197843fd8ed6e9d48d80c3e8'),
                ],
                [
                    'name_id' => 'Carrot Cake', 'name_en' => 'Carrot cake',
                    'desc_id' => 'Kue wortel berbumbu lembut dengan lapisan cream cheese',
                    'desc_en' => 'Lightly spiced carrot cake layered with cream cheese frosting',
                    'price_idr' => 55000, 'variants' => null, 'tags' => [],
                    'image' => $img('11a5dcfa74f14b1dab1c91837f1e1c38'),
                ],
                [
                    'name_id' => 'Brownie', 'name_en' => 'Brownie',
                    'desc_id' => 'Brownie hangat berisi cokelat hitam & kenari',
                    'desc_en' => 'Fresh out the oven brownie filled with dark chocolate chips & walnuts',
                    'price_idr' => 50000, 'variants' => null, 'tags' => ['dairyfree'],
                    'image' => $img('c46d8fff4c8e410c816429ce6148acd8'),
                ],
            ],
            'Minuman' => [
                [
                    'name_id' => 'Smoothie Sehat', 'name_en' => 'Healthy smoothie',
                    'desc_id' => 'Pilihan smoothie sehat untuk menyegarkan tubuh',
                    'desc_en' => 'Nourish your body with our selection of healthy smoothies',
                    'price_idr' => 30000, 'variants' => null, 'tags' => [], 'image' => null,
                ],
                [
                    'name_id' => 'Jus Segar', 'name_en' => 'Fresh juice',
                    'desc_id' => 'Perasan segar jeruk, semangka, wortel, dan jahe',
                    'desc_en' => 'Freshly squeezed orange, watermelon, carrot, and ginger',
                    'price_idr' => 20000,
                    'variants' => [
                        ['name' => 'Kecil', 'extra_price_idr' => 0],
                        ['name' => 'Sedang', 'extra_price_idr' => 10000],
                        ['name' => 'Besar', 'extra_price_idr' => 20000],
                    ],
                    'tags' => [], 'image' => null,
                ],
                [
                    'name_id' => 'Wine', 'name_en' => 'Wine',
                    'desc_id' => 'Pilihan merah, putih, atau rosé',
                    'desc_en' => 'Choice of red, white, or rosé',
                    'price_idr' => 60000, 'variants' => null, 'tags' => [], 'image' => null,
                ],
                [
                    'name_id' => 'Soft Drink', 'name_en' => 'Soft drink',
                    'desc_id' => 'Soda, Sprite, Pepsi & Diet Coke',
                    'desc_en' => 'Soda, Sprite, Pepsi & Diet Coke',
                    'price_idr' => 15000, 'variants' => null, 'tags' => [], 'image' => null,
                ],
                [
                    'name_id' => 'Kopi', 'name_en' => 'Coffee',
                    'desc_id' => 'Kopi sangrai lokal, diseduh sendiri',
                    'desc_en' => 'Locally roasted coffee, brewed in-house',
                    'price_idr' => 25000, 'variants' => null, 'tags' => [], 'image' => null,
                ],
                [
                    'name_id' => 'Koktail', 'name_en' => 'Cocktails',
                    'desc_id' => 'Aperol Spritz, Gin & Tonic, Mojito',
                    'desc_en' => 'Aperol Spritz, Gin & Tonic, Mojito',
                    'price_idr' => 45000, 'variants' => null, 'tags' => [], 'image' => null,
                ],
            ],
        ];

        foreach ($categories as $category => $items) {
            foreach ($items as $item) {
                MenuItem::updateOrCreate(
                    ['category' => $category, 'name_id' => $item['name_id']],
                    $item + ['active' => true]
                );
            }
        }
    }
}
