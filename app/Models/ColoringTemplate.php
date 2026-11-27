<?php

namespace App\Models;

use App\Models\Concerns\Publishable;
use Illuminate\Database\Eloquent\Model;

class ColoringTemplate extends Model
{
    use Publishable;

    protected $fillable = ['motif_id', 'name', 'description', 'category', 'svg_path', 'preview_image', 'status'];

    public function motif() { return $this->belongsTo(Motif::class); }
    public function artworks() { return $this->hasMany(Artwork::class, 'template_id'); }
}
