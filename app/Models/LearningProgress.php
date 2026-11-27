<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LearningProgress extends Model
{
    protected $table = 'learning_progress';
    protected $fillable = ['user_id', 'material_id', 'completed', 'completed_at'];

    protected function casts(): array
    {
        return ['completed' => 'boolean', 'completed_at' => 'datetime'];
    }

    public function user() { return $this->belongsTo(User::class); }
    public function material() { return $this->belongsTo(LearningMaterial::class, 'material_id'); }
}
