<?php

namespace App\Models;

use App\Models\Concerns\Publishable;
use Illuminate\Database\Eloquent\Model;

class Tutorial extends Model
{
    use Publishable;

    protected $fillable = [
        'title', 'slug', 'description', 'category', 'cover_image', 'video_url',
        'duration', 'difficulty', 'tools', 'materials', 'status',
    ];

    protected function casts(): array { return ['tools' => 'array', 'materials' => 'array']; }

    public function getRouteKeyName(): string { return 'slug'; }

    public function steps() { return $this->hasMany(TutorialStep::class)->orderBy('step_number'); }
}
