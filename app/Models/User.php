<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    // 'role' sengaja TIDAK di fillable agar user tidak bisa mengubah rolenya sendiri
    protected $fillable = ['name', 'email', 'password', 'profile_image'];
    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'is_active' => 'boolean'];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function artworks() { return $this->hasMany(Artwork::class); }
    public function quizAttempts() { return $this->hasMany(QuizAttempt::class); }
    public function learningProgress() { return $this->hasMany(LearningProgress::class); }
}