<?php

namespace Tests\Feature;

use App\Models\Motif;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicApiTest extends TestCase
{
    use RefreshDatabase;

    private array $spa = ['Referer' => 'http://localhost:5173'];

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed();
    }

    // ---------- Motif ----------

    public function test_daftar_motif_dan_paginasi(): void
    {
        $this->getJson('/api/v1/motifs')
            ->assertOk()
            ->assertJsonCount(6, 'data')
            ->assertJsonPath('meta.total', 6)
            ->assertJsonStructure(['data' => [['id', 'name', 'slug', 'region', 'category', 'image']]]);

        $this->getJson('/api/v1/motifs?per_page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.last_page', 3);
    }

    public function test_daftar_motif_menggunakan_gambar_pertama_jika_tidak_ada_gambar_utama(): void
    {
        $motif = Motif::where('slug', 'batik-lasem')->firstOrFail();
        $motif->images()->update(['is_primary' => false]);

        $this->getJson('/api/v1/motifs?featured=1')
            ->assertOk()
            ->assertJsonPath('data.1.image', asset('storage/motifs/batik-lasem.jpg'));
    }

    public function test_pencarian_filter_dan_urutan_motif(): void
    {
        $this->getJson('/api/v1/motifs?q=kawung')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Batik Kawung');

        $this->getJson('/api/v1/motifs?category=' . urlencode('Batik Solo'))->assertJsonCount(2, 'data');
        $this->getJson('/api/v1/motifs?region=Rembang')->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/motifs?featured=1')->assertJsonCount(6, 'data');
        $this->getJson('/api/v1/motifs?sort=-name')->assertJsonPath('data.0.name', 'Batik Truntum');
        $this->getJson('/api/v1/motifs?sort=ngawur')->assertStatus(422);
    }

    public function test_filter_motif(): void
    {
        $response = $this->getJson('/api/v1/motifs/filters')->assertOk();

        $this->assertContains('Rembang', $response->json('data.regions'));
        $this->assertContains('Batik Lasem', $response->json('data.categories'));
    }

    public function test_detail_motif_lengkap(): void
    {
        $response = $this->getJson('/api/v1/motifs/batik-kawung')->assertOk();

        $response->assertJsonPath('data.name', 'Batik Kawung');
        $this->assertNotEmpty($response->json('data.history'));
        $this->assertCount(1, $response->json('data.images'));
        $this->assertNotNull($response->json('data.coloring_template_id'));
        $this->assertNotEmpty($response->json('data.related'));
        $this->assertNotContains('batik-kawung', array_column($response->json('data.related'), 'slug'));
    }

    public function test_motif_draft_tidak_tampil(): void
    {
        Motif::where('slug', 'batik-lasem')->update(['status' => 'draft']);

        $this->getJson('/api/v1/motifs/batik-lasem')->assertNotFound();
        $this->getJson('/api/v1/motifs')->assertJsonCount(5, 'data');
        $this->getJson('/api/v1/motifs/tidak-ada')->assertNotFound();
    }

    // ---------- Academy ----------

    public function test_academy(): void
    {
        $this->getJson('/api/v1/learning-categories')
            ->assertOk()
            ->assertJsonCount(6, 'data')
            ->assertJsonPath('data.0.materials_count', 1);

        $this->getJson('/api/v1/learning-materials')->assertJsonCount(6, 'data');
        $this->getJson('/api/v1/learning-materials?category=sejarah-batik')->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/learning-materials?q=lasem')->assertJsonCount(1, 'data');
    }

    public function test_detail_materi_punya_motif_dan_quiz_terkait(): void
    {
        $response = $this->getJson('/api/v1/learning-materials/sejarah-batik-di-indonesia')->assertOk();

        $this->assertStringContainsString('<p>', $response->json('data.content'));
        $this->assertCount(2, $response->json('data.motifs'));
        $this->assertSame('Kuis Sejarah Batik', $response->json('data.related_quizzes.0.title'));
    }

    // ---------- Tutorial ----------

    public function test_tutorial(): void
    {
        $this->getJson('/api/v1/tutorials')->assertJsonCount(5, 'data');
        $this->getJson('/api/v1/tutorials?difficulty=pemula')->assertJsonCount(3, 'data');
        $this->getJson('/api/v1/tutorials?difficulty=ngawur')->assertStatus(422);
        $this->assertContains('Batik Tulis', $this->getJson('/api/v1/tutorials/filters')->assertOk()->json('data.categories'));

        $response = $this->getJson('/api/v1/tutorials/proses-membatik-tulis')->assertOk();
        $this->assertSame([1, 2, 3, 4, 5], array_column($response->json('data.steps'), 'step_number'));
        $this->assertContains('Canting', $response->json('data.tools'));
    }

    // ---------- Quiz ----------

    private function jawaban(Quiz $quiz, callable $pilih): array
    {
        return $quiz->questions()->with('options')->get()->map(fn ($q) => [
            'question_id' => $q->id,
            'option_id' => $pilih($q),
        ])->all();
    }

    private function benar(): callable
    {
        return fn ($q) => $q->options->firstWhere('is_correct', true)->id;
    }

    private function salah(): callable
    {
        return fn ($q) => $q->options->firstWhere('is_correct', false)->id;
    }

    public function test_daftar_dan_detail_quiz_tidak_membocorkan_kunci(): void
    {
        $this->getJson('/api/v1/quizzes')
            ->assertOk()
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('data.0.questions_count', 5);

        $response = $this->getJson('/api/v1/quizzes/kuis-sejarah-batik')->assertOk();

        $this->assertCount(5, $response->json('data.questions'));
        $this->assertCount(4, $response->json('data.questions.0.options'));
        $this->assertStringNotContainsString('is_correct', $response->getContent());
        $this->assertStringNotContainsString('explanation', $response->getContent());
    }

    public function test_submit_semua_benar_sebagai_guest(): void
    {
        $quiz = Quiz::where('slug', 'kuis-sejarah-batik')->first();

        $response = $this->postJson('/api/v1/quizzes/kuis-sejarah-batik/submit', [
            'answers' => $this->jawaban($quiz, $this->benar()),
        ])->assertCreated();

        $response->assertJsonPath('data.score', 100)
            ->assertJsonPath('data.correct_count', 5)
            ->assertJsonPath('data.incorrect_count', 0);

        $this->assertDatabaseHas('quiz_attempts', ['uuid' => $response->json('data.uuid'), 'user_id' => null]);
        $this->assertDatabaseCount('quiz_attempt_answers', 5);
    }

    public function test_submit_semua_salah_dan_sebagian_kosong(): void
    {
        $quiz = Quiz::where('slug', 'kuis-sejarah-batik')->first();

        $this->postJson('/api/v1/quizzes/kuis-sejarah-batik/submit', [
            'answers' => $this->jawaban($quiz, $this->salah()),
        ])->assertCreated()->assertJsonPath('data.score', 0);

        $campur = $this->jawaban($quiz, $this->benar());
        $campur[3]['option_id'] = null;
        $campur[4]['option_id'] = null;

        $this->postJson('/api/v1/quizzes/kuis-sejarah-batik/submit', ['answers' => $campur])
            ->assertCreated()
            ->assertJsonPath('data.score', 60)
            ->assertJsonPath('data.correct_count', 3);
    }

    public function test_submit_dengan_data_tidak_valid_ditolak(): void
    {
        $quiz = Quiz::where('slug', 'kuis-sejarah-batik')->first();
        $lain = Quiz::where('slug', '!=', 'kuis-sejarah-batik')->first();

        // soal dari quiz lain
        $answers = $this->jawaban($quiz, $this->benar());
        $answers[0]['question_id'] = $lain->questions()->first()->id;
        $this->postJson('/api/v1/quizzes/kuis-sejarah-batik/submit', ['answers' => $answers])->assertStatus(422);

        // pilihan milik soal lain
        $answers = $this->jawaban($quiz, $this->benar());
        $answers[0]['option_id'] = $quiz->questions()->with('options')->get()[1]->options->first()->id;
        $this->postJson('/api/v1/quizzes/kuis-sejarah-batik/submit', ['answers' => $answers])->assertStatus(422);

        // body kosong
        $this->postJson('/api/v1/quizzes/kuis-sejarah-batik/submit', [])->assertStatus(422);

        $this->assertDatabaseCount('quiz_attempts', 0);
    }

    public function test_halaman_hasil_menampilkan_review_dan_rekomendasi(): void
    {
        $quiz = Quiz::where('slug', 'kuis-sejarah-batik')->first();
        $uuid = $this->postJson('/api/v1/quizzes/kuis-sejarah-batik/submit', [
            'answers' => $this->jawaban($quiz, $this->salah()),
        ])->json('data.uuid');

        $response = $this->getJson("/api/v1/quiz-attempts/{$uuid}")->assertOk();

        $this->assertCount(5, $response->json('data.review'));
        $this->assertFalse($response->json('data.review.0.is_correct'));
        $this->assertNotNull($response->json('data.review.0.correct_option_id'));
        $this->assertNotEmpty($response->json('data.review.0.explanation'));
        $this->assertNotEmpty($response->json('data.recommended_materials'));

        $this->getJson('/api/v1/quiz-attempts/00000000-0000-0000-0000-000000000000')->assertNotFound();
    }

    public function test_hasil_milik_user_hanya_untuk_pemilik(): void
    {
        $quiz = Quiz::where('slug', 'kuis-sejarah-batik')->first();
        $pemilik = User::factory()->create();

        $attempt = QuizAttempt::create([
            'user_id' => $pemilik->id, 'quiz_id' => $quiz->id, 'total_questions' => 5, 'completed_at' => now(),
        ]);

        // guest ditolak
        $this->getJson("/api/v1/quiz-attempts/{$attempt->uuid}")->assertForbidden();

        // pemilik boleh
        $this->actingAs($pemilik)->withHeaders($this->spa)
            ->getJson("/api/v1/quiz-attempts/{$attempt->uuid}")->assertOk();
    }

    public function test_hasil_milik_user_tidak_bisa_dibuka_user_lain(): void
    {
        $quiz = Quiz::where('slug', 'kuis-sejarah-batik')->first();
        $attempt = QuizAttempt::create([
            'user_id' => User::factory()->create()->id, 'quiz_id' => $quiz->id,
            'total_questions' => 5, 'completed_at' => now(),
        ]);

        $this->actingAs(User::factory()->create())->withHeaders($this->spa)
            ->getJson("/api/v1/quiz-attempts/{$attempt->uuid}")->assertForbidden();
    }

    public function test_submit_saat_login_menyimpan_user_id(): void
    {
        $quiz = Quiz::where('slug', 'kuis-sejarah-batik')->first();
        $user = User::factory()->create();

        $this->actingAs($user)->withHeaders($this->spa)
            ->postJson('/api/v1/quizzes/kuis-sejarah-batik/submit', [
                'answers' => $this->jawaban($quiz, $this->benar()),
            ])->assertCreated();

        $this->assertDatabaseHas('quiz_attempts', ['user_id' => $user->id, 'quiz_id' => $quiz->id]);
    }

    // ---------- Coloring templates ----------

    public function test_template_coloring(): void
    {
        $list = $this->getJson('/api/v1/coloring-templates')->assertOk()->assertJsonCount(3, 'data');
        $this->assertArrayNotHasKey('svg', $list->json('data.0')); // daftar tidak membawa isi SVG

        $id = $list->json('data.0.id');
        $detail = $this->getJson("/api/v1/coloring-templates/{$id}")->assertOk();

        $this->assertStringContainsString('<svg', $detail->json('data.svg'));
        $this->assertStringContainsString('id="region-1"', $detail->json('data.svg'));

        $this->getJson('/api/v1/coloring-templates/9999')->assertNotFound();
    }
}
