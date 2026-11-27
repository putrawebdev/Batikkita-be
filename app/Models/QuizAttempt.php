<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class QuizAttempt extends Model
{
    protected $fillable = [
        'user_id', 'quiz_id', 'score', 'correct_count', 'total_questions', 'completed_at',
    ];

    protected function casts(): array { return ['completed_at' => 'datetime']; }

    protected static function booted(): void
    {
        static::creating(fn ($attempt) => $attempt->uuid ??= (string) Str::uuid());
    }

    public function getRouteKeyName(): string { return 'uuid'; }

    public function user() { return $this->belongsTo(User::class); }
    public function quiz() { return $this->belongsTo(Quiz::class); }
    public function answers() { return $this->hasMany(QuizAttemptAnswer::class, 'attempt_id'); }
}
