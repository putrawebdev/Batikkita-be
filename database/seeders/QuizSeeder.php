<?php

namespace Database\Seeders;

use App\Models\Quiz;
use App\Models\QuizCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class QuizSeeder extends Seeder
{
    public function run(): void
    {
        // Format soal: [pertanyaan, [opsi...], indeks jawaban benar (mulai 0), penjelasan]
        $quizzes = [
            [
                'category' => 'Sejarah Batik', 'title' => 'Kuis Sejarah Batik', 'difficulty' => 'mudah',
                'description' => 'Uji pengetahuanmu tentang asal-usul dan pengakuan batik Indonesia.',
                'questions' => [
                    ['Pada tahun berapa UNESCO menetapkan batik Indonesia sebagai Warisan Budaya Takbenda?',
                        ['2003', '2009', '2012', '2015'], 1,
                        'UNESCO menetapkan batik Indonesia sebagai Warisan Budaya Takbenda pada 2 Oktober 2009.'],
                    ['Hari Batik Nasional diperingati setiap tanggal berapa?',
                        ['17 Agustus', '28 Oktober', '2 Oktober', '1 Juni'], 2,
                        'Hari Batik Nasional diperingati setiap 2 Oktober, merujuk pada pengakuan UNESCO tahun 2009.'],
                    ['Kata batik berasal dari bahasa apa?',
                        ['Arab', 'Jawa', 'Belanda', 'Tionghoa'], 1,
                        'Kata batik berasal dari bahasa Jawa.'],
                    ['Apa yang dipakai sebagai perintang warna pada pembuatan batik tradisional?',
                        ['Cat minyak', 'Benang sulam', 'Malam (lilin)', 'Tinta sablon'], 2,
                        'Malam atau lilin batik menutup bagian kain agar tidak terkena warna saat dicelup.'],
                    ['Pada masa kerajaan di Jawa, sejumlah motif batik tertentu lekat dengan lingkungan...',
                        ['Pasar', 'Keraton', 'Pelabuhan', 'Sekolah'], 1,
                        'Sejumlah motif klasik lekat dengan lingkungan keraton dan memiliki aturan pemakaian.'],
                ],
            ],
            [
                'category' => 'Filosofi Motif', 'title' => 'Kuis Filosofi Motif', 'difficulty' => 'sedang',
                'description' => 'Seberapa jauh kamu memahami makna di balik motif batik Jawa?',
                'questions' => [
                    ['Motif Truntum melambangkan apa?',
                        ['Kekuasaan', 'Cinta yang tumbuh kembali', 'Perjalanan laut', 'Kekayaan alam'], 1,
                        'Truntum dikaitkan dengan tumaruntum, yaitu cinta yang bersemi dan tumbuh kembali.'],
                    ['Garis diagonal berkelok yang tidak terputus adalah ciri motif...',
                        ['Parang', 'Sekar Jagad', 'Truntum', 'Lasem'], 0,
                        'Parang ditandai garis diagonal yang berulang, melambangkan ketekunan.'],
                    ['Sidomukti mengandung harapan agar pemakainya...',
                        ['Selalu bepergian', 'Hidup sejahtera dan mulia', 'Menjadi pemburu', 'Hidup menyendiri'], 1,
                        'Sido berarti jadi atau terus-menerus, mukti berarti sejahtera atau mulia.'],
                    ['Sekar Jagad dapat diartikan sebagai...',
                        ['Bunga dunia', 'Matahari pagi', 'Gunung tinggi', 'Laut dalam'], 0,
                        'Sekar berarti bunga dan jagad berarti dunia.'],
                    ['Motif Kawung sering dikaitkan dengan bentuk buah...',
                        ['Mangga', 'Kolang-kaling', 'Pisang', 'Rambutan'], 1,
                        'Pola bulatan kawung sering dikaitkan dengan buah kolang-kaling dari pohon aren.'],
                ],
            ],
            [
                'category' => 'Batik Jawa Tengah', 'title' => 'Kuis Batik Jawa Tengah', 'difficulty' => 'sedang',
                'description' => 'Kenali sentra dan ciri khas batik dari Jawa Tengah.',
                'questions' => [
                    ['Truntum dan Sidomukti dikenal sebagai motif klasik dari kota...',
                        ['Surakarta', 'Surabaya', 'Bandung', 'Medan'], 0,
                        'Keduanya termasuk motif klasik gaya Surakarta.'],
                    ['Lasem adalah kota di kabupaten mana?',
                        ['Rembang', 'Kudus', 'Magelang', 'Cilacap'], 0,
                        'Lasem terletak di Kabupaten Rembang, pesisir utara Jawa Tengah.'],
                    ['Warna merah khas batik Lasem disebut...',
                        ['Biru langit', 'Abang getih pitik', 'Hijau lumut', 'Kuning gading'], 1,
                        'Abang getih pitik berarti merah darah ayam, warna khas Lasem.'],
                    ['Batik Lasem dipengaruhi akulturasi budaya Jawa dan...',
                        ['Eropa', 'Tionghoa', 'Afrika', 'Amerika'], 1,
                        'Motif seperti burung hong dan naga menunjukkan pengaruh Tionghoa.'],
                    ['Candi Borobudur terletak di kabupaten...',
                        ['Magelang', 'Pekalongan', 'Rembang', 'Semarang'], 0,
                        'Borobudur berada di Kabupaten Magelang, Jawa Tengah.'],
                ],
            ],
            [
                'category' => 'Jenis Batik', 'title' => 'Kuis Jenis Batik', 'difficulty' => 'mudah',
                'description' => 'Bedakan batik tulis, cap, dan printing.',
                'questions' => [
                    ['Batik yang motifnya digambar langsung dengan canting disebut...',
                        ['Batik tulis', 'Batik cap', 'Batik printing', 'Batik digital'], 0,
                        'Batik tulis dibuat dengan menorehkan malam memakai canting.'],
                    ['Alat yang dipakai pada batik cap berupa...',
                        ['Kuas lukis', 'Cap tembaga', 'Jarum sulam', 'Rakel karet'], 1,
                        'Batik cap memakai cap tembaga bermotif untuk menstempel malam.'],
                    ['Batik printing dibuat dengan cara...',
                        ['Menorehkan malam dengan canting', 'Mencetak motif pada kain secara mesin', 'Menenun benang berwarna', 'Menyulam manual'], 1,
                        'Batik printing mencetak motif pada kain tanpa pelekatan malam.'],
                    ['Jenis batik yang umumnya paling lama pengerjaannya adalah...',
                        ['Batik tulis halus', 'Batik printing', 'Kain polos', 'Batik cap massal'], 0,
                        'Batik tulis halus dikerjakan satu per satu dengan tangan sehingga memakan waktu paling lama.'],
                    ['Batik kombinasi memadukan teknik...',
                        ['Tulis dan cap', 'Tenun dan sulam', 'Rajut dan bordir', 'Lukis dan sablon'], 0,
                        'Batik kombinasi memadukan teknik tulis dan cap.'],
                ],
            ],
            [
                'category' => 'Proses Membatik', 'title' => 'Kuis Proses Membatik', 'difficulty' => 'mudah',
                'description' => 'Urutkan dan kenali tahapan membuat batik tulis.',
                'questions' => [
                    ['Bahan perintang warna pada batik adalah...',
                        ['Malam', 'Kanji', 'Minyak', 'Getah karet'], 0,
                        'Malam atau lilin batik berfungsi sebagai perintang warna.'],
                    ['Alat untuk menampung dan menorehkan malam cair adalah...',
                        ['Canting', 'Rakel', 'Gunting', 'Palu'], 0,
                        'Canting memiliki wadah kecil dan cucuk untuk menorehkan malam.'],
                    ['Tahap menghilangkan malam dari kain dengan air panas disebut...',
                        ['Nglorod', 'Nyanting', 'Ngecap', 'Nyulam'], 0,
                        'Nglorod atau pelorodan menghilangkan malam dengan merendam kain dalam air panas.'],
                    ['Menutup bagian yang tidak ingin terkena warna berikutnya dengan malam disebut...',
                        ['Nembok', 'Nyorek', 'Ngelorod', 'Nggambar'], 0,
                        'Nembok adalah menutup bidang tertentu dengan malam agar tetap pada warna sebelumnya.'],
                    ['Tahap awal yang dilakukan sebelum mencanting adalah...',
                        ['Melorod kain', 'Membuat pola di kain', 'Menjemur kain jadi', 'Menjahit kain'], 1,
                        'Pola dipindahkan ke kain terlebih dahulu sebagai panduan mencanting.'],
                ],
            ],
        ];

        foreach ($quizzes as $q) {
            $category = QuizCategory::updateOrCreate(
                ['slug' => Str::slug($q['category'])],
                ['name' => $q['category'], 'description' => null]
            );

            $quiz = Quiz::updateOrCreate(['slug' => Str::slug($q['title'])], [
                'category_id' => $category->id,
                'title' => $q['title'],
                'description' => $q['description'],
                'difficulty' => $q['difficulty'],
                'status' => 'published',
            ]);

            // Bersihkan soal lama agar seeder aman dijalankan ulang
            $quiz->questions()->delete();

            foreach ($q['questions'] as $i => [$text, $options, $correct, $explanation]) {
                $question = $quiz->questions()->create([
                    'question' => $text,
                    'explanation' => $explanation,
                    'order' => $i + 1,
                ]);

                foreach ($options as $k => $option) {
                    $question->options()->create([
                        'option_text' => $option,
                        'is_correct' => $k === $correct,
                    ]);
                }
            }
        }
    }
}
