<?php

namespace App\Models;

use App\Models\Concerns\Publishable;
use Illuminate\Database\Eloquent\Model;

class Quiz extends Model
{
    use Publishable;

    protected $fillable = ['category_id', 'title', 'slug', 'description', 'difficulty', 'status'];

    public function getRouteKeyName(): string { return 'slug'; }

    public function category() { return $this->belongsTo(QuizCategory::class, 'category_id'); }
    public function questions() { return $this->hasMany(QuizQuestion::class)->orderBy('order'); }
    public function attempts() { return $this->hasMany(QuizAttempt::class); }
}
