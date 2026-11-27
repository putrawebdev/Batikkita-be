<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private array $spa = ['Referer' => 'http://localhost:5173'];

    public function test_user_bisa_register(): void
    {
        $this->withHeaders($this->spa)->postJson('/api/v1/register', [
            'name' => 'Budi',
            'email' => 'budi@test.com',
            'password' => 'Rahasia123',
            'password_confirmation' => 'Rahasia123',
        ])->assertStatus(201);

        $this->assertDatabaseHas('users', ['email' => 'budi@test.com', 'role' => 'user']);
    }

    public function test_user_tidak_bisa_daftar_sebagai_admin(): void
    {
        $this->withHeaders($this->spa)->postJson('/api/v1/register', [
            'name' => 'Nakal',
            'email' => 'nakal@test.com',
            'password' => 'Rahasia123',
            'password_confirmation' => 'Rahasia123',
            'role' => 'admin',
        ]);

        $this->assertDatabaseHas('users', ['email' => 'nakal@test.com', 'role' => 'user']);
    }

    public function test_login_berhasil_dan_gagal(): void
    {
        $user = User::factory()->create();

        $this->withHeaders($this->spa)->postJson('/api/v1/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertOk();

        $this->withHeaders($this->spa)->postJson('/api/v1/login', [
            'email' => $user->email,
            'password' => 'salah',
        ])->assertStatus(422);
    }

    public function test_me_butuh_login(): void
    {
        $this->withHeaders($this->spa)->getJson('/api/v1/me')->assertStatus(401);

        $this->actingAs(User::factory()->create(), 'web')
            ->withHeaders($this->spa)
            ->getJson('/api/v1/me')
            ->assertOk();
    }

    public function test_route_admin_hanya_untuk_admin(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'web')->withHeaders($this->spa)
            ->getJson('/api/v1/admin/ping')->assertStatus(403);

        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $this->app['auth']->forgetGuards();
        $this->flushSession()->actingAs($admin, 'web')->withHeaders($this->spa)
            ->getJson('/api/v1/admin/ping')->assertOk();
    }
}