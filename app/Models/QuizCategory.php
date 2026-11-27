<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuizCategory extends Model
{
    public $timestamps = false;
    protected $fillable = ['name', 'slug', 'description'];

    public function quizzes() { return $this->hasMany(Quiz::class, 'category_id'); }
}
