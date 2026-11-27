<?php

namespace Database\Seeders;

use App\Models\LearningCategory;
use App\Models\LearningMaterial;
use App\Models\Motif;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class LearningSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'Sejarah Batik' => 'Asal-usul dan perkembangan batik di Indonesia.',
            'Filosofi Motif' => 'Makna dan simbol di balik motif batik.',
            'Jenis Batik' => 'Batik tulis, cap, dan printing.',
            'Batik Jawa Tengah' => 'Ragam batik dari Surakarta, Pekalongan, Lasem, dan sekitarnya.',
            'Proses Membatik' => 'Tahapan membuat batik secara tradisional.',
            'Pelestarian Batik' => 'Upaya menjaga batik agar tetap hidup.',
        ];

        $cat = [];
        foreach ($categories as $name => $desc) {
            $cat[$name] = LearningCategory::updateOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'description' => $desc]
            );
        }

        $materials = [
            [
                'category' => 'Sejarah Batik', 'title' => 'Sejarah Batik di Indonesia', 'reading' => 5, 'featured' => true,
                'summary' => 'Menelusuri perjalanan batik dari tradisi keraton hingga diakui dunia.',
                'motifs' => ['batik-kawung', 'batik-parang'],
                'content' => '<p>Batik adalah teknik menghias kain dengan menutup bagian tertentu menggunakan malam (lilin) sebelum kain dicelup warna. Kata batik berasal dari bahasa Jawa, dan tradisi ini telah berkembang selama berabad-abad di Nusantara.</p>'
                    .'<h2>Dari lingkungan keraton ke masyarakat luas</h2>'
                    .'<p>Pada masa kerajaan di Jawa, sejumlah motif batik lekat dengan lingkungan keraton dan memiliki aturan pemakaian. Seiring waktu, batik berkembang di kalangan masyarakat dan melahirkan gaya yang beragam, termasuk batik pesisir yang kaya warna.</p>'
                    .'<h2>Pengakuan dunia</h2>'
                    .'<p>Pada 2 Oktober 2009, UNESCO menetapkan batik Indonesia sebagai Warisan Budaya Takbenda. Tanggal tersebut kini diperingati sebagai Hari Batik Nasional.</p>',
            ],
            [
                'category' => 'Filosofi Motif', 'title' => 'Makna di Balik Motif Batik Jawa', 'reading' => 6, 'featured' => true,
                'summary' => 'Setiap motif membawa doa, harapan, dan nilai hidup.',
                'motifs' => ['batik-truntum', 'batik-sidomukti', 'batik-kawung'],
                'content' => '<p>Motif batik Jawa jarang dibuat sekadar sebagai hiasan. Banyak motif membawa pesan tentang cara hidup yang diharapkan dari pemakainya.</p>'
                    .'<h2>Contoh makna motif</h2>'
                    .'<p>Truntum dikaitkan dengan cinta yang tumbuh kembali, Sidomukti dengan harapan hidup sejahtera dan mulia, sedangkan Parang dengan ketekunan dan semangat pantang menyerah.</p>'
                    .'<blockquote>Memahami makna motif membuat kita memakai batik dengan lebih bijak.</blockquote>'
                    .'<p>Karena itu, pemilihan motif pada acara tertentu, misalnya pernikahan, biasanya dilakukan dengan pertimbangan makna.</p>',
            ],
            [
                'category' => 'Jenis Batik', 'title' => 'Mengenal Batik Tulis, Cap, dan Printing', 'reading' => 5, 'featured' => false,
                'summary' => 'Perbedaan tiga jenis batik berdasarkan cara pembuatannya.',
                'motifs' => [],
                'content' => '<h2>Batik tulis</h2><p>Motif digambar langsung pada kain menggunakan canting dan malam cair. Prosesnya teliti dan memakan waktu, sehingga setiap lembar memiliki sentuhan tangan yang khas.</p>'
                    .'<h2>Batik cap</h2><p>Malam dibubuhkan menggunakan cap tembaga bermotif. Pengerjaannya lebih cepat karena pola dapat diulang dengan seragam.</p>'
                    .'<h2>Batik printing</h2><p>Motif batik dicetak pada kain melalui proses cetak mesin tanpa pelekatan malam. Hasilnya cepat dan terjangkau, tetapi berbeda dari teknik batik tradisional.</p>'
                    .'<p>Ada pula batik kombinasi yang memadukan teknik tulis dan cap.</p>',
            ],
            [
                'category' => 'Batik Jawa Tengah', 'title' => 'Batik dari Tanah Jawa Tengah', 'reading' => 6, 'featured' => true,
                'summary' => 'Dari Surakarta hingga pesisir Pekalongan dan Lasem, Jawa Tengah menyimpan ragam gaya batik.',
                'motifs' => ['batik-truntum', 'batik-sidomukti', 'batik-lasem'],
                'content' => '<p>Jawa Tengah memiliki beberapa sentra batik dengan karakter yang berbeda.</p>'
                    .'<h2>Surakarta</h2><p>Dikenal dengan batik klasik bernuansa sogan, seperti Truntum dan Sidomukti.</p>'
                    .'<h2>Pekalongan</h2><p>Sebagai batik pesisir, Pekalongan dikenal dengan warna-warna cerah dan motif flora yang beragam.</p>'
                    .'<h2>Lasem</h2><p>Di Kabupaten Rembang, batik Lasem memadukan unsur Jawa dan Tionghoa dengan warna merah khas yang disebut abang getih pitik.</p>',
            ],
            [
                'category' => 'Proses Membatik', 'title' => 'Tahapan Membuat Batik Tulis', 'reading' => 5, 'featured' => false,
                'summary' => 'Dari membuat pola hingga melorod, inilah urutan kerja pembatik.',
                'motifs' => [],
                'content' => '<p>Membuat batik tulis membutuhkan beberapa tahap yang dikerjakan berurutan.</p>'
                    .'<h2>Tahap utama</h2>'
                    .'<p>Pembatik memindahkan pola ke kain, menorehkan malam dengan canting, menutup bagian yang tidak ingin terkena warna berikutnya, mencelup kain ke larutan warna, lalu melorod atau menghilangkan malam dengan air panas.</p>'
                    .'<p>Tahap mencanting dan pewarnaan dapat diulang beberapa kali untuk menghasilkan motif dengan banyak warna.</p>',
            ],
            [
                'category' => 'Pelestarian Batik', 'title' => 'Mengapa Batik Perlu Dilestarikan', 'reading' => 4, 'featured' => false,
                'summary' => 'Pengakuan UNESCO bukan akhir, melainkan awal tanggung jawab bersama.',
                'motifs' => [],
                'content' => '<p>Batik adalah pengetahuan yang diwariskan lewat praktik. Tanpa pembatik baru, teknik dan makna motif dapat memudar.</p>'
                    .'<h2>Cara ikut menjaga</h2>'
                    .'<p>Kita dapat mempelajari makna motif, memakai batik dengan bangga, mendukung perajin lokal, dan memperkenalkan batik kepada generasi muda, termasuk melalui media digital.</p>',
            ],
        ];

        foreach ($materials as $m) {
            $slug = Str::slug($m['title']);
            $material = LearningMaterial::updateOrCreate(['slug' => $slug], [
                'category_id' => $cat[$m['category']]->id,
                'title' => $m['title'],
                'summary' => $m['summary'],
                'content' => $m['content'],
                'cover_image' => "academy/{$slug}.jpg", // letakkan foto di storage/app/public/academy/
                'reading_time' => $m['reading'],
                'is_featured' => $m['featured'],
                'status' => 'published',
            ]);

            $ids = Motif::whereIn('slug', $m['motifs'])->pluck('id');
            $material->motifs()->sync($ids);
        }
    }
}
