<?php

namespace App\Models;

use App\Models\Concerns\Publishable;
use Illuminate\Database\Eloquent\Model;

class LearningMaterial extends Model
{
    use Publishable;

    protected $fillable = [
        'category_id', 'title', 'slug', 'summary', 'content',
        'cover_image', 'reading_time', 'is_featured', 'status',
    ];

    protected function casts(): array { return ['is_featured' => 'boolean']; }

    public function getRouteKeyName(): string { return 'slug'; }

    public function category() { return $this->belongsTo(LearningCategory::class, 'category_id'); }
    public function motifs() { return $this->belongsToMany(Motif::class, 'learning_material_motif'); }
    public function progress() { return $this->hasMany(LearningProgress::class, 'material_id'); }
}
