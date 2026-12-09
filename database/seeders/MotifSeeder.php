<?php

namespace Database\Seeders;

use App\Models\Motif;
use Illuminate\Database\Seeder;

class MotifSeeder extends Seeder
{
    public function run(): void
    {
        $motifs = [
            [
                'name' => 'Batik Kawung', 'region' => 'Jawa Tengah', 'category' => 'Batik Jawa Tengah', 'featured' => true,
                'description' => 'Motif geometris berupa lingkaran atau elips yang saling bersinggungan, tersusun rapi seperti kuncup teratai atau buah kolang-kaling.',
                'history' => 'Kawung termasuk salah satu motif batik tertua di Jawa. Pola serupa dijumpai pada relief dan arca candi masa Hindu-Buddha, lalu berkembang di lingkungan keraton Mataram dan penerusnya. Pada masa lalu, pemakaiannya lekat dengan kalangan keraton.',
                'philosophy' => 'Empat bulatan yang mengelilingi satu titik pusat sering ditafsirkan sebagai empat penjuru mata angin dengan satu pusat. Motif ini melambangkan kesucian, keadilan, dan pengendalian diri, dengan harapan pemakainya menjadi pribadi yang adil dan bijaksana.',
                'characteristics' => 'Pola elips berulang yang simetris. Menurut ukurannya dikenal kawung picis (kecil), kawung bribil (sedang), dan kawung sen (besar). Umumnya berwarna sogan, krem, dan indigo.',
                'colors' => [
                    ['name' => 'Cokelat sogan', 'hex' => '#795039', 'meaning' => 'Kesederhanaan dan keteguhan'],
                    ['name' => 'Krem', 'hex' => '#F4EBDD', 'meaning' => 'Kesucian'],
                    ['name' => 'Indigo', 'hex' => '#2F3E5C', 'meaning' => 'Ketenangan'],
                ],
            ],
            [
                'name' => 'Batik Parang', 'region' => 'Jawa Tengah', 'category' => 'Batik Jawa Tengah', 'featured' => true,
                'description' => 'Garis diagonal berkelok menyerupai ombak atau lereng, tersusun berulang tanpa terputus.',
                'history' => 'Nama parang dikaitkan dengan kata pereng yang berarti lereng. Menurut tradisi tutur, Parang Rusak diilhami oleh ombak Samudra Hindia yang menghantam karang, yang dikaitkan dengan Panembahan Senopati pendiri Mataram. Di lingkungan keraton, sejumlah ragam parang pernah menjadi pola larangan yang tidak boleh dipakai sembarang orang.',
                'philosophy' => 'Garis yang tidak putus melambangkan ketekunan, semangat pantang menyerah, dan kesinambungan perjuangan hidup.',
                'characteristics' => 'Pola diagonal miring yang berulang, sering dihiasi ornamen berbentuk mlinjo. Warna khasnya sogan, hitam atau indigo, dan putih gading.',
                'colors' => [
                    ['name' => 'Cokelat sogan', 'hex' => '#795039', 'meaning' => 'Keteguhan'],
                    ['name' => 'Hitam kebiruan', 'hex' => '#1F2430', 'meaning' => 'Kekuatan dan keteguhan hati'],
                    ['name' => 'Putih gading', 'hex' => '#F4EBDD', 'meaning' => 'Kesucian niat'],
                ],
            ],
            [
                'name' => 'Batik Truntum', 'region' => 'Surakarta', 'category' => 'Batik Solo', 'featured' => true,
                'description' => 'Bunga-bunga kecil bertebaran seperti bintang di langit malam, melambangkan cinta yang tumbuh kembali.',
                'history' => 'Menurut tradisi tutur, motif ini diciptakan Kanjeng Ratu Kencana, permaisuri Sunan Pakubuwana III, sambil memandang bintang pada malam hari sebagai ungkapan kasih setia. Kata truntum dikaitkan dengan tumaruntum, yang berarti bersemi atau tumbuh kembali.',
                'philosophy' => 'Melambangkan cinta yang tulus dan tumbuh kembali. Dalam pernikahan adat Jawa, truntum dikenakan orang tua pengantin sebagai simbol tuntunan bagi pasangan yang baru menempuh hidup berumah tangga.',
                'characteristics' => 'Ornamen bunga kecil berbentuk bintang yang tersebar teratur di bidang kain berwarna gelap.',
                'colors' => [
                    ['name' => 'Sogan tua', 'hex' => '#4B2E1F', 'meaning' => 'Kedalaman dan kesetiaan'],
                    ['name' => 'Emas pasir', 'hex' => '#D5B184', 'meaning' => 'Cahaya bintang dan kemuliaan'],
                ],
            ],
            [
                'name' => 'Batik Sidomukti', 'region' => 'Surakarta', 'category' => 'Batik Solo', 'featured' => true,
                'description' => 'Susunan ornamen simetris yang melambangkan harapan hidup sejahtera dan mulia.',
                'history' => 'Sidomukti adalah motif klasik gaya Surakarta yang lazim dipakai dalam upacara pernikahan adat Jawa. Nama ini berasal dari kata sido yang berarti jadi atau terus-menerus dan mukti yang berarti sejahtera atau mulia.',
                'philosophy' => 'Mengandung doa agar pemakainya, khususnya pengantin, hidup makmur, bahagia, dan dihormati. Ornamen yang tersusun seimbang mencerminkan keselarasan hidup.',
                'characteristics' => 'Komposisi ornamen yang seimbang, antara lain meru, sayap, dan kupu-kupu, dengan isen-isen halus. Warna dominan sogan, krem, dan hitam.',
                'colors' => [
                    ['name' => 'Cokelat sogan', 'hex' => '#795039', 'meaning' => 'Kesederhanaan dalam kemakmuran'],
                    ['name' => 'Krem', 'hex' => '#F4EBDD', 'meaning' => 'Kesucian'],
                    ['name' => 'Hitam', 'hex' => '#1F2430', 'meaning' => 'Keteguhan'],
                ],
            ],
            [
                'name' => 'Batik Sekar Jagad', 'region' => 'Jawa Tengah', 'category' => 'Batik Nusantara', 'featured' => true,
                'description' => 'Kumpulan beragam ornamen dalam satu bidang kain, seolah peta keindahan dunia.',
                'history' => 'Nama sekar jagad berasal dari kata sekar yang berarti bunga dan jagad yang berarti dunia. Sebagian pendapat juga mengaitkannya dengan kar jagad yang berarti peta dunia. Motif ini dikenal di banyak daerah penghasil batik di Jawa.',
                'philosophy' => 'Menggambarkan keindahan dan keberagaman dunia. Setiap ornamen berbeda bentuknya, tetapi semuanya menyatu dalam satu kain, sebagai lambang kebersamaan dalam perbedaan.',
                'characteristics' => 'Bidang kain dibagi menjadi bentuk-bentuk tak beraturan, masing-masing diisi ornamen yang berbeda.',
                'colors' => [
                    ['name' => 'Cokelat sogan', 'hex' => '#795039', 'meaning' => 'Dasar yang kokoh'],
                    ['name' => 'Merah bata', 'hex' => '#A66A3F', 'meaning' => 'Semangat'],
                    ['name' => 'Biru indigo', 'hex' => '#2F3E5C', 'meaning' => 'Ketenangan'],
                ],
            ],
            [
                'name' => 'Batik Lasem', 'region' => 'Rembang', 'category' => 'Batik Lasem', 'featured' => true,
                'description' => 'Batik pesisir dari Lasem yang kaya warna dan memadukan unsur budaya Jawa dan Tionghoa.',
                'history' => 'Lasem, kota kecil di pesisir utara Jawa Tengah (Kabupaten Rembang), dikenal sebagai salah satu sentra batik pesisir. Akulturasi budaya Jawa dan Tionghoa tampak pada motif seperti burung hong, naga, dan latohan. Warna merah khasnya disebut abang getih pitik.',
                'philosophy' => 'Mencerminkan harmoni dua budaya yang hidup berdampingan. Perpaduan ornamen dan warna menunjukkan bahwa keindahan lahir dari pertemuan tradisi.',
                'characteristics' => 'Warna merah yang kuat, ornamen flora dan fauna, serta pengaruh motif Tionghoa seperti burung hong dan naga.',
                'colors' => [
                    ['name' => 'Abang getih pitik', 'hex' => '#B03A2E', 'meaning' => 'Warna khas Lasem, simbol semangat dan keberanian'],
                    ['name' => 'Biru indigo', 'hex' => '#2F3E5C', 'meaning' => 'Kedalaman'],
                    ['name' => 'Cokelat sogan', 'hex' => '#795039', 'meaning' => 'Keteguhan'],
                ],
            ],
        ];

        foreach ($motifs as $m) {
            $slug = \Illuminate\Support\Str::slug($m['name']);

            $motif = Motif::updateOrCreate(['slug' => $slug], [
                'name' => $m['name'],
                'region' => $m['region'],
                'category' => $m['category'],
                'description' => $m['description'],
                'history' => $m['history'],
                'philosophy' => $m['philosophy'],
                'characteristics' => $m['characteristics'],
                'traditional_colors' => $m['colors'],
                'is_featured' => $m['featured'],
                'status' => 'published',
            ]);

            // Foto bawaan hanya dibuat jika belum ada foto utama, agar seeding tidak menimpa upload admin.
            $motif->images()->firstOrCreate(
                ['is_primary' => true],
                ['image_path' => "motifs/{$slug}.jpg", 'order' => 1]
            );
        }
    }
}
