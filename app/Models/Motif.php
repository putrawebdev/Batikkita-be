<?php

namespace App\Models;

use App\Models\Concerns\Publishable;
use Illuminate\Database\Eloquent\Model;

class Motif extends Model
{
    use Publishable;

    protected $fillable = [
        'name', 'slug', 'region', 'category', 'description', 'history',
        'philosophy', 'characteristics', 'traditional_colors', 'is_featured', 'status',
    ];

    protected function casts(): array
    {
        return ['traditional_colors' => 'array', 'is_featured' => 'boolean'];
    }

    public function getRouteKeyName(): string { return 'slug'; }

    public function images() { return $this->hasMany(MotifImage::class)->orderBy('order'); }
    public function primaryImage() { return $this->hasOne(MotifImage::class)->orderByDesc('is_primary')->orderBy('order'); }
    public function coloringTemplates() { return $this->hasMany(ColoringTemplate::class); }
    public function learningMaterials() { return $this->belongsToMany(LearningMaterial::class, 'learning_material_motif'); }
}
