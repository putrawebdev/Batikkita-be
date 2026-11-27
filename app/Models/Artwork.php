<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Artwork extends Model
{
    protected $fillable = ['user_id', 'template_id', 'title', 'image_path', 'coloring_data', 'is_public'];
    // is_hidden sengaja tidak fillable: hanya admin yang boleh mengubahnya

    protected function casts(): array
    {
        return ['coloring_data' => 'array', 'is_public' => 'boolean', 'is_hidden' => 'boolean'];
    }

    public function user() { return $this->belongsTo(User::class); }
    public function template() { return $this->belongsTo(ColoringTemplate::class, 'template_id'); }

    public function scopeGallery($query)
    {
        return $query->where('is_public', true)->where('is_hidden', false);
    }
}
