<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MotifImage extends Model
{
    public $timestamps = false;
    protected $fillable = ['motif_id', 'image_path', 'is_primary', 'order'];
    protected function casts(): array { return ['is_primary' => 'boolean']; }

    public function motif() { return $this->belongsTo(Motif::class); }
}
