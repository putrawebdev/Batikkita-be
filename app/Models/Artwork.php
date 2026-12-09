<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Artwork extends Model
{
    protected $fillable = ['user_id', 'template_id', 'title', 'image_path', 'coloring_data'];

    protected function casts(): array
    {
        return ['coloring_data' => 'array'];
    }

    public function user() { return $this->belongsTo(User::class); }
    public function template() { return $this->belongsTo(ColoringTemplate::class, 'template_id'); }

}
