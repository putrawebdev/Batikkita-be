<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LearningCategory extends Model
{
    public $timestamps = false;
    protected $fillable = ['name', 'slug', 'description'];

    public function materials() { return $this->hasMany(LearningMaterial::class, 'category_id'); }
}
