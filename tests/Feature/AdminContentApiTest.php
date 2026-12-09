<?php

namespace Tests\Feature;

use App\Models\ColoringTemplate;
use App\Models\LearningCategory;
use App\Models\LearningMaterial;
use App\Models\Motif;
use App\Models\Quiz;
use App\Models\QuizCategory;
use App\Models\Tutorial;
use App\Models\User;
use App\Support\HtmlSanitizer;
use App\Support\SvgValidator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminContentApiTest extends TestCase
{
    use RefreshDatabase;

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADElEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed();
    }

    private function admin(): static
    {
        $admin = User::where('email', 'admin@batikkita.test')->first();

        return $this->actingAs($admin)->withHeaders(['Referer' => 'http://localhost:5173']);
    }

    private function png(string $name = 'a.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode(self::PNG));
    }

    private function svgSeed(string $name = 'kawung'): string
    {
        return file_get_contents(database_path("seeders/assets/templates/{$name}.svg"));
    }

    // ---------- Akses ----------

    public function test_hanya_admin_yang_boleh(): void
    {
        $this->getJson('/api/v1/admin/dashboard')->assertStatus(401);
        $this->getJson('/api/v1/admin/motifs')->assertStatus(401);

        $user = User::where('email', 'user@batikkita.test')->first();
        foreach (['dashboard', 'motifs', 'learning-materials', 'tutorials', 'quizzes', 'coloring-templates'] as $path) {
            $this->actingAs($user)->withHeaders(['Referer' => 'http://localhost:5173'])
                ->getJson("/api/v1/admin/{$path}")->assertForbidden();
        }
        $this->actingAs($user)->withHeaders(['Referer' => 'http://localhost:5173'])
            ->postJson('/api/v1/admin/motifs', ['name' => 'X', 'region' => 'Y', 'category' => 'Z'])->assertForbidden();

        $this->admin()->getJson('/api/v1/admin/dashboard')->assertOk();
    }

    // ---------- Dashboard ----------

    public function test_dashboard_menampilkan_data_nyata(): void
    {
        $response = $this->admin()->getJson('/api/v1/admin/dashboard')->assertOk();

        $response->assertJsonPath('data.stats.motifs', 6)
            ->assertJsonPath('data.stats.materials', 6)
            ->assertJsonPath('data.stats.tutorials', 5)
            ->assertJsonPath('data.stats.quizzes', 5)
            ->assertJsonPath('data.stats.users', 2)
            ->assertJsonPath('data.stats.artworks', 0)
            ->assertJsonPath('data.content.motifs.published', 6)
            ->assertJsonCount(7, 'data.activity');

        $today = now()->toDateString();
        $row = collect($response->json('data.activity'))->firstWhere('date', $today);
        $this->assertSame(2, $row['registrations']); // admin + user demo dibuat saat seeding
        $this->assertNotEmpty($response->json('data.recent.content_updates'));
    }

    // ---------- Sanitizer ----------

    public function test_html_sanitizer(): void
    {
        // newline antar-tag tidak berpengaruh pada tampilan, jadi dinormalkan agar tes tidak rapuh
        $clean = fn (string $html) => str_replace("\n", '', HtmlSanitizer::clean($html));

        $this->assertSame('<p>Halo</p>', $clean('<script>alert(1)</script><p>Halo</p>'));
        $this->assertSame('<p>Halo</p>', $clean('<p onclick="x()" style="color:red">Halo</p>'));
        $this->assertSame('<h2>Judul</h2><p>Teks <strong>tebal</strong></p>', $clean('<h2>Judul</h2><p>Teks <strong>tebal</strong></p>'));
        $this->assertSame('teks', $clean('<div><span>teks</span></div>'));

        $link = HtmlSanitizer::clean('<a href="javascript:alert(1)">x</a>');
        $this->assertStringNotContainsString('javascript', $link);

        $img = HtmlSanitizer::clean('<img src="x" onerror="alert(1)">');
        $this->assertStringNotContainsString('onerror', $img);

        $ok = HtmlSanitizer::clean('<a href="https://example.com">x</a>');
        $this->assertStringContainsString('href="https://example.com"', $ok);
        $this->assertStringContainsString('noopener', $ok);

        $this->assertStringNotContainsString('<iframe', HtmlSanitizer::clean('<p>a</p><iframe src="https://x.test"></iframe>'));
        $this->assertSame('', HtmlSanitizer::clean(''));
    }

    // ---------- Motif ----------

    public function test_crud_motif_dan_status(): void
    {
        $response = $this->admin()->postJson('/api/v1/admin/motifs', [
            'name' => 'Batik Mega Mendung',
            'region' => 'Cirebon',
            'category' => 'Batik Nusantara',
            'traditional_colors' => [['name' => 'Biru', 'hex' => '#2F3E5C', 'meaning' => 'Ketenangan']],
        ])->assertCreated();

        $id = $response->json('data.id');
        $response->assertJsonPath('data.slug', 'batik-mega-mendung')->assertJsonPath('data.status', 'draft');

        // draft: tampil di admin, tidak di publik
        $this->admin()->getJson('/api/v1/admin/motifs?status=draft')->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/motifs/batik-mega-mendung')->assertNotFound();

        $this->admin()->patchJson("/api/v1/admin/motifs/{$id}/status", ['status' => 'published'])
            ->assertOk()->assertJsonPath('data.status', 'published');
        $this->getJson('/api/v1/motifs/batik-mega-mendung')->assertOk();

        // ubah sebagian
        $this->admin()->putJson("/api/v1/admin/motifs/{$id}", ['description' => 'Awan bergulung.'])
            ->assertOk()->assertJsonPath('data.description', 'Awan bergulung.')->assertJsonPath('data.name', 'Batik Mega Mendung');

        $this->admin()->deleteJson("/api/v1/admin/motifs/{$id}")->assertNoContent();
        $this->assertDatabaseMissing('motifs', ['id' => $id]);
    }

    public function test_validasi_motif(): void
    {
        $base = ['name' => 'Baru', 'region' => 'R', 'category' => 'C'];

        $this->admin()->postJson('/api/v1/admin/motifs', ['name' => 'Tanpa daerah'])->assertStatus(422);
        $this->admin()->postJson('/api/v1/admin/motifs', $base + ['slug' => 'batik-kawung'])->assertStatus(422); // slug ganda
        $this->admin()->postJson('/api/v1/admin/motifs', $base + ['traditional_colors' => [['name' => 'X', 'hex' => 'merah']]])->assertStatus(422);
        $this->admin()->postJson('/api/v1/admin/motifs', $base + ['status' => 'aneh'])->assertStatus(422);

        // slug otomatis dibuat unik
        $this->admin()->postJson('/api/v1/admin/motifs', ['name' => 'Batik Kawung', 'region' => 'R', 'category' => 'C'])
            ->assertCreated()->assertJsonPath('data.slug', 'batik-kawung-2');
    }

    public function test_foto_motif(): void
    {
        $id = Motif::where('slug', 'batik-kawung')->value('id');
        Motif::find($id)->images()->delete();

        $first = $this->admin()->postJson("/api/v1/admin/motifs/{$id}/images", ['image' => $this->png('1.png')])->assertCreated();
        $this->assertTrue($first->json('data.images.0.is_primary')); // foto pertama otomatis utama

        $second = $this->admin()->postJson("/api/v1/admin/motifs/{$id}/images", ['image' => $this->png('2.png')])->assertCreated();
        $images = $second->json('data.images');
        $this->assertCount(2, $images);
        $this->assertFalse($images[1]['is_primary']);

        $this->admin()->postJson("/api/v1/admin/motifs/{$id}/images/{$images[1]['id']}/primary")->assertOk();
        $this->assertSame($images[1]['id'], Motif::find($id)->primaryImage->id);

        // hapus foto utama: yang tersisa dipromosikan
        $this->admin()->deleteJson("/api/v1/admin/motifs/{$id}/images/{$images[1]['id']}")->assertOk();
        $this->assertSame($images[0]['id'], Motif::find($id)->primaryImage->id);

        $this->admin()->postJson("/api/v1/admin/motifs/{$id}/images", ['image' => UploadedFile::fake()->createWithContent('x.txt', 'bukan gambar')])->assertStatus(422);
    }

    public function test_upload_menggantikan_foto_utama_bawaan_yang_file_nya_tidak_ada(): void
    {
        $id = Motif::where('slug', 'batik-kawung')->value('id');

        $response = $this->admin()->postJson("/api/v1/admin/motifs/{$id}/images", [
            'image' => $this->png('kawung.png'),
        ])->assertCreated();

        $primary = collect($response->json('data.images'))->firstWhere('is_primary', true);
        $this->assertNotNull($primary);
        $path = Motif::find($id)->images()->where('is_primary', true)->value('image_path');
        $this->assertNotSame('motifs/batik-kawung.jpg', $path);
        Storage::disk('public')->assertExists($path);
    }

    // ---------- Materi ----------

    public function test_materi_isi_dibersihkan_dan_motif_terhubung(): void
    {
        $cat = LearningCategory::first();
        $motifIds = Motif::limit(2)->pluck('id')->all();

        $response = $this->admin()->postJson('/api/v1/admin/learning-materials', [
            'category_id' => $cat->id,
            'title' => 'Materi Uji Coba',
            'summary' => 'Ringkas.',
            'content' => '<h2>Bagian</h2><p onclick="x()">Halo dunia</p><script>alert(1)</script><a href="javascript:alert(1)">klik</a>',
            'motif_ids' => $motifIds,
        ])->assertCreated();

        $response->assertJsonPath('data.slug', 'materi-uji-coba')->assertJsonCount(2, 'data.motif_ids');
        $content = $response->json('data.content');
        $this->assertStringContainsString('<p>Halo dunia</p>', $content);
        $this->assertStringNotContainsString('script', $content);
        $this->assertStringNotContainsString('onclick', $content);
        $this->assertStringNotContainsString('javascript', $content);
        $this->assertGreaterThanOrEqual(1, $response->json('data.reading_time'));

        $id = $response->json('data.id');
        $this->admin()->putJson("/api/v1/admin/learning-materials/{$id}", ['motif_ids' => [$motifIds[0]]])
            ->assertOk()->assertJsonCount(1, 'data.motif_ids');

        $this->admin()->putJson("/api/v1/admin/learning-materials/{$id}", ['category_id' => 9999])->assertStatus(422);

        $this->admin()->postJson("/api/v1/admin/learning-materials/{$id}/cover", ['image' => $this->png()])->assertOk();
        $this->assertNotNull(LearningMaterial::find($id)->cover_image);

        $this->admin()->getJson('/api/v1/admin/learning-categories')->assertOk()->assertJsonCount(6, 'data');
    }

    public function test_unggah_gambar_editor(): void
    {
        $response = $this->admin()->postJson('/api/v1/admin/uploads/image', ['image' => $this->png()])->assertCreated();
        Storage::disk('public')->assertExists($response->json('data.path'));
    }

    // ---------- Tutorial ----------

    public function test_tutorial_langkah_disinkronkan(): void
    {
        $response = $this->admin()->postJson('/api/v1/admin/tutorials', [
            'title' => 'Tutorial Uji',
            'category' => 'Batik Tulis',
            'difficulty' => 'pemula',
            'tools' => ['Canting'],
            'steps' => [
                ['title' => 'Satu', 'description' => 'Langkah satu'],
                ['title' => 'Dua', 'description' => 'Langkah dua'],
                ['title' => 'Tiga', 'description' => 'Langkah tiga'],
            ],
        ])->assertCreated();

        $id = $response->json('data.id');
        $steps = $response->json('data.steps');
        $this->assertSame([1, 2, 3], array_column($steps, 'step_number'));

        // urutan diubah, "Dua" dihapus, satu langkah baru
        $update = $this->admin()->putJson("/api/v1/admin/tutorials/{$id}", [
            'steps' => [
                ['id' => $steps[2]['id'], 'title' => 'Tiga (pindah)', 'description' => 'x'],
                ['id' => $steps[0]['id'], 'title' => 'Satu', 'description' => 'x'],
                ['title' => 'Baru', 'description' => 'x'],
            ],
        ])->assertOk();

        $result = $update->json('data.steps');
        $this->assertSame(['Tiga (pindah)', 'Satu', 'Baru'], array_column($result, 'title'));
        $this->assertSame([1, 2, 3], array_column($result, 'step_number'));
        $this->assertSame($steps[2]['id'], $result[0]['id']);   // id dipertahankan
        $this->assertSame($steps[0]['id'], $result[1]['id']);
        $this->assertDatabaseMissing('tutorial_steps', ['id' => $steps[1]['id']]);

        // gambar langkah & sampul
        $this->admin()->postJson("/api/v1/admin/tutorials/{$id}/steps/{$result[0]['id']}/image", ['image' => $this->png()])->assertOk();
        $this->admin()->postJson("/api/v1/admin/tutorials/{$id}/cover", ['image' => $this->png()])->assertOk();
        $this->assertNotNull(Tutorial::find($id)->cover_image);
    }

    public function test_tutorial_tanpa_langkah_tidak_bisa_dipublish(): void
    {
        $id = $this->admin()->postJson('/api/v1/admin/tutorials', [
            'title' => 'Kosong', 'category' => 'Batik Cap',
        ])->assertCreated()->json('data.id');

        $this->admin()->patchJson("/api/v1/admin/tutorials/{$id}/status", ['status' => 'published'])->assertStatus(422);
        $this->assertSame('draft', Tutorial::find($id)->status);

        // membuat langsung berstatus published tanpa langkah juga ditolak, dan tidak ada data tersisa
        $this->admin()->postJson('/api/v1/admin/tutorials', [
            'title' => 'Langsung Publish', 'category' => 'Batik Cap', 'status' => 'published',
        ])->assertStatus(422);
        $this->assertDatabaseMissing('tutorials', ['title' => 'Langsung Publish']);
    }

    // ---------- Quiz ----------

    private function soal(string $text, int $benar = 0): array
    {
        return [
            'question' => $text,
            'explanation' => 'Penjelasan.',
            'options' => collect(['A', 'B', 'C', 'D'])->map(fn ($o, $i) => [
                'option_text' => $o, 'is_correct' => $i === $benar,
            ])->all(),
        ];
    }

    public function test_crud_quiz_dengan_soal(): void
    {
        $cat = QuizCategory::first();

        $response = $this->admin()->postJson('/api/v1/admin/quizzes', [
            'category_id' => $cat->id,
            'title' => 'Quiz Uji',
            'difficulty' => 'sedang',
            'questions' => [$this->soal('Soal 1', 0), $this->soal('Soal 2', 2)],
        ])->assertCreated();

        $id = $response->json('data.id');
        $questions = $response->json('data.questions');
        $this->assertCount(2, $questions);
        $this->assertSame(2, $response->json('data.questions_count'));
        $this->assertTrue($questions[1]['options'][2]['is_correct']);

        // ubah: pertahankan id soal & pilihan, ganti teks, tambah satu soal, buang soal 2
        $q1 = $questions[0];
        $q1['question'] = 'Soal 1 (revisi)';
        $update = $this->admin()->putJson("/api/v1/admin/quizzes/{$id}", [
            'questions' => [$q1, $this->soal('Soal baru', 3)],
        ])->assertOk();

        $result = $update->json('data.questions');
        $this->assertSame('Soal 1 (revisi)', $result[0]['question']);
        $this->assertSame($q1['id'], $result[0]['id']);
        $this->assertSame($q1['options'][0]['id'], $result[0]['options'][0]['id']); // id pilihan tetap
        $this->assertSame('Soal baru', $result[1]['question']);
        $this->assertDatabaseMissing('quiz_questions', ['id' => $questions[1]['id']]);

        // publish -> muncul di API publik, kunci jawaban tidak bocor
        $this->admin()->patchJson("/api/v1/admin/quizzes/{$id}/status", ['status' => 'published'])->assertOk();
        $public = $this->getJson('/api/v1/quizzes/quiz-uji')->assertOk();
        $this->assertCount(2, $public->json('data.questions'));
        $this->assertStringNotContainsString('is_correct', $public->getContent());

        $this->admin()->deleteJson("/api/v1/admin/quizzes/{$id}")->assertNoContent();
        $this->assertDatabaseMissing('quizzes', ['id' => $id]);
        $this->assertDatabaseMissing('quiz_questions', ['quiz_id' => $id]);
    }

    public function test_validasi_soal_quiz(): void
    {
        $cat = QuizCategory::first();
        $base = ['category_id' => $cat->id, 'title' => 'Quiz Salah'];

        // tanpa jawaban benar
        $tanpa = $this->soal('S', 0);
        $tanpa['options'] = collect($tanpa['options'])->map(fn ($o) => ['option_text' => $o['option_text'], 'is_correct' => false])->all();
        $this->admin()->postJson('/api/v1/admin/quizzes', $base + ['questions' => [$tanpa]])->assertStatus(422);

        // dua jawaban benar
        $dua = $this->soal('S', 0);
        $dua['options'][1]['is_correct'] = true;
        $this->admin()->postJson('/api/v1/admin/quizzes', $base + ['questions' => [$dua]])->assertStatus(422);

        // kurang dari dua pilihan
        $satu = ['question' => 'S', 'options' => [['option_text' => 'A', 'is_correct' => true]]];
        $this->admin()->postJson('/api/v1/admin/quizzes', $base + ['questions' => [$satu]])->assertStatus(422);

        $this->assertDatabaseMissing('quizzes', ['title' => 'Quiz Salah']);

        // quiz tanpa soal tidak bisa dipublish
        $id = $this->admin()->postJson('/api/v1/admin/quizzes', $base)->assertCreated()->json('data.id');
        $this->admin()->patchJson("/api/v1/admin/quizzes/{$id}/status", ['status' => 'published'])->assertStatus(422);

        $this->admin()->getJson('/api/v1/admin/quiz-categories')->assertOk()->assertJsonCount(5, 'data');
    }

    // ---------- Template SVG ----------

    public function test_validator_svg_menerima_template_seeder(): void
    {
        foreach (['kawung', 'parang', 'truntum'] as $name) {
            $result = SvgValidator::validateContent($this->svgSeed($name));
            $this->assertGreaterThan(30, $result['regions'], $name);
        }
    }

    #[DataProvider('svgBerbahaya')]
    public function test_validator_svg_menolak_konten_berbahaya(string $svg): void
    {
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        SvgValidator::validateContent($svg);
    }

    public static function svgBerbahaya(): array
    {
        $head = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10">';
        $regions = '<rect id="region-1" width="1" height="1"/><rect id="region-2" width="1" height="1"/><rect id="region-3" width="1" height="1"/>';

        return [
            'script' => [$head . '<script>alert(1)</script>' . $regions . '</svg>'],
            'atribut on*' => [$head . '<rect id="region-1" onclick="x()" width="1" height="1"/><rect id="region-2"/><rect id="region-3"/></svg>'],
            'href eksternal' => [$head . '<a href="https://jahat.test"><rect id="region-9"/></a>' . $regions . '</svg>'],
            'url eksternal' => [$head . '<rect id="region-1" fill="url(https://jahat.test/x)"/><rect id="region-2"/><rect id="region-3"/></svg>'],
            'foreignObject' => [$head . '<foreignObject></foreignObject>' . $regions . '</svg>'],
            'DOCTYPE/ENTITY' => ['<!DOCTYPE svg [<!ENTITY x "y">]>' . $head . $regions . '</svg>'],
            'ID ganda' => [$head . '<rect id="region-1"/><rect id="region-1"/><rect id="region-3"/></svg>'],
            'area kurang' => [$head . '<rect id="region-1"/></svg>'],
            'tanpa viewBox' => ['<svg xmlns="http://www.w3.org/2000/svg">' . $regions . '</svg>'],
            'tanpa namespace' => ['<svg viewBox="0 0 10 10">' . $regions . '</svg>'],
            'bukan XML' => ['ini bukan svg'],
            'bukan svg' => ['<html xmlns="http://www.w3.org/2000/svg"></html>'],
        ];
    }

    public function test_unggah_template_svg(): void
    {
        $response = $this->admin()->postJson('/api/v1/admin/coloring-templates', [
            'name' => 'Kawung Unggahan',
            'category' => 'Geometris',
            'motif_id' => Motif::where('slug', 'batik-kawung')->value('id'),
            'svg' => UploadedFile::fake()->createWithContent('kawung.svg', $this->svgSeed()),
        ])->assertCreated();

        $id = $response->json('data.id');
        $response->assertJsonPath('data.status', 'draft');
        $this->assertGreaterThan(30, $response->json('data.region_count'));
        $this->assertStringContainsString('<svg', $response->json('data.svg'));

        $path = ColoringTemplate::find($id)->svg_path;
        Storage::disk('public')->assertExists($path);

        // draft: belum tampil di publik
        $this->getJson("/api/v1/coloring-templates/{$id}")->assertNotFound();
        $this->admin()->patchJson("/api/v1/admin/coloring-templates/{$id}/status", ['status' => 'published'])->assertOk();
        $this->getJson("/api/v1/coloring-templates/{$id}")->assertOk();

        // ganti SVG: file lama dihapus
        $this->admin()->postJson("/api/v1/admin/coloring-templates/{$id}/svg", [
            'svg' => UploadedFile::fake()->createWithContent('parang.svg', $this->svgSeed('parang')),
        ])->assertOk();
        $baru = ColoringTemplate::find($id)->svg_path;
        $this->assertNotSame($path, $baru);
        Storage::disk('public')->assertMissing($path);
        Storage::disk('public')->assertExists($baru);

        // metadata bisa diubah, svg tidak lewat PUT
        $this->admin()->putJson("/api/v1/admin/coloring-templates/{$id}", ['name' => 'Nama Baru'])->assertOk()->assertJsonPath('data.name', 'Nama Baru');
        $this->admin()->putJson("/api/v1/admin/coloring-templates/{$id}", ['svg' => 'x'])->assertStatus(422);

        $this->admin()->deleteJson("/api/v1/admin/coloring-templates/{$id}")->assertNoContent();
        Storage::disk('public')->assertMissing($baru);
    }

    public function test_unggah_template_tidak_valid_ditolak(): void
    {
        $jahat = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"><script>alert(1)</script></svg>';

        $this->admin()->postJson('/api/v1/admin/coloring-templates', [
            'name' => 'Jahat',
            'svg' => UploadedFile::fake()->createWithContent('jahat.svg', $jahat),
        ])->assertStatus(422)->assertJsonValidationErrors('svg');

        $this->admin()->postJson('/api/v1/admin/coloring-templates', [
            'name' => 'Salah ekstensi',
            'svg' => UploadedFile::fake()->createWithContent('x.png', $this->svgSeed()),
        ])->assertStatus(422);

        $this->admin()->postJson('/api/v1/admin/coloring-templates', ['name' => 'Tanpa file'])->assertStatus(422);

        $this->assertDatabaseMissing('coloring_templates', ['name' => 'Jahat']);
        $this->assertSame(3, ColoringTemplate::count());
    }
}
