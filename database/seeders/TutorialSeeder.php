<?php

namespace Database\Seeders;

use App\Models\Tutorial;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class TutorialSeeder extends Seeder
{
    public function run(): void
    {
        $tutorials = [
            [
                'title' => 'Proses Membatik Tulis', 'category' => 'Batik Tulis', 'duration' => 90, 'difficulty' => 'menengah',
                'description' => 'Langkah-langkah membuat batik tulis dari kain polos hingga motif jadi.',
                'tools' => ['Canting', 'Wajan kecil dan kompor', 'Gawangan', 'Pensil'],
                'materials' => ['Kain mori', 'Malam (lilin batik)', 'Pewarna kain', 'Air panas'],
                'steps' => [
                    ['Menyiapkan kain mori', 'Cuci kain agar bersih dari kanji, jemur, lalu rentangkan di gawangan.'],
                    ['Membuat pola', 'Gambar motif dengan pensil tipis di atas kain sebagai panduan mencanting.'],
                    ['Mencanting', 'Cairkan malam, ambil dengan canting, lalu torehkan mengikuti garis pola.'],
                    ['Pewarnaan', 'Celupkan kain ke larutan warna, lalu angin-anginkan hingga warna meresap.'],
                    ['Pelorodan', 'Rendam kain dalam air panas untuk menghilangkan malam, lalu bilas dan jemur.'],
                ],
            ],
            [
                'title' => 'Alat dan Bahan Membatik', 'category' => 'Alat dan Bahan', 'duration' => 20, 'difficulty' => 'pemula',
                'description' => 'Kenali perlengkapan dasar sebelum mulai membatik.',
                'tools' => ['Canting', 'Wajan dan kompor kecil', 'Gawangan', 'Taplak pelindung'],
                'materials' => ['Kain mori', 'Malam', 'Pewarna', 'Pensil'],
                'steps' => [
                    ['Kenali canting', 'Canting adalah alat penampung dan penorehan malam cair. Ujungnya memiliki cucuk dengan ukuran berbeda.'],
                    ['Siapkan malam dan pemanas', 'Malam dicairkan dalam wajan kecil di atas api kecil agar suhunya stabil.'],
                    ['Pilih kain', 'Mori adalah kain katun polos yang lazim dipakai karena menyerap malam dan warna dengan baik.'],
                    ['Atur tempat kerja', 'Pasang kain di gawangan, alasi meja, dan jauhkan malam panas dari jangkauan anak-anak.'],
                ],
            ],
            [
                'title' => 'Membatik dengan Cap', 'category' => 'Batik Cap', 'duration' => 60, 'difficulty' => 'pemula',
                'description' => 'Mengulang motif dengan cepat menggunakan cap tembaga.',
                'tools' => ['Cap tembaga', 'Wajan datar berisi malam cair', 'Meja alas'],
                'materials' => ['Kain mori', 'Malam', 'Pewarna'],
                'steps' => [
                    ['Siapkan malam cair', 'Panaskan malam hingga cair dan jaga suhunya.'],
                    ['Celupkan cap', 'Tekan permukaan cap ke malam secukupnya, jangan terlalu banyak agar tidak meleber.'],
                    ['Stempel ke kain', 'Tekan cap dengan mantap lalu angkat lurus. Atur jarak agar pola tersambung rapi.'],
                    ['Lanjutkan ke pewarnaan', 'Setelah malam mengering, kain siap diwarnai dan dilorod seperti batik tulis.'],
                ],
            ],
            [
                'title' => 'Dasar Teknik Pewarnaan Celup', 'category' => 'Teknik Pewarnaan', 'duration' => 45, 'difficulty' => 'menengah',
                'description' => 'Mengenal cara mencelup kain agar warna merata dan awet.',
                'tools' => ['Bak celup', 'Sarung tangan', 'Pengaduk'],
                'materials' => ['Pewarna kain', 'Pengunci warna', 'Air bersih'],
                'steps' => [
                    ['Larutkan pewarna', 'Campur pewarna dan air sesuai petunjuk kemasan, aduk hingga larut.'],
                    ['Celupkan kain', 'Basahi kain terlebih dahulu, lalu celup dan balik secara berkala agar merata.'],
                    ['Angin-anginkan', 'Angkat kain, biarkan warna beroksidasi di tempat teduh.'],
                    ['Kunci warna', 'Rendam kain di larutan pengunci warna, lalu bilas hingga air jernih.'],
                ],
            ],
            [
                'title' => 'Mengenal Batik Printing', 'category' => 'Batik Printing', 'duration' => 30, 'difficulty' => 'pemula',
                'description' => 'Memahami bagaimana motif batik dicetak pada kain secara massal.',
                'tools' => ['Screen sablon', 'Rakel', 'Meja cetak'],
                'materials' => ['Kain katun', 'Tinta tekstil'],
                'steps' => [
                    ['Siapkan screen', 'Screen berisi motif dipasang rata pada meja cetak.'],
                    ['Tuang tinta', 'Letakkan tinta tekstil di ujung screen.'],
                    ['Tarik rakel', 'Tarik rakel satu arah dengan tekanan stabil agar tinta merata.'],
                    ['Fiksasi', 'Keringkan dan fiksasi kain sesuai petunjuk tinta agar warna tidak luntur.'],
                ],
            ],
        ];

        foreach ($tutorials as $t) {
            $slug = Str::slug($t['title']);
            $tutorial = Tutorial::updateOrCreate(['slug' => $slug], [
                'title' => $t['title'],
                'description' => $t['description'],
                'category' => $t['category'],
                'cover_image' => "tutorials/{$slug}.jpg", // letakkan foto di storage/app/public/tutorials/
                'duration' => $t['duration'],
                'difficulty' => $t['difficulty'],
                'tools' => $t['tools'],
                'materials' => $t['materials'],
                'status' => 'published',
            ]);

            $tutorial->steps()->delete();
            foreach ($t['steps'] as $i => [$title, $desc]) {
                $tutorial->steps()->create([
                    'title' => $title,
                    'description' => $desc,
                    'step_number' => $i + 1,
                ]);
            }
        }
    }
}
