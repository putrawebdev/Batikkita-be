<?php

namespace Tests\Feature;

use App\Models\Artwork;
use App\Models\ColoringTemplate;
use App\Models\LearningMaterial;
use App\Models\LearningProgress;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminManageApiTest extends TestCase
{
    use RefreshDatabase;

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADElEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed();
    }

    private function masuk(User $user): static
    {
        $this->app['auth']->forgetGuards();

        return $this->flushSession()
            ->actingAs($user, 'web')
            ->withHeaders(['Referer' => 'http://localhost:5173']);
    }

    private function sebagaiGuest(): void
    {
        $this->app['auth']->forgetGuards();
        $this->app['auth']->shouldUse('web');
        $this->flushSession()->actingAsGuest('web');
    }

    private function admin(): static
    {
        return $this->masuk(User::where('email', 'admin@batikkita.test')->first());
    }

    private function demo(): User
    {
        return User::where('email', 'user@batikkita.test')->first();
    }

    private function png(string $name = 'a.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode(self::PNG));
    }

    private function karya(User $user, array $extra = []): Artwork
    {
        return Artwork::create($extra + [
            'user_id' => $user->id,
            'title' => 'Karya',
            'template_id' => ColoringTemplate::first()->id,
        ]);
    }

    // ---------- Akses ----------

    public function test_hanya_admin_yang_boleh(): void
    {
        foreach (['/users', '/gallery', '/settings'] as $path) {
            $this->sebagaiGuest();
            $this->getJson('/api/v1/admin' . $path)->assertStatus(401);
            $this->masuk($this->demo())->getJson('/api/v1/admin' . $path)->assertForbidden();
        }

        $this->sebagaiGuest();
        $this->masuk($this->demo())->putJson('/api/v1/admin/settings', ['site_name' => 'Retas'])->assertForbidden();
        $this->sebagaiGuest();
        $this->masuk($this->demo())->patchJson('/api/v1/admin/users/1', ['role' => 'admin'])->assertForbidden();
    }

    // ---------- Manajemen user ----------

    public function test_daftar_user_dengan_pencarian_dan_filter(): void
    {
        User::factory()->create(['name' => 'Siti Pembatik', 'email' => 'siti@test.com']);

        $all = $this->admin()->getJson('/api/v1/admin/users')->assertOk()->assertJsonCount(3, 'data');

        $this->assertStringNotContainsString('password', $all->getContent());
        $this->assertStringNotContainsString('remember_token', $all->getContent());

        $this->admin()->getJson('/api/v1/admin/users?q=siti')->assertJsonCount(1, 'data')->assertJsonPath('data.0.email', 'siti@test.com');
        $this->admin()->getJson('/api/v1/admin/users?role=admin')->assertJsonCount(1, 'data');
        $this->admin()->getJson('/api/v1/admin/users?role=superadmin')->assertStatus(422);

        User::where('email', 'siti@test.com')->update(['is_active' => false]);
        $this->admin()->getJson('/api/v1/admin/users?status=inactive')->assertJsonCount(1, 'data');
        $this->admin()->getJson('/api/v1/admin/users?status=active')->assertJsonCount(2, 'data');
    }

    public function test_detail_user_menampilkan_aktivitas(): void
    {
        $user = $this->demo();
        $this->karya($user);
        $this->karya($user);

        $quiz = Quiz::first();
        QuizAttempt::create(['user_id' => $user->id, 'quiz_id' => $quiz->id, 'total_questions' => 5, 'completed_at' => now()]);

        $materi = LearningMaterial::first();
        LearningProgress::create(['user_id' => $user->id, 'material_id' => $materi->id, 'completed' => true, 'completed_at' => now()]);
        LearningProgress::create(['user_id' => $user->id, 'material_id' => LearningMaterial::skip(1)->first()->id, 'completed' => false]);

        $this->admin()->getJson("/api/v1/admin/users/{$user->id}")
            ->assertOk()
            ->assertJsonPath('data.artworks_count', 2)
            ->assertJsonPath('data.quiz_attempts_count', 1)
            ->assertJsonPath('data.completed_materials_count', 1);

        $this->admin()->getJson('/api/v1/admin/users/99999')->assertNotFound();
    }

    public function test_mengubah_role_user(): void
    {
        $user = $this->demo();

        $this->admin()->patchJson("/api/v1/admin/users/{$user->id}", ['role' => 'admin'])
            ->assertOk()->assertJsonPath('data.role', 'admin');
        $this->assertSame('admin', $user->fresh()->role);

        $this->admin()->patchJson("/api/v1/admin/users/{$user->id}", ['role' => 'user'])
            ->assertOk()->assertJsonPath('data.role', 'user');

        $this->admin()->patchJson("/api/v1/admin/users/{$user->id}", ['role' => 'superadmin'])->assertStatus(422);
        $this->assertSame('user', $user->fresh()->role);
    }

    public function test_admin_tidak_bisa_mengubah_atau_menonaktifkan_diri_sendiri(): void
    {
        $admin = User::where('email', 'admin@batikkita.test')->first();

        $this->admin()->patchJson("/api/v1/admin/users/{$admin->id}", ['role' => 'user'])->assertForbidden();
        $this->admin()->patchJson("/api/v1/admin/users/{$admin->id}", ['is_active' => false])->assertForbidden();

        $admin->refresh();
        $this->assertSame('admin', $admin->role);
        $this->assertTrue($admin->is_active);

        // mengirim role yang sama (tanpa perubahan) tidak masalah
        $this->admin()->patchJson("/api/v1/admin/users/{$admin->id}", ['role' => 'admin'])->assertOk();
    }

    public function test_menonaktifkan_user_memutus_akses(): void
    {
        $user = $this->demo();
        $user->createToken('perangkat');
        $this->assertSame(1, $user->tokens()->count());

        $this->admin()->patchJson("/api/v1/admin/users/{$user->id}", ['is_active' => false])
            ->assertOk()->assertJsonPath('data.is_active', false);

        $this->assertSame(0, $user->tokens()->count());

        // tidak bisa login
        $this->app['auth']->forgetGuards();
        $this->withHeaders(['Referer' => 'http://localhost:5173'])
            ->postJson('/api/v1/login', ['email' => $user->email, 'password' => 'User12345'])
            ->assertForbidden();

        // sesi yang masih ada juga ditolak
        $this->masuk($user->fresh())->getJson('/api/v1/me')->assertForbidden();
        $this->masuk($user->fresh())->getJson('/api/v1/profile')->assertForbidden();

        // diaktifkan kembali -> bisa masuk lagi
        $this->admin()->patchJson("/api/v1/admin/users/{$user->id}", ['is_active' => true])->assertOk();
        $this->masuk($user->fresh())->getJson('/api/v1/me')->assertOk();
    }

    // ---------- Moderasi galeri ----------

    public function test_moderasi_galeri(): void
    {
        $user = $this->demo();
        $a = $this->karya($user, ['title' => 'Publik A', 'image_path' => 'artworks/a.png', 'is_public' => true]);
        $b = $this->karya($user, ['title' => 'Publik B', 'image_path' => 'artworks/b.png', 'is_public' => true]);
        $c = $this->karya($user, ['title' => 'Privat C', 'image_path' => 'artworks/c.png', 'is_public' => false]);

        // admin melihat karya galeri, bukan karya privat
        $list = $this->admin()->getJson('/api/v1/admin/gallery')->assertOk()->assertJsonCount(2, 'data');
        $this->assertSame($user->email, $list->json('data.0.creator.email'));
        $this->admin()->getJson("/api/v1/admin/gallery/{$c->id}")->assertNotFound();
        $this->admin()->postJson("/api/v1/admin/gallery/{$c->id}/hide")->assertNotFound();

        // sembunyikan A: hilang dari galeri publik, tetap terlihat oleh admin
        $this->admin()->postJson("/api/v1/admin/gallery/{$a->id}/hide")->assertOk()->assertJsonPath('data.is_hidden', true);

        $publik = $this->getJson('/api/v1/gallery')->assertOk();
        $this->assertSame(['Publik B'], array_column($publik->json('data'), 'title'));
        $this->getJson("/api/v1/gallery/{$a->id}")->assertNotFound();

        $this->admin()->getJson('/api/v1/admin/gallery?visibility=hidden')->assertJsonCount(1, 'data')->assertJsonPath('data.0.title', 'Publik A');
        $this->admin()->getJson('/api/v1/admin/gallery?visibility=visible')->assertJsonCount(1, 'data')->assertJsonPath('data.0.title', 'Publik B');
        $this->admin()->getJson('/api/v1/admin/gallery?q=demo')->assertJsonCount(2, 'data'); // cari lewat nama kreator

        // tampilkan lagi
        $this->admin()->postJson("/api/v1/admin/gallery/{$a->id}/unhide")->assertOk()->assertJsonPath('data.is_hidden', false);
        $this->assertCount(2, $this->getJson('/api/v1/gallery')->json('data'));

        // hapus: berkas dan data hilang
        Storage::disk('public')->put('artworks/b.png', 'x');
        $this->admin()->deleteJson("/api/v1/admin/gallery/{$b->id}")->assertNoContent();
        $this->assertDatabaseMissing('artworks', ['id' => $b->id]);
        Storage::disk('public')->assertMissing('artworks/b.png');
    }

    public function test_karya_disembunyikan_tetap_muncul_di_admin_walau_pemilik_menarik_publikasi(): void
    {
        $user = $this->demo();
        $karya = $this->karya($user, ['image_path' => 'artworks/x.png', 'is_public' => true]);

        $this->admin()->postJson("/api/v1/admin/gallery/{$karya->id}/hide")->assertOk();

        // pemilik menarik publikasi: karya tetap disembunyikan dan tidak bisa dipublish ulang
        $this->masuk($user)->postJson("/api/v1/artworks/{$karya->id}/unpublish")->assertOk();
        $this->masuk($user)->postJson("/api/v1/artworks/{$karya->id}/publish")->assertForbidden();

        $this->admin()->getJson("/api/v1/admin/gallery/{$karya->id}")->assertOk()->assertJsonPath('data.is_hidden', true);
    }

    // ---------- Pengaturan website ----------

    public function test_pengaturan_publik_berisi_nilai_bawaan(): void
    {
        $this->getJson('/api/v1/settings')
            ->assertOk()
            ->assertJsonPath('data.site_name', 'BatikKita')
            ->assertJsonPath('data.site_tagline', 'Discover · Learn · Create')
            ->assertJsonPath('data.logo_url', null)
            ->assertJsonMissingPath('data.logo_path');
    }

    public function test_admin_mengubah_pengaturan(): void
    {
        $this->admin()->putJson('/api/v1/admin/settings', [
            'site_name' => 'BatikKita Nusantara',
            'site_description' => 'Deskripsi baru.',
            'contact_email' => 'halo@batikkita.test',
            'instagram_url' => 'https://instagram.com/batikkita',
        ])->assertOk()->assertJsonPath('data.site_name', 'BatikKita Nusantara');

        $this->getJson('/api/v1/settings')
            ->assertJsonPath('data.site_name', 'BatikKita Nusantara')
            ->assertJsonPath('data.site_description', 'Deskripsi baru.')
            ->assertJsonPath('data.instagram_url', 'https://instagram.com/batikkita')
            ->assertJsonPath('data.site_tagline', 'Discover · Learn · Create'); // yang tidak diubah tetap

        // mengosongkan field = sengaja dikosongkan
        $this->admin()->putJson('/api/v1/admin/settings', ['instagram_url' => null])->assertOk();
        $this->getJson('/api/v1/settings')->assertJsonPath('data.instagram_url', '');
    }

    public function test_validasi_pengaturan(): void
    {
        $this->admin()->putJson('/api/v1/admin/settings', ['site_name' => ''])->assertStatus(422);
        $this->admin()->putJson('/api/v1/admin/settings', ['instagram_url' => 'javascript:alert(1)'])->assertStatus(422);
        $this->admin()->putJson('/api/v1/admin/settings', ['youtube_url' => 'bukan url'])->assertStatus(422);
        $this->admin()->putJson('/api/v1/admin/settings', ['contact_email' => 'bukan-email'])->assertStatus(422);

        // kunci di luar daftar (mis. logo_path) diabaikan
        $this->admin()->putJson('/api/v1/admin/settings', ['site_name' => 'Aman', 'logo_path' => '../../.env', 'hacker' => 'x'])->assertOk();
        $this->assertNull(\App\Support\SiteSettings::all()['logo_path']);
        $this->assertDatabaseMissing('settings', ['key' => 'hacker']);
        $this->assertDatabaseMissing('settings', ['key' => 'logo_path']);

        $this->assertSame('BatikKita', \App\Support\SiteSettings::DEFAULTS['site_name']);
    }

    public function test_logo(): void
    {
        $this->admin()->postJson('/api/v1/admin/settings/logo', ['logo' => $this->png('logo.png')])->assertOk();

        $first = \App\Support\SiteSettings::all()['logo_path'];
        $this->assertNotNull($first);
        Storage::disk('public')->assertExists($first);
        $this->assertNotNull($this->getJson('/api/v1/settings')->json('data.logo_url'));

        // ganti: logo lama dihapus
        $this->admin()->postJson('/api/v1/admin/settings/logo', ['logo' => $this->png('baru.png')])->assertOk();
        $second = \App\Support\SiteSettings::all()['logo_path'];
        $this->assertNotSame($first, $second);
        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists($second);

        // SVG dan berkas non-gambar ditolak
        $this->admin()->postJson('/api/v1/admin/settings/logo', [
            'logo' => UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>'),
        ])->assertStatus(422);
        $this->admin()->postJson('/api/v1/admin/settings/logo', [
            'logo' => UploadedFile::fake()->createWithContent('x.txt', 'bukan gambar'),
        ])->assertStatus(422);

        // hapus logo
        $this->admin()->deleteJson('/api/v1/admin/settings/logo')->assertOk()->assertJsonPath('data.logo_url', null);
        Storage::disk('public')->assertMissing($second);
    }
}
