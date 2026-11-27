<?php

namespace Tests\Feature;

use App\Models\Artwork;
use App\Models\ColoringTemplate;
use App\Models\LearningMaterial;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UserApiTest extends TestCase
{
    use RefreshDatabase;

    // PNG 1x1 valid, dibuat untuk tes
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADElEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed();
    }

    private function masuk(User $user): static
    {
        // Lupakan guard dari request simulasi sebelumnya agar tidak ada user tersisa saat berganti akun
        $this->app['auth']->forgetGuards();

        return $this->actingAs($user, 'web')->withHeaders(['Referer' => 'http://localhost:5173']);
    }

    private function dataUrl(): string
    {
        return 'data:image/png;base64,' . self::PNG;
    }

    private function karya(User $user, array $extra = []): Artwork
    {
        return Artwork::create($extra + [
            'user_id' => $user->id,
            'title' => 'Karya ' . $user->id,
            'template_id' => ColoringTemplate::first()->id,
            'coloring_data' => ['region-1' => '#A66A3F'],
        ]);
    }

    // ---------- Akses ----------

    public function test_endpoint_user_butuh_login(): void
    {
        foreach (['/profile', '/artworks', '/my-artworks', '/my-quiz-history', '/quiz-attempts', '/my-learning-progress'] as $path) {
            $this->getJson('/api/v1' . $path)->assertStatus(401);
        }
    }

    // ---------- Profil ----------

    public function test_profil_bisa_dilihat_dan_diubah(): void
    {
        $user = User::factory()->create();

        $this->masuk($user)->getJson('/api/v1/profile')->assertOk()->assertJsonPath('data.email', $user->email);

        $this->masuk($user)->putJson('/api/v1/profile', ['name' => 'Nama Baru', 'email' => 'baru@test.com'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Nama Baru');

        $this->assertDatabaseHas('users', ['id' => $user->id, 'email' => 'baru@test.com']);
    }

    public function test_user_tidak_bisa_mengubah_role_sendiri(): void
    {
        $user = User::factory()->create();

        $this->masuk($user)->putJson('/api/v1/profile', [
            'name' => 'Nakal', 'email' => $user->email, 'role' => 'admin',
        ])->assertOk();

        $this->assertSame('user', $user->fresh()->role);
    }

    public function test_email_ganda_ditolak_tapi_email_sendiri_boleh(): void
    {
        $a = User::factory()->create();
        $b = User::factory()->create();

        $this->masuk($a)->putJson('/api/v1/profile', ['name' => 'A', 'email' => $b->email])->assertStatus(422);
        $this->masuk($a)->putJson('/api/v1/profile', ['name' => 'A', 'email' => $a->email])->assertOk();
    }

    public function test_ganti_password(): void
    {
        $user = User::factory()->create();

        $this->masuk($user)->putJson('/api/v1/profile/password', [
            'current_password' => 'salah',
            'password' => 'Baru12345', 'password_confirmation' => 'Baru12345',
        ])->assertStatus(422);

        $this->masuk($user)->putJson('/api/v1/profile/password', [
            'current_password' => 'password',
            'password' => 'Baru12345', 'password_confirmation' => 'Baru12345',
        ])->assertOk();

        $this->assertTrue(Hash::check('Baru12345', $user->fresh()->password));
    }

    public function test_foto_profil(): void
    {
        $user = User::factory()->create();

        $this->masuk($user)->postJson('/api/v1/profile/photo', [
            'photo' => UploadedFile::fake()->createWithContent('a.png', base64_decode(self::PNG)),
        ])->assertOk();

        $path = $user->fresh()->profile_image;
        $this->assertNotNull($path);
        Storage::disk('public')->assertExists($path);

        $this->masuk($user)->postJson('/api/v1/profile/photo', [
            'photo' => UploadedFile::fake()->createWithContent('a.txt', 'bukan gambar'),
        ])->assertStatus(422);

        $this->masuk($user)->deleteJson('/api/v1/profile/photo')->assertOk();
        Storage::disk('public')->assertMissing($path);
        $this->assertNull($user->fresh()->profile_image);
    }

    // ---------- Karya ----------

    public function test_simpan_karya_dengan_gambar(): void
    {
        $user = User::factory()->create();
        $template = ColoringTemplate::first();

        $response = $this->masuk($user)->postJson('/api/v1/artworks', [
            'title' => 'Kawung Cokelat',
            'template_id' => $template->id,
            'coloring_data' => ['region-1' => '#A66A3F', 'region-2' => '#d5b184'],
            'image' => $this->dataUrl(),
        ])->assertCreated();

        $response->assertJsonPath('data.is_public', false)
            ->assertJsonPath('data.title', 'Kawung Cokelat');

        $artwork = Artwork::find($response->json('data.id'));
        $this->assertSame($user->id, $artwork->user_id);
        Storage::disk('public')->assertExists($artwork->image_path);
        $this->assertSame('#A66A3F', $artwork->coloring_data['region-1']);
    }

    public function test_simpan_karya_tidak_valid_ditolak(): void
    {
        $user = User::factory()->create();
        $base = ['title' => 'X', 'template_id' => ColoringTemplate::first()->id];

        // bukan PNG
        $this->masuk($user)->postJson('/api/v1/artworks', $base + ['image' => 'data:image/jpeg;base64,AAAA'])->assertStatus(422);
        // awalan PNG tapi isinya bukan gambar
        $this->masuk($user)->postJson('/api/v1/artworks', $base + ['image' => 'data:image/png;base64,' . base64_encode('bukan png')])->assertStatus(422);
        // warna bukan hex
        $this->masuk($user)->postJson('/api/v1/artworks', $base + ['coloring_data' => ['region-1' => 'merah']])->assertStatus(422);
        // kunci bukan ID region
        $this->masuk($user)->postJson('/api/v1/artworks', $base + ['coloring_data' => ['<script>' => '#FFFFFF']])->assertStatus(422);
        // judul wajib
        $this->masuk($user)->postJson('/api/v1/artworks', ['coloring_data' => []])->assertStatus(422);
        // template draft
        $template = ColoringTemplate::first();
        $template->update(['status' => 'draft']);
        $this->masuk($user)->postJson('/api/v1/artworks', ['title' => 'X', 'template_id' => $template->id])->assertStatus(422);

        $this->assertDatabaseCount('artworks', 0);
    }

    public function test_daftar_karya_hanya_milik_sendiri(): void
    {
        $a = User::factory()->create();
        $b = User::factory()->create();
        $karyaA = $this->karya($a);
        $karyaB = $this->karya($b);

        $this->masuk($a)->getJson('/api/v1/artworks')->assertOk()->assertJsonCount(1, 'data');
        $this->masuk($a)->getJson('/api/v1/my-artworks')->assertJsonCount(1, 'data');
        $this->masuk($a)->getJson("/api/v1/artworks/{$karyaA->id}")
            ->assertOk()
            ->assertJsonPath('data.coloring_data.region-1', '#A66A3F');

        // karya orang lain: 404, bukan 403 (tidak membocorkan keberadaan)
        $this->masuk($a)->getJson("/api/v1/artworks/{$karyaB->id}")->assertNotFound();
        $this->masuk($a)->putJson("/api/v1/artworks/{$karyaB->id}", ['title' => 'Curi'])->assertNotFound();
        $this->masuk($a)->deleteJson("/api/v1/artworks/{$karyaB->id}")->assertNotFound();
        $this->masuk($a)->postJson("/api/v1/artworks/{$karyaB->id}/publish")->assertNotFound();

        $this->assertSame('Karya ' . $b->id, $karyaB->fresh()->title);
    }

    public function test_ubah_karya_mengganti_gambar_lama(): void
    {
        $user = User::factory()->create();
        $id = $this->masuk($user)->postJson('/api/v1/artworks', [
            'title' => 'Awal', 'image' => $this->dataUrl(),
        ])->json('data.id');

        $lama = Artwork::find($id)->image_path;

        $this->masuk($user)->putJson("/api/v1/artworks/{$id}", [
            'title' => 'Revisi',
            'coloring_data' => ['region-3' => '#4B2E1F'],
            'image' => $this->dataUrl(),
        ])->assertOk()->assertJsonPath('data.title', 'Revisi');

        $baru = Artwork::find($id)->image_path;
        $this->assertNotSame($lama, $baru);
        Storage::disk('public')->assertMissing($lama);
        Storage::disk('public')->assertExists($baru);
    }

    public function test_hapus_karya_menghapus_file(): void
    {
        $user = User::factory()->create();
        $id = $this->masuk($user)->postJson('/api/v1/artworks', [
            'title' => 'Hapus', 'image' => $this->dataUrl(),
        ])->json('data.id');
        $path = Artwork::find($id)->image_path;

        $this->masuk($user)->deleteJson("/api/v1/artworks/{$id}")->assertNoContent();

        $this->assertDatabaseMissing('artworks', ['id' => $id]);
        Storage::disk('public')->assertMissing($path);
    }

    // ---------- Publish & galeri ----------

    public function test_publish_butuh_gambar_dan_tampil_di_galeri(): void
    {
        $user = User::factory()->create(['name' => 'Siti Pembatik']);

        $tanpaGambar = $this->karya($user);
        $this->masuk($user)->postJson("/api/v1/artworks/{$tanpaGambar->id}/publish")->assertStatus(422);

        $id = $this->masuk($user)->postJson('/api/v1/artworks', [
            'title' => 'Parang Biru', 'image' => $this->dataUrl(),
        ])->json('data.id');

        $this->masuk($user)->postJson("/api/v1/artworks/{$id}/publish")->assertOk()->assertJsonPath('data.is_public', true);

        $galeri = $this->getJson('/api/v1/gallery')->assertOk();
        // (catatan: request ini dijalankan sebagai user yang sama karena actingAs; yang diuji adalah isi publiknya)
        $this->assertContains('Parang Biru', array_column($galeri->json('data'), 'title'));

        $this->masuk($user)->postJson("/api/v1/artworks/{$id}/unpublish")->assertOk()->assertJsonPath('data.is_public', false);
        $this->assertNotContains('Parang Biru', array_column($this->getJson('/api/v1/gallery')->json('data'), 'title'));
    }

    public function test_karya_disembunyikan_moderator_tidak_bisa_dipublish(): void
    {
        $user = User::factory()->create();
        $karya = $this->karya($user, ['image_path' => 'artworks/x.png']);
        $karya->forceFill(['is_hidden' => true])->save();

        $this->masuk($user)->postJson("/api/v1/artworks/{$karya->id}/publish")->assertForbidden();
    }

    public function test_galeri_publik_hanya_karya_publik_dan_tidak_membocorkan_data(): void
    {
        $user = User::factory()->create(['name' => 'Budi Kreatif', 'email' => 'rahasia@test.com']);

        $publik = $this->karya($user, ['title' => 'Truntum Emas', 'image_path' => 'artworks/a.png', 'is_public' => true]);
        $this->karya($user, ['title' => 'Draf Privat', 'image_path' => 'artworks/b.png', 'is_public' => false]);
        $this->karya($user, ['title' => 'Disembunyikan', 'image_path' => 'artworks/c.png', 'is_public' => true])
            ->forceFill(['is_hidden' => true])->save();

        $response = $this->getJson('/api/v1/gallery')->assertOk()->assertJsonCount(1, 'data');

        $this->assertStringNotContainsString('rahasia@test.com', $response->getContent());
        $this->assertStringNotContainsString('coloring_data', $response->getContent());
        $response->assertJsonPath('data.0.creator.name', 'Budi Kreatif');

        $this->getJson('/api/v1/gallery?q=truntum')->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/gallery?q=budi')->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/gallery?q=tidakada')->assertJsonCount(0, 'data');

        $this->getJson("/api/v1/gallery/{$publik->id}")->assertOk()->assertJsonPath('data.title', 'Truntum Emas');
        $this->getJson('/api/v1/gallery/' . Artwork::where('title', 'Draf Privat')->value('id'))->assertNotFound();
    }

    // ---------- Riwayat quiz ----------

    private function jawabanBenar(Quiz $quiz): array
    {
        return $quiz->questions()->with('options')->get()->map(fn ($q) => [
            'question_id' => $q->id,
            'option_id' => $q->options->firstWhere('is_correct', true)->id,
        ])->all();
    }

    public function test_riwayat_quiz_hanya_milik_sendiri(): void
    {
        $quiz = Quiz::where('slug', 'kuis-sejarah-batik')->first();
        $a = User::factory()->create();
        $b = User::factory()->create();

        $this->masuk($a)->postJson('/api/v1/quizzes/kuis-sejarah-batik/submit', ['answers' => $this->jawabanBenar($quiz)])->assertCreated();
        $this->masuk($b)->postJson('/api/v1/quizzes/kuis-sejarah-batik/submit', ['answers' => $this->jawabanBenar($quiz)])->assertCreated();
        $this->masuk($b)->postJson('/api/v1/quizzes/kuis-sejarah-batik/submit', ['answers' => $this->jawabanBenar($quiz)])->assertCreated();

        $this->masuk($a)->getJson('/api/v1/my-quiz-history')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.quiz.title', 'Kuis Sejarah Batik')
            ->assertJsonPath('data.0.score', 100);

        $this->masuk($b)->getJson('/api/v1/quiz-attempts')->assertJsonCount(2, 'data');
    }

    public function test_hasil_quiz_guest_bisa_ditautkan_ke_akun(): void
    {
        $quiz = Quiz::where('slug', 'kuis-sejarah-batik')->first();
        $guest = QuizAttempt::create(['quiz_id' => $quiz->id, 'total_questions' => 5, 'score' => 40, 'completed_at' => now()]);
        $user = User::factory()->create();

        $this->masuk($user)->postJson("/api/v1/quiz-attempts/{$guest->uuid}/claim")->assertOk();
        $this->assertSame($user->id, $guest->fresh()->user_id);
        $this->masuk($user)->getJson('/api/v1/my-quiz-history')->assertJsonCount(1, 'data');

        // sudah dimiliki user lain
        $this->masuk(User::factory()->create())->postJson("/api/v1/quiz-attempts/{$guest->uuid}/claim")->assertForbidden();
    }

    // ---------- Progres belajar ----------

    public function test_progres_belajar(): void
    {
        $user = User::factory()->create();
        $total = LearningMaterial::published()->count();

        $this->masuk($user)->getJson('/api/v1/my-learning-progress')
            ->assertOk()
            ->assertJsonPath('data.stats.completed_count', 0)
            ->assertJsonPath('data.stats.total_materials', $total)
            ->assertJsonCount(6, 'data.categories');

        // baca saja (belum selesai)
        $this->masuk($user)->postJson('/api/v1/learning-materials/sejarah-batik-di-indonesia/progress')
            ->assertOk()->assertJsonPath('data.completed', false);

        // tandai selesai
        $this->masuk($user)->postJson('/api/v1/learning-materials/sejarah-batik-di-indonesia/progress', ['completed' => true])
            ->assertOk()->assertJsonPath('data.completed', true);

        // membuka lagi tidak membatalkan status selesai
        $this->masuk($user)->postJson('/api/v1/learning-materials/sejarah-batik-di-indonesia/progress')
            ->assertOk()->assertJsonPath('data.completed', true);

        $hasil = $this->masuk($user)->getJson('/api/v1/my-learning-progress')->assertOk();
        $hasil->assertJsonPath('data.stats.completed_count', 1)
            ->assertJsonPath('data.stats.percentage', (int) round(1 / $total * 100))
            ->assertJsonPath('data.recent.0.slug', 'sejarah-batik-di-indonesia')
            ->assertJsonPath('data.completed.0.completed', true);
        $this->assertSame(1, collect($hasil->json('data.categories'))->firstWhere('slug', 'sejarah-batik')['completed']);

        // batalkan selesai
        $this->masuk($user)->postJson('/api/v1/learning-materials/sejarah-batik-di-indonesia/progress', ['completed' => false])
            ->assertOk()->assertJsonPath('data.completed', false);

        $this->masuk($user)->postJson('/api/v1/learning-materials/tidak-ada/progress')->assertNotFound();
    }
}
