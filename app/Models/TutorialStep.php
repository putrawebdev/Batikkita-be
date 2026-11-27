<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TutorialStep extends Model
{
    public $timestamps = false;
    protected $fillable = ['tutorial_id', 'title', 'description', 'image', 'step_number'];

    public function tutorial() { return $this->belongsTo(Tutorial::class); }
}
